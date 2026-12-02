<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Faq;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FaqController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->string('q')->trim()->toString();
        $category = $request->string('kategori')->toString();
        $status = in_array($request->string('status')->toString(), ['draft', 'dipublikasikan'], true) ? $request->string('status')->toString() : '';

        $faqs = Faq::query()
            ->when($search, fn ($query) => $query->where(fn ($query) => $query->where('question', 'like', "%{$search}%")->orWhere('answer', 'like', "%{$search}%")))
            ->when($category !== '', fn ($query) => $query->where('category', $category))
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->orderBy('order')
            ->orderBy('id')
            ->paginate($this->perPage($request))
            ->withQueryString();

        return view('admin.faqs.index', [
            'faqs' => $faqs,
            'search' => $search,
            'category' => $category,
            'status' => $status,
            'categories' => Faq::whereNotNull('category')->where('category', '!=', '')->distinct()->orderBy('category')->pluck('category'),
            'stats' => [
                'total' => Faq::count(),
                'published' => Faq::where('status', 'dipublikasikan')->count(),
                'draft' => Faq::where('status', 'draft')->count(),
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['managed_by'] = $request->user()->id;

        Faq::create($data);

        return back()->with('status', 'FAQ berhasil ditambahkan.');
    }

    public function update(Request $request, Faq $faq): RedirectResponse
    {
        $faq->update($this->validated($request));

        return back()->with('status', 'FAQ berhasil diperbarui.');
    }

    public function destroy(Faq $faq): RedirectResponse
    {
        $faq->delete();

        return back()->with('status', 'FAQ berhasil dihapus.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'question' => ['required', 'string', 'max:500'],
            'answer' => ['required', 'string'],
            'category' => ['nullable', 'string', 'max:100'],
            'order' => ['nullable', 'integer', 'min:0'],
            'status' => ['required', 'in:draft,dipublikasikan'],
        ]);
    }
}
