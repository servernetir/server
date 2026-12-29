<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Console\Commands\ArazInfraWatch;
use App\Services\Cloud\{CloudManager,CloudProvider,InfrastructureSettingsStatus,InfrastructureAuxiliaryHealth};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class ArazInfraWatchTest extends TestCase
{
    use RefreshDatabase;

    public function test_isolates_fault_and_only_rechecks_due_drivers(): void
    {
        Http::preventStrayRequests();
        $manager = $this->mock(CloudManager::class);
        $drivers = [];
        foreach (array_keys(CloudManager::DRIVERS) as $key) {
            $driver = \Mockery::mock(CloudProvider::class);
            $drivers[$key] = $driver;
            $manager->shouldReceive('driver')->with($key)->andReturn($driver);
            $driver->shouldReceive('isConfigured')->andReturnTrue();
            if ($key === 'hetzner') {
                $driver->shouldReceive('testConnection')->once()->ordered()->andThrow(new \RuntimeException('private-error'));
                $driver->shouldReceive('testConnection')->once()->ordered()->andReturn(['ok'=>true]);
            } else {
                $driver->shouldReceive('testConnection')->once()->andReturn(['ok'=>true,'message'=>'private-body']);
            }
        }
        $manager->shouldReceive('all')->andReturn($drivers);
        $aux = $this->mock(InfrastructureAuxiliaryHealth::class);
        $aux->shouldReceive('testConnections')->once()->andReturn(['npm'=>['ok'=>true],'cloudflare'=>['ok'=>true]]);
        $aux->shouldReceive('rows')->andReturn(['agent'=>['state'=>'active']]);
        Setting::put('cloud_disabled_providers', 'aeza');
        $this->artisan('araz:infra-watch')->assertFailed();
        $v = Setting::get(ArazInfraWatch::KEY);
        $this->assertStringNotContainsString('private-', $v);
        $this->assertSame(['hetzner'],json_decode($v,true)['issues']);
        $this->travel(5)->minutes();
        $this->artisan('araz:infra-watch')->assertFailed();
        $this->assertSame([],json_decode(Setting::get(ArazInfraWatch::KEY),true)['tested']);
        $this->travel(10)->minutes();
        $this->artisan('araz:infra-watch')->assertSuccessful();
        $this->assertSame(['hetzner'],json_decode(Setting::get(ArazInfraWatch::KEY),true)['tested']);
        $this->assertSame('aeza',Setting::get('cloud_disabled_providers'));
        $this->assertSame('inactive', app(InfrastructureSettingsStatus::class)->rows()['aeza']['state']);
        Http::assertNothingSent();
    }
}
