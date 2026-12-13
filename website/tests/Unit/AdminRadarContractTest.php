<?php

namespace Tests\Unit;

use App\Services\Radar\Ledger;
use App\Services\Radar\ReleasePolicy;
use PHPUnit\Framework\TestCase;

final class AdminRadarContractTest extends TestCase
{
    public function test_private_owner_link_matches_the_admin_navigation(): void
    {
        $base = dirname(__DIR__,2);
        $layout = file_get_contents($base.'/resources/views/admin/layout.blade.php');
        $this->assertSame(1, substr_count($layout, 'href="/admin/radar"'));
        $this->assertMatchesRegularExpression('~href="/admin/errors"[^\n]*\n\s*@if\([^\n]*AdminAccess::owner[^\n]*\n\s*<a href="/admin/radar"~', $layout);
        $this->assertSame(1, substr_count(file_get_contents($base.'/routes/console.php'), "Schedule::command('radar:collect --active')"));
        $this->assertStringContainsString("AdminAccess::owner(", file_get_contents($base.'/app/Http/Controllers/Admin/RadarController.php'));
        foreach (['fa','en','tr','ar','az','fr','ru'] as $locale) {
            $this->assertNotEmpty((require $base.'/lang/'.$locale.'/radar.php')['title']);
        }
    }

    public function test_expired_data_and_repeated_measurements(): void
    {
        $row = ['id'=>'site','at'=>1000,'ttl'=>185,'state'=>'down','group'=>'edge','alert'=>true,'metric'=>'HTTP','name'=>'web'];
        $s = Ledger::advance([],[$row],1000);
        $s = Ledger::advance($s,[$row],1060);
        $this->assertSame([], $s['queue']);
        $this->assertSame('unknown', Ledger::project($s,1200)['rows'][0]['state']);
        $this->assertSame('unknown', ReleasePolicy::compare('8.4.1', null)[0]);
    }
}
