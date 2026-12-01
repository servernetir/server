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

// Wallet refund copy is shared by the customer view and its operational
// messages. Verify the native dictionaries directly instead of Laravel fallback.
$lang = dirname(__DIR__).'/lang';
$refundReference = loadDictionary($lang.'/en/refund.php');
foreach (TARGET_LOCALES as $locale) {
    $refund = loadDictionary($lang.'/'.$locale.'/refund.php');
    batchExpect(compareDictionaries($refundReference, $refund) === ['missing' => [], 'extra' => [], 'invalid' => []],
        "$locale/refund must match the full reference dictionary");
    foreach ($refundReference as $key => $english) {
        // Fixed identifier, native AZ cognate and shared FR currency notation.
        if ($key === 'admin_iban' || ($locale === 'az' && $key === 'status') || ($locale === 'fr' && $key === 'toman')) {
            continue;
        }
        batchExpect($refund[$key] !== $english, "$locale/refund.$key must not fall back to the English copy");
    }
    foreach ([
        'funding_bank' => ['IRT', 'IRR'],
        'invalid_receipt' => ['PDF', 'JPG', 'PNG', '10 MB'],
        'admin_receipt_help' => ['PDF', 'JPG', 'PNG', '10 MB'],
        'admin_document_fingerprint' => ['SHA-256'],
        'verified_bank' => ['IBAN'],
        'transferred' => ['IBAN'],
        'status_notice' => [':id', ':status'],
    ] as $key => $tokens) {
        foreach ($tokens as $token) {
            batchExpect(str_contains($refund[$key], $token), "$locale/refund.$key must preserve $token");
        }
    }
    batchExpect($refund['admin_iban'] === 'IBAN', "$locale/refund must preserve the bank identifier");
    batchExpect(str_contains($refund['toman'], 'IRT'), "$locale/refund must preserve the currency code");
}

