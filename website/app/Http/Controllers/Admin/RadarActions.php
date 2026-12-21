<?php
namespace App\Http\Controllers\Admin;
use App\Services\Mcp\AdminAccess;
use App\Services\Radar\{Pulse,Ledger,Probe};
use App\Services\Hermes\ArazReply;
use App\Services\Ai\{AiAvailability,AiCaller};
use App\Models\AiModel;
use Illuminate\Http\Request;
final class RadarActions
{
    public function handle(Request $request){
        abort_unless(AdminAccess::owner($request->user('web')),403);
        $dir=Ledger::dir();$op=$request->input('action');
        if(in_array($op,['notify-on','notify-off'],true)){
            $lock=fopen($dir.'/tick.lock','c+');
            abort_unless($lock&&flock($lock,LOCK_EX|LOCK_NB),409);
            try{
                if($op==='notify-on'){
                    abort_unless(Probe::destination(),422);
                    if(!file_exists($dir.'/notify')){
                        $d=Ledger::read($dir.'/snapshot.json');
                        abort_unless(Pulse::live($d),409);
                        $d['queue']=[];
                        Ledger::write($dir.'/snapshot.json',$d);
                        Ledger::write($dir.'/notify',['at'=>time()]);
                    }
                }elseif(is_file($dir.'/notify'))unlink($dir.'/notify');
            }finally{fclose($lock);}
            return response()->json(['notify'=>is_file($dir.'/notify')]);
        }
        abort_unless($op==='analysis',400);
        $snap=Ledger::read($dir.'/snapshot.json');
        abort_unless(Pulse::live($snap),409);
        $counts=array_count_values(array_column($snap['rows'],'state'));
        $data=['counts'=>$counts];
        foreach(['iran','core','relay'] as $name){
            $sample=Pulse::read('node-'.$name);
            if(Pulse::live($sample))$data[$name]=array_intersect_key($sample,array_flip(explode(' ','cpu ram cores load t0 t1 max0 max1 w0 w1 busy0 busy1 fans psu pool lvm verified loss ping jobs')));
        }
        $c=Pulse::read('clients');
        if(Pulse::live($c,1200))$data['sites']=[$c['faults'],$c['sites']];
        $model=ArazReply::MODELS[ArazReply::PRIMARY];
        $m=AiModel::whereHas('provider',fn($p)=>$p->where('slug','deepinfra'))->where('upstream_model',$model)->firstOrFail();
        $v=app(AiAvailability::class)->inspect($m);
        abort_unless($v['ready']&&$v['quote']->currency==='USD'&&$v['quote']->rIn<=300000&&$v['quote']->rOut<=600000&&$m->provider->apiBaseUrl()==='https://api.deepinfra.com/v1/openai',503);
        $messages=[['role'=>'system','content'=>'به فارسی در سه سطر کوتاه سه اولویت را براساس داده رادار با دلیل عددی و پیشنهاد بررسی فقط خواندنی بیان کن. بدون دستور اجرایی، تغییر یا ادعای علت قطعی. t0 و t1 دمای سوکت، w توان، busy درصد بار، pool ظرفیت مصرفی صدم درصد، load صدم واحد و loss افت ICMP است که به تنهایی قطعی نیست. jobs تعداد زمانبندی محلی است. sites تعداد مشکل و کل هاست است. داده غایب نامعلوم است.'],['role'=>'user','content'=>json_encode($data)]];
        $r=AiCaller::driverFor($m->provider)->chat($m,['messages'=>$messages,'max_tokens'=>450,'temperature'=>0.1,'chat_template_kwargs'=>['enable_thinking'=>false]],25)->body;
        $text=trim($r['choices'][0]['message']['content']??'');
        abort_if($text==='',502);
        $output=['at'=>time(),'text'=>mb_substr($text,0,1400)];
        Ledger::write($dir.'/analysis.json',$output);
        return response()->json($output)->header('Cache-Control','private, no-store');
    }
}
