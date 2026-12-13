@props(['product'])

@php
    $isOutOfStock = $product->isStock() && ($product->stock === null || $product->stock <= 0);
@endphp

<div class="group bg-white rounded-2xl overflow-hidden border border-brown-100/60 shadow-warm hover:shadow-warm-lg transition-all duration-300 flex flex-col h-full">
    {{-- Foto atau Placeholder --}}
    <div class="relative aspect-square w-full bg-cream-100 overflow-hidden">
        @if ($product->image)
            <img src="{{ asset('storage/' . $product->image) }}" alt="{{ $product->name }}"
                 class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
        @else
            <div class="w-full h-full flex flex-col items-center justify-center bg-gradient-to-br from-cream-100 to-cream-200">
                <svg class="w-12 h-12 text-brown-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                          d="M12 8.25v-1.5m0 1.5c-1.355 0-2.697.056-4.024.166C6.845 8.51 6 9.473 6 10.608v2.513m6-4.87c1.355 0 2.697.056 4.024.166C17.155 8.51 18 9.473 18 10.608v2.513M15 8.25v-1.5m-6 1.5v-1.5M3 16.5l1.5-.75a3.354 3.354 0 013 0 3.354 3.354 0 003 0 3.354 3.354 0 013 0 3.354 3.354 0 013 0l1.5.75M3 16.5V18a2.25 2.25 0 002.25 2.25h13.5A2.25 2.25 0 0021 18v-1.5"/>
                </svg>
                <span class="text-xs text-brown-400 mt-1">{{ $product->category->name ?? 'Toples Lokal' }}</span>
            </div>
        @endif

        {{-- Badge jenis produk --}}
        <div class="absolute top-2.5 left-2.5 flex flex-col gap-1 items-start">
            @if ($product->isPreorder())
                <span class="px-2 py-0.5 text-[11px] font-medium rounded-full bg-terracotta text-white shadow-sm">Pre-order</span>
            @else
                <span class="px-2 py-0.5 text-[11px] font-medium rounded-full bg-sage text-white shadow-sm">Stok</span>
            @endif
            @if ($product->is_best_seller)
                <span class="px-2 py-0.5 text-[10px] font-medium rounded-full bg-amber-500 text-white shadow-sm">★ Best Seller</span>
            @endif
        </div>

        {{-- Overlay Habis --}}
        @if ($isOutOfStock)
            <div class="absolute inset-0 bg-brown-900/50 flex items-center justify-center">
                <span class="px-3 py-1 bg-white text-brown-900 text-xs font-semibold rounded-full">Stok Habis</span>
            </div>
        @endif
    </div>

    {{-- Detail --}}
    <div class="p-4 flex flex-col flex-grow">
        <p class="text-xs font-medium text-brown-400 uppercase tracking-wider mb-1">{{ $product->category->name ?? '' }}</p>
        <h3 class="font-serif font-semibold text-brown-900 text-base line-clamp-1 group-hover:text-terracotta transition-colors">
            <a href="{{ route('products.show', $product->slug) }}">{{ $product->name }}</a>
        </h3>
        @if ($product->umkmDisplay())
            <p class="text-xs text-brown-500 mt-1">{{ $product->umkmDisplay() }}</p>
        @endif
        <p class="text-xs text-brown-600 line-clamp-2 mt-1 mb-3 flex-grow">{{ $product->description }}</p>

        {{-- Info stok / durasi PO --}}
        <div class="text-xs text-brown-500 mb-3 flex items-center gap-1.5">
            @if ($product->isPreorder())
                <svg class="w-3.5 h-3.5 text-terracotta shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <span>{{ $product->preorder_duration ?: 'Sesuai pesanan' }}</span>
            @else
                <svg class="w-3.5 h-3.5 {{ $isOutOfStock ? 'text-red-500' : 'text-sage' }} shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                </svg>
                <span>{{ $isOutOfStock ? 'Stok habis' : 'Sisa ' . $product->stock }}</span>
            @endif
        </div>

        {{-- Harga & Aksi --}}
        <div class="pt-3 border-t border-cream-200 flex items-center justify-between gap-2 mt-auto">
            <div>
                <span class="text-xs text-brown-400">Harga</span>
                <span class="block text-base font-bold text-brown-900">Rp{{ number_format($product->price, 0, ',', '.') }}</span>
            </div>
            <div class="flex items-center gap-1">
                {{-- // Tahap 3: tombol keranjang akan diaktifkan --}}
                <button type="button" disabled title="Keranjang segera hadir"
                        class="p-2 rounded-xl border border-brown-200 text-brown-300 cursor-not-allowed">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/>
                    </svg>
                </button>
                <a href="{{ route('products.show', $product->slug) }}"
                   class="px-3 py-1.5 text-xs font-medium rounded-xl bg-terracotta text-white hover:bg-terracotta-dark transition-colors">
                    Detail
                </a>
            </div>
        </div>
    </div>
</div>
