<?php

// Execute directly with PHP 8.4 and Sodium. No Laravel bootstrap, side effects, or network.
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') !== __FILE__) { return; }
$dir = is_file(__DIR__.'/Ledger.php') ? __DIR__ : dirname(__DIR__,2).'/app/Services/Radar';
foreach (['ReleasePolicy','Probe','Ledger','Observer'] as $name) { require_once $dir.'/'.$name.'.php'; }
use App\Services\Radar\ReleasePolicy as Policy;
use App\Services\Radar\Ledger;
use App\Services\Radar\Probe;
use App\Services\Radar\Observer;

$count = 0;
function checkRadar(bool $ok, string $test): void
{
    global $count;
    if (!$ok) { throw new RuntimeException('Failed '.$test); }
    $count++;
}
function rowAt(int $at, string $state, string $id='relay'): array
{
    return compact('at','state','id')+['name'=>'رله','metric'=>'نتیجه','alert'=>true,'ttl'=>185,'hint'=>'x','group'=>'infra'];
}
$s = Ledger::advance([], [rowAt(1000,'ok')],1000);
checkRadar(!$s['queue'] && !$s['events'],'healthy start silent');
$s = Ledger::advance($s,[rowAt(1060,'down')],1060);
checkRadar(!$s['queue'] && Ledger::project($s,1060)['rows'][0]['pending'],'transient');
$s = Ledger::advance($s,[rowAt(1060,'down')],1070);
checkRadar(!$s['queue'],'duplicate ignored');
$s = Ledger::advance($s,[rowAt(1120,'ok')],1120);
checkRadar(!$s['queue'],'one failure does not alert');
$s = Ledger::advance($s,[rowAt(1180,'down')],1180);
$s = Ledger::advance($s,[rowAt(1240,'down')],1240);
checkRadar(count($s['queue'])===1 && count($s['events'])===1,'confirmed incident');
$s = Ledger::delivery($s,false,1241);
checkRadar(count($s['queue'])===1 && $s['delivery']['retryAt']===1301,'failure retained');
$s = Ledger::delivery($s,true,1301);
$s = Ledger::advance($s,[rowAt(1360,'down')],1360);
checkRadar(!$s['queue'] && count($s['events'])===1,'no repeat');
$s = Ledger::advance($s,[rowAt(1420,'ok')],1420);
checkRadar(!$s['queue'],'one success does not recover');
$s = Ledger::advance($s,[rowAt(1480,'ok')],1480);
checkRadar(count($s['queue'])===1 && $s['queue']['relay']['state']==='ok' && $s['queue']['relay']['duration']===240,'confirmed recovery');
checkRadar(str_contains(Ledger::message($s['queue'],1480),'بازیابی'),'recovery notice');
checkRadar(Ledger::project($s,1680)['stale'] && Ledger::project($s,1680)['rows'][0]['state']==='unknown','old sample cannot stay green');
checkRadar(Ledger::project($s,1400)['stale'],'bad clock');
checkRadar(Probe::licenseError(['ok'=>false,'reason'=>'License File Expired']),'explicit license failure');
checkRadar(!Probe::licenseError(['ok'=>false,'transport'=>true,'reason'=>'License check failed']),'network failure is not license failure');
checkRadar(!Probe::licenseError(['ok'=>false,'reason'=>'Unauthorized']),'bad auth cannot prove license expiry');
checkRadar(!Probe::licenseError(['ok'=>true,'reason'=>'OK']),'healthy endpoint');
checkRadar(Observer::rows([],1500)[1]['state']==='unknown','missing observer');
$kp = sodium_crypto_sign_keypair();
$public = bin2hex(sodium_crypto_sign_publickey($kp));
$report = ['at'=>1500,'relay'=>1,'relay_ms'=>190,'exit_de'=>1,'zfs'=>1,'monitor'=>1,'bale'=>0,
    'backlog'=>2,'sample'=>1480,'site'=>200,'site_ms'=>41,'panel'=>403,'panel_ms'=>39];
