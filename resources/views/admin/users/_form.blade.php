@php
    $inputClass = 'block w-full rounded-lg border border-slate-200 px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-navy-500/20 focus:border-navy-500';
    $currentRole = old('role', $user->exists ? $user->getRoleNames()->first() : ($defaultRole ?? \App\Support\AppPermissions::ROLE_DOSEN));
    $backRoute = $currentRole === \App\Support\AppPermissions::ROLE_MAHASISWA ? route('admin.mahasiswa.index') : route('admin.users.index');
@endphp

<div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm shadow-slate-200/60 lg:p-8 space-y-5">
    @if ($errors->has('role') && ! $errors->has('name'))
        <div class="rounded-xl border border-danger-600/20 bg-danger-50 px-4 py-3 text-sm text-danger-600">{{ $errors->first('role') }}</div>
    @endif

    <div class="grid sm:grid-cols-2 gap-4">
        <div>
            <label for="name" class="block text-sm font-semibold text-slate-700 mb-1.5">Nama <span class="text-danger-600">*</span></label>
            <input id="name" name="name" value="{{ old('name', $user->name) }}" required class="{{ $inputClass }}">
            <x-input-error :messages="$errors->get('name')" class="mt-1.5" />
        </div>
        <div>
            <label for="email" class="block text-sm font-semibold text-slate-700 mb-1.5">Email <span class="text-danger-600">*</span></label>
            <input id="email" type="email" name="email" value="{{ old('email', $user->email) }}" required class="{{ $inputClass }}">
            <x-input-error :messages="$errors->get('email')" class="mt-1.5" />
        </div>
        <div>
            <label for="nim" class="block text-sm font-semibold text-slate-700 mb-1.5">NIM</label>
            <input id="nim" name="nim" value="{{ old('nim', $user->nim) }}" inputmode="numeric" maxlength="20" class="{{ $inputClass }}">
            <p class="mt-1.5 text-xs text-slate-400">Wajib untuk role mahasiswa.</p>
            <x-input-error :messages="$errors->get('nim')" class="mt-1.5" />
        </div>
        <div>
            <label for="whatsapp" class="block text-sm font-semibold text-slate-700 mb-1.5">WhatsApp</label>
            <input id="whatsapp" name="whatsapp" value="{{ old('whatsapp', $user->whatsapp) }}" class="{{ $inputClass }}">
            <x-input-error :messages="$errors->get('whatsapp')" class="mt-1.5" />
        </div>
        <div>
            <label for="role" class="block text-sm font-semibold text-slate-700 mb-1.5">Role <span class="text-danger-600">*</span></label>
            <select id="role" name="role" required class="{{ $inputClass }}">
                @foreach ($roles as $role)
                    <option value="{{ $role }}" @selected($currentRole === $role)>{{ \App\Support\AppPermissions::ROLE_LABELS[$role] ?? $role }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="status" class="block text-sm font-semibold text-slate-700 mb-1.5">Status <span class="text-danger-600">*</span></label>
            <select id="status" name="status" required class="{{ $inputClass }}">
                <option value="aktif" @selected(old('status', $user->status) === 'aktif')>Aktif</option>
                <option value="nonaktif" @selected(old('status', $user->status) === 'nonaktif')>Nonaktif (tidak bisa login)</option>
            </select>
            <x-input-error :messages="$errors->get('status')" class="mt-1.5" />
        </div>
    </div>

    <div class="pt-5 border-t border-slate-100">
        <h3 class="text-sm font-semibold text-slate-700">Password</h3>
        <p class="mt-1 text-xs text-slate-500">
            {{ $user->exists ? 'Kosongkan jika tidak ingin mengganti password.' : 'Minimal 8 karakter.' }}
        </p>
        <div class="mt-3 grid sm:grid-cols-2 gap-4">
            <div>
                <label for="password" class="block text-sm font-semibold text-slate-700 mb-1.5">Password @unless ($user->exists)<span class="text-danger-600">*</span>@endunless</label>
                <input id="password" type="password" name="password" autocomplete="new-password" @required(! $user->exists) class="{{ $inputClass }}">
                <x-input-error :messages="$errors->get('password')" class="mt-1.5" />
            </div>
            <div>
                <label for="password_confirmation" class="block text-sm font-semibold text-slate-700 mb-1.5">Konfirmasi Password</label>
                <input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" class="{{ $inputClass }}">
            </div>
        </div>
    </div>

    <div class="sticky bottom-0 z-10 -mx-6 -mb-6 flex flex-wrap items-center gap-3 rounded-b-2xl border-t border-slate-200 bg-white/95 px-6 py-4 backdrop-blur lg:-mx-8 lg:-mb-8 lg:px-8">
        <button type="submit" class="inline-flex items-center gap-2 rounded-lg bg-[#1E3A8A] px-5 py-2.5 text-sm font-bold text-white transition hover:bg-navy-800">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" /></svg>
            Simpan
        </button>
        <a href="{{ $backRoute }}" class="rounded-lg px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-100">Batal</a>
    </div>
</div>
