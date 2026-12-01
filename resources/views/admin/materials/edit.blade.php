<x-layouts.dashboard active="mata-kuliah" title="Ubah Materi">

    @php $section = $material->section; @endphp

    <x-dashboard.breadcrumb :items="['Mata kuliah' => route('admin.courses.index'), $section->course->name => route('admin.courses.show', $section->course), 'Section '.$section->sort_order => route('admin.sections.show', ['section' => $section, 'tab' => 'materi']), 'Ubah materi' => null]" />
    <x-dashboard.page-heading :title="'Ubah Materi: '.$material->title" subtitle="Alamat materi tidak berubah walau judul diubah." />

    <x-dashboard.form-card :action="route('admin.materi-belajar.update', $material)" method="PUT" files submit-label="Simpan Perubahan" :cancel-url="route('admin.sections.show', ['section' => $section, 'tab' => 'materi'])">
        @include('admin.materials._form')
        <x-slot:extra>
            <a href="{{ route('materi.show', $material) }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 text-sm font-semibold text-navy-700 hover:underline">
                Pratinjau
                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 0 0 3 8.25v10.5A2.25 2.25 0 0 0 5.25 21h10.5A2.25 2.25 0 0 0 18 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25" /></svg>
            </a>
        </x-slot:extra>
    </x-dashboard.form-card>

</x-layouts.dashboard>
