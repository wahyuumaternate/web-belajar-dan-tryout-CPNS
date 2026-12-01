{{-- Modal konfirmasi global untuk form ber-atribut data-confirm (pengganti confirm() bawaan browser). --}}
<div
    x-data="confirmDialog"
    x-show="open"
    x-cloak
    @keydown.escape.window="open && cancel()"
    class="fixed inset-0 z-[80] flex items-end sm:items-center justify-center p-4"
    role="dialog"
    aria-modal="true"
    aria-labelledby="confirm-dialog-title"
    aria-describedby="confirm-dialog-message"
>
    <div
        x-show="open"
        x-transition:enter="ease-out duration-150"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="ease-in duration-100"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="absolute inset-0 bg-slate-900/60 backdrop-blur-[2px]"
        @click="cancel()"
    ></div>

    <div
        x-show="open"
        x-transition:enter="ease-out duration-150"
        x-transition:enter-start="opacity-0 translate-y-3 sm:translate-y-0 sm:scale-95"
        x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
        x-transition:leave="ease-in duration-100"
        x-transition:leave-start="opacity-100 sm:scale-100"
        x-transition:leave-end="opacity-0 sm:scale-95"
        class="relative w-full max-w-md overflow-hidden rounded-2xl bg-white shadow-2xl"
    >
        <div class="flex gap-4 p-6">
            <span
                class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full"
                :class="tone === 'danger' ? 'bg-danger-50 text-danger-600' : 'bg-navy-50 text-navy-700'"
            >
                <svg x-show="tone === 'danger'" class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m0 3.75h.008M21.73 18 13.73 4a2 2 0 0 0-3.46 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z" /></svg>
                <svg x-show="tone !== 'danger'" class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9" /><path stroke-linecap="round" d="M12 8v4m0 4h.01" /></svg>
            </span>
            <div class="min-w-0 pt-1">
                <h2 id="confirm-dialog-title" class="text-base font-bold text-slate-900" x-text="title"></h2>
                <p id="confirm-dialog-message" class="mt-1.5 text-sm leading-relaxed text-slate-600" x-text="message"></p>
            </div>
        </div>

        <div class="flex flex-col-reverse gap-2 border-t border-slate-100 bg-slate-50 px-6 py-4 sm:flex-row sm:justify-end">
            <button type="button" x-ref="cancelButton" @click="cancel()" class="rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-navy-500/20 transition">Batal</button>
            <button
                type="button"
                @click="confirm()"
                class="rounded-lg px-4 py-2.5 text-sm font-bold text-white focus:outline-none focus:ring-2 transition"
                :class="tone === 'danger' ? 'bg-danger-600 hover:opacity-90 focus:ring-danger-600/30' : 'bg-[#1E3A8A] hover:bg-navy-800 focus:ring-navy-500/30'"
                x-text="confirmLabel"
            ></button>
        </div>
    </div>
</div>
