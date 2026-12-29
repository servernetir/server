<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\IranEdgeOrder;
use App\Models\Setting;
use App\Services\Cloud\IranEdgeAlias;
use App\Services\Dns\DelegationInspector;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Mockery;
use RuntimeException;
use Tests\TestCase;

final class IranEdgeAliasTest extends TestCase
{
    use RefreshDatabase;

    private const ZONE = '0ff1ce11111111111111111111111111';
    private const URL = 'https://api.cloudflare.com/client/v4/zones/'.self::ZONE;
    private const TARGET = '1234567890abcdef1234567890abcdef.cname.arvancdn.ir';
    private const HOST = 'e-0123456789abcdef0123.cdn-ir.servernet.cloud';
    private const IP = '185.5.203.8';
    private const A = ['type' => 'A', 'name' => self::HOST, 'proxied' => false, 'content' => self::IP];
    private const ANSWER = ['type' => 'A', 'name' => self::TARGET, 'data' => self::IP];
    private const PUBLIC_A = ['type' => 'A', 'name' => self::HOST, 'data' => self::IP];

    private IranEdgeAlias $aliases;
    private IranEdgeOrder $order;
    private array $zone = ['name' => 'servernet.cloud', 'status' => 'active', 'id' => self::ZONE];
    private array $answers = [self::ANSWER];
    private array $publicA = [self::PUBLIC_A];
    private array $publicV6 = [];
    private array $records = [];
    private array $writes = [];
    private array $replyOverride = [];
    private ?int $total = null;

    protected function setUp(): void
    {
        parent::setUp();
        config(['iran_edge.cdn_dynamic' => true, 'iran_edge.cdn_alias' => 'cdn-ir.servernet.cloud']);
        Setting::put('cloudflare_zone_id', self::ZONE);
        Setting::putSecret('cloudflare_token', 'alias-test-only');
        $this->aliases = new IranEdgeAlias;
        $this->order = new IranEdgeOrder([
            'request_id' => '0123456789abcdef0123456789abcdef', 'sku' => 'cdn', 'state' => 'creating',
            'payment_entry_id' => 12, 'input' => ['domain' => 'assets.testshop.ir', 'origin' => '93.184.216.34'],
        ]);
        $dns = Mockery::mock(DelegationInspector::class);
        $dns->shouldReceive('queryAuthoritative')->with('arvancdn.ir', self::TARGET, 'A')
            ->andReturnUsing(fn () => ['ok' => true, 'rcode' => 'NOERROR', 'records' => $this->answers]);
        $dns->shouldReceive('queryAuthoritative')->with('servernet.cloud', self::HOST, 'A')
            ->andReturnUsing(fn () => ['ok' => true, 'rcode' => 'NOERROR', 'records' => $this->publicA]);
        $dns->shouldReceive('queryAuthoritative')->with('servernet.cloud', self::HOST, 'AAAA')
            ->andReturnUsing(fn () => ['ok' => true, 'rcode' => 'NOERROR', 'records' => $this->publicV6]);
        app()->instance(DelegationInspector::class, $dns);
        Http::preventStrayRequests();
        Http::fake(function (Request $request) {
            self::assertTrue($request->hasHeader('Authorization', 'Bearer alias-test-only'));
            if ($request->url() === self::URL) {
                self::assertSame('GET', $request->method());
                return Http::response(['success' => true, 'result' => $this->zone]);
            }
            [$url, $query] = array_pad(explode('?', $request->url(), 2), 2, '');
            self::assertSame(self::URL.'/dns_records', $url);
            if ($request->method() === 'GET') {
                parse_str($query, $filter);
                self::assertSame(self::HOST, $filter['name'] ?? null);
                self::assertArrayNotHasKey('type', $filter);
                return Http::response(['success' => true, 'result' => $this->records,
                    'result_info' => ['total_count' => $this->total ?? count($this->records)]]);
            }
            self::assertSame('POST', $request->method());
            self::assertSame('', $query);
            $item = $request->data();
            $this->writes[] = $item;
            $this->records[] = $item;
            return Http::response(['success' => true, 'result' => $this->replyOverride + $item]);
        });
    }

    private function rejected(callable $operation): void
    {
        try {
            self::assertFalse($operation());
        } catch (RuntimeException $exception) {
            self::assertSame('Unverified edge entry.', $exception->getMessage());
        }
    }

