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
            'status' => 'selesai',
            'score' => 80,
            'is_passed' => true,
            'correct_count' => 8,
            'total_questions' => 10,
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

    public function passed(float $score = 85): static
    {
        return $this->state(['score' => $score, 'is_passed' => true]);
    }
}
