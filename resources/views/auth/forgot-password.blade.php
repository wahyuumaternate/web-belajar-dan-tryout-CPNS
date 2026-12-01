<x-guest-layout>
    @include('auth.partials.progress-steps', ['step' => 1])

    <h1 class="mt-6 text-3xl font-extrabold text-slate-900 tracking-tight">Lupa Kata Sandi?</h1>
    <p class="mt-2 text-slate-500">
        Masukkan email terdaftar. Kami kirim tautan atur ulang ke email Anda.
    </p>

    <x-auth-session-status class="mt-4" :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}" class="mt-8 space-y-2">
        @csrf

        <label for="email" class="block text-sm font-bold text-slate-700 mb-1.5">Email</label>
        <input
            id="email"
            type="text"
            name="email"
            value="{{ old('email') }}"
            required
            autofocus
            placeholder="nama@email.com"
            class="block w-full rounded-lg border px-4 py-2.5 transition text-slate-900 placeholder:text-slate-400 focus:outline-none focus:ring-2 @error('email') border-danger-600 focus:border-danger-600 focus:ring-danger-600/20 @else border-slate-300 focus:border-sky-500 focus:ring-sky-500/20 @enderror"
        >
        <p class="text-xs text-slate-500">Pastikan email masih aktif</p>
        <x-input-error :messages="$errors->get('email')" class="mt-1.5" />

        <button type="submit" class="!mt-6 w-full rounded-lg bg-sky-500 px-4 py-3 text-sm font-semibold text-white shadow-lg shadow-sky-500/25 hover:bg-sky-600 transition">
            Kirim Tautan Atur Ulang
        </button>

        <div class="!mt-6 rounded-lg bg-navy-50 px-4 py-3 text-sm text-navy-700">
            Tidak punya akses ke email? Hubungi admin prodi dengan melampirkan foto KTP.
        </div>
    </form>
</x-guest-layout>
