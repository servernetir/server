<?php

namespace Tests\Feature;

use App\Models\CloudInstance;
use App\Models\CloudLocation;
use App\Models\CloudPlan;
use App\Models\Invoice;
use App\Models\Service;
use App\Providers\AppServiceProvider;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\Support\SeedsCatalogPricing;
use Tests\TestCase;

class InternationalHourlyParityTest extends TestCase
{
    use RefreshDatabase;
    use SeedsCatalogPricing;

    private const PATHS = [
        'fa' => '/vps/hourly',
        'en' => '/en/vps/hourly',
        'tr' => '/tr/vps/hourly',
        'ru' => '/ru/vps/hourly',
        'az' => '/az/vps/hourly',
    ];

    public function test_shared_hourly_pages_reuse_the_model_quote_and_keep_purchase_on_the_existing_console(): void
    {
        Http::preventStrayRequests();
        Cache::flush();
        $this->seedCatalogPricing();
        config([
            'international-market.enabled_locales' => 'ru,az',
            'international-market.shared_public_pages' => ['ru' => ['hourly'], 'az' => ['hourly']],
        ]);

        foreach (['de-frankfurt' => ['DE', 'Frankfurt'], 'ir-tehran' => ['IR', 'Tehran']] as $code => [$country, $city]) {
            CloudLocation::create(['code' => $code, 'country' => $country, 'city' => $city, 'is_active' => true]);
        }
        $de = $this->plan('de-frankfurt', 'hetzner', 'cv-hourly-fixture-de', 'Hourly fixture DE');
        $this->plan('ir-tehran', 'proxmox', 'cv-hourly-fixture-ir', 'Hourly fixture IR', ['price_irt' => 720000]);
        $this->plan('de-frankfurt', 'hetzner', 'cv-hourly-fixture-sold-out', 'Hourly fixture sold out', ['in_stock' => false]);
        $commerceCounts = [Invoice::count(), Service::count(), CloudInstance::count()];

        $selfUrls = $this->urls(...array_keys(self::PATHS));
        $expectedAlternates = $selfUrls + ['x-default' => $selfUrls['fa']];
        $titles = [];
        foreach (self::PATHS as $locale => $path) {
            $response = $this->get($path.'?utm_source=hourly-fixture')->assertOk()->assertViewIs('pages.vps-hourly');
            $html = $response->getContent();
            $dom = $this->document($html);
            $this->assertSame($locale, $dom->evaluate('string(/html/@lang)'), $path);
            $this->assertSame($locale === 'fa' ? 'rtl' : 'ltr', $dom->evaluate('string(/html/@dir)'), $path);
            $this->assertSame(1, $dom->query('//head/link[@rel="canonical"]')->length, $path);
            $this->assertSame($selfUrls[$locale], $dom->evaluate('string(//head/link[@rel="canonical"]/@href)'), $path);
            $this->assertSame($selfUrls[$locale], $dom->evaluate('string(//head/meta[@property="og:url"]/@content)'), $path);
            $this->assertEquals($expectedAlternates, $this->alternates($dom), $path);
            $this->assertSame(1, $dom->query('//main[@id="main"]//h1')->length, $path);
            $titles[$locale] = trim($dom->evaluate('string(//main//h1)'));
            $this->assertNotSame('', $titles[$locale], $path);
            foreach (['hourly-calculator', 'hourly-comparison', 'plans', 'rates', 'buying-guide', 'linux-hourly-guide', 'faq'] as $id) {
                $this->assertSame(1, $dom->query('//main//*[@id="'.$id.'"]')->length, $path.' missing '.$id);
            }

            $calculator = $this->script($dom, '//script[@type="application/json" and @id="hourly-explorer-config"]');
            $this->assertSame($locale, $calculator['locale']);
            $this->assertSame(CloudPlan::HOURLY_START_MIN_HOURS, $calculator['minHours']);
            $this->assertSame($locale === 'fa' ? 1 : 100, $calculator['minor']);
            $this->assertSame($locale === 'fa' ? ['IR', 'DE'] : ['DE'], array_column($calculator['plans'], 'country'), $path);
            $this->assertSame($locale === 'fa' ? 2 : 1, $dom->query('//main//*[@id="plans"]//*[@data-hourly-plan]')->length, $path);
            $this->assertStringNotContainsString('cv-hourly-fixture-sold-out', $html, $path);

            if ($locale === 'fa') {
                $this->assertStringContainsString('Hourly fixture IR', $dom->evaluate('string(//main//*[@id="plans"])'));

                continue;
            }

            $this->assertStringNotContainsString('cv-hourly-fixture-ir', $html, $path);
            $this->assertSame(0, $dom->query('//main//*[@id="hourly-rates-body"]/tr[contains(@data-hourly-country, " IR")]')->length, $path);
            $quote = $calculator['plans'][0];
            $this->assertSame('Hourly fixture DE', $quote['name']);
            $this->assertSame($de->hourlyEurCents(), $quote['hourly']);
            $this->assertSame((int) $de->price_eur_cents, $quote['monthly']);
            $this->assertSame((int) $de->ram_mb, $quote['ram']);
            $credit = $dom->evaluate('string(//main//*[@id="hourly-credit"])');
            $this->assertStringContainsString('€', $credit, $path);
            $expectedCredit = number_format($quote['hourly'] * CloudPlan::HOURLY_START_MIN_HOURS / 100, 2, '.', '');
            $this->assertSame($expectedCredit, preg_replace('/[^\d.]/', '', str_replace(',', '.', $credit)), $path);
            $offers = $this->serviceSchema($dom)['offers'];
            $this->assertCount(1, $offers, $path);
            $this->assertSame('EUR', $offers[0]['priceCurrency']);
            $this->assertEquals($quote['hourly'] / 100, $offers[0]['price']);
            $this->assertSame('HUR', $offers[0]['priceSpecification']['unitCode']);
            $this->assertSame($quote['url'], $offers[0]['url']);

            if (in_array($locale, ['ru', 'az'], true)) {
                foreach ($selfUrls as $code => $destination) {
                    $this->assertGreaterThan(0, $dom->query('//nav[contains(concat(" ", normalize-space(@class), " "), " lang-links ")]//a[@lang="'.$code.'" and @href="'.$destination.'"]')->length, $path);
                }
                $this->assertSame('console.servernet.cloud', parse_url($quote['url'], PHP_URL_HOST));
                $this->assertSame('/en/account/cloud-store', parse_url($quote['url'], PHP_URL_PATH));
                parse_str((string) parse_url($quote['url'], PHP_URL_QUERY), $query);
                $this->assertSame(['location' => 'de-frankfurt', 'plan' => $de->slug, 'billing_mode' => 'hourly'], $query);
                $this->assertSame($quote['url'], $dom->evaluate('string(//main//a[@id="hourly-order"]/@href)'));
                $this->assertSame(0, $dom->query('//main//form[translate(@method,"POST","post")="post"]')->length, $path);
                $this->assertDoesNotMatchRegularExpression('~\b(?:ui\.hv_[a-z_0-9]+|(?:hourly|vps-guide|vps-catalog)\.[a-z][a-z0-9_.-]*)~i', $dom->evaluate('string(//main)'), $path);
            }
        }
        $this->assertCount(count(self::PATHS), array_unique($titles), 'The primary headings must not fall back to English.');
        $this->assertSame($commerceCounts, [Invoice::count(), Service::count(), CloudInstance::count()]);
        Http::assertNothingSent();
    }

