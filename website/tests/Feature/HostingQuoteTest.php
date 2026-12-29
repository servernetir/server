<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Server;
use App\Models\Service;
use App\Support\OrderHandoff;
use App\Support\HostingQuote;
use App\Support\InternationalMarket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Support\SeedsCatalogPricing;
use Tests\TestCase;

final class HostingQuoteTest extends TestCase
{
    use RefreshDatabase;
    use SeedsCatalogPricing;

    protected function setUp(): void
    {
        parent::setUp();
        Http::fake();
        $this->seedCatalogPricing();
        foreach (['home_only', 'shared_home', 'shared_contact', 'shared_products', 'shared_python', 'shared_menu'] as $key) {
            config(['international-market.'.$key.'_locales' => InternationalMarket::PILOT_LOCALES]);
        }
        config(['pagecache.enabled' => false]);
        Server::create([
            'name' => 'Fixture', 'type' => 'whm', 'country' => 'DE', 'status' => 'active',
            'hostname' => 'whm.test', 'active_accounts' => 0,
        ]);
        Product::updateOrCreate(['slug' => 'python-1'], [
            'group' => 'python', 'category' => 'shared', 'name' => 'PY-5', 'name_en' => 'PY-5',
            'name_tr' => 'PY-5', 'plan' => 'PY-5', 'cycle' => 'monthly', 'base_price_eur' => '4.00',
            'base_setup_eur' => '0', 'price' => 400000, 'setup_fee' => 0, 'tax_percent' => 10,
            'is_active' => true,
        ]);
        for ($i = 2; $i <= 5; $i++) {
            $copy = Product::where('slug', 'python-1')->firstOrFail()->replicate();
            $copy->slug = 'python-'.$i;
            $copy->plan = 'sn_python_'.$i;
            $copy->save();
        }
        \App\Services\CatalogPricing::forget();
    }

    public function test_all_seven_languages_keep_the_selected_plan_term_and_signed_handoff(): void
    {
        foreach (['fa', 'en', 'tr', 'ru', 'fr', 'ar', 'az'] as $locale) {
            $words = require lang_path($locale.'/hosting-store.php');
            $this->assertSame(array_keys(require lang_path('fa/hosting-store.php')), array_keys($words));
            $pilot = in_array($locale, InternationalMarket::PILOT_LOCALES, true);
            $prefix = 'https://servernet.cloud'.($locale === 'fa' ? '' : '/'.$locale);
            $url = $pilot ? 'https://servernet.cloud/en/order/python-1?panel_lang='.$locale : $prefix.'/order/python-1';
            $landing = $this->get($prefix.'/hosting/python')->assertOk()
                ->assertSee('data-monthly-base', false)->assertSee('href="'.$url.'"', false)
                ->assertSee('rel="canonical" href="'.$prefix.'/hosting/python"', false)
                ->assertSee('data-hosting-console', false)->assertSee('hs-scroll', false)
                ->assertSee($words['python'])->assertDontSee('hosting-store.', false);
            $this->assertStringContainsString('WSGI', $landing->getContent());
            $summary = $this->get($url)->assertOk()->assertSee('lang="'.$locale.'"', false)
                ->assertSee('noindex,follow', false)->assertSee($words['delivery'])
                ->assertSee('id="os-cta"', false)->assertDontSee('hosting_plan=', false);
            $this->assertTrue($summary->viewData('sells'));
            $this->assertSame('monthly', $summary->viewData('default'));
            $rows = $summary->viewData('rows');
            $this->assertCount(4, $rows);
            foreach ($rows as $row) {
                $this->assertSame(Service::labelFor($row['cycle']), $row['label']);
                $this->assertGreaterThan(0, $row['grand']);
                $summary->assertSee($row['href']);
            }
            foreach ($rows as $row) {
                $target = $this->get($row['href'])->assertRedirect()->headers->get('Location');
                $this->assertSame(1, substr_count($target, '?'));
                $this->assertStringContainsString('/account/order/python-1', $target);
                parse_str(parse_url($target, PHP_URL_QUERY), $params);
                $this->assertNotNull(OrderHandoff::verify($params, 'python-1', [$row['cycle']], $reason), (string) $reason);
                if ($pilot) {
                    $this->assertSame($locale, $params['panel_lang']);
                }
            }
            $annual = $this->get($url.($pilot ? '&' : '?').'term=yearly')->assertOk();
            $this->assertSame('yearly', $annual->viewData('defaultRow')['cycle']);
            if ($path = getenv('HOSTING_PREVIEW_DIR')) {
                file_put_contents($path.'/'.$locale.'.html', $landing->getContent());
                file_put_contents($path.'/'.$locale.'-order.html', $annual->getContent());
            }
        }
        $this->assertSame(0, Service::count());
        Http::assertNothingSent();
    }

