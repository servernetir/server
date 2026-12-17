<?php
declare(strict_types=1);
/** CLI-only, separate owner-approved stock and price plan. Never a replacement for the catalog importer. */
use App\Http\Middleware\PageCache;
use App\Models\ServerPart;
use App\Services\Shop\PartsCatalog;
use Illuminate\Support\Facades\DB;

function guard(bool $ok, string $reason): void {
    if (!$ok) throw new RuntimeException($reason);
}
function encodeStore($v): string {
    return json_encode($v, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}
function fileStore(string $file, array $value, bool $replace = false): void {
    guard(!is_link($file) && ($replace || !file_exists($file)), 'Receipt exists');
    $temp = $file.'.new';
    $stream = fopen($temp,'xb');
    guard((bool)$stream,'Stage receipt failed');
    $v = encodeStore($value);
    guard(fwrite($stream,$v) === strlen($v) && fflush($stream) && fsync($stream), 'Write receipt failed');
    fclose($stream);
    guard(rename($temp,$file),'Commit receipt failed');
}
function readStore(string $path): array {
    guard(is_file($path) && !is_link($path) && (fileperms($path) & 0077) === 0,'Private input required');
    return json_decode(file_get_contents($path),true,512,JSON_THROW_ON_ERROR);
}
function currentStore(ServerPart $model): array {
    return array_intersect_key($model->getRawOriginal(),array_flip(['id','slug','category','active','attrs','price_eur','price_irt','price_contact','in_stock','updated_at']));
}
function supplyRate(int $toman, int $rate): array {
    guard($rate > 0 && $toman > 0 && $toman <= 90000000000 && $toman%10===0, 'Invalid amount');
    $sell = intdiv($toman * 11,10);
    $cents = intdiv($sell * 100 + intdiv($rate,2),$rate);
    guard($sell<=100000000000 && $cents > 0 && $cents <= 100000000, 'Offer outside shop bounds');
    return [$sell,$cents];
}
umask(0077);
guard(PHP_SAPI === 'cli' && count($argv) === 6 && PHP_INT_SIZE===8,'CLI arguments required');
[, $appPath, $dir, $operation, $digest, $rateRaw] = $argv;
guard(in_array($operation,['plan','apply','check','rollback'],true),'Unknown operation');
guard(realpath($dir)===$dir && is_dir($dir) && (fileperms($dir)&0077)===0 && realpath($appPath)===$appPath
    && !str_contains($dir,'public_html') && !str_starts_with($dir,$appPath.'/'),'Unsafe path');
guard(ctype_digit($rateRaw) && (int)$rateRaw>0,'Missing conversion rate');
$rate=(int)$rateRaw;
require $appPath.'/vendor/autoload.php';
$app=require $appPath.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$input=$dir.'/supply.json';
$receipt=$dir.'/sales-record.json';
$planFile=$dir.'/sales-plan.json';
$lock=fopen($dir.'/sales.lock','c');
guard($lock && flock($lock,LOCK_EX|LOCK_NB),'Busy');
guard(hash_equals($digest,hash_file('sha256',$input)), 'Input mismatch');
$list=readStore($input);
$targets=[];$ids=[];$quoted=$priced=0;
foreach($list as [$slug,$main,$base,$refs,$cat,$preexisting]){
    guard(is_string($slug) && preg_match('/^[a-z0-9-]{1,180}$/D',$slug) && !isset($targets[$slug]) && is_int($base)
        && $base>=0 && in_array($main,$refs,true) && array_key_exists($cat,ServerPart::CATEGORIES),'Invalid source row');
    foreach ($refs as $id) {
        guard(is_int($id) && $id>0 && !isset($ids[$id]),'Duplicate source row');
        $ids[$id]=1;
    }
    $targets[$slug]=[$cat,$base ? supplyRate($base,$rate) : null,$preexisting];
    $base ? $priced++ : $quoted++;
}
guard(count($targets)>0 && count($targets)<10000,'Scope');
ksort($targets);
$stats=['targets'=>count($targets),'rows'=>count($ids),'priced'=>$priced,'no_source_price'=>$quoted,'rate'=>$rate];
if($operation==='plan'){
    guard(!file_exists($receipt) && !file_exists($planFile),'Old receipt');
    $before=[];$after=[];
    foreach (array_chunk(array_keys($targets),150) as $batch) {
        foreach(ServerPart::whereIn('slug',$batch)->get() as $part){
            [$cat,$offer,$existing]=$targets[$part->slug];
            guard($part->category===$cat && $part->active,'Inactive or changed category');
            $old=currentStore($part);
            if (!$existing) guard($part->condition==='catalog' && !$part->in_stock && $part->price_contact
                && is_null($part->price_irt) && is_null($part->price_eur),'New product drift');
            $patch=['in_stock'=>1];
            if($offer){
                $attrs=$part->attrs??[];
                $attrs['store_toman']=true;
                $patch+=['price_irt'=>$offer[0],'price_eur'=>$offer[1],'price_contact'=>0,'attrs'=>encodeStore($attrs)];
            }
            $before[$part->slug]=$old;
            $after[$part->slug]=$patch;
        }
    }
    guard(count($before)===count($targets),'Missing product');
    fileStore($planFile,compact('digest','stats','before','after'));
    echo encodeStore($stats+['state'=>'planned','plan'=>hash_file('sha256',$planFile)]).PHP_EOL;
    exit;
}
$plan=readStore($planFile);
guard($plan['digest']===$digest && $plan['stats']===$stats,'Plan changed');
if($operation==='check'){
    $rec=readStore($receipt);
    guard($rec['status']==='installed' && $rec['plan']===hash_file('sha256',$planFile),'Receipt mismatch');
    $verified=0;
    foreach (array_chunk(array_keys($targets),150) as $batch){
        foreach (ServerPart::whereIn('slug',$batch)->get() as $part){
            $offer=$targets[$part->slug][1];
            guard($part->active && $part->in_stock && currentStore($part)===$rec['after'][$part->slug],'Saved state changed');
            if ($offer) {
                guard($part->price_irt===$offer[0] && $part->price_eur===$offer[1] && !$part->price_contact && $part->localToman()===$offer[0],'Offer mismatch');
            }
            ++$verified;
        }
    }
    guard($verified===count($targets),'Row missing');
    echo encodeStore($stats+['state'=>'verified','verified'=>$verified]).PHP_EOL;
    exit;
}
guard(hash_equals(hash_file('sha256',$planFile),getenv('REVIEWED_PLAN') ?: ''),'Plan digest required');
$revert=$operation==='rollback';
if ($revert) {
    $rec=readStore($receipt);
    guard($rec['status']==='installed' && $rec['plan']===hash_file('sha256',$planFile),'Rollback guard');
} else {
    guard(!file_exists($receipt),'Receipt exists');
    $rec=['plan'=>hash_file('sha256',$planFile),'status'=>'prepared','after'=>[]];
}
DB::transaction(function () use ($targets,$revert,$plan,&$rec,$receipt) {
    foreach ($targets as $slug=>[$cat,$offer]) {
        $p=ServerPart::where('slug',$slug)->lockForUpdate()->firstOrFail();
        $expected=$revert ? $rec['after'][$slug] : $plan['before'][$slug];
        guard(currentStore($p)===$expected, 'Concurrency conflict on '.$slug);
        if($revert){
            $patch=array_intersect_key($plan['before'][$slug], $plan['after'][$slug]+['updated_at'=>true]);
        } else {
            $patch=['in_stock'=>1];
            if($offer){
                $attrs=$p->attrs??[];$attrs['store_toman']=true;
                $patch+=['price_irt'=>$offer[0],'price_eur'=>$offer[1],'price_contact'=>0,'attrs'=>encodeStore($attrs)];
            }
            guard($patch===$plan['after'][$slug],'Unexpected offer');
            $patch['updated_at']=now()->toDateTimeString();
        }
        DB::table('server_parts')->where('id',$p->id)->update($patch);
        $saved=currentStore($p->fresh());
        if($revert) guard($saved===$plan['before'][$slug],'Rollback failed');
        else {
            foreach($patch as $k=>$v)guard($saved[$k]===$v,'Readback mismatch '.$k);
            $rec['after'][$slug]=$saved;
        }
    }
    if(!$revert)fileStore($receipt,$rec);
});
$rec['status']=$revert?'rolled_back':'installed';
fileStore($receipt,$rec,true);
app(PartsCatalog::class)->flush();
PageCache::purge();
echo encodeStore($stats+['state'=>$rec['status']]).PHP_EOL;
