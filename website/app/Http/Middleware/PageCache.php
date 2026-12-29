<?php

namespace App\Http\Middleware;

use App\Services\DiskPressure;
use App\Support\InternationalMarket;
use Closure;
use Illuminate\Cache\FileStore;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

/**
 * کشِ کاملِ صفحه برای مهمان — قلمِ «سه دور دست‌نخورده»ی ممیزی که در دورِ ۳
 * ساخته شد و دورِ ۴ راستی‌آزمایی‌اش کرد (HIT در ۱۶۰–۱۹۵ms).
 *
 * ═══ قرارداد ═══
 *
 *   · فقط GET، فقط روت‌های config/pagecache.php، بی‌رشتهٔ کوئری و بی‌احراز
 *     هویت؛ نشست مهمان فقط با داده‌های پایهٔ Laravel مجاز است. فقط 200ِ HTML.
 *   · هدرِ `X-Cache: HIT|MISS|BYPASS|STALE` — همیشه، تا با یک curl سنجیدنی باشد.
 *   · توکنِ CSRF در لحظهٔ HIT با توکنِ نشستِ جاری تعویض می‌شود (دلیل کامل
 *     پایین، بالای handle).
 *
 * ═══ آنچه ممیزی ۴ اضافه کرد ═══
 *
 * ۱) **ابطال (purge)** — CTO: «کش بدونِ ابطال بدهی است، نه دارایی: بعد از
 *    تغییرِ قیمت، HIT تا پایانِ TTL قیمتِ قدیمی را نشان می‌دهد.» راه‌حل،
 *    شمارهٔ نسل است: کلیدِ هر صفحه شاملِ `gen` است و `PageCache::purge()`
 *    فقط nesl را جلو می‌برد — O(1)، بدونِ نیاز به فهرستِ کلیدها، روی هر
 *    storeی. مدل‌های قیمت/محتوا در AppServiceProvider با saved/deleted
 *    purge می‌زنند؛ کهنگیِ قیمت حالا «تا اولین ذخیره» است نه «تا پایان TTL».
 *
 * ۲) **stale-while-error** — همتای `proxy_cache_use_stale error` در نسخهٔ
 *    nginxِ پیشنهادیِ CTO: نسخهٔ منقضی تا `hard_ttl` نگه داشته می‌شود و اگر
 *    رندرِ تازه ۵xx شد، همان نسخهٔ سالمِ قبلی با `X-Cache: STALE` سرو می‌شود.
 *    مهمانِ ناشناس به‌جای صفحهٔ خطا، صفحهٔ چند‌دقیقه‌پیش را می‌بیند؛ خطای
 *    واقعی همچنان در ردیاب ثبت می‌شود چون رندر واقعاً اجرا شده.
 *    ⚠️ فقط ۵xx — ۴۰۴ عمداً stale نمی‌گیرد: پستِ حذف‌شده باید ۴۰۴ بماند.
 *
 * ═══ برای QA (ریسکِ «کش رگرسیون را پنهان می‌کند») ═══
 *
 * هر تستِ دستی/خودکارِ رندر تازهٔ سایت باید رشتهٔ کوئری داشته باشد (?qa=1 ⇒
 * BYPASS). کوکیِ مهمان به‌تنهایی دیگر کش را دور نمی‌زند؛ برگشتِ موقتِ آن رفتار
 * با PAGE_CACHE_GUEST_SESSIONS=false ممکن است. تستِ بی‌کوئری ممکن است نسخهٔ
 * سالمِ کهنه را ببیند و بیلدِ خراب را پاس کند. (CLAUDE.md §۱۳)
 */
class PageCache
{
    /** کلیدِ شمارهٔ نسل — bump یعنی ابطالِ آنیِ همهٔ صفحه‌های کش‌شده. */
    private const GEN_KEY = 'page:gen';

