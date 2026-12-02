<?php

namespace App\Http\Controllers\Admin;

use App\Exports\PesertaRecapExport;
use App\Http\Controllers\Controller;
use App\Models\ReportExport;
use App\Services\ReportStatisticsService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Dashboard laporan & ekspor rekap Excel (PRD RPT-01, RPT-02).
 */
class ReportController extends Controller
{
    public function __construct(private ReportStatisticsService $statistics) {}

    public function index(): View
    {
        return view('admin.reports.index', [
            'summary' => $this->statistics->summary(),
            'perAgency' => $this->statistics->perAgency(),
            'perProvince' => $this->statistics->perProvince(),
        ]);
    }

    public function export(Request $request): BinaryFileResponse
    {
        ReportExport::create([
            'generated_by' => $request->user()->id,
            'type' => 'rekap_peserta',
            'format' => 'xlsx',
            'created_at' => now(),
        ]);

        return Excel::download(new PesertaRecapExport($this->statistics), 'rekap-peserta-'.now()->format('Ymd-His').'.xlsx');
    }
}
