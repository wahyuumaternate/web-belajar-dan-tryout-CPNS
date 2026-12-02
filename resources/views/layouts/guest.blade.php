<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'Tongkrongan IT') }} - Belajar & Tryout SKD CPNS</title>
    <meta name="robots" content="noindex, nofollow">
    <meta name="description" content="Tongkrongan IT: platform belajar dan tryout SKD CPNS gratis dengan sistem CAT, pembahasan, dan leaderboard.">

    <!-- Open Graph -->
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Tongkrongan IT">
    <meta property="og:title" content="{{ config('app.name', 'Tongkrongan IT') }} - Belajar & Tryout SKD CPNS">
    <meta property="og:description" content="Tongkrongan IT: platform belajar dan tryout SKD CPNS gratis dengan sistem CAT, pembahasan, dan leaderboard.">
    <meta property="og:image" content="{{ asset('assets/open-graph.png') }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:locale" content="id_ID">

    <!-- Favicon -->
    <link rel="icon" type="image/svg+xml" href="{{ asset('tongkrongan-it.svg') }}">
    <link rel="shortcut icon" type="image/svg+xml" href="{{ asset('tongkrongan-it.svg') }}">
    <link rel="apple-touch-icon" href="{{ asset('tongkrongan-it.svg') }}">

    <script>document.documentElement.classList.add('js');</script>

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

    <!-- Scripts -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="font-sans text-slate-900 antialiased bg-slate-50">
    <div class="min-h-screen flex flex-col lg:flex-row">

        {{-- Left panel --}}
        <div class="hidden lg:flex relative overflow-hidden bg-[#0B1A4A] bg-[radial-gradient(ellipse_at_85%_35%,#2F63EA_0%,#1E44B8_28%,#132C7A_58%,#0B1A4A_100%)] text-white lg:w-[560px] xl:w-[600px] lg:shrink-0 flex-col justify-between px-12 py-12">
            <div class="absolute left-0 top-24 h-40 w-72 bg-[radial-gradient(rgb(255_255_255/0.22)_1.5px,transparent_1.5px)] [background-size:22px_22px] [mask-image:linear-gradient(to_right,black,transparent)]" aria-hidden="true"></div>

            <a href="{{ route('login') }}" class="relative z-10 flex items-center gap-3">
                <span class="flex items-center justify-center h-10 w-10 shrink-0 rounded-xl bg-white/10 ring-1 ring-white/15 overflow-hidden">
                    <img src="{{ asset('tongkrongan-it.svg') }}" alt="Logo Tongkrongan IT" class="h-full w-full object-contain p-1">
                </span>
                <div class="leading-tight">
                    <p class="font-extrabold tracking-wide">TONGKRONGAN IT</p>
                    <p class="text-xs text-white/60">Belajar & Tryout SKD CPNS</p>
                </div>
            </a>

            <div class="relative z-10" data-reveal="left">
                <span class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3.5 py-1.5 text-xs font-medium ring-1 ring-white/15 backdrop-blur">
                    <span class="w-1.5 h-1.5 rounded-full bg-amber-400"></span>
                    Tryout SKD CPNS · Gratis
                </span>

                <h2 class="mt-6 text-4xl font-extrabold leading-[1.1] tracking-tight">
                    Latihan rutin,<br>lolos ambang batas SKD.
                </h2>
                <p class="mt-4 max-w-sm text-white/70 leading-relaxed">
                    Tryout CAT TWK, TIU, dan TKP lengkap dengan pembahasan, analisis subkategori, dan leaderboard per instansi.
                </p>

                <ul class="mt-8 space-y-3" data-reveal-stagger="150" data-reveal-child="left">
                    @foreach (['Tryout CAT format baku 110 soal, 100 menit', 'Cek lolos ambang batas per subtes', 'Bandingkan nilai dengan pengincar instansi yang sama'] as $benefit)
                        <li class="flex items-center gap-3 rounded-xl bg-white/[0.07] px-4 py-3 ring-1 ring-white/10 backdrop-blur">
                            <span class="flex items-center justify-center w-6 h-6 shrink-0 rounded-full bg-sky-500 text-white">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m5 13 4 4L19 7" /></svg>
                            </span>
                            <span class="text-sm font-medium text-white/90">{{ $benefit }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>

            <p class="relative z-10 text-xs text-white/50">
                &copy; {{ date('Y') }} Tongkrongan IT
            </p>
        </div>

        {{-- Right panel --}}
        <div class="flex-1 flex items-center justify-center px-6 py-12 sm:px-10">
            <div class="w-full max-w-md">
                <a href="{{ route('login') }}" class="lg:hidden flex items-center gap-3 mb-8">
                    <span class="flex items-center justify-center h-10 w-10 shrink-0 rounded-xl bg-[#0B1A4A] overflow-hidden">
                        <img src="{{ asset('tongkrongan-it.svg') }}" alt="Logo Tongkrongan IT" class="h-full w-full object-contain p-1">
                    </span>
                    <div class="leading-tight">
                        <p class="font-extrabold text-lg text-slate-900">TONGKRONGAN IT</p>
                        <p class="text-xs text-slate-500">Belajar & Tryout SKD CPNS</p>
                    </div>
                </a>

                <div class="rounded-2xl bg-white p-6 sm:p-8 ring-1 ring-slate-200 shadow-xl shadow-slate-200/60" data-reveal="up">
                    {{ $slot }}
                </div>
            </div>
        </div>
    </div>
</body>

</html>
