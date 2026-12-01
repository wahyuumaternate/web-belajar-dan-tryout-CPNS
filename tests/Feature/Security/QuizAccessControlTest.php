<?php

namespace Tests\Feature\Security;

use App\Models\LearningMaterial;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\Section;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Audit keamanan kuis: kontrol akses dan integritas yang SUDAH ditegakkan server.
 * Semua test di sini diharapkan lulus.
 */
class QuizAccessControlTest extends TestCase
{
    use RefreshDatabase;

    private User $mahasiswa;

    private Section $section;

    private Quiz $quiz;

    private LearningMaterial $material;

    protected function setUp(): void
    {
        parent::setUp();

        $this->mahasiswa = User::factory()->mahasiswa()->create();

        $this->enrollIn($this->mahasiswa);
        $this->section = Section::factory()->create(['sort_order' => 1]);
        $this->material = LearningMaterial::factory()->create(['section_id' => $this->section->id]);
        $this->quiz = Quiz::factory()->create([
            'section_id' => $this->section->id,
            'question_count' => 3,
            'duration_minutes' => 10,
        ]);

        Question::factory()->count(5)->withOptions(4, correctIndex: 2)->create(['section_id' => $this->section->id]);
    }

    private function startAttempt(User $user, bool $begin = true): QuizAttempt
    {
        $user->completedMaterials()->syncWithoutDetaching([$this->material->id => ['completed_at' => now()]]);
        $this->actingAs($user)->post(route('kuis.start', $this->section))->assertRedirect();
        $attempt = QuizAttempt::where('user_id', $user->id)->latest('id')->firstOrFail();

        if ($begin) {
            $token = $this->actingAs($user)->postJson(route('kuis.begin', $attempt))->assertOk()->json('token');
            $this->withHeader('X-Quiz-Token', $token);
            // Seperti halaman pengerjaan: heartbeat pertama dikirim tepat setelah waktu dimulai.
            $this->actingAs($user)->postJson(route('kuis.presence', $attempt), ['state' => 'ping'])->assertOk();
        }

        return $attempt->fresh();
    }

    public function test_another_student_cannot_touch_any_endpoint_of_an_attempt(): void
    {
        $attempt = $this->startAttempt($this->mahasiswa, begin: false);
        $attacker = User::factory()->mahasiswa()->create();
        $this->enrollIn($attacker);

        $this->actingAs($attacker)->get(route('kuis.attempt', $attempt))->assertForbidden();
        $this->actingAs($attacker)->postJson(route('kuis.begin', $attempt))->assertForbidden();
        $this->actingAs($attacker)->postJson(route('kuis.answer', $attempt), ['question' => 0])->assertForbidden();
        $this->actingAs($attacker)->postJson(route('kuis.violation', $attempt))->assertForbidden();
        $this->actingAs($attacker)->postJson(route('kuis.presence', $attempt), ['state' => 'back'])->assertForbidden();
        $this->actingAs($attacker)->post(route('kuis.submit', $attempt))->assertForbidden();
        $this->actingAs($attacker)->get(route('kuis.result', $attempt))->assertForbidden();

        $attempt->refresh();
        $this->assertNull($attempt->started_at);
        $this->assertSame('berlangsung', $attempt->status);
    }

    public function test_raw_or_forged_attempt_ids_do_not_resolve(): void
    {
        $attempt = $this->startAttempt($this->mahasiswa);

        $this->actingAs($this->mahasiswa)->get('/dashboard/kuis/percobaan/'.$attempt->id)->assertNotFound();
        $this->actingAs($this->mahasiswa)->get('/dashboard/kuis/percobaan/abcdefghij')->assertNotFound();
    }

    public function test_kaprodi_cannot_open_individual_results_and_staff_cannot_take_quizzes(): void
    {
        $attempt = $this->startAttempt($this->mahasiswa);
        $this->actingAs($this->mahasiswa)->post(route('kuis.submit', $attempt));

        $this->actingAs(User::factory()->kaprodi()->create())->get(route('kuis.result', $attempt))->assertForbidden();

        foreach ([User::factory()->dosen()->create(), User::factory()->kaprodi()->create(), User::factory()->admin()->create()] as $staff) {
            $this->actingAs($staff)->post(route('kuis.start', $this->section))->assertForbidden();
        }
    }

    public function test_locked_or_unpublished_quizzes_cannot_be_started(): void
    {
        $next = Section::factory()->create(['sort_order' => 2]);
        Quiz::factory()->create(['section_id' => $next->id, 'question_count' => 1]);
        Question::factory()->withOptions()->create(['section_id' => $next->id]);

        // Section 2 masih terkunci karena section 1 belum selesai.
        $this->actingAs($this->mahasiswa)->get(route('kuis.show', $next))->assertForbidden();
        $this->actingAs($this->mahasiswa)->post(route('kuis.start', $next))->assertSessionHas('error');

        $this->quiz->update(['status' => 'draft']);
        $this->mahasiswa->completedMaterials()->syncWithoutDetaching([$this->material->id => ['completed_at' => now()]]);
        $this->actingAs($this->mahasiswa)->post(route('kuis.start', $this->section))->assertNotFound();

        $this->assertSame(0, QuizAttempt::count());
    }

