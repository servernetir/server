<?php

use App\Services\SystemHealth;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schedule;

Artisan::command('cloud:robot-auction', function () {
    app(\App\Services\Cloud\RobotAuction::class)->refresh();
})->purpose('Read dedicated server quotes without issuing any order');
Artisan::command('cloud:robot-receipts', function () {
    app(\App\Services\Cloud\RobotFulfillment::class)->poll();
})->purpose('Reconcile accepted dedicated orders without repeating purchases');
Schedule::command('cloud:robot-auction')->everyMinute()->withoutOverlapping(4)->runInBackground();
Schedule::command('cloud:robot-receipts')->everyMinute()->withoutOverlapping(6)->runInBackground();
Schedule::command('cloud:n8n')->everyMinute()->withoutOverlapping(5)->runInBackground();

Schedule::call(fn () => app(\App\Services\Cloud\ArvanReinstall::class)->reconcilePending())
    ->name('cloud:reconcile-reinstalls')->everyMinute()->withoutOverlapping(8);
Schedule::command('cloud:iran-disk-reconcile')->everyFiveMinutes()->withoutOverlapping(10)->runInBackground();
Schedule::command('cloud:iran-edge-reconcile')->everyMinute()->withoutOverlapping(5)->runInBackground();
Schedule::command('mail:outbound-sync')->everyFiveMinutes()->withoutOverlapping(15)->runInBackground();

Schedule::command('hosting:upgrades')->everyMinute()->withoutOverlapping(20);

// Expired file-cache entries otherwise remain on disk until the same key is read.
Schedule::command('cache:prune-expired-file')->hourlyAt(37)->withoutOverlapping(60)->runInBackground();

// Storage tariffs refresh through the existing application scheduler; this never buys resources.
Schedule::command('hetzner:storage-catalog --sync')->everySixHours()->withoutOverlapping(20)->runInBackground();
Schedule::command('hetzner:object-catalog --sync')->everySixHours()->withoutOverlapping(20)->runInBackground();
Schedule::command('hetzner:volume-catalog --sync')->everySixHours()->withoutOverlapping(20)->runInBackground();
Schedule::command('hetzner:object-gateway-lifecycle')->hourly()->withoutOverlapping(20)->runInBackground();

// [ai-launch-schedule:start]
Schedule::command('ai:reconcile')->everyMinute()->withoutOverlapping(10);
Schedule::command('identity:reconcile')->everyMinute()->withoutOverlapping(5);
Schedule::command('identity:sync-catalog')->everySixHours()->withoutOverlapping(10);
Schedule::command('ai:recover-usage')->everyFiveMinutes()->withoutOverlapping(10);
Schedule::command('ai:recover-usage --late')->dailyAt('01:20')->withoutOverlapping(30);
Schedule::command('ai:sync-catalog')->hourly()->withoutOverlapping(10);
Schedule::command('ai:prune-replay')->hourly()->withoutOverlapping(10);
// [ai-launch-schedule:end]

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');


/*
|--------------------------------------------------------------------------
| زمان‌بندی محتوا
|--------------------------------------------------------------------------
| با یک خط کران روی سرور همه‌ی این‌ها اجرا می‌شوند:
|
|   * * * * * cd /home/servernetcloud/servernet_app \
|     && /opt/cpanel/ea-php84/root/usr/bin/php artisan schedule:run >/dev/null 2>&1
|
| withoutOverlapping جلوی هم‌پوشانی را می‌گیرد (تولید هر مقاله چند دقیقه طول می‌کشد).
|
| 🔴 **همیشه به `withoutOverlapping()` عدد بده.**
|
| پیش‌فرضِ لاراول `1440` دقیقه است — یعنی **یک شبانه‌روز**. اگر یک اجرا بدونِ
| خروجِ تمیز بمیرد (کشته‌شدن توسطِ LVEِ cPanel، `memory_limit`، خطای fatal،
| ری‌استارتِ وسطِ دپلوی) قفل روی جایش می‌مانَد و آن کار **۲۴ ساعت** متوقف
| می‌شود. `releaseOnTerminationSignals` فقط SIGTERM/SIGINT را می‌گیرد، نه
| SIGKILL و نه fatal.
|
| ⚠️ و بدترین بخشش: ضربانِ کرون عمداً هیچ قفلی ندارد، پس `SystemHealth::cron()`
| در همان ۲۴ ساعت با خیالِ راحت **سبز** می‌مانَد. یعنی دقیقاً همان حالتی که این
| پروژه سه بار خورده: «کرون سالم است، ولی هیچ‌چیز تحویل نمی‌شود.»
|
| قاعده: کارِ هر-دقیقه‌ای ⇒ ۱۰ · ساعتی/روزانه ⇒ ۴۵ · سنگین ⇒ ۶۰.
*/

// انتشار پیش‌نویس‌هایی که زمانشان رسیده — ساعتی، تا انتشار در طول روز پخش شود
Schedule::command('content:publish-due')
    ->hourly()
    ->withoutOverlapping(45);

// Pick up manual, scheduled and daily blog publications. Archive runs are explicit only.
Schedule::command('blog:covers --limit=4')
    ->everyFiveMinutes()
    ->withoutOverlapping(15)
    ->runInBackground();

/*
|--------------------------------------------------------------------------
| تولید محتوا — صفِ ۱۴۰۵
|--------------------------------------------------------------------------
| ⚠️ تا شهریور ۱۴۰۵ این‌جا **دو** فرمان بود که هر دو به برنامه‌های تمام‌شده
| اشاره می‌کردند: `plan.php` هر ۱۰۲ موضوعش مصرف شده بود. یعنی کرون هر روز
| سرِ ساعت اجرا می‌شد، «همهٔ مقاله‌های برنامه ساخته شده‌اند ✓» می‌گفت، با کدِ
| خروجیِ **موفق** برمی‌گشت، و بلاگ از ۲۵ مرداد هیچ مطلبِ تازه‌ای نگرفت.
|
| هیچ خطایی، هیچ لاگی، ضربانِ کرون سبز. تنها نشانه‌اش `lastmod`ِ ثابت در
| نقشهٔ سایت بود که کسی نگاه نمی‌کند. **صفِ خالی مثلِ کرونِ مرده به‌نظر
| نمی‌رسد** — به‌نظرِ کارِ تمام‌شده می‌رسد.
|
| برای همین چهار برنامه این‌جاست، نه یکی: وقتی یکی ته بکشد، بقیه ادامه
| می‌دهند و افتِ آهنگِ انتشار در `/admin/calendar` دیده می‌شود.
|
| ترتیب و ساعت‌ها عمدی‌اند: `docs-plan` اولِ صف است چون ۶۱ موضوعِ نیمه‌کارهٔ
| قبلی را دارد و رها کردنشان یعنی بخش‌های ناقص در `/docs`.
|
| نرخِ تولید (۴ تا ۵ در روز) از نرخِ انتشار (۲ تا ۵) بیشتر است، و این عمدی
| است: `ContentCalendar` سقفِ روزانه را نگه می‌دارد، پس تولیدِ جلوتر فقط
| یعنی پیش‌نویس‌ها زودتر آماده‌اند. حاشیه لازم است چون هر تماسِ ناموفقِ
| هوش مصنوعی یک موضوع را رد می‌کند.
*/

