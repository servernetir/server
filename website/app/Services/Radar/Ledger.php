<?php

namespace App\Services\Radar;

/** No contact information, raw HTTP responses or customer data in persisted snapshots. */
final class Ledger
{
    public const STATES = ['ok','warn','down','update','unknown'];

    public static function fresh(array $row, int $now): bool
    {
        $age = $now - ($row['at'] ?? 0);
        return $age >= -30 && $age <= ($row['ttl'] ?? 0);
    }

    /** Retain the last value when a channel goes silent, but never classify it as current. */
    public static function project(array $store, int $now): array
    {
        $rows = [];
        foreach ($store['rows'] ?? [] as $id => $r) {
            if (!self::fresh($r,$now)) {
                $r['metric'] = 'دادهٔ تازه دریافت نشد';
                $r['state'] = 'unknown';
                if (($r['group']??null)==='versions') {
                    unset($r['inventory'],$r['domains'],$r['installed'],$r['target']);
                    $r['hint']='برای این بررسی نسخهٔ قابل اتکایی در دسترس نیست.';
                }
            }
            $r['pending'] = ($store['track'][$id]['count'] ?? 0) === 1
                && ($store['track'][$id]['stable'] ?? 'unknown') !== $r['state'];
            $rows[] = $r;
        }
        if(function_exists('storage_path')){
            try{
                $dir=self::dir();
                $d=self::read($dir.'/maintenance.json');
                $rows=self::lifecycle($rows,$d['items']??[],self::read($dir.'/bale-upgrade-results.json'),$now);
            }catch(\Throwable){/* Keep telemetry readable during receipt outages. */}
        }
        $age = $now - ($store['at'] ?? 0);
        return ['at'=>$store['at'] ?? null, 'now'=>$now,'stale'=>!$rows || $age < -30 || $age > 185,
            'rows'=>$rows,'events'=>array_slice($store['events'] ?? [],0,60),
            'delivery'=>$store['delivery'] ?? null, 'queued'=>count($store['queue'] ?? [])];
    }

    public static function advance(array $store, array $newRows, int $now): array
    {
        $store += ['rows'=>[], 'track'=>[], 'queue'=>[], 'events'=>[]];
        $store['at'] = $now;
        foreach ($newRows as $r) {
            if (!isset($r['id'],$r['at'],$r['state'],$r['ttl']) || !in_array($r['state'],self::STATES,true)) {
                throw new \UnexpectedValueException('Invalid observation');
            }
            $id = $r['id'];
            if (($store['rows'][$id]['at'] ?? 0) < $r['at'] && $r['at'] <= $now+30) {
                $store['rows'][$id] = $r;
            }
        }
        foreach ($store['rows'] as $id => $r) {
            $fresh = self::fresh($r,$now);
            $state = $fresh ? $r['state'] : 'unknown';
            $sample = $fresh ? $r['at'] : $now;
            $track = $store['track'][$id] ?? ['stable'=>null, 'last'=>0,'candidate'=>null,'count'=>0,'since'=>$now];
            // Replaying the same measurement cannot confirm an outage or recovery.
            if ($sample <= $track['last']) { continue; }
            $gap = ($sample - $track['last']) > $r['ttl'];
            $track['last'] = $sample;
            if ($track['candidate'] !== $state || $gap) {
                $track['candidate'] = $state;
                $track['count'] = 0;
            }
            $track['count']++;
            $was = $track['stable'];
            $required = match (true) {
                $state === 'ok' && $was === null, $r['ttl'] > 600, $state === 'update' => 1,
                $state === 'unknown', $state === 'warn' => 3,
                default => 2,
            };
            $version = $fresh && ($r['group']??null)==='versions' && in_array($state,['warn','update'],true)
                ? implode('|',[$r['installed']??'',$r['target']??'',(int)$r['alert']]) : null;
            $changed = $version!==null && $state===$was && ($track['version']??null)!==$version;
            if (($state !== $was || $changed) && $track['count'] >= $required) {
                $duration = max(0,$now - $track['since']);
                $track['since'] = $now;
                $track['stable'] = $state;
                $track['version'] = $version;
                $event = ['id'=>$id, 'name'=>$r['name'],'state'=>$state,'at'=>$now,
                    'metric'=>$fresh ? $r['metric'] : 'پایش تازه دریافت نشد','previous'=>$was,
                    'duration'=>$state==='ok' && $was !== null ? $duration : null];
                if ($fresh && !empty($r['installed'])) {
                    $event['metric'].=' · '.$r['installed'];
                    if (!empty($r['target']) && $r['target']!==$r['installed']) { $event['metric'].=' به '.$r['target']; }
                }
                if ($was !== null || $state !== 'ok') {
                    array_unshift($store['events'],$event);
                    $store['events'] = array_slice($store['events'],0,100);
                    if (!$r['alert']) {
                        unset($store['queue'][$id]);
                    } else {
                        // Only the latest confirmed state is useful after a delivery outage.
                        if ($state === 'ok' && isset($store['queue'][$id]) && !isset($track['lastSent'])) {
                            unset($store['queue'][$id]);
                        } else {
                            $store['queue'][$id] = $event;
                        }
                    }
                }
            }
            $store['track'][$id] = $track;
        }
        return $store;
    }

