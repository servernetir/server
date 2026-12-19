<?php
namespace App\Services\Hermes;

use App\Models\AiModel;
use App\Services\Ai\AiAvailability;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

final class ArazGuidance
{
    // Reviewed procedural guidance only. Never embed raw private Brain pages.
    private const CARDS = [
        'تعلیق اعتبار wallet suspended VPS balance شارژ' => 'Separate reserved funds from spendable balance and overdue invoices. Never infer the actual cause from a deposit.',
        'فعال سازی تحویل سرور paid server launch pending' => 'Check paid order, provisioning and actual delivery separately. Avoid duplicate orders while status is unresolved.',
        'برداشت عودت انتقال وجه refund wallet' => 'Withdrawal of internal credit requires finance review of the original payment and policy. Do not assume crypto or request payment details.',
        'ایمیل ارسال Gmail SPF DKIM SMTP' => 'For delivery failures distinguish authentication from actual inbox delivery. Check bounce logs and a fresh delivery test before confirming.',
        'وردپرس ABSPATH کوکی خروجی غیرمنتظره WordPress' => 'Duplicate ABSPATH definitions can emit PHP output before cookie headers. Review the configuration before suggesting generic browser fixes.',
        'نسخه پشتیبان backup lscache Permission denied' => 'LiteSpeed cache is generally regenerable. Check archive contents and other warnings separately before confirming completeness.',
        'دامنه نیم سرور DNS namecheap' => 'Check authoritative delegation and host records before resolver cache.',
        'port فایروال ارتباط ssh unreachable' => 'Separate upstream rules, guest firewall and listener. Do not request credentials or promise a port change.',
        'GPU Jupyter ComfyUI مدل' => 'Check workload, VRAM and persistence requirements. Availability and installed packages depend on the exact image.',
        'تغییر سیستم عامل linux windows reinstall' => 'An OS change can erase data. Check backups and explicit confirmation before reinstalling.',
        'تصاویر خطای 404 file path' => 'Check file existence, exact case, document root and rewrite rules before permissions.',
        'کندی سایت cPanel Resource Usage' => 'Check resource limits and error logs at the time of the slowdown. Missing charts do not rule out resource issues.',
        'Plesk DLL آپلود ویندوز' => 'Check file locks and deployment permissions separately before making changes.',
        'خاموش هزینه سرور ساعتی' => 'Power state and billable allocation differ. Verify plan and ledger before drawing conclusions.',
    ];

    private function post(string $name, array $data): array
    {
        $m=AiModel::whereHas('provider',fn($p)=>$p->where('slug','deepinfra'))->where('upstream_model',$name)->firstOrFail();
        $v=app(AiAvailability::class)->inspect($m);
        if (!$v['ready'] || $v['quote']->currency!=='USD' || $v['quote']->rIn>20000 || $m->provider->apiBaseUrl()!=='https://api.deepinfra.com/v1/openai') throw new \RuntimeException();
        $url=isset($data['input']) ? 'https://api.deepinfra.com/v1/openai/embeddings' : 'https://api.deepinfra.com/v1/inference/'.$name;
        return Http::withoutRedirecting()->connectTimeout(3)->timeout(7)->withToken($m->provider->apiKey())->post($url,$data)->throw()->json();
    }

    private function embed(array $texts): array
    {
        $name='Qwen/Qwen3-Embedding-0.6B';
        $rows=$this->post($name,['model'=>$name,'input'=>$texts])['data'];
        $out=[];
        foreach ($rows as $item) $out[$item['index']]=$item['embedding'];
        if(count($out)!==count($texts))throw new \RuntimeException();
        ksort($out);
        return $out;
    }

