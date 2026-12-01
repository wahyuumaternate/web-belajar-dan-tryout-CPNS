<section class="space-y-4">
    <header>
        <h2 class="text-lg font-extrabold text-slate-900 tracking-tight">Hapus Akun</h2>
        <p class="mt-1 text-sm text-slate-500">
            Setelah akun dihapus, seluruh data terkait akan dihapus permanen. Unduh data yang ingin kamu simpan sebelum melanjutkan.
        </p>
    </header>

    <button
        type="button"
        x-data=""
        x-on:click.prevent="$dispatch('open-modal', 'confirm-user-deletion')"
        class="rounded-lg bg-danger-600 px-5 py-2.5 text-sm font-bold text-white hover:bg-red-700 transition"
    >
        Hapus Akun
    </button>

    <x-modal name="confirm-user-deletion" :show="$errors->userDeletion->isNotEmpty()" focusable>
        <form method="post" action="{{ route('profile.destroy') }}" class="p-6">
            @csrf
            @method('delete')

            <h2 class="text-lg font-extrabold text-slate-900 tracking-tight">
                Yakin ingin menghapus akun?
            </h2>

            <p class="mt-2 text-sm text-slate-500">
                Setelah akun dihapus, seluruh data terkait akan dihapus permanen. Masukkan kata sandi untuk konfirmasi.
            </p>

            <div class="mt-6">
                <label for="password" class="sr-only">Kata Sandi</label>
                <input
                    id="password"
                    name="password"
                    type="password"
                    placeholder="Kata sandi"
                    class="block w-full rounded-lg border px-4 py-2.5 text-slate-900 placeholder:text-slate-400 focus:outline-none focus:ring-2 @error('password', 'userDeletion') border-danger-600 focus:ring-danger-600/30 @else border-slate-300 focus:border-navy-500 focus:ring-navy-500/20 @enderror"
                >
                <x-input-error :messages="$errors->userDeletion->get('password')" class="mt-1.5" />
            </div>

            <div class="mt-6 flex justify-end gap-3">
                <button type="button" x-on:click="$dispatch('close')" class="rounded-lg border border-slate-300 px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50 transition bg-white">
                    Batal
                </button>

                <button type="submit" class="rounded-lg bg-danger-600 px-5 py-2.5 text-sm font-bold text-white hover:bg-red-700 transition">
                    Hapus Akun
                </button>
            </div>
        </form>
    </x-modal>
</section>
