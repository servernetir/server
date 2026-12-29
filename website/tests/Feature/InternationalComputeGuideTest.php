<?php

namespace Tests\Feature;

use App\Models\{CloudLocation, CloudPlan};
use App\Support\InternationalMarket;
use App\Support\ComputeGuide;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Support\SeedsCatalogPricing;
use Tests\TestCase;

final class InternationalComputeGuideTest extends TestCase
{
    use RefreshDatabase;
    use SeedsCatalogPricing;

    private const LANGS = ['en','tr','ru','fr','ar','az'];

    protected function setUp(): void
    {
        parent::setUp();
        Http::fake();
        $this->seedCatalogPricing();
        foreach (['home_only', 'shared_home', 'shared_hourly', 'shared_vps', 'shared_gpu', 'shared_products',
            'shared_python', 'shared_n8n', 'shared_countries', 'shared_menu', 'console_store'] as $setting) {
            config(['international-market.'.$setting.'_locales' => InternationalMarket::PILOT_LOCALES]);
        }
    }

    private function stock(): void
    {
        foreach (['DE'=>'Frankfurt', 'FI'=>'Helsinki', 'TW'=>'Taipei', 'EG'=>'Cairo', 'ID'=>'Jakarta'] as $iso=>$city) {
            $code = strtolower($iso.'-'.$city);
            CloudLocation::create(['code'=>$code, 'country'=>$iso, 'city'=>$city, 'is_active'=>true, 'sort'=>1]);
            CloudPlan::create(['provider'=>'hetzner', 'provider_ref'=>'cx22-'.$code, 'location_code'=>$code,
                'public_name'=>'CV-2-4', 'slug'=>'cv-2c-4g-40d-'.strtolower($iso),
                'vcpu'=>2, 'ram_mb'=>4096, 'disk_gb'=>40, 'disk_type'=>'nvme',
                'cost_eur_cents'=>379, 'price_eur_cents'=>570, 'price_irt'=>1440000,
                'is_active'=>true, 'in_stock'=>true]);
        }
    }

    public function test_localized_quotes_are_public_and_match_the_table_and_checkout(): void
    {
        $this->stock();
        foreach (self::LANGS as $locale) {
            $prefix = 'https://servernet.cloud/'.$locale;
            $words = require lang_path($locale.'/compute-guide.php');
            $this->assertSame(array_keys(require lang_path('fa/compute-guide.php')), array_keys($words));
            foreach (['DE'=>'germany','FI'=>'finland','TW'=>'taiwan','ID'=>'indonesia','EG'=>'egypt'] as $iso=>$slug) {
                $url = $prefix.'/vps/'.$slug;
                $page = $this->get($url)->assertOk()->assertSee('id="vps-budget"', false)
                    ->assertSee($words['tip_'.$iso])->assertSee('data-order-modes',false)
                    ->assertSee('billing_mode=hourly')->assertSee('cycle=monthly')
                    ->assertSee($prefix.'/vps/crypto')->assertDontSee('compute-guide.', false)
                    ->assertSee('rel="canonical" href="'.$url.'"', false);
                $row = $page->viewData('vpsRows')[0];
                $this->assertStringContainsString('data-day>€'.number_format($row['hourly_eur_cents']*24/100,2).'</dd>', $page->getContent());
                $this->assertStringContainsString('data-monthly>'.$row['monthly_label'].'</dd>', $page->getContent());
                $this->assertSame(1, substr_count($page->getContent(), '<h1'));
                $this->assertStringContainsString('https://console.servernet.cloud/', $page->getContent());
            }
        }
        $domestic = $this->get('/vps/germany')->assertOk()->assertDontSee('id="vps-budget"', false)
            ->assertSee('data-order-modes', false)->assertDontSee('data-compute-service', false);
        $row = $domestic->viewData('vpsRows')[0];
        $this->assertNotEmpty($row['hourly_url']);
        $this->assertNotEmpty($row['monthly_url']);
        $domestic->assertSee('href="'.e($row['hourly_url']).'"', false)
            ->assertSee('href="'.e($row['monthly_url']).'"', false);
        $this->assertSame([], ComputeGuide::checkout($row));
        foreach ([
            ['hourly' => 0], ['hourly_url' => null], ['country' => 'IR'],
            ['verification_url' => '/verify', 'monthly_url' => null, 'hourly_url' => null],
        ] as $override) {
            $html = view('partials.vps-plan-table', [
                'vpsRows' => [$override + $row], 'indexable' => true,
                'hourlyPage' => false, 'dualOrders' => [],
            ])->render();
            $this->assertStringNotContainsString('data-order-modes', $html);
            $this->assertStringNotContainsString('billing_mode=hourly', $html);
            if (isset($override['verification_url'])) {
                $this->assertStringContainsString('href="/verify"', $html);
                $this->assertStringNotContainsString('cycle=monthly', $html);
            }
        }
        $this->assertDatabaseCount('invoices', 0);
        $this->assertDatabaseCount('crypto_payments', 0);
    }