// موضوع‌های جامانده از برنامهٔ پایگاه دانشِ قبلی — اول اینها تمام شوند
Schedule::command('content:generate --limit=1 --plan=docs-plan')
    ->dailyAt('09:20')
    ->withoutOverlapping(30);

// بلاگ ۱۴۰۵ — بیشترین سهم، چون ورودیِ ترافیکِ جستجو از این‌جاست
Schedule::command('content:generate --limit=2 --plan=blog-1405')
    ->dailyAt('09:40')
    ->withoutOverlapping(30);

/*
| حسابرسیِ رمزارز — هفتگی، و **فقط وقتی پروندهٔ باز هست** صدا می‌کند.
|
| 🔴 چرا هفتگی و نه روزانه: هر اجرا برای هر آدرس یک استعلامِ TronGrid
| می‌زند (سهمیهٔ عمومی). حفره از سمتِ کد بسته شده و این فقط تورِ ایمنی
| است؛ تورِ ایمنی لازم نیست هر روز کشیده شود.
|
| ⚠️ `--notify` یعنی سکوت وقتی همه‌چیز سالم است. گزارشِ هفتگیِ «چیزی نبود»
| از هفتهٔ دوم خوانده نمی‌شود و آژیرِ واقعی را هم بی‌اثر می‌کند.
*/
Schedule::command('crypto:audit --days=60 --notify')
    ->weeklyOn(6, '05:30')
    ->withoutOverlapping(60);

// دلار آمریکا (شخص)، یورو حواله و تتر از نوسان، سپس قیمت محصولات — هر ۶ ساعت.
Schedule::command('fx:dollar')
    ->everySixHours()
    ->runInBackground()
    ->withoutOverlapping(45);

// پایگاه دانش ۱۴۰۵ — راهنمای عملیاتیِ مشتری
Schedule::command('content:generate --limit=1 --plan=kb-1405')
    ->dailyAt('14:00')
    ->withoutOverlapping(30);

// مستنداتِ مرجع ۱۴۰۵
Schedule::command('content:generate --limit=1 --plan=docs-1405')
    ->dailyAt('16:40')
    ->withoutOverlapping(30);

// Prepare scheduled posts ahead of their original slot. Shared, persistent USD limits.
Schedule::command('content:translate-missing --all-locales --limit=6')
    ->everyFiveMinutes()
    ->runInBackground()
    ->withoutOverlapping(90);

// صدور تمدید هر ۱۵ دقیقه؛ هر دو فرمان صدور فاکتور را با قفل مشترک انجام می‌دهند.
Schedule::command('services:renew-due')
    ->everyFifteenMinutes()
    ->withoutOverlapping(45);

// چرخهٔ تمدید: یادآوریِ ۷/۳/۱ روز، تعلیقِ خودکارِ فاکتورِ پرداخت‌نشده و اعلانِ
// پایانِ مهلتِ ۳۰ روزه به مدیر. این فرمان هم فاکتورِ جاافتاده را ایجاد می‌کند.
// سررسیدِ تاریخ‌محور تا پایان همان روز به وقت تهران معتبر است.
Schedule::command('services:lifecycle')
    ->everyFiveMinutes()
    ->withoutOverlapping(45);

// Only newly settled renewals enter the durable journal. Keep the independent read-only watch.
Schedule::call(fn () => app(\App\Services\Billing\RcWorker::class)->run())
    ->name('licenses:paid-fulfilment')->everyMinute()->withoutOverlapping(10);

Schedule::command('aeza:paid-renewals')->everyMinute()->withoutOverlapping(10);

Schedule::command('aeza:renewal-watch')
    ->everyThirtyMinutes()
    ->withoutOverlapping(25);

/*
| پیش‌فاکتورِ سفارشِ پرداخت‌نشده بعد از ۷۲ ساعت لغو می‌شود.
|
| کارفرما: «بعداً دوباره سفارش بدهد اگر خواست، چون قیمت‌ها نوسان دارد.» بهای
| تمام‌شدهٔ ما یورویی است و پیش‌فاکتورِ هفتهٔ پیش می‌تواند زیرِ قیمتِ خرید باشد.
|
| 🔴 فاکتورِ **تمدید** هرگز لمس نمی‌شود — آن سرویسِ زندهٔ مشتری را نگه می‌دارد و
| لغوش یعنی قطعِ سرویسی که پول داده. جداکننده وضعیتِ خودِ سرویس است
| (`pending` در برابرِ `active`)، نه نوعِ فاکتور.
|
| ⚠️ ساعتی و نه دقیقه‌ای: کارِ پولی هرچه کم‌تکرارتر، جای اشتباهش کمتر. مهلت
| ۷۲ ساعت است، پس تأخیرِ یک‌ساعته هیچ‌چیز را عوض نمی‌کند.
*/
Schedule::command('invoices:expire-orders')
    ->hourlyAt(15)
    ->withoutOverlapping(30);

/*
| اجارهٔ ماهانهٔ سرورها در دفترِ مالی.
|
| 🔴 چرا **روزانه** و نه ماهانه: هر سرور روزِ صورت‌حسابِ خودش را دارد، و اجرای
| روزانه یعنی هر کدام دقیقاً در روزِ خودش ثبت شود. اجرای ماهانه یا زود ثبت
| می‌کرد (اجاره‌ای که هنوز سررسید نشده) یا دیر (با نرخِ ارزِ چند هفته بعد).
|
| ⚠️ دوباره‌اجرا بی‌خطر است: کلیدِ یکتای (kind, category, period, ref_id) در
| دیتابیس نشسته، پس ۳۰ اجرای ماه فقط یک ردیف می‌سازد.
|
| ⚠️ ۰۶:۴۰ بعد از `cloud:sync --prices` (۰۵:۴۰) است تا نرخِ ارزِ همان روز تازه
| شده باشد — ردیفی که ثبت می‌شود نرخِ روزِ ثبت را برای همیشه نگه می‌دارد.
*/
Schedule::command('servers:post-rent')
    ->dailyAt('06:40')
    ->withoutOverlapping(10);

