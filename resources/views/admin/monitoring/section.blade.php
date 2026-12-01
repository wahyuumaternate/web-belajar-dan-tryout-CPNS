<x-layouts.dashboard active="mata-kuliah" :title="'Rekap '.$section->title">

    <x-dashboard.breadcrumb :items="['Mata kuliah' => route('admin.courses.index'), $section->course->name => route('admin.courses.show', $section->course), 'Peserta' => route('admin.courses.students', $section->course), 'Rekap section '.$section->sort_order => null]" />

    <x-dashboard.page-heading :title="'Section '.$section->sort_order.': '.$section->title" :subtitle="$section->quiz ? $section->quiz->title.' · nilai lulus '.$section->quiz->passing_score : 'Section ini belum memiliki kuis.'" />

    @if ($recap)
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-dashboard.stat label="Peserta kuis" :value="$recap['takers']" caption="Mahasiswa yang menyelesaikan kuis" />
            <x-dashboard.stat label="Lulus" :value="$recap['passed']" :caption="$recap['pass_rate'] !== null ? number_format($recap['pass_rate'], 1).'% tingkat kelulusan' : 'Belum ada peserta'" />
            <x-dashboard.stat label="Rata-rata nilai terbaik" :value="$recap['average_score'] !== null ? number_format($recap['average_score'], 1) : '—'" />
            <x-dashboard.stat label="Total percobaan" :value="$recap['attempts']" />
        </div>
    @endif

    <div class="mt-6 grid gap-6 xl:grid-cols-2">
        <x-dashboard.card title="Soal paling sering salah dijawab">
            @forelse ($missedQuestions as $row)
                <div class="{{ $loop->first ? '' : 'mt-4 pt-4 border-t border-slate-100' }}">
                    <div class="flex items-start justify-between gap-4">
                        <p class="text-sm text-slate-800 line-clamp-3">{{ $row['question']->question_text }}</p>
                        <span class="shrink-0 rounded-full bg-danger-50 px-2.5 py-0.5 text-xs font-bold tabular-nums text-danger-600">{{ number_format($row['wrong_rate'], 0) }}% salah</span>
                    </div>
                    <p class="mt-1 text-xs text-slate-500">
                        {{ $row['wrong'] }} dari {{ $row['answered'] }} jawaban salah
                        @if ($row['question']->topic) · topik {{ $row['question']->topic }} @endif
                        @can('kelola-bank-soal')
                            · <a href="{{ route('admin.questions.edit', $row['question']) }}" class="font-semibold text-navy-700 hover:underline">Lihat soal</a>
                        @endcan
                    </p>
                </div>
            @empty
                <p class="text-sm text-slate-500">Belum ada data jawaban salah untuk section ini.</p>
            @endforelse
        </x-dashboard.card>

        <x-dashboard.card title="Percobaan terbaru">
            @if ($attempts && $attempts->isNotEmpty())
                <div class="overflow-x-auto -mx-6 px-6">
                    <table class="w-full text-left text-sm">
                        <thead class="text-xs font-semibold uppercase tracking-wide text-slate-500 border-b border-slate-200">
                            <tr>
                                <th class="py-3 pr-4">Mahasiswa</th>
                                <th class="py-3 px-4">Dikirim</th>
                                <th class="py-3 px-4 text-right">Nilai</th>
                                <th class="py-3 pl-4"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($attempts as $attempt)
                                <tr>
                                    <td class="py-3 pr-4">
                                        <a href="{{ route('admin.monitoring.student', $attempt->user) }}" class="font-semibold text-slate-900 hover:text-navy-700">{{ $attempt->user->name }}</a>
                                        <p class="text-xs text-slate-400">{{ $attempt->user->nim ?? '—' }} · percobaan #{{ $attempt->attempt_number }}</p>
                                    </td>
                                    <td class="py-3 px-4 text-slate-600 whitespace-nowrap">{{ $attempt->submitted_at?->locale('id')->translatedFormat('j M, H:i') }}</td>
                                    <td class="py-3 px-4 text-right"><span class="font-bold tabular-nums {{ $attempt->is_passed ? 'text-success-600' : 'text-danger-600' }}">{{ number_format($attempt->score, 1) }}</span></td>
                                    <td class="py-3 pl-4 text-right"><x-icon-button :href="route('kuis.result', $attempt)" icon="eye" label="Lihat jawaban" /></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if ($attempts->hasPages())
                    <div class="mt-4">{{ $attempts->links() }}</div>
                @endif
            @else
                <p class="text-sm text-slate-500">Belum ada percobaan kuis.</p>
            @endif
        </x-dashboard.card>
    </div>

</x-layouts.dashboard>
