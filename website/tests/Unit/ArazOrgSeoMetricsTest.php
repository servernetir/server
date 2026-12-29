<?php

namespace Tests\Unit;

use App\Services\ArazOrg\Evidence;
use Illuminate\Support\Facades\{Cache, DB, Http, Schema};
use Tests\TestCase;

final class ArazOrgSeoMetricsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['cache.default' => 'array', 'database.default' => 'araz_testing',
            'database.connections.araz_testing' => ['driver' => 'sqlite', 'database' => ':memory:']]);
        Schema::clearResolvedInstance('db.schema');
        Http::preventStrayRequests();
        DB::statement('CREATE TABLE posts (id INTEGER, status TEXT)');
        DB::statement('CREATE TABLE post_translations (post_id INTEGER, title TEXT, locale TEXT)');
    }

    private function metrics(array $prior, array $recent, int $age = 3): array
    {
        Cache::put('desk:search:weekly', [
            'end' => now('America/Los_Angeles')->subDays($age)->toDateString(),
            'periods' => [$prior, $recent],
        ]);
        return (new Evidence)->collect('seo')['metrics'];
    }

    public function test_more_clicks_can_coexist_with_lower_ctr_and_delta_uses_unrounded_rates(): void
    {
        $prior = ['clicks'=>3, 'impressions'=>277];
        $recent = ['clicks'=>20, 'impressions'=>3043];
        $data = $this->metrics($prior, $recent);
        $this->assertSame(17, $data['clicks_change']);
        $this->assertSame(1.08, $data['prior_7d_ctr_percent']);
        $this->assertSame(0.66, $data['recent_7d_ctr_percent']);
        $this->assertSame(-0.43, $data['ctr_change_percentage_points']);
        $reverse = $this->metrics($recent, $prior);
        $this->assertSame(-17, $reverse['clicks_change']);
        $this->assertSame(0.43, $reverse['ctr_change_percentage_points']);
    }

    public function test_equal_rates_and_late_but_valid_data_are_not_missing(): void
    {
        $data = $this->metrics(['clicks'=>1, 'impressions'=>50], ['clicks'=>3, 'impressions'=>150], 5);
        $this->assertSame(5, $data['window_end_days_ago']);
        $this->assertSame(2, $data['clicks_change']);
        $this->assertSame(2.0, $data['recent_7d_ctr_percent']);
        $this->assertSame(0.0, $data['ctr_change_percentage_points']);
    }

    public function test_zero_clicks_are_observed_while_missing_or_invalid_rates_remain_unknown(): void
    {
        $valid = ['clicks'=>0, 'impressions'=>55];
        $this->assertSame(0.0, $this->metrics($valid, $valid)['ctr_change_percentage_points']);
        foreach ([[], ['clicks'=>0, 'impressions'=>0], ['clicks'=>3, 'impressions'=>2],
            ['clicks'=>-1, 'impressions'=>10], ['clicks'=>1, 'impressions'=>'10']] as $invalid) {
            $data = $this->metrics($valid, $invalid);
            $this->assertSame(0.0, $data['prior_7d_ctr_percent']);
            $this->assertNull($data['recent_7d_ctr_percent']);
            $this->assertNull($data['ctr_change_percentage_points']);
        }
        $stale = $this->metrics($valid, $valid, 6);
        foreach (['prior_7d_ctr_percent', 'recent_7d_ctr_percent', 'ctr_change_percentage_points', 'clicks_change'] as $key) {
            $this->assertNull($stale[$key]);
        }
    }
}
