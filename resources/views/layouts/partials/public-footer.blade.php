<footer class="bg-brown-900 text-cream-100 border-t border-brown-800 mt-20">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
            {{-- Info Usaha --}}
            <div>
                <div class="flex items-center gap-2 mb-3">
                    <div class="w-8 h-8 rounded-xl bg-terracotta text-white flex items-center justify-center font-serif font-bold text-base">TL</div>
                    <span class="font-serif font-bold text-lg text-cream-50">{{ config('topleslokal.name') }}</span>
                </div>
                <p class="text-xs text-cream-200/80 leading-relaxed mb-4">
                    {{ config('topleslokal.tagline') }}
                </p>
                <p class="text-xs text-cream-200/60">
                    Wilayah: {{ config('topleslokal.address') }}
                </p>
            </div>

            {{-- Layanan --}}
            <div>
                <h4 class="font-serif font-semibold text-sm text-cream-50 mb-3">Layanan Kami</h4>
                <ul class="space-y-2 text-xs text-cream-200/80">
                    <li class="flex items-start gap-2">
                        <span class="text-sage-light">✓</span>
                        <span><strong>Delivery</strong>: Pengantaran ke rumah sesuai zona jarak yang ditentukan.</span>
                    </li>
                    <li class="flex items-start gap-2">
                        <span class="text-sage-light">✓</span>
                        <span><strong>Pickup</strong>: Ambil langsung di tempat tanpa biaya pengiriman (Rp0).</span>
                    </li>
                    <li class="flex items-start gap-2">
                        <span class="text-sage-light">✓</span>
                        <span><strong>Pre-order</strong>: Pesan kudapan khusus untuk hajatan, rapat, atau acara keluarga.</span>
                    </li>
                </ul>
            </div>

            {{-- Kontak --}}
            <div>
                <h4 class="font-serif font-semibold text-sm text-cream-50 mb-3">Informasi & Kemitraan</h4>
                <ul class="space-y-2 text-xs text-cream-200/80 mb-4">
                    <li><a href="{{ route('how-to-order') }}" class="hover:text-cream-50 font-semibold transition-colors">Cara Pesan</a></li>
                    <li><a href="{{ route('sell-with-us') }}" class="hover:text-cream-50 font-semibold transition-colors">Jual Produkmu</a></li>
                </ul>
                <p class="text-xs text-cream-200/80 mb-3">
                    Untuk pertanyaan, pesanan khusus, atau kendala, hubungi kami via WhatsApp:
                </p>
                <a href="https://wa.me/{{ \App\Models\StoreSetting::whatsappNumber() }}"
                   target="_blank"
                   rel="noopener noreferrer"
                   class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-semibold bg-sage text-white hover:bg-sage-dark transition-colors">
                    Chat WhatsApp
                </a>
            </div>
        </div>

        <div class="border-t border-brown-800 mt-10 pt-6 flex flex-col sm:flex-row items-center justify-between text-xs text-cream-200/50 gap-2">
            <p>&copy; {{ date('Y') }} {{ config('topleslokal.name') }}. All rights reserved. (Tugas UAS Startup Digital)</p>
            <p>Dibuat dengan Laravel & Tailwind CSS</p>
        </div>
    </div>
</footer>
