<?php
declare(strict_types=1);

$release = 'finance-sidebar-20261213';
if (PHP_SAPI !== 'fpm-fcgi' || getenv('SERVERNET_LOCAL_RELEASE') !== $release
    || ($_SERVER['REMOTE_ADDR'] ?? '') !== '127.0.0.1') { http_response_code(404); exit; }
header('Content-Type: application/json');
try {
    $plan = (string) getenv('SERVERNET_FINANCE_SIDEBAR_PLAN');
    $phase = (string) getenv('SERVERNET_FINANCE_SIDEBAR_PHASE');
    if (!preg_match('~\A/home/servernetcloud/deploy-backups/web-release-executor/finance-sidebar-20261213-[a-f0-9]{24}/plan\.json\z~', $plan)
        || is_link($plan) || !in_array($phase, ['before', 'after'], true)) throw new RuntimeException('invalid_plan');
    $record = json_decode((string) file_get_contents($plan), true, 32, JSON_THROW_ON_ERROR);
    $manifest = dirname($plan).'/manifest.json';
    if (is_link($manifest) || hash_file('sha256', $manifest) !== '7f5f68e5cb82302f1a3705223f5ad44661ba8dd79f5ec2166db36a5347de5796') throw new RuntimeException('invalid_manifest');
    $rows = json_decode((string) file_get_contents($manifest), true, 32, JSON_THROW_ON_ERROR)['files'];
    if (($record['release'] ?? '') !== $release || ($record['files'] ?? null) != $rows) throw new RuntimeException('invalid_scope');
    if (count($rows) !== 1 || $rows[0]['destination'] !== 'servernet_app/resources/views/admin/layout.blade.php') throw new RuntimeException('invalid_scope');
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
        $routes = app('router')->getRoutes();
        foreach (['finance','finance.export','accounting','transactions','bank-reconciliation',
                  'bank_transfers','wallet-refunds','reports','snapppay'] as $name) {
            $route = $routes->getByName('admin.'.$name);
            if (!$route || !in_array('GET', $route->methods(), true)
                || !in_array('auth:web', $route->gatherMiddleware(), true)
                || !in_array('admin', $route->gatherMiddleware(), true)) {
                throw new RuntimeException('runtime_check_failed');
            }
        }
        if (!method_exists(App\Services\Finance\FinanceControlCenter::class, 'dashboard')
            || !method_exists(App\Http\Controllers\Admin\FinanceController::class, 'export')) {
            throw new RuntimeException('runtime_check_failed');
        }
        foreach (['fa','en','tr','ar','ru','az','fr'] as $locale) {
            foreach (['home','zarinpal','fx','tax','trial','compare','calculator'] as $key) {
                if (!app('translator')->hasForLocale('finance_center.'.$key, $locale)) throw new RuntimeException('language_missing');
            }
        }
    }
    echo json_encode(['release'=>$release,'status'=>'ok','phase'=>$phase,'files'=>count($rows),
        'views'=>count($views),'general_cache_flush'=>false,'infrastructure_changed'=>false], JSON_THROW_ON_ERROR);
} catch (Throwable $error) {
    $allowed = ['invalid_plan','invalid_manifest','invalid_scope','source_drift','invalidation_failed','unexpected_cache',
        'compile_failed','view_cache_failed','runtime_check_failed','language_missing'];
    echo json_encode(['release'=>$release,'status'=>'stopped',
        'reason'=>in_array($error->getMessage(), $allowed, true) ? $error->getMessage() : 'activation_failed']);
}
