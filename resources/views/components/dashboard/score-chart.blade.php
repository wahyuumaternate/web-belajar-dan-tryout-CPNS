{{-- Grafik perkembangan nilai SKD antar tryout (PRD HASIL-03). $attempts: percobaan selesai, urut lama → baru. --}}
@props(['attempts', 'title' => 'Perkembangan nilai', 'emptyMessage' => 'Grafik tampil setelah kamu menyelesaikan minimal dua tryout SKD lengkap.'])

<x-dashboard.card :title="$title" {{ $attributes }}>
    @if ($attempts->count() < 2)
        <p class="text-sm text-slate-500">{{ $emptyMessage }}</p>
    @else
        <p class="-mt-3 mb-4 text-xs text-slate-500">Nilai per subtes dan total dari {{ $attempts->count() }} tryout SKD terakhir.</p>
        <div
            class="h-64"
            x-data="{
                init() {
                    const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                    new Chart(this.$refs.canvas, {
                        type: 'line',
                        data: {
                            labels: @js($attempts->map(fn ($attempt) => $attempt->submitted_at?->format('j/n'))->values()),
                            datasets: [
                                { label: 'Total', data: @js($attempts->pluck('score')->values()), borderColor: '#1E3A8A', backgroundColor: '#1E3A8A', yAxisID: 'total', tension: 0.3 },
                                { label: 'TWK', data: @js($attempts->pluck('score_twk')->values()), borderColor: '#0EA5E9', backgroundColor: '#0EA5E9', tension: 0.3 },
                                { label: 'TIU', data: @js($attempts->pluck('score_tiu')->values()), borderColor: '#F59E0B', backgroundColor: '#F59E0B', tension: 0.3 },
                                { label: 'TKP', data: @js($attempts->pluck('score_tkp')->values()), borderColor: '#10B981', backgroundColor: '#10B981', tension: 0.3 },
                            ],
                        },
                        options: {
                            animation: reduce ? false : undefined,
                            responsive: true,
                            maintainAspectRatio: false,
                            interaction: { mode: 'index', intersect: false },
                            plugins: {
                                legend: { position: 'bottom', labels: { boxWidth: 12, boxHeight: 12 } },
                                tooltip: { backgroundColor: '#0F172A', padding: 10, cornerRadius: 8 },
                            },
                            scales: {
                                y: { beginAtZero: true, max: 225, title: { display: true, text: 'Subtes' }, grid: { color: '#EEF2F7' } },
                                total: { position: 'right', beginAtZero: true, max: 550, title: { display: true, text: 'Total' }, grid: { display: false } },
                                x: { grid: { display: false } },
                            },
                        },
                    });
                },
            }"
        >
            <canvas x-ref="canvas" role="img" aria-label="Grafik perkembangan nilai TWK, TIU, TKP, dan total"></canvas>
        </div>
    @endif
</x-dashboard.card>
