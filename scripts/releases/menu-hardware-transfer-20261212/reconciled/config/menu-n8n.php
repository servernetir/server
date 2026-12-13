<?php
return array (
  'ru' => 
  array (
    'heading' => 'Хостинг n8n на собственном виртуальном сервере',
    'intro' => 'ServerNet разворачивает n8n на отдельном виртуальном сервере Linux. После оплаты автоматически создаются сервер, n8n и PostgreSQL, выделенный поддомен и HTTPS. Адрес сервиса, электронная почта для входа и начальный пароль появляются в разделе «Сервисы» вашего аккаунта.',
    'difference_title' => 'Что входит в хостинг n8n от ServerNet?',
    'differences' => 
    array (
      0 => 
      array (
        'title' => 'Отдельный сервер и данные',
        'text' => 'Каждый заказ получает собственную виртуальную машину и данные приложения; n8n и PostgreSQL устанавливаются вместе. Тариф с общим CPU не означает выделенные физические ядра процессора.',
      ),
      1 => 
      array (
        'title' => 'Один аккаунт от выбора до выдачи',
        'text' => 'Выберите локацию, пакет и период оплаты. В аккаунте можно следить за созданием сервера, установкой и готовностью HTTPS, а затем открыть своё рабочее пространство.',
      ),
      2 => 
      array (
        'title' => 'Оплата под задачи проекта',
        'text' => 'Для Германии доступны почасовая оплата и предоплаченные периоды, для Турции — месяц, квартал, полгода или год. Перед оплатой проверьте актуальный расчёт и итоговый счёт.',
      ),
    ),
    'rates_title' => 'Начальные цены n8n по странам',
    'rates_note' => 'В таблице показан самый доступный из продаваемых сейчас пакетов в каждой стране. Цены указаны без налога. Наличие, текущий курс и итоговая сумма повторно проверяются при заказе.',
    'starting' => 'Цена в месяц от',
    'hourly' => 'Почасовая ставка пакета',
    'periodic' => 'Только предоплата за период',
    'sizing_title' => 'Сколько RAM и CPU нужно для n8n?',
    'sizing_intro' => 'Этот каталог начинается с 2 GB RAM. Реальные требования зависят от числа одновременных запусков, объёма данных и узлов рабочих процессов. Только по объёму RAM нельзя гарантировать число запусков или уровень производительности.',
    'sizing' => 
    array (
      0 => 
      array (
        'title' => 'Запуск и тестирование',
        'text' => 'Начните с небольшого пакета для форм, webhook и лёгких интеграций, затем измерьте потребление памяти реальными рабочими процессами.',
      ),
      1 => 
      array (
        'title' => 'Бизнес-процессы',
        'text' => 'Подбирайте ресурсы для синхронизации CRM, обработки заказов и отчётов по размеру входных данных и параллельной нагрузке. Перед переносом критичного процесса проведите нагрузочный тест.',
      ),
      2 => 
      array (
        'title' => 'Данные и ИИ',
        'text' => 'Обработка файлов, узлы с кодом и крупные входные данные могут требовать больше памяти. Ключи и расходы внешних API искусственного интеллекта не входят в стоимость хостинга n8n.',
      ),
    ),
    'faq_title' => 'Вопросы о хостинге n8n',
    'faqs' => 
    array (
      0 => 
      array (
        'q' => 'Что входит в заказ n8n у ServerNet?',
        'a' => 'Отдельный виртуальный сервер Linux, установка n8n и PostgreSQL, выделенный поддомен с HTTPS и данные доступа в аккаунте. Разработка рабочих процессов и подключение аккаунтов внешних сервисов остаются за вами.',
      ),
      1 => 
      array (
        'q' => 'Можно ли оплачивать хостинг n8n в Германии по часам?',
        'a' => 'Да. Подходящие немецкие пакеты поддерживают почасовую оплату и периоды на один, три, шесть или двенадцать месяцев. Для запуска почасового сервиса достаточно баланса на один час; дальнейшее использование списывается с кошелька.',
      ),
      2 => 
      array (
        'q' => 'Доступна ли почасовая оплата n8n в Турции?',
        'a' => 'Нет. Инфраструктура в Турции приобретается помесячно. Для этой локации выберите месяц, квартал, полгода или год.',
      ),
      3 => 
      array (
        'q' => 'Установка выполняется автоматически и где найти данные для входа?',
        'a' => 'После подтверждения оплаты создание сервера, установка и проверка HTTPS выполняются автоматически. Карточка n8n в аккаунте показывает статус подготовки, затем адрес и электронную почту для входа. Начальный пароль можно явно показать или скопировать; после входа смените его. Фиксированное время выдачи во всех условиях не гарантируется.',
      ),
      4 => 
      array (
        'q' => 'Гарантируется ли неограниченное число запусков?',
        'a' => 'Цена сервиса зависит от ресурсов сервера. Возможности зависят от RAM, CPU, объёма данных, параллельности и ограничений подключённых сервисов. Неограниченная производительность или фиксированное время выполнения не гарантируются.',
      ),
      5 => 
      array (
        'q' => 'Что входит в поддержку и резервное копирование?',
        'a' => 'Поддержка охватывает установку и исправный доступ к n8n. Разработка рабочих процессов, расходы внешних API и управляемые регулярные резервные копии не заявлены как часть пакета. Для важных данных настройте внешнюю копию и проверьте восстановление.',
      ),
      6 => 
      array (
        'q' => 'Как обновляются цены?',
        'a' => 'Цены следуют актуальному каталогу серверов и пересчитываются при заказе. Длительные предоплаченные периоды рассчитываются по месячной ставке. Налог и итоговая сумма указываются в счёте-проформе.',
      ),
      7 => 
      array (
        'q' => 'Можно ли перенести существующие рабочие процессы n8n?',
        'a' => 'Да. До переноса безопасно сохраните рабочие процессы, базу данных, учётные данные и ключ шифрования. Проверьте восстановление в отдельной среде, затем проверьте адреса webhook и настройки подключений перед переключением. Ниже есть руководство по резервному копированию и переносу.',
      ),
    ),
    'guide_title' => 'Перед переносом важных рабочих процессов',
    'guide_text' => 'Включите рабочие процессы, учётные данные и ключ шифрования в план резервного копирования и проверьте восстановление.',
    'guide_link' => 'Руководство по резервному копированию и переносу n8n',
    'contact' => 'Помощь с выбором сервиса',
  ),
  'az' => 
  array (
    'heading' => 'Öz virtual serverinizdə n8n hostinqi',
    'intro' => 'ServerNet n8n-i ayrıca Linux virtual serverində təqdim edir. Ödənişdən sonra serverin yaradılması, n8n və PostgreSQL-in quraşdırılması, xüsusi subdomen və HTTPS avtomatik hazırlanır. Xidmət ünvanı, giriş e-poçtu və ilkin şifrə hesabınızdakı Xidmətlər bölməsinə çatdırılır.',
    'difference_title' => 'ServerNet n8n hostinqinə nələr daxildir?',
    'differences' => 
    array (
      0 => 
      array (
        'title' => 'Ayrıca server və məlumatlar',
        'text' => 'Hər sifarişin öz virtual maşını və tətbiq məlumatları olur; n8n və PostgreSQL birlikdə quraşdırılır. Paylaşılan CPU planı ayrıca fiziki prosessor nüvələri vəd etmir.',
      ),
      1 => 
      array (
        'title' => 'Seçimdən təhvilə qədər bir hesab',
        'text' => 'Məkanı, paketi və ödəniş müddətini seçin. Serverin yaradılmasını, quraşdırmanı və HTTPS hazırlığını hesabınızdan izləyin, sonra iş sahənizi açın.',
      ),
      2 => 
      array (
        'title' => 'Layihənizə uyğun ödəniş',
        'text' => 'Almaniyada saatlıq və ya əvvəlcədən ödənilən müddətləri, Türkiyədə isə aylıq, üçaylıq, altıaylıq və illik müddətləri seçin. Ödənişdən əvvəl cari təklifi və yekun hesabı nəzərdən keçirin.',
      ),
    ),
    'rates_title' => 'Ölkələr üzrə n8n başlanğıc qiymətləri',
    'rates_note' => 'Cədvəl hər ölkədə hazırda satıla bilən ən münasib paketi göstərir. Qiymətlərə vergi daxil deyil. Mövcudluq, cari məzənnə və yekun məbləğ sifariş zamanı yenidən yoxlanılır.',
    'starting' => 'Aylıq başlanğıc qiyməti',
    'hourly' => 'Bu paketin saatlıq qiyməti',
    'periodic' => 'Yalnız müddətli ödəniş',
    'sizing_title' => 'n8n üçün nə qədər RAM və CPU lazımdır?',
    'sizing_intro' => 'Bu kataloq 2 GB RAM-dan başlayır. Real ehtiyac eyni vaxtda icraların sayından, məlumatın ölçüsündən və iş axınının düyünlərindən asılıdır. Yalnız RAM həcminə əsasən icra sayı və ya performans zəmanəti müəyyən edilə bilməz.',
    'sizing' => 
    array (
      0 => 
      array (
        'title' => 'Başlanğıc və sınaq',
        'text' => 'Formalar, webhook-lar və yüngül inteqrasiyalar üçün kiçik paketlə başlayın, sonra real iş axınlarınızın yaddaş istifadəsini ölçün.',
      ),
      1 => 
      array (
        'title' => 'Biznes prosesləri',
        'text' => 'CRM sinxronizasiyası, sifariş emalı və planlı hesabatlar üçün resursları giriş ölçüsünə və paralel yükə görə seçin. Kritik prosesi köçürməzdən əvvəl yük sınağı aparın.',
      ),
      2 => 
      array (
        'title' => 'Məlumat və süni intellekt',
        'text' => 'Fayl emalı, kod düyünləri və böyük girişlər daha çox yaddaş tələb edə bilər. Xarici süni intellekt API açarları və istifadə xərcləri n8n hostinqindən ayrıdır.',
      ),
    ),
    'faq_title' => 'n8n hostinqi haqqında suallar',
    'faqs' => 
    array (
      0 => 
      array (
        'q' => 'ServerNet n8n sifarişinə nələr daxildir?',
        'a' => 'Ayrıca Linux virtual serveri, n8n və PostgreSQL quraşdırılması, HTTPS-li xüsusi subdomen və hesabda giriş məlumatları. İş axınlarının hazırlanması və xarici xidmət hesablarının qoşulması sizin məsuliyyətinizdədir.',
      ),
      1 => 
      array (
        'q' => 'Almaniyada n8n hostinqini saatlıq ala bilərəm?',
        'a' => 'Bəli. Uyğun Almaniya paketləri saatlıq ödənişi və bir, üç, altı və ya on iki aylıq müddətləri dəstəkləyir. Saatlıq xidmətin başlanması üçün yalnız bir saatlıq ilkin cüzdan balansı lazımdır; sonrakı istifadə cüzdandan çıxılır.',
      ),
      2 => 
      array (
        'q' => 'Türkiyədə saatlıq n8n hostinqi mövcuddur?',
        'a' => 'Xeyr. Türkiyə infrastrukturu aylıq alınır. Bu məkan üçün aylıq, üçaylıq, altıaylıq və ya illik xidmət müddəti seçin.',
      ),
      3 => 
      array (
        'q' => 'Quraşdırma avtomatikdir və giriş məlumatları haradadır?',
        'a' => 'Ödəniş təsdiqləndikdən sonra serverin yaradılması, quraşdırma və HTTPS yoxlamaları avtomatik gedir. Hesabdakı n8n kartı hazırlıq vəziyyətini, sonra ünvanı və giriş e-poçtunu göstərir. İlkin şifrəni açıq şəkildə göstərin və ya köçürün, girişdən sonra isə dəyişin. Bütün şəraitlər üçün sabit təhvil müddətinə zəmanət verilmir.',
      ),
      4 => 
      array (
        'q' => 'Limitsiz icra sayı zəmanətlidirmi?',
        'a' => 'Xidmət server resurslarına görə qiymətləndirilir. Tutum RAM, CPU, giriş ölçüsü, paralellik və qoşulan xidmətlərin limitlərindən asılıdır. Limitsiz icra tutumu və ya sabit icra müddəti zəmanətli deyil.',
      ),
      5 => 
      array (
        'q' => 'Dəstək və ehtiyat nüsxə nələri əhatə edir?',
        'a' => 'Dəstək quraşdırmanı və işlək n8n girişini əhatə edir. İş axınının hazırlanması, xarici API xərcləri və idarə olunan dövri ehtiyat nüsxələr bu paketin tərkib hissəsi kimi vəd edilmir. Vacib məlumatlar üçün xarici ehtiyat nüsxə planlaşdırın və bərpanı sınaqdan keçirin.',
      ),
      6 => 
      array (
        'q' => 'Qiymətlər necə yenilənir?',
        'a' => 'Qiymətlər cari server kataloqunu izləyir və sifariş zamanı yenidən hesablanır. Daha uzun əvvəlcədən ödənilən müddətlər aylıq qiymətə əsaslanır. Vergi və yekun məbləğ proforma hesab-fakturada göstərilir.',
      ),
      7 => 
      array (
        'q' => 'Mövcud n8n iş axınlarımı köçürə bilərəm?',
        'a' => 'Bəli. Köçürmədən əvvəl iş axınlarınızı, verilənlər bazasını, giriş məlumatlarını və şifrələmə açarını təhlükəsiz şəkildə ehtiyatlayın. Bərpanı ayrıca mühitdə sınaqdan keçirin, sonra keçiddən əvvəl webhook ünvanlarını və bağlantı parametrlərini yoxlayın. Aşağıdakı ehtiyatlama və köçürmə təlimatına baxın.',
      ),
    ),
    'guide_title' => 'Vacib iş axınlarını köçürməzdən əvvəl',
    'guide_text' => 'İş axınlarını, giriş məlumatlarını və şifrələmə açarını ehtiyatlama planına daxil edin və bərpanı sınaqdan keçirin.',
    'guide_link' => 'n8n ehtiyatlama və köçürmə təlimatı',
    'contact' => 'Xidmət seçimi üçün yardım alın',
  ),
  'fr' => 
  array (
    'heading' => 'Hébergement n8n sur votre propre serveur virtuel',
    'intro' => 'ServerNet déploie n8n sur un serveur virtuel Linux indépendant. Après le paiement, la création du serveur, l’installation de n8n et PostgreSQL, le sous-domaine dédié et HTTPS sont automatisés. L’adresse, l’e-mail de connexion et le mot de passe initial sont fournis dans la rubrique Services de votre compte.',
    'difference_title' => 'Que comprend l’hébergement n8n de ServerNet ?',
    'differences' => 
    array (
      0 => 
      array (
        'title' => 'Serveur et données séparés',
        'text' => 'Chaque commande dispose de sa propre machine virtuelle et de ses données applicatives, avec n8n et PostgreSQL installés ensemble. Une offre à CPU partagé ne promet pas de cœurs physiques dédiés.',
      ),
      1 => 
      array (
        'title' => 'Un seul compte, du choix à la livraison',
        'text' => 'Choisissez un emplacement, une offre et une période de facturation. Suivez la création du serveur, l’installation et la disponibilité de HTTPS dans votre compte, puis ouvrez votre espace de travail.',
      ),
      2 => 
      array (
        'title' => 'Une facturation adaptée au projet',
        'text' => 'Choisissez une facturation horaire ou des périodes prépayées en Allemagne, ou des périodes mensuelles, trimestrielles, semestrielles et annuelles en Turquie. Vérifiez le devis actuel et la facture finale avant de payer.',
      ),
    ),
    'rates_title' => 'Prix de départ de n8n par pays',
    'rates_note' => 'Le tableau affiche l’offre actuellement disponible la moins chère dans chaque pays. Les prix sont hors taxes. La disponibilité, le taux en vigueur et le montant final sont revérifiés lors de la commande.',
    'starting' => 'Prix mensuel à partir de',
    'hourly' => 'Tarif horaire de cette offre',
    'periodic' => 'Périodes prépayées uniquement',
    'sizing_title' => 'De combien de RAM et de CPU n8n a-t-il besoin ?',
    'sizing_intro' => 'Ce catalogue commence à 2 GB de RAM. Les besoins réels dépendent des exécutions simultanées, du volume de données et des nœuds des workflows. La RAM seule ne permet pas de garantir un nombre d’exécutions ni un niveau de performance.',
    'sizing' => 
    array (
      0 => 
      array (
        'title' => 'Démarrer et tester',
        'text' => 'Commencez par une petite offre pour les formulaires, les webhooks et les intégrations légères, puis mesurez la mémoire utilisée par vos workflows réels.',
      ),
      1 => 
      array (
        'title' => 'Processus métier',
        'text' => 'Dimensionnez la synchronisation CRM, le traitement des commandes et les rapports planifiés selon la taille des entrées et la charge simultanée. Effectuez un test de charge avant de migrer un processus critique.',
      ),
      2 => 
      array (
        'title' => 'Données et intelligence artificielle',
        'text' => 'Le traitement de fichiers, les nœuds de code et les entrées volumineuses peuvent nécessiter davantage de mémoire. Les clés et les coûts d’utilisation des API d’IA externes sont distincts de l’hébergement n8n.',
      ),
    ),
    'faq_title' => 'Questions sur l’hébergement n8n',
    'faqs' => 
    array (
      0 => 
      array (
        'q' => 'Que comprend une commande n8n chez ServerNet ?',
        'a' => 'Un serveur virtuel Linux indépendant, l’installation de n8n et PostgreSQL, un sous-domaine HTTPS dédié et les informations d’accès dans votre compte. La création des workflows et la connexion des comptes de services externes restent sous votre responsabilité.',
      ),
      1 => 
      array (
        'q' => 'Puis-je acheter l’hébergement n8n à l’heure en Allemagne ?',
        'a' => 'Oui. Les offres allemandes éligibles proposent la facturation horaire ainsi que des périodes d’un, trois, six ou douze mois. Le service horaire ne nécessite qu’un crédit initial d’une heure ; l’utilisation suivante est débitée du portefeuille.',
      ),
      2 => 
      array (
        'q' => 'L’hébergement n8n à l’heure est-il disponible en Turquie ?',
        'a' => 'Non. L’infrastructure turque est achetée au mois. Pour cet emplacement, choisissez une période mensuelle, trimestrielle, semestrielle ou annuelle.',
      ),
      3 => 
      array (
        'q' => 'L’installation est-elle automatique et où trouver les identifiants ?',
        'a' => 'Après confirmation du paiement, la création du serveur, l’installation et les contrôles HTTPS sont automatiques. La carte n8n du compte affiche l’état de préparation, puis l’adresse et l’e-mail de connexion. Affichez ou copiez explicitement le mot de passe initial et modifiez-le après la connexion. Aucun délai fixe de livraison n’est garanti dans toutes les situations.',
      ),
      4 => 
      array (
        'q' => 'Un nombre illimité d’exécutions est-il garanti ?',
        'a' => 'Le service est facturé selon les ressources du serveur. La capacité dépend de la RAM, du CPU, du volume des entrées, de la simultanéité et des limites des services connectés. Une capacité illimitée ou des temps d’exécution fixes ne sont pas garantis.',
      ),
      5 => 
      array (
        'q' => 'Que couvrent l’assistance et les sauvegardes ?',
        'a' => 'L’assistance couvre l’installation et un accès n8n fonctionnel. Le développement de workflows, les frais d’API externes et les sauvegardes récurrentes administrées ne sont pas promis dans cette offre. Prévoyez une sauvegarde externe et testez la restauration des données importantes.',
      ),
      6 => 
      array (
        'q' => 'Comment les prix sont-ils mis à jour ?',
        'a' => 'Les prix suivent le catalogue de serveurs en vigueur et sont recalculés à la commande. Les périodes prépayées plus longues utilisent le tarif mensuel. Les taxes et le total final figurent sur la facture pro forma.',
      ),
      7 => 
      array (
        'q' => 'Puis-je migrer mes workflows n8n existants ?',
        'a' => 'Oui. Sauvegardez de manière sécurisée vos workflows, votre base de données, vos identifiants et votre clé de chiffrement avant la migration. Testez la restauration dans un environnement séparé, puis vérifiez les URL de webhook et les paramètres de connexion avant le basculement. Consultez le guide de sauvegarde et de migration ci-dessous.',
      ),
    ),
    'guide_title' => 'Avant de migrer des workflows importants',
    'guide_text' => 'Incluez les workflows, les identifiants et la clé de chiffrement dans votre plan de sauvegarde, puis testez la restauration.',
    'guide_link' => 'Guide de sauvegarde et de migration n8n',
    'contact' => 'Obtenir de l’aide pour choisir un service',
  ),
  'ar' => 
  array (
    'heading' => 'استضافة n8n على خادمك الافتراضي الخاص',
    'intro' => 'تقدّم ServerNet خدمة n8n على خادم Linux افتراضي مستقل. بعد الدفع، تُنفّذ تلقائياً عملية إنشاء الخادم وتثبيت n8n وPostgreSQL وإعداد نطاق فرعي مخصص وHTTPS. يظهر عنوان الخدمة وبريد تسجيل الدخول وكلمة المرور الأولية في قسم الخدمات بحسابك.',
    'difference_title' => 'ماذا تشمل استضافة n8n من ServerNet؟',
    'differences' => 
    array (
      0 => 
      array (
        'title' => 'خادم وبيانات مستقلان',
        'text' => 'يحصل كل طلب على آلة افتراضية وبيانات تطبيق مستقلة، ويُثبت n8n وPostgreSQL معاً. ولا تعني خطة المعالج المشترك توفير أنوية فعلية مخصصة.',
      ),
      1 => 
      array (
        'title' => 'حساب واحد من الاختيار إلى التسليم',
        'text' => 'اختر الموقع والباقة ودورة الفوترة. تابع إنشاء الخادم والتثبيت وجاهزية HTTPS في حسابك، ثم افتح مساحة العمل الخاصة بك.',
      ),
      2 => 
      array (
        'title' => 'فوترة تناسب مشروعك',
        'text' => 'اختر الفوترة بالساعة أو الفترات المدفوعة مسبقاً في ألمانيا، أو الفترات الشهرية وربع السنوية ونصف السنوية والسنوية في تركيا. راجع السعر الحالي والفاتورة النهائية قبل الدفع.',
      ),
    ),
    'rates_title' => 'أسعار n8n الابتدائية حسب الدولة',
    'rates_note' => 'يعرض الجدول أقل باقة متاحة للبيع حالياً في كل دولة. الأسعار لا تشمل الضريبة، وتُراجع السعة والسعر الحالي والمبلغ النهائي مرة أخرى عند الطلب.',
    'starting' => 'السعر الشهري يبدأ من',
    'hourly' => 'سعر هذه الباقة بالساعة',
    'periodic' => 'فترات مدفوعة مسبقاً فقط',
    'sizing_title' => 'ما مقدار RAM وCPU الذي يحتاجه n8n؟',
    'sizing_intro' => 'يبدأ هذا الكتالوج من 2 GB من RAM. تعتمد الاحتياجات الفعلية على عدد عمليات التنفيذ المتزامنة وحجم البيانات وعُقد سير العمل. ولا يكفي حجم RAM وحده لضمان عدد محدد من عمليات التنفيذ أو مستوى أداء ثابت.',
    'sizing' => 
    array (
      0 => 
      array (
        'title' => 'البدء والاختبار',
        'text' => 'ابدأ بباقة صغيرة للنماذج وwebhook وعمليات التكامل الخفيفة، ثم قِس استهلاك الذاكرة في مسارات عملك الفعلية.',
      ),
      1 => 
      array (
        'title' => 'عمليات الأعمال',
        'text' => 'حدّد موارد مزامنة CRM ومعالجة الطلبات والتقارير المجدولة وفق حجم المدخلات والحمل المتزامن. أجرِ اختبار حمل قبل نقل عملية بالغة الأهمية.',
      ),
      2 => 
      array (
        'title' => 'البيانات والذكاء الاصطناعي',
        'text' => 'قد تحتاج معالجة الملفات وعُقد البرمجة والمدخلات الكبيرة إلى ذاكرة أكبر. مفاتيح API الخارجية للذكاء الاصطناعي وتكاليف استخدامها منفصلة عن استضافة n8n.',
      ),
    ),
    'faq_title' => 'أسئلة حول استضافة n8n',
    'faqs' => 
    array (
      0 => 
      array (
        'q' => 'ماذا يشمل طلب n8n من ServerNet؟',
        'a' => 'خادماً افتراضياً مستقلاً بنظام Linux، وتثبيت n8n وPostgreSQL، ونطاقاً فرعياً مخصصاً مع HTTPS، وبيانات الوصول في حسابك. وتبقى مسؤولية إنشاء مسارات العمل وربط حسابات الخدمات الخارجية عليك.',
      ),
      1 => 
      array (
        'q' => 'هل يمكنني شراء استضافة n8n بالساعة في ألمانيا؟',
        'a' => 'نعم. تدعم الباقات الألمانية المؤهلة الفوترة بالساعة وفترات شهر أو ثلاثة أو ستة أو اثني عشر شهراً. تتطلب الخدمة بالساعة رصيداً أولياً يكفي ساعة واحدة فقط، ثم يُخصم الاستخدام اللاحق من المحفظة.',
      ),
      2 => 
      array (
        'q' => 'هل تتوفر استضافة n8n بالساعة في تركيا؟',
        'a' => 'لا. تُشترى البنية التحتية في تركيا شهرياً. اختر لهذا الموقع فترة شهرية أو ربع سنوية أو نصف سنوية أو سنوية.',
      ),
      3 => 
      array (
        'q' => 'هل التثبيت تلقائي وأين أجد بيانات الدخول؟',
        'a' => 'بعد تأكيد الدفع، تُنفّذ تلقائياً عملية إنشاء الخادم والتثبيت وفحوص HTTPS. تعرض بطاقة n8n في الحساب حالة التجهيز، ثم العنوان وبريد تسجيل الدخول. اعرض كلمة المرور الأولية أو انسخها بشكل صريح وغيّرها بعد تسجيل الدخول. ولا يُضمن وقت تسليم ثابت في جميع الظروف.',
      ),
      4 => 
      array (
        'q' => 'هل تضمن الباقة عدداً غير محدود من عمليات التنفيذ؟',
        'a' => 'يُسعّر المنتج حسب موارد الخادم. تعتمد القدرة على RAM وCPU وحجم المدخلات والتزامن وحدود الخدمات المتصلة. ولا تُضمن سعة تنفيذ غير محدودة أو أزمنة تنفيذ ثابتة.',
      ),
      5 => 
      array (
        'q' => 'ماذا يشمل الدعم والنسخ الاحتياطي؟',
        'a' => 'يشمل الدعم التثبيت والوصول السليم إلى n8n. ولا تتضمن الباقة وعداً بتطوير مسارات العمل أو رسوم واجهات API الخارجية أو النسخ الاحتياطية الدورية المُدارة. خطط لنسخة احتياطية خارجية واختبر الاستعادة للبيانات المهمة.',
      ),
      6 => 
      array (
        'q' => 'كيف تُحدّث الأسعار؟',
        'a' => 'تتبع الأسعار كتالوج الخوادم الحالي ويُعاد حسابها عند الطلب. تعتمد الفترات الأطول المدفوعة مسبقاً على السعر الشهري. وتظهر الضريبة والمبلغ النهائي في الفاتورة الأولية.',
      ),
      7 => 
      array (
        'q' => 'هل يمكنني نقل مسارات عمل n8n الحالية؟',
        'a' => 'نعم. احتفظ قبل النقل بنسخة آمنة من مسارات العمل وقاعدة البيانات وبيانات الاعتماد ومفتاح التشفير. اختبر الاستعادة في بيئة منفصلة، ثم تحقق من عناوين webhook وإعدادات الاتصال قبل التحويل. راجع دليل النسخ الاحتياطي والنقل أدناه.',
      ),
    ),
    'guide_title' => 'قبل نقل مسارات العمل المهمة',
    'guide_text' => 'أدرج مسارات العمل وبيانات الاعتماد ومفتاح التشفير في خطة النسخ الاحتياطي، واختبر الاستعادة.',
    'guide_link' => 'دليل النسخ الاحتياطي ونقل n8n',
    'contact' => 'احصل على مساعدة في اختيار الخدمة',
  ),
);
