<?php

namespace Tests\Feature;

use App\Models\LearningMaterial;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\Section;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * Kuis akhir section dari sisi mahasiswa (PRD QUIZ-02 s.d. QUIZ-07).
 */
class QuizFlowTest extends TestCase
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
            'passing_score' => 70,
        ]);

        Question::factory()->count(5)->withOptions(4, correctIndex: 0)->create(['section_id' => $this->section->id]);
    }

    private function completeMaterials(): void
    {
        $this->mahasiswa->completedMaterials()->syncWithoutDetaching([$this->material->id => ['completed_at' => now()]]);
    }

    /**
     * Mulai percobaan dan (secara default) mulai waktunya, seperti saat mahasiswa masuk layar penuh.
     */
    private function startAttempt(bool $begin = true): QuizAttempt
    {
        $this->completeMaterials();

        $this->actingAs($this->mahasiswa)->post(route('kuis.start', $this->section))->assertRedirect();

        $attempt = QuizAttempt::where('user_id', $this->mahasiswa->id)->latest('id')->firstOrFail();

        if ($begin) {
            $token = $this->actingAs($this->mahasiswa)->postJson(route('kuis.begin', $attempt))->assertOk()->json('token');
            // Halaman pengerjaan mengirim token perangkat pada setiap permintaan berikutnya.
            $this->withHeader('X-Quiz-Token', $token);
            // Seperti halaman pengerjaan: heartbeat pertama dikirim tepat setelah waktu dimulai.
            $this->actingAs($this->mahasiswa)->postJson(route('kuis.presence', $attempt), ['state' => 'ping'])->assertOk();
        }

        return $attempt->fresh();
    }

    /**
     * Lewati jeda antar percobaan sebelum memulai percobaan berikutnya.
     */
    private function waitForRetryCooldown(): void
    {
        $this->travel(QuizAttempt::RETRY_COOLDOWN_MINUTES)->minutes();
    }

    /**
     * Kirim jawaban seperti halaman pengerjaan: dengan posisi soal & pilihan pada urutan acak percobaan.
     * ID yang tidak ada di percobaan dikirim sebagai posisi di luar jangkauan.
     */
    private function answer(QuizAttempt $attempt, int $questionId, ?int $optionId, ?int $seq = null): TestResponse
    {
        $questionIndex = array_search($questionId, $attempt->question_order, true);
        $payload = ['question' => $questionIndex === false ? count($attempt->question_order) : $questionIndex];

        if ($optionId !== null) {
            $optionIndex = array_search($optionId, $attempt->option_order[$questionId] ?? [], true);
            $payload['option'] = $optionIndex === false ? 99 : $optionIndex;
        } else {
            $payload['option'] = null;
        }

        if ($seq !== null) {
            $payload['seq'] = $seq;
        }

        return $this->actingAs($this->mahasiswa)->postJson(route('kuis.answer', $attempt), $payload);
    }

    private function correctOptionId(int $questionId): int
    {
        return Question::find($questionId)->options()->where('is_correct', true)->value('id');
    }

    private function wrongOptionId(int $questionId): int
    {
        return Question::find($questionId)->options()->where('is_correct', false)->value('id');
    }

    public function test_quiz_cannot_be_started_until_all_materials_are_done_even_by_posting_directly(): void
    {
        $this->actingAs($this->mahasiswa)->post(route('kuis.start', $this->section))
            ->assertRedirect(route('kuis.show', $this->section))
            ->assertSessionHas('error');

        $this->assertSame(0, QuizAttempt::count());
    }

    public function test_starting_draws_random_ready_questions_from_this_section_only(): void
    {
        Question::factory()->draft()->withOptions()->create(['section_id' => $this->section->id]);
        Question::factory()->archived()->withOptions()->create(['section_id' => $this->section->id]);
        $foreign = Question::factory()->withOptions()->create();

        $attempt = $this->startAttempt();

        $this->assertSame('berlangsung', $attempt->status);
        $this->assertCount(3, $attempt->question_order);
        $this->assertSame(3, $attempt->answers()->count(), 'Setiap soal punya baris jawaban sejak awal.');
        $this->assertNotContains($foreign->id, $attempt->question_order);
        $this->assertSame(
            3,
            Question::whereIn('id', $attempt->question_order)->where('section_id', $this->section->id)->where('status', 'siap')->count()
        );

        foreach ($attempt->question_order as $questionId) {
            $this->assertCount(4, $attempt->option_order[$questionId]);
        }
    }

    public function test_only_one_ongoing_attempt_exists_per_quiz(): void
    {
        $first = $this->startAttempt();

        $this->actingAs($this->mahasiswa)->post(route('kuis.start', $this->section))->assertRedirect(route('kuis.attempt', $first));

        $this->assertSame(1, QuizAttempt::count());
    }

    public function test_attempt_limit_is_enforced_on_the_server(): void
    {
        $this->quiz->update(['max_attempts' => 1]);

        $attempt = $this->startAttempt();
        $this->actingAs($this->mahasiswa)->post(route('kuis.submit', $attempt));

        $this->actingAs($this->mahasiswa)->post(route('kuis.start', $this->section))
            ->assertRedirect(route('kuis.show', $this->section))
            ->assertSessionHas('error');

        $this->assertSame(1, QuizAttempt::count());
    }

    public function test_quiz_cannot_start_when_the_bank_has_too_few_ready_questions(): void
    {
        $this->quiz->update(['question_count' => 10]);
        $this->completeMaterials();

        $this->actingAs($this->mahasiswa)->post(route('kuis.start', $this->section))->assertSessionHas('error');

        $this->assertSame(0, QuizAttempt::count());
    }

    public function test_unpublished_quizzes_are_not_available(): void
    {
        $this->quiz->update(['status' => 'nonaktif']);
        $this->completeMaterials();

        $this->actingAs($this->mahasiswa)->get(route('kuis.show', $this->section))->assertNotFound();
        $this->actingAs($this->mahasiswa)->post(route('kuis.start', $this->section))->assertNotFound();
    }

    public function test_saved_answers_survive_a_page_reload(): void
    {
        $attempt = $this->startAttempt();
        $questionId = $attempt->question_order[0];
        $optionId = $this->correctOptionId($questionId);

        $this->answer($attempt, $questionId, $optionId)->assertOk()->assertJson(['status' => 'saved']);

        $response = $this->actingAs($this->mahasiswa)->get(route('kuis.attempt', $attempt))->assertOk();

        $this->assertSame(
            array_search($optionId, $attempt->option_order[$questionId], true),
            $response->viewData('answerState')['answers'][0],
        );
    }

    public function test_answer_key_and_explanations_are_never_sent_before_submission(): void
    {
        $attempt = $this->startAttempt();
        $question = Question::find($attempt->question_order[0]);
        $question->update(['explanation' => 'PEMBAHASAN-RAHASIA']);

        $this->actingAs($this->mahasiswa)->get(route('kuis.attempt', $attempt))
            ->assertOk()
            ->assertDontSee('PEMBAHASAN-RAHASIA')
            ->assertDontSee('is_correct')
            ->assertDontSee('Kunci');

        $this->actingAs($this->mahasiswa)->get(route('kuis.result', $attempt))->assertNotFound();
    }

    public function test_stale_answers_are_ignored_and_foreign_options_are_rejected(): void
    {
        $attempt = $this->startAttempt();
        $questionId = $attempt->question_order[0];

        $this->answer($attempt, $questionId, $this->correctOptionId($questionId), seq: 200)->assertOk();
        $this->answer($attempt, $questionId, $this->wrongOptionId($questionId), seq: 100)->assertOk();

        $this->assertSame($this->correctOptionId($questionId), $attempt->answers()->where('question_id', $questionId)->value('question_option_id'));

        $otherQuestionOption = $this->correctOptionId($attempt->question_order[1]);
        $this->answer($attempt, $questionId, $otherQuestionOption, seq: 300)->assertStatus(422);

        $notInAttempt = Question::whereNotIn('id', $attempt->question_order)->value('id');
        $this->answer($attempt, $notInAttempt, null)->assertStatus(422);
    }

    public function test_questions_can_be_flagged_as_doubtful(): void
    {
        $attempt = $this->startAttempt();
        $questionId = $attempt->question_order[1];

        $this->actingAs($this->mahasiswa)->postJson(route('kuis.answer', $attempt), ['question' => 1, 'is_flagged' => true])->assertOk();

        $this->assertTrue((bool) $attempt->answers()->where('question_id', $questionId)->value('is_flagged'));
    }

    public function test_answers_after_the_deadline_are_rejected(): void
    {
        $attempt = $this->startAttempt();

        $this->travel(10)->minutes();
        $this->travel(QuizAttempt::GRACE_SECONDS + 1)->seconds();

        $this->answer($attempt, $attempt->question_order[0], $this->correctOptionId($attempt->question_order[0]))
            ->assertStatus(422)
            ->assertJson(['finished' => true]);
    }

    public function test_submission_grades_correct_answers_and_counts_unanswered_as_wrong(): void
    {
        $attempt = $this->startAttempt();
        [$first, $second, $third] = $attempt->question_order;

        $this->answer($attempt, $first, $this->correctOptionId($first));
        $this->answer($attempt, $second, $this->correctOptionId($second));
        $this->answer($attempt, $third, null);

        $this->actingAs($this->mahasiswa)->post(route('kuis.submit', $attempt))->assertRedirect(route('kuis.result', $attempt));

        $attempt->refresh();
        $this->assertSame('selesai', $attempt->status);
        $this->assertSame(2, $attempt->correct_count);
        $this->assertSame('66.67', $attempt->score);
        $this->assertFalse($attempt->is_passed, '66,67 < nilai lulus 70');
    }

    public function test_submitting_twice_does_not_create_or_regrade_attempts(): void
    {
        $attempt = $this->startAttempt();

        foreach ($attempt->question_order as $questionId) {
            $this->answer($attempt, $questionId, $this->correctOptionId($questionId));
        }

        $this->actingAs($this->mahasiswa)->post(route('kuis.submit', $attempt));
        $submittedAt = $attempt->fresh()->submitted_at;

        $this->travel(1)->minutes();
        $this->actingAs($this->mahasiswa)->post(route('kuis.submit', $attempt))->assertRedirect(route('kuis.result', $attempt));

        $this->assertSame(1, QuizAttempt::count());
        $this->assertTrue($attempt->fresh()->submitted_at->equalTo($submittedAt));
        $this->assertSame('100.00', $attempt->fresh()->score);
        $this->assertTrue($attempt->fresh()->is_passed);
    }

    public function test_result_shows_key_and_explanation_only_when_discussion_is_enabled(): void
    {
        $attempt = $this->startAttempt();
        Question::whereIn('id', $attempt->question_order)->update(['explanation' => 'PEMBAHASAN-SOAL']);
        foreach ($attempt->question_order as $questionId) {
            $this->answer($attempt, $questionId, $this->correctOptionId($questionId));
        }
        $this->actingAs($this->mahasiswa)->post(route('kuis.submit', $attempt));

        $this->actingAs($this->mahasiswa)->get(route('kuis.result', $attempt))
            ->assertOk()
            ->assertSee('PEMBAHASAN-SOAL')
            ->assertSee('Kunci');

        $this->quiz->update(['show_discussion' => false]);
        $questionText = Question::find($attempt->question_order[0])->question_text;

        // Tanpa pembahasan, tinjauan per soal ikut disembunyikan karena tanda benar/salah membocorkan kunci.
        $this->actingAs($this->mahasiswa)->get(route('kuis.result', $attempt))
            ->assertOk()
            ->assertSee('Tinjauan jawaban tidak ditampilkan')
            ->assertDontSee('PEMBAHASAN-SOAL')
            ->assertDontSee('Kunci')
            ->assertDontSee('Tidak dijawab')
            ->assertDontSee($questionText);

        // Dosen tetap melihat tinjauan lengkap untuk pemantauan.
        $this->actingAs($this->lecturer())->get(route('kuis.result', $attempt))
            ->assertOk()
            ->assertSee('PEMBAHASAN-SOAL')
            ->assertSee($questionText);
    }

    public function test_mahasiswa_cannot_access_another_students_attempt(): void
    {
        $attempt = $this->startAttempt();
        $other = User::factory()->mahasiswa()->create();
        $this->enrollIn($other);

        $this->actingAs($other)->get(route('kuis.attempt', $attempt))->assertForbidden();
        $this->actingAs($other)->postJson(route('kuis.answer', $attempt), ['question' => 0])->assertForbidden();
        $this->actingAs($other)->post(route('kuis.submit', $attempt))->assertForbidden();
        $this->actingAs($other)->get(route('kuis.result', $attempt))->assertForbidden();
    }

    public function test_expired_attempts_are_auto_submitted_when_revisited_or_by_the_scheduler(): void
    {
        $attempt = $this->startAttempt();
        $this->answer($attempt, $attempt->question_order[0], $this->correctOptionId($attempt->question_order[0]));

        $this->travel(11)->minutes();

        $this->actingAs($this->mahasiswa)->get(route('kuis.attempt', $attempt))->assertRedirect(route('kuis.result', $attempt));

        $attempt->refresh();
        $this->assertSame('selesai', $attempt->status);
        $this->assertTrue($attempt->auto_submitted);
        $this->assertSame(1, $attempt->correct_count);

        $this->waitForRetryCooldown();
        $second = $this->startAttempt();
        $this->travel(11)->minutes();

        $this->artisan('kuis:tutup-kedaluwarsa')->assertSuccessful();

        $this->assertSame('selesai', $second->fresh()->status);
        $this->assertTrue($second->fresh()->auto_submitted);
    }

    public function test_best_score_is_recorded_and_one_passing_attempt_completes_the_section(): void
    {
        $nextSection = Section::factory()->create(['sort_order' => 2]);

        $first = $this->startAttempt();
        foreach ($first->question_order as $questionId) {
            $this->answer($first, $questionId, $this->correctOptionId($questionId));
        }
        $this->actingAs($this->mahasiswa)->post(route('kuis.submit', $first));

        $this->waitForRetryCooldown();
        $second = $this->startAttempt();
        $this->actingAs($this->mahasiswa)->post(route('kuis.submit', $second));

        $progress = $this->actingAs($this->mahasiswa)->get(route('hasil.index'))->assertOk()->viewData('progress')->first();

        $this->assertSame(100.0, $progress->bestScore);
        $this->assertTrue($progress->hasPassedQuiz);
        $this->assertSame('selesai', $progress->status());
        $this->assertSame(2, $progress->finishedAttempts);

        $this->actingAs($this->mahasiswa)->get(route('belajar.show', $nextSection))->assertOk();
    }

    public function test_changing_the_quiz_duration_does_not_move_an_ongoing_attempts_deadline(): void
    {
        $attempt = $this->startAttempt();
        $deadline = $attempt->deadlineAt();

        $this->quiz->update(['duration_minutes' => 60]);

        $this->assertSame(10, $attempt->fresh()->duration_minutes);
        $this->assertTrue($attempt->fresh()->deadlineAt()->equalTo($deadline));

        $this->travel(11)->minutes();
        $this->actingAs($this->mahasiswa)->get(route('kuis.attempt', $attempt))->assertRedirect(route('kuis.result', $attempt));

        $this->assertTrue($attempt->fresh()->auto_submitted);

        $this->waitForRetryCooldown();
        $next = $this->startAttempt();
        $this->assertSame(60, $next->duration_minutes, 'Durasi baru berlaku untuk percobaan berikutnya.');
    }

    public function test_quiz_page_explains_the_rules_that_apply_to_this_quiz(): void
    {
        $this->quiz->update(['max_attempts' => 3, 'passing_score' => 75, 'show_discussion' => false]);

        $this->actingAs($this->mahasiswa)->get(route('kuis.show', $this->section))
            ->assertOk()
            ->assertSee('Lulus</strong> bila nilai ≥ 75', false)
            ->assertSee('hingga 3x')
            ->assertSee('nilai tertinggi')
            ->assertSee('wajib dikerjakan dalam layar penuh')
            ->assertSee('dikirim dan dinilai otomatis')
            ->assertSee('hanya melihat nilai dan jumlah jawaban benar');
    }

    public function test_attempt_page_is_locked_behind_a_fullscreen_gate(): void
    {
        $attempt = $this->startAttempt(begin: false);

        $this->actingAs($this->mahasiswa)->get(route('kuis.attempt', $attempt))
            ->assertOk()
            ->assertSee('Masuk layar penuh & mulai', false)
            ->assertSee(str_replace('/', '\\\\\\/', route('kuis.violation', $attempt)), false)
            ->assertSee(str_replace('/', '\\\\\\/', route('kuis.presence', $attempt)), false);

        $this->assertSame(0, $attempt->fresh()->violation_count, 'Pembukaan pertama bukan pelanggaran.');
    }

    public function test_reloading_or_reopening_the_attempt_page_counts_as_a_violation(): void
    {
        // Soal pertama kali dikirim lewat respons `begin`, jadi setiap pembukaan halaman setelahnya dihitung.
        $attempt = $this->startAttempt();

        $this->actingAs($this->mahasiswa)->get(route('kuis.attempt', $attempt))->assertOk()->assertViewHas('reopened', true);
        $this->actingAs($this->mahasiswa)->get(route('kuis.attempt', $attempt))->assertOk()->assertViewHas('reopened', true);

        $this->assertSame(2, $attempt->fresh()->violation_count);
    }

    public function test_the_fourth_violation_submits_and_grades_the_attempt_with_saved_answers(): void
    {
        $attempt = $this->startAttempt();
        $first = $attempt->question_order[0];
        $this->answer($attempt, $first, $this->correctOptionId($first));

        foreach (range(1, 3) as $warning) {
            $this->actingAs($this->mahasiswa)->postJson(route('kuis.violation', $attempt))
                ->assertOk()
                ->assertJson(['violations' => $warning, 'max_warnings' => 3, 'finished' => false]);
        }

        $this->actingAs($this->mahasiswa)->postJson(route('kuis.violation', $attempt))
            ->assertOk()
            ->assertJson(['violations' => 4, 'finished' => true, 'redirect' => route('kuis.result', $attempt)]);

        $attempt->refresh();
        $this->assertSame('selesai', $attempt->status);
        $this->assertSame('pelanggaran', $attempt->submit_reason);
        $this->assertTrue($attempt->auto_submitted);
        $this->assertSame(1, $attempt->correct_count, 'Jawaban yang sudah tersimpan tetap dinilai.');

        $this->actingAs($this->mahasiswa)->get(route('kuis.result', $attempt))
            ->assertOk()
            ->assertSee('dikirim otomatis karena pelanggaran aturan kuis');

        $this->actingAs($this->mahasiswa)->postJson(route('kuis.violation', $attempt))->assertJson(['violations' => 4, 'finished' => true]);
    }

    public function test_reopening_the_page_after_the_last_warning_submits_the_attempt(): void
    {
        $attempt = $this->startAttempt();
        $this->actingAs($this->mahasiswa)->get(route('kuis.attempt', $attempt));
        $attempt->forceFill(['violation_count' => 3])->save();

        $this->actingAs($this->mahasiswa)->get(route('kuis.attempt', $attempt))
            ->assertRedirect(route('kuis.result', $attempt))
            ->assertSessionHas('error');

        $this->assertSame('pelanggaran', $attempt->fresh()->submit_reason);
    }

    public function test_leaving_the_page_for_more_than_60_seconds_submits_the_attempt(): void
    {
        $attempt = $this->startAttempt();
        $presence = fn (string $state, int $seq) => $this->actingAs($this->mahasiswa)
            ->postJson(route('kuis.presence', $attempt), ['state' => $state, 'seq' => $seq]);

        $presence('away', 1)->assertJson(['finished' => false]);
        $this->travel(30)->seconds();
        $presence('back', 2)->assertJson(['finished' => false]);
        $this->assertNull($attempt->fresh()->left_at);
        $this->assertSame('berlangsung', $attempt->fresh()->status);

        $presence('away', 3);
        $presence('away', 1)->assertJson(['finished' => false]);
        $this->travel(QuizAttempt::MAX_AWAY_SECONDS + 1)->seconds();
        $presence('back', 4)->assertJson(['finished' => true]);

        $this->assertSame('pelanggaran', $attempt->fresh()->submit_reason);
    }

    public function test_the_60_second_rule_applies_even_if_the_student_never_comes_back(): void
    {
        $attempt = $this->startAttempt();
        $this->actingAs($this->mahasiswa)->postJson(route('kuis.presence', $attempt), ['state' => 'away', 'seq' => 1]);

        $this->travel(QuizAttempt::MAX_AWAY_SECONDS + 1)->seconds();

        $this->answer($attempt, $attempt->question_order[0], $this->correctOptionId($attempt->question_order[0]))
            ->assertStatus(422)
            ->assertJson(['finished' => true]);

        $this->assertSame('pelanggaran', $attempt->fresh()->submit_reason);

        $this->waitForRetryCooldown();
        $second = $this->startAttempt();
        $this->actingAs($this->mahasiswa)->postJson(route('kuis.presence', $second), ['state' => 'away', 'seq' => 1]);
        $this->travel(QuizAttempt::MAX_AWAY_SECONDS + 1)->seconds();

        $this->artisan('kuis:tutup-kedaluwarsa')->assertSuccessful();

        $this->assertSame('pelanggaran', $second->fresh()->submit_reason);
    }

    public function test_heartbeat_pings_do_not_change_the_attempt(): void
    {
        $attempt = $this->startAttempt();

        $this->actingAs($this->mahasiswa)->postJson(route('kuis.presence', $attempt), ['state' => 'ping'])
            ->assertOk()
            ->assertJson(['violations' => 0, 'finished' => false]);

        $this->assertNull($attempt->fresh()->left_at);
    }

    public function test_violations_count_toward_the_attempt_limit(): void
    {
        $this->quiz->update(['max_attempts' => 1]);
        $attempt = $this->startAttempt();
        $attempt->forceFill(['violation_count' => 3])->save();

        $this->actingAs($this->mahasiswa)->postJson(route('kuis.violation', $attempt))->assertJson(['finished' => true]);

        $this->actingAs($this->mahasiswa)->post(route('kuis.start', $this->section))->assertSessionHas('error');
        $this->assertSame(1, QuizAttempt::count());
    }

    public function test_other_students_cannot_report_violations_or_presence(): void
    {
        $attempt = $this->startAttempt();
        $other = User::factory()->mahasiswa()->create();
        $this->enrollIn($other);

        $this->actingAs($other)->postJson(route('kuis.violation', $attempt))->assertForbidden();
        $this->actingAs($other)->postJson(route('kuis.presence', $attempt), ['state' => 'away'])->assertForbidden();
        $this->assertSame(0, $attempt->fresh()->violation_count);
    }

    public function test_time_does_not_run_until_the_student_enters_fullscreen(): void
    {
        $attempt = $this->startAttempt(begin: false);

        $this->assertNull($attempt->started_at);

        $this->travel(30)->minutes();

        $this->actingAs($this->mahasiswa)->get(route('kuis.attempt', $attempt))->assertOk()->assertSee('belum berjalan');
        $this->artisan('kuis:tutup-kedaluwarsa')->assertSuccessful();
        $this->assertSame('berlangsung', $attempt->fresh()->status, 'Percobaan yang belum dimulai tidak kedaluwarsa.');

        $response = $this->actingAs($this->mahasiswa)->postJson(route('kuis.begin', $attempt))->assertOk();

        $attempt->refresh();
        $this->assertLessThan(2, $attempt->started_at->diffInSeconds(now()));
        $this->assertSame($attempt->deadlineAt()->getTimestampMs(), $response->json('deadline'));
        $this->assertTrue($attempt->deadlineAt()->equalTo($attempt->started_at->copy()->addMinutes(10)));
    }

    public function test_beginning_twice_does_not_reset_the_timer(): void
    {
        $attempt = $this->startAttempt();
        $startedAt = $attempt->started_at;

        $this->travel(3)->minutes();
        $this->actingAs($this->mahasiswa)->postJson(route('kuis.begin', $attempt))
            ->assertStatus(409)
            ->assertJson(['reload' => true])
            ->assertJsonMissingPath('token');

        $this->assertTrue($attempt->fresh()->started_at->equalTo($startedAt));
    }

    public function test_nothing_counts_before_the_timer_starts(): void
    {
        $attempt = $this->startAttempt(begin: false);
        $questionId = $attempt->question_order[0];

        $this->answer($attempt, $questionId, $this->correctOptionId($questionId))->assertStatus(409);

        $this->actingAs($this->mahasiswa)->get(route('kuis.attempt', $attempt))->assertOk();
        $this->actingAs($this->mahasiswa)->get(route('kuis.attempt', $attempt))->assertOk();
        $this->actingAs($this->mahasiswa)->postJson(route('kuis.violation', $attempt))->assertJson(['violations' => 0]);
        $this->actingAs($this->mahasiswa)->postJson(route('kuis.presence', $attempt), ['state' => 'away', 'seq' => 1]);

        $this->actingAs($this->mahasiswa)->post(route('kuis.submit', $attempt))->assertRedirect(route('kuis.attempt', $attempt));

        $attempt->refresh();
        $this->assertSame(0, $attempt->violation_count);
        $this->assertNull($attempt->left_at);
        $this->assertSame('berlangsung', $attempt->status);
    }

    public function test_history_page_lists_only_the_students_own_attempts(): void
    {
        $other = User::factory()->mahasiswa()->create(['name' => 'Mahasiswa Lain']);
        $this->enrollIn($other);
        QuizAttempt::factory()->create(['quiz_id' => $this->quiz->id, 'user_id' => $other->id]);
        QuizAttempt::factory()->create(['quiz_id' => $this->quiz->id, 'user_id' => $this->mahasiswa->id]);

        $response = $this->actingAs($this->mahasiswa)->get(route('hasil.index'))->assertOk();

        $this->assertCount(1, $response->viewData('attempts'));
        $this->assertTrue($response->viewData('attempts')->every(fn (QuizAttempt $attempt) => $attempt->user_id === $this->mahasiswa->id));
    }

    /**
     * Dosen pengampu mata kuliah kuis ini.
     */
    private function lecturer(): User
    {
        $dosen = User::factory()->dosen()->create();
        $this->assignLecturer($dosen, $this->section->course);

        return $dosen;
    }
}