/*
| ضربانِ کرون — هر دقیقه یک مهرِ زمانی می‌نویسد. بدونِ این، وقتی سفارشی تحویل
| نمی‌شود هیچ راهی نبود بفهمیم «کرونِ سرور اصلاً اجرا می‌شود یا نه» و ساعت‌ها
| دنبالِ باگِ کد می‌گشتیم در حالی که مشکل نبودنِ کرون بود.
|
| 🔴 در **فایل** می‌نویسد، نه در کش. قبلاً `cache()->put(...)` بود و کش روی
| دیتابیس است — یعنی همان دیتابیسی که وقتی می‌مُرد، کرون هم می‌مُرد. ضربانی که
| با بیمار می‌میرد، به هیچ دردی نمی‌خورد: دقیقاً در لحظه‌ای که باید فریاد بزند
| «کرون نمی‌دود»، خودش هم بی‌صدا می‌شد.
|
| ⚠️ `withoutOverlapping` عمداً برداشته شد: یک `file_put_contents` میکروثانیه‌ای
| هرگز هم‌پوشانی نمی‌کند، و آن قفل خودش یک وابستگیِ دیگر بود.
*/
Schedule::call(fn () => File::put(
    storage_path('app/'.SystemHealth::HEARTBEAT),
    now()->toDateTimeString(),
))
    ->everyMinute()
    ->name('cron-heartbeat');

// Read-only owner dashboard. Reuse the existing scheduler and keep the tick off the billing path.
Schedule::command('radar:collect --active')
    ->name('servernet-radar')
    ->everyMinute()
    ->when(static fn () => is_file(storage_path('app/private/servernet-radar/enabled')))
    ->withoutOverlapping(3)
    ->runInBackground();

/*
| نگهبانِ سلامت — هر ۱۵ دقیقه می‌پرسد «آیا خودکارسازی واقعاً کار می‌کند؟» و اگر
| نه، به مدیر خبر می‌دهد.
|
| 🔴 چرا لازم است: الگویِ تکرارشوندهٔ این پروژه «شکست نمی‌خورد، فقط اتفاق
| نمی‌افتد» است — دامنه‌ای که ثبت نمی‌شود، سرویسی که تحویل نمی‌شود، کرونی که
| نمی‌دود. همه با کدِ ۲۰۰ و بی‌هیچ خطایی. تنها راهِ دیدنشان، پرسیدنِ فعالانه است.
*/
Schedule::command('system:health')
    ->everyFifteenMinutes()
    ->when(fn () => ! \App\Services\Notify\BaleManagerPolicy::enabled())
    ->withoutOverlapping(30);

// Owner-selected cadence. Same watchdog and persisted incident state.
Schedule::command('system:health')
    ->everyThirtyMinutes()
    ->when(fn () => \App\Services\Notify\BaleManagerPolicy::enabled())
    ->withoutOverlapping(30);

Schedule::command('bale:manager-digest')
    ->dailyAt('09:00')->timezone('Asia/Tehran')
    ->when(fn () => \App\Services\Notify\BaleManagerPolicy::enabled())
    ->withoutOverlapping(30);

// صفِ تحویلِ سرویس — سرویس‌هایِ پرداخت‌شده که منتظرِ ساختِ خودکار روی سرورند.
// هر دقیقه، جدا از درخواستِ پرداخت (تماسِ WHM نباید وب‌هوکِ درگاه را کند کند).
// ⚠️ قفل روی ۱۵ دقیقه است نه ۱۰: بودجهٔ `createacct` در کرون تا ۱۸۰ ثانیه
// می‌رود و همان عدد در `ProvisioningService` هم مرزِ «قفلِ کهنه» است. قفلی
// کوتاه‌تر از بدترین‌حالتِ اجرا یعنی نمونهٔ دوم وسطِ کارِ نمونهٔ اول شروع شود.
Schedule::command('cloud:recover-gpu-delivery')
    ->everyMinute()
    ->withoutOverlapping(15);

// Advance unpaid GPU capacity intents independently of delivery recovery.
Schedule::command('cloud:advance-gpu-capacity')
    ->everyMinute()
    ->withoutOverlapping(15);

Schedule::command('provision:run')
    ->everyMinute()
    ->withoutOverlapping(15);

/*
| وارسیِ «تحویل ناموفق» با خودِ سرور — نیمهٔ خوددرمانِ رخدادِ zhina.shop.
|
| 🔴 مشتری هاست خرید، `createacct` از بودجهٔ زمانی رد شد، WHM حساب را **ساخت**،
| و ما به مشتریِ پول‌داده گفتیم تحویل ناموفق بوده و می‌تواند لغو کند و پولش را
| پس بگیرد. علتِ ریشه‌ای تایم‌اوت نبود؛ این بود که بعد از شکست هیچ‌وقت دوباره از
| سرور نمی‌پرسیدیم.
|
| ⚠️ عمداً `failed` به `provision:run` **اضافه نشد**. آن کرون مسیرِ ابری را هم
| می‌راند و آن‌جا تلاشِ دوباره یعنی خریدِ سرورِ دوم با پولِ واقعی. این فرمان
| برای WHM/Plesk از استعلام خواندنی آغاز می‌کند؛ برای Storage Box نیز نام قطعی
| و مهرِ ثبت‌شده پیش از POST اجازهٔ خرید تکراری نمی‌دهد و تلاش نیمه‌تمام را
| می‌پذیرد یا تکمیل می‌کند.
|
| هر ۵ دقیقه کافی است — مشتری در این فاصله «در حالِ آماده‌سازی» می‌بیند، نه خطا.
*/
Schedule::command('provision:verify-failed')
    ->everyFiveMinutes()
    ->withoutOverlapping(15);

/*
| کارهای سنگینِ کنسولِ بلهٔ مدیر — تأییدِ رسید و خاتمهٔ سرویس.
|
| 🔴 چرا صف و نه اجرای مستقیم در وب‌هوک: تأییدِ رسید زنجیرهٔ `applyPaid` را راه
| می‌اندازد (تسویه، فعال‌سازی، صفِ تحویل که ممکن است سرورِ واقعی بخرد) و خاتمه
| با زیرساخت تماس می‌گیرد. هیچ‌کدام در مهلتِ وب‌هوکِ بله جا نمی‌شوند، و ردشدن
| از آن مهلت یعنی بله همان آپدیت را دوباره می‌فرستد — یعنی کارِ پولی **دو بار**.
|
| هر دقیقه، چون کارفرما جلوی گوشی منتظرِ نتیجه است.
*/
Schedule::command('bale:work')
    ->everyMinute()
    ->withoutOverlapping(5);

/*
| پایشِ واریزیِ رمزارز — تنها راهی که می‌فهمیم پول رسیده.
|
| 🔴 بی‌این خط، مشتری پول می‌فرستد و **هیچ اتفاقی نمی‌افتد**: نه فاکتور تسویه
| می‌شود نه سرویس فعال. دقیقاً همان تلهٔ «قابلیت ساخته شد ولی هیچ‌کس صدایش
| نمی‌زند» که در این پروژه سه بار تکرار شده (تمدیدِ دامنه، تحویلِ ابری، صفِ
| ثبت). درگاهِ رمزارز وب‌هوک ندارد — خودمان باید بپرسیم.
|
| هر دقیقه، چون مهلتِ پرداخت ۲۰ دقیقه است و مشتری منتظرِ صفحه نشسته.
*/
Schedule::command('crypto:watch')
    ->everyMinute()
    ->withoutOverlapping(5);

