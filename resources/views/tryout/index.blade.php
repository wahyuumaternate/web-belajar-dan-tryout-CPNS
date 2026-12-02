<x-layouts.dashboard active="tryout" title="Tryout CAT">

    <x-dashboard.page-heading title="Tryout CAT" subtitle="Simulasi SKD dengan sistem CAT. Percobaan pertama setiap tryout adalah percobaan resmi dan masuk leaderboard." />

    @if ($quizzes->isEmpty())
        <div class="rounded-2xl border border-slate-200 bg-white">
            <x-dashboard.empty-state title="Belum ada tryout yang dibuka." message="Tryout baru akan muncul di sini setelah admin mempublikasikannya." />
        </div>
    @else
        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
            @foreach ($quizzes as $quiz)
                @php
                    $mine = $attempts->get($quiz->id, collect());
                    $finished = $mine->where('status', 'selesai');
                    $official = $finished->firstWhere('is_official', true);
                    $ongoing = $mine->firstWhere('status', 'berlangsung');
                @endphp
                <article class="flex flex-col rounded-2xl border border-slate-200 bg-white p-6 shadow-sm shadow-slate-200/60">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="rounded-full bg-navy-50 px-2.5 py-0.5 text-xs font-bold text-navy-700">{{ $quiz->typeLabel() }}</span>
                        @if ($official)
                            <span class="rounded-full px-2.5 py-0.5 text-xs font-bold {{ $official->is_passed ? 'bg-success-50 text-success-600' : 'bg-slate-100 text-slate-600' }}">Resmi: {{ $official->score }}</span>
                        @elseif ($ongoing)
                            <span class="rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-bold text-amber-700">Sedang dikerjakan</span>
                        @else
                            <span class="rounded-full bg-sky-50 px-2.5 py-0.5 text-xs font-bold text-sky-700">Belum dikerjakan</span>
                        @endif
                    </div>
                    <h2 class="mt-3 text-lg font-extrabold tracking-tight text-slate-900">{{ $quiz->title }}</h2>
                    <p class="mt-1 text-sm text-slate-500">
                        @foreach ($quiz->composition() as $category => $count)
                            {{ \App\Support\Skd::categoryLabel($category) }} {{ $count }}@if (! $loop->last) · @endif
                        @endforeach
                        · {{ $quiz->duration_minutes }} menit
                    </p>
                    @if ($finished->count() > 1)
                        <p class="mt-2 text-xs text-slate-500">{{ $finished->count() - 1 }} percobaan latihan · terbaik {{ $finished->max('score') }}</p>
                    @endif
                    <a href="{{ route('tryout.show', $quiz) }}" class="mt-5 inline-flex items-center justify-center rounded-lg bg-[#1E3A8A] px-4 py-2.5 text-sm font-bold text-white transition hover:bg-navy-800">
                        {{ $ongoing ? 'Lanjutkan' : ($finished->isEmpty() ? 'Lihat & mulai' : 'Lihat riwayat') }}
                    </a>
                </article>
            @endforeach
        </div>
    @endif

</x-layouts.dashboard>
