<x-layouts.dashboard active="materi-admin" title="Tambah Materi">

    <x-dashboard.breadcrumb :items="['Materi belajar' => route('admin.materi-belajar.index'), 'Tambah materi' => null]" />
    <x-dashboard.page-heading title="Tambah Materi" subtitle="Artikel, PDF, presentasi, video, gambar, atau tautan untuk satu subkategori SKD." />

    <x-dashboard.form-card :action="route('admin.materi-belajar.store')" files submit-label="Simpan Materi" :cancel-url="route('admin.materi-belajar.index')">
        @include('admin.materials._form')
    </x-dashboard.form-card>

</x-layouts.dashboard>
