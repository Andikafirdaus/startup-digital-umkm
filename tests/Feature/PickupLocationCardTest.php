<?php

namespace Tests\Feature;

use App\Models\{Order, Umkm, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{Http, Mail};
use Tests\TestCase;

class PickupLocationCardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        Mail::fake();
    }

    private function makeOrder(array $orderOverrides = [], array $umkmOverrides = []): array
    {
        $buyer = User::factory()->create();
        $umkm = Umkm::factory()->create(array_merge([
            'name' => 'Dapur Pontang',
            'address' => 'Jl. Raya Pontang No. 12',
            'latitude' => -6.0123456,
            'longitude' => 106.2345678,
            'whatsapp' => '081999888777',
            'email' => 'rahasia-umkm@example.test',
            'bank_name' => 'BCA Rahasia',
            'account_name' => 'Pemilik Rahasia',
            'account_number' => '9988776655',
        ], $umkmOverrides));

        $order = Order::create(array_merge([
            'user_id' => $buyer->id,
            'umkm_id' => $umkm->id,
            'order_number' => 'TL-PICKUP-'.uniqid(),
            'subtotal' => 50000,
            'shipping_cost' => 0,
            'delivery_method' => Order::DELIVERY_METHOD_PICKUP,
            'recipient_name' => 'Pembeli',
            'recipient_phone' => '081234567890',
            'delivery_address' => 'Ambil di Dapur Pontang',
            'payment_method' => Order::PAYMENT_METHOD_TRANSFER,
            'status' => Order::STATUS_CONFIRMED,
        ], $orderOverrides));

        return [$buyer, $umkm, $order];
    }

    public function test_pickup_card_shown_for_confirmed_processing_and_ready_for_pickup(): void
    {
        foreach ([
            Order::STATUS_CONFIRMED,
            Order::STATUS_PROCESSING,
            Order::STATUS_READY_FOR_PICKUP,
        ] as $status) {
            [$buyer, $umkm, $order] = $this->makeOrder(['status' => $status]);
            $mapsUrl = 'https://www.google.com/maps/search/?api=1&query='.$umkm->latitude.','.$umkm->longitude;

            $this->actingAs($buyer)
                ->get(route('orders.show', $order))
                ->assertOk()
                ->assertSee('Lokasi pengambilan')
                ->assertSee($umkm->name)
                ->assertSee($umkm->address)
                ->assertSee('Buka di Google Maps')
                ->assertSee($mapsUrl, false);
        }
    }

    public function test_pickup_card_hidden_for_disallowed_statuses(): void
    {
        foreach ([
            Order::STATUS_AWAITING_CONFIRMATION,
            Order::STATUS_PENDING_PAYMENT,
            Order::STATUS_COMPLETED,
            Order::STATUS_CANCELLED,
        ] as $status) {
            [$buyer, , $order] = $this->makeOrder(['status' => $status]);

            $this->actingAs($buyer)
                ->get(route('orders.show', $order))
                ->assertOk()
                ->assertDontSee('Lokasi pengambilan')
                ->assertDontSee('Buka di Google Maps');
        }
    }

    public function test_pickup_card_hidden_for_delivery_orders(): void
    {
        [$buyer, , $order] = $this->makeOrder([
            'delivery_method' => Order::DELIVERY_METHOD_DELIVERY,
            'status' => Order::STATUS_CONFIRMED,
        ]);

        $this->actingAs($buyer)
            ->get(route('orders.show', $order))
            ->assertOk()
            ->assertDontSee('Lokasi pengambilan')
            ->assertDontSee('Buka di Google Maps');
    }

    public function test_umkm_private_contact_and_bank_fields_are_not_exposed_to_buyer(): void
    {
        [$buyer, $umkm, $order] = $this->makeOrder(['status' => Order::STATUS_CONFIRMED]);

        $this->actingAs($buyer)
            ->get(route('orders.show', $order))
            ->assertOk()
            ->assertDontSee($umkm->whatsapp)
            ->assertDontSee($umkm->email)
            ->assertDontSee($umkm->bank_name)
            ->assertDontSee($umkm->account_name)
            ->assertDontSee($umkm->account_number);
    }

    public function test_umkm_address_with_html_is_escaped(): void
    {
        [$buyer, , $order] = $this->makeOrder(
            ['status' => Order::STATUS_CONFIRMED],
            ['address' => 'Jl. Aman <b>x</b>']
        );

        $this->actingAs($buyer)
            ->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee('Jl. Aman <b>x</b>')
            ->assertDontSee('Jl. Aman <b>x</b>', false);
    }

    public function test_other_buyer_cannot_view_order(): void
    {
        [, , $order] = $this->makeOrder(['status' => Order::STATUS_CONFIRMED]);
        $otherBuyer = User::factory()->create();

        $this->actingAs($otherBuyer)
            ->get(route('orders.show', $order))
            ->assertForbidden();
    }
}
