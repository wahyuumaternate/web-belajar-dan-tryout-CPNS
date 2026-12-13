<x-layouts.dashboard active="hasil" title="Nilai & Perkembangan">

    <x-dashboard.page-hero badge="Riwayat nilai" title="Nilai & Perkembangan" subtitle="Semua tryout yang sudah kamu kerjakan, lengkap dengan nilai per subtes dan grafik perkembangannya.">
        <x-dashboard.hero-figure label="Tryout selesai" :value="$stats['finished']" />
        <x-dashboard.hero-figure label="Nilai tertinggi" :value="$stats['best'] ?? '—'" hint="Tryout SKD lengkap" />
        <x-dashboard.hero-figure label="Rata-rata total" :value="$stats['average'] ?? '—'" />
        <x-dashboard.hero-figure label="Lolos ambang batas" :value="$stats['passed'].' / '.$stats['full']" />
        <x-slot:actions>
            <a href="{{ route('tryout.index') }}" class="rounded-lg bg-white px-4 py-2.5 text-sm font-bold text-navy-800 hover:bg-sky-50">Kerjakan tryout</a>
        </x-slot:actions>
    </x-dashboard.page-hero>

    <x-dashboard.score-chart :attempts="$progressHistory" class="mt-6" />

    <section class="mt-6">
        <h2 class="mb-3 text-base font-extrabold tracking-tight text-slate-900">Riwayat tryout</h2>

        @if ($attempts->isEmpty())
            <div class="rounded-2xl border border-slate-200 bg-white">
                <x-dashboard.empty-state title="Belum ada tryout yang selesai." message="Kerjakan tryout pertamamu untuk melihat nilai dan pembahasan.">
                    <a href="{{ route('tryout.index') }}" class="rounded-lg bg-[#1E3A8A] px-4 py-2.5 text-sm font-bold text-white hover:bg-navy-800">Lihat tryout</a>
                </x-dashboard.empty-state>
            </div>
        @else
            <ul class="space-y-3">
                @foreach ($attempts as $attempt)
                    <x-dashboard.attempt-card :attempt="$attempt" />
                @endforeach
            </ul>
            <p class="mt-3 text-xs text-slate-500">Garis gelap pada bilah menandai ambang batas subtes.</p>
            @if ($attempts->hasPages())
                <div class="mt-4">{{ $attempts->links() }}</div>
            @endif
        @endif
    </section>

</x-layouts.dashboard>
