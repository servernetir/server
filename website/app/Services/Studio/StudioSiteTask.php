<?php

namespace App\Services\Studio;

use App\Models\Service;
use App\Services\Provisioning\WhmClient;
use Illuminate\Support\Facades\Cache;

/** One fixed task per approval, on the hosting account only. The caller cannot supply a PHP template. */
final class StudioSiteTask
{
    public function run(Service $s, string $id, array $job, bool $wordpress, ?string $archive=null): array
    {
        abort_unless(preg_match('/\A[a-f0-9]{32}\z/', $id),422);
        $op = $job['action'];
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
            foreach ($wordpress ? ['wp-load.php','wp-config.php','wp-settings.php'] : [] as $name) {
                $file=$call('get_file_information',['path'=>'public_html/'.$name]);
                abort_unless(($file['fullpath']??'')===$dir.'/'.$name && ($file['type']??'')==='file'
                    && ($file['uid']??-1)===($info['uid']??-2),409);
            }
            $ip=gethostbyname($s->domain);
            abort_unless(filter_var($ip,FILTER_VALIDATE_IP,FILTER_FLAG_IPV4|FILTER_FLAG_GLOBAL_RANGE),409);
            abort_unless(Cache::add('studio:site:'.$id,true,600),409);
            $name='studio-wp-'.bin2hex(random_bytes(16)).'.php';
            $proof=bin2hex(random_bytes(32));
            $private='studio-job-'.bin2hex(random_bytes(16)).'.json';
            $parts=[];
            if ($archive!==null) {
                for ($i=0;$i*524288<strlen($archive);$i++) $parts[]='.sn-plugin-'.$id.'-'.$i.'.b64';
                $job['parts']=$parts;
            }
            $payload=base64_encode(json_encode([$job,$s->domain,substr(hash('sha256',implode(':',[$s->customer_id,$s->id,$s->server_id,$s->username,$s->domain])),0,32),$id],JSON_THROW_ON_ERROR));
            $source=strtr(self::HEADER."\n".($wordpress ? StudioWordPress::TASK : StudioLaravel::TASK),[
                'TASK_PROOF'=>hash('sha256',$proof),'TASK_EXPIRY'=>(string)(time()+120),
                'TASK_FILE'=>$private, 'TASK_DIGEST'=>hash('sha256',$payload),
            ]);
            $path='public_html/'.$name;
            try {
                foreach ($parts as $i=>$part) {
                    $call('save_file_content',['dir'=>'.','file'=>$part,'content'=>base64_encode(substr($archive,$i*524288,524288)),
                        'from_charset'=>'utf-8','to_charset'=>'utf-8','fallback'=>0]);
                }
                $call('save_file_content',['dir'=>'.','file'=>$private,'content'=>$payload,'from_charset'=>'utf-8','to_charset'=>'utf-8','fallback'=>0]);
                $call('save_file_content',['dir'=>'public_html','file'=>$name,'content'=>$source,'from_charset'=>'utf-8','to_charset'=>'utf-8','fallback'=>0]);
                $read=$call('get_file_content',['dir'=>'public_html','file'=>$name,'update_html_document_encoding'=>0]);
                abort_unless(($read['path']??'')===$dir.'/'.$name && ($read['content']??'')===$source,409);
                app(StudioHosting::class)->current($s);
                $curl=curl_init('https://'.$s->domain.'/'.$name);
                $out='';
                curl_setopt_array($curl,[CURLOPT_RESOLVE=>[$s->domain.':443:'.$ip],CURLOPT_PROXY=>'',
                    CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_SSL_VERIFYHOST=>2,
                    CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_TIMEOUT=>55,CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>'',
                    CURLOPT_HTTPHEADER=>['X-Studio-Task: '.$proof],CURLOPT_WRITEFUNCTION=>static function($ch,$chunk)use(&$out){
                        $out.=$chunk;return strlen($out)>410000?0:strlen($chunk);
                    }]);
                abort_unless(curl_exec($curl)===true && curl_getinfo($curl,CURLINFO_RESPONSE_CODE)===200,409);
                $result=json_decode($out,true,8);
                abort_unless(($result['accepted']??false)===true,502);
                if (!$wordpress) return array_intersect_key($result,array_flip(['accepted','engine','release','paths','files','versions','file','source','version','backup','restored']));
                return ['accepted'=>true,'id'=>intval($result['id']??0),'inventory'=>in_array($op,['inventory','context','article'],true)?($result['inventory']??[]):[],
                    'installed'=>in_array($op,['install','install_zip'],true)?($result['installed']??null):null];
            } finally {
                foreach($parts as $part) {
                    try { $call('delete_file',['path'=>$part]); } catch (\Throwable) {}
                }
                try { $call('delete_file',['path'=>$path]); }
                finally {
                    try { $call('delete_file',['path'=>$private]); } catch (\Throwable) {}
                }
            }
        } finally {
            $lock->release();
        }
    }

    private const HEADER = <<<'PHP'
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
[$job,$host,$instance,$operation]=json_decode(base64_decode($payload),true);
PHP;
}
