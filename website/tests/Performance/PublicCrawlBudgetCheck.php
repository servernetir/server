<?php
// Run with php -n. No application boot, real sessions, network or external APIs.
use App\Support\PublicCrawlBudget as Budget;

require __DIR__.'/../../app/Support/PublicCrawlBudget.php';
$dir = sys_get_temp_dir().'/sn-crawl-'.bin2hex(random_bytes(8));
if (!mkdir($dir, 0700)) throw new RuntimeException('fixture');
$base = ['REQUEST_METHOD'=>'GET', 'HTTP_HOST'=>'servernet.cloud',
    'HTTP_USER_AGENT'=>'Mozilla/5.0 (compatible; ShapBot/0.1.0)', 'REQUEST_URI'=>'/parts/cpu/sample'];
$n = 0;
$ok = static function ($value) use (&$n) {
    if (!$value) throw new RuntimeException('check '.($n + 1));
    ++$n;
};
try {
    foreach (['/', '/fa/', '/en/', '/tr/', '/ar/', '/ru/', '/az/', '/fr/'] as $prefix) {
        foreach (['parts/cpu/one', 'contact?part=one', 'services/vps', 'ai/models/a'] as $u) {
            $ok(Budget::lane(['REQUEST_URI'=>$prefix.$u]+$base)==='bulk');
        }
    }
    foreach (['/','/robots.txt','/sitemap.xml','/en/login','/api/v1','/admin','/contact',
        '/en/services/buy/test','/payment/callback','/parts/cart','/account','/checkout'] as $u) {
        $ok(Budget::lane(['REQUEST_URI'=>$u]+$base)===null);
    }
    foreach (['Mozilla/5.0','Googlebot','Bingbot','OAI-SearchBot','Perplexity-User','ChatGPT-User','FakeShapBotX'] as $ua) {
        $ok(Budget::lane(['HTTP_USER_AGENT'=>$ua]+$base)===null);
    }
    foreach (['REQUEST_METHOD'=>'POST','HTTP_HOST'=>'console.servernet.cloud','HTTP_COOKIE'=>'stub=1',
        'HTTP_AUTHORIZATION'=>'sample','REDIRECT_HTTP_AUTHORIZATION'=>'sample','PHP_AUTH_USER'=>'test'] as $k=>$v) {
        $ok(Budget::retryAfter([$k=>$v]+$base,$dir)===0);
    }
    $ok(count(glob($dir.'/*'))===0);
    foreach (['ShapBot','SERankingBacklinksBot','MirendilBot'] as $i=>$ua) {
        $ok(Budget::retryAfter(['HTTP_USER_AGENT'=>$ua,'REMOTE_ADDR'=>'192.0.2.'.$i]+$base,$dir,100,6)===0);
    }
    $ok(Budget::retryAfter($base,$dir,101,6)===10);
    $ok(Budget::retryAfter($base,$dir,104,6)===0);
    $search = ['HTTP_USER_AGENT'=>'PerplexityBot/1.0']+$base;
    for ($i=0; $i<6; $i++) $ok(Budget::retryAfter($search,$dir,101,2)===0);
    $ok(Budget::retryAfter($search,$dir,101,2)===5);
    $ok(Budget::retryAfter($search,$dir,102,2)===0);
    $ok(Budget::retryAfter($base,$dir.'/absent',105,5)===0);
    $ok(Budget::retryAfter($base,$dir,10,6)===0);
    $f = fopen($dir.'/public-crawl-v1-bulk','r+');
    $ok(flock($f,LOCK_EX));
    $ok(Budget::retryAfter($base,$dir,120,2)===5);
    fclose($f);
    echo "$n assertions passed\n";
} finally {
    foreach (glob($dir.'/*') as $path) unlink($path);
    rmdir($dir);
}
