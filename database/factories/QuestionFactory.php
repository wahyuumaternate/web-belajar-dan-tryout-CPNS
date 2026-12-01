<?php

namespace Database\Factories;

use App\Models\Question;
use App\Models\Section;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Question>
 */
class QuestionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'section_id' => Section::factory(),
            'question_text' => fake()->sentence().'?',
            'explanation' => fake()->sentence(),
            'topic' => null,
            'difficulty' => 'sedang',
            'status' => 'siap',
        ];
    }

    /**
     * Soal dengan sejumlah pilihan; pilihan pertama (indeks 0) adalah kunci jawaban.
     */
    public function withOptions(int $count = 4, int $correctIndex = 0): static
    {
        return $this->afterCreating(function (Question $question) use ($count, $correctIndex) {
            foreach (range(0, $count - 1) as $i) {
                $question->options()->create([
                    'option_text' => "Pilihan {$i}",
                    'is_correct' => $i === $correctIndex,
                    'order' => $i,
                ]);
            }
        });
    }

    public function draft(): static
    {
        return $this->state(['status' => 'draft']);
    }

    public function archived(): static
    {
        return $this->state(['status' => 'diarsipkan']);
    }
}
