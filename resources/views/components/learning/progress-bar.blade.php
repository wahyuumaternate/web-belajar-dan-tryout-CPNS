@props(['percent' => 0, 'size' => 'sm'])

@php
    $percent = max(0, min(100, (int) $percent));
    $height = $size === 'lg' ? 'h-2.5' : 'h-1.5';
@endphp

<div {{ $attributes->merge(['class' => "{$height} rounded-full bg-slate-100 overflow-hidden"]) }} role="progressbar" aria-valuenow="{{ $percent }}" aria-valuemin="0" aria-valuemax="100">
    <div class="h-full rounded-full transition-all {{ $percent === 100 ? 'bg-success-600' : 'bg-navy-700' }}" style="width: {{ $percent }}%"></div>
</div>
