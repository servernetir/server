<?php

namespace Tests\Feature;

use App\Http\Controllers\PartsShopController;
use App\Http\Controllers\ServerShopController;
use App\Models\PhysicalServer;
use App\Models\ServerPart;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class HardwareOrganicGrowthTest extends TestCase
{
    use RefreshDatabase;

    private function part(string $slug, array $fields = []): void
    {
        ServerPart::create($fields + [
            'slug' => $slug, 'category' => 'ram', 'brand' => 'HPE',
            'active' => true, 'condition' => 'catalog', 'price_contact' => true,
            'in_stock' => false, 'compat_gens' => ['gen9'],
            'name' => ['fa' => $slug, 'en' => $slug, 'tr' => $slug],
        ]);
    }

    public function test_curated_landing_pages_are_localized_discoverable_and_do_not_claim_unverified_stock(): void
    {
        Cache::flush();
        $this->part('gen9-ecc-demo');
        $this->part('gen10-ecc-demo', ['compat_gens' => ['gen10']]);
        $this->part('unknown-compat-demo', ['compat_gens' => null]);
        $this->part('inactive-demo', ['active' => false]);

        foreach (['fa' => '', 'en' => '/en', 'tr' => '/tr'] as $locale => $prefix) {
            $path = $prefix.'/parts/catalog/hp-gen9-ram';
            $html = $this->get($path)->assertOk()->getContent();
            $this->assertStringContainsString(config('hardware_topics.hp-gen9-ram.title.'.$locale), $html);
            $this->assertStringContainsString('rel="canonical" href="'.url($path).'"', $html);
            $this->assertStringNotContainsString('name="robots" content="noindex', $html);
            $this->assertStringContainsString($prefix.'/parts/ram/gen9-ecc-demo', $html);
            $this->assertStringNotContainsString('/parts/ram/gen10-ecc-demo', $html);
            $this->assertStringNotContainsString('/parts/ram/unknown-compat-demo', $html);
            $this->assertStringNotContainsString('/parts/ram/inactive-demo', $html);
            $this->assertStringNotContainsString('"@type":"Offer"', $html);
            $this->assertStringNotContainsString('shop_seo.', $html);
            $this->assertSame(1, preg_match_all('/<h1\b/', $html));
            $this->get($prefix.'/parts')->assertOk()->assertSee($path, false);
            $this->get($prefix.'/parts/ram')->assertOk()->assertSee($path, false);
        }

        foreach (['/sitemap.xml', '/hardware-sitemap.xml'] as $sitemap) {
            $xml = $this->get($sitemap)->assertOk()->getContent();
            foreach (['', '/en', '/tr'] as $prefix) {
                $this->assertStringContainsString('<loc>'.url($prefix.'/parts/catalog/hp-gen9-ram').'</loc>', $xml);
            }
            $this->assertStringNotContainsString('/parts/compare', $xml);
        }
        $this->get('/llms.txt')->assertOk()->assertSee('/en/parts/catalog/hp-gen9-ram', false);
        $this->get('/parts/catalog/arbitrary-filter')->assertNotFound();
        $this->get('/parts/ram?gen=gen9')->assertOk()->assertSee('noindex,follow', false);
    }

    public function test_cooling_landing_page_is_scoped_to_its_actual_subtype(): void
    {
        $this->part('fan-demo', ['category' => 'other', 'attrs' => ['kind' => 'cooling']]);
        $this->part('rail-demo', ['category' => 'other', 'attrs' => ['kind' => 'rail']]);
        $this->get('/parts/catalog/server-fans')->assertOk()
            ->assertSee('/parts/other/fan-demo', false)
            ->assertDontSee('/parts/other/rail-demo', false);
    }

    public function test_every_topic_has_translations_and_an_existing_category(): void
    {
        foreach (config('hardware_topics') as $slug => $data) {
            $this->assertArrayHasKey($data['category'], ServerPart::CATEGORIES);
            foreach (['title', 'intro', 'advice'] as $field) {
                foreach (['fa', 'en', 'tr'] as $locale) {
                    $this->assertNotEmpty($data[$field][$locale], "$slug $field $locale");
                }
            }
        }
    }

    public function test_hardware_guidance_copy_and_all_effective_guides_use_selected_locale(): void
    {
        $originalLocale = app()->getLocale();
        try {
            $copy = config('hardware_shop.copy');
            $kinds = config('hardware_shop.kinds');
            foreach (['fa', 'en', 'tr', 'ru', 'az', 'fr', 'ar'] as $locale) {
                app()->setLocale($locale);
                foreach ($copy as $key => $versions) {
                    $this->assertArrayHasKey($locale, $versions);
                    $this->assertSame($versions[$locale], \App\Services\Shop\HardwarePresentation::text($key));
                }
                foreach ($kinds as $versions) {
                    $this->assertArrayHasKey($locale, $versions);
                    $this->assertSame($versions[$locale], lc($versions));
                }
                foreach (config('hardware_shop.guides') as $category => $guide) {
                    $this->assertSame($guide, \App\Services\Shop\HardwarePresentation::guide($category));
                    // Isolated rendering of the actual shared guide, not activation
                    // or public URL acceptance for the four new languages.
                    $html = view('partials.hardware-guide', ['hardwareCategory' => $category])->render();
                    $this->assertStringContainsString(e($copy['decision_guide'][$locale]), $html);
                    foreach ($guide as $section) {
                        foreach (['title', 'body'] as $field) {
                            $this->assertStringContainsString(e($section[$field][$locale]), $html);
                            if (in_array($locale, ['ru', 'az', 'fr', 'ar'], true)) {
                                $this->assertStringNotContainsString(e($section[$field]['en']), $html);
                            }
                        }
                    }
                }
            }
        } finally {
            app()->setLocale($originalLocale);
        }
    }

    public function test_competitor_gap_batch_is_quote_only_and_imports_with_real_specs(): void
    {
        // Isolated fixture routes exercise the production controller, locale
        // middleware, database model and shared Blade. They do not publish
        // these paths, change the checkout locale set or enable a market.
        self::assertTrue(app()->environment('testing'));
        self::assertSame('sqlite', config('database.default'));
        self::assertSame(':memory:', config('database.connections.sqlite.database'));
        self::assertEmpty(config('database.connections.sqlite.url'));
        Http::preventStrayRequests();
        $prefixes = ['fa' => '', 'en' => '/en', 'tr' => '/tr'];
        foreach (['ru', 'az', 'fr', 'ar'] as $locale) {
            $prefixes[$locale] = '/__test-hardware-render/'.$locale;
            Route::prefix($prefixes[$locale])->name('hardware-render-fixture.'.$locale.'.')
                ->middleware(['web', 'locale:'.$locale])
                ->group(function (): void {
                    Route::get('/servers/{slug}', [ServerShopController::class, 'show'])->name('servers.show');
                    Route::get('/parts/{category}/{slug}', [PartsShopController::class, 'show'])->name('parts.show');
                });
        }
        $manifest = database_path('catalog/hardware-growth-20261123.json');
        $folder = sys_get_temp_dir().'/hardware-growth-'.bin2hex(random_bytes(8));
        mkdir($folder, 0700);
        $receipt = $folder.'/receipt.json';
        try {
            $import = app(\App\Services\Shop\HardwareCatalogImport::class);
            $this->assertSame(5, $import->apply($manifest, $receipt)['insert']);
            $this->assertSame(5, $import->apply($manifest, $receipt, true)['insert']);
            foreach (json_decode(file_get_contents($manifest), true, 512, JSON_THROW_ON_ERROR) as $record) {
                $server = $record['kind'] === 'server';
                $path = $server
                    ? '/servers/'.$record['slug'] : '/parts/gpu/'.$record['slug'];
                foreach ($prefixes as $locale => $prefix) {
                    $response = $this->get($prefix.$path)->assertOk()
                        ->assertViewIs($server ? 'pages.server-detail' : 'pages.part-detail');
                    $html = $response->getContent();
                    $this->assertStringContainsString($record['reference'], $html);
                    $this->assertStringNotContainsString('"@type":"Offer"', $html);
                    $dom = $this->hardwareXPath($html);
                    $label = $record['slug'].'/'.$locale;
                    self::assertSame($locale, $dom->evaluate('string(/html/@lang)'), $label);
                    self::assertSame(in_array($locale, ['fa', 'ar'], true) ? 'rtl' : 'ltr', $dom->evaluate('string(/html/@dir)'), $label);
                    $data = $record['data'];
                    // Match each actual field within its product section,
                    // rather than accepting a phrase found in unrelated UI.
                    $fields = $server
                        ? ['name' => 'h1[@class="sd-name"]', 'tag' => 'p[@class="sd-tag"]', 'hero_d' => 'p[@class="sd-desc"]', 'description' => 'p[@class="sd-lead"]']
                        : ['name' => 'h1[@class="sp-detail-name"]', 'tagline' => 'p[@class="sp-detail-tag"]', 'summary' => 'p[@class="sp-detail-sum"]', 'body' => 'div[@class="sp-body"]'];
                    foreach ($fields as $field => $selector) {
                        self::assertSame($data[$field][$locale], trim($dom->evaluate('string(//'.$selector.')')), $label.'/'.$field);
                    }
                    if ($server) {
                        $paragraphs = $dom->query('//div[@class="sd-about"]/p[not(@class)]');
                        $copy = preg_split('/\n\s*\n/', $data['body'][$locale]);
                        self::assertSame($copy, array_map(fn ($node) => trim($node->textContent), iterator_to_array($paragraphs)), $label.'/body');
                        foreach (['strengths' => 'strong', 'weaknesses' => 'weak'] as $field => $class) {
                            $items = $dom->query('//div[@class="sd-sw-col '.$class.'"]/ul/li');
                            self::assertSame($data[$field][$locale], array_map(fn ($node) => trim($node->textContent), iterator_to_array($items)), $label.'/'.$field);
                        }
                    }
                    $rows = $dom->query($server ? '//div[@class="sd-specs"]//tr' : '//table[@class="sp-spec-table"]//tr');
                    self::assertCount(count($data['specs']), $rows);
                    foreach ($data['specs'] as $index => $spec) {
                        $row = $rows->item($index);
                        self::assertSame($spec['label'][$locale], trim($dom->evaluate('string(th)', $row)), $label.'/spec label '.$index);
                        self::assertSame($server ? $spec[$locale] : $spec['value'][$locale], trim($dom->evaluate('string(td)', $row)), $label.'/spec value '.$index);
                    }
                    if ($fixtureDir = getenv('DATACENTER_BROWSER_FIXTURES')) {
                        self::assertNotFalse(file_put_contents($fixtureDir.'/growth-'.$record['slug'].'-'.$locale.'.html', $html));
                    }
                }
            }
            $this->assertSame(5, $import->rollback($receipt)['rolled_back']);
        } finally {
            if (is_file($receipt)) unlink($receipt);
            rmdir($folder);
        }
    }

    public function test_physical_server_projection_keeps_existing_fallback_for_untranslated_rows(): void
    {
        $server = new PhysicalServer([
            'brand' => 'dell', 'condition' => 'catalog', 'price_contact' => true,
            'name' => ['fa' => 'سرور', 'en' => 'Server', 'tr' => 'Sunucu'],
            'description' => ['en' => 'Existing description'],
            'strengths' => ['en' => ['Existing strength']],
        ]);
        $original = $server->toShopArray();
        foreach (['ru', 'az', 'fr', 'ar'] as $locale) {
            self::assertArrayNotHasKey($locale, $original);
        }
        $server->name = $server->name + ['fr' => 'Serveur'];
        $server->strengths = $server->strengths + ['fr' => ['Atout']];
        $projected = $server->toShopArray();
        self::assertSame('Serveur', $projected['fr']['name']);
        self::assertSame(['Atout'], $projected['fr']['strengths']);
        self::assertSame('Existing description', $projected['fr']['desc']);
        self::assertSame($original, array_diff_key($projected, ['fr' => true]));
        self::assertSame(['contact' => true], $projected['price_from']);
    }

    private function hardwareXPath(string $html): DOMXPath
    {
        $document = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        try {
            self::assertTrue($document->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NONET));
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }

        return new DOMXPath($document);
    }
}
