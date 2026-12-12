<?php

namespace Tests\Feature;

use App\Models\StoreSetting;
use App\Models\User;
use App\Services\DeliveryLocationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckoutDiagnosticsTest extends TestCase
{
    use RefreshDatabase;

    public function test_empty_store_settings_remain_safe_and_admin_can_save_location(): void
    {
        config(['topleslokal.store_settings_from_database' => true, 'topleslokal.store_latitude' => null, 'topleslokal.store_longitude' => null]);
        StoreSetting::query()->delete();
        $admin = User::factory()->create();
        $admin->forceFill(['role' => User::ROLE_ADMIN])->save();
        $this->actingAs($admin)->get(route('admin.delivery-settings.index'))->assertOk();
        $this->patch(route('admin.delivery-settings.store'), ['address' => 'Toko uji', 'latitude' => -6.2086, 'longitude' => 105.9061])->assertSessionHas('success');
        $this->assertDatabaseCount('store_settings', 1);
        $this->assertSame(['lat' => -6.2086, 'lng' => 105.9061], app(DeliveryLocationService::class)->storeCoordinates());
    }

    public function test_admin_can_open_shipping_configuration_page(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => User::ROLE_ADMIN])->save();
        $this->assertDatabaseCount('store_settings', 1);

        $this->actingAs($admin)
            ->get(route('admin.delivery-settings.index'))
            ->assertOk()
            ->assertSee('Lokasi Asal Pengiriman')
            ->assertSee('Zona & Tarif Ongkir', false);
    }
}
