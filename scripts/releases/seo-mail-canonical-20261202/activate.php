<?php
declare(strict_types=1);

header('Content-Type: application/json');
$release = 'seo-mail-canonical-20261202';
if (PHP_SAPI !== 'fpm-fcgi' || getenv('SERVERNET_LOCAL_RELEASE') !== $release
    || ($_SERVER['REMOTE_ADDR'] ?? '') !== '127.0.0.1') { http_response_code(404); exit; }
try {
    $plan = (string) getenv('SERVERNET_SEO_MAIL_PLAN');
    $phase = (string) getenv('SERVERNET_SEO_MAIL_PHASE');
    if (!preg_match('~\A/home/servernetcloud/deploy-backups/web-release-executor/seo-mail-canonical-20261202-[a-f0-9]{24}/plan\.json\z~', $plan)
        || is_link($plan) || !in_array($phase, ['before', 'after'], true)) throw new RuntimeException('invalid_plan');
    $record = json_decode((string) file_get_contents($plan), true, 32, JSON_THROW_ON_ERROR);
    $rows = [['source'=>'website/app/Http/Middleware/ConsoleHost.php',
        'destination'=>'servernet_app/app/Http/Middleware/ConsoleHost.php', 'operation'=>'replace',
        'before'=>'5b8033fadeaf4c43ab7d819c508620faa8b5fd90db017a12c52825dccb938091',
        'after'=>'6b976d25d37c83e2aafd13776585ab8ea875a47395cfc4f003617af283760cb8']];
    if (($record['release'] ?? '') !== $release || ($record['files'] ?? null) != $rows) throw new RuntimeException('invalid_scope');
    $file = '/home/servernetcloud/'.$rows[0]['destination'];
    if (is_link($file) || hash_file('sha256', $file) !== $rows[0][$phase]) throw new RuntimeException('source_drift');
    if (function_exists('opcache_is_script_cached') && opcache_is_script_cached($file)
        && !opcache_invalidate($file, true)) throw new RuntimeException('invalidation_failed');
    $root = '/home/servernetcloud/servernet_app';
    require $root.'/vendor/autoload.php';
    $app = require $root.'/bootstrap/app.php';
    $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
    $middleware = new App\Http\Middleware\ConsoleHost();
    $public = 0;
    $paths = [];
    foreach (['', '/en', '/tr'] as $prefix) {
        foreach (['webdesign', 'status', 'transactional-email', 'developers', 'crypto-hosting', 'identity-api/docs', 'identity-api/terms'] as $path) $paths[] = $prefix.'/'.$path;
    }
    foreach (['sitemap.xml','sitemap-index.xml','hardware-sitemap.xml','llms.txt',
        'sitemaps/products.xml','sitemaps/blog.xml','sitemaps/docs.xml','sitemaps/tools.xml',
        'sitemaps/hardware.xml','sitemaps/ai.xml','sitemaps/pages.xml'] as $path) $paths[] = '/'.$path;
    foreach ($paths as $path) {
        foreach (['GET', 'HEAD'] as $method) {
            $uri = $path.'?source=seo%20release&page=2';
            $response = $middleware->handle(Illuminate\Http\Request::create('https://mail.servernet.cloud'.$uri, $method), fn () => response('', 204));
            if ($response->getStatusCode() !== ($phase === 'after' ? 301 : 204)
                || ($phase === 'after' && $response->headers->get('Location') !== 'https://servernet.cloud'.$uri)) throw new RuntimeException('public_redirect_failed');
            $public++;
        }
    }
    $private = 0;
    foreach (['/robots.txt', '/webmail', '/mail', '/autoconfig/mail/config-v1.1.xml',
        '/autodiscover/autodiscover.xml', '/cpanel', '/v1/models', '/api/status', '/system/health',
        '/en/login', '/tr/admin', '/identity-api', '/identity-api/docs/private', '/identity-api/terms-admin', '/webdesign-admin', '/status-private', '/developers-api', '/en/sitemap.xml'] as $path) {
        $response = $middleware->handle(Illuminate\Http\Request::create('https://mail.servernet.cloud'.$path), fn () => response('', 204));
        if ($response->getStatusCode() !== 204) throw new RuntimeException('private_contract_failed');
        $private++;
    }
    $writes = 0;
    // Invoke middleware with synthetic requests; no HTTP write or downstream handler is executed.
    foreach (['POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'] as $method) {
        foreach (['/contact', '/webdesign', '/sitemap.xml'] as $path) {
            $response = $middleware->handle(Illuminate\Http\Request::create('https://mail.servernet.cloud'.$path, $method), fn () => response('', 204));
            if ($response->getStatusCode() !== 204) throw new RuntimeException('write_contract_failed');
            $writes++;
        }
    }
    echo json_encode(['release'=>$release, 'status'=>'ok', 'phase'=>$phase, 'source_sha256'=>$rows[0][$phase],
        'public_contracts'=>$public, 'private_contracts'=>$private, 'synthetic_write_contracts'=>$writes,
        'general_cache_flush'=>false, 'feature_flags_changed'=>false], JSON_THROW_ON_ERROR);
} catch (Throwable $error) {
    $allowed = ['invalid_plan','invalid_scope','source_drift','invalidation_failed','public_redirect_failed','private_contract_failed','write_contract_failed'];
    echo json_encode(['release'=>$release,'status'=>'stopped',
        'reason'=>in_array($error->getMessage(), $allowed, true) ? $error->getMessage() : 'activation_failed']);
}
