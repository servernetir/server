<?php

namespace App\Services\Radar;

final class Observer
{
    /** A signed report can supply measurements, never target names, commands or URLs. */
    public static function valid(string $body, string $signature, string $public, int $now): ?array
    {
        if (strlen($body)>2048 || !preg_match('/^[0-9a-f]{128}$/D',$signature)
            || !preg_match('/^[0-9a-f]{64}$/D',$public)
            || !sodium_crypto_sign_verify_detached(hex2bin($signature),"servernet-radar-v1\n".$body,hex2bin($public))) {
            return null;
        }
        $r = json_decode($body,true,5);
        if (!is_array($r) || !is_int($r['at'] ?? null) || $now-$r['at']>125 || $r['at']>$now+25) { return null; }
        $bounds = ['at'=>4102444800,'relay'=>1,'relay_ms'=>30000,'exit_de'=>1,'zfs'=>1,'monitor'=>1,'bale'=>3,
            'backlog'=>99999,'sample'=>4102444800,'site'=>599,'site_ms'=>120000,'panel'=>599,'panel_ms'=>120000];
        if (array_key_exists('pve_index',$r)) {
            $bounds+=['pve_index'=>4102444800,'pve_current'=>99999999,'pve_target'=>99999999,'ve_current'=>99999999,'ve_target'=>99999999];
        }
        if (array_key_exists('hermes_current',$r)) { $bounds['hermes_current']=99999999; }
        if (count($r)!==count($bounds)) { return null; }
        foreach ($bounds as $k=>$max) {
            if (!is_int($r[$k] ?? null) || $r[$k]<-1 || $r[$k]>$max) { return null; }
        }
        return $r;
    }

