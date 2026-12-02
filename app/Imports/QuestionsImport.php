<?php

namespace App\Imports;

use App\Models\Question;
use App\Models\User;
use App\Support\Skd;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\ToCollection;

/**
 * Impor soal SKD dari templat Excel (PRD BANK-04). Baris valid tersimpan; baris tidak valid dilaporkan
 * beserta alasannya tanpa membatalkan baris lain.
 *
 * Kolom: Subtes | Subkategori | Pertanyaan | Pembahasan | Kesulitan | Status | Pilihan A..E | Jawaban Benar | Poin A..E
 */
class QuestionsImport implements ToCollection
{
    private const LETTERS = ['A', 'B', 'C', 'D', 'E'];

    public int $imported = 0;

    /** @var list<string> */
    public array $errors = [];

    public function __construct(private User $importer) {}

    public function collection(Collection $rows): void
    {
        foreach ($rows as $index => $row) {
            if ($index === 0) {
                continue; // baris heading
            }

            $error = $this->importRow($row->all());

            if ($error !== null) {
                $this->errors[] = 'Baris '.($index + 1).": {$error}";
            }
        }
    }

    /**
     * @param  array<int, mixed>  $row
     * @return string|null pesan kesalahan, atau null bila baris berhasil diimpor / kosong
     */
    private function importRow(array $row): ?string
    {
        $cell = fn (int $i) => trim((string) ($row[$i] ?? ''));

        $categoryText = $cell(0);
        $questionText = $cell(2);

        if ($categoryText === '' && $questionText === '') {
            return null; // baris kosong
        }

        $category = strtolower($categoryText);

        if (! array_key_exists($category, Skd::CATEGORIES)) {
            return "subtes \"{$categoryText}\" tidak valid (harus TWK, TIU, atau TKP).";
        }

        $subcategory = $this->findSubcategory($category, $cell(1));

        if ($subcategory === null) {
            return "subkategori \"{$cell(1)}\" tidak sesuai kisi-kisi ".Skd::categoryLabel($category).'.';
        }

        if ($questionText === '') {
            return 'kolom Pertanyaan kosong.';
        }

        $difficulty = strtolower($cell(4)) ?: 'sedang';
        $status = strtolower($cell(5)) ?: 'draft';

        if (! array_key_exists($difficulty, Question::DIFFICULTIES)) {
            return "tingkat kesulitan \"{$difficulty}\" tidak valid (harus mudah/sedang/sulit).";
        }

        if (! array_key_exists($status, Question::STATUSES)) {
            return "status \"{$status}\" tidak valid (harus draft/siap/diarsipkan).";
        }

        $optionTexts = array_map($cell, range(6, 10));

        if (in_array('', $optionTexts, true)) {
            return 'kelima pilihan jawaban (A–E) wajib diisi.';
        }

        $usesPoints = Skd::usesOptionPoints($category);
        $correctIndex = null;
        $points = [];

        if ($usesPoints) {
            foreach (range(12, 16) as $i => $column) {
                $value = $cell($column);

                if (! ctype_digit($value) || (int) $value < Skd::TKP_MIN_POINTS || (int) $value > Skd::TKP_MAX_POINTS) {
                    return 'poin pilihan '.self::LETTERS[$i].' harus angka 1–5 untuk soal TKP.';
                }

                $points[] = (int) $value;
            }
        } else {
            $correctIndex = array_search(strtoupper($cell(11)), self::LETTERS, true);

            if ($correctIndex === false) {
                return 'kolom "Jawaban Benar" harus diisi A–E untuk soal TWK/TIU.';
            }
        }

        DB::transaction(function () use ($category, $subcategory, $questionText, $cell, $difficulty, $status, $optionTexts, $usesPoints, $correctIndex, $points) {
            $question = Question::create([
                'category' => $category,
                'subcategory' => $subcategory,
                'question_text' => $questionText,
                'explanation' => $cell(3) ?: null,
                'difficulty' => $difficulty,
                'status' => $status,
                'created_by' => $this->importer->id,
            ]);

            foreach ($optionTexts as $i => $text) {
                $question->options()->create([
                    'option_text' => $text,
                    'is_correct' => ! $usesPoints && $i === $correctIndex,
                    'points' => $usesPoints ? $points[$i] : 0,
                    'order' => $i,
                ]);
            }
        });

        $this->imported++;

        return null;
    }

    /**
     * Subkategori boleh ditulis sebagai label ("Bela Negara") atau kunci ("bela-negara"), tanpa peduli huruf besar.
     */
    private function findSubcategory(string $category, string $text): ?string
    {
        $needle = mb_strtolower(trim($text));

        foreach (Skd::SUBCATEGORIES[$category] as $key => $label) {
            if ($needle === $key || $needle === mb_strtolower($label)) {
                return $key;
            }
        }

        // Singkatan umum, mis. "TIK".
        return $category === Skd::TKP && $needle === 'tik' ? 'tik' : null;
    }
}
