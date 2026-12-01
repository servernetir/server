<?php

namespace Tests\Feature;

use App\Models\ServerPart;
use App\Models\PhysicalServer;
use App\Http\Controllers\PartsShopController;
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
        $storagePrefixes = ['fa'=>'', 'en'=>'/en', 'tr'=>'/tr'];
        foreach (['ru','az','fr','ar'] as $locale) {
            $storagePrefixes[$locale] = '/__test-hardware-render/'.$locale;
            Route::prefix($storagePrefixes[$locale])->name('storage-render-fixture.'.$locale.'.')
                ->middleware(['web', 'locale:'.$locale])
                ->group(function (): void {
                    Route::get('/parts/{category}/{slug}', [PartsShopController::class, 'show'])->name('parts.show');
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
                    foreach (['fa'=>'', 'en'=>'/en', 'tr'=>'/tr'] as $locale => $prefix) {
                        $path = $prefix.'/servers/'.$record['slug'];
                        $html = $this->get($path)->assertOk()->getContent();
                        $this->assertStringContainsString(e($record['data']['name'][$locale]), $html);
                        $this->assertStringContainsString(e($record['reference']), $html);
                        $this->assertStringContainsString('rel="canonical" href="'.url($path).'"', $html);
                        $this->assertStringNotContainsString('"@type":"Offer"', $html);
                        $this->assertGreaterThan(300, mb_strlen($server->body[$locale]));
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
                $storage = $part->category === 'storage';
                foreach ($storage ? $storagePrefixes : ['fa'=>'', 'en'=>'/en', 'tr'=>'/tr'] as $locale => $prefix) {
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
                    if ($storage) {
                        $this->assertStorageCopy($record, $locale, $html);
                        if ($fixtureDir = getenv('DATACENTER_BROWSER_FIXTURES')) {
                            self::assertNotFalse(file_put_contents($fixtureDir.'/storage-'.$record['slug'].'-'.$locale.'.html', $html));
                        }
                    }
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
            $this->get('/parts/compare?parts=apc-ar3100,apc-ar3157')->assertOk()->assertDontSee('class="sp-best"', false);
            $this->assertSame(count($records), $import->rollback($receipt)['rolled_back']);
            $this->assertSame(0, ServerPart::count());
            $this->assertSame(0, PhysicalServer::count());
        } finally {
            if (is_file($receipt)) unlink($receipt);
            rmdir($folder);
        }
    }

    private function assertStorageCopy(array $record, string $locale, string $html): void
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
        $label = $record['slug'].'/'.$locale;
        self::assertSame($locale, $dom->evaluate('string(/html/@lang)'), $label);
        self::assertSame(in_array($locale, ['fa','ar'], true) ? 'rtl' : 'ltr', $dom->evaluate('string(/html/@dir)'), $label);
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
