<?php

namespace App\Services\Studio;

use App\Models\Service;
use Illuminate\Support\Facades\Cache;

/**
 * One queue for the local Linux guest worker. The panel cannot submit a command line,
 * credentials, an executable path, a node selector, or a destination IP.
 */
final class StudioGuest
{
    private const PREFIX = 'studio:guest:v1:';
    private const COMMANDS = ['uptime','df -h /','uname -r','free -m','nproc','date -u','getconf LONG_BIT'];

    public static function commands(Service $service): array
    {
        $vm=$service->cloudInstance;
        if (!$vm || $vm->provider!=='proxmox' || $vm->status!=='running'
            || (int)$vm->service_id!==(int)$service->id || !preg_match('/\A[1-9]\d{2,8}\z/', (string)$vm->provider_ref)
            || $service->status!=='active' || $service->isInternalInfrastructure() || $service->hourlyBillingHeld()
            || $service->provision_status!=='done') return [];
        $scope=Cache::get(self::PREFIX.'available');
        if ($scope!=='managed' && $scope!==(string)$vm->provider_ref) return [];
        if (Cache::get(self::PREFIX.'protocol')!==2) return self::COMMANDS;
        $commands=array_merge(self::COMMANDS,["uptime -p","df -h","df -i /","free -h","uname -a","hostname","lsblk","vmstat","timedatectl status","systemctl --failed","docker --version","php -v","python3 --version","node --version","nginx -v","git --version"]);
        foreach (["nginx","apache2","httpd","caddy","cron","crond","redis-server","redis","php8.1-fpm","php8.2-fpm","php8.3-fpm","php8.4-fpm","php8.5-fpm","php-fpm","mariadb","mysql","postgresql","supervisor"] as $unit) {
            foreach (['is-active','restart','start','reload'] as $verb) $commands[]="systemctl $verb $unit";
        }
        return $commands;
    }

    public function execute(Service $service, array $job, string $id): array
    {
        $command=$job['command']??null;
        abort_unless(count($job)===2 && ($job['action']??null)==='exec' && is_string($command)
            && in_array($command,self::commands($service),true) && preg_match('/\A[a-f0-9]{32}\z/',$id),409);
        $pending=self::PREFIX.'next';
        $key=self::PREFIX.$id;
        $data=['id'=>$id,'service'=>(int)$service->id,'vm'=>(int)$service->cloudInstance->provider_ref,
            'command'=>$command,'until'=>time()+20];
        abort_unless(Cache::add($pending,$data,21),409);
        try {
            for($i=0;$i<112;$i++){
                usleep(250000);
                $result=Cache::get($key.':result');
                if(!is_array($result))continue;
                Cache::forget($key.':result');
                abort_unless(($result['exit']??null)===0 && is_string($result['output']??null)
                    && trim($result['output'])!=='' && strlen($result['output'])<=4096,409);
                $fresh=Service::with('cloudInstance')->whereKey($service->id)
                    ->where('customer_id',$service->customer_id)->firstOrFail();
                abort_unless($fresh->cloudInstance?->id===$service->cloudInstance->id
                    && (int)$fresh->cloudInstance->provider_ref===$data['vm']
                    && in_array($command,self::commands($fresh),true),409);
                return ['accepted'=>true,'exit'=>0,'output'=>$result['output']];
            }
            abort(409);
        } finally {
            Cache::lock(self::PREFIX.'poll',4)->get(function() use($pending,$id) {
                if ((Cache::get($pending)['id']??null)===$id) Cache::forget($pending);
            });
        }
    }

    /** Signed, expiring requests from one enrolled node. A worker can claim only a pending job or return its result. */
    public function exchange(string $raw,string $header): array
    {
        $file=storage_path('app/private/studio-guest.pub');
        abort_unless(strlen($raw)<8192 && is_file($file) && !is_link($file)
            && function_exists('sodium_crypto_sign_verify_detached'),403);
        $public=base64_decode(trim(file_get_contents($file)),true);
        $signature=base64_decode($header,true);
        abort_unless(is_string($public) && strlen($public)===32 && is_string($signature) && strlen($signature)===64
            && sodium_crypto_sign_verify_detached($signature,"studio-guest-v1\n".$raw,$public),403);
        $msg=json_decode($raw,true,5);
        $nonce=$msg['nonce']??'';
        $scope=$msg['scope']??'';
        abort_unless(is_int($msg['ts']??null) && abs(time()-$msg['ts'])<=30
            && is_string($scope) && preg_match('/\A(?:managed|[1-9]\d{2,8})\z/',$scope)
            && is_string($nonce) && preg_match('/\A[a-f0-9]{32}\z/',$nonce)
            && Cache::add(self::PREFIX.'nonce:'.$nonce,true,75),403);
        $reply=['nonce'=>$nonce];
        Cache::put(self::PREFIX.'available',$scope,55);
        Cache::put(self::PREFIX.'protocol',($msg['protocol']??1)===2?2:1,55);
        $lock=Cache::lock(self::PREFIX.'poll',4);
        abort_unless($lock->get(),409);
        try {
            if (isset($msg['result'])) {
                $r=$msg['result'];
                $id=$r['id']??'';
                abort_unless(is_string($id) && preg_match('/\A[a-f0-9]{32}\z/',$id),422);
                $key=self::PREFIX.$id;
                $claimed=Cache::pull($key.':claimed');
                abort_unless(is_array($claimed) && $claimed['vm']===($r['vm']??null)
                    && $claimed['service']===($r['service']??null) && $claimed['command']===($r['command']??null)
                    && $claimed['until']+8>=time(),409);
                Cache::put($key.':result',array_intersect_key($r,['exit'=>1,'output'=>1]),12);
                return $reply;
            }
            $pending=self::PREFIX.'next';
            $task=Cache::get($pending);
            if(!$task || $task['until']<time() || ($scope!=='managed' && (string)$task['vm']!==$scope))return $reply;
            if(!Cache::add(self::PREFIX.$task['id'].':claimed',$task,32))return $reply;
            Cache::forget($pending);
            return $reply+['task'=>$task];
        } finally {
            $lock->release();
        }
    }
}
