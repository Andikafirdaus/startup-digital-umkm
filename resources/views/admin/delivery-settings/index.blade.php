<x-admin-layout>
    <x-slot name="header">Pengiriman & Lokasi Toko</x-slot>

    <div class="space-y-6">
        <div class="grid gap-6 lg:grid-cols-2 lg:items-start">
            <section class="min-w-0 bg-white rounded-[22px] p-5 sm:p-6 border border-cream-200 shadow-warm">
                <h2 class="font-serif font-bold text-lg text-brown-900">Persentase mark up harga</h2>
                <p class="text-xs text-brown-500 mt-1">Harga jual = harga UMKM + persentase ini</p>
                <p class="text-xs text-brown-500 mt-1">Harga jual dibulatkan ke atas ke kelipatan Rp500. Perubahan berlaku untuk semua produk, tetapi tidak mengubah pesanan lama.</p>
                <form method="POST" action="{{ route('admin.delivery-settings.markup') }}" class="mt-4 space-y-3">
                    @csrf @method('PATCH')
                    <div class="max-w-56">
                        <label for="markup-percent" class="block text-xs font-semibold text-brown-800">Persentase mark up (%)</label>
                        <x-admin-field id="markup-percent" name="markup_percent" type="number" min="0" max="100" step="0.01" required :value="old('markup_percent', \App\Models\StoreSetting::markupPercent())" />
                        <x-input-error :messages="$errors->get('markup_percent')" class="mt-1" />
                    </div>
                    <button class="px-5 py-3 rounded-xl text-xs font-semibold bg-terracotta-dark text-white hover:bg-terracotta-700">Simpan dan perbarui harga jual</button>
                </form>
            </section>
            @include('admin.delivery-settings.payment-form')
        </div>
        <section class="bg-white rounded-[22px] p-5 sm:p-6 border border-cream-200 shadow-warm">
            <div class="mb-5">
                <h2 class="font-serif font-bold text-lg text-brown-900">Lokasi Asal Pengiriman</h2>
                <p class="text-xs text-brown-500 mt-1">Cari alamat toko atau klik peta untuk menentukan titik asal jarak pengiriman.</p>
            </div>
            @if ($errors->any())
                <div class="mb-4 rounded-xl border border-red-200 bg-red-50 p-3 text-xs text-red-700">
                    <ul class="list-disc pl-5">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                </div>
            @endif
            <form method="POST" action="{{ route('admin.delivery-settings.store') }}" id="store-form" class="space-y-4">
                @csrf @method('PATCH')
                <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                    <div class="md:col-span-3">
                        <label for="store-address" class="block text-xs font-semibold text-brown-700 mb-1.5">Alamat toko</label>
                        <div class="flex gap-2">
                            <input id="store-address" name="address" value="{{ old('address', $settings?->address ?? config('topleslokal.address')) }}" required maxlength="500" class="w-full py-2.5 px-4 rounded-xl border-cream-300 text-sm focus:border-terracotta focus:ring focus:ring-terracotta/20" placeholder="Masukkan alamat toko">
                            <button type="button" id="find-address" class="shrink-0 px-4 py-2 rounded-xl text-xs font-semibold bg-cream-200 text-brown-800 hover:bg-cream-300">Cari di peta</button>
                        </div>
                    </div>
                    <div>
                        <label for="store-lat" class="block text-xs font-semibold text-brown-700 mb-1.5">Latitude</label>
                        <input id="store-lat" name="latitude" type="number" step="any" min="-90" max="90" value="{{ old('latitude', $settings?->latitude ?? config('topleslokal.store_latitude')) }}" required class="w-full py-2.5 px-4 rounded-xl border-cream-300 text-sm" placeholder="-6.1234567">
                    </div>
                    <div>
                        <label for="store-lng" class="block text-xs font-semibold text-brown-700 mb-1.5">Longitude</label>
                        <input id="store-lng" name="longitude" type="number" step="any" min="-180" max="180" value="{{ old('longitude', $settings?->longitude ?? config('topleslokal.store_longitude')) }}" required class="w-full py-2.5 px-4 rounded-xl border-cream-300 text-sm" placeholder="105.1234567">
                    </div>
                    <div class="flex items-end">
                        <button type="button" id="use-store-gps" class="w-full py-2.5 px-4 rounded-xl text-xs font-semibold border border-cream-300 text-brown-700 hover:bg-cream-50">Pakai lokasi perangkat</button>
                    </div>
                </div>
                <div>
                    <label for="store-whatsapp" class="block text-xs font-semibold text-brown-700 mb-1.5">Nomor WhatsApp toko</label>
                    <input id="store-whatsapp" name="whatsapp_number" type="tel" maxlength="20" value="{{ old('whatsapp_number', $settings?->whatsapp_number ?? '') }}" class="w-full py-2.5 px-4 rounded-xl border-cream-300 text-sm focus:border-terracotta focus:ring focus:ring-terracotta/20" placeholder="Contoh: 081234567890">
                    <p class="text-xs text-brown-500 mt-1">Nomor ini dipakai tombol WhatsApp di website. Boleh dikosongkan.</p>
                    @error('whatsapp_number')<p class="text-red-600 text-xs mt-1">{{ $message }}</p>@enderror
                </div>
                <div id="store-map" class="h-80 rounded-2xl border border-cream-200 overflow-hidden"></div>
                <p class="text-xs text-brown-500">Geser pin atau klik peta untuk memperbaiki titik toko. Alamat dapat dicari, lalu koordinat akan terisi otomatis.</p>
                <button type="submit" class="px-5 py-3 rounded-xl text-xs font-semibold bg-terracotta text-white hover:bg-terracotta-dark">Simpan lokasi toko</button>
            </form>
        </section>

        <section class="overflow-hidden rounded-[22px] border border-cream-200 bg-white shadow-warm">
            <div class="p-5 sm:px-6">
                <h2 class="font-serif text-lg font-bold text-brown-900">Zona dan tarif ongkir</h2>
                <p class="mt-1 text-xs text-brown-500">Atur rentang jarak jalan dan biaya yang digunakan checkout. Zona harus tidak tumpang tindih agar tarifnya jelas.</p>
            </div>
            <div class="overflow-x-auto border-y border-cream-100">
                <table class="w-full min-w-[580px] text-left text-xs">
                    <thead class="bg-cream-100 text-brown-800">
                        <tr>
                            <th scope="col" class="px-4 py-3">Nama zona</th>
                            <th scope="col" class="px-4 py-3">Dari (km)</th>
                            <th scope="col" class="px-4 py-3">Sampai (km)</th>
                            <th scope="col" class="px-4 py-3">Ongkir (Rp)</th>
                            <th scope="col" class="px-4 py-3">Status</th>
                        </tr>
                    </thead>
                    @forelse ($zones as $zone)
                        <tbody class="border-b border-cream-100 last:border-b-0">
                            <tr class="transition-colors hover:bg-cream-50">
                                <th scope="row" class="px-4 py-3 font-semibold text-brown-900">{{ $zone->name }}</th>
                                <td class="px-4 py-3 tabular-nums">{{ $zone->min_distance }}</td>
                                <td class="px-4 py-3 tabular-nums">{{ $zone->max_distance }}</td>
                                <td class="px-4 py-3 tabular-nums">{{ number_format($zone->shipping_cost, 0, ',', '.') }}</td>
                                <td class="px-4 py-3"><span class="rounded-full px-2.5 py-1 font-semibold {{ $zone->is_active ? 'bg-sage-100 text-sage-800' : 'bg-gray-100 text-gray-700' }}">{{ $zone->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                            </tr>
                            <tr>
                                <td colspan="5" class="px-4 pb-3">
                                    <details>
                                        <summary class="w-fit cursor-pointer py-2 font-semibold text-terracotta-dark hover:underline">Ubah <span class="sr-only">{{ $zone->name }}</span></summary>
                                        <form method="POST" action="{{ route('admin.delivery-settings.zones.update', $zone) }}" class="grid grid-cols-1 gap-3 rounded-xl border border-cream-200 bg-cream-50 p-4 text-xs sm:grid-cols-2 xl:grid-cols-4 items-end">
                                            @csrf @method('PATCH')
                                            <div><label class="block text-[11px] font-semibold text-brown-600 mb-1">Nama zona</label><input name="name" required maxlength="100" value="{{ $zone->name }}" class="w-full rounded-xl border-cream-300 px-3 py-2 focus:border-terracotta focus:ring-terracotta"></div>
                                            <div><label class="block text-[11px] font-semibold text-brown-600 mb-1">Dari (km)</label><input name="min_distance" type="number" min="0" step="0.1" required value="{{ $zone->min_distance }}" class="w-full rounded-xl border-cream-300 px-3 py-2 focus:border-terracotta focus:ring-terracotta"></div>
                                            <div><label class="block text-[11px] font-semibold text-brown-600 mb-1">Sampai (km)</label><input name="max_distance" type="number" min="0" step="0.1" required value="{{ $zone->max_distance }}" class="w-full rounded-xl border-cream-300 px-3 py-2 focus:border-terracotta focus:ring-terracotta"></div>
                                            <div><label class="block text-[11px] font-semibold text-brown-600 mb-1">Ongkir (Rp)</label><input name="shipping_cost" type="number" min="0" step="1000" required value="{{ $zone->shipping_cost }}" class="w-full rounded-xl border-cream-300 px-3 py-2 focus:border-terracotta focus:ring-terracotta"></div>
                                            <div class="flex items-center justify-between gap-3 md:justify-start md:pb-2.5">
                                                <label class="flex items-center gap-2 text-brown-700"><input type="checkbox" name="is_active" value="1" @checked($zone->is_active) class="rounded border-cream-300 text-terracotta focus:ring-terracotta"> Aktif</label>
                                            </div>
                                            <button class="rounded-xl bg-terracotta-dark px-4 py-2.5 text-xs font-semibold text-white hover:bg-terracotta-700">Simpan</button>
                                        </form>
                                    </details>
                                </td>
                            </tr>
                        </tbody>
                    @empty
                        <tbody><tr><td colspan="5" class="p-8 text-center text-sm text-brown-500">Belum ada zona ongkir.</td></tr></tbody>
                    @endforelse
                </table>
            </div>
            <p class="p-5 text-[11px] leading-relaxed text-brown-500 sm:px-6">Peringatan: pesanan yang sudah dibuat menyimpan ongkir saat checkout. Perubahan zona hanya berlaku untuk pesanan berikutnya.</p>
        </section>

        <section class="rounded-[22px] border border-cream-200 bg-white p-5 shadow-warm sm:p-6">
            <h3 class="mb-4 font-serif text-lg font-bold text-brown-900">Tambah zona ongkir</h3>
            <form method="POST" action="{{ route('admin.delivery-settings.zones.store') }}" class="grid gap-4 text-xs lg:grid-cols-4">
                @csrf
                <div><label class="block text-[11px] font-semibold text-brown-600 mb-1">Nama zona</label><input name="name" required maxlength="100" placeholder="Zona baru" class="w-full rounded-xl border-cream-300 px-3 py-2 focus:border-terracotta focus:ring-terracotta"></div>
                <div><label class="block text-[11px] font-semibold text-brown-600 mb-1">Dari (km)</label><input name="min_distance" type="number" min="0" step="0.1" required class="w-full rounded-xl border-cream-300 px-3 py-2 focus:border-terracotta focus:ring-terracotta"></div>
                <div><label class="block text-[11px] font-semibold text-brown-600 mb-1">Sampai (km)</label><input name="max_distance" type="number" min="0" step="0.1" required class="w-full rounded-xl border-cream-300 px-3 py-2 focus:border-terracotta focus:ring-terracotta"></div>
                <div><label class="block text-[11px] font-semibold text-brown-600 mb-1">Ongkir (Rp)</label><input name="shipping_cost" type="number" min="0" step="1000" required class="w-full rounded-xl border-cream-300 px-3 py-2 focus:border-terracotta focus:ring-terracotta"></div>
                <div class="flex items-center justify-between gap-4 lg:col-span-4">
                    <label class="flex items-center gap-2 text-brown-700"><input type="checkbox" name="is_active" value="1" checked class="rounded border-cream-300 text-terracotta focus:ring-terracotta"> Aktif</label>
                    <button class="rounded-xl bg-terracotta-dark px-4 py-2.5 text-xs font-semibold text-white hover:bg-terracotta-700">Tambah</button>
                </div>
            </form>
        </section>
    </div>

    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
    <script>
        (() => {
            const latInput = document.getElementById('store-lat');
            const lngInput = document.getElementById('store-lng');
            const addressInput = document.getElementById('store-address');
            const lat = parseFloat(latInput.value) || -6.2086;
            const lng = parseFloat(lngInput.value) || 105.9061;
            const map = L.map('store-map').setView([lat, lng], 14);
            L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
            }).addTo(map);
            const marker = L.marker([lat, lng], { draggable: true }).addTo(map);

            const syncPoint = (point) => {
                latInput.value = point.lat.toFixed(7);
                lngInput.value = point.lng.toFixed(7);
                marker.setLatLng(point);
            };
            map.on('click', (event) => syncPoint(event.latlng));
            marker.on('dragend', () => syncPoint(marker.getLatLng()));
            [latInput, lngInput].forEach((input) => input.addEventListener('change', () => {
                const next = { lat: parseFloat(latInput.value), lng: parseFloat(lngInput.value) };
                if (Number.isFinite(next.lat) && Number.isFinite(next.lng)) {
                    syncPoint(next);
                    map.panTo(next);
                }
            }));

            document.getElementById('find-address').addEventListener('click', async () => {
                const query = addressInput.value.trim();
                if (!query) return;
                const button = document.getElementById('find-address');
                button.disabled = true;
                button.textContent = 'Mencari…';
                try {
                    const response = await fetch('{{ route('admin.delivery-settings.search-address') }}', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || '{{ csrf_token() }}' },
                        body: JSON.stringify({ address: query })
                    });
                    const found = await response.json();
                    if (!response.ok) throw new Error(found.message || 'Alamat tidak ditemukan.');
                    const point = { lat: Number(found.latitude), lng: Number(found.longitude) };
                    syncPoint(point);
                    addressInput.value = found.label || query;
                    map.flyTo(point, 17);
                } catch (error) {
                    alert(error.message || 'Pencarian alamat gagal. Silakan coba lagi.');
                } finally {
                    button.disabled = false;
                    button.textContent = 'Cari di peta';
                }
            });

            document.getElementById('use-store-gps').addEventListener('click', () => {
                if (!navigator.geolocation) { alert('Browser tidak mendukung GPS.'); return; }
                navigator.geolocation.getCurrentPosition((position) => {
                    const point = { lat: position.coords.latitude, lng: position.coords.longitude };
                    syncPoint(point);
                    map.flyTo(point, 17);
                }, () => alert('Lokasi tidak tersedia atau izin lokasi ditolak.'));
            });
        })();
    </script>
</x-admin-layout>
