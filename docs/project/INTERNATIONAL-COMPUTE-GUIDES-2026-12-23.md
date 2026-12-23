# هزینهٔ VPS ساعتی و ماهانه، راهنمای GPU و n8n و دسترسی خزنده‌ها

مرجع تغییر شاخهٔ develop است. مبنای کد `260221b407c624e937803feea33a1d398ac30a2e` و نسخهٔ آزمودهٔ وب `c8cd1fd89e62a112773aa4cbdcb4f1903c90369d` است. این یادداشت دامنهٔ بسته را ثبت می‌کند. نتیجهٔ اجرای زنده باید در پذیرش همان انتشار بررسی شود.

## دامنه

- در شش زبان en، tr، ru، fr، ar و az، جدول کشور برای پلن واجد شرایط لینک ساعتی را کنار پیوند ماهانهٔ قبلی نشان می‌دهد. محاسبه‌گر در DE، FI، TW، ID و EG با دادهٔ همان پلن کار می‌کند. نرخ ساعتی به سنت یورو از PublicVpsCatalog می‌آید. مالیات و راه‌اندازی در تخمین نیست. رسیدن هزینه به نرخ ماهانه باعث تبدیل خودکار دوره نمی‌شود.
- راهنمای پرداخت برای سرویس فعال GPU و n8n، پیوندهای واقعی از صفحه‌های ساعتی و پرداخت و معرفی نشانی‌های منتشرشده در llms.txt اضافه شده است. Service در صفحهٔ کریپتو، قیمت نمایشی پلن را با واحد ساعت یا ماه توصیف می‌کند. شبکه و مجوز خرید را فاکتور و کنترل‌های موجود تعیین می‌کنند.
- فایل مرجع فارسی در Git است و در بستهٔ زنده قرار ندارد. تغییر در سیاست احراز هویت، پرداخت، خزنده‌ها، مسیرها، پایگاه داده و نسخهٔ وابستگی‌ها انجام نشده است.

## بررسی و بازگشت

روی نسخهٔ پایه ۶ مورد CountryPlanTableTest ناموفق بود. روی نسخهٔ وب همین ۶ مورد از ۱۰۸ تست ناموفق بود. ۳۹ تست تکمیلی شامل آزمون‌های جدید، کشف صفحه و ساختار داده پاس شدند. دو مجموعه در CountryVpsServiceSchemaTest اشتراک دارند. منطق انتخاب نرخ در ۲۹۰۰ حالت کنترل شد.

بستهٔ `scripts/releases/compute-guides-20261223` شامل 18 مسیر وب و چهار تطبیق با اختلاف‌های زنده است. تطبیق‌ها در هر دو جهت بررسی شده‌اند. مجری مشترک باید هش فایل‌ها، تأیید واگذاری و پیش‌تصویر را بررسی کند. فعال‌سازی محدود دو استخر و آزمون HTTP عمومی الزامی است. در صورت شکست پذیرش از rollback همان تلاش و فعال‌سازی before استفاده شود. انتشار به‌تنهایی نشانهٔ ایندکس نیست.

## فایل‌های وب

- `website/app/Support/ComputeGuide.php`
- `website/resources/views/partials/compute-links.blade.php`
- `website/resources/views/partials/compute-payment.blade.php`
- `website/resources/views/partials/compute-budget.blade.php`
- `website/lang/en/compute-guide.php`
- `website/lang/tr/compute-guide.php`
- `website/lang/ru/compute-guide.php`
- `website/lang/fr/compute-guide.php`
- `website/lang/az/compute-guide.php`
- `website/lang/ar/compute-guide.php`
- `website/app/Services/Cloud/PublicVpsCatalog.php`
- `website/resources/views/pages/vps-country.blade.php`
- `website/resources/views/partials/vps-plan-table.blade.php`
- `website/resources/views/pages/crypto-vps.blade.php`
- `website/resources/views/pages/vps-hourly.blade.php`
- `website/resources/views/pages/gpu.blade.php`
- `website/resources/views/pages/n8n.blade.php`
- `website/app/Http/Controllers/SiteController.php`
