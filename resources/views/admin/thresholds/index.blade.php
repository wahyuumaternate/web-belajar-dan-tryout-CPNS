@use('App\Support\Skd')
<x-layouts.dashboard active="ambang-batas" title="Ambang Batas SKD">

    @php
        $fieldClass = 'block w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-navy-500/20 focus:border-navy-500';
        $questionCounts = Skd::STANDARD_COMPOSITION;
        $tones = [
            Skd::TWK => ['badge' => 'bg-sky-50 text-sky-700', 'bar' => 'bg-sky-500'],
            Skd::TIU => ['badge' => 'bg-amber-50 text-amber-700', 'bar' => 'bg-amber-500'],
            Skd::TKP => ['badge' => 'bg-emerald-50 text-emerald-700', 'bar' => 'bg-emerald-500'],
        ];

        // Arti ambang batas pada format baku: TWK/TIU dalam jumlah jawaban benar, TKP dalam rata-rata poin per soal.
        $meaning = fn (string $category, int $value) => Skd::usesOptionPoints($category)
            ? 'Rata-rata '.number_format($value / $questionCounts[$category], 1, ',', '.').' poin per soal'
            : 'Minimal '.(int) ceil($value / Skd::CORRECT_POINTS).' dari '.$questionCounts[$category].' soal benar';
        $meaningScript = fn (string $category) => Skd::usesOptionPoints($category)
            ? "'Rata-rata ' + ((Number(form.{$category}) || 0) / {$questionCounts[$category]}).toFixed(1).replace('.', ',') + ' poin per soal'"
            : "'Minimal ' + Math.ceil((Number(form.{$category}) || 0) / ".Skd::CORRECT_POINTS.") + ' dari {$questionCounts[$category]} soal benar'";

        $nextYear = $thresholds->contains('year', now()->year) ? $thresholds->max('year') + 1 : now()->year;
        $emptyForm = ['action' => route('admin.thresholds.store'), 'method' => 'POST', 'key' => 'baru', 'year' => $nextYear, 'legal_basis' => ''] + $current;
        // Validasi gagal: buka lagi modal yang sama dengan isian terakhir.
        $reopen = $errors->any() && old('_modal_threshold') !== null;
        $initialForm = $reopen ? [
            'action' => old('_modal_threshold') === 'baru' ? route('admin.thresholds.store') : route('admin.thresholds.update', old('_modal_threshold')),
            'method' => old('_modal_threshold') === 'baru' ? 'POST' : 'PUT',
            'key' => old('_modal_threshold'),
            'year' => old('year'),
            'legal_basis' => old('legal_basis', ''),
        ] + collect(Skd::CATEGORIES)->map(fn ($label, $category) => old($category))->all() : $emptyForm;
    @endphp

    <div x-data="{
        form: @js($initialForm),
        empty: @js($emptyForm),
        get isNew() { return this.form.key === 'baru' },
        create() { this.form = { ...this.empty }; this.$dispatch('open-modal', 'threshold-form') },
        edit(threshold) { this.form = { ...threshold }; this.$dispatch('open-modal', 'threshold-form') },
    }">
        <x-dashboard.page-heading title="Ambang Batas SKD" subtitle="Nilai minimal tiap subtes per tahun seleksi. Wajib dicek ulang dengan PermenPANRB terbaru sebelum dipakai.">
            <button type="button" @click="create()" class="inline-flex items-center gap-2 whitespace-nowrap rounded-lg bg-[#1E3A8A] px-4 py-2.5 text-sm font-bold text-white transition hover:bg-navy-800">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" d="M12 5v14M5 12h14" /></svg>
                Tambah Tahun
            </button>
        </x-dashboard.page-heading>

        @if ($errors->any() && ! $reopen)
            <div class="mb-4 rounded-xl border border-danger-600/20 bg-danger-50 px-4 py-3 text-sm text-danger-600">{{ $errors->first() }}</div>
        @endif

        {{-- Ambang batas yang dipakai untuk menilai tryout SKD saat ini --}}
        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm shadow-slate-200/60" aria-labelledby="active-threshold-title">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Berlaku sekarang</p>
                    <h2 id="active-threshold-title" class="mt-1 text-lg font-extrabold tracking-tight text-slate-900">
                        {{ $active ? 'Tahun seleksi '.$active->year : 'Nilai bawaan sistem' }}
                    </h2>
                    <p class="mt-0.5 text-sm text-slate-500">
                        {{ $active ? ($active->legal_basis ?: 'Dasar hukum belum diisi.') : 'Belum ada ambang batas tahun seleksi. Tambahkan sesuai PermenPANRB terbaru.' }}
                    </p>
                </div>
                <span class="inline-flex items-center gap-1.5 rounded-full bg-success-50 px-3 py-1 text-xs font-bold text-success-600">
                    <span class="h-1.5 w-1.5 rounded-full bg-success-600"></span>
                    Dipakai untuk penilaian
                </span>
            </div>

            <dl class="mt-5 grid gap-3 sm:grid-cols-3">
                @foreach (Skd::CATEGORIES as $category => $label)
                    @php
                        $value = $current[$category];
                        $max = $maxScores[$category];
                    @endphp
                    <div class="rounded-xl border border-slate-200 p-4">
                        <dt class="flex items-center justify-between gap-2">
                            <span class="rounded-md px-2 py-0.5 text-xs font-bold {{ $tones[$category]['badge'] }}">{{ $label }}</span>
                            <span class="truncate text-xs text-slate-500">{{ Skd::CATEGORY_NAMES[$category] }}</span>
                        </dt>
                        <dd class="mt-3">
                            <p class="tabular-nums">
                                <span class="text-3xl font-extrabold tracking-tight text-slate-900">{{ $value }}</span>
                                <span class="text-sm font-medium text-slate-500">/ {{ $max }}</span>
                            </p>
                            <div class="mt-3 h-2 overflow-hidden rounded-full bg-slate-100" aria-hidden="true">
                                <div class="h-full rounded-full {{ $tones[$category]['bar'] }}" style="width: {{ min(100, (int) round($value / $max * 100)) }}%"></div>
                            </div>
                            <p class="mt-2 text-xs text-slate-500">{{ $meaning($category, $value) }}</p>
                        </dd>
                    </div>
                @endforeach
            </dl>

            <p class="mt-4 flex items-start gap-2 text-xs text-slate-500">
                <svg class="mt-px h-4 w-4 shrink-0 text-slate-400" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9" /><path stroke-linecap="round" d="M12 11v5M12 8h.01" /></svg>
                Hasil tryout yang sudah dinilai menyimpan ambang batas saat itu. Perubahan di halaman ini hanya berlaku untuk penilaian berikutnya.
            </p>
        </section>

        {{-- Ambang batas per tahun seleksi --}}
        <div class="mt-6 overflow-hidden rounded-2xl border border-slate-200 bg-white">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 px-5 py-4">
                <h2 class="text-base font-extrabold tracking-tight text-slate-900">Per tahun seleksi</h2>
                <p class="text-sm text-slate-500">{{ $thresholds->count() }} tahun tersimpan</p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3.5">Tahun</th>
                            @foreach (Skd::CATEGORIES as $category => $label)
                                <th class="whitespace-nowrap px-5 py-3.5 text-right">{{ $label }} <span class="font-normal normal-case text-slate-400">/ {{ $maxScores[$category] }}</span></th>
                            @endforeach
                            <th class="px-5 py-3.5">Dasar hukum</th>
                            <th class="px-5 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($thresholds as $threshold)
                            @php
                                $isActive = $active?->is($threshold) ?? false;
                                [$statusLabel, $statusClass] = match (true) {
                                    $isActive => ['Berlaku', 'bg-success-50 text-success-600'],
                                    $threshold->year > now()->year => ['Akan datang', 'bg-sky-50 text-sky-700'],
                                    default => ['Riwayat', 'bg-slate-100 text-slate-600'],
                                };
                                $editData = [
                                    'action' => route('admin.thresholds.update', $threshold), 'method' => 'PUT', 'key' => (string) $threshold->id,
                                    'year' => $threshold->year, 'twk' => $threshold->twk, 'tiu' => $threshold->tiu, 'tkp' => $threshold->tkp,
                                    'legal_basis' => $threshold->legal_basis ?? '',
                                ];
                            @endphp
                            <tr @class(['bg-success-50/40' => $isActive, 'hover:bg-slate-50/70' => ! $isActive])>
                                <td class="px-5 py-3.5">
                                    <div class="flex items-center gap-2.5">
                                        <span class="font-extrabold tabular-nums text-slate-900">{{ $threshold->year }}</span>
                                        <span class="whitespace-nowrap rounded-full px-2 py-0.5 text-[11px] font-bold {{ $statusClass }}">{{ $statusLabel }}</span>
                                    </div>
                                </td>
                                @foreach (Skd::CATEGORIES as $category => $label)
                                    <td class="px-5 py-3.5 text-right font-semibold tabular-nums text-slate-900">{{ $threshold->{$category} }}</td>
                                @endforeach
                                <td class="max-w-xs px-5 py-3.5 text-slate-500">
                                    <p class="truncate" title="{{ $threshold->legal_basis }}">{{ $threshold->legal_basis ?: '—' }}</p>
                                </td>
                                <td class="px-5 py-3.5">
                                    <x-dashboard.row-actions :delete-action="route('admin.thresholds.destroy', $threshold)" delete-confirm="Ambang batas tahun {{ $threshold->year }} akan dihapus." delete-title="Hapus ambang batas?">
                                        <x-icon-button icon="edit" label="Ubah" @click="edit({{ \Illuminate\Support\Js::from($editData) }})" />
                                    </x-dashboard.row-actions>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="p-0">
                                    <x-dashboard.empty-state title="Belum ada ambang batas." message="Sementara dipakai nilai bawaan TWK {{ $defaults['twk'] }}, TIU {{ $defaults['tiu'] }}, TKP {{ $defaults['tkp'] }}." />
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <x-modal name="threshold-form" :show="$reopen" max-width="lg" focusable>
            <form method="POST" :action="form.action" class="p-6">
                @csrf
                <input type="hidden" name="_method" :value="form.method">
                <input type="hidden" name="_modal_threshold" :value="form.key">

                <div class="flex items-start justify-between gap-4">
                    <div>
                        <h2 class="text-lg font-extrabold tracking-tight text-slate-900" x-text="isNew ? 'Tambah Tahun Seleksi' : 'Ubah Ambang Batas ' + form.year"></h2>
                        <p class="mt-1 text-sm text-slate-500">Isi sesuai PermenPANRB tahun seleksi tersebut.</p>
                    </div>
                    <button type="button" @click="$dispatch('close-modal', 'threshold-form')" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-600" aria-label="Tutup">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" /></svg>
                    </button>
                </div>

                <div class="mt-5 space-y-4">
                    <div>
                        <label for="threshold-year" class="mb-1.5 block text-sm font-semibold text-slate-700">Tahun seleksi <span class="text-danger-600">*</span></label>
                        <input id="threshold-year" name="year" type="number" min="2000" max="2100" x-model="form.year" required class="{{ $fieldClass }} tabular-nums sm:w-40">
                        <x-input-error :messages="$errors->get('year')" class="mt-1.5" />
                    </div>

                    <fieldset>
                        <legend class="mb-1.5 text-sm font-semibold text-slate-700">Nilai minimal per subtes <span class="text-danger-600">*</span></legend>
                        <div class="divide-y divide-slate-100 rounded-xl border border-slate-200">
                            @foreach (Skd::CATEGORIES as $category => $label)
                                <div class="flex items-center gap-3 px-4 py-3">
                                    <label for="threshold-{{ $category }}" class="w-24 shrink-0">
                                        <span class="rounded-md px-2 py-0.5 text-xs font-bold {{ $tones[$category]['badge'] }}">{{ $label }}</span>
                                        <span class="mt-1 block text-xs text-slate-500">maks. {{ $maxScores[$category] }}</span>
                                    </label>
                                    <input id="threshold-{{ $category }}" name="{{ $category }}" type="number" min="0" max="{{ $maxScores[$category] }}" x-model="form.{{ $category }}" required class="block w-24 shrink-0 rounded-lg border border-slate-300 px-3 py-2 text-sm tabular-nums focus:border-navy-500 focus:outline-none focus:ring-2 focus:ring-navy-500/20">
                                    <p class="min-w-0 text-xs text-slate-500" x-text="{{ $meaningScript($category) }}"></p>
                                </div>
                            @endforeach
                        </div>
                        @foreach (Skd::CATEGORIES as $category => $label)
                            <x-input-error :messages="$errors->get($category)" class="mt-1.5" />
                        @endforeach
                    </fieldset>

                    <div>
                        <label for="threshold-legal-basis" class="mb-1.5 block text-sm font-semibold text-slate-700">Dasar hukum</label>
                        <input id="threshold-legal-basis" name="legal_basis" maxlength="255" x-model="form.legal_basis" placeholder="mis. PermenPANRB No. ... Tahun ..." class="{{ $fieldClass }}">
                        <x-input-error :messages="$errors->get('legal_basis')" class="mt-1.5" />
                    </div>
                </div>

                <div class="mt-6 flex justify-end gap-2">
                    <button type="button" @click="$dispatch('close-modal', 'threshold-form')" class="rounded-lg px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-100">Batal</button>
                    <button type="submit" class="rounded-lg bg-[#1E3A8A] px-5 py-2.5 text-sm font-bold text-white transition hover:bg-navy-800" x-text="isNew ? 'Simpan Tahun' : 'Simpan Perubahan'"></button>
                </div>
            </form>
        </x-modal>
    </div>

</x-layouts.dashboard>
