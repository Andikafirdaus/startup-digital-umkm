<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ShippingZone;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ToplesLokalFeatureTest extends TestCase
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

    public function test_guest_cannot_access_cart(): void
    {
        $this->get(route('cart.index'))->assertRedirect(route('login'));
        $this->post(route('cart.store'), ['product_id' => 1])->assertRedirect(route('login'));
    }

    public function test_customer_can_manage_cart_items_and_stock_limit(): void
    {
        $customer = $this->createCustomer();
        $other    = $this->createCustomer();

        $category = Category::create([
            'name' => 'Kue Kering',
            'slug' => 'kue-kering',
            'is_active' => true,
        ]);

        $product = Product::create([
            'category_id' => $category->id,
            'name'        => 'Nastar Toples',
            'slug'        => 'nastar-toples',
            'description' => 'Nastar isi nanas',
            'price'       => 65000,
            'sales_type'  => Product::SALES_TYPE_STOCK,
            'stock'       => 3,
            'is_active'   => true,
        ]);

        // Tambah 2 item -> berhasil
        $this->actingAs($customer)
            ->post(route('cart.store'), ['product_id' => $product->id, 'quantity' => 2])
            ->assertRedirect();

        $this->assertDatabaseHas('cart_items', [
            'product_id' => $product->id,
            'quantity'   => 2,
            'price'      => 65000,
        ]);

        // Tambah 2 lagi (total 4 > stok 3) -> ditolak
        $this->actingAs($customer)
            ->post(route('cart.store'), ['product_id' => $product->id, 'quantity' => 2])
            ->assertSessionHas('error');

        $item = CartItem::first();

        // Ubah jumlah jadi 3 -> berhasil
        $this->actingAs($customer)
            ->patch(route('cart.update', $item), ['quantity' => 3])
            ->assertSessionHas('success');
        $this->assertEquals(3, $item->fresh()->quantity);

        // User lain tidak bisa ubah/hapus item milik customer (403)
        $this->actingAs($other)
            ->patch(route('cart.update', $item), ['quantity' => 1])
            ->assertStatus(403);
        $this->actingAs($other)
            ->delete(route('cart.destroy', $item))
            ->assertStatus(403);

        // Halaman keranjang tampil dengan total benar
        $this->actingAs($customer)
            ->get(route('cart.index'))
            ->assertOk()
            ->assertSee('Nastar Toples')
            ->assertSee('Rp195.000');

        // Hapus item
        $this->actingAs($customer)
            ->delete(route('cart.destroy', $item))
            ->assertSessionHas('success');
        $this->assertDatabaseCount('cart_items', 0);
    }

    public function test_checkout_creates_transfer_order_and_reduces_stock(): void
    {
        $customer = $this->createCustomer();
        $customer->forceFill(['phone' => '081234567890', 'address' => 'Jl. Pontang No 1'])->save();
        \App\Models\StoreSetting::create(['address' => 'Titik awal toko', 'latitude' => -6.2086, 'longitude' => 105.9061]);

        $zone = ShippingZone::create([
            'name' => 'Zona 1 (0 - 3 km)',
            'min_distance' => 0.0,
            'max_distance' => 3.0,
            'shipping_cost' => 5000,
            'is_active' => true,
        ]);

        $category = Category::create(['name' => 'Kue Basah', 'slug' => 'kue-basah', 'is_active' => true]);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Rengginang Pandan',
            'slug' => 'rengginang-pandan',
            'description' => 'Pandan',
            'price' => 30000,
            'sales_type' => Product::SALES_TYPE_STOCK,
            'stock' => 10,
            'is_active' => true,
        ]);

        $cart = Cart::firstOrCreate(['user_id' => $customer->id]);
        CartItem::create([
            'cart_id' => $cart->id,
            'product_id' => $product->id,
            'quantity' => 2,
            'price' => 30000,
        ]);

        $this->actingAs($customer)
            ->post(route('checkout.store'), [
                'delivery_method' => 'delivery',
                'shipping_zone_id' => $zone->id,
                'recipient_name' => 'Budi',
                'recipient_phone' => '081234567890',
                'delivery_address' => 'Jl. Pontang No 1',
                'payment_method' => 'transfer',
                'notes' => 'Kirim pagi',
            ])
            ->assertRedirect();

        $order = Order::first();
        $this->assertNotNull($order);
        $this->assertEquals(Order::STATUS_PENDING_PAYMENT, $order->status);
        $this->assertEquals(60000, $order->subtotal);
        $this->assertEquals(5000, $order->shipping_cost);
        $this->assertEquals(8, $product->fresh()->stock);
        $this->assertEquals(0, CartItem::count());
        $this->assertNotNull($order->payment_deadline);
        $this->assertNotNull($order->payment);
        $this->assertEquals(Payment::STATUS_PENDING, $order->payment->status);
    }

    public function test_cod_checkout_bypasses_payment_deadline_and_goes_to_processing(): void
    {
        $customer = $this->createCustomer();
        $customer->forceFill(['phone' => '081234567891', 'address' => 'Jl. Pontang No 2'])->save();

        $category = Category::create(['name' => 'Kue Kering', 'slug' => 'kue-kering', 'is_active' => true]);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Kerupuk Singkong',
            'slug' => 'kerupuk-singkong',
            'description' => 'Singkong',
            'price' => 20000,
            'sales_type' => Product::SALES_TYPE_PREORDER,
            'is_active' => true,
        ]);

        $cart = Cart::firstOrCreate(['user_id' => $customer->id]);
        CartItem::create([
            'cart_id' => $cart->id,
            'product_id' => $product->id,
            'quantity' => 1,
            'price' => 20000,
        ]);

        $this->actingAs($customer)
            ->post(route('checkout.store'), [
                'delivery_method' => 'pickup',
                'recipient_name' => $customer->name,
                'recipient_phone' => '081234567891',
                'delivery_address' => 'Jl. Pontang No 2',
                'payment_method' => 'cod',
            ])
            ->assertRedirect();

        $order = Order::first();
        $this->assertEquals(Order::STATUS_PROCESSING, $order->status);
        $this->assertEquals(0, $order->shipping_cost);
        $this->assertNull($order->payment_deadline);
        $this->assertNotNull($order->payment);
        $this->assertEquals(Payment::STATUS_COD_PENDING, $order->payment->status);
    }

    public function test_admin_can_verify_payment_and_update_order_status(): void
    {
        $customer = $this->createCustomer();
        $admin = $this->createAdmin();

        $zone = ShippingZone::firstOr(function () {
            return ShippingZone::create([
                'name' => 'Zona Test',
                'min_distance' => 0,
                'max_distance' => 3,
                'shipping_cost' => 5000,
                'is_active' => true,
            ]);
        });

        $order = Order::create([
            'user_id' => $customer->id,
            'order_number' => 'TL-TEST-1234',
            'subtotal' => 100000,
            'delivery_method' => Order::DELIVERY_METHOD_DELIVERY,
            'shipping_zone_id' => $zone->id,
            'shipping_cost' => 5000,
            'recipient_name' => 'Test',
            'recipient_phone' => '0812',
            'delivery_address' => 'Jl. Test',
            'payment_method' => Order::PAYMENT_METHOD_TRANSFER,
            'payment_deadline' => now()->addDay(),
            'status' => Order::STATUS_PAYMENT_REVIEW,
        ]);

        Payment::create([
            'order_id' => $order->id,
            'payment_method' => 'transfer',
            'amount' => $order->getTotal(),
            'status' => Payment::STATUS_WAITING_VERIFICATION,
            'proof_file' => 'payment-proofs/test.jpg',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.orders.payment', $order), [
                'decision' => 'verify',
                'rejection_reason' => null,
            ])
            ->assertSessionHas('success');

        $order->refresh();
        $this->assertEquals(Order::STATUS_CONFIRMED, $order->status);
        $this->assertEquals(Payment::STATUS_VERIFIED, $order->payment->status);

        $this->actingAs($admin)
            ->post(route('admin.orders.status', $order), ['new_status' => 'processing'])
            ->assertSessionHas('success');
        $this->assertEquals(Order::STATUS_PROCESSING, $order->refresh()->status);

        $this->actingAs($admin)
            ->post(route('admin.orders.status', $order), ['new_status' => 'completed'])
            ->assertSessionHas('success');
        $this->assertEquals(Order::STATUS_COMPLETED, $order->refresh()->status);
    }

    public function test_admin_can_reject_payment(): void
    {
        $customer = $this->createCustomer();
        $admin = $this->createAdmin();
        $zone = ShippingZone::firstOr(function () {
            return ShippingZone::create([
                'name' => 'Zona Test', 'min_distance' => 0, 'max_distance' => 3,
                'shipping_cost' => 5000, 'is_active' => true,
            ]);
        });

        $order = Order::create([
            'user_id' => $customer->id,
            'order_number' => 'TL-TEST-5678',
            'subtotal' => 100000,
            'delivery_method' => Order::DELIVERY_METHOD_DELIVERY,
            'shipping_zone_id' => $zone->id,
            'shipping_cost' => 5000,
            'recipient_name' => 'Test',
            'recipient_phone' => '0812',
            'delivery_address' => 'Jl. Test',
            'payment_method' => Order::PAYMENT_METHOD_TRANSFER,
            'payment_deadline' => now()->addDay(),
            'status' => Order::STATUS_PAYMENT_REVIEW,
        ]);

        Payment::create([
            'order_id' => $order->id,
            'payment_method' => 'transfer',
            'amount' => $order->getTotal(),
            'status' => Payment::STATUS_WAITING_VERIFICATION,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.orders.payment', $order), [
                'decision' => 'reject',
                'rejection_reason' => 'Nominal tidak sesuai.',
            ])
            ->assertSessionHas('success');

        $order->refresh();
        $this->assertEquals(Order::STATUS_PAYMENT_REJECTED, $order->status);
        $this->assertEquals(Payment::STATUS_REJECTED, $order->payment->status);
        $this->assertEquals('Nominal tidak sesuai.', $order->payment->rejection_reason);
    }

    public function test_admin_can_manage_store_location_and_shipping_zones(): void
    {
        \App\Models\StoreSetting::create(['address' => 'Titik awal', 'latitude' => null, 'longitude' => null]);

        $admin = $this->createAdmin();
        $customer = $this->createCustomer();

        $response = $this->actingAs($admin)->get(route('admin.delivery-settings.index'));
        $response->assertOk();
        $response->assertSee('Lokasi Asal Pengiriman');

        $this->actingAs($admin)->patch(route('admin.delivery-settings.store'), [
            'address' => 'Jl. Pontang', 'latitude' => -6.2086, 'longitude' => 105.9061,
        ])->assertSessionHas('success');

        $this->actingAs($admin)->post(route('admin.delivery-settings.zones.store'), [
            'name' => 'Zona 1 (0-3 km)',
            'min_distance' => 0.0,
            'max_distance' => 3.0,
            'shipping_cost' => 5000,
            'is_active' => 1,
        ])->assertSessionHas('success');

        $zone = ShippingZone::where('name', 'Zona 1 (0-3 km)')->first();
        $this->assertNotNull($zone);

        $this->actingAs($admin)->patch(route('admin.delivery-settings.zones.update', $zone), [
            'name' => 'Zona 1 (0-5 km)',
            'min_distance' => 0.0,
            'max_distance' => 5.0,
            'shipping_cost' => 7000,
            'is_active' => 1,
        ])->assertSessionHas('success');

        $zone->refresh();
        $this->assertEquals('Zona 1 (0-5 km)', $zone->name);
        $this->assertEquals(5.0, (float) $zone->max_distance);
        $this->assertEquals(7000, $zone->shipping_cost);

        $this->actingAs($customer)->get(route('admin.delivery-settings.index'))->assertStatus(403);
    }
}
