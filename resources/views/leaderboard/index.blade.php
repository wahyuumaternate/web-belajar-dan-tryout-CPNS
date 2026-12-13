<x-layouts.dashboard active="peringkat" title="Leaderboard">

    @php
        $selectClass = 'block w-full min-w-0 truncate rounded-lg border border-slate-300 bg-white pl-3 pr-9 py-2.5 text-sm text-slate-700 focus:outline-none focus:ring-2 focus:ring-navy-500/20 focus:border-navy-500 sm:w-auto sm:max-w-sm';
        $me = auth()->user();
        $displayName = fn ($entry) => $entry->user_id === $me->id ? $entry->user->name : $entry->user->leaderboardName();
        $isHidden = fn ($entry) => $entry->user->leaderboard_anonymous && $entry->user_id !== $me->id;
        $initials = fn (string $name) => \Illuminate\Support\Str::of($name)->explode(' ')->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
        $podium = $entries && $entries->onFirstPage() ? $entries->getCollection()->take(3) : collect();
    @endphp

    <x-dashboard.page-hero badge="Percobaan resmi saja" title="Leaderboard" :subtitle="$quiz ? $quiz->title.($agency ? ' · pengincar '.$agency->name : ' · nasional') : 'Belum ada tryout.'">
        @if ($quiz)
            @if ($me->isPeserta())
                <x-dashboard.hero-figure label="Peringkatmu" :value="$myRank ? '#'.$myRank['rank'] : '—'" :hint="$myRank ? 'dari '.$myRank['total'].' peserta' : 'Kerjakan tryout ini dulu'" />
                <x-dashboard.hero-figure label="Nilai resmimu" :value="$myAttempt?->score ?? '—'" :hint="$myAttempt ? $myAttempt->resultLabel() : null" />
            @endif
            <x-dashboard.hero-figure label="Peserta" :value="$totalOfficial" />
            <x-dashboard.hero-figure label="Nilai tertinggi" :value="$podium->first()?->score ?? '—'" />
        @endif
    </x-dashboard.page-hero>

    @if ($quiz)
        <form method="GET" class="mt-6 grid grid-cols-1 gap-3 sm:flex sm:flex-wrap">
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
    @endif

    @if ($me->isPeserta())
        <form method="POST" action="{{ route('leaderboard.anonymity') }}" class="mt-4 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-200 bg-white px-5 py-4">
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
        <div class="mt-6 rounded-2xl border border-slate-200 bg-white"><x-dashboard.empty-state title="Belum ada tryout." /></div>
    @else
        {{-- Podium 3 besar --}}
        @if ($podium->isNotEmpty())
            @php
                $medals = [
                    1 => ['bg-gradient-to-b from-amber-300 to-amber-500', 'text-amber-900', 'h-28 sm:h-32', 'order-2'],
                    2 => ['bg-gradient-to-b from-slate-200 to-slate-400', 'text-slate-800', 'h-20 sm:h-24', 'order-1'],
                    3 => ['bg-gradient-to-b from-orange-200 to-orange-400', 'text-orange-900', 'h-16 sm:h-20', 'order-3'],
                ];
            @endphp
            <section class="mt-6 rounded-2xl border border-slate-200 bg-white px-4 pt-6 sm:px-8" aria-label="Tiga besar">
                <ol class="mx-auto grid max-w-2xl grid-cols-3 items-end gap-3 sm:gap-6">
                    @foreach ($podium as $i => $entry)
                        @php
                            $rank = $i + 1;
                            [$bar, $text, $height, $order] = $medals[$rank];
                            $name = $displayName($entry);
                        @endphp
                        <li class="{{ $order }} flex flex-col items-center text-center">
                            <span class="flex h-12 w-12 items-center justify-center overflow-hidden rounded-full text-sm font-extrabold ring-4 ring-white sm:h-14 sm:w-14 {{ $isHidden($entry) ? 'bg-slate-800 text-white' : 'bg-navy-50 text-navy-700' }} {{ $entry->user_id === $me->id ? 'outline outline-2 outline-sky-500' : '' }}">
                                @if ($isHidden($entry))
                                    ?
                                @elseif ($entry->user->photoUrl())
                                    <img src="{{ $entry->user->photoUrl() }}" alt="" class="h-full w-full object-cover">
                                @else
                                    {{ $initials($name) }}
                                @endif
                            </span>
                            <p class="mt-2 line-clamp-2 text-xs font-bold sm:text-sm {{ $isHidden($entry) ? 'italic text-slate-500' : 'text-slate-900' }}">{{ $name }}</p>
                            <p class="text-sm font-extrabold tabular-nums text-navy-700 sm:text-base">{{ $entry->score }}</p>
                            <div class="mt-2 flex w-full items-start justify-center rounded-t-xl pt-2 {{ $bar }} {{ $height }}">
                                <span class="text-2xl font-black {{ $text }}">{{ $rank }}</span>
                            </div>
                        </li>
                    @endforeach
                </ol>
            </section>
        @endif

        <div class="mt-6 overflow-hidden rounded-2xl border border-slate-200 bg-white">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="w-12 px-3 py-3.5 sm:w-16 sm:px-5">#</th>
                            <th class="px-3 py-3.5 sm:px-5">Peserta</th>
                            <th class="hidden px-5 py-3.5 text-right sm:table-cell">TWK</th>
                            <th class="hidden px-5 py-3.5 text-right sm:table-cell">TIU</th>
                            <th class="hidden px-5 py-3.5 text-right sm:table-cell">TKP</th>
                            <th class="px-3 py-3.5 text-right sm:px-5">Total</th>
                            <th class="hidden px-5 py-3.5 sm:table-cell">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($entries as $entry)
                            @php
                                $isMe = $entry->user_id === $me->id;
                                $rank = $entries->firstItem() + $loop->index;
                                $hidden = $entry->user->leaderboard_anonymous;
                                $name = $displayName($entry);
                            @endphp
                            <tr @class(['bg-sky-50/70' => $isMe, 'hover:bg-slate-50/70' => ! $isMe])>
                                <td class="px-3 py-3.5 sm:px-5">
                                    <span @class([
                                        'inline-flex h-8 w-8 items-center justify-center rounded-lg text-sm font-extrabold tabular-nums',
                                        'bg-amber-100 text-amber-800' => $rank === 1,
                                        'bg-slate-200 text-slate-700' => $rank === 2,
                                        'bg-orange-100 text-orange-800' => $rank === 3,
                                        'text-slate-500' => $rank > 3,
                                    ])>{{ $rank }}</span>
                                </td>
                                <td class="min-w-0 px-3 py-3.5 sm:px-5">
                                    <div class="flex min-w-0 items-center gap-3">
                                        <span class="flex h-9 w-9 shrink-0 items-center justify-center overflow-hidden rounded-full text-xs font-bold {{ $hidden && ! $isMe ? 'bg-slate-800 text-white' : 'bg-navy-50 text-navy-700' }}">
                                            @if ($hidden && ! $isMe)
                                                ?
                                            @elseif ($entry->user->photoUrl())
                                                <img src="{{ $entry->user->photoUrl() }}" alt="" class="h-full w-full object-cover">
                                            @else
                                                {{ $initials($name) }}
                                            @endif
                                        </span>
                                        <div class="min-w-0">
                                            <p class="font-semibold {{ $hidden && ! $isMe ? 'italic text-slate-500' : 'text-slate-900' }}">
                                                {{ $name }}
                                                @if ($isMe)<span class="text-xs font-normal not-italic text-sky-700">(kamu{{ $hidden ? ', tampil anonim' : '' }})</span>@endif
                                            </p>
                                            <p class="text-xs text-slate-500">{{ $hidden && ! $isMe ? '—' : ($entry->user->province ?? '—') }}</p>
                                            <p class="mt-0.5 text-[11px] tabular-nums text-slate-500 sm:hidden">
                                                @foreach (['twk' => 'TWK', 'tiu' => 'TIU', 'tkp' => 'TKP'] as $category => $label)
                                                    @if ($entry->scoreFor($category) !== null)<span class="{{ $entry->passesSubtest($category) === false ? 'text-danger-600' : '' }}">{{ $label }} {{ $entry->scoreFor($category) }}</span>@if (! $loop->last) · @endif @endif
                                                @endforeach
                                            </p>
                                        </div>
                                    </div>
                                </td>
                                @foreach (['twk', 'tiu', 'tkp'] as $category)
                                    <td class="hidden px-5 py-3.5 text-right tabular-nums sm:table-cell {{ $entry->passesSubtest($category) === false ? 'text-danger-600' : 'text-slate-700' }}">{{ $entry->scoreFor($category) ?? '—' }}</td>
                                @endforeach
                                <td class="px-3 py-3.5 text-right sm:px-5">
                                    <span class="text-base font-extrabold tabular-nums text-slate-900">{{ $entry->score }}</span>
                                    @if ($entry->is_passed !== null)
                                        <span class="mt-0.5 block text-[10px] font-bold sm:hidden {{ $entry->is_passed ? 'text-success-600' : 'text-slate-500' }}">{{ $entry->is_passed ? 'Lolos' : 'Belum' }}</span>
                                    @endif
                                </td>
                                <td class="hidden px-5 py-3.5 sm:table-cell">
                                    @if ($entry->is_passed !== null)
                                        <span class="rounded-full px-2.5 py-0.5 text-xs font-bold {{ $entry->is_passed ? 'bg-success-50 text-success-600' : 'bg-slate-100 text-slate-600' }}">{{ $entry->is_passed ? 'Lolos' : 'Belum' }}</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="p-0"><x-dashboard.empty-state title="Belum ada percobaan resmi." :message="$me->isPeserta() ? 'Jadilah yang pertama mengerjakan tryout ini.' : 'Peringkat muncul setelah peserta menyelesaikan percobaan resmi tryout ini.'" /></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($entries->hasPages())
                <div class="border-t border-slate-200 px-5 py-4">{{ $entries->links() }}</div>
            @endif
        </div>
    @endif

</x-layouts.dashboard>
