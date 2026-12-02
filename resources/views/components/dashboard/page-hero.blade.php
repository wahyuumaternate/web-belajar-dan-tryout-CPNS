{{-- Header halaman bergradasi navy: badge, judul, deskripsi, aksi (slot actions) dan kartu angka (slot default). --}}
@props(['title', 'subtitle' => null, 'badge' => null])

<section class="relative overflow-hidden rounded-2xl bg-[#0B1A4A] bg-[radial-gradient(ellipse_at_85%_15%,#2F63EA_0%,#1E44B8_30%,#132C7A_60%,#0B1A4A_100%)] px-6 py-7 text-white shadow-lg shadow-navy-900/20 sm:px-8">
    <div class="pointer-events-none absolute right-6 top-5 h-24 w-48 bg-[radial-gradient(rgb(255_255_255/0.2)_1.5px,transparent_1.5px)] [background-size:20px_20px] [mask-image:linear-gradient(to_left,black,transparent)]" aria-hidden="true"></div>
    <div class="relative">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div class="min-w-0">
                @if ($badge)
                    <p class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1 text-[11px] font-semibold ring-1 ring-white/15"><span class="h-1.5 w-1.5 rounded-full bg-amber-400"></span> {{ $badge }}</p>
                @endif
                <h1 class="mt-3 text-2xl font-extrabold tracking-tight lg:text-3xl">{{ $title }}</h1>
                @if ($subtitle)
                    <p class="mt-1 max-w-2xl text-sm text-white/70">{{ $subtitle }}</p>
                @endif
            </div>
            @isset($actions)
                <div class="flex flex-wrap gap-2">{{ $actions }}</div>
            @endisset
        </div>
        @if ($slot->isNotEmpty())
            <dl class="mt-6 grid grid-cols-2 gap-3 lg:grid-cols-4">{{ $slot }}</dl>
        @endif
    </div>
</section>
