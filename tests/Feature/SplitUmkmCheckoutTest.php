<?php

namespace Tests\Feature;

use App\Models\{Cart, CartItem, Order, OrderItem, Payment, Product, ShippingZone, StoreSetting, Umkm, User};
use App\Services\DeliveryLocationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{DB, Http};
use Illuminate\Support\Str;
use Tests\TestCase;

class SplitUmkmCheckoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
    }

    private function cart(array $products, int $quantity = 2): User
    {
        $buyer = User::factory()->create();
        $cart = Cart::create(['user_id' => $buyer->id]);
        // Sengaja masukkan produk dalam urutan terbalik dari ID produk.
        foreach (array_reverse($products) as $product) {
            CartItem::create(['cart_id' => $cart->id, 'product_id' => $product->id, 'quantity' => $quantity, 'price' => 1]);
        }
        $this->actingAs($buyer);

        return $buyer;
    }

    private function payload(array $overrides = []): array
    {
        return array_replace(['delivery_method' => 'pickup', 'recipient_name' => 'Ibu Pembeli',
            'recipient_phone' => '081234567890', 'payment_method' => 'transfer',
            'delivery_address' => 'Alamat pembeli', 'delivery_latitude' => -6.15, 'delivery_longitude' => 106.15], $overrides);
    }

    private function zone(int $max = 5, int $cost = 5000): ShippingZone
    {
        return ShippingZone::create(['name' => 'Zona dekat', 'min_distance' => 0, 'max_distance' => $max, 'shipping_cost' => $cost, 'is_active' => true]);
    }

    private function assertNothingChanged(array $products): void
    {
        foreach (['orders', 'order_items', 'payments', 'order_status_histories'] as $table) {
            $this->assertDatabaseCount($table, 0);
        }
        foreach ($products as $product) {
            $this->assertSame(10, $product->fresh()->stock);
        }
        $this->assertDatabaseCount('cart_items', count($products));
    }

    public function test_one_umkm_makes_one_order_with_current_price_snapshots_and_pickup_address(): void
    {
        $umkm = Umkm::factory()->create(['name' => 'Dapur Satu', 'address' => 'Jalan Usaha Satu']);
        $products = Product::factory()->count(2)->create(['umkm_id' => $umkm->id])->all();
        $buyer = $this->cart($products);
        $this->post(route('checkout.store'), $this->payload())->assertRedirect(route('orders.show', 1));
        $this->assertDatabaseCount('orders', 1);
        $order = Order::with('items')->firstOrFail();
        $this->assertSame($umkm->id, $order->umkm_id);
        $this->assertSame($buyer->id, $order->user_id);
        $this->assertSame(88000, $order->subtotal);
        $this->assertSame(0, $order->shipping_cost);
        $this->assertNull($order->distance);
        $this->assertNull($order->shipping_zone_id);
        $this->assertSame('Ambil di Dapur Satu - Jalan Usaha Satu', $order->delivery_address);
        foreach ($order->items as $item) {
            $this->assertSame(20000, $item->base_price);
            $this->assertSame(22000, $item->price);
            $this->assertSame(44000, $item->subtotal);
        }
        $products[0]->update(['base_price' => 90000, 'price' => 99000]);
        $this->assertSame(20000, OrderItem::where('product_id', $products[0]->id)->firstOrFail()->base_price);
        Http::assertNothingSent();
    }

    public function test_two_umkms_make_independent_transfer_orders_and_empty_cart(): void
    {
        $this->assertSplitOrders('transfer');
    }

    public function test_two_umkms_make_independent_cod_orders_and_deadlines(): void
    {
        $this->assertSplitOrders('cod');
    }

    public function test_delivery_uses_each_umkm_origin_and_ignores_client_shipping_values(): void
    {
        $near = $this->zone();
        $far = ShippingZone::create(['name' => 'Zona jauh', 'min_distance' => 5.1, 'max_distance' => 15, 'shipping_cost' => 15000, 'is_active' => true]);
        $one = Product::factory()->create(['umkm_id' => Umkm::factory()->create(['latitude' => -6.1, 'longitude' => 106.1])->id]);
        $two = Product::factory()->create(['umkm_id' => Umkm::factory()->create(['latitude' => -6.2, 'longitude' => 106.2])->id]);
        StoreSetting::firstOrFail()->update(['latitude' => -7, 'longitude' => 107]);
        Http::fake(fn ($request) => Http::response(['code' => 'Ok', 'routes' => [['distance' => str_contains($request->url(), '106.100000,-6.100000;') ? 2000 : 10000]]]));
        $this->cart([$one, $two]);
        $this->post(route('checkout.store'), $this->payload(['delivery_method' => 'delivery', 'shipping_zone_id' => 999999, 'shipping_cost' => 0, 'distance' => 0]))->assertRedirect(route('orders.index'));
        $first = Order::where('umkm_id', $one->umkm_id)->firstOrFail();
        $second = Order::where('umkm_id', $two->umkm_id)->firstOrFail();
        $this->assertSame($near->id, $first->shipping_zone_id);
        $this->assertSame(5000, $first->shipping_cost);
        $this->assertSame('2.0', $first->distance);
        $this->assertSame($far->id, $second->shipping_zone_id);
        $this->assertSame(15000, $second->shipping_cost);
        $this->assertSame('10.0', $second->distance);
        $this->assertSame(49000, $first->payment->amount);
        $this->assertSame(59000, $second->payment->amount);
        Http::assertSentCount(2);
        foreach (['106.100000,-6.100000;', '106.200000,-6.200000;'] as $origin) {
            Http::assertSent(fn ($request) => str_contains($request->url(), $origin.'106.150000,-6.150000'));
        }
        Http::assertNotSent(fn ($request) => str_contains($request->url(), '107.000000,-7.000000;'));
    }

    public function test_out_of_zone_umkm_rolls_back_every_order_stock_and_payment(): void
    {
        $this->zone();
        $products = Product::factory()->count(2)->create()->all();
        // Kelompok pertama berhasil dibuat, kelompok kedua gagal dan harus membatalkan semuanya.
        Http::fakeSequence()->push(['code' => 'Ok', 'routes' => [['distance' => 2000]]])->push(['code' => 'Ok', 'routes' => [['distance' => 100000]]]);
        $this->cart($products);
        $this->post(route('checkout.store'), $this->payload(['delivery_method' => 'delivery']))->assertRedirect(route('cart.index'))
            ->assertSessionHas('error', fn ($message) => (str_contains($message, $products[0]->umkm->name) || str_contains($message, $products[1]->umkm->name)) && str_contains($message, 'di luar area'));
        $this->assertNothingChanged($products);
    }

    public function test_map_failure_mentions_umkm_and_rolls_back_everything(): void
    {
        $this->zone();
        $products = Product::factory()->count(2)->create()->all();
        Http::fake(fn () => Http::response(['code' => 'NoRoute'], 200));
        $this->cart($products);
        $this->post(route('checkout.store'), $this->payload(['delivery_method' => 'delivery']))->assertRedirect(route('cart.index'))
            ->assertSessionHas('error', fn ($message) => (str_contains($message, $products[0]->umkm->name) || str_contains($message, $products[1]->umkm->name)) && str_contains($message, 'Rute jalan'));
        $this->assertNothingChanged($products);
    }

    public function test_missing_umkm_coordinates_are_rejected_but_pickup_still_works(): void
    {
        $product = Product::factory()->create();
        // Kolom DB tidak nullable: simulasikan data legacy tidak lengkap di batas layanan.
        $this->partialMock(DeliveryLocationService::class, function ($mock) use ($product) {
            $mock->shouldReceive('umkmCoordinates')->once()->andReturnUsing(function ($umkm) {
                $umkm->latitude = null;
                return (new DeliveryLocationService)->umkmCoordinates($umkm);
            });
        });
        $this->cart([$product]);
        $this->post(route('checkout.store'), $this->payload(['delivery_method' => 'delivery']))->assertRedirect(route('cart.index'))
            ->assertSessionHas('error', fn ($message) => str_contains($message, $product->umkm->name) && str_contains($message, 'belum lengkap'));
        $this->assertNothingChanged([$product]);
        $this->post(route('checkout.store'), $this->payload())->assertSessionHas('success');
        Http::assertNothingSent();
    }

    public function test_unpurchasable_products_and_stock_shortage_do_not_create_partial_orders(): void
    {
        $products = Product::factory()->count(2)->create()->all();
        $this->cart($products);
        $products[0]->umkm->update(['is_active' => false]);
        $this->post(route('checkout.store'), $this->payload())->assertSessionHas('error');
        $this->assertNothingChanged($products);
        $products[0]->umkm->update(['is_active' => true]);
        $products[0]->update(['umkm_id' => null]);
        $this->post(route('checkout.store'), $this->payload())->assertSessionHas('error');
        $this->assertNothingChanged($products);
        $products[0]->update(['umkm_id' => $products[1]->umkm_id, 'stock' => 1]);
        $this->post(route('checkout.store'), $this->payload())->assertSessionHas('error', 'Stok '.$products[0]->name.' tidak mencukupi.');
        $this->assertDatabaseCount('orders', 0);
        $this->assertSame(10, $products[1]->fresh()->stock);
    }

    public function test_distance_api_returns_server_zone_and_keeps_store_fallback(): void
    {
        $zone = $this->zone();
        Http::fakeSequence()->push(['code' => 'Ok', 'routes' => [['distance' => 2000]]])
            ->push(['code' => 'Ok', 'routes' => [['distance' => 2000]]])
            ->push(['code' => 'Ok', 'routes' => [['distance' => 100000]]]);
        $umkm = Umkm::factory()->create(['latitude' => -6.2, 'longitude' => 106.2]);
        $this->actingAs(User::factory()->create());
        $this->postJson(route('api.delivery.distance'), ['latitude' => -6.15, 'longitude' => 106.15, 'umkm_id' => $umkm->id])
            ->assertOk()->assertJsonPath('distance_km', 2)->assertJsonPath('zone.id', $zone->id)->assertJsonPath('zone.shipping_cost', 5000);
        Http::assertSent(fn ($request) => str_contains($request->url(), '106.200000,-6.200000;'));
        $this->postJson(route('api.delivery.distance'), ['latitude' => -6.15, 'longitude' => 106.15, 'umkm_id' => 99999])->assertUnprocessable()->assertJsonValidationErrors('umkm_id');
        StoreSetting::firstOrFail()->update(['latitude' => -7, 'longitude' => 107]);
        config(['topleslokal.store_settings_from_database' => true]);
        $this->postJson(route('api.delivery.distance'), ['latitude' => -6.15, 'longitude' => 106.15])->assertOk();
        Http::assertSent(fn ($request) => str_contains($request->url(), '107.000000,-7.000000;'));
        $this->postJson(route('api.delivery.distance'), ['latitude' => -6.15, 'longitude' => 106.15, 'umkm_id' => $umkm->id])->assertOk()->assertJsonPath('zone', null);
    }

    public function test_address_search_can_skip_store_distance_for_per_umkm_checkout(): void
    {
        config(['topleslokal.store_settings_from_database' => false, 'topleslokal.store_latitude' => null, 'topleslokal.store_longitude' => null]);
        Http::fake(['nominatim.openstreetmap.org/*' => Http::response([['lat' => '-6.15', 'lon' => '106.15', 'display_name' => 'Pontang, Serang', 'address' => []]])]);
        $this->actingAs(User::factory()->create())->postJson(route('api.delivery.locate'), ['address' => 'Pontang', 'coordinates_only' => true])
            ->assertOk()->assertJsonPath('latitude', -6.15)->assertJsonPath('distance_km', null);
        Http::assertSentCount(1);
    }

    public function test_cart_checkout_and_order_views_group_umkm_without_bank_leakage(): void
    {
        $one = Product::factory()->create(['umkm_id' => Umkm::factory()->create(['name' => 'Dapur Aman', 'bank_name' => 'Bank Rahasia XYZ', 'account_number' => '9988776655443322'])->id]);
        $two = Product::factory()->create();
        $buyer = $this->cart([$one, $two]);
        foreach (['cart.index', 'checkout.index'] as $route) {
            $this->get(route($route))->assertOk()->assertSee('Dari Dapur Aman - Pontang')->assertSee($two->umkm->name)
                ->assertDontSee('Bank Rahasia XYZ')->assertDontSee('9988776655443322');
        }
        $this->get(route('checkout.index'))->assertDontSee('name="shipping_zone_id"', false)->assertSee('Ringkasan per UMKM')->assertSee('Ambil di UMKM yang bersangkutan');
        $this->post(route('checkout.store'), $this->payload())->assertSessionHas('success');
        $order = Order::where('umkm_id', $one->umkm_id)->firstOrFail();
        $this->get(route('orders.index'))->assertSee('Dari Dapur Aman - Pontang');
        $this->get(route('orders.show', $order))->assertOk()->assertSee('Dari Dapur Aman - Pontang')->assertSee($order->delivery_address)->assertDontSee('Bank Rahasia XYZ');
        $this->actingAs(User::factory()->create())->get(route('orders.show', $order))->assertForbidden();
        $this->get(route('orders.index'))->assertDontSee($order->order_number);
        $this->actingAs(User::factory()->create(['role' => User::ROLE_ADMIN]));
        $this->get(route('admin.orders.index'))->assertOk()->assertSee('Dapur Aman');
        $this->get(route('admin.orders.index', ['umkm_id' => $one->umkm_id]))->assertSee($order->order_number)->assertDontSee(Order::where('umkm_id', $two->umkm_id)->firstOrFail()->order_number);
        $this->get(route('admin.orders.show', $order))->assertOk()->assertSee('UMKM: Dapur Aman')->assertSee($one->umkm->whatsapp)->assertSee($one->umkm->address)->assertSee('Harga UMKM: Rp20.000')->assertSee('Total bagian UMKM: Rp40.000')->assertDontSee('Bank Rahasia XYZ');
    }

    public function test_order_number_collision_between_groups_retries_whole_transaction(): void
    {
        $products = Product::factory()->count(2)->create()->all();
        $this->cart($products);
        $lockedIds = [];
        DB::listen(function ($query) use (&$lockedIds) {
            if (str_starts_with(strtolower($query->sql), 'select') && str_contains($query->sql, 'from "products"') && str_contains($query->sql, 'exists')) {
                $lockedIds[] = (int) end($query->bindings);
            }
        });
        $sequence = ['AAAA', 'AAAA', 'BBBB', 'CCCC'];
        Str::createRandomStringsUsing(function ($length) use (&$sequence) {
            return $length === 4 ? array_shift($sequence) : substr(bin2hex(random_bytes($length)), 0, $length);
        });
        try {
            $this->post(route('checkout.store'), $this->payload())->assertRedirect(route('orders.index'));
        } finally {
            Str::createRandomStringsNormally();
        }
        $this->assertSame([$products[0]->id, $products[1]->id, $products[0]->id, $products[1]->id], $lockedIds);
        $this->assertDatabaseCount('orders', 2);
        $this->assertDatabaseCount('payments', 2);
        $this->assertDatabaseCount('order_status_histories', 2);
        foreach ($products as $product) {
            $this->assertSame(8, $product->fresh()->stock);
        }
    }

    private function assertSplitOrders(string $method): void
    {
        $this->travelTo(now()->startOfSecond());
        config(['topleslokal.cod_confirmation_hours' => 12]);
        $products = Product::factory()->count(2)->create()->all();
        $this->cart($products);
        $this->post(route('checkout.store'), $this->payload(['payment_method' => $method]))
            ->assertRedirect(route('orders.index'))
            ->assertSessionHas('success', 'Pesananmu dipisah menjadi 2 pesanan karena berasal dari UMKM berbeda. Bayar tiap pesanan secara terpisah.');
        $orders = Order::with(['payment', 'items', 'statusHistories'])->get();
        $this->assertCount(2, $orders);
        $this->assertCount(2, $orders->pluck('order_number')->unique());
        foreach ($orders as $order) {
            $this->assertSame($method === 'cod' ? Order::STATUS_AWAITING_CONFIRMATION : Order::STATUS_PENDING_PAYMENT, $order->status);
            $this->assertSame($method === 'cod' ? Payment::STATUS_COD_PENDING : Payment::STATUS_PENDING, $order->payment->status);
            $this->assertTrue($order->payment_deadline->equalTo(now()->addHours($method === 'cod' ? 12 : 24)));
            $this->assertSame(44000, $order->payment->amount);
            $this->assertSame($order->status, $order->statusHistories->sole()->status);
            $this->assertSame($order->umkm_id, $order->items->sole()->product->umkm_id);
            $this->assertSame(8, $order->items->sole()->product->stock);
        }
        $this->assertDatabaseCount('payments', 2);
        $this->assertDatabaseCount('order_status_histories', 2);
        $this->assertDatabaseCount('cart_items', 0);
    }
}
