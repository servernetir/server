<?php

namespace App\Services\Notify\BrowserPush;

use App\Models\BrowserPushSubscription;
use App\Models\Customer;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Cookie;

final class BrowserPushSubscriptions
{
    public const COOKIE = '__Host-snet_browser_push';

    public function deviceToken(Request $request): ?string
    {
        $token = $request->cookie(self::COOKIE);

        return is_string($token) && preg_match('/^[a-f0-9]{64}$/D', $token) ? $token : null;
    }

    public function cookie(string $token): Cookie
    {
        // Explicit null domain matters: this cookie must not use a shared
        // session-domain default or be readable by JavaScript.
        return new Cookie(self::COOKIE, $token, now()->addYear(), '/', null, true, true, false, Cookie::SAMESITE_LAX);
    }

    private function forDevice(string $token)
    {
        return BrowserPushSubscription::query()->where('device_hash', hash('sha256', $token));
    }

    public function status(Customer $customer, ?string $token): array
    {
        $enabled = BrowserPushSubscription::query()
            ->where('customer_id', $customer->id)
            ->where('session_version', (int) $customer->session_version)
            ->where('expires_at', '>', now());
        $current = $token === null ? null : (clone $enabled)
            ->where('device_hash', hash('sha256', $token))->first(['endpoint_hash']);

        return [
            'active' => $current !== null,
            'fingerprint' => $current?->endpoint_hash,
            'devices' => $enabled->count(),
        ];
    }

    /** The caller has validated the subscription and obtained an explicit user gesture. */
    public function enroll(Customer $customer, array $subscription, string $token, string $locale, ?int $expirationTime): void
    {
        $deviceHash = hash('sha256', $token);
        $endpointHash = hash('sha256', $subscription['endpoint']);
        $expires = now()->addDays((int) config('browser-push.consent_days', 365));
        if ($expirationTime !== null) {
            $browserExpiry = now()->setTimestamp(intdiv($expirationTime, 1000));
            if ($browserExpiry->isPast()) {
                throw new DomainException('expired');
            }
            if ($browserExpiry->lt($expires)) {
                $expires = $browserExpiry;
            }
        }

        DB::transaction(function () use ($customer, $subscription, $deviceHash, $endpointHash, $locale, $expires) {
            $currentCustomer = Customer::query()->whereKey($customer->id)->lockForUpdate()->firstOrFail();
            if (! $currentCustomer->isActive()
                || (int) $currentCustomer->session_version !== (int) $customer->session_version) {
                throw new DomainException('session_revoked');
            }

            $device = BrowserPushSubscription::query()->where('device_hash', $deviceHash)->lockForUpdate()->first();
            $endpoint = BrowserPushSubscription::query()->where('endpoint_hash', $endpointHash)->lockForUpdate()->first();
            if ($endpoint !== null && $endpoint->device_hash !== $deviceHash) {
                // An endpoint alone is not proof of ownership of another device.
                throw new DomainException('subscription_conflict');
            }

            if ($device !== null && ((int) $device->customer_id !== (int) $customer->id
                || $device->endpoint_hash !== $endpointHash
                || $device->session_version !== (int) $customer->session_version
                || $device->expires_at->isPast())) {
                // Re-enrollment with a changed endpoint/account gets a new row,
                // so queued deliveries cannot follow a reassigned browser.
                $device->delete();
                $device = null;
            }

            BrowserPushSubscription::query()->where('customer_id', $customer->id)
                ->where('session_version', '!=', (int) $customer->session_version)->delete();

            if ($device === null && BrowserPushSubscription::query()
                ->where('customer_id', $customer->id)->where('expires_at', '>', now())->count()
                >= (int) config('browser-push.max_devices', 10)) {
                throw new DomainException('device_limit');
            }

            $data = [
                'customer_id' => $customer->id,
                'device_hash' => $deviceHash,
                'endpoint_hash' => $endpointHash,
                'subscription' => $subscription,
                'session_version' => (int) $customer->session_version,
                'locale' => BrowserPushConfig::locale($locale),
                'consented_at' => $device?->consented_at ?? now(),
                'expires_at' => $expires,
            ];
            $device === null ? BrowserPushSubscription::create($data) : $device->update($data);
        });
    }

    public function revoke(Customer $customer, ?string $token, bool $all = false): void
    {
        if ($all) {
            DB::transaction(function () use ($customer) {
                Customer::query()->whereKey($customer->id)->lockForUpdate()->firstOrFail();
                BrowserPushSubscription::query()->where('customer_id', $customer->id)->delete();
            });
        } elseif ($token !== null) {
            $this->forDevice($token)->where('customer_id', $customer->id)->delete();
        }
    }

    /**
     * Login on a shared device revokes a previous account's association.
     * Logout also revokes this device, even when logout is caused by session moderation.
     */
    public function authChanged(Request $request, ?Customer $customer, bool $logout): void
    {
        $token = $this->deviceToken($request);
        if ($token === null) {
            return;
        }

        try {
            if (! BrowserPushConfig::installed()) {
                return;
            }
            $query = $this->forDevice($token);
            if (! $logout && $customer !== null) {
                $query->where(function ($query) use ($customer) {
                    $query->where('customer_id', '!=', $customer->id)
                        ->orWhere('session_version', '!=', (int) $customer->session_version);
                });
            }
            $query->delete();
        } catch (\Throwable) {
            // Do not log credentials, exceptions or request data, or break logout.
            BrowserPushOutbox::note('browser_push_device_revocation_failed');
        }
    }
}
