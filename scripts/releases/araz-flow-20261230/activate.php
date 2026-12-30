<?php
declare(strict_types=1);

$release = 'araz-flow-20261230';
if (PHP_SAPI !== 'fpm-fcgi' || getenv('SERVERNET_LOCAL_RELEASE') !== $release
    || ($_SERVER['REMOTE_ADDR'] ?? '') !== '127.0.0.1') { http_response_code(404); exit; }
header('Content-Type: application/json');
try {
    $plan = (string) getenv('SERVERNET_STUDIO_PUBLICATION_PLAN');
    $phase = (string) getenv('SERVERNET_STUDIO_PUBLICATION_PHASE');
    if (!preg_match('~\A/home/servernetcloud/deploy-backups/web-release-executor/araz-flow-20261230-[a-f0-9]{24}/plan\.json\z~', $plan)
        || is_link($plan) || !in_array($phase, ['before', 'after'], true)) throw new RuntimeException('invalid_plan');
    $record = json_decode((string) file_get_contents($plan), true, 32, JSON_THROW_ON_ERROR);
    $manifest = dirname($plan).'/manifest.json';
    if (is_link($manifest) || hash_file('sha256', $manifest) !== '9d8197239b1bc911eb85791fe5641349f0a0225404a759a447e5ac72547be833') throw new RuntimeException('invalid_manifest');
    $rows = json_decode((string) file_get_contents($manifest), true, 32, JSON_THROW_ON_ERROR)['files'];
    if (($record['release'] ?? '') !== $release || ($record['files'] ?? null) != $rows) throw new RuntimeException('invalid_scope');
    $home = '/home/servernetcloud/';
    $root = $home.'servernet_app';
    $targets = [
        'servernet_app/app/Services/ArazOrg/Flow.php' => ['add', App\Services\ArazOrg\Flow::class],
        'servernet_app/resources/views/admin/araz-queue.blade.php' => ['add', null],
        'servernet_app/app/Services/ArazOrg/Desk.php' => ['replace', App\Services\ArazOrg\Desk::class],
        'servernet_app/resources/views/admin/araz-chat.blade.php' => ['replace', null],
        'servernet_app/app/Services/ArazOrg/Marketing.php' => ['replace', App\Services\ArazOrg\Marketing::class],
        'servernet_app/resources/views/admin/araz-marketing.blade.php' => ['replace', null],
        'servernet_app/app/Services/ArazOrg/Director.php' => ['replace', App\Services\ArazOrg\Director::class],
        'servernet_app/app/Http/Controllers/Admin/ArazOrganizationController.php' => ['replace', App\Http\Controllers\Admin\ArazOrganizationController::class],
        'servernet_app/resources/views/admin/araz-organization.blade.php' => ['replace', null],
    ];
    if (array_column($rows,'destination') !== array_keys($targets)) throw new RuntimeException('invalid_scope');
    $seen = [];
    $views = [];
    $classes = [];
    foreach ($rows as $row) {
        $dest = $row['destination'];
        [$operation,$class] = $targets[$dest];
        if (isset($seen[$dest]) || $row['operation'] !== $operation ||
            (($row['before'] === null) !== ($operation === 'add'))) throw new RuntimeException('invalid_scope');
        $seen[$dest] = true;
        $path = $home.$dest;
        $expected = $row[$phase];
        if (is_link($path) || ($expected === null ? file_exists($path)
            : !is_file($path) || realpath($path) !== $path || hash_file('sha256', $path) !== $expected)) {
            throw new RuntimeException('source_drift');
        }
        // Also invalidate a compiled view whose added source is absent on rollback.
        if ($class === null) $views[] = $path;
        elseif ($expected !== null) {
            token_get_all(file_get_contents($path), TOKEN_PARSE);
            $classes[$path] = $class;
        }
        if (function_exists('opcache_is_script_cached') && opcache_is_script_cached($path)
            && !opcache_invalidate($path, true)) throw new RuntimeException('invalidation_failed');
    }
    require $root.'/vendor/autoload.php';
    $app = require $root.'/bootstrap/app.php';
    $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
    foreach ($classes as $path => $class) {
        if (!class_exists($class) || (new ReflectionClass($class))->getFileName() !== $path) {
            throw new RuntimeException('araz_contract_missing');
        }
    }
    $compiledViews = 0;
    $chatMarker = false;
    $blade = $app->make('blade.compiler');
    foreach ($views as $path) {
        $compiled = $blade->getCompiledPath($path);
        if (!str_starts_with($compiled, $root.'/storage/framework/views/') || is_link($compiled)) throw new RuntimeException('unexpected_cache');
        if (is_file($path)) {
            $blade->compile($path);
            if (!is_file($compiled)) throw new RuntimeException('compile_failed');
            token_get_all(file_get_contents($compiled), TOKEN_PARSE);
            ++$compiledViews;
            if ($path === $root.'/resources/views/admin/araz-chat.blade.php') {
                $chatMarker = str_contains(file_get_contents($compiled), 'id="araz-chat"');
            }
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
        if (!method_exists(App\Services\ArazOrg\Flow::class,'dispatch') || !$chatMarker) throw new RuntimeException('chat_view_missing');
        // Use the actual GET entry point, an anonymous in-memory request, and
        // a dummy board under a regular file. Never load a real owner or session.
        $preview = Illuminate\Http\Request::create('https://console.servernet.cloud/admin/araz-organization?chat=1','GET');
        $preview->setUserResolver(static fn ($guard = null) => null);
        $route = $routes->match($preview);
        if ($route->getName() !== 'admin.araz-org' || $preview->query('chat') !== '1') {
            throw new RuntimeException('organization_route_mismatch');
        }
        try {
            (new $controller())->index($preview,
                new App\Services\ArazOrg\Board(__FILE__.'/no-state'),
                new App\Services\ArazOrg\Trends());
            throw new RuntimeException('chat_guard_mismatch');
        } catch (Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $denied) {
            if ($denied->getStatusCode() !== 403) throw new RuntimeException('chat_guard_mismatch');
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
        'views'=>$compiledViews,'classes'=>count($classes),
        'chat_view'=>$chatMarker,'chat_guest_denied'=>$phase==='after','verified_managers'=>$phase==='after'?count($team):0,'routes_checked'=>$phase==='after'?count($expectedRoutes):0,'general_cache_flush'=>false,'infrastructure_changed'=>false], JSON_THROW_ON_ERROR);
} catch (Throwable $error) {
    $allowed = ['invalid_plan','invalid_manifest','invalid_scope','source_drift','invalidation_failed','unexpected_cache',
        'chat_guard_mismatch','chat_view_missing','compile_failed','view_cache_failed','araz_contract_missing','organization_route_mismatch','organization_guard_mismatch'];
    echo json_encode(['release'=>$release,'status'=>'stopped',
        'reason'=>in_array($error->getMessage(), $allowed, true) ? $error->getMessage() : 'activation_failed']);
}