    public static function message(array $events, int $now): string
    {
        $status = ['down'=>'🔴 اختلال','warn'=>'🟠 هشدار','ok'=>'🟢 بازیابی','unknown'=>'⚪ پایش نامشخص','update'=>'🔵 به‌روزرسانی'];
        $lines = ['رادار سرورنت'];
        $priority = ['down'=>0,'ok'=>1,'warn'=>2,'unknown'=>3,'update'=>4];
        usort($events,static fn($a,$b)=>$priority[$a['state']] <=> $priority[$b['state']]);
        foreach (array_slice($events,0,9) as $e) {
            $line = $status[$e['state']].' · '.$e['name']."\n".$e['metric'];
            if ($e['state'] === 'ok' && isset($e['duration'])) {
                $line .= ' · پس از '.max(1,(int)ceil($e['duration']/60)).' دقیقه';
            }
            $lines[] = $line;
        }
        if (count($events)>9) { $lines[] = 'و '.(count($events)-9).' مورد دیگر در پنل'; }
        $lines[] = (new \DateTimeImmutable('@'.$now))->setTimezone(new \DateTimeZone('Asia/Tehran'))->format('Y-m-d H:i').' تهران';
        $lines[] = 'https://console.servernet.cloud/admin/radar';
        return implode("\n\n",$lines);
    }

    public static function delivery(array $store, bool $sent, int $now): array
    {
        $tries = $sent ? 0 : min(6,1+($store['delivery']['tries'] ?? 0));
        $store['delivery'] = ['ok'=>$sent, 'at'=>$now,'tries'=>$tries,
            'retryAt'=>$sent ? 0 : $now+min(600,60*2**($tries-1))];
        if ($sent) {
            foreach ($store['queue'] as $id=>$e) {
                if ($e['state'] === 'ok') { unset($store['track'][$id]['lastSent']); }
                else { $store['track'][$id]['lastSent'] = $now; }
            }
            $store['queue'] = [];
        }
        return $store;
    }

