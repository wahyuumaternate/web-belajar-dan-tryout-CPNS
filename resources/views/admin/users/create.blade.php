<x-layouts.dashboard :active="$defaultRole === 'mahasiswa' ? 'mahasiswa' : 'pengguna'" :title="$defaultRole === 'mahasiswa' ? 'Tambah Mahasiswa' : 'Tambah Pengguna'">

    <x-dashboard.breadcrumb :items="[($defaultRole === 'mahasiswa' ? 'Mahasiswa' : 'Pengguna staf') => ($defaultRole === 'mahasiswa' ? route('admin.mahasiswa.index') : route('admin.users.index')), 'Tambah' => null]" />
    <x-dashboard.page-heading :title="$defaultRole === 'mahasiswa' ? 'Tambah Mahasiswa' : 'Tambah Pengguna'" subtitle="Buat akun baru dan tentukan role-nya." />

    <form method="POST" action="{{ route('admin.users.store') }}" class="max-w-3xl">
        @csrf
        @include('admin.users._form')
    </form>

</x-layouts.dashboard>
