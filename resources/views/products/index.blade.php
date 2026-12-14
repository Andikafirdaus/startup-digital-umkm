<x-public-layout>
    <x-slot name="title">Katalog Kudapan Tradisional</x-slot>

    <div class="bg-cream-100/60 border-b border-cream-200 py-10">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <h1 class="font-serif font-bold text-3xl sm:text-4xl text-brown-900 mb-2">Katalog Kudapan Toples Lokal</h1>
            <p class="text-xs sm:text-sm text-brown-600">Pilihan aneka kudapan tradisional rumahan, tersedia siap stok maupun pre-order.</p>
        </div>
    </div>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
        {{-- Filter & Pencarian --}}
        <form method="GET" action="{{ route('products.index') }}" class="bg-white rounded-2xl p-4 border border-cream-200 shadow-warm mb-8 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama kudapan atau UMKM..."
                   class="rounded-xl border-gray-300 focus:border-terracotta focus:ring focus:ring-terracotta/20 text-xs">

            <select name="category" class="rounded-xl border-gray-300 focus:border-terracotta focus:ring focus:ring-terracotta/20 text-xs">
                <option value="">Semua Kategori</option>
                @foreach ($categories as $cat)
                    <option value="{{ $cat->id }}" {{ request('category') == $cat->id ? 'selected' : '' }}>
                        {{ $cat->name }} ({{ $cat->products_count }})
                    </option>
                @endforeach
            </select>

            <select name="sales_type" class="rounded-xl border-gray-300 focus:border-terracotta focus:ring focus:ring-terracotta/20 text-xs">
                <option value="">Semua Jenis Penjualan</option>
                <option value="stock" {{ request('sales_type') === 'stock' ? 'selected' : '' }}>Stok Tersedia</option>
                <option value="preorder" {{ request('sales_type') === 'preorder' ? 'selected' : '' }}>Pre-order</option>
            </select>

            <div class="flex gap-2">
                <button type="submit" class="flex-grow py-2.5 rounded-xl font-semibold bg-terracotta text-white hover:bg-terracotta-dark transition-colors">
                    Terapkan
                </button>
                @if (request()->hasAny(['search', 'category', 'sales_type']))
                    <a href="{{ route('products.index') }}" class="px-3 py-2.5 rounded-xl text-brown-500 hover:text-brown-800 flex items-center">
                        Reset
                    </a>
                @endif
            </div>
        </form>

        {{-- Grid Produk --}}
        @if ($products->isEmpty())
            <div class="bg-white rounded-3xl p-12 text-center border border-cream-200 shadow-warm max-w-md mx-auto my-8">
                <div class="w-12 h-12 rounded-2xl bg-cream-100 text-brown-400 flex items-center justify-center mx-auto mb-3 font-serif font-bold text-xl">
                    TL
                </div>
                <h3 class="font-serif font-bold text-lg text-brown-900 mb-1">Kudapan Tidak Ditemukan</h3>
                <p class="text-xs text-brown-500 mb-4">Coba ubah kata kunci atau reset filter pencarian Anda.</p>
                <a href="{{ route('products.index') }}" class="inline-flex px-4 py-2 rounded-xl text-xs font-semibold bg-terracotta text-white">
                    Lihat Semua Kudapan
                </a>
            </div>
        @else
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6 mb-10">
                @foreach ($products as $product)
                    <x-product-card :product="$product" />
                @endforeach
            </div>

            {{-- Pagination --}}
            <div class="pt-6 border-t border-cream-200">
                {{ $products->links() }}
            </div>
        @endif
    </div>
</x-public-layout>
