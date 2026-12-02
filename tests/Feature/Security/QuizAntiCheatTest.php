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
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

/**
 * Regresi audit anti-kecurangan tryout (ATURAN-KUIS.md §3–§7). Setiap test mereproduksi satu serangan dari
 * laporan audit (ID temuan di nama test) dan memastikan server menolaknya.
 */
#[Group('security-audit')]
class QuizAntiCheatTest extends TestCase
{
    use RefreshDatabase;

    private User $peserta;

    private Quiz $quiz;

    protected function setUp(): void
    {
        parent::setUp();

        $this->peserta = User::factory()->peserta()->create();

        $this->quiz = Quiz::factory()->mini(Skd::TWK, 3)->create(['duration_minutes' => 30]);
    }

    private function seedBank(int $count, int $correctIndex): void
    {
        Question::factory()->count($count)->withOptions(correctIndex: $correctIndex)->create();
    }

    private function startAttempt(bool $begin = true): QuizAttempt
    {
        $this->actingAs($this->peserta)->post(route('tryout.start', $this->quiz))->assertRedirect();
        $attempt = QuizAttempt::where('user_id', $this->peserta->id)->latest('id')->firstOrFail();

        if ($begin) {
            $token = $this->actingAs($this->peserta)->postJson(route('tryout.begin', $attempt))->assertOk()->json('token');
            $this->withHeader('X-Quiz-Token', $token);
            // Seperti halaman pengerjaan: heartbeat pertama dikirim tepat setelah waktu dimulai.
            $this->actingAs($this->peserta)->postJson(route('tryout.presence', $attempt), ['state' => 'ping'])->assertOk();
        }

        return $attempt->fresh();
    }

    private function answerCorrectly(QuizAttempt $attempt, int $position): TestResponse
    {
        $questionId = $attempt->question_order[$position];
        $correctId = Question::find($questionId)->options()->where('is_correct', true)->value('id');

        return $this->actingAs($this->peserta)->postJson(route('tryout.answer', $attempt), [
            'question' => $position,
            'option' => array_search($correctId, $attempt->option_order[$questionId], true),
        ]);
    }

    private function ping(QuizAttempt $attempt): TestResponse
    {
        return $this->actingAs($this->peserta)->postJson(route('tryout.presence', $attempt), ['state' => 'ping']);
    }

    // ---------- K-01: soal sebelum waktu berjalan ----------

    public function test_k01_question_content_is_not_sent_before_the_timer_starts(): void
    {
        $this->seedBank(3, correctIndex: 0);
        Question::query()->update(['question_text' => 'RAHASIA-SOAL']);

        $attempt = $this->startAttempt(begin: false);

        $this->actingAs($this->peserta)->get(route('tryout.attempt', $attempt))
            ->assertOk()
            ->assertSee('Masuk layar penuh & mulai', false)
            ->assertDontSee('RAHASIA-SOAL')
            ->assertDontSee('Pilihan 0');

        $this->actingAs($this->peserta)->postJson(route('tryout.begin', $attempt))
            ->assertOk()
            ->assertJsonPath('answers', [null, null, null])
            ->assertSee('RAHASIA-SOAL');
    }

    public function test_k01_an_attempt_that_is_never_begun_does_not_stay_open_forever(): void
    {
        $this->seedBank(3, correctIndex: 0);
        $attempt = $this->startAttempt(begin: false);

        $this->travel(QuizAttempt::UNBEGUN_TTL_HOURS + 1)->hours();
        $this->artisan('kuis:tutup-kedaluwarsa')->assertSuccessful();

        $this->assertModelMissing($attempt);
        $this->assertDatabaseCount('quiz_attempt_answers', 0);

        // Membatalkan tidak memakai jatah: mahasiswa dapat langsung memulai percobaan baru.
        $this->quiz->update(['max_attempts' => 1]);
        $this->assertSame(1, $this->startAttempt()->attempt_number);
    }

    public function test_k01_an_unbegun_attempt_cannot_be_started_after_the_quiz_is_unpublished(): void
    {
        $this->seedBank(3, correctIndex: 0);
        $attempt = $this->startAttempt(begin: false);

        $this->quiz->update(['status' => 'nonaktif']);

        $this->actingAs($this->peserta)->postJson(route('tryout.begin', $attempt))
            ->assertStatus(410)
            ->assertJsonPath('redirect', route('tryout.show', $this->quiz));

        $this->assertModelMissing($attempt);
    }

    public function test_k01_question_images_are_only_served_after_the_timer_starts(): void
    {
        Storage::fake('local');
        Question::factory()->count(3)->withOptions()->create([
            'image_path' => UploadedFile::fake()->image('soal.png')->store('question-images', 'local'),
        ]);

        $attempt = $this->startAttempt(begin: false);
        $question = Question::find($attempt->question_order[0]);

        $this->actingAs($this->peserta)->get(route('soal.gambar', $question))->assertForbidden();

        $this->actingAs($this->peserta)->postJson(route('tryout.begin', $attempt))->assertOk();

        $this->actingAs($this->peserta)->get(route('soal.gambar', $question))->assertOk();
    }

