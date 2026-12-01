<x-layouts.dashboard active="role" title="Edit Role">

    <x-dashboard.breadcrumb :items="['Role & hak akses' => route('admin.roles.index'), $role->name => null]" />
    <x-dashboard.page-heading :title="'Edit Role: '.$role->name" subtitle="Ubah hak akses role ini. Perubahan langsung berlaku bagi semua pengguna dengan role ini." />

    <form method="POST" action="{{ route('admin.roles.update', $role) }}" class="max-w-4xl">
        @csrf
        @method('PUT')
        @include('admin.roles._form')
    </form>

</x-layouts.dashboard>
