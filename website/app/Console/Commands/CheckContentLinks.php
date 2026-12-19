<?php

namespace App\Console\Commands;

use App\Models\PostTranslation;
use App\Models\Setting;
use App\Support\ErrorTracker;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

/**
 * لینک‌های داخلیِ **متنِ مقاله‌ها** را می‌سنجد.
 *
 * ═══ چرا جدا از تستِ لینک ═══
 *
 * `InternalLinksResolveTest` لینک‌هایی را می‌گیرد که **قالب** می‌سازد — منو،
 * فوتر، کارت‌ها. ولی لینکی که نویسنده داخلِ متنِ یک پست نوشته در دیتابیس است،
 * نه در کد، و هیچ تستی روی مخزن نمی‌بیندش.
 *
 * ممیزیِ بیرونی دقیقاً یکی از همین‌ها را پیدا کرد: `/راهنمای-خرید-لپ-تاپ` که
 * ۴۰۴ می‌دهد و هیچ‌جای مخزن نیست. (⚠️ همان ممیزی «۵۸ لینکِ شکسته» گزارش کرد و
 * بخشِ عمده‌اش نقطه‌های اشتراک‌گذاریِ تلگرام و لینکدین بود که به ربات پاسخِ
 * غیر‌۲۰۰ می‌دهند — سالم‌اند. برای همین این فرمان **فقط لینکِ داخلی** را
 * می‌سنجد و به بیرونی دست نمی‌زند.)
 *
 * روی سرور اجرا می‌شود چون فقط آن‌جا متنِ واقعیِ پست‌ها هست:
 *
 *     php artisan links:content
 *     php artisan links:content --limit=50
 */
class CheckContentLinks extends Command
{
    /** Only static assets may bypass Laravel; a PHP file must actually execute. */
    private const STATIC_ASSET_EXTENSIONS = [
        'css', 'js', 'mjs', 'map', 'svg', 'png', 'jpg', 'jpeg', 'gif', 'webp', 'avif', 'ico',
        'woff', 'woff2', 'ttf', 'otf', 'eot', 'pdf', 'txt', 'xml', 'json', 'webmanifest',
        'html', 'htm', 'md', 'mp4', 'webm', 'ogg', 'mp3', 'wav', 'zip', 'gz',
    ];

    protected $signature = 'links:content
        {--limit=0 : سقفِ پست‌ها، ۰ یعنی همه}
        {--scheduled : اجرای کرونی — یافته گزارش می‌شود ولی کدِ خروجی موفق است}';

    protected $description = 'لینک‌های داخلیِ شکسته در متنِ مقاله‌ها و اسناد';

