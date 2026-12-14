<?php

namespace Tests\Feature;

use App\Mail\{NewOrderAdminMail, OrderConfirmedUmkmMail};
use App\Models\{Cart, CartItem, Order, OrderItem, Payment, Product, StoreSetting, User};
use App\Services\OrderService;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\{DB, Http, Mail};
use Tests\TestCase;

class OrderEmailTest extends TestCase
{
    use DatabaseMigrations;

    private function admin(): User
    {
        return User::factory()->create(['role' => User::ROLE_ADMIN]);
    }

    private function checkout(int $groups = 1, string $method = 'transfer'): void
    {
        $buyer = User::factory()->create();
        $cart = Cart::create(['user_id' => $buyer->id]);
        foreach (range(1, $groups) as $group) {
            $product = Product::factory()->create();
            CartItem::create(['cart_id' => $cart->id, 'product_id' => $product->id, 'quantity' => 2, 'price' => $product->price]);
        }
        $this->actingAs($buyer)->post(route('checkout.store'), [
            'delivery_method' => 'pickup', 'recipient_name' => 'Ibu Pembeli',
            'recipient_phone' => '081234567890', 'payment_method' => $method,
        ])->assertSessionHasNoErrors()->assertSessionHas('success')->assertSessionMissing('error');
    }

    private function order(string $method = 'transfer', string $status = 'payment_review', string $delivery = 'delivery'): Order
    {
        $product = Product::factory()->create();
        $product->umkm->update(['email' => 'dapur@example.test']);
        $order = Order::create([
            'user_id' => User::factory()->create()->id, 'umkm_id' => $product->umkm_id,
            'order_number' => fake()->uuid(), 'subtotal' => 44000, 'shipping_cost' => $delivery === 'delivery' ? 5000 : 0,
            'delivery_method' => $delivery, 'delivery_address' => 'Alamat privat penerima',
            'recipient_name' => '<script>alert(1)</script>', 'recipient_phone' => '081234567890',
            'notes' => 'Tanpa pedas', 'payment_method' => $method, 'status' => $status, 'payment_deadline' => now()->addDay(),
        ]);
        OrderItem::create(['order_id' => $order->id, 'product_id' => $product->id,
            'product_name' => 'Kue <script>alert(2)</script>', 'base_price' => 20000,
            'price' => 22000, 'quantity' => 2, 'subtotal' => 44000]);
        Payment::create(['order_id' => $order->id, 'payment_method' => $method,
            'amount' => $order->getTotal(), 'status' => $method === 'cod' ? 'cod_pending' : 'waiting_verification']);

        return $order;
    }

    public function test_single_checkout_sends_only_one_admin_mail_after_commit(): void
    {
        $admin = $this->admin();
        $this->checkout();
        Mail::assertSent(NewOrderAdminMail::class, fn ($mail) => $mail->hasTo($admin->email) && DB::transactionLevel() === 0);
        Mail::assertSent(NewOrderAdminMail::class, 1);
        Mail::assertNotSent(OrderConfirmedUmkmMail::class);
        Mail::assertNothingQueued();
        Http::assertNothingSent();
    }

    public function test_split_checkout_sends_two_separate_emails_per_admin(): void
    {
        $admins = [$this->admin(), $this->admin()];
        $this->checkout(2);
        Mail::assertSent(NewOrderAdminMail::class, 4);
        foreach ($admins as $admin) {
            foreach (Order::all() as $order) {
                Mail::assertSent(NewOrderAdminMail::class, fn ($mail) => $mail->hasTo($admin->email) && $mail->order->id === $order->id);
            }
        }
        Mail::assertNotSent(OrderConfirmedUmkmMail::class);
    }

