<?php
declare(strict_types=1);
// Same compile-only mechanism as scripts/seo-release-20261108/compile-blade.php.
// Do not bootstrap Laravel or evaluate the staged Blade template.
if (PHP_SAPI !== 'cli' || count($argv) !== 5) { exit(1); }
require $argv[1].'/vendor/autoload.php';
$files = new Illuminate\Filesystem\Filesystem();
$compiler = new Illuminate\View\Compilers\BladeCompiler(
    $files, dirname($argv[3]).'/unused-blade-cache'
);
// Resolve the existing anonymous Jalali field via a real, file-backed finder.
// Only this known component is registered. No engine, provider or .env is loaded.
$views = realpath($argv[1].'/resources/views');
if ($views !== false) {
    $finder = new Illuminate\View\FileViewFinder($files, [$views], ['blade.php']);
    $factory = new Illuminate\View\Factory(
        new Illuminate\View\Engines\EngineResolver(), $finder, new Illuminate\Events\Dispatcher()
    );
    Illuminate\Container\Container::getInstance()->instance(Illuminate\Contracts\View\Factory::class, $factory);
    $field = $views.'/components/admin-jdate.blade.php';
    if (is_file($field) && is_readable($field) && realpath($field) === $field) {
        $compiler->component('components.admin-jdate', 'admin-jdate');
    }
}
$compiler->setPath($argv[4]);
$compiled = $compiler->compileString(file_get_contents($argv[2]));
token_get_all($compiled, TOKEN_PARSE);
if (file_exists($argv[3]) || file_put_contents($argv[3], $compiled, LOCK_EX) !== strlen($compiled)
    || !chmod($argv[3], 0600)) { exit(1); }
