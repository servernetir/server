<?php
namespace App\Console\Commands;

use App\Models\AiModel;
use App\Services\Ai\{AiAvailability,AiCaller};
use App\Services\Hermes\ArazReply;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\RateLimiter;

final class ArazWorkbench extends Command
{
    protected $signature='araz:workbench {task : development, tests, docs or planning} {--sanitized : Input is reviewed for external processing}';
    protected $description='Qwen4 internal suggestions from reviewed plain text on stdin. Does not read project files or apply changes.';

    public function handle():int
    {
        $mode=$this->argument('task');
        if(!$this->option('sanitized')||!in_array($mode,['development','tests','docs','planning'],true))return self::INVALID;
        $input=trim(stream_get_contents(STDIN,8001));
        if($input===''||strlen($input)>8000||!mb_check_encoding($input,'UTF-8')
            ||preg_match('~(?:authorization|bearer|password|private key|secret|api[_-]?key|nvapi-|sk-|https?://|@|[0-9۰-۹]{7,}|رمز|توکن|شماره کارت|کد ملی)~iu',$input))return self::INVALID;
        if(RateLimiter::tooManyAttempts('araz-workbench',10))return self::FAILURE;
        RateLimiter::hit('araz-workbench',60);
        try{
            $m=AiModel::whereHas('provider',fn($p)=>$p->where('slug','deepinfra'))
                ->where('upstream_model',ArazReply::MODELS[ArazReply::PRIMARY])->firstOrFail();
            $v=app(AiAvailability::class)->inspect($m);
            if(!$v['ready']||$m->provider->apiBaseUrl()!=='https://api.deepinfra.com/v1/openai'
                ||$v['quote']->currency!=='USD'||$v['quote']->rIn>100000||$v['quote']->rOut>500000)return self::FAILURE;
            $result=AiCaller::driverFor($m->provider)->chat($m,['messages'=>[
                ['role'=>'system','content'=>"Assist ServerNet with $mode. Answer in the language of the input. Offer a specific proposal and verification steps. You have no tools or access to servers. Do not claim execution or expose confidential information."],
                ['role'=>'user','content'=>$input]],'temperature'=>0.15,'max_tokens'=>1500,
                'chat_template_kwargs'=>['enable_thinking'=>false]],40)->body;
            $answer=trim($result['choices'][0]['message']['content']??'');
            if(!$answer||($result['choices'][0]['finish_reason']??'')!=='stop')return self::FAILURE;
            $this->output->writeln(preg_replace('/[\x00-\x08\x0B-\x1F\x7F]/','',$answer),\Symfony\Component\Console\Output\OutputInterface::OUTPUT_RAW);
            return self::SUCCESS;
        }catch(\Throwable){return self::FAILURE;}
    }
}
