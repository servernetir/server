<?php

namespace Tests\Unit;

use App\Models\CloudProviderOperation;
use App\Models\Service;
use App\Services\Cloud\HetznerRobotClient;
use App\Services\Cloud\RobotCpuOrders;
use App\Services\Cloud\RobotCpuTransport;
use Illuminate\Config\Repository;
use Illuminate\Container\Container;
use PHPUnit\Framework\TestCase;

/** Pure unit tests. No application bootstrap, database, HTTP or supplier account. */
final class RobotCpuOrdersTest extends TestCase
{
    private Container $previous;
    private object $transport;

    protected function setUp(): void
    {
        parent::setUp();
        $this->previous = Container::getInstance();
        $container = new class extends Container {
            public bool $console = true;
            public function runningInConsole(): bool { return $this->console; }
        };
        $container->instance('config', new Repository(['app' => ['key' => 'isolated-test-only']]));
        Container::setInstance($container);
        $this->transport = new class {
            use RobotCpuTransport;

            public array $calls = [];
            public int $status = 201;

            private function req(string $method, string $path, array $data = []): array
            {
                $this->calls[] = [$method, $path, $data];
                return [
                    'status' => $this->status, 'ok' => $this->status === 201,
                    'body' => ['transaction' => ['id' => 'B123-456'], 'secret' => 'must-not-return'],
                ];
            }
        };
    }

    protected function tearDown(): void
    {
        Container::setInstance($this->previous);
        parent::tearDown();
    }

    public function test_auction_dry_run_uses_the_product_id_and_never_issues_a_paid_request(): void
    {
        $r = $this->transport->testCpuOffer('market-1234', 'FSN1-DC3', 'Rescue system');
        self::assertSame(['ok' => true, 'status' => 201], $r);
        self::assertCount(1, $this->transport->calls);
        [$method, $path, $payload] = $this->transport->calls[0];
        self::assertSame('POST', $method);
        self::assertSame('/order/server_market/transaction', $path);
        self::assertSame('true', $payload['test']);
        self::assertSame('1234', $payload['product_id']);
        self::assertSame(['primary_ipv4'], $payload['addon']);
        self::assertArrayNotHasKey('comment', $payload);
        self::assertArrayNotHasKey('location', $payload);
        self::assertStringNotContainsString('must-not-return', json_encode($r));
    }

    public function test_standard_dry_run_keeps_exact_location_and_does_not_retry_a_timeout(): void
    {
        $this->transport->status = 0;
        $r = $this->transport->testCpuOffer('AX42-1', 'HEL1', 'Debian 13 base');
        self::assertSame(['ok' => false, 'status' => 0], $r);
        self::assertCount(1, $this->transport->calls);
        [, $path, $payload] = $this->transport->calls[0];
        self::assertSame('/order/server/transaction', $path);
        self::assertSame('true', $payload['test']);
        self::assertSame('HEL1', $payload['location']);
        self::assertSame('Debian 13 base', $payload['dist']);
    }

    public function test_forbidden_product_or_bad_location_cannot_reach_the_transport(): void
    {
        foreach (['GEX430-1', 'market-0', 'market-001', 'market-1/../', 'AX42-1&test=false', ''] as $ref) {
            self::assertFalse(RobotCpuOrders::supported($ref));
        }
        foreach ([['AX42-1', 'HEL1-DC2', 'Debian 13 base'], ['market-83', 'FSN1', 'Windows Server'],
            ['GEX45-1', 'HEL1', 'Rescue system'], ['AX42', 'HEL1', 'Ubuntu 24.04 LTS Nextcloud']] as $fields) {
            try {
                $this->transport->testCpuOffer(...$fields);
                self::fail('Unsupported order parameters reached the transport.');
            } catch (\InvalidArgumentException) {
                self::assertCount(0, $this->transport->calls);
            }
        }
        self::assertNull($this->transport->cpuReceipt('AX42-1', '../x'));
        self::assertNull($this->transport->cpuLinux('123/abc', false));
        self::assertCount(0, $this->transport->calls);
    }

    public function test_web_dry_run_and_unpersisted_mutations_are_rejected(): void
    {
        app()->console = false;
        self::assertFalse($this->transport->testCpuOffer('market-55', 'FSN1', 'Rescue system')['ok']);
        $op = new CloudProviderOperation();
        self::assertNull($this->transport->submitCpuOffer($op));
        self::assertNull($this->transport->installCpuLinux($op));
        self::assertFalse($this->transport->startCpuLinux($op));
        self::assertCount(0, $this->transport->calls);
    }

    public function test_marker_cannot_silently_switch_to_generic_procurement(): void
    {
        $service = new Service();
        self::assertFalse(RobotCpuOrders::handles($service));
        $service->setRawAttributes(['provision_meta' => '{"robot_cpu":null}']);
        self::assertTrue(RobotCpuOrders::handles($service));
    }

    public function test_signature_is_stable_across_json_column_reordering_and_binds_paid_amount(): void
    {
        $sign = new \ReflectionMethod(RobotCpuOrders::class, 'signature');
        $data = ['service_id' => 2, 'invoice_id' => 4, 'provider_ref' => 'market-9943',
            'monthly_irt' => 29000000, 'setup_irt' => 0, 'image_ref' => 'Debian 12 base'];
        $signature = $sign->invoke(null, $data);
        self::assertSame($signature, $sign->invoke(null, array_reverse($data, true)));
        foreach ($data as $field => $value) {
            $altered = [$field => 'changed'] + $data;
            self::assertNotSame($signature, $sign->invoke(null, $altered));
        }
    }

    public function test_only_the_paid_machine_and_requested_access_method_match_the_receipt(): void
    {
        $orders = new RobotCpuOrders(new HetznerRobotClient());
        $matches = new \ReflectionMethod($orders, 'receiptMatches');
        $order = ['ref' => 'market-123', 'distribution' => 'Rescue system', 'location' => 'HEL1-DC2'];
        $tx = ['id' => 'B123-456', 'status' => 'ready', 'addons' => ['primary_ipv4'], 'authorized_key' => [],
            'product' => ['id' => 123, 'datacenter' => 'HEL1-DC2', 'dist' => 'Rescue system']];
        self::assertTrue($matches->invoke($orders, $order, $tx, 'B123-456'));
        foreach ([['id' => 'B123-455'], ['addons' => []], ['authorized_key' => ['unrequested']],
            ['comment' => 'manual'], ['product' => ['id' => 124]], ['product' => ['datacenter' => 'HEL1-DC4']],
            ['product' => ['dist' => 'Debian 13 base']]] as $change) {
            $changed = $change + $tx;
            if (isset($change['product'])) {
                $changed['product'] += $tx['product'];
            }
            self::assertFalse($matches->invoke($orders, $order, $changed, 'B123-456'));
        }
    }
}
