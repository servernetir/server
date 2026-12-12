<?php
use App\Services\Messaging\MessageEstimate;
require dirname(__DIR__,2).'/vendor/autoload.php';
$rows = require __DIR__.'/sample.php';
foreach($rows as $name=>$parts){
    $p = MessageEstimate::calculate($parts,1000,2500,298170,320370);
    if ($p['toman']<=0 || $p['eur']<=0) throw new RuntimeException($name);
    if ($name==='DE-SMS' && ($p['toman']!=='39951053' || $p['eur']!=='124.71')) throw new RuntimeException('conversion');
}
foreach([[[],1,0,1,1],[['-1'],1,0,1,1],[['0.1'],1,0,1,0],[['0.01'],0,0,1,1]] as $bad){
    try { MessageEstimate::calculate(...$bad); throw new RuntimeException('accepted invalid input'); }
    catch (DomainException $ok) {}
}
echo "10 estimates + 4 validation cases passed\n";
