<?php

declare(strict_types=1);

use App\Http\Middleware\PageCache;
use App\Models\Post;
use App\Services\HtmlSanitizer;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

const ARCHIVE_LANGUAGES = ['ar', 'az', 'fr', 'ru'];

[$script, $appPath, $mode] = $argv;
if (! in_array($mode, ['plan', 'apply'], true)) {
    throw new RuntimeException('Use plan or apply.');
}

$manifests = [];
foreach (glob(__DIR__.'/*.json') as $path) {
    $record = json_decode(file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
    $locales = array_keys($record['translations']);
    sort($locales);
    if ($record['slug'] !== basename($path, '.json') || ! preg_match('/^[a-z0-9-]+$/D', $record['slug'])
        || ! in_array($record['type'], ['blog', 'kb'], true) || $locales !== ARCHIVE_LANGUAGES
        || ! preg_match('/^[a-f0-9]{64}$/D', $record['english_content_sha256'])) {
        throw new RuntimeException('Invalid reviewed translation manifest.');
    }
    $manifests[$record['slug']] = $record;
}
if ($manifests === []) {
    throw new RuntimeException('No translation manifests.');
}

require $appPath.'/vendor/autoload.php';
$app = require $appPath.'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$publish = $mode === 'apply';
$plan = DB::transaction(function () use ($manifests, $publish, $argv) {
    $pending = [];
    foreach ($manifests as $slug => $record) {
        $query = Post::query()->published()->where('type', $record['type'])->where('slug', $slug);
        $post = ($publish ? $query->lockForUpdate() : $query)->firstOrFail();
        $query = $post->translations()->where('locale', 'en');
        $source = ($publish ? $query->lockForUpdate() : $query)->firstOrFail();
        if (! hash_equals($record['english_content_sha256'], hash('sha256', $source->content))) {
            throw new RuntimeException('Source article changed: '.$slug);
        }
        foreach ($record['translations'] as $locale => $fields) {
            if ($post->translations()->where('locale', $locale)->exists()) {
                continue;
            }

            $html = HtmlSanitizer::clean($fields['content']);
            if (substr_count($html, '<h2>') !== $record['sections'] || mb_strlen(strip_tags($html)) < 300
                || mb_strlen($fields['title']) > 200 || mb_strlen($fields['excerpt']) > 500
                || trim($fields['title']) === '' || trim($fields['excerpt']) === '') {
                throw new RuntimeException('Incomplete translation: '.$slug.'/'.$locale);
            }
            $pending[] = [$post, $locale, [
                'title' => $fields['title'],
                'excerpt' => $fields['excerpt'],
                'content' => $html,
                'tags' => $source->tags ?? [],
                'auto' => false,
            ]];
        }
    }

    $digest = hash('sha256', json_encode(array_map(
        static fn (array $item) => [$item[0]->id, $item[0]->slug, $item[1], $item[2]], $pending
    ), JSON_THROW_ON_ERROR));
    if ($publish) {
        if (! hash_equals($digest, $argv[3] ?? '') || $pending === []) {
            throw new RuntimeException('The reviewed plan differs from the current plan.');
        }
        foreach ($pending as [$post, $locale, $fields]) {
            $post->translations()->create(['locale' => $locale] + $fields);
        }
    }

    $summary = [];
    foreach ($pending as [$post, $locale]) {
        $summary[$post->slug][] = $locale;
    }

    return ['pending' => count($pending), 'digest' => $digest, 'posts' => $summary];
});

if ($publish) {
    foreach (ARCHIVE_LANGUAGES as $locale) {
        Cache::forget('docs.tree.'.$locale);
        foreach (['blog', 'kb'] as $kind) {
            Cache::forget("blog.index.{$kind}.{$locale}");
        }
    }
    PageCache::purge();
}
echo json_encode(['mode' => $mode] + $plan, JSON_THROW_ON_ERROR).PHP_EOL;
