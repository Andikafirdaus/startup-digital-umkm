# Toples Lokal

Toko web kudapan lokal: satu toko, satu admin, dan mitra UMKM tanpa akun login. Pembeli mendaftar atau masuk untuk berbelanja; admin mengelola katalog dan transaksi.

## Alur bisnis

Keranjang dari beberapa UMKM dipecah menjadi satu pesanan per UMKM dan dibayar terpisah. Harga jual berasal dari harga UMKM ditambah mark-up persen global yang diatur admin. Pembeli memilih Delivery atau Ambil di UMKM; ongkir delivery dihitung dari lokasi masing-masing UMKM ke tujuan sesuai jarak rute dan zona layanan.

Pembayaran dilakukan lewat transfer ke rekening/QRIS admin atau COD. Rekening dan QRIS ditampilkan di halaman pesanan setelah pesanan dibuat. Untuk transfer, unggah bukti sebelum batas 24 jam; COD menunggu konfirmasi admin. Admin meneruskan pesanan lewat WhatsApp/email, lalu UMKM menyiapkan dan mengirim langsung ke pembeli atau melayani pengambilan. Admin memperbarui status; pembeli menekan **Pesanan sudah saya terima**.

Admin membayar UMKM setelah pesanan selesai: harga UMKM ditambah ongkir untuk transfer. Untuk COD, UMKM memegang uang tunai dan menyetor selisih mark-up ke admin. Pencairan/penyetoran dicatat melalui laporan UMKM, bukan payment gateway otomatis.

## Fitur utama

- Katalog publik, pencarian, filter kategori, stok dan pre-order.
- Keranjang, checkout terpisah per UMKM, riwayat dan status pesanan.
- Transfer/QRIS dengan unggah bukti, konfirmasi COD, pembatalan dan pengembalian dana.
- Panel admin untuk kategori, produk, UMKM, pesanan, pembayaran, ongkir, mark-up, rekening/QRIS, serta laporan dan penyelesaian saldo UMKM.
- Halaman publik `/cara-pesan` (route `how-to-order`) dan `/jual-produkmu` (route `sell-with-us`); katalog di `/produk` (route `products.index`).

## Teknologi dan persyaratan

Batas versi berikut berasal dari `composer.json` dan `package.json`, bukan klaim versi yang sedang terpasang:

| Teknologi | Batas versi |
| --- | --- |
| PHP | `^8.4` (minimal 8.4, di bawah 9) |
| Laravel | `^13.17` |
| Laravel Breeze (pengembangan) | `^2.4` |
| PHPUnit (pengembangan) | `^12.5.12` |
| Tailwind CSS | `^3.1.0` |
| Alpine.js | `^3.4.2` |
| Vite | `^8.0.0` |
| Leaflet | `^1.9.4` |

Siapkan Git, Composer, Node.js dengan npm, PHP beserta ekstensi Laravel/MySQL, dan MySQL melalui Laragon. Manifest proyek tidak menetapkan versi Node.js; gunakan versi yang kompatibel dengan Vite. Tes memakai SQLite in-memory sehingga ekstensi PDO SQLite juga diperlukan. Folder `storage` dan `bootstrap/cache` harus dapat ditulis.

## Instalasi Windows + Laragon

Jalankan dari terminal Laragon/PowerShell. Aktifkan MySQL di Laragon dan pastikan PHP CLI memenuhi persyaratan.

```powershell
cd C:\laragon\www
git clone https://github.com/Andikafirdaus/startup-digital-umkm.git toples-lokal
cd C:\laragon\www\toples-lokal
composer install
npm install
Copy-Item .env.example .env
php artisan key:generate
```

Buat database MySQL `toples_lokal` melalui pengelola database Laragon. Ubah konfigurasi di `.env` (contoh lokal; sesuaikan kredensial):

```dotenv
APP_NAME="Toples Lokal"
APP_URL=http://localhost:8000
APP_TIMEZONE=Asia/Jakarta
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=toples_lokal
DB_USERNAME=root
DB_PASSWORD=
MAIL_MAILER=log
```

`.env.example` awalnya memakai SQLite; ubah `DB_CONNECTION` dan aktifkan/isikan kunci MySQL tersebut sebelum migrasi.

```powershell
php artisan migrate --seed
php artisan storage:link
npm run build
php artisan serve
```

Buka `http://localhost:8000`. Jika memakai virtual host Laragon, arahkan document root ke `C:\laragon\www\toples-lokal\public` dan sesuaikan `APP_URL` dengan URL yang benar.

