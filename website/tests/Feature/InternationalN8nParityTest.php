<?php

namespace Tests\Feature;

use App\Models\CloudImage;
use App\Models\CloudLocation;
use App\Models\CloudPlan;
use App\Models\Setting;
use App\Services\Cloud\CloudPricing;
use App\Services\Cloud\CloudPricingSnapshot;
use App\Services\Cloud\VpsTcSales;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class InternationalN8nParityTest extends TestCase
{
    use RefreshDatabase;

    private const PATHS = [
        'fa' => '/cloud/n8n',
        'en' => '/en/cloud/n8n',
        'tr' => '/tr/cloud/n8n',
        'ru' => '/ru/cloud/n8n',
        'az' => '/az/cloud/n8n',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        config(['international-market.enabled_locales' => 'ru,az']);
        Setting::put('n8n_sales_enabled', '1');
        Setting::put('n8n_license_confirmed', '1');
        Setting::put('n8n_iran_sales_enabled', '1');
        $this->mock(CloudPricingSnapshot::class, function ($mock): void {
            $mock->shouldReceive('current')->andReturn(true);
            $mock->shouldReceive('excludedProviders')->andReturn([]);
        });
        $this->mock(VpsTcSales::class)->shouldReceive('enabled')->andReturn(true);
        $this->partialMock(CloudPricing::class)->shouldReceive('eurToToman')->andReturn(100000);
    }

    public function test_shared_configurators_keep_the_real_catalogue_faq_and_existing_console_handoff(): void
    {
        config(['international-market.shared_public_pages' => ['ru' => ['n8n'], 'az' => ['n8n']]]);
        $germany = $this->plan('hetzner', 'de-falkenstein');
        $turkey = $this->plan('vpstc', 'tr-istanbul');
        $iran = $this->plan('proxmox', 'ir-tehran');
        $selection = ['country' => 'TR', 'location' => $turkey->location_code, 'plan' => $turkey->slug,
            'cycle' => 'yearly', 'label' => 'Synthetic workflow', 'billing_mode' => 'hourly'];
        $alternates = $this->urls(...array_keys(self::PATHS)) + ['x-default' => url(self::PATHS['fa'])];
        $headings = [];

        foreach (self::PATHS as $locale => $path) {
            $response = $this->get($path.'?'.http_build_query($selection))->assertOk()->assertViewIs('pages.n8n');
            $dom = $this->document($response->getContent());
            $this->assertSame($locale, $dom->evaluate('string(/html/@lang)'), $path);
            $this->assertSame($locale === 'fa' ? 'rtl' : 'ltr', $dom->evaluate('string(/html/@dir)'), $path);
            $this->assertSame(1, $dom->query('//head/link[@rel="canonical"]')->length, $path);
            $this->assertSame(url($path), $dom->evaluate('string(//head/link[@rel="canonical"]/@href)'), $path);
            $this->assertSame(url($path), $dom->evaluate('string(//head/meta[@property="og:url"]/@content)'), $path);
            $this->assertEquals($alternates, $this->alternates($dom), $path);
            $href = $dom->evaluate('string((//a[@data-n8n-lang-dest="az"])[1]/@href)');
            $this->assertLocalSelection($href, self::PATHS['az'], [
                'country' => 'TR', 'location' => $turkey->location_code, 'plan' => $turkey->slug, 'cycle' => 'yearly',
            ], 'n8n-details');
            $this->assertSame(1, $dom->query('//main//h1')->length, $path);
            $headings[$locale] = trim($dom->evaluate('string(//main//h1)'));

            $countries = $locale === 'fa' ? ['IR', 'DE', 'TR'] : ['DE', 'TR'];
            $this->assertSame($countries, $response->viewData('n8nCountries'), $path);
            $this->assertSame($countries, array_map(fn ($node) => $node->getAttribute('data-n8n-country'),
                iterator_to_array($dom->query('//*[@data-n8n-config]//a[@data-n8n-country]'))), $path);
            $cards = $response->viewData('n8nCards');
            $this->assertEqualsCanonicalizing($countries, array_column($cards, 'country'), $path);
            $this->assertSame(count($countries), $dom->query('//*[@id="n8n-rates"]//tbody/tr')->length, $path);
            if ($locale !== 'fa') {
                $this->assertStringNotContainsString($iran->slug, $response->getContent(), $path);
            }

            $questions = $dom->query('//*[@id="n8n-faq"]//details');
            $this->assertSame(7, $questions->length, $path);
            $schema = $this->schemas($dom);
            $this->assertSame(url($path), $schema['Service']['url'], $path);
            $this->assertCount(7, $schema['FAQPage']['mainEntity'], $path);
            foreach ($questions as $index => $details) {
                $this->assertSame(trim($schema['FAQPage']['mainEntity'][$index]['name']), trim($dom->evaluate('string(./summary/text()[1])', $details)), $path);
                $this->assertSame(trim($schema['FAQPage']['mainEntity'][$index]['acceptedAnswer']['text']), trim($dom->evaluate('string(./p)', $details)), $path);
            }
            $this->assertCount(count($countries), $schema['Service']['offers'], $path);
            foreach ($schema['Service']['offers'] as $offer) {
                $this->assertSame($locale === 'fa' ? 'IRR' : 'EUR', $offer['priceCurrency']);
                $this->assertSame($locale === 'fa' ? '12000000' : '12.00', $offer['price']);
                $this->assertSame('MON', $offer['priceSpecification']['unitCode']);
                $this->assertFalse($offer['priceSpecification']['valueAddedTaxIncluded']);
                $this->assertSame($path, parse_url($offer['url'], PHP_URL_PATH));
            }

            $this->assertSame('TR', $dom->evaluate('string(//*[@data-n8n-config]/@data-country)'));
            $this->assertSame('1', $dom->evaluate('string(//*[@data-n8n-config]/@data-enabled)'));
            $form = '//main//form[@data-n8n-order]';
            $this->assertSame(1, $dom->query($form.'[@method="get"]')->length);
            $this->assertSame(1, $dom->query($form.'//button[@type="submit" and not(@disabled)]')->length);
            $this->assertSame(1, $dom->query($form.'//input[@name="cycle" and @value="yearly" and @checked]')->length);
            $this->assertSame(1, $dom->query($form.'//input[@name="billing_mode" and @disabled and not(@checked)]')->length);
            foreach (['application' => 'n8n', 'location' => $turkey->location_code, 'plan' => $turkey->slug,
                'image' => 'ubuntu-24.04', 'label' => 'Synthetic workflow'] as $key => $value) {
                $this->assertSame($value, $dom->evaluate('string('.$form.'//input[@name="'.$key.'"]/@value)'), $path);
            }

            if (in_array($locale, ['ru', 'az'], true)) {
                $action = $dom->evaluate('string('.$form.'/@action)');
                $this->assertSame('https', parse_url($action, PHP_URL_SCHEME));
                $this->assertSame('console.servernet.cloud', parse_url($action, PHP_URL_HOST));
                $this->assertSame('/en/account/cloud-store', parse_url($action, PHP_URL_PATH));
                $this->assertSame(1, $dom->query($form.'//button[@type="submit"]//*[@lang="en"]')->length, $path);
                $this->assertSame(0, $dom->query('//main//form[translate(@method,"POST","post")="post"]')->length);
                $this->assertDoesNotMatchRegularExpression('~\b(?:n8n|managed-n8n|search-growth)\.[a-z][a-z0-9_.-]*~i', $dom->evaluate('string(//main)'));
                $this->assertLocalSelection($dom->evaluate('string(//main//a[@data-n8n-country="TR"]/@href)'), $path, ['country' => 'TR'], 'configure');
                $this->assertLocalSelection($dom->evaluate('string(//*[@data-n8n-country-packages="TR"]//a[@data-n8n-plan]/@href)'),
                    $path, ['country' => 'TR', 'location' => $turkey->location_code, 'plan' => $turkey->slug], 'n8n-details');

                $germanSelection = ['country' => 'DE', 'location' => $germany->location_code, 'plan' => $germany->slug];
                $germanLink = $dom->evaluate('string(//*[@data-n8n-country-packages="DE"]//a[@data-n8n-plan]/@href)');
                $this->assertLocalSelection($germanLink, $path, $germanSelection, 'n8n-details');
                $hourly = $this->document($this->get($path.'?'.http_build_query($germanSelection + ['billing_mode' => 'hourly']))
                    ->assertOk()->assertViewIs('pages.n8n')->getContent());
                $this->assertSame(1, $hourly->query($form.'//input[@name="billing_mode" and @checked and not(@disabled)]')->length);

                $this->post($path)->assertStatus(405);
                $private = '/'.$locale.'/account/cloud-store';
                $this->get($private)->assertNotFound();
                $blocked = $this->post($private);
                $this->assertContains($blocked->getStatusCode(), [404, 405]);
                $this->assertDoesNotMatchRegularExpression('/\bPOST\b/i', (string) $blocked->headers->get('Allow'));
            }
        }

        foreach (['ru', 'az'] as $locale) {
            $this->assertNotSame('', $headings[$locale]);
            $this->assertNotSame($headings['en'], $headings[$locale]);
        }
        $this->assertNotSame($headings['ru'], $headings['az']);
        $this->assertNoCommerceWrites();
    }

    public function test_turning_off_sales_or_parity_does_not_open_purchase_routes_or_mix_hreflang_clusters(): void
    {
        $germany = $this->plan('hetzner', 'de-falkenstein');
        $query = '?'.http_build_query(['country' => 'DE', 'location' => $germany->location_code, 'plan' => $germany->slug]);
        config(['international-market.shared_public_pages' => ['ru' => ['n8n']]]);
        $fullUrls = $this->urls('fa', 'en', 'tr', 'ru') + ['x-default' => url(self::PATHS['fa'])];
        $az = $this->document($this->get(self::PATHS['az'])->assertOk()->assertViewIs('pages.international-market')->getContent());
        $this->assertEquals($this->urls('az'), $this->alternates($az));
        foreach (['n8n_sales_enabled', 'n8n_license_confirmed'] as $gate) {
            Setting::put($gate, '0');
            foreach (['en', 'ru'] as $locale) {
                $dom = $this->document($this->get(self::PATHS[$locale].$query)->assertOk()->assertViewIs('pages.n8n')->getContent());
                $this->assertEquals($fullUrls, $this->alternates($dom));
                $this->assertSame('0', $dom->evaluate('string(//*[@data-n8n-config]/@data-enabled)'));
                $this->assertSame(1, $dom->query('//form[@data-n8n-order]//button[@type="submit" and @disabled]')->length);
                $this->assertArrayNotHasKey('offers', $this->schemas($dom)['Service']);
            }
            Setting::put($gate, '1');
        }

        config(['international-market.shared_public_pages' => []]);
        foreach (['ru', 'az'] as $locale) {
            $dom = $this->document($this->get(self::PATHS[$locale].$query)->assertOk()->assertViewIs('pages.international-market')->getContent());
            $this->assertEquals($this->urls('ru', 'az'), $this->alternates($dom));
            $this->assertSame(0, $dom->query('//*[@data-n8n-config]')->length);
        }
        $this->assertNoCommerceWrites();
    }

    private function plan(string $provider, string $location): CloudPlan
    {
        CloudLocation::create(['code' => $location, 'country' => strtoupper(substr($location, 0, 2)),
            'city' => 'Fixture city', 'is_active' => true]);
        $plan = CloudPlan::create(['provider' => $provider, 'provider_ref' => 'fixture-'.$location,
            'provider_location' => $location, 'location_code' => $location, 'slug' => 'cv-n8n-fixture-'.$location,
            'public_name' => 'Synthetic n8n plan', 'vcpu' => 2, 'ram_mb' => 4096, 'disk_gb' => 40,
            'disk_type' => 'nvme', 'arch' => 'x86', 'cpu_kind' => 'shared', 'cost_eur_cents' => 300,
            'price_eur_cents' => 1000, 'price_irt' => 1000000, 'is_active' => true,
            'in_stock' => true, 'admin_disabled' => false]);
        CloudImage::create(['provider' => $provider,
            'provider_ref' => $provider === 'vpstc' ? $plan->provider_ref.'|ubuntu' : 'fixture-ubuntu-'.$location,
            'key' => 'ubuntu-24.04', 'kind' => 'os', 'family' => 'ubuntu', 'version' => '24.04',
            'label' => 'Ubuntu 24.04', 'arch' => 'x86', 'min_ram_mb' => 1024, 'min_disk_gb' => 10, 'is_active' => true]);

        return $plan;
    }

    private function assertLocalSelection(string $link, string $path, array $expected, string $fragment): void
    {
        $this->assertSame($path, parse_url($link, PHP_URL_PATH));
        $this->assertSame($fragment, parse_url($link, PHP_URL_FRAGMENT));
        parse_str((string) parse_url($link, PHP_URL_QUERY), $query);
        $this->assertEquals($expected, $query);
    }

    private function assertNoCommerceWrites(): void
    {
        foreach (['services', 'invoices', 'cloud_instances'] as $table) {
            $this->assertDatabaseCount($table, 0);
        }
        Http::assertNothingSent();
    }

    private function urls(string ...$locales): array
    {
        $urls = [];
        foreach ($locales as $locale) {
            $urls[$locale] = url(self::PATHS[$locale]);
        }

        return $urls;
    }

    private function alternates(DOMXPath $dom): array
    {
        $links = [];
        foreach ($dom->query('//head/link[@rel="alternate" and @hreflang]') as $node) {
            $code = $node->getAttribute('hreflang');
            $this->assertArrayNotHasKey($code, $links, 'Repeated hreflang '.$code);
            $links[$code] = $node->getAttribute('href');
        }

        return $links;
    }

    private function schemas(DOMXPath $dom): array
    {
        $schemas = [];
        foreach ($dom->query('//main//script[@type="application/ld+json"]') as $node) {
            $data = json_decode($node->textContent, true, flags: JSON_THROW_ON_ERROR);
            $schemas[$data['@type']] = $data;
        }

        return $schemas;
    }

    private function document(string $html): DOMXPath
    {
        $document = new DOMDocument;
        @$document->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NONET);

        return new DOMXPath($document);
    }
}
