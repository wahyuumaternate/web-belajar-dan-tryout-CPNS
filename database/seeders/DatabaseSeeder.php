<?php

namespace Database\Seeders;

use App\Models\User;
use App\Support\AppPermissions;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(RoleSeeder::class);
        $this->call(DemoMahasiswaUserSeeder::class);

        if (app()->environment('local') && config('dev.login_email')) {
            $staff = [
                [config('dev.login_email'), 'Admin Prodi', AppPermissions::ROLE_ADMIN],
                ['dosen@example.com', 'Dosen Demo', AppPermissions::ROLE_DOSEN],
                ['kaprodi@example.com', 'Kaprodi Demo', AppPermissions::ROLE_KAPRODI],
            ];

            foreach ($staff as [$email, $name, $role]) {
                User::updateOrCreate(['email' => $email], [
                    'name' => $name,
                    'password' => config('dev.login_password'),
                    'email_verified_at' => now(),
                    'status' => 'aktif',
                ])->syncRoles([$role]);
            }
        }

        $this->call(LmsDemoSeeder::class);
        $this->call(HelpDemoSeeder::class);
    }
}
