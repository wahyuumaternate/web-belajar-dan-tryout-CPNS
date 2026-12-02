<?php

namespace Database\Seeders;

use App\Models\Agency;
use App\Models\Announcement;
use App\Models\LearningMaterial;
use App\Models\Question;
use App\Models\SkdThreshold;
use App\Support\Skd;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Isi awal platform: ambang batas tahun berjalan, instansi contoh, bank soal paket belajar SKD beserta tryout format baku
 * (SkdQuestionBankSeeder), materi, dan berita. Setiap bagian hanya diisi bila masih kosong.
 */
class SkdDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (SkdThreshold::doesntExist()) {
            SkdThreshold::create([
                'year' => now()->year,
                ...Skd::DEFAULT_THRESHOLDS,
                'legal_basis' => 'Perkiraan awal, wajib dicek dengan PermenPANRB terbaru',
            ]);
        }

        if (Agency::doesntExist()) {
            $this->seedAgencies();
        }

        if (Question::doesntExist()) {
            $this->call(SkdQuestionBankSeeder::class);
        }

        if (LearningMaterial::doesntExist()) {
            $this->seedMaterials();
        }

        if (Announcement::doesntExist()) {
            $this->call(BknNewsSeeder::class);
        }
    }

    private function seedAgencies(): void
    {
        // Angka contoh; ganti dengan data resmi SSCASN tahun berjalan.
        $agencies = [
            ['Kementerian Keuangan', 1200, 25000, 21000],
            ['Kementerian Hukum', 800, 18000, 15500],
            ['Badan Kepegawaian Negara', 150, 6000, 5100],
            ['Pemerintah Provinsi Maluku Utara', 300, 4500, 3900],
            ['Pemerintah Kota Ternate', 120, 2100, 1800],
        ];

        foreach ($agencies as [$name, $quota, $applicants, $submitted]) {
            Agency::create([
                'name' => $name,
                'slug' => Str::slug($name),
                'quota' => $quota,
                'applicant_count' => $applicants,
                'submitted_count' => $submitted,
                'is_active' => true,
            ]);
        }
    }

    private function seedMaterials(): void
    {
        $materials = [
            [Skd::TWK, 'pilar-negara', 'Empat Pilar Kebangsaan', "Empat pilar kebangsaan: **Pancasila**, **UUD 1945**, **NKRI**, dan **Bhinneka Tunggal Ika**.\n\nPahami kedudukan masing-masing dan pasal-pasal kunci UUD 1945."],
            [Skd::TIU, 'numerik', 'Strategi Deret Angka', 'Cari pola dari selisih antar suku. Bila selisihnya belum berpola, cek selisih tingkat dua, perkalian, atau deret selang-seling.'],
            [Skd::TKP, 'pelayanan-publik', 'Memahami Poin TKP', 'Setiap opsi TKP berpoin 1–5. Pilih jawaban yang paling proaktif, solutif, dan berorientasi pada kepentingan publik.'],
        ];

        foreach ($materials as $i => [$category, $subcategory, $title, $body]) {
            LearningMaterial::create([
                'category' => $category,
                'subcategory' => $subcategory,
                'title' => $title,
                'slug' => Str::slug($title),
                'type' => 'artikel',
                'body' => $body,
                'status' => 'dipublikasikan',
                'sort_order' => $i + 1,
            ]);
        }
    }
}
