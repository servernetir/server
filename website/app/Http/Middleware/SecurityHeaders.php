<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * هدرهای امنیتی سطح سازمانی روی همه‌ی پاسخ‌های HTML.
 * CSP با دقت طوری تنظیم شده که هیچ‌چیز سایت نشکند:
 *  - فونت گوگل (googleapis + gstatic)
 *  - استایل و اسکریپت inline موجود در قالب‌ها
 *  - آی‌فریم نقشه‌ی OpenStreetMap (ابزار IP) و پیش‌نمایش srcdoc سایت‌ساز
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // فقط روی پاسخ‌های HTML (نه فایل‌های دانلود/JSON) هدرهای محتوایی را می‌گذاریم
        $isHtml = str_contains((string) $response->headers->get('Content-Type', 'text/html'), 'text/html');

        // همیشه‌فعال‌ها
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        if ($request->is('bale/hermes')) {
            $response->headers->remove('X-Frame-Options');
        }
        // Console grants intentionally opt into a stricter policy.
        if ($response->headers->get('Referrer-Policy') !== 'no-referrer') {
            $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        }
        $response->headers->set('Permissions-Policy', 'geolocation=(), microphone=(), camera=(), payment=(), usb=(), interest-cohort=()');
        $response->headers->set('Cross-Origin-Opener-Policy', 'same-origin');

        // HSTS فقط روی HTTPS (۲ سال + preload)
        //
        // 🔴 `includeSubDomains` روی دامنهٔ قدیمی **نه**. اگر روی servernet.ir
        // بفرستیم، مرورگر کلِ زیردامنه‌های .ir را دو سال به HTTPSِ اجباری پین
        // می‌کند — از جمله `my.servernet.ir` که هنوز WHMCSِ زندهٔ فارسی است. آن
        // پین در مرورگرِ کاربر می‌نشیند و از سمتِ ما **قابلِ برگرداندن نیست**؛
        // اگر گواهیِ آن زیردامنه روزی مشکل بخورد، مشتری صفحهٔ خطا می‌بیند و ما
        // هیچ کاری نمی‌توانیم بکنیم. برای دامنهٔ در حالِ انتقال، HSTSِ بدونِ
        // زیردامنه کافی است.
        if ($request->secure()) {
            // ⚠️ همان تشخیصِ نرمال‌شدهٔ LegacyDomain — نه یک in_array خام.
            // `servernet.ir.` با نقطهٔ پایانی میزبانِ معتبری است و از
            // مقایسهٔ خام رد می‌شد؛ نتیجه‌اش پین‌شدنِ دوسالهٔ کلِ
            // `*.servernet.ir` بود که از سمتِ ما برگشت‌پذیر نیست.
            $legacy = \App\Http\Middleware\LegacyDomain::isLegacyHost($request);

            $response->headers->set(
                'Strict-Transport-Security',
                $legacy ? 'max-age=63072000' : 'max-age=63072000; includeSubDomains; preload'
            );
        }

        if ($isHtml) {
            $analytics = (bool) config('services.gtm.enabled')
                && preg_match('/^GTM-[A-Z0-9]+$/', (string) config('services.gtm.id'));
            $scriptSrc = "script-src 'self' 'unsafe-inline'".($analytics ? ' https://www.googletagmanager.com' : '');
            $connectSrc = $this->isCloudConsole($request) ? "connect-src 'self' wss:" : "connect-src 'self'";
            $frameSrc = "frame-src 'self' https://www.openstreetmap.org";
            if ($analytics) {
                $connectSrc .= ' https://www.googletagmanager.com https://www.google-analytics.com https://analytics.google.com https://region1.google-analytics.com';
                $frameSrc .= ' https://www.googletagmanager.com';
            }

            // Chromium checks form-action across POST redirects. Permit only
            // the official console host on an owned Arvan service detail page;
            // never widen every account page, payment page or console origin.
            $formAction = "form-action 'self' https://console.servernet.cloud https://*.zarinpal.com https://zarinpal.com";
            if ($request->isMethod('GET') && $response->getStatusCode() === 200
                && $request->routeIs('passport.authorizations.authorize')
                && \App\Services\Mcp\AdminAccess::allowed($request->user('web'))) {
                $formAction .= ' https://chatgpt.com https://claude.ai';
            }
            // The Search Console consent form redirects its POST to Google.
            // Permit that destination only on the authenticated discovery page.
            if ($request->isMethod('GET') && $response->getStatusCode() === 200
                && $request->path() === 'admin/ai-growth/google-discovery'
                && $request->user('web')?->isAdmin()) {
                $formAction .= ' https://accounts.google.com';
            }
            // اسنپ‌پی: همان تلهٔ زرین‌پال — ۳۰۲ ِ بعد از submit به صفحهٔ پرداختش
            if (config('snapppay.enabled')) {
                $formAction .= $this->snappPayHosts();
            }
            if ($request->isMethod('GET') && $response->getStatusCode() === 200
                && $request->routeIs('account.studio.authorize', 'en.account.studio.authorize', 'tr.account.studio.authorize')
                && preg_match('~\A(https://[a-z0-9.-]+(?::[0-9]{1,5})?)/auth/callback\z~i',
                    (string) config('studio.redirect_uri'), $studioCallback) === 1) {
                // Chromium also checks the redirect after the console consent POST.
                $formAction .= ' '.$studioCallback[1];
            }
            $consoleService = $request->route('service');
            if (preg_match('~^(?:(?:en|tr)/)?account/cloud/[0-9]+$~', $request->path())
                && $consoleService instanceof \App\Models\Service
                && (int) $consoleService->customer_id === (int) \Illuminate\Support\Facades\Auth::guard('customer')->id()
                && \Illuminate\Support\Facades\Auth::guard('customer')->check()
                && $consoleService->cloudInstance?->provider === 'arvan') {
                $formAction .= ' https://console.arvaniaas.ir';
                $broker = app(\App\Services\Cloud\ArvanConsoleBroker::class);
                if ($broker->enabledFor($consoleService) && $broker->eligible($consoleService)) {
                    $formAction .= ' https://vnc.servernet.cloud';
                }
            }

            // The separate VPS relay is a POST-redirect destination only for
            // the eligible customer's own active service detail page.
            if (preg_match('~^(?:(?:en|tr)/)?account/cloud/[0-9]+$~', $request->path())
                && $consoleService instanceof \App\Models\Service
                && \Illuminate\Support\Facades\Auth::guard('customer')->check()
                && (int) $consoleService->customer_id === (int) \Illuminate\Support\Facades\Auth::guard('customer')->id()
                && $consoleService->cloudInstance?->provider === 'vpstc'
                && app(\App\Services\Cloud\VpsTcConsoleBroker::class)->enabledFor($consoleService)) {
                $formAction .= ' https://vps-vnc.servernet.cloud';
            }

            $csp = implode('; ', [
                "default-src 'self'",
                $scriptSrc,
                "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com",
                "font-src 'self' https://fonts.gstatic.com data:",
                // blob: لازم است چون ابزارهای تصویرِ /webtools فایل کاربر را با
                // URL.createObjectURL() در canvas می‌خوانند. یک blob فقط به داده‌ای
                // اشاره می‌کند که خود همین صفحه ساخته و از جای دیگری قابل بارگذاری
                // نیست، پس اجازه‌دادنش سطح حمله را باز نمی‌کند.
                "img-src 'self' data: blob: https:",
                // ⚠️ صفحهٔ کنسولِ سرورِ ابری تنها جایی است که به یک WebSocketِ
                // بیرونی وصل می‌شود (خودِ ماشینِ مجازیِ مشتری). بی‌این استثنا،
                // مرورگر اتصال را **بی‌صدا** بلاک می‌کند و صفحه فقط «در حالِ
                // اتصال…» می‌مانَد — دقیقاً همان تلهٔ CSP که در این پروژه سابقه
                // دارد.
                //
                // عمداً `wss:` کلی است و نامِ میزبانِ زیرساخت در هدر نمی‌آید؛
                // وگرنه هدرِ پاسخِ همان صفحه، تأمین‌کننده را لو می‌داد. دامنه هم
                // فقط روی همین مسیر باز می‌شود، نه سراسرِ سایت.
                $connectSrc,
                $frameSrc,
                "frame-ancestors 'self'",
                "object-src 'none'",
                "base-uri 'self'",
                // زرین‌پال: بعد از submitِ فرمِ پرداخت، سرور به درگاه زرین‌پال
                // ۳۰۲ می‌دهد. مرورگرها form-action را روی ریدایرکتِ بعد از submit
                // هم اعمال می‌کنند، پس بدون این دامنه‌ها، هدایت به درگاه بی‌صدا
                // بلاک می‌شد و «هیچ اتفاقی نمی‌افتاد».
                // + console (ممیزی ۶ — امنیت): فرمی که از سایت به پنل تحویل می‌دهد
                //   (خلاصهٔ سفارش → پرداخت) بدونِ این بی‌صدا بلاک می‌شود.
                $formAction,
                'upgrade-insecure-requests',
            ]);
            /*
            | ⚠️ CSPِ اختصاصیِ روت مقدم است — بازنویسی نکن.
            |
            | پیش‌نمایشِ منتشرشدهٔ سایت‌ساز (/sb/{ref}) خروجیِ کاربرساخته را با
            | `sandbox allow-scripts` سرو می‌کند تا در originِ یکتا اجرا شود و به
            | کوکی/نشستِ دامنهٔ ما نرسد. این‌جا set بی‌قیدوشرط آن sandbox را با
            | سیاستِ عمومیِ سایت جایگزین می‌کرد — یعنی XSSِ بالقوه روی دامنهٔ
            | اصلی، بی‌هیچ خطایی.
            */
            if (! $response->headers->has('Content-Security-Policy')) {
                $response->headers->set('Content-Security-Policy', $csp);
            }
        }

        return $response;
    }

    /**
     * آیا این درخواست صفحهٔ کنسولِ سرورِ ابری است؟
     *
     * دقیقاً یک مسیر، با الگوی بسته — نه پیشوندِ باز. اگر روزی مسیرِ تازه‌ای
     * اضافه شد، آگاهانه این‌جا هم اضافه شود؛ باز کردنِ `wss:` روی کلِ `/account`
     * یعنی هر صفحهٔ پنل بتواند به هر جایی سوکت بزند.
     */
    /**
     * میزبان‌های صفحهٔ پرداختِ اسنپ‌پی، با پیشوندِ فاصله؛ خالی اگر هیچ.
     *
     * میزبانِ API (`base_url`) همیشه هست، چون صفحهٔ استیجینگ کنارِ همان است.
     * هر مقدارِ غیرِ https یا دارای کاراکترِ جداکنندهٔ CSP دور ریخته می‌شود تا
     * یک خطِ بدِ .env نتواند سیاست را بشکند یا باز کند.
     */
    private function snappPayHosts(): string
    {
        $hosts = (array) config('snapppay.page_hosts', []);
        $api = parse_url((string) config('snapppay.base_url'));

        if (! empty($api['host'])) {
            $hosts[] = 'https://'.$api['host'];
        }

        $hosts = array_filter($hosts, fn ($h) => is_string($h)
            && preg_match('~^https://(\*\.)?[a-z0-9.-]+$~i', $h) === 1);

        return $hosts === [] ? '' : ' '.implode(' ', array_unique($hosts));
    }

    private function isCloudConsole(Request $request): bool
    {
        return $request->is('account/cloud/*/console/view')
            || $request->is('*/account/cloud/*/console/view');
    }
}
