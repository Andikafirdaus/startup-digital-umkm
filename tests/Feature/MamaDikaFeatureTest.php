<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MamaDikaFeatureTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => User::ROLE_ADMIN])->save();
        return $user;
    }

    private function createCustomer(): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => User::ROLE_CUSTOMER])->save();
        return $user;
    }

    // =========================================================================
    // 1. UJI AKSES ADMIN
    // =========================================================================

    public function test_guest_is_redirected_to_login_when_accessing_admin(): void
    {
        $response = $this->get(route('admin.dashboard'));
        $response->assertRedirect(route('login'));
    }

    public function test_customer_gets_403_when_accessing_admin(): void
    {
        $customer = $this->createCustomer();

        $response = $this->actingAs($customer)->get(route('admin.dashboard'));
        $response->assertStatus(403);
    }

    public function test_admin_can_access_admin_dashboard(): void
    {
        $admin = $this->createAdmin();

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));
        $response->assertStatus(200);
        $response->assertSee('Panel Pengelola');
    }

    // =========================================================================
    // 2. UJI REGISTRASI PEMBELI & PROTEKSI ROLE
    // =========================================================================

    public function test_registration_saves_phone_address_and_forces_customer_role(): void
    {
        $response = $this->post(route('register'), [
            'name'                  => 'Rina Customer',
            'email'                 => 'rina@example.test',
            'password'              => 'password123',
            'password_confirmation' => 'password123',
            'phone'                 => '081234567890',
            'address'               => 'Jl. Anggrek No. 10, Jakarta Selatan',
            'role'                  => 'admin', // Percobaan eskalasi privilege
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('home'));

        $user = User::where('email', 'rina@example.test')->first();
        $this->assertNotNull($user);
        $this->assertEquals('081234567890', $user->phone);
        $this->assertEquals('Jl. Anggrek No. 10, Jakarta Selatan', $user->address);
        // Role HARUS tetap customer, bukan admin
        $this->assertEquals(User::ROLE_CUSTOMER, $user->role);
        $this->assertFalse($user->isAdmin());
    }

    // =========================================================================
    // 3. UJI KELOLA PRODUK OLEH ADMIN
    // =========================================================================

    public function test_admin_can_create_stock_product(): void
    {
        Storage::fake('public');
        $admin    = $this->createAdmin();
        $category = Category::create(['name' => 'Kue Basah', 'is_active' => true]);

        $response = $this->actingAs($admin)->post(route('admin.products.store'), [
            'name'           => 'Lapis Legit Uji',
            'category_id'    => $category->id,
            'description'    => 'Deskripsi kue lapis legit yang sangat enak.',
            'price'          => 50000,
            'sales_type'     => Product::SALES_TYPE_STOCK,
            'stock'          => 15,
            'image'          => UploadedFile::fake()->image('lapis.jpg'),
            'is_best_seller' => 1,
            'is_active'      => 1,
        ]);

        $response->assertRedirect(route('admin.products.index'));
        $this->assertDatabaseHas('products', [
            'name'       => 'Lapis Legit Uji',
            'slug'       => 'lapis-legit-uji',
            'price'      => 50000,
            'sales_type' => Product::SALES_TYPE_STOCK,
            'stock'      => 15,
        ]);
    }

    public function test_admin_can_create_preorder_product(): void
    {
        $admin    = $this->createAdmin();
        $category = Category::create(['name' => 'Kue Ultah', 'is_active' => true]);

        $response = $this->actingAs($admin)->post(route('admin.products.store'), [
            'name'              => 'Kue Ultah Cokelat',
            'category_id'       => $category->id,
            'description'       => 'Kue ulang tahun cokelat custom.',
            'price'             => 150000,
            'sales_type'        => Product::SALES_TYPE_PREORDER,
            'preorder_duration' => '3 hari kerja',
            'is_active'         => 1,
        ]);

        $response->assertRedirect(route('admin.products.index'));
        $this->assertDatabaseHas('products', [
            'name'              => 'Kue Ultah Cokelat',
            'sales_type'        => Product::SALES_TYPE_PREORDER,
            'stock'             => null,
            'preorder_duration' => '3 hari kerja',
        ]);
    }

    public function test_product_validation_rejects_invalid_data(): void
    {
        $admin    = $this->createAdmin();
        $category = Category::create(['name' => 'Kue Kering', 'is_active' => true]);

        $response = $this->actingAs($admin)->post(route('admin.products.store'), [
            'name'        => 'Kue Error',
            'category_id' => $category->id,
            'description' => 'Deskripsi',
            'price'       => -5000,
            'sales_type'  => 'invalid_type',
            'stock'       => -2,
        ]);

        $response->assertSessionHasErrors(['price', 'sales_type']);
    }

    public function test_product_validation_rejects_non_image_file(): void
    {
        $admin    = $this->createAdmin();
        $category = Category::create(['name' => 'Kue Kering', 'is_active' => true]);

        $response = $this->actingAs($admin)->post(route('admin.products.store'), [
            'name'        => 'Kue PDF',
            'category_id' => $category->id,
            'description' => 'Deskripsi',
            'price'       => 20000,
            'sales_type'  => Product::SALES_TYPE_STOCK,
            'stock'       => 5,
            'image'       => UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'),
        ]);

        $response->assertSessionHasErrors('image');
    }

    // =========================================================================
    // 4. UJI VISIBILITAS PRODUK & 404 UNTUK PRODUK NONAKTIF
    // =========================================================================

    public function test_inactive_product_is_not_visible_in_catalog_and_gives_404(): void
    {
        $category = Category::create(['name' => 'Kue Basah', 'is_active' => true]);

        $activeProduct = Product::create([
            'category_id' => $category->id,
            'name'        => 'Kue Aktif',
            'slug'        => 'kue-aktif',
            'description' => 'Tampil',
            'price'       => 10000,
            'sales_type'  => Product::SALES_TYPE_STOCK,
            'stock'       => 10,
            'is_active'   => true,
        ]);

        $inactiveProduct = Product::create([
            'category_id' => $category->id,
            'name'        => 'Kue Nonaktif',
            'slug'        => 'kue-nonaktif',
            'description' => 'Tidak tampil',
            'price'       => 10000,
            'sales_type'  => Product::SALES_TYPE_STOCK,
            'stock'       => 10,
            'is_active'   => false,
        ]);

        $catalogResponse = $this->get(route('products.index'));
        $catalogResponse->assertStatus(200);
        $catalogResponse->assertSee('Kue Aktif');
        $catalogResponse->assertDontSee('Kue Nonaktif');

        $this->get(route('products.show', $activeProduct->slug))->assertStatus(200);
        $this->get(route('products.show', $inactiveProduct->slug))->assertStatus(404);
    }

    public function test_product_from_inactive_category_gives_404(): void
    {
        $inactiveCategory = Category::create(['name' => 'Kategori Nonaktif', 'is_active' => false]);

        $product = Product::create([
            'category_id' => $inactiveCategory->id,
            'name'        => 'Kue Tersembunyi',
            'slug'        => 'kue-tersembunyi',
            'description' => 'Kategori nonaktif',
            'price'       => 10000,
            'sales_type'  => Product::SALES_TYPE_STOCK,
            'stock'       => 10,
            'is_active'   => true,
        ]);

        $catalogResponse = $this->get(route('products.index'));
        $catalogResponse->assertDontSee('Kue Tersembunyi');

        $this->get(route('products.show', $product->slug))->assertStatus(404);
    }

    // =========================================================================
    // 5. UJI FILTER KATALOG
    // =========================================================================

    public function test_catalog_filter_by_category_and_sales_type(): void
    {
        $catA = Category::create(['name' => 'Kue Kering', 'is_active' => true]);
        $catB = Category::create(['name' => 'Jajanan Pasar', 'is_active' => true]);

        Product::create([
            'category_id' => $catA->id,
            'name'        => 'Nastar Spesial',
            'slug'        => 'nastar-spesial',
            'description' => 'Kering',
            'price'       => 50000,
            'sales_type'  => Product::SALES_TYPE_STOCK,
            'stock'       => 5,
            'is_active'   => true,
        ]);

        Product::create([
            'category_id' => $catB->id,
            'name'        => 'Klepon Kenyal',
            'slug'        => 'klepon-kenyal',
            'description' => 'Pasar',
            'price'       => 15000,
            'sales_type'  => Product::SALES_TYPE_STOCK,
            'stock'       => 20,
            'is_active'   => true,
        ]);

        $response = $this->get(route('products.index', ['category' => $catA->id]));
        $response->assertSee('Nastar Spesial');
        $response->assertDontSee('Klepon Kenyal');

        $searchResponse = $this->get(route('products.index', ['search' => 'Klepon']));
        $searchResponse->assertSee('Klepon Kenyal');
        $searchResponse->assertDontSee('Nastar Spesial');
    }
}
