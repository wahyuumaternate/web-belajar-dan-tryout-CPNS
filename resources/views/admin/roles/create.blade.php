<x-layouts.dashboard active="role" title="Tambah Role">

    <x-dashboard.breadcrumb :items="['Role & hak akses' => route('admin.roles.index'), 'Tambah role' => null]" />
    <x-dashboard.page-heading title="Tambah Role" subtitle="Buat role baru dan tentukan hak aksesnya." />

    <form method="POST" action="{{ route('admin.roles.store') }}" class="max-w-4xl">
        @csrf
        @include('admin.roles._form')
    </form>

</x-layouts.dashboard>
