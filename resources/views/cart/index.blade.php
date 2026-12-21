<x-public-layout>
    <x-slot name="title">Keranjang Belanja</x-slot>

    <x-page-header eyebrow="KERANJANG" title="Keranjang belanja Anda" subtitle="Periksa kembali pilihan kudapan sebelum lanjut ke checkout." />

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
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
            <div class="rounded-3xl bg-white border border-cream-200 p-12 text-center shadow-warm max-w-md mx-auto my-6">
                <div class="w-14 h-14 rounded-2xl bg-cream-100 text-brown-400 flex items-center justify-center mx-auto mb-4">
                    <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/>
                    </svg>
                </div>
                <h2 class="font-serif font-bold text-2xl text-brown-900 mb-2">Keranjang masih kosong</h2>
                <p class="text-sm text-brown-600 mb-6">Yuk, pilih aneka kudapan favorit Anda dari katalog Toples Lokal.</p>
                <a href="{{ route('products.index') }}"
                   class="inline-flex px-6 py-3 rounded-2xl text-xs font-semibold bg-terracotta text-white hover:bg-terracotta-dark transition-colors shadow-warm">
                    Lihat Katalog Kudapan
                </a>
            </div>
        @else
            <div class="grid grid-cols-1 lg:grid-cols-[1.9fr_1fr] gap-8 items-start">
                {{-- Daftar Item --}}
                <div class="space-y-4">
                    @foreach ($items->groupBy(fn ($item) => $item->product?->umkm_id ?? 'unavailable') as $groupItems)
                        @php $groupMakerName = $groupItems->first()->product?->umkmDisplay() ?? 'Produk belum memiliki UMKM'; @endphp
                        <h2 class="flex items-center gap-3 font-serif font-bold text-xl text-brown-900"><span class="w-10 h-10 rounded-full bg-sage-500 text-white flex items-center justify-center text-base">{{ mb_strtoupper(mb_substr($groupMakerName, 0, 1)) }}</span>{{ $groupMakerName }}</h2>
                        @foreach ($groupItems as $item)
                        @php
                            $product = $item->product;
                            $maxQty = ($product && $product->isStock()) ? max(1, (int) $product->stock) : 99;
                        @endphp
                        <div class="rounded-3xl bg-white border border-cream-200 p-4 sm:p-5 shadow-warm flex flex-col sm:flex-row gap-4 items-start sm:items-center">
                            {{-- Thumbnail --}}
                            <a href="{{ $product ? route('products.show', $product->slug) : '#' }}"
                               class="w-[88px] h-[88px] rounded-2xl bg-cream-100 overflow-hidden shrink-0 border border-cream-200 flex items-center justify-center">
                                @if ($product && $product->image)
                                    <img src="{{ asset('storage/' . $product->image) }}" alt="{{ $product->name }}" class="w-full h-full object-cover">
                                @else
                                    <span class="font-serif font-bold text-lg text-brown-400">TL</span>
                                @endif
                            </a>

                            {{-- Info Produk --}}
                            <div class="flex-grow min-w-0">
                                <p class="text-xs font-bold text-terracotta-dark uppercase tracking-widest">
                                    {{ $product?->category?->name ?? 'Kudapan' }}
                                </p>
                                <h3 class="font-serif font-bold text-lg text-brown-900 truncate">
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
                                           class="w-20 rounded-2xl border-2 border-cream-300 text-center text-sm font-semibold text-brown-900 focus:border-terracotta-dark focus:ring-2 focus:ring-terracotta/20">
                                    <button type="submit"
                                            class="px-4 py-2.5 rounded-2xl text-sm font-bold bg-cream-200 text-brown-800 hover:bg-cream-300 transition-colors">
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
                                    <button type="submit" title="Hapus item" aria-label="Hapus {{ $product?->name ?? 'produk ini' }}"
                                            class="text-sm font-bold text-red-700 hover:underline">
                                        Hapus
                                    </button>
                                </form>
                            </div>
                        </div>
                        @endforeach
                        <p class="mt-3 text-right text-sm font-bold text-brown-800">Subtotal {{ $groupMakerName }}: Rp{{ number_format($groupItems->sum(fn ($item) => $item->getSubtotal()), 0, ',', '.') }}</p>
                    @endforeach
                </div>

                {{-- Ringkasan Belanja --}}
                <div class="rounded-3xl bg-white border border-cream-200 p-6 shadow-warm sticky top-28">
                    <h2 class="font-serif font-bold text-2xl text-brown-900 mb-4 pb-3 border-b border-cream-200">Ringkasan belanja</h2>

                    <div class="space-y-2.5 text-xs sm:text-sm mb-6">
                        <div class="flex justify-between text-brown-600">
                            <span>Total Item</span>
                            <span class="font-semibold text-brown-900">{{ $cart->getTotalQuantity() }} unit</span>
                        </div>
                        <div class="flex justify-between text-brown-600">
                            <span>Subtotal Produk</span>
                            <span class="font-serif font-bold text-2xl text-brown-900">Rp{{ number_format($cart->getTotal(), 0, ',', '.') }}</span>
                        </div>
                        <div class="bg-sage-100 rounded-2xl p-4 text-sm text-sage-900 leading-relaxed">
                            Ongkos kirim dihitung dari setiap UMKM ke alamat Anda saat checkout. Keranjang dari beberapa UMKM akan dipecah menjadi beberapa pesanan, dibayar terpisah.
                        </div>
                    </div>

                    <a href="{{ route('checkout.index') }}"
                       class="block w-full text-center py-4 px-5 rounded-2xl font-bold text-base bg-terracotta-dark text-white hover:bg-terracotta-700 transition-colors shadow-warm">
                        Lanjut ke Checkout
                    </a>

                    <a href="{{ route('products.index') }}"
                       class="block text-center mt-3 text-xs font-semibold text-terracotta hover:underline">
                        Tambah kudapan lainnya
                    </a>
                </div>
            </div>
        @endif
    </div>
</x-public-layout>
