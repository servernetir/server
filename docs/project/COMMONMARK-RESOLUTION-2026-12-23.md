# رفع محدود وابستگی CommonMark در ۲۳ دسامبر ۲۰۲۶

این تغییر برای رفع مانع #1238 و #1239 در شاخهٔ develop با مبنای `3b661badfb1bd6bbe48c6e5e2b612eb92d9c8971` است. در این شاخه فقط رکورد league/commonmark از 2.10.11 به 2.11.1 تغییر می‌کند. نسخهٔ Laravel، فایل composer.json، وابستگی‌های دیگر، پرچم‌ها، گیت‌های CI و مجری تولید دست‌نخورده‌اند.

[اجرای ایزولهٔ GitHub](https://github.com/servernetir/server/actions/runs/51284159392) در `4588adb6939451e06620426ed04f7a13fb59cd09` با Composer، بسته را از همان مبنا با محدودیت 2.11.1 و minimal-changes حل کرد. اعتبارسنجی strict و ممیزی کل lock موفق شد. تطبیق ساختاری، ثابت ماندن همهٔ فیلدهای خارج رکورد مجاز و برابری شناسهٔ source و dist با `8e4f42619bc20a38add5d6b901420d5fea19b98d` را نشان داد. SHA-256 فایل حاصل و فایل آمادهٔ این PR یکسان است.

`0b85ed9aa350669fee4be2a1c36374376c83fc14bc1a7bfe4c3618abc1e706cf`

بررسی شاخهٔ آزمایش به develop منتقل نمی‌شود. گزارش نسخهٔ ناشر در [2.11.1](https://github.com/thephpleague/commonmark/releases/tag/2.11.1) و هشدار [GHSA-3jp3-hwvj-8g9p](https://github.com/thephpleague/commonmark/security/advisories/GHSA-3jp3-hwvj-8g9p) ثبت شده‌اند.

## مرز انتشار

در همان بررسی، PyPI آخرین نسخهٔ پایدار Pillow را 13.0.0 گزارش کرد که در [هشدار باز](https://github.com/advisories/GHSA-rr9w-vmjp-9cg9) قرار دارد. وابستگی مبدل تصویر لازم است. هیچ استثنا، حذف آزمون یا تغییر آستانه‌ای اعمال نشد. ادغام به گذر آزمون‌ها وابسته است.

این فایل، lock شاخهٔ develop است. نصب آن روی vendor زنده مجاز نیست. نسخهٔ مشاهده‌شده در [گزارش #971](SEO-OBSERVED-VENDOR-REHEARSAL-2026-12-22.md) مبنای دیگری داشته و به بازسازی و پذیرش مستقل نیاز دارد. مجوز اپراتور وب به نصب vendor تسری ندارد. بازگشت Git در صورت ضرورت فقط با revert همین تغییر و کنترل مجدد ممیزی انجام شود. هیچ نصب زنده‌ای برای این مرحله انجام نشده است.
