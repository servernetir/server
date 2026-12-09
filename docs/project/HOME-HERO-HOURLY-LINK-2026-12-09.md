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
- انتشار روی سایت فقط پس از تأیید جعفر.
