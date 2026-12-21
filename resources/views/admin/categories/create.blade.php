<x-admin-layout>
    <x-slot name="header">Tambah Kategori</x-slot>

    <div class="max-w-screen-sm mx-auto">
        <div class="mb-4">
            <a href="{{ route('admin.categories.index') }}" class="inline-flex items-center gap-1 text-xs font-semibold text-terracotta-dark hover:underline"><svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="m14 6-6 6 6 6"/></svg> Kembali ke Daftar Kategori</a>
        </div>

        <div class="bg-white rounded-[22px] p-6 sm:p-8 border border-cream-200 shadow-warm">
            <h2 class="font-serif font-bold text-xl text-brown-900 mb-1">Tambah Kategori Baru</h2>
            <p class="text-xs text-brown-500 mb-6">Buat kategori baru untuk mengelompokkan produk.</p>

            <form method="POST" action="{{ route('admin.categories.store') }}" class="space-y-5">
                @csrf

                <div>
                    <x-input-label class="!font-semibold !text-brown-800" for="name" value="Nama Kategori *" />
                    <x-admin-field id="name" name="name" type="text" :value="old('name')" required autofocus placeholder="Contoh: Kue Basah" />
                    <x-input-error :messages="$errors->get('name')" class="mt-1" />
                </div>

                <div>
                    <x-input-label class="!font-semibold !text-brown-800" for="description" value="Deskripsi (Opsional)" />
                    <textarea id="description" name="description" rows="3"
                              class="mt-1 block w-full rounded-xl border-cream-300 text-sm text-brown-900 focus:border-terracotta focus:ring-terracotta"
                              placeholder="Penjelasan singkat mengenai kategori kudapan ini...">{{ old('description') }}</textarea>
                    <x-input-error :messages="$errors->get('description')" class="mt-1" />
                </div>

                <div class="flex items-center gap-2 pt-2">
                    <input type="checkbox" id="is_active" name="is_active" value="1" {{ old('is_active', true) ? 'checked' : '' }}
                           class="rounded border-cream-300 text-terracotta shadow-sm focus:ring-terracotta">
                    <label for="is_active" class="text-xs font-semibold text-brown-800">Kategori Aktif (dapat dilihat oleh pembeli)</label>
                </div>

                <div class="pt-4 flex items-center justify-end gap-3 border-t border-cream-100">
                    <a href="{{ route('admin.categories.index') }}" class="px-4 py-2 rounded-xl text-xs font-semibold border border-cream-300 text-brown-800 hover:bg-cream-100">
                        Batal
                    </a>
                    <button type="submit" class="px-5 py-2.5 rounded-xl text-xs font-semibold bg-terracotta-dark text-white hover:bg-terracotta-700 shadow-sm">
                        Simpan Kategori
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-admin-layout>