    public function test_only_creates_dns_only_a_records_on_the_order_hostname_and_never_replays(): void
    {
        $this->answers[] = ['data' => '185.5.203.7'] + self::ANSWER;
        self::assertTrue($this->aliases->ensure($this->order, self::TARGET));
        self::assertCount(2, $this->writes);
        self::assertEqualsCanonicalizing([self::IP, '185.5.203.7'], array_column($this->writes, 'content'));
        foreach ($this->writes as $record) {
            self::assertSame(self::HOST, $record['name']);
            self::assertSame('A', $record['type']);
            self::assertFalse($record['proxied']);
            self::assertSame(300, $record['ttl']);
        }
        $this->records = array_reverse($this->records);
        $this->rejected(fn () => $this->aliases->ensure($this->order, self::TARGET));
        self::assertFalse($this->aliases->matches($this->order, self::TARGET));
        $this->publicA[] = ['data' => '185.5.203.7'] + self::PUBLIC_A;
        $this->order->state = 'active';
        self::assertTrue($this->aliases->matches($this->order, self::TARGET));
        $this->rejected(fn () => $this->aliases->ensure($this->order, self::TARGET));
        self::assertCount(2, $this->writes);
    }

    public function test_collisions_of_any_type_and_incomplete_listings_block_all_mutations(): void
    {
        foreach (['CNAME', 'TXT', 'AAAA', 'A'] as $type) {
            $this->records = [['type' => $type] + self::A];
            $this->rejected(fn () => $this->aliases->ensure($this->order, self::TARGET));
        }
        $this->records = [];
        $this->total = 1;
        $this->rejected(fn () => $this->aliases->ensure($this->order, self::TARGET));
        self::assertSame([], $this->writes);
    }

    public function test_only_the_expected_active_zone_and_paid_order_can_create_records(): void
    {
        $zone = $this->zone;
        foreach (['name' => 'another.cloud', 'status' => 'pending', 'id' => str_repeat('b', 32)] as $key => $value) {
            $this->zone = [$key => $value] + $zone;
            $this->rejected(fn () => $this->aliases->ensure($this->order, self::TARGET));
        }
        $this->zone = $zone;
        foreach (['state' => 'queued', 'payment_entry_id' => null, 'refund_entry_id' => 9,
            'sku' => 'objects', 'request_id' => 'other.host'] as $key => $value) {
            $order = clone $this->order;
            $order->{$key} = $value;
            $this->rejected(fn () => $this->aliases->ensure($order, self::TARGET));
        }
        self::assertSame([], $this->writes);
    }

    public function test_target_and_every_public_address_must_belong_to_the_exact_provider_host(): void
    {
        $this->rejected(fn () => $this->aliases->ensure($this->order, self::TARGET.'.elsewhere.ir'));
        foreach ([['name' => 'elsewhere.ir'], ['type' => 'CNAME'], ['data' => '127.0.0.1'],
            ['data' => '169.254.169.254'], ['data' => '93.184.216.34'], ['data' => self::IP]] as $altered) {
            $this->answers = [self::ANSWER, $altered + self::ANSWER];
            $this->rejected(fn () => $this->aliases->ensure($this->order, self::TARGET));
        }
        self::assertSame([], $this->writes);
    }

    public function test_matching_ip_on_another_hostname_is_never_an_alias_receipt(): void
    {
        $this->order->state = 'active';
        $this->records = [self::A];
        self::assertTrue($this->aliases->matches($this->order, self::TARGET));
        foreach (['name' => 'e-ffffffffffffffffffff.cdn-ir.servernet.cloud', 'type' => 'CNAME',
            'proxied' => true, 'content' => '185.5.203.7'] as $key => $value) {
            $this->records = [[$key => $value] + self::A];
            $this->rejected(fn () => $this->aliases->matches($this->order, self::TARGET));
        }
        $this->records = [self::A, ['name' => 'wrong.servernet.cloud'] + self::A];
        $this->rejected(fn () => $this->aliases->matches($this->order, self::TARGET));
        self::assertSame([], $this->writes);
    }

    public function test_unexpected_record_in_create_response_stops_the_remaining_writes(): void
    {
        $this->answers[] = ['data' => '185.5.203.7'] + self::ANSWER;
        $this->replyOverride = ['name' => 'wrong.servernet.cloud'];
        $this->rejected(fn () => $this->aliases->ensure($this->order, self::TARGET));
        self::assertCount(1, $this->writes);
    }

    public function test_public_dns_must_confirm_the_exact_alias_without_other_routes(): void
    {
        $this->records = [self::A];
        foreach ([[], [['name' => 'wrong.servernet.cloud'] + self::PUBLIC_A],
            [['type' => 'CNAME'] + self::PUBLIC_A], [['data' => '185.5.203.7'] + self::PUBLIC_A]] as $answer) {
            $this->publicA = $answer;
            self::assertFalse($this->aliases->matches($this->order, self::TARGET));
        }
        $this->publicA = [self::PUBLIC_A];
        $this->publicV6 = [['name' => self::HOST, 'type' => 'AAAA', 'data' => '2001:db8::1']];
        self::assertFalse($this->aliases->matches($this->order, self::TARGET));
        $this->publicV6 = [];
        self::assertTrue($this->aliases->matches($this->order, self::TARGET));
        self::assertSame([], $this->writes);
    }
}
