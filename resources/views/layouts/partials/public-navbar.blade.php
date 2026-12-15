<header x-data="{ mobileOpen: false, userOpen: false }" x-on:keydown.escape.window="mobileOpen = false; userOpen = false" class="bg-white/95 backdrop-blur-md sticky top-0 z-40 border-b border-cream-200">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between h-20">
            <a href="{{ route('home') }}" class="flex items-center gap-2.5 shrink-0">
                <div class="w-10 h-10 rounded-2xl bg-cream-100 flex items-center justify-center overflow-hidden shadow-warm">
                                    <img src="{{ asset('images/logo-icon.png') }}" alt="Logo Toples Lokal" class="h-9 w-9 object-contain" />
                                </div>
                <div>
                    <span class="font-serif font-bold text-xl text-brown-900 block leading-tight">{{ config('topleslokal.name') }}</span>
                    <span class="text-[11px] text-brown-400 block -mt-0.5">{{ config('topleslokal.tagline') }}</span>
                </div>
            </a>

            <nav class="hidden xl:flex items-center space-x-1">
                <a href="{{ route('home') }}" class="px-4 py-2 rounded-xl text-sm font-medium transition-colors {{ request()->routeIs('home') ? 'bg-cream-100 text-terracotta font-semibold' : 'text-brown-700 hover:text-terracotta hover:bg-cream-50' }}">Beranda</a>
                <a href="{{ route('products.index') }}" class="px-4 py-2 rounded-xl text-sm font-medium transition-colors {{ request()->routeIs('products.*') ? 'bg-cream-100 text-terracotta font-semibold' : 'text-brown-700 hover:text-terracotta hover:bg-cream-50' }}">Katalog</a>
                <a href="{{ route('how-to-order') }}" @if(request()->routeIs('how-to-order')) aria-current="page" @endif class="px-3 py-2 rounded-xl text-sm font-medium whitespace-nowrap transition-colors {{ request()->routeIs('how-to-order') ? 'bg-cream-100 text-terracotta font-semibold' : 'text-brown-700 hover:text-terracotta hover:bg-cream-50' }}">Cara Pesan</a>
                <a href="{{ route('sell-with-us') }}" @if(request()->routeIs('sell-with-us')) aria-current="page" @endif class="px-3 py-2 rounded-xl text-sm font-medium whitespace-nowrap transition-colors {{ request()->routeIs('sell-with-us') ? 'bg-cream-100 text-terracotta font-semibold' : 'text-brown-700 hover:text-terracotta hover:bg-cream-50' }}">Jual Produkmu</a>
                <a href="{{ route('home') }}#tentang" class="px-3 py-2 rounded-xl text-sm font-medium text-brown-700 hover:text-terracotta hover:bg-cream-50">Tentang</a>
            </nav>

            <div class="hidden xl:flex items-center gap-2">
                <a href="https://wa.me/{{ \App\Models\StoreSetting::whatsappNumber() }}" target="_blank" rel="noopener noreferrer"
                   class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl text-xs font-semibold bg-sage-50 text-sage-700 hover:bg-sage-100 border border-sage-200">
                    WhatsApp
                </a>
                @auth
                    @php
                        $cartQty = Auth::user()->cart?->getTotalQuantity() ?? 0;
                    @endphp
                    <a href="{{ route('cart.index') }}"
                       class="relative p-2 text-brown-700 hover:text-terracotta transition-colors"
                       title="Keranjang Belanja">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
                        @if ($cartQty > 0)
                            <span class="absolute -top-0.5 -right-0.5 min-w-[18px] h-[18px] px-1 rounded-full bg-terracotta text-white text-[10px] font-bold flex items-center justify-center">
                                {{ $cartQty > 99 ? '99+' : $cartQty }}
                            </span>
                        @endif
                    </a>
                @else
                    <a href="{{ route('login') }}"
                       class="p-2 text-brown-400 hover:text-terracotta transition-colors"
                       title="Masuk untuk melihat keranjang">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
                    </a>
                @endauth
                @auth
                    <div class="relative">
                        <button @click="userOpen = !userOpen" class="flex items-center gap-2 px-3 py-1.5 rounded-xl text-sm text-brown-800 hover:bg-cream-100">
                            <span class="w-7 h-7 rounded-full bg-cream-200 text-terracotta font-semibold flex items-center justify-center text-xs">{{ strtoupper(substr(Auth::user()->name,0,1)) }}</span>
                            <span class="max-w-[100px] truncate text-xs font-medium">{{ Auth::user()->name }}</span>
                        </button>
                        <div x-show="userOpen" @click.outside="userOpen=false" x-transition class="absolute right-0 mt-2 w-48 rounded-xl bg-white shadow-warm-lg border border-cream-200 py-1.5 z-50 text-xs">
                            @if (Auth::user()->isAdmin())
                                <a href="{{ route('admin.dashboard') }}" class="block px-3 py-1.5 font-semibold text-terracotta hover:bg-cream-50">Panel Admin</a>
                            @endif
                            <a href="{{ route('cart.index') }}" class="block px-3 py-1.5 text-brown-700 hover:bg-cream-50 font-medium">Keranjang ({{ $cartQty }})</a>
                            <a href="{{ route('orders.index') }}" class="block px-3 py-1.5 text-brown-700 hover:bg-cream-50 font-medium">Riwayat Pesanan</a>
                            <a href="{{ route('profile.edit') }}" class="block px-3 py-1.5 text-brown-700 hover:bg-cream-50">Profil</a>
                            <form method="POST" action="{{ route('logout') }}">@csrf
                                <button type="submit" class="w-full text-left px-3 py-1.5 text-red-600 hover:bg-red-50">Keluar</button>
                            </form>
                        </div>
                    </div>
                @else
                    <a href="{{ route('login') }}" class="px-3 py-1.5 rounded-xl text-xs font-medium text-brown-700 hover:text-terracotta">Masuk</a>
                    <a href="{{ route('register') }}" class="px-3.5 py-1.5 rounded-xl text-xs font-medium bg-terracotta text-white hover:bg-terracotta-dark">Daftar</a>
                @endauth
            </div>

            <button @click="mobileOpen = !mobileOpen" class="xl:hidden p-2 text-brown-700" aria-label="Menu">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
            </button>
        </div>
    </div>
    <div x-show="mobileOpen" x-transition class="xl:hidden border-t border-cream-200 bg-white px-4 py-3 space-y-2 text-sm" style="display: none;">
        <a href="{{ route('home') }}" class="block py-1 text-brown-800">Beranda</a>

        <a href="{{ route('products.index') }}" class="block py-1 text-brown-800">Katalog</a>
        <a href="{{ route('how-to-order') }}" @if(request()->routeIs('how-to-order')) aria-current="page" @endif class="block py-1 text-brown-800 {{ request()->routeIs('how-to-order') ? 'text-terracotta font-semibold' : '' }}">Cara Pesan</a>
        <a href="{{ route('sell-with-us') }}" @if(request()->routeIs('sell-with-us')) aria-current="page" @endif class="block py-1 text-brown-800 {{ request()->routeIs('sell-with-us') ? 'text-terracotta font-semibold' : '' }}">Jual Produkmu</a>
        <a href="{{ route('home') }}#tentang" class="block py-1 text-brown-800">Tentang</a>

        <div class="pt-2 border-t border-cream-100">
            @auth
                @if (Auth::user()->isAdmin())
                    <a href="{{ route('admin.dashboard') }}" class="block py-1 text-terracotta font-semibold">Panel Admin</a>
                @endif
                <a href="{{ route('cart.index') }}" class="block py-1 text-brown-700 font-medium">Keranjang ({{ Auth::user()->cart?->getTotalQuantity() ?? 0 }})</a>
                <a href="{{ route('orders.index') }}" class="block py-1 text-brown-700 font-medium">Riwayat Pesanan</a>
                <a href="{{ route('profile.edit') }}" class="block py-1 text-brown-700">Profil ({{ Auth::user()->name }})</a>
                <form method="POST" action="{{ route('logout') }}">@csrf
                    <button type="submit" class="w-full text-left py-1 text-red-600">Keluar</button>
                </form>
            @else
                <div class="flex gap-2 pt-1">
                    <a href="{{ route('login') }}" class="flex-1 text-center py-1.5 border rounded-lg text-brown-800">Masuk</a>
                    <a href="{{ route('register') }}" class="flex-1 text-center py-1.5 bg-terracotta text-white rounded-lg">Daftar</a>
                </div>
            @endauth
        </div>
    </div>
</header>
