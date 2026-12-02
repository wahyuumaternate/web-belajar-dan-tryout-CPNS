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
    public function index(Request $request): View
    {
        $search = trim($request->string('q')->toString());

        return view('instansi.index', [
            'agencies' => Agency::active()
                ->when($search !== '', fn ($query) => $query->where('name', 'like', "%{$search}%"))
                ->orderBy('name')
                ->paginate(50)
                ->withQueryString(),
            'myAgencyIds' => $request->user()->targetAgencies()->pluck('agencies.id')->all(),
            'search' => $search,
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
