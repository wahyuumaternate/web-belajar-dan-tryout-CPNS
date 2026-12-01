@props(['subtitle' => null])

@php
    // Sapaan mengikuti waktu WIT (Asia/Jayapura): pagi 04.00–10.59, siang 11.00–17.59, malam 18.00–03.59.
    $now = now('Asia/Jayapura');
    $hour = $now->hour;
    $salam = match (true) {
        $hour >= 4 && $hour < 11 => 'pagi',
        $hour >= 11 && $hour < 18 => 'siang',
        default => 'malam',
    };
    $firstName = \Illuminate\Support\Str::of(auth()->user()?->name ?? 'Pengguna')->before(' ')->toString();
@endphp

<div class="relative overflow-hidden rounded-2xl bg-[#0B1A4A] bg-[radial-gradient(ellipse_at_85%_20%,#2F63EA_0%,#1E44B8_30%,#132C7A_60%,#0B1A4A_100%)] px-6 py-6 sm:px-8 sm:py-7 text-white shadow-lg shadow-navy-900/20">
    <div class="pointer-events-none absolute right-6 top-4 h-24 w-48 bg-[radial-gradient(rgb(255_255_255/0.2)_1.5px,transparent_1.5px)] [background-size:20px_20px] [mask-image:linear-gradient(to_left,black,transparent)]" aria-hidden="true"></div>

    <div class="relative flex flex-col sm:flex-row sm:items-end sm:justify-between gap-5">
        <div>
            <p class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1 text-[11px] font-medium text-white/80 ring-1 ring-white/15">
                <span class="w-1.5 h-1.5 rounded-full bg-amber-400"></span>
                {{ $now->locale('id')->translatedFormat('l, j F Y') }}
            </p>
            <h2 class="mt-3 text-2xl lg:text-[28px] font-extrabold tracking-tight">Selamat {{ $salam }}, {{ $firstName }}!</h2>
            @if ($subtitle)
                <p class="mt-1.5 text-sm text-white/70">{{ $subtitle }}</p>
            @endif
        </div>
        @isset($actions)
            <div class="flex flex-wrap gap-2 shrink-0">{{ $actions }}</div>
        @endisset
    </div>
</div>
