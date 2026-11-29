<?php

declare(strict_types=1);

require dirname(__DIR__).'/scripts/localization-coverage.php';

function expectSame(mixed $expected, mixed $actual, string $message): void
{
    if ($expected !== $actual) {
        throw new RuntimeException($message.'; expected '.var_export($expected, true).', got '.var_export($actual, true));
    }
}

$source = flattenDictionary(['nested' => ['name' => 'Hello :name, :count items'], 'page' => 'Page :page', 'brand' => 'ServerNet', 'limit' => 42]);
$good = flattenDictionary(['nested' => ['name' => ':count éléments pour :name'], 'page' => 'Page :page', 'brand' => 'ServerNet', 'limit' => 42]);
expectSame(['missing' => [], 'extra' => [], 'invalid' => []], compareDictionaries($source, $good), 'Reordered placeholders and proper brand names are valid');
$bad = ['nested.name' => 'Bonjour', 'brand' => '', 'limit' => '42', 'unknown' => 'x'];
expectSame(['missing' => ['page'], 'extra' => ['unknown'], 'invalid' => ['nested.name' => 'placeholders', 'brand' => 'empty', 'limit' => 'type']], compareDictionaries($source, $bad), 'Incomplete dictionaries must not pass');
expectSame([':page'], placeholders('https://example.test/path ai:native :page :page'), 'Only Laravel placeholders, deduplicated');

$root = dirname(__DIR__).'/lang';
$report = localizationCoverage($root, TARGET_LOCALES, STAGED_GROUPS);
foreach ($report as $locale => $groups) {
    foreach ($groups as $group => $result) {
        expectSame(true, $result['complete'], "$locale/$group must have real entries for all reference keys");
    }
    $hosting = loadDictionary($root.'/'.$locale.'/hosting-seo.php');
    expectSame('linux', $hosting['windows.other_slug'], "$locale/hosting-seo routing slug must not be translated");
    expectSame('windows', $hosting['linux.other_slug'], "$locale/hosting-seo routing slug must not be translated");
    expectSame('€', loadDictionary($root.'/'.$locale.'/domain-discovery.php')['currency_unit'], "$locale/domain-discovery currency must not change");
}

echo "Structural translation checks passed for all staged dictionaries.\n";
