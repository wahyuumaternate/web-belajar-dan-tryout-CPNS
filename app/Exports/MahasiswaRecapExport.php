<?php

namespace App\Exports;

use App\Models\Section;
use App\Models\User;
use App\Services\LearningProgressService;
use App\Services\LearningStatisticsService;
use App\Support\SectionProgress;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Rekap seluruh mahasiswa: progres keseluruhan dan nilai kuis terbaik per section (PRD §8.6).
 */
class MahasiswaRecapExport implements FromCollection, ShouldAutoSize, WithHeadings, WithStyles
{
    /** @var Collection<int, array<string, mixed>>|null */
    private ?Collection $rows = null;

    public function __construct(
        private LearningProgressService $progress,
        private LearningStatisticsService $statistics,
    ) {}

    /** @var Collection<int, Section>|null */
    private ?Collection $sections = null;

    /**
     * @return Collection<int, Section>
     */
    public function sections(): Collection
    {
        return $this->sections ??= Section::published()
            ->whereHas('course', fn ($course) => $course->published())
            ->with('course:id,code')
            ->orderBy('course_id')
            ->ordered()
            ->get(['id', 'course_id', 'title', 'sort_order']);
    }

    /**
     * Progres setiap mahasiswa dikunci per ID section: mahasiswa hanya punya progres di mata kuliah yang ia ikuti,
     * jadi kolom section lain bernilai kosong.
     *
     * @return Collection<int, array{user: User, summary: array<string, mixed>, progress: Collection<int, SectionProgress>}>
     */
    public function rows(): Collection
    {
        if ($this->rows) {
            return $this->rows;
        }

        $students = $this->statistics->mahasiswaQuery()->orderBy('name')->get(['id', 'name', 'nim', 'email', 'status', 'created_at']);
        $progressByUser = $this->progress->forUsers($students->pluck('id'));

        return $this->rows = $students->map(fn (User $student) => [
            'user' => $student,
            'summary' => $this->progress->summarize($progressByUser->get($student->id)),
            'progress' => $progressByUser->get($student->id)->keyBy(fn (SectionProgress $item) => $item->section->id),
        ]);
    }

    public function collection(): Collection
    {
        return $this->rows()->map(function (array $row) {
            $scores = $this->sections()->map(function (Section $section) use ($row) {
                $item = $row['progress']->get($section->id);

                return match (true) {
                    $item === null => 'Tidak terdaftar',
                    $item->quiz === null => '-',
                    $item->bestScore !== null => number_format($item->bestScore, 2).($item->hasPassedQuiz ? ' (Lulus)' : ' (Belum Lulus)'),
                    default => 'Belum',
                };
            })->all();

            return [
                $row['user']->nim,
                $row['user']->name,
                $row['user']->email,
                $row['user']->status,
                $row['summary']['percent'].'%',
                $row['summary']['completed_sections'].'/'.$row['summary']['total_sections'],
                $row['summary']['completed_materials'].'/'.$row['summary']['total_materials'],
                $row['summary']['average_best_score'],
                ...$scores,
            ];
        });
    }

    public function headings(): array
    {
        return [
            'NIM', 'Nama', 'Email', 'Status Akun', 'Progres', 'Section Selesai', 'Materi Selesai', 'Rata-rata Nilai Kuis',
            ...$this->sections()->map(fn (Section $section) => 'Kuis '.$section->label())->all(),
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}
