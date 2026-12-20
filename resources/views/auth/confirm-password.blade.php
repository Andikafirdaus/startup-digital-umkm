<x-guest-layout>
    <x-slot name="panelTitle">Demi keamanan akun Anda</x-slot>
    <x-slot name="panelText">Kami perlu memastikan ini benar-benar Anda sebelum melanjutkan.</x-slot>
    <div class="space-y-5">
        <div>
            <h1 class="font-serif text-3xl font-bold text-brown-900 sm:text-4xl">Konfirmasi kata sandi</h1>
            <p class="mt-2 text-base leading-relaxed text-brown-600">Ini area yang aman. Masukkan kata sandi Anda untuk melanjutkan.</p>
        </div>

        <form method="POST" action="{{ route('password.confirm') }}" class="space-y-5">
            @csrf
            <x-auth-field name="password" label="Kata sandi" type="password" autocomplete="current-password" autofocus />
            <x-auth-button>Konfirmasi</x-auth-button>
        </form>
    </div>
</x-guest-layout>
