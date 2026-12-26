<?php

namespace Tests\Feature;

use App\Models\CloudPlan;
use App\Services\Cloud\GpuContinuity;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class GpuContinuityTest extends TestCase
{
    public function test_interruption_thresholds_exclude_stopped_and_stale_instances(): void
    {
        foreach ([['off', 1, 2000, -1], ['running', 0, 1900, -1], ['building', 301, 1900, -1],
            ['building', 0, 899, 0], ['building', 0, 900, 15], ['error', 5, 1799, 15],
            ['building', 10, 1800, 30]] as [$status, $age, $elapsed, $expected]) {
            $this->assertSame($expected, GpuContinuity::stage($status, $age, $elapsed));
        }
    }

    public function test_only_real_login_page_counts_for_notebook(): void
    {
        $group = ['networking' => ['port' => 8888]];
        $html = ['Content-Type' => 'text/html; charset=UTF-8'];
        Http::fake(['https://sample.salad.cloud/login' => Http::sequence()
            ->push('unavailable', 503)->push('redirect', 302)
            ->push('<html>proxy</html>', 200, $html)
            ->push('<title>Jupyter</title><input type="password">', 200, $html)]);
        $this->assertFalse(GpuContinuity::reachable($group, 'sample.salad.cloud.example'));
        $this->assertTrue(GpuContinuity::reachable(['networking' => ['port' => 11434]], 'sample.salad.cloud'));
        foreach ([false, false, false, true] as $expected) {
            $this->assertSame($expected, GpuContinuity::reachable($group, 'sample.salad.cloud'));
        }
        Http::assertSentCount(4);
    }

    public function test_memory_in_legacy_plan_name(): void
    {
        $plan = new CloudPlan();
        $plan->gpu_model = 'RTX 4050 Laptop (6 GB)';
        $this->assertSame(6144, GpuContinuity::memoryMb($plan));
        $plan->gpu_model = 'Unknown';
        $this->assertSame(0, GpuContinuity::memoryMb($plan));
    }
}
