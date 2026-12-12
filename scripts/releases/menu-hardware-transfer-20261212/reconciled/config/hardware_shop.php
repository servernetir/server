<?php

$shop = json_decode(file_get_contents(__DIR__.'/../database/catalog/hardware-guidance-20261014.json'), true, 512, JSON_THROW_ON_ERROR);
foreach (require __DIR__.'/datacenter_content.php' as $category => $content) {
    $shop['guides'][$category] = array_map(fn ($row) => ['title' => $row['h'], 'body' => $row['p']], $content['guide']);
}
return array_replace_recursive($shop, array (
  'copy' => 
  array (
    'decision_guide' => 
    array (
      'ru' => 'Применение, компромиссы и руководство по выбору',
      'az' => 'Tətbiq sahələri, seçimdə nəzərə alınacaq məqamlar və seçim bələdçisi',
      'fr' => 'Usages, compromis et guide de choix',
      'ar' => 'الاستخدامات والمفاضلات ودليل الاختيار',
    ),
    'configuration' => 
    array (
      'ru' => 'Конфигурация и состояние — по запросу',
      'az' => 'Konfiqurasiya və vəziyyət sorğu əsasında',
      'fr' => 'Configuration et état sur demande',
      'ar' => 'التكوين والحالة عند الاستفسار',
    ),
    'stock_check' => 
    array (
      'ru' => 'Уточнить наличие',
      'az' => 'Mövcudluğu yoxlayın',
      'fr' => 'Vérifier la disponibilité',
      'ar' => 'التحقق من التوفر',
    ),
    'compat_check' => 
    array (
      'ru' => 'Проверьте модель и номер детали',
      'az' => 'Modeli və hissə nömrəsini yoxlayın',
      'fr' => 'Vérifier le modèle et la référence de la pièce',
      'ar' => 'التحقق من الطراز ورقم القطعة',
    ),
    'photo_reference' => 
    array (
      'ru' => 'Изображение помогает определить модель или семейство. При запросе уточните фотографию и номер детали конкретного экземпляра.',
      'az' => 'Şəkil modeli və ya məhsul ailəsini müəyyənləşdirir. Sorğu zamanı faktiki qurğunun şəklini və hissə nömrəsini istəyin.',
      'fr' => 'L’image permet d’identifier le modèle ou la gamme. Lors de votre demande, sollicitez une photo et la référence de l’exemplaire réel.',
      'ar' => 'توضح الصورة الطراز أو العائلة. اطلب صورة الوحدة الفعلية ورقم قطعتها عند الاستفسار.',
    ),
    'manufacturer_docs' => 
    array (
      'ru' => 'Документация производителя и поиск',
      'az' => 'İstehsalçı sənədləri və axtarış',
      'fr' => 'Documentation et recherche du fabricant',
      'ar' => 'وثائق الشركة المصنّعة والبحث عنها',
    ),
    'next_steps' => 
    array (
      'ru' => 'Связанные компоненты и дальнейшие шаги',
      'az' => 'Əlaqəli hissələr və növbəti addımlar',
      'fr' => 'Composants associés et prochaines étapes',
      'ar' => 'المكونات ذات الصلة والخطوات التالية',
    ),
    'pagination' => 
    array (
      'ru' => 'Страницы каталога',
      'az' => 'Kataloq səhifələri',
      'fr' => 'Pages du catalogue',
      'ar' => 'صفحات الكتالوج',
    ),
    'previous' => 
    array (
      'ru' => 'Назад',
      'az' => 'Əvvəlki',
      'fr' => 'Précédent',
      'ar' => 'السابق',
    ),
    'next' => 
    array (
      'ru' => 'Далее',
      'az' => 'Növbəti',
      'fr' => 'Suivant',
      'ar' => 'التالي',
    ),
    'search' => 
    array (
      'ru' => 'Поиск модели или номера детали',
      'az' => 'Model və ya hissə nömrəsini axtarın',
      'fr' => 'Rechercher un modèle ou une référence',
      'ar' => 'البحث عن طراز أو رقم قطعة',
    ),
    'compare_servers' => 
    array (
      'ru' => 'Сравнить серверы',
      'az' => 'Serverləri müqayisə edin',
      'fr' => 'Comparer les serveurs',
      'ar' => 'مقارنة الخوادم',
    ),
    'choose_server' => 
    array (
      'ru' => 'Выберите модель',
      'az' => 'Model seçin',
      'fr' => 'Choisir un modèle',
      'ar' => 'اختيار طراز',
    ),
    'compare_note' => 
    array (
      'ru' => 'Сравнивайте до четырёх моделей. Итоговая ёмкость зависит от процессоров, корпуса, объединительной платы и заказанных компонентов. Ограничения платформы не описывают поставляемую конфигурацию.',
      'az' => 'Dörd modelədək müqayisə edin. Son tutum prosessorlardan, şassidən, arxa bağlantı lövhəsindən və sifariş edilən hissələrdən asılıdır. Platforma məhdudiyyətləri təhvil verilən konfiqurasiyanı təsvir etmir.',
      'fr' => 'Comparez jusqu’à quatre modèles. La capacité finale dépend des processeurs, du châssis, du fond de panier et des composants commandés. Les limites de la plateforme ne décrivent pas la configuration livrée.',
      'ar' => 'قارن ما يصل إلى أربعة طرازات. تعتمد السعة النهائية على المعالجات والهيكل واللوحة الخلفية والمكونات المطلوبة. ولا تعكس حدود المنصة التكوين الذي يتم تسليمه.',
    ),
    'catalog_intro' => 
    array (
      'ru' => 'Выбирайте модель с учётом корпуса, возможностей модернизации, удалённого управления и совместимых компонентов. Уточните цену, состояние и срок поставки для вашей точной конфигурации.',
      'az' => 'Modeli şassi, təkmilləşdirmə imkanları, uzaqdan idarəetmə və uyğun hissələrə görə seçin. Dəqiq konfiqurasiyanız üçün qiyməti, vəziyyəti və çatdırılma müddətini soruşun.',
      'fr' => 'Choisissez un modèle selon le châssis, les possibilités d’évolution, la gestion à distance et les composants compatibles. Demandez le prix, l’état et le délai de livraison pour votre configuration exacte.',
      'ar' => 'اختر الطراز وفق الهيكل وإمكانات الترقية والإدارة عن بُعد والمكونات المتوافقة. استعلم عن السعر والحالة ومدة التسليم للتكوين الذي تريده تحديداً.',
    ),
    'model' => 
    array (
      'ru' => 'Модель / идентификатор',
      'az' => 'Model / identifikator',
      'fr' => 'Modèle / identifiant',
      'ar' => 'الطراز / المعرّف',
    ),
    'page' => 
    array (
      'ru' => 'Страница',
      'az' => 'Səhifə',
      'fr' => 'Page du catalogue',
      'ar' => 'الصفحة',
    ),
    'schematic' => 
    array (
      'ru' => 'Схема для определения класса компонента; это не фотография товара в наличии.',
      'az' => 'Hissə sinfini müəyyənləşdirən sxem; anbardakı qurğunun şəkli deyil.',
      'fr' => 'Schéma identifiant la classe du composant ; il ne s’agit pas d’une photo d’un exemplaire en stock.',
      'ar' => 'رسم تخطيطي للتعرف على فئة المكوّن؛ وليس صورة لوحدة متوفرة في المخزون.',
    ),
    'compare_ready' => 
    array (
      'ru' => 'Уточните по конфигурации',
      'az' => 'Konfiqurasiyaya əsasən təsdiqləyin',
      'fr' => 'À confirmer selon la configuration',
      'ar' => 'التحقق وفق التكوين',
    ),
    'overview' => 
    array (
      'ru' => 'Идентификация товара и решение о покупке',
      'az' => 'Məhsulun tanınması və alış qərarı',
      'fr' => 'Identification du produit et décision d’achat',
      'ar' => 'التعرف على المنتج واتخاذ قرار الشراء',
    ),
    'server_count' => 
    array (
      'ru' => 'моделей серверов',
      'az' => 'server modeli',
      'fr' => 'modèles de serveurs',
      'ar' => 'طرازات خوادم',
    ),
    'reference_image' => 
    array (
      'ru' => 'Справочное изображение семейства, а не поставляемой модели',
      'az' => 'Məhsul ailəsinin istinad şəkli, təhvil verilən model deyil',
      'fr' => 'Image de référence de la gamme, pas du modèle livré',
      'ar' => 'صورة مرجعية للعائلة، وليست للطراز الذي يتم تسليمه',
    ),
    'schematic_label' => 
    array (
      'ru' => 'Схематическая иллюстрация',
      'az' => 'Sxematik təsvir',
      'fr' => 'Illustration schématique',
      'ar' => 'رسم تخطيطي',
    ),
  ),
  'guides' => 
  array (
    'cpu' => 
    array (
      0 => 
      array (
        'title' => 
        array (
          'ru' => 'Виртуальные машины или однопоточная нагрузка?',
          'az' => 'Virtual maşınlar, yoxsa bir axınlı iş yükü?',
          'fr' => 'Machines virtuelles ou charges monothread ?',
          'ar' => 'آلات افتراضية أم أحمال أحادية الخيط؟',
        ),
        'body' => 
        array (
          'ru' => 'При нескольких VM оценивайте количество ядер CPU вместе с объёмом RAM. Приложения, чувствительные к одному потоку, требуют высокой производительности на ядро. Поколение CPU и лицензирование ПО на ядро могут изменить экономику выбора процессора с большим числом ядер.',
          'az' => 'Bir neçə VM üçün CPU nüvələrinin sayını RAM tutumu ilə birlikdə qiymətləndirin. Bir axına həssas tətbiqlər hər nüvə üzrə güclü performans tələb edir. CPU nəsli və hər nüvəyə görə proqram lisenziyası daha çox nüvəli prosessor seçiminin iqtisadi tərəfini dəyişə bilər.',
          'fr' => 'Pour plusieurs VM, évaluez les cœurs du CPU avec la capacité de RAM. Les applications sensibles au monothread exigent de bonnes performances par cœur. La génération du CPU et les licences logicielles par cœur peuvent modifier la rentabilité d’un processeur doté de plus de cœurs.',
          'ar' => 'عند تشغيل عدة آلات VM، قيّم عدد أنوية CPU إلى جانب سعة RAM. تحتاج التطبيقات الحساسة للخيط الواحد إلى أداء قوي لكل نواة. وقد يغير جيل CPU وترخيص البرامج لكل نواة الجدوى الاقتصادية لاختيار معالج ذي أنوية أكثر.',
        ),
      ),
      1 => 
      array (
        'title' => 
        array (
          'ru' => 'Перед модернизацией',
          'az' => 'Təkmilləşdirmədən əvvəl',
          'fr' => 'Avant une mise à niveau',
          'ar' => 'قبل الترقية',
        ),
        'body' => 
        array (
          'ru' => 'Совпадение разъёма не гарантирует совместимость. Проверьте точную модель сервера, список поддерживаемых CPU, BIOS, радиатор и запас мощности. Для конфигураций с двумя CPU проверьте правила сочетания CPU и заполнения слотов памяти в документации сервера.',
          'az' => 'Eyni yuva dəstəyi zəmanət vermir. Dəqiq server modelini, dəstəklənən CPU siyahısını, BIOS-u, radiatoru və güc büdcəsini yoxlayın. İki CPU-lu konfiqurasiyalarda CPU cütləşdirmə və yaddaş yuvası qaydalarını server sənədlərində yoxlayın.',
          'fr' => 'Un socket identique ne garantit pas la prise en charge. Vérifiez le serveur exact, la liste des CPU compatibles, le BIOS, le dissipateur et le budget de puissance. Pour les configurations à deux CPU, vérifiez les règles d’association des CPU et des emplacements mémoire dans la documentation du serveur.',
          'ar' => 'لا يضمن تطابق المقبس التوافق. تحقق من طراز الخادم الدقيق وقائمة وحدات CPU المدعومة وBIOS والمشتت الحراري وميزانية الطاقة. وفي التكوينات ذات وحدتي CPU، راجع قواعد إقران وحدات CPU وفتحات الذاكرة في وثائق الخادم.',
        ),
      ),
      2 => 
      array (
        'title' => 
        array (
          'ru' => 'Что сравнивать',
          'az' => 'Nələri müqayisə etməli',
          'fr' => 'Critères de comparaison',
          'ar' => 'ما الذي ينبغي مقارنته',
        ),
        'body' => 
        array (
          'ru' => 'Сравните суффикс модели, ядра, потоки, базовую частоту и турбочастоту, поддерживаемую память и TDP. Турбочастота не является постоянной частотой всех ядер, а большее число ядер само по себе не гарантирует ускорения приложения.',
          'az' => 'Model sonluğunu, nüvələri, axınları, baza və turbo tezliyini, dəstəklənən yaddaşı və TDP-ni müqayisə edin. Turbo tezliyi bütün nüvələrin davamlı tezliyi deyil, nüvələrin çox olması da özlüyündə tətbiqin daha sürətli işləməsinə zəmanət vermir.',
          'fr' => 'Comparez le suffixe du modèle, les cœurs, les threads, les fréquences de base et turbo, la mémoire prise en charge et le TDP. La fréquence turbo n’est pas une fréquence soutenue sur tous les cœurs, et davantage de cœurs ne garantit pas à lui seul une application plus rapide.',
          'ar' => 'قارن لاحقة الطراز والأنوية والخيوط والتردد الأساسي والمعزز والذاكرة المدعومة وTDP. التردد المعزز ليس سرعة مستدامة لجميع الأنوية، ولا يضمن عدد الأنوية الأكبر وحده تطبيقاً أسرع.',
        ),
      ),
    ),
    'ram' => 
    array (
      0 => 
      array (
        'title' => 
        array (
          'ru' => 'Ёмкость важнее частоты',
          'az' => 'Tezlikdən əvvəl tutum',
          'fr' => 'La capacité avant la fréquence',
          'ar' => 'السعة قبل التردد',
        ),
        'body' => 
        array (
          'ru' => 'Рассчитайте потребность в памяти для VM и хоста, затем предусмотрите запас на рост. Для баз данных важны объём активных данных и кэш. Увеличение ёмкости системы, использующей подкачку, может быть полезнее более быстрой памяти; фактическая выгода зависит от нагрузки.',
          'az' => 'VM-lər və host üçün yaddaş həcmini hesablayın, sonra artım üçün ehtiyat saxlayın. Verilənlər bazaları aktiv verilənlər dəsti və keşdən asılıdır. Diskə dəyişdirmə (swap) edən sistemdə tutumu artırmaq daha sürətli yaddaşdan faydalı ola bilər; faktiki fayda iş yükündən asılıdır.',
          'fr' => 'Dimensionnez la mémoire pour les VM et l’hôte, puis prévoyez une réserve de croissance. Les bases de données dépendent du jeu de données actif et du cache. Augmenter la capacité d’un système qui utilise le swap peut être plus utile qu’une mémoire plus rapide ; le gain réel dépend de la charge.',
          'ar' => 'احسب الذاكرة اللازمة لآلات VM والمضيف، ثم خصص احتياطياً للنمو. تعتمد قواعد البيانات على مجموعة البيانات النشطة والذاكرة المؤقتة. وقد تكون زيادة سعة نظام يستخدم المبادلة (swap) أنفع من ذاكرة أسرع؛ وتعتمد الفائدة الفعلية على عبء العمل.',
        ),
      ),
      1 => 
      array (
        'title' => 
        array (
          'ru' => 'Одной поддержки ECC недостаточно',
          'az' => 'Təkcə ECC kifayət deyil',
          'fr' => 'L’ECC seul ne suffit pas',
          'ar' => 'دعم ECC وحده لا يكفي',
        ),
        'body' => 
        array (
          'ru' => 'DDR3, DDR4 и DDR5 не взаимозаменяемы напрямую. RDIMM, LRDIMM и UDIMM — разные типы. Проверьте разрешённые сочетания, ёмкость, ранги и порядок заполнения каналов для точного сервера. Даже одинаковые модули нужно устанавливать по его правилам заполнения.',
          'az' => 'DDR3, DDR4 və DDR5 birbaşa qarşılıqlı əvəz edilə bilməz. RDIMM, LRDIMM və UDIMM fərqli növlərdir. Dəqiq server üçün icazə verilən kombinasiyaları, tutumu, rank-ları və kanalların doldurulmasını yoxlayın. Hətta eyni modullar da onun doldurma qaydalarına uyğun olmalıdır.',
          'fr' => 'DDR3, DDR4 et DDR5 ne sont pas directement interchangeables. RDIMM, LRDIMM et UDIMM sont distincts. Vérifiez les combinaisons autorisées, la capacité, les rangs et le peuplement des canaux pour le serveur exact. Même des modules identiques doivent respecter ses règles de peuplement.',
          'ar' => 'لا يمكن التبديل مباشرة بين DDR3 وDDR4 وDDR5. وتختلف RDIMM وLRDIMM وUDIMM. تحقق من التركيبات المسموح بها والسعة والرتب وقواعد توزيع الوحدات على القنوات للخادم المحدد. وحتى الوحدات المتطابقة يجب أن تتبع قواعد تعبئة فتحاته.',
        ),
      ),
      2 => 
      array (
        'title' => 
        array (
          'ru' => 'Проверяйте и номер детали, и ёмкость',
          'az' => 'Tutumla yanaşı hissə nömrəsini də oxuyun',
          'fr' => 'Lire la référence en plus de la capacité',
          'ar' => 'اقرأ رقم القطعة إلى جانب السعة',
        ),
        'body' => 
        array (
          'ru' => 'Одинаковые ёмкость и скорость могут скрывать разные типы модулей, ранги или организацию микросхем. Предоставьте этикетку текущего модуля, номер детали и модель CPU. Рабочая скорость также зависит от поддержки CPU и заполнения слотов.',
          'az' => 'Eyni tutum və sürət müxtəlif modul növlərini, rank-ları və ya çip təşkilini gizlədə bilər. Cari modulun etiketini, hissə nömrəsini və CPU modelini təqdim edin. İş sürəti CPU dəstəyindən və yuvaların doldurulmasından da asılıdır.',
          'fr' => 'Une même capacité et vitesse peuvent masquer des types de modules, rangs ou organisations de puces différents. Fournissez l’étiquette du module actuel, sa référence et le modèle du CPU. La vitesse effective dépend aussi de la prise en charge du CPU et du peuplement des emplacements.',
          'ar' => 'قد تخفي السعة والسرعة المتساويتان أنواع وحدات أو رتباً أو تنظيمات شرائح مختلفة. قدم ملصق الوحدة الحالية ورقم القطعة وطراز CPU. وتعتمد سرعة التشغيل أيضاً على دعم CPU وتوزيع الوحدات على الفتحات.',
        ),
      ),
    ),
    'disk' => 
    array (
      0 => 
      array (
        'title' => 
        array (
          'ru' => 'Основное хранилище или архив?',
          'az' => 'Əsas yaddaş, yoxsa arxiv?',
          'fr' => 'Stockage principal ou archive ?',
          'ar' => 'تخزين أساسي أم أرشيف؟',
        ),
        'body' => 
        array (
          'ru' => 'Для баз данных и VM оцените задержку, IOPS и ресурс записи. Для резервного копирования и архивирования важны полезная ёмкость, стоимость на TB и время восстановления. Одна отметка SSD не определяет ресурс, защиту от потери питания или пригодность для непрерывной записи.',
          'az' => 'Verilənlər bazaları və VM-lər üçün gecikməni, IOPS-u və yazma dözümlülüyünü qiymətləndirin. Ehtiyat nüsxə və arxiv seçimlərində istifadəyə yararlı tutum, TB üzrə xərc və bərpa müddəti əsasdır. Təkcə SSD etiketi dözümlülüyü, enerji itkisinə qarşı qorumanı və ya fasiləsiz yazmaya uyğunluğu təsdiqləmir.',
          'fr' => 'Pour les bases de données et les VM, évaluez la latence, les IOPS et l’endurance en écriture. Pour la sauvegarde et l’archivage, privilégiez la capacité utile, le coût par TB et le délai de restauration. La seule mention SSD ne garantit ni l’endurance, ni la protection contre les coupures d’alimentation, ni l’aptitude à l’écriture continue.',
          'ar' => 'لقواعد البيانات وآلات VM، قيّم زمن الوصول وIOPS وقدرة تحمل الكتابة. وتعطي قرارات النسخ الاحتياطي والأرشفة الأولوية للسعة القابلة للاستخدام والتكلفة لكل TB وزمن الاستعادة. لا يثبت ملصق SSD وحده قدرة التحمل أو الحماية من فقدان الطاقة أو ملاءمة الكتابة المستمرة.',
        ),
      ),
      1 => 
      array (
        'title' => 
        array (
          'ru' => 'Согласуйте интерфейс и корпус',
          'az' => 'İnterfeys və şassini uyğunlaşdırın',
          'fr' => 'Associer interface et châssis',
          'ar' => 'طابق الواجهة والهيكل',
        ),
        'body' => 
        array (
          'ru' => 'SAS, SATA и NVMe используют разные способы подключения. Проверьте SFF/LFF, салазки, объединительную плату, кабели и контроллер. Одно физическое соответствие не доказывает поддержку со стороны электрической части или прошивки.',
          'az' => 'SAS, SATA və NVMe fərqli qoşulma yollarından istifadə edir. SFF/LFF, disk çərçivəsi, arxa bağlantı lövhəsi, kabellər və kontrolleri yoxlayın. Fiziki uyğunluq təkbaşına elektrik və ya mikroproqram dəstəyini təsdiqləmir.',
          'fr' => 'SAS, SATA et NVMe utilisent des voies de connexion différentes. Vérifiez SFF/LFF, le berceau, le fond de panier, les câbles et le contrôleur. L’ajustement physique seul ne prouve pas la compatibilité électrique ou du micrologiciel.',
          'ar' => 'تستخدم SAS وSATA وNVMe مسارات اتصال مختلفة. تحقق من SFF/LFF والحامل واللوحة الخلفية والكابلات والمتحكم. ولا يثبت التوافق المادي وحده الدعم الكهربائي أو دعم البرنامج الثابت.',
        ),
      ),
      2 => 
      array (
        'title' => 
        array (
          'ru' => 'Состояние дисков и защита данных',
          'az' => 'Disk sağlamlığı və məlumatların qorunması',
          'fr' => 'Santé des disques et protection des données',
          'ar' => 'سلامة الأقراص وحماية البيانات',
        ),
        'body' => 
        array (
          'ru' => 'При покупке использованных дисков запросите данные о состоянии, истории ошибок и часах работы либо общем объёме записи. Полезная ёмкость RAID отличается от суммы исходных ёмкостей дисков. RAID не заменяет независимые резервные копии и проверку восстановления.',
          'az' => 'İkinci əl disklər üçün sağlamlıq, xətaların tarixçəsi, işləmə saatları və ya ümumi yazma həcmini soruşun. RAID-in istifadəyə yararlı tutumu xam disk tutumlarının cəmindən fərqlənir. RAID müstəqil ehtiyat nüsxələrini və bərpa sınaqlarını əvəz etmir.',
          'fr' => 'Pour des disques d’occasion, demandez l’état de santé, l’historique des erreurs, les heures de fonctionnement ou le volume total écrit. La capacité utile du RAID diffère de la somme des capacités brutes des disques. Le RAID ne remplace pas des sauvegardes indépendantes et des tests de restauration.',
          'ar' => 'بالنسبة إلى الأقراص المستعملة، اطلب بيانات السلامة وتاريخ الأخطاء وساعات التشغيل أو إجمالي الكتابات. تختلف سعة RAID القابلة للاستخدام عن مجموع السعات الخام للأقراص. ولا يغني RAID عن النسخ الاحتياطية المستقلة واختبار الاستعادة.',
        ),
      ),
    ),
    'raid' => 
    array (
      0 => 
      array (
        'title' => 
        array (
          'ru' => 'Контроллер для вашей архитектуры хранения',
          'az' => 'Yaddaş arxitekturanıza uyğun kontroller',
          'fr' => 'Contrôleur adapté à votre architecture de stockage',
          'ar' => 'متحكم يناسب تصميم التخزين لديك',
        ),
        'body' => 
        array (
          'ru' => 'Решите, нужен ли аппаратный RAID или прямой доступ ОС (OS) к дискам. Проверьте поведение HBA или сквозной передачи для точной модели и прошивки. Название семейства или количество портов не подтверждают эту возможность для каждого контроллера.',
          'az' => 'Aparat RAID-in, yoxsa OS-in disklərə birbaşa çıxışının lazım olduğunu müəyyən edin. Dəqiq model və mikroproqram üçün HBA və ya birbaşa ötürmə davranışını yoxlayın. Ailə adı və ya port sayı bu imkanı hər kontroller üçün təsdiqləmir.',
          'fr' => 'Déterminez si vous avez besoin d’un RAID matériel ou d’un accès direct de l’OS aux disques. Vérifiez le comportement HBA ou passthrough pour le modèle exact et le micrologiciel. Le nom de la gamme ou le nombre de ports ne prouve pas cette capacité pour chaque contrôleur.',
          'ar' => 'حدد ما إذا كنت تحتاج إلى RAID عتادي أم وصول OS المباشر إلى الأقراص. تحقق من سلوك HBA أو التمرير المباشر للطراز والبرنامج الثابت المحددين. ولا يثبت اسم العائلة أو عدد المنافذ توفر هذه الإمكانية في كل متحكم.',
        ),
      ),
      1 => 
      array (
        'title' => 
        array (
          'ru' => 'Кэш, кабели и батарея имеют значение',
          'az' => 'Keş, kabellər və batareya vacibdir',
          'fr' => 'Cache, câbles et batterie comptent',
          'ar' => 'الذاكرة المؤقتة والكابلات والبطارية مهمة',
        ),
        'body' => 
        array (
          'ru' => 'Проверьте внутренние и внешние порты, форм-фактор платы и поддержку райзера. Если используется кэш записи, проверьте способ его защиты и необходимую батарею или конденсатор. Контроллер без подходящих кабелей и объединительной платы не является полной конфигурацией.',
          'az' => 'Daxili/xarici portları, kartın form-faktorunu və riser dəstəyini yoxlayın. Yazma keşi istifadə olunursa, onun qorunma üsulunu və tələb olunan batareya və ya kondensatoru yoxlayın. Düzgün kabelləri və arxa bağlantı lövhəsi olmayan kontroller tam konfiqurasiya deyil.',
          'fr' => 'Vérifiez les ports internes et externes, le format de carte et la prise en charge du riser. Si un cache d’écriture est utilisé, vérifiez son mécanisme de protection et la batterie ou le condensateur requis. Un contrôleur sans les câbles et le fond de panier adaptés n’est pas une configuration complète.',
          'ar' => 'تحقق من المنافذ الداخلية والخارجية وشكل البطاقة ودعم بطاقة التوسعة الرافعية. وإذا استُخدمت ذاكرة كتابة مؤقتة، فتحقق من طريقة حمايتها والبطارية أو المكثف المطلوب. ولا يشكل متحكم دون الكابلات واللوحة الخلفية المناسبة تكويناً كاملاً.',
        ),
      ),
    ),
    'nic' => 
    array (
      0 => 
      array (
        'title' => 
        array (
          'ru' => 'Скорость сети от конца до конца',
          'az' => 'Başdan sona şəbəkə sürəti',
          'fr' => 'Débit réseau de bout en bout',
          'ar' => 'سرعة الشبكة من طرف إلى طرف',
        ),
        'body' => 
        array (
          'ru' => 'Для VM, резервного копирования и сетевого хранения подбирайте NIC вместе с коммутаторами, кабелями и портами назначения. Более быстрый NIC не ускоряет более медленные участки сети. Планируйте количество портов и разделение управления, сервисов и хранения.',
          'az' => 'VM-lər, ehtiyat nüsxələr və şəbəkə yaddaşı üçün NIC-i kommutatorlar, kabellər və təyinat portları ilə birlikdə seçin. Daha sürətli NIC digər yavaş bağlantıları sürətləndirmir. Port sayını və idarəetmə, xidmət və yaddaş şəbəkələrinin ayrılmasını planlaşdırın.',
          'fr' => 'Pour les VM, sauvegardes et stockage réseau, dimensionnez le NIC avec les commutateurs, le câblage et les ports de destination. Un NIC plus rapide n’accélère pas les liaisons plus lentes ailleurs. Prévoyez le nombre de ports et la séparation de la gestion, des services et du stockage.',
          'ar' => 'لآلات VM والنسخ الاحتياطية والتخزين الشبكي، حدد سعة NIC بالتنسيق مع المبدلات والكابلات ومنافذ الوجهة. لا يسرّع NIC أسرع الوصلات الأبطأ في مواضع أخرى. خطط لعدد المنافذ وفصل الإدارة والخدمات والتخزين.',
        ),
      ),
      1 => 
      array (
        'title' => 
        array (
          'ru' => 'Поддержка разъёмов и драйверов',
          'az' => 'Konnektor və drayver dəstəyi',
          'fr' => 'Prise en charge des connecteurs et pilotes',
          'ar' => 'دعم الموصلات وبرامج التشغيل',
        ),
        'body' => 
        array (
          'ru' => 'PCIe, FLR и FlexibleLOM физически не взаимозаменяемы. Проверьте разъёмы RJ45/семейства SFP, оптические модули или DAC, высоту планки и поддержку OS/гипервизора. HBA Fibre Channel не являются NIC Ethernet.',
          'az' => 'PCIe, FLR və FlexibleLOM fiziki olaraq qarşılıqlı əvəz edilmir. RJ45/SFP ailəsi konnektorlarını, optik modulları və ya DAC-ı, montaj plitəsinin hündürlüyünü və OS/hipervizor dəstəyini yoxlayın. Fibre Channel HBA-ları Ethernet NIC-ləri deyil.',
          'fr' => 'PCIe, FLR et FlexibleLOM ne sont pas physiquement interchangeables. Vérifiez les connecteurs RJ45/de la famille SFP, les modules optiques ou DAC, la hauteur de l’équerre et la prise en charge de l’OS/hyperviseur. Les HBA Fibre Channel ne sont pas des NIC Ethernet.',
          'ar' => 'لا يمكن التبديل المادي بين PCIe وFLR وFlexibleLOM. تحقق من موصلات RJ45/عائلة SFP والوحدات الضوئية أو DAC وارتفاع الحامل ودعم OS/برنامج المحاكاة الافتراضية. محولات Fibre Channel HBA ليست بطاقات Ethernet NIC.',
        ),
      ),
    ),
    'psu' => 
    array (
      0 => 
      array (
        'title' => 
        array (
          'ru' => 'Бюджет мощности и входное питание',
          'az' => 'Güc büdcəsi və giriş',
          'fr' => 'Budget de puissance et alimentation d’entrée',
          'ar' => 'ميزانية القدرة والطاقة الداخلة',
        ),
        'body' => 
        array (
          'ru' => 'Подбирайте PSU с учётом CPU, накопителей, GPU и плат расширения. Проверьте AC/DC, входное напряжение, семейство слота и номер детали. Одинаковая мощность не гарантирует взаимозаменяемость; проверьте этикетку конкретного блока.',
          'az' => 'PSU-nu CPU-lar, disklər, GPU-lar və genişləndirmə kartlarına uyğun seçin. AC/DC, giriş gərginliyini, yuva ailəsini və hissə nömrəsini yoxlayın. Eyni güc qarşılıqlı əvəz edilməyə zəmanət vermir; faktiki qurğunun etiketini yoxlayın.',
          'fr' => 'Dimensionnez le PSU pour les CPU, disques, GPU et cartes d’extension. Vérifiez AC/DC, la tension d’entrée, la famille d’emplacements et la référence. Une puissance identique ne garantit pas l’interchangeabilité ; vérifiez l’étiquette du bloc physique.',
          'ar' => 'حدد قدرة PSU وفق وحدات CPU والأقراص ووحدات GPU وبطاقات التوسعة. تحقق من AC/DC وجهد الدخل وعائلة الفتحة ورقم القطعة. لا تضمن القدرة المتساوية قابلية التبادل؛ تحقق من ملصق الوحدة الفعلية.',
        ),
      ),
      1 => 
      array (
        'title' => 
        array (
          'ru' => 'Для резервирования нужно и независимое питание',
          'az' => 'Redundantlıq üçün müstəqil enerji də lazımdır',
          'fr' => 'La redondance exige aussi une alimentation indépendante',
          'ar' => 'يتطلب التكرار الاحتياطي أيضاً تغذية مستقلة',
        ),
        'body' => 
        array (
          'ru' => 'Для резервируемых конфигураций проверьте поддерживаемые сочетания PSU. Два PSU на одной линии не защищают от отказа этой линии. Согласуйте кабели, PDU и ёмкость UPS с архитектурой питания стойки.',
          'az' => 'Redundant konfiqurasiyalar üçün dəstəklənən PSU cütləşdirməsini yoxlayın. Bir enerji xəttində iki PSU həmin xəttin sıradan çıxmasından qorumur. Kabelləri, PDU-ları və UPS tutumunu rack enerji dizaynı ilə əlaqələndirin.',
          'fr' => 'Pour les configurations redondantes, vérifiez les associations de PSU compatibles. Deux PSU sur une seule alimentation ne protègent pas contre la défaillance de cette alimentation. Coordonnez les câbles, PDU et la capacité de l’UPS avec l’architecture électrique de la baie.',
          'ar' => 'في التكوينات الاحتياطية، تحقق من إقران وحدات PSU المدعوم. لا تحمي وحدتا PSU على خط تغذية واحد من تعطل ذلك الخط. نسق الكابلات ووحدات PDU وسعة UPS مع تصميم الطاقة في الحامل.',
        ),
      ),
    ),
    'server' => 
    array (
      0 => 
      array (
        'title' => 
        array (
          'ru' => 'Выбирайте платформу под рабочую нагрузку',
          'az' => 'Platformanı iş yükünə görə seçin',
          'fr' => 'Choisir la plateforme en fonction de la charge de travail',
          'ar' => 'اختر المنصة وفق عبء العمل',
        ),
        'body' => 
        array (
          'ru' => 'При виртуализации начните с количества VM, объёма RAM, роста и потребностей в хранении. Для баз данных и бизнес-приложений также важны задержка дисков, поведение приложений и лицензирование. Одна и та же платформа с разными CPU и накопителями может существенно различаться по производительности и стоимости.',
          'az' => 'Virtuallaşdırma üçün VM sayı, RAM, artım və saxlama ehtiyaclarından başlayın. Verilənlər bazaları və biznes proqramları həmçinin disk gecikməsindən, tətbiqin davranışından və lisenziyalaşdırmadan asılıdır. Eyni platforma fərqli CPU və disklərlə çox fərqli performans və xərc göstərə bilər.',
          'fr' => 'Pour la virtualisation, partez du nombre de VM, de la RAM, de la croissance et des besoins de stockage. Les bases de données et logiciels de gestion dépendent aussi de la latence des disques, du comportement applicatif et des licences. Une même plateforme avec des CPU et disques différents peut présenter des performances et des coûts très différents.',
          'ar' => 'للمحاكاة الافتراضية، ابدأ بعدد آلات VM وذاكرة RAM والنمو ومتطلبات التخزين. وتعتمد قواعد البيانات وبرامج الأعمال أيضاً على زمن وصول الأقراص وسلوك التطبيقات والتراخيص. وقد تختلف تكلفة وأداء المنصة نفسها كثيراً باختلاف وحدات CPU والأقراص.',
        ),
      ),
      1 => 
      array (
        'title' => 
        array (
          'ru' => 'Корпус, расширение и установка',
          'az' => 'Şassi, genişləndirmə və quraşdırma',
          'fr' => 'Châssis, extension et installation',
          'ar' => 'الهيكل والتوسعة والتركيب',
        ),
        'body' => 
        array (
          'ru' => 'До заказа выберите отсеки SFF/LFF и объединительную плату. Стойковые, башенные и блейд-платформы предъявляют разные требования к установке. Проверьте глубину стойки, направляющие, электропитание, воздушный поток и шум на месте установки. Блейд-серверам также необходимы совместимый корпус и общая инфраструктура.',
          'az' => 'Sifarişdən əvvəl SFF/LFF yuvalarını və arxa bağlantı lövhəsini seçin. Rack, tower və blade platformalarının quraşdırma ehtiyacları fərqlidir. Quraşdırma yerində rack dərinliyini, relsləri, enerji təchizatını, hava axınını və səs-küyü yoxlayın. Blade serverlərə uyğun şassi və ortaq infrastruktur da lazımdır.',
          'fr' => 'Choisissez les baies SFF/LFF et le fond de panier avant de commander. Les plateformes en rack, en tour ou en lame ont des exigences d’installation différentes. Vérifiez la profondeur de la baie, les rails, l’alimentation, la circulation d’air et le bruit sur le site d’installation. Les serveurs lames nécessitent aussi un châssis compatible et une infrastructure partagée.',
          'ar' => 'اختر فتحات SFF/LFF واللوحة الخلفية قبل الطلب. تختلف احتياجات التركيب بين منصات الرفوف والأبراج والخوادم النصلية. تحقق من عمق الحامل والقضبان والطاقة وتدفق الهواء والضجيج في موقع التركيب. كما تحتاج الخوادم النصلية إلى هيكل متوافق وبنية تحتية مشتركة.',
        ),
      ),
      2 => 
      array (
        'title' => 
        array (
          'ru' => 'Что должно содержать точное предложение',
          'az' => 'Dəqiq qiymət təklifində nə olmalıdır',
          'fr' => 'Ce que doit contenir un devis précis',
          'ar' => 'ما الذي ينبغي أن يتضمنه عرض السعر الدقيق',
        ),
        'body' => 
        array (
          'ru' => 'Укажите точную модель, CPU, тип и объём RAM, накопители и салазки, RAID, NIC, PSU и лицензии управления. Уточните состояние, проверку работоспособности, комплектные аксессуары, условия гарантии и срок поставки именно этой конфигурации.',
          'az' => 'Dəqiq modeli, CPU-ları, RAM növü və tutumunu, diskləri və çərçivələrini, RAID, NIC, PSU və idarəetmə lisenziyalarını sadalayın. Məhz bu konfiqurasiya üçün vəziyyəti, sağlamlıq sınağını, daxil olan aksesuarları, zəmanət şərtlərini və çatdırılma vaxtını göstərin.',
          'fr' => 'Indiquez le modèle exact, les CPU, le type et la capacité de RAM, les disques et berceaux, le RAID, les NIC, les PSU et les licences de gestion. Précisez l’état, les tests de fonctionnement, les accessoires inclus, les conditions de garantie et le délai de livraison pour cette configuration précise.',
          'ar' => 'اذكر الطراز الدقيق ووحدات CPU ونوع ذاكرة RAM وسعتها والأقراص وحواملها وRAID وبطاقات NIC ووحدات PSU وتراخيص الإدارة. وحدد الحالة واختبارات السلامة التشغيلية والملحقات المضمنة وشروط الضمان ومدة التسليم لهذا التكوين تحديداً.',
        ),
      ),
    ),
    'gpu' => 
    array (
      0 => 
      array (
        'title' => 
        array (
          'ru' => 'Физическая совместимость и питание',
          'az' => 'Fiziki uyğunluq və enerji təchizatı',
          'fr' => 'Compatibilité physique et électrique',
          'ar' => 'التوافق المادي وتوافق الطاقة',
        ),
        'body' => 
        array (
          'ru' => 'Проверьте мощность PSU, кабели питания GPU, свободное место у слота, райзер и охлаждение для конкретных GPU и сервера. Один лишь слот PCIe не гарантирует успешную установку.',
          'az' => 'Dəqiq GPU və server üçün PSU gücünü, GPU enerji kabellərini, yuva ətrafındakı boşluğu, riser kartını və soyutmanı yoxlayın. Təkcə PCIe yuvası uğurlu quraşdırmaya zəmanət vermir.',
          'fr' => 'Vérifiez la capacité du PSU, les câbles d’alimentation GPU, le dégagement de l’emplacement, le riser et le refroidissement pour le GPU et le serveur exacts. Un emplacement PCIe seul ne garantit pas une installation réussie.',
          'ar' => 'تحقق من قدرة PSU وكابلات طاقة GPU والمساحة المتاحة حول الفتحة وبطاقة التوسعة والتبريد لوحدة GPU والخادم المحددين. لا تضمن فتحة PCIe وحدها نجاح التركيب.',
        ),
      ),
      1 => 
      array (
        'title' => 
        array (
          'ru' => 'Память и программное обеспечение',
          'az' => 'Yaddaş və proqram təminatı',
          'fr' => 'Mémoire et logiciels',
          'ar' => 'الذاكرة والبرمجيات',
        ),
        'body' => 
        array (
          'ru' => 'Для AI оцените размер модели, VRAM, версии CUDA/драйверов и параллельность работы. Ускорители для дата-центров могут не иметь видеовыходов или собственных вентиляторов. Оценивайте их вычислительную роль отдельно от настольной графики.',
          'az' => 'AI üçün model ölçüsünü, VRAM-ı, CUDA/drayver versiyalarını və eyni vaxtda icranı qiymətləndirin. Məlumat mərkəzi sürətləndiricilərində ekran çıxışları və ya müstəqil ventilyatorlar olmaya bilər. Onların hesablama rolunu masaüstü qrafikadan ayrıca qiymətləndirin.',
          'fr' => 'Pour l’IA, évaluez la taille du modèle, la VRAM, les versions de CUDA/pilotes et la simultanéité des tâches. Les accélérateurs de centres de données peuvent être dépourvus de sorties vidéo ou de ventilateurs autonomes. Évaluez leur rôle de calcul indépendamment des cartes graphiques de bureau.',
          'ar' => 'للذكاء الاصطناعي (AI)، قيّم حجم النموذج وذاكرة VRAM وإصدارات CUDA وبرامج التشغيل والتزامن. قد تفتقر مسرّعات مراكز البيانات إلى مخارج العرض أو المراوح المستقلة. قيّم دورها الحاسوبي بمعزل عن رسومات الحواسيب المكتبية.',
        ),
      ),
    ),
    'cooling' => 
    array (
      0 => 
      array (
        'title' => 
        array (
          'ru' => 'Проверьте модель и номер детали',
          'az' => 'Modeli və hissə nömrəsini yoxlayın',
          'fr' => 'Vérifier le modèle et la référence de la pièce',
          'ar' => 'التحقق من الطراز ورقم القطعة',
        ),
        'body' => 
        array (
          'ru' => 'Подбирайте вентиляторы и радиаторы для точной модели сервера, номера детали, разъёма процессора, коннектора и класса мощности CPU. Одинаковый размер или поколение не гарантируют взаимозаменяемость. Проверьте требования к отдельным комплектам охлаждения для конфигураций высокой плотности или с GPU.',
          'az' => 'Ventilyator və radiatorları dəqiq server modelinə, hissə nömrəsinə, prosessor yuvasına, konnektora və CPU güc sinfinə uyğunlaşdırın. Eyni ölçü və ya nəsil qarşılıqlı əvəz edilməyə zəmanət vermir. Sıx və ya GPU konfiqurasiyaları üçün ayrıca soyutma dəsti tələblərini yoxlayın.',
          'fr' => 'Associez ventilateurs et dissipateurs au serveur exact, à la référence, au socket, au connecteur et à la classe de puissance du CPU. Une taille ou une génération identique ne garantit pas l’interchangeabilité. Vérifiez les exigences de kits de refroidissement distincts pour les configurations denses ou avec GPU.',
          'ar' => 'طابق المراوح والمشتتات الحرارية مع الخادم المحدد ورقم القطعة والمقبس والموصل وفئة قدرة CPU. لا يضمن تطابق الحجم أو الجيل قابلية التبادل. تحقق من متطلبات مجموعات التبريد المنفصلة للتكوينات عالية الكثافة أو المزودة بوحدات GPU.',
        ),
      ),
      1 => 
      array (
        'title' => 
        array (
          'ru' => 'Связанные компоненты и дальнейшие шаги',
          'az' => 'Əlaqəli hissələr və növbəti addımlar',
          'fr' => 'Composants associés et prochaines étapes',
          'ar' => 'المكونات ذات الصلة والخطوات التالية',
        ),
        'body' => 
        array (
          'ru' => 'Укажите в запросе текущую модель и номер детали, желаемое состояние, комплектные аксессуары и срок поставки. После установки проверьте состояние и обнаружение компонента в средствах управления и OS.',
          'az' => 'Sorğunuzda cari modeli və hissə nömrəsini, istənilən vəziyyəti, daxil olan aksesuarları və çatdırılma müddətini qeyd edin. Quraşdırmadan sonra idarəetmə vasitələrində və OS-də sağlamlığı və aşkarlanmanı yoxlayın.',
          'fr' => 'Indiquez dans votre demande le modèle et la référence actuels, l’état souhaité, les accessoires inclus et le délai de livraison. Après installation, vérifiez l’état de santé et la détection dans les outils de gestion et l’OS.',
          'ar' => 'اذكر في استفسارك الطراز ورقم القطعة الحاليين والحالة المطلوبة والملحقات المضمنة ومدة التسليم. وبعد التركيب تحقق من السلامة واكتشاف القطعة في أدوات الإدارة وOS.',
        ),
      ),
    ),
    'motherboard' => 
    array (
      0 => 
      array (
        'title' => 
        array (
          'ru' => 'Проверьте модель и номер детали',
          'az' => 'Modeli və hissə nömrəsini yoxlayın',
          'fr' => 'Vérifier le modèle et la référence de la pièce',
          'ar' => 'التحقق من الطراز ورقم القطعة',
        ),
        'body' => 
        array (
          'ru' => 'Для системных плат проверьте модель сервера и номера сборки/запчасти на этикетке. CPU, память, прошивка, подключения объединительной платы и параметры управления зависят от платы. Создайте резервные копии настроек и данных перед заменой.',
          'az' => 'Ana platalar üçün server modelini və etiketdəki yığma/ehtiyat hissə nömrələrini yoxlayın. CPU, yaddaş, mikroproqram, arxa bağlantı lövhəsi əlaqələri və idarəetmə parametrləri platadan asılıdır. Əvəz etmədən əvvəl parametrlərin və məlumatların ehtiyat nüsxəsini yaradın.',
          'fr' => 'Pour les cartes mères, vérifiez le modèle du serveur et les références d’assemblage/de rechange sur l’étiquette. Le CPU, la mémoire, le micrologiciel, les connexions du fond de panier et les paramètres de gestion dépendent de la carte. Sauvegardez les paramètres et les données avant le remplacement.',
          'ar' => 'للوحات الأم، تحقق من طراز الخادم وأرقام التجميع وقطع الغيار على الملصق. تعتمد وحدة CPU والذاكرة والبرنامج الثابت ووصلات اللوحة الخلفية وإعدادات الإدارة على اللوحة. أنشئ نسخة احتياطية من الإعدادات والبيانات قبل الاستبدال.',
        ),
      ),
      1 => 
      array (
        'title' => 
        array (
          'ru' => 'Связанные компоненты и дальнейшие шаги',
          'az' => 'Əlaqəli hissələr və növbəti addımlar',
          'fr' => 'Composants associés et prochaines étapes',
          'ar' => 'المكونات ذات الصلة والخطوات التالية',
        ),
        'body' => 
        array (
          'ru' => 'Укажите в запросе текущую модель и номер детали, желаемое состояние, комплектные аксессуары и срок поставки. После установки проверьте состояние и обнаружение компонента в средствах управления и OS.',
          'az' => 'Sorğunuzda cari modeli və hissə nömrəsini, istənilən vəziyyəti, daxil olan aksesuarları və çatdırılma müddətini qeyd edin. Quraşdırmadan sonra idarəetmə vasitələrində və OS-də sağlamlığı və aşkarlanmanı yoxlayın.',
          'fr' => 'Indiquez dans votre demande le modèle et la référence actuels, l’état souhaité, les accessoires inclus et le délai de livraison. Après installation, vérifiez l’état de santé et la détection dans les outils de gestion et l’OS.',
          'ar' => 'اذكر في استفسارك الطراز ورقم القطعة الحاليين والحالة المطلوبة والملحقات المضمنة ومدة التسليم. وبعد التركيب تحقق من السلامة واكتشاف القطعة في أدوات الإدارة وOS.',
        ),
      ),
    ),
    'caddy' => 
    array (
      0 => 
      array (
        'title' => 
        array (
          'ru' => 'Проверьте модель и номер детали',
          'az' => 'Modeli və hissə nömrəsini yoxlayın',
          'fr' => 'Vérifier le modèle et la référence de la pièce',
          'ar' => 'التحقق من الطراز ورقم القطعة',
        ),
        'body' => 
        array (
          'ru' => 'Подбирайте салазки по размеру накопителя, поколению салазок и отсеку корпуса. Внешне похожие SFF/LFF или Smart/Basic Carriers не взаимозаменяемы. Фотографии текущей этикетки, защёлки и передней части помогают определить точную замену.',
          'az' => 'Disk çərçivələrini disk ölçüsünə, çərçivə nəslinə və şassi yuvasına uyğunlaşdırın. Oxşar görünən SFF/LFF və ya Smart/Basic Carriers qarşılıqlı əvəz edilmir. Mövcud etiketin, kilidin və ön hissənin şəkilləri dəqiq əvəzləyicini müəyyənləşdirməyə kömək edir.',
          'fr' => 'Associez les berceaux à la taille du disque, à la génération du berceau et à la baie du châssis. Des SFF/LFF ou Smart/Basic Carriers visuellement similaires ne sont pas interchangeables. Des photos de l’étiquette, du loquet et de l’avant actuels aident à identifier le remplacement exact.',
          'ar' => 'طابق حوامل الأقراص مع حجم القرص وجيل الحامل وفتحة الهيكل. لا يمكن التبديل بين منتجات SFF/LFF أو Smart/Basic Carriers المتشابهة في الشكل. تساعد صور الملصق والمزلاج والواجهة الحالية على تحديد البديل الدقيق.',
        ),
      ),
      1 => 
      array (
        'title' => 
        array (
          'ru' => 'Связанные компоненты и дальнейшие шаги',
          'az' => 'Əlaqəli hissələr və növbəti addımlar',
          'fr' => 'Composants associés et prochaines étapes',
          'ar' => 'المكونات ذات الصلة والخطوات التالية',
        ),
        'body' => 
        array (
          'ru' => 'Укажите в запросе текущую модель и номер детали, желаемое состояние, комплектные аксессуары и срок поставки. После установки проверьте состояние и обнаружение компонента в средствах управления и OS.',
          'az' => 'Sorğunuzda cari modeli və hissə nömrəsini, istənilən vəziyyəti, daxil olan aksesuarları və çatdırılma müddətini qeyd edin. Quraşdırmadan sonra idarəetmə vasitələrində və OS-də sağlamlığı və aşkarlanmanı yoxlayın.',
          'fr' => 'Indiquez dans votre demande le modèle et la référence actuels, l’état souhaité, les accessoires inclus et le délai de livraison. Après installation, vérifiez l’état de santé et la détection dans les outils de gestion et l’OS.',
          'ar' => 'اذكر في استفسارك الطراز ورقم القطعة الحاليين والحالة المطلوبة والملحقات المضمنة ومدة التسليم. وبعد التركيب تحقق من السلامة واكتشاف القطعة في أدوات الإدارة وOS.',
        ),
      ),
    ),
    'rail' => 
    array (
      0 => 
      array (
        'title' => 
        array (
          'ru' => 'Проверьте модель и номер детали',
          'az' => 'Modeli və hissə nömrəsini yoxlayın',
          'fr' => 'Vérifier le modèle et la référence de la pièce',
          'ar' => 'التحقق من الطراز ورقم القطعة',
        ),
        'body' => 
        array (
          'ru' => 'Подбирайте направляющие и кабельные рычаги по корпусу, глубине стойки, стойкам крепления и типам отверстий. Одинаковой высоты в U недостаточно. При запросе предложения уточните кронштейны, защёлки, инструменты монтажа и комплект целиком.',
          'az' => 'Relsləri və kabel qollarını şassiyə, rack dərinliyinə, dayaqlara və dəlik növlərinə uyğunlaşdırın. U hündürlüyünün eyni olması kifayət deyil. Qiymət təklifi istəyərkən kronşteynləri, kilidləri, quraşdırma alətlərini və tam dəsti təsdiqləyin.',
          'fr' => 'Adaptez les rails et les bras de câbles au châssis, à la profondeur de la baie, aux montants et aux types de trous. Une hauteur en U identique ne suffit pas. Lors d’une demande de devis, confirmez les supports, loquets, outils de montage et la composition complète du kit.',
          'ar' => 'طابق القضبان وأذرع الكابلات مع الهيكل وعمق الحامل وقوائم التثبيت وأنواع الثقوب. لا يكفي تطابق الارتفاع بوحدة U. عند طلب عرض سعر، تحقق من الحوامل والمزالج وأدوات التركيب ومحتويات المجموعة الكاملة.',
        ),
      ),
      1 => 
      array (
        'title' => 
        array (
          'ru' => 'Связанные компоненты и дальнейшие шаги',
          'az' => 'Əlaqəli hissələr və növbəti addımlar',
          'fr' => 'Composants associés et prochaines étapes',
          'ar' => 'المكونات ذات الصلة والخطوات التالية',
        ),
        'body' => 
        array (
          'ru' => 'Укажите в запросе текущую модель и номер детали, желаемое состояние, комплектные аксессуары и срок поставки. После установки проверьте состояние и обнаружение компонента в средствах управления и OS.',
          'az' => 'Sorğunuzda cari modeli və hissə nömrəsini, istənilən vəziyyəti, daxil olan aksesuarları və çatdırılma müddətini qeyd edin. Quraşdırmadan sonra idarəetmə vasitələrində və OS-də sağlamlığı və aşkarlanmanı yoxlayın.',
          'fr' => 'Indiquez dans votre demande le modèle et la référence actuels, l’état souhaité, les accessoires inclus et le délai de livraison. Après installation, vérifiez l’état de santé et la détection dans les outils de gestion et l’OS.',
          'ar' => 'اذكر في استفسارك الطراز ورقم القطعة الحاليين والحالة المطلوبة والملحقات المضمنة ومدة التسليم. وبعد التركيب تحقق من السلامة واكتشاف القطعة في أدوات الإدارة وOS.',
        ),
      ),
    ),
    'riser' => 
    array (
      0 => 
      array (
        'title' => 
        array (
          'ru' => 'Проверьте модель и номер детали',
          'az' => 'Modeli və hissə nömrəsini yoxlayın',
          'fr' => 'Vérifier le modèle et la référence de la pièce',
          'ar' => 'التحقق من الطراز ورقم القطعة',
        ),
        'body' => 
        array (
          'ru' => 'Сопоставьте номер детали райзера с системной платой и расположением слотов. Проверьте линии PCIe, высоту платы и зависимость от второго CPU. Похожий разъём или поколение не гарантируют работу.',
          'az' => 'Riser kartının hissə nömrəsini ana plata və yuvaların düzülüşü ilə uyğunlaşdırın. PCIe xətlərini, kartın hündürlüyünü və ikinci CPU-dan asılılığı yoxlayın. Oxşar konnektor və ya nəsil işləməyə zəmanət vermir.',
          'fr' => 'Vérifiez que la référence du riser correspond à la carte mère et à la disposition des emplacements. Contrôlez les lignes PCIe, la hauteur de carte et les dépendances à un second CPU. Un connecteur ou une génération similaire ne garantit pas le fonctionnement.',
          'ar' => 'طابق رقم قطعة بطاقة التوسعة مع اللوحة الأم وتوزيع الفتحات. تحقق من مسارات PCIe وارتفاع البطاقة واعتمادها على وحدة CPU ثانية. لا يضمن تشابه الموصل أو الجيل التشغيل.',
        ),
      ),
      1 => 
      array (
        'title' => 
        array (
          'ru' => 'Связанные компоненты и дальнейшие шаги',
          'az' => 'Əlaqəli hissələr və növbəti addımlar',
          'fr' => 'Composants associés et prochaines étapes',
          'ar' => 'المكونات ذات الصلة والخطوات التالية',
        ),
        'body' => 
        array (
          'ru' => 'Укажите в запросе текущую модель и номер детали, желаемое состояние, комплектные аксессуары и срок поставки. После установки проверьте состояние и обнаружение компонента в средствах управления и OS.',
          'az' => 'Sorğunuzda cari modeli və hissə nömrəsini, istənilən vəziyyəti, daxil olan aksesuarları və çatdırılma müddətini qeyd edin. Quraşdırmadan sonra idarəetmə vasitələrində və OS-də sağlamlığı və aşkarlanmanı yoxlayın.',
          'fr' => 'Indiquez dans votre demande le modèle et la référence actuels, l’état souhaité, les accessoires inclus et le délai de livraison. Après installation, vérifiez l’état de santé et la détection dans les outils de gestion et l’OS.',
          'ar' => 'اذكر في استفسارك الطراز ورقم القطعة الحاليين والحالة المطلوبة والملحقات المضمنة ومدة التسليم. وبعد التركيب تحقق من السلامة واكتشاف القطعة في أدوات الإدارة وOS.',
        ),
      ),
    ),
    'battery' => 
    array (
      0 => 
      array (
        'title' => 
        array (
          'ru' => 'Проверьте модель и номер детали',
          'az' => 'Modeli və hissə nömrəsini yoxlayın',
          'fr' => 'Vérifier le modèle et la référence de la pièce',
          'ar' => 'التحقق من الطراز ورقم القطعة',
        ),
        'body' => 
        array (
          'ru' => 'Подбирайте батареи и конденсаторы защиты кэша для контроллера и поддерживаемого номера детали. Проверьте состояние, кабели и статус в системе управления. Принудительное включение кэша записи при неисправной батарее не заменяет ремонт.',
          'az' => 'Keşi qoruyan batareya və kondensatorları kontrollerə və dəstəklənən hissə nömrəsinə uyğunlaşdırın. Sağlamlığı, kabelləri və idarəetmə statusunu yoxlayın. Nasaz batareya ilə yazma keşini məcburi aktivləşdirmək təmiri əvəz etmir.',
          'fr' => 'Associez les batteries/condensateurs de protection du cache au contrôleur et à la référence prise en charge. Vérifiez leur état, le câblage et le statut de gestion. Forcer le cache d’écriture avec une batterie défaillante ne remplace pas une réparation.',
          'ar' => 'طابق بطاريات أو مكثفات حماية الذاكرة المؤقتة مع المتحكم ورقم القطعة المدعوم. تحقق من السلامة والكابلات وحالة الإدارة. ولا يغني فرض تشغيل ذاكرة الكتابة المؤقتة مع بطارية تالفة عن الإصلاح.',
        ),
      ),
      1 => 
      array (
        'title' => 
        array (
          'ru' => 'Связанные компоненты и дальнейшие шаги',
          'az' => 'Əlaqəli hissələr və növbəti addımlar',
          'fr' => 'Composants associés et prochaines étapes',
          'ar' => 'المكونات ذات الصلة والخطوات التالية',
        ),
        'body' => 
        array (
          'ru' => 'Укажите в запросе текущую модель и номер детали, желаемое состояние, комплектные аксессуары и срок поставки. После установки проверьте состояние и обнаружение компонента в средствах управления и OS.',
          'az' => 'Sorğunuzda cari modeli və hissə nömrəsini, istənilən vəziyyəti, daxil olan aksesuarları və çatdırılma müddətini qeyd edin. Quraşdırmadan sonra idarəetmə vasitələrində və OS-də sağlamlığı və aşkarlanmanı yoxlayın.',
          'fr' => 'Indiquez dans votre demande le modèle et la référence actuels, l’état souhaité, les accessoires inclus et le délai de livraison. Après installation, vérifiez l’état de santé et la détection dans les outils de gestion et l’OS.',
          'ar' => 'اذكر في استفسارك الطراز ورقم القطعة الحاليين والحالة المطلوبة والملحقات المضمنة ومدة التسليم. وبعد التركيب تحقق من السلامة واكتشاف القطعة في أدوات الإدارة وOS.',
        ),
      ),
    ),
    'sfp' => 
    array (
      0 => 
      array (
        'title' => 
        array (
          'ru' => 'Проверьте модель и номер детали',
          'az' => 'Modeli və hissə nömrəsini yoxlayın',
          'fr' => 'Vérifier le modèle et la référence de la pièce',
          'ar' => 'التحقق من الطراز ورقم القطعة',
        ),
        'body' => 
        array (
          'ru' => 'Выбирайте оптические модули по скорости, форм-фактору SFP, длине волны, типу волокна, расстоянию и поддержке на обоих концах. Количество портов или внешний вид разъёма сами по себе не подтверждают совместимость.',
          'az' => 'Optik modulları sürətə, SFP formasına, dalğa uzunluğuna, optik lif növünə, məsafəyə və hər iki ucun dəstəyinə görə seçin. Təkcə port sayı və ya konnektorun görünüşü uyğunluğu təsdiqləmir.',
          'fr' => 'Choisissez les modules optiques selon le débit, le format SFP, la longueur d’onde, le type de fibre, la distance et la prise en charge aux deux extrémités. Le nombre de ports ou l’apparence du connecteur ne suffisent pas à établir la compatibilité.',
          'ar' => 'اختر الوحدات الضوئية وفق السرعة وشكل SFP والطول الموجي ونوع الألياف والمسافة والدعم في كلا الطرفين. لا يثبت عدد المنافذ أو مظهر الموصل وحده التوافق.',
        ),
      ),
      1 => 
      array (
        'title' => 
        array (
          'ru' => 'Связанные компоненты и дальнейшие шаги',
          'az' => 'Əlaqəli hissələr və növbəti addımlar',
          'fr' => 'Composants associés et prochaines étapes',
          'ar' => 'المكونات ذات الصلة والخطوات التالية',
        ),
        'body' => 
        array (
          'ru' => 'Укажите в запросе текущую модель и номер детали, желаемое состояние, комплектные аксессуары и срок поставки. После установки проверьте состояние и обнаружение компонента в средствах управления и OS.',
          'az' => 'Sorğunuzda cari modeli və hissə nömrəsini, istənilən vəziyyəti, daxil olan aksesuarları və çatdırılma müddətini qeyd edin. Quraşdırmadan sonra idarəetmə vasitələrində və OS-də sağlamlığı və aşkarlanmanı yoxlayın.',
          'fr' => 'Indiquez dans votre demande le modèle et la référence actuels, l’état souhaité, les accessoires inclus et le délai de livraison. Après installation, vérifiez l’état de santé et la détection dans les outils de gestion et l’OS.',
          'ar' => 'اذكر في استفسارك الطراز ورقم القطعة الحاليين والحالة المطلوبة والملحقات المضمنة ومدة التسليم. وبعد التركيب تحقق من السلامة واكتشاف القطعة في أدوات الإدارة وOS.',
        ),
      ),
    ),
    'licence' => 
    array (
      0 => 
      array (
        'title' => 
        array (
          'ru' => 'Проверьте модель и номер детали',
          'az' => 'Modeli və hissə nömrəsini yoxlayın',
          'fr' => 'Vérifier le modèle et la référence de la pièce',
          'ar' => 'التحقق من الطراز ورقم القطعة',
        ),
        'body' => 
        array (
          'ru' => 'Укажите редакцию лицензии, целевое устройство, условия активации, переноса и продления. Возможности удалённой консоли и управления зависят от уровня лицензии и прошивки.',
          'az' => 'Lisenziya buraxılışını, hədəf cihazı, aktivləşdirmə, köçürmə və yeniləmə şərtlərini göstərin. Uzaq konsol və idarəetmə funksiyaları lisenziya səviyyəsindən və mikroproqramdan asılıdır.',
          'fr' => 'Précisez l’édition de la licence, l’appareil cible, ainsi que les conditions d’activation, de transfert et de renouvellement. Les fonctions de console distante et de gestion dépendent du niveau de licence et du micrologiciel.',
          'ar' => 'حدد إصدار الترخيص والجهاز المستهدف وشروط التفعيل والنقل والتجديد. تعتمد ميزات وحدة التحكم عن بُعد والإدارة على مستوى الترخيص والبرنامج الثابت.',
        ),
      ),
      1 => 
      array (
        'title' => 
        array (
          'ru' => 'Связанные компоненты и дальнейшие шаги',
          'az' => 'Əlaqəli hissələr və növbəti addımlar',
          'fr' => 'Composants associés et prochaines étapes',
          'ar' => 'المكونات ذات الصلة والخطوات التالية',
        ),
        'body' => 
        array (
          'ru' => 'Укажите в запросе текущую модель и номер детали, желаемое состояние, комплектные аксессуары и срок поставки. После установки проверьте состояние и обнаружение компонента в средствах управления и OS.',
          'az' => 'Sorğunuzda cari modeli və hissə nömrəsini, istənilən vəziyyəti, daxil olan aksesuarları və çatdırılma müddətini qeyd edin. Quraşdırmadan sonra idarəetmə vasitələrində və OS-də sağlamlığı və aşkarlanmanı yoxlayın.',
          'fr' => 'Indiquez dans votre demande le modèle et la référence actuels, l’état souhaité, les accessoires inclus et le délai de livraison. Après installation, vérifiez l’état de santé et la détection dans les outils de gestion et l’OS.',
          'ar' => 'اذكر في استفسارك الطراز ورقم القطعة الحاليين والحالة المطلوبة والملحقات المضمنة ومدة التسليم. وبعد التركيب تحقق من السلامة واكتشاف القطعة في أدوات الإدارة وOS.',
        ),
      ),
    ),
    'accessory' => 
    array (
      0 => 
      array (
        'title' => 
        array (
          'ru' => 'Проверьте модель и номер детали',
          'az' => 'Modeli və hissə nömrəsini yoxlayın',
          'fr' => 'Vérifier le modèle et la référence de la pièce',
          'ar' => 'التحقق من الطراز ورقم القطعة',
        ),
        'body' => 
        array (
          'ru' => 'Сопоставьте номер детали аксессуара с точным корпусом и фотографией точки установки. Кабели, кронштейны, защёлки и винты могут поставляться отдельно. Укажите состав комплекта в запросе предложения.',
          'az' => 'Aksesuarın hissə nömrəsini dəqiq şassi və quraşdırma nöqtəsinin şəkli ilə uyğunlaşdırın. Kabellər, kronşteynlər, kilidlər və vintlər ayrıca ola bilər. Qiymət təklifində paketin tərkibini göstərin.',
          'fr' => 'Vérifiez que la référence de l’accessoire correspond au châssis exact, à l’aide d’une photo de son point d’installation. Les câbles, supports, loquets et vis peuvent être séparés. Précisez le contenu du lot dans le devis.',
          'ar' => 'طابق رقم قطعة الملحق مع الهيكل المحدد باستخدام صورة لموضع تركيبه. قد تكون الكابلات والحوامل والمزالج والبراغي منفصلة. حدد محتويات المجموعة في عرض السعر.',
        ),
      ),
      1 => 
      array (
        'title' => 
        array (
          'ru' => 'Связанные компоненты и дальнейшие шаги',
          'az' => 'Əlaqəli hissələr və növbəti addımlar',
          'fr' => 'Composants associés et prochaines étapes',
          'ar' => 'المكونات ذات الصلة والخطوات التالية',
        ),
        'body' => 
        array (
          'ru' => 'Укажите в запросе текущую модель и номер детали, желаемое состояние, комплектные аксессуары и срок поставки. После установки проверьте состояние и обнаружение компонента в средствах управления и OS.',
          'az' => 'Sorğunuzda cari modeli və hissə nömrəsini, istənilən vəziyyəti, daxil olan aksesuarları və çatdırılma müddətini qeyd edin. Quraşdırmadan sonra idarəetmə vasitələrində və OS-də sağlamlığı və aşkarlanmanı yoxlayın.',
          'fr' => 'Indiquez dans votre demande le modèle et la référence actuels, l’état souhaité, les accessoires inclus et le délai de livraison. Après installation, vérifiez l’état de santé et la détection dans les outils de gestion et l’OS.',
          'ar' => 'اذكر في استفسارك الطراز ورقم القطعة الحاليين والحالة المطلوبة والملحقات المضمنة ومدة التسليم. وبعد التركيب تحقق من السلامة واكتشاف القطعة في أدوات الإدارة وOS.',
        ),
      ),
    ),
    'cable' => 
    array (
      0 => 
      array (
        'title' => 
        array (
          'ru' => 'Проверьте модель и номер детали',
          'az' => 'Modeli və hissə nömrəsini yoxlayın',
          'fr' => 'Vérifier le modèle et la référence de la pièce',
          'ar' => 'التحقق من الطراز ورقم القطعة',
        ),
        'body' => 
        array (
          'ru' => 'Проверьте длину кабеля, оба разъёма, направление подключения и стандарт интерфейса. У похожих кабелей может быть разная распиновка. Для внутренней проводки сервера используйте номер детали, рекомендованный производителем.',
          'az' => 'Kabelin uzunluğunu, hər iki konnektoru, qoşulma istiqamətini və interfeys standartını yoxlayın. Oxşar kabellərin pin düzülüşü fərqli ola bilər. Daxili server naqilləri üçün istehsalçının tövsiyə etdiyi hissə nömrəsindən istifadə edin.',
          'fr' => 'Vérifiez la longueur du câble, les deux connecteurs, le sens de connexion et la norme d’interface. Des câbles similaires peuvent avoir des brochages différents. Pour le câblage interne du serveur, utilisez la référence recommandée par le fabricant.',
          'ar' => 'تحقق من طول الكابل والموصلين واتجاه الاتصال ومعيار الواجهة. قد تختلف توزيعات أطراف التوصيل في الكابلات المتشابهة. ولتوصيلات الخادم الداخلية، استخدم رقم القطعة الذي توصي به الشركة المصنّعة.',
        ),
      ),
      1 => 
      array (
        'title' => 
        array (
          'ru' => 'Связанные компоненты и дальнейшие шаги',
          'az' => 'Əlaqəli hissələr və növbəti addımlar',
          'fr' => 'Composants associés et prochaines étapes',
          'ar' => 'المكونات ذات الصلة والخطوات التالية',
        ),
        'body' => 
        array (
          'ru' => 'Укажите в запросе текущую модель и номер детали, желаемое состояние, комплектные аксессуары и срок поставки. После установки проверьте состояние и обнаружение компонента в средствах управления и OS.',
          'az' => 'Sorğunuzda cari modeli və hissə nömrəsini, istənilən vəziyyəti, daxil olan aksesuarları və çatdırılma müddətini qeyd edin. Quraşdırmadan sonra idarəetmə vasitələrində və OS-də sağlamlığı və aşkarlanmanı yoxlayın.',
          'fr' => 'Indiquez dans votre demande le modèle et la référence actuels, l’état souhaité, les accessoires inclus et le délai de livraison. Après installation, vérifiez l’état de santé et la détection dans les outils de gestion et l’OS.',
          'ar' => 'اذكر في استفسارك الطراز ورقم القطعة الحاليين والحالة المطلوبة والملحقات المضمنة ومدة التسليم. وبعد التركيب تحقق من السلامة واكتشاف القطعة في أدوات الإدارة وOS.',
        ),
      ),
    ),
    'other' => 
    array (
      0 => 
      array (
        'title' => 
        array (
          'ru' => 'Проверьте модель и номер детали',
          'az' => 'Modeli və hissə nömrəsini yoxlayın',
          'fr' => 'Vérifier le modèle et la référence de la pièce',
          'ar' => 'التحقق من الطراز ورقم القطعة',
        ),
        'body' => 
        array (
          'ru' => 'Сопоставьте номер детали аксессуара с точным корпусом и фотографией точки установки. Кабели, кронштейны, защёлки и винты могут поставляться отдельно. Укажите состав комплекта в запросе предложения.',
          'az' => 'Aksesuarın hissə nömrəsini dəqiq şassi və quraşdırma nöqtəsinin şəkli ilə uyğunlaşdırın. Kabellər, kronşteynlər, kilidlər və vintlər ayrıca ola bilər. Qiymət təklifində paketin tərkibini göstərin.',
          'fr' => 'Vérifiez que la référence de l’accessoire correspond au châssis exact, à l’aide d’une photo de son point d’installation. Les câbles, supports, loquets et vis peuvent être séparés. Précisez le contenu du lot dans le devis.',
          'ar' => 'طابق رقم قطعة الملحق مع الهيكل المحدد باستخدام صورة لموضع تركيبه. قد تكون الكابلات والحوامل والمزالج والبراغي منفصلة. حدد محتويات المجموعة في عرض السعر.',
        ),
      ),
      1 => 
      array (
        'title' => 
        array (
          'ru' => 'Связанные компоненты и дальнейшие шаги',
          'az' => 'Əlaqəli hissələr və növbəti addımlar',
          'fr' => 'Composants associés et prochaines étapes',
          'ar' => 'المكونات ذات الصلة والخطوات التالية',
        ),
        'body' => 
        array (
          'ru' => 'Укажите в запросе текущую модель и номер детали, желаемое состояние, комплектные аксессуары и срок поставки. После установки проверьте состояние и обнаружение компонента в средствах управления и OS.',
          'az' => 'Sorğunuzda cari modeli və hissə nömrəsini, istənilən vəziyyəti, daxil olan aksesuarları və çatdırılma müddətini qeyd edin. Quraşdırmadan sonra idarəetmə vasitələrində və OS-də sağlamlığı və aşkarlanmanı yoxlayın.',
          'fr' => 'Indiquez dans votre demande le modèle et la référence actuels, l’état souhaité, les accessoires inclus et le délai de livraison. Après installation, vérifiez l’état de santé et la détection dans les outils de gestion et l’OS.',
          'ar' => 'اذكر في استفسارك الطراز ورقم القطعة الحاليين والحالة المطلوبة والملحقات المضمنة ومدة التسليم. وبعد التركيب تحقق من السلامة واكتشاف القطعة في أدوات الإدارة وOS.',
        ),
      ),
    ),
    'chassis' => 
    array (
      0 => 
      array (
        'title' => 
        array (
          'ru' => 'Выбирайте платформу под рабочую нагрузку',
          'az' => 'Platformanı iş yükünə görə seçin',
          'fr' => 'Choisir la plateforme en fonction de la charge de travail',
          'ar' => 'اختر المنصة وفق عبء العمل',
        ),
        'body' => 
        array (
          'ru' => 'При виртуализации начните с количества VM, объёма RAM, роста и потребностей в хранении. Для баз данных и бизнес-приложений также важны задержка дисков, поведение приложений и лицензирование. Одна и та же платформа с разными CPU и накопителями может существенно различаться по производительности и стоимости.',
          'az' => 'Virtuallaşdırma üçün VM sayı, RAM, artım və saxlama ehtiyaclarından başlayın. Verilənlər bazaları və biznes proqramları həmçinin disk gecikməsindən, tətbiqin davranışından və lisenziyalaşdırmadan asılıdır. Eyni platforma fərqli CPU və disklərlə çox fərqli performans və xərc göstərə bilər.',
          'fr' => 'Pour la virtualisation, partez du nombre de VM, de la RAM, de la croissance et des besoins de stockage. Les bases de données et logiciels de gestion dépendent aussi de la latence des disques, du comportement applicatif et des licences. Une même plateforme avec des CPU et disques différents peut présenter des performances et des coûts très différents.',
          'ar' => 'للمحاكاة الافتراضية، ابدأ بعدد آلات VM وذاكرة RAM والنمو ومتطلبات التخزين. وتعتمد قواعد البيانات وبرامج الأعمال أيضاً على زمن وصول الأقراص وسلوك التطبيقات والتراخيص. وقد تختلف تكلفة وأداء المنصة نفسها كثيراً باختلاف وحدات CPU والأقراص.',
        ),
      ),
      1 => 
      array (
        'title' => 
        array (
          'ru' => 'Корпус, расширение и установка',
          'az' => 'Şassi, genişləndirmə və quraşdırma',
          'fr' => 'Châssis, extension et installation',
          'ar' => 'الهيكل والتوسعة والتركيب',
        ),
        'body' => 
        array (
          'ru' => 'До заказа выберите отсеки SFF/LFF и объединительную плату. Стойковые, башенные и блейд-платформы предъявляют разные требования к установке. Проверьте глубину стойки, направляющие, электропитание, воздушный поток и шум на месте установки. Блейд-серверам также необходимы совместимый корпус и общая инфраструктура.',
          'az' => 'Sifarişdən əvvəl SFF/LFF yuvalarını və arxa bağlantı lövhəsini seçin. Rack, tower və blade platformalarının quraşdırma ehtiyacları fərqlidir. Quraşdırma yerində rack dərinliyini, relsləri, enerji təchizatını, hava axınını və səs-küyü yoxlayın. Blade serverlərə uyğun şassi və ortaq infrastruktur da lazımdır.',
          'fr' => 'Choisissez les baies SFF/LFF et le fond de panier avant de commander. Les plateformes en rack, en tour ou en lame ont des exigences d’installation différentes. Vérifiez la profondeur de la baie, les rails, l’alimentation, la circulation d’air et le bruit sur le site d’installation. Les serveurs lames nécessitent aussi un châssis compatible et une infrastructure partagée.',
          'ar' => 'اختر فتحات SFF/LFF واللوحة الخلفية قبل الطلب. تختلف احتياجات التركيب بين منصات الرفوف والأبراج والخوادم النصلية. تحقق من عمق الحامل والقضبان والطاقة وتدفق الهواء والضجيج في موقع التركيب. كما تحتاج الخوادم النصلية إلى هيكل متوافق وبنية تحتية مشتركة.',
        ),
      ),
      2 => 
      array (
        'title' => 
        array (
          'ru' => 'Что должно содержать точное предложение',
          'az' => 'Dəqiq qiymət təklifində nə olmalıdır',
          'fr' => 'Ce que doit contenir un devis précis',
          'ar' => 'ما الذي ينبغي أن يتضمنه عرض السعر الدقيق',
        ),
        'body' => 
        array (
          'ru' => 'Укажите точную модель, CPU, тип и объём RAM, накопители и салазки, RAID, NIC, PSU и лицензии управления. Уточните состояние, проверку работоспособности, комплектные аксессуары, условия гарантии и срок поставки именно этой конфигурации.',
          'az' => 'Dəqiq modeli, CPU-ları, RAM növü və tutumunu, diskləri və çərçivələrini, RAID, NIC, PSU və idarəetmə lisenziyalarını sadalayın. Məhz bu konfiqurasiya üçün vəziyyəti, sağlamlıq sınağını, daxil olan aksesuarları, zəmanət şərtlərini və çatdırılma vaxtını göstərin.',
          'fr' => 'Indiquez le modèle exact, les CPU, le type et la capacité de RAM, les disques et berceaux, le RAID, les NIC, les PSU et les licences de gestion. Précisez l’état, les tests de fonctionnement, les accessoires inclus, les conditions de garantie et le délai de livraison pour cette configuration précise.',
          'ar' => 'اذكر الطراز الدقيق ووحدات CPU ونوع ذاكرة RAM وسعتها والأقراص وحواملها وRAID وبطاقات NIC ووحدات PSU وتراخيص الإدارة. وحدد الحالة واختبارات السلامة التشغيلية والملحقات المضمنة وشروط الضمان ومدة التسليم لهذا التكوين تحديداً.',
        ),
      ),
    ),
    'storage' => 
    array (
      0 => 
      array (
        'title' => 
        array (
          'ru' => 'SAN или NAS?',
          'az' => 'SAN, yoxsa NAS?',
          'fr' => 'SAN ou NAS ?',
          'ar' => 'SAN أم NAS؟',
        ),
        'body' => 
        array (
          'ru' => 'NAS часто является простым исходным вариантом для обмена файлами и резервного копирования; SAN предоставляет хостам блочное хранилище. Сначала проверьте поддержку протоколов и гипервизора.',
          'az' => 'NAS çox vaxt fayl paylaşımı və ehtiyat nüsxələmə üçün sadə başlanğıcdır; SAN hostlara blok yaddaşı təqdim edir. Əvvəlcə protokol və hipervizor dəstəyini yoxlayın.',
          'fr' => 'Le NAS est souvent un point de départ simple pour le partage de fichiers et la sauvegarde ; le SAN fournit un stockage par blocs aux hôtes. Vérifiez d’abord les protocoles et la compatibilité de l’hyperviseur.',
          'ar' => 'غالباً ما يكون NAS نقطة بداية بسيطة لمشاركة الملفات والنسخ الاحتياطي؛ ويوفر SAN تخزيناً كتلياً للمضيفين. تحقق أولاً من دعم البروتوكول وبرنامج المحاكاة الافتراضية.',
        ),
      ),
      1 => 
      array (
        'title' => 
        array (
          'ru' => 'Сырая и полезная ёмкость',
          'az' => 'Xam və istifadə edilə bilən tutum',
          'fr' => 'Capacité brute et capacité utile',
          'ar' => 'السعة الخام مقابل السعة القابلة للاستخدام',
        ),
        'body' => 
        array (
          'ru' => 'Полезная ёмкость зависит от RAID, диска наименьшей ёмкости, резервов, файловой системы и снимков. Оцените ёмкость до покупки и предусмотрите независимое резервное копирование.',
          'az' => 'İstifadə edilə bilən sahə RAID, ən kiçik disk, ehtiyat sahə, fayl sistemi və anlıq görüntülərdən asılıdır. Alışdan əvvəl tutumu hesablayın və müstəqil ehtiyat nüsxələmə planlaşdırın.',
          'fr' => 'L’espace utile dépend du RAID, du plus petit disque, des réserves, du système de fichiers et des instantanés. Estimez la capacité avant l’achat et prévoyez une sauvegarde indépendante.',
          'ar' => 'تعتمد المساحة القابلة للاستخدام على RAID وأصغر قرص والمساحات المحجوزة ونظام الملفات واللقطات. قدّر السعة قبل الشراء وخطّط لنسخ احتياطي مستقل.',
        ),
      ),
    ),
    'rack' => 
    array (
      0 => 
      array (
        'title' => 
        array (
          'ru' => 'Глубина, ширина и пространство для обслуживания',
          'az' => 'Dərinlik, en və xidmət sahəsi',
          'fr' => 'Profondeur, largeur et espace de maintenance',
          'ar' => 'العمق والعرض ومساحة الصيانة',
        ),
        'body' => 
        array (
          'ru' => 'Сопоставьте полезную монтажную глубину, длину направляющих и зазор для кабелей сзади с реальным шасси. Внешняя глубина не равна полезной глубине для оборудования.',
          'az' => 'İstifadə edilə bilən montaj dərinliyini, rels uzunluğunu və arxa kabel boşluğunu faktiki şassi ilə müqayisə edin. Xarici dərinlik avadanlıq üçün yararlı dərinlik deyil.',
          'fr' => 'Vérifiez la profondeur utile de montage, la longueur des rails et le dégagement des câbles à l’arrière avec le châssis réel. La profondeur extérieure n’est pas la profondeur utile pour le matériel.',
          'ar' => 'طابق عمق التركيب القابل للاستخدام وطول القضبان ومساحة الكابلات الخلفية مع الهيكل الفعلي. العمق الخارجي ليس عمق المعدات القابل للاستخدام.',
        ),
      ),
      1 => 
      array (
        'title' => 
        array (
          'ru' => 'Компоновка и расширение',
          'az' => 'Yerləşdirmə və genişlənmə',
          'fr' => 'Implantation et extension',
          'ar' => 'التوزيع والتوسع',
        ),
        'body' => 
        array (
          'ru' => 'Выделите место для UPS, коммутаторов, серверов, кабельных панелей и расширения. Монтажник должен подтвердить допустимый вес, доступ для доставки и воздушный поток.',
          'az' => 'UPS, kommutatorlar, serverlər, kabel panelləri və genişlənmə üçün yer ayırın. Quraşdırıcı çəki, çatdırılma yolu və hava axınını təsdiqləməlidir.',
          'fr' => 'Prévoyez de la place pour les UPS, commutateurs, serveurs, panneaux de câblage et extensions. Faites confirmer le poids, l’accès de livraison et la circulation d’air par l’installateur.',
          'ar' => 'خصص مساحة لـ UPS والمبدلات والخوادم ولوحات الكابلات والتوسع. اطلب من مسؤول التركيب تأكيد الوزن ومسار نقل المعدات وتدفق الهواء.',
        ),
      ),
    ),
    'ups' => 
    array (
      0 => 
      array (
        'title' => 
        array (
          'ru' => 'Мощность и время автономной работы',
          'az' => 'Güc və iş müddəti',
          'fr' => 'Puissance et autonomie',
          'ar' => 'القدرة ومدة التشغيل',
        ),
        'body' => 
        array (
          'ru' => 'Суммируйте измеренную нагрузку оборудования и учтите рост. Значения W и VA должны укладываться в номинал; используйте кривую автономной работы производителя для фактической нагрузки и конфигурации батарей.',
          'az' => 'Avadanlığın ölçülmüş yükünü toplayın və genişlənməni nəzərə alın. Həm W, həm də VA nominal həddə uyğun olmalıdır; faktiki yük və batareya konfiqurasiyası üçün istehsalçının iş müddəti əyrisindən istifadə edin.',
          'fr' => 'Additionnez les charges mesurées des équipements et prévoyez les extensions. Les W et VA doivent rester dans les valeurs nominales ; utilisez la courbe d’autonomie du fabricant pour la charge réelle et la configuration des batteries.',
          'ar' => 'اجمع الأحمال المقاسة للمعدات وراعِ التوسع. يجب أن يكون كل من W وVA ضمن القيم الاسمية؛ استخدم منحنى مدة التشغيل لدى المصنّع للحمل الفعلي وتكوين البطارية.',
        ),
      ),
      1 => 
      array (
        'title' => 
        array (
          'ru' => 'Подержанное оборудование и батареи',
          'az' => 'İkinci əl qurğular və batareyalar',
          'fr' => 'Équipements d’occasion et batteries',
          'ar' => 'الأجهزة المستعملة والبطاريات',
        ),
        'body' => 
        array (
          'ru' => 'Запросите возраст и состояние батарей, состояние оборудования, напряжение и разъёмы. Электромонтаж и проверка цепи требуют квалифицированного специалиста и соблюдения инструкций производителя.',
          'az' => 'Batareyanın yaşı və sağlamlığı, cihazın xidmət vəziyyəti, gərginlik və konnektorlar barədə məlumat istəyin. Elektrik quraşdırması və dövrənin yoxlanılması ixtisaslı mütəxəssis və istehsalçı təlimatları tələb edir.',
          'fr' => 'Demandez l’âge et l’état des batteries, l’état de service, la tension et les connecteurs. L’installation électrique et la validation du circuit nécessitent un professionnel qualifié et les instructions du fabricant.',
          'ar' => 'اطلب معرفة عمر البطارية وسلامتها وحالة المعدات والجهد والموصلات. يتطلب التركيب الكهربائي والتحقق من الدارة مختصاً مؤهلاً وتعليمات المصنّع.',
        ),
      ),
    ),
    'switch' => 
    array (
      0 => 
      array (
        'title' => 
        array (
          'ru' => 'Доступ и агрегация',
          'az' => 'Giriş və aqreqasiya',
          'fr' => 'Accès et agrégation',
          'ar' => 'الوصول والتجميع',
        ),
        'body' => 
        array (
          'ru' => 'Сети доступа требуют медных портов и подходящего бюджета PoE. Для агрегации серверов нужны соответствующие восходящие соединения и совместимые оптические модули или кабели DAC.',
          'az' => 'Giriş şəbəkələrinə mis portlar və uyğun PoE büdcəsi lazımdır. Server aqreqasiyası düzgün uplink bağlantıları və uyğun optik modullar və ya DAC kabelləri tələb edir.',
          'fr' => 'Les réseaux d’accès nécessitent des ports cuivre et un budget PoE adapté. L’agrégation de serveurs exige les bonnes liaisons montantes et des modules optiques ou câbles DAC compatibles.',
          'ar' => 'تحتاج شبكات الوصول إلى منافذ نحاسية وميزانية PoE مناسبة. ويتطلب تجميع الخوادم الوصلات الصاعدة المناسبة ووحدات ضوئية أو كابلات DAC متوافقة.',
        ),
      ),
      1 => 
      array (
        'title' => 
        array (
          'ru' => 'Стоимость владения и лицензии',
          'az' => 'Sahibolma xərcləri və lisenziyalar',
          'fr' => 'Coût de possession et licences',
          'ar' => 'تكلفة الملكية والتراخيص',
        ),
        'body' => 
        array (
          'ru' => 'Учитывайте стоимость кабелей, оптических модулей, поддержки и лицензий. Для подержанных коммутаторов запросите проверку прошивки, лицензий и состояния портов.',
          'az' => 'Kabel, optik modul, dəstək və lisenziya xərclərini nəzərə alın. İkinci əl kommutatorlar üçün mikroproqramın, lisenziyaların və portların vəziyyətinin yoxlanılmasını istəyin.',
          'fr' => 'Incluez les coûts des câbles, modules optiques, assistance et licences. Pour les commutateurs d’occasion, demandez la vérification du micrologiciel, des licences et de l’état des ports.',
          'ar' => 'احسب تكاليف الكابلات والوحدات الضوئية والدعم والتراخيص. بالنسبة إلى المبدلات المستعملة، اطلب التحقق من البرامج الثابتة والتراخيص وسلامة المنافذ.',
        ),
      ),
    ),
    'pdu' => 
    array (
      0 => 
      array (
        'title' => 
        array (
          'ru' => 'Мониторинг или простое распределение?',
          'az' => 'Monitorinq, yoxsa sadə paylama?',
          'fr' => 'Surveillance ou simple distribution ?',
          'ar' => 'مراقبة أم توزيع بسيط؟',
        ),
        'body' => 
        array (
          'ru' => 'Базовые модели распределяют питание, измерительные показывают нагрузку, а поддерживаемые коммутируемые модели управляют розетками. Точные возможности зависят от SKU.',
          'az' => 'Sadə modellər enerjini paylayır, ölçmə funksiyalı modellər yükü göstərir, dəstəklənən idarə olunan modellər çıxışlara nəzarət edir. Dəqiq imkanlar SKU-dan asılıdır.',
          'fr' => 'Les modèles basiques distribuent l’alimentation, les modèles avec mesure affichent la charge et les modèles commutés compatibles gèrent les prises. Les capacités exactes dépendent du SKU.',
          'ar' => 'توزّع الطرازات الأساسية الطاقة، وتوضح طرازات القياس الحمل، وتدير الطرازات القابلة للتبديل والمدعومة المخارج. تعتمد الإمكانات الدقيقة على SKU.',
        ),
      ),
      1 => 
      array (
        'title' => 
        array (
          'ru' => 'Выбор входа и розеток',
          'az' => 'Giriş və çıxışların seçimi',
          'fr' => 'Choix de l’entrée et des prises',
          'ar' => 'اختيار الدخل والمخارج',
        ),
        'body' => 
        array (
          'ru' => 'Сопоставьте напряжение, номинальный ток и тип разъёма с электропитанием площадки и оборудованием. Оценка ёмкости, резервирования и монтажа требует квалифицированного электротехнического специалиста и указаний производителя.',
          'az' => 'Gərginliyi, nominal cərəyanı və konnektor növünü obyektin elektrik təchizatı və avadanlıqla uyğunlaşdırın. Tutum, ehtiyatlama və quraşdırma ixtisaslı elektrik yoxlaması və istehsalçı rəhbərliyi tələb edir.',
          'fr' => 'Adaptez la tension, le courant nominal et le type de connecteur à l’alimentation du site et au matériel. Capacité, redondance et installation nécessitent un examen électrique qualifié et les recommandations du fabricant.',
          'ar' => 'طابق الجهد والتيار الاسمي ونوع الموصل مع إمداد الموقع والمعدات. تتطلب السعة والتكرار والتركيب مراجعة كهربائية مؤهلة وإرشادات المصنّع.',
        ),
      ),
    ),
  ),
  'kinds' => 
  array (
    'cooling' => 
    array (
      'ru' => 'Вентиляторы и охлаждение',
      'az' => 'Ventilyatorlar və soyutma',
      'fr' => 'Ventilateurs et refroidissement',
      'ar' => 'المراوح والتبريد',
    ),
    'motherboard' => 
    array (
      'ru' => 'Системные платы',
      'az' => 'Ana platalar',
      'fr' => 'Cartes mères',
      'ar' => 'اللوحات الأم',
    ),
    'caddy' => 
    array (
      'ru' => 'Салазки для накопителей',
      'az' => 'Disk çərçivələri',
      'fr' => 'Berceaux de disques',
      'ar' => 'حوامل الأقراص',
    ),
    'rail' => 
    array (
      'ru' => 'Направляющие для стоек',
      'az' => 'Rack relsləri',
      'fr' => 'Rails de baie',
      'ar' => 'قضبان حوامل الخوادم',
    ),
    'riser' => 
    array (
      'ru' => 'Райзер-карты',
      'az' => 'Riser kartları',
      'fr' => 'Cartes d’extension riser',
      'ar' => 'بطاقات توسيع الفتحات (riser)',
    ),
    'battery' => 
    array (
      'ru' => 'Батареи и кэш',
      'az' => 'Batareyalar və keş',
      'fr' => 'Batteries et cache',
      'ar' => 'البطاريات والذاكرة المؤقتة',
    ),
    'sfp' => 
    array (
      'ru' => 'Трансиверы',
      'az' => 'Ötürücü-qəbuledicilər',
      'fr' => 'Émetteurs-récepteurs',
      'ar' => 'وحدات الإرسال والاستقبال',
    ),
    'storage' => 
    array (
      'ru' => 'Системы хранения',
      'az' => 'Saxlama sistemləri',
      'fr' => 'Systèmes de stockage',
      'ar' => 'أنظمة التخزين',
    ),
    'licence' => 
    array (
      'ru' => 'Лицензии',
      'az' => 'Lisenziyalar',
      'fr' => 'Licences logicielles',
      'ar' => 'التراخيص',
    ),
    'accessory' => 
    array (
      'ru' => 'Аксессуары',
      'az' => 'Aksesuarlar',
      'fr' => 'Accessoires matériels',
      'ar' => 'الملحقات',
    ),
    'cable' => 
    array (
      'ru' => 'Кабели',
      'az' => 'Kabellər',
      'fr' => 'Câbles',
      'ar' => 'الكابلات',
    ),
  ),
));
