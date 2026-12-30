<?php

namespace App\Http\Controllers\Admin;

use App\Services\ArazOrg\{Board,Desk,Evidence,Flow,Marketing,Roster,Trends};
use App\Services\Mcp\AdminAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

final class ArazOrganizationController
{
    private function owner(Request $request): void
    {
        abort_unless(AdminAccess::owner($request->user('web')),403);
    }

    public function index(Request $request,Board $board,Trends $trends)
    {
        $this->owner($request);
        $s=$board->read();
        if ($request->has('picture')) {
            $id=$request->query('picture');
            abort_unless(is_string($id) && preg_match('/^[a-f0-9]{24}$/D',$id) && !empty($s['jobs'][$id]['chat'])
                && isset($s['jobs'][$id]['picture']['hash']),404);
            return Marketing::file($board,$s,'chat:'.$id,$s['jobs'][$id]['picture']['hash']);
        }
        if ($request->query('marketing')==='1') {
            $all=Marketing::inspect($s);
            $item=$request->query('item','brand');
            abort_unless(is_string($item) && isset($all[$item]),404);
            if ($request->has('asset')) {
                $asset=$request->query('asset');
                abort_unless(is_string($asset),404);
                return Marketing::file($board,$s,$item,$asset);
            }
            $tasks=array_filter($s['jobs'],fn($j)=>($j['marketing_item']??null)===$item);
            $observations=[$trends->forRole('social'),$trends->forRole('media')];
            $m=$s['marketing']??[];
            $style=Marketing::style($s);
            $stamp=Marketing::stamp($s,$item,$all[$item]);
            $active=$s['active'] && Board::enabled($s,'social') && Board::enabled($s,'media');
            return response()->view('admin.araz-marketing',compact('all','item','tasks','observations','m','style','stamp','active'))
                ->header('Cache-Control','private, no-store')->header('X-Robots-Tag','noindex, nofollow');
        }
        $desk=Desk::panel($s);
        if ($request->query('chat')==='1' && $request->ajax() && $request->query('fragment')==='1') {
            $etag='"'.hash('sha256',json_encode([$desk,now()->format('YmdHi'),csrf_token()],JSON_THROW_ON_ERROR)).'"';
            $result=$request->header('If-None-Match')===$etag ? response('',304) :
                response()->view('admin.araz-chat',['desk'=>$desk,'fragment'=>true]);
            return $result->header('ETag',$etag)
                ->header('X-Araz-Open',(string)$desk['flow']['open'])->header('X-Araz-Progress',(string)$desk['flow']['running'])
                ->header('Cache-Control','private, no-store')->header('X-Robots-Tag','noindex, nofollow');
        }
        $roles=Roster::roles();
        $recent=array_filter($s['jobs'],fn($j)=>$j['at']>=time()-30*86400);
        $held=[];
        foreach ($s['jobs'] as $j) {
            if ($j['state']==='unknown' && !isset($j['reconciled'])) $held[$j['role']]=true;
        }
        // Completed call subtotals stay useful while a separate provider response is outstanding.
        $usage=['calls'=>0,'known_cost'=>0,'cost_irt'=>0,'tokens'=>0,'missing_cost'=>0,'missing_tokens'=>0];
        foreach ($recent as $j) {
            foreach ($j['calls'] as $call) {
                ++$usage['calls'];
                if (isset($call['cost_irt'])) {
                    ++$usage['known_cost'];
                    $usage['cost_irt']+=$call['cost_irt'];
                } else ++$usage['missing_cost'];
                if (isset($call['tokens'])) $usage['tokens']+=$call['tokens'];
                else ++$usage['missing_tokens'];
            }
            if (isset($j['inflight'])) {
                ++$usage['calls'];
                ++$usage['missing_cost'];
                ++$usage['missing_tokens'];
            }
        }
        $sum=static function (array $rows,string $field): ?int {
            $billed=array_filter($rows,fn($j)=>$j['calls'] || isset($j['inflight']));
            $values=array_column($billed,$field);
            return in_array(null,$values,true)||array_column($billed,'inflight')?null:array_sum($values);
        };
        foreach ($roles as $key=>&$r) {
            $rows=array_filter($recent,fn($j)=>$j['role']===$key);
            $votes=array_filter(array_map(fn($j)=>$j['owner_score']??$j['score'],$rows),'is_numeric');
            $r['interval']=$s['settings'][$key]['interval']??$r['interval'];
            $r+=($s['ranking'][$key]??[])+[
                'model'=>null,'source'=>null,'as_of'=>null,'enabled'=>Board::enabled($s,$key),
                'held'=>isset($held[$key]),
                'due'=>$s['due'][$key]??null,
                'done'=>count(array_filter($rows,fn($j)=>$j['state']==='accepted')),
                'mean'=>$votes?array_sum($votes)/count($votes):null,
                'pending'=>count(array_filter($rows,fn($j)=>in_array($j['state'],['queued','revision','running'],true))),
                'tokens'=>$sum($rows,'tokens'),
                'cost_irt'=>$sum($rows,'cost_irt'),
                'trends'=>$trends->forRole($key),
                'coaching'=>Board::coaching($s,$key),
            ];
        }
        unset($r);
        $local=fn($v)=>$v?Carbon::createFromTimestamp($v,'Asia/Tehran')->format('Y-m-d H:i'):null;
        // Filter before slicing so a failed run cannot disappear behind fifty healthy runs.
        $state=$request->query('status');
        $manager=$request->query('manager');
        $history=array_reverse(array_values($s['jobs']));
        if (in_array($state,['queued','running','delegated','revision','blocked','accepted','rejected','cancelled','unknown'],true)) {
            $history=array_filter($history,fn($j)=>$j['state']===$state);
        }
        if (is_string($manager) && ($manager==='auto' || isset($roles[$manager]))) {
            $history=array_filter($history,fn($j)=>$j['role']===$manager);
        }
        $jobs=array_slice($history,0,50);
        $teams=[];
        foreach ($s['jobs'] as $child) {
            if (!empty($child['parent'])) $teams[$child['parent']][]=[
                'name'=>$roles[$child['role']]['name']??'—','state'=>$child['state'],'score'=>$child['score'],
            ];
        }
        $unresolved=array_filter($s['jobs'],fn($j)=>$j['state']==='unknown' && !isset($j['reconciled']));
        foreach ($unresolved as $j) if (!in_array($j['id'],array_column($jobs,'id'),true)) $jobs[]=$j;
        foreach ($jobs as &$job) {
            $job['lookup_available']=isset($job['inflight']['upstream_request_id']);
            unset($job['inflight'],$job['calls']);
        }
        unset($job);
        return response()->view('admin.araz-organization',[
            'desk'=>$desk,'usage'=>$usage,'roles'=>$roles,'jobs'=>$jobs,'active'=>$s['active'],'teams'=>$teams,
            'showProfit'=>$request->query('profit')==='30',
            'ledger'=>$request->query('profit')==='30' ? Evidence::profitReport() : null,
            'lastTick'=>$local($s['last_tick']??null),'lastRefresh'=>$local($s['last_refresh']??null),
            'totalCost'=>$sum($recent,'cost_irt'),'totalTokens'=>$sum($recent,'tokens'),
            'lastBridge'=>$local($s['last_sync']??null),
        ])->header('Cache-Control','private, no-store')->header('X-Robots-Tag','noindex, nofollow');
    }

