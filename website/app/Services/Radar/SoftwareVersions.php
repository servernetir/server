<?php

namespace App\Services\Radar;

use App\Models\CloudImage;
use App\Models\Server;
use App\Services\Cloud\SaladOllamaImage;
use App\Services\Provisioning\WhmClient;
use App\Services\Provisioning\PleskClient;
use Composer\InstalledVersions;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;
use Throwable;

/**
 * Read-only inventory for the owner. Internet requests contain only public product names and
 * release branches. Upstream metadata is never interpreted as an installation instruction.
 */
final class SoftwareVersions
{
    private array $rows=[];
    public const FIRST=['runtime'=>'runtime_cli','distribution'=>'distribution_n8n','panels'=>'panels_site','windows'=>'windows_coverage'];

    public function collect(string $group): array
    {
        $this->rows=[];
        match($group) {
            'runtime'=>$this->runtime(),
            'distribution'=>$this->distribution(),
            'panels'=>$this->panels(),
            'windows'=>$this->windows(),
            default=>throw new \InvalidArgumentException('Unknown software group'),
        };
        return $this->rows;
    }

    private function add(string $id,string $name,string $state,string $metric,string $hint,?string $installed=null,?string $target=null,bool $alert=true): void
    {
        $this->rows[$id]=ReleasePolicy::item($id,$name,$state,$metric,$hint,$installed,$target,$alert);
    }

    private function release(string $id,string $label,?string $installed,?string $target,string $hint,int $lineSize=2): void
    {
        [$state,$metric]=ReleasePolicy::compare($installed,$target,$lineSize);
        $this->add($id,$label,$state,$metric,$hint,$installed,$target);
    }

