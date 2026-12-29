<?php

namespace App\Services\Cloud;

use App\Models\CloudPlan;
use App\Models\Product;
use Illuminate\Support\Facades\Cache;

/** Only the public projection leaves this service. A slug is not an auction ID. */
final class RobotAuction
{
    private const KEY = 'robot-bare-metal-v1';
    private const PROVIDER = 'hetzner-robot';

    public function __construct(private HetznerRobotClient $robot, private CloudPricing $pricing) {}

    public static function count(): int
    {
        try {
            $s = Cache::get(self::KEY.':count');
            return ($s['at'] ?? 0) > time() - 90 ? (int) $s['count'] : 0;
        } catch (\Throwable) { return 0; }
    }

    private function proof(): ?string
    {
        if (!$this->robot->isConfigured() || CloudPlan::providerIsDisabled(self::PROVIDER)
            || !app(CloudPricingSnapshot::class)->current(self::PROVIDER) || $this->pricing->eurToToman() < 1) {
            return null;
        }
        return hash('sha256', json_encode([$this->robot->accountFingerprint(), $this->pricing->eurToToman(),
            $this->pricing->marginPct('hetzner'), $this->pricing->fxFeePctFor('hetzner')], JSON_THROW_ON_ERROR));
    }

    private function currency(): bool
    {
        return ($this->robot->auctionRead('/order/currency')['currency'] ?? '') === 'EUR';
    }

    /** Serialize all refreshes. A failed read must never authorize cached checkout. */
    public function refresh(): bool
    {
        return (bool) Cache::lock(self::KEY.':lock', 150)->get(function () {
            if (!Cache::add(self::KEY.':tick', 1, 25)) { return false; }
            $proof = $this->proof();
            if (!$proof || !$this->currency()) { return false; }
            $rows = $this->robot->auctionRead('/order/server_market/product');
            if ($rows === null || !array_is_list($rows)) { return false; }
            $now = time();
            $old = Cache::get(self::KEY, []);
            $out = [];
            foreach ($rows as $item) {
                $p = $item['product'] ?? null;
                if (!is_array($p)) { return false; }
                $r = $this->parse($p, (string) ($p['datacenter'] ?? ''), true);
                if (!$r) { continue; }
                $key = $r['id'];
                if (isset($out[$key])) { return false; }
                $prev = $old['rows'][$key] ?? [];
                $history = $prev['history'] ?? [];
                if (!$history || end($history)[1] !== $r['monthly_irt']) {
                    $history[] = [$now, $r['monthly_irt'], $this->pricing->eurToToman()];
                }
                $out[$key] = $r + ['since' => $prev['since'] ?? $now, 'history' => array_slice($history, -48)];
            }
            $standard = $old['standard'] ?? [];
            $checked = $old['checked'] ?? 0;
            if ($checked < $now-240 || ($old['proof'] ?? null) !== $proof) {
                $list = $this->robot->auctionRead('/order/server/product');
                $standard = [];
                if (is_array($list) && array_is_list($list)) {
                    foreach ($list as $item) {
                        $p = $item['product'] ?? [];
                        foreach ((array) ($p['location'] ?? []) as $dc) {
                            if (is_string($dc) && ($r = $this->parse($p, $dc, false))) {
                                $standard[$r['id']] = $r;
                            }
                        }
                    }
                    $checked = time();
                }
            }
            if ($this->proof() !== $proof || $now < time()-80) { return false; }
            $valid = $this->plans($out + $standard);
            $out = array_intersect_key($out, $valid);
            $standard = array_intersect_key($standard, $valid);
            Cache::put(self::KEY, ['at'=>$now, 'proof'=>$proof, 'rows'=>$out, 'standard'=>$standard, 'checked'=>$checked], 86400);
            Cache::put(self::KEY.':count', ['at'=>$now, 'count'=>count($out)], 90);
            return true;
        });
    }

    private static function id(string $ref, string $dc): string
    {
        return substr(hash_hmac('sha256', $ref.'@'.$dc, (string) config('app.key')), 0, 32);
    }

