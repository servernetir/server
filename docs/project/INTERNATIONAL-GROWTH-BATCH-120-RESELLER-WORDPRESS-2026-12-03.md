# رشد بین‌المللی سرورنت — بستهٔ ۱۲۰ نمایندگی وردپرس

تاریخ سنجش: ۱۳ آذر ۱۴۰۵ / ۲۰۲۶-۱۲-۰۳  
شاخهٔ مرجع: `develop`  
SHA مبنا: `1e14fa88cd8fe407b14a470e7157ed7ca4b22771`  
PR منبع: [#705](https://github.com/servernetir/server/pull/705)  
SHA ادغام منبع: `4147d9e57375a3e28c4347bff310e04d5f522dcd`

## محدودهٔ اجراشده

صفحهٔ واقعی و config-driven نمایندگی هاست WordPress در
`website/config/hosting.php` برای `ru`، `az`، `fr` و `ar` تکمیل شد. همان
`pages.hosting`، چهار پلن، شش مزیت، پنج FAQ و ماشین‌حساب سود نسخه‌های
`fa/en/tr` حفظ شده‌اند؛ قالب یا صفحهٔ خلاصهٔ جدا ساخته نشد.

- ۲۱ نقشهٔ زبانی تکمیل شد.
- برای هر زبان جدید ۳۴ مقدار و در مجموع ۱۳۶ مقدار بومی افزوده شد.
- نام پلن‌ها، PIDها، قیمت‌های IRT/EUR و ورودی‌های محاسبه‌گر تغییر نکردند.
- URL، placeholder، HTML و قرارداد عددی نسبت به انگلیسی قفل شد.
- `fa` و `ar` در آزمون `rtl` و پنج زبان دیگر `ltr` هستند.
- آزمون جدید `HostingResellerWordpressLocalizationTest` به workflow پوشش
  ترجمه افزوده شد.

## شواهد آزمون

- آزمون متمرکز: ۳ تست، ۱۳۲۶ assertion، موفق.
- مجموعهٔ کامل رندرهای بررسی‌شده: ۷۱ تست، ۲۷٬۷۰۱ assertion، موفق.
- آزمون جمع مشتری: ۲۰ بررسی `trans_choice` و چهار مقایسهٔ مستقیم فرهنگ‌نامه،
  موفق.
- PHP lint، parse فایل YAML و `git diff --check` موفق.
- هشت آزمون آفلاین gateway/dictionary و plan آفلاین موفق؛ هیچ credential،
  تماس شبکه یا نوشتن تولید رخ نداد.
- اجرای اول GitHub Actions در timeout ثابت ۵۰۰ms آزمون قدیمی gateway متوقف
  شد؛ فقط job شکست‌خورده دوباره اجرا و workflow `Localization coverage`
  با run `46968549805` موفق شد. بررسی‌های مرتبط دیگر از جمله Hosting domain
  connection نیز موفق بودند.

## شمارش تازهٔ پوشش

برابری گروه‌های مرجع مشترک برای هر چهار زبان جدید:

| زبان | گروه کامل | کلید معتبر | کمبود/نامعتبر/اختلاف ساختار |
|---|---:|---:|---:|
| ru | 71/71 | 8330/8330 | 0 |
| az | 71/71 | 8330/8330 | 0 |
| fr | 71/71 | 8330/8330 | 0 |
| ar | 71/71 | 8330/8330 | 0 |

ممیزی config از ۱۷۷۳ نقشهٔ کاندید در ۲۷ فایل، برای هر زبان جدید ۹۹۰ نقشهٔ
باقی‌مانده گزارش کرد؛ قبل از این بسته ۱۰۱۱ بود. سهم `config/hosting.php`
از ۱۰۳ به ۸۲ رسید.

| گروه/فایل باقی‌مانده | ru | az | fr | ar |
|---|---:|---:|---:|---:|
| `config/catalog/services.php` | 174 | 174 | 174 | 174 |
| `config/urmia_i18n.php` | 158 | 158 | 158 | 158 |
| `config/catalog/vps.php` | 118 | 118 | 118 | 118 |
| `config/webdesign.php` | 103 | 103 | 103 | 103 |
| `config/hosting.php` | 82 | 82 | 82 | 82 |
| `config/catalog/dedicated.php` | 78 | 78 | 78 | 78 |
| `config/catalog/domain.php` | 77 | 77 | 77 | 77 |
| `config/pages.php` | 55 | 55 | 55 | 55 |
| `config/servers.php` | 40 | 40 | 40 | 40 |
| `config/banks.php` | 32 | 32 | 32 | 32 |
| `config/lookup.php` | 26 | 26 | 26 | 26 |
| `config/growth.php` | 17 | 17 | 17 | 17 |
| `config/billing.php` | 13 | 13 | 13 | 13 |
| `config/ai_growth.php` | 10 | 10 | 10 | 10 |
| `config/domain_reseller.php` | 4 | 4 | 4 | 4 |
| `config/servernet.php` | 2 | 2 | 2 | 2 |
| `config/solutions.php` | 1 | 1 | 1 | 1 |

در `hosting.php` گروه‌های واقعی بعدی `reseller-linux` (۲۱ نقشه)،
`reseller-directadmin` (۲۱)، `reseller-windows` (۲۱) و `python` (۱۸) هستند؛
یک نقشهٔ دیگر در بخش مشترک قرار دارد. اولویت بستهٔ بعدی `reseller-linux`
است.

## آرایه‌های پویا، CMS و کاتالوگ

- ممیزی frontend: ۲۳۳ قالب، ۲۲۱ قالب با کلیدهای literal کامل و ۱۶۲ قالب
  نیازمند بررسی مستقلِ فراخوانی پویا/داده‌ای؛ این ممیزی ادعای انتشار ندارد.
- ممیزی شش فایل JSON عمومی: ۸۸۰۲ نقشه و ۸۸۳۰ برگ بررسی شد. خروجی‌های هدف
  واقعاً مصرف‌شونده برای هر چهار زبان کمبود، مقدار نامعتبر و extra برابر صفر
  دارند.
- ۵۵۳ کمبود در `hardware-products-20261014.json` فقط در شاخهٔ محافظ
  `before` (preimage واردکننده) است، نه خروجی محلی‌شده. نمونهٔ کلیدهای آن
  `/hpe-proliant-dl360-gen9/before/body` و
  `/xeon-e5-2660-v4/before/body` است.
- مقادیر یکسان با انگلیسی در کاتالوگ به‌عنوان ترجمه شمرده نشدند: ۱۴۷ مشخصهٔ
  فنی datacenter، ۶ مشخصهٔ hardware-growth و ۲۲۴۴ مقدار فنی/مدلی محصولات
  برای هر زبان، کاندید بازبینی هستند و آزمون کاتالوگ آن‌ها را invariant ثبت
  می‌کند.
- plan آفلاین gateway برای هر زبان `groups=0` و `eligible_missing=0`، با
  `network_calls=0` و `production_writes=0` بود؛ این نتیجه فقط گروه‌های
  مرجع را می‌سنجد و جایگزین backlog config یا پذیرش زنده نیست.

## پذیرش خواندنیِ تولید

پذیرش از میزبان برنامه و با User-Agent دسکتاپ و موبایل انجام شد؛ هیچ فایل،
cache، flag، migration یا دادهٔ تولید تغییر نکرد.

| URL واقعی | HTTP | lang/dir | قالب مشترک |
|---|---:|---|---|
| `/hosting/reseller-wordpress` | 200 | `fa/rtl` | ۴ پلن، ۶ مزیت، ۵ FAQ، محاسبه‌گر |
| `/en/hosting/reseller-wordpress` | 200 | `en/ltr` | همان ساختار |
| `/tr/hosting/reseller-wordpress` | 200 | `tr/ltr` | همان ساختار |
| `/ru/hosting/reseller-wordpress` | 404 | `fa/rtl` fallback | ندارد |
| `/az/hosting/reseller-wordpress` | 404 | `fa/rtl` fallback | ندارد |
| `/fr/hosting/reseller-wordpress` | 404 | `fa/rtl` fallback | ندارد |
| `/ar/hosting/reseller-wordpress` | 404 | `fa/rtl` fallback | ندارد |

مسیر `/fa/hosting/reseller-wordpress` نیز 404 است؛ مسیر واقعی فارسی بدون
پیشوند locale است. نتیجهٔ موبایل و دسکتاپ در تمام ردیف‌ها یکسان بود.

## وضعیت انتشار و مانع

- بسته آماده: بله.
- ادغام Git: بله، PR #705 و SHA بالا.
- نصب روی تولید: خیر.
- فعال‌سازی/پذیرش زندهٔ چهار زبان جدید: خیر.
- مانع انتشار: معیار پایان هنوز برقرار نیست؛ ۹۹۰ نقشهٔ config برای هر زبان،
  ۱۶۲ قالب نیازمند بررسی داده/کلید پویا و مسیرهای واقعی جدید با fallback/404
  باقی مانده‌اند. طبق دستور مالک، انتشار ناقص انجام نشد و بستهٔ کامل بعدی
  نیز باید بدون تغییر سیاست مالی یا دسترسی ادامه یابد.

ثبت Work Receipt خصوصی انجام نشد، چون در این اجرا مقصد تأییدشده و ابزار
نوشتن ServerNet Brain در دسترس نبود؛ نبود receipt به‌عنوان ثبت موفق گزارش
نمی‌شود.
