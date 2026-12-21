<?php

namespace App\Console\Commands;

use App\Models\Server;
use App\Services\Bale\BaleSender;
use App\Services\Radar\Ledger;
use App\Services\Radar\{Pulse,ClientPulse};
use App\Services\Radar\Observer;
use App\Services\Radar\Probe;
use App\Services\Radar\SoftwareVersions;
use App\Services\Radar\ReleasePolicy;
use Illuminate\Console\Command;
use Symfony\Component\Process\Process;
use Throwable;

final class RadarCollect extends Command
{
    protected $signature = 'radar:collect {--active} {--group=} {--test-owner}';
    protected $description = 'نمونه‌گیری رادار سرورنت. حالت پیش‌فرض فقط پیش‌نمایش است.';

    public function handle(): int
    {
        if ($group = $this->option('group')) {
            if ($this->option('active') || $this->option('test-owner')) { return self::INVALID; }
            try {
                if($group==='clients'||str_starts_with($group,'cloud-')){
                    if($group==='clients')ClientPulse::check();
                    else ClientPulse::provider(substr($group,6));
                    $this->line('[]');
                    return self::SUCCESS;
                }
                $this->line(json_encode((new Probe)->collect($group), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));
                return self::SUCCESS;
            } catch (Throwable) { return self::FAILURE; }
        }
        $dir = Ledger::dir();
        $guard = fopen($dir.'/tick.lock','c+');
        if (!$guard || !flock($guard, LOCK_EX | LOCK_NB)) { return self::FAILURE; }
        try {
            if ($this->option('test-owner')) {
                if ($this->option('active')) { return self::INVALID; }
                $to = Probe::destination();
                if (!$to || !($f = @fopen($dir.'/test.claim','x'))) { return self::FAILURE; }
                fclose($f);
                $ok = app(BaleSender::class)->send($to,"🛰 رادار سرورنت\nآزمایش مسیر خصوصی هشدار مدیر از آلمان. این پیام اعلام قطعی نیست.\nhttps://console.servernet.cloud/admin/radar");
                Ledger::write($dir.'/test.json',['ok'=>$ok,'at'=>time()]);
                $this->line($ok ? 'api_accepted' : 'delivery_unconfirmed');
                return $ok ? self::SUCCESS : self::FAILURE;
            }
            $active = (bool)$this->option('active');
            if ($active && !is_file($dir.'/enabled')) { return self::INVALID; }
            $store = Ledger::read($dir.'/snapshot.json');
            $rows = $this->poll($active ? $store : [],$active);
            $now = time();
            $remote = Ledger::read($dir.'/iran.json');
            $rows = array_merge($rows,Observer::rows($remote,$now,(new SoftwareVersions)->hermesStable()));
            if($active){
                try{$rows=array_merge($rows,Pulse::tick());}catch(Throwable $e){report($e);}
            }
            $state = Ledger::advance($store,$rows,$now);
            if (!$active) {
                $this->line(json_encode(Ledger::project($state,$now),JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
                return self::SUCCESS;
            }
            if (!isset($state['delivery']) && is_file($dir.'/test.json')) {
                $state['delivery'] = Ledger::read($dir.'/test.json') + ['test'=>true];
            }
            Ledger::write($dir.'/snapshot.json',$state);
            if ($state['queue'] && ($state['delivery']['retryAt'] ?? 0)<=$now && is_file($dir.'/notify')) {
                $to = Probe::destination();
                $sent = $to && app(BaleSender::class)->send($to,Ledger::message($state['queue'],$now));
                $state = Ledger::delivery($state,$sent,time());
                Ledger::write($dir.'/snapshot.json',$state);
            }
            $this->line('radar: '.count($rows).' samples, '.count($state['queue']).' pending');
            return self::SUCCESS;
        } finally {
            flock($guard,LOCK_UN);
            fclose($guard);
        }
    }

    /** Independent process budgets keep a slow panel from blocking the heartbeat. */
    private function poll(array $store,bool $active): array
    {
        $now = time();
        $last = $store['rows'] ?? [];
        $groups = ['web','console','cloud','products'];
        if($active){
            $groups[]='clients';
            $drivers=array_values(array_diff(array_keys(\App\Services\Cloud\CloudManager::DRIVERS),['proxmox']));
            $drivers[]='storage';
            if($drivers)$groups[]='cloud-'.$drivers[intdiv($now,60)%count($drivers)];
        }
        if ($now-($last['ops_services']['at'] ?? 0)>=870) { $groups[] = 'ops'; }
        // Ask release sources no more than once per cycle. Stagger active cold starts.
        foreach (SoftwareVersions::FIRST as $g=>$anchor) {
            $prev = $last[$anchor] ?? [];
            $interval = !empty($prev['unavailable']) ? 900 : 21600;
            if ($now-($prev['at'] ?? 0) >= $interval) {
                $groups[]=$g;
                if ($active) { break; }
            }
        }
        try {
            $panels = Server::query()->whereIn('type',['whm','plesk'])->where('status','active')->orderBy('id')->limit(12)->get();
            foreach ($panels as $panel) {
                $key = 'panel-'.$panel->id;
                $groups[] = $key;
                if ($panel->type==='whm' && $now-($last[$key.'-maintenance']['at'] ?? 0)>=21600) {
                    $groups[] = $key.'-maintenance';
                }
            }
        } catch (Throwable) {
            $panels = [];
        }
        $rows = [];
        $deadline = microtime(true)+30;
        $workers = [];
        foreach ($groups as $g) {
            try {
                $p = new Process([PHP_BINARY,base_path('artisan'),'radar:collect','--group='.$g,'--no-interaction'],base_path());
                $p->setTimeout(25);
                $p->start();
                $workers[$g] = $p;
            } catch (Throwable) {}
        }
        try { $rows = array_values((new Probe)->collect('local')); } catch (Throwable) {}
        foreach ($groups as $g) {
            $batch = [];
            $p = $workers[$g] ?? null;
            if ($p) {
                try {
                    while ($p->isRunning() && microtime(true)<$deadline) { $p->checkTimeout(); usleep(30000); }
                    if ($p->isRunning()) { $p->stop(0.1); }
                    if ($p->isSuccessful()) {
                        $batch = json_decode(trim($p->getOutput()),true,8,JSON_THROW_ON_ERROR);
                        if (!is_array($batch)) { $batch = []; }
                    }
                } catch (Throwable) { $batch = []; }
            }
            if($g==='clients'||str_starts_with($g,'cloud-'))continue;
            if (!$batch) {
                $wanted = match ($g) {
                    'web'=>['web','web_tls'], 'console'=>['console','console_tls'], 'cloud'=>['proxmox'],
                    'products'=>['storage','araz','pbx'], 'ops'=>array_filter(array_keys($last),fn($key)=>str_starts_with($key,'ops_')),
                    'runtime','distribution','panels','windows'=>array_filter(array_keys($last),fn($key)=>str_starts_with($key,$g.'_')),
                    default=>[$g,$g.'-lic'],
                };
                foreach ($wanted as $id) {
                    if (!isset($last[$id])) { continue; }
                    $batch[$id] = array_replace($last[$id],['at'=>time(),'state'=>'unknown','metric'=>'پاسخ به‌موقع نرسید']);
                    if (isset(SoftwareVersions::FIRST[$g])) {
                        $batch[$id]['unavailable']=true;
                        $batch[$id]['hint']='گردآورندهٔ نسخه در زمان تعیین‌شده پاسخی نداد. بررسی بعدی در ۱۵ دقیقه انجام می‌شود.';
                        unset($batch[$id]['installed'],$batch[$id]['target'],$batch[$id]['inventory'],$batch[$id]['domains']);
                    }
                }
                if (isset(SoftwareVersions::FIRST[$g]) && !isset($batch[SoftwareVersions::FIRST[$g]])) {
                    $id=SoftwareVersions::FIRST[$g];
                    $batch[$id]=ReleasePolicy::item($id,'پایش نسخه‌های '.$g,'unknown','پاسخ دریافت نشد','بررسی دوباره پس از ۱۵ دقیقه.')+['unavailable'=>true];
                } elseif (!$batch) {
                    $id = match ($g) {'cloud'=>'proxmox','ops'=>'ops_services',default=>$g};
                    $batch[$id] = ['id'=>$id,'group'=>'infra','name'=>'پایش '.$g,'state'=>'unknown',
                        'metric'=>'پاسخ دریافت نشد','hint'=>'دسترسی و زمان پاسخ را بررسی کن.',
                        'alert'=>true,'ttl'=>185,'at'=>time()];
                }
            }
            array_push($rows,...array_values($batch));
        }
        $rows[] = ['id'=>'panel_inventory','group'=>'hosting','name'=>'فهرست پنل‌های فعال',
            'state'=>count($panels)>0 && count($panels)<12 ? 'ok' : 'unknown','metric'=>count($panels).' پنل',
            'hint'=>'فقط پنل‌های فعال با کنترل TLS بررسی می‌شوند. سقف نسخهٔ اول ۱۲ پنل است.',
            'alert'=>true,'ttl'=>185,'at'=>time()];
        return $rows;
    }
}
