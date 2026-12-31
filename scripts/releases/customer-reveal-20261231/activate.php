<?php
declare(strict_types=1);

$release = 'customer-reveal-20261231';
if (PHP_SAPI !== 'fpm-fcgi' || getenv('SERVERNET_LOCAL_RELEASE') !== $release
    || ($_SERVER['REMOTE_ADDR'] ?? '') !== '127.0.0.1') { http_response_code(404); exit; }
header('Content-Type: application/json');
try {
    $plan = (string) getenv('SERVERNET_STUDIO_PUBLICATION_PLAN');
    $phase = (string) getenv('SERVERNET_STUDIO_PUBLICATION_PHASE');
    if (!preg_match('~\A/home/servernetcloud/deploy-backups/web-release-executor/customer-reveal-20261231-[a-f0-9]{24}/plan\.json\z~', $plan)
        || is_link($plan) || !in_array($phase, ['before', 'after'], true)) throw new RuntimeException('invalid_plan');
    $record = json_decode((string) file_get_contents($plan), true, 32, JSON_THROW_ON_ERROR);
    $manifest = dirname($plan).'/manifest.json';
    if (is_link($manifest) || hash_file('sha256', $manifest) !== '3a15f30ca6dc687241052b07810785628dacf63c4206f41a4ea80cb714e9ea05') throw new RuntimeException('invalid_manifest');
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
    $routeFile = $root.'/bootstrap/cache/routes-v7.php';
    if (is_link($routeFile)) throw new RuntimeException('invalid_scope');
    if (function_exists('opcache_is_script_cached') && opcache_is_script_cached($routeFile) && !opcache_invalidate($routeFile, true)) throw new RuntimeException('invalidation_failed');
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
    $ctrl = App\Http\Controllers\Admin\CustomerController::class;
    $routes = $app['router']->getRoutes();
    $expected = [
        'admin/customers/{customer}/bank/{account}/reveal-card' => $ctrl.'@revealCard',
        'admin/customers/{customer}/bank-accounts/{bankAccount}/reveal' => App\Http\Controllers\Admin\BankCardRevealController::class,
    ];
    $nid = 'admin/customers/{customer}/national-id/reveal';
    if ($phase === 'after') $expected[$nid] = $ctrl.'@revealNationalId';
    if (!$app->routesAreCached() || method_exists($ctrl, 'revealNationalId') !== ($phase === 'after')) {
        throw new RuntimeException('customer_reveal_contract_missing');
    }
    foreach ($routes as $route) {
        $uri = $route->uri();
        if (!isset($expected[$uri])) continue;
        $mw = $route->middleware();
        if ($route->methods() !== ['POST'] || $route->getActionName() !== $expected[$uri]
            || array_diff(['web', 'auth:web', 'admin'], $mw) || $route->excludedMiddleware()
            || ($uri === $nid && !in_array('throttle:10,1', $mw, true))) {
            throw new RuntimeException('customer_reveal_contract_missing');
        }
        unset($expected[$uri]);
    }
    if ($expected || str_contains(file_get_contents($compiled), 'data-detail-url=') !== ($phase === 'after')) {
        throw new RuntimeException('customer_reveal_contract_missing');
    }

    echo json_encode(['release'=>$release,'status'=>'ok','phase'=>$phase,'files'=>count($rows),
        'views'=>count($views),'general_cache_flush'=>false,'infrastructure_changed'=>false], JSON_THROW_ON_ERROR);
} catch (Throwable $error) {
    $allowed = ['invalid_plan','invalid_manifest','invalid_scope','source_drift','invalidation_failed','unexpected_cache',
        'compile_failed','view_cache_failed','customer_reveal_contract_missing'];
    echo json_encode(['release'=>$release,'status'=>'stopped',
        'reason'=>in_array($error->getMessage(), $allowed, true) ? $error->getMessage() : 'activation_failed']);
}
