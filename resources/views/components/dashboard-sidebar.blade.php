@props(['active' => 'dashboard'])

@php
    $user = auth()->user();
    $isSuperAdmin = $user?->isSuperAdmin() ?? false;

    $icon = [
        'grid' => '<rect x="3" y="3" width="7" height="9" rx="1" /><rect x="14" y="3" width="7" height="5" rx="1" /><rect x="14" y="12" width="7" height="9" rx="1" /><rect x="3" y="16" width="7" height="5" rx="1" />',
        'user' => '<circle cx="12" cy="8" r="4" /><path d="M4 21a8 8 0 0 1 16 0" />',
        'users' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" /><circle cx="9" cy="7" r="4" /><path d="M22 21v-2a4 4 0 0 0-3-3.87" /><path d="M16 3.13a4 4 0 0 1 0 7.75" />',
        'monitor' => '<rect x="2" y="3" width="20" height="14" rx="2" /><path d="M8 21h8M12 17v4" />',
        'book' => '<path d="M2 4h6a4 4 0 0 1 4 4v13a3 3 0 0 0-3-3H2z" /><path d="M22 4h-6a4 4 0 0 0-4 4v13a3 3 0 0 1 3-3h7z" />',
        'chart' => '<path d="M3 3v18h18" /><path d="M7 16v-3M11 16V9M15 16v-5M19 16V6" />',
        'layers' => '<path d="m12 2 10 5-10 5L2 7l10-5Z" /><path d="m2 17 10 5 10-5" /><path d="m2 12 10 5 10-5" />',
        'building' => '<path d="M3 21h18" /><path d="M5 21V9l7-5 7 5v12" /><path d="M9 21v-6h6v6" />',
        'chat' => '<path d="M14 9a2 2 0 0 1-2 2H6l-4 4V4a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2z" /><path d="M18 9h2a2 2 0 0 1 2 2v11l-4-4h-6a2 2 0 0 1-2-2v-1" />',
        'help' => '<circle cx="12" cy="12" r="10" /><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3" /><path d="M12 17h.01" />',
        'phone' => '<path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.13.96.36 1.9.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.91.34 1.85.57 2.81.7A2 2 0 0 1 22 16.92z" />',
        'clipboard' => '<rect x="8" y="2" width="8" height="4" rx="1" /><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2" /><path d="m9 14 2 2 4-4" />',
        'file' => '<path d="M14.5 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7.5L14.5 2z" /><path d="M14 2v6h6" />',
        'shield' => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" /><path d="m9 12 2 2 4-4" />',
        'user-cog' => '<circle cx="9" cy="7" r="4" /><path d="M3 21v-2a4 4 0 0 1 4-4h4" /><circle cx="18" cy="17" r="2.5" /><path d="M18 13v1.5M18 19.5V21M14 17h1.5M20.5 17H22" />',
        'file-check' => '<path d="M14.5 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7.5L14.5 2z" /><path d="M14 2v6h6" /><path d="m9 15 2 2 4-4" />',
    ];

    $icon += [
        'target' => '<circle cx="12" cy="12" r="10" /><circle cx="12" cy="12" r="6" /><circle cx="12" cy="12" r="2" />',
        'trophy' => '<path d="M8 21h8M12 17v4M7 4h10v5a5 5 0 0 1-10 0z" /><path d="M17 5h3v2a3 3 0 0 1-3 3M7 5H4v2a3 3 0 0 0 3 3" />',
        'news' => '<path d="M4 22h14a2 2 0 0 0 2-2V4a2 2 0 0 0-2-2H8a2 2 0 0 0-2 2v16a2 2 0 0 1-4 0v-9h4" /><path d="M10 6h6M10 10h6M10 14h6" />',
        'gauge' => '<path d="m12 14 4-4" /><path d="M3.34 19a10 10 0 1 1 17.32 0" />',
    ];

    $item = fn (string $key, string $label, string $href, string $iconKey, bool $newTab = false) => ['key' => $key, 'label' => $label, 'href' => $href, 'icon' => $icon[$iconKey], 'new_tab' => $newTab];

    $groups = $isSuperAdmin
        ? [
            ['label' => 'Ruang admin', 'items' => [
                $item('dashboard', 'Dashboard', route('dashboard'), 'grid'),
                $item('laporan', 'Laporan', route('admin.reports.index'), 'chart'),
                $item('peringkat', 'Leaderboard', route('leaderboard'), 'trophy'),
            ]],
            ['label' => 'Tryout & soal', 'items' => [
                $item('bank-soal', 'Bank soal', route('admin.questions.index'), 'clipboard'),
                $item('tryout-admin', 'Tryout', route('admin.quizzes.index'), 'monitor'),
                $item('log-tryout', 'Log tryout', route('admin.tryout-logs.index'), 'file-check'),
                $item('ambang-batas', 'Ambang batas', route('admin.thresholds.index'), 'gauge'),
            ]],
            ['label' => 'Konten', 'items' => [
                $item('materi-admin', 'Materi belajar', route('admin.materi-belajar.index'), 'book'),
                $item('instansi-admin', 'Instansi & formasi', route('admin.agencies.index'), 'building'),
                $item('berita-admin', 'Berita & banner', route('admin.announcements.index'), 'news'),
                $item('faq', 'FAQ', route('admin.faqs.index'), 'help'),
                $item('kontak', 'Kontak CS', route('admin.cs-contacts.index'), 'phone'),
            ]],
            ['label' => 'Pengaturan', 'items' => [
                $item('pengguna', 'Pengguna', route('admin.users.index'), 'users'),
            ]],
        ]
        : [
            ['label' => 'Ruang peserta', 'items' => [
                $item('dashboard', 'Beranda', route('dashboard'), 'grid'),
            ]],
            ['label' => 'Latihan SKD', 'items' => [
                $item('tryout', 'Tryout CAT', route('tryout.index'), 'monitor'),
                $item('materi', 'Materi belajar', route('materi.index'), 'book'),
                $item('hasil', 'Nilai & perkembangan', route('hasil.index'), 'chart'),
                $item('peringkat', 'Leaderboard', route('leaderboard'), 'trophy'),
            ]],
            ['label' => 'Informasi', 'items' => [
                $item('instansi', 'Instansi & formasi', route('instansi.index'), 'target'),
                $item('berita', 'Berita CPNS', route('berita.index'), 'news'),
                $item('bantuan', 'Bantuan', route('help.bantuan'), 'help'),
            ]],
        ];

