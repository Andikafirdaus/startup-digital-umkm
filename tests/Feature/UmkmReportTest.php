<?php

namespace Tests\Feature;

use App\Models\{Order, OrderItem, Payment, Product, Refund, Umkm, UmkmSettlement, User};
use App\Services\UmkmReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UmkmReportTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => User::ROLE_ADMIN]);
    }

    private function makeOrder(?Umkm $umkm, string $method, int $selling, int $base, int $shipping, array $overrides = []): Order
    {
        $product = Product::factory()->create();
        $order = Order::create(array_merge([
            'user_id' => User::factory()->create()->id, 'umkm_id' => $umkm?->id,
            'order_number' => fake()->uuid(), 'subtotal' => $selling, 'shipping_cost' => $shipping,
            'delivery_method' => 'delivery', 'recipient_name' => 'Pembeli', 'recipient_phone' => '081234567890',
            'delivery_address' => 'Pontang', 'payment_method' => $method, 'status' => Order::STATUS_COMPLETED,
            'completed_at' => now(),
        ], $overrides));
        OrderItem::create([
            'order_id' => $order->id, 'product_id' => $product->id, 'product_name' => 'Kue',
            'price' => $selling, 'base_price' => $base, 'quantity' => 1, 'subtotal' => $selling,
        ]);
        return $order;
    }

    public function test_dashboard_empty_and_non_admin_access(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($this->admin())->get(route('admin.dashboard'))->assertOk()
            ->assertSee('Belum ada penjualan selesai bulan ini')->assertSee('Stok Menipis');
    }

    public function test_dashboard_month_eligibility_netting_and_settlements(): void
    {
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-11-15 12:00:00', 'Asia/Jakarta'));
        $a = Umkm::factory()->create(['name' => 'UMKM A']);
        $b = Umkm::factory()->create(['name' => 'UMKM B']);
        $this->makeOrder($a, 'transfer', 22000, 20000, 8000);
        $this->makeOrder($a, 'cod', 11000, 10000, 5000);
        $this->makeOrder($b, 'cod', 11000, 10000, 5000);
        $old = $this->makeOrder($a, 'transfer', 55000, 50000, 0, ['completed_at' => '2026-10-31 23:59:59']);
        app(UmkmReportService::class)->settle($a, '2026-10-01', '2026-10-31', $this->admin());
        $this->assertNotNull($old->fresh()->settlement_id);
        $this->makeOrder($a, 'transfer', 99000, 90000, 0, ['status' => 'processing']);
        $this->makeOrder(null, 'transfer', 99000, 90000, 0);
        $this->makeOrder($a, 'transfer', 99000, 0, 0);
        foreach (['approved', 'completed'] as $status) {
            $order = $this->makeOrder($a, 'transfer', 99000, 90000, 0);
            $this->makeRefund($order, $status);
        }
        $summary = app(UmkmReportService::class)->dashboardSummary();
        $this->assertSame(44000, $summary['month']['sales']);
        $this->assertSame(4000, $summary['month']['admin_income']);
        $this->assertSame(3, $summary['month']['orders_count']);
        $this->assertSame(27000, $summary['to_umkm']);
        $this->assertSame(1000, $summary['to_admin']);
        $this->assertSame(['UMKM A', 'UMKM B'], $summary['top_umkm']->pluck('name')->all());
        $this->actingAs($this->admin())->get(route('admin.dashboard'))->assertOk()->assertSee('Rp44.000')
            ->assertSee('Rp4.000')->assertSee('Rp27.000')->assertSee('Rp1.000')->assertSee('role="img"', false);
    }

    private function makeRefund(Order $order, string $status): void
    {
        $payment = Payment::create(['order_id' => $order->id, 'payment_method' => 'cod', 'amount' => 22000, 'status' => 'cod_received']);
        Refund::create(['order_id' => $order->id, 'payment_id' => $payment->id, 'user_id' => $order->user_id,
            'amount' => 22000, 'reason' => 'Rusak', 'bank_name' => 'Bank', 'account_name' => 'A',
            'account_number' => '123456', 'status' => $status, 'requested_at' => now()]);
    }

    public function test_dashboard_actions_and_cancellation_tab(): void
    {
        $umkm = Umkm::factory()->create();
        foreach (['awaiting_confirmation' => 1, 'payment_review' => 2, 'cancellation_requested' => 3,
            'confirmed' => 4, 'pending_payment' => 5] as $status => $count) {
            for ($i = 0; $i < $count; $i++) {
                $this->makeOrder($umkm, 'cod', 11000, 10000, 0, ['status' => $status]);
            }
        }
        $forwarded = $this->makeOrder($umkm, 'cod', 11000, 10000, 0, ['status' => 'confirmed', 'forwarded_at' => now()]);
        $this->makeOrder($umkm, 'cod', 11000, 10000, 0, ['status' => 'payment_rejected']);
        foreach (['requested', 'requested', 'approved', 'completed', 'rejected'] as $status) {
            $this->makeRefund($this->makeOrder($umkm, 'cod', 11000, 10000, 0), $status);
        }
        Product::factory()->create(['stock' => 5]);
        Product::factory()->create(['stock' => 0]);
        Product::factory()->create(['sales_type' => 'preorder', 'stock' => 1]);
        $response = $this->actingAs($this->admin())->get(route('admin.dashboard'))->assertOk();
        $this->assertSame([1, 2, 3, 2, 4, 5, 2], array_column($response->viewData('actionItems'), 'count'));
        $response->assertSee(route('admin.refunds.index'), false)->assertSee('bg-amber-50');
        $tab = $this->get(route('admin.orders.index', ['tab' => 'cancellation_requested']))->assertOk();
        $this->assertSame(3, $tab->viewData('counts')['cancellation_requested']);
        $this->assertSame(3, $tab->viewData('orders')->total());
        foreach ($tab->viewData('orders') as $order) $this->assertSame('cancellation_requested', $order->status);
        $tab->assertDontSee($forwarded->order_number);
    }

    public function test_daily_sales_wib_midnight_and_zero_days(): void
    {
        $umkm = Umkm::factory()->create();
        // Datetimes are stored as local WIB, as in the existing report tests.
        $before = \Illuminate\Support\Carbon::parse('2026-11-01 16:59:59', 'UTC')->setTimezone('Asia/Jakarta');
        $after = \Illuminate\Support\Carbon::parse('2026-11-01 17:00:00', 'UTC')->setTimezone('Asia/Jakarta');
        $this->makeOrder($umkm, 'transfer', 22000, 20000, 8000, ['completed_at' => $before]);
        $this->makeOrder($umkm, 'cod', 11000, 10000, 5000, ['completed_at' => $after]);
        $this->makeOrder($umkm, 'cod', 99000, 10000, 0, ['completed_at' => '2026-10-31 23:59:59']);
        $daily = app(UmkmReportService::class)->dailySales('2026-11-01', '2026-11-03');
        $this->assertSame([
            '2026-11-01' => ['sales' => 22000, 'admin_income' => 2000],
            '2026-11-02' => ['sales' => 11000, 'admin_income' => 1000],
            '2026-11-03' => ['sales' => 0, 'admin_income' => 0],
        ], $daily);
    }

    public function test_dashboard_rankings_snapshots_and_fixed_query_count(): void
    {
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-11-15 12:00:00', 'Asia/Jakarta'));
        for ($i = 1; $i <= 6; $i++) {
            $umkm = Umkm::factory()->create(['name' => 'Usaha '.$i]);
            $order = $this->makeOrder($umkm, 'transfer', $i * 11000, 10000, 0);
            $order->items()->update(['product_name' => 'Snapshot '.$i, 'quantity' => $i]);
        }
        \Illuminate\Support\Facades\DB::enableQueryLog();
        \Illuminate\Support\Facades\DB::flushQueryLog();
        $summary = app(UmkmReportService::class)->dashboardSummary();
        $queries = \Illuminate\Support\Facades\DB::getQueryLog();
        \Illuminate\Support\Facades\DB::disableQueryLog();
        $this->assertCount(3, $queries);
        $this->assertCount(30, $summary['daily']);
        $this->assertSame(['Usaha 6', 'Usaha 5', 'Usaha 4', 'Usaha 3', 'Usaha 2'], $summary['top_umkm']->pluck('name')->all());
        $this->assertSame(['Snapshot 6', 'Snapshot 5', 'Snapshot 4', 'Snapshot 3', 'Snapshot 2'], $summary['top_products']->pluck('name')->all());
        $this->assertSame([6, 5, 4, 3, 2], $summary['top_products']->pluck('quantity')->all());
        $html = $this->actingAs($this->admin())->get(route('admin.dashboard'))->assertOk()->getContent();
        $this->assertSame(30, substr_count($html, '<rect '));
        $this->assertStringContainsString('height="0"', $html);
        $this->assertStringContainsString('2026-11-15: Rp231.000', $html);
    }

    public function test_business_example_and_inclusive_boundaries(): void
    {
        $umkm = Umkm::factory()->create();
        $this->makeOrder($umkm, 'transfer', 22000, 20000, 8000, ['completed_at' => '2026-11-01 00:00:00']);
        $this->makeOrder($umkm, 'cod', 11000, 10000, 5000, ['completed_at' => '2026-11-30 23:59:59']);
        $this->makeOrder($umkm, 'cod', 99000, 10000, 0, ['completed_at' => '2026-10-31 23:59:59']);
        $this->makeOrder($umkm, 'cod', 99000, 10000, 0, ['completed_at' => '2026-12-01 00:00:00']);
        $sum = app(UmkmReportService::class)->report('2026-11-01', '2026-11-30')['total'];
        $this->assertSame(['orders_count' => 2, 'transfer_count' => 1, 'cod_count' => 1,
            'sales' => 33000, 'umkm_share' => 43000, 'admin_income' => 3000, 'balance' => 27000], $sum);
        $this->actingAs($this->admin())->get(route('admin.reports.index', ['start' => '2026-11-01', 'end' => '2026-11-30']))
            ->assertOk()->assertSee('Admin membayar ke UMKM Rp27.000')->assertSee('Rp43.000')->assertSee('Rp3.000');
    }

    public function test_excludes_legacy_noncompleted_and_refunds(): void
    {
        $umkm = Umkm::factory()->create();
        $this->makeOrder($umkm, 'cod', 22000, 20000, 0, ['status' => 'processing']);
        $this->makeOrder(null, 'cod', 22000, 20000, 0);
        $this->makeOrder($umkm, 'cod', 22000, 0, 0);
        foreach (['approved', 'completed'] as $status) {
            $order = $this->makeOrder($umkm, 'cod', 22000, 20000, 0);
            $payment = Payment::create(['order_id' => $order->id, 'payment_method' => 'cod', 'amount' => 22000, 'status' => 'cod_received']);
            Refund::create(['order_id' => $order->id, 'payment_id' => $payment->id, 'user_id' => $order->user_id,
                'amount' => 22000, 'reason' => 'Rusak', 'bank_name' => 'Bank', 'account_name' => 'A',
                'account_number' => '123456', 'status' => $status, 'requested_at' => now()]);
        }
        $report = app(UmkmReportService::class)->report(null, null);
        $this->assertSame(0, $report['total']['orders_count']);
        $this->assertSame(2, $report['legacy_count']);
        $this->actingAs($this->admin())->get(route('admin.reports.index'))->assertOk()->assertSee('2 pesanan selesai tidak dihitung: data lama tanpa harga UMKM.');
    }

    public function test_negative_even_and_quantity_snapshots(): void
    {
        $umkm = Umkm::factory()->create();
        $this->makeOrder($umkm, 'cod', 15000, 10000, 5000);
        $service = app(UmkmReportService::class);
        $this->assertSame(-5000, $service->report(null, null)['total']['balance']);
        $this->assertSame('UMKM menyetor ke admin Rp5.000', $service::balanceLabel(-5000));
        $order = $this->makeOrder($umkm, 'transfer', 5500, 2500, 0);
        $order->items()->update(['quantity' => 2]);
        $this->assertSame(0, $service->report(null, null)['total']['balance']);
        $this->assertSame('Impas', $service::balanceLabel(0));
    }

    public function test_settle_marks_only_eligible_orders_prevents_double_settle_and_tracks_new_orders(): void
    {
        $umkm = Umkm::factory()->create();
        $other = Umkm::factory()->create();
        $this->makeOrder($umkm, 'transfer', 22000, 20000, 8000, ['completed_at' => '2026-11-10 10:00:00']);
        $this->makeOrder($umkm, 'cod', 11000, 10000, 5000, ['completed_at' => '2026-11-11 10:00:00']);
        $outside = $this->makeOrder($umkm, 'transfer', 22000, 20000, 5000, ['completed_at' => '2026-10-01 10:00:00']);
        $otherOrder = $this->makeOrder($other, 'transfer', 22000, 20000, 5000, ['completed_at' => '2026-11-11 10:00:00']);
        $period = ['start' => '2026-11-01', 'end' => '2026-11-30'];

        $this->actingAs($this->admin())->post(route('admin.reports.settle', ['umkm' => $umkm] + $period), ['note' => 'Batch 1'])
            ->assertSessionHas('success');
        $settlement = UmkmSettlement::sole();
        $this->assertSame([27000, 'admin_pays_umkm', 2, 33000, 43000, 3000], [$settlement->amount, $settlement->direction,
            $settlement->orders_count, $settlement->total_sales, $settlement->total_umkm_share, $settlement->total_admin_income]);
        $this->assertNull($outside->refresh()->settlement_id);
        $this->assertNull($otherOrder->refresh()->settlement_id);
        $this->post(route('admin.reports.settle', ['umkm' => $umkm] + $period))->assertSessionHas('error');
        $this->assertDatabaseCount('umkm_settlements', 1);

        $this->makeOrder($umkm, 'transfer', 22000, 20000, 2000, ['completed_at' => '2026-11-12 10:00:00']);
        $this->get(route('admin.reports.show', ['umkm' => $umkm] + $period))
            ->assertOk()->assertSee('Admin membayar ke UMKM Rp22.000')->assertSee('Batch 1');
    }

    public function test_settlement_directions_and_rollback_are_atomic(): void
    {
        $service = app(UmkmReportService::class);
        $admin = $this->admin();
        foreach (['umkm_pays_admin' => [15000, 10000, 5000], 'even' => [10000, 10000, 0]] as $direction => [$selling, $base, $amount]) {
            $umkm = Umkm::factory()->create();
            $order = $this->makeOrder($umkm, 'cod', $selling, $base, 5000);
            \Illuminate\Support\Facades\DB::beginTransaction();
            $service->settle($umkm, null, null, $admin);
            \Illuminate\Support\Facades\DB::rollBack();
            $this->assertNull($order->fresh()->settlement_id);
            $settlement = $service->settle($umkm, null, null, $admin);
            $this->assertSame($direction, $settlement->direction);
            $this->assertSame($amount, $settlement->amount);
            $this->assertSame($admin->id, $settlement->admin->id);
            $this->assertSame($settlement->id, $order->fresh()->settlement->id);
            $this->assertSame('completed', $order->fresh()->status);
        }
        $this->assertDatabaseCount('umkm_settlements', 2);
    }

    public function test_date_and_note_validation_and_active_menu(): void
    {
        $umkm = Umkm::factory()->create();
        $this->actingAs($this->admin());
        foreach (['index', 'show', 'export'] as $action) {
            $this->get(route('admin.reports.'.$action, ['umkm' => $umkm, 'start' => '2026-12-10', 'end' => '2026-12-01']))
                ->assertSessionHasErrors('end');
        }
        $this->post(route('admin.reports.settle', $umkm), ['note' => str_repeat('a', 301)])->assertSessionHasErrors('note');
        $html = $this->get(route('admin.reports.index'))->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/href="'.preg_quote(route('admin.reports.index'), '/').'"\\s+class="[^"]*bg-terracotta text-white/', $html);
        $this->assertSame('Asia/Jakarta', config('app.timezone'));
    }

    public function test_authorization_sidebar_menu_and_csv_export_with_injection_protection(): void
    {
        $umkm = Umkm::factory()->create(['name' => '=HYPERLINK("http://evil")']);
        $this->makeOrder($umkm, 'transfer', 22000, 20000, 5000);
        foreach ([['get', route('admin.reports.index')], ['get', route('admin.reports.export')],
            ['get', route('admin.reports.show', $umkm)], ['post', route('admin.reports.settle', $umkm)]] as [$method, $url]) {
            $this->$method($url)->assertRedirect(route('login'));
            $this->actingAs(User::factory()->create())->$method($url)->assertForbidden();
            $this->app['auth']->forgetGuards();
        }
        $this->actingAs($this->admin())->get(route('admin.reports.index'))->assertOk()
            ->assertSee('bg-terracotta text-white', false)->assertDontSee('>T7<', false);
        $csv = $this->get(route('admin.reports.export'))->assertOk()->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $this->assertStringContainsString("'=HYPERLINK", $csv);
        $this->assertStringContainsString(';22000;25000;2000;25000;', $csv);
    }
}