    /** Fetch a bounded set of fixed HTTPS resources concurrently. All failures are explicit. */
    private function feeds(array $urls): array
    {
        $mh=curl_multi_init(); $hs=[]; $result=[];
        foreach ($urls as $key=>$url) {
            $h=curl_init($url);
            curl_setopt_array($h,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>false,
                CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_TIMEOUT=>7,
                CURLOPT_CONNECTTIMEOUT=>3,CURLOPT_MAXFILESIZE=>4500000,CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS,
                CURLOPT_USERAGENT=>'ServerNetRadar/1.1']);
            curl_multi_add_handle($mh,$h); $hs[$key]=$h;
        }
        do {
            $code=curl_multi_exec($mh,$running);
            if ($running && $code===CURLM_OK && curl_multi_select($mh,0.3)===-1) { usleep(10000); }
        } while ($running && $code===CURLM_OK);
        foreach ($hs as $key=>$h) {
            $body=curl_multi_getcontent($h);
            $result[$key]=[];
            if (curl_errno($h)===0 && curl_getinfo($h,CURLINFO_RESPONSE_CODE)===200 && is_string($body) && strlen($body)<4500000) {
                if ($key==='plesk') {
                    if (preg_match('/Plesk Obsidian (18\.0\.\d{2,4})\b/', strip_tags(substr($body,0,180000)),$match)) {
                        $result[$key]=['version'=>$match[1]];
                    }
                } else {
                    $data=json_decode($body,true,40);
                    if (is_array($data)) { $result[$key]=$data; }
                }
            }
            curl_multi_remove_handle($mh,$h);
        }
        curl_multi_close($mh);
        return $result;
    }

    public function hermesStable(): ?string
    {
        try {
            $file=Ledger::dir().'/hermes-release.json';
            $cache=Ledger::read($file);
            $age=time()-($cache['at']??0);
            if ($age>=0 && $age<(!empty($cache['version'])?21600:900)) {
                return ReleasePolicy::semver($cache['version']??null);
            }
            $data=$this->feeds(['hermes'=>'https://api.github.com/repos/NousResearch/hermes-agent/releases/latest'])['hermes'];
            $version=($data['draft']??true)===false && ($data['prerelease']??true)===false
                ? ReleasePolicy::semver($data['tag_name']??null) : null;
            Ledger::write($file,['at'=>time(),'version'=>$version]);
            return $version;
        } catch (Throwable) { return null; }
    }

    private function cycles(array $feed): array
    {
        $dates=[]; $latest=[];
        foreach ($feed['result']['releases']??[] as $r) {
            if (!is_string($r['name']??null) || !preg_match('/^[0-9.]{1,14}$/D',$r['name'])) { continue; }
            $dates[$r['name']]=$r['eolFrom']??null;
            $latest[$r['name']]=ReleasePolicy::semver($r['latest']['name']??null);
        }
        return [$dates,$latest];
    }

    private function binary(string $path,array $args): ?string
    {
        if (!is_executable($path)) { return null; }
        try {
            $p=new Process([$path,...$args]);$p->setTimeout(2);$p->run();
            return $p->isSuccessful()?ReleasePolicy::semver(trim($p->getOutput())):null;
        } catch (Throwable) {return null;}
    }

    private function runtime(): void
    {
        $urls=[
            'php'=>'https://www.php.net/releases/index.php?json',
            'dates'=>'https://endoflife.date/api/v1/products/php/',
            'node'=>'https://nodejs.org/dist/index.json',
            'db'=>'https://endoflife.date/api/v1/products/mariadb/',
            'framework'=>'https://repo.packagist.org/p2/laravel/framework.json',
            'passport'=>'https://repo.packagist.org/p2/laravel/passport.json',
            'mcp'=>'https://repo.packagist.org/p2/laravel/mcp.json',
        ];
        $bins=[];
        foreach (glob('/opt/cpanel/ea-php[0-9][0-9]/root/usr/bin/php') ?: [] as $path) {
            if (preg_match('~/ea-php([0-9])([0-9])/~',$path,$m)) { $bins[$m[1].'.'.$m[2]]=$path; }
        }
        $line=PHP_MAJOR_VERSION.'.'.PHP_MINOR_VERSION;
        foreach (array_unique([$line,...array_keys($bins)]) as $k) {
            $urls['patch'.$k]='https://www.php.net/releases/index.php?json&version='.$k;
        }
        $d=$this->feeds($urls);
        [$dates]=$this->cycles($d['dates']);
        $supported=$d['php'][PHP_MAJOR_VERSION]['supported_versions']??[];
        $supported=is_array($supported)?array_values(array_filter($supported,fn($s)=>is_string($s) && preg_match('/^\d\.\d{1,2}$/D',$s))):[];
        $patches=[]; $observed=[];
        foreach ($bins as $b=>$path) {
            $v=$this->binary($path,['-n','-r','echo PHP_VERSION;']);
            if ($v && ReleasePolicy::line($v)===$b) { $observed[$b]=$v; }
        }
        foreach (array_unique([$line,...array_keys($bins)]) as $b) {
            $up=ReleasePolicy::semver($d['patch'.$b]['version']??null);
            $patches[$b]=($up && ReleasePolicy::line($up)===$b && in_array($b,$supported,true))?$up:null;
        }
        $this->release('runtime_cli','PHP اجرای زمان‌بند رادار',ReleasePolicy::semver(PHP_VERSION),$patches[$line],
            'نسخهٔ مفسری که این بررسی را اجرا کرده است. شاخهٔ وب‌سایت از WHM جداگانه خوانده می‌شود.');
        foreach ($bins as $b=>$path) {
            $installed=$observed[$b]??null;
            $id='runtime_ea_'.str_replace('.','_',$b);
            $label='PHP '.$b.' روی میزبان برنامه';
            [$support,$description]=ReleasePolicy::support($b,$dates,time());
            [$state,$metric]=ReleasePolicy::compare($installed,$patches[$b]);
            if ($installed && $supported && !in_array($b,$supported,true) && $support==='update') {
                $state='update';$metric='پایان پشتیبانی اصلی';
            } elseif ($state==='ok' && $support!=='ok') {
                $state=$support;$metric=$description;
            }
            $this->add($id,$label,$state,$metric,$description.' · نسخهٔ بستهٔ محلی از باینری EasyApache خوانده شده است. پوشش تجاری جداگانه بررسی شود.',$installed,$patches[$b]);
        }
        $node=$this->binary('/usr/bin/node',['--version']);
        $this->release('runtime_node','Node.js میزبان برنامه',$node,$node?ReleasePolicy::latest(array_column($d['node'],'version'),ReleasePolicy::line($node,1)):null,
            'نسخهٔ شاخهٔ نصب‌شده برای ابزارهای ساخت. ابتدا بستهٔ سازگار با مخزن سیستم‌عامل بررسی شود.');
        foreach (['framework'=>'Laravel','passport'=>'Laravel Passport','mcp'=>'Laravel MCP'] as $name=>$title) {
            $package='laravel/'.$name;
            $v=InstalledVersions::isInstalled($package)?ReleasePolicy::semver(InstalledVersions::getPrettyVersion($package)):null;
            $target=$v?ReleasePolicy::latest(array_column($d[$name]['packages'][$package]??[],'version'),ReleasePolicy::line($v,1)):null;
            $this->release('runtime_'.$name,$title,$v,$target,'نسخهٔ بارگذاری‌شده روی سرور با آخرین انتشار پایدار همان نسخهٔ اصلی مقایسه شده است. سازگاری همهٔ وابستگی‌ها باید در محیط آزمایش بررسی شود.');
        }
        try { $db=DB::connection()->getPdo()->getAttribute(\PDO::ATTR_SERVER_VERSION); } catch (Throwable) { $db=''; }
        $v=preg_match('/(?:^|[- ])(\d+\.\d+\.\d+)-MariaDB/i',(string)$db,$m)?$m[1]:null;
        [$dbDates,$dbLatest]=$this->cycles($d['db']); $b=$v?ReleasePolicy::line($v):'';
        [$support,$description]=ReleasePolicy::support($b,$dbDates,time());
        $target=$dbLatest[$b]??null;
        [$state,$msg]=ReleasePolicy::compare($v,$target);
        if ($support==='update' || $state==='ok' && $support!=='ok') { $state=$support; $msg=$description; }
        $this->add('runtime_db','MariaDB برنامه',$state,$msg,$description.' · پیش از ارتقا سازگاری با cPanel و بازگردانی نسخهٔ پشتیبان آزموده شود.',$v,$target);
    }

    private function distribution(): void
    {
        $d=$this->feeds([
            'n8n'=>'https://api.github.com/repos/n8n-io/n8n/releases/latest',
            'npm'=>'https://registry.npmjs.org/-/package/n8n/dist-tags',
            'stable'=>'https://hub.docker.com/v2/namespaces/n8nio/repositories/n8n/tags/stable',
            'ollama'=>'https://api.github.com/repos/ollama/ollama/releases/latest',
            'storage'=>'https://storage.servernet.cloud/status.php',
            'nextcloud'=>'https://endoflife.date/api/v1/products/nextcloud/',
            'nextrelease'=>'https://api.github.com/repos/nextcloud/server/releases/latest'
        ]);
        $pin=ReleasePolicy::semver(config('managed_n8n.version'));
        $same=$pin?ReleasePolicy::semver($d['npm']['release-v'.ReleasePolicy::line($pin,1)]??null):null;
        if ($same && ReleasePolicy::line($pin,1)!==ReleasePolicy::line($same,1)) { $same=null; }
        $upstream=preg_match('/^n8n@(\d+\.\d+\.\d+)$/D',(string)($d['n8n']['tag_name']??''),$m)?ReleasePolicy::semver($m[1]):null;
        $lookups=[];
        foreach (array_unique(array_filter([$same,$upstream])) as $tag) {
            $lookups[$tag]='https://hub.docker.com/v2/namespaces/n8nio/repositories/n8n/tags/'.$tag;
        }
        $images=$lookups?$this->feeds($lookups):[];
        $same=ReleasePolicy::confirmedImage($same,$images[$same]??[])?$same:null;
        $digest=$d['stable']['digest']??null;
        $upstream=is_string($digest) && ReleasePolicy::confirmedImage($upstream,$images[$upstream]??[],$digest)?$upstream:null;
        $this->release('distribution_n8n','n8n تحویل جدید',$pin,$same,
            'نسخهٔ تنظیم شده در قالب تحویل با شاخهٔ هم‌نسل npm و وجود تصویر لینوکس مقایسه می‌شود. نصب روی سرویس‌های قبلی جداگانه بررسی می‌شود.');
        $this->release('distribution_n8n_stable','n8n کانال پایدار Docker',$pin,$upstream,
            'نسخهٔ اعلامی GitHub و شناسهٔ محتوای تصویر stable باید یکسان باشند. ارتقای شاخه به آزمون گردش‌کارها، ثبت مالک و پایگاه داده نیاز دارد.');
        try { $ollama=ReleasePolicy::semver(app(SaladOllamaImage::class)->tag()); } catch (Throwable) { $ollama=null; }
        $this->release('distribution_ollama','Ollama تحویل GPU',$ollama,ReleasePolicy::semver($d['ollama']['tag_name']??null),
            'نسخهٔ مؤثر تحویل جدید با انتشار رسمی مقایسه می‌شود. انتخاب تصویر اختصاصی مشتری حفظ می‌شود.');
        $raw=$d['storage']['version']??'';
        $current=is_string($raw)&&preg_match('/^(\d+\.\d+\.\d+)(?:\.\d+)?$/D',$raw,$m)?ReleasePolicy::semver($m[1]):null;
        [$dates,$releases]=$this->cycles($d['nextcloud']); $branch=$current?ReleasePolicy::line($current,1):'';
        [$support,$end]=ReleasePolicy::support($branch,$dates,time());
        $target=$releases[$branch]??null;
        [$state,$metric]=ReleasePolicy::compare($current,$target);
        if ($support==='update'||$state==='ok' && $support!=='ok') { $state=$support; $metric=$end; }
        $latest=ReleasePolicy::semver($d['nextrelease']['tag_name']??null);
        $this->add('distribution_storage','Nextcloud فضای ابری',$state,$metric,
            $end.' · '.($latest?'جدیدترین انتشار '.$latest.' است. ':'').'ابتدا آخرین وصلهٔ شاخهٔ فعلی و سپس هر نسخهٔ اصلی به ترتیب، با آزمون بازیابی و افزونه‌ها بررسی شود.',$current,$target);
        $v=(string)config('community.release_version');
        $this->add('distribution_community','قالب ارتباط تیمی','unknown','تطبیق نسخه لازم است',
            'شناسهٔ تنظیم‌شدهٔ قالب قابل مشاهده است. نسخهٔ در حال اجرا و مرجع به‌روزرسانی آن باید جداگانه تأیید شوند.',
            preg_match('/^\d{4}\.\d{4}\.\d{6}$/D',$v)?$v:null,null,false);
        try {
            $stats=CloudImage::usable()->select(['kind','version'])->get()->groupBy('kind');
            foreach (['app'=>'برنامه‌های آماده','os'=>'سیستم‌عامل‌های آماده'] as $type=>$name) {
                $entries=$stats->get($type,collect());
                $missing=$entries->filter(fn($r)=>!preg_match('/\d/',(string)$r->version))->count();
                $total=$entries->count();
                $this->add('distribution_catalog_'.$type,$name,'unknown',$total.' ردیف · '.$missing.' بدون نسخهٔ مشخص',
                    'هر ردیف به یک تصویر یا ارائه‌دهنده مربوط است. فعال بودن در کاتالوگ به تنهایی فروش یا نسخهٔ نصب شده را ثابت نمی‌کند. بررسی چرخهٔ پشتیبانی برای هر تصویر لازم است.',null,null,false);
            }
        } catch (Throwable) {
            $this->add('distribution_catalog_app','فهرست تصاویر','unknown','فهرست دریافت نشد','دسترسی به کاتالوگ کنترل شود.');
        }
    }

    private function windows(): void
    {
        $servers=Server::query()->where('type','plesk')->where('status','active')->orderBy('id')->limit(12)->get();
        $items=[]; $count=0;
        $urls=[
            'php'=>'https://endoflife.date/api/v1/products/php/',
            'db'=>'https://endoflife.date/api/v1/products/mariadb/',
            'admin'=>'https://www.phpmyadmin.net/home_page/version.json',
            'net'=>'https://builds.dotnet.microsoft.com/dotnet/release-metadata/releases-index.json',
        ];
        foreach ($servers as $s) {
            try {
                if (!$s->verify_tls) { continue; }
                $data=(new PleskClient($s))->call('<packet><server><get><components/></get></server></packet>');
                if (!$data['ok']) { continue; }
                $list=ReleasePolicy::windows(data_get($data,'data.server.get.result.components.component',[]));
                if (!$list) { continue; }
                $count++;
                foreach ($list as $family=>$entries) {
                    foreach ($entries as $key=>$v) {
                        $b=ReleasePolicy::line($v);
                        if ($family==='php') { $urls['patch'.$b]='https://www.php.net/releases/index.php?json&version='.$b; }
                        $items[]=['windows_'.$s->id.'_'.$key,$family,$v,$b,$servers->count()>1?' · پنل '.(int)$s->id:''];
                    }
                }
            } catch (Throwable) { continue; }
        }
        $this->add('windows_coverage','نسخهٔ انتخابی سایت‌های Plesk','unknown',$count.' پنل با فهرست اجزا · نسخهٔ سایت‌ها نامشخص',
            'اجزای نصب‌شدهٔ پنل شناسایی می‌شوند. تعیین مفسر فعال هر دامنه به بررسی مستقل نیاز دارد.',null,null,$count!==$servers->count());
        if (!$items) { return; }
        $d=$this->feeds($urls);
        [$ends['php']]=$this->cycles($d['php']);
        [$ends['db'],$latest['db']]=$this->cycles($d['db']);
        foreach ($d['net']['releases-index']??[] as $c) {
            $line=$c['channel-version']??'';
            if (!is_string($line)||!preg_match('/^\d{1,2}\.\d{1,2}$/D',$line)) { continue; }
            $ends['net'][$line]=$c['eol-date']??null;
            $latest['net'][$line]=ReleasePolicy::semver($c['latest-runtime']??null);
        }
        foreach ($items as [$id,$family,$v,$b,$suffix]) {
            $label=match($family){'php'=>'PHP '.$b,'net'=>'.NET '.$b,'db'=>'MariaDB '.$b,'admin'=>'phpMyAdmin'};
            $target=match($family){
                'php'=>ReleasePolicy::semver($d['patch'.$b]['version']??null),
                'admin'=>ReleasePolicy::semver($d['admin']['version']??null),
                default=>$latest[$family][$b]??null,
            };
            if ($family!=='admin' && $target && ReleasePolicy::line($target)!==$b) { $target=null; }
            [$status,$message]=ReleasePolicy::compare($v,$target);
            $description='';
            if ($family!=='admin') {
                [$support,$description]=ReleasePolicy::support($b,$ends[$family]??[],time());
                if ($support==='update' || $status==='ok' && $support!=='ok') {
                    $status=$support; $message=$description;
                }
                $description.=' · ';
            }
            $this->add($id,$label.' روی Plesk'.$suffix,$status,$message,$description.
                'نسخهٔ جزء نصب‌شده از خود پنل خوانده می‌شود. در دسترس بودن نسخه در Plesk و سازگاری سایت‌ها پیش از تغییر بررسی شود.',$v,$target);
        }
    }

    private function panels(): void
    {
        $sources=$this->feeds(['dates'=>'https://endoflife.date/api/v1/products/php/',
            'php'=>'https://www.php.net/releases/index.php?json','plesk'=>'https://docs.plesk.com/en/release-notes/']);
        [$dates]=$this->cycles($sources['dates']);
        $branches=$sources['php'][8]['supported_versions']??[];
        $servers=Server::query()->whereIn('type',['whm','plesk'])->where('status','active')->orderBy('id')->limit(12)->get();
        $own=[];
        foreach ($servers as $s) {
            $region=match($s->country){'DE'=>'آلمان','IR'=>'ایران',default=>'شمارهٔ '.(int)$s->id};
            $id='panels_'.$s->id;
            try {
                if (!$s->verify_tls) { throw new \RuntimeException(); }
                if ($s->type==='plesk') {
                    $r=(new PleskClient($s))->call('<packet><server><get><stat/></get></server></packet>');
                    $v=$r['ok']?ReleasePolicy::semver(data_get($r,'data.server.get.result.stat.version.plesk_version')):null;
                    $this->release($id,'Plesk '.$region,$v,ReleasePolicy::semver($sources['plesk']['version']??null),
                        'آخرین انتشار عمومی پنل با نسخهٔ نصب‌شده مقایسه شده است. عرضه در کانال همان سرور پیش از ارتقا باید تأیید شود.');
                    continue;
                }
                $w=new WhmClient($s);
                $default=$w->call('php_get_system_default_version');
                $sites=$w->call('php_get_vhost_versions');
                $installed=$w->call('php_get_installed_versions');
                if (!$sites['ok']||!is_array($sites['data']['versions']??null)) { throw new \RuntimeException(); }
                $inv=ReleasePolicy::inventory($sites['data']['versions']);
                if ($s->country==='DE') { $own=array_replace($own,$inv['own']); }
                $line=$default['ok']?ReleasePolicy::phpLine($default['data']['version']??null):null;
                $installedLines=$installed['ok']?array_filter(array_map([ReleasePolicy::class,'phpLine'],$installed['data']['versions']??[])):[];
                [$state,$metric]=ReleasePolicy::support($line??'',$dates,time());
                if (!$branches || !$line || !in_array($line,$installedLines,true) || (($state==='update')===in_array($line,$branches,true))) {
                    $state='unknown'; $metric='مغایرت یا نبود دادهٔ نسخه';
                }
                $this->add($id,'PHP پیش‌فرض هاست '.$region,$state,$metric,
                    'تعداد دامنه‌های فعال وابسته به پیش‌فرض '.$inv['inherited'].' است. '.$inv['suspended'].' مورد تعلیق‌شده و '.$inv['unknown'].' مورد نامشخص از شمارش فعال کنار گذاشته شد. نسخه‌های نصب شده '.implode('، ',$installedLines),$line);
                $this->rows[$id]['inventory']=['active'=>array_sum($inv['sites']),'inherited'=>$inv['inherited'],'unknown'=>$inv['unknown']];
                $lines=array_unique([...array_keys($inv['sites']),...$installedLines]);
                sort($lines,SORT_NATURAL);
                foreach ($lines as $k) {
                    [$level,$support]=ReleasePolicy::support((string)$k,$dates,time());
                    $count=$inv['sites'][$k]??0;
                    if (!$branches || !in_array($k,$installedLines,true) || (($level==='update')===in_array($k,$branches,true))) {
                        $level='unknown';$support='تطبیق داده‌های نسخه لازم است';
                    }
                    $this->add($id.'_'.str_replace('.','_',$k),'PHP '.$k.' هاست '.$region,$level,
                        $count.' دامنهٔ فعال · '.$support,
                        'این سطر چرخهٔ پشتیبانی شاخه را نشان می‌دهد. شمارش بر اساس دامنه‌های غیرتعلیقی WHM است و معادل تعداد مشتری نیست. نسخهٔ دقیق وصله و پشتیبانی تجاری در این استعلام مشخص نمی‌شود.',(string)$k,null,$count>0);
                    $this->rows[$id.'_'.str_replace('.','_',$k)]['domains']=$count;
                }
            } catch (Throwable) {
                $this->add($id,'نسخهٔ هاست '.$region,'unknown','استعلام ناموفق','دسترسی مدیریتی و اعتبار TLS باید بررسی شود.');
            }
        }
        foreach (['servernet.cloud'=>'سایت','console.servernet.cloud'=>'کنسول'] as $host=>$name) {
            $b=$own[$host]??null;
            [$level,$msg]=ReleasePolicy::support($b??'',$dates,time());
            if (!$branches || !$b || (($level==='update')===in_array($b,$branches,true))) { $level='unknown'; $msg='تطبیق داده‌های نسخه لازم است'; }
            $this->add('panels_'.($host==='servernet.cloud'?'site':'console'),'PHP '.$name.' سرورنت',$level,$msg,
                'شاخهٔ تنظیم‌شده برای همین دامنه در WHM است. وصلهٔ باینری روی میزبان به‌صورت جداگانه گزارش می‌شود.',$b);
        }
    }
}
