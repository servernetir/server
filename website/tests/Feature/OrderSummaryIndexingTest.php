<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Product;
use App\Models\Service;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class OrderSummaryIndexingTest extends TestCase
{
    use RefreshDatabase;

    public function test_order_handoff_is_noindex_in_each_language_without_creating_an_order(): void
    {
        Http::preventStrayRequests();
        $product = Product::create([
            'name' => 'هاست لینوکس', 'name_en' => 'Linux hosting', 'name_tr' => 'Linux hosting',
            'slug' => 'growth-linux', 'category' => 'shared', 'group' => 'linux',
            'price' => 250000, 'setup_fee' => 0, 'cycle' => 'monthly',
            'tax_percent' => 10, 'is_active' => true,
        ]);
        $original = $product->fresh()->getRawOriginal();

        foreach (['', '/en', '/tr'] as $prefix) {
            $response = $this->get($prefix.'/order/'.$product->slug)->assertOk();
            $html = $response->getContent();

            $this->assertStringContainsString('<meta name="robots" content="noindex,follow">', $html);
            $this->assertStringNotContainsString('<link rel="canonical"', $html);
            $this->assertStringNotContainsString('hreflang=', $html);
            $this->assertStringContainsString('id="os-cta"', $html);
            $this->assertNotEmpty($response->viewData('rows'));
            $this->assertSame($original, $product->fresh()->getRawOriginal());
        }

        $this->assertSame(0, Invoice::count());
        $this->assertSame(0, Service::count());
        Http::assertNothingSent();
    }

    public function test_marketing_hosting_page_remains_indexable(): void
    {
        $html = $this->get('/hosting/linux')->assertOk()->getContent();

        $this->assertStringNotContainsString('<meta name="robots" content="noindex', $html);
        $this->assertStringContainsString('<link rel="canonical"', $html);
    }

    private function storagePlan(): Product
    {
        Http::preventStrayRequests();
        \Tests\Support\NavasanRates::store(['EUR' => 100000]);
        \App\Services\Provisioning\HetznerStorageCosts::rememberCatalog(['sn_storage_box_bx11_fsn1' => [
            'type' => 'bx11', 'location' => 'fsn1', 'net_monthly_cents' => 320, 'net_setup_cents' => 0,
        ]], 1);

        return Product::create(['name' => 'BX11', 'slug' => 'storage-box-bx11-fsn1',
            'category' => 'shared', 'group' => 'storage-box', 'plan' => 'sn_storage_box_bx11_fsn1',
            'price' => 500000, 'cycle' => 'monthly', 'tax_percent' => 10, 'is_active' => true]);
    }

    public function test_storage_summary_only_offers_real_terms_and_does_not_sign_an_obsolete_link(): void
    {
        $p = $this->storagePlan();
        $url = '/order/'.$p->slug;
        $r = $this->get($url)->assertOk();
        $this->assertSame(['monthly'], array_column($r->viewData('rows'), 'cycle'));
        $this->assertSame('monthly', $r->viewData('default'));
        $this->assertGreaterThan(0, $r->viewData('defaultRow')['grand']);
        foreach (['quarterly', 'semiannual', 'yearly', 'once'] as $cycle) {
            $r->assertDontSee('id="cy-'.$cycle.'"', false);
            $this->get('/go/pay?sku='.$p->slug.'&cycle='.$cycle)->assertRedirect($url);
        }
        $this->assertSame(0, Invoice::count());
        $this->assertSame(0, Service::count());
        Http::assertNothingSent();
    }

    public function test_missing_storage_price_never_becomes_a_free_offer(): void
    {
        $p = $this->storagePlan();
        $this->travel(2)->days();
        $this->get('/order/'.$p->slug)->assertStatus(503);
        $this->assertSame(0, Invoice::count());
        Http::assertNothingSent();
    }
}
