<?php

namespace App\Services\Studio;

use App\Models\CdnZone;
use App\Models\Service;
use App\Services\Cloud\CloudManager;
use App\Services\Cloud\CloudOperations;
use Illuminate\Support\Facades\RateLimiter;
use App\Services\Dns\ZoneService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

final class StudioWork
{
    /** Never return the raw provider payload or credentials to Studio. */
    public function metrics(Service $service): array
    {
        $instance = $service->cloudInstance;
        abort_unless($instance && filled($instance->provider_ref), 409);
        $driver = app(CloudManager::class)->forInstance($instance);
        $r = Cache::remember('cloud-mx:'.$instance->id.':24h', now()->addMinutes(2),
            fn () => $driver?->metrics((string) $instance->provider_ref, '24h') ?? []);
        $stats = [];
        foreach (($r['ok'] ?? false) ? ($r['series'] ?? []) : [] as $key => $points) {
            if (!is_string($key) || !preg_match('/\A[a-z0-9._-]{1,48}\z/i',$key) || !is_array($points)) continue;
            $values = [];
            foreach ($points as $point) {
                $v = is_array($point) ? ($point[1] ?? $point['value'] ?? null) : $point;
                if (is_numeric($v) && is_finite((float)$v)) $values[] = (float)$v;
            }
            if ($values) $stats[$key] = ['last'=>end($values),'peak'=>max($values),'samples'=>count($values)];
        }
        return ['metrics'=>$stats, 'window'=>'24h'];
    }

    private function snapshots(Service $s): array
    {
        $items = app(CloudOperations::class)->listSnapshots($s);
        abort_unless($items['ok']??false,409);
        $result=[];
        foreach ($items['items'] as $row) {
            $code = substr(hash_hmac('sha256',json_encode([$s->id,$s->customer_id,$row],JSON_THROW_ON_ERROR),
                (string)config('studio.client_secret')),0,20);
            $result[$code]=['code'=>$code,'created'=>$row['created_at'],'size_gb'=>$row['size_gb'],
                'label'=>$row['label']===$row['ref']?'':mb_substr($row['label'],0,128),'ref'=>$row['ref']];
        }
        return $result;
    }

    public function cloud(Service $s, array $data): array
    {
        abort_unless($s->cloudInstance && !$s->hourlyBillingHeld() && $s->provision_status==='done',409);
        $ops=app(CloudOperations::class);
        $job=$data['change']??[];
        $action=$job['action']??'';
        abort_unless(is_array($job) && is_string($action),422);
        if ($data['op']==='vps_read') {
            if ($action==='traffic') {
                $usage=Cache::remember('studio:usage:'.$s->id.':'.$s->cloudInstance->id,90,fn()=>$ops->trafficUsage($s));
                return ['usage'=>array_intersect_key($usage,array_flip(['ok','used_gb','quota_gb','percent','unlimited','remaining_gb']))];
            }
            abort_unless($action==='list',422);
            return ['snapshots'=>array_values(array_map(fn($row)=>array_diff_key($row,['ref'=>1]),$this->snapshots($s)))];
        }
        abort_unless($data['op']==='vps_apply' && in_array($action,['exec','snapshot','ptr','restore_snapshot','delete_snapshot'],true)
            && preg_match('/\A[a-f0-9]{32}\z/',$data['operation']??'') && in_array($s->cloudInstance->status,['running','off'],true),409);
        $lock=Cache::lock('cloud-power:'.$s->id,300);
        abort_unless($lock->get(),409);
        try {
            $fresh=Service::with('cloudInstance')->whereKey($s->id)->where('customer_id',$s->customer_id)->firstOrFail();
            abort_unless($fresh->status==='active' && !$fresh->isInternalInfrastructure() && !$fresh->hourlyBillingHeld()
                && $fresh->cloudInstance?->id===$s->cloudInstance->id && $fresh->cloudInstance->provider_ref===$s->cloudInstance->provider_ref
                && $fresh->cloudInstance->status===$s->cloudInstance->status,409);
            $rate='studio:vps:'.$s->id;
            abort_if(RateLimiter::tooManyAttempts($rate,4),429);
            abort_unless(Cache::add('studio:vps-op:'.$data['operation'],true,900),409);
            RateLimiter::hit($rate,60);
            if ($action==='exec') {
                if (is_string($job['command']??null) && preg_match('/^systemctl (start|restart|reload) /',$job['command'])) {
                    abort_unless(($data['confirm']??null)==='SERVICE service-'.$fresh->id,409);
                }
                return app(StudioGuest::class)->execute($fresh,$job,$data['operation']);
            }
            if ($action==='ptr') {
                abort_unless(is_string($job['host']??null),422);
                $result=$ops->reverseDns($fresh,$job['host']);
            } elseif ($action==='snapshot') {
                $result=$ops->snapshot($fresh,'Studio '.gmdate('Y-m-d H:i'));
            } else {
                abort_unless(($data['confirm']??null)==='DELETE service-'.$s->id && is_string($job['code']??null),409);
                $ref=$this->snapshots($fresh)[$job['code']]['ref']??null;
                abort_unless($ref,409);
                $result=$action==='restore_snapshot'?$ops->restoreSnapshot($fresh,$ref,true):$ops->deleteSnapshot($fresh,$ref);
            }
            abort_unless($result['ok']??false,409);
            return ['accepted'=>true];
        } finally {
            $lock->release();
        }
    }

