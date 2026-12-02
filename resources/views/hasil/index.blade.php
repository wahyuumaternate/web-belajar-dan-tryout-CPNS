<x-layouts.dashboard active="hasil" title="Nilai & Perkembangan">

    <x-dashboard.page-heading title="Nilai & Perkembangan" subtitle="Riwayat nilai semua tryout yang sudah kamu kerjakan dan grafik perkembangannya." />

    <x-dashboard.score-chart :attempts="$progressHistory" />

    <div class="mt-6 rounded-2xl bg-white border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500 border-b border-slate-200">
                    <tr>
                        <th class="px-5 py-3.5">Tryout</th>
                        <th class="px-5 py-3.5">Jenis</th>
                        <th class="px-5 py-3.5 text-right">TWK</th>
                        <th class="px-5 py-3.5 text-right">TIU</th>
                        <th class="px-5 py-3.5 text-right">TKP</th>
                        <th class="px-5 py-3.5 text-right">Total</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($attempts as $attempt)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-5 py-3.5">
                                <p class="font-semibold text-slate-900">{{ $attempt->quiz->title }}</p>
                                <p class="text-xs text-slate-500">{{ $attempt->submitted_at?->locale('id')->translatedFormat('j M Y, H:i') }}</p>
                            </td>
                            <td class="px-5 py-3.5 text-slate-600">{{ $attempt->attemptTypeLabel() }}</td>
                            @foreach (['twk', 'tiu', 'tkp'] as $category)
                                <td class="px-5 py-3.5 text-right tabular-nums {{ $attempt->passesSubtest($category) === false ? 'text-danger-600 font-semibold' : 'text-slate-700' }}">{{ $attempt->scoreFor($category) ?? '—' }}</td>
                            @endforeach
                            <td class="px-5 py-3.5 text-right font-bold tabular-nums text-slate-900">{{ $attempt->score }}</td>
                            <td class="px-5 py-3.5">
                                @if ($attempt->is_passed === null)
                                    <span class="text-xs text-slate-400">Mini</span>
                                @else
                                    <span class="rounded-full px-2.5 py-0.5 text-xs font-bold {{ $attempt->is_passed ? 'bg-success-50 text-success-600' : 'bg-danger-50 text-danger-600' }}">{{ $attempt->is_passed ? 'Lolos' : 'Belum lolos' }}</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                <a href="{{ route('tryout.result', $attempt) }}" class="text-sm font-semibold text-navy-700 hover:underline">Pembahasan</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="p-0">
                                <x-dashboard.empty-state title="Belum ada tryout yang selesai." message="Kerjakan tryout pertamamu untuk melihat nilai dan pembahasan.">
                                    <a href="{{ route('tryout.index') }}" class="rounded-lg bg-[#1E3A8A] px-4 py-2.5 text-sm font-bold text-white hover:bg-navy-800">Lihat tryout</a>
                                </x-dashboard.empty-state>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($attempts->hasPages())
            <div class="px-5 py-4 border-t border-slate-200">{{ $attempts->links() }}</div>
        @endif
    </div>

</x-layouts.dashboard>
