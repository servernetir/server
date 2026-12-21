<?php
namespace App\Services\Radar;

final class Pulse
{
    const FIELDS='restoreAt restoreDisks osat at cpu cores load ram mb io rx tx root free t0 t1 max0 max1 crit0 crit1 throttle busy0 busy1 w0 w1 fan1 fan2 fan3 fan4 fan5 fan6 fan7 fans ps1 ps2 psu inlet bmc1 bmc2 disk0 disk1 disk2 disk3 disk4 disk5 disk6 disk7 disk8 raid vault vaultfree lvm lvmfree pool poolfree zused zok jobs snap archives backup verified testat loss ping apt index';
    public static function valid(string $raw,string $node,string $sig,string $pub,int $now):?array
    {
        if(!in_array($node,['iran','relay'],true)||strlen($raw)>40000||!preg_match('/^[a-f0-9]{128}$/D',$sig)||!preg_match('/^[a-f0-9]{64}$/D',$pub)
          ||!sodium_crypto_sign_verify_detached(hex2bin($sig),"servernet-pulse-v2\n".$node."\n".$raw,hex2bin($pub)))return null;
        $a=json_decode($raw,true,5);
        if(!is_array($a)||!is_int($a['at']??null)||$a['at']<$now-125||$a['at']>$now+25)return null;
        foreach($a as $k=>$v){
            if($k==='packages'||($node==='iran'&&$k==='services')){
                if(!is_array($v)||!array_is_list($v)||count($v)>250)return null;
                foreach($v as $entry){
                    if(!is_array($entry)||!array_is_list($entry)||count($entry)!==3)return null;
                    foreach($entry as $i=>$field){
                        if($k==='services'&&$i===0){
                            if(!is_int($field)||$field<100||$field>99999999)return null;
                        }elseif(!is_string($field)||!preg_match('/^[a-zA-Z0-9._+:~-]{1,95}$/D',$field))return null;
                    }
                }
                continue;
            }
            if($k==='os' && $node==='iran'){
                if(!is_array($v)||count($v)>100)return null;
                foreach($v as $id=>$release)if(!is_int($id)||$id<100||!is_string($release)||!preg_match('~^[a-zA-Z0-9._+() /\\~-]{1,72}$~D',$release))return null;
                continue;
            }
            if($k==='kernel'){if(!is_string($v)||!preg_match('/^[a-zA-Z0-9.+_~-]{1,70}$/D',$v))return null;continue;}
            if($k==='guests' && $node==='iran'){
                if(!is_array($v)||!array_is_list($v)||count($v)>300)return null;
                foreach($v as $r){
                    if(!is_array($r)||!array_is_list($r)||count($r)!==10)return null;
                    foreach($r as $i=>$n)if(!is_int($n)||$n<0||$n>(in_array($i,[1,2,3])?1:10000000000))return null;
                }
                continue;
            }
            if(!in_array($k,explode(' ',self::FIELDS),true)||!is_int($v)||$v<0||$v>10000000000)return null;
        }
        return $a;
    }
    public static function ingest($request,$dir,$node){
        abort_unless(in_array($node,['iran','relay'],true),400);
        $path=$dir.'/'.($node==='iran'?'observer':'relay').'.pub';
        abort_unless(is_file($path)&&!is_link($path),404);
        $a=self::valid($request->getContent(),$node,(string)$request->header('X-Radar-Signature'),trim(file_get_contents($path)),time());
        abort_unless($a,403);
        $file=$dir.'/node-'.$node.'.json';
        $lock=fopen($dir.'/'.$node.'.lock','c+');
        abort_unless($lock&&flock($lock,LOCK_EX),503);
        try{
            abort_unless((Ledger::read($file)['at']??0)<$a['at'],409);
            Ledger::write($file,$a);
        }finally{fclose($lock);}
        return response()->noContent();
    }
    public static function read($f){
        try{return Ledger::read(Ledger::dir().'/'.$f.'.json');}catch(\Throwable){return [];}
    }
    public static function live($a,$ttl=210){
        $age=time()-($a['at']??0);
        return $age>=-30&&$age<=$ttl;
    }
    public static function local(){
        $cpu=static function(){
            $s=file_get_contents('/proc/stat');
            $m=array_map('intval',array_slice(preg_split('/\s+/',strtok($s,"\n")),1,8));
            $out=[array_sum($m),$m[3]+$m[4],substr_count($s,"\ncpu"),0,0,0];
            foreach(file('/proc/diskstats') as $row){
                $a=preg_split('/\s+/',trim($row));
                if(preg_match('/^(sd|vd)[a-z]$/',$a[2]))$out[3]+=$a[3]+$a[7];
            }
            foreach(file('/proc/net/dev') as $row)if(str_contains($row,'eth0:')){
                $a=preg_split('/\s+/',trim(explode(':',$row)[1]));$out[4]=(int)$a[0];$out[5]=(int)$a[8];
            }
            return $out;
        };
        $t=microtime(true);$a=$cpu();usleep(600000);$b=$cpu();$dt=microtime(true)-$t;
        preg_match('/MemTotal:\s+(\d+).*MemAvailable:\s+(\d+)/s',file_get_contents('/proc/meminfo'),$m);
        $disk=disk_total_space(base_path());$free=disk_free_space(base_path());
        return ['at'=>time(),'cpu'=>round(100*(1-($b[1]-$a[1])/max(1,$b[0]-$a[0]))),'cores'=>$b[2],
            'ram'=>round(100*(1-$m[2]/$m[1])),'mb'=>intdiv((int)$m[1],1024),'load'=>round(sys_getloadavg()[0]*100),
            'io'=>round(($b[3]-$a[3])/$dt),'rx'=>round(($b[4]-$a[4])*.008/$dt),'tx'=>round(($b[5]-$a[5])*.008/$dt),
            'root'=>round(100*(1-$free/$disk)),'free'=>round($free/1048576),'kernel'=>php_uname('r')];
    }
    public static function record($nodes){
        $dir=Ledger::dir();$path=$dir.'/series-'.gmdate('Ymd').'.json';
        $points=Ledger::read($path);
        foreach($nodes as $key=>$a){
            if(!self::live($a))continue;
            $points[$key][intdiv($a['at'],60)]=array_intersect_key($a,array_flip(explode(' ','cpu ram io rx tx load t0 t1 pool lvm root loss ping')));
        }
        Ledger::write($path,$points);
        foreach(glob($dir.'/series-????????.json') as $p)if(filemtime($p)<time()-32*86400&&!is_link($p))unlink($p);
    }
    public static function history($days){
        $now=time();$start=$now-$days*86400;$res=[];$step=[1=>600,7=>3600,30=>14400][$days]??600;
        for($d=$days;$d>=0;$d--){
            foreach(self::read('series-'.gmdate('Ymd',$now-86400*$d)) as $node=>$points){
                foreach($points as $minute=>$values){
                    if($minute*60<$start)continue;
                    $bucket=intdiv($minute*60,$step)*$step;
                    foreach($values as $k=>$v){
                        $r=&$res[$node][$bucket][$k];
                        if(!isset($r))$r=[0,0,$v];
                        $r[0]+=$v;$r[1]++;$r[2]=max($v,$r[2]);unset($r);
                    }
                }
            }
        }
        $out=[];
        foreach($res as $n=>$series)foreach($series as $t=>$values){
            $p=['at'=>$t];
            foreach($values as $k=>[$sum,$count,$max])$p[$k]=in_array($k,['t0','t1','loss'])?$max:round($sum/$count,2);
            $out[$n][]=$p;
        }
        return $out;
    }
    public static function panel($days){
        $nodes=[];
        foreach(['iran','core','relay'] as $k){
            $a=self::read('node-'.$k);
            if(self::live($a))$nodes[$k]=$a;
        }
        $clients=self::read('clients');
        if(!empty($clients['items'])){
            $services=\App\Models\Service::where('status','active')->whereIn('id',array_column($clients['items'],'id'))->pluck('domain','id');
            foreach($clients['items'] as &$item){
                if(in_array($item['type'],['whm','plesk'])&&isset($services[$item['id']]))$item['domain']=$services[$item['id']];
                if(isset($item['at'])&&time()-$item['at']>1200)$item['result']='unknown';
                if(isset($item['domainKey'])&&$item['domainKey']!==hash('sha256',strtolower(trim($item['domain']??'')))){
                    $item['result']='unknown';unset($item['days'],$item['http'],$item['ms'],$item['at']);
                }
                unset($item['domainKey']);
            }
            unset($item);
        }
        return ['nodes'=>$nodes,'clients'=>self::live($clients,1200)?$clients:null,'series'=>self::history($days),'days'=>$days,'analysis'=>self::read('analysis')];
    }
    public static function tick(){
        $rows=[];$now=time();
        $add=function($key,$name,$state,$msg,$hint,$stamp,$group='hardware',$ttl=210)use(&$rows){
            $rows[]=['id'=>'pulse_'.$key,'group'=>$group,'name'=>$name,'state'=>$state,'metric'=>$msg,'hint'=>$hint,'ttl'=>$ttl,'at'=>$stamp,'alert'=>true];
        };
        try{Ledger::write(Ledger::dir().'/node-core.json',self::local());}catch(\Throwable){}
        $nodes=[];
        foreach(['iran'=>'پراکس‌ماکس ایران','core'=>'میزبان برنامه آلمان','relay'=>'رله آلمان'] as $k=>$label){
            $a=self::read('node-'.$k);$live=self::live($a);$t=$live?$a['at']:$now;
            $add($k,$label,!$live||!isset($a['cpu'],$a['ram'])?'unknown':(max($a['cpu'],$a['ram'],$a['root']??0)>=93?'warn':'ok'),$live&&isset($a['cpu'],$a['ram'])?'CPU '.$a['cpu'].'% · RAM '.$a['ram'].'%':'نمونه ناقص یا قدیمی','هشدار با عبور پردازنده، حافظه یا پارتیشن ریشه از ۹۳٪',$t);
            if($live)$nodes[$k]=$a;
        }
        self::record($nodes);
        $a=$nodes['iran']??[];$t=$a['at']??$now;
        $hot=max($a['t1']??0,$a['t0']??0);
        $gap=abs(($a['t1']??0)-($a['t0']??0));
        $add('heat','دمای پردازنده‌های ایران',!isset($a['t0'],$a['t1'])?'unknown':($hot>=min($a['crit1']??100,$a['crit0']??100)?'down':($hot>=min($a['max0']??90,$a['max1']??90)||$gap>=20?'warn':'ok')),isset($a['t0'],$a['t1'])?$a['t0'].' و '.$a['t1'].' °C · اختلاف '.$gap.' درجه':'حسگر نامشخص','دمای پکیج دو سوکت. اختلاف حداقل ۲۰ درجه یا رسیدن به آستانه حسگر هشدار می‌دهد. بار، توان و مسیر هوا را مقایسه کن.',$t);
        $add('chassis','فن و پاور ایران',!isset($a['fans'],$a['psu'])?'unknown':($a['fans']&&$a['psu']?'ok':'warn'),isset($a['fans'],$a['psu'])?($a['fans']&&$a['psu']?'افزونگی کامل':'افت افزونگی'):'داده دریافت نشد','وضعیت افزونگی گزارش‌شده توسط کنترلر سرور',$t);
        $disk=array_intersect_key($a,array_flip(array_map(fn($i)=>'disk'.$i,range(0,8))));
        $add('drives','سلامت دیسک‌ها',in_array(0,$disk,true)?'down':(count($disk)===9?'ok':'unknown'),array_sum($disk).' از ۹ دیسک تأیید شد','خودآزمایی کلی SMART برای ۸ دیسک کنترلر و یک SSD. جای آزمون کامل RAID را نمی‌گیرد.',$t);
        $add('space','فضای تخصیص‌یافتهٔ ایران',!isset($a['lvm'],$a['pool'])?'unknown':(max($a['pool'],$a['lvm'])>=9500?'down':(max($a['pool'],$a['lvm'])>=8500?'warn':'ok')),isset($a['pool'],$a['lvm'])?'ZFS '.($a['pool']/100).'% · LVM '.($a['lvm']/100).'%':'نامشخص','مصرف فضای قابل تخصیص در Proxmox شامل رزروهاست.',$t,'hardware');
        $add('backup','آرشیو محلی ایران',!isset($a['archives'])?'unknown':(($a['verified']??null)===0?'down':(empty($a['jobs'])||$now-($a['backup']??0)>172800?'warn':'ok')),isset($a['archives'])?$a['archives'].' آرشیو · '.$a['jobs'].' زمان‌بندی فعال':'داده کافی نیست','منبع محلی vzdump بررسی می‌شود. اسنپ‌شات جداگانه است و جای بکاپ مستقل را نمی‌گیرد.',$t,'backups');
        $c=self::read('clients');$valid=self::live($c,1200);
        $coverage=$valid?count(array_filter($c['items'],fn($r)=>in_array($r['type'],['whm','plesk'])&&$r['result']!=='unknown')):0;
        $add('sites','سلامت وب مشتریان',!$valid?'unknown':($c['faults']?'warn':($coverage<$c['sites']?'unknown':'ok')),$valid?$c['faults'].' مورد نیازمند بررسی از '.$c['sites'].' هاست':'در انتظار بررسی','DNS و TLS و پاسخ دامنه اصلی از آلمان. تغییر مسیر فقط در گام اول ثبت می‌شود.',$valid?$c['at']:$now,'clients',1200);
        return $rows;
    }
}
