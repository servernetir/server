<?php

namespace Tests\Feature;

use App\Services\Domain\TldPriceBook;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DomainPriceGuideTest extends TestCase
{
    use RefreshDatabase;

    private const LOCALES = ['fa' => '', 'en' => '/en', 'tr' => '/tr', 'ru' => '/ru', 'az' => '/az', 'fr' => '/fr', 'ar' => '/ar'];

    /** The other languages are switched on per environment, so their copy is rendered directly. */
    private const ROUTED = ['fa', 'en', 'tr'];

    private function page(string $locale, string $path, string $partial): string
    {
        if (in_array($locale, self::ROUTED, true)) {
            return $this->get($path)->assertOk()->getContent();
        }
        app()->setLocale($locale);

        return view($partial)->render();
    }

    private function book(array $rows): void
    {
        $book = \Mockery::mock(TldPriceBook::class)->makePartial();
        $book->shouldReceive('cachedFullForTlds')->andReturn($rows);
        $this->app->instance(TldPriceBook::class, $book);
    }

    public function test_every_language_shows_registration_beside_renewal_and_matching_faq_schema(): void
    {
        Http::fake();
        $this->book(['com' => ['register' => 4230000, 'renew' => 4230000, 'min_years' => 1, 'is_promotion' => false],
            'shop' => ['register' => 380000, 'renew' => 11430000, 'min_years' => 2, 'is_promotion' => true],
            'net' => ['register' => 0, 'renew' => 100, 'min_years' => 1]]);
        foreach (self::LOCALES as $locale => $prefix) {
            $copy = require lang_path($locale.'/catalog-search.php');
            $html = $this->page($locale, $prefix.'/domains', 'partials.domain-price-guide');
            if (in_array($locale, self::ROUTED, true)) {
                $this->assertStringContainsString('<title>'.e($copy['domains']['title']).'</title>', $html, $locale);
            }
            $this->assertLessThanOrEqual(65, mb_strlen($copy['domains']['title']), $locale);
            foreach (['domains', 'servers'] as $page) {
                $this->assertLessThanOrEqual(160, mb_strlen($copy[$page]['description']), $locale.$page);
            }
            $this->assertStringContainsString('.shop</bdi>', $html);
            $this->assertSame(1, substr_count($html, 'class="dpg-promo"'), $locale);
            $this->assertStringNotContainsString('.net</bdi>', $html, 'no price means no row');
            preg_match_all('~<script type="application/ld\+json">(.*?)</script>~s', $html, $m);
            $types = array_column(array_map(fn ($j) => json_decode($j, true, 32, JSON_THROW_ON_ERROR), $m[1]), null, '@type');
            $this->assertArrayHasKey('BreadcrumbList', $types);
            foreach ($types['FAQPage']['mainEntity'] as $q) {
                $this->assertStringContainsString('<summary>'.e($q['name']).'</summary>', $html, $locale);
            }
            $this->assertCount(5, $types['FAQPage']['mainEntity']);
        }
        $this->assertStringContainsString('۱۱,۴۳۰,۰۰۰', $this->get('/domains')->getContent());
        Http::assertNothingSent();
    }

    public function test_an_empty_price_book_hides_the_table_but_keeps_the_page(): void
    {
        $this->book([]);
        $this->get('/domains')->assertOk()->assertDontSee('dpg-table"', false)->assertSee('dt-faq', false);
    }

    public function test_physical_server_list_has_a_breadcrumb_and_short_description(): void
    {
        foreach (self::ROUTED as $locale) {
            $html = $this->get(self::LOCALES[$locale].'/servers')->assertOk()->getContent();
            $copy = require lang_path($locale.'/catalog-search.php');
            $this->assertStringContainsString('content="'.e($copy['servers']['description']).'"', $html, $locale);
            $this->assertStringContainsString('BreadcrumbList', $html);
        }
    }
}
