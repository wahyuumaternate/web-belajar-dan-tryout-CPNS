<x-layouts.dashboard active="dashboard" title="Dashboard">

    <x-dashboard.greeting subtitle="Susun section, materi, dan bank soal, lalu pantau hasil kuis mahasiswa.">
        @can('kelola-materi')
            <x-slot:actions>
                <a href="{{ route('admin.sections.create') }}" class="inline-flex items-center justify-center rounded-lg bg-white text-navy-800 hover:bg-navy-50 px-4 py-2.5 text-xs font-bold transition">Section baru</a>
                @can('kelola-bank-soal')
                    <a href="{{ route('admin.questions.create') }}" class="inline-flex items-center justify-center rounded-lg bg-white/10 text-white ring-1 ring-white/20 hover:bg-white/20 px-4 py-2.5 text-xs font-bold transition">Tambah soal</a>
                @endcan
            </x-slot:actions>
        @endcan
    </x-dashboard.greeting>

    <x-learning.quiz-warnings :quizzes="$unpublishableQuizzes" />

    <div class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-dashboard.stat label="Section" :value="$contentStats['sections']" :caption="$contentStats['sections_published'].' dipublikasikan'" />
        <x-dashboard.stat label="Materi" :value="$contentStats['materials']" :caption="$contentStats['materials_published'].' dipublikasikan'" />
        <x-dashboard.stat label="Bank soal" :value="$contentStats['questions']" :caption="$contentStats['questions_ready'].' soal siap'" />
        <x-dashboard.stat label="Kuis aktif" :value="$contentStats['quizzes_published']" caption="Kuis dipublikasikan" />
    </div>

    @can('pantau-progres')
        <div class="mt-6 grid gap-6 lg:grid-cols-[minmax(0,1fr)_22rem]">
            <x-dashboard.card title="Rekap kuis per section" :link="route('admin.courses.index')" link-label="Mata kuliah">
                <x-learning.section-recap-table :recap="$sectionRecap" link-to-monitoring />
            </x-dashboard.card>

            <x-dashboard.card title="Kuis terbaru dikirim">
                @forelse ($recentAttempts as $attempt)
                    <a href="{{ route('kuis.result', $attempt) }}" class="flex items-center justify-between gap-3 {{ $loop->first ? '' : 'mt-4 pt-4 border-t border-slate-100' }}">
                        <span class="min-w-0">
                            <span class="block truncate text-sm font-semibold text-slate-900">{{ $attempt->user->name }}</span>
                            <span class="block truncate text-xs text-slate-500">{{ $attempt->quiz->section->title }} · {{ $attempt->submitted_at?->locale('id')->diffForHumans() }}</span>
                        </span>
                        <span class="shrink-0 text-right">
                            <span class="block font-bold tabular-nums text-slate-900">{{ number_format($attempt->score, 1) }}</span>
                            <x-learning.status-badge :status="$attempt->is_passed ? 'lulus' : 'belum-lulus'" class="!text-[10px]" />
                        </span>
                    </a>
                @empty
                    <p class="text-sm text-slate-500">Belum ada kuis yang dikirim mahasiswa.</p>
                @endforelse
            </x-dashboard.card>
        </div>
    @endcan

</x-layouts.dashboard>
