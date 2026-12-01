<?php

namespace Database\Factories;

use App\Models\Course;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Course>
 */
class CourseFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = Str::title(fake()->unique()->words(2, true));

        return [
            'code' => 'IF'.fake()->unique()->numberBetween(100, 99999),
            'name' => $name,
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(4)),
            'description' => fake()->sentence(),
            'enrollment_code' => Course::generateEnrollmentCode(),
            'status' => 'dipublikasikan',
        ];
    }

    public function draft(): static
    {
        return $this->state(['status' => 'draft']);
    }
}
