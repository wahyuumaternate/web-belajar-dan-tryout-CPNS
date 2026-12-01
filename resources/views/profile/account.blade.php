<x-layouts.dashboard active="akun" title="Pengaturan Akun">

    <x-dashboard.page-heading title="Pengaturan Akun" subtitle="Ubah password dan kelola keamanan akun Anda." />

    <div class="max-w-3xl space-y-6">
        <div class="rounded-2xl bg-white border border-slate-200 p-6 lg:p-8">
            @include('profile.partials.update-password-form')
        </div>

        <div class="rounded-2xl bg-white border border-slate-200 p-6 lg:p-8">
            @include('profile.partials.delete-user-form')
        </div>
    </div>

</x-layouts.dashboard>
