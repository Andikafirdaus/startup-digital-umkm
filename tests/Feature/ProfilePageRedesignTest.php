<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ProfilePageRedesignTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
        Mail::fake();
    }

    public function test_profile_shows_public_navigation_and_account_fields(): void
    {
        $response = $this->actingAs(User::factory()->create())->get('/profile')->assertOk();

        foreach (['Profil Anda', 'Data akun', 'Ganti kata sandi', 'Hapus akun', 'Toples Lokal'] as $text) {
            $response->assertSeeText($text);
        }

        $response->assertSee('href="'.route('orders.index').'">Pesanan saya</a>', false)
            ->assertSee('href="'.route('cart.index').'">Keranjang</a>', false);

        foreach (['name', 'email', 'phone', 'address', 'current_password', 'password', 'password_confirmation'] as $field) {
            $response->assertSee('name="'.$field.'"', false);
        }
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/profile')->assertRedirect(route('login'));
    }

    public function test_profile_escapes_user_name(): void
    {
        $name = 'Rina <b>Pembeli</b>';
        $user = User::factory()->create(['name' => $name]);

        $this->actingAs($user)->get('/profile')->assertOk()
            ->assertSee('value="'.e($name).'"', false)
            ->assertSee(e($name).'</p>', false)
            ->assertDontSee($name, false);
    }
}
