<?php
declare(strict_types=1);

$release = 'bale-inline-20261226';
if (PHP_SAPI !== 'fpm-fcgi' || getenv('SERVERNET_LOCAL_RELEASE') !== $release
    || ($_SERVER['REMOTE_ADDR'] ?? '') !== '127.0.0.1') { http_response_code(404); exit; }
header('Content-Type: application/json');
try {
    $plan = (string) getenv('SERVERNET_STUDIO_PUBLICATION_PLAN');
    $phase = (string) getenv('SERVERNET_STUDIO_PUBLICATION_PHASE');
    if (!preg_match('~\A/home/servernetcloud/deploy-backups/web-release-executor/bale-inline-20261226-[a-f0-9]{24}/plan\.json\z~', $plan)
        || is_link($plan) || !in_array($phase, ['before', 'after'], true)) throw new RuntimeException('invalid_plan');
    $record = json_decode((string) file_get_contents($plan), true, 32, JSON_THROW_ON_ERROR);
    $manifest = dirname($plan).'/manifest.json';
    if (is_link($manifest) || hash_file('sha256', $manifest) !== '17e90ad555cbf748c40bb899494e3e7119a4cf09faf129be02ffee8486836b05') throw new RuntimeException('invalid_manifest');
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
        if (!in_array('ai:studio:services', App\Services\Studio\StudioAuthorization::SCOPES, true)
            || !app(App\Services\Studio\StudioAuthorization::class)->configured()
            || !class_exists(App\Http\Controllers\Ai\StudioResourcesController::class)
            || !class_exists(App\Services\Studio\StudioHosting::class)
            || !class_exists(App\Services\Studio\StudioPublisher::class)
            || !class_exists(App\Services\Studio\StudioWork::class)
            || !class_exists(App\Services\Studio\StudioWordPress::class)
            || !class_exists(App\Http\Controllers\Ai\StudioFreeController::class)
            || !class_exists(App\Services\Studio\StudioSiteTask::class)
            || !class_exists(App\Services\Studio\StudioGuest::class)
            || !class_exists(App\Services\Studio\StudioLaravel::class)
            || !class_exists(App\Services\Bale\BaleAccount::class)
            || !class_exists(App\Services\Bale\CustomerMenu::class)
            || !class_exists(App\Services\Bale\StudioLink::class)
            || !class_exists(App\Services\Bale\StudioPortal::class)
            || !class_exists(App\Http\Controllers\Ai\BaleStudioController::class)
            || !class_exists(App\Services\Bale\BaleWebhookSecret::class)
            || !class_exists(App\Http\Controllers\HermesMiniAppController::class)
            || !Illuminate\Support\Facades\Schema::hasTable('customer_api_operations')) {
            throw new RuntimeException('studio_contract_missing');
        }
        $routes = collect(app('router')->getRoutes()->getRoutes());
        if (!$routes->contains(fn ($route) => $route->uri() === 'api/studio/bale/inline'
            && in_array('POST', $route->methods(), true))) throw new RuntimeException('studio_contract_missing');
    }
    echo json_encode(['release'=>$release,'status'=>'ok','phase'=>$phase,'files'=>count($rows),
        'views'=>count($views),'general_cache_flush'=>false,'infrastructure_changed'=>false], JSON_THROW_ON_ERROR);
} catch (Throwable $error) {
    $allowed = ['invalid_plan','invalid_manifest','invalid_scope','source_drift','invalidation_failed','unexpected_cache',
        'compile_failed','view_cache_failed','studio_contract_missing'];
    echo json_encode(['release'=>$release,'status'=>'stopped',
        'reason'=>in_array($error->getMessage(), $allowed, true) ? $error->getMessage() : 'activation_failed']);
}
