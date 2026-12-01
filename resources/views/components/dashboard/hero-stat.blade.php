@props(['label', 'value' => null, 'suffix' => null])

<div class="px-6 py-4">
    <dt class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">{{ $label }}</dt>
    <dd class="mt-1 text-xl font-bold tabular-nums text-slate-900">
        @if ($slot->isNotEmpty())
            {{ $slot }}
        @else
            {{ $value }}@if ($suffix !== null)<span class="text-sm font-medium text-slate-400"> / {{ $suffix }}</span>@endif
        @endif
    </dd>
</div>
