<?php
declare(strict_types=1);
// CLI only. Never invoke refresh, a queue, support dispatch, or a finance operation.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
ini_set('display_errors', '0');
ini_set('log_errors', '0');
const TOPICS = ['account_and_identity', 'application', 'billing_and_documents', 'dns', 'mail',
    'network', 'php_runtime', 'sales_and_selection', 'wallet_and_suspension'];
const OUTCOMES = ['awaiting_customer_confirmation', 'customer_reports_continuing',
    'customer_confirmed_report', 'no_explicit_outcome', 'staff_closed_unconfirmed'];
const TAGS = ['total_reserved_available_credit_distinguished', 'topup_does_not_clear_recorded_hold',
    'staff_reported_infrastructure_permission', 'guest_verification_remains_separate',
    'staff_reported_dns_change', 'staff_reported_php_change_requires_current_runtime_check'];

function projectCases(iterable $cases, int $asOf): array
{
    $topics = $outcomes = $tags = [];
    $total = 0;
    foreach ($cases as $c) {
        if (!is_array($c) || ($c['reference_only'] ?? null) !== true
            || !in_array($c['outcome'] ?? null, OUTCOMES, true)
            || !is_array($c['topics'] ?? null) || !is_array($c['staff_reported_tags'] ?? null)
            || ++$total > 100000) {
            throw new RuntimeException('Invalid source index');
        }
        $outcomes[$c['outcome']] = ($outcomes[$c['outcome']] ?? 0) + 1;
        foreach (TOPICS as $code) {
            if (in_array($code, $c['topics'], true)) { $topics[$code] = ($topics[$code] ?? 0) + 1; }
        }
        foreach (TAGS as $code) {
            if (in_array($code, $c['staff_reported_tags'], true)) { $tags[$code] = ($tags[$code] ?? 0) + 1; }
        }
    }
    if ($total === 0) { throw new RuntimeException('Empty source index'); }
    ksort($outcomes); ksort($topics); ksort($tags);
    return ['schema' => 1, 'as_of' => gmdate('Y-m-d\TH:i:s\Z', $asOf), 'cases' => $total,
        'topics' => (object) $topics, 'outcomes' => (object) $outcomes, 'techniques' => (object) $tags];
}
try {
    if ($argc === 2 && $argv[1] === '--self-test') {
        $case = ['reference_only' => true, 'outcome' => 'staff_closed_unconfirmed', 'ticket_id' => 48,
            'topics' => ['dns', 'dns', 'not_a_known_label'], 'staff_reported_tags' => ['staff_reported_dns_change'],
            'customer_id' => 555, 'body' => 'must-not-export'];
        $test = projectCases([$case], 1700000000);
        $encoded = json_encode($test, JSON_THROW_ON_ERROR);
        if ($test['cases'] !== 1 || ((array)$test['topics']) !== ['dns' => 1]
            || ((array)$test['outcomes']) !== ['staff_closed_unconfirmed' => 1]
            || ((array)$test['techniques']) !== ['staff_reported_dns_change' => 1]
            || preg_match('/ticket_id|customer_id|must-not-export|not_a_known_label/', $encoded)) {
            throw new RuntimeException('Self test failed');
        }
        try { projectCases([], 1700000000); throw new LogicException('Empty snapshot passed'); }
        catch (RuntimeException) {}
        echo "support_export_self_test=ok\n"; exit;
    }
    if ($argc !== 1) { throw new InvalidArgumentException('Unexpected argument'); }
    $base = '/home/servernetcloud/servernet_app';
    require $base.'/vendor/autoload.php';
    $app = require $base.'/bootstrap/app.php';
    $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
    $owner = $app->make(App\Services\Hermes\HermesOperations::class)->owner();
    if (!is_array($owner) || !ctype_digit($owner['user_id'] ?? '') || !ctype_digit($owner['chat_id'] ?? '')) {
        throw new RuntimeException('Owner binding unavailable');
    }
    $statePath = storage_path('app/private/hermes-operations/'.hash('sha256', $owner['user_id'].':'.$owner['chat_id']));
    if (!is_file($statePath) || is_link($statePath)) { throw new RuntimeException('Owner snapshot unavailable'); }
    $snapshot = $app->make(App\Services\Hermes\HermesOperationsStore::class)->read($owner)['support_experience'] ?? null;
    $asOf = $snapshot['observed_at'] ?? null;
    if (!is_int($asOf) || $asOf < time()-172800 || $asOf > time()+300 || !is_array($snapshot['index_ref'] ?? null)) {
        throw new RuntimeException('Source index is missing or stale');
    }
    $index = $app->make(App\Services\Hermes\HermesSupportExperienceIndex::class);
    echo json_encode(projectCases($index->cases($owner, $snapshot['index_ref']), $asOf), JSON_THROW_ON_ERROR), "\n";
} catch (Throwable $e) {
    // No exception text or path, state content, identifier or credential is exported.
    fwrite(STDERR, "support_snapshot_unavailable\n");
    exit(1);
}
