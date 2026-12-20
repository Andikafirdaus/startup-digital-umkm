<x-guest-layout>
    <x-slot name="panelTitle">Tenang, kami bantu</x-slot>
    <x-slot name="panelText">Masukkan email Anda. Kami kirim tautan untuk membuat kata sandi baru.</x-slot>
    <div class="space-y-5">
        <div>
            <h1 class="font-serif text-3xl font-bold text-brown-900 sm:text-4xl">Lupa kata sandi?</h1>
            <p class="mt-2 text-base leading-relaxed text-brown-600">Tidak apa-apa. Isi email akun Anda, lalu cek kotak masuk.</p>
        </div>

        <x-auth-status :status="session('status')" />

        <form method="POST" action="{{ route('password.email') }}" class="space-y-5">
            @csrf
            <x-auth-field name="email" label="Email" type="email" autofocus />
            <x-auth-button>Kirim tautan atur ulang</x-auth-button>
        </form>

        <p class="text-center">
            <a href="{{ route('login') }}" class="text-sm font-bold text-terracotta-dark hover:underline">Kembali ke halaman masuk</a>
        </p>
    </div>
</x-guest-layout>
