<?php

namespace Tests\Feature;

use App\Models\ServerPart;
use App\Models\PhysicalServer;
use App\Http\Controllers\PartsShopController;
use App\Http\Controllers\ServerShopController;
use App\Services\Shop\HardwareCatalogImport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use DOMDocument;
use DOMXPath;
use Tests\TestCase;

class DatacenterEquipmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_reviewed_model_is_importable_and_has_a_localized_canonical_product_page(): void
    {
        // Disposable routes exercise the actual shared controller and view;
        // no public locale flag, access rule or production route is changed.
        self::assertTrue(app()->environment('testing'));
        self::assertSame('sqlite', config('database.default'));
        self::assertSame(':memory:', config('database.connections.sqlite.database'));
        self::assertEmpty(config('database.connections.sqlite.url'));
        Http::preventStrayRequests();
        $prefixes = ['fa'=>'', 'en'=>'/en', 'tr'=>'/tr'];
        foreach (['ru','az','fr','ar'] as $locale) {
            $prefixes[$locale] = '/__test-hardware-render/'.$locale;
            Route::prefix($prefixes[$locale])->name('equipment-render-fixture.'.$locale.'.')
                ->middleware(['web', 'locale:'.$locale])
                ->group(function (): void {
                    Route::get('/parts/compare', [PartsShopController::class, 'compare'])->name('parts.compare');
                    Route::get('/parts/catalog/{topic}', [PartsShopController::class, 'topic'])->name('parts.topic');
                    Route::get('/parts/{category}', [PartsShopController::class, 'category'])->name('parts.category');
                    Route::get('/parts/{category}/{slug}', [PartsShopController::class, 'show'])->name('parts.show');
                    Route::get('/servers', [ServerShopController::class, 'index'])->name('servers.index');
                    Route::get('/servers/hp/{gen}', [PartsShopController::class, 'generation'])->name('servers.generation');
                    Route::get('/servers/{slug}', [ServerShopController::class, 'show'])->name('servers.show');
                });
        }
        $manifest = database_path('catalog/datacenter-equipment-20261124.json');
        $records = json_decode(file_get_contents($manifest), true, 512, JSON_THROW_ON_ERROR);
        $folder = sys_get_temp_dir().'/datacenter-'.bin2hex(random_bytes(8));
        mkdir($folder, 0700);
        $receipt = $folder.'/receipt.json';
        try {
            $import = app(HardwareCatalogImport::class);
            $this->assertCount(74, $records);
            $this->assertSame(count($records), $import->apply($manifest, $receipt)['insert']);
            $this->assertSame(count($records), $import->apply($manifest, $receipt, true)['insert']);
            $this->assertSame(63, ServerPart::count());
            $this->assertSame(11, PhysicalServer::count());
            foreach (ServerPart::EQUIPMENT_CATEGORIES as $category => $meta) {
                $this->assertGreaterThanOrEqual(5, ServerPart::where('category', $category)->count());
            }
            foreach ($records as $record) {
                if ($record['kind'] === 'server') {
                    $server = PhysicalServer::where('slug', $record['slug'])->sole();
                    $this->assertTrue($server->price_contact);
                    $this->assertNull($server->price_eur);
                    foreach ($prefixes as $locale => $prefix) {
                        $path = $prefix.'/servers/'.$record['slug'];
                        $html = $this->get($path)->assertOk()->assertViewIs('pages.server-detail')->getContent();
                        $this->assertStringContainsString(e($record['data']['name'][$locale]), $html);
                        $this->assertStringContainsString(e($record['reference']), $html);
                        if (in_array($locale, ['fa','en','tr'], true)) {
                            $this->assertStringContainsString('rel="canonical" href="'.url($path).'"', $html);
                        }
                        $this->assertStringNotContainsString('"@type":"Offer"', $html);
                        $this->assertGreaterThan(300, mb_strlen($server->body[$locale]));
                        $this->assertServerCopy($record, $locale, $html);
                        $this->saveFixture('datacenter-'.$record['slug'].'-'.$locale, $html);
                    }
                    continue;
                }
                $part = ServerPart::where('slug', $record['slug'])->sole();
                $this->assertSame('catalog', $part->condition);
                $this->assertTrue($part->price_contact);
                $this->assertFalse($part->in_stock);
                $this->assertSame([], $part->compat_gens);
                $this->assertNull($part->price_eur);
                $this->assertNotEmpty($part->specs);
                $this->assertEmpty(array_diff(array_keys($part->attrs), array_keys(ServerPart::ATTR_LABELS)));
                foreach ($prefixes as $locale => $prefix) {
                    $path = $prefix.'/parts/'.$part->category.'/'.$part->slug;
                    $response = $this->get($path)->assertOk()->assertViewIs('pages.part-detail');
                    $html = $response->getContent();
                    $this->assertStringContainsString(e($record['data']['name'][$locale]), $html);
                    $this->assertStringContainsString(e($record['reference']), $html);
                    $this->assertStringContainsString(e($record['presentation']['limitation'][$locale]), $html);
                    if (in_array($locale, ['fa','en','tr'], true)) {
                        $this->assertStringContainsString('rel="canonical" href="'.url($path).'"', $html);
                    }
                    $this->assertStringNotContainsString('"@type":"Offer"', $html);
                    $this->assertStringNotContainsString('equipment.benefit', $html);
                    $this->assertGreaterThan(300, mb_strlen($part->body[$locale]));
                    $this->assertPartCopy($record, $locale, $html);
                    $this->saveFixture('datacenter-'.$record['slug'].'-'.$locale, $html);
                }
            }
            $this->assertSame(0, ServerPart::forGeneration('gen9')->count());
            $xml = $this->get('/hardware-sitemap.xml')->assertOk()->getContent();
            foreach (['','/en','/tr'] as $prefix) {
                foreach (array_keys(ServerPart::EQUIPMENT_CATEGORIES) as $category) {
                    $this->get($prefix.'/parts/'.$category)->assertOk()->assertSee($prefix.'/parts/planner', false);
                    $this->assertStringContainsString('<loc>'.url($prefix.'/parts/'.$category).'</loc>', $xml);
                }
                foreach ($records as $r) {
                    $path = $r['kind'] === 'server' ? '/servers/'.$r['slug'] : '/parts/'.$r['data']['category'].'/'.$r['slug'];
                    $this->assertStringContainsString('<loc>'.url($prefix.$path).'</loc>', $xml);
                }
            }
            $this->assertDynamicHardwarePages($prefixes);
            $this->assertSame(count($records), $import->rollback($receipt)['rolled_back']);
            $this->assertSame(0, ServerPart::count());
            $this->assertSame(0, PhysicalServer::count());
        } finally {
            if (is_file($receipt)) unlink($receipt);
            rmdir($folder);
        }
    }

    private function saveFixture(string $name, string $html): void
    {
        if ($fixtureDir = getenv('DATACENTER_BROWSER_FIXTURES')) {
            self::assertNotFalse(file_put_contents($fixtureDir.'/'.$name.'.html', $html));
        }
    }

    private function hardwareXPath(string $html, string $locale, string $label): DOMXPath
    {
        $document = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        try {
            self::assertTrue($document->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NONET));
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
        $dom = new DOMXPath($document);
        self::assertSame($locale, $dom->evaluate('string(/html/@lang)'), $label);
        self::assertSame(in_array($locale, ['fa','ar'], true) ? 'rtl' : 'ltr', $dom->evaluate('string(/html/@dir)'), $label);
        return $dom;
    }

    private function assertPartCopy(array $record, string $locale, string $html): void
    {
        $label = $record['slug'].'/'.$locale;
        $dom = $this->hardwareXPath($html, $locale, $label);
        foreach (['name'=>'h1[@class="sp-detail-name"]', 'tagline'=>'p[@class="sp-detail-tag"]',
            'summary'=>'p[@class="sp-detail-sum"]', 'body'=>'div[@class="sp-body"]'] as $field => $selector) {
            self::assertSame($record['data'][$field][$locale], trim($dom->evaluate('string(//'.$selector.')')), $label.'/'.$field);
        }
        $guide = $dom->query('//section[@class="hw-guide"]/div[@class="hw-guide-grid"]/article/p');
        self::assertGreaterThanOrEqual(2, $guide->length);
        self::assertSame($record['presentation']['benefit'][$locale], trim($guide->item(0)->textContent), $label.'/benefit');
        self::assertSame($record['presentation']['limitation'][$locale], trim($guide->item(1)->textContent), $label.'/limitation');
        $rows = $dom->query('//table[@class="sp-spec-table"]//tr');
        self::assertCount(count($record['data']['specs']), $rows);
        foreach ($record['data']['specs'] as $index => $spec) {
            self::assertSame($spec['label'][$locale], trim($dom->evaluate('string(th)', $rows->item($index))), $label.'/spec label');
            self::assertSame($spec['value'][$locale], trim($dom->evaluate('string(td)', $rows->item($index))), $label.'/spec value');
        }
        $this->assertSidebar($dom, $locale);
    }

    private function assertServerCopy(array $record, string $locale, string $html): void
    {
        $label = $record['slug'].'/'.$locale;
        $dom = $this->hardwareXPath($html, $locale, $label);
        foreach (['name'=>'h1[@class="sd-name"]', 'tag'=>'p[@class="sd-tag"]',
            'hero_d'=>'p[@class="sd-desc"]', 'description'=>'p[@class="sd-lead"]'] as $field => $selector) {
            self::assertSame($record['data'][$field][$locale], trim($dom->evaluate('string(//'.$selector.')')), $label.'/'.$field);
        }
        $paragraphs = $dom->query('//div[@class="sd-about"]/p[not(@class)]');
        self::assertSame(preg_split('/\n\s*\n/', $record['data']['body'][$locale]),
            array_map(fn ($node) => trim($node->textContent), iterator_to_array($paragraphs)), $label.'/body');
        foreach (['strengths'=>'strong', 'weaknesses'=>'weak'] as $field => $class) {
            $items = $dom->query('//div[@class="sd-sw-col '.$class.'"]/ul/li');
            self::assertSame($record['data'][$field][$locale],
                array_map(fn ($node) => trim($node->textContent), iterator_to_array($items)), $label.'/'.$field);
        }
        $rows = $dom->query('//div[@class="sd-specs"]//tr');
        self::assertCount(count($record['data']['specs']), $rows);
        foreach ($record['data']['specs'] as $index => $spec) {
            self::assertSame($spec['label'][$locale], trim($dom->evaluate('string(th)', $rows->item($index))), $label.'/spec label');
            self::assertSame($spec[$locale], trim($dom->evaluate('string(td)', $rows->item($index))), $label.'/spec value');
        }
    }

    private function assertSidebar(DOMXPath $dom, string $locale): void
    {
        $groups = $dom->query('//nav[@class="sp-side-inner"]/div[@class="sp-side-group"]');
        self::assertCount(2, $groups);
        $categories = $dom->query('ul/li/a/span', $groups->item(0));
        $generations = $dom->query('ul/li/a/span', $groups->item(1));
        self::assertSame(array_values(array_column(ServerPart::CATEGORIES, $locale)),
            array_map(fn ($node) => trim($node->textContent), iterator_to_array($categories)), $locale.'/sidebar categories');
        self::assertSame(array_values(array_map(fn ($data) => $data['name'][$locale], config('hp_generations'))),
            array_map(fn ($node) => trim($node->textContent), iterator_to_array($generations)), $locale.'/sidebar generations');
    }

    private function assertDynamicHardwarePages(array $prefixes): void
    {
        foreach ([ServerPart::CATEGORIES, ServerPart::ATTR_LABELS] as $maps) {
            foreach ($maps as $key => $map) {
                foreach (array_keys($prefixes) as $locale) {
                    self::assertNotEmpty($map[$locale], $key.'/'.$locale);
                    if (in_array($locale, ['ru','az','fr','ar'], true)) {
                        self::assertNotSame($map['en'], $map[$locale], $key.'/'.$locale);
                    }
                }
            }
        }
        foreach ($prefixes as $locale => $prefix) {
            foreach (array_keys(ServerPart::CATEGORIES) as $category) {
                $html = $this->get($prefix.'/parts/'.$category)->assertOk()->assertViewIs('pages.parts-category')->getContent();
                $dom = $this->hardwareXPath($html, $locale, $category.'/'.$locale);
                $this->assertSidebar($dom, $locale);
                $key = 'shop_seo.category_titles.'.$category;
                $title = app('translator')->get($key, [], $locale, false);
                self::assertNotSame($key, $title, $locale.'/'.$key);
                self::assertSame($title, trim($dom->evaluate('string(//h1)')));
                $this->saveFixture('category-'.$category.'-'.$locale, $html);
            }
            foreach (config('hp_generations') as $gen => $data) {
                $html = $this->get($prefix.'/servers/hp/'.$gen)->assertOk()->assertViewIs('pages.parts-generation')->getContent();
                $dom = $this->hardwareXPath($html, $locale, $gen.'/'.$locale);
                foreach (['name'=>'h1', 'headline'=>'p[@class="sp-lead"]',
                    'summary'=>'p[@class="sp-gen-sum"]', 'watch_out'=>'div[@class="sp-pro warn"]/p'] as $field => $selector) {
                    self::assertSame($data[$field][$locale], trim($dom->evaluate('string(//'.$selector.')')), $gen.'/'.$locale.'/'.$field);
                }
                self::assertSame($data['good_for'][$locale], array_map(fn ($node) => trim($node->textContent),
                    iterator_to_array($dom->query('//ul[@class="sp-pro-list"]/li'))), $gen.'/'.$locale.'/good_for');
                $this->assertSidebar($dom, $locale);
                $this->saveFixture('generation-'.$gen.'-'.$locale, $html);
            }
            foreach (config('hardware_topics') as $topic => $data) {
                $html = $this->get($prefix.'/parts/catalog/'.$topic)->assertOk()->assertViewIs('pages.parts-topic')->getContent();
                $dom = $this->hardwareXPath($html, $locale, $topic.'/'.$locale);
                foreach (['title'=>'h1','intro'=>'p[@class="sp-lead"]','advice'=>'p[@class="sp-body"]'] as $field => $selector) {
                    self::assertSame($data[$field][$locale], trim($dom->evaluate('string(//'.$selector.')')), $topic.'/'.$locale.'/'.$field);
                }
                $this->assertSidebar($dom, $locale);
                $this->saveFixture('topic-'.$topic.'-'.$locale, $html);
            }
            $html = $this->get($prefix.'/parts/compare?parts=apc-ar3100,apc-ar3157')
                ->assertOk()->assertViewIs('pages.parts-compare')->assertDontSee('class="sp-best"', false)->getContent();
            $dom = $this->hardwareXPath($html, $locale, 'compare/'.$locale);
            $this->assertSidebar($dom, $locale);
            $heads = array_map(fn ($node) => trim($node->textContent), iterator_to_array($dom->query('//table[@class="sp-cmp-table"]/tbody/tr/th')));
            foreach (['u','width_mm','depth_mm'] as $key) {
                self::assertContains(ServerPart::ATTR_LABELS[$key][$locale], $heads, $locale.'/'.$key);
            }
            $this->saveFixture('compare-rack-'.$locale, $html);
            $server = PhysicalServer::where('slug', 'dell-poweredge-r720')->sole();
            $name = $server->name[$locale];
            $response = $this->get($prefix.'/servers?'.http_build_query(['q'=>$name]))
                ->assertOk()->assertViewIs('pages.servers-index');
            self::assertSame(['dell-poweredge-r720'], array_keys($response->viewData('models')), $locale.'/localized search');
        }
    }

    public function test_planner_is_linked_rendered_and_discoverable_without_javascript(): void
    {
        Cache::flush();
        foreach (['', '/en', '/tr'] as $prefix) {
            $path = $prefix.'/parts/planner';
            $html = $this->get($path)->assertOk()->getContent();
            if ($fixtureDir = getenv('DATACENTER_BROWSER_FIXTURES')) {
                $locale = $prefix === '' ? 'fa' : substr($prefix, 1);
                file_put_contents($fixtureDir.'/'.$locale.'.html', $html);
                file_put_contents($fixtureDir.'/'.$locale.'-hub.html', $this->get($prefix.'/parts')->assertOk()->getContent());
            }
            foreach (['raid','rack','ups','vm','cost'] as $tool) {
                $this->assertStringContainsString('data-calculator="'.$tool.'"', $html);
            }
            $this->assertStringContainsString('datacenter-planner.js', $html);
            $this->assertStringNotContainsString('equipment.planner_title', $html);
            $this->assertStringContainsString('rel="canonical" href="'.url($path).'"', $html);
            $this->get($prefix.'/parts')->assertOk()->assertSee($path, false);
        }
        foreach (['/sitemap.xml','/hardware-sitemap.xml'] as $path) {
            $xml = $this->get($path)->assertOk()->getContent();
            foreach (['','/en','/tr'] as $prefix) $this->assertStringContainsString('<loc>'.url($prefix.'/parts/planner').'</loc>', $xml);
        }
        $this->get('/llms.txt')->assertOk()->assertSee('/en/parts/planner', false);
        $this->get('/parts/nonexistent')->assertNotFound();
    }
}
