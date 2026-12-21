<?php
use App\Services\Radar\Pulse;
use App\Services\Radar\Ledger;
$root=sys_get_temp_dir().'/radar-'.bin2hex(random_bytes(6));
function storage_path($p){return $GLOBALS['root'];}
require dirname(__DIR__,2).'/app/Services/Radar/Pulse.php';
require dirname(__DIR__,2).'/app/Services/Radar/Ledger.php';
function ensure($ok){if(!$ok)throw new RuntimeException('check failed'); $GLOBALS['checks']++;}
$checks=0;
try{
$t=time();
$key=sodium_crypto_sign_keypair();
$pk=bin2hex(sodium_crypto_sign_publickey($key));
$private=sodium_crypto_sign_secretkey($key);
function verify($data,$node='iran',$route='iran'){
    global $private,$t,$pk;
    $body=json_encode($data);
    $sig=bin2hex(sodium_crypto_sign_detached("servernet-pulse-v2\n".$node."\n".$body,$private));
    return Pulse::valid($body,$route,$sig,$pk,$t);
}
$sample=['at'=>$t,'t0'=>58,'t1'=>90,'guests'=>[[127,0,1,0,20,16,128,2,1234,1000]],'os'=>[127=>'Ubuntu 24.04.4 LTS'],'services'=>[[127,'qemu-guest-agent','1:8.1.0-1']],'packages'=>[['openssl','3.0','3.1']]];
ensure(verify($sample)===$sample);
ensure(!verify($sample,'iran','relay'));
ensure(!verify($sample,'relay','relay'));
ensure(!verify($sample+['uri'=>'ignored']));
ensure(!verify(['at'=>$t-130]));
ensure(!verify(['at'=>$t+30]));
ensure(!verify(['at'=>$t,'guests'=>[[122,1]]]));
ensure(!verify(['at'=>$t,'services'=>[[108,'<html>','bad']]]));
ensure(!verify(['at'=>$t,'packages'=>[['a','b']]]));
ensure(!verify(['at'=>$t,'cpu'=>-1]));
ensure(!Pulse::live(['at'=>$t-250]));
ensure(Pulse::live($sample));
ensure(!Pulse::live(['at'=>$t+240]));
Pulse::record(['iran'=>$sample]);
foreach([1,7,30] as $days){
 $s=Pulse::history($days);
 ensure($s['iran'][0]['t1']===90);
 ensure(count($s['iran'])===1);
}
Ledger::write($root.'/node-iran.json',['at'=>$t-250,'t1'=>92]);
ensure(empty(Pulse::panel(1)['nodes']));
echo "Passed $checks pulse checks\n";
}finally{foreach(glob($root.'/*.json')as $f)unlink($f);if(is_dir($root))rmdir($root);}
