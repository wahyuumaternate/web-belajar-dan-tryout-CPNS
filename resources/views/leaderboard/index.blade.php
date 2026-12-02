<x-layouts.dashboard active="peringkat" title="Leaderboard">

    @php $selectClass = 'rounded-lg border border-slate-200 bg-white pl-3 pr-9 py-2.5 text-sm text-slate-700 focus:outline-none focus:ring-2 focus:ring-navy-500/20 focus:border-navy-500'; @endphp

    <x-dashboard.page-heading title="Leaderboard" subtitle="Peringkat percobaan resmi (percobaan pertama) per tryout. Filter dengan instansi untuk membandingkan dengan pengincar instansi yang sama." />

    @if (! $quiz)
        <div class="rounded-2xl border border-slate-200 bg-white"><x-dashboard.empty-state title="Belum ada tryout." /></div>
    @else
        <form method="GET" class="mb-4 flex flex-wrap gap-3">
            <label class="sr-only" for="tryout">Tryout</label>
            <select id="tryout" name="tryout" onchange="this.form.submit()" class="{{ $selectClass }}">
                @foreach ($quizzes as $item)
                    <option value="{{ $item->slug }}" @selected($item->is($quiz))>{{ $item->title }}</option>
                @endforeach
            </select>
            <label class="sr-only" for="instansi">Instansi</label>
            <select id="instansi" name="instansi" onchange="this.form.submit()" class="{{ $selectClass }}">
                <option value="">Nasional (semua peserta)</option>
                @foreach ($agencies as $item)
                    <option value="{{ $item->slug }}" @selected($agency?->is($item))>{{ in_array($item->id, $myAgencyIds, true) ? '★ ' : '' }}{{ $item->name }}</option>
                @endforeach
            </select>
            <noscript><button class="rounded-lg bg-[#1E3A8A] px-4 py-2.5 text-sm font-bold text-white">Terapkan</button></noscript>
        </form>

        <div class="rounded-2xl bg-white border border-slate-200 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500 border-b border-slate-200">
                        <tr>
                            <th class="px-5 py-3.5 w-16">#</th>
                            <th class="px-5 py-3.5">Peserta</th>
                            <th class="px-5 py-3.5 text-right">TWK</th>
                            <th class="px-5 py-3.5 text-right">TIU</th>
                            <th class="px-5 py-3.5 text-right">TKP</th>
                            <th class="px-5 py-3.5 text-right">Total</th>
                            <th class="px-5 py-3.5">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($entries as $entry)
                            @php $isMe = $entry->user_id === auth()->id(); @endphp
                            <tr @class(['bg-sky-50' => $isMe])>
                                <td class="px-5 py-3.5 font-bold tabular-nums text-slate-900">{{ $entries->firstItem() + $loop->index }}</td>
                                <td class="px-5 py-3.5">
                                    <p class="font-semibold text-slate-900">{{ $entry->user->name }} @if ($isMe)<span class="text-xs font-normal text-sky-700">(kamu)</span>@endif</p>
                                    <p class="text-xs text-slate-500">{{ $entry->user->province ?? '—' }}</p>
                                </td>
                                @foreach (['twk', 'tiu', 'tkp'] as $category)
                                    <td class="px-5 py-3.5 text-right tabular-nums text-slate-700">{{ $entry->scoreFor($category) ?? '—' }}</td>
                                @endforeach
                                <td class="px-5 py-3.5 text-right font-bold tabular-nums text-slate-900">{{ $entry->score }}</td>
                                <td class="px-5 py-3.5">
                                    @if ($entry->is_passed !== null)
                                        <span class="rounded-full px-2.5 py-0.5 text-xs font-bold {{ $entry->is_passed ? 'bg-success-50 text-success-600' : 'bg-slate-100 text-slate-600' }}">{{ $entry->is_passed ? 'Lolos' : 'Belum' }}</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="p-0"><x-dashboard.empty-state title="Belum ada percobaan resmi." message="Jadilah yang pertama mengerjakan tryout ini." /></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($entries->hasPages())
                <div class="px-5 py-4 border-t border-slate-200">{{ $entries->links() }}</div>
            @endif
        </div>
    @endif

</x-layouts.dashboard>
