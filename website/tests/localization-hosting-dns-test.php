<?php

declare(strict_types=1);

require_once dirname(__DIR__).'/scripts/localization-coverage.php';

$labels = [
    'title', 'loading', 'loading_note', 'current', 'expected', 'checked',
    'recheck', 'whois', 'preserved_note', 'preserved_web_ip',
];
$statuses = ['correct', 'mismatch', 'missing', 'unknown', 'unconfigured', 'managed'];
$keys = $labels;
foreach (['states', 'notes'] as $group) {
    foreach ($statuses as $status) {
        $keys[] = "$group.$status";
    }
}
sort($keys);

$lang = dirname(__DIR__).'/lang';
$english = loadDictionary("$lang/en/hosting-dns.php");
$asciiDigits = [
    '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
    '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
    '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
    '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
];
foreach (['fa', 'en', 'tr', 'ru', 'az', 'fr', 'ar'] as $locale) {
    $dictionary = require "$lang/$locale/hosting-dns.php";
    $flat = flattenDictionary($dictionary);
    $actualKeys = array_keys($flat);
    sort($actualKeys);
    if ($actualKeys !== $keys) {
        throw new RuntimeException("$locale: DNS widget labels or state messages do not match");
    }
    foreach (['states', 'notes'] as $group) {
        if (! is_array($dictionary[$group] ?? null) || array_keys($dictionary[$group]) !== $statuses) {
            throw new RuntimeException("$locale: invalid nested DNS widget $group");
        }
    }
    if (compareDictionaries($english, $flat) !== ['missing' => [], 'extra' => [], 'invalid' => []]) {
        throw new RuntimeException("$locale: incompatible DNS widget content");
    }

    $payload = json_decode(json_encode($dictionary, JSON_THROW_ON_ERROR), true, 512, JSON_THROW_ON_ERROR);
    if ($payload !== $dictionary) {
        throw new RuntimeException("$locale: DNS widget content did not survive JSON serialization");
    }
    foreach ($flat as $key => $value) {
        if (! is_string($value) || trim($value) === '' || ($locale !== 'en' && $value === $english[$key])) {
            throw new RuntimeException("$locale: missing native text for $key");
        }
        preg_match_all('/[0-9]+/', strtr($value, $asciiDigits), $actualNumbers);
        preg_match_all('/[0-9]+/', $english[$key], $expectedNumbers);
        preg_match_all('~https?://[^\s<>]+~', $value, $actualUrls);
        preg_match_all('~https?://[^\s<>]+~', $english[$key], $expectedUrls);
        if ($actualNumbers[0] !== $expectedNumbers[0] || $actualUrls[0] !== $expectedUrls[0]) {
            throw new RuntimeException("$locale: DNS widget numbers or links changed in $key");
        }
    }
}

echo "Hosting DNS: 22 native values in each of seven locales, including six nested status branches.\n";
