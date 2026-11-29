<?php

declare(strict_types=1);

require dirname(__DIR__).'/scripts/localization-batch.php';

function batchExpect(bool $result, string $message): void
{
    if (! $result) {
        throw new RuntimeException($message);
    }
}

function batchReject(callable $operation): void
{
    try {
        $operation();
    } catch (UnexpectedValueException) {
        return;
    }
    throw new RuntimeException('An invalid batch was accepted');
}

$original = ['page' => ['title' => 'Hi :name', 'route' => 'blog', 'parameters' => ['slug' => 'sample']], 'list' => ['First', 'Second']];
$source = ['original' => $original, 'flat' => flattenDictionary($original), 'sha256' => 'fixture'];
$first = exportBatch($source, 'fr', 'fixture', 0, 3);
$second = exportBatch($source, 'fr', 'fixture', 3, 2);
batchExpect($first['entries'][1]['locked'] && $first['entries'][1]['translation'] === 'blog', 'Route identifier must remain locked');
batchExpect($first['entries'][2]['locked'] && $first['entries'][2]['translation'] === 'sample', 'Route parameter must remain locked');
$first['entries'][0]['translation'] = 'Salut :name';
$second['entries'][0]['translation'] = 'Premier';
$second['entries'][1]['translation'] = 'Deuxième';
$complete = assembleBatches($source, 'fr', 'fixture', [$second, $first]);
batchExpect($complete === ['page' => ['title' => 'Salut :name', 'route' => 'blog', 'parameters' => ['slug' => 'sample']], 'list' => ['Premier', 'Deuxième']], 'Rebuild nested shape and order');
batchReject(fn () => assembleBatches($source, 'fr', 'fixture', [$first]));
batchReject(fn () => assembleBatches($source, 'fr', 'fixture', [$first, $first, $second]));
$stale = $first;
$stale['source_sha256'] = 'old';
batchReject(fn () => assembleBatches($source, 'fr', 'fixture', [$stale, $second]));
$wrong = $first;
$wrong['entries'][0]['translation'] = 'Salut';
batchReject(fn () => assembleBatches($source, 'fr', 'fixture', [$wrong, $second]));
$wrong = $first;
$wrong['entries'][2]['translation'] = 'exemple';
batchReject(fn () => assembleBatches($source, 'fr', 'fixture', [$wrong, $second]));
echo "Offline translation batch contract checks passed.\n";
