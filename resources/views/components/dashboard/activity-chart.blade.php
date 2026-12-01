@props(['data'])

<x-dashboard.card title="Tren aktivitas belajar">
    <p class="-mt-3 mb-4 text-xs text-slate-500">Materi yang diselesaikan dan kuis yang dikirim per minggu, 8 minggu terakhir.</p>
    <div
        class="h-60"
        x-data="{
            init() {
                new Chart(this.$refs.activityCanvas, {
                    type: 'bar',
                    data: {
                        labels: @js($data->pluck('label')),
                        datasets: [
                            { label: 'Materi selesai', data: @js($data->pluck('materials')), backgroundColor: '#1E3A8A', borderRadius: 6, maxBarThickness: 28 },
                            { label: 'Kuis dikirim', data: @js($data->pluck('quizzes')), backgroundColor: '#F59E0B', borderRadius: 6, maxBarThickness: 28 },
                        ],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { position: 'bottom', labels: { boxWidth: 12, boxHeight: 12, useBorderRadius: true, borderRadius: 3 } },
                            tooltip: { backgroundColor: '#0F172A', padding: 10, cornerRadius: 8 },
                        },
                        scales: {
                            y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#EEF2F7' } },
                            x: { grid: { display: false } },
                        },
                    },
                });
            },
        }"
    >
        <canvas x-ref="activityCanvas" role="img" aria-label="Grafik materi selesai dan kuis dikirim per minggu"></canvas>
    </div>
</x-dashboard.card>
