<?php

declare(strict_types=1);

namespace App\Services\Cloud;

use App\Models\IranEdgeOrder;
use App\Models\Setting;
use App\Services\Dns\DelegationInspector;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/** Create only unused, per-order ServerNet aliases. Never edit, delegate or delete another record. */
class IranEdgeAlias
{
    private static function check(bool $valid): void
    {
        if (!$valid) { throw new RuntimeException('Unverified edge entry.'); }
    }

    public function configured(): bool
    {
        return config('iran_edge.cdn_alias') === 'cdn-ir.servernet.cloud'
            && preg_match('/^[a-f0-9]{32}$/D', (string) Setting::get('cloudflare_zone_id')) === 1
            && filled(Setting::getSecret('cloudflare_token'));
    }

    private function call(string $method, string $suffix, array $options = []): array
    {
        self::check($this->configured());
        $response = Http::acceptJson()->withToken(Setting::getSecret('cloudflare_token'))
            ->withoutRedirecting()->connectTimeout(3)->timeout(7)->send($method,
                'https://api.cloudflare.com/client/v4/zones/'.Setting::get('cloudflare_zone_id').$suffix, $options);
        self::check($response->successful() && $response->json('success') === true
            && is_array($response->json('result')));
        return $response->json();
    }

    public function verifyZone(): void
    {
        $zone = $this->call('GET','')['result'];
        self::check(($zone['name'] ?? null) === 'servernet.cloud' && ($zone['status'] ?? null) === 'active'
            && ($zone['id'] ?? null) === Setting::get('cloudflare_zone_id'));
    }

    private function identity(IranEdgeOrder $row, string $target): array
    {
        self::check($row->sku === 'cdn' && in_array($row->state,['creating','active'],true)
            && (int) $row->payment_entry_id > 0 && !$row->refund_entry_id && config('iran_edge.cdn_dynamic') === true
            && preg_match('/^[a-f0-9]{32}$/D', (string) $row->request_id) === 1);
        $target = strtolower(rtrim($target,'.'));
        self::check(preg_match('/^[a-f0-9]{32}\.cname\.arvancdn\.ir$/D', $target) === 1);
        $name = 'e-'.substr($row->request_id,0,20).'.cdn-ir.servernet.cloud';
        $r = app(DelegationInspector::class)->queryAuthoritative('arvancdn.ir', $target, 'A');
        self::check(($r['ok'] ?? false) === true && ($r['rcode'] ?? '') === 'NOERROR' && !empty($r['records']));
        $ips = [];
        foreach ($r['records'] as $entry) {
            $ip = $entry['data'] ?? null;
            self::check(($entry['name'] ?? null) === $target && ($entry['type'] ?? null) === 'A'
                && is_string($ip) && filter_var($ip,FILTER_VALIDATE_IP,FILTER_FLAG_GLOBAL_RANGE | FILTER_FLAG_IPV4)
                && $ip !== ($row->input['origin'] ?? ''));
            $ips[] = $ip;
        }
        sort($ips);
        self::check(count($ips) <= 8 && count($ips) === count(array_unique($ips)));
        return [$name, $ips];
    }

    private function records(string $name): array
    {
        $result = $this->call('GET','/dns_records',['query'=>['name'=>$name,'per_page'=>100]]);
        $rows = $result['result'];
        self::check(array_is_list($rows) && ($result['result_info']['total_count'] ?? null) === count($rows));
        return $rows;
    }

    public function ensure(IranEdgeOrder $row, string $target): bool
    {
        self::check($row->state === 'creating');
        $this->verifyZone();
        [$name, $ips] = $this->identity($row,$target);
        self::check($this->records($name) === []);
        foreach ($ips as $ip) {
            $item = $this->call('POST','/dns_records',['json'=>[
                'name'=>$name, 'content'=>$ip,'type'=>'A','proxied'=>false,'ttl'=>300,
                'comment'=>'ServerNet managed CDN',
            ]])['result'];
            self::check(($item['name'] ?? null) === $name && ($item['content'] ?? null) === $ip
                && ($item['proxied'] ?? null) === false && ($item['type'] ?? null) === 'A');
        }
        // DNS propagation can take longer than this write. Require a second,
        // independent authoritative check when confirming the delivery receipt.
        return $this->recordsMatch($name, $ips);
    }

    public function matches(IranEdgeOrder $row, string $target): bool
    {
        [$name,$ips] = $this->identity($row,$target);
        if (!$this->recordsMatch($name, $ips)) { return false; }
        $resolver = app(DelegationInspector::class);
        $a = $resolver->queryAuthoritative('servernet.cloud', $name, 'A');
        $v6 = $resolver->queryAuthoritative('servernet.cloud', $name, 'AAAA');
        foreach ([$a, $v6] as $answer) {
            if (($answer['ok'] ?? false) !== true || ($answer['rcode'] ?? '') !== 'NOERROR'
                || !is_array($answer['records'] ?? null)) { return false; }
        }
        if ($v6['records'] !== []) { return false; }
        $addresses = [];
        foreach ($a['records'] as $entry) {
            if (($entry['name'] ?? null) !== $name || ($entry['type'] ?? null) !== 'A') { return false; }
            $addresses[] = $entry['data'] ?? null;
        }
        sort($addresses);
        return $addresses === $ips;
    }

    private function recordsMatch(string $name, array $ips): bool
    {
        $actual = [];
        foreach ($this->records($name) as $record) {
            self::check(($record['name'] ?? null) === $name && ($record['type'] ?? null) === 'A'
                && ($record['proxied'] ?? null) === false);
            $actual[] = $record['content'] ?? '';
        }
        sort($actual);
        return $ips === $actual;
    }
}
