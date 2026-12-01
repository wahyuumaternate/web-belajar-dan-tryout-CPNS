<?php

namespace App\Http\Controllers;

use App\Models\CsContact;
use App\Models\Faq;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * FAQ dan kontak admin prodi (PRD §8.7).
 */
class HelpController extends Controller
{
    public function bantuan(Request $request): View
    {
        $search = $request->string('q')->trim()->toString();

        $faqs = Faq::where('status', 'dipublikasikan')
            ->when($search, fn ($q) => $q->where(fn ($q) => $q->where('question', 'like', "%{$search}%")->orWhere('answer', 'like', "%{$search}%")))
            ->orderBy('order')
            ->get()
            ->groupBy(fn (Faq $faq) => $faq->category ?? 'Umum');

        $contacts = CsContact::where('is_active', true)->get();

        return view('help.bantuan', compact('faqs', 'contacts', 'search'));
    }
}
