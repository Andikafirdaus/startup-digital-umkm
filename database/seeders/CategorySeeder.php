<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * Seeder idempoten: menggunakan firstOrCreate agar aman dijalankan berulang.
     * Kategori adalah data contoh, nama asli TBD.
     */
    public function run(): void
    {
        $categories = [
            [
                'name'        => 'Kue Basah (Dummy)',
                'description' => 'Kue tradisional berbahan dasar tepung dengan tekstur lembab. (Data dummy untuk pengujian)',
                'is_active'   => true,
            ],
            [
                'name'        => 'Kue Kering (Dummy)',
                'description' => 'Kue dengan tekstur renyah dan tahan lama, cocok sebagai oleh-oleh. (Data dummy untuk pengujian)',
                'is_active'   => true,
            ],
            [
                'name'        => 'Jajanan Pasar (Dummy)',
                'description' => 'Aneka jajanan tradisional khas pasar. (Data dummy untuk pengujian)',
                'is_active'   => true,
            ],
            [
                'name'        => 'Kue Ultah & Pesan Khusus (Dummy)',
                'description' => 'Kue yang dibuat sesuai pesanan untuk acara tertentu. (Data dummy untuk pengujian)',
                'is_active'   => true,
            ],
        ];

        foreach ($categories as $category) {
            Category::firstOrCreate(
                ['name' => $category['name']],
                $category
            );
        }

        $this->command->info('Categories seeded: ' . count($categories) . ' kategori.');
    }
}
