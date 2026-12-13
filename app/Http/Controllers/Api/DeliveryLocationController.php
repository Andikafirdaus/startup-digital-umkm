<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\DeliveryLocationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DeliveryLocationController extends Controller
{
    public function __construct(private DeliveryLocationService $locations)
    {
    }

    /**
     * Returns the configured store marker and active shipping tariff zones.
     */
    public function index(): JsonResponse
    {
        $storeSetting = \App\Models\StoreSetting::query()->first();
        $store = null;
        try {
            $store = $this->locations->storeCoordinates();
        } catch (\Illuminate\Validation\ValidationException) {
            // Keep the map usable around Pontang while the owner configures the precise pickup point.
        }

        return response()->json([
            'configured' => $store !== null,
            'store' => $store ? [
                'name' => config('topleslokal.name'),
                'address' => $storeSetting?->address ?? config('topleslokal.address'),
                'latitude' => $store['lat'],
                'longitude' => $store['lng'],
            ] : [
                'name' => config('topleslokal.name'),
                'address' => $storeSetting?->address ?? config('topleslokal.address'),
                'latitude' => -6.2086,
                'longitude' => 105.9061,
                'placeholder' => true,
            ],
            'zones' => \App\Models\ShippingZone::query()
                ->where('is_active', true)
                ->orderBy('min_distance')
                ->get([
                    'id',
                    'name',
                    'min_distance',
                    'max_distance',
                    'shipping_cost',
                ]),
        ]);
    }

    /** Calculate route distance for a GPS or manually moved map pin. */
    public function distance(Request $request): JsonResponse
    {
        $data = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'umkm_id' => ['nullable', 'integer', 'exists:umkms,id'],
        ]);

        $origin = isset($data['umkm_id'])
            ? $this->locations->umkmCoordinates(\App\Models\Umkm::findOrFail($data['umkm_id']))
            : null;
        $distance = $this->locations->drivingDistanceKm((float) $data['latitude'], (float) $data['longitude'], $origin);
        $zone = \App\Models\ShippingZone::where('is_active', true)->orderBy('min_distance')->get()
            ->first(fn ($zone) => $zone->isApplicable($distance));

        return response()->json([
            'latitude' => (float) $data['latitude'],
            'longitude' => (float) $data['longitude'],
            'distance_km' => $distance,
            'zone' => $zone ? $zone->only(['id', 'name', 'shipping_cost']) : null,
        ]);
    }

    /**
     * Geocodes buyer-entered delivery address and returns the nearest route distance.
     */
    public function locate(Request $request): JsonResponse
    {
        $request->validate(['address' => 'required|string|max:500', 'coordinates_only' => ['nullable', 'boolean']], [
            'address.required' => 'Alamat wajib diisi untuk menghitung ongkir.',
        ]);

        $location = $this->locations->geocode($request->string('address')->trim());
        $distanceKm = $request->boolean('coordinates_only') ? null
            : $this->locations->drivingDistanceKm($location['latitude'], $location['longitude']);

        return response()->json([
            'address' => $location['label'],
            'latitude' => $location['latitude'],
            'longitude' => $location['longitude'],
            'distance_km' => $distanceKm,
        ]);
    }
}
