<?php
namespace App\Services\Hermes;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

final class BrainRetrieval
{
    private const QUEUE = 'araz-search:queue:v1';
    private const RULES = [
        'php'=>'Verify effective PHP version and SAPI for the domain, not only installation.',
        'network'=>'Distinguish provider rules, guest firewall and listening process.',
        'dns'=>'Distinguish delegation, authoritative record and resolver cache.',
        'gpu'=>'Distinguish GPU reservation, actual deployment and application readiness.',
        'billing'=>'Check payment, invoice and provisioning as separate events.',
        'balance'=>'Separate total, reserved and usable funds. A deposit may not release a hold.',
        'mail'=>'Separate authentication from DNS records and delivery results.',
        'app'=>'Distinguish application runtime, listener and host availability.',
        'backup'=>'Distinguish replication from a verified restore point.',
        'delivery'=>'A timeout does not establish order failure. Avoid duplicate orders.',
        'identity'=>'Do not ask for identity documents in the ticket.',
        'ssl'=>'Distinguish domain validation, certificate issuance and deployment.',
    ];

    public function retrieve(string $query): array
    {
        $fallback=['state'=>'offline','checks'=>[],'sources'=>[],'scanned'=>0];
        $q=mb_strtolower(strtr(mb_substr($query,0,3200),['ي'=>'ی','ك'=>'ک','‌'=>' ']));
        $words=preg_split('/[^\p{L}\p{N}]+/u',$q,-1,PREG_SPLIT_NO_EMPTY) ?: [];
        $words=array_diff(array_unique($words),explode(' ','این برای لطفا مشکل سلام است شده چرا پس بعد دارم شما چطور کدام روی ممنون سرور the and from does my not for with what how can please your redacted bir için var'));
        $words=array_values(array_filter($words,fn($s)=>mb_strlen($s)>=3 && mb_strlen($s)<=40 && (!is_numeric($s)||strlen($s)===3)));
        if(!$words)return ['state'=>'empty']+$fallback;
        try {
            if(!Cache::get('araz-search:online'))return $fallback;
            $id=bin2hex(random_bytes(16));
            $job=['id'=>$id,'until'=>microtime(true)+5,'terms'=>array_map(fn($w)=>hash('sha256',$id.$w),array_slice($words,0,36))];
            Cache::lock(self::QUEUE.':lock',3)->block(1,function()use($job){
                $jobs=$this->pending();
                if(count($jobs)>=12)throw new \RuntimeException('Busy');
                $jobs[]=$job;
                Cache::put(self::QUEUE,$jobs,8);
            });
            do {
                usleep(100000);
                $data=Cache::get('araz-search:result:'.$id);
                if(is_array($data))return $data;
            } while(microtime(true)<$job['until']);
        } catch(\Throwable) {}
        return $fallback;
    }

    private function pending():array
    {
        return array_values(array_filter(Cache::get(self::QUEUE,[]),fn($j)=>$j['until']>microtime(true)));
    }

    public function exchange(Request $request)
    {
        $body=$request->getContent();
        $sig=base64_decode((string)$request->header('X-Araz-Signature'),true);
        $key=base64_decode(trim((string)@file_get_contents(storage_path('app/private/araz-search.pub'))),true);
        if(strlen($body)>16384 || strlen((string)$sig)!==64 || strlen((string)$key)!==32 ||
            !sodium_crypto_sign_verify_detached($sig,'araz-v1:'.$body,$key))return response()->json([],403);
        $m=json_decode($body,true,8);
        if(!is_array($m)||abs(time()-($m['at']??0))>60 || !preg_match('/^[a-f0-9]{32}$/D',$m['nonce']??'')
            || !Cache::add('araz-search:nonce:'.$m['nonce'],1,130))return response()->json([],403);
        if(($m['op']??'')==='deliver'){
            $r=$m['result']??[];
            $id=$r['id']??'';
            if(!preg_match('/^[a-f0-9]{32}$/D',$id)||!Cache::pull('araz-search:sent:'.$id))return response()->json(['expired'=>true]);
            $checks=[];
            foreach(array_slice($r['checks']??[],0,4) as $k)if(isset(self::RULES[$k]))$checks[]=self::RULES[$k];
            foreach(array_slice($r['excerpts']??[],0,2) as $s){
                if(is_string($s) && mb_strlen($s)<=350 && strip_tags($s)===$s
                    && !preg_match('/https?:|@|\d{5}|password|secret|bearer|توکن|رمز/iu',$s))$checks[]=$s;
            }
            $sources=array_values(array_filter(array_slice($r['sources']??[],0,6),fn($s)=>preg_match('/^[a-f0-9]{12}$/D',$s)));
            $scanned=(int)$r['scanned'];
            $state=$scanned<1?'offline':($checks?'matched':'empty');
            Cache::put('araz-search:result:'.$id,compact('checks','sources','scanned','state'),10);
            return response()->json(['ok'=>true]);
        }
        if(($m['op']??'')!=='poll')return response()->json([],400);
        Cache::put('araz-search:online',true,40);
        $end=microtime(true)+14;
        do {
            if($this->pending()){
                $job=Cache::lock(self::QUEUE.':lock',3)->block(1,function(){
                    $items=$this->pending();
                    $first=array_shift($items);
                    Cache::put(self::QUEUE,$items,8);
                    return $first;
                });
                if($job){
                    Cache::put('araz-search:sent:'.$job['id'],true,8);
                    return response()->json($job)->header('Cache-Control','no-store');
                }
            }
            usleep(250000);
        }while(microtime(true)<$end);
        return response()->json(['idle'=>true]);
    }
}
