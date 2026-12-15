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

    /** زبان‌هایی که یک مقالهٔ «کامل» باید داشته باشد */
    private const LOCALES = ['fa', 'en', 'tr'];

    /**
     * چند ساعت منتظرِ ترجمه بمانیم پیش از انتشارِ ناقص.
     *
     * ۲۴ ساعت عمدی است: `content:translate-missing` دو بار در روز می‌دود، پس
     * یک شکستِ گذرای هوش مصنوعی دو فرصتِ جبران دارد. بلندتر از این یعنی
     * تقویمِ انتشار عقب می‌افتد و روزهای خالی می‌سازد.
     */
    private const GRACE_HOURS = 24;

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
            if ($p->type === 'blog') {
                $missing = BlogLanguageCoverage::missing($p);
                if ($missing) {
                    $this->line('در انتظار ترجمه '.$p->slug.' '.implode(', ', $missing));
                    continue;
                }
                if (str_starts_with($p->slug, 'daily-insight-')) {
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
                } elseif (! DB::transaction(function () use ($id) {
                    $fresh = Post::whereKey($id)->where('status', 'draft')->where('type', 'blog')
                        ->where('published_at', '<=', now())->lockForUpdate()->first();
                    if (! $fresh || str_starts_with($fresh->slug, 'daily-insight-')) {
                        return false;
                    }
                    $fresh->setRelation('translations', $fresh->translations()->lockForUpdate()->get());
                    return ! BlogLanguageCoverage::missing($fresh) && $fresh->update(['status' => 'published']);
                })) {
                    continue;
                }
            } else {
                // Keep the existing knowledge-base publication window.
                if ($this->isIncomplete($p)) {
                    if (! $this->graceExpired($p)) {
                        $this->line('⏸ نگه داشته شد تا ترجمه کامل شود: '.$p->slug);
                        continue;
                    }
                    $missing = array_diff(self::LOCALES, $p->translations->pluck('locale')->all());
                    $this->warn('⚠️ بدونِ ترجمهٔ کامل منتشر شد (مهلت تمام شد): '.$p->slug.' — نبود: '.implode('، ', $missing));
                    \App\Support\ErrorTracker::noteOnce('content',
                        'مقاله بدون ترجمهٔ کامل منتشر شد: '.$p->slug.' (نبود: '.implode(',', $missing).')', 3600);
                }
                $p->update(['status' => 'published']);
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
            \Illuminate\Support\Facades\Cache::forget('blog.index.blog.'.$locale);
        }
        \App\Http\Middleware\PageCache::purge();
        $this->info('منتشر شد: '.$count.' مقاله');

        return self::SUCCESS;
    }

    /** ترجمه‌ای از سه زبان کم دارد؟ (عنوانِ خالی هم یعنی ناقص) */
    private function isIncomplete(Post $p): bool
    {
        $have = $p->translations
            ->filter(fn ($t) => trim((string) $t->title) !== '')
            ->pluck('locale')
            ->all();

        return array_diff(self::LOCALES, $have) !== [];
    }

    /** از زمانِ مقررِ انتشارش بیشتر از مهلت گذشته؟ */
    private function graceExpired(Post $p): bool
    {
        return $p->published_at->lt(now()->subHours(self::GRACE_HOURS));
    }
}
