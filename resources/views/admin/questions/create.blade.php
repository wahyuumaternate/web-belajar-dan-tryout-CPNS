<x-layouts.dashboard active="mata-kuliah" title="Tambah Soal">

    @php $backUrl = $defaultSection ? route('admin.sections.show', ['section' => $defaultSection, 'tab' => 'soal']) : route('admin.courses.index'); @endphp

    @if ($defaultSection)
        <x-dashboard.breadcrumb :items="['Mata kuliah' => route('admin.courses.index'), $defaultSection->course->name => route('admin.courses.show', $defaultSection->course), 'Section '.$defaultSection->sort_order => $backUrl, 'Tambah soal' => null]" />
    @endif
    <x-dashboard.page-heading title="Tambah Soal" subtitle="Tulis soal pilihan ganda beserta kunci jawaban dan pembahasannya." />

    <x-dashboard.form-card :action="route('admin.questions.store')" files submit-label="Simpan Soal" :cancel-url="$backUrl">
        @include('admin.questions._form')
    </x-dashboard.form-card>

</x-layouts.dashboard>
