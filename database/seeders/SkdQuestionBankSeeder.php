<?php

namespace Database\Seeders;

use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\Quiz;
use App\Support\Skd;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Mengganti seluruh bank soal dengan seluruh berkas data di database/seeders/data, lalu membuat satu tryout SKD format
 * baku. Tryout, percobaan, dan soal lama ikut dihapus karena merujuk soal lama.
 */
class SkdQuestionBankSeeder extends Seeder
{
    /**
     * Berkas bank soal, relatif terhadap database_path().
     *
     * @var list<string>
     */
    public const DATA_FILES = [
        'seeders/data/bank-soal-skd.json',
        'seeders/data/bank-soal-simulasi-cpns-2024.json',
    ];

    public function run(): void
    {
        DB::transaction(function () {
            // Tryout dihapus lebih dulu: percobaan, jawaban, dan soal tetapnya ikut terhapus (cascade).
            Quiz::query()->delete();
            QuestionOption::query()->delete();
            Question::query()->delete();

            foreach (self::DATA_FILES as $file) {
                self::import(self::load($file));
            }

            Quiz::create([
                'title' => 'Tryout SKD 1',
                'slug' => 'tryout-skd-1',
                'description' => 'Simulasi SKD format baku: 30 TWK, 35 TIU, 45 TKP dalam 100 menit. Soal diacak untuk setiap peserta.',
                'type' => 'skd',
                'twk_count' => Skd::STANDARD_COMPOSITION[Skd::TWK],
                'tiu_count' => Skd::STANDARD_COMPOSITION[Skd::TIU],
                'tkp_count' => Skd::STANDARD_COMPOSITION[Skd::TKP],
                'question_mode' => 'acak',
                'duration_minutes' => Skd::STANDARD_DURATION_MINUTES,
                'show_discussion' => true,
                'status' => 'dipublikasikan',
            ]);

            (new SubtestTryoutSeeder)->run();
        });
    }

    /**
     * @return list<array{category: string, subcategory: string, question_text: string, options: list<string>, explanation: string, correct?: string, points?: list<int>}>
     */
    public static function load(string $file): array
    {
        return json_decode(file_get_contents(database_path($file)), true, flags: JSON_THROW_ON_ERROR);
    }

    /**
     * Simpan soal beserta lima opsinya. Soal yang teksnya sudah ada pada subtes yang sama dilewati.
     *
     * @param  list<array{category: string, subcategory: string, question_text: string, options: list<string>, explanation: string, correct?: string, points?: list<int>}>  $items
     * @return int jumlah soal yang ditambahkan
     */
    public static function import(array $items): int
    {
        $added = 0;

        Question::withoutEvents(function () use ($items, &$added) {
            foreach ($items as $item) {
                if (Question::where('category', $item['category'])->where('question_text', $item['question_text'])->exists()) {
                    continue;
                }

                $question = Question::create([
                    'category' => $item['category'],
                    'subcategory' => $item['subcategory'],
                    'question_text' => $item['question_text'],
                    'explanation' => $item['explanation'] ?: null,
                    'difficulty' => 'sedang',
                    'status' => 'siap',
                ]);

                $usesPoints = Skd::usesOptionPoints($item['category']);
                $now = now();

                QuestionOption::insert(array_map(fn (string $text, int $i) => [
                    'question_id' => $question->id,
                    'option_text' => $text,
                    'is_correct' => ! $usesPoints && $item['correct'] === chr(65 + $i),
                    'points' => $usesPoints ? $item['points'][$i] : 0,
                    'order' => $i,
                    'created_at' => $now,
                    'updated_at' => $now,
                ], $item['options'], array_keys($item['options'])));

                $added++;
            }
        });

        return $added;
    }
}
