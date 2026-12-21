<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AboutPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
        Mail::fake();
    }

    public function test_about_page_is_public_and_marks_both_navigation_links_active(): void
    {
        $response = $this->get('/tentang')->assertOk()->assertViewIs('pages.about');
        $response->assertSeeText([
            'KISAH KAMI', 'Tentang Toples Lokal', 'Dari dapur tetangga',
            'Jelas pembuatnya', 'Mudah dipesan', 'Lihat katalog', 'Jual produkmu',
        ]);

        $url = preg_quote(route('about'), '~');
        $this->assertSame(2, preg_match_all('~<a href="'.$url.'"\s+aria-current="page"[^>]*>Tentang</a>~', $response->getContent()));
    }

    public function test_home_links_to_about_from_both_menus_and_preserves_the_section(): void
    {
        $response = $this->get(route('home'))->assertOk()->assertSee('id="tentang"', false);
        $html = $response->getContent();
        $url = preg_quote(route('about'), '~');

        $this->assertSame(2, preg_match_all('~<a href="'.$url.'"[^>]*>Tentang</a>~', $html));
        $this->assertMatchesRegularExpression('~<a href="'.$url.'"[^>]*>Tentang Kami</a>~', $html);
        $this->assertMatchesRegularExpression('~<a href="'.$url.'"[^>]*>Selengkapnya</a>~', $html);
    }
}