    private function records(CdnZone $z): array
    {
        return $z->records()->orderBy('id')->get()->map(fn ($r) =>
            $r->only(['id','type','name','content','ttl','prio','disabled']))->all();
    }

    private function revision(CdnZone $z, array $rows): string
    {
        return hash_hmac('sha256',json_encode([$z->customer_id,$z->id,$z->domain,$z->status,$z->mode,$rows], JSON_THROW_ON_ERROR),
            (string) config('studio.client_secret'));
    }

    public function dns(int $owner, int $id, array $data): array
    {
        $base = fn () => CdnZone::forCustomer($owner)->where('mode','ns')->whereNotIn('status',['deleting','suspended'])->whereKey($id);
        $z = $base()->firstOrFail();
        $rows = $this->records($z);
        if ($data['op'] === 'dns_list') {
            return ['revision'=>$this->revision($z,$rows), 'domain'=>$z->domain, 'records'=>array_map(function ($r) {
                if ($r['type']==='TXT') $r['content']='[TXT]';
                return $r;
            }, $rows)];
        }
        $arg = $data['change'] ?? [];
        abort_unless($data['op']==='dns_apply' && is_array($arg) && is_string($data['operation']??null)
            && preg_match('/\A[a-f0-9]{32}\z/', $data['operation']),422);
        $op = $arg['action'] ?? '';
        $recordId = $arg['id'] ?? null;
        $input = $arg['fields'] ?? [];
        abort_unless(in_array($op,['add','update','delete','toggle'],true) && is_array($input)
            && ($op==='add' ? $recordId===null : (is_int($recordId)&&$recordId>0))
            && !array_diff(array_keys($input), ['name','type','content','ttl','prio','weight','port','target','flags','tag','value','comment']),422);
        foreach ($input as $v) abort_unless(is_string($v) || is_int($v),422);
        abort_unless(Cache::add('studio:dns:'.$data['operation'],true,600),409);
        return DB::transaction(function () use ($base,$data,$owner,$op,$recordId,$input) {
            $zone = $base()->lockForUpdate()->firstOrFail();
            abort_unless($this->revision($zone,$this->records($zone))===($data['revision']??null),409);
            $service = app(ZoneService::class);
            $record = $recordId ? $zone->records()->whereKey($recordId)->firstOrFail() : null;
            $actor = 'customer:'.$owner;
            $result = match($op) {
                'add'=>$service->addRecord($zone,$input,$actor),
                'update'=>$service->updateRecord($zone,$record,$input,$actor),
                'delete'=>['ok'=>$service->deleteRecord($zone,$record,$actor)],
                'toggle'=>$service->toggleRecord($zone,$record,$actor),
            };
            abort_unless($result['ok']??false,422);
            return ['accepted'=>true,'id'=>$result['record']->id ?? $recordId,'aligned'=>$result['ttl_aligned']??0];
        },1);
    }
}
