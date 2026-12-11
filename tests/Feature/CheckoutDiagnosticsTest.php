<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\ShippingZone;
use App\Models\User;
use App\Services\DeliveryLocationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CheckoutDiagnosticsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_open_shipping_configuration_page(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => User::ROLE_ADMIN])->save();
        \App\Models\StoreSetting::create(['address' => null, 'latitude' => null, 'longitude' => null]);

        $this->actingAs($admin)
            ->get(route('admin.delivery-settings.index'))
            ->assertOk()
            ->assertSee('Lokasi Asal Pengiriman')
            ->assertSee('Zona & Tarif Ongkir', false);
    }
}
