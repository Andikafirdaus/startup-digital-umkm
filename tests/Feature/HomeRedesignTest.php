<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\CreatesUmkm;
use Tests\TestCase;

class HomeRedesignTest extends TestCase
{
    use CreatesUmkm;
    use RefreshDatabase;

    public function test_empty_home_returns_200_and_renders_hero_heading_and_links(): void
    {
        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertSee('Kudapan yang dibuat oleh tangan yang Anda kenal');
        $response->assertDontSee('Setiap kudapan punya pembuatnya');
        $response->assertSee(route('how-to-order'), false);
        $response->assertSee(route('sell-with-us'), false);
        $response->assertSee('id="tentang"', false);
    }

    public function test_featured_makers_shows_active_umkms_once_hides_inactive_and_escapes_html(): void
    {
        $category = Category::create(['name' => 'Kue Kering', 'is_active' => true]);

        $umkmOne = $this->createUmkm([
            'name' => 'Dapur <b>Sari</b>',
            'region' => 'Pontang',
            'whatsapp' => '0819000111222',
            'email' => 'rahasia1@umkm.test',
            'address' => 'Jalan Rahasia 111',
            'account_number' => '112233445566',
        ]);
        $umkmTwo = $this->createUmkm([
            'name' => 'Dapur Makmur',
            'region' => 'Serang',
            'whatsapp' => '0819000333444',
            'email' => 'rahasia2@umkm.test',
            'address' => 'Jalan Rahasia 222',
            'account_number' => '665544332211',
        ]);
        $inactiveUmkm = $this->createUmkm([
            'name' => 'Dapur Nonaktif',
            'is_active' => false,
        ]);

        Product::create([
            'umkm_id' => $umkmOne->id,
            'category_id' => $category->id,
            'name' => 'Nastar Pertama',
            'slug' => 'nastar-pertama',
            'description' => 'Enak',
            'price' => 25000,
            'sales_type' => Product::SALES_TYPE_STOCK,
            'stock' => 10,
            'is_active' => true,
        ]);
        Product::create([
            'umkm_id' => $umkmOne->id,
            'category_id' => $category->id,
            'name' => 'Nastar Kedua',
            'slug' => 'nastar-kedua',
            'description' => 'Juga enak',
            'price' => 30000,
            'sales_type' => Product::SALES_TYPE_STOCK,
            'stock' => 10,
            'is_active' => true,
        ]);
        Product::create([
            'umkm_id' => $umkmTwo->id,
            'category_id' => $category->id,
            'name' => 'Getas Gurih',
            'slug' => 'getas-gurih',
            'description' => 'Gurih',
            'price' => 18000,
            'sales_type' => Product::SALES_TYPE_STOCK,
            'stock' => 5,
            'is_active' => true,
        ]);
        Product::create([
            'umkm_id' => $inactiveUmkm->id,
            'category_id' => $category->id,
            'name' => 'Kue Tidak Tampil',
            'slug' => 'kue-tidak-tampil',
            'description' => 'Nonaktif',
            'price' => 15000,
            'sales_type' => Product::SALES_TYPE_STOCK,
            'stock' => 5,
            'is_active' => true,
        ]);
        Product::create([
            'umkm_id' => $umkmTwo->id,
            'category_id' => $category->id,
            'name' => 'Produk Nonaktif',
            'slug' => 'produk-nonaktif',
            'description' => 'Nonaktif',
            'price' => 12000,
            'sales_type' => Product::SALES_TYPE_STOCK,
            'stock' => 5,
            'is_active' => false,
        ]);

        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertSee('Setiap kudapan punya pembuatnya');
        $response->assertSee('Dapur &lt;b&gt;Sari&lt;/b&gt;', false);
        $response->assertDontSee('Dapur <b>Sari</b>', false);
        $response->assertSee('Dapur Makmur');
        $response->assertSee('Getas Gurih');
        $response->assertSee('18.000');
        $response->assertDontSee('Dapur Nonaktif');
        $response->assertDontSee('Kue Tidak Tampil');
        $response->assertDontSee('Produk Nonaktif');

        foreach (['0819000111222', 'rahasia1@umkm.test', '112233445566', '0819000333444', 'rahasia2@umkm.test', '665544332211'] as $secret) {
            $response->assertDontSee($secret);
        }

        // Satu UMKM dengan dua produk muncul sekali di bagian pembuat ("Lihat kudapannya")
        $html = $response->getContent();
        $this->assertSame(2, substr_count($html, 'Lihat kudapannya'));
    }
}
