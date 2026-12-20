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
    use \Tests\CreatesUmkm;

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
        $umkm = $this->createUmkm(['name' => $overrides['maker_name'] ?? 'Bu Tini', 'region' => $overrides['maker_region'] ?? 'Lebak']);
        unset($overrides['maker_name'], $overrides['maker_region']);
        return Product::create(array_merge([
            'umkm_id' => $umkm->id,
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
        $umkm = $this->createUmkm();
        $payload = ['name' => 'Kue Bu Tini', 'category_id' => $this->category()->id,
            'umkm_id' => $umkm->id, 'description' => 'Enak', 'base_price' => 20100,
            'price' => 1, 'sales_type' => 'stock', 'stock' => 4, 'is_active' => 1];
        $this->actingAs($admin)->post(route('admin.products.store'), $payload)->assertRedirect(route('admin.products.index'));
        $product = Product::firstOrFail();
        $this->assertSame(22500, $product->price);
        $this->assertSame(20100, $product->base_price);
        $this->put(route('admin.products.update', $product), array_replace($payload, ['base_price' => 20000, 'price' => 999999]))->assertSessionHasNoErrors();
        $this->assertSame(22000, $product->refresh()->price);
        $this->assertSame($umkm->id, $product->umkm_id);
    }

    public function test_admin_product_forms_have_umkm_fields(): void
    {
        $admin = $this->admin();
        $product = $this->product($this->category());

        $this->actingAs($admin)->get(route('admin.products.create'))
            ->assertOk()
            ->assertSee('UMKM pembuat')
            ->assertSee('Harga UMKM');

        $this->actingAs($admin)->get(route('admin.products.edit', $product))
            ->assertOk()
            ->assertSee('UMKM pembuat')
            ->assertSee('Harga UMKM');
    }

    public function test_umkm_shown_in_catalog_home_and_detail(): void
    {
        $category = $this->category();
        $product = $this->product($category, [
            'name' => 'Nastar UMKM',
            'maker_name' => 'Bu Tini',
            'maker_region' => 'Lebak',
            'is_recommended' => true,
        ]);

        $this->get(route('products.index'))->assertOk()->assertSee('Dari Bu Tini - Lebak');
        $this->get(route('home'))->assertOk()->assertSee('Dari Bu Tini - Lebak');
        $this->get(route('products.show', $product->slug))->assertOk()->assertSee('Dibuat oleh')->assertSee('Bu Tini')->assertSee('Lebak');
    }

    public function test_umkm_partial_and_empty_display_rules(): void
    {
        $product = $this->product($this->category(), ['umkm_id' => null]);
        $this->assertNull($product->umkmDisplay());
        $this->get(route('products.show', $product->slug))->assertNotFound();
    }

    public function test_catalog_search_matches_umkm_name(): void
    {
        $category = $this->category();
        $this->product($category, [
            'name' => 'Kue Biasa',
            'maker_name' => 'UMKM Sumber Rejeki',
        ]);
        $this->product($category, [
            'name' => 'Kue Lain',
            'maker_name' => 'UMKM Lainnya',
        ]);

        $this->get(route('products.index', ['search' => 'Sumber Rejeki']))
            ->assertOk()
            ->assertSee('Kue Biasa')
            ->assertDontSee('Kue Lain');
    }

    public function test_umkm_must_exist_and_be_active_on_store_and_update(): void
    {
        $this->actingAs($this->admin());
        $category = $this->category();
        $product = $this->product($category);
        $inactive = $this->createUmkm(['is_active' => false]);
        foreach ([null, 99999, $inactive->id] as $id) {
            $payload = ['name' => 'Kue', 'category_id' => $category->id, 'description' => 'Enak',
                'base_price' => 10000, 'sales_type' => 'stock', 'stock' => 1, 'umkm_id' => $id];
            $this->post(route('admin.products.store'), $payload)->assertSessionHasErrors('umkm_id');
            $this->put(route('admin.products.update', $product), $payload)->assertSessionHasErrors('umkm_id');
        }
    }

    public function test_selling_price_rounding_and_zero_percent(): void
    {
        $this->assertSame(22000, Product::sellingPrice(20000, 10));
        $this->assertSame(22500, Product::sellingPrice(20100, 10));
        $this->assertSame(20000, Product::sellingPrice(20000, 0));
        $this->assertSame(20500, Product::sellingPrice(20100, 0));
        $this->assertSame(11500, Product::sellingPrice(10000, 10.25));
        $this->assertFalse(\Illuminate\Support\Facades\Schema::hasColumn('products', 'umkm_name'));
        $this->assertFalse(\Illuminate\Support\Facades\Schema::hasColumn('products', 'umkm_origin'));
    }

    public function test_umkm_search_keeps_category_sales_type_and_availability_filters(): void
    {
        $category = $this->category();
        $other = Category::create(['name' => 'Kategori Lain', 'is_active' => true]);
        $umkm = $this->createUmkm(['name' => 'Dapur Pencarian']);
        $this->product($category, ['name' => 'Kue Sesuai', 'umkm_id' => $umkm->id]);
        $this->product($other, ['name' => 'Kue Kategori Lain', 'umkm_id' => $umkm->id]);
        $this->product($category, ['name' => 'Kue Pesan Dulu', 'umkm_id' => $umkm->id, 'sales_type' => 'preorder']);
        $this->product($category, ['name' => 'Kue Tidak Aktif', 'umkm_id' => $umkm->id, 'is_active' => false]);
        $inactive = $this->createUmkm(['name' => 'Dapur Pencarian Nonaktif', 'is_active' => false]);
        $this->product($category, ['name' => 'Kue UMKM Nonaktif', 'umkm_id' => $inactive->id]);
        $this->get(route('products.index', ['search' => 'Dapur Pencarian', 'category' => $category->id, 'sales_type' => 'stock']))
            ->assertOk()->assertSee('Kue Sesuai')->assertDontSee('Kue Kategori Lain')
            ->assertDontSee('Kue Pesan Dulu')->assertDontSee('Kue Tidak Aktif')->assertDontSee('Kue UMKM Nonaktif');
    }

    public function test_related_cards_only_show_umkm_name_region_and_no_private_contacts(): void
    {
        $umkm = $this->createUmkm(['name' => 'Dapur Aman', 'region' => 'Pontang',
            'address' => 'Jalan Rahasia 987', 'whatsapp' => '0813999888777', 'email' => 'rahasia@usaha.test',
            'bank_name' => 'Bank Tersembunyi', 'account_name' => 'Pemilik Tersembunyi', 'account_number' => '998877665544332211']);
        $category = $this->category();
        $product = $this->product($category, ['name' => 'Kue Utama', 'umkm_id' => $umkm->id]);
        $this->product($category, ['name' => 'Kue Terkait', 'umkm_id' => $umkm->id]);
        $inactive = $this->createUmkm(['is_active' => false]);
        $this->product($category, ['name' => 'Kue Terkait Nonaktif', 'umkm_id' => $inactive->id]);
        foreach ([route('home'), route('products.index'), route('products.show', $product->slug)] as $url) {
            $response = $this->get($url)->assertOk()->assertSee('Dari Dapur Aman - Pontang')->assertDontSee('Kue Terkait Nonaktif');
            foreach (['Jalan Rahasia 987', '0813999888777', '62813999888777', 'rahasia@usaha.test', 'Bank Tersembunyi', 'Pemilik Tersembunyi', '998877665544332211'] as $secret) {
                $response->assertDontSee($secret);
            }
        }
        $this->get(route('products.show', $product->slug))->assertSee('Kue Terkait');
    }

    public function test_umkm_output_is_escaped(): void
    {
        $category = $this->category();
        $product = $this->product($category, [
            'name' => 'Kue Aman',
            'maker_name' => '<script>alert(1)</script>',
            'maker_region' => '<b>Lebak</b>',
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
