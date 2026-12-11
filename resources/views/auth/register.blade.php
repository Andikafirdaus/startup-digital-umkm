<x-guest-layout>
    <form method="POST" action="{{ route('register') }}">
        @csrf

        <!-- Name -->
        <div>
            <x-input-label for="name" :value="__('Name')" />
            <x-text-input id="name" class="block mt-1 w-full" type="text" name="name" :value="old('name')" required autofocus autocomplete="name" />
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>

        <!-- Email Address -->
        <div class="mt-4">
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email')" required autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <!-- Phone (WhatsApp) -->
        <div class="mt-4">
            <x-input-label for="phone" value="No. WhatsApp (Aktif)" />
            <x-text-input id="phone" class="block mt-1 w-full" type="tel" name="phone" :value="old('phone')" required placeholder="Contoh: 081234567890" autocomplete="tel" />
            <p class="mt-1 text-xs text-gray-500">Gunakan nomor WhatsApp aktif untuk konfirmasi pesanan.</p>
            <x-input-error :messages="$errors->get('phone')" class="mt-2" />
        </div>

        <!-- Address -->
        <div class="mt-4">
            <x-input-label for="address" value="Alamat Lengkap" />
            <textarea id="address" name="address" rows="3" required
                      class="block mt-1 w-full rounded-md border-gray-300 shadow-sm focus:border-terracotta focus:ring focus:ring-terracotta/20 text-sm"
                      placeholder="Nama jalan, nomor rumah, RT/RW, kelurahan, patokan">{{ old('address') }}</textarea>
            <p class="mt-1 text-xs text-gray-500">Alamat ini akan dipakai sebagai default pengantaran.</p>
            <x-input-error :messages="$errors->get('address')" class="mt-2" />
        </div>

        <!-- Password -->
        <div class="mt-4">
            <x-input-label for="password" :value="__('Password')" />

            <x-text-input id="password" class="block mt-1 w-full"
                            type="password"
                            name="password"
                            required autocomplete="new-password" />

            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <!-- Confirm Password -->
        <div class="mt-4">
            <x-input-label for="password_confirmation" :value="__('Confirm Password')" />

            <x-text-input id="password_confirmation" class="block mt-1 w-full"
                            type="password"
                            name="password_confirmation" required autocomplete="new-password" />

            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>

        <div class="flex items-center justify-end mt-4">
            <a class="underline text-sm text-gray-600 hover:text-gray-900 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500" href="{{ route('login') }}">
                {{ __('Already registered?') }}
            </a>

            <x-primary-button class="ms-4">
                {{ __('Register') }}
            </x-primary-button>
        </div>
        @if (Route::has('login'))
            <div class="mt-6 border-t border-cream-200 pt-5 text-center">
                <p class="text-sm text-brown-600">Sudah punya akun?</p>
                <a href="{{ route('login') }}" class="mt-2 inline-flex w-full items-center justify-center rounded-xl border border-terracotta/30 bg-terracotta-50 px-4 py-3 text-sm font-semibold text-terracotta hover:bg-terracotta-100 transition-colors">
                    Masuk ke Akun Anda
                </a>
            </div>
        @endif
    </form>
</x-guest-layout>
