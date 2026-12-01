<?php

/*
|--------------------------------------------------------------------------
| نسل‌های سرورِ HPE ProLiant — دادهٔ مرجع
|--------------------------------------------------------------------------
|
| 🔴 چرا config و نه دیتابیس:
|
| اینها **واقعیتِ مهندسیِ ثابت**اند، نه موجودیِ فروشگاه. «Gen9 پردازندهٔ
| E5-2600 v3/v4 می‌خورد» تا ابد درست است و نباید در فرمِ ادمین قابلِ تغییر
| باشد — یک ویرایشِ اشتباه یعنی پیشنهادِ قطعه‌ای که روی برد نمی‌نشیند.
|
| موجودی، قیمت و خودِ محصولات در جدولِ `server_parts` هستند و از پنل مدیریت
| می‌شوند.
|
| ═══ منابع ═══
|
| ⚠️ عددهای این فایل از QuickSpecsِ رسمیِ HPE و اعلامِ محصول درآمده‌اند، نه
| از حافظه. هر ادعای این‌جا قابلِ راستی‌آزمایی است — و همین چیزی است که
| خریدارِ فنی را نگه می‌دارد. یک عددِ غلط در جدولِ مشخصات، کلِ فروشگاه را
| بی‌اعتبار می‌کند.
|
|   Gen9  — HPE QuickSpecs c04346247 / c04375627
|   Gen10 — HPE QuickSpecs a00008180enw
|   Gen11 — HPE ProLiant DL380 Gen11 QuickSpecs
|   Gen12 — HPE ProLiant Compute DL380 Gen12 (اعلامِ ۲۰۲۵)
|
| ⚠️ نسلِ ۱۱ با نسلِ ۱۰ **سازگار نیست**: نه پردازنده، نه رم، نه کنترلرِ رید.
| شیارِ DDR5 با DDR4 فرق دارد و فیزیکاً جا نمی‌رود. این را صریح نوشته‌ایم چون
| رایج‌ترین اشتباهِ خریدارِ ارتقادهنده همین است.
*/

