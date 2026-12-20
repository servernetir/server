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

return [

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
            'title' => ['en' => 'Office Automation in Urmia | Paperless Workflows — ServerNet', 'tr' => 'Urmiye’de Ofis Otomasyonu | Kâğıtsız Süreçler — ServerNet'],
            'desc'  => ['en' => 'Office automation deployment in Urmia: correspondence workflow, e-forms and document archive, with on-site training by a local team.', 'tr' => 'Urmiye’de ofis otomasyonu kurulumu: yazışma akışı, e-formlar ve belge arşivi; yerinde eğitimle.'],
            'h1'    => ['en' => 'Office Automation in Urmia', 'tr' => 'Urmiye’de Ofis Otomasyonu'],
            'lead'  => ['en' => 'Every letter that moves through your organisation gets lost once, waits for a signature, and needs a copy filed. Office automation makes that cycle electronic — and we deploy it in Urmia, with hands-on staff training.', 'tr' => 'Kurumunuzda dolaşan her evrak bir kez kaybolur, bir imza bekler, bir kopyası dosyalanır. Ofis otomasyonu bu döngüyü elektronik hale getirir — biz de bunu Urmiye’de, birebir personel eğitimiyle kurarız.'],
            'sections' => [
                'en' => [
                    ['h' => 'What actually changes',
                     'p' => ['Incoming mail is scanned, numbered and routed to the right desk automatically; approvals happen with a click and leave a full audit trail. Internal forms — leave, procurement, expenses — flow through predefined paths. Management sees, on one dashboard, what is waiting where and for how long.']],
                    ['h' => 'Why local deployment matters',
                     'p' => ['Automation is an organisational change, not a software install. Staff who have used paper for twenty years need real training and someone nearby during the first weeks. Our team is in Urmia — setup, training and troubleshooting happen in person. For sensitive organisations, the system can run entirely on servers inside your own building.']],
                ],
                'tr' => [
                    ['h' => 'Gerçekte ne değişir',
                     'p' => ['Gelen evrak taranır, numaralanır ve doğru masaya otomatik yönlendirilir; onaylar tek tıkla verilir ve tam bir denetim izi bırakır. İzin, satın alma ve masraf formları tanımlı yollardan akar. Yönetim tek panelden neyin nerede ve ne kadar süredir beklediğini görür.']],
                    ['h' => 'Yerinde kurulum neden önemli',
                     'p' => ['Otomasyon bir yazılım kurulumu değil, kurumsal bir değişimdir. Yirmi yıl kâğıtla çalışmış personel gerçek eğitim ve ilk haftalarda yakında birini ister. Ekibimiz Urmiye’dedir — kurulum, eğitim ve sorun giderme yüz yüze yapılır. Hassas kurumlar için sistem tamamen kendi binanızdaki sunucularda çalışabilir.']],
                ],
            ],
            'faq' => [
                'en' => [
                    ['q' => 'How long does deployment take?', 'a' => 'For small and mid-size organisations, 2–6 weeks including configuration, archive migration and training.'],
                    ['q' => 'Where is our data stored?', 'a' => 'Your choice: on a server inside your organisation, or on a dedicated ServerNet server in Iran with daily backups. Either way the data is yours, with full export.'],
                    ['q' => 'Does it integrate with our accounting software?', 'a' => 'We assess that in the initial analysis; common Iranian packages have known integration paths.'],
                ],
                'tr' => [
                    ['q' => 'Kurulum ne kadar sürer?', 'a' => 'Küçük ve orta ölçekli kurumlarda yapılandırma, arşiv taşıma ve eğitim dahil 2–6 hafta.'],
                    ['q' => 'Verilerimiz nerede saklanır?', 'a' => 'Tercihinize göre: kurum içi bir sunucuda ya da İran’daki özel ServerNet sunucusunda, günlük yedekli. Veri her durumda sizindir ve tam dışa aktarım vardır.'],
                    ['q' => 'Muhasebe yazılımımızla entegre olur mu?', 'a' => 'İlk analizde değerlendiririz; yaygın paketler için bilinen entegrasyon yolları vardır.'],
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