    public function test_unavailable_capacity_removes_the_checkout_and_blocks_a_cached_link(): void
    {
        Server::where('type', 'whm')->update(['max_accounts' => 1, 'active_accounts' => 1]);
        $this->get('https://servernet.cloud/en/hosting/python')->assertOk()
            ->assertDontSee('/order/python-1', false);
        $this->get('https://servernet.cloud/en/order/python-1?quote_lang=ar')->assertOk()
            ->assertSee('lang="ar"', false)->assertDontSee('id="os-cta"', false)
            ->assertDontSee('/go/pay?', false)->assertDontSee('hosting_plan=', false);
        $this->get('https://servernet.cloud/en/go/pay?sku=python-1&cycle=monthly')
            ->assertRedirect('https://servernet.cloud/en/order/python-1');
        $this->assertSame(0, Service::count());
        Http::assertNothingSent();
    }

    public function test_persian_direct_sale_and_missing_product_are_unchanged(): void
    {
        $this->get('https://servernet.cloud/hosting/python')->assertOk()
            ->assertSee('data-monthly-base', false)->assertSee('/order/python-1', false)
            ->assertDontSee('quote_lang=', false);
        $this->get('https://servernet.cloud/order/python-1?quote_lang=ar')->assertOk()
            ->assertSee('lang="fa"', false)->assertSee('/go/pay?', false)
            ->assertDontSee('hosting_plan=', false);
        $this->get('https://servernet.cloud/en/order/python-1?quote_lang=fa')->assertOk()
            ->assertSee('lang="en"', false)->assertSee('/go/pay?', false);
        $this->get('https://servernet.cloud/en/contact?hosting_plan=python-1&term=monthly')
            ->assertOk()->assertSee('data-hosting-quote', false)->assertSee('PY-5');
        $this->get('https://servernet.cloud/en/order/python-1?quote_lang[]=fr')->assertOk()
            ->assertSee('lang="en"', false);
        foreach (['python-99&term=yearly', 'python-1&term=other', 'other-1&term=monthly', 'python-1&term[]=monthly'] as $query) {
            $this->get('https://servernet.cloud/en/contact?hosting_plan='.$query)
                ->assertOk()->assertDontSee('data-hosting-quote', false);
        }
        Product::where('slug', 'python-1')->update(['is_active' => false]);
        $this->get('https://servernet.cloud/en/contact?hosting_plan=python-1&term=monthly')
            ->assertOk()->assertDontSee('data-hosting-quote', false);
        $this->get('https://servernet.cloud/en/order/python-1?quote_lang=az')->assertNotFound();
    }

    public function test_no_rates_from_hidden_unavailable_or_unconfirmed_plans(): void
    {
        app()->setLocale('en');
        $live = ['irt' => 500000, 'final_irt' => true, 'yearly_irt' => 100000];
        $catalog = ['plans' => [['irt' => 1], $live, ['irt' => 200000, 'final_irt' => true]]];
        $allowed = ['python-1' => 0, 'python-2' => 1, 'python-3' => 2];
        $this->assertSame(cloud_price(200000), HostingQuote::pythonPrice($catalog, $allowed, []));
        $this->assertSame(cloud_price(500000), HostingQuote::pythonPrice($catalog, $allowed, ['python-3' => true]));
        $this->assertNull(HostingQuote::pythonPrice($catalog, [], []));
        $this->assertNull(HostingQuote::pythonPrice($catalog + ['billing' => 'yearly'], $allowed, []));
        foreach (['contact','quote','iran_restricted'] as $key) {
            $this->assertNull(HostingQuote::pythonPrice(['plans' => [$live + [$key => true]]], $allowed, []));
        }
    }
}