return [

    'gen8' => [
        'gen' => 8,
        'years' => '2012–2014',
        'cpu_family' => 'Intel Xeon E5-2600 / E5-2600 v2',
        'cpu_max_cores' => 12,
        'ram_type' => 'DDR3 ECC',
        'ram_speed' => '1333–1866 MT/s',
        'ram_slots' => 24,
        'ram_max_gb' => 768,
        'nvme' => false,
        'ilo' => 'iLO 4',
        'status' => 'legacy',
        'name' => ['fa' => 'نسل ۸ (Gen8)', 'en' => 'Generation 8 (Gen8)', 'tr' => '8. Nesil (Gen8)', 'ru' => 'Поколение 8 (Gen8)', 'az' => '8-ci nəsil (Gen8)', 'fr' => 'Génération 8 (Gen8)', 'ar' => 'الجيل 8 (Gen8)'],
        'headline' => ['fa' => 'ارزان‌ترین راهِ داشتنِ سرورِ واقعی', 'en' => 'The cheapest way into a real server', 'tr' => 'Gerçek bir sunucuya en ucuz giriş', 'ru' => 'Самый доступный путь к полноценному серверу', 'az' => 'Həqiqi serverə sahib olmağın ən sərfəli yolu', 'fr' => 'Le moyen le plus économique de disposer d’un véritable serveur', 'ar' => 'الطريقة الأقل تكلفة لامتلاك خادم فعلي'],
        'summary' => ['fa' => 'نسلِ ۲۰۱۲ با پردازندهٔ Xeon E5-2600 و رمِ DDR3. امروز ارزان‌ترین سرورِ کارکردهٔ قابلِ اتکاست و برای آزمایشگاه، بکاپ و بارِ سبک هنوز کافی است.', 'en' => 'The 2012 generation with Xeon E5-2600 and DDR3. Today it is the cheapest dependable used server and still perfectly adequate for labs, backup and light workloads.', 'tr' => 'Xeon E5-2600 ve DDR3 ile 2012 nesli. Bugün en ucuz güvenilir ikinci el sunucu.', 'ru' => 'Поколение 2012 года с Xeon E5-2600 и DDR3. Сегодня это самый доступный надёжный сервер на вторичном рынке, по-прежнему вполне пригодный для лабораторий, резервного копирования и лёгких нагрузок.', 'az' => 'Xeon E5-2600 və DDR3 ilə 2012-ci ilin nəsli. Bu gün ən sərfəli etibarlı işlənmiş serverdir və laboratoriyalar, ehtiyat nüsxələmə və yüngül iş yükləri üçün hələ də kifayətdir.', 'fr' => 'La génération de 2012 avec Xeon E5-2600 et DDR3. C’est aujourd’hui le serveur d’occasion fiable le plus économique, toujours tout à fait adapté aux laboratoires, aux sauvegardes et aux charges légères.', 'ar' => 'جيل 2012 بمعالجات Xeon E5-2600 وذاكرة DDR3. وهو اليوم أقل الخوادم المستعملة الموثوقة تكلفةً، ولا يزال مناسباً تماماً للمختبرات والنسخ الاحتياطي وأعباء العمل الخفيفة.'],
        'good_for' => [
            'fa' => ['آزمایشگاه و محیطِ تست', 'سرورِ بکاپ', 'فایل‌سرور داخلی', 'یادگیری و آموزش'],
            'en' => ['Lab and test environments', 'Backup server', 'Internal file server', 'Learning and training'],
            'tr' => ['Laboratuvar ve test ortamı', 'Yedekleme sunucusu', 'Dahili dosya sunucusu', 'Öğrenme ve eğitim'],
            'ru' => ['Лабораторные и тестовые среды', 'Сервер резервного копирования', 'Внутренний файловый сервер', 'Обучение и практика'],
            'az' => ['Laboratoriya və sınaq mühitləri', 'Ehtiyat nüsxələmə serveri', 'Daxili fayl serveri', 'Öyrənmə və təlim'],
            'fr' => ['Laboratoires et environnements de test', 'Serveur de sauvegarde', 'Serveur de fichiers interne', 'Apprentissage et formation'],
            'ar' => ['المختبرات وبيئات الاختبار', 'خادم النسخ الاحتياطي', 'خادم ملفات داخلي', 'التعلم والتدريب'],
        ],
        'watch_out' => ['fa' => 'رمِ DDR3 گران‌تر از DDR4 شده چون دیگر تولید نمی‌شود. اگر رمِ زیاد می‌خواهید، Gen9 در مجموع ارزان‌تر تمام می‌شود.', 'en' => 'DDR3 now costs more than DDR4 because it is out of production. If you need lots of RAM, Gen9 works out cheaper overall.', 'tr' => 'DDR3 üretimden kalktığı için DDR4 ten pahalı. Çok RAM gerekiyorsa Gen9 daha ucuz.', 'ru' => 'DDR3 теперь стоит дороже DDR4, поскольку снята с производства. Если требуется много RAM, Gen9 в целом обойдётся дешевле.', 'az' => 'DDR3 istehsaldan çıxarıldığı üçün indi DDR4-dən bahadır. Çox RAM tələb olunursa, Gen9 ümumilikdə daha sərfəli başa gəlir.', 'fr' => 'La DDR3 coûte désormais plus cher que la DDR4, car elle n’est plus produite. Si vous avez besoin de beaucoup de RAM, le Gen9 revient globalement moins cher.', 'ar' => 'أصبحت DDR3 أغلى من DDR4 بسبب توقف إنتاجها. إذا كنت تحتاج إلى سعة كبيرة من RAM، فإن Gen9 أقل تكلفة إجمالاً.'],
    ],

    'gen9' => [
        'gen' => 9,
        'years' => '2014–2017',
        'cpu_family' => 'Intel Xeon E5-2600 v3 / v4',
        'cpu_max_cores' => 22,
        'ram_type' => 'DDR4 ECC (RDIMM / LRDIMM)',
        'ram_speed' => '1866–2400 MT/s',
        'ram_slots' => 24,
        'ram_max_gb' => 3072,
        'nvme' => false,
        'ilo' => 'iLO 4',
        'status' => 'sweet-spot',
        'name' => ['fa' => 'نسل ۹ (Gen9)', 'en' => 'Generation 9 (Gen9)', 'tr' => '9. Nesil (Gen9)', 'ru' => 'Поколение 9 (Gen9)', 'az' => '9-cu nəsil (Gen9)', 'fr' => 'Génération 9 (Gen9)', 'ar' => 'الجيل 9 (Gen9)'],
        'headline' => ['fa' => 'بهترین نسبتِ کارایی به قیمت در بازارِ کارکرده', 'en' => 'The best performance-per-toman on the used market', 'tr' => 'İkinci el pazarında en iyi fiyat/performans', 'ru' => 'Лучшее соотношение производительности и цены на вторичном рынке', 'az' => 'İşlənmiş avadanlıq bazarında ən yaxşı performans-qiymət nisbəti', 'fr' => 'Le meilleur rapport performances-prix sur le marché de l’occasion', 'ar' => 'أفضل نسبة بين الأداء والسعر في سوق المعدات المستعملة'],
        'summary' => ['fa' => 'انتخابِ اولِ اکثرِ خریدارها. رمِ DDR4 با ۲۴ اسلات و سقفِ ۳ ترابایت، تا ۲۲ هسته در هر سوکت، و فراوانیِ قطعه در بازار. برای مجازی‌سازی و هاستینگ هنوز استانداردِ عملی است.', 'en' => 'Most buyers land here. DDR4 with 24 slots and a 3 TB ceiling, up to 22 cores per socket, and parts are everywhere. Still the practical standard for virtualisation and hosting.', 'tr' => 'Çoğu alıcının tercihi. 24 yuvalı DDR4, 3 TB tavan, soket başına 22 çekirdek.', 'ru' => 'Выбор большинства покупателей. DDR4 с 24 слотами и пределом 3 TB, до 22 ядер на сокет, множество доступных комплектующих. По-прежнему практический стандарт для виртуализации и хостинга.', 'az' => 'Əksər alıcıların seçimi. 24 yuvalı DDR4, maksimum 3 TB, hər soketdə 22 nüvəyədək və bazarda geniş yayılmış hissələr. Virtuallaşdırma və hostinq üçün hələ də praktik standartdır.', 'fr' => 'Le choix de la plupart des acheteurs. DDR4 avec 24 emplacements et une limite de 3 TB, jusqu’à 22 cœurs par socket, et des pièces largement disponibles. Toujours la référence pratique pour la virtualisation et l’hébergement.', 'ar' => 'خيار معظم المشترين. ذاكرة DDR4 مع 24 فتحة وحد أقصى يبلغ 3 TB، وما يصل إلى 22 نواة لكل مقبس، مع انتشار قطع الغيار في السوق. ولا يزال معياراً عملياً للمحاكاة الافتراضية والاستضافة.'],
        'good_for' => [
            'fa' => ['مجازی‌سازی و VPS', 'هاستینگ اشتراکی', 'ذخیره‌سازی و بکاپ', 'دیتابیسِ متوسط'],
            'en' => ['Virtualisation and VPS', 'Shared hosting', 'Storage and backup', 'Mid-size databases'],
            'tr' => ['Sanallaştırma ve VPS', 'Paylaşımlı hosting', 'Depolama ve yedekleme', 'Orta ölçekli veritabanı'],
            'ru' => ['Виртуализация и VPS', 'Виртуальный хостинг', 'Хранение и резервное копирование', 'Базы данных среднего размера'],
            'az' => ['Virtuallaşdırma və VPS', 'Paylaşılan hostinq', 'Saxlama və ehtiyat nüsxələmə', 'Orta ölçülü verilənlər bazaları'],
            'fr' => ['Virtualisation et VPS', 'Hébergement mutualisé', 'Stockage et sauvegardes', 'Bases de données de taille moyenne'],
            'ar' => ['المحاكاة الافتراضية وVPS', 'الاستضافة المشتركة', 'التخزين والنسخ الاحتياطي', 'قواعد البيانات متوسطة الحجم'],
        ],
        'watch_out' => ['fa' => 'NVMe ندارد. اگر بارِ کاری‌تان دیتابیسِ پرنوشتن است، Gen10 تفاوتِ واقعی می‌سازد نه تفاوتِ کاغذی.', 'en' => 'No NVMe. If your workload is a write-heavy database, Gen10 makes a real difference, not a paper one.', 'tr' => 'NVMe yok. Yoğun yazma yapan veritabanı için Gen10 gerçek fark yaratır.', 'ru' => 'Нет NVMe. Для базы данных с интенсивной записью Gen10 даёт реальное преимущество, а не только на бумаге.', 'az' => 'NVMe yoxdur. İş yükünüz intensiv yazılan verilənlər bazasıdırsa, Gen10 yalnız kağız üzərində deyil, real fərq yaradır.', 'fr' => 'Pas de NVMe. Si votre charge est une base de données intensive en écritures, le Gen10 apporte une différence réelle, et pas seulement sur le papier.', 'ar' => 'لا يدعم NVMe. إذا كان عبء العمل قاعدة بيانات كثيفة الكتابة، فإن Gen10 يحدث فرقاً فعلياً، لا على الورق فحسب.'],
    ],

    'gen10' => [
        'gen' => 10,
        'years' => '2017–2021',
        'cpu_family' => 'Intel Xeon Scalable Gen1 / Gen2 (Bronze · Silver · Gold · Platinum)',
        'cpu_max_cores' => 28,
        'ram_type' => 'DDR4 ECC (RDIMM / LRDIMM)',
        'ram_speed' => '2666 MT/s (Gen1) · 2933 MT/s (Gen2)',
        'ram_slots' => 24,
        'ram_max_gb' => 3072,
        'nvme' => true,
        'ilo' => 'iLO 5',
        'status' => 'modern',
        'name' => ['fa' => 'نسل ۱۰ (Gen10)', 'en' => 'Generation 10 (Gen10)', 'tr' => '10. Nesil (Gen10)', 'ru' => 'Поколение 10 (Gen10)', 'az' => '10-cu nəsil (Gen10)', 'fr' => 'Génération 10 (Gen10)', 'ar' => 'الجيل 10 (Gen10)'],
        'headline' => ['fa' => 'اولین نسلی که NVMe را جدی گرفت', 'en' => 'The first generation that took NVMe seriously', 'tr' => 'NVMe yi ciddiye alan ilk nesil', 'ru' => 'Первое поколение с серьёзным упором на NVMe', 'az' => 'NVMe-yə ciddi üstünlük verən ilk nəsil', 'fr' => 'La première génération à prendre le NVMe au sérieux', 'ar' => 'أول جيل أعطى أهمية فعلية لتقنية NVMe'],
        'summary' => ['fa' => 'گذر از E5 به Xeon Scalable. تا ۲۸ هسته در هر سوکت و پشتیبانی از ۲۰ درایوِ NVMe. اگر تأخیرِ دیسک گلوگاهِ شماست، این نسل جایی است که تفاوت دیده می‌شود.', 'en' => 'The jump from E5 to Xeon Scalable. Up to 28 cores per socket and support for 20 NVMe drives. If disk latency is your bottleneck, this is where it changes.', 'tr' => 'E5 ten Xeon Scalable a geçiş. Soket başına 28 çekirdek ve 20 NVMe sürücü desteği.', 'ru' => 'Переход с E5 на Xeon Scalable. До 28 ядер на сокет и поддержка 20 накопителей NVMe. Если задержки дисков ограничивают производительность, именно здесь заметны изменения.', 'az' => 'E5-dən Xeon Scalable-a keçid. Hər soketdə 28 nüvəyədək və 20 NVMe diskinin dəstəklənməsi. Disk gecikməsi məhdudlaşdırıcı amildirsə, fərq bu nəsildə görünür.', 'fr' => 'Le passage de E5 à Xeon Scalable. Jusqu’à 28 cœurs par socket et prise en charge de 20 disques NVMe. Si la latence disque est votre goulet d’étranglement, c’est ici que les choses changent.', 'ar' => 'الانتقال من E5 إلى Xeon Scalable. ما يصل إلى 28 نواة لكل مقبس ودعم 20 محرك NVMe. إذا كان زمن استجابة الأقراص هو عنق الزجاجة، يظهر الفرق في هذا الجيل.'],
        'good_for' => [
            'fa' => ['دیتابیسِ پرتراکنش', 'مجازی‌سازیِ متراکم', 'زیرساختِ ابری', 'بارِ کاریِ حساس به تأخیر'],
            'en' => ['High-transaction databases', 'Dense virtualisation', 'Cloud infrastructure', 'Latency-sensitive workloads'],
            'tr' => ['Yüksek işlemli veritabanı', 'Yoğun sanallaştırma', 'Bulut altyapısı', 'Gecikmeye duyarlı iş yükleri'],
            'ru' => ['Базы данных с большим числом транзакций', 'Плотная виртуализация', 'Облачная инфраструктура', 'Нагрузки, чувствительные к задержкам'],
            'az' => ['Yüksək tranzaksiyalı verilənlər bazaları', 'Sıx virtuallaşdırma', 'Bulud infrastrukturu', 'Gecikməyə həssas iş yükləri'],
            'fr' => ['Bases de données à fort volume de transactions', 'Virtualisation dense', 'Infrastructure cloud', 'Charges sensibles à la latence'],
            'ar' => ['قواعد البيانات كثيفة المعاملات', 'المحاكاة الافتراضية عالية الكثافة', 'البنية التحتية السحابية', 'أعباء العمل الحساسة لزمن الاستجابة'],
        ],
        'watch_out' => ['fa' => 'رمِ DDR4-2933 فقط با پردازندهٔ نسلِ دومِ Scalable کار می‌کند؛ با نسلِ اول به ۲۶۶۶ می‌افتد. خریدِ رمِ گران‌تر بی‌عوضِ پردازنده، پولِ دورریخته است.', 'en' => 'DDR4-2933 only runs at full speed with 2nd-gen Scalable CPUs; with 1st-gen it drops to 2666. Buying faster RAM without the matching CPU is wasted money.', 'tr' => 'DDR4-2933 yalnızca 2. nesil Scalable ile tam hızda çalışır; 1. nesilde 2666 ya düşer.', 'ru' => 'DDR4-2933 работает на полной скорости только с CPU Scalable 2-го поколения; с 1-м поколением скорость падает до 2666. Покупка более быстрой RAM без подходящего CPU — лишние расходы.', 'az' => 'DDR4-2933 yalnız 2-ci nəsil Scalable CPU-larla tam sürətdə işləyir; 1-ci nəsildə sürət 2666-ya düşür. Uyğun CPU olmadan daha sürətli RAM almaq boş xərcdir.', 'fr' => 'La DDR4-2933 ne fonctionne à pleine vitesse qu’avec les CPU Scalable de 2e génération ; avec la 1re génération, elle descend à 2666. Acheter de la RAM plus rapide sans le CPU correspondant est une dépense inutile.', 'ar' => 'تعمل DDR4-2933 بالسرعة الكاملة فقط مع وحدات CPU من Scalable الجيل 2؛ ومع الجيل 1 تنخفض إلى 2666. شراء ذاكرة RAM أسرع دون CPU مطابق إهدار للمال.'],
    ],

    'gen11' => [
        'gen' => 11,
        'years' => '2023–2025',
        'cpu_family' => 'Intel Xeon Scalable Gen4 / Gen5',
        'cpu_max_cores' => 64,
        'ram_type' => 'DDR5 ECC RDIMM',
        'ram_speed' => '4400–5600 MT/s',
        'ram_slots' => 32,
        'ram_max_gb' => 8192,
        'nvme' => true,
        'ilo' => 'iLO 6',
        'status' => 'current',
        'name' => ['fa' => 'نسل ۱۱ (Gen11)', 'en' => 'Generation 11 (Gen11)', 'tr' => '11. Nesil (Gen11)', 'ru' => 'Поколение 11 (Gen11)', 'az' => '11-ci nəsil (Gen11)', 'fr' => 'Génération 11 (Gen11)', 'ar' => 'الجيل 11 (Gen11)'],
        'headline' => ['fa' => 'جهش به DDR5 — و شکستنِ سازگاری با گذشته', 'en' => 'The jump to DDR5 — and a clean break with the past', 'tr' => 'DDR5 e geçiş — ve geçmişle tam kopuş', 'ru' => 'Переход на DDR5 — разрыв совместимости с предыдущим поколением', 'az' => 'DDR5-ə keçid — əvvəlki nəsillə uyğunluğun tam kəsilməsi', 'fr' => 'Le passage à la DDR5 — et une rupture nette avec le passé', 'ar' => 'الانتقال إلى DDR5 — وقطع التوافق مع الجيل السابق'],
        'summary' => ['fa' => 'تا ۶۴ هسته و رمِ DDR5 با سرعتِ ۵۶۰۰. برای بارِ کاریِ سنگین و متراکم ساخته شده، ولی قیمتش هنوز در ردهٔ نو است نه کارکرده.', 'en' => 'Up to 64 cores and DDR5 at 5600 MT/s. Built for heavy, dense workloads — but priced as new hardware, not used.', 'tr' => '64 çekirdeğe kadar ve 5600 MT/s DDR5. Ağır iş yükleri için.', 'ru' => 'До 64 ядер и DDR5 на 5600 MT/s. Создан для тяжёлых нагрузок с высокой плотностью, но по цене нового, а не бывшего в употреблении оборудования.', 'az' => '64 nüvəyədək və 5600 MT/s sürətli DDR5. Ağır, sıx iş yükləri üçün hazırlanıb, lakin qiyməti işlənmiş deyil, yeni avadanlıq səviyyəsindədir.', 'fr' => 'Jusqu’à 64 cœurs et de la DDR5 à 5600 MT/s. Conçu pour les charges lourdes et denses, mais au prix du matériel neuf, non de l’occasion.', 'ar' => 'ما يصل إلى 64 نواة وذاكرة DDR5 بسرعة 5600 MT/s. صُمم لأعباء العمل الثقيلة عالية الكثافة، لكن سعره ما زال ضمن فئة المعدات الجديدة لا المستعملة.'],
        'good_for' => [
            'fa' => ['بارِ کاریِ هوش مصنوعی', 'مجازی‌سازیِ بسیار متراکم', 'دیتابیسِ درون‌حافظه‌ای', 'زیرساختِ نسلِ بعد'],
            'en' => ['AI workloads', 'Very dense virtualisation', 'In-memory databases', 'Next-generation infrastructure'],
            'tr' => ['Yapay zekâ iş yükleri', 'Çok yoğun sanallaştırma', 'Bellek içi veritabanı', 'Yeni nesil altyapı'],
            'ru' => ['Нагрузки искусственного интеллекта', 'Виртуализация очень высокой плотности', 'Базы данных в оперативной памяти', 'Инфраструктура нового поколения'],
            'az' => ['Süni intellekt iş yükləri', 'Çox sıx virtuallaşdırma', 'Yaddaşdaxili verilənlər bazaları', 'Yeni nəsil infrastrukturu'],
            'fr' => ['Charges de travail d’IA', 'Virtualisation de très haute densité', 'Bases de données en mémoire', 'Infrastructure de nouvelle génération'],
            'ar' => ['أعباء عمل الذكاء الاصطناعي', 'المحاكاة الافتراضية عالية الكثافة جداً', 'قواعد البيانات في الذاكرة', 'البنية التحتية من الجيل التالي'],
        ],
        'watch_out' => ['fa' => '🔴 با Gen10 **هیچ سازگاری ندارد** — نه پردازنده، نه رم، نه کنترلرِ رید. شیارِ DDR5 با DDR4 فرق دارد و فیزیکاً جا نمی‌رود. اگر از Gen10 ارتقا می‌دهید، هزینهٔ همهٔ قطعات را از نو حساب کنید.', 'en' => '🔴 **Nothing carries over from Gen10** — not CPUs, not memory, not RAID controllers. The DDR5 key differs from DDR4 and will not physically fit. Budget for a full set of new parts.', 'tr' => '🔴 Gen10 ile **hiçbir uyumluluk yok** — CPU, bellek ve RAID denetleyici dahil.', 'ru' => '🔴 **Ничего не переносится с Gen10** — ни CPU, ни память, ни контроллеры RAID. Ключ DDR5 отличается от DDR4, и модуль физически не подойдёт. Заложите в бюджет полный комплект новых деталей.', 'az' => '🔴 **Gen10-dan heç nə köçürülmür** — nə CPU, nə yaddaş, nə də RAID kontrollerləri. DDR5-in açar kəsiyi DDR4-dən fərqlidir və fiziki olaraq uyğun gəlmir. Yeni hissələrin tam dəsti üçün büdcə ayırın.', 'fr' => '🔴 **Rien ne se réutilise depuis le Gen10** — ni les CPU, ni la mémoire, ni les contrôleurs RAID. Le détrompeur DDR5 diffère de celui de la DDR4 : les modules ne s’insèrent pas physiquement. Prévoyez le budget d’un jeu complet de pièces neuves.', 'ar' => '🔴 **لا يمكن نقل أي من مكونات Gen10** — لا وحدات CPU ولا الذاكرة ولا وحدات تحكم RAID. يختلف شق DDR5 عن DDR4 ولن يلائم الفتحة مادياً. خصص ميزانية لمجموعة كاملة من القطع الجديدة.'],
    ],

    'gen12' => [
        'gen' => 12,
        'years' => '2025–',
        'cpu_family' => 'Intel Xeon 6',
        'cpu_max_cores' => 144,
        'ram_type' => 'DDR5 ECC',
        'ram_speed' => '5200–6400 MT/s',
        'ram_slots' => 32,
        'ram_max_gb' => 8192,
        'nvme' => true,
        'ilo' => 'iLO 7',
        'status' => 'newest',
        'name' => ['fa' => 'نسل ۱۲ (Gen12)', 'en' => 'Generation 12 (Gen12)', 'tr' => '12. Nesil (Gen12)', 'ru' => 'Поколение 12 (Gen12)', 'az' => '12-ci nəsil (Gen12)', 'fr' => 'Génération 12 (Gen12)', 'ar' => 'الجيل 12 (Gen12)'],
        'headline' => ['fa' => 'تازه‌ترین نسل — تا ۱۴۴ هسته در یک سرور', 'en' => 'The newest generation — up to 144 cores in one server', 'tr' => 'En yeni nesil — tek sunucuda 144 çekirdeğe kadar', 'ru' => 'Новейшее поколение — до 144 ядер в одном сервере', 'az' => 'Ən yeni nəsil — bir serverdə 144 nüvəyədək', 'fr' => 'La toute dernière génération — jusqu’à 144 cœurs dans un serveur', 'ar' => 'أحدث جيل — ما يصل إلى 144 نواة في خادم واحد'],
        'summary' => ['fa' => 'معرفی‌شده در ۲۰۲۵ با پردازندهٔ Xeon 6، تا ۱۴۴ هسته، ۸ ترابایت رمِ DDR5 با ۶۴۰۰، و تا ۳۶ درایوِ EDSFF E3.S. مدیریت با iLO 7 و امکانِ خنک‌کاریِ مایع.', 'en' => 'Announced in 2025 with Xeon 6, up to 144 cores, 8 TB of DDR5 at 6400 MT/s, and up to 36 EDSFF E3.S drives. Managed by iLO 7, with optional direct liquid cooling.', 'tr' => '2025 te Xeon 6 ile tanıtıldı: 144 çekirdeğe kadar, 8 TB DDR5 ve 36 EDSFF E3.S sürücü.', 'ru' => 'Представлено в 2025 году с Xeon 6, до 144 ядер, 8 TB DDR5 на 6400 MT/s и до 36 накопителей EDSFF E3.S. Управление через iLO 7; доступна опция прямого жидкостного охлаждения.', 'az' => '2025-ci ildə Xeon 6 ilə təqdim olunub: 144 nüvəyədək, 6400 MT/s sürətli 8 TB DDR5 və 36 EDSFF E3.S diskinədək. iLO 7 ilə idarə olunur və birbaşa maye soyutma seçimi mövcuddur.', 'fr' => 'Annoncée en 2025 avec Xeon 6, jusqu’à 144 cœurs, 8 TB de DDR5 à 6400 MT/s et jusqu’à 36 disques EDSFF E3.S. Administration par iLO 7, avec refroidissement liquide direct en option.', 'ar' => 'أُعلن عنه في 2025 مع Xeon 6، وما يصل إلى 144 نواة، وذاكرة DDR5 بسعة 8 TB وسرعة 6400 MT/s، وما يصل إلى 36 محرك EDSFF E3.S. تُدار المنصة عبر iLO 7 مع خيار التبريد السائل المباشر.'],
        'good_for' => [
            'fa' => ['آموزش و استنتاجِ مدل', 'ابرِ خصوصیِ بزرگ', 'HPC', 'تراکمِ حداکثری در رک'],
            'en' => ['Model training and inference', 'Large private cloud', 'HPC', 'Maximum rack density'],
            'tr' => ['Model eğitimi ve çıkarım', 'Büyük özel bulut', 'HPC', 'Maksimum raf yoğunluğu'],
            'ru' => ['Обучение и инференс моделей', 'Крупное частное облако', 'Высокопроизводительные вычисления (HPC)', 'Максимальная плотность в стойке'],
            'az' => ['Modellərin öyrədilməsi və inferens', 'İri özəl bulud', 'Yüksək məhsuldarlıqlı hesablama (HPC)', 'Maksimum rəf sıxlığı'],
            'fr' => ['Entraînement et inférence de modèles', 'Grand cloud privé', 'Calcul haute performance (HPC)', 'Densité maximale en rack'],
            'ar' => ['تدريب النماذج والاستدلال', 'سحابة خاصة كبيرة', 'الحوسبة عالية الأداء (HPC)', 'أقصى كثافة في الرف'],
        ],
        'watch_out' => ['fa' => 'تازه است و در بازارِ ایران کمیاب. پیش از سفارش حتماً موجودی و مهلتِ تحویل را استعلام کنید.', 'en' => 'Brand new and scarce in the Iranian market. Confirm stock and lead time before ordering.', 'tr' => 'Çok yeni ve İran pazarında nadir. Sipariş öncesi stok ve teslim süresini teyit edin.', 'ru' => 'Совсем новое поколение, редко встречающееся на иранском рынке. Перед заказом уточните наличие и срок поставки.', 'az' => 'Tamamilə yeni nəsildir və İran bazarında nadir rast gəlinir. Sifarişdən əvvəl mövcudluğu və çatdırılma müddətini təsdiqləyin.', 'fr' => 'Une génération toute récente et rare sur le marché iranien. Confirmez le stock et le délai de livraison avant commande.', 'ar' => 'جيل جديد تماماً ونادر في السوق الإيرانية. تأكّد من توفر المخزون ومدة التسليم قبل الطلب.'],
    ],

];
