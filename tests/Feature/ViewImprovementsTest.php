<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ViewImprovementsTest extends TestCase
{
    use RefreshDatabase;

    public function test_umkm_form_contains_leaflet_map(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $this->actingAs($admin)->get(route('admin.umkms.create'))
            ->assertOk()
            ->assertSee('id="umkm-map"', false)
            ->assertSee('https://unpkg.com/leaflet@1.9.4/dist/leaflet.js', false)
            ->assertSee('map.invalidateSize()', false)
            ->assertSee('Klik peta atau geser pin untuk menentukan lokasi persis UMKM.');
    }

    public function test_image_payment_proof_has_preview_for_admin_and_buyer(): void
    {
        $this->assertPaymentProof('image/jpeg', 'bukti.jpg', true);
    }

    public function test_pdf_payment_proof_only_has_file_link_for_admin_and_buyer(): void
    {
        $this->assertPaymentProof('application/pdf', 'bukti.pdf', false);
    }

    private function assertPaymentProof(string $mime, string $name, bool $isImage): void
    {
        $buyer = User::factory()->create();
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $order = Order::create([
            'user_id' => $buyer->id, 'order_number' => 'TL-PREVIEW',
            'subtotal' => 50000, 'shipping_cost' => 0, 'delivery_method' => 'pickup',
            'recipient_name' => 'Pembeli', 'recipient_phone' => '08123456789',
            'payment_method' => 'transfer', 'status' => 'waiting_verification',
        ]);
        Payment::create([
            'order_id' => $order->id, 'payment_method' => 'transfer',
            'amount' => 50000, 'status' => 'waiting_verification',
            'proof_file' => 'payment-proofs/'.$name,
            'proof_original_name' => $name, 'proof_mime_type' => $mime,
        ]);

        foreach ([[$admin, 'admin.orders.show', 'admin.orders.proof'], [$buyer, 'orders.show', 'orders.proof']] as [$user, $showRoute, $proofRoute]) {
            $response = $this->actingAs($user)->get(route($showRoute, $order))->assertOk();
            $image = '<img src="'.route($proofRoute, $order).'"';
            if ($isImage) {
                $response->assertSee($image, false)->assertSee('Buka di tab baru')
                    ->assertSee('max-h-[90vh]', false)->assertSee('@keydown.escape.window', false);
            } else {
                $response->assertDontSee($image, false)->assertSee('Buka file bukti ('.$name.')')
                    ->assertSee('href="'.route($proofRoute, $order).'"', false);
            }
        }
    }

    public function test_how_to_order_has_collapsible_faq_and_step_cards(): void
    {
        $this->get(route('how-to-order'))->assertOk()
            ->assertSee('<details', false)->assertSee('<summary', false)
            ->assertSee('sm:grid-cols-2', false)
            ->assertSee('Butuh bantuan? Hubungi admin lewat WhatsApp.');
    }
}
