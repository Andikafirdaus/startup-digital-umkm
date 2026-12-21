<x-admin-layout>
    <x-slot name="header">{{ $umkm->exists ? 'Ubah UMKM' : 'Tambah UMKM' }}</x-slot>

    <a href="{{ route('admin.umkms.index') }}" class="mb-4 inline-flex items-center gap-1 text-xs font-semibold text-terracotta-dark hover:underline">
        <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="m14 6-6 6 6 6"/></svg>
        Kembali ke daftar UMKM
    </a>
    <form method="POST" action="{{ $umkm->exists ? route('admin.umkms.update', $umkm) : route('admin.umkms.store') }}" class="grid gap-5 text-sm xl:grid-cols-2 xl:items-start">
        @csrf
        @if ($umkm->exists) @method('PUT') @endif

        <div class="min-w-0 space-y-5">
            @foreach ([
                'Data UMKM' => ['name' => 'Nama UMKM', 'region' => 'Daerah asal'],
                'Kontak dan Pembayaran' => ['whatsapp' => 'Nomor WhatsApp', 'email' => 'Email (boleh kosong)', 'bank_name' => 'Nama bank (boleh kosong)', 'account_name' => 'Nama pemilik rekening (boleh kosong)', 'account_number' => 'Nomor rekening (boleh kosong)'],
            ] as $heading => $fields)
                <section class="rounded-[22px] border border-cream-200 bg-white p-5 shadow-warm sm:p-6">
                    <h2 class="mb-4 font-serif text-xl font-bold text-brown-900">{{ $heading }}</h2>
                    <div class="grid gap-4 sm:grid-cols-2">
                        @foreach ($fields as $field => $label)
                            <div class="min-w-0">
                                <x-input-label :for="$field" :value="$label" class="!font-semibold !text-brown-800" />
                                <input id="{{ $field }}" name="{{ $field }}" value="{{ old($field, $umkm->$field) }}" type="{{ $field === 'email' ? 'email' : 'text' }}" @required(in_array($field, ['name', 'region', 'whatsapp'])) class="mt-1 block w-full rounded-xl border-cream-300 text-sm focus:border-terracotta focus:ring-terracotta">
                                <x-input-error :messages="$errors->get($field)" class="mt-1" />
                            </div>
                        @endforeach
                    </div>
                </section>
            @endforeach
        </div>

        <section class="min-w-0 rounded-[22px] border border-cream-200 bg-white p-5 shadow-warm sm:p-6">
            <h2 class="mb-4 font-serif text-xl font-bold text-brown-900">Lokasi</h2>
            <div>
                <x-input-label for="address" value="Alamat UMKM" class="!font-semibold !text-brown-800" />
                <textarea id="address" name="address" required maxlength="2000" class="mt-1 block w-full rounded-xl border-cream-300 text-sm focus:border-terracotta focus:ring-terracotta">{{ old('address', $umkm->address) }}</textarea>
                <x-input-error :messages="$errors->get('address')" class="mt-1" />
            </div>
            <fieldset class="mt-5 min-w-0 space-y-3 rounded-xl border border-cream-200 bg-cream-50 p-4">
                <legend class="px-1 font-semibold text-brown-800">Lokasi di peta (wajib)</legend>
                <p class="text-xs text-brown-600">Cari alamat untuk mengisi titik lokasi. Koordinat juga boleh diisi atau diperbaiki sendiri.</p>
                <button type="button" id="find-location" class="rounded-xl bg-cream-200 px-4 py-2 text-xs font-semibold text-brown-800 hover:bg-cream-300">Cari di peta</button>
                <p id="location-message" role="status" class="text-xs"></p>
                <div id="umkm-map" class="h-80 rounded-2xl border border-cream-200 overflow-hidden isolate"></div>
                <p class="text-xs text-brown-600">Klik peta atau geser pin untuk menentukan lokasi persis UMKM.</p>
                <div class="grid gap-3 sm:grid-cols-2">
                    @foreach (['latitude' => 'Lintang (latitude)', 'longitude' => 'Bujur (longitude)'] as $field => $label)
                        <div class="min-w-0">
                            <x-input-label :for="$field" :value="$label" class="!font-semibold !text-brown-800" />
                            <input id="{{ $field }}" name="{{ $field }}" type="number" step="any" min="{{ $field === 'latitude' ? -90 : -180 }}" max="{{ $field === 'latitude' ? 90 : 180 }}" required value="{{ old($field, $umkm->$field) }}" class="mt-1 block w-full rounded-xl border-cream-300 text-sm focus:border-terracotta focus:ring-terracotta">
                            <x-input-error :messages="$errors->get($field)" class="mt-1" />
                        </div>
                    @endforeach
                </div>
            </fieldset>
        </section>
        <div class="flex justify-end xl:col-span-2">
            <button class="rounded-xl bg-terracotta-dark px-5 py-2.5 text-xs font-semibold text-white hover:bg-terracotta-700">Simpan UMKM</button>
        </div>
    </form>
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
