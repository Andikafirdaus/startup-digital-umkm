<x-admin-layout>
    <x-slot name="header">Kelola Produk</x-slot>

    @if ($categories->isEmpty())
        <p class="mb-4 p-4 bg-amber-50 rounded-xl text-xs">Belum ada kategori. Tambah kategori dulu. <a href="{{ route('admin.categories.create') }}" class="text-terracotta underline">Tambah kategori</a></p>
    @endif
    @if (! \App\Models\Umkm::exists())
        <p class="mb-4 p-4 bg-amber-50 rounded-xl text-xs">Belum ada UMKM. Tambah UMKM dulu. <a href="{{ route('admin.umkms.create') }}" class="text-terracotta underline">Tambah UMKM</a></p>
    @endif
    <section class="bg-white rounded-[22px] border border-cream-200 shadow-warm overflow-hidden">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 px-5 py-5 sm:px-6">
            <div>
                <h2 class="font-serif font-bold text-xl text-brown-900">Daftar Produk</h2>
                <p class="text-xs text-brown-500 mt-0.5">Kelola informasi produk, harga, stok, dan jenis penjualan.</p>
            </div>
            <a href="{{ route('admin.products.create') }}" class="inline-flex self-start sm:self-auto items-center gap-2 px-4 py-2.5 rounded-xl text-xs font-semibold bg-terracotta-dark text-white hover:bg-terracotta-700 shadow-sm">
                <svg aria-hidden="true" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M12 4v16m8-8H4"/></svg>
                Tambah Produk
            </a>
        </div>

        {{-- Filter --}}
        <form method="GET" action="{{ route('admin.products.index') }}" class="px-5 pb-5 sm:px-6 grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-[minmax(0,1.3fr)_repeat(3,minmax(0,1fr))_auto] gap-2 text-xs">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari kudapan..." class="w-full min-w-0 rounded-full border-cream-300 text-xs focus:border-terracotta focus:ring-terracotta">
            <select name="category_id" class="w-full min-w-0 rounded-full border-cream-300 text-xs focus:border-terracotta focus:ring-terracotta">
                <option value="">Semua Kategori</option>
                @foreach ($categories as $cat)
                    <option value="{{ $cat->id }}" {{ request('category_id') == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                @endforeach
            </select>
            <select name="sales_type" class="w-full min-w-0 rounded-full border-cream-300 text-xs focus:border-terracotta focus:ring-terracotta">
                <option value="">Semua Jenis</option>
                <option value="stock" {{ request('sales_type') === 'stock' ? 'selected' : '' }}>Stok</option>
                <option value="preorder" {{ request('sales_type') === 'preorder' ? 'selected' : '' }}>Pesan dulu</option>
            </select>
            <select name="status" class="w-full min-w-0 rounded-full border-cream-300 text-xs focus:border-terracotta focus:ring-terracotta">
                <option value="">Semua Status</option>
                <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Aktif</option>
                <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Nonaktif</option>
            </select>
            <div class="flex gap-2 items-center min-w-0">
                <button type="submit" class="flex-grow px-4 py-2 rounded-full font-semibold bg-cream-100 text-brown-800 hover:bg-cream-200">Terapkan</button>
                @if (request()->hasAny(['search', 'category_id', 'sales_type', 'status']))
                    <a href="{{ route('admin.products.index') }}" class="px-2 py-2 whitespace-nowrap text-brown-600 hover:underline">Hapus filter</a>
                @endif
            </div>
        </form>
        <div class="overflow-x-auto border-t border-cream-100">
            <table class="w-full text-xs text-left">
                <thead class="bg-cream-100 border-b border-cream-200 text-brown-700 uppercase font-semibold">
                    <tr>
                        <th class="px-4 py-3">Produk</th>
                        <th class="px-4 py-3">Kategori</th>
                        <th class="px-4 py-3">Harga</th>
                        <th class="px-4 py-3 text-center">Stok</th>
                        <th class="px-4 py-3 text-center">Status</th>
                        <th class="px-4 py-3 text-right whitespace-nowrap">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-cream-100">
                    @forelse ($products as $p)
                        <tr class="hover:bg-cream-50 transition-colors">
                            <td class="px-4 py-3 font-semibold text-brown-900">
                                <div class="flex items-center gap-3">
                                    @if ($p->image)
                                        <img src="{{ asset('storage/'.$p->image) }}" alt="{{ $p->name }}" class="w-11 h-11 rounded-xl object-cover shrink-0">
                                    @else
                                        <span class="w-11 h-11 rounded-xl bg-cream-100 flex items-center justify-center shrink-0">{{ mb_strtoupper(mb_substr($p->name, 0, 1)) }}</span>
                                    @endif
                                    <div class="min-w-0">
                                        <p>{{ $p->name }}</p>
                                        <p class="mt-1 font-normal text-brown-600">{{ $p->umkm?->name ?? 'Belum punya UMKM' }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3 text-brown-600">{{ $p->category->name ?? '-' }}</td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <p class="font-bold text-brown-900">Rp{{ number_format($p->price, 0, ',', '.') }}</p>
                                <p class="text-[10px] text-brown-500 mt-1">UMKM Rp{{ number_format($p->base_price, 0, ',', '.') }}</p>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold {{ $p->isPreorder() ? 'bg-terracotta-100 text-terracotta-700' : 'bg-sage-100 text-sage-700' }}">
                                    {{ $p->isPreorder() ? 'Pesan dulu' : 'Stok' }}
                                </span>
                                <div class="mt-2">
                                @if ($p->isStock())
                                    <span class="px-2 py-0.5 rounded-full font-bold {{ $p->stock <= 5 ? ($p->stock == 0 ? 'bg-red-100 text-red-700' : 'bg-amber-100 text-amber-800') : 'bg-cream-100 text-brown-700' }}">
                                        {{ $p->stock }}
                                    </span>
                                @else
                                    <span class="text-[11px] text-brown-500">{{ $p->preorder_duration ?: '-' }}</span>
                                @endif
                                </div>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold {{ $p->is_active ? 'bg-sage-100 text-sage-800 border border-sage-200' : 'bg-gray-100 text-gray-700' }}">
                                    {{ $p->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                                @if ($p->isStock() && $p->stock <= 0)
                                    <span class="mt-1 block w-fit mx-auto rounded-full bg-red-100 px-2 py-0.5 text-[10px] font-semibold text-red-700">Habis</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap space-x-2">
                                <a href="{{ route('admin.products.edit', $p) }}" class="text-terracotta-dark hover:underline font-semibold">Ubah</a>
                                <form method="POST" action="{{ route('admin.products.toggle-status', $p) }}" class="inline">
                                    @csrf @method('PATCH')
                                    <button type="submit" class="text-brown-500 hover:text-brown-800 text-[11px]" onclick="return confirm('Ubah status produk ini?')">
                                        {{ $p->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-8 text-center text-brown-400">Belum ada produk. Setelah kategori dan UMKM siap, <a href="{{ route('admin.products.create') }}" class="text-terracotta underline">tambah produk pertama</a>.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($products->hasPages())
            <div class="p-4 border-t border-cream-100">{{ $products->links() }}</div>
        @endif
    </section>
</x-admin-layout>
