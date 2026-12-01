<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CsContact;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CsContactController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->string('q')->trim()->toString();

        $contacts = CsContact::when($search, fn ($query) => $query->where('label', 'like', "%{$search}%"))
            ->latest()
            ->paginate($this->perPage($request))
            ->withQueryString();

        return view('admin.cs-contacts.index', compact('contacts', 'search'));
    }

    public function store(Request $request): RedirectResponse
    {
        CsContact::create($this->validated($request) + ['is_active' => true]);

        return back()->with('status', 'Kontak CS berhasil ditambahkan.');
    }

    public function update(Request $request, CsContact $csContact): RedirectResponse
    {
        $csContact->update($this->validated($request));

        return back()->with('status', 'Kontak CS berhasil diperbarui.');
    }

    public function destroy(CsContact $csContact): RedirectResponse
    {
        $csContact->delete();

        return back()->with('status', 'Kontak CS berhasil dihapus.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'label' => ['required', 'string', 'max:100'],
            'phone_number' => ['required', 'string', 'max:20'],
        ]);
    }
}
