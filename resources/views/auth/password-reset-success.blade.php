<x-guest-layout>
    <div class="text-center">
        <div class="mx-auto flex items-center justify-center w-14 h-14 rounded-full bg-success-50 text-success-600">
            <svg class="w-6 h-6 text-slate-900" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
            </svg>
        </div>

        <h1 class="mt-6 text-2xl font-extrabold text-slate-900 tracking-tight">Kata Sandi Berhasil Diubah</h1>
        <p class="mt-2 text-slate-500">Silakan masuk kembali menggunakan kata sandi baru Anda.</p>

        <a href="{{ route('login') }}" class="mt-8 block w-full rounded-lg bg-sky-500 px-4 py-3 text-sm font-semibold text-white shadow-lg shadow-sky-500/25 hover:bg-sky-600 transition">
            Masuk Sekarang
        </a>

        <p class="mt-4 text-xs text-slate-400">
            Demi keamanan, semua sesi di perangkat lain telah dikeluarkan.
        </p>
    </div>
</x-guest-layout>
