<x-layouts.dashboard active="instansi-admin" title="Instansi & Formasi">

    @php
        $fieldClass = 'block w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-navy-500/20 focus:border-navy-500';
        $emptyForm = ['action' => route('admin.agencies.store'), 'method' => 'POST', 'key' => 'baru', 'name' => '', 'quota' => 0, 'applicant_count' => 0, 'submitted_count' => 0, 'is_active' => true];
        // Validasi gagal: buka lagi modal yang sama dengan isian terakhir.
        $reopen = $errors->any() && old('_modal_agency') !== null;
        $initialForm = $reopen ? [
            'action' => old('_modal_agency') === 'baru' ? route('admin.agencies.store') : route('admin.agencies.update', old('_modal_agency')),
            'method' => old('_modal_agency') === 'baru' ? 'POST' : 'PUT',
            'key' => old('_modal_agency'),
            'name' => old('name', ''),
            'quota' => old('quota', 0),
            'applicant_count' => old('applicant_count', 0),
            'submitted_count' => old('submitted_count', 0),
            'is_active' => (bool) old('is_active'),
        ] : $emptyForm;
    @endphp

    <div x-data="{
        form: @js($initialForm),
        empty: @js($emptyForm),
        get isNew() { return this.form.key === 'baru' },
        create() { this.form = { ...this.empty }; this.$dispatch('open-modal', 'agency-form') },
        edit(agency) { this.form = { ...agency }; this.$dispatch('open-modal', 'agency-form') },
    }">
        <x-dashboard.page-heading title="Instansi & Formasi" subtitle="Nama instansi, kuota, jumlah pelamar, dan jumlah yang sudah submit.">
            <button type="button" @click="create()" class="inline-flex items-center gap-2 rounded-lg bg-[#1E3A8A] px-4 py-2.5 text-sm font-bold text-white transition hover:bg-navy-800 whitespace-nowrap">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" d="M12 5v14M5 12h14" /></svg>
                Tambah Instansi
            </button>
        </x-dashboard.page-heading>

        <div class="rounded-2xl bg-white border border-slate-200 overflow-hidden">
            <x-dashboard.table-search :value="$search" placeholder="Cari instansi..." />
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500 border-b border-slate-200">
                        <tr>
                            <th class="px-5 py-3.5">Nama Instansi</th>
                            <th class="px-5 py-3.5 text-right">Kuota</th>
                            <th class="px-5 py-3.5 text-right">Pelamar</th>
                            <th class="px-5 py-3.5 text-right">Sudah Submit</th>
                            <th class="px-5 py-3.5">Status</th>
                            <th class="px-5 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($agencies as $agency)
                            @php
                                $editData = [
                                    'action' => route('admin.agencies.update', $agency), 'method' => 'PUT', 'key' => $agency->slug,
                                    'name' => $agency->name, 'quota' => $agency->quota, 'applicant_count' => $agency->applicant_count,
                                    'submitted_count' => $agency->submitted_count, 'is_active' => $agency->is_active,
                                ];
                            @endphp
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-5 py-3.5 font-semibold text-slate-900">{{ $agency->name }}</td>
                                <td class="px-5 py-3.5 text-right tabular-nums">{{ $agency->quota > 0 ? number_format($agency->quota, 0, ',', '.') : '—' }}</td>
                                <td class="px-5 py-3.5 text-right tabular-nums">{{ number_format($agency->applicant_count, 0, ',', '.') }}</td>
                                <td class="px-5 py-3.5 text-right tabular-nums">{{ number_format($agency->submitted_count, 0, ',', '.') }}</td>
                                <td class="px-5 py-3.5"><x-dashboard.status-dot :active="$agency->is_active" :label="$agency->is_active ? 'Tampil' : 'Disembunyikan'" /></td>
                                <td class="px-5 py-3.5">
                                    <x-dashboard.row-actions :delete-action="route('admin.agencies.destroy', $agency)" delete-confirm="Instansi ini akan dihapus dan dilepas dari incaran peserta." delete-title="Hapus instansi?">
                                        <x-icon-button icon="edit" label="Ubah" @click="edit({{ \Illuminate\Support\Js::from($editData) }})" />
                                    </x-dashboard.row-actions>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="p-0"><x-dashboard.empty-state title="Belum ada instansi." /></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($agencies->hasPages())
                <div class="px-5 py-4 border-t border-slate-200">{{ $agencies->links() }}</div>
            @endif
        </div>

        <x-modal name="agency-form" :show="$reopen" max-width="lg" focusable>
            <form method="POST" :action="form.action" class="p-6">
                @csrf
                <input type="hidden" name="_method" :value="form.method">
                <input type="hidden" name="_modal_agency" :value="form.key">

                <div class="flex items-start justify-between gap-4">
                    <div>
                        <h2 class="text-lg font-extrabold tracking-tight text-slate-900" x-text="isNew ? 'Tambah Instansi' : 'Ubah Instansi'"></h2>
                        <p class="mt-1 text-sm text-slate-500">Isi dengan data resmi seleksi tahun berjalan, mis. dari SSCASN.</p>
                    </div>
                    <button type="button" @click="$dispatch('close-modal', 'agency-form')" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-600" aria-label="Tutup">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" /></svg>
                    </button>
                </div>

                <div class="mt-5 grid gap-4 sm:grid-cols-3">
                    <div class="sm:col-span-3">
                        <label for="agency-name" class="block text-sm font-semibold text-slate-700 mb-1.5">Nama instansi <span class="text-danger-600">*</span></label>
                        <input id="agency-name" name="name" x-model="form.name" required maxlength="200" class="{{ $fieldClass }}">
                        <x-input-error :messages="$errors->get('name')" class="mt-1.5" />
                    </div>
                    @foreach (['quota' => 'Kuota', 'applicant_count' => 'Pelamar', 'submitted_count' => 'Sudah submit'] as $field => $label)
                        <div>
                            <label for="agency-{{ $field }}" class="block text-sm font-semibold text-slate-700 mb-1.5">{{ $label }} <span class="text-danger-600">*</span></label>
                            <input id="agency-{{ $field }}" type="number" min="0" name="{{ $field }}" x-model="form.{{ $field }}" required class="{{ $fieldClass }} tabular-nums">
                            <x-input-error :messages="$errors->get($field)" class="mt-1.5" />
                        </div>
                    @endforeach
                    <label class="flex items-center gap-2 text-sm text-slate-700 sm:col-span-3">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" name="is_active" value="1" x-model="form.is_active" class="rounded border-slate-300 text-navy-700">
                        Tampilkan ke peserta
                    </label>
                </div>

                <div class="mt-6 flex justify-end gap-2">
                    <button type="button" @click="$dispatch('close-modal', 'agency-form')" class="rounded-lg px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-100">Batal</button>
                    <button type="submit" class="rounded-lg bg-[#1E3A8A] px-5 py-2.5 text-sm font-bold text-white transition hover:bg-navy-800" x-text="isNew ? 'Simpan Instansi' : 'Simpan Perubahan'"></button>
                </div>
            </form>
        </x-modal>
    </div>

</x-layouts.dashboard>
