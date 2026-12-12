<?php
namespace App\Services\Messaging;

use App\Models\Customer;
use App\Models\VerifyChallenge as Challenge;
use App\Services\Finance\Wallet;
use DomainException;
use Illuminate\Support\Facades\DB;

final class VerifyBilling
{
    public function __construct(private Wallet $wallet,private NotifyGateway $gateway,private VerifyRates $rates) {}

    private function fingerprint(string $data): string
    {
        return hash_hmac('sha256',$data,config('app.key'));
    }

    public function receipt(Challenge $c): array
    {
        $state=$c->state;
        if(in_array($state,['pending','sending','checking'],true) && $c->expires_at->isPast()) $state='expired';
        return ['id'=>$c->public_id,'status'=>$state,'channel'=>$c->channel,
            'expires_at'=>$c->expires_at->toIso8601String(),'currency'=>'IRT',
            'held'=>in_array($state,['pending','sending','checking'],true)?(int)$c->amount:0,
            'charged'=>$state==='verified'?(int)$c->amount:0];
    }

    public function send(int $owner,string $phone,string $channel,string $key,int $ceiling): array
    {
        $hash=$this->fingerprint($phone);
        $request=$this->fingerprint($key);
        [$c,$created]=DB::transaction(function()use($owner,$phone,$channel,$request,$hash,$ceiling){
            $customer=Customer::lockForUpdate()->findOrFail($owner);
            if(!$customer->isActive()) throw new DomainException('inactive');
            $old=Challenge::where('customer_id',$owner)->where('idempotency_hash',$request)->lockForUpdate()->first();
            if($old){
                if($old->destination_hash!==$hash||$old->channel!==$channel)throw new DomainException('idempotency_conflict');
                return [$old,false];
            }
            $country=$this->rates->country($phone);
            $route=$this->gateway->route("customer-$owner",$country,$channel);
            $q=$this->rates->rate($country,$channel);
            if($q['amount']>$ceiling) throw new DomainException('price_changed');
            $recent=Challenge::where('customer_id',$owner)->where('created_at','>=',now()->subDay());
            if((clone $recent)->count()>=(int)$route['daily'])throw new DomainException('limit');
            $recipient=$recent->where('destination_hash',$hash);
            if((clone $recipient)->count()>=5 || $recipient->where('created_at','>',now()->subMinute())->exists())
                throw new DomainException('limit');
            if($this->wallet->availableOf($owner,'IRT',true)<$q['amount'])throw new DomainException('insufficient_credit');
            $c=Challenge::create(['customer_id'=>$owner,'public_id'=>bin2hex(random_bytes(16)),
                'destination_hash'=>$hash,'idempotency_hash'=>$request,'channel'=>$channel,'quote'=>$q,
                'amount'=>$q['amount'],'state'=>'sending','expires_at'=>now()->addMinutes(3)]);
            return [$c,true];
        });
        if(!$created)return $this->receipt($c);
        try{
            $result=$this->gateway->transport("customer-$owner",$c->quote['country'],$channel)
                ->send($channel,$phone,$c->public_id);
        }catch(\Throwable){
            // Never resend an uncertain delivery. No charge to the customer.
            $c->update(['state'=>'unconfirmed']);
            return $this->receipt($c);
        }
        $c->update(['state'=>'pending','provider_id'=>$result['verificationId']]);
        return $this->receipt($c);
    }

    public function check(int $owner,string $id,string $phone,#[\SensitiveParameter] string $code): array
    {
        $c=DB::transaction(function()use($owner,$id,$phone){
            $c=Challenge::where('customer_id',$owner)->where('public_id',$id)->lockForUpdate()->first();
            if(!$c||!hash_equals($c->destination_hash,$this->fingerprint($phone)))throw new DomainException('not_found');
            if($c->state!=='pending'||$c->expires_at->isPast()||$c->attempts>=5)throw new DomainException('not_pending');
            $c->update(['state'=>'checking','attempts'=>$c->attempts+1]);
            return $c;
        });
        try{
            $ok=$this->gateway->transport("customer-$owner",$c->quote['country'],$c->channel)
                ->check($c->channel,$phone,$id,$code);
        }catch(\Throwable){
            $c->update(['state'=>'unconfirmed']);
            return $this->receipt($c);
        }
        return DB::transaction(function()use($c,$owner,$ok){
            $customer=Customer::lockForUpdate()->findOrFail($owner);
            $c=Challenge::lockForUpdate()->findOrFail($c->id);
            if($c->state!=='checking')throw new DomainException('not_pending');
            if($c->expires_at->isPast()||!$customer->isActive()) $c->update(['state'=>'expired']);
            elseif(!$ok) $c->update(['state'=>$c->attempts>=5?'failed':'pending']);
            else{
                // Release this hold and post the debit under the same customer lock.
                $c->update(['state'=>'verified']);
                $this->wallet->debit($owner,'IRT',(int)$c->amount,'verify_success',$c,'ServerNet Verify '.$c->public_id);
            }
            return $this->receipt($c);
        });
    }
}
