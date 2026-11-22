<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    /**
     * Seeder idempoten: menggunakan firstOrCreate berdasarkan slug.
     * Semua data adalah DUMMY (nama, harga, deskripsi bukan data asli usaha).
     * Nama dan harga asli produk: TBD. Foto produk: TBD (image = null).
     */
    public function run(): void
    {
        $kueBasah  = Category::where('name', 'Kue Basah (Dummy)')->first();
        $kueKering = Category::where('name', 'Kue Kering (Dummy)')->first();
        $jajanan   = Category::where('name', 'Jajanan Pasar (Dummy)')->first();
        $kueKhusus = Category::where('name', 'Kue Ultah & Pesan Khusus (Dummy)')->first();

        if (!$kueBasah || !$kueKering || !$jajanan || !$kueKhusus) {
            $this->command->error('Kategori belum ada. Jalankan CategorySeeder terlebih dahulu.');
            return;
        }

        $products = $this->stockProducts($kueBasah->id, $kueKering->id, $jajanan->id);
        $products = array_merge($products, $this->preorderProducts($kueKhusus->id));

        foreach ($products as $product) {
            Product::firstOrCreate(['slug' => $product['slug']], $product);
        }

        $this->command->info('Products seeded: ' . count($products) . ' produk (5 stock, 2 preorder).');
    }

    /** 5 produk tipe STOCK */
    private function stockProducts(int $kueBasahId, int $kueKeringId, int $jajananId): array
    {
        return [
            [
                'category_id' => $kueBasahId, 'name' => 'Kue Lapis Legit (Dummy)',
                'slug' => 'kue-lapis-legit-dummy',
                'description' => 'Kue lapis legit tekstur lembut aroma rempah. DUMMY — harga asli: TBD.',
                'price' => 50000, 'image' => null, // TBD: foto produk asli belum ada
                'sales_type' => Product::SALES_TYPE_STOCK, 'stock' => 10,
                'preorder_duration' => null,
                'is_best_seller' => true, 'is_recommended' => true, 'is_active' => true,
            ],
            [
                'category_id' => $kueBasahId, 'name' => 'Bolu Kukus Pandan (Dummy)',
                'slug' => 'bolu-kukus-pandan-dummy',
                'description' => 'Bolu kukus pandan lembut aroma segar. DUMMY — harga asli: TBD.',
                'price' => 25000, 'image' => null, // TBD
                'sales_type' => Product::SALES_TYPE_STOCK, 'stock' => 15,
                'preorder_duration' => null,
                'is_best_seller' => false, 'is_recommended' => true, 'is_active' => true,
            ],
            [
                'category_id' => $kueKeringId, 'name' => 'Nastar Keju (Dummy)',
                'slug' => 'nastar-keju-dummy',
                'description' => 'Nastar renyah isi selai nanas taburan keju. Per toples ~30 pcs. DUMMY — harga asli: TBD.',
                'price' => 65000, 'image' => null, // TBD
                'sales_type' => Product::SALES_TYPE_STOCK, 'stock' => 20,
                'preorder_duration' => null,
                'is_best_seller' => true, 'is_recommended' => false, 'is_active' => true,
            ],
            [
                'category_id' => $kueKeringId, 'name' => 'Kastengel (Dummy)',
                'slug' => 'kastengel-dummy',
                'description' => 'Kastengel gurih renyah cita rasa keju kuat. Per toples ~25 pcs. DUMMY — harga asli: TBD.',
                'price' => 70000, 'image' => null, // TBD
                'sales_type' => Product::SALES_TYPE_STOCK, 'stock' => 12,
                'preorder_duration' => null,
                'is_best_seller' => false, 'is_recommended' => false, 'is_active' => true,
            ],
            [
                'category_id' => $jajananId, 'name' => 'Klepon (Dummy)',
                'slug' => 'klepon-dummy',
                'description' => 'Klepon pandan isi gula merah taburan kelapa parut. Per porsi 10 pcs. DUMMY — harga asli: TBD.',
                'price' => 15000, 'image' => null, // TBD
                'sales_type' => Product::SALES_TYPE_STOCK, 'stock' => 30,
                'preorder_duration' => null,
                'is_best_seller' => false, 'is_recommended' => true, 'is_active' => true,
            ],
        ];
    }

    /** 2 produk tipe PREORDER */
    private function preorderProducts(int $kueKhususId): array
    {
        return [
            [
                'category_id' => $kueKhususId, 'name' => 'Kue Ultah Custom (Dummy)',
                'slug' => 'kue-ultah-custom-dummy',
                'description' => 'Kue ultah custom sesuai tema dan ukuran. DUMMY — harga asli: TBD. Batas maks preorder: TBD.',
                'price' => 150000, 'image' => null, // TBD
                'sales_type' => Product::SALES_TYPE_PREORDER, 'stock' => null,
                'preorder_duration' => '3-5 hari kerja', // TBD: batas maksimal preorder belum ditentukan
                'is_best_seller' => false, 'is_recommended' => true, 'is_active' => true,
            ],
            [
                'category_id' => $kueKhususId, 'name' => 'Hampers Kue Lebaran (Dummy)',
                'slug' => 'hampers-kue-lebaran-dummy',
                'description' => 'Hampers aneka kue kering pilihan berbagai ukuran. DUMMY — harga asli: TBD. Batas maks preorder: TBD.',
                'price' => 120000, 'image' => null, // TBD
                'sales_type' => Product::SALES_TYPE_PREORDER, 'stock' => null,
                'preorder_duration' => '5-7 hari kerja', // TBD: batas maksimal preorder belum ditentukan
                'is_best_seller' => false, 'is_recommended' => false, 'is_active' => true,
            ],
        ];
    }
}
