@props(['label', 'value', 'tone' => 'navy'])

@php
    $tones = [
        'navy' => 'bg-navy-50 text-navy-700',
        'success' => 'bg-success-50 text-success-600',
        'amber' => 'bg-amber-50 text-amber-700',
        'danger' => 'bg-danger-50 text-danger-600',
        'sky' => 'bg-sky-50 text-sky-700',
    ];
@endphp

<div class="dash-card flex items-center gap-4 rounded-2xl bg-white border border-slate-200 p-5 shadow-sm shadow-slate-200/60">
    <span class="flex items-center justify-center w-12 h-12 shrink-0 rounded-xl {{ $tones[$tone] ?? $tones['navy'] }}">
        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">{{ $icon ?? '' }}</svg>
    </span>
    <div class="min-w-0">
        <p class="text-xs font-medium uppercase tracking-wide text-slate-500 truncate">{{ $label }}</p>
        <p class="mt-0.5 text-2xl font-extrabold text-slate-900" data-count-auto>{{ $value }}</p>
    </div>
</div>
