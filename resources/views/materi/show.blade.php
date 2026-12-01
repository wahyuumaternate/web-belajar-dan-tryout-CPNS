<x-layouts.dashboard :active="auth()->user()->can('kelola-materi') && ! auth()->user()->isMahasiswa() ? 'materi-admin' : 'belajar'" :title="$material->title">

    @php $isMahasiswa = auth()->user()->isMahasiswa(); @endphp

    @unless ($material->isPublished())
        <div class="mb-4 rounded-lg bg-amber-50 px-4 py-3 text-sm text-amber-700">Pratinjau: materi ini berstatus {{ $material->statusLabel() }} sehingga mahasiswa belum bisa melihatnya.</div>
    @endunless

    <nav class="mb-4 flex flex-wrap items-center gap-1.5 text-sm text-slate-500" aria-label="Breadcrumb">
        <a href="{{ route('belajar.index') }}" class="transition hover:text-navy-700">Mata kuliah</a>
        @if ($material->section->course)
            <svg class="h-3.5 w-3.5 shrink-0 text-slate-300" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m9 5 7 7-7 7" /></svg>
            <a href="{{ route('belajar.course', $material->section->course) }}" class="transition hover:text-navy-700">{{ $material->section->course->name }}</a>
        @endif
        <svg class="h-3.5 w-3.5 shrink-0 text-slate-300" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m9 5 7 7-7 7" /></svg>
        <a href="{{ route('belajar.show', $material->section) }}" class="transition hover:text-navy-700">{{ $material->section->title }}</a>
        <svg class="h-3.5 w-3.5 shrink-0 text-slate-300" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m9 5 7 7-7 7" /></svg>
        <span class="font-medium text-slate-700" aria-current="page">{{ $material->title }}</span>
    </nav>

    <article class="rounded-2xl max-w-4xl bg-white border border-slate-200 p-6 lg:p-8">
        <div class="flex flex-wrap items-center gap-2 text-xs">
            <span class="rounded-full bg-navy-50 px-2.5 py-0.5 font-semibold text-navy-700">Section {{ $material->section->sort_order }}</span>
            <span class="rounded-full bg-slate-100 px-2.5 py-0.5 font-semibold text-slate-600">{{ $material->typeLabel() }}</span>
            @if ($position)
                <span class="text-slate-400">Materi {{ $position }} dari {{ $total }}</span>
            @endif
        </div>

        <h1 class="mt-3 text-2xl font-extrabold text-slate-900 tracking-tight">{{ $material->title }}</h1>
        @if ($material->description)
            <p class="mt-2 text-sm text-slate-500">{{ $material->description }}</p>
        @endif

        <div class="mt-6">
            @switch($material->type)
                @case('dokumen')
                    @if ($material->hasFile())
                        <div class="overflow-hidden rounded-xl border border-slate-200 bg-slate-100">
                            <iframe src="{{ route('materi.berkas', $material) }}#view=FitH" title="{{ $material->title }}" class="h-[75vh] w-full" loading="lazy"></iframe>
                        </div>
                        <div class="mt-3 flex flex-wrap items-center justify-between gap-3 text-sm">
                            <p class="truncate text-slate-500">{{ $material->file_name ?? 'Modul PDF' }}</p>
                            <a href="{{ route('materi.berkas', $material) }}" target="_blank" rel="noopener" class="inline-flex rounded-lg border border-slate-300 bg-white px-4 py-2 font-semibold text-slate-700 hover:bg-slate-50 transition">Buka di tab baru</a>
                        </div>
                    @endif
                    @break

                @case('presentasi')
                    <div class="flex flex-col sm:flex-row sm:items-center gap-4 rounded-xl border border-slate-200 bg-slate-50 p-5">
                        <span class="flex items-center justify-center w-12 h-12 shrink-0 rounded-xl bg-amber-50 text-amber-700" aria-hidden="true">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="12" rx="2" /><path d="M12 16v4M8 20h8M8 12V9M12 12V7M16 12v-2" /></svg>
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-semibold text-slate-900">{{ $material->file_name ?? 'Presentasi.pptx' }}</p>
                            <p class="mt-1 text-xs text-slate-500">Unduh lalu buka dengan PowerPoint, Google Slides, atau LibreOffice Impress.</p>
                        </div>
                        <a href="{{ route('materi.berkas', $material) }}" class="inline-flex justify-center rounded-lg bg-[#1E3A8A] text-white hover:bg-navy-800 px-5 py-2.5 text-sm font-bold transition">Unduh presentasi</a>
                    </div>
                    @break

                @case('gambar')
                    @if ($material->hasFile())
                        <a href="{{ route('materi.berkas', $material) }}" target="_blank" rel="noopener" class="block overflow-hidden rounded-xl border border-slate-200 bg-slate-50" title="Buka ukuran penuh">
                            <img src="{{ route('materi.berkas', $material) }}" alt="{{ $material->description ?: $material->title }}" class="mx-auto max-h-[75vh] w-auto">
                        </a>
                        <p class="mt-2 text-xs text-slate-500">Klik gambar untuk membuka ukuran penuh.</p>
                    @endif
                    @break

                @case('video')
                    @if ($material->isUploadedVideo())
                        <video controls preload="metadata" playsinline controlslist="nodownload" class="w-full rounded-xl bg-slate-900">
                            <source src="{{ route('materi.berkas', $material) }}">
                            Peramban Anda tidak mendukung pemutar video.
                        </video>
                    @elseif ($embedUrl)
                        <div class="aspect-video overflow-hidden rounded-xl bg-slate-900">
                            <iframe src="{{ $embedUrl }}" title="{{ $material->title }}" class="h-full w-full" loading="lazy" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share; fullscreen" allowfullscreen referrerpolicy="strict-origin-when-cross-origin" sandbox="allow-scripts allow-same-origin allow-presentation allow-popups allow-popups-to-escape-sandbox"></iframe>
                        </div>
                        @if ($material->video_url)
                            <p class="mt-3 flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-slate-500">
                                Video tidak bisa diputar di sini?
                                <a href="{{ $material->video_url }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 font-semibold text-navy-700 hover:underline">
                                    Buka di {{ str_contains($material->video_url, 'vimeo') ? 'Vimeo' : 'YouTube' }}
                                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 0 0 3 8.25v10.5A2.25 2.25 0 0 0 5.25 21h10.5A2.25 2.25 0 0 0 18 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25" /></svg>
                                </a>
                            </p>
                        @endif
                    @elseif ($material->video_url)
                        <a href="{{ $material->video_url }}" target="_blank" rel="noopener noreferrer" class="inline-flex rounded-lg bg-[#1E3A8A] text-white hover:bg-navy-800 px-5 py-2.5 text-sm font-bold transition">Buka video</a>
                    @endif
                    @break

                @case('tautan')
                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-5">
                        <p class="text-sm font-semibold text-slate-900">Sumber belajar eksternal</p>
                        <p class="mt-1 break-all text-xs text-slate-500">{{ $material->link_url }}</p>
                        <a href="{{ $material->link_url }}" target="_blank" rel="noopener noreferrer" class="mt-4 inline-flex rounded-lg bg-[#1E3A8A] text-white hover:bg-navy-800 px-5 py-2.5 text-sm font-bold transition">Buka tautan</a>
                    </div>
                    @break

                @default
                    <div class="space-y-4 leading-relaxed text-slate-700 [&_h2]:mt-6 [&_h2]:text-xl [&_h2]:font-bold [&_h2]:text-slate-900 [&_h3]:mt-5 [&_h3]:text-lg [&_h3]:font-bold [&_h3]:text-slate-900 [&_a]:font-semibold [&_a]:text-navy-700 [&_a]:underline [&_ul]:list-disc [&_ul]:pl-6 [&_ol]:list-decimal [&_ol]:pl-6 [&_code]:rounded [&_code]:bg-slate-100 [&_code]:px-1.5 [&_code]:py-0.5 [&_code]:text-sm [&_pre]:overflow-x-auto [&_pre]:rounded-xl [&_pre]:bg-slate-900 [&_pre]:p-4 [&_pre]:text-slate-100 [&_pre_code]:bg-transparent [&_pre_code]:p-0 [&_blockquote]:border-l-4 [&_blockquote]:border-navy-200 [&_blockquote]:pl-4 [&_blockquote]:text-slate-500">
                        {!! $material->bodyHtml() !!}
                    </div>
            @endswitch
        </div>

        @if ($isMahasiswa && $material->isPublished())
            <div class="mt-8 flex flex-wrap items-center gap-3 border-t border-slate-100 pt-6">
                @if ($completed)
                    <form method="POST" action="{{ route('materi.batal-selesai', $material) }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="inline-flex items-center gap-2 rounded-lg border border-success-600 bg-success-50 px-5 py-2.5 text-sm font-semibold text-success-600 hover:bg-white transition">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m5 13 4 4L19 7" /></svg>
                            Selesai &middot; batalkan
                        </button>
                    </form>
                @else
                    <form method="POST" action="{{ route('materi.selesai', $material) }}">
                        @csrf
                        <button type="submit" class="rounded-lg bg-[#1E3A8A] text-white hover:bg-navy-800 px-5 py-2.5 text-sm font-bold transition">Tandai selesai</button>
                    </form>
                @endif

                @if (! $next && $progress?->isQuizUnlocked() && ! $progress->hasPassedQuiz)
                    <a href="{{ route('kuis.show', $material->section) }}" class="inline-flex items-center gap-2 rounded-lg bg-amber-500 px-5 py-2.5 text-sm font-bold text-white hover:opacity-90 transition">Kuis section sudah terbuka &rarr;</a>
                @endif
            </div>
        @endif

        <div class="mt-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 border-t border-slate-100 pt-6 text-sm">
            @if ($previous)
                <a href="{{ route('materi.show', $previous) }}" class="font-semibold text-navy-700 hover:underline">&larr; {{ \Illuminate\Support\Str::limit($previous->title, 40) }}</a>
            @else
                <a href="{{ route('belajar.show', $material->section) }}" class="font-semibold text-slate-500 hover:underline">&larr; Kembali ke section</a>
            @endif

            @if ($next)
                <a href="{{ route('materi.show', $next) }}" class="font-semibold text-navy-700 hover:underline sm:text-right">{{ \Illuminate\Support\Str::limit($next->title, 40) }} &rarr;</a>
            @endif
        </div>
    </article>

</x-layouts.dashboard>
