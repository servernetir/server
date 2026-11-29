<?php

declare(strict_types=1);

// Read dictionaries directly: Laravel's configured fallback must not inflate
// localization coverage. No application bootstrap, database or network calls.
const TARGET_LOCALES = ['ru', 'az', 'fr', 'ar'];
const STAGED_GROUPS = ['activity', 'ai', 'ai_experience', 'ai_studio', 'atlas', 'auth_notice', 'birthday', 'chat', 'cloud-order', 'cloud_store_guest', 'conversion', 'country-seo', 'customer-api', 'dns', 'domain-discovery', 'domain-management', 'domain-pricing', 'email-marketing', 'equipment', 'google', 'gpu', 'home_discovery', 'home_slides', 'hosting-connection', 'hosting-domains', 'hosting-seo', 'hourly', 'identity', 'identity_product', 'invoices', 'madar', 'n8n', 'pagination', 'panel', 'part_finder', 'payment-security', 'renewal', 'server-menu', 'shop_seo', 'storage', 'studio', 'studio_carousel', 'studio_download', 'studio_home', 'studio_landing', 'tool-next-step', 'transactional-email', 'vps-catalog', 'vps-guide', 'workspace'];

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

function markupTokens(string $value): array
{
    // Structural parity, not an HTML sanitizer. In particular, a translated
    // string rendered by Blade must not introduce tags or new attributes.
    preg_match_all('~</?[a-zA-Z][a-zA-Z0-9-]*(?:\s[^<>]*)?/?>~u', $value, $matches);

    return $matches[0];
}

function pluralSelectors(string $value): array
{
    preg_match_all('/(?:^|\|)\s*(\{\d+(?:,\d+)*\}|[\[\]](?:\d+|\*)\s*,\s*(?:\d+|\*)[\[\]])/u', $value, $matches);

    return $matches[1];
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
            } elseif (markupTokens($expected) !== markupTokens($actual)) {
                $invalid[$key] = 'markup';
            } elseif (pluralSelectors($expected) !== pluralSelectors($actual)) {
                $invalid[$key] = 'plural selectors';
            }
        } elseif ($expected !== $actual) {
            $invalid[$key] = 'non-text value changed';
        }
    }

    return ['missing' => $missing, 'extra' => $extra, 'invalid' => $invalid];
}

/** @return list<string> Explicitly staged shared/home/auth and error source files. */
function stagedUiFiles(string $websiteRoot): array
{
    $files = array_map(static fn (string $path): string => $websiteRoot.'/'.$path, [
        'resources/views/layouts/site.blade.php', 'resources/views/partials/header.blade.php',
        'resources/views/partials/footer.blade.php', 'resources/views/partials/server-menu.blade.php',
        'resources/views/pages/home.blade.php',
    ]);
    foreach (['resources/views/auth', 'resources/views/errors', 'app/Http/Controllers/Auth', 'app/Http/Middleware'] as $directory) {
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($websiteRoot.'/'.$directory, FilesystemIterator::SKIP_DOTS));
        foreach ($iterator as $file) {
            if ($file->isFile() && ! $file->isLink() && str_ends_with($file->getFilename(), '.php')) {
                $files[] = $file->getPathname();
            }
        }
    }
    sort($files, SORT_STRING);

    return $files;
}

/** @return list<string> Literal calls only; intentionally not dynamic view strings or config/CMS data. */
function literalTranslationKeys(string $source): array
{
    preg_match_all('~(?:\b(?:__|trans|trans_choice)|@lang)\s*\(\s*([\'\"])([a-zA-Z0-9_-]+\.[a-zA-Z0-9_.-]+)\1\s*(?=[,)])~', $source, $matches);
    $keys = array_values(array_unique($matches[2]));
    sort($keys, SORT_STRING);

    return $keys;
}

function stagedUiCoverage(string $websiteRoot, array $locales): array
{
    $root = $websiteRoot.'/lang';
    $reference = loadDictionary($root.'/en/ui.php');
    $required = [];
    foreach (stagedUiFiles($websiteRoot) as $path) {
        foreach (literalTranslationKeys((string) file_get_contents($path)) as $key) {
            if (str_starts_with($key, 'ui.')) {
                $required[substr($key, 3)] = true;
            }
        }
    }
    $unknown = array_diff_key($required, $reference);
    if ($unknown !== []) {
        throw new RuntimeException('Unknown staged UI reference keys: '.implode(', ', array_keys($unknown)));
    }
    $subset = array_intersect_key($reference, $required);
    $report = [];
    foreach ($locales as $locale) {
        $path = $root.'/'.$locale.'/ui.php';
        $target = is_file($path) ? loadDictionary($path) : [];
        $subsetResult = compareDictionaries($subset, array_intersect_key($target, $subset));
        // A later partial batch may add more valid UI keys. Validate all
        // supplied values but do not mistake this subset for full ui parity.
        $providedResult = compareDictionaries(array_intersect_key($reference, $target), $target);
        $report[$locale] = [
            'required_keys' => count($subset),
            'valid_required_keys' => count($subset) - count($subsetResult['missing']) - count($subsetResult['invalid']),
            'full_reference_keys' => count($reference),
            'subset_complete' => $subsetResult['missing'] === [] && $subsetResult['invalid'] === []
                && $providedResult['extra'] === [] && $providedResult['invalid'] === [],
            'missing' => $subsetResult['missing'],
            'extra' => $providedResult['extra'],
            'invalid' => $providedResult['invalid'],
        ];
    }

    return $report;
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

/** Existing partial candidate files must also preserve their exact reference structure. */
function providedLocalizationErrors(string $root, array $locales, array $groups): array
{
    $errors = [];
    foreach (localizationCoverage($root, $locales, $groups) as $locale => $rows) {
        foreach ($rows as $group => $row) {
            if ($row['exists'] && ($row['extra'] !== [] || $row['invalid'] !== [])) {
                $errors[$locale][$group] = ['extra' => $row['extra'], 'invalid' => $row['invalid']];
            }
        }
    }

    return $errors;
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
    $referenceGroups = $groups;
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
    if (in_array('--check-staged', $options, true)) {
        $uiSubset = stagedUiCoverage(dirname(__DIR__), TARGET_LOCALES);
        foreach ($uiSubset as $locale => $row) {
            $allComplete = $allComplete && $row['subset_complete'];
            if (! in_array('--json', $options, true)) {
                printf("%s: %d/%d shared/auth/error literal UI keys; full UI reference has %d keys (partial, not page parity)\n",
                    $locale, $row['valid_required_keys'], $row['required_keys'], $row['full_reference_keys']);
                if (! $row['subset_complete']) {
                    printf("  missing=%d extra=%d invalid=%d\n", count($row['missing']), count($row['extra']), count($row['invalid']));
                }
            }
        }
        $providedErrors = providedLocalizationErrors($root, TARGET_LOCALES, $referenceGroups);
        $allComplete = $allComplete && $providedErrors === [];
        if ($providedErrors !== []) {
            fwrite(STDERR, 'Invalid supplied candidate dictionary entries: '.json_encode($providedErrors, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE).PHP_EOL);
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
