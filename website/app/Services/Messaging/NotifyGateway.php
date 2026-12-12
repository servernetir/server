<?php
namespace App\Services\Messaging;

use DomainException;
use Illuminate\Support\Facades\RateLimiter;

class NotifyGateway
{
    /** No paid traffic unless a tenant, route and ceiling have been approved locally. */
    public function route(string $tenant, string $country, string $channel): array
    {
        $path=config('managed_verify.policy');
        if(!is_file($path) || !config('managed_verify.key') || !config('managed_verify.secret'))
            throw new DomainException('verification_inactive');
        $routes=json_decode(file_get_contents($path),true,64,JSON_THROW_ON_ERROR);
        $r=$routes[$tenant][$channel]??[];
        if(($r['enabled']??false)!==true || !in_array($country,$r['countries']??[],true)
            || empty($r['origin']) || empty($r['policy']) || ($r['daily']??0)<1)
            throw new DomainException('verification_inactive');
        return $r;
    }

    public function transport(string $tenant,string $country,string $channel): VerifyNotify
    {
        $r=$this->route($tenant,$country,$channel);
        $sdk=storage_path('app/private/verify-sdk/vendor/autoload.php');
        if(!class_exists(\Aws\EndUserMessaging\EndUserMessagingClient::class)) require_once $sdk;
        $client=new \Aws\EndUserMessaging\EndUserMessagingClient([
            'version'=>'2026-09-21','region'=>config('managed_verify.region'),'retries'=>0,
            'http'=>['timeout'=>8,'connect_timeout'=>3],
            'credentials'=>['key'=>config('managed_verify.key'),'secret'=>config('managed_verify.secret')],
        ]);
        return VerifyNotify::forAws($client,[$channel=>$r],$tenant,config('app.key'));
    }

    public function useInternal(string $channel,string $phone,string $purpose): bool
    {
        if($channel!=='sms'||!in_array($purpose,['login','register'],true)||!str_starts_with($phone,'+'))return false;
        try {
            $country=app(VerifyRates::class)->country($phone);
            $this->route('servernet',$country,'SMS');
            return true;
        }catch(\Throwable){return false;}
    }

    public function internal(string $purpose,string $phone,string $ref,#[\SensitiveParameter] ?string $code=null):bool
    {
        try {
            $country=app(VerifyRates::class)->country($phone);
            $route=$this->route('servernet',$country,'SMS');
            $client=$this->transport('servernet',$country,'SMS');
            $id=substr(hash('sha256',$purpose.'|'.$ref),0,32);
            if($code!==null) return $client->check('SMS',$phone,$id,$code);
            if(RateLimiter::hit('verify:internal:'.gmdate('Ymd'),86400) > (int)$route['daily'])return false;
            $client->send('SMS',$phone,$id);
            return true;
        } catch(\Throwable) {return false;}
    }
}
