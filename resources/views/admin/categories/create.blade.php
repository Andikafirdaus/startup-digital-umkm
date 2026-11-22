<x-admin-layout>
    <x-slot name="header">Tambah Kategori</x-slot>

    <div class="max-w-2xl mx-auto">
        <div class="mb-4">
            <a href="{{ route('admin.categories.index') }}" class="text-xs text-brown-500 hover:text-terracotta">← Kembali ke Daftar Kategori</a>
        </div>

        <div class="bg-white rounded-3xl p-6 sm:p-8 border border-cream-200 shadow-warm">
            <h2 class="font-serif font-bold text-xl text-brown-900 mb-1">Tambah Kategori Baru</h2>
            <p class="text-xs text-brown-500 mb-6">Buat kategori baru untuk mengelompokkan produk kue.</p>

            <form method="POST" action="{{ route('admin.categories.store') }}" class="space-y-5">
                @csrf

                <div>
                    <x-input-label for="name" value="Nama Kategori *" />
                    <x-text-input id="name" name="name" type="text" class="mt-1 block w-full" :value="old('name')" required autofocus placeholder="Contoh: Kue Basah" />
                    <x-input-error :messages="$errors->get('name')" class="mt-1" />
                </div>

                <div>
                    <x-input-label for="description" value="Deskripsi (Opsional)" />
                    <textarea id="description" name="description" rows="3"
                              class="mt-1 block w-full rounded-xl border-gray-300 text-xs shadow-sm focus:border-terracotta focus:ring focus:ring-terracotta/20"
                              placeholder="Penjelasan singkat mengenai kategori kue ini...">{{ old('description') }}</textarea>
                    <x-input-error :messages="$errors->get('description')" class="mt-1" />
                </div>

                <div class="flex items-center gap-2 pt-2">
                    <input type="checkbox" id="is_active" name="is_active" value="1" {{ old('is_active', true) ? 'checked' : '' }}
                           class="rounded border-gray-300 text-terracotta shadow-sm focus:ring-terracotta">
                    <label for="is_active" class="text-xs font-medium text-brown-700">Kategori Aktif (dapat dilihat oleh pembeli)</label>
                </div>

                <div class="pt-4 flex items-center justify-end gap-3 border-t border-cream-100">
                    <a href="{{ route('admin.categories.index') }}" class="px-4 py-2 rounded-xl text-xs font-semibold text-brown-600 hover:bg-cream-100">
                        Batal
                    </a>
                    <button type="submit" class="px-5 py-2.5 rounded-xl text-xs font-semibold bg-terracotta text-white hover:bg-terracotta-dark shadow-sm">
                        Simpan Kategori
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-admin-layout>