    // ---------- K-02: ID opsi di DOM ----------

    public function test_k02_the_dom_only_carries_positions_never_option_or_question_ids(): void
    {
        $this->seedBank(5, correctIndex: 0);
        $attempt = $this->startAttempt();

        $html = $this->actingAs($this->peserta)->get(route('tryout.attempt', $attempt))->getContent();
        preg_match_all('/saveAnswer\((\d+), (\d+)\)/', $html, $matches, PREG_SET_ORDER);

        $pairs = array_map(fn (array $match) => [(int) $match[1], (int) $match[2]], $matches);
        $expected = [];
        foreach (range(0, 2) as $question) {
            foreach (range(0, Skd::OPTION_COUNT - 1) as $option) {
                $expected[] = [$question, $option];
            }
        }

        // Pasangan yang sama untuk setiap peserta dan setiap urutan acak: tidak ada informasi tentang kunci.
        $this->assertEqualsCanonicalizing($expected, $pairs);
        $this->assertStringNotContainsString('questionIds', $html);
    }

    public function test_k02_position_payloads_are_mapped_through_the_attempts_own_shuffle(): void
    {
        $this->seedBank(3, correctIndex: 2);
        $attempt = $this->startAttempt();

        foreach (range(0, 2) as $position) {
            $this->answerCorrectly($attempt, $position)->assertOk();
        }

        $this->actingAs($this->peserta)->postJson(route('tryout.answer', $attempt), ['question' => 3, 'option' => 0])->assertUnprocessable();
        $this->actingAs($this->peserta)->postJson(route('tryout.answer', $attempt), ['question' => 0, 'option' => Skd::OPTION_COUNT])->assertUnprocessable();

        $this->actingAs($this->peserta)->post(route('tryout.submit', $attempt));
        $this->assertSame(3 * Skd::CORRECT_POINTS, $attempt->fresh()->score);
    }

    // ---------- S-03: percobaan ulang ----------

    public function test_s03_attempts_are_rate_limited_by_a_cooldown(): void
    {
        $this->seedBank(3, correctIndex: 0);
        $first = $this->startAttempt();
        $this->actingAs($this->peserta)->post(route('tryout.submit', $first));

        $this->actingAs($this->peserta)->post(route('tryout.start', $this->quiz))
            ->assertRedirect(route('tryout.show', $this->quiz))
            ->assertSessionHas('error');
        $this->actingAs($this->peserta)->get(route('tryout.show', $this->quiz))->assertSee('Jeda antar percobaan');
        $this->assertSame(1, QuizAttempt::count());

        $this->travel(QuizAttempt::RETRY_COOLDOWN_MINUTES)->minutes();

        $this->assertSame(2, $this->startAttempt()->attempt_number);
    }

    // ---------- T-02, T-03, S-01: pengawasan di server ----------

    public function test_t02_answers_are_refused_while_the_page_sends_no_heartbeat(): void
    {
        $this->seedBank(3, correctIndex: 0);
        $attempt = $this->startAttempt();

        // Tidak ada sinyal kehadiran sama sekali (mis. request diblokir di DevTools).
        $this->travel(QuizAttempt::HEARTBEAT_TIMEOUT_SECONDS + 1)->seconds();

        $this->answerCorrectly($attempt, 0)
            ->assertStatus(409)
            ->assertJson(['heartbeat_required' => true]);
        $this->assertNull($attempt->answers()->where('question_id', $attempt->question_order[0])->value('question_option_id'));

        $this->ping($attempt)->assertOk();
        $this->answerCorrectly($attempt, 0)->assertOk();
    }

    public function test_t02_gaps_without_heartbeat_are_recorded_for_lecturer_review(): void
    {
        $this->seedBank(3, correctIndex: 0);
        $attempt = $this->startAttempt();

        $this->travel(5)->minutes();
        $this->ping($attempt)->assertOk();

        $this->assertSame(300 - QuizAttempt::HEARTBEAT_SECONDS, $attempt->fresh()->unmonitored_seconds);

        // Jeda saat mahasiswa tercatat pergi tidak dihitung dua kali (sudah diatur aturan 60 detik).
        $this->actingAs($this->peserta)->postJson(route('tryout.presence', $attempt), ['state' => 'away', 'seq' => 1]);
        $this->travel(50)->seconds();
        $this->actingAs($this->peserta)->postJson(route('tryout.presence', $attempt), ['state' => 'back', 'seq' => 2]);
        $this->assertSame(300 - QuizAttempt::HEARTBEAT_SECONDS, $attempt->fresh()->unmonitored_seconds);

        $this->actingAs($this->peserta)->post(route('tryout.submit', $attempt));
        $this->actingAs(User::factory()->superAdmin()->create())->get(route('tryout.result', $attempt))
            ->assertSee('detik tanpa sinyal kehadiran');
    }

