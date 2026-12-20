<x-guest-layout>
    <x-slot name="panelTitle">Satu langkah lagi</x-slot>
    <x-slot name="panelText">Cek kotak masuk email Anda dan ketuk tautan yang kami kirim.</x-slot>
    <div class="space-y-5">
        <div>
            <h1 class="font-serif text-3xl font-bold text-brown-900 sm:text-4xl">Periksa email Anda</h1>
            <p class="mt-2 text-base leading-relaxed text-brown-600">Terima kasih sudah mendaftar. Sebelum mulai, mohon verifikasi alamat email Anda lewat tautan yang baru kami kirim. Belum menerima emailnya? Kami kirim ulang.</p>
        </div>

        @if (session('status') == 'verification-link-sent')
            <x-auth-status status="Tautan verifikasi baru sudah dikirim ke email Anda." />
        @endif

        <form method="POST" action="{{ route('verification.send') }}" class="space-y-5">
            @csrf
            <x-auth-button>Kirim ulang email verifikasi</x-auth-button>
        </form>

        <form method="POST" action="{{ route('logout') }}" class="text-center">
            @csrf
            <button type="submit" class="text-sm font-bold text-terracotta-dark hover:underline">Keluar</button>
        </form>
    </div>
</x-guest-layout>
