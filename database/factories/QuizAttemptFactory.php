<?php

namespace Database\Factories;

use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Percobaan selesai tanpa soal; untuk percobaan dengan soal gunakan QuizAttemptService::start().
 *
 * @extends Factory<QuizAttempt>
 */
class QuizAttemptFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'quiz_id' => Quiz::factory(),
            'user_id' => User::factory(),
            'attempt_number' => 1,
            'is_official' => true,
            'status' => 'selesai',
            'score' => 340,
            'score_twk' => 90,
            'score_tiu' => 100,
            'score_tkp' => 150,
            'threshold_twk' => 65,
            'threshold_tiu' => 80,
            'threshold_tkp' => 166,
            'is_passed' => false,
            'correct_count' => 38,
            'total_questions' => 110,
            'question_order' => [],
            'option_order' => [],
            'started_at' => now()->subMinutes(20),
            'submitted_at' => now()->subMinutes(5),
        ];
    }

    public function failed(float $score = 40): static
    {
        return $this->state(['score' => $score, 'is_passed' => false]);
    }

    /**
     * Percobaan SKD lengkap yang lolos ketiga ambang batas bawaan.
     */
    public function passed(): static
    {
        return $this->state(['score' => 420, 'score_twk' => 100, 'score_tiu' => 120, 'score_tkp' => 200, 'is_passed' => true]);
    }

    /**
     * @param  array{0: int, 1: int, 2: int}  $scores  nilai TWK, TIU, TKP
     */
    public function scores(array $scores): static
    {
        [$twk, $tiu, $tkp] = $scores;

        return $this->state(fn (array $attributes) => [
            'score_twk' => $twk,
            'score_tiu' => $tiu,
            'score_tkp' => $tkp,
            'score' => $twk + $tiu + $tkp,
            'is_passed' => $twk >= $attributes['threshold_twk'] && $tiu >= $attributes['threshold_tiu'] && $tkp >= $attributes['threshold_tkp'],
        ]);
    }

    public function practice(int $attemptNumber = 2): static
    {
        return $this->state(['is_official' => false, 'attempt_number' => $attemptNumber]);
    }
}