    public function test_transfer_verification_sends_exactly_one_umkm_email(): void
    {
        $order = $this->order();
        $this->actingAs($this->admin())->post(route('admin.orders.payment', $order), ['decision' => 'verify'])
            ->assertSessionHas('success')->assertSessionMissing('error');
        $this->assertSame('confirmed', $order->refresh()->status);
        Mail::assertSent(OrderConfirmedUmkmMail::class, fn ($mail) => $mail->hasTo('dapur@example.test') && DB::transactionLevel() === 0);
        $this->post(route('admin.orders.payment', $order), ['decision' => 'verify'])->assertSessionHas('error');
        Mail::assertSent(OrderConfirmedUmkmMail::class, 1);
        Mail::assertNotSent(NewOrderAdminMail::class);
    }

    public function test_missing_or_invalid_umkm_email_is_silently_skipped(): void
    {
        foreach ([null, '', 'bukan-email'] as $email) {
            $order = $this->order();
            $order->umkm->update(['email' => $email]);
            OrderService::transition($order, 'confirmed');
            $this->assertSame('confirmed', $order->refresh()->status);
        }
        Mail::assertNothingSent();
    }

    public function test_payment_verified_also_sends_but_rejected_cancellation_does_not_resend(): void
    {
        $order = $this->order('transfer', 'payment_verified');
        OrderService::transition($order, 'confirmed');
        Mail::assertSent(OrderConfirmedUmkmMail::class, 1);
        OrderService::transition($order, 'cancellation_requested', null, null, ['status_before_cancellation' => 'confirmed']);
        $this->actingAs($this->admin())->post(route('admin.orders.cancellation', $order), ['decision' => 'reject'])
            ->assertSessionHas('success');
        $this->assertSame('confirmed', $order->refresh()->status);
        Mail::assertSent(OrderConfirmedUmkmMail::class, 1);
    }

    public function test_failed_transition_and_outer_rollback_send_no_email(): void
    {
        $order = $this->order('transfer', 'pending_payment');
        try {
            OrderService::transition($order, 'confirmed');
            $this->fail('Transisi ilegal harus ditolak.');
        } catch (\RuntimeException) {
            $this->assertSame('pending_payment', $order->refresh()->status);
        }
        $order = $this->order();
        try {
            DB::transaction(function () use ($order) {
                OrderService::transition($order, 'confirmed');
                Mail::assertNothingSent();
                throw new \RuntimeException('Rollback pengujian');
            });
        } catch (\RuntimeException $exception) {
            $this->assertSame('Rollback pengujian', $exception->getMessage());
        }
        $this->assertSame('payment_review', $order->refresh()->status);
        Mail::assertNothingSent();
        // Commit berikutnya tidak boleh menjalankan callback transaksi yang dibatalkan.
        DB::transaction(fn () => $order->update(['notes' => 'Setelah rollback']));
        Mail::assertNothingSent();
    }

    public function test_checkout_outer_rollback_sends_no_admin_email(): void
    {
        $this->admin();
        DB::beginTransaction();
        try {
            $this->checkout(2);
            $this->assertSame(1, DB::transactionLevel());
            Mail::assertNothingSent();
        } finally {
            DB::rollBack();
        }
        $this->assertDatabaseCount('orders', 0);
        DB::transaction(fn () => User::factory()->create());
        Mail::assertNothingSent();
    }

    public function test_mail_failure_does_not_fail_checkout_or_transition_and_other_admin_is_still_notified(): void
    {
        $first = $this->admin();
        $second = $this->admin();
        $pending = \Mockery::mock(\Illuminate\Mail\PendingMail::class);
        $pending->shouldReceive('send')->once()->with(\Mockery::type(NewOrderAdminMail::class));
        Mail::shouldReceive('to')->once()->with($first->email)->andThrow(new \RuntimeException('SMTP gagal'));
        Mail::shouldReceive('to')->once()->with($second->email)->andReturn($pending);
        Mail::shouldReceive('to')->once()->with('dapur@example.test')->andThrow(new \RuntimeException('SMTP UMKM gagal'));
        $this->checkout();
        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('cart_items', 0);
        $order = $this->order('cod', 'awaiting_confirmation');
        $this->actingAs($first)->post(route('admin.orders.cod-confirmation', $order), ['decision' => 'confirm'])
            ->assertSessionHas('success')->assertSessionMissing('error');
        $this->assertSame('confirmed', $order->refresh()->status);
        $this->assertSame(1, $order->statusHistories()->where('status', 'confirmed')->count());
    }

