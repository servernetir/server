<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\IranEdgeOrder;
use App\Models\Setting;
use App\Services\Cloud\IranCdnApi;
use App\Services\Cloud\IranEdgeAlias;
use App\Services\Dns\DelegationInspector;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Mockery;
use RuntimeException;
use Tests\TestCase;

final class IranCdnApiTest extends TestCase
{
    use RefreshDatabase;

    private const DOMAIN = 'assets.testshop.ir';
    private const ALIAS = 'cdn-ir.servernet.cloud';
    private const SERVER = '93.184.216.34';
    private const GLUE = '185.5.203.8';
    private const TARGET = '1234567890abcdef1234567890abcdef.cname.arvancdn.ir';
    private const ID = 'd5000000-a312-4ca2-9b10-1a2b3c4d5e6f';
    private const DATA = ['domain' => self::DOMAIN, 'origin' => self::SERVER];

    private IranCdnApi $api;
    private IranEdgeOrder $order;
    private Customer $owner;
    private string $txt;
    private string $glue = self::GLUE;
    private array $zone = [
        'id' => self::ID, 'name' => self::DOMAIN, 'type' => 'partial', 'plan_level' => 2,
        'plan_duration' => 0, 'cname_target' => self::TARGET, 'custom_cname' => null,
        'status' => 'pending', 'restriction' => [], 'transfer' => null,
    ];
    private int $price = 3000000;
    private array $domains = [];
    private array $records = [];
    private array $writes = [];
    private bool $partial = false;
    private bool $uncertain = false;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'iran_edge.cdn_enabled' => true, 'iran_edge.cdn_dynamic' => false,
            'iran_edge.cdn_alias' => self::ALIAS, 'iran_edge.cdn_glue' => [self::GLUE],
            'iran_edge.cdn_max_cost_irt' => 3600000, 'iran_edge.cdn_irt' => 3900000,
            'iran_edge.cdn_hold_stops_billing' => false,
        ]);
        Setting::putSecret('arvan_api_token', 'Apikey test-only');
        $this->api = new IranCdnApi;
        $this->owner = new Customer;
        $this->owner->id = 17;
        $this->order = new IranEdgeOrder([
            'sku' => 'cdn', 'state' => 'creating', 'input' => self::DATA, 'customer_id' => 17,
            'request_id' => str_repeat('b', 32), 'unit_irt' => 3900000, 'payment_entry_id' => 12,
        ]);
        $this->txt = $this->api->challenge($this->owner, self::DOMAIN);
        $dns = Mockery::mock(DelegationInspector::class);
        $dns->shouldReceive('authoritativeTxt')->with('testshop.ir', '_servernet-cdn.'.self::DOMAIN)
            ->andReturnUsing(fn () => ['ok' => true, 'answered' => 1, 'values' => [$this->txt]]);
        $dns->shouldReceive('queryAuthoritative')->andReturnUsing(function ($parent, $name, $type) {
            $records = $type === 'AAAA' ? [] : [['name' => $name, 'type' => $type, 'data' =>
                $name === self::ALIAS ? $this->glue : self::GLUE]];
            return ['ok' => true, 'rcode' => 'NOERROR', 'records' => $records];
        });
        app()->instance(DelegationInspector::class, $dns);
        Http::preventStrayRequests();
        Http::fake(function ($request) {
            $base = 'https://napi.arvancloud.ir/cdn/4.0/';
            $this->assertStringStartsWith($base, $request->url());
            $path = explode('?', substr($request->url(), strlen($base)), 2)[0];
            $host = 'domains/'.self::DOMAIN;
            if ($request->method() === 'GET') {
                return match ($path) {
                    'plans' => Http::response(['data' => ['currency' => ['key' => 'irr', 'label' => 'T'],
                        'plans' => [['key' => 'growth', 'plan_duration' => 0, 'monthly_cost' => $this->price]]]]),
                    'domains' => Http::response($this->page($this->domains)),
                    $host => Http::response(['data' => $this->zone]),
                    $host.'/dns-records' => Http::response($this->page($this->records)),
                    default => Http::response([], 404),
                };
            }
            $this->writes[] = [$request->method(), $path, $request->data()];
            if ($path === 'domains/dns-service') {
                return Http::response(['data' => $this->zone], 201);
            }
            if ($path === $host.'/cname-setup/custom') {
                $this->zone['custom_cname'] = $request['address'];
                return Http::response(['data' => $this->zone]);
            }
            if ($path === $host.'/dns-records') {
                $this->records[] = $request->data() + ['id' => 'b3000000-1212-4ca2-9b10-1a2b3c4d5e6f'];
                return $this->uncertain ? Http::response([], 504) : Http::response(['data' => $this->records[0]], 201);
            }
            if ($path === $host.'/hold') {
                $this->zone['restriction'] = ['paused'];
                return Http::response(['message' => 'ok']);
            }
            return Http::response([], 404);
        });
    }

    private function page(array $rows): array
    {
        return ['data' => $rows, 'meta' => [
            'total' => count($rows), 'current_page' => 1, 'last_page' => $this->partial ? 2 : 1,
        ]];
    }

    private function rejects(callable $fn): void
    {
        try {
            $fn();
            self::fail('Operation must fail closed.');
        } catch (RuntimeException $e) {
            self::assertSame('CDN verification unavailable.', $e->getMessage());
        }
    }

    private function provision(): void
    {
        $this->api->preflight($this->owner, self::DATA);
        self::assertSame([], $this->writes);
        $this->order->resource_id = $this->api->create($this->order);
        self::assertSame(self::ID, $this->order->resource_id);
    }

    public function test_origin_binding_and_exact_receipt_before_cname_propagation(): void
    {
        $this->provision();
        self::assertSame(['POST', 'domains/dns-service', ['domain' => self::DOMAIN, 'domain_type' => 'partial',
            'plan_level' => 2, 'import_dns_records' => false]], $this->writes[0]);
        self::assertSame(['PUT', 'domains/'.self::DOMAIN.'/cname-setup/custom', ['address' => self::ALIAS]], $this->writes[1]);
        self::assertSame(['POST', 'domains/'.self::DOMAIN.'/dns-records', [
            'type' => 'a', 'name' => '@', 'ttl' => 120, 'cloud' => true,
            'upstream_https' => 'https', 'value' => [['ip' => self::SERVER]],
        ]], $this->writes[2]);
        self::assertSame(self::ID, $this->api->receipt($this->order));
        $this->records[0]['value'][] = ['ip' => '8.8.8.8'];
        self::assertNull($this->api->receipt($this->order));
        array_pop($this->records[0]['value']);
        foreach (['id' => 'd5000000-a312-4ca2-9b10-1a2b3c4d5e60', 'name' => 'another.testshop.ir',
            'plan_level' => 1, 'status' => 'moved', 'restriction' => ['unfair'], 'custom_cname' => 'edge.other.ir',
            'cname_target' => self::TARGET.'.elsewhere.ir', 'type' => 'full', 'transfer' => ['incoming' => true]] as $key => $value) {
            $old = $this->zone[$key];
            $this->zone[$key] = $value;
            self::assertNull($this->api->receipt($this->order), $key);
            $this->zone[$key] = $old;
        }
        self::assertCount(3, $this->writes);
    }

    public function test_ownership_is_account_scoped_and_unverified_targets_never_contact_supplier(): void
    {
        foreach (['testshop.ir', 'cdn.servernet.cloud', 'assets.testshop.ir/path', '*.testshop.ir', 'shop.co.ir'] as $name) {
            $this->rejects(fn () => $this->api->preflight($this->owner, ['domain' => $name, 'origin' => self::SERVER]));
        }
        foreach (['127.0.0.1', '10.0.0.5', '169.254.169.254', self::GLUE] as $ip) {
            $this->rejects(fn () => $this->api->preflight($this->owner, ['domain' => self::DOMAIN, 'origin' => $ip]));
        }
        $this->owner->id = 18;
        $this->rejects(fn () => $this->api->preflight($this->owner, self::DATA));
        $this->owner->id = 17;
        $this->travel(3)->days();
        $this->rejects(fn () => $this->api->preflight($this->owner, self::DATA));
        Http::assertNothingSent();
    }

    public function test_drift_pagination_existing_zone_and_unapproved_costs_prevent_checkout(): void
    {
        $this->glue = '8.8.8.8';
        $this->rejects(fn () => $this->api->preflight($this->owner, self::DATA));
        $this->glue = self::GLUE;
        $this->price = 3600001;
        $this->rejects(fn () => $this->api->preflight($this->owner, self::DATA));
        $this->price = 3000000;
        $this->partial = true;
        $this->rejects(fn () => $this->api->preflight($this->owner, self::DATA));
        $this->partial = false;
        $this->domains = [$this->zone];
        $this->rejects(fn () => $this->api->preflight($this->owner, self::DATA));
        self::assertNull($this->api->receipt($this->order));
        $this->order->payment_entry_id = null;
        $this->rejects(fn () => $this->api->create($this->order));
        self::assertSame([], $this->writes);
        config(['iran_edge.cdn_enabled' => false]);
        self::assertFalse($this->api->ready());
    }

    public function test_lost_final_write_response_is_reconciled_without_reissuing_a_mutation(): void
    {
        $this->uncertain = true;
        $this->provision();
        self::assertSame(self::ID, $this->api->receipt($this->order));
        self::assertSame(self::ID, $this->api->receipt($this->order));
        self::assertCount(3, $this->writes);
        config(['iran_edge.cdn_dynamic' => true]);
        self::assertSame('e-'.str_repeat('b', 20).'.'.self::ALIAS, $this->api->alias($this->order));
    }

    public function test_expiry_never_removes_dns_or_treats_a_hold_as_billing_confirmation(): void
    {
        $this->provision();
        $this->order->invoice_id = 5;
        $this->order->state = 'expiring';
        $this->order->paid_until = now()->addHour();
        self::assertFalse($this->api->expire($this->order));
        $this->order->paid_until = now()->subMinute();
        self::assertFalse($this->api->expire($this->order));
        self::assertSame(['POST', 'domains/'.self::DOMAIN.'/hold'], array_slice($this->writes[3], 0, 2));
        config(['iran_edge.cdn_hold_stops_billing' => true]);
        self::assertTrue($this->api->expire($this->order));
        self::assertCount(4, $this->writes);
    }

    public function test_dynamic_routing_requires_verified_glue_and_first_party_alias(): void
    {
        config(['iran_edge.cdn_dynamic' => true, 'iran_edge.cdn_glue' => []]);
        $aliases = Mockery::mock(IranEdgeAlias::class);
        $aliases->shouldReceive('ensure')->once()->with($this->order, self::TARGET)->andReturnTrue();
        $aliases->shouldReceive('matches')->twice()->with($this->order, self::TARGET)->andReturn(false, true);
        app()->instance(IranEdgeAlias::class, $aliases);
        $this->provision();
        self::assertSame(['address' => 'e-'.str_repeat('b', 20).'.'.self::ALIAS], $this->writes[1][2]);
        self::assertNull($this->api->receipt($this->order));
        self::assertSame(self::ID, $this->api->receipt($this->order));
        self::assertCount(3, $this->writes);
    }

    public function test_malformed_provider_target_cannot_change_a_first_party_dns_record(): void
    {
        config(['iran_edge.cdn_dynamic' => true, 'iran_edge.cdn_glue' => []]);
        $aliases = Mockery::mock(IranEdgeAlias::class);
        $aliases->shouldNotReceive('ensure');
        $aliases->shouldNotReceive('matches');
        app()->instance(IranEdgeAlias::class, $aliases);
        $this->zone['cname_target'] = self::TARGET.'.elsewhere.ir';
        $this->provision();
        self::assertNull($this->api->receipt($this->order));
        self::assertCount(1, $this->writes);
    }
}