    public function test_mixed_or_disabled_scope_keeps_compact_guides_out_of_the_full_page_alt_cluster(): void
    {
        Http::preventStrayRequests();
        config([
            'international-market.enabled_locales' => 'ru,az',
            'international-market.shared_public_pages' => ['ru' => ['hourly']],
        ]);
        $legacy = $this->urls('fa', 'en', 'tr');
        $mixed = $legacy + $this->urls('ru') + ['x-default' => $legacy['fa']];

        foreach (['en', 'ru'] as $locale) {
            $full = $this->hourlyDocument($locale, 'pages.vps-hourly');
            $this->assertEquals($mixed, $this->alternates($full));
            $this->assertSame([], $this->script($full, '//script[@type="application/json" and @id="hourly-explorer-config"]')['plans']);
            $this->assertArrayNotHasKey('offers', $this->serviceSchema($full));
        }
        $this->assertEquals($this->urls('az'), $this->alternates($this->hourlyDocument('az', 'pages.international-market')));
        $this->head(self::PATHS['ru'])->assertOk();

        foreach (['ru', 'az'] as $locale) {
            $this->post(self::PATHS[$locale])->assertStatus(405);
            foreach (['/login', '/register', '/account/cloud-store', '/account/cloud-store/continue', '/admin'] as $suffix) {
                $path = '/'.$locale.$suffix;
                $this->get($path)->assertNotFound();
                $blocked = $this->post($path);
                $this->assertContains($blocked->getStatusCode(), [404, 405], $path);
                $this->assertDoesNotMatchRegularExpression('/\bPOST\b/i', (string) $blocked->headers->get('Allow'), $path);
            }
        }
        $this->assertSame(['fa', 'en', 'tr'], array_keys(AppServiceProvider::LOCALES));

        config(['international-market.shared_public_pages' => []]);
        $this->assertEquals($legacy + ['x-default' => $legacy['fa']], $this->alternates($this->hourlyDocument('en', 'pages.vps-hourly')));
        foreach (['ru', 'az'] as $locale) {
            $guide = $this->hourlyDocument($locale, 'pages.international-market');
            $this->assertEquals($this->urls('ru', 'az'), $this->alternates($guide));
            $this->assertSame(0, $guide->query('//*[@id="hourly-explorer-config"]')->length);
        }
        Http::assertNothingSent();
    }

