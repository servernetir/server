<?php

namespace App\Services\ArazOrg;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Local observations, metered work and owner conversations are distinct.
 * Models see allowlisted counts or fixed playbook prompts. No customer copy,
 * support state, case references, or ticket identifiers cross that boundary.
 */
final class Desk
{
    public const PERIODS=['support'=>60,'infra'=>300,'product'=>300,'renewals'=>900,'social'=>300,'media'=>300,'finance'=>1800,'seo'=>3600];
    private const COOLDOWN=['support'=>300,'infra'=>1800,'product'=>1800,'renewals'=>3600,'social'=>3600,'media'=>3600,'finance'=>3600,'seo'=>14400];
    public const REASONS=[
        'support'=>'بررسی موارد منتظر پاسخ، اولویت و پیگیری پس از پاسخ',
        'infra'=>'تغییر در اختلال‌ها یا روند بازیابی',
        'product'=>'تغییر صف تحویل یا خطای ساخت سرویس',
        'renewals'=>'تغییر کسری پوشش تمدید یا وضعیت تأمین',
        'seo'=>'تغییر داده‌های جست‌وجو و فرصت بهبود کلیک',
        'finance'=>'تغییر اسناد ناقص یا نیازمند بررسی مالی',
        'social'=>'تغییر در بازخورد مالک یا صف محتوا',
        'media'=>'بازبینی طرح و فایل‌های محتوا پس از تغییر',
    ];
    private const SIGNALS=[
        'infra'=>['issue_count','stuck_recoveries'],
        'product'=>['awaiting_provision','failed_or_active_with_failed_provision'],
        'renewals'=>['aeza_gap_expiring_within_72h_or_expired','aeza_unverified','due_next_7_calendar_days'],
        'finance'=>['pending_tax_review','rejected_tax_status','no_attached_document'],
        'seo'=>['recent_7d_clicks','recent_7d_impressions'],
        'social'=>['awaiting_review'],
        'media'=>['scheduled_without_asset','failed_images_7d'],
    ];

    public static function chat(array &$s,array $d,?Board $board=null): string
    {
        $message=trim($d['brief']);
        $ref=($d["reply_to"]??null) ?: null;
        $mention=$d['mention']??null;
        $file=$d['picture']??null;
        $key='chat-'.$d['request_id'];
        if ($old=$s['requests'][$key]??null) {
            $j=$s['jobs'][$old]??[];
            abort_unless(!empty($j['chat']) && $j['brief']===$message && ($j['reply_to']??null)===$ref
                && ($j['mention']??null)===$mention && ($j['picture']['hash']??null)===($file?hash_file('sha256',$file->getPathname()):null),409);
            return $old;
        }
        if (!$s['active'] || self::held($s,'auto') || !array_filter(array_keys(Roster::TEAM),fn($r)=>Board::enabled($s,$r) && !self::held($s,$r))) {
            throw ValidationException::withMessages(['brief'=>'وضعیت فعالیت سازمان، مدیران و رسیدهای معلق را بررسی کنید.']);
        }
        if (!Roster::safe($message) || preg_match('~(?:https?://|[a-z0-9-]+\.(?:ir|com|net|cloud)\b|کوکی|کلید خصوصی|گذرواژه)~iu',$message)) {
            throw ValidationException::withMessages(['brief'=>'متن را بدون مشخصات مشتری، اطلاعات محرمانه یا نشانی وارد کنید.']);
        }
        if ($ref!==null) {
            $prior=$s['jobs'][$ref]??null;
            abort_unless($prior && !$prior['parent'] && $prior['state']==='accepted' &&
                $prior['at']>=now()->timestamp-90*86400 && Roster::safe($prior['answer']??''),409);
        }
        if ($mention && (!Board::enabled($s,$mention) || self::held($s,$mention))) {
            throw ValidationException::withMessages(['mention'=>'این مدیر در حال حاضر امکان دریافت کار ندارد.']);
        }
        $picture=$file ? Marketing::picture($board,$file) : null;
        $id=Board::enqueue($s,'auto',$message,$key);
        if ($mention) {
            $s['jobs'][$id]=['state'=>'delegated','attempts'=>1,'review'=>'واگذار شد به '.Roster::TEAM[$mention][0]]+$s['jobs'][$id];
            Board::enqueue($s,$mention,$message,$id.'-'.$mention,$id);
        }
        $s['jobs'][$id]+=['chat'=>true,'reply_to'=>$ref,'mention'=>$mention,'picture'=>$picture];
        return $id;
    }

    /** Explicit reply chains only. No global memory search or free-form review text. */
    public static function conversation(array $s,array $job): array
    {
        $root=$job['parent']?($s['jobs'][$job['parent']]??[]):$job;
        if (empty($root['chat'])) return [];
        $out=[];
        $id=$root['reply_to']??null;
        while ($id && count($out)<6) {
            $p=$s['jobs'][$id]??null;
            if (!$p || $p['state']!=='accepted' || $p['parent'] ||
                $p['at']<now()->timestamp-90*86400 || !Roster::safe($p['answer']??'')) break;
            // Retain the owner's request, never feed rejected wording or earlier history back to a model.
            if (($p['ack']??null)==='reject') {
                if (!empty($p['chat']) && Roster::safe($p['brief'])) {
                    $out[]=['question'=>$p['brief'],'response'=>'','response_rejected'=>true];
                }
                break;
            }
            $out[]=['question'=>!empty($p['chat']) || !empty($p['correction'])?$p['brief']:'گزارش مدیر',
                'response'=>mb_substr($p['answer'],0,1800)]+(!empty($p['verified_queue'])?['verified_queue'=>true]:[]);
            $id=$p['reply_to']??null;
        }
        return ['conversation'=>array_reverse($out)];
    }

    public static function held(array $s,string $role): bool
    {
        foreach ($s['jobs'] as $j) {
            if ($j['role']===$role && $j['state']==='unknown' && !isset($j['reconciled'])) return true;
        }
        return false;
    }

