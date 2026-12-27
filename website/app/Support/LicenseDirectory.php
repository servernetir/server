<?php

namespace App\Support;

use Illuminate\View\View;

/** Editorial snapshot 2026-12-27. No Product writes, supplier calls or payment handoff. */
final class LicenseDirectory
{
    // Name, group, guidance key (or anchor product), optional bundle components.
    public const ITEMS = [
        'cpanel' => ['cPanel VPS', 'panel', 'cpanel'],
        'cpanel-dedicated' => ['cPanel Dedicated', 'panel', 'metal'],
        'plesk-linux-vps' => ['Plesk Linux VPS', 'panel', 'plesk'],
        'plesk-linux-dedicated' => ['Plesk Linux Dedicated', 'panel', 'pleskm'],
        'directadmin' => ['DirectAdmin', 'panel', 'da'],
        'webuzo' => ['Webuzo', 'panel', 'webuzo'],
        'wp-squared' => ['WP Squared', 'panel', 'wp'],
        'cloudlinux' => ['CloudLinux', 'system', 'cl'],
        'kernelcare' => ['KernelCare', 'system', 'kernel'],
        'virtualizor' => ['Virtualizor', 'system', 'virt'],
        'virtfusion' => ['VirtFusion', 'system', 'fusion'],
        'litespeed' => ['LiteSpeed Web Server', 'web', 'ls'],
        'litespeed-4-core' => ['LiteSpeed 4-Core', 'web', 'ls4'],
        'litespeed-8-core' => ['LiteSpeed 8-Core', 'web', 'ls8'],
        'litespeed-x-core' => ['LiteSpeed X-Core', 'web', 'lsx'],
        'imunify360' => ['Imunify360', 'security', 'imun'],
        'cpguard' => ['cPGuard', 'security', 'guard'],
        'jetbackup' => ['JetBackup', 'security', 'jet'],
        'backuply' => ['Backuply', 'security', 'back'],
        'osm' => ['OSM', 'security', 'osm'],
        'whmcs' => ['WHMCS', 'tools', 'whmcs'],
        'whm-reseller' => ['WHM Reseller', 'tools', 'whm'],
        'directadmin-reseller' => ['DirectAdmin Reseller', 'tools', 'dar'],
        'whmsonic' => ['WHMSonic', 'tools', 'sonic'],
        'softaculous' => ['Softaculous', 'tools', 'soft'],
        'sitepad' => ['SitePad', 'tools', 'pad'],
        'cpanel-vps-bundle' => ['cPanel VPS', 'bundle', 'cpanel', 'litespeed-x-core cloudlinux imunify360 softaculous sitepad jetbackup whm-reseller backuply kernelcare tuxcare'],
        'cpanel-vps-lite' => ['cPanel VPS Lite · 4-Core', 'bundle', 'cpanel', 'litespeed-4-core cloudlinux imunify360 softaculous sitepad backuply kernelcare tuxcare'],
        'cpanel-dedicated-bundle' => ['cPanel Dedicated', 'bundle', 'cpanel-dedicated', 'litespeed-x-core cloudlinux imunify360 softaculous sitepad jetbackup whm-reseller backuply kernelcare tuxcare'],
        'plesk-linux-vps-bundle' => ['Plesk Linux VPS', 'bundle', 'plesk-linux-vps', 'litespeed-x-core cloudlinux imunify360 softaculous jetbackup kernelcare tuxcare'],
        'plesk-linux-dedicated-bundle' => ['Plesk Linux Dedicated', 'bundle', 'plesk-linux-dedicated', 'litespeed-x-core cloudlinux imunify360 softaculous jetbackup kernelcare tuxcare'],
        'webuzo-bundle' => ['Webuzo', 'bundle', 'webuzo', 'litespeed-x-core cloudlinux imunify360 softaculous jetbackup backuply kernelcare tuxcare'],
        'directadmin-bundle' => ['DirectAdmin', 'bundle', 'directadmin', 'litespeed-x-core cloudlinux imunify360 softaculous sitepad jetbackup directadmin-reseller kernelcare tuxcare'],
    ];

    public const GROUPS = ['panel', 'system', 'web', 'security', 'tools', 'bundle'];

