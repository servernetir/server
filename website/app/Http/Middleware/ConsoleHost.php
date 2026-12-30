<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * جداکردن کنسول از سایت فروش.
 *
 * هر دو میزبان یک اپ لاراول‌اند (یک کد، یک نشست، یک دیتابیس)، ولی هر کدام
 * فقط بخش خودش را نشان می‌دهد:
 *
 *   console.servernet.cloud   → ورود، ثبت‌نام، پنل کاربری، پنل مدیریت
 *   servernet.cloud           → سایت فروش، بلاگ، ابزارها (بازاریابی)
 *
 * ═══ دو جهت ریدایرکت ═══
 *
 *   ۱) روی کنسول، مسیرِ غیرپنلی (بلاگ، ابزار) → ۳۰۱ به دامنهٔ اصلی.
 *      چون اگر هر دو میزبان یک بلاگ بدهند، گوگل محتوای تکراری می‌بیند.
 *
 *   ۲) روی دامنهٔ اصلی، مسیرِ پنلی (ورود، ثبت‌نام، حساب، مدیریت) → ۳۰۱ به
 *      کنسول. کارفرما خواست همهٔ پنل روی کنسول باشد؛ این تضمین می‌کند حتی
 *      لینک قدیمی هم به جای درست برود.
 *
 * فرم‌های پنل روی کنسول ارسال می‌شوند. درخواست تغییردهنده به مسیر پنل
 * روی دامنهٔ سایت رد می‌شود و درخواست خواندنی به کنسول هدایت می‌شود.
 */
class ConsoleHost
{
    private const CONSOLE = 'https://console.servernet.cloud/';
    private const MAIN    = 'https://servernet.cloud/';

    /** Public content accidentally served by the mail hostname must have one URL. */
    private const MAIL_PUBLIC_PATHS = [
        'about', 'ai', 'blog', 'cloud', 'dedicated', 'docs', 'domain',
        'domains', 'gpu', 'hosting', 'knowledge', 'official-channels',
        'parts', 'servers', 'services', 'solutions', 'tools', 'urmia',
        'vps', 'webtools',
        // Public utility and company pages also appeared with mail self-canonicals.
        // Keep these explicit: webmail, discovery, authentication and API paths
        // must not inherit a blanket hostname redirect.
        'lookup', 'speed', 'dns-lookup', 'network-scan',
        'privacy', 'terms', 'aup', 'sla', 'abuse', 'careers', 'contact', 'badge',
    ];

    // These are exact, public marketing pages, not whole families of routes.
    // In particular, never redirect a mail administration or discovery endpoint.
    private const MAIL_PUBLIC_EXACT_PATHS = [
        'webdesign', 'status', 'transactional-email', 'developers', 'crypto-hosting',
        'developers/platform', 'developers/tunnel',
        'identity-api', 'identity-api/docs', 'identity-api/terms',
    ];

    // Only the published web discovery documents use the marketing hostname.
    // Do not consolidate robots.txt, webmail, autodiscover or arbitrary XML.
    private const MAIL_DISCOVERY_PATHS = [
        'sitemap.xml', 'sitemap-index.xml', 'hardware-sitemap.xml', 'llms.txt',
        'sitemaps/products.xml', 'sitemaps/blog.xml', 'sitemaps/docs.xml',
        'sitemaps/tools.xml', 'sitemaps/hardware.xml', 'sitemaps/ai.xml',
        'sitemaps/pages.xml',
    ];

    /** مسیرهای پنلی — روی کنسول مجازند، روی دامنهٔ اصلی به کنسول می‌روند */
    private const PANEL = [
        'login', 'login/*', 'logout', 'register', 'register/*',
        'account', 'account/*',
        // Campaign continuation belongs to the same host-only session as login.
        'm/*',
        'admin', 'admin/*',
        'en/admin/identity-api', 'en/admin/identity-api/*',
        'tr/admin/identity-api', 'tr/admin/identity-api/*',
        'en/login', 'en/login/*', 'en/logout', 'en/register', 'en/register/*', 'en/account', 'en/account/*',
        'tr/login', 'tr/login/*', 'tr/logout', 'tr/register', 'tr/register/*', 'tr/account', 'tr/account/*',
        // Only the browse page of the cloud store exists in the pilot languages.
        'ru/account/cloud-store', 'az/account/cloud-store', 'fr/account/cloud-store', 'ar/account/cloud-store',
    ];

    /** روی کنسول اینها هم مجازند (علاوه بر پنل) */
    private const CONSOLE_EXTRA = [
        '.well-known/oauth-protected-resource', '.well-known/oauth-protected-resource/*',
        '.well-known/oauth-authorization-server',
        'assets/*', 'favicon.ico', 'favicon.svg', 'robots.txt', 'up',
        'servernet-push-sw.js', 'console.webmanifest',
        // بازگشت درگاه پرداخت: اگر پرداخت روی کنسول شروع شده، callback هم
        // باید روی کنسول بنشیند وگرنه وسط تسویه به دامنهٔ اصلی پرت می‌شود
        'payment/*',
        // The private GPU recovery form starts its next intent on this host.
        'gpu/order', 'en/gpu/order', 'tr/gpu/order',
        // AJAX پنل (وضعیت دامنه و…) نباید ۳۰۱ شود
        'api/*',
        // OpenAI-compatible clients also use the console host. A 301 changes
        // POST to GET and may strip Bearer auth before /chat/completions.
        'v1/*',
        // وب‌هوک‌ها و پل‌های سرور-به-سرور باید روی هر میزبانی کار کنند
        'bale/webhook/*', 'system/*',
    ];

