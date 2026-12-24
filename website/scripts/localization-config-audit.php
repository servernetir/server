<?php

declare(strict_types=1);

require_once __DIR__.'/localization-coverage.php';

// Configs may evaluate environment variables, execute helpers, or contain
// operational metadata. This inventory only tokenizes source and reports
// candidate locale-map locations; it never requires/evaluates config files,
// prints their values, connects to a database, or calls a provider.
function configLocaleMaps(string $source): array
{
    $recognized = [...['fa', 'en', 'tr'], ...TARGET_LOCALES];
    $tokens = token_get_all($source);
    $frames = [];
    $maps = [];
    $count = count($tokens);
    $line = 1;
    for ($i = 0; $i < $count; $i++) {
        $token = $tokens[$i];
        if (is_array($token)) {
            [$kind, $text, $line] = $token;
            if ($kind === T_CONSTANT_ENCAPSED_STRING && $frames !== []) {
                $key = substr($text, 1, -1);
                if (in_array($key, $recognized, true)) {
                    $next = $i + 1;
                    while ($next < $count && is_array($tokens[$next]) && in_array($tokens[$next][0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)) {
                        $next++;
                    }
                    if ($next < $count && is_array($tokens[$next]) && $tokens[$next][0] === T_DOUBLE_ARROW) {
                        $frames[array_key_last($frames)]['locales'][$key] = true;
                    }
                }
            }
            $line += substr_count($text, "\n");
            continue;
        }
        if ($token === '[' || $token === '(' || $token === '{') {
            $frames[] = ['open' => $token, 'line' => $line, 'locales' => []];
        } elseif ($token === ']' || $token === ')' || $token === '}') {
            $frame = array_pop($frames);
            if ($frame === null || $frame['open'] !== [']' => '[', ')' => '(', '}' => '{'][$token]) {
                // Dynamic/interpolated syntax can create unmatched token
                // delimiters. Fail conservatively: don't invent an array.
                $frames = [];
                continue;
            }
            $keys = array_keys($frame['locales']);
            $legacy = array_values(array_intersect(['fa', 'en', 'tr'], $keys));
            if (count($legacy) < 2 || $frame['open'] === '{') {
                continue;
            }
            $maps[] = [
                'line' => $frame['line'],
                'legacy' => $legacy,
                'missing' => array_values(array_diff(TARGET_LOCALES, $keys)),
                'complete' => array_diff(TARGET_LOCALES, $keys) === [],
            ];
        } else {
            $line += substr_count($token, "\n");
        }
    }

    return $maps;
}

function localizationConfigAudit(string $websiteRoot): array
{
    $root = $websiteRoot.'/config';
    $files = [];
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
    foreach ($iterator as $file) {
        if (! $file->isFile() || $file->isLink() || ! str_ends_with($file->getFilename(), '.php')) {
            continue;
        }
        $maps = configLocaleMaps((string) file_get_contents($file->getPathname()));
        if ($maps !== []) {
            $relative = str_replace(DIRECTORY_SEPARATOR, '/', substr($file->getPathname(), strlen($websiteRoot) + 1));
            $files[$relative] = $maps;
        }
    }
    ksort($files, SORT_STRING);

    return $files;
}

/**
 * Return guarded classifications for static gaps that are verified elsewhere.
 *
 * A whole file is classified only while its exact per-locale gap count and all
 * evidence paths match this contract. Any drift makes the classification
 * stale and returns every candidate in that file to the unclassified backlog.
 */
function configLocaleClassifications(): array
{
    return [
        'config/lookup.php' => [
            'reason' => 'companion-config',
            'expected_missing_by_locale' => array_fill_keys(TARGET_LOCALES, 26),
            'evidence' => [
                'config/lookup-navigation.php',
                'config/lookup-record-copy.php',
                'tests/localization-config-audit-test.php',
                'tests/localization-lookup-detail-test.mjs',
            ],
        ],
        'config/servers.php' => [
            'reason' => 'companion-config',
            'expected_missing_by_locale' => array_fill_keys(TARGET_LOCALES, 40),
            'evidence' => [
                'config/menu-hardware.php',
                'app/Http/Controllers/ServerShopController.php',
                'tests/Feature/PublicMenuPagesTest.php',
            ],
        ],
        'config/servernet.php' => [
            'reason' => 'operational-locale-contract',
            'expected_missing_by_locale' => array_fill_keys(TARGET_LOCALES, 2),
            'evidence' => [
                'tests/Feature/PublicNavigationLocaleCoverageTest.php',
            ],
        ],
        'config/solutions.php' => [
            'reason' => 'controller-translation-source',
            'expected_missing_by_locale' => array_fill_keys(TARGET_LOCALES, 1),
            'evidence' => [
                'app/Http/Controllers/SolutionController.php',
                'lang/en/transactional-email.php',
                'lang/ru/transactional-email.php',
                'lang/az/transactional-email.php',
                'lang/fr/transactional-email.php',
                'lang/ar/transactional-email.php',
            ],
        ],
    ];
}

function localizationConfigAuditReport(string $websiteRoot, ?array $files = null): array
{
    $files ??= localizationConfigAudit($websiteRoot);
    $rawMissing = array_fill_keys(TARGET_LOCALES, 0);
    $unclassified = array_fill_keys(TARGET_LOCALES, 0);
    $classifiedByReason = [];
    $classifiedFiles = [];
    $total = 0;

    foreach ($files as $maps) {
        $total += count($maps);
        foreach ($maps as $map) {
            foreach ($map['missing'] as $locale) {
                $rawMissing[$locale]++;
            }
        }
    }

    $contracts = configLocaleClassifications();
    foreach ($files as $path => $maps) {
        $actual = array_fill_keys(TARGET_LOCALES, 0);
        foreach ($maps as $map) {
            foreach ($map['missing'] as $locale) {
                $actual[$locale]++;
            }
        }

        $contract = $contracts[$path] ?? null;
        if ($contract === null) {
            foreach ($actual as $locale => $count) {
                $unclassified[$locale] += $count;
            }
            continue;
        }

        $missingEvidence = array_values(array_filter(
            $contract['evidence'],
            static fn (string $evidence): bool => ! is_file($websiteRoot.'/'.$evidence)
        ));
        $verified = $actual === $contract['expected_missing_by_locale'] && $missingEvidence === [];
        $classifiedFiles[$path] = [
            'status' => $verified ? 'verified' : 'stale',
            'reason' => $contract['reason'],
            'missing_by_locale' => $actual,
            'expected_missing_by_locale' => $contract['expected_missing_by_locale'],
            'evidence' => $contract['evidence'],
            'missing_evidence' => $missingEvidence,
        ];

        if (! $verified) {
            foreach ($actual as $locale => $count) {
                $unclassified[$locale] += $count;
            }
            continue;
        }

        $classifiedByReason[$contract['reason']] ??= array_fill_keys(TARGET_LOCALES, 0);
        foreach ($actual as $locale => $count) {
            $classifiedByReason[$contract['reason']][$locale] += $count;
        }
    }
    ksort($classifiedByReason, SORT_STRING);
    ksort($classifiedFiles, SORT_STRING);

    return [
        'candidate_maps' => $total,
        'raw_missing_by_locale' => $rawMissing,
        // Backward-compatible name retained for existing consumers.
        'missing_by_locale' => $rawMissing,
        'classified_by_reason' => $classifiedByReason,
        'classified_files' => $classifiedFiles,
        'unclassified_missing_by_locale' => $unclassified,
        'files' => $files,
        'runtime_data_verified' => false,
    ];
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    $options = array_slice($argv, 1);
    if (array_diff($options, ['--json']) !== []) {
        fwrite(STDERR, "Usage: localization-config-audit.php [--json]\n");
        exit(2);
    }

    $report = localizationConfigAuditReport(dirname(__DIR__));
    if (in_array('--json', $options, true)) {
        echo json_encode($report, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR).PHP_EOL;
    } else {
        printf(
            "%d candidate locale maps in %d config files (static source, not runtime data)\n",
            $report['candidate_maps'],
            count($report['files'])
        );
        foreach (TARGET_LOCALES as $locale) {
            $classified = $report['raw_missing_by_locale'][$locale] - $report['unclassified_missing_by_locale'][$locale];
            printf(
                "  %s: %d raw inline gaps; %d guarded classifications; %d unclassified candidates\n",
                $locale,
                $report['raw_missing_by_locale'][$locale],
                $classified,
                $report['unclassified_missing_by_locale'][$locale]
            );
        }
        foreach ($report['classified_files'] as $path => $classification) {
            printf(
                "  [%s] %s: %s\n",
                $classification['status'],
                $path,
                $classification['reason']
            );
        }
    }
}
