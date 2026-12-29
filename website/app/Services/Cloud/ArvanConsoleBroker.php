<?php

namespace App\Services\Cloud;

use App\Models\CloudInstance;
use App\Models\Customer;
use App\Models\Service;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;

/** Short-lived, single-use grants bound to the current service owner and instance. */
class ArvanConsoleBroker
{
    public function eligible(Service $service): bool
    {
        $instance = CloudInstance::where('service_id', $service->id)->first();

        return $service->status === 'active' && (int) $service->customer_id > 0
            && $instance && $instance->provider === 'arvan'
            && preg_match('/\Air-[a-z0-9]+-[a-z0-9]+:[a-f0-9-]{36}\z/i', (string) $instance->provider_ref) === 1
            && ArvanReinstall::consoleGeneration($instance) !== null
            && in_array($instance->status, ['running', 'off', 'stopped'], true);
    }

    public function enabled(): bool
    {
        return Setting::get('arvan_console_worker_enabled') === '1'
            && preg_match('/\A[a-f0-9]{64}\z/', (string) Setting::getSecret('arvan_console_worker_key')) === 1;
    }

    /** A locally accepted transport path, not proof of a live provider handshake. */
    public function configuredSocketPath(): ?string
    {
        $path = Setting::get('arvan_console_worker_socket_path');

        return in_array($path, ['/ir-tbz-sh1/websockify', '/ir-tbz-sh1/vnc_lite.html/websockify'], true)
            ? $path : null;
    }

    /** Owner-only pilot is separate from the public capability and defaults off. */
    private function ownerPilotEnabled(): bool
    {
        return Setting::get('arvan_console_owner_pilot_enabled', '0') === '1'
            && preg_match('/\A[a-f0-9]{64}\z/', (string) Setting::getSecret('arvan_console_worker_key')) === 1;
    }

    public function enabledFor(Service $service): bool
    {
        if ($this->enabled()) {
            return true;
        }
        // Check persisted identity/ownership, not a cached relationship, display
        // name or staff login. The old deleted-service501 bypass is not reused.
        return $this->ownerPilotEnabled() && (int) $service->customer_id === 1
            && Customer::whereKey(1)->where('code', 'SN-457136')->where('status', 'active')->exists()
            && Service::whereKey($service->getKey())->where('customer_id', 1)->where('status', 'active')->exists();
    }

    /**
     * Caller enforces ownership/writable state/rate limit, then captures this
     * snapshot BEFORE obtaining the provider URL. Never bind an old URL to a
     * replacement instance or new owner, even when the region stays the same.
     *
     * @param array{customer: int, instance: int, ref: string} $expected
     */
    public function issue(Service $service, string $url, array $expected = []): string
    {
        $current = Service::find($service->getKey());
        $instance = $current ? CloudInstance::where('service_id', $current->id)->first() : null;
        abort_unless($current && $instance
            && ($expected['customer'] ?? null) === (int) $current->customer_id
            && ($expected['customer'] ?? null) === (int) $service->customer_id
            && ($expected['instance'] ?? null) === (int) $instance->id
            && ($expected['ref'] ?? null) === $instance->provider_ref
            && ($expected['generation'] ?? 'initial') === ArvanReinstall::consoleGeneration($instance)
            && $this->enabledFor($current) && $this->eligible($current), 403);
        $this->validateUrl($url, explode(':', $instance->provider_ref, 2)[0]);
        $ticket = bin2hex(random_bytes(32));
        Cache::put($this->key('ticket', $ticket), [
            'service' => (int) $current->id, 'customer' => (int) $current->customer_id,
            'instance' => (int) $instance->id, 'ref' => $instance->provider_ref,
            'generation' => $expected['generation'] ?? 'initial',
            'url' => Crypt::encryptString($url), 'expires' => now()->addSeconds(90)->timestamp,
        ], 90);

        // Fragment never reaches HTTP access logs. The shell clears it before redeeming.
        return 'https://vnc.servernet.cloud/#'.$ticket;
    }

