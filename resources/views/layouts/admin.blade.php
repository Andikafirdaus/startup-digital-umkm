<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ isset($title) ? $title . ' — ' : '' }}Admin — {{ config('topleslokal.name') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('images/favicon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans antialiased bg-cream-50 text-brown min-h-screen flex" x-data="{ sidebarOpen: false }">

    {{-- Backdrop mobile --}}
    <div x-show="sidebarOpen" @click="sidebarOpen=false" x-transition.opacity class="fixed inset-0 z-40 bg-brown-900/40 lg:hidden"></div>

    {{-- Sidebar --}}
    <aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
           class="fixed inset-y-0 left-0 z-50 w-64 shrink-0 bg-brown-900 text-cream-100 flex flex-col transition-transform duration-200 lg:static lg:translate-x-0 shadow-warm-lg">
        <div class="h-20 flex items-center justify-between px-6 border-b border-brown-800">
            <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-xl bg-cream-100 flex items-center justify-center overflow-hidden"><img src="{{ asset('images/logo-icon.png') }}" alt="Logo Toples Lokal" class="w-8 h-8 object-contain"></div>
                <div>
                    <span class="font-serif font-bold text-base text-cream-50 block leading-tight">{{ config('topleslokal.name') }}</span>
                    <span class="text-[10px] text-cream-200/60 uppercase tracking-wider block">Panel Admin</span>
                </div>
            </a>
            <button @click="sidebarOpen = false" class="lg:hidden text-cream-200/60 hover:text-white">✕</button>
        </div>

        <nav class="flex-grow px-4 py-6 space-y-1.5 overflow-y-auto text-xs">
            <div class="px-3 py-1 text-[10px] uppercase font-semibold text-cream-200/40 tracking-wider">Utama</div>
            <a href="{{ route('admin.dashboard') }}"
               class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium transition-colors {{ request()->routeIs('admin.dashboard') ? 'bg-terracotta text-white' : 'text-cream-200/80 hover:bg-brown-800 hover:text-white' }}">
                Dashboard
            </a>

            <div class="pt-4 px-3 py-1 text-[10px] uppercase font-semibold text-cream-200/40 tracking-wider">Katalog</div>
            <a href="{{ route('admin.categories.index') }}"
               class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium transition-colors {{ request()->routeIs('admin.categories.*') ? 'bg-terracotta text-white' : 'text-cream-200/80 hover:bg-brown-800 hover:text-white' }}">
                Kategori
            </a>
            <a href="{{ route('admin.umkms.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium {{ request()->routeIs('admin.umkms.*') ? 'bg-terracotta text-white' : 'text-cream-200/80 hover:bg-brown-800' }}">UMKM</a>
            <a href="{{ route('admin.products.index') }}"
               class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium transition-colors {{ request()->routeIs('admin.products.*') ? 'bg-terracotta text-white' : 'text-cream-200/80 hover:bg-brown-800 hover:text-white' }}">
                Produk
            </a>

            <div class="pt-4 px-3 py-1 text-[10px] uppercase font-semibold text-cream-200/40 tracking-wider">Transaksi</div>
            <a href="{{ route('admin.orders.index') }}"
               class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium transition-colors {{ request()->routeIs('admin.orders.*') ? 'bg-terracotta text-white' : 'text-cream-200/80 hover:bg-brown-800 hover:text-white' }}">
                Kelola Pesanan
            </a>
            <a href="{{ route('admin.refunds.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium transition-colors {{ request()->routeIs('admin.refunds.*') ? 'bg-terracotta text-white' : 'text-cream-200/80 hover:bg-brown-800 hover:text-white' }}">Pengembalian Dana</a>
            <a href="{{ route('admin.delivery-settings.index') }}"
               class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium transition-colors {{ request()->routeIs('admin.delivery-settings.*') ? 'bg-terracotta text-white' : 'text-cream-200/80 hover:bg-brown-800 hover:text-white' }}">
                Pengiriman & Lokasi Toko
            </a>
            <a href="{{ route('admin.reports.index') }}"
               class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-medium transition-colors {{ request()->routeIs('admin.reports.*') ? 'bg-terracotta text-white' : 'text-cream-200/80 hover:bg-brown-800 hover:text-white' }}">
                Laporan
            </a>
        </nav>

        <div class="p-4 border-t border-brown-800 space-y-2 text-xs">
            <a href="{{ route('home') }}" class="block px-3 py-2 rounded-xl text-cream-200/80 hover:bg-brown-800 hover:text-white">
                ↗ Lihat Website
            </a>
            <form method="POST" action="{{ route('logout') }}">@csrf
                <button type="submit" class="w-full text-left px-3 py-2 rounded-xl text-red-400 hover:bg-brown-800">
                    Keluar ({{ Auth::user()->name }})
                </button>
            </form>
        </div>
    </aside>

    {{-- Main --}}
    <div class="flex-grow flex flex-col min-w-0">
        <header class="h-20 bg-white border-b border-cream-200 flex items-center justify-between px-4 sm:px-6 lg:px-8">
            <div class="flex items-center gap-3">
                <button @click="sidebarOpen = true" class="lg:hidden p-2 rounded-xl text-brown-700 hover:bg-cream-100">☰</button>
                <h1 class="font-serif font-bold text-xl text-brown-900">{{ $header ?? 'Panel Admin' }}</h1>
            </div>
            <div class="text-xs text-brown-600">Admin: <strong class="text-brown-900">{{ Auth::user()->name }}</strong></div>
        </header>

        <main class="flex-grow min-w-0 p-4 sm:p-6 lg:p-8 max-w-7xl w-full mx-auto">
            <x-flash-message />
            {{ $slot }}
        </main>
    </div>
</body>
</html>
