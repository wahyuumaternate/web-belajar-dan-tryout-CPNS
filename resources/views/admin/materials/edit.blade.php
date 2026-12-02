<x-layouts.dashboard active="materi-admin" title="Ubah Materi">

    <x-dashboard.breadcrumb :items="['Materi belajar' => route('admin.materi-belajar.index', ['category' => $material->category]), 'Ubah materi' => null]" />
    <x-dashboard.page-heading :title="'Ubah Materi: '.$material->title" subtitle="Alamat materi tidak berubah walau judul diubah." />

    <x-dashboard.form-card :action="route('admin.materi-belajar.update', $material)" method="PUT" files submit-label="Simpan Perubahan" :cancel-url="route('admin.materi-belajar.index', ['category' => $material->category])">
        @include('admin.materials._form')
        <x-slot:extra>
            <a href="{{ route('materi.show', $material) }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 text-sm font-semibold text-navy-700 hover:underline">Pratinjau</a>
        </x-slot:extra>
    </x-dashboard.form-card>

</x-layouts.dashboard>
