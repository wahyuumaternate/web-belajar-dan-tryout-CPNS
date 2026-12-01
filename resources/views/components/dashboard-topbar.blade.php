@props(['title' => 'Dashboard'])

@php
    $topbarUser = auth()->user();
    $topbarRoleLabel = $topbarUser?->roleLabel() ?? 'Pengguna';
    $topbarSection = 'Ruang '.mb_strtolower($topbarRoleLabel);
    $topbarInitials = \Illuminate\Support\Str::of($topbarUser?->name ?? 'U')
        ->explode(' ')
        ->filter()
        ->take(2)
        ->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))
        ->implode('');
@endphp

<header data-scroll-header class="sticky top-0 z-30 shrink-0 h-16 lg:h-[72px] bg-white border-b border-slate-200 flex items-center gap-3 px-4 lg:px-8">
    <button @click="sidebarOpen = true" aria-label="Buka menu navigasi" class="lg:hidden shrink-0 inline-flex items-center justify-center w-10 h-10 rounded-full border border-slate-200 text-slate-900 hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-navy-500/30">
        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3.75 6.75h16.5M3.75 12h16.5M3.75 17.25h16.5" />
        </svg>
    </button>

    <nav aria-label="Breadcrumb" class="flex items-center gap-3 min-w-0 text-sm">
        <a href="{{ route('dashboard') }}" class="hidden sm:inline text-slate-500 hover:text-slate-700 shrink-0">{{ $topbarSection }}</a>
        <svg class="hidden sm:block w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m9 5 7 7-7 7" /></svg>
        <h1 class="font-bold text-slate-900 truncate">{{ $title }}</h1>
    </nav>

    <div class="ml-auto flex items-center gap-3 lg:gap-5">
        <div x-data="{ open: false }" @click.outside="open = false" class="relative">
            <button @click="open = !open" class="flex items-center gap-3 rounded-full hover:bg-slate-50 transition pr-1">
                <span class="w-9 h-9 rounded-full overflow-hidden shrink-0 flex items-center justify-center bg-sky-500 text-white text-xs font-bold">
                    @if ($topbarUser?->photoUrl())
                        <img src="{{ $topbarUser->photoUrl() }}" alt="Foto profil {{ $topbarUser->name }}" class="w-full h-full object-cover">
                    @else
                        {{ $topbarInitials }}
                    @endif
                </span>
                <span class="hidden sm:block text-left leading-tight">
                    <span class="block text-sm font-semibold text-slate-900 truncate max-w-[10rem]">{{ $topbarUser?->name ?? 'Pengguna' }}</span>
                    <span class="block text-xs text-slate-500">{{ $topbarRoleLabel }}</span>
                </span>
                <svg class="hidden sm:block w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                </svg>
            </button>

            <div
                x-show="open"
                x-cloak
                x-transition:enter="transition ease-out duration-150"
                x-transition:enter-start="opacity-0 scale-95"
                x-transition:enter-end="opacity-100 scale-100"
                x-transition:leave="transition ease-in duration-100"
                x-transition:leave-start="opacity-100 scale-100"
                x-transition:leave-end="opacity-0 scale-95"
                class="absolute right-0 mt-2 w-56 rounded-xl border border-slate-200 bg-white py-1.5"
            >
                <div class="px-3.5 py-2.5 border-b border-dashed border-slate-200">
                    <p class="text-sm font-semibold text-slate-900 truncate">{{ $topbarUser?->name ?? 'Pengguna' }}</p>
                    <p class="text-xs text-slate-500 truncate">{{ $topbarUser?->email ?? '' }}</p>
                </div>

                @unless ($topbarUser?->isMahasiswa())
                    <a href="{{ route('profile.edit') }}" class="flex items-center gap-2.5 px-3.5 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17.982 18.725A7.488 7.488 0 0 0 12 15.75a7.488 7.488 0 0 0-5.982 2.975m11.963 0a9 9 0 1 0-11.963 0m11.963 0A8.966 8.966 0 0 1 12 21a8.966 8.966 0 0 1-5.982-2.275M15 9.75a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                        </svg>
                        Profil
                    </a>
                @endunless

                <a href="{{ route('account.edit') }}" class="flex items-center gap-2.5 px-3.5 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9.594 3.94c.09-.542.56-.94 1.11-.94h2.593c.55 0 1.02.398 1.11.94l.213 1.281c.063.374.313.686.645.87.074.04.147.083.22.127.325.196.72.257 1.075.124l1.217-.456a1.125 1.125 0 0 1 1.37.49l1.296 2.247a1.125 1.125 0 0 1-.26 1.431l-1.003.827c-.293.241-.438.613-.43.992a7.723 7.723 0 0 1 0 .255c-.008.378.137.75.43.991l1.004.827c.424.35.534.955.26 1.43l-1.298 2.247a1.125 1.125 0 0 1-1.369.491l-1.217-.456c-.355-.133-.75-.072-1.076.124a6.47 6.47 0 0 1-.22.128c-.331.183-.581.495-.644.869l-.213 1.281c-.09.543-.56.94-1.11.94h-2.594c-.55 0-1.019-.398-1.11-.94l-.213-1.281c-.062-.374-.312-.686-.644-.87a6.52 6.52 0 0 1-.22-.127c-.325-.196-.72-.257-1.076-.124l-1.217.456a1.125 1.125 0 0 1-1.369-.49l-1.297-2.247a1.125 1.125 0 0 1 .26-1.431l1.004-.827c.292-.24.437-.613.43-.991a6.932 6.932 0 0 1 0-.255c.007-.38-.138-.751-.43-.992l-1.004-.827a1.125 1.125 0 0 1-.26-1.43l1.297-2.247a1.125 1.125 0 0 1 1.37-.491l1.216.456c.356.133.751.072 1.076-.124.072-.044.146-.086.22-.128.332-.183.582-.495.644-.869l.214-1.28Z" />
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                    </svg>
                    Pengaturan akun
                </a>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="w-full flex items-center gap-2.5 px-3.5 py-2 text-sm text-danger-600 hover:bg-danger-50">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15m3 0 3-3m0 0-3-3m3 3H9" />
                        </svg>
                        Keluar
                    </button>
                </form>
            </div>
        </div>
    </div>
</header>
