<x-admin-layout>
    <x-slot name="header">Kelola UMKM</x-slot>
    <div class="mb-6 flex justify-between items-center">
        <h2 class="font-serif font-bold text-xl">Daftar UMKM</h2>
        <a href="{{ route('admin.umkms.create') }}" class="px-4 py-2 rounded-xl bg-terracotta text-white text-xs">+ Tambah UMKM</a>
    </div>
    <form method="GET" class="mb-4 flex gap-2 text-xs">
        <input name="search" value="{{ request('search') }}" placeholder="Cari nama UMKM..." class="rounded-xl border-gray-300">
        <select name="status" class="rounded-xl border-gray-300">
            <option value="">Semua status</option>
            <option value="active" @selected(request('status') === 'active')>Aktif</option>
            <option value="inactive" @selected(request('status') === 'inactive')>Nonaktif</option>
        </select>
        <button class="px-4 py-2 rounded-xl bg-cream-200">Cari</button>
    </form>
    <div class="bg-white rounded-2xl border border-cream-200 overflow-x-auto">
        <table class="w-full text-xs text-left">
            <thead class="bg-cream-100"><tr><th class="p-4">Nama</th><th>Daerah asal</th><th>Jumlah produk</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody>
                @forelse ($umkms as $umkm)
                    <tr class="border-t border-cream-100">
                        <td class="p-4">{{ $umkm->name }}</td><td>{{ $umkm->region }}</td><td>{{ $umkm->products_count }}</td><td>{{ $umkm->is_active ? 'Aktif' : 'Nonaktif' }}</td>
                        <td><a href="{{ route('admin.umkms.edit', $umkm) }}" class="text-terracotta">Ubah</a>
                            <form method="POST" action="{{ route('admin.umkms.toggle-status', $umkm) }}" class="inline ml-3">
                                @csrf @method('PATCH')
                                <button>{{ $umkm->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="p-6 text-center">Belum ada UMKM. Tambah UMKM dulu melalui tombol di atas.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $umkms->links() }}</div>
</x-admin-layout>
