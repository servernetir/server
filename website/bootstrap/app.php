<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'locale' => \App\Http\Middleware\SetLocale::class,
            // فقط مدیر — روی مسیرهای پرهزینه/حساسِ پنلِ مدیریت. مدیریتِ محتوا
            // عمداً برای نقشِ نویسنده باز می‌مانَد.
            'admin'  => \App\Http\Middleware\EnsureAdmin::class,
            // مدیر **یا** پشتیبان — امورِ پشتیبانی (تیکت، مشتری، تماس).
            // تا پیش از این، آن مسیرها هیچ گاردِ نقشی نداشتند.
            'staff'  => \App\Http\Middleware\EnsureStaff::class,
            // API سرور-به‌سرورِ آغاز تیکت توسط اتوماسیون پشتیبانی.
            'support.ticket.api' => \App\Http\Middleware\SupportTicketApiToken::class,
        ]);
        // کنسول قبل از هر چیز — تا ریدایرکت میزبان زودتر از رندر انجام شود
        $middleware->prepend(\App\Http\Middleware\ConsoleHost::class);

        // ...و دامنهٔ قدیمی حتی زودتر: میزبانِ servernet.ir نه کنسول است نه
        // دامنهٔ اصلی، پس باید پیش از هر منطقِ میزبانِ دیگری تعیین تکلیف شود.
        // (`prepend` آخرین صدازده اول اجرا می‌شود.)
        $middleware->prepend(\App\Http\Middleware\LegacyDomain::class);
        $middleware->prepend(\App\Http\Middleware\HostSessionIsolation::class);

        // هدرهای امنیتی روی همه‌ی پاسخ‌ها
        $middleware->append(\App\Http\Middleware\SecurityHeaders::class);

        /*
         * کشِ کاملِ صفحه برای مهمان — عمداً داخلِ گروهِ web (بعد از
         * StartSession)، چون در لحظهٔ HIT توکنِ CSRF نشستِ جاری را در HTML
         * می‌نشاند؛ global می‌بود، توکنِ نفرِ قبلی پخش می‌شد و اولین POSTِ
         * هر بازدیدکنندهٔ تازه ۴۱۹ می‌گرفت. (ممیزی ۳ — سه دور «X-Cache: none»)
         */
        $middleware->web(append: \App\Http\Middleware\PageCache::class);

        // ثبت ۴۰۴ها بر اساس وضعیت پاسخ — چون ۴۰۴ استثنایی است که report()
        // نمی‌گیردش. ۵۰۰ها از مسیر withExceptions پایین ثبت می‌شوند.
        $middleware->append(\App\Http\Middleware\TrackNotFound::class);

        /*
         * پشتِ Cloudflare هستیم. بدونِ اعتماد به پروکسی، $request->ip() آدرسِ
         * لبهٔ Cloudflare است نه کاربر — که قوانینِ IPِ مشتری، محدودیتِ per-IPِ
         * OTP (که به یک سطلِ مشترکِ سراسری فرومی‌پاشد)، مکان‌یابیِ ژئو و آدرسِ
         * لاگِ فعالیت را خراب می‌کند. فقط رنج‌های واقعیِ Cloudflare مورد اعتمادند
         * تا با زدنِ مستقیمِ سرور نشود X-Forwarded-For را جعل کرد.
         * منبع رنج‌ها: https://www.cloudflare.com/ips (به‌ندرت عوض می‌شود)
         */
        $middleware->trustProxies(at: [
            '173.245.48.0/20', '103.21.244.0/22', '103.22.200.0/22', '103.31.4.0/22',
            '141.101.64.0/18', '108.162.192.0/18', '190.93.240.0/20', '188.114.96.0/20',
            '197.234.240.0/22', '198.41.128.0/17', '162.158.0.0/15', '104.16.0.0/13',
            '104.24.0.0/14', '172.64.0.0/13', '131.0.72.0/22',
            '2400:cb00::/32', '2606:4700::/32', '2803:f800::/32', '2405:b500::/32',
            '2405:8100::/32', '2a06:98c0::/29', '2c0f:f248::/32',
        ], headers: Request::HEADER_X_FORWARDED_FOR
            | Request::HEADER_X_FORWARDED_HOST
            | Request::HEADER_X_FORWARDED_PORT
            | Request::HEADER_X_FORWARDED_PROTO);

        /*
         * پل پیامک از CSRF مستثناست.
         *
         * تماس‌گیرنده یک سرور است نه مرورگر: نه نشستی دارد نه توکنی. بدون
         * این استثنا هر تماس با «CSRF token mismatch» رد می‌شود — و چون
         * middleware پیش از کنترلر رد می‌کند، حتی در لاگ تشخیصی هم نمی‌افتد
         * و «فرستنده نمی‌آید» به نظر می‌رسد.
         *
         * جای CSRF را امضای HMAC گرفته است: کلید مشترک، پنجرهٔ زمانی ۱۲۰
         * ثانیه‌ای و nonce یک‌بارمصرف — که برای تماس سرور-به-سرور محافظ
         * قوی‌تری هم هست.
         */
        $middleware->validateCsrfTokens(except: [
            'api/sms/*',
            /*
             * اسنپ‌پی نتیجهٔ پرداخت را با POST از **سرورِ خودش** می‌فرستد، پس
             * نشست و توکنِ CSRF ندارد.
             *
             * 🔴 جایِ CSRF را چیزِ قوی‌تری گرفته: هیچ‌چیزِ این فرم حکم نیست.
             * `transactionId` فقط برای پیدا کردنِ ردیف است و اینکه پول واقعاً
             * آمده یا نه، با تماسِ سرور-به-سرورِ verify تعیین می‌شود. پس حتی
             * فرمِ کاملاً جعلی هم چیزی را «پرداخت‌شده» نمی‌کند.
             */
            'payment/callback/*',
            // APIِ مشتری با توکنِ Bearer احراز می‌شود، نه نشست/CSRF (فعلاً GET،
            // ولی برای روت‌های نوشتنیِ آینده از الان مستثنا می‌کنیم)
            'api/v1/*',
            // نشست و CSRF ندارد؛ Authorization: Bearer جایگزین آن است.
            'api/admin/tickets',
            // محافظش DEPLOY_TOKEN است، نه نشست؛ فرم بی‌نشست هم باید کار کند
            'system/migrate',
            'system/content',
            'system/mariadb',
            // همان منطق — POSTِ توکن‌دارِ migrate/blogseed باید با curl هم اجرا شود
            // (بی‌این، فقط فرمِ خودِ صفحه با نشست کار می‌کرد و ۴۱۹ می‌گرفتی)
            'system/setup',
            // بله یک سرور است، نشست ندارد؛ محافظش توکن در مسیر است
            'bale/webhook/*',
            // تلفن ابری هم همین‌طور. با ۱۰ رویداد واقعی تأیید شد که «دفتر شما»
            // هیچ هدرِ احراز هویتی نمی‌فرستد، پس محافظ = توکنِ مسیر + IP allowlist
            'cloud-phone/webhook/*',
            'system/bale-setup',
            // ریست opcache/کش بعد از دپلوی — محافظش DEPLOY_TOKEN است، نه نشست
            'system/opcache',
            /*
            | 🔴 عاملِ هاستِ ایران یک اسکریپتِ curl است، نه مرورگر: نه نشست
            | دارد نه توکنِ CSRF. محافظش `X-Agent-Token` در
            | `PullController::authorizeAgent()` است.
            |
            | بی‌این خط، `POST /agent/guestpolicy/ack` **۴۱۹** می‌گرفت — و
            | بدترین بخشش این بود که خرابی کاملاً بی‌صدا می‌مانْد: عامل قواعد
            | را درست اعمال می‌کرد، تأییدش رد می‌شد، و پنل تا ابد «در انتظار»
            | نشان می‌داد. یعنی همان تمایزِ «ضربان» و «اعمال شد» که این کار
            | برای ساختنش نوشته شد، از درِ پشتی خراب می‌شد.
            |
            | ⚠️ هیچ تستی نمی‌توانست بگیردش: `PreventRequestForgery` در
            | `runningUnitTests()` کاملاً دور زده می‌شود، پس POSTِ بی‌توکن در
            | تست همیشه سبز است. گاردش در `AgentPullTest` روی **پیکربندی**
            | ادعا می‌کند، نه روی رفتار.
            */
            'agent/*',
        ]);

        // دو ورود مستقل داریم: مدیر (/admin) و مشتری (/login با نسخهٔ زبانی).
        // بدون این تفکیک، مشتریِ وارد نشده به صفحهٔ ورود مدیر پرتاب می‌شود.
        $middleware->redirectGuestsTo(function (Request $request) {
            if ($request->is('admin', 'admin/*', 'en/admin/identity-api*', 'tr/admin/identity-api*')) {
                return route('admin.login');
            }

            if (\App\Support\CustomerDashboardLanguage::isPreviewRequest($request)) {
                return route('en.login');
            }

            // Auth can run before the locale middleware. The public domain
            // transfer handoff must keep its explicit console language.
            if ($request->isMethod('GET') && $request->routeIs('en.account.domains', 'tr.account.domains')
                && \App\Support\PublicDomainNavigation::transferDomain($request->query('transfer')) !== null) {
                return route($request->routeIs('en.account.domains') ? 'en.login' : 'tr.login');
            }

            $prefix = \App\Providers\AppServiceProvider::LOCALES[app()->getLocale()] ?? '';

            return route($prefix.'login');
        });

        // کاربر واردشده که به /login می‌رود، به پنل خودش برگردد
        $middleware->redirectUsersTo(function () {
            $prefix = \App\Providers\AppServiceProvider::LOCALES[app()->getLocale()] ?? '';

            return route($prefix.'account.home');
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash(['bootstrap_token']);
        $exceptions->render(function (\Throwable $e, Request $request) {
            if (!\App\Http\Middleware\IdentityPrivacy::sensitive($request)) return null;
            if ($e instanceof \Illuminate\Auth\AuthenticationException && !$request->is('api/v1/identity*') && !$request->expectsJson()) return null;
            $status=match(true) {
                $e instanceof \App\Services\IdentityApi\IdentityError=>$e->httpStatus,
                $e instanceof \Illuminate\Validation\ValidationException=>422,
                $e instanceof \Illuminate\Auth\AuthenticationException=>401,
                $e instanceof \Symfony\Component\HttpKernel\Exception\HttpExceptionInterface=>$e->getStatusCode(),
                default=>503,
            };
            $code=$e instanceof \App\Services\IdentityApi\IdentityError ? $e->errorCode : match($status) {
                422=>'invalid_input',401=>'insufficient_scope',403=>'insufficient_scope',404=>'request_not_found',429=>'quota_exceeded',default=>'temporarily_unavailable',
            };
            return response()->json(['ok'=>false,'error'=>$code,'message'=>__('identity.error_'.$code)],$status,
                ['Cache-Control'=>'private, no-store','Referrer-Policy'=>'no-referrer','X-Robots-Tag'=>'noindex, nofollow']);
        });
        /*
        | پاسخِ JSON برای مسیرهایِ API — `api/*` میراث و `v1/*` دروازهٔ AI
        | (M4-c): 429ِ `throttle:ai` و هر استثنایِ فریم‌ورک دیگر باید JSON
        | استاندارد بدهد، نه HTML، چون مشتریِ /v1 یک برنامه است.        */
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->is('v1/*'),
        );

        /*
        | 🔴 حفاظِ M4-c: 429ِ میدل‌ورِ `throttle:ai` در مسیرِ `/v1` همان
        |    شکلِ `{code, message}` دروازه را می‌گیرد — مشسرِ سازگارِ OpenAI
        |    وقتی 429 می‌بیند باید بداند چه کدی، چه کدی و چه مدت صبر.
        */
        $exceptions->render(function (\Illuminate\Http\Exceptions\ThrottleRequestsException $e, Request $request) {
            if (! $request->is('v1/*')) {
                return null;
            }

            $headers = $e->getHeaders();
            $retry = $headers['Retry-After'] ?? 60;

            return response()->json([
                'code'    => 'rate_limited',
                'message' => 'شمارِ درخواست‌ها از حدِ مجاز گذشت؛ کمی بعد دوباره تلاش کنید.',
                'retry_after' => $retry,
            ], 429, ['Retry-After' => (string) $retry]);
        });

        // هر ۵۰۰ در ردیاب خطا ثبت می‌شود — فایل‌محور، تا حتی وقتی علتِ خطا
        // خودِ دیتابیس است هم گرفته شود. جزئیات (کلاس، پیام، فایل:خط، اولین
        // قاب در کد خودمان) نوشته می‌شود تا بشود مستقیم رفت سراغ رفعش.
        $exceptions->report(function (\Throwable $e) {
            if (\App\Http\Middleware\IdentityPrivacy::sensitive(request())) {
                \App\Support\ErrorTracker::noteOnce('identity_api','Inquiry failure requires review',300,['exception_class'=>$e::class]);
                return false; // Never log raw SQL bindings, HTTP messages or identity request context.
            }
            if (\App\Support\EmailMarketingPrivacy::sensitive(request())) {
                \App\Support\ErrorTracker::noteOnce('email_marketing','Email preference failure requires review',300,['exception_class'=>$e::class]);
                return false; // Never log uploaded email addresses, SQL bindings or withdrawal capabilities.
            }
            \App\Support\ErrorTracker::exception($e, app()->runningInConsole() ? null : request());
        });
    })->create();
