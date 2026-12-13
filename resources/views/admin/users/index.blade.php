<x-layouts.dashboard active="pengguna" title="Pengguna">

    @php
        $selectClass = 'rounded-lg border border-slate-200 bg-white pl-3 pr-9 py-2.5 text-sm text-slate-700 focus:outline-none focus:ring-2 focus:ring-navy-500/20 focus:border-navy-500';
    @endphp

    <x-dashboard.page-heading title="Pengguna" subtitle="Setujui pendaftar, buat akun peserta atau super admin, lihat detail dan riwayat nilai, serta nonaktifkan akun.">
        <a href="{{ route('admin.users.create') }}" class="inline-flex items-center gap-2 rounded-lg bg-[#1E3A8A] px-4 py-2.5 text-sm font-bold text-white transition hover:bg-navy-800 whitespace-nowrap">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" d="M12 5v14M5 12h14" /></svg>
            Tambah Pengguna
        </a>
    </x-dashboard.page-heading>

    @if ($errors->any())
        <div class="mb-4 rounded-xl border border-danger-600/20 bg-danger-50 px-4 py-3 text-sm text-danger-600">{{ $errors->first() }}</div>
    @endif

    <div class="grid sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-6">
        <x-dashboard.stat-card label="Total Pengguna" :value="$stats['total']" tone="navy">
            <x-slot:icon><path d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z" /></x-slot:icon>
        </x-dashboard.stat-card>
        <x-dashboard.stat-card label="Aktif" :value="$stats['aktif']" tone="success">
            <x-slot:icon><path d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" /></x-slot:icon>
        </x-dashboard.stat-card>
        <x-dashboard.stat-card label="Nonaktif" :value="$stats['nonaktif']" tone="danger">
            <x-slot:icon><path d="M18.364 18.364A9 9 0 0 0 5.636 5.636m12.728 12.728A9 9 0 0 1 5.636 5.636m12.728 12.728L5.636 5.636" /></x-slot:icon>
        </x-dashboard.stat-card>
        <x-dashboard.stat-card label="Menunggu Persetujuan" :value="$stats['menunggu']" tone="amber">
            <x-slot:icon><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" /><path d="m9 12 2 2 4-4" /></x-slot:icon>
        </x-dashboard.stat-card>
    </div>

    <div class="rounded-2xl bg-white border border-slate-200 overflow-hidden">
        <x-dashboard.table-search :value="$search" placeholder="Cari nama atau email...">
            <x-slot:filters>
                <select name="role" @change="$el.form.submit()" class="{{ $selectClass }}">
                    <option value="">Semua Peran</option>
                    @foreach (\App\Support\AppPermissions::ROLE_LABELS as $role => $roleLabel)
                        <option value="{{ $role }}" @selected($selectedRole === $role)>{{ $roleLabel }}</option>
                    @endforeach
                </select>
                <select name="status" @change="$el.form.submit()" class="{{ $selectClass }}">
                    <option value="">Semua Status</option>
                    @foreach (\App\Models\User::STATUSES as $status => $statusLabel)
                        <option value="{{ $status }}" @selected($selectedStatus === $status)>{{ $statusLabel }}</option>
                    @endforeach
                </select>
            </x-slot:filters>
        </x-dashboard.table-search>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500 border-b border-slate-200">
                    <tr>
                        <th class="px-5 py-3.5">Nama</th>
                        <th class="px-5 py-3.5">Peran</th>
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
                                        <p class="font-semibold text-slate-900 truncate">
                                            <a href="{{ route('admin.users.show', $user) }}" class="hover:text-navy-700 hover:underline">{{ $user->name }}</a>
                                            @if (auth()->user()->is($user))
                                                <span class="ml-1 text-xs font-normal text-slate-400">(Anda)</span>
                                            @endif
                                        </p>
                                        <p class="text-xs text-slate-400 truncate">{{ $user->email }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-4">
                                @foreach ($user->roles as $role)
                                    <span class="inline-flex items-center rounded-full bg-navy-50 px-2.5 py-0.5 text-xs font-semibold text-navy-700 border border-slate-200">{{ \App\Support\AppPermissions::ROLE_LABELS[$role->name] ?? $role->name }}</span>
                                @endforeach
                            </td>
                            <td class="px-5 py-4">
                                @if ($user->isPending())
                                    <span class="inline-flex items-center rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-semibold text-amber-700 ring-1 ring-amber-200">Menunggu</span>
                                @else
                                    <x-dashboard.status-dot :active="$user->status === 'aktif'" :label="$user->statusLabel()" />
                                @endif
                            </td>
                            <td class="px-5 py-4 text-slate-600 whitespace-nowrap">{{ $user->created_at?->format('d M Y') }}</td>
                            <td class="px-5 py-4">
                                <x-dashboard.row-actions
                                    :edit-url="route('admin.users.edit', $user)"
                                    :delete-action="auth()->user()->is($user) ? null : route('admin.users.destroy', $user)"
                                    delete-confirm="Pengguna ini akan dihapus beserta seluruh datanya. Tindakan ini tidak dapat dibatalkan."
                                    delete-title="Hapus pengguna?"
                                >
                                    <x-icon-button :href="route('admin.users.show', $user)" icon="eye" label="Detail & riwayat nilai" tone="neutral" />
                                    @if ($user->isPending())
                                        <form method="POST" action="{{ route('admin.users.approve', $user) }}" class="inline-flex">
                                            @csrf
                                            <button type="submit" class="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-bold text-white hover:bg-emerald-700">Setujui</button>
                                        </form>
                                    @endif
                                </x-dashboard.row-actions>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="p-0"><x-dashboard.empty-state title="Tidak ada pengguna." /></td>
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
