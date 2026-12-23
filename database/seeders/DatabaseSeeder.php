<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     * Data katalog diisi admin; seeder default tidak membuat produk atau kategori contoh.
     * CustomerSeeder hanya untuk uji manual, tidak dijalankan secara default.
     */
    public function run(): void
    {
        $this->call([
            AdminSeeder::class,       // 1 akun admin
            StoreSettingSeeder::class, // Pengaturan toko
            ShippingZoneSeeder::class, // 3 zona ongkir
        ]);
    }
}

