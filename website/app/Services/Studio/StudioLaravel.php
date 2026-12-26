<?php

namespace App\Services\Studio;

use App\Models\Service;

/** Inspect the active account and stage versioned edits. No customer code runs in the panel. */
final class StudioLaravel
{
    public function execute(Service $service, array $data): array
    {
        $op = $data['op'];
        $job = $data['change'] ?? [];
        $id = $data['operation'] ?? null;
        abort_unless(is_string($id) && is_array($job),422);
        $action=$job['action']??'';
        if (in_array($action,['inspect','patch','undo_patch'],true)) {
            $read=$action==='inspect';
            $undo=$action==='undo_patch';
            $versions=$job['versions']??[];
            $files=$job['files']??[];
            abort_unless(is_array($versions) && is_array($files),422);
            $names=$read ? $files : array_keys($versions);
            abort_unless(array_is_list($names) && count($names)>0 && count($names)<=8 &&
                ($read ? $op==='laravel_read' && count($job)===2 :
                $op==='laravel_apply' && count($job)===3 && ($undo ?
                    is_string($job['backup']??null) && preg_match('/\A[a-f0-9]{32}\z/',$job['backup']) :
                    array_keys($files)===$names)),422);
            $total=0;
            foreach($names as $file){
                abort_unless(is_string($file) && strlen($file)<=160 && preg_match('~\A(?:routes/(?:web|api)\.php|app/(?:[A-Za-z0-9_-]+/){0,5}[A-Za-z0-9_-]+\.php|resources/views/(?:[A-Za-z0-9_-]+/){0,5}[A-Za-z0-9_-]+\.blade\.php|resources/css/(?:[A-Za-z0-9_-]+/){0,5}[A-Za-z0-9_-]+\.css|resources/js/(?:[A-Za-z0-9_-]+/){0,5}[A-Za-z0-9_-]+\.(?:js|ts|vue)|(?:(?:pages/)?[A-Za-z0-9_-]+\.html?|(?:(?:assets/)?css/|assets/)?[A-Za-z0-9_-]+\.css))\z~',$file),422);
                if(!$read)abort_unless(is_string($versions[$file]) && preg_match('/\A[a-f0-9]{64}\z/',$versions[$file]),422);
                if(!$read && !$undo) {
                    abort_unless(is_string($files[$file]) && strlen($files[$file])<=24000,422);
                    $total+=strlen($files[$file]);
                }
            }
            abort_unless($total<=64000 && count(array_unique(array_map('strtolower',$names)))===count($names),422);
            return app(StudioSiteTask::class)->run($service,$id,$job,false);
        }
        abort_unless(is_string($id) && is_array($job) && !array_diff(array_keys($job),
            ['action','file','source','version','backup']),422);
        foreach ($job as $value) abort_unless(is_string($value),422);
        $action = $job['action'] ?? '';
        abort_unless(match($op) {
            'laravel_read' => (in_array($action,['list','discover'],true) && count($job)===1) || ($action==='read' && count($job)===2),
            'laravel_apply' => in_array($action,['write','restore'],true) && count($job)===4
                && preg_match('/\A[a-f0-9]{64}\z/',$job['version']??'')
                && ($action==='write' ? isset($job['source']) && strlen($job['source'])<=24000
                    : preg_match('/\A[a-f0-9]{32}\z/',$job['backup']??'')),
            default => false,
        },422);
        abort_unless(in_array($action,['list','discover'],true) || strlen($job['file']??'')<=160 && preg_match(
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
$action=$job['action'];
$discover=$action==='discover';
if ($discover && $regular(__DIR__.'/wp-load.php') && $regular(__DIR__.'/wp-config.php') && $regular(__DIR__.'/wp-settings.php')) {
    $send(['engine'=>'wordpress']);
}
$staticPattern='~\A(?:(?:pages/)?[A-Za-z0-9_-]+\.html?|(?:(?:assets/)?css/|assets/)?[A-Za-z0-9_-]+\.css)\z~';
$root=null;
$index=__DIR__.'/index.php';
if ($regular($index) && filesize($index)<200000) {
    $launcher=file_get_contents($index);
    if ($discover && str_contains($launcher,'$root = $private.\'/app-\'.$bundle;')
        && str_contains($launcher,"\$instance = '$instance';")
        && preg_match('/\$release = \'([a-f0-9]{32})\';/',$launcher,$match)) {
        $send(['engine'=>'landing','release'=>$match[1]]);
    }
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
$static=$root===null && !file_exists($index) && !is_link($index)
    && ($regular(__DIR__.'/index.html') || $regular(__DIR__.'/index.htm'));
if ($static) {
    $check($discover || in_array($action,['inspect','patch','undo_patch'],true));
    $root=__DIR__;
} elseif ($discover && $root===null) {
    $send(['engine'=>file_exists($index) || is_link($index) ? 'unsupported' : 'empty']);
} else $check($root && $own($root) && $regular($root.'/vendor/autoload.php') &&
    ($regular($root.'/artisan') && $regular($root.'/bootstrap/app.php') || isset($base) && $regular($root.'/site.php')));
if ($discover && $static) {
    $paths=[]; $remaining=700;
    foreach (['','pages/','css/','assets/','assets/css/'] as $dir) {
        $top=rtrim($root.'/'.$dir,'/');
        if (!$own($top) || !is_dir($top)) continue;
        foreach (new DirectoryIterator($top) as $entry) {
            if (--$remaining<0 || count($paths)>=100) break 2;
            $p=$dir.$entry->getFilename();
            if(strlen($p)<=160 && preg_match($staticPattern,$p) && $regular($root.'/'.$p)
                && $entry->getSize()<=24000) $paths[]=$p;
        }
    }
    $send(['engine'=>'static','paths'=>$paths]);
}
if ($action==='list' || $discover) {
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
                str_starts_with($dir,'resources/css')=>preg_match('/\A[\w-]+\.css\z/',$name),
                str_starts_with($dir,'resources/js')=>preg_match('/\A[\w-]+\.(?:js|ts|vue)\z/',$name),
                str_starts_with($dir,'app')=>preg_match('/\A[\w-]+\.php\z/',$name),
                default=>preg_match('/\A[\w-]+\.blade\.php\z/',$name)
            }) $paths[]=$p;
        }
    };
    foreach (($discover ? ['routes','resources/views','resources/css','app/Http/Controllers','resources/js'] : ['routes','resources/views','app']) as $dir) $walk($dir,0);
    $send(['engine'=>'laravel','paths'=>$paths]);
}
if (in_array($action,['inspect','patch','undo_patch'],true)) {
    $paths=$action==='inspect' ? $job['files'] : array_keys($job['versions']);
    foreach($paths as $file) $check((bool)preg_match($staticPattern,$file)===$static);
    $lock=fopen($home.'/.studio-edit-'.$instance.'.lock','c');
    $check($lock && flock($lock,LOCK_EX|LOCK_NB));
    $state=static function($file)use($root,$check,$own,$regular){
        $dir=$root;
        foreach(dirname($file)==='.' ? [] : explode('/',dirname($file)) as $part){
            $dir.='/'.$part;
            $check(!is_link($dir));
            if(!file_exists($dir))return null;
            $check($own($dir)&&is_dir($dir));
        }
        $path=$root.'/'.$file;
        $check(!is_link($path));
        if(!file_exists($path))return null;
        $check($regular($path) && filesize($path)<=24000);
        $bytes=file_get_contents($path);
        $check(is_string($bytes) && strlen($bytes)<=24000 && !str_contains($bytes,"\0"));
        return $bytes;
    };
    $digest=static fn($file,$bytes)=>hash('sha256',$root."\0".$file."\0".($bytes===null?'absent':'data:'.$bytes));
    $old=[]; $versions=[]; $total=0;
    foreach($paths as $file){
        $bytes=$state($file);
        if($action==='inspect' && $bytes!==null)
            $check(!preg_match('~-----BEGIN |(?:api[_-]?key|password|token|secret|authorization|access[_-]?key)\b[\s\x22\x27]*[=:>]+\s*[\x22\x27][^\x22\x27]{5,}|(?:sk-|ghp_|AKIA)[a-z0-9_-]{12,}|[a-z]+://[^/\s]+:[^/\s]+@|bearer\s+[a-z0-9._-]{8,}~i',$bytes));
        $total+=strlen($bytes??'');
        $check($total<=64000);
        $old[$file]=$bytes;
        $versions[$file]=$digest($file,$bytes);
    }
    if ($action==='inspect') $send(['files'=>$old,'versions'=>$versions,'engine'=>$static?'static':'laravel']);
    $check($versions===$job['versions']);
    $backup=static fn($id)=>$home.'/.studio-patch-'.hash('sha256',$instance."\0".$root."\0".$id).'.bak';
    $undo=$action==='undo_patch';
    $remove=[];
    if($undo){
        $prior=$backup($job['backup']);
        $check($regular($prior) && filesize($prior)<420000);
        [$changes,$remove]=json_decode(file_get_contents($prior),true,5,JSON_THROW_ON_ERROR);
        $check(is_array($remove) && is_array($changes) && array_keys($changes)===$paths);
    }else{
        $changes=$job['files'];
    }
    foreach($paths as $file) {
        $code=$changes[$file];
        if($undo && $code===null)continue;
        $check(is_string($code) && strlen($code)<=24000 && !str_contains($code,"\0") && ($undo || trim($code)!==''));
        if($static && !$undo) $check(!preg_match('~<\?|<%|<!--\s*#|\x00~i',$code));
        if(!$undo && str_ends_with($file,'.php') && !str_ends_with($file,'.blade.php')){
            $check(str_starts_with($code,'<?php'));
            try{token_get_all($code,TOKEN_PARSE);}catch(Throwable){$check(false);}
        }
    }
    $put=static function($path,$code){
        $f=fopen($path,'xb');
        if(!$f || fwrite($f,$code)!==strlen($code) || !fflush($f))throw new RuntimeException();
        fclose($f);
        if(file_get_contents($path)!==$code)throw new RuntimeException();
    };
    $staged=[];$created=[];$moved=[];$saved=[];$after=[];
    $cleanup=static function($dirs)use($root,$own) {
        foreach(array_reverse($dirs) as $dir) {
            if(is_string($dir) && str_starts_with($dir,$root.'/') && $own($dir) && is_dir($dir)) @rmdir($dir);
        }
    };
    try {
        foreach($changes as $file=>$code){
            $dir=$root;
            foreach(dirname($file)==='.' ? [] : explode('/',dirname($file)) as $name){
                $dir.='/'.$name;
                if(!file_exists($dir)){
                    if(!mkdir($dir,0700) || ($static && !chmod($dir,0755)))throw new RuntimeException();
                    $created[]=$dir;
                }
                if(!$own($dir)||!is_dir($dir))throw new RuntimeException();
            }
            $target=$root.'/'.$file;
            if($code!==null){
                $stage=$dir.'/.studio-'.bin2hex(random_bytes(16)).($static?'.tmp':'.php');
                $staged[$file]=$stage;
                $put($stage,$code);
                if($static && $old[$file]===null && !chmod($stage,0644))throw new RuntimeException();
                if($old[$file]!==null && !chmod($stage,fileperms($target)&0666))throw new RuntimeException();
            }
            $after[$file]=$digest($file,$code);
        }
        $put($backup($operation),json_encode([$old,$created],JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE));
        foreach($changes as $file=>$code){
            clearstatcache();
            $target=$root.'/'.$file;
            if($old[$file]===null){
                if(!link($staged[$file],$target))throw new RuntimeException();
                $moved[]=$file;
                unlink($staged[$file]);
            }else{
                if(!$regular($target)||file_get_contents($target)!==$old[$file])throw new RuntimeException();
                $saved[$file]=$home.'/.studio-old-'.bin2hex(random_bytes(16));
                if(!link($target,$saved[$file]))throw new RuntimeException();
                $moved[]=$file;
                if(!($code===null ? unlink($target) : rename($staged[$file],$target)))throw new RuntimeException();
            }
            if(function_exists('opcache_invalidate'))@opcache_invalidate($target,true);
            clearstatcache();
            if($code===null ? file_exists($target) : (!$regular($target)||file_get_contents($target)!==$code))throw new RuntimeException();
        }
    }catch(Throwable $e){
        foreach(array_reverse($moved) as $file){
            $target=$root.'/'.$file;
            clearstatcache();
            if(isset($saved[$file]) && is_file($target) && fileinode($target)===fileinode($saved[$file])){
                unlink($saved[$file]);continue;
            }
            if($regular($target) && file_get_contents($target)===$changes[$file])unlink($target);
            if(isset($saved[$file]) && !file_exists($target) && !is_link($target))rename($saved[$file],$target);
            if(function_exists('opcache_invalidate'))@opcache_invalidate($target,true);
        }
        foreach($staged as $tmp)if(is_file($tmp))unlink($tmp);
        $cleanup($created);
        $check(false);
    }
    foreach($saved as $path)unlink($path);
    if($undo)$cleanup($remove);
    $send(['versions'=>$after,'backup'=>$operation,'restored'=>$undo]);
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
