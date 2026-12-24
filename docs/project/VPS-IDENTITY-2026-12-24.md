# راهنمای چندزبانهٔ شرایط احراز هویت برای خرید VPS

مرجع تغییر شاخهٔ develop است. مبنای کد `dcca0531d28ccc0144ae9f157c868ea2f1b1832b` و نسخهٔ آزمودهٔ وب `9942629a05838565f6a9b86448673f0eff1cd791` است. این یادداشت دامنهٔ بسته را ثبت می‌کند. نتیجهٔ اجرای زنده باید در پذیرش همان انتشار بررسی شود.

## دامنه

یک نشانی راهنمای شرایط خرید برای هر زبان en، tr، ru، fr، ar و az در مسیر `/{locale}/vps/no-kyc` ثبت شده است. این راهنما به پرسش خرید VPS بدون بارگذاری معمول مدرک پاسخ می‌دهد. ثبت‌نام، احتمال بررسی تکمیلی، محدودیت سرور ایران، شرایط GPU اختصاصی و نوع پرداخت مستقل از هم هستند. صفحه رأی به صلاحیت حساب نمی‌دهد و هیچ مدرکی دریافت نمی‌کند. در صورت تغییر سیاست هر خدمت، متن همهٔ زبان‌ها بازبینی شود.

همهٔ پاسخ‌ها در HTML حاضرند. فهرست کشورها از ComputeGuide و قواعد موجود عرضه می‌آید. نقشهٔ سایت، انتخاب زبان و نشانی مرجع از یک فهرست استفاده می‌کنند. صفحهٔ کریپتو مرجع پرداخت می‌ماند. نسخهٔ فارسی فرهنگ ترجمه فقط در Git است. مسیر فارسی افزوده نمی‌شود. منطق ثبت‌نام، پرداخت، حساب و احراز مشتری تغییر نکرد.

## اعتبارسنجی

در checkout ایزوله ۷۱ تست پایه روی هر دو نسخه پاس شدند. دو آزمون جدید ۲۶۸ بررسی موفق داشتند و ۳۳ آزمون تکمیلی نیز گذشتند. پیش‌تصویرهای چهار فایل دارای اختلاف تولید جداگانه بررسی شده‌اند. مجری مشترک فقط ۱۴ مسیر زیر را نصب می‌کند. فعال‌سازی محدود دو استخر و آزمون زندهٔ HTTP، زبان، دادهٔ ساختاریافته، پیوندها و نقشه ضروری است. در صورت شکست پذیرش از rollback همان تلاش و فعال‌سازی before استفاده شود. ایندکس فقط با بازرسی گوگل سنجیده می‌شود.

- `website/lang/en/vps-identity.php`
- `website/lang/tr/vps-identity.php`
- `website/lang/ru/vps-identity.php`
- `website/lang/fr/vps-identity.php`
- `website/lang/az/vps-identity.php`
- `website/lang/ar/vps-identity.php`
- `website/app/Http/Controllers/VpsIdentityGuideController.php`
- `website/resources/views/pages/vps-identity.blade.php`
- `website/routes/web.php`
- `website/resources/views/partials/header.blade.php`
- `website/app/Http/Controllers/SiteController.php`
- `website/resources/views/partials/order-checks.blade.php`
- `website/resources/views/pages/crypto-vps.blade.php`
- `website/resources/views/pages/vps-country.blade.php`
