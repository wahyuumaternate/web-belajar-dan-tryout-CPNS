<x-guest-layout>
    @include('auth.partials.progress-steps', ['step' => 3])

    <h1 class="mt-6 text-3xl font-extrabold text-slate-900 tracking-tight">Buat Kata Sandi Baru</h1>
    <p class="mt-2 text-slate-500">Gunakan kata sandi yang kuat dan berbeda dari sebelumnya.</p>

    <form
        method="POST"
        action="{{ route('password.store') }}"
        class="mt-8 space-y-5"
        x-data="{
            password: '',
            confirmation: '',
            get hasLength() { return this.password.length >= 8 },
            get hasMixedCase() { return /[a-z]/.test(this.password) && /[A-Z]/.test(this.password) },
            get hasNumber() { return /[0-9]/.test(this.password) },
            get hasSymbol() { return /[^a-zA-Z0-9]/.test(this.password) },
            get score() { return [this.hasLength, this.hasMixedCase, this.hasNumber, this.hasSymbol].filter(Boolean).length },
            get strengthLabel() {
                if (this.score <= 1) return 'Lemah';
                if (this.score <= 3) return 'Sedang';
                return 'Kuat';
            },
            get mismatch() { return this.confirmation.length > 0 && this.password !== this.confirmation },
        }"
    >
        @csrf

        <input type="hidden" name="token" value="{{ $request->route('token') }}">
        <input type="hidden" name="email" value="{{ old('email', $request->email) }}">

        <div>
            <label for="password" class="block text-sm font-bold text-slate-700 mb-1.5">Kata Sandi Baru</label>
            <input
                id="password"
                type="password"
                name="password"
                x-model="password"
                required
                autofocus
                autocomplete="new-password"
                placeholder="••••••••••"
                class="block w-full rounded-lg border px-4 py-2.5 transition text-slate-900 placeholder:text-slate-400 focus:outline-none focus:ring-2 @error('password') border-danger-600 focus:border-danger-600 focus:ring-danger-600/20 @else border-slate-300 focus:border-sky-500 focus:ring-sky-500/20 @enderror"
            >
            <x-input-error :messages="$errors->get('password')" class="mt-1.5" />

            <div class="mt-3 flex items-center gap-2">
                <template x-for="i in 3" :key="i">
                    <span
                        class="h-1.5 flex-1 rounded-full"
                        :class="score >= i ? 'bg-sky-500' : 'bg-slate-200'"
                    ></span>
                </template>
            </div>
            <p class="mt-2 text-xs text-slate-500">
                Kekuatan: <span class="font-semibold text-slate-700" x-text="strengthLabel"></span>
            </p>

            <ul class="mt-3 space-y-1.5 text-sm">
                <li class="flex items-center gap-2" :class="hasLength ? 'text-slate-700' : 'text-slate-400'">
                    <span x-text="hasLength ? '✓' : '○'" :class="hasLength ? 'text-success-600' : 'text-slate-300'"></span>
                    Minimal 8 karakter
                </li>
                <li class="flex items-center gap-2" :class="hasMixedCase ? 'text-slate-700' : 'text-slate-400'">
                    <span x-text="hasMixedCase ? '✓' : '○'" :class="hasMixedCase ? 'text-success-600' : 'text-slate-300'"></span>
                    Mengandung huruf besar dan kecil
                </li>
                <li class="flex items-center gap-2" :class="hasNumber ? 'text-slate-700' : 'text-slate-400'">
                    <span x-text="hasNumber ? '✓' : '○'" :class="hasNumber ? 'text-success-600' : 'text-slate-300'"></span>
                    Mengandung angka
                </li>
                <li class="flex items-center gap-2" :class="hasSymbol ? 'text-slate-700' : 'text-slate-400'">
                    <span x-text="hasSymbol ? '✓' : '○'" :class="hasSymbol ? 'text-success-600' : 'text-slate-300'"></span>
                    Mengandung simbol (!@#$)
                </li>
            </ul>
        </div>

        <div>
            <label for="password_confirmation" class="block text-sm font-bold text-slate-700 mb-1.5">Konfirmasi Kata Sandi</label>
            <input
                id="password_confirmation"
                type="password"
                name="password_confirmation"
                x-model="confirmation"
                required
                autocomplete="new-password"
                placeholder="••••••••"
                class="block w-full rounded-lg border px-4 py-2.5 transition text-slate-900 placeholder:text-slate-400 focus:outline-none focus:ring-2"
                :class="mismatch ? 'border-danger-600 focus:border-danger-600 focus:ring-danger-600/20' : 'border-slate-300 focus:border-sky-500 focus:ring-sky-500/20'"
            >
            <p class="mt-1.5 text-sm text-danger-600" x-show="mismatch" x-cloak>Kata sandi tidak sama</p>
            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-1.5" />
        </div>

        <button type="submit" class="w-full rounded-lg bg-sky-500 px-4 py-3 text-sm font-semibold text-white shadow-lg shadow-sky-500/25 hover:bg-sky-600 transition">
            Simpan Kata Sandi
        </button>
    </form>
</x-guest-layout>
