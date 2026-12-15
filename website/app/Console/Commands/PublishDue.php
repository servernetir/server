<?php

namespace App\Console\Commands;

use App\Models\Post;
use App\Services\BlogRepository;
use App\Services\BlogLanguageCoverage;
use App\Services\Growth\DailyBlogPublisher;
use Illuminate\Support\Facades\DB;
use App\Services\DocsRepository;
use Illuminate\Console\Command;

/**
 * انتشار پیش‌نویس‌هایی که زمان انتشارشان رسیده است.
 * با کرانِ ساعتی اجرا می‌شود تا مقاله‌ها به‌صورت طبیعی و پراکنده منتشر شوند.
 */
class PublishDue extends Command
{
    protected $signature = 'content:publish-due {--limit=10 : حداکثر انتشار در هر اجرا}';

    protected $description = 'انتشار مقاله‌های پیش‌نویسی که زمانشان فرا رسیده';

    public function handle(): int
    {
        $limit = max(1, (int) $this->option('limit'));
        $count = 0;
        // Count actual publications, so held drafts cannot starve the next ready article.
        $ids = Post::query()->where('status', 'draft')->whereNotNull('published_at')
            ->where('published_at', '<=', now())->orderBy('published_at')->orderBy('id')->pluck('id');
        foreach ($ids as $id) {
            $p = Post::with('translations')->find($id);
            if (! $p || $p->status !== 'draft' || ! $p->published_at || $p->published_at->isFuture()) {
                continue;
            }
            if (in_array($p->type, ['blog', 'kb'], true)) {
                $missing = BlogLanguageCoverage::missing($p);
                if ($missing) {
                    $this->line('در انتظار ترجمه '.$p->slug.' '.implode(', ', $missing));
                    continue;
                }
                if ($p->type === 'blog' && str_starts_with($p->slug, 'daily-insight-')) {
                    try {
                        if (! app(DailyBlogPublisher::class)->finishTranslations($p)) {
                            $this->warn('در انتظار تطبیق رسید روزانه '.$p->slug);
                            continue;
                        }
                    } catch (\RuntimeException $error) {
                        if (! in_array($error->getMessage(), ['operator_changed_content', 'publication_paused'], true)) {
                            throw $error;
                        }
                        $this->warn('نیاز به بازبینی '.$p->slug);
                        continue;
                    }
                } elseif (! DB::transaction(function () use ($id, $p) {
                    $fresh = Post::whereKey($id)->where('status', 'draft')->where('type', $p->type)
                        ->where('published_at', '<=', now())->lockForUpdate()->first();
                    if (! $fresh || $fresh->slug !== $p->slug || ($fresh->type === 'blog' && str_starts_with($fresh->slug, 'daily-insight-'))) {
                        return false;
                    }
                    $fresh->setRelation('translations', $fresh->translations()->lockForUpdate()->get());
                    return ! BlogLanguageCoverage::missing($fresh) && $fresh->update(['status' => 'published']);
                })) {
                    continue;
                }
            } else {
                continue;
            }
            $this->line('✓ منتشر شد: '.$p->slug);
            if (++$count >= $limit) {
                break;
            }
        }
        if ($count === 0) {
            $this->line('چیزی برای انتشار نیست.');
            return self::SUCCESS;
        }
        BlogRepository::flush();
        DocsRepository::flush();
        foreach (array_keys(\App\Services\EditorialTranslator::LANGUAGES) as $locale) {
            foreach (['blog.index.blog.', 'blog.index.kb.', 'docs.tree.'] as $prefix) {
                \Illuminate\Support\Facades\Cache::forget($prefix.$locale);
            }
        }
        \App\Http\Middleware\PageCache::purge();
        $this->info('منتشر شد: '.$count.' مقاله');

        return self::SUCCESS;
    }
}
