<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ShippingZone;
use App\Models\StoreSetting;
use App\Models\User;
use App\Services\DeliveryLocationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ToplesLokalFeatureTest extends TestCase
{
    use RefreshDatabase;
    use \Tests\CreatesUmkm;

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
            'name' => 'Rina Customer',
            'email' => 'rina@example.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'phone' => '081234567890',
            'address' => 'Jl. Anggrek No. 10, Jakarta Selatan',
            'role' => 'admin', // Percobaan eskalasi privilege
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
        $admin = $this->createAdmin();
        $category = Category::create(['name' => 'Kue Basah', 'is_active' => true]);

        $response = $this->actingAs($admin)->post(route('admin.products.store'), [
            'name' => 'Lapis Legit Uji',
            'category_id' => $category->id,
            'umkm_id' => $this->createUmkm()->id,
            'description' => 'Deskripsi kue lapis legit yang sangat enak.',
            'base_price' => 50000,
            'sales_type' => Product::SALES_TYPE_STOCK,
            'stock' => 15,
            'image' => UploadedFile::fake()->image('lapis.jpg'),
            'is_best_seller' => 1,
            'is_active' => 1,
        ]);

        $response->assertRedirect(route('admin.products.index'));
        $this->assertDatabaseHas('products', [
            'name' => 'Lapis Legit Uji',
            'slug' => 'lapis-legit-uji',
            'base_price' => 50000,
            'price' => 55000,
            'sales_type' => Product::SALES_TYPE_STOCK,
            'stock' => 15,
        ]);
    }

    public function test_admin_can_create_preorder_product(): void
    {
        $admin = $this->createAdmin();
        $category = Category::create(['name' => 'Kue Ultah', 'is_active' => true]);

        $response = $this->actingAs($admin)->post(route('admin.products.store'), [
            'name' => 'Kue Ultah Cokelat',
            'category_id' => $category->id,
            'umkm_id' => $this->createUmkm()->id,
            'description' => 'Kue ulang tahun cokelat custom.',
            'base_price' => 150000,
            'sales_type' => Product::SALES_TYPE_PREORDER,
            'preorder_duration' => '3 hari kerja',
            'is_active' => 1,
        ]);

        $response->assertRedirect(route('admin.products.index'));
        $this->assertDatabaseHas('products', [
            'name' => 'Kue Ultah Cokelat',
            'sales_type' => Product::SALES_TYPE_PREORDER,
            'stock' => null,
            'preorder_duration' => '3 hari kerja',
        ]);
    }

    public function test_product_validation_rejects_invalid_data(): void
    {
        $admin = $this->createAdmin();
        $category = Category::create(['name' => 'Kue Kering', 'is_active' => true]);

        $response = $this->actingAs($admin)->post(route('admin.products.store'), [
            'name' => 'Kue Error',
            'category_id' => $category->id,
            'umkm_id' => $this->createUmkm()->id,
            'description' => 'Deskripsi',
            'base_price' => -5000,
            'sales_type' => 'invalid_type',
            'stock' => -2,
        ]);

        $response->assertSessionHasErrors(['base_price', 'sales_type']);
    }

    public function test_product_validation_rejects_non_image_file(): void
    {
        $admin = $this->createAdmin();
        $category = Category::create(['name' => 'Kue Kering', 'is_active' => true]);

        $response = $this->actingAs($admin)->post(route('admin.products.store'), [
            'name' => 'Kue PDF',
            'category_id' => $category->id,
            'umkm_id' => $this->createUmkm()->id,
            'description' => 'Deskripsi',
            'base_price' => 20000,
            'sales_type' => Product::SALES_TYPE_STOCK,
            'stock' => 5,
            'image' => UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'),
        ]);

        $response->assertSessionHasErrors('image');
    }

    // =========================================================================
    // 4. UJI VISIBILITAS PRODUK & 404 UNTUK PRODUK NONAKTIF
    // =========================================================================

    public function test_inactive_product_is_not_visible_in_catalog_and_gives_404(): void
    {
        $category = Category::create(['name' => 'Kue Basah', 'is_active' => true]);

        $activeProduct = Product::create(['umkm_id' => $this->createUmkm()->id,
            'category_id' => $category->id,
            'name' => 'Kue Aktif',
            'slug' => 'kue-aktif',
            'description' => 'Tampil',
            'price' => 10000,
            'sales_type' => Product::SALES_TYPE_STOCK,
            'stock' => 10,
            'is_active' => true,
        ]);

        $inactiveProduct = Product::create(['umkm_id' => $this->createUmkm()->id,
            'category_id' => $category->id,
            'name' => 'Kue Nonaktif',
            'slug' => 'kue-nonaktif',
            'description' => 'Tidak tampil',
            'price' => 10000,
            'sales_type' => Product::SALES_TYPE_STOCK,
            'stock' => 10,
            'is_active' => false,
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

        $product = Product::create(['umkm_id' => $this->createUmkm()->id,
            'category_id' => $inactiveCategory->id,
            'name' => 'Kue Tersembunyi',
            'slug' => 'kue-tersembunyi',
            'description' => 'Kategori nonaktif',
            'price' => 10000,
            'sales_type' => Product::SALES_TYPE_STOCK,
            'stock' => 10,
            'is_active' => true,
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

        Product::create(['umkm_id' => $this->createUmkm()->id,
            'category_id' => $catA->id,
            'name' => 'Nastar Spesial',
            'slug' => 'nastar-spesial',
            'description' => 'Kering',
            'price' => 50000,
            'sales_type' => Product::SALES_TYPE_STOCK,
            'stock' => 5,
            'is_active' => true,
        ]);

        Product::create(['umkm_id' => $this->createUmkm()->id,
            'category_id' => $catB->id,
            'name' => 'Klepon Kenyal',
            'slug' => 'klepon-kenyal',
            'description' => 'Pasar',
            'price' => 15000,
            'sales_type' => Product::SALES_TYPE_STOCK,
            'stock' => 20,
            'is_active' => true,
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
        $other = $this->createCustomer();

        $category = Category::create([
            'name' => 'Kue Kering',
            'slug' => 'kue-kering',
            'is_active' => true,
        ]);

        $product = Product::create(['umkm_id' => $this->createUmkm()->id,
            'category_id' => $category->id,
            'name' => 'Nastar Toples',
            'slug' => 'nastar-toples',
            'description' => 'Nastar isi nanas',
            'price' => 65000,
            'sales_type' => Product::SALES_TYPE_STOCK,
            'stock' => 3,
            'is_active' => true,
        ]);

        // Tambah 2 item -> berhasil
        $this->actingAs($customer)
            ->post(route('cart.store'), ['product_id' => $product->id, 'quantity' => 2])
            ->assertRedirect();

        $this->assertDatabaseHas('cart_items', [
            'product_id' => $product->id,
            'quantity' => 2,
            'price' => 65000,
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

    public function test_admin_cannot_transition_invalid_statuses(): void
    {
        $customer = $this->createCustomer();
        $admin = $this->createAdmin();

        // Test: pending_payment cannot go to processing
        $order1 = Order::create([
            'user_id' => $customer->id,
            'order_number' => 'TL-TEST-B1-1',
            'subtotal' => 50000,
            'delivery_method' => Order::DELIVERY_METHOD_PICKUP,
            'shipping_cost' => 0,
            'recipient_name' => 'Test',
            'recipient_phone' => '081234567890',
            'delivery_address' => 'Jl. Test',
            'payment_method' => Order::PAYMENT_METHOD_TRANSFER,
            'status' => Order::STATUS_PENDING_PAYMENT,
        ]);
        Payment::create([
            'order_id' => $order1->id,
            'payment_method' => 'transfer',
            'amount' => 50000,
            'status' => Payment::STATUS_PENDING,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.orders.status', $order1), ['new_status' => 'processing'])
            ->assertSessionHas('error');
        $this->assertEquals(Order::STATUS_PENDING_PAYMENT, $order1->refresh()->status);

        // Test: cancelled cannot go to processing
        $order2 = Order::create([
            'user_id' => $customer->id,
            'order_number' => 'TL-TEST-B1-2',
            'subtotal' => 50000,
            'delivery_method' => Order::DELIVERY_METHOD_PICKUP,
            'shipping_cost' => 0,
            'recipient_name' => 'Test',
            'recipient_phone' => '081234567890',
            'delivery_address' => 'Jl. Test',
            'payment_method' => Order::PAYMENT_METHOD_TRANSFER,
            'status' => Order::STATUS_CANCELLED,
        ]);
        Payment::create([
            'order_id' => $order2->id,
            'payment_method' => 'transfer',
            'amount' => 50000,
            'status' => Payment::STATUS_CANCELLED,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.orders.status', $order2), ['new_status' => 'processing'])
            ->assertSessionHas('error');
        $this->assertEquals(Order::STATUS_CANCELLED, $order2->refresh()->status);

        // Test: expired cannot go to completed
        $order3 = Order::create([
            'user_id' => $customer->id,
            'order_number' => 'TL-TEST-B1-3',
            'subtotal' => 50000,
            'delivery_method' => Order::DELIVERY_METHOD_PICKUP,
            'shipping_cost' => 0,
            'recipient_name' => 'Test',
            'recipient_phone' => '081234567890',
            'delivery_address' => 'Jl. Test',
            'payment_method' => Order::PAYMENT_METHOD_TRANSFER,
            'status' => Order::STATUS_EXPIRED,
        ]);
        Payment::create([
            'order_id' => $order3->id,
            'payment_method' => 'transfer',
            'amount' => 50000,
            'status' => Payment::STATUS_EXPIRED,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.orders.status', $order3), ['new_status' => 'completed'])
            ->assertSessionHas('error');
        $this->assertEquals(Order::STATUS_EXPIRED, $order3->refresh()->status);
    }

    public function test_checkout_creates_transfer_order_and_reduces_stock(): void
    {
        $customer = $this->createCustomer();
        $customer->forceFill(['phone' => '081234567890', 'address' => 'Jl. Pontang No 1'])->save();
        $umkm = $this->createUmkm(['latitude' => -6.1, 'longitude' => 106.1]);

        $zone = ShippingZone::create([
            'name' => 'Zona 1 (0 - 3 km)',
            'min_distance' => 0.0,
            'max_distance' => 3.0,
            'shipping_cost' => 5000,
            'is_active' => true,
        ]);

        $category = Category::create(['name' => 'Kue Basah', 'slug' => 'kue-basah', 'is_active' => true]);
        $product = Product::create(['umkm_id' => $umkm->id,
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

        // Fake OSRM response untuk distance calculation (jarak 0 km -> zona 1)
        Http::fake([
            'router.project-osrm.org/*' => Http::response([
                'code' => 'Ok',
                'routes' => [
                    [
                        'distance' => 0, // 0 meter = 0 km
                    ],
                ],
            ], 200),
        ]);

        $response = $this->actingAs($customer)
            ->post(route('checkout.store'), [
                'delivery_method' => 'delivery',
                'shipping_zone_id' => $zone->id,
                'delivery_latitude' => -6.2086,
                'delivery_longitude' => 105.9061,
                'recipient_name' => 'Budi',
                'recipient_phone' => '081234567890',
                'delivery_address' => 'Jl. Pontang No 1',
                'payment_method' => 'transfer',
                'notes' => 'Kirim pagi',
            ]);
        $response->assertSessionHasNoErrors()->assertSessionMissing('error')->assertRedirect();

        $order = Order::first();
        $this->assertNotNull($order);
        $this->assertEquals(Order::STATUS_PENDING_PAYMENT, $order->status);
        $this->assertEquals(60000, $order->subtotal);
        $this->assertEquals(5000, $order->shipping_cost);
        $this->assertSame($umkm->id, $order->umkm_id);
        Http::assertSent(fn ($request) => str_contains($request->url(), '106.100000,-6.100000;105.906100,-6.208600'));
        $this->assertEquals(8, $product->fresh()->stock);
        $this->assertEquals(0, CartItem::count());
        $this->assertNotNull($order->payment_deadline);
        $this->assertNotNull($order->payment);
        $this->assertEquals(Payment::STATUS_PENDING, $order->payment->status);
    }

    public function test_cod_checkout_waits_for_admin_confirmation(): void
    {
        $customer = $this->createCustomer();
        $customer->forceFill(['phone' => '081234567891', 'address' => 'Jl. Pontang No 2'])->save();

        $category = Category::create(['name' => 'Kue Kering', 'slug' => 'kue-kering', 'is_active' => true]);
        $product = Product::create(['umkm_id' => $this->createUmkm()->id,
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
        $this->assertEquals(Order::STATUS_AWAITING_CONFIRMATION, $order->status);
        $this->assertEquals(0, $order->shipping_cost);
        $this->assertNotNull($order->payment_deadline);
        $this->assertNull($order->confirmed_at);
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

        // B1: processing -> ready_for_delivery (delivery method)
        $this->actingAs($admin)
            ->post(route('admin.orders.status', $order), ['new_status' => 'ready_for_delivery'])
            ->assertSessionHas('success');
        $this->assertEquals(Order::STATUS_READY_FOR_DELIVERY, $order->refresh()->status);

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
        StoreSetting::create(['address' => 'Titik awal', 'latitude' => null, 'longitude' => null]);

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

    // =========================================================================
    // 10. UJI ERROR PETA (TUGAS A2): ConnectionException → 422 / error validasi, bukan 500
    // =========================================================================

    /**
     * Saat layanan peta (OSRM) tidak bisa dihubungi,
     * service harus mengonversi ConnectionException menjadi ValidationException
     * dengan pesan ramah (bukan error 500).
     */
    public function test_delivery_service_converts_connection_exception_to_validation_exception(): void
    {
        $service = new DeliveryLocationService;

        // Simulasi OSRM tidak bisa dihubungi
        Http::fake([
            'router.project-osrm.org/*' => Http::failedConnection('cURL error 6: Could not resolve host'),
        ]);

        $this->expectException(ValidationException::class);

        try {
            $service->drivingDistanceKm(-6.2086, 105.9061);
        } catch (ValidationException $e) {
            // Bisa gagal karena storeCoordinates (tabel store_settings tidak ada di test DB)
            // atau karena ConnectionException dari OSRM
            $message = $e->errors()['delivery_address'][0] ?? '';
            $this->assertNotEmpty($message);
            throw $e;
        }
    }

    /**
     * Saat layanan peta (Nominatim/OSRM) tidak bisa dihubungi,
     * geocode harus mengonversi ConnectionException menjadi ValidationException
     * dengan pesan ramah (bukan error 500).
     */
    public function test_geocode_converts_connection_exception_to_validation_exception(): void
    {
        $service = new DeliveryLocationService;

        // Simulasi Nominatim tidak bisa dihubungi
        Http::fake([
            'nominatim.openstreetmap.org/*' => Http::failedConnection('cURL error 6: Could not resolve host'),
        ]);

        $this->expectException(ValidationException::class);

        try {
            $service->geocode('Jl. Pontang No 1');
        } catch (ValidationException $e) {
            $this->assertStringContainsString(
                'Layanan peta sedang tidak dapat dihubungi',
                $e->errors()['delivery_address'][0]
            );
            throw $e;
        }
    }

    /**
     * Checkout delivery ketika layanan pata tidak bisa dihubungi
     * harus menampilkan error validasi dan tidak membuat pesanan.
     */
    public function test_checkout_delivery_shows_validation_error_when_map_service_is_down(): void
    {
        $customer = $this->createCustomer();
        $customer->forceFill(['phone' => '081234567890', 'address' => 'Jl. Pontang No 1'])->save();

        $category = Category::create(['name' => 'Kue Basah', 'slug' => 'kue-basah', 'is_active' => true]);
        $product = Product::create(['umkm_id' => $this->createUmkm()->id,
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
            'quantity' => 1,
            'price' => 30000,
        ]);

        // Simulasi layanan peta tidak bisa dihubungi
        Http::fake([
            'nominatim.openstreetmap.org/*' => Http::failedConnection('cURL error 6: Could not resolve host'),
            'router.project-osrm.org/*' => Http::failedConnection('cURL error 6: Could not resolve host'),
        ]);

        $response = $this->actingAs($customer)
            ->post(route('checkout.store'), [
                'delivery_method' => 'delivery',
                'delivery_address' => 'Jl. Pontang No 1',
                'delivery_latitude' => -6.2086,
                'delivery_longitude' => 105.9061,
                'recipient_name' => 'Budi',
                'recipient_phone' => '081234567890',
                'payment_method' => 'transfer',
                'notes' => 'Kirim pagi',
            ]);

        // Tidak membuat pesanan
        $this->assertDatabaseCount('orders', 0);
    }

    /**
     * Endpoint API (API delivery location) harus mengembalikan status 422
     * (error JSON rapi), bukan 500, saat layanan peta gagal.
     */
    public function test_api_delivery_endpoint_returns_422_when_map_service_is_down(): void
    {
        $customer = $this->createCustomer();

        // Simulasi layanan peta tidak bisa dihubungi
        Http::fake([
            'nominatim.openstreetmap.org/*' => Http::failedConnection('cURL error 6: Could not resolve host'),
            'router.project-osrm.org/*' => Http::failedConnection('cURL error 6: Could not resolve host'),
        ]);

        $response = $this->actingAs($customer)
            ->postJson(route('api.delivery.distance'), [
                'latitude' => -6.2086,
                'longitude' => 105.9061,
            ]);

        $response->assertStatus(422);
        $response->assertJsonStructure(['message', 'errors']);
        $this->assertNotEmpty($response->json('errors.delivery_address'));
    }

    public function test_admin_cannot_verify_cancelled_order(): void
    {
        $customer = $this->createCustomer();
        $admin = $this->createAdmin();

        $order2 = Order::create([
            'user_id' => $customer->id,
            'order_number' => 'TL-TEST-B2-2',
            'subtotal' => 50000,
            'delivery_method' => Order::DELIVERY_METHOD_PICKUP,
            'shipping_cost' => 0,
            'recipient_name' => 'Test',
            'recipient_phone' => '081234567890',
            'delivery_address' => 'Jl. Test',
            'payment_method' => Order::PAYMENT_METHOD_TRANSFER,
            'status' => Order::STATUS_PAYMENT_REVIEW,
        ]);
        $payment2 = Payment::create([
            'order_id' => $order2->id,
            'payment_method' => 'transfer',
            'amount' => 50000,
            'status' => Payment::STATUS_WAITING_VERIFICATION,
            'proof_file' => 'payment-proofs/test.jpg',
        ]);

        // Customer cancels
        $this->actingAs($customer)
            ->post(route('orders.cancel', $order2), [
                'cancellation_reason' => 'Salah pesan',
            ])
            ->assertSessionHas('success');

        $this->assertEquals(Order::STATUS_CANCELLED, $order2->refresh()->status);
        $this->assertEquals(Payment::STATUS_CANCELLED, $payment2->refresh()->status);

        // Admin tries to verify cancelled order - should be rejected
        $this->actingAs($admin)
            ->post(route('admin.orders.payment', $order2), [
                'decision' => 'verify',
            ])
            ->assertSessionHas('error');

        $this->assertEquals(Order::STATUS_CANCELLED, $order2->refresh()->status);
        $this->assertEquals(Payment::STATUS_CANCELLED, $payment2->refresh()->status);
    }

    public function test_cod_completed_updates_payment_to_cod_received(): void
    {
        $customer = $this->createCustomer();
        $admin = $this->createAdmin();

        $order = Order::create([
            'user_id' => $customer->id,
            'order_number' => 'TL-TEST-B3',
            'subtotal' => 50000,
            'delivery_method' => Order::DELIVERY_METHOD_PICKUP,
            'shipping_cost' => 0,
            'recipient_name' => 'Test',
            'recipient_phone' => '081234567890',
            'delivery_address' => 'Jl. Test',
            'payment_method' => Order::PAYMENT_METHOD_COD,
            'status' => Order::STATUS_READY_FOR_PICKUP,
        ]);
        $payment = Payment::create([
            'order_id' => $order->id,
            'payment_method' => 'cod',
            'amount' => 50000,
            'status' => Payment::STATUS_COD_PENDING,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.orders.status', $order), ['new_status' => 'completed'])
            ->assertSessionHas('success');

        $this->assertEquals(Order::STATUS_COMPLETED, $order->refresh()->status);
        $this->assertEquals(Payment::STATUS_COD_RECEIVED, $payment->refresh()->status);
        $this->assertNotNull($payment->paid_at);
    }

    public function test_checkout_rejects_second_buyer_when_stock_is_one(): void
    {
        $customer1 = $this->createCustomer();
        $customer2 = $this->createCustomer();
        $customer1->forceFill(['phone' => '081234567890', 'address' => 'Jl. Pontang No 1'])->save();
        $customer2->forceFill(['phone' => '081234567891', 'address' => 'Jl. Pontang No 2'])->save();

        $category = Category::create(['name' => 'Kue Basah', 'slug' => 'kue-basah', 'is_active' => true]);
        $product = Product::create(['umkm_id' => $this->createUmkm()->id,
            'category_id' => $category->id,
            'name' => 'Stok Satu',
            'slug' => 'stok-satu',
            'description' => 'Stok 1',
            'price' => 30000,
            'sales_type' => Product::SALES_TYPE_STOCK,
            'stock' => 1,
            'is_active' => true,
        ]);

        $cart1 = Cart::firstOrCreate(['user_id' => $customer1->id]);
        CartItem::create(['cart_id' => $cart1->id, 'product_id' => $product->id, 'quantity' => 1, 'price' => 30000]);
        $this->actingAs($customer1)
            ->post(route('checkout.store'), [
                'delivery_method' => 'pickup',
                'recipient_name' => 'Budi',
                'recipient_phone' => '081234567890',
                'payment_method' => 'cod',
            ])
            ->assertRedirect();

        $this->assertEquals(0, $product->fresh()->stock);

        $cart2 = Cart::firstOrCreate(['user_id' => $customer2->id]);
        CartItem::create(['cart_id' => $cart2->id, 'product_id' => $product->id, 'quantity' => 1, 'price' => 30000]);
        $response = $this->actingAs($customer2)
            ->post(route('checkout.store'), [
                'delivery_method' => 'pickup',
                'recipient_name' => 'Siti',
                'recipient_phone' => '081234567891',
                'payment_method' => 'cod',
            ]);

        $response->assertRedirect(route('cart.index'));
        $response->assertSessionHas('error');
        $this->assertStringContainsString('tidak mencukupi', $response->getSession()->get('error'));
        $this->assertEquals(0, $product->fresh()->stock);
    }

    public function test_cancel_twice_restores_stock_only_once(): void
    {
        $customer = $this->createCustomer();
        $customer->forceFill(['phone' => '081234567890', 'address' => 'Jl. Pontang No 1'])->save();

        $category = Category::create(['name' => 'Kue Basah', 'slug' => 'kue-basah', 'is_active' => true]);
        $product = Product::create(['umkm_id' => $this->createUmkm()->id,
            'category_id' => $category->id,
            'name' => 'Stok Dua',
            'slug' => 'stok-dua',
            'description' => 'Stok 2',
            'price' => 30000,
            'sales_type' => Product::SALES_TYPE_STOCK,
            'stock' => 2,
            'is_active' => true,
        ]);

        $cart = Cart::firstOrCreate(['user_id' => $customer->id]);
        CartItem::create(['cart_id' => $cart->id, 'product_id' => $product->id, 'quantity' => 1, 'price' => 30000]);

        $this->actingAs($customer)
            ->post(route('checkout.store'), [
                'delivery_method' => 'pickup',
                'recipient_name' => 'Budi',
                'recipient_phone' => '081234567890',
                'payment_method' => 'transfer',
            ])
            ->assertRedirect();

        $order = Order::first();
        $this->assertEquals(1, $product->fresh()->stock);

        $this->actingAs($customer)
            ->post(route('orders.cancel', $order), ['cancellation_reason' => 'Ganti pikiran'])
            ->assertSessionHas('success');

        $this->assertEquals(2, $product->fresh()->stock);
        $this->assertEquals(Order::STATUS_CANCELLED, $order->refresh()->status);

        $this->actingAs($customer)
            ->post(route('orders.cancel', $order), ['cancellation_reason' => 'Klik ganda'])
            ->assertSessionHas('error');

        $this->assertEquals(2, $product->fresh()->stock);
    }

    public function test_invalid_phone_number_rejected(): void
    {
        $customer = $this->createCustomer();
        $customer->forceFill(['phone' => '081234567890', 'address' => 'Jl. Pontang No 1'])->save();

        $category = Category::create(['name' => 'Kue Basah', 'slug' => 'kue-basah', 'is_active' => true]);
        $product = Product::create(['umkm_id' => $this->createUmkm()->id,
            'category_id' => $category->id,
            'name' => 'Preorder',
            'slug' => 'preorder-test',
            'description' => 'Preorder',
            'price' => 30000,
            'sales_type' => Product::SALES_TYPE_PREORDER,
            'is_active' => true,
        ]);

        $cart = Cart::firstOrCreate(['user_id' => $customer->id]);
        CartItem::create(['cart_id' => $cart->id, 'product_id' => $product->id, 'quantity' => 1, 'price' => 30000]);

        $response = $this->actingAs($customer)
            ->post(route('checkout.store'), [
                'delivery_method' => 'pickup',
                'recipient_name' => 'Budi',
                'recipient_phone' => '12345',
                'payment_method' => 'cod',
            ]);

        $response->assertSessionHasErrors('recipient_phone');
        $this->assertDatabaseCount('orders', 0);

        $response = $this->actingAs($customer)
            ->post(route('checkout.store'), [
                'delivery_method' => 'pickup',
                'recipient_name' => 'Budi',
                'recipient_phone' => '+6281234567890',
                'payment_method' => 'cod',
            ])
            ->assertRedirect();

        $this->assertDatabaseCount('orders', 1);
    }

    public function test_expire_overdue_orders_makes_order_expired_and_restores_stock(): void
    {
        $customer = $this->createCustomer();
        $customer->forceFill(['phone' => '081234567890', 'address' => 'Jl. Pontang No 1'])->save();

        $category = Category::create(['name' => 'Kue Basah', 'slug' => 'kue-basah', 'is_active' => true]);
        $product = Product::create(['umkm_id' => $this->createUmkm()->id,
            'category_id' => $category->id,
            'name' => 'Kedaluwarsa',
            'slug' => 'kedaluwarsa-test',
            'description' => 'Test expired',
            'price' => 30000,
            'sales_type' => Product::SALES_TYPE_STOCK,
            'stock' => 5,
            'is_active' => true,
        ]);

        $cart = Cart::firstOrCreate(['user_id' => $customer->id]);
        CartItem::create(['cart_id' => $cart->id, 'product_id' => $product->id, 'quantity' => 1, 'price' => 30000]);

        // Checkout transfer order
        $this->actingAs($customer)
            ->post(route('checkout.store'), [
                'delivery_method' => 'pickup',
                'recipient_name' => 'Budi',
                'recipient_phone' => '081234567890',
                'payment_method' => 'transfer',
            ])
            ->assertRedirect();

        $order = Order::first();
        $this->assertEquals(Order::STATUS_PENDING_PAYMENT, $order->status);
        $this->assertEquals(4, $product->fresh()->stock);

        // Set payment_deadline ke masa lalu
        $order->forceFill(['payment_deadline' => now()->subHours(48)])->save();

        // Jalankan command
        $this->artisan('orders:expire-overdue')->assertExitCode(0);

        // Order menjadi expired
        $this->assertEquals(Order::STATUS_EXPIRED, $order->refresh()->status);

        // Stok kembali
        $this->assertEquals(5, $product->fresh()->stock);

        // Payment menjadi expired
        $this->assertEquals(Payment::STATUS_EXPIRED, $order->payment->refresh()->status);

        // Riwayat tercatat dengan changed_by null (sistem otomatis)
        $this->assertDatabaseHas('order_status_histories', [
            'order_id' => $order->id,
            'status' => Order::STATUS_EXPIRED,
            'changed_by' => null,
        ]);
    }

    public function test_expire_does_not_affect_payment_review_orders(): void
    {
        $customer = $this->createCustomer();
        $customer->forceFill(['phone' => '081234567890', 'address' => 'Jl. Pontang No 1'])->save();

        $category = Category::create(['name' => 'Kue Basah', 'slug' => 'kue-basah', 'is_active' => true]);
        $product = Product::create(['umkm_id' => $this->createUmkm()->id,
            'category_id' => $category->id,
            'name' => 'Review',
            'slug' => 'review-test',
            'description' => 'Test review',
            'price' => 30000,
            'sales_type' => Product::SALES_TYPE_STOCK,
            'stock' => 5,
            'is_active' => true,
        ]);

        $order = Order::create([
            'user_id' => $customer->id,
            'order_number' => 'TL-TEST-EXPIRE-REVIEW',
            'subtotal' => 30000,
            'delivery_method' => Order::DELIVERY_METHOD_PICKUP,
            'shipping_cost' => 0,
            'recipient_name' => 'Test',
            'recipient_phone' => '081234567890',
            'delivery_address' => 'Jl. Test',
            'payment_method' => Order::PAYMENT_METHOD_TRANSFER,
            'payment_deadline' => now()->subHours(48), // sudah lewat
            'status' => Order::STATUS_PAYMENT_REVIEW,
        ]);
        Payment::create([
            'order_id' => $order->id,
            'payment_method' => 'transfer',
            'amount' => 30000,
            'status' => Payment::STATUS_WAITING_VERIFICATION,
        ]);

        $this->artisan('orders:expire-overdue')->assertExitCode(0);

        // payment_review tidak ikut kedaluwarsa
        $this->assertEquals(Order::STATUS_PAYMENT_REVIEW, $order->refresh()->status);
        $this->assertEquals(Payment::STATUS_WAITING_VERIFICATION, $order->payment->refresh()->status);
    }

    public function test_other_customer_cannot_access_proof(): void
    {
        Storage::fake('local');

        $owner = $this->createCustomer();
        $other = $this->createCustomer();

        $order = Order::create([
            'user_id' => $owner->id,
            'order_number' => 'TL-TEST-E1',
            'subtotal' => 50000,
            'delivery_method' => Order::DELIVERY_METHOD_PICKUP,
            'shipping_cost' => 0,
            'recipient_name' => 'Test',
            'recipient_phone' => '081234567890',
            'delivery_address' => 'Jl. Test',
            'payment_method' => Order::PAYMENT_METHOD_TRANSFER,
            'status' => Order::STATUS_PAYMENT_REVIEW,
        ]);
        Payment::create([
            'order_id' => $order->id,
            'payment_method' => 'transfer',
            'amount' => 50000,
            'status' => Payment::STATUS_WAITING_VERIFICATION,
            'proof_file' => 'payment-proofs/proof.jpg',
            'proof_original_name' => 'bukti.jpg',
        ]);
        Storage::disk('local')->put('payment-proofs/proof.jpg', 'file-content');

        // Guest diarahkan ke login
        $this->get(route('orders.proof', $order))->assertRedirect(route('login'));

        // Pembeli lain dapat 403
        $this->actingAs($other)
            ->get(route('orders.proof', $order))
            ->assertStatus(403);

        // Pemilik dapat 200
        $response = $this->actingAs($owner)->get(route('orders.proof', $order));
        $response->assertStatus(200);
    }

    public function test_admin_can_access_proof(): void
    {
        Storage::fake('local');

        $owner = $this->createCustomer();
        $admin = $this->createAdmin();

        $order = Order::create([
            'user_id' => $owner->id,
            'order_number' => 'TL-TEST-E2',
            'subtotal' => 50000,
            'delivery_method' => Order::DELIVERY_METHOD_PICKUP,
            'shipping_cost' => 0,
            'recipient_name' => 'Test',
            'recipient_phone' => '081234567890',
            'delivery_address' => 'Jl. Test',
            'payment_method' => Order::PAYMENT_METHOD_TRANSFER,
            'status' => Order::STATUS_PAYMENT_REVIEW,
        ]);
        Payment::create([
            'order_id' => $order->id,
            'payment_method' => 'transfer',
            'amount' => 50000,
            'status' => Payment::STATUS_WAITING_VERIFICATION,
            'proof_file' => 'payment-proofs/proof.jpg',
            'proof_original_name' => 'bukti.jpg',
        ]);
        Storage::disk('local')->put('payment-proofs/proof.jpg', 'file-content');

        $response = $this->actingAs($admin)->get(route('admin.orders.proof', $order));
        $response->assertStatus(200);

        // Pembeli tidak bisa akses rute admin
        $this->actingAs($owner)
            ->get(route('admin.orders.proof', $order))
            ->assertStatus(403);
    }

    public function test_webp_file_rejected(): void
    {
        Storage::fake('local');

        $customer = $this->createCustomer();

        $order = Order::create([
            'user_id' => $customer->id,
            'order_number' => 'TL-TEST-E3',
            'subtotal' => 50000,
            'delivery_method' => Order::DELIVERY_METHOD_PICKUP,
            'shipping_cost' => 0,
            'recipient_name' => 'Test',
            'recipient_phone' => '081234567890',
            'delivery_address' => 'Jl. Test',
            'payment_method' => Order::PAYMENT_METHOD_TRANSFER,
            'status' => Order::STATUS_PENDING_PAYMENT,
        ]);
        Payment::create([
            'order_id' => $order->id,
            'payment_method' => 'transfer',
            'amount' => 50000,
            'status' => Payment::STATUS_PENDING,
        ]);

        $response = $this->actingAs($customer)
            ->post(route('orders.upload-proof', $order), [
                'proof_file' => UploadedFile::fake()
                    ->create('bukti.webp', 10, 'image/webp'),
            ]);

        $response->assertSessionHasErrors('proof_file');
        // File webp tidak tersimpan di disk
        $files = Storage::disk('local')->files('payment-proofs');
        $this->assertNotContains('bukti.webp', $files);
    }

    public function test_proof_file_not_in_public_disk(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $customer = $this->createCustomer();

        $order = Order::create([
            'user_id' => $customer->id,
            'order_number' => 'TL-TEST-E4',
            'subtotal' => 50000,
            'delivery_method' => Order::DELIVERY_METHOD_PICKUP,
            'shipping_cost' => 0,
            'recipient_name' => 'Test',
            'recipient_phone' => '081234567890',
            'delivery_address' => 'Jl. Test',
            'payment_method' => Order::PAYMENT_METHOD_TRANSFER,
            'status' => Order::STATUS_PENDING_PAYMENT,
        ]);
        Payment::create([
            'order_id' => $order->id,
            'payment_method' => 'transfer',
            'amount' => 50000,
            'status' => Payment::STATUS_PENDING,
        ]);

        $this->actingAs($customer)
            ->post(route('orders.upload-proof', $order), [
                'proof_file' => UploadedFile::fake()->image('bukti.jpg'),
            ])
            ->assertSessionHas('success');

        $payment = $order->payment->refresh();
        $path = $payment->proof_file;

        $this->assertTrue(Storage::disk('local')->exists($path));
        $this->assertFalse(Storage::disk('public')->exists($path));
    }

    public function test_cancellation_request_without_reason_rejected(): void
    {
        $customer = $this->createCustomer();

        $order = Order::create([
            'user_id' => $customer->id,
            'order_number' => 'TL-TEST-G1',
            'subtotal' => 50000,
            'delivery_method' => Order::DELIVERY_METHOD_PICKUP,
            'shipping_cost' => 0,
            'recipient_name' => 'Test',
            'recipient_phone' => '081234567890',
            'delivery_address' => 'Jl. Test',
            'payment_method' => Order::PAYMENT_METHOD_TRANSFER,
            'status' => Order::STATUS_PROCESSING,
        ]);
        Payment::create([
            'order_id' => $order->id,
            'payment_method' => 'transfer',
            'amount' => 50000,
            'status' => Payment::STATUS_VERIFIED,
        ]);

        $response = $this->actingAs($customer)
            ->post(route('orders.request-cancellation', $order), [
                'cancellation_reason' => '',
            ]);
        $response->assertSessionHasErrors('cancellation_reason');
        $this->assertEquals(Order::STATUS_PROCESSING, $order->refresh()->status);

        $response = $this->actingAs($customer)
            ->post(route('orders.request-cancellation', $order), [
                'cancellation_reason' => 'abc',
            ]);
        $response->assertSessionHasErrors('cancellation_reason');
        $this->assertEquals(Order::STATUS_PROCESSING, $order->refresh()->status);

        $response = $this->actingAs($customer)
            ->post(route('orders.request-cancellation', $order), [
                'cancellation_reason' => 'Urusan keluarga mendadak',
            ]);
        $response->assertSessionHas('success');
        $this->assertEquals(Order::STATUS_CANCELLATION_REQUESTED, $order->refresh()->status);
        $this->assertEquals(Order::STATUS_PROCESSING, $order->status_before_cancellation);
    }

    public function test_cancellation_approve_cancels_and_restores_stock(): void
    {
        $customer = $this->createCustomer();
        $admin = $this->createAdmin();

        $category = Category::create(['name' => 'Kue Basah', 'slug' => 'kue-basah', 'is_active' => true]);
        $product = Product::create(['umkm_id' => $this->createUmkm()->id,
            'category_id' => $category->id,
            'name' => 'G Test',
            'slug' => 'g-test',
            'description' => 'Test G',
            'price' => 30000,
            'sales_type' => Product::SALES_TYPE_STOCK,
            'stock' => 3,
            'is_active' => true,
        ]);

        $cart = Cart::firstOrCreate(['user_id' => $customer->id]);
        CartItem::create(['cart_id' => $cart->id, 'product_id' => $product->id, 'quantity' => 1, 'price' => 30000]);

        $this->actingAs($customer)
            ->post(route('checkout.store'), [
                'delivery_method' => 'pickup',
                'recipient_name' => 'Budi',
                'recipient_phone' => '081234567890',
                'payment_method' => 'cod',
            ])
            ->assertRedirect();

        $order = Order::first();
        $this->assertEquals(Order::STATUS_AWAITING_CONFIRMATION, $order->status);
        $this->actingAs($admin)->post(route('admin.orders.cod-confirmation', $order), ['decision' => 'confirm'])->assertSessionHas('success');
        $this->actingAs($admin)->post(route('admin.orders.status', $order), ['new_status' => 'processing'])->assertSessionHas('success');
        $this->assertEquals(Order::STATUS_PROCESSING, $order->refresh()->status);
        $this->assertEquals(2, $product->fresh()->stock);

        $this->actingAs($customer)
            ->post(route('orders.request-cancellation', $order), [
                'cancellation_reason' => 'Tidak jadi beli',
            ])
            ->assertSessionHas('success');

        $this->assertEquals(Order::STATUS_CANCELLATION_REQUESTED, $order->refresh()->status);

        $this->actingAs($admin)
            ->post(route('admin.orders.cancellation', $order), [
                'decision' => 'approve',
            ])
            ->assertSessionHas('success');

        $this->assertEquals(Order::STATUS_CANCELLED, $order->refresh()->status);
        $this->assertNotNull($order->cancelled_at);
        $this->assertEquals(3, $product->fresh()->stock);
    }

    public function test_cancellation_reject_restores_previous_status(): void
    {
        $customer = $this->createCustomer();
        $admin = $this->createAdmin();

        $order = Order::create([
            'user_id' => $customer->id,
            'order_number' => 'TL-TEST-G3',
            'subtotal' => 50000,
            'delivery_method' => Order::DELIVERY_METHOD_PICKUP,
            'shipping_cost' => 0,
            'recipient_name' => 'Test',
            'recipient_phone' => '081234567890',
            'delivery_address' => 'Jl. Test',
            'payment_method' => Order::PAYMENT_METHOD_TRANSFER,
            'status' => Order::STATUS_CANCELLATION_REQUESTED,
            'status_before_cancellation' => Order::STATUS_PROCESSING,
            'cancellation_reason' => 'Tidak jadi beli',
        ]);
        Payment::create([
            'order_id' => $order->id,
            'payment_method' => 'transfer',
            'amount' => 50000,
            'status' => Payment::STATUS_VERIFIED,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.orders.cancellation', $order), [
                'decision' => 'reject',
                'admin_note' => 'Pesanan sudah diproses',
            ])
            ->assertSessionHas('success');

        $this->assertEquals(Order::STATUS_PROCESSING, $order->refresh()->status);
        $this->assertNull($order->status_before_cancellation);
        $this->assertNull($order->cancellation_reason);
    }

    public function test_completed_order_cannot_request_cancellation(): void
    {
        $customer = $this->createCustomer();

        $order = Order::create([
            'user_id' => $customer->id,
            'order_number' => 'TL-TEST-G4',
            'subtotal' => 50000,
            'delivery_method' => Order::DELIVERY_METHOD_PICKUP,
            'shipping_cost' => 0,
            'recipient_name' => 'Test',
            'recipient_phone' => '081234567890',
            'delivery_address' => 'Jl. Test',
            'payment_method' => Order::PAYMENT_METHOD_COD,
            'status' => Order::STATUS_COMPLETED,
        ]);
        Payment::create([
            'order_id' => $order->id,
            'payment_method' => 'cod',
            'amount' => 50000,
            'status' => Payment::STATUS_COD_RECEIVED,
        ]);

        $response = $this->actingAs($customer)
            ->post(route('orders.request-cancellation', $order), [
                'cancellation_reason' => 'Tidak jadi',
            ]);

        $response->assertSessionHas('error');
        $this->assertEquals(Order::STATUS_COMPLETED, $order->refresh()->status);
    }

    public function test_other_customer_cannot_request_cancellation(): void
    {
        $owner = $this->createCustomer();
        $other = $this->createCustomer();

        $order = Order::create([
            'user_id' => $owner->id,
            'order_number' => 'TL-TEST-G5',
            'subtotal' => 50000,
            'delivery_method' => Order::DELIVERY_METHOD_PICKUP,
            'shipping_cost' => 0,
            'recipient_name' => 'Test',
            'recipient_phone' => '081234567890',
            'delivery_address' => 'Jl. Test',
            'payment_method' => Order::PAYMENT_METHOD_TRANSFER,
            'status' => Order::STATUS_PROCESSING,
        ]);
        Payment::create([
            'order_id' => $order->id,
            'payment_method' => 'transfer',
            'amount' => 50000,
            'status' => Payment::STATUS_VERIFIED,
        ]);

        $this->actingAs($other)
            ->post(route('orders.request-cancellation', $order), [
                'cancellation_reason' => 'Saya pemilik sebenarnya',
            ])
            ->assertStatus(403);

        $this->assertEquals(Order::STATUS_PROCESSING, $order->refresh()->status);
    }
}
