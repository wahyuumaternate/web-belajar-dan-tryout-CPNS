<x-layouts.dashboard active="berita" :title="$announcement->title">

    @php
        $articleClass = implode(' ', [
            'text-[15px] leading-7 text-slate-700',
            '[&>*+*]:mt-4 [&_h2]:mt-8 [&_h2]:text-lg [&_h2]:font-extrabold [&_h2]:text-slate-900 [&_h3]:mt-6 [&_h3]:font-bold [&_h3]:text-slate-900',
            '[&_p>strong:only-child]:mt-2 [&_p>strong:only-child]:block [&_p>strong:only-child]:text-base [&_p>strong:only-child]:font-extrabold [&_p>strong:only-child]:text-slate-900',
            '[&_strong]:font-semibold [&_strong]:text-slate-900',
            '[&_ul]:space-y-2 [&_ul]:pl-1 [&_li]:relative [&_li]:pl-6 [&_ul>li]:before:absolute [&_ul>li]:before:left-0 [&_ul>li]:before:top-[0.7em] [&_ul>li]:before:h-2 [&_ul>li]:before:w-2 [&_ul>li]:before:rounded-full [&_ul>li]:before:bg-sky-500',
            '[&_ol]:list-decimal [&_ol]:pl-6',
            '[&_a]:font-semibold [&_a]:text-navy-700 [&_a]:underline [&_a]:decoration-sky-300 [&_a]:underline-offset-2 hover:[&_a]:decoration-navy-700',
            '[&_em]:text-slate-500 [&_blockquote]:border-l-4 [&_blockquote]:border-sky-400 [&_blockquote]:bg-sky-50 [&_blockquote]:px-4 [&_blockquote]:py-3',
        ]);
    @endphp

    <x-dashboard.breadcrumb :items="['Berita CPNS' => route('berita.index'), $announcement->title => null]" />

    <div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_20rem]">
        <article class="min-w-0 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm shadow-slate-200/60">
            {{-- Kepala berita --}}
            <header class="relative overflow-hidden bg-[#0B1A4A] bg-[radial-gradient(ellipse_at_85%_15%,#2F63EA_0%,#1E44B8_30%,#132C7A_60%,#0B1A4A_100%)] px-6 py-8 text-white sm:px-10 sm:py-10">
                <div class="pointer-events-none absolute right-8 top-6 h-24 w-48 bg-[radial-gradient(rgb(255_255_255/0.2)_1.5px,transparent_1.5px)] [background-size:20px_20px] [mask-image:linear-gradient(to_left,black,transparent)]" aria-hidden="true"></div>
                <div class="relative">
                    <div class="flex flex-wrap items-center gap-2 text-xs font-semibold">
                        <span class="rounded-full bg-amber-400 px-3 py-1 text-[#0B1A4A]">Berita CPNS</span>
                        @if ($announcement->is_banner)
                            <span class="rounded-full bg-white/15 px-3 py-1 ring-1 ring-white/20">Sorotan</span>
                        @endif
                    </div>
                    <h1 class="mt-4 max-w-3xl text-2xl font-extrabold leading-tight tracking-tight sm:text-3xl lg:text-[2rem]">{{ $announcement->title }}</h1>
                    @if ($announcement->summary)
                        <p class="mt-3 max-w-2xl text-sm leading-relaxed text-white/75 sm:text-base">{{ $announcement->summary }}</p>
                    @endif
                    <div class="mt-6 flex flex-wrap items-center gap-x-5 gap-y-2 text-xs text-white/70">
                        <span class="inline-flex items-center gap-1.5">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5" /></svg>
                            {{ $announcement->published_at?->locale('id')->translatedFormat('l, j F Y') }}
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" /></svg>
                            {{ $readingMinutes }} menit baca
                        </span>
                    </div>
                </div>
            </header>

            {{-- Isi --}}
            <div class="px-6 py-8 sm:px-10">
                <div class="{{ $articleClass }}">{!! $announcement->bodyHtml() !!}</div>

                <div class="mt-10 flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-6">
                    <a href="{{ route('berita.index') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-slate-600 hover:text-navy-700">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" /></svg>
                        Semua berita
                    </a>
                    <x-copy-button :value="route('berita.show', $announcement)" label="Salin tautan" />
                </div>
            </div>

            @if ($previous || $next)
                <nav class="grid border-t border-slate-100 sm:grid-cols-2" aria-label="Berita sebelumnya dan berikutnya">
                    @if ($previous)
                        <a href="{{ route('berita.show', $previous) }}" class="group px-6 py-5 transition hover:bg-slate-50 sm:px-10">
                            <span class="text-xs font-semibold uppercase tracking-wide text-slate-400">← Sebelumnya</span>
                            <span class="mt-1 line-clamp-2 block font-semibold text-slate-800 group-hover:text-navy-700">{{ $previous->title }}</span>
                        </a>
                    @else
                        <span class="hidden sm:block"></span>
                    @endif
                    @if ($next)
                        <a href="{{ route('berita.show', $next) }}" class="group border-t border-slate-100 px-6 py-5 text-right transition hover:bg-slate-50 sm:border-l sm:border-t-0 sm:px-10">
                            <span class="text-xs font-semibold uppercase tracking-wide text-slate-400">Berikutnya →</span>
                            <span class="mt-1 line-clamp-2 block font-semibold text-slate-800 group-hover:text-navy-700">{{ $next->title }}</span>
                        </a>
                    @endif
                </nav>
            @endif
        </article>

        <aside class="space-y-6">
            <div class="rounded-2xl border border-sky-200 bg-sky-50 p-5">
                <p class="text-sm font-bold text-sky-900">Daftar hanya di portal resmi</p>
                <p class="mt-1 text-sm text-sky-800">Seleksi CASN tidak dipungut biaya. Pastikan pendaftaran dan informasi resmi hanya dari SSCASN BKN.</p>
                <a href="https://sscasn.bkn.go.id" target="_blank" rel="noopener" class="mt-4 inline-flex items-center gap-1.5 rounded-lg bg-[#1E3A8A] px-4 py-2 text-sm font-bold text-white hover:bg-navy-800">
                    Buka SSCASN
                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M7 17 17 7M8 7h9v9" /></svg>
                </a>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5">
                <h2 class="text-sm font-extrabold text-slate-900">Berita lainnya</h2>
                <ul class="mt-3 divide-y divide-slate-100">
                    @forelse ($related as $item)
                        <li>
                            <a href="{{ route('berita.show', $item) }}" class="group block py-3">
                                <span class="line-clamp-2 text-sm font-semibold text-slate-800 group-hover:text-navy-700">{{ $item->title }}</span>
                                <span class="mt-1 block text-xs text-slate-500">{{ $item->published_at?->locale('id')->translatedFormat('j M Y') }}</span>
                            </a>
                        </li>
                    @empty
                        <li class="py-3 text-sm text-slate-500">Belum ada berita lain.</li>
                    @endforelse
                </ul>
            </div>

            <a href="{{ route('tryout.index') }}" class="block rounded-2xl bg-gradient-to-br from-amber-400 to-amber-500 p-5 text-[#0B1A4A] shadow-sm transition hover:shadow-md">
                <p class="text-sm font-extrabold">Siapkan diri untuk SKD</p>
                <p class="mt-1 text-sm">Latihan tryout CAT dengan pembahasan lengkap →</p>
            </a>
        </aside>
    </div>

</x-layouts.dashboard>
