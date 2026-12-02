<x-layouts.exam :title="$attempt->quiz->title">

    @php
        $totalQuestions = count($attempt->question_order);
        $examConfig = [
            'attemptKey' => $attempt->getRouteKey(),
            'deadline' => $attempt->deadlineAt()?->getTimestampMs(),
            'hasBegun' => $attempt->hasBegun(),
            'serverNow' => now()->getTimestampMs(),
            'durationSeconds' => $attempt->durationMinutes() * 60,
            'graceSeconds' => \App\Models\QuizAttempt::GRACE_SECONDS,
            'total' => $totalQuestions,
            'token' => $token,
            'answers' => $answerState['answers'],
            'flagged' => $answerState['flagged'],
            'violationCount' => $attempt->violation_count,
            'maxWarnings' => \App\Models\QuizAttempt::MAX_VIOLATION_WARNINGS,
            'maxAwaySeconds' => \App\Models\QuizAttempt::MAX_AWAY_SECONDS,
            'heartbeatSeconds' => \App\Models\QuizAttempt::HEARTBEAT_SECONDS,
            'reopened' => $reopened,
            'routes' => [
                'answer' => route('tryout.answer', $attempt),
                'begin' => route('tryout.begin', $attempt),
                'presence' => route('tryout.presence', $attempt),
                'violation' => route('tryout.violation', $attempt),
                'result' => route('tryout.result', $attempt),
            ],
        ];
        $maxWarnings = \App\Models\QuizAttempt::MAX_VIOLATION_WARNINGS;
        $maxAway = \App\Models\QuizAttempt::MAX_AWAY_SECONDS;
    @endphp

    <div x-data="quizExam(@js($examConfig))" @keydown.window="handleKey($event)" class="min-h-screen flex flex-col">
        {{-- Gerbang layar penuh & peringatan pelanggaran (ATURAN-KUIS.md §5) --}}
        <div x-show="locked" class="fixed inset-0 z-[70] flex items-center justify-center overflow-y-auto bg-gradient-to-br from-navy-900 via-navy-800 to-navy-900 p-4" role="dialog" aria-modal="true" aria-labelledby="gate-title">
            <div class="w-full max-w-lg overflow-hidden rounded-3xl bg-white shadow-2xl">
                {{-- Dikirim otomatis karena pelanggaran --}}
                <template x-if="forcedSubmit">
                    <div class="px-8 py-10 text-center">
                        <span class="mx-auto inline-flex h-14 w-14 items-center justify-center rounded-full bg-danger-50 text-danger-600">
                            <svg class="h-7 w-7" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m0 3.75h.008M21.73 18 13.73 4a2 2 0 0 0-3.46 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z" /></svg>
                        </span>
                        <p id="gate-title" class="mt-4 text-lg font-bold text-danger-600">Tryout dikirim otomatis</p>
                        <p class="mt-2 text-sm text-slate-500">Batas pelanggaran aturan tryout terlampaui. Jawaban yang sudah tersimpan dinilai. Mengalihkan ke halaman hasil…</p>
                    </div>
                </template>

                <template x-if="!forcedSubmit">
                    <div>
                        <div class="border-b border-slate-100 px-8 pt-8 pb-6 text-center">
                            <template x-if="!inViolation">
                                <div>
                                    <img src="{{ asset('tongkrongan-it.svg') }}" alt="" class="mx-auto h-14 w-14 object-contain">
                                    <p class="mt-3 text-xs font-semibold uppercase tracking-wider text-navy-700">{{ $attempt->quiz->typeLabel() }} · {{ $totalQuestions }} soal · {{ $attempt->durationMinutes() }} menit</p>
                                    <h1 id="gate-title" class="mt-1 text-2xl font-extrabold tracking-tight text-slate-900">{{ $attempt->quiz->title }}</h1>
                                </div>
                            </template>
                            <template x-if="inViolation">
                                <div>
                                    <span class="mx-auto inline-flex h-14 w-14 items-center justify-center rounded-full bg-amber-50 text-amber-700">
                                        <svg class="h-7 w-7" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m0 3.75h.008M21.73 18 13.73 4a2 2 0 0 0-3.46 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z" /></svg>
                                    </span>
                                    <p class="mt-4 text-lg font-bold text-amber-700">Peringatan <span x-text="violationCount"></span> dari <span x-text="maxWarnings"></span></p>
                                    <div class="mt-3 flex justify-center gap-1.5" aria-hidden="true">
                                        <template x-for="n in maxWarnings" :key="n">
                                            <span class="h-1.5 w-8 rounded-full" :class="n <= violationCount ? 'bg-amber-500' : 'bg-slate-200'"></span>
                                        </template>
                                    </div>
                                    <p class="mt-3 text-sm text-slate-600" x-text="violationReason"></p>
                                    <p class="mt-2 rounded-lg px-3 py-2 text-sm font-medium"
                                       :class="violationCount >= maxWarnings ? 'bg-danger-50 text-danger-600' : 'bg-amber-50 text-amber-700'"
                                       x-text="violationCount >= maxWarnings
                                            ? 'Ini peringatan terakhir. Pelanggaran berikutnya membuat tryout dikirim dan dinilai otomatis.'
                                            : 'Sisa ' + remainingWarnings + ' peringatan sebelum tryout dikirim dan dinilai otomatis.'"></p>
                                </div>
                            </template>

                            <div class="mt-5 grid grid-cols-3 gap-3">
                                <div class="rounded-xl bg-slate-50 px-3 py-3"><p class="text-xl font-bold text-slate-900">{{ $totalQuestions }}</p><p class="text-[11px] font-medium uppercase tracking-wide text-slate-500">Soal</p></div>
                                <div class="rounded-xl bg-slate-50 px-3 py-3"><p class="text-xl font-bold text-slate-900" x-text="answeredCount"></p><p class="text-[11px] font-medium uppercase tracking-wide text-slate-500">Terjawab</p></div>
                                <div class="rounded-xl bg-slate-50 px-3 py-3"><p class="text-xl font-bold tabular-nums text-slate-900" x-text="formatTime()">--:--</p><p class="text-[11px] font-medium uppercase tracking-wide text-slate-500" x-text="hasBegun ? 'Sisa waktu' : 'Durasi'">Durasi</p></div>
                            </div>
                        </div>

                        <div class="px-8 py-6">
                            <p class="text-sm font-semibold text-slate-900">Aturan pengerjaan</p>
                            <ul class="mt-3 space-y-2 text-sm text-slate-600">
                                <li class="flex gap-2"><span class="text-navy-700">•</span> <span>Tryout wajib dikerjakan dalam <strong class="text-slate-900">mode layar penuh</strong>; soal tertutup selama di luar layar penuh.</span></li>
                                <li class="flex gap-2"><span class="text-navy-700">•</span> <span>Keluar layar penuh, pindah tab/aplikasi, memuat ulang halaman, atau menekan tombol kembali = <strong class="text-slate-900">1 peringatan</strong>. Setelah {{ $maxWarnings }} peringatan, pelanggaran berikutnya membuat tryout <strong class="text-danger-600">dikirim & dinilai otomatis</strong>.</span></li>
                                <li class="flex gap-2"><span class="text-navy-700">•</span> <span>Berada di luar halaman tryout lebih dari <strong class="text-slate-900">{{ $maxAway }} detik</strong> langsung membuat tryout dikirim & dinilai otomatis.</span></li>
                                <li class="flex gap-2"><span class="text-navy-700">•</span>
                                    <span x-show="!hasBegun">Waktu <strong class="text-slate-900">belum berjalan</strong>. Waktu mulai dihitung saat kamu menekan tombol di bawah.</span>
                                    <span x-show="hasBegun" x-cloak>Waktu tetap berjalan selama layar ini tampil.</span>
                                </li>
                            </ul>

                            <p x-show="!fullscreenSupported" x-cloak class="mt-4 rounded-lg bg-sky-50 px-3 py-2 text-xs text-sky-700">Perangkat ini tidak mendukung layar penuh. Tryout tetap diawasi: berpindah tab atau aplikasi dihitung sebagai pelanggaran.</p>
                            <p x-show="violationReason && !inViolation" x-cloak x-text="violationReason" class="mt-4 rounded-lg bg-danger-50 px-3 py-2 text-sm text-danger-600"></p>

                            <button type="button" @click="enterFullscreen()" :disabled="entering" class="mt-6 inline-flex w-full items-center justify-center gap-2 rounded-lg bg-[#1E3A8A] px-5 py-3.5 text-sm font-semibold text-white shadow-lg shadow-navy-800/20 transition hover:bg-navy-800 disabled:cursor-wait disabled:opacity-60">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 3.75v4.5m0-4.5h4.5m-4.5 0L9 9M3.75 20.25v-4.5m0 4.5h4.5m-4.5 0L9 15M20.25 3.75h-4.5m4.5 0v4.5m0-4.5L15 9m5.25 11.25h-4.5m4.5 0v-4.5m0 4.5L15 15" /></svg>
                                <span x-text="entering
                                    ? 'Memulai…'
                                    : (!hasBegun
                                        ? (fullscreenSupported ? 'Masuk layar penuh & mulai' : 'Mulai tryout')
                                        : (fullscreenSupported && !isFullscreen ? 'Kembali ke layar penuh & lanjutkan' : 'Saya mengerti, lanjutkan tryout'))">Masuk layar penuh & mulai</span>
                            </button>
                        </div>
                    </div>
                </template>
            </div>
        </div>

        {{-- Bilah atas --}}
        <header :inert="locked" class="sticky top-0 z-30 bg-white border-b border-slate-200 shadow-sm">
            <div class="max-w-7xl mx-auto px-4 lg:px-6 h-16 flex items-center justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <img src="{{ asset('tongkrongan-it.svg') }}" alt="" class="hidden sm:block h-9 w-9 object-contain shrink-0">
                    <div class="min-w-0">
                        <p class="text-sm font-bold text-slate-900 truncate">{{ $attempt->quiz->title }}</p>
                        <p class="text-xs text-slate-500 truncate">Percobaan {{ $attempt->attempt_number }} · {{ $attempt->attemptTypeLabel() }}</p>
                    </div>
                </div>

                <div class="flex items-center gap-2 sm:gap-3 shrink-0">
                    <span class="inline-flex items-center gap-1.5 text-xs font-medium" aria-live="polite">
                        <span x-show="syncStatus === 'saved'" class="inline-flex items-center gap-1.5 text-success-600" title="Semua jawaban tersimpan">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" /></svg>
                            <span class="hidden md:inline">Tersimpan</span>
                        </span>
                        <span x-show="syncStatus === 'saving'" x-cloak class="inline-flex items-center gap-1.5 text-slate-500">
                            <svg class="w-3.5 h-3.5 animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" /><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v4a4 4 0 0 0-4 4H4Z" /></svg>
                            <span class="hidden md:inline">Menyimpan…</span>
                        </span>
                        <span x-show="syncStatus === 'retrying' || syncStatus === 'offline'" x-cloak class="inline-flex items-center gap-1.5 text-amber-700">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m0 3.75h.008M21.73 18 13.73 4a2 2 0 0 0-3.46 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z" /></svg>
                            <span class="hidden md:inline" x-text="syncStatus === 'offline' ? 'Offline' : 'Mencoba ulang…'"></span>
                        </span>
                    </span>

                    <div
                        class="flex items-center gap-2 px-3 sm:px-4 py-2 rounded-xl font-bold tabular-nums text-sm sm:text-base border transition"
                        :class="{
                            'bg-navy-50 text-navy-800 border-navy-100': timerTone === 'normal',
                            'bg-amber-50 text-amber-700 border-amber-500/40': timerTone === 'warning',
                            'bg-danger-600 text-white border-danger-600 animate-pulse': timerTone === 'danger',
                        }"
                        role="timer"
                        aria-label="Sisa waktu"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" /></svg>
                        <span x-text="formatTime()">--:--</span>
                    </div>

                    <button type="button" @click="showNav = true" class="lg:hidden inline-flex items-center gap-1.5 rounded-xl border border-slate-300 px-3 py-2 text-sm font-semibold text-slate-700 bg-white">
                        <span x-text="(current + 1) + '/' + total"></span>
                    </button>

                    <button type="button" @click="showSubmitConfirm = true" class="hidden sm:inline-flex items-center rounded-lg bg-[#1E3A8A] text-white hover:bg-navy-800 px-4 py-2 text-sm font-bold transition">
                        Selesai
                    </button>
                </div>
            </div>

            <div class="h-1 bg-slate-100">
                <div class="h-full transition-all duration-1000" :class="timerTone === 'danger' ? 'bg-danger-600' : (timerTone === 'warning' ? 'bg-amber-500' : 'bg-navy-700')" :style="'width: ' + timeElapsedPercent + '%'"></div>
            </div>

            <div x-show="syncStatus === 'offline' || syncStatus === 'retrying'" x-cloak class="bg-amber-50 border-b border-amber-500/30 text-amber-700 text-xs text-center py-1.5 px-4">
                <strong x-text="syncStatus === 'offline' ? 'Koneksi terputus.' : 'Koneksi tidak stabil.'"></strong>
                <span x-show="pendingCount > 0"><span x-text="pendingCount"></span> perubahan akan dikirim otomatis saat koneksi kembali.</span>
                Jangan tutup halaman ini.
            </div>

            <div x-show="syncStatus === 'expired'" x-cloak class="bg-danger-600 text-white text-xs text-center py-2 px-4">
                Sesi login berakhir sehingga jawaban tidak dapat disimpan. Muat ulang halaman lalu masuk kembali; jawaban yang belum terkirim tetap tersimpan di perangkat ini.
            </div>

            <div x-show="deviceConflict" x-cloak class="bg-danger-600 text-white text-xs text-center py-2 px-4">
                Tryout ini dibuka di tab atau perangkat lain, sehingga halaman ini tidak lagi dapat menyimpan jawaban.
                Muat ulang halaman ini untuk melanjutkan di sini (dihitung 1 peringatan); jawaban yang belum terkirim tetap tersimpan di perangkat ini.
            </div>
        </header>

        <main :inert="locked" :class="locked && 'invisible'" class="flex-1 max-w-7xl w-full mx-auto px-4 lg:px-6 py-6 lg:py-8 grid lg:grid-cols-[1fr_20rem] gap-6 items-start">
            <div class="min-w-0">
                @if ($questions)
                    @include('tryout._questions', ['questions' => $questions])
                @else
                    {{-- Soal dikirim server setelah waktu dimulai (respons begin), bukan sebelumnya. --}}
                    <div x-html="questionsHtml"></div>
                @endif
            </div>

            <div x-show="showNav" x-cloak @click="showNav = false" class="lg:hidden fixed inset-0 z-40 bg-slate-900/50"></div>

            <aside
                :class="showNav ? 'translate-y-0' : 'translate-y-full lg:translate-y-0'"
                class="fixed inset-x-0 bottom-0 z-50 max-h-[80vh] overflow-y-auto rounded-t-3xl transition-transform duration-200 lg:z-auto lg:max-h-none lg:overflow-visible lg:rounded-none lg:sticky lg:top-24"
            >
                <div class="bg-white border border-slate-200 lg:rounded-2xl rounded-t-3xl p-5">
                    <div class="flex items-center justify-between">
                        <p class="text-sm font-bold text-slate-900">Navigasi soal</p>
                        <button type="button" @click="showNav = false" class="lg:hidden text-slate-400 hover:text-slate-600" aria-label="Tutup navigasi">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" /></svg>
                        </button>
                    </div>

                    <div class="mt-4">
                        <div class="flex items-center justify-between text-xs">
                            <span class="text-slate-500">Progres</span>
                            <span class="font-semibold text-slate-900"><span x-text="answeredCount"></span>/{{ $totalQuestions }} terjawab</span>
                        </div>
                        <div class="mt-1.5 h-2 rounded-full bg-slate-100 overflow-hidden">
                            <div class="h-full rounded-full bg-success-600 transition-all duration-300" :style="'width: ' + progressPercent + '%'"></div>
                        </div>
                    </div>

                    <div class="mt-5 grid grid-cols-5 gap-2">
                        @for ($i = 0; $i < $totalQuestions; $i++)
                            <button
                                type="button"
                                @click="goTo({{ $i }})"
                                class="h-10 rounded-lg text-sm font-bold border transition"
                                :class="{
                                    'ring-2 ring-offset-2 ring-navy-700': current === {{ $i }},
                                    'bg-amber-500 text-white border-amber-500': flagged[{{ $i }}],
                                    'bg-success-600 text-white border-success-600': answers[{{ $i }}] != null && !flagged[{{ $i }}],
                                    'bg-white text-slate-500 border-slate-200 hover:border-navy-500': answers[{{ $i }}] == null && !flagged[{{ $i }}],
                                }"
                                :aria-current="current === {{ $i }} ? 'step' : null"
                                aria-label="Soal {{ $i + 1 }}"
                            >{{ $i + 1 }}</button>
                        @endfor
                    </div>

                    <div class="mt-5 grid grid-cols-2 gap-x-3 gap-y-2 text-xs text-slate-500">
                        <div class="flex items-center gap-2"><span class="w-3.5 h-3.5 rounded bg-success-600"></span> Terjawab</div>
                        <div class="flex items-center gap-2"><span class="w-3.5 h-3.5 rounded bg-amber-500"></span> Ragu-ragu</div>
                        <div class="flex items-center gap-2"><span class="w-3.5 h-3.5 rounded bg-white border border-slate-200"></span> Belum dijawab</div>
                        <div class="flex items-center gap-2"><span class="w-3.5 h-3.5 rounded ring-2 ring-navy-700 ring-offset-1"></span> Soal aktif</div>
                    </div>

                    <button type="button" @click="showNav = false; showSubmitConfirm = true" class="mt-5 w-full rounded-xl bg-[#1E3A8A] px-4 py-3 text-sm font-bold text-white hover:bg-navy-800 transition">
                        Selesai &amp; kirim jawaban
                    </button>
                </div>
            </aside>
        </main>

        <form method="POST" action="{{ route('tryout.submit', $attempt) }}" x-ref="submitForm" class="hidden">
            @csrf
            <input type="hidden" name="quiz_token" :value="token">
        </form>

        <div x-show="submitting" x-cloak class="fixed inset-0 z-[60] flex items-center justify-center bg-slate-900/80 p-4">
            <div class="bg-white rounded-2xl p-8 text-center max-w-sm">
                <svg class="w-10 h-10 mx-auto animate-spin text-navy-700" fill="none" viewBox="0 0 24 24" aria-hidden="true"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" /><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v4a4 4 0 0 0-4 4H4Z" /></svg>
                <p class="mt-4 font-bold text-slate-900" x-text="remaining <= 0 ? 'Waktu habis' : 'Mengirim jawaban…'"></p>
                <p class="mt-2 text-sm text-slate-500">
                    <span x-show="pendingCount > 0">Menyelesaikan <span x-text="pendingCount"></span> jawaban yang belum terkirim. </span>
                    Jangan tutup halaman ini.
                </p>
            </div>
        </div>

        <div x-show="showSubmitConfirm" x-cloak @keydown.escape.window="showSubmitConfirm = false" class="fixed inset-0 z-[60] flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-slate-900/60" @click="showSubmitConfirm = false"></div>

            <div class="relative bg-white rounded-2xl p-6 max-w-md w-full shadow-2xl" role="dialog" aria-modal="true" aria-labelledby="submit-title">
                <h3 id="submit-title" class="text-lg font-bold text-slate-900">Kirim jawaban sekarang?</h3>
                <p class="mt-1 text-sm text-slate-500">Jawaban tidak dapat diubah setelah dikirim. Sisa waktu: <strong class="tabular-nums text-slate-900" x-text="formatTime()"></strong></p>

                <div class="mt-4 grid grid-cols-3 gap-3 text-center">
                    <div class="rounded-xl bg-success-50 px-3 py-3"><p class="text-xl font-bold text-success-600" x-text="answeredCount"></p><p class="text-[11px] text-success-600">Terjawab</p></div>
                    <div class="rounded-xl bg-amber-50 px-3 py-3"><p class="text-xl font-bold text-amber-700" x-text="flaggedCount"></p><p class="text-[11px] text-amber-700">Ragu-ragu</p></div>
                    <div class="rounded-xl bg-slate-100 px-3 py-3"><p class="text-xl font-bold text-slate-600" x-text="total - answeredCount"></p><p class="text-[11px] text-slate-600">Belum dijawab</p></div>
                </div>

                <p x-show="total - answeredCount > 0" x-cloak class="mt-4 rounded-lg bg-amber-50 px-3 py-2 text-xs text-amber-700">
                    Masih ada <strong x-text="total - answeredCount"></strong> soal yang belum dijawab dan akan dihitung salah.
                </p>
                <p x-show="submitError" x-cloak x-text="submitError" class="mt-3 rounded-lg bg-danger-50 px-3 py-2 text-xs text-danger-600"></p>

                <div class="mt-6 flex items-center gap-3">
                    <button type="button" @click="showSubmitConfirm = false" class="flex-1 rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50 transition bg-white">Periksa kembali</button>
                    <button type="button" @click="submitExam()" class="flex-1 rounded-xl bg-[#1E3A8A] px-4 py-2.5 text-sm font-bold text-white hover:bg-navy-800 transition">Ya, kirim</button>
                </div>
            </div>
        </div>
    </div>

</x-layouts.exam>