    /** Preserve each unique inventory unit, including identical CPU/RAM combinations. */
    private function plans(array $rows): array
    {
        if (!$rows) { return []; }
        $plans = CloudPlan::query()->sellable(true)->where('provider', self::PROVIDER)
            ->whereIn('provider_ref', array_unique(array_column($rows, 'provider_ref')))->get();
        $map = [];
        foreach ($plans as $plan) {
            $id = self::id($plan->provider_ref, $plan->provider_location);
            $r = $rows[$id] ?? null;
            if ($r && $plan->isMetal() && !$plan->gpu_model && !$plan->gpu_count
                && (int) $plan->vcpu === $r['cores'] && (int) $plan->ram_mb === $r['ram']*1024
                && (int) $plan->disk_gb === $r['disk_gb'] && $plan->location_code === $r['location_code']) {
                $map[$id] = $plan;
            }
        }
        // A live auction can arrive between two general catalogue syncs.
        // Never revive a hidden, disabled, stale or excluded existing record.
        $missing = array_filter(array_diff_key($rows, $map), fn($r)=>str_starts_with($r['provider_ref'], 'market-'));
        if (!$missing || in_array(self::PROVIDER,app(CloudPricingSnapshot::class)->excludedProviders(),true)) {
            return $map;
        }
        $known = CloudPlan::whereProvider(self::PROVIDER)->whereIn('provider_ref',array_column($missing,'provider_ref'))
            ->pluck('provider_ref')->flip();
        $active = \App\Models\CloudLocation::where('is_active',true)->pluck('code')->flip();
        foreach ($missing as $id=>$row) {
            $code=$row['location_code'];
            if ($known->has($row['provider_ref']) || !$active->has($code)) { continue; }
            $ram = $row['ram']*1024;
            $cores = $row['cores'];
            $map[$id] = new CloudPlan([
                'provider'=>self::PROVIDER,'provider_ref'=>$row['provider_ref'],'provider_location'=>$row['provider_location'],
                'location_code'=>$code,'public_name'=>CloudNaming::planName($cores,$ram,'dedicated',true),
                'slug'=>CloudNaming::planSlug($cores,$ram,$row['disk_gb'],$code,'dedicated',null,null,true),
                'vcpu'=>$cores,'ram_mb'=>$ram,'disk_gb'=>$row['disk_gb'],'disk_type'=>strtolower($row['type']),
                'traffic_gb'=>0,'cpu_kind'=>'dedicated','arch'=>'x86','is_active'=>true,'in_stock'=>true,
                'admin_disabled'=>false,'cost_eur_cents'=>$row['cost_eur_cents'],'setup_eur_cents'=>$row['setup_eur_cents'],
                'price_irt'=>$row['monthly_irt'],'price_eur_cents'=>$this->pricing->sellEurCents($row['cost_eur_cents'],'hetzner'),
                'sort'=>min(65535,$cores*1000+$row['ram']),'synced_at'=>now(),
            ]);
        }
        return $map;
    }

    public function plan(array $r): ?CloudPlan
    {
        return $this->plans([$r['id']=>$r])[$r['id']] ?? null;
    }

    public function parse(array $p, string $dc, bool $market): ?array
    {
        $site = explode('-', $dc)[0];
        $meta = HetznerRobotClient::DC_MAP[$site] ?? null;
        $ref = ($market ? 'market-' : '').($p['id'] ?? '');
        if (!$meta || !RobotCpuOrders::supported($ref) || !preg_match('/\A(?:HEL1|FSN1|NBG1)(?:-DC\d+)?\z/', $dc)
            || ($market ? ($p['datacenter'] ?? '') !== $dc : !in_array($dc, (array) ($p['location'] ?? []), true))
            || strtolower($p['traffic'] ?? '') !== 'unlimited' || !empty($p['export_controlled'])
            || !empty($p['gpu']) || !empty($p['restricted'])) { return null; }
        $desc = (array) ($p['description'] ?? []);
        $text = implode("\n", array_filter($desc, 'is_string'));
        if (!$text || preg_match('/NVIDIA|GPU|GeForce|Radeon|\bRTX|export[ -]control|sanctioned|restricted/i', $text.' '.($p['name'] ?? ''))) { return null; }
        $cpu = trim($market ? ($p['cpu'] ?? '') : ($desc[0] ?? ''));
        $cores = HetznerRobotClient::coresFor($cpu);
        $ram = $market ? (int) ($p['memory_size'] ?? 0) : (int) (HetznerRobotClient::ramMbFromText($text) / 1024);
        $gb = $market ? (int) ($p['hdd_size'] ?? 0) * (int) ($p['hdd_count'] ?? 0) : HetznerRobotClient::diskGbFromText($text);
        $disk = implode(' + ', array_filter($desc, fn($l)=>is_string($l) && preg_match('/NVMe|SSD|HDD|SATA|SAS/i',$l)));
        $type = str_contains(strtolower($disk),'nvme') ? 'NVMe' : (stripos($disk,'ssd') !== false ? 'SSD' : 'HDD');
        $dist = array_values(array_filter((array) ($p['dist'] ?? []), fn($d)=>is_string($d) &&
            in_array($d,['Rescue system','Debian 12 base','Debian 13 base','Ubuntu 24.04 LTS base'],true)));
        if (!$cores || !$ram || !$gb || !$disk || !$dist) { return null; }
        $money = app(RobotGpuCatalog::class)->physicalCosts($p, $site, $market);
        if (!$money) { return null; }
        $monthly = Product::roundUpToman($this->pricing->priceFor($money[0], 'hetzner')['irt']);
        $setup = $this->pricing->priceFor($money[1], 'hetzner')['irt'];
        if ($monthly < 1 || ($money[1] > 0 && $setup < 1)) { return null; }
        return [
            'id'=>self::id($ref, $dc), 'provider_ref'=>$ref, 'provider_location'=>$dc, 'location_code'=>$meta['code'],
            'cpu'=>$cpu,'cores'=>$cores,'ram'=>$ram,'disk'=>$disk,'disk_gb'=>$gb,'type'=>$type,
            'ecc'=>preg_match('/\bECC\b/i',$text.' '.($p['hdd_text'] ?? ''))===1,
            'dc'=>$dc, 'country'=>strtolower($meta['country']), 'monthly_irt'=>$monthly, 'setup_irt'=>$setup,
            'cost_eur_cents'=>$money[0], 'setup_eur_cents'=>$money[1], 'dist'=>$dist,
            'fingerprint'=>hash('sha256',json_encode([$ref,$dc,$desc,$cpu,$ram,$gb,$cores,$money,$monthly,$setup],JSON_THROW_ON_ERROR)),
            'next'=>($p['fixed_price'] ?? true) === false && ($p['next_reduce'] ?? 0)>0 ? time()+(int)$p['next_reduce'] : 0,
        ];
    }

