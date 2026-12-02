<?php

namespace Database\Factories;

use App\Models\Question;
use App\Support\Skd;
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
            'category' => Skd::TWK,
            'subcategory' => 'nasionalisme',
            'question_text' => fake()->sentence().'?',
            'explanation' => fake()->sentence(),
            'difficulty' => 'sedang',
            'status' => 'siap',
        ];
    }

    /**
     * Soal pada satu subtes dengan subkategori pertamanya.
     */
    public function category(string $category): static
    {
        return $this->state([
            'category' => $category,
            'subcategory' => Skd::subcategoryKeys($category)[0],
        ]);
    }

    /**
     * Lima pilihan. TWK/TIU: pilihan pada `$correctIndex` adalah kunci. TKP: poin 5,4,3,2,1 berurutan
     * (pilihan indeks 0 bernilai 5).
     */
    public function withOptions(int $correctIndex = 0): static
    {
        return $this->afterCreating(function (Question $question) use ($correctIndex) {
            foreach (range(0, Skd::OPTION_COUNT - 1) as $i) {
                $question->options()->create([
                    'option_text' => "Pilihan {$i}",
                    'is_correct' => ! $question->usesOptionPoints() && $i === $correctIndex,
                    'points' => $question->usesOptionPoints() ? Skd::TKP_MAX_POINTS - $i : 0,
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
