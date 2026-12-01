@props(['active' => 'dashboard', 'title' => 'Dashboard'])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $title }} - {{ config('app.name', 'LMS Prodi Informatika') }}</title>
        <meta name="robots" content="noindex, nofollow">

        <!-- Favicon -->
        <link rel="icon" type="image/png" href="{{ asset('Logo_Universitas_Khairun.png') }}">
        <link rel="shortcut icon" type="image/png" href="{{ asset('Logo_Universitas_Khairun.png') }}">
        <link rel="apple-touch-icon" href="{{ asset('Logo_Universitas_Khairun.png') }}">

        <script>document.documentElement.classList.add('js');</script>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="dashboard-ui font-sans antialiased bg-slate-50">
        <div x-data="{ sidebarOpen: false }" class="h-screen flex overflow-hidden">
            <x-dashboard-sidebar :active="$active" />

            <div data-scroll-container class="relative flex-1 flex flex-col min-w-0 overflow-y-auto bg-slate-50">
                <x-dashboard-topbar :title="$title" />

                @isset($header)
                    <div class="shrink-0 px-4 lg:px-8 pt-6">
                        {{ $header }}
                    </div>
                @endisset

                <main data-reveal-auto class="flex-1 px-4 lg:px-8 py-6 lg:py-8">
                    <x-flash />
                    {{ $slot }}
                </main>

                <footer class="shrink-0 px-4 lg:px-8 pb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1 text-xs text-slate-500">
                    <p>&copy; {{ now()->year }} Program Studi Informatika</p>
                    <p>LMS PRODI INFORMATIKA &middot; Learning Management System</p>
                </footer>
            </div>
        </div>

        <x-confirm-dialog />

        <button
            type="button"
            data-back-to-top
            aria-label="Kembali ke atas"
            class="fixed bottom-6 right-6 z-50 flex items-center justify-center w-12 h-12 rounded-full bg-sky-500 text-white shadow-lg shadow-sky-500/30 hover:bg-sky-600"
        >
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 15.75 7.5-7.5 7.5 7.5" /></svg>
        </button>
    </body>
</html>
