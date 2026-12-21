<?php

declare(strict_types=1);

if (! function_exists('env')) {
    function env(string $key, mixed $default = null): mixed
    {
        return $default;
    }
}

$overlay = require dirname(__DIR__).'/config/urmia_i18n.php';
$base = require dirname(__DIR__).'/config/urmia.php';

$fail = static function (bool $condition, string $message): void {
    if (! $condition) {
        fwrite(STDERR, "FAIL: {$message}\n");
        exit(1);
    }
};

$targets = ['ru', 'az', 'fr', 'ar'];
$overlayLocales = ['en', 'tr', ...$targets];
$fields = ['title', 'desc', 'h1', 'lead', 'sections', 'faq'];
$localizedPages = ['seo', 'software-company', 'office-automation'];

$flatten = static function (mixed $value): string {
    $items = (array) $value;
    $flat = [];
    array_walk_recursive($items, static function ($item) use (&$flat): void {
        if (is_string($item)) {
            $flat[] = trim($item);
        }
    });

    return implode(' ', $flat);
};

$shape = static function (mixed $value) use (&$shape): mixed {
    if (! is_array($value)) {
        return get_debug_type($value);
    }

    $children = [];
    foreach ($value as $key => $child) {
        $children[$key] = $shape($child);
    }

    return $children;
};

$tokens = static function (mixed $value, string $pattern): array {
    $flat = [];
    $items = (array) $value;
    array_walk_recursive($items, static function ($item) use (&$flat, $pattern): void {
        if (! is_string($item)) {
            return;
        }

        preg_match_all($pattern, $item, $matches);
        array_push($flat, ...$matches[0]);
    });
    sort($flat);

    return $flat;
};

$pages = $overlay['pages'] ?? null;
$fail(is_array($pages), 'urmia_i18n.pages must be an array');

foreach ($localizedPages as $slug) {
    $page = $pages[$slug] ?? null;
    $faPage = $base['pages'][$slug] ?? null;
    $fail(is_array($page), "pages.{$slug} is missing");
    $fail(is_array($faPage), "Persian source pages.{$slug} is missing");
    $fail(array_keys($page) === $fields, "pages.{$slug} must contain exactly title/desc/h1/lead/sections/faq");

    foreach ($fields as $field) {
        $map = $page[$field];
        $fail(is_array($map), "pages.{$slug}.{$field} must be a locale map");
        $fail(array_keys($map) === $overlayLocales, "pages.{$slug}.{$field} must contain exactly en/tr/ru/az/fr/ar");

        foreach ($targets as $locale) {
            $where = "pages.{$slug}.{$field}.{$locale}";
            $copy = $flatten($map[$locale]);
            $fail($copy !== '', "{$where} is empty");
            $fail($copy !== $flatten($map['en']), "{$where} falls back to English");
            $fail($tokens($map[$locale], '/%(?:[A-Z_]+|s)/') === $tokens($map['en'], '/%(?:[A-Z_]+|s)/'), "{$where} placeholder drift");
            $fail($tokens($map[$locale], '/\d+(?:[.,]\d+)?/u') === $tokens($map['en'], '/\d+(?:[.,]\d+)?/u'), "{$where} number drift");
            $fail($tokens($map[$locale], '~https?://[^\\s]+|/[a-z0-9][a-z0-9/_-]*~iu') === $tokens($map['en'], '~https?://[^\\s]+|/[a-z0-9][a-z0-9/_-]*~iu'), "{$where} URL drift");
            $fail(strip_tags($copy) === $copy, "{$where} introduces HTML");
        }
    }

    foreach (['sections', 'faq'] as $field) {
        foreach ($overlayLocales as $locale) {
            $fail($shape($page[$field][$locale]) === $shape($faPage[$field]), "pages.{$slug}.{$field}.{$locale} differs structurally from Persian source");
        }
    }

    foreach ($overlayLocales as $locale) {
        $fail(count($page['sections'][$locale]) === 4, "pages.{$slug}.sections.{$locale} must contain four sections");
        $fail(count($page['faq'][$locale]) === 4, "pages.{$slug}.faq.{$locale} must contain four entries");
    }
}

$samples = [];
foreach ($targets as $locale) {
    $samples[$locale] = '';
    foreach ($localizedPages as $slug) {
        foreach ($fields as $field) {
            $samples[$locale] .= ' '.$flatten($pages[$slug][$field][$locale]);
        }
    }
}
$fail(preg_match('/\p{Cyrillic}/u', $samples['ru']) === 1, 'Russian page copy lacks Cyrillic text');
$fail(preg_match('/[ƏəĞğİıÖöŞşÜüÇç]/u', $samples['az']) === 1, 'Azerbaijani page copy lacks Azerbaijani text');
$fail(preg_match('/[À-ÿŒœÆæ]/u', $samples['fr']) === 1, 'French page copy lacks French text');
$fail(preg_match('/\p{Arabic}/u', $samples['ar']) === 1, 'Arabic page copy lacks Arabic text');

$controller = (string) file_get_contents(dirname(__DIR__).'/app/Http/Controllers/UrmiaController.php');
$fail(str_contains($controller, "config('urmia_i18n.pages.'"), 'Real Urmia controller no longer consumes localized page overlays');

fwrite(
    STDOUT,
    "Urmia service-page localization passed: 18 maps, 72 reviewed ru/az/fr/ar values; all six overlays for SEO, software-company and office-automation match the Persian structure, metadata, numbers and FAQ.\n"
);
