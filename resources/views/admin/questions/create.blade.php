<x-layouts.dashboard active="bank-soal" title="Tambah Soal">

    <x-dashboard.breadcrumb :items="['Bank soal' => route('admin.questions.index'), 'Tambah soal' => null]" />
    <x-dashboard.page-heading title="Tambah Soal" subtitle="Tulis soal SKD lima pilihan beserta kunci atau poin TKP dan pembahasannya. Susun sendiri, jangan menyalin soal ujian resmi." />

    <x-dashboard.form-card :action="route('admin.questions.store')" files submit-label="Simpan Soal" :cancel-url="route('admin.questions.index')">
        @include('admin.questions._form')
    </x-dashboard.form-card>

</x-layouts.dashboard>
