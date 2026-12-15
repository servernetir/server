<?php
// Execute only from a reviewed private CLI staging directory, never a web route.
if (PHP_SAPI !== 'cli' || count($argv) < 3 || ! in_array($argv[2], ['preview', 'apply', 'rollback'], true)) {
    throw new RuntimeException('usage: php run.php APP_ROOT preview|apply|rollback [SNAPSHOT]');
}
require rtrim($argv[1], '/').'/vendor/autoload.php';
$app = require rtrim($argv[1], '/').'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();
require __DIR__.'/Batch.php';
$kernel->registerCommand(new ServerNet\ContentRelease\N8nTranslationBatch);
$options = [];
if ($argv[2] !== 'preview') {
    $options['--'.$argv[2]] = true;
    $options['--expect'] = $argv[3] ?? '';
}
$status = Illuminate\Support\Facades\Artisan::call('content:reviewed-n8n', $options);
echo Illuminate\Support\Facades\Artisan::output();
exit($status);
