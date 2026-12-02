<x-layouts.dashboard active="faq" title="FAQ">

    @php
        $fieldClass = 'block w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-navy-500/20 focus:border-navy-500';
        $emptyForm = ['action' => route('admin.faqs.store'), 'method' => 'POST', 'key' => 'baru', 'question' => '', 'answer' => '', 'category' => '', 'order' => 0, 'status' => 'dipublikasikan'];
        $reopen = $errors->any() && old('_modal_faq') !== null;
        $initialForm = $reopen ? [
            'action' => old('_modal_faq') === 'baru' ? route('admin.faqs.store') : route('admin.faqs.update', old('_modal_faq')),
            'method' => old('_modal_faq') === 'baru' ? 'POST' : 'PUT',
            'key' => old('_modal_faq'),
            'question' => old('question', ''),
            'answer' => old('answer', ''),
            'category' => old('category', ''),
            'order' => old('order', 0),
            'status' => old('status', 'dipublikasikan'),
        ] : $emptyForm;
        $chip = fn (bool $active) => 'inline-flex items-center rounded-full px-3.5 py-1.5 text-xs font-bold transition '.($active ? 'bg-[#1E3A8A] text-white' : 'bg-white text-slate-600 ring-1 ring-slate-200 hover:bg-slate-50');
    @endphp

    <div x-data="{
        form: @js($initialForm),
        empty: @js($emptyForm),
        openId: null,
        get isNew() { return this.form.key === 'baru' },
        create() { this.form = { ...this.empty }; this.$dispatch('open-modal', 'faq-form') },
        edit(faq) { this.form = { ...faq }; this.$dispatch('open-modal', 'faq-form') },
    }">
        <x-dashboard.page-heading title="FAQ" subtitle="Pertanyaan yang sering diajukan peserta, tampil di halaman Bantuan.">
            <button type="button" @click="create()" class="inline-flex items-center gap-2 rounded-lg bg-[#1E3A8A] px-4 py-2.5 text-sm font-bold text-white transition hover:bg-navy-800 whitespace-nowrap">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" d="M12 5v14M5 12h14" /></svg>
                Tambah FAQ
            </button>
        </x-dashboard.page-heading>

        <div class="grid gap-4 sm:grid-cols-3">
            <x-dashboard.stat-card label="Total FAQ" :value="$stats['total']" tone="navy">
                <x-slot:icon><path d="M9.879 7.519c1.171-1.025 3.071-1.025 4.242 0 1.172 1.025 1.172 2.687 0 3.712-.203.179-.43.326-.67.442-.745.361-1.45.999-1.45 1.827v.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 5.25h.008v.008H12v-.008Z" /></x-slot:icon>
            </x-dashboard.stat-card>
            <x-dashboard.stat-card label="Dipublikasikan" :value="$stats['published']" tone="success">
                <x-slot:icon><path d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" /></x-slot:icon>
            </x-dashboard.stat-card>
            <x-dashboard.stat-card label="Draft" :value="$stats['draft']" tone="amber">
                <x-slot:icon><path d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Z" /></x-slot:icon>
            </x-dashboard.stat-card>
        </div>

        <div class="mt-6 rounded-2xl border border-slate-200 bg-white">
            <form method="GET" class="flex flex-wrap items-center gap-3 border-b border-slate-100 p-4">
                <div class="relative min-w-56 flex-1">
                    <svg class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" d="m21 21-3.5-3.5M17 10a7 7 0 1 1-14 0 7 7 0 0 1 14 0Z" /></svg>
                    <input type="search" name="q" value="{{ $search }}" placeholder="Cari pertanyaan atau jawaban..." aria-label="Cari FAQ" class="block w-full rounded-lg border border-slate-300 py-2.5 pl-10 pr-3 text-sm focus:outline-none focus:ring-2 focus:ring-navy-500/20 focus:border-navy-500">
                </div>
                @if ($category !== '')<input type="hidden" name="kategori" value="{{ $category }}">@endif
                @if ($status !== '')<input type="hidden" name="status" value="{{ $status }}">@endif
                <button class="rounded-lg bg-slate-100 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-200">Cari</button>
            </form>

            <div class="flex flex-wrap items-center gap-2 border-b border-slate-100 px-4 py-3">
                <a href="{{ route('admin.faqs.index', array_filter(['q' => $search, 'status' => $status])) }}" class="{{ $chip($category === '') }}">Semua kategori</a>
                @foreach ($categories as $item)
                    <a href="{{ route('admin.faqs.index', array_filter(['q' => $search, 'status' => $status, 'kategori' => $item])) }}" class="{{ $chip($category === $item) }}">{{ $item }}</a>
                @endforeach
                <span class="mx-1 hidden h-5 w-px bg-slate-200 sm:block" aria-hidden="true"></span>
                @foreach (['' => 'Semua status', 'dipublikasikan' => 'Dipublikasikan', 'draft' => 'Draft'] as $value => $label)
                    <a href="{{ route('admin.faqs.index', array_filter(['q' => $search, 'kategori' => $category, 'status' => $value])) }}" class="{{ $chip($status === $value) }}">{{ $label }}</a>
                @endforeach
            </div>

            <ul class="divide-y divide-slate-100">
                @forelse ($faqs as $faq)
                    @php
                        $editData = ['action' => route('admin.faqs.update', $faq), 'method' => 'PUT', 'key' => (string) $faq->id, 'question' => $faq->question, 'answer' => $faq->answer, 'category' => $faq->category ?? '', 'order' => $faq->order, 'status' => $faq->status];
                    @endphp
                    <li>
                        <div class="flex items-start gap-3 px-4 py-4 sm:px-5">
                            <button type="button" @click="openId = openId === {{ $faq->id }} ? null : {{ $faq->id }}" :aria-expanded="openId === {{ $faq->id }}" class="group flex min-w-0 flex-1 items-start gap-3 text-left">
                                <span class="mt-0.5 flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-navy-50 text-xs font-extrabold text-navy-700">{{ $faq->order }}</span>
                                <span class="min-w-0 flex-1">
                                    <span class="block font-semibold text-slate-900 group-hover:text-navy-700">{{ $faq->question }}</span>
                                    <span class="mt-1 flex flex-wrap items-center gap-2 text-xs">
                                        @if ($faq->category)
                                            <span class="rounded-full bg-slate-100 px-2 py-0.5 font-semibold text-slate-600">{{ $faq->category }}</span>
                                        @endif
                                        <span class="rounded-full px-2 py-0.5 font-semibold {{ $faq->status === 'dipublikasikan' ? 'bg-success-50 text-success-600' : 'bg-amber-50 text-amber-700' }}">{{ $faq->status === 'dipublikasikan' ? 'Dipublikasikan' : 'Draft' }}</span>
                                    </span>
                                </span>
                                <svg class="mt-1 h-4 w-4 shrink-0 text-slate-400 transition motion-reduce:transition-none" :class="openId === {{ $faq->id }} && 'rotate-180'" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m19 9-7 7-7-7" /></svg>
                            </button>
                            <x-dashboard.row-actions :delete-action="route('admin.faqs.destroy', $faq)" delete-confirm="Pertanyaan ini akan dihapus dari halaman bantuan." delete-title="Hapus FAQ?">
                                <x-icon-button icon="edit" label="Ubah" @click="edit({{ \Illuminate\Support\Js::from($editData) }})" />
                            </x-dashboard.row-actions>
                        </div>
                        <div x-show="openId === {{ $faq->id }}" x-cloak class="px-4 pb-5 sm:pl-[3.75rem] sm:pr-5">
                            <p class="whitespace-pre-line rounded-xl bg-slate-50 px-4 py-3 text-sm leading-relaxed text-slate-700">{{ $faq->answer }}</p>
                        </div>
                    </li>
                @empty
                    <li><x-dashboard.empty-state title="Belum ada FAQ." message="Tambahkan pertanyaan yang sering ditanyakan peserta." /></li>
                @endforelse
            </ul>

            @if ($faqs->hasPages())
                <div class="border-t border-slate-100 px-5 py-4">{{ $faqs->links() }}</div>
            @endif
        </div>

        <x-modal name="faq-form" :show="$reopen" max-width="xl" focusable>
            <form method="POST" :action="form.action" class="p-6">
                @csrf
                <input type="hidden" name="_method" :value="form.method">
                <input type="hidden" name="_modal_faq" :value="form.key">

                <div class="flex items-start justify-between gap-4">
                    <h2 class="text-lg font-extrabold tracking-tight text-slate-900" x-text="isNew ? 'Tambah FAQ' : 'Ubah FAQ'"></h2>
                    <button type="button" @click="$dispatch('close-modal', 'faq-form')" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-600" aria-label="Tutup">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" /></svg>
                    </button>
                </div>

                <div class="mt-5 space-y-4">
                    <div>
                        <label for="faq-question" class="mb-1.5 block text-sm font-semibold text-slate-700">Pertanyaan <span class="text-danger-600">*</span></label>
                        <input id="faq-question" name="question" x-model="form.question" required maxlength="500" class="{{ $fieldClass }}">
                        <x-input-error :messages="$errors->get('question')" class="mt-1.5" />
                    </div>
                    <div>
                        <label for="faq-answer" class="mb-1.5 block text-sm font-semibold text-slate-700">Jawaban <span class="text-danger-600">*</span></label>
                        <textarea id="faq-answer" name="answer" x-model="form.answer" rows="5" required class="{{ $fieldClass }}"></textarea>
                        <x-input-error :messages="$errors->get('answer')" class="mt-1.5" />
                    </div>
                    <div class="grid gap-4 sm:grid-cols-3">
                        <div>
                            <label for="faq-category" class="mb-1.5 block text-sm font-semibold text-slate-700">Kategori</label>
                            <input id="faq-category" name="category" x-model="form.category" list="faq-categories" maxlength="100" placeholder="mis. Tryout" class="{{ $fieldClass }}">
                            <datalist id="faq-categories">
                                @foreach ($categories as $item)<option value="{{ $item }}">@endforeach
                            </datalist>
                        </div>
                        <div>
                            <label for="faq-order" class="mb-1.5 block text-sm font-semibold text-slate-700">Urutan</label>
                            <input id="faq-order" type="number" min="0" name="order" x-model="form.order" class="{{ $fieldClass }}">
                        </div>
                        <div>
                            <label for="faq-status" class="mb-1.5 block text-sm font-semibold text-slate-700">Status</label>
                            <select id="faq-status" name="status" x-model="form.status" class="{{ $fieldClass }}">
                                <option value="dipublikasikan">Dipublikasikan</option>
                                <option value="draft">Draft</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="mt-6 flex justify-end gap-2">
                    <button type="button" @click="$dispatch('close-modal', 'faq-form')" class="rounded-lg px-4 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-100">Batal</button>
                    <button type="submit" class="rounded-lg bg-[#1E3A8A] px-5 py-2.5 text-sm font-bold text-white hover:bg-navy-800" x-text="isNew ? 'Simpan FAQ' : 'Simpan Perubahan'"></button>
                </div>
            </form>
        </x-modal>
    </div>

</x-layouts.dashboard>
