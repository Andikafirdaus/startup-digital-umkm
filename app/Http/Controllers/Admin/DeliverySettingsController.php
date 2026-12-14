<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ShippingZone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\View\View;

class DeliverySettingsController extends Controller
{
    public function index(): View
    {
        $settings = \App\Models\StoreSetting::query()->first();
        $zones = ShippingZone::query()->orderBy('min_distance')->get();

        return view('admin.delivery-settings.index', [
            'settings' => $settings,
            'zones' => $zones,
        ]);
    }

    public function updatePayment(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'payment_bank_name' => ['nullable', 'string', 'max:255'],
            'payment_account_name' => ['nullable', 'string', 'max:255'],
            'payment_account_number' => ['nullable', 'regex:/\A[0-9]{5,30}\z/'],
            'payment_qris' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            'remove_qris' => ['nullable', 'boolean'],
        ], [
            'payment_account_number.regex' => 'Nomor rekening hanya boleh berisi 5–30 angka.',
            'payment_qris.image' => 'QRIS harus berupa gambar.',
            'payment_qris.mimes' => 'Gunakan gambar PNG, JPG, JPEG, atau WEBP.',
            'payment_qris.max' => 'Ukuran gambar QRIS maksimal 2 MB.',
            '*.max' => 'Isian terlalu panjang.',
        ]);
        $newPath = $request->hasFile('payment_qris') ? $request->file('payment_qris')->store('qris', 'public') : null;
        $oldPath = null;
        try {
            \Illuminate\Support\Facades\DB::transaction(function () use ($data, $request, $newPath, &$oldPath) {
                $settings = \App\Models\StoreSetting::query()->lockForUpdate()->first()
                    ?? \App\Models\StoreSetting::create([]);
                $settings->fill(collect($data)->only(['payment_bank_name', 'payment_account_name', 'payment_account_number'])->all());
                if ($newPath || $request->boolean('remove_qris')) {
                    $oldPath = $settings->payment_qris_path;
                    $settings->payment_qris_path = $newPath;
                }
                $settings->save();
            });
        } catch (\Throwable $exception) {
            if ($newPath) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($newPath);
            }
            throw $exception;
        }
        if ($oldPath) {
            \Illuminate\Support\Facades\Storage::disk('public')->delete($oldPath);
        }

        return back()->with('success', 'Rekening dan QRIS pembayaran berhasil disimpan.');
    }

    public function updateMarkup(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'markup_percent' => ['required', 'numeric', 'between:0,100', 'decimal:0,2'],
        ], [
            'markup_percent.required' => 'Persentase mark up wajib diisi.',
            'markup_percent.numeric' => 'Persentase mark up harus berupa angka.',
            'markup_percent.between' => 'Persentase mark up harus antara 0 sampai 100.',
            'markup_percent.decimal' => 'Gunakan paling banyak dua angka di belakang koma.',
        ]);

        $count = \Illuminate\Support\Facades\DB::transaction(function () use ($data) {
            $settings = \App\Models\StoreSetting::query()->firstOrCreate();
            $settings->update(['markup_percent' => $data['markup_percent']]);
            $count = 0;
            \App\Models\Product::query()->orderBy('id')->chunkById(200, function ($products) use ($data, &$count) {
                foreach ($products as $product) {
                    $product->update(['price' => \App\Models\Product::sellingPrice($product->base_price, (float) $data['markup_percent'])]);
                    $count++;
                }
            });

            return $count;
        });

        return back()->with('success', "Harga jual {$count} produk diperbarui");
    }

    public function updateStore(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'address' => ['required', 'string', 'max:500'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            // Nomor WA toko: format Indonesia (08 / 62 / +62, total digit 9-15). Boleh kosong.
            'whatsapp_number' => ['nullable', 'string', 'max:20', 'regex:/\A(?:08|\+?62)[0-9]{7,13}\z/'],
        ], [
            'whatsapp_number.regex' => 'Format nomor WhatsApp tidak valid. Gunakan 08xx, 62xx, atau +62xx (9-15 digit).',
        ]);

        $settings = \App\Models\StoreSetting::query()->first();
        if (! $settings) {
            $settings = \App\Models\StoreSetting::query()->make();
        }
        $settings->fill([
            'address' => $data['address'],
            'latitude' => (float) $data['latitude'],
            'longitude' => (float) $data['longitude'],
            'whatsapp_number' => ! empty($data['whatsapp_number'] ?? null) ? $data['whatsapp_number'] : null,
        ])->save();

        return redirect()->route('admin.delivery-settings.index')
            ->with('success', 'Lokasi toko berhasil disimpan. Halaman checkout akan memakai koordinat ini untuk jarak.');
    }

    public function storeZone(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'min_distance' => ['required', 'numeric', 'min:0'],
            'max_distance' => ['required', 'numeric', 'min:0', 'gte:min_distance'],
            'shipping_cost' => ['required', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        ShippingZone::query()->create([
            'name' => $data['name'],
            'min_distance' => $data['min_distance'],
            'max_distance' => $data['max_distance'],
            'shipping_cost' => $data['shipping_cost'],
            'is_active' => isset($data['is_active']) ? filter_var($data['is_active'], FILTER_VALIDATE_BOOL) : true,
        ]);

        return redirect()->route('admin.delivery-settings.index')
            ->with('success', 'Zona ongkir berhasil ditambahkan.');
    }

    public function updateZone(Request $request, ShippingZone $zone): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'min_distance' => ['required', 'numeric', 'min:0'],
            'max_distance' => ['required', 'numeric', 'min:0', 'gte:min_distance'],
            'shipping_cost' => ['required', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $zone->update([
            'name' => $data['name'],
            'min_distance' => $data['min_distance'],
            'max_distance' => $data['max_distance'],
            'shipping_cost' => $data['shipping_cost'],
            'is_active' => isset($data['is_active']) ? filter_var($data['is_active'], FILTER_VALIDATE_BOOL) : $zone->is_active,
        ]);

        return redirect()->route('admin.delivery-settings.index')
            ->with('success', 'Zona "' . $zone->name . '" berhasil diperbarui.');
    }

    public function destroyZone(ShippingZone $zone): RedirectResponse
    {
        $zone->delete();

        return redirect()->route('admin.delivery-settings.index')
            ->with('success', 'Zona berhasil dihapus.');
    }

    public function searchStoreAddress(Request $request): \Illuminate\Http\JsonResponse
    {
        $data = $request->validate(['address' => ['required', 'string', 'max:500']]);
        try {
            $location = app(\App\Services\DeliveryLocationService::class)->geocode($data['address']);
            return response()->json($location);
        } catch (\Illuminate\Validation\ValidationException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }
    }

    public function reverseGeocodeStore(Request $request): \Illuminate\Http\JsonResponse
    {
        $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
        ]);

        $response = Http::withHeaders([
            'User-Agent' => 'ToplesLokalStudentProject/1.0 (admin store location)',
            'Accept-Language' => 'id',
        ])->timeout(10)->get('https://nominatim.openstreetmap.org/reverse', [
            'lat' => $request->latitude,
            'lon' => $request->longitude,
            'format' => 'jsonv2',
        ]);

        if (! $response->successful()) {
            return response()->json(['address' => ''], 503);
        }

        return response()->json(['address' => $response->json('display_name', '')]);
    }
}
