<x-admin-layout>
    <x-slot name="header">Dashboard</x-slot>
    <x-slot name="subtitle">Ringkasan toko dan aktivitas bulan ini</x-slot>

    {{-- Welcome --}}
    <div class="bg-gradient-to-br from-white to-cream-50 rounded-[22px] p-6 border border-cream-200 shadow-warm mb-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <span class="inline-flex px-3 py-1 rounded-full text-[11px] font-semibold bg-terracotta-100 text-terracotta-700 mb-2">Panel Pengelola</span>
                <h2 class="font-serif font-bold text-2xl text-brown-900">Selamat datang, Admin</h2>
                <p class="text-xs text-brown-500 mt-1.5">Kelola UMKM, produk, pesanan, dan laporan dari panel ini.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('admin.products.create') }}" class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl text-xs font-semibold bg-terracotta-dark text-white hover:bg-terracotta-700 shadow-sm transition-colors">
                    <svg aria-hidden="true" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    Tambah Produk
                </a>
                <a href="{{ route('admin.categories.create') }}" class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl text-xs font-semibold bg-cream-200 text-brown-800 hover:bg-cream-300 transition-colors">
                    <svg aria-hidden="true" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    Tambah Kategori
                </a>
            </div>
        </div>
    </div>

    @include('admin.dashboard-summary')

    <div class="bg-white rounded-[22px] p-6 border border-cream-200 shadow-warm">
        <div class="flex items-center justify-between mb-4 pb-3 border-b border-cream-100">
            <h3 class="font-serif font-bold text-lg text-brown-900">Perhatian: Stok Menipis</h3>
            <a href="{{ route('admin.products.index') }}" class="inline-flex items-center gap-1 text-xs text-terracotta-dark hover:underline font-semibold">
                Semua Produk
                <svg aria-hidden="true" class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6 6 6-6 6"/></svg>
            </a>
        </div>
        @if ($lowStockProducts->isEmpty())
            <div class="text-center py-8 text-sm text-brown-400">Semua produk stok aman (&gt; 5).</div>
        @else
            <div class="divide-y divide-cream-100">
                @foreach ($lowStockProducts as $p)
                    <div class="py-3 flex items-center justify-between text-xs gap-3">
                        <div class="min-w-0">
                            <p class="font-semibold text-brown-900 truncate">{{ $p->name }}</p>
                            <p class="text-[11px] text-brown-400 mt-0.5">{{ $p->category->name ?? '-' }}</p>
                        </div>
                        <div class="flex shrink-0 items-center gap-2">
                            <span class="px-2.5 py-1 rounded-full text-[11px] font-bold {{ $p->stock == 0 ? 'bg-red-100 text-red-700' : 'bg-amber-100 text-amber-800' }}">
                                {{ $p->stock == 0 ? 'Habis' : 'Sisa ' . $p->stock }}
                            </span>
                            <a href="{{ route('admin.products.edit', $p) }}" class="text-terracotta hover:text-terracotta-dark font-semibold hover:underline">Edit</a>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</x-admin-layout>
