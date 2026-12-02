<?php

namespace App\Exports;

use App\Models\Question;
use App\Support\Skd;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Ekspor bank soal dengan format kolom yang sama dengan templat impor (PRD BANK-04).
 */
class QuestionsExport implements FromCollection, ShouldAutoSize, WithHeadings, WithMapping, WithStyles
{
    public const HEADINGS = [
        'Subtes', 'Subkategori', 'Pertanyaan', 'Pembahasan', 'Kesulitan', 'Status',
        'Pilihan A', 'Pilihan B', 'Pilihan C', 'Pilihan D', 'Pilihan E', 'Jawaban Benar (TWK/TIU)',
        'Poin A', 'Poin B', 'Poin C', 'Poin D', 'Poin E',
    ];

    /**
     * @param  string|null  $category  hanya satu subtes; null = semua
     */
    public function __construct(private ?string $category = null) {}

    public function collection(): Collection
    {
        return Question::with('options')
            ->when($this->category, fn ($query, $category) => $query->where('category', $category))
            ->orderBy('category')
            ->orderBy('subcategory')
            ->orderBy('id')
            ->get();
    }

    public function headings(): array
    {
        return self::HEADINGS;
    }

    /**
     * @param  Question  $question
     * @return list<mixed>
     */
    public function map($question): array
    {
        $letters = ['A', 'B', 'C', 'D', 'E'];
        $options = $question->options->values();
        $usesPoints = $question->usesOptionPoints();
        $correctLetter = '';
        $texts = [];
        $points = [];

        foreach (range(0, Skd::OPTION_COUNT - 1) as $i) {
            $option = $options->get($i);
            $texts[] = $option?->option_text ?? '';
            $points[] = $usesPoints ? ($option?->points ?? '') : '';

            if (! $usesPoints && $option?->is_correct) {
                $correctLetter = $letters[$i];
            }
        }

        return [
            Skd::categoryLabel($question->category),
            $question->subcategoryLabel(),
            $question->question_text,
            $question->explanation,
            $question->difficulty,
            $question->status,
            ...$texts,
            $correctLetter,
            ...$points,
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}
