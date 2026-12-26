<?php

namespace Tests\Feature;

use App\Models\CloudPlan;
use App\Models\Setting;
use App\Services\Cloud\CloudCatalogSync;
use App\Services\Cloud\CloudCatalogRepricer;
use App\Services\Cloud\CloudManager;
use App\Services\Cloud\CloudProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\NavasanRates;
use Tests\TestCase;

class CloudCatalogRepricingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        NavasanRates::store(['USD' => 100000, 'EUR' => 100000, 'USDT' => 100000]);
        Setting::put('pricing_rate_override', '4000000');
        Setting::put('cloud_margin_pct', '50');
    }

    private function plan(string $provider, array $extra = []): CloudPlan
    {
        return CloudPlan::create($extra + [
            'provider' => $provider, 'provider_ref' => $provider.'-existing',
            'location_code' => 'de-falkenstein', 'public_name' => 'Existing plan',
            'slug' => $provider.'-existing', 'vcpu' => 1, 'ram_mb' => 1024, 'disk_gb' => 20,
            'cost_eur_cents' => 1000, 'cost_hour_eur_micro' => 14000,
            'setup_eur_cents' => 0, 'price_eur_cents' => 1500, 'price_irt' => 1500000,
            'is_active' => true, 'in_stock' => true, 'admin_disabled' => false,
        ]);
    }

    private function provider(string $provider, array $rows, bool $ok = true): void
    {
        $driver = \Mockery::mock(CloudProvider::class);
        $driver->shouldReceive('isConfigured')->once()->andReturnTrue();
        $driver->shouldReceive('fetchCatalog')->once()->andReturn(['ok' => $ok, 'plans' => $rows]);
        $this->mock(CloudManager::class)->shouldReceive('driver')->with($provider)->once()->andReturn($driver);
    }

    private function quote(CloudPlan $plan, array $extra = []): array
    {
        return $extra + ['provider_ref' => $plan->provider_ref, 'location_code' => $plan->location_code,
            'cost_eur_cents' => 2000, 'cost_hour_eur_micro' => 28000, 'setup_eur_cents' => 500];
    }

    public function test_native_costs_and_hourly_setup_prices_refresh_without_catalog_side_effects(): void
    {
        $plan = $this->plan('salad', ['in_stock' => false, 'admin_note' => 'Keep this note']);
        $this->provider('salad', [
            $this->quote($plan, ['in_stock' => true, 'name' => 'Changed', 'vcpu' => 1]),
            ['provider_ref' => 'new-ignored', 'location_code' => 'xx-new', 'cost_eur_cents' => 500],
        ]);

        $this->assertSame(1, app(CloudCatalogSync::class)->reprice());
        $fresh = $plan->fresh();
        $this->assertSame(2000, (int) $fresh->cost_eur_cents);
        $this->assertSame(28000, (int) $fresh->cost_hour_eur_micro);
        $this->assertSame(500, (int) $fresh->setup_eur_cents);
        $this->assertSame(3000000, (int) $fresh->price_irt);
        $this->assertSame(1000, (int) $fresh->previous_cost_eur_cents);
        $this->assertFalse($fresh->in_stock);
        $this->assertSame(1, (int) $fresh->vcpu);
        $this->assertSame('Existing plan', $fresh->public_name);
        $this->assertSame('Keep this note', $fresh->admin_note);
        $this->assertSame(1, CloudPlan::count());
        $this->assertDatabaseCount('cloud_images', 0);
        Http::assertNothingSent();
    }

    public function test_supplier_failure_preserves_its_prices_and_publishes_verified_eur_products(): void
    {
        $eur = $this->plan('hetzner');
        $usd = $this->plan('salad');
        $before = $usd->fresh()->getRawOriginal();
        $this->provider('salad', [], false);
        NavasanRates::store(['USD' => 110000, 'EUR' => 200000, 'USDT' => 150000]);

        $this->assertSame(1, app(CloudCatalogSync::class)->reprice());
        $this->assertSame(3000000, (int) $eur->fresh()->price_irt);
        $this->assertSame($before, $usd->fresh()->getRawOriginal());
        $snapshot = app(\App\Services\Cloud\CloudPricingSnapshot::class);
        $this->assertTrue($snapshot->current('hetzner'));
        $this->assertFalse($snapshot->current('salad'));
        $this->assertSame([$eur->id], CloudPlan::sellable()->pluck('id')->all());
    }

    public function test_vpstc_transport_failure_does_not_close_gpu_sales_and_recovery_removes_exclusion(): void
    {
        foreach (['vpstc_currency' => 'TRY', 'cloud_margin_pct_vpstc' => '20',
            'vpstc_supplier_tax_pct' => '20', 'pricing_fx_fee_pct_vpstc' => '5',
            'vpstc_fx_rate_toman' => '5000'] as $key => $value) { Setting::put($key, $value); }
        $gpu = $this->plan('salad', ['gpu_model' => 'RTX 3090']);
        $failed = $this->plan('vpstc');
        $before = $failed->fresh()->getRawOriginal();
        $salad = \Mockery::mock(CloudProvider::class);
        $salad->shouldReceive('isConfigured')->twice()->andReturnTrue();
        $salad->shouldReceive('fetchCatalog')->twice()->andReturn(['ok' => true, 'plans' => [$this->quote($gpu)]]);
        $vpstc = \Mockery::mock(CloudProvider::class);
        $vpstc->shouldReceive('isConfigured')->twice()->andReturnTrue();
        $vpstc->shouldReceive('fetchCatalog')->once()->andThrow(new \RuntimeException('private upstream text'));
        $vpstc->shouldReceive('fetchCatalog')->once()->andReturn(['ok' => true, 'plans' => [$this->quote($failed)]]);
        $manager = $this->mock(CloudManager::class);
        $manager->shouldReceive('driver')->with('salad')->twice()->andReturn($salad);
        $manager->shouldReceive('driver')->with('vpstc')->twice()->andReturn($vpstc);
        NavasanRates::store(['USD' => 110000, 'EUR' => 200000, 'USDT' => 150000]);

        app(CloudCatalogSync::class)->reprice();
        $snapshot = app(\App\Services\Cloud\CloudPricingSnapshot::class);
        $this->assertTrue($snapshot->current('salad'));
        $this->assertContains('vpstc', $snapshot->excludedProviders());
        $this->assertSame($before, $failed->fresh()->getRawOriginal());
        $this->assertTrue(CloudPlan::sellable()->whereKey($gpu->id)->exists());
        app(CloudCatalogSync::class)->reprice();
        $this->assertSame(2000, (int) $failed->fresh()->cost_eur_cents);
        $this->assertTrue($snapshot->current('vpstc'));
        $this->assertNotContains('vpstc', $snapshot->excludedProviders());
        Http::assertNothingSent();
    }

    public function test_missing_existing_native_plan_is_not_repriced_using_stale_euro_cost(): void
    {
        $plan = $this->plan('salad');
        $this->provider('salad', []);

        app(CloudCatalogSync::class)->reprice();
        $this->assertTrue(app(\App\Services\Cloud\CloudPricingSnapshot::class)->current('salad'));
        $this->assertSame([$plan->id], \App\Services\Cloud\CloudPricingSnapshot::excludedPlanIds());
        $this->assertSame(1500000, (int) $plan->fresh()->price_irt);
    }

    public function test_missing_hourly_cost_preserves_the_previous_batch(): void
    {
        $plan = $this->plan('salad');
        $this->provider('salad', [$this->quote($plan, ['cost_hour_eur_micro' => null])]);

        app(CloudCatalogSync::class)->reprice();
        $this->assertTrue(app(\App\Services\Cloud\CloudPricingSnapshot::class)->current('salad'));
        $this->assertSame([$plan->id], \App\Services\Cloud\CloudPricingSnapshot::excludedPlanIds());
        $this->assertSame(14000, (int) $plan->fresh()->cost_hour_eur_micro);
    }

    public function test_invalid_second_quote_quarantines_only_that_product_and_keeps_verified_supplier_quotes(): void
    {
        $peer = $this->plan('hetzner');
        $one = $this->plan('salad');
        $two = $this->plan('salad', ['provider_ref' => 'another', 'slug' => 'another']);
        $before = [$one->fresh()->getRawOriginal(), $two->fresh()->getRawOriginal()];
        $this->provider('salad', [$this->quote($one), $this->quote($two, ['cost_eur_cents' => -1])]);
        NavasanRates::store(['USD' => 110000, 'EUR' => 200000, 'USDT' => 150000]);
        app(CloudCatalogSync::class)->reprice();
        $this->assertSame(2000, (int) $one->fresh()->cost_eur_cents);
        $this->assertSame($before[1], $two->fresh()->getRawOriginal());
        $this->assertSame(3000000, (int) $peer->fresh()->price_irt);
        $snapshot = app(\App\Services\Cloud\CloudPricingSnapshot::class);
        $this->assertTrue($snapshot->current('hetzner'));
        $this->assertTrue($snapshot->current('salad'));
        $this->assertSame([$two->id], \App\Services\Cloud\CloudPricingSnapshot::excludedPlanIds());
        Http::assertNothingSent();
    }

    public function test_disabled_provider_is_not_read_or_repriced(): void
    {
        $plan = $this->plan('salad');
        Setting::put('cloud_disabled_providers', 'salad');
        $this->mock(CloudManager::class)->shouldNotReceive('driver');

        $this->assertSame(0, app(CloudCatalogSync::class)->reprice());
        $this->assertSame(1500000, (int) $plan->fresh()->price_irt);
    }

    public function test_failed_reads_preserve_last_verified_offer_and_retry_without_extending_the_clock(): void
    {
        $this->travelTo(now()->startOfSecond());
        $plan = $this->plan('salad');
        $driver = \Mockery::mock(CloudProvider::class);
        $driver->shouldReceive('isConfigured')->andReturnTrue();
        $ok = ['ok' => true, 'plans' => [$this->quote($plan)]];
        $driver->shouldReceive('fetchCatalog')->andReturn($ok,
            ['ok' => false, 'reason' => 'connection_failed'], ['ok' => false, 'reason' => 'rate_limited'], $ok);
        $manager = $this->mock(CloudManager::class);
        $manager->shouldReceive('driver')->with('salad')->andReturn($driver);
        $manager->shouldReceive('configured')->andReturn(['salad' => $driver]);
        $repricer = app(CloudCatalogRepricer::class);
        $snapshot = app(\App\Services\Cloud\CloudPricingSnapshot::class);
        $repricer->run();
        $before = $plan->fresh()->getRawOriginal();
        $repricer->run();
        $this->assertTrue($snapshot->current('salad'));
        $this->assertSame(['salad'], $snapshot::pendingReads());
        $this->assertTrue(CloudPlan::sellable()->whereKey($plan->id)->exists());
        $this->assertSame($before, $plan->fresh()->getRawOriginal());
        $this->mock(CloudCatalogSync::class)->shouldReceive('sync')->with('salad', true)->once()
            ->andReturn(['providers' => ['salad' => ['ok' => false]]]);
        $this->artisan('cloud:recover-sales')->assertSuccessful();
        $this->travel(23)->hours();
        NavasanRates::store(['USD' => 100000, 'EUR' => 100000, 'USDT' => 100000]);
        $repricer->run();
        $this->assertTrue($snapshot->current('salad'));
        $this->travel(1)->hour();
        $this->assertFalse($snapshot->current('salad'));
        $this->assertFalse(CloudPlan::sellable()->whereKey($plan->id)->exists());
        $repricer->run();
        $this->assertTrue($snapshot->current('salad'));
        $this->assertSame([], $snapshot::pendingReads());
    }

    public function test_hard_failure_and_quarantine_override_the_clock_and_failed_reads_cannot_reopen_them(): void
    {
        $plan = $this->plan('salad');
        $snapshot = app(\App\Services\Cloud\CloudPricingSnapshot::class);
        $snapshot->excludeProvider('salad', 'connection_failed');
        $this->assertFalse($snapshot->current('salad'));
        $snapshot->publish($snapshot->rates());
        $snapshot->excludeProvider('salad', 'connection_failed');
        $snapshot->excludePlans([$plan->id]);
        $this->assertTrue($snapshot->current('salad'));
        $this->assertFalse(CloudPlan::sellable()->exists());
        $snapshot->excludeProvider('salad', 'access_denied');
        $this->assertFalse($snapshot->current('salad'));
        $snapshot->excludeProvider('salad', 'connection_failed');
        $this->assertFalse($snapshot->current('salad'));
        $this->assertSame([], $snapshot::pendingReads());
    }

    public function test_vps_tc_keeps_only_matching_verified_inputs_and_peer_refresh_does_not_erase_its_clock(): void
    {
        foreach (['vpstc_currency' => 'TRY', 'cloud_margin_pct_vpstc' => '20',
            'vpstc_supplier_tax_pct' => '20', 'pricing_fx_fee_pct_vpstc' => '5',
            'vpstc_fx_rate_toman' => '5000'] as $key => $value) { Setting::put($key, $value); }
        $snapshot = app(\App\Services\Cloud\CloudPricingSnapshot::class);
        $inputs = ['vpstc' => app(\App\Services\Cloud\VpsTcPricing::class)->fingerprint()];
        $snapshot->publish($snapshot->rates(), [], $inputs);
        $snapshot->publish($snapshot->rates(), ['vpstc'], [], [], [], ['vpstc' => 'connection_failed']);
        $this->assertTrue($snapshot->current('vpstc'));
        $this->assertNotContains('vpstc', $snapshot->excludedProviders());
        $this->travel(2)->hours();
        $snapshot->publish($snapshot->rates(), [], $inputs, [], [], ['salad' => true]);
        $this->assertSame(['vpstc'], $snapshot::pendingReads());
        Setting::put('vpstc_supplier_tax_pct', '21');
        $this->assertFalse($snapshot->current('vpstc'));
        $this->assertContains('vpstc', $snapshot->excludedProviders());
    }

    public function test_preview_validates_and_counts_changes_without_writing_products(): void
    {
        $plan = $this->plan('salad');
        $before = $plan->fresh()->getRawOriginal();
        $this->provider('salad', [$this->quote($plan)]);

        $this->assertSame(1, app(CloudCatalogRepricer::class)->run(false));
        $this->assertSame($before, $plan->fresh()->getRawOriginal());
    }

    public function test_rate_change_during_supplier_read_rejects_the_product_batch(): void
    {
        $plan = $this->plan('salad');
        $driver = \Mockery::mock(CloudProvider::class);
        $driver->shouldReceive('isConfigured')->once()->andReturnTrue();
        $driver->shouldReceive('fetchCatalog')->once()->andReturnUsing(function () use ($plan) {
            NavasanRates::store(['USD' => 95000, 'EUR' => 100000, 'USDT' => 100000]);
            return ['ok' => true, 'plans' => [$this->quote($plan)]];
        });
        $this->mock(CloudManager::class)->shouldReceive('driver')->with('salad')->once()->andReturn($driver);

        try {
            app(CloudCatalogSync::class)->reprice();
            $this->fail('Concurrent FX change must reject the product batch.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('Exchange rates changed', $e->getMessage());
        }
        $this->assertSame(1500000, (int) $plan->fresh()->price_irt);
    }

    public function test_concurrent_catalog_change_is_preserved_and_the_batch_rejected(): void
    {
        $plan = $this->plan('salad');
        $driver = \Mockery::mock(CloudProvider::class);
        $driver->shouldReceive('isConfigured')->once()->andReturnTrue();
        $driver->shouldReceive('fetchCatalog')->once()->andReturnUsing(function () use ($plan) {
            $plan->update(['admin_note' => 'Concurrent change']);
            return ['ok' => true, 'plans' => [$this->quote($plan)]];
        });
        $this->mock(CloudManager::class)->shouldReceive('driver')->with('salad')->once()->andReturn($driver);

        try {
            app(CloudCatalogSync::class)->reprice();
            $this->fail('Concurrent change must reject the batch.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('Catalog changed', $e->getMessage());
        }
        $this->assertSame('Concurrent change', $plan->fresh()->admin_note);
        $this->assertSame(1500000, (int) $plan->fresh()->price_irt);
    }

    public static function pricingSettings(): array
    {
        return array_map(fn (string $key) => [$key], [
            'cloud_margin_pct', 'cloud_margin_pct_salad', 'pricing_fx_fee_pct',
            'pricing_fx_fee_pct_lightnode', 'salad_vcpu_usd_hour', 'lightnode_manifest',
        ]);
    }

    #[DataProvider('pricingSettings')]
    public function test_other_request_pricing_edit_rejects_batch_despite_stale_settings_memo(string $key): void
    {
        $eur = $this->plan('hetzner');
        $native = $this->plan('salad');
        Setting::put($key, '100000');
        Setting::cached();
        $driver = \Mockery::mock(CloudProvider::class);
        $driver->shouldReceive('isConfigured')->once()->andReturnTrue();
        $driver->shouldReceive('fetchCatalog')->once()->andReturnUsing(function () use ($native, $key) {
            // Another PHP request does not clear this process's Setting memo.
            DB::table('settings')->where('key', $key)->update(['value' => '200000']);
            $this->assertSame('100000', Setting::get($key));
            return ['ok' => true, 'plans' => [$this->quote($native)]];
        });
        $this->mock(CloudManager::class)->shouldReceive('driver')->with('salad')->once()->andReturn($driver);

        try {
            app(CloudCatalogSync::class)->reprice();
            $this->fail('Concurrent pricing setting change must reject the batch.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('Pricing settings changed', $e->getMessage());
        }
        $this->assertSame(1500000, (int) $eur->fresh()->price_irt);
        $this->assertSame(1500000, (int) $native->fresh()->price_irt);
        $this->assertSame(1000, (int) $native->fresh()->cost_eur_cents);
        $this->assertSame('200000', DB::table('settings')->where('key', $key)->value('value'));
    }

    public function test_pricing_change_during_apply_rolls_back_product_writes(): void
    {
        $plan = $this->plan('salad');
        $this->provider('salad', [$this->quote($plan)]);
        CloudPlan::saved(function () {
            DB::table('settings')->where('key', 'cloud_margin_pct')->update(['value' => '60']);
        });

        try {
            app(CloudCatalogSync::class)->reprice();
            $this->fail('Pricing changes before commit must roll back the batch.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('Pricing settings changed', $e->getMessage());
        }
        $this->assertSame(1500000, (int) $plan->fresh()->price_irt);
        $this->assertSame(1000, (int) $plan->fresh()->cost_eur_cents);
    }

    public function test_unrelated_settings_change_does_not_block_repricing(): void
    {
        $plan = $this->plan('salad');
        $driver = \Mockery::mock(CloudProvider::class);
        $driver->shouldReceive('isConfigured')->once()->andReturnTrue();
        $driver->shouldReceive('fetchCatalog')->once()->andReturnUsing(function () use ($plan) {
            DB::table('settings')->insert(['key' => 'support_phone', 'value' => '123']);
            return ['ok' => true, 'plans' => [$this->quote($plan)]];
        });
        $this->mock(CloudManager::class)->shouldReceive('driver')->with('salad')->once()->andReturn($driver);

        $this->assertSame(1, app(CloudCatalogSync::class)->reprice());
        $this->assertSame(3000000, (int) $plan->fresh()->price_irt);
    }

    public function test_stale_pricing_memo_at_start_rejects_before_supplier_reads(): void
    {
        $plan = $this->plan('salad');
        Setting::cached();
        DB::table('settings')->where('key', 'cloud_margin_pct')->update(['value' => '60']);
        $this->mock(CloudManager::class)->shouldNotReceive('driver');

        try {
            app(CloudCatalogSync::class)->reprice();
            $this->fail('A stale memo must not price against the new settings snapshot.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('Pricing settings changed before', $e->getMessage());
        }
        $this->assertSame(1500000, (int) $plan->fresh()->price_irt);
        $this->assertSame('60', DB::table('settings')->where('key', 'cloud_margin_pct')->value('value'));
    }
    public function test_prepared_repricing_does_not_write_until_the_transactional_apply_runs(): void
    {
        $plan = $this->plan('salad');
        $before = $plan->fresh()->getRawOriginal();
        $snapshotBefore = Setting::get(\App\Services\Cloud\CloudPricingSnapshot::KEY);
        $this->provider('salad', [$this->quote($plan)]);

        $apply = app(CloudCatalogRepricer::class)->prepare();

        $this->assertInstanceOf(\Closure::class, $apply);
        $this->assertSame($before, $plan->fresh()->getRawOriginal());
        $this->assertSame($snapshotBefore, Setting::get(\App\Services\Cloud\CloudPricingSnapshot::KEY));
        $this->assertSame(1, DB::transaction($apply));
        $this->assertSame(2000, (int) $plan->fresh()->cost_eur_cents);
        $this->assertSame(3000000, (int) $plan->fresh()->price_irt);
        $this->assertTrue(app(\App\Services\Cloud\CloudPricingSnapshot::class)->current('salad'));
        Http::assertNothingSent();
    }

    public function test_prepared_repricing_rejects_a_new_eligible_catalog_identity(): void
    {
        $plan = $this->plan('salad');
        $before = $plan->fresh()->getRawOriginal();
        $snapshotBefore = Setting::get(\App\Services\Cloud\CloudPricingSnapshot::KEY);
        $this->provider('salad', [$this->quote($plan)]);
        $apply = app(CloudCatalogRepricer::class)->prepare();
        $added = $this->plan('hetzner', ['provider_ref' => 'concurrently-added', 'slug' => 'concurrently-added']);
        $addedBefore = $added->fresh()->getRawOriginal();

        try {
            DB::transaction($apply);
            $this->fail('A new eligible row must invalidate the prepared identity set.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('Catalog identities changed', $e->getMessage());
        }

        $this->assertSame($before, $plan->fresh()->getRawOriginal());
        $this->assertSame($addedBefore, $added->fresh()->getRawOriginal());
        $this->assertSame($snapshotBefore, Setting::get(\App\Services\Cloud\CloudPricingSnapshot::KEY));
        $this->assertSame(2, CloudPlan::count());
        Http::assertNothingSent();
    }

    public function test_prepared_repricing_preserves_a_concurrent_administrator_note(): void
    {
        $plan = $this->plan('salad');
        $snapshotBefore = Setting::get(\App\Services\Cloud\CloudPricingSnapshot::KEY);
        $this->provider('salad', [$this->quote($plan)]);
        $apply = app(CloudCatalogRepricer::class)->prepare();
        DB::table('cloud_plans')->where('id', $plan->id)->update(['admin_note' => 'Concurrent administrator review']);
        $concurrent = $plan->fresh()->getRawOriginal();

        try {
            DB::transaction($apply);
            $this->fail('A concurrent row edit must reject the prepared batch.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('Catalog changed', $e->getMessage());
        }

        $this->assertSame($concurrent, $plan->fresh()->getRawOriginal());
        $this->assertSame('Concurrent administrator review', $plan->fresh()->admin_note);
        $this->assertSame(1500000, (int) $plan->fresh()->price_irt);
        $this->assertSame(1000, (int) $plan->fresh()->cost_eur_cents);
        $this->assertSame($snapshotBefore, Setting::get(\App\Services\Cloud\CloudPricingSnapshot::KEY));
        Http::assertNothingSent();
    }

    public function test_prepared_batch_releases_the_original_hydrated_catalogue_before_apply(): void
    {
        $plan = $this->plan('salad');
        $this->provider('salad', [$this->quote($plan)]);
        $hydrated = [];
        CloudPlan::retrieved(static function (CloudPlan $row) use (&$hydrated): void {
            $hydrated[] = \WeakReference::create($row);
        });

        $apply = app(CloudCatalogRepricer::class)->prepare();
        gc_collect_cycles();

        // A prepared batch needs row identities and exact comparison tokens,
        // not strong references to the original hydrated catalogue.
        $this->assertNotEmpty($hydrated);
        foreach ($hydrated as $reference) {
            $this->assertNull($reference->get(), 'Preparation retained a hydrated catalogue row.');
        }
        $this->assertSame(1, DB::transaction($apply));
        $this->assertSame(2000, (int) $plan->fresh()->cost_eur_cents);
        Http::assertNothingSent();
    }

    public function test_prepared_fingerprint_detects_a_change_outside_the_price_columns(): void
    {
        $plan = $this->plan('salad');
        $snapshotBefore = Setting::get(\App\Services\Cloud\CloudPricingSnapshot::KEY);
        $this->provider('salad', [$this->quote($plan)]);
        $apply = app(CloudCatalogRepricer::class)->prepare();
        DB::table('cloud_plans')->where('id', $plan->id)->update(['public_name' => 'Concurrent display correction']);
        $concurrent = $plan->fresh()->getRawOriginal();

        try {
            DB::transaction($apply);
            $this->fail('An unrelated raw-column edit must invalidate the prepared batch.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('Catalog changed', $e->getMessage());
        }

        $this->assertSame($concurrent, $plan->fresh()->getRawOriginal());
        $this->assertSame($snapshotBefore, Setting::get(\App\Services\Cloud\CloudPricingSnapshot::KEY));
        Http::assertNothingSent();
    }

}
