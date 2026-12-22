<?php

declare(strict_types=1);

require_once dirname(__DIR__).'/scripts/localization-coverage.php';

$root = dirname(__DIR__);
$content = require $root.'/resources/content/domain-transfer.php';
$view = file_get_contents($root.'/resources/views/pages/domain-transfer.blade.php');
function check(bool $condition, string $message): void
{
    if (! $condition) {
        throw new RuntimeException($message);
    }
}

// Exercise the real array consumed by the shared storefront and ensure that
// the reference dictionaries expose that same text, not a second copy.
check(str_contains($view, "require resource_path('content/domain-transfer.php')"), 'Shared storefront content path changed');
check(str_contains($view, "trans('domain-transfer')"), 'Native overlay path changed');
$reference = loadDictionary($root.'/lang/en/domain-transfer.php');
check($reference !== [], 'Domain-transfer reference content must not be empty');
foreach (['fa', 'en', 'tr', 'ru', 'az', 'fr', 'ar'] as $locale) {
    $dictionary = require $root.'/lang/'.$locale.'/domain-transfer.php';
    $flattened = flattenDictionary($dictionary);
    check(compareDictionaries($reference, $flattened) === ['missing' => [], 'extra' => [], 'invalid' => []],
        "$locale domain-transfer structural parity");
    foreach ($flattened as $key => $value) {
        check(is_string($value) && trim($value) !== '', "$locale/$key must contain actual text");
        if ($locale !== 'en') {
            check($value !== $reference[$key], "$locale/$key must not be copied English");
        }
    }
    foreach (['why_items' => 4, 'need_items' => 4, 'how_steps' => 4, 'honest_items' => 4, 'faqs' => 5] as $group => $count) {
        check(count($dictionary[$group]) === $count, "$locale/$group cardinality");
        if ($group !== 'honest_items') {
            foreach ($dictionary[$group] as $row) {
                check(array_keys($row) === [0, 1], "$locale/$group title/body structure");
            }
        }
    }
    // Markdown emphasis is rendered by the escaped shared view.
    check(substr_count($dictionary['honest_items'][1], '**') === 2, "$locale credit notice emphasis");
    if (in_array($locale, ['fa', 'en', 'tr'], true)) {
        $fromContent = array_map(static fn (array $map) => $map[$locale], $content);
        check($dictionary === $fromContent, "$locale shared source/dictionary drift");
    }
}
$turkish = loadDictionary($root.'/lang/tr/domain-transfer.php');
foreach ([
    'meta_desc' => ['7/24'],
    'need_items.0.1' => ['clientTransferProhibited'],
    'need_items.1.0' => ['EPP'],
    'need_items.2.1' => ['WHOIS'],
    'need_items.3.0' => ['60'],
    'need_items.3.1' => ['ICANN', '60'],
    'honest_items.2' => ['.ir', 'IRNIC'],
    'faqs.0.1' => ['DNS'],
] as $key => $tokens) {
    foreach ($tokens as $token) {
        check(str_contains($turkish[$key], $token), "Turkish source must preserve $key token $token");
    }
}
check(str_contains($turkish['honest_items.1'], 'hesap bakiyenize'), 'Refund credit destination must remain account balance');
check(preg_match('/[çğıöşüİ]/u', $turkish['title']) === 1, 'Turkish title should use native orthography');

echo "Domain-transfer: seven locale dictionaries, ".count($reference)." leaves each, five content lists, exact fa/en/tr source and Turkish technical tokens verified.\n";
