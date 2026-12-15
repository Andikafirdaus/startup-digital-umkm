<x-public-layout>
    <x-slot name="title">Jual Produkmu</x-slot>

    <section class="bg-cream-100/60 border-b border-cream-200 py-12 sm:py-16">
        <div class="max-w-3xl mx-auto px-4 sm:px-6">
            <p class="text-sm font-semibold text-terracotta mb-2">Bergabung sebagai mitra UMKM</p>
            <h1 class="font-serif font-bold text-3xl sm:text-4xl text-brown-900">Jual Produkmu</h1>
            <p class="mt-4 text-sm text-brown-600 leading-relaxed">Bagikan kudapan rumahan Anda ke lebih banyak pelanggan. Toples Lokal membantu menampilkan produk, mengelola pesanan, dan menghubungkan Anda dengan pembeli.</p>
        </div>
    </section>

    <div class="max-w-3xl mx-auto px-4 sm:px-6 py-10 space-y-10">
        <section class="rounded-3xl bg-white border border-cream-200 p-6 sm:p-8 shadow-warm">
            <h2 class="font-serif font-bold text-2xl text-brown-900 mb-4">Cara bergabung</h2>
            <ol class="list-decimal pl-6 space-y-5 text-sm text-brown-600 leading-relaxed marker:font-bold marker:text-terracotta">
                <li class="pl-2"><h2 class="font-semibold text-brown-900 mb-1">Hubungi admin</h2>Klik tombol daftar sebagai UMKM, atau ketuk tombol WhatsApp di bawah ini. Siapkan informasi yang diminta admin untuk melanjutkan proses kemitraan.</li>
                <li class="pl-2"><h2 class="font-semibold text-brown-900 mb-1">Siapkan data usaha</h2>Nama usaha, daerah, alamat dan titik lokasi, nomor WhatsApp, email bila ada, rekening untuk pembayaran, daftar produk beserta harga, foto produk, dan stok.</li>
                <li class="pl-2"><h2 class="font-semibold text-brown-900 mb-1">Lengkapi pendaftaran</h2>Admin akan memverifikasi data yang Anda kirim dan menuntaskan pendaftaran usaha Anda di toko.</li>
            </ol>
        </section>

        <section class="rounded-3xl bg-white border border-cream-200 p-6 sm:p-8 shadow-warm">
            <h2 class="font-serif font-bold text-2xl text-brown-900 mb-4">Cara kerja kemitraan</h2>
            <ol class="list-decimal pl-6 space-y-5 text-sm text-brown-600 leading-relaxed marker:font-bold marker:text-terracotta">
                <li class="pl-2"><h2 class="font-semibold text-brown-900 mb-1">Produk ditata</h2>Admin mengunggah produk Anda, menetapkan harga jual dari harga UMKM, dan menampilkan produk di katalog.</li>
                <li class="pl-2"><h2 class="font-semibold text-brown-900 mb-1">Pesanan diteruskan</h2>Saat pesanan masuk, admin meneruskannya ke UMKM melalui WhatsApp atau email sesuai kontak yang didaftarkan.</li>
                <li class="pl-2"><h2 class="font-semibold text-brown-900 mb-1">UMKM mengirim langsung</h2>UMKM menyiapkan pesanan dan mengirimnya langsung ke pembeli, atau pembeli mengambil pesanan di UMKM. Admin membantu mengabari status pesanan kepada kedua pihak.</li>
                <li class="pl-2"><h2 class="font-semibold text-brown-900 mb-1">UMKM dibayar setelah selesai</h2>UMKM dibayar oleh admin setelah pesanan selesai dan pembayaran diterima. Untuk pesanan COD, UMKM memegang uang tunai dan menyetor selisih ke admin sesuai ketentuan.</li>
            </ol>
        </section>

        <section class="rounded-3xl bg-cream-50 border border-cream-200 p-6 sm:p-8">
            <h2 class="font-serif font-bold text-2xl text-brown-900 mb-4">Syarat sederhana</h2>
            <ul class="space-y-3 text-sm text-brown-600 leading-relaxed list-disc pl-5 marker:text-sage-700">
                <li>Stok jujur dan siap dikirim sesuai zona layanan.</li>
                <li>Kabari admin bila tidak sanggup memenuhi agar pesanan dibatalkan dan dana pembeli dikembalikan penuh.</li>
            </ul>
        </section>

        <div class="text-center">
            <a href="https://wa.me/{{ \App\Models\StoreSetting::whatsappNumber() }}?text={{ urlencode('Halo admin Toples Lokal, saya ingin daftar sebagai UMKM. Data usaha saya: 1) Nama usaha; 2) Daerah, alamat, dan titik lokasi; 3) Nomor WhatsApp; 4) Email (bila ada); 5) Rekening untuk pembayaran; 6) Daftar produk, harga, foto, dan stok.') }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-2 px-6 py-3.5 rounded-2xl font-semibold text-sm bg-terracotta text-white hover:bg-terracotta-dark shadow-warm">Daftar sebagai UMKM</a>
        </div>
    </div>
</x-public-layout>
