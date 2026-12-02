<?php

namespace Database\Factories;

use App\Models\Agency;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Agency>
 */
class AgencyFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = 'Kementerian '.fake()->unique()->words(2, true);
        $applicants = fake()->numberBetween(100, 5000);

        return [
            'name' => $name,
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(4)),
            'quota' => fake()->numberBetween(10, 500),
            'applicant_count' => $applicants,
            'submitted_count' => fake()->numberBetween(0, $applicants),
            'is_active' => true,
        ];
    }
}
