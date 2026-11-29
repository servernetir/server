<?php

declare(strict_types=1);

require_once __DIR__.'/localization-coverage.php';

// Read-only static inventory of the real frontend templates. This is not a
// router, page renderer, CMS export, or permission to publish any language.
function scanLocalizationSurface(string $source): array
{
    $source = preg_replace('~\{\{--.*?--\}\}~s', '', $source) ?? $source;
    $call = '~(?:\b(?:__|trans|trans_choice|Lang::get)|@lang)\s*\(~';
    preg_match_all($call, $source, $allCalls);
    preg_match_all('~(?:\b(?:__|trans|trans_choice|Lang::get)|@lang)\s*\(\s*([\'\"])([a-zA-Z0-9_-]+(?:\.[a-zA-Z0-9_.-]+)?)\1\s*(?=[,)])~', $source, $literal);
    preg_match_all('~@(?:extends|include|includeIf|includeWhen|includeUnless|component)\s*\(\s*([\'\"])([a-zA-Z0-9_.-]+)\1~', $source, $includes);
    preg_match_all('~@(?:extends|include|includeIf|includeWhen|includeUnless|component)\s*\(~', $source, $allIncludes);
    preg_match_all('~\blc\s*\(~', $source, $localizedData);
    preg_match_all('~\$isFa\b|\bgetLocale\s*\(~', $source, $localeBranches);

    return [
        'references' => array_values(array_unique($literal[2])),
        'includes' => array_values(array_unique($includes[2])),
        'dynamic_translation_calls' => max(0, count($allCalls[0]) - count($literal[0])),
        'dynamic_include_calls' => max(0, count($allIncludes[0]) - count($includes[0])),
        'localized_data_calls' => count($localizedData[0]),
        'locale_branches' => count($localeBranches[0]),
    ];
}

/** @return array<string, array> View name mapped to the surface's static scan. */
function localizationSurfaces(string $websiteRoot): array
{
    $root = $websiteRoot.'/resources/views';
    // Admin, privileged authorization and system setup are intentionally
    // excluded. A new public/customer view directory is included by default.
    $surfaces = [];
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
    foreach ($iterator as $file) {
        if (! $file->isFile() || $file->isLink() || ! str_ends_with($file->getFilename(), '.blade.php')) {
            continue;
        }
        $relative = substr($file->getPathname(), strlen($root) + 1, -10);
        if (preg_match('~^(?:admin|mcp-admin|system)/~', str_replace(DIRECTORY_SEPARATOR, '/', $relative))) {
            continue;
        }
        $name = str_replace(DIRECTORY_SEPARATOR, '.', $relative);
        $surfaces[$name] = scanLocalizationSurface((string) file_get_contents($file->getPathname()));
    }
    ksort($surfaces, SORT_STRING);

    return $surfaces;
}

/** Resolve static include/extends dependencies without guessing dynamic view names. */
function combinedLocalizationSurface(string $name, array $surfaces): array
{
    $pending = [$name];
    $visited = [];
    $references = [];
    $unresolved = [];
    $counts = ['dynamic_translation_calls' => 0, 'dynamic_include_calls' => 0, 'localized_data_calls' => 0, 'locale_branches' => 0];
    while ($pending !== []) {
        $current = array_pop($pending);
        if (isset($visited[$current])) {
            continue;
        }
        $visited[$current] = true;
        if (! isset($surfaces[$current])) {
            $unresolved[$current] = true;
            continue;
        }
        $scan = $surfaces[$current];
        foreach ($scan['references'] as $reference) {
            $references[$reference] = true;
        }
        array_push($pending, ...$scan['includes']);
        foreach ($counts as $key => $count) {
            $counts[$key] += $scan[$key];
        }
    }
    $keys = array_keys($references);
    sort($keys, SORT_STRING);

    return ['references' => $keys, 'views_scanned' => count($visited) - count($unresolved),
        'unresolved_includes' => array_keys($unresolved), ...$counts];
}

