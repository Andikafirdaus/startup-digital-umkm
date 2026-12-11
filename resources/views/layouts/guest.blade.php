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
<body class="font-sans text-brown antialiased bg-cream-100 min-h-screen flex flex-col justify-center items-center py-12 px-4 sm:px-6 lg:px-8">
    <div class="w-full max-w-md">
        <div class="text-center mb-8">
            <a href="{{ route('home') }}" class="inline-flex flex-col items-center gap-2.5 group">
                <div class="w-16 h-16 rounded-2xl bg-cream-50 flex items-center justify-center overflow-hidden shadow-warm group-hover:scale-105 transition-transform">
                    <img src="{{ asset('images/logo-icon.png') }}" alt="Logo Toples Lokal" class="w-14 h-14 object-contain" />
                </div>
                <div>
                    <span class="font-serif font-bold text-2xl text-brown-900 block">{{ config('topleslokal.name') }}</span>
                    <span class="text-xs text-brown-500">{{ config('topleslokal.tagline') }}</span>
                </div>
            </a>
        </div>

        <div class="bg-white p-8 rounded-3xl shadow-warm-lg border border-cream-200">
            {{ $slot }}
        </div>

        <div class="text-center mt-6">
            <a href="{{ route('home') }}" class="text-xs text-brown-500 hover:text-terracotta">
                ← Kembali ke Beranda
            </a>
        </div>
    </div>
</body>
</html>

