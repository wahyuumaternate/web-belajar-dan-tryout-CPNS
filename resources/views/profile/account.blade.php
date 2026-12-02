<x-layouts.dashboard active="akun" title="Pengaturan Akun">

    <x-dashboard.page-heading title="Pengaturan Akun" :subtitle="$user->isPeserta() ? 'Kelola profil, instansi incaran, dan akunmu.' : 'Kelola profil, kata sandi, dan keamanan akun.'" />

    <div class="max-w-3xl space-y-6">
        <div class="rounded-2xl bg-white border border-slate-200 p-6 lg:p-8">
            @include('profile.partials.update-profile-information-form')
        </div>

        @if ($user->isPeserta())
            @include('profile.partials.target-agencies-form')
        @else
            {{-- Peserta masuk lewat Google, jadi kata sandi hanya relevan untuk super admin. --}}
            <div class="rounded-2xl bg-white border border-slate-200 p-6 lg:p-8">
                @include('profile.partials.update-password-form')
            </div>
        @endif

        <div class="rounded-2xl bg-white border border-slate-200 p-6 lg:p-8">
            @include('profile.partials.delete-user-form')
        </div>
    </div>

</x-layouts.dashboard>