/*
| اسنپ‌پی — پیگیریِ سفارش‌های نیمه‌کاره.
|
| 🔴 مستنداتِ اسنپ‌پی این را **اجباری** کرده: «پیاده‌سازی سرویس Get Payment
| Status … به صورت خودکار در کد به دلیل عدم مغایرت بین اسنپ‌پی و پذیرنده
| الزامی می‌باشد.»
|
| مشتری وسطِ بازگشت مرورگر را می‌بندد، یا verify تایم‌اوت می‌خورد، یا settle
| نصفه می‌مانَد. در هر سه حالت پول از حسابِ مشتری کم شده و سفارش نزدِ ما
| معلق مانده — بی‌آنکه خطایی تولید شود.
|
| هر پنج دقیقه بس است: خودِ فرمان سفارشِ تازه‌تر از ۱۰ دقیقه را دست نمی‌زند،
| چون کاربرش احتمالاً هنوز روی صفحهٔ اسنپ‌پی نشسته.
*/
Schedule::command('snapppay:reconcile')
    ->everyFiveMinutes()
    ->withoutOverlapping(10);

/*
| صفِ ثبتِ دامنه — دامنه‌هایِ پرداخت‌شده که منتظرِ ثبت نزدِ رجیسترارند.
|
| 🔴 این خط یک بار **جا افتاد** و نتیجه‌اش دقیقاً همان تلهٔ سه‌بار-تکرارشدهٔ این
| پروژه بود: `PaymentService` پرچمِ `provision_status='pending'` را می‌زد، کامنتش
| هم می‌گفت «کرونِ domains:provision کارِ واقعی را می‌کند»، ولی آن کرون هرگز ثبت
| نشده بود. مشتری پول می‌داد، فاکتور «پرداخت‌شده» می‌شد، و دامنه تا ابد در صف
| می‌مانْد — بی‌خطا، بی‌لاگ، با کدِ ۲۰۰.
|
| ⚠️ افزودنِ فرمانِ تازه کافی **نیست**؛ تا این‌جا ثبت نشود اجرا نمی‌شود. هر مسیرِ
| تحویلِ تازه‌ای که ساختی، همین‌جا را هم به‌روز کن.
*/
Schedule::command('domains:provision')
    ->everyMinute()
    ->withoutOverlapping(10);

/*
| صفِ **تمدیدِ** دامنه — دامنه‌هایی که فاکتورِ تمدیدشان پرداخت شده.
|
| ⚠️ صفش با `domains:provision` بی‌اشتراک است (`active` در برابرِ `pending`)،
| پس یک دامنه هرگز هم‌زمان ثبت و تمدید نمی‌شود.
*/
Schedule::command('domains:renew')
    ->everyMinute()
    ->withoutOverlapping(10);

/*
| چرخهٔ عمرِ دامنه — فاکتورِ تمدید، یادآوریِ ۷/۳/۱ روز، و علامتِ انقضا.
|
| 🔴 این خط نبودنش یعنی **هر دامنه‌ای که فروختیم یک سال بعد بی‌صدا منقضی
| می‌شد**: `DomainRegistrar::renew()` نوشته و تست شده بود ولی هیچ فراخوانی
| نداشت، و دو کرونِ تمدیدِ موجود فقط جدولِ `services` را می‌خوانند در حالی که
| خریدِ دامنه اصلاً `Service` نمی‌سازد. پنل هم به مشتری می‌گفت «پیش از سررسید
| فاکتور صادر می‌شود» — یک اطمینانِ دروغ.
|
| ⚠️ ساعت UTC است → ۰۸:۰۰ UTC ≈ ۱۱:۳۰ تهران. بعد از `services:lifecycle`
| گذاشته شده تا اعلان‌های روز پشتِ سرِ هم بروند نه هم‌زمان.
*/
Schedule::command('domains:lifecycle')
    ->dailyAt('08:00')
    ->withoutOverlapping(45);

/*
| هیچ دامنه‌ای برای همیشه در صفِ دستی نمی‌مانَد.
|
| 🔴 قاعدهٔ کارفرما: «یا کنسل بشه پولش به مشتری برگرده، یا ثبت بشه.» تا امروز
| `provision_status='manual'` یک حالتِ **پایانی** بود: پول گرفته شده، دامنه ثبت
| نشده، و منتظرِ کاری از یک آدم که ممکن است هرگز نیاید.
|
| ⚠️ ساعتی و نه دقیقه‌ای: این فرمان **پول برمی‌گرداند**، و کارِ پولی هرچه
| کم‌تکرارتر، جای اشتباهش کمتر. مهلتش هم ۲۴ ساعت است، پس تأخیرِ یک‌ساعته
| هیچ‌چیز را عوض نمی‌کند.
|
| ⚠️ عمداً **بعد از** `domains:provision` در همان ساعت نیست و فاصله دارد: اگر
| هم‌زمان بدوند، ممکن است دامنه‌ای را لغو کند که همان لحظه در حالِ ثبتِ موفق
| است. دقیقهٔ ۴۰ انتخاب شد تا از هر دو کرونِ دیگر دور باشد.
*/
Schedule::command('domains:resolve-stuck')
    ->hourlyAt(40)
    ->withoutOverlapping(30);

/*
| پیگیریِ انتقالِ دامنه — فقط می‌خوانَد، هرگز چیزی سفارش نمی‌دهد.
|
| ⚠️ هر ۳ ساعت و نه هر دقیقه: انتقالِ gTLD روزها طول می‌کشد و پرسیدنِ
| دقیقه‌ای هیچ‌چیز را زودتر نمی‌کند، فقط سهمیهٔ حسابی را می‌سوزاند که یک بار
| به‌خاطرِ تماسِ زیاد علامت خورده است. خودِ فرمان هم فاصلهٔ ۱۸۰ دقیقه‌ای
| به‌ازای **هر دامنه** دارد، پس دو لایه محافظ هست.
|
| ⚠️ دقیقهٔ ۵۰ انتخاب شد تا با `domains:resolve-stuck` (۴۰) و
| `domains:price-book` (سرِ ساعت) هم‌زمان نشود.
*/
Schedule::command('domains:transfer-poll')
    ->everyThreeHours(50)
    ->withoutOverlapping(30);

/*
| پیش‌فاکتورِ پرداخت‌نشده پس از مهلت لغو می‌شود.
|
| ⚠️ ساعتی و نه دقیقه‌ای: مهلت ۴۸ ساعت است، پس دقتِ یک ساعت کاملاً کافی است و
| اجرای دقیقه‌ای فقط یک کوئریِ بی‌فایده در هر دقیقه اضافه می‌کند.
|
| ⚠️ دقیقهٔ ۲۵ عمداً از `domains:resolve-stuck` (۴۰) و `domains:transfer-poll`
| (۵۰) و کارهای سرِ ساعت فاصله دارد.
|
| 🔴 این فرمان **هرگز** فاکتورِ تمدیدِ سرویسِ زنده یا فاکتوری با رسیدِ بانکیِ
| در انتظار را لغو نمی‌کند؛ دلیلِ هرکدام در خودِ کلاس نوشته شده.
*/
Schedule::command('invoices:expire')
    ->hourlyAt(25)
    ->withoutOverlapping(20);

