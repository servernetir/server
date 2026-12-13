<?php

namespace App\Services\Cloud;

use App\Models\CloudInstance;
use App\Models\Service;
use App\Models\Setting;
use App\Services\Dns\CloudflareDns;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Reserves short, monotonic dcN.servernet.cloud names for new managed Fluxer instances.
 * A counter in the existing settings table survives service deletion and deploys.
 */
class CommunityHostnameAllocator
{
    public function __construct(
        private readonly CloudflareDns $dns,
        private readonly NpmClient $proxy,
    ) {}

    public function reserve(Service $service, CloudInstance $instance): ?array
    {
        if ((int) $instance->service_id !== (int) $service->id) {
            return null;
        }
        $instance->refresh();
        $existing = (array) data_get($instance->meta, 'community', []);
        if (filled($existing['hostname'] ?? null)) {
            return $existing;
        }

        $lock = Cache::lock('community-hostname-global-sequence', 90);
        if (! $lock->get()) {
            return null;
        }

        try {
            $base = strtolower(trim((string) config('community.public_domain', 'servernet.cloud'), " .\t"));
            if (! preg_match('/^(?=.{1,190}$)[a-z0-9](?:[a-z0-9.-]*[a-z0-9])?$/D', $base)) {
                return null;
            }

            for ($attempt = 0; $attempt < 50; $attempt++) {
                $number = $this->nextNumber();
                $hostname = 'dc'.$number.'.'.$base;

                // null means the provider could not confirm availability. Do
                // not burn a number during an outage; retry the same candidate.
                $dnsAvailable = $this->dns->isSubdomainAvailable($hostname);
                if ($dnsAvailable === null) { return null; }
                if (! $dnsAvailable) {
                    $this->consumeNumber($number);
                    continue;
                }

                $proxyAvailable = $this->proxy->isProxyHostnameAvailable($hostname);
                if ($proxyAvailable === null) { return null; }
                if (! $proxyAvailable) {
                    $this->consumeNumber($number);
                    continue;
                }

                if (! $this->consumeNumber($number)) {
                    continue;
                }

                $state = [
                    'hostname' => $hostname,
                    'hostname_number' => $number,
                    'state' => 'installing',
                    'nonce' => Str::random(48),
                    'password_enc' => Crypt::encryptString(Str::random(40).'9!a'),
                ];

                return DB::transaction(function () use ($instance, $state) {
                    $fresh = CloudInstance::whereKey($instance->id)->lockForUpdate()->firstOrFail();
                    $meta = (array) $fresh->meta;
                    $current = (array) data_get($meta, 'community', []);
                    if (filled($current['hostname'] ?? null)) {
                        return $current;
                    }
                    $meta['community'] = $state;
                    $fresh->update(['meta' => $meta]);
                    return $state;
                });
            }

            return null;
        } finally {
            $lock->release();
        }
    }

    private function nextNumber(): int
    {
        return DB::transaction(function () {
            $counter = Setting::whereKey('community_hostname_counter')->lockForUpdate()->first();
            if (! $counter) {
                $counter = Setting::create(['key' => 'community_hostname_counter', 'value' => '0']);
            }
            return (int) $counter->value + 1;
        });
    }

    /** Persist a collision or a successfully assigned number without skipping during provider outages. */
    private function consumeNumber(int $number): bool
    {
        return DB::transaction(function () use ($number) {
            $counter = Setting::whereKey('community_hostname_counter')->lockForUpdate()->first();
            if (! $counter) {
                $counter = Setting::create(['key' => 'community_hostname_counter', 'value' => '0']);
            }
            if ((int) $counter->value + 1 !== $number) {
                return false;
            }
            $counter->value = (string) $number;
            $counter->save();
            return true;
        });
    }
}
