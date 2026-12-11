<x-admin-layout>
    <x-slot name="header">Dashboard</x-slot>

    {{-- Welcome --}}
    <div class="bg-white rounded-3xl p-6 border border-cream-200 shadow-warm mb-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <span class="inline-flex px-3 py-1 rounded-full text-xs font-semibold bg-cream-200 text-brown-800 mb-2">Panel Pengelola</span>
                <h2 class="font-serif font-bold text-2xl text-brown-900">Selamat datang, {{ Auth::user()->name }}! 👋</h2>
                <p class="text-xs text-brown-500 mt-1">Kelola produk dan kategori kue dari panel ini.</p>
            </div>
            <div class="flex gap-2">
                <a href="{{ route('admin.products.create') }}" class="px-4 py-2.5 rounded-xl text-xs font-semibold bg-terracotta text-white hover:bg-terracotta-dark shadow-sm">+ Tambah Produk</a>
                <a href="{{ route('admin.categories.create') }}" class="px-4 py-2.5 rounded-xl text-xs font-semibold bg-cream-200 text-brown-800 hover:bg-cream-300">+ Kategori</a>
            </div>
        </div>
    </div>

    {{-- Stats --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <div class="bg-white rounded-2xl p-5 border border-cream-200 shadow-warm">
            <span class="text-xs text-brown-500">Total Produk</span>
            <div class="text-3xl font-bold font-serif text-brown-900 mt-1">{{ $stats['total_products'] }}</div>
        </div>
        <div class="bg-white rounded-2xl p-5 border border-cream-200 shadow-warm">
            <span class="text-xs text-brown-500">Total Pesanan</span>
            <div class="text-3xl font-bold font-serif text-brown-900 mt-1">{{ $stats['total_orders'] }}</div>
        </div>
        <div class="bg-white rounded-2xl p-5 border border-cream-200 shadow-warm">
            <span class="text-xs text-brown-500">Menunggu Bayar</span>
            <div class="text-3xl font-bold font-serif {{ $stats['pending_orders'] > 0 ? 'text-amber-600' : 'text-sage-600' }} mt-1">{{ $stats['pending_orders'] }}</div>
        </div>
        <div class="bg-white rounded-2xl p-5 border border-cream-200 shadow-warm">
            <span class="text-xs text-brown-500">Stok Menipis (≤5)</span>
            <div class="text-3xl font-bold font-serif {{ $stats['low_stock_count'] > 0 ? 'text-red-600' : 'text-brown-900' }} mt-1">{{ $stats['low_stock_count'] }}</div>
        </div>
    </div>

    {{-- Low Stock & Transaksi --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-white rounded-3xl p-6 border border-cream-200 shadow-warm">
            <div class="flex items-center justify-between mb-4">
                <h3 class="font-serif font-bold text-base text-brown-900">Perhatian: Stok Menipis</h3>
                <a href="{{ route('admin.products.index') }}" class="text-xs text-terracotta hover:underline">Semua Produk →</a>
            </div>
            @if ($lowStockProducts->isEmpty())
                <div class="text-center py-6 text-xs text-brown-400">Semua produk stok aman (&gt; 5).</div>
            @else
                <div class="divide-y divide-cream-100">
                    @foreach ($lowStockProducts as $p)
                        <div class="py-2 flex items-center justify-between text-xs">
                            <div>
                                <p class="font-semibold text-brown-900">{{ $p->name }}</p>
                                <p class="text-[11px] text-brown-400">{{ $p->category->name ?? '-' }}</p>
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="px-2 py-0.5 rounded-full font-bold {{ $p->stock == 0 ? 'bg-red-100 text-red-700' : 'bg-amber-100 text-amber-800' }}">
                                    {{ $p->stock == 0 ? 'Habis' : 'Sisa ' . $p->stock }}
                                </span>
                                <a href="{{ route('admin.products.edit', $p) }}" class="text-terracotta hover:underline">Edit</a>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="bg-white rounded-3xl p-6 border border-cream-200 shadow-warm">
            <div class="flex items-center justify-between mb-4">
                <h3 class="font-serif font-bold text-base text-brown-900">Pesanan Masuk & Verifikasi</h3>
                <a href="{{ route('admin.orders.index') }}" class="text-xs text-terracotta font-semibold hover:underline">Kelola Pesanan →</a>
            </div>
            <div class="space-y-3 text-xs">
                <div class="p-3 rounded-xl bg-cream-50 border border-cream-200 flex justify-between items-center">
                    <span>Menunggu Pembayaran</span>
                    <span class="font-bold text-amber-700">{{ $stats['pending_orders'] }}</span>
                </div>
                <div class="p-3 rounded-xl bg-cream-50 border border-cream-200 flex justify-between items-center">
                    <span>Menunggu Verifikasi Pembayaran</span>
                    <span class="font-bold text-blue-700">{{ $stats['awaiting_payment'] }}</span>
                </div>
                <div class="p-3 rounded-xl bg-cream-50 border border-cream-200 flex justify-between items-center">
                    <span>Sedang Diproses</span>
                    <span class="font-bold text-terracotta">{{ $stats['processing_orders'] }}</span>
                </div>
                <div class="p-3 rounded-xl bg-sage-50 border border-sage-200 flex justify-between items-center">
                    <span>Total Pesanan</span>
                    <span class="font-serif font-bold text-base text-sage-800">{{ $stats['total_orders'] }}</span>
                </div>
            </div>
        </div>
    </div>
</x-admin-layout>
