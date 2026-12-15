<?php

namespace Tests\Feature;

use App\Support\InternationalMarket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlatformDocsLocalesTest extends TestCase
{
    use RefreshDatabase;

    public function test_localized_reference_and_schema_match_the_established_routes(): void
    {
        config([
            'international-market.home_only_locales' => InternationalMarket::PILOT_LOCALES,
            'international-market.shared_home_locales' => InternationalMarket::PILOT_LOCALES,
            'international-market.shared_menu_locales' => InternationalMarket::PILOT_LOCALES,
        ]);
        $path = '/developers/platform';
        $schema = $this->get('https://servernet.cloud/en'.$path.'/openapi.json')->assertOk()->json();
        self::assertArrayHasKey('paths', $schema);
        foreach (['fa', 'en', 'tr', 'ru', 'az', 'fr', 'ar'] as $locale) {
            $url = 'https://servernet.cloud'.($locale === 'fa' ? '' : '/'.$locale).$path;
            $this->get($url)->assertOk()
                ->assertSeeText(trans()->get('customer-api.title', [], $locale, false))
                ->assertSeeText(trans()->get('customer-api.poll_comment', [], $locale, false))
                ->assertSee($url.'/openapi.json', false)
                ->assertDontSee('customer-api.poll_comment', false);
            self::assertSame($schema, $this->get($url.'/openapi.json')->assertOk()->json());
        }
    }

    public function test_menu_gate_covers_reference_and_schema(): void
    {
        config(['international-market.shared_menu_locales' => []]);
        foreach (['', '/openapi.json'] as $suffix) {
            $this->get('https://servernet.cloud/fr/developers/platform'.$suffix)->assertNotFound();
        }
    }
}
