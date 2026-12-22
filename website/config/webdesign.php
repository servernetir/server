<?php

/*
|--------------------------------------------------------------------------
| صفحهٔ شخصیِ «طراحی سایت و زیرساخت» — /webdesign
|--------------------------------------------------------------------------
|
| ⚠️ این صفحه عمداً **در منوی اصلی نیست**. مقصدِ لینکِ پروفایلِ لینکدین و
| اینستاگرام است و برای جذبِ مشتریِ مستقیم نوشته شده، نه برای بازدیدکنندهٔ
| عمومیِ سایت. پس لحنش اول‌شخص و شخصی است، برخلافِ بقیهٔ سایت که شرکتی است.
|
| ⚠️ سئوی محلیِ **ارومیه** عمدی است: «طراحی سایت در ارومیه»، «سرور در ارومیه»
| و «طراحی فرایند در ارومیه» کلیدواژه‌های هدف‌اند. برای همین شهر هم در متنِ
| فارسی می‌آید، هم در `areaServed` دادهٔ ساختاریافته — نه فقط در تگِ عنوان،
| چون کلیدواژه‌ای که در متنِ صفحه نباشد رتبه نمی‌گیرد.
|
| ⚠️ در نقشهٔ سایت هست ولی در منو نه — دو چیزِ متفاوت. حذفش از نقشهٔ سایت
| یعنی گوگل دیرتر پیدایش می‌کند، در حالی که کلِ هدفِ صفحه ورودیِ ارگانیک است.
*/

