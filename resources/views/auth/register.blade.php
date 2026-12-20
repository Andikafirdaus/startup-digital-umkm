<x-guest-layout>
    <x-slot name="panelTitle">Mulai pesan kudapan favorit Anda</x-slot>
    <x-slot name="panelText">Daftar sekali, lalu pesan dari berbagai UMKM dengan mudah. Gratis dan tidak butuh waktu lama.</x-slot>
    <div class="space-y-5">
        <div><h1 class="font-serif text-3xl font-bold text-brown-900 sm:text-4xl">Buat akun baru</h1><p class="mt-2 text-base leading-relaxed text-brown-600">Isi data berikut. Semuanya diperlukan agar pesanan sampai ke Anda.</p></div>
        <form method="POST" action="{{ route('register') }}" class="space-y-5">
            @csrf
            <x-auth-field name="name" label="Nama lengkap" autocomplete="name" autofocus />
            <x-auth-field name="email" label="Email" type="email" autocomplete="username" />
            <x-auth-field name="phone" label="No. WhatsApp aktif" type="tel" autocomplete="tel" placeholder="Contoh: 081234567890" hint="Gunakan nomor WhatsApp aktif untuk konfirmasi pesanan." />
            <x-auth-field name="address" label="Alamat lengkap" textarea :rows="3" placeholder="Nama jalan, nomor rumah, RT/RW, kelurahan, patokan" hint="Alamat ini akan dipakai sebagai default pengantaran." />

            <x-auth-field name="password" label="Kata sandi" type="password" autocomplete="new-password" />
            <x-auth-field name="password_confirmation" label="Ulangi kata sandi" type="password" autocomplete="new-password" />
            <x-auth-button>Daftar</x-auth-button>
        </form>
        @if (Route::has('login'))<p class="text-center text-sm text-brown-600">Sudah punya akun? <a href="{{ route('login') }}" class="font-bold text-terracotta-dark hover:underline">Masuk</a></p>@endif
    </div>
</x-guest-layout>