    private const HOLD_REASONS=[
 'hermes_pending'=>'نسخهٔ مقصد روی دیسک نصب شده، اما فرایند فعال هنوز نسخهٔ مبدأ است. آزمون بازگشت و فعال‌سازی باقی مانده است.',
 'hermes_rollback'=>'اجرای نسخهٔ پیشین با کپی دادهٔ مهاجرت‌یافته تأیید نشد.',
 'gateway_busy'=>'درگاه هرمس کار فعال دارد و تعویض فرایند به تعویق افتاد.',
 'nc_database'=>'بازیابی پایگاه داده و تطبیق جدول‌ها کامل نشده است.',
 'nc_file'=>'بازیابی فایل نمونه و تطبیق هش آن کامل نشده است.',
 'nc_control'=>'دسترسی مدیریتی معتبر به ماشین نکست‌کلاد برای ارتقا تأیید نشد.',
 'nc_apps'=>'سازگاری افزونه‌های فعال با وصلهٔ مقصد تأیید نشده است.',
 'nc_media'=>'بستهٔ رسمی وصلهٔ مقصد با امضای معتبر آماده نیست.',
 'nc_copy'=>'کپی مستقل و قابل بازیابی داده‌ها و تنظیمات نکست‌کلاد تأیید نشده است.',
 'origin'=>'مسیر مستقیم ورودی آراز پس از تکرار تأیید نشد.',
 'edge'=>'مسیر عمومی آراز از طریق Cloudflare پس از تکرار تأیید نشد.',
 'entry'=>'هیچ‌یک از دو مسیر ورود آراز پس از تکرار تأیید نشد.',
 'webhook'=>'ارتباط برگشتی ربات بله سالم نیست.',
 'receipt'=>'رسید هرمس با تصمیم‌های فعلی رادار تطابق ندارد.',
 'stale'=>'دادهٔ تازه از پایشگر هرمس دریافت نشد.',
 'artifact'=>'بسته یا امضای نسخه با اطلاعات تأییدشده مطابقت ندارد.',
 'queue'=>'صف پردازش کارهای فعال هنوز تخلیه نشده است.',
 'rollback'=>'آزمون بازگشت به نسخهٔ مبدأ موفق نبوده است.',
 'restore_vm'=>'آزمون راه‌اندازی نسخهٔ بازیابی‌شده در محیط جدا تکمیل نشده است.',
 'test_runtime'=>'اجرای آزمایشی نسخهٔ مقصد با وابستگی‌های همان نسخه تأیید نشد.',

 'heat'=>'دمای میزبان بالاست. پس از بررسی خنک‌کاری دوباره ارزیابی می‌شود.',
 'backup'=>'نسخهٔ پشتیبان مستقل و تازه هنوز تأیید نشده است.',
 'restore'=>'آزمون بازیابی کامل نشده است.',
 'test'=>'آزمون سازگاری یا سلامت کامل نشده است.',
 'load'=>'بار میزبان یا صف‌ها اجازهٔ تغییر امن را نداد.',
 'customer'=>'امکان اختلال در سرویس‌های فعال وجود دارد.',
 'dependency'=>'یکی از سرویس‌های وابسته آماده نیست.',
 'concurrency'=>'عملیات دیگری در جریان است.',
 'approval'=>'اعتبار تصمیم یا ارتباط بله نیاز به بررسی دوباره دارد.',
 'access'=>'برای اجرای امن، دسترسی یا مسیر بازیابی کافی نیست.',
 'drift'=>'نسخه یا بسته از زمان بررسی تغییر کرده است.',
 'space'=>'فضای آزاد برای نصب و بازگشت کافی نیست.',
 'window'=>'زمان ایمن برای تکمیل کار و بررسی برگشت کافی نبود.',
 'runner'=>'مجری آزموده‌شدهٔ این نسخه هنوز آماده نیست.'];
    public static function lifecycle(array $rows,array $plans,array $reports,int $now): array
    {
        $storage=array_column($rows,null,'id')['storage']??[];
         $latest=[];
        foreach($reports as $e){
            if(!is_array($e)||($e['state']??'')!=='held'||($e['at']??0)>$now)continue;
            $id=$e['id']??'';
            if(($latest[$id]['at']??0)<($e['at']??0))$latest[$id]=$e;
        }
        foreach($plans as $id=>$item){
            $p=$item['plan']??[];
            if(!isset($p[2])||hash('sha256',json_encode($p))!==$id)continue;
            $byName[$p[0]][]=[$id,$item];
        }
        foreach($rows as &$r){
            $v=$r['installed']??'';
            if(!$v||$r['state']==='unknown')continue;
            foreach(array_reverse($byName[$r['id']]??[]) as [$id,$item]){
                [$k,$from,$to]=$item['plan'];
                $state=$item['state'];
                $observed=in_array($k,['iran_hermes','distribution_storage'],true)
                    && $v===$to && $r['at']>=($item['decision']??PHP_INT_MAX);
                $active=$observed && ($k==='iran_hermes' || (
                     ($storage['state']??null)==='ok' && self::fresh($storage,$now)
                     && ($storage['readyVersion']??null)===$to
                     && $storage['at']>=max($item['decision']??0,$item['start']??0)
                 ));
                 $matches=$v===$from && ($r['target']??'')===$to && $state!=='changed';
                if(!$matches&&!$observed&&!(($state==='done')&&$v===$to))continue;
                $e=$latest[$id]??[];
                $why='';
                $approved=in_array($state,['approved','auto','running','done','rolledback','failed'],true)
                    || ($active && !empty($item['decision']) && $state==='changed' && !empty($e));
                $held=in_array($state,['approved','auto'],true)&&($e['at']??0)>=($item['decision']??PHP_INT_MAX);
                $installed=$state==='done'||$observed;
                if($held&&!$observed){
                    $why=self::HOLD_REASONS[$e['why']??'']??'علت ثبت نشده است';
                    $installed=$installed||($k==='iran_hermes'&&($e['why']??'')==='hermes_pending');
                }
                $steps=[];
                if($approved)$steps[]=$state==='auto'?'تأیید شده (خودکار)':'تأیید شده';
                if($installed)$steps[]='نصب شده';
                if($active)$steps[]='فعال شده';
                elseif($observed)$steps[]='در انتظار تأیید سلامت';
                elseif($held)$steps[]='متوقف شده';
                elseif($state!=='done')$steps[]=match($state){
                    'waiting'=>'در انتظار تصمیم','rejected'=>'رد شده','running'=>'در حال اجرا',
                    'failed'=>'ناموفق','rolledback'=>'بازگشت انجام شد','approved','auto'=>'در انتظار اجرا',
                    default=>'نامشخص'};
                $r['maintenance']=['steps'=>$steps,'version'=>$to,'reason'=>$why,
                    'heldAt'=>$held&&!$observed?$e['at']:null,'active'=>$active];
                break;
            }
        }
        unset($r);
        return $rows;
    }

    public static function dir(): string
    {
        $dir = storage_path('app/private/servernet-radar');
        if (is_link($dir) || (!is_dir($dir) && !@mkdir($dir,0700,true) && !is_dir($dir))) {
            throw new \RuntimeException('Radar directory unavailable');
        }
        return $dir;
    }

    public static function read(string $path): array
    {
        if (!is_file($path)) { return []; }
        if (is_link($path) || filesize($path)>2000000) { throw new \RuntimeException('Invalid radar store'); }
        return json_decode(file_get_contents($path),true,64,JSON_THROW_ON_ERROR);
    }

    public static function write(string $path, array $value): void
    {
        $file = tempnam(dirname($path),'.radar-');
        if (!$file) { throw new \RuntimeException('Storage unavailable'); }
        try {
            $body = json_encode($value,JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
            if (!chmod($file,0600) || file_put_contents($file,$body) !== strlen($body) || !rename($file,$path)) {
                throw new \RuntimeException('Snapshot not saved');
            }
        } finally {
            if (is_file($file)) { unlink($file); }
        }
    }
}
