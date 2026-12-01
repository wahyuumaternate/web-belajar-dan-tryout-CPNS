<x-layouts.dashboard active="kontak" title="Kontak Admin Prodi">

    <x-dashboard.page-heading title="Kontak Admin Prodi" subtitle="Kelola nomor WhatsApp admin prodi yang tampil di halaman Bantuan." />

    <div class="grid lg:grid-cols-3 gap-6">
        <div class="rounded-2xl bg-white border border-slate-200 p-6">
            <h3 class="font-bold text-slate-900">Tambah Kontak</h3>
            <form method="POST" action="{{ route('admin.cs-contacts.store') }}" class="mt-4 space-y-4">
                @csrf
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">Label</label>
                    <input name="label" placeholder="mis. Admin Prodi Informatika" required class="block w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-navy-500/20 focus:border-navy-500">
                    <x-input-error :messages="$errors->get('label')" class="mt-1.5" />
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">Nomor WhatsApp</label>
                    <input name="phone_number" placeholder="6281234567890" required class="block w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-navy-500/20 focus:border-navy-500">
                    <x-input-error :messages="$errors->get('phone_number')" class="mt-1.5" />
                </div>
                <button type="submit" class="w-full rounded-lg bg-[#1E3A8A] text-white hover:bg-navy-800 px-4 py-2.5 text-sm font-bold transition">
                    Simpan
                </button>
            </form>
        </div>

        <div class="lg:col-span-2">
        <div class="flex flex-wrap items-center justify-between gap-3 mb-3">
            <p class="text-sm text-slate-500">{{ $contacts->total() }} kontak admin prodi.</p>
        </div>
        <div class="rounded-2xl bg-white border border-slate-200 overflow-hidden">
            <x-dashboard.table-search :value="$search" placeholder="Cari label..." />
            <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500 border-b border-slate-200">
                    <tr>
                        <th class="px-5 py-3.5">Label</th>
                        <th class="px-5 py-3.5">Nomor</th>
                        <th class="px-5 py-3.5"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($contacts as $contact)
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <td class="px-5 py-4 font-medium text-slate-900">{{ $contact->label }}</td>
                            <td class="px-5 py-4 text-slate-500">{{ $contact->phone_number }}</td>
                            <td class="px-5 py-4 text-right">
                                <x-dashboard.row-actions
                                    :delete-action="route('admin.cs-contacts.destroy', $contact)"
                                    delete-confirm="Kontak admin prodi ini akan dihapus."
                                    delete-title="Hapus kontak?"
                                />
                            </td>
                        </tr>
                    @empty
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <td colspan="3" class="p-0"><x-dashboard.empty-state title="Belum ada kontak admin prodi." /></td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
            </div>
        </div>
        <div class="mt-4">{{ $contacts->links() }}</div>
        </div>
    </div>

</x-layouts.dashboard>
