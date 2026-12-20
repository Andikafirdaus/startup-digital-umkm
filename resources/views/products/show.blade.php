<x-public-layout>
    <x-slot name="title">{{ $product->name }}</x-slot>
    @php
        $isOutOfStock = $product->isStock() && ($product->stock === null || $product->stock <= 0);
        $placeholder = ['bg-terracotta-100 text-terracotta-700', 'bg-sage-100 text-sage-700', 'bg-cream-200 text-brown-700'][$product->id % 3];
        $initial = mb_strtoupper(mb_substr($product->name, 0, 1));
    @endphp
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <nav class="flex flex-wrap items-center gap-2 text-sm text-brown-500 mb-8"><a href="{{ route('home') }}" class="hover:text-terracotta-dark">Beranda</a><span>/</span><a href="{{ route('products.index') }}" class="hover:text-terracotta-dark">Katalog</a><span>/</span><a href="{{ route('products.index', ['category' => $product->category_id]) }}" class="hover:text-terracotta-dark">{{ $product->category->name }}</a><span>/</span><span class="text-brown-800 font-semibold truncate max-w-xs">{{ $product->name }}</span></nav>
        <div class="grid grid-cols-1 lg:grid-cols-[1.05fr_1fr] gap-10 items-start">
            <div class="relative aspect-square rounded-[2rem] overflow-hidden {{ $product->image ? 'bg-cream-100' : $placeholder }}">
                @if ($product->image)<img src="{{ asset('storage/' . $product->image) }}" alt="{{ $product->name }}" class="w-full h-full object-cover">@else<div class="w-full h-full flex flex-col items-center justify-center"><span class="font-serif font-bold text-8xl">{{ $initial }}</span><span class="mt-3 text-lg font-semibold">{{ $product->name }}</span></div>@endif
                <div class="absolute top-5 left-5 flex flex-wrap gap-2">@if ($product->isPreorder())<span class="px-4 py-2 rounded-full bg-terracotta-dark text-white text-sm font-bold">Pre-order</span>@else<span class="px-4 py-2 rounded-full bg-sage-500 text-white text-sm font-bold">Stok tersedia</span>@endif @if ($product->is_best_seller)<span class="px-4 py-2 rounded-full bg-amber-500 text-brown-900 text-sm font-bold">Terlaris</span>@endif</div>
            </div>
            <div>
                <p class="text-xs font-bold uppercase tracking-widest text-terracotta-dark">{{ $product->category->name }}</p><h1 class="mt-3 font-serif font-bold text-4xl sm:text-5xl text-brown-900 leading-tight">{{ $product->name }}</h1>
                @if ($product->umkm)<div class="mt-6 p-4 rounded-2xl bg-sage-100 flex items-center gap-4"><span class="w-12 h-12 rounded-full bg-sage-500 text-white font-serif font-bold text-xl flex items-center justify-center shrink-0">{{ mb_strtoupper(mb_substr($product->umkm->name, 0, 1)) }}</span><div class="min-w-0 flex-1"><p class="text-xs text-brown-600">Dibuat oleh</p><p class="font-serif font-bold text-xl text-brown-900">{{ $product->umkm->name }}</p>@if ($product->umkm->region)<p class="text-sm font-bold text-sage-800">{{ $product->umkm->region }}</p>@endif</div><a href="{{ route('products.index', ['search' => $product->umkm->name]) }}" class="text-xs font-bold text-terracotta-dark hover:underline shrink-0">Kudapan lainnya</a></div>@endif
                <div class="mt-6"><span class="text-sm text-brown-500">Harga</span><p class="font-serif font-bold text-4xl text-brown-900">Rp{{ number_format($product->price, 0, ',', '.') }}</p></div>
                <div class="mt-6 grid grid-cols-2 gap-3 text-sm"><div class="bg-cream-100 rounded-2xl p-4"><p class="text-brown-500">Jenis</p><p class="mt-1 font-bold text-brown-900">{{ $product->isPreorder() ? 'Pre-order' : 'Siap stok' }}</p></div><div class="bg-cream-100 rounded-2xl p-4"><p class="text-brown-500">Stok</p>@if ($product->isPreorder())<p class="mt-1 font-bold text-terracotta-dark">Estimasi {{ $product->preorder_duration ?: 'Konfirmasi admin' }}</p>@else<p class="mt-1 font-bold {{ $isOutOfStock ? 'text-red-700' : 'text-sage-700' }}">{{ $isOutOfStock ? 'Habis' : $product->stock . ' unit tersisa' }}</p>@endif</div></div>
                <div class="mt-6"><h2 class="font-serif font-bold text-xl text-brown-900">Tentang kudapan ini</h2><div class="mt-2 text-base text-brown-700 leading-relaxed whitespace-pre-line">{{ $product->description }}</div></div>

                <div class="mt-8 pt-6 border-t border-cream-200 space-y-4">
                    @if (session('success'))
                        <div class="p-4 rounded-2xl bg-sage-100 border border-sage-200 text-sage-800 text-sm font-semibold">{{ session('success') }}</div>
                    @endif
                    @if (session('error'))
                        <div class="p-4 rounded-2xl bg-red-50 border border-red-200 text-red-700 text-sm font-semibold">{{ session('error') }}</div>
                    @endif
                    @auth
                        @if ($isOutOfStock)
                            <button type="button" disabled class="w-full py-4 rounded-2xl font-bold text-base bg-cream-200 text-brown-400">Stok Habis</button>
                        @else
                            <form method="POST" action="{{ route('cart.store') }}" class="flex items-center gap-3">
                                @csrf
                                <input type="hidden" name="product_id" value="{{ $product->id }}">
                                <label for="quantity" class="sr-only">Jumlah</label>
                                <input id="quantity" type="number" name="quantity" value="1" min="1" max="{{ $product->isStock() ? max(1, (int) $product->stock) : 99 }}" class="w-24 rounded-2xl border-2 border-cream-300 py-4 text-center font-bold focus:border-terracotta-dark focus:ring-2 focus:ring-terracotta/20">
                                <button type="submit" class="flex-1 py-4 rounded-2xl bg-terracotta-dark text-white font-bold hover:bg-terracotta-700">Tambah ke Keranjang</button>
                            </form>
                        @endif
                    @else
                        <a href="{{ route('login') }}" class="block w-full py-4 rounded-2xl bg-terracotta-dark text-white text-center font-bold hover:bg-terracotta-700">Masuk untuk Memesan</a>
                    @endauth
                    <a href="https://wa.me/{{ \App\Models\StoreSetting::whatsappNumber() }}?text={{ urlencode('Halo Toples Lokal, saya tertarik dengan produk: ' . $product->name) }}" target="_blank" rel="noopener noreferrer" class="block w-full py-3.5 rounded-2xl border-2 border-sage-500 text-sage-700 text-center font-bold">Tanya lewat WhatsApp</a>
                    <div class="text-xs text-brown-500"><p>Bayar lewat transfer, QRIS, atau tunai</p><p>Diantar atau ambil sendiri di UMKM</p></div>
                </div>
            </div>
        </div>
        @if ($relatedProducts->isNotEmpty())
            <section class="mt-20">
                <div class="flex items-center justify-between mb-8"><h2 class="font-serif font-bold text-3xl text-brown-900">Kudapan lain yang mungkin Anda suka</h2><a href="{{ route('products.index') }}" class="font-bold text-terracotta-dark">Buka katalog</a></div>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">@foreach ($relatedProducts as $related)<x-product-card :product="$related" />@endforeach</div>
            </section>
        @endif
    </div>
</x-public-layout>

