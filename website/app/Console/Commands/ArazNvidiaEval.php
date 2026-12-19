<?php
namespace App\Console\Commands;
use App\Services\AiProviders\NvidiaEvaluation as NV;
use App\Services\Hermes\HermesSupportPlaybooks;
use Illuminate\Console\Command;

final class ArazNvidiaEval extends Command
{
    protected $signature='araz:nvidia-eval {model : decision, bolt or kumo} {--case=}';
    protected $description='Evaluate NVIDIA on synthetic Araz tickets or synthetic relational data only';

    public function handle(NV $nv): int
    {
        $mode=$this->argument('model');
        if(!in_array($mode,['decision','bolt','kumo'],true))return 2;
        $indices=$this->option('case')===null?array_keys(NV::CASES):[$this->option('case')];
        $good=$count=0;
        foreach($indices as $i){
            if(!isset(NV::CASES[$i]))return 2;
            $r=$nv->run($mode,(int)$i);
            if(isset($r['error'])){$this->line(json_encode($r));return 1;}
            if($mode==='kumo'){$this->line(json_encode($r));return 0;}
            [$text,$label]=NV::CASES[$i];
            $baseline=array_column(HermesSupportPlaybooks::build($text,[],[]),'playbook');
            $route=$r['route'];
            $plans=$route==='review'?[]:HermesSupportPlaybooks::build($route.' '.NV::TYPES[$route],[],[]);
            $plan=collect($plans)->firstWhere('playbook',$route);
            $result=$plan['playbook']??'review';
            $count++;
            $good+=(int)($result===$label);
            $this->line(json_encode([$i,$label,$baseline,$route,$result,$r['ms']]));
        }
        $this->line("$good/$count");
        return 0;
    }
}
