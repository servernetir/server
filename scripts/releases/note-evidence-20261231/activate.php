<?php
declare(strict_types=1);

$release = 'note-evidence-20261231';
if (PHP_SAPI !== 'fpm-fcgi' || getenv('SERVERNET_LOCAL_RELEASE') !== $release
    || ($_SERVER['REMOTE_ADDR'] ?? '') !== '127.0.0.1') { http_response_code(404); exit; }
header('Content-Type: application/json');
try {
    $plan = (string) getenv('SERVERNET_STUDIO_PUBLICATION_PLAN');
    $phase = (string) getenv('SERVERNET_STUDIO_PUBLICATION_PHASE');
    if (!preg_match('~\A/home/servernetcloud/deploy-backups/web-release-executor/note-evidence-20261231-[a-f0-9]{24}/plan\.json\z~', $plan)
        || is_link($plan) || !in_array($phase, ['before', 'after'], true)) throw new RuntimeException('invalid_plan');
    $record = json_decode((string) file_get_contents($plan), true, 32, JSON_THROW_ON_ERROR);
    $manifest = dirname($plan).'/manifest.json';
    if (is_link($manifest) || hash_file('sha256', $manifest) !== '0a471951df1ca17f70a554a3424453e6817300a91ddbf00e04af467503d293ab') throw new RuntimeException('invalid_manifest');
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
    $ctrl = App\Http\Controllers\Admin\CustomerNoteController::class;
    $routes = $app['router']->getRoutes();
    $ready = $phase === 'after';
    $matched = 0;
    if (!$app->routesAreCached() || method_exists($ctrl, 'attachment') !== $ready
        || method_exists(App\Models\CustomerNote::class, 'attachments') !== $ready) {
        throw new RuntimeException('note_evidence_contract_missing');
    }
    foreach ($routes as $route) {
        if ($route->uri() !== 'admin/customers/{customer}/notes/{note}/attachments/{attachment}') continue;
        $matched++;
        if ($route->methods() !== ['GET','HEAD'] || $route->getActionName() !== $ctrl.'@attachment'
            || array_diff(['web', 'auth:web', 'staff', 'throttle:120,1,customer-evidence:'], $route->middleware())) {
            throw new RuntimeException('note_evidence_contract_missing');
        }
    }
    $contents = file_get_contents($compiled);
    if ($matched !== (int) $ready || str_contains($contents, 'data-owner-identity=') !== $ready
        || str_contains($contents, 'id="cn-compose"') !== $ready
        || ($ready && (!class_exists(App\Models\CustomerNoteAttachment::class)
        || !Illuminate\Support\Facades\Schema::hasColumns('customer_note_attachments', ['customer_note_id', 'uploaded_by', 'mime_type', 'path', 'size_bytes', 'sha256'])))) {
        throw new RuntimeException('note_evidence_contract_missing');
    }
    echo json_encode(['release'=>$release,'status'=>'ok','phase'=>$phase,'files'=>count($rows),
        'views'=>count($views),'general_cache_flush'=>false,'infrastructure_changed'=>false], JSON_THROW_ON_ERROR);
} catch (Throwable $error) {
    $allowed = ['invalid_plan','invalid_manifest','invalid_scope','source_drift','invalidation_failed','unexpected_cache',
        'compile_failed','view_cache_failed','note_evidence_contract_missing'];
    echo json_encode(['release'=>$release,'status'=>'stopped',
        'reason'=>in_array($error->getMessage(), $allowed, true) ? $error->getMessage() : 'activation_failed']);
}
