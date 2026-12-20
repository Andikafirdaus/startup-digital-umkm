<?php

namespace Tests\Feature;

use App\Models\StoreSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PublicInformationPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
        Mail::fake();
    }

    private function pages(): array
    {
        return [
            ['how-to-order', '/cara-pesan', 'Cara Pesan', 'Halo admin Toples Lokal, saya ingin bertanya tentang cara pesan.'],
            ['sell-with-us', '/jual-produkmu', 'Jual Produkmu', 'Halo admin Toples Lokal, saya ingin daftar sebagai UMKM. Data usaha saya: 1) Nama usaha; 2) Daerah, alamat, dan titik lokasi; 3) Nomor WhatsApp; 4) Email (bila ada); 5) Rekening untuk pembayaran; 6) Daftar produk, harga, foto, dan stok.'],
        ];
    }

    public function test_guests_can_open_both_pages_with_correct_titles_and_routes(): void
    {
        $config = config('topleslokal.name', 'Toples Lokal');
        $expectedTitle = ' — '.$config;

        foreach ($this->pages() as [$name, $path, $title]) {
            $this->assertSame($path, route($name, [], false));
            $this->get($path)->assertOk()
                ->assertSee('<title>'.$title.$expectedTitle.'</title>', false)
                ->assertSeeText($title);
        }

        Http::assertNothingSent();
        Mail::assertNothingSent();
    }

    public function test_whatsapp_buttons_use_store_number_and_urlencoded_message(): void
    {
        StoreSetting::query()->firstOrCreate()->update(['whatsapp_number' => '081234569876']);

        foreach ($this->pages() as [$name, $path, $title, $message]) {
            $this->get($path)->assertOk()
                ->assertSee('href="https://wa.me/6281234569876?text='.urlencode($message).'"', false)
                ->assertSee('rel="noopener noreferrer"', false);
        }

        Http::assertNothingSent();
        Mail::assertNothingSent();
    }

    public function test_whatsapp_buttons_are_safe_without_settings_or_with_empty_number(): void
    {
        config(['topleslokal.whatsapp' => '628555444333']);
        StoreSetting::query()->delete();

        foreach ([false, true] as $createEmptySettings) {
            if ($createEmptySettings) {
                StoreSetting::create(['whatsapp_number' => null]);
            }

            foreach ($this->pages() as [$name, $path, $title, $message]) {
                $this->get($path)->assertOk()
                    ->assertSee('href="https://wa.me/628555444333?text='.urlencode($message).'"', false);
            }
        }
    }

    public function test_information_pages_do_not_expose_internal_payment_or_markup_values(): void
    {
        $privateValues = [
            'payment_bank_name' => 'BANK-RAHASIA-5A',
            'payment_account_name' => 'PEMILIK-RAHASIA-5A',
            'payment_account_number' => '987654321056789',
            'payment_qris_path' => 'qris/rahasia-5a-unik.png',
            'markup_percent' => '87.63',
        ];
        StoreSetting::query()->firstOrCreate()->update($privateValues);

        foreach ($this->pages() as [$name, $path]) {
            $response = $this->get($path)->assertOk();
            foreach ($privateValues as $value) {
                $response->assertDontSee($value, false);
            }
            $response->assertDontSee('87,63', false);
        }
    }

    public function test_desktop_mobile_and_footer_have_links_and_active_page_markers(): void
    {
        foreach ($this->pages() as [$name, $path]) {
            $html = $this->get($path)->assertOk()->getContent();
            $document = new \DOMDocument;
            @$document->loadHTML($html);
            $xpath = new \DOMXPath($document);

            foreach ($this->pages() as [$linkName]) {
                $url = route($linkName);
                $this->assertSame(2, $xpath->query('//header//a[@href="'.$url.'"]')->length);
                $this->assertSame(1, $xpath->query('//footer//a[@href="'.$url.'"]')->length);
            }

            $this->assertSame(2, $xpath->query('//header//a[@href="'.route($name).'" and @aria-current="page"]')->length);
            $this->assertSame(1, $xpath->query('//header//*[@x-show="mobileOpen"]')->length);
            $this->assertSame(0, $xpath->query('//header/following-sibling::*[@x-show="mobileOpen"]')->length);
        }
    }

    public function test_home_has_a_small_invitation_linking_to_both_pages(): void
    {
        $response = $this->get(route('home'))->assertOk()
            ->assertSeeText('Punya usaha kudapan? Ceritamu layak sampai ke banyak meja.');
        $document = new \DOMDocument;
        @$document->loadHTML($response->getContent());
        $xpath = new \DOMXPath($document);

        foreach ($this->pages() as [$name]) {
            $this->assertGreaterThanOrEqual(1, $xpath->query('//main//a[@href="'.route($name).'"]')->length);
        }
    }
}
