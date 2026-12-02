<?php

namespace Tests\Feature\Security;

use App\Models\Question;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\User;
use App\Support\Skd;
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

    private User $peserta;

    private Quiz $quiz;

    protected function setUp(): void
    {
        parent::setUp();

        $this->peserta = User::factory()->peserta()->create();

        $this->quiz = Quiz::factory()->mini(Skd::TWK, 3)->create(['duration_minutes' => 10]);

        Question::factory()->count(5)->withOptions(correctIndex: 2)->create();
    }

    private function startAttempt(User $user, bool $begin = true): QuizAttempt
    {
        $this->actingAs($user)->post(route('tryout.start', $this->quiz))->assertRedirect();
        $attempt = QuizAttempt::where('user_id', $user->id)->latest('id')->firstOrFail();

        if ($begin) {
            $token = $this->actingAs($user)->postJson(route('tryout.begin', $attempt))->assertOk()->json('token');
            $this->withHeader('X-Quiz-Token', $token);
            // Seperti halaman pengerjaan: heartbeat pertama dikirim tepat setelah waktu dimulai.
            $this->actingAs($user)->postJson(route('tryout.presence', $attempt), ['state' => 'ping'])->assertOk();
        }

        return $attempt->fresh();
    }

    public function test_another_student_cannot_touch_any_endpoint_of_an_attempt(): void
    {
        $attempt = $this->startAttempt($this->peserta, begin: false);
        $attacker = User::factory()->peserta()->create();

        $this->actingAs($attacker)->get(route('tryout.attempt', $attempt))->assertForbidden();
        $this->actingAs($attacker)->postJson(route('tryout.begin', $attempt))->assertForbidden();
        $this->actingAs($attacker)->postJson(route('tryout.answer', $attempt), ['question' => 0])->assertForbidden();
        $this->actingAs($attacker)->postJson(route('tryout.violation', $attempt))->assertForbidden();
        $this->actingAs($attacker)->postJson(route('tryout.presence', $attempt), ['state' => 'back'])->assertForbidden();
        $this->actingAs($attacker)->post(route('tryout.submit', $attempt))->assertForbidden();
        $this->actingAs($attacker)->get(route('tryout.result', $attempt))->assertForbidden();

        $attempt->refresh();
        $this->assertNull($attempt->started_at);
        $this->assertSame('berlangsung', $attempt->status);
    }

    public function test_raw_or_forged_attempt_ids_do_not_resolve(): void
    {
        $attempt = $this->startAttempt($this->peserta);

        $this->actingAs($this->peserta)->get('/dashboard/tryout/percobaan/'.$attempt->id)->assertNotFound();
        $this->actingAs($this->peserta)->get('/dashboard/tryout/percobaan/abcdefghij')->assertNotFound();
    }

    public function test_unpublished_quizzes_cannot_be_started_and_super_admin_cannot_take_tryouts(): void
    {
        $this->actingAs(User::factory()->superAdmin()->create())->post(route('tryout.start', $this->quiz))->assertForbidden();

        $this->quiz->update(['status' => 'draft']);
        $this->actingAs($this->peserta)->get(route('tryout.show', $this->quiz))->assertNotFound();
        $this->actingAs($this->peserta)->post(route('tryout.start', $this->quiz))->assertNotFound();

        $this->assertSame(0, QuizAttempt::count());
    }

    public function test_question_images_are_only_served_to_students_who_drew_the_question(): void
    {
        Storage::fake('local');
        $foreign = Question::factory()->withOptions()->create([
            'image_path' => UploadedFile::fake()->image('soal.png')->store('question-images', 'local'),
        ]);

        $this->actingAs($this->peserta)->get(route('soal.gambar', $foreign))->assertForbidden();
    }

    public function test_answers_are_bound_to_the_attempt_questions_and_the_attempt_lifetime(): void
    {
        $attempt = $this->startAttempt($this->peserta);
        $answer = fn (array $payload) => $this->actingAs($this->peserta)->postJson(route('tryout.answer', $attempt), $payload);

        // Posisi soal/pilihan di luar percobaan, dan ID asli yang mencoba melewati pemetaan posisi.
        $answer(['question' => 3, 'option' => 0])->assertUnprocessable();
        $answer(['question' => 0, 'option' => 9])->assertUnprocessable();
        $answer(['question' => -1, 'option' => 0])->assertUnprocessable();
        $answer(['question_id' => $attempt->question_order[0], 'question_option_id' => 1])->assertUnprocessable();

        $this->actingAs($this->peserta)->post(route('tryout.submit', $attempt));

        $answer(['question' => 0, 'option' => 0])
            ->assertUnprocessable()
            ->assertJson(['finished' => true]);

        $this->assertSame(0, $attempt->fresh()->correct_count);
    }

    public function test_score_fields_cannot_be_injected_through_any_endpoint(): void
    {
        $attempt = $this->startAttempt($this->peserta);
        $forged = ['score' => 100, 'is_passed' => true, 'status' => 'selesai', 'violation_count' => 0, 'correct_count' => 3, 'started_at' => now()->addDay()];

        $this->actingAs($this->peserta)->postJson(route('tryout.answer', $attempt), ['question' => 0] + $forged)->assertOk();
        $this->actingAs($this->peserta)->postJson(route('tryout.presence', $attempt), ['state' => 'ping'] + $forged)->assertOk();
        $this->actingAs($this->peserta)->postJson(route('tryout.begin', $attempt), $forged)->assertStatus(409);
        $this->actingAs($this->peserta)->post(route('tryout.submit', $attempt), $forged);

        $attempt->refresh();
        $this->assertSame(0, $attempt->score);
        // Tryout mini tidak dinilai ambang batasnya, sehingga is_passed tetap null walau dipalsukan.
        $this->assertNull($attempt->is_passed);
    }

    public function test_result_is_hidden_while_ongoing_and_review_is_hidden_without_discussion(): void
    {
        $this->quiz->update(['show_discussion' => false]);
        $attempt = $this->startAttempt($this->peserta);

        $this->actingAs($this->peserta)->get(route('tryout.result', $attempt))->assertNotFound();

        $this->actingAs($this->peserta)->post(route('tryout.submit', $attempt));

        $this->actingAs($this->peserta)->get(route('tryout.result', $attempt))
            ->assertOk()
            ->assertDontSee('Kunci')
            ->assertDontSee(Question::find($attempt->question_order[0])->question_text);
    }

    public function test_attempt_page_and_json_responses_never_carry_the_key(): void
    {
        $attempt = $this->startAttempt($this->peserta);
        Question::whereIn('id', $attempt->question_order)->update(['explanation' => 'PEMBAHASAN-RAHASIA']);

        $html = $this->actingAs($this->peserta)->get(route('tryout.attempt', $attempt))->assertOk()->getContent();
        $this->assertStringNotContainsString('is_correct', $html);
        $this->assertStringNotContainsString('PEMBAHASAN-RAHASIA', $html);

        foreach (['tryout.begin' => [], 'tryout.presence' => ['state' => 'ping'], 'tryout.violation' => []] as $route => $payload) {
            $json = $this->actingAs($this->peserta)->postJson(route($route, $attempt), $payload)->getContent();
            $this->assertStringNotContainsString('is_correct', $json);
            $this->assertStringNotContainsString('"points"', $json);
        }
    }
}
