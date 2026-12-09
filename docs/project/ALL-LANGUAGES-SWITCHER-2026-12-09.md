# سوییچر هفت‌زبانه، /gpu و فروشگاه کنسول در ۷ زبان (۹ دسامبر ۲۰۲۶)

## درخواست
جعفر: منوی زبان بالای صفحه در زبان‌های دیگر (مثلاً `/ar/vps/hourly`) فقط ۳ زبان قدیمی را نشان می‌داد؛ باید مثل صفحهٔ اصلی هر ۷ زبان باشد. اولویت اول `/gpu` و فروشگاه کنسول (`/account/cloud-store`)؛ کل سایت بعداً.

## علت
نام مسیر صفحه‌های بین‌المللی به نام صفحه است (`international.ar.hourly`) نه نام مسیر سایت (`vps.hourly`). `InternationalMarket::switcher()` آن را نمی‌شناخت و فقط fa/en/tr از `$localeUrls` می‌ماند. `/gpu` هم برای fr/ar وجود نداشت (ru/az فقط راهنمای خلاصه) و کنسول فقط ۳ زبان داشت.

## تغییر (PR 875، ادغام‌شده)
- سوییچر نام مسیرهای `international.<loc>.<page>` را به صفحهٔ خودش نگاشت می‌کند.
- `gpu` در `SHARED_PAGES`؛ کانفیگ `shared_gpu_locales`. صفحهٔ کامل GPU در ru/az/fr/ar؛ سفارش به `/en/gpu/order`.
- فروشگاه کنسول: مسیر `console-store.<loc>` روی `/{ru,az,fr,ar}/account/cloud-store` (کانفیگ `console_store_locales`، ورودی‌های `ConsoleHost::PANEL`). درون آن `lroute`/`console_lroute` فروشگاه را در همان زبان نگه می‌دارد و بقیه (سفارش، ورود، منو) به انگلیسی می‌رود.
- واژه‌نامه‌های `cloud-store.php` و `gpu-alternatives.php` برای ru/az/fr/ar (نسخهٔ زندهٔ fa/en/tr هم به develop آمد).
- روی develop فهرست‌های کانفیگ خالی‌اند؛ کانفیگ زنده ru,az,fr,ar را فعال می‌کند.

## انتشار
- بستهٔ `all-languages-20261209`، follow-up صفحهٔ ساعتی (۱۷ ردیف: ۹ جایگزینی reconciled روی پیش‌تصویر زنده + ۸ فایل جدید).
- attempt `all-languages-20261209-55b9d21316e39f0388181fa3`، پشتیبان اپراتور `operator-before-all-languages-07bc1df817d6`، کپسول `deploy-backups/capsule-all-languages-20261209`. اسکوپ ساعتی اپراتور حالا `a22bd28c…` (پیش‌تصویر follow-up بعدی).
- بررسی زنده پس از نصب: `/gpu` در ۷ زبان، `/ar/vps/hourly`، `/en/vps/hourly`، خانه، و فروشگاه کنسول در ۷ زبان همه ۲۰۰ با سوییچر ۷ لینکی و `lang` درست.

## محدودیت و کار بعدی
- در ru/az/fr/ar، سفارش، ورود و لینک‌های منو هنوز به نسخهٔ انگلیسی می‌روند.
- بقیهٔ صفحه‌های سایت (به جز خانه، ساعتی، GPU و صفحه‌های راهنمای پایلوت) هنوز فقط fa/en/tr دارند؛ مرحلهٔ بعد.
- تست قدیمی `InternationalMarketSharedHourlyTest` روی develop شکست می‌خورد (`#linux-hourly-guide` در fa) و در CI نیست.
