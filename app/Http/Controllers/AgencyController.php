<?php

namespace App\Http\Controllers;

use App\Models\Agency;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Daftar instansi (nama, kuota, pelamar, sudah submit) bagi peserta, serta pilihan instansi incaran (PRD AUTH-03).
 */
class AgencyController extends Controller
{
    /** @var array<string, array{0: string, 1: string, 2: string}> urutan => [kolom, arah, label] */
    public const SORTS = [
        'nama' => ['name', 'asc', 'Nama A–Z'],
        'kuota' => ['quota', 'desc', 'Kuota terbanyak'],
        'pelamar' => ['applicant_count', 'desc', 'Pelamar terbanyak'],
        'submit' => ['submitted_count', 'desc', 'Submit terbanyak'],
    ];

    public function index(Request $request): View
    {
        $search = trim($request->string('q')->toString());
        $sort = array_key_exists($request->string('urut')->toString(), self::SORTS) ? $request->string('urut')->toString() : 'nama';
        [$column, $direction] = self::SORTS[$sort];
        $user = $request->user();

        return view('instansi.index', [
            'agencies' => Agency::active()
                ->when($search !== '', fn ($query) => $query->where('name', 'like', "%{$search}%"))
                ->orderBy($column, $direction)
                ->orderBy('name')
                ->paginate(50)
                ->withQueryString(),
            'myAgencies' => $user->targetAgencies()->orderBy('name')->get(),
            'myAgencyIds' => $user->targetAgencies()->pluck('agencies.id')->all(),
            'totals' => Agency::active()->selectRaw('COUNT(*) as agencies, COALESCE(SUM(quota),0) as quota, COALESCE(SUM(applicant_count),0) as applicants, COALESCE(SUM(submitted_count),0) as submitted')->first(),
            'search' => $search,
            'sort' => $sort,
        ]);
    }

    /**
     * Simpan hingga tiga instansi incaran; dapat diubah kapan saja.
     */
    public function updateTargets(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'agencies' => ['nullable', 'array', 'max:'.User::MAX_TARGET_AGENCIES],
            'agencies.*' => ['integer', 'distinct', Rule::exists('agencies', 'id')->where('is_active', true)],
        ], [
            'agencies.max' => 'Pilih paling banyak '.User::MAX_TARGET_AGENCIES.' instansi incaran.',
        ]);

        $request->user()->targetAgencies()->sync($data['agencies'] ?? []);

        return back()->with('status', 'Instansi incaran diperbarui.');
    }

    public function toggleTarget(Request $request, Agency $agency): RedirectResponse
    {
        abort_unless($agency->is_active, 404);

        $user = $request->user();

        if ($user->targetAgencies()->whereKey($agency->id)->exists()) {
            $user->targetAgencies()->detach($agency->id);

            return back()->with('status', "{$agency->name} dihapus dari instansi incaran.");
        }

        if ($user->targetAgencies()->count() >= User::MAX_TARGET_AGENCIES) {
            return back()->with('error', 'Instansi incaran maksimal '.User::MAX_TARGET_AGENCIES.'. Hapus salah satu terlebih dahulu.');
        }

        $user->targetAgencies()->attach($agency->id);

        return back()->with('status', "{$agency->name} ditambahkan ke instansi incaran.");
    }
}
