<?php
namespace App\Services\Hermes;

use App\Models\{Service,Ticket,Setting};

final class ArazContext
{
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
