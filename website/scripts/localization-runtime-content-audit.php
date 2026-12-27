<?php

declare(strict_types=1);

/**
 * Audit locale data that is assembled at runtime from more than one config.
 *
 * The static config tokenizer intentionally cannot see these overlays. This
 * command requires only the allow-listed, data-only files below; it does not
 * bootstrap Laravel, read env values, connect to a database or call a network.
 */

const RUNTIME_LOCALES = ['fa', 'en', 'tr', 'ru', 'az', 'fr', 'ar'];
const RUNTIME_TARGET_LOCALES = ['ru', 'az', 'fr', 'ar'];

function runtimeFlatten(array $value, string $prefix = ''): array
{
    $result = [];
    foreach ($value as $key => $item) {
        $path = $prefix === '' ? (string) $key : $prefix.'.'.$key;
        if (is_array($item)) {
            $result += runtimeFlatten($item, $path);
        } else {
            $result[$path] = $item;
        }
    }

    return $result;
}

function runtimeMissing(array $source, array $translated): array
{
    return array_keys(array_diff_key(runtimeFlatten($source), runtimeFlatten($translated)));
}

function runtimeNonEmpty(mixed $value): bool
{
    return is_string($value) ? trim($value) !== '' : $value !== null;
}

function auditRuntimeLocalizedContent(string $websiteRoot): array
{
    $lookup = require $websiteRoot.'/config/lookup.php';
    $lookupCopy = require $websiteRoot.'/config/lookup-record-copy.php';
    $lookupNavigation = require $websiteRoot.'/config/lookup-navigation.php';
    $servers = require $websiteRoot.'/config/servers.php';
    $hardware = require $websiteRoot.'/config/menu-hardware.php';
    $solutions = require $websiteRoot.'/config/solutions.php';

    $report = [];
    foreach (RUNTIME_LOCALES as $locale) {
        $errors = [];

        foreach ($lookup['types'] as $type => $definition) {
            if (in_array($locale, RUNTIME_TARGET_LOCALES, true)) {
                $source = $definition['en'];
                unset($source['t'], $source['placeholder']);
                $translated = $lookupCopy[$type][$locale] ?? [];
                $missing = runtimeMissing($source, $translated);
                if ($missing !== []) {
                    $errors[] = "lookup.$type.$locale missing ".implode(',', $missing);
                }
                if (! runtimeNonEmpty($lookupNavigation['labels'][$type][$locale] ?? null)) {
                    $errors[] = "lookup.$type.$locale missing navigation label";
                }
            } elseif (! isset($definition[$locale]) || runtimeMissing($definition['en'], $definition[$locale]) !== []) {
                $errors[] = "lookup.$type.$locale incomplete base content";
            }
        }
        foreach (array_keys($lookup['groups']) as $group) {
            $label = in_array($locale, RUNTIME_TARGET_LOCALES, true)
                ? ($lookupNavigation['groups'][$group][$locale] ?? null)
                : ($lookup['groups'][$group][$locale] ?? null);
            if (! runtimeNonEmpty($label)) {
                $errors[] = "lookup group $group.$locale missing label";
            }
        }

        $specCount = 0;
        foreach ($servers['models'] as $slug => $model) {
            $base = $model['en'] ?? [];
            $local = $model[$locale] ?? [];
            foreach ($hardware['copy'][$slug][$locale] ?? [] as $field => $value) {
                if (($base[$field] ?? null) === ($hardware['source'][$slug][$field] ?? null)) {
                    $local[$field] ??= $value;
                }
            }
            $missing = runtimeMissing($base, $local);
            if ($missing !== []) {
                $errors[] = "servers.$slug.$locale missing ".implode(',', $missing);
            }
            foreach ($model['specs'] ?? [] as $index => $spec) {
                $specCount++;
                $value = $spec[$locale] ?? ($hardware['specs'][$spec['en'] ?? ''][$locale] ?? null);
                $label = $spec['label'][$locale] ?? ($hardware['labels'][$spec['label']['en'] ?? ''][$locale] ?? null);
                if (! runtimeNonEmpty($value)) {
                    $errors[] = "servers.$slug.specs.$index.$locale missing value";
                }
                if (! runtimeNonEmpty($label)) {
                    $errors[] = "servers.$slug.specs.$index.$locale missing label";
                }
            }
        }

        $solutionCount = 0;
        foreach ($solutions as $slug => $solution) {
            $solutionCount++;
            if ($slug === 'email') {
                $email = require $websiteRoot.'/lang/'.$locale.'/transactional-email.php';
                foreach (['meta_title', 'meta_description'] as $key) {
                    if (! runtimeNonEmpty($email[$key] ?? null)) {
                        $errors[] = "solutions.email.$locale missing transactional-email.$key";
                    }
                }
                continue;
            }
            $missing = runtimeMissing($solution['en'] ?? [], $solution[$locale] ?? []);
            if ($missing !== []) {
                $errors[] = "solutions.$slug.$locale missing ".implode(',', $missing);
            }
        }

        $report[$locale] = [
            'lookup_types' => count($lookup['types']),
            'server_models' => count($servers['models']),
            'server_specs' => $specCount,
            'solutions' => $solutionCount,
            'errors' => $errors,
        ];
    }

    return $report;
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    $options = array_slice($argv, 1);
    if (array_diff($options, ['--json']) !== []) {
        fwrite(STDERR, "Usage: localization-runtime-content-audit.php [--json]\n");
        exit(2);
    }
    $report = auditRuntimeLocalizedContent(dirname(__DIR__));
    $ok = true;
    foreach ($report as $locale => $row) {
        $ok = $ok && $row['errors'] === [];
        if (! in_array('--json', $options, true)) {
            printf(
                "%s: lookup=%d, server models=%d, server specs=%d, solutions=%d, errors=%d\n",
                $locale,
                $row['lookup_types'],
                $row['server_models'],
                $row['server_specs'],
                $row['solutions'],
                count($row['errors']),
            );
            foreach ($row['errors'] as $error) {
                printf("  %s\n", $error);
            }
        }
    }
    if (in_array('--json', $options, true)) {
        echo json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR).PHP_EOL;
    }

    exit($ok ? 0 : 1);
}