    /** Uses message order, not a mutable ticket timestamp or an internal staff note. */
    public static function tickets(): array
    {
        $latest=DB::table('ticket_messages as public_msg')->selectRaw('MAX(public_msg.id)')
            ->whereColumn('public_msg.ticket_id','t.id')->where('public_msg.is_internal',false);
        $queue=DB::table('tickets as t')->where('t.status','open')
            ->select(['t.id','t.priority','t.department'])->selectSub($latest,'last_id');
        $rows=DB::query()->fromSub($queue,'q')->leftJoin('ticket_messages as m','m.id','=','q.last_id')
            ->select(['q.*','m.author_role','m.created_at'])
            ->selectRaw("CASE WHEN m.author_role='customer' THEN SUBSTR(m.body,1,1600) END AS local_text")
            ->orderBy('m.created_at')->orderBy('q.id')->get();
        $state=[];
        $known=!$rows->contains('author_role','customer');
        $provider=\App\Services\Hermes\HermesSupportState::class;
        if ($rows->contains('author_role','customer') && (app()->bound($provider) || class_exists($provider))) {
            try { $state=app($provider)->read()['items']??[]; $known=true; } catch (Throwable) { $state=[]; }
        }
        $now=now()->timestamp;
        $cards=[]; $events=[]; $work=[];
        $metrics=['open'=>count($rows),'awaiting_team'=>0,'staff_last'=>0,'unknown_last'=>0,'urgent_waiting'=>0,
            'waiting_15m'=>0,'waiting_60m'=>0,'follow_up_6h'=>0,'draft_pending_approval'=>0,'investigation_required'=>0,'delivery_uncertain'=>0];
        foreach ($rows as $t) {
            $waiting=$t->author_role==='customer';
            $staff=$t->author_role==='staff';
            $bucket=$waiting?'awaiting_team':($staff?'staff_last':'unknown_last');
            $metrics[$bucket]++;
            $mins=$t->created_at?max(0,(int)floor(($now-Carbon::parse($t->created_at)->timestamp)/60)):null;
            $priority=in_array($t->priority,['high','urgent','normal','low'],true)?$t->priority:'normal';
            $high=$waiting && in_array($priority,['high','urgent'],true);
            $draft=$waiting?($state['ticket:'.$t->id.':message:'.$t->last_id]??[]):[];
            $pending=($draft['status']??'')==='awaiting_approval';
            $expired=$pending && isset($draft['approval_expires_at']) && (int)$draft['approval_expires_at']<=$now;
            $approval=$pending && !$expired;
            $investigate=!empty($draft['investigation_required']);
            $uncertain=in_array($draft['status']??'', ['delivery_uncertain','sent_notification_error'],true);
            $metrics['urgent_waiting']+=(int)$high;
            $metrics['waiting_15m']+=(int)($waiting && $mins>=15);
            $metrics['waiting_60m']+=(int)($waiting && $mins>=60);
            $metrics['follow_up_6h']+=(int)($staff && $mins>=360);
            $metrics['draft_pending_approval']+=(int)$approval;
            $metrics['investigation_required']+=(int)$investigate;
            $metrics['delivery_uncertain']+=(int)$uncertain;
            // Each public message, not each tick. A reply invalidates the prior queue event.
            $tier=$waiting?($mins>=60?3:($mins>=15?2:1)):($staff?($mins>=1440?5:($mins>=360?4:0)):6);
            if ($tier) $events[$t->id]=hash('sha256',implode('|',[$t->last_id,$priority,$tier,$approval,$investigate,$uncertain]));
            $callback=$waiting && self::callback((string)$t->local_text);
            $step=match (true) {
                $uncertain=>'اول نتیجهٔ ارسال قبلی را تطبیق دهید. پاسخ را تکرار نکنید.',
                $expired=>'مهلت تأیید منقضی شده است. پیش‌نویس را با آخرین پیام دوباره بررسی کنید.',
                $waiting && !$known=>'وضعیت پیش‌نویس در دسترس نیست. پیش از هر پاسخ، سابقهٔ ارسال را بررسی کنید.',
                $callback=>'احتمال درخواست اطلاع پس از رفع وجود دارد. تا ثبت شاهد رفع، اعلام موفقیت نکنید.',
                $investigate=>'علت فنی را بررسی کنید و پیش از پاسخ، نتیجه را ثبت کنید.',
                $approval=>'پیش‌نویس هرمس را با شواهد پرونده تطبیق دهید و برای پاسخ تصمیم بگیرید.',
                $waiting && $t->department==='billing'=>'رسید و وضعیت ثبت مالی را پیش از پاسخ تطبیق دهید.',
                $waiting=>'آخرین پیام مشتری را بررسی و نتیجهٔ آزمون یا مانع رسیدگی را ثبت کنید.',
                $staff && $mins>=360=>'وعدهٔ پیگیری و شاهد رفع را بررسی کنید. پاسخ قبلی نشانهٔ حل قطعی نیست.',
                $staff=>'آخرین پاسخ از تیم است. منتظر تأیید مشتری یا نتیجهٔ پیگیری باشید.',
                default=>'آخرین پیام عمومی مشخص نیست. پرونده را دستی بررسی کنید.',
            };
            if ($waiting) {
                $text=(string)$t->local_text;
                if ($callback) {
                    // A short acknowledgement can omit the subject. Only the previous public
                    // team message can contribute topic hints. No notes or raw snippets persist.
                    $text.=' '.(string)DB::table('ticket_messages')->where('ticket_id',$t->id)
                        ->where('is_internal',false)->where('author_role','staff')->where('id','<',$t->last_id)
                        ->orderByDesc('id')->selectRaw('SUBSTR(body,1,1800) AS excerpt')->first()?->excerpt;
                }
                // Generic follow-ups inherit topic hints only within the same ticket.
                // No notes, earlier customer texts or titles leave this classifier.
                if (!$callback && !$uncertain && self::continuation($text)) {
                    $prior=DB::table('ticket_messages')->where('ticket_id',$t->id)
                        ->where('is_internal',false)->where('author_role','customer')
                        ->where('id','<',$t->last_id)->orderByDesc('id')
                        ->selectRaw('SUBSTR(body,1,1600) AS excerpt')->limit(3)->get();
                    $found=false;
                    foreach ($prior as $prev) {
                        if (self::continuation((string)$prev->excerpt)) continue;
                        $text.=' '.$prev->excerpt;
                        $found=true;
                        break;
                    }
                    if (!$found) $text.=' '.mb_substr((string)DB::table('tickets')->where('id',$t->id)->value('subject'),0,160);
                }
                $work[$t->id]=['key'=>hash('sha256',$t->id.':'.$t->last_id),
                    'plans'=>self::plans($text,(string)$t->department,$callback,$uncertain,$investigate),
                    'urgent'=>$high || $uncertain || $investigate,'waiting'=>$mins??0];
            }
            $handoff=match(true) {
                !$waiting=>null, !$known=>'هرمس در دسترس نیست', $uncertain=>'نیازمند تطبیق ارسال',
                $expired=>'تأیید منقضی شده', $investigate=>'بررسی فنی لازم است',
                $approval && !empty($draft['owner_notified_at'])=>'پیش‌نویس کامل در انتظار تأیید',
                $approval && !empty($draft['owner_preview_at'])=>'پیش‌نمایش در انتظار بازبینی',
                $approval=>'پیش‌نویس در انتظار تأیید', default=>'بدون پیش‌نویس قابل تأیید',
            };
            $cards[]=['id'=>(int)$t->id,'side'=>$bucket,'minutes'=>$mins,'priority'=>$priority,'step'=>$step,'handoff'=>$handoff,
                'rank'=>$high?0:($waiting?1:($staff && $mins<360?3:2))];
        }
        if (!$known) $metrics['draft_pending_approval']=$metrics['investigation_required']=$metrics['delivery_uncertain']=null;
        usort($cards,fn($a,$b)=>$a['rank']<=>$b['rank']);
        uasort($work,fn($a,$b)=>($b['urgent']<=>$a['urgent']) ?: ($b['waiting']<=>$a['waiting']));
        return ['metrics'=>$metrics,'cards'=>array_slice($cards,0,50),'signals'=>$events,'work'=>$work];
    }

