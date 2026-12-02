<x-layouts.dashboard active="pengguna" title="Edit Pengguna">

    <x-dashboard.breadcrumb :items="['Pengguna' => route('admin.users.index'), $user->name => null]" />
    <x-dashboard.page-heading :title="'Edit Pengguna: '.$user->name" subtitle="Ubah data akun, peran, status, atau reset password. NIK dan tanggal lahir hanya diisi peserta sendiri." />

    <form method="POST" action="{{ route('admin.users.update', $user) }}" class="max-w-3xl">
        @csrf
        @method('PUT')
        @include('admin.users._form')
    </form>

</x-layouts.dashboard>
