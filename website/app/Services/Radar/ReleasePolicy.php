<?php

namespace App\Services\Radar;

/** Pure decisions. A missing feed never means "current". Never suggest a downgrade. */
final class ReleasePolicy
{
    public const TTL = 25200;

    public static function semver(mixed $raw): ?string
    {
        if (!is_string($raw) || !preg_match('/^v?((?:0|[1-9][0-9]{0,4})(?:\.(?:0|[1-9][0-9]{0,6})){2})$/D',$raw,$m)) {
            return null;
        }
        return $m[1];
    }

    public static function line(string $v,int $size=2): string
    {
        return implode('.',array_slice(explode('.',$v),0,$size));
    }

    public static function latest(array $versions,string $line): ?string
    {
        $best = null;
        foreach ($versions as $raw) {
            $v = self::semver($raw);
            if ($v && str_starts_with($v,$line.'.') && (!$best || version_compare($v,$best,'>'))) { $best = $v; }
        }
        return $best;
    }

    /** End of support is inclusive, measured on the upstream calendar. */
    public static function support(string $line, array $dates, int $at): array
    {
        $end = $dates[$line] ?? null;
        if (!is_string($end) || !preg_match('/^(\d{4})-(\d\d)-(\d\d)$/D',$end,$m) || !checkdate((int)$m[2],(int)$m[3],(int)$m[1])) {
            return ['unknown','تاریخ پشتیبانی نامشخص'];
        }
        $days = (int)floor((strtotime($end.' 23:59:59 UTC') - $at)/86400);
        if ($days<0) { return ['update','پشتیبانی اصلی پایان یافته · '.$end]; }
        return [$days<=90 ? 'warn':'ok','پشتیبانی تا '.$end];
    }

    public static function compare(?string $current,?string $target,int $lineSize=2): array
    {
        if (!self::semver($current) || !self::semver($target)) { return ['unknown','نسخه یا مرجع نامشخص']; }
        if (version_compare($current,$target,'>')) { return ['unknown','نسخه از مرجع جلوتر است']; }
        if ($current===$target) { return ['ok','به‌روز در این شاخه']; }
        return ['update',self::line($current,$lineSize)===self::line($target,$lineSize)?'وصله موجود است':'نیازمند آزمون سازگاری'];
    }

    public static function phpLine(mixed $selector): ?string
    {
        return is_string($selector) && preg_match('/^ea-php([5-9])([0-9]{1,2})$/D',$selector,$m) ? $m[1].'.'.$m[2] : null;
    }

    /** Project only numeric totals and the two first-party vhosts. Do not retain client identifiers. */
    public static function inventory(array $sites): array
    {
        $out = ['sites'=>[],'suspended'=>0,'unknown'=>0,'inherited'=>0,'own'=>[]];
        foreach ($sites as $s) {
            if (!is_array($s) || !in_array($s['is_suspended']??null,[0,1,'0','1',false,true],true)) {
                $out['unknown']++; continue;
            }
            if ((int)$s['is_suspended']===1) { $out['suspended']++; continue; }
            $line = self::phpLine($s['version']??null);
            if (!$line) { $out['unknown']++; continue; }
            $out['sites'][$line] = 1+($out['sites'][$line]??0);
            if (isset($s['phpversion_source']['system_default']) || array_key_exists('system_default',(array)($s['phpversion_source']??[]))) {
                $out['inherited']++;
            }
            if (in_array($s['vhost']??null,['servernet.cloud','console.servernet.cloud'],true)) {
                $out['own'][$s['vhost']] = $line;
            }
        }
        ksort($out['sites']);
        return $out;
    }

    /** Keep only supported Plesk components. No custom component names reach the view. */
    public static function windows(array $components): array
    {
        $out=[];
        foreach ($components as $item) {
            $name=$item['name']??null;
            $raw=$item['version']??null;
            if (!is_string($name) || !is_string($raw)) { continue; }
            if (preg_match('/^(php|dotnetcoreruntime_)(\d{1,2})_(\d{1,2})$/D',$name,$m)) {
                $v=self::semver($raw);
                $family=$m[1]==='php'?'php':'net';
                if ($v && self::line($v)===$m[2].'.'.$m[3]) { $out[$family][$name]=$v; }
            } elseif (preg_match('/^mariadb\d{2,4}$/D',$name) && preg_match('/^(\d+\.\d+\.\d+)(?:\.0)?$/D',$raw,$m)) {
                if ($v=self::semver($m[1])) { $out['db'][$name]=$v; }
            } elseif ($name==='phpmyadmin' && ($v=self::semver($raw))) {
                $out['admin'][$name]=$v;
            }
        }
        return $out;
    }

    public static function confirmedImage(?string $tag, array $image, ?string $digest=null): bool
    {
        if (!self::semver($tag) || ($image['name']??null)!==$tag
            || !is_string($image['digest']??null) || !preg_match('/^sha256:[a-f0-9]{64}$/D',$image['digest'])
            || ($digest!==null && !hash_equals($digest,$image['digest']))) { return false; }
        foreach ($image['images']??[] as $i) {
            if (($i['os']??null)==='linux' && ($i['architecture']??null)==='amd64') { return true; }
        }
        return false;
    }

    public static function item(string $id,string $name,string $state,string $metric,string $hint,
        ?string $installed=null,?string $target=null,bool $alert=true): array
    {
        return compact('id','name','state','metric','hint','installed','target','alert')
            + ['at'=>time(),'group'=>'versions','ttl'=>self::TTL];
    }
}
