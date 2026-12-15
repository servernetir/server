<?php
declare(strict_types=1);

$release = 'blog-seven-languages-20261215';
if (PHP_SAPI !== 'fpm-fcgi' || getenv('SERVERNET_LOCAL_RELEASE') !== $release
    || ($_SERVER['REMOTE_ADDR'] ?? '') !== '127.0.0.1') { http_response_code(404); exit; }
header('Content-Type: application/json');
try {
    $plan = (string) getenv('SERVERNET_BLOG_SEVEN_PLAN');
    $phase = (string) getenv('SERVERNET_BLOG_SEVEN_PHASE');
    if (!preg_match('~\A/home/servernetcloud/deploy-backups/web-release-executor/blog-seven-languages-20261215-[a-f0-9]{24}/plan\.json\z~', $plan)
        || is_link($plan) || !in_array($phase, ['before', 'after'], true)) throw new RuntimeException('invalid_plan');
    $record = json_decode((string) file_get_contents($plan), true, 32, JSON_THROW_ON_ERROR);
    $manifest = dirname($plan).'/manifest.json';
    if (is_link($manifest) || hash_file('sha256', $manifest) !== 'cb380c660a551718a4dd16d73b65a4577b2b073130c77de92000660eb78adf29') throw new RuntimeException('invalid_manifest');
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
    if (count($rows) !== 8 || $views !== []) throw new RuntimeException('invalid_scope');
    if ($phase === 'after') {
        if (!method_exists(App\Services\BlogLanguageCoverage::class, 'missing')
            || !method_exists(App\Services\Growth\DailyBlogPublisher::class, 'finishTranslations')
            || !method_exists(App\Http\Controllers\Admin\PostController::class, 'save')
            || !class_exists(App\Console\Commands\ReviewedBlogTranslations::class)
            || !class_exists(App\Console\Commands\PublishDue::class)
            || !class_exists(App\Console\Commands\ApplyGrowthArticle::class)
            || !class_exists(App\Console\Commands\SeedBlogDb::class)) throw new RuntimeException('runtime_check_failed');
        if (array_keys(App\Services\ReviewedBlogCopy::article()['translations']) !== ['ru','az','fr','ar']
            || count(App\Services\EditorialTranslator::LANGUAGES) !== 7) throw new RuntimeException('language_missing');
    }
    echo json_encode(['release'=>$release,'status'=>'ok','phase'=>$phase,'files'=>count($rows),
        'views'=>count($views),'general_cache_flush'=>false,'infrastructure_changed'=>false], JSON_THROW_ON_ERROR);
} catch (Throwable $error) {
    $allowed = ['invalid_plan','invalid_manifest','invalid_scope','source_drift','invalidation_failed','unexpected_cache',
        'compile_failed','view_cache_failed','runtime_check_failed','language_missing'];
    echo json_encode(['release'=>$release,'status'=>'stopped',
        'reason'=>in_array($error->getMessage(), $allowed, true) ? $error->getMessage() : 'activation_failed']);
}
