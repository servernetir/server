<?php

/*
|--------------------------------------------------------------------------
| سقفِ صفحه (page budget) — ممیزی ۷، بخشِ «تصمیمِ محصولی»
|--------------------------------------------------------------------------
|
| «همان موتوری که در دو روز ۱۶۵ صفحه ساخت، در همان دو روز ۲۲ صفحه بدهی
| ساخت.» این سقف‌ها ترمزِ انتشارِ بی‌تصمیم‌اند: ReleaseGate (سنجهٔ RG-BUDGET)
| شمارِ صفحاتِ **فارسیِ** sitemap در هر بخش را با این عددها می‌سنجد و عبور،
| دروازه را قرمز می‌کند.
|
| عددها = عکسِ لحظه‌ایِ ۲ شهریور ۱۴۰۵ (پس از حذفِ ۲۱ صفحهٔ کد-دوبل از
| sitemap ابر). یعنی: هر صفحهٔ تازه در این بخش‌ها = قرمز، تا وقتی کسی
| **آگاهانه** همین فایل را ویرایش کند و در پیامِ کامیت بگوید چرا.
|
| /order عمداً سقف ندارد: شمارش از products فعالِ DB می‌آید و با کاتالوگ
| بزرگ می‌شود — دروازه‌اش new_page_gate است (عنوانِ یکتا + اسکیما)، نه عدد.
*/

return [

    /*
    | Search discovery and model training are separate decisions. The checked-in
    | robots.txt is generated with `php artisan seo:robots`; changing either
    | switch never weakens the private-path rules for an allowed crawler.
    */
    'crawler_policy' => [
        'search_discovery' => [
            'allow' => env('SEO_AI_SEARCH_CRAWL', true),
            'agents' => ['OAI-SearchBot', 'PerplexityBot', 'Claude-SearchBot', 'Claude-User', 'Googlebot', 'Bingbot'],
        ],
        'model_training' => [
            'allow' => env('SEO_AI_TRAINING_CRAWL', true),
            'agents' => ['GPTBot', 'Google-Extended'],
        ],
        'private_paths' => [
            '/api/', '/en/api/', '/tr/api/',
            '/admin',
            '/system/',
            '/go/', '/en/go/', '/tr/go/',
            '/account', '/en/account', '/tr/account',
            '/login', '/en/login', '/tr/login',
            '/register', '/en/register', '/tr/register',
            '/payment/', '/sb/',
            '/bale/webhook/', '/cloud-phone/webhook/',
            '/healthz', '/up',
            // Prepare the public-language expansion without changing route
            // eligibility or the independent search/training permissions.
            '/en/admin', '/tr/admin',
            '/ru/api/', '/az/api/', '/fr/api/', '/ar/api/',
            '/ru/go/', '/az/go/', '/fr/go/', '/ar/go/',
            '/ru/account', '/az/account', '/fr/account', '/ar/account',
            '/ru/login', '/az/login', '/fr/login', '/ar/login',
            '/ru/register', '/az/register', '/fr/register', '/ar/register',
            '/ru/admin', '/az/admin', '/fr/admin', '/ar/admin',
            '/ru/system/', '/az/system/', '/fr/system/', '/ar/system/',
            '/ru/payment/', '/az/payment/', '/fr/payment/', '/ar/payment/',
        ],
        // Existing public-webroot rules: keep duplicate filter and legacy
        // attachment URLs out of crawl queues, without changing page access.
        'crawl_exclusions' => [
            '/ai/compare?models=', '/en/ai/compare?models=', '/tr/ai/compare?models=', '/ru/ai/compare?models=', '/az/ai/compare?models=', '/fr/ai/compare?models=', '/ar/ai/compare?models=',
            '/*?attachment_id=', '/parts/*?', '/en/parts/*?', '/tr/parts/*?',
            '/ru/parts/*?', '/az/parts/*?', '/fr/parts/*?', '/ar/parts/*?',
            '/*?tag=', '/*&tag=', '/*?q=', '/*&q=',
        ],
        'sitemap' => 'https://servernet.cloud/sitemap.xml',
        'additional_sitemaps' => ['https://servernet.cloud/sitemap-index.xml'],
    ],

    'page_budget' => [
        // ۱۴ مهر ۱۴۰۵: ۵۹ صفحه پس از گسترشِ آگاهانهٔ Atlas (محصولات + مکان‌ها).
        // سقفِ ۲۱ مالِ قبل از این انتشار بود و هر شب هشدارِ کهنه می‌ساخت.
        // 60 = the catalog plus the intentional Object Storage and Storage Box landings.
        '/cloud' => 60,
        '/parts' => 'catalog', // هاب + دسته‌ها + قطعات فعالِ تأییدشده
        '/urmia' => 29,    // منجمد — ممیزی ۷
        '/webtools' => 52,    // Index and 51 approved tools, including the three date additions.
    ],

];
