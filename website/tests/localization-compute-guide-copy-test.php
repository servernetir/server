<?php

declare(strict_types=1);

require_once dirname(__DIR__).'/scripts/localization-coverage.php';

$lang = dirname(__DIR__).'/lang';
$english = loadDictionary("$lang/en/compute-guide.php");
$asciiDigits = [
    '۲' => '2', '۴' => '4', '۷' => '7',
    '٢' => '2', '٤' => '4', '٧' => '7',
];
foreach (['fa', 'en', 'tr', 'ru', 'az', 'fr', 'ar'] as $locale) {
    $copy = loadDictionary("$lang/$locale/compute-guide.php");
    if (compareDictionaries($english, $copy) !== ['missing' => [], 'extra' => [], 'invalid' => []]) {
        throw new RuntimeException("$locale has incompatible compute guide keys or placeholders");
    }
    foreach (['region' => [':country'], 'meta' => [':country'], 'gpu_body' => [':hours']] as $key => $expected) {
        if (placeholders($copy[$key]) !== $expected) {
            throw new RuntimeException("$locale has an invalid compute guide placeholder in $key");
        }
    }
    foreach (['region', 'meta'] as $key) {
        if (preg_match('~(?:https?://|www\.)~i', $copy[$key])) {
            throw new RuntimeException("$locale has an unexpected URL in $key");
        }
    }
    if ($locale !== 'en' && $copy['region'] === $english['region']) {
        throw new RuntimeException("$locale has an untranslated region link label");
    }
    foreach (['meta' => ['24', '7'], 'day' => ['24'], 'week' => ['7']] as $key => $expected) {
        preg_match_all('/[0-9]+/', strtr($copy[$key], $asciiDigits), $actual);
        if ($actual[0] !== $expected) {
            throw new RuntimeException("$locale has inconsistent estimate periods in $key");
        }
    }
}

echo "Compute guide copy: seven locales with native region labels, intact placeholders and consistent estimates.\n";
