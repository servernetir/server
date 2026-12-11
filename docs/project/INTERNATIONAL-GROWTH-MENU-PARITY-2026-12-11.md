# هم‌زبانی منو و مقصدهای سایت — ۱۱ دسامبر ۲۰۲۶

ادامهٔ [برنامهٔ ترجمه و رشد بین‌المللی](INTERNATIONAL-GROWTH-2026-11-28.md). مبنای کد بسته `1c9d240905a1900fbb824a6d633502c7529d279a` و مبنای PR در زمان آزمون `6865d7fc53e70d5977d4ea39c446c2849dd7446c` بود. فایل‌های ۸۲ PR بازِ ابتدای بررسی تطبیق داده شدند. هدر مشترک، ساخت منو، مسیریابی و نگاشت زبان در چند PR باز از جمله [#462](https://github.com/servernetir/server/pull/462) و [#881](https://github.com/servernetir/server/pull/881) هم‌پوشانی داشتند.

## شواهد تولید

منوی دسکتاپ [نسخهٔ GPU فرانسوی](https://servernet.cloud/fr/gpu) در عرض ۱٬۶۳۳ پیکسل بررسی شد. سوییچر در این صفحه به همان صفحهٔ GPU در هر هفت زبان اشاره می‌کرد. پیکربندساز مشترک و بخش‌های راهنمای GPU در هر هفت URL نمونه حاضر بودند. در نمونهٔ موبایل، سوییچر با هفت لینک و دکمهٔ منو حاضر بودند. Chrome در بازگشت به صفحهٔ فرانسوی ترجمهٔ خودکار را اعمال کرد. `og:locale`، canonical و مقصد لینک‌ها بررسی شدند و زبان و ظاهر طبیعی همهٔ صفحات در موبایل تأیید نشد.

| بخش منو | مقصد یکتا در بخش | فرانسوی | انگلیسی |
| --- | ---: | ---: | ---: |
| پیوندهای مستقیم | 2 | 1 | 1 |
| محصولات | 96 | 3 | 93 |
| خدمات | 10 | 0 | 10 |
| ابزارها | 18 | 0 | 18 |
| دانش | 4 | 0 | 4 |

در اجتماع بخش‌ها 125 مقصد انگلیسی و ۴ مقصد فرانسوی وجود داشت. مقصدهای فرانسوی `/fr/ai`، `/fr/cloud`، `/fr/gpu` و `/fr/vps/hourly` بودند. مقصد انگلیسی `/en/hosting/backup` در دو بخش تکرار شده بود. تلاش برای باز کردن مستقیم `/fr/contact` صفحهٔ ۴۰۴ فارسی نشان داد. این شمارش مقصد href است و موجود بودن یا نبودن URL هم‌ارز در دیگر زبان‌ها را برای تک‌تک موارد تعیین نمی‌کند.

### مقصدهای دارای پیوند انگلیسی

- `desktop-nav` — `/en/contact`
- `menu-products` — `/en/hosting/wordpress`، `/en/hosting/woocommerce`، `/en/hosting/python`، `/en/hosting/download`، `/en/hosting/email`، `/en/hosting/backup`، `/en/hosting/linux`، `/en/hosting/windows`، `/en/hosting/reseller-directadmin`، `/en/hosting/reseller-linux`، `/en/hosting/reseller-wordpress`، `/en/hosting/reseller-windows`، `/en/domains`، `/en/domains/transfer`، `/en/domain/popular-tlds`، `/en/domain/ir`، `/en/domain/persian`، `/en/domain/premium`، `/en/domain/reseller`، `/en/domain/backorder`، `/en/vps/france`، `/en/vps/germany`، `/en/vps/finland`، `/en/vps/usa`، `/en/vps/singapore`، `/en/vps/vietnam`، `/en/vps/bulgaria`، `/en/vps/mexico`، `/en/vps/saudi-arabia`، `/en/vps/canada`، `/en/vps/myanmar`، `/en/vps/thailand`، `/en/vps/south-korea`، `/en/vps/uae`، `/en/vps/russia`، `/en/vps/greece`، `/en/vps/cambodia`، `/en/vps/qatar`، `/en/vps/malaysia`، `/en/vps/japan`، `/en/vps/bahrain`، `/en/vps/brazil`، `/en/vps/chile`، `/en/vps/colombia`، `/en/vps/argentina`، `/en/vps/ecuador`، `/en/vps/romania`، `/en/vps/bangladesh`، `/en/vps/iraq`، `/en/vps/england`، `/en/vps/indonesia`، `/en/vps/nepal`، `/en/vps/hong-kong`، `/en/vps/taiwan`، `/en/vps/egypt`، `/en/vps/kuwait`، `/en/vps/philippines`، `/en/vps/turkiye`، `/en/dedicated/germany`، `/en/dedicated/finland`، `/en/vps/international`، `/en/dedicated/managed`، `/en/servers/hpe-proliant-dl380-gen10`، `/en/servers/hpe-proliant-dl380-gen9`، `/en/servers`، `/en/parts/storage`، `/en/parts/rack`، `/en/parts/ups`، `/en/parts/switch`، `/en/parts/pdu`، `/en/parts/planner`، `/en/vps/trading`، `/en/vps/discord`، `/en/servers?brand=hp`، `/en/servers?brand=dell`، `/en/servers?brand=ibm`، `/en/parts/cpu`، `/en/parts/ram`، `/en/parts/disk`، `/en/servers/hp/gen9`، `/en/servers/hp/gen10`، `/en/parts`، `/en/cloud/iaas`، `/en/cloud/bmaas`، `/en/cloud/kubernetes`، `/en/cloud/cdn`، `/en/cloud/ddos-protection`، `/en/cloud/block-storage`، `/en/cloud/object-storage`، `/en/cloud/ai-infrastructure`، `/en/cloud/n8n`، `/en/transactional-email`، `/en/solutions/cloud-phone`
- `menu-services` — `/en/identity-api`، `/en/services/site-builder`، `/en/services/premium-support`، `/en/services/devops`، `/en/services/security`، `/en/services/wordpress-care`، `/en/services/ssl`، `/en/services/licenses`، `/en/hosting/backup`، `/en/services/more`
- `menu-tools` — `/en/dns-lookup`، `/en/network-scan`، `/en/lookup/email`، `/en/lookup/blacklist`، `/en/lookup/global-ping`، `/en/tools/speedtest`، `/en/tools/seo`، `/en/tools/whois`، `/en/tools/ip`، `/en/tools/domain-ideas`، `/en/lookup/global-http`، `/en/lookup/pagespeed`، `/en/tools/meet`، `/en/tools/app-builder`، `/en/solutions/remote`، `/en/solutions/bpmn-designer`، `/en/solutions`، `/en/webtools`
- `menu-knowledge` — `/en/blog`، `/en/knowledge#webinars`، `/en/docs`، `/en/knowledge#learning`

## بستهٔ صفحهٔ تماس

[PR #943](https://github.com/servernetir/server/pull/943) در SHA `209e72698e1e834b57f0a4e5cb64917a320f04f4` دو متن نمایشی روی تصویر کرهٔ زمین را در همان قالب مشترک بومی کرد. فارسی، ترکی، روسی، آذربایجانی، فرانسوی و عربی هر یک دو متن بومی دریافت کردند. انگلیسی دو متن موجود را حفظ کرد. آزمون ایزوله، متن دقیق، وجود فرم، تلفن، ایمیل، پرسش‌های متداول بومی و `lang/dir` را در هر هفت زبان سنجید. فرم ارسال نشد و هیچ مسیر تازه‌ای فعال نشد. [۷ آزمون و ۱۰۵ بررسی](https://github.com/servernetir/server/actions/runs/48755824174)

هیچ کلید فرهنگ افزوده نشد. در ممیزی تازه، ۷۵ گروه و ۸٬۴۶۲ کلید ساختاری معتبر در هر یک از ru/az/fr/ar گزارش شد و کمبود، کلید نامعتبر و اختلاف ساختار در گروه‌های مشترک برای هر چهار زبان صفر بود. در هر زبان ۳۱۳ نامزد از داده‌های تنظیمات ورودی آن زبان را نداشتند و ۱۶۵ قالب به بررسی داده یا مصرف پویا نیاز داشتند. [Localization coverage](https://github.com/servernetir/server/actions/runs/48755823818)

هر ۱۱ گردش CI روی سر PR موفق بودند. ممیزی وابستگی‌های قفل‌شده هشدار امنیتی گزارش نکرد. تغییر کد در `9c765835e7e0f90924532bc2f05a6b736cc4561b` به develop ادغام شد. فهرست مجری نصب‌شده و دامنهٔ پروفایل‌های مرتبط بررسی شد. پروفایل مصوبِ منطبق با همین بستهٔ تماس در شواهد موجود پیدا نشد. بستهٔ تولید، نصب و پذیرش زنده انجام نشدند. [گیت امنیتی](https://github.com/servernetir/server/actions/runs/48755828807)

گام بعد در کار هماهنگ‌شده با PRهای مسیریابی، وصل کردن مقصدهای منو به نسخهٔ کامل هم‌زبان و اضافه‌کردن سوییچر متقابل پس از پذیرش هر صفحه است. فرم، FAQ، تصاویر و مؤلفه‌های مشترک، جهت RTL فقط برای فارسی و عربی، و مقصدهای واقعی دسکتاپ و موبایل باید برای صفحات منو آزموده شوند.
