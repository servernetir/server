# لینک دکمهٔ «سرور مجازی ساعتی» در هیروی اول صفحهٔ اصلی — ۹ دسامبر ۲۰۲۶

## درخواست
جعفر: در هیروی اول صفحهٔ اصلی (اسلاید سرور مجازی)، دکمهٔ «سرور مجازی ساعتی» به‌جای فروشگاه کنسول
(`console.servernet.cloud/account/cloud-store?billing_mode=hourly`) به صفحهٔ فرود `servernet.cloud/vps/hourly` برود.

## تغییر
- `website/resources/views/pages/home.blade.php`: لینک دکمه از `console_lroute('account.cloud.store', ['billing_mode' => 'hourly'])`
  به `lroute('vps.hourly')` تغییر کرد. نتیجه بسته به زبان:
  - fa: `/vps/hourly` — en: `/en/vps/hourly` — tr: `/tr/vps/hourly`
  - ru/az/fr/ar (صفحهٔ اصلی مشترک): اگر صفحهٔ ساعتی آن زبان منتشر باشد (`shared_hourly_locales`) همان زبان، وگرنه `/en/vps/hourly`
    همراه با برچسب «انگلیسی» (از طریق `$marketLinkLabel`، فقط وقتی مقصد انگلیسی است).
- دکمهٔ اصلی «سفارش سرور» دست نخورد و همچنان به فروشگاه کنسول می‌رود.
- آزمون `StudioHomeHeroTest` برای هر سه زبان fa/en/tr لینک تازه را بررسی می‌کند و نبودِ لینک قدیمی را هم.

## وضعیت تولید
- فایل زندهٔ `home.blade.php` با develop هش یکسان ندارد (drift قدیمی) ولی خط دکمه در هر دو یکی است؛
  انتشار باید با یک follow-up تک‌ویرایشی روی هش زنده انجام شود، نه کپی فایل develop.
- منتشر شد ۹ دسامبر حدود ۰۶:۴۵ UTC پس از تأیید جعفر: follow-up `hourly-vps-home-link-20261209` در دامنهٔ صفحهٔ ساعتی
  (PR 852 ادغام شد)، یک فایل، attempt `hourly-vps-home-link-20261209-48077af8c506db92bd54b35d`، پشتیبان اپراتور
  `operator-before-hourly-home-link-872edba30964`. هش زندهٔ تازه `6adf4fe9…`.
- وابستگی‌های کهنهٔ دامنهٔ ساعتی (growth-guides، hourly-linux-guide، seo-hourly-estimate) هم به هش‌های فعلی تولید به‌روز شدند.
- بررسی زنده: هر ۷ زبان صفحهٔ اصلی ۲۰۰ و دکمه به `/<زبان>/vps/hourly` همان زبان می‌رود (fa بدون پیشوند).
