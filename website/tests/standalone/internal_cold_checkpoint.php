<?php

// No Laravel bootstrap, filesystem mutation, live database, or HTTP client.
namespace CheckpointFixture {
    final class World
    {
        public static array $scope;
        public static array $server;
        public static array $rows = [];
        public static array $calls = [];
        public static array $images = [];
        public static string $price = '0.0143';
        public static bool $console = true;
        public static bool $lostResponse = false;

        public static function reset(): void
        {
            self::$scope = ['enabled' => true, 'operation' => str_repeat('a', 32), 'service_id' => 7,
                'owner_id' => 1, 'provider_ref' => '42', 'ipv4' => '192.0.2.42', 'disk_gb' => 20,
                'max_monthly_micro' => 300000, 'not_before' => time() - 30, 'expires_at' => time() + 600];
            self::$server = ['id' => 42, 'status' => 'off', 'locked' => false, 'volumes' => [], 'private_net' => [],
                'primary_disk_size' => 20, 'public_net' => ['ipv4' => ['ip' => '192.0.2.42']],
                'server_type' => ['architecture' => 'x86'], 'labels' => ['sn-owner' => '1', 'sn-service' => '7']];
            self::$rows = self::$calls = self::$images = [];
            self::$price = '0.0143'; self::$console = true; self::$lostResponse = false;
        }

        public static function request(string $method, string $url, array $payload): object
        {
            $path = parse_url($url, PHP_URL_PATH);
            self::$calls[] = [$method, $path];
            $body = match ($method.' '.$path) {
                'GET /v1/pricing' => ['pricing' => ['currency' => 'EUR', 'image' => ['price_per_gb_month' => ['gross' => self::$price]]]],
                'GET /v1/servers/42' => ['server' => self::$server],
                'GET /v1/images' => ['images' => self::$images, 'meta' => ['pagination' => ['last_page' => 1]]],
                'POST /v1/servers/42/actions/create_image' => self::create($payload),
                default => throw new \LogicException('unexpected provider endpoint'),
            };

            return new class($body) {
                public function __construct(private array $body) {}
                public function json(): array { return $this->body; }
                public function status(): int { return 200; }
                public function successful(): bool { return true; }
            };
        }

        private static function create(array $payload): array
        {
            check((self::$rows[7]['state'] ?? null) === 'claimed', 'durable claim must precede POST');
            check(($payload['type'] ?? null) === 'snapshot', 'snapshot type only');
            $image = ['id' => 90, 'type' => 'snapshot', 'created_from' => ['id' => 42], 'labels' => $payload['labels'],
                'status' => 'creating', 'architecture' => 'x86', 'disk_size' => 20];
            self::$images = [$image];
            if (self::$lostResponse) { throw new \RuntimeException('synthetic timeout after submit'); }

            return ['image' => $image, 'action' => ['id' => 91, 'command' => 'create_image', 'status' => 'running']];
        }

        public static function posts(): int
        {
            return count(array_filter(self::$calls, static fn ($call) => $call[0] === 'POST'));
        }
    }
}

namespace App\Models {
    class Setting { public static function getSecret(string $key): string { return 'fixture-only'; } }
    class Service
    {
        public int $id = 7;
        public int $customer_id = 1;
        public object $customer;
        public function __construct() { $this->customer = (object) []; }
        public static function query(): self { return new self; }
        public function findOrFail(int $id): self { return $this; }
        public function isCloud(): bool { return true; }
        public function isInternalInfrastructure(): bool { return true; }
    }
    class CloudInstance
    {
        public string $provider = 'hetzner';
        public string $provider_ref = '42';
        public string $ipv4 = '192.0.2.42';
        public string $status = 'off';
        public static function query(): self { return new self; }
        public function where(string $key, mixed $val): self { return $this; }
        public function sole(): self { return $this; }
    }
}

namespace App\Services\Billing {
    class ComplimentaryServices { public function customerExempt(object $customer): bool { return true; } }
}

namespace App\Services\Cloud {
    class CloudManager { public function forInstance(object $instance): HetznerClient { return new HetznerClient; } }
}

namespace Illuminate\Support\Facades {
    use CheckpointFixture\World;

