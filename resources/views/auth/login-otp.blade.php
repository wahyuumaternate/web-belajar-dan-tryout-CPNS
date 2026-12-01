<x-guest-layout>
    <h1 class="text-3xl font-extrabold text-slate-900 tracking-tight">Verifikasi Login</h1>
    <p class="mt-2 text-slate-500">
        Kami telah mengirim kode OTP 6 digit ke email
        <span class="font-semibold text-slate-700">{{ $email }}</span>. Masukkan kode tersebut untuk melanjutkan.
    </p>

    @if (session('status'))
        <div class="mt-4 rounded-lg bg-success-50 ring-1 ring-emerald-200/70 px-4 py-3 text-sm text-success-600">{{ session('status') }}</div>
    @endif

    <form method="POST" action="{{ route('login.otp.verify') }}" class="mt-8 space-y-5">
        @csrf

        <div>
            <label for="code" class="block text-sm font-bold text-slate-700 mb-1.5">Kode OTP</label>
            <input
                id="code"
                type="text"
                name="code"
                inputmode="numeric"
                maxlength="6"
                autofocus
                autocomplete="one-time-code"
                placeholder="123456"
                class="block w-full rounded-lg border px-4 py-2.5 transition text-center text-2xl font-bold tracking-[0.5em] text-slate-900 placeholder:text-slate-300 focus:outline-none focus:ring-2 @error('code') border-danger-600 focus:border-danger-600 focus:ring-danger-600/20 @else border-slate-300 focus:border-sky-500 focus:ring-sky-500/20 @enderror"
            >
            <x-input-error :messages="$errors->get('code')" class="mt-1.5" />
        </div>

        <button type="submit" class="w-full rounded-lg bg-sky-500 px-4 py-3 text-sm font-semibold text-white shadow-lg shadow-sky-500/25 hover:bg-sky-600 transition">
            Verifikasi &amp; Masuk
        </button>
    </form>

    <form method="POST" action="{{ route('login.otp.resend') }}" class="mt-4">
        @csrf
        <button type="submit" class="w-full text-center text-sm font-semibold text-navy-700 hover:underline">
            Kirim ulang kode OTP
        </button>
    </form>

    <p class="mt-6 text-center text-sm text-slate-500">
        Bukan Anda?
        <a href="{{ route('login') }}" class="font-semibold text-navy-700 hover:underline">Kembali ke halaman login</a>
    </p>
</x-guest-layout>
