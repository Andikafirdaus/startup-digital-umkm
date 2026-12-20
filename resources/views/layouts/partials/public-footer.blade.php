<footer class="bg-brown-900 text-cream-300 border-t border-brown-800 mt-24">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-10">
            <div>
                <div class="flex items-center gap-3 mb-4">
                    <div class="w-10 h-10 rounded-2xl bg-cream-100 p-1 flex items-center justify-center overflow-hidden">
                        <img src="{{ asset('images/logo-icon.png') }}" alt="Logo Toples Lokal" class="w-full h-full object-contain" />
                    </div>
                    <span class="font-serif font-bold text-xl text-cream-50">{{ config('topleslokal.name') }}</span>
                </div>
                <p class="text-sm text-cream-300 leading-relaxed mb-3">
                    {{ config('topleslokal.tagline') }}
                </p>
                <p class="text-xs text-cream-300/80">
                    Wilayah: {{ config('topleslokal.address') }}
                </p>
            </div>

            <div>
                <h4 class="font-serif font-bold text-base text-cream-50 mb-4">Jelajahi</h4>
                <ul class="space-y-2.5 text-sm">
                    <li><a href="{{ route('products.index') }}" class="hover:text-cream-50 transition-colors">Katalog Kudapan</a></li>
                    <li><a href="{{ route('how-to-order') }}" class="hover:text-cream-50 transition-colors">Cara Pesan</a></li>
                    <li><a href="{{ route('sell-with-us') }}" class="hover:text-cream-50 transition-colors">Jual Produkmu</a></li>
                    <li><a href="{{ route('home') }}#tentang" class="hover:text-cream-50 transition-colors">Tentang Kami</a></li>
                </ul>
            </div>

            <div>
                <h4 class="font-serif font-bold text-base text-cream-50 mb-4">Layanan</h4>
                <ul class="space-y-2.5 text-sm text-cream-300">
                    <li>Antar ke rumah</li>
                    <li>Ambil di UMKM, tanpa ongkir</li>
                    <li>Pre-order untuk acara</li>
                </ul>
            </div>

            <div>
                <h4 class="font-serif font-bold text-base text-cream-50 mb-4">Butuh bantuan?</h4>
                <p class="text-sm text-cream-300 leading-relaxed mb-4">
                    Punya pertanyaan atau butuh bantuan memilih kudapan? Tim kami siap membantu lewat WhatsApp.
                </p>
                <a href="https://wa.me/{{ \App\Models\StoreSetting::whatsappNumber() }}"
                   target="_blank"
                   rel="noopener noreferrer"
                   class="inline-flex items-center justify-center px-5 py-2.5 rounded-full text-sm font-bold bg-sage-500 text-white hover:bg-sage-600 transition-colors">
                    Chat WhatsApp
                </a>
            </div>
        </div>

        <div class="border-t border-brown-800 mt-12 pt-6 flex flex-col sm:flex-row items-center justify-between text-xs text-cream-300/70 gap-3">
            <p>&copy; {{ date('Y') }} Toples Lokal. Hak cipta dilindungi.</p>
            <p>Kudapan lokal, pengalaman digital</p>
        </div>
    </div>
</footer>
