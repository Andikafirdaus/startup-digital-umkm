<section>
    <header>
        <h2 class="font-serif font-bold text-2xl text-brown-900">Ganti kata sandi</h2>
        <p class="mt-2 text-brown-600">Pakai kata sandi yang panjang dan sulit ditebak agar akun Anda aman.</p>
    </header>

    <form method="post" action="{{ route('password.update') }}" class="mt-6 space-y-6">
        @csrf
        @method('put')

        <div>
            <label for="update_password_current_password" class="block text-sm font-bold text-brown-700">Kata sandi saat ini</label>
            <input id="update_password_current_password" name="current_password" type="password" autocomplete="current-password" class="mt-2 block w-full rounded-2xl border-2 border-cream-300 px-4 py-3 focus:border-terracotta-dark focus:ring-2 focus:ring-terracotta/20">
            <x-input-error :messages="$errors->updatePassword->get('current_password')" class="mt-2" />
        </div>

        <div>
            <label for="update_password_password" class="block text-sm font-bold text-brown-700">Kata sandi baru</label>
            <input id="update_password_password" name="password" type="password" autocomplete="new-password" class="mt-2 block w-full rounded-2xl border-2 border-cream-300 px-4 py-3 focus:border-terracotta-dark focus:ring-2 focus:ring-terracotta/20">
            <x-input-error :messages="$errors->updatePassword->get('password')" class="mt-2" />
        </div>

        <div>
            <label for="update_password_password_confirmation" class="block text-sm font-bold text-brown-700">Ulangi kata sandi baru</label>
            <input id="update_password_password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" class="mt-2 block w-full rounded-2xl border-2 border-cream-300 px-4 py-3 focus:border-terracotta-dark focus:ring-2 focus:ring-terracotta/20">
            <x-input-error :messages="$errors->updatePassword->get('password_confirmation')" class="mt-2" />
        </div>

        <div class="space-y-3">
            <x-auth-button>Ubah kata sandi</x-auth-button>

            @if (session('status') === 'password-updated')
                <p
                    x-data="{ show: true }"
                    x-show="show"
                    x-transition
                    x-init="setTimeout(() => show = false, 2000)"
                    class="text-sm font-semibold text-sage-800"
                >Kata sandi berhasil diubah.</p>
            @endif
        </div>
    </form>
</section>
