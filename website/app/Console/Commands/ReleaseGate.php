<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Support\ErrorTracker;
use App\Support\HtmlSeoInspector;
use App\Support\RobotsPolicy;
use App\Support\SitemapUrlPolicy;
use Illuminate\Console\Command;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Symfony\Component\Process\Process;

/**
 * دروازهٔ انتشار — ممیزی ۶ (QA + مشاور): «هیچ صفحه‌ای منتشر نشود مگر: در
 * sitemap، بارِ دومِ ناشناس HIT، حداقل یک لینکِ ورودی، اسکیمای نوعِ صفحه.
 * چهار شرطِ دودویی، مسدودکننده نه گزارش‌دهنده.»
 *
 * ═══ چرا لازم شد ═══
 *
 * ۲۲۳ صفحه منتشر شد بدونِ اینکه کسی هدرِ کش یا عضویت در sitemap را چک کند.
 * معیارِ پذیرشِ دورِ پنجم نوشته شده بود ولی به هیچ گیتِ اجرایی وصل نبود —
 * «شکستِ فرایندِ انتشار است، نه شکستِ کد».
 *
 * ═══ چه چیزی را می‌سنجد (همان کدهای RG ممیزی) ═══
 *
 *   RG-SITEMAP-03  هر URLِ sitemap ← ۲۰۰ (در رندرِ درون‌پروسه‌ای)
 *   RG-SITEMAP-04  هر صفحهٔ عمومیِ ایندکس‌پذیرِ کشف‌شده از لینک‌ها در sitemap هست
 *   RG-CACHE-01    بارِ دومِ بی‌کوکی روی نمونهٔ هر بخش ← X-Cache: HIT
 *   RG-SCHEMA-05   صفحاتِ پرچم‌دارِ /order دارای Product + AggregateOffer
 *   RG-GONE-10     /panel-preview و /share/url ← ۴۱۰
 *   RG-SEC-09      شش هدرِ امنیتی روی صفحهٔ اصلی
 *   RG-LINK-06     لینکِ شکسته ← links:site (فرمانِ جدا، همان شب)
 *
 * ═══ افزوده‌های ممیزی ۷ («مجموعهٔ دیروز کور بود — هیچ‌کدام محتوا را باز نمی‌کرد») ═══
 *
 *   RG-DUP-PATH-11  هیچ URLِ sitemap با الگوی کدِ کشورِ دوبل /([a-z]{2})-\1-
 *   RG-META-UNIQ-13 عنوانِ تکراری در همان زبان ← صفر (مسدودکننده)
 *   RG-ALT-14       imgِ بدونِ صفتِ alt: صفحه >۵۰٪ یا سایت‌واید >۲۵٪ ← قرمز
 *   RG-H1-15        دقیقاً یک <h1> در هر صفحهٔ HTML
 *   RG-BUDGET       سقفِ صفحهٔ هر بخش از config/seo.php (page_budget)
 *
 * درون‌پروسه‌ای است (بدونِ HTTP، بدونِ نویزِ Cloudflare) — همان دلیلِ links:site.
 *
 *     php artisan site:gate            ← کامل
 *     php artisan site:gate --limit=40 ← سریع (CI)
 */
class ReleaseGate extends Command
{
    protected $signature = 'site:gate {--limit=0 : سقفِ صفحه‌های رندرشدهٔ sitemap، ۰ یعنی همه} {--render-batch : Internal pipe for isolated rendering} {--scheduled : ثبت نتیجهٔ اجرای کامل زمان‌بندی‌شده}';

    protected $description = 'دروازهٔ انتشار: sitemap، کش، اسکیما، ۴۱۰ها، هدرهای امنیتی — هر بند مسدودکننده';

    /** بخش‌هایی که نمونه‌شان باید HIT شود (یک مسیر از هر بخش) */
    private const CACHE_SAMPLES = [
        '/', '/hosting/wordpress', '/vps/iran', '/cloud', '/blog', '/sla', '/about',
        // ⚠️ /lookup و /tools/* عمداً نیستند — HTMLشان به IPِ بازدیدکننده وابسته است و در denylist‌اند
        '/parts', '/urmia', '/webtools', '/docs', '/speed', '/aup', '/official-channels',
    ];

