<x-layouts.dashboard active="tryout" :title="$quiz->title">

    @php
        $isPeserta = auth()->user()->isPeserta();
        $finished = $history->where('status', 'selesai');
    @endphp

    <x-dashboard.breadcrumb :items="['Tryout CAT' => route('tryout.index'), $quiz->title => null]" />

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_22rem]">
        <section class="rounded-2xl bg-white border border-slate-200 p-6 lg:p-8">
            <p class="text-xs font-semibold uppercase tracking-wide text-navy-700">{{ $quiz->typeLabel() }}</p>
            <h1 class="mt-2 text-2xl lg:text-3xl font-extrabold tracking-tight text-slate-900">{{ $quiz->title }}</h1>
            @if ($quiz->description)
                <p class="mt-2 text-sm text-slate-500">{{ $quiz->description }}</p>
            @endif

            <dl class="mt-6 grid grid-cols-2 sm:grid-cols-4 gap-3">
                @foreach ($quiz->composition() as $category => $count)
                    <div class="rounded-xl bg-slate-50 px-4 py-3"><dt class="text-[11px] font-medium uppercase tracking-wide text-slate-500">{{ \App\Support\Skd::categoryLabel($category) }}</dt><dd class="mt-1 text-xl font-bold text-slate-900">{{ $count }} <span class="text-sm font-medium text-slate-500">soal</span></dd></div>
                @endforeach
                <div class="rounded-xl bg-slate-50 px-4 py-3"><dt class="text-[11px] font-medium uppercase tracking-wide text-slate-500">Durasi</dt><dd class="mt-1 text-xl font-bold text-slate-900">{{ $quiz->duration_minutes }} <span class="text-sm font-medium text-slate-500">menit</span></dd></div>
            </dl>

            <h2 class="mt-8 text-sm font-semibold text-slate-900">Ketentuan</h2>
            <ul class="mt-3 space-y-2 text-sm text-slate-600 list-disc pl-5">
                <li>Soal disajikan berurutan TWK → TIU → TKP{{ $quiz->usesFixedQuestions() ? '' : ', diambil acak dari bank soal untuk setiap peserta' }}; urutan pilihan diacak.</li>
                <li>Penilaian: TWK & TIU benar <strong>5</strong>, salah/kosong <strong>0</strong>. TKP: setiap pilihan berpoin <strong>1–5</strong>, kosong 0.</li>
                @if ($quiz->coversAllSubtests())
                    <li>Kamu <strong>lolos</strong> hanya bila nilai TWK, TIU, dan TKP masing-masing memenuhi ambang batas; total yang tinggi tidak menutupi subtes yang kurang.</li>
                @endif
                <li>Percobaan <strong>pertama</strong> adalah percobaan resmi dan masuk leaderboard. Percobaan berikutnya adalah latihan.</li>
                <li>Waktu mulai berjalan saat kamu menekan <strong>Masuk layar penuh &amp; mulai</strong> dan mengikuti jam server.</li>
                <li>Tryout wajib dikerjakan dalam layar penuh. Keluar layar penuh, pindah tab/aplikasi, memuat ulang halaman, atau menekan tombol kembali dihitung <strong>1 peringatan</strong>. Setelah {{ \App\Models\QuizAttempt::MAX_VIOLATION_WARNINGS }} peringatan, pelanggaran berikutnya membuat tryout dikirim dan dinilai otomatis. Berada di luar halaman lebih dari {{ \App\Models\QuizAttempt::MAX_AWAY_SECONDS }} detik juga mengirim tryout.</li>
                <li>Jawaban dan tanda ragu-ragu tersimpan otomatis. Saat waktu habis, jawaban yang tersimpan dikirim otomatis.</li>
                <li>{{ $quiz->show_discussion ? 'Pembahasan setiap soal tampil setelah kamu mengirim tryout.' : 'Pembahasan tidak ditampilkan untuk tryout ini.' }}</li>
            </ul>
        </section>

        <aside class="space-y-6">
            <div class="rounded-2xl bg-white border border-slate-200 p-6">
                @if (! $isPeserta)
                    <p class="text-sm text-slate-500">Hanya peserta yang dapat mengerjakan tryout. Halaman ini ditampilkan sebagai pratinjau.</p>
                @elseif ($ongoing)
                    <p class="text-sm font-semibold text-slate-900">Kamu punya percobaan yang sedang berlangsung.</p>
                    <p class="mt-1 text-xs text-slate-500">
                        @if ($ongoing->hasBegun())
                            Batas waktu: {{ $ongoing->deadlineAt()->locale('id')->translatedFormat('j M Y, H:i') }}
                        @else
                            Waktu belum berjalan; dimulai saat kamu masuk layar penuh.
                        @endif
                    </p>
                    <a href="{{ route('tryout.attempt', $ongoing) }}" class="mt-4 flex w-full items-center justify-center rounded-lg bg-[#1E3A8A] text-white hover:bg-navy-800 px-4 py-3 text-sm font-bold transition">Lanjutkan tryout</a>
                @elseif ($retryAvailableAt)
                    <p class="text-sm font-semibold text-slate-900">Jeda antar percobaan</p>
                    <p class="mt-1 text-sm text-slate-500">Kamu dapat mengerjakan lagi mulai pukul <strong class="text-slate-900">{{ $retryAvailableAt->format('H:i') }}</strong>.</p>
                @else
                    <p class="text-sm text-slate-500">
                        {{ $finished->isEmpty() ? 'Ini akan menjadi percobaan resmimu.' : 'Percobaan berikutnya adalah latihan dan tidak mengubah peringkat.' }}
                    </p>
                    <form method="POST" action="{{ route('tryout.start', $quiz) }}" class="mt-4">
                        @csrf
                        <button type="submit" class="flex w-full items-center justify-center gap-2 rounded-lg bg-[#1E3A8A] text-white hover:bg-navy-800 px-4 py-3 text-sm font-bold transition">
                            {{ $finished->isEmpty() ? 'Mulai tryout' : 'Kerjakan lagi (latihan)' }}
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" /></svg>
                        </button>
                    </form>
                @endif
            </div>

            @if ($isPeserta)
                <div class="rounded-2xl bg-white border border-slate-200 p-6">
                    <h2 class="text-sm font-semibold text-slate-900">Riwayat percobaan</h2>
                    @forelse ($finished as $attempt)
                        <a href="{{ route('tryout.result', $attempt) }}" class="mt-3 flex items-center justify-between gap-3 rounded-lg border border-slate-100 px-3 py-2.5 hover:border-navy-200 hover:bg-slate-50 transition">
                            <span class="min-w-0">
                                <span class="block text-sm font-semibold text-slate-900">Percobaan {{ $attempt->attempt_number }} · {{ $attempt->attemptTypeLabel() }}</span>
                                <span class="block text-xs text-slate-500">{{ $attempt->submitted_at?->locale('id')->translatedFormat('j M Y, H:i') }}</span>
                            </span>
                            <span class="text-right">
                                <span class="block font-bold tabular-nums text-slate-900">{{ $attempt->score }}</span>
                                @if ($attempt->is_passed !== null)
                                    <span class="block text-[10px] font-bold {{ $attempt->is_passed ? 'text-success-600' : 'text-danger-600' }}">{{ $attempt->is_passed ? 'Lolos' : 'Belum lolos' }}</span>
                                @endif
                            </span>
                        </a>
                    @empty
                        <p class="mt-2 text-sm text-slate-500">Belum ada percobaan.</p>
                    @endforelse
                </div>
            @endif
        </aside>
    </div>

</x-layouts.dashboard>
