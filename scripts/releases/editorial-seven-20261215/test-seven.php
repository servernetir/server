<?php
// Invoke from the private Laravel CLI with a staged source directory or use the installed classes.
use App\Models\Post;
use App\Services\BlogLanguageCoverage;
use App\Services\EditorialMeter;
use App\Services\EditorialTranslator;
use App\Services\SevenLanguageCopy;
use App\Services\SevenLanguageQueue;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;

require 'vendor/autoload.php';
$t=getenv('EDITORIAL_TEST_STAGE');
if ($t) {
    foreach ([0,1,2,4,5] as $i) require "$t/checked-$i.php";
}
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
function checkSeven($ok,$msg){if (!$ok) throw new RuntimeException($msg);}
$root=sys_get_temp_dir().'/editorial-dry-'.bin2hex(random_bytes(6));
mkdir($root,0700);
$app->useStoragePath($root);
config(['database.default'=>'dry','database.connections.dry'=>['driver'=>'sqlite','database'=>':memory:','prefix'=>''],
    'cache.default'=>'array','queue.default'=>'null','mail.default'=>'array']);
Cache::setDefaultDriver('array');
DB::setDefaultConnection('dry');
Illuminate\Support\Facades\Http::preventStrayRequests();
checkSeven(DB::connection()->getDatabaseName()===':memory:','database');
DB::statement("create table posts(id integer primary key, type text, slug text, status text, published_at text, created_at text, updated_at text)");
DB::statement("create table post_translations(id integer primary key, post_id integer, locale text, title text, excerpt text, content text, tags text, auto integer, created_at text, updated_at text, unique(post_id,locale))");
$ll=array_keys(EditorialTranslator::LANGUAGES);
checkSeven(count($ll)===7,'locale count');
foreach (['blog','kb'] as $type) {
    foreach (['ready','missing','future','duplicate','manual'] as $scenario) {
        $p=Post::create(['type'=>$type,'slug'=>$type.'-'.$scenario,'status'=>'draft',
            'published_at'=>match($scenario){'future'=>now()->addDay(),'manual'=>null,default=>now()->subDays(3)}]);
        foreach ($ll as $loc) {
            if ($loc==='fr' && $scenario==='missing') continue;
            $p->translations()->create(['title'=>'Title '.$loc,'locale'=>$loc,'content'=>'<p>Text '.($loc==='ar'&&$scenario==='duplicate'?'fa':$loc).'</p>','auto'=>false]);
        }
    }
}
$cmd=new App\Console\Commands\PublishDue();
$cmd->setLaravel($app);
$tester=new Symfony\Component\Console\Tester\CommandTester($cmd);
$tester->execute([]);
checkSeven(Post::whereStatus('published')->orderBy('id')->pluck('slug')->all()===['blog-ready','kb-ready'],'publish gate');
$tester->execute([]);
checkSeven(Post::published()->count()===2,'idempotence');
$valid=new ReflectionMethod(SevenLanguageCopy::class,'valid');
checkSeven(!$valid->invoke(null,'Use PHP 8.4','PHP 8.3','t5'),'version');
checkSeven(!$valid->invoke(null,'Plain','<img src=x>','t5'),'markup');
checkSeven($valid->invoke(null,'and the','и','t5'),'short conjunction');
$langCheck=new ReflectionMethod(SevenLanguageCopy::class,'languageMatches');
foreach(['fr','ar','ru','tr','az'] as $lang){
    checkSeven(!$langCheck->invoke(null,str_repeat('این متن فارسی است و برای آزمایش نوشته شده است. ',18),$lang),'wrong language '.$lang);
}
checkSeven(!$langCheck->invoke(null,str_repeat('This is the original article and the reader can see this information in the page. ',12),'tr'),'English fallback');
checkSeven($langCheck->invoke(null,str_repeat('يمكنك تغيير إعدادات التطبيق عبر لوحة التحكم والعودة إلى الصفحة الرئيسية. ',10),'ar'),'Arabic');
checkSeven($langCheck->invoke(null,str_repeat('Vous pouvez vérifier le serveur et les paramètres de la connexion. ',12),'fr'),'French');
$meter=new EditorialMeter();
$db=new PDO('sqlite:'.$root.'/app/private/editorial-seven/meter.db');
$k=hash('sha256',json_encode([7,'fr',210,'sys','txt']));
$db->exec("insert into calls (k,state) values ('$k','sent')");
try{$meter->request(7,'fr',210,'sys','txt');throw new RuntimeException('replay');}
catch(RuntimeException $e){checkSeven($e->getMessage()==='review_charge','unknown outcome');}
$db->exec("update calls set state='done',answer='bonjour'");
checkSeven($meter->request(7,'fr',210,'sys','txt')==='bonjour','cache');
echo "PASS 7 locales, 10 publish scenarios, second run, number and markup protection, unknown-charge hold, cached results\n";
