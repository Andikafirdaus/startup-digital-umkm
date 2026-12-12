<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RefundTest extends TestCase
{
    use RefreshDatabase;

    private function order(string $status = 'cancelled', string $paymentStatus = 'verified'): Order
    {
        $buyer = User::factory()->create();
        $order = Order::create(['user_id' => $buyer->id, 'order_number' => 'TL-'.fake()->unique()->numerify('########'), 'subtotal' => 50000, 'shipping_cost' => 5000, 'delivery_method' => 'pickup', 'recipient_name' => 'Pembeli', 'recipient_phone' => '08123456789', 'payment_method' => 'transfer', 'status' => $status, 'completed_at' => $status === 'completed' ? now() : null]);
        Payment::create(['order_id' => $order->id, 'payment_method' => 'transfer', 'amount' => 55000, 'status' => $paymentStatus]);

        return $order;
    }

    private function data(): array
    {
        return ['reason' => 'Barang rusak saat diterima', 'bank_name' => 'Bank Uji', 'account_name' => 'Pembeli', 'account_number' => '00123456789', 'amount' => 999999999];
    }

    private function requestRefund(Order $order): Refund
    {
        $this->actingAs($order->user)->post(route('orders.refund', $order), $this->data())->assertSessionHasNoErrors()->assertSessionHas('success');

        return $order->refunds()->latest('id')->firstOrFail();
    }

    private function admin(): User
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => User::ROLE_ADMIN])->save();

        return $admin;
    }

    public function test_paid_cancelled_order_can_request_once_with_server_amount(): void
    {
        $order = $this->order();
        $refund = $this->requestRefund($order);
        $this->assertSame(55000, $refund->amount);
        $this->assertSame('00123456789', $refund->account_number);
        $this->post(route('orders.refund', $order), $this->data())->assertSessionHasErrors('refund');
        $this->assertDatabaseCount('refunds', 1);
        $this->assertSame('cancelled', $order->fresh()->status);
        $this->assertDatabaseHas('order_status_histories', ['order_id' => $order->id, 'changed_by' => $order->user_id, 'note' => 'Pengembalian dana diajukan']);
        $this->get(route('orders.show', $order))->assertOk()->assertSee('Menunggu ditinjau')->assertSee('00123456789');
    }

    public function test_unpaid_or_unfinished_orders_cannot_request_refund(): void
    {
        foreach ([['cancelled', 'pending'], ['cancelled', 'cancelled'], ['completed', 'cod_pending'], ['processing', 'verified']] as [$status, $payment]) {
            $order = $this->order($status, $payment);
            $this->actingAs($order->user)->post(route('orders.refund', $order), $this->data())->assertSessionHasErrors('refund');
        }
        $this->assertDatabaseCount('refunds', 0);
    }

    public function test_completed_order_refund_window_and_cod_received(): void
    {
        $this->travelTo(now()->startOfSecond());
        config(['topleslokal.refund_window_days' => 3]);
        $order = $this->order('completed', 'cod_received');
        $this->travel(3)->days();
        $this->requestRefund($order);
        $late = $this->order('completed');
        $this->travel(3)->days();
        $this->travel(1)->seconds();
        $this->actingAs($late->user)->post(route('orders.refund', $late), $this->data())->assertSessionHasErrors('refund');
    }

    public function test_admin_approves_then_completes_with_private_proof_and_no_order_changes(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        $order = $this->order();
        $refund = $this->requestRefund($order);
        $admin = $this->admin();
        $this->actingAs($admin)->get(route('admin.refunds.index', ['status' => 'requested']))->assertOk()->assertSee($order->order_number);
        $this->get(route('admin.refunds.show', $refund))->assertOk()->assertSee('00123456789');
        $this->post(route('admin.refunds.update', $refund), ['decision' => 'complete', 'proof_file' => UploadedFile::fake()->image('bukti.jpg')])->assertSessionHasErrors('refund');
        $this->assertSame('requested', $refund->fresh()->status);
        $this->assertCount(0, Storage::disk('local')->allFiles());
        $this->post(route('admin.refunds.update', $refund), ['decision' => 'approve'])->assertSessionHas('success');
        $this->post(route('admin.refunds.update', $refund), ['decision' => 'approve'])->assertSessionHasErrors('refund');
        $this->post(route('admin.refunds.update', $refund), ['decision' => 'complete'])->assertSessionHasErrors('proof_file');
        $this->post(route('admin.refunds.update', $refund), ['decision' => 'complete', 'proof_file' => UploadedFile::fake()->image('bukti.jpg')])->assertSessionHas('success');
        $refund->refresh();
        $this->assertSame('completed', $refund->status);
        $this->assertNotNull($refund->processed_at);
        $this->assertNotNull($refund->completed_at);
        Storage::disk('local')->assertExists($refund->proof_path);
        Storage::disk('public')->assertMissing($refund->proof_path);
        $this->get(route('refunds.proof', $refund))->assertOk();
        $this->actingAs($order->user)->get(route('refunds.proof', $refund))->assertOk();
        $this->post(route('orders.refund', $order), $this->data())->assertSessionHasErrors('refund');
        $this->actingAs(User::factory()->create())->get(route('refunds.proof', $refund))->assertForbidden();
        $this->get(route('orders.show', $order))->assertForbidden();
        $this->assertSame('cancelled', $order->fresh()->status);
        $this->assertSame('verified', $order->payment->status);
        $this->assertDatabaseHas('order_status_histories', ['order_id' => $order->id, 'changed_by' => $admin->id, 'note' => 'Pengembalian dana disetujui']);
        $this->assertDatabaseHas('order_status_histories', ['order_id' => $order->id, 'changed_by' => $admin->id, 'note' => 'Pengembalian dana selesai']);
        $this->actingAs($admin)->post(route('admin.refunds.update', $refund), ['decision' => 'complete', 'proof_file' => UploadedFile::fake()->image('ganda.png')])->assertSessionHasErrors('refund');
        $this->assertCount(1, Storage::disk('local')->allFiles());
    }

    public function test_guests_and_other_buyers_cannot_access_refund_actions(): void
    {
        $order = $this->order();
        $this->post(route('orders.refund', $order), $this->data())->assertRedirect(route('login'));
        $this->get(route('admin.refunds.index'))->assertRedirect(route('login'));
        $refund = $this->requestRefund($order);
        $this->actingAs(User::factory()->create())->post(route('orders.refund', $order), $this->data())->assertForbidden();
        $this->get(route('admin.refunds.index'))->assertForbidden();
        $this->get(route('admin.refunds.show', $refund))->assertForbidden();
        $this->post(route('admin.refunds.update', $refund), ['decision' => 'approve'])->assertForbidden();
        $this->app['auth']->forgetGuards();
        $this->get(route('refunds.proof', $refund))->assertRedirect(route('login'));
    }

    public function test_refund_form_validation_and_escaping(): void
    {
        $order = $this->order();
        foreach (['1234', str_repeat('1', 31), '1234a', '+621234', '123 456'] as $number) {
            $this->actingAs($order->user)->post(route('orders.refund', $order), array_replace($this->data(), ['account_number' => $number]))->assertSessionHasErrors('account_number');
        }
        foreach (['', 'pendek', str_repeat('a', 501)] as $reason) {
            $this->post(route('orders.refund', $order), array_replace($this->data(), ['reason' => $reason]))->assertSessionHasErrors('reason');
        }
        $this->assertDatabaseCount('refunds', 0);
        $data = array_replace($this->data(), ['reason' => '<script>alert(1)</script>']);
        $this->post(route('orders.refund', $order), $data)->assertSessionHas('success');
        $this->get(route('orders.show', $order))->assertOk()->assertSee('&lt;script&gt;', false)->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_refund_upload_rejects_invalid_type_and_oversized_file(): void
    {
        Storage::fake('local');
        $refund = $this->requestRefund($this->order());
        $this->actingAs($this->admin())->post(route('admin.refunds.update', $refund), ['decision' => 'approve'])->assertSessionHas('success');
        foreach ([UploadedFile::fake()->create('virus.txt', 10, 'text/plain'), UploadedFile::fake()->create('grosse.pdf', 5121, 'application/pdf')] as $file) {
            $this->post(route('admin.refunds.update', $refund), ['decision' => 'complete', 'proof_file' => $file])->assertSessionHasErrors('proof_file');
        }
        $this->assertSame('approved', $refund->fresh()->status);
        $this->assertCount(0, Storage::disk('local')->allFiles());
    }

    public function test_rejection_requires_note_and_allows_new_request(): void
    {
        $order = $this->order();
        $refund = $this->requestRefund($order);
        $admin = $this->admin();
        $this->actingAs($admin)->post(route('admin.refunds.update', $refund), ['decision' => 'reject'])->assertSessionHasErrors('admin_note');
        $this->post(route('admin.refunds.update', $refund), ['decision' => 'reject', 'admin_note' => 'Mohon lengkapi alasan kerusakan'])->assertSessionHas('success');
        $this->assertSame('rejected', $refund->fresh()->status);
        $this->requestRefund($order);
        $this->assertDatabaseCount('refunds', 2);
    }
}
