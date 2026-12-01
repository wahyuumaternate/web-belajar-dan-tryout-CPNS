<x-layouts.dashboard active="role" title="Role & Hak Akses">

    <x-dashboard.page-heading title="Role & Hak Akses" subtitle="Atur role pengguna dan permission yang dimiliki setiap role.">
        <a href="{{ route('admin.roles.create') }}" class="inline-flex items-center gap-2 rounded-lg bg-[#1E3A8A] px-4 py-2.5 text-sm font-bold text-white transition hover:bg-navy-800 whitespace-nowrap">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" d="M12 5v14M5 12h14" /></svg>
            Tambah Role
        </a>
    </x-dashboard.page-heading>

    @if ($errors->any())
        <div class="mb-4 rounded-xl border border-danger-600/20 bg-danger-50 px-4 py-3 text-sm text-danger-600">{{ $errors->first() }}</div>
    @endif

    <div class="rounded-2xl bg-white border border-slate-200 overflow-hidden">
        <x-dashboard.table-search :value="$search" placeholder="Cari nama role..." />

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500 border-b border-slate-200">
                    <tr>
                        <th class="px-5 py-3.5">Role</th>
                        <th class="px-5 py-3.5">Permission</th>
                        <th class="px-5 py-3.5">Pengguna</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($roles as $role)
                        @php $isSystem = in_array($role->name, \App\Support\AppPermissions::SYSTEM_ROLES, true); @endphp
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <td class="px-5 py-4">
                                <p class="font-semibold text-slate-900">{{ $role->name }}</p>
                                @if ($isSystem)
                                    <span class="mt-1 inline-flex items-center rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-500 border border-slate-200">Bawaan sistem</span>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-slate-600">
                                @if ($role->name === \App\Support\AppPermissions::ROLE_ADMIN)
                                    <span class="font-semibold text-navy-700">Semua akses</span>
                                @else
                                    {{ $role->permissions_count }} permission
                                @endif
                            </td>
                            <td class="px-5 py-4 text-slate-600">{{ $role->users_count }} pengguna</td>
                            <td class="px-5 py-4">
                                <x-dashboard.row-actions
                                    :edit-url="route('admin.roles.edit', $role)"
                                    :delete-action="$isSystem ? null : route('admin.roles.destroy', $role)"
                                    delete-confirm="Role ini akan dihapus. Pengguna dengan role ini kehilangan hak aksesnya."
                                    delete-title="Hapus role?"
                                />
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="p-0"><x-dashboard.empty-state title="Tidak ada role." /></td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($roles->hasPages())
            <div class="px-5 py-4 border-t border-slate-200">{{ $roles->links() }}</div>
        @endif
    </div>

</x-layouts.dashboard>
