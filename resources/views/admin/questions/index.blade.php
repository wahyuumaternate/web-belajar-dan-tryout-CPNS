<x-layouts.dashboard active="bank-soal" title="Bank Soal">

    @php
        $selectClass = 'rounded-lg border border-slate-200 bg-white pl-3 pr-9 py-2.5 text-sm text-slate-700 focus:outline-none focus:ring-2 focus:ring-navy-500/20 focus:border-navy-500';
    @endphp

    <x-dashboard.page-heading title="Bank Soal" subtitle="Soal TWK, TIU, dan TKP sesuai kisi-kisi resmi. Impor/ekspor lewat Excel.">
        <a href="{{ route('admin.questions.template') }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Unduh templat</a>
        <a href="{{ route('admin.questions.export', ['category' => $filters['category']]) }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Ekspor Excel</a>
        <a href="{{ route('admin.questions.create', ['category' => $filters['category']]) }}" class="inline-flex items-center gap-2 rounded-lg bg-[#1E3A8A] px-4 py-2.5 text-sm font-bold text-white transition hover:bg-navy-800 whitespace-nowrap">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" d="M12 5v14M5 12h14" /></svg>
            Tambah Soal
        </a>
    </x-dashboard.page-heading>

    @if ($errors->any())
        <div class="mb-4 rounded-xl border border-danger-600/20 bg-danger-50 px-4 py-3 text-sm text-danger-600">{{ $errors->first() }}</div>
    @endif

    @if (session('importErrors'))
        <div class="mb-4 rounded-xl border border-amber-500/30 bg-amber-50 px-4 py-3 text-sm text-amber-800">
            <p class="font-semibold">Baris yang gagal diimpor:</p>
            <ul class="mt-1 list-disc pl-5 space-y-0.5">
                @foreach (session('importErrors') as $importError)
                    <li>{{ $importError }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="mb-6 grid gap-4 sm:grid-cols-3">
        @foreach (\App\Support\Skd::CATEGORIES as $category => $label)
            @php
                $ready = (int) ($readyCounts[$category] ?? 0);
                $need = \App\Support\Skd::STANDARD_COMPOSITION[$category];
            @endphp
            <a href="{{ route('admin.questions.index', ['category' => $category]) }}" class="rounded-2xl border bg-white p-5 transition hover:border-navy-200 {{ $filters['category'] === $category ? 'border-navy-700 ring-1 ring-navy-700' : 'border-slate-200' }}">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ $label }} siap</p>
                <p class="mt-1 text-2xl font-extrabold tabular-nums {{ $ready < $need ? 'text-danger-600' : 'text-slate-900' }}">{{ $ready }}</p>
                <p class="text-xs text-slate-500">1 tryout baku butuh {{ $need }}</p>
            </a>
        @endforeach
    </div>

    <form method="POST" action="{{ route('admin.questions.import') }}" enctype="multipart/form-data" class="mb-6 flex flex-wrap items-center gap-3 rounded-2xl border border-dashed border-slate-300 bg-white px-5 py-4">
        @csrf
        <label for="import-file" class="text-sm font-semibold text-slate-700">Impor dari Excel</label>
        <input id="import-file" type="file" name="file" accept=".xlsx,.xls" required class="text-sm text-slate-600">
        <button type="submit" class="rounded-lg bg-[#1E3A8A] px-4 py-2 text-sm font-bold text-white hover:bg-navy-800">Impor</button>
    </form>

    <div class="rounded-2xl bg-white border border-slate-200 overflow-hidden">
        <x-dashboard.table-search :value="$filters['q']" placeholder="Cari teks soal...">
            <x-slot:filters>
                <select name="category" @change="$el.form.submit()" class="{{ $selectClass }}">
                    <option value="">Semua subtes</option>
                    @foreach (\App\Support\Skd::CATEGORIES as $value => $label)
                        <option value="{{ $value }}" @selected($filters['category'] === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                @if ($filters['category'])
                    <select name="subcategory" @change="$el.form.submit()" class="{{ $selectClass }}">
                        <option value="">Semua subkategori</option>
                        @foreach (\App\Support\Skd::SUBCATEGORIES[$filters['category']] as $value => $label)
                            <option value="{{ $value }}" @selected($filters['subcategory'] === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                @endif
                <select name="difficulty" @change="$el.form.submit()" class="{{ $selectClass }}">
                    <option value="">Semua kesulitan</option>
                    @foreach (\App\Models\Question::DIFFICULTIES as $value => $label)
                        <option value="{{ $value }}" @selected($filters['difficulty'] === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <select name="status" @change="$el.form.submit()" class="{{ $selectClass }}">
                    <option value="">Semua status</option>
                    @foreach (\App\Models\Question::STATUSES as $value => $label)
                        <option value="{{ $value }}" @selected($filters['status'] === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </x-slot:filters>
        </x-dashboard.table-search>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500 border-b border-slate-200">
                    <tr>
                        <th class="px-5 py-3.5">Soal</th>
                        <th class="px-5 py-3.5">Subtes</th>
                        <th class="px-5 py-3.5">Kesulitan</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($questions as $question)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-5 py-3.5 max-w-xl">
                                <p class="line-clamp-2 text-slate-800">{{ $question->question_text }}</p>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <p class="font-semibold text-slate-900">{{ $question->categoryLabel() }}</p>
                                <p class="text-xs text-slate-500">{{ $question->subcategoryLabel() }}</p>
                            </td>
                            <td class="px-5 py-3.5 text-slate-600">{{ $question->difficultyLabel() }}</td>
                            <td class="px-5 py-3.5">
                                <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $question->status === 'siap' ? 'bg-success-50 text-success-600' : 'bg-slate-100 text-slate-600' }}">{{ $question->statusLabel() }}</span>
                            </td>
                            <td class="px-5 py-3.5">
                                <x-dashboard.row-actions
                                    :edit-url="route('admin.questions.edit', $question)"
                                    :delete-action="route('admin.questions.destroy', $question)"
                                    delete-confirm="Soal ini akan dihapus permanen. Soal yang sudah dipakai tryout tidak dapat dihapus."
                                    delete-title="Hapus soal?"
                                />
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="p-0"><x-dashboard.empty-state title="Belum ada soal." message="Tambah soal satu per satu atau impor dari templat Excel." /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($questions->hasPages())
            <div class="px-5 py-4 border-t border-slate-200">{{ $questions->links() }}</div>
        @endif
    </div>

</x-layouts.dashboard>
