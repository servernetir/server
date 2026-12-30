<?php

namespace App\Services\ArazOrg;

use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Owner's private review desk. No publication client, scheduler, wallet or CRM queue. */
final class Marketing
{
    // Bump when rendering or copy rules change, including visual changes in Blade.
    private const EDITION = 'sn-social-02';
    public const PALETTES = [
        'ember'=>['مشکی کربنی و نارنجی','#101113','#FF641A','#F7F7F7'],
        'carbon'=>['مشکی و آبی یخی','#050608','#78dcff','#f4f8fc'],
        'ocean'=>['نیمه‌شب و فیروزه‌ای','#071d38','#50ebce','#edf6ff'],
        'paper'=>['سفید و آبی کبالت','#f6f9ff','#194bcc','#102440'],
        'plum'=>['بنفش و مرجانی','#211932','#ff967d','#fff3ea'],
    ];
    public const TONES = ['warm'=>'صمیمی و حرفه‌ای','precise'=>'فنی و رسمی','simple'=>'ساده و آموزشی'];
    public const LAYOUTS = ['glass'=>'پنل شیشه‌ای دیتاسنتر','demo'=>'نمای درشت محصول','steps'=>'راهنمای مرحله‌ای','type'=>'تیتر و فضای خلوت'];
    public const FRAMES = [
        'story'=>['استوری و ریلز','1080 × 1920','9 / 16'],
        'feed'=>['پست عمودی','1080 × 1350','4 / 5'],
        'square'=>['پست مربعی','1080 × 1080','1 / 1'],
        'wide'=>['پست عریض','1200 × 628','1200 / 628'],
    ];
    public const TYPES = ['ops'=>'کار داخلی','story'=>'استوری','slide'=>'اسلاید','reel'=>'ریلز','linkedin'=>'یادداشت'];
    public const CHANNELS = ['instagram'=>'اینستاگرام','linkedin'=>'لینکدین','telegram'=>'تلگرام','facebook'=>'فیسبوک','x'=>'ایکس'];
    public const TAGS = [
        'voice'=>['friendly'=>'خودمانی‌تر','formal'=>'رسمی‌تر'],
        'length'=>['brief'=>'متن کوتاه‌تر','deep'=>'توضیح فنی بیشتر'],
        'graphic'=>['quiet'=>'طرح خلوت‌تر','strong'=>'تیتر پررنگ‌تر'],
        'hook'=>['show'=>'شروع با خروجی واقعی','ask'=>'شروع با پرسش'],
        'closing'=>['soft'=>'دعوت ملایم به اقدام','direct'=>'دعوت مستقیم به خرید'],
        'visual'=>['screen'=>'نمای واقعی محیط','diagram'=>'آموزش تصویری مرحله‌ای'],
    ];
    public const STATES = ['waiting'=>'منتظر نظر شما','approved'=>'تأیید مالک','changes'=>'نیاز به اصلاح','rejected'=>'رد شده','withdrawn'=>'تأیید پس گرفته شد','stale'=>'بازبینی دوباره','done'=>'انجام شد'];
    public const METRICS = ['reach'=>'دسترسی','visits'=>'نشست‌ها','signups'=>'ثبت‌نام','buyers'=>'مشتری جدید','spend'=>'هزینهٔ رسانه به تومان','margin'=>'سهم سود ۳۰روزه قبل از تبلیغ به تومان'];
    private const OPTIONS = ['brand'=>['palette'=>'ocean','tone'=>'warm'],'template'=>['layout'=>'demo']];
    private const POSTS = ['title','caption','cta','channel','product','locale','date','kind','assets'];

    public static function items(array $s): array
    {
        $seeds=self::seeds();
        $items=self::OPTIONS+$seeds;
        foreach ([
            '02'=>'فکر می‌کنی این تصویر روی چه دستگاهی ساخته شده؟',
            '03'=>'موقع انتخاب کارت، اول سراغ کدام مشخصات می‌روی؟',
            '04'=>'تا حالا وسط ساخت تصویر، حافظهٔ کارتت پر شده؟',
            '06'=>'قبل از پایان پروژه، خروجی و گردش‌کارت را ذخیره کردی؟',
            '08'=>'اولین چیزی که در نوت‌بوک خودت اجرا می‌کنی چیست؟',
            '09'=>'محیط تست تو بیشتر به حافظه نیاز دارد یا پردازنده؟',
            '10'=>'شارژ حساب و هزینهٔ مصرف چه فرقی دارند؟',
            '12'=>'با تغییر ابعاد همین تصویر، مصرف حافظه چه تغییری می‌کند؟',
            '15'=>'دوست داری کدام بخش اجرای تصویر را از نزدیک ببینی؟',
            '16'=>'پیش از شروع پروژه، مهم‌ترین سؤال تو چیست؟',
            '17'=>'برای بررسی نسخهٔ تازه، چند ساعت محیط تست لازم داری؟',
            '19'=>'اگر کارت اول موجود نبود، چطور گزینهٔ دوم را انتخاب می‌کنی؟',
            '22'=>'اول خروجی را ببینی یا مراحل کار را؟',
            '23'=>'مدل، ابعاد، حافظه یا زمان اجرا؟ کدام را ثبت می‌کنی؟',
            '24'=>'دربارهٔ اجرای دوبارهٔ پروژه چه سؤالی داری؟',
            '25'=>'محیط تستت چند ساعت در ماه روشن می‌ماند؟',
        ] as $day=>$question) {
            $items['s'.$day]=array_replace($seeds['d'.$day],['kind'=>'story','channel'=>'instagram','locale'=>'fa',
                'owner'=>'نیلا و درسا','title'=>$question,'caption'=>$question,'cta'=>'جزئیات را ببین',
                'body'=>'یک قاب عمودی، یک پرسش و لینک مستقل. هم‌رنگ پست اصلی باشد و پاسخ مخاطب را بازنشر نکنید.']);
        }
        $items+=($s['marketing']['extra']??[]);
        foreach ($items as $k=>&$v) {
            $fields=isset(self::OPTIONS[$k])?array_keys(self::OPTIONS[$k]):self::POSTS;
            $v=array_replace($v,array_intersect_key($s['marketing']['rows'][$k]['data']??[],array_flip($fields)));
        }
        unset($v);
        return $items;
    }

