<?php

namespace App\Services\Licenses;

use App\Models\Setting;
use App\Services\ExchangeRate;
use App\Support\LicenseDirectory;
use Illuminate\Support\Facades\Cache;
use RuntimeException;

final class RcCatalog
{
    // Reviewed Bronze contracts in USD cents. Two-element entries are packages.
    public const OFFERS = [
        'cpanel'=>[1,200,'cpanel'], 'cpanel-dedicated'=>[2,300,'cpaneldedicated'],
        'cloudlinux'=>[3,200,'cloudlinux'], 'litespeed'=>[4,300,'litespeed'],
        'whm-reseller'=>[7,100,'whmreseller'], 'jetbackup'=>[8,70,'jetbackup'],
        'imunify360'=>[9,200,'imunify360'], 'plesk-linux-vps'=>[10,100,'plesklinuxvps'],
        'plesk-linux-dedicated'=>[11,150,'plesklinuxdedicated'], 'directadmin'=>[12,200,'directadmin'],
        'directadmin-reseller'=>[13,50,'dareseller'], 'whmsonic'=>[14,50,'whmsonic'],
        'osm'=>[15,50,'osm'], 'softaculous'=>[16,50,'softaculous'],
        'virtualizor'=>[17,300,'virtualizor'], 'whmcs'=>[18,50,'whmcs'],
        'sitepad'=>[19,75,'sitepad'], 'cpguard'=>[20,75,'cpguard'],
        'litespeed-4-core'=>[21,150,'litespeed4core'], 'litespeed-8-core'=>[22,250,'litespeed8core'],
        'litespeed-x-core'=>[23,350,'litespeedxcore'], 'wp-squared'=>[24,50,'wp2'],
        'kernelcare'=>[25,50,'kernelcare'], 'backuply'=>[26,50,'backuply'],
        'webuzo'=>[27,200,'webuzo'], 'virtfusion'=>[28,150,'virtfusion'],
        'cpanel-dedicated-bundle'=>[44,500], 'cpanel-vps-bundle'=>[45,450],
        'plesk-linux-dedicated-bundle'=>[46,500], 'plesk-linux-vps-bundle'=>[47,450],
        'webuzo-bundle'=>[48,450], 'directadmin-bundle'=>[49,450], 'cpanel-vps-lite'=>[50,450],
    ];

    public static function check(bool $ok): void
    {
        if (!$ok) throw new RuntimeException('License contract check failed');
    }

    public static function cents(mixed $value): int
    {
        self::check(is_numeric($value) && preg_match('/^\d{1,9}(\.\d{1,2})?$/D', (string) $value) === 1);
        return (int) round(100 * (float) $value);
    }

    public static function members(string $sku): array
    {
        $item = LicenseDirectory::ITEMS[$sku];
        if ($item[1] !== 'bundle') return [self::OFFERS[$sku][2]];
        $names = array_map(fn ($key) => $key === 'tuxcare' ? $key : self::OFFERS[$key][2],
            [$item[2], ...explode(' ', $item[3])]);
        sort($names);
        return $names;
    }

    public static function verify(array $products, array $bundles, array $balance): int
    {
        self::check(($balance['tier'] ?? null) === 'Bronze' && ($balance['currency'] ?? null) === 'USD');
        foreach (['products'=>$products, 'bundles'=>$bundles] as $group=>$response) {
            $key = $group === 'products' ? 'id' : 'bundle_id';
            self::check(($response['currency'] ?? null) === 'USD'
                && ($response['max_registration_months'] ?? null) === 3
                && is_array($response[$group] ?? null)
                && count($response[$group]) === ($response['count'] ?? null));
            $rows = array_column($response[$group], null, $key);
            self::check(count($rows) === count($response[$group]));
            foreach (self::OFFERS as $sku=>$offer) {
                if (isset($offer[2]) !== ($group === 'products')) continue;
                [$id, $cost] = $offer;
                $row = $rows[$id] ?? [];
                self::check(($row[$key] ?? null) === $id && self::cents($row['price'] ?? null) === $cost);
                if (isset($offer[2])) {
                    self::check(strtolower($row['api_name'] ?? '') === $offer[2]);
                    $cycles = array_column($row['cycles'] ?? [], null, 'months');
                } else {
                    $items = array_map(fn ($p) => strtolower($p['name'] ?? ''), $row['products'] ?? []);
                    sort($items);
                    self::check($items === self::members($sku));
                }
                foreach ([1, 3] as $term) {
                    self::check(self::cents($row['cycle_prices'][$term] ?? null) === $cost * $term);
                    if (isset($offer[2])) self::check(($cycles[$term]['cycle_id'] ?? null) === $term
                        && self::cents($cycles[$term]['price'] ?? null) === $cost * $term);
                }
            }
        }
        return self::cents($balance['balance'] ?? null);
    }

    public static function enabled(): bool
    {
        return Setting::get('rclicense_sales') === '1' && filled(Setting::get('rclicense_token'));
    }

    public static function retail(string $sku, int $months, string $language, int $usd): array
    {
        self::check(isset(self::OFFERS[$sku]) && in_array($months, [1,3], true)
            && in_array($language, ['fa','tr','ru','fr','en','az','ar'], true) && $usd > 0);
        $cost = self::OFFERS[$sku][1] * $months;
        $cents = $language === 'fa' ? $cost * 2 : $cost + $months * 100;
        $total = intdiv($cents * $usd + 50, 100);
        return compact('cost','total','cents','usd','sku','months','language');
    }

    public static function quote(string $sku, int $months, string $language): array
    {
        $fx = app(ExchangeRate::class);
        return self::retail($sku, $months, $language, (int) $fx->toToman('USD'));
    }

    public static function display(array $quote): string
    {
        if ($quote['language'] === 'fa') return number_format($quote['total']).' تومان';
        $eur = (int) app(ExchangeRate::class)->toToman('EUR');
        return 'USD '.number_format($quote['cents']/100, 2).($eur > 0 ? ' · ≈ €'.number_format($quote['total']/$eur, 2) : '');
    }

    public static function available(): ?int
    {
        return self::enabled() ? Cache::get('rclicense.available') : null;
    }
}