    private function plan(string $location, string $provider, string $slug, string $name, array $overrides = []): CloudPlan
    {
        return CloudPlan::create($overrides + [
            'provider' => $provider, 'provider_ref' => $slug, 'location_code' => $location,
            'public_name' => $name, 'slug' => $slug, 'vcpu' => 2, 'ram_mb' => 4096,
            'disk_gb' => 40, 'disk_type' => 'nvme', 'cost_eur_cents' => 379,
            'price_eur_cents' => 570, 'price_irt' => 1440000, 'is_active' => true, 'in_stock' => true,
        ]);
    }

    private function hourlyDocument(string $locale, string $view): DOMXPath
    {
        return $this->document($this->get(self::PATHS[$locale])->assertOk()->assertViewIs($view)->getContent());
    }

    /** @return array<string, string> */
    private function urls(string ...$locales): array
    {
        $paths = [];
        foreach ($locales as $locale) {
            $paths[$locale] = url(self::PATHS[$locale]);
        }

        return $paths;
    }

    private function serviceSchema(DOMXPath $dom): array
    {
        foreach ($dom->query('//main//script[@type="application/ld+json"]') as $script) {
            $data = json_decode($script->textContent, true, flags: JSON_THROW_ON_ERROR);
            if (($data['@type'] ?? null) === 'Service') {
                return $data;
            }
        }

        $this->fail('Expected the hourly Service schema.');
    }

    private function script(DOMXPath $dom, string $query): array
    {
        $scripts = $dom->query($query);
        $this->assertSame(1, $scripts->length, $query);

        return json_decode($scripts->item(0)->textContent, true, flags: JSON_THROW_ON_ERROR);
    }

    private function alternates(DOMXPath $dom): array
    {
        $links = [];
        foreach ($dom->query('//head/link[@rel="alternate" and @hreflang]') as $link) {
            $locale = $link->getAttribute('hreflang');
            $this->assertArrayNotHasKey($locale, $links, 'Repeated hreflang '.$locale);
            $links[$locale] = $link->getAttribute('href');
        }

        return $links;
    }

    private function document(string $html): DOMXPath
    {
        $document = new DOMDocument;
        @$document->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NONET);

        return new DOMXPath($document);
    }
}
