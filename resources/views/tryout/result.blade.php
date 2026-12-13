<x-layouts.dashboard :active="$isOwner ? 'hasil' : 'pengguna'" :title="'Hasil '.$attempt->quiz->title">

    @php
        $categories = $attempt->categories();
        $passed = $attempt->is_passed;
    @endphp

    <x-dashboard.breadcrumb :items="$isOwner
        ? ['Tryout' => route('tryout.show', $attempt->quiz), 'Percobaan '.$attempt->attempt_number => null]
        : ['Pengguna' => route('admin.users.index'), $attempt->user->name => route('admin.users.show', $attempt->user), 'Percobaan '.$attempt->attempt_number => null]" />

    {{-- Ringkasan nilai (PRD HASIL-01) --}}
    <section @class([
        'rounded-2xl border p-6 lg:p-8',
        'bg-success-50 border-success-600/20' => $passed === true,
        'bg-white border-slate-200' => $passed !== true,
    ])>
        <div class="flex flex-col lg:flex-row lg:items-center gap-6">
            <div class="flex flex-col items-center justify-center w-36 h-36 shrink-0 rounded-full border-8 bg-white {{ $passed === true ? 'border-success-600' : ($passed === false ? 'border-danger-600/70' : 'border-navy-700') }}">
                <span class="text-4xl font-extrabold tabular-nums text-slate-900">{{ $attempt->score }}</span>
                <span class="text-[11px] uppercase tracking-wide text-slate-500">dari {{ $attempt->quiz->maxScore() }}</span>
            </div>

            <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-2">
                    <span @class([
                        'inline-flex items-center rounded-full px-3 py-1 text-xs font-bold',
                        'bg-success-600 text-white' => $passed === true,
                        'bg-danger-600 text-white' => $passed === false,
                        'bg-slate-200 text-slate-700' => $passed === null,
                    ])>{{ $attempt->resultLabel() }}</span>
                    <span class="inline-flex items-center rounded-full bg-white px-3 py-1 text-xs font-semibold text-slate-600 ring-1 ring-slate-200">Percobaan {{ $attempt->attemptTypeLabel() }}</span>
                    @if ($rank)
                        <span class="inline-flex items-center rounded-full bg-amber-50 px-3 py-1 text-xs font-bold text-amber-700 ring-1 ring-amber-200">Peringkat {{ $rank['rank'] }} dari {{ $rank['total'] }} (nasional)</span>
                    @endif
                </div>
                <h1 class="mt-3 text-2xl font-extrabold tracking-tight text-slate-900">{{ $attempt->quiz->title }}</h1>
                <p class="mt-1 text-sm text-slate-600">
                    Dikirim {{ $attempt->submitted_at?->locale('id')->translatedFormat('l, j F Y H:i') }}
                    @if ($attempt->wasSubmittedForViolation())
                        · <span class="font-semibold text-danger-600">dikirim otomatis karena pelanggaran aturan tryout</span>
                    @elseif ($attempt->auto_submitted)
                        · <span class="text-amber-700">dikirim otomatis karena waktu habis</span>
                    @endif
                    @if ($attempt->violation_count > 0)
                        · <span class="text-amber-700">{{ $attempt->violation_count }} pelanggaran tercatat</span>
                    @endif
                </p>
                @unless ($isOwner)
                    <p class="mt-1 text-sm text-slate-500">Peserta: <strong class="text-slate-700">{{ $attempt->user->name }}</strong></p>
                    @if ($attempt->unmonitored_seconds > 0)
                        <p class="mt-1 text-sm text-amber-700">{{ $attempt->unmonitored_seconds }} detik tanpa sinyal kehadiran dari halaman tryout.</p>
                    @endif
                @endunless
                @if ($passed === false)
                    <p class="mt-2 text-sm text-slate-600">Lolos hanya bila <strong>ketiga</strong> subtes memenuhi ambang batas; total tinggi tidak menutupi subtes yang kurang.</p>
                @elseif ($passed === null)
                    <p class="mt-2 text-sm text-slate-600">Tryout mini tidak dinilai lolos/tidaknya karena tidak memuat ketiga subtes.</p>
                @endif
            </div>
        </div>

        {{-- Nilai per subtes & selisih ke ambang batas --}}
        <div class="mt-6 grid gap-3 sm:grid-cols-3">
            @foreach ($categories as $category)
                @php
                    $subtestPassed = $attempt->passesSubtest($category);
                    $gap = $attempt->thresholdGapFor($category);
                @endphp
                <div class="rounded-xl bg-white px-4 py-4 ring-1 {{ $subtestPassed === false ? 'ring-danger-600/40' : 'ring-slate-200' }}">
                    <div class="flex items-center justify-between gap-2">
                        <p class="text-sm font-bold text-slate-900">{{ \App\Support\Skd::categoryLabel($category) }}</p>
                        @if ($subtestPassed !== null)
                            <span class="text-xs font-bold {{ $subtestPassed ? 'text-success-600' : 'text-danger-600' }}">{{ $subtestPassed ? 'Lolos' : 'Belum lolos' }}</span>
                        @endif
                    </div>
                    <p class="mt-2 text-3xl font-extrabold tabular-nums text-slate-900">{{ $attempt->scoreFor($category) }}</p>
                    <p class="mt-1 text-xs text-slate-500">
                        @if ($gap !== null)
                            Ambang batas {{ $attempt->thresholdFor($category) }} ·
                            <span class="font-semibold {{ $gap >= 0 ? 'text-success-600' : 'text-danger-600' }}">{{ $gap >= 0 ? '+'.$gap : $gap }}</span>
                        @else
                            {{ \App\Support\Skd::CATEGORY_NAMES[$category] }}
                        @endif
                    </p>
                </div>
            @endforeach
        </div>

        @if ($isOwner)
            <div class="mt-6 flex flex-wrap gap-2">
                <a href="{{ route('tryout.show', $attempt->quiz) }}" class="rounded-lg bg-[#1E3A8A] text-white hover:bg-navy-800 px-4 py-2.5 text-sm font-bold transition">Kerjakan lagi (latihan)</a>
                <a href="{{ route('leaderboard', ['tryout' => $attempt->quiz->slug]) }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50 transition">Lihat leaderboard</a>
                <a href="{{ route('hasil.index') }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50 transition">Grafik perkembangan</a>
            </div>
        @endif
    </section>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        {{-- Analisis subkategori terlemah (PRD HASIL-02) --}}
        <x-dashboard.card title="Capaian per subkategori">
            <p class="-mt-2 mb-4 text-xs text-slate-500">Diurutkan dari yang terlemah. Fokuskan belajar pada baris teratas.</p>
            <ul class="space-y-3">
                @foreach ($breakdown as $row)
                    <li>
                        <div class="flex items-center justify-between gap-3 text-sm">
                            <span class="font-medium text-slate-700">{{ $row['label'] }}</span>
                            <span class="tabular-nums text-slate-500">{{ $row['earned'] }}/{{ $row['max'] }} · <strong class="text-slate-900">{{ $row['percent'] }}%</strong></span>
                        </div>
                        <div class="mt-1.5 h-2 rounded-full bg-slate-100" role="progressbar" aria-valuenow="{{ $row['percent'] }}" aria-valuemin="0" aria-valuemax="100" aria-label="{{ $row['label'] }}">
                            <div class="h-2 rounded-full {{ $row['percent'] < 60 ? 'bg-danger-600' : ($row['percent'] < 80 ? 'bg-amber-500' : 'bg-success-600') }}" style="width: {{ $row['percent'] }}%"></div>
                        </div>
                    </li>
                @endforeach
            </ul>
            @if ($isOwner && $breakdown->isNotEmpty())
                @php $weakest = $breakdown->first(); @endphp
                <a href="{{ route('materi.index', ['subtes' => $weakest['category']]) }}" class="mt-5 inline-flex text-sm font-semibold text-navy-700 hover:underline">Pelajari materi {{ $weakest['label'] }} →</a>
            @endif
        </x-dashboard.card>

        {{-- Posisi di antara pengincar instansi yang sama (PRD INSTANSI-03) --}}
        <x-dashboard.card title="Posisi per instansi incaran">
            @if (! $attempt->is_official)
                <p class="text-sm text-slate-500">Percobaan latihan tidak masuk peringkat. Hanya percobaan pertama (resmi) yang dibandingkan.</p>
            @elseif ($agencyRanks->isEmpty())
                <p class="text-sm text-slate-500">Belum ada instansi incaran.</p>
                @if ($isOwner)
                    <a href="{{ route('instansi.index') }}" class="mt-3 inline-flex text-sm font-semibold text-navy-700 hover:underline">Pilih hingga 3 instansi incaran →</a>
                @endif
            @else
                <ul class="divide-y divide-slate-100">
                    @foreach ($agencyRanks as $item)
                        <li class="flex items-center justify-between gap-3 py-3 text-sm">
                            <a href="{{ route('leaderboard', ['tryout' => $attempt->quiz->slug, 'instansi' => $item['agency']->slug]) }}" class="font-medium text-slate-700 hover:text-navy-700">{{ $item['agency']->name }}</a>
                            <span class="shrink-0 tabular-nums text-slate-500">#<strong class="text-slate-900">{{ $item['rank']['rank'] }}</strong> dari {{ $item['rank']['total'] }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-dashboard.card>
    </div>

    @unless ($showDiscussion)
        <div class="mt-6 rounded-2xl border border-slate-200 bg-white px-6 py-5 text-sm text-slate-600">
            <p class="font-semibold text-slate-900">Pembahasan tidak ditampilkan</p>
            <p class="mt-1">Admin menonaktifkan kunci jawaban dan pembahasan untuk tryout ini.</p>
        </div>
    @else
        {{-- Pembahasan per soal (PRD HASIL-02) --}}
        <section class="mt-6" aria-labelledby="review-heading" x-data="{ filter: 'semua' }">
            <div class="flex flex-wrap items-end justify-between gap-3 mb-3">
                <h2 id="review-heading" class="text-lg font-extrabold tracking-tight text-slate-900">Pembahasan</h2>
                <div class="flex flex-wrap gap-1.5 text-xs font-semibold">
                    @foreach (['semua' => 'Semua', ...array_combine($categories, array_map(fn ($c) => \App\Support\Skd::categoryLabel($c), $categories))] as $key => $label)
                        <button type="button" @click="filter = '{{ $key }}'" :class="filter === '{{ $key }}' ? 'bg-[#1E3A8A] text-white' : 'bg-white text-slate-600 ring-1 ring-slate-200'" class="rounded-full px-3 py-1.5">{{ $label }}</button>
                    @endforeach
                </div>
            </div>

            <ol class="space-y-4">
                @foreach ($questions as $i => $question)
                    @php
                        $answer = $answers[$question->id] ?? null;
                        $selectedId = $answer?->question_option_id;
                        $usesPoints = $question->usesOptionPoints();
                        $earned = (int) $answer?->points;
                    @endphp
                    <li x-show="filter === 'semua' || filter === '{{ $question->category }}'" class="rounded-2xl bg-white border border-slate-200 overflow-hidden">
                        <div class="flex flex-wrap items-center justify-between gap-3 px-6 py-3 border-b border-slate-100 bg-slate-50/60">
                            <p class="text-sm font-semibold text-slate-900">
                                Soal {{ $i + 1 }}
                                <span class="ml-1 font-normal text-slate-500">{{ $question->categoryLabel() }} · {{ $question->subcategoryLabel() }}</span>
                            </p>
                            @if ($selectedId === null)
                                <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-500">Tidak dijawab · 0 poin</span>
                            @elseif ($usesPoints)
                                <span class="rounded-full {{ $earned === \App\Support\Skd::TKP_MAX_POINTS ? 'bg-success-50 text-success-600' : 'bg-amber-50 text-amber-700' }} px-2.5 py-0.5 text-xs font-semibold">{{ $earned }} poin</span>
                            @elseif ($earned > 0)
                                <span class="rounded-full bg-success-50 px-2.5 py-0.5 text-xs font-semibold text-success-600">Benar · {{ $earned }} poin</span>
                            @else
                                <span class="rounded-full bg-danger-50 px-2.5 py-0.5 text-xs font-semibold text-danger-600">Salah · 0 poin</span>
                            @endif
                        </div>
                        <div class="px-6 py-5">
                            <p class="text-slate-800 leading-relaxed whitespace-pre-line">{{ $question->question_text }}</p>
                            @if ($question->image_path)
                                <img src="{{ route('soal.gambar', $question) }}" alt="Gambar soal {{ $i + 1 }}" loading="lazy" class="mt-4 max-h-80 rounded-xl border border-slate-200">
                            @endif

                            <ul class="mt-4 space-y-2">
                                @foreach ($question->options as $j => $option)
                                    @php
                                        $isSelected = $option->id === $selectedId;
                                        $isBest = $usesPoints ? $option->points === \App\Support\Skd::TKP_MAX_POINTS : $option->is_correct;
                                    @endphp
                                    <li @class([
                                        'flex items-start gap-3 rounded-lg border px-3.5 py-2.5 text-sm',
                                        'border-success-600 bg-success-50 text-slate-900' => $isBest,
                                        'border-danger-600/50 bg-danger-50 text-slate-900' => $isSelected && ! $isBest,
                                        'border-slate-200 text-slate-600' => ! $isSelected && ! $isBest,
                                    ])>
                                        <span class="font-bold">{{ chr(65 + $j) }}.</span>
                                        <span class="flex-1 whitespace-pre-line">{{ $option->option_text }}</span>
                                        @if ($isSelected)
                                            <span class="shrink-0 text-xs font-semibold text-slate-500">Jawabanmu</span>
                                        @endif
                                        @if ($usesPoints)
                                            <span class="shrink-0 text-xs font-bold tabular-nums text-slate-700">{{ $option->points }} poin</span>
                                        @elseif ($isBest)
                                            <span class="shrink-0 text-xs font-semibold text-success-600">Kunci</span>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>

                            @if ($question->explanation)
                                <div class="mt-4 rounded-lg bg-sky-50 px-4 py-3 text-sm text-sky-800">
                                    <p class="font-semibold">Pembahasan</p>
                                    <p class="mt-1 whitespace-pre-line">{{ $question->explanation }}</p>
                                </div>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ol>
        </section>
    @endunless

</x-layouts.dashboard>
