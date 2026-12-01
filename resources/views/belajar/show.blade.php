<x-layouts.dashboard active="belajar" :title="$section->title">

    @php
        $isMahasiswa = auth()->user()->isMahasiswa();
        $typeStyles = ['dokumen' => 'bg-danger-50 text-danger-600', 'presentasi' => 'bg-amber-50 text-amber-700', 'video' => 'bg-sky-50 text-sky-700', 'gambar' => 'bg-success-50 text-success-600', 'artikel' => 'bg-navy-50 text-navy-700', 'tautan' => 'bg-slate-100 text-slate-600'];
        $quiz = $progress->quiz;
    @endphp

    <nav class="mb-4 flex flex-wrap items-center gap-1.5 text-sm text-slate-500" aria-label="Breadcrumb">
        <a href="{{ route('belajar.index') }}" class="transition hover:text-navy-700">Mata kuliah</a>
        @if ($section->course)
            <svg class="h-3.5 w-3.5 shrink-0 text-slate-300" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m9 5 7 7-7 7" /></svg>
            <a href="{{ route('belajar.course', $section->course) }}" class="transition hover:text-navy-700">{{ $section->course->name }}</a>
        @endif
        <svg class="h-3.5 w-3.5 shrink-0 text-slate-300" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m9 5 7 7-7 7" /></svg>
        <span class="font-medium text-slate-700" aria-current="page">{{ $section->title }}</span>
    </nav>

    @unless ($section->isPublished())
        <div class="mb-4 rounded-lg bg-amber-50 px-4 py-3 text-sm text-amber-700">Pratinjau: section ini berstatus {{ $section->statusLabel() }} sehingga mahasiswa belum bisa melihatnya.</div>
    @endunless

    <header class="rounded-2xl bg-white border border-slate-200 p-6 lg:p-8">
        <div class="flex flex-wrap items-center gap-2">
            <span class="rounded-full bg-navy-50 px-2.5 py-0.5 text-xs font-semibold text-navy-700">Section {{ $section->sort_order }}</span>
            @if ($isMahasiswa)
                <x-learning.status-badge :status="$progress->status()" />
            @endif
        </div>
        <h1 class="mt-3 text-2xl lg:text-3xl font-extrabold tracking-tight text-slate-900">{{ $section->title }}</h1>
        @if ($section->description)
            <p class="mt-2 max-w-3xl text-sm text-slate-500">{{ $section->description }}</p>
        @endif

        @if ($isMahasiswa)
            <div class="mt-5 flex items-center gap-3 max-w-lg">
                <x-learning.progress-bar :percent="$progress->percent()" size="lg" class="flex-1" />
                <span class="text-sm font-semibold tabular-nums text-slate-700">{{ $progress->percent() }}%</span>
            </div>
        @endif
    </header>

    <div class="mt-6 grid gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
        <section class="rounded-2xl bg-white border border-slate-200 overflow-hidden" aria-labelledby="materi-heading">
            <header class="flex items-center justify-between gap-3 border-b border-slate-100 px-6 py-4">
                <h2 id="materi-heading" class="font-extrabold text-slate-900 tracking-tight">Materi</h2>
                <p class="text-xs text-slate-500">{{ $progress->completedMaterials() }} dari {{ $progress->totalMaterials }} selesai</p>
            </header>
            <ol class="divide-y divide-slate-100">
                @forelse ($materials as $material)
                    @php $isDone = in_array($material->id, $progress->completedMaterialIds, true); @endphp
                    <li>
                        <a href="{{ route('materi.show', $material) }}" class="flex items-start gap-4 px-6 py-4 hover:bg-slate-50 transition">
                            <span @class([
                                'mt-0.5 flex h-7 w-7 shrink-0 items-center justify-center rounded-full text-xs font-bold',
                                'bg-success-600 text-white' => $isDone,
                                'border border-slate-300 text-slate-500' => ! $isDone,
                            ])>
                                @if ($isDone)
                                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24" aria-label="Selesai"><path stroke-linecap="round" stroke-linejoin="round" d="m5 13 4 4L19 7" /></svg>
                                @else
                                    {{ $loop->iteration }}
                                @endif
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="flex flex-wrap items-center gap-2">
                                    <span class="font-semibold text-slate-900">{{ $material->title }}</span>
                                    <span class="rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $typeStyles[$material->type] ?? 'bg-slate-100 text-slate-600' }}">{{ $material->typeLabel() }}</span>
                                    @unless ($material->isPublished())
                                        <x-learning.status-badge :status="$material->status" class="!text-[10px]" />
                                    @endunless
                                </span>
                                @if ($material->description)
                                    <span class="mt-0.5 block text-xs text-slate-500 line-clamp-2">{{ $material->description }}</span>
                                @endif
                            </span>
                            <svg class="mt-1 w-4 h-4 shrink-0 text-slate-300" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m9 5 7 7-7 7" /></svg>
                        </a>
                    </li>
                @empty
                    <li class="px-6 py-10 text-center text-sm text-slate-500">Belum ada materi di section ini.</li>
                @endforelse
            </ol>
        </section>

        <aside>
            <div class="rounded-2xl bg-white border border-slate-200 p-6 lg:sticky lg:top-24">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Kuis akhir section</p>

                @if (! $quiz || ! $quiz->isPublished())
                    <p class="mt-3 text-sm text-slate-500">Kuis untuk section ini belum tersedia.</p>
                @else
                    <h2 class="mt-2 font-extrabold text-slate-900">{{ $quiz->title }}</h2>
                    <dl class="mt-4 grid grid-cols-3 gap-2 text-center">
                        <div class="rounded-lg bg-slate-50 py-2"><dt class="text-[10px] uppercase tracking-wide text-slate-500">Soal</dt><dd class="font-bold text-slate-900">{{ $quiz->question_count }}</dd></div>
                        <div class="rounded-lg bg-slate-50 py-2"><dt class="text-[10px] uppercase tracking-wide text-slate-500">Menit</dt><dd class="font-bold text-slate-900">{{ $quiz->duration_minutes }}</dd></div>
                        <div class="rounded-lg bg-slate-50 py-2"><dt class="text-[10px] uppercase tracking-wide text-slate-500">Lulus</dt><dd class="font-bold text-slate-900">≥ {{ $quiz->passing_score }}</dd></div>
                    </dl>

                    @if ($isMahasiswa)
                        @if ($progress->hasPassedQuiz)
                            <p class="mt-4 rounded-lg bg-success-50 px-3 py-2 text-sm text-success-600">Lulus dengan nilai terbaik <strong>{{ number_format($progress->bestScore, 1) }}</strong>.</p>
                        @elseif (! $progress->isQuizUnlocked())
                            <p class="mt-4 rounded-lg bg-slate-50 px-3 py-2 text-sm text-slate-500">
                                Terkunci. Selesaikan {{ $progress->totalMaterials - $progress->completedMaterials() }} materi lagi untuk membuka kuis.
                            </p>
                        @elseif ($progress->bestScore !== null)
                            <p class="mt-4 rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-700">Nilai terbaik {{ number_format($progress->bestScore, 1) }} — belum mencapai nilai lulus.</p>
                        @endif
                    @endif

                    <a href="{{ route('kuis.show', $section) }}" @class([
                        'mt-4 flex w-full items-center justify-center rounded-lg px-4 py-2.5 text-sm font-bold transition',
                        'bg-[#1E3A8A] text-white hover:bg-navy-800' => ! $isMahasiswa || $progress->isQuizUnlocked(),
                        'border border-slate-300 bg-white text-slate-600 hover:bg-slate-50' => $isMahasiswa && ! $progress->isQuizUnlocked(),
                    ])>
                        {{ $isMahasiswa && $progress->isQuizUnlocked() && ! $progress->hasPassedQuiz ? 'Kerjakan kuis' : 'Lihat detail kuis' }}
                    </a>
                @endif
            </div>
        </aside>
    </div>

</x-layouts.dashboard>
