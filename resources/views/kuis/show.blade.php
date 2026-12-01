<x-layouts.dashboard active="belajar" :title="$quiz->title">

    @php $isMahasiswa = auth()->user()->isMahasiswa(); @endphp

    <nav class="mb-4 flex flex-wrap items-center gap-1.5 text-sm text-slate-500" aria-label="Breadcrumb">
        <a href="{{ route('belajar.index') }}" class="transition hover:text-navy-700">Mata kuliah</a>
        <svg class="h-3.5 w-3.5 shrink-0 text-slate-300" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m9 5 7 7-7 7" /></svg>
        <a href="{{ route('belajar.course', $section->course) }}" class="transition hover:text-navy-700">{{ $section->course->name }}</a>
        <svg class="h-3.5 w-3.5 shrink-0 text-slate-300" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m9 5 7 7-7 7" /></svg>
        <a href="{{ route('belajar.show', $section) }}" class="transition hover:text-navy-700">{{ $section->title }}</a>
        <svg class="h-3.5 w-3.5 shrink-0 text-slate-300" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m9 5 7 7-7 7" /></svg>
        <span class="font-medium text-slate-700" aria-current="page">Kuis</span>
    </nav>

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_22rem]">
        <section class="rounded-2xl bg-white border border-slate-200 p-6 lg:p-8">
            <p class="text-xs font-semibold uppercase tracking-wide text-navy-700">Kuis akhir section {{ $section->sort_order }}</p>
            <h1 class="mt-2 text-2xl lg:text-3xl font-extrabold tracking-tight text-slate-900">{{ $quiz->title }}</h1>
            @if ($quiz->description)
                <p class="mt-2 text-sm text-slate-500">{{ $quiz->description }}</p>
            @endif

            <dl class="mt-6 grid grid-cols-2 sm:grid-cols-4 gap-3">
                <div class="rounded-xl bg-slate-50 px-4 py-3"><dt class="text-[11px] font-medium uppercase tracking-wide text-slate-500">Jumlah soal</dt><dd class="mt-1 text-xl font-bold text-slate-900">{{ $quiz->question_count }}</dd></div>
                <div class="rounded-xl bg-slate-50 px-4 py-3"><dt class="text-[11px] font-medium uppercase tracking-wide text-slate-500">Durasi</dt><dd class="mt-1 text-xl font-bold text-slate-900">{{ $quiz->duration_minutes }} <span class="text-sm font-medium text-slate-500">menit</span></dd></div>
                <div class="rounded-xl bg-slate-50 px-4 py-3"><dt class="text-[11px] font-medium uppercase tracking-wide text-slate-500">Nilai lulus</dt><dd class="mt-1 text-xl font-bold text-slate-900">≥ {{ $quiz->passing_score }}</dd></div>
                <div class="rounded-xl bg-slate-50 px-4 py-3"><dt class="text-[11px] font-medium uppercase tracking-wide text-slate-500">Percobaan</dt><dd class="mt-1 text-xl font-bold text-slate-900">{{ $quiz->hasUnlimitedAttempts() ? 'Tanpa batas' : $quiz->max_attempts.'x' }}</dd></div>
            </dl>

            <h2 class="mt-8 text-sm font-semibold text-slate-900">Ketentuan</h2>
            <ul class="mt-3 space-y-2 text-sm text-slate-600 list-disc pl-5">
                <li>Kuis terbuka setelah <strong>semua materi</strong> di section ini ditandai selesai.</li>
                <li>Soal diambil acak dari bank soal section ini; urutan soal dan pilihan diacak di setiap percobaan.</li>
                <li>Waktu <strong>mulai berjalan saat kamu menekan Masuk layar penuh &amp; mulai</strong> di halaman berikutnya, dan mengikuti jam server.</li>
                <li>Kuis <strong>wajib dikerjakan dalam layar penuh</strong>. Keluar layar penuh, pindah tab/aplikasi, memuat ulang atau membuka kembali halaman, dan menekan tombol kembali masing-masing dihitung <strong>1 peringatan</strong>.</li>
                <li>Setelah {{ \App\Models\QuizAttempt::MAX_VIOLATION_WARNINGS }} peringatan, pelanggaran berikutnya membuat kuis <strong>dikirim dan dinilai otomatis</strong>. Berada di luar halaman kuis lebih dari {{ \App\Models\QuizAttempt::MAX_AWAY_SECONDS }} detik juga langsung mengirim kuis.</li>
                <li>Jawaban tersimpan otomatis; jawaban yang sudah tersimpan tidak hilang walau terjadi pelanggaran, dan waktu tetap berjalan.</li>
                <li>Saat waktu habis, jawaban yang sudah tersimpan dikirim otomatis. Soal yang tidak dijawab dihitung salah.</li>
                <li>Nilai = jumlah jawaban benar ÷ jumlah soal × 100. <strong>Lulus</strong> bila nilai ≥ {{ $quiz->passing_score }}; satu percobaan lulus menuntaskan section.</li>
                <li>
                    {{ $quiz->hasUnlimitedAttempts() ? 'Kuis boleh dikerjakan ulang tanpa batas' : 'Kuis boleh dikerjakan hingga '.$quiz->max_attempts.'x' }},
                    termasuk setelah lulus, dengan jeda {{ \App\Models\QuizAttempt::RETRY_COOLDOWN_MINUTES }} menit antar percobaan. Nilai yang dicatat untuk section adalah <strong>nilai tertinggi</strong>.
                </li>
                <li>
                    @if ($quiz->show_discussion)
                        Kunci jawaban dan pembahasan tampil setelah kamu <strong>lulus</strong> kuis ini atau jatah percobaanmu habis; sebelum itu kamu melihat nilai dan jumlah jawaban benar.
                    @else
                        Setelah dikirim kamu hanya melihat nilai dan jumlah jawaban benar; tinjauan per soal, kunci jawaban, dan pembahasan tidak ditampilkan untuk kuis ini.
                    @endif
                </li>
            </ul>
        </section>

        <aside class="space-y-6">
            <div class="rounded-2xl bg-white border border-slate-200 p-6">
                @if (! $isMahasiswa)
                    <p class="text-sm text-slate-500">Hanya mahasiswa yang dapat mengerjakan kuis. Halaman ini ditampilkan sebagai pratinjau.</p>
                @elseif ($ongoing)
                    <p class="text-sm font-semibold text-slate-900">Kamu punya percobaan yang sedang berlangsung.</p>
                    <p class="mt-1 text-xs text-slate-500">
                        @if ($ongoing->hasBegun())
                            Batas waktu: {{ $ongoing->deadlineAt()->locale('id')->translatedFormat('j M Y, H:i') }}
                        @else
                            Waktu belum berjalan; dimulai saat kamu masuk layar penuh.
                        @endif
                    </p>
                    <a href="{{ route('kuis.attempt', $ongoing) }}" class="mt-4 flex w-full items-center justify-center rounded-lg bg-[#1E3A8A] text-white hover:bg-navy-800 px-4 py-3 text-sm font-bold transition">Lanjutkan kuis</a>
                @elseif (! $progress?->isQuizUnlocked())
                    <p class="text-sm font-semibold text-slate-900">Kuis masih terkunci</p>
                    <p class="mt-1 text-sm text-slate-500">Tandai semua materi di section ini sebagai selesai untuk membuka kuis.</p>
                    <p class="mt-3 text-xs text-slate-500">{{ $progress?->completedMaterials() ?? 0 }} dari {{ $progress?->totalMaterials ?? 0 }} materi selesai</p>
                    <x-learning.progress-bar :percent="$progress && $progress->totalMaterials ? $progress->completedMaterials() / $progress->totalMaterials * 100 : 0" class="mt-2" />
                    <a href="{{ route('belajar.show', $section) }}" class="mt-4 flex w-full items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50 transition">Kembali ke materi</a>
                @elseif ($remainingAttempts === 0)
                    <p class="text-sm font-semibold text-slate-900">Batas percobaan tercapai</p>
                    <p class="mt-1 text-sm text-slate-500">Kamu sudah menggunakan seluruh {{ $quiz->max_attempts }}x percobaan untuk kuis ini.</p>
                @elseif ($retryAvailableAt)
                    <p class="text-sm font-semibold text-slate-900">Jeda antar percobaan</p>
                    <p class="mt-1 text-sm text-slate-500">Kamu dapat mengerjakan ulang kuis ini mulai pukul <strong class="text-slate-900">{{ $retryAvailableAt->format('H:i') }}</strong>. Gunakan waktu ini untuk mengulang materi.</p>
                    <a href="{{ route('belajar.show', $section) }}" class="mt-4 flex w-full items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50 transition">Kembali ke materi</a>
                @else
                    @if ($progress->hasPassedQuiz)
                        <p class="mb-3 rounded-lg bg-success-50 px-3 py-2 text-sm text-success-600">Kamu sudah lulus kuis ini. Mengerjakan ulang tidak menurunkan nilai terbaikmu.</p>
                    @endif
                    <p class="text-sm text-slate-500">
                        @if ($remainingAttempts === null)
                            Kamu dapat mengerjakan kuis ini berkali-kali.
                        @else
                            Sisa percobaan: <strong class="text-slate-900">{{ $remainingAttempts }}</strong>
                        @endif
                    </p>
                    <form method="POST" action="{{ route('kuis.start', $section) }}" class="mt-4">
                        @csrf
                        <button type="submit" class="flex w-full items-center justify-center gap-2 rounded-lg bg-[#1E3A8A] text-white hover:bg-navy-800 px-4 py-3 text-sm font-bold transition">
                            {{ $history->isEmpty() ? 'Mulai kuis' : 'Kerjakan ulang' }}
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" /></svg>
                        </button>
                    </form>
                @endif
            </div>

            @if ($isMahasiswa)
                <div class="rounded-2xl bg-white border border-slate-200 p-6">
                    <h2 class="text-sm font-semibold text-slate-900">Riwayat percobaan</h2>
                    @php $finished = $history->where('status', 'selesai'); @endphp
                    @forelse ($finished as $attempt)
                        <a href="{{ route('kuis.result', $attempt) }}" class="mt-3 flex items-center justify-between gap-3 rounded-lg border border-slate-100 px-3 py-2.5 hover:border-navy-200 hover:bg-slate-50 transition">
                            <span class="min-w-0">
                                <span class="block text-sm font-semibold text-slate-900">Percobaan {{ $attempt->attempt_number }}</span>
                                <span class="block text-xs text-slate-500">{{ $attempt->submitted_at?->locale('id')->translatedFormat('j M Y, H:i') }}</span>
                            </span>
                            <span class="text-right">
                                <span class="block font-bold tabular-nums text-slate-900">{{ number_format($attempt->score, 1) }}</span>
                                <x-learning.status-badge :status="$attempt->is_passed ? 'lulus' : 'belum-lulus'" class="!text-[10px]" />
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
