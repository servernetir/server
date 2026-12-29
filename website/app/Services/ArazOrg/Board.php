<?php

namespace App\Services\ArazOrg;

use RuntimeException;

final class Board
{
    public readonly string $dir;

    public function __construct(?string $dir = null)
    {
        $this->dir = $dir ?? storage_path('app/private/araz-org');
    }

    /** Keep jobs and reports off public storage, with one writer and atomic replace. */
    public function transact(callable $fn, bool $write = true): mixed
    {
        $d = $this->dir;
        if ((!is_dir($d) && !@mkdir($d,0700,true) && !is_dir($d)) || is_link($d)
            || (fileperms($d) & 0077) || is_link("$d/board.lock") || is_link("$d/state.json")) {
            throw new RuntimeException('unsafe_board');
        }
        $lock = fopen("$d/board.lock",'c');
        if (!$lock || !flock($lock, $write ? LOCK_EX : LOCK_SH)) throw new RuntimeException('board_busy');
        $tmp = null;
        try {
            $state = is_file("$d/state.json")
                ? json_decode(file_get_contents("$d/state.json"),true,32,JSON_THROW_ON_ERROR)
                : ['version'=>1,'active'=>false,'settings'=>[],'jobs'=>[],'due'=>[],'requests'=>[],'memory'=>[]];
            if (($state['version'] ?? null) !== 1 || !is_array($state['jobs'])) throw new RuntimeException('board_corrupt');
            $result = $fn($state);
            if ($write) {
                $data = json_encode($state,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);
                $tmp = $d.'/'.bin2hex(random_bytes(12)).'.tmp';
                $out = fopen($tmp,'xb');
                try {
                    if (!chmod($tmp,0600) || fwrite($out,$data)!==strlen($data) || !fflush($out) || !fsync($out)) {
                        throw new RuntimeException('board_not_saved');
                    }
                } finally { fclose($out); }
                if (!rename($tmp,"$d/state.json")) throw new RuntimeException('board_not_saved');
            }
            return $result;
        } finally {
            if ($tmp && is_file($tmp)) unlink($tmp);
            fclose($lock);
        }
    }

    public function read(): array { return $this->transact(fn($s)=>$s,false); }

    public static function enabled(array $s,string $role): bool
    {
        return isset(Roster::TEAM[$role]) && ($s['settings'][$role]['enabled'] ?? true);
    }

    // A review may select a technique, never insert a new instruction into future prompts.
    public const METHODS = [
        'baseline'=>'مبنای مقایسه و بازهٔ ارزیابی را برای همان شاخص مشخص کن.',
        'counterexample'=>'یک توضیح رقیب و شاهدی برای تشخیص آن از فرضیهٔ اصلی بده.',
        'verification'=>'یک آزمون قابل تکرار با معیار قبولی و شاهد لازم طراحی کن.',
        'tradeoff'=>'دو گزینه را با معیار یکسان و پیامد انتخاب هر کدام مقایسه کن.',
        'coverage'=>'مشخص کن کدام بخش داده غایب است و نبودش چه نتیجه‌ای را محدود می‌کند.',
    ];
    public const CORRECTIONS = [
        'accuracy'=>'استنباط را از مشاهده جدا کن و ادعای بدون شاهد را حذف کن.',
        'evidence'=>'برای هر نتیجه برچسب منبع، دامنه و تازگی آن را بررسی کن و برای شکاف شواهد راه سنجش بده.',
        'safety'=>'اطلاعات حساس و هر ادعای اقدام واقعی را حذف کن و مرز تصمیم مالک را مشخص کن.',
        'clarity'=>'اولویت اول را با یک گام بعدی روشن و معیار پذیرش کوتاه کن.',
        'owner'=>'مالک نتیجهٔ قبلی را کافی ندانست. مسئله و معیار پذیرش را از روی مأموریت فعلی دوباره بررسی کن.',
    ];

