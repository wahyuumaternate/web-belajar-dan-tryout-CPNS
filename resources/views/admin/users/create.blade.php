<x-layouts.dashboard active="pengguna" title="Tambah Pengguna">

    <x-dashboard.breadcrumb :items="['Pengguna' => route('admin.users.index'), 'Tambah' => null]" />
    <x-dashboard.page-heading title="Tambah Pengguna" subtitle="Buat akun peserta atau super admin secara langsung, tanpa menunggu pendaftaran." />

    <form method="POST" action="{{ route('admin.users.store') }}" class="max-w-3xl">
        @csrf
        @include('admin.users._form')
    </form>

</x-layouts.dashboard>