    public static function rows(array $r, int $now, ?string $stable=null): array
    {
        $at = $r['at'] ?? 0;
        $alive = $at>0 && $now-$at<=185 && $now-$at>=-30;
        $sample = $r['sample'] ?? 0;
        $recent = $alive && $now - $sample <= 185 && $sample <= $now+30;
        $rows = [];
        $add = function(string $id,string $group,string $name,string $state,string $metric,string $hint,
            bool $alert=true,?int $stamp=null) use (&$rows,$at,$alive,$now) {
            if (!$alive) { $state = 'unknown'; $metric = 'گزارش ایران نرسیده'; $alert = $id === 'iran'; }
            $rows[] = compact('id','group','name','state','metric','hint','alert') + ['ttl'=>185,'at'=>$alive ? ($stamp ?? $at) : $now];
        };
        $flag = static fn($v) => match($v) {1=>'ok',0=>'down',default=>'unknown'};
        $add('iran','infra','ارتباط با ناظر ایران','ok','گزارش تازه دریافت شد',
            'اگر گزارش نرسید، ابتدا ارتباط ناظر را بررسی کن. فقدان گزارش به‌تنهایی نشانهٔ قطع رله نیست.');
        $good = ($r['relay'] ?? -1) === 1;
        $exit = $r['exit_de'] ?? -1;
        $add('relay','infra','رلهٔ ایران به آلمان', $good && $exit!==1 ? ($exit===0 ? 'warn' : 'unknown') : $flag($r['relay'] ?? -1),
            !$good ? 'مسیر نیاز به بررسی دارد' : ($exit===1 ? 'خروجی آلمان' : ($exit===0 ? 'خروجی غیر آلمان' : 'موقعیت نامشخص')).' · '.($r['relay_ms']??0).' ms',
            'درخواست HTTPS از خود رله عبور می‌کند. پاسخ برنامه و کشور خروجی جداگانه بررسی می‌شوند.');
        $add('pool','infra','فضای ذخیره‌سازی Proxmox',$flag($r['zfs'] ?? -1),
            match($r['zfs'] ?? -1) {1=>'مخزن آنلاین',0=>'وضعیت غیرعادی',default=>'داده موجود نیست'},
            'وضعیت مخازن ZFS و سلامت دیسک‌ها را در Proxmox بررسی کن.');
        $add('monitor','infra','پایشگر مستقل ایران',($r['monitor'] ?? -1)===0?'down':($recent?'ok':'unknown'),
            $recent?'نمونهٔ تازه ثبت شده':'نمونهٔ تازه موجود نیست','فعال بودن زمان‌بند و زمان آخرین نمونه در ایران بررسی می‌شود.');
        foreach (['site'=>'سایت از ایران','panel'=>'کنسول از ایران'] as $k=>$name) {
            $code = $r[$k] ?? -1;
            $state = !$recent || $code<0 ? 'unknown' : ($code>=200 && $code<400 ? 'ok' : 'down');
            $add('ir_'.$k,'edge',$name,$state,!$recent || $code<0 ? 'دادهٔ معتبر نداریم' :
                ($code===0 ? 'اتصال ناموفق' : 'HTTP '.$code.' · '.$r[$k.'_ms'].' ms'),
                'این نتیجه از شبکهٔ ایران است. خطای دسترسی می‌تواند فقط مربوط به همین مسیر باشد.',
                $recent,$recent ? $sample : null);
        }
        $channel = $r['bale'] ?? -1;
        $add('ir_bale','alerts','هشدار مستقل ایران',match($channel){2=>'ok',0,3=>'down',default=>'unknown'},
            match ($channel) {
                0=>'بله تنظیم نشده'.(($r['backlog'] ?? -1)>=0?' · '.$r['backlog'].' رویداد در صف':''),
                1=>'تنظیم شده، تحویل تأیید نشده', 2=>'پایش فعال و آزمون ارسال موفق',
                3=>'ارسال آخر ناموفق بود', default=>'اطلاعات موجود نیست'},
            'در قطعی کامل سرور آلمان، این مسیر باید مستقیماً هشدار بدهد. ارسال انبوه رویدادهای قدیمی غیرفعال بماند.',true);
        $version=static fn(int $v)=>$v<1000000?null:intdiv($v,1000000).'.'.(intdiv($v,1000)%1000).'.'.($v%1000);
        $index=$r['pve_index']??-1;
        $age=$index>0 && $now>=$index ? intdiv($now-$index,3600) : null;
        foreach (['pve'=>'مدیریت Proxmox','ve'=>'بستهٔ اصلی Proxmox VE'] as $k=>$label) {
            $installed=$alive?$version($r[$k.'_current']??-1):null;
            $target=$alive?$version($r[$k.'_target']??-1):null;
            [$level,$metric]=ReleasePolicy::compare($installed,$target);
            if ($age===null || $age>=168) {
                $level='unknown'; $metric='تازگی فهرست بسته‌ها تأیید نشد'; $target=null;
            }
            $rows[]=array_replace(ReleasePolicy::item('iran_'.$k,$label,$level,$metric,
                'مقایسه با بستهٔ پیشنهادی فهرست محلی APT'.($age!==null?' با قدمت '.$age.' ساعت':'').'. پیش از هر تغییر باید فهرست تازه شود و مهاجرت یا توقف ماشین‌ها بررسی شود.',
                $installed,$target,$alive),['at'=>$alive?$at:$now,'ttl'=>185]);
        }
        $code=$r['hermes_current']??-1;
        $current=$alive && $code>=0 ? intdiv($code,1000000).'.'.(intdiv($code,1000)%1000).'.'.($code%1000) : null;
        [$level,$metric]=ReleasePolicy::compare($current,$stable);
        if (!$current) { $metric='نسخهٔ در حال اجرا تأیید نشد'; }
        elseif (!$stable) { $metric='نسخهٔ پایدار در دسترس نیست'; }
        elseif ($level==='ok') { $metric='آخرین نسخهٔ پایدار'; }
        $rows[]=array_replace(ReleasePolicy::item('iran_hermes','Hermes · موتور آراز',$level,$metric,
            'نسخهٔ فرایند فعال آراز در مقایسه با آخرین انتشار پایدار NousResearch در GitHub. سلامت ورودی پنل جداگانه بررسی می‌شود.',
            $current,$stable,$alive),['at'=>$alive?$at:$now,'ttl'=>185]);
        return $rows;
    }
}
