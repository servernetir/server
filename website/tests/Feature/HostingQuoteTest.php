<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Service;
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
        Product::updateOrCreate(['slug' => 'python-1'], [
            'group' => 'python', 'category' => 'shared', 'name' => 'PY-5', 'name_en' => 'PY-5',
            'name_tr' => 'PY-5', 'plan' => 'PY-5', 'cycle' => 'monthly', 'base_price_eur' => '4.00',
            'base_setup_eur' => '0', 'price' => 400000, 'setup_fee' => 0, 'tax_percent' => 10,
            'is_active' => true,
        ]);
        \App\Services\CatalogPricing::forget();
    }

    public function test_quotes_keep_the_plan_period_and_language_without_starting_payment(): void
    {
        foreach (['en', 'tr', 'ru', 'fr', 'ar', 'az'] as $locale) {
            $words = require lang_path($locale.'/hosting-quote.php');
            $this->assertSame(array_keys(require lang_path('fa/hosting-quote.php')), array_keys($words));
            $pilot = in_array($locale, InternationalMarket::PILOT_LOCALES, true);
            $prefix = 'https://servernet.cloud/'.$locale;
            $url = $pilot ? 'https://servernet.cloud/en/order/python-1?quote_lang='.$locale : $prefix.'/order/python-1';
            $landing = $this->get($prefix.'/hosting/python')->assertOk()
                ->assertSee('data-monthly-base', false)->assertSee('href="'.$url.'"', false)
                ->assertSee('rel="canonical" href="'.$prefix.'/hosting/python"', false)
                ->assertDontSee('hosting-quote.', false);
            $this->assertStringContainsString('WSGI', $landing->getContent());
            $quote = $this->get($url)->assertOk()->assertSee('lang="'.$locale.'"', false)
                ->assertSee('noindex,follow', false)->assertSee($words['lead'])
                ->assertSee('data-growth-placement="hosting_quote"', false)->assertDontSee('hosting-quote.', false);
            $this->assertFalse($quote->viewData('sells'));
            $rows = $quote->viewData('rows');
            $this->assertCount(4, $rows);
            foreach ($rows as $row) {
                $this->assertSame(Service::labelFor($row['cycle']), $row['label']);
                $this->assertSame($prefix.'/contact?hosting_plan=python-1&term='.$row['cycle'].'#ct-form', $row['href']);
                $this->assertGreaterThan(0, $row['grand']);
                $quote->assertSee($row['href']);
            }
            $this->get(explode('#', $rows[1]['href'])[0])->assertOk()
                ->assertSee('data-hosting-quote', false)->assertSee('PY-5')->assertSee($rows[1]['label'])
                ->assertSee('noindex,follow', false);
        }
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
            ->assertSee('lang="en"', false)->assertDontSee('/go/pay?', false);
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
