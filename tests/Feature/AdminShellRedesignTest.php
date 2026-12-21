<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Umkm;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AdminShellRedesignTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
        Mail::fake();
    }

    public function test_admin_sees_the_shared_shell_on_dashboard_order_list_and_order_detail(): void
    {
        $order = $this->createOrder(User::factory()->create());
        $admin = User::factory()->create(['name' => 'Admin', 'role' => User::ROLE_ADMIN]);
        $this->actingAs($admin);

        foreach ($this->adminUrls($order) as $url) {
            $this->get($url)->assertOk()->assertSeeText([
                'PANEL ADMIN',
                'Kelola Pesanan',
                'Pengembalian Dana',
                'Lihat website',
                'Keluar',
            ]);
        }
    }

    public function test_non_admins_cannot_access_the_admin_pages_even_for_their_own_order(): void
    {
        $buyer = User::factory()->create();
        $order = $this->createOrder($buyer);

        foreach ($this->adminUrls($order) as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }

        $this->actingAs($buyer);

        foreach ($this->adminUrls($order) as $url) {
            $this->get($url)->assertForbidden();
        }
    }

    private function createOrder(User $buyer): Order
    {
        return Order::create([
            'user_id' => $buyer->id,
            'umkm_id' => Umkm::factory()->create()->id,
            'order_number' => 'TL-ADMIN-SHELL',
            'subtotal' => 22000,
            'shipping_cost' => 0,
            'delivery_method' => Order::DELIVERY_METHOD_PICKUP,
            'delivery_address' => 'Ambil di UMKM',
            'recipient_name' => $buyer->name,
            'recipient_phone' => '081234567890',
            'payment_method' => Order::PAYMENT_METHOD_TRANSFER,
            'status' => Order::STATUS_PENDING_PAYMENT,
            'payment_deadline' => now()->addDay(),
        ]);
    }

    private function adminUrls(Order $order): array
    {
        return [
            route('admin.dashboard'),
            route('admin.orders.index'),
            route('admin.orders.show', $order),
        ];
    }
}
