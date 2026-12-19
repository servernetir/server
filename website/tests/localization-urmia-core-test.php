<?php

declare(strict_types=1);

$config = require dirname(__DIR__).'/config/urmia_i18n.php';
$locales = ['fa', 'en', 'tr', 'ru', 'az', 'fr', 'ar'];
$targets = ['ru', 'az', 'fr', 'ar'];

$expected = [
    'ui' => [
        'consult_short', 'free_consult', 'portfolio_btn', 'call_office',
        'all_services', 'all_services_s', 'services_kicker', 'services_h2',
        'services_p', 'cities_kicker', 'cities_h2', 'cities_p', 'webdesign_in',
        'faq_kicker', 'faq_h2', 'identity_h2', 'office_line', 'phone_line',
        'first_free', 'related_kicker', 'related_h2', 'hub_link', 'hub_urmia',
        'other_cities', 'cta_h2', 'cta_p', 'cta_btn', 'start_talk',
        'crumb_home', 'crumb_hub', 'badge_hub', 'badge_page', 'city_why_h2',
        'city_srv_h2', 'city_flow_h2', 'city_cta_h2', 'city_cta_p',
        'city_title', 'city_desc', 'city_lead', 'city_ld_desc',
    ],
    'identity' => ['brand', 'company', 'reg_no', 'city', 'province', 'since'],
    'hub' => [
        'title', 'desc', 'h1', 'lead', 'infra_h2', 'infra_p1', 'infra_p2',
        'years_h2', 'years_p', 'cta_h2', 'cta_p', 'ld_name', 'ld_desc',
    ],
];

$fail = static function (bool $condition, string $message): void {
    if (! $condition) {
        throw new RuntimeException($message);
    }
};
$tokens = static function (string $value, string $pattern): array {
    preg_match_all($pattern, $value, $matches);
    return $matches[0];
};
$placeholders = static function (string $value) use ($tokens): array {
    $items = $tokens($value, '/%s|%[A-Z_]+%/u');
    sort($items, SORT_STRING);
    return $items;
};
$numbers = static fn (string $value): array => $tokens($value, '/[0-9]+(?:[.,][0-9]+)*/u');
$html = static fn (string $value): array => $tokens($value, '/<\/?[a-z][^>]*>/iu');
$technical = static fn (string $value): array => $tokens($value, '/(?<![A-Za-z0-9_])(?:ServerNet|SEO|ERP|SSL)(?![A-Za-z0-9_])/u');
$urls = static fn (string $value): array => $tokens($value, '~https?://[^\s<]+~u');

$maps = [];
foreach ($expected as $section => $keys) {
    $fail(array_keys($config[$section] ?? []) === $keys, "Urmia core $section inventory drifted");
    foreach ($keys as $key) {
        $maps["$section.$key"] = $config[$section][$key];
    }
}
$maps['identity_body'] = $config['identity_body'] ?? null;
$fail(count($maps) === 61, 'Expected exactly 61 Urmia core locale maps');

$allowedIdentical = [
    'identity.brand' => true,
    'identity.reg_no' => true,
    'identity.since' => true,
];

$native = 0;
$scriptSamples = array_fill_keys($targets, '');
foreach ($maps as $path => $map) {
    $fail(is_array($map) && array_keys($map) === $locales, "$path must contain exactly the seven site locales");
    $source = $map['en'];
    $fail(is_string($source) && trim($source) !== '', "$path has an empty English reference");

    foreach ($targets as $locale) {
        $value = $map[$locale];
        $where = "$path.$locale";
        $fail(is_string($value) && trim($value) !== '', "$where is empty");
        $fail(! str_contains($value, '<script') && ! str_contains($value, 'javascript:'), "$where contains executable markup");
        if (! isset($allowedIdentical[$path])) {
            $fail($value !== $source, "$where falls back to English");
        }
        $fail($placeholders($value) === $placeholders($source), "$where placeholder drift");
        $fail($numbers($value) === $numbers($source), "$where numeric drift");
        $fail($html($value) === $html($source), "$where HTML drift");
        $fail($technical($value) === $technical($source), "$where technical-name drift");
        $fail($urls($value) === $urls($source), "$where URL drift");
        $scriptSamples[$locale] .= ' '.$value;
        $native++;
    }
}

$fail(preg_match('/\p{Cyrillic}/u', $scriptSamples['ru']) === 1, 'Russian core copy lacks Cyrillic text');
$fail(preg_match('/[ƏəĞğİıÖöŞşÜüÇç]/u', $scriptSamples['az']) === 1, 'Azerbaijani core copy lacks Azerbaijani text');
$fail(preg_match('/[À-ÿŒœÆæ]/u', $scriptSamples['fr']) === 1, 'French core copy lacks French text');
$fail(preg_match('/\p{Arabic}/u', $scriptSamples['ar']) === 1, 'Arabic core copy lacks Arabic text');

$controller = (string) file_get_contents(dirname(__DIR__).'/app/Http/Controllers/UrmiaController.php');
$fail(str_contains($controller, "config('urmia_i18n."), 'Real Urmia controller no longer consumes the locale overlay');

printf(
    "Urmia core localization passed: %d maps, %d reviewed ru/az/fr/ar values; placeholders, numbers, HTML, URLs and technical names preserved.\n",
    count($maps),
    $native
);
