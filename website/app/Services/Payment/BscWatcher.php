<?php

namespace App\Services\Payment;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;

/** Read-only BSC USDT watcher. Database amounts remain integer micro-USDT (6 decimals). */
class BscWatcher
{
    public const USDT_CONTRACT = '0x55d398326f99059ff775485246999027b3197955';

    public const TRANSFER_TOPIC = '0xddf252ad1be2c89b69c2b068fc378daa952ba7f163c4a11628f55a4df523b3ef';

    private float $deadline = 0;

    public const RPC = 'https://bsc-rpc.publicnode.com';

    public function deposits(string $address, string $asset, int $since): array
    {
        $this->deadline = microtime(true) + 40;
        if ($asset !== 'USDT' || ! preg_match('/^0x[0-9a-fA-F]{40}$/D', $address)) {
            return [];
        }

        if ($this->rpc('eth_chainId', []) !== '0x38') {
            throw new \RuntimeException('BSC RPC chain mismatch');
        }

        $decimals = $this->rpc('eth_call', [['to' => self::USDT_CONTRACT, 'data' => '0x313ce567'], 'latest']);
        if (! is_string($decimals) || ! preg_match('/^0x0*12$/iD', $decimals)) {
            throw new \RuntimeException('BSC USDT decimal mismatch');
        }

        // Require economic finality, never silently substitute the latest head.
        $head = $this->rpc('eth_getBlockByNumber', ['finalized', false]);
        $last = $this->quantity($head['number'] ?? null);
        $headTime = $this->quantity($head['timestamp'] ?? null);
        if ($headTime < time() - 300 || $headTime > time() + 120) {
            throw new \RuntimeException('BSC finalized head is stale');
        }

        $first = Cache::remember('crypto:bsc:start:'.$since, 14400, function () use ($since, $last) {
            $low = 0;
            $high = $last;
            while ($low < $high) {
                $mid = intdiv($low + $high, 2);
                $block = $this->rpc('eth_getBlockByNumber', ['0x'.dechex($mid), false]);
                if ($this->quantity($block['timestamp'] ?? null) < $since) {
                    $low = $mid + 1;
                } else {
                    $high = $mid;
                }
            }

            return $low;
        });

        if (! is_int($first) || $first < 0 || $first > $last || $last - $first > 160000) {
            throw new \RuntimeException('BSC scan window exceeds safe limit');
        }

        $to = '0x'.str_pad(strtolower(substr($address, 2)), 64, '0', STR_PAD_LEFT);
        $key = 'crypto:bsc:empty:v1:'.hash('sha256', implode('|', [
            self::RPC, '0x38', self::USDT_CONTRACT, self::TRANSFER_TOPIC, $to, $asset, $since, $first,
        ]));
        $resume = $this->resumeEmptyWindow($key, $first, $last);
        $empty = true;
        $transactions = [];
        for ($start = $resume; $start <= $last; $start += 4000) {
            $logs = $this->rpc('eth_getLogs', [[
                'fromBlock' => '0x'.dechex($start), 'toBlock' => '0x'.dechex(min($last, $start + 3999)),
                'address' => self::USDT_CONTRACT, 'topics' => [self::TRANSFER_TOPIC, null, $to],
            ]]);
            if (! is_array($logs) || ! array_is_list($logs)) {
                throw new \RuntimeException('Invalid BSC log response');
            }
            $empty = $empty && $logs === [];
            foreach ($logs as $log) {
                if ($this->matches($log, $to) && $this->quantity($log['blockNumber'] ?? null) <= $last
                    && preg_match('/^0x[0-9a-fA-F]{64}$/D', $log['transactionHash'] ?? '')) {
                    $transactions[strtolower($log['transactionHash'])] = true;
                }
            }
        }

        // A nonempty page, even a rejected log, may need receipt revalidation.
        if ($empty) {
            $this->rememberEmptyWindow($key, $last, $head['hash'] ?? null);
        }

        $out = [];
        foreach (array_keys($transactions) as $txid) {
            $receipt = $this->rpc('eth_getTransactionReceipt', [$txid]);
            if (! is_array($receipt) || ($receipt['status'] ?? '') !== '0x1'
                || strtolower($receipt['transactionHash'] ?? '') !== $txid) {
                continue;
            }
            $number = $this->quantity($receipt['blockNumber'] ?? null);
            if ($number > $last || $number < $first) {
                continue;
            }
            $block = $this->rpc('eth_getBlockByNumber', ['0x'.dechex($number), false]);
            if (! isset($receipt['blockHash'], $block['hash'])
                || strtolower($receipt['blockHash']) !== strtolower($block['hash'])) {
                continue;
            }
            $timestamp = $this->quantity($block['timestamp'] ?? null);
            if ($timestamp < $since) {
                continue;
            }
            $amount = 0;
            $seen = [];
            foreach ($receipt['logs'] ?? [] as $log) {
                if (! $this->matches($log, $to) || strtolower($log['transactionHash'] ?? '') !== $txid
                    || strtolower($log['blockHash'] ?? '') !== strtolower($block['hash'])) {
                    continue;
                }
                $index = $this->quantity($log['logIndex'] ?? null);
                if (isset($seen[$index])) {
                    continue;
                }
                $seen[$index] = true;
                $micro = self::microAmount($log['data'] ?? '');
                if ($micro === null || $amount > PHP_INT_MAX - $micro) {
                    throw new \RuntimeException('BSC token amount exceeds accounting range');
                }
                $amount += $micro;
            }
            if ($amount > 0) {
                $out[] = ['txid' => $txid, 'amount' => $amount, 'decimals' => 6, 'asset' => 'USDT',
                    'confirmed' => true, 'confirmations' => $last - $number + 1, 'timestamp' => $timestamp];
            }
        }

        return $out;
    }

