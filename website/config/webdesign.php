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

return [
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
        'kicker' => ['fa' => 'قیمت‌ها', 'en' => 'Pricing', 'tr' => 'Fiyatlar', 'ru' => 'Цены', 'az' => 'Qiymətlər', 'fr' => 'Tarifs', 'ar' => 'الأسعار'],
        'h2' => ['fa' => 'قیمت روشن. بدون غافلگیری.', 'en' => 'Clear prices. No surprises.', 'tr' => 'Net fiyatlar. Sürpriz yok.', 'ru' => 'Прозрачные цены. Без сюрпризов.', 'az' => 'Aydın qiymətlər. Sürpriz yoxdur.', 'fr' => 'Des tarifs clairs. Sans surprise.', 'ar' => 'أسعار واضحة، بلا مفاجآت.'],
        'lead' => [
            'fa' => 'هر پکیجِ سایت **یک سال میزبانی مدیریت‌شده** دارد — چون ترجیح می‌دهم خودم درست میزبانی‌اش کنم تا اینکه جای دیگری خراب شدنش را تماشا کنم.',
            'en' => "Every website package includes one year of managed hosting — because I'd rather host it properly than watch it break somewhere else.",
            'tr' => 'Her web sitesi paketi bir yıl yönetilen hosting içerir — başka yerde bozulmasını izlemektense düzgün barındırmayı tercih ederim.',
            'ru' => 'Каждый пакет разработки сайта включает один год управляемого хостинга — потому что я предпочитаю правильно разместить сайт сам, а не наблюдать за тем, как он ломается где-то ещё.',
            'az' => 'Hər veb-sayt paketi bir illik idarə olunan hostinqi əhatə edir — çünki saytın başqa yerdə sıradan çıxmasını izləməkdənsə, onu özüm düzgün hostinqdə saxlamağa üstünlük verirəm.',
            'fr' => 'Chaque forfait de site web comprend un an d’hébergement infogéré — car je préfère l’héberger correctement moi-même plutôt que de le voir tomber en panne ailleurs.',
            'ar' => 'تتضمن كل باقة موقع سنة واحدة من الاستضافة المُدارة — لأنني أفضّل استضافته بنفسي بالشكل الصحيح على مشاهدة تعطّله في مكان آخر.',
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
        'discount_badge' => ['fa' => '٪۲۰ تخفیف', 'en' => '20% off', 'tr' => '%20 indirim', 'ru' => 'Скидка 20%', 'az' => '20% endirim', 'fr' => '20 % de réduction', 'ar' => 'خصم 20%'],
        'discount_note' => [
            'fa' => 'تخفیفِ **راه‌اندازی** — برای پروژه‌هایی که تا پایانِ فصل ثبت شوند.',
            'en' => '**Launch discount** — for projects booked before the end of the quarter.',
            'tr' => '**Lansman indirimi** — çeyrek sonuna kadar rezerve edilen projeler için.',
            'ru' => '**Стартовая скидка** — для проектов, забронированных до конца квартала.',
            'az' => '**Başlanğıc endirimi** — rübün sonunadək sifariş edilən layihələr üçün.',
            'fr' => '**Remise de lancement** — pour les projets réservés avant la fin du trimestre.',
            'ar' => '**خصم الإطلاق** — للمشاريع المحجوزة قبل نهاية الربع.',
        ],
        'plans' => [
            [
                'name' => ['fa' => 'شروع', 'en' => 'Starter', 'tr' => 'Başlangıç', 'ru' => 'Стартовый', 'az' => 'Başlanğıc', 'fr' => 'Essentiel', 'ar' => 'البداية'],
                'price' => ['irt' => 48_000_000, 'eur' => 1400], 'popular' => false,
                'for' => ['fa' => 'کسب‌وکار کوچک، مطب یا کلینیک تک‌شعبه', 'en' => 'Small business, single-location clinic', 'tr' => 'Küçük işletme, tek şubeli klinik', 'ru' => 'Малый бизнес или клиника с одним филиалом', 'az' => 'Kiçik biznes və ya bir filiallı klinika', 'fr' => 'Petite entreprise ou clinique sur un seul site', 'ar' => 'شركة صغيرة أو عيادة بفرع واحد'],
                'features' => [
                    ['fa' => 'تا ۶ صفحه، یک زبان', 'en' => 'Up to 6 pages, one language', 'tr' => '6 sayfaya kadar, tek dil', 'ru' => 'До 6 страниц, один язык', 'az' => '6 səhifəyədək, bir dil', 'fr' => 'Jusqu’à 6 pages, une langue', 'ar' => 'حتى 6 صفحات، بلغة واحدة'],
                    ['fa' => 'طراحی اختصاصی و واکنش‌گرا', 'en' => 'Custom responsive design', 'tr' => 'Özel duyarlı tasarım', 'ru' => 'Индивидуальный адаптивный дизайн', 'az' => 'Fərdi və adaptiv dizayn', 'fr' => 'Design sur mesure et adaptatif', 'ar' => 'تصميم مخصص ومتجاوب'],
                    ['fa' => 'فرم تماس و سئوی پایه', 'en' => 'Contact form & basic SEO', 'tr' => 'İletişim formu ve temel SEO', 'ru' => 'Контактная форма и базовое SEO', 'az' => 'Əlaqə forması və əsas SEO', 'fr' => 'Formulaire de contact et SEO de base', 'ar' => 'نموذج تواصل وتحسين أساسي لمحركات البحث'],
                    ['fa' => 'Core Web Vitals سبز', 'en' => 'Green Core Web Vitals', 'tr' => 'Yeşil Core Web Vitals', 'ru' => 'Зелёные показатели Core Web Vitals', 'az' => 'Yaşıl Core Web Vitals göstəriciləri', 'fr' => 'Core Web Vitals au vert', 'ar' => 'مؤشرات Core Web Vitals خضراء'],
                    ['fa' => 'یک سال میزبانی مدیریت‌شده', 'en' => '1 year managed hosting', 'tr' => '1 yıl yönetilen hosting', 'ru' => 'Один год управляемого хостинга', 'az' => 'Bir il idarə olunan hostinq', 'fr' => 'Un an d’hébergement infogéré', 'ar' => 'سنة واحدة من الاستضافة المُدارة'],
                ],
                'time' => ['fa' => '۲ تا ۳ هفته · ۳۰ روز پشتیبانی', 'en' => '2–3 weeks · 30 days support', 'tr' => '2–3 hafta · 30 gün destek', 'ru' => '2–3 недели · 30 дней поддержки', 'az' => '2–3 həftə · 30 gün dəstək', 'fr' => '2 à 3 semaines · 30 jours d’assistance', 'ar' => '2–3 أسابيع · 30 يومًا من الدعم'],
                'cta' => ['fa' => 'درخواست', 'en' => 'Enquire', 'tr' => 'Talep et', 'ru' => 'Оставить заявку', 'az' => 'Sorğu göndərin', 'fr' => 'Demander un devis', 'ar' => 'أرسل طلبًا'],
            ],
            [
                'name' => ['fa' => 'کسب‌وکار', 'en' => 'Business', 'tr' => 'İşletme', 'ru' => 'Бизнес', 'az' => 'Biznes', 'fr' => 'Entreprise', 'ar' => 'الأعمال'],
                'price' => ['irt' => 105_000_000, 'eur' => 2900], 'popular' => true,
                'for' => ['fa' => 'کلینیک چندشعبه، شرکت متوسط', 'en' => 'Multi-location clinic, mid-size company', 'tr' => 'Çok şubeli klinik, orta ölçekli şirket', 'ru' => 'Клиника с несколькими филиалами или компания среднего размера', 'az' => 'Çoxfiliallı klinika və ya orta ölçülü şirkət', 'fr' => 'Clinique multisite ou entreprise de taille moyenne', 'ar' => 'عيادة متعددة الفروع أو شركة متوسطة'],
                'features' => [
                    ['fa' => 'تا ۱۵ صفحه، ۲ تا ۳ زبان', 'en' => 'Up to 15 pages, 2–3 languages', 'tr' => '15 sayfaya kadar, 2–3 dil', 'ru' => 'До 15 страниц, 2–3 языка', 'az' => '15 səhifəyədək, 2–3 dil', 'fr' => 'Jusqu’à 15 pages, 2 à 3 langues', 'ar' => 'حتى 15 صفحة، بلغتين إلى 3 لغات'],
                    ['fa' => 'سامانهٔ نوبت‌دهی یا فرم‌های پیشرفته', 'en' => 'Booking system or advanced forms', 'tr' => 'Randevu sistemi veya gelişmiş formlar', 'ru' => 'Система бронирования или расширенные формы', 'az' => 'Rezervasiya sistemi və ya təkmil formalar', 'fr' => 'Système de réservation ou formulaires avancés', 'ar' => 'نظام حجز أو نماذج متقدمة'],
                    ['fa' => 'پنل مدیریت محتوا', 'en' => 'Content management panel', 'tr' => 'İçerik yönetim paneli', 'ru' => 'Система управления контентом', 'az' => 'Məzmun idarəetmə paneli', 'fr' => 'Système de gestion de contenu', 'ar' => 'لوحة إدارة المحتوى'],
                    ['fa' => 'سئوی کامل و تحقیق کلیدواژه', 'en' => 'Full SEO & keyword research', 'tr' => 'Tam SEO ve anahtar kelime araştırması', 'ru' => 'Полное SEO и исследование ключевых слов', 'az' => 'Tam SEO və açar söz araşdırması', 'fr' => 'SEO complet et recherche de mots-clés', 'ar' => 'تحسين كامل لمحركات البحث وبحث الكلمات المفتاحية'],
                    ['fa' => 'آنالیتیکس و رصد نرخ تبدیل', 'en' => 'Analytics & conversion tracking', 'tr' => 'Analitik ve dönüşüm takibi', 'ru' => 'Аналитика и отслеживание конверсий', 'az' => 'Analitika və konversiyaların izlənməsi', 'fr' => 'Analytique et suivi des conversions', 'ar' => 'التحليلات وتتبع التحويلات'],
                    ['fa' => 'بکاپ خودکار روزانه', 'en' => 'Daily automated backups', 'tr' => 'Günlük otomatik yedekleme', 'ru' => 'Ежедневные автоматические резервные копии', 'az' => 'Gündəlik avtomatik ehtiyat nüsxələri', 'fr' => 'Sauvegardes automatiques quotidiennes', 'ar' => 'نسخ احتياطية آلية يومية'],
                ],
                'time' => ['fa' => '۴ تا ۵ هفته · ۹۰ روز پشتیبانی', 'en' => '4–5 weeks · 90 days support', 'tr' => '4–5 hafta · 90 gün destek', 'ru' => '4–5 недель · 90 дней поддержки', 'az' => '4–5 həftə · 90 gün dəstək', 'fr' => '4 à 5 semaines · 90 jours d’assistance', 'ar' => '4–5 أسابيع · 90 يومًا من الدعم'],
                'cta' => ['fa' => 'درخواست', 'en' => 'Enquire', 'tr' => 'Talep et', 'ru' => 'Оставить заявку', 'az' => 'Sorğu göndərin', 'fr' => 'Demander un devis', 'ar' => 'أرسل طلبًا'],
            ],
            [
                'name' => ['fa' => 'اختصاصی', 'en' => 'Custom', 'tr' => 'Özel', 'ru' => 'Индивидуальный', 'az' => 'Fərdi', 'fr' => 'Sur mesure', 'ar' => 'مخصص'],
                // `from` یعنی «شروع از» — سقفش بعد از جلسهٔ شناخت مشخص می‌شود
                'price' => ['irt' => 260_000_000, 'eur' => 6500, 'from' => true], 'popular' => false,
                'for' => ['fa' => 'پورتال، پلتفرم، ERP، زیرساخت', 'en' => 'Portals, platforms, ERP, infrastructure', 'tr' => 'Portallar, platformlar, ERP, altyapı', 'ru' => 'Порталы, платформы, ERP, инфраструктура', 'az' => 'Portallar, platformalar, ERP, infrastruktur', 'fr' => 'Portails, plateformes, ERP, infrastructure', 'ar' => 'بوابات ومنصات وERP وبنية تحتية'],
                'features' => [
                    ['fa' => 'پورتال مشتری و اپلیکیشن وب', 'en' => 'Client portals & web applications', 'tr' => 'Müşteri portalları ve web uygulamaları', 'ru' => 'Клиентские порталы и веб-приложения', 'az' => 'Müştəri portalları və veb tətbiqlər', 'fr' => 'Portails clients et applications web', 'ar' => 'بوابات العملاء وتطبيقات الويب'],
                    ['fa' => 'پیاده‌سازی ERP و ProcessMaker', 'en' => 'ERP & ProcessMaker implementation', 'tr' => 'ERP ve ProcessMaker uygulaması', 'ru' => 'Внедрение ERP и ProcessMaker', 'az' => 'ERP və ProcessMaker tətbiqi', 'fr' => 'Mise en œuvre d’ERP et de ProcessMaker', 'ar' => 'تنفيذ ERP وProcessMaker'],
                    ['fa' => 'مستندسازی فرایند با BPMN', 'en' => 'BPMN process documentation', 'tr' => 'BPMN süreç dokümantasyonu', 'ru' => 'Документирование процессов в BPMN', 'az' => 'Proseslərin BPMN ilə sənədləşdirilməsi', 'fr' => 'Documentation des processus avec BPMN', 'ar' => 'توثيق العمليات باستخدام BPMN'],
                    ['fa' => 'مهاجرت و سخت‌سازی سرور', 'en' => 'Server migration & hardening', 'tr' => 'Sunucu taşıma ve sıkılaştırma', 'ru' => 'Миграция и усиление защиты серверов', 'az' => 'Server miqrasiyası və təhlükəsizliyin gücləndirilməsi', 'fr' => 'Migration et sécurisation de serveurs', 'ar' => 'ترحيل الخوادم وتعزيز أمانها'],
                    ['fa' => 'همکاری به‌عنوان مدیر فناوری پاره‌وقت', 'en' => 'Fractional CTO engagements', 'tr' => 'Yarı zamanlı CTO iş birlikleri', 'ru' => 'Услуги технического директора с частичной занятостью', 'az' => 'Qismən məşğulluqla texnologiya direktoru xidməti', 'fr' => 'Accompagnement par un directeur technique à temps partagé', 'ar' => 'خدمات مدير تقنية بدوام جزئي'],
                ],
                'time' => ['fa' => 'قیمت ثابت پس از جلسهٔ شناخت', 'en' => 'Fixed price after a discovery call', 'tr' => 'Keşif görüşmesinden sonra sabit fiyat', 'ru' => 'Фиксированная цена после ознакомительной встречи', 'az' => 'Tanışlıq görüşündən sonra sabit qiymət', 'fr' => 'Prix fixe après un entretien de cadrage', 'ar' => 'سعر ثابت بعد جلسة استكشاف'],
                'cta' => ['fa' => 'رزرو جلسهٔ شناخت', 'en' => 'Book a discovery call', 'tr' => 'Keşif görüşmesi ayarla', 'ru' => 'Записаться на ознакомительную встречу', 'az' => 'Tanışlıq görüşü sifariş edin', 'fr' => 'Réserver un entretien de cadrage', 'ar' => 'احجز جلسة استكشاف'],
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
                'ru' => '**Ежемесячное обслуживание** от {a} в месяц — хостинг, SSL, ежедневные резервные копии, обновления безопасности и мониторинг доступности. **Ведение социальных сетей** от {b} в месяц.',
                'az' => '**Aylıq texniki xidmət** ayda {a}-dan başlayır — hostinq, SSL, gündəlik ehtiyat nüsxələri, təhlükəsizlik yeniləmələri və fasiləsiz işin monitorinqi. **Sosial media idarəçiliyi** ayda {b}-dan başlayır.',
                'fr' => '**Maintenance mensuelle** à partir de {a}/mois — hébergement, SSL, sauvegardes quotidiennes, mises à jour de sécurité et surveillance de la disponibilité. **Gestion des réseaux sociaux** à partir de {b}/mois.',
                'ar' => '**الصيانة الشهرية** ابتداءً من {a} شهريًا — الاستضافة وSSL والنسخ الاحتياطية اليومية والتحديثات الأمنية ومراقبة التوافر. **إدارة وسائل التواصل الاجتماعي** ابتداءً من {b} شهريًا.',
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
