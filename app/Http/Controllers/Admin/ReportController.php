<?php

namespace App\Http\Controllers\Admin;

use App\Exports\MahasiswaRecapExport;
use App\Http\Controllers\Controller;
use App\Models\ReportExport;
use App\Services\LearningProgressService;
use App\Services\LearningStatisticsService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Ekspor laporan rekap mahasiswa: progres & nilai kuis per section (PRD §8.6).
 */
class ReportController extends Controller
{
    public function __construct(
        private LearningProgressService $progress,
        private LearningStatisticsService $statistics,
    ) {}

    public function exportMahasiswa(Request $request): BinaryFileResponse
    {
        $this->logExport($request, 'xlsx');

        return Excel::download(new MahasiswaRecapExport($this->progress, $this->statistics), 'rekap-mahasiswa-'.now()->format('Ymd-His').'.xlsx');
    }

    public function exportMahasiswaPdf(Request $request): Response
    {
        $this->logExport($request, 'pdf');

        $export = new MahasiswaRecapExport($this->progress, $this->statistics);

        $pdf = Pdf::loadView('reports.mahasiswa-pdf', [
            'rows' => $export->rows(),
            'sections' => $export->sections(),
            'sectionRecap' => $this->statistics->sectionRecap(),
            'generatedAt' => now(),
        ])->setPaper('a4', 'landscape');

        return $pdf->download('rekap-mahasiswa-'.now()->format('Ymd-His').'.pdf');
    }

    private function logExport(Request $request, string $format): void
    {
        ReportExport::create([
            'generated_by' => $request->user()->id,
            'type' => 'rekap_mahasiswa',
            'format' => $format,
            'created_at' => now(),
        ]);
    }
}
