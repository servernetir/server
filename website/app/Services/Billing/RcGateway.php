<?php

namespace App\Services\Billing;

use App\Models\Setting;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

final class RcGateway
{
    private function call(string $endpoint, array $args = [], bool $write = false, #[\SensitiveParameter] ?string $token = null): array
    {
        $token ??= Setting::getSecret('rclicense_token');
        RcCatalog::check(is_string($token) && preg_match('/^[A-Za-z0-9_-]{32}$/D', $token) === 1);
        $url = 'https://rclicense.net/api/v1/?endpoint='.$endpoint;
        try {
            $client = Http::acceptJson()->withHeaders(['X-API-Key'=>$token])
                ->withoutRedirecting()->connectTimeout(3)->timeout($write ? 25 : 8);
            // No retries. A timeout may have consumed money at the supplier.
            $response = $write ? $client->asForm()->post($url, $args) : $client->get('https://rclicense.net/api/v1/', ['endpoint'=>$endpoint] + $args);
            $body = $response->json();
            RcCatalog::check($response->ok() && ($body['success'] ?? false) === true
                && ($body['currency'] ?? 'USD') === 'USD' && ($body['data']['currency'] ?? 'USD') === 'USD');
            return $body;
        } catch (Throwable) {
            throw new RuntimeException('Supplier response could not be verified');
        }
    }

    public function inspect(#[\SensitiveParameter] ?string $token = null): int
    {
        return RcCatalog::verify($this->call('products', token: $token), $this->call('bundles', token: $token),
            $this->call('balance', token: $token));
    }

    private static function id(mixed $value): int
    {
        RcCatalog::check(is_int($value) && $value > 0);
        return $value;
    }

    private static function date(mixed $date): CarbonImmutable
    {
        RcCatalog::check(is_string($date) && preg_match('/^\d{4}-\d\d-\d\d \d\d:\d\d:\d\d$/D', $date) === 1);
        $parsed = CarbonImmutable::createFromFormat('!Y-m-d H:i:s', $date, 'UTC');
        RcCatalog::check($parsed->format('Y-m-d H:i:s') === $date);
        return $parsed;
    }

    private function confirm(int $id, string $product, string $ip, string $expiry, bool $before = false): void
    {
        $data = $this->call('license.info', ['license_id'=>$id])['data'] ?? [];
        RcCatalog::check(($data['license_id'] ?? $data['id'] ?? null) === $id
            && strtolower($data['api_name'] ?? '') === $product
            && ($data['ip_address'] ?? null) === $ip
            && ($data['expires_at'] ?? null) === $expiry
            && in_array($data['auto_renew'] ?? null, [0, '0', false], true)
            && in_array(strtolower($data['status'] ?? ''), $before ? ['active','expired'] : ['active'], true));
    }

    public function preflight(array $job): void
    {
        $balance = $this->inspect();
        \Illuminate\Support\Facades\Cache::put('rclicense.available', $balance, 900);
        RcCatalog::check($balance >= $job['cost']);
        if (!isset($job['remote'])) return;
        $remote = $job['remote'];
        RcCatalog::check(self::date($remote['expiry'])->lte(now('UTC')->addDays(7)));
        foreach ($remote['children'] as $name=>$id) {
            $this->confirm($id, $name, $job['ip'], $remote['expiry'], true);
        }
    }

    /** Never return raw license keys, installation commands, or provider response bodies. */
    public function issue(array $job): array
    {
        $offer = RcCatalog::OFFERS[$job['sku']];
        $pack = !isset($offer[2]);
        $kind = $pack ? 'bundle' : 'license';
        $idKey = $pack ? 'bundle_license_id' : 'license_id';
        $renew = isset($job['remote']);
        $args = $renew ? [$idKey=>$job['remote']['id']]
            : [($pack ? 'bundle_id' : 'product_id')=>$offer[0], 'ip_address'=>$job['ip']];
        $body = $this->call($kind.($renew ? '.renew' : '.register'), $args + ['cycle_id'=>$job['months']], true);
        $data = $body['data'] ?? [];
        $id = self::id($data[$idKey] ?? null);
        RcCatalog::check(($body['currency'] ?? $data['currency'] ?? null) === 'USD'
            && RcCatalog::cents($data['price'] ?? null) === $job['cost']
            && ($data['failed_products'] ?? []) === []);
        $expiry = $renew ? ($data['new_expiry'] ?? null) : ($data['expires_at'] ?? null);
        $date = self::date($expiry);
        $anchor = CarbonImmutable::now('UTC');
        if ($renew) {
            $anchor = $anchor->max(self::date($job['remote']['expiry']));
            RcCatalog::check($id === $job['remote']['id'] && $expiry > $job['remote']['expiry']);
            $children = $job['remote']['children'];
        } else {
            RcCatalog::check(($data['ip_address'] ?? null) === $job['ip']);
            $children = [];
            if ($pack) {
                foreach ($data['licenses'] ?? [] as $row) {
                    $name = strtolower($row['product_name'] ?? '');
                    RcCatalog::check(!isset($children[$name]));
                    $children[$name] = self::id($row['license_id'] ?? null);
                }
            } else {
                $children[$offer[2]] = $id;
            }
        }
        ksort($children);
        RcCatalog::check(array_keys($children) === RcCatalog::members($job['sku'])
            && count($children) === count(array_unique($children))
            && $date->isFuture() && abs($anchor->addMonthsNoOverflow($job['months'])->diffInHours($date)) <= 48);
        // ServerNet controls renewal after payment. Never authorize provider-initiated debits.
        $this->call($kind.'.auto_renew', [$idKey=>$id, 'auto_renew'=>0], true);
        foreach ($children as $name=>$child) $this->confirm($child, $name, $job['ip'], $expiry);
        return compact('id', 'expiry', 'children');
    }
}
