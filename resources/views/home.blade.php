<x-public-layout>
    {{-- Hero Section --}}
    <section class="relative bg-gradient-to-b from-cream-100 via-cream-50 to-cream-50 py-16 sm:py-24 border-b border-cream-200">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="max-w-3xl mx-auto text-center">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-terracotta-100 text-terracotta mb-4 shadow-sm">
                    Kudapan Tradisional Rumahan Asli
                </span>
                <h1 class="font-serif font-bold text-4xl sm:text-5xl lg:text-6xl text-brown-900 leading-tight mb-4">
                    Kehangatan Rasa Tradisional di Setiap Gigitan
                </h1>
                <p class="text-sm sm:text-base text-brown-600 mb-8 max-w-2xl mx-auto leading-relaxed">
                    {{ config('topleslokal.tagline') }}. Menghadirkan aneka kudapan tradisional pilihan dari UMKM lokal Kecamatan Pontang dan sekitarnya.
                </p>
                <div class="flex flex-col sm:flex-row items-center justify-center gap-3">
                    <a href="{{ route('products.index') }}"
                       class="w-full sm:w-auto px-7 py-3.5 rounded-2xl font-semibold text-sm bg-terracotta text-white hover:bg-terracotta-dark shadow-warm transition-all">
                        Lihat Katalog Kudapan
                    </a>
                    <a href="https://wa.me/{{ \App\Models\StoreSetting::whatsappNumber() }}"
                       target="_blank" rel="noopener noreferrer"
                       class="w-full sm:w-auto px-6 py-3.5 rounded-2xl font-semibold text-sm bg-sage-50 text-sage-800 hover:bg-sage-100 border border-sage-200 transition-colors inline-flex items-center justify-center gap-2">
                        Pesan via WhatsApp
                    </a>
                </div>
            </div>
        </div>
    </section>

    {{-- Kategori Ringkas --}}
    @if ($categories->isNotEmpty())
        <section class="py-10 border-b border-cream-200 bg-white">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="font-serif font-bold text-lg text-brown-900">Kategori Kudapan</h3>
                    <a href="{{ route('products.index') }}" class="text-xs text-terracotta hover:underline font-semibold">Semua →</a>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    @foreach ($categories as $cat)
                        <a href="{{ route('products.index', ['category' => $cat->id]) }}"
                           class="rounded-2xl bg-cream-50 hover:bg-cream-100 border border-cream-200 overflow-hidden transition-all group shadow-sm hover:shadow-warm flex flex-col">
                            <x-category-banner :categoryName="$cat->name" />
                            <div class="p-4 flex items-center justify-between gap-2">
                                <div class="min-w-0 text-left">
                                    <span class="font-serif font-semibold text-sm sm:text-base text-brown-900 group-hover:text-terracotta block truncate">{{ $cat->name }}</span>
                                    <span class="text-xs text-brown-500 mt-0.5 block">{{ $cat->products_count }} pilihan kudapan</span>
                                </div>
                                <span class="text-terracotta font-semibold text-sm shrink-0 group-hover:translate-x-0.5 transition-transform">→</span>
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>
    @endif
    {{-- Produk Rekomendasi --}}
    @if ($recommendedProducts->isNotEmpty())
        <section class="py-14 sm:py-20">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex items-end justify-between mb-8">
                    <div>
                        <span class="text-xs font-semibold text-terracotta uppercase tracking-wider block mb-1">Pilihan Terbaik</span>
                        <h2 class="font-serif font-bold text-2xl sm:text-3xl text-brown-900">Rekomendasi Toples Lokal</h2>
                    </div>
                    <a href="{{ route('products.index') }}" class="text-xs font-semibold text-terracotta hover:underline">Lihat Semua →</a>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                    @foreach ($recommendedProducts as $prod)
                        <x-product-card :product="$prod" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- Best Seller --}}
    @if ($bestSellerProducts->isNotEmpty())
        <section class="py-14 sm:py-20 bg-cream-100/60 border-y border-cream-200">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex items-end justify-between mb-8">
                    <div>
                        <span class="text-xs font-semibold text-amber-700 uppercase tracking-wider block mb-1">Paling Banyak Dipesan</span>
                        <h2 class="font-serif font-bold text-2xl sm:text-3xl text-brown-900">Kudapan Terlaris (Best Seller)</h2>
                    </div>
                    <a href="{{ route('products.index') }}" class="text-xs font-semibold text-terracotta hover:underline">Lihat Semua →</a>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                    @foreach ($bestSellerProducts as $prod)
                        <x-product-card :product="$prod" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- Layanan Kami --}}
    <section id="layanan" class="py-16 sm:py-20 bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center max-w-2xl mx-auto mb-12">
                <span class="text-xs font-semibold text-sage-700 uppercase tracking-wider block mb-1">Kemudahan Berbelanja</span>
                <h2 class="font-serif font-bold text-2xl sm:text-3xl text-brown-900">Cara Mendapatkan Kudapan</h2>
                <p class="text-xs sm:text-sm text-brown-500 mt-2">Dua pilihan metode pengambilan sesuai kebutuhan Anda.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 max-w-4xl mx-auto">
                <div class="p-6 rounded-3xl bg-cream-50 border border-cream-200 flex gap-4 items-start">
                    <div class="w-12 h-12 rounded-2xl bg-sage-100 text-sage-700 flex items-center justify-center shrink-0 font-bold text-lg">🚚</div>
                    <div>
                        <h3 class="font-serif font-bold text-lg text-brown-900 mb-1">Pengantaran (Delivery)</h3>
                        <p class="text-xs text-brown-600 leading-relaxed">
                            Kudapan kami antar langsung ke alamat Anda. Biaya ongkir dihitung adil berdasarkan zona jarak tempuh saat checkout (zona 1 sampai 3).
                        </p>
                    </div>
                </div>

                <div class="p-6 rounded-3xl bg-cream-50 border border-cream-200 flex gap-4 items-start">
                    <div class="w-12 h-12 rounded-2xl bg-terracotta-100 text-terracotta flex items-center justify-center shrink-0 font-bold text-lg">🏠</div>
                    <div>
                        <h3 class="font-serif font-bold text-lg text-brown-900 mb-1">Ambil Sendiri (Pickup)</h3>
                        <p class="text-xs text-brown-600 leading-relaxed">
                            Ambil langsung kudapan pesanan Anda di lokasi mitra Toples Lokal tanpa biaya ongkos kirim (Rp0). Praktis untuk Anda yang berada di sekitar kami.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Panduan Belanja & Kemitraan UMKM --}}
    <section class="py-12 sm:py-16 bg-white border-t border-cream-200">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 text-center">
            <h2 class="font-serif font-bold text-2xl text-brown-900 mb-2">Mulai belanja atau tawarkan produk Anda</h2>
            <p class="text-sm text-brown-600 mb-5">Pahami alur pemesanan atau ajukan usaha Anda untuk bergabung sebagai mitra UMKM.</p>
            <div class="flex flex-col sm:flex-row items-center justify-center gap-3">
                <a href="{{ route('how-to-order') }}" class="px-5 py-2.5 rounded-xl text-sm font-semibold bg-cream-100 text-terracotta hover:bg-cream-200">Cara Pesan</a>
                <a href="{{ route('sell-with-us') }}" class="px-5 py-2.5 rounded-xl text-sm font-semibold bg-terracotta text-white hover:bg-terracotta-dark">Jual Produkmu</a>
            </div>
        </div>
    </section>

    {{-- Tentang Kami --}}
    <section id="tentang" class="py-16 sm:py-20 bg-cream-50 border-t border-cream-200">
        <div class="max-w-3xl mx-auto px-4 text-center">
            <span class="text-xs font-semibold text-terracotta uppercase tracking-wider block mb-1">Kisah Kami</span>
            <h2 class="font-serif font-bold text-2xl sm:text-3xl text-brown-900 mb-4">Tentang Toples Lokal</h2>
            <p class="text-xs sm:text-sm text-brown-600 leading-relaxed mb-6">
                Toples Lokal adalah platform marketplace kudapan tradisional UMKM wilayah Kecamatan Pontang dan sekitarnya. Kami menghimpun kudapan rumahan seperti nastar, getas, rengginang, rempeyek, dan keropok agar mudah dipesan secara digital tanpa menghilangkan cita rasa aslinya.
            </p>
            <div class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-cream-200 text-brown-800 text-xs font-medium">
                Resep Rumahan Asli • Dibuat Fresh • Bahan Pilihan
            </div>
        </div>
    </section>

</x-public-layout>
