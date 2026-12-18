<?php

namespace Tests\Feature;

use App\Models\{Cart, CartItem, Order, Product, Umkm, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{Blade, Http, Mail};
use Tests\TestCase;

class CheckoutDoubleSubmitTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        Mail::fake();
    }

    private function prepareCart(int $groups = 1): User
    {
        $buyer = User::factory()->create();
        $cart = Cart::create(['user_id' => $buyer->id]);
        for ($i = 0; $i < $groups; $i++) {
            $product = Product::factory()->create(['umkm_id' => Umkm::factory()->create()->id]);
            CartItem::create(['cart_id' => $cart->id, 'product_id' => $product->id,
                'quantity' => 1, 'price' => $product->price]);
        }
        $this->actingAs($buyer);

        return $buyer;
    }

    private function payload(): array
    {
        return ['delivery_method' => 'pickup', 'recipient_name' => 'Pembeli',
            'recipient_phone' => '081234567890', 'payment_method' => 'transfer'];
    }

    public function test_second_post_returns_to_recent_order_without_creating_another(): void
    {
        $this->prepareCart();
        $this->post(route('checkout.store'), $this->payload())->assertRedirect();
        $order = Order::firstOrFail();
        $this->assertDatabaseCount('cart_items', 0);
        $this->travel(59)->seconds();
        $this->post(route('checkout.store'), $this->payload())
            ->assertRedirect(route('orders.show', $order))
            ->assertSessionHas('success', 'Pesananmu sudah dibuat. Silakan lanjutkan pembayaran.');
        $this->assertDatabaseCount('orders', 1);
        Http::assertNothingSent();
    }

    public function test_second_post_for_two_umkms_returns_to_order_list(): void
    {
        $this->prepareCart(2);
        $this->post(route('checkout.store'), $this->payload())->assertRedirect(route('orders.index'));
        $this->assertDatabaseCount('cart_items', 0);
        $this->post(route('checkout.store'), $this->payload())
            ->assertRedirect(route('orders.index'))
            ->assertSessionHas('success', 'Pesananmu sudah dibuat. Silakan lanjutkan pembayaran.');
        $this->assertDatabaseCount('orders', 2);
    }

    public function test_old_order_does_not_recover_empty_checkout(): void
    {
        $this->prepareCart();
        $this->post(route('checkout.store'), $this->payload())->assertRedirect();
        $this->travel(61)->seconds();
        $this->post(route('checkout.store'), $this->payload())
            ->assertRedirect(route('cart.index'))
            ->assertSessionHas('error', 'Keranjang belanja kosong.');
        $this->assertDatabaseCount('orders', 1);
    }

    public function test_other_users_recent_order_is_not_used_for_empty_checkout(): void
    {
        $this->prepareCart();
        $this->post(route('checkout.store'), $this->payload())->assertRedirect();
        $this->actingAs(User::factory()->create());
        $this->post(route('checkout.store'), $this->payload())
            ->assertRedirect(route('cart.index'))
            ->assertSessionHas('error', 'Keranjang belanja kosong.');
        $this->assertDatabaseCount('orders', 1);
    }

    public function test_checkout_contains_submit_lock_and_back_navigation_reset(): void
    {
        $this->prepareCart();
        $this->get(route('checkout.index'))->assertOk()
            ->assertSee('submitting: false', false)
            ->assertSee(':disabled="!ready || submitting"', false)
            ->assertSee('@submit="if (!ready || submitting) { $event.preventDefault(); return; } submitting = true"', false)
            ->assertSee('Memproses pesanan...', false)
            ->assertSee("window.addEventListener('pageshow'", false)
            ->assertSee('event.persisted', false)
            ->assertSee('this.submitting = false', false);
    }

    public function test_image_proof_preview_teleports_and_has_small_thumbnail(): void
    {
        $html = Blade::render('<x-proof-preview src="/proof.jpg" name="proof.jpg" :is-image="true" />');
        $this->assertStringContainsString('x-teleport="body"', $html);
        $this->assertStringContainsString('z-[100]', $html);
        $this->assertStringContainsString('max-h-[90vh] max-w-[95vw] object-contain', $html);
        $this->assertStringContainsString('max-h-48 w-auto max-w-full rounded-xl border', $html);
        $this->assertStringContainsString('@keydown.escape.window', $html);
        $this->assertStringContainsString('@click.self="open = false"', $html);
    }

    public function test_how_to_order_display_text_has_no_corrupted_markers_or_emoji(): void
    {
        $html = $this->get(route('how-to-order'))->assertOk()->getContent();
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES, 'UTF-8');
        $this->assertStringNotContainsString('??', $text);
        $source = file_get_contents(resource_path('views/pages/how-to-order.blade.php'));
        $this->assertDoesNotMatchRegularExpression('/[\x{1F000}-\x{1FAFF}\x{2600}-\x{27BF}\x{FE0F}]/u', $source);
        preg_match_all('/<h2[^>]*>(.*?)<\/h2>/s', $html, $headings);
        foreach ($headings[1] as $heading) {
            $this->assertDoesNotMatchRegularExpression('/^\s*\?/', trim(strip_tags($heading)));
        }
    }
}
