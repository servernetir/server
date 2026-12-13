<?php
declare(strict_types=1);
use App\Services\Messaging\VerifyNotify;
require dirname(__DIR__,2).'/app/Services/Messaging/VerifyNotify.php';
$seen=[];
$mock=static function($op,$args)use(&$seen){
    $seen[]=[$op,$args];
    if($op==='sendNotifyCodeVerification')return ['messageId'=>'mock','verificationId'=>'v'];
    if($op!=='validateNotifyCodeVerification')throw new LogicException('unexpected method');
    return ['status'=>$args['code']==='000000'?'VALID':'INVALID'];
};
$channels=array_fill_keys(['SMS','WhatsApp'],['origin'=>'demo','policy'=>'test']);
$key=random_bytes(32);
$a=new VerifyNotify($mock,$channels,'A',$key);
$b=new VerifyNotify($mock,$channels,'B',$key);
$id=bin2hex(random_bytes(16));
$to='+12025550123';
$a->send('SMS',$to,$id);
if(!$a->check('SMS',$to,$id,'000000')||$a->check('SMS',$to,$id,'000001'))throw new LogicException('status');
$b->send('SMS',$to,$id);
$a->send('WhatsApp',$to,$id);
if ($seen[0][1]['channel']!=='TEXT'||$seen[4][1]['channel']!=='WHATSAPP')throw new LogicException('channel');
$refs=array_column(array_column($seen,1),'referenceId');
if ($refs[0]!==$refs[1]||count(array_unique($refs))!==3)throw new LogicException('binding');
foreach([['SMS','invalid',$id],['Voice',$to,$id],['SMS',$to,'']] as $bad){
    try {$a->send(...$bad);throw new LogicException('invalid accepted');} catch(DomainException){}
}
if(count($seen)!==5)throw new LogicException('unexpected call');
echo "Mock contract passed, no external messages\n";
