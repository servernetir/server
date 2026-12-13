<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use App\Services\HostingMarket\MarketReports;
use App\Services\HostingMarket\MarketSources;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Tests\Support\NavasanRates;
use Tests\TestCase;

final class HostingMarketDeskTest extends TestCase
{
    use RefreshDatabase;

    private string $temp;

    protected function setUp(): void
    {
        parent::setUp();
        $this->temp = sys_get_temp_dir().'/sn-market-'.bin2hex(random_bytes(10));
        $this->app->useStoragePath($this->temp);
        File::ensureDirectoryExists($this->temp.'/framework/views',0700);
        config(['view.compiled'=>$this->temp.'/framework/views']);
        $this->travelTo(\Carbon\Carbon::parse('2026-12-13 09:31:00','Asia/Tehran'));
        Http::preventStrayRequests();
        NavasanRates::store(['EUR'=>300000,'USD'=>250000,'USDT'=>250000]);
        Setting::put('price_margin_pct','0');
    }

    protected function tearDown(): void
    {
        if (isset($this->temp)) File::deleteDirectory($this->temp);
        parent::tearDown();
    }

    private function loginAsRole(string $role='admin'): void
    {
        $this->actingAs(User::create(['name'=>'Operator','email'=>$role.'@example.test','password'=>bcrypt('test-only'),'role'=>$role]),'web');
    }

    private function sample(): Product
    {
        return Product::updateOrCreate(['slug'=>'linux-2'],[
            'name'=>'هاست لینوکس — LX-5','category'=>'shared','group'=>'linux','plan'=>'sn_linux_2',
            'base_price_eur'=>'1.4','price'=>300000,'currency_code'=>'IRT','cycle'=>'monthly','setup_fee'=>0,
            'specs'=>[['label'=>'5 GB NVMe','value'=>'']], 'tax_percent'=>10,'is_active'=>true,
        ]);
    }

    private function vendor(string $id,string $value,string $extra=''): string
    {
        return '<li class="offer"><span class="chip">2 GB</span><p>'.$value.'<span> تومان <!-- -->/ ماه</span></p>'.$extra.
            '<a href="/go/?p='.$id.'&amp;plan=host-cpanel-5-ir">فروش</a></li>';
    }

    private function directory(): string
    {
        return '<time datetime="'.now()->toIso8601String().'"></time>'.$this->vendor('hostiran','۴۶۹٬۲۰۰')
            .$this->vendor('iranserver','250,000').$this->vendor('parspack','444,080')
            .$this->vendor('bertina','450,000').$this->vendor('hostida','327,000','با پرداخت سالانه')
            .$this->vendor('mizbanfa','۷۰۰٬۰۰۰','منقضی است').$this->vendor('servernet','200,000')
            .$this->vendor('bad','۴۰۰٫۵').' <li class="ad">ناموجود</li>';
    }

    public function test_scheduler_runs_only_once_when_due_and_rejects_drifted_capacity(): void
    {
        $p = $this->sample();
        $p->update(['specs'=>[['label'=>'25 GB NVMe','value'=>'']]]);
        $events = collect(app(\Illuminate\Console\Scheduling\Schedule::class)->events())
            ->filter(fn($e)=>str_contains($e->command ?? '', 'hosting:market'));
        $this->assertCount(1, $events);
        $this->assertTrue($events->first()->filtersPass(app()));
        Http::fake(fn()=>Http::response($this->directory(),200,['Content-Type'=>'text/html']));
        $service = new MarketReports;
        try {
            $service->run(new MarketSources);
            $this->fail('no valid plans');
        } catch (\RuntimeException $e) {
            $this->assertSame('hosting_market_unavailable',$e->getMessage());
        }
        $this->assertFalse($events->first()->filtersPass(app()));
        $this->assertSame([], $service->history());
        $this->travel(61)->minutes();
        $this->assertTrue($events->first()->filtersPass(app()));
        Http::assertNotSent(fn($req)=>str_contains($req->url(),'host-cpanel-5-ir'));
    }

    public function test_owner_scopes_all_routes_and_post_is_not_a_get(): void
    {
        $this->get('/admin/products/market')->assertRedirect();
        $this->loginAsRole('support');
        foreach (['/admin/products','/admin/servers','/admin/products/market','/admin/products/market/export'] as $url) {
            $this->get($url)->assertForbidden();
        }
        $this->post('/admin/products/market/collect')->assertForbidden();
        $this->loginAsRole();
        $this->get('/admin/products/market/collect')->assertStatus(405);
        $this->get('/admin/products/market?report=..%2Fstate')->assertNotFound();
        $this->get('/admin/products/market/export')->assertNotFound();
        $this->assertContains('web',app('router')->getRoutes()->getByName('admin.hosting-market.collect')->gatherMiddleware());
        Http::assertNothingSent();
    }

