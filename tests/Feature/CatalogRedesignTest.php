<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\CreatesUmkm;
use Tests\TestCase;

class CatalogRedesignTest extends TestCase
{
    use CreatesUmkm;
    use RefreshDatabase;

    private function product(array $overrides = []): Product
    {
        $category = $overrides['category'] ?? Category::create(['name' => 'Kue', 'is_active' => true]);
        $umkm = $overrides['umkm'] ?? $this->createUmkm(['name' => 'Dapur Aman', 'region' => 'Pontang', 'whatsapp' => '081234567890', 'email' => 'private@test.local', 'address' => 'Alamat Rahasia', 'account_number' => '123456789']);
        unset($overrides['category'], $overrides['umkm']);

        return Product::create(array_merge(['umkm_id' => $umkm->id, 'category_id' => $category->id, 'name' => 'Kue Aman', 'slug' => 'kue-'.uniqid(), 'description' => 'Kudapan', 'price' => 20000, 'sales_type' => Product::SALES_TYPE_STOCK, 'stock' => 5, 'is_active' => true], $overrides));
    }

    public function test_catalog_redesign_and_filter_links(): void
    {
        $category = Category::create(['name' => 'Kue Kering', 'is_active' => true]);
        $other = Category::create(['name' => 'Kue Basah', 'is_active' => true]);
        $this->product(['category' => $category, 'sales_type' => Product::SALES_TYPE_PREORDER]);
        $this->product(['category' => $other, 'name' => 'Lapis Basah']);

        $response = $this->get(route('products.index', ['search' => 'Kue', 'sales_type' => 'preorder']));
        $response->assertOk()->assertSee('Semua kudapan dari dapur sekitar Anda')->assertSee('name="search"', false);
        $response->assertSee('category='.$category->id, false)->assertSee('sales_type=preorder', false);
        $response->assertSee('Kue Aman')->assertDontSee('Lapis Basah');
    }

    public function test_empty_catalog_and_detail_privacy_and_guest_action(): void
    {
        $empty = $this->get(route('products.index', ['search' => 'Tidak Ada']))->assertOk();
        $empty->assertSee('Kudapan tidak ditemukan');

        $product = $this->product(['name' => '<b>Kue</b> Aman', 'slug' => 'html-kue']);
        $detail = $this->get(route('products.show', $product->slug))->assertOk();
        $detail->assertSee('Dibuat oleh')->assertSee('Dapur Aman')->assertSee('Pontang')->assertSee('Masuk untuk Memesan');
        $detail->assertSee('&lt;b&gt;Kue&lt;/b&gt;', false)->assertDontSee('private@test.local')->assertDontSee('123456789')->assertDontSee('Alamat Rahasia');
    }

    public function test_out_of_stock_guest_detail_has_no_cart_form_and_html_umkm_is_escaped(): void
    {
        $umkm = $this->createUmkm(['name' => '<script>Dapur</script>', 'region' => 'Serang']);
        $product = $this->product(['umkm' => $umkm, 'stock' => 0, 'name' => '<i>Habis</i>']);
        $response = $this->actingAs(\App\Models\User::factory()->create())->get(route('products.show', $product->slug))->assertOk();
        $response->assertSee('Stok Habis')->assertDontSee('action="'.route('cart.store').'"', false)->assertSee('&lt;script&gt;Dapur&lt;/script&gt;', false)->assertDontSee('<script>Dapur</script>', false);
    }
}