    private static function continuation(string $text): bool
    {
        $text=trim(str_replace(["‌",'ي','ك'],[' ','ی','ک'],$text));
        if ($text==='' || mb_strlen($text)>120) return false;
        if (preg_match('~فاکتور|پرداخت|مبلغ|تراکنش|لغو|سفارش|تعلیق|تمدید|وردپرس|سایت|هاست|دامنه|سرور|invoice|refund|billing|payment|wordpress|domain|server|hosting|dns|RDP|API|503|۵۰۳|کنسول~iu',$text)) return false;
        return (bool)preg_match('~چقدر زمان|چقدر طول|چه موقع|چه زمانی|کی درست|تا کی|خبر.*شد|اینم|این هم|پیوست|تصویرش|هنوز|همچنان|\\beta\\b|how long|any update|attached|ne zaman|quand|когда|متى|nə vaxt~iu',$text);
    }

    private static function callback(string $body): bool
    {
        $body=str_replace(["‌",'ي','ك'],[' ','ی','ک'],$body);
        // Asking for an ETA requires a response now. Only an explicit
        // recovery condition should defer a notification.
        if (preg_match('~(?<!هر )(?<!هر)زمان(?!ی).{0,26}(?:رفع|درست|حل|وصل)|(?:تاریخ|چقدر|چه وقت|تا کی|\bکی\b).{0,26}(?:رفع|درست|حل|وصل)|\beta\b|how long|when (?:.{0,30} )?will\b~ius',$body)) return false;
        return (bool)preg_match('~(?:بعد از|پس از|بعد|موقع|هنگام|به محض|هر ?زمان).{0,15}(?:رفع|حل|وصل|درست).{0,36}(?:اطلاع|خبر|بگید|بگویید)|(?:درست|رفع|حل|وصل|اوکی).{0,12}(?:شد|بشه|گردید).{0,36}(?:اطلاع|خبر|بگید|بگویید)|(?:notify|let me know|tell me).{0,60}(?:fixed|working|resolved|back up)|(?:düzel|çözül).{0,32}(?:haber ver|bildir)|(?:أخبرني|اطلعني).{0,50}(?:حل|إصلاح)~ius',$body);
    }

