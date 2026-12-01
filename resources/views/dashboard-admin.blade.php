<x-layouts.dashboard active="dashboard" title="Dashboard">

    <x-dashboard.greeting subtitle="Kelola pengguna, konten pembelajaran, dan pantau aktivitas belajar prodi.">
        <x-slot:actions>
            <a href="{{ route('admin.reports.mahasiswa') }}" class="inline-flex items-center justify-center rounded-lg bg-white text-navy-800 hover:bg-navy-50 px-4 py-2.5 text-xs font-bold transition">Ekspor Excel</a>
            <a href="{{ route('admin.reports.mahasiswa.pdf') }}" class="inline-flex items-center justify-center rounded-lg bg-white/10 text-white ring-1 ring-white/20 hover:bg-white/20 px-4 py-2.5 text-xs font-bold transition">Ekspor PDF</a>
        </x-slot:actions>
    </x-dashboard.greeting>

    <x-dashboard.banner :title="$contentStats['quizzes_published'].' kuis section sedang aktif.'" badge="Admin" tone="info">
        {{ $mahasiswaBaruBulanIni }} mahasiswa baru mendaftar bulan ini; {{ $percobaanMingguIni }} kuis dikirim minggu ini.
    </x-dashboard.banner>

    <x-learning.quiz-warnings :quizzes="$unpublishableQuizzes" />

    <div class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-dashboard.stat label="Mahasiswa" :value="$totalMahasiswa" :caption="$mahasiswaAktif.' akun aktif'" />
        <x-dashboard.stat label="Pengguna staf" :value="$totalStaf" caption="Dosen, admin, kaprodi" />
        <x-dashboard.stat label="Section" :value="$contentStats['sections']" :caption="$contentStats['sections_published'].' dipublikasikan · '.$contentStats['materials_published'].' materi'" />
        <x-dashboard.stat label="Bank soal" :value="$contentStats['questions']" :caption="$contentStats['questions_ready'].' soal siap'" />
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-[minmax(0,1fr)_22rem]">
        <div class="space-y-6 min-w-0">
            <x-dashboard.activity-chart :data="$activity" />

            <x-dashboard.card title="Rekap kuis per section" :link="route('admin.courses.index')" link-label="Mata kuliah">
                <x-learning.section-recap-table :recap="$sectionRecap" link-to-monitoring />
            </x-dashboard.card>
        </div>

        <x-dashboard.card title="Mahasiswa terbaru" :link="route('admin.mahasiswa.index')">
            @forelse ($recentMahasiswa as $mahasiswa)
                <div class="flex items-center gap-3 {{ $loop->first ? '' : 'mt-4 pt-4 border-t border-slate-100' }}">
                    <span class="flex items-center justify-center w-9 h-9 shrink-0 rounded-full bg-navy-50 text-xs font-semibold text-navy-700 border border-slate-200">{{ strtoupper(substr($mahasiswa->name, 0, 1)) }}</span>
                    <div class="min-w-0">
                        <a href="{{ route('admin.monitoring.student', $mahasiswa) }}" class="block truncate text-sm font-semibold text-slate-900 hover:text-navy-700">{{ $mahasiswa->name }}</a>
                        <p class="truncate text-xs text-slate-500">{{ $mahasiswa->nim ?? $mahasiswa->email }} · {{ $mahasiswa->created_at?->locale('id')->diffForHumans() }}</p>
                    </div>
                </div>
            @empty
                <p class="text-sm text-slate-500">Belum ada mahasiswa terdaftar.</p>
            @endforelse
        </x-dashboard.card>
    </div>

</x-layouts.dashboard>
