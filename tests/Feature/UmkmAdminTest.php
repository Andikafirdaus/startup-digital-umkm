<?php

namespace Tests\Feature;

use App\Models\{Cart, CartItem, Category, Product, Umkm, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UmkmAdminTest extends TestCase
{
    use RefreshDatabase;
    use \Tests\CreatesUmkm;

    private function admin(): User
    {
        return User::factory()->create(['role' => User::ROLE_ADMIN]);
    }

    private function payload(): array
    {
        return ['name' => 'Dapur Ibu', 'region' => 'Pontang', 'address' => 'Alamat rahasia UMKM',
            'latitude' => -6.1, 'longitude' => 106.1, 'whatsapp' => '+6281234567890',
            'email' => 'usaha@example.test', 'bank_name' => 'Bank Rahasia',
            'account_name' => 'Pemilik Rahasia', 'account_number' => '123456789012345'];
    }

    public function test_admin_can_manage_umkm(): void
    {
        $this->actingAs($this->admin())->get(route('admin.umkms.create'))->assertOk()->assertSee('Lokasi di peta');
        $this->post(route('admin.umkms.store'), $this->payload())->assertRedirect(route('admin.umkms.index'));
        $umkm = Umkm::firstOrFail();
        $this->assertSame('6281234567890', $umkm->whatsappNumber());
        $this->get(route('admin.umkms.edit', $umkm))->assertOk()->assertSee('Dapur Ibu');
        $this->put(route('admin.umkms.update', $umkm), array_replace($this->payload(), ['name' => 'Dapur Baru']))->assertSessionHasNoErrors();
        $this->get(route('admin.umkms.index', ['search' => 'Baru', 'status' => 'active']))->assertOk()->assertSee('Dapur Baru');
        $this->patch(route('admin.umkms.toggle-status', $umkm))->assertSessionHas('success');
        $this->assertFalse($umkm->refresh()->is_active);
        $this->get(route('admin.umkms.index', ['status' => 'active']))->assertDontSee('Dapur Baru');
        $this->patch(route('admin.umkms.toggle-status', $umkm));
        $this->assertTrue($umkm->refresh()->is_active);
    }

    public function test_umkm_routes_require_admin(): void
    {
        $umkm = $this->createUmkm();
        $routes = [['get', 'index'], ['get', 'create'], ['post', 'store'], ['get', 'edit'], ['put', 'update'], ['patch', 'toggle-status']];
        foreach ($routes as [$method, $action]) {
            $url = route('admin.umkms.'.$action, in_array($action, ['edit', 'update', 'toggle-status']) ? $umkm : []);
            $this->$method($url, $this->payload())->assertRedirect(route('login'));
        }
        $this->actingAs(User::factory()->create());
        foreach ($routes as [$method, $action]) {
            $url = route('admin.umkms.'.$action, in_array($action, ['edit', 'update', 'toggle-status']) ? $umkm : []);
            $this->$method($url, $this->payload())->assertForbidden();
        }
    }

    public function test_inactive_umkm_blocks_public_cart_and_checkout(): void
    {
        $umkm = $this->createUmkm($this->payload());
        $category = Category::create(['name' => 'Kategori Uji', 'is_active' => true]);
        $product = Product::create(['umkm_id' => $umkm->id, 'category_id' => $category->id,
            'name' => 'Kue Tersembunyi UMKM', 'slug' => 'kue-rahasia', 'description' => 'Kudapan',
            'price' => 10000, 'sales_type' => 'stock', 'stock' => 5, 'is_active' => true]);
        foreach ([route('home'), route('products.index'), route('products.show', $product->slug)] as $url) {
            $response = $this->get($url)->assertOk();
            foreach (['Alamat rahasia UMKM', 'usaha@example.test', 'Bank Rahasia', 'Pemilik Rahasia', '123456789012345'] as $secret) {
                $response->assertDontSee($secret);
            }
        }
        $buyer = User::factory()->create();
        $cart = Cart::create(['user_id' => $buyer->id]);
        CartItem::create(['cart_id' => $cart->id, 'product_id' => $product->id, 'quantity' => 1, 'price' => 10000]);
        $umkm->update(['is_active' => false]);
        $this->get(route('home'))->assertDontSee($product->name);
        $this->get(route('products.index'))->assertDontSee($product->name);
        $this->get(route('products.show', $product->slug))->assertNotFound();
        $this->actingAs($buyer)->post(route('cart.store'), ['product_id' => $product->id])->assertSessionHas('error');
        $this->post(route('checkout.store'), ['delivery_method' => 'pickup', 'recipient_name' => 'Ibu', 'recipient_phone' => '081234567890', 'payment_method' => 'transfer'])->assertRedirect(route('cart.index'))->assertSessionHas('error', 'Salah satu produk di keranjang sudah tidak tersedia.');
        $this->assertDatabaseCount('orders', 0);
        $product->update(['umkm_id' => null]);
        $this->assertFalse(Product::purchasable()->whereKey($product->id)->exists());
        $this->get(route('products.show', $product->slug))->assertNotFound();
        $this->post(route('cart.store'), ['product_id' => $product->id])->assertSessionHas('error');
    }

    public function test_umkm_requires_valid_location_phone_and_account(): void
    {
        $this->actingAs($this->admin());
        foreach (['latitude' => null, 'longitude' => null, 'whatsapp' => '0812', 'account_number' => '12abc', 'email' => 'bukan-email'] as $field => $value) {
            $this->post(route('admin.umkms.store'), array_replace($this->payload(), [$field => $value]))->assertSessionHasErrors($field);
        }
        foreach (['081234567890', '6281234567890', '+6281234567890'] as $phone) {
            $this->post(route('admin.umkms.store'), array_replace($this->payload(), ['whatsapp' => $phone]))->assertSessionHasNoErrors();
        }
        $umkm = Umkm::firstOrFail();
        $this->put(route('admin.umkms.update', $umkm), array_replace($this->payload(), ['latitude' => 91, 'longitude' => -181, 'account_number' => '1234']))->assertSessionHasErrors(['latitude', 'longitude', 'account_number']);
        foreach (['bank_name', 'account_name', 'account_number'] as $field) {
            $this->assertArrayNotHasKey($field, $umkm->toArray());
        }
    }
}
