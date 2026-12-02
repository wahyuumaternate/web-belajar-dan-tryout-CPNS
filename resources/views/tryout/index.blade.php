<x-layouts.dashboard active="tryout" title="Tryout CAT">

    @php
        $done = $attempts->filter(fn ($items) => $items->where('status', 'selesai')->isNotEmpty())->count();
        $passed = $attempts->filter(fn ($items) => $items->where('is_official', true)->where('is_passed', true)->isNotEmpty())->count();
        $tone = ['twk' => 'bg-sky-50 text-sky-700', 'tiu' => 'bg-amber-50 text-amber-700', 'tkp' => 'bg-emerald-50 text-emerald-700'];
    @endphp

    <x-dashboard.page-hero badge="Simulasi CAT BKN" title="Tryout CAT" subtitle="Kerjakan seperti ujian sungguhan. Percobaan pertama di setiap tryout adalah percobaan resmi dan masuk leaderboard.">
        <x-dashboard.hero-figure label="Tryout tersedia" :value="$quizzes->count()" />
        <x-dashboard.hero-figure label="Sudah dikerjakan" :value="$done" />
        <x-dashboard.hero-figure label="Belum dikerjakan" :value="$quizzes->count() - $done" />
        <x-dashboard.hero-figure label="Resmi lolos" :value="$passed" hint="Ketiga ambang batas terpenuhi" />
    </x-dashboard.page-hero>

    @if ($quizzes->isEmpty())
        <div class="mt-6 rounded-2xl border border-slate-200 bg-white">
            <x-dashboard.empty-state title="Belum ada tryout yang dibuka." message="Tryout baru akan muncul di sini setelah admin mempublikasikannya." />
        </div>
    @else
        <div class="mt-6 grid gap-4 md:grid-cols-2 xl:grid-cols-3">
            @foreach ($quizzes as $quiz)
                @php
                    $mine = $attempts->get($quiz->id, collect());
                    $finished = $mine->where('status', 'selesai');
                    $official = $finished->firstWhere('is_official', true);
                    $ongoing = $mine->firstWhere('status', 'berlangsung');
                    $percent = $official ? (int) round($official->score / max(1, $quiz->maxScore()) * 100) : 0;
                @endphp
                <article class="flex flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm shadow-slate-200/60 transition hover:-translate-y-0.5 hover:shadow-md motion-reduce:transform-none">
                    <div class="flex items-center justify-between gap-2 border-b border-slate-100 px-5 py-3">
                        <span class="rounded-full bg-navy-50 px-2.5 py-0.5 text-xs font-bold text-navy-700">{{ $quiz->typeLabel() }}</span>
                        @if ($ongoing)
                            <span class="inline-flex items-center gap-1.5 text-xs font-bold text-amber-700"><span class="h-2 w-2 animate-pulse rounded-full bg-amber-500 motion-reduce:animate-none"></span>Sedang dikerjakan</span>
                        @elseif ($official)
                            <span class="text-xs font-bold {{ $official->is_passed ? 'text-success-600' : ($official->is_passed === false ? 'text-danger-600' : 'text-slate-500') }}">{{ $official->resultLabel() }}</span>
                        @else
                            <span class="text-xs font-bold text-sky-700">Belum dikerjakan</span>
                        @endif
                    </div>

                    <div class="flex flex-1 flex-col p-5">
                        <h2 class="text-lg font-extrabold tracking-tight text-slate-900">{{ $quiz->title }}</h2>
                        <div class="mt-3 flex flex-wrap gap-1.5">
                            @foreach ($quiz->composition() as $category => $count)
                                <span class="rounded-lg px-2 py-1 text-xs font-bold {{ $tone[$category] }}">{{ \App\Support\Skd::categoryLabel($category) }} · {{ $count }}</span>
                            @endforeach
                            <span class="rounded-lg bg-slate-100 px-2 py-1 text-xs font-bold text-slate-600">⏱ {{ $quiz->duration_minutes }} menit</span>
                        </div>

                        @if ($official)
                            <div class="mt-5 rounded-xl bg-slate-50 p-3">
                                <div class="flex items-end justify-between">
                                    <span class="text-xs font-semibold text-slate-500">Nilai resmi</span>
                                    <span class="text-xl font-extrabold tabular-nums text-slate-900">{{ $official->score }}<span class="text-xs font-semibold text-slate-400"> / {{ $quiz->maxScore() }}</span></span>
                                </div>
                                <div class="mt-2 h-2 overflow-hidden rounded-full bg-slate-200" role="progressbar" aria-valuenow="{{ $percent }}" aria-valuemin="0" aria-valuemax="100" aria-label="Nilai resmi">
                                    <div class="h-full rounded-full {{ $official->is_passed ? 'bg-success-600' : 'bg-gradient-to-r from-sky-500 to-[#1E3A8A]' }}" style="width: {{ $percent }}%"></div>
                                </div>
                                @if ($finished->count() > 1)
                                    <p class="mt-2 text-xs text-slate-500">{{ $finished->count() - 1 }} latihan · terbaik {{ $finished->max('score') }}</p>
                                @endif
                            </div>
                        @elseif ($quiz->description)
                            <p class="mt-4 line-clamp-3 text-sm text-slate-500">{{ $quiz->description }}</p>
                        @endif

                        <div class="mt-auto pt-5"><a href="{{ route('tryout.show', $quiz) }}" class="flex w-full items-center justify-center gap-2 rounded-lg px-4 py-2.5 text-sm font-bold transition {{ $ongoing || $finished->isEmpty() ? 'bg-[#1E3A8A] text-white hover:bg-navy-800' : 'bg-white text-navy-700 ring-1 ring-navy-200 hover:bg-navy-50' }}">
                            {{ $ongoing ? 'Lanjutkan tryout' : ($finished->isEmpty() ? 'Mulai tryout' : 'Lihat riwayat & latihan') }}
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" /></svg>
                        </a></div>
                    </div>
                </article>
            @endforeach
        </div>
    @endif

</x-layouts.dashboard>
