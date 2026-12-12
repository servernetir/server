<?php
namespace App\Services\Messaging;

use App\Services\ExchangeRate;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use DomainException;

final class VerifyRates
{
    public function country(string $number): string
    {
        if(preg_match('/^\+[1-9]\d{7,14}$/D',$number)){
            foreach(config('managed_verify.rates') as $iso=>[$prefix]){
                $mobile=match($iso){
                    'DE'=>'/^\+491[567]\d{8,9}$/D',
                    'FR'=>'/^\+33[67]\d{8}$/D',
                    'IT'=>'/^\+393\d{8,9}$/D',
                    'GB'=>'/^\+447(?:[1-5]|[789])\d{8}$/D',
                    default=>null,
                };
                if($mobile && preg_match($mobile,$number)) return $iso;
            }
        }
        throw new DomainException('destination_unsupported');
    }

    public function rate(string $country,string $channel): array
    {
        $cfg=config('managed_verify');
        if(!isset($cfg['rates'][$country]) || !in_array($channel,['SMS','WhatsApp'],true))
            throw new DomainException('route_unavailable');
        $fx=app(ExchangeRate::class);
        $usd=$fx->current('USD'); $eur=$fx->current('EUR');
        $time=strtotime((string)($usd['at']??''));
        if(!$time || $time>time() || time()-$time>86400 || ($eur['at']??null)!==$usd['at']
            || min($usd['rate_toman']??0,$eur['rate_toman']??0)<=0 || gmdate('Y-m-d') >= $cfg['review_after']
            || $cfg['markup_bps']<0 || $cfg['markup_bps']>10000) throw new DomainException('price_unavailable');
        [, $sms,$wa]=$cfg['rates'][$country];
        $cost=BigDecimal::of($cfg['notify'])->plus($channel==='SMS'?$sms:BigDecimal::of($wa)->plus($cfg['wa_transport']));
        $scaled=$cost->multipliedBy(10000+$cfg['markup_bps'])->multipliedBy($usd['rate_toman']);
        return ['country'=>$country,'channel'=>$channel,'currency'=>'IRT',
            'amount'=>$scaled->dividedBy(10000,0,RoundingMode::Ceiling)->toInt(),
            'eur'=>(string)$scaled->dividedBy(10000*$eur['rate_toman'],4,RoundingMode::Ceiling),
            'fx_at'=>$usd['at'],'usd_toman'=>$usd['rate_toman'],'cost_usd'=>(string)$cost,
            'markup_bps'=>$cfg['markup_bps'],'tariff'=>$cfg['rate_date']];
    }
    public function display(): array
    {
        $out=[];
        try {
            foreach(array_keys(config('managed_verify.rates')) as $country)
                foreach(['SMS','WhatsApp'] as $ch) $out[$country][$ch]=$this->rate($country,$ch);
        } catch (\Throwable) {return [];}
        return $out;
    }
}
