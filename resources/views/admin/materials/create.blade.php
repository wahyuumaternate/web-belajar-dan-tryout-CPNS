<x-layouts.dashboard active="mata-kuliah" title="Tambah Materi">

    @php $backUrl = $defaultSection ? route('admin.sections.show', ['section' => $defaultSection, 'tab' => 'materi']) : route('admin.courses.index'); @endphp

    @if ($defaultSection)
        <x-dashboard.breadcrumb :items="['Mata kuliah' => route('admin.courses.index'), $defaultSection->course->name => route('admin.courses.show', $defaultSection->course), 'Section '.$defaultSection->sort_order => $backUrl, 'Tambah materi' => null]" />
    @endif
    <x-dashboard.page-heading title="Tambah Materi" subtitle="Teks, PDF, presentasi PPTX, video, gambar, atau tautan dalam sebuah section." />

    <x-dashboard.form-card :action="route('admin.materi-belajar.store')" files submit-label="Simpan Materi" :cancel-url="$backUrl">
        @include('admin.materials._form')
    </x-dashboard.form-card>

</x-layouts.dashboard>