    public function test_cod_confirmation_sends_one_umkm_email(): void
    {
        $order = $this->order('cod', 'awaiting_confirmation');
        $this->actingAs($this->admin())->post(route('admin.orders.cod-confirmation', $order), ['decision' => 'confirm'])
            ->assertSessionHas('success')->assertSessionMissing('error');
        Mail::assertSent(OrderConfirmedUmkmMail::class, 1);
        $this->assertSame('confirmed', $order->refresh()->status);
    }

    public function test_mail_contents_escape_xss_and_umkm_mail_omits_admin_bank_and_matches_delivery_pickup_rules(): void
    {
        StoreSetting::firstOrFail()->update([
            'payment_bank_name' => 'Bank Rahasia Admin',
            'payment_account_name' => 'Pemilik Rahasia Admin',
            'payment_account_number' => '8888777766665555',
        ]);
        $cod = $this->order('cod', 'awaiting_confirmation', 'delivery');
        $cod->user->update(['name' => 'Pembeli <script>alert(0)</script>']);
        $adminMail = new NewOrderAdminMail($cod);
        $adminMail->assertHasSubject('[Toples Lokal] Pesanan baru #'.$cod->order_number);
        $adminHtml = $adminMail->render();
        foreach ([$cod->order_number, 'Kue &lt;script&gt;alert(2)&lt;/script&gt;', '&lt;script&gt;alert(1)&lt;/script&gt;', 'Pembeli &lt;script&gt;alert(0)&lt;/script&gt;', 'Perlu dikonfirmasi admin', 'Rp49.000', route('admin.orders.show', $cod)] as $text) {
            $this->assertStringContainsString($text, $adminHtml);
        }
        $this->assertStringNotContainsString('<script>', $adminHtml);
        $umkmMail = new OrderConfirmedUmkmMail($cod);
        $umkmMail->assertHasSubject('[Toples Lokal] Pesanan siap diproses #'.$cod->order_number);
        $umkmHtml = $umkmMail->render();
        foreach ([$cod->order_number, 'Kue &lt;script&gt;alert(2)&lt;/script&gt;', 'Alamat privat penerima', 'Tanpa pedas', 'TAGIH tunai ke pembeli sebesar Rp49.000', 'setor selisih mark-up Rp4.000', 'Rp40.000', 'wa.me/'] as $text) {
            $this->assertStringContainsString($text, $umkmHtml);
        }
        foreach (['<script>', 'Bank Rahasia Admin', 'Pemilik Rahasia Admin', '8888777766665555'] as $forbidden) {
            $this->assertStringNotContainsString($forbidden, $umkmHtml);
        }
        $pickup = $this->order('transfer', 'confirmed', 'pickup');
        $pickupHtml = (new OrderConfirmedUmkmMail($pickup))->render();
        foreach (['&lt;script&gt;alert(1)&lt;/script&gt;', '081234567890', 'Tanpa pedas', 'sudah dibayar ke admin'] as $text) {
            $this->assertStringContainsString($text, $pickupHtml);
        }
        $this->assertStringNotContainsString('Alamat privat penerima', $pickupHtml);
    }

    public function test_admin_order_detail_shows_email_status_hint(): void
    {
        $order = $this->order('transfer', 'confirmed');
        $this->actingAs($this->admin())->get(route('admin.orders.show', $order))
            ->assertOk()->assertSee('Email otomatis terkirim ke dapur@example.test');
        $order->umkm->update(['email' => null]);
        $this->get(route('admin.orders.show', $order))
            ->assertOk()->assertSee('UMKM belum punya email: teruskan lewat WhatsApp.');
    }
}
