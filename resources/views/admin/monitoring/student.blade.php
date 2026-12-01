<x-layouts.dashboard active="mata-kuliah" :title="$student->name">

    @php
        $crumbs = ['Mata kuliah' => route('admin.courses.index')];
        if ($fromCourse) {
            $crumbs[$fromCourse->name] = route('admin.courses.show', $fromCourse);
            $crumbs['Peserta'] = route('admin.courses.students', $fromCourse);
        }
        $crumbs[$student->name] = null;
    @endphp
    <x-dashboard.breadcrumb :items="$crumbs" />

    <x-dashboard.page-heading :title="$student->name" :subtitle="'NIM '.($student->nim ?? '—').' · '.$student->email.' · akun '.$student->status" />

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-dashboard.stat label="Progres keseluruhan" :value="$summary['percent'].'%'" caption="Materi selesai + kuis lulus" />
        <x-dashboard.stat label="Section selesai" :value="$summary['completed_sections']" :suffix="$summary['total_sections']" />
        <x-dashboard.stat label="Materi selesai" :value="$summary['completed_materials']" :suffix="$summary['total_materials']" />
        <x-dashboard.stat label="Rata-rata nilai kuis" :value="$summary['average_best_score'] !== null ? number_format($summary['average_best_score'], 1) : '—'" caption="Dari nilai terbaik per section" />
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
                            <td class="py-3 pr-4 font-semibold text-slate-900">{{ $item->section->label() }}</td>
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
                        <th class="py-3 pr-4">Section</th>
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
                            <td class="py-3 pr-4 font-semibold text-slate-900">{{ $attempt->quiz->section->title }}</td>
                            <td class="py-3 px-4 text-slate-700">#{{ $attempt->attempt_number }}
                                @if ($attempt->wasSubmittedForViolation())
                                    <span class="block text-xs font-semibold text-danger-600">Dikirim karena pelanggaran</span>
                                @elseif ($attempt->auto_submitted)
                                    <span class="block text-xs text-slate-400">Waktu habis</span>
                                @endif
                                @if ($attempt->violation_count > 0)
                                    <span class="block text-xs text-amber-700">{{ $attempt->violation_count }} pelanggaran</span>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-slate-600 whitespace-nowrap">{{ $attempt->submitted_at?->locale('id')->translatedFormat('j M Y, H:i') }}</td>
                            <td class="py-3 px-4 text-right tabular-nums text-slate-700">{{ $attempt->correct_count }}/{{ $attempt->total_questions }}</td>
                            <td class="py-3 px-4 text-right font-bold tabular-nums text-slate-900">{{ number_format($attempt->score, 1) }}</td>
                            <td class="py-3 px-4"><x-learning.status-badge :status="$attempt->is_passed ? 'lulus' : 'belum-lulus'" /></td>
                            <td class="py-3 pl-4 text-right"><x-icon-button :href="route('kuis.result', $attempt)" icon="eye" label="Lihat jawaban" /></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="p-0"><x-dashboard.empty-state title="Belum ada percobaan kuis yang selesai." class="py-10" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-dashboard.card>

</x-layouts.dashboard>
