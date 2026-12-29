<?php
declare(strict_types=1);

$release = 'araz-org-20261229';
if (PHP_SAPI !== 'fpm-fcgi' || getenv('SERVERNET_LOCAL_RELEASE') !== $release
    || ($_SERVER['REMOTE_ADDR'] ?? '') !== '127.0.0.1') { http_response_code(404); exit; }
header('Content-Type: application/json');
try {
    $plan = (string) getenv('SERVERNET_STUDIO_PUBLICATION_PLAN');
    $phase = (string) getenv('SERVERNET_STUDIO_PUBLICATION_PHASE');
    if (!preg_match('~\A/home/servernetcloud/deploy-backups/web-release-executor/araz-org-20261229-[a-f0-9]{24}/plan\.json\z~', $plan)
        || is_link($plan) || !in_array($phase, ['before', 'after'], true)) throw new RuntimeException('invalid_plan');
    $record = json_decode((string) file_get_contents($plan), true, 32, JSON_THROW_ON_ERROR);
    $manifest = dirname($plan).'/manifest.json';
    if (is_link($manifest) || hash_file('sha256', $manifest) !== '624976e4ccd4dfae0ed3c9d1c648358df5696fea04a3b5d364d797f489bc3444') throw new RuntimeException('invalid_manifest');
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
        $routes = $app['router']->getRoutes();
        $controller = App\Http\Controllers\Admin\ArazOrganizationController::class;
        $expectedRoutes = [
            'admin.araz-org' => ['admin/araz-organization',['GET','HEAD'],'index',['web','auth:web','admin']],
            'admin.araz-org.action' => ['admin/araz-organization',['POST'],'action',['web','auth:web','admin','throttle:30,1,araz-org:']],
            'araz-org.bridge' => ['api/araz-org/bridge',['POST'],'bridge',['throttle:30,1,araz-org-bridge:']],
        ];
        foreach ($expectedRoutes as $routeName => [$uri, $methods, $action, $middlewares]) {
            $route = $routes->getByName($routeName);
            if (!$route || $route->uri() !== $uri || $route->methods() !== $methods
                || $route->getActionName() !== $controller.'@'.$action || !method_exists($controller, $action)
                || $route->middleware() !== $middlewares || $route->excludedMiddleware() !== []) {
                throw new RuntimeException('organization_route_mismatch');
            }
        }
        // Check the actual owner guard using an anonymous in-memory request. No board calls.
        $guest = Illuminate\Http\Request::create('/admin/araz-organization','GET');
        $guest->setUserResolver(static fn ($guard = null) => null);
        $guard = new ReflectionMethod($controller,'owner');
        if (!$guard->isPrivate()) throw new RuntimeException('organization_guard_mismatch');
        try {
            $guard->invoke(new $controller(), $guest);
            throw new RuntimeException('organization_guard_mismatch');
        } catch (Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $denied) {
            if ($denied->getStatusCode() !== 403) throw new RuntimeException('organization_guard_mismatch');
        }
        $team = App\Services\ArazOrg\Roster::roles();
        $identities = array_map(static fn ($person) => $person['name'], $team);
        if ($identities !== ['renewals'=>'آیلین','seo'=>'آرتین','support'=>'رها','finance'=>'سامان',
                'infra'=>'کاوه','social'=>'نیلا','media'=>'درسا','product'=>'آرمان']
            || !class_exists(App\Console\Commands\ArazOrganization::class)
            || !function_exists('sodium_crypto_sign_verify_detached')) {
            throw new RuntimeException('araz_contract_missing');
        }
    }
    echo json_encode(['release'=>$release,'status'=>'ok','phase'=>$phase,'files'=>count($rows),
        'views'=>count($views),'verified_managers'=>$phase==='after'?count($team):0,'routes_checked'=>$phase==='after'?count($expectedRoutes):0,'general_cache_flush'=>false,'infrastructure_changed'=>false], JSON_THROW_ON_ERROR);
} catch (Throwable $error) {
    $allowed = ['invalid_plan','invalid_manifest','invalid_scope','source_drift','invalidation_failed','unexpected_cache',
        'compile_failed','view_cache_failed','araz_contract_missing','organization_route_mismatch','organization_guard_mismatch'];
    echo json_encode(['release'=>$release,'status'=>'stopped',
        'reason'=>in_array($error->getMessage(), $allowed, true) ? $error->getMessage() : 'activation_failed']);
}
