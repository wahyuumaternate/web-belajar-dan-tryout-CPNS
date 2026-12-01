@php
    $isSystem = $role->exists && in_array($role->name, \App\Support\AppPermissions::SYSTEM_ROLES, true);
    $isSuperAdmin = $role->name === \App\Support\AppPermissions::ROLE_ADMIN;
    $checked = collect(old('permissions', $role->exists ? $role->permissions->pluck('name')->all() : []));
@endphp

<div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm shadow-slate-200/60 lg:p-8 space-y-6">
    <div>
        <label for="name" class="block text-sm font-semibold text-slate-700 mb-1.5">Nama Role <span class="text-danger-600">*</span></label>
        <input
            id="name"
            name="name"
            value="{{ old('name', $role->name) }}"
            required
            @disabled($isSystem)
            placeholder="mis. operator"
            class="block w-full max-w-md rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-navy-500/20 focus:border-navy-500 disabled:bg-slate-50 disabled:text-slate-500"
        >
        @if ($isSystem)
            <input type="hidden" name="name" value="{{ $role->name }}">
            <p class="mt-1.5 text-xs text-slate-500">Nama role bawaan sistem tidak dapat diubah.</p>
        @else
            <p class="mt-1.5 text-xs text-slate-500">Huruf kecil dan tanda hubung, mis. <code>operator-dokumen</code>.</p>
        @endif
        <x-input-error :messages="$errors->get('name')" class="mt-1.5" />
    </div>

    <div>
        <h3 class="text-sm font-semibold text-slate-700">Permission</h3>

        @if ($isSuperAdmin)
            <p class="mt-2 rounded-lg bg-navy-50 px-4 py-3 text-sm text-navy-700">
                Role <strong>admin</strong> selalu memiliki semua akses dan tidak dapat dibatasi.
            </p>
        @else
            <p class="mt-1 text-xs text-slate-500">Pilih modul yang boleh diakses pengguna dengan role ini.</p>
            <x-input-error :messages="$errors->get('permissions.*')" class="mt-1.5" />

            <div class="mt-4 grid md:grid-cols-2 gap-4">
                @foreach (\App\Support\AppPermissions::GROUPS as $group => $permissions)
                    <fieldset class="rounded-xl border border-slate-200 p-4">
                        <legend class="px-1 text-xs font-semibold uppercase tracking-wide text-slate-500">{{ $group }}</legend>
                        <div class="mt-1 space-y-2.5">
                            @foreach ($permissions as $permission => $label)
                                <label class="flex items-start gap-2.5 text-sm text-slate-700">
                                    <input
                                        type="checkbox"
                                        name="permissions[]"
                                        value="{{ $permission }}"
                                        @checked($checked->contains($permission))
                                        class="mt-0.5 rounded border-slate-300 text-navy-800 focus:ring-navy-500/30"
                                    >
                                    <span>{{ $label }}</span>
                                </label>
                            @endforeach
                        </div>
                    </fieldset>
                @endforeach
            </div>
        @endif
    </div>

    <div class="sticky bottom-0 z-10 -mx-6 -mb-6 flex flex-wrap items-center gap-3 rounded-b-2xl border-t border-slate-200 bg-white/95 px-6 py-4 backdrop-blur lg:-mx-8 lg:-mb-8 lg:px-8">
        <button type="submit" class="inline-flex items-center gap-2 rounded-lg bg-[#1E3A8A] px-5 py-2.5 text-sm font-bold text-white transition hover:bg-navy-800">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" /></svg>
            Simpan
        </button>
        <a href="{{ route('admin.roles.index') }}" class="rounded-lg px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-100">Batal</a>
    </div>
</div>