    /**
     * نشانیِ یک مسیرِ **پنلی** که از هر میزبانی امن باشد.
     *
     * 🔴 چرا لازم است: `ConsoleHost` فقط **GET** را به کنسول می‌فرستد (۳۰۱ روی
     * POST بدنه را دور می‌ریزد). کامنتِ بالای همین کلاس فرضش را صریح نوشته:
     * «فرم‌ها روی کنسول رندر می‌شوند و مستقیم به کنسول POST می‌کنند.»
     *
     * ⚠️ آن فرض برای یک فرم **غلط** است: نوارِ «جای مشتری نشسته‌اید» در
     * `partials/header.blade.php` است، یعنی هدرِ **سایتِ اصلی**. مدیرِ
     * جای‌نشسته می‌تواند وسطِ کار روی `/vps/germany` یا `/blog` باشد و همان‌جا
     * دکمهٔ «بازگشت به پنل مدیریت» را ببیند — و آن فرم با `action` نسبی به
     * `servernet.cloud/admin/impersonate/stop` پست می‌کرد: یک کنشِ مدیریتی روی
     * میزبانِ بازاریابی، جایی که هیچ مسیرِ پنلی نباید بنشیند.
     *
     * نشست تولید اکنون به میزبان محدود است؛ فرم باید مستقیماً به کنسول
     * ارسال شود تا همان نشست مدیریتی استفاده شود و مدیر در حساب مشتری نماند.
     *
     * ⚠️ روی localhost و تست عمداً مسیرِ نسبی برمی‌گردد، وگرنه دکمهٔ محلی به
     * کنسولِ **پروداکشن** پست می‌کرد.
     */
    public static function panelUrl(string $path): string
    {
        $path = '/'.ltrim($path, '/');

        $host = strtolower((string) request()?->getHost());

        return in_array($host, ['servernet.cloud', 'www.servernet.cloud'], true)
            ? self::CONSOLE.ltrim($path, '/')
            : $path;
    }

    /**
     * وارونهٔ `panelUrl()` — نشانیِ **دامنهٔ اصلی** برای چیزی که از سایت بیرون
     * می‌رود.
     *
     * 🔴 باگی که این را لازم کرد: لینکِ گزارشِ بررسیِ سایت با `url()` ساخته
     * می‌شد، یعنی از میزبانِ **درخواستِ جاری**. مدیر گزارش را از پنل می‌فرستد و
     * پنل روی `console.` است، پس مشتری در ایمیلش نشانیِ پنلِ مدیریتِ ما را
     * می‌دید. ریدایرکتِ ۳۰۱ بازش می‌کرد، ولی لینکی که در ایمیل نشانِ یک میزبانِ
     * ناآشنای «console» را دارد، دقیقاً شبیهِ فیشینگ است — و این ایمیل به کسی
     * می‌رود که هنوز به ما اعتماد نکرده.
     *
     * ⚠️ مثلِ `panelUrl()` روی localhost و تست دست به میزبان نمی‌زند، وگرنه
     * لینکِ محلی به پروداکشن اشاره می‌کرد.
     */
    public static function siteUrl(string $path): string
    {
        $path = ltrim($path, '/');

        return strtolower((string) request()?->getHost()) === 'console.servernet.cloud'
            ? self::MAIN.$path
            : url($path);
    }

