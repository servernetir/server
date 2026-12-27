<?php

namespace Tests\Feature;

use App\Models\{Customer, Service};
use App\Services\Billing\RcOrders;
use App\Services\ExchangeRate;
use App\Support\{LicenseDirectory, LicensePanel};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class LicensePanelTest extends TestCase
{
    use RefreshDatabase;

    private Customer $buyer;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        Http::fake();
        $pilot = ['ru','az','ar','fr'];
        config(['international-market.home_only_locales'=>$pilot,'international-market.shared_products_locales'=>$pilot]);
        $this->buyer = Customer::create(['email'=>'sample@example.org', 'phone'=>'09122222222',
            'password'=>'test-only','status'=>'active','locale'=>'fa']);
        $this->actingAs($this->buyer, 'customer');
        $this->mock(ExchangeRate::class, function ($mock) {
            $mock->shouldReceive('toToman')->with('USD')->andReturn(250000);
            $mock->shouldReceive('toToman')->with('EUR')->andReturn(300000);
            $mock->shouldIgnoreMissing();
        });
    }

    private function item(string $sku, string $state, int $id, ?int $days, int $total, int $months = 1): Service
    {
        $owner = (int) $this->buyer->id;
        $ip = '192.0.2.'.$id;
        $job = compact('owner','sku','ip','months','total','state') + ['invoice'=>3000+$id,'language'=>'fa'];
        $due = $days === null ? null : today('UTC')->addDays($days);
        if ($due) {
            $job['remote'] = ['expiry'=>$due->copy()->endOfDay()->toDateTimeString(),'internal'=>'private-data-test'];
        }
        return Service::create([
            'name'=>LicenseDirectory::ITEMS[$sku][0].' · License','customer_id'=>$owner,
            'price'=>$total,'tax_percent'=>0,'currency_code'=>'IRT','cycle'=>$months === 1 ? 'monthly':'quarterly',
            'plan'=>'rc-license-'.$sku, 'domain'=>$ip, 'next_due_at'=>$due,
            'status'=>$due ? 'active' : ($state === 'invoice' ? 'pending':'awaiting_provision'),
            'provision_status'=>$due ? 'done':'manual','provision_meta'=>['rc'=>$job],
        ]);
    }

    public function test_private_cards_and_service_links_in_every_market(): void
    {
        $this->withoutExceptionHandling();
        $this->get('https://console.servernet.cloud/account/licenses')->assertOk()->assertSee(trans('license-panel.empty',[],'fa'));
        $this->item('imunify360','review',41,null,625000);
        $this->item('cloudlinux','paid',36,null,750000);
        $this->item('plesk-linux-vps','active',12,4,1500000,3);
        $active = $this->item('cpanel','active',25,23,1000000);
        $this->assertNotNull(LicensePanel::card($active));
        foreach (['fa','en','tr','ar','az','ru','fr'] as $lang) {
            $prefix = $lang === 'fa' ? '' : ($lang === 'tr' ? '/tr' : '/en');
            $url = 'https://console.servernet.cloud'.$prefix.'/account/';
            $page = $this->get($url.'licenses?panel_lang='.$lang)->assertOk();
            $page->assertSee(trans('license-panel.search', [], $lang))->assertSee(trans('rc-license.title', [], $lang))
                ->assertSee('192.0.2.25')->assertSee('192.0.2.41')->assertSee('192.0.2.36')
                ->assertSee(trans('license-panel.review', [], $lang))->assertDontSee('private-data-test')
                ->assertSee('license-panel.js')->assertSee('license-panel.css');
            $this->assertSame(1, substr_count($page->getContent(), 'name="panel_lang" value="'.$lang.'"'));
            foreach (['services','other'] as $route) {
                $list = $this->get($url.$route.'?panel_lang='.$lang)->assertOk()->assertSee('192.0.2.25')
                    ->assertSee('#license-'.$active->id,false)->assertSee('lp-extra',false);
                $list->assertDontSee('private-data-test')->assertSee(trans('license-panel.manage', [], $lang))
                    ->assertSee('panel_lang='.$lang, false)->assertSee('services/'.$active->id.'/terminate', false);
            }
        }
        Http::assertNothingSent();
    }

    public function test_all_skus_have_their_assigned_product_mark(): void
    {
        $marks = [];
        foreach (LicenseDirectory::ITEMS as $key=>$row) {
            if ($row[1] === 'bundle') {
                $this->assertSame(LicensePanel::mark($row[2]),LicensePanel::mark($key));
            } else {
                $marks[] = LicensePanel::mark($key);
            }
        }
        sort($marks);
        $this->assertSame(range(0,25),$marks);
    }

    public function test_order_states_and_private_metadata_are_kept_separate(): void
    {
        $invoice = $this->item('cpanel','invoice',22,null,650000);
        $this->get('https://console.servernet.cloud/account/services')->assertOk()->assertDontSee('192.0.2.22');
        $this->get('https://console.servernet.cloud/account/licenses')->assertOk()->assertSee('192.0.2.22');
        $license = $this->item('litespeed','active',44,8,2000000);
        $this->assertFalse(LicensePanel::card($license)['renew']);
        $this->travel(3)->days();
        $this->assertTrue(LicensePanel::card($license)['renew']);
        $this->travel(7)->days();
        $this->assertSame('expired',LicensePanel::card($license)['state']);
        $this->assertFalse(LicensePanel::card($license)['valid']);
        $job = RcOrders::job($invoice);
        $job['owner'] = $this->buyer->id + 1;
        RcOrders::save($invoice,$job);
        $this->assertNull(LicensePanel::card($invoice));
        $this->get('https://console.servernet.cloud/account/licenses')->assertOk()->assertDontSee('192.0.2.22');
        Http::assertNothingSent();
    }
}
