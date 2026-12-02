<x-layouts.dashboard active="peringkat" title="Leaderboard">

    @php $selectClass = 'rounded-lg border border-slate-200 bg-white pl-3 pr-9 py-2.5 text-sm text-slate-700 focus:outline-none focus:ring-2 focus:ring-navy-500/20 focus:border-navy-500'; @endphp

    <x-dashboard.page-heading title="Leaderboard" subtitle="Peringkat percobaan resmi (percobaan pertama) per tryout. Filter dengan instansi untuk membandingkan dengan pengincar instansi yang sama." />

    @if (auth()->user()->isPeserta())
        <form method="POST" action="{{ route('leaderboard.anonymity') }}" class="mb-4 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-200 bg-white px-5 py-4">
            @csrf
            @method('PUT')
            <input type="hidden" name="anonymous" value="{{ $isAnonymous ? 0 : 1 }}">
            <div class="flex items-center gap-3">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl {{ $isAnonymous ? 'bg-slate-900 text-white' : 'bg-navy-50 text-navy-700' }}">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                        @if ($isAnonymous)
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" />
                        @else
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" /><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                        @endif
                    </svg>
                </span>
                <div>
                    <p class="text-sm font-bold text-slate-900">{{ $isAnonymous ? 'Kamu tampil anonim' : 'Namamu terlihat peserta lain' }}</p>
                    <p class="text-xs text-slate-500">{{ $isAnonymous ? 'Peserta lain melihatmu sebagai "Peserta Anonim" tanpa provinsi. Peringkatmu tetap dihitung.' : 'Aktifkan mode anonim untuk menyembunyikan nama dan provinsimu.' }}</p>
                </div>
            </div>
            <button type="submit" role="switch" aria-checked="{{ $isAnonymous ? 'true' : 'false' }}" class="inline-flex items-center gap-2 rounded-lg px-4 py-2 text-sm font-bold transition {{ $isAnonymous ? 'bg-white text-slate-700 ring-1 ring-slate-300 hover:bg-slate-50' : 'bg-slate-900 text-white hover:bg-slate-700' }}">
                {{ $isAnonymous ? 'Tampilkan namaku' : 'Jadi anonim' }}
            </button>
        </form>
    @endif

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
                                    @php $hidden = $entry->user->leaderboard_anonymous; @endphp
                                    <p class="font-semibold {{ $hidden && ! $isMe ? 'italic text-slate-500' : 'text-slate-900' }}">
                                        {{ $isMe ? $entry->user->name : $entry->user->leaderboardName() }}
                                        @if ($isMe)<span class="text-xs font-normal not-italic text-sky-700">(kamu{{ $hidden ? ', tampil anonim' : '' }})</span>@endif
                                    </p>
                                    <p class="text-xs text-slate-500">{{ $hidden && ! $isMe ? '—' : ($entry->user->province ?? '—') }}</p>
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
