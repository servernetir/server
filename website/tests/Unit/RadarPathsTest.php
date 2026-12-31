<?php
namespace Tests\Unit;

use App\Services\Radar\Ledger;
use App\Services\Radar\Probe;
use PHPUnit\Framework\TestCase;

final class RadarPathsTest extends TestCase
{
    public function test_both_routes_must_fail_to_be_down(): void
    {
        foreach([[[true,true],'ok'],[[false,true],'warn'],[[true,false],'warn'],[[false,false],'down'],[[false],'unknown']] as [$pair,$expected]){
            self::assertSame($expected, Probe::entryState($pair));
        }
    }

    public function test_approval_installation_and_live_version_remain_distinct(): void
    {
        $p=['iran_hermes','1.0.8','1.1.2'];
        $id=hash('sha256',json_encode($p));
        $r=['id'=>$p[0],'state'=>'update','installed'=>$p[1],'target'=>$p[2],'at'=>100];
        $e=['id'=>$id,'at'=>95,'state'=>'held','why'=>'hermes_pending'];
        $f=fn($state,$es,$row)=>Ledger::lifecycle([$row],[$id=>['plan'=>$p,'state'=>$state,'decision'=>90]],$es,100)[0]['maintenance']??[];
        $m=$f('approved',[$e],$r);
        self::assertSame(['تأیید شده','نصب شده','متوقف شده'],$m['steps']);
        self::assertFalse($m['active']);
        self::assertNotEmpty($m['reason']);
        self::assertEmpty($f('approved',[], $r)['reason']);
        self::assertEmpty($f('rejected',[$e],$r)['reason']);
        self::assertEmpty($f('approved',[['at'=>88]+$e],$r)['reason']);
        self::assertEmpty($f('approved',[$e],['target'=>'1.2']+$r));
        self::assertEmpty($f('approved',[$e],['state'=>'unknown']+$r));
        self::assertTrue($f('changed',[$e],['installed'=>$p[2],'state'=>'ok']+$r)['active']);
    }
}
