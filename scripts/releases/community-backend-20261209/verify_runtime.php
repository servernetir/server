<?php

/** Private CLI verification after activation. No live purchase, provider API call, or customer data. */
if (PHP_SAPI !== 'cli' || $argc !== 2) { exit(2); }
$root = realpath($argv[1]);
if ($root !== '/home/servernetcloud/servernet_app') { exit(2); }
require $root.'/vendor/autoload.php';
$app = require $root.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$routes = app('router')->getRoutes();
$order = $routes->getByName('account.community.store');
$access = $routes->getByName('account.cloud.community-access');
$valid = $order && $access && $routes->getByName('community.show')
    && $order->uri() === 'account/community/order' && in_array('GET', $order->methods(), true)
    && in_array('POST', $access->methods(), true)
    && !config('community.sales_enabled') && !app(App\Services\Cloud\ManagedCommunityCatalog::class)->enabled()
    && class_exists(App\Services\Cloud\ManagedCommunityDelivery::class)
    && ! $app->configurationIsCached() && ! $app->routesAreCached();
echo json_encode(['private_routes_and_closed_catalog' => (bool) $valid]), "\n";
exit($valid ? 0 : 1);
