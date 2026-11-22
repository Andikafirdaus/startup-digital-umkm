<header x-data="{ mobileOpen: false, userOpen: false }" class="bg-white/95 backdrop-blur-md sticky top-0 z-40 border-b border-cream-200">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between h-20">
            <a href="{{ route('home') }}" class="flex items-center gap-2.5 shrink-0">
                <div class="w-10 h-10 rounded-2xl bg-terracotta text-white flex items-center justify-center font-serif font-bold text-xl shadow-warm">MD</div>
                <div>
                    <span class="font-serif font-bold text-xl text-brown-900 block leading-tight">{{ config('mamadika.name') }}</span>
                    <span class="text-[11px] text-brown-400 block -mt-0.5">Kue Tradisional Rumahan</span>
                </div>
            </a>

            <nav class="hidden md:flex items-center space-x-1">
                <a href="{{ route('home') }}" class="px-4 py-2 rounded-xl text-sm font-medium transition-colors {{ request()->routeIs('home') ? 'bg-cream-100 text-terracotta font-semibold' : 'text-brown-700 hover:text-terracotta hover:bg-cream-50' }}">Beranda</a>
                <a href="{{ route('products.index') }}" class="px-4 py-2 rounded-xl text-sm font-medium transition-colors {{ request()->routeIs('products.*') ? 'bg-cream-100 text-terracotta font-semibold' : 'text-brown-700 hover:text-terracotta hover:bg-cream-50' }}">Katalog</a>
                <a href="{{ route('home') }}#tentang" class="px-4 py-2 rounded-xl text-sm font-medium text-brown-700 hover:text-terracotta hover:bg-cream-50">Tentang</a>
                <a href="{{ route('home') }}#layanan" class="px-4 py-2 rounded-xl text-sm font-medium text-brown-700 hover:text-terracotta hover:bg-cream-50">Layanan</a>
            </nav>

            <div class="hidden md:flex items-center gap-2">
                <a href="https://wa.me/{{ config('mamadika.whatsapp') }}" target="_blank" rel="noopener noreferrer"
                   class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl text-xs font-semibold bg-sage-50 text-sage-700 hover:bg-sage-100 border border-sage-200">
                    WhatsApp
                </a>
                <button disabled title="Keranjang segera hadir (Tahap 3)" class="p-2 text-brown-300 cursor-not-allowed">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
                </button>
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
                            <span class="flex justify-between px-3 py-1.5 text-brown-400"><span>Riwayat Pesanan</span><span class="text-[10px] bg-cream-100 px-1 rounded">Segera</span></span>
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

            <button @click="mobileOpen = !mobileOpen" class="md:hidden p-2 text-brown-700" aria-label="Menu">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
            </button>
        </div>
    </div>
</header>
    <div x-show="mobileOpen" x-transition class="md:hidden border-t border-cream-200 bg-white px-4 py-3 space-y-2 text-sm">
        <a href="{{ route('home') }}" class="block py-1 text-brown-800">Beranda</a>
        <a href="{{ route('products.index') }}" class="block py-1 text-brown-800">Katalog</a>
        <a href="{{ route('home') }}#tentang" class="block py-1 text-brown-800">Tentang</a>
        <a href="{{ route('home') }}#layanan" class="block py-1 text-brown-800">Layanan</a>
        <div class="pt-2 border-t border-cream-100">
            @auth
                @if(Auth::user()->isAdmin())
                    <a href="{{ route('admin.dashboard') }}" class="block py-1 font-semibold text-terracotta">Panel Admin</a>
                @endif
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

