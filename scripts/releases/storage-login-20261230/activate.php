<?php
declare(strict_types=1);

$release = 'storage-login-20261230';
if (PHP_SAPI !== 'fpm-fcgi' || getenv('SERVERNET_LOCAL_RELEASE') !== $release
    || ($_SERVER['REMOTE_ADDR'] ?? '') !== '127.0.0.1') { http_response_code(404); exit; }
header('Content-Type: application/json');
try {
    $plan = (string) getenv('SERVERNET_STORAGE_LOGIN_PLAN');
    $phase = (string) getenv('SERVERNET_STORAGE_LOGIN_PHASE');
    if (!preg_match('~\A/home/servernetcloud/deploy-backups/web-release-executor/storage-login-20261230-[a-f0-9]{24}/plan\.json\z~', $plan)
        || is_link($plan) || !in_array($phase, ['before', 'after'], true)) throw new RuntimeException('invalid_plan');
    $record = json_decode((string) file_get_contents($plan), true, 32, JSON_THROW_ON_ERROR);
    $manifest = dirname($plan).'/manifest.json';
    if (is_link($manifest) || hash_file('sha256', $manifest) !== 'ab8f5a6cd7dba0c041dd7afca3c24934cd633c3aa554c7a1eab81e6247dbf3a3') throw new RuntimeException('invalid_manifest');
    $rows = json_decode((string) file_get_contents($manifest), true, 32, JSON_THROW_ON_ERROR)['files'];
    if (($record['release'] ?? '') !== $release || ($record['files'] ?? null) != $rows) throw new RuntimeException('invalid_scope');
    $home = '/home/servernetcloud/';
    if (count($rows) !== 1 || $rows[0]['destination'] !== 'servernet_app/app/Http/Middleware/ConsoleHost.php') throw new RuntimeException('invalid_scope');
    $path = $home.$rows[0]['destination'];
    if (is_link($path) || realpath($path) !== $path || hash_file('sha256', $path) !== $rows[0][$phase]) {
        throw new RuntimeException('source_drift');
    }
    token_get_all(file_get_contents($path), TOKEN_PARSE);
    if (function_exists('opcache_is_script_cached') && opcache_is_script_cached($path)
        && !opcache_invalidate($path, true)) throw new RuntimeException('invalidation_failed');
    echo json_encode(['release'=>$release,'status'=>'ok','phase'=>$phase,'files'=>count($rows),
        'views'=>0,'general_cache_flush'=>false,'infrastructure_changed'=>false], JSON_THROW_ON_ERROR);
} catch (Throwable $error) {
    $allowed = ['invalid_plan','invalid_manifest','invalid_scope','source_drift','invalidation_failed'];
    echo json_encode(['release'=>$release,'status'=>'stopped',
        'reason'=>in_array($error->getMessage(), $allowed, true) ? $error->getMessage() : 'activation_failed']);
}
