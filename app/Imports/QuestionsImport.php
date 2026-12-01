<?php

namespace App\Imports;

use App\Models\Question;
use App\Models\Section;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\ToCollection;

/**
 * Impor soal dari templat Excel (PRD BANK-04). Baris valid tersimpan; baris tidak valid dilaporkan
 * beserta alasannya tanpa membatalkan baris lain.
 *
 * Kolom: Section | Pertanyaan | Pembahasan | Topik | Kesulitan | Status | Pilihan A..E | Jawaban Benar
 */
class QuestionsImport implements ToCollection
{
    private const LETTERS = ['A', 'B', 'C', 'D', 'E'];

    public int $imported = 0;

    /** @var list<string> */
    public array $errors = [];

    /** @var Collection<int, Section>|null */
    private ?Collection $sections = null;

    /**
     * @param  User  $importer  soal hanya dapat diimpor ke section mata kuliah yang ia kelola
     * @param  Section|null  $defaultSection  dipakai bila kolom Section kosong (impor dari halaman section)
     */
    public function __construct(private User $importer, private ?Section $defaultSection = null) {}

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

        $sectionName = $cell(0);
        $questionText = $cell(1);
        $explanation = $cell(2);
        $topic = $cell(3);
        $difficulty = strtolower($cell(4)) ?: 'sedang';
        $status = strtolower($cell(5)) ?: 'draft';
        $optionTexts = array_map($cell, range(6, 10));
        $correctLetter = strtoupper($cell(11));

        if ($sectionName === '' && $questionText === '') {
            return null; // baris kosong
        }

        if ($questionText === '') {
            return 'kolom Pertanyaan kosong.';
        }

        $matches = $sectionName === '' && $this->defaultSection
            ? collect([$this->defaultSection])
            : $this->findSections($sectionName);

        if ($matches->isEmpty()) {
            return "section \"{$sectionName}\" tidak ditemukan di mata kuliah yang kamu ampu. Tulis judul section persis seperti di menu Section.";
        }

        if ($matches->count() > 1) {
            return "judul section \"{$sectionName}\" dipakai di lebih dari satu mata kuliah. Tulis slug section-nya (lihat alamat halaman section).";
        }

        $section = $matches->first();

        if (! array_key_exists($difficulty, Question::DIFFICULTIES)) {
            return "tingkat kesulitan \"{$difficulty}\" tidak valid (harus mudah/sedang/sulit).";
        }

        if (! array_key_exists($status, Question::STATUSES)) {
            return "status \"{$status}\" tidak valid (harus draft/siap/diarsipkan).";
        }

        $filledOptions = array_filter($optionTexts, fn (string $text) => $text !== '');

        if (count($filledOptions) < Question::MIN_OPTIONS) {
            return 'minimal 2 pilihan jawaban harus diisi.';
        }

        $correctIndex = array_search($correctLetter, self::LETTERS, true);

        if ($correctIndex === false || $optionTexts[$correctIndex] === '') {
            return 'kolom "Jawaban Benar" harus diisi A-E dan pilihan tersebut tidak boleh kosong.';
        }

        DB::transaction(function () use ($section, $questionText, $explanation, $topic, $difficulty, $status, $filledOptions, $correctIndex) {
            $question = Question::create([
                'section_id' => $section->id,
                'question_text' => $questionText,
                'explanation' => $explanation ?: null,
                'topic' => $topic ?: null,
                'difficulty' => $difficulty,
                'status' => $status,
                'created_by' => $this->importer->id,
            ]);

            $order = 0;

            foreach ($filledOptions as $originalIndex => $text) {
                $question->options()->create([
                    'option_text' => $text,
                    'is_correct' => $originalIndex === $correctIndex,
                    'order' => $order++,
                ]);
            }
        });

        $this->imported++;

        return null;
    }

    /**
     * @return Collection<int, Section>
     */
    private function findSections(string $name): Collection
    {
        $this->sections ??= Section::managedBy($this->importer)->get(['id', 'title', 'slug']);
        $needle = mb_strtolower($name);

        $bySlug = $this->sections->where('slug', $needle);

        return $bySlug->isNotEmpty()
            ? $bySlug->values()
            : $this->sections->filter(fn (Section $section) => mb_strtolower($section->title) === $needle)->values();
    }
}
