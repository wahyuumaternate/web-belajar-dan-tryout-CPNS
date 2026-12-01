@props(['hint' => null, 'compact' => false])

<label
    x-data="{ fileName: '', dragging: false }"
    @dragover.prevent="dragging = true"
    @dragleave.prevent="dragging = false"
    @drop.prevent="
        dragging = false;
        const input = $el.querySelector('input[type=file]');
        input.files = $event.dataTransfer.files;
        input.dispatchEvent(new Event('change', { bubbles: true }));
    "
    :class="{
        'border-navy-500 bg-navy-50/60': dragging,
        'border-success-600/50 bg-success-50/40': fileName && ! dragging,
        'border-slate-300 bg-slate-50/50 hover:border-navy-500 hover:bg-navy-50/40': ! fileName && ! dragging,
    }"
    @class([
        'relative flex items-center gap-3 w-full min-w-0 cursor-pointer rounded-xl border border-dashed transition',
        'focus-within:ring-2 focus-within:ring-navy-500/20 focus-within:border-navy-500',
        'px-3 py-2.5' => $compact,
        'px-4 py-3.5' => ! $compact,
    ])
>
    <span
        :class="fileName ? 'bg-success-50 text-success-600' : 'bg-white text-navy-700'"
        @class(['flex items-center justify-center shrink-0 rounded-lg border border-slate-200', 'w-8 h-8' => $compact, 'w-10 h-10' => ! $compact])
    >
        <svg x-show="! fileName" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5m-13.5-9L12 3m0 0 4.5 4.5M12 3v13.5" />
        </svg>
        <svg x-show="fileName" x-cloak class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75 1.5 1.5 3-3.75M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
        </svg>
    </span>

    <span class="min-w-0 flex-1">
        <span
            x-text="fileName || 'Klik untuk memilih file atau seret ke sini'"
            :class="fileName ? 'text-slate-900 font-semibold' : 'text-slate-600'"
            @class(['block truncate', 'text-xs' => $compact, 'text-sm' => ! $compact])
        >Klik untuk memilih file atau seret ke sini</span>
        @if ($hint)
            <span class="block text-xs text-slate-400 truncate">{{ $hint }}</span>
        @endif
    </span>

    <span @class([
        'shrink-0 rounded-lg border border-slate-200 bg-white font-semibold text-navy-700',
        'px-2.5 py-1 text-xs' => $compact,
        'px-3 py-1.5 text-xs' => ! $compact,
    ])>
        <span x-text="fileName ? 'Ganti' : 'Pilih file'">Pilih file</span>
    </span>

    <input
        type="file"
        class="sr-only"
        x-on:change="fileName = $event.target.files.length ? $event.target.files[0].name : ''"
        {{ $attributes }}
    >
</label>
