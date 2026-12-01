# نصب داشبورد وب آراز و مانع نهایی مسیر مرورگر

## نتیجهٔ فعلی

**نصب شد و حفاظت ورود در مبدأ تأیید شد؛ ورود واقعی مالک و پذیرش GUI هنوز معطل مسیر دامنه است.**

کد [PR612](https://github.com/servernetir/server/pull/612)، commit ثابت `17be8546043ab77a87c672bec9f7ed5c5fd6e870`، روی همان VM127 نصب شد. موتور `d923a5eb487a17c0a68801bba9ef0f56c81040a8` و HOME فعلی آراز حفظ شدند. gateway، owner و ops با PIDهای قبلی فعال ماندند. داشبورد مستقل حدود ۱۶۳MB حافظه مصرف می‌کند و پس از راه‌اندازی مجدد سیستم فعال می‌شود.

- مقصد خصوصی داشبورد: `10.10.10.127:9119`؛ سرویس `servernet-hermes-dashboard.service`، کاربر `hermes`.
- مسیر HTTPS: `https://araz.servernet.cloud`، NPM در CT105. گواهی معتبر تا ۱ مارس ۲۰۲۷ و timer تمدید هر دوازده ساعت فعال است؛ آزمون واقعی `certbot renew --dry-run` موفق بود.
- یک کلاینت عمومی OAuth برای callback دقیق پنل ثبت شد. هیچ grant/token تازه‌ای به‌جای رضایت مالک ساخته نشد. scope در ورود فقط `infrastructure:read` است.
- افزونهٔ ورود بومی در `plugins/servernet_dashboard` و فقط برای سرویس dashboard پیکربندی شد؛ IP پراکسی به `dashboard.trusted_proxies` افزوده شد. بازبینی سورس روشن کرد env عمومی uvicorn در این نسخه جای آن را نمی‌گیرد.
- از سرور آلمان با بررسی TLS: `/` به ورود هدایت شد، `/api/config` پاسخ ۴۰۱ داد، ارائه‌دهندهٔ ورود `servernet` بود و مسیر login به مجوزدهی حساب مالک رفت. از NPM نیز کوکی PKCE دارای Secure و HttpOnly مشاهده شد.
- asset و OpenAPI واقعی موتور بخش‌های Skills، Models، Memory و Tools، از جمله نصب/به‌روزرسانی مهارت را نشان می‌دهند. ۵۸ فایل مهارت در HOME فعلی موجود است. مدل پیش‌فرض فعلی Qwen3-235B-A22B-Instruct-2507 با شناسهٔ درگاه سرورنت و base URL درگاه فعلی است. فهرست کامل مدل‌های قابل انتخاب یا دانش حافظه از روی نام فایل‌ها نتیجه گرفته نشد.

## مانع مرورگر و وضعیت DNS

مرورگر متصل کاربر برای اتصال مستقیم به دامنه خطای بسته‌شدن اتصال داد، در حالی که مسیر مستقیم از سرور آلمان موفق بود. آزمایش کوتاه proxy کلادفلر پاسخ plain-text ۴۰۴ داد. این پاسخ با معماری wildcard مستند در `relay/cloudflare/gpu-proxy.js` سازگار است: هر دامنهٔ تازهٔ proxied باید استثنای Worker با مقصد None داشته باشد.

توکن DNS فعلی مجوز Workers Routes و Cloudflare Access را ندارد. هیچ scope تازه، استثنای کلی یا تغییر در Worker مشترک ساخته نشد. برای نگه‌نداشتن دامنه در وضعیت ۴۰۴، رکورد اختصاصی به حالت **DNS-only** و TTL300 برگشت؛ مبدأ `85.9.108.118` است. پنل در مبدأ همچنان پشت ورود مالک قرار دارد.

صفحهٔ ورود کلادفلر در مرورگر کاربر آماده شده است. گام بعد: ورود مالک، مشاهدهٔ مسیرهای واقعی زنده، استثنای دقیق `araz.servernet.cloud/* → None` با حفظ مسیرهای GPU، سپس فعال‌سازی proxy همین رکورد و پذیرش دوباره. پس از آن رضایت عادی OAuth مالک و نمایش واقعی صفحات Skills/Models/Memory باید بررسی شود. این مراحل هنوز موفق معرفی نمی‌شوند.

## شواهد، پشتیبان و بازگشت

- بازبینی مستقل Codex روی `ab95f0756aa5a941315591b3452058653ac8dae1` بدون یافته تمام شد؛ commit بعدی فقط develop هم‌زمان را حفظ کرد. دو job واقعی Incident reliability برای SQLite و MariaDB موفق شدند.
- ۱۰ آزمون آفلاین auth/transport در checkout و دوباره با launcher بومی خود Hermes روی VM موفق بودند. Python سیستم VM فاقد httpx بود؛ آن محیط برای اجرای این آزمون مناسب نیست و بسته‌ای در تولید نصب نشد.
- hash سه فایل نصب‌شده با رسید دقیقاً برابر است. config قبل/بعد: `aa790f5fb5e25a55901e345dc9dcf7adc2c2c94fc1242aeaa846396f85754070` / `1043c5b5b7f9cc1678ae846b06fcc9aa2355226c84f99e8c1f9ca159f720e0f9`.
- بسته و رسید خصوصی VM: `/var/lib/servernet-araz-dashboard/releases/17be8546043ab77a87c672bec9f7ed5c5fd6e870/`؛ backup config در زیرپوشهٔ `backup`، root و mode0600 است. قفل نصب مستقل و پیش‌تصویر config پیش از نوشتن بررسی شدند.
- NPM: فقط loader تازهٔ `custom/http.conf` و vhostهای اختصاصی `custom/servernet-araz` اضافه شدند؛ proxy_hostهای موجود دست‌کاری نشدند. رسید خصوصی در `/var/lib/servernet-araz-dashboard-proxy/17be8546043ab77a87c672bec9f7ed5c5fd6e870/` است. `nginx -t` پیش از هر reload موفق بود.
- برای بازگشت، نخست include اختصاصی دامنه از NPM خارج و syntax/reload شود، سپس فقط dashboard stop/disable شود. فایل تازه فقط با hash رسید حذف و config فقط با تطبیق `config_after` restore شود؛ در صورت تغییر هم‌زمان، افزونه با CLI غیرفعال شود. gateway بله در این عملیات restart نشده است.
- خلاصهٔ تصمیم، شواهد و قدم بعد در Work Receipts خصوصی Brain ثبت شد؛ پاسخ launcher `brain_knowledge=written` بود. هیچ گفتگو، رمز، لاگ خام، مشتری یا محتوای حافظه در گزارش کپی نشد.

این پنل رابط وب موتور موجود است؛ اجرای برنامهٔ مستقل Hermes One یا یکسانی پیکسلی با تصویر مالک ادعا نمی‌شود.