    /** Marks the background request that renders a page again. */
    private const REFRESH = 'page-cache-refresh';

    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->eligible($request)) {
            return $this->tag($next($request), 'BYPASS');
        }

        $store = Cache::store();

        /*
        | شورای مدیران (زیرساخت): با CACHE_STORE=database، قطعیِ DB پیش از $next
        | همین‌جا می‌ترکید و «stale» فقط خطای اپ را می‌پوشاند. کش که در دسترس نبود،
        | مثلِ BYPASS رفتار می‌کنیم — کشِ مرده هرگز نباید صفحه را بکشد.
        */
        try {
            $gen = (int) $store->get(self::GEN_KEY, 0);
            // The front-controller base is part of URL identity. Symfony
            // strips /index.php from path(); sharing that key with /parts/...
            // lets an alias response replace the clean page's canonical HTML.
            $key = 'page:g'.$gen.':'.sha1($request->getHost().'|'.$request->getBaseUrl().'|'.$request->path().$this->publicationScope($request));
            $hit = $store->get($key);
        } catch (\Throwable) {
            return $this->tag($next($request), 'BYPASS');
        }

        $hit = $this->decodeCopy($hit);
        $hasCopy = $hit !== null;

        $freshUntil = (int) ($hit['fresh_until'] ?? 0);
        if ($hasCopy && $freshUntil >= time()) {
            return $this->tag($this->serve($hit, $request), 'HIT');
        }

        /*
        | Stale-while-revalidate: a copy that expired moments ago is answered at
        | once and rendered again after this response has left, so nobody waits
        | for the render. A price or content change still clears every copy at
        | once (purge), and only one request refreshes a page at a time.
        */
        if ($hasCopy && ! $request->attributes->get(self::REFRESH)
            && $freshUntil + (int) config('pagecache.stale_ttl', 0) >= time()
            && $this->canFinishEarly()) {
            $this->refreshAfterResponse($request, $key);

            return $this->tag($this->serve($hit, $request), 'STALE');
        }

        // MISS یا کهنه — رندرِ تازه؛ اگر ۵xx شد و نسخهٔ سالمِ قبلی داریم، همان.
        try {
            $response = $next($request);
        } catch (\Throwable $e) {
            if ($hasCopy && $this->publicSession($request)) {
                report($e);

                return $this->tag($this->serve($hit, $request), 'STALE');
            }

            throw $e;
        }

        if ($response->getStatusCode() >= 500 && $hasCopy && $this->publicSession($request)) {
            return $this->tag($this->serve($hit, $request), 'STALE');
        }

        // A controller can add visitor-specific state during rendering. Never
        // publish that response into the shared application cache.
        if ($this->storable($response) && $this->publicSession($request)) {
            try {
                // HTML caching is optional. Under critical filesystem pressure,
                // keep existing readable entries but do not add new file-cache
                // writes that could deprive the application/database of space.
                $backend = $store->getStore();
                if ($backend instanceof FileStore
                    && ! in_array(app(DiskPressure::class)->inspect($backend->getDirectory())['level'], ['ok', 'warn'], true)) {
                    return $this->tag($response, 'MISS');
                }
                $html = $response->getContent();
                $payload = $this->encodeHtml($html);
                if ($payload === null) {
                    return $this->tag($response, 'MISS');
                }

                $stored = $store->put($key, $payload + [
                    'token'       => $request->hasSession() ? (string) $request->session()->token() : '',
                    'type'        => (string) $response->headers->get('Content-Type', 'text/html; charset=UTF-8'),
                    // هدرهای امنیتیِ هر-صفحه هم ذخیره می‌شوند (شورا/امنیت): CSPِ sandbox یا
                    // noindexی که کنترلر گذاشته، در HIT باید عیناً برگردد.
                    'headers'     => array_filter([
                        'Content-Security-Policy' => $response->headers->get('Content-Security-Policy'),
                        'X-Robots-Tag'            => $response->headers->get('X-Robots-Tag'),
                    ]),
                    'fresh_until' => time() + (int) config('pagecache.ttl', 60),
                ], (int) config('pagecache.hard_ttl', 86400));
                return $this->tag($response, 'MISS', $stored);
            } catch (\Throwable) {
                // ذخیره‌نشدن یعنی MISSِ بعدی — نه خطا برای کاربر
            }
        }

        return $this->tag($response, 'MISS');
    }

    /** Without an early finish the visitor would wait for the refresh anyway. */
    private function canFinishEarly(): bool
    {
        return function_exists('fastcgi_finish_request') || app()->runningUnitTests();
    }

    private function refreshAfterResponse(Request $request, string $key): void
    {
        try {
            if (! Cache::store()->add($key.':refresh', 1, 30)) {
                return; // another request is already rendering this page
            }
        } catch (\Throwable) {
            return;
        }

        $url = $request->getUri();
        $server = array_intersect_key($request->server->all(), array_flip([
            'HTTP_HOST', 'HTTPS', 'SERVER_NAME', 'SERVER_PORT', 'SCRIPT_NAME', 'SCRIPT_FILENAME', 'PHP_SELF',
            'REMOTE_ADDR', 'HTTP_X_FORWARDED_PROTO', 'HTTP_X_FORWARDED_HOST', 'HTTP_X_FORWARDED_PORT', 'HTTP_ACCEPT',
        ]));

        $done = false;
        app()->terminating(function () use ($url, $server, &$done): void {
            if ($done) {
                return; // a long-lived application keeps its terminating callbacks
            }
            $done = true;
            // The visitor's session is already saved; the refresh is a new guest.
            if (app()->bound('session.store')) {
                app('session.store')->flush();
            }
            $fresh = Request::create($url, 'GET', [], [], [], $server);
            $fresh->attributes->set(self::REFRESH, true);
            app(\Illuminate\Contracts\Http\Kernel::class)->handle($fresh);
        });
    }

    /** Store only bounded public HTML, compressing the body at rest when possible. */
    private function encodeHtml(mixed $html): ?array
    {
        if (! is_string($html) || strlen($html) > $this->maxEntryBytes()) {
            return null;
        }

        $compressed = function_exists('gzencode') ? gzencode($html, 1) : false;
        return is_string($compressed) && strlen($compressed) < strlen($html)
            ? ['html_gzip' => $compressed]
            : ['html' => $html];
    }

    /** Existing plain entries remain readable during a rolling deployment. */
    private function decodeCopy(mixed $hit): ?array
    {
        if (! is_array($hit) || ! is_string($hit['token'] ?? null)) {
            return null;
        }

        if (is_string($hit['html'] ?? null)) {
            return strlen($hit['html']) <= $this->maxEntryBytes() ? $hit : null;
        }

        $compressed = $hit['html_gzip'] ?? null;
        if (! is_string($compressed) || strlen($compressed) > $this->maxEntryBytes() || ! function_exists('gzdecode')) {
            return null;
        }

        $html = @gzdecode($compressed, $this->maxEntryBytes());
        return is_string($html) ? ['html' => $html] + $hit : null;
    }

    private function maxEntryBytes(): int
    {
        return max(1024, (int) config('pagecache.max_entry_bytes', 4 * 1024 * 1024));
    }

    /**
     * ابطالِ کلِ کشِ صفحه — O(1) با جلوبردنِ نسل.
     *
     * ⚠️ پیش‌فرضِ get صفر است و increment روی کلیدِ نبود آن را ۱ می‌کند؛
     * اگر پیش‌فرض ۱ بود، اولین purge به همان نسلِ پیش‌فرض می‌رسید و هیچ
     * چیزی باطل نمی‌شد — ابطالی که فقط از بارِ دوم کار کند، در دقیقاً اولین
     * تغییرِ قیمتِ بعد از دیپلوی ساکت شکست می‌خورَد.
     */
    public static function purge(): void
    {
        try {
            Cache::store()->increment(self::GEN_KEY);
        } catch (\Throwable) {
            // ابطال هرگز نباید ذخیرهٔ مدل را بشکند؛ بدترین حالت TTL کوتاه است
        }
    }

    /** بازسازیِ پاسخ از نسخهٔ ذخیره‌شده + تعویضِ توکنِ CSRF با نشستِ جاری. */
    private function serve(array $hit, Request $request): Response
    {
        $html = $hit['html'];

        /*
        | تعویضِ توکن: هر جای HTML که توکنِ لحظهٔ ذخیره نشسته (متا و
        | input های _token)، توکنِ نشستِ جاری می‌نشیند. بدونِ این، اولین
        | POSTِ هر بازدیدکنندهٔ تازه (نظر، چت، فرم) ۴۱۹ می‌گرفت — بی‌لاگ،
        | فقط در کنسولِ مرورگرِ کاربر. جایگزینیِ رشته‌ایِ ساده قطعی است چون
        | توکن ۴۰نویسهٔ تصادفی است و جز خودش جایی ظاهر نمی‌شود.
        */
        if ($hit['token'] !== '' && $request->hasSession()) {
            $html = str_replace($hit['token'], $request->session()->token(), $html);
        }

        return response($html, 200, ['Content-Type' => $hit['type'] ?? 'text/html; charset=UTF-8'] + (array) ($hit['headers'] ?? []));
    }

    private function eligible(Request $request): bool
    {
        if (! config('pagecache.enabled', true) || ! $request->isMethod('GET')) {
            return false;
        }

        // رشتهٔ کوئری یعنی نسخهٔ شخصی‌شده (?cat=، ?page=، UTM…) — کش نمی‌شود.
        if ($request->getQueryString() !== null) {
            return false;
        }

        /*
        | نامِ روت بدونِ پیشوندِ زبان سنجیده می‌شود تا فهرست یک‌بار نوشته شود
        | و هر سه زبان را بگیرد — کلیدِ کش خودش per-URL است و قاطی نمی‌شوند.
        */
        $name = (string) ($request->route()?->getName() ?? '');
        $base = $this->baseName($name);
        if (str_ends_with($name,'dedicated.auction') || str_ends_with($name,'account.robot.order')) { return false; }

        /*
        | 🔴 denylist، نه allowlist — ممیزی ۶ (زیرساخت): «هر بخشی که فردا ساخته
        | شود باید به‌صورت پیش‌فرض کش شود، نه اینکه منتظرِ افزوده‌شدن به فهرست
        | بماند. دلیلِ حادثهٔ امروز دقیقاً همین بود»: ۲۲۳ صفحهٔ تازه (/parts،
        | /urmia، /lookup، /order) چون در فهرستِ allowlist نبودند BYPASS می‌شدند.
        |
        | حالا قاعده برعکس است: هر GETِ بی‌کوئریِ بی‌نشست کش می‌شود مگر اینکه
        | نامِ روت یا مسیرش در denylist باشد (حساب/ادمین/ورود/API/سیستم/وضعیت).
        | `pagecache.mode = allowlist` هنوز برای برگشتِ اضطراری هست.
        */
        if (config('pagecache.mode', 'denylist') === 'allowlist') {
            if (! in_array($base, (array) config('pagecache.routes', []), true)) {
                return false;
            }
        } else {
            if ($base === '' || in_array($base, (array) config('pagecache.exclude_routes', []), true)) {
                return false;
            }

            foreach ((array) config('pagecache.exclude_prefixes', []) as $prefix) {
                if (str_starts_with($base, $prefix)) {
                    return false;
                }
            }

            $path = '/'.ltrim($request->path(), '/');
            $path = preg_replace('~^/(en|tr|ru|az|fr|ar)(/|$)~', '/', $path);

            foreach ((array) config('pagecache.exclude_paths', []) as $p) {
                if ($path === $p || str_starts_with($path, rtrim($p, '/').'/')) {
                    return false;
                }
            }
        }

        // Explicit credentials are never a public request, even when neither
        // of the session guards recognises the credential.
        if ($request->headers->has('Authorization')) {
            return false;
        }

        // و احرازِ هویت با هر مکانیزمِ دیگری (کوکیِ remember، نامِ متفاوت…)
        if (Auth::guard('web')->check() || Auth::guard('customer')->check()) {
            return false;
        }

        return $this->publicSession($request);
    }

    /**
     * A ru/az/fr/ar page follows the cache rules of the site page it mirrors:
     * international.ar.gpu is as uncacheable as gpu, international.ar.hourly
     * is as cacheable as vps.hourly.
     */
    private function baseName(string $name): string
    {
        if (preg_match('/^international\.(?:ru|az|fr|ar)\.(.+)$/D', $name, $match)) {
            if (! config('pagecache.international', true)) {
                return '';
            }
            $definition = InternationalMarket::pageDefinitions()[$match[1]] ?? null;

            // Item pages (every part, article and guide, four more times) stay
            // out: they would multiply the on-disk store for little gain.
            return $definition !== null ? (string) preg_replace('/^en\./', '', $definition['catalog']) : '';
        }

        return (string) preg_replace('/^(en|tr)\./', '', $name);
    }

    /**
     * The runtime publication gate is part of a localized page's identity.
     * Withdrawing a language changes the key at once, so the controller
     * decides again instead of an earlier 200 answering for it.
     */
    private function publicationScope(Request $request): string
    {
        return str_starts_with((string) $request->route()?->getName(), InternationalMarket::ROUTE_NAME_PREFIX)
            ? '|'.sha1((string) json_encode(config('international-market')))
            : '';
    }

    /**
     * StartSession already ran before this middleware. A normal guest receives
     * a session cookie on their first visit; its presence alone must not disable
     * caching for every subsequent page. Only Laravel's navigation and CSRF
     * bookkeeping are reusable. Unknown keys, validation errors, pending orders,
     * analytics events and both generations of flash data stay private.
     */
    private function publicSession(Request $request): bool
    {
        if (! $request->hasSession()) {
            return ! $request->cookies->has((string) config('session.cookie'));
        }

        if (! config('pagecache.guest_sessions', true)
            && $request->cookies->has((string) config('session.cookie'))) {
            return false;
        }

        $data = $request->session()->all();
        $flash = $data['_flash'] ?? [];

        if (! is_array($flash) || array_diff(array_keys($flash), ['old', 'new']) !== []
            || ! empty($flash['old']) || ! empty($flash['new'])) {
            return false;
        }

        unset($data['_token'], $data['_previous'], $data['_flash']);

        return $data === [];
    }

    private function storable(Response $response): bool
    {
        if ($response->getStatusCode() !== 200) {
            return false;
        }

        $type = (string) $response->headers->get('Content-Type', '');

        // فقط HTML؛ sitemap/llms/feedها سبک‌اند و هدرهای خودشان را دارند.
        if (! str_contains($type, 'text/html')) {
            return false;
        }

        /*
        | شورا (امنیت): کنترلری که خودش «no-store» یا «private» گذاشته (مثلاً
        | صفحهٔ sandboxِ سایت‌ساز یا پاسخی با دادهٔ شخصی) هرگز به کشِ صفحه نرود —
        | denylist لایهٔ اول است، این هدر لایهٔ دوم و به دستِ خودِ کنترلر.
        |
        | 🔴 اما «no-cache, private» دقیقاً **پیش‌فرضِ Symfony برای پاسخِ بی‌هدر**
        | است، نه انتخابِ کنترلر. راستی‌آزماییِ زندهٔ ۳ شهریور نشان داد ردکردنش
        | یعنی هیچ صفحه‌ای هرگز ذخیره نمی‌شود و کلِ کش MISS→MISS ابدی می‌ماند —
        | این متد تا آن روز هرگز اجرا نشده بود (تست‌ها روی ماشینِ بی‌PHP نوشته
        | شدند). پس: no-store همیشه رد؛ private فقط وقتی رد که چیزی جز همان
        | رشتهٔ پیش‌فرض باشد (یعنی واقعاً کسی آگاهانه گذاشته باشدش).
        */
        $cc = strtolower((string) $response->headers->get('Cache-Control', ''));

        if (str_contains($cc, 'no-store')) {
            return false;
        }

        return $cc === 'no-cache, private' || ! str_contains($cc, 'private');
    }

    /**
     * @param  bool  $cacheable  پاسخِ MISSی که واقعاً ذخیره شد (۲۰۰ِ HTML) — فقط این
     *                           و HIT/STALE هدرِ Cache-Control می‌گیرند؛ ۴۰۴/۳۰۲ِ MISS نه.
     */
    private function tag(Response $response, string $state, bool $cacheable = false): Response
    {
        $response->headers->set('X-Cache', $state);

        /*
        | Server-Timing (ممیزی ۶ — CTO): «profile دو outlier» — زمانِ کلِ اپ از
        | LARAVEL_START تا این‌جا، خوانا در DevTools و با curl. بدونِ این، هر
        | بحثِ TTFB بینِ شبکه و PHP حدس است. (REQUEST_TIME_FLOAT برای وقتی که
        | public/index.php ثابت را تعریف نکرده — مثلاً octane/تست.)
        */
        $t0 = defined('LARAVEL_START') ? LARAVEL_START : ($_SERVER['REQUEST_TIME_FLOAT'] ?? null);

        if ($t0 !== null) {
            $ms = (int) round((microtime(true) - (float) $t0) * 1000);
            $response->headers->set('Server-Timing', 'app;dur='.$ms.', cache;desc="'.$state.'"');
        }

        /*
        | Cache-Control فقط برای نسخه‌ای که واقعاً از کشِ صفحه آمده/به آن رفته:
        | مرورگر ۶۰ ثانیه نگه می‌دارد و تا ۱۰ دقیقه stale-while-revalidate.
        |
        | ⚠️ **private** و **Vary: Cookie**، نه public (شورا — امنیت/زیرساخت): HTML
        | این سایت توکنِ CSRF دارد و فقط این میدل‌ور می‌تواند در HIT تعویضش کند.
        | «public» به هر کشِ مشترکِ بینِ راه (Cloudflare/پروکسیِ ISP/پروکسیِ
        | شرکتی) اجازه می‌داد همان HTML را بی‌تعویض به همه بدهد ⇒ اولین POSTِ
        | هر بازدیدکننده ۴۱۹؛ و اگر فردا کسی نشستی را از denylist جا بیندازد،
        | صفحهٔ یک کاربر به کاربرِ دیگر می‌رسید. private این در را می‌بندد و
        | سرعتِ مرورگرِ خودِ کاربر را کم نمی‌کند. تا CSRF از HTML به یک endpoint
        | نرود، کشِ HTML در لبه ممنوع است (CLAUDE.md §۱۴).
        */
        if ($cacheable || $state === 'HIT' || $state === 'STALE') {
            $response->headers->set('Cache-Control', 'private, max-age=60, stale-while-revalidate=600');
            $response->headers->set('Vary', 'Cookie', false);
        }

        return $response;
    }
}
