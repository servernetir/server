<?php
declare(strict_types=1);

$release = 'araz-insight-20261229';
if (PHP_SAPI !== 'fpm-fcgi' || getenv('SERVERNET_LOCAL_RELEASE') !== $release
    || ($_SERVER['REMOTE_ADDR'] ?? '') !== '127.0.0.1') { http_response_code(404); exit; }
header('Content-Type: application/json');
try {
    $plan = (string) getenv('SERVERNET_STUDIO_PUBLICATION_PLAN');
    $phase = (string) getenv('SERVERNET_STUDIO_PUBLICATION_PHASE');
    if (!preg_match('~\A/home/servernetcloud/deploy-backups/web-release-executor/araz-insight-20261229-[a-f0-9]{24}/plan\.json\z~', $plan)
        || is_link($plan) || !in_array($phase, ['before', 'after'], true)) throw new RuntimeException('invalid_plan');
    $record = json_decode((string) file_get_contents($plan), true, 32, JSON_THROW_ON_ERROR);
    $manifest = dirname($plan).'/manifest.json';
    if (is_link($manifest) || hash_file('sha256', $manifest) !== '17e6918169a13f7d3c92c3269207d1f67628d810a82b6905d18509f4bd00ba3c') throw new RuntimeException('invalid_manifest');
    $rows = json_decode((string) file_get_contents($manifest), true, 32, JSON_THROW_ON_ERROR)['files'];
    if (($record['release'] ?? '') !== $release || ($record['files'] ?? null) != $rows) throw new RuntimeException('invalid_scope');
    $home = '/home/servernetcloud/';
    $root = $home.'servernet_app';
    $privateView = 'servernet_app/resources/views/admin/araz-organization.blade.php';
    $views = [];
    $classes = [
        'servernet_app/app/Http/Controllers/Admin/ArazOrganizationController.php' => App\Http\Controllers\Admin\ArazOrganizationController::class,
        'servernet_app/app/Services/ArazOrg/Director.php' => App\Services\ArazOrg\Director::class,
        'servernet_app/app/Services/ArazOrg/Models.php' => App\Services\ArazOrg\Models::class,
        'servernet_app/app/Services/ArazOrg/Trends.php' => App\Services\ArazOrg\Trends::class,
    ];
    if (count($rows) !== count($classes)+1) throw new RuntimeException('invalid_scope');
    $seen = [];
    foreach ($rows as $row) {
        $dest = $row['destination'];
        if ($row['operation'] !== 'replace' || isset($seen[$dest]) ||
            ($dest !== $privateView && !isset($classes[$dest]))) throw new RuntimeException('invalid_scope');
        $seen[$dest] = true;
        $path = $home.$dest;
        if (is_link($path) || realpath($path) !== $path || hash_file('sha256', $path) !== $row[$phase]) {
            throw new RuntimeException('source_drift');
        }
        if ($dest === $privateView) $views[] = $path;
        else token_get_all(file_get_contents($path), TOKEN_PARSE);
        if (function_exists('opcache_is_script_cached') && opcache_is_script_cached($path)
            && !opcache_invalidate($path, true)) throw new RuntimeException('invalidation_failed');
    }
    require $root.'/vendor/autoload.php';
    $app = require $root.'/bootstrap/app.php';
    $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
    foreach ($classes as $relative => $class) {
        if (!class_exists($class) || (new ReflectionClass($class))->getFileName() !== $home.$relative) {
            throw new RuntimeException('araz_contract_missing');
        }
    }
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
        'views'=>count($views),'classes'=>count($classes),'verified_managers'=>$phase==='after'?count($team):0,'routes_checked'=>$phase==='after'?count($expectedRoutes):0,'general_cache_flush'=>false,'infrastructure_changed'=>false], JSON_THROW_ON_ERROR);
} catch (Throwable $error) {
    $allowed = ['invalid_plan','invalid_manifest','invalid_scope','source_drift','invalidation_failed','unexpected_cache',
        'compile_failed','view_cache_failed','araz_contract_missing','organization_route_mismatch','organization_guard_mismatch'];
    echo json_encode(['release'=>$release,'status'=>'stopped',
        'reason'=>in_array($error->getMessage(), $allowed, true) ? $error->getMessage() : 'activation_failed']);
}
