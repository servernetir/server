<?php

namespace App\Services\Cloud;

/** Monthly IRT, excluding tax. Shared by the trading landing and deployment checks. */
final class TradingProfiles
{
    private const PROFILES = [
        'TR-1' => ['cores'=>2, 'ram'=>4, 'disk'=>60, 'terminals'=>2, 'irt'=>1280000],
        'TR-2' => ['cores'=>4, 'ram'=>8, 'disk'=>100, 'terminals'=>5, 'irt'=>2480000],
        'TR-3' => ['cores'=>8, 'ram'=>16, 'disk'=>200, 'terminals'=>10, 'irt'=>4880000],
    ];

    public static function all(): array
    {
        return self::PROFILES;
    }

    public static function get(string $sku): array
    {
        return self::PROFILES[$sku] ?? throw new \InvalidArgumentException('Unknown trading profile');
    }
}
