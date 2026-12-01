@props(['label', 'value', 'suffix' => null, 'caption' => null])

<div class="rounded-2xl bg-white border border-slate-200 p-6 shadow-sm shadow-slate-200/60">
    <div class="flex items-center gap-3">
        <span class="flex items-center justify-center w-10 h-10 shrink-0 rounded-lg bg-navy-50">
            <span class="w-3.5 h-3.5 rounded-full bg-navy-700"></span>
        </span>
        <p class="text-sm font-medium text-slate-700 truncate">{{ $label }}</p>
    </div>
    <p class="mt-6 text-2xl font-semibold text-slate-900 truncate" title="{{ $value }}{{ $suffix ? ' / '.$suffix : '' }}">
        <span data-count-auto>{{ $value }}</span>@if ($suffix) <span>/ {{ $suffix }}</span>@endif
    </p>
    @if ($caption)
        <p class="mt-4 text-xs text-slate-500 truncate">{{ $caption }}</p>
    @endif
</div>
