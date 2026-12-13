<?php

namespace App\Services;

use App\Models\StoreSetting;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class DeliveryLocationService
{
    private const STORE_LAT = 0.0;

    private const STORE_LNG = 0.0;

    /**
     * Geocode via public Nominatim. Result is limited to Serang Regency/Banten.
     * Store location coordinates must be configured before delivery checkout.
     */
    public function geocode(string $query): array
    {
        try {
            $response = Http::withHeaders([
                'User-Agent' => 'ToplesLokalStudentProject/1.0 (checkout geocoding)',
                'Accept-Language' => 'id',
            ])->timeout(12)->retry(2, 300, throw: false)->get('https://nominatim.openstreetmap.org/search', [
                'q' => $query,
                'format' => 'jsonv2',
                'limit' => 5,
                'countrycodes' => 'id',
                'viewbox' => '105.70,-5.70,106.30,-6.30',
                'bounded' => 1,
                'addressdetails' => 1,
            ]);
        } catch (ConnectionException $e) {
            throw ValidationException::withMessages(['delivery_address' => 'Layanan peta sedang tidak dapat dihubungi. Coba lagi sebentar atau pilih Pickup.']);
        } catch (RequestException $e) {
            throw ValidationException::withMessages(['delivery_address' => 'Layanan peta sedang tidak dapat dihubungi. Coba lagi sebentar atau pilih Pickup.']);
        }

        if (! $response->successful()) {
            throw ValidationException::withMessages(['delivery_address' => 'Pencarian alamat sedang tidak tersedia. Coba lagi atau pilih titik peta.']);
        }

        $result = collect($response->json())->first(function (array $item) {
            $text = Str::lower(($item['display_name'] ?? '').' '.json_encode($item['address'] ?? []));

            return Str::contains($text, ['serang', 'pontang', 'tirtayasa', 'ciruas', 'kasemen']);
        });

        if (! $result) {
            throw ValidationException::withMessages(['delivery_address' => 'Alamat tidak ditemukan di area layanan. Coba nama desa/kecamatan yang lebih spesifik.']);
        }

        return [
            'latitude' => (float) $result['lat'],
            'longitude' => (float) $result['lon'],
            'label' => (string) $result['display_name'],
        ];
    }

    /** Driving distance estimate via OSRM route service (no API key). */
    public function drivingDistanceKm(float $lat, float $lng, ?array $origin = null): float
    {
        $origin ??= $this->storeCoordinates();
        $url = sprintf('https://router.project-osrm.org/route/v1/driving/%F,%F;%F,%F', $origin['lng'], $origin['lat'], $lng, $lat);

        try {
            $response = Http::timeout(12)->retry(2, 300, throw: false)->get($url, ['overview' => 'false', 'alternatives' => 'false']);
        } catch (ConnectionException $e) {
            throw ValidationException::withMessages(['delivery_address' => 'Layanan peta sedang tidak dapat dihubungi. Coba lagi sebentar atau pilih Pickup.']);
        } catch (RequestException $e) {
            throw ValidationException::withMessages(['delivery_address' => 'Layanan peta sedang tidak dapat dihubungi. Coba lagi sebentar atau pilih Pickup.']);
        }

        if (! $response->successful() || data_get($response->json(), 'code') !== 'Ok') {
            throw ValidationException::withMessages(['delivery_address' => 'Rute jalan belum bisa dihitung. Coba lagi atau pilih lokasi lain.']);
        }

        $meters = data_get($response->json(), 'routes.0.distance');
        if (! is_numeric($meters)) {
            throw ValidationException::withMessages(['delivery_address' => 'Rute jalan tidak ditemukan untuk lokasi tersebut.']);
        }

        return round(((float) $meters) / 1000, 1);
    }

    public function umkmCoordinates(\App\Models\Umkm $umkm): array
    {
        if (! is_numeric($umkm->latitude) || ! is_numeric($umkm->longitude)
            || abs((float) $umkm->latitude) > 90 || abs((float) $umkm->longitude) > 180) {
            throw ValidationException::withMessages([
                'delivery_address' => "Lokasi UMKM {$umkm->name} belum lengkap. Pilih ambil sendiri atau hubungi admin.",
            ]);
        }

        return ['lat' => (float) $umkm->latitude, 'lng' => (float) $umkm->longitude];
    }

    public function storeCoordinates(): array
    {
        $setting = null;
        if (config('topleslokal.store_settings_from_database')) {
            $setting = StoreSetting::query()->first();
        }

        if ($setting && is_numeric($setting->latitude) && is_numeric($setting->longitude)) {
            return [
                'lat' => (float) $setting->latitude,
                'lng' => (float) $setting->longitude,
            ];
        }

        $lat = config('topleslokal.store_latitude');
        $lng = config('topleslokal.store_longitude');
        if (! is_numeric($lat) || ! is_numeric($lng) || ((float) $lat === 0.0 && (float) $lng === 0.0)) {
            throw ValidationException::withMessages(['delivery_address' => 'Lokasi toko belum dikonfigurasi admin. Checkout delivery belum dapat digunakan.']);
        }

        return ['lat' => (float) $lat, 'lng' => (float) $lng];
    }
}