    public function action(Request $request,Board $board)
    {
        $this->owner($request);
        try {
            return $this->ownerAction($request,$board);
        } catch (\Illuminate\Validation\ValidationException $e) {
            if (!$request->expectsJson()) throw $e;
            return response()->json(['errors'=>$e->errors()],422)->header('Cache-Control','private, no-store');
        }
    }

    private function ownerAction(Request $request,Board $board)
    {
        if ($request->input('action')==='ack') {
            $d=$request->validate(['id'=>'required|string|regex:/^[a-f0-9]{24}$/D','ack'=>'required|in:approve,reject']);
            $board->transact(function (&$s) use ($d) { Flow::acknowledge($s,$d); });
            return $request->expectsJson()?response()->json(['id'=>$d['id']]):redirect()->route('admin.araz-org',['chat'=>1]);
        }
        if ($request->input('action')==='resource') {
            $d=$request->validate(['id'=>'required|string|regex:/^[a-f0-9]{24}$/D','choice'=>'required|in:estimate,dismiss',
                'minutes'=>'required_if:choice,estimate|integer|in:30,60,90,120,180','ceiling'=>'nullable|required_if:choice,estimate|integer|min:1|max:999999999']);
            $notice=$board->transact(fn(&$s)=>Flow::resource($s,$d));
            return redirect()->route('admin.araz-org')->with('org_status',$notice);
        }
        if ($request->input('action')==='chat') {
            $data=$request->validate([
                'brief'=>'required|string|max:800',
                'request_id'=>'required|uuid:4',
                'mention'=>['nullable','string',Rule::in(array_keys(Roster::TEAM))],
                'picture'=>'nullable|file|mimetypes:image/jpeg,image/png,image/webp|max:5120',
                'reply_to'=>'nullable|string|regex:/^[a-f0-9]{24}$/D',
            ]);
            $id=$board->transact(fn(&$s)=>Desk::chat($s,$data,$board));
            if ($request->expectsJson()) return response()->json(['id'=>$id]);
            return redirect()->to(route('admin.araz-org',['chat'=>1]).'#araz-chat')
                ->with('org_status','پیام شما به صف آراز رسید. پاسخ و مراحل واگذاری همین‌جا به‌روز می‌شوند.');
        }
        if ($request->input('action')==='marketing') {
            $d=$request->validate(Marketing::rules());
            $owner=(int)$request->user('web')->getAuthIdentifier();
            $id=$board->transact(fn(&$s)=>Marketing::change($board,$s,$d,$owner));
            $message=match ($d['op']) {
                'approve'=>'تأیید شما برای همین نسخه ثبت شد. چیزی منتشر نشد.',
                'save'=>'نسخهٔ جدید ذخیره شد. تأییدهای وابسته نیاز به بازبینی دارند.',
                'assign'=>'مأموریت در صف نیلا و درسا ثبت شد. آراز پیشنهادها را بازبینی می‌کند.',
                'withdrawn'=>'تأیید پس گرفته شد. نسخه‌های وابسته نیاز به بازبینی دارند.',
                'measure'=>'نتیجهٔ گزارش‌شده ثبت شد. دفتر مالی تغییر نکرد.',
                'reset'=>'ترجیحات فعال پاک شدند. تاریخچهٔ خصوصی حفظ شد.',
                'clone'=>'پیش‌نویس مستقل بدون فایل و تأیید ایجاد شد.',
                default=>'نظر شما در پروندهٔ خصوصی ثبت شد.',
            };
            return redirect()->route('admin.araz-org',['marketing'=>1,'item'=>$id])->with('org_status',$message);
        }
        $data=$request->validate([
            'action'=>'required|in:start,pause,enable,disable,schedule,dispatch,review,cancel,refresh,reconcile',
            'role'=>['required_if:action,enable,disable,schedule,dispatch','string',Rule::in([...array_keys(Roster::TEAM),'auto'])],
            'interval'=>'required_if:action,schedule|integer|in:6,12,24,48,168',
            'brief'=>'required_if:action,dispatch|string|max:800',
            'request_id'=>'required_if:action,dispatch|uuid:4',
            'id'=>'required_if:action,cancel,review,reconcile|string|regex:/^[a-f0-9]{24}$/D',
            'score'=>'required_if:action,review|integer|between:0,10',
        ]);
        $notice=$board->transact(fn(&$s)=>Board::edit($s,$data));
        return redirect()->route('admin.araz-org')->with('org_status',$notice);
    }

