<?php

namespace App\Services\ArazOrg;

/** A change request belongs to one design revision, never to the next calendar slot. */
final class Flow
{
    private const DESIGNS=['brand'=>'هویت برند و لحن','template'=>'قالب پست و استوری'];
    private const LIVE=['queued','running','revision','delegated'];
    private const PRACTICE=[
        'media'=>['فتوشاپ، جداسازی سوژه، ماسک و لایهٔ قابل ویرایش','افترافکت، منحنی حرکت، لایه‌های جدا و خروجی بدون صدا','نورپردازی سینمایی، مسیر دوربین و تدوین سه نما','آزمون خوانایی موبایل، حریم متن و نسخهٔ راست‌به‌چپ'],
        'social'=>['پرسش تخصصی مخاطب و پاسخ کوتاه بدون وعدهٔ فروش','دو شروع متفاوت برای یک موضوع و معیار مقایسه','تطبیق روایت یک پست با شبکه و زبان آن','تحلیل بازخورد واقعی و تصمیم حفظ یا توقف محتوا'],
        'support'=>['اولویت انتظار مشتری و معیار ارجاع فنی','پیگیری وعده تا شاهد رفع و تأیید مشتری'],
        'product'=>['بازآزمایی تحویل با رویداد تکراری','برابری هفت زبان و سنجش مسیر سفارش'],
        'infra'=>['تشخیص محدودهٔ اختلال و کنترل پس از بازیابی','آزمون برگشت کم‌خطر با شاهد سلامت'],
        'renewals'=>['پوشش تعهد در بازهٔ تمدید','خطر فاصلهٔ زمانی و پیش‌هشدار'],
        'finance'=>['مدرک مفقود و تطبیق دوباره','مدرک هزینه، واحد و جلوگیری از ثبت تکراری'],
        'seo'=>['آزمون نرخ کلیک هر زبان با خط پایه','مسیر جست‌وجو تا فروش با دادهٔ قابل استناد'],
    ];

    public static function lesson(string $role,int $at): string
    {
        $topics=self::PRACTICE[$role];
        return $topics[intdiv($at+12600,86400)%count($topics)];
    }

    /** Called with the board lock. A retry or stale tab cannot create a second pair. */
    public static function dispatch(array &$s): void
    {
        if (empty($s['active'])) return;
        if (empty($s['marketing']['rows'])) return;
        $m=&$s['marketing'];
        foreach (self::DESIGNS as $key=>$name) {
            $row=$m['rows'][$key]??[];
            if (($row['status']??'')!=='changes' || !isset($row['seq'])) continue;
            $seq=$row['seq'];
            if (($m['dispatch'][$key]['seq']??null)===$seq) continue;
            foreach (['auto','social','media'] as $r) {
                if (Desk::held($s,$r) || ($r!=='auto' && !Board::enabled($s,$r))) continue 2;
            }
            $brief='اصلاح '.$name.' برای سرورنت. '.($key==='brand'
                ? 'راهنمای رنگ مشکی کربنی با تأکید نارنجی، لحن فنی و رسمی و نمونهٔ متن برای GPU را آماده کنید.'
                : 'برای استوری، پست عمودی، مربعی و عریض، عکس خلاقانه و نزدیک به واقعیت از کارت گرافیک، شیشهٔ تیره، پرسش کوتاه و دعوت ملایم طراحی کنید.')
                .' نیلا متن قابل استفاده و درسا مشخصات دقیق تولید و آزمون موبایل بدهند. فقط برای بازبینی داخلی.';
            $request='design-'.$key.'-'.$seq;
            $id=Board::enqueue($s,'auto',$brief,$request);
            $link=['marketing_item'=>$key,'correction'=>$seq];
            $s['jobs'][$id]=['state'=>'delegated','attempts'=>1,'review'=>'در انتظار گزارش نیلا و درسا']+$link+$s['jobs'][$id];
            foreach (['social','media'] as $r) {
                $part=Board::enqueue($s,$r,$brief,$request.'-'.$r,$id);
                $s['jobs'][$part]+=$link;
            }
            $m['dispatch'][$key]=compact('id','seq');
        }
    }

    public static function obsolete(array $s,array $job): bool
    {
        if (empty($job['correction'])) return false;
        $row=$s['marketing']['rows'][$job['marketing_item']]??[];
        return ($row['seq']??null)!==$job['correction'] || ($row['status']??null)!=='changes';
    }

    public static function acknowledge(array &$s,array $d): void
    {
        $id=$d['id'];
        $job=$s['jobs'][$id]??[];
        abort_unless(!empty($job['chat']) && !$job['parent'] && $job['state']==='accepted',409);
        if (($job['ack']??null)===$d['ack']) return;
        $s['jobs'][$id]['ack']=$d['ack'];
        $s['jobs'][$id]['ack_at']=now()->timestamp;
    }

