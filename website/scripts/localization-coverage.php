<?php

declare(strict_types=1);

// Read dictionaries directly: Laravel's configured fallback must not inflate
// localization coverage. No application bootstrap, database or network calls.
const TARGET_LOCALES = ['ru', 'az', 'fr', 'ar'];
const STAGED_GROUPS = ['ai_studio', 'auth_notice', 'cloud-order', 'cloud_store_guest', 'domain-discovery', 'domain-management', 'domain-pricing', 'google', 'gpu', 'home_discovery', 'home_slides', 'hosting-connection', 'hosting-domains', 'hosting-seo', 'n8n', 'pagination', 'server-menu', 'studio_carousel', 'studio_landing', 'vps-catalog', 'workspace'];

function flattenDictionary(array $dictionary, string $prefix = ''): array
{
    $result = [];
    foreach ($dictionary as $key => $value) {
        $path = $prefix === '' ? (string) $key : $prefix.'.'.$key;
        if (is_array($value)) {
            $result += flattenDictionary($value, $path);
        } else {
            $result[$path] = $value;
        }
    }

    return $result;
}

function loadDictionary(string $path): array
{
    $dictionary = require $path;
    if (! is_array($dictionary)) {
        throw new UnexpectedValueException('Not a translation array: '.basename($path));
    }

    return flattenDictionary($dictionary);
}

function placeholders(string $value): array
{
    // Only Laravel placeholders, not URL schemes or identifiers like ai:native.
    preg_match_all('/(?<![\\p{L}\\p{N}_:]):[a-zA-Z_][a-zA-Z0-9_]*/u', $value, $matches);
    $names = array_values(array_unique($matches[0]));
    sort($names, SORT_STRING);

    return $names;
}

/** Structural validation only; brand names may legitimately be untranslated. */
function compareDictionaries(array $source, array $target): array
{
    $missing = array_keys(array_diff_key($source, $target));
    $extra = array_keys(array_diff_key($target, $source));
    $invalid = [];
    foreach (array_intersect_key($source, $target) as $key => $expected) {
        $actual = $target[$key];
        if (gettype($expected) !== gettype($actual)) {
            $invalid[$key] = 'type';
        } elseif (is_string($expected) && is_string($actual)) {
            if (trim($expected) !== '' && trim($actual) === '') {
                $invalid[$key] = 'empty';
            } elseif (placeholders($expected) !== placeholders($actual)) {
                $invalid[$key] = 'placeholders';
            }
        } elseif ($expected !== $actual) {
            $invalid[$key] = 'non-text value changed';
        }
    }

    return ['missing' => $missing, 'extra' => $extra, 'invalid' => $invalid];
}

function localizationCoverage(string $root, array $locales, array $groups): array
{
    $report = [];
    foreach ($groups as $group) {
        $source = loadDictionary($root.'/en/'.$group.'.php');
        foreach ($locales as $locale) {
            $path = $root.'/'.$locale.'/'.$group.'.php';
            $exists = is_file($path);
            $result = compareDictionaries($source, $exists ? loadDictionary($path) : []);
            $report[$locale][$group] = [
                'exists' => $exists,
                'reference_keys' => count($source),
                'valid_keys' => count($source) - count($result['missing']) - count($result['invalid']),
                'complete' => $exists && $result['missing'] === [] && $result['extra'] === [] && $result['invalid'] === [],
                ...$result,
            ];
        }
    }

    return $report;
}

function main(array $args): int
{
    $options = array_slice($args, 1);
    $allowed = ['--check-staged', '--require-complete', '--json'];
    if (array_diff($options, $allowed) !== [] || (in_array('--check-staged', $options, true) && in_array('--require-complete', $options, true))) {
        fwrite(STDERR, "Usage: php scripts/localization-coverage.php [--check-staged | --require-complete] [--json]\n");

        return 2;
    }

    $root = dirname(__DIR__).'/lang';
    $groups = array_map(static fn (string $path): string => basename($path, '.php'), glob($root.'/en/*.php') ?: []);
    if ($groups === []) {
        throw new RuntimeException('English reference dictionaries were not found');
    }
    sort($groups, SORT_STRING);
    if (in_array('--check-staged', $options, true)) {
        $groups = STAGED_GROUPS;
    }
    $report = localizationCoverage($root, TARGET_LOCALES, $groups);
    $allComplete = true;
    foreach ($report as $locale => $rows) {
        $complete = count(array_filter($rows, static fn (array $row): bool => $row['complete']));
        $allComplete = $allComplete && $complete === count($rows);
        if (! in_array('--json', $options, true)) {
            printf("%s: %d/%d complete dictionaries, %d/%d structurally valid translation keys\n", $locale, $complete, count($rows), array_sum(array_column($rows, 'valid_keys')), array_sum(array_column($rows, 'reference_keys')));
            foreach ($rows as $group => $row) {
                if (! $row['complete']) {
                    printf("  %s: %s; missing=%d extra=%d invalid=%d\n", $group, $row['exists'] ? 'incomplete' : 'absent', count($row['missing']), count($row['extra']), count($row['invalid']));
                }
            }
        }
    }
    if (in_array('--json', $options, true)) {
        echo json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR).PHP_EOL;
    }

    // Advisory inventory by default. Both explicit gates fail closed. A
    // passing dictionary gate is never by itself authorization to publish.
    $strict = in_array('--check-staged', $options, true) || in_array('--require-complete', $options, true);

    return $strict && ! $allComplete ? 1 : 0;
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    exit(main($argv));
}
