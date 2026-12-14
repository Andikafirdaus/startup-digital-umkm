<?php

namespace Tests\Feature;

use App\Models\{Order, OrderItem, Payment, Product, User};
use App\Services\OrderService;
use App\Support\UmkmOrderMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class OrderFulfillmentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => User::ROLE_ADMIN]);
    }

    private function order(string $method = 'transfer', string $status = 'confirmed', string $delivery = 'delivery'): Order
    {
        $product = Product::factory()->create(['stock' => 8]);
        $order = Order::create(['user_id' => User::factory()->create()->id, 'umkm_id' => $product->umkm_id,
            'order_number' => fake()->uuid(), 'subtotal' => 44000, 'shipping_cost' => $delivery === 'delivery' ? 5000 : 0,
            'delivery_method' => $delivery, 'delivery_address' => 'Alamat penerima khusus',
            'recipient_name' => 'Ibu Penerima', 'recipient_phone' => '081298765432', 'notes' => 'Catatan khusus pembeli',
            'payment_method' => $method, 'status' => $status, 'payment_deadline' => now()->addDay()]);
        OrderItem::create(['order_id' => $order->id, 'product_id' => $product->id, 'product_name' => 'Kue Uji', 'base_price' => 20000, 'price' => 22000, 'quantity' => 2, 'subtotal' => 44000]);
        Payment::create(['order_id' => $order->id, 'payment_method' => $method, 'amount' => $order->getTotal(), 'status' => $method === 'cod' ? 'cod_pending' : 'verified']);

        return $order;
    }

    public function test_buyer_received_has_identical_completion_effects_to_admin(): void
    {
        foreach (['transfer', 'cod'] as $method) {
            foreach (['ready_for_pickup', 'ready_for_delivery'] as $status) {
                $order = $this->order($method, $status);
                $this->actingAs($order->user)->get(route('orders.show', $order))->assertSee('Pesanan sudah saya terima');
                $this->post(route('orders.received', $order))->assertSessionHas('success');
                $this->assertSame('completed', $order->refresh()->status);
                $this->assertNotNull($order->completed_at);
                $this->assertSame($method === 'cod' ? 'cod_received' : 'verified', $order->payment->status);
                if ($method === 'cod') $this->assertNotNull($order->payment->paid_at);
                $this->assertDatabaseHas('order_status_histories', ['order_id' => $order->id, 'status' => 'completed', 'note' => 'Pembeli mengonfirmasi pesanan sudah diterima.', 'changed_by' => $order->user_id]);
                $this->post(route('orders.received', $order))->assertSessionHas('error');
                $this->assertSame(1, $order->statusHistories()->count());
            }
        }
        $order = $this->order('cod', 'ready_for_delivery');
        $this->actingAs($this->admin())->post(route('admin.orders.status', $order), ['new_status' => 'completed'])->assertSessionHas('success');
        $this->assertSame('completed', $order->refresh()->status);
        $this->assertNotNull($order->completed_at);
        $this->assertSame('cod_received', $order->payment->status);
    }

    public function test_received_is_owner_only_and_requires_ready_status(): void
    {
        $order = $this->order('transfer', 'ready_for_pickup');
        $this->post(route('orders.received', $order))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())->post(route('orders.received', $order))->assertForbidden();
        foreach (['confirmed', 'processing', 'pending_payment', 'cancelled', 'completed'] as $status) {
            $other = $this->order('transfer', $status);
            $this->actingAs($other->user)->post(route('orders.received', $other))->assertSessionHas('error');
            $this->get(route('orders.show', $other))->assertDontSee('Pesanan sudah saya terima');
            $this->assertSame($status, $other->refresh()->status);
        }
    }

    public function test_admin_cancellation_restores_stock_once_and_paid_transfer_refunds_full_total(): void
    {
        $admin = $this->admin();
        foreach (['confirmed', 'processing', 'ready_for_pickup', 'ready_for_delivery'] as $status) {
            $order = $this->order('transfer', $status);
            $this->actingAs($admin)->post(route('admin.orders.cancel', $order), ['cancellation_reason' => 'UMKM tidak bisa memenuhi'])->assertSessionHas('success');
            $this->assertSame('cancelled', $order->refresh()->status);
            $this->assertSame('UMKM tidak bisa memenuhi', $order->cancellation_reason);
            $this->assertSame('UMKM tidak bisa memenuhi', $order->admin_note);
            $this->assertNotNull($order->cancelled_at);
            $this->assertSame(10, $order->items->sole()->product->stock);
            $this->assertSame('verified', $order->payment->status);
            $this->assertStringStartsWith('Dibatalkan admin: UMKM tidak bisa memenuhi', $order->statusHistories->sole()->note);
            $this->post(route('admin.orders.cancel', $order), ['cancellation_reason' => 'Klik kedua kali'])->assertSessionHas('error');
            $this->assertSame(10, $order->items->sole()->product->fresh()->stock);
            $this->assertSame(1, $order->statusHistories()->count());
            $this->actingAs($order->user)->get(route('orders.show', $order))->assertSee('Pesanan dibatalkan oleh admin: UMKM tidak bisa memenuhi')->assertSee('Dana akan dikembalikan penuh termasuk ongkir.');
            $this->post(route('orders.refund', $order), ['reason' => 'Pesanan dibatalkan admin', 'bank_name' => 'Bank Pembeli', 'account_name' => 'Ibu', 'account_number' => '0011223344', 'amount' => 1])->assertSessionHas('success');
            $this->assertSame(49000, $order->refunds()->sole()->amount);
        }
    }

    public function test_admin_cancel_cod_has_no_refund_and_validates_reason_status_and_access(): void
    {
        $order = $this->order('cod');
        $url = route('admin.orders.cancel', $order);
        $this->post($url, ['cancellation_reason' => 'Tidak tersedia'])->assertRedirect(route('login'));
        $this->actingAs($order->user)->post($url, ['cancellation_reason' => 'Tidak tersedia'])->assertForbidden();
        $this->actingAs($this->admin());
        foreach (['', 'abc', str_repeat('a', 301)] as $reason) {
            $this->post($url, ['cancellation_reason' => $reason])->assertSessionHasErrors('cancellation_reason');
        }
        $this->post($url, ['cancellation_reason' => 'Bahan sedang habis'])->assertSessionHas('success');
        $this->assertSame('cancelled', $order->refresh()->payment->status);
        $this->assertFalse($order->canRequestRefund());
        $this->actingAs($order->user)->get(route('orders.show', $order))->assertSee('Tidak ada pembayaran yang perlu dikembalikan.');
        $this->post(route('orders.refund', $order), ['reason' => 'Batal pesanan', 'bank_name' => 'Bank', 'account_name' => 'Ibu', 'account_number' => '12345678'])->assertSessionHasErrors('refund');
        $this->actingAs($this->admin());
        foreach (['pending_payment', 'awaiting_confirmation', 'payment_review', 'completed', 'expired', 'cancellation_requested'] as $status) {
            $other = $this->order('transfer', $status);
            $this->post(route('admin.orders.cancel', $other), ['cancellation_reason' => 'Tidak tersedia'])->assertSessionHas('error');
            $this->assertSame($status, $other->refresh()->status);
        }
    }

    public function test_whatsapp_message_transfer_delivery_and_cod_pickup_amounts(): void
    {
        $transfer = $this->order();
        $message = UmkmOrderMessage::make($transfer);
        foreach ([$transfer->order_number, 'Kue Uji × 2', 'Kirim ke pembeli', 'Ibu Penerima', '081298765432', 'Alamat penerima khusus', 'Catatan khusus pembeli', 'sudah dibayar ke admin', 'Rp40.000', 'Mohon balas bila pesanan siap dan kabari saat sudah dikirim/diambil.'] as $text) {
            $this->assertStringContainsString($text, $message);
        }
        $this->assertStringNotContainsString('TAGIH', $message);
        $cod = $this->order('cod', 'confirmed', 'pickup');
        $message = UmkmOrderMessage::make($cod);
        foreach (['Ambil sendiri di UMKM', 'Ibu Penerima', '081298765432', 'TAGIH tunai ke pembeli sebesar Rp44.000', 'setor selisih mark-up Rp4.000', 'Rp40.000'] as $text) {
            $this->assertStringContainsString($text, $message);
        }
        $this->assertStringNotContainsString('Alamat penerima khusus', $message);
        $this->assertStringNotContainsString('Catatan khusus pembeli', $message);
        $delivery = $this->order('cod');
        $this->assertStringContainsString('TAGIH tunai ke pembeli sebesar Rp49.000; setor selisih mark-up Rp4.000', UmkmOrderMessage::make($delivery));
    }

    public function test_forwarding_statuses_and_message_preview_are_safe(): void
    {
        $this->actingAs($this->admin());
        foreach (['confirmed', 'processing', 'ready_for_pickup', 'ready_for_delivery'] as $status) {
            $order = $this->order('transfer', $status);
            $order->items()->firstOrFail()->update(['product_name' => '<script>alert(99)</script>']);
            $this->get(route('admin.orders.show', $order))->assertOk()->assertSee('Teruskan ke UMKM')->assertSee('&lt;script&gt;alert(99)&lt;/script&gt;', false)->assertDontSee('<script>alert(99)</script>', false);
            $this->post(route('admin.orders.forwarded', $order))->assertSessionHas('success');
        }
        $this->app['auth']->forgetGuards();
        $this->post(route('admin.orders.forwarded', $order))->assertRedirect(route('login'));
        foreach (['completed', 'cancelled', 'expired', 'payment_review'] as $status) {
            $other = $this->order('transfer', $status);
            $this->actingAs($this->admin())->get(route('admin.orders.show', $other))->assertDontSee('Teruskan ke UMKM');
            $this->post(route('admin.orders.forwarded', $other))->assertSessionHas('error');
            $this->assertNull($other->refresh()->forwarded_at);
        }
    }

    public function test_only_requested_active_statuses_gain_direct_cancellation_transition(): void
    {
        foreach (['confirmed', 'processing', 'ready_for_pickup', 'ready_for_delivery'] as $status) {
            $order = new Order(['status' => $status]);
            $this->assertTrue($order->canTransitionTo(Order::STATUS_CANCELLED));
            $this->assertTrue($order->canTransitionTo(Order::STATUS_CANCELLATION_REQUESTED));
        }
        foreach (['completed', 'cancelled', 'expired'] as $status) {
            $this->assertFalse((new Order(['status' => $status]))->canTransitionTo(Order::STATUS_CANCELLED));
        }
    }

    public function test_forward_link_is_normalized_escaped_and_marking_is_idempotent(): void
    {
        $order = $this->order();
        $order->umkm->update(['whatsapp' => '081234567890']);
        $this->actingAs($this->admin())->get(route('admin.orders.show', $order))->assertOk()
            ->assertSee('wa.me/6281234567890?text='.urlencode(UmkmOrderMessage::make($order)), false)->assertSee('Tandai sudah diteruskan');
        $this->get(route('admin.orders.index'))->assertSee('Belum diteruskan');
        $this->post(route('admin.orders.forwarded', $order))->assertSessionHas('success');
        $first = $order->refresh()->forwarded_at->toDateTimeString();
        $this->travel(1)->hours();
        $this->post(route('admin.orders.forwarded', $order))->assertSessionHas('success');
        $this->assertSame($first, $order->refresh()->forwarded_at->toDateTimeString());
        $this->assertSame('confirmed', $order->status);
        $this->get(route('admin.orders.show', $order))->assertSee('Sudah diteruskan');
        $order->umkm->update(['whatsapp' => 'tidak-valid']);
        $this->get(route('admin.orders.show', $order))->assertSee('Nomor WhatsApp UMKM belum valid');
        $this->actingAs($order->user)->post(route('admin.orders.forwarded', $order))->assertForbidden();
        $this->actingAs($this->admin());
        $pending = $this->order('transfer', 'pending_payment');
        $this->post(route('admin.orders.forwarded', $pending))->assertSessionHas('error');
        $this->get(route('admin.orders.show', $pending))->assertDontSee('Teruskan ke UMKM');
    }
}
