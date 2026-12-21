<?php

namespace Tests\Feature;

use App\Models\{Order, OrderItem, Payment, Product, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class OrderPagesRedesignTest extends TestCase
{
    use RefreshDatabase;

    private function order(string $status): Order
    {
        $buyer = User::factory()->create();
        $product = Product::factory()->create();
        $order = Order::create([
            'user_id' => $buyer->id, 'umkm_id' => $product->umkm_id,
            'order_number' => 'TL-TEST-'.uniqid(), 'subtotal' => 22000,
            'shipping_cost' => 0, 'delivery_method' => Order::DELIVERY_METHOD_PICKUP,
            'delivery_address' => 'Ambil di UMKM', 'recipient_name' => 'Pembeli',
            'recipient_phone' => '081234567890', 'payment_method' => Order::PAYMENT_METHOD_TRANSFER,
            'status' => $status, 'payment_deadline' => now()->addDay(),
        ]);
        OrderItem::create(['order_id' => $order->id, 'product_id' => $product->id, 'product_name' => $product->name, 'base_price' => 20000, 'price' => 22000, 'quantity' => 1, 'subtotal' => 22000]);
        Payment::create(['order_id' => $order->id, 'payment_method' => 'transfer', 'amount' => 22000, 'status' => 'pending']);
        return $order;
    }

    public function test_empty_orders_page(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get(route('orders.index'))->assertOk()->assertSee('Belum ada pesanan')->assertSee('Mulai Belanja');
    }

    public function test_order_list_pending_and_ready_prompts(): void
    {
        $pending = $this->order(Order::STATUS_PENDING_PAYMENT);
        $this->actingAs($pending->user)->get(route('orders.index'))->assertOk()->assertSee('Pesanan Anda')->assertSee($pending->order_number)->assertSee($pending->umkm->name)->assertSee('Menunggu Pembayaran')->assertSee('Bayar sekarang');
        $ready = $this->order(Order::STATUS_READY_FOR_PICKUP);
        $this->actingAs($ready->user)->get(route('orders.index'))->assertOk()->assertSee('Pesanan Anda siap diambil');
    }

    public function test_order_stepper_states(): void
    {
        foreach ([
            Order::STATUS_PENDING_PAYMENT => '1', Order::STATUS_CONFIRMED => '2', Order::STATUS_PROCESSING => '3', Order::STATUS_READY_FOR_PICKUP => '4', Order::STATUS_COMPLETED => '5',
        ] as $status => $step) {
            $html = Blade::render('<x-order-stepper :status="$status" />', ['status' => $status]);
            $this->assertStringContainsString('data-step="'.$step.'"', $html);
        }
        foreach ([Order::STATUS_CANCELLED, Order::STATUS_EXPIRED, Order::STATUS_CANCELLATION_REQUESTED] as $status) {
            $this->assertSame('', trim(Blade::render('<x-order-stepper :status="$status" />', ['status' => $status])));
        }
    }

    public function test_pending_completed_cancelled_detail_states(): void
    {
        $pending = $this->order(Order::STATUS_PENDING_PAYMENT);
        $response = $this->actingAs($pending->user)->get(route('orders.show', $pending))->assertOk();
        $response->assertSee('data-step="1"', false)->assertSee('Bayar sekarang')->assertSee('action="'.route('orders.upload-proof', $pending).'"', false)->assertSee('name="proof_file"', false)->assertSee('action="'.route('orders.cancel', $pending).'"', false);
        $completed = $this->order(Order::STATUS_COMPLETED);
        $completedResponse = $this->actingAs($completed->user)->get(route('orders.show', $completed))->assertOk();
        $completedResponse->assertSee('data-step="5"', false)->assertDontSee('name="proof_file"', false)->assertDontSee('action="'.route('orders.cancel', $completed).'"', false);
        $cancelled = $this->order(Order::STATUS_CANCELLED);
        $this->actingAs($cancelled->user)->get(route('orders.show', $cancelled))->assertOk()->assertDontSee('data-step=', false);
    }

    public function test_pickup_ready_detail_has_location_and_received_form(): void
    {
        $order = $this->order(Order::STATUS_READY_FOR_PICKUP);
        $response = $this->actingAs($order->user)->get(route('orders.show', $order))->assertOk();
        $response->assertSee('Lokasi pengambilan')->assertSee('Buka di Google Maps')->assertSee('action="'.route('orders.received', $order).'"', false);
    }

    public function test_umkm_private_values_are_not_exposed_and_html_is_escaped(): void
    {
        $order = $this->order(Order::STATUS_CONFIRMED);
        $order->umkm->update(['name' => '<b>Dapur Aman</b>', 'whatsapp' => '081399988877', 'email' => 'private@test.local', 'bank_name' => 'Bank Rahasia', 'account_number' => '9988776655']);
        foreach ([route('orders.index'), route('orders.show', $order)] as $url) {
            $response = $this->actingAs($order->user)->get($url)->assertOk();
            $response->assertSee('&lt;b&gt;Dapur Aman&lt;/b&gt;', false)->assertDontSee('<b>Dapur Aman</b>', false)->assertDontSee('081399988877')->assertDontSee('private@test.local')->assertDontSee('Bank Rahasia')->assertDontSee('9988776655');
        }
    }
}
