<?php
namespace App\Services\Radar;
use App\Models\{Service,CloudInstance};
use App\Services\Cloud\CloudManager;
final class ClientPulse
{
    private static function active(){
        return Service::query()->where('status','active')->with(['customer','server'])->get()->reject(fn($s)=>$s->isInternalInfrastructure());
    }
    public static function check(){
        $lock=fopen(Ledger::dir().'/client-check.lock','c+');
        if(!$lock||!flock($lock,LOCK_EX|LOCK_NB))return;
        $all=self::active();$rows=[];$sites=[];$instances=CloudInstance::whereIn('service_id',$all->pluck('id'))->get()->keyBy('service_id');
        $ir=Pulse::read('node-iran');
        $vm=Pulse::live($ir)?array_column($ir['guests']??[],2,0):[];
        foreach($all as $s){
            $i=$instances->get($s->id);
            $type=$s->isCloud()?($i?->provider??'cloud'):($s->server?->type??'other');
            $rows[$s->id]=['id'=>$s->id,'type'=>$type,'result'=>'unknown'];
            if(in_array($type,['whm','plesk'],true)){
                $sites[$s->id]=strtolower(trim((string)$s->domain));continue;
            }
            if($type==='hetzner_storage'&&$s->server&&($id=$s->provision_meta['hetzner_box_id']??null)){
                $r=Pulse::read('box-'.$s->id);
                if(Pulse::live($r,1200)){$rows[$s->id]['result']=$r['result'];$rows[$s->id]['at']=$r['at'];}
            }
            if(!$i)continue;
            if($type==='proxmox'&&isset($vm[$i->provider_ref])){
                $rows[$s->id]['result']=$vm[$i->provider_ref]?'running':'off';
                $rows[$s->id]['at']=$ir['at'];continue;
            }
            if(!preg_match('/^[a-z0-9-]+$/D',$type))continue;
            $p=Pulse::read('cloud-'.$type);
            $fresh=Pulse::live($p,1200)&&isset($p['items'][$s->id]);
            $at=$fresh?$p['at']:($i->synced_at?->timestamp??0);
            $value=$fresh?$p['items'][$s->id]:$i->status;
            if($at>time()-1200&&$at<=time()+20&&in_array($value,['running','off','stopped','suspended','pending','error','missing','unknown'])){
                $rows[$s->id]['result']=$value;$rows[$s->id]['at']=$at;
            }
        }
        // Spread requests over the minute ticks. Do not mix observation time with inventory age.
        $old=array_column(Pulse::read('clients')['items']??[],null,'id');
        $start=microtime(true);$when=[];
        foreach($sites as $id=>$d){
            $prior=$old[$id]??[];
            if(isset($prior['at'])&&($prior['type']??'')===$rows[$id]['type']&&($prior['domainKey']??'')===hash('sha256',$d)&&Pulse::live($prior,1200)){
                $rows[$id]=$prior;
            }
            $when[$id]=$rows[$id]['at']??0;
        }
        asort($when);$done=0;
        foreach($when as $id=>$at){
            if($at>time()-300||$done>=5||microtime(true)-$start>13)break;
            if($done++)usleep(220000);
            $d=$sites[$id];
            $row=['id'=>$id,'type'=>$rows[$id]['type'],'at'=>time(),'domainKey'=>hash('sha256',$d),'result'=>'unknown'];
            $rows[$id]=$row;
            if(!filter_var($d,FILTER_VALIDATE_DOMAIN,FILTER_FLAG_HOSTNAME)||!str_contains($d,'.')||!preg_match('/\.[a-z][a-z0-9-]+$/D',$d))continue;
            $ip=gethostbyname($d.'.');
            if(!filter_var($ip,FILTER_VALIDATE_IP,FILTER_FLAG_IPV4|FILTER_FLAG_GLOBAL_RANGE)){
                $rows[$id]['result']='dns';continue;
            }
            $h=curl_init("https://".$d."/");
            curl_setopt_array($h,[CURLOPT_RESOLVE=>[$d.':443:'.$ip],CURLOPT_IPRESOLVE=>CURL_IPRESOLVE_V4,
                CURLOPT_PROXY=>'',CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS,CURLOPT_FOLLOWLOCATION=>false,
                CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_CERTINFO=>true,
                CURLOPT_CONNECTTIMEOUT=>3,CURLOPT_TIMEOUT=>8,CURLOPT_USERAGENT=>'ServerNetRadar/2.0',
                CURLOPT_WRITEFUNCTION=>static fn()=>0]);
            curl_exec($h);
            $code=curl_getinfo($h,CURLINFO_RESPONSE_CODE);$err=curl_errno($h);
            $row['result']=match(true){
                $err===60=>'cert',$err===35=>'tls',$err===28=>'timeout',
                !in_array($err,[0,23])||!$code=>'network',
                $code>=200&&$code<300=>'ok',$code>=300&&$code<400=>'redirect',default=>'http'};
            $row['http']=$code;
            $row['ms']=round(curl_getinfo($h,CURLINFO_STARTTRANSFER_TIME)*1000);
            $end=strtotime(curl_getinfo($h,CURLINFO_CERTINFO)[0]['Expire date']??'');
            if($end)$row['days']=(int)floor(($end-time())/86400);
            $rows[$id]=$row;
        }
        $faults=count(array_filter($rows,fn($r)=>in_array($r['type'],['whm','plesk'])&&(!in_array($r['result'],['ok','redirect','unknown'])||($r['days']??99)<10)));
        Ledger::write(Ledger::dir().'/clients.json',['at'=>time(),'items'=>array_values($rows),'sites'=>count($sites),'faults'=>$faults]);
    }
    public static function provider($provider){
        if($provider==='storage'){
            foreach(self::active() as $s){
                if($s->server?->type!=='hetzner_storage'||!($id=$s->provision_meta['hetzner_box_id']??null)||!ctype_digit((string)$id))continue;
                $r=(new \App\Services\Provisioning\HetznerStorageClient($s->server))->getBox($id);
                $b=$r['data']['storage_box']??[];
                if(!empty($r['ok'])&&(string)($b['id']??'')===(string)$id){
                    Ledger::write(Ledger::dir().'/box-'.$s->id.'.json',['at'=>time(),'result'=>($b['status']??'')==='active'?'available':'unknown']);
                }
            }
            return;
        }
        if(!array_key_exists($provider,CloudManager::DRIVERS)||$provider==='proxmox')return;
        $refs=CloudInstance::where('provider',$provider)->whereIn('service_id',Service::where('status','active')->select('id'))->pluck('provider_ref','service_id');
        if($refs->isEmpty())return;
        $driver=app(CloudManager::class)->driver($provider);
        if(!$driver||!$driver->isConfigured())return;
        if(in_array($provider,['lightnode','vpstc'],true)){
            $items=[];
            foreach($refs as $id=>$ref){
                try{$items[$id]=$driver->radarPower((string)$ref);}catch(\Throwable){$items[$id]='unknown';}
            }
            Ledger::write(Ledger::dir().'/cloud-'.$provider.'.json',['at'=>time(),'items'=>$items]);
            return;
        }
        $r=$driver->listServers();
        if(empty($r['ok']))return;
        $states=array_column($r['servers'],'status','ref');$items=[];
        foreach($refs as $id=>$ref){
            $s=$states[$ref]??'missing';
            $items[$id]=in_array($s,['running','off','stopped','suspended','pending','error','missing'],true)?$s:'unknown';
        }
        Ledger::write(Ledger::dir().'/cloud-'.$provider.'.json',['at'=>time(),'items'=>$items]);
    }
}
