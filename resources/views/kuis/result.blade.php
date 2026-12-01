<x-layouts.dashboard :active="$isOwner ? 'hasil' : 'pemantauan'" :title="'Hasil '.$attempt->quiz->title">

    @php $section = $attempt->quiz->section; @endphp

    <nav class="mb-4 flex flex-wrap items-center gap-1.5 text-sm text-slate-500" aria-label="Breadcrumb">
        @if ($isOwner)
            <a href="{{ route('belajar.show', $section) }}" class="transition hover:text-navy-700">{{ $section->title }}</a>
            <svg class="h-3.5 w-3.5 shrink-0 text-slate-300" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m9 5 7 7-7 7" /></svg>
            <a href="{{ route('kuis.show', $section) }}" class="transition hover:text-navy-700">Kuis</a>
        @else
            <a href="{{ route('admin.monitoring.student', $attempt->user) }}" class="transition hover:text-navy-700">{{ $attempt->user->name }}</a>
        @endif
        <svg class="h-3.5 w-3.5 shrink-0 text-slate-300" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m9 5 7 7-7 7" /></svg>
        <span class="font-medium text-slate-700" aria-current="page">Percobaan {{ $attempt->attempt_number }}</span>
    </nav>

    <section @class([
        'rounded-2xl border p-6 lg:p-8',
        'bg-success-50 border-success-600/20' => $attempt->is_passed,
        'bg-white border-slate-200' => ! $attempt->is_passed,
    ])>
        <div class="flex flex-col sm:flex-row sm:items-center gap-6">
            <div @class([
                'flex flex-col items-center justify-center w-32 h-32 shrink-0 rounded-full border-8',
                'border-success-600 bg-white' => $attempt->is_passed,
                'border-danger-600/70 bg-white' => ! $attempt->is_passed,
            ])>
                <span class="text-3xl font-extrabold tabular-nums text-slate-900">{{ number_format($attempt->score, 1) }}</span>
                <span class="text-[11px] uppercase tracking-wide text-slate-500">Nilai</span>
            </div>

            <div class="min-w-0">
                <x-learning.status-badge :status="$attempt->is_passed ? 'lulus' : 'belum-lulus'" />
                <h1 class="mt-2 text-2xl font-extrabold tracking-tight text-slate-900">{{ $attempt->quiz->title }}</h1>
                <p class="mt-1 text-sm text-slate-600">
                    {{ $attempt->correct_count }} dari {{ $attempt->total_questions }} jawaban benar · nilai lulus {{ $attempt->quiz->passing_score }}
                    @if ($attempt->wasSubmittedForViolation())
                        · <span class="font-semibold text-danger-600">dikirim otomatis karena pelanggaran aturan kuis</span>
                    @elseif ($attempt->auto_submitted)
                        · <span class="text-amber-700">dikirim otomatis karena waktu habis</span>
                    @endif
                    @if ($attempt->violation_count > 0)
                        · <span class="text-amber-700">{{ $attempt->violation_count }} pelanggaran tercatat</span>
                    @endif
                </p>
                @if (! $isOwner && $attempt->unmonitored_seconds > 0)
                    <p class="mt-1 text-sm text-amber-700">{{ $attempt->unmonitored_seconds }} detik tanpa sinyal kehadiran dari halaman kuis (koneksi terputus atau sinyal diblokir; tinjau bila janggal).</p>
                @endif
                @unless ($isOwner)
                    <p class="mt-1 text-sm text-slate-500">Mahasiswa: <strong class="text-slate-700">{{ $attempt->user->name }}</strong> ({{ $attempt->user->nim ?? '—' }})</p>
                @endunless
                <p class="mt-1 text-xs text-slate-500">Dikirim {{ $attempt->submitted_at?->locale('id')->translatedFormat('l, j F Y H:i') }}</p>

                @if ($isOwner)
                    <div class="mt-4 flex flex-wrap gap-2">
                        @if ($attempt->is_passed)
                            <a href="{{ route('belajar.course', $section->course) }}" class="rounded-lg bg-[#1E3A8A] text-white hover:bg-navy-800 px-4 py-2.5 text-sm font-bold transition">Lanjut ke section berikutnya</a>
                        @else
                            <a href="{{ route('belajar.show', $section) }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50 transition">Ulangi materi</a>
                            <a href="{{ route('kuis.show', $section) }}" class="rounded-lg bg-[#1E3A8A] text-white hover:bg-navy-800 px-4 py-2.5 text-sm font-bold transition">Kerjakan ulang kuis</a>
                        @endif
                    </div>
                @endif
            </div>
        </div>
    </section>

    @unless ($showDiscussion)
        {{-- Pembahasan dinonaktifkan dosen: tinjauan per soal disembunyikan karena tanda benar/salah ikut membocorkan kunci. --}}
        <div class="mt-6 rounded-2xl border border-slate-200 bg-white px-6 py-5 text-sm text-slate-600">
            <p class="font-semibold text-slate-900">Tinjauan jawaban tidak ditampilkan</p>
            @if ($attempt->quiz->show_discussion)
                {{-- Kunci ditahan sampai lulus/jatah habis agar percobaan "tumbal" tidak membocorkan kunci (ATURAN-KUIS.md §7). --}}
                <p class="mt-1">Tinjauan per soal, kunci jawaban, dan pembahasan akan tampil setelah kamu <strong>lulus</strong> kuis ini atau jatah percobaanmu habis. Untuk sekarang, ulangi materi yang belum kamu kuasai.</p>
            @else
                <p class="mt-1">Dosen menonaktifkan kunci jawaban dan pembahasan untuk kuis ini, sehingga yang ditampilkan hanya nilai dan jumlah jawaban benar.</p>
            @endif
        </div>
    @else
    <section class="mt-6" aria-labelledby="review-heading">
        <div class="flex flex-wrap items-end justify-between gap-2 mb-3">
            <h2 id="review-heading" class="text-lg font-extrabold tracking-tight text-slate-900">Tinjauan jawaban</h2>
        </div>

        <ol class="space-y-4">
            @foreach ($questions as $i => $question)
                @php
                    $answer = $answers[$question->id] ?? null;
                    $selectedId = $answer?->question_option_id;
                    $isCorrect = (bool) $answer?->is_correct;
                @endphp
                <li class="rounded-2xl bg-white border border-slate-200 overflow-hidden">
                    <div class="flex items-center justify-between gap-3 px-6 py-3 border-b border-slate-100 bg-slate-50/60">
                        <p class="text-sm font-semibold text-slate-900">Soal {{ $i + 1 }}</p>
                        @if ($selectedId === null)
                            <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-500">Tidak dijawab</span>
                        @elseif ($isCorrect)
                            <span class="rounded-full bg-success-50 px-2.5 py-0.5 text-xs font-semibold text-success-600">Benar</span>
                        @else
                            <span class="rounded-full bg-danger-50 px-2.5 py-0.5 text-xs font-semibold text-danger-600">Salah</span>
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
                                    $isKey = $showDiscussion && $option->is_correct;
                                @endphp
                                <li @class([
                                    'flex items-start gap-3 rounded-lg border px-3.5 py-2.5 text-sm',
                                    'border-success-600 bg-success-50 text-slate-900' => $isKey,
                                    'border-danger-600/50 bg-danger-50 text-slate-900' => $isSelected && ! $isCorrect && ! $isKey,
                                    'border-navy-700 bg-navy-50 text-slate-900' => $isSelected && $isCorrect && ! $isKey,
                                    'border-slate-200 text-slate-600' => ! $isSelected && ! $isKey,
                                ])>
                                    <span class="font-bold">{{ chr(65 + $j) }}.</span>
                                    <span class="flex-1 whitespace-pre-line">{{ $option->option_text }}</span>
                                    @if ($isSelected)
                                        <span class="shrink-0 text-xs font-semibold text-slate-500">Jawabanmu</span>
                                    @endif
                                    @if ($isKey)
                                        <span class="shrink-0 text-xs font-semibold text-success-600">Kunci</span>
                                    @endif
                                </li>
                            @endforeach
                        </ul>

                        @if ($showDiscussion && $question->explanation)
                            <div class="mt-4 rounded-lg bg-sky-50 px-4 py-3 text-sm text-sky-700">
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