    public function test_materials_of_a_locked_section_are_not_reachable(): void
    {
        $next = Section::factory()->create(['sort_order' => 2]);
        Quiz::factory()->create(['section_id' => $next->id]);
        $lockedMaterial = LearningMaterial::factory()->create(['section_id' => $next->id]);

        $this->actingAs($this->mahasiswa)->get(route('materi.show', $lockedMaterial))->assertForbidden();
        $this->actingAs($this->mahasiswa)->post(route('materi.selesai', $lockedMaterial))->assertForbidden();
    }

    public function test_question_images_are_only_served_to_students_who_drew_the_question(): void
    {
        Storage::fake('local');
        $foreign = Question::factory()->withOptions()->create([
            'image_path' => UploadedFile::fake()->image('soal.png')->store('question-images', 'local'),
        ]);

        $this->actingAs($this->mahasiswa)->get(route('soal.gambar', $foreign))->assertForbidden();
    }

    public function test_answers_are_bound_to_the_attempt_questions_and_the_attempt_lifetime(): void
    {
        $attempt = $this->startAttempt($this->mahasiswa);
        $answer = fn (array $payload) => $this->actingAs($this->mahasiswa)->postJson(route('kuis.answer', $attempt), $payload);

        // Posisi soal/pilihan di luar percobaan, dan ID asli yang mencoba melewati pemetaan posisi.
        $answer(['question' => 3, 'option' => 0])->assertUnprocessable();
        $answer(['question' => 0, 'option' => 9])->assertUnprocessable();
        $answer(['question' => -1, 'option' => 0])->assertUnprocessable();
        $answer(['question_id' => $attempt->question_order[0], 'question_option_id' => 1])->assertUnprocessable();

        $this->actingAs($this->mahasiswa)->post(route('kuis.submit', $attempt));

        $answer(['question' => 0, 'option' => 0])
            ->assertUnprocessable()
            ->assertJson(['finished' => true]);

        $this->assertSame(0, $attempt->fresh()->correct_count);
    }

    public function test_score_fields_cannot_be_injected_through_any_endpoint(): void
    {
        $attempt = $this->startAttempt($this->mahasiswa);
        $forged = ['score' => 100, 'is_passed' => true, 'status' => 'selesai', 'violation_count' => 0, 'correct_count' => 3, 'started_at' => now()->addDay()];

        $this->actingAs($this->mahasiswa)->postJson(route('kuis.answer', $attempt), ['question' => 0] + $forged)->assertOk();
        $this->actingAs($this->mahasiswa)->postJson(route('kuis.presence', $attempt), ['state' => 'ping'] + $forged)->assertOk();
        $this->actingAs($this->mahasiswa)->postJson(route('kuis.begin', $attempt), $forged)->assertStatus(409);
        $this->actingAs($this->mahasiswa)->post(route('kuis.submit', $attempt), $forged);

        $attempt->refresh();
        $this->assertSame('0.00', $attempt->score);
        $this->assertFalse($attempt->is_passed);
    }

    public function test_result_is_hidden_while_ongoing_and_review_is_hidden_without_discussion(): void
    {
        $this->quiz->update(['show_discussion' => false]);
        $attempt = $this->startAttempt($this->mahasiswa);

        $this->actingAs($this->mahasiswa)->get(route('kuis.result', $attempt))->assertNotFound();

        $this->actingAs($this->mahasiswa)->post(route('kuis.submit', $attempt));

        $this->actingAs($this->mahasiswa)->get(route('kuis.result', $attempt))
            ->assertOk()
            ->assertDontSee('Kunci')
            ->assertDontSee(Question::find($attempt->question_order[0])->question_text);
    }

    public function test_attempt_page_and_json_responses_never_carry_the_key(): void
    {
        $attempt = $this->startAttempt($this->mahasiswa);
        Question::whereIn('id', $attempt->question_order)->update(['explanation' => 'PEMBAHASAN-RAHASIA']);

        $html = $this->actingAs($this->mahasiswa)->get(route('kuis.attempt', $attempt))->assertOk()->getContent();
        $this->assertStringNotContainsString('is_correct', $html);
        $this->assertStringNotContainsString('PEMBAHASAN-RAHASIA', $html);

        foreach (['kuis.begin' => [], 'kuis.presence' => ['state' => 'ping'], 'kuis.violation' => []] as $route => $payload) {
            $json = $this->actingAs($this->mahasiswa)->postJson(route($route, $attempt), $payload)->getContent();
            $this->assertStringNotContainsString('is_correct', $json);
        }
    }
}