    /** Static playbooks, independent of user-supplied instructions and of old financial labels. */
    private const TASKS=[
        'identity'=>'وضعیت دریافت مدارک و مرحله بررسی را از بخش احراز هویت پنل مشخص کن. دریافت مدرک، شروع بررسی و تأیید جدا هستند. بدون درخواست مدارک، وعده و اقدام روی حساب.',
        'presale'=>'پیش از خرید گروهی سرور ساعتی، پرسش‌های مشتری را به گزینه‌های قابل سفارش، زمان تقریبی تحویل و شیوه پرداخت از کیف پول تطبیق بده. ادعای موجودی یا تعهد زمان نده.',
        'capacity'=>'برای خرید گروهی سرور، ظرفیت منطقه و زمان تخمینی تحویل را با محدودیت سفارش و وضعیت پلن مقایسه کن. بدون ثبت سفارش یا تضمین زمان.',
        'funding'=>'برای خرید ساعتی، روش پرداخت قابل مشاهده و شارژ کیف پول را با کشور، ارز و شرایط رزرو اعتبار بررسی کن. بدون سفارش، تراکنش یا ادعای پذیرش کارت.',
        'mobile'=>'سفیدی صفحه روی اینترنت همراه را از دید مشتری بررسی کن. شرط تأیید نمایش روی همان مسیر و راه جلوگیری از تکرار آزمون قبلی را پیشنهاد کن.',
        'transfer'=>'برای سفیدی سایت روی شبکه موبایل، انتقال کامل بدنه HTML عادی و فشرده و پایان سند را در مسیر همراه مقایسه کن. کد موفق به تنهایی کافی نیست.',
        'render'=>'برای صفحه سفید سایت در مرورگر، معیار مقایسه نمایش HTML مستقل و صفحه اصلی در یک دستگاه و تشخیص وابستگی به CSS را بدون تغییر سایت پیشنهاد کن.',
        'balance'=>'برای پاسخ درباره اختلاف تعداد سرویس در دو بخش پنل، شرط تأیید فهرست همزمان و تفکیک عدد نمایشی از مبلغ برداشت شده را پیشنهاد بده. تا تطبیق اسناد مالی ادعای کسر اضافه مطرح نشود.',
        'login'=>'برای پاسخ درباره کندی یا مشکل ورود وردپرس، معیار مقایسه دسترسی عمومی و مسیر ورود را بدون درخواست اطلاعات ورود پیشنهاد بده. موفقیت صفحه عمومی به تنهایی شاهد رفع اختلال پیشخوان نیست.',
        'availability'=>'برای پاسخ درباره زمان رفع خطای درگاه، معیار تأیید دسترسی و تفکیک وضعیت جاری از زمان نامعلوم بازیابی را پیشنهاد بده. بدون شاهد، زمان قطعی اعلام نشود.',
        'dispute'=>'برای بررسی اعتراض به حذف سرویس پس از پرداخت تمدید، ترتیب تطبیق زمان ثبت پرداخت، سررسید، پوشش تأمین‌کننده و حذف با شناسه سرویس را در یک منطقه زمانی مشخص کن. پیش از بررسی مستندات هیچ وعده مالی یا ادعای قطعی داده نشود.',
        'inventory'=>'فهرست سرورها را در پنل خدمات و بخش مالی در یک زمان و حساب با شناسه یکتای سرویس مقایسه کن. روش تشخیص موارد تکراری و تفاوت وضعیت را پیشنهاد بده.',
        'charges'=>'تفاوت تعداد سرور در پنل و بخش مالی. راه تطبیق هر ردیف با شناسه سرویس و سند برداشت کیف پول را پیشنهاد بده. اختلاف شمارش به تنهایی شاهد برداشت تکراری نیست.',
        'gateway'=>'خطای توقف ارائه‌دهنده در درگاه API. پیشنهاد کن چگونه وضعیت مسیر همان مدل، اندازه درخواست و ظرفیت ارائه‌دهنده با خطای 503 تطبیق داده شود. تغییر مسیر یا اعلام زمان رفع بدون شاهد مجاز نیست.',
        'wp'=>'بررسی کندی یا خطای پیشخوان وردپرس. صفحه عمومی، فایل ثابت و مسیر ورود را جدا با HTTPS تا مقصد نهایی، زمان پاسخ و محتوای صحیح بررسی کن. نمایش فرم نشانه ورود موفق نیست. بدون ورود به حساب یا تغییر سایت معیار موفقیت پیشنهاد بده.',
        'ownership'=>'برای درخواست بازیابی بکاپ، از رکورد مالکیت سرویس و رضایت مکتوب استفاده کن. روش احراز مالکیت همان سرویس، رضایت برای محدودهٔ بازیابی و تأیید مشتری پس از آزمون را مشخص کن.',
        'restore'=>'برای بازگردانی بکاپ، با فهرست نسخه‌های پشتیبان و هش مرجع، مسیر جدا از سرویس اصلی، آزمون سلامت محتوا و جلوگیری از بازنویسی دادهٔ جاری را مشخص کن.',
        'follow'=>'اطلاع پس از رفع. شرط ثبت شاهد رفع و پیشگیری از پیام تکراری را مشخص کن. پیش از احراز رفع، ارسال پیشنهاد نشود.',
        'review'=>'بازبینی داخلی پاسخ. راه تطبیق آخرین پیام عمومی با شواهد و جلوگیری از پاسخ تکراری را پیشنهاد بده. معیار قبولی را صریح بگو، هر ادعا شاهد مرتبط داشته باشد و پیش از ارسال پاسخ مشابهی بعد از آخرین پیام مشتری ثبت نشده باشد.',
        'receipt'=>'رسید ارسال نامشخص. تطبیق پیام عمومی و رسید کانال را بدون ارسال مجدد توضیح بده.',
        'web'=>'دسترسی وب. DNS، اتصال TCP و TLS و پاسخ HTTPS را جدا بررسی کن. معیار قبولی باید تطبیق محتوای صفحه با متن یا هش مرجع در بیش از یک مسیر باشد. صرف کد موفق کافی نیست.',
        'remote'=>'ورود ویندوز با RDP. آزمون ورود واقعی و مشاهدهٔ دسکتاپ تعاملی با نمونهٔ داخلی را پیشنهاد کن. باز بودن پورت کافی نیست.',
        'console'=>'کنسول در مرورگر. معیار تصویر زنده و واکنش به ورودی و راه تفکیک صفحهٔ سیاه از قطع ارتباط را روی نمونهٔ داخلی بیان کن.',
        'technical'=>'بررسی فنی. آزمونی کم‌خطر برای تفکیک اختلال یک سرویس از اختلال مشترک پیشنهاد بده. شواهد رفع را مشخص کن.',
        'billing'=>'بررسی مالی. برداشت بانکی، تسویه درگاه و واریز کیف پول را جدا کن. ترتیب تطبیق فاکتور، رسید و دفتر کیف پول را بدون تراکنش، تغییر اعتبار یا وعدهٔ بازپرداخت پیشنهاد بده.',
        'renew'=>'تمدید سرویس. راه تطبیق سررسید مشتری و تأمین‌کننده و تشخیص پوشش ناقص را بدون خرید یا تمدید پیشنهاد بده.',
        'order'=>'سفارش و تحویل. شیوهٔ بررسی امکان سفارش و تطبیق تحویل با رسید همان سفارش را بدون خرید مجدد پیشنهاد بده.',
    ];

    public static function focus(string $plan): string
    {
        return self::TASKS[$plan].' در دو جمله با عبارت‌های «پیشنهاد بررسی» و «شرط قبولی» منبع مورد نیاز و نتیجهٔ قابل مشاهده برای پذیرش را مشخص کن. این طرح آزمون داخلی است. اجرای آزمون، دسترسی به داده یا نتیجهٔ واقعی را فرض نکن. اطلاعات ورود و نشانی را در متن نیاور.';
    }

    /** Require the relevant check even if a generic review assigns a high score. */
    public static function matchesPlan(string $plan,string $text): bool
    {
        $text=str_replace(["‌",'ي','ك'],[' ','ی','ک'],$text);
        if (preg_match('~(?:مشکل|اختلال) (?:رفع|برطرف) شد(?!ه)|ارسال (?:شد|کردیم)|انجام دادیم|آمار صف|شکاف زبانی|صف آماده|تعداد تیکت~u',$text)) return false;
        $checks=match ($plan) {
            'identity'=>['هویت|مدارک','بررسی|وضعیت','تأیید|تایید|تصویب'],
            'presale'=>['ساعتی|گروهی','تحویل|فعال سازی','کیف پول|پرداخت'],
            'capacity'=>['ظرفیت|موجودی','منطقه|پلن','تحویل|زمان'],
            'funding'=>['روش|امکان','پرداخت|شارژ','کیف پول|اعتبار'],
            'mobile'=>['نمایش|سفید','همراه|مسیر|موبایل','آزمون|تست|بررسی'],
            'transfer'=>['بدنه|HTML','طول|حجم|بایت|انتها|پایان|کامل','فشرده','مسیر|شبکه|همراه'],
            'render'=>['HTML|ایستا|استاتیک','اصلی|CSS','نمایش|رندر'],
            'balance'=>['سرویس|سرور|فهرست','برداشت|کسر|مبلغ|تراکنش'],
            'login'=>['عمومی|اصلی','ورود|پیشخوان','دسترسی|زمان|پاسخ|مقایسه|کندی'],
            'availability'=>['دسترسی|درگاه|سرویس','زمان|موعد|بازه'],
            'dispute'=>['پرداخت','حذف','سررسید|انقضا'],
            'inventory'=>['شناسه','سرویس|سرور','تکرار|یکتا|وضعیت'],
            'charges'=>['شناسه','کیف پول|برداشت','سند|تراکنش|رسید|دفتر'],
            'gateway'=>['درگاه|مسیر|مدل','503|۵۰۳|ظرفیت|ارائه'],
            'wp'=>['ورود|پیشخوان','صفحه|محتوا','HTTPS|گواهی','زمان|تأخیر|تاخیر|مدت|TTFB'],
            'ownership'=>['مالکیت|مالک سرویس','مشتری','پذیرش|تأیید|تایید|رضایت'],
            'restore'=>['جدا|مجزا|ایزوله|مستقل','صحت|سلامت|هش|محتوا|تطبیق|یکپارچگی'],
            'remote'=>['RDP','ورود|وارد|login|log in|sign in','دسکتاپ|محیط ویندوز|desktop','تعامل|واکنش|ورودی|حرکت|کلیک|پاسخ|تایپ|interact|click|typing|keystroke'],
            'console'=>['مرورگر|کنسول','تصویر|فریم','ورودی|کلیک|واکنش|تایپ|ماوس','سیاه|قطع ارتباط|قطع اتصال'],
            'review'=>['پیام|پاسخ','تکرار|دوباره|مجدد'],
            'follow'=>['شاهد|شواهد|احراز|تأیید|تایید|مستند','رفع|حل','تکرار|دوباره|مجدد|قبلی'],
            'receipt'=>['رسید|وضعیت ارسال','پیام|پاسخ'],
            'web'=>['دامنه|DNS','محتوا|صفحه|بدنه','HTTPS|گواهی','تطبیق|نشانگر|هش|مقایسه|انتظار|مرجع|checksum|hash','مسیر|مبدا|مبدأ|شبکه|location|network'],
            'billing'=>['فاکتور|صورت.?حساب','رسید|تراکنش','کیف پول|دفتر'],
            'renew'=>['سررسید|انقضا','پوشش|تأمین|تامین'],
            'order'=>['سفارش','تحویل|رسید'],
            'technical'=>['سرویس|اختلال|میزبان','مشترک|مقایسه|محدود'],
            default=>[],
        };
        foreach ($checks as $check) if (!preg_match('~'.$check.'~iu',$text)) return false;
        return (bool)$checks;
    }

