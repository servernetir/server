<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\IpUtils;

/**
 * Suggestions only. Never change route locale, pricing, availability or checkout.
 * All personalisation stays out of the public document and its shared cache.
 */
final class VisitorLanguage
{
    private const KEY = 'public_language_policy_v1';
    public const COUNTRY_CODES = 'AD AE AF AG AI AL AM AO AQ AR AS AT AU AW AX AZ BA BB BD BE BF BG BH BI BJ BL BM BN BO BQ BR BS BT BV BW BY BZ CA CC CD CF CG CH CI CK CL CM CN CO CR CU CV CW CX CY CZ DE DJ DK DM DO DZ EC EE EG EH ER ES ET FI FJ FK FM FO FR GA GB GD GE GF GG GH GI GL GM GN GP GQ GR GS GT GU GW GY HK HM HN HR HT HU ID IE IL IM IN IO IQ IR IS IT JE JM JO JP KE KG KH KI KM KN KP KR KW KY KZ LA LB LC LI LK LR LS LT LU LV LY MA MC MD ME MF MG MH MK ML MM MN MO MP MQ MR MS MT MU MV MW MX MY MZ NA NC NE NF NG NI NL NO NP NR NU NZ OM PA PE PF PG PH PK PL PM PN PR PS PT PW PY QA RE RO RS RU RW SA SB SC SD SE SG SH SI SJ SK SL SM SN SO SR SS ST SV SX SY SZ TC TD TF TG TH TJ TK TL TM TN TO TR TT TV TW TZ UA UG UM US UY UZ VA VC VE VG VI VN VU WF WS YE YT ZA ZM ZW';
    private const LANGUAGES = ['fa', 'en', 'tr', 'ru', 'az', 'fr', 'ar'];

    private static function defaults(): array
    {
        $countries = ['IR' => 'fa', 'TR' => 'tr', 'AZ' => 'az', 'RU' => 'ru', 'FR' => 'fr', 'MC' => 'fr'];
        foreach (explode(' ', 'AE BH DJ DZ EG IQ JO KM KW LB LY MA MR OM PS QA SA SD SO SY TN YE') as $country) {
            $countries[$country] = 'ar';
        }

        return ['enabled' => true, 'fallback' => 'en', 'countries' => $countries, 'exceptions' => []];
    }

    public static function settings(): array
    {
        $json = Setting::getSecret(self::KEY);
        if ($json === null) {
            return self::defaults();
        }
        $policy = json_decode($json, true, 16, JSON_THROW_ON_ERROR);
        self::validatePolicy($policy);

        return $policy;
    }

    private static function validatePolicy(array $policy): void
    {
        if (! is_bool($policy['enabled'] ?? null)
            || ! in_array($policy['fallback'] ?? null, array_diff(self::LANGUAGES, ['fa']), true)
            || ! is_array($policy['countries'] ?? null) || ($policy['countries']['IR'] ?? null) !== 'fa'
            || ! is_array($policy['exceptions'] ?? null)) {
            throw new \InvalidArgumentException('Invalid language policy.');
        }
        $codes = array_flip(explode(' ', self::COUNTRY_CODES));
        foreach ($policy['countries'] as $country => $code) {
            if (! isset($codes[$country]) || ! in_array($code, self::LANGUAGES, true)
                || ($code === 'fa' && $country !== 'IR')) {
                throw new \InvalidArgumentException('Invalid country mapping.');
            }
        }
        foreach ($policy['exceptions'] as $network => $language) {
            [$address, $prefix] = array_pad(explode('/', $network, 2), 2, null);
            $ipv6 = str_contains($address, ':');
            if ($language !== 'fa' || ! filter_var($address, FILTER_VALIDATE_IP)
                || ($prefix !== null && (! ctype_digit($prefix)
                    || (int) $prefix < ($ipv6 ? 64 : 24) || (int) $prefix > ($ipv6 ? 128 : 32)))) {
                throw new \InvalidArgumentException('Invalid language exception.');
            }
        }
    }

    public static function save(array $policy): void
    {
        self::validatePolicy($policy);
        Setting::putSecret(self::KEY, json_encode($policy, JSON_THROW_ON_ERROR));
    }

    private static function normalizedIp(string $ip): string
    {
        $packed = @inet_pton($ip);
        if ($packed === false) {
            return '';
        }
        if (strlen($packed) === 16 && substr($packed, 0, 12) === str_repeat("\0", 10)."\xff\xff") {
            $packed = substr($packed, 12);
        }

        return inet_ntop($packed);
    }

    public static function resolve(string $ip, ?string $country, ?string $preference = null, ?array $settings = null): string
    {
        if (in_array($preference, self::LANGUAGES, true)) {
            return $preference;
        }
        $settings ??= self::settings();
        $ip = self::normalizedIp($ip);
        if ($ip !== '' && IpUtils::checkIp($ip, array_keys($settings['exceptions']))) {
            return 'fa';
        }

        return $settings['countries'][strtoupper($country ?? '')] ?? $settings['fallback'];
    }

    // Fixed-width, ascending inclusive network-order bounds + two ASCII bytes.
    // Unknown, missing and truncated data degrade to the configured default.
    public static function country(string $ip): ?string
    {
        $address = self::normalizedIp($ip);
        if ($address === '') {
            return null;
        }
        $key = inet_pton($address);
        $width = strlen($key);
        $size = 2 * $width + 2;
        $path = storage_path('app/private/visitor-country/'.($width === 4 ? 'v4' : 'v6').'.bin');
        $file = @fopen($path, 'rb');
        if (! $file) {
            return null;
        }
        try {
            $length = fstat($file)['size'] ?? 0;
            if ($length % $size !== 0) {
                return null;
            }
            $low = 0;
            $high = intdiv($length, $size) - 1;
            while ($low <= $high) {
                $mid = intdiv($low + $high, 2);
                if (fseek($file, $mid * $size) !== 0 || strlen($row = fread($file, $size)) !== $size) {
                    break;
                }
                if (strcmp($key, substr($row, 0, $width)) < 0) {
                    $high = $mid - 1;
                } elseif (strcmp($key, substr($row, $width, $width)) > 0) {
                    $low = $mid + 1;
                } else {
                    $cc = substr($row, -2);

                    return preg_match('/^[A-Z]{2}$/D', $cc) ? $cc : null;
                }
            }

            return null;
        } finally {
            fclose($file);
        }
    }

    public function recommendation(Request $request): JsonResponse
    {
        $language = null;
        $settings = self::settings();
        if ($settings['enabled']) {
            // Laravel's configured proxy chain handles XFF. Direct clients cannot set a country.
            $ip = (string) $request->ip();
            $country = $request->isFromTrustedProxy() ? strtoupper((string) $request->header('CF-IPCountry')) : '';
            if (! in_array($country, explode(' ', self::COUNTRY_CODES), true)) {
                $country = self::country($ip);
            }
            $language = self::resolve($ip, $country, null, $settings);
        }

        return response()->json(['language' => $language], 200, [
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Robots-Tag' => 'noindex, nofollow',
        ]);
    }
}