$localized = [
    'brand' => 'ServerNet Cloud',
    'person' => 'Ehsan Ebrahimi',
    'person_fa' => 'احسان ابراهیمی',
    'email' => 'ceo@servernet.cloud',
    'city' => ['fa' => 'ارومیه', 'en' => 'Urmia', 'tr' => 'Urmiye', 'ru' => 'Урмия', 'az' => 'Urmiya', 'fr' => 'Ourmia', 'ar' => 'أرومية'],

    'meta' => [
        'title' => [
            'fa' => 'طراحی سایت در ارومیه و زیرساخت مدیریت‌شده — احسان ابراهیمی',
            'en' => 'Web Design & Managed Infrastructure — Ehsan Ebrahimi',
            'tr' => 'Web Tasarım ve Yönetilen Altyapı — Ehsan Ebrahimi', 'ru' => 'Веб-дизайн и управляемая инфраструктура — Ehsan Ebrahimi', 'az' => 'Veb dizayn və idarə olunan infrastruktur — Ehsan Ebrahimi', 'fr' => 'Création de sites web et infrastructure gérée — Ehsan Ebrahimi', 'ar' => 'تصميم المواقع والبنية التحتية المُدارة — Ehsan Ebrahimi',
        ],
        'desc' => [
            'fa' => 'طراحی سایت در ارومیه، سرور و میزبانی مدیریت‌شده، و طراحی فرایند سازمانی (BPMN و ERP). یک نفر مسئول سایت و زیرساختش — نه سه پیمانکار که تقصیر را گردن هم بیندازند.',
            'en' => 'Websites, managed cloud and business process design (BPMN, ERP) from one person who also runs the hosting company behind them.',
            'tr' => 'Web siteleri, yönetilen bulut ve süreç tasarımı (BPMN, ERP) — arkasındaki barındırma şirketini de işleten tek kişiden.', 'ru' => 'Сайты, управляемое облако и проектирование бизнес-процессов (BPMN, ERP) от одного специалиста, который также управляет хостинговой компанией, обеспечивающей их работу.', 'az' => 'Veb saytlar, idarə olunan bulud və biznes proseslərinin layihələndirilməsi (BPMN, ERP) — arxasındakı hostinq şirkətini də idarə edən bir mütəxəssisdən.', 'fr' => 'Sites web, cloud géré et conception de processus métier (BPMN, ERP) par une seule personne, qui dirige aussi leur société d’hébergement.', 'ar' => 'مواقع ويب وسحابة مُدارة وتصميم عمليات الأعمال (BPMN، ERP) على يد شخص واحد يدير أيضًا شركة الاستضافة التي تعتمد عليها.',
        ],
    ],

    'hero' => [
        'badge' => ['fa' => 'پذیرای پروژهٔ جدید', 'en' => 'Available for new projects', 'tr' => 'Yeni projelere açığım', 'ru' => 'Открыт для новых проектов', 'az' => 'Yeni layihələrə açığam', 'fr' => 'Disponible pour de nouveaux projets', 'ar' => 'متاح للمشاريع الجديدة'],
        'h1a' => ['fa' => 'سایت می‌سازم — و', 'en' => 'I build websites — and run the', 'tr' => 'Web siteleri kurarım — ve', 'ru' => 'Я создаю сайты — и сам управляю', 'az' => 'Veb saytlar qururam — və onların', 'fr' => 'Je crée des sites web et gère aussi', 'ar' => 'أُنشئ المواقع وأدير'],
        'h1b' => ['fa' => 'زیرساختش', 'en' => 'infrastructure', 'tr' => 'altyapısını', 'ru' => 'инфраструктурой,', 'az' => 'infrastrukturunu', 'fr' => 'l’infrastructure', 'ar' => 'البنية التحتية'],
        'h1c' => ['fa' => 'را هم خودم می‌گردانم.', 'en' => 'behind them.', 'tr' => 'ben işletirim.', 'ru' => 'на которой они работают.', 'az' => 'özüm idarə edirəm.', 'fr' => 'qui les fait fonctionner.', 'ar' => 'التي تقوم عليها.'],
        'lead' => [
            'fa' => 'بیشترِ طراح‌ها یک صفحهٔ زیبا تحویل می‌دهند، رویِ ارزان‌ترین هاستِ اشتراکی می‌گذارند و می‌روند. من خودم شرکتِ هاستینگ را دارم؛ پس سرعت، پایداری، بکاپ و امنیت مسئلهٔ **من** است، نه پیمانکاری که شما را به او پاس بدهم.',
            'en' => 'Most web designers hand you a beautiful page, drop it on cheap shared hosting, and disappear. I own the hosting company. So speed, uptime, backups and security are my problem — not a vendor I hand you off to.',
            'tr' => 'Çoğu tasarımcı güzel bir sayfa verir, ucuz paylaşımlı hostinge koyar ve kaybolur. Hosting şirketini ben işletiyorum. Yani hız, çalışma süresi, yedekleme ve güvenlik benim sorunum.', 'ru' => 'Большинство веб-дизайнеров передают вам красивую страницу, размещают её на дешёвом виртуальном хостинге и исчезают. Я владею хостинговой компанией. Поэтому скорость, доступность, резервные копии и безопасность — моя ответственность, а не ответственность подрядчика, к которому я вас перенаправлю.', 'az' => 'Veb dizaynerlərin çoxu sizə gözəl səhifə təhvil verir, onu ucuz paylaşılan hostinqdə yerləşdirir və gedir. Hostinq şirkətinin sahibi özüməm. Buna görə sürət, fasiləsiz iş, ehtiyat nüsxələr və təhlükəsizlik başqasına ötürəcəyim məsələ deyil, mənim məsuliyyətimdir.', 'fr' => 'La plupart des webdesigners vous livrent une belle page, la placent sur un hébergement mutualisé bon marché et disparaissent. Je possède la société d’hébergement. La vitesse, la disponibilité, les sauvegardes et la sécurité relèvent donc de ma responsabilité, pas de celle d’un prestataire vers lequel je vous renverrais.', 'ar' => 'يسلّمك معظم مصممي المواقع صفحة جميلة، ويضعونها على استضافة مشتركة رخيصة ثم يختفون. أنا أملك شركة الاستضافة؛ لذا فإن السرعة والتوافر والنسخ الاحتياطي والأمان مسؤولياتي، وليست مسؤولية مزوّد أحيلك إليه.',
        ],
        'cta1' => ['fa' => 'بررسی رایگان سه‌نکته‌ای سایت', 'en' => 'Get a free 3-point site review', 'tr' => 'Ücretsiz 3 maddelik site incelemesi', 'ru' => 'Получить бесплатный обзор сайта по 3 пунктам', 'az' => 'Saytın 3 bənd üzrə ödənişsiz icmalını alın', 'fr' => 'Obtenir un audit gratuit du site en 3 points', 'ar' => 'احصل على مراجعة مجانية لموقعك من 3 نقاط'],
        'cta2' => ['fa' => 'دیدن پکیج‌ها', 'en' => 'See packages', 'tr' => 'Paketleri gör', 'ru' => 'Посмотреть пакеты', 'az' => 'Paketlərə baxın', 'fr' => 'Voir les offres', 'ar' => 'عرض الباقات'],
    ],

    'stats' => [
        ['n' => '15', 'fa' => 'سال گردانندهٔ شرکت هاستینگ', 'en' => 'years running a hosting company', 'tr' => 'yıl hosting şirketi yönetimi', 'ru' => 'лет управления хостинговой компанией', 'az' => 'il hostinq şirkətini idarə etmək təcrübəsi', 'fr' => 'ans à la tête d’une société d’hébergement', 'ar' => 'عامًا في إدارة شركة استضافة'],
        ['n' => '7', 'fa' => 'سال مدیر فناوری یک کارخانه', 'en' => 'years as CTO of a manufacturer', 'tr' => 'yıl üretici firmada CTO', 'ru' => 'лет на должности технического директора производственной компании', 'az' => 'il istehsal şirkətində texnologiya direktoru təcrübəsi', 'fr' => 'ans comme directeur technique d’une entreprise industrielle', 'ar' => 'أعوام مديرًا للتكنولوجيا في شركة صناعية'],
        ['n' => '3', 'fa' => 'زبان: فارسی / انگلیسی / ترکی', 'en' => 'languages: EN / TR / FA', 'tr' => 'dil: TR / EN / FA', 'ru' => 'языка: EN / TR / FA', 'az' => 'dil: EN / TR / FA', 'fr' => 'langues : EN / TR / FA', 'ar' => 'لغات: EN / TR / FA'],
        ['n' => 'ISO', 'fa' => 'مستندسازی ۹۰۰۱ و ۲۷۰۰۱', 'en' => '9001 & 27001 documentation', 'tr' => '9001 ve 27001 dokümantasyonu', 'ru' => 'документация 9001 и 27001', 'az' => '9001 və 27001 sənədləşdirilməsi', 'fr' => 'documentation 9001 et 27001', 'ar' => 'توثيق 9001 و27001'],
    ],

    'problem' => [
        'kicker' => ['fa' => 'مسئلهٔ واقعی', 'en' => 'The real problem', 'tr' => 'Asıl sorun', 'ru' => 'Настоящая проблема', 'az' => 'Əsl problem', 'fr' => 'Le vrai problème', 'ar' => 'المشكلة الحقيقية'],
        'h2' => ['fa' => 'سایت‌ها به‌خاطر طراحی شکست نمی‌خورند', 'en' => 'Websites rarely fail because of design', 'tr' => 'Siteler tasarım yüzünden başarısız olmaz', 'ru' => 'Сайты редко терпят неудачу из-за дизайна', 'az' => 'Veb saytlar nadir hallarda dizayna görə uğursuz olur', 'fr' => 'Les sites web échouent rarement à cause du design', 'ar' => 'نادرًا ما تفشل المواقع بسبب التصميم'],
        'lead' => [
            'fa' => 'به‌خاطر هر چیزی که **پشتِ** طراحی است شکست می‌خورند. چهار شکایتی که مدام می‌شنوم:',
            'en' => 'They fail because of everything behind the design. Four complaints I hear constantly:',
            'tr' => 'Tasarımın arkasındaki her şey yüzünden başarısız olurlar. Sürekli duyduğum dört şikâyet:', 'ru' => 'Они терпят неудачу из-за всего, что стоит за дизайном. Четыре жалобы, которые я слышу постоянно:', 'az' => 'Onlar dizaynın arxasındakı problemlərə görə uğursuz olur. Daim eşitdiyim dörd şikayət:', 'fr' => 'Ils échouent à cause de tout ce qui se trouve derrière le design. Voici quatre plaintes que j’entends constamment :', 'ar' => 'بل تفشل بسبب كل ما يقف وراء التصميم. أربع شكاوى أسمعها باستمرار:',
        ],
        'items' => [
            [
                'q' => ['fa' => '«شش ثانیه طول می‌کشد تا باز شود»', 'en' => '"It takes six seconds to load"', 'tr' => '"Açılması altı saniye sürüyor"', 'ru' => '«Страница загружается шесть секунд»', 'az' => '«Yüklənməsi altı saniyə çəkir»', 'fr' => '« La page met six secondes à charger »', 'ar' => '«يستغرق تحميل الصفحة ست ثوانٍ»'],
                'a' => ['fa' => 'بازدیدکننده پیش از ظاهر شدنِ صفحه می‌رود. روی موبایل بدتر است.', 'en' => "Visitors leave before the page appears. On mobile it's worse.", 'tr' => 'Ziyaretçi sayfa görünmeden ayrılıyor. Mobilde daha kötü.', 'ru' => 'Посетители уходят до появления страницы. На мобильных устройствах ещё хуже.', 'az' => 'Ziyarətçilər səhifə görünməmiş çıxırlar. Mobil cihazlarda vəziyyət daha pisdir.', 'fr' => 'Les visiteurs partent avant que la page s’affiche. Sur mobile, c’est encore pire.', 'ar' => 'يغادر الزوار قبل ظهور الصفحة، والوضع أسوأ على الأجهزة المحمولة.'],
            ],
            [
                'q' => ['fa' => '«وسط کمپین از دسترس خارج شد»', 'en' => '"It went down during our campaign"', 'tr' => '"Kampanya sırasında çöktü"', 'ru' => '«Сайт перестал работать во время нашей кампании»', 'az' => '«Kampaniyamız zamanı sayt işləmədi»', 'fr' => '« Le site est tombé en panne pendant notre campagne »', 'ar' => '«تعطّل الموقع أثناء حملتنا»'],
                'a' => ['fa' => 'پولِ تبلیغ را دادید. ترافیک آمد. سایت نبود.', 'en' => "You paid for the ads. The traffic arrived. The site didn't.", 'tr' => 'Reklam parasını ödediniz. Trafik geldi. Site gelmedi.', 'ru' => 'Вы заплатили за рекламу. Посетители пришли. А сайт не работал.', 'az' => 'Reklama pul ödədiniz. Ziyarətçilər gəldi. Sayt isə işləmədi.', 'fr' => 'Vous avez payé la publicité. Le trafic est arrivé, mais le site était indisponible.', 'ar' => 'دفعت تكاليف الإعلان. وصل الزوار، لكن الموقع لم يكن متاحًا.'],
            ],
            [
                'q' => ['fa' => '«کسی به سازندهٔ سایت دسترسی ندارد»', 'en' => '"Nobody can reach the person who built it"', 'tr' => '"Siteyi yapana kimse ulaşamıyor"', 'ru' => '«Никто не может связаться с разработчиком сайта»', 'az' => '«Saytı hazırlayan şəxslə heç kim əlaqə saxlaya bilmir»', 'fr' => '« Personne ne peut joindre la personne qui a créé le site »', 'ar' => '«لا يستطيع أحد التواصل مع من أنشأ الموقع»'],
                'a' => ['fa' => 'فریلنسر رفته. حالا هیچ‌کس نمی‌داند این سایت چطور کار می‌کند.', 'en' => 'The freelancer moved on. Now nobody knows how it works.', 'tr' => 'Freelancer gitti. Artık kimse nasıl çalıştığını bilmiyor.', 'ru' => 'Фрилансер ушёл. Теперь никто не знает, как работает сайт.', 'az' => 'Frilanser işini bitirib getdi. İndi heç kim saytın necə işlədiyini bilmir.', 'fr' => 'Le freelance est passé à autre chose. Désormais, personne ne sait comment le site fonctionne.', 'ar' => 'انتقل المستقل إلى عمل آخر. والآن لا أحد يعرف كيف يعمل الموقع.'],
            ],
            [
                'q' => ['fa' => '«هک شدیم و بکاپی نبود»', 'en' => '"We got hacked and there was no backup"', 'tr' => '"Hacklendik ve yedek yoktu"', 'ru' => '«Нас взломали, а резервной копии не было»', 'az' => '«Saytımıza müdaxilə edildi, ehtiyat nüsxə isə yox idi»', 'fr' => '« Nous avons été piratés et nous n’avions aucune sauvegarde »', 'ar' => '«تعرّضنا للاختراق ولم تكن هناك نسخة احتياطية»'],
                'a' => ['fa' => 'بکاپ کارِ یک نفری بود. بعد معلوم شد کارِ هیچ‌کس بوده.', 'en' => "Backups were somebody's job. It turned out to be nobody's.", 'tr' => 'Yedekleme birinin işiydi. Meğer kimsenin işi değilmiş.', 'ru' => 'Резервные копии считались чьей-то обязанностью. Выяснилось, что за них не отвечал никто.', 'az' => 'Ehtiyat nüsxələr kiminsə işi sayılırdı. Məlum oldu ki, heç kimin məsuliyyətində deyilmiş.', 'fr' => 'Les sauvegardes étaient censées relever de la responsabilité de quelqu’un. Il s’est avéré que personne ne s’en chargeait.', 'ar' => 'كان يُفترض أن النسخ الاحتياطي مسؤولية أحدهم، لكن اتضح أنه لم يكن مسؤولية أي شخص.'],
            ],
        ],
    ],

    'services' => [
        'kicker' => ['fa' => 'چه کاری می‌کنم', 'en' => 'What I do', 'tr' => 'Ne yapıyorum', 'ru' => 'Чем я занимаюсь', 'az' => 'Nə edirəm', 'fr' => 'Ce que je fais', 'ar' => 'ما أقدّمه'],
        'h2' => ['fa' => 'یک نفر. یک شماره برای تماس.', 'en' => 'One person. One number to call.', 'tr' => 'Tek kişi. Aranacak tek numara.', 'ru' => 'Один специалист. Один номер для связи.', 'az' => 'Bir mütəxəssis. Əlaqə üçün bir nömrə.', 'fr' => 'Une seule personne. Un seul numéro à appeler.', 'ar' => 'شخص واحد. رقم واحد للاتصال.'],
        'lead' => [
            'fa' => 'نه سه پیمانکار که وقتِ خرابی تقصیر را گردنِ هم بیندازند.',
            'en' => 'No three vendors blaming each other when something breaks.',
            'tr' => 'Bir şey bozulduğunda birbirini suçlayan üç tedarikçi yok.', 'ru' => 'Никаких трёх подрядчиков, обвиняющих друг друга при каждом сбое.', 'az' => 'Nasazlıq zamanı bir-birini günahlandıran üç podratçı yoxdur.', 'fr' => 'Pas de trois prestataires qui se rejettent la faute quand quelque chose tombe en panne.', 'ar' => 'لا وجود لثلاثة مزوّدين يلوم كل منهم الآخر عندما يحدث خلل.',
        ],
        'items' => [
            [
                'icon' => 'i-code',
                't' => ['fa' => 'سایت و اپلیکیشن وب', 'en' => 'Websites & web apps', 'tr' => 'Web siteleri ve uygulamalar', 'ru' => 'Сайты и веб-приложения', 'az' => 'Veb saytlar və veb tətbiqlər', 'fr' => 'Sites et applications web', 'ar' => 'مواقع وتطبيقات الويب'],
                'd' => ['fa' => 'سایت شرکتی، سامانهٔ نوبت‌دهی، پورتال مشتری، پلتفرم اختصاصی. ساخته‌شده برای سرعت و جستجو. **طراحی سایت در ارومیه** و سراسر ایران.', 'en' => 'Corporate sites, booking and client portals, custom platforms. Built for speed and search.', 'tr' => 'Kurumsal siteler, randevu ve müşteri portalları, özel platformlar. Hız ve arama için kurulur.', 'ru' => 'Корпоративные сайты, системы бронирования и клиентские порталы, индивидуальные платформы. Созданы с учётом скорости и поисковой видимости.', 'az' => 'Korporativ saytlar, rezervasiya sistemləri və müştəri portalları, fərdi platformalar. Sürət və axtarış üçün hazırlanır.', 'fr' => 'Sites d’entreprise, systèmes de réservation et portails clients, plateformes sur mesure. Conçus pour la rapidité et la visibilité dans les moteurs de recherche.', 'ar' => 'مواقع الشركات وأنظمة الحجز وبوابات العملاء ومنصات مخصصة. مصممة للسرعة والظهور في محركات البحث.'],
            ],
            [
                'icon' => 'i-server',
                't' => ['fa' => 'سرور و فضای ابری', 'en' => 'Cloud & servers', 'tr' => 'Bulut ve sunucular', 'ru' => 'Облако и серверы', 'az' => 'Bulud və serverlər', 'fr' => 'Cloud et serveurs', 'ar' => 'السحابة والخوادم'],
                'd' => ['fa' => 'ابر خصوصی، سرور مجازی، مهاجرت، سخت‌سازی، بکاپ خودکار و پایش پایداری. **سرور در ارومیه** یا هر مکانی که کسب‌وکارتان لازم دارد.', 'en' => 'Private cloud, VPS, migration, hardening, automated backup, uptime monitoring.', 'tr' => 'Özel bulut, VPS, taşıma, sıkılaştırma, otomatik yedekleme, çalışma süresi izleme.', 'ru' => 'Частное облако, VPS, миграция, усиление защиты, автоматическое резервное копирование и мониторинг доступности.', 'az' => 'Özəl bulud, VPS, miqrasiya, təhlükəsizliyin gücləndirilməsi, avtomatik ehtiyat nüsxələmə və fasiləsiz işin monitorinqi.', 'fr' => 'Cloud privé, VPS, migration, sécurisation, sauvegardes automatisées et surveillance de la disponibilité.', 'ar' => 'سحابة خاصة، وخوادم VPS، وترحيل وتعزيز الأمان ونسخ احتياطي آلي ومراقبة التوافر.'],
            ],
            [
                'icon' => 'i-flow',
                't' => ['fa' => 'سامانه‌های سازمانی', 'en' => 'Business systems', 'tr' => 'İş sistemleri', 'ru' => 'Бизнес-системы', 'az' => 'Biznes sistemləri', 'fr' => 'Systèmes d’entreprise', 'ar' => 'أنظمة الأعمال'],
                'd' => ['fa' => 'ERP، برنامه‌ریزی تولید، نگهداری و تعمیرات، داشبورد مدیریتی و **طراحی فرایند در ارومیه** با BPMN.', 'en' => 'ERP, production planning, maintenance, management dashboards, BPMN process automation.', 'tr' => 'ERP, üretim planlama, bakım, yönetim panelleri, BPMN süreç otomasyonu.', 'ru' => 'ERP, планирование производства, техническое обслуживание, управленческие панели и автоматизация процессов BPMN.', 'az' => 'ERP, istehsalın planlaşdırılması, texniki xidmət, idarəetmə panelləri və BPMN proses avtomatlaşdırılması.', 'fr' => 'ERP, planification de la production, maintenance, tableaux de bord de gestion et automatisation des processus BPMN.', 'ar' => 'ERP وتخطيط الإنتاج والصيانة ولوحات الإدارة وأتمتة العمليات باستخدام BPMN.'],
            ],
            [
                'icon' => 'i-message',
                't' => ['fa' => 'شبکه‌های اجتماعی', 'en' => 'Social media', 'tr' => 'Sosyal medya', 'ru' => 'Социальные сети', 'az' => 'Sosial media', 'fr' => 'Réseaux sociaux', 'ar' => 'وسائل التواصل الاجتماعي'],
                'd' => ['fa' => 'محتوا، مدیریت جامعه و کمپین تبلیغاتی — گره‌خورده به سایت، نه شناور و جدا از آن.', 'en' => 'Content, community management and paid campaigns — tied to the site, not floating on their own.', 'tr' => 'İçerik, topluluk yönetimi ve reklam kampanyaları — siteye bağlı, havada değil.', 'ru' => 'Контент, управление сообществом и платные кампании — связанные с сайтом, а не существующие отдельно.', 'az' => 'Məzmun, icmanın idarə edilməsi və ödənişli kampaniyalar — saytdan ayrı deyil, onunla əlaqəli şəkildə.', 'fr' => 'Contenu, gestion de communauté et campagnes payantes, intégrés au site plutôt que menés séparément.', 'ar' => 'المحتوى وإدارة المجتمع والحملات المدفوعة، مرتبطة بالموقع وليست منفصلة عنه.'],
            ],
        ],
    ],

    'pricing' => [
        'kicker' => ['fa' => 'قیمت‌ها', 'en' => 'Pricing', 'tr' => 'Fiyatlar'],
        'h2' => ['fa' => 'قیمت روشن. بدون غافلگیری.', 'en' => 'Clear prices. No surprises.', 'tr' => 'Net fiyatlar. Sürpriz yok.'],
        'lead' => [
            'fa' => 'هر پکیجِ سایت **یک سال میزبانی مدیریت‌شده** دارد — چون ترجیح می‌دهم خودم درست میزبانی‌اش کنم تا اینکه جای دیگری خراب شدنش را تماشا کنم.',
            'en' => "Every website package includes one year of managed hosting — because I'd rather host it properly than watch it break somewhere else.",
            'tr' => 'Her web sitesi paketi bir yıl yönetilen hosting içerir — başka yerde bozulmasını izlemektense düzgün barındırmayı tercih ederim.',
        ],
        /*
        | 🔴 قیمتِ تومانی **تبدیلِ یورو نیست** — قیمتِ مستقلِ بازارِ ایران است.
        |
        | نرخِ زندهٔ سایت حدودِ ۲۱۸٬۰۰۰ تومان به ازای هر یوروست، یعنی €۱٬۴۰۰ می‌شود
        | ~۳۰۵ میلیون تومان. هیچ کسب‌وکارِ کوچکی در ارومیه آن را نمی‌پردازد، و
        | چون کلِ هدفِ این صفحه ورودیِ محلی است، تبدیلِ مستقیم دقیقاً همان هدف را
        | می‌کُشد. پس دو ستونِ قیمت داریم: `irt` برای مشتریِ ایرانی و `eur` برای
        | مشتریِ اروپا/ترکیه — هر کدام برای بازارِ خودش.
        |
        | ⚠️ عمداً از `site_price()` استفاده نمی‌شود: آن `price_factor()`ِ سراسریِ
        | هاست را ضرب می‌کند، و ضریبی که مدیر برای پکیج‌های میزبانی تنظیم می‌کند
        | نباید قیمتِ خدماتِ طراحی را جابه‌جا کند.
        |
        | ⚠️ به‌روزرسانی: این اعداد لنگرِ تومانی‌اند و با تورم کهنه می‌شوند.
        |    فقط همین چند خط را عوض کن — ویو خودش تخفیف را حساب می‌کند.
        */
        'discount_pct' => 20,
        'discount_badge' => ['fa' => '٪۲۰ تخفیف', 'en' => '20% off', 'tr' => '%20 indirim'],
        'discount_note' => [
            'fa' => 'تخفیفِ **راه‌اندازی** — برای پروژه‌هایی که تا پایانِ فصل ثبت شوند.',
            'en' => '**Launch discount** — for projects booked before the end of the quarter.',
            'tr' => '**Lansman indirimi** — çeyrek sonuna kadar rezerve edilen projeler için.',
        ],
        'plans' => [
            [
                'name' => ['fa' => 'شروع', 'en' => 'Starter', 'tr' => 'Başlangıç'],
                'price' => ['irt' => 48_000_000, 'eur' => 1400], 'popular' => false,
                'for' => ['fa' => 'کسب‌وکار کوچک، مطب یا کلینیک تک‌شعبه', 'en' => 'Small business, single-location clinic', 'tr' => 'Küçük işletme, tek şubeli klinik'],
                'features' => [
                    ['fa' => 'تا ۶ صفحه، یک زبان', 'en' => 'Up to 6 pages, one language', 'tr' => '6 sayfaya kadar, tek dil'],
                    ['fa' => 'طراحی اختصاصی و واکنش‌گرا', 'en' => 'Custom responsive design', 'tr' => 'Özel duyarlı tasarım'],
                    ['fa' => 'فرم تماس و سئوی پایه', 'en' => 'Contact form & basic SEO', 'tr' => 'İletişim formu ve temel SEO'],
                    ['fa' => 'Core Web Vitals سبز', 'en' => 'Green Core Web Vitals', 'tr' => 'Yeşil Core Web Vitals'],
                    ['fa' => 'یک سال میزبانی مدیریت‌شده', 'en' => '1 year managed hosting', 'tr' => '1 yıl yönetilen hosting'],
                ],
                'time' => ['fa' => '۲ تا ۳ هفته · ۳۰ روز پشتیبانی', 'en' => '2–3 weeks · 30 days support', 'tr' => '2–3 hafta · 30 gün destek'],
                'cta' => ['fa' => 'درخواست', 'en' => 'Enquire', 'tr' => 'Talep et'],
            ],
            [
                'name' => ['fa' => 'کسب‌وکار', 'en' => 'Business', 'tr' => 'İşletme'],
                'price' => ['irt' => 105_000_000, 'eur' => 2900], 'popular' => true,
                'for' => ['fa' => 'کلینیک چندشعبه، شرکت متوسط', 'en' => 'Multi-location clinic, mid-size company', 'tr' => 'Çok şubeli klinik, orta ölçekli şirket'],
                'features' => [
                    ['fa' => 'تا ۱۵ صفحه، ۲ تا ۳ زبان', 'en' => 'Up to 15 pages, 2–3 languages', 'tr' => '15 sayfaya kadar, 2–3 dil'],
                    ['fa' => 'سامانهٔ نوبت‌دهی یا فرم‌های پیشرفته', 'en' => 'Booking system or advanced forms', 'tr' => 'Randevu sistemi veya gelişmiş formlar'],
                    ['fa' => 'پنل مدیریت محتوا', 'en' => 'Content management panel', 'tr' => 'İçerik yönetim paneli'],
                    ['fa' => 'سئوی کامل و تحقیق کلیدواژه', 'en' => 'Full SEO & keyword research', 'tr' => 'Tam SEO ve anahtar kelime araştırması'],
                    ['fa' => 'آنالیتیکس و رصد نرخ تبدیل', 'en' => 'Analytics & conversion tracking', 'tr' => 'Analitik ve dönüşüm takibi'],
                    ['fa' => 'بکاپ خودکار روزانه', 'en' => 'Daily automated backups', 'tr' => 'Günlük otomatik yedekleme'],
                ],
                'time' => ['fa' => '۴ تا ۵ هفته · ۹۰ روز پشتیبانی', 'en' => '4–5 weeks · 90 days support', 'tr' => '4–5 hafta · 90 gün destek'],
                'cta' => ['fa' => 'درخواست', 'en' => 'Enquire', 'tr' => 'Talep et'],
            ],
            [
                'name' => ['fa' => 'اختصاصی', 'en' => 'Custom', 'tr' => 'Özel'],
                // `from` یعنی «شروع از» — سقفش بعد از جلسهٔ شناخت مشخص می‌شود
                'price' => ['irt' => 260_000_000, 'eur' => 6500, 'from' => true], 'popular' => false,
                'for' => ['fa' => 'پورتال، پلتفرم، ERP، زیرساخت', 'en' => 'Portals, platforms, ERP, infrastructure', 'tr' => 'Portallar, platformlar, ERP, altyapı'],
                'features' => [
                    ['fa' => 'پورتال مشتری و اپلیکیشن وب', 'en' => 'Client portals & web applications', 'tr' => 'Müşteri portalları ve web uygulamaları'],
                    ['fa' => 'پیاده‌سازی ERP و ProcessMaker', 'en' => 'ERP & ProcessMaker implementation', 'tr' => 'ERP ve ProcessMaker uygulaması'],
                    ['fa' => 'مستندسازی فرایند با BPMN', 'en' => 'BPMN process documentation', 'tr' => 'BPMN süreç dokümantasyonu'],
                    ['fa' => 'مهاجرت و سخت‌سازی سرور', 'en' => 'Server migration & hardening', 'tr' => 'Sunucu taşıma ve sıkılaştırma'],
                    ['fa' => 'همکاری به‌عنوان مدیر فناوری پاره‌وقت', 'en' => 'Fractional CTO engagements', 'tr' => 'Yarı zamanlı CTO iş birlikleri'],
                ],
                'time' => ['fa' => 'قیمت ثابت پس از جلسهٔ شناخت', 'en' => 'Fixed price after a discovery call', 'tr' => 'Keşif görüşmesinden sonra sabit fiyat'],
                'cta' => ['fa' => 'رزرو جلسهٔ شناخت', 'en' => 'Book a discovery call', 'tr' => 'Keşif görüşmesi ayarla'],
            ],
        ],
        /*
        | ⚠️ عددها این‌جا هم داده‌اند نه متن، تا **همان** تخفیفِ بالا رویشان بخورد.
        |    اگر در جمله سخت‌کد می‌شدند، روزی که `discount_pct` عوض شود این خط
        |    بی‌صدا قیمتِ قدیمی را نشان می‌داد — و مشتری قیمتِ کارت را با قیمتِ
        |    این خط مقایسه می‌کند.
        */
        'care' => [
            'hosting' => ['irt' => 3_500_000, 'eur' => 90],
            'social' => ['irt' => 18_000_000, 'eur' => 650],
            'text' => [
                'fa' => '**نگهداری ماهانه** از {a} در ماه — میزبانی، SSL، بکاپ روزانه، به‌روزرسانی امنیتی و پایش پایداری. **مدیریت شبکه‌های اجتماعی** از {b} در ماه.',
                'en' => '**Ongoing care** from {a}/month — hosting, SSL, daily backups, security updates and uptime monitoring. **Social media management** from {b}/month.',
                'tr' => '**Sürekli bakım** aylık {a}’dan — hosting, SSL, günlük yedekleme, güvenlik güncellemeleri ve izleme. **Sosyal medya yönetimi** aylık {b}’den.',
            ],
        ],
    ],

    'background' => [
        'kicker' => ['fa' => 'سابقه', 'en' => 'Background', 'tr' => 'Geçmiş', 'ru' => 'Опыт', 'az' => 'Təcrübə', 'fr' => 'Parcours', 'ar' => 'الخبرة'],
        'h2' => ['fa' => 'فناوریِ کارخانه را از کتاب یاد نگرفتم', 'en' => "I didn't learn factory IT from a book", 'tr' => 'Fabrika BT’sini kitaptan öğrenmedim', 'ru' => 'Я освоил ИТ на производстве, а не по учебникам', 'az' => 'Zavodda İT işini kitabdan öyrənməmişəm', 'fr' => 'Je n’ai pas appris l’informatique industrielle dans les livres', 'ar' => 'لم أتعلّم تقنية المعلومات في المصانع من الكتب'],
        'lead' => ['fa' => 'گردانده‌امش — کفِ تولید، وقتی خطِ تولید منتظر است.', 'en' => "I've run it — on the floor, with production waiting.", 'tr' => 'Sahada yönettim — üretim beklerken.', 'ru' => 'Я руководил ИТ прямо в цеху, когда от нашей работы зависело производство.', 'az' => 'İstehsal gözləyərkən İT işinə birbaşa sexdə rəhbərlik etmişəm.', 'fr' => 'J’ai piloté l’informatique sur le terrain, alors que la production attendait.', 'ar' => 'أدرتُ هذه الأنظمة ميدانيًا على أرض المصنع، حين كان الإنتاج ينتظر.'],
        'items' => [
            [
                'org' => 'ServerNet Cloud',
                'd' => ['fa' => 'بنیان‌گذار و مدیرعامل، ۱۵ سال. میزبانی، سرور، دامنه و زیرساخت مدیریت‌شده برای کسب‌وکارها در ایران و خارج.', 'en' => 'Founder & CEO, 15 years. Hosting, servers, domains and managed infrastructure for businesses in Iran and internationally.', 'tr' => 'Kurucu ve CEO, 15 yıl. İran ve dünyada işletmeler için hosting, sunucu, alan adı ve yönetilen altyapı.', 'ru' => 'Основатель и генеральный директор, 15 лет. Хостинг, серверы, домены и управляемая инфраструктура для компаний в Иране и за его пределами.', 'az' => 'Təsisçi və baş direktor, 15 il. İranda və xaricdəki bizneslər üçün hostinq, serverlər, domenlər və idarə olunan infrastruktur.', 'fr' => 'Fondateur et directeur général depuis 15 ans. Hébergement, serveurs, domaines et infrastructure gérée pour des entreprises en Iran et à l’international.', 'ar' => 'مؤسّس ومدير تنفيذي منذ 15 عامًا. استضافة وخوادم ونطاقات وبنية تحتية مُدارة للشركات في إيران وخارجها.'],
            ],
            [
                'org' => 'Jahan Orum Oyaz',
                'd' => ['fa' => 'مدیر فناوری یک کارخانهٔ نساجی، ۷ سال. همهٔ فرایندهای کسب‌وکار با BPMN مستند و در ProcessMaker پیاده شد، هم‌راستا با ISO 9001 و 27001.', 'en' => 'CTO of a textile manufacturer, 7 years. Every business process documented in BPMN and implemented in ProcessMaker, aligned to ISO 9001 and 27001.', 'tr' => 'Tekstil üreticisinde CTO, 7 yıl. Tüm iş süreçleri BPMN ile belgelendi ve ProcessMaker’da uygulandı.', 'ru' => 'Технический директор текстильного предприятия, 7 лет. Все бизнес-процессы описаны в BPMN и внедрены в ProcessMaker в соответствии с ISO 9001 и 27001.', 'az' => 'Tekstil müəssisəsində texnologiya direktoru, 7 il. Bütün biznes prosesləri BPMN ilə sənədləşdirilib və ISO 9001 və 27001 standartlarına uyğun olaraq ProcessMaker platformasında tətbiq edilib.', 'fr' => 'Directeur technique d’un fabricant de textiles pendant 7 ans. Tous les processus métier ont été documentés en BPMN et mis en œuvre dans ProcessMaker, conformément aux normes ISO 9001 et 27001.', 'ar' => 'مدير تقنية لدى شركة لصناعة النسيج لمدة 7 سنوات. وُثّقت جميع عمليات الأعمال باستخدام BPMN ونُفّذت في ProcessMaker بما يتماشى مع معياري ISO 9001 و27001.'],
            ],
            [
                'org' => 'Mammut World Trailer',
                'd' => ['fa' => 'مدیر تحقیق و توسعه، ۳ سال. نقشهٔ فرایند، ERP و گزارش‌های مدیریتی برای سازندهٔ تجهیزات حمل‌ونقل سنگین — به‌علاوهٔ سایتشان.', 'en' => 'R&D Manager, 3 years. Process mapping, ERP and management reporting for a heavy transport equipment manufacturer — plus their website.', 'tr' => 'Ar-Ge Müdürü, 3 yıl. Ağır nakliye ekipmanı üreticisi için süreç haritalama, ERP ve yönetim raporlaması.', 'ru' => 'Руководитель отдела исследований и разработок, 3 года. Картирование процессов, ERP, управленческая отчётность и сайт для производителя тяжёлого транспортного оборудования.', 'az' => 'Tədqiqat və inkişaf rəhbəri, 3 il. Ağır nəqliyyat avadanlığı istehsalçısı üçün proses xəritələri, ERP, idarəetmə hesabatları və veb sayt.', 'fr' => 'Responsable de la recherche et du développement pendant 3 ans. Cartographie des processus, ERP et rapports de gestion pour un fabricant d’équipements de transport lourd, ainsi que son site web.', 'ar' => 'مدير البحث والتطوير لمدة 3 سنوات. رسم خرائط العمليات والعمل على ERP وإعداد التقارير الإدارية لشركة تصنع معدات النقل الثقيل، إلى جانب إنشاء موقعها الإلكتروني.'],
            ],
        ],
        'quote' => [
            'fa' => '«در مدیریت زیرساخت فناوری، امنیت سایبری، توسعهٔ نرم‌افزار و عملیات DevOps مهارت استثنایی نشان داده است… رهبری، توان حل مسئله و تعهدش به کیفیت، تعیین‌کننده بوده است.»',
            'en' => '"He has demonstrated exceptional proficiency in managing our IT infrastructure, cybersecurity, software development, and DevOps operations… His leadership, problem-solving capabilities, and dedication to excellence have been instrumental."',
            'tr' => '"BT altyapımızı, siber güvenliği, yazılım geliştirmeyi ve DevOps operasyonlarını yönetmede olağanüstü yetkinlik gösterdi… Liderliği ve mükemmelliğe bağlılığı belirleyici oldu."', 'ru' => '«Он продемонстрировал исключительное мастерство в управлении нашей ИТ-инфраструктурой, обеспечении кибербезопасности, разработке ПО и операциях DevOps… Его лидерские качества, умение решать проблемы и стремление к высокому качеству сыграли решающую роль».', 'az' => '«İT infrastrukturumuzu, kibertəhlükəsizliyi, proqram təminatının hazırlanmasını və DevOps əməliyyatlarını idarə etməkdə müstəsna bacarıq nümayiş etdirib… Liderliyi, problemləri həll etmək bacarığı və yüksək keyfiyyətə sadiqliyi həlledici rol oynayıb.»', 'fr' => '« Il a fait preuve d’une maîtrise exceptionnelle dans la gestion de notre infrastructure informatique, de la cybersécurité, du développement logiciel et des opérations DevOps… Son leadership, sa capacité à résoudre les problèmes et son souci de l’excellence ont joué un rôle déterminant. »', 'ar' => '«أظهر كفاءة استثنائية في إدارة بنيتنا التحتية لتقنية المعلومات والأمن السيبراني وتطوير البرمجيات وعمليات DevOps … ولقد أدّت قيادته وقدرته على حلّ المشكلات والتزامه بالتميّز دورًا حاسمًا.»',
        ],
        'quote_by' => ['fa' => 'علیرضا نوری — مدیرعامل نساجی اویاز، توصیه‌نامهٔ لینکدین', 'en' => 'Alireza Nouri — CEO, Oyaz Textile · LinkedIn recommendation', 'tr' => 'Alireza Nouri — CEO, Oyaz Tekstil · LinkedIn tavsiyesi', 'ru' => 'Alireza Nouri — генеральный директор Oyaz Textile · рекомендация в LinkedIn', 'az' => 'Alireza Nouri — Oyaz Textile şirkətinin baş direktoru · LinkedIn tövsiyəsi', 'fr' => 'Alireza Nouri — directeur général d’Oyaz Textile · recommandation sur LinkedIn', 'ar' => 'Alireza Nouri — المدير التنفيذي لشركة Oyaz Textile · توصية على LinkedIn'],
    ],

    'process' => [
        'kicker' => ['fa' => 'چطور کار می‌کنیم', 'en' => 'How it works', 'tr' => 'Nasıl çalışır', 'ru' => 'Как мы работаем', 'az' => 'İş qaydası', 'fr' => 'Comment ça se passe', 'ar' => 'كيف نعمل'],
        'h2' => ['fa' => 'چهار قدم، بدون ابهام', 'en' => 'Four steps, no mystery', 'tr' => 'Dört adım, gizem yok', 'ru' => 'Четыре понятных шага', 'az' => 'Dörd aydın addım', 'fr' => 'Quatre étapes, en toute transparence', 'ar' => 'أربع خطوات واضحة'],
        'items' => [
            [
                't' => ['fa' => 'بررسی رایگان سه‌نکته‌ای', 'en' => 'Free 3-point review', 'tr' => 'Ücretsiz 3 maddelik inceleme', 'ru' => 'Бесплатная проверка по 3 пунктам', 'az' => '3 bənd üzrə ödənişsiz təhlil', 'fr' => 'Audit gratuit en 3 points', 'ar' => 'مراجعة مجانية من 3 نقاط'],
                'd' => ['fa' => 'به آنچه دارید نگاه می‌کنم و سه چیزی را که اول درست می‌کردم برایتان می‌فرستم. دوتایش را خودتان می‌توانید انجام دهید. بدون تماس، بدون هزینه.', 'en' => "I look at what you have and send the three things I'd fix first. Two of them you can do yourself. No call required, no charge.", 'tr' => 'Elinizdekine bakıp ilk düzelteceğim üç şeyi gönderirim. İkisini kendiniz yapabilirsiniz. Görüşme yok, ücret yok.', 'ru' => 'Я изучу то, что у вас уже есть, и пришлю три рекомендации: что стоит исправить в первую очередь. Две из них вы сможете выполнить сами. Без звонка и без оплаты.', 'az' => 'Mövcud vəziyyətə baxıb ilk növbədə düzəldəcəyim üç məsələni sizə göndərəcəyəm. Onlardan ikisini özünüz həll edə bilərsiniz. Zəngə ehtiyac yoxdur, ödəniş də yoxdur.', 'fr' => 'J’examine ce que vous avez déjà et je vous indique les trois points que je corrigerais en priorité. Vous pouvez en traiter deux vous-même. Sans appel et sans frais.', 'ar' => 'أراجع ما لديك وأرسل إليك أول ثلاثة أمور أقترح إصلاحها. يمكنك معالجة اثنين منها بنفسك. لا حاجة إلى مكالمة ولا رسوم.'],
            ],
            [
                't' => ['fa' => 'دامنهٔ کار و قیمت ثابت', 'en' => 'Scope & fixed price', 'tr' => 'Kapsam ve sabit fiyat', 'ru' => 'Объём работ и фиксированная цена', 'az' => 'İşin həcmi və sabit qiymət', 'fr' => 'Périmètre et prix fixe', 'ar' => 'نطاق العمل وسعر ثابت'],
                'd' => ['fa' => '۱۵ دقیقه تا بفهمم واقعاً به چه چیزی نیاز دارید. بعد یک قیمت ثابت — نه بازه‌ای که بعداً بزرگ شود.', 'en' => '15 minutes to understand what you actually need. Then a fixed price — not a range that grows later.', 'tr' => 'Gerçekte neye ihtiyacınız olduğunu anlamak için 15 dakika. Sonra sabit fiyat — sonradan büyüyen bir aralık değil.', 'ru' => '15 минут, чтобы понять, что вам действительно нужно. Затем — фиксированная цена, а не диапазон, который вырастет позже.', 'az' => 'Həqiqətən nəyə ehtiyacınız olduğunu anlamaq üçün 15 dəqiqə. Sonra isə sabit qiymət — sonradan artan qiymət aralığı deyil.', 'fr' => '15 minutes pour comprendre ce dont vous avez vraiment besoin. Ensuite, un prix fixe, pas une fourchette qui augmente par la suite.', 'ar' => '15 دقيقة لفهم ما تحتاجه فعلًا. بعدها أحدّد سعرًا ثابتًا، لا نطاقًا سعريًا يرتفع لاحقًا.'],
            ],
            [
                't' => ['fa' => 'ساخت، جلوی چشم شما', 'en' => 'Build, with you watching', 'tr' => 'Siz izlerken inşa', 'ru' => 'Разработка у вас на глазах', 'az' => 'Hazırlanma prosesini izləyin', 'fr' => 'Suivez le développement', 'ar' => 'التنفيذ أمام عينيك'],
                'd' => ['fa' => 'از هفتهٔ اول یک لینک آزمایشی دارید. پیشرفت را همان‌طور که اتفاق می‌افتد می‌بینید، نه یک رونماییِ آخر کار.', 'en' => 'A staging link from week one. You see progress as it happens, not a reveal at the end.', 'tr' => 'İlk haftadan bir test bağlantısı. İlerlemeyi anında görürsünüz.', 'ru' => 'Уже на первой неделе вы получите ссылку на тестовую версию. Вы увидите ход работы, а не только готовый результат в конце.', 'az' => 'İlk həftədən sınaq versiyasına keçid alacaqsınız. Nəticəni yalnız sonda görmək əvəzinə, işin gedişini izləyəcəksiniz.', 'fr' => 'Dès la première semaine, vous recevez un lien vers le site de préproduction. Vous suivez les avancées au fur et à mesure, sans attendre la présentation finale.', 'ar' => 'تحصل على رابط للنسخة التجريبية منذ الأسبوع الأول. وترى التقدّم أولًا بأوّل بدل انتظار العرض النهائي.'],
            ],
            [
                't' => ['fa' => 'انتشار — و من می‌مانم', 'en' => 'Launch — and I stay', 'tr' => 'Yayın — ve ben kalırım', 'ru' => 'Запуск — и я остаюсь рядом', 'az' => 'Yayımdan sonra da yanınızdayam', 'fr' => 'Mise en ligne, et je reste à vos côtés', 'ar' => 'النشر، وأبقى معك بعده'],
                'd' => ['fa' => 'روی زیرساخت خودم میزبانی می‌شود، پایش می‌شود، بکاپ می‌گیرد. بعد از انتشار غیب نمی‌شوم. کلِ ماجرا همین است.', 'en' => "Hosted on my infrastructure, monitored, backed up. I don't disappear after launch. That's the whole point.", 'tr' => 'Kendi altyapımda barındırılır, izlenir, yedeklenir. Yayından sonra kaybolmam.', 'ru' => 'Сайт размещён на моей инфраструктуре: я слежу за его работой и делаю резервные копии. После запуска я не пропадаю. В этом и смысл.', 'az' => 'Sayt öz infrastrukturumda yerləşdirilir, izlənilir və ehtiyat nüsxəsi çıxarılır. Yayımdan sonra yoxa çıxmıram. Əsas fərq də budur.', 'fr' => 'Le site est hébergé sur mon infrastructure, avec surveillance et sauvegardes. Je ne disparais pas après la mise en ligne : c’est tout l’intérêt.', 'ar' => 'يُستضاف الموقع على بنيتي التحتية، مع المراقبة والنسخ الاحتياطي. لا أختفي بعد النشر؛ وهذا هو جوهر الخدمة.'],
            ],
        ],
    ],

    'faq' => [
        'kicker' => ['fa' => 'پرسش‌های پرتکرار', 'en' => 'FAQ', 'tr' => 'SSS', 'ru' => 'Частые вопросы', 'az' => 'Tez-tez verilən suallar', 'fr' => 'Questions fréquentes', 'ar' => 'الأسئلة الشائعة'],
        'h2' => ['fa' => 'جواب‌های رُک', 'en' => 'Straight answers', 'tr' => 'Net cevaplar', 'ru' => 'Прямые ответы', 'az' => 'Açıq cavablar', 'fr' => 'Des réponses sans détour', 'ar' => 'إجابات مباشرة'],
        'items' => [
            [
                'q' => ['fa' => 'کجا مستقر هستید؟', 'en' => 'Where are you based?', 'tr' => 'Nerede bulunuyorsunuz?', 'ru' => 'Где вы работаете?', 'az' => 'Harada fəaliyyət göstərirsiniz?', 'fr' => 'Où êtes-vous basé ?', 'ar' => 'أين يقع مقرّ عملك؟'],
                'a' => ['fa' => 'پایگاهم **ارومیه** است و بین ارومیه و استانبول کار می‌کنم؛ با مشتریانی در سراسر ایران، ترکیه، حاشیهٔ خلیج فارس و اروپا دورکاری دارم. پیش از هر تعهدی، صریح می‌گویم کار کجا انجام می‌شود و صورت‌حساب چطور است.', 'en' => "I'm based in Urmia and work between Urmia and Istanbul, remotely with clients across Türkiye, the Gulf and Europe. I'll always be straight with you about where the work is done and how invoicing works before you commit to anything.", 'tr' => 'Urmiye merkezliyim, Urmiye ve İstanbul arasında çalışıyorum; Türkiye, Körfez ve Avrupa’daki müşterilerle uzaktan. Taahhütten önce işin nerede yapıldığını net söylerim.', 'ru' => 'Я базируюсь в Урмии и работаю между Урмией и Стамбулом. Дистанционно сотрудничаю с клиентами из Турции, стран Персидского залива и Европы. До того как вы возьмёте на себя обязательства, я прямо скажу, где будет выполняться работа и как выставляются счета.', 'az' => 'Urmiya mənim əsas iş yerimdir. Urmiya ilə İstanbul arasında çalışır, Türkiyə, Körfəz ölkələri və Avropadakı müştərilərlə məsafədən işləyirəm. Öhdəlik götürməzdən əvvəl işin harada görüləcəyini və hesab-fakturanın necə veriləcəyini açıq izah edəcəyəm.', 'fr' => 'Je suis basé à Ourmia et je travaille entre Ourmia et Istanbul, à distance avec des clients en Turquie, dans les pays du Golfe et en Europe. Avant tout engagement, je vous explique clairement où le travail sera réalisé et comment la facturation se fera.', 'ar' => 'مقرّي في أرومية وأعمل بين أرومية وإسطنبول، وعن بُعد مع عملاء في تركيا ودول الخليج وأوروبا. قبل أي التزام، أوضّح لك أين يُنجز العمل وكيف تُصدر الفواتير.'],
            ],
            [
                'q' => ['fa' => 'پرداخت چطور است؟', 'en' => 'How do payments work?', 'tr' => 'Ödemeler nasıl işliyor?'],
                /*
                | ⚠️ پاسخِ فارسی عمداً ترجمهٔ پاسخِ انگلیسی نیست.
                |    مشتریِ ایرانی به تومان و از راهِ کارت/حواله پرداخت می‌کند؛
                |    «حواله بانکی به یورو یا تتر» برای او هم بی‌ربط است هم
                |    نگران‌کننده. زبان که عوض می‌شود، گاهی **واقعیتِ کسب‌وکار**
                |    هم عوض می‌شود، نه فقط کلمه‌ها.
                */
                'a' => ['fa' => 'کارت‌به‌کارت یا واریز به حساب، به تومان — فاکتور رسمی هم صادر می‌شود. پروژه تا ۱۰۰ میلیون تومان: ۵۰٪ شروع، ۵۰٪ تحویل. بالاتر از آن: ۴۰ / ۳۰ / ۳۰. طرح‌های ماهانه پیش‌پرداخت است.', 'en' => 'Bank transfer in EUR, or USDT if you prefer. Projects up to €3,000: 50% to start, 50% on delivery. Above that: 40 / 30 / 30. Monthly plans are paid in advance.', 'tr' => 'EUR banka havalesi veya isterseniz USDT. €3.000’a kadar: %50 başlangıç, %50 teslim. Üzeri: 40 / 30 / 30. Aylık planlar peşin.'],
            ],
            [
                'q' => ['fa' => 'اگر از قبل سایت داشته باشم چه؟', 'en' => 'What if I already have a website?', 'tr' => 'Zaten bir sitem varsa?', 'ru' => 'Что, если у меня уже есть сайт?', 'az' => 'Artıq veb saytım varsa, nə etməliyəm?', 'fr' => 'Et si j’ai déjà un site web ?', 'ar' => 'ماذا لو كان لديّ موقع بالفعل؟'],
                'a' => ['fa' => 'با بررسی رایگان شروع کنید — اغلب جواب «سه چیز را درست کن» است نه «همه‌چیز را از نو بساز». اگر بازسازی نمی‌ارزد، همان را می‌گویم. ترجیح می‌دهم پروژه‌ای را از دست بدهم تا اینکه چیزی را به شما بفروشم که لازم ندارید.', 'en' => 'Then start with the free review — often the answer is "fix three things", not "rebuild everything". I\'ll tell you if a rebuild isn\'t worth it. I\'d rather lose a project than sell you one you don\'t need.', 'tr' => 'Ücretsiz incelemeyle başlayın — genelde cevap "üç şeyi düzelt" olur, "her şeyi yeniden yap" değil. Değmiyorsa söylerim.', 'ru' => 'Тогда начните с бесплатной проверки: часто достаточно исправить три вещи, а не переделывать всё. Если полная переделка не оправданна, я так и скажу. Лучше отказаться от проекта, чем продать вам ненужную услугу.', 'az' => 'Onda ödənişsiz təhlildən başlayın. Çox vaxt hər şeyi yenidən qurmaq yox, üç məsələni düzəltmək kifayətdir. Yenidən qurmağa dəymirsə, bunu sizə deyəcəyəm. Lazımsız xidmət satmaqdansa layihədən imtina edərəm.', 'fr' => 'Commencez par l’audit gratuit. Souvent, il suffit de corriger trois points, pas de tout refaire. Si une refonte ne se justifie pas, je vous le dirai. Je préfère renoncer à un projet que de vous vendre ce dont vous n’avez pas besoin.', 'ar' => 'ابدأ بالمراجعة المجانية؛ غالبًا ما يكفي إصلاح ثلاثة أمور بدل إعادة بناء كل شيء. سأخبرك إن لم تكن إعادة البناء مجدية. أفضّل أن أفقد مشروعًا على أن أبيع لك خدمة لا تحتاجها.'],
            ],
            [
                'q' => ['fa' => 'با چه زبان‌هایی کار می‌کنید؟', 'en' => 'Which languages do you work in?', 'tr' => 'Hangi dillerde çalışıyorsunuz?', 'ru' => 'На каких языках вы работаете?', 'az' => 'Hansı dillərdə işləyirsiniz?', 'fr' => 'Dans quelles langues travaillez-vous ?', 'ar' => 'بأي لغات تعمل؟'],
                'a' => ['fa' => 'فارسی، ترکی و انگلیسی — هم برای گفتگو و هم برای خودِ سایت‌ها، با پشتیبانی کامل راست‌به‌چپ.', 'en' => 'English, Turkish and Persian — for both the conversation and the websites themselves, including full right-to-left support.', 'tr' => 'Türkçe, İngilizce ve Farsça — hem görüşme hem de siteler için, tam sağdan-sola desteğiyle.', 'ru' => 'На английском, турецком и персидском — и в общении, и в самих сайтах, с полной поддержкой письма справа налево.', 'az' => 'İngilis, türk və fars dillərində — həm ünsiyyətdə, həm də saytların özündə. Sağdan sola yazı tam dəstəklənir.', 'fr' => 'En anglais, en turc et en persan, aussi bien pour nos échanges que pour les sites eux-mêmes, avec une prise en charge complète de l’écriture de droite à gauche.', 'ar' => 'بالإنجليزية والتركية والفارسية، سواء في التواصل أو في المواقع نفسها، مع دعم كامل للكتابة من اليمين إلى اليسار.'],
            ],
            [
                'q' => ['fa' => 'فقط سایت می‌سازید یا با کارخانه هم کار می‌کنید؟', 'en' => 'Do you work with factories, or only websites?', 'tr' => 'Fabrikalarla da çalışır mısınız?', 'ru' => 'Вы работаете с заводами или только делаете сайты?', 'az' => 'Zavodlarla da işləyirsiniz, yoxsa yalnız veb sayt hazırlayırsınız?', 'fr' => 'Travaillez-vous aussi avec des usines ou créez-vous seulement des sites ?', 'ar' => 'هل تعمل مع المصانع أيضًا أم تكتفي بإنشاء المواقع؟'],
                'a' => ['fa' => 'هر دو. سایت رایج‌ترین نقطهٔ شروع است، ولی مستندسازی فرایند، ERP، داشبورد و زیرساخت جایی است که بیشترِ یک دههٔ گذشته را گذرانده‌ام.', 'en' => "Both. Websites are the most common starting point, but process documentation, ERP, dashboards and infrastructure are where I've spent most of the last decade.", 'tr' => 'İkisi de. Siteler en yaygın başlangıç noktası, ama süreç dokümantasyonu, ERP ve altyapı son on yılımın çoğu.', 'ru' => 'И то и другое. Сайт — самая частая отправная точка, но бо́льшую часть последнего десятилетия я занимался документированием процессов, ERP, панелями управления и инфраструктурой.', 'az' => 'Hər ikisi. Veb sayt ən çox rast gəlinən başlanğıc nöqtəsidir, amma son on ilin böyük hissəsində proseslərin sənədləşdirilməsi, ERP, idarəetmə panelləri və infrastrukturla məşğul olmuşam.', 'fr' => 'Les deux. Le site web est souvent le point de départ, mais j’ai consacré l’essentiel des dix dernières années à la documentation des processus, aux systèmes ERP, aux tableaux de bord et à l’infrastructure.', 'ar' => 'أعمل في المجالين. الموقع هو نقطة البداية الأكثر شيوعًا، لكنني أمضيت معظم العقد الأخير في توثيق العمليات والعمل على ERP ولوحات المتابعة والبنية التحتية.'],
            ],
        ],
    ],

    'cta' => [
        'h2' => ['fa' => 'با بررسی رایگان شروع کنید', 'en' => 'Start with the free review', 'tr' => 'Ücretsiz incelemeyle başlayın', 'ru' => 'Начните с бесплатной проверки', 'az' => 'Ödənişsiz təhlildən başlayın', 'fr' => 'Commencez par un audit gratuit', 'ar' => 'ابدأ بمراجعة مجانية'],
        'lead' => [
            'fa' => 'نشانی سایتتان را برایم بفرستید. ظرف ۲۴ ساعت سه چیزی را که اول درست می‌کردم می‌نویسم — بدون تماس، بدون هزینه، بدون دنبالهٔ ایمیل‌های تبلیغاتی.',
            'en' => "Send me your website address. I'll reply within 24 hours with the three things I'd fix first — no call, no charge, no follow-up sequence.",
            'tr' => 'Site adresinizi gönderin. 24 saat içinde ilk düzelteceğim üç şeyi yazarım — görüşme yok, ücret yok, takip e-postası yok.', 'ru' => 'Пришлите мне адрес вашего сайта. В течение 24 часов я отвечу и назову три вещи, которые исправил бы в первую очередь. Без звонка, без оплаты и без серии рекламных писем.', 'az' => 'Saytınızın ünvanını mənə göndərin. 24 saat ərzində ilk növbədə düzəldəcəyim üç məsələni yazacağam. Zəng, ödəniş və ardıcıl reklam məktubları yoxdur.', 'fr' => 'Envoyez-moi l’adresse de votre site. Je vous répondrai sous 24 heures avec les trois points que je corrigerais en premier. Sans appel, sans frais et sans série de courriels promotionnels.', 'ar' => 'أرسل إليّ عنوان موقعك. سأردّ خلال 24 ساعة بأول ثلاثة أمور أقترح إصلاحها، بلا مكالمة أو رسوم أو سلسلة من الرسائل الترويجية.',
        ],
        'btn' => ['fa' => 'نشانی سایتتان را ایمیل کنید', 'en' => 'Email me your site', 'tr' => 'Sitenizi e-posta ile gönderin', 'ru' => 'Отправить адрес сайта по почте', 'az' => 'Saytınızın ünvanını e-poçtla göndərin', 'fr' => 'Envoyez-moi votre site par e-mail', 'ar' => 'أرسل رابط موقعك بالبريد الإلكتروني'],
    ],
];

