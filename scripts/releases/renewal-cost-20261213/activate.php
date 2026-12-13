<?php
declare(strict_types=1);

$release = 'renewal-cost-20261213';
if (PHP_SAPI !== 'fpm-fcgi' || getenv('SERVERNET_LOCAL_RELEASE') !== $release
    || ($_SERVER['REMOTE_ADDR'] ?? '') !== '127.0.0.1') { http_response_code(404); exit; }
header('Content-Type: application/json');
try {
    $plan = (string) getenv('SERVERNET_RENEWAL_COST_PLAN');
    $phase = (string) getenv('SERVERNET_RENEWAL_COST_PHASE');
    if (!preg_match('~\A/home/servernetcloud/deploy-backups/web-release-executor/renewal-cost-20261213-[a-f0-9]{24}/plan\.json\z~', $plan)
        || is_link($plan) || !in_array($phase, ['before', 'after'], true)) throw new RuntimeException('invalid_plan');
    $record = json_decode((string) file_get_contents($plan), true, 32, JSON_THROW_ON_ERROR);
    $manifest = dirname($plan).'/manifest.json';
    if (is_link($manifest) || hash_file('sha256', $manifest) !== '9a2133c637a7c65804f5b9c5a19767ea753575cf4de462babe6e3d23e14a1c18') throw new RuntimeException('invalid_manifest');
    $rows = json_decode((string) file_get_contents($manifest), true, 32, JSON_THROW_ON_ERROR)['files'];
    if (($record['release'] ?? '') !== $release || ($record['files'] ?? null) != $rows) throw new RuntimeException('invalid_scope');
    $home = '/home/servernetcloud/';
    $root = $home.'servernet_app';
    $views = [];
    foreach ($rows as $row) {
        $path = $home.$row['destination'];
        $expected = $row[$phase];
        if (is_link($path) || ($expected === null ? file_exists($path)
            : realpath($path) !== $path || hash_file('sha256', $path) !== $expected)) throw new RuntimeException('source_drift');
        if (str_ends_with($path, '.blade.php')) $views[] = $path;
        if (str_ends_with($path, '.php') && function_exists('opcache_is_script_cached')
            && opcache_is_script_cached($path) && !opcache_invalidate($path, true)) throw new RuntimeException('invalidation_failed');
    }
    require $root.'/vendor/autoload.php';
    $app = require $root.'/bootstrap/app.php';
    $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
    $blade = $app->make('blade.compiler');
    foreach ($views as $path) {
        $compiled = $blade->getCompiledPath($path);
        if (!str_starts_with($compiled, $root.'/storage/framework/views/') || is_link($compiled)) throw new RuntimeException('unexpected_cache');
        if (is_file($path)) {
            $blade->compile($path);
            if (!is_file($compiled)) throw new RuntimeException('compile_failed');
            token_get_all(file_get_contents($compiled), TOKEN_PARSE);
        }
        if (function_exists('opcache_is_script_cached') && opcache_is_script_cached($compiled)
            && !opcache_invalidate($compiled, true)) throw new RuntimeException('view_cache_failed');
    }
    if ($phase === 'after') {
        $route = app('router')->getRoutes()->getByName('account.invoice');
        if (!$route || !in_array('auth:customer', $route->gatherMiddleware(), true)
            || !method_exists(App\Http\Controllers\OrderSummaryController::class, 'show')
            || !method_exists(App\Services\Cloud\HourlyHold::class, 'fundablePlan')
            || !method_exists(App\Services\Domain\DomainRenewalInvoicer::class, 'issue')
            || !method_exists(App\Services\Billing\RenewalTerms::class, 'ensureInvoice')
            || !method_exists(App\Services\Provisioning\HetznerStorageProvisioner::class, 'create')
            || !method_exists(App\Services\Provisioning\BackupCostGuard::class, 'checkNet')
            || !method_exists(App\Services\Provisioning\HetznerStorageCosts::class, 'offerForBilling')
            || !method_exists(App\Services\Provisioning\StorageOrderReadiness::class, 'assertInvoice')
            || !method_exists(App\Services\Billing\ProductInvoiceIssuer::class, 'issue')) {
            throw new RuntimeException('runtime_check_failed');
        }
        $guard = app(App\Services\Provisioning\BackupCostGuard::class);
        $service = new App\Models\Service(['plan'=>'sn_backup_3', 'cycle'=>'monthly']);
        if (!$guard->applies($service)) throw new RuntimeException('backup_guard_unavailable');
        $plan = new App\Models\CloudPlan(['provider'=>'hetzner', 'cost_eur_cents'=>0]);
        if (app(App\Services\Cloud\HourlyHold::class)->fundablePlan($plan, 1)) throw new RuntimeException('hourly_cost_missing');
    }
    echo json_encode(['release'=>$release,'status'=>'ok','phase'=>$phase,'files'=>count($rows),
        'views'=>count($views),'general_cache_flush'=>false,'infrastructure_changed'=>false], JSON_THROW_ON_ERROR);
} catch (Throwable $error) {
    $allowed = ['invalid_plan','invalid_manifest','invalid_scope','source_drift','invalidation_failed','unexpected_cache',
        'compile_failed','view_cache_failed','runtime_check_failed','language_missing'];
    echo json_encode(['release'=>$release,'status'=>'stopped',
        'reason'=>in_array($error->getMessage(), $allowed, true) ? $error->getMessage() : 'activation_failed']);
}
