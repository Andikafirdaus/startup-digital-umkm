<x-admin-layout>
    <x-slot name="header">Tambah Produk Kue</x-slot>

    <div class="max-w-2xl mx-auto">
        <div class="mb-4">
            <a href="{{ route('admin.products.index') }}" class="text-xs text-brown-500 hover:text-terracotta">← Kembali ke Daftar Produk</a>
        </div>

        <div class="bg-white rounded-3xl p-6 border border-cream-200 shadow-warm">
            <h2 class="font-serif font-bold text-xl text-brown-900 mb-1">Tambah Produk Baru</h2>
            <p class="text-xs text-brown-500 mb-5">Isi data produk kue tradisional yang akan dijual.</p>

            <form method="POST" action="{{ route('admin.products.store') }}" enctype="multipart/form-data"
                  x-data="{ salesType: '{{ old('sales_type', 'stock') }}' }" class="space-y-4 text-xs">
                @if ($categories->isEmpty())
                    <p class="p-3 rounded-xl bg-amber-50">Belum ada kategori. Tambah kategori dulu. <a href="{{ route('admin.categories.create') }}" class="text-terracotta underline">Tambah kategori</a></p>
                @endif
                @csrf

                <div>
                    <x-input-label for="name" value="Nama Produk *" />
                    <x-text-input id="name" name="name" type="text" class="mt-1 block w-full" :value="old('name')" required autofocus placeholder="Contoh: Kue Lapis Legit" />
                    <x-input-error :messages="$errors->get('name')" class="mt-1" />
                </div>

                <div>
                    <x-input-label for="category_id" value="Kategori *" />
                    <select id="category_id" name="category_id" required class="mt-1 block w-full rounded-xl border-gray-300 text-xs">
                        <option value="">Pilih Kategori</option>
                        @foreach ($categories as $cat)
                            <option value="{{ $cat->id }}" {{ old('category_id') == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('category_id')" class="mt-1" />
                </div>

                <div>
                    <x-input-label for="description" value="Deskripsi Produk *" />
                    <textarea id="description" name="description" rows="3" required class="mt-1 block w-full rounded-xl border-gray-300 text-xs">{{ old('description') }}</textarea>
                    <x-input-error :messages="$errors->get('description')" class="mt-1" />
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <x-input-label for="base_price" value="Harga UMKM (Rp) *" />
                        <x-text-input id="base_price" name="base_price" type="number" min="1000" max="100000000" step="1" class="mt-1 block w-full" :value="old('base_price')" required />
                        <x-input-error :messages="$errors->get('base_price')" class="mt-1" />
                    </div>
                    <div>
                        <x-input-label for="sales_type" value="Jenis Penjualan *" />
                        <select id="sales_type" name="sales_type" x-model="salesType" required class="mt-1 block w-full rounded-xl border-gray-300 text-xs">
                            <option value="stock">Stok Tersedia</option>
                            <option value="preorder">Pesan dulu</option>
                        </select>
                    </div>
                </div>

                <div x-show="salesType === 'stock'" class="p-3 rounded-xl bg-cream-50 border border-cream-200">
                    <x-input-label for="stock" value="Jumlah Stok Awal *" />
                    <x-text-input id="stock" name="stock" type="number" min="0" class="mt-1 block w-full" :value="old('stock', 0)" />
                    <x-input-error :messages="$errors->get('stock')" class="mt-1" />
                </div>

                <div x-show="salesType === 'preorder'" class="p-3 rounded-xl bg-cream-50 border border-cream-200">
                    <x-input-label for="preorder_duration" value="Estimasi Waktu Pembuatan" />
                    <x-text-input id="preorder_duration" name="preorder_duration" type="text" class="mt-1 block w-full" :value="old('preorder_duration')" placeholder="Contoh: 2-3 hari kerja" />
                    <x-input-error :messages="$errors->get('preorder_duration')" class="mt-1" />
                </div>

                @include('admin.products.umkm-fields')

                <div>
                    <x-input-label for="image" value="Foto Produk (Opsional, maks 2MB)" />
                    <input id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp" class="mt-1 block w-full">
                    <x-input-error :messages="$errors->get('image')" class="mt-1" />
                </div>

                <div class="pt-2 border-t border-cream-100 flex gap-4">
                    <label class="flex items-center gap-1.5"><input type="checkbox" name="is_best_seller" value="1" {{ old('is_best_seller') ? 'checked' : '' }} class="rounded text-terracotta"> <span>★ Terlaris</span></label>
                    <label class="flex items-center gap-1.5"><input type="checkbox" name="is_recommended" value="1" {{ old('is_recommended') ? 'checked' : '' }} class="rounded text-terracotta"> <span>Rekomendasi</span></label>
                    <label class="flex items-center gap-1.5"><input type="checkbox" name="is_active" value="1" {{ old('is_active', true) ? 'checked' : '' }} class="rounded text-terracotta"> <span>Aktif</span></label>
                </div>

                <div class="pt-3 flex justify-end gap-2 border-t border-cream-100">
                    <a href="{{ route('admin.products.index') }}" class="px-4 py-2 text-brown-600">Batal</a>
                    <button type="submit" class="px-5 py-2.5 rounded-xl font-semibold bg-terracotta text-white hover:bg-terracotta-dark shadow-sm">Simpan Produk</button>
                </div>
            </form>
        </div>
    </div>
</x-admin-layout>
