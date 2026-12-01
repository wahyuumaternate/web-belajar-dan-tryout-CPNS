@props(['title' => 'Ujian'])

<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $title }} - {{ config('app.name', 'LMS Prodi Informatika') }}</title>
        <meta name="robots" content="noindex, nofollow">

        <link rel="icon" type="image/png" href="{{ asset('Logo_Universitas_Khairun.png') }}">

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body
        class="font-sans antialiased bg-slate-100 select-none"
        oncontextmenu="return false"
        oncopy="return false"
        oncut="return false"
        onpaste="return false"
    >
        {{ $slot }}
    </body>
</html>
