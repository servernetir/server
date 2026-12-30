<?php

namespace Tests\Feature;

use App\Models\ServerPart;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Support\SeedsCatalogPricing;
use Tests\TestCase;

final class PartsRentalTest extends TestCase
{
    use RefreshDatabase;
    use SeedsCatalogPricing;

    private const LOCALES = ['fa','en','tr','ru','az','fr','ar'];

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        $pilots = ['ru','az','fr','ar'];
        config(['international-market.enabled_locales' => 'ru,az',
            'international-market.home_only_locales' => ['fr','ar'],
            'international-market.console_store_locales' => $pilots]);
        foreach (array_keys(config('international-market')) as $key) {
            if (str_starts_with($key, 'shared_') && str_ends_with($key, '_locales')) {
                config(['international-market.'.$key => $pilots]);
            }
        }
        $this->seedCatalogPricing();
        foreach (['unit-a','unit-b','unit-c','unit-d','unit-e','unlisted'] as $i => $slug) {
            ServerPart::create([
                'slug'=>$slug, 'category'=>'cpu', 'brand'=>'HPE', 'compat_gens'=>['gen10'],
                'condition'=>'refurb', 'price_contact'=>true, 'price_eur'=>null, 'in_stock'=>$i !== 2,
                'active'=>$slug !== 'unlisted', 'sort'=>$i,
                'name'=>array_fill_keys(self::LOCALES, 'CPU '.$slug),
                'summary'=>array_fill_keys(self::LOCALES, 'Summary '.$slug),
                'body'=>array_fill_keys(self::LOCALES, str_repeat('Model '.$slug.' ', 80)),
                'attrs'=>['cores'=>12 + $i, 'memory_type'=>'DDR5', 'part_number'=>'P-000'.($i+1)],
                'specs'=>[['label'=>array_fill_keys(self::LOCALES,'Memory type'),
                    'value'=>array_fill_keys(self::LOCALES,'DDR5')]],
            ]);
        }
    }

    private function checkPanel(string $html, string $locale, array $choices): void
    {
        $prefix = $locale === 'fa' ? '' : '/'.$locale;
        $links = ['hour'=>'/vps/hourly#hourly-calculator','auction'=>'/dedicated/auction#sn-auction',
            'gpu'=>'/gpu#gpu-configure','storage'=>'/cloud/storage-box#storage-offers'];
        $labels = require lang_path($locale.'/parts-rental.php');
        self::assertSame(['heading','hour','auction','gpu','storage'], array_keys($labels));
        self::assertSame(1, substr_count($html,'class="sn-rental"'));
        self::assertStringContainsString(e($labels['heading']), $html);
        preg_match_all('~href="([^"]+)" data-growth-placement="parts-rental"~', $html, $matches);
        self::assertCount(2, $matches[1]);
        foreach ($choices as $index => $key) {
            $href = $matches[1][$index];
            self::assertSame('servernet.cloud', parse_url($href, PHP_URL_HOST));
            self::assertSame($prefix.$links[$key], parse_url($href, PHP_URL_PATH).'#'.parse_url($href, PHP_URL_FRAGMENT), $locale.' '.$key);
            self::assertStringContainsString(e($labels[$key]), $html);
        }
    }

    public function test_all_published_details_keep_quote_and_defer_comparisons_until_selection(): void
    {
        foreach (self::LOCALES as $locale) {
            $prefix = $locale === 'fa' ? '' : '/'.$locale;
            $html = $this->get('https://servernet.cloud'.$prefix.'/parts/cpu/unit-a')->assertOk()->getContent();
            $this->checkPanel($html,$locale,['hour','auction']);
            self::assertStringContainsString('part=unit-a#hardware-quote',$html);
            self::assertStringNotContainsString('/parts/compare?parts=', $html);
            self::assertStringContainsString('name="parts" value="unit-a,unit-b"', $html);
            self::assertGreaterThanOrEqual(4, substr_count($html,'class="sn-compare-form" method="get"'));
            foreach (['gpu'=>['gpu','hour'],'disk'=>['storage','auction'],'storage'=>['storage','auction']] as $type => $choices) {
                $fragment = view('partials.parts-rental', ['rentalCategory'=>$type])->render();
                $this->checkPanel($fragment,$locale,$choices);
            }
            if ($dir = getenv('SALES_PREVIEW_DIR')) {
                file_put_contents($dir.'/'.$locale.'-parts.html', $html, LOCK_EX);
            }
        }
    }

    public function test_comparison_remains_shareable_ordered_and_does_not_fetch_unused_long_descriptions(): void
    {
        foreach (['fa','en','tr'] as $locale) {
            $root = 'https://servernet.cloud'.($locale === 'fa' ? '' : '/'.$locale);
            foreach (['/parts','/parts/cpu'] as $path) {
                $html = $this->get($root.$path)->assertOk()->getContent();
                $this->checkPanel($html,$locale,['hour','auction']);
            }
            $res = $this->get($root.'/parts/compare?parts=unit-c,unit-a,unlisted,unit-a')->assertOk();
            $this->checkPanel($res->getContent(), $locale, ['hour','auction']);
            $parts = $res->viewData('parts');
            self::assertSame(['unit-c','unit-a'], $parts->pluck('slug')->all());
            foreach ($parts as $part) {
                foreach (['body','summary','gallery','tagline'] as $unused) {
                    self::assertArrayNotHasKey($unused,$part->getAttributes());
                }
            }
            self::assertSame([14,12], $res->viewData('rows')['cores']['values']);
            self::assertFalse($parts->first()->in_stock);
            self::assertSame(['DDR5','DDR5'],$res->viewData('rows')['memory_type']['display_values']);
            $res->assertSee('noindex,follow',false);
            $this->get($root.'/parts/compare')->assertOk()->assertDontSee('class="sn-rental"',false);
        }
    }
}