// The six-hour fx:dollar job refreshes the complete domain catalogue after Navasan.
// Avoid a separate three-hour run with a different FX snapshot.

/*
| هرسِ استعلام‌های منقضی — هر جستجو تا ۶۴ ردیف با JSONِ خامِ رجیسترار
| می‌سازد و هیچ‌کس پاکشان نمی‌کرد (ممیزیِ شهریور ۱۴۰۵). استعلامِ ارجاع‌شده
| از ردیفِ دامنه هرگز پاک نمی‌شود — سندِ قیمتِ لحظهٔ فروش است.
*/
Schedule::command('domains:prune-quotes')
    ->dailyAt('04:40')
    ->withoutOverlapping(30);

/*
| قراردادِ امضانشدهٔ رجیستری را **پیش از** فروش پیدا کن، نه بعد از شکستِ ثبت.
|
| 🔴 رخداد: مشتری `partolastik.com` را خرید، پول رفت، و ثبت شکست خورد چون
| قراردادِ `.com` در حسابِ ما امضا نشده بود. `TldGate` جلوی مشتریِ **دوم** را
| می‌گیرد، ولی هنوز یک نفر باید اول ضرر کند. این کرون آن یک نفر را هم حذف می‌کند.
|
| ⚠️ روزی **یک** تماس. حسابِ ما یک بار به‌خاطرِ تماسِ زیاد از آی‌پیِ ایران علامت
| خورده؛ این فرمان عمداً کم‌بسامد است. اعلان هم فقط روی **تغییرِ** وضعیت می‌رود
| (همان قاعدهٔ `SystemHealth`) — پیامِ روزانهٔ تکراری از هفتهٔ دوم خوانده نمی‌شود.
|
| ⚠️ ۰۶:۲۰ UTC عمداً از `domains:lifecycle` (۰۸:۰۰) و `cloud:sync --prices`
| (۰۵:۴۰) فاصله دارد تا اعلان‌های صبح روی هم نیفتند.
*/
Schedule::command('domains:check-contracts')
    ->dailyAt('06:20')
    ->withoutOverlapping(30);

// پی‌گیریِ سرورهای ابریِ در حالِ آماده‌سازی + بستنِ سفارش‌های نیمه‌کاره.
// ⚠️ بی‌این، سفارشِ دومرحله‌ایِ زیرساختِ دوم برای همیشه روی `order:…` می‌مانَد و
// مشتری سرورِ پول‌داده‌اش را نه IP دارد نه می‌تواند مدیریت کند.
Schedule::command('cloud:sync-instances')
    ->everyMinute()
    ->withoutOverlapping(10);

Artisan::command('cloud:observe-suspensions', function () {
    $this->line((string) app(\App\Services\Cloud\CloudSuspensionAudit::class)->tick());
});
Schedule::command('cloud:observe-suspensions')->everyMinute()->withoutOverlapping(5)->runInBackground();

// Operator receipt only. This command never changes the supplier's switch.
Artisan::command('cloud:record-vpstc-off {service} {parent} {due} {--observed-in-portal}', function () {
    if (! $this->option('observed-in-portal') || ! ctype_digit((string) $this->argument('service'))) { return 1; }
    return app(\App\Services\Cloud\CloudSuspensionAudit::class)->recordOff(
        (int) $this->argument('service'), (string) $this->argument('parent'), (string) $this->argument('due')) ? 0 : 1;
});

// واحد کسر همچنان یک ساعت است؛ رسیدگی هر پنج دقیقه تأیید قطع/وصلِ
// غیرهم‌زمان و اتمام اعتبار را تا ساعت بعد معطل نمی‌گذارد.
// idempotent است (claimِ اتمی روی last_metered_at)، پس اجرای دوباره در یک ساعت
// دوبار کسر نمی‌کند. withoutOverlapping هم لایهٔ دوم.
Schedule::command('cloud:meter')
    ->everyFiveMinutes()
    ->withoutOverlapping(45);

// 🔴 صفِ «مشتری بسته، زیرساخت تأیید نکرده».
//
// وقتی حذفِ سرور نزدِ زیرساخت شکست بخورد، صورت‌حسابِ مشتری همان لحظه بسته
// می‌شود (وضعیتِ مرده) ولی ماشین شاید هنوز زنده باشد و اجاره‌اش پای ما. تنها ردِ
// قبلی یک ستونِ `last_error` بود که کسی نمی‌خوانَد. حالا ردیف در
// `provision_status='releasing'` می‌مانَد، این کرون هر ساعت دوباره تلاش می‌کند، و
// `SystemHealth::cloudRelease()` تا بسته‌شدنش قرمز است.
//
// ⚠️ هرگز چیزی نمی‌خرد: پرس‌وجویش روی `Service::DEAD_STATUSES` قفل است.
Schedule::command('cloud:release-retry')
    ->hourly()
    ->withoutOverlapping(30);

// GET-only audit of legacy closed rows; never creates a release or changes money.
Schedule::command('cloud:audit-closed --limit=50')
    ->everyTenMinutes()
    ->withoutOverlapping(10);

// Accepted LightNode deletions are receipt/inventory reads, never another DELETE.
Schedule::command('cloud:release-retry --confirm-pending --limit=25')
    ->everyMinute()
    ->withoutOverlapping(5);

// کاتالوگ و قیمتِ سرورِ ابری — کارفرما: «هر دو روز یک‌بار، ۲ شب، هم قیمت هم
// پکیج‌ها».
//
// ⚠️ ساعت به وقتِ **UTC** است (config/app.php ثابت روی UTC). تهران +۳:۳۰، پس
// «۲ بامدادِ تهران» = ۲۲:۳۰ UTC روزِ قبل. اگر ۰۲:۰۰ UTC می‌گذاشتیم، در تهران
// ۵:۳۰ صبح می‌شد — نه آن چیزی که خواسته شده.
//
// این یک اجرا **هم پکیج‌ها را می‌آورد هم قیمت‌ها را بازمحاسبه می‌کند**:
// `cloud:sync` مشخصات و بهایِ تمام‌شده را تازه می‌کند و در همان گذر قیمتِ فروش
// را با نرخِ روزِ یورو می‌سازد. پس یک کرون کافی است، نه دو.
Schedule::command('cloud:sync')
    ->cron('30 22 */2 * *')
    ->withoutOverlapping(60);

// Supplier pagination belongs in CLI, outside the web worker's 30-second budget.
// Reuse the existing scheduler; no new host cron or database queue is needed.
// Recovery never buys or bills: independent backoff for rejected catalogue/FX reads.
Schedule::command('cloud:recover-sales')->everyFiveMinutes()->runInBackground()->withoutOverlapping(30);
// Keep slow account probes separate from catalogue repair and customer provisioning.
Schedule::command('araz:infra-watch')->everyFiveMinutes()->runInBackground()->withoutOverlapping(15);

