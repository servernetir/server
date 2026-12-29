<?php

namespace App\Services\Cloud;

/**
 * The six reviewed physical GPU configurations. Robot product identities, not
 * a prefix or a display name, bind hardware, location and the order contract.
 * Prices are never fixed here: both server and primary IPv4 are live quotes.
 */
final class RobotGpuCatalog
{
    public const CONTRACT = 'dedicated-gpu-monthly-v1';

    // A rolling paid month can cross two supplier calendar caps. Reserve a
    // 31-day period plus one rounded/billing-reconciliation hour.
    public const RESERVE_HOURS = 745;

    private const SPECS = [
        'GEX45-1' => [14, 64, 1024, 'Intel Core i5-13500', '2 × 512 GB', 'RTX PRO 4000 Blackwell SFF', 1, 24, ['HEL1']],
        'GEX63-1' => [20, 128, 3840, 'Intel Core Ultra 7 265', '2 × 1.92 TB', 'RTX PRO 6000 Blackwell Max-Q', 1, 96, ['HEL1']],
        'GEX131-1' => [24, 256, 1920, 'Intel Xeon Gold 5412U', '2 × 960 GB', 'RTX PRO 6000 Blackwell Max-Q', 1, 96, ['HEL1', 'FSN1']],
        'GEX131-2' => [24, 512, 3840, 'Intel Xeon Gold 5412U', '2 × 1.92 TB', 'RTX PRO 6000 Blackwell Max-Q', 1, 96, ['HEL1', 'FSN1']],
        'GEX131-3' => [24, 768, 15360, 'Intel Xeon Gold 5412U', '4 × 3.84 TB', 'RTX PRO 6000 Blackwell Max-Q', 1, 96, ['HEL1', 'FSN1']],
        'GEX430-1' => [24, 128, 3840, 'Intel Xeon Gold 5412U', '2 × 1.92 TB', 'RTX PRO 6000 Blackwell Max-Q', 4, 96, ['HEL1']],
    ];

    public static function ids(): array
    {
        return array_keys(self::SPECS);
    }

    public static function specs(string $id): ?array
    {
        $s = self::SPECS[strtoupper(trim($id))] ?? null;
        if ($s === null) {
            return null;
        }

        return [
            'vcpu' => $s[0], 'ram_mb' => $s[1] * 1024, 'disk_gb' => $s[2],
            'cpu_label' => $s[3], 'disk_label' => $s[4], 'gpu_model' => $s[5],
            'gpu_count' => $s[6], 'gpu_vram_mb' => $s[7] * 1024,
            'locations' => $s[8],
        ];
    }

    public static function supported(string $id): bool
    {
        return isset(self::SPECS[$id]);
    }

    public static function allowedDistribution(string $ref): bool
    {
        // Robot also returns application installations (for example Ubuntu
        // Nextcloud). They must never masquerade as the same plain OS key.
        return preg_match('/\A(?:Ubuntu\s+[0-9]+\.[0-9]+(?:\.[0-9]+)?(?:\s+LTS)?|Debian\s+[0-9]+(?:\.[0-9]+){0,2})\s+(?:base|minimal)\z/iD', $ref) === 1;
    }

    private function hardwareMatches(array $description, array $spec): bool
    {
        $lines = array_values(array_filter($description, 'is_string'));
        $normalized = preg_replace('/[™®]/u', '', implode("\n", $lines));
        if (! is_string($normalized) || ! str_contains(strtolower($normalized), strtolower($spec['cpu_label']))) {
            return false;
        }
        $ram = (int) ($spec['ram_mb'] / 1024);
        if (! preg_match('/(?:^|\n)\s*'.$ram.'\s+GB[^\n]*\bRAM\b/i', $normalized)) {
            return false;
        }
        if (! preg_match('/\A([0-9]+)\s*×\s*([0-9.]+)\s*(GB|TB)\z/u', $spec['disk_label'], $disk)
            || ! preg_match('/(?:^|\n)\s*'.$disk[1].'\s*[x×]\s*'.preg_quote($disk[2], '/').'\s*'.$disk[3].'\s+NVMe\b/iu', $normalized)) {
            return false;
        }
        $count = (int) $spec['gpu_count'];
        $prefix = $count === 1 ? '(?:1\s*[x×]\s*)?' : $count.'\s*[x×]\s*';
        $model = str_contains($spec['gpu_model'], '4000') ? '(?:PRO\s+)?4000\s+(?:SFF\s+Blackwell|Blackwell\s+SFF)'
            : 'PRO\s+6000\s+Blackwell\s+Max-Q';
        return preg_match('/(?:^|\n)\s*'.$prefix.'NVIDIA\s+RTX\s+'.$model.'\b/iu', $normalized) === 1;
    }

