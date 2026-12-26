<?php

namespace App\Services\Studio;

use App\Models\Service;

/**
 * A confirmed task is fixed before delivery, runs once within its own cPanel account
 * and cannot accept a command, address, path, callback or WordPress login over HTTP.
 */
final class StudioWordPress
{
    public function execute(Service $s, array $data): array
    {
        $job = $data['change'] ?? [];
        $op = $job['action'] ?? null;
        $id = $data['operation'] ?? null;
        if (in_array($op,['context','article'],true)) {
            abort_unless(($data['op']??null)==='wp_apply' && is_array($job)
                && is_string($id) && preg_match('/\A[a-f0-9]{32}\z/',$id)
                && ($op==='context' ? count($job)===1 :
                    count($job)===2 && is_int($job['id']??null) && $job['id']>0),422);
            return app(StudioSiteTask::class)->run($s,$id,$job,true);
        }
        if ($op==='install_zip') {
            $slug=$job['slug']??null;
            $digest=$job['digest']??null;
            $blob=$data['archive']??null;
            abort_unless(($data['op']??null)==='wp_archive' && is_array($job) && count($job)===3
                && is_string($id) && preg_match('/\A[a-f0-9]{32}\z/',$id)
                && is_string($slug) && strlen($slug)<=80 && preg_match('/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/',$slug)
                && is_string($digest) && preg_match('/\A[a-f0-9]{64}\z/',$digest)
                && ($data['confirm']??null)==='UPLOAD '.$digest
                && is_string($blob) && strlen($blob)<=5592408,422);
            $zip=base64_decode($blob,true);
            abort_unless(is_string($zip) && str_starts_with($zip,"PK\x03\x04") && strlen($zip)<=4194304
                && hash_equals($digest,hash('sha256',$zip)),422);
            return app(StudioSiteTask::class)->run($s,$id,$job,true,$zip);
        }
        abort_if(($data['op']??null)==='wp_archive',422);
        abort_unless(is_string($id) && preg_match('/\A[a-f0-9]{32}\z/', $id)
            && is_array($job) && strlen(json_encode($job,JSON_THROW_ON_ERROR)) < 48000
            && in_array($op,['inventory','create','edit','trash','restore','settings','theme','install','activate','deactivate'],true)
            && !array_diff(array_keys($job), ['action','id','type','title','content','status','slug','tagline','version']),422);
        foreach ($job as $key=>$v) abort_unless($key==='id' ? is_int($v)&&$v>0 : is_string($v),422);
        abort_unless($op==='install'||$op==='inventory'||$op==='create'||preg_match('/\A[a-f0-9]{64}\z/',$job['version']??''),422);
        if ($op==='install') {
            abort_unless(count($job)===2 && preg_match('/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/',$job['slug']??'')
                && strlen($job['slug'])<=80,422);
        }
        return app(StudioSiteTask::class)->run($s,$id,$job,true);
    }

