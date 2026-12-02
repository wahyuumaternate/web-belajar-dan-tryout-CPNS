<x-layouts.dashboard active="berita-admin" title="Tulis Berita">
    <x-dashboard.breadcrumb :items="['Berita & banner' => route('admin.announcements.index'), 'Tulis' => null]" />
    <x-dashboard.page-heading title="Tulis Berita" subtitle="Pengumuman jadwal CPNS atau informasi untuk peserta." />
    <x-dashboard.form-card :action="route('admin.announcements.store')" submit-label="Simpan" :cancel-url="route('admin.announcements.index')">
        @include('admin.announcements._form')
    </x-dashboard.form-card>
</x-layouts.dashboard>
