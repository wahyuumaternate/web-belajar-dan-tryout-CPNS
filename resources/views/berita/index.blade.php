<x-layouts.dashboard active="berita" title="Berita CPNS">

    <x-dashboard.breadcrumb :items="['Berita CPNS' => null]" />

    <div class="max-w-4xl">
        <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 lg:text-3xl">Berita CPNS</h1>
        <p class="mt-1 text-sm text-slate-500">Kabar terbaru dan pengumuman jadwal seleksi CPNS.</p>

        <div class="mt-6 space-y-4">
            @forelse ($announcements as $item)
                <a href="{{ route('berita.show', $item) }}"
                    class="group block rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-indigo-300 hover:shadow-md lg:p-6">
                    <div class="flex flex-wrap items-center gap-2 text-xs text-slate-500">
                        <time datetime="{{ $item->published_at?->toIso8601String() }}">
                            {{ $item->published_at?->locale('id')->translatedFormat('l, j F Y') }}
                        </time>
                        @if ($item->published_at?->gt(now()->subDays(3)))
                            <span class="rounded-full bg-emerald-100 px-2 py-0.5 font-semibold text-emerald-700">Terbaru</span>
                        @endif
                    </div>
                    <h2 class="mt-2 text-lg font-bold leading-snug text-slate-900 transition group-hover:text-indigo-600 lg:text-xl">
                        {{ $item->title }}
                    </h2>
                    @if ($item->summary)
                        <p class="mt-2 line-clamp-2 text-sm leading-relaxed text-slate-600">{{ $item->summary }}</p>
                    @endif
                    <span class="mt-3 inline-flex items-center gap-1 text-sm font-semibold text-indigo-600">
                        Baca selengkapnya
                        <svg class="h-4 w-4 transition group-hover:translate-x-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                        </svg>
                    </span>
                </a>
            @empty
                <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center text-sm text-slate-500">
                    Belum ada berita yang dipublikasikan.
                </div>
            @endforelse
        </div>

        <div class="mt-6">{{ $announcements->links() }}</div>
    </div>

</x-layouts.dashboard>