// These groups contain dynamically selected invoice errors and campaign
// statuses as well as literal Blade references. Check the entire dictionaries.
foreach (['marketing', 'email-campaigns'] as $group) {
    $reference = loadDictionary($lang.'/en/'.$group.'.php');
    foreach (TARGET_LOCALES as $locale) {
        $target = loadDictionary($lang.'/'.$locale.'/'.$group.'.php');
        batchExpect(compareDictionaries($reference, $target) === ['missing' => [], 'extra' => [], 'invalid' => []],
            "$locale/$group must match the full reference dictionary");
        foreach ($reference as $key => $text) {
            batchExpect($target[$key] !== $text, "$locale/$group.$key must not use English copy");
        }
        if ($group === 'email-campaigns') {
            preg_match_all('/\{\{[^{}]+\}\}/u', $reference['template_help'], $sourceTokens);
            preg_match_all('/\{\{[^{}]+\}\}/u', $target['template_help'], $targetTokens);
            sort($sourceTokens[0], SORT_STRING);
            sort($targetTokens[0], SORT_STRING);
            batchExpect($sourceTokens[0] === $targetTokens[0] && count($targetTokens[0]) === 4,
                "$locale/$group must retain each supported personalization token exactly");
            foreach (['restore_help', 'restore_file'] as $key) {
                foreach (['CSV', 'email', 'name', 'full_name'] as $column) {
                    batchExpect(preg_match('/\b'.preg_quote($column, '/').'\b/', $target[$key]) === 1,
                        "$locale/$group.$key must retain the CSV column/format $column");
                }
            }
        }
    }
}
$domainReference = loadDictionary($lang.'/en/domain-suppliers.php');
$preflight = array_filter($domainReference, static fn (string $key): bool => str_starts_with($key, 'transfer_preflight.'), ARRAY_FILTER_USE_KEY);
batchExpect(count($preflight) === 6, 'Six transfer preflight messages must be covered');
foreach (['fa', 'en', 'tr', ...TARGET_LOCALES] as $locale) {
    $target = loadDictionary($lang.'/'.$locale.'/domain-suppliers.php');
    $localizedPreflight = array_filter($target, static fn (string $key): bool => str_starts_with($key, 'transfer_preflight.'), ARRAY_FILTER_USE_KEY);
    batchExpect(compareDictionaries($preflight, $localizedPreflight) === ['missing' => [], 'extra' => [], 'invalid' => []],
        "$locale transfer preflight messages must be translated with exact placeholder parity");
    if (! in_array($locale, TARGET_LOCALES, true)) {
        continue;
    }
    batchExpect(compareDictionaries($domainReference, $target) === ['missing' => [], 'extra' => [], 'invalid' => []],
        "$locale/domain-suppliers must match the complete reference dictionary");
    foreach ($domainReference as $key => $source) {
        if ($key !== 'operation_names.manage_dnssec') {
            batchExpect($target[$key] !== $source, "$locale/domain-suppliers.$key must not use English copy");
        }
    }
    foreach ([
        'ote' => ['OT&E'],
        'capability_note' => ['JSON', 'TLD', 'tlds', 'operations', 'period_months', 'idn', 'premium', 'privacy', 'management', 'Joker'],
        'standard_profile_note' => ['1–10', 'IDN', 'tlds', 'exclude'],
        'legacy_book_refreshed' => ['OpenProvider'],
    ] as $key => $tokens) {
        foreach ($tokens as $token) {
            batchExpect(str_contains($target[$key], $token), "$locale/domain-suppliers.$key must retain $token");
        }
    }
    batchExpect($target['operation_names.manage_dnssec'] === 'DNSSEC', "$locale must preserve the protocol name DNSSEC");
    foreach (['review_required', ...array_keys($localizedPreflight)] as $key) {
        batchExpect(preg_match('/\b(?:Joker|OpenProvider)\b/i', $target[$key]) === 0,
            "$locale/domain-suppliers.$key must not name a supplier in customer messages");
    }
}
// Stored panel text is keyed by dynamically matched patterns rather than
// literal translation calls. Check the complete group without fallback.
$historyReference = loadDictionary($lang.'/en/history.php');
foreach (['fa', 'tr'] as $locale) {
    $history = loadDictionary($lang.'/'.$locale.'/history.php');
    batchExpect(
        array_diff_key($historyReference, $history) === [] && array_diff_key($history, $historyReference) === [],
        "$locale/history must agree on the reference key set"
    );
}
// Official spellings that are also used unchanged in the target language.
$sharedHistoryNames = [
    'az' => ['history_berlin', 'history_london'],
    'fr' => ['history_berlin', 'history_washington', 'history_falkenstein', 'history_nuremberg', 'history_stockholm'],
];
foreach (TARGET_LOCALES as $locale) {
    $history = loadDictionary($lang.'/'.$locale.'/history.php');
    batchExpect(compareDictionaries($historyReference, $history) === ['missing' => [], 'extra' => [], 'invalid' => []],
        "$locale/history must match the full reference dictionary");
    foreach ($historyReference as $key => $source) {
        $sharedName = in_array($key, $sharedHistoryNames[$locale] ?? [], true);
        batchExpect($sharedName || $history[$key] !== $source, "$locale/history.$key must not use English copy");
        batchExpect(substr_count($history[$key], "\n") === substr_count($source, "\n"), "$locale/history.$key line structure");
        preg_match_all('/[0-9]+/', $source, $sourceNumbers);
        preg_match_all('/[0-9]+/', $history[$key], $targetNumbers);
        batchExpect($sourceNumbers[0] === $targetNumbers[0], "$locale/history.$key must retain numeric literals");
    }
    foreach ([
        'history_chr_setup' => 'CHR', 'history_storage_box' => 'BX11', 'history_server_specs' => 'NVMe',
        'history_location_domain' => '🌐', 'history_hourly_rate' => 'IRT', 'history_hourly_rate_plain' => 'IRT',
        'history_hosting_wordpress' => 'WordPress', 'history_hosting_store' => 'WooCommerce',
        'history_provider_connection_exception' => 'ConnectionException', 'history_provider_gateway' => 'HTTP',
        'history_tunnel_api_new' => 'API', 'history_tunnel_api_delete' => 'API',
        'history_bank_card_refund' => '••••:last', 'history_repair_due' => 'UTC',
        'history_diagnostic_start' => 'IRT', 'history_bank_notice' => 'Shetab',
        'history_note_ollama_refund' => 'Ollama', 'history_note_os_refund' => 'SSH',
    ] as $key => $token) {
        batchExpect(str_contains($history[$key], $token), "$locale/history.$key must retain $token");
    }
    batchExpect(substr_count($history['history_bank_notice'], 'IRR') === 2, "$locale/history must preserve both IRR amounts");
    batchExpect(! str_contains($history['history_tunnel_api_delete'], ':ip'), "$locale/history must not add an IP field to tunnel deletion");
}
// The shared practical-guide Blade partial asks for a whole topic array.
// Pin the complete native dictionaries independently of literal-key detection.
$guidePath = $lang.'/en/search-growth.php';
$guideReference = require $guidePath;
$guideKeys = loadDictionary($guidePath);
foreach (['fa', 'tr'] as $locale) {
    $baseGuide = loadDictionary($lang.'/'.$locale.'/search-growth.php');
    batchExpect(array_diff_key($guideKeys, $baseGuide) === [] && array_diff_key($baseGuide, $guideKeys) === [],
        "$locale/search-growth must agree on the reference key set");
}
foreach (TARGET_LOCALES as $locale) {
    $guide = require $lang.'/'.$locale.'/search-growth.php';
    $flatGuide = loadDictionary($lang.'/'.$locale.'/search-growth.php');
    batchExpect(compareDictionaries($guideKeys, $flatGuide) === ['missing' => [], 'extra' => [], 'invalid' => []],
        "$locale/search-growth must match the complete reference dictionary");
    foreach (array_keys($guideReference) as $topic) {
        if ($topic === 'curl_note') {
            continue;
        }
        $group = $guide[$topic];
        batchExpect(array_keys($group) === ['title', 'intro', 'cards', 'checks'],
            "$locale/search-growth.$topic must keep the Blade array shape");
        foreach (['cards', 'checks'] as $list) {
            batchExpect(array_is_list($group[$list]) && count($group[$list]) === count($guideReference[$topic][$list]),
                "$locale/search-growth.$topic.$list must retain the reference list structure");
        }
        foreach ($group['cards'] as $i => $card) {
            $metadata = array_diff_key($card, array_flip(['title', 'text', 'link']));
            $baseMetadata = array_diff_key($guideReference[$topic]['cards'][$i], array_flip(['title', 'text', 'link']));
            batchExpect($metadata === $baseMetadata, "$locale/search-growth.$topic.cards.$i link contract changed");
        }
    }
    foreach ($guideKeys as $key => $source) {
        if (preg_match('/\.(?:route|fragment|parameters\.\w+)$/D', $key) === 1) {
            continue;
        }
        batchExpect($flatGuide[$key] !== $source, "$locale/search-growth.$key must not use English copy");
        preg_match_all('/[0-9]+/', $source, $sourceNumbers);
        preg_match_all('/[0-9]+/', $flatGuide[$key], $targetNumbers);
        batchExpect($sourceNumbers[0] === $targetNumbers[0], "$locale/search-growth.$key must retain numeric literals");
    }
    foreach ([
        'ai.checks.2' => ['Idempotency-Key'],
        'gpu.checks.1' => ['VPS', 'root', 'SSH', 'HTTPS'],
        'python.checks.0' => ['DEBUG'],
        'n8n.cards.0.text' => ['Listen for test event', 'Webhook'],
        'n8n.cards.1.text' => ['Executions', '404', 'HTTPS'],
        'n8n.cards.2.text' => ['JSON'],
    ] as $key => $tokens) {
        foreach ($tokens as $token) {
            batchExpect(str_contains($flatGuide[$key], $token), "$locale/search-growth.$key must retain $token");
        }
    }
}
echo "Offline translation batch contract checks passed.\n";