    /** Skip only an authenticated, entirely empty prefix of this exact finalized scan. */
    private function resumeEmptyWindow(string $key, int $first, int $last): int
    {
        try {
            $saved = Cache::get($key);
            if (! is_string($saved)) {
                return $first;
            }
            $window = json_decode(Crypt::decryptString($saved), true, 6, JSON_THROW_ON_ERROR);
        } catch (\Throwable) {
            return $first;
        }
        $through = $window['through'] ?? null;
        if (($window['key'] ?? null) !== $key || ! is_int($through) || $through < $first + 256
            || $through > $last || ! is_string($window['hash'] ?? null)
            || ! preg_match('/^0x[0-9a-f]{64}$/iD', $window['hash'])) {
            return $first;
        }

        // Reconfirm the prior boundary on-chain. No progress on an RPC failure or reorg.
        $block = $this->rpc('eth_getBlockByNumber', ['0x'.dechex($through), false]);
        if ($this->quantity($block['number'] ?? null) !== $through
            || ($block['hash'] ?? null) !== $window['hash']) {
            Cache::forget($key);
            throw new \RuntimeException('BSC finalized checkpoint changed');
        }

        // Re-read the tail to allow for delayed indexing, including an unchanged head.
        return $through - 255;
    }

    private function rememberEmptyWindow(string $key, int $last, mixed $hash): void
    {
        if (! is_string($hash) || ! preg_match('/^0x[0-9a-f]{64}$/iD', $hash)) {
            return;
        }
        try {
            $value = json_encode(['key' => $key, 'through' => $last, 'hash' => $hash], JSON_THROW_ON_ERROR);
            Cache::put($key, Crypt::encryptString($value), 14400);
        } catch (\Throwable) {
            // A cache outage only costs a complete scan next time.
        }
    }

    private function matches(array $log, string $to): bool
    {
        return ($log['removed'] ?? true) === false
            && strtolower($log['address'] ?? '') === self::USDT_CONTRACT
            && count($log['topics'] ?? []) === 3
            && strtolower($log['topics'][0] ?? '') === self::TRANSFER_TOPIC
            && strtolower($log['topics'][2] ?? '') === $to;
    }

    /** uint256 hexadecimal -> micro-USDT. No float, BCMath, or schema changes. Submicro dust is rounded down. */
    public static function microAmount(string $hex): ?int
    {
        if (! preg_match('/^0x[0-9a-fA-F]{64}$/D', $hex)) {
            return null;
        }
        $decimal = '0';
        foreach (str_split(substr($hex, 2)) as $digit) {
            $carry = hexdec($digit);
            $next = '';
            for ($i = strlen($decimal) - 1; $i >= 0; $i--) {
                $value = ((int) $decimal[$i]) * 16 + $carry;
                $next = ($value % 10).$next;
                $carry = intdiv($value, 10);
            }
            $decimal = ($carry ? (string) $carry : '').$next;
        }
        $micro = strlen($decimal) > 12 ? substr($decimal, 0, -12) : '0';
        $max = (string) PHP_INT_MAX;
        if (strlen($micro) > strlen($max) || (strlen($micro) === strlen($max) && strcmp($micro, $max) > 0)) {
            return null;
        }

        return (int) $micro;
    }

    private function quantity(mixed $hex): int
    {
        if (! is_string($hex) || ! preg_match('/^0x[0-9a-fA-F]{1,12}$/D', $hex)) {
            throw new \RuntimeException('Invalid BSC quantity');
        }

        return (int) hexdec(substr($hex, 2));
    }

    private function rpc(string $method, array $params): mixed
    {
        $left = $this->deadline - microtime(true);
        if ($left <= 0) {
            throw new \RuntimeException('BSC scan deadline exceeded');
        }
        $response = Http::connectTimeout(min(4, $left))->timeout(min(10, $left))->post(self::RPC, [
            'jsonrpc' => '2.0', 'id' => 1, 'method' => $method, 'params' => $params,
        ])->throw();
        $result = $response->json();
        if ($response->status() !== 200 || ! is_array($result) || isset($result['error'])
            || ($result['jsonrpc'] ?? null) !== '2.0' || ($result['id'] ?? null) !== 1
            || ! array_key_exists('result', $result)
            || ($method === 'eth_getLogs' && ! is_array($response->object()->result ?? null))) {
            throw new \RuntimeException('BSC RPC request failed: '.$method);
        }

        return $result['result'];
    }
}
