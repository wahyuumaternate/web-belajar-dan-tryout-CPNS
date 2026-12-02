<x-layouts.dashboard active="berita-admin" title="Ubah Berita">
    <x-dashboard.breadcrumb :items="['Berita & banner' => route('admin.announcements.index'), $announcement->title => null]" />
    <x-dashboard.page-heading :title="'Ubah: '.$announcement->title" />
    <x-dashboard.form-card :action="route('admin.announcements.update', $announcement)" method="PUT" submit-label="Simpan Perubahan" :cancel-url="route('admin.announcements.index')">
        @include('admin.announcements._form')
    </x-dashboard.form-card>
</x-layouts.dashboard>
