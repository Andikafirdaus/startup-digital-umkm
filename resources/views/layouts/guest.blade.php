<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('topleslokal.name', 'Toples Lokal') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('images/favicon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans antialiased bg-cream-50 text-brown">
    <div class="grid min-h-screen lg:grid-cols-2">
        <aside class="relative hidden overflow-hidden bg-brown-900 p-12 text-cream-100 lg:flex lg:flex-col lg:justify-between">
            <div class="absolute -right-24 -top-24 h-80 w-80 rounded-full bg-terracotta-600/35" aria-hidden="true"></div>
            <div class="absolute bottom-40 right-16 h-36 w-36 rounded-full bg-sage-500/45" aria-hidden="true"></div>
            <div class="absolute -bottom-16 -left-16 h-56 w-56 rounded-full bg-terracotta-400/25" aria-hidden="true"></div>
            <a href="{{ route('home') }}" class="relative inline-flex items-center gap-3">
                <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-cream-100 p-1"><img src="{{ asset('images/logo-icon.png') }}" alt="Logo Toples Lokal" class="h-full w-full object-contain"></span>
                <span class="font-serif text-2xl font-bold text-cream-50">Toples Lokal</span>
            </a>
            <div class="relative max-w-md">
                <p class="text-xs font-bold tracking-widest text-terracotta-light">DARI DAPUR TETANGGA, UNTUK MEJA ANDA</p>
                <h2 class="mt-4 font-serif text-4xl font-bold leading-tight text-cream-50 xl:text-5xl">{{ $panelTitle }}</h2>
                <p class="mt-5 text-base leading-relaxed text-cream-300">{{ $panelText }}</p>
            </div>
            <div class="relative h-12"></div>
        </aside>
        <main class="flex min-h-screen flex-col justify-center px-6 py-10 sm:px-12 lg:px-16">
            <div class="mx-auto w-full max-w-md space-y-5">
                <a href="{{ route('home') }}" class="inline-flex items-center gap-2 text-sm font-semibold text-brown-600 hover:text-terracotta-dark lg:hidden"><span class="flex h-10 w-10 items-center justify-center rounded-xl bg-cream-100 p-1"><img src="{{ asset('images/logo-icon.png') }}" alt="Logo Toples Lokal" class="h-full w-full object-contain"></span><span class="font-serif text-xl font-bold text-brown-900">Toples Lokal</span></a>
                <a href="{{ route('home') }}" class="text-sm font-semibold text-brown-600 hover:text-terracotta-dark">Kembali ke Beranda</a>
                {{ $slot }}
            </div>
        </main>
    </div>
</body>
</html> 

