<?php
// Standalone offline regression. Run using PHP CLI, never include from a live application.
// Real ReleaseGate, MaintenanceReceipt and Symfony Process. No .env, DB, network or site cache.
namespace Illuminate\Console {
    class Command {
        public const FAILURE=1, SUCCESS=0;
        public array $options=[];
        public array $lines=[];
        public function option($name) { return $this->options[$name] ?? null; }
        public function getDefinition() { return $this; }
        public function hasOption($name) { return $name==='env'; }
        public function info($s) {}
        public function error($s) {}
        public function line($s) { $this->lines[]=$s; }
        public function newLine() {}
    }
}
namespace Illuminate\Http {
    class Request {
        public static function create($url,$method,$p,$cookies,$files,$headers) {
            if ($method!=='GET' || $cookies || $headers['HTTP_USER_AGENT']!=='SN-ReleaseGate') throw new \Exception('request');
            return substr($url,strlen('https://example.org'));
        }
    }
}
namespace App\Models { class Product { public static function flagshipSlugs() { return ['fixture']; } } }
namespace App\Support {
    class RobotsPolicy { public static function render($policy) { return 'fixture'; } }
    class InternationalMarket { public static function localeFromPath($path) { return 'fa'; } }
    class HtmlSeoInspector { public static function imageAltCounts($html) { return ['total'=>3,'without_alt'=>str_contains($html,'one-missing')?1:0]; } }
    class ErrorTracker { public static function noteOnce(...$args) {} }
}
namespace App\Console\Commands {
    // Namespace-local fakes. No live memory pressure, sleeping or privileged actions.
    function hrtime($number) { return \hrtime($number) + ($GLOBALS['waits'] ?? 0) * 5_000_000_000; }
    function sleep($seconds) {
        if ($seconds!==5 || ++$GLOBALS['waits']>13) throw new \RuntimeException('pressure wait escaped budget');
    }
    function sys_getloadavg() { return [($GLOBALS['pressure'] ?? '')==='recover' && $GLOBALS['waits']===0 ? 11 : 1, 1, 1]; }
    function file_get_contents($file) {
        if ($file!=='/proc/meminfo') return \file_get_contents($file);
        $low = ($GLOBALS['pressure'] ?? '')==='busy' || (($GLOBALS['pressure'] ?? '')==='recover' && $GLOBALS['waits']===1);
        return "MemAvailable: ".($low ? 1024000 : 3072000)." kB\n";
    }
    class CheckContentLinks { public static function internalPath($href) { return str_starts_with($href,'/') ? $href : null; } }
}
namespace {
    if (PHP_SAPI!=='cli') exit(1);
    $root=dirname(__DIR__,2);
    spl_autoload_register(static function($name) use ($root) {
        $prefix='Symfony\\Component\\Process\\';
        if (str_starts_with($name,$prefix)) require $root.'/vendor/symfony/process/'.str_replace('\\','/',substr($name,strlen($prefix))).'.php';
    });
    require $root.'/app/Console/Commands/ReleaseGate.php';
    require $root.'/app/Services/MaintenanceReceipt.php';
    require $root.'/app/Support/SitemapUrlPolicy.php';
    use App\Console\Commands\ReleaseGate;
    use App\Services\MaintenanceReceipt;
    $isChild=in_array('--render-batch',$argv,true);
    $parentOom=in_array('--test-parent-oom',$argv,true);
    $dir=($isChild || $parentOom) ? getcwd() : sys_get_temp_dir().'/sn-gate-'.bin2hex(random_bytes(8));
    function now() { static $t = 0; return (object)['timestamp'=>time()]; }
    function config($key,$default=null) {
        global $dir;
        static $settings=['app.url'=>'https://example.org','pagecache.enabled'=>true];
        if (is_array($key)) { $settings=array_replace($settings,$key); return; }
        return $key==='operations_health.receipt_path' ? $dir : ($settings[$key] ?? $default);
    }
    function base_path($file='') { global $dir; return $dir.'/'.$file; }
    function public_path($file) { return base_path($file); }
    function app($class) { return $class===MaintenanceReceipt::class ? new MaintenanceReceipt : new Renderer; }
    if (!function_exists('mb_substr')) { function mb_substr($value,$start,$length) { return substr($value,$start,$length); } }
    class Response {
        public $headers;
        public function __construct(private string $body='',private int $status=200) { $this->headers=$this; }
        public function getContent(){return $this->body;}
        public function getStatusCode(){return $this->status;}
        public function get($name,$fallback=''){return match($name){'Content-Type'=>'text/html','X-Cache'=>config('pagecache.enabled')?'HIT':'MISS',default=>$fallback};}
        public function has($header){return true;}
    }
    class Renderer {
        private array $memory=[];
        public function handle($path){
            $case=trim(file_get_contents(base_path('case')));
            if ($path==='/sitemap.xml') {
                if ($case==='parent-oom') { ini_set('memory_limit','16M'); str_repeat('x',32*1024*1024); }
                if ($case==='empty') return new Response('<urlset/>');
                $xml='';
                foreach(range(1,67) as $n) $xml.='<loc>https://example.org/p'.$n.'</loc>';
                return new Response($xml);
            }
            if (preg_match('~^/p([0-9]+)$~',$path,$m)){
                $n=(int)$m[1];
                if ($case==='oom' && $n===33) { ini_set('memory_limit','16M'); str_repeat('x',32*1024*1024); }
                if ($case==='truncated' && $n===33) { echo '{}'; exit(0); }
                if ($case==='stress') $this->memory[]=str_repeat('x',2*1024*1024);
                if ($case==='errors' && $n===66) return new Response('',503);
                $title=($case==='errors' && $n===67) ? '/p1' : $path;
                $flag=($case==='errors' && $n>10) ? 'one-missing' : '';
                $links='<a href="/p67">last</a><a href="/not-indexed">other</a>';
                foreach (['fa','en','tr','ru','az','fr','ar'] as $lang) $links.='<a href="/'.$lang.'/account/page">private</a>';
                if ($case==='public-prefix') $links.='<a href="/fr/accounting">public</a>';
                if ($case==='errors') $links.='<a href="/extra">external</a>';
                $url='https://example.org'.$path;
                return new Response('<title>'.$title.'</title><link rel="canonical" href="'.$url.'"><link rel="alternate" hreflang="fa" href="'.$url.'"><h1>'.$flag.'</h1>'.$links);
            }
            if ($path==='/not-indexed') return new Response('<meta name="robots" content="noindex">');
            if (in_array($path,['/panel-preview','/share/url','/sharing/share-offsite'],true)) return new Response('',410);
            return new Response('"Product" "AggregateOffer"');
        }
    }
    function check($test,$label) {
        if (!$test) throw new RuntimeException($label);
        echo "PASS $label\n";
    }
    if ($parentOom) {
        $cmd=new ReleaseGate;
        $cmd->options=['scheduled'=>true];
        exit($cmd->handle());
    }
    if ($isChild) {
        if (trim(file_get_contents(base_path('case')))==='stress' && !in_array('--env=staging',$argv,true)) exit(2);
        $cmd=new ReleaseGate;
        $cmd->options=['render-batch'=>true];
        exit($cmd->handle());
    }
    if (!mkdir($dir,0700)) throw new RuntimeException('fixture');
    try {
        file_put_contents(base_path('artisan'),'<?php require '.var_export(__FILE__,true).';');
        file_put_contents(public_path('robots.txt'),'fixture');
        $monitor=new MaintenanceReceipt;
        $cmd=new ReleaseGate;
        $cmd->options=['scheduled'=>true,'limit'=>5];
        check($cmd->handle()===1 && $monitor->read('site_gate')===null,'partial run cannot publish');
        $cmd->options=['scheduled'=>true,'render-batch'=>true];
        check($cmd->handle()===1 && $monitor->read('site_gate')===null,'internal worker cannot publish');
        $cmd->options=['scheduled'=>true,'env'=>'staging'];
        file_put_contents(base_path('case'),'empty');
        check($cmd->handle()===1 && $monitor->read('site_gate')['status']==='failed','empty sitemap cannot publish success');
        $owner = $monitor->start('site_gate');
        $running = $monitor->read('site_gate');
        $cmd->lines=[];
        check($owner!==null && $cmd->handle()===1 && $cmd->lines===[] && $monitor->read('site_gate')===$running,'duplicate scheduled run cannot render or replace receipt');
        $running['started_at']=time()-7300;
        file_put_contents(base_path('site_gate.json'),json_encode($running));
        config(['operations_health.jobs.site_gate.run_limit'=>120,
                'operations_health.jobs.site_gate.max_load'=>8,
                'operations_health.jobs.site_gate.min_available_mib'=>1536]);
        $waits=0; $pressure='recover';
        file_put_contents(base_path('case'),'stress');
        $beforeLimit=ini_get('memory_limit');
        check($cmd->handle()===0,'67 rendered pages across 3 batches, linked page checked across batches');
        $receipt=$monitor->read('site_gate');
        check($receipt['run']!==$owner && $waits===2 && $receipt['metrics']['count']===67 && $receipt['metrics']['total']===67,'overdue owner replaced, CPU and memory wait, full page coverage');
        $monitor->finish('site_gate',$owner,false);
        check($monitor->read('site_gate')===$receipt,'obsolete worker cannot override successful audit');
        check($receipt['status']==='success' && $receipt['metrics']['peak_memory_bytes']>64*1024*1024 && $receipt['metrics']['peak_memory_bytes']<100*1024*1024,'reported PHP peak bounded to one batch');
        $success=$receipt['last_success_at'];
        $waits=0; $pressure='busy';
        config(['operations_health.jobs.site_gate.run_limit'=>1]);
        $caught=false;
        try { $cmd->handle(); } catch (RuntimeException $e) { $caught=str_contains($e->getMessage(),'time budget'); }
        $incomplete=$monitor->read('site_gate');
        check($caught && $waits===12 && $incomplete['status']==='failed' && $incomplete['last_success_at']===$success && $incomplete['metrics']['count']===0,'sustained pressure fails closed within budget');
        $waits=0; $pressure='';
        config(['operations_health.jobs.site_gate.run_limit'=>120]);
        file_put_contents(base_path('case'),'public-prefix');
        $cmd->lines=[];
        check($cmd->handle()===1 && str_contains(implode("\n",$cmd->lines),'/fr/accounting'),'private route exclusions preserve a public lookalike');
        file_put_contents(base_path('case'),'errors');
        $cmd->lines=[];
        check($cmd->handle()===1,'invalid site remains blocked');
        $report=implode("\n",$cmd->lines);
        foreach (['RG-SITEMAP-03','RG-SITEMAP-04','RG-META-UNIQ-13','RG-ALT-14'] as $rule) check(substr_count($report,$rule)===1,$rule.' preserved exactly once');
        check(str_contains($report,'/extra (از /p1)'),'first inbound source preserved');
        $cmd->options=['limit'=>67]; $cmd->lines=[];
        check($cmd->handle()===1 && explode('site:gate peak memory:',implode("\n",$cmd->lines))[0]===explode('site:gate peak memory:',$report)[0],'same diagnostics for local and isolated scans');
        foreach (['oom','truncated'] as $case) {
            file_put_contents(base_path('case'),$case);
            $cmd->options=['scheduled'=>true];
            $caught=false;
            try { $cmd->handle(); } catch (RuntimeException $e) { $caught=true; }
            $receipt=$monitor->read('site_gate');
            check($receipt['metrics']['count']===32 && $receipt['metrics']['total']===67,'partial page coverage preserved for '.$case);
            check($caught && $receipt['status']==='failed' && $receipt['finished_at']!==null && $receipt['last_success_at']===$success,$case.' child finalizes failed receipt and preserves last success');
            check(config('pagecache.enabled')===true && ini_get('memory_limit')===$beforeLimit,'parent cache and memory restored after '.$case);
        }
        file_put_contents(base_path('case'),'parent-oom');
        $before=$monitor->read('site_gate');
        $crash=new \Symfony\Component\Process\Process([PHP_BINARY,__FILE__,'--test-parent-oom'],$dir);
        $exit=$crash->run();
        $receipt=$monitor->read('site_gate');
        check($exit!==0 && $receipt['run']!==$before['run'] && $receipt['status']==='failed'
           && $receipt['last_success_at']===$success,'fatal parent allocation during sitemap finalizes failed receipt');
    } finally {
        foreach (glob($dir.'/*') as $file) unlink($file);
        rmdir($dir);
    }
}
