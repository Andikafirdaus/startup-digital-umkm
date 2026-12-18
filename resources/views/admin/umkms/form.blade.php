<x-admin-layout>
    <x-slot name="header">{{ $umkm->exists ? 'Ubah UMKM' : 'Tambah UMKM' }}</x-slot>
    <div class="max-w-2xl mx-auto bg-white rounded-3xl p-6 border border-cream-200">
        <a href="{{ route('admin.umkms.index') }}" class="text-xs text-terracotta">← Kembali ke daftar UMKM</a>
        <form method="POST" action="{{ $umkm->exists ? route('admin.umkms.update', $umkm) : route('admin.umkms.store') }}" class="space-y-4 mt-4 text-xs">
            @csrf
            @if ($umkm->exists) @method('PUT') @endif
            @foreach (['name' => 'Nama UMKM', 'region' => 'Daerah asal', 'whatsapp' => 'Nomor WhatsApp', 'email' => 'Email (boleh kosong)', 'bank_name' => 'Nama bank (boleh kosong)', 'account_name' => 'Nama pemilik rekening (boleh kosong)', 'account_number' => 'Nomor rekening (boleh kosong)'] as $field => $label)
                <div>
                    <x-input-label :for="$field" :value="$label" />
                    <input id="{{ $field }}" name="{{ $field }}" value="{{ old($field, $umkm->$field) }}" type="{{ $field === 'email' ? 'email' : 'text' }}" @required(in_array($field, ['name', 'region', 'whatsapp'])) class="mt-1 block w-full rounded-xl border-gray-300 text-xs">
                    <x-input-error :messages="$errors->get($field)" class="mt-1" />
                </div>
            @endforeach
            <div>
                <x-input-label for="address" value="Alamat UMKM" />
                <textarea id="address" name="address" required maxlength="2000" class="mt-1 block w-full rounded-xl border-gray-300 text-xs">{{ old('address', $umkm->address) }}</textarea>
                <x-input-error :messages="$errors->get('address')" class="mt-1" />
            </div>
            <fieldset class="p-4 rounded-xl border border-cream-200 space-y-3">
                <legend class="font-semibold">Lokasi di peta (wajib)</legend>
                <p>Cari alamat untuk mengisi titik lokasi. Koordinat juga boleh diisi atau diperbaiki sendiri.</p>
                <button type="button" id="find-location" class="px-4 py-2 rounded-xl bg-cream-200">Cari di peta</button>
                <p id="location-message" role="status"></p>
                <div id="umkm-map" class="h-80 rounded-2xl border border-cream-200 overflow-hidden isolate"></div>
                <p>Klik peta atau geser pin untuk menentukan lokasi persis UMKM.</p>
                @foreach (['latitude' => 'Lintang (latitude)', 'longitude' => 'Bujur (longitude)'] as $field => $label)
                    <div>
                        <x-input-label :for="$field" :value="$label" />
                        <input id="{{ $field }}" name="{{ $field }}" type="number" step="any" min="{{ $field === 'latitude' ? -90 : -180 }}" max="{{ $field === 'latitude' ? 90 : 180 }}" required value="{{ old($field, $umkm->$field) }}" class="mt-1 block w-full rounded-xl border-gray-300 text-xs">
                        <x-input-error :messages="$errors->get($field)" class="mt-1" />
                    </div>
                @endforeach
            </fieldset>
            <button class="px-5 py-2.5 rounded-xl bg-terracotta text-white font-semibold">Simpan UMKM</button>
        </form>
    </div>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
    <script>
        const latInput = document.getElementById('latitude');
        const lngInput = document.getElementById('longitude');
        const readPoint = () => {
            const lat = parseFloat(latInput.value);
            const lng = parseFloat(lngInput.value);
            return Number.isFinite(lat) && Number.isFinite(lng) && Math.abs(lat) <= 90 && Math.abs(lng) <= 180 ? { lat, lng } : null;
        };
        const initialPoint = readPoint();
        const map = L.map('umkm-map').setView(initialPoint || [-6.1200, 106.1500], initialPoint ? 15 : 11);
        L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19, attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
        }).addTo(map);
        let marker;
        const syncPoint = (point) => {
            latInput.value = point.lat.toFixed(7);
            lngInput.value = point.lng.toFixed(7);
            if (!marker) {
                marker = L.marker(point, { draggable: true }).addTo(map);
                marker.on('dragend', () => syncPoint(marker.getLatLng()));
            } else {
                marker.setLatLng(point);
            }
        };
        if (initialPoint) syncPoint(initialPoint);
        map.on('click', (event) => syncPoint(event.latlng));
        [latInput, lngInput].forEach((input) => input.addEventListener('change', () => {
            const point = readPoint();
            if (point) {
                syncPoint(point);
                map.panTo(point);
            }
        }));
        requestAnimationFrame(() => map.invalidateSize());
        window.addEventListener('load', () => map.invalidateSize());
        document.getElementById('find-location').addEventListener('click', async function () {
            const message = document.getElementById('location-message');
            this.disabled = true;
            message.textContent = 'Sedang mencari alamat...';
            try {
                const response = await fetch('{{ route('admin.delivery-settings.search-address') }}', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content},
                    body: JSON.stringify({address: document.getElementById('address').value})
                });
                const data = await response.json();
                if (!response.ok) throw new Error();
                const point = { lat: Number(data.latitude), lng: Number(data.longitude) };
                syncPoint(point);
                map.setView(point, 15);
                message.textContent = 'Lokasi ditemukan. Periksa koordinat sebelum menyimpan.';
            } catch (error) {
                message.textContent = 'Alamat belum ditemukan. Coba alamat lebih lengkap atau isi koordinat sendiri.';
            } finally {
                this.disabled = false;
            }
        });
    </script>
</x-admin-layout>
