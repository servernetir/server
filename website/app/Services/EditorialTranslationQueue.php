<?php

namespace App\Services;

use App\Http\Middleware\PageCache;
use App\Models\Post;
use App\Models\PostTranslation;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

final class EditorialTranslationQueue
{
    /** Preserve the request ceiling of the two existing translation windows. */
    private const DAILY_CALLS = 24;
    private const PER_RUN_CALLS = 12;

    public function __construct(private EditorialTranslator $translator) {}

    public function run(int $limit, bool $dryRun): array
    {
        $summary = ['mode' => $dryRun ? 'plan' : 'apply', 'scanned' => 0, 'attempted' => 0,
            'created' => 0, 'failed' => 0, 'manual_incomplete' => 0, 'recent' => 0, 'archive' => 0, 'examples' => []];
        $lock = Cache::lock('editorial-translation-queue', 2700);
        if (! $dryRun && ! $lock->get()) {
            return $summary + ['state' => 'busy'];
        }

        try {
            if (! $dryRun && ! $this->translator->enabled()) {
                return $summary + ['state' => 'provider_missing'];
            }
            $day = 'editorial-translation-calls:'.now('Asia/Tehran')->toDateString();
            if (! $dryRun) {
                Cache::add($day, 0, now()->addDays(2));
            }
            $remaining = $dryRun ? max(1, min(self::PER_RUN_CALLS, $limit))
                : max(0, min(self::PER_RUN_CALLS, $limit, self::DAILY_CALLS - (int) Cache::get($day, 0)));
            if ($remaining === 0) {
                return $summary + ['state' => 'daily_limit'];
            }

            $cutoff = now()->subDays(7);
            $base = Post::query()->whereIn('type', ['blog', 'kb'])->where(function ($query) {
                $query->where('status', 'published')->orWhere(function ($query) {
                    $query->where('status', 'draft')->whereNotNull('published_at')
                        ->where('published_at', '<=', now()->addDays(2));
                });
            });
            $base->with(['translations:id,post_id,locale,title,auto'])
                ->withCount(['translations as complete_translations_count' => fn ($q) => $q
                    ->whereIn('locale', array_keys(EditorialTranslator::LANGUAGES))
                    ->where('title', '<>', '')->where('content', '<>', '')]);

            // Keep the new publishing queue moving first, then consume spare capacity on older material.
            $posts = $base->orderByRaw("CASE WHEN status = 'draft' THEN 0 WHEN coalesce(published_at, created_at) >= ? THEN 1 ELSE 2 END", [$cutoff])
                ->orderByDesc('published_at')->orderByDesc('id')->lazy(40);
            foreach ($posts as $post) {
                if ($post->complete_translations_count >= count(EditorialTranslator::LANGUAGES)) {
                    continue;
                }
                $summary['scanned']++;
                $postId = $post->id;
                $locales = array_keys(EditorialTranslator::LANGUAGES);
                $missing = array_diff($locales, $post->translations->pluck('locale')->all());
                if ($missing === [] && $post->complete_translations_count < count($locales)) {
                    $summary['manual_incomplete']++;
                    continue;
                }
                $source = $post->translations()->whereIn('locale', $locales)->where('title', '<>', '')
                    ->where('content', '<>', '')->orderByRaw("CASE locale WHEN 'en' THEN 0 WHEN 'fa' THEN 1 ELSE 2 END")->first();
                if ($source === null) {
                    continue;
                }
                $revision = $this->revision($source);
                foreach ($missing as $locale) {
                    $retryKey = "editorial-retry:{$postId}:{$locale}:".substr($revision, 0, 20);
                    if (Cache::has($retryKey)) {
                        continue;
                    }
                    $recent = $post->status === 'draft' || ($post->published_at ?? $post->created_at)?->gte($cutoff);
                    $summary[$recent ? 'recent' : 'archive']++;
                    $summary['examples'][] = [$post->slug, $locale];
                    if (! $dryRun) {
                        Cache::increment($day);
                        $summary['attempted']++;
                        // Cover timeouts or unexpected worker exits without double charging a retry.
                        Cache::put($retryKey, true, now()->addHours(12));
                        try {
                            $data = $this->translator->translateEntry($source, $locale);
                            if ($data && $this->store($post, $source, $revision, $locale, $data)) {
                                $summary['created']++;
                                Cache::forget($retryKey);
                            } else {
                                $summary['failed']++;
                            }
                        } catch (\Exception) {
                            $summary['failed']++;
                        }
                    }
                    if (--$remaining === 0) {
                        break 2;
                    }
                }
            }

            if ($summary['created'] > 0) {
                foreach (array_keys(EditorialTranslator::LANGUAGES) as $locale) {
                    Cache::forget('docs.tree.'.$locale);
                    Cache::forget('blog.index.kb.'.$locale);
                    Cache::forget('blog.index.blog.'.$locale);
                }
                PageCache::purge();
            }

            $result = $summary + ['state' => 'finished'];
            if (! $dryRun) {
                Cache::put('editorial-translation-last-run', $result + ['time' => now()->toIso8601String()], now()->addDays(14));
            }

            return $dryRun ? $result + ['last_run' => Cache::get('editorial-translation-last-run')] : $result;
        } finally {
            if (! $dryRun) {
                $lock->release();
            }
        }
    }

    private function revision(PostTranslation $row): string
    {
        return hash('sha256', serialize([$row->locale, $row->title, $row->excerpt, $row->content, $row->tags]));
    }

    private function store(Post $item, PostTranslation $source, string $revision, string $locale, array $data): bool
    {
        return DB::transaction(function () use ($item, $source, $revision, $locale, $data): bool {
            $post = Post::query()->lockForUpdate()->find($item->id);
            if (! $post || $post->status !== $item->status || $post->published_at?->toISOString() !== $item->published_at?->toISOString()) {
                return false;
            }
            $freshSource = $post->translations()->whereKey($source->id)->lockForUpdate()->first();
            if (! $freshSource || ! hash_equals($revision, $this->revision($freshSource))
                || $post->translations()->where('locale', $locale)->exists()) {
                return false;
            }
            $post->translations()->create(['locale' => $locale, 'auto' => true] + $data);

            return true;
        });
    }
}
