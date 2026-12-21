<x-public-layout>
    <x-slot name="title">Checkout Pesanan</x-slot>
    <x-slot name="styles">
        <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
    </x-slot>
    <x-slot name="scripts">
        <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
    </x-slot>

    <x-page-header eyebrow="CHECKOUT" title="Satu langkah lagi" subtitle="Lengkapi data pengiriman dan pilih cara pembayaran." />

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        @if (session('error'))
            <div class="mb-6 p-4 rounded-2xl bg-red-50 border border-red-200 text-red-700 text-xs sm:text-sm font-medium">
                {{ session('error') }}
            </div>
        @endif

        @php
            $initialMethod = old('delivery_method', 'delivery');
            $groupData = $groups->map(function ($items) {
                $umkm = $items->first()->product?->umkm;
                return ['id' => $umkm?->id, 'name' => $umkm?->name ?? 'Belum punya UMKM',
                    'subtotal' => $items->sum(fn ($item) => $item->getSubtotal()),
                    'cost' => 0, 'valid' => false, 'message' => 'Ongkir belum dihitung.'];
            })->values();
        @endphp
        @include('checkout.group-script')
        <p class="mb-5 p-4 bg-sage-100 rounded-2xl text-sm text-sage-900">Keranjang dari beberapa UMKM akan dipecah menjadi beberapa pesanan, dibayar terpisah.</p>
        <form method="POST" action="{{ route('checkout.store') }}"
              x-data="checkoutUmkm(@js($initialMethod), @js($groupData))"
              x-init="calculateDistance()" @buyer-point.window="calculateDistance()" @buyer-address-changing.window="invalidateLocation()" @submit="if (!ready || submitting) { $event.preventDefault(); return; } submitting = true"
              class="grid grid-cols-1 lg:grid-cols-[1.7fr_1fr] gap-8 items-start">
            @csrf

            <div class="space-y-6">
                <section class="bg-white rounded-3xl p-6 border border-cream-200 shadow-warm">
                    <h2 class="font-serif font-bold text-2xl text-brown-900 mb-6 flex items-center gap-3"><span class="w-9 h-9 rounded-full bg-terracotta-dark text-white flex items-center justify-center text-base">1</span>Metode pengambilan</h2>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <label class="flex items-start gap-3 p-4 rounded-2xl border cursor-pointer transition-colors"
                               :class="method === 'delivery' ? 'border-terracotta-dark bg-terracotta-50' : 'border-cream-200 hover:border-cream-300'">
                            <input type="radio" name="delivery_method" value="delivery"
                                   x-model="method" @change="setMethod('delivery')"
                                   class="mt-1 w-4 h-4 text-terracotta focus:ring-terracotta border-cream-300">
                            <div>
                                <span class="font-semibold text-sm text-brown-900">Diantar ke alamat</span>
                                <p class="text-xs text-brown-500 mt-0.5">{{ config('topleslokal.delivery_note') }}</p>
                            </div>
                        </label>
                        <label class="flex items-start gap-3 p-4 rounded-2xl border cursor-pointer transition-colors"
                               :class="method === 'pickup' ? 'border-terracotta-dark bg-terracotta-50' : 'border-cream-200 hover:border-cream-300'">
                            <input type="radio" name="delivery_method" value="pickup"
                                   x-model="method" @change="setMethod('pickup')"
                                   class="mt-1 w-4 h-4 text-terracotta focus:ring-terracotta border-cream-300">
                            <div>
                                <span class="font-semibold text-sm text-brown-900">Ambil sendiri</span>
                                <p class="text-xs text-brown-500 mt-0.5">Ambil di UMKM yang bersangkutan. Ongkir Rp0.</p>
                            </div>
                        </label>
                    </div>
                    @error('delivery_method') <p class="text-red-600 text-xs mt-2">{{ $message }}</p> @enderror
                </section>

                <section class="bg-white rounded-3xl p-6 border border-cream-200 shadow-warm">
                    <h2 class="font-serif font-bold text-2xl text-brown-900 mb-6 flex items-center gap-3"><span class="w-9 h-9 rounded-full bg-terracotta-dark text-white flex items-center justify-center text-base">2</span>Data penerima</h2>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="recipient_name" class="block text-xs font-semibold text-brown-700 mb-1.5">Nama Penerima</label>
                            <input id="recipient_name" type="text" name="recipient_name" value="{{ old('recipient_name', $user->name) }}" required
                                   class="w-full py-2.5 px-4 rounded-xl border-cream-300 text-sm focus:border-terracotta focus:ring focus:ring-terracotta/20">
                            @error('recipient_name') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="recipient_phone" class="block text-xs font-semibold text-brown-700 mb-1.5">No. WhatsApp / HP</label>
                            <input id="recipient_phone" type="text" name="recipient_phone" value="{{ old('recipient_phone', $user->phone) }}" required
                                   placeholder="08xxxxxxxxxx"
                                   class="w-full py-2.5 px-4 rounded-xl border-cream-300 text-sm focus:border-terracotta focus:ring focus:ring-terracotta/20">
                            @error('recipient_phone') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div class="sm:col-span-2" x-show="method === 'delivery'">
                            <label for="delivery_address" class="block text-xs font-semibold text-brown-700 mb-1.5">Alamat Lengkap Pengiriman</label>
                            <textarea id="delivery_address" name="delivery_address" rows="3"
                                      :required="method === 'delivery'" @input="invalidateLocation()"
                                      class="w-full py-2.5 px-4 rounded-xl border-cream-300 text-sm focus:border-terracotta focus:ring focus:ring-terracotta/20">{{ old('delivery_address', $user->address) }}</textarea>
                            @error('delivery_address') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div class="sm:col-span-2">
                            <label for="notes" class="block text-xs font-semibold text-brown-700 mb-1.5">Catatan Pesanan (Opsional)</label>
                            <input id="notes" type="text" name="notes" value="{{ old('notes') }}"
                                   placeholder="Contoh: Kirim sore hari / tanpa pita"
                                   class="w-full py-2.5 px-4 rounded-xl border-cream-300 text-sm focus:border-terracotta focus:ring focus:ring-terracotta/20">
                        </div>
                    </div>
                    <div class="mt-5 space-y-2" x-show="method === 'delivery'" x-cloak>
                        <div class="flex items-center justify-between gap-3">
                            <label for="delivery-search" class="block text-xs font-semibold text-brown-700">Cari alamat pengiriman</label>
                            <button type="button" id="use-my-location" class="bg-sage-100 text-sage-800 font-bold px-4 py-2 rounded-full text-sm">Gunakan GPS</button>
                        </div>
                        <div class="flex gap-2">
                            <input id="delivery-search" type="text" class="w-full rounded-2xl border-2 border-cream-300 px-4 py-3 text-sm focus:border-terracotta-dark focus:ring-2 focus:ring-terracotta/20" placeholder="Ketik nama desa, jalan, atau kecamatan">
                            <button type="button" id="search-delivery-address" class="shrink-0 px-5 py-3 rounded-2xl text-sm font-bold bg-terracotta-dark text-white hover:bg-terracotta-700">Cari</button>
                        </div>
                        <div id="delivery-map" class="h-72 sm:h-80 rounded-2xl border-2 border-cream-200 overflow-hidden"></div>
                        <input type="hidden" id="delivery_latitude" name="delivery_latitude" value="{{ old('delivery_latitude') }}">
                        <input type="hidden" id="delivery_longitude" name="delivery_longitude" value="{{ old('delivery_longitude') }}">
                        <p class="text-sm font-semibold text-sage-700" x-text="locationStatus"></p>
                        @error('delivery_latitude') <p class="text-red-600 text-xs">{{ $message }}</p> @enderror
                        @error('delivery_longitude') <p class="text-red-600 text-xs">{{ $message }}</p> @enderror
                    </div>
                </section>

                <section class="bg-white rounded-3xl p-6 border border-cream-200 shadow-warm">
                    <h2 class="font-serif font-bold text-2xl text-brown-900 mb-6 flex items-center gap-3"><span class="w-9 h-9 rounded-full bg-terracotta-dark text-white flex items-center justify-center text-base">3</span>Metode pembayaran</h2>
                    <div class="space-y-3" x-data="{ pay: '{{ old('payment_method', 'transfer') }}' }">
                        <label class="flex items-start gap-3 p-4 rounded-2xl border cursor-pointer transition-colors"
                               :class="pay === 'transfer' ? 'border-terracotta bg-terracotta-50' : 'border-cream-200 hover:border-cream-300'">
                            <input type="radio" name="payment_method" value="transfer" x-model="pay"
                                   class="mt-1 w-4 h-4 text-terracotta focus:ring-terracotta border-cream-300">
                            <div>
                                <span class="font-semibold text-sm text-brown-900">Transfer Bank / QRIS</span>
                                <p class="text-xs text-brown-500 mt-0.5">Rekening dan QRIS pembayaran akan ditampilkan di halaman pesanan setelah pesanan dibuat.</p>
                            </div>
                        </label>
                        <label class="flex items-start gap-3 p-4 rounded-2xl border cursor-pointer transition-colors"
                               :class="pay === 'cod' ? 'border-terracotta bg-terracotta-50' : 'border-cream-200 hover:border-cream-300'">
                            <input type="radio" name="payment_method" value="cod" x-model="pay"
                                   class="mt-1 w-4 h-4 text-terracotta focus:ring-terracotta border-cream-300">
                            <div>
                                <span class="font-semibold text-sm text-brown-900">COD (Bayar di Tempat)</span>
                                <p class="text-xs text-brown-500 mt-0.5">Bayar tunai saat pesanan diantar atau diambil. Pesanan menunggu konfirmasi admin.</p>
                            </div>
                        </label>
                    </div>
                    @error('payment_method') <p class="text-red-600 text-xs mt-2">{{ $message }}</p> @enderror
                </section>
            </div>

            <div class="space-y-6 sticky top-28">
                <div class="rounded-3xl bg-white border border-cream-200 p-6 shadow-warm">
                    <h3 class="font-serif font-bold text-2xl text-brown-900 mb-6">Ringkasan per UMKM</h3>
                    @foreach ($groups->values() as $groupItems)
                        @php $umkm = $groupItems->first()->product?->umkm; @endphp
                        <section class="mb-5 pb-4 border-b border-cream-200 space-y-2 text-xs">
                            <h4 class="font-semibold text-brown-900">{{ $groupItems->first()->product?->umkmDisplay() ?? 'Produk belum memiliki UMKM' }}</h4>
                            @foreach ($groupItems as $item)
                                <div class="flex justify-between gap-3"><span>{{ $item->quantity }}x {{ $item->product?->name ?? 'Produk tidak tersedia' }}</span><span>Rp{{ number_format($item->getSubtotal(), 0, ',', '.') }}</span></div>
                            @endforeach
                            <p x-show="method === 'pickup'">Ambil di {{ $umkm?->name }} - {{ $umkm?->address }}</p>
                            <div class="flex justify-between"><span>Subtotal</span><span x-text="formatRupiah(groups[{{ $loop->index }}].subtotal)"></span></div>
                            <div class="flex justify-between"><span>Ongkir</span><span x-text="method === 'pickup' ? 'Rp0' : (groups[{{ $loop->index }}].valid ? formatRupiah(groups[{{ $loop->index }}].cost) : 'Belum tersedia')"></span></div>
                            <p x-show="method === 'delivery'" x-text="groups[{{ $loop->index }}].message" :class="groups[{{ $loop->index }}].valid ? 'text-sage-700' : 'text-red-700'" role="status"></p>
                            <div class="flex justify-between font-semibold"><span>Total UMKM</span><span x-text="method === 'pickup' || groups[{{ $loop->index }}].valid ? formatRupiah(groups[{{ $loop->index }}].subtotal + (method === 'pickup' ? 0 : groups[{{ $loop->index }}].cost)) : 'Menunggu ongkir'"></span></div>
                        </section>
                    @endforeach
                    <div class="flex justify-between items-center mb-5 text-sm font-bold">
                        <span>Total keseluruhan</span><span class="text-2xl text-terracotta-dark" x-text="ready ? formatRupiah(total) : 'Menunggu ongkir'"></span>
                    </div>
                    <button type="submit" :disabled="!ready || submitting"
                            class="disabled:opacity-50 disabled:cursor-not-allowed w-full py-4 px-6 rounded-2xl font-bold text-base bg-terracotta-dark text-white hover:bg-terracotta-700 transition-colors shadow-warm"
                            x-text="submitting ? 'Memproses pesanan...' : 'Buat Pesanan Sekarang'">
                        Buat Pesanan Sekarang
                    </button>
                </div>
            </div>
        </form>

        <script>
            document.addEventListener('DOMContentLoaded', async () => {
                const mapElement = document.getElementById('delivery-map');
                if (!mapElement || typeof L === 'undefined') return;

                const storePoint = [-6.2086, 105.9061];
                const map = L.map(mapElement).setView(storePoint, 13);
                L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    maxZoom: 19, attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
                }).addTo(map);

                const latInput = document.getElementById('delivery_latitude');
                const lngInput = document.getElementById('delivery_longitude');
                const initialLat = parseFloat(latInput.value);
                const initialLng = parseFloat(lngInput.value);
                const initialPoint = Number.isFinite(initialLat) && Number.isFinite(initialLng) ? [initialLat, initialLng] : storePoint;
                const buyerMarker = L.marker(initialPoint, { draggable: true }).addTo(map);

                const updateBuyerPoint = (point) => {
                    latInput.value = Number(point.lat).toFixed(7);
                    lngInput.value = Number(point.lng).toFixed(7);
                    buyerMarker.setLatLng(point);
                    window.dispatchEvent(new Event('buyer-point'));
                };
                map.on('click', (event) => updateBuyerPoint(event.latlng));
                buyerMarker.on('dragend', () => updateBuyerPoint(buyerMarker.getLatLng()));
                if (initialLat && initialLng) setTimeout(() => map.invalidateSize(), 150);

                document.getElementById('search-delivery-address').addEventListener('click', async () => {
                    const query = document.getElementById('delivery-search').value.trim();
                    const address = document.getElementById('delivery_address');
                    if (!query) return;
                    const button = document.getElementById('search-delivery-address');
                    button.disabled = true;
                    button.textContent = 'Mencari…';
                    try {
                        window.dispatchEvent(new Event('buyer-address-changing'));
                        if (address) address.value = query;
                        const response = await fetch('{{ route('api.delivery.locate') }}', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
                            body: JSON.stringify({ address: query, coordinates_only: true })
                        });
                        const data = await response.json();
                        if (!response.ok) throw new Error(data.message || 'Alamat tidak ditemukan di area layanan.');
                        const point = { lat: Number(data.latitude), lng: Number(data.longitude) };
                        latInput.value = point.lat.toFixed(7);
                        lngInput.value = point.lng.toFixed(7);
                        buyerMarker.setLatLng(point);
                        map.flyTo(point, 16);
                        if (address) address.value = data.address;
                        window.dispatchEvent(new Event('buyer-point'));
                    } catch (error) {
                        alert(error.message || 'Alamat belum ditemukan. Coba lagi.');
                    } finally {
                        button.disabled = false;
                        button.textContent = 'Cari';
                    }
                });

                document.getElementById('use-my-location').addEventListener('click', () => {
                    if (!navigator.geolocation) return;
                    navigator.geolocation.getCurrentPosition((position) => {
                        const point = { lat: position.coords.latitude, lng: position.coords.longitude };
                        updateBuyerPoint(point);
                        map.flyTo(point, 16);
                    }, () => {
                        alert('Lokasi perangkat tidak tersedia. Cari alamat atau geser pin di peta.');
                    });
                });
            });
        </script>
    </div>
</x-public-layout>