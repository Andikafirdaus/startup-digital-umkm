<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\StoreSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StoreWhatsappTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => User::ROLE_ADMIN])->save();

        return $admin;
    }

    private function customer(): User
    {
        $customer = User::factory()->create();
        $customer->forceFill(['phone' => '081298765432'])->save();

        return $customer;
    }

    private function storePayload(array $overrides = []): array
    {
        return array_merge([
            'address' => 'Jl. Pontang No 1',
            'latitude' => -6.2086,
            'longitude' => 105.9061,
        ], $overrides);
    }

    public function test_normalize_phone_to_whatsapp_format(): void
    {
        $this->assertSame('6281234567890', StoreSetting::normalizePhoneForWhatsapp('081234567890'));
        $this->assertSame('6281234567890', StoreSetting::normalizePhoneForWhatsapp('+6281234567890'));
        $this->assertSame('6281234567890', StoreSetting::normalizePhoneForWhatsapp('6281234567890'));
        $this->assertSame('6281234567890', StoreSetting::normalizePhoneForWhatsapp('0812-3456-7890'));
        $this->assertNull(StoreSetting::normalizePhoneForWhatsapp('0812'));
        $this->assertNull(StoreSetting::normalizePhoneForWhatsapp('bukan nomor'));
        $this->assertNull(StoreSetting::normalizePhoneForWhatsapp(''));
        $this->assertNull(StoreSetting::normalizePhoneForWhatsapp(null));
    }

    public function test_whatsapp_number_prefers_admin_setting_over_fallback(): void
    {
        config(['topleslokal.whatsapp' => '6280000000000']);

        $this->assertSame('6280000000000', StoreSetting::whatsappNumber());

        StoreSetting::query()->firstOrCreate()->update(['whatsapp_number' => '081234567890']);
        $this->assertSame('6281234567890', StoreSetting::whatsappNumber());

        StoreSetting::query()->firstOrFail()->update(['whatsapp_number' => '+6281298765432']);
        $this->assertSame('6281298765432', StoreSetting::whatsappNumber());
    }

    public function test_whatsapp_number_falls_back_when_invalid_or_empty(): void
    {
        config(['topleslokal.whatsapp' => '628111222333']);
        $settings = StoreSetting::query()->firstOrCreate();

        $settings->update(['whatsapp_number' => '']);
        $this->assertSame('628111222333', StoreSetting::whatsappNumber());

        $settings->update(['whatsapp_number' => '123']);
        $this->assertSame('628111222333', StoreSetting::whatsappNumber());

        $settings->update(['whatsapp_number' => null]);
        $this->assertSame('628111222333', StoreSetting::whatsappNumber());
    }

    public function test_whatsapp_number_safe_when_no_settings_row(): void
    {
        config(['topleslokal.whatsapp' => '628555666777']);
        StoreSetting::query()->delete();

        $this->assertSame('628555666777', StoreSetting::whatsappNumber());
    }

    public function test_admin_can_save_whatsapp_number_and_it_is_used_on_public_pages(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->patch(route('admin.delivery-settings.store'), $this->storePayload(['whatsapp_number' => '081234567890']))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('store_settings', ['whatsapp_number' => '081234567890']);

        $response = $this->get(route('home'));
        $response->assertOk()->assertSee('wa.me/6281234567890');
    }

    public function test_admin_cannot_save_invalid_whatsapp_number(): void
    {
        $admin = $this->admin();

        foreach (['12345', '0812', 'telepon', '08' . str_repeat('1', 20)] as $invalid) {
            $this->actingAs($admin)
                ->patch(route('admin.delivery-settings.store'), $this->storePayload(['whatsapp_number' => $invalid]))
                ->assertSessionHasErrors('whatsapp_number');
        }
    }

    public function test_delivery_settings_page_has_whatsapp_field(): void
    {
        $this->actingAs($this->admin())
            ->get(route('admin.delivery-settings.index'))
            ->assertOk()
            ->assertSee('Nomor WhatsApp toko');
    }

    public function test_buyer_order_detail_has_wa_button_with_order_number(): void
    {
        $customer = $this->customer();
        StoreSetting::query()->firstOrCreate()->update(['whatsapp_number' => '081234567890']);

        $order = Order::create([
            'user_id' => $customer->id,
            'order_number' => 'TL-20261212-WA01',
            'subtotal' => 50000,
            'delivery_method' => Order::DELIVERY_METHOD_PICKUP,
            'shipping_cost' => 0,
            'recipient_name' => 'Budi',
            'recipient_phone' => '081298765432',
            'delivery_address' => 'Jl. Pontang',
            'payment_method' => Order::PAYMENT_METHOD_TRANSFER,
            'status' => Order::STATUS_PENDING_PAYMENT,
        ]);

        $expectedText = urlencode('Halo admin Toples Lokal, saya mau tanya pesanan TL-20261212-WA01');

        $this->actingAs($customer)
            ->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee('Tanya admin lewat WhatsApp')
            ->assertSee('wa.me/6281234567890?text=' . $expectedText, false);
    }

    public function test_admin_order_detail_shows_wa_button_only_when_buyer_number_valid(): void
    {
        $admin = $this->admin();
        $customer = $this->customer();

        $validOrder = Order::create([
            'user_id' => $customer->id,
            'order_number' => 'TL-ADMIN-WA-VALID',
            'subtotal' => 10000,
            'delivery_method' => Order::DELIVERY_METHOD_PICKUP,
            'shipping_cost' => 0,
            'recipient_name' => 'Budi',
            'recipient_phone' => '081298765432',
            'delivery_address' => 'Jl. Pontang',
            'payment_method' => Order::PAYMENT_METHOD_COD,
            'status' => Order::STATUS_CONFIRMED,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.orders.show', $validOrder))
            ->assertOk()
            ->assertSee('Hubungi pembeli lewat WhatsApp')
            ->assertSee('wa.me/6281298765432', false);

        // Nomor penerima invalid DAN nomor user invalid -> tombol tidak muncul.
        $customer->forceFill(['phone' => 'abc'])->save();

        $invalidOrder = Order::create([
            'user_id' => $customer->id,
            'order_number' => 'TL-ADMIN-WA-INVALID',
            'subtotal' => 10000,
            'delivery_method' => Order::DELIVERY_METHOD_PICKUP,
            'shipping_cost' => 0,
            'recipient_name' => 'Budi',
            'recipient_phone' => '123',
            'delivery_address' => 'Jl. Pontang',
            'payment_method' => Order::PAYMENT_METHOD_COD,
            'status' => Order::STATUS_CONFIRMED,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.orders.show', $invalidOrder))
            ->assertOk()
            ->assertDontSee('Hubungi pembeli lewat WhatsApp');
    }
}
