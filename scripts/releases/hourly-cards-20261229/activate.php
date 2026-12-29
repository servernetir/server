<?php
declare(strict_types=1);

$release = 'hourly-cards-20261229';
if (PHP_SAPI !== 'fpm-fcgi' || getenv('SERVERNET_LOCAL_RELEASE') !== $release
    || ($_SERVER['REMOTE_ADDR'] ?? '') !== '127.0.0.1') { http_response_code(404); exit; }
header('Content-Type: application/json');
try {
    $plan = (string) getenv('SERVERNET_HOURLY_CARDS_PLAN');
    $phase = (string) getenv('SERVERNET_HOURLY_CARDS_PHASE');
    if (!preg_match('~\A/home/servernetcloud/deploy-backups/web-release-executor/hourly-cards-20261229-[a-f0-9]{24}/plan\.json\z~', $plan)
        || is_link($plan) || !in_array($phase, ['before', 'after'], true)) throw new RuntimeException('invalid_plan');
    $record = json_decode((string) file_get_contents($plan), true, 32, JSON_THROW_ON_ERROR);
    $manifest = dirname($plan).'/manifest.json';
    if (is_link($manifest) || hash_file('sha256', $manifest) !== 'fd4b34edd9f1057d0c36417a2b2c547af735e98501c5aaab38047eaf40d8e288') throw new RuntimeException('invalid_manifest');
    $rows = json_decode((string) file_get_contents($manifest), true, 32, JSON_THROW_ON_ERROR)['files'];
    if (($record['release'] ?? '') !== $release || ($record['files'] ?? null) != $rows) throw new RuntimeException('invalid_scope');
    $home = '/home/servernetcloud/';
    if (count($rows) !== 2) throw new RuntimeException('invalid_scope');
    foreach ($rows as $row) {
        $path = $home.$row['destination'];
        clearstatcache(true, $path);
        if (is_link($path) || realpath($path) !== $path || !is_file($path)
            || hash_file('sha256', $path) !== $row[$phase]) throw new RuntimeException('source_drift');
    }
    echo json_encode(['release'=>$release,'status'=>'ok','phase'=>$phase,'files'=>count($rows),
        'views'=>0,'general_cache_flush'=>false,'infrastructure_changed'=>false], JSON_THROW_ON_ERROR);
} catch (Throwable $error) {
    $allowed = ['invalid_plan','invalid_manifest','invalid_scope','source_drift','invalidation_failed','unexpected_cache',
        'compile_failed','view_cache_failed','language_missing'];
    echo json_encode(['release'=>$release,'status'=>'stopped',
        'reason'=>in_array($error->getMessage(), $allowed, true) ? $error->getMessage() : 'activation_failed']);
}
