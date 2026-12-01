<?php

namespace Tests\Feature;

use App\Http\Controllers\ServerShopController;
use App\Models\PhysicalServer;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class LegacyServerFallbackLocalizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_reviewed_fallback_pages_use_localized_copy_and_specifications(): void
    {
        self::assertTrue(app()->environment('testing'));
        self::assertSame(':memory:',config('database.connections.sqlite.database'));
        self::assertSame(0,PhysicalServer::count());
        Http::preventStrayRequests();
        $prefixes=['fa'=>'','en'=>'/en','tr'=>'/tr'];
        foreach (['ru','az','fr','ar'] as $locale) {
            $prefixes[$locale]='/__test-hardware-render/'.$locale;
            Route::prefix($prefixes[$locale])->name('fallback-server-fixture.'.$locale.'.')->middleware(['web','locale:'.$locale])->group(function (): void {
                Route::get('/servers',[ServerShopController::class,'index'])->name('servers.index');
                Route::get('/servers/{slug}',[ServerShopController::class,'show'])->name('servers.show');
            });
        }
        $models=config('servers.models');
        $targets=[
            'dell-poweredge-r740', 'dell-poweredge-r640', 'lenovo-thinksystem-sr650', 'supermicro-superserver',
            'hpe-proliant-dl380-gen10', 'hpe-proliant-dl360-gen10', 'hpe-proliant-dl380-gen9', 'hpe-proliant-dl360-gen9',
            'hpe-proliant-dl180-gen9', 'hpe-proliant-dl380p-gen8', 'hpe-proliant-dl360p-gen8', 'hpe-proliant-ml350-gen9',
        ];
        $withAnalysis=[
            'hpe-proliant-dl380-gen9', 'hpe-proliant-dl360-gen9', 'hpe-proliant-dl180-gen9',
            'hpe-proliant-dl380p-gen8', 'hpe-proliant-dl360p-gen8', 'hpe-proliant-ml350-gen9',
        ];
        $browserTargets=['hpe-proliant-dl180-gen9', 'hpe-proliant-dl380p-gen8', 'hpe-proliant-dl360p-gen8', 'hpe-proliant-ml350-gen9'];
        $technicalOnly=[
            'Dell PERC H730P/H740P', 'iDRAC 9', 'XClarity Controller (XCC)', 'IPMI 2.0 + Redfish',
            'HPE Smart Array (H240/P440)', 'HPE Smart Array P420i', 'iLO 4', 'iLO 5',
        ];
        self::assertCount(12,$models);
        $labels=0;
        foreach ($models as $model) foreach ($model['specs'] as $spec) {
            $labels++;
            foreach (array_keys($prefixes) as $locale) self::assertArrayHasKey($locale,$spec['label']);
        }
        self::assertSame(89,$labels);
        foreach ($targets as $slug) {
            $model=$models[$slug];
            self::assertSame(['contact'=>true], $model['price_from'], $slug.'/unchanged inquiry');
            foreach ($prefixes as $locale=>$prefix) {
                $label=$slug.'/'.$locale;
                $review=in_array($locale,['ru','az','fr','ar'],true);
                $html=$this->get($prefix.'/servers/'.$slug)->assertOk()->assertViewIs('pages.server-detail')->getContent();
                if (in_array($slug,$browserTargets,true) && ($directory=getenv('DATACENTER_BROWSER_FIXTURES'))) {
                    self::assertNotFalse(file_put_contents($directory.'/fallback-server-'.$slug.'-'.$locale.'.html',$html));
                }
                $doc=new DOMDocument;$previous=libxml_use_internal_errors(true);
                try {self::assertTrue($doc->loadHTML('<?xml encoding="UTF-8">'.$html,LIBXML_NONET));} finally {libxml_clear_errors();libxml_use_internal_errors($previous);}
                $dom=new DOMXPath($doc);
                self::assertSame($locale,$dom->evaluate('string(/html/@lang)'),$label);
                self::assertSame(in_array($locale,['fa','ar'],true)?'rtl':'ltr',$dom->evaluate('string(/html/@dir)'),$label);
                foreach (['name'=>'h1[@class="sd-name"]','tag'=>'p[@class="sd-tag"]','hero_d'=>'p[@class="sd-desc"]','desc'=>'p[@class="sd-lead"]'] as $key=>$selector) {
                    self::assertArrayHasKey($key,$model[$locale]);
                    self::assertSame($model[$locale][$key],trim($dom->evaluate('string(//'.$selector.')')),$label.'/'.$key);
                    if ($key!=='name' && $review) {
                        $this->assertNativeHardwareText($model['en'][$key],$model[$locale][$key],$label.'/'.$key);
                    }
                }
                if (in_array($slug,$withAnalysis,true)) {
                    if (! $review) {
                        foreach (['body','strengths','weaknesses'] as $field) {
                            self::assertSame($model[$field][$locale],$model[$locale][$field],$label.'/original '.$field);
                        }
                    }
                    $body=preg_split('/\n\s*\n/',trim($model[$locale]['body']));
                    self::assertCount(2,$body,$label.'/body paragraphs');
                    self::assertSame($body,$this->texts($dom,'//div[@class="sd-about"]/p[not(@class="sd-lead")]'),$label.'/rendered body');
                    if ($review) {
                        $this->assertNativeHardwareText($model['en']['body'],$model[$locale]['body'],$label.'/body');
                    }
                    foreach (['strengths'=>'strong','weaknesses'=>'weak'] as $field=>$column) {
                        $values=$model[$locale][$field];
                        self::assertCount(count($model['en'][$field]),$values,$label.'/'.$field);
                        self::assertSame($values,$this->texts($dom,'//div[@class="sd-sw-col '.$column.'"]//li'),$label.'/rendered '.$field);
                        if ($review) {
                            foreach ($values as $index=>$value) {
                                $this->assertNativeHardwareText($model['en'][$field][$index],$value,$label.'/'.$field.'/'.$index);
                            }
                        }
                    }
                } else {
                    self::assertSame([], $this->texts($dom,'//div[@class="sd-about"]/p[not(@class="sd-lead")]'),$label.'/no new analysis');
                }
                $rows=$dom->query('//div[@class="sd-specs"]//tr');
                self::assertCount(count($model['specs']),$rows,$label);
                foreach ($model['specs'] as $i=>$spec) {
                    self::assertArrayHasKey($locale,$spec);
                    self::assertSame($spec['label'][$locale],trim($dom->evaluate('string(th)',$rows->item($i))),$label.'/label');
                    self::assertSame($spec[$locale],trim($dom->evaluate('string(td)',$rows->item($i))),$label.'/value');
                    if ($review) {
                        preg_match_all('/\d+(?:\.\d+)?/',$spec['en'],$source);preg_match_all('/\d+(?:\.\d+)?/',$spec[$locale],$actual);
                        self::assertSame($source[0],$actual[0],$label.'/numeric specification');
                        if (in_array($spec['en'],$technicalOnly,true)) {
                            self::assertSame($spec['en'],$spec[$locale],$label.'/fixed technical specification');
                        } else {
                            $this->assertNativeHardwareText($spec['en'],$spec[$locale],$label.'/specification '.$i);
                        }
                    }
                }
                self::assertStringNotContainsString('"@type":"Offer"',$html,$label);
            }
        }
        Http::assertNothingSent();
        self::assertSame(0,PhysicalServer::count());
    }

    private function texts(DOMXPath $dom, string $query): array
    {
        $texts=[];
        foreach ($dom->query($query) as $node) {
            $texts[]=trim($node->textContent);
        }

        return $texts;
    }

    private function assertNativeHardwareText(string $source, string $target, string $label): void
    {
        self::assertNotSame('',trim($target),$label);
        self::assertNotSame($source,$target,$label);
        self::assertSame(strip_tags($target),$target,$label.'/plain text');
        foreach (['/\d+(?:\.\d+)?/', '~https?://\S+|(?<!\w):[a-z_]\w*~u',
            '~(?<![A-Za-z0-9])(?:[12]U|DDR[45]|[0-9]+(?:/[0-9]+)*GbE|SFF|LFF|NVMe|TB|Intel|Xeon|Scalable|RAID|E5[-0-9]*|v[0-9]+(?:/v[0-9]+)?|iLO [45]|AVX-512|VMware|Proxmox|Hyper-V|P408i|P440ar|ServerNet)(?![A-Za-z0-9])~u'] as $pattern) {
            preg_match_all($pattern,$source,$before);
            preg_match_all($pattern,$target,$after);
            sort($before[0],SORT_STRING);
            sort($after[0],SORT_STRING);
            self::assertSame($before[0],$after[0],$label.'/technical and formatting parity');
        }
    }
}
