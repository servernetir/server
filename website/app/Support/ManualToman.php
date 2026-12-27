<?php

namespace App\Support;

final class ManualToman
{
    /** Whole tomans only. Never join a sign, decimal or a second amount to the first. */
    public static function parse(mixed $input): ?int
    {
        if (!is_string($input) && !is_int($input)) {
            return null;
        }
        $raw = trim((string) $input);
        if (strlen($raw) > 48) {
            return null;
        }
        $ascii = strtr($raw, array_combine(
            preg_split('//u', '۰۱۲۳۴۵۶۷۸۹٠١٢٣٤٥٦٧٨٩٬،', -1, PREG_SPLIT_NO_EMPTY),
            str_split('01234567890123456789,,')
        ));
        if (!preg_match('/\A(?:[0-9]+|[0-9]{1,3}(?:,[0-9]{3})+)\z/', $ascii)) {
            return null;
        }
        $digits = ltrim(str_replace(',', '', $ascii), '0');

        return $digits !== '' && strlen($digits) <= 13 ? (int) $digits : null;
    }
}
