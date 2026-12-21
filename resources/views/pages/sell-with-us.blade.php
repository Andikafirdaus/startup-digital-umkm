<x-public-layout>
    <x-slot name="title">Jual Produkmu</x-slot>

    <section class="bg-brown-900 text-cream-100 py-16 sm:py-24">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <p class="text-xs font-bold uppercase tracking-widest text-terracotta-light">BERGABUNG SEBAGAI MITRA UMKM</p>
            <h1 class="mt-3 max-w-3xl font-serif font-bold text-4xl sm:text-5xl lg:text-6xl text-cream-50">Ceritamu layak sampai ke banyak meja</h1>
            <p class="mt-4 max-w-2xl text-base leading-relaxed">Bagikan kudapan rumahan Anda ke lebih banyak pelanggan. Toples Lokal membantu menampilkan produk, mengelola pesanan, dan menghubungkan Anda dengan pembeli.</p>
            <div class="mt-8 flex flex-col gap-3 sm:flex-row">
                <a href="https://wa.me/{{ \App\Models\StoreSetting::whatsappNumber() }}?text={{ urlencode('Halo admin Toples Lokal, saya ingin daftar sebagai UMKM. Data usaha saya: 1) Nama usaha; 2) Daerah, alamat, dan titik lokasi; 3) Nomor WhatsApp; 4) Email (bila ada); 5) Rekening untuk pembayaran; 6) Daftar produk, harga, foto, dan stok.') }}" target="_blank" rel="noopener noreferrer" class="rounded-2xl bg-terracotta-light px-6 py-4 text-center font-bold text-brown-900">Daftar sebagai UMKM</a>
                <a href="#cara-kerja" class="rounded-2xl border-2 border-cream-200 px-6 py-4 text-center font-bold">Lihat cara kerjanya</a>
            </div>
        </div>
    </section>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 space-y-12">
        <section class="grid gap-8 lg:grid-cols-[1fr_2fr]">
            <div><p class="text-xs font-bold uppercase tracking-widest text-terracotta-dark">CARA BERGABUNG</p><h2 class="mt-3 font-serif font-bold text-3xl text-brown-900">Tiga langkah mudah</h2></div>
            <div class="grid gap-5 sm:grid-cols-3">
                <div class="rounded-3xl bg-terracotta-100 p-6"><div class="w-9 h-9 rounded-full bg-terracotta-dark text-white font-bold flex items-center justify-center mb-4">1</div><h3 class="font-serif font-bold text-lg text-brown-900 mb-2">Hubungi admin</h3><p class="text-brown-700">Klik tombol daftar sebagai UMKM, atau ketuk tombol WhatsApp di bawah ini. Siapkan informasi yang diminta admin untuk melanjutkan proses kemitraan.</p></div>
                <div class="rounded-3xl bg-cream-200 p-6"><div class="w-9 h-9 rounded-full bg-terracotta-dark text-white font-bold flex items-center justify-center mb-4">2</div><h3 class="font-serif font-bold text-lg text-brown-900 mb-2">Siapkan data usaha</h3><p class="text-brown-700">Nama usaha, daerah, alamat dan titik lokasi, nomor WhatsApp, email bila ada, rekening untuk pembayaran, daftar produk beserta harga, foto produk, dan stok.</p></div>
                <div class="rounded-3xl bg-sage-100 p-6"><div class="w-9 h-9 rounded-full bg-terracotta-dark text-white font-bold flex items-center justify-center mb-4">3</div><h3 class="font-serif font-bold text-lg text-brown-900 mb-2">Lengkapi pendaftaran</h3><p class="text-brown-700">Admin akan memverifikasi data yang Anda kirim dan menuntaskan pendaftaran usaha Anda di toko.</p></div>
            </div>
        </section>

        <section class="bg-sage-100 rounded-3xl p-8 sm:p-12">
            <div class="grid gap-8 lg:grid-cols-[1fr_2fr]">
                <div><p class="text-xs font-bold uppercase tracking-widest text-terracotta-dark">SIAPKAN INI</p><h2 class="mt-3 font-serif font-bold text-3xl text-brown-900">Data yang perlu Anda kirim</h2><p class="mt-3 text-brown-700">Tidak perlu lengkap sekaligus. Admin akan membantu Anda langkah demi langkah.</p></div>
                <ul class="grid gap-4 sm:grid-cols-2">
                    @foreach (['Nama usaha dan daerah', 'Alamat dan titik lokasi', 'Nomor WhatsApp dan email', 'Rekening untuk pembayaran', 'Daftar produk dan harga', 'Foto produk dan stok'] as $item)
                        <li class="flex items-center gap-3 rounded-2xl bg-white p-4"><span class="w-7 h-7 rounded-full bg-sage-500 text-white flex items-center justify-center shrink-0"><svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-9.75" /></svg></span><span class="font-semibold text-brown-900">{{ $item }}</span></li>
                    @endforeach
                </ul>
            </div>
        </section>

        <section id="cara-kerja" class="scroll-mt-24">
            <p class="text-xs font-bold uppercase tracking-widest text-terracotta-dark">Cara kerja kemitraan</p>
            <h2 class="mt-3 font-serif font-bold text-3xl text-brown-900">Anda fokus membuat kudapan</h2>
            <ol class="mt-6 grid gap-5 sm:grid-cols-2 lg:grid-cols-4 text-brown-700 [&_li]:rounded-3xl [&_li]:bg-white [&_li]:border [&_li]:border-cream-200 [&_li]:p-6 [&_h3]:font-serif [&_h3]:font-bold [&_h3]:text-xl [&_h3]:text-brown-900 [&_span]:block [&_span]:font-serif [&_span]:font-bold [&_span]:text-5xl [&_span]:text-terracotta-light">
                <li><span aria-hidden="true">1</span><h3>Produk ditata</h3><p>Admin mengunggah produk Anda, menetapkan harga jual dari harga UMKM, dan menampilkan produk di katalog.</p></li>
                <li><span aria-hidden="true">2</span><h3>Pesanan diteruskan</h3><p>Saat pesanan masuk, admin meneruskannya ke UMKM melalui WhatsApp atau email sesuai kontak yang didaftarkan.</p></li>
                <li><span aria-hidden="true">3</span><h3>UMKM mengirim langsung</h3><p>UMKM menyiapkan pesanan dan mengirimnya langsung ke pembeli, atau pembeli mengambil pesanan di UMKM. Admin membantu mengabari status pesanan kepada kedua pihak.</p></li>
                <li><span aria-hidden="true">4</span><h3>UMKM dibayar setelah selesai</h3><p>UMKM dibayar oleh admin setelah pesanan selesai dan pembayaran diterima. Untuk pesanan COD, UMKM memegang uang tunai dan menyetor selisih ke admin sesuai ketentuan.</p></li>
            </ol>
        </section>

        <section class="rounded-3xl bg-cream-100 border border-cream-200 p-6 sm:p-8">
            <h2 class="font-serif font-bold text-2xl text-brown-900 mb-4">Syarat sederhana</h2>
            <ul class="space-y-3 text-sm text-brown-600 leading-relaxed list-disc pl-5 marker:text-sage-700">
                <li>Stok jujur dan siap dikirim sesuai zona layanan.</li>
                <li>Kabari admin bila tidak sanggup memenuhi agar pesanan dibatalkan dan dana pembeli dikembalikan penuh.</li>
            </ul>
        </section>

        <section class="rounded-[2rem] bg-terracotta-dark p-8 sm:p-12">
            <h2 class="font-serif font-bold text-3xl text-cream-50">Siap menjual kudapan Anda?</h2>
            <p class="mt-3 text-cream-100">Cukup hubungi admin, kami urus tokonya.</p>
            <a href="https://wa.me/{{ \App\Models\StoreSetting::whatsappNumber() }}?text={{ urlencode('Halo admin Toples Lokal, saya ingin daftar sebagai UMKM. Data usaha saya: 1) Nama usaha; 2) Daerah, alamat, dan titik lokasi; 3) Nomor WhatsApp; 4) Email (bila ada); 5) Rekening untuk pembayaran; 6) Daftar produk, harga, foto, dan stok.') }}" target="_blank" rel="noopener noreferrer" class="mt-6 inline-flex rounded-2xl bg-cream-50 px-7 py-4 font-bold text-brown-900 hover:bg-cream-100">Daftar sebagai UMKM</a>
        </section>
    </div>
</x-public-layout>
