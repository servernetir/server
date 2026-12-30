<?php

namespace Tests\Feature;

use App\Services\Cloud\CloudInventory;
use App\Services\Cloud\CloudProvider;
use App\Services\Hermes\HermesKnowledge;
use App\Services\ResilientMariaDbConnector;
use App\Support\ErrorTracker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use League\OAuth2\Server\Exception\OAuthServerException;
use PDOException;
use Tests\TestCase;

final class TrackerRecoveryTest extends TestCase
{
    use RefreshDatabase;

    public function test_connection_only_retry_and_terminal_failures(): void
    {
        $this->assertInstanceOf(ResilientMariaDbConnector::class, app('db.connector.mariadb'));
        $driver = new class extends ResilientMariaDbConnector {
            public int $calls = 0;
            public int $fail = 2;
            public int $code = 2002;

            protected function createPdoConnection($dsn, $username, #[\SensitiveParameter] $password, $options)
            {
                if (++$this->calls <= $this->fail) {
                    $e = new PDOException($this->code === 2002 ? 'Connection refused' : 'Access denied');
                    $e->errorInfo = ['HY000', $this->code, 'test'];
                    throw $e;
                }
                return 'ready';
            }
        };
        $this->assertSame('ready', $driver->createConnection('test', [], []));
        $this->assertSame(3, $driver->calls);
        foreach ([1045 => 1, 2002 => 4] as $code => $count) {
            $driver->calls = 0;
            $driver->code = $code;
            $driver->fail = 9;
            try {
                $driver->createConnection('test', [], []);
                $this->fail('unavailable database reported ready');
            } catch (PDOException $e) {
                $this->assertSame($code, $e->errorInfo[1]);
                $this->assertSame($count, $driver->calls);
            }
        }
    }

    public function test_expected_oauth_rejection_is_not_a_500_and_real_failures_remain_visible(): void
    {
        ErrorTracker::clear();
        $request = Request::create('/api/mcp/admin', 'POST');
        ErrorTracker::exception(OAuthServerException::accessDenied(), $request);
        $this->assertCount(0, ErrorTracker::recent());
        ErrorTracker::exception(new \RuntimeException('unexpected failure'), $request);
        $this->assertSame('unexpected failure', ErrorTracker::recent()[0]['message']);
    }

    public function test_partial_inventory_is_not_a_confirmed_empty_inventory(): void
    {
        $method = new \ReflectionMethod(CloudInventory::class, 'inventoryRead');
        $inventory = app(CloudInventory::class);
        $bad = ['ok' => false, 'message' => 'timeout', 'servers' => []];
        $good = ['ok' => true, 'message' => '', 'servers' => [['ref' => 'one']]];
        foreach ([$good, ['ok' => true, 'message' => 'incomplete', 'servers' => []]] as $next) {
            $driver = $this->createMock(CloudProvider::class);
            $driver->expects($this->exactly(2))->method('listServers')->willReturnOnConsecutiveCalls($bad, $next);
            $this->assertSame($next === $good ? $good : $bad, $method->invoke($inventory, $driver, 'arvan'));
        }
        $driver = $this->createMock(CloudProvider::class);
        $driver->expects($this->once())->method('listServers')->willReturn(['ok' => false, 'message' => '429 timeout']);
        $this->assertFalse($method->invoke($inventory, $driver, 'arvan')['ok']);
    }

    public function test_only_known_license_pages_redirect_in_the_requested_language(): void
    {
        foreach (['' => '', '/en' => '/en', '/tr' => '/tr'] as $prefix => $target) {
            $this->get($prefix.'/order/license-cloudlinux')->assertStatus(301)->assertRedirect($target.'/services/licenses/cloudlinux');
            $this->get($prefix.'/order/license-invented')->assertNotFound();
        }
    }

    public function test_official_tiers_are_validated_without_assuming_release_notes_are_available(): void
    {
        $this->assertSame('11.132.0.4', HermesKnowledge::tiers("stable:11.130.0.1\nrelease:11.132.0.4\n")['release']);
        $this->expectException(\RuntimeException::class);
        HermesKnowledge::tiers("release:11.132.0.4\nstable:11.130.0.1\nstable:11.134.0.1");
    }
}
