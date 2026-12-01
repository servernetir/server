<?php

// Complete public detail copy. Navigation titles and technical input examples are shared with the tool catalogue.
// The two examples containing a connective also have a reviewed localized display value.
return [
    'a' => [
        'ru' => [
            'meta_t' => 'Проверка записи A — узнайте IPv4-адрес домена онлайн',
            'meta_d' => 'Бесплатно проверьте запись A любого домена. За несколько секунд узнайте IPv4-адрес сервера, TTL и указывает ли домен на нужный хост.',
            'h1a' => 'Проверьте запись A домена',
            'h1b' => 'в реальном времени.',
            'lead' => 'Введите домен, чтобы сразу узнать IPv4-адрес сервера и TTL и проверить, указывает ли домен на нужный хост.',
            'intro' => 'Запись A — одна из основных записей DNS: она связывает имя хоста с IPv4-адресом. Когда посетитель открывает домен, по записи A определяется сервер, к которому нужно подключиться. Инструмент запрашивает запись A напрямую у глобального резолвера Google, поэтому результат точен и не зависит от вашего локального кэша.',
            'faq' => [
                ['q' => 'Что такое запись A?', 'a' => 'Запись DNS, которая связывает имя хоста с IPv4-адресом, например 93.184.216.34, чтобы браузер знал, к какому серверу обращаться.'],
                ['q' => 'Что означает TTL?', 'a' => 'Это время в секундах, в течение которого резолверы могут хранить ответ в кэше. Чем меньше TTL, тем быстрее изменения DNS распространяются по миру.'],
                ['q' => 'Почему я вижу несколько записей A?', 'a' => 'Для балансировки нагрузки или отказоустойчивости домену можно назначить несколько IP-адресов. Все они действительны, и браузер выбирает один из них.'],
            ],
        ],
        'az' => [
            'meta_t' => 'A qeydinin yoxlanması — domenin IPv4 ünvanını onlayn öyrənin',
            'meta_d' => 'İstənilən domenin A qeydini ödənişsiz yoxlayın. Serverin IPv4 ünvanını, TTL dəyərini və domenin düzgün hosta yönəlib-yönəlmədiyini saniyələr ərzində görün.',
            'h1a' => 'Domenin A qeydini',
            'h1b' => 'canlı yoxlayın.',
            'lead' => 'Domeni daxil edin ki, serverin IPv4 ünvanını və TTL dəyərini dərhal görəsiniz, həmçinin domenin düzgün hosta yönəldiyini yoxlayasınız.',
            'intro' => 'A qeydi əsas DNS qeydlərindən biridir və host adını IPv4 ünvanı ilə əlaqələndirir. Ziyarətçi domeni açanda qoşulacağı server A qeydinə əsasən müəyyən edilir. Alət A qeydini birbaşa Google-un qlobal rezolverindən sorğulayır; buna görə nəticə dəqiqdir və yerli keşinizdən asılı deyil.',
            'faq' => [
                ['q' => 'A qeydi nədir?', 'a' => 'Brauzerin hansı serverə qoşulacağını bilməsi üçün host adını IPv4 ünvanı ilə, məsələn, 93.184.216.34 ilə əlaqələndirən DNS qeydidir.'],
                ['q' => 'TTL nə deməkdir?', 'a' => 'Rezolverin cavabı keşdə saxlaya biləcəyi saniyələrin sayıdır. TTL aşağı olduqda DNS dəyişiklikləri dünyada daha tez yayılır.'],
                ['q' => 'Niyə birdən çox A qeydi görürəm?', 'a' => 'Yükü bölüşdürmək və ya ehtiyat bağlantı yaratmaq üçün domenin bir neçə IP ünvanı ola bilər. Hamısı etibarlıdır və brauzer onlardan birini seçir.'],
            ],
        ],
        'fr' => [
            'meta_t' => 'Vérification d’un enregistrement A — adresse IPv4 d’un domaine',
            'meta_d' => 'Vérifiez gratuitement l’enregistrement A d’un domaine. En quelques secondes, voyez l’adresse IPv4 du serveur, le TTL et si le domaine pointe vers le bon hôte.',
            'h1a' => 'Vérifiez en direct',
            'h1b' => 'l’enregistrement A d’un domaine.',
            'lead' => 'Saisissez un domaine pour voir immédiatement l’adresse IPv4 du serveur, la valeur du TTL et si le domaine pointe vers le bon hôte.',
            'intro' => 'L’enregistrement A est un enregistrement DNS fondamental : il associe un nom d’hôte à une adresse IPv4. Lorsqu’un visiteur ouvre votre domaine, cet enregistrement permet de savoir à quel serveur se connecter. L’outil interroge directement le résolveur mondial de Google pour obtenir l’enregistrement A ; le résultat est précis et indépendant de votre cache local.',
            'faq' => [
                ['q' => 'Qu’est-ce qu’un enregistrement A ?', 'a' => 'Un enregistrement DNS qui associe un nom d’hôte à une adresse IPv4, par exemple 93.184.216.34, pour que le navigateur sache à quel serveur se connecter.'],
                ['q' => 'Que signifie le TTL ?', 'a' => 'C’est la durée, en secondes, pendant laquelle les résolveurs peuvent conserver la réponse en cache. Plus le TTL est bas, plus les modifications DNS se propagent rapidement dans le monde.'],
                ['q' => 'Pourquoi plusieurs enregistrements A s’affichent-ils ?', 'a' => 'Un domaine peut avoir plusieurs adresses IP pour répartir la charge ou assurer la redondance. Elles sont toutes valides ; le navigateur en choisit une.'],
            ],
        ],
        'ar' => [
            'meta_t' => 'فحص سجل A — تحقّق من عنوان IPv4 للنطاق عبر الإنترنت',
            'meta_d' => 'استعلم مجانًا عن سجل A لأي نطاق. اطّلع خلال ثوانٍ على عنوان IPv4 للخادم وقيمة TTL وتأكد من أن النطاق يشير إلى المضيف الصحيح.',
            'h1a' => 'افحص سجل A لنطاقك',
            'h1b' => 'في الوقت الفعلي.',
            'lead' => 'أدخل نطاقًا لعرض عنوان IPv4 للخادم وقيمة TTL فورًا والتحقق من أنه يشير إلى المضيف الصحيح.',
            'intro' => 'سجل A من سجلات DNS الأساسية، فهو يربط اسم المضيف بعنوان IPv4. عندما يفتح الزائر نطاقك، يُستخدم سجل A لمعرفة الخادم الذي يجب الاتصال به. تستعلم الأداة عن سجل A مباشرةً من محلّل Google العالمي، لذا فالنتيجة دقيقة ولا تعتمد على ذاكرة التخزين المؤقت المحلية.',
            'faq' => [
                ['q' => 'ما سجل A؟', 'a' => 'سجل DNS يربط اسم المضيف بعنوان IPv4، مثل 93.184.216.34، كي يعرف المتصفح الخادم الذي يتصل به.'],
                ['q' => 'ما المقصود بـ TTL؟', 'a' => 'هي المدة بالثواني التي يمكن خلالها للمحلّلات تخزين الإجابة مؤقتًا. كلما انخفضت قيمة TTL انتشرت تغييرات DNS عالميًا بشكل أسرع.'],
                ['q' => 'لماذا يظهر أكثر من سجل A؟', 'a' => 'يمكن أن يكون للنطاق عدة عناوين IP لتوزيع الحمل أو توفير بدائل. كلها صالحة ويختار المتصفح أحدها.'],
            ],
        ],
    ],
    'aaaa' => [
        'ru' => [
            'meta_t' => 'Проверка записи AAAA — узнайте IPv6-адрес домена',
            'meta_d' => 'Бесплатно проверьте запись AAAA домена: узнайте, доступен ли сайт по IPv6, и посмотрите полный IPv6-адрес и TTL.',
            'h1a' => 'Готов ли ваш сайт',
            'h1b' => 'к IPv6?',
            'lead' => 'Введите домен, чтобы увидеть запись AAAA и IPv6-адрес сервера и проверить доступность сайта по современному протоколу.',
            'intro' => 'Запись AAAA — аналог записи A для IPv6. Она связывает имя хоста с IPv6-адресом. По мере исчерпания IPv4-адресов поддержка IPv6 важна для скорости и совместимости в будущем. Без записи AAAA пользователи, у которых есть только IPv6, не смогут напрямую открыть ваш сайт.',
            'faq' => [
                ['q' => 'Что такое запись AAAA?', 'a' => 'Запись DNS, которая связывает домен с IPv6-адресом. Это современный аналог записи A.'],
                ['q' => 'Плохо ли, если у меня нет записи AAAA?', 'a' => 'Сайт продолжит работать по IPv4, но включение IPv6 позволит охватить и пользователей этого протокола.'],
                ['q' => 'Как включить IPv6?', 'a' => 'Если на сервере доступен IPv6, добавьте в панели DNS запись AAAA, указывающую на этот адрес. ServerNet может помочь с настройкой.'],
            ],
        ],
        'az' => [
            'meta_t' => 'AAAA qeydinin yoxlanması — domenin IPv6 ünvanını öyrənin',
            'meta_d' => 'Domenin AAAA qeydini ödənişsiz yoxlayın. Saytın IPv6 üzərindən əlçatan olub-olmadığını, tam IPv6 ünvanını və TTL dəyərini görün.',
            'h1a' => 'Saytınız',
            'h1b' => 'IPv6 üçün hazırdırmı?',
            'lead' => 'Domeni daxil edin ki, AAAA qeydini və serverin IPv6 ünvanını görəsiniz və saytın yeni protokolla əlçatanlığını yoxlayasınız.',
            'intro' => 'AAAA qeydi A qeydinin IPv6 qarşılığıdır və host adını IPv6 ünvanına bağlayır. IPv4 ünvanları tükəndikcə IPv6 dəstəyi sürət və gələcək uyğunluq üçün vacib olur. AAAA qeydi olmasa, yalnız IPv6 istifadə edənlər saytınıza birbaşa qoşula bilməz.',
            'faq' => [
                ['q' => 'AAAA qeydi nədir?', 'a' => 'Domeni IPv6 ünvanına bağlayan DNS qeydidir; A qeydinin müasir qarşılığıdır.'],
                ['q' => 'AAAA qeydi yoxdursa, bu problemdirmi?', 'a' => 'Sayt IPv4 üzərindən işləməyə davam edir. IPv6 dəstəyi həmin protokoldan istifadə edən ziyarətçiləri də əhatə edir.'],
                ['q' => 'IPv6 dəstəyini necə aktiv edim?', 'a' => 'Serverinizin IPv6 ünvanı varsa, DNS panelində həmin ünvana yönələn AAAA qeydi yaradın. ServerNet sizə kömək edə bilər.'],
            ],
        ],
        'fr' => [
            'meta_t' => 'Vérification d’un enregistrement AAAA — adresse IPv6 d’un domaine',
            'meta_d' => 'Vérifiez gratuitement l’enregistrement AAAA d’un domaine. Voyez si le site est accessible en IPv6 et consultez l’adresse IPv6 complète et le TTL.',
            'h1a' => 'Votre site est-il',
            'h1b' => 'prêt pour IPv6 ?',
            'lead' => 'Saisissez un domaine pour voir son enregistrement AAAA et l’adresse IPv6 du serveur, puis vérifiez son accessibilité avec le protocole moderne.',
            'intro' => 'L’enregistrement AAAA est l’équivalent en IPv6 de l’enregistrement A : il associe un nom d’hôte à une adresse IPv6. À mesure que les adresses IPv4 se raréfient, la prise en charge d’IPv6 compte pour les performances et la compatibilité à long terme. Sans enregistrement AAAA, les internautes qui disposent uniquement d’IPv6 ne peuvent pas accéder directement à votre site.',
            'faq' => [
                ['q' => 'Qu’est-ce qu’un enregistrement AAAA ?', 'a' => 'Un enregistrement DNS qui associe un domaine à une adresse IPv6 ; c’est l’équivalent moderne de l’enregistrement A.'],
                ['q' => 'Est-ce un problème de ne pas avoir d’enregistrement AAAA ?', 'a' => 'Votre site continue de fonctionner en IPv4, mais activer IPv6 permet aux visiteurs de ce réseau d’y accéder également.'],
                ['q' => 'Comment activer IPv6 ?', 'a' => 'Si votre serveur dispose d’une adresse IPv6, ajoutez dans votre panneau DNS un enregistrement AAAA qui y pointe. ServerNet peut vous accompagner.'],
            ],
        ],
        'ar' => [
            'meta_t' => 'فحص سجل AAAA — تحقّق من عنوان IPv6 للنطاق',
            'meta_d' => 'استعلم مجانًا عن سجل AAAA لأي نطاق، وتحقّق من إمكانية الوصول إلى موقعك عبر IPv6، مع عرض عنوان IPv6 الكامل وقيمة TTL.',
            'h1a' => 'هل موقعك',
            'h1b' => 'جاهز لـ IPv6؟',
            'lead' => 'أدخل نطاقًا لعرض سجل AAAA وعنوان IPv6 للخادم والتأكد من إمكانية الوصول عبر بروتوكول الإنترنت الحديث.',
            'intro' => 'سجل AAAA هو نظير سجل A في IPv6. يربط اسم المضيف بعنوان IPv6. ومع تناقص عناوين IPv4 المتاحة، تزداد أهمية دعم IPv6 للسرعة والتوافق مستقبلًا. من دون سجل AAAA، لا يمكن لمن يستخدم IPv6 فقط الوصول إلى موقعك مباشرةً.',
            'faq' => [
                ['q' => 'ما سجل AAAA؟', 'a' => 'سجل DNS يربط اسم النطاق بعنوان IPv6؛ وهو النظير الحديث لسجل A.'],
                ['q' => 'هل غياب سجل AAAA مشكلة؟', 'a' => 'سيظل موقعك يعمل عبر IPv4، لكن تفعيل IPv6 يتيح الوصول أيضًا لمن يعتمد على ذلك البروتوكول.'],
                ['q' => 'كيف أفعّل IPv6؟', 'a' => 'إذا كان لخادمك عنوان IPv6، أضف في لوحة DNS سجل AAAA يشير إلى ذلك العنوان. يمكن لفريق ServerNet مساعدتك في الإعداد.'],
            ],
        ],
    ],
    'mx' => [
        'ru' => [
            'meta_t' => 'Проверка записей MX — узнайте почтовые серверы домена',
            'meta_d' => 'Бесплатно проверьте записи MX домена. Узнайте, какие серверы принимают почту, каковы их приоритеты и правильно ли настроена маршрутизация.',
            'h1a' => 'Узнайте, куда',
            'h1b' => 'доставляется почта.',
            'lead' => 'Введите домен, чтобы увидеть его почтовые серверы (MX), приоритет каждого и правильность маршрутизации входящей почты.',
            'intro' => 'Запись MX (Mail Exchange) определяет, какой сервер должен принимать письма для домена. Чем меньше число приоритета, тем предпочтительнее сервер. Неверная запись MX — наиболее частая причина недоставки почты; инструмент показывает, правильно ли настроены записи.',
            'faq' => [
                ['q' => 'Что такое запись MX?', 'a' => 'Запись DNS, которая указывает сервер, ответственный за приём почты для домена.'],
                ['q' => 'Что означает число рядом с записью MX?', 'a' => 'Это приоритет. Сначала пробуют сервер с наименьшим числом, остальные служат резервными.'],
                ['q' => 'Почему письма не приходят?', 'a' => 'Обычно отсутствует или неверно задана запись MX либо запись A почтового сервера. Проверьте также SPF/DKIM.'],
            ],
        ],
        'az' => [
            'meta_t' => 'MX qeydlərinin yoxlanması — domenin poçt serverlərini öyrənin',
            'meta_d' => 'İstənilən domenin MX qeydlərini ödənişsiz yoxlayın. Məktubları qəbul edən serverləri, onların prioritetini və poçt marşrutunun düzgün qurulduğunu görün.',
            'h1a' => 'Məktublar',
            'h1b' => 'hara çatdırılır?',
            'lead' => 'Domeni daxil edin ki, poçt serverlərini (MX), hər birinin prioritetini və çatdırılma marşrutunun düzgünlüyünü görəsiniz.',
            'intro' => 'MX (Mail Exchange) qeydi domenə göndərilən məktubları hansı serverin qəbul etməli olduğunu müəyyən edir. Prioritet rəqəmi nə qədər kiçikdirsə, serverə bir o qədər üstünlük verilir. Yanlış MX qeydi məktubların çatmamasının ən çox rast gəlinən səbəbidir; alət qeydlərin düzgün qurulub-qurulmadığını göstərir.',
            'faq' => [
                ['q' => 'MX qeydi nədir?', 'a' => 'Domenin məktublarını qəbul edən serveri göstərən DNS qeydidir.'],
                ['q' => 'MX qeydinin yanındakı rəqəm nədir?', 'a' => 'Bu, prioritetdir. Əvvəlcə ən kiçik rəqəmə malik server yoxlanır, qalanları ehtiyat kimi istifadə olunur.'],
                ['q' => 'Məktublar niyə çatmır?', 'a' => 'Adətən MX qeydi və ya poçt serverinin A qeydi yoxdur, yaxud yanlışdır. SPF/DKIM parametrlərini də yoxlayın.'],
            ],
        ],
        'fr' => [
            'meta_t' => 'Vérification des enregistrements MX — serveurs de messagerie d’un domaine',
            'meta_d' => 'Vérifiez gratuitement les enregistrements MX d’un domaine. Identifiez les serveurs qui reçoivent les courriels, leur priorité et si l’acheminement est correctement configuré.',
            'h1a' => 'Découvrez où',
            'h1b' => 'arrivent vos courriels.',
            'lead' => 'Saisissez un domaine pour voir ses serveurs de messagerie (MX), leur priorité respective et vérifier l’acheminement du courrier.',
            'intro' => 'L’enregistrement MX (Mail Exchange) détermine le serveur qui reçoit le courrier envoyé à votre domaine. Plus le numéro de priorité est bas, plus le serveur est favorisé. Un mauvais enregistrement MX est la cause la plus fréquente de non-réception ; l’outil vous indique si ces enregistrements sont corrects.',
            'faq' => [
                ['q' => 'Qu’est-ce qu’un enregistrement MX ?', 'a' => 'Un enregistrement DNS qui identifie le serveur chargé de recevoir le courrier d’un domaine.'],
                ['q' => 'Que signifie le nombre à côté de l’enregistrement MX ?', 'a' => 'C’est la priorité. Le serveur portant le plus petit nombre est essayé en premier ; les autres servent de secours.'],
                ['q' => 'Pourquoi mes courriels n’arrivent-ils pas ?', 'a' => 'Un enregistrement MX ou l’enregistrement A du serveur de messagerie est souvent absent ou incorrect. Vérifiez également SPF/DKIM.'],
            ],
        ],
        'ar' => [
            'meta_t' => 'فحص سجلات MX — التعرّف إلى خوادم البريد الخاصة بالنطاق',
            'meta_d' => 'استعلم مجانًا عن سجلات MX لأي نطاق. اعرض الخوادم التي تستقبل البريد وأولويتها وتحقّق من إعداد توجيه الرسائل.',
            'h1a' => 'اكتشف أين',
            'h1b' => 'يصل بريد نطاقك.',
            'lead' => 'أدخل نطاقًا لعرض خوادم البريد (MX) وأولوية كلٍّ منها والتحقق من مسار تسليم الرسائل.',
            'intro' => 'يحدّد سجل MX (Mail Exchange) الخادم الذي يستقبل الرسائل المرسلة إلى النطاق. كلما انخفض رقم الأولوية زاد تفضيل الخادم. خطأ إعداد سجل MX هو السبب الأكثر شيوعًا لعدم وصول البريد؛ تعرض الأداة ما إذا كانت السجلات مضبوطة على نحو صحيح.',
            'faq' => [
                ['q' => 'ما سجل MX؟', 'a' => 'سجل DNS يحدّد الخادم المسؤول عن استقبال بريد نطاق معيّن.'],
                ['q' => 'ما الرقم بجوار سجل MX؟', 'a' => 'هو رقم الأولوية. يُجرّب الخادم ذو الرقم الأصغر أولًا، وتعمل بقية الخوادم بدائل احتياطية.'],
                ['q' => 'لماذا لا تصل رسائلي؟', 'a' => 'غالبًا ما يكون سجل MX أو سجل A لخادم البريد مفقودًا أو غير صحيح. افحص إعدادات SPF/DKIM أيضًا.'],
            ],
        ],
    ],

    'ns' => [
        'ru' => [
            'meta_t' => 'Проверка записи NS — серверы имён домена',
            'meta_d' => 'Бесплатно проверьте серверы имён (NS) домена и узнайте, какие серверы отвечают за его DNS.',
            'h1a' => 'Кто обслуживает',
            'h1b' => 'DNS домена?',
            'lead' => 'Введите домен, чтобы увидеть его авторитетные серверы имён (NS), которые обслуживают DNS.',
            'intro' => 'Запись NS указывает, какие серверы имён являются авторитетными для записей DNS домена. При переносе домена к другому регистратору или подключении CDN может потребоваться изменить эти записи. Проверка NS — первый шаг при диагностике проблем с DNS.',
            'faq' => [
                ['q' => 'Что такое запись NS?', 'a' => 'Она перечисляет авторитетные серверы имён домена, на которых хранятся остальные записи.'],
                ['q' => 'Сколько записей NS обычно нужно?', 'a' => 'Для отказоустойчивости и стабильной работы обычно рекомендуют от двух до четырёх серверов имён.'],
                ['q' => 'Сколько времени занимает изменение NS?', 'a' => 'Полное распространение может занять 24–48 часов. Отследить его можно с помощью инструмента проверки распространения DNS.'],
            ],
        ],
        'az' => [
            'meta_t' => 'NS qeydinin yoxlanması — domenin ad serverləri',
            'meta_d' => 'Domenin ad serverlərini (NS) pulsuz yoxlayın və hansı serverlərin onun DNS qeydləri üçün səlahiyyətli olduğunu öyrənin.',
            'h1a' => 'Domenin',
            'h1b' => 'DNS qeydlərini kim idarə edir?',
            'lead' => 'Domeni daxil edin və onun DNS qeydlərini idarə edən səlahiyyətli ad serverlərinə (NS) baxın.',
            'intro' => 'NS qeydi domenin DNS qeydləri üçün hansı ad serverlərinin səlahiyyətli olduğunu göstərir. Domeni başqa qeydiyyatçıya köçürəndə və ya CDN qoşanda bu qeydləri dəyişmək lazım gələ bilər. DNS problemlərini araşdırmağın ilk addımı NS qeydlərini yoxlamaqdır.',
            'faq' => [
                ['q' => 'NS qeydi nədir?', 'a' => 'Domenin digər qeydlərinin saxlandığı səlahiyyətli ad serverlərini göstərən qeyddir.'],
                ['q' => 'Adətən neçə NS qeydi olur?', 'a' => 'Sabitliyi təmin etmək və ehtiyat serverlərin olması üçün adətən iki ilə dörd arasında ad serveri tövsiyə olunur.'],
                ['q' => 'NS dəyişiklikləri nə qədər vaxta yayılır?', 'a' => 'Tam yayılma 24–48 saat çəkə bilər; prosesi DNS yayılmasını yoxlayan alətlə izləyin.'],
            ],
        ],
        'fr' => [
            'meta_t' => 'Recherche d’enregistrements NS — serveurs de noms du domaine',
            'meta_d' => 'Consultez gratuitement les serveurs de noms (NS) d’un domaine et découvrez quels serveurs font autorité pour son DNS.',
            'h1a' => 'Qui gère',
            'h1b' => 'le DNS du domaine ?',
            'lead' => 'Saisissez un domaine pour afficher les serveurs de noms (NS) qui font autorité pour son DNS.',
            'intro' => 'Un enregistrement NS indique quels serveurs de noms font autorité pour les enregistrements DNS d’un domaine. Le transfert à un autre bureau d’enregistrement ou l’ajout d’un CDN peut nécessiter leur modification. La vérification des enregistrements NS est la première étape du diagnostic des problèmes de DNS.',
            'faq' => [
                ['q' => 'Qu’est-ce qu’un enregistrement NS ?', 'a' => 'Il désigne les serveurs de noms faisant autorité pour le domaine, là où sont hébergés les autres enregistrements.'],
                ['q' => 'Combien d’enregistrements NS faut-il en général ?', 'a' => 'Pour assurer la redondance et la stabilité, on recommande généralement deux à quatre serveurs de noms.'],
                ['q' => 'Combien de temps prend une modification des enregistrements NS ?', 'a' => 'La propagation complète peut prendre 24–48 heures. Suivez-la avec l’outil de vérification de la propagation DNS.'],
            ],
        ],
        'ar' => [
            'meta_t' => 'استعلام سجلات NS — خوادم أسماء النطاق',
            'meta_d' => 'تحقّق مجانًا من خوادم الأسماء (NS) لنطاقك واعرف الخوادم المرجعية لنظام DNS الخاص به.',
            'h1a' => 'من يدير',
            'h1b' => 'نظام DNS لنطاقك؟',
            'lead' => 'أدخل اسم نطاق لعرض خوادم الأسماء المرجعية (NS) التي تدير سجلات DNS الخاصة به.',
            'intro' => 'يحدّد سجل NS خوادم الأسماء المرجعية لسجلات DNS الخاصة بالنطاق. قد يلزم تعديل هذه السجلات عند نقل النطاق إلى مسجّل آخر أو ربطه بشبكة CDN. يُعدّ فحص سجلات NS الخطوة الأولى لتشخيص مشكلات DNS.',
            'faq' => [
                ['q' => 'ما سجل NS؟', 'a' => 'سجل يحدّد خوادم الأسماء المرجعية للنطاق، حيث تُحفظ سائر سجلاته.'],
                ['q' => 'كم سجل NS يُستخدم عادةً؟', 'a' => 'يُنصح عادةً باستخدام ما بين خادمين وأربعة خوادم أسماء لتوفير بدائل احتياطية وضمان الاستقرار.'],
                ['q' => 'كم يستغرق انتشار تغييرات سجلات NS؟', 'a' => 'قد يستغرق الانتشار الكامل من 24 إلى 48 ساعة. يمكنك متابعته بأداة التحقق من انتشار DNS.'],
            ],
        ],
    ],

    'txt' => [
        'ru' => [
            'meta_t' => 'Проверка записей TXT — SPF, DKIM и подтверждение домена',
            'meta_d' => 'Бесплатно просматривайте записи TXT любого домена: SPF, DKIM, DMARC и коды подтверждения домена Google и Microsoft.',
            'h1a' => 'Прочитайте',
            'h1b' => 'текстовые записи.',
            'lead' => 'Введите домен, чтобы увидеть все его записи TXT, включая SPF, DKIM, DMARC и коды подтверждения.',
            'intro' => 'Запись TXT хранит произвольный текст в DNS. Сейчас её чаще всего используют для защиты электронной почты (SPF, DKIM, DMARC) и подтверждения владения доменом в таких сервисах, как Google и Microsoft. Ошибка в записи SPF — одна из частых причин попадания писем в спам.',
            'faq' => [
                ['q' => 'Для чего нужна запись TXT?', 'a' => 'Для хранения произвольного текста в DNS, прежде всего для SPF, DKIM, DMARC и подтверждения владения доменом.'],
                ['q' => 'Что такое SPF?', 'a' => 'Запись TXT, которая определяет, каким серверам разрешено отправлять почту от имени вашего домена.'],
                ['q' => 'Сколько записей TXT можно создать?', 'a' => 'Записей может быть сколько угодно, но запись SPF должна быть только одна: несколько записей SPF вызывают ошибку.'],
            ],
        ],
        'az' => [
            'meta_t' => 'TXT qeydinin yoxlanması — SPF, DKIM və domen təsdiqi',
            'meta_d' => 'İstənilən domenin TXT qeydlərinə, o cümlədən SPF, DKIM, DMARC və Google ilə Microsoft xidmətlərinin domen təsdiqi kodlarına pulsuz baxın.',
            'h1a' => 'Mətn qeydlərini',
            'h1b' => 'oxuyun.',
            'lead' => 'Domeni daxil edin və onun SPF, DKIM, DMARC və təsdiq kodları daxil olmaqla bütün TXT qeydlərinə baxın.',
            'intro' => 'TXT qeydi DNS-də istənilən mətni saxlaya bilir. İndi bundan əsasən e-poçt təhlükəsizliyi (SPF, DKIM, DMARC) və Google, Microsoft kimi xidmətlərdə domen sahibliyini təsdiqləmək üçün istifadə olunur. Səhv SPF qeydi məktubların spam qovluğuna düşməsinin əsas səbəblərindən biridir.',
            'faq' => [
                ['q' => 'TXT qeydi nə üçündür?', 'a' => 'DNS-də istənilən mətni saxlamaq üçün istifadə olunur; əsasən SPF, DKIM, DMARC və domen sahibliyinin təsdiqi üçün.'],
                ['q' => 'SPF nədir?', 'a' => 'Hansı serverlərin domeniniz adından e-poçt göndərə biləcəyini müəyyən edən TXT qeydidir.'],
                ['q' => 'Neçə TXT qeydim ola bilər?', 'a' => 'İstədiyiniz qədər qeyd yarada bilərsiniz, amma yalnız bir SPF qeydinə icazə verilir. Birdən çox SPF qeydi xətaya səbəb olur.'],
            ],
        ],
        'fr' => [
            'meta_t' => 'Recherche d’enregistrements TXT — SPF, DKIM et validation du domaine',
            'meta_d' => 'Consultez gratuitement les enregistrements TXT de n’importe quel domaine, dont SPF, DKIM, DMARC et les codes de vérification du domaine de Google et de Microsoft.',
            'h1a' => 'Lisez les',
            'h1b' => 'enregistrements texte.',
            'lead' => 'Saisissez un domaine pour consulter tous ses enregistrements TXT, notamment SPF, DKIM, DMARC et les codes de vérification.',
            'intro' => 'Un enregistrement TXT permet de stocker du texte libre dans le DNS. Il sert aujourd’hui surtout à la sécurité de la messagerie (SPF, DKIM, DMARC) et à la vérification de la propriété d’un domaine par des services comme Google et Microsoft. Un enregistrement SPF mal configuré est l’une des principales raisons pour lesquelles des messages sont classés comme indésirables.',
            'faq' => [
                ['q' => 'À quoi sert un enregistrement TXT ?', 'a' => 'À stocker du texte libre dans le DNS, principalement pour SPF, DKIM, DMARC et la vérification de la propriété d’un domaine.'],
                ['q' => 'Qu’est-ce que SPF ?', 'a' => 'Un enregistrement TXT qui indique quels serveurs sont autorisés à envoyer des e-mails au nom de votre domaine.'],
                ['q' => 'Combien d’enregistrements TXT puis-je créer ?', 'a' => 'Autant que nécessaire, mais un seul enregistrement SPF est autorisé. Plusieurs enregistrements SPF provoquent des erreurs.'],
            ],
        ],
        'ar' => [
            'meta_t' => 'استعلام سجلات TXT — فحص SPF وDKIM والتحقق من النطاق',
            'meta_d' => 'اعرض مجانًا سجلات TXT لأي نطاق، بما فيها SPF وDKIM وDMARC ورموز التحقق من ملكية النطاق لدى Google وMicrosoft.',
            'h1a' => 'اقرأ',
            'h1b' => 'السجلات النصية.',
            'lead' => 'أدخل اسم نطاق لعرض جميع سجلات TXT الخاصة به، بما فيها SPF وDKIM وDMARC ورموز التحقق.',
            'intro' => 'يخزّن سجل TXT نصًا حرًا في نظام DNS. ويُستخدم اليوم أساسًا لأمان البريد الإلكتروني (SPF وDKIM وDMARC) وللتحقق من ملكية النطاق لدى خدمات مثل Google وMicrosoft. ومن أبرز أسباب وصول الرسائل إلى مجلد البريد غير المرغوب فيه وجود خطأ في سجل SPF.',
            'faq' => [
                ['q' => 'ما استخدام سجل TXT؟', 'a' => 'يُستخدم لتخزين نص حر في نظام DNS، وبالأخص لأغراض SPF وDKIM وDMARC والتحقق من ملكية النطاق.'],
                ['q' => 'ما هو SPF؟', 'a' => 'سجل TXT يحدّد الخوادم المسموح لها بإرسال بريد إلكتروني باسم نطاقك.'],
                ['q' => 'كم سجل TXT يمكنني إضافته؟', 'a' => 'يمكنك إضافة ما تشاء من السجلات، لكن يُسمح بسجل SPF واحد فقط. وجود أكثر من سجل SPF يتسبّب في أخطاء.'],
            ],
        ],
    ],

    'cname' => [
        'ru' => [
            'meta_t' => 'Проверка записи CNAME — псевдоним домена',
            'meta_d' => 'Бесплатно проверьте запись CNAME любого поддомена и узнайте, на какое каноническое имя она указывает.',
            'h1a' => 'Куда указывает',
            'h1b' => 'псевдоним?',
            'lead' => 'Введите поддомен (например, www), чтобы увидеть, куда указывает его запись CNAME.',
            'intro' => 'Запись CNAME связывает одно имя с другим в качестве псевдонима. Например, www.example.com может через CNAME указывать на example.com, чтобы обоими именами можно было управлять вместе. CNAME часто используют для подключения домена к CDN, почтовой службе или облачной платформе.',
            'faq' => [
                ['q' => 'Что такое запись CNAME?', 'a' => 'Запись, которая связывает имя хоста с другим, каноническим именем, создавая псевдоним.'],
                ['q' => 'Чем запись CNAME отличается от записи A?', 'a' => 'Запись A указывает на IP-адрес, а CNAME — на другое имя хоста. При изменении IP-адреса обновлять CNAME не нужно.'],
                ['q' => 'Почему CNAME нельзя использовать в корне домена?', 'a' => 'Стандарт не допускает записи CNAME в корне домена (без www). Вместо неё используйте запись A или ALIAS.'],
            ],
        ],
        'az' => [
            'meta_t' => 'CNAME qeydinin yoxlanması — domenin alternativ adı',
            'meta_d' => 'İstənilən alt domenin CNAME qeydini pulsuz yoxlayın və onun hansı kanonik domen adına işarə etdiyini öyrənin.',
            'h1a' => 'Alternativ ad',
            'h1b' => 'hara işarə edir?',
            'lead' => 'CNAME qeydinin göstərdiyi hədəfi görmək üçün alt domeni daxil edin (məsələn, www).',
            'intro' => 'CNAME qeydi bir adı başqa adın alternativi kimi göstərir. Məsələn, www.example.com CNAME vasitəsilə example.com ünvanına işarə edə bilər ki, hər iki ad birlikdə idarə olunsun. CNAME domeni CDN, e-poçt xidməti və ya bulud platformasına qoşmaq üçün geniş istifadə olunur.',
            'faq' => [
                ['q' => 'CNAME qeydi nədir?', 'a' => 'Bir host adını başqa bir kanonik adın alternativi kimi göstərən qeyddir.'],
                ['q' => 'CNAME ilə A qeydi arasında fərq nədir?', 'a' => 'A qeydi IP ünvanına, CNAME isə başqa host adına işarə edir. IP ünvanı dəyişəndə CNAME qeydini yeniləmək lazım deyil.'],
                ['q' => 'Niyə kök domendə CNAME istifadə etmək olmur?', 'a' => 'Standarta görə kök domendə (www olmadan) CNAME qeydi ola bilməz. Əvəzində A və ya ALIAS qeydindən istifadə edin.'],
            ],
        ],
        'fr' => [
            'meta_t' => 'Recherche d’enregistrements CNAME — alias de domaine',
            'meta_d' => 'Consultez gratuitement l’enregistrement CNAME de n’importe quel sous-domaine et voyez vers quel nom canonique il pointe.',
            'h1a' => 'Vers quoi pointe',
            'h1b' => 'l’alias ?',
            'lead' => 'Saisissez un sous-domaine (comme www) pour voir la cible de son enregistrement CNAME.',
            'intro' => 'Un enregistrement CNAME relie un nom à un autre en tant qu’alias. Par exemple, www.example.com peut pointer vers example.com via un CNAME, ce qui permet de gérer les deux noms ensemble. On utilise souvent un CNAME pour relier un domaine à un CDN, à un service de messagerie ou à une plateforme cloud.',
            'faq' => [
                ['q' => 'Qu’est-ce qu’un enregistrement CNAME ?', 'a' => 'Un enregistrement qui fait d’un nom d’hôte l’alias d’un autre nom, dit canonique.'],
                ['q' => 'Quelle est la différence entre CNAME et A ?', 'a' => 'Un enregistrement A pointe vers une adresse IP. Un CNAME pointe vers un autre nom d’hôte : il n’a pas besoin d’être mis à jour si l’adresse IP change.'],
                ['q' => 'Pourquoi ne peut-on pas utiliser un CNAME à la racine du domaine ?', 'a' => 'La norme ne permet pas de placer un CNAME à la racine du domaine (sans www). Utilisez plutôt un enregistrement A ou ALIAS.'],
            ],
        ],
        'ar' => [
            'meta_t' => 'استعلام سجلات CNAME — التحقّق من الاسم المستعار للنطاق',
            'meta_d' => 'تحقّق مجانًا من سجل CNAME لأي نطاق فرعي واعرف اسم النطاق الأساسي الذي يشير إليه.',
            'h1a' => 'إلى أين يشير',
            'h1b' => 'الاسم المستعار؟',
            'lead' => 'أدخل نطاقًا فرعيًا (مثل www) لمعرفة الوجهة التي يشير إليها سجل CNAME.',
            'intro' => 'يربط سجل CNAME اسمًا بآخر بوصفه اسمًا مستعارًا له. مثلًا، يمكن أن يشير www.example.com عبر سجل CNAME إلى example.com لتسهيل إدارة الاسمين معًا. يُستخدم CNAME على نطاق واسع لربط النطاق بشبكة CDN أو خدمة بريد إلكتروني أو منصة سحابية.',
            'faq' => [
                ['q' => 'ما سجل CNAME؟', 'a' => 'سجل يجعل اسم مضيف اسمًا مستعارًا لاسم مضيف آخر هو الاسم الأساسي.'],
                ['q' => 'ما الفرق بين سجلَي CNAME وA؟', 'a' => 'يشير سجل A إلى عنوان IP، بينما يشير سجل CNAME إلى اسم مضيف آخر، فلا يلزم تحديثه عند تغيّر عنوان IP.'],
                ['q' => 'لماذا لا يمكن استخدام CNAME في جذر النطاق؟', 'a' => 'وفقًا للمعيار، لا يمكن وضع سجل CNAME في جذر النطاق (من دون www). استخدم بدلًا منه سجل A أو ALIAS.'],
            ],
        ],
    ],

    'soa' => [
        'ru' => [
            'meta_t' => 'Проверка записи SOA — параметры авторитетности зоны DNS',
            'meta_d' => 'Бесплатно просмотрите запись SOA домена: основной сервер имён, адрес электронной почты администратора, серийный номер зоны и интервалы обновления, повтора и истечения срока.',
            'h1a' => 'Загляните в основу',
            'h1b' => 'зоны DNS.',
            'lead' => 'Введите домен, чтобы увидеть его запись SOA: основной сервер имён, серийный номер и интервалы синхронизации зоны.',
            'intro' => 'Запись SOA (Start of Authority) содержит ключевые сведения о каждой зоне DNS: основной сервер имён, адрес электронной почты администратора, серийный номер (который необходимо увеличивать при каждом изменении), интервалы обновления, повторной попытки и истечения срока. Эта запись необходима для синхронизации основных и вторичных серверов имён.',
            'faq' => [
                0 => [
                    'q' => 'Что такое запись SOA?',
                    'a' => 'Основная запись каждой зоны, которая определяет авторитетность DNS и параметры синхронизации.',
                ],
                1 => [
                    'q' => 'Для чего нужен серийный номер SOA?',
                    'a' => 'Это версия зоны: когда вторичные серверы имён видят больший номер, они понимают, что зону нужно обновить.',
                ],
                2 => [
                    'q' => 'Сколько записей SOA должно быть в зоне?',
                    'a' => 'Ровно одна; SOA всегда является первой записью зоны.',
                ],
            ],
        ],
        'az' => [
            'meta_t' => 'SOA qeydinin yoxlanması — DNS zonasının səlahiyyət parametrləri',
            'meta_d' => 'Domenin SOA qeydinə ödənişsiz baxın: əsas ad serveri, inzibatçının e-poçtu, zonanın seriya nömrəsi, yeniləmə, təkrar cəhd və bitmə intervalları.',
            'h1a' => 'DNS zonasının',
            'h1b' => 'əsas məlumatlarını görün.',
            'lead' => 'Domeni daxil edin və SOA qeydini görün: əsas ad serveri, seriya nömrəsi və zonanın sinxronlaşdırma intervalları.',
            'intro' => 'SOA (Start of Authority) qeydi hər DNS zonasının əsas məlumatlarını saxlayır: əsas ad serveri, inzibatçının e-poçtu, hər dəyişiklikdə artırılmalı olan seriya nömrəsi, yeniləmə, təkrar cəhd və bitmə intervalları. Bu qeyd əsas və ikinci dərəcəli ad serverlərinin sinxronlaşdırılması üçün vacibdir.',
            'faq' => [
                0 => [
                    'q' => 'SOA qeydi nədir?',
                    'a' => 'Hər zonanın DNS səlahiyyətini və sinxronlaşdırma parametrlərini müəyyən edən əsas qeydidir.',
                ],
                1 => [
                    'q' => 'SOA seriya nömrəsi nə üçündür?',
                    'a' => 'Bu, zonanın versiyasıdır: ikinci dərəcəli ad serverləri daha böyük seriya nömrəsini gördükdə zonanı yeniləməli olduqlarını bilirlər.',
                ],
                2 => [
                    'q' => 'Hər zonada neçə SOA qeydi olur?',
                    'a' => 'Dəqiq bir qeyd; SOA həmişə zonanın ilk qeydidir.',
                ],
            ],
        ],
        'fr' => [
            'meta_t' => 'Vérification de l’enregistrement SOA — autorité d’une zone DNS',
            'meta_d' => 'Consultez gratuitement l’enregistrement SOA d’un domaine : serveur de noms principal, adresse de l’administrateur, numéro de série de la zone et délais d’actualisation, de nouvelle tentative et d’expiration.',
            'h1a' => 'Explorez le cœur',
            'h1b' => 'de la zone DNS.',
            'lead' => 'Saisissez un domaine pour afficher son enregistrement SOA : serveur de noms principal, numéro de série et délais de synchronisation de la zone.',
            'intro' => 'L’enregistrement SOA (Start of Authority) contient les informations essentielles de chaque zone DNS : serveur de noms principal, adresse de l’administrateur, numéro de série (à augmenter à chaque modification), intervalles d’actualisation, de nouvelle tentative et d’expiration. Il est indispensable à la synchronisation des serveurs de noms principal et secondaires.',
            'faq' => [
                0 => [
                    'q' => 'Qu’est-ce qu’un enregistrement SOA ?',
                    'a' => 'L’enregistrement de base de chaque zone, qui définit l’autorité du DNS et les paramètres de synchronisation.',
                ],
                1 => [
                    'q' => 'À quoi sert le numéro de série SOA ?',
                    'a' => 'C’est la version de la zone : un numéro de série plus élevé indique aux serveurs de noms secondaires qu’ils doivent effectuer une mise à jour.',
                ],
                2 => [
                    'q' => 'Combien d’enregistrements SOA par zone ?',
                    'a' => 'Exactement un ; l’enregistrement SOA est toujours le premier de la zone.',
                ],
            ],
        ],
        'ar' => [
            'meta_t' => 'فحص سجل SOA — التحقّق من مرجعية منطقة DNS',
            'meta_d' => 'اعرض سجل SOA للنطاق مجانًا: خادم الأسماء الأساسي، وبريد المسؤول، والرقم التسلسلي للمنطقة، ومهل التحديث وإعادة المحاولة وانتهاء الصلاحية.',
            'h1a' => 'تعرّف إلى أساس',
            'h1b' => 'منطقة DNS.',
            'lead' => 'أدخل نطاقًا لعرض سجل SOA الخاص به: خادم الأسماء الأساسي، والرقم التسلسلي، ومهل مزامنة المنطقة.',
            'intro' => 'يتضمّن سجل SOA (Start of Authority) المعلومات الأساسية لكل منطقة DNS: خادم الأسماء الأساسي، وبريد المسؤول، والرقم التسلسلي الذي يجب أن يزداد مع كل تغيير، ومهل التحديث وإعادة المحاولة وانتهاء الصلاحية. وهذا السجل ضروري لمزامنة خوادم الأسماء الأساسية والثانوية.',
            'faq' => [
                0 => [
                    'q' => 'ما سجل SOA؟',
                    'a' => 'هو السجل الأساسي لكل منطقة ويحدّد مرجعية DNS ومعلمات المزامنة.',
                ],
                1 => [
                    'q' => 'ما فائدة الرقم التسلسلي في سجل SOA؟',
                    'a' => 'يمثّل إصدار المنطقة؛ فعندما تلاحظ خوادم الأسماء الثانوية رقمًا تسلسليًا أعلى، تعلم أن عليها تحديث المنطقة.',
                ],
                2 => [
                    'q' => 'كم سجل SOA يوجد في كل منطقة؟',
                    'a' => 'سجل واحد فقط، ويكون سجل SOA دائمًا أول سجل في المنطقة.',
                ],
            ],
        ],
    ],
    'caa' => [
        'ru' => [
            'meta_t' => 'Проверка записи CAA — управление выдачей сертификатов SSL',
            'meta_d' => 'Бесплатно проверьте запись CAA домена и узнайте, каким центрам сертификации разрешено выдавать SSL для вашего домена.',
            'h1a' => 'Кто вправе выдать',
            'h1b' => 'ваш SSL-сертификат?',
            'lead' => 'Введите домен, чтобы узнать, каким центрам сертификации (CA) его запись CAA разрешает выдавать SSL.',
            'intro' => 'Запись CAA позволяет точно указать, каким центрам сертификации (например, Let\'s Encrypt или DigiCert) разрешено выдавать сертификаты SSL для вашего домена. Это важный уровень защиты от ошибочной выдачи сертификатов. Без записи CAA любой центр может выдать сертификат.',
            'faq' => [
                0 => [
                    'q' => 'Что такое запись CAA?',
                    'a' => 'Запись, определяющая, какие центры сертификации могут выдавать SSL для домена.',
                ],
                1 => [
                    'q' => 'Обязательна ли запись CAA?',
                    'a' => 'Нет, но настоятельно рекомендуется: она помогает предотвратить несанкционированную выдачу сертификатов.',
                ],
                2 => [
                    'q' => 'Что, если у меня нет записи CAA?',
                    'a' => 'Любой центр сертификации может выдать SSL для вашего домена, что нежелательно с точки зрения безопасности.',
                ],
            ],
        ],
        'az' => [
            'meta_t' => 'CAA qeydinin yoxlanması — SSL sertifikatlarının verilməsinə nəzarət',
            'meta_d' => 'Domenin CAA qeydini ödənişsiz yoxlayın və domeniniz üçün SSL sertifikatı verməyə hansı sertifikatlaşdırma mərkəzlərinin icazəli olduğunu görün.',
            'h1a' => 'SSL sertifikatınızı',
            'h1b' => 'kim verə bilər?',
            'lead' => 'Domeni daxil edin və CAA qeydinin hansı sertifikatlaşdırma mərkəzlərinə (CA) SSL sertifikatı verməyə icazə verdiyini öyrənin.',
            'intro' => 'CAA qeydi domeniniz üçün SSL sertifikatı verməyə hansı sertifikatlaşdırma mərkəzlərinin (məsələn, Let\'s Encrypt və ya DigiCert) icazəsi olduğunu dəqiq müəyyən etməyə imkan verir. Bu, sertifikatların yanlış verilməsinə qarşı vacib təhlükəsizlik qatıdır. CAA qeydi yoxdursa, istənilən sertifikatlaşdırma mərkəzi sertifikat verə bilər.',
            'faq' => [
                0 => [
                    'q' => 'CAA qeydi nədir?',
                    'a' => 'Domen üçün SSL sertifikatı verə bilən sertifikatlaşdırma mərkəzlərini müəyyən edən qeyddir.',
                ],
                1 => [
                    'q' => 'CAA qeydi məcburidirmi?',
                    'a' => 'Məcburi deyil, lakin qətiyyətlə tövsiyə olunur; icazəsiz sertifikat verilməsinin qarşısını almağa kömək edir.',
                ],
                2 => [
                    'q' => 'CAA qeydim yoxdursa, nə baş verir?',
                    'a' => 'İstənilən sertifikatlaşdırma mərkəzi domeniniz üçün SSL sertifikatı verə bilər; təhlükəsizlik baxımından bu, optimal deyil.',
                ],
            ],
        ],
        'fr' => [
            'meta_t' => 'Vérification de l’enregistrement CAA — contrôler l’émission de certificats SSL',
            'meta_d' => 'Consultez gratuitement l’enregistrement CAA de votre domaine et identifiez les autorités de certification autorisées à émettre ses certificats SSL.',
            'h1a' => 'Qui peut émettre',
            'h1b' => 'votre certificat SSL ?',
            'lead' => 'Saisissez un domaine pour connaître les autorités de certification (CA) auxquelles son enregistrement CAA permet d’émettre des certificats SSL.',
            'intro' => 'L’enregistrement CAA permet de préciser quelles autorités de certification (comme Let\'s Encrypt ou DigiCert) sont autorisées à émettre des certificats SSL pour votre domaine. C’est une protection importante contre l’émission erronée de certificats. Sans enregistrement CAA, toute autorité peut émettre un certificat.',
            'faq' => [
                0 => [
                    'q' => 'Qu’est-ce qu’un enregistrement CAA ?',
                    'a' => 'Un enregistrement qui détermine les autorités de certification autorisées à émettre des certificats SSL pour un domaine.',
                ],
                1 => [
                    'q' => 'L’enregistrement CAA est-il obligatoire ?',
                    'a' => 'Non, mais il est vivement recommandé pour empêcher l’émission non autorisée de certificats.',
                ],
                2 => [
                    'q' => 'Que se passe-t-il sans enregistrement CAA ?',
                    'a' => 'Toute autorité de certification peut émettre un certificat SSL pour votre domaine, ce qui n’est pas idéal pour la sécurité.',
                ],
            ],
        ],
        'ar' => [
            'meta_t' => 'فحص سجل CAA — التحكّم في إصدار شهادات SSL',
            'meta_d' => 'استعلم مجانًا عن سجل CAA للنطاق واعرف جهات التصديق المسموح لها بإصدار شهادات SSL لنطاقك.',
            'h1a' => 'من يحقّ له إصدار',
            'h1b' => 'شهادة SSL الخاصة بك؟',
            'lead' => 'أدخل نطاقًا لمعرفة جهات التصديق (CA) التي يسمح لها سجل CAA بإصدار شهادات SSL.',
            'intro' => 'يتيح سجل CAA تحديد جهات التصديق، مثل Let\'s Encrypt أو DigiCert، المسموح لها بإصدار شهادات SSL لنطاقك. وهو طبقة أمان مهمة ضد إصدار الشهادات بطريقة غير صحيحة. عند غياب سجل CAA، يمكن لأي جهة تصديق إصدار شهادة.',
            'faq' => [
                0 => [
                    'q' => 'ما سجل CAA؟',
                    'a' => 'هو سجل يحدّد جهات التصديق التي يجوز لها إصدار شهادات SSL لنطاق معيّن.',
                ],
                1 => [
                    'q' => 'هل سجل CAA إلزامي؟',
                    'a' => 'ليس إلزاميًا، لكن يُوصى به بشدة لأنه يساعد على منع إصدار الشهادات دون تفويض.',
                ],
                2 => [
                    'q' => 'ماذا لو لم يكن لدي سجل CAA؟',
                    'a' => 'يمكن لأي جهة تصديق إصدار شهادة SSL لنطاقك، وهو أمر غير مثالي من ناحية الأمان.',
                ],
            ],
        ],
    ],
    'reverse' => [
        'ru' => [
            'meta_t' => 'Обратный поиск DNS (PTR) — имя хоста по IP',
            'meta_d' => 'Бесплатно проверьте запись PTR (обратный DNS) любого IP и узнайте соответствующее имя хоста — это важно для репутации почты.',
            'h1a' => 'От IP до',
            'h1b' => 'имени хоста.',
            'lead' => 'Введите IP-адрес, чтобы узнать соответствующее ему имя хоста (запись PTR).',
            'intro' => 'Обратный DNS работает противоположно обычному поиску: он определяет имя хоста по IP-адресу. Корректная запись PTR особенно важна для почтовых серверов: многие службы помечают или отклоняют письма, отправленные с IP без действительной записи PTR.',
            'faq' => [
                0 => [
                    'q' => 'Что такое обратный DNS?',
                    'a' => 'Обратный поиск, который сопоставляет IP с именем хоста с помощью записи PTR.',
                ],
                1 => [
                    'q' => 'Почему PTR важна для почты?',
                    'a' => 'Принимающие серверы часто проверяют отправителя, сопоставляя PTR с именем хоста; без этого письма рискуют попасть в спам.',
                ],
                2 => [
                    'q' => 'Кто настраивает запись PTR?',
                    'a' => 'Владелец блока IP-адресов (обычно дата-центр или поставщик сервера), а не владелец домена.',
                ],
            ],
        ],
        'az' => [
            'meta_t' => 'Tərs DNS (PTR) sorğusu — IP ünvanından host adı',
            'meta_d' => 'İstənilən IP ünvanının PTR (tərs DNS) qeydini ödənişsiz yoxlayın və onun hansı host adına uyğun gəldiyini öyrənin — bu, e-poçt nüfuzu üçün vacibdir.',
            'h1a' => 'IP ünvanından',
            'h1b' => 'host adına.',
            'lead' => 'IP ünvanını daxil edin və ona uyğun host adını (PTR qeydini) görün.',
            'intro' => 'Tərs DNS adi sorğunun əksinə işləyir: IP ünvanından host adını müəyyən edir. Düzgün PTR qeydi xüsusilə poçt serverləri üçün vacibdir; bir çox xidmət etibarlı PTR qeydi olmayan IP ünvanından gələn məktubları işarələyir və ya rədd edir.',
            'faq' => [
                0 => [
                    'q' => 'Tərs DNS nədir?',
                    'a' => 'PTR qeydindən istifadə edərək IP ünvanına uyğun host adını müəyyən edən tərs sorğudur.',
                ],
                1 => [
                    'q' => 'PTR e-poçt üçün niyə vacibdir?',
                    'a' => 'Qəbuledici serverlər çox vaxt PTR qeydini host adı ilə müqayisə edərək göndərənin etibarlılığını yoxlayırlar; qeyd olmadıqda məktublar spam kimi işarələnə bilər.',
                ],
                2 => [
                    'q' => 'PTR qeydini kim təyin edir?',
                    'a' => 'Domen sahibi deyil, IP ünvan bloku sahibi (adətən məlumat mərkəzi və ya server təminatçısı).',
                ],
            ],
        ],
        'fr' => [
            'meta_t' => 'Recherche DNS inverse (PTR) — nom d’hôte à partir d’une IP',
            'meta_d' => 'Consultez gratuitement l’enregistrement PTR (DNS inverse) d’une adresse IP et identifiez le nom d’hôte associé, important pour la réputation de messagerie.',
            'h1a' => 'De l’adresse IP',
            'h1b' => 'au nom d’hôte.',
            'lead' => 'Saisissez une adresse IP pour connaître le nom d’hôte auquel elle correspond (enregistrement PTR).',
            'intro' => 'Le DNS inverse fonctionne à l’opposé d’une recherche classique : il détermine un nom d’hôte à partir d’une adresse IP. Un enregistrement PTR valide est particulièrement important pour les serveurs de messagerie, car de nombreux services signalent ou rejettent les courriels envoyés depuis une IP dépourvue de PTR valide.',
            'faq' => [
                0 => [
                    'q' => 'Qu’est-ce que le DNS inverse ?',
                    'a' => 'Une recherche inverse qui associe une adresse IP à un nom d’hôte au moyen de l’enregistrement PTR.',
                ],
                1 => [
                    'q' => 'Pourquoi le PTR est-il important pour le courrier électronique ?',
                    'a' => 'Les serveurs destinataires vérifient souvent la légitimité de l’expéditeur en associant le PTR au nom d’hôte ; son absence risque de faire classer les messages comme indésirables.',
                ],
                2 => [
                    'q' => 'Qui configure l’enregistrement PTR ?',
                    'a' => 'Le propriétaire du bloc d’adresses IP (généralement le centre de données ou le fournisseur du serveur), et non le propriétaire du domaine.',
                ],
            ],
        ],
        'ar' => [
            'meta_t' => 'استعلام DNS العكسي (PTR) — اسم المضيف من عنوان IP',
            'meta_d' => 'استعلم مجانًا عن سجل PTR (نظام DNS العكسي) لأي عنوان IP لمعرفة اسم المضيف المرتبط به؛ وهو أمر مهم لسمعة البريد.',
            'h1a' => 'من عنوان IP إلى',
            'h1b' => 'اسم المضيف.',
            'lead' => 'أدخل عنوان IP لعرض اسم المضيف الذي يشير إليه (سجل PTR).',
            'intro' => 'يعمل نظام DNS العكسي عكس الاستعلام المعتاد: ينتقل من عنوان IP إلى اسم المضيف. ويكتسب سجل PTR الصحيح أهمية خاصة لخوادم البريد؛ إذ تُعلّم خدمات عديدة الرسائل أو ترفضها إذا كان عنوان IP المرسل يفتقر إلى سجل PTR صالح.',
            'faq' => [
                0 => [
                    'q' => 'ما نظام DNS العكسي؟',
                    'a' => 'استعلام عكسي يربط عنوان IP باسم مضيف باستخدام سجل PTR.',
                ],
                1 => [
                    'q' => 'لماذا يُعدّ سجل PTR مهمًا للبريد الإلكتروني؟',
                    'a' => 'غالبًا ما تتحقّق الخوادم المستقبِلة من شرعية المرسل بمطابقة سجل PTR مع اسم المضيف؛ وقد يؤدي غيابه إلى تصنيف الرسالة كبريد مزعج.',
                ],
                2 => [
                    'q' => 'من يضبط سجل PTR؟',
                    'a' => 'يضبطه مالك كتلة عناوين IP، وهو عادةً مركز البيانات أو مزوّد الخادم، وليس مالك النطاق.',
                ],
            ],
        ],
    ],
    'dnssec' => [
        'ru' => [
            'meta_t' => 'Проверка DNSSEC — подпись DNS домена',
            'meta_d' => 'Бесплатно проверьте DNSSEC домена: включена ли подпись DNS, действительна ли она и существуют ли записи DS и DNSKEY.',
            'h1a' => 'Подписана ли ваша',
            'h1b' => 'зона DNS?',
            'lead' => 'Введите домен, чтобы узнать, включён ли DNSSEC, аутентифицированы ли ответы и существуют ли записи DS/DNSKEY.',
            'intro' => 'DNSSEC цифровым образом подписывает записи DNS, защищая от подделки и отравления кэша (подмены DNS). При включённом DNSSEC резолверы могут убедиться, что полученный ответ не изменён. Инструмент проверяет действительность подписи (флаг AD) и наличие записей DS и DNSKEY.',
            'faq' => [
                0 => [
                    'q' => 'Что такое DNSSEC?',
                    'a' => 'Уровень защиты, который цифровым образом подписывает записи DNS для предотвращения подделки и изменения.',
                ],
                1 => [
                    'q' => 'Что означает флаг AD?',
                    'a' => 'Authenticated Data — резолвер смог проверить подпись DNSSEC ответа.',
                ],
                2 => [
                    'q' => 'Как включить DNSSEC?',
                    'a' => 'Включите эту функцию в панели DNS и зарегистрируйте запись DS у регистратора домена; ServerNet может помочь с настройкой.',
                ],
            ],
        ],
        'az' => [
            'meta_t' => 'DNSSEC yoxlaması — domenin DNS imzası',
            'meta_d' => 'Domenin DNSSEC vəziyyətini ödənişsiz yoxlayın: DNS imzasının aktiv və etibarlı olduğunu, DS və DNSKEY qeydlərinin mövcudluğunu görün.',
            'h1a' => 'DNS sisteminiz',
            'h1b' => 'imzalanıbmı?',
            'lead' => 'Domeni daxil edin və DNSSEC-in aktiv olub-olmadığını, cavabların doğrulandığını, DS/DNSKEY qeydlərinin mövcudluğunu yoxlayın.',
            'intro' => 'DNSSEC DNS qeydlərini rəqəmsal imzalayaraq saxtalaşdırma və keşin zəhərlənməsinin (DNS saxtalaşdırılması) qarşısını alır. DNSSEC aktiv olduqda sorğu həll edən serverlər aldıqları cavabın dəyişdirilmədiyinə əmin ola bilirlər. Alət etibarlı imzanı (AD göstəricisini), DS və DNSKEY qeydlərini yoxlayır.',
            'faq' => [
                0 => [
                    'q' => 'DNSSEC nədir?',
                    'a' => 'DNS qeydlərini rəqəmsal imzalayıb saxtalaşdırma və müdaxilənin qarşısını alan təhlükəsizlik qatıdır.',
                ],
                1 => [
                    'q' => 'AD göstəricisi nə deməkdir?',
                    'a' => 'Authenticated Data (doğrulanmış məlumat) — sorğu həll edən server cavabın DNSSEC imzasını doğrulaya bilib.',
                ],
                2 => [
                    'q' => 'DNSSEC-i necə aktiv edim?',
                    'a' => 'Onu DNS panelində aktiv edin və DS qeydini domen qeydiyyatçısında qeydiyyatdan keçirin; ServerNet sizə bələdçilik edə bilər.',
                ],
            ],
        ],
        'fr' => [
            'meta_t' => 'Vérification DNSSEC — signature DNS d’un domaine',
            'meta_d' => 'Vérifiez gratuitement le statut DNSSEC d’un domaine : signature DNS activée et valide, présence des enregistrements DS et DNSKEY.',
            'h1a' => 'Votre DNS est-il',
            'h1b' => 'signé ?',
            'lead' => 'Saisissez un domaine pour vérifier si DNSSEC est activé, si les réponses sont authentifiées et si les enregistrements DS/DNSKEY existent.',
            'intro' => 'DNSSEC signe numériquement les enregistrements DNS pour prévenir les falsifications et l’empoisonnement du cache (usurpation DNS). Lorsqu’il est activé, les résolveurs peuvent vérifier que la réponse reçue n’a pas été altérée. Cet outil contrôle la validité de la signature (indicateur AD) et la présence des enregistrements DS et DNSKEY.',
            'faq' => [
                0 => [
                    'q' => 'Qu’est-ce que DNSSEC ?',
                    'a' => 'Une couche de sécurité qui signe numériquement les enregistrements DNS pour prévenir les falsifications et altérations.',
                ],
                1 => [
                    'q' => 'Que signifie l’indicateur AD ?',
                    'a' => 'Authenticated Data (données authentifiées) : le résolveur a pu vérifier la signature DNSSEC de la réponse.',
                ],
                2 => [
                    'q' => 'Comment activer DNSSEC ?',
                    'a' => 'Activez-le dans votre panneau DNS et enregistrez l’enregistrement DS auprès de votre bureau d’enregistrement ; ServerNet peut vous guider.',
                ],
            ],
        ],
        'ar' => [
            'meta_t' => 'فحص DNSSEC — التحقّق من توقيع DNS للنطاق',
            'meta_d' => 'تحقّق مجانًا من حالة DNSSEC للنطاق: هل توقيع DNS مفعّل وصالح، وهل يوجد السجلان DS وDNSKEY؟',
            'h1a' => 'هل نظام DNS الخاص بك',
            'h1b' => 'موقّع؟',
            'lead' => 'أدخل نطاقًا للتحقّق من تفعيل DNSSEC وتوثيق الإجابات ووجود سجلات DS/DNSKEY.',
            'intro' => 'يوقّع DNSSEC سجلات DNS رقميًا للحماية من التزوير وتسميم ذاكرة التخزين المؤقت (انتحال DNS). وعند تفعيله، يمكن للمحلِّلات التأكّد من عدم التلاعب بالإجابة المستلمة. تفحص الأداة صلاحية التوقيع (علامة AD) ووجود سجلي DS وDNSKEY.',
            'faq' => [
                0 => [
                    'q' => 'ما DNSSEC؟',
                    'a' => 'طبقة أمان توقّع سجلات DNS رقميًا للحماية من التزوير والتلاعب.',
                ],
                1 => [
                    'q' => 'ماذا تعني علامة AD؟',
                    'a' => 'Authenticated Data (بيانات موثّقة)؛ أي إن المحلِّل تمكّن من التحقّق من توقيع DNSSEC للإجابة.',
                ],
                2 => [
                    'q' => 'كيف أفعّل DNSSEC؟',
                    'a' => 'فعّله في لوحة DNS وسجّل سجل DS لدى مسجّل النطاق؛ يمكن لفريق ServerNet إرشادك.',
                ],
            ],
        ],
    ],
    'propagation' => [
        'ru' => [
            'meta_t' => 'Проверка распространения DNS — глобальный тест записей',
            'meta_d' => 'Проверьте распространение DNS домена через глобальные резолверы (Google, Cloudflare, Quad9) и узнайте, действуют ли изменения DNS повсюду.',
            'h1a' => 'Распространились ли изменения DNS',
            'h1b' => 'по всему миру?',
            'lead' => 'Введите домен, чтобы одновременно сравнить его запись в нескольких общедоступных резолверах и увидеть статус распространения.',
            'intro' => 'При изменении записи DNS данные распространяются по резолверам всего мира; из-за кэширования это может занять до 48 часов. Инструмент одновременно запрашивает запись у нескольких надёжных публичных резолверов (Google, Cloudflare, Quad9), чтобы показать, совпадают ли их ответы или распространение ещё продолжается.',
            'faq' => [
                0 => [
                    'q' => 'Что такое распространение DNS?',
                    'a' => 'Процесс вступления изменения DNS в силу на резолверах по всему миру, замедляемый кэшированием.',
                ],
                1 => [
                    'q' => 'Почему результаты различаются?',
                    'a' => 'Изменение ещё не распространилось полностью: в кэше некоторых резолверов осталась старая версия.',
                ],
                2 => [
                    'q' => 'Сколько времени занимает распространение?',
                    'a' => 'В зависимости от TTL обычно от нескольких минут до 48 часов; меньший TTL ускоряет процесс.',
                ],
            ],
        ],
        'az' => [
            'meta_t' => 'DNS yayılmasının yoxlanması — qlobal qeyd testi',
            'meta_d' => 'Domenin DNS yayılmasını bir neçə qlobal sorğu həlledicisində (Google, Cloudflare, Quad9) yoxlayın və DNS dəyişikliklərinin hər yerdə qüvvədə olub-olmadığını görün.',
            'h1a' => 'DNS dəyişiklikləri',
            'h1b' => 'bütün dünyada qüvvədədirmi?',
            'lead' => 'Domeni daxil edin, qeydini eyni anda bir neçə açıq sorğu həlledicisi üzrə müqayisə edin və yayılma vəziyyətinə baxın.',
            'intro' => 'DNS qeydini dəyişdikdə bu, dünyadakı sorğu həlledicilərinə yayılmalıdır; keşləmə səbəbindən proses 48 saata qədər çəkə bilər. Alət eyni anda etibarlı açıq sorğu həlledicilərində (Google, Cloudflare, Quad9) qeydinizi sorğulayır və cavabların uyğun gəldiyini, yaxud yayılmanın hələ davam etdiyini göstərir.',
            'faq' => [
                0 => [
                    'q' => 'DNS yayılması nədir?',
                    'a' => 'DNS dəyişikliyinin dünyadakı sorğu həlledicilərində qüvvəyə minməsi prosesidir; keşləmə onu ləngidir.',
                ],
                1 => [
                    'q' => 'Nəticələr niyə fərqlidir?',
                    'a' => 'Dəyişiklik tam yayılmayıb; bəzi sorğu həllediciləri hələ köhnə versiyanı keşdə saxlayır.',
                ],
                2 => [
                    'q' => 'Yayılma nə qədər çəkir?',
                    'a' => 'TTL dəyərindən asılı olaraq adətən bir neçə dəqiqədən 48 saata qədər; aşağı TTL yayılmanı sürətləndirir.',
                ],
            ],
        ],
        'fr' => [
            'meta_t' => 'Vérification de la propagation DNS — test mondial des enregistrements',
            'meta_d' => 'Vérifiez la propagation DNS d’un domaine auprès de plusieurs résolveurs mondiaux (Google, Cloudflare, Quad9) et voyez si vos modifications DNS sont effectives partout.',
            'h1a' => 'Les modifications DNS sont-elles',
            'h1b' => 'effectives partout dans le monde ?',
            'lead' => 'Saisissez un domaine pour comparer son enregistrement auprès de plusieurs résolveurs publics simultanément et connaître l’état de la propagation.',
            'intro' => 'Lorsque vous modifiez un enregistrement DNS, le changement doit se propager aux résolveurs du monde entier, ce qui peut prendre jusqu’à 48 heures en raison du cache. Cet outil interroge simultanément plusieurs résolveurs publics fiables (Google, Cloudflare, Quad9) pour vérifier si leurs réponses concordent ou si la propagation est encore en cours.',
            'faq' => [
                0 => [
                    'q' => 'Qu’est-ce que la propagation DNS ?',
                    'a' => 'Le processus par lequel une modification DNS devient effective chez les résolveurs du monde entier, avec un délai lié au cache.',
                ],
                1 => [
                    'q' => 'Pourquoi les résultats diffèrent-ils ?',
                    'a' => 'La modification n’est pas encore entièrement propagée : certains résolveurs conservent l’ancienne version en cache.',
                ],
                2 => [
                    'q' => 'Combien de temps dure la propagation ?',
                    'a' => 'Selon le TTL, généralement de quelques minutes à 48 heures ; un TTL plus faible accélère le processus.',
                ],
            ],
        ],
        'ar' => [
            'meta_t' => 'فحص انتشار DNS — اختبار السجلات عالميًا',
            'meta_d' => 'تحقّق من انتشار DNS لنطاقك عبر عدة محلِّلات عالمية (Google وCloudflare وQuad9)، لمعرفة ما إذا كانت تغييرات DNS نافذة في كل مكان.',
            'h1a' => 'هل انتشرت تغييرات DNS',
            'h1b' => 'في جميع أنحاء العالم؟',
            'lead' => 'أدخل نطاقًا لمقارنة سجله عبر عدة محلِّلات عامة في الوقت نفسه ومعرفة حالة الانتشار.',
            'intro' => 'عند تغيير سجل DNS، يجب أن ينتشر التغيير إلى المحلِّلات حول العالم، وقد يستغرق ذلك 48 ساعة بسبب التخزين المؤقت. تستعلم الأداة عن سجلك بالتزامن من عدة محلِّلات عامة موثوقة (Google وCloudflare وQuad9) لتبيّن ما إذا كانت نتائجها متطابقة أم أن الانتشار ما زال جاريًا.',
            'faq' => [
                0 => [
                    'q' => 'ما انتشار DNS؟',
                    'a' => 'عملية نفاذ تغيير DNS لدى المحلِّلات حول العالم، وقد تتأخر بسبب التخزين المؤقت.',
                ],
                1 => [
                    'q' => 'لماذا تختلف النتائج؟',
                    'a' => 'لم يكتمل انتشار التغيير بعد؛ فما زالت بعض المحلِّلات تحتفظ بالإصدار القديم في ذاكرة التخزين المؤقت.',
                ],
                2 => [
                    'q' => 'كم يستغرق الانتشار؟',
                    'a' => 'بحسب قيمة TTL، يستغرق عادةً من بضع دقائق إلى 48 ساعة؛ وكلما انخفضت قيمة TTL تسارعت العملية.',
                ],
            ],
        ],
    ],
    'ssl' => [
        'ru' => [
            'meta_t' => 'Проверка сертификата SSL — действительность HTTPS и срок истечения',
            'meta_d' => 'Бесплатно проверьте сертификат SSL/TLS домена: действительность, срок истечения, издателя, охватываемые домены и оставшиеся дни.',
            'h1a' => 'В порядке ли ваш',
            'h1b' => 'сертификат HTTPS?',
            'lead' => 'Введите домен, чтобы проверить действительность сертификата SSL, дату истечения, издателя и охватываемые домены.',
            'intro' => 'Сертификат SSL/TLS шифрует соединение посетителей и обеспечивает значок замка в браузере. Просроченный или недействительный сертификат вызывает предупреждение безопасности браузера и отпугивает пользователей. Инструмент получает сертификат непосредственно с сервера, показывает его действительность, дату истечения, издателя и охватываемые домены (SAN).',
            'faq' => [
                0 => [
                    'q' => 'Что проверяет этот инструмент?',
                    'a' => 'Текущую действительность сертификата, даты выдачи и истечения, выдавший центр и все охватываемые домены.',
                ],
                1 => [
                    'q' => 'Сколько дней до истечения сертификата?',
                    'a' => 'В результате указано количество оставшихся дней; продлите сертификат до того, как останется менее 15 дней.',
                ],
                2 => [
                    'q' => 'Что делать, если срок сертификата истёк?',
                    'a' => 'Немедленно продлите или перевыпустите его; ServerNet устанавливает как бесплатные, так и платные сертификаты.',
                ],
            ],
        ],
        'az' => [
            'meta_t' => 'SSL sertifikatının yoxlanması — HTTPS etibarlılığı və bitmə tarixi',
            'meta_d' => 'Domenin SSL/TLS sertifikatını ödənişsiz yoxlayın: etibarlılıq, bitmə tarixi, verən qurum, əhatə olunan domenlər və qalan günlər.',
            'h1a' => 'HTTPS sertifikatınız',
            'h1b' => 'etibarlıdırmı?',
            'lead' => 'Domeni daxil edin, SSL sertifikatının etibarlılığını, bitmə tarixini, verən qurumu və əhatə etdiyi domenləri görün.',
            'intro' => 'SSL/TLS sertifikatı ziyarətçilərin bağlantısını şifrələyir və brauzerdə qıfıl işarəsini göstərməyə imkan verir. Müddəti bitmiş və ya etibarsız sertifikat brauzerin təhlükəsizlik xəbərdarlığına və istifadəçilərin saytdan uzaqlaşmasına səbəb olur. Alət sertifikatı birbaşa serverdən oxuyur, etibarlılığını, bitmə tarixini, verən qurumu və əhatə olunan domenləri (SAN) göstərir.',
            'faq' => [
                0 => [
                    'q' => 'Bu alət nəyi yoxlayır?',
                    'a' => 'Sertifikatın cari etibarlılığını, verilmə və bitmə tarixlərini, verən qurumu və əhatə olunan bütün domenləri.',
                ],
                1 => [
                    'q' => 'Sertifikatımın bitməsinə neçə gün qalıb?',
                    'a' => 'Nəticədə «qalan günlər» göstərilir; 15 gün qalmamış sertifikatı yeniləyin.',
                ],
                2 => [
                    'q' => 'Sertifikatımın müddəti bitibsə, nə etməliyəm?',
                    'a' => 'Dərhal yeniləyin və ya yenidən verilməsini təmin edin; ServerNet həm ödənişsiz, həm də ödənişli sertifikatlar quraşdırır.',
                ],
            ],
        ],
        'fr' => [
            'meta_t' => 'Vérification du certificat SSL — validité et expiration HTTPS',
            'meta_d' => 'Vérifiez gratuitement le certificat SSL/TLS d’un domaine : validité, date d’expiration, émetteur, domaines couverts et jours restants.',
            'h1a' => 'Votre certificat HTTPS',
            'h1b' => 'est-il valide ?',
            'lead' => 'Saisissez un domaine pour afficher la validité du certificat SSL, sa date d’expiration, son émetteur et les domaines qu’il couvre.',
            'intro' => 'Un certificat SSL/TLS chiffre la connexion de vos visiteurs et permet l’affichage du cadenas dans le navigateur. Un certificat expiré ou invalide déclenche une alerte de sécurité et fait fuir les utilisateurs. Cet outil lit le certificat directement sur le serveur et affiche sa validité, son expiration, son émetteur et les domaines couverts (SAN).',
            'faq' => [
                0 => [
                    'q' => 'Que vérifie cet outil ?',
                    'a' => 'La validité actuelle du certificat, ses dates d’émission et d’expiration, l’autorité émettrice et tous les domaines couverts.',
                ],
                1 => [
                    'q' => 'Combien de jours restent avant l’expiration de mon certificat ?',
                    'a' => 'Le résultat affiche les « jours restants » ; renouvelez le certificat avant qu’il ne reste moins de 15 jours.',
                ],
                2 => [
                    'q' => 'Que faire si mon certificat a expiré ?',
                    'a' => 'Renouvelez-le ou faites-le réémettre immédiatement ; ServerNet installe des certificats gratuits et payants.',
                ],
            ],
        ],
        'ar' => [
            'meta_t' => 'فحص شهادة SSL — صلاحية HTTPS وتاريخ انتهاء الشهادة',
            'meta_d' => 'افحص شهادة SSL/TLS لأي نطاق مجانًا: الصلاحية، وتاريخ الانتهاء، والجهة المصدرة، والنطاقات المشمولة، والأيام المتبقية.',
            'h1a' => 'هل شهادة HTTPS لديك',
            'h1b' => 'سليمة؟',
            'lead' => 'أدخل نطاقًا للاطّلاع على صلاحية شهادة SSL، وتاريخ انتهائها، والجهة المصدرة، والنطاقات التي تغطيها.',
            'intro' => 'تشفّر شهادة SSL/TLS اتصال الزائر وتتيح ظهور رمز القفل في المتصفّح. وتؤدي الشهادة المنتهية أو غير الصالحة إلى تحذير أمني من المتصفّح ونفور المستخدمين. تقرأ الأداة الشهادة مباشرةً من الخادم وتبيّن صلاحيتها وتاريخ انتهائها والجهة المصدرة والنطاقات المشمولة (SAN).',
            'faq' => [
                0 => [
                    'q' => 'ماذا تفحص هذه الأداة؟',
                    'a' => 'صلاحية الشهادة الحالية، وتاريخا إصدارها وانتهائها، والجهة المصدرة، وجميع النطاقات التي تغطيها.',
                ],
                1 => [
                    'q' => 'كم يومًا متبقيًا قبل انتهاء شهادتي؟',
                    'a' => 'تعرض النتيجة «الأيام المتبقية»؛ جدّد الشهادة قبل أن يقلّ المتبقي عن 15 يومًا.',
                ],
                2 => [
                    'q' => 'ماذا أفعل إذا انتهت صلاحية شهادتي؟',
                    'a' => 'جدّدها أو أعد إصدارها فورًا؛ يوفّر ServerNet تثبيت الشهادات المجانية والمدفوعة.',
                ],
            ],
        ],
    ],

    'ports' => [
        'ru' => [
            'meta_t' => 'Онлайн-проверка портов — открытые порты вашего сервера',
            'meta_d' => 'Бесплатно проверьте распространённые порты своего сервера или домена и узнайте, какие из них открыты (SSH, HTTP, HTTPS, FTP, базы данных и другие).',
            'h1a' => 'Какие порты',
            'h1b' => 'открыты?',
            'lead' => 'Введите домен или IP своего сервера, чтобы узнать, какие распространённые порты открыты или закрыты.',
            'intro' => 'Проверка портов показывает, какие службы вашего сервера доступны извне. Открытый порт означает, что его прослушивает служба (например, 443 для HTTPS). Лишние открытые порты увеличивают поверхность атаки; инструмент проверяет распространённые порты, помогая вам оценить защищённость своего сервера.',
            'faq' => [
                0 => [
                    'q' => 'Что делает проверка портов?',
                    'a' => 'Проверяет, какие TCP-порты сервера открыты и доступны извне.',
                ],
                1 => [
                    'q' => 'Какие порты проверяются?',
                    'a' => 'Распространённые порты, например SSH(22), HTTP(80), HTTPS(443), FTP(21), а также порты почты и баз данных.',
                ],
                2 => [
                    'q' => 'Законна ли проверка портов?',
                    'a' => 'Проверять собственный сервер допустимо; используйте инструмент для диагностики и проверки безопасности только систем, которые вам разрешено проверять.',
                ],
            ],
        ],
        'az' => [
            'meta_t' => 'Onlayn port yoxlayıcısı — serverinizin açıq portlarını yoxlayın',
            'meta_d' => 'Serverinizin və ya domeninizin geniş istifadə olunan portlarını ödənişsiz yoxlayın; hansı portların (SSH, HTTP, HTTPS, FTP, verilənlər bazası və digərləri) açıq olduğunu görün.',
            'h1a' => 'Hansı portlar',
            'h1b' => 'açıqdır?',
            'lead' => 'Öz domeninizi və ya IP ünvanınızı daxil edin və serverin geniş istifadə olunan portlarının açıq və ya bağlı olduğunu görün.',
            'intro' => 'Port yoxlaması serverinizdə hansı xidmətlərin kənardan əlçatan olduğunu göstərir. Açıq port həmin portda xidmətin dinləmədə olması deməkdir (məsələn, HTTPS üçün 443). Lazımsız açıq portlar hücum səthini genişləndirir; bu alət geniş istifadə olunan portları yoxlayaraq öz serverinizin təhlükəsizliyini qiymətləndirməyə kömək edir.',
            'faq' => [
                0 => [
                    'q' => 'Port yoxlaması nə edir?',
                    'a' => 'Serverin hansı TCP portlarının açıq və kənardan əlçatan olduğunu yoxlayır.',
                ],
                1 => [
                    'q' => 'Hansı portlar yoxlanılır?',
                    'a' => 'SSH(22), HTTP(80), HTTPS(443), FTP(21) kimi geniş istifadə olunan portlar, eləcə də poçt və verilənlər bazası portları.',
                ],
                2 => [
                    'q' => 'Port yoxlaması qanunidirmi?',
                    'a' => 'Öz serverinizdə port yoxlaması aparmaq olar; alətdən icazəniz olan sistemlərdə nasazlıqların araşdırılması və təhlükəsizliyin yoxlanılması üçün istifadə edin.',
                ],
            ],
        ],
        'fr' => [
            'meta_t' => 'Vérification de ports en ligne — ports ouverts de votre serveur',
            'meta_d' => 'Vérifiez gratuitement les ports courants de votre serveur ou domaine : voyez lesquels sont ouverts (SSH, HTTP, HTTPS, FTP, bases de données et autres).',
            'h1a' => 'Quels ports',
            'h1b' => 'sont ouverts ?',
            'lead' => 'Saisissez le domaine ou l’adresse IP de votre serveur pour voir quels ports courants sont ouverts ou fermés.',
            'intro' => 'La vérification des ports indique quels services de votre serveur sont accessibles de l’extérieur. Un port ouvert signifie qu’un service y est à l’écoute (par exemple 443 pour HTTPS). Les ports ouverts inutilement étendent la surface d’attaque : cet outil vérifie les ports courants pour vous aider à évaluer la sécurité de votre serveur.',
            'faq' => [
                0 => [
                    'q' => 'À quoi sert une vérification des ports ?',
                    'a' => 'Elle vérifie quels ports TCP du serveur sont ouverts et accessibles de l’extérieur.',
                ],
                1 => [
                    'q' => 'Quels ports sont vérifiés ?',
                    'a' => 'Les ports courants, comme SSH(22), HTTP(80), HTTPS(443), FTP(21), ceux de la messagerie et des bases de données.',
                ],
                2 => [
                    'q' => 'La vérification des ports est-elle légale ?',
                    'a' => 'Vérifier votre propre serveur est autorisé ; utilisez l’outil pour diagnostiquer des problèmes et contrôler la sécurité des systèmes que vous êtes autorisé à vérifier.',
                ],
            ],
        ],
        'ar' => [
            'meta_t' => 'فحص المنافذ عبر الإنترنت — التحقّق من المنافذ المفتوحة في خادمك',
            'meta_d' => 'افحص مجانًا المنافذ الشائعة لخادمك أو نطاقك وتعرّف على المنافذ المفتوحة (SSH وHTTP وHTTPS وFTP وقواعد البيانات وغيرها).',
            'h1a' => 'أي المنافذ',
            'h1b' => 'مفتوحة؟',
            'lead' => 'أدخل نطاق خادمك أو عنوان IP لمعرفة المنافذ الشائعة المفتوحة والمغلقة.',
            'intro' => 'يُظهر فحص المنافذ الخدمات التي يمكن الوصول إليها من خارج خادمك. يعني المنفذ المفتوح أن خدمةً تستمع عليه، مثل المنفذ 443 لبروتوكول HTTPS. تزيد المنافذ المفتوحة غير الضرورية مساحة التعرّض للهجمات؛ تفحص الأداة المنافذ الشائعة لمساعدتك في التحقّق من أمان خادمك.',
            'faq' => [
                0 => [
                    'q' => 'ما وظيفة فحص المنافذ؟',
                    'a' => 'تتحقّق من منافذ TCP المفتوحة والتي يمكن الوصول إليها من خارج الخادم.',
                ],
                1 => [
                    'q' => 'ما المنافذ التي تُفحص؟',
                    'a' => 'المنافذ الشائعة مثل SSH(22) وHTTP(80) وHTTPS(443) وFTP(21)، إضافةً إلى منافذ البريد وقواعد البيانات.',
                ],
                2 => [
                    'q' => 'هل فحص المنافذ قانوني؟',
                    'a' => 'يمكنك فحص خادمك الخاص؛ استخدم الأداة لاستكشاف الأعطال وفحص أمان الأنظمة التي لديك إذن بفحصها.',
                ],
            ],
        ],
    ],
    'ping' => [
        'ru' => [
            'meta_t' => 'Бесплатный онлайн-пинг | Задержка TCP-соединения с сервером',
            'meta_d' => 'Измерьте задержку TCP-соединения с доменом или IP из сети ServerNet: минимум, среднее, максимум и неудачные попытки; это не тест ICMP.',
            'h1a' => 'Как быстро',
            'h1b' => 'отвечает сервер?',
            'lead' => 'Введите домен или IP, чтобы измерить задержку соединения (пинг), его стабильность и доступность сервера.',
            'intro' => 'Этот онлайн-тест пинга измеряет время установления TCP-соединения с тестовой точки ServerNet. Минимум, среднее и максимум рассчитываются по успешным попыткам. Это не то же самое, что ICMP-пинг с вашего компьютера или время полной загрузки сайта. При выборе расположения сервера сравнивайте результаты из сетей ваших пользователей.',
            'faq' => [
                0 => [
                    'q' => 'Что такое пинг?',
                    'a' => 'Время, за которое данные проходят путь до сервера и обратно (в миллисекундах); показатель быстроты отклика.',
                ],
                1 => [
                    'q' => 'Какой пинг считается хорошим?',
                    'a' => 'Низкая задержка обычно полезна для интерактивных задач, но подходящее значение зависит от приложения, расположений и сетевых маршрутов. Сравнивайте результаты с требованиями своих пользователей.',
                ],
                2 => [
                    'q' => 'Чем задержка TCP отличается от ICMP-пинга?',
                    'a' => 'Задержка TCP измеряет время установления соединения со службой; ICMP-пинг измеряет время прохождения сетевого сообщения туда и обратно. Ни один из способов не заменяет другой во всех тестах.',
                ],
                3 => [
                    'q' => 'Что означает неудачная попытка?',
                    'a' => 'Это доля неудачных попыток установить TCP-соединение в данном тесте, а не прямой показатель потерь ICMP-пакетов или доказательство того, что хост отключён.',
                ],
            ],
        ],
        'az' => [
            'meta_t' => 'Ödənişsiz onlayn Ping testi | Serverin TCP bağlantı gecikməsi',
            'meta_d' => 'ServerNet üzərindən domeninizə və ya IP ünvanınıza TCP bağlantı gecikməsini yoxlayın. Minimum, orta, maksimum bağlantı vaxtlarına və uğursuz cəhdlərə baxın; bu, ICMP testi deyil.',
            'h1a' => 'Server nə qədər tez',
            'h1b' => 'cavab verir?',
            'lead' => 'Bağlantı gecikməsini (Ping), sabitliyi və serverin əlçatanlığını ölçmək üçün domeni və ya IP ünvanını daxil edin.',
            'intro' => 'Bu onlayn Ping testi ServerNet sınaq nöqtəsindən TCP bağlantısının qurulma vaxtını ölçür. Minimum, orta və maksimum göstəricilər uğurlu cəhdlər əsasında hesablanır. Bu, öz kompüterinizdən ICMP Ping testi və ya saytın tam yüklənmə vaxtı ilə eyni deyil. Serverin yerləşməsinə qərar verərkən istifadəçilərinizin şəbəkələrindəki nəticələri müqayisə edin.',
            'faq' => [
                0 => [
                    'q' => 'Ping nədir?',
                    'a' => 'Məlumatın sizdən serverə gedib geri qayıtma müddəti (millisaniyə ilə); cavab sürətinin göstəricisidir.',
                ],
                1 => [
                    'q' => 'Yaxşı Ping göstəricisi nədir?',
                    'a' => 'Aşağı gecikmə adətən interaktiv iş yüklərinə kömək edir, lakin uyğun hədəf tətbiqdən, məkanlardan və şəbəkə marşrutlarından asılıdır. Nəticələri öz istifadəçilərinizin tələbləri ilə müqayisə edin.',
                ],
                2 => [
                    'q' => 'TCP gecikməsi ICMP Ping testindən nə ilə fərqlənir?',
                    'a' => 'TCP gecikməsi xidmətlə bağlantının qurulma vaxtını, ICMP Ping isə şəbəkə mesajının gedib-qayıtma vaxtını ölçür. Bütün testlərdə biri digərini əvəz etmir.',
                ],
                3 => [
                    'q' => 'Uğursuz cəhd nə deməkdir?',
                    'a' => 'Bu testdə uğursuz TCP bağlantı cəhdlərinin payıdır; ICMP paket itkisinin birbaşa ölçüsü və ya hostun işləmədiyinin sübutu deyil.',
                ],
            ],
        ],
        'fr' => [
            'meta_t' => 'Test Ping gratuit en ligne | Latence TCP du serveur',
            'meta_d' => 'Mesurez la latence de connexion TCP vers votre domaine ou IP depuis ServerNet : temps minimal, moyen, maximal et tentatives échouées ; ce n’est pas un test ICMP.',
            'h1a' => 'À quelle vitesse',
            'h1b' => 'le serveur répond-il ?',
            'lead' => 'Saisissez un domaine ou une adresse IP pour mesurer la latence de connexion (ping), sa stabilité et l’accessibilité du serveur.',
            'intro' => 'Ce test de ping en ligne mesure le temps d’établissement d’une connexion TCP depuis le point de test ServerNet. Le minimum, la moyenne et le maximum sont calculés sur les tentatives réussies. Il ne s’agit ni d’un ping ICMP depuis votre ordinateur, ni du temps de chargement complet du site. Pour choisir l’emplacement d’un serveur, comparez les mesures depuis les réseaux de vos utilisateurs.',
            'faq' => [
                0 => [
                    'q' => 'Qu’est-ce que le ping ?',
                    'a' => 'Le temps d’aller-retour des données entre vous et le serveur, en millisecondes ; une mesure de la réactivité.',
                ],
                1 => [
                    'q' => 'Qu’est-ce qu’un bon ping ?',
                    'a' => 'Une faible latence favorise généralement les usages interactifs, mais un objectif pertinent dépend de l’application, des emplacements et des routes réseau. Comparez les résultats aux besoins de vos utilisateurs.',
                ],
                2 => [
                    'q' => 'En quoi la latence TCP diffère-t-elle du ping ICMP ?',
                    'a' => 'La latence TCP mesure le temps d’établissement d’une connexion à un service ; le ping ICMP mesure l’aller-retour d’un message réseau. Aucun ne remplace systématiquement l’autre.',
                ],
                3 => [
                    'q' => 'Que signifie une tentative échouée ?',
                    'a' => 'C’est la proportion d’échecs de connexion TCP durant ce test, et non une mesure directe de la perte de paquets ICMP ni la preuve qu’un hôte est hors ligne.',
                ],
            ],
        ],
        'ar' => [
            'meta_t' => 'اختبار Ping مجاني عبر الإنترنت | زمن اتصال TCP بالخادم',
            'meta_d' => 'افحص زمن اتصال TCP بنطاقك أو عنوان IP من ServerNet، واعرض أدنى زمن ومتوسطه وأقصاه والمحاولات الفاشلة؛ هذا ليس اختبار ICMP.',
            'h1a' => 'ما سرعة',
            'h1b' => 'استجابة الخادم؟',
            'lead' => 'أدخل نطاقًا أو عنوان IP لقياس زمن الاتصال (Ping) واستقراره وإمكانية الوصول إلى الخادم.',
            'intro' => 'يقيس اختبار Ping عبر الإنترنت زمن إنشاء اتصال TCP من نقطة اختبار ServerNet. تُحسب القيم الدنيا والمتوسطة والقصوى من المحاولات الناجحة. وهو لا يعادل اختبار Ping عبر ICMP من حاسوبك ولا زمن تحميل الموقع كاملًا. عند اختيار موقع الخادم، قارن النتائج من شبكات مستخدميك.',
            'faq' => [
                0 => [
                    'q' => 'ما اختبار Ping؟',
                    'a' => 'زمن ذهاب البيانات من جهازك إلى الخادم وعودتها، بالملّي ثانية؛ وهو مقياس لسرعة الاستجابة.',
                ],
                1 => [
                    'q' => 'ما زمن Ping الجيّد؟',
                    'a' => 'يساعد انخفاض زمن الاستجابة عادةً التطبيقات التفاعلية، لكن القيمة المستهدفة تعتمد على التطبيق والمواقع ومسارات الشبكة. قارن النتائج بمتطلبات مستخدميك.',
                ],
                2 => [
                    'q' => 'كيف يختلف زمن TCP عن اختبار Ping عبر ICMP؟',
                    'a' => 'يقيس زمن TCP مدة إنشاء اتصال بخدمة، بينما يقيس اختبار Ping عبر ICMP زمن ذهاب رسالة شبكية وعودتها. ولا يحلّ أحدهما محل الآخر في جميع الاختبارات.',
                ],
                3 => [
                    'q' => 'ماذا تعني المحاولة الفاشلة؟',
                    'a' => 'هي نسبة محاولات اتصال TCP غير الناجحة في هذا الاختبار، وليست قياسًا مباشرًا لفقد حزم ICMP أو دليلًا على أن المضيف متوقف.',
                ],
            ],
        ],
    ],
    'email' => [
        'ru' => [
            'meta_t' => 'Проверка почтовых настроек — тест SPF, DKIM и DMARC',
            'meta_d' => 'Бесплатно проверьте почтовые настройки домена. Записи MX, SPF, DKIM и DMARC в одном отчёте: узнайте, почему письма попадают в спам.',
            'h1a' => 'Почему письма',
            'h1b' => 'попадают в спам?',
            'lead' => 'Введите домен, чтобы сразу проверить MX, SPF, DKIM и DMARC и найти слабое место в доставке почты.',
            'intro' => 'Большинство писем, попадающих в спам или не доходящих вовсе, страдают от неполной настройки DNS, а не от содержания. Принимающие службы вроде Gmail проверяют три механизма: SPF определяет, какие серверы могут отправлять письма от имени домена, DKIM цифровым образом подписывает сообщение, а DMARC указывает, что делать с почтой, не прошедшей обе проверки. Инструмент считывает все четыре записи (MX, SPF, DKIM по распространённым селекторам, DMARC) за один проход и определяет проблему.',
            'faq' => [
                0 => [
                    'q' => 'В чём разница между SPF, DKIM и DMARC?',
                    'a' => 'SPF — список разрешённых серверов отправки, DKIM — цифровая подпись сообщения, а DMARC — политика обработки почты, не прошедшей проверки. Вместе они формируют репутацию почты.',
                ],
                1 => [
                    'q' => 'Почему мой DKIM не найден?',
                    'a' => 'DKIM хранится под «селектором», имя которого выбирает отправитель. Мы проверяем распространённые селекторы; если ваш поставщик использует собственный, найдите его имя в панели поставщика.',
                ],
                2 => [
                    'q' => 'У меня две записи SPF — это проблема?',
                    'a' => 'Да, это критическая ошибка. Стандарт допускает ровно одну запись SPF; при нескольких записях принимающие серверы считают SPF недействительным. Объедините их в одну запись.',
                ],
            ],
        ],
        'az' => [
            'meta_t' => 'E-poçt sağlamlığının yoxlanması — SPF, DKIM və DMARC testi',
            'meta_d' => 'Domenin e-poçt parametrlərini ödənişsiz yoxlayın. MX, SPF, DKIM və DMARC qeydləri vahid hesabatda təhlil edilir; məktublarınızın niyə spam qovluğuna düşdüyünü öyrənin.',
            'h1a' => 'Məktublar niyə',
            'h1b' => 'spam qovluğuna düşür?',
            'lead' => 'Domeni daxil edin, MX, SPF, DKIM və DMARC qeydlərini eyni anda yoxlayın və e-poçt çatdırılmasındakı zəif nöqtəni tapın.',
            'intro' => 'Spam qovluğuna düşən və ya ümumiyyətlə çatmayan məktubların çoxunda səbəb məzmun deyil, natamam DNS sazlamasıdır. Gmail kimi qəbuledici xidmətlər üç mexanizmi yoxlayır: SPF domeniniz adından göndərməyə hansı serverlərin icazəli olduğunu müəyyən edir, DKIM məktubu rəqəmsal imzalayır, DMARC isə hər iki yoxlamadan keçməyən məktublara necə davranılacağını göstərir. Alət dörd qeydi (MX, SPF, geniş yayılmış selektorlar üzrə DKIM, DMARC) bir dəfəyə oxuyaraq problemi müəyyən edir.',
            'faq' => [
                0 => [
                    'q' => 'SPF, DKIM və DMARC arasındakı fərq nədir?',
                    'a' => 'SPF göndərməyə icazəsi olan serverlərin siyahısı, DKIM məktubun rəqəmsal imzası, DMARC isə yoxlamadan keçməyən məktublar üçün siyasətdir; birlikdə onlar e-poçt nüfuzunuzu formalaşdırır.',
                ],
                1 => [
                    'q' => 'DKIM qeydim niyə tapılmadı?',
                    'a' => 'DKIM adı göndərənin seçdiyi «selektor» altında saxlanılır. Ən geniş yayılmış selektorları yoxlayırıq; təminatçınız xüsusi selektordan istifadə edirsə, onun adını həmin təminatçının panelində tapın.',
                ],
                2 => [
                    'q' => 'İki SPF qeydim var, bu problemdirmi?',
                    'a' => 'Bəli, bu, ciddi xətadır. Standart dəqiq bir SPF qeydinə icazə verir; birdən çox qeyd qəbul edənlərin SPF-ni etibarsız saymasına səbəb olur. Onları bir qeyddə birləşdirin.',
                ],
            ],
        ],
        'fr' => [
            'meta_t' => 'Vérification de la messagerie — test SPF, DKIM et DMARC',
            'meta_d' => 'Vérifiez gratuitement la configuration e-mail d’un domaine : les enregistrements MX, SPF, DKIM et DMARC analysés dans un seul rapport pour comprendre pourquoi vos courriels arrivent dans les spams.',
            'h1a' => 'Pourquoi vos courriels',
            'h1b' => 'arrivent-ils dans les spams ?',
            'lead' => 'Saisissez un domaine pour vérifier à la fois MX, SPF, DKIM et DMARC et identifier le point faible de la livraison des courriels.',
            'intro' => 'La plupart des courriels qui arrivent dans les spams ou n’arrivent jamais souffrent d’une configuration DNS incomplète, plutôt que de leur contenu. Les services destinataires comme Gmail contrôlent trois mécanismes : SPF définit les serveurs autorisés à émettre au nom du domaine, DKIM signe numériquement les messages et DMARC indique la conduite à tenir en cas d’échec des deux contrôles. L’outil lit les quatre enregistrements (MX, SPF, DKIM pour les sélecteurs courants, DMARC) en un passage et identifie le problème.',
            'faq' => [
                0 => [
                    'q' => 'Quelle est la différence entre SPF, DKIM et DMARC ?',
                    'a' => 'SPF répertorie les serveurs autorisés à envoyer, DKIM constitue la signature numérique du message et DMARC définit la politique applicable aux messages qui échouent aux contrôles. Ensemble, ils contribuent à la réputation de votre messagerie.',
                ],
                1 => [
                    'q' => 'Pourquoi mon DKIM n’a-t-il pas été trouvé ?',
                    'a' => 'DKIM est associé à un « sélecteur » dont le nom est choisi par l’expéditeur. Nous vérifions les sélecteurs courants ; si votre fournisseur en utilise un personnalisé, recherchez son nom dans son interface.',
                ],
                2 => [
                    'q' => 'J’ai deux enregistrements SPF : est-ce un problème ?',
                    'a' => 'Oui, c’est une erreur bloquante. La norme autorise un seul enregistrement SPF ; s’il y en a plusieurs, les destinataires considèrent SPF comme invalide. Fusionnez-les en un seul enregistrement.',
                ],
            ],
        ],
        'ar' => [
            'meta_t' => 'فحص سلامة البريد الإلكتروني — اختبار SPF وDKIM وDMARC',
            'meta_d' => 'تحقّق مجانًا من إعداد بريد نطاقك، مع تحليل سجلات MX وSPF وDKIM وDMARC في تقرير واحد لمعرفة سبب وصول رسائلك إلى البريد المزعج.',
            'h1a' => 'لماذا تصل رسائل البريد',
            'h1b' => 'إلى مجلّد البريد المزعج؟',
            'lead' => 'أدخل نطاقًا لفحص سجلات MX وSPF وDKIM وDMARC معًا وتحديد نقطة الضعف في تسليم البريد.',
            'intro' => 'غالبًا ما يكون سبب وصول الرسائل إلى مجلّد البريد المزعج أو عدم وصولها هو إعداد DNS الناقص، وليس محتوى الرسالة. تتحقّق خدمات الاستقبال مثل Gmail من ثلاث آليات: يحدّد SPF الخوادم المسموح لها بالإرسال باسم نطاقك، ويوقّع DKIM الرسالة رقميًا، ويحدّد DMARC كيفية التعامل مع البريد الذي يفشل في كلا الفحصين. تقرأ الأداة السجلات الأربعة (MX وSPF وDKIM للمحدّدات الشائعة وDMARC) دفعةً واحدة لتحديد المشكلة.',
            'faq' => [
                0 => [
                    'q' => 'ما الفرق بين SPF وDKIM وDMARC؟',
                    'a' => 'يمثّل SPF قائمة خوادم الإرسال المسموح بها، وDKIM التوقيع الرقمي للرسالة، وDMARC سياسة التعامل مع البريد الذي لا يجتاز الفحص؛ وتشكل هذه الآليات معًا سمعة بريدك الإلكتروني.',
                ],
                1 => [
                    'q' => 'لماذا لم يُعثر على سجل DKIM الخاص بي؟',
                    'a' => 'يُحفظ DKIM تحت «محدّد» يختار المرسل اسمه. نفحص المحدّدات الأكثر شيوعًا؛ فإذا كان مزوّدك يستخدم محدّدًا مخصّصًا، ابحث عن اسمه في لوحة تحكّم المزوّد.',
                ],
                2 => [
                    'q' => 'لدي سجلان SPF؛ هل هذه مشكلة؟',
                    'a' => 'نعم، إنه خطأ حاسم. يسمح المعيار بسجل SPF واحد فقط؛ ووجود أكثر من سجل يجعل الجهات المستقبِلة تعدّ SPF غير صالح. ادمج السجلات في سجل واحد.',
                ],
            ],
        ],
    ],
    'blacklist' => [
        'ru' => [
            'placeholder' => 'example.com или 1.2.3.4',
            'meta_t' => 'Проверка IP и домена по чёрным спискам — онлайн-проверка DNSBL',
            'meta_d' => 'Бесплатно проверьте IP или домен по надёжным почтовым чёрным спискам (Spamhaus, SpamCop, SORBS и другие) и узнайте причину внесения.',
            'h1a' => 'Ваш IP находится',
            'h1b' => 'в чёрном списке?',
            'lead' => 'Введите домен или IP сервера, чтобы проверить его по основным мировым чёрным спискам.',
            'intro' => 'Если IP вашего сервера внесён в DNSBL (почтовый чёрный список), исходящие письма отклоняются или попадают в спам даже при идеально настроенных SPF и DKIM. Обычно причинами являются массовая рассылка, взломанный сайт или недобросовестный сосед с общим IP. Инструмент проверяет IP по авторитетным чёрным спискам и, если он внесён, показывает зарегистрированную причину, чтобы вы знали, куда обратиться за удалением.',
            'faq' => [
                0 => [
                    'q' => 'Как я попал в чёрный список?',
                    'a' => 'Частые причины: заражённый скрипт или взломанный сайт, рассылающий спам, незащищённая контактная форма или общий IP, которым злоупотребил другой клиент.',
                ],
                1 => [
                    'q' => 'Как убрать себя из чёрного списка?',
                    'a' => 'Сначала устраните источник спама, затем запросите удаление на сайте соответствующего чёрного списка. Без устранения причины удаление будет временным: вас снова внесут в список.',
                ],
                2 => [
                    'q' => 'Почему некоторые результаты отмечены как «неизвестно»?',
                    'a' => 'Некоторые чёрные списки (например, Spamhaus) отвечают не всем источникам запросов. В таком случае мы честно указываем «неизвестно», а не гадаем.',
                ],
            ],
        ],
        'az' => [
            'placeholder' => 'example.com və ya 1.2.3.4',
            'meta_t' => 'IP və domenin qara siyahıda yoxlanması — onlayn DNSBL sorğusu',
            'meta_d' => 'IP ünvanını və ya domeni etibarlı e-poçt qara siyahılarında (Spamhaus, SpamCop, SORBS və digərləri) ödənişsiz yoxlayın və siyahıya düşmə səbəbini görün.',
            'h1a' => 'IP ünvanınız',
            'h1b' => 'qara siyahıdadımı?',
            'lead' => 'Əsas qlobal qara siyahılarda yoxlamaq üçün domeni və ya serverin IP ünvanını daxil edin.',
            'intro' => 'Serverinizin IP ünvanı DNSBL-də (e-poçt qara siyahısı) olduqda, SPF və DKIM düzgün olsa belə, gedən məktublar rədd edilir və ya spam qovluğuna düşür. Səbəblər adətən kütləvi göndəriş, ələ keçirilmiş sayt və ya ortaq IP ünvanından sui-istifadə edən digər istifadəçi olur. Alət IP ünvanını etibarlı qara siyahılarda yoxlayır və siyahıya düşübsə, harada çıxarılma tələbi verəcəyinizi bilmək üçün qeyd edilmiş səbəbi göstərir.',
            'faq' => [
                0 => [
                    'q' => 'Niyə qara siyahıya düşmüşəm?',
                    'a' => 'Ən çox rast gəlinən səbəblər: spam göndərən yoluxmuş skript və ya ələ keçirilmiş sayt, qorunmayan əlaqə forması, yaxud başqa müştərinin sui-istifadə etdiyi ortaq IP ünvanı.',
                ],
                1 => [
                    'q' => 'Qara siyahıdan necə çıxım?',
                    'a' => 'Əvvəlcə spam mənbəyini dayandırın, sonra həmin qara siyahının saytında çıxarılma tələbi göndərin. Səbəb aradan qaldırılmasa, çıxarılma müvəqqəti olacaq və yenidən siyahıya düşəcəksiniz.',
                ],
                2 => [
                    'q' => 'Bəzi nəticələr niyə «naməlum» göstərilir?',
                    'a' => 'Bəzi qara siyahılar (məsələn, Spamhaus) bütün sorğu mənbələrinə cavab vermir. Belə hallarda təxmin etmək əvəzinə dürüst şəkildə «naməlum» göstəririk.',
                ],
            ],
        ],
        'fr' => [
            'placeholder' => 'example.com ou 1.2.3.4',
            'meta_t' => 'Vérification IP et domaine sur les listes de blocage — recherche DNSBL',
            'meta_d' => 'Vérifiez gratuitement une adresse IP ou un domaine sur les listes de blocage fiables de messagerie (Spamhaus, SpamCop, SORBS et autres), avec le motif de l’inscription.',
            'h1a' => 'Votre adresse IP',
            'h1b' => 'est-elle sur une liste de blocage ?',
            'lead' => 'Saisissez un domaine ou l’adresse IP d’un serveur pour la vérifier sur les principales listes de blocage mondiales.',
            'intro' => 'Si l’adresse IP de votre serveur figure sur une DNSBL (liste de blocage de messagerie), vos courriels sortants sont rejetés ou classés comme indésirables, même avec SPF et DKIM correctement configurés. L’inscription est généralement liée à des envois en masse, un site compromis ou un utilisateur abusif sur une IP partagée. L’outil vérifie votre IP sur les listes réputées et indique le motif enregistré en cas d’inscription, afin de savoir où demander son retrait.',
            'faq' => [
                0 => [
                    'q' => 'Pourquoi suis-je sur une liste de blocage ?',
                    'a' => 'Motifs fréquents : un script infecté ou un site compromis envoyant du spam, un formulaire de contact non protégé, ou une IP partagée dont un autre client a abusé.',
                ],
                1 => [
                    'q' => 'Comment demander un retrait de la liste ?',
                    'a' => 'Arrêtez d’abord la source du spam, puis demandez le retrait sur le site de la liste de blocage concernée. Sans corriger la cause, le retrait sera temporaire : vous serez de nouveau inscrit.',
                ],
                2 => [
                    'q' => 'Pourquoi certains résultats sont-ils « inconnus » ?',
                    'a' => 'Certaines listes de blocage (comme Spamhaus) ne répondent pas à toutes les sources de requêtes. Dans ce cas, nous indiquons honnêtement « inconnu » au lieu de supposer un résultat.',
                ],
            ],
        ],
        'ar' => [
            'placeholder' => 'example.com أو 1.2.3.4',
            'meta_t' => 'فحص عنوان IP والنطاق في قوائم الحظر — استعلام DNSBL عبر الإنترنت',
            'meta_d' => 'افحص مجانًا عنوان IP أو نطاقًا في قوائم حظر البريد الموثوقة (Spamhaus وSpamCop وSORBS وغيرها)، مع سبب الإدراج.',
            'h1a' => 'هل عنوان IP الخاص بك',
            'h1b' => 'مدرج في قائمة حظر؟',
            'lead' => 'أدخل نطاقًا أو عنوان IP للخادم للتحقّق منه في قوائم الحظر العالمية الرئيسية.',
            'intro' => 'إذا أُدرج عنوان IP لخادمك في DNSBL (قائمة حظر البريد الإلكتروني)، فقد تُرفض رسائلك الصادرة أو تُصنّف كبريد مزعج حتى مع ضبط SPF وDKIM بشكل مثالي. عادةً ما ينتج الإدراج عن إرسال جماعي أو موقع مخترَق أو إساءة استخدام عنوان IP مشترك. تفحص الأداة عنوان IP في قوائم الحظر الموثوقة وتعرض سبب الإدراج المسجّل إن وُجد، لتعرف أين تطلب إزالته.',
            'faq' => [
                0 => [
                    'q' => 'لماذا أُدرجت في قائمة الحظر؟',
                    'a' => 'الأسباب الأكثر شيوعًا: سكربت مصاب أو موقع مخترَق يرسل بريدًا مزعجًا، أو نموذج اتصال غير محمي، أو عنوان IP مشترك أساء عميل آخر استخدامه.',
                ],
                1 => [
                    'q' => 'كيف أطلب إزالة الإدراج؟',
                    'a' => 'أوقف أولًا مصدر البريد المزعج، ثم اطلب الإزالة من موقع قائمة الحظر المعنيّة. إذا لم تُصلح السبب، ستكون الإزالة مؤقتة وستُدرج مجددًا.',
                ],
                2 => [
                    'q' => 'لماذا تظهر بعض النتائج على أنها «غير معروفة»؟',
                    'a' => 'لا تجيب بعض قوائم الحظر (مثل Spamhaus) عن الاستعلامات الواردة من كل المصادر. في هذه الحالة، نعرض بصراحة «غير معروف» بدلًا من التخمين.',
                ],
            ],
        ],
    ],
    'speed' => [
        'ru' => [
            'meta_t' => 'Тест скорости сайта и TTFB — измерение из Ирана и Европы',
            'meta_d' => 'Бесплатно измерьте скорость отклика сайта: отдельно DNS, соединение, TLS и TTFB из европейской точки, а при её включении — из Ирана.',
            'h1a' => 'Как долго ваш сайт',
            'h1b' => 'заставляет пользователей ждать?',
            'lead' => 'Введите адрес сайта, чтобы отдельно измерить DNS, соединение, TLS и TTFB — показатели, которые действительно ощущают Google и пользователи.',
            'intro' => 'TTFB (время до первого байта) — показатель скорости сервера: промежуток между запросом браузера и получением первого байта ответа. Инструмент разбивает весь путь на этапы — разрешение DNS, установка TCP-соединения, рукопожатие TLS и ожидание сервера, — позволяя понять причину замедления: DNS, географическое расстояние, сертификат или приложение. Для пользователей в Иране расстояние до сервера особенно важно; если точка измерения в Иране включена, та же страница измеряется и изнутри страны.',
            'faq' => [
                0 => [
                    'q' => 'Какой TTFB считается хорошим?',
                    'a' => 'Менее 200 мс — отлично, 200–500 мс — приемлемо, свыше 800 мс — медленно. Google рекомендует оставаться ниже 600 мс.',
                ],
                1 => [
                    'q' => 'Почему показатель TTFB высокий?',
                    'a' => 'Три распространённые причины: географическое расстояние между сервером и пользователем, отсутствие кэширования приложения (при каждом визите выполняется весь код и запросы) и медленный DNS. Разбивка инструмента показывает, какая причина актуальна.',
                ],
                2 => [
                    'q' => 'Зачем измерять из Ирана?',
                    'a' => 'Глобальные инструменты измеряют из Европы или США, но если пользователи находятся в Иране, международный маршрут может быть в несколько раз медленнее. Измерение с двух точек выявляет эту разницу.',
                ],
            ],
        ],
        'az' => [
            'meta_t' => 'Sayt sürəti və TTFB testi — İran və Avropadan ölçmə',
            'meta_d' => 'Saytınızın cavab sürətini ödənişsiz ölçün: Avropadakı nöqtədən DNS, bağlantı, TLS və TTFB üzrə ayrı-ayrı göstəricilər; aktiv olduqda İran daxilindən də.',
            'h1a' => 'Saytınız istifadəçiləri',
            'h1b' => 'gözlədir?',
            'lead' => 'Saytı daxil edin və DNS, bağlantı, TLS və TTFB göstəricilərini ayrıca ölçün — Google və real istifadəçilərin hiss etdiyi rəqəmlər.',
            'intro' => 'TTFB (ilk bayta qədər vaxt) server sürətinin mühüm göstəricisidir: brauzerin sorğusu ilə cavabın ilk baytı arasındakı müddət. Alət bütün yolu hissələrə ayırır — DNS həlli, TCP bağlantısı, TLS əl sıxması və serveri gözləmə vaxtı; ləngliyin DNS-dən, coğrafi məsafədən, sertifikatdan, yaxud tətbiqdən qaynaqlandığını görə bilərsiniz. İrandakı auditoriya üçün serverlə istifadəçi arasındakı məsafə əsas amildir; İran sınaq nöqtəsi aktiv olduqda həmin səhifə İran daxilindən də ölçülür.',
            'faq' => [
                0 => [
                    'q' => 'Yaxşı TTFB göstəricisi nədir?',
                    'a' => '200 ms-dən aşağı əladır, 200–500 ms məqbuldur, 800 ms-dən yuxarı isə ləngdir. Google 600 ms-dən aşağı qalmağı tövsiyə edir.',
                ],
                1 => [
                    'q' => 'TTFB göstəricim niyə yüksəkdir?',
                    'a' => 'Üç əsas səbəb: serverlə istifadəçi arasındakı coğrafi məsafə, tətbiq keşinin olmaması (hər girişdə bütün kod və sorğular işlədilir) və ləng DNS. Alətin ayrı-ayrı göstəriciləri səbəbi müəyyən etməyə kömək edir.',
                ],
                2 => [
                    'q' => 'Niyə İran daxilindən ölçmək lazımdır?',
                    'a' => 'Qlobal alətlər Avropadan və ya ABŞ-dan ölçür, lakin istifadəçiləriniz İrandadırsa, beynəlxalq marşrut bir neçə dəfə daha ləng ola bilər. İki nöqtədən ölçmə bu fərqi göstərir.',
                ],
            ],
        ],
        'fr' => [
            'meta_t' => 'Test de vitesse du site et TTFB — mesure depuis l’Iran et l’Europe',
            'meta_d' => 'Mesurez gratuitement la vitesse de réponse de votre site : étapes DNS, connexion, TLS et TTFB décomposées depuis un point européen, et depuis l’Iran lorsque ce point est activé.',
            'h1a' => 'Combien de temps votre site',
            'h1b' => 'fait-il attendre ses visiteurs ?',
            'lead' => 'Saisissez un site pour mesurer séparément DNS, connexion, TLS et TTFB : les chiffres que Google et vos utilisateurs ressentent réellement.',
            'intro' => 'Le TTFB (temps jusqu’au premier octet) mesure la vitesse du serveur : le délai entre la requête du navigateur et le premier octet de la réponse. Cet outil décompose chaque étape, résolution DNS, connexion TCP, négociation TLS et attente du serveur, afin d’identifier la source du ralentissement : DNS, distance géographique, certificat ou application. Pour le public iranien, la distance entre serveur et utilisateur est déterminante ; lorsque le point de mesure iranien est activé, la même page est également mesurée depuis l’Iran.',
            'faq' => [
                0 => [
                    'q' => 'Quel TTFB est considéré comme bon ?',
                    'a' => 'Moins de 200 ms : excellent ; de 200 à 500 ms : acceptable ; au-delà de 800 ms : lent. Google recommande de rester sous les 600 ms.',
                ],
                1 => [
                    'q' => 'Pourquoi mon TTFB est-il élevé ?',
                    'a' => 'Trois causes habituelles : la distance géographique entre le serveur et l’utilisateur, l’absence de cache applicatif (chaque visite exécute tout le code et les requêtes) et un DNS lent. La décomposition permet d’identifier laquelle est en cause.',
                ],
                2 => [
                    'q' => 'Pourquoi mesurer depuis l’Iran ?',
                    'a' => 'Les outils mondiaux mesurent depuis l’Europe ou les États-Unis, mais si vos utilisateurs sont en Iran, le trajet international peut être plusieurs fois plus lent. La mesure depuis deux points révèle cet écart.',
                ],
            ],
        ],
        'ar' => [
            'meta_t' => 'اختبار سرعة الموقع وزمن TTFB — القياس من إيران وأوروبا',
            'meta_d' => 'قِس سرعة استجابة موقعك مجانًا، مع تفصيل DNS والاتصال وTLS وTTFB من نقطة أوروبية، ومن داخل إيران عند تفعيل نقطة القياس هناك.',
            'h1a' => 'كم من الوقت يجعل موقعك',
            'h1b' => 'المستخدمين ينتظرون؟',
            'lead' => 'أدخل موقعًا لقياس DNS والاتصال وTLS وTTFB كلًّا على حدة؛ وهي القيم التي تؤثر فعلًا في Google والمستخدمين الحقيقيين.',
            'intro' => 'يُعدّ TTFB (الزمن حتى البايت الأول) مقياسًا واضحًا لسرعة الخادم: المدة بين طلب المتصفّح ووصول البايت الأول من الاستجابة. تقسّم الأداة المسار إلى مراحل، من حلّ DNS وإنشاء اتصال TCP ومصافحة TLS إلى انتظار الخادم، لتحديد سبب البطء: DNS أو المسافة الجغرافية أو الشهادة أو التطبيق نفسه. بالنسبة إلى الجمهور الإيراني، تُعدّ المسافة بين الخادم والمستخدم عاملًا رئيسيًا؛ وعند تفعيل نقطة القياس الإيرانية، تُقاس الصفحة نفسها من داخل إيران أيضًا.',
            'faq' => [
                0 => [
                    'q' => 'ما القيمة الجيدة لـ TTFB؟',
                    'a' => 'أقل من 200 ملّي ثانية ممتاز، ومن 200 إلى 500 ملّي ثانية مقبول، وفوق 800 ملّي ثانية بطيء. يوصي Google بأقل من 600 ملّي ثانية.',
                ],
                1 => [
                    'q' => 'لماذا قيمة TTFB لديّ مرتفعة؟',
                    'a' => 'ثلاثة أسباب شائعة: المسافة الجغرافية بين الخادم والمستخدم، وغياب التخزين المؤقت للتطبيق (تنفيذ كل الشيفرات والاستعلامات عند كل زيارة)، وبطء DNS. يبيّن تفصيل الأداة السبب المعنيّ.',
                ],
                2 => [
                    'q' => 'لماذا القياس من إيران؟',
                    'a' => 'تقيس الأدوات العالمية من أوروبا أو الولايات المتحدة، لكن إذا كان مستخدموك في إيران فقد يكون المسار الدولي أبطأ بعدة مرات. يكشف القياس من نقطتين هذا الاختلاف.',
                ],
            ],
        ],
    ],
    'headers' => [
        'ru' => [
            'meta_t' => 'Проверка заголовков безопасности — оценка HSTS, CSP и XFO',
            'meta_d' => 'Бесплатно проверьте заголовки безопасности HTTP вашего сайта (HSTS, CSP, X-Frame-Options и другие) и получите оценку от A до F.',
            'h1a' => 'Какую оценку безопасности',
            'h1b' => 'получит ваш сайт?',
            'lead' => 'Введите адрес сайта, чтобы проверить шесть ключевых заголовков безопасности, получить оценку от A+ до F и рекомендации по исправлению.',
            'intro' => 'Заголовки безопасности HTTP — доступный защитный слой веб-сайта: несколько строк конфигурации помогают предотвращать распространённые атаки, такие как кликджекинг, внедрение скриптов и понижение уровня безопасности соединения. HSTS принудительно использует HTTPS, CSP ограничивает сторонние скрипты, X-Frame-Options запрещает встраивание сайта в чужой iframe, а nosniff препятствует угадыванию типа файла. Инструмент проверяет шесть ключевых заголовков и выставляет буквенную оценку, как securityheaders.com, бесплатно и без ограничений.',
            'faq' => [
                0 => [
                    'q' => 'Какие заголовки проверяются?',
                    'a' => 'HSTS, Content-Security-Policy, защита iframe (XFO или frame-ancestors), X-Content-Type-Options, Referrer-Policy и Permissions-Policy.',
                ],
                1 => [
                    'q' => 'Как повысить оценку?',
                    'a' => 'Добавьте недостающие заголовки на своём веб-сервере или CDN. HSTS и nosniff обычно задаются одной строкой; внедряйте CSP постепенно, начав с режима Report-Only, чтобы ничего не сломать.',
                ],
                2 => [
                    'q' => 'Оценка F означает, что мой сайт взломают?',
                    'a' => 'Не обязательно: это означает, что отсутствуют дополнительные уровни защиты, поэтому другие уязвимости могут быть более опасны. Эти заголовки — доступная дополнительная мера безопасности.',
                ],
            ],
        ],
        'az' => [
            'meta_t' => 'Təhlükəsizlik başlıqlarının yoxlanması — HSTS, CSP və XFO qiyməti',
            'meta_d' => 'Saytınızın HTTP təhlükəsizlik başlıqlarını (HSTS, CSP, X-Frame-Options və digərləri) ödənişsiz yoxlayın və A-dan F-ə qədər təhlükəsizlik qiyməti alın.',
            'h1a' => 'Saytınızın təhlükəsizlik',
            'h1b' => 'qiyməti nədir?',
            'lead' => 'Altı əsas təhlükəsizlik başlığını yoxlamaq, A+ ilə F arasında qiymət və düzəliş tövsiyələri almaq üçün saytı daxil edin.',
            'intro' => 'HTTP təhlükəsizlik başlıqları vebdə əlçatan müdafiə qatıdır: bir neçə sazlama sətri klik oğurluğu, skript yeridilməsi və bağlantının təhlükəsizlik səviyyəsinin aşağı salınması kimi yayılmış hücumların qarşısını almağa kömək edir. HSTS brauzerləri HTTPS istifadəsinə məcbur edir, CSP kənar skriptləri məhdudlaşdırır, X-Frame-Options saytın yad iframe-də göstərilməsini qadağan edir, nosniff isə fayl növünün təxmin edilməsinin qarşısını alır. Alət altı əsas başlığı yoxlayır və securityheaders.com kimi hərf qiyməti verir — ödənişsiz və məhdudiyyətsiz.',
            'faq' => [
                0 => [
                    'q' => 'Hansı başlıqlar yoxlanılır?',
                    'a' => 'HSTS, Content-Security-Policy, iframe qoruması (XFO və ya frame-ancestors), X-Content-Type-Options, Referrer-Policy və Permissions-Policy.',
                ],
                1 => [
                    'q' => 'Qiymətimi necə yüksəldə bilərəm?',
                    'a' => 'Çatışmayan başlıqları veb serverinizə və ya CDN-ə əlavə edin. HSTS və nosniff sadə birsətirlik sazlamalardır; heç nəyin pozulmaması üçün CSP-ni tədricən, Report-Only rejimindən başlayaraq tətbiq edin.',
                ],
                2 => [
                    'q' => 'F qiyməti saytımın sındırılacağı deməkdirmi?',
                    'a' => 'Mütləq deyil; bu, tamamlayıcı müdafiə qatlarının olmadığını, buna görə də digər zəifliklərin daha təhlükəli ola biləcəyini göstərir. Bu başlıqlar əlçatan əlavə müdafiə tədbiridir.',
                ],
            ],
        ],
        'fr' => [
            'meta_t' => 'Vérification des en-têtes de sécurité — note HSTS, CSP et XFO',
            'meta_d' => 'Vérifiez gratuitement les en-têtes de sécurité HTTP de votre site (HSTS, CSP, X-Frame-Options et autres) et obtenez une note de sécurité de A à F.',
            'h1a' => 'Quelle note de sécurité',
            'h1b' => 'votre site obtient-il ?',
            'lead' => 'Saisissez un site pour vérifier les six en-têtes de sécurité clés et obtenir une note de A+ à F, accompagnée de conseils de correction.',
            'intro' => 'Les en-têtes de sécurité HTTP constituent une protection web accessible : quelques lignes de configuration aident à empêcher des attaques courantes comme le détournement de clics, l’injection de scripts et la dégradation de la sécurité de connexion. HSTS impose HTTPS, CSP limite les scripts externes, X-Frame-Options empêche l’intégration du site dans un iframe non autorisé et nosniff bloque la détection approximative des types de fichiers. L’outil vérifie six en-têtes clés et attribue une note alphabétique, comme securityheaders.com, gratuitement et sans limite.',
            'faq' => [
                0 => [
                    'q' => 'Quels en-têtes sont vérifiés ?',
                    'a' => 'HSTS, Content-Security-Policy, la protection iframe (XFO ou frame-ancestors), X-Content-Type-Options, Referrer-Policy et Permissions-Policy.',
                ],
                1 => [
                    'q' => 'Comment améliorer ma note ?',
                    'a' => 'Ajoutez les en-têtes manquants sur votre serveur web ou CDN. HSTS et nosniff se configurent simplement ; déployez CSP progressivement, en commençant en mode Report-Only pour éviter toute rupture.',
                ],
                2 => [
                    'q' => 'Une note F signifie-t-elle que mon site sera piraté ?',
                    'a' => 'Pas nécessairement : cela signifie que des couches de défense complémentaires sont absentes, ce qui rend d’autres vulnérabilités plus dangereuses. Ces en-têtes constituent une protection supplémentaire peu coûteuse.',
                ],
            ],
        ],
        'ar' => [
            'meta_t' => 'فحص رؤوس الأمان — تقييم HSTS وCSP وXFO',
            'meta_d' => 'افحص مجانًا رؤوس أمان HTTP لموقعك (HSTS وCSP وX-Frame-Options وغيرها)، واحصل على تقييم أمان من A إلى F.',
            'h1a' => 'ما تقييم الأمان الذي',
            'h1b' => 'يحصل عليه موقعك؟',
            'lead' => 'أدخل موقعًا لفحص رؤوس الأمان الستة الأساسية والحصول على تقييم من A+ إلى F مع إرشادات الإصلاح.',
            'intro' => 'تشكّل رؤوس أمان HTTP طبقة دفاعية ميسورة على الويب: بضعة أسطر من الإعدادات تساعد في منع هجمات شائعة مثل اختطاف النقرات وحقن السكربتات وخفض مستوى أمان الاتصال. يفرض HSTS استخدام HTTPS في المتصفّحات، ويقيّد CSP السكربتات الخارجية، ويمنع X-Frame-Options تضمين موقعك في iframe غير مصرّح به، بينما يمنع nosniff تخمين نوع الملف. تفحص الأداة رؤوس الأمان الستة الأساسية وتمنح تقييمًا بالحروف مثل securityheaders.com، مجانًا ومن دون حدود.',
            'faq' => [
                0 => [
                    'q' => 'ما رؤوس الأمان التي تُفحص؟',
                    'a' => 'رؤوس HSTS وContent-Security-Policy وحماية iframe (عبر XFO أو frame-ancestors) وX-Content-Type-Options وReferrer-Policy وPermissions-Policy.',
                ],
                1 => [
                    'q' => 'كيف أحسّن تقييمي؟',
                    'a' => 'أضف رؤوس الأمان الناقصة إلى خادم الويب أو CDN الخاص بك. يمكن ضبط HSTS وnosniff بإعدادات بسيطة؛ وطبّق CSP تدريجيًا، بدءًا من وضع Report-Only لتجنّب تعطيل الموقع.',
                ],
                2 => [
                    'q' => 'هل يعني التقييم F أن موقعي سيتعرّض للاختراق؟',
                    'a' => 'ليس بالضرورة؛ يعني ذلك غياب طبقات الدفاع المكمّلة، ممّا قد يزيد خطورة ثغرات أخرى. وتُعدّ هذه الرؤوس إجراء حماية إضافيًا منخفض التكلفة.',
                ],
            ],
        ],
    ],

    'redirects' => [
        'ru' => [
            'meta_t' => 'Проверка цепочки перенаправлений — отследите 301 и 302 до конечного адреса',
            'meta_d' => 'Бесплатно просмотрите весь путь перенаправления любого URL: каждый переход с кодом состояния, обнаружение циклов и переход с HTTP на HTTPS. Важно для SEO.',
            'h1a' => 'Куда в итоге',
            'h1b' => 'ведёт эта ссылка?',
            'lead' => 'Введите URL, чтобы отследить каждый переход и его код состояния: конечную цель, циклы и лишние перенаправления.',
            'intro' => 'Каждое перенаправление — это полный обмен с сервером: цепочка из трёх переходов добавляет мобильному пользователю сотни миллисекунд ожидания, а Googlebot может терять часть ссылочного веса. После редизайна или смены домена накопленные перенаправления часто создают скрытые проблемы SEO. Инструмент прослеживает путь шаг за шагом: коды состояния (301 — постоянное, 302 — временное), конечный адрес, бесконечные циклы и корректность перехода с HTTP на HTTPS.',
            'faq' => [
                0 => [
                    'q' => 'В чём разница между 301 и 302?',
                    'a' => '301 — постоянное перенаправление, передающее SEO-вес целевому адресу; 302 — временное, при котором Google сохраняет старый URL. Для постоянного переноса используйте 301.',
                ],
                1 => [
                    'q' => 'Сколько последовательных перенаправлений допустимо?',
                    'a' => 'Чем меньше, тем лучше. Более двух переходов говорит о неаккуратной конфигурации, а примерно после десяти Google прекращает обход. Идеально: каждый старый URL сразу перенаправляется на конечный адрес.',
                ],
                2 => [
                    'q' => 'Что такое цикл перенаправления?',
                    'a' => 'Это когда URL A перенаправляет на B, а B обратно на A: браузер сообщает о слишком большом количестве перенаправлений, и страница не открывается. Обычно причина — конфликт правил htaccess и CDN.',
                ],
            ],
        ],
        'az' => [
            'meta_t' => 'Yönləndirmə zəncirinin yoxlanması — 301 və 302 keçidlərini sona qədər izləyin',
            'meta_d' => 'İstənilən URL-in tam yönləndirmə yoluna ödənişsiz baxın: status kodu ilə hər keçid, dövrələrin aşkarlanması və HTTP-dən HTTPS-ə keçid. SEO üçün vacibdir.',
            'h1a' => 'Bu keçid əslində',
            'h1b' => 'hara aparır?',
            'lead' => 'URL-i daxil edin və hər yönləndirmə keçidini status kodu ilə izləyin: son ünvan, dövrələr və lazımsız keçidlər də göstərilir.',
            'intro' => 'Hər yönləndirmə serverlə tam gediş-gəlişdir: üç keçidli zəncir mobil istifadəçiyə yüzlərlə əlavə millisaniyə gözləmə yaradır, Googlebot isə keçidin SEO dəyərinin bir hissəsini itirə bilər. Hər dizayn və ya domen dəyişikliyindən sonra üst-üstə yığılan yönləndirmələr gizli SEO problemlərinə səbəb olur. Alət yolu addım-addım izləyir: hər status kodu (301 daimi və ya 302 müvəqqəti), son ünvan, sonsuz dövrələr və HTTP sorğusunun düzgün HTTPS ünvanına çatması.',
            'faq' => [
                0 => [
                    'q' => '301 və 302 arasında fərq nədir?',
                    'a' => '301 daimi yönləndirmədir və SEO dəyərini hədəfə ötürür; 302 müvəqqətidir və Google köhnə URL-i saxlayır. Daimi köçürmə üçün 301 istifadə edin.',
                ],
                1 => [
                    'q' => 'Zəncirdə neçə yönləndirmə məqbuldur?',
                    'a' => 'Nə qədər az olsa, bir o qədər yaxşıdır; iki keçiddən çox nizamsız sazlamaya işarə edir və Google təxminən on keçiddən sonra izləməyi dayandırır. İdeal halda hər köhnə URL birbaşa son ünvana yönəlir.',
                ],
                2 => [
                    'q' => 'Yönləndirmə dövrəsi nədir?',
                    'a' => 'URL A-nın B-yə, B-nin isə yenidən A-ya yönəltməsidir: brauzer həddən artıq yönləndirmə olduğunu bildirir və səhifə açılmır. Səbəb adətən htaccess və CDN qaydalarının ziddiyyətidir.',
                ],
            ],
        ],
        'fr' => [
            'meta_t' => 'Vérification des redirections — suivre les 301 et 302 jusqu’à la destination',
            'meta_d' => 'Consultez gratuitement le parcours complet des redirections d’une URL : chaque étape et son code d’état, détection des boucles et passage de HTTP à HTTPS. Essentiel pour le SEO.',
            'h1a' => 'Où ce lien',
            'h1b' => 'mène-t-il vraiment ?',
            'lead' => 'Saisissez une URL pour suivre chaque redirection et son code d’état, y compris la destination finale, les boucles et les étapes superflues.',
            'intro' => 'Chaque redirection constitue un aller-retour complet vers un serveur : une chaîne de trois étapes fait attendre les utilisateurs mobiles des centaines de millisecondes supplémentaires et Googlebot peut perdre une partie de la valeur des liens. Après une refonte ou un changement de domaine, les redirections accumulées sont une cause fréquente de problèmes SEO cachés. L’outil suit chaque étape : code d’état (301 permanent ou 302 temporaire), destination finale, boucles infinies et passage correct de HTTP à HTTPS.',
            'faq' => [
                0 => [
                    'q' => 'Quelle différence entre 301 et 302 ?',
                    'a' => 'Une redirection 301 est permanente et transmet la valeur SEO à la cible ; une 302 est temporaire et Google conserve l’ancienne URL. Pour un déplacement permanent, utilisez 301.',
                ],
                1 => [
                    'q' => 'Combien de redirections en chaîne sont acceptables ?',
                    'a' => 'Moins il y en a, mieux c’est : plus de deux étapes signale une configuration confuse, et Google abandonne après une dizaine. Idéalement, chaque ancienne URL redirige directement vers la destination finale.',
                ],
                2 => [
                    'q' => 'Qu’est-ce qu’une boucle de redirection ?',
                    'a' => 'Lorsque l’URL A renvoie vers B et que B renvoie vers A, le navigateur signale un trop grand nombre de redirections et la page ne s’ouvre pas. Des règles htaccess et CDN contradictoires en sont généralement la cause.',
                ],
            ],
        ],
        'ar' => [
            'meta_t' => 'فحص سلسلة إعادة التوجيه — تتبّع 301 و302 حتى الوجهة النهائية',
            'meta_d' => 'اعرض مجانًا مسار إعادة التوجيه الكامل لأي URL، مع رمز الحالة لكل خطوة واكتشاف الحلقات والتحويل من HTTP إلى HTTPS. وهو مهم لتحسين SEO.',
            'h1a' => 'إلى أين ينتهي',
            'h1b' => 'هذا الرابط فعلًا؟',
            'lead' => 'أدخل URL لتتبّع كل خطوة من إعادة التوجيه ورمز حالتها، بما يشمل الوجهة النهائية والحلقات والخطوات الزائدة.',
            'intro' => 'يمثّل كل توجيه رحلة ذهاب وإياب كاملة إلى الخادم؛ فسلسلة من ثلاث خطوات قد تزيد وقت انتظار مستخدم الهاتف بمئات الملّي ثواني، وقد يفقد Googlebot جزءًا من قيمة الروابط. بعد إعادة تصميم الموقع أو تغيير النطاق، كثيرًا ما تسبّب التوجيهات المتراكمة مشكلات SEO خفية. تتتبّع الأداة المسار خطوة بخطوة، مع كل رمز حالة (301 دائم أو 302 مؤقت)، والوجهة النهائية والحلقات اللانهائية، وما إذا كان الانتقال من HTTP إلى HTTPS صحيحًا.',
            'faq' => [
                0 => [
                    'q' => 'ما الفرق بين 301 و302؟',
                    'a' => 'إعادة التوجيه 301 دائمة وتنقل قيمة SEO إلى الوجهة؛ أما 302 فهي مؤقتة ويحتفظ Google بعنوان URL القديم. للنقل الدائم استخدم 301.',
                ],
                1 => [
                    'q' => 'كم توجيهًا متتابعًا يمكن قبوله؟',
                    'a' => 'كلما قلّ العدد كان أفضل؛ فأكثر من خطوتين يدلّ على إعداد غير منظّم، ويتوقّف Google عن التتبّع بعد نحو عشر خطوات. والأفضل أن يعيد كل URL قديم التوجيه مباشرةً إلى الوجهة النهائية.',
                ],
                2 => [
                    'q' => 'ما حلقة إعادة التوجيه؟',
                    'a' => 'تحدث عندما يعيد URL A التوجيه إلى B ويعيد B التوجيه إلى A؛ فيعرض المتصفّح رسالة «عدد كبير جدًا من عمليات إعادة التوجيه» ولا تفتح الصفحة. وغالبًا ما يكون السبب تعارض قواعد htaccess وCDN.',
                ],
            ],
        ],
    ],
    'iran-access' => [
        'ru' => [
            'meta_t' => 'Проверка доступности сайта из Ирана — онлайн-тест фильтрации',
            'meta_d' => 'Узнайте, открывается ли ваш сайт из Ирана: проверка DNS через иранские резолверы, обнаружение признаков фильтрации и HTTP-тесты из двух точек.',
            'h1a' => 'Открывается ли ваш сайт',
            'h1b' => 'изнутри Ирана?',
            'lead' => 'Введите домен, чтобы проверить ответы DNS иранских резолверов, признаки фильтрации и HTTP-доступность из двух точек.',
            'intro' => 'Для компании с клиентами в Иране недостаточно знать, что «сайт работает»: важно, открывается ли он изнутри страны. Сайт может нормально работать в Европе, но быть отфильтрованным в Иране; может быть и наоборот, если зарубежный провайдер блокирует иранские IP. Этот инструмент проверяет DNS домена через резолверы в Иране (ответ 10.10.34.x указывает на фильтрацию) и измеряет HTTP-доступность из двух точек. Если имеющихся данных недостаточно для вывода, мы честно показываем «неизвестно».',
            'faq' => [
                0 => [
                    'q' => 'Как определить, что сайт отфильтрован?',
                    'a' => 'Для заблокированных доменов резолверы в Иране возвращают адрес страницы фильтрации (10.10.34.x) вместо реального IP. Это прямое свидетельство, а не предположение.',
                ],
                1 => [
                    'q' => 'Сайт не отфильтрован, но из Ирана работает медленно или недоступен. Почему?',
                    'a' => 'Некоторые иностранные провайдеры блокируют иранские IP из-за санкций или имеют некачественную международную маршрутизацию. Обычно помогает размещение на сервере с хорошим сетевым маршрутом до Ирана.',
                ],
                2 => [
                    'q' => 'Что означает результат «неизвестно»?',
                    'a' => 'У нас недостаточно данных для однозначного вывода, например иранский резолвер не ответил. Вместо догадок мы сообщаем об этом; попробуйте снова через несколько минут.',
                ],
            ],
        ],
        'az' => [
            'meta_t' => 'Saytın İran daxilindən əlçatanlığını yoxlayın — onlayn filtrasiya testi',
            'meta_d' => 'Saytınızın İran daxilindən açılıb-açılmadığını görün: İranın sorğu həlledicilərindən DNS yoxlaması, filtrasiya göstəriciləri və iki nöqtədən HTTP testləri.',
            'h1a' => 'Saytınız',
            'h1b' => 'İran daxilindən açılırmı?',
            'lead' => 'Domeni daxil edin və İranın sorğu həlledicilərinin DNS cavablarını, filtrasiya göstəricilərini və iki nöqtədən HTTP əlçatanlığını yoxlayın.',
            'intro' => 'Müştəriləri İranda olan biznes üçün «sayt işləyir» kifayət deyil; əsas sual onun İran daxilindən açılıb-açılmamasıdır. Sayt Avropadan sağlam görünə, lakin ölkə daxilində filtrasiya oluna bilər; əksi də mümkündür, xarici təminatçı İran IP ünvanlarını bloklaya bilər. Alət domenin DNS cavablarını İran daxilindəki sorğu həlledicilərindən yoxlayır (10.10.34.x cavabı filtrasiyanın göstəricisidir) və iki nöqtədən HTTP əlçatanlığını ölçür. Qəti nəticə üçün sübut kifayət etmədikdə dürüst şəkildə «naməlum» göstəririk.',
            'faq' => [
                0 => [
                    'q' => 'Saytın filtrasiya olunduğunu necə bilirsiniz?',
                    'a' => 'Bloklanmış domenlər üçün İran daxilindəki sorğu həllediciləri həqiqi IP əvəzinə filtrasiya səhifəsinin ünvanını (10.10.34.x) qaytarır. Bu, təxmin deyil, birbaşa dəlildir.',
                ],
                1 => [
                    'q' => 'Saytım filtrasiya olunmayıb, amma İrandan ləngdir və ya açılmır — niyə?',
                    'a' => 'Bəzi xarici təminatçılar sanksiyalar səbəbindən İran IP ünvanlarını bloklayır və ya zəif beynəlxalq marşrutlaşdırmaya malikdir. Adətən İrana yaxşı şəbəkə marşrutu olan serverdə hostinq kömək edir.',
                ],
                2 => [
                    'q' => '«Naməlum» nəticəsi nə deməkdir?',
                    'a' => 'Qəti nəticə üçün kifayət qədər dəlil əldə edilməyib; məsələn, İranın sorğu həlledicisi cavab verməyib. Təxmin etmək əvəzinə bunu bildiririk; bir neçə dəqiqə sonra yenidən cəhd edin.',
                ],
            ],
        ],
        'fr' => [
            'meta_t' => 'Vérifier l’accès à un site depuis l’Iran — test de filtrage en ligne',
            'meta_d' => 'Vérifiez si votre site s’ouvre depuis l’Iran : DNS contrôlé via des résolveurs iraniens, détection d’indices de filtrage et tests HTTP depuis deux points.',
            'h1a' => 'Votre site s’ouvre-t-il',
            'h1b' => 'depuis l’Iran ?',
            'lead' => 'Saisissez un domaine pour vérifier ses réponses DNS auprès des résolveurs iraniens, les indices de filtrage et l’accès HTTP depuis deux points.',
            'intro' => 'Pour une entreprise dont les clients se trouvent en Iran, savoir que « le site fonctionne » ne suffit pas : il faut savoir s’il s’ouvre depuis l’Iran. Un site peut sembler opérationnel depuis l’Europe tout en étant filtré localement, ou à l’inverse son fournisseur étranger peut bloquer les IP iraniennes. L’outil interroge le DNS du domaine via des résolveurs en Iran (une réponse 10.10.34.x indique un filtrage) et mesure l’accès HTTP depuis deux points. Lorsque les éléments disponibles ne sont pas concluants, nous indiquons honnêtement « inconnu ».',
            'faq' => [
                0 => [
                    'q' => 'Comment savez-vous qu’un site est filtré ?',
                    'a' => 'Pour les domaines bloqués, les résolveurs en Iran renvoient l’adresse de la page de filtrage (10.10.34.x) au lieu de l’IP réelle. C’est un indice direct, et non une supposition.',
                ],
                1 => [
                    'q' => 'Mon site n’est pas filtré, mais il est lent ou inaccessible depuis l’Iran : pourquoi ?',
                    'a' => 'Certains fournisseurs étrangers bloquent les IP iraniennes en raison des sanctions ou disposent d’un mauvais routage international. La solution habituelle consiste à héberger le site sur un serveur disposant d’un bon trajet réseau vers l’Iran.',
                ],
                2 => [
                    'q' => 'Que signifie le résultat « inconnu » ?',
                    'a' => 'Nous n’avons pas obtenu suffisamment d’éléments pour un verdict certain ; par exemple, un résolveur iranien n’a pas répondu. Nous le signalons plutôt que de supposer : réessayez dans quelques minutes.',
                ],
            ],
        ],
        'ar' => [
            'meta_t' => 'فحص إمكانية الوصول إلى الموقع من داخل إيران — اختبار الحجب عبر الإنترنت',
            'meta_d' => 'اعرف ما إذا كان موقعك يفتح من داخل إيران، عبر فحص DNS بواسطة محلِّلات إيرانية، ورصد مؤشرات الحجب، واختبارات HTTP من نقطتين.',
            'h1a' => 'هل يفتح موقعك',
            'h1b' => 'من داخل إيران؟',
            'lead' => 'أدخل نطاقًا لفحص إجابات DNS من المحلِّلات الإيرانية، ومؤشرات الحجب، وإمكانية الوصول عبر HTTP من نقطتين.',
            'intro' => 'بالنسبة إلى نشاط تجاري يقع عملاؤه في إيران، لا يكفي أن يكون «الموقع يعمل»؛ بل ينبغي معرفة ما إذا كان يفتح من داخل إيران. قد يبدو الموقع سليمًا من أوروبا لكنه محجوب محليًا، أو قد يحجب المزوّد الأجنبي عناوين IP الإيرانية. تستعلم الأداة عن DNS للنطاق من محلِّلات داخل إيران (الإجابة 10.10.34.x دليل على الحجب)، وتقيس إمكانية الوصول عبر HTTP من نقطتين. وعندما لا تكفي الأدلة لإصدار نتيجة قاطعة، نعرض بصراحة «غير معروف».',
            'faq' => [
                0 => [
                    'q' => 'كيف تعرفون أن الموقع محجوب؟',
                    'a' => 'تعيد المحلِّلات داخل إيران عنوان صفحة الحجب (10.10.34.x) بدلًا من عنوان IP الحقيقي للنطاقات المحجوبة؛ وهذا دليل مباشر وليس تخمينًا.',
                ],
                1 => [
                    'q' => 'موقعي غير محجوب، لكنه بطيء أو لا يفتح من إيران؛ لماذا؟',
                    'a' => 'تحجب بعض الجهات الأجنبية عناوين IP الإيرانية بسبب العقوبات أو تعاني من ضعف التوجيه الدولي. وعادةً ما تساعد الاستضافة على خادم ذي مسار شبكي جيد إلى إيران.',
                ],
                2 => [
                    'q' => 'ماذا تعني نتيجة «غير معروف»؟',
                    'a' => 'لم تتوفّر أدلة كافية لإصدار حكم قاطع؛ مثلًا إذا لم يجب أحد المحلِّلات الإيرانية. نوضّح ذلك بدلًا من التخمين؛ حاول مجددًا بعد بضع دقائق.',
                ],
            ],
        ],
    ],
    'global-ping' => [
        'ru' => [
            'placeholder' => 'example.com или 1.2.3.4',
            'meta_t' => 'Глобальный пинг — тест из 50+ точек, включая Иран',
            'meta_d' => 'Проверьте пинг своего сервера или сайта из 50+ точек по всему миру, включая несколько городов Ирана: задержка и потери пакетов для каждого узла.',
            'h1a' => 'Сколько миллисекунд отделяет ваш сервер',
            'h1b' => 'от разных уголков мира?',
            'lead' => 'Введите домен или IP, чтобы одновременно проверить пинг из десятков точек — от Тегерана и Шираза до Франкфурта и Токио.',
            'intro' => 'Пинг из одной точки показывает лишь часть картины: сервер, отвечающий за 20 мс из Европы, может отвечать за 300 мс из Ирана или вовсе не отвечать. Инструмент проверяет пинг вашего сервера из 50+ точек мира одновременно, включая несколько городов Ирана, и показывает минимальную, среднюю и максимальную задержку и потери пакетов по каждому узлу. Иранские узлы отображаются первыми, поскольку обычно именно их показатели наиболее важны для вас.',
            'faq' => [
                0 => [
                    'q' => 'Откуда отправляются эти пинги?',
                    'a' => 'Из публичной сети узлов check-host.net — 50+ точек в Европе, Азии, Америке и нескольких городах Ирана. Мы отображаем результаты отсортированными, по каждому узлу.',
                ],
                1 => [
                    'q' => 'Почему некоторые узлы остаются в состоянии «ожидание»?',
                    'a' => 'Каждый узел отвечает независимо, и некоторым нужно больше времени. Мы ждём ограниченный срок, честно отмечая остальные как ожидающие; повторите тест через несколько секунд.',
                ],
                2 => [
                    'q' => 'Высокий пинг из Ирана означает, что мой сервер плохой?',
                    'a' => 'Не обязательно: международные маршруты Ирана сами по себе добавляют задержку. Сравните результаты: высокие значения и из Европы указывают на сервер, высокие только из Ирана — на маршрут; поможет сервер с хорошим сетевым путём до Ирана.',
                ],
            ],
        ],
        'az' => [
            'placeholder' => 'example.com və ya 1.2.3.4',
            'meta_t' => 'Qlobal Ping — İran daxil olmaqla 50+ nöqtədən test',
            'meta_d' => 'Serverinizi və ya saytınızı İran daxilindəki bir neçə şəhər də daxil olmaqla dünyada 50+ nöqtədən Ping edin; hər qovşaq üzrə gecikmə və paket itkisinə baxın.',
            'h1a' => 'Dünyanın müxtəlif yerlərindən',
            'h1b' => 'serveriniz neçə millisaniyə uzaqdadır?',
            'lead' => 'Tehran və Şirazdan Frankfurt və Tokioya qədər onlarla nöqtədən eyni anda Ping yoxlaması aparmaq üçün domeni və ya IP ünvanını daxil edin.',
            'intro' => 'Bir nöqtədən Ping mənzərənin yalnız bir hissəsini göstərir: Avropadan 20 ms-də cavab verən server İran daxilindən 300 ms çəkə və ya ümumiyyətlə cavab verməyə bilər. Alət İran daxilindəki bir neçə şəhər də daxil olmaqla dünyada 50+ nöqtədən serverinizi eyni anda yoxlayır, hər qovşaq üzrə minimum, orta, maksimum gecikmə və paket itkisini göstərir. İran qovşaqları birinci göstərilir, çünki adətən sizi ən çox maraqlandıran həmin göstəricilərdir.',
            'faq' => [
                0 => [
                    'q' => 'Bu Ping sorğuları haradan göndərilir?',
                    'a' => 'check-host.net açıq qovşaq şəbəkəsindən — Avropa, Asiya, Amerika qitələri və İranın bir neçə şəhərində 50+ nöqtədən. Nəticələri sıralanmış şəkildə, qovşaq-qovşaq göstəririk.',
                ],
                1 => [
                    'q' => 'Bəzi qovşaqlar niyə «gözləmədə» qalır?',
                    'a' => 'Hər qovşaq müstəqil cavab verir və bəziləri daha ləngdir. Müəyyən vaxtadək gözləyir, qalanlarını dürüst şəkildə gözləmədə işarələyirik; bir neçə saniyə sonra yenidən yoxlayın.',
                ],
                2 => [
                    'q' => 'İrandan yüksək Ping serverimin pis olduğu deməkdirmi?',
                    'a' => 'Mütləq deyil: İranın beynəlxalq marşrutları özlüyündə gecikmə yaradır. Müqayisə edin: Avropadan da yüksəkdirsə, serverlə bağlıdır; yalnız İrandan yüksəkdirsə, marşrutla bağlıdır və İrana yaxşı bağlantısı olan server kömək edə bilər.',
                ],
            ],
        ],
        'fr' => [
            'placeholder' => 'example.com ou 1.2.3.4',
            'meta_t' => 'Ping mondial — test depuis 50+ emplacements, dont l’Iran',
            'meta_d' => 'Testez le ping de votre serveur ou site depuis 50+ emplacements dans le monde, dont plusieurs villes d’Iran : latence et perte de paquets par nœud.',
            'h1a' => 'À combien de millisecondes votre serveur',
            'h1b' => 'se trouve-t-il du reste du monde ?',
            'lead' => 'Saisissez un domaine ou une adresse IP pour le tester simultanément depuis des dizaines de points, de Téhéran et Chiraz à Francfort et Tokyo.',
            'intro' => 'Un ping depuis un seul emplacement ne raconte qu’une partie de l’histoire : un serveur qui répond en 20 ms depuis l’Europe peut mettre 300 ms depuis l’Iran, voire ne pas répondre. Cet outil teste votre serveur simultanément depuis 50+ emplacements dans le monde, dont plusieurs villes d’Iran, et affiche la latence minimale, moyenne, maximale et la perte de paquets par nœud. Les nœuds iraniens apparaissent en premier, car ce sont souvent leurs mesures qui vous importent.',
            'faq' => [
                0 => [
                    'q' => 'D’où sont envoyés ces pings ?',
                    'a' => 'Depuis le réseau de nœuds publics check-host.net : 50+ points en Europe, en Asie, dans les Amériques et dans plusieurs villes d’Iran. Nous affichons les résultats triés, nœud par nœud.',
                ],
                1 => [
                    'q' => 'Pourquoi certains nœuds restent-ils « en attente » ?',
                    'a' => 'Chaque nœud répond indépendamment et certains sont plus lents. Nous attendons pendant une durée définie et signalons honnêtement les autres comme en attente ; relancez le test quelques secondes plus tard.',
                ],
                2 => [
                    'q' => 'Un ping élevé depuis l’Iran signifie-t-il que mon serveur est mauvais ?',
                    'a' => 'Pas nécessairement : les routes internationales de l’Iran ajoutent naturellement de la latence. Comparez les mesures : si elles sont élevées également depuis l’Europe, le serveur est en cause ; si elles ne le sont que depuis l’Iran, c’est le trajet réseau. Un serveur disposant d’un bon chemin vers l’Iran peut aider.',
                ],
            ],
        ],
        'ar' => [
            'placeholder' => 'example.com أو 1.2.3.4',
            'meta_t' => 'اختبار Ping عالمي — من 50+ موقعًا بما فيها إيران',
            'meta_d' => 'اختبر Ping لخادمك أو موقعك من 50+ موقعًا حول العالم، بما في ذلك عدة مدن داخل إيران، مع عرض زمن الاستجابة وفقد الحزم لكل عقدة.',
            'h1a' => 'كم ملّي ثانية تفصل خادمك',
            'h1b' => 'عن أنحاء العالم المختلفة؟',
            'lead' => 'أدخل نطاقًا أو عنوان IP لإجراء اختبار Ping بالتزامن من عشرات النقاط، من طهران وشيراز إلى فرانكفورت وطوكيو.',
            'intro' => 'لا يكشف اختبار Ping من نقطة واحدة الصورة كاملة؛ فقد يستجيب الخادم خلال 20 ملّي ثانية من أوروبا ويحتاج إلى 300 ملّي ثانية من داخل إيران، أو لا يستجيب إطلاقًا. تختبر الأداة خادمك بالتزامن من 50+ موقعًا عالميًا، بينها عدة مدن داخل إيران، وتعرض أدنى زمن ومتوسطه وأقصاه وفقد الحزم لكل عقدة. وتظهر العقد الإيرانية أولًا، لأن نتائجها غالبًا هي الأهم بالنسبة إليك.',
            'faq' => [
                0 => [
                    'q' => 'من أين تُرسل اختبارات Ping هذه؟',
                    'a' => 'من شبكة العقد العامة check-host.net، التي تضم 50+ نقطة في أوروبا وآسيا والأمريكتين وعدة مدن داخل إيران. نعرض النتائج مرتّبة لكل عقدة على حدة.',
                ],
                1 => [
                    'q' => 'لماذا تبقى بعض العقد «قيد الانتظار»؟',
                    'a' => 'تستجيب كل عقدة بصورة مستقلة، وبعضها أبطأ من غيره. ننتظر مدة محدّدة ونشير بصراحة إلى أن البقية قيد الانتظار؛ أعد الاختبار بعد بضع ثوانٍ.',
                ],
                2 => [
                    'q' => 'هل يعني ارتفاع زمن Ping من إيران أن خادمي سيّئ؟',
                    'a' => 'ليس بالضرورة؛ تضيف المسارات الدولية لإيران زمنًا للاستجابة بطبيعتها. قارن النتائج: الارتفاع من أوروبا أيضًا يشير إلى الخادم، أما الارتفاع من إيران وحدها فيشير إلى المسار، وقد يساعد استخدام خادم ذي مسار شبكي جيد إلى إيران.',
                ],
            ],
        ],
    ],
    'global-http' => [
        'ru' => [
            'meta_t' => 'Доступность сайта по всему миру — 50+ точек',
            'meta_d' => 'Узнайте, открывается ли сайт из 50+ точек мира, включая Иран, с кодом состояния и временем ответа каждого узла.',
            'h1a' => 'Где в мире ваш сайт',
            'h1b' => 'открывается прямо сейчас?',
            'lead' => 'Введите домен, и мы одновременно отправим настоящий HTTP-запрос с десятков точек, показывая код состояния и время ответа для каждой.',
            'intro' => 'На вопрос «работает ли мой сайт?» нельзя ответить одним словом: сайт может открываться из Германии, но не из Ирана, или наоборот. Инструмент отправляет реальный HTTP-запрос к вашему сайту из 50+ точек мира, включая несколько городов Ирана, и показывает код состояния и время ответа каждого узла. Это помогает быстро выяснить, в каких регионах испытывает трудности клиент, у которого сайт не открывается, хотя у вас всё работает.',
            'faq' => [
                0 => [
                    'q' => 'Чем это отличается от инструмента глобального пинга?',
                    'a' => 'Пинг измеряет только доступность; здесь отправляется настоящий HTTP-запрос, проверяющий веб-сервер, SSL и фактический ответ. Сайт может отвечать на пинг, но возвращать ошибку 500.',
                ],
                1 => [
                    'q' => 'Сайт недоступен только из Ирана — почему?',
                    'a' => 'Либо домен отфильтрован, либо зарубежный провайдер блокирует иранские IP из-за санкций. Инструмент «Доступность из Ирана» дополнительно проверяет признаки фильтрации DNS.',
                ],
                2 => [
                    'q' => 'Код состояния, отличный от 200, означает сбой?',
                    'a' => 'Не всегда: перенаправления 301/302 нормальны, а 403 иногда связан с межсетевым экраном или защитой от ботов. 5xx — реальная серверная ошибка, которую стоит исследовать.',
                ],
            ],
        ],
        'az' => [
            'meta_t' => 'Saytın dünya üzrə əlçatanlığı — 50+ nöqtə',
            'meta_d' => 'Saytınızın İran daxilindən də olmaqla dünyada 50+ nöqtədən açılıb-açılmadığını görün; hər qovşaq üçün status kodu və cavab vaxtı göstərilir.',
            'h1a' => 'Saytınız hazırda dünyanın',
            'h1b' => 'harasından açılır?',
            'lead' => 'Domeni daxil edin; onlarla nöqtədən eyni anda saytınıza həqiqi HTTP sorğusu göndərəcəyik və hər biri üçün status kodu və cavab vaxtını göstərəcəyik.',
            'intro' => '«Saytım işləyirmi?» sualının bir sözlük cavabı yoxdur: sayt Almaniyadan açıla, amma İran daxilindən açılmaya bilər və ya əksinə. Alət İranın bir neçə şəhəri də daxil olmaqla 50+ qlobal nöqtədən saytınıza həqiqi HTTP sorğusu göndərir və hər qovşaq üzrə status kodu və cavab vaxtını göstərir. Müştəri saytın açılmadığını, siz isə normal işlədiyini gördükdə, bu alət problemi tez müəyyən etməyə kömək edir.',
            'faq' => [
                0 => [
                    'q' => 'Bu alət qlobal Ping testindən nə ilə fərqlənir?',
                    'a' => 'Ping yalnız əlçatanlığı ölçür; bu alət həqiqi HTTP sorğusu göndərərək veb serveri, SSL-i və faktiki cavabı yoxlayır. Sayt Ping-ə cavab versə belə, 500 xətası qaytara bilər.',
                ],
                1 => [
                    'q' => 'Yalnız İran daxilindən açılmır — niyə?',
                    'a' => 'Ya domen filtrasiya olunur, ya da xarici təminatçı sanksiyalar səbəbindən İran IP ünvanlarını bloklayır. «İrandan əlçatanlıq» alətimiz buna əlavə olaraq DNS filtrasiyasını aşkarlayır.',
                ],
                2 => [
                    'q' => '200-dən fərqli status kodu uğursuzluq deməkdirmi?',
                    'a' => 'Həmişə deyil: 301/302 yönləndirmələri normaldır, 403 bəzən təhlükəsizlik divarı və ya bot qorumasından gəlir. 5xx araşdırılmalı faktiki server xətasıdır.',
                ],
            ],
        ],
        'fr' => [
            'meta_t' => 'Disponibilité du site dans le monde — 50+ emplacements',
            'meta_d' => 'Vérifiez si votre site s’ouvre depuis 50+ emplacements dans le monde, dont l’Iran, avec le code d’état et le temps de réponse par nœud.',
            'h1a' => 'Où dans le monde votre site',
            'h1b' => 's’ouvre-t-il en ce moment ?',
            'lead' => 'Saisissez un domaine : nous effectuerons une véritable requête HTTP vers votre site depuis des dizaines de points simultanément, avec code d’état et temps de réponse pour chacun.',
            'intro' => 'La question « mon site fonctionne-t-il ? » n’a pas de réponse unique : un site peut s’ouvrir depuis l’Allemagne mais pas depuis l’Iran, ou l’inverse. L’outil envoie une véritable requête HTTP à votre site depuis 50+ emplacements dans le monde, dont plusieurs villes d’Iran, et affiche le code d’état et le temps de réponse pour chaque nœud. Lorsque le site fonctionne chez vous mais pas chez un client, cet outil permet de comprendre rapidement où se situe le problème.',
            'faq' => [
                0 => [
                    'q' => 'Quelle différence avec l’outil de ping mondial ?',
                    'a' => 'Le ping ne mesure que l’accessibilité ; cet outil effectue une véritable requête HTTP, sollicitant le serveur web, SSL et la réponse réelle. Un site peut répondre au ping tout en renvoyant une erreur 500.',
                ],
                1 => [
                    'q' => 'Le site échoue seulement depuis l’Iran : pourquoi ?',
                    'a' => 'Le domaine est filtré ou le fournisseur étranger bloque les IP iraniennes en raison des sanctions. Notre outil « Accessibilité depuis l’Iran » ajoute la détection du filtrage DNS.',
                ],
                2 => [
                    'q' => 'Un code d’état autre que 200 signifie-t-il un échec ?',
                    'a' => 'Pas toujours : les redirections 301/302 sont normales, et un 403 est parfois dû à un pare-feu ou à une protection antibots. Un 5xx indique une véritable erreur serveur à examiner.',
                ],
            ],
        ],
        'ar' => [
            'meta_t' => 'إمكانية الوصول إلى الموقع عالميًا — 50+ موقعًا',
            'meta_d' => 'اعرف ما إذا كان موقعك يفتح من 50+ موقعًا حول العالم، بما في ذلك داخل إيران، مع رموز الحالة وأوقات الاستجابة لكل عقدة.',
            'h1a' => 'أين في العالم يفتح موقعك',
            'h1b' => 'في هذه اللحظة؟',
            'lead' => 'أدخل نطاقًا، وسنرسل طلب HTTP فعليًا إلى موقعك بالتزامن من عشرات النقاط، مع عرض رمز الحالة وزمن الاستجابة لكل نقطة.',
            'intro' => 'لا توجد إجابة من كلمة واحدة عن سؤال «هل يعمل موقعي؟»؛ فقد يفتح موقع من ألمانيا ويتعذّر فتحه من إيران، أو العكس. ترسل الأداة طلب HTTP حقيقيًا إلى موقعك من 50+ موقعًا عالميًا، بينها عدة مدن داخل إيران، وتعرض رمز الحالة وزمن الاستجابة لكل عقدة. عندما يخبرك عميل بأن الموقع لا يفتح بينما يفتح لديك، تساعدك هذه الأداة على معرفة موضع المشكلة بسرعة.',
            'faq' => [
                0 => [
                    'q' => 'بم يختلف هذا عن أداة Ping العالمية؟',
                    'a' => 'يقيس Ping إمكانية الوصول فقط، بينما ترسل هذه الأداة طلب HTTP فعليًا يختبر خادم الويب وSSL والاستجابة الحقيقية. قد يستجيب الموقع لاختبار Ping لكنه يرجع خطأ 500.',
                ],
                1 => [
                    'q' => 'لماذا يتعذّر الوصول من داخل إيران فقط؟',
                    'a' => 'إما أن النطاق محجوب، أو أن المزوّد الأجنبي يحجب عناوين IP الإيرانية بسبب العقوبات. وتضيف أداة «إمكانية الوصول من إيران» فحص مؤشرات الحجب عبر DNS.',
                ],
                2 => [
                    'q' => 'هل يعني رمز حالة غير 200 وجود فشل؟',
                    'a' => 'ليس دائمًا؛ فإعادات التوجيه 301/302 طبيعية، وقد ينتج 403 أحيانًا عن جدار حماية أو نظام لمكافحة الروبوتات. أما 5xx فهو خطأ حقيقي في الخادم يستحقّ التحقيق.',
                ],
            ],
        ],
    ],
    'pagespeed' => [
        'ru' => [
            'meta_t' => 'Тест PageSpeed и Core Web Vitals — оценка скорости Google',
            'meta_d' => 'Бесплатно получите официальную оценку производительности Google и показатели Core Web Vitals (LCP, CLS, TBT) вашего сайта — данные для оценки SEO.',
            'h1a' => 'Какую оценку Google',
            'h1b' => 'даёт скорости вашего сайта?',
            'lead' => 'Введите URL, чтобы получить официальную оценку PageSpeed от Google и Core Web Vitals, важные для ранжирования.',
            'intro' => 'С 2021 года реальная скорость страниц учитывается Google при ранжировании и оценивается с помощью Core Web Vitals: LCP (загрузка крупнейшего элемента), CLS (сдвиги макета) и быстрота реакции на взаимодействия. Инструмент анализирует ваш сайт с помощью официального движка PageSpeed от Google (Lighthouse, мобильный режим) и показывает оценку производительности и значения каждого показателя, связанные с отчётами Search Console.',
            'faq' => [
                0 => [
                    'q' => 'Какая оценка считается хорошей?',
                    'a' => '90+ — зелёный (хорошо), 50–89 — оранжевый (нужно улучшение), ниже 50 — красный. Целевые значения: LCP ниже 2.5 с и CLS ниже 0.1.',
                ],
                1 => [
                    'q' => 'Почему анализ занимает 20–30 секунд?',
                    'a' => 'Google действительно загружает страницу в эмулированном мобильном браузере и отслеживает её полную загрузку: это реальный анализ, а не простой запрос.',
                ],
                2 => [
                    'q' => 'Что больше всего помогает улучшить оценку?',
                    'a' => 'Обычно три вещи: оптимизированные изображения (WebP, правильный размер), корректное кэширование и быстрый хостинг с низким TTFB. LCP свыше 4 с обычно связан с этими факторами.',
                ],
            ],
        ],
        'az' => [
            'meta_t' => 'PageSpeed və Core Web Vitals testi — Google sürət balı',
            'meta_d' => 'Saytınızın rəsmi Google performans balını və Core Web Vitals (LCP, CLS, TBT) göstəricilərini ödənişsiz əldə edin — SEO performansının arxasındakı rəqəmlər.',
            'h1a' => 'Google saytınızın',
            'h1b' => 'sürətinə hansı balı verir?',
            'lead' => 'Google-un rəsmi PageSpeed balını və sıralamaya təsir edən Core Web Vitals göstəricilərini əldə etmək üçün URL-i daxil edin.',
            'intro' => '2021-ci ildən etibarən faktiki səhifə sürəti Google sıralamasında nəzərə alınan amildir və Core Web Vitals ilə ölçülür: LCP (ən böyük elementin yüklənməsi), CLS (tərtibatın sürüşməsi) və qarşılıqlı əlaqəyə cavab sürəti. Alət saytınızı Google-un rəsmi PageSpeed mühərriki (Lighthouse, mobil rejim) ilə təhlil edir, performans balını və hər göstəricinin dəyərini, Search Console hesabatları ilə əlaqəli göstəriciləri təqdim edir.',
            'faq' => [
                0 => [
                    'q' => 'Yaxşı bal nədir?',
                    'a' => '90+ yaşıl (yaxşı), 50–89 narıncı (təkmilləşdirmə lazımdır), 50-dən aşağı qırmızıdır. LCP üçün 2.5 s-dən, CLS üçün 0.1-dən aşağı nəticəni hədəfləyin.',
                ],
                1 => [
                    'q' => 'Təhlil niyə 20–30 saniyə çəkir?',
                    'a' => 'Google səhifənizi simulyasiya edilmiş mobil brauzerdə həqiqətən yükləyir və tam yüklənməni izləyir; bu, sadə sorğu deyil, real təhlildir.',
                ],
                2 => [
                    'q' => 'Daha yaxşı bal üçün əsas amil nədir?',
                    'a' => 'Adətən üç amil: optimallaşdırılmış şəkillər (WebP, uyğun ölçü), düzgün keşləmə və aşağı TTFB ilə sürətli hostinq. LCP 4 s-dən yüksəkdirsə, səbəb adətən bunlardan biridir.',
                ],
            ],
        ],
        'fr' => [
            'meta_t' => 'Test PageSpeed et Core Web Vitals — score de vitesse Google',
            'meta_d' => 'Obtenez gratuitement le score officiel de performance Google et les Core Web Vitals (LCP, CLS, TBT) de votre site, des indications utiles pour son SEO.',
            'h1a' => 'Quelle note Google',
            'h1b' => 'attribue-t-il à la vitesse de votre site ?',
            'lead' => 'Saisissez une URL pour obtenir le score officiel PageSpeed de Google et les Core Web Vitals qui comptent pour le classement.',
            'intro' => 'Depuis 2021, la vitesse réelle des pages est un facteur pris en compte par Google, mesuré au moyen des Core Web Vitals : LCP (chargement du plus grand élément), CLS (décalages de mise en page) et réactivité aux interactions. L’outil analyse votre site avec le moteur officiel PageSpeed de Google (Lighthouse, mode mobile), puis affiche son score de performance et la valeur brute de chaque métrique, liée aux rapports de Search Console.',
            'faq' => [
                0 => [
                    'q' => 'Qu’est-ce qu’un bon score ?',
                    'a' => '90+ est vert (bon), 50–89 orange (à améliorer), moins de 50 rouge. Visez un LCP inférieur à 2.5 s et un CLS inférieur à 0.1.',
                ],
                1 => [
                    'q' => 'Pourquoi l’analyse prend-elle 20–30 secondes ?',
                    'a' => 'Google charge réellement votre page dans un navigateur mobile simulé et observe son chargement complet : il s’agit d’une analyse réelle, pas d’une simple consultation.',
                ],
                2 => [
                    'q' => 'Qu’est-ce qui améliore le plus le score ?',
                    'a' => 'Généralement trois facteurs : des images optimisées (WebP, bonnes dimensions), une mise en cache adaptée et un hébergement rapide avec un faible TTFB. Un LCP supérieur à 4 s est souvent lié à ces éléments.',
                ],
            ],
        ],
        'ar' => [
            'meta_t' => 'اختبار PageSpeed وCore Web Vitals — تقييم السرعة من Google',
            'meta_d' => 'احصل مجانًا على تقييم أداء Google الرسمي ومؤشرات Core Web Vitals لموقعك (LCP وCLS وTBT)، وهي بيانات مهمة لتقييم SEO.',
            'h1a' => 'ما التقييم الذي يمنحه Google',
            'h1b' => 'لسرعة موقعك؟',
            'lead' => 'أدخل URL للحصول على تقييم PageSpeed الرسمي من Google ومؤشرات Core Web Vitals التي تؤثر في الترتيب.',
            'intro' => 'منذ عام 2021، تُعدّ سرعة الصفحة الفعلية عاملًا يراعيه Google في الترتيب، وتُقاس باستخدام Core Web Vitals: LCP (تحميل أكبر عنصر)، وCLS (تغيّر التخطيط)، وسرعة الاستجابة للتفاعل. تحلّل الأداة موقعك بمحرك PageSpeed الرسمي من Google (Lighthouse في وضع الهاتف المحمول)، ثم تعرض تقييم الأداء والقيم الفعلية للمؤشرات المرتبطة بتقارير Search Console.',
            'faq' => [
                0 => [
                    'q' => 'ما التقييم الجيّد؟',
                    'a' => '90+ أخضر (جيّد)، و50–89 برتقالي (بحاجة إلى تحسين)، وأقل من 50 أحمر. استهدف LCP دون 2.5 ثانية وCLS دون 0.1.',
                ],
                1 => [
                    'q' => 'لماذا يستغرق التحليل 20–30 ثانية؟',
                    'a' => 'يحمّل Google صفحتك فعلًا في متصفّح هاتف محاكى ويراقب التحميل الكامل؛ إنه تحليل حقيقي وليس استعلامًا بسيطًا.',
                ],
                2 => [
                    'q' => 'ما أهم عامل لتحسين التقييم؟',
                    'a' => 'عادةً ثلاثة عوامل: صور محسّنة (WebP وبالحجم المناسب)، وتخزين مؤقت سليم، واستضافة سريعة بزمن TTFB منخفض. وغالبًا ما يرجع ارتفاع LCP فوق 4 ثوانٍ إلى أحد هذه العوامل.',
                ],
            ],
        ],
    ],
];