    public function test_s01_a_huge_presence_seq_is_rejected_so_it_cannot_mute_later_away_signals(): void
    {
        $this->seedBank(3, correctIndex: 0);
        $attempt = $this->startAttempt();
        $presence = fn (string $state, int $seq) => $this->actingAs($this->peserta)
            ->postJson(route('tryout.presence', $attempt), ['state' => $state, 'seq' => $seq]);

        $presence('back', 9_000_000_000_000_000)->assertUnprocessable();
        $this->actingAs($this->peserta)->postJson(route('tryout.answer', $attempt), ['question' => 0, 'option' => 0, 'seq' => 9_000_000_000_000_000])
            ->assertUnprocessable();

        $presence('away', now()->getTimestampMs())->assertOk();

        $this->travel(QuizAttempt::MAX_AWAY_SECONDS + 30)->seconds();
        $this->artisan('kuis:tutup-kedaluwarsa')->assertSuccessful();

        $this->assertSame('pelanggaran', $attempt->fresh()->submit_reason);
    }

    public function test_r04_flooding_one_endpoint_does_not_rate_limit_violation_reports(): void
    {
        $this->seedBank(3, correctIndex: 0);
        $attempt = $this->startAttempt();

        foreach (range(1, 35) as $i) {
            $this->actingAs($this->peserta)->postJson(route('tryout.answer', $attempt), ['question' => 0, 'is_flagged' => $i % 2 === 0])->assertOk();
        }

        $this->actingAs($this->peserta)->postJson(route('tryout.violation', $attempt))
            ->assertOk()
            ->assertJson(['violations' => 1]);
    }

    // ---------- S-02: perangkat lain / joki ----------

    public function test_s02_requests_from_another_device_are_refused(): void
    {
        $this->seedBank(3, correctIndex: 0);
        $attempt = $this->startAttempt();
        $token = $this->defaultHeaders['X-Quiz-Token'];

        $this->withHeader('X-Quiz-Token', 'token-perangkat-joki');

        $this->answerCorrectly($attempt, 0)->assertStatus(409)->assertJson(['device_conflict' => true]);
        $this->ping($attempt)->assertStatus(409);
        $this->actingAs($this->peserta)->postJson(route('tryout.violation', $attempt))->assertStatus(409);
        $this->actingAs($this->peserta)->post(route('tryout.submit', $attempt))->assertRedirect(route('tryout.attempt', $attempt));

        $this->withoutHeader('X-Quiz-Token');
        $this->answerCorrectly($attempt, 0)->assertStatus(409);

        $this->assertSame('berlangsung', $attempt->fresh()->status);

        $this->withHeader('X-Quiz-Token', $token);
        $this->answerCorrectly($attempt, 0)->assertOk();
    }

    public function test_s02_opening_the_page_on_another_device_costs_a_warning_and_takes_over_the_attempt(): void
    {
        $this->seedBank(3, correctIndex: 0);
        $attempt = $this->startAttempt();
        $oldToken = $this->defaultHeaders['X-Quiz-Token'];

        $response = $this->actingAs($this->peserta)->get(route('tryout.attempt', $attempt))->assertOk()->assertViewHas('reopened', true);
        $newToken = $response->viewData('token');

        $this->assertSame(1, $attempt->fresh()->violation_count);
        $this->assertNotSame($oldToken, $newToken);

        $this->withHeader('X-Quiz-Token', $oldToken);
        $this->answerCorrectly($attempt, 0)->assertStatus(409);

        $this->withHeader('X-Quiz-Token', $newToken);
        $this->answerCorrectly($attempt, 0)->assertOk();
    }

    public function test_s02_begin_cannot_be_replayed_to_obtain_a_token_without_a_warning(): void
    {
        $this->seedBank(3, correctIndex: 0);
        $attempt = $this->startAttempt(begin: false);

        // Respons pertama hilang di jaringan: mengulang sesaat kemudian tetap dilayani.
        $this->actingAs($this->peserta)->postJson(route('tryout.begin', $attempt))->assertOk();
        $retry = $this->actingAs($this->peserta)->postJson(route('tryout.begin', $attempt))->assertOk()->json('token');

        $this->withHeader('X-Quiz-Token', $retry);
        $this->ping($attempt)->assertOk();

        // Setelah halaman aktif mengirim heartbeat, `begin` dari perangkat lain tidak lagi memberi token.
        $this->actingAs($this->peserta)->postJson(route('tryout.begin', $attempt))->assertStatus(409)->assertJsonMissingPath('token');
    }

    // ---------- R-01: jawaban setelah dinilai ----------

    public function test_r01_answers_cannot_change_once_the_attempt_is_graded(): void
    {
        $this->seedBank(3, correctIndex: 0);
        $attempt = $this->startAttempt();
        $this->actingAs($this->peserta)->post(route('tryout.submit', $attempt));

        $this->answerCorrectly($attempt, 0)->assertUnprocessable()->assertJson(['finished' => true]);

        $this->assertDatabaseMissing('quiz_attempt_answers', [
            'quiz_attempt_id' => $attempt->id,
            'question_option_id' => Question::find($attempt->question_order[0])->options()->where('is_correct', true)->value('id'),
        ]);
    }
}
