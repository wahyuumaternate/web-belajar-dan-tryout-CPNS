<x-guest-layout>
    <h1 class="text-3xl font-extrabold text-slate-900 tracking-tight">Daftar Peserta</h1>
    <p class="mt-2 text-slate-500">Khusus lingkaran Tongkrongan IT. Akunmu aktif setelah disetujui admin. Gratis selamanya.</p>

    <form method="POST" action="{{ route('register') }}" class="mt-8 space-y-5">
        @csrf

        {{-- Nama Lengkap --}}
        <div>
            <label for="name" class="block text-sm font-bold text-slate-700 mb-1.5">Nama Lengkap</label>
            <input
                id="name"
                type="text"
                name="name"
                value="{{ old('name') }}"
                required
                autofocus
                autocomplete="name"
                placeholder="Nama lengkap"
                class="block w-full rounded-lg border transition px-4 py-2.5 text-slate-900 placeholder:text-slate-400 focus:outline-none focus:ring-2 @error('name') border-danger-600 focus:border-danger-600 focus:ring-danger-600/20 @else border-slate-300 focus:border-sky-500 focus:ring-sky-500/20 @enderror"
            >
            <x-input-error :messages="$errors->get('name')" class="mt-1.5" />
        </div>

        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <label for="education" class="block text-sm font-bold text-slate-700 mb-1.5">Pendidikan Terakhir</label>
                <select id="education" name="education" required class="block w-full rounded-lg border transition px-4 py-2.5 text-slate-900 focus:outline-none focus:ring-2 border-slate-300 focus:border-sky-500 focus:ring-sky-500/20">
                    <option value="">Pilih</option>
                    @foreach (\App\Models\User::EDUCATIONS as $value => $label)
                        <option value="{{ $value }}" @selected(old('education') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <x-input-error :messages="$errors->get('education')" class="mt-1.5" />
            </div>
            <div>
                <label for="province" class="block text-sm font-bold text-slate-700 mb-1.5">Provinsi Domisili</label>
                <select id="province" name="province" required class="block w-full rounded-lg border transition px-4 py-2.5 text-slate-900 focus:outline-none focus:ring-2 border-slate-300 focus:border-sky-500 focus:ring-sky-500/20">
                    <option value="">Pilih</option>
                    @foreach (config('provinces') as $province)
                        <option value="{{ $province }}" @selected(old('province') === $province)>{{ $province }}</option>
                    @endforeach
                </select>
                <x-input-error :messages="$errors->get('province')" class="mt-1.5" />
            </div>
        </div>

        {{-- Email --}}
        <div>
            <label for="email" class="block text-sm font-bold text-slate-700 mb-1.5">Email</label>
            <input
                id="email"
                type="email"
                name="email"
                value="{{ old('email') }}"
                required
                autocomplete="username"
                placeholder="nama@email.com"
                class="block w-full rounded-lg border transition px-4 py-2.5 text-slate-900 placeholder:text-slate-400 focus:outline-none focus:ring-2 @error('email') border-danger-600 focus:border-danger-600 focus:ring-danger-600/20 @else border-slate-300 focus:border-sky-500 focus:ring-sky-500/20 @enderror"
            >
            <x-input-error :messages="$errors->get('email')" class="mt-1.5" />
        </div>

        {{-- Password --}}
        <div>
            <label for="password" class="block text-sm font-bold text-slate-700 mb-1.5">Kata Sandi</label>
            <input
                id="password"
                type="password"
                name="password"
                required
                autocomplete="new-password"
                placeholder="Minimal 8 karakter"
                class="block w-full rounded-lg border transition px-4 py-2.5 text-slate-900 placeholder:text-slate-400 focus:outline-none focus:ring-2 @error('password') border-danger-600 focus:border-danger-600 focus:ring-danger-600/20 @else border-slate-300 focus:border-sky-500 focus:ring-sky-500/20 @enderror"
            >
            <x-input-error :messages="$errors->get('password')" class="mt-1.5" />
        </div>

        {{-- Confirm Password (hidden visually to match single "Kata Sandi" field, required by backend) --}}
        <div>
            <label for="password_confirmation" class="block text-sm font-bold text-slate-700 mb-1.5">Konfirmasi Kata Sandi</label>
            <input
                id="password_confirmation"
                type="password"
                name="password_confirmation"
                required
                autocomplete="new-password"
                placeholder="Ulangi kata sandi"
                class="block w-full rounded-lg border transition border-slate-300 px-4 py-2.5 text-slate-900 placeholder:text-slate-400 focus:outline-none focus:border-sky-500 focus:ring-2 focus:ring-sky-500/20"
            >
            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-1.5" />
        </div>

        <label class="flex items-start gap-2.5">
            <input type="checkbox" required class="mt-0.5 rounded border-slate-300 text-sky-600 focus:ring-sky-500/30">
            <span class="text-sm text-slate-600">
                Saya menyetujui syarat &amp; ketentuan serta kebijakan privasi.
            </span>
        </label>

        <button type="submit" class="w-full rounded-lg bg-sky-500 px-4 py-3 text-sm font-semibold text-white shadow-lg shadow-sky-500/25 hover:bg-sky-600 transition">
            Daftar
        </button>

        <a href="{{ route('auth.google.redirect') }}" class="w-full flex items-center justify-center gap-2 rounded-lg bg-white px-4 py-3 text-sm font-semibold text-slate-700 ring-1 ring-inset ring-slate-300 hover:bg-slate-50 transition">
            <svg class="w-4 h-4" viewBox="0 0 48 48">
                <path fill="#FFC107" d="M43.611 20.083H42V20H24v8h11.303c-1.649 4.657-6.08 8-11.303 8-6.627 0-12-5.373-12-12s5.373-12 12-12c3.059 0 5.842 1.154 7.961 3.039l5.657-5.657C34.046 6.053 29.268 4 24 4 12.955 4 4 12.955 4 24s8.955 20 20 20 20-8.955 20-20c0-1.341-.138-2.65-.389-3.917z"/>
                <path fill="#FF3D00" d="m6.306 14.691 6.571 4.819C14.655 15.108 18.961 12 24 12c3.059 0 5.842 1.154 7.961 3.039l5.657-5.657C34.046 6.053 29.268 4 24 4 16.318 4 9.656 8.337 6.306 14.691z"/>
                <path fill="#4CAF50" d="M24 44c5.166 0 9.86-1.977 13.409-5.192l-6.19-5.238A11.91 11.91 0 0 1 24 36c-5.202 0-9.619-3.317-11.283-7.946l-6.522 5.025C9.505 39.556 16.227 44 24 44z"/>
                <path fill="#1976D2" d="M43.611 20.083H42V20H24v8h11.303a12.04 12.04 0 0 1-4.087 5.571l.003-.002 6.19 5.238C36.971 39.205 44 34 44 24c0-1.341-.138-2.65-.389-3.917z"/>
            </svg>
            Sign Up with Google
        </a>

        <p class="text-center text-sm text-slate-500">
            Sudah punya akun?
            <a href="{{ route('login') }}" class="font-semibold text-navy-700 hover:underline">Masuk</a>
        </p>
    </form>
</x-guest-layout>
