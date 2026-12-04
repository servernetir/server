<?php
declare(strict_types=1);

header('Content-Type: application/json');
$release = 'analytics-wallet-separation-20261204';
if (PHP_SAPI !== 'fpm-fcgi' || getenv('SERVERNET_LOCAL_RELEASE') !== $release
    || ($_SERVER['REMOTE_ADDR'] ?? '') !== '127.0.0.1') { http_response_code(404); exit; }
try {
    $root = '/home/servernetcloud/servernet_app';
    $file = $root.'/app/Services/Analytics/DataLayerService.php';
    if (realpath($file) !== $file || hash_file('sha256', $file) !==
        '5632c94dc954bb250c7a3a62c60a91acbd2de9f6f207d53785167538a78f98e6') {
        throw new RuntimeException('source_drift');
    }
    if (function_exists('opcache_is_script_cached') && opcache_is_script_cached($file)
        && !opcache_invalidate($file, true)) { throw new RuntimeException('invalidation_failed'); }
    require $root.'/vendor/autoload.php';
    $app = require $root.'/bootstrap/app.php';
    $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
    $results = [];
    foreach (['topup', 'service'] as $kind) {
        // Unsaved synthetic models with loaded relations: no customer lookup,
        // financial operation, callback, session event or Google collection.
        $invoice = new App\Models\Invoice(['kind'=>$kind, 'currency_code'=>'IRT', 'total'=>1100, 'tax'=>100]);
        $invoice->id = 99990001;
        $invoice->setRelation('items', new Illuminate\Database\Eloquent\Collection());
        $payment = new App\Models\Payment(['invoice_id'=>99990001, 'currency_code'=>'IRT', 'amount'=>1100]);
        $payment->id = 99990002;
        $payment->setRelation('invoice', $invoice);
        $payload = App\Services\Analytics\DataLayerService::purchasePayload($payment);
        if ($kind === 'topup') {
            $ok = ($payload['event'] ?? '') === 'wallet_topup' && !array_key_exists('ecommerce', $payload)
                && ($payload['funding_amount'] ?? null) === 1100 && ($payload['funding_currency'] ?? '') === 'IRT';
        } else {
            $ok = ($payload['event'] ?? '') === 'purchase'
                && ($payload['ecommerce']['transaction_id'] ?? '') === 'payment:99990002'
                && ($payload['ecommerce']['currency'] ?? '') === 'IRR'
                && ($payload['ecommerce']['value'] ?? null) === 11000;
        }
        if (!$ok) { throw new RuntimeException('runtime_contract_failed'); }
        $results[$kind] = true;
    }
    echo json_encode(['release'=>$release, 'source_verified'=>true,
        'synthetic_contracts'=>$results, 'financial_writes'=>false,
        'google_collection'=>false, 'general_cache_flush'=>false], JSON_THROW_ON_ERROR);
} catch (Throwable $error) {
    $known = ['source_drift','invalidation_failed','runtime_contract_failed'];
    echo json_encode(['release'=>$release, 'status'=>'stopped',
        'reason'=>in_array($error->getMessage(), $known, true) ? $error->getMessage() : 'activation_failed']);
}
