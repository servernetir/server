<?php

namespace Tests\Feature;

use App\Models\CloudImage;
use App\Models\CloudLocation;
use App\Models\CloudPlan;
use App\Providers\AppServiceProvider;
use App\Services\Cloud\SaladClient;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Lang;
use Tests\Support\SeedsCatalogPricing;
use Tests\TestCase;

class InternationalCloudGpuParityTest extends TestCase
{
    use RefreshDatabase;
    use SeedsCatalogPricing;

    private const LEGACY = ['fa', 'en', 'tr'];

    private const MARKETS = ['ru', 'az'];

    public function test_incomplete_localized_gpu_guide_never_turns_the_shared_page_on(): void
    {
        Lang::addLines(['gpu-public.practical.cards' => []], 'ru');

        $this->get('/ru/gpu')->assertOk()->assertViewIs('pages.international-market');
        $this->get('/az/gpu')->assertOk()->assertViewIs('pages.gpu');
        $english = $this->get('/en/gpu')->assertOk();
        $english->assertDontSee('hreflang="ru"', false)->assertSee('hreflang="az"', false);
        Http::assertNothingSent();
    }

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        Cache::flush();
        $this->seedCatalogPricing();
        config([
            'international-market.enabled_locales' => 'ru,az',
            'international-market.shared_public_pages' => ['ru' => ['vps', 'gpu'], 'az' => ['vps', 'gpu']],
        ]);
    }

    public function test_five_cloud_catalogues_share_sellable_prices_locations_and_the_existing_checkout(): void
    {
        CloudLocation::create(['code' => 'de-frankfurt', 'country' => 'DE', 'city' => 'Frankfurt', 'is_active' => true]);
        CloudLocation::create(['code' => 'ir-tehran', 'country' => 'IR', 'city' => 'Tehran', 'is_active' => true]);
        $plan = $this->plan('hetzner', 'de-frankfurt', 'cv-parity-germany', ['public_name' => 'Synthetic VPS DE']);
        $iran = $this->plan('proxmox', 'ir-tehran', 'cv-parity-domestic', ['public_name' => 'Synthetic VPS IR']);
        $soldOut = $this->plan('hetzner', 'de-frankfurt', 'cv-parity-sold-out', ['in_stock' => false]);
        $headings = [];
        $allLocales = [...self::LEGACY, ...self::MARKETS];
        $alternates = $this->urls('cloud', $allLocales) + ['x-default' => url('/cloud')];

        foreach ($allLocales as $locale) {
            $path = $this->path($locale, 'cloud');
            $response = $this->get($path.'?utm_source=parity')->assertOk()->assertViewIs('pages.cloud');
            $dom = $this->document($response->getContent());
            $headings[$locale] = $this->assertIdentity($dom, $locale, $path, $alternates);
            foreach (['locations', 'plans', 'clp-country', 'faq'] as $id) {
                $this->assertSame(1, $dom->query('//main//*[@id="'.$id.'"]')->length, $path);
            }

            $rows = collect($response->viewData('rows'))->keyBy('slug');
            $this->assertSame($locale === 'fa', $rows->has($iran->slug), $path);
            $this->assertFalse($rows->has($soldOut->slug), $path);
            $this->assertCount($locale === 'fa' ? 2 : 1, $rows, $path);
            $row = $rows->get($plan->slug);
            $this->assertSame((int) $plan->price_irt, $row['price_n'], $path);
            $this->assertSame((int) $plan->price_eur_cents, $row['eur'], $path);
            $rowSelector = '//*[@id="clp-body"]/tr[@data-c="DE"]';
            $this->assertSame(1, $dom->query($rowSelector)->length, $path);
            $this->assertStringContainsString('Synthetic VPS DE', $dom->evaluate('string('.$rowSelector.')'), $path);
            $this->assertStringContainsString($plan->priceLabel($locale), $dom->evaluate('string('.$rowSelector.')'), $path);
            $schema = $this->schema($dom, 'ItemList');
            $this->assertSame($rows->count(), $schema['numberOfItems']);
            $item = collect($schema['itemListElement'])->first(fn ($item) => str_starts_with($item['item']['name'], 'Synthetic VPS DE'));
            $this->assertNotNull($item, $path);
            $this->assertSame($locale === 'fa' ? 'IRR' : 'EUR', $item['item']['offers']['priceCurrency']);
            $this->assertSame($locale === 'fa' ? (string) ($plan->price_irt * 10) : '5.70', $item['item']['offers']['price']);

            if (in_array($locale, self::MARKETS, true)) {
                $detail = $dom->evaluate('string('.$rowSelector.'/td[@class="cvps-td-l"]/a[@hreflang="en"]/@href)');
                $country = $dom->evaluate('string(//*[@id="locations"]//a[@class="cvps-country" and @hreflang="en"]/@href)');
                $this->assertSame('/en/cloud/de-frankfurt', parse_url($detail, PHP_URL_PATH), $path);
                $this->assertSame('/en/vps/germany', parse_url($country, PHP_URL_PATH), $path);
                $checkout = $dom->evaluate('string('.$rowSelector.'//a[@class="cvps-buy" and @hreflang="en"]/@href)');
                $this->assertSame('https', parse_url($checkout, PHP_URL_SCHEME));
                $this->assertSame('console.servernet.cloud', parse_url($checkout, PHP_URL_HOST));
                $this->assertSame('/en/account/cloud-store', parse_url($checkout, PHP_URL_PATH));
                parse_str((string) parse_url($checkout, PHP_URL_QUERY), $query);
                $this->assertEquals(['location' => 'de-frankfurt', 'plan' => $plan->slug], $query);
                $this->assertSame(0, $dom->query('//main//form[translate(@method,"POST","post")="post"]')->length);
                $this->assertDoesNotMatchRegularExpression('~\b(?:ui\.cloud_[a-z0-9_]+|cloud-catalog\.[a-z0-9_.-]+)~i', $dom->evaluate('string(//main)'));
                $this->assertWriteRouteAbsent('/'.$locale.'/account/cloud-store');
            }
        }
        $this->assertLocalizedHeadings($headings);
        $this->assertNoCommercialEffects();
    }

    public function test_gpu_market_configurator_hands_only_valid_public_selections_to_native_english_get(): void
    {
        CloudLocation::create(['code' => 'global-gpu', 'country' => 'XX', 'is_active' => true]);
        $first = $this->gpu('cv-parity-gpu-first', 'GTX 1650', 2_000_000);
        $chosen = $this->gpu('cv-parity-gpu-selected', 'RTX 3090', 4_000_000);
        $this->gpu('cv-parity-gpu-unavailable', 'RTX 4090', 6_000_000, false);
        foreach (['gpu-jupyter', 'gpu-comfyui'] as $app) {
            CloudImage::create(['provider' => 'salad', 'key' => $app, 'provider_ref' => SaladClient::APPS[$app]['ref'],
                'kind' => 'app', 'family' => $app, 'label' => SaladClient::APPS[$app]['label'], 'arch' => 'x86', 'is_active' => true]);
        }
        $allLocales = [...self::LEGACY, ...self::MARKETS];
        $alternates = $this->urls('gpu', $allLocales) + ['x-default' => url('/gpu')];
        $headings = [];
        $form = '//main//form[@id="gpu-configure"]';

        foreach ($allLocales as $locale) {
            $path = $this->path($locale, 'gpu');
            $response = $this->get($path.'?utm_source=parity')->assertOk()->assertViewIs('pages.gpu');
            $dom = $this->document($response->getContent());
            $headings[$locale] = $this->assertIdentity($dom, $locale, $path, $alternates);
            $this->assertSame(1, $dom->query('//*[@id="gpu-decision-guide"]')->length, $path);
            $this->assertGreaterThan(0, $dom->query('//section[@aria-labelledby="gpu-faq-title"]//details')->length, $path);
            $service = $this->schema($dom, 'Service');
            $this->assertSame(url($path), $service['url'], $path);
            $this->assertArrayNotHasKey('offers', $service, 'Interruptible GPU capacity is not a reserved offer.');
            $this->assertSame([$first->slug, $chosen->slug], array_column($response->viewData('cards'), 'slug'), $path);
            $this->assertSame($chosen->hourlyIrt(), (int) $dom->evaluate('string('.$form.'//input[@name="plan" and @value="'.$chosen->slug.'"]/@data-rate)'), $path);
            $this->assertSame(1, $dom->query($form.'//input[@name="image" and @value="gpu-comfyui"]')->length, $path);
            $action = $dom->evaluate('string('.$form.'/@action)');

            if (in_array($locale, self::LEGACY, true)) {
                $this->assertSame($this->path($locale, 'gpu/order'), parse_url($action, PHP_URL_PATH));
                $this->assertSame(1, $dom->query($form.'[@method="post"]//input[@name="_token"]')->length, $path);

                continue;
            }

            $this->assertSame(url('/en/gpu').'#gpu-configure', $action, $path);
            $this->assertSame(1, $dom->query($form.'[@method="get"]')->length, $path);
            $this->assertSame(0, $dom->query($form.'//*[@name and not(@name="plan" or @name="image")]')->length, $path);
            $this->assertSame(0, $dom->query('//main//form[translate(@method,"POST","post")="post"]')->length, $path);
            $this->assertDoesNotMatchRegularExpression('~\b(?:ui\.gpu_[a-z0-9_]+|gpu(?:-public)?\.[a-z0-9_.-]+)~i', $dom->evaluate('string(//main)'));
            $this->post($path)->assertStatus(405);
            $this->assertWriteRouteAbsent('/'.$locale.'/gpu/order');
        }

        $query = http_build_query(['plan' => $chosen->slug, 'image' => 'gpu-comfyui', 'units' => 99,
            'label' => 'should-not-prefill', 'quotes' => [$chosen->slug => 1]]);
        $prefilled = $this->document($this->get('/en/gpu?'.$query)->assertOk()->assertViewIs('pages.gpu')->getContent());
        $this->assertSame(url('/en/gpu'), $prefilled->evaluate('string(//head/link[@rel="canonical"]/@href)'));
        $this->assertSame($chosen->slug, $prefilled->evaluate('string('.$form.'//input[@name="plan" and @checked]/@value)'));
        $this->assertSame('gpu-comfyui', $prefilled->evaluate('string('.$form.'//input[@name="image" and @checked]/@value)'));
        $this->assertSame(0, $prefilled->query($form.'//input[@name="units"]')->length);
        $this->assertSame('', $prefilled->evaluate('string('.$form.'//input[@name="label"]/@value)'));
        $this->assertSame($chosen->hourlyIrt(), (int) $prefilled->evaluate('string('.$form.'//input[@name="quotes['.$chosen->slug.']"]/@value)'));

        $bad = $this->document($this->get('/en/gpu?plan[]=cv-parity-gpu-selected&image[]=gpu-comfyui')->assertOk()->getContent());
        $this->assertSame($first->slug, $bad->evaluate('string('.$form.'//input[@name="plan" and @checked]/@value)'));
        $this->assertSame('gpu-jupyter', $bad->evaluate('string('.$form.'//input[@name="image" and @checked]/@value)'));
        $this->assertLocalizedHeadings($headings);
        $this->assertNoCommercialEffects();
    }

    public function test_flags_preserve_compact_pages_and_keep_mixed_alternate_clusters_separate(): void
    {
        config(['international-market.shared_public_pages' => ['ru' => ['vps'], 'az' => ['gpu']]]);
        foreach (['cloud' => ['ru', 'az'], 'gpu' => ['az', 'ru']] as $page => [$full, $compact]) {
            $view = 'pages.'.$page;
            $expected = $this->urls($page, [...self::LEGACY, $full]) + ['x-default' => url('/'.$page)];
            foreach (['en', $full] as $locale) {
                $html = $this->get($this->path($locale, $page))->assertOk()->assertViewIs($view)->getContent();
                $this->assertEquals($expected, $this->alternates($this->document($html)));
            }
            $html = $this->get($this->path($compact, $page))->assertOk()->assertViewIs('pages.international-market')->getContent();
            $this->assertEquals($this->urls($page, [$compact]), $this->alternates($this->document($html)));
        }

        config(['international-market.shared_public_pages' => []]);
        foreach (['cloud', 'gpu'] as $page) {
            foreach (self::MARKETS as $locale) {
                $html = $this->get($this->path($locale, $page))->assertOk()->assertViewIs('pages.international-market')->getContent();
                $this->assertEquals($this->urls($page, self::MARKETS), $this->alternates($this->document($html)));
            }
        }
        $this->assertSame(self::LEGACY, array_keys(AppServiceProvider::LOCALES));
        $this->assertNoCommercialEffects();
    }

    private function plan(string $provider, string $location, string $slug, array $overrides = []): CloudPlan
    {
        return CloudPlan::create($overrides + ['provider' => $provider, 'provider_ref' => $slug,
            'provider_location' => $location, 'location_code' => $location, 'slug' => $slug,
            'public_name' => 'Synthetic plan', 'vcpu' => 2, 'ram_mb' => 4096, 'disk_gb' => 40,
            'disk_type' => 'ssd', 'arch' => 'x86', 'cost_eur_cents' => 300, 'price_eur_cents' => 570,
            'price_irt' => 1_440_000, 'is_active' => true, 'in_stock' => true]);
    }

    private function gpu(string $slug, string $model, int $price, bool $inStock = true): CloudPlan
    {
        return $this->plan('salad', 'global-gpu', $slug, ['provider_location' => 'global', 'public_name' => $model,
            'gpu_model' => $model, 'gpu_vram_mb' => 24576, 'gpu_count' => 1, 'is_interruptible' => true,
            'vcpu' => 8, 'ram_mb' => 30720, 'disk_gb' => 150, 'cost_eur_cents' => 1000,
            'price_eur_cents' => intdiv($price, 1000), 'price_irt' => $price, 'cost_hour_eur_micro' => 15000, 'in_stock' => $inStock]);
    }

    private function assertIdentity(DOMXPath $dom, string $locale, string $path, array $alternates): string
    {
        $this->assertSame($locale, $dom->evaluate('string(/html/@lang)'), $path);
        $this->assertSame($locale === 'fa' ? 'rtl' : 'ltr', $dom->evaluate('string(/html/@dir)'), $path);
        $this->assertSame(1, $dom->query('//head/link[@rel="canonical"]')->length, $path);
        $this->assertSame(url($path), $dom->evaluate('string(//head/link[@rel="canonical"]/@href)'), $path);
        $this->assertSame(url($path), $dom->evaluate('string(//head/meta[@property="og:url"]/@content)'), $path);
        $this->assertEquals($alternates, $this->alternates($dom), $path);
        $this->assertSame(1, $dom->query('//main//h1')->length, $path);

        return trim($dom->evaluate('string(//main//h1)'));
    }

    private function assertLocalizedHeadings(array $headings): void
    {
        foreach (self::MARKETS as $locale) {
            $this->assertNotSame('', $headings[$locale]);
            $this->assertNotSame($headings['en'], $headings[$locale]);
        }
        $this->assertNotSame($headings['ru'], $headings['az']);
    }

    private function assertWriteRouteAbsent(string $path): void
    {
        $this->get($path)->assertNotFound();
        $blocked = $this->post($path);
        $this->assertContains($blocked->getStatusCode(), [404, 405], $path);
        $this->assertDoesNotMatchRegularExpression('/\bPOST\b/i', (string) $blocked->headers->get('Allow'), $path);
    }

    private function assertNoCommercialEffects(): void
    {
        foreach (['services', 'invoices', 'credit_ledger', 'cloud_instances'] as $table) {
            $this->assertDatabaseCount($table, 0);
        }
        $this->assertNull(session('gpu_public_order'));
        Http::assertNothingSent();
    }

    private function path(string $locale, string $page): string
    {
        return ($locale === 'fa' ? '' : '/'.$locale).'/'.$page;
    }

    private function urls(string $page, array $locales): array
    {
        $result = [];
        foreach ($locales as $locale) {
            $result[$locale] = url($this->path($locale, $page));
        }

        return $result;
    }

    private function alternates(DOMXPath $dom): array
    {
        $links = [];
        foreach ($dom->query('//head/link[@rel="alternate" and @hreflang]') as $link) {
            $code = $link->getAttribute('hreflang');
            $this->assertArrayNotHasKey($code, $links, 'Repeated hreflang '.$code);
            $links[$code] = $link->getAttribute('href');
        }

        return $links;
    }

    private function schema(DOMXPath $dom, string $type): array
    {
        foreach ($dom->query('//main//script[@type="application/ld+json"]') as $script) {
            $decoded = json_decode($script->textContent, true, flags: JSON_THROW_ON_ERROR);
            if (($decoded['@type'] ?? null) === $type) {
                return $decoded;
            }
        }

        $this->fail('Missing structured data: '.$type);
    }

    private function document(string $html): DOMXPath
    {
        $document = new DOMDocument;
        @$document->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NONET);

        return new DOMXPath($document);
    }
}
