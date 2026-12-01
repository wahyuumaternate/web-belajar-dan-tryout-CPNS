@props(['groups', 'active'])

@php
    $sidebarUser = auth()->user();
    $sidebarRoleLabel = $sidebarUser?->roleLabel() ?? 'Pengguna';
    $sidebarInitials = \Illuminate\Support\Str::of($sidebarUser?->name ?? 'U')
        ->explode(' ')
        ->filter()
        ->take(2)
        ->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))
        ->implode('');

    $itemBase = 'group relative flex items-center gap-3 rounded-lg px-2.5 py-2 text-sm font-medium transition-colors duration-200 focus:outline-none focus-visible:ring-2 focus-visible:ring-sky-400/50';
    $itemActive = 'bg-white/10 text-white';
    $itemIdle = 'text-white/65 hover:bg-white/5 hover:text-white';
    $tileBase = 'flex h-8 w-8 shrink-0 items-center justify-center rounded-lg transition-colors duration-200';
    $svgAttributes = 'class="w-[18px] h-[18px]" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"';
@endphp

<nav
    data-sidebar-animate
    x-data
    x-init="
        const saved = sessionStorage.getItem('sidebar-scroll');
        if (saved !== null) {
            $el.scrollTop = Number(saved);
        } else {
            const active = $el.querySelector('[aria-current=page]');
            if (active) {
                $el.scrollTop = active.offsetTop - $el.clientHeight / 2;
            }
        }
    "
    @scroll.debounce.100ms="sessionStorage.setItem('sidebar-scroll', $el.scrollTop)"
    class="relative flex-1 overflow-y-auto px-4 pb-6 pt-2 space-y-6 [scrollbar-width:thin] [scrollbar-color:rgb(255_255_255/0.15)_transparent]"
>
    @foreach ($groups as $group)
        <div>
            <p class="mb-2 px-2.5 text-[10px] font-bold uppercase tracking-[0.16em] text-white/40">{{ $group['label'] }}</p>
            <div class="space-y-0.5">
                @foreach ($group['items'] as $item)
                    @php $isActive = $active === $item['key']; @endphp
                    <a
                        href="{{ $item['href'] }}"
                        class="{{ $itemBase }} {{ $isActive ? $itemActive : $itemIdle }}"
                        @if ($isActive) aria-current="page" @endif
                        @if (! empty($item['new_tab'])) target="_blank" rel="noopener" @endif
                    >
                        @if ($isActive)
                            <span class="absolute -left-4 top-1/2 h-6 w-1 -translate-y-1/2 rounded-r-full bg-sky-400" aria-hidden="true"></span>
                        @endif
                        <span class="{{ $tileBase }} {{ $isActive ? 'bg-sky-500 text-white' : 'bg-white/5 text-white/70 group-hover:bg-white/10 group-hover:text-white' }}">
                            <svg {!! $svgAttributes !!}>{!! $item['icon'] !!}</svg>
                        </span>
                        <span class="truncate">{{ $item['label'] }}</span>
                        @if (! empty($item['new_tab']))
                            <svg class="ml-auto h-3.5 w-3.5 shrink-0 text-white/40 group-hover:text-white" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M7 17 17 7M8 7h9v9" /></svg>
                            <span class="sr-only">(buka di tab baru)</span>
                        @elseif ($isActive)
                            <svg class="ml-auto h-4 w-4 shrink-0 text-sky-300" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="m9 18 6-6-6-6" /></svg>
                        @endif
                    </a>
                @endforeach
            </div>
        </div>
    @endforeach
</nav>

{{-- Kartu pengguna --}}
<div class="px-4 pb-4 pt-3 border-t border-white/10">
    <div class="flex items-center gap-3 rounded-xl bg-white/5 p-2.5 ring-1 ring-white/10">
        <span class="flex h-10 w-10 shrink-0 items-center justify-center overflow-hidden rounded-full bg-sky-500 text-xs font-bold text-white">
            @if ($sidebarUser?->photoUrl())
                <img src="{{ $sidebarUser->photoUrl() }}" alt="Foto profil {{ $sidebarUser->name }}" class="h-full w-full object-cover">
            @else
                {{ $sidebarInitials }}
            @endif
        </span>
        <div class="min-w-0 flex-1 leading-tight">
            <p class="truncate text-sm font-semibold text-white">{{ $sidebarUser?->name ?? 'Pengguna' }}</p>
            <p class="mt-0.5 truncate text-[11px] text-white/50">{{ $sidebarRoleLabel }}</p>
        </div>

        @php $isAccountActive = $active === 'akun'; @endphp
        <a
            href="{{ route('account.edit') }}"
            title="Pengaturan akun"
            aria-label="Pengaturan akun"
            @if ($isAccountActive) aria-current="page" @endif
            class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg transition {{ $isAccountActive ? 'bg-sky-500 text-white' : 'text-white/60 hover:bg-white/10 hover:text-white' }}"
        >
            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M12.22 2h-.44a2 2 0 0 0-2 2v.18a2 2 0 0 1-1 1.73l-.43.25a2 2 0 0 1-2 0l-.15-.08a2 2 0 0 0-2.73.73l-.22.38a2 2 0 0 0 .73 2.73l.15.1a2 2 0 0 1 1 1.72v.51a2 2 0 0 1-1 1.74l-.15.09a2 2 0 0 0-.73 2.73l.22.38a2 2 0 0 0 2.73.73l.15-.08a2 2 0 0 1 2 0l.43.25a2 2 0 0 1 1 1.73V20a2 2 0 0 0 2 2h.44a2 2 0 0 0 2-2v-.18a2 2 0 0 1 1-1.73l.43-.25a2 2 0 0 1 2 0l.15.08a2 2 0 0 0 2.73-.73l.22-.39a2 2 0 0 0-.73-2.73l-.15-.08a2 2 0 0 1-1-1.74v-.5a2 2 0 0 1 1-1.74l.15-.09a2 2 0 0 0 .73-2.73l-.22-.38a2 2 0 0 0-2.73-.73l-.15.08a2 2 0 0 1-2 0l-.43-.25a2 2 0 0 1-1-1.73V4a2 2 0 0 0-2-2z" /><circle cx="12" cy="12" r="3" /></svg>
        </a>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button
                type="submit"
                title="Keluar"
                aria-label="Keluar"
                class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-rose-300 transition hover:bg-rose-500/15 hover:text-rose-200"
            >
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4" /><path d="m16 17 5-5-5-5" /><path d="M21 12H9" /></svg>
            </button>
        </form>
    </div>
</div>
