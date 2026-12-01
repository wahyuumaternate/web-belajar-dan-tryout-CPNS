<x-guest-layout>
    @include('auth.partials.progress-steps', ['step' => 2])

    <div class="mt-6 flex items-center justify-center w-14 h-14 rounded-full bg-sky-50 text-sky-600">
        <svg class="w-6 h-6 text-slate-900" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
        </svg>
    </div>

    <h1 class="mt-6 text-3xl font-extrabold text-slate-900 tracking-tight">Cek Email Anda</h1>
    <p class="mt-2 text-slate-500">
        Tautan atur ulang telah dikirim ke {{ $maskedEmail ?? '-' }}. Tautan berlaku 30 menit.
    </p>

    <form method="POST" action="{{ route('password.email') }}" class="mt-8">
        @csrf
        <input type="hidden" name="email" value="{{ $email ?? old('email') }}">

        <a href="mailto:" class="block w-full text-center rounded-lg bg-sky-500 px-4 py-3 text-sm font-semibold text-white shadow-lg shadow-sky-500/25 hover:bg-sky-600 transition">
            Buka Aplikasi Email
        </a>

        <p
            x-data="{ seconds: 59 }"
            x-init="const timer = setInterval(() => { if (seconds > 0) { seconds--; } else { clearInterval(timer); } }, 1000)"
            class="mt-6 text-center text-sm text-slate-500"
        >
            Belum menerima email?
            <template x-if="seconds > 0">
                <span class="text-slate-400">
                    Kirim ulang dalam 00:<span x-text="seconds.toString().padStart(2, '0')"></span>
                </span>
            </template>
            <template x-if="seconds === 0">
                <button type="submit" class="font-semibold text-navy-700 hover:underline">Kirim ulang</button>
            </template>
        </p>

        <div class="mt-6 rounded-lg bg-amber-50 ring-1 ring-amber-200/70 px-4 py-3 text-sm text-amber-700">
            Periksa folder Spam atau Promosi jika email tidak ada di Kotak Masuk.
        </div>
    </form>
</x-guest-layout>
