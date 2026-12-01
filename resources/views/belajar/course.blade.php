<x-layouts.dashboard active="belajar" :title="$course->name">

    <nav class="mb-4 flex flex-wrap items-center gap-1.5 text-sm text-slate-500" aria-label="Breadcrumb">
        <a href="{{ route('belajar.index') }}" class="transition hover:text-navy-700">Mata kuliah</a>
        <svg class="h-3.5 w-3.5 shrink-0 text-slate-300" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m9 5 7 7-7 7" /></svg>
        <span class="font-medium text-slate-700" aria-current="page">{{ $course->name }}</span>
    </nav>

    <x-dashboard.page-heading :title="$course->name" :subtitle="$course->code.' · Pelajari section secara berurutan: selesaikan semua materinya, lalu kerjakan kuis penutup section.'" />

    @if ($course->description)
        <p class="-mt-2 mb-6 max-w-3xl text-sm text-slate-600">{{ $course->description }}</p>
    @endif

    @if (auth()->user()->isMahasiswa())
        <div class="mb-6 grid gap-4 sm:grid-cols-3">
            <div class="rounded-2xl bg-white border border-slate-200 p-5">
                <p class="text-sm font-semibold text-slate-900">Progres keseluruhan</p>
                <p class="mt-2 text-3xl font-bold text-navy-700 tabular-nums">{{ $summary['percent'] }}%</p>
                <x-learning.progress-bar :percent="$summary['percent']" class="mt-3" />
            </div>
            <div class="rounded-2xl bg-white border border-slate-200 p-5">
                <p class="text-sm font-semibold text-slate-900">Section selesai</p>
                <p class="mt-2 text-3xl font-bold text-slate-900 tabular-nums">{{ $summary['completed_sections'] }}<span class="text-base font-medium text-slate-400"> / {{ $summary['total_sections'] }}</span></p>
                <p class="mt-2 text-xs text-slate-500">Materi selesai dan kuis lulus.</p>
            </div>
            <div class="rounded-2xl bg-white border border-slate-200 p-5">
                <p class="text-sm font-semibold text-slate-900">Materi selesai</p>
                <p class="mt-2 text-3xl font-bold text-slate-900 tabular-nums">{{ $summary['completed_materials'] }}<span class="text-base font-medium text-slate-400"> / {{ $summary['total_materials'] }}</span></p>
                <p class="mt-2 text-xs text-slate-500">Dari seluruh section mata kuliah ini.</p>
            </div>
        </div>
    @else
        <div class="mb-6 rounded-lg bg-sky-50 px-4 py-3 text-sm text-sky-700">
            Mode pratinjau: semua section terlihat terbuka. Mahasiswa membuka section secara berurutan.
        </div>
    @endif

    <ol class="space-y-4">
        @forelse ($progress as $item)
            @php
                $status = $item->status();
                $isLocked = $status === 'terkunci';
            @endphp
            <li>
                <div @class([
                    'rounded-2xl border p-5 sm:p-6 transition',
                    'bg-white border-slate-200 hover:border-navy-200 hover:shadow-sm' => ! $isLocked,
                    'bg-slate-50 border-dashed border-slate-200' => $isLocked,
                ])>
                    <div class="flex flex-col sm:flex-row sm:items-start gap-4">
                        <span @class([
                            'flex items-center justify-center w-12 h-12 shrink-0 rounded-xl text-lg font-extrabold',
                            'bg-success-600 text-white' => $status === 'selesai',
                            'bg-navy-800 text-white' => in_array($status, ['sedang-dipelajari', 'kuis-terbuka'], true),
                            'bg-slate-200 text-slate-500' => $isLocked,
                        ])>{{ $loop->iteration }}</span>

                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="text-lg font-extrabold tracking-tight {{ $isLocked ? 'text-slate-500' : 'text-slate-900' }}">{{ $item->section->title }}</h2>
                                <x-learning.status-badge :status="$status" />
                            </div>
                            @if ($item->section->description)
                                <p class="mt-1 text-sm text-slate-500 line-clamp-2">{{ $item->section->description }}</p>
                            @endif

                            <div class="mt-4 flex flex-wrap items-center gap-x-5 gap-y-2 text-xs text-slate-500">
                                <span class="inline-flex items-center gap-1.5">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 4h6a4 4 0 0 1 4 4v13a3 3 0 0 0-3-3H2z" /><path d="M22 4h-6a4 4 0 0 0-4 4v13a3 3 0 0 1 3-3h7z" /></svg>
                                    {{ $item->completedMaterials() }}/{{ $item->totalMaterials }} materi selesai
                                </span>
                                <span class="inline-flex items-center gap-1.5">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><rect x="8" y="2" width="8" height="4" rx="1" /><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2" /><path d="m9 14 2 2 4-4" /></svg>
                                    @if (! $item->quiz)
                                        Kuis belum tersedia
                                    @elseif ($item->hasPassedQuiz)
                                        Kuis lulus · nilai terbaik {{ number_format($item->bestScore, 1) }}
                                    @elseif ($item->bestScore !== null)
                                        Kuis belum lulus · nilai terbaik {{ number_format($item->bestScore, 1) }}
                                    @elseif ($item->isQuizUnlocked())
                                        Kuis terbuka
                                    @else
                                        Kuis terbuka setelah semua materi selesai
                                    @endif
                                </span>
                            </div>

                            <div class="mt-3 flex items-center gap-3">
                                <x-learning.progress-bar :percent="$item->percent()" class="flex-1 max-w-md" />
                                <span class="text-xs font-semibold tabular-nums text-slate-600">{{ $item->percent() }}%</span>
                            </div>
                        </div>

                        <div class="sm:self-center shrink-0">
                            @if ($isLocked)
                                <p class="text-xs text-slate-400 sm:text-right max-w-48">Selesaikan section sebelumnya untuk membuka section ini.</p>
                            @else
                                <a href="{{ route('belajar.show', $item->section) }}" class="inline-flex items-center gap-2 rounded-lg bg-[#1E3A8A] text-white hover:bg-navy-800 px-4 py-2.5 text-sm font-bold transition">
                                    {{ $status === 'selesai' ? 'Lihat section' : ($item->completedMaterials() > 0 ? 'Lanjutkan' : 'Mulai belajar') }}
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" /></svg>
                                </a>
                            @endif
                        </div>
                    </div>
                </div>
            </li>
        @empty
            <li class="rounded-2xl bg-white border border-dashed border-slate-200 px-5 py-14 text-center text-sm text-slate-500">
                Belum ada section yang dipublikasikan di mata kuliah ini. Materi akan muncul di sini setelah dosen pengampu mempublikasikan section.
            </li>
        @endforelse
    </ol>

</x-layouts.dashboard>
