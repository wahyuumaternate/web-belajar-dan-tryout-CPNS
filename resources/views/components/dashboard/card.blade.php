@props(['title', 'link' => null, 'linkLabel' => 'Semua'])

<section {{ $attributes->merge(['class' => 'rounded-2xl bg-white border border-slate-200 p-6 shadow-sm shadow-slate-200/60']) }}>
    <div class="flex items-center justify-between gap-4">
        <h3 class="text-base font-extrabold tracking-tight text-slate-900">{{ $title }}</h3>
        @if ($link)
            <a href="{{ $link }}" class="group inline-flex items-center gap-1.5 shrink-0 rounded-full bg-navy-50 px-3 py-1 text-xs font-semibold text-navy-700 transition hover:bg-[#1E3A8A] hover:text-white">
                {{ $linkLabel }}
                <svg class="w-4 h-4 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14m-6-6 6 6-6 6" /></svg>
            </a>
        @endif
    </div>
    <div class="mt-5">
        {{ $slot }}
    </div>
</section>