@endphp

<aside class="hidden lg:flex lg:w-64 lg:shrink-0 lg:flex-col bg-[#0A1640] text-white">
    <div class="px-4 pt-5 pb-4">
        <a href="{{ route('dashboard') }}" class="group flex min-w-0 flex-1 items-center gap-3 rounded-xl p-1.5 transition hover:bg-white/5">
            <span class="flex items-center justify-center h-10 w-10 shrink-0 rounded-xl bg-white/10 ring-1 ring-white/15 overflow-hidden">
                <img src="{{ asset('tongkrongan-it.svg') }}" alt="Logo Tongkrongan IT" class="h-full w-full object-contain p-1">
            </span>
            <div class="leading-tight min-w-0">
                <p class="font-extrabold tracking-wide text-white truncate">TONGKRONGAN IT</p>
                <p class="mt-0.5 truncate text-[11px] text-white/55">Belajar &amp; Tryout SKD CPNS</p>
            </div>
        </a>
    </div>

    <x-dashboard.sidebar-content :groups="$groups" :active="$active" />
</aside>

{{-- Mobile drawer --}}
<div x-show="sidebarOpen" x-cloak class="lg:hidden fixed inset-0 z-40">
    <div
        x-show="sidebarOpen"
        x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
        @click="sidebarOpen = false"
        class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm"
    ></div>

    <div
        x-show="sidebarOpen"
        x-transition:enter="transition ease-out duration-200" x-transition:enter-start="-translate-x-full" x-transition:enter-end="translate-x-0"
        x-transition:leave="transition ease-in duration-150" x-transition:leave-start="translate-x-0" x-transition:leave-end="-translate-x-full"
        class="absolute inset-y-0 left-0 w-72 bg-[#0A1640] text-white flex flex-col shadow-2xl"
    >
        <div class="flex items-center justify-between gap-3 px-4 pt-5 pb-4">
            <a href="{{ route('dashboard') }}" class="group flex min-w-0 flex-1 items-center gap-3 rounded-xl p-1.5 transition hover:bg-white/5">
                <span class="flex items-center justify-center h-10 w-10 shrink-0 rounded-xl bg-white/10 ring-1 ring-white/15 overflow-hidden">
                    <img src="{{ asset('tongkrongan-it.svg') }}" alt="Logo Tongkrongan IT" class="h-full w-full object-contain p-1">
                </span>
                <div class="leading-tight min-w-0">
                    <p class="font-extrabold tracking-wide text-white truncate">TONGKRONGAN IT</p>
                    <p class="mt-0.5 truncate text-[11px] text-white/55">Belajar &amp; Tryout SKD CPNS</p>
                </div>
            </a>
            <button @click="sidebarOpen = false" aria-label="Tutup menu navigasi" class="shrink-0 inline-flex items-center justify-center w-9 h-9 rounded-lg text-white/80 ring-1 ring-white/15 hover:bg-white/10 focus:outline-none focus:ring-2 focus:ring-sky-400/50">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18 18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <x-dashboard.sidebar-content :groups="$groups" :active="$active" />
    </div>
</div>
