<?php
namespace Tests\Feature;

use Tests\TestCase;
use App\Support\Occasions;
use Carbon\CarbonImmutable;

class OccasionsTest extends TestCase
{
    public function test_schedule_in_tehran(): void
    {
        foreach(['2026-12-19'=>null,'2026-12-25'=>'🎅','2026-12-26'=>'✨','2027-01-07'=>'✨','2027-01-08'=>null] as $day=>$icon){
            $time=CarbonImmutable::parse($day,Occasions::TZ);
            foreach(['fa','en','tr','ru','az','ar','fr'] as $lang){
                $this->assertSame($icon,Occasions::active($lang,null,$time)['icon']??null);
            }
        }
    }
}
