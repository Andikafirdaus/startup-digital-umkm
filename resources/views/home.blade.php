<x-public-layout>
    @php
        $heroProducts = $recommendedProducts->merge($bestSellerProducts)->unique('id')->filter(fn ($p) => filled($p->image))->take(2)->values();
        $firstHero = $heroProducts->get(0);
        $secondHero = $heroProducts->get(1);
    @endphp

    <section class="bg-brown-900 text-cream-100">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16 sm:py-24">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-12 items-center">
                <div>
                    <p class="text-xs font-bold uppercase tracking-widest text-terracotta-light">DARI DAPUR TETANGGA, UNTUK MEJA ANDA</p>
                    <h1 class="mt-4 font-serif font-bold text-4xl sm:text-5xl lg:text-6xl text-cream-50 leading-tight">Kudapan yang dibuat oleh tangan yang Anda kenal</h1>
                    <p class="mt-6 text-base sm:text-lg text-cream-200 leading-relaxed max-w-xl">Toples Lokal mempertemukan Anda dengan UMKM kudapan tradisional di Kecamatan Pontang dan sekitarnya. Pesan sekarang, nikmati rasanya yang asli.</p>
                    <div class="mt-8 flex flex-col sm:flex-row gap-4">
                        <a href="{{ route('products.index') }}" class="px-7 py-4 rounded-2xl font-bold text-base bg-terracotta-light text-brown-900 hover:bg-terracotta-300 text-center">Lihat Katalog Kudapan</a>
                        <a href="https://wa.me/{{ \App\Models\StoreSetting::whatsappNumber() }}" target="_blank" rel="noopener noreferrer" class="px-7 py-4 rounded-2xl font-bold text-base border-2 border-sage-300 text-sage-100 hover:bg-sage-800 text-center">Pesan via WhatsApp</a>
                    </div>
                </div>
                <div class="hidden lg:grid grid-cols-2 gap-6 items-start">
                    <div class="aspect-[3/4] rounded-3xl overflow-hidden bg-terracotta-600 flex items-center justify-center">
                        @if ($firstHero)<img src="{{ asset('storage/' . $firstHero->image) }}" alt="{{ $firstHero->name }}" class="w-full h-full object-cover rounded-3xl">@else<img src="{{ asset('images/logo-icon.png') }}" alt="Toples Lokal" class="w-16 h-16 object-contain opacity-40">@endif
                    </div>
                    <div class="aspect-[3/4] rounded-3xl overflow-hidden mt-12 bg-sage-500 flex items-center justify-center">
                        @if ($secondHero)<img src="{{ asset('storage/' . $secondHero->image) }}" alt="{{ $secondHero->name }}" class="w-full h-full object-cover rounded-3xl">@else<img src="{{ asset('images/logo-icon.png') }}" alt="Toples Lokal" class="w-16 h-16 object-contain opacity-40">@endif
                    </div>
                </div>
            </div>
        </div>
    </section>


    @if ($categories->isNotEmpty())
        <section class="py-16 sm:py-20">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex items-center justify-between gap-4"><h2 class="font-serif font-bold text-3xl text-brown-900">Kategori kudapan</h2><a href="{{ route('products.index') }}" class="text-sm font-bold text-terracotta-dark hover:underline">Buka katalog</a></div>
                <div class="mt-8 grid grid-cols-1 md:grid-cols-3 gap-6">
                    @foreach ($categories as $cat)
                        @php $catBg = ['bg-terracotta-100 hover:bg-terracotta-200', 'bg-cream-200 hover:bg-cream-300', 'bg-sage-100 hover:bg-sage-200'][$loop->index % 3]; @endphp
                        <a href="{{ route('products.index', ['category' => $cat->id]) }}" class="rounded-3xl p-8 flex items-center justify-between transition-colors {{ $catBg }}"><span class="font-serif font-bold text-2xl text-brown-900">{{ $cat->name }}</span><span class="text-sm font-bold text-brown-700">Lihat</span></a>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    @if ($recommendedProducts->isNotEmpty())
        <section class="py-16 sm:py-20 bg-white border-t border-cream-200">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex items-end justify-between gap-4 mb-8"><div><p class="text-xs font-bold uppercase tracking-widest text-terracotta-dark">PILIHAN TERBAIK</p><h2 class="mt-2 font-serif font-bold text-3xl text-brown-900">Rekomendasi Toples Lokal</h2></div><a href="{{ route('products.index') }}" class="text-sm font-bold text-terracotta-dark hover:underline">Buka katalog</a></div>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">@foreach ($recommendedProducts as $prod)<x-product-card :product="$prod" />@endforeach</div>
            </div>
        </section>
    @endif

    @if ($bestSellerProducts->isNotEmpty())
        <section class="py-16 sm:py-20 bg-cream-100/70 border-t border-cream-200">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex items-end justify-between gap-4 mb-8"><div><p class="text-xs font-bold uppercase tracking-widest text-terracotta-dark">PALING BANYAK DIPESAN</p><h2 class="mt-2 font-serif font-bold text-3xl text-brown-900">Kudapan Terlaris</h2></div><a href="{{ route('products.index') }}" class="text-sm font-bold text-terracotta-dark hover:underline">Buka katalog</a></div>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">@foreach ($bestSellerProducts as $prod)<x-product-card :product="$prod" />@endforeach</div>
            </div>
        </section>
    @endif

    <section id="tentang" class="py-16 sm:py-20 border-t border-cream-200">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
            <p class="text-xs font-bold uppercase tracking-widest text-terracotta-dark">KISAH KAMI</p>
            <h2 class="mt-2 font-serif font-bold text-3xl text-brown-900">Tentang Toples Lokal</h2>
            <p class="mt-4 text-base text-brown-600 leading-relaxed">Toples Lokal adalah platform marketplace kudapan tradisional UMKM wilayah Kecamatan Pontang dan sekitarnya. Kami menghimpun kudapan rumahan seperti nastar, getas, rengginang, rempeyek, dan keropok agar mudah dipesan secara digital tanpa menghilangkan cita rasa aslinya.</p>
            <a href="{{ route('about') }}" class="mt-5 inline-block text-sm font-bold text-terracotta-dark hover:underline">Selengkapnya</a>
        </div>
    </section>

    <section class="pb-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="rounded-3xl bg-terracotta-dark text-cream-50 p-8 sm:p-12 lg:p-14 text-center"><h2 class="font-serif font-bold text-3xl sm:text-4xl text-cream-50 max-w-2xl mx-auto leading-tight">Punya usaha kudapan? Ceritamu layak sampai ke banyak meja.</h2><p class="mt-4 text-base text-cream-100 max-w-xl mx-auto">Cukup hubungi admin, kami urus tokonya. Anda fokus membuat kudapan.</p><div class="mt-8 flex flex-col sm:flex-row items-center justify-center gap-4"><a href="{{ route('sell-with-us') }}" class="px-7 py-4 rounded-2xl font-bold text-base bg-cream-50 text-brown-900 hover:bg-cream-100 transition-colors">Jual Produkmu</a><a href="{{ route('how-to-order') }}" class="text-base font-bold text-cream-100 underline hover:text-white">Cara Pesan</a></div></div>
        </div>
    </section>
