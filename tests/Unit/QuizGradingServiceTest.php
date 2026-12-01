<?php

namespace Tests\Unit;

use App\Models\Question;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\User;
use App\Services\QuizGradingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Nilai = benar ÷ jumlah soal × 100; soal tidak dijawab dihitung salah (PRD QUIZ-06).
 */
class QuizGradingServiceTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  list<bool|null>  $answers  true = benar, false = salah, null = tidak dijawab
     */
    private function attemptWith(array $answers, int $passingScore = 70): QuizAttempt
    {
        $quiz = Quiz::factory()->create(['passing_score' => $passingScore, 'question_count' => count($answers)]);
        $questions = Question::factory()->count(count($answers))->withOptions(4)->create(['section_id' => $quiz->section_id]);

        $attempt = QuizAttempt::factory()->create([
            'quiz_id' => $quiz->id,
            'user_id' => User::factory()->create()->id,
            'status' => 'berlangsung',
            'score' => null,
            'is_passed' => null,
            'question_order' => $questions->pluck('id')->all(),
            'started_at' => now(),
            'submitted_at' => null,
        ]);

        foreach ($questions as $i => $question) {
            $option = match ($answers[$i]) {
                true => $question->options()->where('is_correct', true)->value('id'),
                false => $question->options()->where('is_correct', false)->value('id'),
                null => null,
            };

            $attempt->answers()->create(['question_id' => $question->id, 'question_option_id' => $option]);
        }

        return $attempt;
    }

    public function test_score_is_correct_answers_over_total_questions(): void
    {
        $graded = app(QuizGradingService::class)->grade($this->attemptWith([true, true, true, false]));

        $this->assertSame('selesai', $graded->status);
        $this->assertSame(3, $graded->correct_count);
        $this->assertSame(4, $graded->total_questions);
        $this->assertSame('75.00', $graded->score);
        $this->assertTrue($graded->is_passed);
    }

    public function test_unanswered_questions_count_as_wrong(): void
    {
        $graded = app(QuizGradingService::class)->grade($this->attemptWith([true, null, null]));

        $this->assertSame('33.33', $graded->score);
        $this->assertFalse($graded->is_passed);
        $this->assertSame(0, $graded->answers()->where('is_correct', true)->whereNull('question_option_id')->count());
    }

    public function test_passing_requires_a_score_at_or_above_the_passing_score(): void
    {
        $this->assertTrue(app(QuizGradingService::class)->grade($this->attemptWith([true, true, false, false], passingScore: 50))->is_passed);
        $this->assertFalse(app(QuizGradingService::class)->grade($this->attemptWith([true, false, false, false], passingScore: 50))->is_passed);
    }

    public function test_grading_is_idempotent(): void
    {
        $attempt = $this->attemptWith([true, false]);
        $first = app(QuizGradingService::class)->grade($attempt);

        $attempt->answers()->update(['question_option_id' => null]);
        $second = app(QuizGradingService::class)->grade($attempt);

        $this->assertSame($first->score, $second->score);
        $this->assertTrue($first->submitted_at->equalTo($second->submitted_at));
    }
}
