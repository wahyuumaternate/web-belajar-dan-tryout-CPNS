{{--
    Notifikasi sesi untuk semua halaman dashboard: `status` (berhasil) dan `error` (gagal).
    `status` berupa kode internal tanpa spasi (mis. "profile-updated" dari Breeze) tidak ditampilkan di sini;
    halaman terkait menanganinya sendiri.
--}}
@php
    $messages = array_filter([
        'success' => is_string(session('status')) && str_contains(session('status'), ' ') ? session('status') : null,
        'error' => is_string(session('error')) ? session('error') : null,
    ]);
@endphp

@foreach ($messages as $tone => $message)
    <div
        x-data="{ show: true }"
        x-show="show"
        x-transition.opacity.duration.200ms
        role="{{ $tone === 'error' ? 'alert' : 'status' }}"
        @class([
            'mb-5 flex items-start gap-3 rounded-xl border px-4 py-3 text-sm shadow-sm',
            'border-success-600/20 bg-success-50 text-success-600' => $tone === 'success',
            'border-danger-600/20 bg-danger-50 text-danger-600' => $tone === 'error',
        ])
    >
        <span @class(['mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full text-white', 'bg-success-600' => $tone === 'success', 'bg-danger-600' => $tone === 'error'])>
            @if ($tone === 'success')
                <svg class="h-3 w-3" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" /></svg>
            @else
                <svg class="h-3 w-3" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" d="M12 7v6m0 4h.01" /></svg>
            @endif
        </span>
        <p class="flex-1 font-medium leading-relaxed">{{ $message }}</p>
        <button type="button" @click="show = false" class="-m-1 rounded-md p-1 opacity-60 transition hover:opacity-100" aria-label="Tutup pemberitahuan">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" d="M6 18 18 6M6 6l12 12" /></svg>
        </button>
    </div>
@endforeach
