{{--
    Tombol salin ke clipboard. Memakai Clipboard API, dengan cadangan execCommand untuk browser/halaman
    non-HTTPS yang tidak mengizinkan Clipboard API.
--}}
@props(['value', 'label' => 'Salin'])

<button
    type="button"
    x-data="{
        copied: false,
        async copy() {
            const text = @js((string) $value);
            try {
                await navigator.clipboard.writeText(text);
            } catch (error) {
                const field = document.createElement('textarea');
                field.value = text;
                field.setAttribute('readonly', '');
                field.style.position = 'fixed';
                field.style.opacity = '0';
                document.body.appendChild(field);
                field.select();
                document.execCommand('copy');
                field.remove();
            }
            this.copied = true;
            setTimeout(() => this.copied = false, 1800);
        },
    }"
    @click="copy()"
    :title="copied ? 'Tersalin' : @js($label.' '.$value)"
    :aria-label="copied ? 'Tersalin' : @js($label.' '.$value)"
    {{ $attributes->merge(['class' => 'inline-flex items-center gap-1 rounded-md border border-slate-200 bg-white px-2 py-1 text-xs font-semibold text-slate-600 hover:border-navy-200 hover:text-navy-700 focus:outline-none focus:ring-2 focus:ring-navy-500/20 transition']) }}
>
    <svg x-show="!copied" class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><rect x="9" y="9" width="12" height="12" rx="2" /><path d="M5 15V5a2 2 0 0 1 2-2h10" /></svg>
    <svg x-show="copied" x-cloak class="w-3.5 h-3.5 text-success-600" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" /></svg>
    <span x-text="copied ? 'Tersalin' : @js($label)">{{ $label }}</span>
</button>