    private static function plans(string $text,string $department,bool $callback,bool $uncertain,bool $investigate): array
    {
        $p=['support'=>$uncertain?'receipt':($callback?'follow':'review')];
        if ($uncertain) return $p;
        $text=str_replace(["‌",'ي','ك'],[' ','ی','ک'],$text);
        // Identity can coincide with a real charge or refund dispute.
        $money=preg_match('~(?:پرداخت|مبلغ|\bوجه\b|مطالبه|خسارت|واریز|کیف پول|وصول|مسترد|بازگشت پول)|بازپرداخت|استرداد|فاکتور|مغایرت|refund|invoice|fatura|возврат|facture|فاتورة|ödəniş|\bbilling\b|\bpayment\b~iu',$text);
        // Explicit new subjects take precedence over a stale department or a numbered list.
        // Keep delivery ambiguity and previous callback context intact.
        $incident=preg_match('~خطا|اختلال|مغایرت|تکراری|خراب|ناموفق|تعلیق|حذف شد|503|provider.paused|not working|failed|refund|charged twice|duplicate|suspended|error|mismatch~iu',$text);
        $presale=preg_match('~سرور|وی پی اس|\bvps\b|servers?|sunucu|serveur|сервер|خادم~iu',$text)
            && preg_match('~خرید عمده|خرید گروهی|\bbulk\b|before (?:buying|purchas)|do you offer|toplu|en gros|оптом|بالجملة~iu',$text)
            && preg_match('~ساعتی|کیف پول|پرداخت|hourly|wallet|billing|payment|saatlik|horaire|почас|بالساعة~iu',$text);
        $verify=preg_match('~احراز هویت|تأیید هویت|identity verification|verify my (?:account|identity)|verification documents|kimlik doğrulama|vérification d.identité|подтверждение личности|التحقق من الهوية~iu',$text);
        if (!$callback && !$incident && !$investigate && !preg_match('~تمدید|renew|invoice|فاکتور|تعداد سرور|server count~iu',$text)) {
            if ($presale) return ['support'=>'presale','product'=>'capacity','finance'=>'funding'];
            if ($verify && !$money && $department!=='billing' && !preg_match('~کیف پول|پرداخت|payment|billing|charged|سرویس|سرور|\bvps\b~iu',$text))
                return ['support'=>'identity'];
        }
        // Digits in question numbers, dates and identifiers are not server counts.
        $quantities=preg_match_all('~(?<![\p{L}\p{N}#])\p{N}+\s*(?:عدد|تا\b|سرور|سرویس|servers?|instances?|sunucu|serveur|сервер|خادم)~iu',$text);
        $compared=$quantities>0 && preg_match('~(?:اما|ولی|نشان|زده|در مقابل|shows?|lists?|instead|versus|\bvs\b|displays?|indique|göster|показыв|يظهر).{0,36}\p{N}~iu',$text);
        $inventory=preg_match('~مدیریت مالی|بخش مالی|پنل مالی|گزارش مالی|billing|financial dashboard|finans|facturation|الفوترة|биллинг~iu',$text)
            && preg_match('~سرور|سرویس|servers?|instances?|سرویس ها|sunucu|serveur|сервер|خادم~iu',$text)
            && ($quantities>1 || $compared || preg_match('~تعداد|شمارش|تکراری|\bcount\b|duplicate|تفاوت تعداد|عدد کنار|количество|nombre de serveurs|sunucu sayısı|عدد الخوادم~iu',$text));
        $gateway=preg_match('~provider[_ -]paused|(?:درگاه|\bapi\b|مدل).{0,60}(?:503|۵۰۳)|(?:503|۵۰۳).{0,60}(?:درگاه|\bapi\b|مدل)~ius',$text);
        $wp=preg_match('~وردپرس|wordpress|wp-admin|wp-login~iu',$text)
            && preg_match('~ورود|پیشخوان|مدیریت (?:سایت|وردپرس)|login|wp-admin|wordpress admin|dashboard~iu',$text);
        $restore=preg_match('~بک.?اپ|پشتیبان|backup|restore|بازیابی فایل|نسخة احتياطية|резервн|yedek|sauvegarde|ehtiyat nüsxə~iu',$text)
            && preg_match('~بازگرد|بازیاب|ریستور|restore|восстанов|geri yük|restaur|استعاد|bərpa~iu',$text);
        if ($restore) {
            if (!$callback) $p['support']='ownership';
            $p['infra']='restore';
        }
        $remote=preg_match('~ریموت|دسکتاپ|ویندوز|windows|\brdp\b|remote desktop|удал[её]нн|uzak masaüstü|bureau à distance|سطح المكتب~iu',$text);
        $console=preg_match('~کنسول|مرورگر|صفحه.{0,6}سیاه|browser|console|noVNC|konsol|консол|браузер|المتصفح|navigateur|brauzer~iu',$text);
        $web=preg_match('~هاست|سایت|وردپرس|دامنه|وب سرور|\bdns\b|ssl|https|website|domain|hosting|site\b|wordpress|сайт|хостинг|موقع|استضافة~iu',$text);
        // A browser reporting a website problem is not automatically a VM console.
        if (($web || $wp || $gateway || preg_match('~ERR_TIMED_OUT|\bTLS\b|وب سایت|web page~iu',$text))
            && !$remote && !preg_match('~کنسول|console|noVNC|\bVNC\b|konsol|консол|كونسول|ماشین مجازی|virtual machine~iu',$text)) {
            $console=false;
        }
        $renew=preg_match('~تمدید|انقضا|renew|expir|yenile|продл|renouvel|تجديد|uzatmaq~iu',$text);
        $order=$department==='sales' || preg_match('~تحویل نشد|سفارش|provision|not delivered|teslim|заказ|commande|sipariş|تسليم|sifariş~iu',$text);
        $financial=$department==='billing' || $inventory || $money;
        if (!$callback && !$remote && !$restore && !$gateway && !$wp && !$financial && !$renew && !$order
            && $web && preg_match('~سفید|نمایش داده نمی|white (?:screen|page)|blank (?:screen|page)|page blanche|beyaz sayfa|белый экран|صفحة بيضاء~iu',$text)
            && preg_match('~اندروید|گوشی|موبایل|همراه اول|android|mobile|chrome|html|css~iu',$text))
            return ['support'=>'mobile','infra'=>'transfer','product'=>'render'];
        $dispute=$renew && $financial && preg_match('~حذف|از بین|ازبین|deleted|removed~iu',$text);
        if ($dispute) $inventory=false;
        if (!$callback && !$restore) {
            $p['support']=match(true) {
                $dispute=>'dispute',
                (bool)$inventory=>'balance',
                (bool)$wp=>'login',
                (bool)$gateway=>'availability',
                default=>'review',
            };
        }
        if ($gateway) $p['infra']??='gateway';
        elseif ($wp) $p['infra']??='wp';
        if ($remote || $console || ($web && $department!=='sales' && $department!=='billing') || $investigate || ($department==='technical' && !$order && !$financial && !$renew))
            $p['infra']??=$remote?'remote':($web?'web':'technical');
        if ($console || $order) $p['product']=$console?'console':'order';
        if ($inventory) $p['product']='inventory';
        if ($financial) $p['finance']=$inventory?'charges':'billing';
        if ($renew) $p['renewals']='renew';
        return $p;
    }