Schedule::command('cloud:refresh-requested')
    ->everyMinute()
    ->runInBackground()
    ->withoutOverlapping(10);

// بازمحاسبهٔ پشتیبانِ قیمت محصولات — روزانه با بهای تازه برای زیرساخت غیرِیورویی.
// جدا از سینکِ کامل است چون نرخِ ارز روزانه می‌جنبد ولی مشخصاتِ پلن‌ها ماه‌ها
// ثابت می‌مانند؛ بی‌این، قیمتِ تومانی تا سینکِ بعدی کهنه می‌ماند.
// fx:dollar هر ۶ ساعت نرخ‌ها و قیمت‌ها را همگام می‌کند؛ این اجرا پشتیبان روزانه است.
Schedule::command('cloud:sync --prices')
    ->dailyAt('05:40')
    ->runInBackground()
    ->withoutOverlapping(45);

// GPU tariffs are in USD. Refresh their currency conversion and availability
// separately; the general catalog's two-day cadence is too slow for new sales.
// Refresh stable Ollama metadata only; never restart existing customer groups.
Schedule::command('cloud:ollama-refresh')->hourly()->runInBackground()->withoutOverlapping(10);

Schedule::command('cloud:sync --provider=salad')
    ->hourlyAt(15)
    ->withoutOverlapping(15);

// The physical GPU catalog has its own read-only scoped refresh; a partial
// response never retires or reprices unrelated Robot/Auction products.
Schedule::command('cloud:sync-dedicated-gpu')
    ->hourlyAt(35)
    ->runInBackground()
    ->withoutOverlapping(20);

// نرخِ سرویس‌های ساعتی باید خودکار با قیمتِ تازهٔ کاتالوگ بالا بیاید؛ وگرنه
// فاصلهٔ بینِ تغییرِ بهای زیرساخت و اجرای دستیِ مدیر، ضررِ نقدیِ ساعتی است.
// دقیقه‌های ۰۵/۲۰/۳۵/۵۰ عمداً پنج دقیقه بعد از سینک‌های :۰۰/:۱۵/:۳۰/:۴۵ است:
// Salad در :۱۵، سینکِ کامل در :۳۰ و قیمتِ روزانه در ۰۵:۴۰ تازه می‌شوند، پس
// همین اجرا به‌ترتیب در :۲۰، :۳۵ و ۰۵:۵۰ نرخِ مشتری را فقط رو به بالا اصلاح
// می‌کند. اجرای تکراری بی‌اثر است و withoutOverlapping جلوی هم‌پوشانی را می‌گیرد.
Schedule::command('cloud:hourly-reprice --apply')
    ->cron('5,20,35,50 * * * *')
    ->withoutOverlapping(10);

// ممیزیِ مالی حالا تورِ ایمنیِ اتوماسیون است: اگر ردیفِ پلن پیدا نشد یا اجرای
// اصلاح شکست خورد، اعلانِ بله/ایمیل همچنان ضرر را گزارش می‌کند.
Schedule::command('cloud:hourly-audit --notify')
    ->dailyAt('06:05')
    ->withoutOverlapping(30);

// اسکنِ ناوگان — عکسِ روزانهٔ «چه ماشین‌هایی داریم و کدامشان درآمد ندارند».
//
// 🔴 چرا کرون لازم است در حالی که دکمهٔ دستی هم روی /admin/fleet هست: «چند روز
// است این ماشین رها شده» از **فاصلهٔ بینِ دو اسکن** درمی‌آید. اگر فقط وقتی
// اسکن شود که مدیر می‌رود سراغش، اولین اسکنِ هر ماشین همان روزِ کشفش است و
// عددِ ضرر همیشه صفر می‌مانَد — یعنی گران‌ترین ستونِ آن صفحه بی‌معنا می‌شود.
//
// ⚠️ فقط می‌خوانَد و در `infra_assets` می‌نویسد؛ هیچ سروری حذف نمی‌کند و هیچ
// سرویسی را نمی‌بندد. اگر جدول هنوز ساخته نشده باشد بی‌صدا و با کدِ موفق
// برمی‌گردد، تا سروری که مهاجرت نخورده هر روز ایمیلِ شکست نفرستد.
//
// دقیقهٔ ۵۰ هر ساعت: شناسایی منابع بی‌صاحب تا نوبت روز بعد عقب نمی‌افتد.
Schedule::command('fleet:scan')
    ->cron('10,50 * * * *')
    ->when(fn () => (int) now('UTC')->format('i') === 50 || \App\Services\Cloud\FleetScanner::robotRecoveryDue())
    ->withoutOverlapping(30);

// یادآوریِ روزانهٔ تقویم به مدیر (بله + ایمیل).
//
// ساعت به وقتِ **UTC** است — قاعدهٔ ثابتِ این پروژه. ۰۴:۳۰ UTC یعنی حدودِ
// ۰۸:۰۰ صبحِ تهران: اولِ روزِ کاری، نه نیمه‌شب.
//
// ⚠️ فرمان خودش وقتی چیزی نباشد **ساکت** می‌ماند و گلوگاهِ روزانه دارد، پس
// اجرای روزانه پیامِ تکراری نمی‌سازد. کلِ منطقِ «آیا ارزشِ گفتن دارد» داخلِ
// خودِ فرمان است، نه در این زمان‌بندی.
Schedule::command('calendar:remind')
    ->dailyAt('04:30')
    ->withoutOverlapping(30);

/*
|--------------------------------------------------------------------------
| هدیهٔ تولد
|--------------------------------------------------------------------------
| ۰۵:۰۰ UTC ≈ ۸:۳۰ صبحِ تهران — تبریکِ تولد باید صبح برسد، نه نیمه‌شب.
|
| 🔴 خودِ فرمان دو کار می‌کند و فقط یکی‌شان پشتِ کلیدِ روشن/خاموش است:
| هدیهٔ تازه فقط با `birthday.enabled` می‌رود، ولی بازپس‌گیریِ هدیه‌های
| منقضی **همیشه** می‌دود. اگر هر دو پشتِ یک کلید بودند، خاموش‌کردنِ برنامه
| یعنی اعتبارهای وعده‌داده‌شده تا ابد روی حساب‌ها می‌ماندند.
|
| ⚠️ روزِ تولد شمسی و به وقتِ تهران حساب می‌شود (`config/app.timezone` عمداً
| UTC است)، پس این ساعت را به بعد از نیمه‌شبِ UTC نبر.
*/
Schedule::command('birthday:gift')
    ->dailyAt('05:00')
    ->withoutOverlapping(30);
