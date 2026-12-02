<x-layouts.dashboard active="instansi" title="Instansi & Formasi">

    @php
        $maxTargets = \App\Models\User::MAX_TARGET_AGENCIES;
        $fmt = fn ($n) => number_format((int) $n, 0, ',', '.');
        $maxApplicants = max(1, (int) $agencies->max('applicant_count'));
    @endphp

    {{-- Hero ringkasan --}}
    <section class="relative overflow-hidden rounded-2xl bg-[#0B1A4A] bg-[radial-gradient(ellipse_at_85%_15%,#2F63EA_0%,#1E44B8_30%,#132C7A_60%,#0B1A4A_100%)] px-6 py-7 text-white shadow-lg shadow-navy-900/20 sm:px-8">
        <div class="pointer-events-none absolute right-6 top-5 h-24 w-48 bg-[radial-gradient(rgb(255_255_255/0.2)_1.5px,transparent_1.5px)] [background-size:20px_20px] [mask-image:linear-gradient(to_left,black,transparent)]" aria-hidden="true"></div>
        <div class="relative">
            <p class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1 text-[11px] font-semibold ring-1 ring-white/15"><span class="h-1.5 w-1.5 rounded-full bg-amber-400"></span> Seleksi CPNS tahun berjalan</p>
            <h1 class="mt-3 text-2xl font-extrabold tracking-tight lg:text-3xl">Instansi & Formasi</h1>
            <p class="mt-1 max-w-2xl text-sm text-white/70">Pantau kuota, jumlah pelamar, dan pelamar yang sudah submit. Tandai hingga {{ $maxTargets }} instansi incaran untuk membandingkan nilaimu di leaderboard.</p>

            <dl class="mt-6 grid grid-cols-2 gap-3 lg:grid-cols-4">
                @foreach ([['Instansi', $totals->agencies], ['Total kuota', $totals->quota], ['Total pelamar', $totals->applicants], ['Sudah submit', $totals->submitted]] as [$label, $value])
                    <div class="rounded-xl bg-white/10 px-4 py-3 ring-1 ring-white/10 backdrop-blur">
                        <dt class="text-[11px] font-semibold uppercase tracking-wide text-white/60">{{ $label }}</dt>
                        <dd class="mt-1 text-xl font-extrabold tabular-nums sm:text-2xl">{{ $fmt($value) }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>
    </section>

    {{-- Instansi incaran --}}
    <section class="mt-6 rounded-2xl border border-slate-200 bg-white p-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-sm font-extrabold text-slate-900">Instansi incaranmu <span class="font-semibold text-slate-400">· {{ count($myAgencyIds) }}/{{ $maxTargets }}</span></h2>
            @if ($myAgencies->isNotEmpty())
                <a href="{{ route('leaderboard', ['instansi' => $myAgencies->first()->slug]) }}" class="text-sm font-semibold text-navy-700 hover:underline">Lihat leaderboard instansi →</a>
            @endif
        </div>
        <div class="mt-3 flex flex-wrap gap-2">
            @foreach ($myAgencies as $agency)
                <form method="POST" action="{{ route('instansi.toggle', $agency) }}">
                    @csrf
                    <button type="submit" title="Hapus dari incaran" class="group inline-flex items-center gap-2 rounded-full bg-sky-50 py-1.5 pl-3 pr-2 text-sm font-semibold text-sky-800 ring-1 ring-sky-200 transition hover:bg-rose-50 hover:text-rose-700 hover:ring-rose-200">
                        ★ {{ $agency->name }}
                        <svg class="h-3.5 w-3.5 opacity-60 group-hover:opacity-100" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" /></svg>
                        <span class="sr-only">Hapus dari incaran</span>
                    </button>
                </form>
            @endforeach
            @for ($i = count($myAgencyIds); $i < $maxTargets; $i++)
                <span class="inline-flex items-center rounded-full border border-dashed border-slate-300 px-3 py-1.5 text-sm text-slate-400">Slot kosong</span>
            @endfor
        </div>
    </section>

    {{-- Pencarian & urutan --}}
    <form method="GET" class="mt-6 flex flex-wrap items-center gap-3">
        <div class="relative min-w-56 flex-1">
            <svg class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" d="m21 21-3.5-3.5M17 10a7 7 0 1 1-14 0 7 7 0 0 1 14 0Z" /></svg>
            <input type="search" name="q" value="{{ $search }}" placeholder="Cari instansi..." aria-label="Cari instansi" class="block w-full rounded-lg border border-slate-300 bg-white py-2.5 pl-10 pr-3 text-sm focus:outline-none focus:ring-2 focus:ring-navy-500/20 focus:border-navy-500">
        </div>
        <label class="sr-only" for="urut">Urutkan</label>
        <select id="urut" name="urut" onchange="this.form.submit()" class="rounded-lg border border-slate-300 bg-white py-2.5 pl-3 pr-9 text-sm text-slate-700">
            @foreach (\App\Http\Controllers\AgencyController::SORTS as $key => [, , $label])
                <option value="{{ $key }}" @selected($sort === $key)>{{ $label }}</option>
            @endforeach
        </select>
        <button class="rounded-lg bg-[#1E3A8A] px-4 py-2.5 text-sm font-bold text-white hover:bg-navy-800">Cari</button>
    </form>

    {{-- Daftar instansi --}}
    @if ($agencies->isEmpty())
        <div class="mt-4 rounded-2xl border border-slate-200 bg-white"><x-dashboard.empty-state title="Instansi tidak ditemukan." icon="search" /></div>
    @else
        <div class="mt-4 grid gap-4 md:grid-cols-2 xl:grid-cols-3">
            @foreach ($agencies as $agency)
                @php
                    $isTarget = in_array($agency->id, $myAgencyIds, true);
                    $submitPercent = $agency->applicant_count > 0 ? (int) round($agency->submitted_count / $agency->applicant_count * 100) : 0;
                @endphp
                <article class="group flex flex-col rounded-2xl border bg-white p-5 shadow-sm shadow-slate-200/60 transition hover:-translate-y-0.5 hover:shadow-md motion-reduce:transform-none {{ $isTarget ? 'border-sky-400 ring-1 ring-sky-200' : 'border-slate-200' }}">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex min-w-0 items-center gap-3">
                            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-navy-50 text-sm font-extrabold text-navy-700">{{ \Illuminate\Support\Str::of($agency->name)->explode(' ')->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('') }}</span>
                            <h3 class="min-w-0 font-extrabold leading-snug text-slate-900">{{ $agency->name }}</h3>
                        </div>
                        @if ($isTarget)
                            <span class="shrink-0 rounded-full bg-sky-500 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide text-white">Incaran</span>
                        @endif
                    </div>

                    <dl class="mt-5 grid grid-cols-3 gap-2 text-center">
                        <div class="rounded-xl bg-slate-50 px-2 py-3">
                            <dt class="text-[10px] font-semibold uppercase tracking-wide text-slate-500">Kuota</dt>
                            <dd class="mt-0.5 text-lg font-extrabold tabular-nums text-slate-900">{{ $agency->quota > 0 ? $fmt($agency->quota) : '—' }}</dd>
                        </div>
                        <div class="rounded-xl bg-slate-50 px-2 py-3">
                            <dt class="text-[10px] font-semibold uppercase tracking-wide text-slate-500">Pelamar</dt>
                            <dd class="mt-0.5 text-lg font-extrabold tabular-nums text-slate-900">{{ $fmt($agency->applicant_count) }}</dd>
                        </div>
                        <div class="rounded-xl bg-slate-50 px-2 py-3">
                            <dt class="text-[10px] font-semibold uppercase tracking-wide text-slate-500">Submit</dt>
                            <dd class="mt-0.5 text-lg font-extrabold tabular-nums text-slate-900">{{ $fmt($agency->submitted_count) }}</dd>
                        </div>
                    </dl>

                    <div class="mt-4">
                        <div class="flex justify-between text-xs text-slate-500">
                            <span>Pelamar sudah submit</span>
                            <span class="font-semibold tabular-nums text-slate-700">{{ $submitPercent }}%</span>
                        </div>
                        <div class="mt-1.5 h-2 overflow-hidden rounded-full bg-slate-100" role="progressbar" aria-valuenow="{{ $submitPercent }}" aria-valuemin="0" aria-valuemax="100" aria-label="Persentase pelamar sudah submit">
                            <div class="h-full rounded-full bg-gradient-to-r from-sky-500 to-[#1E3A8A]" style="width: {{ $submitPercent }}%"></div>
                        </div>
                        <div class="mt-2 h-1 overflow-hidden rounded-full bg-slate-100" aria-hidden="true" title="Jumlah pelamar dibanding instansi lain">
                            <div class="h-full rounded-full bg-amber-400" style="width: {{ (int) round($agency->applicant_count / $maxApplicants * 100) }}%"></div>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('instansi.toggle', $agency) }}" class="mt-5">
                        @csrf
                        <button type="submit" class="w-full rounded-lg px-4 py-2.5 text-sm font-bold transition disabled:cursor-not-allowed disabled:opacity-40 {{ $isTarget ? 'bg-sky-50 text-sky-700 ring-1 ring-sky-200 hover:bg-sky-100' : 'bg-[#1E3A8A] text-white hover:bg-navy-800' }}" @disabled(! $isTarget && count($myAgencyIds) >= $maxTargets)>
                            {{ $isTarget ? '★ Hapus dari incaran' : '☆ Jadikan incaran' }}
                        </button>
                    </form>
                </article>
            @endforeach
        </div>

        @if ($agencies->hasPages())
            <div class="mt-6">{{ $agencies->links() }}</div>
        @endif
    @endif

</x-layouts.dashboard>
