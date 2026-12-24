<?php

namespace Tests\Feature;

use App\Models\{CloudLocation, CloudPlan};
use App\Support\InternationalMarket;
use App\Http\Controllers\VpsIdentityGuideController;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Support\SeedsCatalogPricing;
use Tests\TestCase;

final class VpsIdentityGuideTest extends TestCase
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

    public function test_all_published_guides_render_their_own_requirements_and_canonicals(): void
    {
        $this->stock();
        $ref = require lang_path('fa/vps-identity.php');
        $titles = [];
        foreach (self::LANGS as $locale) {
            $words = require lang_path($locale.'/vps-identity.php');
            $this->assertSame(array_keys($ref), array_keys($words));
            $this->assertNotContains('', $words);
            $titles[] = $words['title'];
            $base = 'https://servernet.cloud/'.$locale;
            $url = $base.'/vps/no-kyc';
            $html = $this->get($url.'?utm_source=guide')->assertOk()->assertViewIs('pages.vps-identity')
                ->assertSee($words['title'])->assertSee($words['meta'])->assertSee($words['heading'])
                ->assertSee($words['answer'])->assertSee($words['phone'])->assertSee($words['email'])
                ->assertSee($words['privacy_body'])->assertSee($words['iran_body'])->assertSee($words['dedicated_body'])
                ->assertSee('rel="canonical" href="'.$url.'"',false)
                ->assertSee('hreflang="x-default" href="https://servernet.cloud/en/vps/no-kyc"',false)
                ->assertDontSee('hreflang="fa"',false)->assertDontSee('vps-identity.',false)
                ->assertSee($base.'/vps/germany')->assertSee($base.'/vps/crypto')
                ->assertSee($base.'/vps/hourly#hourly-calculator')->getContent();
            $this->assertStringContainsString('dir="'.($locale === 'ar' ? 'rtl' : 'ltr').'"',$html);
            $this->assertSame(1,substr_count($html,'<h1'));
            $this->assertSame(5,substr_count($html,'<details name="si-service"'));
            foreach (self::LANGS as $target) {
                $this->assertStringContainsString('hreflang="'.$target.'" href="https://servernet.cloud/'.$target.'/vps/no-kyc"', $html);
            }
            $this->assertSame(1,preg_match('~data-identity-schema>(.*?)</script>~s',$html,$match));
            $data = json_decode($match[1],true,32,JSON_THROW_ON_ERROR);
            $this->assertSame($locale,$data['inLanguage']);
            $this->assertSame($url,$data['url']);
            $this->assertSame($url,$data['breadcrumb']['itemListElement'][2]['item']);
            $this->assertArrayNotHasKey('offers',$data);
        }
        $this->assertCount(6,array_unique($titles));
        $this->assertDatabaseCount('invoices', 0);
        $this->assertDatabaseCount('crypto_payments', 0);
        Http::assertNothingSent();
    }

    public function test_publication_switch_and_no_farsi_entry(): void
    {
        $this->get('/vps/no-kyc')->assertNotFound();
        $this->assertNull(VpsIdentityGuideController::link('fa'));
        $this->get('/cloud')->assertOk()->assertDontSee('data-id-guide-link',false);
        $this->get('/en/vps/no-kyc')->assertOk()->assertDontSee('id="si-regions-title"',false);
        $xml = $this->get('https://servernet.cloud/sitemap.xml')->assertOk()->getContent();
        $txt = $this->get('https://servernet.cloud/llms.txt')->assertOk()->getContent();
        foreach (self::LANGS as $locale) {
            $path = '/'.$locale.'/vps/no-kyc';
            $this->assertSame(1,substr_count($xml,$path.'</loc>'));
            $this->assertSame(1,substr_count($txt,$path.')'));
            $this->get('/'.$locale.'/vps/crypto')->assertOk()->assertSee($path)->assertSee('data-id-guide-link',false);
            $this->get('/'.$locale.'/vps/hourly')->assertOk()->assertSee($path)->assertSee('data-id-guide-link',false);
        }
        $this->assertStringNotContainsString('/fa/vps/no-kyc',$xml.$txt);
        config(['international-market.shared_home_locales'=>[]]);
        $this->get('/fr/vps/no-kyc')->assertNotFound();
        $this->get('/en/vps/no-kyc')->assertOk()->assertDontSee('/fr/vps/no-kyc');
    }
}
