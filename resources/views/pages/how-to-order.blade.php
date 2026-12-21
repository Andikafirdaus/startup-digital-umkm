<x-public-layout>
    <x-slot name="title">Cara Pesan</x-slot>

    <x-page-header eyebrow="BELANJA KUDAPAN LOKAL, MUDAH DAN HANGAT" title="Cara Pesan" subtitle="Dari dapur UMKM langsung untuk Anda. Ikuti tujuh langkah ini, lalu nikmati kudapan bersama orang tersayang." />

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-12">
        <ol aria-label="Langkah pemesanan" class="grid sm:grid-cols-2 gap-4 text-base leading-relaxed text-brown-700 [&_h2]:font-serif [&_h2]:font-bold [&_h2]:text-xl [&_h2]:text-brown-900 [&_span]:font-serif [&_span]:font-bold [&_span]:text-5xl [&_span]:text-terracotta-dark">
            <li class="rounded-3xl p-6 sm:p-7 flex gap-5 bg-terracotta-100"><span aria-hidden="true">1</span><div><h2>Pilih kudapan di katalog</h2><p>Temukan kudapan favorit Anda, lalu masuk atau daftar akun untuk mulai berbelanja.</p></div></li>
            <li class="rounded-3xl p-6 sm:p-7 flex gap-5 bg-sage-100"><span aria-hidden="true">2</span><div><h2>Masukkan ke keranjang</h2><p>Pilih jumlah yang diinginkan dan periksa kembali isi keranjang.</p></div></li>
            <li class="rounded-3xl p-6 sm:p-7 flex gap-5 bg-cream-200"><span aria-hidden="true">3</span><div><h2>Lengkapi checkout</h2><p>Isi data penerima, pilih Delivery atau Ambil di UMKM, lalu tentukan titik dan alamat tujuan untuk pengiriman. Ongkir dihitung per UMKM; periksa rincian sebelum membuat pesanan.</p></div></li>
            <li class="rounded-3xl p-6 sm:p-7 flex gap-5 bg-terracotta-100"><span aria-hidden="true">4</span><div><h2>Pilih cara bayar</h2><p>Untuk Transfer/QRIS, rekening dan QRIS tampil di halaman pesanan setelah pesanan dibuat. Bayar dan unggah bukti sebelum batas 24 jam. Untuk COD, tunggu konfirmasi admin dan siapkan pembayaran tunai saat menerima pesanan.</p></div></li>
            <li class="rounded-3xl p-6 sm:p-7 flex gap-5 bg-sage-100"><span aria-hidden="true">5</span><div><h2>Tunggu konfirmasi dan proses</h2><p>Admin memeriksa pembayaran atau mengonfirmasi COD, lalu meneruskan pesanan ke UMKM. Pantau perkembangannya di halaman pesanan.</p></div></li>
            <li class="rounded-3xl p-6 sm:p-7 flex gap-5 bg-cream-200"><span aria-hidden="true">6</span><div><h2>Terima kudapan Anda</h2><p>Kudapan dikirim langsung oleh UMKM ke pembeli, atau Anda mengambilnya di UMKM sesuai pilihan saat checkout.</p></div></li>
            <li class="rounded-3xl p-6 sm:p-7 flex gap-5 bg-white border border-cream-200 sm:col-span-2"><span aria-hidden="true">7</span><div><h2>Konfirmasi sudah diterima</h2><p>Setelah kudapan sampai, tekan tombol "Pesanan sudah saya terima" di halaman pesanan.</p></div></li>
        </ol>

        <section class="grid gap-8 lg:grid-cols-[1fr_2fr]">
            <div>
                <p class="text-xs font-bold uppercase tracking-widest text-terracotta-dark">PERTANYAAN UMUM</p>
                <h2 class="mt-3 font-serif font-bold text-3xl text-brown-900">Masih bingung? Cek di sini</h2>
                <p class="mt-3 text-brown-700">Temukan jawaban tentang pesanan, pembayaran, dan pengiriman.</p>
            </div>
            <div class="space-y-3 leading-relaxed text-brown-600 [&_details]:rounded-2xl [&_details]:border-2 [&_details]:bg-white [&_details]:p-5 [&_summary]:font-bold [&_summary]:text-lg">
                <details class="rounded-xl border border-cream-200 p-4"><summary class="cursor-pointer font-semibold text-brown-900">Kenapa satu keranjang menjadi beberapa pesanan?</summary><p class="mt-3">Produk dari UMKM berbeda dipisahkan menjadi satu pesanan per UMKM. Setiap pesanan dibayar terpisah agar proses dan pengirimannya jelas.</p></details>
                <details class="rounded-xl border border-cream-200 p-4"><summary class="cursor-pointer font-semibold text-brown-900">Bagaimana ongkir dihitung?</summary><p class="mt-3">Ongkir mengikuti jarak rute dari lokasi masing-masing UMKM ke titik tujuan dan zona layanan yang berlaku. Ambil di UMKM tidak dikenai ongkir.</p></details>
                <details class="rounded-xl border border-cream-200 p-4"><summary class="cursor-pointer font-semibold text-brown-900">Berapa batas waktu bayar?</summary><p class="mt-3">Transfer/QRIS harus dibayar dan buktinya diunggah sebelum batas 24 jam yang tampil di halaman pesanan. COD menunggu konfirmasi admin dalam batas waktu yang ditampilkan. Pesanan yang melewati batas dapat kedaluwarsa otomatis.</p></details>
                <details class="rounded-xl border border-cream-200 p-4"><summary class="cursor-pointer font-semibold text-brown-900">Bagaimana cara membatalkan?</summary><p class="mt-3">Buka halaman pesanan lalu tekan tombol pembatalan jika tersedia. Pesanan yang sudah dikonfirmasi admin perlu persetujuan: ajukan pembatalan beserta alasan dan tunggu keputusan admin. Bila pembayaran sudah diverifikasi, Anda bisa mengajukan pengembalian dana. Butuh bantuan? Hubungi admin lewat WhatsApp.</p></details>
                <details class="rounded-xl border border-cream-200 p-4"><summary class="cursor-pointer font-semibold text-brown-900">Bagaimana mengajukan pengembalian dana?</summary><p class="mt-3">Buka halaman pesanan dan gunakan formulir pengembalian dana jika tersedia. Pembayaran harus sudah diterima atau diverifikasi, dan pesanan dibatalkan atau selesai sesuai ketentuan yang ditampilkan. Isi alasan serta data pengembalian, lalu pantau tanggapan admin.</p></details>
            </div>
        </section>

        <section class="rounded-[2rem] bg-terracotta-dark p-8 sm:p-12">
            <h2 class="font-serif font-bold text-3xl text-cream-50">Siap memilih kudapan favorit?</h2>
            <p class="mt-4 text-cream-100">Masih ada pertanyaan? Admin siap membantu lewat WhatsApp.</p>
            <div class="mt-6 flex flex-col gap-3 sm:flex-row">
                <a href="{{ route('products.index') }}" class="rounded-2xl bg-cream-50 px-7 py-3.5 text-center font-bold text-brown-900 hover:bg-cream-100">Mulai belanja</a>
                <a href="https://wa.me/{{ \App\Models\StoreSetting::whatsappNumber() }}?text={{ urlencode('Halo admin Toples Lokal, saya ingin bertanya tentang cara pesan.') }}" target="_blank" rel="noopener noreferrer" class="rounded-2xl border-2 border-cream-50 px-7 py-3.5 text-center font-bold text-cream-50 hover:bg-cream-50 hover:text-brown-900">Bantuan lewat WhatsApp</a>
            </div>
        </section>
    </div>
</x-public-layout>
