@props(['active' => true, 'label'])

<div class="flex items-center gap-2">
    <span @class(['h-2.5 w-2.5 rounded-full', 'bg-success-600' => $active, 'bg-slate-300' => ! $active])></span>
    <span class="text-slate-600">{{ $label }}</span>
</div>
