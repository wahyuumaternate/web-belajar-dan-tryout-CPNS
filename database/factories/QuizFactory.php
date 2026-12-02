<?php

namespace Database\Factories;

use App\Models\Quiz;
use App\Support\Skd;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Quiz>
 */
class QuizFactory extends Factory
{
    /**
     * Tryout SKD kecil (1 soal per subtes) agar tes cepat; gunakan standard() untuk format baku.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = 'Tryout '.fake()->unique()->words(2, true);

        return [
            'title' => $title,
            'slug' => Str::slug($title).'-'.Str::lower(Str::random(4)),
            'description' => null,
            'type' => 'skd',
            'twk_count' => 1,
            'tiu_count' => 1,
            'tkp_count' => 1,
            'question_mode' => 'acak',
            'duration_minutes' => 100,
            'show_discussion' => true,
            'status' => 'dipublikasikan',
        ];
    }

    public function standard(): static
    {
        return $this->state([
            'twk_count' => Skd::STANDARD_COMPOSITION[Skd::TWK],
            'tiu_count' => Skd::STANDARD_COMPOSITION[Skd::TIU],
            'tkp_count' => Skd::STANDARD_COMPOSITION[Skd::TKP],
        ]);
    }

    /**
     * Tryout mini satu subtes.
     */
    public function mini(string $category, int $count = 1): static
    {
        return $this->state([
            'type' => 'mini',
            'twk_count' => $category === Skd::TWK ? $count : 0,
            'tiu_count' => $category === Skd::TIU ? $count : 0,
            'tkp_count' => $category === Skd::TKP ? $count : 0,
        ]);
    }

    public function draft(): static
    {
        return $this->state(['status' => 'draft']);
    }
}
