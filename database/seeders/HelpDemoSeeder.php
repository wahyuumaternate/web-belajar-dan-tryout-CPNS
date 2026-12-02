<?php

namespace Database\Seeders;

use App\Models\CsContact;
use App\Models\Faq;
use App\Models\User;
use Illuminate\Database\Seeder;

class HelpDemoSeeder extends Seeder
{
    /**
     * Seed demo FAQ dan kontak CS Tongkrongan IT (PRD KONTEN-02).
     */
    public function run(): void
    {
        if (Faq::count() > 0) {
            return;
        }

        $admin = User::where('email', config('dev.login_email'))->first() ?? User::first();

        $faqs = [
            ['q' => 'Bagaimana cara mendaftar?', 'a' => 'Daftar dengan email di halaman Daftar. Akunmu aktif setelah disetujui admin Tongkrongan IT, karena platform ini hanya untuk lingkaran terbatas.', 'c' => 'Akun'],
            ['q' => 'Apakah platform ini berbayar?', 'a' => 'Tidak. Semua tryout, materi, dan pembahasan 100% gratis untuk peserta.', 'c' => 'Akun'],
            ['q' => 'Apa beda percobaan resmi dan latihan?', 'a' => 'Percobaan pertama di setiap tryout adalah percobaan resmi dan masuk leaderboard. Percobaan berikutnya adalah latihan dan tidak memengaruhi peringkat.', 'c' => 'Tryout'],
            ['q' => 'Kapan saya dinyatakan lolos ambang batas?', 'a' => 'Hanya bila nilai TWK, TIU, dan TKP masing-masing memenuhi ambang batasnya. Total nilai yang tinggi tidak menutupi subtes yang kurang.', 'c' => 'Tryout'],
            ['q' => 'Bagaimana penilaian TKP?', 'a' => 'Setiap pilihan jawaban TKP memiliki poin 1 sampai 5. Soal yang tidak dijawab bernilai 0.', 'c' => 'Tryout'],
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
            'label' => 'Admin Tongkrongan IT',
            'phone_number' => '6281200000000',
            'is_active' => true,
        ]);
    }
}
