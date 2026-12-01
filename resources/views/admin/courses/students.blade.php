<x-layouts.dashboard active="mata-kuliah" :title="'Peserta '.$course->name">

    <x-dashboard.breadcrumb :items="['Mata kuliah' => route('admin.courses.index'), $course->name => route('admin.courses.show', $course), 'Peserta' => null]" />

    <x-dashboard.hero title="Peserta & Progres" :subtitle="$course->code.' · '.$course->name">
        <x-slot:actions>
            <x-icon-button :href="route('admin.courses.show', $course)" icon="layers" label="Section mata kuliah" tone="neutral" />
        </x-slot:actions>
        <x-slot:stats>
            <x-dashboard.hero-stat label="Mahasiswa terdaftar" :value="$students->total()" />
            <x-dashboard.hero-stat label="Kode pendaftaran">
                <span class="flex items-center gap-2"><span class="font-mono tracking-widest text-navy-800 select-all">{{ $course->enrollment_code }}</span><x-copy-button :value="$course->enrollment_code" /></span>
            </x-dashboard.hero-stat>
            @if ($canMonitor)
                <x-dashboard.hero-stat label="Peserta kuis (total)" :value="$sectionRecap->sum('takers')" />
                <x-dashboard.hero-stat label="Rata-rata kelulusan">
                    @php $takers = $sectionRecap->sum('takers'); @endphp
                    {{ $takers > 0 ? number_format($sectionRecap->sum('passed') / $takers * 100, 1).'%' : '—' }}
                </x-dashboard.hero-stat>
            @endif
        </x-slot:stats>
    </x-dashboard.hero>

    @if ($canMonitor)
        <x-dashboard.card title="Rekap kuis per section" class="mb-6">
            <p class="-mt-3 mb-4 text-xs text-slate-500">Pilih section untuk melihat percobaan dan soal yang paling sering salah dijawab.</p>
            <x-learning.section-recap-table :recap="$sectionRecap" link-to-monitoring />
        </x-dashboard.card>
    @endif

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
        <x-dashboard.table-search :value="$search" placeholder="Cari nama, NIM, atau email..." />

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500 border-b border-slate-200">
                    <tr>
                        <th class="px-5 py-3.5">Mahasiswa</th>
                        @if ($canMonitor)
                            <th class="px-5 py-3.5 min-w-44">Progres</th>
                            <th class="px-5 py-3.5 text-right">Section selesai</th>
                            <th class="px-5 py-3.5 text-right">Materi selesai</th>
                            <th class="px-5 py-3.5 text-right">Rata-rata nilai</th>
                        @endif
                        <th class="px-5 py-3.5">Bergabung</th>
                        <th class="px-5 py-3.5"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($students as $student)
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            @php $summary = $summaries->get($student->id); @endphp
                            <td class="px-5 py-3">
                                <p class="font-semibold text-slate-900">{{ $student->name }}</p>
                                <p class="text-xs text-slate-400">{{ $student->nim ?? '—' }} · {{ $student->email }}</p>
                            </td>
                            @if ($canMonitor)
                                <td class="px-5 py-3">
                                    <div class="flex items-center gap-3">
                                        <x-learning.progress-bar :percent="$summary['percent']" class="flex-1" />
                                        <span class="w-10 text-right text-xs font-semibold tabular-nums text-slate-700">{{ $summary['percent'] }}%</span>
                                    </div>
                                </td>
                                <td class="px-5 py-3 text-right tabular-nums text-slate-700">{{ $summary['completed_sections'] }}/{{ $summary['total_sections'] }}</td>
                                <td class="px-5 py-3 text-right tabular-nums text-slate-700">{{ $summary['completed_materials'] }}/{{ $summary['total_materials'] }}</td>
                                <td class="px-5 py-3 text-right font-semibold tabular-nums text-slate-900">{{ $summary['average_best_score'] !== null ? number_format($summary['average_best_score'], 1) : '—' }}</td>
                            @endif
                            <td class="px-5 py-3 text-slate-500 whitespace-nowrap">{{ $student->pivot->joined_at ? \Illuminate\Support\Carbon::parse($student->pivot->joined_at)->locale('id')->translatedFormat('j M Y') : '—' }}</td>
                            <td class="px-5 py-3 text-right">
                                <div class="flex items-center justify-end gap-1.5">
                                    @if ($canMonitor)
                                        <x-icon-button :href="route('admin.monitoring.student', ['user' => $student, 'mata_kuliah' => $course->slug])" icon="chart" label="Detail progres" tone="primary" />
                                    @endif
                                    @if ($canManageMembers)
                                        <form method="POST" action="{{ route('admin.courses.remove-student', [$course, $student]) }}" data-confirm="{{ $student->name }} akan dikeluarkan dari {{ $course->name }}. Riwayat materi dan nilai kuisnya tetap tersimpan." data-confirm-title="Keluarkan peserta?" data-confirm-button="Ya, keluarkan" class="inline-flex">
                                            @csrf
                                            @method('DELETE')
                                            <x-icon-button type="submit" icon="user-minus" label="Keluarkan dari mata kuliah" tone="danger" />
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $canMonitor ? 7 : 3 }}" class="p-0">
                                @if ($search !== '')
                                    <x-dashboard.empty-state icon="search" title="Tidak ada peserta yang cocok dengan pencarian." />
                                @else
                                    <x-dashboard.empty-state icon="users" title="Belum ada mahasiswa yang bergabung" message="Bagikan kode pendaftaran {{ $course->enrollment_code }} kepada mahasiswa peserta kelas." />
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($students->hasPages())
            <div class="px-5 py-4 border-t border-slate-200">{{ $students->links() }}</div>
        @endif
    </div>

</x-layouts.dashboard>
