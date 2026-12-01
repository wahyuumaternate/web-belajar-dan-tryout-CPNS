<x-layouts.dashboard active="mata-kuliah" title="Mata Kuliah">

    @if ($errors->has('course'))
        <div class="mb-5 rounded-xl border border-danger-600/20 bg-danger-50 px-4 py-3 text-sm text-danger-600" role="alert">{{ $errors->first('course') }}</div>
    @endif

    <x-dashboard.hero title="Mata Kuliah" subtitle="Setiap mata kuliah berisi section berurutan. Mahasiswa bergabung dengan kode pendaftaran dari dosen pengampu.">
        <x-slot:actions>
            @can('ekspor-laporan')
                <a href="{{ route('admin.reports.mahasiswa') }}" class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 whitespace-nowrap">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3" /></svg>
                    Excel
                </a>
                <a href="{{ route('admin.reports.mahasiswa.pdf') }}" class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 whitespace-nowrap">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3" /></svg>
                    PDF
                </a>
            @endcan
            @can('atur-mata-kuliah')
                <a href="{{ route('admin.courses.create') }}" class="inline-flex items-center gap-2 rounded-lg bg-[#1E3A8A] px-4 py-2.5 text-sm font-bold text-white transition hover:bg-navy-800 whitespace-nowrap">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" d="M12 5v14M5 12h14" /></svg>
                    Tambah Mata Kuliah
                </a>
            @endcan
        </x-slot:actions>
        <x-slot:stats>
            <x-dashboard.hero-stat label="Mata kuliah" :value="$totals['courses']" />
            <x-dashboard.hero-stat label="Dipublikasikan" :value="$totals['published']" :suffix="$totals['courses']" />
            <x-dashboard.hero-stat label="Mahasiswa terdaftar" :value="$totals['students']" />
        </x-slot:stats>
    </x-dashboard.hero>

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
        <x-dashboard.table-search :value="$search" placeholder="Cari nama atau kode mata kuliah..." />

        @if ($courses->isEmpty())
            @if ($search !== '')
                <x-dashboard.empty-state icon="search" title="Tidak ada mata kuliah yang cocok" :message="'Tidak ditemukan mata kuliah untuk pencarian “'.$search.'”.'">
                    <a href="{{ route('admin.courses.index') }}" class="text-sm font-semibold text-navy-700 hover:underline">Hapus pencarian</a>
                </x-dashboard.empty-state>
            @else
                <x-dashboard.empty-state icon="book" title="Belum ada mata kuliah" message="Mata kuliah yang kamu ampu akan tampil di sini. Admin prodi menambahkan mata kuliah dan dosen pengampunya." />
            @endif
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3.5">Mata kuliah</th>
                            <th class="px-5 py-3.5">Dosen pengampu</th>
                            <th class="px-5 py-3.5">Isi</th>
                            <th class="px-5 py-3.5">Kode pendaftaran</th>
                            <th class="px-5 py-3.5">Status</th>
                            <th class="px-5 py-3.5"><span class="sr-only">Aksi</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($courses as $course)
                            <tr class="transition-colors hover:bg-slate-50/70">
                                <td class="px-5 py-3.5">
                                    <a href="{{ route('admin.courses.show', $course) }}" class="group flex items-center gap-3">
                                        <span class="min-w-0">
                                            <span class="block font-semibold text-slate-900 group-hover:text-navy-700">{{ $course->name }}</span>
                                            <span class="block text-xs text-slate-400">{{ $course->code }}</span>
                                        </span>
                                    </a>
                                </td>
                                <td class="px-5 py-3.5">
                                    @if ($course->lecturers->isEmpty())
                                        <span class="text-xs text-slate-400">Belum ada pengampu</span>
                                    @else
                                        <div class="flex items-center gap-2">
                                            <div class="flex -space-x-2">
                                                @foreach ($course->lecturers->take(3) as $lecturer)
                                                    <span class="flex h-7 w-7 items-center justify-center rounded-full bg-sky-100 text-[10px] font-bold text-sky-700 ring-2 ring-white" title="{{ $lecturer->name }}">{{ \Illuminate\Support\Str::of($lecturer->name)->explode(' ')->take(2)->map(fn ($part) => mb_substr($part, 0, 1))->implode('') }}</span>
                                                @endforeach
                                            </div>
                                            <span class="max-w-40 truncate text-xs text-slate-600">{{ $course->lecturers->pluck('name')->join(', ') }}</span>
                                        </div>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5">
                                    <div class="flex flex-wrap gap-1.5 text-xs">
                                        <span class="rounded-md bg-slate-100 px-2 py-0.5 font-medium text-slate-600"><strong class="tabular-nums text-slate-900">{{ $course->sections_count }}</strong> section</span>
                                        <span class="rounded-md bg-slate-100 px-2 py-0.5 font-medium text-slate-600"><strong class="tabular-nums text-slate-900">{{ $course->students_count }}</strong> mahasiswa</span>
                                    </div>
                                </td>
                                <td class="px-5 py-3.5">
                                    <span class="inline-flex items-center gap-2"><span class="font-mono text-sm font-semibold tracking-widest text-slate-700">{{ $course->enrollment_code }}</span><x-copy-button :value="$course->enrollment_code" /></span>
                                </td>
                                <td class="px-5 py-3.5"><x-learning.status-badge :status="$course->status" /></td>
                                <td class="px-5 py-3.5">
                                    <x-dashboard.row-actions
                                        :edit-url="auth()->user()->can('kelola-materi') ? route('admin.courses.edit', $course) : null"
                                        edit-label="Pengaturan"
                                        :delete-action="auth()->user()->can('atur-mata-kuliah') ? route('admin.courses.destroy', $course) : null"
                                        delete-confirm="Mata kuliah ini akan dihapus permanen. Mata kuliah yang masih memiliki section tidak dapat dihapus."
                                        delete-title="Hapus mata kuliah?"
                                    >
                                        <x-icon-button :href="route('admin.courses.show', $course)" icon="layers" label="Section" />
                                        @canany(['kelola-materi', 'pantau-progres'])
                                            <x-icon-button :href="route('admin.courses.students', $course)" icon="users" label="Peserta" />
                                        @endcanany
                                    </x-dashboard.row-actions>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        @if ($courses->hasPages())
            <div class="border-t border-slate-200 px-5 py-4">{{ $courses->links() }}</div>
        @endif
    </div>

</x-layouts.dashboard>
