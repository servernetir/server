<?php

namespace App\Services\Customer;

/** Discard the whole branded field, including any supplier URL or regional reference. */
final class CloudPublicLabel
{
    public static function safe(?string $label, string $fallback = 'ServerNet VPS'): ?string
    {
        if ($label === null) {
            return null;
        }
        return preg_match('/arvan|(?:ابر[\s\x{200c}-]*)?[اآ]روان/iu', $label) === 0 ? $label : $fallback;
    }
}