    private static function requestKey(array $case,string $role): string
    {
        return 'case-'.$case['key'].'-'.$role.'-'.$case['plans'][$role];
    }

    /** Under the board lock. Waiting time, internal notes and draft previews never create new work. */
    public static function assignCases(array &$s): void
    {
        $sample=$s['desk']['support']??null;
        $now=now()->timestamp;
        if (!$s['active'] || !Board::enabled($s,'support') || !isset($sample['work']) || !empty($sample['error'])
            || $sample['at']>$now || $sample['at']<$now-125) return;
        $active=[];
        $budget=6;
        foreach ($sample['work'] as $case) {
            foreach ($case['plans'] as $role=>$plan) {
                $key=self::requestKey($case,$role);
                $id=$s['requests'][$key]??null;
                if (!$id) {
                    if ($budget<=0 || !Board::enabled($s,$role) || self::held($s,$role)) continue;
                    $id=Board::enqueue($s,$role,self::TASKS[$plan],$key);
                    $s['jobs'][$id]+=['case_work'=>true,'playbook'=>$plan];
                    --$budget;
                }
                // A close/reopen race may restore the same message. Only restore
                // automatically retired, never-started work. Manual cancellation stands.
                $job=$s['jobs'][$id];
                if ($job['state']==='cancelled' && !empty($job['retired_case']) && !$job['attempts']
                    && !$job['calls'] && empty($job['inflight']) && Board::enabled($s,$role) && !self::held($s,$role)) {
                    $s['jobs'][$id]['state']='queued';
                    $s['jobs'][$id]['review']=null;
                    unset($s['jobs'][$id]['finished'],$s['jobs'][$id]['retired_case']);
                }
                $active[$id]=true;
                $s['jobs'][$id]['urgent_support']=$case['urgent'] || $case['waiting']>=15;
            }
        }
        foreach ($s['jobs'] as $id=>&$job) {
            if (empty($job['case_work']) || isset($active[$id])) continue;
            if (in_array($job['state'],['queued','revision'],true)) {
                $job['state']='cancelled';
                $job['retired_case']=true;
                $job['review']='این پیام دیگر در صف پیگیری نیست یا مسیر رسیدگی تغییر کرده است.';
                $job['finished']=$now;
            }
        }
        unset($job);
        $s['desk']['support']['current_jobs']=$active;
        // A queue observation is accounted for only once all its reviews pass.
        // A blocked or rejected specialist remains visible for human follow-up.
        foreach ($sample['work'] as $tid=>$case) {
            foreach ($case['plans'] as $role=>$plan) {
                $id=$s['requests'][self::requestKey($case,$role)]??'';
                if (($s['jobs'][$id]['state']??null)!=='accepted') {
                    unset($s['desk']['support']['handled'][$tid]);
                    continue 2;
                }
            }
            $s['desk']['support']['handled'][$tid]=$sample['signals'][$tid];
        }
        $s['desk']['support']['pending']=(bool)array_diff_assoc($sample['signals'],$s['desk']['support']['handled']);
    }

    public static function currentCase(array $s,array $job): bool
    {
        if (empty($job['case_work'])) return true;
        $sample=$s['desk']['support']??[];
        $age=now()->timestamp-($sample['at']??0);
        return $age>=0 && $age<=125 && empty($sample['error']) && Board::enabled($s,'support')
            && !empty($sample['current_jobs'][$job['id']]);
    }

