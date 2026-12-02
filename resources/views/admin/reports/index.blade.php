<x-layouts.dashboard active="laporan" title="Laporan">

    <x-dashboard.page-heading title="Laporan" subtitle="Rekap peserta, tryout, dan capaian ambang batas. NIK dan tanggal lahir tidak pernah ikut diekspor.">
        <a href="{{ route('admin.reports.export') }}" class="inline-flex items-center gap-2 rounded-lg bg-[#1E3A8A] px-4 py-2.5 text-sm font-bold text-white transition hover:bg-navy-800 whitespace-nowrap">Ekspor rekap Excel</a>
    </x-dashboard.page-heading>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-dashboard.stat label="Peserta aktif" :value="$summary['registered']" :caption="$summary['pending'].' menunggu persetujuan'" />
        <x-dashboard.stat label="Aktif mingguan" :value="$summary['registered'] > 0 ? round($summary['weekly_active'] / $summary['registered'] * 100).'%' : '—'" :caption="$summary['weekly_active'].' peserta, target 80%'" />
        <x-dashboard.stat label="Tryout selesai" :value="$summary['finished_attempts']" :caption="$summary['official_attempts'].' percobaan resmi'" />
        <x-dashboard.stat label="Lolos ambang batas" :value="$summary['passed_percent'] !== null ? $summary['passed_percent'].'%' : '—'" caption="Nilai resmi terakhir, target 60%" />
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <x-dashboard.card title="Per instansi incaran">
            <div class="overflow-x-auto -mx-6 px-6">
                <table class="w-full text-left text-sm">
                    <thead class="text-xs font-semibold uppercase tracking-wide text-slate-500 border-b border-slate-200">
                        <tr><th class="py-2.5 pr-4">Instansi</th><th class="py-2.5 px-4 text-right">Peserta</th><th class="py-2.5 pl-4 text-right">Lolos</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($perAgency as $row)
                            <tr>
                                <td class="py-2.5 pr-4 text-slate-700">{{ $row['agency']->name }}</td>
                                <td class="py-2.5 px-4 text-right tabular-nums">{{ $row['followers'] }}</td>
                                <td class="py-2.5 pl-4 text-right tabular-nums">{{ $row['passed'] }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="py-4 text-slate-500">Belum ada instansi.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-dashboard.card>

        <x-dashboard.card title="Per provinsi domisili">
            <div class="overflow-x-auto -mx-6 px-6">
                <table class="w-full text-left text-sm">
                    <thead class="text-xs font-semibold uppercase tracking-wide text-slate-500 border-b border-slate-200">
                        <tr><th class="py-2.5 pr-4">Provinsi</th><th class="py-2.5 pl-4 text-right">Peserta aktif</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($perProvince as $row)
                            <tr>
                                <td class="py-2.5 pr-4 text-slate-700">{{ $row['province'] }}</td>
                                <td class="py-2.5 pl-4 text-right tabular-nums">{{ $row['total'] }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="2" class="py-4 text-slate-500">Belum ada peserta aktif.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-dashboard.card>
    </div>

</x-layouts.dashboard>
