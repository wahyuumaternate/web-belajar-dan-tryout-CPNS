@props(['status', 'label' => null])

@php
    $styles = [
        // Progres section (PRD §9)
        'terkunci' => 'bg-slate-100 text-slate-500',
        'sedang-dipelajari' => 'bg-navy-50 text-navy-700',
        'kuis-terbuka' => 'bg-amber-50 text-amber-700',
        'selesai' => 'bg-success-50 text-success-600',
        // Status konten
        'draft' => 'bg-slate-100 text-slate-600',
        'dipublikasikan' => 'bg-success-50 text-success-600',
        'diarsipkan' => 'bg-slate-100 text-slate-400',
        'nonaktif' => 'bg-amber-50 text-amber-700',
        'siap' => 'bg-success-50 text-success-600',
        // Hasil kuis
        'lulus' => 'bg-success-50 text-success-600',
        'belum-lulus' => 'bg-danger-50 text-danger-600',
        'berlangsung' => 'bg-sky-50 text-sky-700',
    ];

    $labels = \App\Support\SectionProgress::STATUS_LABELS + [
        'draft' => 'Draft',
        'dipublikasikan' => 'Dipublikasikan',
        'diarsipkan' => 'Diarsipkan',
        'nonaktif' => 'Nonaktif',
        'siap' => 'Siap',
        'lulus' => 'Lulus',
        'belum-lulus' => 'Belum Lulus',
        'berlangsung' => 'Berlangsung',
    ];
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5 whitespace-nowrap rounded-full px-2.5 py-0.5 text-xs font-semibold '.($styles[$status] ?? 'bg-slate-100 text-slate-600')]) }}>
    @if ($status === 'terkunci')
        <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true"><rect x="5" y="11" width="14" height="10" rx="2" /><path d="M8 11V7a4 4 0 0 1 8 0v4" /></svg>
    @else
        <span class="w-1.5 h-1.5 rounded-full bg-current" aria-hidden="true"></span>
    @endif
    {{ $label ?? ($labels[$status] ?? $status) }}
</span>
