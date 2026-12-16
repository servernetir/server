<?php

namespace Tests\Feature;

use App\Support\InternationalMarket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\SeedsCatalogPricing;
use Tests\TestCase;

final class ProductOrderChecksTest extends TestCase
{
    use RefreshDatabase;
    use SeedsCatalogPricing;

    public function test_order_requirements_are_localized_and_scoped_to_the_actual_service(): void
    {
        $this->seedCatalogPricing();
        foreach (['home_only', 'shared_home', 'shared_vps', 'shared_hourly', 'shared_gpu', 'shared_ai',
                   'shared_contact', 'shared_products', 'shared_python', 'shared_n8n'] as $setting) {
            config(['international-market.'.$setting.'_locales' => InternationalMarket::PILOT_LOCALES]);
        }
        $pages = [
            '/cloud' => 'vps', '/vps/hourly' => 'hourly', '/gpu' => 'gpu', '/ai' => 'ai',
            '/cloud/n8n' => 'n8n', '/hosting/windows' => 'windows', '/hosting/linux' => 'hosting',
            '/hosting/python' => 'hosting', '/hosting/wordpress' => 'hosting', '/hosting/woocommerce' => 'hosting',
            '/hosting/backup' => 'hosting', '/hosting/email' => 'hosting',
        ];
        foreach (['fa', 'en', 'tr', 'az', 'ru', 'fr', 'ar'] as $locale) {
            $prefix = $locale === 'fa' ? '' : '/'.$locale;
            $strings = require lang_path($locale.'/order-checks.php');
            $this->assertSame(array_keys(require lang_path('en/order-checks.php')), array_keys($strings));
            $pilot = in_array($locale, InternationalMarket::PILOT_LOCALES, true);
            foreach ($pages as $path => $kind) {
                $uri = $prefix.$path;
                // The shared cloud and AI views are live ahead of the repository's pilot router.
                // Exercise their translated partials here without opening any additional routes.
                if ($pilot && in_array($kind, ['ai', 'vps'], true) && !InternationalMarket::isSharedPageLocale($locale, $kind)) {
                    app()->setLocale($locale);
                    $html = view('partials.order-checks', ['orderKind' => $kind])->render();
                    $this->assertStringContainsString(e($strings[$kind.'_q']), $html, $uri);
                    $this->assertStringContainsString(e($strings[$kind.'_a']), $html, $uri);
                    continue;
                }
                $response = $this->get('https://servernet.cloud'.$uri);
                $this->assertSame(200, $response->getStatusCode(), $uri);
                $html = $response->getContent();
                $this->assertSame(1, substr_count($html, 'id="order-requirements"'), $uri);
                $part = explode('</section>', explode('id="order-requirements"', $html)[1])[0];
                $this->assertStringContainsString(e($strings[$kind.'_a']), $part, $uri);
                $this->assertStringContainsString(e($strings['details']), $part, $uri);
                $this->assertStringContainsString(e($strings['method']), $part, $uri);
                $this->assertStringNotContainsString(':product', $part, $uri);
                $this->assertStringNotContainsString('order-checks.', $part, $uri);
                $this->assertStringNotContainsString('<form', $part, $uri);
                $this->assertStringContainsString($prefix.'/contact"', $part, $uri);
                $target = match ($kind) {
                    'gpu' => '/ai', 'ai' => '/gpu', 'n8n', 'vps' => '/vps/hourly', default => '/cloud',
                };
                $targetKey = ['/cloud' => 'vps', '/ai' => 'ai', '/gpu' => 'gpu', '/vps/hourly' => 'hourly'][$target];
                $targetPrefix = $pilot && !InternationalMarket::isSharedPageLocale($locale, $targetKey)
                    && !InternationalMarket::isPublished($locale) ? '/en' : $prefix;
                $this->assertStringContainsString($targetPrefix.$target.'"', $part, $uri);
            }
        }
        $this->get('https://servernet.cloud/en/hosting/reseller-linux')->assertOk()
            ->assertDontSee('id="order-requirements"', false);
        $this->get('https://servernet.cloud/vps/iran')->assertOk()
            ->assertDontSee('id="order-requirements"', false);
    }
}
