{{--
    Kartu form standar: isi form (slot) dan footer aksi yang menempel di bawah layar pada form panjang.
    Slot `footer` berisi tombol; `submitLabel` dan `cancelUrl` dipakai bila slot footer tidak diisi.
--}}
@props([
    'action',
    'method' => 'POST',
    'files' => false,
    'submitLabel' => 'Simpan',
    'cancelUrl' => null,
    'width' => 'max-w-3xl',
])

<form method="POST" action="{{ $action }}" @if ($files) enctype="multipart/form-data" @endif {{ $attributes->merge(['class' => $width]) }}>
    @csrf
    @unless (in_array(strtoupper($method), ['GET', 'POST'], true))
        @method($method)
    @endunless

    <div class="rounded-2xl border border-slate-200 bg-white shadow-sm shadow-slate-200/60">
        <div class="p-6 lg:p-8">
            {{ $slot }}
        </div>

        <div class="sticky bottom-0 z-10 flex flex-wrap items-center gap-3 rounded-b-2xl border-t border-slate-200 bg-white/95 px-6 py-4 backdrop-blur lg:px-8">
            @isset($footer)
                {{ $footer }}
            @else
                <button type="submit" class="inline-flex items-center gap-2 rounded-lg bg-[#1E3A8A] px-5 py-2.5 text-sm font-bold text-white transition hover:bg-navy-800">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" /></svg>
                    {{ $submitLabel }}
                </button>
                @if ($cancelUrl)
                    <a href="{{ $cancelUrl }}" class="rounded-lg px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-100">Batal</a>
                @endif
                @isset($extra)
                    <div class="ml-auto flex items-center gap-3">{{ $extra }}</div>
                @endisset
            @endisset
        </div>
    </div>
</form>
