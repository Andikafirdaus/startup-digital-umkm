<x-public-layout>
    <x-slot name="title">Katalog Kudapan</x-slot>

    <x-page-header
        eyebrow="KATALOG KUDAPAN"
        title="Semua kudapan dari dapur sekitar Anda"
        subtitle="Pilih yang siap diambil hari ini, atau pesan lebih awal untuk hajatan dan acara keluarga."
    />

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <form method="GET" action="{{ route('products.index') }}" class="rounded-3xl bg-white border border-cream-200 p-2.5 flex gap-2">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama kudapan atau nama UMKM..." class="min-w-0 flex-1 rounded-2xl border-2 border-cream-300 px-4 py-3 text-base text-brown-900 focus:border-terracotta-dark focus:ring-2 focus:ring-terracotta/20">
            <input type="hidden" name="category" value="{{ request('category') }}">
            <input type="hidden" name="sales_type" value="{{ request('sales_type') }}">
            <button type="submit" class="rounded-2xl bg-terracotta-dark px-6 py-3 font-bold text-white hover:bg-terracotta-700">Cari</button>
        </form>

        <div class="mt-5 flex flex-wrap gap-2">
            <a href="{{ route('products.index', request()->only(['search', 'sales_type'])) }}" class="rounded-full px-4 py-2 text-sm font-semibold {{ request('category') ? 'bg-white border-2 border-cream-300 text-brown-700 hover:border-terracotta-dark' : 'bg-brown-900 text-cream-50' }}">Semua</a>
            @foreach ($categories as $cat)
                <a href="{{ route('products.index', array_merge(request()->only(['search', 'sales_type']), ['category' => $cat->id])) }}" class="rounded-full px-4 py-2 text-sm font-semibold {{ request('category') == $cat->id ? 'bg-brown-900 text-cream-50' : 'bg-white border-2 border-cream-300 text-brown-700 hover:border-terracotta-dark' }}">{{ $cat->name }} ({{ $cat->products_count }})</a>
            @endforeach
        </div>

        <div class="mt-5 inline-flex rounded-full bg-cream-200 p-1">
            @foreach ([['', 'Semua jenis'], ['stock', 'Stok tersedia'], ['preorder', 'Pre-order']] as [$value, $label])
                <a href="{{ route('products.index', array_merge(request()->only(['search', 'category']), ['sales_type' => $value])) }}" class="rounded-full px-4 py-2 text-sm {{ request('sales_type', '') === $value ? 'bg-white shadow font-bold' : 'text-brown-700' }}">{{ $label }}</a>
            @endforeach
        </div>

        @if ($products->isNotEmpty())
            <div class="mt-8 flex items-center justify-between gap-4 text-sm text-brown-600">
                <p>Menampilkan {{ $products->firstItem() }} sampai {{ $products->lastItem() }} dari {{ $products->total() }} kudapan</p>
                @if (request()->hasAny(['search', 'category', 'sales_type']))
                    <a href="{{ route('products.index') }}" class="font-bold text-terracotta-dark hover:underline">Reset filter</a>
                @endif
            </div>
            <div class="mt-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach ($products as $product)
                    <x-product-card :product="$product" />
                @endforeach
            </div>
            <div class="pt-8 mt-8 border-t border-cream-200">{{ $products->links() }}</div>
        @else
            <div class="my-12 max-w-lg mx-auto rounded-3xl bg-white border border-cream-200 p-12 text-center shadow-warm">
                <h2 class="font-serif font-bold text-2xl text-brown-900">Kudapan tidak ditemukan</h2>
                <p class="mt-3 text-base text-brown-600">Coba ubah kata kunci atau reset filter pencarian Anda.</p>
                <a href="{{ route('products.index') }}" class="mt-6 inline-flex rounded-2xl bg-terracotta-dark px-6 py-3 font-bold text-white hover:bg-terracotta-700">Lihat semua kudapan</a>
            </div>
        @endif
    </div>
</x-public-layout>