    /** Signed, narrow application bridge. No cookies, owner token or arbitrary commands. */
    public function bridge(Request $request,Board $board)
    {
        $path=$board->dir.'/hermes.pub';
        abort_unless($request->isSecure() && is_file($path) && !is_link($path),404);
        $raw=$request->getContent();
        $key=base64_decode(trim(file_get_contents($path)),true);
        $sig=base64_decode((string)$request->header('X-Araz-Org'),true);
        abort_unless($request->isJson() && strlen($raw)<=4096 && $key && strlen($key)===32 && $sig && strlen($sig)===64
            && sodium_crypto_sign_verify_detached($sig,"SN-ARAZ-ORG/1\n".$raw,$key),403);
        $p=json_decode($raw,true,6);
        abort_unless(is_array($p) && is_int($p['at']??null) && abs(time()-$p['at'])<=90
            && is_string($p['nonce']??null) && preg_match('/^[a-f0-9]{32}$/D',$p['nonce']),403);
        $reply=$board->transact(function (&$s) use ($p) {
            $s['seen']=array_filter($s['seen']??[],fn($t)=>$t>time()-210);
            abort_if(isset($s['seen'][$p['nonce']]),409);
            $s['seen'][$p['nonce']]=time();
            switch ($p['op']??'') {
                case 'status':
                    $roles=[];
                    foreach (Roster::roles() as $key=>$r) $roles[$key]=[
                        'name'=>$r['name'],'title'=>$r['title'],'enabled'=>Board::enabled($s,$key)];
                    $jobs=[];
                    foreach (array_slice(array_reverse(array_values($s['jobs'])),0,12) as $j) {
                        $item=array_intersect_key($j,array_flip(['id','parent','role','created','state','brain','score']));
                        foreach (['answer','review'] as $field) $item[$field]=mb_substr($j[$field]??'',0,500);
                        $jobs[]=$item;
                    }
                    return ['active'=>$s['active'],'roles'=>$roles,'jobs'=>$jobs];
                case 'dispatch':
                    abort_unless(is_string($p['request_id']??null) && preg_match('/^[a-f0-9]{8}-[a-f0-9]{4}-4[a-f0-9]{3}-[89ab][a-f0-9]{3}-[a-f0-9]{12}$/D',$p['request_id'])
                        && is_string($p['role']??null) && is_string($p['brief']??null) && mb_strlen($p['brief'])<=800 && Roster::safe($p['brief']),422);
                    $key='hermes-'.$p['request_id'];
                    if (isset($s['requests'][$key])) {
                        $old=$s['jobs'][$s['requests'][$key]];
                        abort_unless($old['role']===$p['role'] && $old['brief']===$p['brief'],409);
                        return ['id'=>$old['id']];
                    }
                    abort_unless($s['active'] && ($p['role']==='auto'
                        ? (bool)array_filter(array_keys(Roster::TEAM),fn($r)=>Board::enabled($s,$r))
                        : Board::enabled($s,$p['role'])),409);
                    return ['id'=>Board::enqueue($s,$p['role'],$p['brief'],$key)];
                case 'tax_headlines':
                    abort_unless($s['active'] && Board::enabled($s,'finance')
                        && !empty($s['tax_request']) && $s['tax_request']>=time()-90
                        && $s['tax_request']<=time() && !Trends::hasTaxFeed(),409);
                    abort_unless(count($p)===4 && Trends::acceptTaxHeadlines($p['items']??null),422);
                    unset($s['tax_request']);
                    $s['sources']['iran_tax']='updated';
                    return ['ok'=>true];
                case 'sync':
                    $s['last_sync']=time();
                    // At most one short-lived signed offer per hour while the feed is missing.
                    $taxDue=$s['active'] && Board::enabled($s,'finance')
                        && ($s['tax_attempt']??0)<=time()-3600 && !Trends::hasTaxFeed();
                    if ($taxDue) $s['tax_request']=$s['tax_attempt']=time();
                    $queue = array_filter($s['jobs'],fn($j)=>$j['brain']==='pending');
                    uasort($queue,fn($a,$b)=>($a['offered']??0)<=>($b['offered']??0));
                    if ($s['active']) foreach (array_keys($queue) as $id) {
                        $j=&$s['jobs'][$id];
                        if ($j['brain']!=='pending' || ($j['role']!=='auto' && !Board::enabled($s,$j['role'])) || ($j['offered']??0)>time()-50) continue;
                        $r=Roster::roles()[$j['role']] ?? ['name'=>'آراز','title'=>'هماهنگی','kpi'=>'پذیرش نهایی مدیرعامل'];
                        $j['offered']=time();
                        // Receipts use a reviewed takeaway only. Never copy briefs or underlying records.
                        $lesson=preg_replace('/\s+/u',' ',trim($j['review']));
                        if (!Roster::safe($lesson) || preg_match('~(?:\d{1,3}\.){3}\d{1,3}|[\x{202A}-\x{202E}\x{2066}-\x{2069}]~u',$lesson)) {
                            $lesson='گزارش برای بررسی در پنل خصوصی ثبت شد.';
                        }
                        return ['tax_due'=>$taxDue,'id'=>$id,'note'=>[
                            'slug'=>'org-'.$j['role'].'-'.$id,'title'=>'بازبینی آراز برای '.$r['name'].' در بخش '.$r['title'],
                            'summary'=>'ارزیابی ماشینی پیشنهاد تخصصی. '.mb_substr($lesson,0,410),
                            'evidence'=>($j['score']===null?'جمع‌بندی مدیران. ':'نمرهٔ بازبینی آراز '.$j['score'].' از ده. ').'وضعیت داده '.($j['evidence_state']??'unknown').' است. این ارزیابی اثبات اجرا نیست.',
                            'next_step'=>'نتیجه با شاخص '.$r['kpi'].' و شواهد جدید در پنل بررسی شود.',
                        ]];
                    }
                    return ['tax_due'=>$taxDue,'id'=>null,'note'=>null];
                case 'ack':
                    abort_unless(is_string($p['id']??null) && isset($s['jobs'][$p['id']]['offered'])
                        && is_string($p['revision']??null) && preg_match('/^[0-9a-f]{32}$/D',$p['revision']),422);
                    $j=&$s['jobs'][$p['id']];
                    abort_if(isset($j['revision']) && $j['revision']!==$p['revision'],409);
                    $j['revision']=$p['revision'];
                    $j['brain']='written';
                    return ['ok'=>true];
                default: abort(422);
            }
        });
        return response()->json($reply)->header('Cache-Control','no-store');
    }
}
