<?php

namespace Database\Seeders;

use App\Models\ShippingZone;
use Illuminate\Database\Seeder;

class ShippingZoneSeeder extends Seeder
{
    /**
     * Seeder idempoten: menggunakan firstOrCreate berdasarkan name.
     * Zona ongkir sesuai spesifikasi:
     *   Zona 1: 0-3 km   = Rp 5.000
     *   Zona 2: 3,1-6 km = Rp 8.000
     *   Zona 3: 6,1-10 km= Rp 12.000
     *   > 10 km: tidak dilayani (tidak ada entry di tabel)
     * Pemilihan zona dilakukan manual oleh pembeli/admin (bukan GPS).
     */
    public function run(): void
    {
        $zones = [
            [
                'name'          => 'Zona 1 (0 - 3 km)',
                'min_distance'  => 0.0,
                'max_distance'  => 3.0,
                'shipping_cost' => 5000,
                'is_active'     => true,
            ],
            [
                'name'          => 'Zona 2 (3,1 - 6 km)',
                'min_distance'  => 3.1,
                'max_distance'  => 6.0,
                'shipping_cost' => 8000,
                'is_active'     => true,
            ],
            [
                'name'          => 'Zona 3 (6,1 - 10 km)',
                'min_distance'  => 6.1,
                'max_distance'  => 10.0,
                'shipping_cost' => 12000,
                'is_active'     => true,
            ],
            // Di atas 10 km: tidak dilayani, tidak ada entry.
        ];

        foreach ($zones as $zone) {
            ShippingZone::firstOrCreate(
                ['name' => $zone['name']],
                $zone
            );
        }

        $this->command->info('Shipping zones seeded: ' . count($zones) . ' zona.');
    }
}
