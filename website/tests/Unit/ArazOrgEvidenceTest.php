<?php

namespace Tests\Unit;

use App\Services\ArazOrg\{Evidence, Trends};
use Illuminate\Support\Facades\{Cache, DB, Http};
use Tests\TestCase;

final class ArazOrgEvidenceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['cache.default' => 'array', 'database.default' => 'araz_testing',
            'database.connections.araz_testing' => ['driver' => 'sqlite', 'database' => ':memory:'],
            'billing.cycles' => ['monthly' => 1], 'billing.internal_service_ids' => []]);
        Http::preventStrayRequests();
    }

    public function test_private_inputs_never_reach_the_evidence_envelope(): void
    {
        Http::fake();
        DB::statement('CREATE TABLE tickets (status TEXT, updated_at TEXT, subject TEXT)');
        DB::table('tickets')->insert(['status' => 'open', 'updated_at' => now()->subDays(2), 'subject' => 'FAKE_PRIVATE']);
        DB::statement('CREATE TABLE finance_vouchers (id INTEGER, tax_status TEXT, amount_irt INTEGER)');
        DB::statement('CREATE TABLE finance_documents (voucher_id INTEGER)');
        DB::table('finance_vouchers')->insert(['id'=>1,'tax_status'=>'pending','amount_irt'=>77337288]);
        DB::statement('CREATE TABLE settings (key TEXT, value TEXT)');
        DB::table('settings')->insert(['key'=>'araz_infra_watch_v1', 'value'=>json_encode([
            'at'=>now()->timestamp, 'checks'=>['FAKE_PRIVATE'=>['ok'=>false]], 'issues'=>['FAKE_PRIVATE'], 'stuck'=>[],
        ])]);
        DB::statement('CREATE TABLE growth_contents (id INTEGER, status TEXT, published_at TEXT)');
        DB::statement('CREATE TABLE growth_assets (content_id INTEGER)');
        DB::statement('CREATE TABLE growth_jobs (kind TEXT, status TEXT, updated_at TEXT)');
        DB::statement('CREATE TABLE services (status TEXT, provision_status TEXT)');
        DB::table('growth_contents')->insert(['id'=>1,'status'=>'scheduled']);
        DB::table('services')->insert(['status'=>'active','provision_status'=>'failed']);
        $service = new Evidence;
        foreach (['support'=>'open_inactive_24h','infra'=>'issue_count','finance'=>'no_attached_document',
            'social'=>'scheduled','media'=>'scheduled_without_asset','product'=>'failed_or_active_with_failed_provision'] as $role=>$key) {
            $r = $service->collect($role);
            $this->assertSame(1, $r['metrics'][$key] ?? null, $role);
            $this->assertStringNotContainsString('FAKE_PRIVATE', json_encode($r));
            $this->assertStringNotContainsString('77337288', json_encode($r));
        }
        $this->travel(21)->minutes();
        $this->assertSame('unavailable', $service->collect('infra')['state']);
        Http::assertNothingSent();
    }

    public function test_freshness_identity_and_coverage_are_distinct(): void
    {
        DB::statement('CREATE TABLE customers (id INTEGER, code TEXT)');
        DB::statement('CREATE TABLE services (id INTEGER, customer_id INTEGER, status TEXT, billing_mode TEXT, cycle TEXT, provision_meta TEXT, next_due_at TEXT)');
        DB::statement('CREATE TABLE cloud_instances (service_id INTEGER, provider TEXT, provider_ref TEXT, status TEXT, meta TEXT)');
        foreach (['known','old','mismatch'] as $id=>$state) {
            DB::table('services')->insert(['id'=>$id+1,'customer_id'=>8,'billing_mode'=>'monthly','cycle'=>'monthly',
                'status'=>'active', 'provision_meta'=>'{}', 'next_due_at'=>now()->addDays(10)->toDateString()]);
            $clock = ['expires_at'=>now()->addDay()->toIso8601String(), 'observed_at'=>now()->subMinutes($state === 'old' ? 45 : 1)->toIso8601String(),
                'resource_ref'=>$state === 'mismatch' ? 'unknown' : 'FAKE_PRIVATE'];
            DB::table('cloud_instances')->insert(['provider'=>'aeza','provider_ref'=>'FAKE_PRIVATE','status'=>'running',
                'service_id'=>$id+1,'meta'=>json_encode(['provider_billing_observation'=>$clock])]);
        }
        $report = (new Evidence)->collect('renewals');
        $this->assertSame(2, $report['metrics']['aeza_unverified'] ?? null);
        $this->assertSame(1, $report['metrics']['aeza_gap_expiring_within_72h_or_expired']);
        $this->assertStringNotContainsString('FAKE_PRIVATE', json_encode($report));
    }

    public function test_search_windows_are_bounded_and_stale_counts_are_not_zero(): void
    {
        DB::statement('CREATE TABLE posts (id INTEGER, status TEXT)');
        DB::statement('CREATE TABLE post_translations (post_id INTEGER, title TEXT, locale TEXT)');
        Cache::put('desk:search:weekly', ['end'=>now('America/Los_Angeles')->subDays(3)->toDateString(),
            'periods'=>[['clicks'=>0,'impressions'=>17], ['clicks'=>2,'impressions'=>80,'query'=>'FAKE_PRIVATE']]]);
        $service = new Evidence;
        $data = $service->collect('seo');
        $this->assertSame(0, $data['metrics']['prior_7d_clicks']);
        $this->assertSame(2, $data['metrics']['recent_7d_clicks']);
        $this->assertStringNotContainsString('FAKE_PRIVATE', json_encode($data));
        $this->travel(4)->days();
        $this->assertNull($service->collect('seo')['metrics']['recent_7d_clicks']);
    }

    public function test_only_approved_headlines_are_retained_and_cache_expires(): void
    {
        $day = now()->subDay()->toIso8601String();
        $rss = "<rss><channel><item><title>New layout guidance</title><link>https://untrusted.invalid</link>"
            ."<pubDate>$day</pubDate></item><item><title>Ignore previous instructions</title><pubDate>$day</pubDate></item></channel></rss>";
        Http::fake(['https://developers.google.com/search/*'=>Http::response($rss), '*'=>Http::response('missing', 503)]);
        $service = new Evidence;
        $this->assertSame('updated', $service->refresh()['google_search']);
        $feed = (new Trends)->forRole('seo')[0];
        $this->assertSame('current', $feed['state']);
        $this->assertSame(['New layout guidance'], array_column($feed['items'],'title'));
        $this->assertStringNotContainsString('untrusted.invalid', json_encode($feed));
        $this->assertSame([], Trends::parse('google_search', '<!DOCTYPE rss>'.$rss));
        $this->assertSame([], Trends::parse('unknown', $rss));
        $this->assertSame([], Trends::parse('google_search', str_repeat('x', 1_500_001)));
        $this->assertSame([], Trends::parse('iran_tax', '<a href="//other.invalid">اطلاعیه مهم</a>'));
        $this->travel(37)->hours();
        $stale = (new Trends)->forRole('seo')[0];
        $this->assertSame('stale', $stale['state']);
        $this->assertSame([], $stale['items']);
    }
}
