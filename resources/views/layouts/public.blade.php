<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ isset($title) ? $title . ' — ' : '' }}{{ config('topleslokal.name', 'Toples Lokal') }}</title>
    <meta name="description" content="{{ config('topleslokal.tagline') }}">
    <link rel="icon" type="image/png" href="{{ asset('images/favicon.png') }}">

    <!-- Google Fonts: Playfair Display (serif) + Plus Jakarta Sans (sans) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,500;0,600;0,700;1,500&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    {{ $styles ?? '' }}
</head>
<body class="font-sans antialiased bg-cream-50 text-brown min-h-screen flex flex-col">

    {{-- Navbar Publik --}}
    @include('layouts.partials.public-navbar')

    {{-- Konten Utama --}}
    <main class="flex-grow">
        {{ $slot }}
    </main>

    {{-- Footer Publik --}}
    @include('layouts.partials.public-footer')

    {{ $scripts ?? '' }}
</body>
</html>
