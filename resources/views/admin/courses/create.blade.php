<x-layouts.dashboard active="mata-kuliah" title="Tambah Mata Kuliah">

    <x-dashboard.breadcrumb :items="['Mata kuliah' => route('admin.courses.index'), 'Tambah mata kuliah' => null]" />
    <x-dashboard.page-heading title="Tambah Mata Kuliah" subtitle="Kode pendaftaran dibuat otomatis setelah mata kuliah disimpan." />

    <x-dashboard.form-card :action="route('admin.courses.store')" submit-label="Simpan Mata Kuliah" :cancel-url="route('admin.courses.index')">
        @include('admin.courses._form')
    </x-dashboard.form-card>

</x-layouts.dashboard>