    /** Cascade version changes even on revoke and re-approve of identical bytes. */
    public static function inspect(array $s): array
    {
        $view=__DIR__.'/../../../resources/views/admin/araz-marketing.blade.php';
        $edition=[self::EDITION,hash_file('sha256',__FILE__),hash_file('sha256',$view)];
        abort_unless($edition[1] && $edition[2],503);
        $out=[];
        foreach (self::items($s) as $key=>$v) {
            $r=$s['marketing']['rows'][$key]??[];
            $prior=match ($key) {
                'brand'=>null,'template'=>'brand',default=>($v['kind']==='ops'?null:'template'),
            };
            $version=hash('sha256',json_encode([$edition,$key,$r['seq']??0,$v,
                $prior===null?null:$out[$prior]['version']],JSON_THROW_ON_ERROR));
            $status=$r['status']??'waiting';
            if ($status==='approved' && ($r['signed']??null)!==$version) $status='stale';
            $open=$prior===null || $out[$prior]['status']==='approved';
            if (!$open && $status==='approved') $status='stale';
            $out[$key]=['data'=>$v,'status'=>$status,'version'=>$version,'open'=>$open,
                'content'=>hash('sha256',json_encode([$edition,$v,$prior===null?null:$out[$prior]['version']],JSON_THROW_ON_ERROR)),
                'seq'=>$r['seq']??0,'reviewer'=>$r['reviewer']??null,'at'=>$r['at']??null];
        }
        return $out;
    }

    public static function link(array $v,string $item,string $version): string
    {
        $base='https://servernet.cloud'.($v['locale']==='fa'?'':'/'.$v['locale']);
        return $base.($v['product']==='gpu'?'/gpu':'/vps/hourly').'?'.http_build_query([
            'utm_source'=>$v['channel'],'utm_medium'=>'social','utm_campaign'=>'sn_30d_261230_'.$v['product'].'_'.$v['locale'],
            'utm_content'=>$v['kind'].'_'.$item.'_'.substr($version,0,10),
        ]);
    }

    /** Free-form comments, uploads, edits, metrics and identities never enter a model prompt. */
    public static function style(array $s): array
    {
        $out=[];
        foreach (self::TAGS as $group=>$allowed) {
            $key=$s['marketing']['preferences'][$group]??'';
            if (isset($allowed[$key])) $out[$group]=$allowed[$key];
        }
        $rows=self::inspect($s);
        if ($rows['brand']['status']==='approved') {
            $out['palette']=self::PALETTES[$rows['brand']['data']['palette']][0];
            $out['tone']=self::TONES[$rows['brand']['data']['tone']];
        }
        if ($rows['template']['status']==='approved') $out['layout']=self::LAYOUTS[$rows['template']['data']['layout']];
        return $out;
    }

    /** Attach a reviewed suggestion to a day without creating additional periodic calls. */
    public static function target(array $s,string $day): ?string
    {
        $next=[];
        foreach (self::inspect($s) as $id=>$row) {
            $v=$row['data'];
            if (isset(self::OPTIONS[$id]) || $v['kind']==='ops' || in_array($row['status'],['approved','rejected'],true)) continue;
            if ($v['date']>=$day) $next[$id]=$v['date'];
        }
        asort($next);
        return array_key_first($next);
    }

    public static function guidance(array $s,array $job): array
    {
        $style=self::style($s);
        $id=$job['marketing_item']??null;
        $out=['owner_style'=>$style,'manual_review'=>'Draft proposals only. Owner must review brand, template and each final post. No external actions.'];
        $row=self::items($s);
        if (!empty($job['correction']) && isset(self::OPTIONS[$id])) {
            $out['assignment']=['format'=>$id,'product'=>'gpu','language'=>'fa',
                'topic'=>$id==='brand'?'راهنمای رنگ و لحن':'چهار قاب مستقل',
                'direction'=>'carbon black, orange highlight, glass, photorealistic GPU, short formal question, soft invitation',
                'sizes'=>array_column(self::FRAMES,1)];
        } elseif ($id && isset($row[$id])) {
            $v=$row[$id];
            $out['assignment']=['format'=>$v['kind'],'channel'=>$v['channel'],'product'=>$v['product'],'language'=>$v['locale'],
                'topic'=>self::items([])[$id]['title']??'معرفی کاربرد محصول در یک پروژه واقعی'];
        }
        return $out;
    }

    public static function rules(): array
    {
        return [
            'item'=>'required|string|max:24','version'=>'required|string|size:64',
            'op'=>'required|string|in:save,approve,changes,rejected,withdrawn,done,measure,clone,assign,reset',
            'palette'=>['sometimes',Rule::in(array_keys(self::PALETTES)),'string'],
            'tone'=>['sometimes',Rule::in(array_keys(self::TONES)),'string'],
            'layout'=>['sometimes',Rule::in(array_keys(self::LAYOUTS)),'string'],
            'frames'=>'sometimes|array|max:4',
            'frames.*'=>['string','distinct:strict',Rule::in(array_keys(self::FRAMES))],
            'kind'=>'sometimes|string|in:slide,reel,story,linkedin','title'=>'sometimes|required|string|max:120',
            'caption'=>'sometimes|required|string|max:1900','cta'=>'sometimes|required|string|max:160',
            'channel'=>['sometimes','string',Rule::in(array_keys(self::CHANNELS))],
            'locale'=>'sometimes|string|in:fa,en,tr,az,ru,fr,ar','product'=>'sometimes|string|in:gpu,vps',
            'date'=>'sometimes|date_format:Y-m-d','note'=>'nullable|string|max:400',
            'tags'=>'sometimes|array|max:6','tags.*'=>'nullable|string|max:20',
            'checked'=>'sometimes|accepted','clear'=>'sometimes|accepted',
            'media'=>'sometimes|array|max:6','media.*'=>'file|mimetypes:image/jpeg,image/png,video/mp4|max:16384',
            'stats'=>'sometimes|array|max:6','stats.*'=>'nullable|integer|between:0,100000000000',
            'stats.margin'=>'nullable|integer|between:-100000000000,100000000000',
        ];
    }

