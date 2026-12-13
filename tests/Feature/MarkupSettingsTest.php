<?php

namespace Tests\Feature;

use App\Models\{Cart, CartItem, Category, Order, Product, StoreSetting, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MarkupSettingsTest extends TestCase
{
    use RefreshDatabase;
    use \Tests\CreatesUmkm;

    public function test_markup_defaults_and_access_validation(): void
    {
        StoreSetting::query()->delete();
        $this->assertSame(10.0, StoreSetting::markupPercent());
        $url = route('admin.delivery-settings.markup');
        $this->patch($url, ['markup_percent' => 20])->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())->patch($url, ['markup_percent' => 20])->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => User::ROLE_ADMIN]));
        foreach ([-1, 101, 'abc', '', 10.123] as $value) {
            $this->patch($url, ['markup_percent' => $value])->assertSessionHasErrors('markup_percent');
        }
        foreach ([0, 100, 10.25] as $value) {
            $this->patch($url, ['markup_percent' => $value])->assertSessionHasNoErrors();
            $this->assertSame((float) $value, StoreSetting::markupPercent());
        }
    }

    public function test_markup_reprices_all_products_without_changing_order_snapshots(): void
    {
        $umkm = $this->createUmkm();
        $category = Category::create(['name' => 'Kue', 'is_active' => true]);
        $first = Product::create(['umkm_id' => $umkm->id, 'category_id' => $category->id, 'name' => 'Kue', 'slug' => 'kue', 'description' => 'Enak', 'base_price' => 20100, 'price' => 22500, 'sales_type' => 'stock', 'stock' => 10, 'is_active' => true]);
        $buyer = User::factory()->create();
        $cart = Cart::create(['user_id' => $buyer->id]);
        CartItem::create(['cart_id' => $cart->id, 'product_id' => $first->id, 'quantity' => 1, 'price' => 22500]);
        $this->actingAs($buyer)->post(route('checkout.store'), ['delivery_method' => 'pickup', 'recipient_name' => 'Ibu', 'recipient_phone' => '081234567890', 'payment_method' => 'transfer'])->assertSessionHas('success');
        $order = Order::firstOrFail();
        $snapshot = $order->items->first()->toArray();
        $second = $first->replicate();
        $second->fill(['slug' => 'nonaktif', 'base_price' => 10000, 'is_active' => false, 'umkm_id' => null])->save();
        $this->actingAs(User::factory()->create(['role' => User::ROLE_ADMIN]))
            ->patch(route('admin.delivery-settings.markup'), ['markup_percent' => 20])
            ->assertSessionHas('success', 'Harga jual 2 produk diperbarui');
        $this->assertSame(24500, $first->refresh()->price);
        $this->assertSame(12000, $second->refresh()->price);
        $this->assertSame($snapshot, $order->refresh()->items->first()->toArray());
        $this->assertSame(22500, $order->subtotal);
        $this->assertSame(22500, $order->payment->amount);
    }
}
