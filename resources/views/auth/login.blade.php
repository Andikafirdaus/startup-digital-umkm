<x-guest-layout>
    <x-slot name="panelTitle">Selamat datang kembali</x-slot>
    <x-slot name="panelText">Masuk untuk melihat keranjang, memantau pesanan, dan memesan kudapan favorit Anda.</x-slot>
    <div class="space-y-5">
        <div>
            <h1 class="font-serif text-3xl font-bold text-brown-900 sm:text-4xl">Masuk ke akun Anda</h1>
            <p class="mt-2 text-base leading-relaxed text-brown-600">Gunakan email dan kata sandi yang Anda daftarkan.</p>
        </div>

        <x-auth-status :status="session('status')" />

        <form method="POST" action="{{ route('login') }}" class="space-y-5">
            @csrf
            <x-auth-field
                name="email"
                label="Email"
                type="email"
                autocomplete="username"
                placeholder="nama@email.com"
                autofocus
            />
            <x-auth-field
                name="password"
                label="Kata sandi"
                type="password"
                autocomplete="current-password"
            >
                @if (Route::has('password.request'))
                    <x-slot name="link">
                        <a href="{{ route('password.request') }}">Lupa kata sandi?</a>
                    </x-slot>
                @endif
            </x-auth-field>
            <label class="inline-flex items-center gap-3">
                <input id="remember_me" name="remember" type="checkbox" class="rounded-md border-cream-300 text-terracotta-dark focus:ring-terracotta">
                <span class="text-sm font-semibold text-brown-700">Ingat saya di perangkat ini</span>
            </label>
            <x-auth-button>Masuk</x-auth-button>
        </form>

        @if (Route::has('register'))
            <div class="space-y-3">
                <div class="border-t border-cream-300 pt-5 text-center text-sm font-semibold text-brown-600">Belum punya akun?</div>
                <a href="{{ route('register') }}" class="block w-full rounded-2xl border-2 border-sage-500 px-6 py-3.5 text-center font-bold text-sage-700 hover:bg-sage-50">Daftar sekarang</a>
            </div>
        @endif
    </div>
</x-guest-layout>
