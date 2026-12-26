<?php

namespace App\Services\Studio;

use App\Models\Service;

/** Inspect or replace one named source in the active app. Nothing from the site is evaluated in the panel. */
final class StudioLaravel
{
    public function execute(Service $service, array $data): array
    {
        $op = $data['op'];
        $job = $data['change'] ?? [];
        $id = $data['operation'] ?? null;
        abort_unless(is_string($id) && is_array($job) && !array_diff(array_keys($job),
            ['action','file','source','version','backup']),422);
        foreach ($job as $value) abort_unless(is_string($value),422);
        $action = $job['action'] ?? '';
        abort_unless(match($op) {
            'laravel_read' => ($action==='list' && count($job)===1) || ($action==='read' && count($job)===2),
            'laravel_apply' => in_array($action,['write','restore'],true) && count($job)===4
                && preg_match('/\A[a-f0-9]{64}\z/',$job['version']??'')
                && ($action==='write' ? isset($job['source']) && strlen($job['source'])<=24000
                    : preg_match('/\A[a-f0-9]{32}\z/',$job['backup']??'')),
            default => false,
        },422);
        abort_unless($action==='list' || strlen($job['file']??'')<=160 && preg_match(
            '~\A(?:routes/(?:web|api)\.php|app/(?:[A-Za-z0-9_-]+/){0,5}[A-Za-z0-9_-]+\.php|resources/views/(?:[A-Za-z0-9_-]+/){0,5}[A-Za-z0-9_-]+\.blade\.php)\z~',
            $job['file']??''),422);
        return app(StudioSiteTask::class)->run($service,$id,$job,false);
    }

    public const TASK = <<<'PHP'
umask(0077);
$check=static function($ok){if(!$ok){http_response_code(409);exit;}};
$send=static function($payload){header('Content-Type: application/json');echo json_encode(['accepted'=>true]+$payload,JSON_THROW_ON_ERROR);exit;};
$home=dirname(__DIR__);
$uid=fileowner(__FILE__);
$own=static fn($f)=>!is_link($f) && realpath($f)===$f && fileowner($f)===$uid;
$regular=static fn($f)=>$own($f) && is_file($f) && stat($f)['nlink']===1;
$check($own(__DIR__) && realpath($home)===$home);
$root=null;
$index=__DIR__.'/index.php';
if ($regular($index) && filesize($index)<200000) {
    $launcher=file_get_contents($index);
    if (str_contains($launcher,'$root = $private.\'/project-\'.$release;')
        && str_contains($launcher,"\$instance = '$instance';")
        && preg_match('/\$release = \'([a-f0-9]{32})\';/',$launcher,$match)) {
        $base=$home.'/.sn-site-'.$instance;
        $check($own($base));
        $root=$base.'/project-'.$match[1];
    } elseif (preg_match('~__DIR__\s*\.\s*["\x27]/\.\./([a-zA-Z0-9_-]+)/vendor/autoload\.php["\x27]~',$launcher,$m)) {
        $root=$home.'/'.$m[1];
    }
}
if ($root===null && $regular(__DIR__.'/artisan')) $root=__DIR__;
if ($root===null && $regular($home.'/laravel/artisan') && $regular($index)
    && str_contains($launcher??'','../laravel/bootstrap/app.php')) $root=$home.'/laravel';
$check($root && $own($root) && $regular($root.'/vendor/autoload.php') &&
    ($regular($root.'/artisan') && $regular($root.'/bootstrap/app.php') || isset($base) && $regular($root.'/site.php')));
$action=$job['action'];
if ($action==='list') {
    $paths=[]; $remaining=600;
    $walk=static function($dir,$level) use(&$walk,&$paths,&$remaining,$own,$regular,$root) {
        $top=$root.'/'.$dir;
        if (!$own($top) || !is_dir($top) || $level>5) return;
        foreach (new DirectoryIterator($top) as $entry) {
            if (--$remaining<0 || count($paths)>=100) return;
            $name=$entry->getFilename();
            if($entry->isDot() || $entry->isLink()) continue;
            $p=$dir.'/'.$name;
            if ($entry->isDir() && $dir!=='routes' && preg_match('/\A[\w-]+\z/',$name)) $walk($p,$level+1);
            elseif ($regular($root.'/'.$p) && $entry->getSize()<=24000 && strlen($p)<=160 && match(true){
                $dir==='routes'=>in_array($name,['web.php','api.php'],true),
                str_starts_with($dir,'app')=>preg_match('/\A[\w-]+\.php\z/',$name),
                default=>preg_match('/\A[\w-]+\.blade\.php\z/',$name)
            }) $paths[]=$p;
        }
    };
    foreach (['routes','resources/views','app'] as $dir) $walk($dir,0);
    $send(['paths'=>$paths]);
}
$file=$job['file']; $target=$root.'/'.$file;
$dir=$root;
foreach (explode('/',dirname($file)) as $part) { $dir.='/'.$part; $check($own($dir) && is_dir($dir)); }
$check($regular($target) && filesize($target)<=24000);
$handle=fopen($target,'rb');
$check($handle && flock($handle, LOCK_EX|LOCK_NB));
$old=stream_get_contents($handle,24001);
$check(is_string($old) && strlen($old)<=24000 && !str_contains($old,"\0"));
$version=static fn($bytes)=>hash('sha256',$target."\0".$bytes);
if ($action==='read') {
    $check(!preg_match('~-----BEGIN |(?:api[_-]?key|password|token|secret|authorization|access[_-]?key)\b[\s\x22\x27]*[=:>]+\s*[\x22\x27][^\x22\x27]{5,}|(?:sk-|ghp_|AKIA)[a-z0-9_-]{12,}|[a-z]+://[^/\s]+:[^/\s]+@|bearer\s+[a-z0-9._-]{8,}~i',$old));
    $send(['file'=>$file,'source'=>$old,'version'=>$version($old)]);
}
$check(hash_equals($version($old),$job['version']));
$backup=static fn($id)=>$home.'/.studio-'.hash('sha256',$instance."\0".$target."\0".$id).'.bak';
if ($action==='restore') {
    $prior=$backup($job['backup']);
    $check($regular($prior) && filesize($prior)<=24000);
    $new=file_get_contents($prior);
} else {
    $new=$job['source'];
}
$check(is_string($new) && trim($new)!=='' && $new!==$old && !str_contains($new,"\0"));
if(!str_ends_with($file,'.blade.php')) {
    $check(str_starts_with($new,'<?php'));
    try { token_get_all($new,TOKEN_PARSE); } catch(Throwable $e){ $check(false); }
}
$save=static function($name,$data) use($check) {
    $h=fopen($name,'xb'); $check($h && fwrite($h,$data)===strlen($data) && fflush($h));
    fclose($h); $check(hash_file('sha256',$name)===hash('sha256',$data));
};
$save($backup($operation),$old);
$temp=$dir.'/.studio-'.bin2hex(random_bytes(16)).'.php';
$save($temp,$new);
register_shutdown_function(static function()use($temp){if (is_file($temp) && !is_link($temp)) unlink($temp);});
clearstatcache();
$check($regular($target) && fstat($handle)['ino']===fileinode($target) && file_get_contents($target)===$old);
$check(chmod($temp,fileperms($target)&0666) && rename($temp,$target));
if (function_exists('opcache_invalidate')) @opcache_invalidate($target,true);
clearstatcache();
$check($regular($target) && file_get_contents($target)===$new);
$send(['file'=>$file,'version'=>$version($new),'backup'=>$operation,'restored'=>$action==='restore']);
PHP;
}
