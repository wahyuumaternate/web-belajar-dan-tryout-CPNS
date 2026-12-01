@props(['title', 'badge' => null, 'tone' => 'success'])

@php
    $tones = [
        'success' => ['wrap' => 'bg-success-50', 'icon' => 'text-success-600', 'badge' => 'text-success-600'],
        'info' => ['wrap' => 'bg-navy-50', 'icon' => 'text-navy-700', 'badge' => 'text-navy-700'],
        'warning' => ['wrap' => 'bg-amber-50', 'icon' => 'text-amber-700', 'badge' => 'text-amber-700'],
    ];
    $style = $tones[$tone] ?? $tones['success'];
@endphp

<div class="mt-6 flex items-center gap-4 rounded-xl {{ $style['wrap'] }} px-4 py-4 sm:px-5">
    <svg class="w-5 h-5 shrink-0 {{ $style['icon'] }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
    </svg>
    <div class="min-w-0 flex-1">
        <p class="text-sm font-semibold text-slate-900">{{ $title }}</p>
        <p class="mt-0.5 text-xs text-slate-600">{{ $slot }}</p>
    </div>
    @if ($badge)
        <span class="hidden sm:inline-flex items-center gap-1.5 shrink-0 text-xs font-medium {{ $style['badge'] }}">
            <span class="w-1.5 h-1.5 rounded-full bg-current"></span>
            {{ $badge }}
        </span>
    @endif
</div>