/*
|--------------------------------------------------------------------------
| موتورِ جذبِ مشتریِ خارجی
|--------------------------------------------------------------------------
| زنجیره عمداً چهار تکه است و هر تکه جدا اجرا می‌شود:
|
|   discover → enrich → queue → send        و به‌موازاتش: inbox
|
| چرا جدا: هر تکه سرعت و ریسکِ متفاوتی دارد. `enrich` چند تماسِ HTTP و یک
| تماسِ مدل به ازای هر سرنخ می‌زند (کُند و گران)، `send` باید آهسته و پراکنده
| باشد، و `inbox` باید **سریع** باشد چون تنها چیزی است که فالوآپِ اشتباه را
| متوقف می‌کند. اگر همه در یک فرمان بودند، کندیِ یکی، فوریتِ دیگری را می‌خورد.
|
| 🔴 هیچ‌کدام بدونِ `CRM_AUTOPILOT=true` ایمیلی بیرون نمی‌فرستند. سه‌تای اول
| فقط می‌نویسند و در پنل می‌گذارند؛ `crm:send` با خلبانِ خاموش بی‌صدا برمی‌گردد.
*/

// کشفِ سرنخِ تازه — روزی یک‌بار کافی است، بیشترش فقط سهمیهٔ Places را می‌سوزاند.
Schedule::command('crm:discover')
    ->dailyAt('04:20')
    ->when(fn () => filled(config('crm.discovery.places_key')))
    ->withoutOverlapping(60);

// ممیزیِ سایت + یافتنِ نشانی + مشاهده. سنگین‌ترین تکه، پس دسته‌های کوچک و مکرر.
Schedule::command('crm:enrich --limit=5')
    ->hourly()
    ->withoutOverlapping(45);

// نوشتنِ پیامِ سرنخ‌های سررسیده. پیش از پنجرهٔ ارسال اجرا می‌شود تا صف پر باشد.
Schedule::command('crm:queue --limit=10')
    ->dailyAt('04:50')
    ->withoutOverlapping(45);

/*
| تخلیهٔ صف — ساعتی، و خودِ فرمان پنجرهٔ زمانی و سقفِ روزانه را چک می‌کند.
|
| ⚠️ `withoutOverlapping(20)` و نه بیشتر: این فرمان بینِ ارسال‌ها عمداً
| ۲۵ تا ۹۵ ثانیه می‌خوابد (الگویِ انسانی)، پس یک اجرا می‌تواند چند دقیقه طول
| بکشد. قفلِ کوتاه یعنی اگر اجرایی بد بمیرد، ساعتِ بعد دوباره راه می‌افتد.
*/
Schedule::command('crm:send')
    ->hourly()
    ->when(fn () => (bool) config('crm.autopilot'))
    ->withoutOverlapping(20);

/*
| خواندنِ جواب‌ها — هر ۱۵ دقیقه.
|
| 🔴 چرا این‌قدر مکرر: بدترین اتفاقِ ممکن این است که کسی جواب بدهد «قیمت چند؟»
| و فالوآپِ خودکارِ «یادآوری» برایش برود. این فرمان تنها چیزی است که جلویش را
| می‌گیرد — و همین‌جا هم هست که «no» به فهرستِ سیاه تبدیل می‌شود.
*/
Schedule::command('crm:inbox --days=5')
    ->everyFifteenMinutes()
    ->when(fn () => filled(config('crm.inbox.host')) && filled(config('crm.inbox.pass')))
    ->withoutOverlapping(20);

/*
|--------------------------------------------------------------------------
| صندوق‌های ایمیلِ مدیریتی — ceo@ · support@ · info@
|--------------------------------------------------------------------------
| دو کارِ جدا، عمداً:
|
|   mailbox:sync   ساعتی — فقط می‌خواند. ارزان است، پس پنل همیشه تازه است.
|   mailbox:digest روزی یک‌بار، اولِ صبح — دسته‌بندی + یک پیام در بله.
|
| اگر یکی بودند، پنل به دورهٔ گزارش گره می‌خورد: یعنی نامه‌ای که ساعت ۹ صبح
| آمده تا فردا صبح در پنل دیده نمی‌شد.
|
| 🔴 نامهٔ سیستمیِ خودمان (موضوع با پیشوندِ `[سرورنت]`) در گزارش نمی‌آید.
| `AdminNotifier` هر رویداد را همان لحظه هم به بله می‌فرستد هم به ایمیلِ مدیر؛
| بدونِ این فیلتر، گزارشِ روزانه فقط تکرارِ چیزهایی می‌شد که قبلاً خوانده شده‌اند
| و ظرفِ یک هفته کسی بازش نمی‌کرد.
*/

/*
| 🔴 `when()` روی هر دو: تا وقتی رمزی در .env نگذاشته‌ای، این کرون‌ها اصلاً
| بیدار نمی‌شوند.
|
| بدونِ این، روی پروداکشن هر ۱۵ دقیقه یک هشدارِ «پیکربندی نشده» در لاگ می‌نشست
| — روزی ۹۶ خط. لاگی که پر از هشدارِ بی‌معنی است، همان لاگی است که روزِ خرابیِ
| واقعی کسی نمی‌خواندش.
*/
Schedule::command('mailbox:sync')
    ->hourly()
    ->when(fn () => filled(config('mailboxes.accounts')))
    ->withoutOverlapping(45);

/*
| ⚠️ ساعت‌ها UTC اند (config/app.php ثابت روی UTC). تهران +۳:۳۰ →
| ۰۴:۳۰ UTC = ۸:۰۰ صبحِ تهران — و همین یک‌بار در روز، بس.
|
| 🔴 قبلاً `30 4,14` بود (صبح و عصر). کاربر صریحاً یک گزارش در روز خواست:
| گزارشی که روزی دو بار بیاید، دومی‌اش خوانده نمی‌شود و اولی را هم بی‌ارزش
| می‌کند. اگر روزی خواستی برش گردانی، بدان که این یک تصمیم بود نه فراموشی.
*/
Schedule::command('mailbox:digest --skip-sync')
    ->cron('30 4 * * *')
    ->when(fn () => filled(config('mailboxes.accounts')))
    ->withoutOverlapping(45);

/*
| بازبینیِ سطحِ نمایندگانِ دامنه.
|
| ⚠️ ۰۴:۱۰ UTC (۷:۴۰ صبحِ تهران) عمداً **پیش از** `domains:lifecycle` (۰۸:۰۰)
| است: فاکتورِ تمدیدی که آن کرون صادر می‌کند باید با سطحِ **امروزِ** نماینده
| ساخته شود، نه سطحِ دیروز. عکسِ این ترتیب یعنی نماینده‌ای که دیشب ارتقا گرفته،
| فاکتورِ صبحش هنوز با تخفیفِ قبلی است — و هیچ‌کس علتش را نمی‌فهمد.
|
| ⚠️ ارتقا در لحظهٔ خرید هم اتفاق می‌افتد و منتظرِ این کرون نمی‌مانَد؛ این‌جا
| فقط جایی است که **تنزل** و بازمحاسبهٔ پنجرهٔ ۱۲ ماهه انجام می‌شود.
*/
Schedule::command('domains:reseller-tiers')
    ->dailyAt('04:10')
    ->withoutOverlapping(30);

