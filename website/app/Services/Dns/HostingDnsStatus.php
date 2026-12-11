<?php

namespace App\Services\Dns;

use App\Models\Service;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class HostingDnsStatus
{
    public function expected(Service $service): array
    {
        if ($service->server?->type === 'plesk' && ($service->provision_meta['dns_preserved'] ?? false)
            && is_array($service->provision_meta['dns_nameservers'] ?? null)) {
            return $this->names($service->provision_meta['dns_nameservers']);
        }
        return $this->names(explode(',', preg_replace('/[\s;]+/', ',', (string) $service->server?->nameservers)));
    }

    public function check(Service $service, bool $refresh = false): array
    {
        $domain = $this->name((string) $service->domain);
        $expected = $this->expected($service);
        $base = ['domain' => $domain, 'expected' => $expected, 'current' => [], 'checked_at' => null];
        if ($domain === null) {
            return $base + ['status' => 'unknown'];
        }
        // Free subdomains are managed centrally; do not suggest changing parent NS.
        $zone = $this->name((string) config('servernet.subdomain_zone', 'servernet.cloud'));
        if ($zone && str_ends_with($domain, '.'.$zone)) {
            return $base + ['status' => 'managed'];
        }
        if (count($expected) < 2) {
            return $base + ['status' => 'unconfigured'];
        }
        // Changed hosting server settings invalidate the comparison immediately.
        $key = 'hosting-dns:v1:'.hash('sha256', $domain.'|'.implode(',', $expected));
        if ($refresh) {
            Cache::forget($key);
        }
        return Cache::remember($key, 60, function () use ($domain, $expected, $base) {
            try {
                $response = Http::acceptJson()->connectTimeout(2)->timeout(5)
                    ->withOptions(['allow_redirects' => false])
                    ->get('https://dns.google/resolve', ['name' => $domain, 'type' => 'NS', 'edns_client_subnet' => '0.0.0.0/0']);
                $data = $response->json();
                if (! $response->successful() || ! is_array($data) || ! isset($data['Status'])
                    || ! in_array($data['Status'], [0, 3], true) || ($data['TC'] ?? false)) {
                    return $base + ['status' => 'unknown'];
                }
                $answers = array_filter((array) ($data['Answer'] ?? []), fn ($r) => is_array($r)
                    && ($r['type'] ?? null) === 2 && $this->name((string) ($r['name'] ?? '')) === $domain);
                $current = $this->names(array_column($answers, 'data'));
                return array_replace($base, ['current' => $current, 'checked_at' => now()->toIso8601String(),
                    'status' => $current === [] ? 'missing' : ($current === $expected ? 'correct' : 'mismatch')]);
            } catch (\Throwable) {
                return $base + ['status' => 'unknown'];
            }
        });
    }

    private function names(array $names): array
    {
        $result = array_values(array_unique(array_filter(array_map(fn ($n) => $this->name((string) $n), $names))));
        sort($result);
        return $result;
    }

    private function name(string $name): ?string
    {
        $name = strtolower(rtrim(trim($name), '.'));
        if ($name === '') {
            return null;
        }
        if (function_exists('idn_to_ascii')) {
            $name = idn_to_ascii($name, IDNA_DEFAULT, INTL_IDNA_VARIANT_UTS46) ?: '';
        }
        return strlen($name) <= 253 && preg_match('/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?$/D', $name) ? $name : null;
    }
}