    private static function check(bool $ok,string $message='مقادیر فرم کامل نیست.'): void
    {
        if (!$ok) throw ValidationException::withMessages(['marketing'=>$message]);
    }

    private static function mediaPath(Board $board,string $digest): string
    {
        abort_unless(preg_match('/\A[a-f0-9]{64}\z/',$digest),404);
        $folder=$board->dir.'/marketing-assets';
        if (!is_dir($folder)) self::check(mkdir($folder,0700),'ساخت پوشهٔ خصوصی ممکن نشد.');
        abort_if(is_link($folder) || (fileperms($folder)&0077) || is_link($folder.'/'.$digest),403);
        return $folder.'/'.$digest;
    }

    private static function storeMedia(Board $board,array $files): array
    {
        $result=[];
        foreach ($files as $file) {
            $mime=$file->getMimeType();
            $size=$file->getSize();
            self::check(in_array($mime,['image/png','image/jpeg','image/webp','video/mp4'],true) && $size>0 && $size<=16777216);
            if ($mime!=='video/mp4') {
                $info=@getimagesize($file->getPathname());
                self::check($info && $info['mime']===$mime && $info[0]*$info[1]<=25000000,'تصویر معتبر نیست یا بیش از حد بزرگ است.');
            }
            $digest=hash_file('sha256',$file->getPathname());
            $path=self::mediaPath($board,$digest);
            if (!is_file($path)) {
                $usage=0;
                foreach (new \DirectoryIterator(dirname($path)) as $entry) if ($entry->isFile()) $usage+=$entry->getSize();
                self::check($usage+$size<=256*1024*1024,'فضای نگهداری خصوصی پر شده است.');
                $temp=$path.'.'.bin2hex(random_bytes(6));
                try {
                    self::check(copy($file->getPathname(),$temp) && chmod($temp,0600) &&
                        hash_file('sha256',$temp)===$digest && rename($temp,$path),'ذخیرهٔ فایل کامل نشد.');
                } finally { if (is_file($temp)) unlink($temp); }
            }
            self::check(hash_file('sha256',$path)===$digest,'فایل تغییر کرده است.');
            $result[]=['hash'=>$digest,'mime'=>$mime];
        }
        return $result;
    }

    public static function picture(Board $board,$file): array
    {
        self::check(in_array($file->getMimeType(),['image/jpeg','image/png','image/webp'],true) && $file->getSize()<=5242880);
        return self::storeMedia($board,[$file])[0];
    }

    public static function file(Board $board,array $s,string $id,string $digest)
    {
        $assets=str_starts_with($id,'chat:') ? [$s['jobs'][substr($id,5)]['picture']??[]] : (self::items($s)[$id]['assets']??[]);
        foreach ($assets as $asset) {
            if (!$asset) continue;
            if ($digest!==$asset['hash']) continue;
            $path=self::mediaPath($board,$digest);
            abort_unless(is_file($path) && hash_file('sha256',$path)===$digest,404);
            $file=response()->file($path,['Content-Type'=>$asset['mime'],'X-Content-Type-Options'=>'nosniff',
                'Content-Security-Policy'=>"default-src 'none'; sandbox",'X-Robots-Tag'=>'noindex, nofollow']);
            $file->headers->set('Cache-Control','private, no-store');
            return $file;
        }
        abort(404);
    }