    public const TASK = <<<'PHP'
define('DISABLE_WP_CRON',true);
require __DIR__.'/wp-load.php';
function studio_check($ok){ if(!$ok || is_wp_error($ok)){http_response_code(409);exit;} }
studio_check(!is_multisite() && parse_url(home_url(),PHP_URL_HOST)===$host && parse_url(site_url(),PHP_URL_HOST)===$host);
require_once ABSPATH.'wp-admin/includes/plugin.php';
$op=$job['action'];
$id=$job['id']??0;
$hash=static fn($item)=>hash('sha256',wp_json_encode($item));
$settings=['title'=>get_option('blogname'),'tagline'=>get_option('blogdescription')];
$themes=array_keys(wp_get_themes());
$plugins=array_keys(get_plugins());
$state=[$settings,$themes,get_stylesheet(),$plugins,get_option('active_plugins')];
$inv=[];
if($op==='context' || $op==='article'){
    $front=get_option('show_on_front')==='page' ? (int)get_option('page_on_front') : 0;
    $inv=['posts'=>[]];
    $items=$op==='article' ? [get_post($id)] : get_posts(['post_type'=>['page','post'],
        'post_status'=>'publish','has_password'=>false,'numberposts'=>80,'orderby'=>'modified']);
    if ($front && $op==='context') array_unshift($items,get_post($front));
    $seen=[];
    foreach($items as $p){
        if(!$p || $p->post_status!=='publish' || $p->post_password!=='' ||
            !in_array($p->post_type,['page','post'],true) || isset($seen[$p->ID])) continue;
        $seen[$p->ID]=true;
        $item=['id'=>$p->ID,'type'=>$p->post_type,'title'=>mb_substr($p->post_title,0,180),
            'slug'=>mb_substr($p->post_name,0,180),'front'=>$p->ID===$front,'status'=>'publish','version'=>$hash($p)];
        if($op==='article'){
            studio_check($p->ID===$id && strlen($p->post_content)<=18000 &&
                !preg_match('~-----BEGIN |(?:api[_-]?key|password|token|secret|authorization|access[_-]?key)\b[\s\x22\x27]*[=:>]+\s*[\x22\x27][^\x22\x27]{5,}|(?:sk-|ghp_|AKIA)[a-z0-9_-]{12,}|[a-z]+://[^/\s]+:[^/\s]+@|bearer\s+[a-z0-9._-]{8,}~i',$p->post_content));
            $item['content']=$p->post_content;
        }
        $inv['posts'][]=$item;
    }
    if($op==='article') studio_check(count($inv['posts'])===1);
} elseif($op==='inventory'){
    $inv=['settings'=>$settings,'themes'=>$themes,'active_theme'=>get_stylesheet(),'plugins'=>$plugins,'active'=>get_option('active_plugins'),'version'=>$hash($state),'posts'=>[]];
    foreach(get_posts(['post_type'=>['page','post'],'post_status'=>['publish','draft','trash'],'numberposts'=>80,'orderby'=>'modified']) as $p){
        $inv['posts'][]=['id'=>$p->ID,'type'=>$p->post_type,'title'=>mb_substr($p->post_title,0,180),'status'=>$p->post_status,'version'=>$hash($p)];
    }
} elseif(in_array($op,['create','edit','trash','restore'],true)){
    if($op!=='create'){
        $p=get_post($id);
        studio_check($id>0 && $p && in_array($p->post_type,['page','post'],true) && $hash($p)===$job['version']);
    }
    if($op==='trash') { studio_check(EMPTY_TRASH_DAYS>0 && wp_trash_post($id)); }
    elseif($op==='restore'){studio_check(wp_untrash_post($id));}
    else{
        $args=[];
        if(isset($job['title'])) $args['post_title']=sanitize_text_field($job['title']);
        if(isset($job['content'])) $args['post_content']=wp_kses_post(strip_shortcodes($job['content']));
        if(isset($job['status'])){studio_check(in_array($job['status'],['publish','draft'],true));$args['post_status']=$job['status'];}
        studio_check($args);
        if($op==='create'){
            studio_check(in_array($job['type']??'', ['post','page'],true) && !empty($args['post_title']));
            $id=wp_insert_post(wp_slash($args+['post_type'=>$job['type'],'post_status'=>'draft']),true);
        } else $id=wp_update_post(wp_slash($args+['ID'=>$id]),true);
        studio_check($id);
        $saved=get_post($id);
        studio_check($saved && $saved->ID===$id && (!isset($args['post_status']) || $args['post_status']===$saved->post_status));
    }
} elseif (in_array($op,['install','install_zip'],true)) {
    // Never overwrite or activate implicitly.
    $slug=$job['slug'];
    studio_check((!defined('DISALLOW_FILE_MODS') || !DISALLOW_FILE_MODS) && wp_is_file_mod_allowed('studio_plugin_install'));
    studio_check(!file_exists(WP_PLUGIN_DIR.'/'.$slug) && !is_link(WP_PLUGIN_DIR.'/'.$slug)
        && !file_exists(WP_PLUGIN_DIR.'/'.$slug.'.php') && !is_link(WP_PLUGIN_DIR.'/'.$slug.'.php'));
    require_once ABSPATH.'wp-admin/includes/file.php';
    require_once ABSPATH.'wp-admin/includes/plugin-install.php';
    require_once ABSPATH.'wp-admin/includes/class-wp-upgrader.php';
    require_once ABSPATH.'wp-admin/includes/misc.php';
    studio_check(get_filesystem_method([], WP_PLUGIN_DIR)==='direct' && WP_Filesystem());
    if ($op==='install_zip') {
        studio_check(class_exists('ZipArchive') && is_array($job['parts']) && count($job['parts'])<=8);
        $link=dirname(__DIR__).'/.studio-zip-'.bin2hex(random_bytes(16)).'.zip';
        $fp=fopen($link,'xb');
        studio_check($fp);
        register_shutdown_function(static function()use($link){if(is_file($link))unlink($link);});
        foreach($job['parts'] as $name){
            $part=dirname(__DIR__).'/'.$name;
            studio_check(preg_match('/\A\.sn-plugin-[a-f0-9]{32}-[0-7]\.b64\z/',$name)
                && !is_link($part) && is_file($part) && filesize($part)<=699052);
            $bytes=base64_decode(file_get_contents($part),true);
            studio_check(is_string($bytes) && fwrite($fp,$bytes)===strlen($bytes));
        }
        fclose($fp);
        studio_check(hash_equals($job['digest'],hash_file('sha256',$link)));
        $z=new ZipArchive;
        studio_check($z->open($link,ZipArchive::CHECKCONS)===true && $z->numFiles>0 && $z->numFiles<=1500);
        $seen=[]; $size=0; $foundHeader=false;
        for($i=0;$i<$z->numFiles;$i++){
            $st=$z->statIndex($i);$name=$st['name']??'';
            $key=strtolower(rtrim($name,'/'));
            studio_check(str_starts_with($name,$slug.'/') && strlen($name)<=210 && !isset($seen[$key])
                && preg_match('~\A(?:[a-zA-Z0-9_@+-][a-zA-Z0-9_@. +-]*/)*[a-zA-Z0-9_@+-][a-zA-Z0-9_@. +-]*/?\z~',$name)
                && !preg_match('~[. ](?:/|$)|\.(?:zip|phar|phtml|exe|so|dll|cgi|sh|user\.ini)$~i',$name)
                && ($st['encryption_method']??0)===0 && ($size+=$st['size'])<=25165824
                && $z->getExternalAttributesIndex($i,$os,$attr) && in_array(($attr>>16)&0170000,[0,0040000,0100000],true));
            $seen[$key]=1;
            if(substr_count($name,'/')===1 && str_ends_with($name,'.php')){
                $header=$z->getFromIndex($i,8192);
                if(is_string($header) && preg_match('/^[ \t\/*#@]*Plugin Name:\s*\S/im',$header))$foundHeader=true;
            }
        }
        $z->close();studio_check($foundHeader);
    } else {
    $url=add_query_arg(['action'=>'plugin_information','request'=>['slug'=>$slug,'fields'=>['sections'=>0,'versions'=>0]]],
        'https://api.wordpress.org/plugins/info/1.2/');
    $res=wp_safe_remote_get($url,['timeout'=>12,'redirection'=>0,'sslverify'=>true,'limit_response_size'=>600000]);
    studio_check(wp_remote_retrieve_response_code($res)===200);
    $meta=json_decode(wp_remote_retrieve_body($res),true);
    $v=$meta['version']??'';
    $link='https://downloads.wordpress.org/plugin/'.$slug.'.'.$v.'.zip';
    studio_check(($meta['slug']??null)===$slug && preg_match('/\A[0-9][A-Za-z0-9._-]{0,40}\z/',$v)
        && ($meta['download_link']??null)===$link
        && is_php_version_compatible((string)($meta['requires_php']??''))
        && is_wp_version_compatible((string)($meta['requires']??'')));
    add_filter('http_request_args',static function($args,$url) use($link){
        if($url===$link) { $args['redirection']=0; $args['timeout']=22; $args['sslverify']=true; }
        return $args;
    },PHP_INT_MAX,2);
    }
    add_filter('upgrader_source_selection',static function($path) use($slug){
        return is_string($path) && basename($path)===$slug ? $path : new WP_Error('unexpected_source');
    },99);
    ob_start();
    $upgrader=new Plugin_Upgrader(new Automatic_Upgrader_Skin());
    $result=$upgrader->install($link,['overwrite_package'=>false,'clear_update_cache'=>false]);
    ob_end_clean();
    studio_check($result===true);
    wp_clean_plugins_cache(false);
    $main=$upgrader->plugin_info();
    $found=get_plugins();
    studio_check(is_string($main) && str_starts_with($main,$slug.'/') && isset($found[$main]) && ($op==='install_zip'||($found[$main]['Version']??null)===$v) && !is_plugin_active($main));
    $installed=['slug'=>$slug,'file'=>$main,'release'=>$found[$main]['Version']??'','active'=>false];
} else {
    studio_check($hash($state)===$job['version']);
    $slug=$job['slug']??'';
    if($op==='settings'){
        foreach(['title'=>'blogname','tagline'=>'blogdescription'] as $k=>$key)if(isset($job[$k])){
            $v=sanitize_text_field($job[$k]);update_option($key,$v);studio_check(get_option($key)===$v);
        }
    } elseif($op==='theme'){
        studio_check(in_array($slug,$themes,true)&&!wp_get_theme($slug)->errors());switch_theme($slug);studio_check(get_stylesheet()===$slug);
    } else {
        studio_check(in_array($slug,$plugins,true));
        if($op==='activate')studio_check(!is_wp_error(activate_plugin($slug)));
        else deactivate_plugins($slug);
        studio_check(is_plugin_active($slug)===($op==='activate'));
    }
}
header('Content-Type: application/json');echo wp_json_encode(['accepted'=>true,'id'=>$id,'inventory'=>$inv,'installed'=>$installed??null]);
PHP;
}