    public function handle(Request $request, Closure $next): Response
    {
        if ($this->isConsole($request)) {
            return $this->onConsole($request, $next);
        }

        // ── www → دامنهٔ اصلی ────────────────────────────────────────────────
        //
        // 🔴 هر دو میزبان کلِ سایتِ سه‌زبانه را سرو می‌کردند و
        // `layouts/site.blade.php` تگِ canonical را از `url()->current()` — یعنی
        // از میزبانِ خودِ درخواست — می‌سازد. نتیجه: هر صفحه دو نسخهٔ
        // ایندکس‌شدنی داشت که هرکدام خودش را canonical معرفی می‌کرد و با دیگری
        // بر سرِ همان کلیدواژه رقابت می‌کرد؛ اعتبارِ لینک‌ها هم بینشان نصف می‌شد.
        //
        // فقط GET و HEAD: تغییرِ متد روی 301 بدنهٔ POST را دور می‌ریزد و فرمی که
        // به www فرستاده شده بی‌صدا خالی می‌رسید.
        //
        // ⚠️ HEAD هم لازم است. `Route::get()` در لاراول HEAD را هم می‌گیرد، پس
        // بی‌این شرط، هر ابزارِ لینک‌سنج و مانیتورِ آپ‌تایم و پروکسی که HEAD
        // می‌زند، `www.servernet.cloud/…` را منبعی زندهٔ ۲۰۰ ثبت می‌کرد
        // درحالی‌که مرورگر ۳۰۱ می‌گرفت — یعنی همان دو-نسخه‌ایِ سئویی که این
        // ریدایرکت برای رفعش نوشته شد، فقط برای خزنده‌ها باقی می‌ماند.
        if (($request->isMethod('GET') || $request->isMethod('HEAD'))
            && strtolower($request->getHost()) === 'www.servernet.cloud') {
            return redirect()->away(self::MAIN.ltrim($request->getRequestUri(), '/'), 301);
        }

        // mail.servernet.cloud also reaches this Laravel app. Search Console
        // found public pages there with self-canonicals. Consolidate only the
        // marketing routes; mail endpoints, account/order flows and POST remain
        // on their existing host.
        if (($request->isMethod('GET') || $request->isMethod('HEAD'))
            && $this->isMailPublicPage($request)) {
            return redirect()->away(self::MAIN.ltrim($request->getRequestUri(), '/'), 301);
        }

        // ریدایرکت به کنسول فقط روی دامنهٔ واقعی تولید — نه localhost یا
        // محیط تست، وگرنه توسعهٔ محلی هم به کنسول تولید پرت می‌شود
        if (HostSessionIsolation::applies($request->getHost()) && ! $request->isMethodSafe()
            && $request->is(self::PANEL)) {
            abort(404);
        }
        if ($this->isMainProd($request) && $request->isMethod('GET') && $request->is(self::PANEL)) {
            return redirect()->away(self::CONSOLE.ltrim($request->getRequestUri(), '/'), 301);
        }

        return $next($request);
    }

    private function onConsole(Request $request, Closure $next): Response
    {
        // ریشهٔ کنسول: کاربر واردشده → داشبورد، بقیه → ورود
        if ($request->path() === '/') {
            $prefix = \App\Providers\AppServiceProvider::LOCALES[app()->getLocale()] ?? '';

            return redirect()->route(
                Auth::guard('customer')->check() ? $prefix.'account.home' : $prefix.'login',
            );
        }

        // مسیر غیرپنلی روی کنسول → به دامنهٔ اصلی
        if (! $request->is([...self::PANEL, ...self::CONSOLE_EXTRA])) {
            return redirect()->away(self::MAIN.ltrim($request->getRequestUri(), '/'), 301);
        }

        $response = $next($request);
        // Authentication may redirect before SetLocale runs. Preserve the guard's
        // intended destination, session and cookies. Only localize its login URL.
        if ($request->isMethod('GET') && $response instanceof \Illuminate\Http\RedirectResponse
            && $response->getStatusCode() === 302
            && ($request->routeIs('en.account.ai', 'tr.account.ai', 'en.account.security', 'tr.account.security',
                'en.account.robot.order', 'tr.account.robot.order')
                || ($request->routeIs('en.account.order', 'tr.account.order')
                    && (\App\Support\HostingCheckout::family((string) $request->segment(4)) !== null
                        || \Illuminate\Support\Str::startsWith((string) $request->segment(4), [
                            'storage-box-', 'block-storage-', 'object-storage-',
                        ]))))
            && in_array($response->getTargetUrl(), [route('login'), route('en.login'), route('tr.login')], true)) {
            $language = $request->query('panel_lang');
            $params = in_array($language, ['en', ...\App\Support\InternationalMarket::PILOT_LOCALES], true)
                ? ['panel_lang' => $language] : [];
            $response->setTargetUrl($request->routeIs('tr.*') ? route('tr.login') : route('en.login', $params));
        }
        // پنل و ورود هیچ ارزش جستجویی ندارند
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');

        return $response;
    }

    private function isConsole(Request $request): bool
    {
        return str_starts_with(strtolower($request->getHost()), 'console.');
    }

    private function isMailPublicPage(Request $request): bool
    {
        if (rtrim(strtolower($request->getHost()), '.') !== 'mail.servernet.cloud') {
            return false;
        }

        $path = trim($request->path(), '/');
        if (in_array($path, self::MAIL_DISCOVERY_PATHS, true)) {
            return true;
        }
        if (\App\Support\InternationalMarket::isPublishedPath($path)) {
            return true;
        }
        $path = preg_replace('~^(?:en|tr)(?:/|$)~', '', $path) ?? $path;

        if ($path === '' || in_array($path, self::MAIL_PUBLIC_EXACT_PATHS, true)) {
            return true;
        }

        foreach (self::MAIL_PUBLIC_PATHS as $prefix) {
            if ($path === $prefix || str_starts_with($path, $prefix.'/')) {
                return true;
            }
        }

        return false;
    }

    /** فقط دامنهٔ واقعی تولید — localhost و تست مستثنا */
    private function isMainProd(Request $request): bool
    {
        return in_array(strtolower($request->getHost()), ['servernet.cloud', 'www.servernet.cloud'], true);
    }
}
