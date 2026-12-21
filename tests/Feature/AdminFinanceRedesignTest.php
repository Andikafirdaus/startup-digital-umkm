<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\Umkm;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AdminFinanceRedesignTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
        Mail::fake();
    }

    public function test_admin_can_open_finance_and_delivery_pages(): void
    {
        $this->actingAs(User::factory()->create(['role' => User::ROLE_ADMIN]));

        foreach ($this->indexPages() as $route => $headings) {
            $this->get(route($route))->assertOk()->assertSeeText(['PANEL ADMIN', ...$headings]);
        }
    }

    public function test_admin_can_review_a_refund_and_open_an_umkm_report(): void
    {
        $buyer = User::factory()->create();
        $umkm = Umkm::factory()->create();
        $order = Order::create([
            'user_id' => $buyer->id,
            'umkm_id' => $umkm->id,
            'order_number' => 'TL-FINANCE-REFUND',
            'subtotal' => 25000,
            'shipping_cost' => 0,
            'delivery_method' => Order::DELIVERY_METHOD_PICKUP,
            'recipient_name' => $buyer->name,
            'recipient_phone' => '081234567890',
            'payment_method' => Order::PAYMENT_METHOD_TRANSFER,
            'status' => Order::STATUS_CANCELLED,
        ]);
        $payment = Payment::create([
            'order_id' => $order->id,
            'payment_method' => Order::PAYMENT_METHOD_TRANSFER,
            'amount' => 25000,
            'status' => Payment::STATUS_VERIFIED,
        ]);
        $refund = Refund::create([
            'order_id' => $order->id,
            'payment_id' => $payment->id,
            'user_id' => $buyer->id,
            'amount' => 25000,
            'reason' => 'Pesanan dibatalkan',
            'bank_name' => 'Bank Uji',
            'account_name' => $buyer->name,
            'account_number' => '00123456789',
            'status' => Refund::STATUS_REQUESTED,
            'requested_at' => now(),
        ]);

        $this->actingAs(User::factory()->create(['role' => User::ROLE_ADMIN]));
        $this->get(route('admin.refunds.index'))->assertOk()->assertSeeText([$order->order_number, 'Tinjau']);
        $this->get(route('admin.refunds.show', $refund))->assertOk()
            ->assertSeeText(['PANEL ADMIN', 'Pengembalian Dana', '00123456789', 'Setujui pengembalian dana']);
        $this->get(route('admin.reports.show', $umkm))->assertOk()
            ->assertSeeText(['PANEL ADMIN', 'Laporan UMKM:', $umkm->name, 'Riwayat penyelesaian']);
    }

    public function test_finance_and_delivery_pages_remain_admin_only(): void
    {
        foreach (array_keys($this->indexPages()) as $route) {
            $this->get(route($route))->assertRedirect(route('login'));
        }

        $this->actingAs(User::factory()->create());

        foreach (array_keys($this->indexPages()) as $route) {
            $this->get(route($route))->assertForbidden();
        }
    }

    private function indexPages(): array
    {
        return [
            'admin.refunds.index' => ['Pengembalian Dana'],
            'admin.reports.index' => ['Laporan per UMKM'],
            'admin.delivery-settings.index' => ['Persentase mark up harga', 'Zona dan tarif ongkir'],
        ];
    }
}
