<?php

declare(strict_types=1);

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

$host = strtolower($_SERVER['HTTP_HOST'] ?? '');
$path = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH));
$isPublicEntry = $host === 'servernet.cloud' && rtrim($path, '/') === '/reception';
$isDesk = $host === 'console.servernet.cloud' && preg_match('~^/admin/reception(?:/|$)~D', $path);
$isDeskAuth = $host === 'console.servernet.cloud' && ($_COOKIE['sn_reception_flow'] ?? '') === 'desk'
    && preg_match('~^/admin/(?:logout|login(?:/otp(?:/resend)?|/totp)?)/?$~D', $path);
if (! $isPublicEntry && ! $isDesk && ! $isDeskAuth) {
    http_response_code(404);
    exit;
}
if ($isPublicEntry) {
    header('Cache-Control: private, no-store');
    header('Location: https://console.servernet.cloud/admin/reception/login', true, 302);
    exit;
}

define('LARAVEL_START', microtime(true));
$live = dirname(__DIR__).'/servernet_app';
if (file_exists($maintenance = $live.'/storage/framework/maintenance.php')) {
    require $maintenance;
}
$root = $live.'/reception-runtime/v-66041ad975f1';
if (! is_file($root.'/vendor/autoload.php') || ! is_file($root.'/bootstrap/app.php')) {
    http_response_code(503);
    header('Retry-After: 60');
    exit;
}
if ($isDesk && rtrim($path, '/') === '/admin/reception/login') {
    // Routing hint only. The Laravel session, PIN check and staff 2FA enforce access.
    setcookie('sn_reception_flow', 'desk', ['expires' => 0, 'path' => '/admin', 'secure' => true, 'httponly' => true, 'samesite' => 'Lax']);
}
if ($isDeskAuth && rtrim($path, '/') === '/admin/logout') {
    setcookie('sn_reception_flow', '', ['expires' => 1, 'path' => '/admin', 'secure' => true, 'httponly' => true, 'samesite' => 'Lax']);
}

require $root.'/vendor/autoload.php';
if (Application::VERSION !== '13.46.0') {
    http_response_code(503);
    exit;
}
define('SERVERNET_RECEPTION_RUNTIME', true);
/** @var Application $app */
$app = require $root.'/bootstrap/app.php';
$app->useEnvironmentPath($live);
$app->useStoragePath($live.'/storage');
$app->usePublicPath(__DIR__);
$app->afterBootstrapping(\Illuminate\Foundation\Bootstrap\LoadConfiguration::class, static function ($app) use ($live): void {
    // Operations may enable a verified inbound line independently of source deployment.
    if (\Illuminate\Support\Env::get('RECEPTION_PHONE_EXTENSIONS') !== null) {
        return;
    }
    $file = $live.'/reception-runtime/verified-lines.txt';
    $lines = is_readable($file) ? file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) : [];
    $app['config']->set('reception.extensions', array_values(array_filter($lines ?: [],
        static fn (string $line): bool => preg_match('/\A[0-9]{8,15}\z/D', $line) === 1)));
});
$app->handleRequest(Request::capture());
