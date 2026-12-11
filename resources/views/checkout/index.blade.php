<x-public-layout>
    <x-slot name="title">Checkout Pesanan</x-slot>
    <x-slot name="styles">
        <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAo6h1UMRiBHBoJZVJ927NRwBLnOr4XXQCtrisL4=" crossorigin="">
    </x-slot>
    <x-slot name="scripts">
        <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQC7B9OL524QhPjUz9PcVnB2fYfB3g4fC7eXZmHwU=" crossorigin=""></script>
    </x-slot>

    <div class="bg-cream-100/60 border-b border-cream-200 py-8">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
            <h1 class="font-serif font-bold text-3xl text-brown-900 mb-1">Checkout Pesanan</h1>
            <p class="text-xs sm:text-sm text-brown-600">Lengkapi data pengiriman dan pilih metode pembayaran.</p>
        </div>
    </div>

    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
        @if (session('error'))
            <div class="mb-6 p-4 rounded-2xl bg-red-50 border border-red-200 text-red-700 text-xs sm:text-sm font-medium">
                {{ session('error') }}
            </div>
        @endif

        @php
            $initialMethod = old('delivery_method', 'delivery');
            $initialZoneId = old('shipping_zone_id', $zones->first()?->id);
            $initialCost   = $initialMethod === 'pickup' ? 0 : ($zones->firstWhere('id', $initialZoneId)?->shipping_cost ?? 0);
        @endphp

        <form method="POST" action="{{ route('checkout.store') }}"
              x-data="{
                  method: '{{ $initialMethod }}',
                  zoneId: {{ $initialZoneId ? (int) $initialZoneId : 'null' }},
                  subtotal: {{ $cart->getTotal() }},
                  shippingCost: {{ $initialCost }},
                  distanceKm: null,
                  locationStatus: 'Pilih titik di peta atau cari alamat untuk menghitung ongkir.',
                  async setMethod(m) {
                      this.method = m;
                      if (m === 'pickup') {
                          this.shippingCost = 0;
                      } else {
                          await this.calculateDistance();
                      }
                  },
                  async calculateDistance() {
                      const lat = document.getElementById('delivery_latitude')?.value;
                      const lng = document.getElementById('delivery_longitude')?.value;
                      if (!lat || !lng) { this.locationStatus = 'Tentukan titik pengiriman di peta dahulu.'; return; }
                      this.locationStatus = 'Menghitung jarak jalan…';
                      try {
                          const response = await fetch('{{ route('api.delivery.distance') }}', {
                              method: 'POST',
                              headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || '{{ csrf_token() }}' },
                              body: JSON.stringify({ latitude: Number(lat), longitude: Number(lng) })
                          });
                          const data = await response.json();
                          if (!response.ok) throw new Error(data.message || 'Gagal menghitung jarak.');
                          this.distanceKm = Number(data.distance_km);
                          const match = @js($zones->map(fn($z) => ['id' => $z->id, 'name' => $z->name, 'min' => (float) $z->min_distance, 'max' => (float) $z->max_distance, 'cost' => $z->shipping_cost])->values());
                          const zone = match.find((item) => this.distanceKm >= item.min && this.distanceKm <= item.max);
                          if (!zone) {
                              this.shippingCost = 0;
                              this.locationStatus = `Jarak ${this.distanceKm} km di luar zona layanan.`;
                              return;
                          }
                          this.zoneId = zone.id;
                          this.shippingCost = Number(zone.cost);
                          this.locationStatus = `Jarak jalan ${this.distanceKm} km · ${zone.name}`;
                          const input = document.querySelector(`input[name=shipping_zone_id][value="${zone.id}"]`);
                          if (input) input.checked = true;
                      } catch (error) {
                          this.locationStatus = error.message || 'Jarak gagal dihitung. Coba lagi.';
                      }
                  },
                  formatRupiah(n) {
                      return 'Rp' + Number(n).toLocaleString('id-ID');
                  }
              }"
              class="grid grid-cols-1 lg:grid-cols-3 gap-8 items-start">
            @csrf

            <div class="lg:col-span-2 space-y-6">
                <section class="bg-white rounded-3xl p-6 border border-cream-200 shadow-warm">
                    <h2 class="font-serif font-bold text-lg text-brown-900 mb-4">1. Metode Pengambilan</h2>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <label class="flex items-start gap-3 p-4 rounded-2xl border cursor-pointer transition-colors"
                               :class="method === 'delivery' ? 'border-terracotta bg-terracotta-50' : 'border-cream-200 hover:border-cream-300'">
                            <input type="radio" name="delivery_method" value="delivery"
                                   x-model="method" @change="setMethod('delivery')"
                                   class="mt-1 w-4 h-4 text-terracotta focus:ring-terracotta border-cream-300">
                            <div>
                                <span class="font-semibold text-sm text-brown-900">Antar (Delivery)</span>
                                <p class="text-xs text-brown-500 mt-0.5">{{ config('topleslokal.delivery_note') }}</p>
                            </div>
                        </label>
                        <label class="flex items-start gap-3 p-4 rounded-2xl border cursor-pointer transition-colors"
                               :class="method === 'pickup' ? 'border-terracotta bg-terracotta-50' : 'border-cream-200 hover:border-cream-300'">
                            <input type="radio" name="delivery_method" value="pickup"
                                   x-model="method" @change="setMethod('pickup')"
                                   class="mt-1 w-4 h-4 text-terracotta focus:ring-terracotta border-cream-300">
                            <div>
                                <span class="font-semibold text-sm text-brown-900">Ambil Sendiri (Pickup)</span>
                                <p class="text-xs text-brown-500 mt-0.5">Gratis ongkir, ambil di {{ config('topleslokal.address') }}.</p>
                            </div>
                        </label>
                    </div>
                    @error('delivery_method') <p class="text-red-600 text-xs mt-2">{{ $message }}</p> @enderror
                </section>

                <section class="bg-white rounded-3xl p-6 border border-cream-200 shadow-warm">
                    <h2 class="font-serif font-bold text-lg text-brown-900 mb-4">2. Data Penerima</h2>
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
                                      :required="method === 'delivery'"
                                      class="w-full py-2.5 px-4 rounded-xl border-cream-300 text-sm focus:border-terracotta focus:ring focus:ring-terracotta/20">Jl. Pontang No 1</textarea>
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
                            <button type="button" id="use-my-location" class="text-xs font-semibold text-terracotta hover:underline">Gunakan GPS</button>
                        </div>
                        <div class="flex gap-2">
                            <input id="delivery-search" type="text" class="w-full py-2.5 px-4 rounded-xl border-cream-300 text-sm" placeholder="Ketik nama desa, jalan, atau kecamatan">
                            <button type="button" id="search-delivery-address" class="shrink-0 px-4 py-2 rounded-xl text-xs font-semibold bg-terracotta text-white">Cari</button>
                        </div>
                        <div id="delivery-map" class="h-72 rounded-2xl border border-cream-200 overflow-hidden"></div>
                        <input type="hidden" id="delivery_latitude" name="delivery_latitude" value="{{ old('delivery_latitude') }}">
                        <input type="hidden" id="delivery_longitude" name="delivery_longitude" value="{{ old('delivery_longitude') }}">
                        <p class="text-xs text-brown-600" x-text="locationStatus"></p>
                        @error('delivery_latitude') <p class="text-red-600 text-xs">{{ $message }}</p> @enderror
                        @error('delivery_longitude') <p class="text-red-600 text-xs">{{ $message }}</p> @enderror
                    </div>
                </section>

                <section class="bg-white rounded-3xl p-6 border border-cream-200 shadow-warm">
                    <h2 class="font-serif font-bold text-lg text-brown-900 mb-4">3. Metode Pembayaran</h2>
                    <div class="space-y-3" x-data="{ pay: '{{ old('payment_method', 'transfer') }}' }">
                        <label class="flex items-start gap-3 p-4 rounded-2xl border cursor-pointer transition-colors"
                               :class="pay === 'transfer' ? 'border-terracotta bg-terracotta-50' : 'border-cream-200 hover:border-cream-300'">
                            <input type="radio" name="payment_method" value="transfer" x-model="pay"
                                   class="mt-1 w-4 h-4 text-terracotta focus:ring-terracotta border-cream-300">
                            <div>
                                <span class="font-semibold text-sm text-brown-900">Transfer Bank / QRIS</span>
                                <p class="text-xs text-brown-500 mt-0.5">Upload bukti pembayaran setelah checkout. Otomatis batal jika melewati 24 jam.</p>
                            </div>
                        </label>
                        <label class="flex items-start gap-3 p-4 rounded-2xl border cursor-pointer transition-colors"
                               :class="pay === 'cod' ? 'border-terracotta bg-terracotta-50' : 'border-cream-200 hover:border-cream-300'">
                            <input type="radio" name="payment_method" value="cod" x-model="pay"
                                   class="mt-1 w-4 h-4 text-terracotta focus:ring-terracotta border-cream-300">
                            <div>
                                <span class="font-semibold text-sm text-brown-900">COD (Bayar di Tempat)</span>
                                <p class="text-xs text-brown-500 mt-0.5">Bayar tunai saat pesanan diantar atau diambil. Pesanan langsung diproses.</p>
                            </div>
                        </label>
                    </div>
                    @error('payment_method') <p class="text-red-600 text-xs mt-2">{{ $message }}</p> @enderror
                </section>
            </div>

            <div class="space-y-6 sticky top-24">
                <div class="bg-white rounded-3xl p-6 border border-cream-200 shadow-warm">
                    <h3 class="font-serif font-bold text-lg text-brown-900 mb-4">Zona Ongkir</h3>
                    <div class="space-y-2.5" x-show="method === 'delivery'">
                        @foreach ($zones as $zone)
                            <label class="flex items-center justify-between p-3 rounded-xl border cursor-pointer transition-colors"
                                   :class="zoneId === {{ $zone->id }} ? 'border-terracotta bg-terracotta-50' : 'border-cream-200 hover:border-cream-300'">
                                <span class="text-xs font-semibold text-brown-900">{{ $zone->name }}</span>
                                <div class="flex items-center gap-2.5">
                                    <span class="text-xs font-bold text-brown-700">Rp{{ number_format($zone->shipping_cost, 0, ',', '.') }}</span>
                                    <input type="radio" name="shipping_zone_id" value="{{ $zone->id }}"
                                           data-cost="{{ $zone->shipping_cost }}"
                                           @checked($initialZoneId == $zone->id)
                                           :required="method === 'delivery'"
                                           @change="zoneId = {{ $zone->id }}; shippingCost = {{ $zone->shipping_cost }}"
                                           class="w-4 h-4 text-terracotta focus:ring-terracotta border-cream-300">
                                </div>
                            </label>
                        @endforeach
                        @error('shipping_zone_id') <p class="text-red-600 text-xs mt-2">{{ $message }}</p> @enderror
                    </div>
                    <p class="text-xs text-sage-700 font-medium" x-show="method === 'pickup'">
                        Metode Pickup dipilih — Ongkir Rp0 (Gratis).
                    </p>
                </div>

                <div class="bg-white rounded-3xl p-6 border border-cream-200 shadow-warm">
                    <h3 class="font-serif font-bold text-lg text-brown-900 mb-4 pb-3 border-b border-cream-200">Ringkasan Pesanan</h3>
                    <div class="space-y-2.5 mb-5">
                        @foreach ($items as $item)
                            <div class="flex justify-between text-xs text-brown-600 gap-3">
                                <span class="line-clamp-2">{{ $item->quantity }}x {{ $item->product?->name ?? 'Produk' }}</span>
                                <span class="font-semibold text-brown-900 shrink-0">Rp{{ number_format($item->getSubtotal(), 0, ',', '.') }}</span>
                            </div>
                        @endforeach
                    </div>
                    <div class="space-y-2 text-xs sm:text-sm pb-4 border-b border-cream-100 mb-4">
                        <div class="flex justify-between text-brown-600">
                            <span>Subtotal</span>
                            <span class="font-semibold text-brown-900">Rp{{ number_format($cart->getTotal(), 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between text-brown-600">
                            <span>Ongkir</span>
                            <span class="font-semibold text-brown-900" x-text="formatRupiah(shippingCost)"></span>
                        </div>
                    </div>
                    <div class="flex justify-between items-center mb-5">
                        <span class="font-serif font-bold text-base text-brown-900">Total Bayar</span>
                        <span class="font-serif font-bold text-xl text-terracotta" x-text="formatRupiah(subtotal + shippingCost)"></span>
                    </div>
                    <button type="submit"
                            class="w-full py-3.5 px-6 rounded-2xl font-semibold text-sm bg-terracotta text-white hover:bg-terracotta-dark transition-colors shadow-warm">
                        Buat Pesanan Sekarang
                    </button>
                </div>
            </div>
        </form>

        <script>
            document.addEventListener('DOMContentLoaded', async () => {
                const mapElement = document.getElementById('delivery-map');
                if (!mapElement || typeof L === 'undefined') return;

                let store = { latitude: -6.2086, longitude: 105.9061, address: 'Pontang (titik sementara)' };
                try {
                    const response = await fetch('{{ route('api.delivery.location') }}', { headers: { 'Accept': 'application/json' } });
                    const data = await response.json();
                    if (data.store) store = data.store;
                    if (!data.configured) {
                        const form = document.querySelector('form[x-data]');
                        if (form && form.__x) form.__x.$data.locationStatus = 'Lokasi toko masih sementara. Admin perlu mengatur pin toko.';
                    }
                } catch (error) { /* Tetap izinkan memilih pin, server akan menolak ongkir sampai titik toko diatur. */ }

                const storePoint = [Number(store.latitude), Number(store.longitude)];
                const map = L.map(mapElement).setView(storePoint, 13);
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    maxZoom: 19,
                    attribution: '&copy; OpenStreetMap contributors'
                }).addTo(map);
                L.marker(storePoint).addTo(map).bindPopup(`<strong>{{ config('topleslokal.name') }}</strong><br>${store.address || 'Lokasi toko'}`);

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
                    const form = document.querySelector('form[x-data]');
                    if (form && form.__x) form.__x.$data.calculateDistance();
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
                        if (address) address.value = query;
                        const response = await fetch('{{ route('api.delivery.locate') }}', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
                            body: JSON.stringify({ address: query })
                        });
                        const data = await response.json();
                        if (!response.ok) throw new Error(data.message || 'Alamat tidak ditemukan di area layanan.');
                        const point = { lat: Number(data.latitude), lng: Number(data.longitude) };
                        latInput.value = point.lat.toFixed(7);
                        lngInput.value = point.lng.toFixed(7);
                        buyerMarker.setLatLng(point);
                        map.flyTo(point, 16);
                        const form = document.querySelector('form[x-data]');
                        if (form && form.__x) {
                            form.__x.$data.distanceKm = Number(data.distance_km);
                            form.__x.$data.locationStatus = `Jarak jalan ${data.distance_km} km. Tarif dihitung otomatis.`;
                            await form.__x.$data.calculateDistance();
                        }
                    } catch (error) {
                        const form = document.querySelector('form[x-data]');
                        if (form && form.__x) form.__x.$data.locationStatus = error.message;
                        else alert(error.message);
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
                        const form = document.querySelector('form[x-data]');
                        if (form && form.__x) form.__x.$data.locationStatus = 'GPS tidak tersedia. Cari alamat atau geser pin di peta.';
                    });
                });
            });
        </script>
    </div>
</x-public-layout>