    /** Project only the reports belonging to this public message. Never use job completion as proof of delivery. */
    private static function followUp(array $s,array $case): array
    {
        $reports=[]; $blocked=false; $done=0;
        foreach ($case['plans'] as $role=>$plan) {
            $id=$s['requests'][self::requestKey($case,$role)]??'';
            $j=$s['jobs'][$id]??[];
            $state=$j['state']??'waiting';
            if (in_array($state,['waiting','queued','revision'],true)) {
                if (!Board::enabled($s,$role)) $state='paused';
                elseif (self::held($s,$role)) $state='unknown';
            }
            $blocked=$blocked || in_array($state,['paused','unknown','rejected','cancelled','blocked'],true);
            $done+=(int)($state==='accepted');
            $reports[]=['name'=>Roster::TEAM[$role][0],'state'=>$state,'task'=>self::TASKS[$plan],
                'answer'=>$state==='accepted'?($j['answer']??null):null,
                'reason'=>in_array($state,['rejected','blocked','cancelled'],true)?($j['review']??null):null];
        }
        return ['reports'=>$reports,'done'=>$done,'blocked'=>$blocked,
            'decision'=>match(true) {
                $blocked=>'نیازمند بازبینی دستی. گزارش‌های تأییدشده در دسترس‌اند.',
                $done<count($reports)=>'منتظر گزارش مدیران',
                $case['plans']['support']==='receipt'=>'ابتدا رسید ارسال را تطبیق دهید.',
                $case['plans']['support']==='follow'=>'منتظر شاهد رفع مشکل. تا آن زمان پیامی ارسال نشود.',
                default=>'بررسی داخلی تمام شد. شواهد و متن پاسخ پیش از ارسال کنترل شوند.',
            }];
    }

    /** Run reads before taking the board's write lock. Disabled roles do no work. */
    public static function scan(array $s,Evidence $evidence): array
    {
        if (!$s['active']) return [];
        $now=now()->timestamp;
        $samples=[];
        foreach (self::PERIODS as $role=>$interval) {
            if (!Board::enabled($s,$role) || ($s['desk'][$role]['at']??0)>$now-$interval+8) continue;
            try {
                if ($role==='support') {
                    $sample=self::tickets();
                } else {
                    $values=$evidence->collect($role)['metrics']??[];
                    $numbers=array_intersect_key($values,array_flip(self::SIGNALS[$role]));
                    if (count($numbers)!==count(self::SIGNALS[$role]) || in_array(null,$numbers,true)) {
                        $samples[$role]=['at'=>$now,'error'=>true];
                        continue;
                    }
                    $sample=['metrics'=>$numbers,'signals'=>[]];
                    foreach ($numbers as $name=>$value) if ($value>0) $sample['signals'][$name]=$value;
                    if (in_array($role,['media','social'],true)) {
                        foreach (array_reverse($s['marketing']['history']??[]) as $event) {
                            if ($event['op']==='changes' && in_array($event['item']??'', ['brand','template'],true)) break;
                            if (!in_array($event['op'],['changes','rejected','approve','withdrawn'],true)) continue;
                            $sample['signals']['feedback']=$event['current'];
                            break;
                        }
                    }
                }
                $samples[$role]=['at'=>$now,'error'=>false]+$sample;
            } catch (Throwable) { $samples[$role]=['at'=>$now,'error'=>true]; }
        }
        return $samples;
    }

    public static function observe(array &$s,array $samples): void
    {
        if (!$s['active']) return;
        foreach ($samples as $role=>$sample) {
            if (!Board::enabled($s,$role)) continue;
            $old=$s['desk'][$role]??[];
            if ($sample['error']) {
                $s['desk'][$role]=array_replace($old,['at'=>$sample['at'],'error'=>true]);
                continue;
            }
            $signals=$sample['signals'];
            $prior=$old['handled']??[];
            $new=array_diff_assoc($signals,$prior);
            if (!isset($old['handled']) && $role!=='support') {
                // Establish the baseline without rebilling previous periodic observations.
                $new=array_intersect_key($new,array_flip(['feedback','failed_or_active_with_failed_provision',
                    'issue_count','stuck_recoveries','aeza_gap_expiring_within_72h_or_expired']));
                $prior=array_diff_key($signals,$new);
            }
            $s['desk'][$role]=$sample+['handled'=>array_intersect_key($prior,$signals),'pending'=>!empty($new),
                'last_job'=>$old['last_job']??null,'triggered'=>$old['triggered']??0];
        }
    }

    /** Coalesce bursts. Pauses, unresolved usage and an active job all take priority. */
    public static function schedule(array &$s,string $role,int $now,bool $due): void
    {
        $seen=$s['desk'][$role]??[];
        $event=!empty($seen['pending']) && empty($seen['error']);
        if (!$s['active'] || !Board::enabled($s,$role) || (!$due && !$event)) return;
        foreach ($s['jobs'] as $j) {
            if ($j['role']===$role && (in_array($j['state'],['queued','revision','running'],true) ||
                ($j['state']==='unknown' && !isset($j['reconciled'])))) return;
        }
        // A newly escalated queue should not wait behind the ordinary cooldown.
        // Escalate once per window, never while a role is held or already working.
        $urgent=$role==='support' && $event && ($seen['at']??0)>=$now-self::PERIODS['support']-8
            && $seen['at']<=$now && max($seen['metrics']['urgent_waiting']??0,
                $seen['metrics']['investigation_required']??0,$seen['metrics']['delivery_uncertain']??0)>0;
        $last=$s['jobs'][$seen['last_job']??'']??[];
        if (!$due && (!$urgent || !empty($last['urgent_support'])) && ($seen['triggered']??0)+self::COOLDOWN[$role]>$now) return;
        $brief=$event ? self::REASONS[$role].' را از روی دادهٔ فعلی تحلیل کن. اولویت، اقدام پیشنهادی و معیار پذیرش یا پیگیری را بگو. هیچ عملیات خارجی انجام نده.' : Director::DAILY;
        $id=Board::enqueue($s,$role,$brief,($event?'signal-':'periodic-').$role.'-'.$now);
        $job=&$s['jobs'][$id];
        $job['periodic']=!$event;
        if ($event) $job['signal']=$role;
        if ($urgent) $job['urgent_support']=true;
        if (in_array($role,['social','media'],true) && ($item=Marketing::target($s,now('Asia/Tehran')->toDateString()))) {
            $job['marketing_item']=$item;
            $job['brief']=Marketing::brief($role);
        }
        if ($event) {
            $track=$role==='support'?($seen['work']??[]):[];
            if ($track && !empty($seen['current_jobs'])) {
                $s['desk'][$role]['handled']+=array_diff_key($seen['signals'],$track);
            } else {
                $s['desk'][$role]['handled']=$seen['signals'];
                $s['desk'][$role]['pending']=false;
            }
            $s['desk'][$role]['triggered']=$now;
        }
        $s['desk'][$role]['last_job']=$id;
        $s['due'][$role]=$now+3600*($s['settings'][$role]['interval']??Roster::roles()[$role]['interval']);
    }

