<x-admin-layout>
    <x-slot name="header">Kelola UMKM</x-slot>

    <section class="bg-white rounded-[22px] border border-cream-200 shadow-warm overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-4 p-5 sm:px-6">
            <h2 class="font-serif font-bold text-xl text-brown-900">Daftar UMKM</h2>
            <a href="{{ route('admin.umkms.create') }}" class="inline-flex items-center gap-2 rounded-xl bg-terracotta-dark px-4 py-2.5 text-xs font-semibold text-white hover:bg-terracotta-700">
                <svg aria-hidden="true" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M12 4v16m8-8H4"/></svg>
                Tambah UMKM
            </a>
        </div>
        <form method="GET" class="flex flex-col sm:flex-row gap-3 px-5 pb-5 text-xs sm:px-6">
            <input name="search" value="{{ request('search') }}" placeholder="Cari nama UMKM..." class="grow rounded-xl border-cream-300 text-xs focus:border-terracotta focus:ring-terracotta">
            <select name="status" class="rounded-xl border-cream-300 text-xs focus:border-terracotta focus:ring-terracotta">
                <option value="">Semua status</option>
                <option value="active" @selected(request('status') === 'active')>Aktif</option>
                <option value="inactive" @selected(request('status') === 'inactive')>Nonaktif</option>
            </select>
            <button class="rounded-full bg-cream-200 px-4 py-2 font-semibold text-brown-800 hover:bg-cream-300">Cari</button>
        </form>
        <div class="overflow-x-auto border-t border-cream-100">
            <table class="w-full text-left text-xs">
                <thead class="bg-cream-100 text-brown-700">
                    <tr>
                        <th class="px-4 py-3">Nama <span class="sr-only">/ Daerah asal</span></th>
                        <th class="px-4 py-3 text-center">Jumlah produk</th>
                        <th class="px-4 py-3 text-center">Status</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-cream-100">
                    @forelse ($umkms as $umkm)
                        <tr class="hover:bg-cream-50 transition-colors">
                            <td class="px-4 py-3">
                                <p class="font-semibold text-brown-900">{{ $umkm->name }}</p>
                                <p class="mt-1 text-brown-600">{{ $umkm->region }}</p>
                            </td>
                            <td class="px-4 py-3 text-center">{{ $umkm->products_count }}</td>
                            <td class="px-4 py-3 text-center">
                                <span class="inline-block rounded-full px-2.5 py-1 text-[10px] font-semibold {{ $umkm->is_active ? 'bg-sage-100 text-sage-800' : 'bg-gray-100 text-gray-700' }}">{{ $umkm->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <a href="{{ route('admin.umkms.edit', $umkm) }}" class="font-semibold text-terracotta-dark hover:underline">Ubah</a>
                                <form method="POST" action="{{ route('admin.umkms.toggle-status', $umkm) }}" class="inline ml-3">
                                    @csrf @method('PATCH')
                                    <button class="text-brown-600 hover:underline">{{ $umkm->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="p-8 text-center text-brown-600">Belum ada UMKM. Tambah UMKM dulu melalui tombol di atas.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($umkms->hasPages())
            <div class="border-t border-cream-100 p-4">{{ $umkms->links() }}</div>
        @endif
    </section>
</x-admin-layout>
