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

    public static function enqueue(array &$s,string $role,string $brief,string $key,?string $parent=null): string
    {
        if (isset($s['requests'][$key])) return $s['requests'][$key];
        $id = bin2hex(random_bytes(12));
        $s['jobs'][$id] = [
            'id'=>$id,'parent'=>$parent,'role'=>$role,'brief'=>$brief,'state'=>'queued',
            'created'=>now('Asia/Tehran')->format('Y-m-d H:i'),'at'=>time(),'model'=>null,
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
            $s['memory'][$job['role']][$id] = $job['owner_score']>=9 ? $job['review'] : null;
            $s['memory'][$job['role']] = array_slice(array_filter($s['memory'][$job['role']]),-3,null,true);
            return 'امتیاز شما در ارزیابی‌های بعدی لحاظ می‌شود.';
        }
        return $invalid;
    }
}