$sign = static fn($body)=>bin2hex(sodium_crypto_sign_detached("servernet-radar-v1\n".$body,sodium_crypto_sign_secretkey($kp)));
$raw = json_encode($report);$sig = $sign($raw);
checkRadar(Observer::valid($raw,$sig,$public,1500)===$report,'signed sample');
checkRadar(Observer::valid($raw.' ',$sig,$public,1500)===null,'tamper');
checkRadar(Observer::valid($raw,$sig,$public,1700)===null,'expired');
checkRadar(Observer::valid($raw,$sig,$public,1400)===null,'future');
$bad = json_encode($report+['target'=>'unexpected']);
checkRadar(Observer::valid($bad,$sign($bad),$public,1500)===null,'no extra fields');
$ir = array_column(Observer::rows($report,1500),null,'id');
checkRadar($ir['ir_panel']['state']==='down' && $ir['relay']['state']==='ok' && $ir['ir_bale']['state']==='down','independent paths');
checkRadar(Observer::rows($report,1800)[1]['state']==='unknown','expired report');
$noisy = [];
for ($i=0;$i<500;$i++) {
    $now = 2000+60*$i;
    $noisy = Ledger::advance($noisy,[rowAt($now,$i%4<2?'ok':'down')],$now);
}
checkRadar(count($noisy['events'])===100 && count($noisy['queue'])<=1,'bounded history and coalescing');
checkRadar(Policy::latest(['8.4.2','8.4.11-RC1','8.4.9','8.4.10','8.5.0'],'8.4')==='8.4.10','stable numeric versions only');
checkRadar(Policy::latest(['v13.15.0','13.15.1-beta','13.14.2','14.0.0'],'13')==='13.15.0','composer release within major');
checkRadar(Policy::semver('v1.2.3')==='1.2.3' && Policy::semver("v1.2.3\n")===null && Policy::semver([0])===null,'input validation');
checkRadar(Policy::compare('8.4.8','8.4.9')===['update','وصله موجود است'],'patch');
checkRadar(Policy::compare('2.48.7','2.50.9')===['update','نیازمند آزمون سازگاری'],'minor is not a patch');
checkRadar(Policy::compare('2.48.7','3.0.0')[0]==='update','major review');
checkRadar(Policy::compare('8.4.9','8.4.7')[0]==='unknown' && Policy::compare('8.4.9',null)[0]==='unknown','bad or old source');
$end=strtotime('2026-12-31 23:59:59 UTC');
$dates=['8.2'=>'2026-12-31'];
checkRadar(Policy::support('8.2',$dates,$end)[0]==='warn' && Policy::support('8.2',$dates,$end+1)[0]==='update','inclusive support deadline');
checkRadar(Policy::support('8.2',$dates,$end-91*86400)[0]==='ok' && Policy::support('8.2',$dates,$end-90*86400)[0]==='warn','early warning');
checkRadar(Policy::support('8.2',['8.2'=>'2026-02-31'],$end)[0]==='unknown' && Policy::support('8.2',[],$end)[0]==='unknown','missing support data');
$inventory=Policy::inventory([
    ['is_suspended'=>0,'version'=>'ea-php82','vhost'=>'private.invalid','phpversion_source'=>['system_default'=>1]],
    ['is_suspended'=>'1','version'=>'ea-php81','vhost'=>'other.invalid'],
    ['is_suspended'=>'0','version'=>'ea-php84','vhost'=>'servernet.cloud'],
    ['version'=>'ea-php84'],['is_suspended'=>0,'version'=>'unknown'],
]);
checkRadar($inventory['sites']===['8.2'=>1,'8.4'=>1] && $inventory['suspended']===1 && $inventory['unknown']===2,'inventory');
checkRadar($inventory['own']===['servernet.cloud'=>'8.4'] && $inventory['inherited']===1 && !str_contains(json_encode($inventory),'invalid'),'private details removed');
$image=['name'=>'2.1.3','digest'=>'sha256:'.str_repeat('a',64),'images'=>[['os'=>'linux','architecture'=>'amd64']]];
checkRadar(Policy::confirmedImage('2.1.3',$image,$image['digest']),'confirmed image');
checkRadar(!Policy::confirmedImage('2.1.3',$image,'sha256:'.str_repeat('b',64)) && !Policy::confirmedImage('2.1.4',$image),'different digest or tag');
checkRadar(!Policy::confirmedImage('2.1.3',array_replace($image,['images'=>[]])),'missing platform');
$version=Policy::item('php','PHP','update','ارتقا','بررسی','8.4.2','8.4.3');
$t=$version['at'];
$vs=Ledger::advance([],[$version],$t);
checkRadar(str_contains(Ledger::message($vs['queue'],$t),'8.4.2 به 8.4.3'),'version in notice');
$vs=Ledger::delivery($vs,true,$t);
$vs=Ledger::advance($vs,[array_replace($version,['at'=>$t+21600])],$t+21600);
checkRadar(!$vs['queue'],'unchanged update silent');
$vs=Ledger::advance($vs,[array_replace($version,['at'=>$t+43200,'target'=>'8.4.4'])],$t+43200);
checkRadar(count($vs['queue'])===1 && count($vs['events'])===2,'newer patch on same state');
$old=Ledger::project($vs,$t+43200+Policy::TTL+1)['rows'][0];
checkRadar($old['state']==='unknown' && !isset($old['target']),'stale release suppressed');
$pve=$report+['pve_index'=>1000,'pve_current'=>9002021,'pve_target'=>9003001,'ve_current'=>9002000,'ve_target'=>9003000];
$bytes=json_encode($pve);
checkRadar(Observer::valid($bytes,$sign($bytes),$public,1500)===$pve,'signed version fields');
$infra=array_column(Observer::rows($pve,1500),null,'id');
checkRadar($infra['iran_pve']['installed']==='9.2.21' && $infra['iran_ve']['target']==='9.3.0','Proxmox decode');
$bytes=json_encode(array_replace($pve,['pve_current'=>'9.2.21']));
checkRadar(Observer::valid($bytes,$sign($bytes),$public,1500)===null,'untrusted version string refused');
$infra=array_column(Observer::rows(array_replace($pve,['at'=>701500]),701500),null,'id');
checkRadar($infra['iran_pve']['state']==='unknown' && !$infra['iran_pve']['target'],'expired index');
$win=Policy::windows([
    ['name'=>'php8_4','version'=>'8.4.28'],['name'=>'php8_1','version'=>'8.2.3'],
    ['name'=>'dotnetcoreruntime_10_0','version'=>'10.0.15'],['name'=>'php8_0','version'=>'not installed'],
    ['name'=>'mariadb123','version'=>'12.3.2.0'],['name'=>'phpmyadmin','version'=>'5.2.3'],
    ['name'=>'unrelated private label','version'=>'5.1.1'],
]);
checkRadar($win['php']===['php8_4'=>'8.4.28'],'Plesk PHP branch and version must match');
checkRadar($win['net']===['dotnetcoreruntime_10_0'=>'10.0.15'] && $win['db']===['mariadb123'=>'12.3.2'],'Plesk .NET and MariaDB');
checkRadar($win['admin']===['phpmyadmin'=>'5.2.3'] && count($win)===4 && !str_contains(json_encode($win),'private'),'Plesk allowlist');

$sample=$report+['hermes_current'=>23006];
$raw=json_encode($sample);
checkRadar(Observer::valid($raw,$sign($raw),$public,1500)===$sample,'signed Hermes version');
foreach ([[23006,1500,'1.0.8','update'],[1000008,1500,'1.0.8','ok'],[-1,1500,'1.0.8','unknown'],[1000008,1800,'1.0.8','unknown'],[1000008,1500,null,'unknown']] as [$code,$at,$target,$expected]) {
    $row=array_column(Observer::rows($report+['hermes_current'=>$code],$at,$target),null,'id')['iran_hermes'];
    checkRadar($row['state']===$expected,'Hermes running vs stable');
}
echo "Passed $count radar checks\n";
