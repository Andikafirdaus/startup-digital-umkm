<?php

namespace Tests\Feature;

use App\Models\{Category, Product, StoreSetting, Umkm, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DefaultSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_default_seeding_on_fresh_test_database_has_no_dummy_catalog(): void
    {
        // RefreshDatabase menjalankan migration pada SQLite :memory:, bukan database dev.
        $this->seed();
        $this->assertDatabaseCount('categories', 0);
        $this->assertDatabaseCount('products', 0);
        $this->assertDatabaseCount('umkms', 0);
        $this->assertDatabaseCount('store_settings', 1);
        $this->assertDatabaseCount('shipping_zones', 3);
        $this->assertDatabaseHas('users', ['email' => 'admin@topleslokal.test', 'role' => User::ROLE_ADMIN]);
        $this->assertDatabaseHas('users', ['email' => 'pembeli@topleslokal.test', 'role' => User::ROLE_CUSTOMER]);
        $this->seed();
        $this->assertDatabaseCount('users', 2);
        $this->assertDatabaseCount('store_settings', 1);
        $this->assertSame(10.0, StoreSetting::markupPercent());
        $this->seed([\Database\Seeders\CategorySeeder::class, \Database\Seeders\ProductSeeder::class]);
        $this->assertDatabaseCount('products', 0);
        $this->assertDatabaseCount('categories', 0);
    }

    public function test_factories_make_their_own_purchasable_data(): void
    {
        $product = Product::factory()->create(['base_price' => 20100]);
        $this->assertInstanceOf(Umkm::class, $product->umkm);
        $this->assertInstanceOf(Category::class, $product->category);
        $this->assertSame(22500, $product->price);
        $this->assertTrue(Product::purchasable()->whereKey($product->id)->exists());
    }

    public function test_empty_admin_catalog_gives_friendly_next_steps(): void
    {
        $this->actingAs(User::factory()->create(['role' => User::ROLE_ADMIN]));
        $this->get(route('admin.categories.index'))->assertOk()->assertSee('Belum ada kategori. Tambah kategori dulu');
        $this->get(route('admin.products.index'))->assertOk()->assertSee('Belum ada kategori. Tambah kategori dulu')->assertSee('Belum ada UMKM. Tambah UMKM dulu')->assertSee('Belum ada produk.');
        $this->get(route('admin.products.create'))->assertOk()->assertSee('Belum ada UMKM. Tambah UMKM dulu');
    }
}
