<?php

namespace App\Exports;

use App\Models\QuizAttempt;
use App\Models\User;
use App\Services\ReportStatisticsService;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Rekap peserta untuk super admin (PRD RPT-02). NIK dan tanggal lahir tidak pernah diekspor.
 */
class PesertaRecapExport implements FromCollection, ShouldAutoSize, WithHeadings, WithStyles
{
    public function __construct(private ReportStatisticsService $statistics) {}

    public function collection(): Collection
    {
        $users = $this->statistics->pesertaQuery()
            ->with('targetAgencies:id,name')
            ->withCount(['quizAttempts as finished_count' => fn ($query) => $query->where('status', 'selesai')])
            ->orderBy('name')
            ->get();

        $latestOfficial = QuizAttempt::finished()
            ->official()
            ->whereNotNull('is_passed')
            ->whereIn('user_id', $users->pluck('id'))
            ->latest('submitted_at')
            ->get()
            ->unique('user_id')
            ->keyBy('user_id');

        $best = QuizAttempt::finished()
            ->whereIn('user_id', $users->pluck('id'))
            ->whereNotNull('is_passed')
            ->selectRaw('user_id, MAX(score) as best')
            ->groupBy('user_id')
            ->pluck('best', 'user_id');

        return $users->map(function (User $user) use ($latestOfficial, $best) {
            $latest = $latestOfficial->get($user->id);

            return [
                $user->name,
                $user->email,
                $user->statusLabel(),
                $user->educationLabel(),
                $user->major,
                $user->province,
                $user->targetAgencies->pluck('name')->implode('; '),
                $user->finished_count,
                $latest?->score_twk,
                $latest?->score_tiu,
                $latest?->score_tkp,
                $latest?->score,
                $latest ? $latest->resultLabel() : 'Belum ada',
                $best->get($user->id),
            ];
        });
    }

    public function headings(): array
    {
        return [
            'Nama', 'Email', 'Status Akun', 'Pendidikan', 'Jurusan', 'Provinsi', 'Instansi Incaran', 'Tryout Selesai',
            'TWK Resmi Terakhir', 'TIU Resmi Terakhir', 'TKP Resmi Terakhir', 'Total Resmi Terakhir', 'Status Ambang Batas', 'Total Terbaik',
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}
