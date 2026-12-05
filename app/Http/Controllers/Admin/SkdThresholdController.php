<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SkdThreshold;
use App\Support\Skd;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Pengaturan ambang batas SKD per tahun seleksi (PRD Aturan penilaian SKD).
 * Perubahan hanya berlaku untuk percobaan yang dinilai sesudahnya; hasil lama menyimpan ambang batasnya sendiri.
 */
class SkdThresholdController extends Controller
{
    public function index(): View
    {
        return view('admin.thresholds.index', [
            'thresholds' => SkdThreshold::orderByDesc('year')->get(),
            'active' => SkdThreshold::active(),
            'current' => SkdThreshold::current(),
            'defaults' => Skd::DEFAULT_THRESHOLDS,
            'maxScores' => collect(Skd::STANDARD_COMPOSITION)->map(fn (int $count, string $category) => Skd::maxScore($category, $count))->all(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        SkdThreshold::create($data);

        return back()->with('status', "Ambang batas tahun {$data['year']} disimpan.");
    }

    public function update(Request $request, SkdThreshold $threshold): RedirectResponse
    {
        $threshold->update($this->validated($request, $threshold));

        return back()->with('status', "Ambang batas tahun {$threshold->year} diperbarui.");
    }

    public function destroy(SkdThreshold $threshold): RedirectResponse
    {
        $threshold->delete();

        return back()->with('status', 'Ambang batas dihapus.');
    }

    /**
     * @return array{year: int, twk: int, tiu: int, tkp: int, legal_basis: ?string}
     */
    private function validated(Request $request, ?SkdThreshold $threshold = null): array
    {
        return $request->validate([
            'year' => ['required', 'integer', 'min:2000', 'max:2100', Rule::unique('skd_thresholds', 'year')->ignore($threshold?->id)],
            'twk' => ['required', 'integer', 'min:0', 'max:'.Skd::maxScore(Skd::TWK, Skd::STANDARD_COMPOSITION[Skd::TWK])],
            'tiu' => ['required', 'integer', 'min:0', 'max:'.Skd::maxScore(Skd::TIU, Skd::STANDARD_COMPOSITION[Skd::TIU])],
            'tkp' => ['required', 'integer', 'min:0', 'max:'.Skd::maxScore(Skd::TKP, Skd::STANDARD_COMPOSITION[Skd::TKP])],
            'legal_basis' => ['nullable', 'string', 'max:255'],
        ], [
            'year.unique' => 'Ambang batas untuk tahun ini sudah ada. Ubah baris yang ada.',
        ]);
    }
}