    public function test_sources_are_monthly_deduplicated_and_fail_closed(): void
    {
        $s = new MarketSources;
        $a = $s->directory($this->directory().$this->vendor('parspack','444,080'),'host-cpanel-5-ir');
        $this->assertCount(4,$a);
        $this->assertSame(469200,$a['hostiran']['price']);
        $this->assertSame([],$s->directory($this->directory(),'host-cpanel-2-ir'));
        $this->assertArrayNotHasKey('hostiran',$s->directory($this->directory().$this->vendor('hostiran','123,000'),'host-cpanel-5-ir'));
        $this->assertSame([],$s->directory(str_replace(now()->toIso8601String(),'2025-01-01T10:00:00Z',$this->directory()),'host-cpanel-5-ir'));
        $prices=$s->official('<del class="price">۵۹۹ هزار تومان در ماه</del> در صورت پرداخت 1 ساله ۴۹۷ هزار تومان در ماه 5 GB فضا','iranhost','linux');
        $this->assertSame(599000,$prices[5]['price']);
        $pars='<div class="plan-card__pricing-details"><div class="discount__before">۴۴۴٬۰۸۰</div><div class="price__number">۴۴۴٬۰۸۰</div><div>تومان/ماهانه</div> 5GB SSD';
        $this->assertSame(444080,$s->official($pars,'parspack','linux')[5]['price']);
        $this->assertSame([],$s->official(str_replace('before">۴۴۴','before">۵۵۵',$pars),'parspack','linux'));
    }

    public function test_scheduled_collection_manual_dedupe_report_export_and_unchanged_prices(): void
    {
        $this->loginAsRole();
        $p = $this->sample();
        $before = $p->fresh()->getAttributes();
        $this->get('/admin/products')->assertOk()->assertSee('/admin/products/market')->assertSee('products-reprice')->assertSee('#mk-peer-linux-2');
        $this->get('/admin/servers')->assertOk()->assertSee('/admin/products/market')->assertSee('mk-add');
        $this->get('/admin/products/market')->assertOk()->assertSee(__('market.noData'));
        $this->post('/admin/products/market/collect',['url'=>'https://example.invalid'])->assertRedirect('/admin/products/market');
        $service = new MarketReports;
        $this->assertTrue($service->due());
        $this->assertFalse($service->queue());
        Http::assertNothingSent();
        Http::fake(function ($request) {
            $this->assertContains($request->url(),MarketSources::pages());
            $body=match ($request->url()) {
                'https://whdir.ir/plan/host-cpanel-5-ir/' => $this->directory(),
                'https://www.iranserver.com/web-hosting/linux/' => '<p class="pricing-card__name h2">Linux5</p><span class="pricing-card__realprice">743,000</span><span>594,000 تومان</span> فضای میزبانی 5گیگ',
                default=>'',
            };
            return Http::response($body, $body ? 200 : 503,['Content-Type'=>'text/html; charset=utf-8']);
        });
        $this->artisan('hosting:market')->assertSuccessful();
        $this->assertSame('partial',$service->state()['status']);
        $this->assertFalse($service->due());
        $this->assertFalse($service->queue());
        $first=$service->state()['last'];
        $r=$service->find($first)['rows']['linux-2'];
        $this->assertSame(4,$r['count']);
        $this->assertSame(743000,$r['offers']['iranserver']['price']);
        $this->assertSame(459600,$r['median']);
        $this->assertSame('band',$r['status']);
        $this->get('/admin/products/market')->assertOk()->assertSee('LX-5')->assertSee('هاست‌ایران')->assertSee('#mk-plan-linux-2');
        $this->assertStringContainsString('743000',$this->get('/admin/products/market/export')->assertOk()->streamedContent());
        $this->travel(6)->minutes();
        $this->assertTrue($service->queue());
        $this->artisan('hosting:market')->assertSuccessful();
        $this->assertCount(2,$service->history());
        $this->assertSame($before,$p->fresh()->getAttributes());
        $this->travelTo(\Carbon\Carbon::parse('2026-12-20 09:29','Asia/Tehran'));
        $this->assertFalse($service->due());
        $this->travel(1)->minute();
        $this->assertTrue($service->due());
        $this->get('/admin/products/market?report='.$first)->assertOk()->assertSee(__('market.older'));
    }

    public function test_no_price_inference_on_sparse_data_and_last_good_survives_failure(): void
    {
        $this->sample();
        $service = new MarketReports;
        $fail = false;
        Http::fake(function ($req) use (&$fail) {
            $ok = !$fail && str_contains($req->url(),'host-cpanel-5-ir');
            return Http::response($ok?$this->directory():'', $ok?200:502,['Content-Type'=>'text/html']);
        });
        $service->run(new MarketSources);
        $id = $service->state()['last'];
        $this->assertNotNull($id);
        $fail = true;
        try {
            $service->run(new MarketSources,true);
            $this->fail('no data');
        } catch (\RuntimeException $error) {
            $this->assertSame('hosting_market_unavailable',$error->getMessage());
        }
        $this->assertSame('failed',$service->state()['status']);
        $this->assertSame([$id],$service->history());
        $this->assertSame($id,$service->state()['last']);
        $empty = MarketReports::summarize(['own'=>500000,'group'=>'linux'],[]);
        $this->assertSame('limited',$empty['status']);
        $this->assertNull($empty['median']);
    }
}
