<?php
namespace App\Http\Controllers\Api;

use App\Models\VerifyChallenge;
use App\Services\Messaging\VerifyBilling;
use App\Services\Messaging\VerifyRates;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use DomainException;

final class VerifyController
{
    public function __invoke(Request $request, VerifyBilling $billing,VerifyRates $rates)
    {
        $op=$request->route('operation');
        $owner=(int)$request->attributes->get('api_customer')->id;
        $headers=['Cache-Control'=>'private, no-store','X-Robots-Tag'=>'noindex'];
        if($request->query()||strlen($request->getContent())>2048||!$request->isJson())
            return response()->json(['error'=>'json_body_required'],400,$headers);
        $input=$request->json()->all();
        $input['key']=$request->header('Idempotency-Key');
        $rules=match($op){
            'rates'=>[],
            'status'=>['id'=>'required|string|regex:/^[0-9a-f]{32}$/D'],
            'send'=>['phone'=>'required|string|regex:/^\+[1-9]\d{7,14}$/D','channel'=>'required|in:SMS,WhatsApp',
                'consent'=>'required|accepted','key'=>'required|string|min:16|max:100',
                'max_irt'=>'required|integer|min:1|max:100000000'],
            'check'=>['phone'=>'required|string|regex:/^\+[1-9]\d{7,14}$/D','id'=>'required|string|regex:/^[0-9a-f]{32}$/D',
                'code'=>'required|string|regex:/^[0-9]{6}$/D'],
        };
        if(Validator::make($input,$rules)->fails())return response()->json(['error'=>'invalid_input'],422,$headers);
        try{
            if($op==='rates'){
                $rows=$rates->display();
                if(!$rows)throw new DomainException('price_unavailable');
                $out=[];
                foreach($rows as $cc=>$channels)foreach($channels as $ch=>$q)$out[$cc][$ch]=$q['amount'];
                return response()->json(['currency'=>'IRT','per_success'=>$out],200,$headers);
            }
            if($op==='status'){
                $c=VerifyChallenge::where('customer_id',$owner)->where('public_id',$input['id'])->first();
                if(!$c)throw new DomainException('not_found');
                $data=$billing->receipt($c);
            }elseif($op==='send'){
                $data=$billing->send($owner,$input['phone'],$input['channel'],$input['key'],(int)$input['max_irt']);
            }else{
                $data=$billing->check($owner,$input['id'],$input['phone'],$input['code']);
                $data['valid']=$data['status']==='verified';
            }
            return response()->json($data,200,$headers);
        }catch(DomainException $e){
            $status=match($e->getMessage()){
                'verification_inactive'=>403,'not_found'=>404,'limit'=>429,'insufficient_credit'=>402,
                'price_unavailable'=>503,'destination_unsupported','route_unavailable'=>422,
                'not_pending','price_changed','idempotency_conflict'=>409,default=>500,
            };
            return response()->json(['error'=>$status===500?'unavailable':$e->getMessage()],$status,$headers);
        }catch(\Throwable){
            return response()->json(['error'=>'unavailable'],503,$headers);
        }
    }
}
