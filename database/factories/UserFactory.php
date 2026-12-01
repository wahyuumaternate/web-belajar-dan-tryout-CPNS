<?php

namespace Database\Factories;

use App\Models\User;
use App\Support\AppPermissions;
use Database\Seeders\RoleSeeder;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
        ];
    }

    public function mahasiswa(): static
    {
        return $this->state(fn () => ['nim' => fake()->unique()->numerify('0735##########')])
            ->withRole(AppPermissions::ROLE_MAHASISWA);
    }

    public function dosen(): static
    {
        return $this->withRole(AppPermissions::ROLE_DOSEN);
    }

    public function admin(): static
    {
        return $this->withRole(AppPermissions::ROLE_ADMIN);
    }

    public function kaprodi(): static
    {
        return $this->withRole(AppPermissions::ROLE_KAPRODI);
    }

    /**
     * Beri role setelah dibuat. Role & permission bawaan disiapkan RoleSeeder bila belum ada.
     */
    public function withRole(string $role): static
    {
        return $this->afterCreating(function (User $user) use ($role) {
            if (! Role::where('name', $role)->exists()) {
                (new RoleSeeder)->run();
            }

            $user->assignRole($role);
        });
    }

    public function inactive(): static
    {
        return $this->state(['status' => 'nonaktif']);
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}