    /** A documented location-specific primary IPv4 is required, even if free. */
    public function rows(array $product, string $currency, string $pricingProof): array
    {
        $id = (string) ($product['id'] ?? '');
        $spec = self::specs($id);
        if (! $spec || ! self::supported($id) || $currency !== 'EUR' || $pricingProof === ''
            || ! is_array($product['description'] ?? null) || ! $this->hardwareMatches($product['description'], $spec)) {
            return [];
        }
        $dist = array_values(array_unique(array_filter((array) ($product['dist'] ?? []),
            fn ($ref) => is_string($ref) && self::allowedDistribution($ref))));
        sort($dist, SORT_STRING);
        if (strtolower(trim((string) ($product['traffic'] ?? ''))) !== 'unlimited') {
            return [];
        }
        $addons = array_values(array_filter((array) ($product['orderable_addons'] ?? []),
            fn ($a) => is_array($a) && ($a['id'] ?? null) === 'primary_ipv4'));
        if (count($addons) !== 1 || (int) ($addons[0]['min'] ?? -1) !== 0 || (int) ($addons[0]['max'] ?? 0) < 1) {
            return [];
        }

        $rows = [];
        foreach ($spec['locations'] as $location) {
            if (! is_array($product['location'] ?? null) || ! in_array($location, $product['location'], true)) {
                continue; // a price alone is not evidence that this DC is orderable
            }
            $base = $this->atLocation($product['prices'] ?? [], $location);
            $ip = $this->atLocation($addons[0]['prices'] ?? [], $location);
            if ($base === null || $ip === null) {
                continue;
            }
            $server = $this->money($base);
            $address = $this->money($ip);
            if ($server === null || $address === null || $server['monthly_net'] <= 0 || $server['hourly_net'] <= 0
                || ($address['monthly_net'] > 0 && $address['hourly_net'] <= 0)) {
                continue;
            }
            $fee = (int) round(app(CloudPricing::class)->fxFeePctFor('hetzner') * 100);
            $hour = self::landed($server['hourly_net'] + $address['hourly_net'],
                $server['hourly_gross'] + $address['hourly_gross'], $fee);
            $calendarMonth = self::landed($server['monthly_net'] + $address['monthly_net'],
                $server['monthly_gross'] + $address['monthly_gross'], $fee);
            $period = max($calendarMonth, $hour * self::RESERVE_HOURS);
            $setup = self::landed($server['setup_net'] + $address['setup_net'],
                $server['setup_gross'] + $address['setup_gross'], $fee);

            $rows[] = [
                'provider_ref' => $id,
                'provider_location' => $location,
                'location_code' => HetznerRobotClient::DC_MAP[$location]['code'],
                'vcpu' => $spec['vcpu'], 'ram_mb' => $spec['ram_mb'], 'disk_gb' => $spec['disk_gb'],
                'disk_type' => 'nvme', 'traffic_gb' => 0, 'cpu_kind' => 'dedicated', 'arch' => 'x86',
                'gpu_model' => $spec['gpu_model'], 'gpu_count' => $spec['gpu_count'],
                // VRAM is per card, not an indivisible aggregate.
                'gpu_vram_mb' => $spec['gpu_vram_mb'],
                'metal' => true, 'is_interruptible' => false, 'in_stock' => true,
                'name' => $id,
                'cost_eur_cents' => self::cents($period),
                'cost_hour_eur_micro' => $hour,
                'setup_eur_cents' => self::cents($setup),
                'network_terms' => [
                    'contract' => self::CONTRACT, 'pricing_proof' => $pricingProof,
                    'os_refs' => $dist, 'delivery_ready' => $dist !== [],
                    'bandwidth_mbps' => 1000, 'primary_ipv4' => true,
                    'cpu_label' => $spec['cpu_label'], 'disk_label' => $spec['disk_label'],
                    'reserve_hours' => self::RESERVE_HOURS,
                    'description_fingerprint' => hash('sha256', json_encode((array) ($product['description'] ?? []), JSON_THROW_ON_ERROR)),
                ],
            ];
        }

        return $rows;
    }

