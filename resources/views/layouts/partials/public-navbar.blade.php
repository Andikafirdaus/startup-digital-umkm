<header x-data="{ mobileOpen: false, userOpen: false }" x-on:keydown.escape.window="mobileOpen = false; userOpen = false" class="sticky top-0 z-40 bg-cream-50/95 backdrop-blur border-b border-cream-200">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between h-20">
            <a href="{{ route('home') }}" class="flex items-center gap-3 shrink-0">
                <div class="w-11 h-11 rounded-2xl bg-cream-100 p-0.5 flex items-center justify-center overflow-hidden shadow-warm">
                    <img src="{{ asset('images/logo-icon.png') }}" alt="Logo Toples Lokal" class="w-full h-full object-contain" />
                </div>
                <span class="font-serif font-bold text-2xl text-brown-900 leading-tight">{{ config('topleslokal.name') }}</span>
            </a>

            <nav class="hidden xl:flex items-center gap-1.5">
                <a href="{{ route('home') }}" class="px-4 py-2 rounded-full text-sm font-semibold transition-colors {{ request()->routeIs('home') ? 'bg-cream-200 text-terracotta-dark' : 'text-brown-700 hover:bg-cream-100' }}">Beranda</a>
                <a href="{{ route('products.index') }}" class="px-4 py-2 rounded-full text-sm font-semibold transition-colors {{ request()->routeIs('products.*') ? 'bg-cream-200 text-terracotta-dark' : 'text-brown-700 hover:bg-cream-100' }}">Katalog</a>
                <a href="{{ route('how-to-order') }}" @if(request()->routeIs('how-to-order')) aria-current="page" @endif class="px-4 py-2 rounded-full text-sm font-semibold whitespace-nowrap transition-colors {{ request()->routeIs('how-to-order') ? 'bg-cream-200 text-terracotta-dark' : 'text-brown-700 hover:bg-cream-100' }}">Cara Pesan</a>
                <a href="{{ route('sell-with-us') }}" @if(request()->routeIs('sell-with-us')) aria-current="page" @endif class="px-4 py-2 rounded-full text-sm font-semibold whitespace-nowrap transition-colors {{ request()->routeIs('sell-with-us') ? 'bg-cream-200 text-terracotta-dark' : 'text-brown-700 hover:bg-cream-100' }}">Jual Produkmu</a>
                <a href="{{ route('about') }}" @if(request()->routeIs('about')) aria-current="page" @endif class="px-4 py-2 rounded-full text-sm font-semibold transition-colors {{ request()->routeIs('about') ? 'bg-cream-200 text-terracotta-dark' : 'text-brown-700 hover:bg-cream-100' }}">Tentang</a>
            </nav>

            <div class="hidden xl:flex items-center gap-2.5">
                <a href="https://wa.me/{{ \App\Models\StoreSetting::whatsappNumber() }}" target="_blank" rel="noopener noreferrer"
                   class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full text-sm font-bold bg-sage-100 text-sage-800 hover:bg-sage-200 transition-colors">
                    WhatsApp
                </a>
                @auth
                    @php
                        $cartQty = Auth::user()->cart?->getTotalQuantity() ?? 0;
                    @endphp
                    <a href="{{ route('cart.index') }}"
                       class="relative inline-flex items-center gap-2 px-4 py-2 rounded-full border-2 border-cream-300 text-sm font-semibold text-brown-800 hover:border-terracotta-dark transition-colors"
                       title="Keranjang Belanja">
                        <span>Keranjang</span>
                        @if ($cartQty > 0)
                            <span class="min-w-[20px] h-5 px-1.5 rounded-full bg-terracotta-dark text-white text-xs font-bold flex items-center justify-center">
                                {{ $cartQty > 99 ? '99+' : $cartQty }}
                            </span>
                        @endif
                    </a>
                @else
                    <a href="{{ route('login') }}"
                       class="inline-flex items-center gap-2 px-4 py-2 rounded-full border-2 border-cream-300 text-sm font-semibold text-brown-700 hover:border-terracotta-dark transition-colors"
                       title="Masuk untuk melihat keranjang">
                        <span>Keranjang</span>
                    </a>
                @endauth
                @auth
                    <div class="relative">
                        <button @click="userOpen = !userOpen" class="flex items-center gap-2.5 px-3 py-1.5 rounded-full text-sm text-brown-800 hover:bg-cream-100 transition-colors">
                            <span class="w-8 h-8 rounded-full bg-terracotta-dark text-white font-bold flex items-center justify-center text-xs">{{ strtoupper(substr(Auth::user()->name,0,1)) }}</span>
                            <span class="max-w-[110px] truncate text-sm font-semibold">{{ Auth::user()->name }}</span>
                        </button>
                        <div x-show="userOpen" @click.outside="userOpen=false" x-transition class="absolute right-0 mt-2 w-52 rounded-2xl bg-white shadow-warm-lg border border-cream-200 py-2 z-50 text-sm">
                            @if (Auth::user()->isAdmin())
                                <a href="{{ route('admin.dashboard') }}" class="block px-4 py-2 font-bold text-terracotta-dark hover:bg-cream-50">Panel Admin</a>
                            @endif
                            <a href="{{ route('cart.index') }}" class="block px-4 py-2 text-brown-700 hover:bg-cream-50 font-semibold">Keranjang ({{ $cartQty }})</a>
                            <a href="{{ route('orders.index') }}" class="block px-4 py-2 text-brown-700 hover:bg-cream-50 font-semibold">Riwayat Pesanan</a>
                            <a href="{{ route('profile.edit') }}" class="block px-4 py-2 text-brown-700 hover:bg-cream-50">Profil</a>
                            <form method="POST" action="{{ route('logout') }}">@csrf
                                <button type="submit" class="w-full text-left px-4 py-2 text-red-700 font-semibold hover:bg-red-50">Keluar</button>
                            </form>
                        </div>
                    </div>
                @else
                    <a href="{{ route('login') }}" class="px-3 py-2 text-sm font-semibold text-brown-700 hover:text-terracotta-dark transition-colors">Masuk</a>
                    <a href="{{ route('register') }}" class="px-5 py-2 rounded-full text-sm font-semibold bg-terracotta-dark text-white hover:bg-terracotta-700 transition-colors">Daftar</a>
                @endauth
            </div>

            <button @click="mobileOpen = !mobileOpen" class="xl:hidden p-2 text-brown-700 rounded-xl hover:bg-cream-100" aria-label="Menu">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
            </button>
        </div>
    </div>
    <div x-show="mobileOpen" x-transition class="xl:hidden border-t border-cream-200 bg-white px-4 py-4 space-y-2 text-sm" style="display: none;">
        <a href="{{ route('home') }}" class="block py-1.5 font-semibold text-brown-800 {{ request()->routeIs('home') ? 'text-terracotta-dark' : '' }}">Beranda</a>
        <a href="{{ route('products.index') }}" class="block py-1.5 font-semibold text-brown-800 {{ request()->routeIs('products.*') ? 'text-terracotta-dark' : '' }}">Katalog</a>
        <a href="{{ route('how-to-order') }}" @if(request()->routeIs('how-to-order')) aria-current="page" @endif class="block py-1.5 font-semibold text-brown-800 {{ request()->routeIs('how-to-order') ? 'text-terracotta-dark' : '' }}">Cara Pesan</a>
        <a href="{{ route('sell-with-us') }}" @if(request()->routeIs('sell-with-us')) aria-current="page" @endif class="block py-1.5 font-semibold text-brown-800 {{ request()->routeIs('sell-with-us') ? 'text-terracotta-dark' : '' }}">Jual Produkmu</a>
        <a href="{{ route('about') }}" @if(request()->routeIs('about')) aria-current="page" @endif class="block py-1.5 font-semibold {{ request()->routeIs('about') ? 'text-terracotta-dark' : 'text-brown-800' }}">Tentang</a>

        <div class="pt-3 border-t border-cream-100 space-y-2">
            @auth
                @if (Auth::user()->isAdmin())
                    <a href="{{ route('admin.dashboard') }}" class="block py-1.5 text-terracotta-dark font-bold">Panel Admin</a>
                @endif
                <a href="{{ route('cart.index') }}" class="block py-1.5 text-brown-700 font-semibold">Keranjang ({{ Auth::user()->cart?->getTotalQuantity() ?? 0 }})</a>
                <a href="{{ route('orders.index') }}" class="block py-1.5 text-brown-700 font-semibold">Riwayat Pesanan</a>
                <a href="{{ route('profile.edit') }}" class="block py-1.5 text-brown-700 font-semibold">Profil ({{ Auth::user()->name }})</a>
                <form method="POST" action="{{ route('logout') }}">@csrf
                    <button type="submit" class="w-full text-left py-1.5 text-red-700 font-semibold">Keluar</button>
                </form>
            @else
                <div class="flex gap-2 pt-1">
                    <a href="{{ route('login') }}" class="flex-1 text-center py-2.5 border-2 border-cream-300 rounded-full font-semibold text-brown-800">Masuk</a>
                    <a href="{{ route('register') }}" class="flex-1 text-center py-2.5 bg-terracotta-dark text-white font-semibold rounded-full hover:bg-terracotta-700">Daftar</a>
                </div>
            @endauth
        </div>
    </div>
</header>