    public function select(string $clean, array $live, array $lessons=[]): array
    {
        $safe=array_values(array_filter($live,fn($s)=>!str_starts_with($s,'Related diagnostic terms')));
        $pool=array_merge($safe,$lessons);
        $priority=[];
        foreach([
            'ساعت.*فعال نشده|هنوز فعال نشده|تحویل نشد|paid server|failed delivery|سفارش مجدد'=>'Confirm settlement then inspect the provisioning receipt. Until the first order is reconciled, avoid ordering again.',
            'معلق|suspend|فاکتور بازمانده'=>'Check the recorded suspension reason, usable versus reserved credit and unpaid invoice separately. A top-up need not pay an invoice.',
            'برداشت|عودت|پولمو|برگشت وجه|بازگرداندن سرور'=>'Finance must reconcile the previous request, original payment, usage and any refund receipt. No new request or bank details needed for this review.',
            'پیگیری|مدیریت|منتظر|نتیجه بررسی|چقدر زمان'=>'Continue the existing request. Check the last recorded decision or test and outstanding blocker, do not restart intake or promise a date.',
            'داده ها|داده‌ها|پاک میشن|خاموش.*روشن'=>'Separate a normal reboot from deleting and recreating an instance. Persistent storage differs from a temporary container layer.',
            'Gmail|ایمیل.*تحویل'=>'Check the last delivery event and bounce, then an independent inbox test including SPF and DKIM. Do not ask for sender contacts.',
            'پیش فاکتور|تعداد Core'=>'Verify vCPU count from the ordered plan and compare the invoice line, never guess from memory or price.',
            'احراز|پنل کاربری|یوزر و پس'=>'Only use the authenticated service panel and official recovery flow, do not request credentials.',
            'پورت|port 25'=>'Check provider egress policy separately from guest firewall and listener. Do not promise removal of SMTP restrictions.',
        ] as $pattern=>$tip)if(preg_match('~'.$pattern.'~iu',$clean))$priority[]=$tip;
        $anchors=['تعلیق|معلق|اعتبار|شارژ|wallet|suspend|فاکتور','فعال|تحویل|خرید|paid|delivery|launch|سفارش','عودت|برداشت|برگشت|refund|انتقال وجه','ایمیل|جیمیل|gmail|smtp|mail','وردپرس|ABSPATH|wordpress','بکاپ|پشتیبان|backup|lscache','دامنه|dns|namecheap','ssh|port|پورت|اتصال|شبکه|unreachable','GPU|Jupyter|Comfy|گرافیک','سیستم عامل|windows|linux','404|تصاویر','کندی|cpanel|سایت','plesk|dll','خاموش|هزینه'];
        $allowed=[];
        foreach(array_values(self::CARDS) as $i=>$hint)$allowed[$hint]=(bool)preg_match('~'.$anchors[$i].'~iu',$clean);
        foreach(self::CARDS as $title=>$hint)$pool[]=$title.' | '.$hint;
        $pool=array_values(array_unique($pool));
        $q=mb_substr($clean,0,700);
        try {
            $docs=Cache::remember('araz:v2:'.hash('sha256',json_encode($pool)),3600,fn()=>$this->embed($pool));
            $vec=$this->embed([$q])[0];
            $scores=[];
            foreach($docs as $i=>$doc){
                $dot=$a=$b=0;
                foreach($doc as $j=>$x){$y=$vec[$j];$dot+=$x*$y;$a+=$x*$x;$b+=$y*$y;}
                $scores[$i]=$dot/max(1e-9,sqrt($a*$b));
            }
            arsort($scores);
            $ids=array_slice(array_keys($scores),0,6);
            $top=array_map(fn($i)=>$pool[$i],$ids);
            $rank=$this->post('Qwen/Qwen3-Reranker-0.6B',['queries'=>[$q],'documents'=>$top])['scores'];
            arsort($rank);
            $result=[];
            foreach($rank as $i=>$v){
                if($v<0.08 || $scores[$ids[$i]]<0.25)continue;
                $hint=explode(' | ',$top[$i],2)[1]??$top[$i];
                if(($allowed[$hint]??true)===false)continue;
                $result[]=$hint;
                if(count($result)>=2)break;
            }
            return ['hints'=>array_slice(array_unique(array_merge($priority,$result)),0,3),'ranked'=>true];
        } catch(\Throwable) {return ['hints'=>array_slice(array_merge($priority,$safe),0,2),'ranked'=>false];}
    }
}
