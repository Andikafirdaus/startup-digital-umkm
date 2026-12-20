<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthPagesDesignTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_auth_pages_render_indonesian_headings_and_brand_links(): void
    {
        $pages = [
            ['/login', 'Masuk ke akun Anda', 'Log in'],
            ['/register', 'Buat akun baru', 'Register'],
            ['/forgot-password', 'Lupa kata sandi?', 'Forgot your password?'],
            ['/reset-password/sample-token', 'Atur ulang kata sandi', 'Reset Password'],
        ];

        foreach ($pages as [$url, $heading, $oldText]) {
            $response = $this->get($url);

            $response->assertOk();
            $response->assertSee($heading);
            $response->assertDontSee($oldText);
            $response->assertSee('Toples Lokal');
            $response->assertSee(route('home'), false);
        }
    }

    public function test_authenticated_confirm_password_and_unverified_email_pages_render_correctly(): void
    {
        $verifiedUser = User::factory()->create();

        $confirmResponse = $this->actingAs($verifiedUser)->get('/confirm-password');
        $confirmResponse->assertOk();
        $confirmResponse->assertSee('Konfirmasi kata sandi');
        $confirmResponse->assertSee('Toples Lokal');
        $confirmResponse->assertSee(route('home'), false);

        $unverifiedUser = User::factory()->unverified()->create();

        $verifyResponse = $this->actingAs($unverifiedUser)->get('/verify-email');
        $verifyResponse->assertOk();
        $verifyResponse->assertSee('Periksa email Anda');
        $verifyResponse->assertSee('Toples Lokal');
        $verifyResponse->assertSee(route('home'), false);
    }

    public function test_login_and_register_forms_preserve_required_field_names_and_actions(): void
    {
        $loginResponse = $this->get('/login');
        $loginResponse->assertOk();
        $loginResponse->assertSee('action="'.route('login').'"', false);
        $loginResponse->assertSee('name="email"', false);
        $loginResponse->assertSee('name="password"', false);
        $loginResponse->assertSee('name="remember"', false);

        $registerResponse = $this->get('/register');
        $registerResponse->assertOk();
        $registerResponse->assertSee('name="name"', false);
        $registerResponse->assertSee('name="email"', false);
        $registerResponse->assertSee('name="phone"', false);
        $registerResponse->assertSee('name="address"', false);
        $registerResponse->assertSee('name="password"', false);
        $registerResponse->assertSee('name="password_confirmation"', false);
    }

    public function test_failed_login_does_not_repopulate_password_and_escapes_old_email(): void
    {
        $user = User::factory()->create();
        $maliciousEmail = '<script>alert("xss")</script>@example.com';

        $response = $this->from('/login')->post('/login', [
            'email' => $maliciousEmail,
            'password' => 'wrong-secret-value',
        ]);

        $response->assertRedirect('/login');

        $followUp = $this->get('/login');
        $followUp->assertOk();
        $followUp->assertDontSee('wrong-secret-value');
        $followUp->assertDontSee($maliciousEmail, false);
        $followUp->assertSee(e($maliciousEmail), false);
    }

    public function test_login_password_toggle_uses_eye_icons_with_accessible_aria_label(): void
    {
        $response = $this->get('/login');

        $response->assertOk();
        $response->assertSee(':aria-label="show ? \'Sembunyikan kata sandi\' : \'Tampilkan kata sandi\'"', false);
        $response->assertDontSee('x-text=', false);
        $response->assertDontSee('>Sembunyikan<', false);
        $response->assertDontSee('>Tampilkan<', false);
    }
}
