<x-layouts.dashboard active="mata-kuliah" :title="'Edit '.$course->name">

    <x-dashboard.breadcrumb :items="['Mata kuliah' => route('admin.courses.index'), $course->name => route('admin.courses.show', $course), 'Pengaturan' => null]" />
    <x-dashboard.page-heading title="Pengaturan Mata Kuliah" :subtitle="$course->code.' · '.$course->name" />

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_22rem] items-start">
        <x-dashboard.form-card :action="route('admin.courses.update', $course)" method="PUT" width="" submit-label="Simpan Perubahan" :cancel-url="route('admin.courses.show', $course)">
            @include('admin.courses._form')
        </x-dashboard.form-card>

        <aside class="space-y-6">
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm shadow-slate-200/60">
                <p class="text-sm font-semibold text-slate-900">Kode pendaftaran</p>
                <p class="mt-3 rounded-xl border border-dashed border-navy-200 bg-navy-50/50 px-4 py-4 text-center font-mono text-2xl font-bold tracking-[0.3em] text-navy-800 select-all">{{ $course->enrollment_code }}</p>
                <x-copy-button :value="$course->enrollment_code" label="Salin kode" class="mt-2 w-full justify-center py-2 text-sm" />
                <p class="mt-3 text-xs text-slate-500">Bagikan kode ini kepada mahasiswa peserta kelas. Mahasiswa memasukkannya di menu <strong>Mata kuliah</strong>.</p>
                <form method="POST" action="{{ route('admin.courses.regenerate-code', $course) }}" class="mt-4" data-confirm="Kode lama langsung tidak berlaku. Mahasiswa yang sudah terdaftar tidak terpengaruh." data-confirm-title="Buat kode pendaftaran baru?" data-confirm-button="Ya, buat kode baru" data-confirm-tone="info">
                    @csrf
                    <button type="submit" class="w-full rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50 transition">Buat kode baru</button>
                </form>
            </div>

            <a href="{{ route('admin.courses.students', $course) }}" class="group flex items-center gap-3 rounded-2xl border border-slate-200 bg-white p-5 text-sm font-semibold text-slate-900 shadow-sm shadow-slate-200/60 transition hover:border-navy-200">
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-navy-50 text-navy-700 transition group-hover:bg-[#1E3A8A] group-hover:text-white">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z" /></svg>
                </span>
                <span class="flex-1">Peserta & progres</span>
                <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m9 5 7 7-7 7" /></svg>
            </a>
        </aside>
    </div>

</x-layouts.dashboard>