    /** Owner reviews the need for a quote only. This never provisions or bills. */
    public static function resource(array &$s,array $d): string
    {
        $j=$s['jobs'][$d['id']]??[];
        abort_unless(!empty($j['gpu_review']) && ($j['role']??'')==='media' && $j['state']==='accepted' &&
            ($j['finished']??0)>now()->timestamp-7*86400 && !self::obsolete($s,$j),409);
        abort_if(isset($j['resource']),409);
        if ($d['choice']==='dismiss') {
            $s['jobs'][$j['id']]['resource']='dismissed';
            return 'درخواست بسته شد. هیچ منبعی رزرو نشده است.';
        }
        abort_unless(!empty($s['active']) && Board::enabled($s,'infra') && !Desk::held($s,'infra'),409);
        $limit=(int)$d['minutes'];
        $max=(int)$d['ceiling'];
        $brief='برای رندر خصوصی درسا با سقف '.$limit.' دقیقه، پیش‌نیازهای فنی، گزینهٔ کم‌هزینه و روش احراز پایان صورتحساب را بررسی کن. اگر نرخ زنده یا قطع قطعی هزینه قابل بررسی نیست، مانع را بگو. هیچ منبعی نساز و هیچ هزینه‌ای نکن.';
        $id=Board::enqueue($s,'infra',$brief,'media-check-'.$j['id']);
        $s['jobs'][$id]['estimate_only']=true;
        $s['jobs'][$id]['limits']=['maximum_minutes'=>$limit,'maximum_total_irt'=>$max];
        $s['jobs'][$j['id']]['resource']=['limit_minutes'=>$limit,'ceiling_irt'=>$max,'estimate'=>$id,'requested'=>now()->timestamp];
        return 'بررسی فنی به کاوه واگذار شد. شروع رندر به نرخ معتبر، توقف قابل اثبات و اجازهٔ جداگانه نیاز دارد.';
    }

    public static function overview(array $s,?array $cases,array $activity): array
    {
        $now=now()->timestamp;
        $running=$active=$blocked=$review=$reports=$late=$week=$day=0;
        $design=[]; $alerts=[]; $work=[]; $byRole=[]; $resources=[];
        foreach (self::DESIGNS as $k=>$label) {
            $row=$s['marketing']['rows'][$k]??[];
            if (!in_array($row['status']??'',['changes','waiting','stale'],true)) continue;
            $assignment=$s['marketing']['dispatch'][$k]??[];
            $j=$s['jobs'][$assignment['id']??'']??[];
            $phase=$row['status']!=='changes'?'review':(($assignment['seq']??null)===($row['seq']??0)?($j['state']??'archived'):'pending');
            $design[$k]=['label'=>$label,'phase'=>$phase,'at'=>$row['at']??$now];
            if (in_array($phase,['review','accepted'],true)) ++$review;
        }
        foreach (array_reverse($s['jobs'],true) as $id=>$j) {
            $state=$j['state']; $role=$j['role'];
            if ($state==='running') ++$running;
            if (self::obsolete($s,$j)) continue;
            if (in_array($state,self::LIVE,true)) {
                if (!$j['parent'] && empty($j['case_work']) && empty($j['correction']) && !(($j['signal']??null)==='support' && ($cases['metrics']['awaiting_team']??0)>0)) ++$active;
                if (($j['at']??0)<$now-900) ++$late;
                if (count($work)<8) $work[]=['role'=>$role,'phase'=>$state,'at'=>$j['at'],'topic'=>mb_substr($j['brief'],0,82)];
            }
            if ($role==='media' && $state==='accepted' && ($j['finished']??0)>$now-7*86400 &&
                !empty($j['gpu_review']) && ($j['resource']??null)!=='dismissed' && count($resources)<4) {
                $sample=$s['jobs'][$j['resource']['estimate']??'']['render_sample']??null;
                $resources[$id]=['estimate_result'=>$sample]+$j;
            }
            if ($state==='unknown' && !isset($j['reconciled'])) $alerts[]='رسید مصرف نامعلوم · '.(Roster::TEAM[$role][0]??'آراز');
            if ($j['parent']) continue;
            if ($state==='accepted') {
                $age=$now-($j['finished']??$j['at']);
                if ($age<86400) ++$day;
                if ($age<604800) ++$week;
                if ($age<30*86400) ++$reports;
                if (!empty($j['chat']) && empty($j['ack']) && $age<90*86400) ++$review;
            }
            if (in_array($state,['blocked','rejected'],true) && $j['at']>$now-7*86400) ++$blocked;
        }
        $waiting=$cases['metrics']['awaiting_team']??null;
        $manual=count(array_filter($cases['cards']??[],fn($card)=>!empty($card['blocked'])));
        if ($manual) $alerts[]='پیگیری تیکت با مانع · '.fa_num($manual).' مورد نیازمند بررسی دستی';
        $open=$active+count($design)+($waiting??0);
        if ($late) $alerts[]='بیش از ۱۵ دقیقه در گردش · '.fa_num($late).' مرحله';
        if (($s['last_tick']??0)<$now-240 && $s['active']) $alerts[]='صف بیش از چهار دقیقه بررسی نشده است';
        foreach ($activity as $role=>$a) {
            if (!Board::enabled($s,$role) || !$s['active']) continue;
            if (!$a['fresh']) $alerts[]=Roster::TEAM[$role][0].' · '.$a['status'];
            $byRole[$role]=self::lesson($role,$now);
        }
        return compact('design','waiting','open','active','running','review','late','blocked','reports','day','week','alerts','work','byRole','resources');
    }
}
