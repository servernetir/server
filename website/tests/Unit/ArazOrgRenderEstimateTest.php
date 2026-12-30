<?php

namespace Tests\Unit;

use App\Services\ArazOrg\RenderEstimate;
use PHPUnit\Framework\TestCase;

final class ArazOrgRenderEstimateTest extends TestCase
{
    private const LIMITS=['maximum_minutes'=>90, 'maximum_total_irt'=>15002];
    private const RATE=['ok'=>true, 'cost_hourly_irt'=>10001, 'minimum_hourly_irt'=>80000, 'secret'=>'discard'];
    private const AVAIL=['ok'=>true, 'count'=>2, 'available'=>true, 'metadata'=>'discard'];

    public function test_private_base_cost_rounds_up_and_never_approves_even_at_exact_ceiling(): void
    {
        self::assertSame(['at'=>1,'status'=>'partial','model'=>'4090','hourly_irt'=>10001,'base_irt'=>15002],
            RenderEstimate::evaluate(self::LIMITS,'4090',self::RATE,self::AVAIL,1));
        foreach ([30=>5001,60=>10001,90=>15002,120=>20002,180=>30003] as $minutes=>$expected) {
            $s=RenderEstimate::evaluate(['maximum_minutes'=>$minutes,'maximum_total_irt'=>$expected-1],
                'A5000',self::RATE,self::AVAIL,1);
            self::assertSame('over',$s['status']);
            self::assertSame($expected,$s['base_irt']);
        }
    }

    public function test_unknown_partial_invalid_or_zero_data_cannot_report_a_price(): void
    {
        foreach ([null,0,1.5,-1,'4',PHP_INT_MAX] as $rate) {
            self::assertSame('unavailable',RenderEstimate::evaluate(self::LIMITS,'3090',
                ['cost_hourly_irt'=>$rate]+self::RATE,self::AVAIL,1)['status']);
        }
        foreach ([['ok'=>false],['count'=>0],['available'=>false],['count'=>null]] as $bad) {
            self::assertSame('unavailable',RenderEstimate::evaluate(self::LIMITS,'3090',
                self::RATE,$bad+self::AVAIL,1)['status']);
        }
        foreach ([['maximum_minutes'=>200],['maximum_total_irt'=>0],['maximum_minutes'=>'30']] as $bad) {
            self::assertSame('unavailable',RenderEstimate::evaluate($bad+self::LIMITS,'3090',
                self::RATE,self::AVAIL,1)['status']);
        }
        self::assertSame(['at'=>1,'status'=>'no_capacity','model'=>'3090'],RenderEstimate::evaluate(
            self::LIMITS,'3090',self::RATE,['available'=>false,'count'=>0]+self::AVAIL,1));
        self::assertSame('unavailable',RenderEstimate::evaluate(self::LIMITS,'unknown',self::RATE,self::AVAIL,1)['status']);
    }
}
