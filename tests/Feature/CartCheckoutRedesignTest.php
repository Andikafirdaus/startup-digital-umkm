<?php

namespace Tests\Feature;

use App\Models\{Cart, CartItem, Category, Product, Umkm, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{Http, Mail};
use Tests\TestCase;

class CartCheckoutRedesignTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        Mail::fake();
    }

    private function product(Umkm $umkm, string $name): Product
    {
        return Product::factory()->create([
            'umkm_id' => $umkm->id,
            'name' => $name,
            'slug' => strtolower(str_replace(' ', '-', $name)).'-'.uniqid(),
            'category_id' => Category::factory()->create(['is_active' => true])->id,
            'is_active' => true,
            'stock' => 10,
        ]);
    }

    private function cartWithProducts(array $products): User
    {
        $user = User::factory()->create();
        $cart = Cart::create(['user_id' => $user->id]);

        foreach ($products as $product) {
            CartItem::create([
                'cart_id' => $cart->id,
                'product_id' => $product->id,
                'quantity' => 1,
                'price' => $product->price,
            ]);
        }

        return $user;
    }

    public function test_empty_cart_has_new_empty_state(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('cart.index'))
            ->assertOk()
            ->assertSee('Keranjang masih kosong')
            ->assertSee('Lihat Katalog Kudapan');
    }

    public function test_cart_with_two_umkms_has_redesigned_items_and_working_update_form(): void
    {
        $firstUmkm = Umkm::factory()->create(['name' => 'Dapur Satu', 'region' => 'Pontang']);
        $secondUmkm = Umkm::factory()->create(['name' => 'Dapur Dua', 'region' => 'Serang']);
        $firstProduct = $this->product($firstUmkm, 'Nastar Satu');
        $secondProduct = $this->product($secondUmkm, 'Getas Dua');
        $user = $this->cartWithProducts([$firstProduct, $secondProduct]);

        $response = $this->actingAs($user)->get(route('cart.index'));

        $response->assertOk()
            ->assertSee('Keranjang belanja Anda')
            ->assertSee('Dari Dapur Satu - Pontang')
            ->assertSee('Dari Dapur Dua - Serang')
            ->assertSee('Subtotal Produk')
            ->assertSee('Lanjut ke Checkout')
            ->assertSee('Hapus')
            ->assertSee('name="quantity"', false)
            ->assertSee('action="'.route('cart.update', $firstProduct->cartItems()->first()).'"', false);
    }

    public function test_checkout_has_redesigned_sections_and_required_elements(): void
    {
        $umkm = Umkm::factory()->create(['name' => 'Dapur Checkout', 'region' => 'Pontang']);
        $product = $this->product($umkm, 'Kue Checkout');
        $user = $this->cartWithProducts([$product]);

        $response = $this->actingAs($user)->get(route('checkout.index'));

        $response->assertOk()
            ->assertSee('Satu langkah lagi')
            ->assertSee('Metode pengambilan')
            ->assertSee('Data penerima')
            ->assertSee('Metode pembayaran')
            ->assertSee('Ringkasan per UMKM')
            ->assertSee('id="delivery-map"', false)
            ->assertSee('id="delivery_latitude"', false)
            ->assertSee('id="delivery_longitude"', false)
            ->assertSee('name="delivery_method"', false)
            ->assertSee('name="payment_method"', false)
            ->assertSee('name="recipient_name"', false)
            ->assertSee('name="recipient_phone"', false)
            ->assertSee('Buat Pesanan Sekarang');
    }

    public function test_cart_and_checkout_do_not_expose_umkm_private_values(): void
    {
        $umkm = Umkm::factory()->create([
            'name' => 'Dapur Privat',
            'region' => 'Pontang',
            'whatsapp' => '081399988877',
            'email' => 'private-umkm@example.test',
            'address' => 'Jalan Privat UMKM 999',
            'latitude' => -6.9876543,
            'longitude' => 105.1234567,
            'account_number' => '998877665544',
        ]);
        $product = $this->product($umkm, 'Kue Privat');
        $user = $this->cartWithProducts([$product]);
        $privateValues = ['081399988877', 'private-umkm@example.test', 'Jalan Privat UMKM 999', '998877665544', '-6.9876543', '105.1234567'];

        $cartResponse = $this->actingAs($user)->get(route('cart.index'))->assertOk();
        foreach ($privateValues as $value) {
            $cartResponse->assertDontSee($value, false);
        }

        // Checkout sengaja menampilkan alamat pickup yang sudah ada pada halaman ini.
        foreach (array_diff($privateValues, ['Jalan Privat UMKM 999']) as $value) {
            $this->actingAs($user)->get(route('checkout.index'))->assertOk()->assertDontSee($value, false);
        }
    }

    public function test_html_names_are_escaped_in_cart_and_checkout(): void
    {
        $umkm = Umkm::factory()->create(['name' => '<b>Dapur Aman</b>', 'region' => 'Pontang']);
        $product = $this->product($umkm, '<i>Kue Aman</i>');
        $user = $this->cartWithProducts([$product]);

        foreach ([route('cart.index'), route('checkout.index')] as $url) {
            $response = $this->actingAs($user)->get($url)->assertOk();
            $response->assertSee('&lt;b&gt;Dapur Aman&lt;/b&gt;', false)
                ->assertDontSee('<b>Dapur Aman</b>', false)
                ->assertSee('&lt;i&gt;Kue Aman&lt;/i&gt;', false)
                ->assertDontSee('<i>Kue Aman</i>', false);
        }
    }
}
