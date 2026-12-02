<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Agency;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Kelola instansi beserta kuota, jumlah pelamar, dan jumlah yang sudah submit (PRD INSTANSI-01).
 * Tambah dan ubah dilakukan lewat modal di halaman daftar.
 */
class AgencyController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->string('q')->trim()->toString();

        return view('admin.agencies.index', [
            'agencies' => Agency::withCount('followers')
                ->when($search, fn ($query) => $query->where('name', 'like', "%{$search}%"))
                ->orderBy('name')
                ->paginate($this->perPage($request))
                ->withQueryString(),
            'search' => $search,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $agency = Agency::create([...$data, 'slug' => $this->uniqueSlug($data['name'])]);

        return redirect()->route('admin.agencies.index')->with('status', "Instansi \"{$agency->name}\" berhasil ditambahkan.");
    }

    public function update(Request $request, Agency $agency): RedirectResponse
    {
        $agency->update($this->validated($request));

        return redirect()->route('admin.agencies.index')->with('status', "Instansi \"{$agency->name}\" berhasil diperbarui.");
    }

    public function destroy(Agency $agency): RedirectResponse
    {
        $agency->delete();

        return back()->with('status', 'Instansi berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:200'],
            'quota' => ['required', 'integer', 'min:0', 'max:10000000'],
            'applicant_count' => ['required', 'integer', 'min:0', 'max:10000000'],
            'submitted_count' => ['required', 'integer', 'min:0', 'lte:applicant_count'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'submitted_count.lte' => 'Jumlah yang sudah submit tidak boleh melebihi jumlah pelamar.',
        ]);

        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::limit(Str::slug($name), 80, '') ?: 'instansi';
        $slug = $base;
        $suffix = 2;

        while (Agency::where('slug', $slug)->exists()) {
            $slug = "{$base}-{$suffix}";
            $suffix++;
        }

        return $slug;
    }
}
