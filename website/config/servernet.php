<?php

/*
|--------------------------------------------------------------------------
| ServerNet Cloud — site data
|--------------------------------------------------------------------------
| اطلاعات تماس، لینک‌های WHMCS و داده‌های صفحه اصلی (fa / en / tr).
| قیمت‌های TLD زنده از WHMCS خوانده می‌شوند؛ بقیه فعلاً ثابت‌اند.
*/

return [

    /*
    | ⚠️ شمارهٔ تماس **زبان‌محور** است و از `site_contact()` خوانده می‌شود، نه
    | مستقیم از این‌جا. مشتری ایرانی باید خط ثابت تهران را ببیند (تماسش رایگان
    | است و شمارهٔ خارجی بی‌اعتمادش می‌کند)، و مشتری en/tr باید شمارهٔ
    | بین‌المللی را ببیند (شمارهٔ ۰۲۱ از بیرون ایران بدون کد کشور گرفته نمی‌شود).
    |
    | `phone`/`phone_link` نسخهٔ فارسی‌اند و `phone_intl*` نسخهٔ en/tr.
    */
    'contact' => [
        'phone'           => env('SITE_SUPPORT_PHONE', '021-71057757'),
        'phone_link'      => env('SITE_SUPPORT_PHONE_LINK', '+982171057757'),
        'phone_intl'      => env('SITE_SUPPORT_PHONE_INTL', '+1 (716) 666 0425'),
        'phone_intl_link' => env('SITE_SUPPORT_PHONE_INTL_LINK', '+17166660425'),
        'email'         => env('SITE_SUPPORT_EMAIL', 'support@servernet.cloud'),
        'sales_email'   => env('SITE_SALES_EMAIL', 'sales@servernet.cloud'),
        /*
        | نشانیِ حسابداری — فقط روی **فاکتور**، نه در فوتر و صفحهٔ تماس.
        |
        | 🔴 چرا جدا از `email` و `sales_email`: کسی که دربارهٔ یک فاکتور سؤال
        | دارد نباید به صفِ پشتیبانیِ فنی برود، و `sales_email` هم مالِ پیش از
        | فروش است نه بعدش.
        |
        | ⚠️ این صندوق باید **واقعاً وجود داشته باشد**. نشانیِ روی سندِ مالی که
        | برگشت بخورَد از نبودنش بدتر است: مشتری فکر می‌کند پیامش رسیده.
        |
        | ⚠️ پیش‌فرض باید با صندوقِ اعلام‌شده در `config/mailboxes.php` یکی
        | بمانَد. `MailboxBillingIsWatchedTest` همین را قفل کرده و همان هم
        | ناسازگاریِ اولیه را گرفت: این‌جا `acc@` بود و صندوق `billing@`.
        */
        'billing_email' => env('SITE_BILLING_EMAIL', 'billing@servernet.cloud'),
        'whatsapp'      => env('SITE_WHATSAPP', '17166660425'),
        // شمارهٔ موبایلِ پشتیبانی برای اعلانِ بله (تأییدِ کاربرِ حقوقی و…) — 09xxxxxxxxx
        'notify_phone'  => env('SUPPORT_NOTIFY_PHONE', ''),

        /*
        | مقصدهای اعلانِ داخلی — چند مدیر، به‌ترتیب و جداشده با ویرگول.
        |
        | هر شماره با chat_id هم‌اندیسِ خودش جفت می‌شود. اگر chat_id آن مدیر
        | خالی باشد، از `bale_contacts` و شماره‌اش پیدا می‌شود؛ پس کافی است آن
        | مدیر یک‌بار ربات را start و شماره‌اش را share کرده باشد.
        |
        | ⚠️ دو کلیدِ تکیِ قدیمی پایین همچنان fallback هستند تا انتشارِ این
        | تغییر بدون دست‌زدن به .env، اعلانِ مدیر فعلی را قطع نکند.
        */
        'notify_phones' => array_values(array_filter(array_map(
            'trim',
            explode(',', (string) env('SUPPORT_NOTIFY_PHONES', '')),
        ), static fn (string $value): bool => $value !== '')),

        /*
        | chat_idِ بلهٔ مدیر — مقصدِ **مستقیمِ** اعلان‌های داخلی.
        |
        | 🔴 چرا جدا از `notify_phone` وجود دارد: اعلانِ مدیر عمداً از سفیر
        | نمی‌رود (هر پیامِ سفیر پول است و مدیر مشتری نیست)، پس باید از APIِ
        | ربات برود — و APIِ ربات `chat_id` می‌خواهد نه شماره.
        |
        | اگر خالی بماند، `chat_id` از جدولِ `bale_contacts` با همان
        | `notify_phone` پیدا می‌شود؛ یعنی مدیر باید یک‌بار ربات را استارت کرده و
        | شماره‌اش را share کرده باشد. این مقدار آن وابستگی را حذف می‌کند.
        */
        'notify_chat_id' => env('SUPPORT_NOTIFY_CHAT_ID', ''),
        // خانهٔ خالی حفظ می‌شود تا `chatِ مدیر اول,,chatِ مدیر سوم` هم‌اندیس بماند.
        'notify_chat_ids' => array_map(
            'trim',
            explode(',', (string) env('SUPPORT_NOTIFY_CHAT_IDS', '')),
        ),
    ],

    /*
    | دامنه‌ای که زیردامنهٔ رایگانِ مشتری زیرش ساخته می‌شود. رکوردِ A آن روی
    | Cloudflare ست می‌شود (app/Services/Dns/CloudflareDns.php) — توکنش را مدیر
    | در تنظیماتِ پنل وارد می‌کند، رمزنگاری‌شده.
    |
    | برچسب‌های ممنوعه: اگر مشتری بتواند «console» یا «mail» را بگیرد، زیردامنهٔ
    | حساسِ خودمان را به هاستِ او می‌نشانیم و راه برای فیشینگ باز می‌شود.
    */
    'subdomain_zone' => env('SUBDOMAIN_ZONE', 'servernet.cloud'),

    'subdomain_reserved' => [
        'www', 'mail', 'smtp', 'imap', 'pop', 'webmail', 'ftp', 'sftp', 'ssh',
        'ns1', 'ns2', 'ns', 'dns', 'mx', 'cpanel', 'whm', 'webdisk', 'cpcalendars', 'cpcontacts',
        'console', 'panel', 'admin', 'my', 'billing', 'client', 'clients', 'portal',
        'api', 'app', 'cdn', 'static', 'assets', 'img', 'images', 'files', 'download', 'downloads',
        'blog', 'docs', 'doc', 'kb', 'help', 'support', 'status', 'monitor', 'stats',
        'dev', 'test', 'staging', 'stage', 'demo', 'beta', 'sandbox', 'local', 'localhost',
        'shop', 'store', 'pay', 'payment', 'checkout', 'invoice', 'secure', 'login', 'auth', 'sso',
        'vpn', 'proxy', 'git', 'mysql', 'db', 'database', 'backup', 'server', 'servers', 'host',
        'autodiscover', 'autoconfig', '_domainkey', 'dkim', 'spf', 'dmarc',
    ],

    'whmcs' => [
        'fa' => env('WHMCS_URL_FA', 'https://my.servernet.ir'),
        'en' => env('WHMCS_URL_EN', 'https://my.servernet.cloud'),
        'tr' => env('WHMCS_URL_TR', 'https://my.servernet.cloud'),
    ],

    /*
    |----------------------------------------------------------------------
    | دسترسی API خود WHMCS — ترکی از همان WHMCS بین‌المللی (cloud) می‌خواند
    |----------------------------------------------------------------------
    */
    'whmcs_api' => [
        'fa' => [
            'url'        => env('WHMCS_FA_API_URL', 'https://my.servernet.ir/includes/api.php'),
            'identifier' => env('WHMCS_FA_API_IDENTIFIER'),
            'secret'     => env('WHMCS_FA_API_SECRET'),
            'currency'   => env('WHMCS_FA_CURRENCY_ID'),
        ],
        'en' => [
            'url'        => env('WHMCS_EN_API_URL', 'https://my.servernet.cloud/includes/api.php'),
            'identifier' => env('WHMCS_EN_API_IDENTIFIER'),
            'secret'     => env('WHMCS_EN_API_SECRET'),
            'currency'   => env('WHMCS_EN_CURRENCY_ID'),
        ],
        'tr' => [
            'url'        => env('WHMCS_EN_API_URL', 'https://my.servernet.cloud/includes/api.php'),
            'identifier' => env('WHMCS_EN_API_IDENTIFIER'),
            'secret'     => env('WHMCS_EN_API_SECRET'),
            'currency'   => env('WHMCS_EN_CURRENCY_ID'),
        ],
    ],

    /*
    | شبکه‌های اجتماعی — اینستاگرام **زبان‌محور** است.
    |
    | 🔴 سه صفحهٔ جدا داریم و هر کدام به زبانِ خودش می‌نویسد. تا امروز هر سه
    | نسخهٔ سایت به صفحهٔ فارسی لینک می‌دادند، یعنی بازدیدکنندهٔ ترک یا انگلیسی
    | روی صفحه‌ای می‌افتاد که یک کلمه‌اش را نمی‌فهمد — بدتر از نداشتنِ لینک،
    | چون کلیک کرده و برنمی‌گردد.
    |
    | ⚠️ خواندنش از `site_social()` است نه مستقیم از این‌جا، دقیقاً مثلِ
    | شمارهٔ تماس که `site_contact()` زبان‌محور می‌کند.
    */
    'social' => [
        'linkedin'     => env('SITE_LINKEDIN', 'https://www.linkedin.com/company/servernet-co/'),
        'instagram'    => env('SITE_INSTAGRAM_FA', 'https://www.instagram.com/servernet.ir/'),
        'instagram_en' => env('SITE_INSTAGRAM_EN', 'https://www.instagram.com/servernet.cloud/'),
        'instagram_tr' => env('SITE_INSTAGRAM_TR', 'https://www.instagram.com/servernet.tr/'),
    ],

    'products' => [
        ['icon' => 'globe',  'pid' => 1, 'eur' => 1.99, 'irt' => 149000, 'link' => ['hosting', 'linux'],
         'en' => ['t' => 'Linux Hosting', 'd' => 'Fast NVMe shared hosting with cPanel/DirectAdmin, free SSL and daily backups.'],
         'fa' => ['t' => 'هاست لینوکس', 'd' => 'هاست اشتراکی پرسرعت NVMe با سی‌پنل/دایرکت‌ادمین، SSL رایگان و بکاپ روزانه.'],
         'tr' => ['t' => 'Linux web barındırma', 'd' => 'cPanel veya DirectAdmin ile hızlı NVMe depolama, ücretsiz SSL ve günlük yedekleme.'],
         'ru' => ['t' => 'Linux-хостинг', 'd' => 'Виртуальный хостинг на NVMe с cPanel или DirectAdmin, бесплатным SSL и ежедневным резервным копированием.'],
         'az' => ['t' => 'Linux hostinqi', 'd' => 'cPanel və ya DirectAdmin, pulsuz SSL və gündəlik ehtiyat nüsxələrlə sürətli NVMe paylaşılan hostinq.'],
         'fr' => ['t' => 'Hébergement Linux', 'd' => 'Hébergement partagé NVMe rapide avec cPanel ou DirectAdmin, SSL gratuit et sauvegardes quotidiennes.'],
         'ar' => ['t' => 'استضافة Linux', 'd' => 'استضافة NVMe مشتركة وسريعة مع cPanel أو DirectAdmin وشهادة SSL مجانية ونسخ احتياطية يومية.']],
        ['icon' => 'zap',    'pid' => 2, 'eur' => 2.49, 'irt' => 250000, 'link' => ['hosting', 'wordpress'],
         'en' => ['t' => 'WordPress Hosting', 'd' => 'Optimized stack for WordPress & WooCommerce with staging and caching built in.'],
         'fa' => ['t' => 'هاست وردپرس', 'd' => 'بهینه‌شده برای وردپرس و ووکامرس همراه با کش اختصاصی و محیط استیجینگ.'],
         'tr' => ['t' => 'WordPress barındırma', 'd' => 'WordPress ve WooCommerce için optimize edilmiş altyapı, test ortamı ve önbellek.'],
         'ru' => ['t' => 'Хостинг WordPress', 'd' => 'Хостинг для WordPress и WooCommerce со встроенным кэшем и тестовой копией сайта.'],
         'az' => ['t' => 'WordPress hostinqi', 'd' => 'Keşləmə və sınaq mühiti ilə WordPress və WooCommerce üçün optimallaşdırılmış hostinq.'],
         'fr' => ['t' => 'Hébergement WordPress', 'd' => 'Environnement optimisé pour WordPress et WooCommerce avec cache et site de préproduction intégrés.'],
         'ar' => ['t' => 'استضافة WordPress', 'd' => 'بيئة محسّنة لـ WordPress وWooCommerce مع التخزين المؤقت وبيئة اختبار مدمجة.']],
        ['icon' => 'cpu',    'pid' => 3, 'eur' => 4.90, 'irt' => 490000, 'link' => ['catalog', ['category' => 'vps', 'slug' => 'iran']],
         'en' => ['t' => 'VPS Servers', 'd' => 'Instant-deploy virtual servers with dedicated resources in Iran & Europe — monthly or hourly billing.'],
         'fa' => ['t' => 'سرور مجازی ایران و خارج', 'd' => 'تحویل آنی با منابع اختصاصی در ایران و اروپا — پرداخت ماهانه یا ساعتی.'],
         'tr' => ['t' => 'VPS Sunucular', 'd' => 'İran ve Avrupa\'da anında kurulan, kaynakları özel sanal sunucular — aylık veya saatlik.'],
         'ru' => ['t' => 'Виртуальные серверы (VPS)', 'd' => 'Виртуальные серверы с выделенными ресурсами и мгновенным развёртыванием в Иране и Европе — помесячная или почасовая оплата.'],
         'az' => ['t' => 'Virtual serverlər (VPS)', 'd' => 'İran və Avropada ayrılmış resursları olan, dərhal istifadəyə verilən virtual serverlər — aylıq və ya saatlıq ödəniş.'],
         'fr' => ['t' => 'Serveurs VPS', 'd' => 'Serveurs virtuels à déploiement immédiat et ressources dédiées en Iran et en Europe — facturation mensuelle ou horaire.'],
         'ar' => ['t' => 'خوادم VPS', 'd' => 'خوادم افتراضية تُنشر فورًا بموارد مخصصة في إيران وأوروبا — فوترة شهرية أو بالساعة.']],
        ['icon' => 'server', 'pid' => 4, 'eur' => 39,   'irt' => 4900000, 'link' => ['catalog', ['category' => 'dedicated', 'slug' => 'iran']],
         'en' => ['t' => 'Dedicated Servers', 'd' => 'Bare-metal power in Iran, Germany, France, Canada & the Netherlands.'],
         'fa' => ['t' => 'سرور اختصاصی', 'd' => 'قدرت سخت‌افزار اختصاصی در ایران، آلمان، فرانسه، کانادا و هلند.'],
         'tr' => ['t' => 'Fiziksel Sunucular', 'd' => 'İran, Almanya, Fransa, Kanada ve Hollanda\'da bare-metal güç.'],
         'ru' => ['t' => 'Выделенные серверы', 'd' => 'Выделенные физические серверы в Иране, Германии, Франции, Канаде и Нидерландах.'],
         'az' => ['t' => 'Ayrılmış fiziki serverlər', 'd' => 'İran, Almaniya, Fransa, Kanada və Niderlandda ayrılmış fiziki serverlərin gücü.'],
         'fr' => ['t' => 'Serveurs dédiés', 'd' => 'La puissance des serveurs physiques en Iran, en Allemagne, en France, au Canada et aux Pays-Bas.'],
         'ar' => ['t' => 'خوادم مخصصة', 'd' => 'قوة الخوادم الفعلية المخصصة في إيران وألمانيا وفرنسا وكندا وهولندا.']],
        ['icon' => 'cloud',  'pid' => 5, 'eur' => 5.90, 'irt' => 590000, 'link' => ['catalog', ['category' => 'cloud', 'slug' => 'iaas']],
         'en' => ['t' => 'Cloud Services', 'd' => 'Scalable cloud servers, object storage and load balancers — pay as you grow.'],
         'fa' => ['t' => 'خدمات ابری', 'd' => 'سرور ابری مقیاس‌پذیر، فضای ذخیره‌سازی و لودبالانسر — پرداخت به‌اندازه مصرف.'],
         'tr' => ['t' => 'Bulut Hizmetleri', 'd' => 'Ölçeklenebilir bulut sunucular, depolama ve yük dengeleyici — kullandıkça öde.'],
         'ru' => ['t' => 'Облачные сервисы', 'd' => 'Масштабируемые серверы, объектное хранилище и балансировщики нагрузки с оплатой по мере использования.'],
         'az' => ['t' => 'Bulud xidmətləri', 'd' => 'İstifadəyə görə ödənişlə miqyaslana bilən bulud serverləri, obyekt yaddaşı və yük balanslaşdırıcıları.'],
         'fr' => ['t' => 'Services cloud', 'd' => 'Serveurs cloud évolutifs, stockage objet et répartiteurs de charge avec paiement à l’usage.'],
         'ar' => ['t' => 'خدمات سحابية', 'd' => 'خوادم سحابية قابلة للتوسع وتخزين كائنات وموازنات أحمال مع الدفع حسب الاستخدام.']],
        ['icon' => 'db',     'pid' => 6, 'eur' => 9.99, 'irt' => 250000, 'link' => ['catalog', ['category' => 'domain', 'slug' => 'popular-tlds']],
         'en' => ['t' => 'Domains', 'd' => 'Register .com, .net, .io, .ir and 100+ TLDs with free DNS management.'],
         'fa' => ['t' => 'ثبت دامنه', 'd' => 'ثبت .com و .ir و بیش از ۱۰۰ پسوند دیگر با مدیریت DNS رایگان.'],
         'tr' => ['t' => 'Alan Adları', 'd' => '.com, .net, .io ve 100+ uzantıyı ücretsiz DNS yönetimiyle kaydedin.'],
         'ru' => ['t' => 'Доменные имена', 'd' => 'Регистрируйте домены .com, .net, .io, .ir и более 100 доменных зон с бесплатным управлением DNS.'],
         'az' => ['t' => 'Domen adları', 'd' => '.com, .net, .io, .ir və 100-dən çox domen uzantısını pulsuz DNS idarəetməsi ilə qeydiyyatdan keçirin.'],
         'fr' => ['t' => 'Noms de domaine', 'd' => 'Enregistrez des domaines en .com, .net, .io, .ir et dans plus de 100 extensions avec gestion DNS gratuite.'],
         'ar' => ['t' => 'أسماء النطاقات', 'd' => 'سجّل نطاقات .com و.net و.io و.ir وأكثر من 100 امتداد مع إدارة DNS مجانية.']],
    ],

    'plans' => [
        ['pid' => 11, 'eur' => 4.90,  'irt' => 490000,  'cpu' => '1 vCPU', 'ram' => '2 GB RAM',  'ssd' => '25 GB NVMe',  'tb' => '1 TB', 'en' => 'Starter',  'fa' => 'اقتصادی', 'tr' => 'Başlangıç', 'ru' => 'Стартовый', 'az' => 'Başlanğıc', 'fr' => 'Débutant', 'ar' => 'البداية'],
        ['pid' => 12, 'eur' => 9.90,  'irt' => 990000,  'cpu' => '2 vCPU', 'ram' => '4 GB RAM',  'ssd' => '60 GB NVMe',  'tb' => '3 TB', 'en' => 'Business', 'fa' => 'تجاری', 'tr' => 'İşletme', 'ru' => 'Бизнес', 'az' => 'Biznes', 'fr' => 'Entreprise', 'ar' => 'الأعمال', 'popular' => true],
        ['pid' => 13, 'eur' => 18.90, 'irt' => 1890000, 'cpu' => '4 vCPU', 'ram' => '8 GB RAM',  'ssd' => '120 GB NVMe', 'tb' => '5 TB', 'en' => 'Pro',      'fa' => 'حرفه‌ای', 'tr' => 'Pro', 'ru' => 'Профессиональный', 'az' => 'Peşəkar', 'fr' => 'Pro', 'ar' => 'احترافي'],
        ['pid' => 14, 'eur' => 34.90, 'irt' => 3490000, 'cpu' => '8 vCPU', 'ram' => '16 GB RAM', 'ssd' => '240 GB NVMe', 'tb' => '8 TB', 'en' => 'Elite',    'fa' => 'سازمانی', 'tr' => 'Elite', 'ru' => 'Элитный', 'az' => 'Elit', 'fr' => 'Élite', 'ar' => 'النخبة'],
    ],

    'enterprise' => [
        ['icon' => 'factory', 'wide' => true, 'tag' => 'Core', 'slug' => 'infrastructure',
         'en' => ['t' => 'Enterprise Infrastructure', 'd' => 'Design, supply and support of IT infrastructure for factories and large organizations — including physical server sales and datacenter solutions.'],
         'fa' => ['t' => 'زیرساخت سازمانی', 'd' => 'طراحی، تامین و پشتیبانی زیرساخت IT برای کارخانجات و سازمان‌های بزرگ — شامل فروش فیزیکی سرور و راهکارهای دیتاسنتر.'],
         'tr' => ['t' => 'Kurumsal Altyapı', 'd' => 'Fabrikalar ve büyük kuruluşlar için BT altyapısı tasarımı, tedariki ve desteği — fiziksel sunucu satışı ve veri merkezi çözümleri dahil.'],
         'ru' => ['t' => 'Корпоративная инфраструктура', 'd' => 'Проектируем, поставляем и поддерживаем ИТ-инфраструктуру для предприятий: от физических серверов до решений для дата-центров.'],
         'az' => ['t' => 'Korporativ infrastruktur', 'd' => 'Müəssisələr üçün fiziki serverlərdən data mərkəzi həllərinədək İT infrastrukturunun layihələndirilməsi, təchizatı və dəstəyi.'],
         'fr' => ['t' => 'Infrastructure d’entreprise', 'd' => 'Conception, fourniture et assistance d’infrastructures informatiques, des serveurs physiques aux solutions de centre de données.'],
         'ar' => ['t' => 'بنية تحتية للمؤسسات', 'd' => 'تصميم وتوريد ودعم البنية التحتية لتقنية المعلومات، من الخوادم الفعلية إلى حلول مراكز البيانات.']],
        ['icon' => 'mail', 'tag' => 'Amazon SES', 'route' => ['email.transactional'],
         'en' => ['t' => 'Business & Transactional Email', 'd' => 'Business mailboxes plus bulk/transactional email on Amazon SES — SPF/DKIM/DMARC, SMTP & API, full setup.'],
         'fa' => ['t' => 'ایمیل سازمانی و تراکنشی', 'd' => 'صندوق‌های ایمیل سازمانی به‌همراه ارسال انبوه و تراکنشی روی Amazon SES — SPF/DKIM/DMARC، SMTP و API و راه‌اندازی کامل.'],
         'tr' => ['t' => 'Kurumsal ve İşlemsel E-posta', 'd' => 'Kurumsal posta kutuları ve Amazon SES üzerinde toplu/işlemsel e-posta — SPF/DKIM/DMARC, SMTP ve API, tam kurulum.'],
         'ru' => ['t' => 'Корпоративная и транзакционная почта', 'd' => 'Почтовые ящики для бизнеса, транзакционные и массовые рассылки через Amazon SES; настройка SPF, DKIM, DMARC, SMTP и API.'],
         'az' => ['t' => 'Korporativ və əməliyyat e-poçtu', 'd' => 'Biznes poçt qutuları, Amazon SES üzərindən əməliyyat və toplu e-poçt göndərişi, SPF, DKIM, DMARC, SMTP və API quraşdırılması.'],
         'fr' => ['t' => 'E-mail professionnel et transactionnel', 'd' => 'Boîtes professionnelles et envois transactionnels ou groupés via Amazon SES, avec configuration SPF, DKIM, DMARC, SMTP et API.'],
         'ar' => ['t' => 'بريد أعمال ومعاملات', 'd' => 'صناديق بريد للأعمال ورسائل معاملات أو رسائل جماعية عبر Amazon SES مع إعداد SPF وDKIM وDMARC وSMTP وAPI.']],
        ['icon' => 'bot', 'tag' => 'AI', 'slug' => 'ai-agents',
         'en' => ['t' => 'AI Agents', 'd' => 'Custom AI agents that automate support, sales and internal processes.'],
         'fa' => ['t' => 'طراحی AI Agent', 'd' => 'ایجنت‌های هوش مصنوعی اختصاصی برای اتوماسیون پشتیبانی، فروش و فرایندها.'],
         'tr' => ['t' => 'Yapay Zeka Ajanları', 'd' => 'Destek, satış ve iç süreçleri otomatikleştiren özel AI ajanları.'],
         'ru' => ['t' => 'ИИ-агенты', 'd' => 'Разрабатываем ИИ-агентов для автоматизации поддержки, продаж и внутренних процессов.'],
         'az' => ['t' => 'Süni intellekt agentləri', 'd' => 'Dəstək, satış və daxili proseslərin avtomatlaşdırılması üçün xüsusi süni intellekt agentləri.'],
         'fr' => ['t' => 'Agents d’intelligence artificielle', 'd' => 'Agents d’IA sur mesure pour automatiser l’assistance, les ventes et les processus internes.'],
         'ar' => ['t' => 'وكلاء ذكاء اصطناعي', 'd' => 'وكلاء ذكاء اصطناعي مخصصون لأتمتة الدعم والمبيعات والعمليات الداخلية.']],
        ['icon' => 'flow', 'slug' => 'bpmn-erp',
         'en' => ['t' => 'BPMN & ERP', 'd' => 'Process design and implementation of BPMN workflows and ERP systems.'],
         'fa' => ['t' => 'BPMN و ERP', 'd' => 'طراحی فرایند و پیاده‌سازی BPMN و سیستم‌های ERP سازمانی.'],
         'tr' => ['t' => 'BPMN & ERP', 'd' => 'BPMN iş akışları ve ERP sistemlerinin tasarımı ve uygulanması.'],
         'ru' => ['t' => 'BPMN и ERP', 'd' => 'Проектируем и внедряем рабочие процессы BPMN и системы ERP.'],
         'az' => ['t' => 'BPMN və ERP', 'd' => 'BPMN iş axınlarının və ERP sistemlərinin layihələndirilməsi və tətbiqi.'],
         'fr' => ['t' => 'BPMN et ERP', 'd' => 'Conception des processus et mise en œuvre de flux BPMN et de systèmes ERP.'],
         'ar' => ['t' => 'BPMN وERP', 'd' => 'تصميم العمليات وتنفيذ تدفقات عمل BPMN وأنظمة ERP.']],
        ['icon' => 'layout', 'slug' => 'web-design',
         'en' => ['t' => 'Web Design & App Builder', 'd' => 'Professional website design plus ready-made apps and no-code builder.'],
         'fa' => ['t' => 'طراحی سایت و اپ‌ساز', 'd' => 'طراحی حرفه‌ای وب‌سایت به‌همراه برنامه‌های آماده و اپلیکیشن‌ساز.'],
         'tr' => ['t' => 'Web Tasarım & Uygulama Oluşturucu', 'd' => 'Profesyonel web tasarımı, hazır uygulamalar ve kodsuz oluşturucu.'],
         'ru' => ['t' => 'Веб-дизайн и конструктор приложений', 'd' => 'Создаём сайты, предлагаем готовые приложения и конструктор без кода.'],
         'az' => ['t' => 'Veb dizayn və tətbiq qurucusu', 'd' => 'Peşəkar veb dizayn, hazır tətbiqlər və kod yazmadan işləyən tətbiq qurucusu.'],
         'fr' => ['t' => 'Conception web et créateur d’applications', 'd' => 'Conception professionnelle de sites, applications prêtes à l’emploi et créateur sans code.'],
         'ar' => ['t' => 'تصميم الويب ومنشئ التطبيقات', 'd' => 'تصميم مواقع احترافي وتطبيقات جاهزة ومنشئ تطبيقات من دون برمجة.']],
        ['icon' => 'trend', 'slug' => 'seo-services',
         'en' => ['t' => 'SEO Services', 'd' => 'Technical SEO, content strategy and measurable organic growth.'],
         'fa' => ['t' => 'خدمات سئو', 'd' => 'سئوی تکنیکال، استراتژی محتوا و رشد ارگانیک قابل اندازه‌گیری.'],
         'tr' => ['t' => 'SEO Hizmetleri', 'd' => 'Teknik SEO, içerik stratejisi ve ölçülebilir organik büyüme.'],
         'ru' => ['t' => 'SEO-услуги', 'd' => 'Техническое SEO, стратегия контента и измеримый рост органического трафика.'],
         'az' => ['t' => 'SEO xidmətləri', 'd' => 'Texniki SEO, məzmun strategiyası və ölçülə bilən orqanik trafik artımı.'],
         'fr' => ['t' => 'Services SEO', 'd' => 'Référencement technique, stratégie de contenu et croissance organique mesurable.'],
         'ar' => ['t' => 'خدمات تحسين محركات البحث', 'd' => 'تحسين تقني لمحركات البحث واستراتيجية محتوى ونمو عضوي قابل للقياس.']],
        ['icon' => 'wrench', 'wide' => true, 'tag' => '24/7', 'slug' => 'managed',
         'en' => ['t' => 'Managed Services', 'd' => 'Server management, monitoring, security hardening and disaster recovery — handled end-to-end by our experts so your team focuses on the business.'],
         'fa' => ['t' => 'مدیریت سرور', 'd' => 'مدیریت، مانیتورینگ، امن‌سازی و بازیابی بحران — به‌صورت کامل توسط متخصصان ما، تا تیم شما روی کسب‌وکار تمرکز کند.'],
         'tr' => ['t' => 'Yönetilen Hizmetler', 'd' => 'Sunucu yönetimi, izleme, güvenlik sıkılaştırma ve felaket kurtarma — uçtan uca uzmanlarımızda; siz işinize odaklanın.'],
         'ru' => ['t' => 'Управление серверами', 'd' => 'Берём на себя администрирование, мониторинг, усиление защиты и восстановление после сбоев.'],
         'az' => ['t' => 'İdarə olunan xidmətlər', 'd' => 'Serverlərin idarə edilməsi, monitorinq, təhlükəsizliyin gücləndirilməsi və nasazlıqdan sonra bərpa işlərini mütəxəssislərimiz görür.'],
         'fr' => ['t' => 'Services infogérés', 'd' => 'Administration, surveillance, renforcement de la sécurité et reprise après sinistre assurés de bout en bout par nos spécialistes.'],
         'ar' => ['t' => 'خدمات مُدارة', 'd' => 'إدارة الخوادم ومراقبتها وتعزيز أمانها والتعافي من الكوارث بالكامل على يد خبرائنا.']],
    ],

    'why' => [
        ['icon' => 'headset', 'en' => ['t' => '24/7 Support', 'd' => 'Real experts, every hour of every day.'],          'fa' => ['t' => 'پشتیبانی ۲۴/۷', 'd' => 'متخصصان واقعی، در تمام ساعات شبانه‌روز.'],   'tr' => ['t' => '7/24 Destek', 'd' => 'Gerçek uzmanlar, günün her saati.'],
         'ru' => ['t' => 'Поддержка 24/7', 'd' => 'Наши специалисты на связи круглосуточно.'],
         'az' => ['t' => '24/7 dəstək', 'd' => 'Mütəxəssislərimiz günün istənilən saatında kömək edir.'],
         'fr' => ['t' => 'Assistance 24 h/24 et 7 j/7', 'd' => 'De vrais spécialistes sont disponibles à toute heure.'],
         'ar' => ['t' => 'دعم على مدار الساعة 24/7', 'd' => 'خبراء حقيقيون متاحون في جميع الأوقات.']],
        ['icon' => 'lock',    'en' => ['t' => 'Free SSL', 'd' => 'Every plan ships with SSL certificates.'],             'fa' => ['t' => 'SSL رایگان', 'd' => 'همه پلن‌ها همراه با گواهی SSL.'],                'tr' => ['t' => 'Ücretsiz SSL', 'd' => 'Tüm paketlerde SSL sertifikası dahil.'],
         'ru' => ['t' => 'Бесплатный SSL', 'd' => 'SSL-сертификаты включены в тарифы.'],
         'az' => ['t' => 'Pulsuz SSL', 'd' => 'Tariflərə SSL sertifikatları daxildir.'],
         'fr' => ['t' => 'SSL gratuit', 'd' => 'Les certificats SSL sont inclus dans chaque offre.'],
         'ar' => ['t' => 'شهادة SSL مجانية', 'd' => 'تتضمن كل باقة شهادات SSL.']],
        ['icon' => 'restore', 'en' => ['t' => 'Backup & Restore', 'd' => 'Automated daily backups, one-click restore.'], 'fa' => ['t' => 'بکاپ و بازیابی', 'd' => 'بکاپ خودکار روزانه با بازیابی یک‌کلیکی.'],   'tr' => ['t' => 'Yedekleme & Geri Yükleme', 'd' => 'Otomatik günlük yedek, tek tıkla geri yükleme.'],
         'ru' => ['t' => 'Резервное копирование и восстановление', 'd' => 'Ежедневные автоматические копии и восстановление в один клик.'],
         'az' => ['t' => 'Ehtiyat nüsxə və bərpa', 'd' => 'Hər gün avtomatik ehtiyat nüsxə və bir kliklə bərpa.'],
         'fr' => ['t' => 'Sauvegarde et restauration', 'd' => 'Sauvegardes quotidiennes automatiques et restauration en un clic.'],
         'ar' => ['t' => 'النسخ الاحتياطي والاستعادة', 'd' => 'نسخ احتياطية يومية تلقائية واستعادة بنقرة واحدة.']],
        ['icon' => 'coins', 'en' => ['t' => 'Clear cancellation terms', 'd' => '14-day guarantee for eligible Iran hosting only; server purchases are non-refundable under our commercial policy.'], 'fa' => ['t' => 'شرایط شفاف لغو', 'd' => 'ضمانت ۱۴ روزه فقط برای هاست مشمول ایران؛ خرید سرور طبق سیاست تجاری بدون استرداد است.'], 'tr' => ['t' => 'Açık iptal şartları', 'd' => '14 gün garanti yalnızca uygun İran hosting için; ticari politikamızda sunucu alımları iade edilmez.'],
         'ru' => ['t' => 'Прозрачные условия отмены', 'd' => 'Гарантия 14 дней действует только для подходящих тарифов хостинга в Иране. Покупка сервера по коммерческим условиям не подлежит возврату.'],
         'az' => ['t' => 'Aydın ləğv şərtləri', 'd' => '14 günlük zəmanət yalnız İranda uyğun hostinq tariflərinə aiddir. Kommersiya qaydalarına görə server alışları üzrə ödəniş geri qaytarılmır.'],
         'fr' => ['t' => 'Conditions d’annulation claires', 'd' => 'La garantie de 14 jours concerne uniquement les offres d’hébergement iraniennes éligibles ; les achats de serveurs ne sont pas remboursables selon notre politique commerciale.'],
         'ar' => ['t' => 'شروط إلغاء واضحة', 'd' => 'ينطبق ضمان 14 يومًا على باقات الاستضافة المؤهلة في إيران فقط؛ ولا تُسترد قيمة شراء الخوادم وفق سياستنا التجارية.']],
        ['icon' => 'hdd',     'en' => ['t' => 'NVMe Performance', 'd' => 'No speed limits — latest-gen hardware.'],      'fa' => ['t' => 'سرعت NVMe', 'd' => 'بدون محدودیت سرعت — سخت‌افزار نسل جدید.'],        'tr' => ['t' => 'NVMe Performansı', 'd' => 'Hız sınırı yok — son nesil donanım.'],
         'ru' => ['t' => 'Производительность NVMe', 'd' => 'Современное оборудование без ограничения скорости.'],
         'az' => ['t' => 'NVMe performansı', 'd' => 'Sürət məhdudiyyəti olmayan müasir avadanlıq.'],
         'fr' => ['t' => 'Performances NVMe', 'd' => 'Matériel de dernière génération sans limitation de vitesse.'],
         'ar' => ['t' => 'أداء NVMe', 'd' => 'عتاد حديث من دون قيود على السرعة.']],
        ['icon' => 'gift',    'en' => ['t' => 'Free Domain', 'd' => 'Free domain with annual hosting plans.'],           'fa' => ['t' => 'دامنه رایگان', 'd' => 'دامنه رایگان همراه پلن‌های سالانه.'],           'tr' => ['t' => 'Ücretsiz Alan Adı', 'd' => 'Yıllık hosting paketlerinde ücretsiz alan adı.'],
         'ru' => ['t' => 'Бесплатный домен', 'd' => 'Домен в подарок на годовых тарифах хостинга.'],
         'az' => ['t' => 'Pulsuz domen', 'd' => 'İllik hostinq tarifləri ilə pulsuz domen.'],
         'fr' => ['t' => 'Domaine gratuit', 'd' => 'Un domaine offert avec les offres d’hébergement annuelles.'],
         'ar' => ['t' => 'نطاق مجاني', 'd' => 'نطاق مجاني مع باقات الاستضافة السنوية.']],
    ],

    'locations' => [
        ['en' => 'Tehran, Iran',           'fa' => 'تهران، ایران',      'tr' => 'Tahran, İran',          'ru' => 'Тегеран, Иран',          'az' => 'Tehran, İran',          'fr' => 'Téhéran, Iran',           'ar' => 'طهران، إيران'],
        ['en' => 'Frankfurt, Germany',     'fa' => 'فرانکفورت، آلمان',  'tr' => 'Frankfurt, Almanya',     'ru' => 'Франкфурт, Германия',    'az' => 'Frankfurt, Almaniya',    'fr' => 'Francfort, Allemagne',     'ar' => 'فرانكفورت، ألمانيا'],
        ['en' => 'Paris, France',          'fa' => 'پاریس، فرانسه',     'tr' => 'Paris, Fransa',          'ru' => 'Париж, Франция',         'az' => 'Paris, Fransa',          'fr' => 'Paris, France',            'ar' => 'باريس، فرنسا'],
        ['en' => 'Amsterdam, Netherlands', 'fa' => 'آمستردام، هلند',    'tr' => 'Amsterdam, Hollanda',     'ru' => 'Амстердам, Нидерланды',  'az' => 'Amsterdam, Niderland',   'fr' => 'Amsterdam, Pays-Bas',      'ar' => 'أمستردام، هولندا'],
        ['en' => 'Toronto, Canada',        'fa' => 'تورنتو، کانادا',    'tr' => 'Toronto, Kanada',        'ru' => 'Торонто, Канада',        'az' => 'Toronto, Kanada',        'fr' => 'Toronto, Canada',          'ar' => 'تورونتو، كندا'],
    ],

    'faqs' => [
        ['en' => ['q' => 'How fast is my service activated?', 'a' => 'Hosting, VPS and domains are activated instantly after payment through our automated system. Dedicated servers are typically delivered within 24 hours.'],
         'fa' => ['q' => 'سرویس من چقدر سریع فعال می‌شود؟', 'a' => 'هاست، سرور مجازی و دامنه بلافاصله پس از پرداخت به‌صورت خودکار فعال می‌شوند. سرورهای اختصاصی معمولاً ظرف ۲۴ ساعت تحویل داده می‌شوند.'],
         'tr' => ['q' => 'Hizmetim ne kadar sürede aktifleşir?', 'a' => 'Hosting, VPS ve alan adları ödeme sonrası otomatik olarak anında aktifleşir. Fiziksel sunucular genellikle 24 saat içinde teslim edilir.'],
         'ru' => ['q' => 'Как быстро активируется услуга?', 'a' => 'Хостинг, VPS и домены активируются автоматически сразу после оплаты. Выделенные серверы обычно предоставляются в течение 24 часов.'],
         'az' => ['q' => 'Xidmətim nə qədər tez aktivləşir?', 'a' => 'Hostinq, VPS və domenlər ödənişdən dərhal sonra avtomatik aktivləşir. Fiziki serverlər adətən 24 saat ərzində təhvil verilir.'],
         'fr' => ['q' => 'Dans quel délai mon service est-il activé ?', 'a' => 'L’hébergement, les VPS et les domaines sont activés automatiquement dès le paiement. Les serveurs dédiés sont généralement livrés sous 24 heures.'],
         'ar' => ['q' => 'ما سرعة تفعيل خدمتي؟', 'a' => 'تُفعّل خدمات الاستضافة وVPS والنطاقات تلقائيًا فور الدفع. وعادةً ما تُسلّم الخوادم المخصصة خلال 24 ساعة.']],
        ['en' => ['q' => 'Can I pay in Euros or Iranian Toman?', 'a' => 'Yes — everything is handled in your ServerNet console: Iranian customers pay in Toman, international customers in EUR. Switch language above to see local pricing.'],
         'fa' => ['q' => 'پرداخت به تومان یا یورو ممکن است؟', 'a' => 'بله — همه‌چیز در کنسول کاربری سرورنت انجام می‌شود: کاربران ایرانی به تومان و کاربران بین‌المللی به یورو پرداخت می‌کنند.'],
         'tr' => ['q' => 'Euro ile ödeme yapabilir miyim?', 'a' => 'Evet — her şey ServerNet konsolunuzda yapılır: İranlı müşteriler Toman, uluslararası müşteriler EUR öder.'],
         'ru' => ['q' => 'В какой валюте можно оплатить услуги?', 'a' => 'Международные клиенты оплачивают услуги в евро, а клиенты в Иране — в томанах. Доступные способы оплаты указаны в личном кабинете.'],
         'az' => ['q' => 'Xidmət haqqını hansı valyutada ödəyə bilərəm?', 'a' => 'Beynəlxalq müştərilər avro, İrandakı müştərilər isə tümənlə ödəniş edir. Mövcud ödəniş üsulları şəxsi kabinetdə göstərilir.'],
         'fr' => ['q' => 'Dans quelle devise puis-je payer ?', 'a' => 'Les clients internationaux paient en euros et les clients en Iran en tomans. Les moyens de paiement disponibles sont affichés dans la console client.'],
         'ar' => ['q' => 'بأي عملة يمكنني الدفع؟', 'a' => 'يدفع العملاء الدوليون باليورو والعملاء داخل إيران بالتومان. وتظهر وسائل الدفع المتاحة في لوحة العميل.']],
        ['en' => ['q' => 'Do you help with server migration?', 'a' => 'Absolutely. Our team migrates your websites and servers from any provider, free of charge and with zero-downtime planning.'],
         'fa' => ['q' => 'در انتقال سرور کمک می‌کنید؟', 'a' => 'بله. تیم ما وب‌سایت‌ها و سرورهای شما را از هر شرکت دیگری، رایگان و با برنامه‌ریزی بدون قطعی منتقل می‌کند.'],
         'tr' => ['q' => 'Sunucu taşımada yardımcı oluyor musunuz?', 'a' => 'Kesinlikle. Ekibimiz web sitelerinizi ve sunucularınızı herhangi bir sağlayıcıdan ücretsiz ve kesintisiz taşır.'],
         'ru' => ['q' => 'Вы помогаете с переносом сайтов и серверов?', 'a' => 'Да. Наша команда бесплатно переносит сайты и серверы от других провайдеров и планирует работы так, чтобы избежать простоя.'],
         'az' => ['q' => 'Sayt və serverlərin köçürülməsinə kömək edirsiniz?', 'a' => 'Bəli. Sayt və serverlərinizi digər provayderlərdən pulsuz köçürürük və dayanmanın qarşısını almaq üçün işləri əvvəlcədən planlaşdırırıq.'],
         'fr' => ['q' => 'Aidez-vous à migrer des sites et des serveurs ?', 'a' => 'Oui. Notre équipe migre gratuitement vos sites et serveurs depuis un autre fournisseur et planifie l’intervention afin d’éviter toute interruption.'],
         'ar' => ['q' => 'هل تساعدون في نقل المواقع والخوادم؟', 'a' => 'نعم. ينقل فريقنا مواقعك وخوادمك من مزود آخر مجانًا ويخطط للعمل لتجنب انقطاع الخدمة.']],
        ['en' => ['q' => 'Do you offer custom enterprise solutions?', 'a' => 'Yes — infrastructure design, physical server supply, AI agents, BPMN/ERP implementation and more. Contact our solutions team for a free consultation.'],
         'fa' => ['q' => 'راهکار اختصاصی سازمانی هم دارید؟', 'a' => 'بله — طراحی زیرساخت، تامین فیزیکی سرور، ایجنت‌های هوش مصنوعی، پیاده‌سازی BPMN/ERP و بیشتر. برای مشاوره رایگان با تیم راهکارها تماس بگیرید.'],
         'tr' => ['q' => 'Kuruma özel çözümler sunuyor musunuz?', 'a' => 'Evet — altyapı tasarımı, fiziksel sunucu tedariki, AI ajanları, BPMN/ERP uygulamaları ve daha fazlası. Ücretsiz danışmanlık için ekibimizle iletişime geçin.'],
         'ru' => ['q' => 'Предлагаете ли вы корпоративные решения на заказ?', 'a' => 'Да. Мы проектируем инфраструктуру, поставляем физические серверы, разрабатываем ИИ-агентов и внедряем BPMN и ERP. Обратитесь к нашей команде за бесплатной консультацией.'],
         'az' => ['q' => 'Xüsusi korporativ həllər təklif edirsiniz?', 'a' => 'Bəli. İnfrastrukturu layihələndirir, fiziki serverləri təchiz edir, süni intellekt agentləri hazırlayır, BPMN və ERP tətbiq edirik. Pulsuz məsləhət üçün komandamızla əlaqə saxlayın.'],
         'fr' => ['q' => 'Proposez-vous des solutions d’entreprise sur mesure ?', 'a' => 'Oui. Nous concevons l’infrastructure, fournissons des serveurs physiques, créons des agents d’IA et mettons en œuvre BPMN et ERP. Contactez notre équipe pour une consultation gratuite.'],
         'ar' => ['q' => 'هل تقدمون حلولًا مخصصة للمؤسسات؟', 'a' => 'نعم. نصمم البنية التحتية ونوفر الخوادم الفعلية ونطور وكلاء الذكاء الاصطناعي وننفذ BPMN وERP. تواصل مع فريقنا للحصول على استشارة مجانية.']],
    ],

    /*
    |----------------------------------------------------------------------
    | 🔴 نوارِ «مورد اعتماد» — عمداً خالی
    |----------------------------------------------------------------------
    |
    | این‌جا نامِ اسنپ، دیجی‌کالا، زومیت، کوئرا، ایوند و پرسلاین بود و روی
    | صفحهٔ اول زیرِ برچسبِ «مورد اعتماد بیش از ۱۰ هزار کسب‌وکار» می‌چرخید — در
    | هر سه زبان.
    |
    | این «نداشتنِ مدرک» نبود؛ یک ادعای **قابلِ ابطال** دربارهٔ شرکت‌های واقعی و
    | قابلِ شناسایی بود. یک تماسِ حقوقی از سمتِ هرکدام کافی بود، و بدتر از آن:
    | کسی که یک ادعای دروغِ راستی‌آزمایی‌پذیر پیدا کند، به SLA و صفحهٔ وضعیت و
    | آپتایمِ ما هم شک می‌کند. یعنی همان لایهٔ اعتمادی که گلوگاهِ کسب‌وکار
    | تشخیص داده شده، از پایه بی‌اعتبار می‌شد.
    |
    | ⚠️ خالی‌بودنش عمدی است و ویو با `@if` کنار می‌گذاردش — بلوکِ خالی از
    | بلوکِ دروغ بهتر است.
    |
    | برای پرکردنش سه چیز لازم است، نه بیشتر: نامِ مشتریِ واقعی، **اجازهٔ
    | کتبی**، و ترجیحاً یک نقلِ قولِ کوتاه با لینکِ سایتش.
    */
    'brands' => [],

    /*
    |----------------------------------------------------------------------
    | تخفیف پرداخت سالانه (درصد)
    |----------------------------------------------------------------------
    */
    'yearly_discount' => 20,

    /*
    |----------------------------------------------------------------------
    | پسوندهای منتخب برای نمایش در صفحه اصلی (قیمت زنده از WHMCS)
    |----------------------------------------------------------------------
    */
    'featured_tlds' => ['.com', '.ir', '.net', '.org', '.io', '.co', '.shop', '.site', '.online', '.dev', '.cloud', '.ai'],

    /*
    |----------------------------------------------------------------------
    | پسوندهای نمونه — فقط fallback وقتی WHMCS API در دسترس نیست
    |----------------------------------------------------------------------
    */
    'tlds' => [
        ['tld' => '.com',   'irt' => 1290000, 'eur' => 12.90],
        ['tld' => '.ir',    'irt' => 165000,  'eur' => 3.90],
        ['tld' => '.net',   'irt' => 1590000, 'eur' => 14.90],
        ['tld' => '.org',   'irt' => 1490000, 'eur' => 13.90],
        ['tld' => '.io',    'irt' => 4900000, 'eur' => 49.00],
        ['tld' => '.co',    'irt' => 3400000, 'eur' => 33.00],
        ['tld' => '.dev',   'irt' => 1690000, 'eur' => 16.90],
        ['tld' => '.shop',  'irt' => 490000,  'eur' => 4.90],
        ['tld' => '.cloud', 'irt' => 990000,  'eur' => 9.90],
        ['tld' => '.ai',    'irt' => 9800000, 'eur' => 95.00],
    ],

    /*
    |----------------------------------------------------------------------
    | مگامنوی «محصولات» — تب‌ها و گروه‌های هر تب
    |----------------------------------------------------------------------
    */
    'mega' => [
        'hosting' => [
            'icon' => 'globe',
            'fa' => ['t' => 'هاست', 'd' => 'میزبانی وب پرسرعت NVMe'],
            'en' => ['t' => 'Hosting', 'd' => 'Blazing-fast NVMe web hosting'],
            'tr' => ['t' => 'Web barındırma', 'd' => 'Yüksek hızlı NVMe depolama ile web barındırma'], 'ru' => ['t' => 'Хостинг', 'd' => 'Быстрый веб-хостинг на NVMe'], 'az' => ['t' => 'Hostinq', 'd' => 'Yüksək sürətli NVMe veb-hostinq'], 'fr' => ['t' => 'Hébergement', 'd' => 'Hébergement web NVMe très rapide'], 'ar' => ['t' => 'الاستضافة', 'd' => 'استضافة ويب فائقة السرعة بتقنية NVMe'],
            'groups' => [
                ['fa' => 'بر اساس کاربرد', 'en' => 'By use case', 'tr' => 'Kullanım amacına göre', 'ru' => 'По назначению', 'az' => 'İstifadə məqsədinə görə', 'fr' => 'Par usage', 'ar' => 'حسب الاستخدام', 'items' => [
                    ['slug' => 'wordpress',   'fa' => 'هاست وردپرس', 'en' => 'WordPress Hosting', 'tr' => 'WordPress barındırma', 'ru' => 'Хостинг WordPress', 'az' => 'WordPress hostinqi', 'fr' => 'Hébergement WordPress', 'ar' => 'استضافة WordPress'],
                    ['slug' => 'woocommerce', 'fa' => 'هاست ووکامرس', 'en' => 'WooCommerce Hosting', 'tr' => 'WooCommerce barındırma', 'ru' => 'Хостинг WooCommerce', 'az' => 'WooCommerce hostinqi', 'fr' => 'Hébergement WooCommerce', 'ar' => 'استضافة WooCommerce'],
                    ['slug' => 'python',      'fa' => 'هاست پایتون', 'en' => 'Python Hosting', 'tr' => 'Python barındırma', 'ru' => 'Хостинг Python', 'az' => 'Python hostinqi', 'fr' => 'Hébergement Python', 'ar' => 'استضافة Python'],
                    ['slug' => 'download',    'fa' => 'هاست دانلود', 'en' => 'Download Hosting', 'tr' => 'Dosya barındırma', 'ru' => 'Хостинг для загрузок', 'az' => 'Yükləmə hostinqi', 'fr' => 'Hébergement de téléchargements', 'ar' => 'استضافة التنزيلات'],
                    ['slug' => 'email',       'fa' => 'هاست ایمیل', 'en' => 'Email Hosting', 'tr' => 'E-posta barındırma', 'ru' => 'Почтовый хостинг', 'az' => 'E-poçt hostinqi', 'fr' => 'Hébergement e-mail', 'ar' => 'استضافة البريد الإلكتروني'],
                    ['slug' => 'backup',      'fa' => 'هاست بکاپ', 'en' => 'Backup Hosting', 'tr' => 'Yedekleme alanı', 'ru' => 'Хостинг резервных копий', 'az' => 'Ehtiyat nüsxə hostinqi', 'fr' => 'Hébergement de sauvegarde', 'ar' => 'استضافة النسخ الاحتياطي'],
                ]],
                ['fa' => 'بر اساس سیستم‌عامل', 'en' => 'By operating system', 'tr' => 'İşletim sistemine göre', 'ru' => 'По операционной системе', 'az' => 'Əməliyyat sisteminə görə', 'fr' => 'Par système d\'exploitation', 'ar' => 'حسب نظام التشغيل', 'items' => [
                    ['slug' => 'linux',   'fa' => 'هاست لینوکس', 'en' => 'Linux Hosting', 'tr' => 'Linux web barındırma', 'ru' => 'Хостинг Linux', 'az' => 'Linux hostinqi', 'fr' => 'Hébergement Linux', 'ar' => 'استضافة Linux'],
                    ['slug' => 'windows', 'fa' => 'هاست ویندوز', 'en' => 'Windows Hosting', 'tr' => 'Windows web barındırma', 'ru' => 'Хостинг Windows', 'az' => 'Windows hostinqi', 'fr' => 'Hébergement Windows', 'ar' => 'استضافة Windows'],
                ]],
                // ترتیب عمدی: ارزان‌ترین پله اول، تا کاربرِ مردد قیمتِ ورودی را
                // اول ببیند. سی‌پنل زیرِ آن چون بیشترین جستجو را دارد.
                ['fa' => 'نمایندگی هاست', 'en' => 'Reseller hosting', 'tr' => 'Hosting bayiliği', 'ru' => 'Реселлинг хостинга', 'az' => 'Hostinq satıcılığı', 'fr' => 'Hébergement revendeur', 'ar' => 'إعادة بيع الاستضافة', 'items' => [
                    ['slug' => 'reseller-directadmin', 'fa' => 'نمایندگی هاست دایرکت‌ادمین', 'en' => 'DirectAdmin Reseller', 'tr' => 'DirectAdmin bayiliği', 'ru' => 'Реселлинг DirectAdmin', 'az' => 'DirectAdmin satıcılığı', 'fr' => 'Revendeur DirectAdmin', 'ar' => 'إعادة بيع DirectAdmin'],
                    ['slug' => 'reseller-linux',       'fa' => 'نمایندگی هاست سی‌پنل', 'en' => 'cPanel Reseller', 'tr' => 'cPanel bayiliği', 'ru' => 'Реселлинг cPanel', 'az' => 'cPanel satıcılığı', 'fr' => 'Revendeur cPanel', 'ar' => 'إعادة بيع cPanel'],
                    ['slug' => 'reseller-wordpress',   'fa' => 'نمایندگی هاست وردپرس', 'en' => 'WordPress Reseller', 'tr' => 'WordPress bayiliği', 'ru' => 'Реселлинг WordPress', 'az' => 'WordPress satıcılığı', 'fr' => 'Revendeur WordPress', 'ar' => 'إعادة بيع WordPress'],
                    ['slug' => 'reseller-windows',     'fa' => 'نمایندگی هاست ویندوز (پلسک)', 'en' => 'Windows / Plesk Reseller', 'tr' => 'Windows / Plesk bayiliği', 'ru' => 'Реселлинг Windows / Plesk', 'az' => 'Windows / Plesk satıcılığı', 'fr' => 'Revendeur Windows / Plesk', 'ar' => 'إعادة بيع Windows / Plesk'],
                ]],
            ],
        ],
        'domain' => [
            'icon' => 'db',
            'fa' => ['t' => 'دامنه', 'd' => 'ثبت، انتقال و مدیریت دامنه'],
            'en' => ['t' => 'Domains', 'd' => 'Register, transfer & manage'],
            'tr' => ['t' => 'Alan Adları', 'd' => 'Kayıt, transfer ve yönetim'], 'ru' => ['t' => 'Домены', 'd' => 'Регистрация, перенос и управление'], 'az' => ['t' => 'Domenlər', 'd' => 'Qeydiyyat, köçürmə və idarəetmə'], 'fr' => ['t' => 'Domaines', 'd' => 'Enregistrer, transférer et gérer'], 'ar' => ['t' => 'النطاقات', 'd' => 'التسجيل والنقل والإدارة'],
            'groups' => [
                /*
                | 🔴 اولین آیتم، **جستجوی واقعی** است.
                |
                | تا امروز منوی دامنه فقط به صفحاتِ بازاریابی می‌رفت و هیچ لینکی
                | به `/domains` — جایی که واقعاً می‌شود دامنه خرید — نداشت.
                | کسی که روی «دامنه» می‌زند می‌خواهد نامش را جستجو کند، نه
                | مقاله بخواند.
                */
                ['fa' => 'ثبت و انتقال دامنه', 'en' => 'Register & transfer', 'tr' => 'Kayıt ve transfer', 'ru' => 'Регистрация и перенос', 'az' => 'Qeydiyyat və köçürmə', 'fr' => 'Enregistrement et transfert', 'ar' => 'التسجيل والنقل', 'items' => [
                    ['route' => ['domain.search'], 'new' => true,
                        'fa' => 'جستجو و ثبت دامنه', 'en' => 'Search & register', 'tr' => 'Ara ve kaydet', 'ru' => 'Поиск и регистрация', 'az' => 'Axtarış və qeydiyyat', 'fr' => 'Rechercher et enregistrer', 'ar' => 'البحث والتسجيل'],
                    /*
                    | ⚠️ عنوانِ همین گروه از روزِ اول «ثبت و انتقال» بود ولی
                    | هیچ لینکِ انتقالی نداشت — منویی که چیزی را وعده می‌دهد و
                    | راهش را نشان نمی‌دهد، از نبودنش بدتر است.
                    */
                    ['route' => ['domain.transfer.page'], 'new' => true,
                        'fa' => 'انتقال دامنه', 'en' => 'Transfer a domain', 'tr' => 'Alan adı transferi', 'ru' => 'Перенос домена', 'az' => 'Domen köçürməsi', 'fr' => 'Transférer un domaine', 'ar' => 'نقل نطاق'],
                    ['slug' => 'popular-tlds', 'fa' => 'دامنه عمومی', 'en' => 'Popular TLDs', 'tr' => 'Popüler Uzantılar', 'ru' => 'Популярные доменные зоны', 'az' => 'Populyar domen uzantıları', 'fr' => 'Extensions populaires', 'ar' => 'امتدادات النطاقات الشائعة'],
                    ['slug' => 'ir',           'fa' => 'دامنه IR', 'en' => '.ir Domains', 'tr' => '.ir Alan Adları', 'ru' => 'Домены .ir', 'az' => '.ir domenləri', 'fr' => 'Domaines .ir', 'ar' => 'نطاقات .ir'],
                    ['slug' => 'persian',      'fa' => 'دامنه فارسی', 'en' => 'Persian IDN Domains', 'tr' => 'Farsça (IDN) Alan Adları', 'ru' => 'Персидские домены IDN', 'az' => 'Farsca IDN domenləri', 'fr' => 'Domaines persans IDN', 'ar' => 'النطاقات الفارسية IDN'],
                    ['slug' => 'premium',      'fa' => 'دامنه‌های خاص', 'en' => 'Premium TLDs', 'tr' => 'Premium Uzantılar', 'ru' => 'Премиальные доменные зоны', 'az' => 'Premium domen uzantıları', 'fr' => 'Extensions premium', 'ar' => 'امتدادات النطاقات المميزة'],
                ]],
                ['fa' => 'سایر خدمات', 'en' => 'Other services', 'tr' => 'Diğer hizmetler', 'ru' => 'Другие услуги', 'az' => 'Digər xidmətlər', 'fr' => 'Autres services', 'ar' => 'خدمات أخرى', 'items' => [
                    ['slug' => 'reseller',  'fa' => 'نمایندگی دامنه', 'en' => 'Domain Reseller', 'tr' => 'Alan Adı Bayiliği', 'ru' => 'Реселлинг доменов', 'az' => 'Domen satıcılığı', 'fr' => 'Revente de domaines', 'ar' => 'إعادة بيع النطاقات'],
                    ['slug' => 'backorder', 'fa' => 'رزرو دامنه', 'en' => 'Domain Backorder', 'tr' => 'Alan Adı Rezervasyonu', 'ru' => 'Предзаказ домена', 'az' => 'Domen öncədən rezervasiyası', 'fr' => 'Réservation de domaines', 'ar' => 'الحجز المسبق للنطاق'],
                ]],
            ],
        ],
        // ── تبِ یگانهٔ «سرور» ──
        // کارفرما: «یک منو بیشتر نباید داشته باشیم… سرور مجازی که شامل shared و
        // dedicated بشود؛ سرور اختصاصی هم یک نوع سرور مجازی است (همان dedicated).
        // سرور فیزیکی جدا. موقعیت مکانی دو ردیف. سیستم‌عامل حذف.»
        // پس سه تبِ قبلی (vps / dedicated / servers) این‌جا یکی شده‌اند.
        // کلیدِ 'vps' عمداً حفظ شده چون SiteMenu گروهِ «Locations» همین تب را
        // با کشورهای زندهٔ کاتالوگ پر می‌کند.
        'vps' => [
            'icon' => 'cpu',
            'fa' => ['t' => 'سرور', 'd' => 'مجازی، پردازندهٔ اختصاصی و فیزیکی'],
            'en' => ['t' => 'Servers', 'd' => 'Virtual, dedicated-CPU and physical'],
            'tr' => ['t' => 'Sunucular', 'd' => 'Sanal, özel CPU ve fiziksel'], 'ru' => ['t' => 'Серверы', 'd' => 'Виртуальные, с выделенным CPU и физические'], 'az' => ['t' => 'Serverlər', 'd' => 'Virtual, ayrılmış CPU-lu və fiziki'], 'fr' => ['t' => 'Serveurs', 'd' => 'Virtuels, à CPU dédié et physiques'], 'ar' => ['t' => 'الخوادم', 'd' => 'افتراضية وبمعالج مخصّص وفعلية'],
            'groups' => [
                ['fa' => 'سرور مجازی', 'en' => 'Virtual servers', 'tr' => 'Sanal sunucular', 'ru' => 'Виртуальные серверы', 'az' => 'Virtual serverlər', 'fr' => 'Serveurs virtuels', 'ar' => 'الخوادم الافتراضية', 'items' => [
                    ['route' => ['cloud.index', []], 'fa' => 'سرور مجازی اشتراکی', 'en' => 'Shared-CPU VPS', 'tr' => 'Paylaşımlı CPU VPS', 'ru' => 'VPS с общим CPU', 'az' => 'Paylaşılan CPU ilə VPS', 'fr' => 'VPS à CPU partagé', 'ar' => 'VPS بمعالج مشترك'],
                    ['slug' => 'iran',              'fa' => 'سرور مجازی ایران', 'en' => 'Iran VPS', 'tr' => 'İran VPS', 'ru' => 'VPS в Иране', 'az' => 'İran VPS', 'fr' => 'VPS en Iran', 'ar' => 'VPS في إيران'],
                    ['slug' => 'international',     'fa' => 'سرور مجازی خارج', 'en' => 'International VPS', 'tr' => 'Yurt Dışı VPS', 'ru' => 'Международный VPS', 'az' => 'Beynəlxalq VPS', 'fr' => 'VPS international', 'ar' => 'VPS دولي'],
                    // صفحهٔ فرودِ فروشِ ساعتی — محصولِ زنده‌ای که تا مرداد ۱۴۰۵ هیچ
                    // لینکی در منو نداشت (و هیچ صفحه‌ای). لینکِ منو یعنی هر صفحهٔ
                    // سایت یک لینکِ داخلی با متنِ لنگرِ دقیقِ کلیدواژه به آن می‌دهد.
                    ['route' => ['vps.hourly', []], 'new' => true,
                        'fa' => 'سرور مجازی ساعتی', 'en' => 'Hourly VPS', 'tr' => 'Saatlik VPS', 'ru' => 'Почасовой VPS', 'az' => 'Saatlıq VPS', 'fr' => 'VPS à l\'heure', 'ar' => 'VPS بالساعة'],
                    // ⚠️ سرورِ گرافیکی عمداً **خطِ محصولِ خودش** است و زیرِ
                    // `/vps/` نیست (آن مسیر ۳۰۱ می‌خورد و وعدهٔ ماشینِ پایدار
                    // می‌دهد)، ولی در منو کنارِ ساعتی می‌نشیند چون مشتری هر دو
                    // را با یک نیت می‌جوید: «محاسبه، ساعتی، بی‌قرارداد».
                    ['route' => ['gpu', []], 'new' => true,
                        'fa' => 'سرور گرافیکی (GPU)', 'en' => 'GPU servers', 'tr' => 'GPU sunucular', 'ru' => 'Серверы GPU', 'az' => 'GPU serverləri', 'fr' => 'Serveurs GPU', 'ar' => 'خوادم GPU'],
                ]],
                /*
                | ستونِ سرورِ اختصاصی/برمتال. «برمتال» عمداً در عنوانِ ستون است:
                | از شهریور ۱۴۰۵ آلمان و فنلاند موجودیِ زندهٔ برمتال (زیرساختِ ۷)
                | دارند و مشتریِ حرفه‌ای دقیقاً با همین واژه می‌گردد — سه تیکتِ
                | «سرور با SSH و سخت‌افزارِ اختصاصی» در یک هفته.
                */
                ['fa' => 'سرور اختصاصی و برمتال', 'en' => 'Dedicated & bare-metal', 'tr' => 'Özel / Bare-metal', 'ru' => 'Выделенные и bare-metal серверы', 'az' => 'Ayrılmış və bare-metal serverlər', 'fr' => 'Serveurs dédiés et bare-metal', 'ar' => 'الخوادم المخصصة والفعلية', 'items' => [
                    ['route' => ['catalog', ['category' => 'dedicated', 'slug' => 'iran']],    'fa' => 'سرور اختصاصی ایران', 'en' => 'Iran dedicated', 'tr' => 'İran özel sunucu', 'ru' => 'Выделенные серверы в Иране', 'az' => 'İranda ayrılmış serverlər', 'fr' => 'Serveurs dédiés en Iran', 'ar' => 'خوادم مخصصة في إيران'],
                    ['route' => ['catalog', ['category' => 'dedicated', 'slug' => 'germany']], 'new' => true,
                        'fa' => 'سرور برمتال آلمان', 'en' => 'Germany bare-metal', 'tr' => 'Almanya bare-metal', 'ru' => 'Bare-metal в Германии', 'az' => 'Almaniyada bare-metal', 'fr' => 'Bare-metal en Allemagne', 'ar' => 'خوادم فعلية في ألمانيا'],
                    ['route' => ['catalog', ['category' => 'dedicated', 'slug' => 'finland']], 'new' => true,
                        'fa' => 'سرور برمتال فنلاند', 'en' => 'Finland bare-metal', 'tr' => 'Finlandiya bare-metal', 'ru' => 'Bare-metal в Финляндии', 'az' => 'Finlandiyada bare-metal', 'fr' => 'Bare-metal en Finlande', 'ar' => 'خوادم فعلية في فنلندا'],
                    ['route' => ['catalog', ['category' => 'dedicated', 'slug' => 'managed']], 'fa' => 'سرور مدیریت‌شده', 'en' => 'Managed servers', 'tr' => 'Yönetilen sunucular', 'ru' => 'Управляемые серверы', 'az' => 'İdarə olunan serverlər', 'fr' => 'Serveurs infogérés', 'ar' => 'خوادم مُدارة'],
                ]],
                ['fa' => 'سرور فیزیکی', 'en' => 'Physical servers', 'tr' => 'Fiziksel sunucular', 'ru' => 'Физические серверы', 'az' => 'Fiziki serverlər', 'fr' => 'Serveurs physiques', 'ar' => 'الخوادم الفعلية', 'items' => [
                    ['route' => ['servers.show', 'hpe-proliant-dl380-gen10'], 'fa' => 'HPE ProLiant DL380 Gen10', 'en' => 'HPE ProLiant DL380 Gen10', 'tr' => 'HPE ProLiant DL380 Gen10', 'ru' => 'HPE ProLiant DL380 Gen10', 'az' => 'HPE ProLiant DL380 Gen10', 'fr' => 'HPE ProLiant DL380 Gen10', 'ar' => 'HPE ProLiant DL380 Gen10'],
                    ['route' => ['servers.show', 'hpe-proliant-dl380-gen9'],  'fa' => 'HPE ProLiant DL380 Gen9', 'en' => 'HPE ProLiant DL380 Gen9', 'tr' => 'HPE ProLiant DL380 Gen9', 'ru' => 'HPE ProLiant DL380 Gen9', 'az' => 'HPE ProLiant DL380 Gen9', 'fr' => 'HPE ProLiant DL380 Gen9', 'ar' => 'HPE ProLiant DL380 Gen9'],
                    ['route' => ['servers.index', []], 'fa' => 'همهٔ سرورهای فیزیکی', 'en' => 'All physical servers', 'tr' => 'Tüm fiziksel sunucular', 'ru' => 'Все физические серверы', 'az' => 'Bütün fiziki serverlər', 'fr' => 'Tous les serveurs physiques', 'ar' => 'جميع الخوادم الفعلية'],
                ]],
                /*
                | فروشگاهِ قطعات — گروهِ جدا از «سرورِ فیزیکی».
                |
                | ⚠️ عمداً ادغام نشد: آن‌جا واحدِ فروش یک **دستگاه** است و این‌جا
                | یک **قطعه**. خریدارِ این دو یکی نیست و قاطی‌کردنشان یعنی هرکس
                | باید از میانِ سیاههٔ دیگری رد شود.
                */
                ['fa' => 'قطعات سرور', 'en' => 'Server parts', 'tr' => 'Sunucu parçaları', 'ru' => 'Комплектующие для серверов', 'az' => 'Server hissələri', 'fr' => 'Composants de serveur', 'ar' => 'قطع غيار الخوادم', 'items' => [
                    ['route' => ['parts.category', 'cpu'],  'fa' => 'پردازندهٔ سرور', 'en' => 'Server processors', 'tr' => 'Sunucu işlemcileri', 'ru' => 'Серверные процессоры', 'az' => 'Server prosessorları', 'fr' => 'Processeurs de serveur', 'ar' => 'معالجات الخوادم'],
                    ['route' => ['parts.category', 'ram'],  'fa' => 'رم سرور (ECC)', 'en' => 'Server memory (ECC)', 'tr' => 'Sunucu belleği (ECC)', 'ru' => 'Серверная память (ECC)', 'az' => 'Server yaddaşı (ECC)', 'fr' => 'Mémoire de serveur (ECC)', 'ar' => 'ذاكرة الخوادم (ECC)'],
                    ['route' => ['parts.category', 'disk'], 'fa' => 'هارد و SSD سرور', 'en' => 'Server drives & SSD', 'tr' => 'Sunucu diskleri ve SSD', 'ru' => 'Серверные диски и SSD', 'az' => 'Server diskləri və SSD', 'fr' => 'Disques et SSD de serveur', 'ar' => 'أقراص الخوادم وSSD'],
                    ['route' => ['servers.generation', 'gen9'],  'fa' => 'قطعات HP نسل ۹', 'en' => 'HP Gen9 parts', 'tr' => 'HP Gen9 parçaları', 'ru' => 'Комплектующие HP Gen9', 'az' => 'HP Gen9 hissələri', 'fr' => 'Composants HP Gen9', 'ar' => 'قطع HP Gen9'],
                    ['route' => ['servers.generation', 'gen10'], 'fa' => 'قطعات HP نسل ۱۰', 'en' => 'HP Gen10 parts', 'tr' => 'HP Gen10 parçaları', 'ru' => 'Комплектующие HP Gen10', 'az' => 'HP Gen10 hissələri', 'fr' => 'Composants HP Gen10', 'ar' => 'قطع HP Gen10'],
                    ['route' => ['parts.index', []], 'fa' => 'همهٔ قطعات سرور', 'en' => 'All server parts', 'tr' => 'Tüm sunucu parçaları', 'ru' => 'Все комплектующие для серверов', 'az' => 'Bütün server hissələri', 'fr' => 'Tous les composants serveur', 'ar' => 'جميع قطع غيار الخوادم'],
                ]],
                ['fa' => 'تجهیزات دیتاسنتر و شبکه', 'en' => 'Datacenter equipment', 'tr' => 'Veri merkezi ekipmanı', 'ru' => 'Оборудование дата-центров', 'az' => 'Data mərkəzi avadanlığı', 'fr' => 'Équipements de datacenter', 'ar' => 'معدات مراكز البيانات', 'items' => [
                    ['route' => ['parts.category', 'storage'], 'fa' => 'استوریج SAN و NAS', 'en' => 'SAN & NAS storage', 'tr' => 'SAN ve NAS depolama', 'ru' => 'Хранилища SAN и NAS', 'az' => 'SAN və NAS yaddaşı', 'fr' => 'Stockage SAN et NAS', 'ar' => 'تخزين SAN وNAS'],
                    ['route' => ['parts.category', 'rack'], 'fa' => 'رک سرور و شبکه', 'en' => 'Server racks', 'tr' => 'Sunucu rack kabinleri', 'ru' => 'Серверные стойки', 'az' => 'Server rack şkafları', 'fr' => 'Baies de serveurs', 'ar' => 'خزائن الخوادم'],
                    ['route' => ['parts.category', 'ups'], 'fa' => 'یو پی اس UPS', 'en' => 'UPS backup power', 'tr' => 'UPS yedek güç', 'ru' => 'Резервное питание UPS', 'az' => 'UPS ehtiyat enerjisi', 'fr' => 'Alimentation de secours UPS', 'ar' => 'طاقة احتياطية UPS'],
                    ['route' => ['parts.category', 'switch'], 'fa' => 'سوئیچ شبکه', 'en' => 'Network switches', 'tr' => 'Ağ anahtarları', 'ru' => 'Сетевые коммутаторы', 'az' => 'Şəbəkə kommutatorları', 'fr' => 'Commutateurs réseau', 'ar' => 'مبدّلات الشبكة'],
                    ['route' => ['parts.category', 'pdu'], 'fa' => 'PDU رک', 'en' => 'Rack PDUs', 'tr' => 'Rack PDU', 'ru' => 'Стоечные PDU', 'az' => 'Rack PDU-ları', 'fr' => 'PDU de baie', 'ar' => 'وحدات PDU للخزائن'],
                    ['route' => ['parts.planner', []], 'fa' => 'ابزار طراحی و محاسبه ظرفیت', 'en' => 'Hardware planning tools', 'tr' => 'Donanım planlama araçları', 'ru' => 'Инструменты планирования оборудования', 'az' => 'Avadanlıq planlaşdırma alətləri', 'fr' => 'Outils de planification matérielle', 'ar' => 'أدوات تخطيط العتاد'],
                ]],
                ['fa' => 'بر اساس کاربرد', 'en' => 'By use case', 'tr' => 'Kullanım amacına göre', 'ru' => 'По назначению', 'az' => 'İstifadə məqsədinə görə', 'fr' => 'Par usage', 'ar' => 'حسب الاستخدام', 'items' => [
                    ['slug' => 'trading', 'fa' => 'سرور مجازی ترید', 'en' => 'Trading VPS', 'tr' => 'Trade VPS', 'ru' => 'VPS для трейдинга', 'az' => 'Ticarət üçün VPS', 'fr' => 'VPS de trading', 'ar' => 'VPS للتداول'],
                    ['slug' => 'gpu',     'fa' => 'سرور مجازی گرافیکی', 'en' => 'GPU VPS', 'tr' => 'GPU VPS', 'ru' => 'VPS с GPU', 'az' => 'GPU VPS', 'fr' => 'VPS GPU', 'ar' => 'VPS مع GPU'],
                    ['slug' => 'cloud',   'fa' => 'سرور مجازی ابری', 'en' => 'Cloud VPS', 'tr' => 'Bulut VPS', 'ru' => 'Облачный VPS', 'az' => 'Bulud VPS', 'fr' => 'VPS cloud', 'ar' => 'VPS سحابي'],
                ]],
                // ⚠️ این گروه را SiteMenu با کشورهای **زندهٔ** کاتالوگ پر می‌کند.
                // 'wide' یعنی در مگامنو تمامِ عرض را بگیرد و آیتم‌ها دوردیفه بچینند
                // (کشورها زیاد شده‌اند و یک ستون کشیده و بدنما می‌شد).
                ['fa' => 'موقعیت مکانی', 'en' => 'Locations', 'tr' => 'Lokasyonlar', 'ru' => 'Локации', 'az' => 'Məkanlar', 'fr' => 'Localisations', 'ar' => 'المواقع', 'wide' => true, 'items' => [
                    ['slug' => 'france',  'fa' => 'سرور مجازی فرانسه', 'en' => 'France VPS', 'tr' => 'Fransa VPS', 'ru' => 'VPS во Франции', 'az' => 'Fransa VPS', 'fr' => 'VPS en France', 'ar' => 'VPS في فرنسا'],
                    ['slug' => 'germany', 'fa' => 'سرور مجازی آلمان', 'en' => 'Germany VPS', 'tr' => 'Almanya VPS', 'ru' => 'VPS в Германии', 'az' => 'Almaniya VPS', 'fr' => 'VPS en Allemagne', 'ar' => 'VPS في ألمانيا'],
                    ['slug' => 'finland', 'fa' => 'سرور مجازی فنلاند', 'en' => 'Finland VPS', 'tr' => 'Finlandiya VPS', 'ru' => 'VPS в Финляндии', 'az' => 'Finlandiya VPS', 'fr' => 'VPS en Finlande', 'ar' => 'VPS في فنلندا'],
                    ['slug' => 'usa',     'fa' => 'سرور مجازی آمریکا', 'en' => 'USA VPS', 'tr' => 'ABD VPS', 'ru' => 'VPS в США', 'az' => 'ABŞ VPS', 'fr' => 'VPS aux États-Unis', 'ar' => 'VPS في الولايات المتحدة'],
                ]],
            ],
        ],
        'cloud' => [
            'icon' => 'cloud',
            'fa' => ['t' => 'خدمات ابری', 'd' => 'زیرساخت مقیاس‌پذیر ابری'],
            'en' => ['t' => 'Cloud', 'd' => 'Scalable cloud infrastructure'],
            'tr' => ['t' => 'Bulut', 'd' => 'Ölçeklenebilir bulut altyapısı'], 'ru' => ['t' => 'Облако', 'd' => 'Масштабируемая облачная инфраструктура'], 'az' => ['t' => 'Bulud', 'd' => 'Miqyaslana bilən bulud infrastrukturu'], 'fr' => ['t' => 'Cloud', 'd' => 'Infrastructure cloud évolutive'], 'ar' => ['t' => 'السحابة', 'd' => 'بنية تحتية سحابية قابلة للتوسع'],
            'groups' => [
                ['fa' => 'پردازش ابری', 'en' => 'Cloud compute', 'tr' => 'Bulut bilişim', 'ru' => 'Облачные вычисления', 'az' => 'Bulud hesablamaları', 'fr' => 'Calcul cloud', 'ar' => 'الحوسبة السحابية', 'items' => [
                    ['slug' => 'iaas',       'fa' => 'زیرساخت ابری (IaaS)', 'en' => 'Cloud Infrastructure (IaaS)', 'tr' => 'Bulut Altyapı (IaaS)', 'ru' => 'Облачная инфраструктура (IaaS)', 'az' => 'Bulud infrastrukturu (IaaS)', 'fr' => 'Infrastructure cloud (IaaS)', 'ar' => 'البنية التحتية السحابية (IaaS)'],
                    // خطِ واقعیِ GPU — صفحهٔ /gpu (کاتالوگِ قلابیِ gpuaas حذف و ۳۰۱ شد)
                    ['route' => ['gpu'], 'fa' => 'سرور گرافیکی (GPU)', 'en' => 'GPU Servers', 'tr' => 'GPU Sunucular', 'ru' => 'Серверы GPU', 'az' => 'GPU serverləri', 'fr' => 'Serveurs GPU', 'ar' => 'خوادم GPU'],
                    ['slug' => 'bmaas',      'fa' => 'زیرساخت اختصاصی (BMaaS)', 'en' => 'Bare-metal Cloud (BMaaS)', 'tr' => 'Bare-metal Bulut (BMaaS)', 'ru' => 'Облако bare-metal (BMaaS)', 'az' => 'Bare-metal bulud (BMaaS)', 'fr' => 'Cloud bare-metal (BMaaS)', 'ar' => 'سحابة الخوادم الفعلية (BMaaS)'],
                    ['slug' => 'kubernetes', 'fa' => 'کلاستر کوبرنتیز (KaaS)', 'en' => 'Kubernetes (KaaS)', 'tr' => 'Kubernetes (KaaS)', 'ru' => 'Kubernetes (KaaS)', 'az' => 'Kubernetes (KaaS)', 'fr' => 'Kubernetes (KaaS)', 'ar' => 'Kubernetes (KaaS)'],
                ]],
                ['fa' => 'شبکه ابری', 'en' => 'Cloud network', 'tr' => 'Bulut ağ', 'ru' => 'Облачная сеть', 'az' => 'Bulud şəbəkəsi', 'fr' => 'Réseau cloud', 'ar' => 'الشبكات السحابية', 'items' => [
                    ['slug' => 'cdn',             'fa' => 'شبکه توزیع محتوا (CDN)', 'en' => 'Content Delivery (CDN)', 'tr' => 'İçerik Dağıtım Ağı (CDN)', 'ru' => 'Доставка контента (CDN)', 'az' => 'Məzmun çatdırılması (CDN)', 'fr' => 'Distribution de contenu (CDN)', 'ar' => 'توزيع المحتوى (CDN)'],
                    ['slug' => 'ddos-protection', 'fa' => 'محافظت از حملات DDoS', 'en' => 'DDoS Protection', 'tr' => 'DDoS Koruması', 'ru' => 'Защита от DDoS', 'az' => 'DDoS-dan qorunma', 'fr' => 'Protection DDoS', 'ar' => 'الحماية من DDoS'],
                ]],
                ['fa' => 'فضای ابری', 'en' => 'Cloud storage', 'tr' => 'Bulut depolama', 'ru' => 'Облачные хранилища', 'az' => 'Bulud yaddaşı', 'fr' => 'Stockage cloud', 'ar' => 'التخزين السحابي', 'items' => [
                    ['slug' => 'block-storage',  'fa' => 'بلاک‌استوریج', 'en' => 'Block Storage', 'tr' => 'Blok depolama', 'ru' => 'Блочные хранилища', 'az' => 'Blok yaddaşı', 'fr' => 'Stockage en blocs', 'ar' => 'التخزين الكتلي'],
                    ['slug' => 'object-storage', 'fa' => 'آبجکت‌استوریج', 'en' => 'Object Storage', 'tr' => 'Nesne depolama', 'ru' => 'Объектные хранилища', 'az' => 'Obyekt yaddaşı', 'fr' => 'Stockage objet', 'ar' => 'التخزين الكائني'],
                ]],
                ['fa' => 'هوش مصنوعی', 'en' => 'AI', 'tr' => 'Yapay zeka', 'ru' => 'ИИ', 'az' => 'Süni intellekt', 'fr' => 'IA', 'ar' => 'الذكاء الاصطناعي', 'items' => [
                    ['slug' => 'ai-infrastructure', 'fa' => 'زیرساخت هوش مصنوعی', 'en' => 'AI Infrastructure', 'tr' => 'AI Altyapısı', 'ru' => 'Инфраструктура ИИ', 'az' => 'Süni intellekt infrastrukturu', 'fr' => 'Infrastructure IA', 'ar' => 'البنية التحتية للذكاء الاصطناعي'],
                ]],
                ['fa' => 'برنامه‌های آماده', 'en' => 'One-click apps', 'tr' => 'Hazır uygulamalar', 'ru' => 'Приложения в один клик', 'az' => 'Bir kliklə tətbiqlər', 'fr' => 'Applications en un clic', 'ar' => 'تطبيقات بنقرة واحدة', 'items' => [
                    ['slug' => 'n8n', 'fa' => 'پلتفرم اتوماسیون n8n', 'en' => 'n8n Automation', 'tr' => 'n8n Otomasyon', 'ru' => 'Автоматизация n8n', 'az' => 'n8n avtomatlaşdırması', 'fr' => 'Automatisation n8n', 'ar' => 'أتمتة n8n'],
                    ['route' => ['community.show'], 'new' => true, 'fa' => 'سرور جامعهٔ خصوصی', 'en' => 'Private Community Server', 'tr' => 'Özel Topluluk Sunucusu', 'ru' => 'Приватный сервер сообщества', 'az' => 'Şəxsi icma serveri', 'fr' => 'Serveur communautaire privé', 'ar' => 'خادم مجتمع خاص'],
                ]],
                ['fa' => 'ارتباطات ابری', 'en' => 'Cloud communications', 'tr' => 'Bulut iletişim', 'ru' => 'Облачные коммуникации', 'az' => 'Bulud kommunikasiyaları', 'fr' => 'Communications cloud', 'ar' => 'الاتصالات السحابية', 'items' => [
                    ['route' => ['email.transactional'], 'fa' => 'ایمیل تراکنشی و SMTP', 'en' => 'Transactional Email & SMTP', 'tr' => 'İşlemsel E-posta ve SMTP', 'ru' => 'Транзакционная почта и SMTP', 'az' => 'Tranzaksion e-poçt və SMTP', 'fr' => 'E-mail transactionnel et SMTP', 'ar' => 'البريد الإلكتروني للمعاملات وSMTP'],
                    ['route' => ['solution', 'cloud-phone'], 'new' => true, 'fa' => 'تلفن ابری و منشی گویا', 'en' => 'Cloud Phone & IVR', 'tr' => 'Bulut Telefon & IVR', 'ru' => 'Облачная телефония и IVR', 'az' => 'Bulud telefonu və IVR', 'fr' => 'Téléphonie cloud et SVI (IVR)', 'ar' => 'الهاتف السحابي والرد الآلي IVR'],
                ]],
            ],
        ],
    ],

    /*
    |----------------------------------------------------------------------
    | منوی «خدمات»
    |----------------------------------------------------------------------
    */
    'services_menu' => [
        ['icon'=>'shield','route'=>['identity.home'],'fa'=>['t'=>'وب‌سرویس احراز هویت','d'=>'احراز هویت و استعلام با اعتبار مشترک سرورنت'],'en'=>['t'=>'Identity & Inquiry API','d'=>'Iranian identity, banking and utility inquiries'],'tr'=>['t'=>'Kimlik ve Sorgulama API','d'=>'İran kimlik, banka ve hizmet sorgulamaları'], 'ru' => ['t' => 'API проверки личности и запросов', 'd' => 'Запросы по удостоверению личности, банкам и коммунальным услугам в Иране'], 'az' => ['t' => 'Kimlik və sorğu API-si', 'd' => 'İran üzrə kimlik, bank və kommunal xidmət sorğuları'], 'fr' => ['t' => 'API d\'identité et de vérification', 'd' => 'Vérifications d\'identité, bancaires et de services publics en Iran'], 'ar' => ['t' => 'واجهة API للهوية والاستعلام', 'd' => 'استعلامات الهوية والبنوك والخدمات العامة في إيران']],
        ['icon' => 'rocket',   'slug' => 'site-builder', 'fa' => ['t' => 'سایت‌ساز', 'd' => 'سریع‌ترین راه برای راه‌اندازی کسب‌وکار آنلاین'],      'en' => ['t' => 'Site Builder', 'd' => 'The fastest way to launch your business online'],   'tr' => ['t' => 'Site Oluşturucu', 'd' => 'Online işinizi başlatmanın en hızlı yolu'], 'ru' => ['t' => 'Конструктор сайтов', 'd' => 'Самый быстрый способ запустить ваш бизнес в интернете'], 'az' => ['t' => 'Sayt qurucusu', 'd' => 'Biznesinizi onlayn başlatmağın ən sürətli yolu'], 'fr' => ['t' => 'Créateur de sites', 'd' => 'Le moyen le plus rapide de lancer votre activité en ligne'], 'ar' => ['t' => 'منشئ المواقع', 'd' => 'أسرع طريقة لإطلاق نشاطك التجاري على الإنترنت']],
        ['icon' => 'umbrella', 'slug' => 'premium-support', 'fa' => ['t' => 'پشتیبانی چتر آبی', 'd' => 'خدمات پشتیبانی باکیفیت و حرفه‌ای ۲۴ ساعته'],   'en' => ['t' => 'Premium Support', 'd' => 'Professional 24/7 support services'],            'tr' => ['t' => 'Premium Destek', 'd' => '7/24 profesyonel ve kaliteli destek'], 'ru' => ['t' => 'Премиум-поддержка', 'd' => 'Профессиональная поддержка 24/7'], 'az' => ['t' => 'Premium dəstək', 'd' => '24/7 peşəkar dəstək xidmətləri'], 'fr' => ['t' => 'Assistance premium', 'd' => 'Services d\'assistance professionnelle 24 h/24 et 7 j/7'], 'ar' => ['t' => 'الدعم المميز', 'd' => 'خدمات دعم احترافية على مدار الساعة 24/7']],
        ['icon' => 'flow',     'slug' => 'devops', 'fa' => ['t' => 'خدمات دواپس', 'd' => 'مدیریت چالش‌های فناوری با رویکردی چابک و هوشمند'],  'en' => ['t' => 'DevOps Services', 'd' => 'Agile, intelligent technology management'],      'tr' => ['t' => 'DevOps Hizmetleri', 'd' => 'Teknoloji süreçlerinin çevik ve akıllı yönetimi'], 'ru' => ['t' => 'Услуги DevOps', 'd' => 'Гибкое и интеллектуальное управление технологиями'], 'az' => ['t' => 'DevOps xidmətləri', 'd' => 'Çevik və ağıllı texnologiya idarəetməsi'], 'fr' => ['t' => 'Services DevOps', 'd' => 'Gestion agile et intelligente des technologies'], 'ar' => ['t' => 'خدمات DevOps', 'd' => 'إدارة تقنية مرنة وذكية']],
        ['icon' => 'shield',   'slug' => 'security', 'fa' => ['t' => 'امنیت', 'd' => 'حفاظت از سرویس‌های شما در برابر تهدیدات سایبری'],          'en' => ['t' => 'Security', 'd' => 'Protect your services against cyber threats'],          'tr' => ['t' => 'Güvenlik', 'd' => 'Hizmetlerinizi siber tehditlere karşı koruyun'], 'ru' => ['t' => 'Безопасность', 'd' => 'Защитите свои сервисы от киберугроз'], 'az' => ['t' => 'Təhlükəsizlik', 'd' => 'Xidmətlərinizi kibertəhdidlərdən qoruyun'], 'fr' => ['t' => 'Sécurité', 'd' => 'Protégez vos services contre les cybermenaces'], 'ar' => ['t' => 'الأمان', 'd' => 'احمِ خدماتك من التهديدات السيبرانية']],
        ['icon' => 'lifebuoy', 'slug' => 'wordpress-care', 'fa' => ['t' => 'پشتیبانی وردپرس', 'd' => 'حل مشکلات وب‌سایت وردپرسی شما'],                'en' => ['t' => 'WordPress Care', 'd' => 'We fix your WordPress site issues'],              'tr' => ['t' => 'WordPress Bakımı', 'd' => 'WordPress sitenizin sorunlarını çözüyoruz'], 'ru' => ['t' => 'Поддержка WordPress', 'd' => 'Решаем проблемы вашего сайта WordPress'], 'az' => ['t' => 'WordPress dəstəyi', 'd' => 'WordPress saytınızdakı problemləri həll edirik'], 'fr' => ['t' => 'Maintenance WordPress', 'd' => 'Nous résolvons les problèmes de votre site WordPress'], 'ar' => ['t' => 'صيانة WordPress', 'd' => 'نعالج مشكلات موقع WordPress الخاص بك']],
        ['icon' => 'lock',     'slug' => 'ssl', 'fa' => ['t' => 'گواهینامه SSL', 'd' => 'برای کاربران وب‌سایتتان محیطی امن‌تر بسازید'],     'en' => ['t' => 'SSL Certificates', 'd' => 'Build a safer environment for your users'],     'tr' => ['t' => 'SSL Sertifikaları', 'd' => 'Kullanıcılarınız için daha güvenli bir ortam'], 'ru' => ['t' => 'SSL-сертификаты', 'd' => 'Создайте более безопасную среду для пользователей'], 'az' => ['t' => 'SSL sertifikatları', 'd' => 'İstifadəçiləriniz üçün daha təhlükəsiz mühit yaradın'], 'fr' => ['t' => 'Certificats SSL', 'd' => 'Créez un environnement plus sûr pour vos utilisateurs'], 'ar' => ['t' => 'شهادات SSL', 'd' => 'أنشئ بيئة أكثر أمانًا لمستخدميك']],
        // ⚠️ توضیحِ این آیتم عمداً «اورجینال» نمی‌گوید — لایسنس‌ها اشتراکی‌اند.
        // دلیلِ کاملش در بالای بلوکِ `licenses` در config/catalog/services.php.
        ['icon' => 'key',      'slug' => 'licenses', 'fa' => ['t' => 'لایسنس‌ها', 'd' => 'لایسنس کنترل‌پنل با قیمت اقتصادی'],                   'en' => ['t' => 'Licenses', 'd' => 'Control panel licenses, economically priced'],        'tr' => ['t' => 'Lisanslar', 'd' => 'Ekonomik kontrol paneli lisansları'], 'ru' => ['t' => 'Лицензии', 'd' => 'Доступные лицензии на панели управления'], 'az' => ['t' => 'Lisenziyalar', 'd' => 'Sərfəli idarəetmə paneli lisenziyaları'], 'fr' => ['t' => 'Licences', 'd' => 'Licences de panneaux de contrôle à prix abordable'], 'ar' => ['t' => 'التراخيص', 'd' => 'تراخيص لوحات التحكم بأسعار اقتصادية']],
        ['icon' => 'restore',  'cat' => 'hosting', 'slug' => 'backup', 'fa' => ['t' => 'هاست بکاپ', 'd' => 'در صورت بروز مشکل، اطلاعات شما حفظ خواهد شد'],        'en' => ['t' => 'Backup Hosting', 'd' => 'Your data stays safe, whatever happens'],         'tr' => ['t' => 'Yedekleme alanı', 'd' => 'Dosyalarınızın yedeklerini ayrı bir alanda saklayın.'], 'ru' => ['t' => 'Хостинг резервных копий', 'd' => 'Ваши данные остаются защищёнными даже при сбоях'], 'az' => ['t' => 'Ehtiyat nüsxə hostinqi', 'd' => 'Problem yarandıqda da məlumatlarınız qorunur'], 'fr' => ['t' => 'Hébergement de sauvegarde', 'd' => 'Vos données restent protégées en cas d\'incident'], 'ar' => ['t' => 'استضافة النسخ الاحتياطي', 'd' => 'تبقى بياناتك محفوظة عند حدوث مشكلة']],
        ['icon' => 'box',      'slug' => 'more', 'fa' => ['t' => 'خدمات بیشتر', 'd' => 'سایر خدمات تکمیلی سرورنت'],                          'en' => ['t' => 'More Services', 'd' => 'Other complementary services'],                    'tr' => ['t' => 'Diğer Hizmetler', 'd' => 'ServerNet\'in tamamlayıcı hizmetleri'], 'ru' => ['t' => 'Другие услуги', 'd' => 'Дополнительные услуги ServerNet'], 'az' => ['t' => 'Digər xidmətlər', 'd' => 'ServerNet-in digər tamamlayıcı xidmətləri'], 'fr' => ['t' => 'Autres services', 'd' => 'Autres services complémentaires'], 'ar' => ['t' => 'خدمات إضافية', 'd' => 'خدمات ServerNet التكميلية الأخرى']],
    ],

    /*
    |----------------------------------------------------------------------
    | منوی «ابزارهای رایگان»
    |----------------------------------------------------------------------
    */
    'tools_menu' => [
        ['icon' => 'gauge',      'slug' => 'seo',         'fa' => ['t' => 'بررسی سئو و سلامت سایت', 'd' => 'تحلیل سئو، سرعت، امنیت و موبایل'], 'en' => ['t' => 'SEO & Site Checker', 'd' => 'SEO, speed, security & mobile analysis'], 'tr' => ['t' => 'SEO ve Site Denetleyici', 'd' => 'SEO, hız ve güvenlik analizi'], 'ru' => ['t' => 'Проверка SEO и сайта', 'd' => 'Анализ SEO, скорости, безопасности и мобильной версии'], 'az' => ['t' => 'SEO və sayt yoxlaması', 'd' => 'SEO, sürət, təhlükəsizlik və mobil analiz'], 'fr' => ['t' => 'Analyse SEO et site web', 'd' => 'Analyse SEO, vitesse, sécurité et mobile'], 'ar' => ['t' => 'فحص SEO والموقع', 'd' => 'تحليل تحسين محركات البحث والسرعة والأمان والهواتف']],
        ['icon' => 'search',     'slug' => 'whois',       'fa' => ['t' => 'استعلام Whois', 'd' => 'اطلاعات کامل ثبت هر دامنه'],                       'en' => ['t' => 'Whois Lookup', 'd' => 'Full registration data for any domain'],          'tr' => ['t' => 'Whois Sorgu', 'd' => 'Her alan adının tam kayıt verisi'], 'ru' => ['t' => 'Поиск Whois', 'd' => 'Полные сведения о регистрации домена'], 'az' => ['t' => 'Whois sorğusu', 'd' => 'İstənilən domenin tam qeydiyyat məlumatı'], 'fr' => ['t' => 'Recherche Whois', 'd' => 'Données d\'enregistrement complètes de tout domaine'], 'ar' => ['t' => 'استعلام Whois', 'd' => 'بيانات التسجيل الكاملة لأي نطاق']],
        ['icon' => 'globe',      'slug' => 'ip',          'fa' => ['t' => 'بررسی IP', 'd' => 'موقعیت، ISP و اطلاعات کامل هر IP'],                     'en' => ['t' => 'IP Checker', 'd' => 'Location, ISP and full details of any IP'],          'tr' => ['t' => 'IP Sorgu', 'd' => 'Her IP\'nin konumu ve detayları'], 'ru' => ['t' => 'Проверка IP', 'd' => 'Местоположение, провайдер и сведения об IP'], 'az' => ['t' => 'IP yoxlaması', 'd' => 'İstənilən IP-nin yeri, provayderi və məlumatları'], 'fr' => ['t' => 'Vérification IP', 'd' => 'Localisation, FAI et détails d\'une adresse IP'], 'ar' => ['t' => 'فحص IP', 'd' => 'الموقع ومزود الإنترنت وتفاصيل أي عنوان IP']],
        ['icon' => 'video',      'slug' => 'meet',        'fa' => ['t' => 'جلسات آنلاین', 'd' => 'ویدیوکنفرانس امن بدون نصب نرم‌افزار'],              'en' => ['t' => 'Online Meetings', 'd' => 'Secure video meetings, zero installation'],      'tr' => ['t' => 'Online Toplantı', 'd' => 'Kurulumsuz güvenli görüntülü toplantı'], 'ru' => ['t' => 'Онлайн-встречи', 'd' => 'Безопасные видеовстречи без установки'], 'az' => ['t' => 'Onlayn görüşlər', 'd' => 'Quraşdırma tələb etməyən təhlükəsiz videokonfrans'], 'fr' => ['t' => 'Réunions en ligne', 'd' => 'Visioconférences sécurisées sans installation'], 'ar' => ['t' => 'اجتماعات عبر الإنترنت', 'd' => 'اجتماعات فيديو آمنة دون تثبيت']],
        ['icon' => 'smartphone', 'slug' => 'app-builder', 'fa' => ['t' => 'اپلیکیشن‌ساز', 'd' => 'ساخت اپ اندروید و iOS بدون کدنویسی'],               'en' => ['t' => 'App Builder', 'd' => 'Build Android & iOS apps without code'],             'tr' => ['t' => 'Uygulama Oluşturucu', 'd' => 'Kodsuz Android ve iOS uygulaması'], 'ru' => ['t' => 'Конструктор приложений', 'd' => 'Создавайте приложения Android и iOS без кода'], 'az' => ['t' => 'Tətbiq qurucusu', 'd' => 'Kodsuz Android və iOS tətbiqləri yaradın'], 'fr' => ['t' => 'Créateur d\'applications', 'd' => 'Créez des applications Android et iOS sans code'], 'ar' => ['t' => 'منشئ التطبيقات', 'd' => 'أنشئ تطبيقات Android وiOS دون برمجة']],
        ['icon' => 'search',     'slug' => 'domain-ideas', 'fa' => ['t' => 'پیشنهادگر نام دامنه', 'd' => 'نام برنددار با هوش مصنوعی + ثبت همان‌جا'],   'en' => ['t' => 'Domain Name Ideas', 'd' => 'Brandable AI name ideas, register right here'], 'tr' => ['t' => 'Alan Adı Fikirleri', 'd' => 'Yapay zeka ile marka isim önerileri'], 'ru' => ['t' => 'Идеи доменных имён', 'd' => 'ИИ предложит имя бренда, регистрируйте сразу'], 'az' => ['t' => 'Domen adı ideyaları', 'd' => 'Süni intellektlə brend adı təklifləri və dərhal qeydiyyat'], 'fr' => ['t' => 'Idées de noms de domaine', 'd' => 'Des idées de marque par IA, à enregistrer directement'], 'ar' => ['t' => 'أفكار أسماء النطاقات', 'd' => 'اقتراح أسماء ملائمة للعلامات بالذكاء الاصطناعي مع تسجيلها فورًا']],
    ],

    /*
    |----------------------------------------------------------------------
    | منوی «پایگاه دانش»
    |----------------------------------------------------------------------
    */
    'knowledge_menu' => [
        ['icon' => 'book',   'route' => 'blog.index', 'fa' => ['t' => 'بلاگ', 'd' => 'داستان‌های دنیای تکنولوژی و دیجیتال'],             'en' => ['t' => 'Blog', 'd' => 'Stories from the tech & digital world'],       'tr' => ['t' => 'Blog', 'd' => 'Teknoloji ve dijital dünyadan hikayeler'], 'ru' => ['t' => 'Блог', 'd' => 'Истории из мира технологий и цифровых решений'], 'az' => ['t' => 'Bloq', 'd' => 'Texnologiya və rəqəmsal dünyadan hekayələr'], 'fr' => ['t' => 'Blog', 'd' => 'Actualités du monde technologique et numérique'], 'ar' => ['t' => 'المدونة', 'd' => 'قصص من عالم التقنية والرقمنة']],
        ['icon' => 'mic',    'anchor' => 'webinars', 'fa' => ['t' => 'وبینارها', 'd' => 'آخرین وبینارهای سرورنت'],                           'en' => ['t' => 'Webinars', 'd' => 'Latest ServerNet webinars'],               'tr' => ['t' => 'Webinarlar', 'd' => 'ServerNet\'in son webinarları'], 'ru' => ['t' => 'Вебинары', 'd' => 'Последние вебинары ServerNet'], 'az' => ['t' => 'Vebinarlar', 'd' => 'ServerNet-in son vebinarları'], 'fr' => ['t' => 'Webinaires', 'd' => 'Les derniers webinaires ServerNet'], 'ar' => ['t' => 'الندوات عبر الإنترنت', 'd' => 'أحدث ندوات ServerNet عبر الإنترنت']],
        ['icon' => 'layout', 'route' => 'docs.index', 'fa' => ['t' => 'مستندات', 'd' => 'راهنمای استفاده از محصولات سرورنت'],           'en' => ['t' => 'Documentation', 'd' => 'Product guides & how-tos'],           'tr' => ['t' => 'Dokümantasyon', 'd' => 'Ürün kullanım kılavuzları'], 'ru' => ['t' => 'Документация', 'd' => 'Руководства и инструкции по продуктам'], 'az' => ['t' => 'Sənədləşdirmə', 'd' => 'Məhsul təlimatları və istifadə bələdçiləri'], 'fr' => ['t' => 'Documentation', 'd' => 'Guides et modes d\'emploi des produits'], 'ar' => ['t' => 'الوثائق', 'd' => 'أدلة المنتجات وتعليمات الاستخدام']],
        ['icon' => 'cap',    'anchor' => 'learning', 'fa' => ['t' => 'سایر موارد آموزشی', 'd' => 'رویداد، دوره آموزشی، پادکست و…'],          'en' => ['t' => 'Learning & Events', 'd' => 'Events, courses, podcasts & more'], 'tr' => ['t' => 'Eğitim & Etkinlikler', 'd' => 'Etkinlik, kurs, podcast ve daha fazlası'], 'ru' => ['t' => 'Обучение и события', 'd' => 'События, курсы, подкасты и другое'], 'az' => ['t' => 'Təlim və tədbirlər', 'd' => 'Tədbirlər, kurslar, podkastlar və daha çox'], 'fr' => ['t' => 'Formation et événements', 'd' => 'Événements, cours, podcasts et plus'], 'ar' => ['t' => 'التعلّم والفعاليات', 'd' => 'فعاليات ودورات وبودكاست والمزيد']],
    ],

    /*
    |----------------------------------------------------------------------
    | لینک‌های فوتر
    |----------------------------------------------------------------------
    |
    | 🔴 این‌ها تا امروز مستقیم در `partials/footer.blade.php` سخت‌کد بودند و
    | مدیریت‌ناپذیر. داده‌شدنشان پیش‌نیازِ صفحهٔ «منوها» در تنظیمات است: چیزی که
    | داده نیست، رویه هم نمی‌پذیرد.
    |
    | ⚠️ فوتر روی **هر** صفحه رندر می‌شود. پس هر مقصد از `MenuManager` عبور
    | می‌کند که نشانی را در try می‌سازد و آیتمِ ناساختنی را **رد** می‌کند. مرداد
    | ۱۴۰۵ یک `lroute()` به روتِ بی‌نام در همین فایل کلِ en/tr را ۵۰۰ کرد.
    |
    | `label` یا کلیدِ ترجمه است (`ui.f_p1`) یا آرایهٔ متنِ مستقیمِ هر زبان.
    | `locales` یعنی فقط در همان زبان‌ها دیده شود.
    */
    'footer_menu' => [
        'products' => [
            'head'  => 'ui.f_products',
            'items' => [
                ['key' => 'hosting', 'label' => 'ui.f_p1', 'route' => ['hosting', 'linux']],
                ['key' => 'vps',     'label' => 'ui.f_p2', 'route' => ['catalog', ['category' => 'vps', 'slug' => 'iran']]],
                ['key' => 'ded',     'label' => 'ui.f_p3', 'route' => ['catalog', ['category' => 'dedicated', 'slug' => 'iran']]],
                ['key' => 'domain',  'label' => 'ui.f_p4', 'route' => ['catalog', ['category' => 'domain', 'slug' => 'popular-tlds']]],
                ['key' => 'cloud',   'label' => 'ui.f_p5', 'route' => ['catalog', ['category' => 'cloud', 'slug' => 'iaas']]],
            ],
        ],

        /*
        | ⚠️ قبلاً هر پنج لینک به «#enterprise» می‌رفت: کاربر با پنج کلیکِ
        | مختلف به یک جا می‌رسید و پنج فرصتِ لینک‌سازیِ داخلی هدر می‌شد، در حالی
        | که برای هرکدام صفحهٔ اختصاصی داریم. «تلفن ابری» هم افزوده شد چون
        | تنها راهکاری بود که از هیچ‌جای سایت لینک نداشت.
        */
        'solutions' => [
            'head'  => 'ui.f_solutions',
            'items' => [
                ['key' => 'infra',   'label' => 'ui.f_s1', 'route' => ['solution', 'infrastructure']],
                ['key' => 'ai',      'label' => 'ui.f_s2', 'route' => ['solution', 'ai-agents']],
                ['key' => 'identity', 'label'=>'identity.menu','route'=>['identity.home']],
                ['key' => 'bpmn',    'label' => 'ui.f_s3', 'route' => ['solution', 'bpmn-erp']],
                ['key' => 'web',     'label' => 'ui.f_s4', 'route' => ['solution', 'web-design']],
                ['key' => 'seo',     'label' => 'ui.f_s5', 'route' => ['solution', 'seo-services']],
                ['key' => 'managed', 'label' => 'ui.f_s6', 'route' => ['solution', 'managed']],
                ['key' => 'phone',   'label' => 'ui.f_s7', 'route' => ['solution', 'cloud-phone']],
                ['key' => 'email',   'label' => 'ui.f_email_transactional', 'route' => ['email.transactional']],
                ['key' => 'all',     'label' => 'ui.f_s_all', 'route' => ['solutions.index'], 'strong' => true, 'arrow' => true],
            ],
        ],

        'company' => [
            'head'  => 'ui.f_company',
            'items' => [
                ['key' => 'about', 'label' => 'ui.f_c1', 'route' => ['about']],

                /*
                | 🔴 فقط فارسی: نسخهٔ en/tr این صفحات با ۴۱۰ برداشته شد و روتشان
                | نام ندارد، پس `lroute()` در آن دو زبان استثنا می‌دهد.
                */
                ['key' => 'urmia', 'label' => ['fa' => 'خدمات ما در ارومیه'],
                    'route' => ['urmia.hub'], 'locales' => ['fa']],

                ['key' => 'blog',     'label' => 'ui.f_c3',      'route' => ['blog.index']],
                ['key' => 'careers',  'label' => 'ui.cr_title',  'route' => ['careers']],
                ['key' => 'status',   'label' => 'ui.status_title', 'route' => ['status']],
                ['key' => 'sla',      'label' => 'ui.sla_title', 'route' => ['sla']],

                // دو صفحهٔ اثباتِ ممیزی ۴ — بی‌لینکِ ورودی، صفحهٔ یتیم می‌شدند
                ['key' => 'speed',    'label' => 'ui.f_speed',   'route' => ['speed']],
                ['key' => 'terms',    'label' => 'ui.f_terms',   'route' => ['terms']],
                ['key' => 'aup',      'label' => 'ui.f_aup',     'route' => ['aup']],
                ['key' => 'abuse',    'label' => 'ui.f_abuse',   'route' => ['abuse']],
                ['key' => 'official', 'label' => 'ui.f_official', 'route' => ['official']],

                // نشانِ «میزبانی روی سرورنت» — موتورِ لینک‌سازیِ مشتری‌ها
                ['key' => 'badge',    'label' => 'ui.bdg_badge', 'route' => ['badge']],
                ['key' => 'privacy',  'label' => 'ui.f_c4',      'route' => ['privacy']],

                // ناحیهٔ کاربری = کنسولِ خودمان، نه WHMCSِ بیرونی
                ['key' => 'account',  'label' => 'ui.f_c5', 'route' => ['account.home'], 'console' => true],
            ],
        ],
    ],

    /*
    | ═══ میزبانِ ایران (پشتِ NAT) ═══
    |
    | 🔴 این کلید تا امروز **وجود نداشت** در حالی که چهار جای کد به آن تکیه
    | می‌کردند: `PullController::portForwards`، `ExitInfraController`،
    | `CloudInstance::publicHost()` و صفحهٔ تنظیمات. هر چهار `config(...)` را
    | با پیش‌فرضِ خالی صدا می‌زدند، پس همیشه `''` می‌گرفتند و کسی نمی‌فهمید که
    | پشتوانه‌ای در کار نیست — تا روزی که تنظیمِ `public_ip` هم خالی بود و
    | آدرسِ مشتری «—» شد.
    |
    | ⚠️ ترتیبِ اولویت عمدی است: تنظیماتِ پنل (که مدیر عوض می‌کند) بر این
    | مقدار می‌چربد. این فقط پشتوانهٔ استقرار است، نه منبعِ اصلی.
    */
    'exit' => [
        'public_ip' => env('SERVERNET_EXIT_PUBLIC_IP', ''),
    ],

];
