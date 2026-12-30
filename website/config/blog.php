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
        'gpu-server-selection' => ['kind' => 'gpu'],
        'gpu-servers-for-ai' => ['kind' => 'gpu'],
        'comfyui-hourly-gpu-guide' => ['kind' => 'gpu_app', 'slug' => 'comfyui'],
        'jupyter-hourly-gpu-guide' => ['kind' => 'gpu_app', 'slug' => 'jupyter'],
        'n8n-backup-migration-guide' => ['kind' => 'catalog', 'category' => 'cloud', 'slug' => 'n8n'],
        'n8n-automation-for-business' => ['kind' => 'catalog', 'category' => 'cloud', 'slug' => 'n8n'],
        'object-storage-vs-block-storage' => ['kind' => 'storage', 'slug' => 'object-storage'],
        'php-version-upgrade-guide' => ['kind' => 'hosting', 'slug' => 'linux'],
        'python-hosting-django-flask-deployment' => ['kind' => 'hosting', 'slug' => 'python'],
        'autoscaling-concepts' => ['kind' => 'page', 'slug' => 'cloud'],
        'choosing-vps-specs' => ['kind' => 'page', 'slug' => 'cloud'],
        'cloud-cost-optimization' => ['kind' => 'page', 'slug' => 'cloud'],
        'cloud-hosting-vs-shared-hosting' => ['kind' => 'page', 'slug' => 'cloud'],
        'vps-vs-cloud-server' => ['kind' => 'page', 'slug' => 'cloud'],
        'how-to-choose-a-vps' => ['kind' => 'page', 'slug' => 'cloud'],
        'choosing-server-location' => ['kind' => 'page', 'slug' => 'cloud'],
        'shared-vs-vps-vs-dedicated' => ['kind' => 'page', 'slug' => 'cloud'],
        'virtualization-technologies' => ['kind' => 'page', 'slug' => 'cloud'],
        'when-shared-hosting-is-not-enough' => ['kind' => 'page', 'slug' => 'cloud'],
        'when-to-upgrade-hosting-plan' => ['kind' => 'page', 'slug' => 'cloud'],
        'remote-work-infrastructure' => ['kind' => 'page', 'slug' => 'cloud'],
        'hourly-vs-monthly-billing' => ['kind' => 'page', 'slug' => 'hourly'],
        'docker-basics-for-web-developers' => ['kind' => 'catalog', 'category' => 'vps', 'slug' => 'linux'],
        'docker-compose-real-stack' => ['kind' => 'catalog', 'category' => 'vps', 'slug' => 'linux'],
        'docker-for-production' => ['kind' => 'catalog', 'category' => 'vps', 'slug' => 'linux'],
        'securing-a-new-linux-server' => ['kind' => 'catalog', 'category' => 'vps', 'slug' => 'linux'],
        'securing-ssh-access' => ['kind' => 'catalog', 'category' => 'vps', 'slug' => 'linux'],
        'server-hardening-checklist' => ['kind' => 'catalog', 'category' => 'vps', 'slug' => 'linux'],
        'ssh-key-authentication' => ['kind' => 'catalog', 'category' => 'vps', 'slug' => 'linux'],
        'fail2ban-setup-guide' => ['kind' => 'catalog', 'category' => 'vps', 'slug' => 'linux'],
        'firewall-rules-basics' => ['kind' => 'catalog', 'category' => 'vps', 'slug' => 'linux'],
        'locked-out-of-server-firewall' => ['kind' => 'catalog', 'category' => 'vps', 'slug' => 'linux'],
        'linux-commands-for-beginners' => ['kind' => 'catalog', 'category' => 'vps', 'slug' => 'linux'],
        'linux-commands-for-web-admins' => ['kind' => 'catalog', 'category' => 'vps', 'slug' => 'linux'],
        'log-rotation-setup' => ['kind' => 'catalog', 'category' => 'vps', 'slug' => 'linux'],
        'memory-usage-linux-truth' => ['kind' => 'catalog', 'category' => 'vps', 'slug' => 'linux'],
        'finding-what-fills-disk' => ['kind' => 'catalog', 'category' => 'vps', 'slug' => 'linux'],
        'understanding-load-average' => ['kind' => 'catalog', 'category' => 'vps', 'slug' => 'linux'],
        'systemd-service-basics' => ['kind' => 'catalog', 'category' => 'vps', 'slug' => 'linux'],
        'tmux-and-screen-basics' => ['kind' => 'catalog', 'category' => 'vps', 'slug' => 'linux'],
        'rsync-for-server-sync' => ['kind' => 'catalog', 'category' => 'vps', 'slug' => 'linux'],
        'nginx-reverse-proxy-guide' => ['kind' => 'catalog', 'category' => 'vps', 'slug' => 'linux'],
        'nginx-vs-apache' => ['kind' => 'catalog', 'category' => 'vps', 'slug' => 'linux'],
        'litespeed-vs-nginx' => ['kind' => 'catalog', 'category' => 'vps', 'slug' => 'linux'],
        'reverse-proxy-caching' => ['kind' => 'catalog', 'category' => 'vps', 'slug' => 'linux'],
        'php-fpm-tuning' => ['kind' => 'catalog', 'category' => 'vps', 'slug' => 'linux'],
        'redis-use-cases' => ['kind' => 'catalog', 'category' => 'vps', 'slug' => 'linux'],
        'mysql-slow-query-log' => ['kind' => 'catalog', 'category' => 'vps', 'slug' => 'linux'],
        'database-backup-restore-large' => ['kind' => 'catalog', 'category' => 'vps', 'slug' => 'linux'],
        'laravel-production-checklist' => ['kind' => 'catalog', 'category' => 'vps', 'slug' => 'linux'],
        'zero-downtime-deployment' => ['kind' => 'catalog', 'category' => 'vps', 'slug' => 'linux'],
        'connecting-windows-server-rdp' => ['kind' => 'catalog', 'category' => 'vps', 'slug' => 'windows'],
        'cdn-configuration-guide' => ['kind' => 'catalog', 'category' => 'cloud', 'slug' => 'cdn'],
        'what-is-cdn-and-when-to-use' => ['kind' => 'catalog', 'category' => 'cloud', 'slug' => 'cdn'],
        'what-is-edge-computing' => ['kind' => 'catalog', 'category' => 'cloud', 'slug' => 'cdn'],
        'ddos-protection-explained' => ['kind' => 'catalog', 'category' => 'cloud', 'slug' => 'ddos-protection'],
        'rate-limiting-and-bot-defense' => ['kind' => 'catalog', 'category' => 'cloud', 'slug' => 'ddos-protection'],
        'kubernetes-for-beginners' => ['kind' => 'catalog', 'category' => 'cloud', 'slug' => 'kubernetes'],
        'kubernetes-is-it-worth-it' => ['kind' => 'catalog', 'category' => 'cloud', 'slug' => 'kubernetes'],
        'object-storage-for-media' => ['kind' => 'storage', 'slug' => 'object-storage'],
        'ci-cd-for-php-projects' => ['kind' => 'catalog', 'category' => 'services', 'slug' => 'devops'],
        'infrastructure-as-code-intro' => ['kind' => 'catalog', 'category' => 'services', 'slug' => 'devops'],
        'infrastructure-monitoring-setup' => ['kind' => 'catalog', 'category' => 'services', 'slug' => 'devops'],
        'monitoring-and-alerting-setup' => ['kind' => 'catalog', 'category' => 'services', 'slug' => 'devops'],
        'lets-encrypt-automation' => ['kind' => 'catalog', 'category' => 'services', 'slug' => 'ssl'],
        'ssl-certificate-errors' => ['kind' => 'catalog', 'category' => 'services', 'slug' => 'ssl'],
        'ssl-https-why-every-site-needs-it' => ['kind' => 'catalog', 'category' => 'services', 'slug' => 'ssl'],
        'ssl-tls-certificate-types' => ['kind' => 'catalog', 'category' => 'services', 'slug' => 'ssl'],
        'understanding-ssl-certificate-types' => ['kind' => 'catalog', 'category' => 'services', 'slug' => 'ssl'],
        'mixed-content-fix' => ['kind' => 'catalog', 'category' => 'services', 'slug' => 'ssl'],
        'redirect-http-to-https' => ['kind' => 'catalog', 'category' => 'services', 'slug' => 'ssl'],
        'choosing-a-domain-extension' => ['kind' => 'page', 'slug' => 'domains'],
        'choosing-domain-name-brand' => ['kind' => 'page', 'slug' => 'domains'],
        'domain-expiry-recovery' => ['kind' => 'page', 'slug' => 'domains'],
        'domain-transfer-lock-epp' => ['kind' => 'page', 'slug' => 'domains'],
        'domain-transfer-guide' => ['kind' => 'page', 'slug' => 'domains'],
        'choosing-nameservers' => ['kind' => 'page', 'slug' => 'domains'],
        'cname-vs-a-record' => ['kind' => 'page', 'slug' => 'domains'],
        'configuring-dns-for-new-site' => ['kind' => 'page', 'slug' => 'domains'],
        'dns-caching-layers' => ['kind' => 'page', 'slug' => 'domains'],
        'dns-probe-finished-nxdomain' => ['kind' => 'page', 'slug' => 'domains'],
        'dns-propagation-truth' => ['kind' => 'page', 'slug' => 'domains'],
        'dns-records-complete-guide' => ['kind' => 'page', 'slug' => 'domains'],
        'dns-records-guide-for-beginners' => ['kind' => 'page', 'slug' => 'domains'],
        'dnssec-explained' => ['kind' => 'page', 'slug' => 'domains'],
        'subdomains-explained' => ['kind' => 'page', 'slug' => 'domains'],
        'subdomain-vs-subdirectory' => ['kind' => 'page', 'slug' => 'domains'],
        'business-email-setup-guide' => ['kind' => 'hosting', 'slug' => 'email'],
        'email-hosting-vs-web-hosting' => ['kind' => 'hosting', 'slug' => 'email'],
        'email-archiving-strategy' => ['kind' => 'hosting', 'slug' => 'email'],
        'email-deliverability-audit' => ['kind' => 'hosting', 'slug' => 'email'],
        'catch-all-email-risks' => ['kind' => 'hosting', 'slug' => 'email'],
        'reading-dmarc-reports' => ['kind' => 'hosting', 'slug' => 'email'],
        'imap-vs-pop3' => ['kind' => 'hosting', 'slug' => 'email'],
        'setting-up-email-client' => ['kind' => 'hosting', 'slug' => 'email'],
        'reverse-dns-ptr' => ['kind' => 'hosting', 'slug' => 'email'],
        'backup-strategy-that-survives' => ['kind' => 'hosting', 'slug' => 'backup'],
        'website-backup-strategy' => ['kind' => 'hosting', 'slug' => 'backup'],
        'ransomware-prevention-business' => ['kind' => 'hosting', 'slug' => 'backup'],
        'softaculous-one-click-risks' => ['kind' => 'hosting', 'slug' => 'wordpress'],
        'wordpress-hosting-optimization' => ['kind' => 'hosting', 'slug' => 'wordpress'],
        'wordpress-rest-api-security' => ['kind' => 'hosting', 'slug' => 'wordpress'],
        'wordpress-security-checklist' => ['kind' => 'hosting', 'slug' => 'wordpress'],
        'wordpress-security-hardening' => ['kind' => 'hosting', 'slug' => 'wordpress'],
        'ecommerce-readiness-checklist' => ['kind' => 'hosting', 'slug' => 'woocommerce'],
        'woocommerce-performance-tuning' => ['kind' => 'hosting', 'slug' => 'woocommerce'],
        'starting-hosting-business' => ['kind' => 'hosting', 'slug' => 'reseller-linux'],
        'reseller-hosting-business' => ['kind' => 'hosting', 'slug' => 'reseller-linux'],
        'php-84-whats-new' => ['kind' => 'hosting', 'slug' => 'linux'],
        'php-performance-tuning' => ['kind' => 'hosting', 'slug' => 'linux'],
        'creating-mysql-user-database' => ['kind' => 'hosting', 'slug' => 'linux'],
        'using-phpmyadmin' => ['kind' => 'hosting', 'slug' => 'linux'],
        'using-ftp-client-filezilla' => ['kind' => 'hosting', 'slug' => 'linux'],
        'cron-jobs-that-actually-run' => ['kind' => 'hosting', 'slug' => 'linux'],
        'mariadb-vs-mysql' => ['kind' => 'hosting', 'slug' => 'linux'],
    ],

    // Knowledge-base articles. A section or article that is not listed shows no product.
    'doc_category_products' => [
        'hosting' => ['kind' => 'hosting', 'slug' => 'linux'],
        'servers' => ['kind' => 'catalog', 'category' => 'vps', 'slug' => 'linux'],
        'domains' => ['kind' => 'page', 'slug' => 'domains'],
        'email' => ['kind' => 'hosting', 'slug' => 'email'],
        'cloud' => ['kind' => 'page', 'slug' => 'cloud'],
    ],

    'doc_products' => [
        'choosing-between-services' => ['kind' => 'page', 'slug' => 'cloud'],
        'choosing-service-decision-tree' => ['kind' => 'page', 'slug' => 'cloud'],
        'service-comparison-matrix' => ['kind' => 'page', 'slug' => 'cloud'],
        'pointing-domain-to-vps' => ['kind' => 'page', 'slug' => 'cloud'],
        'cloud-hourly-billing-explained' => ['kind' => 'page', 'slug' => 'hourly'],
        'migrating-to-servernet' => ['kind' => 'hosting', 'slug' => 'linux'],
        'installing-wordpress-on-hosting' => ['kind' => 'hosting', 'slug' => 'wordpress'],
        'optimizing-wordpress-on-shared-hosting' => ['kind' => 'hosting', 'slug' => 'wordpress'],
        'securing-wordpress-site' => ['kind' => 'hosting', 'slug' => 'wordpress'],
        'connecting-windows-server-rdp-guide' => ['kind' => 'catalog', 'category' => 'vps', 'slug' => 'windows'],
        'cdn-cache-behavior-reference' => ['kind' => 'catalog', 'category' => 'cloud', 'slug' => 'cdn'],
        'cdn-setup-for-your-site' => ['kind' => 'catalog', 'category' => 'cloud', 'slug' => 'cdn'],
        'configuring-cdn' => ['kind' => 'catalog', 'category' => 'cloud', 'slug' => 'cdn'],
        'ddos-protection-what-to-expect' => ['kind' => 'catalog', 'category' => 'cloud', 'slug' => 'ddos-protection'],
        'enabling-ddos-protection' => ['kind' => 'catalog', 'category' => 'cloud', 'slug' => 'ddos-protection'],
        'deploying-with-kubernetes' => ['kind' => 'catalog', 'category' => 'cloud', 'slug' => 'kubernetes'],
        'object-storage-api-reference' => ['kind' => 'storage', 'slug' => 'object-storage'],
        'object-storage-getting-started' => ['kind' => 'storage', 'slug' => 'object-storage'],
        'object-storage-setup' => ['kind' => 'storage', 'slug' => 'object-storage'],
        'using-block-storage-volumes' => ['kind' => 'storage', 'slug' => 'block-storage'],
        'gpu-server-setup-for-ai' => ['kind' => 'gpu'],
        'installing-ssl-on-hosting' => ['kind' => 'catalog', 'category' => 'services', 'slug' => 'ssl'],
        'installing-ssl-certificate' => ['kind' => 'catalog', 'category' => 'services', 'slug' => 'ssl'],
        'certificate-chain-explained' => ['kind' => 'catalog', 'category' => 'services', 'slug' => 'ssl'],
        'fixing-mixed-content' => ['kind' => 'catalog', 'category' => 'services', 'slug' => 'ssl'],
        'forcing-https-correctly' => ['kind' => 'catalog', 'category' => 'services', 'slug' => 'ssl'],
        'renewing-ssl-certificates' => ['kind' => 'catalog', 'category' => 'services', 'slug' => 'ssl'],
        'ssl-certificate-installation' => ['kind' => 'catalog', 'category' => 'services', 'slug' => 'ssl'],
        'ssl-certificate-types-guide' => ['kind' => 'catalog', 'category' => 'services', 'slug' => 'ssl'],
        'ssl-troubleshooting' => ['kind' => 'catalog', 'category' => 'services', 'slug' => 'ssl'],
        'tls-versions-and-ciphers' => ['kind' => 'catalog', 'category' => 'services', 'slug' => 'ssl'],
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
