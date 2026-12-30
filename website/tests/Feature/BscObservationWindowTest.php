<?php

namespace Tests\Feature;

use App\Services\Payment\BscWatcher;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class BscObservationWindowTest extends TestCase
{
    private int $tip = 600;
    private array $starts = [];
    private mixed $logs = [];
    private bool $reorg = false;
    private int $since;

    protected function setUp(): void
    {
        parent::setUp();
        $this->since = time() - 500;
        Cache::put('crypto:bsc:start:'.$this->since, 100, 14400);
        Http::fake(function ($request) {
            $params = $request['params'];
            $number = $this->tip;
            if ($request['method'] === 'eth_getBlockByNumber' && $params[0] !== 'finalized') {
                $number = hexdec(substr($params[0], 2));
            }
            if ($request['method'] === 'eth_getLogs') {
                $this->starts[] = hexdec(substr($params[0]['fromBlock'], 2));
                if ($this->logs === 'fail') {
                    return Http::response(['error' => 'upstream unavailable'], 403);
                }
            }
            $result = match ($request['method']) {
                'eth_chainId' => '0x38',
                'eth_call' => '0x12',
                'eth_getBlockByNumber' => ['number' => '0x'.dechex($number), 'timestamp' => '0x'.dechex(time()),
                    'hash' => '0x'.hash('sha256', ($this->reorg ? 'changed' : 'stable').$number)],
                'eth_getLogs' => $this->logs,
            };

            return Http::response(['jsonrpc' => '2.0', 'id' => 1, 'result' => $result]);
        });
    }

    private function scan(string $key = 'a'): void
    {
        $this->assertSame([], app(BscWatcher::class)->deposits('0x'.str_repeat($key, 40), 'USDT', $this->since));
    }

    public function test_overlap_and_address_isolation(): void
    {
        $this->scan();
        $this->tip = 620;
        $this->scan();
        $this->scan('b');
        $this->scan();
        $this->assertSame([100, 345, 100, 365], $this->starts);
    }

    public function test_changed_finalized_boundary_invalidates_progress(): void
    {
        $this->scan();
        $this->tip = 620;
        $this->reorg = true;
        try {
            $this->scan();
            $this->fail('Reorg should block this read');
        } catch (\RuntimeException $error) {
            $this->assertSame('BSC finalized checkpoint changed', $error->getMessage());
        }
        $this->scan();
        $this->assertSame([100, 100], $this->starts);
    }

    public function test_nonempty_and_failed_responses_never_advance_the_cursor(): void
    {
        $this->logs = [['removed' => true]];
        $this->scan();
        foreach (['fail', (object) []] as $bad) {
            $this->logs = $bad;
            try {
                $this->scan();
                $this->fail('Bad response should block the scan');
            } catch (\Illuminate\Http\Client\RequestException|\RuntimeException $error) {
                $this->assertNotEmpty($error->getMessage());
            }
        }
        $this->logs = [];
        $this->scan();
        $this->scan();
        $this->assertSame([100, 100, 100, 100, 345], $this->starts);
    }
}