/*
|--------------------------------------------------------------------------
| دروازهٔ هفتگیِ لینکِ شکسته — ممیزی ۳ (QA): «۴۰۴ باید در cron بمیرد، نه در
| ممیزیِ سه‌ماهه.»
|--------------------------------------------------------------------------
| جمعه ۰۲:۱۰ UTC (~۵:۴۰ صبحِ جمعهٔ تهران — تعطیل و کم‌ترافیک‌ترین ساعت).
| `links:site` کلِ نقشهٔ سایت را درون-پروسه‌ای رندر می‌کند (سنگین ⇒ ۶۰) و
| `links:content` متنِ پست‌ها را. یافته‌ها با noteOnce به /admin/errors می‌روند
| — همان‌جایی که مدیر واقعاً نگاه می‌کند.
*/
Schedule::command('links:site --scheduled')
    ->cron('10 2 * * 5')
    ->withoutOverlapping(60);

Schedule::command('links:content --scheduled')
    ->cron('40 2 * * 5')
    ->withoutOverlapping(45);

/*
| دروازهٔ انتشار — ممیزی ۶ (QA): «مجموعهٔ رگرسیونِ خودکار، هر شب + هر انتشار».
| ۰۳:۰۰ UTC (۶:۳۰ صبحِ تهران)، بعد از خزندهٔ لینک و قبل از شروعِ روز؛ قرمز ⇒
| noteOnce در /admin/errors. در چک‌لیستِ انتشار هم دستی اجرا می‌شود.
*/
// [managed-dns:start]
/*
|--------------------------------------------------------------------------
| DNSِ مدیریت‌شده v2 — docs/dns/MANAGED-DNS-DESIGN.md §4–§5
|--------------------------------------------------------------------------
|
| پروژه worker صف ندارد؛ این‌ها همان صف‌اند. همه روی نصبی که جدول‌ها/کلیدِ API
| را ندارد بی‌صدا و **موفق** برمی‌گردند (مهاجرتِ تولید دستی است).
*/

// انتشارِ zoneهای در انتظار/ناموفق/در حالِ حذف، با backoffِ هر zone و قفلِ zone
Schedule::command('dns:publish')
    ->everyMinute()
    ->withoutOverlapping(5);

// «منتشر شد» فقط وقتی است که هر دو نیم‌سرور serialِ تازه را با AA بدهند
Schedule::command('dns:check-nodes')
    ->everyTwoMinutes()
    ->withoutOverlapping(5);

// تفویض از دیدِ والد → فعال‌سازی؛ انقضای ادعاهای مالکیتِ کهنه. هرگز چیزی را حذف نمی‌کند.
Schedule::command('dns:check-delegation')
    ->hourly()
    ->withoutOverlapping(30);

// drift میانِ دیتابیس و primary؛ zoneهای یتیم فقط گزارش می‌شوند
Schedule::command('dns:reconcile')
    ->hourlyAt(17)
    ->withoutOverlapping(30);
// [managed-dns:end]
Schedule::command('site:gate --scheduled')
    ->dailyAt('03:00')
    ->withoutOverlapping(150)
    ->runInBackground();

// Hermes owner review; all customer replies require explicit approval.
\Illuminate\Support\Facades\Schedule::command('hermes:support-review')->everyMinute()->withoutOverlapping(45)->name('hermes:support-review');

// Owner-only read-only inventory/cost audit and daily report.
\Illuminate\Support\Facades\Schedule::command('hermes:operations')->hourly()->withoutOverlapping(45)->name('hermes:operations');
\Illuminate\Support\Facades\Schedule::command('hermes:operations --digest')->dailyAt('09:00')->timezone('Asia/Tehran')->withoutOverlapping(45)->name('hermes:operations-digest');

// Update recorded infrastructure/work hourly; official news feeds at most once per six hours.
// Does not process tickets, send messages, invoke a model or change infrastructure.
\Illuminate\Support\Facades\Schedule::command('hermes:knowledge-refresh')->hourlyAt(10)->withoutOverlapping(10)->name('hermes:knowledge-refresh');
// Read-only audit; existing Hermes digest owns owner notifications. No duplicate ticket review.
\Illuminate\Support\Facades\Schedule::command('hermes:business-review')->everyFifteenMinutes()->withoutOverlapping(45)->name('hermes:business-review');

// Owner-authorized incremental traffic settlement; supplier reports can lag actual usage.
Schedule::command('finance:meter-arvan-traffic --apply')
    ->everyFiveMinutes()
    ->timezone('Asia/Tehran')
    ->withoutOverlapping(45)
    ->runInBackground();

// Retry only durable traffic-debit stop intents; independent from the supplier fetch and hourly retention.
Schedule::command('cloud:traffic-credit-guard')
    ->everyMinute()
    ->withoutOverlapping(10)
    ->runInBackground();

// Growth Center uses the existing scheduler; disabled and zero-budget after migration.
\Illuminate\Support\Facades\Schedule::command('growth:run --limit=3')->everyMinute()->withoutOverlapping(15);

Schedule::command('birthday:rewards')->everyMinute()->withoutOverlapping(10);

Schedule::command('marketing:tick')->everyMinute()->withoutOverlapping(10)
    ->appendOutputTo(storage_path('logs/marketing-scheduler.log'));

// Bounded knowledge/receipt supervision; independently paused until explicitly enabled.
\Illuminate\Support\Facades\Schedule::command('hermes:supervise')->hourly()->withoutOverlapping(10);

// Read-only account health/balance refresh. Disabled multi-provider feature makes this a no-op.
Schedule::command('domains:suppliers-probe')->everyFiveMinutes()->withoutOverlapping(5);

// Poll only persisted submissions; never buy, renew, transfer, or repeat a request.
Schedule::command('domains:supplier-reconcile --limit=25')->everyFiveMinutes()->withoutOverlapping(5);

// Sends only a persisted, exact owner-approved paid operation; feature remains off by default.
Schedule::command('domains:supplier-dispatch-approved --limit=10')->everyMinute()->withoutOverlapping(5);
// Infrastructure sales must be checked independently of supplier sync and digest cadence.
Schedule::command('cloud:watch-sales')
    ->everyMinute()
    ->runInBackground()
    ->withoutOverlapping(2);

// Disabled until an operator approves the private UDS and exact current enrollment.
// Guest observations never enter supplier traffic settlement, wallet or power control.
Schedule::command('cloud:observe-arvan --limit=20')
    ->everyMinute()
    ->withoutOverlapping(2);

// Owner-requested coverage alarms remain independent of collection and financial settlement.
Schedule::command('cloud:watch-arvan-monitoring')
    ->everyMinute()
    ->withoutOverlapping(2)
    ->runInBackground();

// Sends only drafts explicitly queued by an administrator; no campaign is created automatically.
Schedule::command('email-marketing:send --limit=25')->everyMinute()->withoutOverlapping(10);

// Opt-in ticket reply outbox; uses the existing scheduler and no second cron.
Schedule::command('browser-push:work --limit=10')
    ->everyMinute()->withoutOverlapping(5)->runInBackground()
    ->when(fn () => \App\Services\Notify\BrowserPush\BrowserPushConfig::configured());
