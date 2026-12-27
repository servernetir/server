<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AiStudioShowcaseTest extends TestCase
{
    use RefreshDatabase;

    public function test_studio_precedes_models_and_api_in_all_public_languages(): void
    {
        Http::preventStrayRequests();
        config(['services.gtm.enabled' => false, 'studio.enabled' => true,
            'studio.client_secret' => str_repeat('s', 48),
            'studio.redirect_uri' => 'https://studio.servernet.test/auth/callback']);
        $prompts = [];
        foreach (['fa', 'en', 'tr', 'ar', 'ru', 'az', 'fr'] as $locale) {
            $prefix = $locale === 'fa' ? '' : '/'.$locale;
            if (in_array($locale, ['fa', 'en', 'tr'], true)) {
                $html = $this->get($prefix.'/ai')->assertOk()->getContent();
            } else {
                // Market routes are enabled separately in production. Exercise the
                // same localized Blade view without turning on any new routes.
                app()->setLocale($locale);
                request()->attributes->set(\App\Support\LocalizedPublicDetails::class.'.locale', $locale);
                $html = app(\App\Http\Controllers\AiStorefrontController::class)->home()->render();
            }
            $this->assertStringContainsString('<html lang="'.$locale.'" dir="'.(in_array($locale, ['fa','ar']) ? 'rtl' : 'ltr').'"', $html);
            $this->assertSame(1, substr_count($html, '<h1'));
            $page = explode('data-ai-showcase>', $html, 2)[1];
            $this->assertStringContainsString('id="sa-stop" aria-label="', $page);
            $this->assertStringContainsString('class="sa-waves"', $page);
            $this->assertStringContainsString('id="sa-lightline"', $page);
            $studio = strpos($page, 'href="https://studio.servernet.cloud/"');
            $this->assertNotFalse($studio);
            foreach (['id="ai-platform"', '/ai/models"', '/ai/docs"', '/ai/compare"', '/webtools/ai-token-cost"', 'id="ai-examples"'] as $marker) {
                $this->assertGreaterThan($studio, strpos($page, $marker), $locale.' '.$marker);
            }
            $this->assertStringContainsString('href="#ai-platform"', $page);
            $this->assertStringContainsString('studio-coffee-campaign.webp', $page);
            foreach (['image','text','site'] as $mode) {
                $this->assertSame(1, substr_count($page, 'data-ai-copy="sa-prompt-'.$mode.'"'));
                $this->assertSame(1, preg_match('~<p id="sa-prompt-'.$mode.'">([^<]+)</p>~u', $page, $match));
                $prompts[$mode][] = $match[1];
            }
            if ($dir = getenv('AI_SHOWCASE_FIXTURES')) {
                file_put_contents($dir.'/'.$locale.'.html', $html);
            }
        }
        foreach ($prompts as $examples) {
            $this->assertCount(7, array_unique($examples));
        }
        Http::assertNothingSent();
    }
}