    class Http
    {
        public static function withToken(string $value): self { return new self; }
        public function withOptions(array $options): self
        {
            \check($options === ['allow_redirects' => false], 'provider redirects must remain disabled');
            return $this;
        }
        public function acceptJson(): self { return $this; }
        public function timeout(int $seconds): self { return $this; }
        public function connectTimeout(int $seconds): self { return $this; }
        public function get(string $url, array $p): object { return World::request('GET', $url, $p); }
        public function post(string $url, array $p): object { return World::request('POST', $url, $p); }
    }
    class Log { public static function warning(...$args): void {} }
    class DB
    {
        private array $constraints = [];
        public static function transactionLevel(): int { return 0; }
        public static function table(string $name): self { return new self; }
        public function where(array|string $key, mixed $value = null): self
        { $this->constraints += is_array($key) ? $key : [$key => $value]; return $this; }
        public function first(): ?object
        {
            foreach (World::$rows as $row) {
                if (array_intersect_key($row, $this->constraints) == $this->constraints) { return (object) $row; }
            }
            return null;
        }
        public function exists(): bool { return $this->first() !== null; }
        public function insertOrIgnore(array $row): int
        {
            if (isset(World::$rows[$row['service_id']])) { return 0; }
            World::$rows[$row['service_id']] = $row + ['image_id' => null, 'action_id' => null];
            return 1;
        }
        public function update(array $values): int
        {
            $r = $this->first();
            if ($r === null) { return 0; }
            World::$rows[$r->service_id] = $values + World::$rows[$r->service_id];
            return 1;
        }
    }
}

namespace {
    use App\Services\Cloud\CloudManager;
    use App\Services\Cloud\HetznerInternalCheckpointClient;
    use App\Services\Cloud\InternalColdCheckpoint;
    use CheckpointFixture\World;

    function blank($v): bool { return $v === null || $v === ''; }
    function filled($v): bool { return ! blank($v); }
    function data_get($v, string $key, $default = null) {
        foreach (explode('.', $key) as $part) {
            if (! is_array($v) || ! array_key_exists($part, $v)) { return $default; }
            $v = $v[$part];
        }
        return $v;
    }
    function now(): string { return '2026-01-01 00:00:00'; }
    function config(string $name, $default = null) { return $name === 'internal_checkpoint' ? World::$scope : $default; }
    function app(?string $class = null): object {
        return $class !== null ? new $class : new class {
            public function runningInConsole(): bool { return World::$console; }
        };
    }
    function check(bool $v, string $why): void { if (! $v) { throw new \RuntimeException($why); } }

    $root = dirname(__DIR__, 2).'/app/Services/Cloud/';
    require $root.'CloudProvider.php';
    require $root.'HetznerClient.php';
    require $root.'HetznerInternalCheckpointClient.php';
    require $root.'InternalColdCheckpoint.php';

    $cp = new InternalColdCheckpoint(new CloudManager, new HetznerInternalCheckpointClient);
    $op = str_repeat('a', 32);
    World::reset(); World::$console = false;
    try { $cp->submit($op); check(false, 'web request allowed'); }
    catch (\RuntimeException $e) { check($e->getMessage() === 'checkpoint_scope_not_enabled', 'web denied'); }
    check(World::$calls === [], 'no HTTP when scope unavailable');

    World::reset(); World::$scope['expires_at'] = time() - 1;
    check($cp->submit($op)['state'] === 'checkpoint_window_closed' && World::$calls === [], 'expired window blocks before provider access');

    foreach (['stopping', 'running'] as $status) {
        World::reset(); World::$server['status'] = $status;
        check($cp->submit($op)['state'] === 'cold_source_not_proven', 'requires exact off state');
        check(World::posts() === 0 && World::$rows === [], 'running source untouched');
    }
    World::reset(); World::$server['volumes'] = [71];
    check($cp->submit($op)['state'] === 'cold_source_not_proven' && World::posts() === 0, 'attached volume blocked');
    World::reset(); World::$server['labels']['sn-owner'] = '2';
    check($cp->submit($op)['state'] === 'cold_source_not_proven' && World::posts() === 0, 'provider ownership mismatch blocked');
    World::reset(); World::$price = '0.01500001';
    check($cp->submit($op)['state'] === 'snapshot_budget_not_proven' && World::posts() === 0, 'tariff rounded conservatively');

    World::reset();
    check($cp->submit($op) === ['state' => 'submitted', 'image_id' => '90'], 'provider receipt bound');
    check($cp->submit($op)['state'] === 'pending' && World::posts() === 1, 'pending claim never resubmits');
    World::$images[0]['status'] = 'available';
    check($cp->observe($op)['state'] === 'available', 'available image confirmed by readback');
    World::$images[0]['created_from']['id'] = 43;
    check($cp->observe($op)['state'] === 'unknown', 'wrong snapshot origin not accepted');

    World::reset(); World::$lostResponse = true;
    check($cp->submit($op)['state'] === 'unknown', 'lost reply stays unknown');
    check($cp->submit($op)['state'] === 'pending' && World::posts() === 1, 'lost reply never resubmits');
    World::$scope['operation'] = str_repeat('b', 32);
    check($cp->submit(World::$scope['operation'])['state'] === 'exact_checkpoint_claim_missing' && World::posts() === 1,
        'renaming operation cannot replace an existing claim');
    echo "internal_cold_checkpoint fixtures passed\n";
}
