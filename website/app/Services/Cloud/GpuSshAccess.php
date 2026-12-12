<?php

namespace App\Services\Cloud;

use App\Models\ActivityLog;
use App\Models\Service;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

/**
 * Short, service-scoped customer authorization. Only an OpenSSH SHA256
 * fingerprint is accepted. No change to a user's saved VPS keys or provider keys.
 */
final class GpuSshAccess
{
    private const SHA = '~\ASHA256:[A-Za-z0-9+/]{43}\z~';

    private static function eligible(Service $s): bool
    {
        $broker = base64_decode((string) config('gpu_ssh.broker_verify_key'), true);
        $host = (string) config('gpu_ssh.host');
        $port = (string) config('gpu_ssh.port');

        return in_array((string) $s->id, explode(',', (string) config('gpu_ssh.services')), true)
            && preg_match('~\A[a-z0-9][a-z0-9-]{0,60}\.servernet\.cloud\z~', $host)
            && preg_match('/\A[1-9][0-9]{0,4}\z/', $port) && (int) $port <= 65535
            && preg_match(self::SHA, (string) config('gpu_ssh.host_pin'))
            && is_string($broker) && strlen($broker) === 32
            && function_exists('sodium_crypto_sign_verify_detached')
            && $s->customer?->status === 'active'
            && GpuWorkspace::origin($s, $s->cloudInstance) !== null;
    }

    private static function cacheKey(Service $s): string
    {
        return 'gpu-ssh:v1:'.$s->getKey();
    }

    private static function binding(Service $s): string
    {
        return hash('sha256', implode('|', [
            $s->id, $s->customer_id, $s->cloudInstance->id, $s->cloudInstance->hostname,
            config('gpu_ssh.broker_verify_key'), config('gpu_ssh.host_pin'),
        ]));
    }

    private static function active(Service $s): ?array
    {
        $grant = Cache::get(self::cacheKey($s));

        return is_array($grant) && ($grant['expires'] ?? 0) > time()
            && ($grant['binding'] ?? null) === self::binding($s) ? $grant : null;
    }

    public static function panel(Service $s): ?array
    {
        if (Auth::guard('customer')->id() !== $s->customer_id || session()->has('impersonator_id')
            || ! self::eligible($s)) {
            return null;
        }
        $grant = self::active($s);

        return [
            'address' => 'gpu-'.$s->id.'@'.config('gpu_ssh.host'),
            'port' => (int) config('gpu_ssh.port'), 'pin' => config('gpu_ssh.host_pin'),
            'fingerprint' => $grant['fingerprint'] ?? null, 'expires' => $grant['expires'] ?? null,
        ];
    }

    public function change(Request $request, Service $service)
    {
        abort_unless(Auth::guard('customer')->id() === $service->customer_id
            && ! $request->session()->has('impersonator_id'), 404);

        $revoke = $request->input('action') === 'revoke';
        $key = self::cacheKey($service);
        if ($revoke) {
            // Revocation remains possible if the service has been suspended.
            Cache::forget($key);
        } else {
            abort_unless(self::eligible($service), 404);
            $fp = $request->input('fingerprint');
            if ($request->input('action') !== 'allow' || ! is_string($fp) || ! preg_match(self::SHA, $fp)) {
                return back()->withErrors(['gpu_ssh' => __('gpu-workspace.invalidKey')]);
            }
            if (Cache::has($key)) {
                return back()->withErrors(['gpu_ssh' => __('gpu-workspace.retry')]);
            }
            $target = app(SaladClient::class)->resolveSshTarget($service->cloudInstance);
            if (! $target || ! Cache::add($key, [
                'fingerprint' => $fp, 'binding' => self::binding($service),
                'instance' => $target['instance'], 'pin' => $target['fingerprint'],
                'expires' => time() + 3600, 'id' => bin2hex(random_bytes(16)),
            ], 3600)) {
                return back()->withErrors(['gpu_ssh' => __('gpu-workspace.retry')]);
            }
        }
        ActivityLog::forService($service, 'access', $revoke ? 'GPU terminal grant revoked.' : 'GPU terminal grant enabled for one hour.', 'customer', $request);

        return redirect(lroute('account.cloud.show', $service).'#gpu-ssh');
    }

    /** The body is a signed, fixed-format challenge. Never accept a caller-supplied host. */
    public function lease(Request $request): JsonResponse
    {
        $deny = static fn () => response()->json(['ok' => false], 403)->header('Cache-Control', 'no-store, private');

        try {
            $body = $request->getContent();
            if (strlen($body) > 180 || ! preg_match('~\Agpu-ssh-v1\n([0-9]{10})\n([0-9a-f]{32})\ngpu-([1-9][0-9]{0,17})\n(SHA256:[A-Za-z0-9+/]{43})\z~', $body, $m)
                || abs(time() - (int) $m[1]) > 25) {
                return $deny();
            }
            $sig = base64_decode((string) $request->header('X-Broker-Signature'), true);
            $verifier = base64_decode((string) config('gpu_ssh.broker_verify_key'), true);
            if (! is_string($sig) || strlen($sig) !== 64 || ! is_string($verifier) || strlen($verifier) !== 32
                || ! sodium_crypto_sign_verify_detached($sig, $body, $verifier)
                || ! Cache::add('gpu-ssh:nonce:'.$m[2], 1, 60)) {
                return $deny();
            }
            $s = Service::find($m[3]);
            if (! $s || ! self::eligible($s) || ! ($grant = self::active($s))
                || ! hash_equals($grant['fingerprint'], $m[4])) {
                return $deny();
            }
            $target = app(SaladClient::class)->resolveSshTarget($s->cloudInstance);
            $now = $s->fresh();
            if (! $target || $grant['instance'] !== $target['instance'] || $grant['pin'] !== $target['fingerprint']
                || ! $now || ! self::eligible($now) || self::active($now) !== $grant) {
                return $deny();
            }

            return response()->json([
                'nonce' => $m[2], 'service' => 'gpu-'.$m[3], 'key' => $m[4],
                'instance' => $target['instance'], 'host_key' => $target['fingerprint'],
                'address' => $target['ip'].':'.$target['port'], 'until' => min(time() + 35, $grant['expires']),
                'grant' => $grant['id'],
            ])->header('Cache-Control', 'no-store, private');
        } catch (\Throwable) {
            return $deny();
        }
    }
}