    /** Always called inside Board::transact after the web owner guard. */
    public static function change(Board $board,array &$s,array $d,int $owner): string
    {
        $id=$d['item'];
        $op=$d['op'];
        $rows=self::inspect($s);
        $row=$rows[$id]??null;
        abort_unless($row,404);
        $v=$row['data'];
        $post=!isset(self::OPTIONS[$id]) && $v['kind']!=='ops';
        $internal=($v['kind']??null)==='ops';
        $review=in_array($op,['approve','changes','rejected','withdrawn'],true);
        $m=&$s['marketing'];
        $r=&$m['rows'][$id];
        $stamp=self::stamp($s,$id,$row);
        abort_unless(hash_equals($stamp,$d['version']),409,'این فرم قدیمی است. صفحه را تازه کنید.');
        $now=now()->timestamp;
        $event=['item'=>$id,'op'=>$op,'at'=>$now,'owner'=>$owner,'previous'=>$row['version']];
        if ($op==='done') {
            self::check($internal && $row['status']!=='done');
            $r['status']='done';
        } elseif ($op==='save') {
            self::check(!$internal);
            $required=$post?array_diff(self::POSTS,['assets']):array_keys(self::OPTIONS[$id]);
            self::check(!array_diff($required,array_keys($d)));
            $data=array_intersect_key($d,array_flip($required));
            if ($post) {
                if (!empty($d['media'])) {
                    self::check(empty($d['clear']),'حذف و جایگزینی فایل را هم‌زمان انتخاب نکنید.');
                    $data['assets']=self::storeMedia($board,$d['media']);
                } else $data['assets']=empty($d['clear'])?($v['assets']??[]):[];
            }
            $r['data']=$data;
            $r['status']='waiting';
        } elseif ($op==='clone') {
            self::check($post && isset($d['date']) && count($m['extra']??[])<120);
            $new='p'.bin2hex(random_bytes(6));
            $m['extra'][$new]=array_replace($v,['date'=>$d['date'],'assets'=>[]]);
            $event['copy']=$new;
        } elseif ($op==='measure') {
            self::check($post && $row['status']==='approved' && !empty($d['stats']));
            $values=array_intersect_key($d['stats'],self::METRICS);
            self::check(count($values)===count(self::METRICS));
            $stats=['at'=>$now,'version'=>$row['version'],'values'=>$values];
            $m['results'][$id]=$stats;
            $event['report']=$stats;
        } elseif ($op==='assign') {
            self::check($post && $s['active'] && !in_array($row['status'],['approved','rejected'],true));
            foreach (['social','media'] as $role) {
                self::check(Board::enabled($s,$role),'ابتدا هر دو مدیر را فعال کنید.');
                foreach ($s['jobs'] as $j) {
                    if ($j['role']!==$role) continue;
                    self::check(!(($j['state']==='unknown' && !isset($j['reconciled'])) ||
                        (($j['marketing_item']??null)===$id && in_array($j['state'],['queued','revision','running'],true))),
                        'مأموریت در جریان است یا مصرف یکی از مدیران نیازمند رسیدگی است.');
                }
            }
            foreach (['social','media'] as $role) {
                $task=Board::enqueue($s,$role,self::brief($role),'marketing-'.$role.'-'.$stamp);
                $s['jobs'][$task]['marketing_item']=$id;
                $event['jobs'][]=$task;
            }
        } elseif ($op==='reset') {
            self::check($id==='brand' && !empty($d['checked']));
            $m['preferences']=[];
        } elseif ($review) {
            self::check(!$internal);
            $current=$row['status']==='approved';
            self::check(($op==='withdrawn')===$current,'وضعیت نسخه تغییر کرده است.');
            if ($op==='approve') {
                self::check($row['open'] && !in_array($row['status'],['rejected','changes'],true),
                    'ابتدا مرحلهٔ قبلی یا اصلاح خواسته‌شده را تکمیل کنید.');
                self::check(!empty($d['checked']),'ابتدا نسخهٔ نمایش‌داده‌شده را بررسی کنید.');
                if ($id==='template' && $v['layout']==='glass') {
                    $frames=$d['frames']??[];
                    self::check(count($frames)===count(self::FRAMES) && !array_diff(array_keys(self::FRAMES),$frames),
                        'پیش از تأیید قالب شیشه‌ای، هر چهار اندازه را بررسی و انتخاب کنید.');
                    $event['frames']=array_keys(self::FRAMES);
                }
                if ($post) {
                    $assets=$v['assets']??[];
                    $video=count(array_filter($assets,fn($a)=>$a['mime']==='video/mp4'));
                    self::check(match ($v['kind']) {
                        'story'=>count($assets)===1,
                        'reel'=>count($assets)===1 && $video===1,
                        'slide'=>count($assets)>=2 && $video===0,
                        default=>$video===0 || count($assets)===1,
                    },'استوری یک فایل، ریلز یک ویدیو و پست اسلایدی حداقل دو تصویر نهایی لازم دارد.');
                    foreach ($assets as $a) {
                        $path=self::mediaPath($board,$a['hash']);
                        self::check(is_file($path) && hash_file('sha256',$path)===$a['hash'],'فایل موجود نیست یا تغییر کرده است.');
                    }
                }
            }
            if ($op==='changes' || $op==='rejected') self::check(trim($d['note']??'')!=='' || array_filter($d['tags']??[]),
                'یک ترجیح انتخاب کنید یا دلیل اصلاح را بنویسید.');
            foreach ($d['tags']??[] as $group=>$key) {
                if (!$key) continue;
                self::check(isset(self::TAGS[$group][$key]));
                $m['preferences'][$group]=$key;
                $event['tags'][$group]=self::TAGS[$group][$key];
            }
            $r['status']=$op==='approve'?'approved':$op;
            $event['note']=$d['note']??'';
        } else abort(422);
        if ($review || in_array($op,['save','done'],true)) {
            $r['seq']=1+$row['seq'];
            $r['at']=$now;
            $r['reviewer']=$owner;
            unset($r['signed']);
            $event['data']=$v;
            if ($op==='approve') $r['signed']=self::inspect($s)[$id]['version'];
        }
        $r['events']=($r['events']??0)+1;
        $event['current']=self::inspect($s)[$id]['version'];
        $m['history'][]=$event;
        if ($op==='changes' && isset(self::OPTIONS[$id])) Flow::dispatch($s);
        return $event['copy']??$id;
    }

    public static function stamp(array $s,string $id,array $row): string
    {
        return hash('sha256',$row['version'].'|'.($s['marketing']['rows'][$id]['events']??0));
    }

    public static function brief(string $role): string
    {
        return $role==='social'
            ?'برای موضوع تقویم اجتماعی با توجه به سرنخ‌های تازه و سلیقهٔ مشخص‌شده، یک شروع جذاب، متن کوتاه و دعوت به اقدام متناسب با مخاطب پیشنهاد کن. فقط پیش‌نویس داخلی و بدون انتشار.'
            :'برای موضوع تقویم اجتماعی یک طرح تصویری با ترکیب‌بندی، متن روی قاب و یک آزمون خوانایی موبایل مطابق سلیقهٔ مشخص‌شده بده. فقط پیش‌نویس داخلی و بدون انتشار.';
    }

