<x-layouts.dashboard active="mata-kuliah" :title="$section->title">

    @php
        $user = auth()->user();
        $quiz = $section->quiz;
        $selectClass = 'rounded-lg border border-slate-300 bg-white pl-3 pr-9 py-2.5 text-sm text-slate-700 focus:outline-none focus:ring-2 focus:ring-navy-500/20 focus:border-navy-500';

        $tabIcons = [
            'materi' => '<path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25" />',
            'soal' => '<path stroke-linecap="round" stroke-linejoin="round" d="M9.879 7.519c1.171-1.025 3.071-1.025 4.242 0 1.172 1.025 1.172 2.687 0 3.712-.203.179-.43.326-.67.442-.745.361-1.45.999-1.45 1.827v.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 5.25h.008v.008H12v-.008Z" />',
            'kuis' => '<path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2M9 5a2 2 0 0 0 2 2h2a2 2 0 0 0 2-2M9 5a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2m-6 9 2 2 4-4" />',
        ];
        $tabs = array_filter([
            'materi' => $user->can('kelola-materi') ? ['Materi', $counts['materi']] : null,
            'soal' => $user->can('kelola-bank-soal') ? ['Bank soal', $counts['soal']] : null,
            'kuis' => $user->can('kelola-kuis') ? ['Kuis', null] : null,
        ]);

        $typeStyles = [
            'artikel' => ['bg-navy-50 text-navy-700', '<path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />'],
            'dokumen' => ['bg-danger-50 text-danger-600', '<path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />'],
            'presentasi' => ['bg-amber-50 text-amber-700', '<path stroke-linecap="round" stroke-linejoin="round" d="M3.75 3v11.25A2.25 2.25 0 0 0 6 16.5h2.25M3.75 3h-1.5m1.5 0h16.5m0 0h1.5m-1.5 0v11.25A2.25 2.25 0 0 1 18 16.5h-2.25m-7.5 0h7.5m-7.5 0-1 3m8.5-3 1 3m0 0 .5 1.5m-.5-1.5h-9.5m0 0-.5 1.5M9 11.25v-5.5m3 5.5V8.25m3 3v-2" />'],
            'video' => ['bg-sky-50 text-sky-700', '<path stroke-linecap="round" stroke-linejoin="round" d="m15.75 10.5 4.72-4.72a.75.75 0 0 1 1.28.53v11.38a.75.75 0 0 1-1.28.53l-4.72-4.72M4.5 18.75h9a2.25 2.25 0 0 0 2.25-2.25v-9a2.25 2.25 0 0 0-2.25-2.25h-9A2.25 2.25 0 0 0 2.25 7.5v9a2.25 2.25 0 0 0 2.25 2.25Z" />'],
            'gambar' => ['bg-success-50 text-success-600', '<path stroke-linecap="round" stroke-linejoin="round" d="m2.25 15.75 5.159-5.159a2.25 2.25 0 0 1 3.182 0l5.159 5.159m-1.5-1.5 1.409-1.409a2.25 2.25 0 0 1 3.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 0 0 1.5-1.5V6a1.5 1.5 0 0 0-1.5-1.5H3.75A1.5 1.5 0 0 0 2.25 6v12a1.5 1.5 0 0 0 1.5 1.5Zm10.5-11.25h.008v.008h-.008V8.25Zm.375 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Z" />'],
            'tautan' => ['bg-slate-100 text-slate-600', '<path stroke-linecap="round" stroke-linejoin="round" d="M13.19 8.688a4.5 4.5 0 0 1 1.242 7.244l-4.5 4.5a4.5 4.5 0 0 1-6.364-6.364l1.757-1.757m13.35-.622 1.757-1.757a4.5 4.5 0 0 0-6.364-6.364l-4.5 4.5a4.5 4.5 0 0 0 1.242 7.244" />'],
        ];

        $difficultyStyles = ['mudah' => 'bg-success-50 text-success-600', 'sedang' => 'bg-amber-50 text-amber-700', 'sulit' => 'bg-danger-50 text-danger-600'];

        $quizReady = $quiz && $counts['soal_siap'] >= $quiz->question_count;
        $readyPercent = $quiz && $quiz->question_count > 0 ? min(100, (int) round($counts['soal_siap'] / $quiz->question_count * 100)) : 0;
    @endphp

    @foreach (['question', 'file', 'section'] as $errorKey)
        @if ($errors->has($errorKey))
            <div class="mb-4 rounded-xl border border-danger-600/20 bg-danger-50 px-4 py-3 text-sm text-danger-600">{{ $errors->first($errorKey) }}</div>
        @endif
    @endforeach

    @if (session('importErrors'))
        <div class="mb-4 rounded-xl border border-danger-600/20 bg-danger-50 px-4 py-3 text-sm text-danger-600">
            <p class="font-semibold mb-1">Baris yang gagal diimpor:</p>
            <ul class="list-disc list-inside space-y-0.5">
                @foreach (session('importErrors') as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <nav class="mb-4 flex flex-wrap items-center gap-1.5 text-sm text-slate-500" aria-label="Breadcrumb">
        <a href="{{ route('admin.courses.index') }}" class="hover:text-navy-700">Mata kuliah</a>
        <svg class="h-3.5 w-3.5 text-slate-300" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m9 5 7 7-7 7" /></svg>
        <a href="{{ route('admin.courses.show', $section->course) }}" class="hover:text-navy-700">{{ $section->course->name }}</a>
        <svg class="h-3.5 w-3.5 text-slate-300" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m9 5 7 7-7 7" /></svg>
        <span class="font-medium text-slate-700">Section {{ $section->sort_order }}</span>
    </nav>

    {{-- Kepala section --}}
    <section class="mb-6 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm shadow-slate-200/60">
        <div class="flex flex-col gap-5 p-6 lg:flex-row lg:items-start lg:justify-between lg:p-8">
            <div class="flex min-w-0 gap-4">
                <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-[#1E3A8A] text-2xl font-extrabold text-white shadow-md shadow-navy-800/20">{{ $section->sort_order }}</span>
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="rounded-full bg-navy-50 px-2.5 py-0.5 text-xs font-semibold text-navy-700">{{ $section->course->code }}</span>
                        <x-learning.status-badge :status="$section->status" />
                    </div>
                    <h1 class="mt-2 text-2xl font-extrabold tracking-tight text-slate-900 lg:text-3xl">{{ $section->title }}</h1>
                    @if ($section->description)
                        <p class="mt-1.5 max-w-2xl text-sm leading-relaxed text-slate-500">{{ $section->description }}</p>
                    @endif
                </div>
            </div>

            <div class="flex shrink-0 items-center gap-1.5">
                <x-icon-button :href="route('belajar.show', $section)" icon="eye" label="Pratinjau seperti mahasiswa" tone="neutral" />
                @can('kelola-materi')
                    <x-icon-button :href="route('admin.sections.edit', $section)" icon="edit" label="Ubah section" />
                    <form method="POST" action="{{ route('admin.sections.destroy', $section) }}" data-confirm="Section ini akan dihapus beserta seluruh materi, soal, dan kuisnya. Tindakan ini tidak dapat dibatalkan." data-confirm-title="Hapus section?" data-confirm-button="Ya, hapus section" class="inline-flex">
                        @csrf
                        @method('DELETE')
                        <x-icon-button type="submit" icon="delete" label="Hapus section" tone="danger" />
                    </form>
                @endcan
            </div>
        </div>

        <dl class="grid grid-cols-2 divide-slate-100 border-t border-slate-100 bg-slate-50/60 lg:grid-cols-4 lg:divide-x">
            <div class="px-6 py-4">
                <dt class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Materi terbit</dt>
                <dd class="mt-1 text-xl font-bold tabular-nums text-slate-900">{{ $counts['materi_terbit'] }}<span class="text-sm font-medium text-slate-400"> / {{ $counts['materi'] }}</span></dd>
            </div>
            <div class="px-6 py-4">
                <dt class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Soal siap</dt>
                <dd class="mt-1 text-xl font-bold tabular-nums text-slate-900">{{ $counts['soal_siap'] }}<span class="text-sm font-medium text-slate-400"> / {{ $counts['soal'] }}</span></dd>
            </div>
            <div class="px-6 py-4">
                <dt class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Kuis</dt>
                <dd class="mt-1.5">
                    @if ($quiz)
                        <x-learning.status-badge :status="$quiz->status" />
                        <span class="ml-1 text-xs text-slate-500">{{ $quiz->question_count }} soal · {{ $quiz->duration_minutes }} mnt</span>
                    @else
                        <span class="text-sm font-medium text-slate-400">Belum diatur</span>
                    @endif
                </dd>
            </div>
            <div class="px-6 py-4">
                <dt class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Kesiapan soal kuis</dt>
                <dd class="mt-1.5">
                    @if ($quiz)
                        <div class="flex items-center gap-2">
                            <div class="h-2 flex-1 overflow-hidden rounded-full bg-slate-200">
                                <div @class(['h-full rounded-full', 'bg-success-600' => $quizReady, 'bg-amber-500' => ! $quizReady]) style="width: {{ $readyPercent }}%"></div>
                            </div>
                            <span @class(['text-xs font-semibold tabular-nums', 'text-success-600' => $quizReady, 'text-amber-700' => ! $quizReady])>{{ $readyPercent }}%</span>
                        </div>
                    @else
                        <span class="text-sm font-medium text-slate-400">—</span>
                    @endif
                </dd>
            </div>
        </dl>
    </section>

    {{-- Tab --}}
    <div class="mb-5 flex gap-1 overflow-x-auto rounded-xl bg-slate-100 p-1" role="tablist" aria-label="Isi section">
        @foreach ($tabs as $key => [$label, $count])
            <a
                href="{{ route('admin.sections.show', ['section' => $section, 'tab' => $key]) }}"
                role="tab"
                aria-selected="{{ $tab === $key ? 'true' : 'false' }}"
                @class([
                    'inline-flex flex-1 items-center justify-center gap-2 whitespace-nowrap rounded-lg px-4 py-2 text-sm font-semibold transition sm:flex-none',
                    'bg-white text-navy-800 shadow-sm' => $tab === $key,
                    'text-slate-500 hover:text-slate-800' => $tab !== $key,
                ])
            >
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">{!! $tabIcons[$key] !!}</svg>
                {{ $label }}
                @if ($count !== null)
                    <span @class([
                        'rounded-full px-2 py-0.5 text-xs tabular-nums',
                        'bg-navy-50 text-navy-700' => $tab === $key,
                        'bg-slate-200 text-slate-600' => $tab !== $key,
                    ])>{{ $count }}</span>
                @endif
            </a>
        @endforeach
    </div>

    @if ($tab === 'materi')
        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
                <div>
                    <h2 class="font-bold text-slate-900">Materi</h2>
                    <p class="text-xs text-slate-500">Mahasiswa mempelajari materi sesuai nomor urut. Hanya materi Dipublikasikan yang tampil.</p>
                </div>
                <a href="{{ route('admin.materi-belajar.create', ['section' => $section->id]) }}" class="inline-flex items-center gap-2 rounded-lg bg-[#1E3A8A] px-4 py-2.5 text-sm font-bold text-white transition hover:bg-navy-800">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" d="M12 5v14M5 12h14" /></svg>
                    Tambah Materi
                </a>
            </div>

            @if ($materials->isEmpty())
                <div class="px-6 py-14 text-center">
                    <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-navy-50 text-navy-700">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">{!! $tabIcons['materi'] !!}</svg>
                    </span>
                    <p class="mt-3 font-semibold text-slate-900">Belum ada materi</p>
                    <p class="mt-1 text-sm text-slate-500">Tambahkan teks, PDF, presentasi, video, gambar, atau tautan untuk section ini.</p>
                </div>
            @else
                <ol class="divide-y divide-slate-100">
                    @foreach ($materials as $material)
                        @php [$typeClass, $typeIcon] = $typeStyles[$material->type] ?? $typeStyles['tautan']; @endphp
                        <li class="flex items-center gap-4 px-5 py-3.5 transition-colors hover:bg-slate-50/70">
                            <span class="w-6 shrink-0 text-center text-sm font-bold tabular-nums text-slate-400">{{ $material->sort_order }}</span>
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl {{ $typeClass }}">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24" aria-hidden="true">{!! $typeIcon !!}</svg>
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate font-semibold text-slate-900">{{ $material->title }}</p>
                                <p class="truncate text-xs text-slate-500">
                                    {{ $material->typeLabel() }}@if ($material->description) · {{ $material->description }}@endif
                                </p>
                            </div>
                            <x-learning.status-badge :status="$material->status" class="hidden sm:inline-flex" />
                            <x-dashboard.row-actions
                                :edit-url="route('admin.materi-belajar.edit', $material)"
                                :delete-action="route('admin.materi-belajar.destroy', $material)"
                                delete-confirm="Materi ini dan berkasnya akan dihapus permanen."
                                delete-title="Hapus materi?"
                                edit-label="Ubah materi"
                                delete-label="Hapus materi"
                            >
                                <x-icon-button :href="route('materi.show', $material)" icon="eye" label="Lihat materi" tone="neutral" />
                            </x-dashboard.row-actions>
                        </li>
                    @endforeach
                </ol>
            @endif
        </div>
    @elseif ($tab === 'soal')
        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white" x-data="{ showTransfer: {{ $errors->has('file') || session('importErrors') ? 'true' : 'false' }} }">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
                <div>
                    <h2 class="font-bold text-slate-900">Bank soal</h2>
                    <p class="text-xs text-slate-500">{{ $counts['soal_siap'] }} dari {{ $counts['soal'] }} soal berstatus Siap. Hanya soal Siap yang diambil kuis section.</p>
                </div>
                <div class="flex items-center gap-2">
                    <button type="button" @click="showTransfer = !showTransfer" :aria-expanded="showTransfer" class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5m-13.5-9L12 3m0 0 4.5 4.5M12 3v13.5" /></svg>
                        Impor / ekspor
                        <svg class="h-3.5 w-3.5 transition" :class="showTransfer && 'rotate-180'" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m19 9-7 7-7-7" /></svg>
                    </button>
                    <a href="{{ route('admin.questions.create', ['section' => $section->id]) }}" class="inline-flex items-center gap-2 rounded-lg bg-[#1E3A8A] px-4 py-2.5 text-sm font-bold text-white transition hover:bg-navy-800">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" d="M12 5v14M5 12h14" /></svg>
                        Tambah Soal
                    </a>
                </div>
            </div>

            <div x-show="showTransfer" x-cloak x-transition.opacity class="border-b border-slate-100 bg-slate-50/70 px-5 py-4">
                <div class="flex flex-wrap items-center gap-3">
                    <a href="{{ route('admin.questions.template') }}" class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">Unduh templat</a>
                    <a href="{{ route('admin.questions.export', ['section' => $section->id]) }}" class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">Ekspor soal section ini</a>

                    <form method="POST" action="{{ route('admin.questions.import') }}" enctype="multipart/form-data" class="flex min-w-[18rem] flex-1 items-center gap-2">
                        @csrf
                        <input type="hidden" name="section" value="{{ $section->id }}">
                        <x-file-input name="file" accept=".xlsx,.xls" required compact hint="Excel sesuai templat; kolom Section boleh dikosongkan untuk section ini." />
                        <button type="submit" class="whitespace-nowrap rounded-lg bg-[#1E3A8A] px-4 py-2.5 text-sm font-bold text-white transition hover:bg-navy-800">Impor Excel</button>
                    </form>
                </div>
            </div>

            <x-dashboard.table-search :value="$search" placeholder="Cari teks pertanyaan atau topik...">
                <x-slot:filters>
                    <input type="hidden" name="tab" value="soal">
                    <select name="difficulty" @change="$el.form.submit()" class="{{ $selectClass }}">
                        <option value="">Semua Kesulitan</option>
                        @foreach (\App\Models\Question::DIFFICULTIES as $value => $label)
                            <option value="{{ $value }}" @selected($difficulty === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <select name="status" @change="$el.form.submit()" class="{{ $selectClass }}">
                        <option value="">Semua Status</option>
                        @foreach (\App\Models\Question::STATUSES as $value => $label)
                            <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </x-slot:filters>
            </x-dashboard.table-search>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="w-14 px-5 py-3.5">No</th>
                            <th class="px-5 py-3.5">Pertanyaan</th>
                            <th class="px-5 py-3.5">Kesulitan</th>
                            <th class="px-5 py-3.5 text-center">Pilihan</th>
                            <th class="px-5 py-3.5">Status</th>
                            <th class="px-5 py-3.5"><span class="sr-only">Aksi</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($questions as $question)
                            <tr class="align-top transition-colors hover:bg-slate-50/70">
                                <td class="px-5 py-4 font-bold tabular-nums text-slate-400">{{ $questions->firstItem() + $loop->index }}</td>
                                <td class="max-w-xl px-5 py-4">
                                    <p class="line-clamp-2 font-medium leading-relaxed text-slate-900">{{ $question->question_text }}</p>
                                    <div class="mt-1.5 flex flex-wrap items-center gap-1.5">
                                        @if ($question->topic)
                                            <span class="rounded-md bg-slate-100 px-1.5 py-0.5 text-[11px] font-medium text-slate-600">{{ $question->topic }}</span>
                                        @endif
                                        @if ($question->image_path)
                                            <span class="inline-flex items-center gap-1 rounded-md bg-sky-50 px-1.5 py-0.5 text-[11px] font-medium text-sky-700">
                                                <svg class="h-3 w-3" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m2.25 15.75 5.159-5.159a2.25 2.25 0 0 1 3.182 0l5.159 5.159m-1.5-1.5 1.409-1.409a2.25 2.25 0 0 1 3.182 0l2.909 2.909M3.75 19.5h16.5a1.5 1.5 0 0 0 1.5-1.5V6a1.5 1.5 0 0 0-1.5-1.5H3.75A1.5 1.5 0 0 0 2.25 6v12a1.5 1.5 0 0 0 1.5 1.5Z" /></svg>
                                                Bergambar
                                            </span>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-5 py-4">
                                    <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $difficultyStyles[$question->difficulty] ?? 'bg-slate-100 text-slate-600' }}">{{ $question->difficultyLabel() }}</span>
                                </td>
                                <td class="px-5 py-4 text-center tabular-nums text-slate-600">{{ $question->options_count }}</td>
                                <td class="px-5 py-4"><x-learning.status-badge :status="$question->status" /></td>
                                <td class="px-5 py-4">
                                    <x-dashboard.row-actions
                                        :edit-url="route('admin.questions.edit', $question)"
                                        :delete-action="route('admin.questions.destroy', $question)"
                                        delete-confirm="Soal ini akan dihapus permanen dari bank soal section."
                                        delete-title="Hapus soal?"
                                        edit-label="Ubah soal"
                                        delete-label="Hapus soal"
                                    />
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-14 text-center">
                                    <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-navy-50 text-navy-700">
                                        <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">{!! $tabIcons['soal'] !!}</svg>
                                    </span>
                                    @if ($search !== '' || $difficulty !== '' || $status !== '')
                                        <p class="mt-3 font-semibold text-slate-900">Tidak ada soal yang cocok dengan filter.</p>
                                        <a href="{{ route('admin.sections.show', ['section' => $section, 'tab' => 'soal']) }}" class="mt-1 inline-block text-sm font-semibold text-navy-700 hover:underline">Hapus filter</a>
                                    @else
                                        <p class="mt-3 font-semibold text-slate-900">Belum ada soal di section ini.</p>
                                        <p class="mt-1 text-sm text-slate-500">Tambahkan satu per satu, atau impor sekaligus dari Excel.</p>
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($questions->hasPages())
                <div class="border-t border-slate-200 px-5 py-4">{{ $questions->links() }}</div>
            @endif
        </div>
    @else
        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
                <div>
                    <h2 class="font-bold text-slate-900">{{ $quiz?->title ?? 'Kuis section' }}</h2>
                    <p class="text-xs text-slate-500">Setiap section memiliki satu kuis penutup; soal diambil acak dari bank soal berstatus Siap.</p>
                </div>
                <div class="flex items-center gap-2">
                    @if ($quiz && $user->can('pantau-progres'))
                        <a href="{{ route('admin.monitoring.section', $section) }}" class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">Hasil & soal tersulit</a>
                    @endif
                    <a href="{{ route('admin.quizzes.edit', $section) }}" class="inline-flex items-center gap-2 rounded-lg bg-[#1E3A8A] px-4 py-2.5 text-sm font-bold text-white transition hover:bg-navy-800">{{ $quiz ? 'Ubah pengaturan kuis' : 'Atur kuis' }}</a>
                </div>
            </div>

            @if ($quiz)
                <div class="p-5 lg:p-6">
                    <dl class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
                        @foreach ([
                            ['Status', null],
                            ['Jumlah soal', $quiz->question_count],
                            ['Durasi', $quiz->duration_minutes.' mnt'],
                            ['Nilai lulus', '≥ '.$quiz->passing_score],
                            ['Batas percobaan', $quiz->hasUnlimitedAttempts() ? 'Tanpa batas' : $quiz->max_attempts.'x'],
                            ['Percobaan selesai', $finishedAttempts],
                        ] as [$label, $value])
                            <div class="rounded-xl bg-slate-50 px-4 py-3">
                                <dt class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">{{ $label }}</dt>
                                <dd class="mt-1 text-lg font-bold text-slate-900">
                                    @if ($value === null)
                                        <x-learning.status-badge :status="$quiz->status" />
                                    @else
                                        {{ $value }}
                                    @endif
                                </dd>
                            </div>
                        @endforeach
                    </dl>

                    <div @class(['mt-5 flex items-start gap-3 rounded-xl px-4 py-3 text-sm', 'bg-success-50 text-success-600' => $quizReady, 'bg-amber-50 text-amber-700' => ! $quizReady])>
                        <svg class="mt-0.5 h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            @if ($quizReady)
                                <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                            @else
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m0 3.75h.008M21.73 18 13.73 4a2 2 0 0 0-3.46 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z" />
                            @endif
                        </svg>
                        <p>
                            @if ($quizReady)
                                Bank soal cukup: {{ $counts['soal_siap'] }} soal Siap untuk kuis {{ $quiz->question_count }} soal.
                                {{ $counts['soal_siap'] < $quiz->question_count * 2 ? 'Tambah soal agar percobaan ulang mendapat soal yang lebih bervariasi.' : '' }}
                            @else
                                Soal Siap ({{ $counts['soal_siap'] }}) kurang dari jumlah soal kuis ({{ $quiz->question_count }}). Kuis tidak dapat dimulai mahasiswa sampai soal mencukupi.
                            @endif
                        </p>
                    </div>
                </div>
            @else
                <div class="px-6 py-14 text-center">
                    <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-navy-50 text-navy-700">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">{!! $tabIcons['kuis'] !!}</svg>
                    </span>
                    <p class="mt-3 font-semibold text-slate-900">Kuis belum diatur</p>
                    <p class="mt-1 text-sm text-slate-500">Bank soal saat ini berisi {{ $counts['soal_siap'] }} soal Siap.</p>
                </div>
            @endif
        </div>
    @endif

</x-layouts.dashboard>
