@props(['step' => 1, 'total' => 3])

<a href="{{ route('login') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-navy-700 hover:underline">
    &larr; Kembali ke halaman Masuk
</a>

<div class="mt-6 flex items-center gap-2">
    @for ($i = 1; $i <= $total; $i++)
        <span class="h-2 flex-1 rounded-full {{ $i <= $step ? 'bg-sky-500' : 'bg-slate-200' }}"></span>
    @endfor
</div>

<p class="mt-3 text-xs font-bold text-slate-500">Langkah {{ $step }} dari {{ $total }}</p>
