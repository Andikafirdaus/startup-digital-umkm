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
    <div x-show="sidebarOpen" @click="sidebarOpen=false" x-transition.opacity style="display: none" class="fixed inset-0 z-40 bg-brown-900/50 lg:hidden" aria-hidden="true"></div>

    {{-- Sidebar --}}
    <aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
           class="fixed inset-y-0 left-0 z-50 w-[260px] shrink-0 bg-brown-900 text-cream-100 flex flex-col transition-transform duration-200 lg:static lg:translate-x-0 shadow-warm-lg">
        <div class="h-20 flex items-center justify-between px-6 border-b border-brown-800">
            <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-cream-50 flex items-center justify-center overflow-hidden">
                    <img src="{{ asset('images/logo-icon.png') }}" alt="Logo Toples Lokal" class="w-9 h-9 object-contain">
                </div>
                <div>
                    <span class="font-serif font-bold text-lg text-cream-50 block leading-tight">Toples Lokal</span>
                    <span class="text-[9px] text-cream-200/50 uppercase tracking-widest block mt-0.5">PANEL ADMIN</span>
                </div>
            </a>
            <button @click="sidebarOpen = false" class="lg:hidden text-cream-200/60 hover:text-cream-50 transition-colors" aria-label="Tutup menu">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
            </button>
        </div>

        <nav aria-label="Navigasi admin" class="flex-grow px-4 py-6 space-y-5 overflow-y-auto text-sm">
            @foreach ([
                'UTAMA' => [
                    ['Dashboard', 'admin.dashboard', 'admin.dashboard', 'M3 10l9-7 9 7v10h-6v-6H9v6H3z'],
                ],
                'KATALOG' => [
                    ['Kategori', 'admin.categories.index', 'admin.categories.*', 'M4 4h6v6H4zm10 0h6v6h-6zM4 14h6v6H4zm10 0h6v6h-6z'],
                    ['UMKM', 'admin.umkms.index', 'admin.umkms.*', 'M3 9l2-5h14l2 5M3 9h18M5 9v11h14V9m-9 11v-6h4v6'],
                    ['Produk', 'admin.products.index', 'admin.products.*', 'M4 7l8-4 8 4v10l-8 4-8-4V7zm0 0 8 4 8-4m-8 4v10'],
                ],
                'TRANSAKSI' => [
                    ['Kelola Pesanan', 'admin.orders.index', 'admin.orders.*', 'M5 5h14v16H5zM9 5V3h6v2M8 10h8m-8 4h8m-8 4h5'],
                    ['Pengembalian Dana', 'admin.refunds.index', 'admin.refunds.*', 'M8 5l-5 5 5 5m-5-5h10a6 6 0 0 1 6 6v3'],
                    ['Pengiriman & Lokasi Toko', 'admin.delivery-settings.index', 'admin.delivery-settings.*', 'M19 10c0 5-7 10-7 10S5 15 5 10a7 7 0 1 1 14 0zM14 10a2 2 0 1 1-4 0 2 2 0 0 1 4 0z'],
                    ['Laporan', 'admin.reports.index', 'admin.reports.*', 'M4 4v16h16M8 16v-3m5 3V9m5 7V5'],
                ],
            ] as $group => $links)
                <div class="space-y-1">
                    <p class="px-3 pb-1 text-[10px] font-semibold tracking-widest text-brown-300">{{ $group }}</p>
                    @foreach ($links as [$label, $route, $pattern, $icon])
                        <a href="{{ route($route) }}"
                           @class(['flex items-center gap-3 rounded-full px-3 py-2.5 font-medium transition-colors', 'bg-terracotta text-white aria-[current]:bg-terracotta-dark' => request()->routeIs($pattern), 'text-cream-200 hover:bg-brown-800 hover:text-white' => ! request()->routeIs($pattern)])
                           @if (request()->routeIs($pattern)) aria-current="{{ request()->routeIs($route) ? 'page' : 'true' }}" @endif>
                            <svg aria-hidden="true" class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}"/></svg>
                            {{ $label }}
                        </a>
                    @endforeach
                </div>
            @endforeach
        </nav>

        <div class="p-4 border-t border-cream-200/15 space-y-1 text-sm">
            <a href="{{ route('home') }}" class="flex items-center gap-3 px-3 py-2 rounded-full text-cream-200 hover:bg-brown-800 hover:text-white">
                <svg aria-hidden="true" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 5h6v6m0-6-9 9m6-1v6H5V8h6"/></svg>
                Lihat website
            </a>
            <form method="POST" action="{{ route('logout') }}">@csrf
                <button type="submit" class="w-full flex items-center gap-3 text-left px-3 py-2 rounded-full text-rose-300 hover:bg-brown-800 hover:text-rose-200">
                    <svg aria-hidden="true" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10 17l5-5-5-5m5 5H3m10-8h7v16h-7"/></svg>
                    Keluar
                </button>
            </form>
        </div>
    </aside>

    {{-- Main --}}
    <div class="flex-grow flex flex-col min-w-0">
        <header class="h-20 bg-white border-b border-cream-200 flex items-center justify-between gap-3 px-4 sm:px-6 lg:px-9">
            <div class="flex min-w-0 items-center gap-2 sm:gap-3">
                <button @click="sidebarOpen = true" type="button" aria-label="Buka menu" :aria-expanded="sidebarOpen" class="lg:hidden p-2 rounded-xl text-brown-700 hover:bg-cream-100">
                    <svg aria-hidden="true" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
                </button>
                <div class="min-w-0">
                    <h1 class="font-serif font-bold text-xl sm:text-[26px] leading-tight text-brown-900">{{ $header ?? 'Panel Admin' }}</h1>
                    <p class="mt-1 hidden sm:block text-xs text-brown-500">{{ $subtitle ?? 'Panel pengelolaan toko' }}</p>
                </div>
            </div>
            <div class="flex shrink-0 items-center gap-2 sm:gap-3">
                <div class="hidden sm:block text-right text-xs">
                    <p class="max-w-40 truncate font-bold text-brown-900">{{ Auth::user()->name }}</p>
                    <p class="mt-0.5 text-brown-500">Pengelola</p>
                </div>
                <span aria-hidden="true" class="flex h-10 w-10 items-center justify-center rounded-full bg-terracotta-dark text-sm font-bold text-white">{{ \Illuminate\Support\Str::of(Auth::user()->name)->trim()->explode(' ')->filter()->take(2)->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->implode('') }}</span>
            </div>
        </header>

        <main class="flex-grow min-w-0 p-4 sm:p-6 lg:px-9 lg:py-8 max-w-7xl w-full mx-auto">
            <x-flash-message />
            {{ $slot }}
        </main>
    </div>
</body>
</html>
