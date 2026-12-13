<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductUmkmTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => User::ROLE_ADMIN])->save();

        return $admin;
    }

    private function category(): Category
    {
        return Category::create(['name' => 'Kue Basah', 'is_active' => true]);
    }

    private function product(Category $category, array $overrides = []): Product
    {
        return Product::create(array_merge([
            'category_id' => $category->id,
            'name' => 'Kue Uji UMKM',
            'slug' => 'produk-' . uniqid(),
            'description' => 'Kue untuk pengujian UMKM.',
            'price' => 20000,
            'sales_type' => Product::SALES_TYPE_STOCK,
            'stock' => 5,
            'is_active' => true,
        ], $overrides));
    }

    public function test_admin_can_save_and_update_umkm_on_product(): void
    {
        $admin = $this->admin();
        $category = $this->category();

        $this->actingAs($admin)
            ->post(route('admin.products.store'), [
                'name' => 'Kue Bu Tini',
                'category_id' => $category->id,
                'description' => 'Enak sekali',
                'price' => 25000,
                'sales_type' => Product::SALES_TYPE_STOCK,
                'stock' => 4,
                'is_active' => 1,
                'umkm_name' => 'Bu Tini',
                'umkm_origin' => 'Lebak',
            ])
            ->assertRedirect(route('admin.products.index'));

        $this->assertDatabaseHas('products', [
            'name' => 'Kue Bu Tini',
            'umkm_name' => 'Bu Tini',
            'umkm_origin' => 'Lebak',
        ]);

        $product = Product::where('name', 'Kue Bu Tini')->firstOrFail();

        $this->actingAs($admin)
            ->put(route('admin.products.update', $product), [
                'name' => 'Kue Bu Tini Baru',
                'category_id' => $category->id,
                'description' => 'Masih enak',
                'price' => 26000,
                'sales_type' => Product::SALES_TYPE_STOCK,
                'stock' => 6,
                'is_active' => 1,
                'umkm_name' => 'Bu Tini Jaya',
                'umkm_origin' => 'Serang',
            ])
            ->assertRedirect(route('admin.products.index'));

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'umkm_name' => 'Bu Tini Jaya',
            'umkm_origin' => 'Serang',
        ]);
    }

    public function test_admin_product_forms_have_umkm_fields(): void
    {
        $admin = $this->admin();
        $product = $this->product($this->category());

        $this->actingAs($admin)->get(route('admin.products.create'))
            ->assertOk()
            ->assertSee('Nama UMKM / pembuat')
            ->assertSee('Daerah asal');

        $this->actingAs($admin)->get(route('admin.products.edit', $product))
            ->assertOk()
            ->assertSee('Nama UMKM / pembuat')
            ->assertSee('Daerah asal');
    }

    public function test_umkm_shown_in_catalog_home_and_detail(): void
    {
        $category = $this->category();
        $product = $this->product($category, [
            'name' => 'Nastar UMKM',
            'umkm_name' => 'Bu Tini',
            'umkm_origin' => 'Lebak',
            'is_recommended' => true,
        ]);

        $this->get(route('products.index'))->assertOk()->assertSee('Dari Bu Tini - Lebak');
        $this->get(route('home'))->assertOk()->assertSee('Dari Bu Tini - Lebak');
        $this->get(route('products.show', $product->slug))->assertOk()->assertSee('Dari Bu Tini - Lebak');
    }

    public function test_umkm_partial_and_empty_display_rules(): void
    {
        $category = $this->category();

        $nameOnly = $this->product($category, [
            'name' => 'Kue Nama Saja',
            'umkm_name' => 'Pak Budi',
            'umkm_origin' => null,
        ]);
        $originOnly = $this->product($category, [
            'name' => 'Kue Asal Saja',
            'umkm_name' => null,
            'umkm_origin' => 'Cilegon',
        ]);
        $empty = $this->product($category, [
            'name' => 'Kue Tanpa UMKM',
            'umkm_name' => null,
            'umkm_origin' => null,
        ]);

        $this->get(route('products.show', $nameOnly->slug))
            ->assertOk()->assertSee('Dari Pak Budi')->assertDontSee('Dari Pak Budi -');

        $this->get(route('products.show', $originOnly->slug))
            ->assertOk()->assertSee('Dari Cilegon');

        $this->get(route('products.show', $empty->slug))
            ->assertOk()->assertDontSee('Dari Tanpa UMKM');
    }

    public function test_catalog_search_matches_umkm_name(): void
    {
        $category = $this->category();
        $this->product($category, [
            'name' => 'Kue Biasa',
            'umkm_name' => 'UMKM Sumber Rejeki',
        ]);
        $this->product($category, [
            'name' => 'Kue Lain',
            'umkm_name' => 'UMKM Lainnya',
        ]);

        $this->get(route('products.index', ['search' => 'Sumber Rejeki']))
            ->assertOk()
            ->assertSee('Kue Biasa')
            ->assertDontSee('Kue Lain');
    }

    public function test_umkm_max_length_validation_on_store_and_update(): void
    {
        $admin = $this->admin();
        $category = $this->category();
        $long = str_repeat('a', 101);

        $this->actingAs($admin)
            ->post(route('admin.products.store'), [
                'name' => 'Kue Panjang',
                'category_id' => $category->id,
                'description' => 'Deskripsi',
                'price' => 10000,
                'sales_type' => Product::SALES_TYPE_STOCK,
                'stock' => 1,
                'umkm_name' => $long,
                'umkm_origin' => $long,
            ])
            ->assertSessionHasErrors(['umkm_name', 'umkm_origin']);

        $product = $this->product($category);

        $this->actingAs($admin)
            ->put(route('admin.products.update', $product), [
                'name' => $product->name,
                'category_id' => $category->id,
                'description' => $product->description,
                'price' => 10000,
                'sales_type' => Product::SALES_TYPE_STOCK,
                'stock' => 1,
                'umkm_name' => $long,
            ])
            ->assertSessionHasErrors(['umkm_name']);
    }

    public function test_umkm_output_is_escaped(): void
    {
        $category = $this->category();
        $product = $this->product($category, [
            'name' => 'Kue Aman',
            'umkm_name' => '<script>alert(1)</script>',
            'umkm_origin' => '<b>Lebak</b>',
        ]);

        $this->get(route('products.show', $product->slug))
            ->assertOk()
            ->assertSee('&lt;script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false);

        $this->get(route('products.index'))
            ->assertOk()
            ->assertSee('&lt;script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false);
    }
}
