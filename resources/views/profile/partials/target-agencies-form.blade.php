    <div class="rounded-2xl bg-white border border-slate-200 p-6 lg:p-8">
        <h2 class="text-lg font-bold text-slate-900">Instansi incaran</h2>
        <p class="mt-1 text-sm text-slate-500">Pilih hingga {{ \App\Models\User::MAX_TARGET_AGENCIES }} instansi. Dipakai untuk leaderboard dan perbandingan nilai per instansi.</p>
        <form method="POST" action="{{ route('instansi.targets') }}" class="mt-5" x-data="{ selected: @js(array_map('strval', $targetIds)) }">
            @csrf
            @method('PUT')
            <div class="grid gap-2 sm:grid-cols-2 max-h-72 overflow-y-auto">
                @forelse ($agencies as $agency)
                    <label class="flex items-center gap-2.5 rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-700">
                        <input type="checkbox" name="agencies[]" value="{{ $agency->id }}" x-model="selected" :disabled="selected.length >= {{ \App\Models\User::MAX_TARGET_AGENCIES }} && ! selected.includes('{{ $agency->id }}')" class="rounded border-slate-300 text-navy-700">
                        {{ $agency->name }}
                    </label>
                @empty
                    <p class="text-sm text-slate-500">Admin belum menambahkan instansi.</p>
                @endforelse
            </div>
            <x-input-error class="mt-2" :messages="$errors->get('agencies')" />
            <button type="submit" class="mt-4 rounded-lg bg-[#1E3A8A] px-5 py-2.5 text-sm font-bold text-white hover:bg-navy-800">Simpan instansi incaran</button>
        </form>
    </div>
