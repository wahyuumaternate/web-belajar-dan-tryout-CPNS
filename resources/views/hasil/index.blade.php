<x-layouts.dashboard active="hasil" title="Hasil & Progres">

    <x-dashboard.page-heading title="Hasil & Progres" subtitle="Progres belajarmu per section dan seluruh riwayat percobaan kuis." />

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-dashboard.stat label="Progres keseluruhan" :value="$summary['percent'].'%'" caption="Materi selesai + kuis lulus" />
        <x-dashboard.stat label="Section selesai" :value="$summary['completed_sections']" :suffix="$summary['total_sections']" caption="Materi lengkap & kuis lulus" />
        <x-dashboard.stat label="Rata-rata nilai kuis" :value="$summary['average_best_score'] !== null ? number_format($summary['average_best_score'], 1) : '—'" caption="Dari nilai terbaik per section" />
        <x-dashboard.stat label="Percobaan kuis" :value="$attempts->count()" :caption="$attempts->where('is_passed', true)->count().' percobaan lulus'" />
    </div>

    <x-dashboard.card title="Progres per section" class="mt-6">
        <div class="overflow-x-auto -mx-6 px-6">
            <table class="w-full text-left text-sm">
                <thead class="text-xs font-semibold uppercase tracking-wide text-slate-500 border-b border-slate-200">
                    <tr>
                        <th class="py-3 pr-4">Section</th>
                        <th class="py-3 px-4">Status</th>
                        <th class="py-3 px-4 min-w-40">Progres</th>
                        <th class="py-3 px-4 text-right">Materi</th>
                        <th class="py-3 px-4 text-right">Percobaan</th>
                        <th class="py-3 pl-4 text-right">Nilai terbaik</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($progress as $item)
                        <tr>
                            <td class="py-3 pr-4">
                                @if ($item->isUnlocked)
                                    <a href="{{ route('belajar.show', $item->section) }}" class="font-semibold text-slate-900 hover:text-navy-700">{{ $loop->iteration }}. {{ $item->section->title }}</a>
                                @else
                                    <span class="font-semibold text-slate-500">{{ $loop->iteration }}. {{ $item->section->title }}</span>
                                @endif
                            </td>
                            <td class="py-3 px-4"><x-learning.status-badge :status="$item->status()" /></td>
                            <td class="py-3 px-4">
                                <div class="flex items-center gap-3">
                                    <x-learning.progress-bar :percent="$item->percent()" class="flex-1" />
                                    <span class="w-10 text-right text-xs font-semibold tabular-nums text-slate-600">{{ $item->percent() }}%</span>
                                </div>
                            </td>
                            <td class="py-3 px-4 text-right tabular-nums text-slate-700">{{ $item->completedMaterials() }}/{{ $item->totalMaterials }}</td>
                            <td class="py-3 px-4 text-right tabular-nums text-slate-700">{{ $item->finishedAttempts }}</td>
                            <td class="py-3 pl-4 text-right">
                                @if ($item->bestScore !== null)
                                    <span class="font-bold tabular-nums {{ $item->hasPassedQuiz ? 'text-success-600' : 'text-danger-600' }}">{{ number_format($item->bestScore, 1) }}</span>
                                @else
                                    <span class="text-slate-400">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="p-0"><x-dashboard.empty-state title="Belum ada section yang dipublikasikan." class="py-10" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-dashboard.card>

    <x-dashboard.card title="Riwayat kuis" class="mt-6">
        <div class="overflow-x-auto -mx-6 px-6">
            <table class="w-full text-left text-sm">
                <thead class="text-xs font-semibold uppercase tracking-wide text-slate-500 border-b border-slate-200">
                    <tr>
                        <th class="py-3 pr-4">Kuis</th>
                        <th class="py-3 px-4">Percobaan</th>
                        <th class="py-3 px-4">Dikirim</th>
                        <th class="py-3 px-4 text-right">Benar</th>
                        <th class="py-3 px-4 text-right">Nilai</th>
                        <th class="py-3 px-4">Hasil</th>
                        <th class="py-3 pl-4"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($attempts as $attempt)
                        <tr>
                            <td class="py-3 pr-4">
                                <p class="font-semibold text-slate-900">{{ $attempt->quiz->title }}</p>
                                <p class="text-xs text-slate-500">{{ $attempt->quiz->section->title }}</p>
                            </td>
                            <td class="py-3 px-4 text-slate-700">#{{ $attempt->attempt_number }}</td>
                            <td class="py-3 px-4 text-slate-600 whitespace-nowrap">{{ $attempt->submitted_at?->locale('id')->translatedFormat('j M Y, H:i') }}</td>
                            <td class="py-3 px-4 text-right tabular-nums text-slate-700">{{ $attempt->correct_count }}/{{ $attempt->total_questions }}</td>
                            <td class="py-3 px-4 text-right font-bold tabular-nums text-slate-900">{{ number_format($attempt->score, 1) }}</td>
                            <td class="py-3 px-4"><x-learning.status-badge :status="$attempt->is_passed ? 'lulus' : 'belum-lulus'" /></td>
                            <td class="py-3 pl-4 text-right"><a href="{{ route('kuis.result', $attempt) }}" class="text-xs font-semibold text-navy-700 hover:underline">Lihat hasil</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="p-0"><x-dashboard.empty-state title="Belum ada percobaan kuis yang selesai." class="py-10" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-dashboard.card>

</x-layouts.dashboard>
