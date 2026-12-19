<?php
namespace App\Services\Hermes;

use App\Models\{Service,Ticket,Setting};

final class ArazContext
{
    /** Untrusted prose can narrow an owned set, never grant access. */
    public function resolve(Ticket $ticket,string $question,int $selected=0,?\DateTimeInterface $asOf=null):int
    {
        if(!$ticket->exists||!$ticket->customer_id)return 0;
        $owned=Service::where('customer_id',$ticket->customer_id);
        if($asOf)$owned->where('created_at','<=',$asOf);
        $fixed=$ticket->subject_ref_type==='service'?(int)$ticket->subject_ref_id:$selected;
        if($fixed||$ticket->subject_ref_type==='service')return $fixed>0&&$owned->whereKey($fixed)->exists()?$fixed:0;
        $q=mb_strtolower(strtr($question,array_combine(mb_str_split('۰۱۲۳۴۵۶۷۸۹'),range(0,9))));
        preg_match_all('~(?:sn-svc-|(?:service|سرویس|سرور)\s*(?:شماره|id)?\s*[#:‌-]?\s*)(\d{2,9})(?!\d)~iu',$q,$ids);
        $ids=array_unique($ids[1]);
        if(count($ids)>1)return 0;
        $rows=$owned->limit(101)->get(['id','name','domain','server_ip','cloud_plan_id','server_id','cancelled_at']);
        if($rows->count()>100)return 0;
        $hits=[];
        foreach($rows as $s){
            if(in_array($s->id,$ids))$hits[$s->id]=true;
            foreach([$s->domain,$s->server_ip,$s->name] as $i=>$v){
                $v=mb_strtolower(trim((string)$v));
                if(mb_strlen($v)<5||($i===2&&!preg_match('/[0-9]/',$v)))continue;
                if(preg_match('~(?<![\pL\pN._-])'.preg_quote($v,'~').'(?![\pL\pN_-]|\.[\pL\pN])~u',$q))$hits[$s->id]=true;
            }
        }
        if($ids&&!isset($hits[reset($ids)]))return 0;
        if($hits)return count($hits)===1?(int)array_key_first($hits):0;
        if(preg_match('~(?:\d+\.){3}\d+|sn-svc-|vps-[a-z0-9]+|\b[a-z0-9-]+\.[a-z]{2,}\b~i',$q))return 0;
        $cloud=preg_match('~سرور|vps|server|ماشین مجازی|gpu|ژوپیتر|jupyter|ssh|rdp~iu',$q);
        $host=preg_match('~هاست|cpanel|plesk|وردپرس|wordpress|lscache|elementor|سایت~iu',$q);
        if($cloud===$host)return 0;
        $matches=$rows->filter(fn($s)=> (!$s->cancelled_at||$s->cancelled_at>($asOf??now())) && ($cloud?$s->cloud_plan_id:$s->server_id));
        return $matches->count()===1?(int)$matches->first()->id:0;
    }

    /** No text, amounts, IP addresses, names or identifiers from customer records. */
    public function facts(Ticket $ticket, int $selected=0):array
    {
        if(!$ticket->exists || !$ticket->customer_id)return [];
        $id=$ticket->subject_ref_type==='service'?(int)$ticket->subject_ref_id:$selected;
        if(!$id)return [];
        $service=Service::where('customer_id',$ticket->customer_id)->whereKey($id)->first();
        if(!$service)return [];
        $v=app(HermesServiceInvestigation::class)->read($service);
        if(($v['result']??'')!=='verified')return [];
        $facts=['current_database_status'=>$v['database_status'],'recorded_reason'=>$v['cause_code']];
        if($v['wallet']){
            $facts['funds_reserved_now']=$v['wallet']['reserved_total_irt']>0;
            $facts['available_below_hourly_rate_now']=$v['current_wallet_explains_credit_gate'];
        }
        $invoice=$service->invoices()->where('customer_id',$ticket->customer_id)->latest('id')->value('status');
        if(in_array($invoice,['paid','partial','overdue','unpaid'],true))$facts['latest_invoice']=$invoice;
        if(in_array($service->provision_status,['done','pending','failed','processing'],true))$facts['provisioning']=$service->provision_status;
        if($service->cloud_plan_id)$facts['delivery_history_exists']=$service->hasCloudDeliveryHistory();
        if(!in_array($service->status,['cancelled','terminated','deleted'],true)){
            try{
                $d=app(HermesReadOnlyDiagnostics::class)->inspect($service);
                foreach($d['checks']??[] as $c){
                    if(($c['result']??'')!=='verified'||abs(time()-($c['at']??0))>185)continue;
                    if($c['check']==='cloud_status'&&in_array($c['status'],['running','off','stopped','building','deleted','suspended','error'],true))$facts['provider_power']=$c['status'];
                    if($c['check']==='whm_account')$facts['hosting_suspended']=$c['suspended'];
                }
            }catch(\Throwable){}
        }
        return $facts;
    }

    /** Consume the owner's existing experience index, without refreshing or writing it. */
    public function lessons(Ticket $ticket,string $q):array
    {
        if(!$ticket->exists||Setting::get('hermes_support_learning_enabled')!=='1')return [];
        try {
            $ops=app(HermesOperations::class);
            if(!$ops->enabled()||!($owner=$ops->owner()))return [];
            $index=app(HermesOperationsStore::class)->read($owner)['support_experience']??[];
            if(empty($index['case_count']))return [];
            $history=app(HermesSupportExperience::class);
            $cases=(function()use($history,$index,$owner){
                foreach($history->cases($owner,$index) as $case){
                    if($case['outcome']==='customer_confirmed_report')yield $case;
                }
            })();
            unset($index['case_count']);
            $rows=HermesSupportExperience::retrieve($index,$ticket->id,$ticket->customer_id,$q,$cases);
            return array_slice(array_column($rows['related_case_patterns'],'lesson'),0,3);
        } catch(\Throwable) {return [];}
    }
}
