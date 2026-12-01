<x-layouts.dashboard :active="$user->isMahasiswa() ? 'mahasiswa' : 'pengguna'" title="Edit Pengguna">

    <x-dashboard.breadcrumb :items="[($user->isMahasiswa() ? 'Mahasiswa' : 'Pengguna staf') => ($user->isMahasiswa() ? route('admin.mahasiswa.index') : route('admin.users.index')), $user->name => null]" />
    <x-dashboard.page-heading :title="'Edit Pengguna: '.$user->name" subtitle="Ubah data akun, role, status, atau reset password." />

    <form method="POST" action="{{ route('admin.users.update', $user) }}" class="max-w-3xl">
        @csrf
        @method('PUT')
        @include('admin.users._form')
    </form>

</x-layouts.dashboard>
