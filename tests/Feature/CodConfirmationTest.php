<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CodConfirmationTest extends TestCase
{
    use RefreshDatabase;
    use \Tests\CreatesUmkm;

    private function checkout(): array
    {
        $buyer = User::factory()->create();
        $category = Category::create(['name' => 'Kue', 'is_active' => true]);
        $product = Product::create(['umkm_id' => $this->createUmkm()->id, 'category_id' => $category->id, 'name' => 'Kue uji', 'slug' => 'kue-uji', 'description' => 'Kue untuk pengujian', 'price' => 10000, 'sales_type' => 'stock', 'stock' => 5, 'is_active' => true]);
        $cart = Cart::create(['user_id' => $buyer->id]);
        CartItem::create(['cart_id' => $cart->id, 'product_id' => $product->id, 'quantity' => 2, 'price' => 10000]);
        $this->actingAs($buyer)->post(route('checkout.store'), ['delivery_method' => 'pickup', 'recipient_name' => 'Pembeli', 'recipient_phone' => '08123456789', 'payment_method' => 'cod'])->assertSessionHasNoErrors()->assertSessionHas('success');

        return [$buyer, $product, Order::latest('id')->firstOrFail()];
    }

    private function admin(): User
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => User::ROLE_ADMIN])->save();

        return $admin;
    }

    public function test_cod_requires_confirmation_before_processing(): void
    {
        [$buyer, $product, $order] = $this->checkout();
        $this->assertSame(Order::STATUS_AWAITING_CONFIRMATION, $order->status);
        $this->assertSame(3, $product->fresh()->stock);
        $this->assertNull($order->confirmed_at);
        $this->assertSame(Payment::STATUS_COD_PENDING, $order->payment->status);
        $this->actingAs($this->admin())->post(route('admin.orders.status', $order), ['new_status' => 'processing'])->assertSessionHas('error');
        $this->get(route('admin.orders.show', $order))->assertOk()->assertSee('Konfirmasi pesanan');
        $this->post(route('admin.orders.cod-confirmation', $order), ['decision' => 'confirm'])->assertSessionHas('success');
        $this->assertSame(Order::STATUS_CONFIRMED, $order->refresh()->status);
        $this->assertNotNull($order->confirmed_at);
        $this->post(route('admin.orders.cod-confirmation', $order), ['decision' => 'confirm'])->assertSessionHas('error');
        foreach (['processing', 'ready_for_delivery', 'completed'] as $status) {
            $this->post(route('admin.orders.status', $order), ['new_status' => $status])->assertSessionHas('success');
        }
        $this->assertSame(Payment::STATUS_COD_RECEIVED, $order->payment->fresh()->status);
    }

    public function test_rejection_requires_reason_and_restores_stock_once(): void
    {
        [$buyer, $product, $order] = $this->checkout();
        $this->actingAs($this->admin())->post(route('admin.orders.cod-confirmation', $order), ['decision' => 'reject'])->assertSessionHasErrors('cancellation_reason');
        $data = ['decision' => 'reject', 'cancellation_reason' => 'Toko sedang tutup'];
        $this->post(route('admin.orders.cod-confirmation', $order), $data)->assertSessionHas('success');
        $this->post(route('admin.orders.cod-confirmation', $order), $data)->assertSessionHas('error');
        $this->assertSame(5, $product->fresh()->stock);
        $this->assertSame(Order::STATUS_CANCELLED, $order->fresh()->status);
        $this->assertSame('Toko sedang tutup', $order->fresh()->cancellation_reason);
        $this->assertSame(Payment::STATUS_CANCELLED, $order->payment->status);
    }

    public function test_buyer_can_cancel_but_other_buyer_cannot(): void
    {
        [$buyer, $product, $order] = $this->checkout();
        $this->actingAs(User::factory()->create())->post(route('orders.cancel', $order))->assertForbidden();
        $this->post(route('admin.orders.cod-confirmation', $order), ['decision' => 'confirm'])->assertForbidden();
        $this->actingAs($buyer)->get(route('orders.show', $order))->assertOk()->assertSee('Batalkan Pesanan');
        $this->post(route('orders.cancel', $order))->assertSessionHas('success');
        $this->post(route('orders.cancel', $order))->assertSessionHas('error');
        $this->assertSame(5, $product->fresh()->stock);
        $this->assertSame(Payment::STATUS_CANCELLED, $order->payment->status);
    }

    public function test_phone_digit_limits_include_prefix_but_not_plus(): void
    {
        $buyer = User::factory()->create();
        foreach (['08', '62', '+62'] as $prefix) {
            foreach ([6, 14] as $length) {
                $this->actingAs($buyer)->post(route('checkout.store'), ['delivery_method' => 'pickup', 'recipient_name' => 'Pembeli', 'recipient_phone' => $prefix.str_repeat('1', $length), 'payment_method' => 'cod'])->assertSessionHasErrors('recipient_phone');
            }
            foreach ([7, 13] as $length) {
                $this->post(route('checkout.store'), ['delivery_method' => 'pickup', 'recipient_name' => 'Pembeli', 'recipient_phone' => $prefix.str_repeat('1', $length), 'payment_method' => 'cod'])->assertSessionHasNoErrors()->assertRedirect(route('cart.index'));
            }
        }
    }

    public function test_command_expires_cod_once(): void
    {
        [$buyer, $product, $order] = $this->checkout();
        $this->travel(25)->hours();
        $this->artisan('orders:expire-overdue')->assertExitCode(0);
        $this->artisan('orders:expire-overdue')->assertExitCode(0);
        $this->assertSame(5, $product->fresh()->stock);
        $this->assertSame(Order::STATUS_EXPIRED, $order->fresh()->status);
        $this->assertSame(Payment::STATUS_EXPIRED, $order->payment->status);
        $this->assertDatabaseHas('order_status_histories', ['order_id' => $order->id, 'status' => 'expired', 'changed_by' => null, 'note' => 'Tidak dikonfirmasi admin dalam batas waktu']);
    }
}
