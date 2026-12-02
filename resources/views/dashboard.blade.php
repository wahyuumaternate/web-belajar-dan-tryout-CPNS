<x-layouts.dashboard active="dashboard" title="Beranda">

    <x-dashboard.greeting subtitle="Latihan rutin adalah kunci lolos ambang batas SKD. Semangat!">
        <x-slot:actions>
            <a href="{{ route('tryout.index') }}" class="rounded-lg bg-white px-4 py-2.5 text-sm font-bold text-navy-800 transition hover:bg-sky-50">Mulai tryout</a>
        </x-slot:actions>
    </x-dashboard.greeting>

    {{-- Banner beranda (PRD KONTEN-02) --}}
    @foreach ($banners as $banner)
        <a href="{{ route('berita.show', $banner) }}" class="mt-4 flex items-center justify-between gap-4 rounded-2xl border border-sky-200 bg-sky-50 px-5 py-4 transition hover:bg-sky-100">
            <span class="min-w-0">
                <span class="block font-bold text-sky-900">{{ $banner->title }}</span>
                @if ($banner->summary)
                    <span class="mt-0.5 block truncate text-sm text-sky-800">{{ $banner->summary }}</span>
                @endif
            </span>
            <svg class="h-5 w-5 shrink-0 text-sky-700" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" /></svg>
        </a>
    @endforeach

    {{-- Nilai SKD terakhir vs ambang batas --}}
    <section class="mt-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm shadow-slate-200/60">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-base font-extrabold tracking-tight text-slate-900">Nilai SKD terakhir</h2>
            @if ($latest)
                <a href="{{ route('tryout.result', $latest) }}" class="text-sm font-semibold text-navy-700 hover:underline">{{ $latest->quiz->title }} · pembahasan →</a>
            @endif
        </div>

        <div class="mt-5 grid gap-3 sm:grid-cols-4">
            @foreach (\App\Support\Skd::CATEGORIES as $category => $label)
                @php
                    $score = $latest?->scoreFor($category);
                    $threshold = $latest?->thresholdFor($category) ?? $thresholds[$category];
                    $ok = $score !== null && $score >= $threshold;
                @endphp
                <div class="rounded-xl bg-slate-50 px-4 py-4">
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ $label }}</p>
                    <p class="mt-1 text-2xl font-extrabold tabular-nums {{ $score === null ? 'text-slate-300' : ($ok ? 'text-success-600' : 'text-danger-600') }}">{{ $score ?? '—' }}</p>
                    <p class="text-xs text-slate-500">ambang batas {{ $threshold }}</p>
                </div>
            @endforeach
            <div class="rounded-xl bg-navy-50 px-4 py-4">
                <p class="text-xs font-semibold uppercase tracking-wide text-navy-700">Total</p>
                <p class="mt-1 text-2xl font-extrabold tabular-nums text-navy-800">{{ $latest?->score ?? '—' }}</p>
                <p class="text-xs text-navy-700">
                    @if ($latest)
                        {{ $latest->is_passed ? 'Lolos ambang batas' : 'Belum lolos ambang batas' }}
                    @else
                        Belum ada tryout SKD lengkap
                    @endif
                </p>
            </div>
        </div>
    </section>

    <div class="mt-6 grid gap-6 xl:grid-cols-[minmax(0,1fr)_22rem]">
        <div class="space-y-6 min-w-0">
            <x-dashboard.score-chart :attempts="$progressHistory" />

            <x-dashboard.card title="Tryout yang belum kamu kerjakan" :link="route('tryout.index')">
                @forelse ($newQuizzes as $quiz)
                    <a href="{{ route('tryout.show', $quiz) }}" class="flex items-center justify-between gap-3 border-b border-slate-100 py-3 last:border-0 hover:text-navy-700">
                        <span class="min-w-0">
                            <span class="block truncate font-semibold text-slate-900">{{ $quiz->title }}</span>
                            <span class="block text-xs text-slate-500">{{ $quiz->typeLabel() }} · {{ $quiz->questionCount() }} soal · {{ $quiz->duration_minutes }} menit</span>
                        </span>
                        <span class="shrink-0 rounded-full bg-sky-50 px-2.5 py-0.5 text-xs font-bold text-sky-700">Resmi</span>
                    </a>
                @empty
                    <p class="text-sm text-slate-500">Semua tryout sudah kamu kerjakan. Ulangi sebagai latihan atau tunggu tryout baru.</p>
                @endforelse
            </x-dashboard.card>
        </div>

        <aside class="space-y-6">
            <x-dashboard.card title="Fokus belajar">
                @forelse ($weakest as $row)
                    <a href="{{ route('materi.index', ['subtes' => $row['category']]) }}" class="flex items-center justify-between gap-3 py-2 text-sm hover:text-navy-700">
                        <span class="text-slate-700">{{ $row['label'] }}</span>
                        <span class="shrink-0 font-bold tabular-nums {{ $row['percent'] < 60 ? 'text-danger-600' : 'text-amber-700' }}">{{ $row['percent'] }}%</span>
                    </a>
                @empty
                    <p class="text-sm text-slate-500">Subkategori terlemahmu akan muncul setelah tryout SKD pertama.</p>
                @endforelse
            </x-dashboard.card>

            <x-dashboard.card title="Instansi incaran" :link="route('instansi.index')" link-label="Atur">
                @forelse ($targetAgencies as $agency)
                    <a href="{{ route('leaderboard', ['instansi' => $agency->slug]) }}" class="block border-b border-slate-100 py-2.5 text-sm font-medium text-slate-700 last:border-0 hover:text-navy-700">{{ $agency->name }}</a>
                @empty
                    <p class="text-sm text-slate-500">Pilih hingga 3 instansi untuk membandingkan nilaimu dengan pengincar lain.</p>
                @endforelse
            </x-dashboard.card>

            <x-dashboard.card title="Berita CPNS" :link="route('berita.index')">
                @forelse ($news as $item)
                    <a href="{{ route('berita.show', $item) }}" class="block border-b border-slate-100 py-2.5 last:border-0">
                        <span class="block text-sm font-semibold text-slate-900 hover:text-navy-700">{{ $item->title }}</span>
                        <span class="text-xs text-slate-500">{{ $item->published_at?->locale('id')->translatedFormat('j M Y') }}</span>
                    </a>
                @empty
                    <p class="text-sm text-slate-500">Belum ada berita.</p>
                @endforelse
            </x-dashboard.card>
        </aside>
    </div>

</x-layouts.dashboard>
