<?php

namespace App\Exports;

use App\Models\Question;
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
        'Section', 'Pertanyaan', 'Pembahasan', 'Topik', 'Kesulitan', 'Status',
        'Pilihan A', 'Pilihan B', 'Pilihan C', 'Pilihan D', 'Pilihan E', 'Jawaban Benar (A-E)',
    ];

    /**
     * @param  list<int>  $sectionIds  section yang boleh diekspor pengguna (mata kuliah yang ia kelola)
     */
    public function __construct(private array $sectionIds) {}

    public function collection(): Collection
    {
        return Question::with(['section:id,title', 'options'])
            ->whereIn('section_id', $this->sectionIds)
            ->orderBy('section_id')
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
        $correctLetter = '';
        $cells = [];

        foreach (range(0, 4) as $i) {
            $option = $options->get($i);
            $cells[] = $option?->option_text ?? '';

            if ($option?->is_correct) {
                $correctLetter = $letters[$i];
            }
        }

        return [
            $question->section->title ?? '',
            $question->question_text,
            $question->explanation,
            $question->topic,
            $question->difficulty,
            $question->status,
            ...$cells,
            $correctLetter,
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}
