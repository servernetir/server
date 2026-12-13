<?php

declare(strict_types=1);

use App\Http\Middleware\PageCache;
use App\Models\PhysicalServer;
use App\Models\ServerPart;
use App\Services\Shop\PartsCatalog;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

const LANGUAGES = ['az', 'ar', 'ru', 'fr'];
const REFERENCE_LANGUAGES = ['fa', 'en', 'tr'];
const CATALOG_SHA256 = '1bb1277ee70b9280b8a0d3ca7e112ed36c8a994cc06f622197dd38547bd6eb51';

function appendTranslations(array $current, array $reference): array
{
    if (! isset($current['en'], $reference['en']) || $current['en'] === '' || $current['en'] !== $reference['en']) {
        return $current;
    }

    foreach (REFERENCE_LANGUAGES as $locale) {
        if (isset($current[$locale], $reference[$locale]) && $current[$locale] !== $reference[$locale]) {
            return $current;
        }
    }

    foreach (LANGUAGES as $locale) {
        $value = $reference[$locale] ?? null;
        if (! array_key_exists($locale, $current) && is_string($value) && trim($value) !== '') {
            $current[$locale] = $value;
        }
    }

    return $current;
}

function translateSpecs(array $specs, array $reference): array
{
    $refs = [];
    foreach ($reference as $spec) {
        $label = $spec['label']['en'] ?? null;
        $value = ($spec['value'] ?? $spec)['en'] ?? null;
        if (is_string($label) && is_string($value)) {
            $refs[$label][$value][] = $spec;
        }
    }

    foreach ($specs as &$spec) {
        $matches = $refs[$spec['label']['en'] ?? ''][($spec['value'] ?? $spec)['en'] ?? ''] ?? [];
        if (count($matches) !== 1) {
            continue;
        }
        $spec['label'] = appendTranslations($spec['label'], $matches[0]['label']);
        if (isset($spec['value'])) {
            $spec['value'] = appendTranslations($spec['value'], $matches[0]['value'] ?? $matches[0]);
        } else {
            $spec = appendTranslations($spec, $matches[0]['value'] ?? $matches[0]);
        }
    }
    unset($spec);

    return $specs;
}

function translationsPlan(array $manifest, bool $lockRows): array
{
    $changes = [];
    $stats = [];
    $representatives = [];
    foreach (['server' => PhysicalServer::class, 'part' => ServerPart::class] as $kind => $class) {
        $fields = $kind === 'server' ? ['name', 'tag', 'hero_d', 'description', 'body'] : ['name', 'tagline', 'summary', 'body'];
        $query = $class::query()->active()->whereIn('slug', array_keys($manifest[$kind]))->orderBy('id');
        if ($lockRows) {
            $query->lockForUpdate();
        }

        foreach ($query->get(['id', 'slug', ...$fields, 'specs', ...($kind === 'part' ? ['category'] : [])]) as $model) {
            $reference = $manifest[$kind][$model->slug];
            if (isset($reference['existing_id']) && (int) $model->id !== $reference['existing_id']) {
                $stats[$kind]['identity_conflict'] = ($stats[$kind]['identity_conflict'] ?? 0) + 1;
                continue;
            }

            $source = $reference['data'] ?? $reference['patch'] ?? [];
            if (isset($source['name']['en']) && $source['name']['en'] !== ($model->name['en'] ?? null)) {
                $stats[$kind]['name_conflict'] = ($stats[$kind]['name_conflict'] ?? 0) + 1;
                continue;
            }

            $before = $after = [];
            foreach ([...$fields, 'specs'] as $field) {
                if (! is_array($model->{$field}) || ! is_array($source[$field] ?? null)) {
                    continue;
                }

                $old = $model->{$field};
                $new = $field === 'specs' ? translateSpecs($old, $source[$field]) : appendTranslations($old, $source[$field]);
                if ($new !== $old) {
                    $before[$field] = $old;
                    $after[$field] = $new;
                    $stats[$kind][$field] = ($stats[$kind][$field] ?? 0) + 1;
                    $representatives[$kind][$field] ??= $kind === 'part' ? $model->category.'/'.$model->slug : $model->slug;
                }
            }

            if ($after !== []) {
                $changes[] = ['kind' => $kind, 'slug' => $model->slug, 'id' => $model->id, 'inserted' => false, 'before' => $before, 'after' => $after];
                if ($lockRows) {
                    $model->fill($after)->saveQuietly();
                }
            }
        }
    }

    return [$changes, $stats, $representatives];
}

function runBackfill(array $args): void
{
    [, $appPath, $catalog, $mode] = $args;
    if (! in_array($mode, ['plan', 'apply'], true) || ! is_file($catalog)
        || hash_file('sha256', $catalog) !== CATALOG_SHA256) {
        throw new RuntimeException('Invalid mode or unexpected reference catalog digest.');
    }
    $receipt = $args[4] ?? '';
    if ($mode === 'apply' && (count($args) !== 6 || ! str_starts_with($receipt, '/')
        || ! is_dir(dirname($receipt)) || (fileperms(dirname($receipt)) & 0077) !== 0 || file_exists($receipt) || is_link($receipt))) {
        throw new RuntimeException('Apply requires a new receipt in a private directory and the reviewed plan digest.');
    }
    $records = json_decode(file_get_contents($catalog), true, flags: JSON_THROW_ON_ERROR);
    $manifest = [];
    foreach ($records as $record) {
        $manifest[$record['kind']][$record['slug']] = $record;
    }
    require $appPath.'/vendor/autoload.php';
    $app = require $appPath.'/bootstrap/app.php';
    $app->make(Kernel::class)->bootstrap();

    $publish = $mode === 'apply';
    [$summary, $document] = DB::transaction(function () use ($manifest, $publish, $receipt, $args) {
        [$changes, $stats, $representatives] = translationsPlan($manifest, $publish);
        $digest = hash('sha256', json_encode($changes, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
        $document = ['status' => 'prepared', 'manifest_sha256' => CATALOG_SHA256, 'plan_sha256' => $digest, 'changes' => $changes];
        if ($publish) {
            if ($changes === [] || ! hash_equals($digest, $args[5])) {
                throw new RuntimeException('The catalog translations changed after the plan. No update was committed.');
            }
            umask(0077);
            $stream = fopen($receipt, 'xb');
            if ($stream === false) {
                throw new RuntimeException('Could not reserve receipt file.');
            }
            $data = json_encode($document, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
            $written = fwrite($stream, $data);
            $synced = fflush($stream) && fsync($stream);
            fclose($stream);
            if ($written !== strlen($data) || ! $synced) {
                throw new RuntimeException('Could not persist the rollback receipt.');
            }
        }

        return [['rows' => count($changes), 'fields' => $stats, 'examples' => $representatives, 'plan_sha256' => $digest], $document];
    });

    if ($publish) {
        $document['status'] = 'installed';
        $temporary = $receipt.'.installed';
        if (file_put_contents($temporary, json_encode($document, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)) === false
            || ! rename($temporary, $receipt)) {
            throw new RuntimeException('Rows committed. Inspect the prepared receipt before retrying.');
        }
        app(PartsCatalog::class)->flush();
        PageCache::purge();
    }

    echo json_encode($summary + ['mode' => $mode], JSON_THROW_ON_ERROR).PHP_EOL;
}

if (realpath($argv[0] ?? '') === __FILE__) {
    runBackfill($argv);
}
