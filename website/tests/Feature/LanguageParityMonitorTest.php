<?php

namespace Tests\Feature;

use App\Services\ArazOrg\LanguageParityMonitor as Monitor;
use App\Support\InternationalMarket;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class LanguageParityMonitorTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['cache.default'=>'array']);
        Http::preventStrayRequests();
    }

    private function fixture(string $lang, string $page = 'dedicated/auction'): string
    {
        $menu=$head='';
        foreach (InternationalMarket::LANGUAGES as $code=>$meta) {
            $uri=Monitor::url($page,$code);
            $menu.='<a href="'.e($uri).'">'.$meta['label'].'</a>';
            $head.='<link rel="alternate" hreflang="'.$code.'" href="'.e($uri).'">';
        }
        $nav='<nav class="lang-links">'.$menu.'</nav>';
        return '<!doctype html><html lang="'.$lang.'" dir="'.InternationalMarket::LANGUAGES[$lang]['dir'].'">'
            .'<head>'.$head.'<link rel="canonical" href="'.Monitor::url($page,$lang).'"></head><body>'.$nav.$nav
            .'<footer><nav data-sn-footer-languages>'.$menu.'</nav></footer></body></html>';
    }

    public function test_same_page_not_home_and_missing_links_are_detected(): void
    {
        foreach (InternationalMarket::LANGUAGES as $code=>$meta) {
            $html=$this->fixture($code);
            self::assertSame('ok',Monitor::inspect($html,'dedicated/auction',$code));
            self::assertSame('ok',Monitor::inspect($this->fixture($code,'console-login'),'console-login',$code));
            $bad=str_replace('href="https://servernet.cloud/az/dedicated/auction">Azərbaycanca','href="/az">Azərbaycanca',$html);
            self::assertSame('switch-az',Monitor::inspect($bad,'dedicated/auction',$code));
            self::assertSame('footer',Monitor::inspect(str_replace('data-sn-footer-languages','data-other',$html),'dedicated/auction',$code));
            self::assertSame('alternate-ru',Monitor::inspect(str_replace('hreflang="ru"','hreflang="xx"',$html),'dedicated/auction',$code));
            self::assertSame('direction',Monitor::inspect(str_replace(' dir="',' data-dir="',$html),'dedicated/auction',$code));
        }
    }

    public function test_only_idle_enabled_workers_get_one_page_per_tick_without_private_context(): void
    {
        $this->travelTo(now('Asia/Tehran')->startOfDay()->addHours(12));
        $hosts=[];
        Http::fake(function (Request $request) use (&$hosts) {
            $hosts[]=$request->url();
            self::assertSame('GET',$request->method());
            self::assertFalse($request->hasHeader('Cookie'));
            self::assertFalse($request->hasHeader('Authorization'));
            $code = $request->header('Accept-Language')[0];
            if ($code==='tr') return Http::response('temporary',503);
            return Http::response($this->fixture($code==='en'?'fa':$code));
        });
        Monitor::tick(['active'=>false]);
        Monitor::tick(['active'=>true,'settings'=>array_fill_keys(Monitor::MANAGERS,['enabled'=>false])]);
        Http::assertNothingSent();
        foreach (range(1,7) as $iteration) {
            Monitor::tick(['active'=>true]);
            Monitor::tick(['active'=>true]);
            $this->travel(61)->seconds();
        }
        self::assertCount(7,$hosts);
        self::assertSame(Monitor::url('dedicated/auction','fa'),$hosts[0]);
        $report=Monitor::summary();
        self::assertSame(5,$report['metrics']['language_passed']);
        self::assertSame(1,$report['metrics']['language_gaps']);
        self::assertSame(1,$report['metrics']['language_unavailable']);
        self::assertGreaterThan(0,$report['metrics']['language_unchecked']);
        self::assertContains(['dedicated-auction','en','language'],$report['cases']);
        Monitor::tick(['active'=>true]);
        self::assertSame('https://console.servernet.cloud/login',$hosts[7]);
        $this->travel(1)->days();
        Monitor::tick(['active'=>true]);
        self::assertSame($hosts[0],$hosts[8]);
        $this->travel(8)->days();
        self::assertSame(0,Monitor::summary()['metrics']['language_passed']);
    }
}
