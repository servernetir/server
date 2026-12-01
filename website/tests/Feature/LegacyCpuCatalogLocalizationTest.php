<?php

namespace Tests\Feature;

use App\Http\Controllers\PartsShopController;
use App\Models\ServerPart;
use App\Services\Shop\HardwareCatalogImport;
use App\Services\Shop\HardwarePresentation;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class LegacyCpuCatalogLocalizationTest extends TestCase
{
    use RefreshDatabase;

    private const BROWSER_MODELS = [
        'xeon-e5-2640-v1', 'xeon-gold-5215m', 'xeon-e5-2670-v3', 'xeon-e5-2698-v4',
        'xeon-platinum-8444h', 'xeon-gold-5415', 'cpu-cpu-1650-v3', 'cpu-intel-xeon-bronze-3206r-processor',
        'disk-hpe-1-2tb-sas-10k-12g-sff', 'disk-2-5-3-5-72f15b76',
        'disk-storage-hp-d2700-disk-enclosure-aj941a', 'disk-hp-365gb-g2-pcie-iodrive-for-proliant-servers',
        'ram-64gb-2666', 'ram-hpe-32gb-dual-rank-ddr5-4800',
        'other-cooling-dl380-g10-fan-module', 'other-rail-hp-dl360-sff-usedg8-g9-g10',
        'nic-sfp-hp-ethernet-10gb-2-port-570flr-sfp-fio-adapter', 'raid-battery-hpe-96w-smart-storage-battery-g10',
        'psu-hpe-1400w-g10', 'chassis-g11-proliant-dl380',
    ];

    public function test_every_legacy_new_part_is_importable_and_renders_exact_localized_data(): void
    {
        self::assertTrue(app()->environment('testing'));
        self::assertSame('sqlite', config('database.default'));
        self::assertSame(':memory:', config('database.connections.sqlite.database'));
        self::assertEmpty(config('database.connections.sqlite.url'));
        Http::preventStrayRequests();
        $prefixes = ['fa' => '', 'en' => '/en', 'tr' => '/tr'];
        foreach (['ru', 'az', 'fr', 'ar'] as $locale) {
            // These are disposable fixture routes, not enabled markets.
            $prefixes[$locale] = '/__test-hardware-render/'.$locale;
            Route::prefix($prefixes[$locale])->name('legacy-cpu-fixture.'.$locale.'.')
                ->middleware(['web', 'locale:'.$locale])->group(function (): void {
                    Route::get('/parts/compare', [PartsShopController::class, 'compare'])->name('parts.compare');
                    Route::get('/parts/{category}', [PartsShopController::class, 'category'])->name('parts.category');
                    Route::get('/parts/{category}/{slug}', [PartsShopController::class, 'show'])->name('parts.show');
                });
        }

        $catalog = json_decode(file_get_contents(database_path('catalog/hardware-products-20261014.json')), true, 512, JSON_THROW_ON_ERROR);
        $records = array_values(array_filter($catalog, fn ($row) => $row['kind'] === 'part'
            && !isset($row['existing_id']) && in_array($row['data']['category'] ?? null, ['cpu', 'disk', 'ram', 'other', 'nic', 'raid', 'psu', 'chassis'], true)));
        self::assertCount(541, $records);
        $folder = sys_get_temp_dir().'/legacy-cpu-'.bin2hex(random_bytes(8));
        mkdir($folder, 0700);
        $manifest = $folder.'/fixture.json';
        $receipt = $folder.'/receipt.json';
        try {
            // Import just the new-record portion into an empty synthetic DB.
            // Never replay the historic production patch guards/identity IDs.
            self::assertNotFalse(file_put_contents($manifest, json_encode($records, JSON_THROW_ON_ERROR)));
            $import = app(HardwareCatalogImport::class);
            self::assertSame(541, $import->apply($manifest, $receipt)['insert']);
            self::assertSame(541, $import->apply($manifest, $receipt, true)['insert']);
            self::assertSame(541, ServerPart::count());

            foreach ($records as $record) {
                $data = $record['data'];
                $slug = $record['slug'];
                $part = ServerPart::where('slug', $slug)->sole();
                self::assertSame('catalog', $part->condition);
                self::assertTrue($part->price_contact);
                self::assertFalse($part->in_stock);
                self::assertNull($part->price_eur);
                self::assertNull($part->price_irt);
                self::assertSame([], $part->compat_gens);
                self::assertEquals($data['attrs'], $part->attrs);
                self::assertSame($data['gallery'], $part->gallery);
                foreach (['name', 'tagline', 'summary', 'body', 'specs'] as $field) {
                    self::assertSame($data[$field], $part->{$field});
                }

                foreach ($prefixes as $locale => $prefix) {
                    $path = $prefix.'/parts/'.$data['category'].'/'.$slug;
                    $html = $this->get($path)->assertOk()->assertViewIs('pages.part-detail')->getContent();
                    $label = $slug.'/'.$locale;
                    $dom = $this->xpath($html, $locale, $label);
                    foreach (['name' => 'h1[@class="sp-detail-name"]', 'tagline' => 'p[@class="sp-detail-tag"]',
                        'summary' => 'p[@class="sp-detail-sum"]', 'body' => 'div[@class="sp-body"]'] as $field => $selector) {
                        self::assertSame($data[$field][$locale], trim($dom->evaluate('string(//'.$selector.')')), $label.'/'.$field);
                    }
                    self::assertSame(HardwarePresentation::productDescription($data['name'][$locale], $data['summary'][$locale]),
                        $dom->evaluate('string(//meta[@name="description"]/@content)'), $label.'/description');
                    $rows = $dom->query('//table[@class="sp-spec-table"]//tr');
                    self::assertCount(count($data['specs']), $rows, $label.'/spec rows');
                    foreach ($data['specs'] as $index => $property) {
                        self::assertSame($property['label'][$locale], trim($dom->evaluate('string(th)', $rows->item($index))), $label.'/spec label');
                        self::assertSame($property['value'][$locale], trim($dom->evaluate('string(td)', $rows->item($index))), $label.'/spec value');
                    }
                    self::assertSame(1, (int) $dom->evaluate('count(//h1)'), $label);
                    self::assertSame(1, (int) $dom->evaluate('count(//aside[@class="sp-buy"])'), $label.'/quote');
                    self::assertStringNotContainsString('"@type":"Offer"', $html, $label);
                    if (in_array($locale, ['fa', 'en', 'tr'], true)) {
                        self::assertStringContainsString('rel="canonical" href="'.url($path).'"', $html);
                    }
                    if (in_array($slug, self::BROWSER_MODELS, true)) {
                        $this->saveFixture('legacy-cpu-'.$slug.'-'.$locale, $html);
                    }
                }
            }

            // Search the actual decoded localized JSON string, not an escaped
            // Unicode representation; keep the server category/price filters.
            $first = ServerPart::where('slug', 'xeon-platinum-8444h')->sole();
            $second = ServerPart::where('slug', 'xeon-gold-5415')->sole();
            foreach ($prefixes as $locale => $prefix) {
                $search = $this->get($prefix.'/parts/cpu?'.http_build_query(['q' => $first->name[$locale]]))
                    ->assertOk()->assertViewIs('pages.parts-category');
                self::assertSame([$first->slug], $search->viewData('parts')->pluck('slug')->all(), $locale.'/localized search');

                $response = $this->get($prefix.'/parts/compare?parts='.$first->slug.','.$second->slug)
                    ->assertOk()->assertViewIs('pages.parts-compare');
                $values = $response->viewData('rows')['memory_type'];
                // Raw attribute values still drive comparison and ranking.
                self::assertSame([$first->attrs['memory_type'], $second->attrs['memory_type']], $values['values']);
                $expected = [];
                foreach ([$first, $second] as $part) {
                    $memory = collect($part->specs)->first(fn ($row) => $row['label']['en'] === 'Memory type');
                    $expected[] = $memory['value'][$locale];
                }
                self::assertSame($expected, $values['display_values']);
                $html = $response->getContent();
                $dom = $this->xpath($html, $locale, $locale.'/comparison');
                $rows = $dom->query('//table[@class="sp-cmp-table"]/tbody/tr');
                $matched = false;
                foreach ($rows as $row) {
                    if (trim($dom->evaluate('string(th)', $row)) !== ServerPart::ATTR_LABELS['memory_type'][$locale]) continue;
                    $matched = true;
                    self::assertSame($expected, array_map(fn ($node) => trim($node->textContent), iterator_to_array($dom->query('td', $row))));
                }
                self::assertTrue($matched, $locale.'/comparison memory row');
                $this->saveFixture('legacy-cpu-compare-'.$locale, $html);
            }

            self::assertSame(541, $import->rollback($receipt)['rolled_back']);
            self::assertSame(0, ServerPart::count());
        } finally {
            if (is_file($manifest)) unlink($manifest);
            if (is_file($receipt)) unlink($receipt);
            rmdir($folder);
        }
    }

    private function xpath(string $html, string $locale, string $label): DOMXPath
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
        self::assertSame(in_array($locale, ['fa', 'ar'], true) ? 'rtl' : 'ltr', $dom->evaluate('string(/html/@dir)'), $label);
        self::assertSame(1, (int) $dom->evaluate('count(//div[@class="sp-main"])'), $label.'/shared layout');
        return $dom;
    }

    private function saveFixture(string $name, string $html): void
    {
        if ($directory = getenv('DATACENTER_BROWSER_FIXTURES')) {
            self::assertNotFalse(file_put_contents($directory.'/'.$name.'.html', $html));
        }
    }
}
