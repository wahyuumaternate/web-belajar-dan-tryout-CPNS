<?php

namespace Tests\Unit;

use App\Models\Question;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\SkdThreshold;
use App\Models\User;
use App\Services\QuizGradingService;
use App\Support\Skd;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Aturan penilaian SKD (PRD bagian Aturan penilaian SKD).
 */
class QuizGradingServiceTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Buat percobaan dengan jawaban per subtes. TWK/TIU: true = benar, false = salah, null = kosong.
     * TKP: angka = poin opsi yang dipilih (1–5), null = kosong.
     *
     * @param  array<string, list<bool|int|null>>  $answers
     */
    private function attemptWith(array $answers, ?Quiz $quiz = null): QuizAttempt
    {
        $quiz ??= Quiz::factory()->create([
            'twk_count' => count($answers[Skd::TWK] ?? []),
            'tiu_count' => count($answers[Skd::TIU] ?? []),
            'tkp_count' => count($answers[Skd::TKP] ?? []),
        ]);

        $attempt = QuizAttempt::factory()->create([
            'quiz_id' => $quiz->id,
            'user_id' => User::factory()->create()->id,
            'status' => 'berlangsung',
            'score' => null,
            'score_twk' => null,
            'score_tiu' => null,
            'score_tkp' => null,
            'threshold_twk' => null,
            'threshold_tiu' => null,
            'threshold_tkp' => null,
            'is_passed' => null,
            'question_order' => [],
            'started_at' => now(),
            'submitted_at' => null,
        ]);

        $order = [];

        foreach ($answers as $category => $picks) {
            foreach ($picks as $pick) {
                // TKP: opsi indeks i berpoin 5 - i (lihat QuestionFactory::withOptions()).
                $question = Question::factory()->category($category)->withOptions(correctIndex: 0)->create();
                $optionId = match (true) {
                    $pick === null => null,
                    $category === Skd::TKP => $question->options()->where('points', $pick)->value('id'),
                    $pick === true => $question->options()->where('is_correct', true)->value('id'),
                    default => $question->options()->where('is_correct', false)->value('id'),
                };

                $attempt->answers()->create(['question_id' => $question->id, 'question_option_id' => $optionId]);
                $order[] = $question->id;
            }
        }

        $attempt->update(['question_order' => $order]);

        return $attempt;
    }

    private function grade(QuizAttempt $attempt): QuizAttempt
    {
        return app(QuizGradingService::class)->grade($attempt);
    }

    public function test_twk_and_tiu_score_five_per_correct_answer_and_zero_for_wrong_or_blank(): void
    {
        $graded = $this->grade($this->attemptWith([
            Skd::TWK => [true, true, false, null],
            Skd::TIU => [true, false],
        ]));

        $this->assertSame('selesai', $graded->status);
        $this->assertSame(10, $graded->score_twk);
        $this->assertSame(5, $graded->score_tiu);
        $this->assertNull($graded->score_tkp);
        $this->assertSame(15, $graded->score);
        $this->assertSame(3, $graded->correct_count);
        $this->assertSame(6, $graded->total_questions);
    }

    public function test_tkp_uses_option_points_as_is_and_blank_scores_zero(): void
    {
        $graded = $this->grade($this->attemptWith([Skd::TKP => [5, 3, 1, null]]));

        $this->assertSame(9, $graded->score_tkp);
        $this->assertSame(9, $graded->score);
        $this->assertSame(1, $graded->correct_count, 'Hanya opsi berpoin 5 yang dihitung sebagai jawaban terbaik.');
        $this->assertSame([5, 3, 1, 0], $graded->answers()->orderBy('id')->pluck('points')->all());
    }

    public function test_passing_requires_every_subtest_to_meet_its_threshold(): void
    {
        SkdThreshold::create(['year' => now()->year, 'twk' => 10, 'tiu' => 10, 'tkp' => 10]);

        $passed = $this->grade($this->attemptWith([
            Skd::TWK => [true, true],
            Skd::TIU => [true, true],
            Skd::TKP => [5, 5],
        ]));

        $this->assertTrue($passed->is_passed);
        $this->assertSame([10, 10, 10], [$passed->threshold_twk, $passed->threshold_tiu, $passed->threshold_tkp]);
        $this->assertTrue($passed->passesSubtest(Skd::TWK));
        $this->assertSame(0, $passed->thresholdGapFor(Skd::TIU));
    }

    public function test_a_high_total_does_not_cover_a_subtest_below_its_threshold(): void
    {
        SkdThreshold::create(['year' => now()->year, 'twk' => 10, 'tiu' => 10, 'tkp' => 10]);

        $graded = $this->grade($this->attemptWith([
            Skd::TWK => [true, false],
            Skd::TIU => [true, true, true, true],
            Skd::TKP => [5, 5, 5, 5],
        ]));

        $this->assertSame(45, $graded->score);
        $this->assertFalse($graded->is_passed);
        $this->assertFalse($graded->passesSubtest(Skd::TWK));
        $this->assertSame(-5, $graded->thresholdGapFor(Skd::TWK));
    }

    public function test_default_thresholds_apply_until_the_admin_sets_one(): void
    {
        $graded = $this->grade($this->attemptWith([
            Skd::TWK => [true],
            Skd::TIU => [true],
            Skd::TKP => [5],
        ]));

        $this->assertSame(Skd::DEFAULT_THRESHOLDS[Skd::TWK], $graded->threshold_twk);
        $this->assertSame(Skd::DEFAULT_THRESHOLDS[Skd::TKP], $graded->threshold_tkp);
        $this->assertFalse($graded->is_passed);
    }

    public function test_changing_thresholds_later_does_not_change_graded_results(): void
    {
        $threshold = SkdThreshold::create(['year' => now()->year, 'twk' => 5, 'tiu' => 5, 'tkp' => 5]);
        $graded = $this->grade($this->attemptWith([Skd::TWK => [true], Skd::TIU => [true], Skd::TKP => [5]]));

        $threshold->update(['twk' => 100, 'tiu' => 100, 'tkp' => 100]);

        $this->assertTrue($graded->fresh()->is_passed);
        $this->assertSame(5, $graded->fresh()->threshold_twk);
    }

    public function test_mini_tryouts_are_not_judged_against_thresholds(): void
    {
        $quiz = Quiz::factory()->mini(Skd::TIU, 2)->create();
        $graded = $this->grade($this->attemptWith([Skd::TIU => [true, true]], $quiz));

        $this->assertSame(10, $graded->score_tiu);
        $this->assertNull($graded->score_twk);
        $this->assertNull($graded->is_passed);
        $this->assertNull($graded->passesSubtest(Skd::TIU));
    }

    public function test_grading_is_idempotent(): void
    {
        $attempt = $this->attemptWith([Skd::TWK => [true, false]]);
        $first = $this->grade($attempt);

        $attempt->answers()->update(['question_option_id' => null]);
        $second = $this->grade($attempt);

        $this->assertSame($first->score, $second->score);
        $this->assertTrue($first->submitted_at->equalTo($second->submitted_at));
    }
}
