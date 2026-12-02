<x-layouts.dashboard active="tryout-admin" title="Tryout">

    <x-dashboard.page-heading title="Tryout" subtitle="Kelola tryout CAT. Percobaan pertama peserta resmi; berikutnya latihan.">
        <a href="{{ route('admin.quizzes.create') }}" class="inline-flex items-center gap-2 rounded-lg bg-[#1E3A8A] px-4 py-2.5 text-sm font-bold text-white transition hover:bg-navy-800 whitespace-nowrap">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" d="M12 5v14M5 12h14" /></svg>
            Buat Tryout
        </a>
    </x-dashboard.page-heading>

    @if ($errors->any())
        <div class="mb-4 rounded-xl border border-danger-600/20 bg-danger-50 px-4 py-3 text-sm text-danger-600">{{ $errors->first() }}</div>
    @endif

    <div class="rounded-2xl bg-white border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500 border-b border-slate-200">
                    <tr>
                        <th class="px-5 py-3.5">Tryout</th>
                        <th class="px-5 py-3.5">Komposisi</th>
                        <th class="px-5 py-3.5">Soal</th>
                        <th class="px-5 py-3.5 text-right">Selesai</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($quizzes as $quiz)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-5 py-3.5">
                                <p class="font-semibold text-slate-900">{{ $quiz->title }}</p>
                                <p class="text-xs text-slate-500">{{ $quiz->typeLabel() }} · {{ $quiz->duration_minutes }} menit</p>
                            </td>
                            <td class="px-5 py-3.5 text-slate-600 whitespace-nowrap">
                                @foreach ($quiz->composition() as $category => $count)
                                    {{ \App\Support\Skd::categoryLabel($category) }} {{ $count }}@if (! $loop->last) · @endif
                                @endforeach
                            </td>
                            <td class="px-5 py-3.5 text-slate-600">
                                {{ $quiz->usesFixedQuestions() ? 'Tetap ('.$quiz->questions_count.'/'.$quiz->questionCount().')' : 'Acak' }}
                            </td>
                            <td class="px-5 py-3.5 text-right tabular-nums">{{ $quiz->finished_count }}</td>
                            <td class="px-5 py-3.5">
                                <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $quiz->isPublished() ? 'bg-success-50 text-success-600' : 'bg-slate-100 text-slate-600' }}">{{ $quiz->statusLabel() }}</span>
                            </td>
                            <td class="px-5 py-3.5">
                                <x-dashboard.row-actions
                                    :edit-url="route('admin.quizzes.edit', $quiz)"
                                    :delete-action="$quiz->finished_count === 0 ? route('admin.quizzes.destroy', $quiz) : null"
                                    delete-confirm="Tryout ini akan dihapus."
                                    delete-title="Hapus tryout?"
                                >
                                    @if ($quiz->usesFixedQuestions())
                                        <x-icon-button :href="route('admin.quizzes.questions', $quiz)" icon="clipboard" label="Pilih soal tetap" />
                                    @endif
                                    <x-icon-button :href="route('leaderboard', ['tryout' => $quiz->slug])" icon="chart" label="Leaderboard" />
                                </x-dashboard.row-actions>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="p-0"><x-dashboard.empty-state title="Belum ada tryout." /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($quizzes->hasPages())
            <div class="px-5 py-4 border-t border-slate-200">{{ $quizzes->links() }}</div>
        @endif
    </div>

</x-layouts.dashboard>