    /** CPU rental uses the same account, primary IPv4, rolling term and setup pricing as dedicated GPU. */
    public function physicalCosts(array $p, string $location, bool $market): ?array
    {
        $addons = array_values(array_filter((array) ($p['orderable_addons'] ?? []),
            fn ($a) => is_array($a) && ($a['id'] ?? '') === 'primary_ipv4'));
        if (count($addons)!==1 || (int)($addons[0]['max'] ?? 0)<1 || (int)($addons[0]['min'] ?? 2)>1) {
            return null;
        }
        $base = $market ? [
            'price'=>['net'=>$p['price'] ?? null, 'gross'=>$p['price_vat'] ?? null,
                'hourly_net'=>$p['price_hourly'] ?? null, 'hourly_gross'=>$p['price_hourly_vat'] ?? null],
            'price_setup'=>['net'=>$p['price_setup'] ?? null,'gross'=>$p['price_setup_vat'] ?? null],
        ] : $this->atLocation($p['prices'] ?? [], $location);
        $addr = $this->atLocation($addons[0]['prices'] ?? [], $location);
        if (!$base || !$addr || !($m=$this->money($base)) || !($ip=$this->money($addr))
            || $m['monthly_net']<=0 || $m['hourly_net']<=0 || ($ip['monthly_net']>0 && $ip['hourly_net']<=0)) {
            return null;
        }
        $fee = (int)round(app(CloudPricing::class)->fxFeePctFor('hetzner')*100);
        $cost = fn(string $k)=>self::landed($m[$k.'_net']+$ip[$k.'_net'], $m[$k.'_gross']+$ip[$k.'_gross'], $fee);
        return [self::cents(max($cost('monthly'),$cost('hourly')*self::RESERVE_HOURS)),self::cents($cost('setup'))];
    }

    private function atLocation(mixed $prices, string $location): ?array
    {
        if (! is_array($prices)) {
            return null;
        }
        $matches = array_values(array_filter($prices,
            fn ($p) => is_array($p) && ($p['location'] ?? null) === $location));

        return count($matches) === 1 ? $matches[0] : null;
    }

    private function money(array $row): ?array
    {
        $out = [
            'monthly_net' => self::micros(data_get($row, 'price.net')),
            'monthly_gross' => self::micros(data_get($row, 'price.gross')),
            'hourly_net' => self::micros(data_get($row, 'price.hourly_net')),
            'hourly_gross' => self::micros(data_get($row, 'price.hourly_gross')),
            'setup_net' => self::micros(data_get($row, 'price_setup.net')),
            'setup_gross' => self::micros(data_get($row, 'price_setup.gross')),
        ];
        foreach (['monthly', 'hourly', 'setup'] as $kind) {
            if ($out[$kind.'_net'] === null || $out[$kind.'_gross'] === null
                || $out[$kind.'_gross'] < $out[$kind.'_net']) {
                return null;
            }
        }

        return $out;
    }

    /** Decimal supplier strings, exact integer EUR micros; no floating money parsing. */
    private static function micros(mixed $price): ?int
    {
        if ((! is_string($price) && ! is_int($price))
            || ! preg_match('/\A(0|[1-9][0-9]{0,5})(?:\.([0-9]{1,6}))?\z/D', (string) $price, $m)) {
            return null;
        }

        return (int) $m[1] * 1000000 + (int) str_pad($m[2] ?? '', 6, '0');
    }

    private static function landed(int $net, int $gross, int $feeBp): int
    {
        // The owner's overhead includes VAT/transfer costs. Never fall below
        // the supplier's actual gross charge, even if overhead was set too low.
        return max($gross, intdiv($net * (10000 + $feeBp) + 9999, 10000));
    }

    private static function cents(int $micro): int
    {
        return intdiv($micro + 9999, 10000);
    }
}