    public function handle(Request $request): JsonResponse
    {
        $body = $request->getContent();
        $ts = (string) $request->header('X-SN-Time', '');
        $signature = (string) $request->header('X-SN-Signature', '');
        $secret = (string) Setting::getSecret('arvan_console_worker_key');
        if ((! $this->enabled() && ! $this->ownerPilotEnabled()) || strlen($body) > 256 || ! preg_match('/\A[0-9]{10}\z/', $ts)
            || abs(now()->timestamp - (int) $ts) > 30 || ! preg_match('/\A[a-f0-9]{64}\z/', $signature)
            || ! hash_equals(hash_hmac('sha256', $ts."\n".$body, $secret), $signature)) {
            return $this->response(['ok' => false], 403);
        }
        $data = json_decode($body, true);
        $action = $data['action'] ?? null;
        $token = $data['token'] ?? null;
        if (! in_array($action, ['redeem', 'claim'], true) || ! is_string($token)
            || ! preg_match('/\A[a-f0-9]{64}\z/', $token)) {
            return $this->response(['ok' => false], 400);
        }
        // Cache::pull alone is not atomic. The shared lock serializes competing claims.
        $key = $this->key($action === 'redeem' ? 'ticket' : 'session', $token);
        $lock = Cache::lock($key.':lock', 10);
        if (! $lock->get()) {
            return $this->response(['ok' => false], 410);
        }
        try {
            $grant = Cache::pull($key);
            $service = is_array($grant) ? Service::find($grant['service'] ?? 0) : null;
            $instance = $service ? CloudInstance::where('service_id', $service->id)->first() : null;
            if (! is_array($grant) || ($grant['expires'] ?? 0) <= now()->timestamp
                || ! $service || ! $instance || ! $this->enabledFor($service) || ! $this->eligible($service)
                || ($grant['customer'] ?? null) !== (int) $service->customer_id
                || ($grant['instance'] ?? null) !== (int) $instance->id
                || ($grant['generation'] ?? 'initial') !== ArvanReinstall::consoleGeneration($instance)
                || ($grant['ref'] ?? null) !== $instance->provider_ref) {
                return $this->response(['ok' => false], 410);
            }
            if ($action === 'redeem') {
                $session = bin2hex(random_bytes(32));
                Cache::put($this->key('session', $session), $grant, max(1, $grant['expires'] - now()->timestamp));

                return $this->response(['session' => $session]);
            }
            $upstream = $this->validateUrl(Crypt::decryptString($grant['url']), explode(':', $instance->provider_ref, 2)[0]);
            // Set only after the exact path is observed in a successful provider handshake.
            $path = $this->configuredSocketPath();
            if ($path === null) {
                return $this->response(['ok' => false], 503);
            }

            return $this->response($upstream + ['path' => str_replace('/ir-tbz-sh1/', '/'.$upstream['region'].'/', $path)]);
        } finally {
            $lock->release();
        }
    }

    private function validateUrl(string $url, string $region): array
    {
        $parts = parse_url($url);
        parse_str((string) ($parts['query'] ?? ''), $query);
        $token = $query['token'] ?? null;
        abort_unless(($parts['scheme'] ?? '') === 'https' && ($parts['host'] ?? '') === 'console.arvaniaas.ir'
            && preg_match('/\Air-[a-z0-9]+-[a-z0-9]+\z/', $region) === 1
            && ($parts['path'] ?? '') === '/'.$region.'/vnc_lite.html'
            && ! isset($parts['user']) && ! isset($parts['pass']) && ! isset($parts['port'])
            && ! isset($parts['fragment']) && count($query) === 1
            && is_string($token) && preg_match('/\A[a-f0-9-]{36}\z/i', $token), 422);

        return ['region' => $region, 'token' => $token];
    }

    private function key(string $phase, string $token): string
    {
        return 'arvan-console-worker:'.$phase.':'.hash('sha256', $token);
    }

    private function response(array $data, int $status = 200): JsonResponse
    {
        // Deliberately exclude request bodies, tokens, URLs, signatures and guest data.
        \Illuminate\Support\Facades\Log::build([
            'driver' => 'daily', 'path' => storage_path('logs/arvan-console-diagnostics.log'),
            'level' => 'info', 'days' => 3, 'permission' => 0640, 'locking' => true,
        ])->info('arvan_console_broker_result', ['status' => $status]);
        return response()->json($data, $status)->header('Cache-Control', 'no-store, private')
            ->header('Referrer-Policy', 'no-referrer');
    }
}
