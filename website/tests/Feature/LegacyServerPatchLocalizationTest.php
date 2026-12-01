<?php

namespace Tests\Feature;

use App\Http\Controllers\PartsShopController;
use App\Http\Controllers\ServerShopController;
use App\Models\PhysicalServer;
use App\Models\ServerPart;
use App\Services\Shop\HardwareCatalogImport;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class LegacyServerPatchLocalizationTest extends TestCase
{
    use RefreshDatabase;

    private const BROWSER = ['hpe-proliant-ml110-gen10', 'hpe-proliant-dl380-gen11', 'hpe-proliant-bl460c-gen10'];

    public function test_new_servers_and_effective_patches_render_exact_localized_fields(): void
    {
        self::assertTrue(app()->environment('testing'));
        self::assertSame('sqlite', config('database.default'));
        self::assertSame(':memory:', config('database.connections.sqlite.database'));
        self::assertEmpty(config('database.connections.sqlite.url'));
        Http::preventStrayRequests();
        $prefixes = ['fa'=>'', 'en'=>'/en', 'tr'=>'/tr'];
        foreach (['ru','az','fr','ar'] as $locale) {
            $prefixes[$locale] = '/__test-hardware-render/'.$locale;
            Route::prefix($prefixes[$locale])->name('legacy-server-fixture.'.$locale.'.')->middleware(['web','locale:'.$locale])->group(function (): void {
                Route::get('/servers', [ServerShopController::class, 'index'])->name('servers.index');
                Route::get('/servers/{slug}', [ServerShopController::class, 'show'])->name('servers.show');
                Route::get('/parts/{category}/{slug}', [PartsShopController::class, 'show'])->name('parts.show');
            });
        }
        $all = json_decode(file_get_contents(database_path('catalog/hardware-products-20261014.json')), true, 512, JSON_THROW_ON_ERROR);
        $new = array_values(array_filter($all, fn ($r) => $r['kind']==='server' && !isset($r['existing_id'])));
        $patches = array_values(array_filter($all, fn ($r) => isset($r['existing_id']) && (isset($r['patch']['body']) || isset($r['patch']['specs']))));
        self::assertCount(39, $new); self::assertCount(34, $patches);
        // Re-create only synthetic fixture records. Use the reviewed public
        // before values, but replace historic database IDs with fixture IDs.
        foreach ($patches as &$r) {
            $slug = $r['slug']; $name = array_fill_keys(array_keys($prefixes), $slug);
            $class = $r['kind']==='server' ? PhysicalServer::class : ServerPart::class;
            $defaults = ['slug'=>$slug,'active'=>true,'condition'=>'catalog','price_contact'=>true,'name'=>$name,'brand'=>$r['kind']==='server'?'hp':'Intel'];
            if ($r['kind']==='part') $defaults += ['category'=>'cpu','in_stock'=>false,'compat_gens'=>[]];
            else $defaults += ['tag'=>$name,'hero_d'=>$name,'description'=>$name];
            $model = $class::create($defaults + $r['before']);
            $r['existing_id'] = $model->id;
        }
        unset($r);
        $folder=sys_get_temp_dir().'/legacy-server-'.bin2hex(random_bytes(8)); mkdir($folder,0700);
        $manifest=$folder.'/fixture.json'; $receipt=$folder.'/receipt.json';
        try {
            self::assertNotFalse(file_put_contents($manifest,json_encode(array_merge($new,$patches),JSON_THROW_ON_ERROR)));
            $import=app(HardwareCatalogImport::class);
            self::assertSame(39,$import->apply($manifest,$receipt)['insert']);
            self::assertSame(34,$import->apply($manifest,$receipt,true)['enrich']);
            foreach (array_merge($new,$patches) as $r) {
                $slug=$r['slug'];$isServer=$r['kind']==='server';$data=$r['data']??$r['patch'];
                $class=$isServer?PhysicalServer::class:ServerPart::class;$model=$class::where('slug',$slug)->sole();
                self::assertTrue($model->price_contact);self::assertNull($model->price_eur);
                foreach (['name','tag','hero_d','description','body','specs'] as $key) if (isset($data[$key])) self::assertSame($data[$key],$model->{$key});
                foreach ($prefixes as $locale=>$prefix) {
                    $path=$prefix.($isServer?'/servers/':'/parts/cpu/').$slug;
                    $html=$this->get($path)->assertOk()->assertViewIs($isServer?'pages.server-detail':'pages.part-detail')->getContent();
                    $label=$slug.'/'.$locale;$dom=$this->xpath($html,$locale,$label);
                    if ($isServer) {
                        foreach (['name'=>'h1[@class="sd-name"]','tag'=>'p[@class="sd-tag"]','hero_d'=>'p[@class="sd-desc"]','description'=>'p[@class="sd-lead"]'] as $key=>$selector) {
                            if (isset($data[$key])) self::assertSame($data[$key][$locale],trim($dom->evaluate('string(//'.$selector.')')),$label.'/'.$key);
                        }
                        if (isset($data['body'])) self::assertSame(preg_split('/\n\s*\n/',$data['body'][$locale]),array_map(fn ($n)=>trim($n->textContent),iterator_to_array($dom->query('//div[@class="sd-about"]/p[not(@class)]'))),$label.'/body');
                    }
                    if (isset($data['specs'])) {
                        $rows=$dom->query($isServer?'//div[@class="sd-specs"]//tr':'//table[@class="sp-spec-table"]//tr');
                        self::assertCount(count($data['specs']),$rows,$label);
                        foreach ($data['specs'] as $i=>$s) {
                            self::assertSame($s['label'][$locale],trim($dom->evaluate('string(th)',$rows->item($i))),$label.'/spec label');
                            self::assertSame(($isServer?$s:$s['value'])[$locale],trim($dom->evaluate('string(td)',$rows->item($i))),$label.'/spec value');
                        }
                    }
                    self::assertStringNotContainsString('"@type":"Offer"',$html,$label);
                    if (in_array($slug,self::BROWSER,true) && ($dir=getenv('DATACENTER_BROWSER_FIXTURES'))) self::assertNotFalse(file_put_contents($dir.'/legacy-server-'.$slug.'-'.$locale.'.html',$html));
                }
            }
            self::assertSame(73,$import->rollback($receipt)['rolled_back']);
            self::assertSame(6,PhysicalServer::count());self::assertSame(28,ServerPart::count());
            foreach ($patches as $r) {
                $class=$r['kind']==='server'?PhysicalServer::class:ServerPart::class;$model=$class::where('slug',$r['slug'])->sole();
                foreach ($r['patch'] as $key=>$unused) self::assertEquals($r['before'][$key]??null,$model->{$key});
            }
        } finally {
            if (is_file($manifest)) unlink($manifest);if (is_file($receipt)) unlink($receipt);rmdir($folder);
        }
    }

    private function xpath(string $html,string $locale,string $label): DOMXPath
    {
        $doc=new DOMDocument;$previous=libxml_use_internal_errors(true);
        try {self::assertTrue($doc->loadHTML('<?xml encoding="UTF-8">'.$html,LIBXML_NONET));} finally {libxml_clear_errors();libxml_use_internal_errors($previous);}
        $dom=new DOMXPath($doc);self::assertSame($locale,$dom->evaluate('string(/html/@lang)'),$label);
        self::assertSame(in_array($locale,['fa','ar'],true)?'rtl':'ltr',$dom->evaluate('string(/html/@dir)'),$label);
        return $dom;
    }
}
