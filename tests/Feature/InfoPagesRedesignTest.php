<?php

namespace Tests\Feature;

use App\Models\StoreSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class InfoPagesRedesignTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        Mail::fake();
    }

    public function test_how_to_order_has_redesigned_sections_and_keywords(): void
    {
        $html = $this->get(route('how-to-order'))->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/<h1\b[^>]*>\s*Cara Pesan\s*<\/h1>/', $html);
        $this->assertSame(1, preg_match('/<ol aria-label="Langkah pemesanan"[^>]*>(.*?)<\/ol>/s', $html, $steps));
        $this->assertSame(7, preg_match_all('/<li\b/', $steps[1]));
        $this->assertSame(5, preg_match_all('/<details\b/', $html));
        $this->assertStringContainsString('Mulai belanja', $html);
        $this->assertStringContainsString('Ongkir dihitung per UMKM', $html);
        $this->assertStringContainsString('COD menunggu konfirmasi admin', $html);
        $this->assertStringContainsString('batas 24 jam', $html);
    }

    public function test_sell_with_us_has_redesigned_sections_and_whatsapp_link(): void
    {
        $phone = '081234567890';
        config(['topleslokal.whatsapp' => $phone]);
        StoreSetting::query()->firstOrCreate()->update(['whatsapp_number' => $phone]);

        $html = $this->get(route('sell-with-us'))->assertOk()->getContent();

        $this->assertStringContainsString('Ceritamu layak sampai ke banyak meja', $html);
        $this->assertStringContainsString('id="cara-kerja"', $html);
        $this->assertSame('6281234567890', StoreSetting::whatsappNumber());
        $this->assertStringContainsString('href="https://wa.me/'.StoreSetting::whatsappNumber().'?text=', $html);
        $this->assertStringContainsString('UMKM dibayar setelah selesai', $html);
    }

    public function test_info_pages_do_not_contain_common_emoji_ranges(): void
    {
        $pattern = '/[\x{1F300}-\x{1FAFF}\x{2600}-\x{27BF}\x{FE0F}]/u';

        foreach ([route('how-to-order'), route('sell-with-us')] as $url) {
            $html = $this->get($url)->assertOk()->getContent();
            $this->assertDoesNotMatchRegularExpression($pattern, $html);
        }
    }
}
