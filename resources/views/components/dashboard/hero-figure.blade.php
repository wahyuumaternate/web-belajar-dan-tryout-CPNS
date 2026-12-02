@props(['label', 'value', 'hint' => null])

<div class="rounded-xl bg-white/10 px-4 py-3 ring-1 ring-white/10 backdrop-blur">
    <dt class="text-[11px] font-semibold uppercase tracking-wide text-white/60">{{ $label }}</dt>
    <dd class="mt-1 text-xl font-extrabold tabular-nums sm:text-2xl">{{ $value }}</dd>
    @if ($hint)<p class="text-[11px] text-white/60">{{ $hint }}</p>@endif
</div>
