<?php

namespace Database\Factories;

use App\Models\Course;
use App\Models\Section;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Section>
 */
class SectionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = fake()->unique()->words(3, true);

        return [
            // Section tanpa mata kuliah eksplisit masuk ke mata kuliah yang sama, agar urutan section tetap berlaku.
            'course_id' => fn () => Course::query()->value('id') ?? Course::factory(),
            'title' => Str::title($title),
            'slug' => Str::slug($title).'-'.Str::lower(Str::random(4)),
            'description' => fake()->sentence(),
            'sort_order' => fake()->unique()->numberBetween(1, 100000),
            'status' => 'dipublikasikan',
        ];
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