    public function handle(): int
    {
        if (! Schema::hasTable('post_translations')) {
            $this->warn('جدولِ post_translations نیست — روی این نصب چیزی برای بررسی نداریم.');

            return self::SUCCESS;
        }

        $known = $this->knownPaths();
        $limit = (int) $this->option('limit');

        /*
         * ⚠️ ستون‌ها `content` و `posts.slug` اند — نه `body` و نه `slug` روی
         * همین جدول. نسخهٔ اول هر دوی آن نام‌ها را می‌خواست، پس این فرمان از
         * روزِ نوشته‌شدنش با «no such column: body» می‌ترکید و هرگز حتی یک لینک
         * را نسنجید. کرونی نداشت که خبر دهد، و خروجی‌اش را کسی ندید — یعنی یک
         * ابزارِ ممیزی که خودش خراب بود و «هیچ لینکِ شکسته‌ای نیست» هم نمی‌گفت.
         */
        $rows = PostTranslation::query()
            ->join('posts', 'posts.id', '=', 'post_translations.post_id')
            ->select([
                'post_translations.id',
                'post_translations.locale',
                'post_translations.content',
                'posts.slug',
            ])
            ->when($limit > 0, fn ($q) => $q->limit($limit))
            // MySQL buffers a full result even with cursor(). Fetch bounded,
            // ordered pages by the qualified join key, once, including --limit.
            ->lazyById(64, 'post_translations.id', 'id');

        $scheduled = (bool) $this->option('scheduled');
        $processed = $brokenCount = 0;
        $resolved = [];
        $broken = [];
        $checked = 0;

        foreach ($rows as $t) {
            ++$processed;
            $html = \App\Services\EditorialPublication::availableAnchors((string) $t->content, (string) $t->locale);
            // An escaped HTML listing in a tutorial does not create a browser link.
            preg_match_all('~<(?:a|area|link)\b[^>]*?\shref\s*=\s*["\']([^"\']+)["\']~i', $html, $m);
            unset($html);

            foreach (array_unique($m[1]) as $href) {
                $path = $this->internalPath($href);
                if ($path === null) {
                    continue;
                }
                $checked++;

                // Repeat links need one render per run. Bound the cache even
                // for archives with unique or unusually long destinations.
                if (count($resolved) >= 4096) {
                    $resolved = [];
                }
                $ok = strlen($path) > 1024
                    ? self::resolves($path, $known)
                    : ($resolved[$path] ??= self::resolves($path, $known));
                if (! $ok) {
                    ++$brokenCount;
                    if (! $scheduled || count($broken) < 30) {
                        $broken[] = [$t->locale, $t->slug, $path];
                    }
                }
            }
        }

        $this->info("پست/سند بررسی‌شده: {$processed} · لینکِ داخلی: {$checked}");

        if ($broken === []) {
            $this->info('✅ هیچ لینکِ داخلیِ شکسته‌ای در متن‌ها نیست.');

            return self::SUCCESS;
        }

        $this->newLine();
        $this->error('لینکِ داخلیِ شکسته ('.$brokenCount.'):');
        $this->table(['زبان', 'اسلاگِ پست', 'لینکِ شکسته'], $broken);
        $this->newLine();
        $this->line('این‌ها در **متنِ** پست‌اند، نه در کد — از /admin/posts ویرایش می‌شوند.');

        /*
        | 🔴 «لینکِ شکسته پیدا کردم» شکستِ فرمان نیست.
        |
        | زمان‌بند هر کدِ غیرِصفر را استثنا گزارش می‌کند، پس این خزندهٔ هفتگی هر
        | جمعه یک ردیفِ **۵۰۰** در `/admin/errors` می‌گذاشت — کنارِ خطاهای واقعی
        | و به همان قرمزی، در حالی که یافته‌اش همان بالا با `noteOnce` رفته بود.
        |
        | در فهرستی که هر هفته یک قرمزِ بی‌معنا دارد، قرمزِ **واقعی** هم دیده
        | نمی‌شود — همان درسِ ثبت‌شدهٔ پروژه.
        |
        | ⚠️ `--scheduled` فقط از `routes/console.php` می‌آید. اجرای دستی و CI
        | رفتارِ قبلی را نگه می‌دارند، چون آن‌جا کدِ خروجی تنها سیگنال است.
        | ⚠️ شکستِ **واقعی** (رندر نشدنِ نقشهٔ سایت) هنوز کدِ ۱ می‌دهد — تمایزی
        | که کلِ نکته همین است.
        */
        if ($scheduled) {
            ErrorTracker::noteOnce('site', 'Broken links found by links:content', 21600, [
                'translations' => $processed, 'links' => $checked, 'broken' => $brokenCount,
            ], false);
            return self::SUCCESS;
        }

        return self::FAILURE;
    }

    /**
     * مسیرهای ثابتِ ثبت‌شده در روتر — برای تشخیصِ سریع بی‌درخواستِ HTTP.
     *
     * ⚠️ static public است چون `links:site` (خزندهٔ هفتگیِ کلِ سایت — ممیزی ۳)
     * دقیقاً همین منطق را لازم دارد و نسخهٔ دوم یعنی روزی یکی‌شان کهنه شود.
     */
    public static function knownPaths(): array
    {
        $paths = [];

        foreach (Route::getRoutes() as $route) {
            if (in_array('GET', $route->methods(), true) && ! str_contains($route->uri(), '{')) {
                $paths['/'.trim($route->uri(), '/')] = true;
            }
        }

        return $paths;
    }

