<x-layouts.dashboard active="dashboard" title="Dashboard">

    <x-dashboard.greeting subtitle="Lanjutkan belajarmu dari section yang sedang dipelajari.">
        <x-slot:actions>
            <a href="{{ route('belajar.index') }}" class="inline-flex items-center justify-center rounded-lg bg-white text-navy-800 hover:bg-navy-50 px-4 py-2.5 text-xs font-bold transition">Semua mata kuliah</a>
        </x-slot:actions>
    </x-dashboard.greeting>

    @if (blank(auth()->user()->nim))
        <x-dashboard.banner title="Lengkapi NIM kamu" tone="warning">
            Akunmu belum memiliki NIM. <a href="{{ route('profile.edit') }}" class="font-semibold underline">Isi di halaman Profil</a> agar progresmu tercatat dengan benar.
        </x-dashboard.banner>
    @endif

    <div class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-dashboard.stat label="Progres keseluruhan" :value="$summary['percent'].'%'" caption="Materi selesai + kuis lulus" />
        <x-dashboard.stat label="Section selesai" :value="$summary['completed_sections']" :suffix="$summary['total_sections']" caption="Section yang sudah tuntas" />
        <x-dashboard.stat label="Materi selesai" :value="$summary['completed_materials']" :suffix="$summary['total_materials']" caption="Dari section yang dipublikasikan" />
        <x-dashboard.stat label="Rata-rata nilai kuis" :value="$summary['average_best_score'] !== null ? number_format($summary['average_best_score'], 1) : '—'" caption="Dari nilai terbaik per section" />
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-[minmax(0,1fr)_22rem]">
        <div class="space-y-6 min-w-0">
            <x-dashboard.card title="Sedang dipelajari">
                @if ($current)
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="rounded-full bg-navy-50 px-2.5 py-0.5 text-xs font-semibold text-navy-700">Section {{ $current->section->sort_order }}</span>
                        <x-learning.status-badge :status="$current->status()" />
                    </div>
                    <p class="mt-2 text-lg font-extrabold tracking-tight text-slate-900">{{ $current->section->title }}</p>
                    <div class="mt-3 flex items-center gap-3">
                        <x-learning.progress-bar :percent="$current->percent()" size="lg" class="flex-1" />
                        <span class="text-sm font-semibold tabular-nums text-slate-700">{{ $current->percent() }}%</span>
                    </div>

                    <div class="mt-5 rounded-xl bg-slate-50 p-4">
                        @if ($nextMaterial)
                            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Materi berikutnya</p>
                            <p class="mt-1 font-semibold text-slate-900">{{ $nextMaterial->title }}</p>
                            <a href="{{ route('materi.show', $nextMaterial) }}" class="mt-3 inline-flex items-center gap-2 rounded-lg bg-[#1E3A8A] text-white hover:bg-navy-800 px-4 py-2.5 text-sm font-bold transition">
                                Buka materi
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" /></svg>
                            </a>
                        @elseif ($current->isQuizUnlocked())
                            <p class="text-sm text-slate-700">Semua materi selesai. Kerjakan kuis untuk menuntaskan section ini.</p>
                            <a href="{{ route('kuis.show', $current->section) }}" class="mt-3 inline-flex rounded-lg bg-amber-500 px-4 py-2.5 text-sm font-bold text-white hover:opacity-90 transition">Kerjakan kuis</a>
                        @else
                            <p class="text-sm text-slate-500">Belum ada materi di section ini.</p>
                        @endif
                    </div>
                @elseif ($progress->isNotEmpty())
                    <p class="text-sm text-slate-700">Selamat! Kamu sudah menyelesaikan semua section yang tersedia.</p>
                @else
                    <p class="text-sm text-slate-500">Belum ada section yang dipublikasikan.</p>
                @endif
            </x-dashboard.card>

            <x-dashboard.card title="Progres section" :link="route('hasil.index')" link-label="Detail">
                <ul class="space-y-4">
                    @forelse ($progress as $item)
                        <li class="flex items-center gap-4">
                            <span class="w-6 shrink-0 text-sm font-bold text-slate-400 tabular-nums">{{ $loop->iteration }}</span>
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center justify-between gap-3">
                                    <p class="truncate text-sm font-semibold {{ $item->isUnlocked ? 'text-slate-900' : 'text-slate-400' }}">{{ $item->section->title }}</p>
                                    <x-learning.status-badge :status="$item->status()" class="!text-[10px]" />
                                </div>
                                <x-learning.progress-bar :percent="$item->percent()" class="mt-2" />
                            </div>
                        </li>
                    @empty
                        <li class="text-sm text-slate-500">Belum ada section.</li>
                    @endforelse
                </ul>
            </x-dashboard.card>
        </div>

        <div class="space-y-6 min-w-0">
            <x-dashboard.card title="Kuis terbuka">
                @forelse ($openQuizzes as $item)
                    <a href="{{ route('kuis.show', $item->section) }}" class="block rounded-lg border border-amber-500/30 bg-amber-50 px-4 py-3 hover:border-amber-500 transition {{ $loop->first ? '' : 'mt-3' }}">
                        <p class="text-sm font-semibold text-slate-900">{{ $item->quiz->title }}</p>
                        <p class="mt-0.5 text-xs text-amber-700">
                            {{ $item->quiz->question_count }} soal · {{ $item->quiz->duration_minutes }} menit
                            @if ($item->bestScore !== null) · nilai terbaik {{ number_format($item->bestScore, 1) }} @endif
                        </p>
                    </a>
                @empty
                    <p class="text-sm text-slate-500">Tidak ada kuis yang menunggu. Kuis terbuka setelah semua materi section selesai.</p>
                @endforelse
            </x-dashboard.card>

            <x-dashboard.card title="Kuis terakhir" :link="route('hasil.index')" link-label="Riwayat">
                @forelse ($recentAttempts as $attempt)
                    <a href="{{ route('kuis.result', $attempt) }}" class="flex items-center justify-between gap-3 {{ $loop->first ? '' : 'mt-4 pt-4 border-t border-slate-100' }}">
                        <span class="min-w-0">
                            <span class="block truncate text-sm font-semibold text-slate-900">{{ $attempt->quiz->section->title }}</span>
                            <span class="block text-xs text-slate-500">{{ $attempt->submitted_at?->locale('id')->diffForHumans() }}</span>
                        </span>
                        <span class="shrink-0 text-right">
                            <span class="block font-bold tabular-nums text-slate-900">{{ number_format($attempt->score, 1) }}</span>
                            <x-learning.status-badge :status="$attempt->is_passed ? 'lulus' : 'belum-lulus'" class="!text-[10px]" />
                        </span>
                    </a>
                @empty
                    <p class="text-sm text-slate-500">Belum ada kuis yang dikerjakan.</p>
                @endforelse
            </x-dashboard.card>
        </div>
    </div>

</x-layouts.dashboard>