    private const SECURITY_HEADERS = [
        'Strict-Transport-Security', 'Content-Security-Policy', 'X-Frame-Options',
        'X-Content-Type-Options', 'Referrer-Policy', 'Permissions-Policy',
    ];

    /** The approved public catalogue includes editorial topics and its planner. */
    public static function partsPageBudget(): int
    {
        return 2 + count((array) config('hardware_topics', []))
            + count(\App\Models\ServerPart::CATEGORIES)
            + (\Illuminate\Support\Facades\Schema::hasTable('server_parts')
                ? \App\Models\ServerPart::active()->count()
                : 0);
    }

    private const BATCH_SIZE = 32;
    private int $workerPeak = 0;
    private ?int $deadline = null;
    private int $pagesChecked = 0;
    private int $pagesTotal = 0;

    public function handle(): int
    {
        $scheduled = (bool) $this->option('scheduled');
        if ($this->option('render-batch')) {
            // A renderer cannot publish receipts, even with conflicting CLI options.
            if ($scheduled || (int) $this->option('limit') !== 0) {
                return self::FAILURE;
            }

            return $this->renderBatch();
        }
        $this->workerPeak = 0;
        if ($scheduled && (int) $this->option('limit') !== 0) {
            $this->error('Only a full, scheduled gate may publish a maintenance receipt.');
            return self::FAILURE;
        }
        $monitor = app(\App\Services\MaintenanceReceipt::class);
        $run = $scheduled ? $monitor->start('site_gate') : null;
        if ($scheduled && $run === null) {
            $this->error('Scheduled audit already running or unable to claim its receipt.');
            return self::FAILURE;
        }
        $this->pagesChecked = $this->pagesTotal = 0;
        // PHP cannot execute finally after a fatal allocation failure. Reserve a
        // little space to finalize an interrupted parent (e.g. in sitemap generation).
        // MaintenanceReceipt ignores already-finished or superseded run IDs.
        $reserve = null;
        if ($run !== null) {
            $reserve = str_repeat(' ', 1024 * 1024);
            register_shutdown_function(static function () use ($monitor, $run, &$reserve) {
                if ($reserve !== null) {
                    $reserve = null;
                    $monitor->finish('site_gate', $run, false);
                }
            });
        }

        // The parent owns global checks. Each short-lived renderer has its own limit.
        // Keep its memory allowance bounded and local to this command; never
        // change the PHP-FPM or scheduler-wide setting. Respect a larger budget
        // deliberately supplied by the operator for an isolated invocation.
        $originalLimit = (string) ini_get('memory_limit');
        $originalBytes = ini_parse_quantity($originalLimit);
        $raised = $originalBytes >= 0 && $originalBytes < 384 * 1024 * 1024
            && ini_set('memory_limit', '384M') !== false;

        $originalCache = config('pagecache.enabled', true);
        $status = self::FAILURE;
        try {
            if ($scheduled) {
                $minutes = max(1, (int) config('operations_health.jobs.site_gate.run_limit', 120));
                $this->deadline = hrtime(true) + $minutes * 60_000_000_000;
                $this->awaitCapacity();
            }
            // Audit fresh HTML without filling the disk with every public URL.
            // The small explicit cache contract check below enables it briefly.
            config(['pagecache.enabled' => false]);
            return $status = $this->audit();
        } finally {
            $this->deadline = null;
            config(['pagecache.enabled' => $originalCache]);
            $peak = max(memory_get_peak_usage(true), $this->workerPeak);
            $monitor->finish('site_gate', $run, $status === self::SUCCESS, [
                'peak_memory_bytes' => $peak,
                'count' => $this->pagesChecked, 'total' => $this->pagesTotal,
            ]);
            $reserve = null;
            $this->line(sprintf('site:gate peak memory: %.1f MiB; limit: %s',
                $peak / (1024 * 1024), ini_get('memory_limit')));
            // Artisan may be called in-process (e.g. tests). Restore the old
            // allowance only when PHP can safely accept it at this point.
            if ($raised && memory_get_usage(true) < $originalBytes) {
                ini_set('memory_limit', $originalLimit);
            }
        }
    }