    public static function seeds(): array
    {
        return [
            'd01'=>[
                'date'=>'2026-12-30', 'kind'=>'ops', 'owner'=>'نیلا و آرمان',
                'title'=>'اولین پست چه مسیری تا خرید دارد؟',
                'body'=>'حساب‌های رسمی و دسترسی به آمار را بررسی کنید. بدون پرداخت واقعی، شناسهٔ لینک آزمایشی را تا تحویل و اولین مصرف دنبال کنید. برای برند و قالب از مالک نظر بگیرید.',
                'caption'=>'',
                'cta'=>'ثبت نتیجهٔ آزمون و موارد نامعلوم',
                'product'=>'gpu', 'channel'=>'internal', 'locale'=>'fa',
            ],
            'd02'=>[
                'date'=>'2026-12-31', 'kind'=>'reel', 'owner'=>'درسا و نیلا',
                'title'=>'این تصویر روی کدام دستگاه ساخته شد؟',
                'body'=>'با خروجی واقعی چراغ رومیزی شروع کنید. به اجرای همان پروژه در ComfyUI برگردید. هر برش زمانی را روی تصویر مشخص کنید. این نسخهٔ الف است.',
                'caption'=>'این تصویر کجا ساخته می‌شه؟ یک چراغ سفالی آبی روی میز چوبی، با نور صبح. برای ساختنش در ComfyUI می‌تونی از لپ‌تاپت پروژه رو مدیریت کنی و پردازش تصویر رو به GPU ساعتی بسپری.',
                'cta'=>'حافظهٔ کارت‌ها را در صفحهٔ GPU سرورنت مقایسه کن.',
                'product'=>'gpu', 'channel'=>'instagram', 'locale'=>'fa',
            ],
            'd03'=>[
                'date'=>'2027-01-01', 'kind'=>'slide', 'owner'=>'آرتین و درسا',
                'title'=>'سه یادداشت قبل از اجارهٔ GPU',
                'body'=>'سه اسلاید دربارهٔ مدل، ابعاد خروجی و اوج مصرف حافظه بسازید. اسلاید آخر یک برگهٔ خالی قابل ذخیره باشد. نسخهٔ مخصوص X به بازبینی جداگانه نیاز دارد.',
                'caption'=>'قبل از انتخاب کارت، اسم و نسخهٔ مدل، اندازهٔ تصویر نهایی و بیشترین حافظه‌ای که در اجرای آزمایشی دیدی رو کنار هم بنویس. اگه هنوز تست نکردی، جای عدد رو خالی بذار.',
                'cta'=>'این برگه را برای تست بعدی ذخیره کن.',
                'product'=>'gpu', 'channel'=>'instagram', 'locale'=>'fa',
            ],
            'd04'=>[
                'date'=>'2027-01-02', 'kind'=>'reel', 'owner'=>'درسا و نیلا',
                'title'=>'مدل روی کارتت جا نمی‌شود؟',
                'body'=>'نسخهٔ ب را با مشکل حافظه شروع کنید. باقی ویدیو، ساعت و مقصد مثل روز دوم باشد. برچسب لینک را عوض کنید. تفاوت دو روز را در تفسیر لحاظ کنید.',
                'caption'=>'مدل روی کارتت جا نمی‌شه؟ یک چراغ سفالی آبی روی میز چوبی، با نور صبح. برای ساختنش در ComfyUI می‌تونی از لپ‌تاپت پروژه رو مدیریت کنی و پردازش تصویر رو به GPU ساعتی بسپری.',
                'cta'=>'حافظهٔ کارت‌ها را در صفحهٔ GPU سرورنت مقایسه کن.',
                'product'=>'gpu', 'channel'=>'instagram', 'locale'=>'fa',
            ],
            'd05'=>[
                'date'=>'2027-01-03', 'kind'=>'linkedin', 'owner'=>'نیلا و آرمان',
                'title'=>'برای یک تغییر کوچک، چند ساعت محیط تست لازم است؟',
                'body'=>'یک نمونهٔ فرضی از آزمایش نسخهٔ جدید فروشگاه بنویسید. زمان آماده‌سازی، تست و خروجی گرفتن را تفکیک کنید.',
                'caption'=>'قرار است فقط فرم ثبت سفارش را پیش از انتشار امتحان کنید؟ زمان نصب نسخه، آماده‌سازی دادهٔ آزمایشی و بررسی خطاها را هم به مدت تست اضافه کنید. حالا می‌توانید برای عمر محیط آزمایشی تصمیم بگیرید.',
                'cta'=>'شرایط VPS ساعتی سرورنت را برای تست بعدی بررسی کنید.',
                'product'=>'vps', 'channel'=>'linkedin', 'locale'=>'fa',
            ],
            'd06'=>[
                'date'=>'2027-01-04', 'kind'=>'reel', 'owner'=>'درسا و رها',
                'title'=>'بعد از ساخت تصویر، کدام فایل‌ها را نگه دارم؟',
                'body'=>'تصویر و گردش‌کار نمونه را در فضای جداگانه ذخیره و باز کنید. وابستگی‌ها را با دادهٔ آزمایشی نشان دهید.',
                'caption'=>'اگه فردا مشتری رنگ زمینه رو عوض کنه، فایل نهایی به‌تنهایی کافیه؟ کنار تصویر، گردش‌کار ComfyUI و فهرست مدل‌ها و افزونه‌های لازم رو هم نگه دار.',
                'cta'=>'قبل از پایان کار، فایل ذخیره‌شده را دوباره باز کن.',
                'product'=>'gpu', 'channel'=>'instagram', 'locale'=>'fa',
            ],
            'd07'=>[
                'date'=>'2027-01-05', 'kind'=>'ops', 'owner'=>'آراز و نیلا',
                'title'=>'کدام شروع، مخاطب تازه آورد؟',
                'body'=>'بعد از گذشت ۷۲ ساعت کامل از هر نسخه، دسترسی به غیردنبال‌کنندگان، ورودی لینک و پرسش مرتبط را مقایسه کنید. دادهٔ ناکافی را مشخص کنید.',
                'caption'=>'',
                'cta'=>'انتخاب نسخهٔ بعدی یا درخواست دادهٔ بیشتر',
                'product'=>'gpu', 'channel'=>'internal', 'locale'=>'fa',
            ],
            'd08'=>[
                'date'=>'2027-01-06', 'kind'=>'reel', 'owner'=>'درسا و آرتین',
                'title'=>'از نوت‌بوک خالی تا اولین نمودار',
                'body'=>'در Jupyter با دادهٔ ساختگی یک نمودار بسازید. روی سلول و نمودار مکث کنید. نسخهٔ ترکی را در صورت نیاز جداگانه برای تأیید آماده کنید.',
                'caption'=>'برای امتحان کردن یک نوت‌بوک Jupyter از کجا شروع کنیم؟ چند ردیف دادهٔ نمونه بساز، یک نمودار بکش و خروجی رو ذخیره کن. حالا مسیر ورود و خروج داده رو برای پروژهٔ اصلی می‌شناسی.',
                'cta'=>'محیط‌های آمادهٔ GPU سرورنت را ببین.',
                'product'=>'gpu', 'channel'=>'instagram', 'locale'=>'fa',
            ],
            'd09'=>[
                'date'=>'2027-01-07', 'kind'=>'slide', 'owner'=>'آرتین و آرمان',
                'title'=>'برای تست نرم‌افزار چقدر سرور لازم است؟',
                'body'=>'از پیش‌نویس انتخاب منابع، یک مثال برای تست ورود و یک مثال برای پردازش فایل بسازید. موجودی روز را پیش از پیشنهاد هر پلن بررسی کنید.',
                'caption'=>'تست ورود به سایت و پردازش یک پوشه عکس از سرور انتظارات متفاوتی دارن. قبل از انتخاب پلن، یک ورودی نمونه آماده کن و مصرف حافظه، پردازنده و فضای دیسک رو ثبت کن.',
                'cta'=>'منابع پلن‌های ساعتی را با نیاز تست خودت مقایسه کن.',
                'product'=>'vps', 'channel'=>'instagram', 'locale'=>'fa',
            ],
            'd10'=>[
                'date'=>'2027-01-08', 'kind'=>'reel', 'owner'=>'درسا و آرمان',
                'title'=>'شارژ کیف پول با هزینهٔ تست چه فرقی دارد؟',
                'body'=>'در یک صورت‌حساب ساختگی، شارژ را از ردیف‌های مصرف تفکیک کنید. برچسب نمونه روی تمام قاب‌ها باشد.',
                'caption'=>'برای حساب کردن هزینهٔ یک تست، از روی مبلغ شارژ کیف پول حدس نزن. ردیف‌های مصرف همون سرویس رو از شروع تا پایان تست کنار هم بذار و هزینه‌های جانبی رو هم بررسی کن.',
                'cta'=>'شرایط محاسبهٔ مصرف سرور ساعتی را بخوان.',
                'product'=>'vps', 'channel'=>'instagram', 'locale'=>'fa',
            ],
            'd11'=>[
                'date'=>'2027-01-09', 'kind'=>'linkedin', 'owner'=>'نیلا و آرتین',
                'title'=>'برای مقایسهٔ دو اجرای GPU چه چیزی را ثبت کنیم؟',
                'body'=>'فرم ثبت مشخصات دو اجرا را نمایش دهید. تنها در صورت داشتن شاهد قابل‌انتشار، اندازه‌گیری واقعی را اضافه کنید.',
                'caption'=>'اگر دو نفر در تیم شما یک مدل را با اندازه‌های متفاوت تصویر اجرا کنند، چطور دو نتیجه را مقایسه می‌کنید؟ نسخهٔ مدل، ابعاد، تعداد تصویر در هر اجرا و اوج حافظه را برای هر دو ثبت کنید. هر بار یک متغیر را تغییر دهید.',
                'cta'=>'این الگو را برای آزمایش بعدی تیم ذخیره کنید.',
                'product'=>'gpu', 'channel'=>'linkedin', 'locale'=>'fa',
            ],
            'd12'=>[
                'date'=>'2027-01-10', 'kind'=>'reel', 'owner'=>'درسا و نیلا',
                'title'=>'همان تصویر با ابعادی متفاوت',
                'body'=>'دو خروجی از یک گردش‌کار نمایش دهید و فقط تغییر ابعاد را علامت بزنید. نتیجه را به همهٔ مدل‌ها تعمیم ندهید.',
                'caption'=>'برای یک بنر عریض و یک تصویر مربعی از یک مدل استفاده می‌کنی؟ ابعاد هر دو رو جداگانه امتحان کن و اوج مصرف حافظه رو کنار هر خروجی بنویس. نتیجهٔ یکی رو به دیگری تعمیم نده.',
                'cta'=>'حافظهٔ کارت‌های GPU را برای ابعاد پروژه‌ات مقایسه کن.',
                'product'=>'gpu', 'channel'=>'instagram', 'locale'=>'fa',
            ],
            'd13'=>[
                'date'=>'2027-01-11', 'kind'=>'ops', 'owner'=>'نیلا و سامان',
                'title'=>'مخاطب کدام مدرس به محصول ما نیاز دارد؟',
                'body'=>'سه گزینه را از نظر تناسب مخاطب، کیفیت پرسش‌ها، شواهد بازدید و امکان رهگیری بسنجید. فقط دادهٔ عمومی و مدارک موجود را به کار ببرید.',
                'caption'=>'',
                'cta'=>'فهرست کوتاه و پیش‌نویس همکاری، بدون ارسال',
                'product'=>'gpu', 'channel'=>'internal', 'locale'=>'fa',
            ],
            'd14'=>[
                'date'=>'2027-01-12', 'kind'=>'ops', 'owner'=>'آراز و سامان',
                'title'=>'برای آزمون تبلیغ پولی آماده‌ایم؟',
                'body'=>'انتساب آزمایشی، حاشیهٔ واقعی و ظرفیت را بررسی کنید. برآورد هزینهٔ هر جایگاه را جدا از تأیید محتوای آن به مالک ارائه دهید.',
                'caption'=>'',
                'cta'=>'تصمیم مالک دربارهٔ پیشنهاد و سقف هزینه',
                'product'=>'gpu', 'channel'=>'internal', 'locale'=>'fa',
            ],
            'd15'=>[
                'date'=>'2027-01-13', 'kind'=>'reel', 'owner'=>'نیلا و درسا',
                'title'=>'یک طراح چگونه از روی لپ‌تاپ خروجی می‌گیرد؟',
                'body'=>'با یک نمونهٔ تازه اجرای واقعی را ضبط کنید. برای هرگونه همکاری، افشای تبلیغ، لینک مستقل و تأیید جداگانهٔ متن، تصویر و هزینه ضروری است.',
                'caption'=>'فرض کن برای یک محصول باید سه پس‌زمینه پیشنهاد بدی. در ComfyUI ترکیب محصول رو ثابت نگه دار و هر بار فقط پس‌زمینه رو عوض کن. اجرای گردش‌کار رو می‌تونی به GPU ساعتی بسپری.',
                'cta'=>'گزینه‌های اجرای پروژه روی GPU ساعتی را ببین.',
                'product'=>'gpu', 'channel'=>'instagram', 'locale'=>'fa',
            ],
            'd16'=>[
                'date'=>'2027-01-14', 'kind'=>'slide', 'owner'=>'رها و درسا',
                'title'=>'پنج سؤال قبل از اولین پروژه',
                'body'=>'برای هر سؤال یک اسلاید با مثال بی‌نام بسازید. دربارهٔ ظرفیت و هزینه فقط به مشخصات جاری همان محصول تکیه کنید.',
                'caption'=>'کارت موردنیازم موجوده؟ مدل من با کدوم محیط اجرا می‌شه؟ فایل‌ها رو چطور منتقل کنم؟ هزینه چطور حساب می‌شه؟ در پایان، کجا خروجی بگیرم؟',
                'cta'=>'کدام سؤال برایت مهم‌تر است؟ اطلاعات حساب را ننویس.',
                'product'=>'gpu', 'channel'=>'instagram', 'locale'=>'fa',
            ],
            'd17'=>[
                'date'=>'2027-01-15', 'kind'=>'reel', 'owner'=>'آرمان و درسا',
                'title'=>'برای تست یک تغییر، سرور را تا کی لازم دارم؟',
                'body'=>'با یک محیط نمایشی، آماده‌سازی، آزمایش، ثبت گزارش و بررسی شرایط پایان سرویس را نشان دهید. از سرویس مشتری استفاده نکنید.',
                'caption'=>'اگه تست تموم شده ولی هنوز گزارش خطا رو نگرفتی، یه مرحله مونده. قبل از پایان محیط آزمایشی، گزارش رو ذخیره کن و مطمئن شو نسخهٔ ذخیره‌شده باز می‌شه.',
                'cta'=>'شرایط پایان سرویس ساعتی را پیش از شروع تست بخوان.',
                'product'=>'vps', 'channel'=>'instagram', 'locale'=>'fa',
            ],
            'd18'=>[
                'date'=>'2027-01-16', 'kind'=>'linkedin', 'owner'=>'نیلا و آرمان',
                'title'=>'Can your teammate repeat the same test?',
                'body'=>'برای مخاطب فنی یک نمونهٔ انگلیسی از تکرار آزمون با ورودی ثابت آماده کنید. از دادهٔ ساختگی و مقصد انگلیسی استفاده کنید.',
                'caption'=>'A teammate should be able to repeat your checkout test without guessing what changed. Record the build, use the same sample cart and list the expected result. Save the logs before retiring the test environment.',
                'cta'=>'Compare hourly VPS options for your next staging run.',
                'product'=>'vps', 'channel'=>'linkedin', 'locale'=>'en',
            ],
            'd19'=>[
                'date'=>'2027-01-17', 'kind'=>'reel', 'owner'=>'درسا و رها',
                'title'=>'اگر کارت دلخواهم موجود نبود چه کنم؟',
                'body'=>'مسیر بررسی ظرفیت و گزینه‌های جایگزین را از نمای عمومی نشان دهید. موجودی را تضمین نکنید.',
                'caption'=>'کارت دلخواهت موجود نیست؟ اول حداقل حافظهٔ لازم و سازگاری محیط رو بنویس. بعد کارت‌های موجود رو با همین دو شرط بررسی کن و نرخ هر گزینه رو جدا ببین.',
                'cta'=>'ظرفیت فعلی را در صفحهٔ GPU سرورنت ببین.',
                'product'=>'gpu', 'channel'=>'instagram', 'locale'=>'fa',
            ],
            'd20'=>[
                'date'=>'2027-01-18', 'kind'=>'ops', 'owner'=>'نیلا و رها',
                'title'=>'کجای پروژه به راهنمایی نیاز دارید؟',
                'body'=>'طرح استوری دربارهٔ مدل، اجرا و ذخیرهٔ خروجی را برای بازبینی تهیه کنید. پرسش‌های بی‌نام را دسته‌بندی کنید. مسائل شخصی را عمومی نکنید.',
                'caption'=>'',
                'cta'=>'انتخاب یک موضوع برای ویدیوی بعدی',
                'product'=>'gpu', 'channel'=>'internal', 'locale'=>'fa',
            ],
            'd21'=>[
                'date'=>'2027-01-19', 'kind'=>'ops', 'owner'=>'آراز و آیلین',
                'title'=>'برای موج دوم چه ظرفیتی داریم؟',
                'body'=>'کیفیت ورود، خطاهای خرید، موجودی و توان پاسخ‌گویی را مرور کنید. تا تکمیل بازهٔ سنجش یا رفع مشکل تحویل، پیشنهاد هزینهٔ بعدی را نگه دارید.',
                'caption'=>'',
                'cta'=>'گزارش ظرفیت و نیاز به اصلاح',
                'product'=>'gpu', 'channel'=>'internal', 'locale'=>'fa',
            ],
            'd22'=>[
                'date'=>'2027-01-20', 'kind'=>'reel', 'owner'=>'درسا و نیلا',
                'title'=>'پیش‌نمایش یک طرح، پیش از خروجی نهایی',
                'body'=>'برای نمونهٔ جدید از شروع برتر استفاده کنید. طرح اولیه و خروجی نهایی را با مجوز استفاده و برچسب ابعاد نمایش دهید.',
                'caption'=>'قبل از خروجی نهایی یک پوستر، ترکیب‌بندی رو در ابعاد کوچک امتحان کن. وقتی چیدمان رو پسندیدی، در ابعاد مقصد هم یک نمونه بگیر و جزئیات رو بررسی کن.',
                'cta'=>'برای اجرای نمونه، مشخصات کارت‌ها را بررسی کن.',
                'product'=>'gpu', 'channel'=>'instagram', 'locale'=>'fa',
            ],
            'd23'=>[
                'date'=>'2027-01-21', 'kind'=>'slide', 'owner'=>'نیلا و سامان',
                'title'=>'برگهٔ انتخاب کارت برای یک پروژهٔ واقعی',
                'body'=>'فرم ثبت مدل، ابعاد، حافظه و مدت تست بسازید. پیشنهاد رسانهٔ دوم را فقط بعد از تکمیل بازهٔ اول و بررسی هزینه جداگانه به مالک بدهید.',
                'caption'=>'برای انتخاب کارت پروژهٔ بعدی، این چهار مورد رو از اجرای امروز نگه دار. کدوم مدل بود؟ خروجی چه ابعادی داشت؟ بیشترین مصرف حافظه چقدر شد؟ اجرا چقدر طول کشید؟',
                'cta'=>'یک نسخه از برگه را برای هر اجرا ذخیره کن.',
                'product'=>'gpu', 'channel'=>'instagram', 'locale'=>'fa',
            ],
            'd24'=>[
                'date'=>'2027-01-22', 'kind'=>'reel', 'owner'=>'رها و درسا',
                'title'=>'چطور پروژهٔ ذخیره‌شده را دوباره باز کنم؟',
                'body'=>'باز کردن گردش‌کار ذخیره‌شده را در محیط نمایشی نشان دهید. اگر پرسش پرتکرار دیگری انتخاب شد، متن و تصویر را با هم اصلاح کنید.',
                'caption'=>'فایل گردش‌کار ComfyUI رو داری اما پروژه باز نمی‌شه؟ فهرست مدل‌ها و افزونه‌های لازم رو با محیط فعلی مقایسه کن. خود فایل گردش‌کار جای فایل مدل رو نمی‌گیره.',
                'cta'=>'محیط موردنیاز پروژه را قبل از اجرا بررسی کن.',
                'product'=>'gpu', 'channel'=>'instagram', 'locale'=>'fa',
            ],
            'd25'=>[
                'date'=>'2027-01-23', 'kind'=>'reel', 'owner'=>'درسا و آرمان',
                'title'=>'سرور ساعتی یا ماهانه برای تست؟',
                'body'=>'دو الگوی استفادهٔ فرضی را با نرخ تأییدشدهٔ روز و اقلام جانبی مقایسه کنید. پیش‌فرض‌ها و تاریخ بررسی واضح باشند.',
                'caption'=>'تیم تو فقط روز انتشار تست می‌گیره یا هر روز به محیط آزمایشی نیاز داره؟ ساعت‌های استفاده در یک ماه رو جمع کن و هزینهٔ جانبی دو گزینه رو هم کنار قیمت پلن بنویس.',
                'cta'=>'شرایط پلن ساعتی را با برنامهٔ تست خودت بسنج.',
                'product'=>'vps', 'channel'=>'instagram', 'locale'=>'fa',
            ],
            'd26'=>[
                'date'=>'2027-01-24', 'kind'=>'linkedin', 'owner'=>'آراز و نیلا',
                'title'=>'کدام بخش راهنمای GPU به مثال بیشتری نیاز دارد؟',
                'body'=>'برای جمع‌بندی ماه، فقط یافته‌های تأییدشده و بی‌نام را اضافه کنید. اگر شواهد کافی نیست، به پرسش آموزشی بسنده کنید.',
                'caption'=>'وقتی همکارتان اولین پروژهٔ تصویری را روی GPU راه می‌اندازد، کجا بیشتر به کمک نیاز دارد؟ انتخاب حافظه، آماده‌سازی محیط یا انتقال خروجی؟ دوست داریم برای راهنمای بعدی سرورنت از تجربهٔ تیم‌های فنی مثال بگیریم.',
                'cta'=>'تجربهٔ خود را بدون جزئیات محرمانه با ما در میان بگذارید.',
                'product'=>'gpu', 'channel'=>'linkedin', 'locale'=>'fa',
            ],
            'd27'=>[
                'date'=>'2027-01-25', 'kind'=>'ops', 'owner'=>'نیلا و رها',
                'title'=>'از دمو یک راهنمای کوتاه بسازیم',
                'body'=>'نسخهٔ مختصر آموزش و لینک مستقل جایگاه را برای بررسی مالک آماده کنید. پیش از هر بازنشر، حقوق استفاده و مجوز مدیر گروه را بررسی کنید.',
                'caption'=>'',
                'cta'=>'تحویل نسخهٔ پیشنهادی برای بازبینی',
                'product'=>'gpu', 'channel'=>'internal', 'locale'=>'fa',
            ],
            'd28'=>[
                'date'=>'2027-01-26', 'kind'=>'ops', 'owner'=>'آرتین و نیلا',
                'title'=>'آیا دیده‌شدن به ورود سایت رسید؟',
                'body'=>'نشست‌های دورهٔ ۲۸روزه را با دورهٔ پایه مقایسه کنید. برای هر ریلز، دسترسی به غیردنبال‌کنندگان در ۷۲ ساعت اول را بسنجید و دادهٔ ناتمام را علامت بزنید.',
                'caption'=>'',
                'cta'=>'گزارش تفکیکی کانال، محصول و زبان',
                'product'=>'gpu', 'channel'=>'internal', 'locale'=>'fa',
            ],
            'd29'=>[
                'date'=>'2027-01-27', 'kind'=>'ops', 'owner'=>'سامان و آرمان',
                'title'=>'کدام ورودی به مصرف واقعی رسید؟',
                'body'=>'فقط برای کلیک‌های با هفت روز فرصت کامل، تحویل به مشتری جدید و اولین هزینهٔ خالص را تطبیق دهید. شارژ، تکرار و تمدید را کنار بگذارید.',
                'caption'=>'',
                'cta'=>'گزارش هزینهٔ جذب هر جایگاه به تومان و موارد نامعلوم',
                'product'=>'gpu', 'channel'=>'internal', 'locale'=>'fa',
            ],
            'd30'=>[
                'date'=>'2027-01-28', 'kind'=>'ops', 'owner'=>'آراز',
                'title'=>'ماه بعد چه کاری را تکرار کنیم؟',
                'body'=>'برای هر کانال، ادامه، اصلاح یا توقف را با دلیل پیشنهاد دهید. مهلت گروه‌های ناتمام و بازبینی حاشیهٔ ۳۰روزه را در گزارش بعد نگه دارید.',
                'caption'=>'',
                'cta'=>'تحویل تصمیم پیشنهادی، آزمون بعدی و مسئول آن به مالک',
                'product'=>'gpu', 'channel'=>'internal', 'locale'=>'fa',
            ],
        ];
    }
}
