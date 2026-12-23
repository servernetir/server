<?php
namespace App\Services\Hermes;
use App\Models\Ticket;
use App\Services\Ticket\SupportAutopilotWriter;
use Illuminate\Support\Facades\RateLimiter;

final class ArazSmartDraft
{
    private function sensitive(string $s):bool
    {
        return (new HermesSupportPolicy)->classify('',$s,'technical')==='credentials'
            || preg_match('~(?:nvapi-|sk-|ssh-rsa|BEGIN .*PRIVATE|گذرواژه|کد ملی|شماره کارت|شماره شبا|رمز|otp\b|verification code|şifre|authorization:|://[^/\s]+@)~iu',$s);
    }

    public function draft(Ticket $ticket,string $tone,int $actor,int $selected=0):array
    {
        $rows=$ticket->visibleMessages()->orderByDesc('id')->limit(6)->get()->reverse();
        if($rows->isEmpty())return ['ok'=>false,'error'=>'پیام قابل بررسی وجود ندارد.'];
        $thread=[];
        foreach($rows as $m)$thread[]=['role'=>$m->author_role==='staff'?'support':'customer','text'=>(string)$m->body];
        $q=$ticket->subject."\n".implode("\n",array_column($thread,'text'));
        if(ArazCoach::needsReview($q) || $this->sensitive($q))return ['ok'=>false,'error'=>'اطلاعات حساس تشخیص داده شد. بررسی دستی لازم است.'];
        if(RateLimiter::tooManyAttempts('nv-draft:'.$actor,10))return ['ok'=>false,'error'=>'یک دقیقه بعد دوباره امتحان کنید.'];
        RateLimiter::hit('nv-draft:'.$actor,60);
        $lookup=$ticket->subject."\n".implode("\n",array_column(array_filter(array_slice($thread,-3),fn($m)=>$m['role']==='customer'),'text'));
        $clean=static function(string $v){
            $v=app(SupportAutopilotWriter::class)->redact($v);
            return preg_replace('~\b(?:[a-z0-9-]+\.)+[a-z]{2,}\b|[0-9۰-۹٠-٩]{5,}|/home/[^/\s]+|[a-z0-9_-]{32,}~iu','[redacted]',$v);
        };
        foreach($thread as &$row)$row['text']=mb_substr($clean($row['text']),0,1200);
        unset($row);
        $last=collect($thread)->last(fn($row)=>$row['role']==='customer')['text']??'';
        if(!$last||preg_match('~کارشناس انسانی|پاسخ خودکار نمی|human agent|no ai~iu',$last))return ['ok'=>false,'error'=>'بررسی انسانی لازم است.'];
        $subject=mb_substr($clean((string)$ticket->subject),0,160);
        $query=$last."\n".$subject;
        $live=app(BrainRetrieval::class)->retrieve($query);
        $ctx=app(ArazContext::class);
        $lessons=$ctx->lessons($ticket,$query);
        $service=$ctx->resolve($ticket,$lookup,$selected);
        $facts=$ctx->facts($ticket,$service);
        $serviceChecked=!empty($facts);
        $facts+=app(RelationshipHistory::class)->ticketHints($ticket);
        $refs=[];
        foreach(app(HermesApprovedBusinessKnowledge::class)->read($query)['references']??[] as $ref){
            $excerpt=(string)$ref['excerpt'];
            if(!$this->sensitive($excerpt))$refs[]=mb_substr($clean($excerpt),0,450);
        }
        $rank=app(ArazGuidance::class)->select($query,$live['checks'],array_merge($lessons,array_slice($refs,0,2)));
        $hints=array_values(array_unique(array_merge(
            array_slice(array_values(ArazCoach::lessons($query)),0,3),
            $rank['hints']
        )));
        if($subject!=='')array_unshift($thread,['role'=>'subject','text'=>$subject]);
        $labels=['n'=>'professional and warm','s'=>'concise, two sentences','a'=>'empathetic and apologetic','f'=>'formal'];
        foreach([ArazReply::PRIMARY,ArazReply::BACKUP] as $choice){
            try{
                $r=app(ArazReply::class)->generate($choice,$thread,$hints,$facts,$labels[$tone]??$labels['n']);
                if(ArazCoach::needsReview($r['text'])||ArazReview::check($r)!=='pass'||$this->sensitive($r['text'])||$clean($r['text'])!==$r['text'])continue;
                $used=array_intersect($hints,$live['checks']);
                return ['ok'=>true,'text'=>$r['text'],'model'=>explode('/',ArazReply::MODELS[$choice])[1],
                    'brain'=>$live['state'],'brain_scanned'=>$live['scanned'],'brain_used'=>count($used),
                    'history_used'=>count(array_intersect($hints,$lessons)),'references'=>count($hints),
                    'service_checked'=>$serviceChecked,'service_id'=>$service?:null,'live_verified'=>isset($facts['provider_power'])||isset($facts['hosting_suspended']),'ranked'=>$rank['ranked']];
            }catch(\Throwable){continue;}
        }
        return ['ok'=>false,'error'=>'پاسخ قابل‌اعتماد آماده نشد. بررسی دستی لازم است.'];
    }
}
