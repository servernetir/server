<?php

/*
|--------------------------------------------------------------------------
| بانک‌های ایران — تشخیص از روی شش رقم اول کارت (BIN)
|--------------------------------------------------------------------------
|
| چرا لازم است: سرویس استعلام همیشه نام بانک را برنمی‌گرداند، و وقتی
| برمی‌گرداند املایش ثابت نیست («بانک ملت» / «ملت» / «Mellat»). با BIN،
| تشخیص محلی، آنی و رایگان است و به هیچ سرویسی وابسته نیست.
|
| «color» رنگ رسمی هر بانک است و فقط برای نشانِ یکدست استفاده می‌شود —
| لوگوی واقعی بانک‌ها علامت تجاری است و در پروژه نگهداری نمی‌شود.
|
| «short» یک تا دو نویسه برای نشان. عمداً کوتاه است تا در دایرهٔ ۳۲ پیکسلی
| خوانا بماند.
|
| ⚠ این جدول از فهرست‌های عمومی BIN جمع شده است. اگر کارتی اشتباه تشخیص
| داده شد، ردیفش را اینجا اصلاح کنید — هیچ جای دیگری این نگاشت تکرار نشده.
*/

return [

    'bins' => [
        '603799' => 'melli',
        '589210' => 'sepah',
        '627648' => 'tosee-saderat',
        '207177' => 'tosee-saderat',
        '627961' => 'sanat-madan',
        '603770' => 'keshavarzi',
        '639217' => 'keshavarzi',
        '628023' => 'maskan',
        '627760' => 'postbank',
        '502908' => 'tosee-taavon',
        '627412' => 'eghtesad-novin',
        '622106' => 'parsian',
        '639194' => 'parsian',
        '627884' => 'parsian',
        '502229' => 'pasargad',
        '639347' => 'pasargad',
        '627488' => 'karafarin',
        '502910' => 'karafarin',
        '621986' => 'saman',
        '639346' => 'sina',
        '639607' => 'sarmaye',
        '636214' => 'ayandeh',
        '502806' => 'shahr',
        '504706' => 'shahr',
        '502938' => 'day',
        '603769' => 'saderat',
        '610433' => 'mellat',
        '991975' => 'mellat',
        '589463' => 'refah',
        '627381' => 'ansar',
        '639370' => 'mehr-eghtesad',
        '636949' => 'hekmat',
        '606373' => 'mehr-iran',
        '505785' => 'iranzamin',
        '505416' => 'gardeshgari',
        '505801' => 'kosar',
        '606256' => 'melal',
        '507677' => 'noor',
        '628157' => 'tosee',
        '636795' => 'markazi',
    ],

    'banks' => [
        'melli'          => ['fa' => 'ملی ایران',        'en' => 'Melli',           'tr' => 'İran Milli Bankası', 'ru' => 'Банк Мелли Иран', 'az' => 'İran Milli Bankı', 'fr' => 'Banque Melli Iran', 'ar' => 'بنك ملي إيران', 'short' => 'ملی',  'color' => '#F5A623'],
        'sepah'          => ['fa' => 'سپه',              'en' => 'Sepah',           'tr' => 'Sepah Bankası', 'ru' => 'Банк Сепах', 'az' => 'Sepah Bankı', 'fr' => 'Banque Sepah', 'ar' => 'بنك سبه', 'short' => 'سپه',  'color' => '#1F4E9C'],
        'tosee-saderat'  => ['fa' => 'توسعه صادرات',     'en' => 'EDBI',            'tr' => 'İran İhracatı Geliştirme Bankası', 'ru' => 'Банк развития экспорта Ирана', 'az' => 'İran İxracın İnkişafı Bankı', 'fr' => 'Banque de développement des exportations d’Iran', 'ar' => 'بنك تنمية الصادرات الإيراني', 'short' => 'صاد',  'color' => '#0F7B6C'],
        'sanat-madan'    => ['fa' => 'صنعت و معدن',      'en' => 'BIM',             'tr' => 'Sanayi ve Maden Bankası', 'ru' => 'Банк промышленности и шахт', 'az' => 'Sənaye və Mədən Bankı', 'fr' => 'Banque de l’industrie et des mines', 'ar' => 'بنك الصناعة والمناجم', 'short' => 'صنع',  'color' => '#2E5E8C'],
        'keshavarzi'     => ['fa' => 'کشاورزی',          'en' => 'Keshavarzi',      'tr' => 'Keşavarzi Bankası', 'ru' => 'Банк Кешаварзи', 'az' => 'Kənd Təsərrüfatı Bankı', 'fr' => 'Banque Keshavarzi', 'ar' => 'بنك كشاورزي', 'short' => 'کشا',  'color' => '#0E8A4A'],
        'maskan'         => ['fa' => 'مسکن',             'en' => 'Maskan',          'tr' => 'Maskan Bankası', 'ru' => 'Банк Маскан', 'az' => 'Məskən Bankı', 'fr' => 'Banque Maskan', 'ar' => 'بنك مسكن', 'short' => 'مسک',  'color' => '#C0392B'],
        'postbank'       => ['fa' => 'پست بانک',         'en' => 'Post Bank',       'tr' => 'İran Posta Bankası', 'ru' => 'Почтовый банк Ирана', 'az' => 'İran Poçt Bankı', 'fr' => 'Banque postale d’Iran', 'ar' => 'بنك البريد الإيراني', 'short' => 'پست',  'color' => '#0B7A4B'],
        'tosee-taavon'   => ['fa' => 'توسعه تعاون',      'en' => 'Tosee Taavon',    'tr' => 'Kooperatif Kalkınma Bankası', 'ru' => 'Банк развития кооперации', 'az' => 'Kooperativ İnkişaf Bankı', 'fr' => 'Banque de développement coopératif', 'ar' => 'بنك تنمية التعاون', 'short' => 'تعا',  'color' => '#1B6EA8'],
        'eghtesad-novin' => ['fa' => 'اقتصاد نوین',      'en' => 'EN Bank',         'tr' => 'Eghtesad Novin Bankası', 'ru' => 'Банк Эгтесад Новин', 'az' => 'Eghtesad Novin Bankı', 'fr' => 'Banque Eghtesad Novin', 'ar' => 'بنك اقتصاد نوين', 'short' => 'نوی',  'color' => '#7B1FA2'],
        'parsian'        => ['fa' => 'پارسیان',          'en' => 'Parsian',         'tr' => 'Parsian Bankası', 'ru' => 'Банк Парсиан', 'az' => 'Parsian Bankı', 'fr' => 'Banque Parsian', 'ar' => 'بنك بارسيان', 'short' => 'پار',  'color' => '#B0143C'],
        'pasargad'       => ['fa' => 'پاسارگاد',         'en' => 'Pasargad',        'tr' => 'Pasargad Bankası', 'ru' => 'Банк Пасаргад', 'az' => 'Pasargad Bankı', 'fr' => 'Banque Pasargad', 'ar' => 'بنك باسارغاد', 'short' => 'پاس',  'color' => '#C8A020'],
        'karafarin'      => ['fa' => 'کارآفرین',         'en' => 'Karafarin',       'tr' => 'Karafarin Bankası', 'ru' => 'Банк Карафарин', 'az' => 'Karafarin Bankı', 'fr' => 'Banque Karafarin', 'ar' => 'بنك كارآفرين', 'short' => 'کار',  'color' => '#1A7A6E'],
        'saman'          => ['fa' => 'سامان',            'en' => 'Saman',           'tr' => 'Saman Bankası', 'ru' => 'Банк Саман', 'az' => 'Saman Bankı', 'fr' => 'Banque Saman', 'ar' => 'بنك سامان', 'short' => 'سام',  'color' => '#1560BD'],
        'sina'           => ['fa' => 'سینا',             'en' => 'Sina',            'tr' => 'Sina Bankası', 'ru' => 'Банк Сина', 'az' => 'Sina Bankı', 'fr' => 'Banque Sina', 'ar' => 'بنك سينا', 'short' => 'سین',  'color' => '#8E44AD'],
        'sarmaye'        => ['fa' => 'سرمایه',           'en' => 'Sarmaye',         'tr' => 'Sarmaye Bankası', 'ru' => 'Банк Сармайе', 'az' => 'Sarmaye Bankı', 'fr' => 'Banque Sarmaye', 'ar' => 'بنك سرمايه', 'short' => 'سرم',  'color' => '#2C3E50'],
        'ayandeh'        => ['fa' => 'آینده',            'en' => 'Ayandeh',         'tr' => 'Ayandeh Bankası', 'ru' => 'Банк Аянде', 'az' => 'Ayandeh Bankı', 'fr' => 'Banque Ayandeh', 'ar' => 'بنك آينده', 'short' => 'آین',  'color' => '#5B2C6F'],
        'shahr'          => ['fa' => 'شهر',              'en' => 'Shahr',           'tr' => 'Şehr Bankası', 'ru' => 'Банк Шахр', 'az' => 'Şəhr Bankı', 'fr' => 'Banque Shahr', 'ar' => 'بنك شهر', 'short' => 'شهر',  'color' => '#C0392B'],
        'day'            => ['fa' => 'دی',               'en' => 'Day',             'tr' => 'Dey Bankası', 'ru' => 'Банк Дей', 'az' => 'Dey Bankı', 'fr' => 'Banque Dey', 'ar' => 'بنك دي', 'short' => 'دی',   'color' => '#0F5E8C'],
        'saderat'        => ['fa' => 'صادرات ایران',     'en' => 'Saderat',         'tr' => 'İran Saderat Bankası', 'ru' => 'Банк Садерат Иран', 'az' => 'İran Saderat Bankı', 'fr' => 'Banque Saderat Iran', 'ar' => 'بنك صادرات إيران', 'short' => 'صاد',  'color' => '#1E6BB8'],
        'mellat'         => ['fa' => 'ملت',              'en' => 'Mellat',          'tr' => 'Mellat Bankası', 'ru' => 'Банк Меллат', 'az' => 'Mellat Bankı', 'fr' => 'Banque Mellat', 'ar' => 'بنك ملت', 'short' => 'ملت',  'color' => '#D4183D'],
        'refah'          => ['fa' => 'رفاه کارگران',     'en' => 'Refah',           'tr' => 'Refah İşçi Bankası', 'ru' => 'Банк Рефах Каргаран', 'az' => 'Refah İşçilər Bankı', 'fr' => 'Banque Refah Kargaran', 'ar' => 'بنك رفاه العمال', 'short' => 'رفا',  'color' => '#1D7A8C'],
        'ansar'          => ['fa' => 'انصار',            'en' => 'Ansar',           'tr' => 'Ansar Bankası', 'ru' => 'Банк Ансар', 'az' => 'Ansar Bankı', 'fr' => 'Banque Ansar', 'ar' => 'بنك أنصار', 'short' => 'انص',  'color' => '#4A6741'],
        'mehr-eghtesad'  => ['fa' => 'مهر اقتصاد',       'en' => 'Mehr Eghtesad',   'tr' => 'Mehr Eghtesad Bankası', 'ru' => 'Банк Мехр Эгтесад', 'az' => 'Mehr Eghtesad Bankı', 'fr' => 'Banque Mehr Eghtesad', 'ar' => 'بنك مهر اقتصاد', 'short' => 'مهر',  'color' => '#2E7D32'],
        'hekmat'         => ['fa' => 'حکمت ایرانیان',    'en' => 'Hekmat',          'tr' => 'Hekmat Iranian Bankası', 'ru' => 'Банк Хекмат Ираниан', 'az' => 'Hekmat Iranian Bankı', 'fr' => 'Banque Hekmat Iranian', 'ar' => 'بنك حكمت الإيرانيين', 'short' => 'حکم',  'color' => '#37474F'],
        'mehr-iran'      => ['fa' => 'قرض‌الحسنه مهر',   'en' => 'Mehr Iran',       'tr' => 'Mehr İran Karz-ı Hasen Bankası', 'ru' => 'Банк Мехр Иран', 'az' => 'Mehr İran Qərzülhəsənə Bankı', 'fr' => 'Banque Mehr Iran', 'ar' => 'بنك مهر إيران للقرض الحسن', 'short' => 'مهر',  'color' => '#00695C'],
        'iranzamin'      => ['fa' => 'ایران زمین',       'en' => 'Iran Zamin',      'tr' => 'İran Zamin Bankası', 'ru' => 'Банк Иран Замин', 'az' => 'İran Zamin Bankı', 'fr' => 'Banque Iran Zamin', 'ar' => 'بنك إيران زمين', 'short' => 'ایر',  'color' => '#00838F'],
        'gardeshgari'    => ['fa' => 'گردشگری',          'en' => 'Gardeshgari',     'tr' => 'Turizm Bankası', 'ru' => 'Банк Гардешгари', 'az' => 'Turizm Bankı', 'fr' => 'Banque du tourisme', 'ar' => 'بنك السياحة', 'short' => 'گرد',  'color' => '#EF6C00'],
        'kosar'          => ['fa' => 'کوثر',             'en' => 'Kosar',           'tr' => 'Kosar Bankası', 'ru' => 'Банк Косар', 'az' => 'Kosar Bankı', 'fr' => 'Banque Kosar', 'ar' => 'بنك كوثر', 'short' => 'کوث',  'color' => '#00796B'],
        'melal'          => ['fa' => 'ملل',              'en' => 'Melal',           'tr' => 'Melal Bankası', 'ru' => 'Банк Мелал', 'az' => 'Melal Bankı', 'fr' => 'Banque Melal', 'ar' => 'بنك ملل', 'short' => 'ملل',  'color' => '#4527A0'],
        'noor'           => ['fa' => 'نور',              'en' => 'Noor',            'tr' => 'Noor Bankası', 'ru' => 'Банк Нур', 'az' => 'Noor Bankı', 'fr' => 'Banque Noor', 'ar' => 'بنك نور', 'short' => 'نور',  'color' => '#0277BD'],
        'tosee'          => ['fa' => 'توسعه',            'en' => 'Tosee',           'tr' => 'Tosee Bankası', 'ru' => 'Банк Тосеэ', 'az' => 'Tosee Bankı', 'fr' => 'Banque Tosee', 'ar' => 'بنك توسعه', 'short' => 'توس',  'color' => '#455A64'],
        'markazi'        => ['fa' => 'مرکزی',            'en' => 'Central Bank',    'tr' => 'İran Merkez Bankası', 'ru' => 'Центральный банк Ирана', 'az' => 'İran Mərkəzi Bankı', 'fr' => 'Banque centrale d’Iran', 'ar' => 'البنك المركزي الإيراني', 'short' => 'مرک',  'color' => '#263238'],
    ],
];
