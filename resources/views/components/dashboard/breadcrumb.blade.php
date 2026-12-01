{{-- Breadcrumb: daftar [label => url]. Item terakhir (atau url null) tampil sebagai halaman aktif. --}}
@props(['items'])

<nav {{ $attributes->merge(['class' => 'mb-4 flex flex-wrap items-center gap-1.5 text-sm text-slate-500']) }} aria-label="Breadcrumb">
    @foreach ($items as $label => $url)
        @unless ($loop->first)
            <svg class="h-3.5 w-3.5 shrink-0 text-slate-300" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m9 5 7 7-7 7" /></svg>
        @endunless
        @if ($url && ! $loop->last)
            <a href="{{ $url }}" class="transition hover:text-navy-700">{{ $label }}</a>
        @else
            <span class="font-medium text-slate-700" aria-current="page">{{ $label }}</span>
        @endif
    @endforeach
</nav>
