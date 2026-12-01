{{--
    Kepala halaman bergaya kartu: lencana (slot `badges`), judul, deskripsi, aksi (slot `actions`), ikon/nomor
    (slot `mark`), dan baris ringkasan (slot `stats`, isi dengan <x-dashboard.hero-stat>).
--}}
@props(['title', 'subtitle' => null])

<section {{ $attributes->merge(['class' => 'mb-6 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm shadow-slate-200/60']) }}>
    <div class="flex flex-col gap-5 p-6 lg:flex-row lg:items-start lg:justify-between lg:p-8">
        <div class="flex min-w-0 gap-4">
            @isset($mark)
                <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-[#1E3A8A] text-xl font-extrabold text-white shadow-md shadow-navy-800/20">{{ $mark }}</span>
            @endisset
            <div class="min-w-0">
                @isset($badges)
                    <div class="mb-2 flex flex-wrap items-center gap-2">{{ $badges }}</div>
                @endisset
                <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 lg:text-3xl">{{ $title }}</h1>
                @if ($subtitle)
                    <p class="mt-1.5 max-w-2xl text-sm leading-relaxed text-slate-500">{{ $subtitle }}</p>
                @endif
            </div>
        </div>

        @isset($actions)
            <div class="flex shrink-0 flex-wrap items-center gap-2">{{ $actions }}</div>
        @endisset
    </div>

    @isset($stats)
        <dl class="grid grid-cols-2 border-t border-slate-100 bg-slate-50/60 lg:auto-cols-fr lg:grid-flow-col lg:divide-x lg:divide-slate-100">{{ $stats }}</dl>
    @endisset
</section>
