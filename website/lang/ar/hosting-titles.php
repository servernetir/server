<?php

// Search titles and descriptions for hosting pages. Facts come from the plans in config/hosting.php;
// the visible page text stays there. Linux and Windows use hosting-seo.php, Python its own seo_t.
return [
    'wordpress' => [
        'title' => 'شراء استضافة ووردبريس | خطط NVMe وLiteSpeed',
        'description' => 'قارن خطط استضافة ووردبريس من 5 إلى 200 جيجابايت NVMe مع LiteSpeed وتثبيت وتحديثات تلقائية، وبيئة تجريبية وذاكرة Redis مؤقتة في الخطط الأعلى.',
    ],
    'woocommerce' => [
        'title' => 'استضافة WooCommerce | متجر مع Redis',
        'description' => 'استضافة WooCommerce من 10 إلى 250 جيجابايت NVMe بعدد منتجات غير محدود. قارن المعالج والذاكرة وRedis وCDN في كل خطة واختر ما يناسب متجرك.',
    ],
    'download' => [
        'title' => 'استضافة ملفات التحميل | روابط مباشرة',
        'description' => 'استضافة للتحميل من 25 جيجابايت إلى 1 تيرابايت SSD مع روابط مباشرة ونقل بيانات غير محدود ووصول FTP وSFTP ونطاقك الخاص. قارن الخطط والأسعار.',
    ],
    'email' => [
        'title' => 'استضافة بريد إلكتروني للأعمال على نطاقك',
        'description' => 'بريد أعمال على نطاقك مع 20 صندوقا أو أكثر وبريد ويب ومكافحة الرسائل المزعجة ودعم DKIM وSPF وDMARC. قارن خطط البريد من 10 إلى 100 جيجابايت.',
    ],
    'backup' => [
        'title' => 'مساحة نسخ احتياطي | من 100 جيجابايت إلى 10 تيرابايت',
        'description' => 'مساحة نسخ احتياطي في ألمانيا من 100 جيجابايت إلى 10 تيرابايت للخوادم والمواقع وNAS عبر SFTP وrsync، مع تشفير من جهتك عبر Borg أو Restic ولقطات.',
    ],
    'reseller-wordpress' => [
        'title' => 'استضافة ووردبريس للموزعين | WHM وعلامتك',
        'description' => 'استضافة ووردبريس للموزعين من 25 إلى 250 حسابا مع تخزين NVMe ولوحة WHM وخوادم أسماء خاصة وفوترة بعلامتك التجارية. قارن الخطط المناسبة لوكالتك.',
    ],
    'reseller-linux' => [
        'title' => 'استضافة cPanel للموزعين | WHM وعلامتك',
        'description' => 'استضافة cPanel للموزعين من 25 إلى 250 حسابا مع وصول WHM. أنشئ الباقات وافصل حسابات العملاء وبع الاستضافة بعلامتك وخوادم أسمائك الخاصة.',
    ],
    'reseller-directadmin' => [
        'title' => 'استضافة DirectAdmin للموزعين | من 10 حسابات',
        'description' => 'استضافة DirectAdmin للموزعين من 10 إلى 100 حساب مع تخزين NVMe وخوادم أسماء خاصة وفوترة بعلامتك. قارن الخطط لبدء بيع الاستضافة لعملائك.',
    ],
    'reseller-windows' => [
        'title' => 'استضافة Windows للموزعين | Plesk وMSSQL',
        'description' => 'استضافة Windows للموزعين مع Plesk وقاعدة MSSQL لكل حساب ومن 25 إلى 250 حسابا. قارن مساحة NVMe والسعر والفوترة بعلامتك في كل خطة قبل الطلب.',
    ],
];
