# بستهٔ ۱۲۲ رشد بین‌المللی — نمایندگی DirectAdmin

تاریخ: ۳ دسامبر ۲۰۲۶  
مرجع: `develop`  
SHA پایه: `3c18754e3a9a5eaf614ea046207cf2bbaa826982`  
SHA نهایی سورس: `5fd83f842bdfa2299a6efb9c6fd8a1242eaef200`  
PR سورس: [#709](https://github.com/servernetir/server/pull/709)

## دامنهٔ بسته

تمام ۲۱ نقشهٔ زبان در `hosting.products.reseller-directadmin` برای روسی،
آذربایجانی، فرانسوی و عربی تکمیل شد. این دامنه شامل عنوان و Hero،
ماشین‌حساب سود، مشخصات چهار پلن، قابلیت اختصاصی و دو پرسش متداول اختصاصی
است. برای هر زبان جدید ۳۴ مقدار بومی و در مجموع ۱۳۶ مقدار اضافه شد.

قالب، کنترلر و دادهٔ عملیاتی جداگانه ساخته نشدند. آزمون رندر همان
`pages.hosting` را با همان چهار پلن، شش قابلیت، پنج FAQ و ماشین‌حساب مشترک
اجرا می‌کند. قیمت، PID، دوره، سفارش، فعال‌سازی، امنیت، دسترسی و سیاست مالی
تغییر نکردند. literalهای فنی، URL، placeholder، HTML و اعداد کنترل شدند.

فایل‌های سورس این بسته:

- `website/config/hosting.php`
- `website/tests/Feature/HostingResellerDirectadminLocalizationTest.php`
- `.github/workflows/localization-coverage.yml`

## شمارش تازه

| زبان | گروه مرجع | کلید معتبر | کمبود/اضافی/نامعتبر | افزودهٔ این بسته | config باقی‌مانده |
|---|---:|---:|---:|---:|---:|
| ru | ۷۱/۷۱ | ۸۳۳۰/۸۳۳۰ | ۰/۰/۰ | ۳۴ | ۹۴۸ |
| az | ۷۱/۷۱ | ۸۳۳۰/۸۳۳۰ | ۰/۰/۰ | ۳۴ | ۹۴۸ |
| fr | ۷۱/۷۱ | ۸۳۳۰/۸۳۳۰ | ۰/۰/۰ | ۳۴ | ۹۴۸ |
| ar | ۷۱/۷۱ | ۸۳۳۰/۸۳۳۰ | ۰/۰/۰ | ۳۴ | ۹۴۸ |

کمبود config برای هر زبان از ۹۶۹ به ۹۴۸ و در `config/hosting.php` از ۶۱
به ۴۰ رسید. کمبود واقعی هر زبان اکنون این است:

| فایل | کمبود هر زبان |
|---|---:|
| `config/catalog/services.php` | ۱۷۴ |
| `config/urmia_i18n.php` | ۱۵۸ |
| `config/catalog/vps.php` | ۱۱۸ |
| `config/webdesign.php` | ۱۰۳ |
| `config/catalog/dedicated.php` | ۷۸ |
| `config/catalog/domain.php` | ۷۷ |
| `config/pages.php` | ۵۵ |
| `config/hosting.php` | ۴۰ |
| `config/servers.php` | ۴۰ |
| `config/banks.php` | ۳۲ |
| `config/lookup.php` | ۲۶ |
| `config/growth.php` | ۱۷ |
| `config/billing.php` | ۱۳ |
| `config/ai_growth.php` | ۱۰ |
| `config/domain_reseller.php` | ۴ |
| `config/servernet.php` | ۲ |
| `config/solutions.php` | ۱ |

در `config/hosting.php` سه دامنه مانده‌اند: Python با ۱۸، نمایندگی ویندوز
با ۲۱ و یک نقشهٔ مشترک با ۱ کمبود برای هر زبان. نمایندگی DirectAdmin در
این فایل صفر شد.

## حسابرسی مستقل داینامیک و کاتالوگ

- حسابرسی صفحه: ۲۳۳ قالب، ۱۷۳۵۷ ارجاع ثابت و ۱۷۳۵۷ مقدار معتبر به‌ازای
  هر زبان؛ کمبود، کلید نامعتبر و ارجاع حل‌نشده صفر است. سه include حل‌نشده،
  ۷۶۱ فراخوان ترجمهٔ پویا و ۲۹۵۲ فراخوان دادهٔ محلی‌شده برای هر زبان
  باقی است. هیچ صفحه‌ای صرفاً از این حسابرسی `render_verified` یا
  `publication_ready` اعلام نشد.
- برنامهٔ Gateway: ۷۱ گروه/۸۳۳۰ کلید، کمبود واجد شرایط صفر در هر چهار
  زبان؛ تماس شبکه و نوشتن تولید صفر.
- خروجی‌های هدف JSON کاتالوگ در هر چهار زبان کمبود، مقدار نامعتبر و کلید
  اضافی صفر دارند. ۲۳۹۷ مقدار همسان با انگلیسی در هر زبان، جمع ۱۴۷ ثابت
  دیتاسنتر، ۶ ثابت growth و ۲۲۴۴ ثابت محصول سخت‌افزاری است و به‌عنوان
  ثابت فنی طبقه‌بندی شده است.
- ۵۵۳ پیش‌تصویر guard در importer سخت‌افزار برای هر زبان جدید عمداً
  محلی نشده‌اند؛ این‌ها ورودی کنترل «قبل» هستند، نه خروجی عمومی بومی.
  جدا نگه‌داشتن guard از target در آزمون کاتالوگ تأیید شد.

## آزمون‌های اجراشده

- PHP syntax برای config و آزمون تازه: موفق.
- YAML workflow و `git diff --check`: موفق.
- آزمون متمرکز DirectAdmin: ۳ تست، ۱۳۱۴ assertion، موفق.
- مجموعهٔ کامل رندر config-driven: ۷۷ تست، ۳۰۳۳۳ assertion، موفق.
- چهار قرارداد PHP آفلاین پوشش/دسته/صفحه/config: موفق.
- ۹ آزمون Node آفلاین Gateway، lookup، crypto/blog، Bale، MCP، growth،
  email-evidence، finance و catalog: موفق.
- CI `Localization coverage`، run `46990206430`: موفق.
- CIهای Security، Incident reliability، Commercial SEO، Hosting domain و
  Domain supplier روی همان head: موفق. workflowهای مالی نامرتبطی که هنگام
  ثبت گزارش هنوز در حال اجرا بودند، شرط ادغام این دامنهٔ ترجمه نبودند.

## پذیرش زندهٔ فقط‌خواندنی

پیش از بررسی، inventory تازهٔ زیرساخت خوانده شد. ۱۴ درخواست واقعی برای
دسکتاپ و موبایل، بدون نوشتن تولید، نتیجهٔ زیر را داد:

| URL | دسکتاپ/موبایل | `lang/dir` | ساختار |
|---|---|---|---|
| `/hosting/reseller-directadmin` | ۲۰۰/۲۰۰ | `fa/rtl` | ۴ پلن، ۶ قابلیت، ۵ FAQ، ماشین‌حساب |
| `/en/hosting/reseller-directadmin` | ۲۰۰/۲۰۰ | `en/ltr` | همان ساختار |
| `/tr/hosting/reseller-directadmin` | ۲۰۰/۲۰۰ | `tr/ltr` | همان ساختار |
| `/ru/hosting/reseller-directadmin` | ۴۰۴/۴۰۴ | `fa/rtl` | fallback فارسی، بدون محصول |
| `/az/hosting/reseller-directadmin` | ۴۰۴/۴۰۴ | `fa/rtl` | fallback فارسی، بدون محصول |
| `/fr/hosting/reseller-directadmin` | ۴۰۴/۴۰۴ | `fa/rtl` | fallback فارسی، بدون محصول |
| `/ar/hosting/reseller-directadmin` | ۴۰۴/۴۰۴ | `fa/rtl` | fallback فارسی، بدون محصول |

بازبینی بصری صفحهٔ انگلیسی در viewport `1363×936`، Hero مشترک، نبود overflow
و چهار کارت هم‌ردیف ۳۰۳پیکسلی را تأیید کرد. بازبینی بصری URL آذربایجانی
نیز ۴۰۴ فارسی/RTL و نبود کارت محصول را تأیید کرد. آزمون موبایل واقعی با
User-Agent موبایل ساختار HTTP را سنجید؛ مرورگر ابری این نشست قابلیت تغییر
viewport به عرض موبایل نداشت، بنابراین پذیرش تصویری موبایل هنوز مانده است.

## وضعیت انتشار و بازگشت

- بستهٔ سورس: آماده و آزموده.
- Git: PR #709 با head دقیق `827e5a14dcc27a672f03fc3bbefb837a486ff8f7`
  به `develop` ادغام شد؛ SHA نهایی `5fd83f842bdfa2299a6efb9c6fd8a1242eaef200`.
- نصب تولید: انجام نشد.
- فعال‌سازی زبان: انجام نشد.
- پذیرش تولید: ناموفق/ناتمام، چون چهار URL جدید ۴۰۴ و fallback فارسی دارند.
- بازگشت سورس در صورت نیاز با revert همین SHA ممکن است؛ هیچ rollback تولیدی
  لازم نیست چون تولید تغییر نکرده است.

قید مالک برای انتشار یکپارچه همچنان مانع انتشار جزئی است. گام مستقل بعدی
تکمیل `hosting.products.reseller-windows` با ۲۱ نقشه و ۳۴ مقدار به‌ازای
هر زبان، سپس Python و نقشهٔ مشترک است. پس از صفرشدن config باید ارجاع‌های
پویا/CMS/کاتالوگ، route واقعی هر هفت زبان و پذیرش تصویری موبایل/دسکتاپ
تمام صفحات عمومی و پنل مشتری تکمیل شوند؛ تنها آن زمان بستهٔ کامل تولید
طبق مجری مصوب نصب و پذیرفته می‌شود.
