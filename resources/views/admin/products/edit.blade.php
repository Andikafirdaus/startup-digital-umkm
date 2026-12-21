<x-admin-layout>
    <x-slot name="header">Ubah Produk</x-slot>

    <a href="{{ route('admin.products.index') }}" class="mb-4 inline-flex items-center gap-1 text-xs font-semibold text-terracotta-dark hover:underline"><svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="m14 6-6 6 6 6"/></svg> Kembali ke Daftar Produk</a>

    <div class="mb-5">
        <h2 class="font-serif font-bold text-xl text-brown-900 mb-1">Ubah: {{ $product->name }}</h2>
        <p class="text-xs text-brown-500 mb-4">Perbarui informasi produk.</p>
    </div>

    <form method="POST" action="{{ route('admin.products.update', $product) }}" enctype="multipart/form-data"
          x-data="{ salesType: '{{ old('sales_type', $product->sales_type) }}' }" class="grid gap-5 lg:grid-cols-[minmax(0,2fr)_minmax(0,1fr)] lg:items-start">
        <section class="min-w-0 space-y-4 rounded-[22px] border border-cream-200 bg-white p-5 shadow-warm sm:p-6">
            <h3 class="font-serif text-xl font-bold text-brown-900">Informasi produk</h3>
            @if ($categories->isEmpty())
                <p class="p-3 rounded-xl bg-amber-50 text-xs">Belum ada kategori. Tambah kategori dulu. <a href="{{ route('admin.categories.create') }}" class="text-terracotta underline">Tambah kategori</a></p>
            @endif
            @csrf
            @method('PUT')

            <div>
                <x-input-label class="!font-semibold !text-brown-800" for="name" value="Nama Produk *" />
                <x-admin-field id="name" name="name" type="text" :value="old('name', $product->name)" required autofocus />
                <x-input-error :messages="$errors->get('name')" class="mt-1" />
            </div>

            <div>
                <x-input-label class="!font-semibold !text-brown-800" for="category_id" value="Kategori *" />
                <select id="category_id" name="category_id" required class="mt-1 block w-full rounded-xl border-cream-300 text-sm focus:border-terracotta focus:ring-terracotta">
                    @foreach ($categories as $cat)
                        <option value="{{ $cat->id }}" {{ old('category_id', $product->category_id) == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <x-input-label class="!font-semibold !text-brown-800" for="description" value="Deskripsi Produk *" />
                <textarea id="description" name="description" rows="3" required class="mt-1 block w-full rounded-xl border-cream-300 text-sm focus:border-terracotta focus:ring-terracotta">{{ old('description', $product->description) }}</textarea>
                <x-input-error :messages="$errors->get('description')" class="mt-1" />
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <x-input-label class="!font-semibold !text-brown-800" for="base_price" value="Harga UMKM (Rp) *" />
                    <x-admin-field id="base_price" name="base_price" type="number" min="1000" max="100000000" step="1" :value="old('base_price', $product->base_price)" required />
                    <x-input-error :messages="$errors->get('base_price')" class="mt-1" />
                </div>
                <div>
                    <x-input-label class="!font-semibold !text-brown-800" for="sales_type" value="Jenis Penjualan *" />
                    <select id="sales_type" name="sales_type" x-model="salesType" required class="mt-1 block w-full rounded-xl border-cream-300 text-sm focus:border-terracotta focus:ring-terracotta">
                        <option value="stock">Stok Tersedia</option>
                        <option value="preorder">Pesan dulu</option>
                    </select>
                </div>
            </div>

            <div x-show="salesType === 'stock'" class="p-3 rounded-xl bg-cream-50 border border-cream-200">
                <x-input-label class="!font-semibold !text-brown-800" for="stock" value="Jumlah Stok *" />
                <x-admin-field id="stock" name="stock" type="number" min="0" :value="old('stock', $product->stock ?? 0)" />
                <x-input-error :messages="$errors->get('stock')" class="mt-1" />
            </div>

            <div x-show="salesType === 'preorder'" class="p-3 rounded-xl bg-cream-50 border border-cream-200">
                <x-input-label class="!font-semibold !text-brown-800" for="preorder_duration" value="Estimasi Waktu Pembuatan" />
                <x-admin-field id="preorder_duration" name="preorder_duration" type="text" :value="old('preorder_duration', $product->preorder_duration)" placeholder="Contoh: 2-3 hari kerja" />
                <x-input-error :messages="$errors->get('preorder_duration')" class="mt-1" />
            </div>

            @include('admin.products.umkm-fields')
        </section>

        <div class="min-w-0 space-y-5">
            <section class="rounded-[22px] border border-cream-200 bg-white p-5 shadow-warm sm:p-6">
                <h3 class="mb-4 font-serif text-xl font-bold text-brown-900">Foto produk</h3>
                <div>
                    <x-input-label class="!font-semibold !text-brown-800" for="image" value="Ganti Foto (Opsional, maks 2MB)" />
                    @if ($product->image)
                        <div class="mb-3">
                            <img src="{{ asset('storage/' . $product->image) }}" alt="{{ $product->name }}" class="aspect-video w-full rounded-xl border border-cream-200 bg-cream-50 object-contain">
                            <span class="mt-1 block text-xs text-brown-600">Foto terpasang</span>
                        </div>
                    @else
                        <div class="mb-3 flex aspect-video items-center justify-center rounded-xl border border-dashed border-cream-300 bg-cream-50 text-brown-500"><svg aria-hidden="true" class="h-8 w-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="3" y="4" width="18" height="16" rx="2"/><path stroke-linecap="round" stroke-linejoin="round" d="m3 16 5-5 4 4 3-3 6 6"/><circle cx="15" cy="9" r="1"/></svg></div>
                    @endif
                    <input id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp" class="mt-2 block w-full rounded-xl border border-cream-300 bg-white text-xs text-brown-700 file:mr-2 file:border-0 file:bg-cream-100 file:px-3 file:py-2 file:font-semibold file:text-brown-800 focus-visible:outline-terracotta">
                    <x-input-error :messages="$errors->get('image')" class="mt-1" />
                </div>
            </section>
            <section class="rounded-[22px] border border-cream-200 bg-white p-5 shadow-warm sm:p-6">
                <h3 class="mb-4 font-serif text-xl font-bold text-brown-900">Status</h3>
                <div class="grid gap-3 text-sm text-brown-800">
                    <label class="flex items-center gap-1.5"><input type="checkbox" name="is_best_seller" value="1" {{ old('is_best_seller', $product->is_best_seller) ? 'checked' : '' }} class="rounded border-cream-300 text-terracotta focus:ring-terracotta"> <svg aria-hidden="true" class="h-4 w-4 text-terracotta-dark" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path stroke-linejoin="round" d="m12 3 2.8 5.7 6.2.9-4.5 4.4 1.1 6.2-5.6-2.9-5.6 2.9 1.1-6.2L3 9.6l6.2-.9z"/></svg> <span>Terlaris</span></label>
                    <label class="flex items-center gap-1.5"><input type="checkbox" name="is_recommended" value="1" {{ old('is_recommended', $product->is_recommended) ? 'checked' : '' }} class="rounded border-cream-300 text-terracotta focus:ring-terracotta"> <span>Rekomendasi</span></label>
                    <label class="flex items-center gap-1.5"><input type="checkbox" name="is_active" value="1" {{ old('is_active', $product->is_active) ? 'checked' : '' }} class="rounded border-cream-300 text-terracotta focus:ring-terracotta"> <span>Aktif</span></label>
                </div>
            </section>
        </div>

        <div class="flex justify-end gap-3 lg:col-span-2">
            <a href="{{ route('admin.products.index') }}" class="px-4 py-2.5 rounded-xl border border-cream-300 text-xs font-semibold text-brown-800 hover:bg-cream-100">Batal</a>
            <button type="submit" class="px-5 py-2.5 rounded-xl text-xs font-semibold bg-terracotta-dark text-white hover:bg-terracotta-700 shadow-sm">Simpan</button>
        </div>
    </form>
</x-admin-layout>
