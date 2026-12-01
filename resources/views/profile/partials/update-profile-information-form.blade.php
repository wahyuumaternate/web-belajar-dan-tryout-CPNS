@php
    $isMahasiswa = $user->isMahasiswa();
@endphp

<section>
    <header>
        <h2 class="text-lg font-extrabold text-slate-900 tracking-tight">Informasi Profil</h2>
        <p class="mt-1 text-sm text-slate-500">{{ $isMahasiswa ? 'Perbarui foto, NIM, dan data kontak kamu.' : 'Perbarui foto dan data akun kamu.' }}</p>
        <p class="mt-1 text-xs text-slate-500">Kolom bertanda <span class="text-danger-600">*</span> wajib diisi.</p>
    </header>

    <form id="send-verification" method="post" action="{{ route('verification.send') }}">
        @csrf
    </form>

    <form method="post" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="mt-6 space-y-5">
        @csrf
        @method('patch')

        <div
            x-data="{ preview: null }"
            x-on:change="if ($event.target.type === 'file') preview = $event.target.files.length ? URL.createObjectURL($event.target.files[0]) : null"
            class="flex items-center gap-4"
        >
            <span class="w-16 h-16 rounded-full overflow-hidden bg-slate-100 shrink-0 flex items-center justify-center text-slate-400 font-bold text-xl">
                <template x-if="preview">
                    <img :src="preview" alt="Pratinjau foto profil" class="w-full h-full object-cover">
                </template>
                <template x-if="! preview">
                    @if ($user->photoUrl())
                        <img src="{{ $user->photoUrl() }}" alt="Foto profil {{ $user->name }}" class="w-full h-full object-cover">
                    @else
                        <span>{{ strtoupper(substr($user->name, 0, 1)) }}</span>
                    @endif
                </template>
            </span>
            <div class="flex-1 min-w-0">
                <label for="photo" class="block text-sm font-semibold text-slate-700 mb-1.5">Foto Profil</label>
                <x-file-input id="photo" name="photo" accept="image/*" hint="JPG atau PNG, maksimal 2 MB." />
                <x-input-error class="mt-1.5" :messages="$errors->get('photo')" />
            </div>
        </div>

        <div>
            <label for="name" class="block text-sm font-semibold text-slate-700 mb-1.5">Nama Lengkap <span class="text-danger-600" aria-hidden="true">*</span></label>
            <input
                id="name"
                name="name"
                type="text"
                value="{{ old('name', $user->name) }}"
                required
                autofocus
                autocomplete="name"
                class="block w-full rounded-lg border px-4 py-2.5 text-slate-900 placeholder:text-slate-400 focus:outline-none focus:ring-2 @error('name') border-danger-600 focus:ring-danger-600/30 @else border-slate-300 focus:border-navy-500 focus:ring-navy-500/20 @enderror"
            >
            <x-input-error class="mt-1.5" :messages="$errors->get('name')" />
        </div>

        <div>
            <label for="email" class="block text-sm font-semibold text-slate-700 mb-1.5">Email <span class="text-danger-600" aria-hidden="true">*</span></label>
            <input
                id="email"
                name="email"
                type="email"
                value="{{ old('email', $user->email) }}"
                required
                autocomplete="username"
                class="block w-full rounded-lg border px-4 py-2.5 text-slate-900 placeholder:text-slate-400 focus:outline-none focus:ring-2 @error('email') border-danger-600 focus:ring-danger-600/30 @else border-slate-300 focus:border-navy-500 focus:ring-navy-500/20 @enderror"
            >
            <x-input-error class="mt-1.5" :messages="$errors->get('email')" />

            @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
                <div class="mt-2 rounded-lg bg-amber-50 px-3.5 py-2.5 text-xs text-amber-700">
                    Email kamu belum diverifikasi.
                    <button form="send-verification" class="font-semibold underline">
                        Kirim ulang tautan verifikasi.
                    </button>

                    @if (session('status') === 'verification-link-sent')
                        <p class="mt-1 font-semibold text-success-600">
                            Tautan verifikasi baru telah dikirim ke email kamu.
                        </p>
                    @endif
                </div>
            @endif
        </div>

        <div class="grid sm:grid-cols-2 gap-4">
            <div>
                <label for="nim" class="block text-sm font-semibold text-slate-700 mb-1.5">NIM @if ($isMahasiswa)<span class="text-danger-600" aria-hidden="true">*</span>@endif</label>
                <input
                    id="nim"
                    name="nim"
                    type="text"
                    value="{{ old('nim', $user->nim) }}"
                    inputmode="numeric"
                    maxlength="20"
                    @if ($isMahasiswa) required @endif
                    placeholder="Nomor Induk Mahasiswa"
                    class="block w-full rounded-lg border px-4 py-2.5 text-slate-900 placeholder:text-slate-400 focus:outline-none focus:ring-2 @error('nim') border-danger-600 focus:ring-danger-600/30 @else border-slate-300 focus:border-navy-500 focus:ring-navy-500/20 @enderror"
                >
                <x-input-error class="mt-1.5" :messages="$errors->get('nim')" />
            </div>
            <div>
                <label for="whatsapp" class="block text-sm font-semibold text-slate-700 mb-1.5">Nomor WhatsApp</label>
                <input
                    id="whatsapp"
                    name="whatsapp"
                    type="tel"
                    value="{{ old('whatsapp', $user->whatsapp) }}"
                    placeholder="08xxxxxxxxxx"
                    class="block w-full rounded-lg border px-4 py-2.5 text-slate-900 placeholder:text-slate-400 focus:outline-none focus:ring-2 @error('whatsapp') border-danger-600 focus:ring-danger-600/30 @else border-slate-300 focus:border-navy-500 focus:ring-navy-500/20 @enderror"
                >
                <x-input-error class="mt-1.5" :messages="$errors->get('whatsapp')" />
            </div>
        </div>

        <div class="flex items-center gap-4">
            <button type="submit" class="rounded-lg bg-[#1E3A8A] text-white hover:bg-navy-800 px-5 py-2.5 text-sm font-bold transition">
                Simpan
            </button>

            @if (session('status') === 'profile-updated')
                <p
                    x-data="{ show: true }"
                    x-show="show"
                    x-transition
                    x-init="setTimeout(() => show = false, 2000)"
                    class="text-sm font-medium text-success-600"
                >Tersimpan.</p>
            @endif
        </div>
    </form>
</section>