$localized['city']['fr'] ??= 'Urmia';
$localized['meta']['title']['fr'] ??= 'Conception web et infrastructure gérée — Ehsan Ebrahimi';
$localized['meta']['desc']['fr'] ??= 'Sites web, cloud géré et conception de processus métier (BPMN, ERP) par une seule personne qui dirige aussi l\'entreprise d\'hébergement derrière eux.';
$localized['hero']['badge']['fr'] ??= 'Disponible pour de nouveaux projets';
$localized['hero']['h1a']['fr'] ??= 'Je crée des sites web — et je gère l\'';
$localized['hero']['h1b']['fr'] ??= 'infrastructure';
$localized['hero']['h1c']['fr'] ??= 'derrière eux.';
$localized['hero']['lead']['fr'] ??= 'La plupart des web designers vous livrent une belle page, la déposent sur un hébergement mutualisé bon marché et disparaissent. Je possède l\'entreprise d\'hébergement. La vitesse, la disponibilité, les sauvegardes et la sécurité sont donc mon problème — pas celui d\'un prestataire à qui je vous confie.';
$localized['hero']['cta1']['fr'] ??= 'Obtenir une analyse gratuite de site en 3 points';
$localized['hero']['cta2']['fr'] ??= 'Voir les forfaits';
$localized['stats'][0]['fr'] ??= 'ans à diriger une entreprise d\'hébergement';
$localized['stats'][1]['fr'] ??= 'ans comme CTO d\'un fabricant';
$localized['stats'][2]['fr'] ??= 'langues : EN / TR / FA';
$localized['stats'][3]['fr'] ??= 'documentation 9001 et 27001';
$localized['problem']['kicker']['fr'] ??= 'Le vrai problème';
$localized['problem']['h2']['fr'] ??= 'Les sites web échouent rarement à cause du design';
$localized['problem']['lead']['fr'] ??= 'Ils échouent à cause de tout ce qui se trouve derrière le design. Quatre plaintes que j\'entends constamment :';
$localized['problem']['items'][0]['q']['fr'] ??= '« Il met six secondes à charger »';
$localized['problem']['items'][0]['a']['fr'] ??= 'Les visiteurs partent avant que la page n\'apparaisse. Sur mobile, c\'est pire.';
$localized['problem']['items'][1]['q']['fr'] ??= '« Le site est tombé pendant notre campagne »';
$localized['problem']['items'][1]['a']['fr'] ??= 'Vous avez payé les publicités. Le trafic est arrivé. Le site, non.';
$localized['problem']['items'][2]['q']['fr'] ??= '« Personne ne peut joindre celui qui l\'a construit »';
$localized['problem']['items'][2]['a']['fr'] ??= 'Le freelance est passé à autre chose. Plus personne ne sait comment ça fonctionne.';
$localized['problem']['items'][3]['q']['fr'] ??= '« On s\'est fait pirater et il n\'y avait aucune sauvegarde »';
$localized['problem']['items'][3]['a']['fr'] ??= 'Les sauvegardes étaient le travail de quelqu\'un. Il s\'est avéré que c\'était celui de personne.';
$localized['services']['kicker']['fr'] ??= 'Ce que je fais';
$localized['services']['h2']['fr'] ??= 'Une personne. Un seul numéro à appeler.';
$localized['services']['lead']['fr'] ??= 'Pas trois prestataires qui se renvoient la faute quand quelque chose tombe en panne.';
$localized['services']['items'][0]['t']['fr'] ??= 'Sites web et applications web';
$localized['services']['items'][0]['d']['fr'] ??= 'Sites institutionnels, réservation et portails clients, plateformes sur mesure. Conçus pour la vitesse et le référencement.';
$localized['services']['items'][1]['t']['fr'] ??= 'Cloud et serveurs';
$localized['services']['items'][1]['d']['fr'] ??= 'Cloud privé, VPS, migration, durcissement, sauvegarde automatisée, supervision de la disponibilité.';
$localized['services']['items'][2]['t']['fr'] ??= 'Systèmes métier';
$localized['services']['items'][2]['d']['fr'] ??= 'ERP, planification de la production, maintenance, tableaux de bord de gestion, automatisation des processus BPMN.';
$localized['services']['items'][3]['t']['fr'] ??= 'Réseaux sociaux';
$localized['services']['items'][3]['d']['fr'] ??= 'Contenu, gestion de communauté et campagnes payantes — liés au site, pas flottant dans leur coin.';
$localized['pricing']['kicker']['fr'] ??= 'Tarifs';
$localized['pricing']['h2']['fr'] ??= 'Des prix clairs. Sans surprises.';
$localized['pricing']['lead']['fr'] ??= 'Chaque forfait de site web inclut un an d\'hébergement géré — car je préfère l\'héberger correctement plutôt que de le voir tomber en panne ailleurs.';
$localized['pricing']['discount_badge']['fr'] ??= '20 % de réduction';
$localized['pricing']['discount_note']['fr'] ??= '**Remise de lancement** — pour les projets réservés avant la fin du trimestre.';
$localized['pricing']['plans'][0]['name']['fr'] ??= 'Débutant';
$localized['pricing']['plans'][0]['for']['fr'] ??= 'Petite entreprise, cabinet à site unique';
$localized['pricing']['plans'][0]['features'][0]['fr'] ??= 'Jusqu\'à 6 pages, une langue';
$localized['pricing']['plans'][0]['features'][1]['fr'] ??= 'Design responsive sur mesure';
$localized['pricing']['plans'][0]['features'][2]['fr'] ??= 'Formulaire de contact et SEO de base';
$localized['pricing']['plans'][0]['features'][3]['fr'] ??= 'Green Core Web Vitals';
$localized['pricing']['plans'][0]['features'][4]['fr'] ??= '1 an d\'hébergement géré';
$localized['pricing']['plans'][0]['time']['fr'] ??= '2–3 semaines · 30 jours de support';
$localized['pricing']['plans'][0]['cta']['fr'] ??= 'Demander';
$localized['pricing']['plans'][1]['name']['fr'] ??= 'Business';
$localized['pricing']['plans'][1]['for']['fr'] ??= 'Cabinet multi-sites, entreprise de taille moyenne';
$localized['pricing']['plans'][1]['features'][0]['fr'] ??= 'Jusqu\'à 15 pages, 2–3 langues';
$localized['pricing']['plans'][1]['features'][1]['fr'] ??= 'Système de réservation ou formulaires avancés';
$localized['pricing']['plans'][1]['features'][2]['fr'] ??= 'Panneau de gestion de contenu';
$localized['pricing']['plans'][1]['features'][3]['fr'] ??= 'SEO complet et recherche de mots-clés';
$localized['pricing']['plans'][1]['features'][4]['fr'] ??= 'Analytique et suivi des conversions';
$localized['pricing']['plans'][1]['features'][5]['fr'] ??= 'Sauvegardes automatisées quotidiennes';
$localized['pricing']['plans'][1]['time']['fr'] ??= '4–5 semaines · 90 jours d\'assistance';
$localized['pricing']['plans'][1]['cta']['fr'] ??= 'Demander un devis';
$localized['pricing']['plans'][2]['name']['fr'] ??= 'Sur mesure';
$localized['pricing']['plans'][2]['for']['fr'] ??= 'Portails, plateformes, ERP, infrastructure';
$localized['pricing']['plans'][2]['features'][0]['fr'] ??= 'Portails clients et applications web';
$localized['pricing']['plans'][2]['features'][1]['fr'] ??= 'Implémentation ERP et ProcessMaker';
$localized['pricing']['plans'][2]['features'][2]['fr'] ??= 'Documentation des processus BPMN';
$localized['pricing']['plans'][2]['features'][3]['fr'] ??= 'Migration et durcissement de serveurs';
$localized['pricing']['plans'][2]['features'][4]['fr'] ??= 'Missions de CTO à temps partagé';
$localized['pricing']['plans'][2]['time']['fr'] ??= 'Prix fixe après un appel de découverte';
$localized['pricing']['plans'][2]['cta']['fr'] ??= 'Réserver un appel de découverte';
$localized['pricing']['care']['text']['fr'] ??= '**Maintenance continue** à partir de {a}/mois — hébergement, SSL, sauvegardes quotidiennes, mises à jour de sécurité et surveillance de la disponibilité. **Gestion des réseaux sociaux** à partir de {b}/mois.';
$localized['background']['kicker']['fr'] ??= 'Parcours';
$localized['background']['h2']['fr'] ??= 'Je n\'ai pas appris l\'IT industrielle dans un livre';
$localized['background']['lead']['fr'] ??= 'Je l\'ai vécue — sur le terrain, avec la production qui attend.';
$localized['background']['items'][0]['d']['fr'] ??= 'Fondateur et CEO, 15 ans. Hébergement, serveurs, domaines et infrastructure gérée pour des entreprises en Iran et à l\'international.';
$localized['background']['items'][1]['d']['fr'] ??= 'CTO d\'un fabricant textile, 7 ans. Chaque processus métier documenté en BPMN et implémenté dans ProcessMaker, aligné sur ISO 9001 et 27001.';
$localized['background']['items'][2]['d']['fr'] ??= 'Responsable R&D, 3 ans. Cartographie des processus, ERP et reporting de gestion pour un fabricant d\'équipements de transport lourd — ainsi que leur site web.';
$localized['background']['quote']['fr'] ??= '« Il a démontré une maîtrise exceptionnelle dans la gestion de notre infrastructure IT, de la cybersécurité, du développement logiciel et des opérations DevOps… Son leadership, sa capacité à résoudre les problèmes et son engagement envers l\'excellence ont été déterminants. »';
$localized['background']['quote_by']['fr'] ??= 'Alireza Nouri — CEO, Oyaz Textile · Recommandation LinkedIn';
$localized['process']['kicker']['fr'] ??= 'Comment ça marche';
$localized['process']['h2']['fr'] ??= 'Quatre étapes, sans mystère';
$localized['process']['items'][0]['t']['fr'] ??= 'Audit gratuit en 3 points';
$localized['process']['items'][0]['d']['fr'] ??= 'Je regarde ce que vous avez et je vous envoie les trois choses que je corrigerais en premier. Deux d\'entre elles, vous pouvez les faire vous-même. Pas d\'appel requis, pas de frais.';
$localized['process']['items'][1]['t']['fr'] ??= 'Périmètre et prix fixe';
$localized['process']['items'][1]['d']['fr'] ??= '15 minutes pour comprendre ce dont vous avez réellement besoin. Puis un prix fixe — pas une fourchette qui s\'élargit plus tard.';
$localized['process']['items'][2]['t']['fr'] ??= 'Construction, avec vous à l\'écoute';
$localized['process']['items'][2]['d']['fr'] ??= 'Un lien de préproduction dès la première semaine. Vous voyez l\'avancement au fur et à mesure, pas une révélation à la fin.';
$localized['process']['items'][3]['t']['fr'] ??= 'Lancement — et je reste';
$localized['process']['items'][3]['d']['fr'] ??= 'Hébergé sur mon infrastructure, surveillé, sauvegardé. Je ne disparais pas après le lancement. C\'est tout l\'intérêt.';
$localized['faq']['kicker']['fr'] ??= 'FAQ';
$localized['faq']['h2']['fr'] ??= 'Des réponses directes';
$localized['faq']['items'][0]['q']['fr'] ??= 'Où êtes-vous basé ?';
$localized['faq']['items'][0]['a']['fr'] ??= 'Je suis basé à Urmia et je travaille entre Urmia et Istanbul, à distance avec des clients en Türkiye, dans le Golfe et en Europe. Je serai toujours franc avec vous sur le lieu où le travail est effectué et sur le fonctionnement de la facturation avant tout engagement.';
$localized['faq']['items'][1]['q']['fr'] ??= 'Comment se passent les paiements ?';
$localized['faq']['items'][1]['a']['fr'] ??= 'Virement bancaire en EUR, ou USDT si vous préférez. Projets jusqu\'à €3,000 : 50 % au démarrage, 50 % à la livraison. Au-delà : 40 / 30 / 30. Les forfaits mensuels sont payés d\'avance.';
$localized['faq']['items'][2]['q']['fr'] ??= 'Et si j\'ai déjà un site web ?';
$localized['faq']['items'][2]['a']['fr'] ??= 'Alors commencez par l\'audit gratuit — souvent la réponse est « corriger trois choses », pas « tout refaire ». Je vous dirai si une refonte ne vaut pas le coup. Je préfère perdre un projet que de vous vendre quelque chose dont vous n\'avez pas besoin.';
$localized['faq']['items'][3]['q']['fr'] ??= 'Dans quelles langues travaillez-vous ?';
$localized['faq']['items'][3]['a']['fr'] ??= 'Anglais, turc et persan — pour la conversation comme pour les sites eux-mêmes, y compris la prise en charge complète de l\'écriture de droite à gauche.';
$localized['faq']['items'][4]['q']['fr'] ??= 'Travaillez-vous avec des usines, ou uniquement des sites web ?';
$localized['faq']['items'][4]['a']['fr'] ??= 'Les deux. Les sites web sont le point de départ le plus courant, mais la documentation des processus, l\'ERP, les tableaux de bord et l\'infrastructure sont ce à quoi j\'ai consacré l\'essentiel de la dernière décennie.';
$localized['cta']['h2']['fr'] ??= 'Commencez par l\'audit gratuit';
$localized['cta']['lead']['fr'] ??= 'Envoyez-moi l\'adresse de votre site. Je vous réponds sous 24 heures avec les trois choses que je corrigerais en premier — pas d\'appel, pas de frais, pas de séquence de relance.';
$localized['cta']['btn']['fr'] ??= 'Envoyez-moi l\'adresse de votre site par e-mail';
$localized['city']['ar'] ??= 'أرومية';
$localized['meta']['title']['ar'] ??= 'تصميم المواقع والبنية التحتية المُدارة — إحسان إبراهيمي';
$localized['meta']['desc']['ar'] ??= 'مواقع إلكترونية وسحابة مُدارة وتصميم عمليات الأعمال (BPMN، ERP) من شخص واحد يدير أيضًا شركة الاستضافة التي تقف خلفها.';
$localized['hero']['badge']['ar'] ??= 'متاح لمشاريع جديدة';
$localized['hero']['h1a']['ar'] ??= 'أبني المواقع الإلكترونية — وأدير';
$localized['hero']['h1b']['ar'] ??= 'البنية التحتية';
$localized['hero']['h1c']['ar'] ??= 'التي تقف خلفها.';
$localized['hero']['lead']['ar'] ??= 'معظم مصممي المواقع يسلّمونك صفحة جميلة، ويرفعونها على استضافة مشتركة رخيصة، ثم يختفون. أنا أملك شركة الاستضافة. لذا فإن السرعة والتوافر والنسخ الاحتياطي والأمان مسؤوليتي — لا مسؤولية مورّد أحيلك إليه.';
$localized['hero']['cta1']['ar'] ??= 'احصل على مراجعة مجانية لموقعك من 3 نقاط';
$localized['hero']['cta2']['ar'] ??= 'عرض الباقات';
$localized['stats'][0]['ar'] ??= 'سنوات في إدارة شركة استضافة';
$localized['stats'][1]['ar'] ??= 'سنوات كمدير تقني (CTO) في شركة تصنيع';
$localized['stats'][2]['ar'] ??= 'اللغات: EN / TR / FA';
$localized['stats'][3]['ar'] ??= 'توثيق 9001 و27001';
$localized['problem']['kicker']['ar'] ??= 'المشكلة الحقيقية';
$localized['problem']['h2']['ar'] ??= 'نادرًا ما تفشل المواقع بسبب التصميم';
$localized['problem']['lead']['ar'] ??= 'إنها تفشل بسبب كل ما يقف خلف التصميم. أربع شكاوى أسمعها باستمرار:';
$localized['problem']['items'][0]['q']['ar'] ??= '"يستغرق التحميل ست ثوانٍ"';
$localized['problem']['items'][0]['a']['ar'] ??= 'يغادر الزوار قبل ظهور الصفحة. وعلى الهاتف يكون الأمر أسوأ.';
$localized['problem']['items'][1]['q']['ar'] ??= '"توقف الموقع أثناء حملتنا"';
$localized['problem']['items'][1]['a']['ar'] ??= 'دفعتَ ثمن الإعلانات. وصلت الزيارات. لكن الموقع لم يكن متاحًا.';
$localized['problem']['items'][2]['q']['ar'] ??= '"لا أحد يستطيع الوصول إلى من بناه"';
$localized['problem']['items'][2]['a']['ar'] ??= 'رحل المستقل. والآن لا أحد يعرف كيف يعمل.';
$localized['problem']['items'][3]['q']['ar'] ??= '"تعرضنا للاختراق ولم يكن هناك نسخ احتياطي"';
$localized['problem']['items'][3]['a']['ar'] ??= 'كان النسخ الاحتياطي مسؤولية شخص ما. وتبيّن أنه لم يكن مسؤولية أحد.';
$localized['services']['kicker']['ar'] ??= 'ما أقدمه';
$localized['services']['h2']['ar'] ??= 'شخص واحد. رقم واحد للاتصال.';
$localized['services']['lead']['ar'] ??= 'لا ثلاثة مورّدين يتبادلون اللوم عند حدوث عطل.';
$localized['services']['items'][0]['t']['ar'] ??= 'المواقع وتطبيقات الويب';
$localized['services']['items'][0]['d']['ar'] ??= 'مواقع الشركات، وحجوزات المواعيد وبوابات العملاء، والمنصات المخصصة. مبنية للسرعة والبحث.';
$localized['services']['items'][1]['t']['ar'] ??= 'السحابة والخوادم';
$localized['services']['items'][1]['d']['ar'] ??= 'سحابة خاصة، VPS، الترحيل، التحصين، النسخ الاحتياطي الآلي، مراقبة التوافر.';
$localized['services']['items'][2]['t']['ar'] ??= 'أنظمة الأعمال';
$localized['services']['items'][2]['d']['ar'] ??= 'ERP، تخطيط الإنتاج، الصيانة، لوحات المعلومات الإدارية، أتمتة العمليات عبر BPMN.';
$localized['services']['items'][3]['t']['ar'] ??= 'وسائل التواصل الاجتماعي';
$localized['services']['items'][3]['d']['ar'] ??= 'المحتوى وإدارة المجتمع والحملات المدفوعة — مرتبطة بالموقع، لا تطفو بمفردها.';
$localized['pricing']['kicker']['ar'] ??= 'الأسعار';
$localized['pricing']['h2']['ar'] ??= 'أسعار واضحة. بلا مفاجآت.';
$localized['pricing']['lead']['ar'] ??= 'تشمل كل باقة موقع سنة واحدة من الاستضافة المُدارة — لأنني أفضّل استضافته بشكل صحيح على أن أراه يتعطل في مكان آخر.';
$localized['pricing']['discount_badge']['ar'] ??= 'خصم 20%';
$localized['pricing']['discount_note']['ar'] ??= '**خصم الإطلاق** — للمشاريع المحجوزة قبل نهاية الربع.';
$localized['pricing']['plans'][0]['name']['ar'] ??= 'المبتدئة';
$localized['pricing']['plans'][0]['for']['ar'] ??= 'الأعمال الصغيرة، عيادة بموقع واحد';
$localized['pricing']['plans'][0]['features'][0]['ar'] ??= 'حتى 6 صفحات، بلغة واحدة';
$localized['pricing']['plans'][0]['features'][1]['ar'] ??= 'تصميم مخصص متجاوب';
$localized['pricing']['plans'][0]['features'][2]['ar'] ??= 'نموذج تواصل وتحسين أساسي لمحركات البحث';
$localized['pricing']['plans'][0]['features'][3]['ar'] ??= 'مؤشرات Core Web Vitals خضراء';
$localized['pricing']['plans'][0]['features'][4]['ar'] ??= 'استضافة مُدارة لمدة سنة واحدة';
$localized['pricing']['plans'][0]['time']['ar'] ??= '2–3 أسابيع · دعم لمدة 30 يومًا';
$localized['pricing']['plans'][0]['cta']['ar'] ??= 'استفسر';
$localized['pricing']['plans'][1]['name']['ar'] ??= 'الأعمال';
$localized['pricing']['plans'][1]['for']['ar'] ??= 'عيادة متعددة المواقع، شركة متوسطة الحجم';
$localized['pricing']['plans'][1]['features'][0]['ar'] ??= 'حتى 15 صفحة، 2–3 لغات';
$localized['pricing']['plans'][1]['features'][1]['ar'] ??= 'نظام حجز أو نماذج متقدمة';
$localized['pricing']['plans'][1]['features'][2]['ar'] ??= 'لوحة إدارة المحتوى';
$localized['pricing']['plans'][1]['features'][3]['ar'] ??= 'تحسين محركات البحث الكامل وبحث الكلمات المفتاحية';
$localized['pricing']['plans'][1]['features'][4]['ar'] ??= 'التحليلات وتتبع التحويلات';
$localized['pricing']['plans'][1]['features'][5]['ar'] ??= 'نسخ احتياطية يومية آلية';
$localized['pricing']['plans'][1]['time']['ar'] ??= '4–5 أسابيع · دعم لمدة 90 يومًا';
$localized['pricing']['plans'][1]['cta']['ar'] ??= 'استفسر';
$localized['pricing']['plans'][2]['name']['ar'] ??= 'مخصص';
$localized['pricing']['plans'][2]['for']['ar'] ??= 'البوابات والمنصات وأنظمة ERP والبنية التحتية';
$localized['pricing']['plans'][2]['features'][0]['ar'] ??= 'بوابات العملاء وتطبيقات الويب';
$localized['pricing']['plans'][2]['features'][1]['ar'] ??= 'تنفيذ ERP وProcessMaker';
$localized['pricing']['plans'][2]['features'][2]['ar'] ??= 'توثيق العمليات باستخدام BPMN';
$localized['pricing']['plans'][2]['features'][3]['ar'] ??= 'ترحيل الخوادم وتقويتها';
$localized['pricing']['plans'][2]['features'][4]['ar'] ??= 'خدمات مدير تقني بدوام جزئي';
$localized['pricing']['plans'][2]['time']['ar'] ??= 'سعر ثابت بعد مكالمة استكشاف';
$localized['pricing']['plans'][2]['cta']['ar'] ??= 'احجز مكالمة استكشاف';
$localized['pricing']['care']['text']['ar'] ??= '**رعاية مستمرة** بدءًا من {a}/شهريًا — الاستضافة، وSSL، والنسخ الاحتياطية اليومية، وتحديثات الأمان، ومراقبة وقت التشغيل. **إدارة وسائل التواصل الاجتماعي** بدءًا من {b}/شهريًا.';
$localized['background']['kicker']['ar'] ??= 'الخلفية';
$localized['background']['h2']['ar'] ??= 'لم أتعلم تقنية المعلومات في المصانع من الكتب';
$localized['background']['lead']['ar'] ??= 'لقد شغّلتها — على أرض المصنع، والإنتاج ينتظر.';
$localized['background']['items'][0]['d']['ar'] ??= 'المؤسس والرئيس التنفيذي، 15 عامًا. الاستضافة والخوادم والنطاقات والبنية التحتية المُدارة للشركات في إيران ودوليًا.';
$localized['background']['items'][1]['d']['ar'] ??= 'المدير التقني لشركة تصنيع منسوجات، 7 سنوات. توثيق كل عملية أعمال باستخدام BPMN وتنفيذها في ProcessMaker، بما يتوافق مع ISO 9001 و27001.';
$localized['background']['items'][2]['d']['ar'] ??= 'مدير البحث والتطوير، 3 سنوات. رسم خرائط العمليات وأنظمة ERP والتقارير الإدارية لشركة تصنيع معدات نقل ثقيل — بالإضافة إلى موقعها الإلكتروني.';
$localized['background']['quote']['ar'] ??= '"لقد أظهر كفاءة استثنائية في إدارة بنيتنا التحتية لتقنية المعلومات والأمن السيبراني وتطوير البرمجيات وعمليات DevOps… وكانت قيادته وقدراته على حل المشكلات وتفانيه في التميز عوامل محورية."';
$localized['background']['quote_by']['ar'] ??= 'علي رضا نوري — الرئيس التنفيذي، Oyaz Textile · توصية على LinkedIn';
$localized['process']['kicker']['ar'] ??= 'كيف تسير الأمور';
$localized['process']['h2']['ar'] ??= 'أربع خطوات، بلا غموض';
$localized['process']['items'][0]['t']['ar'] ??= 'مراجعة مجانية من 3 نقاط';
$localized['process']['items'][0]['d']['ar'] ??= 'أنظر فيما لديك وأرسل لك أول ثلاثة أشياء سأصلحها. اثنان منها يمكنك القيام بهما بنفسك. لا حاجة لمكالمة، ولا رسوم.';
$localized['process']['items'][1]['t']['ar'] ??= 'النطاق والسعر الثابت';
$localized['process']['items'][1]['d']['ar'] ??= '15 دقيقة لفهم ما تحتاجه فعلًا. ثم سعر ثابت — وليس نطاقًا يتسع لاحقًا.';
$localized['process']['items'][2]['t']['ar'] ??= 'البناء، وأنت تراقب';
$localized['process']['items'][2]['d']['ar'] ??= 'رابط بيئة اختبار من الأسبوع الأول. ترى التقدم أثناء حدوثه، لا كشفًا في النهاية.';
$localized['process']['items'][3]['t']['ar'] ??= 'الإطلاق — وأبقى معك';
$localized['process']['items'][3]['d']['ar'] ??= 'مستضاف على بنيتي التحتية، ومراقَب، وله نسخ احتياطية. لا أختفي بعد الإطلاق. هذا هو جوهر الأمر.';
$localized['faq']['kicker']['ar'] ??= 'الأسئلة الشائعة';
$localized['faq']['h2']['ar'] ??= 'إجابات مباشرة';
$localized['faq']['items'][0]['q']['ar'] ??= 'أين مقرك؟';
$localized['faq']['items'][0]['a']['ar'] ??= 'مقري في أورمية وأعمل بين أورمية وإسطنبول، عن بُعد مع عملاء في تركيا والخليج وأوروبا. سأكون دائمًا صريحًا معك بشأن مكان تنفيذ العمل وكيفية الفوترة قبل أن تلتزم بأي شيء.';
$localized['faq']['items'][1]['q']['ar'] ??= 'كيف تتم المدفوعات؟';
$localized['faq']['items'][1]['a']['ar'] ??= 'تحويل بنكي باليورو، أو USDT إن فضّلت. المشاريع حتى €3,000: 50% للبدء و50% عند التسليم. وما فوق ذلك: 40 / 30 / 30. تُدفع الخطط الشهرية مقدمًا.';
$localized['faq']['items'][2]['q']['ar'] ??= 'ماذا لو كان لدي موقع إلكتروني بالفعل؟';
$localized['faq']['items'][2]['a']['ar'] ??= 'إذن ابدأ بالمراجعة المجانية — غالبًا ما تكون الإجابة "إصلاح ثلاثة أشياء" وليس "إعادة بناء كل شيء". سأخبرك إن لم تكن إعادة البناء تستحق العناء. أفضّل خسارة مشروع على أن أبيعك مشروعًا لا تحتاجه.';
$localized['faq']['items'][3]['q']['ar'] ??= 'بأي لغات تعمل؟';
$localized['faq']['items'][3]['a']['ar'] ??= 'الإنجليزية والتركية والفارسية — في المحادثة والمواقع الإلكترونية نفسها، بما في ذلك دعم كامل للكتابة من اليمين إلى اليسار.';
$localized['faq']['items'][4]['q']['ar'] ??= 'هل تعمل مع المصانع، أم مع المواقع الإلكترونية فقط؟';
$localized['faq']['items'][4]['a']['ar'] ??= 'كلاهما. المواقع الإلكترونية هي نقطة البداية الأكثر شيوعًا، لكن توثيق العمليات وأنظمة ERP ولوحات المعلومات والبنية التحتية هي المجال الذي قضيت فيه معظم العقد الماضي.';
$localized['cta']['h2']['ar'] ??= 'ابدأ بالمراجعة المجانية';
$localized['cta']['lead']['ar'] ??= 'أرسل لي عنوان موقعك الإلكتروني. سأرد خلال 24 ساعة بأول ثلاثة أشياء سأصلحها — بلا مكالمة، وبلا رسوم، وبلا سلسلة متابعة.';
$localized['cta']['btn']['ar'] ??= 'أرسل لي موقعك عبر البريد الإلكتروني';
$localized['city']['az'] ??= 'Urmiya';
$localized['meta']['title']['az'] ??= 'Veb Dizayn və İdarə Olunan İnfrastruktur — Ehsan Ebrahimi';
$localized['meta']['desc']['az'] ??= 'Veb saytlar, idarə olunan bulud və biznes proseslərinin dizaynı (BPMN, ERP) — arxalarında dayanan hostinq şirkətini də idarə edən bir şəxsdən.';
$localized['hero']['badge']['az'] ??= 'Yeni layihələr üçün əlçatandır';
$localized['hero']['h1a']['az'] ??= 'Mən veb saytlar qururam — və onların arxasındakı';
$localized['hero']['h1b']['az'] ??= 'infrastrukturu';
$localized['hero']['h1c']['az'] ??= 'idarə edirəm.';
$localized['hero']['lead']['az'] ??= 'Əksər veb dizaynerlər sizə gözəl bir səhifə verir, onu ucuz paylaşılan hostinqə atır və yox olur. Hostinq şirkəti mənimdir. Yəni sürət, işləmə müddəti, ehtiyat nüsxələr və təhlükəsizlik mənim problemimdir — sizin yönləndirdiyiniz təchizatçının deyil.';
$localized['hero']['cta1']['az'] ??= 'Pulsuz 3 bəndlik sayt yoxlaması alın';
$localized['hero']['cta2']['az'] ??= 'Paketlərə baxın';
$localized['stats'][0]['az'] ??= 'il hostinq şirkəti idarə edirəm';
$localized['stats'][1]['az'] ??= 'il istehsalçı şirkətdə CTO kimi';
$localized['stats'][2]['az'] ??= 'dillər: EN / TR / FA';
$localized['stats'][3]['az'] ??= '9001 və 27001 sənədləşməsi';
$localized['problem']['kicker']['az'] ??= 'Əsl problem';
$localized['problem']['h2']['az'] ??= 'Veb saytlar nadir hallarda dizayn üzündən sıradan çıxır';
$localized['problem']['lead']['az'] ??= 'Onlar dizaynın arxasındakı hər şey üzündən sıradan çıxır. Daim eşitdiyim dörd şikayət:';
$localized['problem']['items'][0]['q']['az'] ??= '"Yüklənməsi altı saniyə çəkir"';
$localized['problem']['items'][0]['a']['az'] ??= 'Ziyarətçilər səhifə görünməmişdən əvvəl gedir. Mobil cihazlarda daha pisdir.';
$localized['problem']['items'][1]['q']['az'] ??= '"Kampaniyamız zamanı sayt söndü"';
$localized['problem']['items'][1]['a']['az'] ??= 'Reklamlara pul ödədiniz. Trafik gəldi. Sayt gəlmədi.';
$localized['problem']['items'][2]['q']['az'] ??= '"Onu quran şəxsə çatmaq mümkün deyil"';
$localized['problem']['items'][2]['a']['az'] ??= 'Frilanser işini tərk etdi. İndi heç kim onun necə işlədiyini bilmir.';
$localized['problem']['items'][3]['q']['az'] ??= '"Hakerlərə məruz qaldıq və ehtiyat nüsxə yox idi"';
$localized['problem']['items'][3]['a']['az'] ??= 'Ehtiyat nüsxələr kiminsə işi idi. Məlum oldu ki, heç kimin işi deyilmiş.';
$localized['services']['kicker']['az'] ??= 'Nə edirəm';
$localized['services']['h2']['az'] ??= 'Bir şəxs. Zəng etmək üçün bir nömrə.';
$localized['services']['lead']['az'] ??= 'Nəsə pozulanda bir-birini günahlandıran üç təchizatçı yoxdur.';
$localized['services']['items'][0]['t']['az'] ??= 'Veb saytlar və veb tətbiqlər';
$localized['services']['items'][0]['d']['az'] ??= 'Korporativ saytlar, rezervasiya və müştəri portalları, fərdi platformalar. Sürət və axtarış üçün qurulub.';
$localized['services']['items'][1]['t']['az'] ??= 'Bulud və serverlər';
$localized['services']['items'][1]['d']['az'] ??= 'Şəxsi bulud, VPS, miqrasiya, təhlükəsizliyin gücləndirilməsi, avtomatik ehtiyat nüsxə, işləmə müddətinin monitorinqi.';
$localized['services']['items'][2]['t']['az'] ??= 'Biznes sistemləri';
$localized['services']['items'][2]['d']['az'] ??= 'ERP, istehsal planlaması, texniki xidmət, idarəetmə panelləri, BPMN proses avtomatlaşdırması.';
$localized['services']['items'][3]['t']['az'] ??= 'Sosial media';
$localized['services']['items'][3]['d']['az'] ??= 'Məzmun, icma idarəetməsi və ödənişli kampaniyalar — sayta bağlı, ayrıca üzmür.';
$localized['pricing']['kicker']['az'] ??= 'Qiymətlər';
$localized['pricing']['h2']['az'] ??= 'Aydın qiymətlər. Sürpriz yoxdur.';
$localized['pricing']['lead']['az'] ??= 'Hər veb sayt paketinə bir illik idarə olunan hostinq daxildir — çünki onu başqa yerdə pozulmağını izləməkdənsə, düzgün hostinq etməyi üstün tuturam.';
$localized['pricing']['discount_badge']['az'] ??= '20% endirim';
$localized['pricing']['discount_note']['az'] ??= '**Başlanğıc endirimi** — rübün sonuna qədər sifariş edilən layihələr üçün.';
$localized['pricing']['plans'][0]['name']['az'] ??= 'Başlanğıc';
$localized['pricing']['plans'][0]['for']['az'] ??= 'Kiçik biznes, tək məkanlı klinika';
$localized['pricing']['plans'][0]['features'][0]['az'] ??= '6 səhifəyə qədər, bir dil';
$localized['pricing']['plans'][0]['features'][1]['az'] ??= 'Fərdi adaptiv dizayn';
$localized['pricing']['plans'][0]['features'][2]['az'] ??= 'Əlaqə forması və əsas SEO';
$localized['pricing']['plans'][0]['features'][3]['az'] ??= 'Yaşıl Core Web Vitals';
$localized['pricing']['plans'][0]['features'][4]['az'] ??= '1 il idarə olunan hostinq';
$localized['pricing']['plans'][0]['time']['az'] ??= '2–3 həftə · 30 gün dəstək';
$localized['pricing']['plans'][0]['cta']['az'] ??= 'Sorğu göndər';
$localized['pricing']['plans'][1]['name']['az'] ??= 'Biznes';
$localized['pricing']['plans'][1]['for']['az'] ??= 'Çoxməkanlı klinika, orta ölçülü şirkət';
$localized['pricing']['plans'][1]['features'][0]['az'] ??= '15 səhifəyə qədər, 2–3 dil';
$localized['pricing']['plans'][1]['features'][1]['az'] ??= 'Rezervasiya sistemi və ya qabaqcıl formalar';
$localized['pricing']['plans'][1]['features'][2]['az'] ??= 'Məzmun idarəetmə paneli';
$localized['pricing']['plans'][1]['features'][3]['az'] ??= 'Tam SEO və açar söz araşdırması';
$localized['pricing']['plans'][1]['features'][4]['az'] ??= 'Analitika və konversiya izləmə';
$localized['pricing']['plans'][1]['features'][5]['az'] ??= 'Gündəlik avtomatik ehtiyat nüsxələr';
$localized['pricing']['plans'][1]['time']['az'] ??= '4–5 həftə · 90 gün dəstək';
$localized['pricing']['plans'][1]['cta']['az'] ??= 'Sorğu göndər';
$localized['pricing']['plans'][2]['name']['az'] ??= 'Fərdi';
$localized['pricing']['plans'][2]['for']['az'] ??= 'Portallar, platformalar, ERP, infrastruktur';
$localized['pricing']['plans'][2]['features'][0]['az'] ??= 'Müştəri portalları və veb tətbiqlər';
$localized['pricing']['plans'][2]['features'][1]['az'] ??= 'ERP və ProcessMaker tətbiqi';
$localized['pricing']['plans'][2]['features'][2]['az'] ??= 'BPMN proses sənədləşməsi';
$localized['pricing']['plans'][2]['features'][3]['az'] ??= 'Server miqrasiyası və təhlükəsizlik sərtləşdirməsi';
$localized['pricing']['plans'][2]['features'][4]['az'] ??= 'Hissəvi CTO xidmətləri';
$localized['pricing']['plans'][2]['time']['az'] ??= 'Kəşf zəngindən sonra sabit qiymət';
$localized['pricing']['plans'][2]['cta']['az'] ??= 'Kəşf zəngi təyin et';
$localized['pricing']['care']['text']['az'] ??= '**Davamlı qayğı** ayda {a}-dan — hostinq, SSL, gündəlik ehtiyat nüsxələr, təhlükəsizlik yeniləmələri və işləmə müddəti monitorinqi. **Sosial media idarəetməsi** ayda {b}-dan.';
$localized['background']['kicker']['az'] ??= 'Təcrübə';
$localized['background']['h2']['az'] ??= 'Zavod İT-ni kitabdan öyrənməmişəm';
$localized['background']['lead']['az'] ??= 'Mən onu işləmişəm — sexdə, istehsal gözləyərkən.';
$localized['background']['items'][0]['d']['az'] ??= 'Təsisçi və CEO, 15 il. İranda və beynəlxalq səviyyədə bizneslər üçün hostinq, serverlər, domenlər və idarə olunan infrastruktur.';
$localized['background']['items'][1]['d']['az'] ??= 'Toxuculuq istehsalçısının CTO-su, 7 il. Hər biznes prosesi BPMN-də sənədləşdirilib və ProcessMaker-də tətbiq edilib, ISO 9001 və 27001-ə uyğun.';
$localized['background']['items'][2]['d']['az'] ??= 'R&D meneceri, 3 il. Ağır nəqliyyat avadanlığı istehsalçısı üçün proses xəritələşdirməsi, ERP və idarəetmə hesabatlılığı — üstəlik onların veb saytı.';
$localized['background']['quote']['az'] ??= '"O, İT infrastrukturumuzun idarə edilməsində, kibertəhlükəsizlikdə, proqram təminatı hazırlanmasında və DevOps əməliyyatlarında müstəsna bacarıq nümayiş etdirdi… Onun liderliyi, problem həll etmə qabiliyyəti və mükəmməlliyə bağlılığı həlledici rol oynadı."';
$localized['background']['quote_by']['az'] ??= 'Əlirza Nuri — CEO, Oyaz Textile · LinkedIn tövsiyəsi';
$localized['process']['kicker']['az'] ??= 'Necə işləyir';
$localized['process']['h2']['az'] ??= 'Dörd addım, sirr yoxdur';
$localized['process']['items'][0]['t']['az'] ??= 'Pulsuz 3 maddəlik baxış';
$localized['process']['items'][0]['d']['az'] ??= 'Əlinizdə olana baxıram və ilk düzəldəcəyim üç şeyi göndərirəm. Onlardan ikisini özünüz edə bilərsiniz. Zəng lazım deyil, ödəniş yoxdur.';
$localized['process']['items'][1]['t']['az'] ??= 'Həcm və sabit qiymət';
$localized['process']['items'][1]['d']['az'] ??= 'Həqiqətən nəyə ehtiyacınız olduğunu anlamaq üçün 15 dəqiqə. Sonra sabit qiymət — sonradan böyüyən aralıq deyil.';
$localized['process']['items'][2]['t']['az'] ??= 'Qurma, siz izləyərkən';
$localized['process']['items'][2]['d']['az'] ??= 'Birinci həftədən staging linki. Tərəqqini baş verən kimi görürsünüz, sonda açılış deyil.';
$localized['process']['items'][3]['t']['az'] ??= 'İşə salma — və mən qalıram';
$localized['process']['items'][3]['d']['az'] ??= 'Mənim infrastrukturumda yerləşdirilir, monitorinq edilir, ehtiyat nüsxəsi alınır. İşə salındıqdan sonra yox olmuram. Bütün məsələ bundadır.';
$localized['faq']['kicker']['az'] ??= 'Tez-tez verilən suallar';
$localized['faq']['h2']['az'] ??= 'Aydın cavablar';
$localized['faq']['items'][0]['q']['az'] ??= 'Harada yerləşirsiniz?';
$localized['faq']['items'][0]['a']['az'] ??= 'Urmiyada yerləşirəm və Urmiya ilə İstanbul arasında işləyirəm, Türkiyə, Körfəz və Avropa üzrə müştərilərlə uzaqdan. İşin harada görüldüyü və fakturalaşmanın necə işlədiyi barədə hər hansı öhdəlik götürməzdən əvvəl sizə həmişə açıq danışacağam.';
$localized['faq']['items'][1]['q']['az'] ??= 'Ödənişlər necə işləyir?';
$localized['faq']['items'][1]['a']['az'] ??= 'EUR ilə bank köçürməsi və ya istəsəniz USDT. €3,000-a qədər layihələr: başlamaq üçün 50%, təhvil verildikdə 50%. Bundan yuxarı: 40 / 30 / 30. Aylıq planlar əvvəlcədən ödənilir.';
$localized['faq']['items'][2]['q']['az'] ??= 'Artıq veb saytım varsa nə olar?';
$localized['faq']['items'][2]['a']['az'] ??= 'Onda pulsuz baxışla başlayın — çox vaxt cavab "üç şeyi düzəlt" olur, "hər şeyi yenidən qur" deyil. Yenidənqurmanın dəyərli olmadığını sizə deyəcəyəm. Ehtiyacınız olmayan bir şeyi satmaqdansa, layihəni itirməyi üstün tuturam.';
$localized['faq']['items'][3]['q']['az'] ??= 'Hansı dillərdə işləyirsiniz?';
$localized['faq']['items'][3]['a']['az'] ??= 'İngilis, türk və fars dilləri — həm söhbət, həm də veb saytların özləri üçün, tam sağdan sola dəstək daxil olmaqla.';
$localized['faq']['items'][4]['q']['az'] ??= 'Zavodlarla işləyirsiniz, yoxsa yalnız veb saytlarla?';
$localized['faq']['items'][4]['a']['az'] ??= 'Hər ikisi. Veb saytlar ən çox rast gəlinən başlanğıc nöqtəsidir, amma proses sənədləşməsi, ERP, idarə panelləri və infrastruktur son onilliyin çox hissəsini keçirdiyim sahələrdir.';
$localized['cta']['h2']['az'] ??= 'Pulsuz baxışla başlayın';
$localized['cta']['lead']['az'] ??= 'Mənə veb sayt ünvanınızı göndərin. 24 saat ərzində ilk düzəldəcəyim üç şeylə cavab verəcəyəm — zəng yox, ödəniş yox, təkrar izləmə seriyası yox.';
$localized['cta']['btn']['az'] ??= 'Saytınızı mənə e-poçtla göndərin';
$localized['city']['ru'] ??= 'Урмия';
$localized['meta']['title']['ru'] ??= 'Веб-дизайн и управляемая инфраструктура — Эхсан Эбрахими';
$localized['meta']['desc']['ru'] ??= 'Сайты, управляемое облако и проектирование бизнес-процессов (BPMN, ERP) от одного человека, который также управляет хостинговой компанией за ними.';
$localized['hero']['badge']['ru'] ??= 'Доступен для новых проектов';
$localized['hero']['h1a']['ru'] ??= 'Я создаю сайты — и управляю';
$localized['hero']['h1b']['ru'] ??= 'инфраструктурой';
$localized['hero']['h1c']['ru'] ??= 'за ними.';
$localized['hero']['lead']['ru'] ??= 'Большинство веб-дизайнеров отдают вам красивую страницу, закидывают её на дешёвый общий хостинг и исчезают. Я владею хостинговой компанией. Поэтому скорость, аптайм, резервные копии и безопасность — моя проблема, а не подрядчика, которому я вас передаю.';
$localized['hero']['cta1']['ru'] ??= 'Получить бесплатный разбор сайта по 3 пунктам';
$localized['hero']['cta2']['ru'] ??= 'Посмотреть пакеты';
$localized['stats'][0]['ru'] ??= 'лет управляю хостинговой компанией';
$localized['stats'][1]['ru'] ??= 'лет в должности CTO производителя';
$localized['stats'][2]['ru'] ??= 'языки: EN / TR / FA';
$localized['stats'][3]['ru'] ??= 'документация 9001 и 27001';
$localized['problem']['kicker']['ru'] ??= 'Настоящая проблема';
$localized['problem']['h2']['ru'] ??= 'Сайты редко падают из-за дизайна';
$localized['problem']['lead']['ru'] ??= 'Они падают из-за всего, что стоит за дизайном. Четыре жалобы, которые я слышу постоянно:';
$localized['problem']['items'][0]['q']['ru'] ??= '«Загружается шесть секунд»';
$localized['problem']['items'][0]['a']['ru'] ??= 'Посетители уходят до появления страницы. На мобильных ещё хуже.';
$localized['problem']['items'][1]['q']['ru'] ??= '«Сайт упал во время нашей кампании»';
$localized['problem']['items'][1]['a']['ru'] ??= 'Вы заплатили за рекламу. Трафик пришёл. Сайта не было.';
$localized['problem']['items'][2]['q']['ru'] ??= '«Никто не может связаться с тем, кто это сделал»';
$localized['problem']['items'][2]['a']['ru'] ??= 'Фрилансер ушёл. Теперь никто не знает, как это работает.';
$localized['problem']['items'][3]['q']['ru'] ??= '«Нас взломали, а резервной копии не было»';
$localized['problem']['items'][3]['a']['ru'] ??= 'Резервные копии были чьей-то задачей. Оказалось — ничьей.';
$localized['services']['kicker']['ru'] ??= 'Что я делаю';
$localized['services']['h2']['ru'] ??= 'Один человек. Один номер для звонка.';
$localized['services']['lead']['ru'] ??= 'Никаких трёх подрядчиков, которые перекладывают вину друг на друга, когда что-то ломается.';
$localized['services']['items'][0]['t']['ru'] ??= 'Сайты и веб-приложения';
$localized['services']['items'][0]['d']['ru'] ??= 'Корпоративные сайты, бронирование и клиентские порталы, кастомные платформы. Сделано для скорости и поиска.';
$localized['services']['items'][1]['t']['ru'] ??= 'Облако и серверы';
$localized['services']['items'][1]['d']['ru'] ??= 'Частное облако, VPS, миграция, усиление защиты, автоматическое резервное копирование, мониторинг аптайма.';
$localized['services']['items'][2]['t']['ru'] ??= 'Бизнес-системы';
$localized['services']['items'][2]['d']['ru'] ??= 'ERP, планирование производства, обслуживание, управленческие дашборды, автоматизация процессов BPMN.';
$localized['services']['items'][3]['t']['ru'] ??= 'Социальные сети';
$localized['services']['items'][3]['d']['ru'] ??= 'Контент, управление сообществом и платные кампании — привязанные к сайту, а не существующие сами по себе.';
$localized['pricing']['kicker']['ru'] ??= 'Цены';
$localized['pricing']['h2']['ru'] ??= 'Прозрачные цены. Без сюрпризов.';
$localized['pricing']['lead']['ru'] ??= 'В каждый пакет сайта входит один год управляемого хостинга — потому что я предпочту хостить его как следует, чем смотреть, как он ломается где-то ещё.';
$localized['pricing']['discount_badge']['ru'] ??= 'скидка 20%';
$localized['pricing']['discount_note']['ru'] ??= '**Скидка на запуск** — для проектов, забронированных до конца квартала.';
$localized['pricing']['plans'][0]['name']['ru'] ??= 'Старт';
$localized['pricing']['plans'][0]['for']['ru'] ??= 'Малый бизнес, клиника с одной локацией';
$localized['pricing']['plans'][0]['features'][0]['ru'] ??= 'До 6 страниц, один язык';
$localized['pricing']['plans'][0]['features'][1]['ru'] ??= 'Кастомный адаптивный дизайн';
$localized['pricing']['plans'][0]['features'][2]['ru'] ??= 'Контактная форма и базовое SEO';
$localized['pricing']['plans'][0]['features'][3]['ru'] ??= 'Зелёные Core Web Vitals';
$localized['pricing']['plans'][0]['features'][4]['ru'] ??= '1 год управляемого хостинга';
$localized['pricing']['plans'][0]['time']['ru'] ??= '2–3 недели · 30 дней поддержки';
$localized['pricing']['plans'][0]['cta']['ru'] ??= 'Запросить';
$localized['pricing']['plans'][1]['name']['ru'] ??= 'Бизнес';
$localized['pricing']['plans'][1]['for']['ru'] ??= 'Клиника с несколькими локациями, средняя компания';
$localized['pricing']['plans'][1]['features'][0]['ru'] ??= 'До 15 страниц, 2–3 языка';
$localized['pricing']['plans'][1]['features'][1]['ru'] ??= 'Система бронирования или расширенные формы';
$localized['pricing']['plans'][1]['features'][2]['ru'] ??= 'Панель управления контентом';
$localized['pricing']['plans'][1]['features'][3]['ru'] ??= 'Полная SEO-оптимизация и исследование ключевых слов';
$localized['pricing']['plans'][1]['features'][4]['ru'] ??= 'Аналитика и отслеживание конверсий';
$localized['pricing']['plans'][1]['features'][5]['ru'] ??= 'Ежедневное автоматическое резервное копирование';
$localized['pricing']['plans'][1]['time']['ru'] ??= '4–5 недель · поддержка 90 дней';
$localized['pricing']['plans'][1]['cta']['ru'] ??= 'Запросить';
$localized['pricing']['plans'][2]['name']['ru'] ??= 'Индивидуально';
$localized['pricing']['plans'][2]['for']['ru'] ??= 'Порталы, платформы, ERP, инфраструктура';
$localized['pricing']['plans'][2]['features'][0]['ru'] ??= 'Клиентские порталы и веб-приложения';
$localized['pricing']['plans'][2]['features'][1]['ru'] ??= 'Внедрение ERP и ProcessMaker';
$localized['pricing']['plans'][2]['features'][2]['ru'] ??= 'Документирование процессов в BPMN';
$localized['pricing']['plans'][2]['features'][3]['ru'] ??= 'Миграция серверов и усиление безопасности';
$localized['pricing']['plans'][2]['features'][4]['ru'] ??= 'Услуги внешнего CTO';
$localized['pricing']['plans'][2]['time']['ru'] ??= 'Фиксированная цена после ознакомительного звонка';
$localized['pricing']['plans'][2]['cta']['ru'] ??= 'Записаться на ознакомительный звонок';
$localized['pricing']['care']['text']['ru'] ??= '**Постоянная поддержка** от {a}/месяц — хостинг, SSL, ежедневное резервное копирование, обновления безопасности и мониторинг доступности. **Управление соцсетями** от {b}/месяц.';
$localized['background']['kicker']['ru'] ??= 'Опыт';
$localized['background']['h2']['ru'] ??= 'Я не изучал заводскую ИТ-инфраструктуру по книгам';
$localized['background']['lead']['ru'] ??= 'Я управлял ею — прямо в цеху, когда производство ждало.';
$localized['background']['items'][0]['d']['ru'] ??= 'Основатель и CEO, 15 лет. Хостинг, серверы, домены и управляемая инфраструктура для бизнеса в Иране и за рубежом.';
$localized['background']['items'][1]['d']['ru'] ??= 'CTO текстильного производителя, 7 лет. Все бизнес-процессы задокументированы в BPMN и внедрены в ProcessMaker в соответствии с ISO 9001 и 27001.';
$localized['background']['items'][2]['d']['ru'] ??= 'Менеджер R&D, 3 года. Картирование процессов, ERP и управленческая отчётность для производителя тяжёлой транспортной техники — плюс их сайт.';
$localized['background']['quote']['ru'] ??= '"Он продемонстрировал исключительный профессионализм в управлении нашей ИТ-инфраструктурой, кибербезопасностью, разработкой ПО и DevOps… Его лидерство, навыки решения проблем и преданность делу сыграли ключевую роль."';
$localized['background']['quote_by']['ru'] ??= 'Алиреза Нури — CEO, Oyaz Textile · рекомендация в LinkedIn';
$localized['process']['kicker']['ru'] ??= 'Как это работает';
$localized['process']['h2']['ru'] ??= 'Четыре шага, никакой загадки';
$localized['process']['items'][0]['t']['ru'] ??= 'Бесплатная проверка по 3 пунктам';
$localized['process']['items'][0]['d']['ru'] ??= 'Я смотрю, что у вас есть, и присылаю три вещи, которые исправил бы в первую очередь. Две из них вы можете сделать сами. Звонок не нужен, платить не нужно.';
$localized['process']['items'][1]['t']['ru'] ??= 'Объём работ и фиксированная цена';
$localized['process']['items'][1]['d']['ru'] ??= '15 минут, чтобы понять, что вам действительно нужно. Затем фиксированная цена — а не диапазон, который потом растёт.';
$localized['process']['items'][2]['t']['ru'] ??= 'Разработка, пока вы наблюдаете';
$localized['process']['items'][2]['d']['ru'] ??= 'Ссылка на тестовую версию с первой недели. Вы видите прогресс по ходу работы, а не сюрприз в конце.';
$localized['process']['items'][3]['t']['ru'] ??= 'Запуск — и я остаюсь';
$localized['process']['items'][3]['d']['ru'] ??= 'Размещено на моей инфраструктуре, под мониторингом, с резервным копированием. Я не исчезаю после запуска. В этом весь смысл.';
$localized['faq']['kicker']['ru'] ??= 'Частые вопросы';
$localized['faq']['h2']['ru'] ??= 'Прямые ответы';
$localized['faq']['items'][0]['q']['ru'] ??= 'Где вы находитесь?';
$localized['faq']['items'][0]['a']['ru'] ??= 'Я нахожусь в Урмии и работаю между Урмией и Стамбулом, удалённо с клиентами по всей Турции, в странах Персидского залива и Европе. Я всегда честно скажу, где выполняется работа и как устроены счета, прежде чем вы на что-либо согласитесь.';
$localized['faq']['items'][1]['q']['ru'] ??= 'Как происходит оплата?';
$localized['faq']['items'][1]['a']['ru'] ??= 'Банковский перевод в EUR или USDT, если вам удобнее. Проекты до €3,000: 50% в начале, 50% при сдаче. Свыше этой суммы: 40 / 30 / 30. Ежемесячные планы оплачиваются авансом.';
$localized['faq']['items'][2]['q']['ru'] ??= 'А если у меня уже есть сайт?';
$localized['faq']['items'][2]['a']['ru'] ??= 'Тогда начните с бесплатного разбора — часто ответ звучит как «исправить три вещи», а не «переделать всё». Я скажу вам, если переделка не стоит затрат. Я лучше потеряю проект, чем продам вам тот, который вам не нужен.';
$localized['faq']['items'][3]['q']['ru'] ??= 'На каких языках вы работаете?';
$localized['faq']['items'][3]['a']['ru'] ??= 'Английский, турецкий и персидский — как для общения, так и для самих сайтов, включая полную поддержку письма справа налево.';
$localized['faq']['items'][4]['q']['ru'] ??= 'Вы работаете с заводами или только с сайтами?';
$localized['faq']['items'][4]['a']['ru'] ??= 'И с тем, и с другим. Сайты — самая частая отправная точка, но документирование процессов, ERP, дашборды и инфраструктура — то, на что я потратил большую часть последнего десятилетия.';
$localized['cta']['h2']['ru'] ??= 'Начните с бесплатного разбора';
$localized['cta']['lead']['ru'] ??= 'Пришлите мне адрес вашего сайта. Я отвечу в течение 24 часов и назову три вещи, которые исправил бы в первую очередь — без звонка, без оплаты, без цепочки писем.';
$localized['cta']['btn']['ru'] ??= 'Отправьте мне свой сайт по электронной почте';
return $localized;
