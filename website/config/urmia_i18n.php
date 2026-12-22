<?php

/*
|--------------------------------------------------------------------------
| ترجمه‌های en/tr بخشِ ارومیه — روی config/urmia.php سوار می‌شود
|--------------------------------------------------------------------------
|
| urmia.php فارسی و دست‌نخورده می‌ماند (منبعِ محتوای اصلی)؛ این فایل فقط
| لایهٔ ترجمه است و UrmiaController در لحظهٔ رندر آن را overlay می‌کند.
| چرا جدا: ادغامِ سه‌زبانه در خودِ urmia.php آن فایلِ ۸۰KB را سه‌برابر و
| هر ویرایشِ فارسیِ بعدی را پرریسک می‌کرد.
|
| en/tr عمداً فشرده‌تر از فارسی‌اند: مخاطبِ خارجی (شریکِ ترک/عراقی، مشتریِ
| صادراتی) پیامِ اصلی + CTA می‌خواهد، نه ۸۰۰ کلمه سئوی محلی فارسی.
|
| قراردادها:
|  - هر مقدار: ['fa' => …, 'en' => …, 'tr' => …] — fa باید بایت‌به‌بایت
|    همان رشتهٔ قبلاً هاردکد در view باشد (تست‌ها متن فارسی را قفل کرده‌اند).
|  - %s = sprintf در view · %CITY%/%BRAND%/%COMPANY%/%REG%/%SINCE% =
|    جایگزینیِ str_replace در کنترلر/ویو.
*/

$localized = [

    /* ---- رشته‌های رابط (هر سه view) ---- */
    'ui' => [
        'consult_short'  => ['fa' => 'مشاوره رایگان', 'en' => 'Free consultation', 'tr' => 'Ücretsiz danışmanlık', 'ru' => 'Бесплатная консультация', 'az' => 'Pulsuz konsultasiya', 'fr' => 'Consultation gratuite', 'ar' => 'استشارة مجانية'],
        'free_consult'   => ['fa' => 'درخواست مشاوره رایگان', 'en' => 'Request a free consultation', 'tr' => 'Ücretsiz danışmanlık isteyin', 'ru' => 'Запросить бесплатную консультацию', 'az' => 'Pulsuz konsultasiya istəyin', 'fr' => 'Demander une consultation gratuite', 'ar' => 'اطلب استشارة مجانية'],
        'portfolio_btn'  => ['fa' => 'نمونه‌کارها', 'en' => 'Portfolio', 'tr' => 'Referanslar', 'ru' => 'Портфолио', 'az' => 'İş nümunələri', 'fr' => 'Réalisations', 'ar' => 'معرض الأعمال'],
        'call_office'    => ['fa' => 'تماس با دفتر ارومیه', 'en' => 'Call our Urmia office', 'tr' => 'Urmiye ofisimizi arayın', 'ru' => 'Позвонить в офис в Урмии', 'az' => 'Urmiya ofisimizə zəng edin', 'fr' => 'Appeler notre bureau d’Ourmia', 'ar' => 'اتصل بمكتبنا في أورمية'],
        'all_services'   => ['fa' => 'همه خدمات ما در ارومیه', 'en' => 'All our services in Urmia', 'tr' => 'Urmiye’deki tüm hizmetlerimiz', 'ru' => 'Все наши услуги в Урмии', 'az' => 'Urmiya üzrə bütün xidmətlərimiz', 'fr' => 'Tous nos services à Ourmia', 'ar' => 'جميع خدماتنا في أورمية'],
        'all_services_s' => ['fa' => 'همه خدمات ما', 'en' => 'All our services', 'tr' => 'Tüm hizmetlerimiz', 'ru' => 'Все наши услуги', 'az' => 'Bütün xidmətlərimiz', 'fr' => 'Tous nos services', 'ar' => 'جميع خدماتنا'],
        'services_kicker' => ['fa' => 'خدمات', 'en' => 'Services', 'tr' => 'Hizmetler', 'ru' => 'Услуги', 'az' => 'Xidmətlər', 'fr' => 'Nos services', 'ar' => 'الخدمات'],
        'services_h2'    => ['fa' => 'چه کاری برایتان انجام می‌دهیم؟', 'en' => 'What we can build for you', 'tr' => 'Sizin için neler yapabiliriz?', 'ru' => 'Что мы можем создать для вас', 'az' => 'Sizin üçün nə yarada bilərik?', 'fr' => 'Ce que nous pouvons créer pour vous', 'ar' => 'ما الذي يمكننا إنشاؤه لك؟'],
        'services_p'     => ['fa' => 'هر خدمت یک صفحهٔ کامل دارد — با شرح روش کار، محدودهٔ قیمت و پاسخ سؤال‌های رایج.', 'en' => 'Every service has its own page with process, pricing guidance and answers to common questions.', 'tr' => 'Her hizmetin süreç, fiyat aralığı ve SSS içeren kendi sayfası vardır.', 'ru' => 'У каждой услуги есть отдельная страница с описанием процесса, ориентировочной стоимостью и ответами на частые вопросы.', 'az' => 'Hər xidmətin iş prosesi, qiymət istiqaməti və tez-tez verilən suallara cavabları olan ayrıca səhifəsi var.', 'fr' => 'Chaque service dispose de sa propre page avec le processus, des indications de prix et les réponses aux questions fréquentes.', 'ar' => 'لكل خدمة صفحة مستقلة تشرح آلية العمل ونطاق السعر وتجيب عن الأسئلة الشائعة.'],
        'cities_kicker'  => ['fa' => 'آذربایجان غربی', 'en' => 'West Azerbaijan', 'tr' => 'Batı Azerbaycan', 'ru' => 'Западный Азербайджан', 'az' => 'Qərbi Azərbaycan', 'fr' => 'Azerbaïdjan occidental', 'ar' => 'أذربيجان الغربية'],
        'cities_h2'      => ['fa' => 'خدمات ما در شهرستان‌های استان', 'en' => 'Our services across the province', 'tr' => 'İldeki diğer şehirlerde hizmetlerimiz', 'ru' => 'Наши услуги по всей провинции', 'az' => 'Vilayət üzrə xidmətlərimiz', 'fr' => 'Nos services dans toute la province', 'ar' => 'خدماتنا في أنحاء المحافظة'],
        'cities_p'       => ['fa' => 'از خوی تا مهاباد، پروژه‌ها از دفتر ارومیه مدیریت و در صورت نیاز حضوری مستقر می‌شوند.', 'en' => 'From Khoy to Mahabad, projects are managed from our Urmia office, with on-site visits when needed.', 'tr' => 'Hoy’dan Mehabad’a tüm projeler Urmiye ofisimizden yönetilir; gerekirse yerinde kurulum yapılır.', 'ru' => 'От Хоя до Мехабада проекты ведутся из нашего офиса в Урмии, а при необходимости специалисты выезжают на место.', 'az' => 'Xoydan Mahabada qədər layihələr Urmiya ofisimizdən idarə olunur, ehtiyac olduqda yerində xidmət göstərilir.', 'fr' => 'De Khoy à Mahabad, les projets sont pilotés depuis notre bureau d’Ourmia, avec des interventions sur site si nécessaire.', 'ar' => 'من خوي إلى مهاباد، تُدار المشاريع من مكتبنا في أورمية مع زيارات ميدانية عند الحاجة.'],
        'webdesign_in'   => ['fa' => 'طراحی سایت در', 'en' => 'Web design in', 'tr' => 'Web tasarım —', 'ru' => 'Веб-дизайн в', 'az' => 'Veb dizayn —', 'fr' => 'Création de site web à', 'ar' => 'تصميم المواقع في'],
        'faq_kicker'     => ['fa' => 'پرسش‌های پرتکرار', 'en' => 'FAQ', 'tr' => 'SSS', 'ru' => 'Частые вопросы', 'az' => 'Tez-tez verilən suallar', 'fr' => 'Questions fréquentes', 'ar' => 'الأسئلة الشائعة'],
        'faq_h2'         => ['fa' => 'سؤال‌هایی که پیش از شروع می‌پرسند', 'en' => 'Questions we hear before every project', 'tr' => 'Projeden önce en çok sorulanlar', 'ru' => 'Что обычно спрашивают до начала проекта', 'az' => 'Layihədən əvvəl ən çox verilən suallar', 'fr' => 'Les questions posées avant chaque projet', 'ar' => 'أسئلة نسمعها قبل بدء كل مشروع'],
        'identity_h2'    => ['fa' => 'یک شرکت واقعی در %s', 'en' => 'A real, registered company in %s', 'tr' => '%s’de gerçek ve kayıtlı bir şirket', 'ru' => 'Реальная компания, зарегистрированная в %s', 'az' => '%s şəhərində qeydiyyatdan keçmiş real şirkət', 'fr' => 'Une véritable entreprise enregistrée à %s', 'ar' => 'شركة حقيقية مسجّلة في %s'],
        'office_line'    => ['fa' => 'دفتر ما: %s.', 'en' => 'Our office: %s.', 'tr' => 'Ofisimiz: %s.', 'ru' => 'Наш офис: %s.', 'az' => 'Ofisimiz: %s.', 'fr' => 'Notre bureau : %s.', 'ar' => 'مكتبنا: %s.'],
        'phone_line'     => ['fa' => 'تلفن ثابت دفتر:', 'en' => 'Office phone:', 'tr' => 'Ofis telefonu:', 'ru' => 'Телефон офиса:', 'az' => 'Ofis telefonu:', 'fr' => 'Téléphone du bureau :', 'ar' => 'هاتف المكتب:'],
        'first_free'     => ['fa' => 'جلسهٔ اول شناخت، حضوری و رایگان است.', 'en' => 'The first consultation is free and without obligation.', 'tr' => 'İlk tanışma görüşmesi ücretsiz ve taahhütsüzdür.', 'ru' => 'Первая ознакомительная консультация бесплатна и ни к чему не обязывает.', 'az' => 'İlk tanışlıq görüşü pulsuzdur və heç bir öhdəlik yaratmır.', 'fr' => 'Le premier rendez-vous de découverte est gratuit et sans engagement.', 'ar' => 'جلسة التعارف الأولى مجانية ومن دون التزام.'],
        'related_kicker' => ['fa' => 'مرتبط', 'en' => 'Related', 'tr' => 'İlgili', 'ru' => 'Связанные услуги', 'az' => 'Əlaqəli', 'fr' => 'Services associés', 'ar' => 'خدمات مرتبطة'],
        'related_h2'     => ['fa' => 'خدمات مرتبط در ارومیه', 'en' => 'Related services in Urmia', 'tr' => 'Urmiye’de ilgili hizmetler', 'ru' => 'Связанные услуги в Урмии', 'az' => 'Urmiya üzrə əlaqəli xidmətlər', 'fr' => 'Services associés à Ourmia', 'ar' => 'خدمات مرتبطة في أورمية'],
        'hub_link'       => ['fa' => 'هاب ارومیه', 'en' => 'Urmia hub', 'tr' => 'Urmiye merkezi', 'ru' => 'Раздел Урмии', 'az' => 'Urmiya mərkəzi', 'fr' => 'Portail d’Ourmia', 'ar' => 'بوابة أورمية'],
        'hub_urmia'      => ['fa' => 'ارومیه (هاب)', 'en' => 'Urmia (hub)', 'tr' => 'Urmiye (merkez)', 'ru' => 'Урмия (центр)', 'az' => 'Urmiya (mərkəz)', 'fr' => 'Ourmia (portail)', 'ar' => 'أورمية (البوابة)'],
        'other_cities'   => ['fa' => 'شهرهای دیگر استان', 'en' => 'Other cities in the province', 'tr' => 'İldeki diğer şehirler', 'ru' => 'Другие города провинции', 'az' => 'Vilayətin digər şəhərləri', 'fr' => 'Autres villes de la province', 'ar' => 'مدن أخرى في المحافظة'],
        'cta_h2'         => ['fa' => 'پروژه‌تان را با یک جلسهٔ بی‌تعهد شروع کنید', 'en' => 'Start your project with a no-obligation meeting', 'tr' => 'Projenize bağlayıcı olmayan bir görüşmeyle başlayın', 'ru' => 'Начните проект со встречи без обязательств', 'az' => 'Layihənizə öhdəliksiz görüşlə başlayın', 'fr' => 'Commencez votre projet par un rendez-vous sans engagement', 'ar' => 'ابدأ مشروعك باجتماع من دون التزام'],
        'cta_p'          => ['fa' => 'در یک جلسهٔ حضوری در ارومیه — یا تماس تصویری — نیازتان را می‌شنویم و پیشنهاد شفاف فنی و مالی می‌دهیم.', 'en' => 'Tell us what you need — in person in Urmia or on a video call — and we will come back with a clear technical and financial proposal.', 'tr' => 'İhtiyacınızı Urmiye’de yüz yüze veya görüntülü görüşmede dinleyelim; net bir teknik ve mali teklif sunalım.', 'ru' => 'Расскажите о своей задаче лично в Урмии или по видеосвязи — мы подготовим понятное техническое и финансовое предложение.', 'az' => 'Ehtiyacınızı Urmiyada üzbəüz və ya videozəngdə dinləyək, sonra aydın texniki və maliyyə təklifi təqdim edək.', 'fr' => 'Présentez-nous votre besoin, en personne à Ourmia ou en visioconférence, et nous vous remettrons une proposition technique et financière claire.', 'ar' => 'أخبرنا باحتياجك في لقاء داخل أورمية أو عبر مكالمة فيديو، وسنقدّم لك عرضاً فنياً ومالياً واضحاً.'],
        'cta_btn'        => ['fa' => 'درخواست جلسه', 'en' => 'Book a meeting', 'tr' => 'Görüşme planla', 'ru' => 'Записаться на встречу', 'az' => 'Görüş təyin edin', 'fr' => 'Réserver un rendez-vous', 'ar' => 'احجز اجتماعاً'],
        'start_talk'     => ['fa' => 'شروع گفتگو', 'en' => 'Start the conversation', 'tr' => 'Görüşmeye başla', 'ru' => 'Начать обсуждение', 'az' => 'Söhbətə başlayın', 'fr' => 'Démarrer la discussion', 'ar' => 'ابدأ المحادثة'],
        'crumb_home'     => ['fa' => 'خانه', 'en' => 'Home', 'tr' => 'Ana sayfa', 'ru' => 'Главная', 'az' => 'Ana səhifə', 'fr' => 'Accueil', 'ar' => 'الرئيسية'],
        'crumb_hub'      => ['fa' => 'خدمات ارومیه', 'en' => 'Urmia services', 'tr' => 'Urmiye hizmetleri', 'ru' => 'Услуги в Урмии', 'az' => 'Urmiya xidmətləri', 'fr' => 'Services à Ourmia', 'ar' => 'خدمات أورمية'],
        'badge_hub'      => ['fa' => '%s · شماره ثبت %s · از سال %s', 'en' => '%s · reg. no. %s · since %s', 'tr' => '%s · sicil no. %s · %s’den beri', 'ru' => '%s · рег. № %s · с %s года', 'az' => '%s · qeydiyyat № %s · %s-ci ildən', 'fr' => '%s · immatriculation n° %s · depuis %s', 'ar' => '%s · رقم التسجيل %s · منذ %s'],
        'badge_page'     => ['fa' => '%s · %s · از سال %s', 'en' => '%s · %s · since %s', 'tr' => '%s · %s · %s’den beri', 'ru' => '%s · %s · с %s года', 'az' => '%s · %s · %s-ci ildən', 'fr' => '%s · %s · depuis %s', 'ar' => '%s · %s · منذ %s'],
        'city_why_h2'    => ['fa' => 'چرا کسب‌وکار %s به سایت حرفه‌ای نیاز دارد؟', 'en' => 'Why businesses in %s need a professional website', 'tr' => '%s işletmeleri neden profesyonel bir web sitesine ihtiyaç duyar?', 'ru' => 'Зачем бизнесу в %s профессиональный сайт?', 'az' => '%s biznesinə peşəkar sayt niyə lazımdır?', 'fr' => 'Pourquoi les entreprises de %s ont-elles besoin d’un site professionnel ?', 'ar' => 'لماذا تحتاج الأعمال في %s إلى موقع احترافي؟'],
        'city_srv_h2'    => ['fa' => 'چه خدماتی در %s ارائه می‌دهیم؟', 'en' => 'What we offer in %s', 'tr' => '%s’de sunduğumuz hizmetler', 'ru' => 'Какие услуги мы оказываем в %s?', 'az' => '%s şəhərində hansı xidmətləri göstəririk?', 'fr' => 'Quels services proposons-nous à %s ?', 'ar' => 'ما الخدمات التي نقدّمها في %s؟'],
        'city_flow_h2'   => ['fa' => 'روال همکاری با شهرستان‌ها', 'en' => 'How we work with businesses outside Urmia', 'tr' => 'Urmiye dışındaki işletmelerle çalışma şeklimiz', 'ru' => 'Как мы работаем с компаниями за пределами Урмии', 'az' => 'Urmiya xaricindəki bizneslərlə iş qaydamız', 'fr' => 'Comment nous travaillons avec les entreprises hors d’Ourmia', 'ar' => 'كيف نعمل مع الشركات خارج أورمية'],
        'city_cta_h2'    => ['fa' => 'کسب‌وکار شما در %s، سایت شما آماده‌ی کار', 'en' => 'Your business in %s — your website, ready to work', 'tr' => '%s’deki işiniz için çalışmaya hazır bir web sitesi', 'ru' => 'Ваш бизнес в %s — ваш сайт готов работать', 'az' => '%s şəhərində biznesiniz üçün işləməyə hazır sayt', 'fr' => 'Votre entreprise à %s, avec un site prêt à travailler', 'ar' => 'نشاطك في %s وموقعك جاهز للعمل'],
        'city_cta_p'     => ['fa' => 'در یک تماس کوتاه بگویید چه می‌خواهید؛ پیشنهاد شفاف فنی و مالی می‌گیرید — بدون تعهد.', 'en' => 'Tell us what you need in a short call and get a clear technical and financial proposal — no strings attached.', 'tr' => 'Kısa bir görüşmede ihtiyacınızı anlatın; net bir teklif alın — taahhüt yok.', 'ru' => 'Коротко расскажите, что вам нужно, и получите понятное техническое и финансовое предложение — без обязательств.', 'az' => 'Qısa zəngdə ehtiyacınızı deyin və aydın texniki-maliyyə təklifi alın — heç bir öhdəlik olmadan.', 'fr' => 'Expliquez-nous brièvement votre besoin et recevez une proposition technique et financière claire, sans engagement.', 'ar' => 'أخبرنا باختصار بما تحتاج إليه لتحصل على عرض فني ومالي واضح، من دون التزام.'],
        'city_title'     => ['fa' => 'طراحی سایت در %s | سرورنت — شرکت ثبت‌شده در آذربایجان غربی', 'en' => 'Web Design in %s | ServerNet — registered in West Azerbaijan', 'tr' => '%s Web Tasarım | ServerNet — Batı Azerbaycan’da kayıtlı şirket', 'ru' => 'Веб-дизайн в %s | ServerNet — компания, зарегистрированная в Западном Азербайджане', 'az' => '%s şəhərində veb dizayn | ServerNet — Qərbi Azərbaycanda qeydiyyatdan keçmiş şirkət', 'fr' => 'Création de site web à %s | ServerNet — entreprise enregistrée en Azerbaïdjan occidental', 'ar' => 'تصميم المواقع في %s | ServerNet — شركة مسجّلة في أذربيجان الغربية'],
        'city_desc'      => ['fa' => 'طراحی سایت در %s توسط سرورنت: سایت شرکتی، فروشگاهی و خدماتی با میزبانی روی زیرساخت خودمان، سئوی محلی و پشتیبانی واقعی از مرکز استان. از سال ۱۳۸۸.', 'en' => 'Web design in %s by ServerNet: corporate, e-commerce and service websites hosted on our own infrastructure, with local SEO and real support from the provincial capital. Since 2009.', 'tr' => 'ServerNet ile %s’de web tasarım: kendi altyapımızda barındırılan kurumsal, e-ticaret ve hizmet siteleri; yerel SEO ve il merkezinden gerçek destek. 2009’dan beri.', 'ru' => 'Веб-дизайн в %s от ServerNet: корпоративные сайты, интернет-магазины и сайты услуг на нашей инфраструктуре, с локальным SEO и реальной поддержкой из областного центра. С 2009 года.', 'az' => 'ServerNet ilə %s şəhərində veb dizayn: öz infrastrukturumuzda yerləşdirilən korporativ, e-ticarət və xidmət saytları, yerli SEO və vilayət mərkəzindən real dəstək. 2009-cu ildən.', 'fr' => 'Création de sites à %s par ServerNet : sites d’entreprise, boutiques en ligne et sites de services hébergés sur notre propre infrastructure, avec SEO local et assistance réelle depuis la capitale provinciale. Depuis 2009.', 'ar' => 'تصميم مواقع في %s من ServerNet: مواقع شركات ومتاجر إلكترونية ومواقع خدمات مستضافة على بنيتنا الخاصة، مع SEO محلي ودعم فعلي من مركز المحافظة. منذ 2009.'],
        'city_lead'      => ['fa' => 'طراحی سایت، فروشگاه اینترنتی و نرم‌افزار برای کسب‌وکارهای %s — توسط شرکتی که از سال %SINCE% در همین استان ثبت شده و زیرساخت میزبانی‌اش را خودش مدیریت می‌کند.', 'en' => 'Websites, online stores and software for businesses in %s — by a company registered in this province since 2009, running its own hosting infrastructure.', 'tr' => '%s’deki işletmeler için web sitesi, e-ticaret ve yazılım — 2009’dan beri bu ilde kayıtlı, kendi hosting altyapısını işleten bir şirketten.', 'ru' => 'Сайты, интернет-магазины и программное обеспечение для компаний в %s — от организации, зарегистрированной в этой провинции с 2009 года и самостоятельно управляющей своей хостинговой инфраструктурой.', 'az' => '%s biznesləri üçün saytlar, onlayn mağazalar və proqram təminatı — 2009-cu ildən bu vilayətdə qeydiyyatda olan və hostinq infrastrukturunu özü idarə edən şirkətdən.', 'fr' => 'Sites web, boutiques en ligne et logiciels pour les entreprises de %s, réalisés par une société enregistrée dans cette province depuis 2009 et qui exploite sa propre infrastructure d’hébergement.', 'ar' => 'مواقع ومتاجر إلكترونية وبرمجيات لأعمال %s، تقدّمها شركة مسجّلة في هذه المحافظة منذ 2009 وتدير بنية الاستضافة الخاصة بها.'],
        'city_ld_desc'   => ['fa' => 'طراحی سایت و خدمات نرم‌افزاری برای کسب‌وکارهای %s در آذربایجان غربی.', 'en' => 'Web design and software services for businesses in %s, West Azerbaijan.', 'tr' => '%s (Batı Azerbaycan) işletmeleri için web tasarım ve yazılım hizmetleri.', 'ru' => 'Веб-дизайн и разработка программного обеспечения для компаний в %s, Западный Азербайджан.', 'az' => '%s, Qərbi Azərbaycan biznesləri üçün veb dizayn və proqram təminatı xidmətləri.', 'fr' => 'Création de sites web et services logiciels pour les entreprises de %s, en Azerbaïdjan occidental.', 'ar' => 'تصميم مواقع وخدمات برمجية للشركات في %s، أذربيجان الغربية.'],
    ],

    /* ---- هویت (فقط فیلدهای متنی؛ تلفن/نشانی/geo زبان ندارند) ---- */
    'identity' => [
        'brand'    => ['fa' => 'سرورنت', 'en' => 'ServerNet', 'tr' => 'ServerNet', 'ru' => 'ServerNet', 'az' => 'ServerNet', 'fr' => 'ServerNet', 'ar' => 'ServerNet'],
        'company'  => ['fa' => 'اطمینان داده پردازان دانش', 'en' => 'Etminan Dadeh Pardazan Danesh Co.', 'tr' => 'Etminan Dadeh Pardazan Danesh Ltd.', 'ru' => 'Компания «Этминан Даде Пардазан Данеш»', 'az' => 'Etminan Dadeh Pardazan Danesh şirkəti', 'fr' => 'Société Etminan Dadeh Pardazan Danesh', 'ar' => 'شركة اطمینان داده پردازان دانش'],
        'reg_no'   => ['fa' => '۱۹۵۲۳', 'en' => '19523', 'tr' => '19523', 'ru' => '19523', 'az' => '19523', 'fr' => '19523', 'ar' => '19523'],
        'city'     => ['fa' => 'ارومیه', 'en' => 'Urmia', 'tr' => 'Urmiye', 'ru' => 'Урмия', 'az' => 'Urmiya', 'fr' => 'Ourmia', 'ar' => 'أورمية'],
        'province' => ['fa' => 'آذربایجان غربی', 'en' => 'West Azerbaijan', 'tr' => 'Batı Azerbaycan', 'ru' => 'Западный Азербайджан', 'az' => 'Qərbi Azərbaycan', 'fr' => 'Azerbaïdjan occidental', 'ar' => 'أذربيجان الغربية'],
        'since'    => ['fa' => '۱۳۸۸', 'en' => '2009', 'tr' => '2009', 'ru' => '2009', 'az' => '2009', 'fr' => '2009', 'ar' => '2009'],
    ],

    /* ---- بندِ هویتی مشترک (صفحهٔ خدمت) — placeholder محور ---- */
    'identity_body' => [
        'fa' => '«%BRAND%» برند تجاری شرکت <b>%COMPANY%</b> است؛ ثبت‌شده در %CITY% به شمارهٔ ثبت %REG%، فعال از سال %SINCE% در حوزهٔ طراحی سایت، نرم‌افزار و زیرساخت میزبانی.',
        'en' => '“%BRAND%” is the trade brand of <b>%COMPANY%</b>, registered in %CITY% (reg. no. %REG%) and active since %SINCE% in web design, software and hosting infrastructure. We run our own server clusters in Iran and Germany.',
        'tr' => '“%BRAND%”, %CITY%’de %REG% sicil numarasıyla kayıtlı <b>%COMPANY%</b> şirketinin ticari markasıdır; %SINCE%’dan beri web tasarım, yazılım ve hosting altyapısı alanında faaliyet göstermektedir. İran ve Almanya’da kendi sunucu kümelerimizi işletiyoruz.',
        'ru' => '«%BRAND%» — торговая марка компании <b>%COMPANY%</b>, зарегистрированной в %CITY% под номером %REG% и работающей с %SINCE% года в сфере веб-дизайна, программного обеспечения и хостинговой инфраструктуры. Мы управляем собственными серверными кластерами в Иране и Германии.',
        'az' => '“%BRAND%” %CITY% şəhərində %REG% nömrəsi ilə qeydiyyatdan keçmiş <b>%COMPANY%</b> şirkətinin ticarət nişanıdır; %SINCE%-ci ildən veb dizayn, proqram təminatı və hostinq infrastrukturu sahəsində fəaliyyət göstərir. İran və Almaniyada öz server klasterlərimizi idarə edirik.',
        'fr' => '« %BRAND% » est la marque commerciale de <b>%COMPANY%</b>, société enregistrée à %CITY% sous le numéro %REG% et active depuis %SINCE% dans la création de sites web, les logiciels et l’infrastructure d’hébergement. Nous exploitons nos propres clusters de serveurs en Iran et en Allemagne.',
        'ar' => '«%BRAND%» هي العلامة التجارية لشركة <b>%COMPANY%</b> المسجّلة في %CITY% برقم %REG%، والناشطة منذ %SINCE% في تصميم المواقع والبرمجيات وبنية الاستضافة. ندير عناقيد خوادمنا الخاصة في إيران وألمانيا.',
    ],

    /* ---- هاب /urmia ---- */
    'hub' => [
        'title' => ['fa' => 'خدمات طراحی سایت و نرم‌افزار در ارومیه | سرورنت — از سال ۱۳۸۸', 'en' => 'Web Design & Software Services in Urmia | ServerNet — since 2009', 'tr' => 'Urmiye’de Web Tasarım ve Yazılım Hizmetleri | ServerNet — 2009’dan beri', 'ru' => 'Веб-дизайн и разработка программного обеспечения в Урмии | ServerNet — с 2009 года', 'az' => 'Urmiyada veb dizayn və proqram təminatı xidmətləri | ServerNet — 2009-cu ildən', 'fr' => 'Création de sites web et services logiciels à Ourmia | ServerNet — depuis 2009', 'ar' => 'تصميم المواقع والخدمات البرمجية في أورمية | ServerNet — منذ 2009'],
        'desc'  => ['fa' => 'هاب خدمات سرورنت در ارومیه: طراحی سایت، فروشگاه اینترنتی، اپلیکیشن، سئو، اتوماسیون اداری و ERP — توسط شرکت ثبت‌شده در ارومیه با زیرساخت میزبانی خودش و پشتیبانی حضوری.', 'en' => 'ServerNet’s services in Urmia: web design, e-commerce, mobile apps, SEO, office automation and ERP — by a registered local company with its own hosting infrastructure and in-person support.', 'tr' => 'ServerNet’in Urmiye hizmetleri: web tasarım, e-ticaret, mobil uygulama, SEO, ofis otomasyonu ve ERP — kendi hosting altyapısına ve yüz yüze desteğe sahip kayıtlı bir yerel şirketten.', 'ru' => 'Услуги ServerNet в Урмии: веб-дизайн, электронная коммерция, мобильные приложения, SEO, автоматизация офиса и ERP — от зарегистрированной местной компании с собственной хостинговой инфраструктурой и очной поддержкой.', 'az' => 'ServerNet-in Urmiya xidmətləri: veb dizayn, e-ticarət, mobil tətbiqlər, SEO, ofis avtomatlaşdırılması və ERP — öz hostinq infrastrukturu və üzbəüz dəstəyi olan yerli qeydiyyatlı şirkətdən.', 'fr' => 'Services ServerNet à Ourmia : création de sites, e-commerce, applications mobiles, SEO, automatisation bureautique et ERP, par une entreprise locale enregistrée qui possède son infrastructure d’hébergement et assure une assistance en personne.', 'ar' => 'خدمات ServerNet في أورمية: تصميم المواقع والتجارة الإلكترونية وتطبيقات الهاتف وSEO وأتمتة المكاتب وERP، من شركة محلية مسجّلة تمتلك بنية الاستضافة وتقدّم دعماً حضورياً.'],
        'h1'    => ['fa' => 'طراحی سایت و خدمات نرم‌افزاری در ارومیه', 'en' => 'Web Design & Software Services in Urmia', 'tr' => 'Urmiye’de Web Tasarım ve Yazılım Hizmetleri', 'ru' => 'Веб-дизайн и программные услуги в Урмии', 'az' => 'Urmiyada veb dizayn və proqram təminatı xidmətləri', 'fr' => 'Création de sites web et services logiciels à Ourmia', 'ar' => 'تصميم المواقع والخدمات البرمجية في أورمية'],
        'lead'  => ['fa' => 'سرورنت از سال %SINCE% در ارومیه سایت، نرم‌افزار و زیرساخت ساخته است — شرکتی ثبت‌شده در همین شهر که سایت شما را روی سرورهای خودش میزبانی می‌کند و پشتیبانی‌اش حضوری است، نه تیکتی.', 'en' => 'ServerNet has been building websites, software and infrastructure in Urmia since 2009 — a company registered in this city that hosts your site on its own servers and supports it in person, not through a distant ticket queue.', 'tr' => 'ServerNet, 2009’dan beri Urmiye’de web sitesi, yazılım ve altyapı geliştiriyor — bu şehirde kayıtlı, sitenizi kendi sunucularında barındıran ve uzak bir destek kuyruğu yerine yüz yüze destek veren bir şirket.', 'ru' => 'ServerNet создаёт сайты, программное обеспечение и инфраструктуру в Урмии с 2009 года. Мы зарегистрированы в этом городе, размещаем ваш сайт на собственных серверах и оказываем поддержку лично, а не через удалённую очередь заявок.', 'az' => 'ServerNet 2009-cu ildən Urmiyada saytlar, proqram təminatı və infrastruktur qurur. Bu şəhərdə qeydiyyatda olan şirkət kimi saytınızı öz serverlərimizdə yerləşdirir və uzaq sorğu növbəsi əvəzinə üzbəüz dəstək veririk.', 'fr' => 'Depuis 2009, ServerNet crée des sites web, des logiciels et des infrastructures à Ourmia. Enregistrés dans cette ville, nous hébergeons votre site sur nos propres serveurs et vous assistons en personne, plutôt qu’au moyen d’une file de tickets distante.', 'ar' => 'تطوّر ServerNet المواقع والبرمجيات والبنية التحتية في أورمية منذ 2009. نحن شركة مسجّلة في المدينة، نستضيف موقعك على خوادمنا ونقدّم الدعم حضورياً بدلاً من طابور تذاكر بعيد.'],
        'infra_h2' => ['fa' => 'سایت شما روی زیرساخت خودمان میزبانی می‌شود، نه هاست اجاره‌ای', 'en' => 'Your site runs on our own infrastructure, not rented hosting', 'tr' => 'Siteniz kiralık hosting’de değil, kendi altyapımızda çalışır', 'ru' => 'Ваш сайт работает на нашей инфраструктуре, а не на арендованном хостинге', 'az' => 'Saytınız icarə hostinqdə deyil, öz infrastrukturumuzda işləyir', 'fr' => 'Votre site fonctionne sur notre propre infrastructure, pas sur un hébergement loué', 'ar' => 'يعمل موقعك على بنيتنا الخاصة، لا على استضافة مستأجرة'],
        'infra_p1' => ['fa' => 'تقریباً همهٔ آژانس‌های طراحی سایت، میزبانی را از یک شرکت دیگر اجاره می‌کنند؛ اگر مشکلی پیش بیاید فقط می‌توانند تیکت بزنند و منتظر بمانند. سرورنت خودش شرکت میزبانی است: کلاستر سرورهای ما در دیتاسنترهای ایران و آلمان زیر مدیریت مستقیم تیم فنی خودمان است — از سخت‌افزار تا شبکه.', 'en' => 'Almost every web agency rents hosting from someone else; when something breaks, all they can do is open a ticket and wait. ServerNet is itself a hosting company: our server clusters in Iranian and German datacenters are managed directly by our own technical team — from hardware to network.', 'tr' => 'Neredeyse her web ajansı hosting’i başkasından kiralar; bir sorun çıktığında yapabilecekleri tek şey destek talebi açıp beklemektir. ServerNet’in kendisi bir hosting şirketidir: İran ve Almanya’daki sunucu kümelerimiz, donanımdan ağa kadar kendi teknik ekibimizce yönetilir.', 'ru' => 'Почти каждое веб-агентство арендует хостинг у другой компании; при сбое ему остаётся только открыть заявку и ждать. ServerNet сама является хостинговой компанией: наши серверные кластеры в дата-центрах Ирана и Германии находятся под прямым управлением нашей технической команды — от оборудования до сети.', 'az' => 'Demək olar ki, hər veb agentlik hostinqi başqa şirkətdən icarəyə götürür; problem yarananda yalnız sorğu açıb gözləyə bilir. ServerNet özü hostinq şirkətidir: İran və Almaniyadakı məlumat mərkəzlərində yerləşən server klasterlərimiz avadanlıqdan şəbəkəyədək birbaşa texniki komandamız tərəfindən idarə olunur.', 'fr' => 'Presque toutes les agences web louent l’hébergement à une autre société ; en cas de panne, elles ne peuvent qu’ouvrir un ticket et attendre. ServerNet est elle-même un hébergeur : nos clusters de serveurs dans des centres de données iraniens et allemands sont gérés directement par notre équipe technique, du matériel au réseau.', 'ar' => 'تستأجر معظم وكالات الويب الاستضافة من شركة أخرى؛ وعند حدوث مشكلة لا تملك إلا فتح تذكرة والانتظار. أما ServerNet فهي شركة استضافة بنفسها: تدير فرقنا التقنية مباشرة عناقيد الخوادم في مراكز بيانات إيران وألمانيا، من العتاد حتى الشبكة.'],
        'infra_p2' => ['fa' => 'برای شما یعنی: یک مسئول مشخص برای همهٔ لایه‌ها، سرعت و پایداری‌ای که خودمان ضمانتش را می‌دهیم، و <b>تداوم کسب‌وکار در روزهای اختلال اینترنت</b> — سایت‌هایی که در ایران میزبانی می‌شوند، در قطعی اینترنت بین‌الملل برای مشتری داخلی همچنان باز می‌مانند. برای کسب‌وکار محلی، این تفاوت بقاست نه تجمل.', 'en' => 'For you that means one accountable owner for every layer, speed and stability we guarantee ourselves, and <b>business continuity during connectivity disruptions</b> — sites hosted in Iran stay reachable for local customers even when international links fail.', 'tr' => 'Sizin için anlamı: tüm katmanlardan sorumlu tek bir muhatap, kendimizin garanti ettiği hız ve kararlılık, ve <b>bağlantı kesintilerinde iş sürekliliği</b> — İran’da barındırılan siteler, uluslararası hatlar kesildiğinde bile yerel müşteriler için açık kalır.', 'ru' => 'Для вас это означает одного ответственного за все уровни, скорость и стабильность, которые мы гарантируем сами, а также <b>непрерывность работы во время перебоев связи</b>: сайты, размещённые в Иране, остаются доступными местным клиентам даже при отказе международных каналов.', 'az' => 'Bu, bütün səviyyələr üçün bir məsul tərəf, özümüzün zəmanət verdiyi sürət və sabitlik, həmçinin <b>bağlantı fasilələri zamanı biznesin davamlılığı</b> deməkdir: İranda yerləşdirilən saytlar beynəlxalq xətlər kəsildikdə belə yerli müştərilər üçün açıq qalır.', 'fr' => 'Pour vous, cela signifie un seul responsable pour toutes les couches, une vitesse et une stabilité que nous garantissons nous-mêmes, ainsi que la <b>continuité de l’activité pendant les perturbations de connectivité</b> : les sites hébergés en Iran restent accessibles aux clients locaux même lorsque les liaisons internationales sont interrompues.', 'ar' => 'يعني ذلك مسؤولاً واحداً عن جميع الطبقات، وسرعة واستقراراً نضمنهما بأنفسنا، و<b>استمرارية العمل أثناء اضطرابات الاتصال</b>: تظل المواقع المستضافة في إيران متاحة للعملاء المحليين حتى عند انقطاع الروابط الدولية.'],
        'years_h2' => ['fa' => 'پانزده سال در یک شهر', 'en' => 'Fifteen years in one city', 'tr' => 'Aynı şehirde on beş yıl', 'ru' => 'Пятнадцать лет в одном городе', 'az' => 'Eyni şəhərdə on beş il', 'fr' => 'Quinze ans dans la même ville', 'ar' => 'خمسة عشر عاماً في مدينة واحدة'],
        'years_p'  => ['fa' => '«%BRAND%» برند شرکت <b>%COMPANY%</b> است — ثبت‌شده در %CITY% به شمارهٔ %REG%، فعال از سال %SINCE%. مشتریان ما در همین شهرند، همدیگر را می‌شناسند و می‌توانید پیش از هر قراردادی با چندتایشان حرف بزنید. اعتباری که در یک شهر کوچک ساخته می‌شود، شکننده‌تر و در نتیجه واقعی‌تر از هر تبلیغی است.', 'en' => '“%BRAND%” is the brand of <b>%COMPANY%</b> — registered in %CITY% under no. %REG%, active since %SINCE%. Our clients are in this city, they know each other, and you can talk to several of them before signing anything. A reputation built in a small city is more fragile — and therefore more real — than any advertising.', 'tr' => '“%BRAND%”, <b>%COMPANY%</b> şirketinin markasıdır — %CITY%’de %REG% numarasıyla kayıtlı, %SINCE%’dan beri faal. Müşterilerimiz bu şehirde ve birbirlerini tanıyor; imza atmadan önce birkaçıyla konuşabilirsiniz. Küçük bir şehirde inşa edilen itibar daha kırılgandır — bu yüzden her reklamdan daha gerçektir.', 'ru' => '«%BRAND%» — бренд компании <b>%COMPANY%</b>, зарегистрированной в %CITY% под номером %REG% и работающей с %SINCE% года. Наши клиенты находятся в этом городе, знают друг друга, и до заключения договора вы можете поговорить с несколькими из них. Репутация, созданная в небольшом городе, хрупче — и потому реальнее — любой рекламы.', 'az' => '“%BRAND%” <b>%COMPANY%</b> şirkətinin brendidir — %CITY% şəhərində %REG% nömrəsi ilə qeydiyyatdan keçib və %SINCE%-ci ildən fəaliyyət göstərir. Müştərilərimiz bu şəhərdədir və bir-birini tanıyır; müqavilədən əvvəl onlardan bir neçəsi ilə danışa bilərsiniz. Kiçik şəhərdə qurulan nüfuz daha həssas, buna görə də istənilən reklamdan daha gerçəkdir.', 'fr' => '« %BRAND% » est la marque de <b>%COMPANY%</b>, enregistrée à %CITY% sous le numéro %REG% et active depuis %SINCE%. Nos clients vivent dans cette ville, se connaissent, et vous pouvez échanger avec plusieurs d’entre eux avant de signer. Une réputation bâtie dans une petite ville est plus fragile, et donc plus réelle, que n’importe quelle publicité.', 'ar' => '«%BRAND%» هي علامة شركة <b>%COMPANY%</b> المسجّلة في %CITY% برقم %REG% والناشطة منذ %SINCE%. عملاؤنا في هذه المدينة ويعرف بعضهم بعضاً، ويمكنك التحدث إلى عدد منهم قبل توقيع أي عقد. السمعة المبنية في مدينة صغيرة أكثر هشاشة، ولذلك هي أصدق من أي إعلان.'],
        'cta_h2' => ['fa' => 'از یک جلسهٔ بی‌تعهد شروع کنید', 'en' => 'Start with a no-obligation meeting', 'tr' => 'Bağlayıcı olmayan bir görüşmeyle başlayın', 'ru' => 'Начните со встречи без обязательств', 'az' => 'Öhdəliksiz görüşlə başlayın', 'fr' => 'Commencez par un rendez-vous sans engagement', 'ar' => 'ابدأ باجتماع من دون التزام'],
        'cta_p'  => ['fa' => 'کارتان را برایمان تعریف کنید؛ صادقانه می‌گوییم چه چیزی لازم دارید، چقدر هزینه دارد و چقدر طول می‌کشد.', 'en' => 'Describe your business to us; we will tell you honestly what you need, what it costs and how long it takes.', 'tr' => 'İşinizi bize anlatın; neye ihtiyacınız olduğunu, maliyetini ve süresini dürüstçe söyleyelim.', 'ru' => 'Расскажите о своём бизнесе; мы честно объясним, что вам нужно, сколько это будет стоить и сколько времени займёт.', 'az' => 'Biznesinizi bizə danışın; nəyə ehtiyacınız olduğunu, bunun nə qədər başa gələcəyini və nə qədər vaxt aparacağını dürüst deyək.', 'fr' => 'Présentez-nous votre activité ; nous vous dirons honnêtement ce dont vous avez besoin, combien cela coûte et combien de temps cela prendra.', 'ar' => 'عرّفنا بعملك، وسنخبرك بوضوح بما تحتاج إليه وتكلفته والمدة اللازمة لإنجازه.'],
        'ld_name' => ['fa' => 'خدمات طراحی سایت و نرم‌افزار در ارومیه', 'en' => 'Web design & software services in Urmia', 'tr' => 'Urmiye’de web tasarım ve yazılım hizmetleri', 'ru' => 'Веб-дизайн и программные услуги в Урмии', 'az' => 'Urmiyada veb dizayn və proqram təminatı xidmətləri', 'fr' => 'Création de sites web et services logiciels à Ourmia', 'ar' => 'تصميم المواقع والخدمات البرمجية في أورمية'],
        'ld_desc' => ['fa' => 'طراحی سایت، فروشگاه اینترنتی، اپلیکیشن، سئو، اتوماسیون اداری و ERP در ارومیه و آذربایجان غربی.', 'en' => 'Web design, e-commerce, mobile apps, SEO, office automation and ERP in Urmia and West Azerbaijan.', 'tr' => 'Urmiye ve Batı Azerbaycan’da web tasarım, e-ticaret, mobil uygulama, SEO, ofis otomasyonu ve ERP.', 'ru' => 'Веб-дизайн, интернет-магазины, мобильные приложения, SEO, автоматизация офиса и ERP в Урмии и Западном Азербайджане.', 'az' => 'Urmiya və Qərbi Azərbaycanda veb dizayn, e-ticarət, mobil tətbiqlər, SEO, ofis avtomatlaşdırılması və ERP.', 'fr' => 'Création de sites, e-commerce, applications mobiles, SEO, automatisation bureautique et ERP à Ourmia et en Azerbaïdjan occidental.', 'ar' => 'تصميم المواقع والتجارة الإلكترونية وتطبيقات الهاتف وSEO وأتمتة المكاتب وERP في أورمية وأذربيجان الغربية.'],
    ],

    /* ---- صفحات شهری: نام لاتین + قالبِ مشترکِ en/tr ---- */
    'city_names' => [
        'khoy'           => ['en' => 'Khoy',           'tr' => 'Hoy',           'ru' => 'Хой',             'az' => 'Xoy',             'fr' => 'Khoy',             'ar' => 'خوي'],
        'salmas'         => ['en' => 'Salmas',         'tr' => 'Selmas',        'ru' => 'Сельмас',         'az' => 'Salmas',          'fr' => 'Salmas',           'ar' => 'سلماس'],
        'mahabad'        => ['en' => 'Mahabad',        'tr' => 'Mehabad',       'ru' => 'Мехабад',         'az' => 'Mahabad',         'fr' => 'Mahabad',          'ar' => 'مهاباد'],
        'bukan'          => ['en' => 'Bukan',          'tr' => 'Bukan',         'ru' => 'Букан',           'az' => 'Bukan',           'fr' => 'Boukan',           'ar' => 'بوكان'],
        'miandoab'       => ['en' => 'Miandoab',       'tr' => 'Miyandoab',     'ru' => 'Миандоаб',        'az' => 'Miyandoab',       'fr' => 'Miandoab',         'ar' => 'مياندوآب'],
        'piranshahr'     => ['en' => 'Piranshahr',     'tr' => 'Piranşehr',     'ru' => 'Пираншехр',       'az' => 'Piranşəhr',       'fr' => 'Piranshahr',       'ar' => 'بيرانشهر'],
        'naqadeh'        => ['en' => 'Naqadeh',        'tr' => 'Nakade',        'ru' => 'Негеде',          'az' => 'Nəqədə',          'fr' => 'Naghadeh',         'ar' => 'نقده'],
        'takab'          => ['en' => 'Takab',          'tr' => 'Tekab',         'ru' => 'Текаб',           'az' => 'Takab',           'fr' => 'Takab',            'ar' => 'تكاب'],
        'shahin-dej'     => ['en' => 'Shahin Dezh',    'tr' => 'Şahindej',      'ru' => 'Шахин-Деж',       'az' => 'Şahin Dej',       'fr' => 'Shahin Dezh',      'ar' => 'شاهين دج'],
        'maku'           => ['en' => 'Maku',           'tr' => 'Makü',          'ru' => 'Маку',            'az' => 'Maku',            'fr' => 'Makou',            'ar' => 'ماكو'],
        'bazargan'       => ['en' => 'Bazargan',       'tr' => 'Bazergan',      'ru' => 'Базарган',        'az' => 'Bazərqan',        'fr' => 'Bazargan',         'ar' => 'بازرغان'],
        'sardasht'       => ['en' => 'Sardasht',       'tr' => 'Serdeşt',       'ru' => 'Сердешт',         'az' => 'Sərdəşt',         'fr' => 'Sardasht',         'ar' => 'سردشت'],
        'oshnavieh'      => ['en' => 'Oshnavieh',      'tr' => 'Uşnaviye',      'ru' => 'Ошнавие',         'az' => 'Üşnəviyyə',       'fr' => 'Oshnavieh',        'ar' => 'أشنوية'],
        'poldasht'       => ['en' => 'Poldasht',       'tr' => 'Poldeşt',       'ru' => 'Польдешт',        'az' => 'Poldəşt',         'fr' => 'Poldasht',         'ar' => 'بولدشت'],
        'showt'          => ['en' => 'Showt',          'tr' => 'Şot',           'ru' => 'Шоут',            'az' => 'Şot',             'fr' => 'Showt',            'ar' => 'شوط'],
        'chaldoran'      => ['en' => 'Chaldoran',      'tr' => 'Çaldıran',      'ru' => 'Чалдоран',        'az' => 'Çaldıran',        'fr' => 'Chaldoran',        'ar' => 'تشالدران'],
        'qarah-ziaeddin' => ['en' => 'Qarah Ziaeddin', 'tr' => 'Karaziyaeddin', 'ru' => 'Кара-Зияэддин',   'az' => 'Qara Ziyaəddin',  'fr' => 'Qarah Ziaeddin',   'ar' => 'قره ضياء الدين'],
    ],

    /*
    | متنِ معرفیِ en/tr شهرها قالبِ مشترک است (٪CITY٪ جایگزین می‌شود) — عمداً:
    | متنِ یکتای ۱۷ شهر یک سرمایهٔ سئوی «فارسی» است؛ نسخهٔ خارجی این صفحات
    | برای شریکِ تجاری است، نه رقابتِ کلیدواژه‌ای، و قالبِ تمیز کافی است.
    */
    'city_body' => [
        'en' => [
            'Businesses in %CITY% compete far beyond their own street: customers check you on Google before they ever call. A professional website — fast, secure and properly indexed — is how a local company in %CITY% wins that first impression.',
            'ServerNet is a registered software and hosting company based in Urmia, working across West Azerbaijan since 2009. We design corporate and e-commerce websites, run them on our own infrastructure in Iran and Germany, and support them with a real local team. For businesses in %CITY% we handle everything remotely, with on-site meetings arranged when needed.',
        ],
        'tr' => [
            '%CITY%’deki işletmeler artık yalnızca kendi caddeleriyle rekabet etmiyor: müşteriler aramadan önce sizi Google’da kontrol ediyor. Hızlı, güvenli ve doğru indekslenmiş profesyonel bir web sitesi, %CITY%’deki bir işletmenin ilk izlenimi kazanma yoludur.',
            'ServerNet, Urmiye merkezli, 2009’dan beri Batı Azerbaycan genelinde çalışan kayıtlı bir yazılım ve hosting şirketidir. Kurumsal ve e-ticaret siteleri tasarlıyor, bunları İran ve Almanya’daki kendi altyapımızda barındırıyor ve gerçek bir yerel ekiple destekliyoruz. %CITY%’deki işletmeler için süreci uzaktan yönetiyor, gerektiğinde yerinde toplantı düzenliyoruz.',
        ],
        'ru' => [
            'Компании в %CITY% конкурируют далеко за пределами своей улицы: прежде чем позвонить, клиенты ищут вас в Google. Профессиональный сайт — быстрый, безопасный и правильно индексируемый — помогает местной компании в %CITY% произвести правильное первое впечатление.',
            'ServerNet — зарегистрированная компания по разработке ПО и хостингу с офисом в Урмии, работающая по всему Западному Азербайджану с 2009 года. Мы создаём корпоративные сайты и интернет-магазины, размещаем их на собственной инфраструктуре в Иране и Германии и поддерживаем местной командой. Для компаний в %CITY% мы ведём весь процесс удалённо и при необходимости организуем встречи на месте.',
        ],
        'az' => [
            '%CITY% şəhərindəki bizneslər artıq yalnız öz küçələrində rəqabət aparmır: müştərilər zəng etməzdən əvvəl sizi Google-da axtarırlar. Sürətli, təhlükəsiz və düzgün indekslənmiş peşəkar sayt %CITY% şəhərində yerli şirkətin ilk təəssüratı qazanmasına kömək edir.',
            'ServerNet Urmiyada yerləşən, 2009-cu ildən Qərbi Azərbaycan üzrə fəaliyyət göstərən qeydiyyatlı proqram təminatı və hostinq şirkətidir. Korporativ saytlar və onlayn mağazalar hazırlayır, onları İran və Almaniyadakı öz infrastrukturumuzda yerləşdirir və yerli komandamızla dəstəkləyirik. %CITY% şəhərindəki bizneslər üçün bütün prosesi uzaqdan idarə edir, lazım olduqda yerində görüş təşkil edirik.',
        ],
        'fr' => [
            'Les entreprises de %CITY% ne rivalisent plus seulement dans leur rue : les clients vous recherchent sur Google avant même d’appeler. Un site professionnel, rapide, sécurisé et correctement indexé permet à une entreprise locale de %CITY% de réussir cette première impression.',
            'ServerNet est une société enregistrée de logiciels et d’hébergement basée à Ourmia, active dans tout l’Azerbaïdjan occidental depuis 2009. Nous créons des sites institutionnels et marchands, les exploitons sur notre propre infrastructure en Iran et en Allemagne et les accompagnons avec une véritable équipe locale. Pour les entreprises de %CITY%, nous gérons tout à distance et organisons des rendez-vous sur place lorsque cela est nécessaire.',
        ],
        'ar' => [
            'لا تقتصر منافسة الشركات في %CITY% على الشارع الذي تعمل فيه؛ فالعملاء يبحثون عنك في Google قبل الاتصال. ويساعد الموقع الاحترافي السريع والآمن والمفهرس بصورة صحيحة الشركة المحلية في %CITY% على كسب هذا الانطباع الأول.',
            'ServerNet شركة برمجيات واستضافة مسجّلة مقرها أورمية وتعمل في أنحاء أذربيجان الغربية منذ 2009. نصمّم المواقع المؤسسية والمتاجر الإلكترونية، ونشغّلها على بنيتنا الخاصة في إيران وألمانيا، وندعمها بفريق محلي حقيقي. ندير كامل العملية عن بُعد للشركات في %CITY% ونرتّب اجتماعات ميدانية عند الحاجة.',
        ],
    ],

    /* فهرست خدمات صفحهٔ شهری — fa بایت‌به‌بایت همان متنِ قبلیِ view */
    'city_services' => [
        'web-design'        => ['t' => ['fa' => 'طراحی سایت', 'en' => 'Web design', 'tr' => 'Web tasarım', 'ru' => 'Веб-дизайн', 'az' => 'Veb dizayn', 'fr' => 'Création de sites web', 'ar' => 'تصميم المواقع'],
                                'd' => ['fa' => 'از سایت معرفی تا پرتال سازمانی، با طراحی اختصاصی و سئوی محلی', 'en' => 'from brochure sites to organisational portals, custom-designed with local SEO', 'tr' => 'tanıtım sitesinden kurum portalına, özel tasarım ve yerel SEO ile', 'ru' => 'от сайта-визитки до корпоративного портала — индивидуальный дизайн и локальное SEO', 'az' => 'tanıtım saytından korporativ portala qədər — fərdi dizayn və yerli SEO ilə', 'fr' => 'du site vitrine au portail institutionnel, avec une conception sur mesure et un SEO local', 'ar' => 'من الموقع التعريفي إلى البوابة المؤسسية، بتصميم مخصص وSEO محلي']],
        'ecommerce-website' => ['t' => ['fa' => 'فروشگاه اینترنتی', 'en' => 'Online stores', 'tr' => 'E-ticaret', 'ru' => 'Интернет-магазины', 'az' => 'Onlayn mağazalar', 'fr' => 'Boutiques en ligne', 'ar' => 'المتاجر الإلكترونية'],
                                'd' => ['fa' => 'درگاه پرداخت، مدیریت موجودی و تعرفه‌ی ارسال تنظیم‌شده برای %CITY%', 'en' => 'payment gateway, inventory and shipping rates configured for %CITY%', 'tr' => 'ödeme entegrasyonu, stok yönetimi ve %CITY% için ayarlanmış kargo tarifeleri', 'ru' => 'платёжный шлюз, учёт остатков и тарифы доставки, настроенные для %CITY%', 'az' => 'ödəniş şlüzü, anbar idarəetməsi və %CITY% üçün uyğunlaşdırılmış çatdırılma tarifləri', 'fr' => 'passerelle de paiement, gestion des stocks et tarifs de livraison configurés pour %CITY%', 'ar' => 'بوابة دفع وإدارة للمخزون وأسعار شحن مضبوطة لخدمة %CITY%']],
        'corporate-website' => ['t' => ['fa' => 'سایت شرکتی', 'en' => 'Corporate websites', 'tr' => 'Kurumsal siteler', 'ru' => 'Корпоративные сайты', 'az' => 'Korporativ saytlar', 'fr' => 'Sites institutionnels', 'ar' => 'المواقع المؤسسية'],
                                'd' => ['fa' => 'برای شرکت‌هایی که طرف قرارداد سازمانی و مناقصه‌اند', 'en' => 'for companies dealing with enterprise contracts and tenders', 'tr' => 'kurumsal sözleşme ve ihalelerle çalışan şirketler için', 'ru' => 'для компаний, работающих с корпоративными договорами и тендерами', 'az' => 'korporativ müqavilələr və tenderlərlə işləyən şirkətlər üçün', 'fr' => 'pour les entreprises qui répondent à des contrats institutionnels et à des appels d’offres', 'ar' => 'للشركات التي تتعامل مع العقود المؤسسية والمناقصات']],
        'seo'               => ['t' => ['fa' => 'سئوی محلی', 'en' => 'Local SEO', 'tr' => 'Yerel SEO', 'ru' => 'Локальное SEO', 'az' => 'Yerli SEO', 'fr' => 'SEO local', 'ar' => 'SEO محلي'],
                                'd' => ['fa' => 'دیده‌شدن در جستجوهای «در %CITY%» که هنوز رقابتشان کم است', 'en' => 'visibility in “in %CITY%” searches, where competition is still low', 'tr' => 'rekabetin hâlâ düşük olduğu “%CITY%” aramalarında görünürlük', 'ru' => 'видимость в запросах «в %CITY%», где конкуренция пока невысока', 'az' => 'rəqabətin hələ zəif olduğu “%CITY%” axtarışlarında görünürlük', 'fr' => 'de la visibilité dans les recherches « à %CITY% », où la concurrence reste faible', 'ar' => 'الظهور في عمليات البحث «في %CITY%» التي ما زالت منافستها محدودة']],
        'app-development'   => ['t' => ['fa' => 'اپلیکیشن موبایل و نرم‌افزار سفارشی', 'en' => 'Mobile apps & custom software', 'tr' => 'Mobil uygulama ve özel yazılım', 'ru' => 'Мобильные приложения и заказное ПО', 'az' => 'Mobil tətbiqlər və fərdi proqram təminatı', 'fr' => 'Applications mobiles et logiciels sur mesure', 'ar' => 'تطبيقات الهاتف والبرمجيات المخصصة'],
                                'd' => ['fa' => 'برای کسب‌وکارهایی که ابزار اختصاصی می‌خواهند', 'en' => 'for businesses that need their own tools', 'tr' => 'kendi araçlarına ihtiyaç duyan işletmeler için', 'ru' => 'для компаний, которым нужны собственные инструменты', 'az' => 'öz alətlərinə ehtiyacı olan bizneslər üçün', 'fr' => 'pour les entreprises qui ont besoin de leurs propres outils', 'ar' => 'للشركات التي تحتاج إلى أدواتها الخاصة']],
        'support'           => ['t' => ['fa' => 'پشتیبانی و نگهداری سایت', 'en' => 'Website maintenance', 'tr' => 'Site bakımı', 'ru' => 'Поддержка и обслуживание сайта', 'az' => 'Sayta dəstək və texniki xidmət', 'fr' => 'Maintenance de sites web', 'ar' => 'دعم المواقع وصيانتها'],
                                'd' => ['fa' => 'سایت فعلی‌تان را هر کسی ساخته باشد، تحویل می‌گیریم', 'en' => 'we take over your current site, whoever built it', 'tr' => 'mevcut sitenizi kim yapmış olursa olsun devralırız', 'ru' => 'возьмём на сопровождение ваш текущий сайт независимо от того, кто его создал', 'az' => 'mövcud saytınızı kimin hazırlamasından asılı olmayaraq dəstəyə götürürük', 'fr' => 'nous reprenons votre site actuel, quel que soit son créateur', 'ar' => 'نتولى موقعك الحالي بصرف النظر عمن أنشأه']],
    ],

    /* روال همکاری (صفحهٔ شهری) — fa همان دو پاراگرافِ قبلی */
    'city_flow' => [
        'fa' => ['جلسهٔ شناخت اول تلفنی یا تصویری برگزار می‌شود و در صورت نیاز، حضوری در %CITY% هماهنگ می‌کنیم. قرارداد و پرداخت مرحله‌ای است، آموزش پنل مدیریت از راه دور و با ویدیوی اختصاصی انجام می‌شود، و پشتیبانی بعد از تحویل با شماره‌ی مستقیم تیم فنی در مرکز استان است — نه صف تیکت یک شرکت آن‌سر کشور.',
                 'میزبانی سایت روی زیرساخت خود سرورنت است؛ یعنی سرعت، بکاپ روزانه و امنیت یک مسئول مشخص دارد و در روزهای اختلال اینترنت، گزینه‌ی میزبانی داخل ایران، سایت شما را برای مشتری داخلی باز نگه می‌دارد.'],
        'en' => ['The first meeting happens by phone or video, and on-site visits in %CITY% can be arranged. Contracts and payments are staged, admin-panel training is delivered remotely, and after delivery you have a direct line to the technical team in the provincial capital — not a ticket queue on the other side of the country.',
                 'Your site is hosted on ServerNet’s own infrastructure: speed, daily backups and security have one accountable owner, and Iranian hosting keeps your site open for local customers even during international connectivity disruptions.'],
        'tr' => ['İlk görüşme telefon veya video ile yapılır; gerekirse %CITY%’de yerinde ziyaret planlanır. Sözleşme ve ödemeler aşamalıdır, yönetim paneli eğitimi uzaktan verilir; teslimden sonra il merkezindeki teknik ekibe doğrudan hattınız olur — ülkenin öbür ucundaki bir destek kuyruğu değil.',
                 'Siteniz ServerNet’in kendi altyapısında barındırılır: hız, günlük yedekleme ve güvenlikten tek bir ekip sorumludur; İran içi hosting seçeneği, uluslararası kesintilerde bile sitenizi yerel müşterilere açık tutar.'],
        'ru' => ['Первая встреча проходит по телефону или видеосвязи; при необходимости организуем выезд в %CITY%. Договор и оплата разбиты на этапы, обучение работе с панелью проводится дистанционно с отдельным видео, а после сдачи вы получаете прямую связь с технической командой в областном центре — вместо очереди заявок компании на другом конце страны.',
                 'Сайт размещается на собственной инфраструктуре ServerNet: за скорость, ежедневные резервные копии и безопасность отвечает одна команда, а размещение в Иране сохраняет доступность сайта для местных клиентов даже при перебоях международной связи.'],
        'az' => ['İlk tanışlıq görüşü telefon və ya video ilə keçirilir; lazım olduqda %CITY% şəhərində yerində görüş təşkil edirik. Müqavilə və ödəniş mərhələlidir, idarəetmə panelinin təlimi uzaqdan və xüsusi video ilə verilir, təhvil verildikdən sonra isə ölkənin o biri ucundakı sorğu növbəsi əvəzinə əyalət mərkəzindəki texniki komandaya birbaşa çıxışınız olur.',
                 'Sayt ServerNet-in öz infrastrukturunda yerləşdirilir: sürət, gündəlik ehtiyat nüsxə və təhlükəsizlik üçün bir komanda məsuldur; İran daxilində hostinq seçimi beynəlxalq bağlantı kəsintilərində belə saytınızı yerli müştərilər üçün açıq saxlayır.'],
        'fr' => ['Le premier rendez-vous se déroule par téléphone ou visioconférence ; une visite sur place à %CITY% peut être organisée si nécessaire. Le contrat et les paiements sont échelonnés, la formation au panneau d’administration est assurée à distance avec une vidéo dédiée et, après livraison, vous disposez d’une ligne directe avec l’équipe technique de la capitale provinciale, plutôt que d’une file de tickets à l’autre bout du pays.',
                 'Votre site est hébergé sur l’infrastructure propre de ServerNet : une même équipe répond de la vitesse, des sauvegardes quotidiennes et de la sécurité, tandis que l’hébergement en Iran maintient le site accessible aux clients locaux même lors de perturbations des liaisons internationales.'],
        'ar' => ['يُعقد اجتماع التعارف الأول هاتفياً أو عبر الفيديو، ويمكن ترتيب زيارة ميدانية في %CITY% عند الحاجة. يكون العقد والدفع على مراحل، ويُقدَّم تدريب لوحة الإدارة عن بُعد مع فيديو مخصص، وبعد التسليم تحصل على خط مباشر مع الفريق التقني في مركز المحافظة بدلاً من انتظار تذاكر شركة في الطرف الآخر من البلاد.',
                 'يُستضاف موقعك على البنية الخاصة بـServerNet؛ فتكون السرعة والنسخ الاحتياطي اليومي والأمان تحت مسؤولية فريق واحد، ويُبقي خيار الاستضافة داخل إيران موقعك متاحاً للعملاء المحليين حتى أثناء اضطراب الاتصال الدولي.'],
    ],

    /*
    | ترجمهٔ ۱۱ صفحهٔ خدمت. هر صفحه: title/desc/h1/lead (نگاشت en/tr) +
    | sections و faq (آرایهٔ کامل به‌ازای هر زبان — جایگزینِ کلِ آرایهٔ fa).
    */
    'pages' => [

        'web-design' => [
            'title' => ['en' => 'Web Design in Urmia | ServerNet — since 2009', 'tr' => 'Urmiye’de Web Tasarım | ServerNet — 2009’dan beri'],
            'desc'  => ['en' => 'Professional web design in Urmia by ServerNet: custom design, hosting on our own infrastructure, local SEO and in-person support. A registered company with 15 years of experience.', 'tr' => 'ServerNet ile Urmiye’de profesyonel web tasarım: özel tasarım, kendi altyapımızda hosting, yerel SEO ve yüz yüze destek. 15 yıllık kayıtlı şirket.'],
            'h1'    => ['en' => 'Web Design in Urmia', 'tr' => 'Urmiye’de Web Tasarım'],
            'lead'  => ['en' => 'We have been building websites in Urmia since 2009 — not as a reseller agency, but as a company that owns its hosting infrastructure. Your site runs on our servers, is supported by a team in this city, and is optimised for this market.', 'tr' => '2009’dan beri Urmiye’de web sitesi yapıyoruz — aracı bir ajans olarak değil, kendi hosting altyapısına sahip bir şirket olarak. Siteniz bizim sunucularımızda çalışır ve bu şehirdeki ekip tarafından desteklenir.'],
            'sections' => [
                'en' => [
                    ['h' => 'A local partner, not a remote ticket queue',
                     'p' => ['When your web designer is in another city, every change is a support ticket. ServerNet is registered in Urmia (reg. no. 19523) and has served businesses across West Azerbaijan since 2009 — you can meet us in person, see live projects, and know exactly who is responsible for your site.']],
                    ['h' => 'The difference: our own infrastructure',
                     'p' => ['Almost every agency rents hosting from someone else. ServerNet is itself a hosting company, with server clusters in Iran and Germany under our own management. If your site slows down, we fix the cause — we don’t open a ticket with a third party. And Iranian hosting keeps your site reachable for local customers even during international connectivity disruptions.']],
                    ['h' => 'What we build',
                     'p' => ['Corporate websites, online stores with payment integration, booking and service sites, multi-department portals — and bilingual or trilingual sites (Persian/Turkish/English) for exporters and cross-border businesses working with Türkiye and Iraq.'],
                     'list' => ['A fixed written contract with staged payments', 'Responsive design and technical SEO from day one', 'First-year hosting on our own infrastructure included', 'Hands-on training on the admin panel']],
                ],
                'tr' => [
                    ['h' => 'Uzak bir destek kuyruğu değil, yerel bir ortak',
                     'p' => ['Web tasarımcınız başka bir şehirdeyse her değişiklik bir destek talebine dönüşür. ServerNet, Urmiye’de kayıtlıdır (sicil no. 19523) ve 2009’dan beri Batı Azerbaycan genelindeki işletmelere hizmet vermektedir — bizimle yüz yüze görüşebilir, canlı projeleri görebilir ve sitenizden tam olarak kimin sorumlu olduğunu bilirsiniz.']],
                    ['h' => 'Fark: kendi altyapımız',
                     'p' => ['Neredeyse her ajans hosting’i başkasından kiralar. ServerNet ise İran ve Almanya’da kendi yönetiminde sunucu kümeleri olan bir hosting şirketidir. Siteniz yavaşlarsa nedenini kendimiz bulur ve çözeriz; üçüncü bir tarafa destek talebi açmayız.']],
                    ['h' => 'Neler yapıyoruz',
                     'p' => ['Kurumsal siteler, ödeme entegrasyonlu e-ticaret siteleri, randevu ve hizmet siteleri, kurum portalları — ve Türkiye ve Irak ile çalışan ihracatçılar için Farsça/Türkçe/İngilizce çok dilli siteler.'],
                     'list' => ['Yazılı sözleşme ve aşamalı ödeme', 'İlk günden responsive tasarım ve teknik SEO', 'İlk yıl kendi altyapımızda hosting dahil', 'Yönetim paneli eğitimi']],
                ],
            ],
            'faq' => [
                'en' => [
                    ['q' => 'How long does a website take?', 'a' => 'A corporate site typically takes 2–4 weeks and an online store 4–8 weeks. The exact schedule is fixed in the contract.'],
                    ['q' => 'Do I own the site afterwards?', 'a' => 'Yes — the domain is registered in your name and you get full admin access plus training. There is no lock-in to ServerNet.'],
                    ['q' => 'Can you redesign my existing site?', 'a' => 'Yes. We audit the current site first; if its structure is sound we redesign on top of it and preserve your existing content and SEO. Migration to our hosting is free.'],
                ],
                'tr' => [
                    ['q' => 'Bir web sitesi ne kadar sürede hazır olur?', 'a' => 'Kurumsal site genelde 2–4 hafta, e-ticaret sitesi 4–8 hafta sürer. Kesin takvim sözleşmede yazılıdır.'],
                    ['q' => 'Site sonrasında bana mı ait oluyor?', 'a' => 'Evet — alan adı sizin adınıza kaydedilir, tam yönetici erişimi ve eğitim verilir. ServerNet’e bağımlılık yoktur.'],
                    ['q' => 'Mevcut sitemi yenileyebilir misiniz?', 'a' => 'Evet. Önce mevcut siteyi inceleriz; yapısı sağlamsa üzerine yeniden tasarım yapar, içerik ve SEO’nuzu koruruz. Hosting taşıma ücretsizdir.'],
                ],
            ],
        ],

        'web-design-price' => [
            'title' => ['en' => 'Website Cost in Urmia | Transparent Pricing — ServerNet', 'tr' => 'Urmiye’de Web Sitesi Fiyatları | Şeffaf Fiyat — ServerNet'],
            'desc'  => ['en' => 'Website design prices in Urmia: corporate, e-commerce and organisational sites. The price is fixed before we start and includes first-year hosting on ServerNet infrastructure.', 'tr' => 'Urmiye’de web tasarım fiyatları: kurumsal, e-ticaret ve kurum siteleri. Fiyat işe başlamadan kesinleşir ve ilk yıl hosting dahildir.'],
            'h1'    => ['en' => 'Website Pricing in Urmia', 'tr' => 'Urmiye’de Web Sitesi Fiyatları'],
            'lead'  => ['en' => 'After fifteen years of projects in Urmia we know exactly what each type of website costs to build — so we fix the price before we start, and it does not change mid-project.', 'tr' => 'Urmiye’de on beş yıllık projeden sonra her site türünün maliyetini tam olarak biliyoruz — fiyatı işe başlamadan sabitliyoruz ve proje ortasında değişmiyor.'],
            'sections' => [
                'en' => [
                    ['h' => 'What actually drives the price',
                     'p' => ['Three factors: the number and complexity of pages, custom features (payment gateway, booking, multilingual, accounting integration), and the content that must be produced. What should never inflate the price is a middleman — and because design and hosting are both in-house, that layer simply is not there.',
                             'Typical ranges: brochure sites from about 15M IRT, full corporate sites from about 25M, and online stores from about 40M. The exact figure is fixed in the first meeting — before any contract is signed, not after.']],
                    ['h' => 'Included at no extra cost',
                     'list' => ['First-year hosting on our own infrastructure', 'SSL certificate, installation and renewals', 'Mobile-responsive design', 'Technical SEO: speed, schema, sitemap, clean URLs', 'Admin-panel training', 'Regular backups and monitoring']],
                    ['h' => 'Why very cheap quotes end up costing more',
                     'p' => ['A rock-bottom quote usually means a ready-made template on rented shared hosting, with no SEO and no support. Six months later, rescuing it costs more than building it right would have. If your budget is tight, we shrink the scope — not the quality — and design an upgrade path so nothing is thrown away.']],
                ],
                'tr' => [
                    ['h' => 'Fiyatı gerçekte ne belirler',
                     'p' => ['Üç etken: sayfa sayısı ve karmaşıklığı, özel özellikler (ödeme, randevu, çok dillilik, muhasebe entegrasyonu) ve üretilecek içerik. Fiyatı asla şişirmemesi gereken şey aracıdır — tasarım ve hosting aynı şirkette olduğu için o katman zaten yoktur.',
                             'Tipik aralıklar: tanıtım siteleri yaklaşık 15M IRT’den, kurumsal siteler 25M’den, e-ticaret siteleri 40M’den başlar. Kesin rakam ilk görüşmede — sözleşmeden önce — sabitlenir.']],
                    ['h' => 'Ek ücret olmadan dahil olanlar',
                     'list' => ['İlk yıl kendi altyapımızda hosting', 'SSL sertifikası, kurulumu ve yenilemeleri', 'Mobil uyumlu tasarım', 'Teknik SEO: hız, schema, site haritası', 'Yönetim paneli eğitimi', 'Düzenli yedekleme ve izleme']],
                    ['h' => 'Çok ucuz teklifler neden pahalıya mal olur',
                     'p' => ['Çok düşük bir teklif genelde kiralık paylaşımlı hosting üzerinde hazır şablon, SEO’suz ve desteksiz demektir. Altı ay sonra onu kurtarmak, baştan doğru yapmaktan pahalıdır. Bütçeniz darsa kaliteyi değil kapsamı küçültür, hiçbir şeyin çöpe gitmeyeceği bir yükseltme yolu tasarlarız.']],
                ],
            ],
            'faq' => [
                'en' => [
                    ['q' => 'What is the cheapest site you build?', 'a' => 'A multi-page brochure site from about 15M IRT. We do not go below that — the result would not be something we could stand behind.'],
                    ['q' => 'What are the ongoing costs?', 'a' => 'Only hosting and domain renewals at our public rates. There is no mandatory support fee.'],
                    ['q' => 'Should I compare quotes?', 'a' => 'Absolutely — but compare three things: whose hosting the site runs on, what SEO is included, and who supports it after delivery. That is where quotes really differ.'],
                ],
                'tr' => [
                    ['q' => 'En uygun fiyatlı site ne kadar?', 'a' => 'Çok sayfalı tanıtım sitesi yaklaşık 15M IRT’den başlar. Bunun altına inmiyoruz — arkasında duramayacağımız iş yapmayız.'],
                    ['q' => 'Yıllık maliyetler neler?', 'a' => 'Sadece hosting ve alan adı yenilemesi, herkese açık tarifemizle. Zorunlu destek ücreti yoktur.'],
                    ['q' => 'Teklifleri karşılaştırmalı mıyım?', 'a' => 'Kesinlikle — ama üç şeyi karşılaştırın: hosting kimin, SEO neleri kapsıyor ve teslim sonrası desteği kim veriyor.'],
                ],
            ],
        ],

        'software-company' => [
            'title' => [
                'en' => 'Software Company in Urmia | ServerNet',
                'tr' => 'Urmiye’de Yazılım Şirketi | ServerNet',
                'ru' => 'Компания-разработчик ПО в Урмии | ServerNet',
                'az' => 'Urmiyada Proqram Təminatı Şirkəti | ServerNet',
                'fr' => 'Société de logiciels à Ourmia | ServerNet',
                'ar' => 'شركة برمجيات في أورمية | ServerNet',
            ],
            'desc' => [
                'en' => 'Registered software company in Urmia (reg. no. 19523): custom software, office automation, ERP and network infrastructure for organisations in West Azerbaijan since 2009.',
                'tr' => 'Urmiye’de 19523 sicil numarasıyla kayıtlı yazılım şirketi: Batı Azerbaycan’daki kurumlar için 2009’dan beri özel yazılım, ofis otomasyonu, ERP ve ağ altyapısı.',
                'ru' => 'Зарегистрированная в Урмии компания-разработчик ПО (рег. № 19523): заказное ПО, автоматизация офиса, ERP и сетевая инфраструктура для организаций Западного Азербайджана с 2009 года.',
                'az' => 'Urmiyada 19523 qeydiyyat nömrəsi ilə fəaliyyət göstərən proqram təminatı şirkəti: Qərbi Azərbaycan təşkilatları üçün 2009-cu ildən xüsusi proqram, ofis avtomatlaşdırması, ERP və şəbəkə infrastrukturu.',
                'fr' => 'Société de logiciels enregistrée à Ourmia sous le nº 19523 : logiciels sur mesure, automatisation de bureau, ERP et infrastructure réseau pour les organisations d’Azerbaïdjan occidental depuis 2009.',
                'ar' => 'شركة برمجيات مسجّلة في أورمية برقم 19523: برمجيات مخصّصة وأتمتة إدارية وأنظمة ERP وبنية شبكات لمؤسسات أذربيجان الغربية منذ 2009.',
            ],
            'h1' => [
                'en' => 'A Software Company in Urmia',
                'tr' => 'Urmiye’de Bir Yazılım Şirketi',
                'ru' => 'Компания-разработчик ПО в Урмии',
                'az' => 'Urmiyada Proqram Təminatı Şirkəti',
                'fr' => 'Une société de logiciels à Ourmia',
                'ar' => 'شركة برمجيات في أورمية',
            ],
            'lead' => [
                'en' => 'An organisation that needs custom software is not looking for a freelancer — it needs a company that will still answer for that software 5 years from now. ServerNet has been registered in Urmia since 2009 and has remained here.',
                'tr' => 'Özel yazılıma ihtiyaç duyan bir kurum serbest çalışan aramaz; 5 yıl sonra da o yazılımın arkasında duracak bir şirket arar. ServerNet 2009’dan beri Urmiye’de kayıtlıdır ve burada kalmıştır.',
                'ru' => 'Организации, которой нужно заказное ПО, требуется не фрилансер, а компания, способная отвечать за систему и через 5 лет. ServerNet зарегистрирована в Урмии с 2009 года и остаётся здесь.',
                'az' => 'Xüsusi proqram təminatına ehtiyacı olan təşkilat frilanser yox, 5 il sonra da həmin sistemə cavabdeh olacaq şirkət axtarır. ServerNet 2009-cu ildən Urmiyada qeydiyyatdadır və fəaliyyətini burada davam etdirir.',
                'fr' => 'Une organisation qui a besoin d’un logiciel sur mesure ne cherche pas un freelance, mais une société qui répondra encore de ce logiciel dans 5 ans. ServerNet est enregistrée à Ourmia depuis 2009 et y est restée.',
                'ar' => 'المؤسسة التي تحتاج إلى برمجيات مخصّصة لا تبحث عن مستقل، بل عن شركة تظل مسؤولة عن النظام بعد 5 أعوام. ServerNet مسجّلة في أورمية منذ 2009 وما زالت تعمل من المدينة نفسها.',
            ],
            'sections' => [
                'en' => [
                    ['h' => 'A real company, not a temporary team',
                     'p' => ['The software market is full of teams assembled for one project that disappear after delivery. We are a registered company (registration no. 19523, Urmia), sign formal contracts, issue valid invoices and keep an office in the city — the starting point for organisations and public bodies that need a legal counterparty.',
                             'Being present in one city for 15 years ties our reputation to our previous projects. Our clients in Urmia know one another; that is the strongest quality guarantee we can offer.']],
                    ['h' => 'What we build',
                     'list' => ['Custom web-based software designed around your exact workflow',
                                'Office automation for paperless correspondence, forms and approvals',
                                'Lightweight ERP systems integrating sales, inventory and finance for mid-sized industries',
                                'Organisational portals and service systems with role-based access',
                                'Android and iOS mobile applications connected to the same core system',
                                'Infrastructure and networking: virtualisation, dedicated servers and office connectivity'],
                     'p' => []],
                    ['h' => 'The structural advantage: software and infrastructure under one roof',
                     'p' => ['Enterprise software has to run somewhere, and this is often where projects stall: the developer blames the server, the hosting company blames the code, and the organisation waits between them. At ServerNet both layers have one accountable owner.',
                             'We operate our own virtualisation cluster. Your software can run on a dedicated server in Iran with regular backups or, when required, remain completely separate from the public internet inside your organisation’s local network.']],
                    ['h' => 'How we work with organisations',
                     'p' => ['We begin with requirements analysis: meetings with the teams involved, documentation of the current process and a precise project scope. We then provide a staged technical and financial proposal. Delivery is incremental so part of the system is in real use from the first months instead of waiting 2 years for a final launch.',
                             'Staff training, Persian documentation and the support period are written into the contract. Source code is delivered to the organisation according to the agreed terms.']],
                ],
                'tr' => [
                    ['h' => 'Geçici ekip değil, gerçek bir şirket',
                     'p' => ['Yazılım piyasasında tek proje için bir araya gelip teslimden sonra bakım sorumluluğu almayan çok sayıda ekip vardır. Biz Urmiye’de 19523 sicil numarasıyla kayıtlı bir şirketiz; resmî sözleşme imzalar, geçerli fatura düzenler ve şehirde ofis bulundururuz. Hukuki bir muhatap arayan kurum ve kamu kuruluşları için başlangıç noktası budur.',
                             'Aynı şehirde 15 yıl bulunmak itibarımızı geçmiş projelerimize bağlar. Urmiye’deki müşterilerimiz birbirini tanır; sunabileceğimiz en güçlü kalite güvencesi budur.']],
                    ['h' => 'Neler geliştiriyoruz',
                     'list' => ['İş akışınıza göre tasarlanmış özel web tabanlı yazılım',
                                'Kâğıtsız yazışma, form ve onaylar için ofis otomasyonu',
                                'Orta ölçekli sanayi için satış, stok ve finansı birleştiren hafif ERP sistemleri',
                                'Rol tabanlı erişime sahip kurum portalları ve hizmet sistemleri',
                                'Aynı merkezi sisteme bağlı Android ve iOS uygulamaları',
                                'Altyapı ve ağ: sanallaştırma, özel sunucular ve ofis bağlantıları'],
                     'p' => []],
                    ['h' => 'Yapısal avantaj: yazılım ve altyapı tek çatı altında',
                     'p' => ['Kurumsal yazılım bir yerde çalışmak zorundadır ve projeler çoğu zaman burada tıkanır: geliştirici sunucuyu, hosting şirketi kodu suçlar; kurum arada bekler. ServerNet’te iki katmanın da sorumlusu aynıdır.',
                             'Kendi sanallaştırma kümemizi işletiyoruz. Yazılımınız İran’daki özel bir sunucuda düzenli yedeklerle çalışabilir veya gerektiğinde genel internetten tamamen ayrılarak kurumunuzun yerel ağında kalabilir.']],
                    ['h' => 'Kurumlarla çalışma sürecimiz',
                     'p' => ['İhtiyaç analiziyle başlarız: ilgili birimlerle toplantı, mevcut sürecin belgelenmesi ve proje kapsamının kesin tanımı. Ardından aşamalı teknik ve mali teklif sunarız. Geliştirme parça parça teslim edilir; böylece nihai açılış için 2 yıl beklemek yerine sistemin bir bölümü ilk aylardan gerçek kullanımda olur.',
                             'Personel eğitimi, Farsça dokümantasyon ve destek süresi sözleşmede açıkça yazılır. Kaynak kod, mutabık kalınan koşullara göre kuruma teslim edilir.']],
                ],
                'ru' => [
                    ['h' => 'Настоящая компания, а не временная команда',
                     'p' => ['На рынке ПО много команд, которые собираются ради одного проекта и после сдачи не отвечают за сопровождение. Мы — зарегистрированная в Урмии компания с регистрационным номером 19523: заключаем официальные договоры, выставляем действительные счета и работаем из офиса в городе. Для организаций и государственных учреждений, которым нужен юридический контрагент, это необходимая отправная точка.',
                             'Работа в одном городе на протяжении 15 лет связывает нашу репутацию с уже выполненными проектами. Наши клиенты в Урмии знают друг друга — это самая сильная гарантия качества, которую мы можем предложить.']],
                    ['h' => 'Что мы разрабатываем',
                     'list' => ['Заказное веб-программное обеспечение под ваши рабочие процессы',
                                'Автоматизация офиса: безбумажная переписка, формы и согласования',
                                'Лёгкие ERP-системы для средней промышленности: продажи, склад и финансы',
                                'Корпоративные порталы и сервисные системы с ролевым доступом',
                                'Приложения для Android и iOS, подключённые к единой центральной системе',
                                'Инфраструктура и сети: виртуализация, выделенные серверы и связь офисов'],
                     'p' => []],
                    ['h' => 'Структурное преимущество: ПО и инфраструктура в одних руках',
                     'p' => ['Корпоративное ПО должно где-то работать, и именно здесь проекты часто останавливаются: разработчик винит сервер, хостинг — код, а организация ждёт между ними. В ServerNet за оба уровня отвечает одна команда.',
                             'Мы эксплуатируем собственный кластер виртуализации. Система может работать на выделенном сервере в Иране с регулярными резервными копиями или, при необходимости, полностью отдельно от публичного интернета во внутренней сети вашей организации.']],
                    ['h' => 'Как мы работаем с организациями',
                     'p' => ['Начинаем с анализа требований: встречаемся с задействованными подразделениями, документируем текущий процесс и точно определяем объём проекта. Затем предлагаем поэтапный технический и финансовый план. Разработка сдаётся частями, чтобы система использовалась уже в первые месяцы, а не ожидала финального запуска 2 года.',
                             'Обучение сотрудников, документация на персидском языке и срок поддержки закрепляются в договоре. Исходный код передаётся организации на согласованных условиях.']],
                ],
                'az' => [
                    ['h' => 'Müvəqqəti komanda yox, real şirkət',
                     'p' => ['Proqram təminatı bazarında bir layihə üçün toplanıb təhvil verdikdən sonra texniki xidmətə cavabdeh olmayan çoxlu komandalar var. Biz Urmiyada 19523 qeydiyyat nömrəsi ilə fəaliyyət göstərən şirkətik; rəsmi müqavilə bağlayır, etibarlı hesab-faktura təqdim edir və şəhərdə ofis saxlayırıq. Hüquqi tərəfdaş axtaran təşkilat və dövlət qurumları üçün başlanğıc nöqtəsi budur.',
                             'Eyni şəhərdə 15 il fəaliyyət göstərmək nüfuzumuzu əvvəlki layihələrimizə bağlayır. Urmiyadakı müştərilərimiz bir-birini tanıyır; təklif edə biləcəyimiz ən güclü keyfiyyət təminatı budur.']],
                    ['h' => 'Nələr hazırlayırıq',
                     'list' => ['İş axınınıza uyğun hazırlanmış xüsusi veb proqram təminatı',
                                'Kağızsız yazışma, form və təsdiqlər üçün ofis avtomatlaşdırması',
                                'Orta ölçülü sənaye üçün satış, anbar və maliyyəni birləşdirən yüngül ERP sistemləri',
                                'Rol əsaslı girişə malik təşkilati portallar və xidmət sistemləri',
                                'Eyni mərkəzi sistemə qoşulan Android və iOS tətbiqləri',
                                'İnfrastruktur və şəbəkə: virtuallaşdırma, xüsusi serverlər və ofislərarası bağlantı'],
                     'p' => []],
                    ['h' => 'Struktur üstünlüyü: proqram və infrastruktur bir mərkəzdə',
                     'p' => ['Korporativ proqram təminatı haradasa işləməlidir və layihələr çox vaxt məhz burada dayanır: proqramçı serveri, hostinq şirkəti kodu günahlandırır, təşkilat isə arada gözləyir. ServerNet-də hər iki səviyyəyə bir komanda cavabdehdir.',
                             'Öz virtuallaşdırma klasterimizi idarə edirik. Sisteminiz İranda xüsusi serverdə müntəzəm ehtiyat nüsxələrlə işləyə və ya lazım olduqda ümumi internetdən tam ayrılıb təşkilatınızın yerli şəbəkəsində qala bilər.']],
                    ['h' => 'Təşkilatlarla iş prosesimiz',
                     'p' => ['Ehtiyacların təhlili ilə başlayırıq: aidiyyəti bölmələrlə görüşür, mövcud prosesi sənədləşdirir və layihənin əhatəsini dəqiq müəyyənləşdiririk. Sonra mərhələli texniki və maliyyə təklifi təqdim edirik. Sistem hissə-hissə təhvil verilir ki, yekun açılışı 2 il gözləmək əvəzinə ilk aylardan real istifadəyə başlasın.',
                             'İşçi heyətinin təlimi, fars dilində sənədlər və dəstək müddəti müqavilədə açıq göstərilir. Mənbə kodu razılaşdırılmış şərtlərlə təşkilata təhvil verilir.']],
                ],
                'fr' => [
                    ['h' => 'Une véritable société, pas une équipe temporaire',
                     'p' => ['Le marché du logiciel compte de nombreuses équipes constituées pour un seul projet, puis absentes après la livraison. Nous sommes une société enregistrée à Ourmia sous le numéro 19523 : nous signons des contrats officiels, émettons des factures valides et disposons d’un bureau dans la ville. C’est le point de départ pour les organisations et organismes publics qui exigent un interlocuteur juridique.',
                             'Être présente dans la même ville depuis 15 ans lie notre réputation à nos projets passés. Nos clients à Ourmia se connaissent ; c’est la garantie de qualité la plus solide que nous puissions offrir.']],
                    ['h' => 'Ce que nous développons',
                     'list' => ['Logiciels web sur mesure adaptés précisément à vos processus',
                                'Automatisation de bureau pour la correspondance, les formulaires et les validations sans papier',
                                'ERP légers pour les industries de taille moyenne : ventes, stocks et finances',
                                'Portails organisationnels et systèmes de services avec accès par rôles',
                                'Applications Android et iOS connectées au même système central',
                                'Infrastructure et réseau : virtualisation, serveurs dédiés et interconnexion des bureaux'],
                     'p' => []],
                    ['h' => 'Un avantage structurel : logiciel et infrastructure sous un même toit',
                     'p' => ['Un logiciel d’entreprise doit fonctionner quelque part, et c’est souvent là que les projets se bloquent : le développeur accuse le serveur, l’hébergeur accuse le code et l’organisation attend entre les deux. Chez ServerNet, une même équipe répond des deux couches.',
                             'Nous exploitons notre propre cluster de virtualisation. Votre système peut fonctionner sur un serveur dédié en Iran avec des sauvegardes régulières ou, si nécessaire, rester entièrement séparé de l’internet public dans le réseau local de votre organisation.']],
                    ['h' => 'Notre méthode de collaboration avec les organisations',
                     'p' => ['Nous commençons par l’analyse des besoins : réunions avec les services concernés, documentation du processus actuel et définition précise du périmètre. Nous remettons ensuite une proposition technique et financière par étapes. Le développement est livré progressivement pour qu’une partie du système soit réellement utilisée dès les premiers mois, au lieu d’attendre 2 ans une mise en service finale.',
                             'La formation du personnel, la documentation en persan et la période d’assistance sont inscrites au contrat. Le code source est remis à l’organisation selon les conditions convenues.']],
                ],
                'ar' => [
                    ['h' => 'شركة حقيقية وليست فريقاً مؤقتاً',
                     'p' => ['يمتلئ سوق البرمجيات بفرق تجتمع لمشروع واحد ثم لا تتحمل مسؤولية الصيانة بعد التسليم. نحن شركة مسجّلة في أورمية برقم 19523، نوقّع عقوداً رسمية ونصدر فواتير معتمدة ولدينا مكتب في المدينة؛ وهذا هو الأساس للمؤسسات والجهات الحكومية التي تحتاج إلى طرف قانوني واضح.',
                             'إن العمل في مدينة واحدة مدة 15 عاماً يربط سمعتنا بمشروعاتنا السابقة. يعرف عملاؤنا في أورمية بعضهم بعضاً، وهذه أقوى ضمانة جودة يمكننا تقديمها.']],
                    ['h' => 'ما الذي نطوّره',
                     'list' => ['برمجيات ويب مخصّصة مصممة وفق سير العمل الفعلي لديكم',
                                'أتمتة إدارية للمراسلات والنماذج والموافقات دون ورق',
                                'أنظمة ERP خفيفة للصناعات المتوسطة تجمع المبيعات والمخزون والمالية',
                                'بوابات مؤسسية وأنظمة خدمات بصلاحيات وصول حسب الدور',
                                'تطبيقات Android وiOS متصلة بالنظام المركزي نفسه',
                                'البنية التحتية والشبكات: المحاكاة الافتراضية والخوادم المخصصة وربط المكاتب'],
                     'p' => []],
                    ['h' => 'ميزة هيكلية: البرمجيات والبنية التحتية تحت سقف واحد',
                     'p' => ['يجب أن تعمل برمجيات المؤسسات في مكان ما، وغالباً ما تتعطل المشروعات عند هذه النقطة: يحمّل المطوّر الخادم المسؤولية، وتحمّل شركة الاستضافة الشيفرة المسؤولية، وتبقى المؤسسة عالقة بينهما. في ServerNet تتولى جهة واحدة مسؤولية الطبقتين.',
                             'ندير عنقود المحاكاة الافتراضية الخاص بنا. يمكن أن يعمل نظامكم على خادم مخصص داخل إيران مع نسخ احتياطية منتظمة، أو أن يبقى عند الحاجة منفصلاً تماماً عن الإنترنت العام داخل الشبكة المحلية لمؤسستكم.']],
                    ['h' => 'آلية تعاوننا مع المؤسسات',
                     'p' => ['نبدأ بتحليل المتطلبات: نجتمع مع الوحدات المعنية، ونوثّق العملية الحالية، ونحدد نطاق المشروع بدقة. ثم نقدم عرضاً فنياً ومالياً على مراحل. يتم التسليم تدريجياً لكي يدخل جزء من النظام في الاستخدام الحقيقي منذ الأشهر الأولى، بدلاً من أن تنتظر المؤسسة عامين كاملين (2) للإطلاق النهائي.',
                             'ينص العقد على تدريب الموظفين والتوثيق باللغة الفارسية وفترة الدعم. وتُسلّم الشيفرة المصدرية إلى المؤسسة وفق الشروط المتفق عليها.']],
                ],
            ],
            'faq' => [
                'en' => [
                    ['q' => 'Can you take part in government projects and tenders?', 'a' => 'Yes. We have a registered legal entity, contract history and the ability to issue official documents, and we participate in provincial tenders.'],
                    ['q' => 'Can you maintain or rewrite our legacy software?', 'a' => 'We begin with a technical assessment. If maintenance is viable, we maintain it; otherwise we rewrite it in stages, migrate the data and keep the organisation operating.'],
                    ['q' => 'Do you only serve Urmia?', 'a' => 'Urmia is our base, but we work across West Azerbaijan and on national projects. On-site deployment and training are available throughout the province.'],
                    ['q' => 'How is custom software priced?', 'a' => 'After requirements analysis, we provide a staged financial proposal. Organisational projects generally start at several tens of millions of tomans, with each stage delivered and settled separately.'],
                ],
                'tr' => [
                    ['q' => 'Kamu projelerine ve ihalelere katılabiliyor musunuz?', 'a' => 'Evet. Kayıtlı tüzel kişiliğimiz, sözleşme geçmişimiz ve resmî belge düzenleme yeteneğimiz var; il ihalelerine katılıyoruz.'],
                    ['q' => 'Eski yazılımımızı bakımda tutabilir veya yeniden yazabilir misiniz?', 'a' => 'Teknik değerlendirmeyle başlarız. Bakım uygunsa sürdürürüz; değilse verileri taşıyarak aşamalı biçimde yeniden yazar ve kurumun çalışmasını kesmeyiz.'],
                    ['q' => 'Yalnızca Urmiye’ye mi hizmet veriyorsunuz?', 'a' => 'Merkezimiz Urmiye’dir; Batı Azerbaycan’ın tamamında ve ülke çapındaki projelerde çalışıyoruz. İl genelinde yerinde kurulum ve eğitim sağlıyoruz.'],
                    ['q' => 'Özel yazılım nasıl fiyatlandırılır?', 'a' => 'İhtiyaç analizinden sonra aşamalı bir mali teklif sunarız. Kurumsal projeler genelde birkaç on milyon tümenden başlar; her aşama ayrı teslim edilir ve ödenir.'],
                ],
                'ru' => [
                    ['q' => 'Вы участвуете в государственных проектах и тендерах?', 'a' => 'Да. У нас есть зарегистрированное юридическое лицо, договорная история и возможность оформлять официальные документы; мы участвуем в областных тендерах.'],
                    ['q' => 'Вы можете сопровождать или переписать наше устаревшее ПО?', 'a' => 'Сначала проводим техническую оценку. Если сопровождение целесообразно, продолжаем его; иначе поэтапно переписываем систему, переносим данные и не останавливаем работу организации.'],
                    ['q' => 'Вы работаете только в Урмии?', 'a' => 'Урмия — наша база, но мы работаем по всему Западному Азербайджану и над общенациональными проектами. Выездное внедрение и обучение доступны по всей провинции.'],
                    ['q' => 'Как рассчитывается стоимость заказного ПО?', 'a' => 'После анализа требований мы предоставляем поэтапное финансовое предложение. Организационные проекты обычно начинаются с нескольких десятков миллионов томанов; каждый этап сдаётся и оплачивается отдельно.'],
                ],
                'az' => [
                    ['q' => 'Dövlət layihələri və tenderlərdə iştirak edirsiniz?', 'a' => 'Bəli. Qeydiyyatdan keçmiş hüquqi şəxs, müqavilə tarixçəsi və rəsmi sənəd təqdim etmək imkanımız var; əyalət tenderlərində iştirak edirik.'],
                    ['q' => 'Köhnə proqramımızı dəstəkləyə və ya yenidən yaza bilərsiniz?', 'a' => 'Əvvəlcə texniki qiymətləndirmə aparırıq. Dəstək məqsədəuyğundursa davam etdiririk; əks halda məlumatları köçürərək sistemi mərhələlərlə yenidən yazır və təşkilatın işini dayandırmırıq.'],
                    ['q' => 'Yalnız Urmiyada xidmət göstərirsiniz?', 'a' => 'Mərkəzimiz Urmiyadır, lakin bütün Qərbi Azərbaycan üzrə və ölkə miqyaslı layihələrdə işləyirik. Əyalət boyu yerində quraşdırma və təlim təqdim edirik.'],
                    ['q' => 'Xüsusi proqram təminatının qiyməti necə hesablanır?', 'a' => 'Ehtiyacların təhlilindən sonra mərhələli maliyyə təklifi veririk. Təşkilati layihələr adətən bir neçə on milyon tüməndən başlayır; hər mərhələ ayrıca təhvil verilir və hesablaşır.'],
                ],
                'fr' => [
                    ['q' => 'Participez-vous aux projets publics et aux appels d’offres ?', 'a' => 'Oui. Nous disposons d’une personnalité juridique enregistrée, d’un historique contractuel et de la capacité à émettre des documents officiels ; nous participons aux appels d’offres provinciaux.'],
                    ['q' => 'Pouvez-vous maintenir ou réécrire notre ancien logiciel ?', 'a' => 'Nous commençons par une évaluation technique. Si la maintenance est viable, nous la poursuivons ; sinon nous réécrivons le système par étapes, migrons les données et maintenons l’activité de l’organisation.'],
                    ['q' => 'Intervenez-vous uniquement à Ourmia ?', 'a' => 'Ourmia est notre base, mais nous travaillons dans tout l’Azerbaïdjan occidental et sur des projets nationaux. Le déploiement et la formation sur site sont disponibles dans toute la province.'],
                    ['q' => 'Comment le logiciel sur mesure est-il facturé ?', 'a' => 'Après l’analyse des besoins, nous remettons une proposition financière par étapes. Les projets organisationnels commencent généralement à plusieurs dizaines de millions de tomans ; chaque étape est livrée et réglée séparément.'],
                ],
                'ar' => [
                    ['q' => 'هل تشاركون في المشروعات الحكومية والمناقصات؟', 'a' => 'نعم. لدينا شخصية قانونية مسجّلة وسجل تعاقدي وقدرة على إصدار مستندات رسمية، ونشارك في المناقصات الإقليمية.'],
                    ['q' => 'هل يمكنكم صيانة برمجياتنا القديمة أو إعادة كتابتها؟', 'a' => 'نبدأ بتقييم فني. إذا كانت الصيانة مجدية نواصلها، وإلا نعيد كتابة النظام على مراحل وننقل البيانات مع إبقاء المؤسسة قيد العمل.'],
                    ['q' => 'هل تقدمون خدماتكم في أورمية فقط؟', 'a' => 'أورمية هي مقرنا، لكننا نعمل في أنحاء أذربيجان الغربية وفي مشروعات على مستوى البلاد. ويتوفر التنفيذ والتدريب حضورياً في جميع أنحاء الإقليم.'],
                    ['q' => 'كيف تُحسب تكلفة البرمجيات المخصّصة؟', 'a' => 'بعد تحليل المتطلبات نقدم عرضاً مالياً على مراحل. تبدأ المشروعات المؤسسية عادة من عدة عشرات من ملايين التومان، ويُسلّم كل جزء ويُسوّى على حدة.'],
                ],
            ],
        ],

        'office-automation' => [
            'title' => [
                'en' => 'Office Automation in Urmia | Paperless Workflows — ServerNet',
                'tr' => 'Urmiye’de Ofis Otomasyonu | Kâğıtsız Süreçler — ServerNet',
                'ru' => 'Автоматизация офиса в Урмии | Безбумажные процессы — ServerNet',
                'az' => 'Urmiyada ofis avtomatlaşdırılması | Kağızsız proseslər — ServerNet',
                'fr' => 'Automatisation de bureau à Ourmia | Processus sans papier — ServerNet',
                'ar' => 'أتمتة المكاتب في أرومية | سير عمل بلا ورق — ServerNet',
            ],
            'desc'  => [
                'en' => 'Office automation deployment in Urmia: correspondence workflow, e-forms and document archive, with on-site training by a local team.',
                'tr' => 'Urmiye’de ofis otomasyonu kurulumu: yazışma akışı, e-formlar ve belge arşivi; yerel ekipten yerinde eğitimle.',
                'ru' => 'Внедрение автоматизации офиса в Урмии: документооборот, электронные формы и архив документов с очным обучением от местной команды.',
                'az' => 'Urmiyada ofis avtomatlaşdırılmasının tətbiqi: yazışma axını, elektron formalar və sənəd arxivi, yerli komandanın yerində təlimi ilə.',
                'fr' => 'Déploiement d’une automatisation de bureau à Ourmia : circuit du courrier, formulaires électroniques et archives documentaires, avec formation sur site par une équipe locale.',
                'ar' => 'نشر أتمتة المكاتب في أرومية: سير المراسلات والنماذج الإلكترونية وأرشيف المستندات، مع تدريب حضوري يقدمه فريق محلي.',
            ],
            'h1'    => [
                'en' => 'Office Automation in Urmia',
                'tr' => 'Urmiye’de Ofis Otomasyonu',
                'ru' => 'Автоматизация офиса в Урмии',
                'az' => 'Urmiyada ofis avtomatlaşdırılması',
                'fr' => 'Automatisation de bureau à Ourmia',
                'ar' => 'أتمتة المكاتب في أرومية',
            ],
            'lead'  => [
                'en' => 'Every letter that moves through your organisation gets lost once, waits for a signature, and needs a copy filed. Office automation makes that cycle electronic — and we deploy it in Urmia, with hands-on staff training and on-site support.',
                'tr' => 'Kurumunuzda dolaşan her evrak bir yerde kaybolur, bir imza bekler ve bir kopyası dosyalanmak zorunda kalır. Ofis otomasyonu bu döngüyü elektronik hale getirir — biz de bunu Urmiye’de, birebir personel eğitimi ve yerinde destekle kurarız.',
                'ru' => 'Каждое письмо, которое проходит через вашу организацию, однажды теряется, ждёт подписи и требует архивной копии. Автоматизация переводит этот цикл в электронный вид — мы внедряем её в Урмии с очным обучением сотрудников и поддержкой на месте.',
                'az' => 'Təşkilatınızda əl-əl gəzən hər sənəd bir yerdə itir, imza gözləyir və bir nüsxəsi arxivə qoyulmalıdır. Ofis avtomatlaşdırılması bu dövrü elektronlaşdırır — biz onu Urmiyada əməkdaşların əyani təlimi və yerində dəstəklə tətbiq edirik.',
                'fr' => 'Chaque courrier qui circule dans votre organisation finit par se perdre, attendre une signature et exiger une copie classée. L’automatisation rend ce cycle électronique — nous la déployons à Ourmia avec formation pratique du personnel et assistance sur site.',
                'ar' => 'كل رسالة تتنقل داخل مؤسستك قد تضيع في مرحلة ما، وتنتظر توقيعاً، وتحتاج إلى نسخة للأرشفة. تحوّل أتمتة المكاتب هذه الدورة إلى مسار إلكتروني — ونحن ننشرها في أرومية مع تدريب عملي للموظفين ودعم في الموقع.',
            ],
            'sections' => [
                'en' => [
                    ['h' => 'What exactly does office automation change?',
                     'p' => ['The registry no longer relies on a handwritten ledger: incoming mail is scanned and numbered, sent to the manager’s inbox, routed with one click and tracked through a complete history. Nothing gets lost “on a desk” because there is no paper desk.',
                            'Internal forms — leave, travel, procurement and petty cash — become electronic and follow their approval paths automatically. A manager can see what is waiting, where and with whom; a report that once took a day to assemble is now available at a glance.']],
                    ['h' => 'Why local deployment matters',
                     'p' => ['Automation is not software that can simply be installed and left behind — it is an organisational behaviour change. Staff who have worked with paper for twenty years need in-person training, processes configured around their real organisation, and someone beside them during the first week. Our team is in Urmia, so deployment, training and troubleshooting happen face to face rather than through tickets.',
                            'For organisations with security requirements, the system can run entirely on a server inside the organisation or on our dedicated infrastructure in Iran, without dependence on an external service.']],
                    ['h' => 'Our deployment path',
                     'list' => ['Discovery: document the current flow of correspondence and forms in your organisation',
                                'Configuration: organisational chart, access levels, routing and approval paths',
                                'Migration: bring the archive and active documents into the electronic repository',
                                'Training: separate on-site sessions for registry staff, managers and users by role',
                                'Adoption: intensive support during the first month and a process review after deployment'],
                     'p' => []],
                    ['h' => 'Which organisations is it suitable for?',
                     'p' => ['Manufacturing and trading companies with roughly ten or more employees, engineering offices, trade associations, schools and training centres, and healthcare organisations. If ten letters and forms move through your organisation each day, automation can repay its cost through time saved within a few months.']],
                ],
                'tr' => [
                    ['h' => 'Ofis otomasyonu tam olarak neyi değiştirir?',
                     'p' => ['Evrak kayıt birimi artık elle tutulan deftere bağlı değildir: gelen yazı taranır, numaralanır, yöneticinin gelen kutusuna gider, tek tıkla havale edilir ve tüm geçmişi izlenir. Kâğıt masa olmadığı için hiçbir evrak “masanın üzerinde” kaybolmaz.',
                            'İzin, görevlendirme, satın alma ve avans gibi iç formlar elektronikleşir ve onay yollarını otomatik izler. Yönetici neyin nerede ve kimde beklediğini görür; eskiden bir gün süren rapor artık tek bakışta hazırdır.']],
                    ['h' => 'Yerinde kurulum neden önemlidir?',
                     'p' => ['Otomasyon kurulup bırakılacak bir yazılım değil, kurumsal bir davranış değişimidir. Yirmi yıldır kâğıtla çalışan personelin yüz yüze eğitime, gerçek kuruma göre ayarlanmış süreçlere ve ilk hafta yanında birine ihtiyacı vardır. Ekibimiz Urmiye’dedir; kurulum, eğitim ve sorun giderme tıkla değil, yüz yüze yapılır.',
                            'Güvenlik gereksinimi olan kurumlarda sistem tamamen kurum içindeki bir sunucuda ya da İran’daki özel altyapımızda, dış bir servise bağımlı olmadan çalışabilir.']],
                    ['h' => 'Kurulum yolumuz',
                     'list' => ['Keşif: kurumunuzdaki mevcut yazışma ve form akışlarını belgeleme',
                                'Yapılandırma: organizasyon şeması, erişim seviyeleri, havale ve onay yolları',
                                'Geçiş: arşivi ve aktif belgeleri elektronik depoya aktarma',
                                'Eğitim: evrak birimi, yöneticiler ve kullanıcılar için role göre ayrı yerinde oturumlar',
                                'Benimseme: ilk ay yoğun destek ve kurulum sonrası süreç incelemesi'],
                     'p' => []],
                    ['h' => 'Hangi kurumlara uygundur?',
                     'p' => ['Yaklaşık on ve üzeri çalışanı olan üretim ve ticaret şirketleri, teknik ve mühendislik ofisleri, meslek birlikleri, okullar ve eğitim merkezleri ile sağlık kuruluşları. Kurumunuzda günde on yazı ve form dolaşıyorsa otomasyon, birkaç ay içinde zaman tasarrufuyla maliyetini karşılayabilir.']],
                ],
                'ru' => [
                    ['h' => 'Что именно меняет автоматизация офиса?',
                     'p' => ['Канцелярия больше не зависит от рукописного журнала: входящее письмо сканируется и нумеруется, попадает в кабинет руководителя, одним нажатием направляется исполнителю, а вся история остаётся доступной. Ничто не теряется «на столе», потому что бумажного стола больше нет.',
                            'Внутренние формы — отпуск, командировка, закупка и подотчётные расходы — становятся электронными и автоматически проходят заданные маршруты согласования. Руководитель видит, что, где и у кого ожидает; отчёт, на сбор которого уходил день, теперь доступен с одного взгляда.']],
                    ['h' => 'Почему важно локальное внедрение?',
                     'p' => ['Автоматизация — не программа, которую достаточно установить и оставить, а изменение организационного поведения. Сотрудникам, двадцать лет работавшим с бумагой, нужны очное обучение, настройка процессов под реальную организацию и специалист рядом в первую неделю. Наша команда находится в Урмии, поэтому внедрение, обучение и устранение проблем проходят лично, а не через заявки.',
                            'Для организаций с особыми требованиями безопасности система может полностью работать на сервере внутри организации или на нашей выделенной инфраструктуре в Иране без зависимости от внешнего сервиса.']],
                    ['h' => 'Этапы нашего внедрения',
                     'list' => ['Изучение: документирование текущего движения корреспонденции и форм в организации',
                                'Настройка: организационная структура, уровни доступа, маршруты передачи и согласования',
                                'Миграция: перенос архива и текущих документов в электронное хранилище',
                                'Обучение: отдельные очные занятия для канцелярии, руководителей и пользователей по ролям',
                                'Сопровождение: интенсивная поддержка в первый месяц и пересмотр процессов после внедрения'],
                     'p' => []],
                    ['h' => 'Каким организациям это подходит?',
                     'p' => ['Производственным и торговым компаниям примерно от десяти сотрудников, инженерным бюро, профессиональным объединениям, школам и учебным центрам, а также медицинским организациям. Если ежедневно у вас перемещается десять писем и форм, автоматизация может окупиться за несколько месяцев благодаря экономии времени.']],
                ],
                'az' => [
                    ['h' => 'Ofis avtomatlaşdırılması dəqiq nəyi dəyişir?',
                     'p' => ['Kargüzarlıq artıq əl ilə aparılan qeyd dəftərindən asılı olmur: daxil olan məktub skan edilir və nömrələnir, rəhbərin kabinetinə düşür, bir kliklə icraçıya yönləndirilir və bütün tarixçəsi izlənir. Kağız masa olmadığı üçün heç bir sənəd “masanın üstündə” itmir.',
                            'Məzuniyyət, ezamiyyət, satınalma və xırda xərc kimi daxili formalar elektronlaşır və təsdiq marşrutlarını avtomatik keçir. Rəhbər nəyin harada və kimdə gözlədiyini görür; əvvəllər bir gün çəkən hesabat indi bir baxışda hazırdır.']],
                    ['h' => 'Yerli tətbiq niyə vacibdir?',
                     'p' => ['Avtomatlaşdırma quraşdırılıb unudulan proqram deyil, təşkilati davranış dəyişikliyidir. İyirmi il kağızla işləmiş əməkdaşlara əyani təlim, real təşkilata uyğun qurulmuş proseslər və ilk həftə yanlarında mütəxəssis lazımdır. Komandamız Urmiyadadır; tətbiq, təlim və nasazlıqların aradan qaldırılması sorğu ilə deyil, üzbəüz aparılır.',
                            'Təhlükəsizlik tələbləri olan təşkilatlarda sistem xarici xidmətdən asılı olmadan tamamilə təşkilat daxilindəki serverdə və ya İrandakı ayrılmış infrastrukturumuzda işləyə bilər.']],
                    ['h' => 'Tətbiq mərhələlərimiz',
                     'list' => ['Tanışlıq: təşkilatınızdakı mövcud yazışma və forma axınlarının sənədləşdirilməsi',
                                'Konfiqurasiya: təşkilati struktur, giriş səviyyələri, yönləndirmə və təsdiq marşrutları',
                                'Miqrasiya: arxiv və cari sənədlərin elektron anbara köçürülməsi',
                                'Təlim: kargüzarlıq, rəhbərlər və istifadəçilər üçün rollara görə ayrı əyani sessiyalar',
                                'Müşayiət: ilk ay intensiv dəstək və tətbiqdən sonra proseslərin yenidən nəzərdən keçirilməsi'],
                     'p' => []],
                    ['h' => 'Hansı təşkilatlar üçün uyğundur?',
                     'p' => ['Təxminən on və daha çox əməkdaşı olan istehsal və ticarət şirkətləri, texniki və mühəndislik ofisləri, peşə birlikləri, məktəblər və təlim mərkəzləri, eləcə də səhiyyə təşkilatları üçün. Təşkilatınızda gündə on məktub və forma hərəkət edirsə, avtomatlaşdırma vaxt qənaəti ilə bir neçə aya xərcini ödəyə bilər.']],
                ],
                'fr' => [
                    ['h' => 'Que change exactement l’automatisation de bureau ?',
                     'p' => ['Le secrétariat ne dépend plus d’un registre manuscrit : le courrier entrant est numérisé et numéroté, envoyé dans la boîte du responsable, attribué en un clic et suivi avec tout son historique. Rien ne se perd « sur un bureau », puisqu’il n’y a plus de pile de papier.',
                            'Les formulaires internes — congés, missions, achats et avances — deviennent électroniques et suivent automatiquement leurs circuits d’approbation. Le responsable voit ce qui attend, où et chez qui ; un rapport qui demandait une journée de collecte est désormais disponible d’un coup d’œil.']],
                    ['h' => 'Pourquoi le déploiement local est-il important ?',
                     'p' => ['L’automatisation n’est pas un logiciel que l’on installe avant de repartir : c’est un changement de comportement organisationnel. Des équipes habituées au papier depuis vingt ans ont besoin d’une formation en personne, de processus adaptés à leur organisation réelle et d’un spécialiste à leurs côtés la première semaine. Notre équipe est à Ourmia : déploiement, formation et dépannage se font sur place, pas par tickets.',
                            'Pour les organisations soumises à des exigences de sécurité, le système peut fonctionner entièrement sur un serveur interne ou sur notre infrastructure dédiée en Iran, sans dépendre d’un service externe.']],
                    ['h' => 'Notre parcours de déploiement',
                     'list' => ['Découverte : documenter les circuits actuels du courrier et des formulaires dans votre organisation',
                                'Configuration : organigramme, niveaux d’accès, circuits d’attribution et d’approbation',
                                'Migration : transférer les archives et les documents actifs vers le dépôt électronique',
                                'Formation : sessions distinctes sur site pour le secrétariat, les responsables et les utilisateurs selon leur rôle',
                                'Adoption : assistance intensive le premier mois et révision des processus après le déploiement'],
                     'p' => []],
                    ['h' => 'À quelles organisations cela convient-il ?',
                     'p' => ['Aux entreprises industrielles et commerciales d’une dizaine de salariés ou plus, aux bureaux techniques et d’ingénierie, aux organisations professionnelles, aux écoles et centres de formation, ainsi qu’aux établissements de santé. Si dix courriers et formulaires circulent chaque jour, l’automatisation peut s’amortir en quelques mois grâce au temps gagné.']],
                ],
                'ar' => [
                    ['h' => 'ما الذي تغيّره أتمتة المكاتب تحديداً؟',
                     'p' => ['لم يعد قسم المراسلات يعتمد على سجل يدوي: تُمسح الرسالة الواردة ضوئياً وتُرقّم، ثم تصل إلى صندوق المدير، وتُحال بنقرة واحدة، مع بقاء سجلها الكامل قابلاً للتتبع. لا تضيع أي رسالة «على المكتب» لأن كومة الورق لم تعد موجودة.',
                            'تتحول النماذج الداخلية — الإجازات والمهمات والمشتريات والعهد النثرية — إلى نماذج إلكترونية وتسلك مسارات اعتمادها تلقائياً. يرى المدير ما الذي ينتظر وأين ولدى من؛ والتقرير الذي كان جمعه يستغرق يوماً أصبح متاحاً بنظرة واحدة.']],
                    ['h' => 'لماذا يهم النشر المحلي؟',
                     'p' => ['الأتمتة ليست برنامجاً يُثبّت ثم يُترك، بل تغيير في سلوك المؤسسة. الموظفون الذين عملوا بالورق عشرين عاماً يحتاجون إلى تدريب حضوري، وإعداد العمليات وفق واقع مؤسستهم، ووجود مختص بجانبهم في الأسبوع الأول. فريقنا موجود في أرومية، لذلك يجري النشر والتدريب وحل المشكلات وجهاً لوجه لا عبر التذاكر.',
                            'بالنسبة إلى المؤسسات ذات المتطلبات الأمنية، يمكن للنظام أن يعمل بالكامل على خادم داخل المؤسسة أو على بنيتنا التحتية المخصصة في إيران، من دون الاعتماد على خدمة خارجية.']],
                    ['h' => 'مسار النشر لدينا',
                     'list' => ['الاستكشاف: توثيق المسار الحالي للمراسلات والنماذج في مؤسستك',
                                'الإعداد: الهيكل التنظيمي ومستويات الوصول ومسارات الإحالة والاعتماد',
                                'الترحيل: نقل الأرشيف والمستندات الجارية إلى المستودع الإلكتروني',
                                'التدريب: جلسات حضورية منفصلة لقسم المراسلات والمديرين والمستخدمين بحسب الدور',
                                'التبنّي: دعم مكثف في الشهر الأول ومراجعة العمليات بعد النشر'],
                     'p' => []],
                    ['h' => 'لأي مؤسسات يناسب؟',
                     'p' => ['يناسب شركات التصنيع والتجارة التي تضم نحو عشرة موظفين أو أكثر، والمكاتب الفنية والهندسية، والاتحادات المهنية، والمدارس ومراكز التدريب، والمؤسسات الصحية. إذا كانت عشر رسائل ونماذج تنتقل يومياً داخل مؤسستك، فيمكن للأتمتة أن تسترد تكلفتها خلال بضعة أشهر بفضل الوقت الموفر.']],
                ],
            ],
            'faq' => [
                'en' => [
                    ['q' => 'How long does deployment take?', 'a' => 'For small and mid-size organisations, usually 2–6 weeks including configuration, archive migration and training. Larger organisations are phased.'],
                    ['q' => 'Where is our data stored?', 'a' => 'Your choice: on a server inside your organisation, or on a dedicated ServerNet server in Iran with daily backups. Either way the data is yours, with full export.'],
                    ['q' => 'Does it integrate with our current accounting software?', 'a' => 'We assess that in the initial analysis; common packages have established data-exchange paths, and we can build a dedicated interface when needed.'],
                    ['q' => 'What if staff do not cooperate?', 'a' => 'That is the most common risk. Role-based training and starting with frequent processes are the remedy. We phase deployment so employees feel the convenience from the first week, not the complexity.'],
                ],
                'tr' => [
                    ['q' => 'Kurulum ne kadar sürer?', 'a' => 'Küçük ve orta ölçekli kurumlarda yapılandırma, arşiv geçişi ve eğitim dahil genellikle 2–6 hafta sürer. Daha büyük kurumlar aşamalara ayrılır.'],
                    ['q' => 'Verilerimiz nerede saklanır?', 'a' => 'Tercihinize göre kurum içindeki bir sunucuda ya da İran’daki özel bir ServerNet sunucusunda, günlük yedeklerle. Her durumda veri sizindir ve tam dışa aktarım yapılır.'],
                    ['q' => 'Mevcut muhasebe yazılımımızla entegre olur mu?', 'a' => 'İlk analizde değerlendiririz; yaygın paketler için bilinen veri alışverişi yolları vardır, gerekirse özel bir arayüz geliştiririz.'],
                    ['q' => 'Personel iş birliği yapmazsa ne olur?', 'a' => 'En yaygın risk budur. Çözümü role göre eğitim ve sık kullanılan süreçlerden başlamaktır. Kurulumu, çalışan ilk haftadan karmaşıklığı değil kolaylığı görecek şekilde aşamalandırırız.'],
                ],
                'ru' => [
                    ['q' => 'Сколько занимает внедрение?', 'a' => 'Для малых и средних организаций обычно 2–6 недель, включая настройку, перенос архива и обучение. Более крупные организации внедряются поэтапно.'],
                    ['q' => 'Где хранятся наши данные?', 'a' => 'На ваш выбор: на сервере внутри организации или на выделенном сервере ServerNet в Иране с ежедневными резервными копиями. В обоих случаях данные принадлежат вам и доступны для полного экспорта.'],
                    ['q' => 'Система интегрируется с нашей бухгалтерской программой?', 'a' => 'Мы проверяем это во время первичного анализа; для распространённых программ есть известные пути обмена данными, а при необходимости мы разрабатываем отдельный интерфейс.'],
                    ['q' => 'Что делать, если сотрудники не будут сотрудничать?', 'a' => 'Это самый частый риск. Его снижают обучение по ролям и начало с самых частых процессов. Мы делим внедрение на этапы так, чтобы сотрудники с первой недели почувствовали удобство, а не сложность.'],
                ],
                'az' => [
                    ['q' => 'Tətbiq nə qədər vaxt aparır?', 'a' => 'Kiçik və orta təşkilatlarda konfiqurasiya, arxivin köçürülməsi və təlim daxil olmaqla adətən 2–6 həftə. Daha böyük təşkilatlarda iş mərhələlərlə aparılır.'],
                    ['q' => 'Məlumatlarımız harada saxlanılır?', 'a' => 'Seçiminizə görə təşkilat daxilindəki serverdə və ya İrandakı ayrılmış ServerNet serverində, gündəlik ehtiyat nüsxələrlə. Hər iki halda məlumat sizindir və tam ixrac edilə bilər.'],
                    ['q' => 'Mövcud mühasibat proqramımızla inteqrasiya olunurmu?', 'a' => 'İlkin təhlildə bunu yoxlayırıq; geniş yayılmış proqramlar üçün məlum məlumat mübadiləsi yolları var, lazım gəldikdə ayrıca interfeys hazırlayırıq.'],
                    ['q' => 'Əməkdaşlar əməkdaşlıq etməsələr nə baş verər?', 'a' => 'Ən çox rast gəlinən risk budur. Çarəsi rol əsaslı təlim və tez-tez işlənən proseslərdən başlamaqdır. Tətbiqi elə mərhələləndiririk ki, əməkdaş ilk həftədən mürəkkəbliyi deyil, rahatlığı görsün.'],
                ],
                'fr' => [
                    ['q' => 'Combien de temps dure le déploiement ?', 'a' => 'Pour les petites et moyennes organisations, généralement 2–6 semaines, configuration, migration des archives et formation comprises. Les structures plus grandes sont traitées par étapes.'],
                    ['q' => 'Où nos données sont-elles stockées ?', 'a' => 'Au choix : sur un serveur dans votre organisation ou sur un serveur ServerNet dédié en Iran avec des sauvegardes quotidiennes. Dans les deux cas, les données vous appartiennent et sont entièrement exportables.'],
                    ['q' => 'Le système s’intègre-t-il à notre logiciel comptable actuel ?', 'a' => 'Nous le vérifions lors de l’analyse initiale ; les logiciels courants disposent de voies d’échange connues et nous développons une interface dédiée si nécessaire.'],
                    ['q' => 'Que se passe-t-il si le personnel ne coopère pas ?', 'a' => 'C’est le risque le plus courant. La réponse consiste à former par rôle et à commencer par les processus fréquents. Nous déployons par étapes pour que le personnel ressente la facilité dès la première semaine, et non la complexité.'],
                ],
                'ar' => [
                    ['q' => 'كم يستغرق النشر؟', 'a' => 'يستغرق عادة 2–6 أسابيع للمؤسسات الصغيرة والمتوسطة، بما في ذلك الإعداد وترحيل الأرشيف والتدريب. ويجري العمل على مراحل في المؤسسات الأكبر.'],
                    ['q' => 'أين تُخزّن بياناتنا؟', 'a' => 'بحسب اختيارك: على خادم داخل مؤسستك، أو على خادم ServerNet مخصص في إيران مع نسخ احتياطية يومية. وفي الحالتين تظل البيانات ملكاً لك مع إمكانية التصدير الكامل.'],
                    ['q' => 'هل يتكامل مع برنامج المحاسبة الحالي لدينا؟', 'a' => 'نقيّم ذلك في التحليل الأولي؛ توجد مسارات معروفة لتبادل البيانات مع البرامج الشائعة، ونطوّر واجهة مخصصة عند الحاجة.'],
                    ['q' => 'ماذا لو لم يتعاون الموظفون؟', 'a' => 'هذا هو الخطر الأكثر شيوعاً. وعلاجه التدريب بحسب الدور والبدء بالعمليات كثيرة الاستخدام. نقسم النشر إلى مراحل ليرى الموظف سهولته منذ الأسبوع الأول لا تعقيده.'],
                ],
            ],
        ],

        'app-development' => [
            'title' => ['en' => 'Mobile App Development in Urmia | Android & iOS — ServerNet', 'tr' => 'Urmiye’de Mobil Uygulama Geliştirme | Android & iOS — ServerNet'],
            'desc'  => ['en' => 'Mobile app design and development in Urmia: store, service and enterprise apps for Android and iOS, with an admin panel and local support.', 'tr' => 'Urmiye’de mobil uygulama tasarımı ve geliştirme: Android ve iOS için mağaza, hizmet ve kurumsal uygulamalar.'],
            'h1'    => ['en' => 'Mobile App Development in Urmia', 'tr' => 'Urmiye’de Mobil Uygulama Geliştirme'],
            'lead'  => ['en' => 'A good app starts with a clear idea, not with code. We first check honestly whether an app is the right tool for your business — and if it is, we build it with the team that has shipped software in Urmia for fifteen years.', 'tr' => 'İyi bir uygulama kodla değil, net bir fikirle başlar. Önce uygulamanın işiniz için doğru araç olup olmadığına dürüstçe bakarız — öyleyse, on beş yıldır Urmiye’de yazılım teslim eden ekiple geliştiririz.'],
            'sections' => [
                'en' => [
                    ['h' => 'App or web app? We tell you honestly',
                     'p' => ['Many businesses pay for a native app when a fast installable web app would deliver the same result at a fraction of the cost. An app is worth it when you need push notifications, offline use, device hardware — or daily-returning customers who should have your icon on their home screen.']],
                    ['h' => 'What we build',
                     'list' => ['Store apps — catalogue, cart, payment, promotions', 'Service and booking apps with order tracking', 'Enterprise apps: the mobile side of your internal systems', 'Distribution apps for field sales teams'],
                     'p' => ['Every app ships with a web admin panel, and Android/iOS come from a single codebase — you do not pay for two apps.']],
                    ['h' => 'The backend is the real product',
                     'p' => ['An app without a live backend is just a shell. Yours runs on ServerNet infrastructure with monitoring and backups — and if your user base grows tenfold, scaling is one phone call, not a crisis. We also handle publishing on Myket, Café Bazaar, Google Play and the App Store.']],
                ],
                'tr' => [
                    ['h' => 'Uygulama mı, web uygulaması mı? Dürüstçe söyleriz',
                     'p' => ['Birçok işletme, kurulabilir hızlı bir web uygulaması aynı işi çok daha ucuza görecekken native uygulamaya para öder. Uygulama; bildirim, çevrimdışı kullanım, cihaz donanımı veya her gün geri dönen müşteriler gerektiğinde anlamlıdır.']],
                    ['h' => 'Neler geliştiriyoruz',
                     'list' => ['Mağaza uygulamaları — katalog, sepet, ödeme, kampanyalar', 'Sipariş takipli hizmet ve randevu uygulamaları', 'Kurumsal uygulamalar: iç sistemlerinizin mobil yüzü', 'Saha satış ekipleri için dağıtım uygulamaları'],
                     'p' => ['Her uygulama web yönetim paneliyle teslim edilir; Android/iOS tek kod tabanından çıkar — iki uygulama parası ödemezsiniz.']],
                    ['h' => 'Asıl ürün backend’dir',
                     'p' => ['Backend’i olmayan uygulama sadece bir kabuktur. Sizinki ServerNet altyapısında, izleme ve yedeklerle çalışır — kullanıcılarınız on katına çıkarsa ölçekleme bir telefon kadar yakındır, kriz değildir.']],
                ],
            ],
            'faq' => [
                'en' => [
                    ['q' => 'What do I need to get started?', 'a' => 'Just a clear description of your business and what users should do in the app. Everything else moves step by step with us.'],
                    ['q' => 'Do you build for iOS too?', 'a' => 'Yes — cross-platform development produces Android and iOS from one codebase.'],
                    ['q' => 'Who handles updates after launch?', 'a' => 'An annual support contract covers bug fixes and OS compatibility; new features are quoted separately.'],
                ],
                'tr' => [
                    ['q' => 'Başlamak için ne gerekir?', 'a' => 'İşinizin ve kullanıcının uygulamada ne yapacağının net bir tarifi yeter. Gerisi birlikte adım adım ilerler.'],
                    ['q' => 'iOS için de geliştiriyor musunuz?', 'a' => 'Evet — çapraz platform geliştirmeyle Android ve iOS tek kod tabanından çıkar.'],
                    ['q' => 'Yayın sonrası güncellemeler kimin sorumluluğunda?', 'a' => 'Yıllık destek sözleşmesi hata düzeltme ve işletim sistemi uyumluluğunu kapsar; yeni özellikler ayrıca fiyatlanır.'],
                ],
            ],
        ],

        'erp' => [
            'title' => ['en' => 'ERP in Urmia | Sales, Inventory & Finance in One System — ServerNet', 'tr' => 'Urmiye’de ERP | Satış, Stok ve Finans Tek Sistemde — ServerNet'],
            'desc'  => ['en' => 'ERP deployment in Urmia for industry and trade: unify sales, inventory, production and finance. Analysis, deployment and training on site.', 'tr' => 'Urmiye’de sanayi ve ticaret için ERP kurulumu: satış, stok, üretim ve finansı tek sistemde birleştirin.'],
            'h1'    => ['en' => 'ERP in Urmia — when spreadsheets stop working', 'tr' => 'Urmiye’de ERP — tablolar artık yetmediğinde'],
            'lead'  => ['en' => 'The sign you need ERP is simple: sales in one file, stock in another, accounts in a third — and none of them agree. ERP turns those islands into one continent, sized for real businesses in West Azerbaijan.', 'tr' => 'ERP ihtiyacının işareti basittir: satış bir dosyada, stok başka dosyada, hesaplar üçüncüsünde — ve hiçbiri birbirini tutmaz. ERP bu adaları tek bir kıtaya dönüştürür.'],
            'sections' => [
                'en' => [
                    ['h' => 'ERP for mid-size companies, not just giants',
                     'p' => ['A fifty-person factory or a trading company with three warehouses has the same pains as a corporation, at a smaller scale — and deserves a solution at that scale. We deploy modularly: start with the most painful area (usually sales and inventory), then add modules once each one settles in. Your organisation never has to change everything overnight.']],
                    ['h' => 'Modules',
                     'list' => ['Sales & customers — quotes, invoices, collections, full history', 'Inventory — live multi-warehouse stock, reorder points, stocktaking', 'Production — bill of materials, planning, cost price', 'Finance — accounting integration and per-product profit', 'Dashboards — today’s sales, critical stock, overdue receivables']],
                    ['h' => 'On-site deployment, your data under your control',
                     'p' => ['We document your real processes at your site in Urmia, adapt the system to them, and stay beside your staff until it sticks. ERP data — cost prices, margins, customer lists — is your most sensitive asset; it runs on a dedicated server in Iran or on your own hardware.']],
                ],
                'tr' => [
                    ['h' => 'Sadece devler için değil, orta ölçek için ERP',
                     'p' => ['Elli kişilik bir fabrika veya üç depolu bir ticaret firması, bir holdingin sancılarını küçük ölçekte yaşar — ve o ölçekte bir çözümü hak eder. Modüler kurarız: en sancılı alandan (genelde satış ve stok) başlar, her modül oturdukça yenisini ekleriz. Kurumunuz hiçbir zaman her şeyi bir gecede değiştirmek zorunda kalmaz.']],
                    ['h' => 'Modüller',
                     'list' => ['Satış ve müşteriler — teklif, fatura, tahsilat, tam geçmiş', 'Stok — çok depolu canlı stok, sipariş noktaları, sayım', 'Üretim — reçete (BOM), planlama, maliyet', 'Finans — muhasebe entegrasyonu, ürün bazlı kâr', 'Paneller — günün satışı, kritik stok, geciken alacaklar']],
                    ['h' => 'Yerinde kurulum, veri sizin kontrolünüzde',
                     'p' => ['Gerçek süreçlerinizi Urmiye’de yerinde belgeler, sistemi onlara uyarlar ve oturana kadar personelinizin yanında kalırız. ERP verisi — maliyetler, marjlar, müşteri listeleri — en hassas varlığınızdır; İran’daki özel bir sunucuda veya kendi donanımınızda çalışır.']],
                ],
            ],
            'faq' => [
                'en' => [
                    ['q' => 'How long does ERP deployment take?', 'a' => 'The first module (usually sales + inventory) takes 1–3 months; later modules go much faster.'],
                    ['q' => 'What happens to our current accounting software?', 'a' => 'It usually stays: the ERP exchanges data with it, so your accountant keeps their tools and double entry disappears.'],
                    ['q' => 'At what size does ERP make sense?', 'a' => 'A practical rule: more than one warehouse, or more than two people entering sales, and month-end numbers that never reconcile.'],
                ],
                'tr' => [
                    ['q' => 'ERP kurulumu ne kadar sürer?', 'a' => 'İlk modül (genelde satış + stok) 1–3 ay sürer; sonraki modüller çok daha hızlıdır.'],
                    ['q' => 'Mevcut muhasebe yazılımımız ne olacak?', 'a' => 'Genelde kalır: ERP onunla veri alışverişi yapar; muhasebeciniz aracını değiştirmez ve çift kayıt ortadan kalkar.'],
                    ['q' => 'ERP hangi ölçekte mantıklı?', 'a' => 'Pratik kural: birden fazla depo veya satışa veri giren ikiden fazla kişi varsa ve ay sonu rakamları bir türlü tutmuyorsa.'],
                ],
            ],
        ],

        'seo' => [
            'title' => [
                'en' => 'SEO in Urmia | First Page of Google for the Local Market — ServerNet',
                'tr' => 'Urmiye’de SEO | Yerel Pazar için Google’da İlk Sayfa — ServerNet',
                'ru' => 'SEO в Урмии | Первая страница Google для местного рынка — ServerNet',
                'az' => 'Urmiyada SEO | Yerli bazar üçün Google-un ilk səhifəsi — ServerNet',
                'fr' => 'SEO à Ourmia | Première page Google sur le marché local — ServerNet',
                'ar' => 'تحسين محركات البحث في أرومية | الصفحة الأولى في Google للسوق المحلي — ServerNet',
            ],
            'desc'  => [
                'en' => 'SEO services in Urmia: local SEO for West Azerbaijan businesses, technical SEO, content and transparent monthly reporting — by a team that ranks with its own methods.',
                'tr' => 'Urmiye’de SEO hizmetleri: Batı Azerbaycan işletmeleri için yerel ve teknik SEO, içerik ve şeffaf aylık raporlama — aynı yöntemleri kendi sitesinde kullanan bir ekipten.',
                'ru' => 'SEO-услуги в Урмии: локальное и техническое SEO, контент и прозрачная ежемесячная отчётность для компаний Западного Азербайджана — от команды, которая применяет эти методы на собственном сайте.',
                'az' => 'Urmiyada SEO xidmətləri: Qərbi Azərbaycan biznesləri üçün yerli və texniki SEO, məzmun və şəffaf aylıq hesabat — öz saytında da eyni üsullarla nəticə qazanan komandadan.',
                'fr' => 'Services SEO à Ourmia : référencement local pour les entreprises d’Azerbaïdjan occidental, SEO technique, contenu et rapports mensuels transparents — par une équipe qui applique ces méthodes à son propre site.',
                'ar' => 'خدمات تحسين محركات البحث في أرومية: SEO محلي وتقني لشركات أذربيجان الغربية، ومحتوى وتقارير شهرية شفافة — من فريق يطبّق الأساليب نفسها على موقعه.',
            ],
            'h1'    => [
                'en' => 'SEO in Urmia',
                'tr' => 'Urmiye’de SEO',
                'ru' => 'SEO в Урмии',
                'az' => 'Urmiyada SEO',
                'fr' => 'SEO à Ourmia',
                'ar' => 'تحسين محركات البحث في أرومية',
            ],
            'lead'  => [
                'en' => 'When a customer in Urmia searches for “price of X in Urmia”, they either find you or your competitor. SEO is the engineering of that moment — and we practise it with the same methods that rank our own site.',
                'tr' => 'Urmiye’de bir müşteri “Urmiye’de X fiyatı” diye arattığında ya sizi bulur ya rakibinizi. SEO o anın mühendisliğidir — ve biz onu kendi sitemizi sıralayan yöntemlerle yaparız.',
                'ru' => 'Когда клиент в Урмии ищет «цена X в Урмии», он находит либо вас, либо вашего конкурента. SEO проектирует именно этот момент — и мы используем те же методы, которые продвигают наш собственный сайт.',
                'az' => 'Urmiyada müştəri “Urmiyada X qiyməti” axtaranda ya sizi, ya da rəqibinizi tapır. SEO həmin anın mühəndisliyidir — biz də öz saytımızı yüksəldən üsullardan istifadə edirik.',
                'fr' => 'Lorsqu’un client à Ourmia recherche « prix de X à Ourmia », il trouve soit votre entreprise, soit un concurrent. Le SEO consiste à concevoir ce moment — avec les mêmes méthodes que nous appliquons à notre propre site.',
                'ar' => 'عندما يبحث عميل في أرومية عن «سعر X في أرومية»، سيجدك أنت أو أحد منافسيك. تحسين محركات البحث هو هندسة تلك اللحظة — ونحن نطبّقه بالأساليب نفسها التي ترتّب موقعنا.',
            ],
            'sections' => [
                'en' => [
                    ['h' => 'Local SEO is different from general SEO',
                     'p' => ['Competing nationally for “web design” is brutal; competing for “web design in Urmia” is winnable because most competitors never built a proper page for it. Local SEO starts by finding the phrases real customers in your city use. Public tools do not always measure their volume accurately, but the people behind those searches are serious buyers.',
                             'We build a dedicated page with real content for every service and target city — not a hundred copies with only the city name changed. Google has recognised and penalised that shortcut for years.']],
                    ['h' => 'The four pillars of our work',
                     'list' => ['Technical SEO — speed, structured schema, clean URLs and crawl-error repair; the foundation that lets content be seen', 'Content — service pages and articles that answer real customer questions in natural language', 'Local authority — credible Iranian profiles, trust signals and natural links from relevant sources', 'Measurement — monthly reports on rankings, traffic and calls; when something fails, we say so and change course'],
                     'p' => []],
                    ['h' => 'We are our own SEO case study',
                     'p' => ['The simplest way to evaluate an SEO company is to see where its own site ranks. ServerNet gains customers through Google search; the page you are reading is part of that system. We use for you the methods we first tested on ourselves — not risky tricks that lift a site for a few months and then send it into a Google penalty.',
                             'Hosting is also our specialty, so the technical layer — server speed, availability and security certificates — that materially affects ranking remains directly under our control.']],
                    ['h' => 'Realistic SEO expectations',
                     'p' => ['Walk away from anyone promising results in one month. SEO usually shows its first signals in months 2–3 and reaches stable results in months 4–6; low-competition local phrases move sooner and highly competitive phrases later. Our contract is monthly, and every month you receive an exact report of what changed — without a long lock-in.']],
                ],
                'tr' => [
                    ['h' => 'Yerel SEO genel SEO’dan farklıdır',
                     'p' => ['Ülke çapında “web tasarım” için yarışmak acımasızdır; “Urmiye’de web tasarım” için yarışmak ise kazanılabilir, çünkü rakiplerin çoğu bunun için doğru bir sayfa bile hazırlamamıştır. Yerel SEO, şehrinizdeki gerçek müşterilerin aradığı ifadeleri bulmakla başlar. Genel araçlar bu aramaların hacmini her zaman doğru ölçmez, fakat arayan kişiler ciddi alıcılardır.',
                             'Her hizmet ve hedef şehir için gerçek içerikli özel bir sayfa kurarız — yalnızca şehir adı değiştirilmiş yüz kopya değil. Google bu kestirme yolu yıllardır tanıyor ve cezalandırıyor.']],
                    ['h' => 'Çalışmamızın dört sütunu',
                     'list' => ['Teknik SEO — hız, yapılandırılmış şema, temiz URL’ler ve tarama hatalarının giderilmesi; içeriğin görünmesini sağlayan temel', 'İçerik — gerçek müşteri sorularına doğal bir dille cevap veren hizmet sayfaları ve yazılar', 'Yerel otorite — güvenilir İran profilleri, güven işaretleri ve ilgili kaynaklardan doğal bağlantılar', 'Ölçüm — sıralama, trafik ve aramalar için aylık raporlar; sonuç vermeyen noktayı dürüstçe söyler ve yön değiştiririz'],
                     'p' => []],
                    ['h' => 'Kendi SEO çalışmamızın örneğiyiz',
                     'p' => ['Bir SEO şirketini değerlendirmenin en kolay yolu kendi sitesinin nerede olduğuna bakmaktır. ServerNet müşterilerini Google aramasından kazanır; okuduğunuz bu sayfa da aynı sistemin parçasıdır. Sizin için kullandığımız yöntemleri önce kendimizde denedik — siteyi birkaç ay yükseltip sonra Google cezasına götüren riskli teknikleri değil.',
                             'Barındırma da uzmanlığımız olduğu için sıralamada önemli payı bulunan teknik katman — sunucu hızı, erişilebilirlik ve güvenlik sertifikaları — doğrudan kontrolümüz altındadır.']],
                    ['h' => 'SEO için gerçekçi beklenti',
                     'p' => ['Bir ayda sonuç sözü verenden uzak durun. SEO genellikle ilk sinyallerini 2–3. ayda, kalıcı sonuçlarını 4–6. ayda verir; düşük rekabetli yerel ifadeler daha erken, yoğun rekabetli ifadeler daha geç ilerler. Sözleşmemiz aylıktır ve her ay neyin değiştiğini açıkça gösteren bir rapor alırsınız — uzun süreli bağlayıcılık yoktur.']],
                ],
                'ru' => [
                    ['h' => 'Локальное SEO отличается от общего',
                     'p' => ['Конкурировать по всей стране по запросу «веб-дизайн» крайне трудно; выиграть по запросу «веб-дизайн в Урмии» реально, потому что большинство конкурентов даже не создали для него полноценную страницу. Локальное SEO начинается с поиска фраз, которыми пользуются реальные клиенты вашего города. Общие инструменты не всегда точно показывают их частотность, но за такими запросами стоят серьёзные покупатели.',
                             'Для каждой услуги и каждого целевого города мы создаём отдельную страницу с реальным содержанием — не сотню копий, где меняется только название города. Google много лет распознаёт и наказывает такой приём.']],
                    ['h' => 'Четыре опоры нашей работы',
                     'list' => ['Техническое SEO — скорость, структурированная схема, чистые URL и устранение ошибок сканирования; основа, без которой контент не виден', 'Контент — страницы услуг и статьи, которые естественным языком отвечают на реальные вопросы клиентов', 'Локальный авторитет — достоверные иранские профили, сигналы доверия и естественные ссылки из релевантных источников', 'Измерение — ежемесячные отчёты по позициям, трафику и звонкам; если что-то не работает, мы честно сообщаем и меняем курс'],
                     'p' => []],
                    ['h' => 'Мы сами — пример нашей SEO-работы',
                     'p' => ['Самый простой способ оценить SEO-компанию — посмотреть, где находится её собственный сайт. ServerNet получает клиентов из поиска Google; страница, которую вы читаете, является частью этой системы. Для вас мы применяем методы, которые сначала испытали на себе, а не рискованные приёмы, поднимающие сайт на несколько месяцев и затем приводящие к санкциям Google.',
                             'Хостинг также является нашей специализацией, поэтому технический слой — скорость сервера, доступность и сертификаты безопасности — заметно влияющий на позиции, остаётся под нашим прямым контролем.']],
                    ['h' => 'Реалистичные ожидания от SEO',
                     'p' => ['Не доверяйте тому, кто обещает результат за один месяц. Первые сигналы SEO обычно появляются на 2–3-м месяце, а устойчивые результаты — к 4–6-му; низкоконкурентные локальные запросы растут быстрее, высококонкурентные — медленнее. Договор продлевается ежемесячно, и каждый месяц вы получаете точный отчёт об изменениях — без длительных обязательств.']],
                ],
                'az' => [
                    ['h' => 'Yerli SEO ümumi SEO-dan fərqlənir',
                     'p' => ['Ölkə üzrə “veb dizayn” sorğusunda rəqabət çox sərtdir; “Urmiyada veb dizayn” sorğusunda isə qalib gəlmək mümkündür, çünki rəqiblərin çoxu bunun üçün düzgün səhifə belə hazırlamayıb. Yerli SEO şəhərinizdəki real müştərilərin axtardığı ifadələri tapmaqla başlayır. Ümumi alətlər həmin sorğuların həcmini həmişə dəqiq göstərmir, amma bu axtarışların arxasında ciddi alıcılar dayanır.',
                             'Hər xidmət və hədəf şəhər üçün real məzmunlu ayrıca səhifə qururuq — yalnız şəhər adı dəyişdirilmiş yüz nüsxə deyil. Google bu üsulu illərdir tanıyır və cəzalandırır.']],
                    ['h' => 'İşimizin dörd dayağı',
                     'list' => ['Texniki SEO — sürət, strukturlaşdırılmış sxem, təmiz URL-lər və axtarış robotlarının xətalarının aradan qaldırılması; məzmunun görünməsi üçün əsas', 'Məzmun — müştərilərin real suallarına təbii dildə cavab verən xidmət səhifələri və məqalələr', 'Yerli nüfuz — etibarlı İran profilləri, güvən göstəriciləri və uyğun mənbələrdən təbii keçidlər', 'Ölçmə — mövqe, trafik və zənglər üzrə aylıq hesabatlar; nəticə verməyən məqamı dürüst deyir və istiqaməti dəyişirik'],
                     'p' => []],
                    ['h' => 'Özümüz SEO işimizin nümunəsiyik',
                     'p' => ['SEO şirkətini qiymətləndirməyin ən sadə yolu onun öz saytının mövqeyinə baxmaqdır. ServerNet müştərilərini Google axtarışından qazanır; oxuduğunuz bu səhifə də həmin sistemin bir hissəsidir. Sizin üçün əvvəlcə öz üzərimizdə sınaqdan keçirdiyimiz üsullardan istifadə edirik — saytı bir neçə aylıq yüksəldib sonra Google cəzasına aparan riskli texnikalardan deyil.',
                             'Hostinq də ixtisasımızdır, buna görə sıralamaya ciddi təsir edən texniki qat — server sürəti, əlçatanlıq və təhlükəsizlik sertifikatları — birbaşa nəzarətimizdə qalır.']],
                    ['h' => 'SEO üçün real gözləntilər',
                     'p' => ['Bir ayda nəticə vəd edəndən uzaq durun. SEO adətən ilk siqnallarını 2–3-cü aylarda, sabit nəticələrini isə 4–6-cı aylarda verir; rəqabəti az yerli sorğular daha tez, yüksək rəqabətli sorğular daha gec irəliləyir. Müqaviləmiz aylıqdır və hər ay nəyin dəyişdiyini dəqiq göstərən hesabat alırsınız — uzunmüddətli öhdəlik yoxdur.']],
                ],
                'fr' => [
                    ['h' => 'Le SEO local diffère du SEO général',
                     'p' => ['Se battre au niveau national sur « création de sites web » est très difficile ; se positionner sur « création de sites web à Ourmia » est réaliste, car la plupart des concurrents n’ont jamais créé de page sérieuse pour cette recherche. Le SEO local commence par identifier les expressions utilisées par les vrais clients de votre ville. Les outils généralistes n’en mesurent pas toujours précisément le volume, mais ces recherches viennent d’acheteurs motivés.',
                             'Nous créons une page dédiée avec un contenu réel pour chaque service et chaque ville ciblée — pas cent copies où seul le nom de la ville change. Google reconnaît et sanctionne ce raccourci depuis des années.']],
                    ['h' => 'Les quatre piliers de notre travail',
                     'list' => ['SEO technique — vitesse, schéma structuré, URL propres et correction des erreurs d’exploration ; la base qui permet au contenu d’être visible', 'Contenu — pages de services et articles qui répondent naturellement aux vraies questions des clients', 'Autorité locale — profils iraniens crédibles, signaux de confiance et liens naturels provenant de sources pertinentes', 'Mesure — rapports mensuels sur les positions, le trafic et les appels ; si une approche ne fonctionne pas, nous le disons et changeons de cap'],
                     'p' => []],
                    ['h' => 'Nous sommes notre propre étude de cas SEO',
                     'p' => ['Le moyen le plus simple d’évaluer une agence SEO est d’observer la position de son propre site. ServerNet acquiert ses clients grâce à la recherche Google ; la page que vous lisez fait partie de ce système. Nous appliquons pour vous les méthodes d’abord testées sur nous-mêmes — pas des techniques risquées qui font monter un site quelques mois avant une pénalité Google.',
                             'L’hébergement est également notre spécialité : la couche technique — vitesse du serveur, disponibilité et certificats de sécurité — qui influence réellement le classement reste directement sous notre contrôle.']],
                    ['h' => 'Des attentes SEO réalistes',
                     'p' => ['Écartez toute personne qui promet des résultats en un mois. Le SEO montre généralement ses premiers signaux aux mois 2–3 et atteint des résultats stables aux mois 4–6 ; les requêtes locales peu concurrentielles progressent plus vite et les expressions très concurrentielles plus lentement. Notre contrat est mensuel et vous recevez chaque mois un rapport exact des changements — sans engagement de longue durée.']],
                ],
                'ar' => [
                    ['h' => 'تحسين الظهور المحلي يختلف عن SEO العام',
                     'p' => ['المنافسة على مستوى البلد على عبارة «تصميم مواقع» شديدة، أما المنافسة على «تصميم مواقع في أرومية» فيمكن الفوز بها، لأن معظم المنافسين لم ينشئوا لها صفحة حقيقية. يبدأ SEO المحلي بمعرفة العبارات التي يبحث بها عملاء مدينتك فعلاً. قد لا تقيس الأدوات العامة حجمها بدقة، لكن من يقف وراء هذه العمليات مشترون جادون.',
                             'نبني صفحة مستقلة بمحتوى حقيقي لكل خدمة ولكل مدينة مستهدفة — لا مئة نسخة لا يتغير فيها سوى اسم المدينة. تعرف Google هذا الأسلوب وتفرض عليه عقوبات منذ سنوات.']],
                    ['h' => 'الركائز الأربع لعملنا',
                     'list' => ['SEO تقني — السرعة والمخطط المنظم وعناوين URL النظيفة وإصلاح أخطاء الزحف؛ وهو الأساس الذي يجعل المحتوى مرئياً', 'المحتوى — صفحات خدمات ومقالات تجيب بلغة طبيعية عن أسئلة العملاء الحقيقية', 'الموثوقية المحلية — ملفات إيرانية موثوقة ومؤشرات ثقة وروابط طبيعية من مصادر ذات صلة', 'القياس — تقارير شهرية عن الترتيب والزيارات والمكالمات؛ وإذا لم تنجح طريقة نوضح ذلك ونغيّر المسار'],
                     'p' => []],
                    ['h' => 'نحن دراسة حالة لعملنا في SEO',
                     'p' => ['أسهل طريقة لتقييم شركة SEO هي معرفة ترتيب موقعها هي. تحصل ServerNet على عملائها من بحث Google، وهذه الصفحة التي تقرؤها جزء من النظام نفسه. نستخدم لك الأساليب التي اختبرناها أولاً على موقعنا — لا تقنيات خطرة ترفع الموقع بضعة أشهر ثم تعرّضه لعقوبة من Google.',
                             'الاستضافة أيضاً من اختصاصنا، لذلك تبقى الطبقة التقنية — سرعة الخادم والتوافر وشهادات الأمان — التي تؤثر فعلياً في الترتيب، تحت سيطرتنا المباشرة.']],
                    ['h' => 'توقعات واقعية من SEO',
                     'p' => ['ابتعد عمن يعد بنتيجة خلال شهر واحد. تظهر إشارات SEO الأولى عادة خلال الشهرين 2–3، وتستقر النتائج خلال الأشهر 4–6؛ وتتقدم العبارات المحلية قليلة المنافسة أسرع من العبارات شديدة المنافسة. عقدنا شهري، وتحصل كل شهر على تقرير دقيق بما تغير — من دون التزام طويل الأجل.']],
                ],
            ],
            'faq' => [
                'en' => [
                    ['q' => 'How much does SEO cost in Urmia?', 'a' => 'Depending on the competition and scope, it starts from a few million tomans per month. After a free site review, we provide an exact figure and a three-month plan.'],
                    ['q' => 'Do you guarantee first-page rankings?', 'a' => 'A ranking guarantee is either ignorance or deception — nobody controls Google. What we guarantee is transparent work and real reporting, and we show you our track record.'],
                    ['q' => 'My site was built by another company. Can you handle its SEO?', 'a' => 'Yes. We first run a technical audit; if the structure has a serious blocker, we honestly explain the repair cost so you can decide with full information.'],
                    ['q' => 'Do you write the content, or do we?', 'a' => 'Both are possible: our content team can write from the information you provide, or we can optimise your own content for SEO. Specialist business knowledge always comes from you.'],
                ],
                'tr' => [
                    ['q' => 'Urmiye’de SEO ne kadar?', 'a' => 'Rekabete ve iş kapsamına göre ayda birkaç milyon tomandan başlar. Ücretsiz site incelemesinden sonra net fiyat ve üç aylık plan sunarız.'],
                    ['q' => 'İlk sayfa garantisi veriyor musunuz?', 'a' => 'Sıralama garantisi ya bilgisizliktir ya aldatmadır — Google kimsenin kontrolünde değildir. Garantimiz şeffaf çalışma ve gerçek raporlamadır; geçmiş sonuçlarımızı da gösteririz.'],
                    ['q' => 'Sitemi başka bir şirket yaptı; SEO’sunu üstlenir misiniz?', 'a' => 'Evet. Önce teknik denetim yaparız; yapı ciddi bir engel oluşturuyorsa bilinçli karar verebilmeniz için düzeltme maliyetini açıkça söyleriz.'],
                    ['q' => 'İçeriği siz mi yazıyorsunuz, biz mi?', 'a' => 'İkisi de mümkündür: içerik ekibimiz sizden aldığı bilgilerle yazar veya sizin içeriğinizi SEO açısından iyileştiririz. İşin uzmanlık bilgisi her zaman sizden gelir.'],
                ],
                'ru' => [
                    ['q' => 'Сколько стоит SEO в Урмии?', 'a' => 'В зависимости от конкуренции и объёма работ стоимость начинается от нескольких миллионов томанов в месяц. После бесплатного аудита сайта мы называем точную сумму и предоставляем план на три месяца.'],
                    ['q' => 'Вы гарантируете выход на первую страницу?', 'a' => 'Гарантия позиции означает либо некомпетентность, либо обман — Google никому не принадлежит. Мы гарантируем прозрачную работу и реальные отчёты и показываем подтверждённые результаты.'],
                    ['q' => 'Мой сайт создан другой компанией. Вы можете заняться его SEO?', 'a' => 'Да. Сначала мы проводим технический аудит; если структура серьёзно мешает продвижению, честно сообщаем стоимость исправления, чтобы вы приняли осознанное решение.'],
                    ['q' => 'Кто пишет контент — вы или мы?', 'a' => 'Возможны оба варианта: наша команда пишет по предоставленной вами информации или оптимизирует ваш контент для SEO. Профессиональные сведения о бизнесе всегда поступают от вас.'],
                ],
                'az' => [
                    ['q' => 'Urmiyada SEO neçəyə başa gəlir?', 'a' => 'Rəqabətə və işin həcminə görə qiymət ayda bir neçə milyon tüməndən başlayır. Pulsuz sayt yoxlamasından sonra dəqiq məbləğ və üç aylıq plan təqdim edirik.'],
                    ['q' => 'İlk səhifə zəmanəti verirsiniz?', 'a' => 'Mövqe zəmanəti ya məlumatsızlıqdır, ya da aldatma — Google heç kimin nəzarətində deyil. Biz şəffaf işə və real hesabatlara zəmanət verir, nəticələrimizi göstəririk.'],
                    ['q' => 'Saytımı başqa şirkət hazırlayıb. Onun SEO-sunu edə bilərsiniz?', 'a' => 'Bəli. Əvvəlcə texniki audit aparırıq; struktur ciddi maneə yaradırsa, məlumatlı qərar verməyiniz üçün düzəlişin qiymətini dürüst şəkildə bildiririk.'],
                    ['q' => 'Məzmunu siz yazırsınız, yoxsa biz?', 'a' => 'Hər iki variant mümkündür: məzmun komandamız verdiyiniz məlumatlarla yazır və ya sizin məzmununuzu SEO üçün optimallaşdırırıq. Biznesə aid ixtisas məlumatı həmişə sizdən gəlir.'],
                ],
                'fr' => [
                    ['q' => 'Combien coûte le SEO à Ourmia ?', 'a' => 'Selon la concurrence et le périmètre, le tarif commence à quelques millions de tomans par mois. Après un audit gratuit du site, nous fournissons un montant précis et un plan sur trois mois.'],
                    ['q' => 'Garantissez-vous la première page ?', 'a' => 'Garantir une position relève de l’ignorance ou de la tromperie — personne ne contrôle Google. Nous garantissons un travail transparent et des rapports réels, et nous présentons nos résultats passés.'],
                    ['q' => 'Mon site a été créé par une autre entreprise. Pouvez-vous prendre en charge son SEO ?', 'a' => 'Oui. Nous commençons par un audit technique ; si la structure constitue un obstacle sérieux, nous expliquons honnêtement le coût des corrections afin que vous décidiez en connaissance de cause.'],
                    ['q' => 'Qui rédige le contenu, vous ou nous ?', 'a' => 'Les deux sont possibles : notre équipe peut rédiger à partir de vos informations ou optimiser votre propre contenu pour le SEO. Les connaissances métier spécialisées viennent toujours de vous.'],
                ],
                'ar' => [
                    ['q' => 'كم تبلغ تكلفة SEO في أرومية؟', 'a' => 'بحسب المنافسة ونطاق العمل تبدأ التكلفة من بضعة ملايين تومان شهرياً. وبعد مراجعة مجانية للموقع نقدم مبلغاً دقيقاً وخطة لثلاثة أشهر.'],
                    ['q' => 'هل تضمنون الوصول إلى الصفحة الأولى؟', 'a' => 'ضمان الترتيب إما جهل أو تضليل — فلا أحد يتحكم في Google. ما نضمنه هو العمل الشفاف والتقارير الحقيقية، مع عرض سجل نتائجنا.'],
                    ['q' => 'أنشأت شركة أخرى موقعي. هل يمكنكم تولي SEO له؟', 'a' => 'نعم. نبدأ بتدقيق تقني؛ وإذا كانت البنية تشكل عائقاً جدياً نوضح تكلفة الإصلاح بصدق لتتخذ قراراً على معرفة كاملة.'],
                    ['q' => 'من يكتب المحتوى، أنتم أم نحن؟', 'a' => 'الخياران ممكنان: يكتب فريق المحتوى لدينا اعتماداً على المعلومات التي تقدمها، أو نحسن محتواك من أجل SEO. وتأتي المعرفة المتخصصة بنشاطك دائماً منك.'],
                ],
            ],
        ],

        'corporate-website' => [
            'title' => ['en' => 'Corporate Website Design in Urmia | For Serious Companies — ServerNet', 'tr' => 'Urmiye’de Kurumsal Web Sitesi | Ciddi Şirketler İçin — ServerNet'],
            'desc'  => ['en' => 'Corporate website design in Urmia for manufacturers, traders and service firms: professional structure, bilingual for export, credentials and reliable hosting.', 'tr' => 'Urmiye’de üretici, tüccar ve hizmet firmaları için kurumsal web sitesi: profesyonel yapı, ihracat için çok dillilik ve güvenilir hosting.'],
            'h1'    => ['en' => 'Corporate Website Design in Urmia', 'tr' => 'Urmiye’de Kurumsal Web Sitesi Tasarımı'],
            'lead'  => ['en' => 'A corporate website is not a place for creative games — it is a place for building trust. A B2B customer, a bank, a foreign partner or a tender officer decides in thirty seconds whether to take you seriously. A good corporate site wins those thirty seconds.', 'tr' => 'Kurumsal site yaratıcılık oyunlarının değil, güven inşasının yeridir. Bir B2B müşteri, banka, yabancı ortak ya da ihale yetkilisi sizi otuz saniyede tartar. İyi bir kurumsal site o otuz saniyeyi kazanır.'],
            'sections' => [
                'en' => [
                    ['h' => 'What makes a corporate site “serious”',
                     'p' => ['A clear structure — who you are, what you do, how to reach you, in two clicks. A formal identity: registration numbers, licences, certificates, a real address. And considered design in your corporate colours, not a template seen on ten other local sites. We complete this with flawless mobile rendering, speed, and organisation schema for Google.']],
                    ['h' => 'For exporters: bilingual and trilingual sites',
                     'p' => ['West Azerbaijan is a border province; its serious companies trade with Türkiye and Iraq. Your corporate site can speak Persian, Turkish and English from day one — with proper business translation — and be hosted on our European servers so it loads fast for foreign partners. For a foreign partner, your website is your company’s first credential.']],
                    ['h' => 'We also write the content',
                     'p' => ['Most corporate site projects stall at “About us”. Our content team interviews you once and writes the official texts — history, production lines, certificates, flagship projects. You only approve.']],
                ],
                'tr' => [
                    ['h' => 'Bir kurumsal siteyi “ciddi” yapan nedir',
                     'p' => ['Net bir yapı — kim olduğunuz, ne yaptığınız ve size iki tıkta ulaşım. Resmî kimlik: sicil numaraları, lisanslar, sertifikalar, gerçek bir adres. Ve on başka yerel sitede görülen bir şablon değil, kurumsal renklerinizde özenli bir tasarım. Bunları kusursuz mobil görünüm, hız ve Google için organizasyon şemasıyla tamamlarız.']],
                    ['h' => 'İhracatçılar için: çok dilli siteler',
                     'p' => ['Batı Azerbaycan bir sınır ilidir; ciddi şirketleri Türkiye ve Irak ile ticaret yapar. Siteniz ilk günden Farsça, Türkçe ve İngilizce konuşabilir — düzgün ticari çeviriyle — ve Avrupa sunucularımızda barındırılarak yabancı ortaklarınız için hızlı açılır. Yabancı bir ortak için web siteniz şirketinizin ilk referansıdır.']],
                    ['h' => 'İçeriği de biz yazarız',
                     'p' => ['Kurumsal site projeleri çoğu zaman “Hakkımızda” metninde tıkanır. İçerik ekibimiz sizinle bir görüşme yapar ve resmî metinleri yazar — tarihçe, üretim hatları, sertifikalar, önemli projeler. Siz yalnızca onaylarsınız.']],
                ],
            ],
            'faq' => [
                'en' => [
                    ['q' => 'How many pages, and what does it cost?', 'a' => 'Typically 8–20 pages: home, about, products/services, projects, certificates, contact. From about 25M IRT; multilingual versions are quoted separately.'],
                    ['q' => 'Can you keep our current domain and rankings?', 'a' => 'Yes — we preserve your domain and set up proper redirects so existing Google rankings carry over. That kind of migration is our specialty.'],
                    ['q' => 'Do you do logos and photography too?', 'a' => 'Yes — logo and identity work with our designers, and industrial photography can be arranged for Urmia and nearby.'],
                ],
                'tr' => [
                    ['q' => 'Kaç sayfa olur, maliyeti nedir?', 'a' => 'Tipik olarak 8–20 sayfa: ana sayfa, hakkımızda, ürünler/hizmetler, projeler, sertifikalar, iletişim. Yaklaşık 25M IRT’den başlar; çok dilli sürümler ayrıca fiyatlanır.'],
                    ['q' => 'Mevcut alan adımız ve sıralamalarımız korunur mu?', 'a' => 'Evet — alan adınızı korur, doğru yönlendirmelerle mevcut Google sıralamalarınızı taşırız. Bu tür taşıma bizim uzmanlığımızdır.'],
                    ['q' => 'Logo ve fotoğraf çekimi de yapıyor musunuz?', 'a' => 'Evet; tasarımcılarımızla logo/kimlik çalışması ve Urmiye çevresi için endüstriyel fotoğraf çekimi ayarlanabilir.'],
                ],
            ],
        ],

        'ecommerce-website' => [
            'title' => ['en' => 'E-commerce Website in Urmia | A Real Online Store — ServerNet', 'tr' => 'Urmiye’de E-Ticaret Sitesi | Gerçek Bir Online Mağaza — ServerNet'],
            'desc'  => ['en' => 'Online store design in Urmia: payment gateway, inventory, shipping and trust seal — hosted on ServerNet’s own infrastructure so it survives your busiest campaign.', 'tr' => 'Urmiye’de online mağaza tasarımı: ödeme, stok, kargo — en yoğun kampanyanızda bile ayakta kalan altyapıda.'],
            'h1'    => ['en' => 'E-commerce Website Design in Urmia', 'tr' => 'Urmiye’de E-Ticaret Sitesi Tasarımı'],
            'lead'  => ['en' => 'An online store is not a website — it is a sales unit that must work every day: take orders, take payments, track stock, ship. We build it like a business unit, not a showcase.', 'tr' => 'Online mağaza bir web sitesi değil, her gün çalışması gereken bir satış birimidir: sipariş alır, tahsilat yapar, stok düşer, kargolar. Biz onu vitrin gibi değil, iş birimi gibi kurarız.'],
            'sections' => [
                'en' => [
                    ['h' => 'Everything a store needs, from day one',
                     'list' => ['Direct bank payment gateway with daily settlement', 'Automatic inventory with low-stock alerts and multi-warehouse support', 'Shipping: city courier rates for Urmia, post for the rest of Iran', 'Trust-seal (Enamad) guidance until approval', 'Discount codes, campaigns and a simple admin panel']],
                    ['h' => 'Hosting: where stores die or sell',
                     'p' => ['A store on cheap shared hosting does not survive its first serious campaign: you advertise, traffic arrives, the site crawls, and paying customers abandon their carts. Our stores run on ServerNet infrastructure and are load-tested before launch. Iranian hosting keeps the store fast and reachable for local customers even during international disruptions.']],
                    ['h' => 'Organic sales: customers who come by themselves',
                     'p' => ['Ads stop selling the moment you stop paying; SEO is an asset. We build product and category pages for search from the ground up — rich product schema and a clean structure that stays clean at a thousand products.']],
                ],
                'tr' => [
                    ['h' => 'Bir mağazanın ihtiyacı olan her şey, ilk günden',
                     'list' => ['Günlük mutabakatlı doğrudan banka ödeme entegrasyonu', 'Düşük stok uyarılı, çok depolu otomatik envanter', 'Kargo: Urmiye için kurye, İran geneli için posta', 'Güven damgası sürecinde onaya kadar rehberlik', 'İndirim kodları, kampanyalar ve sade bir yönetim paneli']],
                    ['h' => 'Hosting: mağazaların öldüğü ya da sattığı yer',
                     'p' => ['Ucuz paylaşımlı hosting’deki bir mağaza ilk ciddi kampanyasını atlatamaz: reklam verirsiniz, trafik gelir, site yavaşlar ve ödeme yapacak müşteri sepetini bırakır. Mağazalarımız ServerNet altyapısında çalışır ve yayına almadan önce yük testinden geçer.']],
                    ['h' => 'Organik satış: kendiliğinden gelen müşteri',
                     'p' => ['Reklam, ödemeyi kestiğiniz an satmayı bırakır; SEO ise bir varlıktır. Ürün ve kategori sayfalarını temelden arama için kurarız — zengin ürün şeması ve bin üründe bile temiz kalan bir yapı.']],
                ],
            ],
            'faq' => [
                'en' => [
                    ['q' => 'What does an online store cost?', 'a' => 'From about 40M IRT for a standard store; special integrations (accounting, warehouse, app) are quoted transparently before contract.'],
                    ['q' => 'Who enters the products?', 'a' => 'Initial entry is agreed either way; you get training, and bulk import from Excel is available for large catalogues.'],
                    ['q' => 'What about marketplaces?', 'a' => 'Marketplaces are a complementary channel: they take commission and own the customer. Your own store means full margin and customer ownership — smart sellers run both.'],
                ],
                'tr' => [
                    ['q' => 'Online mağaza ne kadara mal olur?', 'a' => 'Standart bir mağaza yaklaşık 40M IRT’den başlar; özel entegrasyonlar sözleşmeden önce şeffaf biçimde fiyatlanır.'],
                    ['q' => 'Ürünleri kim girer?', 'a' => 'İlk giriş anlaşmaya göre yapılır; eğitim verilir ve büyük kataloglar için Excel’den toplu aktarım vardır.'],
                    ['q' => 'Pazaryerleri yerine geçer mi?', 'a' => 'Pazaryerleri tamamlayıcı bir kanaldır: komisyon alır ve müşteriyi sahiplenir. Kendi mağazanız tam marj ve müşteri sahipliği demektir — akıllı satıcılar ikisini birden yürütür.'],
                ],
            ],
        ],

        'portfolio' => [
            'title' => ['en' => 'Web Design Portfolio in Urmia | ServerNet Projects', 'tr' => 'Urmiye Web Tasarım Referansları | ServerNet Projeleri'],
            'desc'  => ['en' => 'ServerNet’s web design portfolio in Urmia and West Azerbaijan: corporate, e-commerce and organisational projects — fifteen years of real work for real local businesses.', 'tr' => 'ServerNet’in Urmiye ve Batı Azerbaycan referansları: kurumsal, e-ticaret ve kurum projeleri — yerel işletmeler için on beş yıllık gerçek işler.'],
            'h1'    => ['en' => 'Our Web Design Portfolio in Urmia', 'tr' => 'Urmiye’deki Referans Projelerimiz'],
            'lead'  => ['en' => 'Before you compare prices, compare portfolios — and not just screenshots: open the live sites, feel the speed, and if you can, talk to the owners. Our portfolio is real projects for real businesses in this province.', 'tr' => 'Fiyat karşılaştırmadan önce referans karşılaştırın — ve sadece ekran görüntüsü değil: canlı siteleri açın, hızını hissedin, mümkünse sahipleriyle konuşun. Referanslarımız bu ildeki gerçek işletmeler için gerçek projelerdir.'],
            'sections' => [
                'en' => [
                    ['h' => 'Why a local portfolio means more',
                     'p' => ['Anyone can paste pretty screenshots. What cannot be faked is a local client: the shop owner or factory manager is in this city, and you can ask them directly how the collaboration went. In a face-to-face meeting we show live projects relevant to your field — with their owners’ permission, including real traffic numbers.']],
                    ['h' => 'Where we have delivered',
                     'list' => ['Corporate sites for manufacturers and traders across the province', 'Retail and distribution e-commerce', 'Organisational portals with internal users', 'Medical, education, legal and tourism services', 'Multilingual projects for exporters to Türkiye and Iraq']],
                    ['h' => 'Our real success metric',
                     'p' => ['A beautiful site that gets abandoned within six months is a failure. Our pride is projects that keep running and owners who are still our clients years later — client retention is the most honest portfolio we have.']],
                ],
                'tr' => [
                    ['h' => 'Yerel referans neden daha değerlidir',
                     'p' => ['Güzel ekran görüntülerini herkes yapıştırabilir. Taklit edilemeyen şey yerel müşteridir: o dükkânın sahibi veya fabrika müdürü bu şehirdedir ve iş birliğinin nasıl geçtiğini doğrudan sorabilirsiniz. Yüz yüze görüşmede, alanınızla ilgili canlı projeleri — sahiplerinin izniyle, gerçek trafik rakamlarıyla — gösteririz.']],
                    ['h' => 'Teslim ettiğimiz alanlar',
                     'list' => ['İl genelinde üreticiler ve tüccarlar için kurumsal siteler', 'Perakende ve dağıtım e-ticareti', 'İç kullanıcılı kurum portalları', 'Sağlık, eğitim, hukuk ve turizm hizmetleri', 'Türkiye ve Irak’a ihracat yapanlar için çok dilli projeler']],
                    ['h' => 'Gerçek başarı ölçütümüz',
                     'p' => ['Altı ay içinde terk edilen güzel bir site başarısızlıktır. Gururumuz, yıllardır çalışmaya devam eden projeler ve hâlâ müşterimiz olan sahipleridir — müşteri sürekliliği elimizdeki en dürüst referanstır.']],
                ],
            ],
            'faq' => [
                'en' => [
                    ['q' => 'Why isn’t the whole portfolio public?', 'a' => 'Some corporate clients prefer not to be shown publicly; we respect that and share relevant examples in meetings, with permission.'],
                    ['q' => 'Can I talk to your previous clients?', 'a' => 'Yes — for serious projects we provide references; a few short calls beat pages of advertising.'],
                    ['q' => 'You have no sample in my field. Is that a problem?', 'a' => 'Sales and trust patterns transfer across fields; what is specific is your business knowledge, and that starts in the first meeting.'],
                ],
                'tr' => [
                    ['q' => 'Neden tüm referanslar herkese açık değil?', 'a' => 'Bazı kurumsal müşteriler kamuya gösterilmek istemiyor; buna saygı duyuyor, ilgili örnekleri görüşmelerde izinle paylaşıyoruz.'],
                    ['q' => 'Eski müşterilerinizle konuşabilir miyim?', 'a' => 'Evet — ciddi projelerde referans veriyoruz; birkaç kısa telefon görüşmesi sayfalarca reklamdan iyidir.'],
                    ['q' => 'Benim alanımda örneğiniz yok. Bu sorun mu?', 'a' => 'Satış ve güven kalıpları alanlar arasında taşınır; işinize özgü bilgi ise ilk görüşmede başlar.'],
                ],
            ],
        ],

        'support' => [
            'title' => ['en' => 'Website Maintenance in Urmia | Security, Backups, Updates — ServerNet', 'tr' => 'Urmiye’de Web Sitesi Bakımı | Güvenlik, Yedek, Güncelleme — ServerNet'],
            'desc'  => ['en' => 'Website support and maintenance in Urmia: monitoring, backups, security and fixes with real response times — for sites built by ServerNet or anyone else.', 'tr' => 'Urmiye’de web sitesi destek ve bakımı: izleme, yedekleme, güvenlik ve gerçek yanıt süreleriyle onarım.'],
            'h1'    => ['en' => 'Website Support in Urmia', 'tr' => 'Urmiye’de Web Sitesi Desteği'],
            'lead'  => ['en' => 'A website is like a shop: building it happens once, keeping it open is daily work. Support means someone makes sure your site is up, secure and backed up — and answers, in this city, when something breaks.', 'tr' => 'Bir web sitesi dükkân gibidir: kurmak bir keredir, açık tutmak her günün işidir. Destek; sitenizin ayakta, güvenli ve yedekli olması ve bir şey bozulduğunda bu şehirde birinin cevap vermesi demektir.'],
            'sections' => [
                'en' => [
                    ['h' => 'What our support covers',
                     'list' => ['24/7 uptime monitoring — we usually know before you do', 'Daily off-site backups', 'Core and plugin security updates, SSL, intrusion watch', 'Fault fixing with clear priorities — from payment errors to white screens', 'A monthly quota of content changes', 'A monthly report: what happened, what we did']],
                    ['h' => 'We take over sites built by anyone',
                     'p' => ['Maybe your builder stopped answering. Our takeover routine is well-worn: collect access, run a technical and security audit, make a full backup, report the state — then you decide between ongoing support or a one-off rescue. Migration to ServerNet hosting is free and is usually the first visible improvement.']],
                    ['h' => 'Clear pricing, no lock-in',
                     'p' => ['Three simple monthly tiers based on how critical the site is and how many changes you need. No forced long-term contract: any month you are unhappy, you leave with all your access and backups. The customer who can leave and does not — that is our retention strategy.']],
                ],
                'tr' => [
                    ['h' => 'Desteğimiz neleri kapsar',
                     'list' => ['7/24 erişilebilirlik izleme — genelde sizden önce haberimiz olur', 'Günlük harici yedekleme', 'Çekirdek ve eklenti güvenlik güncellemeleri, SSL, saldırı izleme', 'Net önceliklerle arıza giderme — ödeme hatasından beyaz ekrana', 'Aylık içerik değişikliği kotası', 'Aylık rapor: ne oldu, ne yaptık']],
                    ['h' => 'Kim yapmış olursa olsun devralırız',
                     'p' => ['Belki sitenizi yapan artık cevap vermiyor. Devralma rutinimiz oturmuştur: erişimleri toplarız, teknik ve güvenlik denetimi yaparız, tam yedek alırız ve durumu raporlarız — sonra sürekli destek mi tek seferlik kurtarma mı, siz karar verirsiniz. ServerNet hosting’e taşıma ücretsizdir.']],
                    ['h' => 'Net fiyat, bağımlılık yok',
                     'p' => ['Sitenin kritikliğine ve değişiklik hacmine göre üç sade aylık paket. Zorunlu uzun vadeli sözleşme yok: memnun olmadığınız ay, tüm erişimleriniz ve yedeklerinizle ayrılırsınız. Ayrılabilecekken ayrılmayan müşteri — bizim kalıcılık stratejimiz budur.']],
                ],
            ],
            'faq' => [
                'en' => [
                    ['q' => 'Do you support WordPress sites?', 'a' => 'Yes — WordPress is the most common system we take over: secure updates, malware cleanup and speed optimisation.'],
                    ['q' => 'My site was hacked. Can you help?', 'a' => 'Yes, cleanup and recovery is routine work for us: we close the breach, clean the code and tell you how it got in.'],
                    ['q' => 'What is the minimum commitment?', 'a' => 'One month. Renewal is month-to-month and optional.'],
                ],
                'tr' => [
                    ['q' => 'WordPress sitelere destek veriyor musunuz?', 'a' => 'Evet — en çok devraldığımız sistem WordPress’tir: güvenli güncelleme, zararlı yazılım temizliği ve hız optimizasyonu.'],
                    ['q' => 'Sitem hacklendi. Yardım eder misiniz?', 'a' => 'Evet, temizlik ve kurtarma bizim için rutindir: açığı kapatır, kodu temizler ve içeri nereden girildiğini söyleriz.'],
                    ['q' => 'En kısa taahhüt süresi nedir?', 'a' => 'Bir ay. Yenileme aydan ayadır ve isteğe bağlıdır.'],
                ],
            ],
        ],

    ],
];

$localized['ui']['consult_short']['fr'] ??= 'Consultation gratuite';
$localized['ui']['free_consult']['fr'] ??= 'Demander une consultation gratuite';
$localized['ui']['portfolio_btn']['fr'] ??= 'Portfolio';
$localized['ui']['call_office']['fr'] ??= 'Appelez notre bureau d\'Ourmia';
$localized['ui']['all_services']['fr'] ??= 'Tous nos services à Ourmia';
$localized['ui']['all_services_s']['fr'] ??= 'Tous nos services';
$localized['ui']['services_kicker']['fr'] ??= 'Services';
$localized['ui']['services_h2']['fr'] ??= 'Ce que nous pouvons créer pour vous';
$localized['ui']['services_p']['fr'] ??= 'Chaque service dispose de sa propre page avec le processus, des indications tarifaires et des réponses aux questions fréquentes.';
$localized['ui']['cities_kicker']['fr'] ??= 'Azerbaïdjan occidental';
$localized['ui']['cities_h2']['fr'] ??= 'Nos services dans toute la province';
$localized['ui']['cities_p']['fr'] ??= 'De Khoy à Mahabad, les projets sont gérés depuis notre bureau d\'Ourmia, avec des visites sur site si nécessaire.';
$localized['ui']['webdesign_in']['fr'] ??= 'Création de sites web à';
$localized['ui']['faq_kicker']['fr'] ??= 'FAQ';
$localized['ui']['faq_h2']['fr'] ??= 'Les questions que nous entendons avant chaque projet';
$localized['ui']['identity_h2']['fr'] ??= 'Une véritable société enregistrée à %s';
$localized['ui']['office_line']['fr'] ??= 'Notre bureau : %s.';
$localized['ui']['phone_line']['fr'] ??= 'Téléphone du bureau :';
$localized['ui']['first_free']['fr'] ??= 'La première consultation est gratuite et sans engagement.';
$localized['ui']['related_kicker']['fr'] ??= 'Associés';
$localized['ui']['related_h2']['fr'] ??= 'Services associés à Ourmia';
$localized['ui']['hub_link']['fr'] ??= 'Pôle d\'Ourmia';
$localized['ui']['hub_urmia']['fr'] ??= 'Ourmia (pôle)';
$localized['ui']['other_cities']['fr'] ??= 'Autres villes de la province';
$localized['ui']['cta_h2']['fr'] ??= 'Lancez votre projet lors d\'une réunion sans engagement';
$localized['ui']['cta_p']['fr'] ??= 'Dites-nous ce dont vous avez besoin — en personne à Ourmia ou en visioconférence — et nous reviendrons vers vous avec une proposition technique et financière claire.';
$localized['ui']['cta_btn']['fr'] ??= 'Réserver une réunion';
$localized['ui']['start_talk']['fr'] ??= 'Engager la conversation';
$localized['ui']['crumb_home']['fr'] ??= 'Accueil';
$localized['ui']['crumb_hub']['fr'] ??= 'Services à Ourmia';
$localized['ui']['badge_hub']['fr'] ??= '%s · n° d\'enregistrement %s · depuis %s';
$localized['ui']['badge_page']['fr'] ??= '%s · %s · depuis %s';
$localized['ui']['city_why_h2']['fr'] ??= 'Pourquoi les entreprises de %s ont besoin d\'un site web professionnel';
$localized['ui']['city_srv_h2']['fr'] ??= 'Ce que nous proposons à %s';
$localized['ui']['city_flow_h2']['fr'] ??= 'Comment nous travaillons avec les entreprises hors d\'Ourmia';
$localized['ui']['city_cta_h2']['fr'] ??= 'Votre entreprise à %s — votre site web, prêt à fonctionner';
$localized['ui']['city_cta_p']['fr'] ??= 'Dites-nous ce dont vous avez besoin lors d\'un court appel et recevez une proposition technique et financière claire — sans engagement.';
$localized['ui']['city_title']['fr'] ??= 'Création de sites web à %s | ServerNet — enregistrée en Azerbaïdjan occidental';
$localized['ui']['city_desc']['fr'] ??= 'Création de sites web à %s par ServerNet : sites institutionnels, e-commerce et de services hébergés sur notre propre infrastructure, avec SEO local et un véritable accompagnement depuis la capitale provinciale. Depuis 2009.';
$localized['ui']['city_lead']['fr'] ??= 'Sites web, boutiques en ligne et logiciels pour les entreprises de %s — par une société enregistrée dans cette province depuis 2009, exploitant sa propre infrastructure d\'hébergement.';
$localized['ui']['city_ld_desc']['fr'] ??= 'Services de création de sites web et de logiciels pour les entreprises de %s, Azerbaïdjan occidental.';
$localized['identity']['company']['fr'] ??= 'Etminan Dadeh Pardazan Danesh Co.';
$localized['identity']['city']['fr'] ??= 'Ourmia';
$localized['identity']['province']['fr'] ??= 'Azerbaïdjan occidental';
$localized['identity_body']['fr'] ??= '« %BRAND% » est la marque commerciale de <b>%COMPANY%</b>, enregistrée à %CITY% (n° d\'enregistrement %REG%) et active depuis %SINCE% dans la création de sites web, le développement logiciel et l\'infrastructure d\'hébergement. Nous exploitons nos propres clusters de serveurs en Iran et en Allemagne.';
$localized['hub']['title']['fr'] ??= 'Création de sites web et services logiciels à Ourmia | ServerNet — depuis 2009';
$localized['hub']['desc']['fr'] ??= 'Les services de ServerNet à Ourmia : création de sites web, e-commerce, applications mobiles, SEO, bureautique et ERP — par une société locale enregistrée disposant de sa propre infrastructure d\'hébergement et d\'un accompagnement en personne.';
$localized['hub']['h1']['fr'] ??= 'Création de sites web et services logiciels à Ourmia';
$localized['hub']['lead']['fr'] ??= 'ServerNet crée des sites web, des logiciels et des infrastructures à Ourmia depuis 2009 — une société enregistrée dans cette ville qui héberge votre site sur ses propres serveurs et l\'accompagne en personne, et non via une file d\'attente de tickets à distance.';
$localized['hub']['infra_h2']['fr'] ??= 'Votre site fonctionne sur notre propre infrastructure, et non sur un hébergement loué';
$localized['hub']['infra_p1']['fr'] ??= 'Presque toutes les agences web louent leur hébergement à un tiers ; en cas de panne, elles ne peuvent qu\'ouvrir un ticket et attendre. ServerNet est elle-même une société d\'hébergement : nos clusters de serveurs dans des datacenters iraniens et allemands sont gérés directement par notre propre équipe technique — du matériel au réseau.';
$localized['hub']['infra_p2']['fr'] ??= 'Pour vous, cela signifie un seul responsable pour chaque niveau, une vitesse et une stabilité que nous garantissons nous-mêmes, et <b>la continuité d\'activité en cas de perturbations de connectivité</b> — les sites hébergés en Iran restent accessibles aux clients locaux même lorsque les liaisons internationales tombent.';
$localized['hub']['years_h2']['fr'] ??= 'Quinze ans dans une seule ville';
$localized['hub']['years_p']['fr'] ??= '« %BRAND% » est la marque de <b>%COMPANY%</b> — enregistrée à %CITY% sous le n° %REG%, active depuis %SINCE%. Nos clients sont dans cette ville, ils se connaissent, et vous pouvez parler à plusieurs d\'entre eux avant de signer quoi que ce soit. Une réputation construite dans une petite ville est plus fragile — et donc plus réelle — que n\'importe quelle publicité.';
$localized['hub']['cta_h2']['fr'] ??= 'Commencez par une réunion sans engagement';
$localized['hub']['cta_p']['fr'] ??= 'Décrivez-nous votre activité ; nous vous dirons honnêtement ce dont vous avez besoin, ce que cela coûte et combien de temps cela prend.';
$localized['hub']['ld_name']['fr'] ??= 'Conception web et services logiciels à Ourmia';
$localized['hub']['ld_desc']['fr'] ??= 'Conception web, e-commerce, applications mobiles, SEO, bureautique et ERP à Ourmia et en Azerbaïdjan occidental.';
$localized['city_names']['khoy']['fr'] ??= 'Khoy';
$localized['city_names']['salmas']['fr'] ??= 'Salmas';
$localized['city_names']['mahabad']['fr'] ??= 'Mahabad';
$localized['city_names']['bukan']['fr'] ??= 'Bukan';
$localized['city_names']['miandoab']['fr'] ??= 'Miandoab';
$localized['city_names']['piranshahr']['fr'] ??= 'Piranshahr';
$localized['city_names']['naqadeh']['fr'] ??= 'Naqadeh';
$localized['city_names']['takab']['fr'] ??= 'Takab';
$localized['city_names']['shahin-dej']['fr'] ??= 'Shahin Dezh';
$localized['city_names']['maku']['fr'] ??= 'Maku';
$localized['city_names']['bazargan']['fr'] ??= 'Bazargan';
$localized['city_names']['sardasht']['fr'] ??= 'Sardasht';
$localized['city_names']['oshnavieh']['fr'] ??= 'Oshnavieh';
$localized['city_names']['poldasht']['fr'] ??= 'Poldasht';
$localized['city_names']['showt']['fr'] ??= 'Showt';
$localized['city_names']['chaldoran']['fr'] ??= 'Chaldoran';
$localized['city_names']['qarah-ziaeddin']['fr'] ??= 'Qarah Ziaeddin';
$localized['city_body']['fr'][0] ??= 'Les entreprises de %CITY% rivalisent bien au-delà de leur propre rue : les clients vous vérifient sur Google avant même de vous appeler. Un site web professionnel — rapide, sécurisé et correctement indexé — est ce qui permet à une entreprise locale de %CITY% de gagner cette première impression.';
$localized['city_body']['fr'][1] ??= 'ServerNet est une société enregistrée de logiciels et d\'hébergement basée à Ourmia, active en Azerbaïdjan occidental depuis 2009. Nous concevons des sites institutionnels et e-commerce, les hébergeons sur notre propre infrastructure en Iran et en Allemagne, et les accompagnons avec une véritable équipe locale. Pour les entreprises de %CITY%, nous gérons tout à distance, avec des réunions sur place organisées si nécessaire.';
$localized['city_services']['web-design']['t']['fr'] ??= 'Conception web';
$localized['city_services']['web-design']['d']['fr'] ??= 'des sites vitrines aux portails organisationnels, conçus sur mesure avec un SEO local';
$localized['city_services']['ecommerce-website']['t']['fr'] ??= 'Boutiques en ligne';
$localized['city_services']['ecommerce-website']['d']['fr'] ??= 'passerelle de paiement, gestion des stocks et tarifs d\'expédition configurés pour %CITY%';
$localized['city_services']['corporate-website']['t']['fr'] ??= 'Sites institutionnels';
$localized['city_services']['corporate-website']['d']['fr'] ??= 'pour les entreprises traitant des contrats et appels d\'offres';
$localized['city_services']['seo']['t']['fr'] ??= 'SEO local';
$localized['city_services']['seo']['d']['fr'] ??= 'visibilité dans les recherches « à %CITY% », où la concurrence reste faible';
$localized['city_services']['app-development']['t']['fr'] ??= 'Applications mobiles et logiciels sur mesure';
$localized['city_services']['app-development']['d']['fr'] ??= 'pour les entreprises qui ont besoin de leurs propres outils';
$localized['city_services']['support']['t']['fr'] ??= 'Maintenance de site web';
$localized['city_services']['support']['d']['fr'] ??= 'nous reprenons votre site actuel, quel qu\'en soit le concepteur';
$localized['city_flow']['fr'][0] ??= 'La première réunion se fait par téléphone ou en visio, et des visites sur place à %CITY% peuvent être organisées. Les contrats et paiements sont échelonnés, la formation au panneau d\'administration est dispensée à distance, et après la livraison vous disposez d\'une ligne directe avec l\'équipe technique de la capitale provinciale — pas d\'une file de tickets à l\'autre bout du pays.';
$localized['city_flow']['fr'][1] ??= 'Votre site est hébergé sur l\'infrastructure propre de ServerNet : vitesse, sauvegardes quotidiennes et sécurité ont un seul responsable, et l\'hébergement iranien garde votre site accessible aux clients locaux même en cas de perturbations de la connectivité internationale.';
$localized['pages']['web-design']['title']['fr'] ??= 'Conception web à Ourmia | ServerNet — depuis 2009';
$localized['pages']['web-design']['desc']['fr'] ??= 'Conception web professionnelle à Ourmia par ServerNet : design sur mesure, hébergement sur notre propre infrastructure, SEO local et accompagnement en personne. Une société enregistrée avec 15 ans d\'expérience.';
$localized['pages']['web-design']['h1']['fr'] ??= 'Conception web à Ourmia';
$localized['pages']['web-design']['lead']['fr'] ??= 'Nous concevons des sites web à Ourmia depuis 2009 — non pas comme une agence revendeuse, mais comme une société qui possède sa propre infrastructure d\'hébergement. Votre site tourne sur nos serveurs, est accompagné par une équipe dans cette ville et est optimisé pour ce marché.';
$localized['pages']['web-design']['sections']['fr'][0]['h'] ??= 'Un partenaire local, pas une file de tickets à distance';
$localized['pages']['web-design']['sections']['fr'][0]['p'][0] ??= 'Quand votre concepteur web est dans une autre ville, chaque modification est un ticket de support. ServerNet est enregistrée à Ourmia (n° 19523) et sert les entreprises de tout l\'Azerbaïdjan occidental depuis 2009 — vous pouvez nous rencontrer en personne, voir des projets en ligne et savoir exactement qui est responsable de votre site.';
$localized['pages']['web-design']['sections']['fr'][1]['h'] ??= 'La différence : notre propre infrastructure';
$localized['pages']['web-design']['sections']['fr'][1]['p'][0] ??= 'Presque toutes les agences louent leur hébergement à un tiers. ServerNet est elle-même une société d\'hébergement, avec des clusters de serveurs en Iran et en Allemagne sous notre propre gestion. Si votre site ralentit, nous en corrigeons la cause — nous n\'ouvrons pas de ticket auprès d\'un tiers. Et l\'hébergement iranien maintient votre site accessible pour vos clients locaux même en cas de perturbations de la connectivité internationale.';
$localized['pages']['web-design']['sections']['fr'][2]['h'] ??= 'Ce que nous réalisons';
$localized['pages']['web-design']['sections']['fr'][2]['p'][0] ??= 'Sites institutionnels, boutiques en ligne avec intégration de paiement, sites de réservation et de services, portails multi-départements — ainsi que des sites bilingues ou trilingues (persan/turc/anglais) pour les exportateurs et les entreprises transfrontalières travaillant avec la Türkiye et l\'Irak.';
$localized['pages']['web-design']['sections']['fr'][2]['list'][0] ??= 'Un contrat écrit à prix fixe avec paiements échelonnés';
$localized['pages']['web-design']['sections']['fr'][2]['list'][1] ??= 'Design responsive et SEO technique dès le premier jour';
$localized['pages']['web-design']['sections']['fr'][2]['list'][2] ??= 'Hébergement la première année sur notre propre infrastructure inclus';
$localized['pages']['web-design']['sections']['fr'][2]['list'][3] ??= 'Formation pratique au panneau d\'administration';
$localized['pages']['web-design']['faq']['fr'][0]['q'] ??= 'Combien de temps prend un site web ?';
$localized['pages']['web-design']['faq']['fr'][0]['a'] ??= 'Un site institutionnel prend généralement 2 à 4 semaines et une boutique en ligne 4 à 8 semaines. Le calendrier exact est fixé dans le contrat.';
$localized['pages']['web-design']['faq']['fr'][1]['q'] ??= 'Suis-je propriétaire du site ensuite ?';
$localized['pages']['web-design']['faq']['fr'][1]['a'] ??= 'Oui — le domaine est enregistré à votre nom et vous obtenez un accès administrateur complet ainsi qu\'une formation. Il n\'y a aucun verrouillage chez ServerNet.';
$localized['pages']['web-design']['faq']['fr'][2]['q'] ??= 'Pouvez-vous refondre mon site existant ?';
$localized['pages']['web-design']['faq']['fr'][2]['a'] ??= 'Oui. Nous auditons d\'abord le site actuel ; si sa structure est saine, nous le refondons par-dessus en préservant votre contenu et votre SEO existants. La migration vers notre hébergement est gratuite.';
$localized['pages']['web-design-price']['title']['fr'] ??= 'Coût d\'un site web à Ourmia | Tarifs transparents — ServerNet';
$localized['pages']['web-design-price']['desc']['fr'] ??= 'Prix de création de sites web à Ourmia : sites institutionnels, e-commerce et organisationnels. Le prix est fixé avant de commencer et inclut l\'hébergement la première année sur l\'infrastructure ServerNet.';
$localized['pages']['web-design-price']['h1']['fr'] ??= 'Tarifs des sites web à Ourmia';
$localized['pages']['web-design-price']['lead']['fr'] ??= 'Après quinze ans de projets à Ourmia, nous savons exactement ce que coûte la création de chaque type de site web — nous fixons donc le prix avant de commencer, et il ne change pas en cours de projet.';
$localized['pages']['web-design-price']['sections']['fr'][0]['h'] ??= 'Ce qui détermine réellement le prix';
$localized['pages']['web-design-price']['sections']['fr'][0]['p'][0] ??= 'Trois facteurs : le nombre et la complexité des pages, les fonctionnalités sur mesure (passerelle de paiement, réservation, multilingue, intégration comptable) et le contenu à produire. Ce qui ne devrait jamais gonfler le prix, c\'est un intermédiaire — et comme le design et l\'hébergement sont tous deux internes, cette couche n\'existe tout simplement pas.';
$localized['pages']['web-design-price']['sections']['fr'][0]['p'][1] ??= 'Fourchettes typiques : sites vitrines à partir d\'environ 15M IRT, sites institutionnels complets à partir d\'environ 25M, et boutiques en ligne à partir d\'environ 40M. Le montant exact est fixé lors de la première réunion — avant la signature de tout contrat, pas après.';
$localized['pages']['web-design-price']['sections']['fr'][1]['h'] ??= 'Inclus sans frais supplémentaires';
$localized['pages']['web-design-price']['sections']['fr'][1]['list'][0] ??= 'Hébergement la première année sur notre propre infrastructure';
$localized['pages']['web-design-price']['sections']['fr'][1]['list'][1] ??= 'Certificat SSL, installation et renouvellements';
$localized['pages']['web-design-price']['sections']['fr'][1]['list'][2] ??= 'Design adapté au mobile';
$localized['pages']['web-design-price']['sections']['fr'][1]['list'][3] ??= 'SEO technique : vitesse, schema, sitemap, URL propres';
$localized['pages']['web-design-price']['sections']['fr'][1]['list'][4] ??= 'Formation au panneau d\'administration';
$localized['pages']['web-design-price']['sections']['fr'][1]['list'][5] ??= 'Sauvegardes régulières et surveillance';
$localized['pages']['web-design-price']['sections']['fr'][2]['h'] ??= 'Pourquoi les devis très bas finissent par coûter plus cher';
$localized['pages']['web-design-price']['sections']['fr'][2]['p'][0] ??= 'Un devis au rabais signifie généralement un modèle prêt à l\'emploi sur un hébergement mutualisé loué, sans SEO ni support. Six mois plus tard, le sauver coûte plus cher que de le bien construire dès le départ. Si votre budget est serré, nous réduisons le périmètre — pas la qualité — et concevons un plan d\'évolution pour que rien ne soit perdu.';
$localized['pages']['web-design-price']['faq']['fr'][0]['q'] ??= 'Quel est le site le moins cher que vous réalisez ?';
$localized['pages']['web-design-price']['faq']['fr'][0]['a'] ??= 'Un site vitrine multipage à partir d\'environ 15M IRT. Nous ne descendons pas en dessous — le résultat ne serait pas quelque chose que nous pourrions assumer.';
$localized['pages']['web-design-price']['faq']['fr'][1]['q'] ??= 'Quels sont les coûts récurrents ?';
$localized['pages']['web-design-price']['faq']['fr'][1]['a'] ??= 'Uniquement l\'hébergement et les renouvellements de domaine à nos tarifs publics. Aucun frais d\'assistance obligatoire.';
$localized['pages']['web-design-price']['faq']['fr'][2]['q'] ??= 'Dois-je comparer les devis ?';
$localized['pages']['web-design-price']['faq']['fr'][2]['a'] ??= 'Absolument — mais comparez trois choses : sur quel hébergement le site tourne, quel SEO est inclus, et qui l\'assiste après la livraison. C\'est là que les devis diffèrent vraiment.';
$localized['pages']['software-company']['title']['fr'] ??= 'Société de logiciels à Ourmia | ServerNet';
$localized['pages']['software-company']['desc']['fr'] ??= 'Société de logiciels enregistrée à Ourmia (n° d\'enregistrement 19523) : logiciels web sur mesure, bureautique, ERP et infrastructure réseau pour les organisations d\'Azerbaïdjan occidental depuis 2009.';
$localized['pages']['software-company']['h1']['fr'] ??= 'Une société de logiciels à Ourmia';
$localized['pages']['software-company']['lead']['fr'] ??= 'Une organisation qui a besoin d\'un logiciel sur mesure ne cherche pas un freelance — elle a besoin d\'une société qui répondra encore de ce logiciel dans cinq ans. ServerNet est enregistrée à Ourmia depuis 2009, et elle est restée.';
$localized['pages']['software-company']['sections']['fr'][0]['h'] ??= 'Une entité juridique, de vrais contrats';
$localized['pages']['software-company']['sections']['fr'][0]['p'][0] ??= 'Nous signons des contrats formels, émettons des factures officielles et participons aux appels d\'offres provinciaux. Quinze ans dans une même ville signifie que notre réputation est liée à nos projets passés — nos clients à Ourmia se connaissent, et c\'est la meilleure garantie de qualité que nous puissions offrir.';
$localized['pages']['software-company']['sections']['fr'][1]['h'] ??= 'Ce que nous construisons';
$localized['pages']['software-company']['sections']['fr'][1]['list'][0] ??= 'Logiciels web sur mesure adaptés à votre flux de travail';
$localized['pages']['software-company']['sections']['fr'][1]['list'][1] ??= 'Bureautique — correspondance et validations sans papier';
$localized['pages']['software-company']['sections']['fr'][1]['list'][2] ??= 'ERP léger pour l\'industrie de taille moyenne : ventes, stocks, finances';
$localized['pages']['software-company']['sections']['fr'][1]['list'][3] ??= 'Portails organisationnels avec contrôle d\'accès';
$localized['pages']['software-company']['sections']['fr'][1]['list'][4] ??= 'Applications mobiles connectées aux mêmes systèmes centraux';
$localized['pages']['software-company']['sections']['fr'][1]['list'][5] ??= 'Infrastructure réseau et virtualisation — le terrain de prédilection de ServerNet';
$localized['pages']['software-company']['sections']['fr'][2]['h'] ??= 'Logiciels et infrastructure sous un même toit';
$localized['pages']['software-company']['sections']['fr'][2]['p'][0] ??= 'Un logiciel d\'entreprise doit tourner quelque part. Quand le développeur et l\'hébergeur sont deux sociétés différentes, chacun rejette la faute sur l\'autre. Chez ServerNet, les deux couches ont un seul propriétaire : votre système peut tourner sur un serveur dédié en Iran, avec sauvegardes, ou entièrement dans votre propre réseau local.';
$localized['pages']['software-company']['faq']['fr'][0]['q'] ??= 'Travaillez-vous avec les appels d\'offres publics ?';
$localized['pages']['software-company']['faq']['fr'][0]['a'] ??= 'Oui — nous disposons de l\'entité juridique enregistrée, de l\'historique contractuel et de la documentation exigés pour les appels d\'offres provinciaux.';
$localized['pages']['software-company']['faq']['fr'][1]['q'] ??= 'Pouvez-vous maintenir ou réécrire notre logiciel existant ?';
$localized['pages']['software-company']['faq']['fr'][1]['a'] ??= 'Nous l\'auditons d\'abord ; si la maintenance a du sens, nous la maintenons, sinon nous le réécrivons par étapes avec migration des données et sans interruption de service.';
$localized['pages']['software-company']['faq']['fr'][2]['q'] ??= 'Servez-vous uniquement Ourmia ?';
$localized['pages']['software-company']['faq']['fr'][2]['a'] ??= 'Ourmia est notre base, mais nous livrons et installons dans tout l\'Azerbaïdjan occidental et à l\'échelle nationale.';
$localized['pages']['office-automation']['title']['fr'] ??= 'Bureautique à Ourmia | Flux de travail sans papier — ServerNet';
$localized['pages']['office-automation']['desc']['fr'] ??= 'Déploiement de la bureautique à Ourmia : flux de correspondance, formulaires électroniques et archivage documentaire, avec formation sur site par une équipe locale.';
$localized['pages']['office-automation']['h1']['fr'] ??= 'Bureautique à Ourmia';
$localized['pages']['office-automation']['lead']['fr'] ??= 'Chaque courrier qui circule dans votre organisation se perd une fois, attend une signature et doit être archivé en copie. La bureautique rend ce cycle électronique — et nous la déployons à Ourmia, avec une formation pratique du personnel.';
$localized['pages']['office-automation']['sections']['fr'][0]['h'] ??= 'Ce qui change réellement';
$localized['pages']['office-automation']['sections']['fr'][0]['p'][0] ??= 'Le courrier entrant est numérisé, enregistré et acheminé automatiquement au bon service ; les validations se font d\'un clic et laissent une piste d\'audit complète. Les formulaires internes — congés, achats, notes de frais — suivent des circuits prédéfinis. La direction voit, sur un seul tableau de bord, ce qui attend où et depuis combien de temps.';
$localized['pages']['office-automation']['sections']['fr'][1]['h'] ??= 'Pourquoi le déploiement local compte';
$localized['pages']['office-automation']['sections']['fr'][1]['p'][0] ??= 'L\'automatisation est un changement organisationnel, pas une installation logicielle. Des collaborateurs qui utilisent le papier depuis vingt ans ont besoin d\'une vraie formation et de quelqu\'un à proximité pendant les premières semaines. Notre équipe est à Ourmia — installation, formation et dépannage se font en personne. Pour les organisations sensibles, le système peut tourner entièrement sur des serveurs dans vos propres locaux.';
$localized['pages']['office-automation']['faq']['fr'][0]['q'] ??= 'Combien de temps prend le déploiement ?';
$localized['pages']['office-automation']['faq']['fr'][0]['a'] ??= 'Pour les petites et moyennes organisations, 2 à 6 semaines, y compris la configuration, la migration des archives et la formation.';
$localized['pages']['office-automation']['faq']['fr'][1]['q'] ??= 'Où sont stockées nos données ?';
$localized['pages']['office-automation']['faq']['fr'][1]['a'] ??= 'À votre choix : sur un serveur au sein de votre organisation, ou sur un serveur ServerNet dédié en Iran avec sauvegardes quotidiennes. Dans les deux cas, les données vous appartiennent, avec export complet.';
$localized['pages']['office-automation']['faq']['fr'][2]['q'] ??= 'Est-ce que cela s\'intègre à notre logiciel de comptabilité ?';
$localized['pages']['office-automation']['faq']['fr'][2]['a'] ??= 'Nous l\'évaluons lors de l\'analyse initiale ; les progiciels iraniens courants disposent de voies d\'intégration connues.';
$localized['pages']['app-development']['title']['fr'] ??= 'Développement d\'applications mobiles à Ourmia | Android et iOS — ServerNet';
$localized['pages']['app-development']['desc']['fr'] ??= 'Conception et développement d\'applications mobiles à Ourmia : applications de boutique, de service et d\'entreprise pour Android et iOS, avec panneau d\'administration et support local.';
$localized['pages']['app-development']['h1']['fr'] ??= 'Développement d\'applications mobiles à Ourmia';
$localized['pages']['app-development']['lead']['fr'] ??= 'Une bonne application commence par une idée claire, pas par du code. Nous vérifions d\'abord honnêtement si une application est le bon outil pour votre entreprise — et si c\'est le cas, nous la construisons avec l\'équipe qui développe des logiciels à Ourmia depuis quinze ans.';
$localized['pages']['app-development']['sections']['fr'][0]['h'] ??= 'Application native ou application web ? Nous vous le disons honnêtement';
$localized['pages']['app-development']['sections']['fr'][0]['p'][0] ??= 'De nombreuses entreprises paient pour une application native alors qu\'une application web rapide et installable offrirait le même résultat pour une fraction du coût. Une application en vaut la peine lorsque vous avez besoin de notifications push, d\'un fonctionnement hors ligne, du matériel de l\'appareil — ou de clients qui reviennent chaque jour et devraient avoir votre icône sur leur écran d\'accueil.';
$localized['pages']['app-development']['sections']['fr'][1]['h'] ??= 'Ce que nous développons';
$localized['pages']['app-development']['sections']['fr'][1]['list'][0] ??= 'Applications de boutique — catalogue, panier, paiement, promotions';
$localized['pages']['app-development']['sections']['fr'][1]['list'][1] ??= 'Applications de service et de réservation avec suivi des commandes';
$localized['pages']['app-development']['sections']['fr'][1]['list'][2] ??= 'Applications d\'entreprise : le volet mobile de vos systèmes internes';
$localized['pages']['app-development']['sections']['fr'][1]['list'][3] ??= 'Applications de distribution pour les équipes commerciales terrain';
$localized['pages']['app-development']['sections']['fr'][1]['p'][0] ??= 'Chaque application est livrée avec un panneau d\'administration web, et Android/iOS proviennent d\'une seule base de code — vous ne payez pas pour deux applications.';
$localized['pages']['app-development']['sections']['fr'][2]['h'] ??= 'Le backend est le vrai produit';
$localized['pages']['app-development']['sections']['fr'][2]['p'][0] ??= 'Une application sans backend actif n\'est qu\'une coquille. La vôtre tourne sur l\'infrastructure ServerNet avec supervision et sauvegardes — et si votre base d\'utilisateurs est multipliée par dix, la mise à l\'échelle se fait en un appel téléphonique, pas en crise. Nous gérons aussi la publication sur Myket, Café Bazaar, Google Play et l\'App Store.';
$localized['pages']['app-development']['faq']['fr'][0]['q'] ??= 'De quoi ai-je besoin pour commencer ?';
$localized['pages']['app-development']['faq']['fr'][0]['a'] ??= 'Il suffit d\'une description claire de votre activité et de ce que les utilisateurs doivent faire dans l\'application. Tout le reste avance étape par étape avec nous.';
$localized['pages']['app-development']['faq']['fr'][1]['q'] ??= 'Développez-vous aussi pour iOS ?';
$localized['pages']['app-development']['faq']['fr'][1]['a'] ??= 'Oui — le développement multiplateforme produit Android et iOS à partir d\'une seule base de code.';
$localized['pages']['app-development']['faq']['fr'][2]['q'] ??= 'Qui gère les mises à jour après le lancement ?';
$localized['pages']['app-development']['faq']['fr'][2]['a'] ??= 'Un contrat de support annuel couvre les corrections de bugs et la compatibilité avec les systèmes d\'exploitation ; les nouvelles fonctionnalités sont chiffrées séparément.';
$localized['pages']['erp']['title']['fr'] ??= 'ERP à Ourmia | Ventes, stocks et finances dans un seul système — ServerNet';
$localized['pages']['erp']['desc']['fr'] ??= 'Déploiement ERP à Ourmia pour l\'industrie et le commerce : unifiez ventes, stocks, production et finances. Analyse, déploiement et formation sur site.';
$localized['pages']['erp']['h1']['fr'] ??= 'ERP à Ourmia — quand les tableurs ne suffisent plus';
$localized['pages']['erp']['lead']['fr'] ??= 'Le signe qu\'il vous faut un ERP est simple : les ventes dans un fichier, le stock dans un autre, la comptabilité dans un troisième — et aucun ne concorde. L\'ERP transforme ces îlots en un seul continent, dimensionné pour les entreprises réelles d\'Azerbaïdjan occidental.';
$localized['pages']['erp']['sections']['fr'][0]['h'] ??= 'Un ERP pour les entreprises de taille moyenne, pas seulement pour les géants';
$localized['pages']['erp']['sections']['fr'][0]['p'][0] ??= 'Une usine de cinquante personnes ou une société de négoce avec trois entrepôts connaît les mêmes difficultés qu\'une grande entreprise, à plus petite échelle — et mérite une solution à cette échelle. Nous déployons de façon modulaire : commencez par le domaine le plus problématique (généralement les ventes et les stocks), puis ajoutez des modules une fois chacun stabilisé. Votre organisation n\'a jamais besoin de tout changer du jour au lendemain.';
$localized['pages']['erp']['sections']['fr'][1]['h'] ??= 'Modules';
$localized['pages']['erp']['sections']['fr'][1]['list'][0] ??= 'Ventes et clients — devis, factures, recouvrement, historique complet';
$localized['pages']['erp']['sections']['fr'][1]['list'][1] ??= 'Stocks — stock multi-entrepôts en temps réel, points de réapprovisionnement, inventaires';
$localized['pages']['erp']['sections']['fr'][1]['list'][2] ??= 'Production — nomenclature, planification, prix de revient';
$localized['pages']['erp']['sections']['fr'][1]['list'][3] ??= 'Finance — intégration comptable et rentabilité par produit';
$localized['pages']['erp']['sections']['fr'][1]['list'][4] ??= 'Tableaux de bord — ventes du jour, stocks critiques, créances échues';
$localized['pages']['erp']['sections']['fr'][2]['h'] ??= 'Déploiement sur site, vos données sous votre contrôle';
$localized['pages']['erp']['sections']['fr'][2]['p'][0] ??= 'Nous documentons vos processus réels sur votre site à Urmia, adaptons le système à ceux-ci et restons aux côtés de vos équipes jusqu’à ce que tout soit ancré. Les données ERP — prix de revient, marges, listes clients — sont votre actif le plus sensible ; elles tournent sur un serveur dédié en Iran ou sur votre propre matériel.';
$localized['pages']['erp']['faq']['fr'][0]['q'] ??= 'Combien de temps prend le déploiement d’un ERP ?';
$localized['pages']['erp']['faq']['fr'][0]['a'] ??= 'Le premier module (généralement ventes + stocks) prend 1 à 3 mois ; les modules suivants vont beaucoup plus vite.';
$localized['pages']['erp']['faq']['fr'][1]['q'] ??= 'Qu’advient-il de notre logiciel comptable actuel ?';
$localized['pages']['erp']['faq']['fr'][1]['a'] ??= 'Il reste généralement en place : l’ERP échange des données avec lui, votre comptable conserve ses outils et la double saisie disparaît.';
$localized['pages']['erp']['faq']['fr'][2]['q'] ??= 'À partir de quelle taille un ERP est-il pertinent ?';
$localized['pages']['erp']['faq']['fr'][2]['a'] ??= 'Règle pratique : plus d’un entrepôt, ou plus de deux personnes saisissant les ventes, et des chiffres de fin de mois qui ne s’équilibrent jamais.';
$localized['pages']['seo']['title']['fr'] ??= 'SEO à Urmia | Première page de Google pour le marché local — ServerNet';
$localized['pages']['seo']['desc']['fr'] ??= 'Services SEO à Urmia : SEO local pour les entreprises d’Azerbaïdjan occidental, SEO technique, contenu et rapports mensuels transparents — par une équipe qui se classe avec ses propres méthodes.';
$localized['pages']['seo']['h1']['fr'] ??= 'SEO à Urmia';
$localized['pages']['seo']['lead']['fr'] ??= 'Quand un client à Urmia recherche « prix de X à Urmia », il trouve soit vous, soit votre concurrent. Le SEO est l’ingénierie de ce moment — et nous le pratiquons avec les mêmes méthodes qui classent notre propre site.';
$localized['pages']['seo']['sections']['fr'][0]['h'] ??= 'Le SEO local est un jeu différent';
$localized['pages']['seo']['sections']['fr'][0]['p'][0] ??= 'Se battre au niveau national pour « création de site web » est brutal ; se battre pour « création de site web à Urmia » est gagnable — la plupart des concurrents n’ont jamais créé de vraies pages pour cela. Le SEO local consiste à trouver ces opportunités et à construire une vraie page pour chaque service et chaque ville cible, pas cent copies avec le nom de la ville remplacé.';
$localized['pages']['seo']['sections']['fr'][1]['h'] ??= 'Nos quatre piliers';
$localized['pages']['seo']['sections']['fr'][1]['list'][0] ??= 'SEO technique — vitesse, données structurées, URL propres, santé de l’exploration';
$localized['pages']['seo']['sections']['fr'][1]['list'][1] ??= 'Du contenu qui répond aux vraies questions des clients';
$localized['pages']['seo']['sections']['fr'][1]['list'][2] ??= 'Autorité locale — profils crédibles et liens naturels';
$localized['pages']['seo']['sections']['fr'][1]['list'][3] ??= 'Mesure — rapports mensuels de position/trafic/leads, avec des changements de cap honnêtes';
$localized['pages']['seo']['sections']['fr'][2]['h'] ??= 'Attentes réalistes';
$localized['pages']['seo']['sections']['fr'][2]['p'][0] ??= 'Quiconque promet des résultats en première page en un mois devine ou bluffe. Le SEO montre ses premiers signaux aux mois 2–3 et des résultats stables aux mois 4–6. Notre contrat est mensuel, sans engagement long.';
$localized['pages']['seo']['faq']['fr'][0]['q'] ??= 'Combien coûte le SEO à Urmia ?';
$localized['pages']['seo']['faq']['fr'][0]['a'] ??= 'Selon la concurrence et l’ampleur, cela démarre à quelques millions d’IRT par mois ; après un audit gratuit de votre site, vous obtenez un chiffre exact et un plan sur trois mois.';
$localized['pages']['seo']['faq']['fr'][1]['q'] ??= 'Garantissez-vous les classements ?';
$localized['pages']['seo']['faq']['fr'][1]['a'] ??= 'Aucune agence honnête ne peut le faire — Google n’appartient à personne. Ce que nous garantissons, c’est un travail transparent et de vrais rapports, et nous montrons nos résultats.';
$localized['pages']['seo']['faq']['fr'][2]['q'] ??= 'Mon site a été créé ailleurs. Pouvez-vous faire son SEO ?';
$localized['pages']['seo']['faq']['fr'][2]['a'] ??= 'Oui, après un audit technique. Si la structure bloque le SEO, nous vous indiquons honnêtement le coût de la correction au préalable.';
$localized['pages']['corporate-website']['title']['fr'] ??= 'Création de site web d’entreprise à Urmia | Pour les entreprises sérieuses — ServerNet';
$localized['pages']['corporate-website']['desc']['fr'] ??= 'Création de site web d’entreprise à Urmia pour les industriels, commerçants et sociétés de services : structure professionnelle, bilingue pour l’export, références et hébergement fiable.';
$localized['pages']['corporate-website']['h1']['fr'] ??= 'Conception de site web d\'entreprise à Ourmia';
$localized['pages']['corporate-website']['lead']['fr'] ??= 'Un site web d\'entreprise n\'est pas un terrain de jeu créatif — c\'est un outil pour bâtir la confiance. Un client B2B, une banque, un partenaire étranger ou un responsable d\'appel d\'offres décide en trente secondes s\'il doit vous prendre au sérieux. Un bon site d\'entreprise gagne ces trente secondes.';
$localized['pages']['corporate-website']['sections']['fr'][0]['h'] ??= 'Ce qui rend un site d\'entreprise « sérieux »';
$localized['pages']['corporate-website']['sections']['fr'][0]['p'][0] ??= 'Une structure claire — qui vous êtes, ce que vous faites, comment vous joindre, en deux clics. Une identité formelle : numéros d\'enregistrement, licences, certificats, une adresse réelle. Et un design réfléchi dans vos couleurs d\'entreprise, pas un modèle vu sur dix autres sites locaux. Nous complétons cela par un rendu mobile impeccable, la rapidité et le schéma d\'organisation pour Google.';
$localized['pages']['corporate-website']['sections']['fr'][1]['h'] ??= 'Pour les exportateurs : sites bilingues et trilingues';
$localized['pages']['corporate-website']['sections']['fr'][1]['p'][0] ??= 'L\'Azerbaïdjan occidental est une province frontalière ; ses entreprises sérieuses commercent avec la Türkiye et l\'Irak. Votre site d\'entreprise peut parler persan, turc et anglais dès le premier jour — avec une traduction commerciale appropriée — et être hébergé sur nos serveurs européens afin de se charger rapidement pour les partenaires étrangers. Pour un partenaire étranger, votre site web est la première référence de votre entreprise.';
$localized['pages']['corporate-website']['sections']['fr'][2]['h'] ??= 'Nous rédigeons aussi le contenu';
$localized['pages']['corporate-website']['sections']['fr'][2]['p'][0] ??= 'La plupart des projets de site d\'entreprise s\'enlisent sur « À propos de nous ». Notre équipe de contenu vous interroge une fois et rédige les textes officiels — histoire, lignes de production, certificats, projets phares. Vous validez seulement.';
$localized['pages']['corporate-website']['faq']['fr'][0]['q'] ??= 'Combien de pages, et combien ça coûte ?';
$localized['pages']['corporate-website']['faq']['fr'][0]['a'] ??= 'Généralement 8 à 20 pages : accueil, à propos, produits/services, projets, certificats, contact. À partir d\'environ 25M IRT ; les versions multilingues sont devisées séparément.';
$localized['pages']['corporate-website']['faq']['fr'][1]['q'] ??= 'Pouvez-vous conserver notre domaine et notre référencement actuels ?';
$localized['pages']['corporate-website']['faq']['fr'][1]['a'] ??= 'Oui — nous conservons votre domaine et mettons en place des redirections appropriées afin que le référencement Google existant soit transféré. Ce type de migration est notre spécialité.';
$localized['pages']['corporate-website']['faq']['fr'][2]['q'] ??= 'Faites-vous aussi les logos et la photographie ?';
$localized['pages']['corporate-website']['faq']['fr'][2]['a'] ??= 'Oui — création de logo et d\'identité avec nos designers, et la photographie industrielle peut être organisée pour Ourmia et ses environs.';
$localized['pages']['ecommerce-website']['title']['fr'] ??= 'Conception de site e-commerce à Ourmia | Une vraie boutique en ligne — ServerNet';
$localized['pages']['ecommerce-website']['desc']['fr'] ??= 'Conception de boutique en ligne à Ourmia : passerelle de paiement, gestion des stocks, livraison et sceau de confiance — hébergée sur l\'infrastructure propre de ServerNet pour résister à votre campagne la plus chargée.';
$localized['pages']['ecommerce-website']['h1']['fr'] ??= 'Conception de site e-commerce à Ourmia';
$localized['pages']['ecommerce-website']['lead']['fr'] ??= 'Une boutique en ligne n\'est pas un site web — c\'est une unité de vente qui doit fonctionner chaque jour : prendre des commandes, encaisser les paiements, suivre le stock, expédier. Nous la construisons comme une unité commerciale, pas comme une vitrine.';
$localized['pages']['ecommerce-website']['sections']['fr'][0]['h'] ??= 'Tout ce dont une boutique a besoin, dès le premier jour';
$localized['pages']['ecommerce-website']['sections']['fr'][0]['list'][0] ??= 'Passerelle de paiement bancaire directe avec règlement quotidien';
$localized['pages']['ecommerce-website']['sections']['fr'][0]['list'][1] ??= 'Gestion automatique des stocks avec alertes de stock faible et prise en charge de plusieurs entrepôts';
$localized['pages']['ecommerce-website']['sections']['fr'][0]['list'][2] ??= 'Livraison : tarifs de coursier urbain pour Ourmia, poste pour le reste de l\'Iran';
$localized['pages']['ecommerce-website']['sections']['fr'][0]['list'][3] ??= 'Accompagnement pour le sceau de confiance (Enamad) jusqu\'à l\'approbation';
$localized['pages']['ecommerce-website']['sections']['fr'][0]['list'][4] ??= 'Codes de réduction, campagnes et un panneau d\'administration simple';
$localized['pages']['ecommerce-website']['sections']['fr'][1]['h'] ??= 'Hébergement : là où les boutiques meurent ou vendent';
$localized['pages']['ecommerce-website']['sections']['fr'][1]['p'][0] ??= 'Une boutique sur un hébergement mutualisé bon marché ne survit pas à sa première campagne sérieuse : vous faites de la publicité, le trafic arrive, le site rampe, et les clients payants abandonnent leur panier. Nos boutiques tournent sur l\'infrastructure ServerNet et sont testées en charge avant le lancement. L\'hébergement iranien garde la boutique rapide et accessible pour les clients locaux même pendant les perturbations internationales.';
$localized['pages']['ecommerce-website']['sections']['fr'][2]['h'] ??= 'Ventes organiques : les clients qui viennent d\'eux-mêmes';
$localized['pages']['ecommerce-website']['sections']['fr'][2]['p'][0] ??= 'La publicité cesse de vendre dès que vous arrêtez de payer ; le SEO est un actif. Nous construisons les pages produits et catégories pour la recherche dès le départ — schéma produit enrichi et une structure propre qui reste propre à mille produits.';
$localized['pages']['ecommerce-website']['faq']['fr'][0]['q'] ??= 'Combien coûte une boutique en ligne ?';
$localized['pages']['ecommerce-website']['faq']['fr'][0]['a'] ??= 'À partir d\'environ 40M IRT pour une boutique standard ; les intégrations spéciales (comptabilité, entrepôt, application) sont chiffrées de manière transparente avant le contrat.';
$localized['pages']['ecommerce-website']['faq']['fr'][1]['q'] ??= 'Qui saisit les produits ?';
$localized['pages']['ecommerce-website']['faq']['fr'][1]['a'] ??= 'La saisie initiale est convenue dans un sens ou dans l\'autre ; vous recevez une formation, et l\'import en masse depuis Excel est disponible pour les grands catalogues.';
$localized['pages']['ecommerce-website']['faq']['fr'][2]['q'] ??= 'Et les marketplaces ?';
$localized['pages']['ecommerce-website']['faq']['fr'][2]['a'] ??= 'Les marketplaces sont un canal complémentaire : elles prennent une commission et possèdent le client. Votre propre boutique signifie marge complète et propriété du client — les vendeurs intelligents utilisent les deux.';
$localized['pages']['portfolio']['title']['fr'] ??= 'Portfolio de création de sites web à Ourmia | Projets ServerNet';
$localized['pages']['portfolio']['desc']['fr'] ??= 'Le portfolio de création de sites web de ServerNet à Ourmia et en Azerbaïdjan occidental : projets d\'entreprise, e-commerce et organisationnels — quinze ans de travail réel pour de vraies entreprises locales.';
$localized['pages']['portfolio']['h1']['fr'] ??= 'Notre portfolio de création de sites web à Ourmia';
$localized['pages']['portfolio']['lead']['fr'] ??= 'Avant de comparer les prix, comparez les portfolios — et pas seulement des captures d\'écran : ouvrez les sites en ligne, ressentez la vitesse et, si possible, parlez aux propriétaires. Notre portfolio est constitué de vrais projets pour de vraies entreprises de cette province.';
$localized['pages']['portfolio']['sections']['fr'][0]['h'] ??= 'Pourquoi un portfolio local compte davantage';
$localized['pages']['portfolio']['sections']['fr'][0]['p'][0] ??= 'N\'importe qui peut coller de jolies captures d\'écran. Ce qui ne peut pas être falsifié, c\'est un client local : le propriétaire de la boutique ou le directeur de l\'usine est dans cette ville, et vous pouvez lui demander directement comment s\'est passée la collaboration. Lors d\'une réunion en face à face, nous montrons des projets en ligne pertinents pour votre secteur — avec l\'accord de leurs propriétaires, y compris de vrais chiffres de trafic.';
$localized['pages']['portfolio']['sections']['fr'][1]['h'] ??= 'Où nous avons livré';
$localized['pages']['portfolio']['sections']['fr'][1]['list'][0] ??= 'Sites d\'entreprise pour fabricants et commerçants dans toute la province';
$localized['pages']['portfolio']['sections']['fr'][1]['list'][1] ??= 'E-commerce de détail et de distribution';
$localized['pages']['portfolio']['sections']['fr'][1]['list'][2] ??= 'Portails organisationnels avec utilisateurs internes';
$localized['pages']['portfolio']['sections']['fr'][1]['list'][3] ??= 'Services médicaux, éducatifs, juridiques et touristiques';
$localized['pages']['portfolio']['sections']['fr'][1]['list'][4] ??= 'Projets multilingues pour exportateurs vers la Türkiye et l\'Irak';
$localized['pages']['portfolio']['sections']['fr'][2]['h'] ??= 'Notre véritable indicateur de succès';
$localized['pages']['portfolio']['sections']['fr'][2]['p'][0] ??= 'Un beau site abandonné en six mois est un échec. Notre fierté, ce sont les projets qui continuent de fonctionner et les propriétaires qui sont encore nos clients des années plus tard — la fidélisation des clients est le portfolio le plus honnête que nous ayons.';
$localized['pages']['portfolio']['faq']['fr'][0]['q'] ??= 'Pourquoi le portfolio complet n\'est-il pas public ?';
$localized['pages']['portfolio']['faq']['fr'][0]['a'] ??= 'Certains clients d\'entreprise préfèrent ne pas être présentés publiquement ; nous le respectons et partageons des exemples pertinents lors des réunions, avec leur accord.';
$localized['pages']['portfolio']['faq']['fr'][1]['q'] ??= 'Puis-je parler à vos anciens clients ?';
$localized['pages']['portfolio']['faq']['fr'][1]['a'] ??= 'Oui — pour les projets sérieux, nous fournissons des références ; quelques courts appels valent mieux que des pages de publicité.';
$localized['pages']['portfolio']['faq']['fr'][2]['q'] ??= 'Vous n\'avez pas d\'exemple dans mon secteur. Est-ce un problème ?';
$localized['pages']['portfolio']['faq']['fr'][2]['a'] ??= 'Les schémas de vente et de confiance se transposent d\'un secteur à l\'autre ; ce qui est spécifique, c\'est votre connaissance de votre métier, et cela commence dès la première réunion.';
$localized['pages']['support']['title']['fr'] ??= 'Maintenance de sites web à Ourmia | Sécurité, sauvegardes, mises à jour — ServerNet';
$localized['pages']['support']['desc']['fr'] ??= 'Support et maintenance de sites web à Ourmia : surveillance, sauvegardes, sécurité et corrections avec de vrais délais de réponse — pour les sites créés par ServerNet ou par d\'autres.';
$localized['pages']['support']['h1']['fr'] ??= 'Support de sites web à Ourmia';
$localized['pages']['support']['lead']['fr'] ??= 'Un site web, c\'est comme une boutique : le construire se fait une fois, le garder ouvert est un travail quotidien. Le support signifie que quelqu\'un s\'assure que votre site est en ligne, sécurisé et sauvegardé — et répond, dans cette ville, quand quelque chose tombe en panne.';
$localized['pages']['support']['sections']['fr'][0]['h'] ??= 'Ce que couvre notre support';
$localized['pages']['support']['sections']['fr'][0]['list'][0] ??= 'Surveillance de la disponibilité 24/7 pour détecter les incidents au plus tôt';
$localized['pages']['support']['sections']['fr'][0]['list'][1] ??= 'Sauvegardes quotidiennes hors site';
$localized['pages']['support']['sections']['fr'][0]['list'][2] ??= 'Mises à jour de sécurité du cœur et des extensions, SSL, surveillance des intrusions';
$localized['pages']['support']['sections']['fr'][0]['list'][3] ??= 'Correction des pannes avec des priorités claires — des erreurs de paiement aux écrans blancs';
$localized['pages']['support']['sections']['fr'][0]['list'][4] ??= 'Un quota mensuel de modifications de contenu';
$localized['pages']['support']['sections']['fr'][0]['list'][5] ??= 'Un rapport mensuel : ce qui s\'est passé, ce que nous avons fait';
$localized['pages']['support']['sections']['fr'][1]['h'] ??= 'Nous reprenons des sites créés par n\'importe qui';
$localized['pages']['support']['sections']['fr'][1]['p'][0] ??= 'Votre prestataire ne répond peut-être plus. Notre routine de reprise est bien rodée : récupérer les accès, réaliser un audit technique et de sécurité, faire une sauvegarde complète, dresser un état des lieux — puis vous décidez entre un accompagnement continu ou un sauvetage ponctuel. La migration vers l\'hébergement ServerNet est gratuite et constitue généralement la première amélioration visible.';
$localized['pages']['support']['sections']['fr'][2]['h'] ??= 'Des tarifs clairs, sans engagement';
$localized['pages']['support']['sections']['fr'][2]['p'][0] ??= 'Trois formules mensuelles simples selon la criticité du site et le nombre de modifications dont vous avez besoin. Aucun contrat de longue durée imposé : dès le mois où vous n\'êtes pas satisfait, vous partez avec tous vos accès et sauvegardes. Le client qui peut partir et ne le fait pas — voilà notre stratégie de fidélisation.';
$localized['pages']['support']['faq']['fr'][0]['q'] ??= 'Prenez-vous en charge les sites WordPress ?';
$localized['pages']['support']['faq']['fr'][0]['a'] ??= 'Oui — WordPress est le système que nous reprenons le plus souvent : mises à jour sécurisées, nettoyage des malwares et optimisation de la vitesse.';
$localized['pages']['support']['faq']['fr'][1]['q'] ??= 'Mon site a été piraté. Pouvez-vous m\'aider ?';
$localized['pages']['support']['faq']['fr'][1]['a'] ??= 'Oui, le nettoyage et la récupération font partie de notre routine : nous colmatons la faille, nettoyons le code et vous expliquons comment l\'intrusion s\'est produite.';
$localized['pages']['support']['faq']['fr'][2]['q'] ??= 'Quel est l\'engagement minimum ?';
$localized['pages']['support']['faq']['fr'][2]['a'] ??= 'Un mois. Le renouvellement est mensuel et facultatif.';
$localized['ui']['consult_short']['ar'] ??= 'استشارة مجانية';
$localized['ui']['free_consult']['ar'] ??= 'اطلب استشارة مجانية';
$localized['ui']['portfolio_btn']['ar'] ??= 'أعمالنا';
$localized['ui']['call_office']['ar'] ??= 'اتصل بمكتبنا في أورمية';
$localized['ui']['all_services']['ar'] ??= 'جميع خدماتنا في أورمية';
$localized['ui']['all_services_s']['ar'] ??= 'جميع خدماتنا';
$localized['ui']['services_kicker']['ar'] ??= 'الخدمات';
$localized['ui']['services_h2']['ar'] ??= 'ما يمكننا بناؤه لك';
$localized['ui']['services_p']['ar'] ??= 'لكل خدمة صفحتها الخاصة التي تتضمن سير العمل وإرشادات التسعير وإجابات عن الأسئلة الشائعة.';
$localized['ui']['cities_kicker']['ar'] ??= 'أذربيجان الغربية';
$localized['ui']['cities_h2']['ar'] ??= 'خدماتنا في جميع أنحاء المحافظة';
$localized['ui']['cities_p']['ar'] ??= 'من خوي إلى مهاباد، تُدار المشاريع من مكتبنا في أورمية، مع زيارات ميدانية عند الحاجة.';
$localized['ui']['webdesign_in']['ar'] ??= 'تصميم المواقع في';
$localized['ui']['faq_kicker']['ar'] ??= 'الأسئلة الشائعة';
$localized['ui']['faq_h2']['ar'] ??= 'أسئلة نسمعها قبل كل مشروع';
$localized['ui']['identity_h2']['ar'] ??= 'شركة حقيقية ومسجلة في %s';
$localized['ui']['office_line']['ar'] ??= 'مكتبنا: %s.';
$localized['ui']['phone_line']['ar'] ??= 'هاتف المكتب:';
$localized['ui']['first_free']['ar'] ??= 'الاستشارة الأولى مجانية وبدون أي التزام.';
$localized['ui']['related_kicker']['ar'] ??= 'ذات صلة';
$localized['ui']['related_h2']['ar'] ??= 'خدمات ذات صلة في أورمية';
$localized['ui']['hub_link']['ar'] ??= 'مركز أورمية';
$localized['ui']['hub_urmia']['ar'] ??= 'أورمية (المركز)';
$localized['ui']['other_cities']['ar'] ??= 'مدن أخرى في المحافظة';
$localized['ui']['cta_h2']['ar'] ??= 'ابدأ مشروعك باجتماع بدون أي التزام';
$localized['ui']['cta_p']['ar'] ??= 'أخبرنا بما تحتاجه — حضوريًا في أورمية أو عبر مكالمة فيديو — وسنعود إليك بعرض فني ومالي واضح.';
$localized['ui']['cta_btn']['ar'] ??= 'احجز اجتماعًا';
$localized['ui']['start_talk']['ar'] ??= 'ابدأ المحادثة';
$localized['ui']['crumb_home']['ar'] ??= 'الرئيسية';
$localized['ui']['crumb_hub']['ar'] ??= 'خدمات أورمية';
$localized['ui']['badge_hub']['ar'] ??= '%s · رقم التسجيل %s · منذ %s';
$localized['ui']['badge_page']['ar'] ??= '%s · %s · منذ %s';
$localized['ui']['city_why_h2']['ar'] ??= 'لماذا تحتاج الشركات في %s إلى موقع إلكتروني احترافي';
$localized['ui']['city_srv_h2']['ar'] ??= 'ما نقدمه في %s';
$localized['ui']['city_flow_h2']['ar'] ??= 'كيف نعمل مع الشركات خارج أورمية';
$localized['ui']['city_cta_h2']['ar'] ??= 'عملك في %s — موقعك الإلكتروني جاهز للعمل';
$localized['ui']['city_cta_p']['ar'] ??= 'أخبرنا بما تحتاجه في مكالمة قصيرة واحصل على عرض فني ومالي واضح — بدون أي التزامات.';
$localized['ui']['city_title']['ar'] ??= 'تصميم المواقع في %s | ServerNet — مسجلة في أذربيجان الغربية';
$localized['ui']['city_desc']['ar'] ??= 'تصميم المواقع في %s من ServerNet: مواقع للشركات والتجارة الإلكترونية والخدمات مستضافة على بنيتنا التحتية الخاصة، مع تحسين محركات البحث المحلي ودعم حقيقي من عاصمة المحافظة. منذ 2009.';
$localized['ui']['city_lead']['ar'] ??= 'مواقع إلكترونية ومتاجر عبر الإنترنت وبرمجيات للشركات في %s — من شركة مسجلة في هذه المحافظة منذ 2009 وتدير بنيتها التحتية الخاصة للاستضافة.';
$localized['ui']['city_ld_desc']['ar'] ??= 'خدمات تصميم المواقع والبرمجيات للشركات في %s، أذربيجان الغربية.';
$localized['identity']['company']['ar'] ??= 'Etminan Dadeh Pardazan Danesh Co.';
$localized['identity']['city']['ar'] ??= 'أورمية';
$localized['identity']['province']['ar'] ??= 'أذربيجان الغربية';
$localized['identity_body']['ar'] ??= '«%BRAND%» هي العلامة التجارية لـ <b>%COMPANY%</b>، المسجلة في %CITY% (رقم التسجيل %REG%) والنشطة منذ %SINCE% في تصميم المواقع والبرمجيات والبنية التحتية للاستضافة. ندير مجموعات خوادمنا الخاصة في إيران وألمانيا.';
$localized['hub']['title']['ar'] ??= 'خدمات تصميم المواقع والبرمجيات في أورمية | ServerNet — منذ 2009';
$localized['hub']['desc']['ar'] ??= 'خدمات ServerNet في أورمية: تصميم المواقع، التجارة الإلكترونية، تطبيقات الهاتف المحمول، تحسين محركات البحث، أتمتة المكاتب وأنظمة ERP — من شركة محلية مسجلة تمتلك بنيتها التحتية الخاصة للاستضافة وتقدم دعمًا حضوريًا.';
$localized['hub']['h1']['ar'] ??= 'خدمات تصميم المواقع والبرمجيات في أورمية';
$localized['hub']['lead']['ar'] ??= 'تبني ServerNet المواقع الإلكترونية والبرمجيات والبنية التحتية في أورمية منذ 2009 — شركة مسجلة في هذه المدينة تستضيف موقعك على خوادمها الخاصة وتدعمه حضوريًا، لا عبر قائمة تذاكر بعيدة.';
$localized['hub']['infra_h2']['ar'] ??= 'موقعك يعمل على بنيتنا التحتية الخاصة، لا على استضافة مستأجرة';
$localized['hub']['infra_p1']['ar'] ??= 'تكاد كل وكالة مواقع تستأجر الاستضافة من جهة أخرى؛ وعندما يحدث عطل، لا يمكنها سوى فتح تذكرة والانتظار. ServerNet هي نفسها شركة استضافة: مجموعات خوادمنا في مراكز بيانات إيرانية وألمانية يديرها فريقنا التقني مباشرة — من العتاد إلى الشبكة.';
$localized['hub']['infra_p2']['ar'] ??= 'بالنسبة لك، هذا يعني مسؤولًا واحدًا مسؤولًا عن كل طبقة، وسرعة واستقرارًا نضمنهما بأنفسنا، و<b>استمرارية الأعمال أثناء انقطاعات الاتصال</b> — فالمواقع المستضافة في إيران تبقى متاحة للعملاء المحليين حتى عندما تتعطل الروابط الدولية.';
$localized['hub']['years_h2']['ar'] ??= 'خمسة عشر عاماً في مدينة واحدة';
$localized['hub']['years_p']['ar'] ??= '"%BRAND%" هي علامة <b>%COMPANY%</b> التجارية — مسجلة في %CITY% برقم %REG%، ونشطة منذ %SINCE%. عملاؤنا في هذه المدينة، يعرفون بعضهم بعضاً، ويمكنك التحدث إلى عدة منهم قبل التوقيع على أي شيء. السمعة المبنية في مدينة صغيرة أكثر هشاشة — وبالتالي أكثر واقعية — من أي إعلان.';
$localized['hub']['cta_h2']['ar'] ??= 'ابدأ باجتماع دون أي التزام';
$localized['hub']['cta_p']['ar'] ??= 'صف لنا عملك؛ وسنخبرك بصراحة بما تحتاجه، وكم يكلف، وكم يستغرق من الوقت.';
$localized['hub']['ld_name']['ar'] ??= 'خدمات تصميم المواقع والبرمجيات في أورمية';
$localized['hub']['ld_desc']['ar'] ??= 'تصميم المواقع، والتجارة الإلكترونية، وتطبيقات الهاتف المحمول، وتحسين محركات البحث، وأتمتة المكاتب، وأنظمة ERP في أورمية وأذربيجان الغربية.';
$localized['city_names']['khoy']['ar'] ??= 'خوي';
$localized['city_names']['salmas']['ar'] ??= 'سلماس';
$localized['city_names']['mahabad']['ar'] ??= 'مهاباد';
$localized['city_names']['bukan']['ar'] ??= 'بوكان';
$localized['city_names']['miandoab']['ar'] ??= 'مياندوآب';
$localized['city_names']['piranshahr']['ar'] ??= 'بيرانشهر';
$localized['city_names']['naqadeh']['ar'] ??= 'نقده';
$localized['city_names']['takab']['ar'] ??= 'تكاب';
$localized['city_names']['shahin-dej']['ar'] ??= 'شاهين دج';
$localized['city_names']['maku']['ar'] ??= 'ماكو';
$localized['city_names']['bazargan']['ar'] ??= 'بازرغان';
$localized['city_names']['sardasht']['ar'] ??= 'سردشت';
$localized['city_names']['oshnavieh']['ar'] ??= 'أشنوية';
$localized['city_names']['poldasht']['ar'] ??= 'بول دشت';
$localized['city_names']['showt']['ar'] ??= 'شوط';
$localized['city_names']['chaldoran']['ar'] ??= 'تشالدران';
$localized['city_names']['qarah-ziaeddin']['ar'] ??= 'قره ضياء الدين';
$localized['city_body']['ar'][0] ??= 'تتنافس الشركات في %CITY% خارج شارعها بكثير: يتحقق العملاء منك على Google قبل أن يتصلوا بك أصلاً. الموقع الإلكتروني الاحترافي — السريع والآمن والمفهرس بشكل صحيح — هو الطريقة التي تكسب بها شركة محلية في %CITY% ذلك الانطباع الأول.';
$localized['city_body']['ar'][1] ??= 'ServerNet شركة برمجيات واستضافة مسجلة مقرها أورمية، وتعمل في جميع أنحاء أذربيجان الغربية منذ 2009. نصمم مواقع الشركات والمتاجر الإلكترونية، ونشغلها على بنيتنا التحتية الخاصة في إيران وألمانيا، وندعمها بفريق محلي حقيقي. للشركات في %CITY% نتولى كل شيء عن بُعد، مع ترتيب اجتماعات حضورية عند الحاجة.';
$localized['city_services']['web-design']['t']['ar'] ??= 'تصميم المواقع';
$localized['city_services']['web-design']['d']['ar'] ??= 'من المواقع التعريفية إلى البوابات المؤسسية، بتصميم مخصص مع تحسين محركات البحث المحلي';
$localized['city_services']['ecommerce-website']['t']['ar'] ??= 'المتاجر الإلكترونية';
$localized['city_services']['ecommerce-website']['d']['ar'] ??= 'بوابة الدفع والمخزون وأسعار الشحن مهيأة لـ %CITY%';
$localized['city_services']['corporate-website']['t']['ar'] ??= 'مواقع الشركات';
$localized['city_services']['corporate-website']['d']['ar'] ??= 'للشركات التي تتعامل بعقود ومناقصات مؤسسية';
$localized['city_services']['seo']['t']['ar'] ??= 'تحسين محركات البحث المحلي';
$localized['city_services']['seo']['d']['ar'] ??= 'الظهور في عمليات البحث "في %CITY%"، حيث لا يزال المنافسة منخفضة';
$localized['city_services']['app-development']['t']['ar'] ??= 'تطبيقات الهاتف المحمول والبرمجيات المخصصة';
$localized['city_services']['app-development']['d']['ar'] ??= 'للشركات التي تحتاج إلى أدواتها الخاصة';
$localized['city_services']['support']['t']['ar'] ??= 'صيانة المواقع';
$localized['city_services']['support']['d']['ar'] ??= 'نتولى موقعك الحالي، أياً كان من بناه';
$localized['city_flow']['ar'][0] ??= 'يُعقد الاجتماع الأول عبر الهاتف أو الفيديو، ويمكن ترتيب زيارات حضورية في %CITY%. العقود والمدفوعات على مراحل، وتدريب لوحة الإدارة يُقدَّم عن بُعد، وبعد التسليم يكون لديك خط مباشر مع الفريق التقني في عاصمة المحافظة — لا طابور تذاكر على الجانب الآخر من البلاد.';
$localized['city_flow']['ar'][1] ??= 'يُستضاف موقعك على بنية ServerNet التحتية الخاصة: السرعة والنسخ الاحتياطي اليومي والأمان لها مسؤول واحد، والاستضافة الإيرانية تُبقي موقعك متاحاً للعملاء المحليين حتى أثناء انقطاعات الاتصال الدولية.';
$localized['pages']['web-design']['title']['ar'] ??= 'تصميم المواقع في أورمية | ServerNet — منذ 2009';
$localized['pages']['web-design']['desc']['ar'] ??= 'تصميم مواقع احترافي في أورمية من ServerNet: تصميم مخصص، واستضافة على بنيتنا التحتية الخاصة، وتحسين محركات البحث المحلي، ودعم حضوري. شركة مسجلة بخبرة 15 عاماً.';
$localized['pages']['web-design']['h1']['ar'] ??= 'تصميم المواقع في أورمية';
$localized['pages']['web-design']['lead']['ar'] ??= 'نبني المواقع في أورمية منذ 2009 — ليس كوكالة إعادة بيع، بل كشركة تملك بنيتها التحتية للاستضافة. يعمل موقعك على خوادمنا، ويدعمه فريق في هذه المدينة، ومُحسَّن لهذا السوق.';
$localized['pages']['web-design']['sections']['ar'][0]['h'] ??= 'شريك محلي، لا طابور تذاكر عن بُعد';
$localized['pages']['web-design']['sections']['ar'][0]['p'][0] ??= 'عندما يكون مصمم موقعك في مدينة أخرى، يصبح كل تغيير تذكرة دعم. ServerNet مسجلة في أورمية (رقم التسجيل 19523) وخدمت الشركات في جميع أنحاء أذربيجان الغربية منذ 2009 — يمكنك مقابلتنا شخصياً، ومشاهدة مشاريع حية، ومعرفة من هو المسؤول بالضبط عن موقعك.';
$localized['pages']['web-design']['sections']['ar'][1]['h'] ??= 'الفرق: بنيتنا التحتية الخاصة';
$localized['pages']['web-design']['sections']['ar'][1]['p'][0] ??= 'تكاد كل وكالة تستأجر الاستضافة من جهة أخرى. أما ServerNet فهي بحد ذاتها شركة استضافة، لديها مجموعات خوادم في إيران وألمانيا تحت إدارتنا الخاصة. إذا تباطأ موقعك، نعالج السبب — ولا نفتح تذكرة دعم مع طرف ثالث. والاستضافة الإيرانية تُبقي موقعك متاحًا للعملاء المحليين حتى أثناء انقطاعات الاتصال الدولية.';
$localized['pages']['web-design']['sections']['ar'][2]['h'] ??= 'ما نبنيه';
$localized['pages']['web-design']['sections']['ar'][2]['p'][0] ??= 'مواقع الشركات، المتاجر الإلكترونية مع تكامل الدفع، مواقع الحجز والخدمات، البوابات متعددة الأقسام — ومواقع ثنائية أو ثلاثية اللغة (الفارسية/التركية/الإنجليزية) للمصدّرين والأعمال العابرة للحدود العاملة مع تركيا والعراق.';
$localized['pages']['web-design']['sections']['ar'][2]['list'][0] ??= 'عقد مكتوب ثابت مع دفعات مرحلية';
$localized['pages']['web-design']['sections']['ar'][2]['list'][1] ??= 'تصميم متجاوب وتحسين محركات بحث تقني من اليوم الأول';
$localized['pages']['web-design']['sections']['ar'][2]['list'][2] ??= 'استضافة السنة الأولى على بنيتنا التحتية الخاصة مشمولة';
$localized['pages']['web-design']['sections']['ar'][2]['list'][3] ??= 'تدريب عملي على لوحة الإدارة';
$localized['pages']['web-design']['faq']['ar'][0]['q'] ??= 'كم يستغرق بناء الموقع؟';
$localized['pages']['web-design']['faq']['ar'][0]['a'] ??= 'يستغرق موقع الشركة عادةً 2–4 أسابيع والمتجر الإلكتروني 4–8 أسابيع. الجدول الزمني الدقيق يُثبَّت في العقد.';
$localized['pages']['web-design']['faq']['ar'][1]['q'] ??= 'هل أملك الموقع بعد ذلك؟';
$localized['pages']['web-design']['faq']['ar'][1]['a'] ??= 'نعم — النطاق يُسجَّل باسمك وتحصل على صلاحية إدارية كاملة مع التدريب. لا يوجد ارتباط إلزامي بـ ServerNet.';
$localized['pages']['web-design']['faq']['ar'][2]['q'] ??= 'هل يمكنكم إعادة تصميم موقعي الحالي؟';
$localized['pages']['web-design']['faq']['ar'][2]['a'] ??= 'نعم. نراجع الموقع الحالي أولًا؛ وإذا كانت بنيته سليمة نعيد التصميم فوقه ونحافظ على محتواك الحالي وتحسين محركات البحث. الانتقال إلى استضافتنا مجاني.';
$localized['pages']['web-design-price']['title']['ar'] ??= 'تكلفة الموقع في أورمية | أسعار شفافة — ServerNet';
$localized['pages']['web-design-price']['desc']['ar'] ??= 'أسعار تصميم المواقع في أورمية: مواقع الشركات والتجارة الإلكترونية والمواقع المؤسسية. يُثبَّت السعر قبل أن نبدأ ويشمل استضافة السنة الأولى على بنية ServerNet التحتية.';
$localized['pages']['web-design-price']['h1']['ar'] ??= 'أسعار المواقع في أورمية';
$localized['pages']['web-design-price']['lead']['ar'] ??= 'بعد خمسة عشر عامًا من المشاريع في أورمية، نعرف بدقة تكلفة بناء كل نوع من المواقع — لذلك نثبّت السعر قبل أن نبدأ، ولا يتغير في منتصف المشروع.';
$localized['pages']['web-design-price']['sections']['ar'][0]['h'] ??= 'ما الذي يحدد السعر فعليًا';
$localized['pages']['web-design-price']['sections']['ar'][0]['p'][0] ??= 'ثلاثة عوامل: عدد الصفحات وتعقيدها، والميزات المخصصة (بوابة الدفع، الحجز، تعدد اللغات، التكامل المحاسبي)، والمحتوى الذي يجب إنتاجه. وما لا ينبغي أبدًا أن يرفع السعر هو الوسيط — ولأن التصميم والاستضافة كلاهما داخلي، فهذه الطبقة غير موجودة أصلًا.';
$localized['pages']['web-design-price']['sections']['ar'][0]['p'][1] ??= 'النطاقات المعتادة: مواقع تعريفية من نحو 15M IRT، ومواقع شركات كاملة من نحو 25M، والمتاجر الإلكترونية من نحو 40M. الرقم الدقيق يُثبَّت في الاجتماع الأول — قبل توقيع أي عقد، لا بعده.';
$localized['pages']['web-design-price']['sections']['ar'][1]['h'] ??= 'مشمول دون تكلفة إضافية';
$localized['pages']['web-design-price']['sections']['ar'][1]['list'][0] ??= 'استضافة السنة الأولى على بنيتنا التحتية الخاصة';
$localized['pages']['web-design-price']['sections']['ar'][1]['list'][1] ??= 'شهادة SSL والتركيب والتجديدات';
$localized['pages']['web-design-price']['sections']['ar'][1]['list'][2] ??= 'تصميم متجاوب مع الهواتف';
$localized['pages']['web-design-price']['sections']['ar'][1]['list'][3] ??= 'تحسين محركات البحث التقني: السرعة، والبيانات المنظمة، وخريطة الموقع، وعناوين URL نظيفة';
$localized['pages']['web-design-price']['sections']['ar'][1]['list'][4] ??= 'تدريب على لوحة الإدارة';
$localized['pages']['web-design-price']['sections']['ar'][1]['list'][5] ??= 'نسخ احتياطية ومراقبة منتظمة';
$localized['pages']['web-design-price']['sections']['ar'][2]['h'] ??= 'لماذا تنتهي العروض الرخيصة جدًا بتكلفة أعلى';
$localized['pages']['web-design-price']['sections']['ar'][2]['p'][0] ??= 'العرض الأدنى عادةً يعني قالبًا جاهزًا على استضافة مشتركة مستأجرة، بلا تحسين لمحركات البحث ولا دعم. وبعد ستة أشهر، يكلف إنقاذه أكثر مما كان سيكلف بناؤه بشكل صحيح. إذا كانت ميزانيتك محدودة، نقلّص النطاق — لا الجودة — ونصمم مسار ترقية حتى لا يُهدر شيء.';
$localized['pages']['web-design-price']['faq']['ar'][0]['q'] ??= 'ما أرخص موقع تبنونه؟';
$localized['pages']['web-design-price']['faq']['ar'][0]['a'] ??= 'موقع تعريفي متعدد الصفحات من نحو 15M IRT. لا ننزل عن ذلك — فالنتيجة لن تكون شيئًا نستطيع الوقوف خلفه.';
$localized['pages']['web-design-price']['faq']['ar'][1]['q'] ??= 'ما التكاليف المستمرة؟';
$localized['pages']['web-design-price']['faq']['ar'][1]['a'] ??= 'فقط تجديد الاستضافة والنطاقات بأسعارنا العامة. لا توجد رسوم دعم إلزامية.';
$localized['pages']['web-design-price']['faq']['ar'][2]['q'] ??= 'هل يجب أن أقارن عروض الأسعار؟';
$localized['pages']['web-design-price']['faq']['ar'][2]['a'] ??= 'بالتأكيد — لكن قارن ثلاثة أمور: من تستضيف الموقع، وما تحسين محركات البحث المشمول، ومن يدعمه بعد التسليم. هنا تختلف العروض حقًا.';
$localized['pages']['software-company']['title']['ar'] ??= 'شركة برمجيات في أورمية | ServerNet';
$localized['pages']['software-company']['desc']['ar'] ??= 'شركة برمجيات مسجلة في أورمية (رقم التسجيل 19523): برمجيات ويب مخصصة، وأتمتة المكاتب، وأنظمة ERP، والبنية التحتية للشبكات للمؤسسات في أذربيجان الغربية منذ 2009.';
$localized['pages']['software-company']['h1']['ar'] ??= 'شركة برمجيات في أورمية';
$localized['pages']['software-company']['lead']['ar'] ??= 'المؤسسة التي تحتاج إلى برمجيات مخصصة لا تبحث عن مستقل — بل تحتاج إلى شركة ستظل مسؤولة عن تلك البرمجيات بعد خمس سنوات من الآن. ServerNet مسجلة في أورمية منذ 2009، وقد بقيت.';
$localized['pages']['software-company']['sections']['ar'][0]['h'] ??= 'شخصية اعتبارية وعقود حقيقية';
$localized['pages']['software-company']['sections']['ar'][0]['p'][0] ??= 'نوقع عقودًا رسمية، ونصدر فواتير رسمية، ونشارك في المناقصات الإقليمية. خمسة عشر عامًا في مدينة واحدة تعني أن سمعتنا مرتبطة بمشاريعنا السابقة — عملاؤنا في أورمية يعرفون بعضهم، وهذه أفضل ضمانة جودة يمكننا تقديمها.';
$localized['pages']['software-company']['sections']['ar'][1]['h'] ??= 'ما نبنيه';
$localized['pages']['software-company']['sections']['ar'][1]['list'][0] ??= 'برمجيات ويب مخصصة مطابقة لسير عملكم';
$localized['pages']['software-company']['sections']['ar'][1]['list'][1] ??= 'أتمتة المكاتب — مراسلات وموافقات بلا ورق';
$localized['pages']['software-company']['sections']['ar'][1]['list'][2] ??= 'نظام ERP خفيف للصناعة متوسطة الحجم: المبيعات والمخزون والمالية';
$localized['pages']['software-company']['sections']['ar'][1]['list'][3] ??= 'بوابات مؤسسية مع التحكم في الوصول';
$localized['pages']['software-company']['sections']['ar'][1]['list'][4] ??= 'تطبيقات جوال متصلة بنفس الأنظمة الأساسية';
$localized['pages']['software-company']['sections']['ar'][1]['list'][5] ??= 'البنية التحتية للشبكات والمحاكاة الافتراضية — مجال ServerNet الأساسي';
$localized['pages']['software-company']['sections']['ar'][2]['h'] ??= 'البرمجيات والبنية التحتية تحت سقف واحد';
$localized['pages']['software-company']['sections']['ar'][2]['p'][0] ??= 'يجب أن تعمل برمجيات المؤسسات في مكان ما. عندما يكون المطور والمستضيف شركتين مختلفتين، يلوم كل منهما الآخر. في ServerNet، للطبقتين مالك واحد: يمكن تشغيل نظامكم على خادم مخصص في إيران، مع نسخ احتياطية، أو بالكامل داخل شبكتكم المحلية.';
$localized['pages']['software-company']['faq']['ar'][0]['q'] ??= 'هل تعملون مع المناقصات الحكومية؟';
$localized['pages']['software-company']['faq']['ar'][0]['a'] ??= 'نعم — لدينا الشخصية الاعتبارية المسجلة وسجل العقود والوثائق المطلوبة للمناقصات الإقليمية.';
$localized['pages']['software-company']['faq']['ar'][1]['q'] ??= 'هل يمكنكم صيانة برمجياتنا القديمة أو إعادة كتابتها؟';
$localized['pages']['software-company']['faq']['ar'][1]['a'] ??= 'نراجعها أولًا؛ إذا كانت الصيانة منطقية نصونها، وإلا نعيد كتابتها على مراحل مع ترحيل البيانات ودون توقف.';
$localized['pages']['software-company']['faq']['ar'][2]['q'] ??= 'هل تخدمون أورمية فقط؟';
$localized['pages']['software-company']['faq']['ar'][2]['a'] ??= 'أورمية مقرنا، لكننا نسلّم ونركّب في جميع أنحاء أذربيجان الغربية وعلى المستوى الوطني.';
$localized['pages']['office-automation']['title']['ar'] ??= 'أتمتة المكاتب في أورمية | سير عمل بلا ورق — ServerNet';
$localized['pages']['office-automation']['desc']['ar'] ??= 'نشر أتمتة المكاتب في أورمية: سير عمل المراسلات، والنماذج الإلكترونية، وأرشيف الوثائق، مع تدريب ميداني من فريق محلي.';
$localized['pages']['office-automation']['h1']['ar'] ??= 'أتمتة المكاتب في أورمية';
$localized['pages']['office-automation']['lead']['ar'] ??= 'كل رسالة تنتقل عبر مؤسستكم تضيع مرة واحدة، وتنتظر توقيعًا، وتحتاج إلى نسخة تُحفظ. تجعل أتمتة المكاتب هذه الدورة إلكترونية — ونحن ننشرها في أورمية، مع تدريب عملي للموظفين.';
$localized['pages']['office-automation']['sections']['ar'][0]['h'] ??= 'ما الذي يتغير فعليًا';
$localized['pages']['office-automation']['sections']['ar'][0]['p'][0] ??= 'تُمسح البريد الوارد وتُرقّم وتُوجّه تلقائيًا إلى المكتب الصحيح؛ وتتم الموافقات بنقرة واحدة مع سجل تدقيق كامل. النماذج الداخلية — الإجازات والمشتريات والمصروفات — تمر عبر مسارات محددة مسبقًا. ترى الإدارة، على لوحة واحدة، ما ينتظر أين ولمدة كم.';
$localized['pages']['office-automation']['sections']['ar'][1]['h'] ??= 'لماذا يهم النشر المحلي';
$localized['pages']['office-automation']['sections']['ar'][1]['p'][0] ??= 'الأتمتة تغيير مؤسسي، وليست تثبيت برنامج. الموظفون الذين استخدموا الورق عشرين عامًا يحتاجون إلى تدريب حقيقي وشخص قريب منهم خلال الأسابيع الأولى. فريقنا في أورمية — الإعداد والتدريب وحل المشكلات تتم وجهًا لوجه. بالنسبة للمؤسسات الحساسة، يمكن تشغيل النظام بالكامل على خوادم داخل مبنىكم.';
$localized['pages']['office-automation']['faq']['ar'][0]['q'] ??= 'كم يستغرق النشر؟';
$localized['pages']['office-automation']['faq']['ar'][0]['a'] ??= 'للمؤسسات الصغيرة والمتوسطة، من 2 إلى 6 أسابيع بما في ذلك التهيئة وترحيل الأرشيف والتدريب.';
$localized['pages']['office-automation']['faq']['ar'][1]['q'] ??= 'أين تُخزَّن بياناتنا؟';
$localized['pages']['office-automation']['faq']['ar'][1]['a'] ??= 'الخيار لكم: على خادم داخل مؤسستكم، أو على خادم ServerNet مخصص في إيران مع نسخ احتياطي يومي. في كلتا الحالتين البيانات ملككم، مع إمكانية التصدير الكامل.';
$localized['pages']['office-automation']['faq']['ar'][2]['q'] ??= 'هل يتكامل مع برنامج المحاسبة لدينا؟';
$localized['pages']['office-automation']['faq']['ar'][2]['a'] ??= 'نقيّم ذلك في التحليل الأولي؛ الحزم الإيرانية الشائعة لها مسارات تكامل معروفة.';
$localized['pages']['app-development']['title']['ar'] ??= 'تطوير تطبيقات الجوال في أورميا | Android و iOS — ServerNet';
$localized['pages']['app-development']['desc']['ar'] ??= 'تصميم وتطوير تطبيقات الجوال في أورميا: تطبيقات المتاجر والخدمات والمؤسسات لنظامي Android و iOS، مع لوحة إدارة ودعم محلي.';
$localized['pages']['app-development']['h1']['ar'] ??= 'تطوير تطبيقات الجوال في أورميا';
$localized['pages']['app-development']['lead']['ar'] ??= 'التطبيق الجيد يبدأ بفكرة واضحة، لا بالكود. نتحقق أولاً بصدق مما إذا كان التطبيق الأداة المناسبة لأعمالكم — وإن كان كذلك، نبنيه مع الفريق الذي يطوّر البرمجيات في أورميا منذ خمسة عشر عاماً.';
$localized['pages']['app-development']['sections']['ar'][0]['h'] ??= 'تطبيق أصلي أم تطبيق ويب؟ نخبركم بصدق';
$localized['pages']['app-development']['sections']['ar'][0]['p'][0] ??= 'كثير من الشركات تدفع مقابل تطبيق أصلي بينما يقدم تطبيق ويب سريع قابل للتثبيت النتيجة نفسها بجزء بسيط من التكلفة. يستحق التطبيق الاستثمار عندما تحتاجون إلى إشعارات فورية أو استخدام دون اتصال أو أجهزة الجهاز — أو عملاء يعودون يومياً ويجب أن يكون أيقونتكم على شاشتهم الرئيسية.';
$localized['pages']['app-development']['sections']['ar'][1]['h'] ??= 'ما نبنيه';
$localized['pages']['app-development']['sections']['ar'][1]['list'][0] ??= 'تطبيقات المتاجر — الكتالوج والسلة والدفع والعروض الترويجية';
$localized['pages']['app-development']['sections']['ar'][1]['list'][1] ??= 'تطبيقات الخدمات والحجوزات مع تتبع الطلبات';
$localized['pages']['app-development']['sections']['ar'][1]['list'][2] ??= 'تطبيقات المؤسسات: الجانب المحمول من أنظمتكم الداخلية';
$localized['pages']['app-development']['sections']['ar'][1]['list'][3] ??= 'تطبيقات التوزيع لفرق البيع الميداني';
$localized['pages']['app-development']['sections']['ar'][1]['p'][0] ??= 'كل تطبيق يُسلَّم مع لوحة إدارة ويب، ويُبنى Android و iOS من قاعدة كود واحدة — فلا تدفعون مقابل تطبيقين.';
$localized['pages']['app-development']['sections']['ar'][2]['h'] ??= 'الواجهة الخلفية هي المنتج الحقيقي';
$localized['pages']['app-development']['sections']['ar'][2]['p'][0] ??= 'التطبيق بلا واجهة خلفية حية مجرد هيكل فارغ. تطبيقكم يعمل على بنية ServerNet التحتية مع المراقبة والنسخ الاحتياطي — وإذا تضاعف عدد مستخدميكم عشر مرات، فالتوسع مكالمة هاتفية واحدة، لا أزمة. نتولى أيضاً النشر على Myket و Café Bazaar و Google Play و App Store.';
$localized['pages']['app-development']['faq']['ar'][0]['q'] ??= 'ماذا أحتاج للبدء؟';
$localized['pages']['app-development']['faq']['ar'][0]['a'] ??= 'مجرد وصف واضح لأعمالكم وما ينبغي أن يفعله المستخدمون في التطبيق. كل ما عدا ذلك يسير خطوة بخطوة معنا.';
$localized['pages']['app-development']['faq']['ar'][1]['q'] ??= 'هل تطورون لنظام iOS أيضاً؟';
$localized['pages']['app-development']['faq']['ar'][1]['a'] ??= 'نعم — التطوير متعدد المنصات ينتج Android و iOS من قاعدة كود واحدة.';
$localized['pages']['app-development']['faq']['ar'][2]['q'] ??= 'من يتولى التحديثات بعد الإطلاق؟';
$localized['pages']['app-development']['faq']['ar'][2]['a'] ??= 'عقد دعم سنوي يغطي إصلاح الأخطاء والتوافق مع أنظمة التشغيل؛ أما الميزات الجديدة فتُسعَّر بشكل منفصل.';
$localized['pages']['erp']['title']['ar'] ??= 'ERP في أورميا | المبيعات والمخزون والمالية في نظام واحد — ServerNet';
$localized['pages']['erp']['desc']['ar'] ??= 'نشر ERP في أورميا للصناعة والتجارة: توحيد المبيعات والمخزون والإنتاج والمالية. التحليل والنشر والتدريب في الموقع.';
$localized['pages']['erp']['h1']['ar'] ??= 'ERP في أورميا — عندما تتوقف جداول البيانات عن العمل';
$localized['pages']['erp']['lead']['ar'] ??= 'علامة حاجتكم إلى ERP بسيطة: المبيعات في ملف، والمخزون في آخر، والحسابات في ثالث — ولا يتفق أي منها. يحوّل ERP تلك الجزر إلى قارة واحدة، بحجم يناسب الأعمال الحقيقية في أذربيجان الغربية.';
$localized['pages']['erp']['sections']['ar'][0]['h'] ??= 'ERP للشركات المتوسطة، لا للعمالقة فقط';
$localized['pages']['erp']['sections']['ar'][0]['p'][0] ??= 'مصنع بخمسين عاملاً أو شركة تجارية بثلاثة مستودعات يعاني الآلام نفسها التي تعانيها الشركات الكبرى، لكن على نطاق أصغر — ويستحق حلاً بهذا النطاق. ننشر بشكل معياري: نبدأ بالمجال الأكثر إيلاماً (عادة المبيعات والمخزون)، ثم نضيف الوحدات بعد استقرار كل واحدة. لا تضطر مؤسستكم إلى تغيير كل شيء بين ليلة وضحاها.';
$localized['pages']['erp']['sections']['ar'][1]['h'] ??= 'ماژول‌ها';
$localized['pages']['erp']['sections']['ar'][1]['list'][0] ??= 'فروش و مشتریان — پیش‌فاکتورها، فاکتورها، وصول مطالبات، تاریخچه کامل';
$localized['pages']['erp']['sections']['ar'][1]['list'][1] ??= 'انبار — موجودی زنده چند انباره، نقاط سفارش مجدد، انبارگردانی';
$localized['pages']['erp']['sections']['ar'][1]['list'][2] ??= 'تولید — لیست مواد اولیه، برنامه‌ریزی، بهای تمام‌شده';
$localized['pages']['erp']['sections']['ar'][1]['list'][3] ??= 'مالی — یکپارچگی با حسابداری و سود هر محصول';
$localized['pages']['erp']['sections']['ar'][1]['list'][4] ??= 'داشبوردها — فروش امروز، موجودی بحرانی، مطالبات سررسید گذشته';
$localized['pages']['erp']['sections']['ar'][2]['h'] ??= 'استقرار در محل، داده‌های شما تحت کنترل خودتان';
$localized['pages']['erp']['sections']['ar'][2]['p'][0] ??= 'ما فرایندهای واقعی شما را در محل خودتان در ارومیه مستند می‌کنیم، سیستم را با آن‌ها تطبیق می‌دهیم و تا جا افتادن کامل در کنار کارکنان شما می‌مانیم. داده‌های ERP — بهای تمام‌شده، حاشیه سود، فهرست مشتریان — حساس‌ترین دارایی شماست؛ روی سرور اختصاصی در ایران یا سخت‌افزار خودتان اجرا می‌شود.';
$localized['pages']['erp']['faq']['ar'][0]['q'] ??= 'استقرار ERP چقدر طول می‌کشد؟';
$localized['pages']['erp']['faq']['ar'][0]['a'] ??= 'يستغرق تنفيذ الوحدة الأولى، وهي عادةً المبيعات والمخزون، من 1 إلى 3 أشهر. وتستغرق الوحدات التالية وقتًا أقل بكثير.';
$localized['pages']['erp']['faq']['ar'][1]['q'] ??= 'با نرم‌افزار حسابداری فعلی ما چه می‌شود؟';
$localized['pages']['erp']['faq']['ar'][1]['a'] ??= 'معمولاً باقی می‌ماند: ERP با آن تبادل داده می‌کند، بنابراین حسابدار شما ابزار خود را حفظ می‌کند و ثبت دوگانه حذف می‌شود.';
$localized['pages']['erp']['faq']['ar'][2]['q'] ??= 'ERP از چه اندازه‌ای منطقی است؟';
$localized['pages']['erp']['faq']['ar'][2]['a'] ??= 'یک قاعده عملی: بیش از یک انبار، یا بیش از دو نفر که فروش را ثبت می‌کنند، و اعداد پایان ماه که هرگز با هم تطبیق نمی‌یابند.';
$localized['pages']['seo']['title']['ar'] ??= 'سئو در ارومیه | صفحه اول گوگل برای بازار محلی — ServerNet';
$localized['pages']['seo']['desc']['ar'] ??= 'خدمات سئو در ارومیه: سئوی محلی برای کسب‌وکارهای آذربایجان غربی، سئوی فنی، محتوا و گزارش‌دهی ماهانه شفاف — توسط تیمی که با روش‌های خودش رتبه می‌گیرد.';
$localized['pages']['seo']['h1']['ar'] ??= 'سئو در ارومیه';
$localized['pages']['seo']['lead']['ar'] ??= 'وقتی مشتری در ارومیه «قیمت X در ارومیه» را جستجو می‌کند، یا شما را پیدا می‌کند یا رقیب شما را. سئو مهندسی همان لحظه است — و ما آن را با همان روش‌هایی اجرا می‌کنیم که سایت خودمان را رتبه می‌دهد.';
$localized['pages']['seo']['sections']['ar'][0]['h'] ??= 'سئوی محلی بازی دیگری است';
$localized['pages']['seo']['sections']['ar'][0]['p'][0] ??= 'رقابت در سطح ملی برای «طراحی وب» بی‌رحمانه است؛ رقابت برای «طراحی وب در ارومیه» قابل برنده شدن است — بیشتر رقبا هرگز صفحات مناسب برای آن نساخته‌اند. سئوی محلی یعنی یافتن همان فرصت‌ها و ساختن یک صفحه واقعی برای هر خدمت و هر شهر هدف، نه صد نسخه با تعویض نام شهر.';
$localized['pages']['seo']['sections']['ar'][1]['h'] ??= 'چهار ستون ما';
$localized['pages']['seo']['sections']['ar'][1]['list'][0] ??= 'سئوی فنی — سرعت، داده ساختاریافته، نشانی‌های تمیز، سلامت خزش';
$localized['pages']['seo']['sections']['ar'][1]['list'][1] ??= 'محتوایی که به پرسش‌های واقعی مشتری پاسخ می‌دهد';
$localized['pages']['seo']['sections']['ar'][1]['list'][2] ??= 'اعتبار محلی — پروفایل‌های معتبر و لینک‌های طبیعی';
$localized['pages']['seo']['sections']['ar'][1]['list'][3] ??= 'سنجش — گزارش ماهانه رتبه/ترافیک/سرنخ، با تغییر مسیر صادقانه';
$localized['pages']['seo']['sections']['ar'][2]['h'] ??= 'انتظارات واقع‌بینانه';
$localized['pages']['seo']['sections']['ar'][2]['p'][0] ??= 'لا يمكن ضمان ظهور موقعك في الصفحة الأولى خلال شهر. قد تظهر المؤشرات الأولية في الشهرين 2 و3 وتستقر النتائج بين الشهرين 4 و6. عقدنا شهري دون التزام طويل الأجل.';
$localized['pages']['seo']['faq']['ar'][0]['q'] ??= 'سئو در ارومیه چقدر هزینه دارد؟';
$localized['pages']['seo']['faq']['ar'][0]['a'] ??= 'بسته به رقابت و دامنه کار، از چند میلیون IRT در ماه شروع می‌شود؛ پس از بررسی رایگان سایت، رقم دقیق و برنامه سه‌ماهه دریافت می‌کنید.';
$localized['pages']['seo']['faq']['ar'][1]['q'] ??= 'آیا رتبه‌ها را تضمین می‌کنید؟';
$localized['pages']['seo']['faq']['ar'][1]['a'] ??= 'هیچ آژانس صادقی نمی‌تواند — گوگل متعلق به هیچ‌کس نیست که وعده‌اش داده شود. آنچه تضمین می‌کنیم کار شفاف و گزارش‌دهی واقعی است، و سابقه خود را نشان می‌دهیم.';
$localized['pages']['seo']['faq']['ar'][2]['q'] ??= 'سایت من جای دیگری ساخته شده. می‌توانید سئوی آن را انجام دهید؟';
$localized['pages']['seo']['faq']['ar'][2]['a'] ??= 'بله، پس از ممیزی فنی. اگر ساختار مانع سئو باشد، ابتدا هزینه اصلاح را صادقانه به شما می‌گوییم.';
$localized['pages']['corporate-website']['title']['ar'] ??= 'طراحی وب‌سایت شرکتی در ارومیه | برای شرکت‌های جدی — ServerNet';
$localized['pages']['corporate-website']['desc']['ar'] ??= 'طراحی وب‌سایت شرکتی در ارومیه برای تولیدکنندگان، بازرگانان و شرکت‌های خدماتی: ساختار حرفه‌ای، دوزبانه برای صادرات، اعتبارنامه‌ها و میزبانی مطمئن.';
$localized['pages']['corporate-website']['h1']['ar'] ??= 'تصميم موقع ويب للشركات في أرومية';
$localized['pages']['corporate-website']['lead']['ar'] ??= 'موقع الشركة ليس مكانًا للألعاب الإبداعية — بل هو مكان لبناء الثقة. يقرر عميل B2B أو بنك أو شريك أجنبي أو مسؤول مناقصة في ثلاثين ثانية ما إذا كان سيأخذك على محمل الجد. الموقع المؤسسي الجيد يفوز بتلك الثلاثين ثانية.';
$localized['pages']['corporate-website']['sections']['ar'][0]['h'] ??= 'ما الذي يجعل موقع الشركة «جادًا»';
$localized['pages']['corporate-website']['sections']['ar'][0]['p'][0] ??= 'هيكل واضح — من أنت، وماذا تفعل، وكيف تتواصل معك، في نقرتين. هوية رسمية: أرقام التسجيل، والتراخيص، والشهادات، وعنوان حقيقي. وتصميم مدروس بألوان شركتك، وليس قالبًا شوهد على عشرة مواقع محلية أخرى. نكمل ذلك بعرض مثالي على الهاتف المحمول، وسرعة، ومخطط بيانات منظمة لـ Google.';
$localized['pages']['corporate-website']['sections']['ar'][1]['h'] ??= 'للمصدّرين: مواقع ثنائية وثلاثية اللغة';
$localized['pages']['corporate-website']['sections']['ar'][1]['p'][0] ??= 'أذربيجان الغربية محافظة حدودية؛ وشركاتها الجادة تتاجر مع تركيا والعراق. يمكن لموقع شركتك أن يتحدث الفارسية والتركية والإنجليزية من اليوم الأول — بترجمة تجارية سليمة — وأن يُستضاف على خوادمنا الأوروبية ليُحمَّل بسرعة للشركاء الأجانب. بالنسبة للشريك الأجنبي، موقعك الإلكتروني هو أول وثيقة اعتماد لشركتك.';
$localized['pages']['corporate-website']['sections']['ar'][2]['h'] ??= 'نحن أيضًا نكتب المحتوى';
$localized['pages']['corporate-website']['sections']['ar'][2]['p'][0] ??= 'معظم مشاريع المواقع المؤسسية تتوقف عند «من نحن». يجري فريق المحتوى لدينا مقابلة واحدة معك ويكتب النصوص الرسمية — التاريخ، وخطوط الإنتاج، والشهادات، والمشاريع الرائدة. أنت توافق فقط.';
$localized['pages']['corporate-website']['faq']['ar'][0]['q'] ??= 'كم عدد الصفحات، وكم يكلف؟';
$localized['pages']['corporate-website']['faq']['ar'][0]['a'] ??= 'عادةً 8–20 صفحة: الرئيسية، ومن نحن، والمنتجات/الخدمات، والمشاريع، والشهادات، والتواصل. ابتداءً من نحو 25M IRT؛ وتُسعَّر النسخ متعددة اللغات بشكل منفصل.';
$localized['pages']['corporate-website']['faq']['ar'][1]['q'] ??= 'هل يمكنكم الاحتفاظ بنطاقنا الحالي وترتيباتنا؟';
$localized['pages']['corporate-website']['faq']['ar'][1]['a'] ??= 'نعم — نحافظ على نطاقك وننشئ إعادة توجيه مناسبة حتى تنتقل ترتيبات Google الحالية. هذا النوع من الترحيل هو تخصصنا.';
$localized['pages']['corporate-website']['faq']['ar'][2]['q'] ??= 'هل تقومون بالشعارات والتصوير أيضًا؟';
$localized['pages']['corporate-website']['faq']['ar'][2]['a'] ??= 'نعم — أعمال الشعار والهوية مع مصممينا، ويمكن ترتيب التصوير الصناعي في أرومية والمناطق القريبة.';
$localized['pages']['ecommerce-website']['title']['ar'] ??= 'تصميم موقع التجارة الإلكترونية في أرومية | متجر إلكتروني حقيقي — ServerNet';
$localized['pages']['ecommerce-website']['desc']['ar'] ??= 'تصميم متجر إلكتروني في أرومية: بوابة دفع، ومخزون، وشحن، وشارة ثقة — مستضاف على البنية التحتية الخاصة بـ ServerNet حتى يصمد في أكثر حملاتك ازدحامًا.';
$localized['pages']['ecommerce-website']['h1']['ar'] ??= 'تصميم موقع التجارة الإلكترونية في أرومية';
$localized['pages']['ecommerce-website']['lead']['ar'] ??= 'المتجر الإلكتروني ليس موقعًا — بل وحدة بيع يجب أن تعمل كل يوم: استقبال الطلبات، وتحصيل المدفوعات، وتتبع المخزون، والشحن. نبنيه كوحدة أعمال، لا كواجهة عرض.';
$localized['pages']['ecommerce-website']['sections']['ar'][0]['h'] ??= 'كل ما يحتاجه المتجر، من اليوم الأول';
$localized['pages']['ecommerce-website']['sections']['ar'][0]['list'][0] ??= 'بوابة دفع بنكية مباشرة مع تسوية يومية';
$localized['pages']['ecommerce-website']['sections']['ar'][0]['list'][1] ??= 'مخزون تلقائي مع تنبيهات انخفاض المخزون ودعم مستودعات متعددة';
$localized['pages']['ecommerce-website']['sections']['ar'][0]['list'][2] ??= 'الشحن: أسعار مندوبي المدينة في أرومية، والبريد لبقية إيران';
$localized['pages']['ecommerce-website']['sections']['ar'][0]['list'][3] ??= 'إرشاد للحصول على شارة الثقة (Enamad) حتى الموافقة';
$localized['pages']['ecommerce-website']['sections']['ar'][0]['list'][4] ??= 'أكواد خصم، وحملات، ولوحة إدارة بسيطة';
$localized['pages']['ecommerce-website']['sections']['ar'][1]['h'] ??= 'الاستضافة: حيث يموت المتجر أو يبيع';
$localized['pages']['ecommerce-website']['sections']['ar'][1]['p'][0] ??= 'المتجر على استضافة مشتركة رخيصة لا يصمد في أول حملة جدية: تعلن، فيصل الزوار، فيتباطأ الموقع، فيتخلى العملاء الدافعون عن سلاتهم. تعمل متاجرنا على البنية التحتية لـ ServerNet وتُختبر تحت الحمل قبل الإطلاق. تحافظ الاستضافة الإيرانية على سرعة المتجر وإمكانية الوصول إليه للعملاء المحليين حتى أثناء الانقطاعات الدولية.';
$localized['pages']['ecommerce-website']['sections']['ar'][2]['h'] ??= 'المبيعات العضوية: عملاء يأتون من تلقاء أنفسهم';
$localized['pages']['ecommerce-website']['sections']['ar'][2]['p'][0] ??= 'تتوقف الإعلانات عن البيع لحظة توقفك عن الدفع؛ أما SEO فهو أصل. نبني صفحات المنتجات والفئات للبحث من الأساس — بيانات منتجات غنية وهيكل نظيف يبقى نظيفًا عند ألف منتج.';
$localized['pages']['ecommerce-website']['faq']['ar'][0]['q'] ??= 'هزینه یک فروشگاه اینترنتی چقدر است؟';
$localized['pages']['ecommerce-website']['faq']['ar'][0]['a'] ??= 'يبدأ سعر المتجر القياسي من نحو 40 مليون تومان إيراني. نوضح تكلفة الربط بالأنظمة المحاسبية والمستودعات والتطبيقات قبل التعاقد.';
$localized['pages']['ecommerce-website']['faq']['ar'][1]['q'] ??= 'چه کسی محصولات را وارد می‌کند؟';
$localized['pages']['ecommerce-website']['faq']['ar'][1]['a'] ??= 'ورود اولیه به هر شکلی که توافق شود انجام می‌گیرد؛ آموزش دریافت می‌کنید و برای کاتالوگ‌های بزرگ، ورود انبوه از Excel در دسترس است.';
$localized['pages']['ecommerce-website']['faq']['ar'][2]['q'] ??= 'درباره مارکت‌پلیس‌ها چه؟';
$localized['pages']['ecommerce-website']['faq']['ar'][2]['a'] ??= 'مارکت‌پلیس‌ها یک کانال مکمل هستند: کمیسیون می‌گیرند و مالک مشتری می‌شوند. فروشگاه اختصاصی شما یعنی حاشیه سود کامل و مالکیت مشتری — فروشندگان هوشمند هر دو را اداره می‌کنند.';
$localized['pages']['portfolio']['title']['ar'] ??= 'نمونه‌کارهای طراحی وب در ارومیه | پروژه‌های ServerNet';
$localized['pages']['portfolio']['desc']['ar'] ??= 'نمونه‌کارهای طراحی وب ServerNet در ارومیه و آذربایجان غربی: پروژه‌های شرکتی، تجارت الکترونیک و سازمانی — پانزده سال کار واقعی برای کسب‌وکارهای واقعی محلی.';
$localized['pages']['portfolio']['h1']['ar'] ??= 'نمونه‌کارهای طراحی وب ما در ارومیه';
$localized['pages']['portfolio']['lead']['ar'] ??= 'پیش از مقایسه قیمت‌ها، نمونه‌کارها را مقایسه کنید — و نه فقط اسکرین‌شات‌ها: سایت‌های زنده را باز کنید، سرعت را حس کنید و اگر می‌توانید با صاحبانشان صحبت کنید. نمونه‌کارهای ما پروژه‌های واقعی برای کسب‌وکارهای واقعی در این استان است.';
$localized['pages']['portfolio']['sections']['ar'][0]['h'] ??= 'چرا نمونه‌کار محلی ارزش بیشتری دارد';
$localized['pages']['portfolio']['sections']['ar'][0]['p'][0] ??= 'هر کسی می‌تواند اسکرین‌شات‌های زیبا بچسباند. چیزی که نمی‌توان جعل کرد، مشتری محلی است: صاحب مغازه یا مدیر کارخانه در همین شهر است و می‌توانید مستقیماً از او بپرسید همکاری چگونه پیش رفت. در یک جلسه حضوری، پروژه‌های زنده مرتبط با حوزه شما را نشان می‌دهیم — با اجازه صاحبانشان، از جمله آمار واقعی ترافیک.';
$localized['pages']['portfolio']['sections']['ar'][1]['h'] ??= 'کجاها پروژه تحویل داده‌ایم';
$localized['pages']['portfolio']['sections']['ar'][1]['list'][0] ??= 'سایت‌های شرکتی برای تولیدکنندگان و بازرگانان در سراسر استان';
$localized['pages']['portfolio']['sections']['ar'][1]['list'][1] ??= 'تجارت الکترونیک خرده‌فروشی و توزیع';
$localized['pages']['portfolio']['sections']['ar'][1]['list'][2] ??= 'پورتال‌های سازمانی با کاربران داخلی';
$localized['pages']['portfolio']['sections']['ar'][1]['list'][3] ??= 'خدمات پزشکی، آموزشی، حقوقی و گردشگری';
$localized['pages']['portfolio']['sections']['ar'][1]['list'][4] ??= 'پروژه‌های چندزبانه برای صادرکنندگان به ترکیه و عراق';
$localized['pages']['portfolio']['sections']['ar'][2]['h'] ??= 'معیار واقعی موفقیت ما';
$localized['pages']['portfolio']['sections']['ar'][2]['p'][0] ??= 'سایتی زیبا که ظرف شش ماه رها شود، شکست است. افتخار ما پروژه‌هایی است که به کار خود ادامه می‌دهند و صاحبانی که سال‌ها بعد هنوز مشتری ما هستند — حفظ مشتری صادقانه‌ترین نمونه‌کاری است که داریم.';
$localized['pages']['portfolio']['faq']['ar'][0]['q'] ??= 'چرا کل نمونه‌کارها عمومی نیست؟';
$localized['pages']['portfolio']['faq']['ar'][0]['a'] ??= 'برخی مشتریان شرکتی ترجیح می‌دهند به‌صورت عمومی نمایش داده نشوند؛ ما این را محترم می‌شماریم و نمونه‌های مرتبط را در جلسات و با اجازه به اشتراک می‌گذاریم.';
$localized['pages']['portfolio']['faq']['ar'][1]['q'] ??= 'آیا می‌توانم با مشتریان قبلی شما صحبت کنم؟';
$localized['pages']['portfolio']['faq']['ar'][1]['a'] ??= 'بله — برای پروژه‌های جدی، معرفی ارائه می‌دهیم؛ چند تماس کوتاه بهتر از صفحات تبلیغات است.';
$localized['pages']['portfolio']['faq']['ar'][2]['q'] ??= 'در حوزه من نمونه‌ای ندارید. آیا این مشکل است؟';
$localized['pages']['portfolio']['faq']['ar'][2]['a'] ??= 'الگوهای فروش و اعتماد بین حوزه‌ها منتقل می‌شوند؛ آنچه خاص است دانش کسب‌وکار شماست و این از اولین جلسه آغاز می‌شود.';
$localized['pages']['support']['title']['ar'] ??= 'پشتیبانی و نگهداری وب‌سایت در ارومیه | امنیت، پشتیبان‌گیری، به‌روزرسانی — ServerNet';
$localized['pages']['support']['desc']['ar'] ??= 'پشتیبانی و نگهداری وب‌سایت در ارومیه: پایش، پشتیبان‌گیری، امنیت و رفع خطا با زمان پاسخ واقعی — برای سایت‌هایی که ServerNet یا هر کس دیگری ساخته است.';
$localized['pages']['support']['h1']['ar'] ??= 'پشتیبانی وب‌سایت در ارومیه';
$localized['pages']['support']['lead']['ar'] ??= 'وب‌سایت مانند یک مغازه است: ساخت آن یک بار انجام می‌شود، اما باز نگه داشتن آن کار روزانه است. پشتیبانی یعنی کسی مطمئن می‌شود سایت شما فعال، امن و پشتیبان‌گیری‌شده است — و در همین شهر، وقتی چیزی خراب می‌شود، پاسخ می‌دهد.';
$localized['pages']['support']['sections']['ar'][0]['h'] ??= 'پشتیبانی ما شامل چه مواردی است';
$localized['pages']['support']['sections']['ar'][0]['list'][0] ??= 'مراقبة التوافر 24/7 لاكتشاف الأعطال مبكرًا';
$localized['pages']['support']['sections']['ar'][0]['list'][1] ??= 'پشتیبان‌گیری روزانه خارج از سایت';
$localized['pages']['support']['sections']['ar'][0]['list'][2] ??= 'به‌روزرسانی‌های امنیتی هسته و افزونه‌ها، SSL، پایش نفوذ';
$localized['pages']['support']['sections']['ar'][0]['list'][3] ??= 'رفع خطا با اولویت‌های شفاف — از خطاهای پرداخت تا صفحه سفید';
$localized['pages']['support']['sections']['ar'][0]['list'][4] ??= 'سهمیه ماهانه تغییرات محتوا';
$localized['pages']['support']['sections']['ar'][0]['list'][5] ??= 'گزارش ماهانه: چه اتفاقی افتاد، چه کاری انجام دادیم';
$localized['pages']['support']['sections']['ar'][1]['h'] ??= 'سایت‌های ساخته‌شده توسط هر کسی را تحویل می‌گیریم';
$localized['pages']['support']['sections']['ar'][1]['p'][0] ??= 'ربما توقف مطورك عن الرد. روتين الاستلام لدينا مجرّب: جمع بيانات الوصول، وإجراء تدقيق فني وأمني، وإنشاء نسخة احتياطية كاملة، وتقرير الحالة — ثم تقرر بين الدعم المستمر أو الإنقاذ لمرة واحدة. الترحيل إلى استضافة ServerNet مجاني وعادةً ما يكون أول تحسين ملموس.';
$localized['pages']['support']['sections']['ar'][2]['h'] ??= 'أسعار واضحة، بلا التزام طويل الأمد';
$localized['pages']['support']['sections']['ar'][2]['p'][0] ??= 'ثلاث فئات شهرية بسيطة بناءً على مدى أهمية الموقع وعدد التغييرات التي تحتاجها. لا عقد طويل الأمد إجباري: في أي شهر لا تكون راضياً فيه، تغادر مع جميع بيانات وصولك ونسخك الاحتياطية. العميل الذي يستطيع المغادرة ولا يفعل — تلك هي استراتيجية الاحتفاظ لدينا.';
$localized['pages']['support']['faq']['ar'][0]['q'] ??= 'هل تدعمون مواقع WordPress؟';
$localized['pages']['support']['faq']['ar'][0]['a'] ??= 'نعم — WordPress هو النظام الأكثر شيوعاً الذي نتولاه: تحديثات آمنة، وتنظيف البرمجيات الخبيثة، وتحسين السرعة.';
$localized['pages']['support']['faq']['ar'][1]['q'] ??= 'تم اختراق موقعي. هل يمكنكم المساعدة؟';
$localized['pages']['support']['faq']['ar'][1]['a'] ??= 'نعم، التنظيف والاستعادة عمل روتيني لدينا: نغلق الثغرة، وننظف الكود، ونخبرك كيف تم الاختراق.';
$localized['pages']['support']['faq']['ar'][2]['q'] ??= 'ما الحد الأدنى للالتزام؟';
$localized['pages']['support']['faq']['ar'][2]['a'] ??= 'شهر واحد. التجديد شهري واختياري.';
$localized['ui']['consult_short']['az'] ??= 'Pulsuz məsləhətləşmə';
$localized['ui']['free_consult']['az'] ??= 'Pulsuz məsləhətləşmə istəyin';
$localized['ui']['portfolio_btn']['az'] ??= 'Portfolio';
$localized['ui']['call_office']['az'] ??= 'Urmiya ofisimizə zəng edin';
$localized['ui']['all_services']['az'] ??= 'Urmiyada bütün xidmətlərimiz';
$localized['ui']['all_services_s']['az'] ??= 'Bütün xidmətlərimiz';
$localized['ui']['services_kicker']['az'] ??= 'Xidmətlər';
$localized['ui']['services_h2']['az'] ??= 'Sizin üçün nə qura bilərik';
$localized['ui']['services_p']['az'] ??= 'Hər xidmətin öz səhifəsi var: proses, qiymət təlimatı və ümumi suallara cavablar.';
$localized['ui']['cities_kicker']['az'] ??= 'Qərbi Azərbaycan';
$localized['ui']['cities_h2']['az'] ??= 'Əyalət üzrə xidmətlərimiz';
$localized['ui']['cities_p']['az'] ??= 'Xoydan Mahabada qədər layihələr Urmiya ofisimizdən idarə olunur, lazım olduqda yerində baxış keçirilir.';
$localized['ui']['webdesign_in']['az'] ??= 'Veb dizayn';
$localized['ui']['faq_kicker']['az'] ??= 'FAQ';
$localized['ui']['faq_h2']['az'] ??= 'Hər layihədən əvvəl eşitdiyimiz suallar';
$localized['ui']['identity_h2']['az'] ??= '%s-da qeydiyyatdan keçmiş real şirkət';
$localized['ui']['office_line']['az'] ??= 'Ofisimiz: %s.';
$localized['ui']['phone_line']['az'] ??= 'Ofis telefonu:';
$localized['ui']['first_free']['az'] ??= 'İlk məsləhətləşmə pulsuzdur və heç bir öhdəlik yaratmır.';
$localized['ui']['related_kicker']['az'] ??= 'Əlaqəli';
$localized['ui']['related_h2']['az'] ??= 'Urmiyada əlaqəli xidmətlər';
$localized['ui']['hub_link']['az'] ??= 'Urmiya mərkəzi';
$localized['ui']['hub_urmia']['az'] ??= 'Urmiya (mərkəz)';
$localized['ui']['other_cities']['az'] ??= 'Əyalətdəki digər şəhərlər';
$localized['ui']['cta_h2']['az'] ??= 'Layihənizə öhdəliksiz görüşlə başlayın';
$localized['ui']['cta_p']['az'] ??= 'Nəyə ehtiyacınız olduğunu bizə deyin — Urmiyada şəxsən və ya video zənglə — və biz sizə aydın texniki və maliyyə təklifi ilə qayıdaq.';
$localized['ui']['cta_btn']['az'] ??= 'Görüş təyin edin';
$localized['ui']['start_talk']['az'] ??= 'Söhbətə başlayın';
$localized['ui']['crumb_home']['az'] ??= 'Ana səhifə';
$localized['ui']['crumb_hub']['az'] ??= 'Urmiya xidmətləri';
$localized['ui']['badge_hub']['az'] ??= '%s · qeyd. no. %s · %s-dan';
$localized['ui']['badge_page']['az'] ??= '%s · %s · %s-dan';
$localized['ui']['city_why_h2']['az'] ??= '%s-dakı bizneslərə nə üçün peşəkar vebsayt lazımdır';
$localized['ui']['city_srv_h2']['az'] ??= '%s-da təklif etdiklərimiz';
$localized['ui']['city_flow_h2']['az'] ??= 'Urmiyadan kənardakı bizneslərlə necə işləyirik';
$localized['ui']['city_cta_h2']['az'] ??= '%s-dakı biznesiniz — vebsaytınız işləməyə hazırdır';
$localized['ui']['city_cta_p']['az'] ??= 'Qısa zəngdə nəyə ehtiyacınız olduğunu deyin və aydın texniki və maliyyə təklifi alın — heç bir şərt olmadan.';
$localized['ui']['city_title']['az'] ??= '%s-da Veb Dizayn | ServerNet — Qərbi Azərbaycanda qeydiyyatdan keçmiş';
$localized['ui']['city_desc']['az'] ??= 'ServerNet tərəfindən %s-da veb dizayn: korporativ, e-ticarət və xidmət vebsaytları öz infrastrukturumuzda yerləşdirilir, yerli SEO və əyalət mərkəzindən real dəstək ilə. 2009-cu ildən.';
$localized['ui']['city_lead']['az'] ??= '%s-dakı bizneslər üçün vebsaytlar, onlayn mağazalar və proqram təminatı — 2009-cu ildən bu əyalətdə qeydiyyatdan keçmiş və öz hostinq infrastrukturunu idarə edən şirkət tərəfindən.';
$localized['ui']['city_ld_desc']['az'] ??= '%s, Qərbi Azərbaycandakı bizneslər üçün veb dizayn və proqram xidmətləri.';
$localized['identity']['company']['az'] ??= 'Etminan Dadeh Pardazan Danesh Co.';
$localized['identity']['city']['az'] ??= 'Urmiya';
$localized['identity']['province']['az'] ??= 'Qərbi Azərbaycan';
$localized['identity_body']['az'] ??= '“%BRAND%” <b>%COMPANY%</b> şirkətinin ticarət brendidir, %CITY% şəhərində qeydiyyatdan keçmişdir (qeyd. no. %REG%) və %SINCE% ilindən veb dizayn, proqram təminatı və hostinq infrastrukturu sahəsində fəaliyyət göstərir. İran və Almaniyada öz server klasterlərimizi idarə edirik.';
$localized['hub']['title']['az'] ??= 'Urmiyada Veb Dizayn və Proqram Xidmətləri | ServerNet — 2009-cu ildən';
$localized['hub']['desc']['az'] ??= 'ServerNet-in Urmiyadakı xidmətləri: veb dizayn, e-ticarət, mobil tətbiqlər, SEO, ofis avtomatlaşdırılması və ERP — öz hostinq infrastrukturu və şəxsən dəstəyi olan qeydiyyatlı yerli şirkət tərəfindən.';
$localized['hub']['h1']['az'] ??= 'Urmiyada Veb Dizayn və Proqram Xidmətləri';
$localized['hub']['lead']['az'] ??= 'ServerNet 2009-cu ildən Urmiyada vebsaytlar, proqram təminatı və infrastruktur qurur — bu şəhərdə qeydiyyatdan keçmiş, saytınızı öz serverlərində yerləşdirən və uzaq bilet növbəsi ilə deyil, şəxsən dəstəkləyən şirkət.';
$localized['hub']['infra_h2']['az'] ??= 'Saytınız icarəyə götürülmüş hostinqdə deyil, öz infrastrukturumuzda işləyir';
$localized['hub']['infra_p1']['az'] ??= 'Demək olar ki, hər veb agentlik hostinqi başqasından icarəyə götürür; nəsə pozulanda edə biləcəkləri tək şey bilet açıb gözləməkdir. ServerNet özü hostinq şirkətidir: İran və Almaniya mərkəzlərindəki server klasterlərimiz birbaşa öz texniki komandamız tərəfindən — avadanlıqdan şəbəkəyə qədər — idarə olunur.';
$localized['hub']['infra_p2']['az'] ??= 'Sizin üçün bu o deməkdir: hər qat üçün bir məsuliyyətli sahib, özümüzün zəmanət verdiyimiz sürət və sabitlik, və <b>bağlantı pozuntuları zamanı biznes davamlılığı</b> — İranda yerləşdirilən saytlar beynəlxalq xətlər sıradan çıxanda belə yerli müştərilər üçün əlçatan qalır.';
$localized['hub']['years_h2']['az'] ??= 'On beş il bir şəhərdə';
$localized['hub']['years_p']['az'] ??= '“%BRAND%” <b>%COMPANY%</b> şirkətinin brendidir — %CITY% şəhərində %REG% nömrəsi ilə qeydiyyatdan keçmiş, %SINCE% tarixindən fəaliyyətdədir. Müştərilərimiz bu şəhərdədir, bir-birini tanıyır və hər hansı müqavilə imzalamazdan əvvəl onların bir neçəsi ilə danışa bilərsiniz. Kiçik şəhərdə qazanılmış reputasiya hər hansı reklamdan daha kövrək — və buna görə də daha realdır.';
$localized['hub']['cta_h2']['az'] ??= 'Öhdəliksiz görüşlə başlayın';
$localized['hub']['cta_p']['az'] ??= 'Biznesinizi bizə təsvir edin; nəyə ehtiyacınız olduğunu, nə qədərə başa gəldiyini və nə qədər vaxt aparacağını dürüst şəkildə deyəcəyik.';
$localized['hub']['ld_name']['az'] ??= 'Urmiyada veb dizayn və proqram təminatı xidmətləri';
$localized['hub']['ld_desc']['az'] ??= 'Urmiya və Qərbi Azərbaycanda veb dizayn, elektron ticarət, mobil tətbiqlər, SEO, ofis avtomatlaşdırılması və ERP.';
$localized['city_names']['khoy']['az'] ??= 'Xoy';
$localized['city_names']['salmas']['az'] ??= 'Salmas';
$localized['city_names']['mahabad']['az'] ??= 'Mahabad';
$localized['city_names']['bukan']['az'] ??= 'Bukan';
$localized['city_names']['miandoab']['az'] ??= 'Miandoab';
$localized['city_names']['piranshahr']['az'] ??= 'Piranshahr';
$localized['city_names']['naqadeh']['az'] ??= 'Naqadeh';
$localized['city_names']['takab']['az'] ??= 'Takab';
$localized['city_names']['shahin-dej']['az'] ??= 'Şahindej';
$localized['city_names']['maku']['az'] ??= 'Maku';
$localized['city_names']['bazargan']['az'] ??= 'Bazargan';
$localized['city_names']['sardasht']['az'] ??= 'Sərdəşt';
$localized['city_names']['oshnavieh']['az'] ??= 'Oşnaviyə';
$localized['city_names']['poldasht']['az'] ??= 'Poldəşt';
$localized['city_names']['showt']['az'] ??= 'Şovt';
$localized['city_names']['chaldoran']['az'] ??= 'Çaldıran';
$localized['city_names']['qarah-ziaeddin']['az'] ??= 'Qara Ziyəddin';
$localized['city_body']['az'][0] ??= '%CITY% şəhərindəki bizneslər öz küçələrindən qat-qat uzaqda rəqabət aparır: müştərilər zəng etməzdən əvvəl sizi Google-da yoxlayır. Peşəkar vebsayt — sürətli, təhlükəsiz və düzgün indekslənmiş — %CITY% şəhərindəki yerli şirkətin bu ilk təəssüratı qazanma yoludur.';
$localized['city_body']['az'][1] ??= 'ServerNet Urmiyada yerləşən, qeydiyyatlı proqram təminatı və hostinq şirkətidir və 2009-cu ildən Qərbi Azərbaycan üzrə fəaliyyət göstərir. Biz korporativ və elektron ticarət vebsaytları dizayn edir, onları İran və Almaniyadakı öz infrastrukturumuzda işlədirik və real yerli komanda ilə dəstəkləyirik. %CITY% şəhərindəki bizneslər üçün hər şeyi uzaqdan həyata keçiririk, lazım olduqda yerində görüşlər təşkil edirik.';
$localized['city_services']['web-design']['t']['az'] ??= 'Veb dizayn';
$localized['city_services']['web-design']['d']['az'] ??= 'broşür saytlarından təşkilati portallara qədər, yerli SEO ilə fərdi dizayn';
$localized['city_services']['ecommerce-website']['t']['az'] ??= 'Onlayn mağazalar';
$localized['city_services']['ecommerce-website']['d']['az'] ??= '%CITY% üçün konfiqurasiya edilmiş ödəniş şlüzü, inventar və çatdırılma tarifləri';
$localized['city_services']['corporate-website']['t']['az'] ??= 'Korporativ vebsaytlar';
$localized['city_services']['corporate-website']['d']['az'] ??= 'korporativ müqavilələr və tenderlərlə işləyən şirkətlər üçün';
$localized['city_services']['seo']['t']['az'] ??= 'Yerli SEO';
$localized['city_services']['seo']['d']['az'] ??= '“in %CITY%” axtarışlarında görünürlük, burada rəqabət hələ də aşağıdır';
$localized['city_services']['app-development']['t']['az'] ??= 'Mobil tətbiqlər və fərdi proqram təminatı';
$localized['city_services']['app-development']['d']['az'] ??= 'öz alətlərinə ehtiyacı olan bizneslər üçün';
$localized['city_services']['support']['t']['az'] ??= 'Vebsayt xidməti';
$localized['city_services']['support']['d']['az'] ??= 'mövcud saytınızı kim qurubsa da, onu öz üzərimizə götürürük';
$localized['city_flow']['az'][0] ??= 'İlk görüş telefon və ya video ilə baş verir, %CITY% şəhərində yerində ziyarətlər təşkil oluna bilər. Müqavilələr və ödənişlər mərhələli şəkildə həyata keçirilir, admin panel təlimi uzaqdan verilir və təhvildən sonra vilayət mərkəzindəki texniki komanda ilə birbaşa əlaqə hattınız olur — ölkənin o biri tərəfindəki bilet növbəsi deyil.';
$localized['city_flow']['az'][1] ??= 'Saytınız ServerNet-in öz infrastrukturunda yerləşdirilir: sürət, gündəlik ehtiyat nüsxələr və təhlükəsizliyin bir məsuliyyətli sahibi var və İran hostinqi beynəlxalq bağlantı pozuntuları zamanı belə saytınızı yerli müştərilər üçün açıq saxlayır.';
$localized['pages']['web-design']['title']['az'] ??= 'Urmiyada Veb Dizayn | ServerNet — 2009-cu ildən';
$localized['pages']['web-design']['desc']['az'] ??= 'ServerNet tərəfindən Urmiyada peşəkar veb dizayn: fərdi dizayn, öz infrastrukturumuzda hostinq, yerli SEO və şəxsən dəstək. 15 illik təcrübəyə malik qeydiyyatlı şirkət.';
$localized['pages']['web-design']['h1']['az'] ??= 'Urmiyada Veb Dizayn';
$localized['pages']['web-design']['lead']['az'] ??= '2009-cu ildən Urmiyada vebsaytlar qururuq — reseller agentliyi kimi deyil, hostinq infrastrukturuna sahib olan şirkət kimi. Saytınız bizim serverlərimizdə işləyir, bu şəhərdəki komanda tərəfindən dəstəklənir və bu bazar üçün optimallaşdırılır.';
$localized['pages']['web-design']['sections']['az'][0]['h'] ??= 'Uzaq bilet növbəsi deyil, yerli tərəfdaş';
$localized['pages']['web-design']['sections']['az'][0]['p'][0] ??= 'Veb dizayneriniz başqa şəhərdədirsə, hər dəyişiklik bir dəstək bileti deməkdir. ServerNet Urmiyada qeydiyyatdan keçmişdir (qeyd. nömrəsi 19523) və 2009-cu ildən Qərbi Azərbaycan üzrə bizneslərə xidmət göstərir — bizi şəxsən görüşə bilər, canlı layihələri görə və saytınız üçün kimin məsuliyyət daşıdığını dəqiq bilə bilərsiniz.';
$localized['pages']['web-design']['sections']['az'][1]['h'] ??= 'Fərq: öz infrastrukturumuz';
$localized['pages']['web-design']['sections']['az'][1]['p'][0] ??= 'Demək olar ki, hər agentlik hostinqi başqasından icarəyə götürür. ServerNet özü hostinq şirkətidir və İran və Almaniyada öz idarəçiliyimiz altında server klasterlərinə malikdir. Saytınız yavaşlayırsa, səbəbi biz aradan qaldırırıq — üçüncü tərəfə bilet açmırıq. İranda hostinq isə beynəlxalq bağlantı pozuntuları zamanı belə saytınızın yerli müştərilər üçün əlçatan qalmasını təmin edir.';
$localized['pages']['web-design']['sections']['az'][2]['h'] ??= 'Nə qururuq';
$localized['pages']['web-design']['sections']['az'][2]['p'][0] ??= 'Korporativ saytlar, ödəniş inteqrasiyalı onlayn mağazalar, bron və xidmət saytları, çoxşöbəli portallar — və Türkiyə və İraqla işləyən ixracatçılar və sərhədyanı bizneslər üçün ikidilli və ya üçdilli saytlar (fars/türk/ingilis).';
$localized['pages']['web-design']['sections']['az'][2]['list'][0] ??= 'Mərhələli ödənişli sabit yazılı müqavilə';
$localized['pages']['web-design']['sections']['az'][2]['list'][1] ??= 'İlk gündən adaptiv dizayn və texniki SEO';
$localized['pages']['web-design']['sections']['az'][2]['list'][2] ??= 'Öz infrastrukturumuzda ilk il hostinq daxildir';
$localized['pages']['web-design']['sections']['az'][2]['list'][3] ??= 'İdarəetmə paneli üzrə praktik təlim';
$localized['pages']['web-design']['faq']['az'][0]['q'] ??= 'Sayt nə qədər vaxt aparır?';
$localized['pages']['web-design']['faq']['az'][0]['a'] ??= 'Korporativ sayt adətən 2–4 həftə, onlayn mağaza isə 4–8 həftə çəkir. Dəqiq qrafik müqavilədə təsbit olunur.';
$localized['pages']['web-design']['faq']['az'][1]['q'] ??= 'Sonradan sayt mənim olacaqmı?';
$localized['pages']['web-design']['faq']['az'][1]['a'] ??= 'Bəli — domen sizin adınıza qeydiyyata alınır və sizə tam idarəetmə girişi və təlim verilir. ServerNet-ə bağlılıq yoxdur.';
$localized['pages']['web-design']['faq']['az'][2]['q'] ??= 'Mövcud saytımı yenidən dizayn edə bilərsiniz?';
$localized['pages']['web-design']['faq']['az'][2]['a'] ??= 'Bəli. Əvvəlcə mövcud saytı audit edirik; strukturu sağlamdırsa, onun üzərində yenidən dizayn edir və mövcud məzmununuzu və SEO-nuzu qoruyuruq. Hostinqimizə köçürmə pulsuzdur.';
$localized['pages']['web-design-price']['title']['az'] ??= 'Urmiyada sayt qiyməti | Şəffaf qiymət — ServerNet';
$localized['pages']['web-design-price']['desc']['az'] ??= 'Urmiyada sayt dizaynı qiymətləri: korporativ, e-ticarət və təşkilati saytlar. Qiymət işə başlamazdan əvvəl sabitlənir və ServerNet infrastrukturunda ilk il hostinqi əhatə edir.';
$localized['pages']['web-design-price']['h1']['az'] ??= 'Urmiyada sayt qiymətləri';
$localized['pages']['web-design-price']['lead']['az'] ??= 'Urmiyada on beş illik layihələrdən sonra hər sayt növünün qurulmasının nə qədərə başa gəldiyini dəqiq bilirik — ona görə qiyməti işə başlamazdan əvvəl sabitləyirik və layihə ortasında dəyişmir.';
$localized['pages']['web-design-price']['sections']['az'][0]['h'] ??= 'Qiyməti əslində nə müəyyən edir';
$localized['pages']['web-design-price']['sections']['az'][0]['p'][0] ??= 'Üç amil: səhifələrin sayı və mürəkkəbliyi, xüsusi funksiyalar (ödəniş şlüzü, bron, çoxdillilik, mühasibat inteqrasiyası) və hazırlanmalı olan məzmun. Qiyməti heç vaxt şişirtməməli olan şey vasitəçidir — dizayn və hostinq hər ikisi daxildə olduğu üçün bu qat sadəcə yoxdur.';
$localized['pages']['web-design-price']['sections']['az'][0]['p'][1] ??= 'Tipik aralıqlar: broşür saytlar təxminən 15M IRT-dən, tam korporativ saytlar təxminən 25M-dən, onlayn mağazalar isə təxminən 40M-dən. Dəqiq rəqəm ilk görüşdə sabitlənir — hər hansı müqavilə imzalanmazdan əvvəl, sonra yox.';
$localized['pages']['web-design-price']['sections']['az'][1]['h'] ??= 'Əlavə ödənişsiz daxildir';
$localized['pages']['web-design-price']['sections']['az'][1]['list'][0] ??= 'Öz infrastrukturumuzda ilk il hostinq';
$localized['pages']['web-design-price']['sections']['az'][1]['list'][1] ??= 'SSL sertifikatı, quraşdırma və yenilənmələr';
$localized['pages']['web-design-price']['sections']['az'][1]['list'][2] ??= 'Mobil adaptiv dizayn';
$localized['pages']['web-design-price']['sections']['az'][1]['list'][3] ??= 'Texniki SEO: sürət, sxem, sayt xəritəsi, təmiz URL-lər';
$localized['pages']['web-design-price']['sections']['az'][1]['list'][4] ??= 'İdarəetmə paneli təlimi';
$localized['pages']['web-design-price']['sections']['az'][1]['list'][5] ??= 'Müntəzəm ehtiyat nüsxələr və monitorinq';
$localized['pages']['web-design-price']['sections']['az'][2]['h'] ??= 'Niyə çox ucuz təkliflər sonradan daha baha başa gəlir';
$localized['pages']['web-design-price']['sections']['az'][2]['p'][0] ??= 'Dib qiymətli təklif adətən icarəyə götürülmüş paylaşılan hostinqdə hazır şablon deməkdir — SEO-suz və dəstəksiz. Altı ay sonra onu xilas etmək düzgün qurmaqdan daha baha başa gəlir. Büdcəniz məhduddursa, keyfiyyəti yox, həcmi azaldırıq və heç nə itirilməsin deyə yüksəltmə yolu dizayn edirik.';
$localized['pages']['web-design-price']['faq']['az'][0]['q'] ??= 'Qurduğunuz ən ucuz sayt hansıdır?';
$localized['pages']['web-design-price']['faq']['az'][0]['a'] ??= 'Çoxsəhifəli broşür sayt təxminən 15M IRT-dən. Bundan aşağı düşmürük — nəticə arxasında dura biləcəyimiz bir şey olmazdı.';
$localized['pages']['web-design-price']['faq']['az'][1]['q'] ??= 'Daimi xərclər nələrdir?';
$localized['pages']['web-design-price']['faq']['az'][1]['a'] ??= 'Yalnızca barındırma və domen yeniləmələri bizim açıq tariflərimizlə. Məcburi dəstək haqqı yoxdur.';
$localized['pages']['web-design-price']['faq']['az'][2]['q'] ??= 'Təklifləri müqayisə etməliyəmmi?';
$localized['pages']['web-design-price']['faq']['az'][2]['a'] ??= 'Mütləq — amma üç şeyi müqayisə edin: sayt kimin hostinqində işləyir, hansı SEO daxildir və təhvildən sonra onu kim dəstəkləyir. Təkliflər əslində burada fərqlənir.';
$localized['pages']['software-company']['title']['az'] ??= 'Urmiyada Proqram Şirkəti | ServerNet';
$localized['pages']['software-company']['desc']['az'] ??= 'Urmiyada qeydiyyatdan keçmiş proqram şirkəti (qeyd. nömrəsi 19523): 2009-cu ildən Qərbi Azərbaycanda təşkilatlar üçün fərdi veb proqram təminatı, ofis avtomatlaşdırılması, ERP və şəbəkə infrastrukturu.';
$localized['pages']['software-company']['h1']['az'] ??= 'Urmiyada Proqram Şirkəti';
$localized['pages']['software-company']['lead']['az'] ??= 'Fərdi proqram təminatına ehtiyacı olan təşkilat frilans axtarmır — beş il sonra da həmin proqram təminatı üçün cavab verəcək şirkət axtarır. ServerNet 2009-cu ildən Urmiyada qeydiyyatdadır və qaldı.';
$localized['pages']['software-company']['sections']['az'][0]['h'] ??= 'Hüquqi şəxs, real müqavilələr';
$localized['pages']['software-company']['sections']['az'][0]['p'][0] ??= 'Rəsmi müqavilələr imzalayırıq, rəsmi fakturalar veririk və əyalət tenderlərində iştirak edirik. Bir şəhərdə on beş il deməkdir ki, reputasiyamız keçmiş layihələrimizlə bağlıdır — Urmiyadakı müştərilərimiz bir-birini tanıyır və bu, təklif edə biləcəyimiz ən yaxşı keyfiyyət təminatıdır.';
$localized['pages']['software-company']['sections']['az'][1]['h'] ??= 'Nə qururuq';
$localized['pages']['software-company']['sections']['az'][1]['list'][0] ??= 'İş axınınıza uyğunlaşdırılmış fərdi veb əsaslı proqram təminatı';
$localized['pages']['software-company']['sections']['az'][1]['list'][1] ??= 'Ofis avtomatlaşdırılması — kağızsız yazışma və təsdiqləmələr';
$localized['pages']['software-company']['sections']['az'][1]['list'][2] ??= 'Orta ölçülü sənaye üçün yüngül ERP: satış, anbar, maliyyə';
$localized['pages']['software-company']['sections']['az'][1]['list'][3] ??= 'Giriş nəzarəti olan təşkilati portallar';
$localized['pages']['software-company']['sections']['az'][1]['list'][4] ??= 'Eyni əsas sistemlərə qoşulan mobil tətbiqlər';
$localized['pages']['software-company']['sections']['az'][1]['list'][5] ??= 'Şəbəkə infrastrukturu və virtuallaşdırma — ServerNet-in əsas sahəsi';
$localized['pages']['software-company']['sections']['az'][2]['h'] ??= 'Proqram təminatı və infrastruktur bir dam altında';
$localized['pages']['software-company']['sections']['az'][2]['p'][0] ??= 'Müəssisə proqram təminatı haradasa işləməlidir. Tərtibatçı və hostinq fərqli şirkətlər olduqda hər biri digərini günahlandırır. ServerNet-də hər iki qatın bir sahibi var: sisteminiz İranda ayrılmış serverdə ehtiyat nüsxələrlə və ya tamamilə öz yerli şəbəkənizdə işləyə bilər.';
$localized['pages']['software-company']['faq']['az'][0]['q'] ??= 'Dövlət tenderləri ilə işləyirsinizmi?';
$localized['pages']['software-company']['faq']['az'][0]['a'] ??= 'Bəli — əyalət tenderləri üçün tələb olunan qeydiyyatlı hüquqi şəxs, müqavilə tarixçəsi və sənədlərimiz var.';
$localized['pages']['software-company']['faq']['az'][1]['q'] ??= 'Köhnə proqram təminatımızı saxlaya və ya yenidən yaza bilərsinizmi?';
$localized['pages']['software-company']['faq']['az'][1]['a'] ??= 'Əvvəlcə onu audit edirik; saxlamaq məntiqli olsa saxlayırıq, əks halda məlumat köçürməsi ilə və fasiləsiz mərhələlərlə yenidən yazırıq.';
$localized['pages']['software-company']['faq']['az'][2]['q'] ??= 'Yalnız Urmiyaya xidmət edirsinizmi?';
$localized['pages']['software-company']['faq']['az'][2]['a'] ??= 'Urmiya bazamızdır, amma Qərbi Azərbaycan üzrə və ölkə miqyasında təhvil verir və quraşdırırıq.';
$localized['pages']['office-automation']['title']['az'] ??= 'Urmiyada Ofis Avtomatlaşdırılması | Kağızsız İş Axınları — ServerNet';
$localized['pages']['office-automation']['desc']['az'] ??= 'Urmiyada ofis avtomatlaşdırılmasının tətbiqi: yazışma iş axını, elektron formalar və sənəd arxivi, yerli komanda tərəfindən yerində təlimlə.';
$localized['pages']['office-automation']['h1']['az'] ??= 'Urmiyada Ofis Avtomatlaşdırılması';
$localized['pages']['office-automation']['lead']['az'] ??= 'Təşkilatınızdan keçən hər məktub bir dəfə itir, imza gözləyir və surətinin arxivlənməsi tələb olunur. Ofis avtomatlaşdırılması bu dövrü elektronlaşdırır — və biz onu Urmiyada, işçilərə praktik təlimlə tətbiq edirik.';
$localized['pages']['office-automation']['sections']['az'][0]['h'] ??= 'Əslində nə dəyişir';
$localized['pages']['office-automation']['sections']['az'][0]['p'][0] ??= 'Daxil olan poçt skan edilir, nömrələnir və avtomatik olaraq düzgün masaya yönləndirilir; təsdiqləmələr bir kliklə baş verir və tam audit izi qalır. Daxili formalar — məzuniyyət, satınalma, xərclər — əvvəlcədən müəyyən edilmiş yollarla keçir. Rəhbərlik bir paneldə nəyin harada və nə qədər gözlədiyini görür.';
$localized['pages']['office-automation']['sections']['az'][1]['h'] ??= 'Yerli tətbiqin əhəmiyyəti';
$localized['pages']['office-automation']['sections']['az'][1]['p'][0] ??= 'Avtomatlaşdırma proqram quraşdırması deyil, təşkilati dəyişiklikdir. İyirmi ildir kağızdan istifadə edən işçilərə real təlim və ilk həftələrdə yaxınlıqda kimsə lazımdır. Komandamız Urmiyadadır — quraşdırma, təlim və nasazlıqların aradan qaldırılması şəxsən həyata keçirilir. Həssas təşkilatlar üçün sistem tamamilə öz binanızdakı serverlərdə işləyə bilər.';
$localized['pages']['office-automation']['faq']['az'][0]['q'] ??= 'Yerləşdirmə nə qədər vaxt aparır?';
$localized['pages']['office-automation']['faq']['az'][0]['a'] ??= 'Kiçik və orta təşkilatlar üçün konfiqurasiya, arxiv miqrasiyası və təlim daxil olmaqla 2–6 həftə.';
$localized['pages']['office-automation']['faq']['az'][1]['q'] ??= 'Məlumatlarımız harada saxlanılır?';
$localized['pages']['office-automation']['faq']['az'][1]['a'] ??= 'Sizin seçiminiz: təşkilatınızın daxilindəki serverdə və ya İranda gündəlik ehtiyat nüsxələri olan xüsusi ServerNet serverində. Hər iki halda məlumat sizindir və tam ixrac mümkündür.';
$localized['pages']['office-automation']['faq']['az'][2]['q'] ??= 'Mühasibat proqramımızla inteqrasiya olunurmu?';
$localized['pages']['office-automation']['faq']['az'][2]['a'] ??= 'Bunu ilkin təhlildə qiymətləndiririk; ümumi İran proqram paketlərinin məlum inteqrasiya yolları var.';
$localized['pages']['app-development']['title']['az'] ??= 'Urmiyada Mobil Tətbiq Hazırlanması | Android və iOS — ServerNet';
$localized['pages']['app-development']['desc']['az'] ??= 'Urmiyada mobil tətbiq dizaynı və hazırlanması: mağaza, xidmət və korporativ tətbiqlər Android və iOS üçün, idarəetmə paneli və yerli dəstəklə.';
$localized['pages']['app-development']['h1']['az'] ??= 'Urmiyada Mobil Tətbiq Hazırlanması';
$localized['pages']['app-development']['lead']['az'] ??= 'Yaxşı tətbiq kodla deyil, aydın ideya ilə başlayır. Əvvəlcə dürüst şəkildə yoxlayırıq ki, tətbiq biznesiniz üçün doğru vasitədir — əgər belədirsə, onu on beş ildir Urmiyada proqram təminatı təqdim edən komanda ilə qururuq.';
$localized['pages']['app-development']['sections']['az'][0]['h'] ??= 'Tətbiq, yoxsa veb tətbiq? Dürüst deyirik';
$localized['pages']['app-development']['sections']['az'][0]['p'][0] ??= 'Bir çox biznes sürətli quraşdırıla bilən veb tətbiq eyni nəticəni xeyli az xərclə verəcəyi halda native tətbiq üçün pul ödəyir. Tətbiq o zaman dəyərlidir ki, push bildirişlərə, oflayn istifadəyə, cihaz avadanlığına ehtiyacınız olsun — və ya ikonunuzun ana ekranında olmasını istəyən gündəlik qayıdan müştəriləriniz olsun.';
$localized['pages']['app-development']['sections']['az'][1]['h'] ??= 'Nə hazırlayırıq';
$localized['pages']['app-development']['sections']['az'][1]['list'][0] ??= 'Mağaza tətbiqləri — kataloq, səbət, ödəniş, kampaniyalar';
$localized['pages']['app-development']['sections']['az'][1]['list'][1] ??= 'Sifariş izləmə ilə xidmət və rezervasiya tətbiqləri';
$localized['pages']['app-development']['sections']['az'][1]['list'][2] ??= 'Korporativ tətbiqlər: daxili sistemlərinizin mobil tərəfi';
$localized['pages']['app-development']['sections']['az'][1]['list'][3] ??= 'Səyyar satış komandaları üçün paylama tətbiqləri';
$localized['pages']['app-development']['sections']['az'][1]['p'][0] ??= 'Hər tətbiq veb idarəetmə paneli ilə təqdim olunur, Android/iOS isə vahid kod bazasından hazırlanır — iki tətbiq üçün ödəniş etmirsiniz.';
$localized['pages']['app-development']['sections']['az'][2]['h'] ??= 'Əsl məhsul backend-dir';
$localized['pages']['app-development']['sections']['az'][2]['p'][0] ??= 'Canlı backend olmayan tətbiq sadəcə qabıqdır. Sizinki monitorinq və ehtiyat nüsxələrlə ServerNet infrastrukturunda işləyir — istifadəçi bazanız on dəfə artsa, miqyaslama bir telefon zəngidir, böhran deyil. Biz həmçinin Myket, Café Bazaar, Google Play və App Store-da yayımlanmanı həyata keçiririk.';
$localized['pages']['app-development']['faq']['az'][0]['q'] ??= 'Başlamaq üçün nə lazımdır?';
$localized['pages']['app-development']['faq']['az'][0]['a'] ??= 'Sadəcə biznesinizin aydın təsviri və istifadəçilərin tətbiqdə nə etməli olduğu. Qalan hər şey bizimlə addım-addım irəliləyir.';
$localized['pages']['app-development']['faq']['az'][1]['q'] ??= 'iOS üçün də hazırlayırsınız?';
$localized['pages']['app-development']['faq']['az'][1]['a'] ??= 'Bəli — çarpaz platformalı hazırlanma vahid kod bazasından Android və iOS yaradır.';
$localized['pages']['app-development']['faq']['az'][2]['q'] ??= 'İşə salındıqdan sonra yeniləmələrlə kim məşğul olur?';
$localized['pages']['app-development']['faq']['az'][2]['a'] ??= 'İllik dəstək müqaviləsi xəta düzəlişlərini və ƏS uyğunluğunu əhatə edir; yeni funksiyalar ayrıca qiymətləndirilir.';
$localized['pages']['erp']['title']['az'] ??= 'Urmiyada ERP | Satış, Anbar və Maliyyə Bir Sistemdə — ServerNet';
$localized['pages']['erp']['desc']['az'] ??= 'Sənaye və ticarət üçün Urmiyada ERP yerləşdirilməsi: satış, anbar, istehsal və maliyyəni birləşdirin. Təhlil, yerləşdirmə və yerində təlim.';
$localized['pages']['erp']['h1']['az'] ??= 'Urmiyada ERP — cədvəllər işləməyi dayandıranda';
$localized['pages']['erp']['lead']['az'] ??= 'ERP-yə ehtiyacın əlaməti sadədir: satış bir faylda, ehtiyat başqa faylda, hesablar üçüncüdə — və heç biri uyğun gəlmir. ERP bu adaları Qərbi Azərbaycandakı real bizneslər üçün ölçülmüş vahid qitəyə çevirir.';
$localized['pages']['erp']['sections']['az'][0]['h'] ??= 'ERP nəhənglər üçün deyil, orta şirkətlər üçün də';
$localized['pages']['erp']['sections']['az'][0]['p'][0] ??= 'Əlli nəfərlik fabrik və ya üç anbarı olan ticarət şirkəti korporasiya ilə eyni ağrıları daha kiçik miqyasda yaşayır — və bu miqyasda həllə layiqdir. Biz modul şəklində yerləşdiririk: ən ağrılı sahədən başlayırıq (adətən satış və anbar), sonra hər modul oturuşduqca digərlərini əlavə edirik. Təşkilatınız heç vaxt hər şeyi bir gecədə dəyişməli olmur.';
$localized['pages']['erp']['sections']['az'][1]['h'] ??= 'Modullar';
$localized['pages']['erp']['sections']['az'][1]['list'][0] ??= 'Satış və müştərilər — təkliflər, hesab-fakturalar, yığımlar, tam tarixçə';
$localized['pages']['erp']['sections']['az'][1]['list'][1] ??= 'Anbar — canlı çoxanbar qalıqları, sifariş nöqtələri, inventarizasiya';
$localized['pages']['erp']['sections']['az'][1]['list'][2] ??= 'İstehsal — materiallar siyahısı, planlaşdırma, maya dəyəri';
$localized['pages']['erp']['sections']['az'][1]['list'][3] ??= 'Maliyyə — mühasibat inteqrasiyası və məhsul üzrə mənfəət';
$localized['pages']['erp']['sections']['az'][1]['list'][4] ??= 'İdarə panelləri — bugünkü satışlar, kritik qalıqlar, vaxtı keçmiş debitor borcları';
$localized['pages']['erp']['sections']['az'][2]['h'] ??= 'Yerində quraşdırma, məlumatlarınız sizin nəzarətinizdə';
$localized['pages']['erp']['sections']['az'][2]['p'][0] ??= 'Urmiyada sizin real proseslərinizi sənədləşdiririk, sistemi onlara uyğunlaşdırırıq və işçilərinizin yanında qalırıq, ta ki sistem oturuşana qədər. ERP məlumatları — maya dəyərləri, marjalar, müştəri siyahıları — sizin ən həssas aktivinizdir; İranda ayrılmış serverdə və ya öz avadanlığınızda işləyir.';
$localized['pages']['erp']['faq']['az'][0]['q'] ??= 'ERP quraşdırması nə qədər vaxt aparır?';
$localized['pages']['erp']['faq']['az'][0]['a'] ??= 'İlk modul (adətən satış + anbar) 1–3 ay çəkir; sonrakı modullar daha sürətli gedir.';
$localized['pages']['erp']['faq']['az'][1]['q'] ??= 'Mövcud mühasibat proqramımıza nə olacaq?';
$localized['pages']['erp']['faq']['az'][1]['a'] ??= 'Adətən qalır: ERP onunla məlumat mübadiləsi edir, beləliklə mühasibiniz öz alətlərini saxlayır və ikiqat qeydiyyat aradan qalxır.';
$localized['pages']['erp']['faq']['az'][2]['q'] ??= 'ERP hansı ölçüdə məna kəsb edir?';
$localized['pages']['erp']['faq']['az'][2]['a'] ??= 'Praktik qayda: birdən çox anbar, ya da satışları iki nəfərdən çox daxil edir və ay sonu rəqəmləri heç vaxt uyğunlaşmır.';
$localized['pages']['seo']['title']['az'] ??= 'Urmiyada SEO | Yerli bazar üçün Google-ın ilk səhifəsi — ServerNet';
$localized['pages']['seo']['desc']['az'] ??= 'Urmiyada SEO xidmətləri: Qərbi Azərbaycan biznesləri üçün yerli SEO, texniki SEO, məzmun və şəffaf aylıq hesabatlar — öz metodları ilə reytinqə çıxan komanda tərəfindən.';
$localized['pages']['seo']['h1']['az'] ??= 'Urmiyada SEO';
$localized['pages']['seo']['lead']['az'] ??= 'Urmiyada müştəri “Urmiyada X-in qiyməti” axtaranda ya sizi, ya da rəqibinizi tapır. SEO həmin anın mühəndisliyidir — və biz onu öz saytımızı reytinqə çıxaran eyni metodlarla tətbiq edirik.';
$localized['pages']['seo']['sections']['az'][0]['h'] ??= 'Yerli SEO fərqli oyundur';
$localized['pages']['seo']['sections']['az'][0]['p'][0] ??= '“Veb dizayn” üçün ölkə səviyyəsində rəqabət amansızdır; “Urmiyada veb dizayn” üçün rəqabət qazanıla biləndir — rəqiblərin çoxu bunun üçün düzgün səhifələr heç vaxt yaratmayıb. Yerli SEO həmin imkanları tapmaq və hər xidmət və hər hədəf şəhər üçün real səhifə yaratmaq deməkdir, şəhər adı dəyişdirilmiş yüz nüsxə deyil.';
$localized['pages']['seo']['sections']['az'][1]['h'] ??= 'Dörd sütunumuz';
$localized['pages']['seo']['sections']['az'][1]['list'][0] ??= 'Texniki SEO — sürət, strukturlaşdırılmış məlumat, təmiz URL-lər, tarama sağlamlığı';
$localized['pages']['seo']['sections']['az'][1]['list'][1] ??= 'Real müştəri suallarına cavab verən məzmun';
$localized['pages']['seo']['sections']['az'][1]['list'][2] ??= 'Yerli nüfuz — etibarlı profillər və təbii linklər';
$localized['pages']['seo']['sections']['az'][1]['list'][3] ??= 'Ölçmə — aylıq reytinq/trafik/lid hesabatları, dürüst kurs dəyişiklikləri ilə';
$localized['pages']['seo']['sections']['az'][2]['h'] ??= 'Realist gözləntilər';
$localized['pages']['seo']['sections']['az'][2]['p'][0] ??= 'Bir ay ərzində ilk səhifə nəticələri vəd edən hər kəs təxmin edir və ya yalan danışır. SEO ilk siqnallarını 2–3-cü aylarda, sabit nəticələri isə 4–6-cı aylarda göstərir. Müqaviləmiz aylıqdır, uzun müddətli bağlılıq yoxdur.';
$localized['pages']['seo']['faq']['az'][0]['q'] ??= 'Urmiyada SEO nə qədər başa gəlir?';
$localized['pages']['seo']['faq']['az'][0]['a'] ??= 'Rəqabətdən və həcmdən asılı olaraq ayda bir neçə milyon IRT-dən başlayır; pulsuz sayt baxışından sonra dəqiq rəqəm və üç aylıq plan alırsınız.';
$localized['pages']['seo']['faq']['az'][1]['q'] ??= 'Reytinqə zəmanət verirsiniz?';
$localized['pages']['seo']['faq']['az'][1]['a'] ??= 'Heç bir dürüst agentlik verə bilməz — Google heç kimin vədi deyil. Biz şəffaf işə və real hesabata zəmanət veririk və öz nəticələrimizi göstəririk.';
$localized['pages']['seo']['faq']['az'][2]['q'] ??= 'Saytım başqa yerdə hazırlanıb. Onun SEO-sunu edə bilərsiniz?';
$localized['pages']['seo']['faq']['az'][2]['a'] ??= 'Bəli, texniki auditdən sonra. Əgər struktur SEO-ya mane olursa, əvvəlcə düzəlişin dəyərini dürüst şəkildə deyirik.';
$localized['pages']['corporate-website']['title']['az'] ??= 'Urmiyada Korporativ Veb Sayt Dizaynı | Ciddi Şirkətlər Üçün — ServerNet';
$localized['pages']['corporate-website']['desc']['az'] ??= 'İstehsalçılar, ticarətçilər və xidmət şirkətləri üçün Urmiyada korporativ veb sayt dizaynı: peşəkar struktur, ixrac üçün ikidilli, etimadnamələr və etibarlı hostinq.';
$localized['pages']['corporate-website']['h1']['az'] ??= 'Urmiyada Korporativ Vebsayt Dizaynı';
$localized['pages']['corporate-website']['lead']['az'] ??= 'Korporativ vebsayt yaradıcı oyunlar üçün yer deyil — etimad qurmaq üçün yerdir. B2B müştəri, bank, xarici tərəfdaş və ya tender məmuru otuz saniyə ərzində sizi ciddi qəbul edib-etmədiyinə qərar verir. Yaxşı korporativ sayt həmin otuz saniyəni qazanır.';
$localized['pages']['corporate-website']['sections']['az'][0]['h'] ??= 'Korporativ saytı “ciddi” edən nədir';
$localized['pages']['corporate-website']['sections']['az'][0]['p'][0] ??= 'Aydın struktur — kim olduğunuz, nə etdiyiniz, sizə necə çatmaq olar, iki klikdə. Rəsmi kimlik: qeydiyyat nömrələri, lisenziyalar, sertifikatlar, real ünvan. Və on başqa yerli saytda görünən şablon deyil, korporativ rənglərinizdə düşünülmüş dizayn. Bunu qüsursuz mobil göstərmə, sürət və Google üçün təşkilat sxemi ilə tamamlayırıq.';
$localized['pages']['corporate-website']['sections']['az'][1]['h'] ??= 'İxracatçılar üçün: ikidilli və üçdilli saytlar';
$localized['pages']['corporate-website']['sections']['az'][1]['p'][0] ??= 'Qərbi Azərbaycan sərhəd vilayətidir; onun ciddi şirkətləri Türkiyə və İraqla ticarət edir. Korporativ saytınız ilk gündən fars, türk və ingilis dillərində danışa bilər — düzgün biznes tərcüməsi ilə — və xarici tərəfdaşlar üçün sürətli yüklənməsi üçün Avropa serverlərimizdə yerləşdirilə bilər. Xarici tərəfdaş üçün vebsaytınız şirkətinizin ilk etimad sənədidir.';
$localized['pages']['corporate-website']['sections']['az'][2]['h'] ??= 'Məzmunu da biz yazırıq';
$localized['pages']['corporate-website']['sections']['az'][2]['p'][0] ??= 'Korporativ sayt layihələrinin çoxu “Haqqımızda” bölməsində dayanır. Məzmun komandamız sizinlə bir dəfə müsahibə aparır və rəsmi mətnləri yazır — tarix, istehsal xətləri, sertifikatlar, əsas layihələr. Siz yalnız təsdiq edirsiniz.';
$localized['pages']['corporate-website']['faq']['az'][0]['q'] ??= 'Neçə səhifə və nə qədər?';
$localized['pages']['corporate-website']['faq']['az'][0]['a'] ??= 'Adətən 8–20 səhifə: ana səhifə, haqqımızda, məhsullar/xidmətlər, layihələr, sertifikatlar, əlaqə. Təxminən 25M IRT-dən; çoxdilli versiyalar ayrıca qiymətləndirilir.';
$localized['pages']['corporate-website']['faq']['az'][1]['q'] ??= 'Mövcud domenimizi və reytinqlərimizi saxlaya bilərsinizmi?';
$localized['pages']['corporate-website']['faq']['az'][1]['a'] ??= 'Bəli — domeninizi qoruyuruq və düzgün yönləndirmələr qururuq ki, mövcud Google reytinqləri keçsin. Bu cür miqrasiya bizim ixtisasımızdır.';
$localized['pages']['corporate-website']['faq']['az'][2]['q'] ??= 'Loqo və fotoqrafiya ilə də məşğul olursunuzmu?';
$localized['pages']['corporate-website']['faq']['az'][2]['a'] ??= 'Bəli — dizaynerlərimizlə loqo və kimlik işi, Urmiya və yaxınlıq üçün sənaye fotoqrafiyası təşkil oluna bilər.';
$localized['pages']['ecommerce-website']['title']['az'] ??= 'Urmiyada E-ticarət Vebsaytı | Əsl Onlayn Mağaza — ServerNet';
$localized['pages']['ecommerce-website']['desc']['az'] ??= 'Urmiyada onlayn mağaza dizaynı: ödəniş şlüzü, inventar, çatdırılma və etimad möhürü — ServerNet-in öz infrastrukturunda yerləşdirilir ki, ən sıx kampaniyanıza tab gətirsin.';
$localized['pages']['ecommerce-website']['h1']['az'] ??= 'Urmiyada E-ticarət Vebsaytı Dizaynı';
$localized['pages']['ecommerce-website']['lead']['az'] ??= 'Onlayn mağaza vebsayt deyil — hər gün işləməli olan satış bölməsidir: sifariş qəbul etmək, ödəniş almaq, stoku izləmək, göndərmək. Biz onu vitrin kimi deyil, biznes bölməsi kimi qururuq.';
$localized['pages']['ecommerce-website']['sections']['az'][0]['h'] ??= 'Mağazanın ilk gündən lazım olan hər şeyi';
$localized['pages']['ecommerce-website']['sections']['az'][0]['list'][0] ??= 'Gündəlik hesablaşma ilə birbaşa bank ödəniş şlüzü';
$localized['pages']['ecommerce-website']['sections']['az'][0]['list'][1] ??= 'Az qalan stok xəbərdarlıqları və çox anbar dəstəyi ilə avtomatik inventar';
$localized['pages']['ecommerce-website']['sections']['az'][0]['list'][2] ??= 'Çatdırılma: Urmiya üçün şəhər kuryer tarifləri, İranın qalan hissəsi üçün poçt';
$localized['pages']['ecommerce-website']['sections']['az'][0]['list'][3] ??= 'Təsdiqə qədər etimad möhürü (Enamad) rəhbərliyi';
$localized['pages']['ecommerce-website']['sections']['az'][0]['list'][4] ??= 'Endirim kodları, kampaniyalar və sadə admin paneli';
$localized['pages']['ecommerce-website']['sections']['az'][1]['h'] ??= 'Hostinq: mağazaların öldüyü və ya satdığı yer';
$localized['pages']['ecommerce-website']['sections']['az'][1]['p'][0] ??= 'Ucuz paylaşılan hostinqdə mağaza ilk ciddi kampaniyasına tab gətirmir: reklam edirsiniz, trafik gəlir, sayt sürünür və ödəyən müştərilər səbətlərini tərk edir. Mağazalarımız ServerNet infrastrukturunda işləyir və işə salınmadan əvvəl yük testindən keçirilir. İran hostinqi beynəlxalq pozuntular zamanı belə mağazanı yerli müştərilər üçün sürətli və əlçatan saxlayır.';
$localized['pages']['ecommerce-website']['sections']['az'][2]['h'] ??= 'Orqanik satış: özü gələn müştərilər';
$localized['pages']['ecommerce-website']['sections']['az'][2]['p'][0] ??= 'Reklam ödəməyi dayandırdığınız an satmağı dayandırır; SEO isə aktivdir. Məhsul və kateqoriya səhifələrini axtarış üçün sıfırdan qururuq — zəngin məhsul sxemi və min məhsulda da təmiz qalan təmiz struktur.';
$localized['pages']['ecommerce-website']['faq']['az'][0]['q'] ??= 'Onlayn mağaza nə qədər başa gəlir?';
$localized['pages']['ecommerce-website']['faq']['az'][0]['a'] ??= 'Standart mağaza üçün təxminən 40M IRT-dən başlayır; xüsusi inteqrasiyalar (mühasibatlıq, anbar, tətbiq) müqavilədən əvvəl şəffaf şəkildə qiymətləndirilir.';
$localized['pages']['ecommerce-website']['faq']['az'][1]['q'] ??= 'Məhsulları kim daxil edir?';
$localized['pages']['ecommerce-website']['faq']['az'][1]['a'] ??= 'İlkin daxiletmə hər iki halda razılaşdırılır; sizə təlim verilir və böyük kataloqlar üçün Excel-dən toplu idxal mövcuddur.';
$localized['pages']['ecommerce-website']['faq']['az'][2]['q'] ??= 'Marketpleyslər haqqında nə demək olar?';
$localized['pages']['ecommerce-website']['faq']['az'][2]['a'] ??= 'Marketpleyslər tamamlayıcı kanaldır: komissiya alırlar və müştəriyə sahib olurlar. Öz mağazanız tam marja və müştəri sahibliyi deməkdir — ağıllı satıcılar hər ikisini işlədir.';
$localized['pages']['portfolio']['title']['az'] ??= 'Urmiyada Veb Dizayn Portfoliosu | ServerNet Layihələri';
$localized['pages']['portfolio']['desc']['az'] ??= 'ServerNet-in Urmiya və Qərbi Azərbaycanda veb dizayn portfoliosu: korporativ, elektron ticarət və təşkilati layihələr — real yerli bizneslər üçün on beş illik real iş.';
$localized['pages']['portfolio']['h1']['az'] ??= 'Urmiyada Veb Dizayn Portfoliosumuz';
$localized['pages']['portfolio']['lead']['az'] ??= 'Qiymətləri müqayisə etməzdən əvvəl portfolioları müqayisə edin — və yalnız ekran görüntülərini deyil: canlı saytları açın, sürəti hiss edin və mümkünsə sahibləri ilə danışın. Portfolio­muz bu əyalətdəki real bizneslər üçün real layihələrdir.';
$localized['pages']['portfolio']['sections']['az'][0]['h'] ??= 'Yerli portfolio niyə daha çox dəyər verir';
$localized['pages']['portfolio']['sections']['az'][0]['p'][0] ??= 'Hər kəs gözəl ekran görüntüləri yerləşdirə bilər. Saxtalaşdırıla bilməyən şey yerli müştəridir: mağaza sahibi və ya zavod müdiri bu şəhərdədir və əməkdaşlığın necə keçdiyini birbaşa ondan soruşa bilərsiniz. Üzbəüz görüşdə sizin sahənizə aid canlı layihələri — sahiblərinin icazəsi ilə, real trafik rəqəmləri daxil olmaqla — göstəririk.';
$localized['pages']['portfolio']['sections']['az'][1]['h'] ??= 'Harada təhvil vermişik';
$localized['pages']['portfolio']['sections']['az'][1]['list'][0] ??= 'Əyalət üzrə istehsalçılar və ticarətçilər üçün korporativ saytlar';
$localized['pages']['portfolio']['sections']['az'][1]['list'][1] ??= 'Pərakəndə satış və distribusiya elektron ticarəti';
$localized['pages']['portfolio']['sections']['az'][1]['list'][2] ??= 'Daxili istifadəçiləri olan təşkilati portallar';
$localized['pages']['portfolio']['sections']['az'][1]['list'][3] ??= 'Tibbi, təhsil, hüquqi və turizm xidmətləri';
$localized['pages']['portfolio']['sections']['az'][1]['list'][4] ??= 'Türkiyə və İraqa ixrac edənlər üçün çoxdilli layihələr';
$localized['pages']['portfolio']['sections']['az'][2]['h'] ??= 'Real uğur göstəricimiz';
$localized['pages']['portfolio']['sections']['az'][2]['p'][0] ??= 'Altı ay ərzində tərk edilən gözəl sayt uğursuzluqdur. Qürurumuz işləməyə davam edən layihələr və illər sonra da müştərimiz olan sahiblərdir — müştəri saxlanması bizim ən dürüst portfoliomuzdur.';
$localized['pages']['portfolio']['faq']['az'][0]['q'] ??= 'Niyə bütün portfolio ictimai deyil?';
$localized['pages']['portfolio']['faq']['az'][0]['a'] ??= 'Bəzi korporativ müştərilər ictimai şəkildə göstərilməməyi üstün tuturlar; buna hörmət edirik və görüşlərdə icazə ilə aidiyyəti nümunələri paylaşırıq.';
$localized['pages']['portfolio']['faq']['az'][1]['q'] ??= 'Əvvəlki müştərilərinizlə danışa bilərəm?';
$localized['pages']['portfolio']['faq']['az'][1]['a'] ??= 'Bəli — ciddi layihələr üçün referanslar təqdim edirik; bir neçə qısa zəng səhifələrlə reklamdan daha yaxşıdır.';
$localized['pages']['portfolio']['faq']['az'][2]['q'] ??= 'Sizin mənim sahəmdə nümunəniz yoxdur. Bu problemdir?';
$localized['pages']['portfolio']['faq']['az'][2]['a'] ??= 'Satış və etimad modelləri sahələr arasında keçərlidir; spesifik olan sizin biznes biliyinizdir və bu, ilk görüşdən başlayır.';
$localized['pages']['support']['title']['az'] ??= 'Urmiyada Vebsayt Xidməti | Təhlükəsizlik, Ehtiyat Nüsxələr, Yeniləmələr — ServerNet';
$localized['pages']['support']['desc']['az'] ??= 'Urmiyada vebsayt dəstəyi və xidməti: monitorinq, ehtiyat nüsxələr, təhlükəsizlik və real cavab müddətləri ilə düzəlişlər — ServerNet və ya başqası tərəfindən hazırlanmış saytlar üçün.';
$localized['pages']['support']['h1']['az'] ??= 'Urmiyada Vebsayt Dəstəyi';
$localized['pages']['support']['lead']['az'] ??= 'Vebsayt mağaza kimidir: tikilməsi bir dəfə olur, açıq saxlanması gündəlik işdir. Dəstək o deməkdir ki, kimsə saytınızın işlək, təhlükəsiz və ehtiyat nüsxəli olmasını təmin edir — və nəsə pozulanda bu şəhərdə cavab verir.';
$localized['pages']['support']['sections']['az'][0]['h'] ??= 'Dəstəyimizin əhatə etdikləri';
$localized['pages']['support']['sections']['az'][0]['list'][0] ??= '24/7 işləkliyin monitorinqi — adətən sizdən əvvəl bilirik';
$localized['pages']['support']['sections']['az'][0]['list'][1] ??= 'Gündəlik saytdan kənar ehtiyat nüsxələr';
$localized['pages']['support']['sections']['az'][0]['list'][2] ??= 'Əsas və plagin təhlükəsizlik yeniləmələri, SSL, müdaxilə nəzarəti';
$localized['pages']['support']['sections']['az'][0]['list'][3] ??= 'Aydın prioritetlərlə nasazlıqların aradan qaldırılması — ödəniş xətalarından ağ ekranlara qədər';
$localized['pages']['support']['sections']['az'][0]['list'][4] ??= 'Aylıq məzmun dəyişiklikləri kvotası';
$localized['pages']['support']['sections']['az'][0]['list'][5] ??= 'Aylıq hesabat: nə baş verdi, biz nə etdik';
$localized['pages']['support']['sections']['az'][1]['h'] ??= 'Hər kəs tərəfindən hazırlanmış saytları öz üzərimizə götürürük';
$localized['pages']['support']['sections']['az'][1]['p'][0] ??= 'Bəlkə də sizin qurucunuz cavab verməyi dayandırıb. Bizim ələ keçirmə rutinimiz çoxdan sınaqdan keçib: girişləri toplayırıq, texniki və təhlükəsizlik auditi aparırıq, tam ehtiyat nüsxə yaradırıq, vəziyyəti hesabatla təqdim edirik — sonra siz davamlı dəstək və ya birdəfəlik xilas arasında seçim edirsiniz. ServerNet hostinqinə miqrasiya pulsuzdur və adətən ilk nəzərəçarpan yaxşılaşma olur.';
$localized['pages']['support']['sections']['az'][2]['h'] ??= 'Aydın qiymətlər, heç bir bağlılıq yoxdur';
$localized['pages']['support']['sections']['az'][2]['p'][0] ??= 'Saytın nə qədər kritik olmasına və sizə nə qədər dəyişiklik lazım olduğuna əsaslanan üç sadə aylıq paket. Məcburi uzunmüddətli müqavilə yoxdur: hansı ayda narazı qalsanız, bütün girişləriniz və ehtiyat nüsxələrinizlə ayrılırsınız. Gedə bilən, amma getməyən müştəri — bizim saxlanma strategiyamız budur.';
$localized['pages']['support']['faq']['az'][0]['q'] ??= 'WordPress saytlarını dəstəkləyirsiniz?';
$localized['pages']['support']['faq']['az'][0]['a'] ??= 'Bəli — WordPress bizim ələ keçirdiyimiz ən çox yayılmış sistemdir: təhlükəsiz yeniləmələr, zərərli proqramların təmizlənməsi və sürət optimallaşdırılması.';
$localized['pages']['support']['faq']['az'][1]['q'] ??= 'Saytım hacklənib. Kömək edə bilərsiniz?';
$localized['pages']['support']['faq']['az'][1]['a'] ??= 'Bəli, təmizləmə və bərpa bizim üçün adi işdir: boşluğu bağlayırıq, kodu təmizləyirik və necə daxil olduqlarını sizə izah edirik.';
$localized['pages']['support']['faq']['az'][2]['q'] ??= 'Minimum öhdəlik nə qədərdir?';
$localized['pages']['support']['faq']['az'][2]['a'] ??= 'Bir ay. Yenilənmə aydan-aya və istəyə bağlıdır.';
$localized['ui']['consult_short']['ru'] ??= 'Бесплатная консультация';
$localized['ui']['free_consult']['ru'] ??= 'Запросить бесплатную консультацию';
$localized['ui']['portfolio_btn']['ru'] ??= 'Портфолио';
$localized['ui']['call_office']['ru'] ??= 'Позвонить в наш офис в Урмии';
$localized['ui']['all_services']['ru'] ??= 'Все наши услуги в Урмии';
$localized['ui']['all_services_s']['ru'] ??= 'Все наши услуги';
$localized['ui']['services_kicker']['ru'] ??= 'Услуги';
$localized['ui']['services_h2']['ru'] ??= 'Что мы можем создать для вас';
$localized['ui']['services_p']['ru'] ??= 'У каждой услуги есть своя страница с процессом работы, ориентирами по ценам и ответами на частые вопросы.';
$localized['ui']['cities_kicker']['ru'] ??= 'Западный Азербайджан';
$localized['ui']['cities_h2']['ru'] ??= 'Наши услуги по всей провинции';
$localized['ui']['cities_p']['ru'] ??= 'От Хоя до Махабада — проекты управляются из нашего офиса в Урмии, с выездом на место при необходимости.';
$localized['ui']['webdesign_in']['ru'] ??= 'Веб-дизайн в';
$localized['ui']['faq_kicker']['ru'] ??= 'Частые вопросы';
$localized['ui']['faq_h2']['ru'] ??= 'Вопросы, которые мы слышим перед каждым проектом';
$localized['ui']['identity_h2']['ru'] ??= 'Настоящая зарегистрированная компания в %s';
$localized['ui']['office_line']['ru'] ??= 'Наш офис: %s.';
$localized['ui']['phone_line']['ru'] ??= 'Телефон офиса:';
$localized['ui']['first_free']['ru'] ??= 'Первая консультация бесплатна и ни к чему не обязывает.';
$localized['ui']['related_kicker']['ru'] ??= 'Связанные';
$localized['ui']['related_h2']['ru'] ??= 'Связанные услуги в Урмии';
$localized['ui']['hub_link']['ru'] ??= 'Урмия — центр';
$localized['ui']['hub_urmia']['ru'] ??= 'Урмия (центр)';
$localized['ui']['other_cities']['ru'] ??= 'Другие города провинции';
$localized['ui']['cta_h2']['ru'] ??= 'Начните свой проект с встречи без обязательств';
$localized['ui']['cta_p']['ru'] ??= 'Расскажите, что вам нужно — лично в Урмии или по видеосвязи — и мы вернёмся с чётким техническим и финансовым предложением.';
$localized['ui']['cta_btn']['ru'] ??= 'Записаться на встречу';
$localized['ui']['start_talk']['ru'] ??= 'Начать разговор';
$localized['ui']['crumb_home']['ru'] ??= 'Главная';
$localized['ui']['crumb_hub']['ru'] ??= 'Услуги в Урмии';
$localized['ui']['badge_hub']['ru'] ??= '%s · рег. № %s · с %s';
$localized['ui']['badge_page']['ru'] ??= '%s · %s · с %s';
$localized['ui']['city_why_h2']['ru'] ??= 'Почему бизнесу в %s нужен профессиональный сайт';
$localized['ui']['city_srv_h2']['ru'] ??= 'Что мы предлагаем в %s';
$localized['ui']['city_flow_h2']['ru'] ??= 'Как мы работаем с бизнесом за пределами Урмии';
$localized['ui']['city_cta_h2']['ru'] ??= 'Ваш бизнес в %s — ваш сайт, готовый к работе';
$localized['ui']['city_cta_p']['ru'] ??= 'Расскажите, что вам нужно, в коротком звонке и получите чёткое техническое и финансовое предложение — без обязательств.';
$localized['ui']['city_title']['ru'] ??= 'Веб-дизайн в %s | ServerNet — зарегистрированы в Западном Азербайджане';
$localized['ui']['city_desc']['ru'] ??= 'Веб-дизайн в %s от ServerNet: корпоративные, интернет-магазины и сервисные сайты на нашей собственной инфраструктуре, с локальным SEO и реальной поддержкой из столицы провинции. С 2009 года.';
$localized['ui']['city_lead']['ru'] ??= 'Сайты, интернет-магазины и программное обеспечение для бизнеса в %s — от компании, зарегистрированной в этой провинции с 2009 года и имеющей собственную хостинговую инфраструктуру.';
$localized['ui']['city_ld_desc']['ru'] ??= 'Услуги веб-дизайна и разработки ПО для бизнеса в %s, Западный Азербайджан.';
$localized['identity']['company']['ru'] ??= 'Etminan Dadeh Pardazan Danesh Co.';
$localized['identity']['city']['ru'] ??= 'Урмия';
$localized['identity']['province']['ru'] ??= 'Западный Азербайджан';
$localized['identity_body']['ru'] ??= '«%BRAND%» — торговая марка <b>%COMPANY%</b>, зарегистрированной в %CITY% (рег. № %REG%) и работающей с %SINCE% года в сфере веб-дизайна, разработки ПО и хостинговой инфраструктуры. Мы управляем собственными серверными кластерами в Иране и Германии.';
$localized['hub']['title']['ru'] ??= 'Услуги веб-дизайна и разработки ПО в Урмии | ServerNet — с 2009 года';
$localized['hub']['desc']['ru'] ??= 'Услуги ServerNet в Урмии: веб-дизайн, электронная коммерция, мобильные приложения, SEO, автоматизация офиса и ERP — от зарегистрированной местной компании с собственной хостинговой инфраструктурой и личной поддержкой.';
$localized['hub']['h1']['ru'] ??= 'Услуги веб-дизайна и разработки ПО в Урмии';
$localized['hub']['lead']['ru'] ??= 'ServerNet с 2009 года создаёт сайты, программное обеспечение и инфраструктуру в Урмии — компания, зарегистрированная в этом городе, размещает ваш сайт на собственных серверах и поддерживает его лично, а не через удалённую очередь заявок.';
$localized['hub']['infra_h2']['ru'] ??= 'Ваш сайт работает на нашей собственной инфраструктуре, а не на арендованном хостинге';
$localized['hub']['infra_p1']['ru'] ??= 'Почти каждое веб-агентство арендует хостинг у кого-то другого; когда что-то ломается, всё, что они могут сделать, — открыть заявку и ждать. ServerNet сама является хостинговой компанией: наши серверные кластеры в дата-центрах Ирана и Германии управляются напрямую нашей технической командой — от оборудования до сети.';
$localized['hub']['infra_p2']['ru'] ??= 'Для вас это означает одного ответственного за каждый уровень, скорость и стабильность, которые мы гарантируем сами, и <b>непрерывность бизнеса при перебоях связи</b> — сайты, размещённые в Иране, остаются доступными для местных клиентов, даже когда международные каналы не работают.';
$localized['hub']['years_h2']['ru'] ??= 'Пятнадцать лет в одном городе';
$localized['hub']['years_p']['ru'] ??= '«%BRAND%» — бренд компании <b>%COMPANY%</b>, зарегистрированной в %CITY% под № %REG% и работающей с %SINCE%. Наши клиенты — в этом городе, они знают друг друга, и вы можете поговорить с несколькими из них до подписания любых документов. Репутация, построенная в небольшом городе, более хрупкая — и потому более настоящая, — чем любая реклама.';
$localized['hub']['cta_h2']['ru'] ??= 'Начните с встречи без обязательств';
$localized['hub']['cta_p']['ru'] ??= 'Расскажите нам о своём бизнесе; мы честно скажем, что вам нужно, сколько это стоит и сколько времени займёт.';
$localized['hub']['ld_name']['ru'] ??= 'Веб-дизайн и разработка ПО в Урмии';
$localized['hub']['ld_desc']['ru'] ??= 'Веб-дизайн, интернет-магазины, мобильные приложения, SEO, автоматизация офиса и ERP в Урмии и Западном Азербайджане.';
$localized['city_names']['khoy']['ru'] ??= 'Хой';
$localized['city_names']['salmas']['ru'] ??= 'Салмас';
$localized['city_names']['mahabad']['ru'] ??= 'Махабад';
$localized['city_names']['bukan']['ru'] ??= 'Букан';
$localized['city_names']['miandoab']['ru'] ??= 'Миандоаб';
$localized['city_names']['piranshahr']['ru'] ??= 'Пираншехр';
$localized['city_names']['naqadeh']['ru'] ??= 'Накаде';
$localized['city_names']['takab']['ru'] ??= 'Такаб';
$localized['city_names']['shahin-dej']['ru'] ??= 'Шахиндеж';
$localized['city_names']['maku']['ru'] ??= 'Маку';
$localized['city_names']['bazargan']['ru'] ??= 'Базарган';
$localized['city_names']['sardasht']['ru'] ??= 'Сардашт';
$localized['city_names']['oshnavieh']['ru'] ??= 'Ошневие';
$localized['city_names']['poldasht']['ru'] ??= 'Полдашт';
$localized['city_names']['showt']['ru'] ??= 'Шовт';
$localized['city_names']['chaldoran']['ru'] ??= 'Чалдоран';
$localized['city_names']['qarah-ziaeddin']['ru'] ??= 'Каразиаэддин';
$localized['city_body']['ru'][0] ??= 'Компании в %CITY% конкурируют далеко за пределами своей улицы: клиенты проверяют вас в Google ещё до звонка. Профессиональный сайт — быстрый, безопасный и правильно проиндексированный — вот как местная компания в %CITY% выигрывает первое впечатление.';
$localized['city_body']['ru'][1] ??= 'ServerNet — зарегистрированная компания по разработке ПО и хостингу со штаб-квартирой в Урмии, работающая в Западном Азербайджане с 2009 года. Мы создаём корпоративные сайты и интернет-магазины, размещаем их на собственной инфраструктуре в Иране и Германии и поддерживаем их силами реальной местной команды. Для компаний в %CITY% мы выполняем всё удалённо, а при необходимости организуем встречи на месте.';
$localized['city_services']['web-design']['t']['ru'] ??= 'Веб-дизайн';
$localized['city_services']['web-design']['d']['ru'] ??= 'от сайтов-визиток до корпоративных порталов, индивидуальный дизайн с локальным SEO';
$localized['city_services']['ecommerce-website']['t']['ru'] ??= 'Интернет-магазины';
$localized['city_services']['ecommerce-website']['d']['ru'] ??= 'платёжный шлюз, учёт товаров и тарифы доставки, настроенные для %CITY%';
$localized['city_services']['corporate-website']['t']['ru'] ??= 'Корпоративные сайты';
$localized['city_services']['corporate-website']['d']['ru'] ??= 'для компаний, работающих с крупными контрактами и тендерами';
$localized['city_services']['seo']['t']['ru'] ??= 'Локальное SEO';
$localized['city_services']['seo']['d']['ru'] ??= 'видимость в поисковых запросах «в %CITY%», где конкуренция всё ещё низкая';
$localized['city_services']['app-development']['t']['ru'] ??= 'Мобильные приложения и индивидуальное ПО';
$localized['city_services']['app-development']['d']['ru'] ??= 'для бизнеса, которому нужны собственные инструменты';
$localized['city_services']['support']['t']['ru'] ??= 'Поддержка сайта';
$localized['city_services']['support']['d']['ru'] ??= 'мы берём на себя ваш текущий сайт, кто бы его ни делал';
$localized['city_flow']['ru'][0] ??= 'Первая встреча проходит по телефону или видео, а визиты на месте в %CITY% можно организовать. Договоры и платежи поэтапные, обучение работе с админ-панелью проводится удалённо, а после сдачи у вас есть прямая линия связи с технической командой в областном центре — а не очередь тикетов на другом конце страны.';
$localized['city_flow']['ru'][1] ??= 'Ваш сайт размещён на собственной инфраструктуре ServerNet: за скорость, ежедневные резервные копии и безопасность отвечает один владелец, а иранский хостинг сохраняет доступность сайта для местных клиентов даже при перебоях международной связи.';
$localized['pages']['web-design']['title']['ru'] ??= 'Веб-дизайн в Урмии | ServerNet — с 2009 года';
$localized['pages']['web-design']['desc']['ru'] ??= 'Профессиональный веб-дизайн в Урмии от ServerNet: индивидуальный дизайн, хостинг на собственной инфраструктуре, локальное SEO и личная поддержка. Зарегистрированная компания с 15-летним опытом.';
$localized['pages']['web-design']['h1']['ru'] ??= 'Веб-дизайн в Урмии';
$localized['pages']['web-design']['lead']['ru'] ??= 'Мы создаём сайты в Урмии с 2009 года — не как агентство-перепродавец, а как компания, владеющая собственной хостинговой инфраструктурой. Ваш сайт работает на наших серверах, его поддерживает команда в этом городе, и он оптимизирован под этот рынок.';
$localized['pages']['web-design']['sections']['ru'][0]['h'] ??= 'Местный партнёр, а не удалённая очередь тикетов';
$localized['pages']['web-design']['sections']['ru'][0]['p'][0] ??= 'Когда ваш веб-дизайнер в другом городе, каждое изменение — это тикет в поддержку. ServerNet зарегистрирована в Урмии (рег. № 19523) и обслуживает бизнес по всему Западному Азербайджану с 2009 года — вы можете встретиться с нами лично, увидеть работающие проекты и точно знать, кто отвечает за ваш сайт.';
$localized['pages']['web-design']['sections']['ru'][1]['h'] ??= 'Разница: наша собственная инфраструктура';
$localized['pages']['web-design']['sections']['ru'][1]['p'][0] ??= 'Почти каждое агентство арендует хостинг у кого-то другого. ServerNet сама является хостинговой компанией: серверные кластеры в Иране и Германии находятся под нашим собственным управлением. Если ваш сайт замедляется, мы устраняем причину — а не открываем тикет у третьей стороны. А иранский хостинг обеспечивает доступность вашего сайта для местных клиентов даже при перебоях международной связи.';
$localized['pages']['web-design']['sections']['ru'][2]['h'] ??= 'Что мы создаём';
$localized['pages']['web-design']['sections']['ru'][2]['p'][0] ??= 'Корпоративные сайты, интернет-магазины с интеграцией платежей, сайты бронирования и услуг, многоотдельные порталы — а также двуязычные и трёхъязычные сайты (персидский/турецкий/английский) для экспортёров и трансграничных компаний, работающих с Турцией и Ираком.';
$localized['pages']['web-design']['sections']['ru'][2]['list'][0] ??= 'Фиксированный письменный договор с поэтапной оплатой';
$localized['pages']['web-design']['sections']['ru'][2]['list'][1] ??= 'Адаптивный дизайн и техническое SEO с первого дня';
$localized['pages']['web-design']['sections']['ru'][2]['list'][2] ??= 'Хостинг на нашей собственной инфраструктуре в первый год включён';
$localized['pages']['web-design']['sections']['ru'][2]['list'][3] ??= 'Практическое обучение работе с панелью администратора';
$localized['pages']['web-design']['faq']['ru'][0]['q'] ??= 'Сколько времени занимает создание сайта?';
$localized['pages']['web-design']['faq']['ru'][0]['a'] ??= 'Корпоративный сайт обычно занимает 2–4 недели, а интернет-магазин — 4–8 недель. Точные сроки фиксируются в договоре.';
$localized['pages']['web-design']['faq']['ru'][1]['q'] ??= 'Сайт после завершения принадлежит мне?';
$localized['pages']['web-design']['faq']['ru'][1]['a'] ??= 'Да — домен регистрируется на ваше имя, вы получаете полный доступ администратора и обучение. Никакой привязки к ServerNet нет.';
$localized['pages']['web-design']['faq']['ru'][2]['q'] ??= 'Можете переделать мой существующий сайт?';
$localized['pages']['web-design']['faq']['ru'][2]['a'] ??= 'Да. Сначала мы проводим аудит текущего сайта; если его структура разумна, мы переделываем дизайн на её основе и сохраняем ваш существующий контент и SEO. Перенос на наш хостинг бесплатный.';
$localized['pages']['web-design-price']['title']['ru'] ??= 'Стоимость сайта в Урмии | Прозрачные цены — ServerNet';
$localized['pages']['web-design-price']['desc']['ru'] ??= 'Цены на разработку сайтов в Урмии: корпоративные, интернет-магазины и сайты организаций. Цена фиксируется до начала работ и включает хостинг на инфраструктуре ServerNet в первый год.';
$localized['pages']['web-design-price']['h1']['ru'] ??= 'Цены на сайты в Урмии';
$localized['pages']['web-design-price']['lead']['ru'] ??= 'За пятнадцать лет проектов в Урмии мы точно знаем, сколько стоит создать каждый тип сайта — поэтому мы фиксируем цену до начала работ, и она не меняется в ходе проекта.';
$localized['pages']['web-design-price']['sections']['ru'][0]['h'] ??= 'Что на самом деле определяет цену';
$localized['pages']['web-design-price']['sections']['ru'][0]['p'][0] ??= 'Три фактора: количество и сложность страниц, нестандартные функции (платёжный шлюз, бронирование, многоязычность, интеграция с бухгалтерией) и контент, который нужно подготовить. Цену никогда не должен завышать посредник — а поскольку дизайн и хостинг выполняются собственными силами, этого звена просто нет.';
$localized['pages']['web-design-price']['sections']['ru'][0]['p'][1] ??= 'Типичные диапазоны: сайты-визитки от примерно 15 млн IRT, полноценные корпоративные сайты от примерно 25 млн, интернет-магазины от примерно 40 млн. Точная сумма фиксируется на первой встрече — до подписания договора, а не после.';
$localized['pages']['web-design-price']['sections']['ru'][1]['h'] ??= 'Включено без дополнительной платы';
$localized['pages']['web-design-price']['sections']['ru'][1]['list'][0] ??= 'Хостинг на нашей собственной инфраструктуре в первый год';
$localized['pages']['web-design-price']['sections']['ru'][1]['list'][1] ??= 'SSL-сертификат, установка и продление';
$localized['pages']['web-design-price']['sections']['ru'][1]['list'][2] ??= 'Адаптивный дизайн для мобильных устройств';
$localized['pages']['web-design-price']['sections']['ru'][1]['list'][3] ??= 'Техническое SEO: скорость, schema, карта сайта, чистые URL';
$localized['pages']['web-design-price']['sections']['ru'][1]['list'][4] ??= 'Обучение работе с панелью администратора';
$localized['pages']['web-design-price']['sections']['ru'][1]['list'][5] ??= 'Регулярное резервное копирование и мониторинг';
$localized['pages']['web-design-price']['sections']['ru'][2]['h'] ??= 'Почему очень дешёвые предложения в итоге обходятся дороже';
$localized['pages']['web-design-price']['sections']['ru'][2]['p'][0] ??= 'Минимальная цена обычно означает готовый шаблон на арендованном общем хостинге, без SEO и без поддержки. Через полгода спасение такого сайта обойдётся дороже, чем правильная разработка с самого начала. Если ваш бюджет ограничен, мы сокращаем объём работ — а не качество — и продумываем путь развития, чтобы ничего не выбрасывать.';
$localized['pages']['web-design-price']['faq']['ru'][0]['q'] ??= 'Какой самый дешёвый сайт вы делаете?';
$localized['pages']['web-design-price']['faq']['ru'][0]['a'] ??= 'Многостраничный сайт-визитку от примерно 15 млн IRT. Ниже этой суммы мы не опускаемся — результат был бы таким, за который мы не могли бы отвечать.';
$localized['pages']['web-design-price']['faq']['ru'][1]['q'] ??= 'Какие есть текущие расходы?';
$localized['pages']['web-design-price']['faq']['ru'][1]['a'] ??= 'Только оплата хостинга и продления доменов по нашим публичным тарифам. Обязательной платы за поддержку нет.';
$localized['pages']['web-design-price']['faq']['ru'][2]['q'] ??= 'Стоит ли сравнивать предложения?';
$localized['pages']['web-design-price']['faq']['ru'][2]['a'] ??= 'Обязательно — но сравнивайте три вещи: на чьём хостинге работает сайт, какое SEO включено и кто поддерживает его после сдачи. Именно здесь предложения действительно различаются.';
$localized['pages']['software-company']['title']['ru'] ??= 'Софтверная компания в Урмии | ServerNet';
$localized['pages']['software-company']['desc']['ru'] ??= 'Зарегистрированная софтверная компания в Урмии (рег. № 19523): заказное веб-ПО, офисная автоматизация, ERP и сетевая инфраструктура для организаций Западного Азербайджана с 2009 года.';
$localized['pages']['software-company']['h1']['ru'] ??= 'Софтверная компания в Урмии';
$localized['pages']['software-company']['lead']['ru'] ??= 'Организация, которой нужно заказное ПО, ищет не фрилансера — ей нужна компания, которая будет отвечать за это ПО и через пять лет. ServerNet зарегистрирована в Урмии с 2009 года и осталась здесь.';
$localized['pages']['software-company']['sections']['ru'][0]['h'] ??= 'Юридическое лицо, реальные договоры';
$localized['pages']['software-company']['sections']['ru'][0]['p'][0] ??= 'Мы заключаем официальные договоры, выставляем официальные счета и участвуем в провинциальных тендерах. Пятнадцать лет в одном городе означают, что наша репутация связана с нашими прошлыми проектами — наши клиенты в Урмии знают друг друга, и это лучшая гарантия качества, которую мы можем предложить.';
$localized['pages']['software-company']['sections']['ru'][1]['h'] ??= 'Что мы создаём';
$localized['pages']['software-company']['sections']['ru'][1]['list'][0] ??= 'Заказное веб-ПО, адаптированное под ваши рабочие процессы';
$localized['pages']['software-company']['sections']['ru'][1]['list'][1] ??= 'Офисная автоматизация — безбумажная переписка и согласования';
$localized['pages']['software-company']['sections']['ru'][1]['list'][2] ??= 'Лёгкая ERP для среднего бизнеса: продажи, склад, финансы';
$localized['pages']['software-company']['sections']['ru'][1]['list'][3] ??= 'Организационные порталы с контролем доступа';
$localized['pages']['software-company']['sections']['ru'][1]['list'][4] ??= 'Мобильные приложения, подключённые к тем же базовым системам';
$localized['pages']['software-company']['sections']['ru'][1]['list'][5] ??= 'Сетевая инфраструктура и виртуализация — родная стихия ServerNet';
$localized['pages']['software-company']['sections']['ru'][2]['h'] ??= 'ПО и инфраструктура под одной крышей';
$localized['pages']['software-company']['sections']['ru'][2]['p'][0] ??= 'Корпоративное ПО должно где-то работать. Когда разработчик и хостинг-провайдер — разные компании, каждая винит другую. В ServerNet оба уровня принадлежат одному владельцу: ваша система может работать на выделенном сервере в Иране с резервными копиями или полностью внутри вашей локальной сети.';
$localized['pages']['software-company']['faq']['ru'][0]['q'] ??= 'Вы работаете с государственными тендерами?';
$localized['pages']['software-company']['faq']['ru'][0]['a'] ??= 'Да — у нас есть зарегистрированное юридическое лицо, история договоров и документация, необходимые для провинциальных тендеров.';
$localized['pages']['software-company']['faq']['ru'][1]['q'] ??= 'Можете ли вы поддерживать или переписать наше устаревшее ПО?';
$localized['pages']['software-company']['faq']['ru'][1]['a'] ??= 'Сначала мы проводим аудит; если поддержка имеет смысл, мы её поддерживаем, иначе переписываем поэтапно с миграцией данных и без простоя.';
$localized['pages']['software-company']['faq']['ru'][2]['q'] ??= 'Вы обслуживаете только Урмию?';
$localized['pages']['software-company']['faq']['ru'][2]['a'] ??= 'Урмия — наша база, но мы поставляем и устанавливаем по всему Западному Азербайджану и по всей стране.';
$localized['pages']['office-automation']['title']['ru'] ??= 'Офисная автоматизация в Урмии | Безбумажные процессы — ServerNet';
$localized['pages']['office-automation']['desc']['ru'] ??= 'Внедрение офисной автоматизации в Урмии: процесс переписки, электронные формы и архив документов с обучением на месте местной командой.';
$localized['pages']['office-automation']['h1']['ru'] ??= 'Офисная автоматизация в Урмии';
$localized['pages']['office-automation']['lead']['ru'] ??= 'Каждое письмо, проходящее через вашу организацию, однажды теряется, ждёт подписи и требует копии в архив. Офисная автоматизация переводит этот цикл в электронный вид — и мы внедряем её в Урмии с практическим обучением сотрудников.';
$localized['pages']['office-automation']['sections']['ru'][0]['h'] ??= 'Что реально меняется';
$localized['pages']['office-automation']['sections']['ru'][0]['p'][0] ??= 'Входящая почта сканируется, нумеруется и автоматически направляется на нужный стол; согласования происходят одним кликом и оставляют полный журнал действий. Внутренние формы — отпуск, закупки, расходы — проходят по заранее заданным маршрутам. Руководство на одной панели видит, что где ждёт и как долго.';
$localized['pages']['office-automation']['sections']['ru'][1]['h'] ??= 'Почему важно локальное внедрение';
$localized['pages']['office-automation']['sections']['ru'][1]['p'][0] ??= 'Автоматизация — это организационное изменение, а не установка ПО. Сотрудникам, двадцать лет работавшим с бумагой, нужно настоящее обучение и кто-то рядом в первые недели. Наша команда в Урмии — настройка, обучение и устранение проблем происходят лично. Для чувствительных организаций система может работать полностью на серверах внутри вашего здания.';
$localized['pages']['office-automation']['faq']['ru'][0]['q'] ??= 'Сколько времени занимает внедрение?';
$localized['pages']['office-automation']['faq']['ru'][0]['a'] ??= 'Для малых и средних организаций — 2–6 недель, включая настройку, перенос архива и обучение.';
$localized['pages']['office-automation']['faq']['ru'][1]['q'] ??= 'Где хранятся наши данные?';
$localized['pages']['office-automation']['faq']['ru'][1]['a'] ??= 'На ваш выбор: на сервере внутри вашей организации или на выделенном сервере ServerNet в Иране с ежедневным резервным копированием. В любом случае данные принадлежат вам, с полным экспортом.';
$localized['pages']['office-automation']['faq']['ru'][2]['q'] ??= 'Интегрируется ли система с нашей бухгалтерской программой?';
$localized['pages']['office-automation']['faq']['ru'][2]['a'] ??= 'Мы оцениваем это на этапе первичного анализа; для распространённых иранских пакетов известны пути интеграции.';
$localized['pages']['app-development']['title']['ru'] ??= 'Разработка мобильных приложений в Урмии | Android и iOS — ServerNet';
$localized['pages']['app-development']['desc']['ru'] ??= 'Дизайн и разработка мобильных приложений в Урмии: магазины, сервисные и корпоративные приложения для Android и iOS с админ-панелью и локальной поддержкой.';
$localized['pages']['app-development']['h1']['ru'] ??= 'Разработка мобильных приложений в Урмии';
$localized['pages']['app-development']['lead']['ru'] ??= 'Хорошее приложение начинается с ясной идеи, а не с кода. Сначала мы честно проверяем, подходит ли приложение вашему бизнесу, — и если да, создаём его с командой, которая пятнадцать лет разрабатывает ПО в Урмии.';
$localized['pages']['app-development']['sections']['ru'][0]['h'] ??= 'Приложение или веб-приложение? Скажем честно';
$localized['pages']['app-development']['sections']['ru'][0]['p'][0] ??= 'Многие компании платят за нативное приложение, хотя быстрое устанавливаемое веб-приложение дало бы тот же результат за малую долю стоимости. Приложение оправдано, когда нужны push-уведомления, работа офлайн, аппаратные возможности устройства — или клиенты, возвращающиеся ежедневно и заслуживающие вашу иконку на главном экране.';
$localized['pages']['app-development']['sections']['ru'][1]['h'] ??= 'Что мы создаём';
$localized['pages']['app-development']['sections']['ru'][1]['list'][0] ??= 'Приложения-магазины — каталог, корзина, оплата, акции';
$localized['pages']['app-development']['sections']['ru'][1]['list'][1] ??= 'Сервисные приложения и приложения для записи с отслеживанием заказов';
$localized['pages']['app-development']['sections']['ru'][1]['list'][2] ??= 'Корпоративные приложения: мобильная часть ваших внутренних систем';
$localized['pages']['app-development']['sections']['ru'][1]['list'][3] ??= 'Приложения для выездных торговых команд';
$localized['pages']['app-development']['sections']['ru'][1]['p'][0] ??= 'Каждое приложение поставляется с веб-админ-панелью, а Android и iOS создаются из единой кодовой базы — вы не платите за два приложения.';
$localized['pages']['app-development']['sections']['ru'][2]['h'] ??= 'Бэкенд — это настоящий продукт';
$localized['pages']['app-development']['sections']['ru'][2]['p'][0] ??= 'Приложение без работающего бэкенда — просто оболочка. Ваш работает на инфраструктуре ServerNet с мониторингом и резервным копированием — и если база пользователей вырастет в десять раз, масштабирование — это один звонок, а не кризис. Мы также берём на себя публикацию в Myket, Café Bazaar, Google Play и App Store.';
$localized['pages']['app-development']['faq']['ru'][0]['q'] ??= 'Что нужно, чтобы начать?';
$localized['pages']['app-development']['faq']['ru'][0]['a'] ??= 'Достаточно чёткого описания вашего бизнеса и того, что пользователи должны делать в приложении. Всё остальное мы проходим шаг за шагом вместе.';
$localized['pages']['app-development']['faq']['ru'][1]['q'] ??= 'Вы разрабатываете и для iOS?';
$localized['pages']['app-development']['faq']['ru'][1]['a'] ??= 'Да — кросс-платформенная разработка создаёт Android и iOS из единой кодовой базы.';
$localized['pages']['app-development']['faq']['ru'][2]['q'] ??= 'Кто занимается обновлениями после запуска?';
$localized['pages']['app-development']['faq']['ru'][2]['a'] ??= 'Годовой договор поддержки покрывает исправление ошибок и совместимость с ОС; новые функции оцениваются отдельно.';
$localized['pages']['erp']['title']['ru'] ??= 'ERP в Урмии | Продажи, склад и финансы в одной системе — ServerNet';
$localized['pages']['erp']['desc']['ru'] ??= 'Внедрение ERP в Урмии для промышленности и торговли: объедините продажи, склад, производство и финансы. Анализ, внедрение и обучение на месте.';
$localized['pages']['erp']['h1']['ru'] ??= 'ERP в Урмии — когда таблицы перестают справляться';
$localized['pages']['erp']['lead']['ru'] ??= 'Признак того, что вам нужна ERP, прост: продажи в одном файле, склад в другом, бухгалтерия в третьем — и ни один из них не совпадает с остальными. ERP превращает эти острова в один континент, соразмерный реальному бизнесу в Западном Азербайджане.';
$localized['pages']['erp']['sections']['ru'][0]['h'] ??= 'ERP для средних компаний, а не только для гигантов';
$localized['pages']['erp']['sections']['ru'][0]['p'][0] ??= 'Завод на пятьдесят человек или торговая компания с тремя складами испытывают те же боли, что и корпорация, только в меньшем масштабе — и заслуживают решения соответствующего масштаба. Мы внедряем модульно: начинаем с самой проблемной области (обычно продажи и склад), затем добавляем модули, когда каждый из них приживётся. Вашей организации не придётся менять всё за одну ночь.';
$localized['pages']['erp']['sections']['ru'][1]['h'] ??= 'Модули';
$localized['pages']['erp']['sections']['ru'][1]['list'][0] ??= 'Продажи и клиенты — коммерческие предложения, счета, взыскание задолженности, полная история';
$localized['pages']['erp']['sections']['ru'][1]['list'][1] ??= 'Склад — актуальные остатки по нескольким складам, точки перезаказа, инвентаризация';
$localized['pages']['erp']['sections']['ru'][1]['list'][2] ??= 'Производство — спецификации, планирование, себестоимость';
$localized['pages']['erp']['sections']['ru'][1]['list'][3] ??= 'Финансы — интеграция с бухгалтерией и прибыль по каждому товару';
$localized['pages']['erp']['sections']['ru'][1]['list'][4] ??= 'Дашборды — продажи за сегодня, критичные остатки, просроченная дебиторская задолженность';
$localized['pages']['erp']['sections']['ru'][2]['h'] ??= 'Внедрение на месте, ваши данные под вашим контролем';
$localized['pages']['erp']['sections']['ru'][2]['p'][0] ??= 'Мы документируем ваши реальные процессы на вашем предприятии в Урмии, адаптируем систему под них и остаёмся рядом с вашими сотрудниками, пока она не приживётся. Данные ERP — себестоимость, маржа, списки клиентов — ваш самый чувствительный актив; они работают на выделенном сервере в Иране или на вашем собственном оборудовании.';
$localized['pages']['erp']['faq']['ru'][0]['q'] ??= 'Сколько времени занимает внедрение ERP?';
$localized['pages']['erp']['faq']['ru'][0]['a'] ??= 'Первый модуль (обычно продажи + склад) занимает 1–3 месяца; последующие модули идут гораздо быстрее.';
$localized['pages']['erp']['faq']['ru'][1]['q'] ??= 'Что будет с нашей текущей бухгалтерской программой?';
$localized['pages']['erp']['faq']['ru'][1]['a'] ??= 'Обычно она остаётся: ERP обменивается с ней данными, так что ваш бухгалтер сохраняет свои инструменты, а двойной ввод исчезает.';
$localized['pages']['erp']['faq']['ru'][2]['q'] ??= 'При каком размере имеет смысл ERP?';
$localized['pages']['erp']['faq']['ru'][2]['a'] ??= 'Практическое правило: больше одного склада или больше двух человек, вносящих продажи, и итоги месяца, которые никогда не сходятся.';
$localized['pages']['seo']['title']['ru'] ??= 'SEO в Урмии | Первая страница Google для местного рынка — ServerNet';
$localized['pages']['seo']['desc']['ru'] ??= 'SEO-услуги в Урмии: локальное SEO для бизнеса Западного Азербайджана, техническое SEO, контент и прозрачная ежемесячная отчётность — от команды, которая выводит в топ собственными методами.';
$localized['pages']['seo']['h1']['ru'] ??= 'SEO в Урмии';
$localized['pages']['seo']['lead']['ru'] ??= 'Когда клиент в Урмии ищет «цена X в Урмии», он находит либо вас, либо вашего конкурента. SEO — это инженерия такого момента, и мы применяем её теми же методами, которые выводят в топ наш собственный сайт.';
$localized['pages']['seo']['sections']['ru'][0]['h'] ??= 'Локальное SEO — другая игра';
$localized['pages']['seo']['sections']['ru'][0]['p'][0] ??= 'Конкурировать на национальном уровне за «веб-дизайн» — жестоко; конкурировать за «веб-дизайн в Урмии» — вполне реально, ведь большинство конкурентов никогда не делали под это нормальных страниц. Локальное SEO — это поиск таких возможностей и создание настоящей страницы для каждой услуги и каждого целевого города, а не сотни копий с подменённым названием города.';
$localized['pages']['seo']['sections']['ru'][1]['h'] ??= 'Наши четыре опоры';
$localized['pages']['seo']['sections']['ru'][1]['list'][0] ??= 'Техническое SEO — скорость, структурированные данные, чистые URL, здоровье сканирования';
$localized['pages']['seo']['sections']['ru'][1]['list'][1] ??= 'Контент, отвечающий на реальные вопросы клиентов';
$localized['pages']['seo']['sections']['ru'][1]['list'][2] ??= 'Локальный авторитет — достоверные профили и естественные ссылки';
$localized['pages']['seo']['sections']['ru'][1]['list'][3] ??= 'Измерение — ежемесячные отчёты по позициям/трафику/лидам и честная корректировка курса';
$localized['pages']['seo']['sections']['ru'][2]['h'] ??= 'Реалистичные ожидания';
$localized['pages']['seo']['sections']['ru'][2]['p'][0] ??= 'Тот, кто обещает первую страницу за месяц, гадает или блефует. SEO показывает первые сигналы на 2–3-й месяц, а стабильные результаты — к 4–6-му месяцу. Наш договор — помесячный, без длительной привязки.';
$localized['pages']['seo']['faq']['ru'][0]['q'] ??= 'Сколько стоит SEO в Урмии?';
$localized['pages']['seo']['faq']['ru'][0]['a'] ??= 'В зависимости от конкуренции и объёма — от нескольких миллионов IRT в месяц; после бесплатного аудита сайта вы получаете точную цифру и план на три месяца.';
$localized['pages']['seo']['faq']['ru'][1]['q'] ??= 'Вы гарантируете позиции?';
$localized['pages']['seo']['faq']['ru'][1]['a'] ??= 'Ни одно честное агентство не может — Google никому не подчиняется. Мы гарантируем прозрачную работу и реальную отчётность, а также показываем свои результаты.';
$localized['pages']['seo']['faq']['ru'][2]['q'] ??= 'Мой сайт сделан в другом месте. Вы можете заняться его SEO?';
$localized['pages']['seo']['faq']['ru'][2]['a'] ??= 'Да, после технического аудита. Если структура мешает SEO, мы сначала честно называем стоимость исправлений.';
$localized['pages']['corporate-website']['title']['ru'] ??= 'Корпоративный веб-дизайн в Урмии | Для серьёзных компаний — ServerNet';
$localized['pages']['corporate-website']['desc']['ru'] ??= 'Корпоративный веб-дизайн в Урмии для производителей, торговых и сервисных компаний: профессиональная структура, двуязычность для экспорта, подтверждённые данные и надёжный хостинг.';
$localized['pages']['corporate-website']['h1']['ru'] ??= 'Корпоративный сайт в Урмии';
$localized['pages']['corporate-website']['lead']['ru'] ??= 'Корпоративный сайт — это не место для творческих экспериментов, а место для формирования доверия. B2B-клиент, банк, зарубежный партнёр или тендерный специалист за тридцать секунд решает, воспринимать ли вас всерьёз. Хороший корпоративный сайт выигрывает эти тридцать секунд.';
$localized['pages']['corporate-website']['sections']['ru'][0]['h'] ??= 'Что делает корпоративный сайт «серьёзным»';
$localized['pages']['corporate-website']['sections']['ru'][0]['p'][0] ??= 'Понятная структура — кто вы, чем занимаетесь, как с вами связаться, в два клика. Формальная идентичность: регистрационные номера, лицензии, сертификаты, реальный адрес. И продуманный дизайн в ваших корпоративных цветах, а не шаблон, который виден на десяти других местных сайтах. Дополняем это безупречным отображением на мобильных, скоростью и разметкой organization для Google.';
$localized['pages']['corporate-website']['sections']['ru'][1]['h'] ??= 'Для экспортёров: двуязычные и трёхъязычные сайты';
$localized['pages']['corporate-website']['sections']['ru'][1]['p'][0] ??= 'Западный Азербайджан — приграничная провинция; её серьёзные компании торгуют с Турцией и Ираком. Ваш корпоративный сайт может говорить на персидском, турецком и английском с первого дня — с профессиональным деловым переводом — и размещаться на наших европейских серверах, чтобы быстро загружаться у зарубежных партнёров. Для зарубежного партнёра ваш сайт — первая визитная карточка компании.';
$localized['pages']['corporate-website']['sections']['ru'][2]['h'] ??= 'Контент мы тоже пишем';
$localized['pages']['corporate-website']['sections']['ru'][2]['p'][0] ??= 'Большинство проектов корпоративных сайтов застревают на разделе «О нас». Наша контент-команда один раз берёт у вас интервью и пишет официальные тексты — историю, производственные линии, сертификаты, ключевые проекты. Вам остаётся только утвердить.';
$localized['pages']['corporate-website']['faq']['ru'][0]['q'] ??= 'Сколько страниц и сколько это стоит?';
$localized['pages']['corporate-website']['faq']['ru'][0]['a'] ??= 'Обычно 8–20 страниц: главная, о компании, продукция/услуги, проекты, сертификаты, контакты. От примерно 25M IRT; многоязычные версии оцениваются отдельно.';
$localized['pages']['corporate-website']['faq']['ru'][1]['q'] ??= 'Можете сохранить наш текущий домен и позиции?';
$localized['pages']['corporate-website']['faq']['ru'][1]['a'] ??= 'Да — мы сохраняем ваш домен и настраиваем корректные редиректы, чтобы существующие позиции в Google перенеслись. Такая миграция — наша специализация.';
$localized['pages']['corporate-website']['faq']['ru'][2]['q'] ??= 'Вы также делаете логотипы и фотографию?';
$localized['pages']['corporate-website']['faq']['ru'][2]['a'] ??= 'Да — работа над логотипом и фирменным стилем с нашими дизайнерами, а промышленную фотосъёмку можно организовать в Урмии и окрестностях.';
$localized['pages']['ecommerce-website']['title']['ru'] ??= 'Интернет-магазин в Урмии | Настоящий онлайн-магазин — ServerNet';
$localized['pages']['ecommerce-website']['desc']['ru'] ??= 'Дизайн интернет-магазина в Урмии: платёжный шлюз, учёт товаров, доставка и знак доверия — на собственной инфраструктуре ServerNet, чтобы магазин выдержал вашу самую горячую кампанию.';
$localized['pages']['ecommerce-website']['h1']['ru'] ??= 'Дизайн интернет-магазина в Урмии';
$localized['pages']['ecommerce-website']['lead']['ru'] ??= 'Интернет-магазин — это не сайт, а торговое подразделение, которое должно работать каждый день: принимать заказы, принимать платежи, отслеживать остатки, отправлять товары. Мы строим его как бизнес-подразделение, а не как витрину.';
$localized['pages']['ecommerce-website']['sections']['ru'][0]['h'] ??= 'Всё, что нужно магазину, с первого дня';
$localized['pages']['ecommerce-website']['sections']['ru'][0]['list'][0] ??= 'Прямой банковский платёжный шлюз с ежедневным расчётом';
$localized['pages']['ecommerce-website']['sections']['ru'][0]['list'][1] ??= 'Автоматический учёт товаров с оповещениями о низком остатке и поддержкой нескольких складов';
$localized['pages']['ecommerce-website']['sections']['ru'][0]['list'][2] ??= 'Доставка: городские курьерские тарифы для Урмии, почта для остального Ирана';
$localized['pages']['ecommerce-website']['sections']['ru'][0]['list'][3] ??= 'Помощь с получением знака доверия (Enamad) до одобрения';
$localized['pages']['ecommerce-website']['sections']['ru'][0]['list'][4] ??= 'Промокоды, кампании и простая админ-панель';
$localized['pages']['ecommerce-website']['sections']['ru'][1]['h'] ??= 'Хостинг: где магазины умирают или продают';
$localized['pages']['ecommerce-website']['sections']['ru'][1]['p'][0] ??= 'Магазин на дешёвом общем хостинге не переживёт первую серьёзную кампанию: вы запускаете рекламу, приходит трафик, сайт еле грузится, и платящие клиенты бросают корзины. Наши магазины работают на инфраструктуре ServerNet и проходят нагрузочное тестирование перед запуском. Иранский хостинг сохраняет магазину скорость и доступность для местных клиентов даже во время международных сбоев.';
$localized['pages']['ecommerce-website']['sections']['ru'][2]['h'] ??= 'Органические продажи: клиенты, которые приходят сами';
$localized['pages']['ecommerce-website']['sections']['ru'][2]['p'][0] ??= 'Реклама перестаёт продавать в тот момент, когда вы перестаёте платить; SEO — это актив. Мы с самого начала строим страницы товаров и категорий под поиск — расширенная разметка товаров и чистая структура, которая остаётся чистой и при тысяче товаров.';
$localized['pages']['ecommerce-website']['faq']['ru'][0]['q'] ??= 'Сколько стоит интернет-магазин?';
$localized['pages']['ecommerce-website']['faq']['ru'][0]['a'] ??= 'От примерно 40 млн иранских риалов за стандартный магазин; специальные интеграции (бухгалтерия, склад, приложение) оцениваются прозрачно до заключения договора.';
$localized['pages']['ecommerce-website']['faq']['ru'][1]['q'] ??= 'Кто вносит товары?';
$localized['pages']['ecommerce-website']['faq']['ru'][1]['a'] ??= 'Первичное внесение согласовывается в любом варианте; вы получаете обучение, а для больших каталогов доступен массовый импорт из Excel.';
$localized['pages']['ecommerce-website']['faq']['ru'][2]['q'] ??= 'А как насчёт маркетплейсов?';
$localized['pages']['ecommerce-website']['faq']['ru'][2]['a'] ??= 'Маркетплейсы — дополнительный канал: они берут комиссию и владеют клиентом. Собственный магазин — это полная маржа и владение клиентом; умные продавцы работают и там, и там.';
$localized['pages']['portfolio']['title']['ru'] ??= 'Портфолио веб-дизайна в Урмии | Проекты ServerNet';
$localized['pages']['portfolio']['desc']['ru'] ??= 'Портфолио веб-дизайна ServerNet в Урмии и Западном Азербайджане: корпоративные, интернет-магазины и организационные проекты — пятнадцать лет реальной работы для реального местного бизнеса.';
$localized['pages']['portfolio']['h1']['ru'] ??= 'Наше портфолио веб-дизайна в Урмии';
$localized['pages']['portfolio']['lead']['ru'] ??= 'Прежде чем сравнивать цены, сравните портфолио — и не только скриншоты: откройте живые сайты, почувствуйте скорость и, если сможете, поговорите с владельцами. Наше портфолио — это реальные проекты для реального бизнеса в этой провинции.';
$localized['pages']['portfolio']['sections']['ru'][0]['h'] ??= 'Почему местное портфолио значит больше';
$localized['pages']['portfolio']['sections']['ru'][0]['p'][0] ??= 'Красивые скриншоты может вставить кто угодно. Подделать невозможно местного клиента: владелец магазина или директор завода находится в этом городе, и вы можете спросить его напрямую, как прошло сотрудничество. На личной встрече мы показываем живые проекты, близкие к вашей сфере, — с разрешения их владельцев, включая реальные цифры трафика.';
$localized['pages']['portfolio']['sections']['ru'][1]['h'] ??= 'Где мы реализовали проекты';
$localized['pages']['portfolio']['sections']['ru'][1]['list'][0] ??= 'Корпоративные сайты для производителей и торговых компаний по всей провинции';
$localized['pages']['portfolio']['sections']['ru'][1]['list'][1] ??= 'Интернет-магазины для розницы и дистрибуции';
$localized['pages']['portfolio']['sections']['ru'][1]['list'][2] ??= 'Организационные порталы с внутренними пользователями';
$localized['pages']['portfolio']['sections']['ru'][1]['list'][3] ??= 'Медицинские, образовательные, юридические и туристические услуги';
$localized['pages']['portfolio']['sections']['ru'][1]['list'][4] ??= 'Многоязычные проекты для экспортёров в Турцию и Ирак';
$localized['pages']['portfolio']['sections']['ru'][2]['h'] ??= 'Наш настоящий показатель успеха';
$localized['pages']['portfolio']['sections']['ru'][2]['p'][0] ??= 'Красивый сайт, который забрасывают через полгода, — это провал. Наша гордость — проекты, которые продолжают работать, и владельцы, которые остаются нашими клиентами спустя годы: удержание клиентов — самое честное портфолио, которое у нас есть.';
$localized['pages']['portfolio']['faq']['ru'][0]['q'] ??= 'Почему не всё портфолио публично?';
$localized['pages']['portfolio']['faq']['ru'][0]['a'] ??= 'Некоторые корпоративные клиенты предпочитают не показываться публично; мы это уважаем и делимся подходящими примерами на встречах с их разрешения.';
$localized['pages']['portfolio']['faq']['ru'][1]['q'] ??= 'Могу ли я поговорить с вашими прежними клиентами?';
$localized['pages']['portfolio']['faq']['ru'][1]['a'] ??= 'Да — для серьёзных проектов мы предоставляем рекомендации; несколько коротких звонков лучше страниц рекламы.';
$localized['pages']['portfolio']['faq']['ru'][2]['q'] ??= 'У вас нет примера в моей сфере. Это проблема?';
$localized['pages']['portfolio']['faq']['ru'][2]['a'] ??= 'Модели продаж и доверия переносятся между сферами; специфично только знание вашего бизнеса, и оно начинается на первой встрече.';
$localized['pages']['support']['title']['ru'] ??= 'Поддержка сайтов в Урмии | Безопасность, резервные копии, обновления — ServerNet';
$localized['pages']['support']['desc']['ru'] ??= 'Поддержка и обслуживание сайтов в Урмии: мониторинг, резервные копии, безопасность и исправления с реальным временем реакции — для сайтов, созданных ServerNet или кем угодно другим.';
$localized['pages']['support']['h1']['ru'] ??= 'Поддержка сайтов в Урмии';
$localized['pages']['support']['lead']['ru'] ??= 'Сайт похож на магазин: построить его нужно один раз, а держать открытым — ежедневная работа. Поддержка означает, что кто-то следит за тем, чтобы ваш сайт работал, был защищён и сохранён в резервных копиях, — и отвечает в этом городе, когда что-то ломается.';
$localized['pages']['support']['sections']['ru'][0]['h'] ??= 'Что входит в нашу поддержку';
$localized['pages']['support']['sections']['ru'][0]['list'][0] ??= 'Мониторинг доступности 24/7 для быстрого обнаружения сбоев';
$localized['pages']['support']['sections']['ru'][0]['list'][1] ??= 'Ежедневные резервные копии вне площадки';
$localized['pages']['support']['sections']['ru'][0]['list'][2] ??= 'Обновления безопасности ядра и плагинов, SSL, контроль вторжений';
$localized['pages']['support']['sections']['ru'][0]['list'][3] ??= 'Устранение сбоев с чёткими приоритетами — от ошибок оплаты до белых экранов';
$localized['pages']['support']['sections']['ru'][0]['list'][4] ??= 'Ежемесячная квота на изменения контента';
$localized['pages']['support']['sections']['ru'][0]['list'][5] ??= 'Ежемесячный отчёт: что произошло и что мы сделали';
$localized['pages']['support']['sections']['ru'][1]['h'] ??= 'Мы берём на поддержку сайты, созданные кем угодно';
$localized['pages']['support']['sections']['ru'][1]['p'][0] ??= 'Возможно, ваш разработчик перестал отвечать. Наша процедура принятия сайта на обслуживание отработана: собираем доступы, проводим технический и security-аудит, делаем полный бэкап, отчитываемся о состоянии — а затем вы решаете, нужна ли постоянная поддержка или разовое спасение. Миграция на хостинг ServerNet бесплатна и обычно становится первым заметным улучшением.';
$localized['pages']['support']['sections']['ru'][2]['h'] ??= 'Прозрачные цены, без привязки';
$localized['pages']['support']['sections']['ru'][2]['p'][0] ??= 'Три простых месячных тарифа в зависимости от критичности сайта и количества нужных изменений. Без навязанного долгосрочного контракта: в любой месяц, когда вы недовольны, вы уходите со всеми доступами и бэкапами. Клиент, который может уйти и не уходит, — это и есть наша стратегия удержания.';
$localized['pages']['support']['faq']['ru'][0]['q'] ??= 'Вы поддерживаете сайты на WordPress?';
$localized['pages']['support']['faq']['ru'][0]['a'] ??= 'Да — WordPress — самая распространённая система, которую мы берём на обслуживание: безопасные обновления, очистка от вредоносного кода и оптимизация скорости.';
$localized['pages']['support']['faq']['ru'][1]['q'] ??= 'Мой сайт взломали. Вы можете помочь?';
$localized['pages']['support']['faq']['ru'][1]['a'] ??= 'Да, очистка и восстановление — для нас рутинная работа: закрываем уязвимость, чистим код и рассказываем, как злоумышленник попал внутрь.';
$localized['pages']['support']['faq']['ru'][2]['q'] ??= 'Каков минимальный срок обязательств?';
$localized['pages']['support']['faq']['ru'][2]['a'] ??= 'Один месяц. Продление помесячное и необязательное.';
return $localized;
