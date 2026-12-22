<?php

/*
|--------------------------------------------------------------------------
| ServerNet — بلاگ
|--------------------------------------------------------------------------
| دسته‌بندی‌ها و تنظیمات. پست‌ها به‌صورت فایل JSON در resources/blog/posts
| نگهداری می‌شوند (BlogRepository آن‌ها را می‌خواند).
*/

return [
    'per_page' => 9,

    'categories' => [
        'hosting'   => ['icon' => 'server', 'accent' => 'cyan',   'fa' => 'هاست و سرور',        'en' => 'Hosting & Servers',   'tr' => 'Hosting & Sunucu', 'ru' => 'Хостинг и серверы', 'az' => 'Hostinq və serverlər', 'fr' => 'Hébergement et serveurs', 'ar' => 'الاستضافة والخوادم'],
        'cloud'     => ['icon' => 'cloud',  'accent' => 'violet', 'fa' => 'ابر و زیرساخت',       'en' => 'Cloud & Infrastructure', 'tr' => 'Bulut & Altyapı', 'ru' => 'Облако и инфраструктура', 'az' => 'Bulud və infrastruktur', 'fr' => 'Cloud et infrastructure', 'ar' => 'السحابة والبنية التحتية'],
        'security'  => ['icon' => 'shield', 'accent' => 'green',  'fa' => 'امنیت',               'en' => 'Security',            'tr' => 'Güvenlik', 'ru' => 'Безопасность', 'az' => 'Təhlükəsizlik', 'fr' => 'Sécurité', 'ar' => 'الأمان'],
        'seo'       => ['icon' => 'trend',  'accent' => 'green',  'fa' => 'سئو و دیجیتال مارکتینگ', 'en' => 'SEO & Marketing',   'tr' => 'SEO & Pazarlama', 'ru' => 'SEO и маркетинг', 'az' => 'SEO və marketinq', 'fr' => 'SEO et marketing', 'ar' => 'تحسين محركات البحث والتسويق'],
        'tutorial'  => ['icon' => 'book',   'accent' => 'amber',  'fa' => 'آموزش',               'en' => 'Tutorials',          'tr' => 'Eğitimler', 'ru' => 'Руководства', 'az' => 'Təlimatlar', 'fr' => 'Tutoriels', 'ar' => 'أدلة تعليمية'],
        'tech'      => ['icon' => 'cpu',    'accent' => 'cyan',   'fa' => 'تکنولوژی',            'en' => 'Technology',         'tr' => 'Teknoloji', 'ru' => 'Технологии', 'az' => 'Texnologiya', 'fr' => 'Technologie', 'ar' => 'التقنية'],
        'business'  => ['icon' => 'coins',  'accent' => 'violet', 'fa' => 'کسب‌وکار',            'en' => 'Business',           'tr' => 'İş', 'ru' => 'Бизнес', 'az' => 'Biznes', 'fr' => 'Entreprise', 'ar' => 'الأعمال'],
    ],

    /*
    |----------------------------------------------------------------------
    | پلِ بلاگ ⇄ محصول (ممیزی ۳ — «جزیرهٔ محتوا پل ندارد»)
    |----------------------------------------------------------------------
    | هر دستهٔ بلاگ به یک صفحهٔ محصولِ قابلِ خرید وصل می‌شود. قالبِ تک‌پست
    | بالای «مطالب مرتبط» بلاکِ «سرویس مرتبط» را از همین نقشه می‌سازد، و
    | قالبِ صفحهٔ محصول بلاکِ «راهنماها» را از جهتِ معکوسِ همین نقشه
    | (`product_guides`) پر می‌کند — هر دو در قالب، هیچ‌کدام کارِ دستی.
    |
    | ⚠️ عنوان و توضیحِ محصول این‌جا تکرار نمی‌شود؛ `blog_related_product()`
    | آن‌ها را از configِ خودِ محصول می‌خواند تا دو منبعِ حقیقت نسازیم.
    |
    | kind: hosting (config/hosting.php) · catalog (config/catalog/*) ·
    |       solution (config/solutions.php) · gpu (متن صفحهٔ مستقل GPU) ·
    |       storage (متن کاتالوگ فعال فضای ذخیره‌سازی)
    */
    'category_products' => [
        'hosting'  => ['kind' => 'hosting',  'slug' => 'linux'],
        'cloud'    => ['kind' => 'catalog',  'category' => 'cloud', 'slug' => 'iaas'],
        'security' => ['kind' => 'catalog',  'category' => 'services', 'slug' => 'security'],
        'seo'      => ['kind' => 'solution', 'slug' => 'seo-services'],
        'tutorial' => ['kind' => 'hosting',  'slug' => 'wordpress'],
        'tech'     => ['kind' => 'catalog',  'category' => 'vps', 'slug' => 'iran'],
        'business' => ['kind' => 'solution', 'slug' => 'infrastructure'],
    ],

    // راهنمای محصول مشخص، از نگاشت عمومی دسته (مثلاً آموزش ← وردپرس) مقدم است.
    // عنوان/توضیح همچنان از همان محصول خوانده می‌شود؛ مقالات دیگر تغییر نمی‌کنند.
    'post_products' => [
        'how-to-choose-a-vps' => ['kind' => 'hourly'],
        'hourly-vs-monthly-billing' => ['kind' => 'hourly'],
        'gpu-server-selection' => ['kind' => 'gpu'],
        'gpu-servers-for-ai' => ['kind' => 'gpu'],
        'comfyui-hourly-gpu-guide' => ['kind' => 'gpu'],
        'jupyter-hourly-gpu-guide' => ['kind' => 'gpu'],
        'n8n-backup-migration-guide' => ['kind' => 'catalog', 'category' => 'cloud', 'slug' => 'n8n'],
        'cdn-configuration-guide' => ['kind' => 'catalog', 'category' => 'cloud', 'slug' => 'cdn'],
        'kubernetes-is-it-worth-it' => ['kind' => 'catalog', 'category' => 'cloud', 'slug' => 'kubernetes'],
        'object-storage-for-media' => ['kind' => 'storage', 'slug' => 'object-storage'],
        'object-storage-vs-block-storage' => ['kind' => 'storage', 'slug' => 'object-storage'],
        'woocommerce-performance-tuning' => ['kind' => 'hosting', 'slug' => 'woocommerce'],
        'backup-strategy-that-survives' => ['kind' => 'hosting', 'slug' => 'backup'],
        'php-version-upgrade-guide' => ['kind' => 'hosting', 'slug' => 'linux'],
        'python-hosting-django-flask-deployment' => ['kind' => 'hosting', 'slug' => 'python'],
        'ssl-tls-certificate-types' => ['kind' => 'catalog', 'category' => 'services', 'slug' => 'ssl'],
        'choosing-a-domain-extension' => ['kind' => 'catalog', 'category' => 'domain', 'slug' => 'popular-tlds'],
    ],

    // مسیرهای مطالعهٔ منتخب: فقط نوشتهٔ منتشرشده و ترجمهٔ همان زبان نمایش داده می‌شود.
    // این صفحات با مقالهٔ نامرتبط پُر نمی‌شوند؛ صفحات دیگر چرخش دستهٔ قبلی را دارند.
    'product_guide_posts' => [
        'hosting/python' => ['python-hosting-django-flask-deployment', 'diagnosing-slow-website', 'configuring-dns-for-new-site'],
        'hosting/linux' => ['php-version-upgrade-guide', 'cpanel-vs-directadmin', 'diagnosing-slow-website'],
        'hosting/wordpress' => ['php-version-upgrade-guide', 'cpanel-vs-directadmin', 'diagnosing-slow-website'],
        'cloud/object-storage' => ['object-storage-vs-block-storage'],
        'cloud/block-storage' => ['object-storage-vs-block-storage'],
    ],

    /*
    | زنجیرهٔ fallback (ممیزی ۴): «هیچ پستی نباید صفر لینکِ محصول رندر کند.»
    |
    | دورِ چهارم شمرد: ۸۴ از ۱۰۷ پست لینک داشتند — ۲۳ پستِ باقی‌مانده در
    | دسته‌هایی‌اند که در نقشهٔ بالا نیستند (اخبار، مفاهیم عمومی، دسته‌های
    | قدیمیِ دیتابیس). مدلِ نگاشت برایشان جوابی نداشت؛ این پیش‌فرض جواب است:
    | پست ← دستهٔ نگاشته ← hubِ خطِ محصولِ پرچم‌دار. معیارِ پذیرش دورِ بعد:
    | کمینه ≥۱ و میانگین ≥۱ در هر ۱۰۷ پست.
    */
    'category_products_fallback' => ['kind' => 'hosting', 'slug' => 'linux'],

    /*
    | جهتِ معکوس: صفحهٔ هر دستهٔ محصول از کدام دستهٔ بلاگ «راهنما» بردارد.
    | کلیدها دستهٔ کاتالوگ‌اند (+`hosting` و چند قالبِ خاص). اگر دسته‌ای این‌جا
    | نبود یا پستِ کافی نداشت، `blog_guides()` با تازه‌ترین‌ها پر می‌کند —
    | بلاکِ خالی از بلاکِ نه‌چندان‌مرتبط بدتر است (همان قاعدهٔ `related()`).
    */
    'product_guides' => [
        'hosting'   => 'hosting',
        'vps'       => 'hosting',
        'dedicated' => 'hosting',
        'cloud'     => 'cloud',
        'domain'    => 'tutorial',
        'services'  => 'tech',
        'servers'   => 'hosting',
        'solutions' => 'business',
    ],

    // پوسته‌های گرادیانی جلد پست (بدون تصویر خارجی)
    'covers' => [
        'a' => 'linear-gradient(135deg,#0891b2,#7c3aed)',
        'b' => 'linear-gradient(135deg,#7c3aed,#db2777)',
        'c' => 'linear-gradient(135deg,#0d9488,#0891b2)',
        'd' => 'linear-gradient(135deg,#d97706,#dc2626)',
        'e' => 'linear-gradient(135deg,#2563eb,#0891b2)',
        'f' => 'linear-gradient(135deg,#059669,#0d9488)',
    ],
];
