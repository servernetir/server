<?php

namespace Tests\Feature;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class HetznerCatalogScheduleTest extends TestCase
{
    /**
     * Each Hetzner storage tariff book expires after a day and closes sales when stale,
     * so every catalog command that writes one must be refreshed by the scheduler.
     */
    public function test_every_hetzner_storage_catalog_is_refreshed_by_the_scheduler(): void
    {
        foreach (['hetzner:storage-catalog', 'hetzner:object-catalog', 'hetzner:volume-catalog'] as $command) {
            $this->assertArrayHasKey($command, Artisan::all());
            $events = collect(app(Schedule::class)->events())
                ->filter(fn ($e) => preg_match('/(?:^|\s)'.preg_quote($command, '/').' --sync(?:\s|$)/', (string) $e->command));
            $this->assertCount(1, $events, $command.' --sync must be scheduled exactly once');
            $event = $events->first();
            $this->assertSame('0 */6 * * *', $event->expression);
            $this->assertTrue($event->withoutOverlapping);
        }
    }
}