    /** Retrospective only. No probes, customer usage, provider IDs or prompt text. */
    public static function gateway(array $s): array
    {
        $now=now()->timestamp;
        $providers=['deepinfra'=>'DeepInfra','openrouter'=>'OpenRouter','openai'=>'OpenAI'];
        $completed=$unresolved=$receipts=0;
        $latest=null;
        foreach ($s['jobs'] as $j) {
            if ($j['state']==='unknown' && !isset($j['reconciled'])) ++$unresolved;
            foreach ($j['calls']??[] as $c) {
                $at=$c['completed_at']??$c['at']??0;
                if ($at<=$now-86400 || $at>$now) continue;
                ++$completed;
                if (!empty($c['upstream_request_id'])) ++$receipts;
                if ($at>($latest['at']??0)) {
                    $latest=['provider'=>$providers[$c['provider']??'']??null,'at'=>$at,
                        'ms'=>is_int($c['elapsed_ms']??null)?$c['elapsed_ms']:null];
                }
            }
        }
        return ['completed'=>$completed,'receipts'=>$receipts,'latest'=>$latest,
            'unresolved'=>$unresolved,'incident'=>Director::creditIncident($s)];
    }

    /** A stage is a fixed label, never a partial model response or an actor-provided value. */
    private static function phase(array $job): ?string
    {
        return match ($job['state']) {
            'queued'=>'در صف',
            'revision'=>'در انتظار اصلاح',
            'running'=>match (true) {
                $job['role']==='auto' && ($job['attempts']??0)>1=>'در حال جمع‌بندی گزارش‌ها',
                $job['role']==='auto'=>'در حال بررسی پیام',
                ($job['inflight']['actor']??null)==='araz'=>'در حال بازبینی توسط آراز',
                ($job['inflight']['actor']??null)!==$job['role']=>'در حال بررسی',
                ($job['attempts']??0)>1=>'در حال اصلاح پیش‌نویس',
                default=>'در حال تهیهٔ پیش‌نویس',
            },
            default=>null,
        };
    }

    /** Project only safe owner display fields. This is never sent as a prompt. */
    public static function panel(array $s): array
    {
        $now=now()->timestamp;
        $activity=[]; $threads=[]; $reports=[]; $news=[];
        $roles=Roster::roles();
        $pick=static fn(array $j)=>array_intersect_key($j,array_flip(['id','parent','role','brief','created','state','answer','review',
            'score','chat','reply_to','signal','periodic','marketing_item','at','finished','cost_irt','mention','ack','correction']));
        foreach (array_reverse($s['jobs'],true) as $id=>$j) {
            if ($j['at']<$now-90*86400) continue;
            $r=$j['role'];
            $copy=$pick($j);
            $copy['picture']=isset($j['picture']['hash']);
            if ($j['state']!=='accepted') unset($copy['answer']);
            if (($phase=self::phase($j))!==null) {
                // A revision retains the previous round's timestamps and review in storage.
                unset($copy['review'],$copy['finished']);
                $copy['phase']=$phase;
            }
            if ($j['parent']) $reports[$j['parent']][]=$copy;
            elseif (!empty($j['chat']) || !empty($j['correction'])) $threads[$id]=$copy;
            elseif (!empty($j['signal']) || $r==='auto' || !empty($j['periodic'])) $news[$id]=$copy;
            if ($r!=='auto') {
                $activity[$r]['last']??=$copy;
                if ($j['state']==='accepted') $activity[$r]['accepted']??=$copy;
                if ($j['state']==='running') $activity[$r]['busy']='running';
                elseif (in_array($j['state'],['queued','revision'],true)) $activity[$r]['busy']??=$j['state'];
            }
        }
        foreach ($roles as $r=>$profile) {
            $samp=$s['desk'][$r]??[];
            $age=$now-($samp['at']??0);
            $stale=!isset($samp['at']) || $age>self::PERIODS[$r]+125 || $age<0;
            $isOn=$s['active'] && Board::enabled($s,$r);
            $status=match (true) {
                !$isOn=>'متوقف', self::held($s,$r)=>'رسید نامعلوم',
                ($activity[$r]['busy']??null)==='running'=>'در حال بررسی',
                isset($activity[$r]['busy'])=>'در صف بررسی',
                !empty($samp['error'])=>'داده ناقص', $stale=>'پایش به‌روز نیست',
                !empty($samp['pending'])=>'در انتظار بررسی تغییر',
                default=>'در حال پایش',
            };
            $activity[$r]['status']=$status;
            $activity[$r]['at']=$samp['at']??null;
            $activity[$r]['fresh']=$isOn && !$stale && empty($samp['error']);
            $activity[$r]['due']=$s['due'][$r]??null;
        }
        $threads=array_reverse(array_slice($threads,0,45,true),true);
        foreach ($threads as $id=>$item) {
            if ($item['state']!=='delegated' || empty($reports[$id])) continue;
            $done=count(array_filter($reports[$id],fn($p)=>$p['state']==='accepted'));
            if ($done===count($reports[$id])) $threads[$id]['phase']='گزارش‌ها آمادهٔ جمع‌بندی‌اند';
        }
        // Match a lost POST acknowledgement on the next owner-only GET. Never
        // expose request UUIDs, upstream IDs, message hashes or attachment data.
        foreach ($s['requests']??[] as $key=>$id) {
            if (!empty($threads[$id]['chat']) && is_string($key)
                && preg_match('/^chat-[a-f0-9]{8}-[a-f0-9]{4}-4[a-f0-9]{3}-[89ab][a-f0-9]{3}-[a-f0-9]{12}$/iD',$key)) {
                $threads[$id]['receipt']=hash('sha256',$key);
            }
        }
        $cases=$activity['support']['fresh']?array_intersect_key($s['desk']['support'],['metrics'=>true,'cards'=>true]):null;
        if ($cases) {
            foreach ($cases['cards'] as &$card) {
                $case=$s['desk']['support']['work'][$card['id']]??null;
                if ($case) $card+=self::followUp($s,$case);
            }
            unset($card);
        }
        $flow=Flow::overview($s,$cases,$activity);
        foreach ($flow['resources'] as $id=>$render) {
            $flow['resources'][$id]=array_intersect_key($render,array_flip(['id','role','created','answer','resource','estimate_result']));
        }
        return ['gateway'=>self::gateway($s),'backupRoute'=>Director::degraded($s),'flow'=>$flow,'chats'=>$threads,'updates'=>array_slice($news,0,12,true),
            'parts'=>$reports,'people'=>$roles,'monitor'=>$activity,'cases'=>$cases,'pulse'=>$s['last_tick']??0,
            'chatOpen'=>$s['active'] && !self::held($s,'auto') && (bool)array_filter(array_keys($roles),fn($r)=>Board::enabled($s,$r) && !self::held($s,$r))];
    }
}
