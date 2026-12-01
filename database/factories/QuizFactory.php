<?php

namespace Database\Factories;

use App\Models\Quiz;
use App\Models\Section;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Quiz>
 */
class QuizFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'section_id' => Section::factory(),
            'title' => 'Kuis '.fake()->words(2, true),
            'description' => null,
            'question_count' => 3,
            'duration_minutes' => 15,
            'passing_score' => Quiz::DEFAULT_PASSING_SCORE,
            'max_attempts' => null,
            'show_discussion' => true,
            'status' => 'dipublikasikan',
        ];
    }

    public function draft(): static
    {
        return $this->state(['status' => 'draft']);
    }
}