    /**
     * ⚠️ مسیرِ پارامتردار (مثلِ `/blog/{slug}`) در فهرستِ بالا نیست، پس برای
     * آن‌ها واقعاً درخواست زده می‌شود. بی‌این، هر لینکِ پست‌به‌پست «شکسته»
     * گزارش می‌شد — همان مثبتِ کاذبی که این فرمان قرار است نسازد.
     */
    public static function resolves(string $path, array $known): bool
    {
        $decoded = rawurldecode($path);
        if (! str_starts_with($decoded, '/') || str_starts_with($decoded, '//')
            || preg_match('/[\x00-\x1f\x7f]/', $decoded) || str_contains($decoded, '\\')
            || preg_match('~(?:^|/)\.{1,2}(?:/|$)~', $decoded)) {
            return false;
        }

        if (isset($known[rtrim($path, '/') ?: '/'])) {
            return true;
        }

        // Apache serves public assets without entering Laravel. Sending a real
        // favicon, stylesheet or font through the HTTP kernel creates a false
        // 404. Resolve only regular files inside the configured public root;
        // an outside symlink or a traversal is not proof of a public asset.
        // cPanel can serve a separate public_html copy. This audit-only setting
        // names that authoritative directory without changing Laravel's global
        // public path. A bad override must never fall back to an unserved copy.
        try {
            $configuredRoot = trim((string) Setting::get('link_audit_public_root', ''));
            $root = $configuredRoot === '' ? public_path() : $configuredRoot;
            if (preg_match('/[\x00-\x1f\x7f]/', $root)
                || (! str_starts_with($root, '/') && ! preg_match('~^[a-z]:[\\\\/]~i', $root))) {
                return false;
            }
            $publicRoot = realpath($root);
            if ($publicRoot === false || ! is_dir($publicRoot) || ! is_readable($publicRoot)) {
                return false;
            }
            $publicFile = realpath(rtrim($publicRoot, '\\/').DIRECTORY_SEPARATOR.ltrim($decoded, '/'));
        } catch (\Throwable) {
            return false;
        }
        if ($publicFile !== false) {
            if ($publicFile !== $publicRoot
                && ! str_starts_with($publicFile, rtrim($publicRoot, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR)) {
                return false;
            }
            $extension = strtolower(pathinfo($decoded, PATHINFO_EXTENSION));
            if (! preg_match('~(?:^|/)\.~', $decoded)
                && in_array($extension, self::STATIC_ASSET_EXTENSIONS, true)
                && is_file($publicFile) && is_readable($publicFile)) {
                return true;
            }
        }

        try {
            $request = \Illuminate\Http\Request::create(rtrim((string) config('app.url'), '/').$path, 'GET');
            $response = app(\Illuminate\Contracts\Http\Kernel::class)->handle($request);

            return $response->getStatusCode() < 400;
        } catch (\Throwable) {
            return false;
        }
    }

    public static function internalPath(string $href): ?string
    {
        $href = trim(html_entity_decode($href, ENT_QUOTES | ENT_HTML5, 'UTF-8'));

        if ($href === '' || str_starts_with($href, '#')
            || preg_match('~^(mailto:|tel:|javascript:|data:)~i', $href)) {
            return null;
        }

        if (str_starts_with($href, '//')) {
            $href = 'https:'.$href;
        }

        if (preg_match('~^https?://~i', $href)) {
            $host = parse_url($href, PHP_URL_HOST);
            $siteHost = parse_url((string) config('app.url'), PHP_URL_HOST);
            if (! is_string($host) || ! is_string($siteHost)
                || strcasecmp($host, $siteHost) !== 0) {
                return null;                    // بیرونی — قضاوتش کارِ این فرمان نیست
            }
            $href = (string) parse_url($href, PHP_URL_PATH);

            /*
            | «https://servernet.cloud» بدونِ مسیر یعنی صفحهٔ اصلی — PHP_URL_PATH
            | برایش null می‌دهد و بی‌این خط، خودِ home از sitemap «هیچ» شمرده
            | می‌شد و هر لینک به «/» یک RG-SITEMAP-04ِ قلابی می‌ساخت (اولین
            | اجرای کاملِ دروازه، از صفحهٔ /badge).
            */
            if ($href === '') {
                $href = '/';
            }
        }

        $href = (string) strtok($href, '#');
        $href = (string) strtok($href, '?');

        return str_starts_with($href, '/') ? (rtrim($href, '/') ?: '/') : null;
    }
}
