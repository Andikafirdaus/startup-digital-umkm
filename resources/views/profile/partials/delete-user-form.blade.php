<section class="space-y-4">
    <header>
        <h2 class="font-serif font-bold text-2xl text-brown-900">Hapus akun</h2>
        <p class="mt-2 text-brown-700">Setelah dihapus, semua data akun Anda hilang dan tidak bisa dikembalikan. Pastikan tidak ada pesanan yang masih berjalan.</p>
    </header>

    <button type="submit"
        x-data=""
        x-on:click.prevent="$dispatch('open-modal', 'confirm-user-deletion')"
        class="rounded-2xl border-2 border-red-200 bg-white px-5 py-3 font-bold text-red-700 hover:bg-red-100">Hapus akun</button>

    <x-modal name="confirm-user-deletion" :show="$errors->userDeletion->isNotEmpty()" focusable>
        <form method="post" action="{{ route('profile.destroy') }}" class="p-6">
            @csrf
            @method('delete')

            <h2 class="font-serif font-bold text-xl text-brown-900">Yakin ingin menghapus akun?</h2>
            <p class="mt-2 text-brown-700">Langkah ini tidak bisa dibatalkan. Masukkan kata sandi untuk melanjutkan.</p>

            <div class="mt-6">
                <label for="password" class="block text-sm font-bold text-brown-700">Kata sandi</label>
                <input id="password" name="password" type="password" placeholder="Kata sandi" class="mt-2 block w-full rounded-2xl border-2 border-cream-300 px-4 py-3 focus:border-terracotta-dark focus:ring-2 focus:ring-terracotta/20">
                <x-input-error :messages="$errors->userDeletion->get('password')" class="mt-2" />
            </div>

            <div class="mt-6 flex flex-col gap-3 sm:flex-row sm:justify-end">
                <x-secondary-button x-on:click="$dispatch('close')">Batal</x-secondary-button>
                <x-danger-button class="rounded-2xl">Hapus akun</x-danger-button>
            </div>
        </form>
    </x-modal>
</section>
