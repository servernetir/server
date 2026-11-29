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

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    $options = array_slice($argv, 1);
    if (array_diff($options, ['--json']) !== []) {
        fwrite(STDERR, "Usage: localization-config-audit.php [--json]\n");
        exit(2);
    }
    $files = localizationConfigAudit(dirname(__DIR__));
    $missing = array_fill_keys(TARGET_LOCALES, 0);
    $total = 0;
    foreach ($files as $maps) {
        $total += count($maps);
        foreach ($maps as $map) {
            foreach ($map['missing'] as $locale) {
                $missing[$locale]++;
            }
        }
    }
    if (in_array('--json', $options, true)) {
        echo json_encode(['candidate_maps' => $total, 'missing_by_locale' => $missing, 'files' => $files, 'runtime_data_verified' => false], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR).PHP_EOL;
    } else {
        printf("%d candidate locale maps in %d config files (static source, not runtime data)\n", $total, count($files));
        foreach ($missing as $locale => $count) {
            printf("  %s: %d candidate maps missing a locale entry\n", $locale, $count);
        }
    }
}
