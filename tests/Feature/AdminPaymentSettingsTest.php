<?php

namespace Tests\Feature;

use App\Models\{Cart, CartItem, Order, Product, StoreSetting, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\{Http, Storage};
use Tests\TestCase;

class AdminPaymentSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        Storage::fake('public');
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => User::ROLE_ADMIN]);
    }

    private function data(): array
    {
        return ['payment_bank_name' => 'Bank Admin Uji', 'payment_account_name' => 'Pemilik Admin Uji', 'payment_account_number' => '001122334455'];
    }

    private function order(string $method = 'transfer', string $status = 'pending_payment'): Order
    {
        return Order::create(['user_id' => User::factory()->create()->id, 'order_number' => fake()->uuid(),
            'subtotal' => 44000, 'shipping_cost' => 5000, 'delivery_method' => 'delivery',
            'recipient_name' => 'Ibu', 'recipient_phone' => '081234567890', 'delivery_address' => 'Pontang',
            'payment_method' => $method, 'status' => $status, 'payment_deadline' => now()->addDay()]);
    }

    public function test_admin_saves_replaces_and_removes_public_qris_with_random_filename(): void
    {
        $this->actingAs($this->admin());
        $this->patch(route('admin.delivery-settings.payment'), $this->data() + ['payment_qris' => UploadedFile::fake()->image('nama-asli.png')])->assertSessionHasNoErrors()->assertSessionHas('success');
        $settings = StoreSetting::firstOrFail();
        $firstPath = $settings->payment_qris_path;
        $this->assertStringStartsWith('qris/', $firstPath);
        $this->assertStringNotContainsString('nama-asli', $firstPath);
        Storage::disk('public')->assertExists($firstPath);
        $this->assertDatabaseHas('store_settings', $this->data());
        $this->get(route('admin.delivery-settings.index'))->assertOk()->assertSee('Rekening &amp; QRIS Pembayaran', false)->assertSee('Hapus QRIS');
        $this->patch(route('admin.delivery-settings.payment'), $this->data() + ['payment_qris' => UploadedFile::fake()->image('baru.jpg')])->assertSessionHasNoErrors();
        Storage::disk('public')->assertMissing($firstPath);
        $secondPath = $settings->refresh()->payment_qris_path;
        Storage::disk('public')->assertExists($secondPath);
        $this->patch(route('admin.delivery-settings.payment'), $this->data() + ['remove_qris' => 1])->assertSessionHasNoErrors();
        Storage::disk('public')->assertMissing($secondPath);
        $this->assertNull($settings->refresh()->payment_qris_path);
    }

    public function test_admin_payment_validation_and_access_control(): void
    {
        $url = route('admin.delivery-settings.payment');
        $this->patch($url, $this->data())->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())->patch($url, $this->data())->assertForbidden();
        $this->actingAs($this->admin());
        foreach (['abc12', '1234', str_repeat('1', 31)] as $number) {
            $this->patch($url, array_replace($this->data(), ['payment_account_number' => $number]))->assertSessionHasErrors('payment_account_number');
        }
        foreach ([UploadedFile::fake()->create('faux.txt', 10, 'text/plain'), UploadedFile::fake()->image('besar.png')->size(2049)] as $file) {
            $this->patch($url, $this->data() + ['payment_qris' => $file])->assertSessionHasErrors('payment_qris');
        }
        $this->assertCount(0, Storage::disk('public')->allFiles());
    }

    public function test_payment_destination_shown_only_for_unpaid_transfer_and_never_umkm_bank(): void
    {
        config(['filesystems.disks.public.url' => 'http://localhost:8000/storage']);
        StoreSetting::firstOrFail()->update($this->data() + ['payment_qris_path' => 'qris/uji.png']);
        Storage::disk('public')->put('qris/uji.png', UploadedFile::fake()->image('uji.png')->get());
        $product = Product::factory()->create();
        $product->umkm->update(['bank_name' => 'Bank UMKM Rahasia', 'account_name' => 'Pemilik UMKM Rahasia', 'account_number' => '9999888877776666']);
        foreach (['pending_payment', 'payment_rejected'] as $status) {
            $order = $this->order('transfer', $status);
            $order->update(['umkm_id' => $product->umkm_id]);
            $this->actingAs($order->user)->get('http://127.0.0.1:8000/orders/'.$order->id)->assertOk()->assertSee('Bank Admin Uji')->assertSee('Pemilik Admin Uji')->assertSee('001122334455')->assertSee('Rp49.000')->assertSee('src="http://127.0.0.1:8000/storage/qris/uji.png"', false)->assertDontSee('src="http://localhost', false)->assertSee('Salin')->assertDontSee('Bank UMKM Rahasia')->assertDontSee('9999888877776666');
        }
        $cod = $this->order('cod');
        $this->actingAs($cod->user)->get(route('orders.show', $cod))->assertOk()->assertDontSee('Bank Admin Uji')->assertDontSee('001122334455');
        $cart = Cart::create(['user_id' => $cod->user_id]);
        CartItem::create(['cart_id' => $cart->id, 'product_id' => $product->id, 'quantity' => 1, 'price' => $product->price]);
        $this->get(route('checkout.index'))->assertOk()->assertSee('Rekening dan QRIS pembayaran akan ditampilkan di halaman pesanan setelah pesanan dibuat.')->assertDontSee('Tujuan pembayaran admin')->assertDontSee('Bank Admin Uji')->assertDontSee('Pemilik Admin Uji')->assertDontSee('001122334455')->assertDontSee('storage/qris/uji.png')->assertDontSee('data-copy-account')->assertDontSee('Bank UMKM Rahasia');
    }

    public function test_qris_uses_current_host_in_admin_settings(): void
    {
        config(['filesystems.disks.public.url' => 'http://localhost:8000/storage']);
        StoreSetting::firstOrFail()->update($this->data() + ['payment_qris_path' => 'qris/uji.png']);
        Storage::disk('public')->put('qris/uji.png', UploadedFile::fake()->image('uji.png')->get());

        $this->actingAs($this->admin())->get('http://127.0.0.1:8000/admin/delivery-settings')
            ->assertOk()
            ->assertSee('src="http://127.0.0.1:8000/storage/qris/uji.png"', false)
            ->assertDontSee('src="http://localhost', false);
    }

    public function test_missing_qris_file_shows_fallback_without_broken_image(): void
    {
        StoreSetting::firstOrFail()->update($this->data() + ['payment_qris_path' => 'qris/hilang.png']);
        Storage::disk('public')->assertMissing('qris/hilang.png');

        foreach (['pending_payment', 'payment_rejected'] as $status) {
            $order = $this->order('transfer', $status);
            $this->actingAs($order->user)->get(route('orders.show', $order))
                ->assertOk()
                ->assertSee('001122334455')
                ->assertSee('Salin')
                ->assertSee('Rp49.000')
                ->assertSee('QRIS belum tersedia, gunakan nomor rekening di atas.')
                ->assertDontSee('storage/qris/hilang.png');
        }

        $this->actingAs($this->admin())->get(route('admin.delivery-settings.index'))
            ->assertOk()
            ->assertSee('QRIS belum tersedia, gunakan nomor rekening di atas.')
            ->assertDontSee('storage/qris/hilang.png')
            ->assertSee('Hapus QRIS');
    }

    public function test_missing_settings_and_missing_payment_do_not_crash(): void
    {
        StoreSetting::query()->delete();
        $order = $this->order();
        $this->actingAs($order->user)->get(route('orders.show', $order))->assertOk()->assertSee('Rekening pembayaran belum diatur admin. Hubungi admin lewat WhatsApp.')->assertSee('wa.me/');
        $this->actingAs($this->admin())->get(route('admin.orders.show', $order))->assertOk()->assertSee('Belum ada data pembayaran')->assertSee('Nominal pembayaran: Rp49.000');
    }
}
