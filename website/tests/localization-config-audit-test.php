<?php

declare(strict_types=1);

require dirname(__DIR__).'/scripts/localization-config-audit.php';

$fixture = <<<'FIXTURE'
<?php
return [
    'example' => [
        'fa' => 'text', 'en' => 'text', 'tr' => 'text',
        'ru' => 'text', 'ar' => 'text',
    ],
    'nested' => ['data' => ['fa' => env('NOT_READ'), 'en' => 'text', 'tr' => 'text']],
    'complete' => ['fa' => 'x', 'en' => 'x', 'tr' => 'x', 'ru' => 'x', 'az' => 'x', 'fr' => 'x', 'ar' => 'x'],
    'only_one' => ['fa' => 'not a locale map'],
];
FIXTURE;
$maps = configLocaleMaps($fixture);
if (count($maps) !== 3 || $maps[0]['missing'] !== ['az', 'fr'] || $maps[1]['missing'] !== TARGET_LOCALES || ! $maps[2]['complete']) {
    throw new RuntimeException('Config tokenizer failed to inventory exact nested locale-map keys');
}
if (str_contains(json_encode($maps, JSON_THROW_ON_ERROR), 'NOT_READ')) {
    throw new RuntimeException('Config values must never be emitted');
}
$real = localizationConfigAudit(dirname(__DIR__));
if (count($real) < 10 || ! isset($real['config/pages.php'], $real['config/catalog/cloud.php'])) {
    throw new RuntimeException('Expected actual public config locale maps to be inventoried');
}
echo "Static config localization inventory passed; no config execution or database access.\n";