    /** Wait between batches without holding an HTTP worker or skipping pages. */
    private function awaitCapacity(): void
    {
        if ($this->deadline === null) return;
        $maxLoad = (float) config('operations_health.jobs.site_gate.max_load', 0);
        $minMiB = (int) config('operations_health.jobs.site_gate.min_available_mib', 0);
        while (hrtime(true) < $this->deadline) {
            $load = $maxLoad > 0 && function_exists('sys_getloadavg') ? sys_getloadavg() : false;
            $info = $minMiB > 0 ? (string) @file_get_contents('/proc/meminfo') : '';
            $busy = $load && $load[0] >= $maxLoad;
            $lowMemory = preg_match('/^MemAvailable:\s+(\d+)\s+kB/m', $info, $m) && (int) $m[1] < $minMiB * 1024;
            if (! $busy && ! $lowMemory) return;
            sleep(5);
        }
        throw new \RuntimeException('Scheduled audit exceeded its time budget. Coverage is incomplete.');
    }

    private function audit(): int
    {
        $fails = [];

        try {
            $expectedRobots = RobotsPolicy::render((array) config('seo.crawler_policy', []));
        } catch (\InvalidArgumentException $exception) {
            $expectedRobots = null;
            $fails[] = 'RG-ROBOTS-20   config نامعتبر: '.$exception->getMessage();
        }

        if ($expectedRobots !== null && (string) @file_get_contents(public_path('robots.txt')) !== $expectedRobots) {
            $fails[] = 'RG-ROBOTS-20   robots.txt با config/seo.php همگام نیست — php artisan seo:robots';
        }

        $get = $this->renderer();

        // ── sitemap → فهرستِ مسیرها ─────────────────────────────────────
        $sm = $get('/sitemap.xml');

        if ($sm->getStatusCode() !== 200) {
            $this->error('sitemap.xml رندر نشد');

            return self::FAILURE;
        }

        preg_match_all('~<loc>([^<]+)</loc>~', (string) $sm->getContent(), $m);

        $inSitemap = [];

        foreach ($m[1] as $loc) {
            $decoded = html_entity_decode($loc, ENT_XML1);

            if (! SitemapUrlPolicy::hasCanonicalOrigin($decoded, (string) config('app.url'))) {
                $fails[] = "RG-SITEMAP-03  {$decoded} ← مبدأ canonical/HTTPS نادرست";

                continue;
            }

            $p = parse_url($decoded, PHP_URL_PATH) ?: '/';
            $query = parse_url($decoded, PHP_URL_QUERY);

            if (! SitemapUrlPolicy::allowsQuery($p, is_string($query) ? $query : null)) {
                $fails[] = "RG-SITEMAP-21  {$decoded} ← query خارج از allowlist نقشهٔ سایت";
            }

            if (is_string($query) && $query !== '') {
                $p .= '?'.$query;
            }

            $inSitemap[$p] = true;
        }
        unset($sm, $m);

        if ($inSitemap === []) {
            $this->error('RG-SITEMAP-03  هیچ نشانی معتبری در نقشهٔ سایت پیدا نشد.');

            return self::FAILURE;
        }

        $pages = array_keys($inSitemap);
        $limit = (int) $this->option('limit');

        if ($limit > 0) {
            $pages = array_slice($pages, 0, $limit);
        }

        $this->pagesTotal = count($pages);
        $this->info('صفحاتِ sitemap برای رندر: '.$this->pagesTotal);

        /*
        | RG-DUP-PATH-11 (ممیزی ۷): هیچ URLِ sitemap با الگوی «کدِ کشورِ دوبل»
        | — ۲۲ صفحهٔ /cloud/de-de-… شش دور نامرئی ماندند چون هیچ تستی
        | «آنچه اعلام می‌شود» را با الگو نمی‌سنجید. مسدودکننده، آستانه: صفر.
        */
        foreach (array_keys($inSitemap) as $p) {
            if (preg_match('~/([a-z]{2})-\1-~', $p) === 1) {
                $fails[] = "RG-DUP-PATH-11 {$p} — کدِ کشورِ دوبل در sitemap";
            }
        }

        /*
        | RG-BUDGET (ممیزی ۷ — «قاعدهٔ سقفِ صفحه»): شمارِ صفحاتِ فارسیِ هر بخش
        | از سقفِ config/seo.php بالا نرود. «بدونِ assert، قاعده فقط یک آرزوست.»
        | سقف را فقط با ویرایشِ آگاهانهٔ همان config می‌شود بالا برد.
        */
        foreach ((array) config('seo.page_budget', []) as $prefix => $cap) {
            if ($prefix === '/parts' && $cap === 'catalog') {
                // The approved active catalog is allowed to grow; any extra page still fails.
                $cap = self::partsPageBudget();
            }

            $n = count(array_filter(
                array_keys($inSitemap),
                fn ($p) => $p === $prefix || str_starts_with($p, rtrim($prefix, '/').'/')
            ));

            if ($n > (int) $cap) {
                $fails[] = "RG-BUDGET      {$prefix} ← {$n} صفحه (سقف: {$cap}) — انتشارِ تازه بدونِ تصمیمِ آگاهانه";
            }
        }

        // ── RG-SITEMAP-03 + کشفِ لینک‌ها برای RG-SITEMAP-04 ────────────
        // + جمع‌آوریِ عنوان/H1/alt برای سنجه‌های ممیزی ۷ در همان یک رندر
        $discovered = [];
        $titles = [];          // locale-prefix ⇒ title ⇒ [paths]
        $imgTotal = 0;
        $imgNoAlt = 0;

        foreach ($this->batches('pages', $pages, $get) as $result) {
            array_push($fails, ...$result['fails']);
            $imgTotal += $result['imgTotal'];
            $imgNoAlt += $result['imgNoAlt'];
            foreach ($result['titles'] as $locale => $byTitle) {
                foreach ($byTitle as $title => $paths) {
                    $titles[$locale][$title] = array_merge($titles[$locale][$title] ?? [], $paths);
                }
            }
            // Preserve first inbound source and use the full sitemap, never a batch subset.
            $discovered += array_diff_key($result['discovered'], $inSitemap);
        }

        return $this->finalChecks($get, $titles, $imgTotal, $imgNoAlt, $discovered, $fails);
    }

