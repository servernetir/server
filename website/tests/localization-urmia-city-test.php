<?php

declare(strict_types=1);

$config = require dirname(__DIR__).'/config/urmia_i18n.php';

$fail = static function (bool $condition, string $message): void {
    if (! $condition) {
        fwrite(STDERR, "FAIL: {$message}\n");
        exit(1);
    }
};

$targets = ['ru', 'az', 'fr', 'ar'];
$fullLocales = ['fa', 'en', 'tr', ...$targets];
$overlayLocales = ['en', 'tr', ...$targets];

$placeholders = static function (mixed $value): array {
    $flat = [];
    $items = (array) $value;
    array_walk_recursive($items, static function ($item) use (&$flat): void {
        if (is_string($item)) {
            preg_match_all('/%(?:[A-Z_]+|s)/', $item, $matches);
            array_push($flat, ...$matches[0]);
        }
    });
    sort($flat);

    return $flat;
};

$flatten = static function (mixed $value): string {
    $flat = [];
    $items = (array) $value;
    array_walk_recursive($items, static function ($item) use (&$flat): void {
        if (is_string($item)) {
            $flat[] = trim($item);
        }
    });

    return implode(' ', $flat);
};

$names = $config['city_names'] ?? null;
$fail(is_array($names) && count($names) === 17, 'city_names must contain the 17 published cities');
foreach ($names as $slug => $map) {
    $fail(array_keys($map) === $overlayLocales, "city_names.{$slug} must contain exactly en/tr/ru/az/fr/ar");
    foreach ($targets as $locale) {
        $fail(is_string($map[$locale]) && trim($map[$locale]) !== '', "city_names.{$slug}.{$locale} is empty");
    }
}

$body = $config['city_body'] ?? null;
$fail(is_array($body) && array_keys($body) === $overlayLocales, 'city_body must contain exactly en/tr/ru/az/fr/ar');
foreach ($body as $locale => $paragraphs) {
    $fail(is_array($paragraphs) && count($paragraphs) === 2, "city_body.{$locale} must contain exactly two paragraphs");
}
foreach ($targets as $locale) {
    $fail($flatten($body[$locale]) !== $flatten($body['en']), "city_body.{$locale} falls back to English");
    $fail($placeholders($body[$locale]) === $placeholders($body['en']), "city_body.{$locale} placeholder drift");
}

$services = $config['city_services'] ?? null;
$fail(is_array($services) && count($services) === 6, 'city_services must contain exactly six services');
foreach ($services as $slug => $service) {
    $fail(array_keys($service) === ['t', 'd'], "city_services.{$slug} must contain title and description");
    foreach (['t', 'd'] as $field) {
        $map = $service[$field];
        $fail(array_keys($map) === $fullLocales, "city_services.{$slug}.{$field} must contain the seven site locales");
        foreach ($targets as $locale) {
            $where = "city_services.{$slug}.{$field}.{$locale}";
            $fail(is_string($map[$locale]) && trim($map[$locale]) !== '', "{$where} is empty");
            $fail($map[$locale] !== $map['en'], "{$where} falls back to English");
            $fail($placeholders($map[$locale]) === $placeholders($map['en']), "{$where} placeholder drift");
        }
    }
}

$flow = $config['city_flow'] ?? null;
$fail(is_array($flow) && array_keys($flow) === $fullLocales, 'city_flow must contain the seven site locales');
foreach ($flow as $locale => $paragraphs) {
    $fail(is_array($paragraphs) && count($paragraphs) === 2, "city_flow.{$locale} must contain exactly two paragraphs");
}
foreach ($targets as $locale) {
    $fail($flatten($flow[$locale]) !== $flatten($flow['en']), "city_flow.{$locale} falls back to English");
    $fail($placeholders($flow[$locale]) === $placeholders($flow['en']), "city_flow.{$locale} placeholder drift");
}

$samples = [];
foreach ($targets as $locale) {
    $samples[$locale] = $flatten($body[$locale]).' '.$flatten($flow[$locale]);
    foreach ($services as $service) {
        $samples[$locale] .= ' '.$service['t'][$locale].' '.$service['d'][$locale];
    }
}
$fail(preg_match('/\p{Cyrillic}/u', $samples['ru']) === 1, 'Russian city copy lacks Cyrillic text');
$fail(preg_match('/[ƏəĞğİıÖöŞşÜüÇç]/u', $samples['az']) === 1, 'Azerbaijani city copy lacks Azerbaijani text');
$fail(preg_match('/[À-ÿŒœÆæ]/u', $samples['fr']) === 1, 'French city copy lacks French text');
$fail(preg_match('/\p{Arabic}/u', $samples['ar']) === 1, 'Arabic city copy lacks Arabic text');

$controller = (string) file_get_contents(dirname(__DIR__).'/app/Http/Controllers/UrmiaController.php');
foreach (['city_names', 'city_body', 'city_services', 'city_flow'] as $key) {
    $fail(str_contains($controller, "urmia_i18n.{$key}"), "Real Urmia controller no longer consumes {$key}");
}

fwrite(
    STDOUT,
    "Urmia city localization passed: 31 maps, 124 reviewed ru/az/fr/ar values; 17 cities, 6 services, body and workflow contracts preserved.\n"
);
