<?php

namespace ServerNet\ContentRelease;

use App\Http\Middleware\PageCache;
use App\Models\Post;
use App\Services\EditorialTranslator;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/** Private, fixed-scope CMS operation: four insertions and one paragraph correction in three source rows. */
final class N8nTranslationBatch extends Command
{
    protected $signature = 'content:reviewed-n8n {--apply} {--rollback} {--expect=}';
    protected $description = 'Preview a reviewed, insert-only blog translation batch without a model call';

    private function snapshot(Post $post): string
    {
        $rows = $post->translations()->orderBy('locale')->lockForUpdate()->get();
        $post->setRelation('translations', $rows);
        return hash('sha256', serialize([$post->getAttributes(), $rows->map->getAttributes()->all()]));
    }

    public function handle(): int
    {
        $copy = json_decode(file_get_contents(__DIR__.'/copy.json'), true, 512, JSON_THROW_ON_ERROR);
        $write = $this->option('apply');
        $undo = $this->option('rollback');
        if ($write && $undo) {
            return self::FAILURE;
        }
        $lock = Cache::lock('editorial-translation-queue', 300);
        if (! $lock->get()) {
            $this->warn('queue_busy');
            return self::FAILURE;
        }
        try {
            $result = DB::transaction(function () use ($copy, $write, $undo) {
                $post = Post::where('slug', $copy['slug'])->where('type', 'blog')->where('status', 'published')
                    ->lockForUpdate()->first();
                if (! $post) {
                    return 'no_published_source';
                }
                $before = $this->snapshot($post);
                $en = $post->translations->firstWhere('locale', 'en');
                if (! $undo && (! $en || ! hash_equals($copy['source_sha256'], hash('sha256', implode("\0", [$en->title, $en->excerpt, $en->content]))))) {
                    return 'source_changed';
                }
                $langs = array_keys($copy['translations']);
                if ($langs !== ['ru', 'az', 'fr', 'ar'] || $post->translations->whereIn('locale', ['fa', 'en', 'tr'])->count() !== 3) {
                    return 'unexpected_locales';
                }
                $targets = $post->translations->whereIn('locale', $langs);
                $file = 'editorial-receipts/n8n-reviewed-'.hash('sha256', serialize([$post->id, $copy])).'.json';
                $disk = Storage::disk('local');
                $this->line('snapshot='.$before.' targets='.$targets->count());
                if (! $write && ! $undo) {
                    return 'preview';
                }
                if (! hash_equals($before, (string) $this->option('expect'))) {
                    return 'snapshot_changed';
                }
                if ($undo) {
                    $receipt = json_decode((string) $disk->get($file), true);
                    if ($targets->count() !== 4 || ($receipt['after'] ?? null) !== $before || ($receipt['prior_targets'] ?? null) !== []) {
                        return 'rollback_conflict';
                    }
                    if (count($receipt['originals'] ?? []) !== 3) {
                        return 'rollback_backup_missing';
                    }
                    $post->translations()->whereIn('id', $targets->modelKeys())->delete();
                    foreach ($receipt['originals'] as $original) {
                        DB::table('post_translations')->where('id', $original['id'])->update($original);
                    }
                    if ($this->snapshot($post) !== $receipt['before']) {
                        throw new \RuntimeException('restore_mismatch');
                    }
                    return 'restored';
                }
                if ($targets->isNotEmpty() || $disk->exists($file)) {
                    return 'existing_translation_or_receipt';
                }
                $originals = [];
                foreach ($copy['primary_updates'] as $locale => $change) {
                    $row = $post->translations->firstWhere('locale', $locale);
                    if (! $row || ! hash_equals($change['source_sha256'], hash('sha256', implode("\0", [$row->title, $row->excerpt, $row->content])))
                        || substr_count($row->content, $change['old']) !== 1) {
                        return 'primary_source_changed';
                    }
                    $originals[] = $row->getAttributes();
                }
                $receipt = ['before' => $before, 'prior_targets' => [], 'originals' => $originals];
                $save = static function (array $data) use ($disk, $file) {
                    $json = json_encode($data, JSON_THROW_ON_ERROR);
                    if (! $disk->put($file, $json, 'private') || $disk->get($file) !== $json) {
                        throw new \RuntimeException('receipt_unavailable');
                    }
                };
                $save($receipt);
                foreach ($copy['primary_updates'] as $locale => $change) {
                    $row = $post->translations->firstWhere('locale', $locale);
                    $row->update(['content' => str_replace($change['old'], $change['new'], $row->content)]);
                }
                foreach ($copy['translations'] as $locale => $row) {
                    $post->translations()->create(['locale' => $locale, 'tags' => [], 'auto' => false] + $row);
                }
                $receipt['after'] = $this->snapshot($post);
                if (\App\Services\BlogLanguageCoverage::missing($post)) {
                    throw new \RuntimeException('incomplete_blog');
                }
                $save($receipt);
                $this->line('after='.$receipt['after']);
                return 'inserted';
            });
            $this->line($result);
            if (in_array($result, ['inserted', 'restored'], true)) {
                foreach (array_keys(EditorialTranslator::LANGUAGES) as $locale) {
                    Cache::forget('blog.index.blog.'.$locale);
                }
                PageCache::purge();
            }
            return in_array($result, ['preview', 'inserted', 'restored'], true) ? self::SUCCESS : self::FAILURE;
        } finally {
            $lock->release();
        }
    }
}
