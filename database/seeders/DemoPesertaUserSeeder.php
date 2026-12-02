<?php

namespace Database\Seeders;

use App\Models\User;
use App\Support\AppPermissions;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DemoPesertaUserSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Akun peserta demo untuk pengujian lokal.
     */
    public function run(): void
    {
        $user = User::updateOrCreate(
            ['email' => 'peserta@example.com'],
            [
                'name' => 'Peserta Demo',
                'education' => 's1',
                'major' => 'Teknik Informatika',
                'province' => 'Maluku Utara',
                'whatsapp' => '081234567890',
                'password' => 'Admin#Lokal2026',
                'email_verified_at' => now(),
                'status' => 'aktif',
            ]
        );

        $user->syncRoles([AppPermissions::ROLE_PESERTA]);
    }
}
