<x-layouts.dashboard active="ambang-batas" title="Ambang Batas SKD">

    @php $fieldClass = 'block w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-navy-500/20 focus:border-navy-500'; @endphp

    <x-dashboard.page-heading title="Ambang Batas SKD" subtitle="Nilai minimal tiap subtes per tahun seleksi. Wajib dicek ulang dengan PermenPANRB terbaru sebelum dipakai." />

    @if ($errors->any())
        <div class="mb-4 rounded-xl border border-danger-600/20 bg-danger-50 px-4 py-3 text-sm text-danger-600">{{ $errors->first() }}</div>
    @endif

    <div class="mb-6 rounded-2xl border border-sky-200 bg-sky-50 px-5 py-4 text-sm text-sky-900">
        Ambang batas yang berlaku sekarang:
        <strong>TWK {{ $current['twk'] }}</strong> · <strong>TIU {{ $current['tiu'] }}</strong> · <strong>TKP {{ $current['tkp'] }}</strong>.
        Hasil tryout yang sudah dinilai menyimpan ambang batas saat itu dan tidak berubah.
    </div>

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_22rem]">
        <div class="rounded-2xl bg-white border border-slate-200 overflow-hidden">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500 border-b border-slate-200">
                    <tr><th class="px-5 py-3.5">Tahun</th><th class="px-5 py-3.5">TWK</th><th class="px-5 py-3.5">TIU</th><th class="px-5 py-3.5">TKP</th><th class="px-5 py-3.5">Dasar</th><th class="px-5 py-3.5 text-right">Aksi</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($thresholds as $threshold)
                        <tr x-data="{ editing: false }">
                            <td colspan="6" class="p-0">
                                <form method="POST" action="{{ route('admin.thresholds.update', $threshold) }}" class="grid grid-cols-[5rem_1fr_1fr_1fr_2fr_auto] items-center gap-2 px-5 py-3">
                                    @csrf
                                    @method('PUT')
                                    <input name="year" type="number" value="{{ $threshold->year }}" :readonly="!editing" class="w-full rounded border-slate-200 px-2 py-1.5 text-sm font-bold" aria-label="Tahun">
                                    @foreach (['twk', 'tiu', 'tkp'] as $category)
                                        <input name="{{ $category }}" type="number" min="0" value="{{ $threshold->{$category} }}" :readonly="!editing" class="w-full rounded border-slate-200 px-2 py-1.5 text-sm tabular-nums" aria-label="{{ strtoupper($category) }}">
                                    @endforeach
                                    <input name="legal_basis" value="{{ $threshold->legal_basis }}" :readonly="!editing" class="w-full rounded border-slate-200 px-2 py-1.5 text-xs" aria-label="Dasar hukum">
                                    <div class="flex justify-end gap-1.5">
                                        <button type="button" x-show="!editing" @click="editing = true" class="rounded-lg bg-navy-50 px-3 py-1.5 text-xs font-bold text-navy-700">Ubah</button>
                                        <button type="submit" x-show="editing" x-cloak class="rounded-lg bg-[#1E3A8A] px-3 py-1.5 text-xs font-bold text-white">Simpan</button>
                                    </div>
                                </form>
                                <form method="POST" action="{{ route('admin.thresholds.destroy', $threshold) }}" data-confirm="Ambang batas tahun {{ $threshold->year }} akan dihapus." class="px-5 pb-3 -mt-1 text-right">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-xs font-semibold text-danger-600 hover:underline">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="p-0"><x-dashboard.empty-state title="Belum ada ambang batas." message="Sementara dipakai nilai bawaan TWK {{ $defaults['twk'] }}, TIU {{ $defaults['tiu'] }}, TKP {{ $defaults['tkp'] }}." /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <form method="POST" action="{{ route('admin.thresholds.store') }}" class="rounded-2xl border border-slate-200 bg-white p-6 space-y-4 h-fit">
            @csrf
            <h2 class="text-base font-extrabold text-slate-900">Tambah tahun seleksi</h2>
            <div>
                <label for="year" class="block text-sm font-semibold text-slate-700 mb-1.5">Tahun</label>
                <input id="year" name="year" type="number" value="{{ old('year', now()->year) }}" required class="{{ $fieldClass }}">
            </div>
            <div class="grid grid-cols-3 gap-3">
                @foreach (\App\Support\Skd::CATEGORIES as $category => $label)
                    <div>
                        <label for="new_{{ $category }}" class="block text-sm font-semibold text-slate-700 mb-1.5">{{ $label }}</label>
                        <input id="new_{{ $category }}" name="{{ $category }}" type="number" min="0" value="{{ old($category, $defaults[$category]) }}" required class="{{ $fieldClass }}">
                    </div>
                @endforeach
            </div>
            <div>
                <label for="legal_basis" class="block text-sm font-semibold text-slate-700 mb-1.5">Dasar hukum</label>
                <input id="legal_basis" name="legal_basis" value="{{ old('legal_basis') }}" placeholder="mis. PermenPANRB No. ... Tahun ..." class="{{ $fieldClass }}">
            </div>
            <button type="submit" class="w-full rounded-lg bg-[#1E3A8A] px-4 py-2.5 text-sm font-bold text-white hover:bg-navy-800">Simpan</button>
        </form>
    </div>

</x-layouts.dashboard>
