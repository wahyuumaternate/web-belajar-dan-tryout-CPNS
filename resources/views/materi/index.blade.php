<x-layouts.dashboard active="materi" title="Materi Belajar">

    @php
        $typeStyles = [
            'artikel' => ['bg-sky-50 text-sky-700', '<path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />'],
            'dokumen' => ['bg-rose-50 text-rose-700', '<path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m.75 12 3 3m0 0 3-3m-3 3v-6m-1.5-9H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />'],
            'presentasi' => ['bg-amber-50 text-amber-700', '<path stroke-linecap="round" stroke-linejoin="round" d="M3.75 3v11.25A2.25 2.25 0 0 0 6 16.5h2.25M3.75 3h-1.5m1.5 0h16.5m0 0h1.5m-1.5 0v11.25A2.25 2.25 0 0 1 18 16.5h-2.25m-7.5 0h7.5m-7.5 0-1 3m8.5-3 1 3m0 0 .5 1.5m-.5-1.5h-9.5m0 0-.5 1.5M9 11.25v-5.5m3 5.5V8.25m3 3v-2" />'],
            'video' => ['bg-violet-50 text-violet-700', '<path stroke-linecap="round" stroke-linejoin="round" d="M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" /><path stroke-linecap="round" stroke-linejoin="round" d="M15.91 11.672a.375.375 0 0 1 0 .656l-5.603 3.113a.375.375 0 0 1-.557-.328V8.887c0-.286.307-.466.557-.327l5.603 3.112Z" />'],
            'gambar' => ['bg-emerald-50 text-emerald-700', '<path stroke-linecap="round" stroke-linejoin="round" d="m2.25 15.75 5.159-5.159a2.25 2.25 0 0 1 3.182 0l5.159 5.159m-1.5-1.5 1.409-1.409a2.25 2.25 0 0 1 3.182 0l2.909 2.909M3.75 21h16.5A2.25 2.25 0 0 0 22.5 18.75V5.25A2.25 2.25 0 0 0 20.25 3H3.75A2.25 2.25 0 0 0 1.5 5.25v13.5A2.25 2.25 0 0 0 3.75 21Z" />'],
            'tautan' => ['bg-slate-100 text-slate-700', '<path stroke-linecap="round" stroke-linejoin="round" d="M13.19 8.688a4.5 4.5 0 0 1 1.242 7.244l-4.5 4.5a4.5 4.5 0 0 1-6.364-6.364l1.757-1.757m13.35-.622 1.757-1.757a4.5 4.5 0 0 0-6.364-6.364l-4.5 4.5a4.5 4.5 0 0 0 1.242 7.244" />'],
        ];

        $total = (int) ($categoryCounts[$category] ?? 0);
        $done = (int) ($completedCounts[$category] ?? 0);
        $percent = $total > 0 ? (int) round($done / $total * 100) : 0;
        $filled = collect(\App\Support\Skd::SUBCATEGORIES[$category])->filter(fn ($label, $key) => $materials->has($key));
        $emptySubcategories = collect(\App\Support\Skd::SUBCATEGORIES[$category])->reject(fn ($label, $key) => $materials->has($key));
    @endphp

    <x-dashboard.page-heading title="Materi Belajar" subtitle="Ringkasan konsep dan trik per subkategori sesuai kisi-kisi SKD." />

    {{-- Pilihan subtes --}}
    <nav class="grid grid-cols-1 gap-3 sm:grid-cols-3" aria-label="Subtes">
        @foreach (\App\Support\Skd::CATEGORIES as $key => $label)
            @php
                $isActive = $category === $key;
                $count = (int) ($categoryCounts[$key] ?? 0);
                $doneCount = (int) ($completedCounts[$key] ?? 0);
            @endphp
            <a href="{{ route('materi.index', ['subtes' => $key]) }}" @if ($isActive) aria-current="page" @endif
               class="group flex min-w-0 items-center gap-4 rounded-2xl border p-4 transition {{ $isActive ? 'border-[#1E3A8A] bg-[#1E3A8A] text-white shadow-lg shadow-navy-900/20' : 'border-slate-200 bg-white text-slate-900 hover:border-navy-200 hover:shadow-sm' }}">
                <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl text-sm font-extrabold {{ $isActive ? 'bg-white/15 text-white' : 'bg-navy-50 text-navy-700' }}">{{ $label }}</span>
                <span class="min-w-0">
                    <span class="block truncate font-bold">{{ \App\Support\Skd::CATEGORY_NAMES[$key] }}</span>
                    <span class="block text-xs {{ $isActive ? 'text-white/70' : 'text-slate-500' }}">{{ $count }} materi · {{ $doneCount }} selesai</span>
                </span>
            </a>
        @endforeach
    </nav>

    {{-- Progres subtes terpilih --}}
    <section class="mt-6 rounded-2xl border border-slate-200 bg-white p-5 sm:p-6">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Progres {{ \App\Support\Skd::categoryLabel($category) }}</p>
                <p class="mt-1 text-2xl font-extrabold text-slate-900"><span class="tabular-nums">{{ $done }}</span><span class="text-base font-semibold text-slate-400"> / {{ $total }} materi selesai</span></p>
            </div>
            <a href="{{ route('tryout.index') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-navy-700 hover:underline">
                Uji pemahaman lewat tryout
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" /></svg>
            </a>
        </div>
        <div class="mt-4 h-2.5 overflow-hidden rounded-full bg-slate-100" role="progressbar" aria-valuenow="{{ $percent }}" aria-valuemin="0" aria-valuemax="100" aria-label="Progres materi {{ \App\Support\Skd::categoryLabel($category) }}">
            <div class="h-full rounded-full bg-gradient-to-r from-sky-500 to-[#1E3A8A] motion-safe:transition-all" style="width: {{ $percent }}%"></div>
        </div>
    </section>

    @if ($filled->isEmpty())
        <div class="mt-6 rounded-2xl border border-slate-200 bg-white">
            <x-dashboard.empty-state icon="book" title="Belum ada materi {{ \App\Support\Skd::categoryLabel($category) }}." message="Materi baru akan muncul di sini setelah admin mempublikasikannya." />
        </div>
    @else
        <div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-2">
            @foreach ($filled as $subcategory => $label)
                @php
                    $items = $materials->get($subcategory);
                    $doneHere = $items->filter(fn ($material) => in_array($material->id, $completedIds, true))->count();
                @endphp
                <section class="flex min-w-0 flex-col rounded-2xl border border-slate-200 bg-white shadow-sm shadow-slate-200/60">
                    <header class="flex items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
                        <h2 class="font-extrabold tracking-tight text-slate-900">{{ $label }}</h2>
                        <span class="shrink-0 rounded-full px-2.5 py-0.5 text-xs font-bold {{ $doneHere === $items->count() ? 'bg-success-50 text-success-600' : 'bg-slate-100 text-slate-600' }}">{{ $doneHere }}/{{ $items->count() }} selesai</span>
                    </header>
                    <ul class="divide-y divide-slate-100">
                        @foreach ($items as $material)
                            @php
                                $isDone = in_array($material->id, $completedIds, true);
                                [$tone, $icon] = $typeStyles[$material->type] ?? $typeStyles['artikel'];
                            @endphp
                            <li>
                                <a href="{{ route('materi.show', $material) }}" class="group flex items-center gap-4 px-5 py-4 transition hover:bg-slate-50">
                                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl {{ $tone }}">
                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24" aria-hidden="true">{!! $icon !!}</svg>
                                    </span>
                                    <span class="min-w-0 flex-1">
                                        <span class="block truncate font-semibold text-slate-900 group-hover:text-navy-700">{{ $material->title }}</span>
                                        <span class="block truncate text-xs text-slate-500">{{ $material->typeLabel() }}@if ($material->description) · {{ $material->description }}@endif</span>
                                    </span>
                                    @if ($isDone)
                                        <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-success-600 text-white" title="Selesai">
                                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m5 13 4 4L19 7" /></svg>
                                            <span class="sr-only">Selesai</span>
                                        </span>
                                    @else
                                        <svg class="h-4 w-4 shrink-0 text-slate-300 transition group-hover:translate-x-0.5 group-hover:text-navy-700" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m9 5 7 7-7 7" /></svg>
                                    @endif
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endforeach
        </div>
    @endif

    @if ($emptySubcategories->isNotEmpty() && $filled->isNotEmpty())
        <p class="mt-6 text-sm text-slate-500">
            Belum ada materi untuk:
            @foreach ($emptySubcategories as $label)
                <span class="ml-1 inline-flex rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-600">{{ $label }}</span>
            @endforeach
        </p>
    @endif

</x-layouts.dashboard>
