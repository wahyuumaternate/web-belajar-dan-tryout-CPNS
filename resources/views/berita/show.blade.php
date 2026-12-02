<x-layouts.dashboard active="berita" :title="$announcement->title">

    <x-dashboard.breadcrumb :items="[
        'Berita CPNS' => route('berita.index'),
        \Illuminate\Support\Str::limit($announcement->title, 50) => null,
    ]" />

    @php
        $bodyHtml = $announcement->bodyHtml();
        $readingMin = max(1, (int) ceil(str_word_count(strip_tags($bodyHtml)) / 200));
        $published = $announcement->published_at?->copy()->locale('id');
        $isNew = $announcement->published_at?->gt(now()->subDays(3));
        $isUpdated =
            $announcement->updated_at &&
            $announcement->published_at &&
            $announcement->updated_at->gt($announcement->published_at->copy()->addHour());
    @endphp

    <div class="grid max-w-6xl gap-8 lg:grid-cols-[minmax(0,1fr)_300px]" x-data="{
        copied: false,
        toc: [],
        url: @js(url()->current()),
        copy() {
            navigator.clipboard.writeText(this.url);
            this.copied = true;
            setTimeout(() => this.copied = false, 2000);
        }
    }" x-init="$refs.body.querySelectorAll('h2, h3').forEach((el, i) => {
        el.id = el.id || 'bagian-' + (i + 1);
        toc.push({ id: el.id, text: el.textContent.trim(), sub: el.tagName === 'H3' });
    });">

        {{-- ARTIKEL --}}
        <article class="min-w-0 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

            <header class="border-b border-slate-100 px-6 pb-8 pt-8 lg:px-12 lg:pb-10 lg:pt-12">
                <div class="flex flex-wrap items-center gap-2 text-xs font-semibold uppercase tracking-wider">
                    <span class="text-indigo-600">Berita CPNS</span>
                    @if ($isNew)
                        <span
                            class="rounded-full bg-emerald-50 px-2.5 py-0.5 normal-case tracking-normal text-emerald-700 ring-1 ring-inset ring-emerald-200">
                            Terbaru
                        </span>
                    @endif
                </div>

                <h1
                    class="mt-4 text-balance text-3xl font-extrabold leading-tight tracking-tight text-slate-900 lg:text-[2.5rem]">
                    {{ $announcement->title }}
                </h1>

                @if ($announcement->summary)
                    <p class="mt-5 text-lg leading-relaxed text-slate-600">
                        {{ $announcement->summary }}
                    </p>
                @endif

                <div
                    class="mt-7 flex flex-wrap items-center gap-x-4 gap-y-2 border-t border-slate-100 pt-5 text-sm text-slate-500">
                    <time datetime="{{ $announcement->published_at?->toIso8601String() }}"
                        class="font-medium text-slate-700">
                        {{ $published?->translatedFormat('l, j F Y') }}
                    </time>
                    <span aria-hidden="true" class="text-slate-300">•</span>
                    <span>{{ $published?->format('H:i') }} {{ $published?->format('T') }}</span>
                    <span aria-hidden="true" class="text-slate-300">•</span>
                    <span>{{ $readingMin }} menit baca</span>
                    @if ($isUpdated)
                        <span aria-hidden="true" class="text-slate-300">•</span>
                        <span>Diperbarui {{ $announcement->updated_at->locale('id')->diffForHumans() }}</span>
                    @endif
                </div>
            </header>

            {{-- Isi --}}
            <div class="px-6 py-8 lg:px-12 lg:py-10">
                <div x-ref="body"
                    class="prose prose-slate max-w-none
                            prose-headings:scroll-mt-24 prose-headings:font-bold prose-headings:tracking-tight prose-headings:text-slate-900
                            prose-h2:mt-10 prose-h2:border-b prose-h2:border-slate-100 prose-h2:pb-2
                            prose-p:leading-8 prose-p:text-slate-700
                            prose-a:font-medium prose-a:text-indigo-600 prose-a:underline-offset-2 hover:prose-a:text-indigo-700
                            prose-strong:text-slate-900
                            prose-img:rounded-xl prose-img:border prose-img:border-slate-200
                            prose-blockquote:rounded-r-lg prose-blockquote:border-l-4 prose-blockquote:border-indigo-500 prose-blockquote:bg-indigo-50/60 prose-blockquote:px-5 prose-blockquote:py-1 prose-blockquote:not-italic prose-blockquote:text-slate-700
                            prose-li:marker:text-indigo-500
                            prose-table:text-sm prose-th:bg-slate-50 prose-th:text-slate-700 prose-th:font-semibold
                            prose-hr:border-slate-200">
                    {!! $bodyHtml !!}
                </div>
            </div>

            {{-- Footer --}}
            <footer
                class="flex flex-col gap-4 border-t border-slate-100 bg-slate-50/70 px-6 py-5 sm:flex-row sm:items-center sm:justify-between lg:px-12">
                <a href="{{ route('berita.index') }}"
                    class="inline-flex items-center gap-2 text-sm font-semibold text-slate-600 transition hover:text-indigo-600">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"
                        aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                    </svg>
                    Semua berita
                </a>

                <div class="flex flex-wrap items-center gap-2 print:hidden">
                    <a target="_blank" rel="noopener"
                        href="https://wa.me/?text={{ urlencode($announcement->title . ' ' . url()->current()) }}"
                        class="inline-flex h-9 items-center rounded-lg bg-emerald-600 px-3.5 text-xs font-semibold text-white transition hover:bg-emerald-700">
                        WhatsApp
                    </a>
                    <button type="button" @click="copy()"
                        class="inline-flex h-9 items-center rounded-lg border border-slate-200 bg-white px-3.5 text-xs font-semibold text-slate-700 transition hover:border-indigo-300 hover:text-indigo-600">
                        <span x-show="!copied">Salin tautan</span>
                        <span x-show="copied" x-cloak class="text-emerald-600">Tersalin</span>
                    </button>
                    <button type="button" onclick="window.print()"
                        class="inline-flex h-9 items-center rounded-lg border border-slate-200 bg-white px-3.5 text-xs font-semibold text-slate-700 transition hover:border-indigo-300 hover:text-indigo-600">
                        Cetak
                    </button>
                </div>
            </footer>
        </article>

        {{-- SIDEBAR --}}
        <aside class="space-y-5 print:hidden lg:sticky lg:top-6 lg:self-start">

            {{-- Daftar isi (otomatis, hanya muncul jika ada heading) --}}
            <nav x-show="toc.length > 0" x-cloak aria-label="Daftar isi"
                class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500">Daftar Isi</h2>
                <ul class="mt-3 space-y-1.5 text-sm">
                    <template x-for="item in toc" :key="item.id">
                        <li :class="item.sub ? 'pl-4' : ''">
                            <a :href="'#' + item.id" x-text="item.text"
                                class="block rounded-md px-2 py-1 text-slate-600 transition hover:bg-indigo-50 hover:text-indigo-700"></a>
                        </li>
                    </template>
                </ul>
            </nav>

            {{-- Info --}}
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500">Info Berita</h2>
                <dl class="mt-3 divide-y divide-slate-100 text-sm">
                    <div class="flex justify-between gap-3 py-2.5">
                        <dt class="text-slate-500">Terbit</dt>
                        <dd class="text-right font-medium text-slate-800">{{ $published?->translatedFormat('j M Y') }}
                        </dd>
                    </div>
                    <div class="flex justify-between gap-3 py-2.5">
                        <dt class="text-slate-500">Pukul</dt>
                        <dd class="font-medium text-slate-800">{{ $published?->format('H:i') }}
                            {{ $published?->format('T') }}</dd>
                    </div>
                    <div class="flex justify-between gap-3 py-2.5">
                        <dt class="text-slate-500">Waktu baca</dt>
                        <dd class="font-medium text-slate-800">{{ $readingMin }} menit</dd>
                    </div>
                    <div class="flex justify-between gap-3 py-2.5">
                        <dt class="text-slate-500">Pembaruan</dt>
                        <dd class="text-right font-medium text-slate-800">
                            {{ $announcement->updated_at?->locale('id')->translatedFormat('j M Y') }}
                        </dd>
                    </div>
                </dl>
            </div>

            {{-- Berita lainnya --}}
            @if (isset($related) && $related->isNotEmpty())
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500">Berita Lainnya</h2>
                    <ul class="mt-3 divide-y divide-slate-100">
                        @foreach ($related as $item)
                            <li>
                                <a href="{{ route('berita.show', $item) }}" class="group block py-3">
                                    <p
                                        class="text-sm font-semibold leading-snug text-slate-800 transition group-hover:text-indigo-600">
                                        {{ $item->title }}
                                    </p>
                                    <p class="mt-1 text-xs text-slate-500">
                                        {{ $item->published_at?->locale('id')->translatedFormat('j M Y') }}
                                    </p>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </aside>
    </div>

</x-layouts.dashboard>
