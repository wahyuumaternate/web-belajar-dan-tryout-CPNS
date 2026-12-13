<x-layouts.dashboard active="pengguna" :title="$user->name">

    <x-dashboard.breadcrumb :items="['Pengguna' => route('admin.users.index'), $user->name => null]" />

    <x-dashboard.page-hero :badge="$user->roleLabel()" :title="$user->name" :subtitle="$user->email">
        <x-dashboard.hero-figure label="Tryout selesai" :value="$stats['finished']" />
        <x-dashboard.hero-figure label="Nilai tertinggi" :value="$stats['best'] ?? '—'" hint="Tryout SKD lengkap" />
        <x-dashboard.hero-figure label="Rata-rata total" :value="$stats['average'] ?? '—'" />
        <x-dashboard.hero-figure label="Lolos ambang batas" :value="$stats['passed'].' / '.$stats['full']" />
        <x-slot:actions>
            @if ($user->isPending())
                <form method="POST" action="{{ route('admin.users.approve', $user) }}">
                    @csrf
                    <button type="submit" class="rounded-lg bg-emerald-500 px-4 py-2.5 text-sm font-bold text-white hover:bg-emerald-600">Setujui</button>
                </form>
            @endif
            <a href="{{ route('admin.users.edit', $user) }}" class="rounded-lg bg-white px-4 py-2.5 text-sm font-bold text-navy-800 hover:bg-sky-50">Ubah pengguna</a>
        </x-slot:actions>
    </x-dashboard.page-hero>

    <div class="mt-6 grid gap-6 xl:grid-cols-3">
        <x-dashboard.card title="Data pengguna" class="xl:col-span-1">
            @php
                $details = [
                    'Status' => null,
                    'Email' => $user->email,
                    'WhatsApp' => $user->whatsapp,
                    'Pendidikan' => $user->educationLabel(),
                    'Jurusan' => $user->major,
                    'Provinsi' => $user->province,
                    'Masuk dengan Google' => $user->google_id ? 'Ya' : 'Tidak',
                    'Email terverifikasi' => $user->email_verified_at ? 'Ya' : 'Belum',
                    'Terdaftar' => $user->created_at?->locale('id')->translatedFormat('j F Y, H:i'),
                    'Materi diselesaikan' => $completedMaterialCount,
                ];
            @endphp
            <dl class="divide-y divide-slate-100 text-sm">
                @foreach ($details as $label => $value)
                    <div class="flex items-start justify-between gap-4 py-2.5 first:pt-0">
                        <dt class="shrink-0 text-slate-500">{{ $label }}</dt>
                        <dd class="min-w-0 break-words text-right font-semibold text-slate-800">
                            @if ($label === 'Status')
                                @if ($user->isPending())
                                    <span class="inline-flex items-center rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-semibold text-amber-700 ring-1 ring-amber-200">Menunggu</span>
                                @else
                                    <x-dashboard.status-dot :active="$user->status === 'aktif'" :label="$user->statusLabel()" />
                                @endif
                            @else
                                {{ filled($value) ? $value : '—' }}
                            @endif
                        </dd>
                    </div>
                @endforeach
            </dl>

            <h4 class="mt-5 text-xs font-bold uppercase tracking-wide text-slate-500">Instansi incaran</h4>
            @if ($user->targetAgencies->isEmpty())
                <p class="mt-2 text-sm text-slate-500">Belum memilih instansi incaran.</p>
            @else
                <ul class="mt-2 space-y-1.5">
                    @foreach ($user->targetAgencies as $agency)
                        <li class="rounded-lg bg-slate-50 px-3 py-2 text-sm font-semibold text-slate-700">{{ $agency->name }}</li>
                    @endforeach
                </ul>
            @endif
        </x-dashboard.card>

        <div class="min-w-0 xl:col-span-2">
            <x-dashboard.score-chart :attempts="$progressHistory" empty-message="Grafik tampil setelah pengguna ini menyelesaikan minimal dua tryout SKD lengkap." />
        </div>
    </div>

    <section class="mt-6">
        <div class="mb-3 flex flex-wrap items-baseline justify-between gap-2">
            <h2 class="text-base font-extrabold tracking-tight text-slate-900">Riwayat tryout</h2>
            @if ($ongoingCount > 0)
                <p class="text-xs text-slate-500">{{ $ongoingCount }} percobaan masih berlangsung dan belum dinilai.</p>
            @endif
        </div>

        @if ($attempts->isEmpty())
            <div class="rounded-2xl border border-slate-200 bg-white">
                <x-dashboard.empty-state title="Belum ada tryout yang selesai." message="Riwayat nilai muncul setelah pengguna ini menyelesaikan tryout." />
            </div>
        @else
            <ul class="space-y-3">
                @foreach ($attempts as $attempt)
                    <x-dashboard.attempt-card :attempt="$attempt" show-conduct />
                @endforeach
            </ul>
            <p class="mt-3 text-xs text-slate-500">Garis gelap pada bilah menandai ambang batas subtes. Buka “Pembahasan” untuk melihat jawaban pengguna per soal.</p>
            @if ($attempts->hasPages())
                <div class="mt-4">{{ $attempts->links() }}</div>
            @endif
        @endif
    </section>

</x-layouts.dashboard>
