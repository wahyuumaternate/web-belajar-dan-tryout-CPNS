<?php

namespace Database\Seeders;

use App\Models\LearningMaterial;
use App\Support\Skd;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Mengganti seluruh materi belajar dengan PDF bab-bab "PAKET BELAJAR DAN SOAL" (TWK, TIU, TKP).
 * Materi lama beserta berkasnya dihapus lebih dulu.
 */
class PaketBelajarMaterialSeeder extends Seeder
{
    public const SOURCE_DIR = 'PAKET BELAJAR DAN SOAL';

    /**
     * Bagian nama berkas => [subtes, subkategori, judul bab].
     *
     * @var array<string, array{0: string, 1: string, 2: string}>
     */
    public const CHAPTERS = [
        'Analogi' => [Skd::TIU, 'verbal', 'Analogi'],
        'Silogisme' => [Skd::TIU, 'verbal', 'Silogisme'],
        'Penalaran_Analitis' => [Skd::TIU, 'verbal', 'Penalaran Analitis'],
        'Berhitung' => [Skd::TIU, 'numerik', 'Berhitung'],
        'Deret_Angka' => [Skd::TIU, 'numerik', 'Deret Angka'],
        'Kecukupan_Data_dan_Soal_Cerita' => [Skd::TIU, 'numerik', 'Kecukupan Data dan Soal Cerita'],
        'Figural' => [Skd::TIU, 'figural', 'Figural'],
        'Nasionalisme' => [Skd::TWK, 'nasionalisme', 'Nasionalisme'],
        'Integritas' => [Skd::TWK, 'integritas', 'Integritas'],
        'BelaNegara' => [Skd::TWK, 'bela-negara', 'Bela Negara'],
        'PilarNegara' => [Skd::TWK, 'pilar-negara', 'Pilar Negara'],
        'BahasaIndonesia' => [Skd::TWK, 'bahasa-negara', 'Bahasa Indonesia'],
        'PelayananPublik' => [Skd::TKP, 'pelayanan-publik', 'Pelayanan Publik'],
        'Profesionalisme' => [Skd::TKP, 'profesionalisme', 'Profesionalisme'],
        'JejaringKerja' => [Skd::TKP, 'jejaring-kerja', 'Jejaring Kerja'],
        'SosialBudaya' => [Skd::TKP, 'sosial-budaya', 'Sosial Budaya'],
        'TIK' => [Skd::TKP, 'tik', 'Teknologi Informasi dan Komunikasi'],
        'AntiRadikalisme' => [Skd::TKP, 'antiradikalisme', 'Antiradikalisme'],
    ];

    public function run(): void
    {
        $added = $this->importFrom(base_path(self::SOURCE_DIR));

        $this->command?->info("{$added} materi PDF ditambahkan.");
    }

    /**
     * @return int jumlah materi yang dibuat
     */
    public function importFrom(string $directory): int
    {
        $files = collect(File::allFiles($directory))
            ->filter(fn ($file) => strtolower($file->getExtension()) === 'pdf')
            ->map(fn ($file) => [$file, $this->describe($file->getFilename())])
            ->sortBy(fn ($entry) => [$entry[1]['category'], $entry[1]['chapter']])
            ->values();

        if ($files->isEmpty()) {
            throw new RuntimeException("Tidak ada PDF di {$directory}.");
        }

        $disk = Storage::disk('local');
        $stored = [];

        try {
            DB::transaction(function () use ($files, $disk, &$stored) {
                foreach (LearningMaterial::whereNotNull('file_path')->pluck('file_path') as $path) {
                    $disk->delete($path);
                }

                LearningMaterial::query()->delete();

                foreach ($files as [$file, $info]) {
                    $path = $disk->putFile('learning-materials', $file->getPathname());
                    $stored[] = $path;
                    $title = "{$info['subtest']} Bab {$info['chapter']} · {$info['name']}";

                    LearningMaterial::create([
                        'category' => $info['category'],
                        'subcategory' => $info['subcategory'],
                        'title' => $title,
                        'slug' => Str::slug($title),
                        'type' => 'dokumen',
                        'description' => 'Materi, contoh soal, latihan, dan pembahasan bab '.$info['name'].'.',
                        'file_path' => $path,
                        'file_name' => Str::slug($title).'.pdf',
                        'sort_order' => $info['chapter'],
                        'status' => 'dipublikasikan',
                    ]);
                }
            });
        } catch (\Throwable $exception) {
            $disk->delete($stored);

            throw $exception;
        }

        return $files->count();
    }

    /**
     * @return array{category: string, subcategory: string, subtest: string, chapter: int, name: string}
     */
    private function describe(string $filename): array
    {
        if (! preg_match('/Bab_?(\d+)/', $filename, $chapter)) {
            throw new RuntimeException("Nomor bab tidak ditemukan pada {$filename}.");
        }

        foreach (self::CHAPTERS as $needle => [$category, $subcategory, $name]) {
            if (preg_match('/_'.preg_quote($needle, '/').'_/', $filename)) {
                return [
                    'category' => $category,
                    'subcategory' => $subcategory,
                    'subtest' => Skd::categoryLabel($category),
                    'chapter' => (int) $chapter[1],
                    'name' => $name,
                ];
            }
        }

        throw new RuntimeException("Bab untuk {$filename} tidak dikenali.");
    }
}