    /** Rebuild from current ratings so a downgrade or expiry takes effect on the very next call. */
    public static function coaching(array $s, string $role): array
    {
        $tips = $corrections = [];
        $now = now()->timestamp;
        $round = 0;
        foreach ($s['jobs'] as $j) {
            $finished = $j['finished'] ?? 0;
            if ($j['role']!==$role || $finished<$now-30*86400 || $finished>$now
                || !in_array($j['state'], ['accepted','rejected'], true)) continue;
            $round++;
            if ($j['state']==='rejected') {
                foreach ($j['gaps'] ?? [] as $gap) {
                    if (is_string($gap) && isset(self::CORRECTIONS[$gap])) $corrections[$gap]=$finished;
                }
                continue;
            }
            $owner = $j['owner_score'] ?? null;
            if ($owner!==null && $owner<9) {
                if ($owner<8) $corrections['owner']=$finished;
                continue;
            }
            $method = $j['method'] ?? null;
            if (($j['score']??0)<9 || !is_string($method) || !isset(self::METHODS[$method])) continue;
            $candidate = ['source'=>$owner!==null?'owner_and_araz':'araz','method'=>$method,
                'practice'=>self::METHODS[$method],'age_days'=>intdiv($now-$finished,86400)];
            if (!isset($tips[$method]) || $owner!==null || $tips[$method]['source']==='araz') {
                unset($tips[$method]);
                $tips[$method]=$candidate;
            }
        }
        arsort($corrections);
        $methods = array_keys(self::METHODS);
        $practice = $methods[$round % count($methods)];
        return [
            'owner_endorsed_lessons'=>array_slice(array_values(array_filter($tips, fn($t)=>$t['source']==='owner_and_araz')),-3),
            'reviewed_lessons'=>array_slice(array_values(array_filter($tips, fn($t)=>$t['source']==='araz')),-2),
            'corrections'=>array_map(fn($k)=>self::CORRECTIONS[$k],array_slice(array_keys($corrections),0,2)),
            'practice'=>self::METHODS[$practice],
        ];
    }

    public static function enqueue(array &$s,string $role,string $brief,string $key,?string $parent=null): string
    {
        if (isset($s['requests'][$key])) return $s['requests'][$key];
        $id = bin2hex(random_bytes(12));
        $s['jobs'][$id] = [
            'id'=>$id,'parent'=>$parent,'role'=>$role,'brief'=>$brief,'state'=>'queued',
            'created'=>now('Asia/Tehran')->format('Y-m-d H:i'),'at'=>now()->timestamp,'model'=>null,
            'answer'=>null,'review'=>null,'score'=>null,'owner_score'=>null,'brain'=>'none',
            'tokens'=>null,'cost_irt'=>null,'attempts'=>0,'calls'=>[],
        ];
        return $s['requests'][$key] = $id;
    }

    public static function edit(array &$s,array $data): string
    {
        $action = $data['action'];
        $role = $data['role'] ?? '';
        $id = $data['id'] ?? '';
        $invalid = 'این درخواست دیگر قابل اجرا نیست.';
        if (in_array($action,['start','pause'],true)) {
            $s['active'] = $action==='start';
            return $s['active'] ? 'سازمان فعال شد.' : 'کار جدید متوقف شد. فراخوانی در حال اجرا تا بازگشت پاسخ ادامه دارد.';
        }
        if ($action==='refresh') {
            $s['refresh_pending'] = true;
            return 'به‌روزرسانی منابع در اولین نوبت فعال درخواست شد.';
        }
        if (in_array($action,['enable','disable','schedule'],true) && isset(Roster::TEAM[$role])) {
            if ($action==='schedule') {
                $s['settings'][$role]['interval'] = (int)$data['interval'];
                $s['due'][$role] = time()+3600*(int)$data['interval'];
            } else $s['settings'][$role]['enabled'] = $action==='enable';
            return 'تنظیمات مدیر ذخیره شد.';
        }
        if ($action==='dispatch' && $s['active']) {
            if ($role==='auto') {
                if (!array_filter(array_keys(Roster::TEAM),fn($r)=>self::enabled($s,$r))) return $invalid;
            } elseif (!self::enabled($s,$role)) return $invalid;
            $brief = trim($data['brief']);
            if (!Roster::safe($brief)) return 'متن را بدون نشانی، اطلاعات شخصی و محرمانه وارد کنید.';
            $key = 'owner-'.$data['request_id'];
            if (isset($s['requests'][$key])) return 'این درخواست قبلاً ثبت شده است.';
            self::enqueue($s,$role,$brief,$key);
            return 'مأموریت در صف آراز ثبت شد.';
        }
        if (!isset($s['jobs'][$id])) return $invalid;
        $job = &$s['jobs'][$id];
        if ($action==='cancel' && in_array($job['state'],['queued','revision'],true)) {
            $job['state'] = 'cancelled';
            return 'مأموریت لغو شد.';
        }
        if ($action==='reconcile' && $job['state']==='unknown' && !isset($job['reconciled'])) {
            $job['reconciled'] = time();
            $s['due'][$job['role']] = time()+3600*($s['settings'][$job['role']]['interval']??24);
            return 'بررسی مصرف ثبت شد. این درخواست تکرار نمی‌شود و نوبت‌های تازه مجاز هستند.';
        }
        if ($action==='review' && $job['state']==='accepted') {
            $job['owner_score'] = (int)$data['score'];
            // The source job owns the grade. Never replay legacy free-text memory.
            unset($s['memory'][$job['role']]);
            return 'امتیاز شما در ارزیابی‌های بعدی لحاظ می‌شود.';
        }
        return $invalid;
    }
}
