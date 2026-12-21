<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Umkm;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AdminCatalogRedesignTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
        Mail::fake();
    }

    public function test_admin_sees_catalog_pages_with_panel_shell(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $this->actingAs($admin);

        foreach ([
            route('admin.categories.index') => ['PANEL ADMIN', 'Tambah Kategori'],
            route('admin.categories.create') => ['PANEL ADMIN', 'Tambah Kategori Baru'],
            route('admin.umkms.index') => ['PANEL ADMIN', 'Tambah UMKM'],
            route('admin.umkms.create') => ['PANEL ADMIN', 'Tambah UMKM', 'Lokasi di peta'],
            route('admin.products.index') => ['PANEL ADMIN', 'Tambah Produk'],
            route('admin.products.create') => ['PANEL ADMIN', 'Tambah Produk', 'UMKM pembuat'],
        ] as $url => $texts) {
            $response = $this->get($url)->assertOk();
            foreach ($texts as $text) {
                $response->assertSeeText($text, false);
            }
        }
    }

    public function test_non_admins_cannot_access_catalog_pages(): void
    {
        $buyer = User::factory()->create();

        $urls = [
            route('admin.categories.index'),
            route('admin.categories.create'),
            route('admin.products.index'),
            route('admin.products.create'),
            route('admin.umkms.index'),
            route('admin.umkms.create'),
        ];

        foreach ($urls as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }

        $this->actingAs($buyer);

        foreach ($urls as $url) {
            $this->get($url)->assertForbidden();
        }
    }

    public function test_edit_forms_load_with_existing_data(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $category = Category::factory()->create(['name' => 'Kue Basah Test']);
        $umkm = Umkm::factory()->create(['name' => 'UMKM Test']);
        $product = Product::factory()->create([
            'name' => 'Produk Test',
            'category_id' => $category->id,
            'umkm_id' => $umkm->id,
            'sales_type' => 'stock',
            'stock' => 0,
            'image' => 'products/catalog-test.webp',
        ]);

        $this->actingAs($admin);

        $this->get(route('admin.categories.edit', $category))
            ->assertOk()
            ->assertSeeText(['PANEL ADMIN', 'Kue Basah Test']);

        $this->get(route('admin.umkms.edit', $umkm))
            ->assertOk()
            ->assertSeeText(['PANEL ADMIN', 'Lokasi di peta'])
            ->assertSee('name="name" value="UMKM Test"', false);

        $this->get(route('admin.products.edit', $product))
            ->assertOk()
            ->assertSeeText(['PANEL ADMIN', 'Produk Test', 'UMKM pembuat', 'Foto terpasang']);
    }
}
