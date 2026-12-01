<section>
    <header>
        <h2 class="text-lg font-extrabold text-slate-900 tracking-tight">Ubah Kata Sandi</h2>
        <p class="mt-1 text-sm text-slate-500">Gunakan kata sandi yang panjang dan acak agar akun tetap aman.</p>
        <p class="mt-1 text-xs text-slate-500">Kolom bertanda <span class="text-danger-600">*</span> wajib diisi.</p>
    </header>

    <form method="post" action="{{ route('password.update') }}" class="mt-6 space-y-5">
        @csrf
        @method('put')

        <div>
            <label for="update_password_current_password" class="block text-sm font-semibold text-slate-700 mb-1.5">Kata Sandi Saat Ini <span class="text-danger-600" aria-hidden="true">*</span></label>
            <input
                id="update_password_current_password"
                name="current_password"
                type="password"
                autocomplete="current-password"
                required
                class="block w-full rounded-lg border px-4 py-2.5 text-slate-900 focus:outline-none focus:ring-2 @error('current_password', 'updatePassword') border-danger-600 focus:ring-danger-600/30 @else border-slate-300 focus:border-navy-500 focus:ring-navy-500/20 @enderror"
            >
            <x-input-error :messages="$errors->updatePassword->get('current_password')" class="mt-1.5" />
        </div>

        <div>
            <label for="update_password_password" class="block text-sm font-semibold text-slate-700 mb-1.5">Kata Sandi Baru <span class="text-danger-600" aria-hidden="true">*</span></label>
            <input
                id="update_password_password"
                name="password"
                type="password"
                autocomplete="new-password"
                required
                class="block w-full rounded-lg border px-4 py-2.5 text-slate-900 focus:outline-none focus:ring-2 @error('password', 'updatePassword') border-danger-600 focus:ring-danger-600/30 @else border-slate-300 focus:border-navy-500 focus:ring-navy-500/20 @enderror"
            >
            <x-input-error :messages="$errors->updatePassword->get('password')" class="mt-1.5" />
        </div>

        <div>
            <label for="update_password_password_confirmation" class="block text-sm font-semibold text-slate-700 mb-1.5">Konfirmasi Kata Sandi Baru <span class="text-danger-600" aria-hidden="true">*</span></label>
            <input
                id="update_password_password_confirmation"
                name="password_confirmation"
                type="password"
                autocomplete="new-password"
                required
                class="block w-full rounded-lg border px-4 py-2.5 text-slate-900 focus:outline-none focus:ring-2 @error('password_confirmation', 'updatePassword') border-danger-600 focus:ring-danger-600/30 @else border-slate-300 focus:border-navy-500 focus:ring-navy-500/20 @enderror"
            >
            <x-input-error :messages="$errors->updatePassword->get('password_confirmation')" class="mt-1.5" />
        </div>

        <div class="flex items-center gap-4">
            <button type="submit" class="rounded-lg bg-[#1E3A8A] text-white hover:bg-navy-800 px-5 py-2.5 text-sm font-bold transition">
                Simpan
            </button>

            @if (session('status') === 'password-updated')
                <p
                    x-data="{ show: true }"
                    x-show="show"
                    x-transition
                    x-init="setTimeout(() => show = false, 2000)"
                    class="text-sm font-medium text-success-600"
                >Tersimpan.</p>
            @endif
        </div>
    </form>
</section>
