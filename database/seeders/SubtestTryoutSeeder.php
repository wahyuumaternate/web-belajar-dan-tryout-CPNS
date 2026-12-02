<?php

namespace Database\Seeders;

use App\Models\Quiz;
use App\Support\Skd;
use Illuminate\Database\Seeder;

/**
 * Tiga tryout mini per subtes (TWK, TIU, TKP) dengan jumlah soal format SKD. Aman diulang (berdasarkan slug);
 * tryout yang sudah ada tidak diubah agar percobaan peserta tetap sebanding.
 */
class SubtestTryoutSeeder extends Seeder
{
    /** @var array<string, array{0: string, 1: int, 2: string}> subtes => [judul, menit, deskripsi] */
    public const TRYOUTS = [
        Skd::TWK => ['Tryout TWK', 30, 'Latihan khusus Tes Wawasan Kebangsaan: 30 soal acak dari bank soal (nasionalisme, integritas, bela negara, pilar negara, bahasa negara).'],
        Skd::TIU => ['Tryout TIU', 35, 'Latihan khusus Tes Intelegensia Umum: 35 soal acak dari bank soal (verbal dan numerik).'],
        Skd::TKP => ['Tryout TKP', 40, 'Latihan khusus Tes Karakteristik Pribadi: 45 soal acak, setiap pilihan berpoin 1–5.'],
    ];

    public function run(): void
    {
        foreach (self::TRYOUTS as $category => [$title, $minutes, $description]) {
            $count = Skd::STANDARD_COMPOSITION[$category];

            Quiz::firstOrCreate(['slug' => 'tryout-'.$category], [
                'title' => $title,
                'description' => $description,
                'type' => 'mini',
                'twk_count' => $category === Skd::TWK ? $count : 0,
                'tiu_count' => $category === Skd::TIU ? $count : 0,
                'tkp_count' => $category === Skd::TKP ? $count : 0,
                'question_mode' => 'acak',
                'duration_minutes' => $minutes,
                'show_discussion' => true,
                'status' => 'dipublikasikan',
            ]);
        }
    }
}
