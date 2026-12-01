@props(['recap', 'linkToMonitoring' => false])

{{-- Rekap kuis per section: peserta, tingkat kelulusan, dan rata-rata nilai terbaik (PRD PROG-03, §8.6). --}}
<div class="overflow-x-auto">
    <table class="w-full text-left text-sm">
        <thead class="text-xs font-semibold uppercase tracking-wide text-slate-500 border-b border-slate-200">
            <tr>
                <th class="py-3 pr-4">Section</th>
                <th class="py-3 px-4 text-right">Peserta kuis</th>
                <th class="py-3 px-4 text-right">Lulus</th>
                <th class="py-3 px-4 min-w-40">Tingkat kelulusan</th>
                <th class="py-3 pl-4 text-right">Rata-rata nilai</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse ($recap as $row)
                <tr>
                    <td class="py-3 pr-4">
                        @if ($linkToMonitoring)
                            <a href="{{ route('admin.monitoring.section', $row['section']) }}" class="font-semibold text-slate-900 hover:text-navy-700">{{ $row['section']->label() }}</a>
                        @else
                            <span class="font-semibold text-slate-900">{{ $row['section']->label() }}</span>
                        @endif
                        @unless ($row['section']->quiz)
                            <span class="block text-xs text-slate-400">Belum ada kuis</span>
                        @endunless
                    </td>
                    <td class="py-3 px-4 text-right tabular-nums text-slate-700">{{ $row['takers'] }}</td>
                    <td class="py-3 px-4 text-right tabular-nums text-slate-700">{{ $row['passed'] }}</td>
                    <td class="py-3 px-4">
                        @if ($row['pass_rate'] !== null)
                            <div class="flex items-center gap-3">
                                <x-learning.progress-bar :percent="$row['pass_rate']" class="flex-1" />
                                <span class="w-12 text-right text-xs font-semibold tabular-nums text-slate-700">{{ number_format($row['pass_rate'], 1) }}%</span>
                            </div>
                        @else
                            <span class="text-xs text-slate-400">—</span>
                        @endif
                    </td>
                    <td class="py-3 pl-4 text-right font-semibold tabular-nums text-slate-900">{{ $row['average_score'] !== null ? number_format($row['average_score'], 1) : '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="py-8 text-center text-slate-400">Belum ada section yang dipublikasikan.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