**Tautan storage:** bila `C:\laragon\www\toples-lokal\public\storage` sudah ada tetapi menunjuk proyek lain, periksa targetnya terlebih dahulu. Hapus hanya tautan tersebut (jangan folder target atau isinya), lalu jalankan kembali `php artisan storage:link`. Jangan menghapus direktori biasa tanpa memeriksa isinya. Tautan ini hanya untuk aset publik, bukan bukti pembayaran privat.

Seeder default hanya membuat akun, pengaturan toko, dan zona ongkir; tidak membuat kategori, produk, atau UMKM contoh.

## Akun demo

| Peran | Email | Password awal |
| --- | --- | --- |
| Admin | `admin@topleslokal.test` | `admin123dummy` |
| Pembeli | `pembeli@topleslokal.test` | `pembeli123dummy` |

Bersumber dari `AdminSeeder` dan `CustomerSeeder`. Keduanya memakai `firstOrCreate`, sehingga password akun yang sudah ada tidak direset. **Wajib ganti kredensial kedua akun dan hapus/ganti data dummy sebelum produksi.**

## Scheduler kedaluwarsa pesanan

`routes/console.php` menjadwalkan `orders:expire-overdue` setiap lima menit. Perintah menangani batas pembayaran transfer dan batas konfirmasi admin pada COD. Untuk pengembangan, jalankan di terminal terpisah:

```powershell
php artisan schedule:work
```

Produksi Linux: pasang cron setiap menit (sesuaikan lokasi PHP dan proyek di server):

```cron
* * * * * cd /var/www/toples-lokal && php artisan schedule:run >> /dev/null 2>&1
```

Produksi Windows: gunakan Task Scheduler setiap menit, program PHP CLI, argumen `artisan schedule:run`, dan direktori kerja `C:\laragon\www\toples-lokal`. Scheduler harus terus berjalan agar kedaluwarsa otomatis diproses.

## Email dan zona waktu

Bawaan `MAIL_MAILER=log`: email ditulis ke `storage/logs/laravel.log` dengan konfigurasi log bawaan, bukan dikirim sungguhan. Untuk pengiriman nyata, gunakan `MAIL_MAILER=smtp`, lalu isi `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_SCHEME`, `MAIL_FROM_ADDRESS`, dan `MAIL_FROM_NAME` sesuai penyedia SMTP. Jangan memasukkan kredensial ke repository.

`APP_TIMEZONE` dibaca oleh `config/app.php`; nilai bawaannya `Asia/Jakarta`.

## Peta dan layanan eksternal

Leaflet menampilkan peta dengan tile OpenStreetMap. Nominatim dipakai untuk pencarian alamat/geocoding, OSRM untuk perkiraan jarak rute jalan. Endpoint yang dipakai kode tidak memerlukan API key. Layanan ini memerlukan koneksi internet saat digunakan dan bisa tidak tersedia; pemakaian server publik harus wajar, ikuti kebijakan penyedia, pertahankan atribusi, dan hindari permintaan massal/berulang berlebihan. Jangan menganggap layanan publik memiliki jaminan ketersediaan produksi.

## Tes dan build

```powershell
php artisan test
npm run build
```

`phpunit.xml` menggunakan SQLite in-memory dan `MAIL_MAILER=array`. Tes layanan eksternal harus memakai fake HTTP dan tes email memakai fake/array, bukan internet atau email sungguhan.

## Langkah pertama admin

1. Masuk melalui `/login`, lalu buka `/admin/dashboard`.
2. Di `/admin/delivery-settings`, isi alamat/titik lokasi toko, nomor WhatsApp, mark-up global, rekening pembayaran dan QRIS; tinjau zona ongkir.
3. Tambahkan UMKM beserta kontak, lokasi dan rekeningnya melalui `/admin/umkms`.
4. Tambahkan kategori di `/admin/categories`, lalu produk di `/admin/products` dengan UMKM, harga dasar, foto dan stok yang benar.
5. Pastikan scheduler berjalan dan konfigurasi email sesuai lingkungan.

## Keamanan singkat

Bukti pembayaran baru disimpan pada disk `local` di `storage/app/private/payment-proofs`, dan diakses lewat route terautentikasi dengan pemeriksaan akses. Jangan memindahkannya ke storage publik. Jangan membagikan `.env`, kredensial SMTP, atau bukti transfer; matikan debug pada produksi (`APP_DEBUG=false`).

Jangan menjalankan skrip unduhan dari internet atau memasang paket di luar kebutuhan proyek. Instalasi di atas memakai dependensi yang sudah dideklarasikan; tidak perlu paket tambahan.