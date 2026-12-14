<x-public-layout>
    <x-slot name="title">{{ $product->name }}</x-slot>

    @php
        $isOutOfStock = $product->isStock() && ($product->stock === null || $product->stock <= 0);
    @endphp

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        {{-- Breadcrumb --}}
        <nav class="flex items-center gap-2 text-xs text-brown-500 mb-6">
            <a href="{{ route('home') }}" class="hover:text-terracotta">Beranda</a>
            <span>/</span>
            <a href="{{ route('products.index') }}" class="hover:text-terracotta">Katalog</a>
            <span>/</span>
            <a href="{{ route('products.index', ['category' => $product->category_id]) }}" class="hover:text-terracotta">{{ $product->category->name }}</a>
            <span>/</span>
            <span class="text-brown-800 font-medium truncate max-w-xs">{{ $product->name }}</span>
        </nav>

        {{-- Detail Produk --}}
        <div class="bg-white rounded-3xl border border-cream-200 shadow-warm overflow-hidden mb-16">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-8 p-6 sm:p-10">

                {{-- Gambar --}}
                <div class="relative aspect-square w-full rounded-2xl bg-cream-100 overflow-hidden border border-cream-200">
                    @if ($product->image)
                        <img src="{{ asset('storage/' . $product->image) }}" alt="{{ $product->name }}" class="w-full h-full object-cover">
                    @else
                        <div class="w-full h-full flex flex-col items-center justify-center bg-gradient-to-br from-cream-100 to-cream-200 text-brown-400 p-8 text-center">
                            <span class="font-serif font-bold text-5xl text-brown-300 mb-2">TL</span>
                            <span class="text-sm font-medium text-brown-600">{{ $product->name }}</span>
                            <span class="text-xs text-brown-400 mt-1">// TBD: Foto asli belum tersedia</span>
                        </div>
                    @endif

                    <div class="absolute top-4 left-4 flex flex-col gap-1.5 items-start">
                        @if ($product->isPreorder())
                            <span class="px-3 py-1 text-xs font-semibold rounded-full bg-terracotta text-white shadow">Pre-order</span>
                        @else
                            <span class="px-3 py-1 text-xs font-semibold rounded-full bg-sage text-white shadow">Stok Tersedia</span>
                        @endif
                        @if ($product->is_best_seller)
                            <span class="px-3 py-1 text-xs font-semibold rounded-full bg-amber-500 text-white shadow">★ Best Seller</span>
                        @endif
                    </div>
                </div>

                {{-- Info Sisi Kanan --}}
                <div class="flex flex-col justify-between">
                    <div>
                        <p class="text-xs font-semibold text-terracotta uppercase tracking-wider mb-2">{{ $product->category->name }}</p>
                        <h1 class="font-serif font-bold text-3xl sm:text-4xl text-brown-900 mb-2 leading-tight">{{ $product->name }}</h1>
                        @if ($product->umkmDisplay())
                            <p class="text-sm text-brown-600 mb-4">{{ $product->umkmDisplay() }}</p>
                        @endif

                        <div class="mb-6 pb-6 border-b border-cream-200">
                            <span class="text-xs text-brown-400 block mb-1">Harga</span>
                            <div class="text-3xl font-bold font-serif text-brown-900">Rp{{ number_format($product->price, 0, ',', '.') }}</div>
                        </div>

                        <div class="p-4 rounded-2xl bg-cream-50 border border-cream-200 mb-6 space-y-2 text-xs">
                            @if ($product->isPreorder())
                                <div class="flex items-center gap-2 text-brown-700">
                                    <span class="font-semibold">Jenis:</span><span>Pre-order (Dibuat sesuai pesanan)</span>
                                </div>
                                <div class="flex items-center gap-2 text-brown-700">
                                    <span class="font-semibold">Estimasi:</span><span class="text-terracotta font-medium">{{ $product->preorder_duration ?: 'Konfirmasi admin' }}</span>
                                </div>
                            @else
                                <div class="flex items-center gap-2 text-brown-700">
                                    <span class="font-semibold">Stok:</span>
                                    <span class="font-bold {{ $isOutOfStock ? 'text-red-600' : 'text-sage-700' }}">{{ $isOutOfStock ? 'Habis (0)' : $product->stock . ' unit' }}</span>
                                </div>
                            @endif
                        </div>

                        <div class="mb-8">
                            <h3 class="font-serif font-semibold text-sm text-brown-900 mb-2">Deskripsi Produk</h3>
                            <div class="text-xs sm:text-sm text-brown-700 leading-relaxed whitespace-pre-line">{{ $product->description }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
                    {{-- Tombol Keranjang & WA --}}
                    <div class="pt-6 border-t border-cream-200 space-y-3">
                        @if (session('success'))
                            <div class="p-3 rounded-2xl bg-sage-50 border border-sage-200 text-sage-800 text-xs font-medium flex items-center justify-between gap-2">
                                <span>{{ session('success') }}</span>
                                <a href="{{ route('cart.index') }}" class="underline font-semibold shrink-0">Lihat Keranjang</a>
                            </div>
                        @endif
                        @if (session('error'))
                            <div class="p-3 rounded-2xl bg-red-50 border border-red-200 text-red-700 text-xs font-medium">
                                {{ session('error') }}
                            </div>
                        @endif

                        <div class="flex items-center gap-3">
                            @auth
                                @if ($product->isStock() && ($product->stock ?? 0) <= 0)
                                    <button type="button" disabled
                                            class="flex-grow py-3.5 px-6 rounded-2xl font-semibold text-sm bg-cream-200 text-brown-400 cursor-not-allowed flex items-center justify-center gap-2 border border-cream-300">
                                        Stok Habis
                                    </button>
                                @else
                                    <form method="POST" action="{{ route('cart.store') }}" class="flex-grow flex items-center gap-2">
                                        @csrf
                                        <input type="hidden" name="product_id" value="{{ $product->id }}">
                                        <label for="quantity" class="sr-only">Jumlah</label>
                                        <input id="quantity" type="number" name="quantity" value="1" min="1"
                                               max="{{ $product->isStock() ? max(1, (int) $product->stock) : 99 }}"
                                               class="w-20 py-3.5 px-3 rounded-2xl border-cream-300 text-center text-sm font-semibold text-brown-900 focus:border-terracotta focus:ring focus:ring-terracotta/20">
                                        <button type="submit"
                                                class="flex-grow py-3.5 px-5 rounded-2xl font-semibold text-sm bg-terracotta text-white hover:bg-terracotta-dark transition-colors shadow-warm flex items-center justify-center gap-2">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
                                            Tambah ke Keranjang
                                        </button>
                                    </form>
                                @endif
                            @else
                                <a href="{{ route('login') }}"
                                   class="flex-grow py-3.5 px-6 rounded-2xl font-semibold text-sm bg-terracotta text-white hover:bg-terracotta-dark transition-colors shadow-warm flex items-center justify-center gap-2">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
                                    Masuk untuk Memesan
                                </a>
                            @endauth
                            <a href="https://wa.me/{{ \App\Models\StoreSetting::whatsappNumber() }}?text={{ urlencode('Halo Toples Lokal, saya tertarik dengan produk: ' . $product->name) }}"
                               target="_blank" rel="noopener noreferrer"
                               class="py-3.5 px-5 rounded-2xl font-semibold text-sm bg-sage text-white hover:bg-sage-dark shrink-0">
                                Tanya WA
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Produk Terkait --}}
        @if ($relatedProducts->isNotEmpty())
            <div class="mb-12">
                <h2 class="font-serif font-bold text-2xl text-brown-900 mb-6">Produk Lainnya di Kategori Ini</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                    @foreach ($relatedProducts as $related)
                        <x-product-card :product="$related" />
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</x-public-layout>
