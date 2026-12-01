<?php

namespace Database\Seeders;

use App\Models\User;
use App\Support\AppPermissions;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DemoMahasiswaUserSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Akun mahasiswa demo untuk pengujian lokal.
     */
    public function run(): void
    {
        $user = User::updateOrCreate(
            ['email' => 'mahasiswa@example.com'],
            [
                'name' => 'Mahasiswa Demo',
                'nim' => '07352211001',
                'whatsapp' => '081234567890',
                'password' => 'Admin#Lokal2026',
                'email_verified_at' => now(),
                'status' => 'aktif',
            ]
        );

        $user->syncRoles([AppPermissions::ROLE_MAHASISWA]);
    }
}
