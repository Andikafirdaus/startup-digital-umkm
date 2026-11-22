<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     * Urutan seeder penting: CategorySeeder harus sebelum ProductSeeder
     * karena produk bergantung pada kategori (FK).
     */
    public function run(): void
    {
        $this->call([
            AdminSeeder::class,       // 1 akun admin
            CustomerSeeder::class,    // 1 akun customer dummy
            CategorySeeder::class,    // Kategori produk
            ProductSeeder::class,     // 5-7 produk dummy (stock + preorder)
            ShippingZoneSeeder::class, // 3 zona ongkir
        ]);
    }
}

