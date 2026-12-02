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
        $this->call(DemoPesertaUserSeeder::class);

        if (app()->environment('local') && config('dev.login_email')) {
            User::updateOrCreate(['email' => config('dev.login_email')], [
                'name' => 'Super Admin',
                'password' => config('dev.login_password'),
                'email_verified_at' => now(),
                'status' => 'aktif',
            ])->syncRoles([AppPermissions::ROLE_SUPER_ADMIN]);
        }

        $this->call(SkdDemoSeeder::class);
        $this->call(HelpDemoSeeder::class);
        $this->call(FaqSeeder::class);
    }
}
