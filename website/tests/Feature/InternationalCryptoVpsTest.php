<?php

namespace Tests\Feature;

use App\Models\{CloudLocation, CloudPlan, CryptoWallet};
use App\Support\InternationalMarket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Support\SeedsCatalogPricing;
use Tests\TestCase;

final class InternationalCryptoVpsTest extends TestCase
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
            'shared_python', 'console_store'] as $setting) {
            config(['international-market.'.$setting.'_locales' => InternationalMarket::PILOT_LOCALES]);
        }
    }

    public function test_live_plans_have_correct_checkout_and_language_links(): void
    {
        foreach (['DE' => 'Frankfurt', 'IR' => 'Tehran'] as $country => $city) {
            $code = strtolower($country.'-'.$city);
            CloudLocation::create(['code'=>$code, 'country'=>$country, 'city'=>$city, 'is_active'=>true, 'sort'=>1]);
            CloudPlan::create(['provider'=>'hetzner', 'provider_ref'=>'cx22-'.$code, 'location_code'=>$code,
                'public_name'=>'CV-2-4', 'slug'=>'cv-2c-4g-40d-'.strtolower($country),
                'vcpu'=>2, 'ram_mb'=>4096, 'disk_gb'=>40, 'disk_type'=>'nvme',
                'cost_eur_cents'=>379, 'price_eur_cents'=>570, 'price_irt'=>1440000,
                'is_active'=>true, 'in_stock'=>true]);
        }
        CryptoWallet::create(['chain'=>'tron','address'=>'TEST-SECRET-ADDRESS','is_active'=>true]);
        foreach (self::LANGS as $lang) {
            $url = 'https://servernet.cloud/'.$lang.'/vps/crypto';
            $words = require lang_path($lang.'/crypto-vps.php');
            $this->assertSame(array_keys(require lang_path('en/crypto-vps.php')), array_keys($words));
            $result = $this->get($url.'?utm_source=test')->assertOk()->assertSee($words['title'])
                ->assertSee($words['heading'])->assertSee('USDT · TRC20')->assertDontSee('TEST-SECRET-ADDRESS')
                ->assertSee('data-crypto-vps', false)->assertSee('location=de-frankfurt')->assertSee('plan=cv-2c-4g-40d-de')
                ->assertSee('cycle=monthly')->assertSee('billing_mode=hourly')->assertDontSee('plan=cv-2c-4g-40d-ir')
                ->assertSee('rel="canonical" href="'.$url.'"', false)
                ->assertSee('hreflang="x-default" href="https://servernet.cloud/en/vps/crypto"', false)
                ->assertDontSee('hreflang="fa"', false)->assertDontSee('crypto-vps.', false);
            $html = $result->getContent();
            $this->assertStringContainsString('dir="'.($lang === 'ar' ? 'rtl' : 'ltr').'"', $html);
            $this->assertSame(1, substr_count($html, '<h1'));
            foreach (self::LANGS as $target) {
                $this->assertStringContainsString('hreflang="'.$target.'" href="https://servernet.cloud/'.$target.'/vps/crypto"', $html);
            }
            $this->assertMatchesRegularExpression('~href="https://console\.servernet\.cloud/(?:'.$lang.'|en)/account/cloud-store\?[^"]*plan=cv-2c-4g-40d-de~', $html);
        }
        $this->assertDatabaseCount('crypto_payments', 0);
        $this->assertDatabaseCount('invoices', 0);
    }

    public function test_featured_cities_keep_catalogue_prices_and_replace_missing_stock(): void
    {
        $cities = ['fi-helsinki', 'de-falkenstein', 'sg-singapore', 'ar-buenos-aires',
            'bd-dhaka', 'bh-bahrain', 'ca-toronto'];
        foreach ($cities as $i => $code) {
            [$country, $name] = explode('-', $code, 2);
            CloudLocation::create(['code'=>$code, 'country'=>strtoupper($country), 'city'=>ucfirst($name),
                'is_active'=>true, 'sort'=>$i+1]);
            CloudPlan::create(['provider'=>'hetzner', 'provider_ref'=>'ref-'.$code, 'location_code'=>$code,
                'public_name'=>'CV-2-4', 'slug'=>'cv-2c-4g-40d-'.$country,
                'vcpu'=>2, 'ram_mb'=>4096, 'disk_gb'=>40, 'disk_type'=>'nvme',
                'cost_eur_cents'=>379, 'price_eur_cents'=>570, 'price_irt'=>1440000,
                'is_active'=>true, 'in_stock'=>true]);
        }
        $plans = $this->get('/en/vps/crypto')->assertOk()->viewData('plans');
        $this->assertCount(6, $plans);
        $this->assertNotContains('CA', array_column($plans, 'country'));
        $full = collect(app(\App\Services\Cloud\PublicVpsCatalog::class)->rows())->keyBy('slug');
        foreach ($plans as $plan) {
            $original = $full->get($plan['slug']);
            foreach (['monthly_label','hourly_label','country','city','ram','disk'] as $field) {
                $this->assertSame($original[$field], $plan[$field]);
            }
        }

        CloudPlan::where('location_code', 'de-falkenstein')->update(['in_stock'=>false]);
        $next = $this->get('/en/vps/crypto')->assertOk()->viewData('plans');
        $this->assertCount(6, $next);
        $this->assertNotContains('DE', array_column($next, 'country'));
        $this->assertContains('CA', array_column($next, 'country'));
    }

    public function test_unavailable_states_and_sitemap_scope(): void
    {
        $this->get('/en/vps/crypto')->assertOk()->assertSee(trans('crypto-vps.empty', [], 'en'))
            ->assertSee(trans('crypto-vps.offline', [], 'en'))->assertDontSee('USDT · TRC20');
        $this->get('/vps/crypto')->assertNotFound();
        $xml = $this->get('https://servernet.cloud/sitemap.xml')->assertOk()->getContent();
        foreach (self::LANGS as $lang) {
            $this->assertSame(1, substr_count($xml, '/'.$lang.'/vps/crypto</loc>'), $lang);
        }
        $this->assertStringNotContainsString('/fa/vps/crypto', $xml);
        config(['international-market.shared_home_locales'=>[]]);
        $this->get('/fr/vps/crypto')->assertNotFound();
        $this->get('/en/vps/crypto')->assertOk()->assertDontSee('/fr/vps/crypto');
    }

    public function test_product_links_and_persian_exclusion(): void
    {
        foreach (['cloud'=>'vps','vps/hourly'=>'hourly','hosting/python'=>'python','gpu'=>'gpu'] as $path=>$kind) {
            $this->get('/'.$path)->assertOk()->assertDontSee('data-purchase=', false);
            foreach (self::LANGS as $lang) {
                if ($kind === 'vps' && in_array($lang, InternationalMarket::PILOT_LOCALES, true)
                    && ! InternationalMarket::isSharedPageLocale($lang, $kind)) {
                    // The production router exposes the full cloud view ahead of develop.
                    continue;
                }
                $r = $this->get('/'.$lang.'/'.$path)->assertOk()->assertSee('data-purchase="'.$kind.'"', false)
                    ->assertSee(trans('crypto-vps.'.$kind.'_title', [], $lang))->assertSee('id="order-requirements"', false);
                if (in_array($kind, ['hourly','vps'], true)) {
                    $r->assertSee('/'.$lang.'/vps/crypto');
                }
            }
        }
        $this->get('/en/hosting/windows')->assertOk()->assertDontSee('data-purchase=', false);
    }
}
