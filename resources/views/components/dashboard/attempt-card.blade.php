{{--
    Satu percobaan tryout yang selesai: nilai total, nilai per subtes terhadap ambang batas, dan tautan pembahasan.
    `showConduct` menampilkan catatan pengiriman otomatis dan pelanggaran (untuk admin).
--}}
@props(['attempt', 'showConduct' => false])

<li {{ $attributes->merge(['class' => 'rounded-2xl border border-slate-200 bg-white p-4 shadow-sm shadow-slate-200/60 sm:p-5']) }}>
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
            @if ($showConduct)
                @if ($attempt->wasSubmittedForViolation())
                    <p class="mt-1 text-xs font-semibold text-danger-600">Dikirim otomatis karena pelanggaran</p>
                @elseif ($attempt->auto_submitted)
                    <p class="mt-1 text-xs text-amber-700">Dikirim otomatis karena waktu habis</p>
                @endif
                @if ($attempt->violation_count > 0)
                    <p class="mt-1 text-xs text-amber-700">{{ $attempt->violation_count }} pelanggaran tercatat</p>
                @endif
            @endif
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