</x-public-layout>


    @if ($featuredMakers->isNotEmpty())
        <section class="py-16 sm:py-20">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <p class="text-xs font-bold uppercase tracking-widest text-terracotta-dark">KENALI PEMBUATNYA</p>
                <h2 class="mt-2 font-serif font-bold text-3xl sm:text-4xl text-brown-900">Setiap kudapan punya pembuatnya</h2>
                <p class="mt-3 text-base text-brown-600 max-w-2xl">Di Toples Lokal, Anda tahu persis dari dapur mana pesanan Anda datang.</p>
                <div class="mt-10 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    @foreach ($featuredMakers as $makerProduct)
                        @php $makerBg = ['bg-terracotta-100 text-terracotta-700', 'bg-sage-100 text-sage-700', 'bg-cream-200 text-brown-700'][$loop->index % 3]; $makerInitial = mb_strtoupper(mb_substr($makerProduct->umkm->name, 0, 1)); @endphp
                        <div class="rounded-3xl bg-white border border-cream-200 overflow-hidden flex flex-col shadow-warm">
                            <div class="aspect-[16/10] w-full overflow-hidden">@if ($makerProduct->image)<img src="{{ asset('storage/' . $makerProduct->image) }}" alt="{{ $makerProduct->name }}" class="w-full h-full object-cover">@else<div class="w-full h-full flex items-center justify-center {{ $makerBg }}"><span class="font-serif font-bold text-5xl">{{ $makerInitial }}</span></div>@endif</div>
                            <div class="p-6 flex flex-col flex-grow"><h3 class="font-serif font-bold text-2xl text-brown-900">{{ $makerProduct->umkm->name }}</h3>@if ($makerProduct->umkm->region)<p class="mt-1 text-sm font-bold text-sage-700">{{ $makerProduct->umkm->region }}</p>@endif<p class="mt-3 text-sm text-brown-600">{{ $makerProduct->name }}, Rp{{ number_format($makerProduct->price, 0, ',', '.') }}</p><a href="{{ route('products.index', ['search' => $makerProduct->umkm->name]) }}" class="mt-4 pt-4 border-t border-cream-200 text-sm font-bold text-terracotta-dark hover:underline">Lihat kudapannya</a></div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <section class="bg-sage-100 py-16 sm:py-20">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-10 items-center">
                <div><p class="text-xs font-bold uppercase tracking-widest text-terracotta-dark">SEMUDAH BELANJA DI WARUNG</p><h2 class="mt-2 font-serif font-bold text-3xl sm:text-4xl text-brown-900">Pesan dari rumah, tanpa ribet</h2><p class="mt-3 text-base text-brown-700">Cocok untuk siapa saja, termasuk yang belum terbiasa belanja online.</p><a href="{{ route('how-to-order') }}" class="mt-6 inline-block text-sm font-bold text-terracotta-dark hover:underline">Baca panduan lengkap</a></div>
                <div class="space-y-4">
                    <div class="rounded-3xl bg-white p-5 border border-cream-200 flex items-center gap-4"><span class="w-10 h-10 rounded-full bg-terracotta-dark text-white font-bold flex items-center justify-center shrink-0">1</span><p class="font-semibold text-brown-900">Pilih kudapan dari UMKM yang Anda suka</p></div>
                    <div class="rounded-3xl bg-white p-5 border border-cream-200 flex items-center gap-4"><span class="w-10 h-10 rounded-full bg-terracotta-dark text-white font-bold flex items-center justify-center shrink-0">2</span><p class="font-semibold text-brown-900">Bayar lewat transfer, QRIS, atau tunai di tempat</p></div>
                    <div class="rounded-3xl bg-white p-5 border border-cream-200 flex items-center gap-4"><span class="w-10 h-10 rounded-full bg-terracotta-dark text-white font-bold flex items-center justify-center shrink-0">3</span><p class="font-semibold text-brown-900">Terima di rumah, atau ambil langsung di UMKM</p></div>
                </div>
            </div>
        </div>
    </section>