    private function inspect(string $mode, array $paths, callable $get): array
    {
        if ($mode === 'links') {
            $indexable = [];
            foreach ($paths as $p) {
                try {
                    $r = $get($p);
                } catch (\Throwable) {
                    continue;
                }

                if ($r->getStatusCode() !== 200 || ! str_contains((string) $r->headers->get('Content-Type'), 'text/html')) {
                    continue;
                }

                if (stripos((string) $r->getContent(), 'name="robots" content="noindex') !== false) {
                    continue;
                }

                $indexable[] = $p;
            }

            return compact('indexable');
        }

        $fails = $discovered = $titles = [];
        $imgTotal = $imgNoAlt = 0;
        foreach ($paths as $path) {
            try {
                $r = $get($path);
            } catch (\Throwable $e) {
                $fails[] = "RG-SITEMAP-03  {$path} ← ".get_class($e);

                continue;
            }

            if ($r->getStatusCode() !== 200) {
                $fails[] = "RG-SITEMAP-03  {$path} ← ".$r->getStatusCode();

                continue;
            }

            $html = (string) $r->getContent();

            // سنجه‌های کیفیت فقط برای HTML — llms.txt و فیدها عنوان/H1 ندارند
            if (! str_contains((string) $r->headers->get('Content-Type', ''), 'text/html')) {
                continue;
            }

            // URLهای sitemap باید indexable و self-canonical باشند. این‌جا
            // query را نگه می‌داریم؛ حذفش categoryهای واقعی بلاگ را از گیت
            // پنهان می‌کرد و فقط `/blog` را می‌سنجید.
            preg_match('~<link\s+rel="canonical"\s+href="([^"]+)"~i', $html, $canonicalMatch);
            $canonical = html_entity_decode($canonicalMatch[1] ?? '', ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $expectedCanonical = rtrim((string) config('app.url'), '/').($path === '/' ? '' : $path);

            if (str_contains($html, '<meta name="robots" content="noindex')) {
                $fails[] = "RG-INDEX-16    {$path} ← URLِ sitemap دارای noindex است";
            }

            if ($canonical === '' || ! filter_var($canonical, FILTER_VALIDATE_URL)) {
                $fails[] = "RG-CANON-17    {$path} ← canonical مطلق و معتبر ندارد";
            } elseif ($canonical !== $expectedCanonical) {
                $fails[] = "RG-CANON-17    {$path} ← canonical به {$canonical} اشاره می‌کند";
            }

            $locale = \App\Support\InternationalMarket::localeFromPath($path);
            preg_match('~<link\s+rel="alternate"\s+hreflang="'.preg_quote($locale, '~').'"\s+href="([^"]+)"~i', $html, $selfAlternateMatch);
            $selfAlternate = html_entity_decode($selfAlternateMatch[1] ?? '', ENT_QUOTES | ENT_HTML5, 'UTF-8');

            if ($selfAlternate !== $canonical) {
                $fails[] = "RG-HREFLANG-18 {$path} ← hreflangِ self با canonical یکی نیست";
            }

            preg_match_all('~<script\s+type="application/ld\+json"[^>]*>(.*?)</script>~is', $html, $jsonLdScripts);
            foreach ($jsonLdScripts[1] as $index => $jsonLd) {
                json_decode($jsonLd, true);
                if (json_last_error() !== JSON_ERROR_NONE) {
                    $fails[] = "RG-SCHEMA-19   {$path} ← JSON-LD شمارهٔ ".($index + 1).' نامعتبر است';
                }
            }

            /*
            | RG-META-UNIQ-13: عنوانِ تکراری در همان زبان = مسدودکننده. «۴۶
            | صفحه با عنوانِ تکراری یعنی گوگل نمی‌تواند تشخیص دهد کدام صفحه
            | برای کدام کوئری است — خودِ سایت هم نتوانسته تفاوت را بیان کند.»
            */
            if (preg_match('~<title>(.*?)</title>~su', $html, $tm) === 1) {
                $titles[$locale][trim($tm[1])][] = $path;
            }

            // RG-H1-15: دقیقاً یک H1 (۷ صفحهٔ چند-H1 در ممیزی ۷ — P2 ولی ارزان)
            $h1 = preg_match_all('~<h1[\s>]~i', $html);

            if ($h1 !== 1) {
                $fails[] = "RG-H1-15       {$path} ← {$h1} تا <h1> (باید ۱ باشد)";
            }

            // RG-ALT-14: شمارشِ imgِ بدونِ صفتِ alt — آستانه‌های خودِ ممیزی
            $imageCounts = HtmlSeoInspector::imageAltCounts($html);
            $pageTotal = $imageCounts['total'];
            $pageNoAlt = $imageCounts['without_alt'];
            $imgTotal += $pageTotal;
            $imgNoAlt += $pageNoAlt;

            if ($pageTotal > 0 && $pageNoAlt / $pageTotal > 0.5) {
                $fails[] = "RG-ALT-14      {$path} ← {$pageNoAlt} از {$pageTotal} تصویر بدونِ صفتِ alt (حدِ صفحه: ۵۰٪)";
            }

            preg_match_all('~href=["\']([^"\']+)["\']~i', $html, $hm);

            foreach (array_unique($hm[1]) as $href) {
                $p = CheckContentLinks::internalPath($href);

                if ($p !== null && ! isset($discovered[$p])) {
                    $discovered[$p] = $path;
                }
            }
        }

        return compact('fails', 'discovered', 'titles', 'imgTotal', 'imgNoAlt');
    }

    private function finalChecks(callable $get, array $titles, int $imgTotal, int $imgNoAlt, array $discovered, array $fails): int
    {
        foreach ($titles as $bucket => $byTitle) {
            foreach ($byTitle as $title => $paths) {
                if (count($paths) > 1) {
                    $fails[] = 'RG-META-UNIQ-13 ['.$bucket.'] «'.mb_substr($title, 0, 60).'» × '.count($paths).': '.implode(' · ', array_slice($paths, 0, 4));
                }
            }
        }

        if ($imgTotal > 0 && $imgNoAlt / $imgTotal > 0.25) {
            $fails[] = "RG-ALT-14      سایت‌واید: {$imgNoAlt} از {$imgTotal} تصویر بدونِ صفتِ alt (حدِ کل: ۲۵٪)";
        }

        /*
        | RG-SITEMAP-04: صفحهٔ عمومیِ ایندکس‌پذیر که از لینک‌ها کشف شده ولی در
        | sitemap نیست — همان «۶۴ صفحهٔ /order خارج از sitemap». مستثنا: مسیرهای
        | خصوصی/تعاملی، و صفحه‌هایی که خودشان noindex اعلام می‌کنند.
        */
        $skip = '~^/(?:(?:fa|en|tr|ru|az|fr|ar)/)?(?:(?:account|admin|api|login|register|password|logout|system|report|share|sharing|panel-preview|parts/compare|lookup|tools|webtools|docs/search|sb|payment)(?:/|$)|blog\?)~';

        $paths = array_values(array_filter(array_keys($discovered), fn ($p) => ! preg_match($skip, $p)));
        foreach ($this->batches('links', $paths, $get) as $result) {
            foreach ($result['indexable'] as $p) {
                $source = $discovered[$p];
                $fails[] = "RG-SITEMAP-04  {$p} (از {$source}) در sitemap نیست";
            }
        }

        // ── RG-CACHE-01: بارِ دوم HIT ───────────────────────────────────
        $this->awaitCapacity();
        config(['pagecache.enabled' => true]);
        try {
            foreach (self::CACHE_SAMPLES as $path) {
                $first = $get($path);

                if ($first->getStatusCode() !== 200) {
                    continue;   // بخشِ ناموجود روی این نصب، شکستِ کش نیست
                }

                $second = $get($path);
                $state = (string) $second->headers->get('X-Cache', 'none');

                if ($state !== 'HIT') {
                    $fails[] = "RG-CACHE-01    {$path} ← بارِ دوم {$state}";
                }
            }
        } finally {
            config(['pagecache.enabled' => false]);
        }

        // ── RG-SCHEMA-05: صفحاتِ پرچم‌دارِ سفارش ───────────────────────
        foreach (Product::flagshipSlugs() as $sku) {
            $r = $get('/order/'.$sku);
            $html = (string) $r->getContent();

            if ($r->getStatusCode() !== 200 || ! str_contains($html, '"AggregateOffer"') || ! str_contains($html, '"Product"')) {
                $fails[] = "RG-SCHEMA-05   /order/{$sku} بدونِ Product/AggregateOffer";
            }
        }

        // ── RG-GONE-10 ──────────────────────────────────────────────────
        foreach (['/panel-preview', '/share/url', '/sharing/share-offsite'] as $p) {
            $code = $get($p)->getStatusCode();

            if ($code !== 410) {
                $fails[] = "RG-GONE-10     {$p} ← {$code} (باید ۴۱۰ باشد)";
            }
        }

        // ── RG-SEC-09 ───────────────────────────────────────────────────
        $home = $get('/');

        foreach (self::SECURITY_HEADERS as $h) {
            if (! $home->headers->has($h)) {
                $fails[] = "RG-SEC-09      هدرِ {$h} نیست";
            }
        }

        if (str_contains((string) $home->headers->get('Referrer-Policy'), 'unsafe-url')) {
            $fails[] = 'RG-SEC-09      Referrer-Policy نباید unsafe-url باشد';
        }

        // ── نتیجه ───────────────────────────────────────────────────────
        if ($fails === []) {
            $this->info('✅ دروازهٔ انتشار: همهٔ بندها سبز');

            return self::SUCCESS;
        }

        $this->newLine();
        $this->error('🔴 دروازهٔ انتشار بسته — '.count($fails).' بند:');

        foreach ($fails as $f) {
            $this->line('  '.$f);
        }

        ErrorTracker::noteOnce('site', 'دروازهٔ انتشار '.count($fails).' بندِ قرمز دارد — php artisan site:gate', 21600, [
            'rules' => array_count_values(array_map(static fn ($failure) => explode(' ', $failure, 2)[0], $fails)),
            'first' => array_slice($fails, 0, 10),
        ]);

        return self::FAILURE;
    }

    private function renderer(): callable
    {
        $kernel = app(Kernel::class);
        return function (string $path) use ($kernel) {
            // بی‌کوکی، بی‌کوئری — همان «بازدیدکنندهٔ ناشناس»ِ ممیزی
            // URLِ مطلق با میزبانِ واقعی (شورا/QA): با مسیرِ نسبی میزبان «localhost» می‌شد و
            // HSTS/ریدایرکتِ www و canonical روی هر صفحه قرمزِ دروغین می‌دادند
            return $kernel->handle(Request::create(rtrim((string) config('app.url'), '/').$path, 'GET', [], [], [], ['HTTP_USER_AGENT' => 'SN-ReleaseGate']));
        };
    }

    /**
     * Only the parent owns the run ID and can publish a completed receipt.
     * A worker OOM, timeout or incomplete response fails the whole audit.
     * No HTML, cookies or headers cross the private pipe.
     */
    private function batches(string $mode, array $paths, callable $get): \Generator
    {
        // A single small set fits one batch and keeps any caller-provided kernel.
        // Do not pay for a second application boot when there is nothing to recycle.
        if (count($paths) <= self::BATCH_SIZE
            || (! $this->option('scheduled') && (int) $this->option('limit') > 0)) {
            $this->awaitCapacity();
            $result = $this->inspect($mode, $paths, $get);
            if ($mode === 'pages') $this->pagesChecked += count($paths);
            yield $result;
            return;
        }

        foreach (array_chunk($paths, self::BATCH_SIZE) as $batch) {
            $this->awaitCapacity();
            $input = json_encode([$mode, $batch], JSON_THROW_ON_ERROR);
            $args = [PHP_BINARY, '-d', 'memory_limit=384M', base_path('artisan'),
                'site:gate', '--render-batch', '--no-ansi', '--no-interaction'];
            // A staging run with an explicit Laravel environment must use the same one for every worker.
            if ($this->getDefinition()->hasOption('env') && is_string($env = $this->option('env')) && $env !== '') {
                $args[] = '--env='.$env;
            }
            $timeout = $this->deadline === null ? 300 : max(1, min(300, ($this->deadline - hrtime(true)) / 1e9));
            $child = new Process($args, base_path(), null, $input, $timeout);
            if ($child->run() !== 0) {
                throw new \RuntimeException('Release gate renderer failed for '.$mode.' (exit '.$child->getExitCode().').');
            }
            $report = json_decode($child->getOutput(), true, 64, JSON_THROW_ON_ERROR);
            if (($report['request'] ?? null) !== hash('sha256', $input)
                || ($report['count'] ?? null) !== count($batch)
                || ! is_int($report['peak'] ?? null)
                || ! is_array($report['result'] ?? null)
                || ! $this->validBatch($mode, $report['result'])) {
                throw new \RuntimeException('Incomplete release gate renderer response.');
            }
            $this->workerPeak = max($this->workerPeak, $report['peak']);
            if ($mode === 'pages') $this->pagesChecked += count($batch);
            yield $report['result'];
        }
    }

    private function validBatch(string $mode, array $data): bool
    {
        if ($mode === 'links') {
            return is_array($data['indexable'] ?? null);
        }

        return is_array($data['fails'] ?? null) && is_array($data['titles'] ?? null)
            && is_array($data['discovered'] ?? null) && is_int($data['imgTotal'] ?? null)
            && is_int($data['imgNoAlt'] ?? null);
    }

    private function renderBatch(): int
    {
        $input = stream_get_contents(STDIN, 1024 * 1024);
        [$mode, $paths] = json_decode($input, true, 8, JSON_THROW_ON_ERROR);
        if (! in_array($mode, ['pages', 'links'], true) || ! is_array($paths)
            || ! array_is_list($paths) || ! $paths || count($paths) > self::BATCH_SIZE) {
            return self::FAILURE;
        }
        foreach ($paths as $path) {
            if (! is_string($path) || ! str_starts_with($path, '/') || str_starts_with($path, '//')) {
                return self::FAILURE;
            }
        }

        // This is a disposable renderer. Never change the scheduler or web worker priority.
        if (function_exists('proc_nice')) @proc_nice(15);
        config(['pagecache.enabled' => false]);
        $result = $this->inspect($mode, $paths, $this->renderer());
        // Raw JSON must never pass through Symfony's console markup formatter.
        fwrite(STDOUT, json_encode(['request' => hash('sha256', $input), 'count' => count($paths),
            'peak' => memory_get_peak_usage(true), 'result' => $result], JSON_THROW_ON_ERROR));

        return self::SUCCESS;
    }
}
