<x-layouts.dashboard active="dashboard" title="Dashboard">

    <x-dashboard.greeting subtitle="Statistik belajar mahasiswa Prodi Informatika (data agregat, hanya-baca).">
        @can('ekspor-laporan')
            <x-slot:actions>
                <a href="{{ route('admin.reports.mahasiswa') }}" class="inline-flex items-center justify-center rounded-lg bg-white text-navy-800 hover:bg-navy-50 px-4 py-2.5 text-xs font-bold transition">Ekspor Excel</a>
                <a href="{{ route('admin.reports.mahasiswa.pdf') }}" class="inline-flex items-center justify-center rounded-lg bg-white/10 text-white ring-1 ring-white/20 hover:bg-white/20 px-4 py-2.5 text-xs font-bold transition">Ekspor PDF</a>
            </x-slot:actions>
        @endcan
    </x-dashboard.greeting>

    <div class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-dashboard.stat label="Mahasiswa aktif" :value="$mahasiswaAktif" caption="Akun berstatus aktif" />
        <x-dashboard.stat label="Rata-rata progres" :value="$rataRataProgres.'%'" caption="Materi selesai + kuis lulus" />
        <x-dashboard.stat label="Tingkat kelulusan kuis" :value="$tingkatKelulusan !== null ? number_format($tingkatKelulusan, 1).'%' : '—'" caption="Mahasiswa lulus ÷ peserta kuis" />
        <x-dashboard.stat label="Rata-rata nilai kuis" :value="$rataRataNilai !== null ? number_format($rataRataNilai, 1) : '—'" caption="Rata-rata nilai terbaik per section" />
    </div>

    <div class="mt-6 space-y-6">
        <x-dashboard.card title="Kelulusan & nilai per section">
            <x-learning.section-recap-table :recap="$sectionRecap" />
        </x-dashboard.card>

        <x-dashboard.activity-chart :data="$activity" />
    </div>

</x-layouts.dashboard>
