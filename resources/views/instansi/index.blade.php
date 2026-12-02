<x-layouts.dashboard active="instansi" title="Instansi & Formasi">

    @php $maxTargets = \App\Models\User::MAX_TARGET_AGENCIES; @endphp

    <x-dashboard.page-heading title="Instansi & Formasi" subtitle="Kuota, jumlah pelamar, dan jumlah pelamar yang sudah submit per instansi." />

    <form method="GET" class="mb-4 flex flex-wrap gap-3">
        <label for="q" class="sr-only">Cari instansi</label>
        <input id="q" type="search" name="q" value="{{ $search }}" placeholder="Cari instansi..." class="flex-1 min-w-48 rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-navy-500/20 focus:border-navy-500">
        <button class="rounded-lg bg-[#1E3A8A] px-4 py-2.5 text-sm font-bold text-white hover:bg-navy-800">Cari</button>
    </form>

    <div class="rounded-2xl bg-white border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500 border-b border-slate-200">
                    <tr>
                        <th class="px-5 py-3.5">Nama Instansi</th>
                        <th class="px-5 py-3.5 text-right">Jumlah Kuota</th>
                        <th class="px-5 py-3.5 text-right">Jumlah Pelamar</th>
                        <th class="px-5 py-3.5 text-right">Sudah Submit</th>
                        <th class="px-5 py-3.5 text-right"><span class="sr-only">Incaran</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($agencies as $agency)
                        @php $isTarget = in_array($agency->id, $myAgencyIds, true); @endphp
                        <tr @class(['bg-sky-50' => $isTarget])>
                            <td class="px-5 py-3.5 font-semibold text-slate-900">{{ $agency->name }}</td>
                            <td class="px-5 py-3.5 text-right tabular-nums text-slate-700">{{ number_format($agency->quota, 0, ',', '.') }}</td>
                            <td class="px-5 py-3.5 text-right tabular-nums text-slate-700">{{ number_format($agency->applicant_count, 0, ',', '.') }}</td>
                            <td class="px-5 py-3.5 text-right tabular-nums text-slate-700">{{ number_format($agency->submitted_count, 0, ',', '.') }}</td>
                            <td class="px-5 py-3.5 text-right">
                                <form method="POST" action="{{ route('instansi.toggle', $agency) }}">
                                    @csrf
                                    <button type="submit"
                                        title="{{ $isTarget ? 'Hapus dari instansi incaran' : 'Jadikan instansi incaran (maks. '.$maxTargets.')' }}"
                                        class="whitespace-nowrap rounded-lg px-3 py-1.5 text-xs font-bold transition disabled:cursor-not-allowed disabled:opacity-40 {{ $isTarget ? 'bg-sky-100 text-sky-700 hover:bg-sky-200' : 'bg-navy-50 text-navy-700 hover:bg-navy-100' }}"
                                        @disabled(! $isTarget && count($myAgencyIds) >= $maxTargets)>
                                        {{ $isTarget ? '★ Incaran' : '☆ Incar' }}
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="p-0"><x-dashboard.empty-state title="Instansi tidak ditemukan." icon="search" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($agencies->hasPages())
            <div class="px-5 py-4 border-t border-slate-200">{{ $agencies->links() }}</div>
        @endif
    </div>

</x-layouts.dashboard>
