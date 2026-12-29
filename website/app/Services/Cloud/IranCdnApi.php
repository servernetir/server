<?php

declare(strict_types=1);

namespace App\Services\Cloud;

use App\Models\CdnZone;
use App\Models\Customer;
use App\Models\IranEdgeOrder;
use App\Models\Setting;
use App\Services\Dns\DelegationInspector;
use App\Services\Dns\DomainName;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

/**
 * CDN 4.0, single-host partial setup. The only billable write is made once
 * inside the worker's paid claim. A pre-existing zone is never adopted.
 */
class IranCdnApi
{
    private const API = 'https://napi.arvancloud.ir/cdn/4.0/';
    private const UUID = '/\A[a-f0-9]{8}(?:-[a-f0-9]{4}){3}-[a-f0-9]{12}\z/i';

    private static function check(bool $ok): void
    {
        if (! $ok) {
            throw new RuntimeException('CDN verification unavailable.');
        }
    }

    private static function ipv4(mixed $ip): bool
    {
        return is_string($ip) && filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_GLOBAL_RANGE) === $ip;
    }

    private static function aliasBase(): string
    {
        $alias = config('iran_edge.cdn_alias');
        self::check(is_string($alias) && preg_match('/\A[a-z0-9][a-z0-9-]{0,61}[a-z0-9]\.servernet\.cloud\z/', $alias) === 1
            && $alias !== config('edge.edge_suffix', 'edge.servernet.cloud'));
        return $alias;
    }

    private static function dynamic(): bool
    {
        return config('iran_edge.cdn_dynamic') === true;
    }

    public function alias(IranEdgeOrder $order): string
    {
        self::check($order->sku === 'cdn' && preg_match('/\A[a-f0-9]{32}\z/', (string) $order->request_id) === 1);
        $prefix = self::dynamic() ? 'e-'.substr($order->request_id, 0, 20).'.' : '';
        return $prefix.self::aliasBase();
    }

    private static function glue(): array
    {
        $ips = config('iran_edge.cdn_glue');
        self::check(is_array($ips) && array_is_list($ips) && $ips && count($ips) <= 16);
        foreach ($ips as $ip) {
            self::check(self::ipv4($ip));
        }
        self::check(count(array_unique($ips)) === count($ips));
        sort($ips);
        return $ips;
    }

    private static function ceiling(): int
    {
        $max = config('iran_edge.cdn_max_cost_irt');
        self::check((is_int($max) || is_string($max)) && preg_match('/\A[1-9][0-9]{0,8}\z/', (string) $max) === 1
            && (int) $max <= IranEdgeSales::unit('cdn'));
        return (int) $max;
    }

    public function ready(): bool
    {
        try {
            // Enable only after accepting the contract's usage and expiry terms.
            if (config('iran_edge.cdn_enabled') !== true || ! class_exists(DelegationInspector::class)
                || ! class_exists(DomainName::class) || ! class_exists(CdnZone::class)) {
                return false;
            }
            self::aliasBase();
            if (self::dynamic()) {
                self::check(class_exists(IranEdgeAlias::class));
            } else {
                self::glue();
            }
            self::ceiling();
            return filled(Setting::getSecret('arvan_api_token'));
        } catch (Throwable) {
            return false;
        }
    }

    private static function parent(string $domain): string
    {
        self::check(strlen($domain) <= 238 && DomainName::normalize($domain) === $domain
            && preg_match('/\.[a-z]{2,63}\z/', $domain) === 1
            && ! preg_match('/\.(?:test|invalid|example|localhost|local|internal|onion|arpa)\z/', $domain));
        $parent = CdnZone::registrable($domain);
        self::check(is_string($parent) && $domain !== $parent && explode('.', $domain, 2)[1] === $parent
            && ! in_array($parent, ['servernet.cloud', 'servernet.ir', 'arvancloud.ir', 'arvancdn.ir'], true));
        return $parent;
    }

    private static function proof(int $id, string $domain, int $day): string
    {
        $key = config('app.key');
        self::check($id > 0 && is_string($key) && $key !== '');
        return 'servernet-cdn='.hash_hmac('sha256', "cdn-v1|$id|$domain|$day", $key);
    }

    /** Publish at _servernet-cdn.<host>. Yesterday is accepted across the UTC date boundary. */
    public function challenge(Customer $owner, string $domain): string
    {
        self::parent($domain);
        return self::proof((int) $owner->id, $domain, intdiv(now()->timestamp, 86400));
    }

    private static function target(array $input): array
    {
        $domain = $input['domain'] ?? null;
        $origin = $input['origin'] ?? null;
        self::check(is_string($domain) && self::ipv4($origin) && (self::dynamic() || ! in_array($origin, self::glue(), true)));
        return [$domain, $origin, self::parent($domain)];
    }

    private static function addresses(string $zone, string $host): array
    {
        $dns = app(DelegationInspector::class);
        $r = $dns->queryAuthoritative($zone, $host, 'A');
        self::check(($r['ok'] ?? false) === true && ($r['rcode'] ?? '') === 'NOERROR'
            && is_array($r['records'] ?? null) && count($r['records']) > 0);
        $ips = [];
        foreach ($r['records'] as $record) {
            self::check(($record['name'] ?? null) === $host && ($record['type'] ?? null) === 'A'
                && self::ipv4($record['data'] ?? null));
            $ips[] = $record['data'];
        }
        sort($ips);
        return $ips;
    }

    private static function checkAlias(): void
    {
        self::check(self::addresses('servernet.cloud', self::aliasBase()) === self::glue());
        $v6 = app(DelegationInspector::class)->queryAuthoritative('servernet.cloud', self::aliasBase(), 'AAAA');
        self::check(($v6['ok'] ?? false) === true && ($v6['rcode'] ?? '') === 'NOERROR' && ($v6['records'] ?? null) === []);
    }

    /** Untrusted names are validated DNS labels. No connection is made to an origin. */
    private function call(string $method, string $path, array $params = []): object
    {
        $key = Setting::getSecret('arvan_api_token');
        self::check(filled($key));
        $query = $method === 'GET';
        $expected = $method === 'POST' && ! str_ends_with($path, '/hold') ? 201 : 200;
        try {
            $r = Http::acceptJson()->withHeaders(['Authorization' => $key])->withoutRedirecting()
                ->connectTimeout(3)->timeout(9)->send($method, self::API.$path,
                    $params ? [($query ? 'query' : 'json') => $params] : []);
            $raw = $r->object();
        } catch (Throwable) {
            throw new RuntimeException('CDN request unconfirmed.');
        }
        self::check($r->status() === $expected && is_object($raw) && empty($raw->errors) && empty($raw->error));
        return $raw;
    }

    private function rows(string $path, array $query = []): array
    {
        $r = $this->call('GET', $path, $query);
        self::check(is_array($r->data ?? null) && ($r->meta->total ?? null) === count($r->data)
            && ($r->meta->current_page ?? null) === 1 && ($r->meta->last_page ?? null) === 1
            && empty($r->links->next) && empty($r->links->prev));
        foreach ($r->data as $row) {
            self::check(is_object($row) && self::id($row->id ?? null));
        }
        return $r->data;
    }

    private static function id(mixed $id): bool
    {
        return is_string($id) && preg_match(self::UUID, $id) === 1;
    }

    private function price(): void
    {
        $data = $this->call('GET', 'plans')->data ?? null;
        self::check(($data->currency->key ?? null) === 'irr' && ($data->currency->label ?? null) === 'T'
            && is_array($data->plans ?? null));
        $plans = array_filter($data->plans, fn ($p) => ($p->key ?? null) === 'growth' && ($p->plan_duration ?? null) === 0);
        self::check(count($plans) === 1);
        $plan = reset($plans);
        self::check(is_int($plan->monthly_cost ?? null) && $plan->monthly_cost > 0
            && $plan->monthly_cost <= self::ceiling());
    }

    public function preflight(Customer $owner, array $input, ?IranEdgeOrder $renew = null): void
    {
        self::check($this->ready());
        [$domain, , $parent] = self::target($input);
        if ($renew) {
            self::check($renew->sku === 'cdn' && $renew->customer_id === (int) $owner->id
                && $renew->input === $input && $renew->usable() && self::id($renew->resource_id));
        }
        if (! $renew || ! self::dynamic() || ! $this->pointsHere($parent, $domain, $renew)) {
            $txt = app(DelegationInspector::class)->authoritativeTxt($parent, '_servernet-cdn.'.$domain);
            $day = intdiv(now()->timestamp, 86400);
            self::check(($txt['ok'] ?? false) === true && ($txt['answered'] ?? 0) > 0
                && is_array($txt['values'] ?? null)
                && (in_array(self::proof((int) $owner->id, $domain, $day), $txt['values'], true)
                    || in_array(self::proof((int) $owner->id, $domain, $day - 1), $txt['values'], true)));
        }
        if (! self::dynamic()) {
            self::checkAlias();
        }
        $this->price();
        if (! $renew) {
            self::check($this->rows('domains', ['search' => $domain]) === []);
        }
    }

    private function pointsHere(string $parent, string $domain, IranEdgeOrder $order): bool
    {
        $r = app(DelegationInspector::class)->queryAuthoritative($parent, $domain, 'CNAME');
        $rows = $r['records'] ?? null;
        return ($r['ok'] ?? false) === true && ($r['rcode'] ?? '') === 'NOERROR'
            && is_array($rows) && count($rows) === 1 && ($rows[0]['name'] ?? null) === $domain
            && ($rows[0]['type'] ?? null) === 'CNAME' && is_string($rows[0]['data'] ?? null)
            && strtolower(rtrim($rows[0]['data'], '.')) === $this->alias($order);
    }

    private static function sameDomain(mixed $row, string $domain, string $id): bool
    {
        return is_object($row) && self::id($id) && ($row->id ?? null) === $id && ($row->name ?? null) === $domain
            && ($row->domain ?? $domain) === $domain && ($row->type ?? null) === 'partial'
            && ($row->plan_level ?? null) === 2 && ($row->plan_duration ?? null) === 0
            && in_array($row->status ?? null, ['initializing', 'pending', 'active'], true)
            && ($row->transfer ?? null) === null;
    }

    private function zone(string $domain, string $id): object
    {
        $row = $this->call('GET', 'domains/'.$domain)->data ?? null;
        self::check(self::sameDomain($row, $domain, $id) && is_array($row->restriction ?? null));
        return $row;
    }

    private static function providerTarget(object $zone): string
    {
        self::check(is_string($zone->cname_target ?? null)
            && preg_match('/\A[a-f0-9]{32}\.cname\.arvancdn\.ir\.?\z/i', $zone->cname_target) === 1);
        return strtolower(rtrim($zone->cname_target, '.'));
    }

    private function aliasOk(IranEdgeOrder $order, string $target, bool $create): bool
    {
        if (self::dynamic()) {
            $service = app(IranEdgeAlias::class);
            return $create ? $service->ensure($order, $target) : $service->matches($order, $target);
        }
        self::checkAlias();
        return self::addresses('arvancdn.ir', $target) === self::glue();
    }

    private static function custom(object $zone, string $expected): bool
    {
        return is_string($zone->custom_cname ?? null)
            && strtolower(rtrim($zone->custom_cname, '.')) === $expected;
    }

    /** Reject imported wildcard or alias routes and any other origin for this hostname. */
    private function origin(string $domain): ?object
    {
        $a = null;
        foreach ($this->rows('domains/'.$domain.'/dns-records') as $row) {
            self::check(is_string($row->name ?? null) && is_string($row->type ?? null));
            $type = strtolower($row->type);
            if (in_array($type, ['txt', 'ns', 'soa', 'caa', 'mx'], true)) {
                continue;
            }
            self::check($a === null && $row->name === '@' && $type === 'a');
            $a = $row;
        }
        return $a;
    }

    private static function exactOrigin(?object $record, string $origin): bool
    {
        return $record && ($record->cloud ?? false) === true && ($record->upstream_https ?? '') === 'https'
            && is_array($record->value ?? null) && count($record->value) === 1
            && ($record->value[0]->ip ?? null) === $origin
            && in_array($record->value[0]->port ?? null, [null, 443], true);
    }

    /**
     * Sales checks live ownership, quota, price and the unique wallet debit
     * immediately before entering this method. No automatic HTTP write retries.
     */
    public function create(IranEdgeOrder $order): ?string
    {
        self::check($this->ready() && $order->sku === 'cdn' && $order->state === 'creating'
            && $order->payment_entry_id && ! $order->refund_entry_id && ! $order->invoice_id
            && $order->resource_id === null && $order->unit_irt === IranEdgeSales::unit('cdn'));
        [$domain, $origin] = self::target($order->input);
        $alias = $this->alias($order);
        $zone = $this->call('POST', 'domains/dns-service', [
            'domain' => $domain, 'domain_type' => 'partial', 'plan_level' => 2, 'import_dns_records' => false,
        ])->data ?? null;
        $id = $zone->id ?? null;
        if (! self::id($id) || ! self::sameDomain($zone, $domain, $id)) {
            return null;
        }
        // Preserve the returned ID even if one of the setup responses is lost.
        // Reconciliation may verify this resource, never issue a second create.
        try {
            $current = $this->zone($domain, $id);
            self::check($current->restriction === [] && in_array($current->custom_cname ?? null, [null, ''], true));
            $target = self::providerTarget($current);
            self::check($this->origin($domain) === null && $this->aliasOk($order, $target, true));
            $custom = $this->call('PUT', 'domains/'.$domain.'/cname-setup/custom', ['address' => $alias])->data ?? null;
            self::check(self::sameDomain($custom, $domain, $id) && self::custom($custom, $alias));
            $this->call('POST', 'domains/'.$domain.'/dns-records', [
                'type' => 'a', 'name' => '@', 'ttl' => 120, 'cloud' => true,
                'upstream_https' => 'https', 'value' => [['ip' => $origin]],
            ]);
        } catch (Throwable) {
            return $id;
        }
        return $id;
    }

    /** Ready to delegate is distinct from traffic activation and TLS issuance. */
    public function receipt(IranEdgeOrder $order): ?string
    {
        if ($order->sku !== 'cdn' || ! self::id($order->resource_id)
            || ! in_array($order->state, ['creating', 'active'], true)) {
            return null;
        }
        try {
            [$domain, $origin] = self::target($order->input);
            $zone = $this->zone($domain, $order->resource_id);
            self::check($zone->restriction === [] && in_array($zone->status, ['pending', 'active'], true)
                && self::custom($zone, $this->alias($order))
                && self::exactOrigin($this->origin($domain), $origin)
                && $this->aliasOk($order, self::providerTarget($zone), false));
            return $order->resource_id;
        } catch (Throwable) {
            return null;
        }
    }

    /** Never delete a customer zone or expose the origin by disabling the proxy. */
    public function expire(IranEdgeOrder $order): bool
    {
        if ($order->sku !== 'cdn' || $order->state !== 'expiring' || ! $order->paid_until?->isPast()
            || ! self::id($order->resource_id) || ! $order->invoice_id || $order->refund_entry_id) {
            return false;
        }
        try {
            [$domain, $origin] = self::target($order->input);
            $zone = $this->zone($domain, $order->resource_id);
            self::check(self::custom($zone, $this->alias($order)) && self::exactOrigin($this->origin($domain), $origin));
            if ($zone->restriction === []) {
                $this->call('POST', 'domains/'.$domain.'/hold');
                $zone = $this->zone($domain, $order->resource_id);
            }
            // OAS documents service suspension, not cessation of billing.
            return in_array('paused', $zone->restriction, true)
                && config('iran_edge.cdn_hold_stops_billing') === true;
        } catch (Throwable) {
            return false;
        }
    }
}