    /** Re-read the exact product on confirmation and again immediately before paid provisioning. */
    public function review(string $providerRef, string $location): ?array
    {
        if (!RobotCpuOrders::supported($providerRef) || !$this->proof() || !$this->currency()) { return null; }
        $isMarket = str_starts_with($providerRef,'market-');
        $path = $isMarket ? '/order/server_market/product/'.substr($providerRef,7) : '/order/server/product/'.$providerRef;
        $product = $this->robot->auctionRead($path)['product'] ?? null;
        if (!is_array($product)) { return null; }
        $r = $this->parse($product, $location, $isMarket);
        return $r && $r['provider_ref'] === $providerRef && $this->plan($r) ? $r : null;
    }

    private function cached(): array
    {
        return once(function () {
            try {
                $cache = Cache::get(self::KEY, []);
                return $cache && $cache['proof'] === $this->proof() ? $cache : [];
            } catch (\Throwable) { return []; }
        });
    }

    public function lookup(string $id): ?array
    {
        $cache = $this->cached();
        if (isset($cache['rows'][$id]) && $cache['at'] > time()-90) { return $cache['rows'][$id]; }
        return ($cache['checked'] ?? 0) > time()-360 ? ($cache['standard'][$id] ?? null) : null;
    }

    private function orderUrl(string $id): string
    {
        $lc = app()->getLocale();
        $prefix = $lc==='fa' ? '' : ($lc==='tr' ? 'tr.' : 'en.');
        return \App\Http\Middleware\ConsoleHost::panelUrl(route($prefix.'account.robot.order',['offer'=>$id,'panel_lang'=>$lc],false));
    }

    public function standard(CloudPlan $plan): ?array
    {
        $row = $this->lookup(self::id($plan->provider_ref, $plan->provider_location));
        if (!$row || (int)$plan->vcpu!==$row['cores'] || (int)$plan->ram_mb!==$row['ram']*1024
            || (int)$plan->disk_gb!==$row['disk_gb'] || $plan->provider!==self::PROVIDER || str_starts_with($row['provider_ref'],'market-')) { return null; }
        return ['price_irt'=>$row['monthly_irt'],'setup_irt'=>$row['setup_irt'],
            'url'=>once(fn()=>app(RobotCpuOrders::class)->enabled()) ? $this->orderUrl($row['id']) : null];
    }

    public function link(CloudPlan $plan): ?string { return $this->standard($plan)['url'] ?? null; }

    public function snapshot(): array
    {
        $cache = $this->cached();
        $now = time();
        $fa = app()->getLocale()==='fa';
        $live = ($cache['at'] ?? 0) > $now-90;
        $can = $live && app(RobotCpuOrders::class)->enabled();
        $rate = $live ? $this->pricing->eurToToman() : 0;
        $offers = [];
        foreach ($live ? $cache['rows'] : [] as $id=>$row) {
            $item = array_intersect_key($row, array_flip(['id','cpu','cores','ram','disk','type','ecc','dc','country','next','since']));
            $item['price'] = $fa ? $row['monthly_irt'] : round($row['monthly_irt']/$rate,2);
            $item['setup'] = $fa ? $row['setup_irt'] : round($row['setup_irt']/$rate,2);
            $item['history'] = array_map(fn($p)=>[$p[0],$fa ? $p[1] : round($p[1]/$p[2],2)],$row['history']);
            $item['url'] = $can ? $this->orderUrl($id) : null;
            $offers[]=$item;
        }
        return ['offers'=>$offers,'now'=>$now,'updated'=>$cache['at'] ?? 0,'currency'=>$fa?'IRT':'EUR','live'=>$live];
    }
}
