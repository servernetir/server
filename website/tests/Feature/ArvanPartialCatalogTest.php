<?php

namespace Tests\Feature;

use App\Models\CloudPlan;
use App\Models\Setting;
use App\Services\Cloud\CloudCatalogRepricer;
use App\Services\Cloud\CloudCatalogSync;
use App\Services\Cloud\CloudPricingSnapshot;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\NavasanRates;
use Tests\TestCase;

class ArvanPartialCatalogTest extends TestCase
{
    use RefreshDatabase;

    private const HEALTHY = 'ir-thr-si1';

    private const UNKNOWN = 'ir-thr-ba1';

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        Setting::putSecret('arvan_api_token', 'Apikey fixture');
        Setting::put('cloud_margin_pct', '50');
        NavasanRates::store(['USD' => 100000, 'EUR' => 100000, 'USDT' => 100000]);
        app(CloudPricingSnapshot::class)->publish([100000, 100000, 100000]);
    }

    private function plan(string $ref, array $over = []): CloudPlan
    {
        return CloudPlan::create($over + [
            'provider' => 'arvan', 'provider_ref' => $ref,
            'provider_location' => self::HEALTHY, 'location_code' => 'ir-tehran',
            'slug' => 'fixture-'.$ref, 'public_name' => 'Existing plan',
            'vcpu' => 2, 'ram_mb' => 2048, 'disk_gb' => 20, 'cpu_kind' => 'shared',
            'cost_eur_cents' => 500, 'price_eur_cents' => 750, 'price_irt' => 750000,
            'is_active' => true, 'in_stock' => true, 'admin_disabled' => false,
        ]);
    }

    private static function supplierSize(string $ref = 'healthy'): array
    {
        return ['id' => $ref, 'cpu_count' => 2, 'memory_in_bytes' => 2147483648,
            'disk_in_bytes' => 21474836480, 'cpu_share' => 'shared',
            'price_per_month' => 10000000, 'price_per_hour' => 10000];
    }

    private function fakeRegions(mixed $unknownBody, int $unknownStatus = 200, string $unknownCity = 'Shiraz',
        array $healthySizes = [], bool $healthyFailed = false, bool $imageFailed = false): void
    {
        Http::swap(new Factory);
        Http::preventStrayRequests();
        Http::fake(function ($request) use ($unknownBody, $unknownStatus, $unknownCity, $healthySizes, $healthyFailed, $imageFailed) {
            $this->assertSame('GET', $request->method());
            $path = parse_url($request->url(), PHP_URL_PATH);
            if (str_ends_with($path, '/regions')) {
                return Http::response(['data' => [
                    ['code' => self::HEALTHY, 'country' => 'IR', 'dc' => 'Tehran', 'create' => true],
                    ['code' => self::UNKNOWN, 'country' => 'IR', 'dc' => $unknownCity, 'create' => true],
                ]]);
            }
            if (str_ends_with($path, '/'.self::UNKNOWN.'/sizes')) {
                return Http::response($unknownBody, $unknownStatus);
            }
            if (str_ends_with($path, '/'.self::HEALTHY.'/sizes')) {
                return $healthyFailed ? Http::response(['message' => 'Fixture failure'], 503)
                    : Http::response(['data' => $healthySizes !== [] ? $healthySizes : [self::supplierSize()]]);
            }
            if (str_contains($path, '/images')) {
                if ($imageFailed && str_contains($path, '/'.self::UNKNOWN.'/')) {
                    return Http::response(['message' => 'Fixture failure'], 503);
                }
                return Http::response(['data' => []]);
            }
            throw new \RuntimeException('Unexpected fixture request');
        });
    }

    private function unknownRegionPlan(string $ref = 'unknown', array $over = []): CloudPlan
    {
        return $this->plan($ref, $over + ['provider_location' => self::UNKNOWN, 'location_code' => 'ir-shiraz']);
    }

    public static function badSizeLists(): array
    {
        return [
            '503' => [['message' => 'Fixture failure'], 503],
            'empty list' => [['data' => []], 200],
            'empty object' => [['data' => (object) []], 200],
            'missing wrapper' => [[self::supplierSize()], 200],
            'non-json' => ['<html>Unavailable</html>', 200],
            'missing identity' => [['data' => [['cpu_count' => 2]]], 200],
            'duplicate identity' => [['data' => [self::supplierSize(), self::supplierSize()]], 200],
        ];
    }

    #[DataProvider('badSizeLists')]
    public function test_full_sync_preserves_unknown_region_rows_and_quarantines_only_their_prices(mixed $body, int $status): void
    {
        $healthy = $this->plan('healthy');
        $unknown = $this->unknownRegionPlan();
        $manual = $this->unknownRegionPlan('manual', ['admin_disabled' => true, 'admin_note' => 'Manual hold']);
        $retired = $this->plan('absent-in-verified-region');
        $other = $this->plan('peer', ['provider' => 'hetzner']);
        $before = $unknown->fresh()->getRawOriginal();
        $manualBefore = $manual->fresh()->getRawOriginal();
        $otherBefore = $other->fresh()->getRawOriginal();

        $this->fakeRegions($body, $status);
        $result = app(CloudCatalogSync::class)->sync('arvan');

        $this->assertTrue($result['ok']);
        $this->assertSame(1, $result['providers']['arvan']['plans']);
        $this->assertSame($before, $unknown->fresh()->getRawOriginal());
        $this->assertSame($manualBefore, $manual->fresh()->getRawOriginal());
        $this->assertSame($otherBefore, $other->fresh()->getRawOriginal());
        $this->assertFalse($retired->fresh()->is_active);
        $this->assertSame(1000, (int) $healthy->fresh()->cost_eur_cents);
        $this->assertEqualsCanonicalizing([$unknown->id, $manual->id], CloudPricingSnapshot::excludedPlanIds());
        $this->assertTrue(app(CloudPricingSnapshot::class)->current('arvan'));
        $this->assertEqualsCanonicalizing([$healthy->id, $other->id], CloudPlan::sellable()->pluck('id')->all());
        $this->assertDatabaseCount('services', 0);
    }

    public function test_reprice_isolates_unknown_region_and_recovers_after_exact_quote(): void
    {
        $healthy = $this->plan('healthy');
        $unknown = $this->unknownRegionPlan();
        $retired = $this->plan('absent-in-verified-region');
        $other = $this->plan('peer', ['provider' => 'hetzner']);
        $manual = $this->unknownRegionPlan('manual', ['admin_disabled' => true, 'admin_note' => 'Manual hold']);
        $before = $unknown->fresh()->getRawOriginal();

        $this->fakeRegions(['data' => []]);
        app(CloudCatalogRepricer::class)->run();

        $this->assertSame($before, $unknown->fresh()->getRawOriginal());
        $this->assertEqualsCanonicalizing([$unknown->id], CloudPricingSnapshot::excludedPlanIds());
        $this->assertSame(1000, (int) $healthy->fresh()->cost_eur_cents);
        $this->assertTrue($retired->fresh()->is_active);
        $this->assertFalse($retired->fresh()->in_stock);
        $this->assertTrue(app(CloudPricingSnapshot::class)->current('arvan'));
        $this->assertEqualsCanonicalizing([$healthy->id, $other->id], CloudPlan::sellable()->pluck('id')->all());

        $peerBefore = $other->fresh()->getRawOriginal();
        $this->fakeRegions(['data' => [self::supplierSize('unknown'), self::supplierSize('manual')]]);
        app(CloudCatalogRepricer::class)->runForProvider('arvan');

        $this->assertSame([], CloudPricingSnapshot::excludedPlanIds());
        $this->assertSame(1000, (int) $unknown->fresh()->cost_eur_cents);
        $this->assertSame($peerBefore, $other->fresh()->getRawOriginal());
        $this->assertTrue($manual->fresh()->admin_disabled);
        $this->assertSame('Manual hold', $manual->fresh()->admin_note);
        $this->assertEqualsCanonicalizing([$healthy->id, $unknown->id, $other->id], CloudPlan::sellable()->pluck('id')->all());
    }

    public function test_same_city_peer_does_not_overwrite_unknown_provider_region(): void
    {
        $ambiguous = $this->unknownRegionPlan('shared', ['location_code' => 'ir-tehran']);
        $healthy = $this->plan('healthy');
        $before = $ambiguous->fresh()->getRawOriginal();

        $this->fakeRegions(['data' => []], unknownCity: 'Tehran', healthySizes: [self::supplierSize('shared'), self::supplierSize()]);
        $result = app(CloudCatalogSync::class)->sync('arvan');

        $this->assertTrue($result['ok']);
        $this->assertSame($before, $ambiguous->fresh()->getRawOriginal());
        $this->assertSame([$ambiguous->id], CloudPricingSnapshot::excludedPlanIds());
        $this->assertSame([$healthy->id], CloudPlan::sellable()->pluck('id')->all());
    }

    public function test_partial_sync_with_no_valid_peer_products_does_not_leave_stale_offers(): void
    {
        $healthy = $this->plan('healthy');
        $unknown = $this->unknownRegionPlan();
        $before = [$healthy->fresh()->getRawOriginal(), $unknown->fresh()->getRawOriginal()];

        $this->fakeRegions(['data' => []], healthySizes: [['id' => 'healthy', 'price_per_month' => 0]]);
        $result = app(CloudCatalogSync::class)->sync('arvan');

        $this->assertTrue($result['ok']);
        $this->assertSame(0, $result['providers']['arvan']['plans']);
        $this->assertSame($before, [$healthy->fresh()->getRawOriginal(), $unknown->fresh()->getRawOriginal()]);
        $this->assertEqualsCanonicalizing([$healthy->id, $unknown->id], CloudPricingSnapshot::excludedPlanIds());
        $this->assertFalse(CloudPlan::sellable()->exists());
    }

    public function test_all_regions_temporarily_unreachable_keep_last_verified_prices_for_one_day(): void
    {
        $this->plan('healthy');
        $this->unknownRegionPlan();
        $this->fakeRegions(['message' => 'temporary outage'], 503, healthyFailed: true);
        $this->assertFalse(app(CloudCatalogSync::class)->sync('arvan')['ok']);
        $this->assertTrue(app(CloudPricingSnapshot::class)->current('arvan'));
        $this->assertSame(['arvan'], CloudPricingSnapshot::pendingReads());
        $this->travel(24)->hours();
        $this->assertFalse(app(CloudPricingSnapshot::class)->current('arvan'));
    }

    public function test_no_verified_size_regions_fails_closed_without_retiring_rows(): void
    {
        $healthy = $this->plan('healthy');
        $unknown = $this->unknownRegionPlan();
        $before = [$healthy->fresh()->getRawOriginal(), $unknown->fresh()->getRawOriginal()];

        $this->fakeRegions(['data' => []], healthyFailed: true);
        $result = app(CloudCatalogSync::class)->sync('arvan');

        $this->assertFalse($result['ok']);
        $this->assertSame($before, [$healthy->fresh()->getRawOriginal(), $unknown->fresh()->getRawOriginal()]);
        $this->assertFalse(app(CloudPricingSnapshot::class)->current('arvan'));
        $this->assertFalse(CloudPlan::sellable()->exists());
    }

    public function test_failed_image_catalog_still_fails_closed(): void
    {
        $healthy = $this->plan('healthy');
        $unknown = $this->unknownRegionPlan();
        $before = [$healthy->fresh()->getRawOriginal(), $unknown->fresh()->getRawOriginal()];

        $this->fakeRegions(['data' => [self::supplierSize('unknown')]], imageFailed: true);
        $result = app(CloudCatalogSync::class)->sync('arvan');

        $this->assertFalse($result['ok']);
        $this->assertSame($before, [$healthy->fresh()->getRawOriginal(), $unknown->fresh()->getRawOriginal()]);
        $this->assertFalse(app(CloudPricingSnapshot::class)->current('arvan'));
    }
}
