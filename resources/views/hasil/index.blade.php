<x-layouts.dashboard active="hasil" title="Nilai & Perkembangan">

    <x-dashboard.page-hero badge="Riwayat nilai" title="Nilai & Perkembangan" subtitle="Semua tryout yang sudah kamu kerjakan, lengkap dengan nilai per subtes dan grafik perkembangannya.">
        <x-dashboard.hero-figure label="Tryout selesai" :value="$stats['finished']" />
        <x-dashboard.hero-figure label="Nilai tertinggi" :value="$stats['best'] ?? '—'" hint="Tryout SKD lengkap" />
        <x-dashboard.hero-figure label="Rata-rata total" :value="$stats['average'] ?? '—'" />
        <x-dashboard.hero-figure label="Lolos ambang batas" :value="$stats['passed'].' / '.$stats['full']" />
        <x-slot:actions>
            <a href="{{ route('tryout.index') }}" class="rounded-lg bg-white px-4 py-2.5 text-sm font-bold text-navy-800 hover:bg-sky-50">Kerjakan tryout</a>
        </x-slot:actions>
    </x-dashboard.page-hero>

    <x-dashboard.score-chart :attempts="$progressHistory" class="mt-6" />

    <section class="mt-6">
        <h2 class="mb-3 text-base font-extrabold tracking-tight text-slate-900">Riwayat tryout</h2>

        @if ($attempts->isEmpty())
            <div class="rounded-2xl border border-slate-200 bg-white">
                <x-dashboard.empty-state title="Belum ada tryout yang selesai." message="Kerjakan tryout pertamamu untuk melihat nilai dan pembahasan.">
                    <a href="{{ route('tryout.index') }}" class="rounded-lg bg-[#1E3A8A] px-4 py-2.5 text-sm font-bold text-white hover:bg-navy-800">Lihat tryout</a>
                </x-dashboard.empty-state>
            </div>
        @else
            <ul class="space-y-3">
                @foreach ($attempts as $attempt)
                    <li class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm shadow-slate-200/60 sm:p-5">
                        <div class="flex flex-col gap-4 lg:flex-row lg:items-center">
                            <div class="flex min-w-0 items-center gap-4 lg:w-72 lg:shrink-0">
                                <span @class([
                                    'flex h-14 w-14 shrink-0 flex-col items-center justify-center rounded-2xl text-white',
                                    'bg-success-600' => $attempt->is_passed === true,
                                    'bg-danger-600' => $attempt->is_passed === false,
                                    'bg-[#1E3A8A]' => $attempt->is_passed === null,
                                ])>
                                    <span class="text-lg font-extrabold leading-none tabular-nums">{{ $attempt->score }}</span>
                                    <span class="text-[9px] font-semibold uppercase tracking-wide text-white/80">total</span>
                                </span>
                                <div class="min-w-0">
                                    <p class="truncate font-bold text-slate-900">{{ $attempt->quiz->title }}</p>
                                    <p class="text-xs text-slate-500">{{ $attempt->submitted_at?->locale('id')->translatedFormat('j M Y, H:i') }} · {{ $attempt->attemptTypeLabel() }}</p>
                                    <p class="mt-1 text-xs font-bold {{ $attempt->is_passed ? 'text-success-600' : ($attempt->is_passed === false ? 'text-danger-600' : 'text-slate-500') }}">{{ $attempt->resultLabel() }}</p>
                                </div>
                            </div>

                            <div class="grid flex-1 grid-cols-3 gap-3">
                                @foreach (\App\Support\Skd::CATEGORIES as $category => $label)
                                    @php
                                        $score = $attempt->scoreFor($category);
                                        $threshold = $attempt->thresholdFor($category);
                                        $max = \App\Support\Skd::maxScore($category, \App\Support\Skd::STANDARD_COMPOSITION[$category]);
                                        $ok = $attempt->passesSubtest($category);
                                    @endphp
                                    <div>
                                        <div class="flex items-baseline justify-between text-xs">
                                            <span class="font-bold text-slate-600">{{ $label }}</span>
                                            <span class="font-extrabold tabular-nums {{ $ok === false ? 'text-danger-600' : 'text-slate-900' }}">{{ $score ?? '—' }}</span>
                                        </div>
                                        <div class="relative mt-1.5 h-2 rounded-full bg-slate-100">
                                            @if ($score !== null)
                                                <div class="h-full rounded-full {{ $ok === false ? 'bg-danger-600' : ($ok ? 'bg-success-600' : 'bg-sky-500') }}" style="width: {{ min(100, (int) round($score / $max * 100)) }}%"></div>
                                            @endif
                                            @if ($threshold)
                                                <span class="absolute -top-0.5 h-3 w-0.5 rounded bg-slate-700" style="left: {{ (int) round($threshold / $max * 100) }}%" title="Ambang batas {{ $threshold }}"></span>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                            <a href="{{ route('tryout.result', $attempt) }}" class="inline-flex shrink-0 items-center justify-center gap-1.5 rounded-lg bg-navy-50 px-4 py-2 text-sm font-bold text-navy-700 hover:bg-navy-100">
                                Pembahasan
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m9 5 7 7-7 7" /></svg>
                            </a>
                        </div>
                    </li>
                @endforeach
            </ul>
            <p class="mt-3 text-xs text-slate-500">Garis gelap pada bilah menandai ambang batas subtes.</p>
            @if ($attempts->hasPages())
                <div class="mt-4">{{ $attempts->links() }}</div>
            @endif
        @endif
    </section>

</x-layouts.dashboard>
