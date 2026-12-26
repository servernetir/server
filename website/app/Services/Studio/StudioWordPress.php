<?php

namespace App\Services\Studio;

use App\Models\Service;
use App\Services\Provisioning\WhmClient;
use Illuminate\Support\Facades\Cache;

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
        abort_unless(is_string($id) && preg_match('/\A[a-f0-9]{32}\z/', $id)
            && is_array($job) && strlen(json_encode($job,JSON_THROW_ON_ERROR)) < 48000
            && in_array($op,['inventory','create','edit','trash','restore','settings','theme','activate','deactivate'],true)
            && !array_diff(array_keys($job), ['action','id','type','title','content','status','slug','tagline','version']),422);
        foreach ($job as $key=>$v) abort_unless($key==='id' ? is_int($v)&&$v>0 : is_string($v),422);
        abort_unless($op==='inventory'||$op==='create'||preg_match('/\A[a-f0-9]{64}\z/',$job['version']??''),422);
        abort_unless(StudioHosting::eligible($s) && filter_var($s->domain,FILTER_VALIDATE_DOMAIN,FILTER_FLAG_HOSTNAME),409);
        $lock = Cache::lock('studio-file:'.$s->id,180);
        abort_unless($lock->get(),409);
        try {
            app(StudioHosting::class)->current($s);
            $client=new WhmClient($s->server);
            abort_unless($client->accountState($s->username,$s->domain)===true,409);
            $call=static function($fn,$args) use ($client,$s) {
                $reply=$client->uapiAs($s->username,'Fileman',$fn,$args);
                abort_unless($reply['ok']??false,502);
                return $reply['data'];
            };
            $info=$call('get_file_information',['path'=>'public_html']);
            $dir=$info['fullpath']??'';
            abort_unless(($info['type']??'')==='dir' && preg_match('~\A/home[0-9]*/'.preg_quote($s->username,'~').'/public_html\z~',$dir),409);
            foreach (['wp-load.php','wp-config.php','wp-settings.php'] as $name) {
                $file=$call('get_file_information',['path'=>'public_html/'.$name]);
                abort_unless(($file['fullpath']??'')===$dir.'/'.$name && ($file['type']??'')==='file'
                    && ($file['uid']??-1)===($info['uid']??-2),409);
            }
            $ip=gethostbyname($s->domain);
            abort_unless(filter_var($ip,FILTER_VALIDATE_IP,FILTER_FLAG_IPV4|FILTER_FLAG_GLOBAL_RANGE),409);
            abort_unless(Cache::add('studio:wp:'.$id,true,600),409);
            $name='studio-wp-'.bin2hex(random_bytes(16)).'.php';
            $proof=bin2hex(random_bytes(32));
            $private='studio-job-'.bin2hex(random_bytes(16)).'.json';
            $payload=base64_encode(json_encode([$job,$s->domain],JSON_THROW_ON_ERROR));
            $source=strtr(self::TASK,[
                'TASK_PROOF'=>hash('sha256',$proof),'TASK_EXPIRY'=>(string)(time()+60),
                'TASK_FILE'=>$private, 'TASK_DIGEST'=>hash('sha256',$payload),
            ]);
            $path='public_html/'.$name;
            try {
                $call('save_file_content',['dir'=>'.','file'=>$private,'content'=>$payload,'from_charset'=>'utf-8','to_charset'=>'utf-8','fallback'=>0]);
                $call('save_file_content',['dir'=>'public_html','file'=>$name,'content'=>$source,'from_charset'=>'utf-8','to_charset'=>'utf-8','fallback'=>0]);
                $read=$call('get_file_content',['dir'=>'public_html','file'=>$name,'update_html_document_encoding'=>0]);
                abort_unless(($read['path']??'')===$dir.'/'.$name && ($read['content']??'')===$source,409);
                app(StudioHosting::class)->current($s);
                $curl=curl_init('https://'.$s->domain.'/'.$name);
                $out='';
                curl_setopt_array($curl,[CURLOPT_RESOLVE=>[$s->domain.':443:'.$ip],CURLOPT_PROXY=>'',
                    CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_SSL_VERIFYHOST=>2,
                    CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_TIMEOUT=>25,CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>'',
                    CURLOPT_HTTPHEADER=>['X-Studio-Task: '.$proof],CURLOPT_WRITEFUNCTION=>static function($ch,$chunk)use(&$out){
                        $out.=$chunk;return strlen($out)>128000?0:strlen($chunk);
                    }]);
                abort_unless(curl_exec($curl)===true && curl_getinfo($curl,CURLINFO_RESPONSE_CODE)===200,409);
                $result=json_decode($out,true,8);
                abort_unless(($result['accepted']??false)===true,502);
                return ['accepted'=>true,'id'=>intval($result['id']??0),'inventory'=>$op==='inventory'?($result['inventory']??[]):[]];
            } finally {
                try { $call('delete_file',['path'=>$path]); }
                finally {
                    try { $call('delete_file',['path'=>$private]); } catch (\Throwable) {}
                }
            }
        } finally {
            $lock->release();
        }
    }

    private const TASK = <<<'PHP'
<?php
ini_set('display_errors','0');
header('Cache-Control: no-store');
if ($_SERVER['REQUEST_METHOD']!=='POST' || time()>TASK_EXPIRY ||
    !hash_equals('TASK_PROOF',hash('sha256',$_SERVER['HTTP_X_STUDIO_TASK']??''))) {http_response_code(404);exit;}
$file=dirname(__DIR__).'/TASK_FILE';
$once=is_link($file)?false:fopen($file,'r+');
if (!$once || !flock($once,LOCK_EX)){http_response_code(409);exit;}
$payload=stream_get_contents($once);
if(!hash_equals('TASK_DIGEST',hash('sha256',$payload))||!ftruncate($once,0)){http_response_code(409);exit;}
fclose($once);
[$job,$host]=json_decode(base64_decode($payload),true);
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
if($op==='inventory'){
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
    }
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
header('Content-Type: application/json');echo wp_json_encode(['accepted'=>true,'id'=>$id,'inventory'=>$inv]);
PHP;
}
