@props(['product'])

@php
    $isOutOfStock = $product->isStock() && ($product->stock === null || $product->stock <= 0);
    $placeholderPalette = ['bg-terracotta-100 text-terracotta-700', 'bg-sage-100 text-sage-700', 'bg-cream-200 text-brown-700'][$product->id % 3];
    $initial = mb_strtoupper(mb_substr($product->name, 0, 1));
@endphp

<div class="group rounded-3xl bg-white border border-cream-200 overflow-hidden flex flex-col h-full shadow-warm hover:shadow-warm-lg transition-all duration-300">
    <div class="relative aspect-[4/3] w-full bg-cream-100 overflow-hidden">
        @if ($product->image)
            <img src="{{ asset('storage/' . $product->image) }}" alt="{{ $product->name }}"
                 class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
        @else
            <div class="w-full h-full flex items-center justify-center {{ $placeholderPalette }}">
                <span class="font-serif font-bold text-5xl">{{ $initial }}</span>
            </div>
        @endif

        <div class="absolute top-3 left-3 flex flex-wrap gap-1.5 items-start">
            @if ($product->isPreorder())
                <span class="px-3 py-1 text-xs font-bold rounded-full bg-terracotta-dark text-white">Pre-order</span>
            @else
                <span class="px-3 py-1 text-xs font-bold rounded-full bg-sage-500 text-white">Stok</span>
            @endif
            @if ($product->is_best_seller)
                <span class="px-3 py-1 text-xs font-bold rounded-full bg-amber-500 text-brown-900">Terlaris</span>
            @endif
        </div>

        @if ($isOutOfStock)
            <div class="absolute inset-0 bg-brown-900/50 flex items-center justify-center">
                <span class="px-4 py-1.5 bg-white text-brown-900 text-xs font-bold rounded-full">Stok Habis</span>
            </div>
        @endif
    </div>

    <div class="p-5 flex flex-col flex-grow">
        <p class="text-xs font-bold uppercase tracking-widest text-terracotta-dark mb-1">{{ $product->category->name ?? '' }}</p>
        <h3 class="font-serif font-bold text-brown-900 text-xl leading-snug line-clamp-1 group-hover:text-terracotta-dark transition-colors">
            <a href="{{ route('products.show', $product->slug) }}">{{ $product->name }}</a>
        </h3>
        @if ($product->umkmDisplay())
            <p class="text-sage-700 font-bold text-sm mt-1">oleh {{ $product->umkmDisplay() }}</p>
        @endif
        <p class="text-sm text-brown-600 line-clamp-2 mt-2 mb-4 flex-grow">{{ $product->description }}</p>

        <div class="flex items-end justify-between gap-3 pt-4 border-t border-cream-200 mt-auto">
            <div>
                <span class="text-xs text-brown-500 block">Harga</span>
                <span class="text-lg font-bold text-brown-900">Rp{{ number_format($product->price, 0, ',', '.') }}</span>
            </div>
            <span class="px-3 py-1 rounded-full text-xs font-semibold {{ $isOutOfStock ? 'bg-red-50 text-red-700' : 'bg-cream-100 text-brown-700' }}">
                @if ($product->isPreorder())
                    {{ $product->preorder_duration ?: 'Pre-order' }}
                @else
                    {{ $isOutOfStock ? 'Habis' : 'Sisa ' . $product->stock }}
                @endif
            </span>
        </div>

        <a href="{{ route('products.show', $product->slug) }}"
           class="mt-4 block w-full text-center px-5 py-3 text-sm font-bold rounded-2xl transition-colors {{ $isOutOfStock ? 'bg-cream-300 text-brown-600 hover:bg-cream-400' : 'bg-terracotta-dark text-white hover:bg-terracotta-700' }}">
            Lihat detail
        </a>
    </div>
</div>