    public static function urls(?string $sku = null): array
    {
        $urls = [];
        foreach (['fa', 'en', 'tr', ...InternationalMarket::PILOT_LOCALES] as $lang) {
            if (in_array($lang, InternationalMarket::PILOT_LOCALES, true)
                && !InternationalMarket::isSharedHomeLocale($lang)) {
                continue;
            }
            $urls[$lang] = self::url($lang, $sku);
        }

        return $urls;
    }

    private static function url(string $lang, ?string $sku = null): string
    {
        return url(($lang === 'fa' ? '' : '/'.$lang).'/services/licenses'.($sku ? '/'.$sku : ''));
    }

    private static function label(array $row, array $copy): string
    {
        return ($row[1] === 'bundle' ? $copy['pack'].' ' : '').$row[0];
    }

    public static function inquiry(mixed $sku, mixed $term): ?array
    {
        if (!is_string($sku) || !isset(self::ITEMS[$sku]) || !in_array($term, ['1', '3'], true)) {
            return null;
        }
        $copy = trans('license-guide');
        $item = self::label(self::ITEMS[$sku], $copy).' · '.$copy[$term === '1' ? 'one' : 'three'];

        return ['subject' => $copy['quote'].' — '.$item, 'body' => $item."\n".$copy['request']];
    }

    public static function ticketUrl(string $lang, string $sku, string $term, ?string $draft = null): string
    {
        $prefix = match ($lang) { 'fa' => '', 'tr' => 'tr.', default => 'en.' };
        $params = ['license' => $sku, 'term' => $term, 'panel_lang' => $lang];
        if ($draft !== null) {
            $params['draft'] = $draft;
        }

        return 'https://console.servernet.cloud'.route($prefix.'account.ticket.new', $params, false);
    }

    public static function isPublicV4(mixed $ip): bool
    {
        return is_string($ip) && filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_GLOBAL_RANGE)
            && (int) explode('.', $ip)[0] < 224;
    }

    public static function ticketDraft(): ?array
    {
        $sku = request()->query('license');
        $term = request()->query('term');
        $quote = self::inquiry($sku, $term);
        $key = request()->query('draft');
        if (!$quote || !is_string($key) || !preg_match('/\A[a-f0-9]{64}\z/', $key)) {
            return $quote;
        }
        // Only the authenticated sales form may read the one-use, time-limited IP.
        if (auth('customer')->check()) {
            $cacheKey = 'license-quote:'.$key.':'.$sku.':'.$term;
            $value = \Illuminate\Support\Facades\Cache::pull($cacheKey);
            if (is_string($value)) {
                try {
                    $ip = \Illuminate\Support\Facades\Crypt::decryptString($value);
                    if (self::isPublicV4($ip)) {
                        $quote['body'] .= "\nIPv4: ".$ip;
                    }
                } catch (\Illuminate\Contracts\Encryption\DecryptException) {
                    // A missing/expired draft never prevents an ordinary inquiry.
                }
            }
        }

        return $quote;
    }

    public static function page(?string $sku = null): View
    {
        $lang = app()->getLocale();
        $links = self::urls($sku);
        abort_unless(isset($links[$lang]) && ($sku === null || isset(self::ITEMS[$sku])), 404);
        $copy = trans('license-guide');
        $entries = [];
        foreach (self::ITEMS as $key => $row) {
            [$name, $group, $guide] = $row;
            $bundle = $group === 'bundle';
            $components = $bundle ? [$guide, ...explode(' ', $row[3])] : [];
            $entries[$key] = [
                'label' => self::label($row, $copy), 'group' => $group,
                'url' => self::url($lang, $key), 'components' => $components,
                'description' => $bundle ? $copy['includes'].' · '.implode(', ', array_map(
                    static fn ($code) => self::ITEMS[$code][0] ?? 'TuxCare', $components
                )) : $copy[$guide],
                'guide' => $bundle ? $copy[self::ITEMS[$guide][2]] : $copy[$guide],
            ];
        }
        $selected = $entries[$sku] ?? null;
        $requests = [];
        if ($selected) {
            foreach ([1 => 'one', 3 => 'three'] as $term => $key) {
                $requests[$key] = self::ticketUrl($lang, $sku, (string) $term);
            }
        }

        return view('pages.license-guide', compact('entries', 'selected', 'requests', 'sku') + [
            'lcText' => $copy, 'pageUrl' => $links[$lang], 'directoryUrl' => self::url($lang),
            'altUrls' => $links, 'guideLanguageUrls' => $links,
        ]);
    }
}
