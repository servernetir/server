<?php

// Reviewed copy for the four non-HPE fallback pages. Technical identifiers
// are explicit invariants, never silently treated as translated prose.
$map = fn ($ru, $az, $fr, $ar) => compact('ru', 'az', 'fr', 'ar');
$copy = function ($name, $tag, $hero, $desc) {
    $result = [];
    foreach (['ru','az','fr','ar'] as $i => $locale) {
        $result[$locale] = ['name'=>$name[$i], 'tag'=>$tag[$i], 'hero_d'=>$hero[$i], 'desc'=>$desc[$i]];
    }
    return $result;
};

return [
    'labels' => [
        'Processor' => $map('Процессор','Prosessor','Processeur','المعالج'),
        'Memory (RAM)' => $map('Память (RAM)','Yaddaş (RAM)','Mémoire (RAM)','الذاكرة (RAM)'),
        'Storage' => $map('Хранилище','Məlumat anbarı','Stockage','التخزين'),
        'RAID controller' => $map('Контроллер RAID','RAID kontrolleri','Contrôleur RAID','متحكم RAID'),
        'Network' => $map('Сеть','Şəbəkə','Réseau','الشبكة'),
        'Power supply' => $map('Блок питания','Enerji təchizatı','Alimentation','مزود الطاقة'),
        'Form factor' => $map('Форм-фактор','Form-faktor','Format','الشكل الهيكلي'),
        'Out-of-band mgmt' => $map('Внеполосное управление','Ayrıca kanalla idarəetmə','Gestion hors bande','الإدارة خارج النطاق'),
        'Warranty' => $map('Гарантия','Zəmanət','Garantie','الضمان'),
    ],
    'models' => [
        'dell-poweredge-r740' => $copy(array_fill(0,4,'Dell PowerEdge R740'),
            ['2U в стойку · для GPU и виртуализации','2U rəf · GPU və virtuallaşdırma üçün','Rack 2U · idéal pour GPU et virtualisation','رف 2U · مناسب لوحدات GPU والمحاكاة الافتراضية'],
            ['Универсальная платформа Dell для виртуализации, VDI и ускорения GPU — до 3 GPU двойной ширины.','Virtuallaşdırma, VDI və GPU sürətləndirilməsi üçün çoxfunksiyalı Dell platforması — 3 ikienli GPU-dək.','Plateforme polyvalente Dell pour la virtualisation, le VDI et l’accélération GPU — jusqu’à 3 GPU double largeur.','منصة Dell متعددة الاستخدامات للمحاكاة الافتراضية وVDI وتسريع GPU — حتى 3 وحدات GPU مزدوجة العرض.'],
            ['R740 со сбалансированной архитектурой Dell и поддержкой GPU — популярный выбор для виртуализации и лёгких задач ИИ.','Balanslı Dell arxitekturası və GPU dəstəyi ilə R740 virtuallaşdırma və yüngül süni intellekt işləri üçün populyar seçimdir.','Avec son architecture Dell équilibrée et la prise en charge des GPU, le R740 est apprécié pour la virtualisation et les charges d’IA légères.','بفضل بنية Dell المتوازنة ودعم GPU، يُعد R740 خياراً شائعاً للمحاكاة الافتراضية وأحمال الذكاء الاصطناعي الخفيفة.']),
        'dell-poweredge-r640' => $copy(array_fill(0,4,'Dell PowerEdge R640'),
            ['1U в стойку · бюджетный восстановленный','1U rəf · sərfəli bərpa edilmiş','Rack 1U · reconditionné économique','رف 1U · مجدد اقتصادي'],
            ['Экономичный 1U с нашей гарантией — производительность поколения Scalable для ограниченного бюджета, проверен и готов.','Zəmanətimizlə sərfəli 1U — məhdud büdcələr üçün Scalable nəsli performansı, sınaqdan keçib və hazırdır.','Un 1U économique avec notre garantie — la performance de la génération Scalable pour les budgets serrés, testé et prêt.','خادم 1U اقتصادي بضماننا — أداء جيل Scalable للميزانيات المحدودة، مختبر وجاهز.'],
            ['Восстановленный R640 обеспечивает надёжность Dell по более доступной цене; каждый экземпляр полностью проверяется и получает гарантию перед поставкой.','Bərpa edilmiş R640 Dell etibarlılığını daha münasib qiymətə təqdim edir; hər cihaz çatdırılmadan əvvəl tam sınaqdan keçirilir və zəmanət verilir.','Le R640 reconditionné offre la fiabilité Dell à un prix plus abordable ; chaque unité est entièrement testée et garantie avant livraison.','يوفر R640 المجدد موثوقية Dell بسعر أنسب؛ تُختبر كل وحدة بالكامل وتُضمن قبل التسليم.']),
        'lenovo-thinksystem-sr650' => $copy(array_fill(0,4,'Lenovo ThinkSystem SR650'),
            ['2U в стойку · виртуализация','2U rəf · virtuallaşdırma','Rack 2U · virtualisation','رف 2U · محاكاة افتراضية'],
            ['Стоечный сервер Lenovo 2U для сравнения вариантов CPU, памяти и хранения. Проверьте конфигурацию и требования к питанию конкретного устройства.','CPU, yaddaş və saxlama seçimlərini müqayisə etmək üçün Lenovo 2U rəf serveri. Dəqiq cihazın konfiqurasiyasını və enerji tələblərini yoxlayın.','Serveur Lenovo rack 2U pour comparer les options de CPU, mémoire et stockage. Vérifiez la configuration et les besoins électriques de l’unité exacte.','خادم Lenovo بارتفاع 2U للرف، لمقارنة خيارات CPU والذاكرة والتخزين. تحقق من تكوين الوحدة المعنية ومتطلبات الطاقة.'],
            ['Благодаря передовой системе охлаждения Lenovo SR650 обеспечивает стабильную производительность и эффективность для виртуализации и аналитики.','Lenovo-nun təkmil istilik dizaynı ilə SR650 virtuallaşdırma və analitika üçün sabit performans və səmərəlilik təmin edir.','Grâce à la conception thermique avancée de Lenovo, le SR650 offre des performances stables et efficaces pour la virtualisation et l’analyse.','بفضل التصميم الحراري المتقدم من Lenovo، يقدم SR650 أداءً مستقراً وكفاءة للمحاكاة الافتراضية والتحليلات.']),
        'supermicro-superserver' => $copy(['Supermicro SuperServer (на заказ)','Supermicro SuperServer (xüsusi)','Supermicro SuperServer (sur mesure)','Supermicro SuperServer (مخصص)'],
            ['Полностью индивидуальная сборка','Tam fərdi konfiqurasiya','Configuration entièrement personnalisée','تكوين مخصص بالكامل'],
            ['Сервер под ваши точные потребности — от ёмкого хранилища до кластеров GPU. Выберите каждый компонент с нашим специалистом.','Dəqiq ehtiyaclarınıza uyğun yığılan server — böyük saxlama sistemlərindən GPU klasterlərinə qədər. Hər hissəni mütəxəssisimizlə seçin.','Un serveur conçu selon vos besoins précis — du stockage massif aux clusters GPU. Choisissez chaque composant avec notre spécialiste.','خادم يُبنى وفق احتياجاتك الدقيقة — من التخزين الضخم إلى مجموعات GPU. اختر كل مكوّن مع مختصنا.'],
            ['Если готовые конфигурации не подходят, Supermicro позволяет создавать полностью индивидуальные системы: от файловых серверов на несколько сотен TB до узлов обучения ИИ.','Hazır konfiqurasiyalar uyğun deyilsə, Supermicro tam fərdi sistemlər qurmağa imkan verir: bir neçə yüz TB-lıq fayl serverlərindən süni intellekt təlim qovşaqlarına qədər.','Lorsque les configurations standard ne conviennent pas, Supermicro permet des systèmes entièrement sur mesure : des serveurs de fichiers de plusieurs centaines de TB aux nœuds d’entraînement IA.','عندما لا تناسبك التكوينات الجاهزة، تتيح Supermicro بناء أنظمة مخصصة بالكامل؛ من خوادم ملفات بسعة مئات TB إلى عقد تدريب الذكاء الاصطناعي.']),
    ],
    'values' => [
        'Up to 2× Intel Xeon Scalable Gen 1/2' => $map('До 2× Intel Xeon Scalable поколения 1/2','2× Intel Xeon Scalable 1/2 nəsilədək','Jusqu’à 2× Intel Xeon Scalable génération 1/2','حتى 2× Intel Xeon Scalable الجيل 1/2'),
        'Up to 3 TB DDR4 (24 slots)' => $map('До 3 TB DDR4 (24 слота)','3 TB DDR4-dək (24 yuva)','Jusqu’à 3 TB DDR4 (24 emplacements)','حتى 3 TB DDR4 (24 فتحة)'),
        'Up to 16× SFF or 8× LFF + NVMe' => $map('До 16× SFF или 8× LFF + NVMe','16× SFF və ya 8× LFF + NVMe-dək','Jusqu’à 16× SFF ou 8× LFF + NVMe','حتى 16× SFF أو 8× LFF + NVMe'),
        'Dell PERC H730P/H740P' => $map(...array_fill(0,4,'Dell PERC H730P/H740P')),
        '1/10/25GbE selectable NICs' => $map('Сетевые карты 1/10/25GbE на выбор','Seçilə bilən 1/10/25GbE şəbəkə kartları','Cartes réseau 1/10/25GbE au choix','بطاقات شبكة 1/10/25GbE قابلة للاختيار'),
        'iDRAC 9 (full remote console)' => $map('iDRAC 9 (полная удалённая консоль)','iDRAC 9 (tam uzaq konsol)','iDRAC 9 (console distante complète)','iDRAC 9 (وحدة تحكم كاملة عن بعد)'),
        '12-month ServerNet warranty' => $map('12 месяцев гарантии ServerNet','12 aylıq ServerNet zəmanəti','Garantie ServerNet de 12 mois','ضمان ServerNet لمدة 12 شهراً'),
        'Up to 1.5 TB DDR4' => $map('До 1.5 TB DDR4','1.5 TB DDR4-dək','Jusqu’à 1.5 TB DDR4','حتى 1.5 TB DDR4'),
        'Up to 10× SFF + NVMe' => $map('До 10× SFF + NVMe','10× SFF + NVMe-dək','Jusqu’à 10× SFF + NVMe','حتى 10× SFF + NVMe'),
        'iDRAC 9' => $map(...array_fill(0,4,'iDRAC 9')),
        '1U rack · certified refurbished' => $map('1U в стойку · сертифицированное восстановление','1U rəf · sertifikatlı bərpa edilmiş','Rack 1U · reconditionné certifié','رف 1U · مجدد معتمد'),
        'Up to 24× SFF or 14× LFF + NVMe' => $map('До 24× SFF или 14× LFF + NVMe','24× SFF və ya 14× LFF + NVMe-dək','Jusqu’à 24× SFF ou 14× LFF + NVMe','حتى 24× SFF أو 14× LFF + NVMe'),
        'XClarity Controller (XCC)' => $map(...array_fill(0,4,'XClarity Controller (XCC)')),
        'Intel Xeon or AMD EPYC (single/dual)' => $map('Intel Xeon или AMD EPYC (один/два сокета)','Intel Xeon və ya AMD EPYC (tək/iki yuva)','Intel Xeon ou AMD EPYC (simple/double socket)','Intel Xeon أو AMD EPYC (مقبس واحد/مزدوج)'),
        'Up to 4 TB DDR4/DDR5' => $map('До 4 TB DDR4/DDR5','4 TB DDR4/DDR5-dək','Jusqu’à 4 TB DDR4/DDR5','حتى 4 TB DDR4/DDR5'),
        'Up to dozens of TB — SATA/SAS/NVMe' => $map('До десятков TB — SATA/SAS/NVMe','Onlarla TB-dək — SATA/SAS/NVMe','Jusqu’à des dizaines de TB — SATA/SAS/NVMe','حتى عشرات TB — SATA/SAS/NVMe'),
        'Up to 100GbE' => $map('До 100GbE','100GbE-dək','Jusqu’à 100GbE','حتى 100GbE'),
        'IPMI 2.0 + Redfish' => $map(...array_fill(0,4,'IPMI 2.0 + Redfish')),
        '1U/2U/4U rack or Tower' => $map('Стойка 1U/2U/4U или башня','1U/2U/4U rəf və ya qüllə','Rack 1U/2U/4U ou tour','رف 1U/2U/4U أو برجي'),
    ],
];
