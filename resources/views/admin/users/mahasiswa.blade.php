<x-layouts.dashboard active="mahasiswa" title="Mahasiswa">

    @php
        $selectClass = 'rounded-lg border border-slate-200 bg-white pl-3 pr-9 py-2.5 text-sm text-slate-700 focus:outline-none focus:ring-2 focus:ring-navy-500/20 focus:border-navy-500';
    @endphp

    <x-dashboard.page-heading title="Mahasiswa" subtitle="Kelola akun mahasiswa Program Studi Informatika.">
        <a href="{{ route('admin.users.create', ['role' => \App\Support\AppPermissions::ROLE_MAHASISWA]) }}" class="rounded-lg bg-[#1E3A8A] text-white hover:bg-navy-800 px-4 py-2.5 text-sm font-bold transition whitespace-nowrap">
            Tambah Mahasiswa
        </a>
    </x-dashboard.page-heading>

    @if ($errors->any())
        <div class="mb-4 rounded-xl border border-danger-600/20 bg-danger-50 px-4 py-3 text-sm text-danger-600">{{ $errors->first() }}</div>
    @endif

    <div class="grid sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-6">
        <x-dashboard.stat-card label="Total Mahasiswa" :value="$stats['total']" tone="navy">
            <x-slot:icon><path d="M22 10 12 5 2 10l10 5 10-5Z" /><path d="M6 12v5c3 3 9 3 12 0v-5" /></x-slot:icon>
        </x-dashboard.stat-card>
        <x-dashboard.stat-card label="Aktif" :value="$stats['aktif']" tone="success">
            <x-slot:icon><path d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" /></x-slot:icon>
        </x-dashboard.stat-card>
        <x-dashboard.stat-card label="Nonaktif" :value="$stats['nonaktif']" tone="danger">
            <x-slot:icon><path d="M18.364 18.364A9 9 0 0 0 5.636 5.636m12.728 12.728A9 9 0 0 1 5.636 5.636m12.728 12.728L5.636 5.636" /></x-slot:icon>
        </x-dashboard.stat-card>
        <x-dashboard.stat-card label="Daftar Bulan Ini" :value="$stats['baru']" tone="amber">
            <x-slot:icon><path d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5" /></x-slot:icon>
        </x-dashboard.stat-card>
    </div>

    <div class="rounded-2xl bg-white border border-slate-200 overflow-hidden">
        <x-dashboard.table-search :value="$search" placeholder="Cari nama, email, atau NIM...">
            <x-slot:filters>
                <select name="status" @change="$el.form.submit()" class="{{ $selectClass }}">
                    <option value="">Semua Status</option>
                    <option value="aktif" @selected($selectedStatus === 'aktif')>Aktif</option>
                    <option value="nonaktif" @selected($selectedStatus === 'nonaktif')>Nonaktif</option>
                </select>
            </x-slot:filters>
        </x-dashboard.table-search>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500 border-b border-slate-200">
                    <tr>
                        <th class="px-5 py-3.5">Nama</th>
                        <th class="px-5 py-3.5">NIM & WhatsApp</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5">Terdaftar</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($users as $user)
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <td class="px-5 py-4">
                                <div class="flex items-center gap-3">
                                    <span class="flex items-center justify-center w-9 h-9 shrink-0 overflow-hidden rounded-full bg-navy-50 text-sm font-semibold text-navy-700 border border-slate-200">
                                        @if ($user->photoUrl())
                                            <img src="{{ $user->photoUrl() }}" alt="" class="w-full h-full object-cover">
                                        @else
                                            {{ strtoupper(substr($user->name, 0, 1)) }}
                                        @endif
                                    </span>
                                    <div class="min-w-0">
                                        <p class="font-semibold text-slate-900 truncate">{{ $user->name }}</p>
                                        <p class="text-xs text-slate-400 truncate">{{ $user->email }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-4">
                                <p class="text-slate-700 font-mono text-xs">{{ $user->nim ?? '-' }}</p>
                                <p class="text-xs text-slate-400">{{ $user->whatsapp ?? '-' }}</p>
                            </td>
                            <td class="px-5 py-4">
                                <x-dashboard.status-dot :active="$user->status === 'aktif'" :label="$user->status === 'aktif' ? 'Aktif' : 'Nonaktif'" />
                            </td>
                            <td class="px-5 py-4 text-slate-600 whitespace-nowrap">{{ $user->created_at?->format('d M Y') }}</td>
                            <td class="px-5 py-4">
                                <div class="flex items-center justify-end gap-2">
                                    <x-dashboard.row-actions
                                        :edit-url="route('admin.users.edit', $user)"
                                        :delete-action="route('admin.users.destroy', $user)"
                                        delete-confirm="Mahasiswa ini akan dihapus beserta progres dan nilai kuisnya. Tindakan ini tidak dapat dibatalkan."
                                        delete-title="Hapus mahasiswa?"
                                    >
                                        <x-icon-button :href="route('admin.monitoring.student', $user)" icon="chart" label="Lihat progres" />
                                    </x-dashboard.row-actions>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="p-0"><x-dashboard.empty-state title="Tidak ada mahasiswa." /></td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($users->hasPages())
            <div class="px-5 py-4 border-t border-slate-200">{{ $users->links() }}</div>
        @endif
    </div>

</x-layouts.dashboard>
