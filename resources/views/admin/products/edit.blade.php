<x-admin-layout>
    <x-slot name="header">Edit Produk Kue</x-slot>

    <div class="max-w-2xl mx-auto">
        <div class="mb-4">
            <a href="{{ route('admin.products.index') }}" class="text-xs text-brown-500 hover:text-terracotta">← Kembali ke Daftar Produk</a>
        </div>

        <div class="bg-white rounded-3xl p-6 border border-cream-200 shadow-warm">
            <h2 class="font-serif font-bold text-xl text-brown-900 mb-1">Edit: {{ $product->name }}</h2>
            <p class="text-xs text-brown-500 mb-5">Perbarui informasi produk kue.</p>

            <form method="POST" action="{{ route('admin.products.update', $product) }}" enctype="multipart/form-data"
                  x-data="{ salesType: '{{ old('sales_type', $product->sales_type) }}' }" class="space-y-4 text-xs">
                @csrf
                @method('PUT')

                <div>
                    <x-input-label for="name" value="Nama Produk *" />
                    <x-text-input id="name" name="name" type="text" class="mt-1 block w-full" :value="old('name', $product->name)" required autofocus />
                    <x-input-error :messages="$errors->get('name')" class="mt-1" />
                </div>

                <div>
                    <x-input-label for="category_id" value="Kategori *" />
                    <select id="category_id" name="category_id" required class="mt-1 block w-full rounded-xl border-gray-300 text-xs">
                        @foreach ($categories as $cat)
                            <option value="{{ $cat->id }}" {{ old('category_id', $product->category_id) == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <x-input-label for="description" value="Deskripsi Produk *" />
                    <textarea id="description" name="description" rows="3" required class="mt-1 block w-full rounded-xl border-gray-300 text-xs">{{ old('description', $product->description) }}</textarea>
                    <x-input-error :messages="$errors->get('description')" class="mt-1" />
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <x-input-label for="price" value="Harga (Rp) *" />
                        <x-text-input id="price" name="price" type="number" min="0" step="500" class="mt-1 block w-full" :value="old('price', $product->price)" required />
                        <x-input-error :messages="$errors->get('price')" class="mt-1" />
                    </div>
                    <div>
                        <x-input-label for="sales_type" value="Jenis Penjualan *" />
                        <select id="sales_type" name="sales_type" x-model="salesType" required class="mt-1 block w-full rounded-xl border-gray-300 text-xs">
                            <option value="stock">Stok Tersedia</option>
                            <option value="preorder">Pre-order</option>
                        </select>
                    </div>
                </div>

                <div x-show="salesType === 'stock'" class="p-3 rounded-xl bg-cream-50 border border-cream-200">
                    <x-input-label for="stock" value="Jumlah Stok *" />
                    <x-text-input id="stock" name="stock" type="number" min="0" class="mt-1 block w-full" :value="old('stock', $product->stock ?? 0)" />
                    <x-input-error :messages="$errors->get('stock')" class="mt-1" />
                </div>

                <div x-show="salesType === 'preorder'" class="p-3 rounded-xl bg-cream-50 border border-cream-200">
                    <x-input-label for="preorder_duration" value="Estimasi Waktu Pembuatan" />
                    <x-text-input id="preorder_duration" name="preorder_duration" type="text" class="mt-1 block w-full" :value="old('preorder_duration', $product->preorder_duration)" placeholder="Contoh: 2-3 hari kerja" />
                    <x-input-error :messages="$errors->get('preorder_duration')" class="mt-1" />
                </div>

                <div>
                    <x-input-label for="umkm_name" value="Nama UMKM / pembuat" />
                    <x-text-input id="umkm_name" name="umkm_name" type="text" class="mt-1 block w-full" :value="old('umkm_name', $product->umkm_name)" maxlength="100" placeholder="Contoh: UMKM Bu Tini" />
                    <p class="text-xs text-brown-500 mt-1">Nama usaha/pembuat kue ini (opsional). Akan ditampilkan di katalog.</p>
                    <x-input-error :messages="$errors->get('umkm_name')" class="mt-1" />
                </div>

                <div>
                    <x-input-label for="umkm_origin" value="Daerah asal" />
                    <x-text-input id="umkm_origin" name="umkm_origin" type="text" class="mt-1 block w-full" :value="old('umkm_origin', $product->umkm_origin)" maxlength="100" placeholder="Contoh: Kabupaten Lebak" />
                    <p class="text-xs text-brown-500 mt-1">Kota/kabupaten asal pembuat (opsional).</p>
                    <x-input-error :messages="$errors->get('umkm_origin')" class="mt-1" />
                </div>

                <div>
                    <x-input-label for="image" value="Ganti Foto (Opsional, maks 2MB)" />
                    @if ($product->image)
                        <div class="mb-2 flex items-center gap-2">
                            <img src="{{ asset('storage/' . $product->image) }}" class="w-10 h-10 rounded-lg object-cover border">
                            <span class="text-[11px] text-brown-400">Foto terpasang</span>
                        </div>
                    @endif
                    <input id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp" class="mt-1 block w-full">
                    <x-input-error :messages="$errors->get('image')" class="mt-1" />
                </div>

                <div class="pt-2 border-t border-cream-100 flex gap-4">
                    <label class="flex items-center gap-1.5"><input type="checkbox" name="is_best_seller" value="1" {{ old('is_best_seller', $product->is_best_seller) ? 'checked' : '' }} class="rounded text-terracotta"> <span>★ Best</span></label>
                    <label class="flex items-center gap-1.5"><input type="checkbox" name="is_recommended" value="1" {{ old('is_recommended', $product->is_recommended) ? 'checked' : '' }} class="rounded text-terracotta"> <span>Rekomendasi</span></label>
                    <label class="flex items-center gap-1.5"><input type="checkbox" name="is_active" value="1" {{ old('is_active', $product->is_active) ? 'checked' : '' }} class="rounded text-terracotta"> <span>Aktif</span></label>
                </div>

                <div class="pt-3 flex justify-end gap-2 border-t border-cream-100">
                    <a href="{{ route('admin.products.index') }}" class="px-4 py-2 text-brown-600">Batal</a>
                    <button type="submit" class="px-5 py-2.5 rounded-xl font-semibold bg-terracotta text-white hover:bg-terracotta-dark shadow-sm">Simpan</button>
                </div>

                </div>
            </form>
        </div>
    </div>
</x-admin-layout>