/** Expand a whole-group literal such as __('storage') to the source keys. */
function expandLocalizationReferences(array $references, array $english): array
{
    $expanded = [];
    $unresolved = [];
    foreach ($references as $reference) {
        [$group, $key] = array_pad(explode('.', $reference, 2), 2, null);
        if (! isset($english[$group])) {
            $unresolved[] = $reference;
            continue;
        }
        $matches = [];
        foreach ($english[$group] as $name => $value) {
            if ($key === null || $name === $key || str_starts_with($name, $key.'.')) {
                $matches[$group.'.'.$name] = $value;
            }
        }
        if ($matches === []) {
            $unresolved[] = $reference;
        }
        $expanded += $matches;
    }

    return [$expanded, $unresolved];
}

function localizationPageAudit(string $websiteRoot, array $locales): array
{
    $surfaces = localizationSurfaces($websiteRoot);
    $english = [];
    $targets = [];
    foreach (glob($websiteRoot.'/lang/en/*.php') ?: [] as $file) {
        $group = basename($file, '.php');
        $english[$group] = loadDictionary($file);
        foreach ($locales as $locale) {
            $path = $websiteRoot.'/lang/'.$locale.'/'.$group.'.php';
            if (! is_file($path)) {
                continue;
            }
            foreach (loadDictionary($path) as $key => $value) {
                $targets[$locale][$group.'.'.$key] = $value;
            }
        }
    }
    $report = [];
    foreach (array_keys($surfaces) as $name) {
        if (preg_match('/^(?:layouts|partials|components|panel|pagination)\./', $name)) {
            continue;
        }
        $surface = combinedLocalizationSurface($name, $surfaces);
        [$reference, $unresolved] = expandLocalizationReferences($surface['references'], $english);
        foreach ($locales as $locale) {
            $target = array_intersect_key($targets[$locale] ?? [], $reference);
            $comparison = compareDictionaries($reference, $target);
            $report[$locale][$name] = [
                'literal_keys' => count($reference),
                'valid_literal_keys' => count($reference) - count($comparison['missing']) - count($comparison['invalid']),
                'missing' => $comparison['missing'],
                'invalid' => $comparison['invalid'],
                'unresolved_references' => $unresolved,
                'unresolved_includes' => $surface['unresolved_includes'],
                'views_scanned' => $surface['views_scanned'],
                'dynamic_translation_calls' => $surface['dynamic_translation_calls'],
                'dynamic_include_calls' => $surface['dynamic_include_calls'],
                'localized_data_calls' => $surface['localized_data_calls'],
                'locale_branches' => $surface['locale_branches'],
                // A green static report must never create an SEO alternate,
                // enable a route or assert real page parity by itself.
                'render_verified' => false,
                'publication_ready' => false,
            ];
        }
    }

    return $report;
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    $args = array_slice($argv, 1);
    if (array_diff($args, ['--json']) !== []) {
        fwrite(STDERR, "Usage: php scripts/localization-page-audit.php [--json]\n");
        exit(2);
    }
    $report = localizationPageAudit(dirname(__DIR__), TARGET_LOCALES);
    if (in_array('--json', $args, true)) {
        echo json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR).PHP_EOL;
    } else {
        foreach ($report as $locale => $views) {
            $literalComplete = count(array_filter($views, static fn (array $view): bool => $view['literal_keys'] > 0
                && $view['missing'] === [] && $view['invalid'] === [] && $view['unresolved_references'] === []));
            $manualReview = count(array_filter($views, static fn (array $view): bool => $view['dynamic_translation_calls'] > 0
                || $view['dynamic_include_calls'] > 0 || $view['localized_data_calls'] > 0 || $view['locale_branches'] > 0
                || $view['unresolved_includes'] !== []));
            printf("%s: %d frontend templates, %d with all observed literal keys; %d need dynamic/data review; 0 render/publication verified by this audit\n",
                $locale, count($views), $literalComplete, $manualReview);
        }
    }
}