    public function test_visible_units_and_crawlable_destination_links_match_the_local_inventory(): void
    {
        $this->stock();
        foreach (self::LANGS as $locale) {
            $prefix = 'https://servernet.cloud/'.$locale;
            $page = $this->get($prefix.'/vps/crypto')->assertOk()->assertSee('data-compute-links',false)
                ->assertSee($prefix.'/vps/germany')->assertSee($prefix.'/gpu')->assertDontSee('compute-guide.',false);
            $html = $page->getContent();
            $this->assertSame(1, preg_match('~data-compute-service>(.*?)</script>~s', $html, $match));
            $service = json_decode($match[1],true,32,JSON_THROW_ON_ERROR);
            $this->assertSame($prefix.'/vps/crypto',$service['url']);
            $this->assertCount(2 * count($page->viewData('plans')), $service['offers']);
            foreach ($service['offers'] as $i=>$offer) {
                $row = $page->viewData('plans')[intdiv($i, 2)];
                $spec = $offer['priceSpecification'];
                $this->assertSame('EUR', $spec['priceCurrency']);
                $this->assertSame($i % 2 ? 'MON' : 'HUR', $spec['unitCode']);
                $this->assertEquals((float) str_replace(['€', ','], '', $row[$i % 2 ? 'monthly_label' : 'hourly_label']), (float) $spec['price']);
                $this->assertStringContainsString('id="plan-'.$row['country'].'"', $html);
            }
            $this->get($prefix.'/vps/hourly')->assertOk()->assertSee('data-compute-links', false)
                ->assertSee($prefix.'/vps/finland')->assertDontSee('compute-guide.',false);
        }
    }

    public function test_discovery_guide_follows_published_crypto_locales(): void
    {
        $body = $this->get('/llms.txt')->assertOk()->getContent();
        foreach (self::LANGS as $code) {
            $this->assertSame(1, substr_count($body, '/'.$code.'/vps/crypto)'));
        }
        $this->assertStringNotContainsString('/fa/vps/crypto', $body);
    }

    public function test_empty_and_restricted_offers_do_not_gain_new_actions(): void
    {
        $this->get('/en/vps/germany')->assertOk()->assertDontSee('id="vps-budget"',false)->assertDontSee('data-order-modes',false);
        $this->get('/en/vps/crypto')->assertOk()->assertDontSee('#plan-DE');
        app()->setLocale('en');
        $plan = ['country'=>'DE','hourly_url'=>'x','monthly_url'=>'y','hourly_eur_cents'=>3];
        foreach (['hourly_url'=>null, 'monthly_url'=>null, 'verification_url'=>'verify','country'=>'IR','hourly_eur_cents'=>0] as $key=>$value) {
            $this->assertSame([], ComputeGuide::checkout([$key=>$value] + $plan));
        }
        app()->setLocale('fa');
        $this->assertSame([], ComputeGuide::checkout($plan));
    }
}
