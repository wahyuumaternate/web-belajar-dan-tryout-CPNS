<x-layouts.dashboard active="dashboard" title="Dashboard">

    <x-dashboard.greeting subtitle="Pantau peserta, kelola bank soal dan tryout, serta tinjau capaian ambang batas.">
        <x-slot:actions>
            <a href="{{ route('admin.questions.create') }}" class="rounded-lg bg-white px-4 py-2.5 text-sm font-bold text-navy-800 transition hover:bg-sky-50">Tambah soal</a>
            <a href="{{ route('admin.quizzes.create') }}" class="rounded-lg bg-white/10 px-4 py-2.5 text-sm font-bold text-white ring-1 ring-white/20 transition hover:bg-white/20">Buat tryout</a>
        </x-slot:actions>
    </x-dashboard.greeting>

    <div class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-dashboard.stat label="Peserta aktif" :value="$summary['registered']" :caption="$summary['pending'].' menunggu persetujuan'" />
        <x-dashboard.stat label="Aktif minggu ini" :value="$summary['weekly_active']" caption="Menyelesaikan ≥ 1 tryout dalam 7 hari" />
        <x-dashboard.stat label="Tryout selesai" :value="$summary['finished_attempts']" :caption="$summary['official_attempts'].' percobaan resmi'" />
        <x-dashboard.stat label="Lolos ambang batas" :value="$summary['passed_percent'] !== null ? $summary['passed_percent'].'%' : '—'" caption="Dari nilai resmi terakhir tiap peserta" />
    </div>

    <div class="mt-6 grid gap-6 xl:grid-cols-3">
        <x-dashboard.card title="Bank soal siap pakai" :link="route('admin.questions.index')">
            <ul class="space-y-3">
                @foreach ($categories as $category => $label)
                    @php
                        $ready = (int) ($questionCounts[$category] ?? 0);
                        $need = \App\Support\Skd::STANDARD_COMPOSITION[$category];
                    @endphp
                    <li class="flex items-center justify-between text-sm">
                        <span class="font-medium text-slate-700">{{ $label }}</span>
                        <span class="tabular-nums {{ $ready < $need ? 'text-danger-600' : 'text-slate-900' }}"><strong>{{ $ready }}</strong> soal <span class="text-xs text-slate-400">(1 tryout baku butuh {{ $need }})</span></span>
                    </li>
                @endforeach
            </ul>
            <p class="mt-4 text-xs text-slate-500">{{ $publishedQuizzes }} tryout dipublikasikan · {{ $materialCount }} materi dipublikasikan</p>
        </x-dashboard.card>

        <x-dashboard.card title="Ambang batas berlaku" :link="route('admin.thresholds.index')" link-label="Atur">
            <ul class="space-y-2 text-sm">
                @foreach ($categories as $category => $label)
                    <li class="flex justify-between"><span class="text-slate-600">{{ $label }}</span><strong class="tabular-nums text-slate-900">{{ $thresholds[$category] }}</strong></li>
                @endforeach
            </ul>
        </x-dashboard.card>

        <x-dashboard.card title="Menunggu persetujuan" :link="route('admin.users.index', ['status' => 'menunggu'])">
            @forelse ($pendingUsers as $pending)
                <div class="flex items-center justify-between gap-3 border-b border-slate-100 py-2.5 last:border-0">
                    <span class="min-w-0">
                        <span class="block truncate text-sm font-semibold text-slate-900">{{ $pending->name }}</span>
                        <span class="block truncate text-xs text-slate-500">{{ $pending->email }}</span>
                    </span>
                    <form method="POST" action="{{ route('admin.users.approve', $pending) }}">
                        @csrf
                        <button type="submit" class="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-bold text-white hover:bg-emerald-700">Setujui</button>
                    </form>
                </div>
            @empty
                <p class="text-sm text-slate-500">Tidak ada pendaftar baru.</p>
            @endforelse
        </x-dashboard.card>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <x-dashboard.card title="Sebaran per instansi incaran" :link="route('admin.reports.index')" link-label="Laporan">
            @forelse ($perAgency as $row)
                <div class="flex items-center justify-between gap-3 border-b border-slate-100 py-2.5 text-sm last:border-0">
                    <span class="truncate text-slate-700">{{ $row['agency']->name }}</span>
                    <span class="shrink-0 tabular-nums text-slate-500"><strong class="text-slate-900">{{ $row['followers'] }}</strong> peserta · {{ $row['passed'] }} lolos</span>
                </div>
            @empty
                <p class="text-sm text-slate-500">Belum ada instansi.</p>
            @endforelse
        </x-dashboard.card>

        <x-dashboard.card title="Sebaran per provinsi" :link="route('admin.reports.index')" link-label="Laporan">
            @forelse ($perProvince as $row)
                <div class="flex items-center justify-between gap-3 border-b border-slate-100 py-2.5 text-sm last:border-0">
                    <span class="text-slate-700">{{ $row['province'] }}</span>
                    <strong class="tabular-nums text-slate-900">{{ $row['total'] }}</strong>
                </div>
            @empty
                <p class="text-sm text-slate-500">Belum ada peserta aktif.</p>
            @endforelse
        </x-dashboard.card>
    </div>

</x-layouts.dashboard>
