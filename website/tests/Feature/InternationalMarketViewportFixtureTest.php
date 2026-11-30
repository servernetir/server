<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class InternationalMarketViewportFixtureTest extends TestCase
{
    use RefreshDatabase;

    public function test_export_actual_public_market_responses_for_viewport_tests(): void
    {
        $directory = getenv('INTERNATIONAL_MARKET_BROWSER_FIXTURES');
        if ($directory === false || $directory === '') {
            $this->markTestSkipped('Viewport CI supplies the temporary fixture directory.');
        }
        $this->assertDirectoryIsWritable($directory);

        Http::preventStrayRequests();
        config(['international-market.enabled_locales' => 'ru,az']);

        $paths = [
            'home' => '', 'vps' => '/cloud', 'hourly' => '/vps/hourly',
            'n8n' => '/cloud/n8n', 'gpu' => '/gpu', 'ai' => '/ai', 'crypto' => '/crypto-hosting',
        ];
        foreach (['ru', 'az'] as $locale) {
            foreach ($paths as $page => $suffix) {
                $response = $this->get('http://localhost/'.$locale.$suffix)->assertOk();
                $response->assertSee('class="site-header-wrap market-site-header"', false);
                $html = $response->getContent();
                $this->assertSame(strlen($html), file_put_contents($directory.'/'.$locale.'-'.$page.'.html', $html));
            }
        }

        Http::assertNothingSent();
    }
}
