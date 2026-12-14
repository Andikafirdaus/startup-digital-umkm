<x-admin-layout>
    <x-slot name="header">Kelola Kategori</x-slot>

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div>
            <h2 class="font-serif font-bold text-xl text-brown-900">Daftar Kategori Kudapan</h2>
            <p class="text-xs text-brown-500 mt-0.5">Kategori yang dinonaktifkan tidak akan muncul di sisi pembeli.</p>
        </div>
        <a href="{{ route('admin.categories.create') }}"
           class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-xs font-semibold bg-terracotta text-white hover:bg-terracotta-dark shadow-sm">
            + Tambah Kategori
        </a>
    </div>

    {{-- Filter & Pencarian --}}
    <form method="GET" action="{{ route('admin.categories.index') }}" class="bg-white rounded-2xl p-4 border border-cream-200 shadow-warm mb-6 flex flex-col sm:flex-row gap-3">
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama kategori..."
               class="flex-grow rounded-xl border-gray-300 text-xs focus:border-terracotta focus:ring focus:ring-terracotta/20">

        <select name="status" class="rounded-xl border-gray-300 text-xs focus:border-terracotta focus:ring focus:ring-terracotta/20">
            <option value="">Semua Status</option>
            <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Aktif</option>
            <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Nonaktif</option>
        </select>

        <button type="submit" class="px-4 py-2 rounded-xl text-xs font-semibold bg-cream-200 text-brown-800 hover:bg-cream-300">
            Filter
        </button>
        @if (request()->hasAny(['search', 'status']))
            <a href="{{ route('admin.categories.index') }}" class="px-3 py-2 rounded-xl text-xs text-brown-500 hover:text-brown-800 text-center">Reset</a>
        @endif
    </form>

    {{-- Tabel Kategori --}}
    <div class="bg-white rounded-2xl border border-cream-200 shadow-warm overflow-hidden">
        <table class="w-full text-xs text-left">
            <thead class="bg-cream-100/70 border-b border-cream-200 text-brown-700 uppercase tracking-wider font-semibold">
                <tr>
                    <th class="px-4 py-3">Nama Kategori</th>
                    <th class="px-4 py-3 hidden md:table-cell">Deskripsi</th>
                    <th class="px-4 py-3 text-center">Jumlah Produk</th>
                    <th class="px-4 py-3 text-center">Status</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-cream-100">
                @forelse ($categories as $cat)
                    <tr class="hover:bg-cream-50/50">
                        <td class="px-4 py-3 font-semibold text-brown-900">
                            {{ $cat->name }}
                        </td>
                        <td class="px-4 py-3 text-brown-500 hidden md:table-cell max-w-xs truncate">
                            {{ $cat->description ?: '-' }}
                        </td>
                        <td class="px-4 py-3 text-center">
                            <span class="px-2 py-0.5 rounded-full bg-cream-100 text-brown-700 font-medium">
                                {{ $cat->products_count }} produk
                            </span>
                        </td>
                        <td class="px-4 py-3 text-center">
                            @if ($cat->is_active)
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-sage-50 text-sage-700 border border-sage-200">Aktif</span>
                            @else
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-gray-100 text-gray-500 border border-gray-200">Nonaktif</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right space-x-2">
                            <a href="{{ route('admin.categories.edit', $cat) }}" class="text-terracotta hover:underline font-medium">Edit</a>
                            {{-- Toggle status (bukan hapus permanen) --}}
                            <form method="POST" action="{{ route('admin.categories.toggle-status', $cat) }}" class="inline">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="text-brown-500 hover:text-brown-800 text-[11px]" onclick="return confirm('Ubah status kategori ini?')">
                                    {{ $cat->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-8 text-center text-brown-400">Belum ada kategori. Tambah kategori dulu. <a href="{{ route('admin.categories.create') }}" class="text-terracotta underline">Tambah kategori</a></td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        @if ($categories->hasPages())
            <div class="p-4 border-t border-cream-100">
                {{ $categories->links() }}
            </div>
        @endif
    </div>
</x-admin-layout>
