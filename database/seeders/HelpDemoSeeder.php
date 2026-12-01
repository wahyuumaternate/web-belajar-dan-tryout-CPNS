<?php

namespace Database\Seeders;

use App\Models\CsContact;
use App\Models\Faq;
use App\Models\User;
use Illuminate\Database\Seeder;

class HelpDemoSeeder extends Seeder
{
    /**
     * Seed demo FAQ dan kontak admin prodi (PRD §8.7).
     */
    public function run(): void
    {
        if (Faq::count() > 0) {
            return;
        }

        $admin = User::where('email', config('dev.login_email'))->first() ?? User::first();

        $faqs = [
            ['q' => 'Bagaimana urutan belajar di LMS ini?', 'a' => 'Pelajari section secara berurutan. Di setiap section, buka materi satu per satu lalu tandai selesai. Setelah semua materi selesai, kuis section terbuka.', 'c' => 'Belajar'],
            ['q' => 'Mengapa section berikutnya masih terkunci?', 'a' => 'Section berikutnya terbuka setelah semua materi di section sebelumnya selesai dan kuisnya lulus.', 'c' => 'Belajar'],
            ['q' => 'Berapa nilai minimal agar kuis dinyatakan lulus?', 'a' => 'Nilai lulus default adalah 70, namun dosen dapat mengubahnya per kuis. Nilai lulus tercantum di halaman kuis.', 'c' => 'Kuis'],
            ['q' => 'Apakah saya boleh mengulang kuis?', 'a' => 'Boleh, selama batas percobaan belum tercapai. Nilai yang dicatat untuk section adalah nilai tertinggi.', 'c' => 'Kuis'],
            ['q' => 'Bagaimana jika saya lupa kata sandi?', 'a' => 'Gunakan fitur "Lupa Kata Sandi" di halaman masuk untuk mengatur ulang kata sandi melalui email terdaftar.', 'c' => 'Akun'],
        ];

        foreach ($faqs as $i => $item) {
            Faq::create([
                'question' => $item['q'],
                'answer' => $item['a'],
                'category' => $item['c'],
                'order' => $i,
                'status' => 'dipublikasikan',
                'managed_by' => $admin->id,
            ]);
        }

        CsContact::create([
            'label' => 'Admin Prodi Informatika',
            'phone_number' => '6281200000000',
            'is_active' => true,
        ]);
    }
}
