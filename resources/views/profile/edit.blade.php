<x-layouts.dashboard active="profil" title="Profil">

    <x-dashboard.page-heading title="Profil" subtitle="Perbarui data akun dan identitas mahasiswa Anda." />

    <div class="max-w-3xl">
        <div class="rounded-2xl bg-white border border-slate-200 p-6 lg:p-8">
            @include('profile.partials.update-profile-information-form')
        </div>
    </div>

</x-layouts.dashboard>
