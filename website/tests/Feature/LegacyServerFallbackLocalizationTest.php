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

    public function test_non_hpe_fallback_pages_use_localized_copy_and_specifications(): void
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
        $targets=['dell-poweredge-r740','dell-poweredge-r640','lenovo-thinksystem-sr650','supermicro-superserver'];
        self::assertCount(12,$models);
        $labels=0;
        foreach ($models as $model) foreach ($model['specs'] as $spec) {
            $labels++;
            foreach (array_keys($prefixes) as $locale) self::assertArrayHasKey($locale,$spec['label']);
        }
        self::assertSame(89,$labels);
        foreach ($targets as $slug) {
            $model=$models[$slug];
            foreach ($prefixes as $locale=>$prefix) {
                $label=$slug.'/'.$locale;
                $html=$this->get($prefix.'/servers/'.$slug)->assertOk()->assertViewIs('pages.server-detail')->getContent();
                $doc=new DOMDocument;$previous=libxml_use_internal_errors(true);
                try {self::assertTrue($doc->loadHTML('<?xml encoding="UTF-8">'.$html,LIBXML_NONET));} finally {libxml_clear_errors();libxml_use_internal_errors($previous);}
                $dom=new DOMXPath($doc);
                self::assertSame($locale,$dom->evaluate('string(/html/@lang)'),$label);
                self::assertSame(in_array($locale,['fa','ar'],true)?'rtl':'ltr',$dom->evaluate('string(/html/@dir)'),$label);
                foreach (['name'=>'h1[@class="sd-name"]','tag'=>'p[@class="sd-tag"]','hero_d'=>'p[@class="sd-desc"]','desc'=>'p[@class="sd-lead"]'] as $key=>$selector) {
                    self::assertArrayHasKey($key,$model[$locale]);
                    self::assertSame($model[$locale][$key],trim($dom->evaluate('string(//'.$selector.')')),$label.'/'.$key);
                    if ($key!=='name' && in_array($locale,['ru','az','fr','ar'],true)) self::assertNotSame($model['en'][$key],$model[$locale][$key]);
                }
                $rows=$dom->query('//div[@class="sd-specs"]//tr');
                self::assertCount(count($model['specs']),$rows,$label);
                foreach ($model['specs'] as $i=>$spec) {
                    self::assertArrayHasKey($locale,$spec);
                    self::assertSame($spec['label'][$locale],trim($dom->evaluate('string(th)',$rows->item($i))),$label.'/label');
                    self::assertSame($spec[$locale],trim($dom->evaluate('string(td)',$rows->item($i))),$label.'/value');
                    if (in_array($locale,['ru','az','fr','ar'],true)) {
                        preg_match_all('/\d+(?:\.\d+)?/',$spec['en'],$source);preg_match_all('/\d+(?:\.\d+)?/',$spec[$locale],$actual);
                        self::assertSame($source[0],$actual[0],$label.'/numeric specification');
                    }
                }
                self::assertStringNotContainsString('"@type":"Offer"',$html,$label);
            }
        }
        self::assertSame(0,PhysicalServer::count());
    }
}
