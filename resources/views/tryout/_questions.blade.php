{{--
    Soal percobaan. Hanya dikirim setelah waktu berjalan (lewat respons `begin` atau halaman yang dibuka ulang).
    Soal dan pilihan dirujuk dengan POSISI pada urutan acak percobaan, bukan ID asli, agar urutan pembuatan
    soal (mis. kunci yang selalu di pilihan A) tidak terbaca dari DOM (ATURAN-KUIS.md §5.4).
--}}
@foreach ($questions as $i => $question)
    <article x-show="current === {{ $i }}" @if ($i > 0) x-cloak @endif class="rounded-2xl bg-white border border-slate-200 overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-3 px-6 lg:px-8 py-4 border-b border-slate-100 bg-slate-50/60">
            <div class="flex items-center gap-2.5">
                <span class="inline-flex items-center justify-center min-w-10 h-10 px-2 rounded-xl bg-navy-800 text-white text-base font-bold">{{ $i + 1 }}</span>
                <p class="text-sm font-semibold text-slate-900">Soal {{ $i + 1 }} <span class="font-normal text-slate-400">dari {{ $questions->count() }}</span></p>
                <span class="rounded-full bg-sky-50 px-2.5 py-0.5 text-xs font-bold text-sky-700 ring-1 ring-sky-200">{{ $question->categoryLabel() }}</span>
            </div>
            <button
                type="button"
                @click="toggleFlag({{ $i }})"
                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-semibold border transition"
                :class="flagged[{{ $i }}] ? 'bg-amber-500 border-amber-500 text-white' : 'bg-white border-slate-200 text-slate-600 hover:border-amber-500 hover:text-amber-700'"
                :aria-pressed="flagged[{{ $i }}] ? 'true' : 'false'"
            >
                <svg class="w-3.5 h-3.5" :fill="flagged[{{ $i }}] ? 'currentColor' : 'none'" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3v18M3 4.5h13.5l-2.25 4.5 2.25 4.5H3" /></svg>
                <span x-text="flagged[{{ $i }}] ? 'Ditandai ragu-ragu' : 'Tandai ragu-ragu'"></span>
            </button>
        </div>

        <div class="px-6 lg:px-8 py-6 lg:py-8">
            <p class="text-base lg:text-lg text-slate-800 leading-relaxed lg:leading-8 whitespace-pre-line">{{ $question->question_text }}</p>

            @if ($question->image_path)
                <img src="{{ route('soal.gambar', $question) }}" alt="Gambar soal {{ $i + 1 }}" loading="lazy" class="mt-5 max-h-96 rounded-xl border border-slate-200">
            @endif

            <div class="mt-6 lg:mt-8 space-y-3" x-ref="options{{ $i }}" role="radiogroup" aria-label="Pilihan jawaban soal {{ $i + 1 }}">
                @foreach ($question->options as $j => $option)
                    <label
                        class="group flex items-center gap-4 rounded-xl border px-4 py-3.5 cursor-pointer transition"
                        :class="answers[{{ $i }}] === {{ $j }} ? 'border-navy-700 bg-navy-50 shadow-sm' : 'border-slate-200 hover:border-navy-200 hover:bg-slate-50'"
                    >
                        <input
                            type="radio"
                            name="q_{{ $i }}"
                            class="sr-only"
                            @change="saveAnswer({{ $i }}, {{ $j }})"
                            :checked="answers[{{ $i }}] === {{ $j }}"
                        >
                        <span
                            class="shrink-0 flex items-center justify-center w-9 h-9 rounded-lg border text-sm font-bold transition"
                            :class="answers[{{ $i }}] === {{ $j }} ? 'bg-navy-700 border-navy-700 text-white' : 'border-slate-300 text-slate-500 group-hover:border-navy-500 group-hover:text-navy-700'"
                        >{{ chr(65 + $j) }}</span>
                        <span class="flex-1 text-sm lg:text-base text-slate-700 whitespace-pre-line">{{ $option->option_text }}</span>
                    </label>
                @endforeach
            </div>
        </div>

        <div class="flex items-center justify-between gap-3 px-6 lg:px-8 py-4 border-t border-slate-100 bg-slate-50/60">
            <button type="button" @click="goTo(current - 1)" :disabled="current === 0" class="inline-flex items-center gap-2 rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50 transition disabled:opacity-40 disabled:cursor-not-allowed">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" /></svg>
                <span class="hidden sm:inline">Sebelumnya</span>
            </button>

            <p class="hidden md:block text-xs text-slate-400">
                Pintasan: <kbd class="rounded border border-slate-200 bg-white px-1.5 font-sans">A</kbd>–<kbd class="rounded border border-slate-200 bg-white px-1.5 font-sans">E</kbd> pilih,
                <kbd class="rounded border border-slate-200 bg-white px-1.5 font-sans">←</kbd> <kbd class="rounded border border-slate-200 bg-white px-1.5 font-sans">→</kbd> pindah,
                <kbd class="rounded border border-slate-200 bg-white px-1.5 font-sans">F</kbd> ragu-ragu
            </p>

            @if ($i === $questions->count() - 1)
                <button type="button" @click="showSubmitConfirm = true" class="inline-flex items-center gap-2 rounded-xl bg-success-600 px-5 py-2.5 text-sm font-semibold text-white hover:opacity-90 transition">Selesai &amp; kirim</button>
            @else
                <button type="button" @click="goTo(current + 1)" class="inline-flex items-center gap-2 rounded-lg bg-[#1E3A8A] text-white hover:bg-navy-800 px-5 py-2.5 text-sm font-bold transition">
                    Selanjutnya
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" /></svg>
                </button>
            @endif
        </div>
    </article>
@endforeach
