<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     * Data katalog diisi admin; seeder default tidak membuat produk atau kategori contoh.
     */
    public function run(): void
    {
        $this->call([
            AdminSeeder::class,       // 1 akun admin
            CustomerSeeder::class,    // 1 akun customer dummy
            StoreSettingSeeder::class, // Pengaturan toko
            ShippingZoneSeeder::class, // 3 zona ongkir
        ]);
    }
}

