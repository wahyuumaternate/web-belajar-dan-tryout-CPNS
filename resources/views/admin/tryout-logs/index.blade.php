<x-layouts.dashboard active="log-tryout" title="Log Tryout">

    @php
        $selectClass = 'rounded-lg border border-slate-200 bg-white pl-3 pr-9 py-2.5 text-sm text-slate-700 focus:outline-none focus:ring-2 focus:ring-navy-500/20 focus:border-navy-500';
        $tones = [
            'navy' => 'bg-navy-50 text-navy-700 ring-navy-200',
            'success' => 'bg-success-50 text-success-600 ring-success-600/20',
            'amber' => 'bg-amber-50 text-amber-700 ring-amber-200',
            'danger' => 'bg-danger-50 text-danger-600 ring-danger-600/20',
            'neutral' => 'bg-slate-100 text-slate-600 ring-slate-200',
        ];
        $formatDuration = function (int $seconds): string {
            $minutes = intdiv($seconds, 60);

            return $minutes > 0 ? $minutes.' mnt '.($seconds % 60).' dtk' : $seconds.' dtk';
        };
    @endphp

    <x-dashboard.page-heading title="Log Tryout" subtitle="Pantau semua percobaan tryout peserta: yang sedang berlangsung, pelanggaran, cara pengiriman, dan waktu tanpa sinyal kehadiran.">
        <label x-data="{ auto: localStorage.getItem('tryoutLogAutoRefresh') === '1', timer: null }"
               x-init="$watch('auto', value => { localStorage.setItem('tryoutLogAutoRefresh', value ? '1' : '0'); clearTimeout(timer); if (value) timer = setTimeout(() => location.reload(), 30000) }); if (auto) timer = setTimeout(() => location.reload(), 30000)"
               class="inline-flex cursor-pointer items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50 whitespace-nowrap">
            <input type="checkbox" x-model="auto" class="rounded border-slate-300 text-navy-700 focus:ring-navy-500">
            Segarkan otomatis (30 dtk)
        </label>
    </x-dashboard.page-heading>

    <div class="grid sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-6">
        <x-dashboard.stat-card label="Sedang Berlangsung" :value="$stats['ongoing']" tone="navy">
            <x-slot:icon><rect x="2" y="3" width="20" height="14" rx="2" /><path d="M8 21h8M12 17v4" /></x-slot:icon>
        </x-dashboard.stat-card>
        <x-dashboard.stat-card label="Selesai Hari Ini" :value="$stats['finishedToday']" tone="success">
            <x-slot:icon><path d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" /></x-slot:icon>
        </x-dashboard.stat-card>
        <x-dashboard.stat-card label="Pelanggaran Hari Ini" :value="$stats['violationsToday']" tone="amber">
            <x-slot:icon><path d="M12 9v4m0 4h.01M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0Z" /></x-slot:icon>
        </x-dashboard.stat-card>
        <x-dashboard.stat-card label="Dihentikan karena Pelanggaran" :value="$stats['forcedToday']" tone="danger">
            <x-slot:icon><path d="M18.364 18.364A9 9 0 0 0 5.636 5.636m12.728 12.728A9 9 0 0 1 5.636 5.636m12.728 12.728L5.636 5.636" /></x-slot:icon>
        </x-dashboard.stat-card>
    </div>

    <div class="rounded-2xl bg-white border border-slate-200 overflow-hidden">
        <x-dashboard.table-search :value="$filters['q']" placeholder="Cari nama atau email peserta...">
            <x-slot:filters>
                <select name="quiz" @change="$el.form.submit()" class="{{ $selectClass }}" aria-label="Tryout">
                    <option value="">Semua Tryout</option>
                    @foreach ($quizzes as $quiz)
                        <option value="{{ $quiz->id }}" @selected($filters['quiz'] === $quiz->id)>{{ $quiz->title }}</option>
                    @endforeach
                </select>
                <select name="status" @change="$el.form.submit()" class="{{ $selectClass }}" aria-label="Status">
                    <option value="">Semua Status</option>
                    @foreach (\App\Http\Controllers\Admin\TryoutLogController::STATUS_FILTERS as $value => $label)
                        <option value="{{ $value }}" @selected($filters['status'] === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <select name="submit" @change="$el.form.submit()" class="{{ $selectClass }}" aria-label="Cara pengiriman">
                    <option value="">Semua Pengiriman</option>
                    @foreach (\App\Http\Controllers\Admin\TryoutLogController::SUBMIT_FILTERS as $value => $label)
                        <option value="{{ $value }}" @selected($filters['submit'] === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <input type="date" name="date" value="{{ $filters['date']?->format('Y-m-d') }}" @change="$el.form.submit()" class="{{ $selectClass }} pr-3" aria-label="Tanggal mulai">
                <label class="inline-flex items-center gap-2 text-sm text-slate-700">
                    <input type="checkbox" name="flagged" value="1" @checked($filters['flagged']) @change="$el.form.submit()" class="rounded border-slate-300 text-navy-700 focus:ring-navy-500">
                    Hanya yang bermasalah
                </label>
            </x-slot:filters>
        </x-dashboard.table-search>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500 border-b border-slate-200">
                    <tr>
                        <th class="px-5 py-3.5">Peserta</th>
                        <th class="px-5 py-3.5">Tryout</th>
                        <th class="px-5 py-3.5">Waktu</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5 text-center">Pelanggaran</th>
                        <th class="px-5 py-3.5">Tanpa sinyal</th>
                        <th class="px-5 py-3.5 text-right">Nilai</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($attempts as $attempt)
                        @php
                            $state = $attempt->monitoringState();
                            $user = $attempt->user;
                        @endphp
                        <tr @class(['transition-colors hover:bg-slate-50/70', 'bg-danger-50/40' => $attempt->wasSubmittedForViolation()])>
                            <td class="px-5 py-4">
                                <div class="flex items-center gap-3">
                                    <span class="flex h-9 w-9 shrink-0 items-center justify-center overflow-hidden rounded-full border border-slate-200 bg-navy-50 text-sm font-semibold text-navy-700">
                                        @if ($user->photoUrl())
                                            <img src="{{ $user->photoUrl() }}" alt="" class="h-full w-full object-cover">
                                        @else
                                            {{ strtoupper(substr($user->name, 0, 1)) }}
                                        @endif
                                    </span>
                                    <div class="min-w-0">
                                        <a href="{{ route('admin.users.show', $user) }}" class="block truncate font-semibold text-slate-900 hover:text-navy-700 hover:underline">{{ $user->name }}</a>
                                        <p class="truncate text-xs text-slate-400">{{ $user->email }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-4">
                                <p class="font-semibold text-slate-800">{{ $attempt->quiz->title }}</p>
                                <p class="text-xs text-slate-500">Percobaan {{ $attempt->attempt_number }} · {{ $attempt->attemptTypeLabel() }}</p>
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap text-xs text-slate-600">
                                @if ($attempt->hasBegun())
                                    <p>Mulai {{ $attempt->started_at->locale('id')->translatedFormat('j M Y, H:i') }}</p>
                                    @if ($attempt->isFinished())
                                        <p>Selesai {{ $attempt->submitted_at?->format('H:i') }} ({{ (int) $attempt->started_at->diffInMinutes($attempt->submitted_at) }} mnt)</p>
                                    @elseif (! $attempt->isExpired())
                                        <p class="font-semibold text-navy-700">Sisa {{ $formatDuration((int) now()->diffInSeconds($attempt->deadlineAt())) }}</p>
                                    @endif
                                @else
                                    <p>Dibuka {{ $attempt->created_at->locale('id')->translatedFormat('j M Y, H:i') }}</p>
                                @endif
                            </td>
                            <td class="px-5 py-4">
                                <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 whitespace-nowrap {{ $tones[$state['tone']] }}">{{ $state['label'] }}</span>
                                @if ($attempt->isOngoing() && $attempt->hasBegun())
                                    <p class="mt-1 text-xs text-slate-500">
                                        @if ($attempt->left_at)
                                            Keluar sejak {{ $attempt->left_at->format('H:i:s') }}
                                        @elseif ($attempt->last_seen_at)
                                            Sinyal terakhir {{ $attempt->last_seen_at->locale('id')->diffForHumans() }}
                                        @endif
                                    </p>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-center">
                                <span @class([
                                    'inline-flex min-w-8 items-center justify-center rounded-full px-2 py-0.5 text-xs font-bold tabular-nums',
                                    'bg-slate-100 text-slate-500' => $attempt->violation_count === 0,
                                    'bg-amber-100 text-amber-800' => $attempt->violation_count > 0 && $attempt->violation_count <= \App\Models\QuizAttempt::MAX_VIOLATION_WARNINGS,
                                    'bg-danger-600 text-white' => $attempt->violation_count > \App\Models\QuizAttempt::MAX_VIOLATION_WARNINGS,
                                ])>{{ $attempt->violation_count }}</span>
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap text-xs {{ $attempt->unmonitored_seconds > 0 ? 'font-semibold text-amber-700' : 'text-slate-400' }}">
                                {{ $attempt->unmonitored_seconds > 0 ? $formatDuration($attempt->unmonitored_seconds) : '—' }}
                            </td>
                            <td class="px-5 py-4 text-right">
                                @if ($attempt->isFinished())
                                    <p class="font-extrabold tabular-nums text-slate-900">{{ $attempt->score }}</p>
                                    <p class="text-xs {{ $attempt->is_passed ? 'text-success-600' : ($attempt->is_passed === false ? 'text-danger-600' : 'text-slate-500') }}">{{ $attempt->resultLabel() }}</p>
                                @else
                                    <span class="text-slate-400">—</span>
                                @endif
                            </td>
                            <td class="px-5 py-4">
                                <div class="flex items-center justify-end gap-1.5">
                                    @if ($attempt->isFinished())
                                        <x-icon-button :href="route('tryout.result', $attempt)" icon="eye" label="Lihat pembahasan" />
                                    @endif
                                    <x-icon-button :href="route('admin.users.show', $user)" icon="chart" label="Riwayat peserta" tone="neutral" />
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="p-0"><x-dashboard.empty-state title="Belum ada percobaan tryout yang cocok." /></td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($attempts->hasPages())
            <div class="px-5 py-4 border-t border-slate-200">{{ $attempts->links() }}</div>
        @endif
    </div>

    <p class="mt-3 text-xs text-slate-500">
        Pelanggaran mencakup keluar layar penuh, pindah tab atau aplikasi, dan memuat ulang halaman. Setelah {{ \App\Models\QuizAttempt::MAX_VIOLATION_WARNINGS }} peringatan, pelanggaran berikutnya membuat tryout dikirim otomatis.
        “Tanpa sinyal” adalah lama halaman tryout tidak melapor ke server padahal peserta tidak tercatat keluar.
    </p>

</x-layouts.dashboard>
