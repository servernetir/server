<?php

declare(strict_types=1);

require_once __DIR__.'/localization-coverage.php';

// Offline translation handoff. Export only the public source dictionaries;
// never bootstrap Laravel or read customer content, environment variables or
// credentials. Untrusted translated text is data, not PHP or shell commands.
const BATCH_SCHEMA = 1;

function batchSource(string $root, string $locale, string $group): array
{
    if (! in_array($locale, TARGET_LOCALES, true) || ! preg_match('/\A[a-z0-9_-]+\z/D', $group)) {
        throw new InvalidArgumentException('Unknown target language or dictionary');
    }
    $path = $root.'/en/'.$group.'.php';
    if (! is_file($path)) {
        throw new InvalidArgumentException('Unknown reference dictionary');
    }
    $original = require $path;
    if (! is_array($original)) {
        throw new UnexpectedValueException('Expected a translation array');
    }

    return ['original' => $original, 'flat' => flattenDictionary($original), 'sha256' => hash_file('sha256', $path)];
}

function lockedBatchValue(string $key, mixed $value): bool
{
    // Exact identifier fields in localized content are not copy. Keep route
    // parameters, slugs, and explicit currency units even for an Arabic locale.
    return ! is_string($value) || preg_match('/(?:^|\.)(?:route|slug|other_slug|currency_unit)(?:$|\.)/', $key) === 1
        || str_contains('.'.$key.'.', '.parameters.');
}

function exportBatch(array $source, string $locale, string $group, int $offset, int $limit): array
{
    if ($offset < 0 || $limit < 1 || $limit > 200) {
        throw new InvalidArgumentException('Offset must be nonnegative; batch size must be 1–200');
    }
    $entries = [];
    foreach (array_slice($source['flat'], $offset, $limit, true) as $key => $value) {
        $locked = lockedBatchValue((string) $key, $value);
        $entries[] = ['key' => (string) $key, 'source' => $value, 'locked' => $locked, 'translation' => $locked ? $value : null];
    }

    return ['schema' => BATCH_SCHEMA, 'locale' => $locale, 'group' => $group, 'source_sha256' => $source['sha256'], 'offset' => $offset, 'entries' => $entries];
}

function replaceBatchLeaves(array $original, array $translations, string $prefix = ''): array
{
    foreach ($original as $key => $value) {
        $path = $prefix === '' ? (string) $key : $prefix.'.'.$key;
        $original[$key] = is_array($value) ? replaceBatchLeaves($value, $translations, $path) : $translations[$path];
    }

    return $original;
}

function assembleBatches(array $source, string $locale, string $group, array $batches): array
{
    $translations = [];
    foreach ($batches as $batch) {
        if (! is_array($batch) || ($batch['schema'] ?? null) !== BATCH_SCHEMA || ($batch['locale'] ?? null) !== $locale
            || ($batch['group'] ?? null) !== $group || ($batch['source_sha256'] ?? null) !== $source['sha256']
            || ! is_array($batch['entries'] ?? null)) {
            throw new UnexpectedValueException('Invalid or stale translation batch');
        }
        foreach ($batch['entries'] as $entry) {
            $key = $entry['key'] ?? null;
            if (! is_string($key) || ! array_key_exists($key, $source['flat']) || array_key_exists($key, $translations)
                || ! array_key_exists('source', $entry) || $entry['source'] !== $source['flat'][$key]
                || ! array_key_exists('translation', $entry)) {
                throw new UnexpectedValueException('Unknown, duplicate or changed reference entry');
            }
            $value = $entry['translation'];
            if (lockedBatchValue($key, $source['flat'][$key]) && $value !== $source['flat'][$key]) {
                throw new UnexpectedValueException('Contract value changed: '.$key);
            }
            $translations[$key] = $value;
        }
    }
    $validation = compareDictionaries($source['flat'], $translations);
    if ($validation !== ['missing' => [], 'extra' => [], 'invalid' => []]) {
        throw new UnexpectedValueException('Incomplete or structurally invalid translations: '.json_encode($validation, JSON_THROW_ON_ERROR));
    }

    return replaceBatchLeaves($source['original'], $translations);
}

function batchMain(array $args): int
{
    try {
        [, $command, $locale, $group] = array_pad($args, 4, null);
        if (! is_string($locale) || ! is_string($group)) {
            throw new InvalidArgumentException('Usage: localization-batch.php export LOCALE GROUP OFFSET LIMIT | assemble LOCALE GROUP BATCH.json [BATCH2.json …]');
        }
        $source = batchSource(dirname(__DIR__).'/lang', $locale, $group);
        if ($command === 'export') {
            if (count($args) !== 6 || ! ctype_digit($args[4]) || ! ctype_digit($args[5])) {
                throw new InvalidArgumentException('Supply explicit numeric offset and limit');
            }
            echo json_encode(exportBatch($source, $locale, $group, (int) $args[4], (int) $args[5]), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR).PHP_EOL;
        } elseif ($command === 'assemble') {
            $paths = array_slice($args, 4);
            if ($paths === []) {
                throw new InvalidArgumentException('Supply one or more completed JSON files');
            }
            $batches = [];
            foreach ($paths as $path) {
                if (! is_file($path) || filesize($path) > 2_000_000) {
                    throw new InvalidArgumentException('Expected a bounded local JSON file');
                }
                $batches[] = json_decode((string) file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
            }
            // var_export serializes strings safely. The caller reviews the
            // result and chooses its destination; this script writes no files.
            echo "<?php\n\nreturn ".var_export(assembleBatches($source, $locale, $group, $batches), true).";\n";
        } else {
            throw new InvalidArgumentException('Unknown batch command');
        }

        return 0;
    } catch (Throwable $error) {
        fwrite(STDERR, $error->getMessage().PHP_EOL);

        return 1;
    }
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    exit(batchMain($argv));
}
