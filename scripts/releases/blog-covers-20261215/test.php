<?php
// Run from a private stage with isolated PHP and gd. No application or provider boot.
namespace App\Models { final class Post { public $id = 469; } }
namespace {
require $argv[1];
use App\Services\BlogCoverStudio as Studio;
$scenes = require $argv[2];
assert(count($scenes) === 300 && count(array_unique($scenes)) === 300);
assert(Studio::srcset('/external/foo.webp') === null);
assert(Studio::srcset('/assets/img/blog-covers/../x-0123456789abcdef.webp') === null);
assert(substr_count(Studio::srcset('/assets/img/blog-covers/topic-0123456789abcdef.webp'), '.webp') === 3);
foreach ($scenes as $slug => $scene) {
    $prompt = Studio::prompt(new App\Models\Post(), $scene);
    assert(str_contains($prompt,$scene) && strlen($prompt) < 1024);
}
$dir = __DIR__.'/budget-test-'.bin2hex(random_bytes(6));
mkdir($dir,0700);
function now($tz){return new DateTimeImmutable('2026-12-15', new DateTimeZone($tz));}
$studio = new Studio();
$reserve = new ReflectionMethod(Studio::class, 'reserve');
foreach ([['archive',1000,true],['2026-12',500,false]] as [$period,$limit,$archive]) {
    for ($i=1;$i<$limit;$i++) touch("$dir/$period-$i.reserve");
    assert($reserve->invoke($studio,$dir,"$dir/$period-last",$archive));
    assert(!$reserve->invoke($studio,$dir,"$dir/$period-excess",$archive));
    assert(!is_file("$dir/$period-excess.pending"));
}
foreach (glob($dir.'/*') as $path) unlink($path);
rmdir($dir);
echo "300 unique concepts, variants and both independent spend boundaries OK\n";
}
