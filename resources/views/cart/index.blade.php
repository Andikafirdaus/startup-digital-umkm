<x-public-layout>
    <x-slot name="title">Keranjang Belanja</x-slot>

    <div class="bg-cream-100/60 border-b border-cream-200 py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <h1 class="font-serif font-bold text-3xl text-brown-900 mb-1">Keranjang Belanja</h1>
            <p class="text-xs sm:text-sm text-brown-600">Periksa kembali pilihan kudapan Anda sebelum melanjutkan ke checkout.</p>
        </div>
    </div>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
        {{-- Flash Messages --}}
        @if (session('success'))
            <div class="mb-6 p-4 rounded-2xl bg-sage-50 border border-sage-200 text-sage-800 text-xs sm:text-sm font-medium">
                {{ session('success') }}
            </div>
        @endif
        @if (session('error'))
            <div class="mb-6 p-4 rounded-2xl bg-red-50 border border-red-200 text-red-700 text-xs sm:text-sm font-medium">
                {{ session('error') }}
            </div>
        @endif

        @if ($items->isEmpty())
            <div class="bg-white rounded-3xl p-12 text-center border border-cream-200 shadow-warm max-w-md mx-auto my-6">
                <div class="w-14 h-14 rounded-2xl bg-cream-100 text-brown-400 flex items-center justify-center mx-auto mb-4">
                    <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/>
                    </svg>
                </div>
                <h2 class="font-serif font-bold text-xl text-brown-900 mb-2">Keranjang Masih Kosong</h2>
                <p class="text-xs text-brown-500 mb-6">Yuk, pilih aneka kudapan tradisional favoritmu dari katalog Toples Lokal.</p>
                <a href="{{ route('products.index') }}"
                   class="inline-flex px-6 py-3 rounded-2xl text-xs font-semibold bg-terracotta text-white hover:bg-terracotta-dark transition-colors shadow-warm">
                    Lihat Katalog Kudapan
                </a>
            </div>
        @else
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 items-start">
                {{-- Daftar Item --}}
                <div class="lg:col-span-2 space-y-4">
                    @foreach ($items->groupBy(fn ($item) => $item->product?->umkm_id ?? 'unavailable') as $groupItems)
                        <h2 class="font-serif font-bold text-lg text-brown-900">{{ $groupItems->first()->product?->umkmDisplay() ?? 'Produk belum memiliki UMKM' }}</h2>
                        @foreach ($groupItems as $item)
                        @php
                            $product = $item->product;
                            $maxQty = ($product && $product->isStock()) ? max(1, (int) $product->stock) : 99;
                        @endphp
                        <div class="bg-white rounded-2xl p-4 sm:p-5 border border-cream-200 shadow-warm flex flex-col sm:flex-row gap-4 items-start sm:items-center">
                            {{-- Thumbnail --}}
                            <a href="{{ $product ? route('products.show', $product->slug) : '#' }}"
                               class="w-20 h-20 rounded-xl bg-cream-100 overflow-hidden shrink-0 border border-cream-200 flex items-center justify-center">
                                @if ($product && $product->image)
                                    <img src="{{ asset('storage/' . $product->image) }}" alt="{{ $product->name }}" class="w-full h-full object-cover">
                                @else
                                    <span class="font-serif font-bold text-lg text-brown-400">TL</span>
                                @endif
                            </a>

                            {{-- Info Produk --}}
                            <div class="flex-grow min-w-0">
                                <p class="text-[11px] font-semibold text-terracotta uppercase tracking-wider">
                                    {{ $product?->category?->name ?? 'Kudapan' }}
                                </p>
                                <h3 class="font-serif font-bold text-base text-brown-900 truncate">
                                    @if ($product)
                                        <a href="{{ route('products.show', $product->slug) }}" class="hover:text-terracotta">{{ $product->name }}</a>
                                    @else
                                        Produk tidak tersedia
                                    @endif
                                </h3>
                                <div class="text-xs text-brown-500 mt-0.5">
                                    Rp{{ number_format($item->price, 0, ',', '.') }} / unit
                                    @if ($product && $product->isPreorder())
                                        <span class="ml-2 inline-block px-2 py-0.5 rounded-full text-[10px] font-medium bg-terracotta-100 text-terracotta">Pre-order</span>
                                    @elseif ($product)
                                        <span class="ml-2 text-[11px] text-sage-700">Stok: {{ $product->stock }}</span>
                                    @endif
                                </div>
                            </div>

                            {{-- Kontrol Qty & Hapus --}}
                            <div class="flex items-center gap-3 w-full sm:w-auto justify-between sm:justify-end">
                                <form method="POST" action="{{ route('cart.update', $item) }}" class="flex items-center gap-1.5">
                                    @csrf
                                    @method('PATCH')
                                    <input type="number" name="quantity" value="{{ $item->quantity }}" min="1" max="{{ $maxQty }}"
                                           class="w-16 rounded-xl border-cream-300 text-center text-xs font-semibold text-brown-900 focus:border-terracotta focus:ring focus:ring-terracotta/20">
                                    <button type="submit"
                                            class="px-3 py-2 rounded-xl text-xs font-semibold bg-cream-100 text-brown-800 hover:bg-cream-200 transition-colors">
                                        Ubah
                                    </button>
                                </form>

                                <div class="text-right min-w-[90px]">
                                    <div class="font-serif font-bold text-sm text-brown-900">
                                        Rp{{ number_format($item->getSubtotal(), 0, ',', '.') }}
                                    </div>
                                </div>

                                <form method="POST" action="{{ route('cart.destroy', $item) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" title="Hapus item"
                                            class="p-2 rounded-xl text-red-500 hover:bg-red-50 transition-colors">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                        </svg>
                                    </button>
                                </form>
                            </div>
                        </div>
                        @endforeach
                        <p class="text-sm font-semibold text-right">Subtotal UMKM: Rp{{ number_format($groupItems->sum(fn ($item) => $item->getSubtotal()), 0, ',', '.') }}</p>
                    @endforeach
                </div>

                {{-- Ringkasan Belanja --}}
                <div class="bg-white rounded-3xl p-6 border border-cream-200 shadow-warm sticky top-24">
                    <h2 class="font-serif font-bold text-lg text-brown-900 mb-4 pb-3 border-b border-cream-200">Ringkasan Belanja</h2>

                    <div class="space-y-2.5 text-xs sm:text-sm mb-6">
                        <div class="flex justify-between text-brown-600">
                            <span>Total Item</span>
                            <span class="font-semibold text-brown-900">{{ $cart->getTotalQuantity() }} unit</span>
                        </div>
                        <div class="flex justify-between text-brown-600">
                            <span>Subtotal Produk</span>
                            <span class="font-serif font-bold text-lg text-brown-900">Rp{{ number_format($cart->getTotal(), 0, ',', '.') }}</span>
                        </div>
                        <p class="text-[11px] text-brown-400 pt-1">
                            Ongkos kirim dihitung dari setiap UMKM ke alamat Anda saat checkout. Keranjang dari beberapa UMKM akan dipecah menjadi beberapa pesanan, dibayar terpisah.
                        </p>
                    </div>

                    <a href="{{ route('checkout.index') }}"
                       class="block w-full text-center py-3.5 px-5 rounded-2xl font-semibold text-sm bg-terracotta text-white hover:bg-terracotta-dark transition-colors shadow-warm">
                        Lanjut ke Checkout
                    </a>

                    <a href="{{ route('products.index') }}"
                       class="block text-center mt-3 text-xs font-semibold text-terracotta hover:underline">
                        ← Tambah Kudapan Lainnya
                    </a>
                </div>
            </div>
        @endif
    </div>
</x-public-layout>
