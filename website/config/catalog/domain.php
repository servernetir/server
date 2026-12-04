<?php

/*
|--------------------------------------------------------------------------
| کاتالوگ دامنه — ۶ صفحه (fa / en / tr)
|--------------------------------------------------------------------------
| billing=yearly یعنی سوییچ ماهانه/سالانه ندارد و قیمت‌ها سالانه‌اند.
|
| 🔴 قاعدهٔ ممیزیِ شهریور ۱۴۰۵: **این صفحه فقط چیزی را وعده می‌دهد که کد
| واقعاً دارد.** نسخهٔ قبلی «پنل DNS پیشرفته + DNSSEC»، «حریم خصوصی WHOIS»،
| «تمدید خودکار تا دامنه هرگز منقضی نشود» و «قیمت تمدید = قیمت ثبت» را وعده
| می‌داد — هیچ‌کدام وجود نداشت و هرکدام یک شکایتِ قابلِ پیش‌بینی بود (همان
| درسی که ورودیِ «نمایندگی» پایینِ همین فایل مستند کرده). چیزی به این فهرست
| اضافه نکن مگر کدش را نشان بدهی.
|
| لینک‌های cart.php (WHMCSِ بیرونیِ مرده) هم حذف شدند؛ خرید از جستجوی داخلی.
*/

$dns = ['fa' => 'مدیریت نام‌سرور از پنل', 'en' => 'Nameserver management', 'tr' => 'Panelden NS yönetimi',
    'ru' => 'Управление серверами имён', 'az' => 'Ad serverlərinin idarə edilməsi', 'fr' => 'Gestion des serveurs de noms', 'ar' => 'إدارة خوادم الأسماء'];
$lock = ['fa' => 'قفل انتقال + یادآوری تمدید', 'en' => 'Transfer lock + renewal reminders', 'tr' => 'Transfer kilidi + yenileme hatırlatması',
    'ru' => 'Блокировка переноса + напоминания о продлении', 'az' => 'Transfer kilidi + yeniləmə xatırlatmaları', 'fr' => 'Verrouillage du transfert + rappels de renouvellement', 'ar' => 'قفل النقل + تذكيرات التجديد'];

$mkTld = fn (string $name, int $irt, float $eur, array $specs, bool $pop = false) =>
    array_filter(['name' => $name, 'pid' => 0, 'irt' => $irt, 'eur' => $eur, 'specs' => $specs, 'popular' => $pop]);

$domainFeatures = [
    ['icon' => 'layout',
        'fa' => ['t' => 'مدیریت کامل از پنل', 'd' => 'نام‌سرورها، قفل انتقال، کد EPP و تمدید — همه از پنل سرورنت، بدون تیکت و بدون معطلی.'],
        'en' => ['t' => 'Full Panel Management', 'd' => 'Nameservers, transfer lock, EPP code and renewals — all from your ServerNet panel, no tickets needed.'],
        'tr' => ['t' => 'Panelden Tam Yönetim', 'd' => 'Ad sunucuları, transfer kilidi, EPP kodu ve yenileme — hepsi ServerNet panelinden.'],
        'ru' => ['t' => 'Полное управление из панели', 'd' => 'Серверы имён, блокировка переноса, код EPP и продление — всё в панели ServerNet, без заявок и ожидания.'],
        'az' => ['t' => 'Paneldən tam idarəetmə', 'd' => 'Ad serverləri, transfer kilidi, EPP kodu və yeniləmə — hamısı ServerNet panelində, sorğu və gözləmə olmadan.'],
        'fr' => ['t' => 'Gestion complète depuis le panel', 'd' => 'Serveurs de noms, verrouillage du transfert, code EPP et renouvellements — tout depuis votre panel ServerNet, sans ticket ni attente.'],
        'ar' => ['t' => 'إدارة كاملة من اللوحة', 'd' => 'خوادم الأسماء وقفل النقل ورمز EPP والتجديدات — كلها من لوحة ServerNet من دون تذاكر أو انتظار.']],
    ['icon' => 'lock',
        'fa' => ['t' => 'ثبت با شناسه شرکتی', 'd' => 'ثبت از طریق شناسه رسمی سرورنت نزد رجیسترار انجام می‌شود و مالکیت شما در پنل ثبت و پشتیبانی می‌شود.'],
        'en' => ['t' => 'Company-Handle Registration', 'd' => 'Registration goes through ServerNet\'s official registrar handle; your ownership is recorded and supported in your panel.'],
        'tr' => ['t' => 'Kurumsal Kimlikle Kayıt', 'd' => 'Kayıt, ServerNet\'in resmî kimliğiyle yapılır; sahipliğiniz panelde kayıtlıdır.'],
        'ru' => ['t' => 'Регистрация через корпоративный профиль', 'd' => 'Домен регистрируется через официальный профиль ServerNet у регистратора; ваше право владения фиксируется и обслуживается в панели.'],
        'az' => ['t' => 'Şirkət profili ilə qeydiyyat', 'd' => 'Qeydiyyat ServerNet-in registratordakı rəsmi profili ilə aparılır; sahibliyiniz paneldə qeydə alınır və dəstəklənir.'],
        'fr' => ['t' => 'Enregistrement via un profil société', 'd' => 'L’enregistrement passe par le profil officiel de ServerNet auprès du registrar ; votre propriété est consignée et prise en charge dans le panel.'],
        'ar' => ['t' => 'تسجيل عبر حساب الشركة', 'd' => 'يتم التسجيل عبر حساب ServerNet الرسمي لدى المسجّل، وتُوثّق ملكيتك وتُدعم من خلال اللوحة.']],
    ['icon' => 'shield',
        'fa' => ['t' => 'قفل امنیتی انتقال', 'd' => 'قفل انتقال از پنل در اختیار شماست و کد انتقال فقط پس از ورود به حساب و خاموش‌کردن قفل، یک‌بار نمایش داده می‌شود.'],
        'en' => ['t' => 'Transfer Security Lock', 'd' => 'You control the transfer lock from your panel; the EPP code is shown once, only after you sign in and disable the lock.'],
        'tr' => ['t' => 'Transfer Güvenlik Kilidi', 'd' => 'Transfer kilidi panelinizde; EPP kodu yalnızca giriş yapıp kilidi kapattıktan sonra bir kez gösterilir.'],
        'ru' => ['t' => 'Защитная блокировка переноса', 'd' => 'Вы управляете блокировкой в панели; код EPP показывается один раз, только после входа и отключения блокировки.'],
        'az' => ['t' => 'Təhlükəsiz transfer kilidi', 'd' => 'Transfer kilidini paneldən idarə edirsiniz; EPP kodu yalnız daxil olub kilidi söndürdükdən sonra bir dəfə göstərilir.'],
        'fr' => ['t' => 'Verrou de sécurité du transfert', 'd' => 'Vous contrôlez le verrou depuis le panel ; le code EPP ne s’affiche qu’une fois, après connexion et désactivation du verrou.'],
        'ar' => ['t' => 'قفل أمان النقل', 'd' => 'تتحكم في قفل النقل من اللوحة، ولا يظهر رمز EPP إلا مرة واحدة بعد تسجيل الدخول وتعطيل القفل.']],
];

$renewFaq = [
    'fa' => ['q' => 'هزینه تمدید سال‌های بعد چقدر است؟', 'a' => 'قیمت تمدید هر پسوند جداست و ممکن است از قیمت ثبت سال اول بیشتر باشد؛ عدد دقیق را همان لحظه در نتیجه جستجو و صفحه پرداخت می‌بینید. ۲۱ روز مانده به سررسید فاکتور تمدید صادر و با ایمیل و پیامک یادآوری می‌شود؛ از پنل هم هر زمان می‌توانید زودتر یا چندساله تمدید کنید.'],
    'en' => ['q' => 'What does renewal cost in later years?', 'a' => 'Each TLD has its own renewal price, which may be higher than the first-year price; you see the exact figure during search and at checkout. A renewal invoice is issued 21 days before expiry with email and SMS reminders, and you can renew early or for multiple years from your panel at any time.'],
    'tr' => ['q' => 'Sonraki yıllarda yenileme ne kadar?', 'a' => 'Her uzantının kendi yenileme fiyatı vardır ve ilk yıl fiyatından yüksek olabilir; kesin rakamı arama ve ödeme sayfasında görürsünüz. Süre dolmadan 21 gün önce fatura kesilir ve hatırlatma gönderilir; panelden istediğiniz zaman erken veya çok yıllık yenileyebilirsiniz.'],
    'ru' => ['q' => 'Сколько стоит продление в последующие годы?', 'a' => 'У каждой доменной зоны своя цена продления, и она может быть выше цены первого года; точная сумма отображается при поиске и оплате. За 21 день до истечения выставляется счёт и отправляются напоминания по email и SMS; в панели можно продлить домен заранее или сразу на несколько лет.'],
    'az' => ['q' => 'Sonrakı illərdə yeniləmə nə qədərdir?', 'a' => 'Hər domen zonasının ayrıca yeniləmə qiyməti var və bu qiymət ilk ilin qeydiyyatından yüksək ola bilər; dəqiq məbləği axtarışda və ödəniş səhifəsində görürsünüz. Bitmə tarixindən 21 gün əvvəl hesab hazırlanır, email və SMS xatırlatması göndərilir; paneldən istənilən vaxt erkən və ya çoxillik yeniləmə edə bilərsiniz.'],
    'fr' => ['q' => 'Combien coûte le renouvellement les années suivantes ?', 'a' => 'Chaque extension a son propre tarif de renouvellement, parfois supérieur au prix de la première année ; le montant exact apparaît dans la recherche et au paiement. Une facture est émise 21 jours avant l’expiration avec des rappels par email et SMS ; vous pouvez aussi renouveler plus tôt ou pour plusieurs années depuis le panel.'],
    'ar' => ['q' => 'كم تبلغ تكلفة التجديد في السنوات التالية؟', 'a' => 'لكل امتداد سعر تجديد مستقل وقد يكون أعلى من سعر التسجيل في السنة الأولى؛ يظهر المبلغ الدقيق عند البحث والدفع. تُصدر فاتورة التجديد قبل 21 يوماً من الانتهاء مع تذكير عبر البريد الإلكتروني وSMS، ويمكنك التجديد مبكراً أو لعدة سنوات من اللوحة.'],
];

$transferFaq = [
    'fa' => ['q' => 'انتقال دامنه از شرکت دیگر چطور است؟', 'a' => 'کد انتقال (EPP) را از شرکت فعلی بگیرید و پس از پرداخت، در صفحه دامنه وارد کنید؛ انتقال معمولاً ۵ تا ۷ روز طول می‌کشد و هزینه آن شامل یک سال تمدید است.'],
    'en' => ['q' => 'How do I transfer a domain from another registrar?', 'a' => 'Get the EPP code from your current registrar and enter it on the domain page after payment; transfers usually take 5–7 days and the fee includes one year of renewal.'],
    'tr' => ['q' => 'Başka kayıt şirketinden nasıl transfer ederim?', 'a' => 'Mevcut şirketten EPP kodunu alın ve ödemeden sonra alan adı sayfasında girin; transfer 5–7 gün sürer ve ücrete bir yıllık yenileme dahildir.'],
    'ru' => ['q' => 'Как перенести домен от другого регистратора?', 'a' => 'Получите код переноса EPP у текущего регистратора и после оплаты введите его на странице домена; перенос обычно занимает 5–7 дней, а в стоимость входит продление на один год.'],
    'az' => ['q' => 'Domeni başqa registratordan necə köçürüm?', 'a' => 'Cari registratordan EPP transfer kodunu alın və ödənişdən sonra domen səhifəsində daxil edin; köçürmə adətən 5–7 gün çəkir və qiymətə bir illik yeniləmə daxildir.'],
    'fr' => ['q' => 'Comment transférer un domaine depuis un autre registrar ?', 'a' => 'Demandez le code EPP à votre registrar actuel puis saisissez-le sur la page du domaine après paiement ; le transfert prend généralement 5 à 7 jours et son prix inclut un an de renouvellement.'],
    'ar' => ['q' => 'كيف أنقل نطاقاً من مسجّل آخر؟', 'a' => 'احصل على رمز النقل EPP من المسجّل الحالي وأدخله في صفحة النطاق بعد الدفع؛ يستغرق النقل عادةً من 5 إلى 7 أيام وتشمل الرسوم سنة تجديد واحدة.'],
];

return [

    'popular-tlds' => [
        'icon' => 'db', 'group' => 'register', 'billing' => 'yearly',
        'fa' => ['t' => 'دامنه عمومی',
            'seo_t' => 'خرید دامنه | ثبت دامنه com، net، org و ۱۰۰+ پسوند',
            'seo_d' => 'خرید و ثبت آنلاین دامنه .com، .net، .org و ده‌ها پسوند بین‌المللی با قیمت لحظه‌ای از رجیسترار، پرداخت ریالی و مدیریت کامل از پنل سرورنت.',
            'tag' => 'com. · net. · org. و ده‌ها پسوند',
            'hero_t' => 'نام کسب‌وکارتان را', 'hero_g' => 'همین امروز ثبت کنید.',
            'hero_d' => 'ثبت آنی ده‌ها پسوند بین‌المللی با قیمت لحظه‌ای و شفاف از رجیسترار و مدیریت کامل از پنل — دامنه‌ای که حق شماست، قبل از بقیه بردارید.'],
        'en' => ['t' => 'Popular TLDs',
            'seo_t' => 'Buy a Domain | .com, .net, .org and more TLDs',
            'seo_d' => 'Search and register .com, .net, .org and dozens of international domains online with live registrar pricing and full panel management.',
            'tag' => '.com · .net · .org & more',
            'hero_t' => 'Register your business name', 'hero_g' => 'today, before someone else.',
            'hero_d' => 'Instant registration of dozens of international TLDs with live, transparent pricing and full panel management.'],
        'tr' => ['t' => 'Popüler Uzantılar', 'tag' => '.com · .net · .org ve onlarca uzantı',
            'hero_t' => 'İşletme adınızı', 'hero_g' => 'bugün kaydedin.',
            'hero_d' => 'Canlı ve şeffaf fiyatlarla onlarca uluslararası uzantının anında kaydı, tam panel yönetimiyle.'],
        'ru' => ['t' => 'Популярные доменные зоны',
            'seo_t' => 'Купить домен | .com, .net, .org и другие зоны',
            'seo_d' => 'Поиск и онлайн-регистрация доменов .com, .net, .org и десятков международных зон с актуальными ценами регистратора и полным управлением из панели.',
            'tag' => '.com · .net · .org и другие зоны',
            'hero_t' => 'Зарегистрируйте название компании', 'hero_g' => 'сегодня, пока его не заняли.',
            'hero_d' => 'Мгновенная регистрация десятков международных доменных зон с актуальными прозрачными ценами и полным управлением из панели.'],
        'az' => ['t' => 'Populyar domen zonaları',
            'seo_t' => 'Domen alın | .com, .net, .org və digər zonalar',
            'seo_d' => '.com, .net, .org və onlarla beynəlxalq domeni registratorun aktual qiymətləri və paneldən tam idarəetmə ilə onlayn axtarın və qeydiyyatdan keçirin.',
            'tag' => '.com · .net · .org və digər zonalar',
            'hero_t' => 'Biznes adınızı', 'hero_g' => 'başqası almadan bu gün qeydiyyatdan keçirin.',
            'hero_d' => 'Onlarla beynəlxalq domen zonasının aktual və şəffaf qiymətlərlə ani qeydiyyatı və paneldən tam idarə edilməsi.'],
        'fr' => ['t' => 'Extensions populaires',
            'seo_t' => 'Acheter un domaine | .com, .net, .org et autres extensions',
            'seo_d' => 'Recherchez et enregistrez en ligne des domaines .com, .net, .org et des dizaines d’extensions internationales avec les tarifs actualisés du registrar et une gestion complète depuis le panel.',
            'tag' => '.com · .net · .org et autres extensions',
            'hero_t' => 'Enregistrez le nom de votre entreprise', 'hero_g' => 'dès aujourd’hui, avant qu’il ne soit pris.',
            'hero_d' => 'Enregistrement instantané de dizaines d’extensions internationales avec des prix actualisés et transparents et une gestion complète depuis le panel.'],
        'ar' => ['t' => 'امتدادات النطاق الشائعة',
            'seo_t' => 'شراء نطاق | .com و.net و.org وامتدادات أخرى',
            'seo_d' => 'ابحث وسجّل نطاقات .com و.net و.org وعشرات الامتدادات الدولية عبر الإنترنت بأسعار المسجّل المحدّثة وإدارة كاملة من اللوحة.',
            'tag' => '.com · .net · .org وامتدادات أخرى',
            'hero_t' => 'سجّل اسم نشاطك التجاري', 'hero_g' => 'اليوم قبل أن يسبِقك إليه غيرك.',
            'hero_d' => 'تسجيل فوري لعشرات الامتدادات الدولية بأسعار محدّثة وشفافة وإدارة كاملة من اللوحة.'],
        'chips' => ['Instant Registration', 'Live Pricing', 'NS Management', 'Transfer Lock', 'EPP Transfer'],
        'signature' => ['type' => 'domainsearch',
            'fa' => ['t' => 'همین حالا امتحان کنید', 'd' => 'استعلام زنده از رجیسترار — نام دلخواهتان آزاد است؟'],
            'en' => ['t' => 'Try it right now', 'd' => 'Live registrar lookup — is your name still available?'],
            'tr' => ['t' => 'Hemen deneyin', 'd' => 'Canlı sorgu — istediğiniz ad hâlâ boşta mı?'],
            'ru' => ['t' => 'Проверьте прямо сейчас', 'd' => 'Запрос к регистратору в реальном времени — свободно ли нужное имя?'],
            'az' => ['t' => 'Elə indi yoxlayın', 'd' => 'Registratordan canlı sorğu — istədiyiniz ad hələ boşdur?'],
            'fr' => ['t' => 'Essayez dès maintenant', 'd' => 'Recherche en direct auprès du registrar — le nom souhaité est-il encore disponible ?'],
            'ar' => ['t' => 'جرّبه الآن', 'd' => 'استعلام مباشر من المسجّل — هل ما زال الاسم الذي تريده متاحاً؟']],
        'plans' => [
            $mkTld('.com', 1290000, 12.90, [['fa' => 'محبوب‌ترین پسوند دنیا', 'en' => 'The world\'s favorite TLD', 'tr' => 'Dünyanın en popüler uzantısı', 'ru' => 'Самая популярная доменная зона в мире', 'az' => 'Dünyanın ən populyar domen zonası', 'fr' => 'L’extension la plus populaire au monde', 'ar' => 'امتداد النطاق الأكثر شعبية في العالم'], $dns, $lock], true),
            $mkTld('.net', 1590000, 14.90, [['fa' => 'انتخاب دوم حرفه‌ای‌ها', 'en' => 'The pros\' second choice', 'tr' => 'Profesyonellerin ikinci tercihi', 'ru' => 'Второй выбор профессионалов', 'az' => 'Peşəkarların ikinci seçimi', 'fr' => 'Le second choix des professionnels', 'ar' => 'الخيار الثاني للمحترفين'], $dns, $lock]),
            $mkTld('.org', 1490000, 13.90, [['fa' => 'اعتماد سازمان‌ها و NGOها', 'en' => 'Trusted by orgs & NGOs', 'tr' => 'Kurumların güvendiği uzantı', 'ru' => 'Выбор организаций и НКО', 'az' => 'Təşkilatların və QHT-lərin etibar etdiyi zona', 'fr' => 'La confiance des organisations et des ONG', 'ar' => 'موثوق لدى المؤسسات والمنظمات غير الحكومية'], $dns, $lock]),
            $mkTld('.shop', 490000, 4.90, [['fa' => 'مخصوص فروشگاه‌های آنلاین', 'en' => 'Made for online stores', 'tr' => 'Online mağazalar için', 'ru' => 'Создана для интернет-магазинов', 'az' => 'Onlayn mağazalar üçün', 'fr' => 'Conçue pour les boutiques en ligne', 'ar' => 'مصمم للمتاجر الإلكترونية'], $dns, $lock]),
        ],
        'features' => $domainFeatures,
        'faqs' => [$renewFaq, $transferFaq, 'activation'],
    ],

    'ir' => [
        'icon' => 'pin', 'group' => 'register', 'billing' => 'yearly',
        'fa' => ['t' => 'دامنه IR',
            'seo_t' => 'ثبت دامنه ir | خرید دامنه ملی .ir آنلاین و فوری',
            'seo_d' => 'ثبت دامنه .ir زیر نظر ایرنیک با پشتیبانی کامل فرایند شناسه (هندل)، پرداخت ریالی و مدیریت از پنل سرورنت.',
            'tag' => 'نماینده ثبت ایرنیک',
            'hero_t' => 'هویت ایرانی کسب‌وکار شما،', 'hero_g' => 'با دامنه ir.',
            'hero_d' => 'ثبت مستقیم و آنی دامنه‌های ir. زیر نظر ایرنیک — ارزان‌ترین راه حضور رسمی آنلاین در ایران، با پشتیبانی کامل فرایند شناسه ایرنیک.'],
        'en' => ['t' => '.ir Domains',
            'seo_t' => 'Register .ir Domain | Iran national TLD, instant',
            'seo_d' => 'Register a .ir domain under IRNIC with full handle support and full management from your ServerNet panel.',
            'tag' => 'IRNIC accredited',
            'hero_t' => 'Your Iranian identity', 'hero_g' => 'with a .ir domain.',
            'hero_d' => 'Direct, instant .ir registration under IRNIC — the most affordable official web presence in Iran, with full IRNIC-handle support.'],
        'tr' => ['t' => '.ir Alan Adları', 'tag' => 'IRNIC akredite',
            'hero_t' => '.ir alan adıyla', 'hero_g' => 'İran kimliğiniz.',
            'hero_d' => 'IRNIC altında doğrudan ve anında .ir kaydı — İran\'da resmi web varlığının en uygun yolu.'],
        'ru' => ['t' => 'Домены .ir',
            'seo_t' => 'Регистрация домена .ir | национальная зона Ирана',
            'seo_d' => 'Регистрация домена .ir под управлением IRNIC с полной поддержкой идентификатора и управлением из панели ServerNet.',
            'tag' => 'Аккредитация IRNIC',
            'hero_t' => 'Ваша иранская идентичность', 'hero_g' => 'с доменом .ir.',
            'hero_d' => 'Прямая и быстрая регистрация .ir через IRNIC — самый доступный официальный способ представить себя в интернете в Иране с полной поддержкой профиля IRNIC.'],
        'az' => ['t' => '.ir domenləri',
            'seo_t' => '.ir domeninin qeydiyyatı | İranın milli domen zonası',
            'seo_d' => 'IRNIC nəzarəti altında .ir domenini tam profil dəstəyi və ServerNet panelindən idarəetmə ilə qeydiyyatdan keçirin.',
            'tag' => 'IRNIC akkreditasiyalı',
            'hero_t' => 'İran kimliyiniz', 'hero_g' => '.ir domeni ilə.',
            'hero_d' => 'IRNIC üzərindən birbaşa və sürətli .ir qeydiyyatı — tam IRNIC profil dəstəyi ilə İranda rəsmi internet mövcudluğunun ən sərfəli yolu.'],
        'fr' => ['t' => 'Domaines .ir',
            'seo_t' => 'Enregistrer un domaine .ir | extension nationale iranienne',
            'seo_d' => 'Enregistrez un domaine .ir sous l’autorité d’IRNIC avec une assistance complète pour l’identifiant et une gestion depuis le panel ServerNet.',
            'tag' => 'Accrédité IRNIC',
            'hero_t' => 'Votre identité iranienne', 'hero_g' => 'avec un domaine .ir.',
            'hero_d' => 'Enregistrement direct et rapide d’un domaine .ir auprès d’IRNIC — la présence web officielle la plus abordable en Iran, avec une assistance complète pour l’identifiant IRNIC.'],
        'ar' => ['t' => 'نطاقات .ir',
            'seo_t' => 'تسجيل نطاق .ir | الامتداد الوطني الإيراني',
            'seo_d' => 'سجّل نطاق .ir تحت إشراف IRNIC مع دعم كامل للمعرّف وإدارة من لوحة ServerNet.',
            'tag' => 'معتمد لدى IRNIC',
            'hero_t' => 'هويتك الإيرانية', 'hero_g' => 'مع نطاق .ir.',
            'hero_d' => 'تسجيل مباشر وسريع لنطاق .ir عبر IRNIC — أوفر حضور رسمي على الإنترنت في إيران مع دعم كامل لمعرّف IRNIC.'],
        'chips' => ['IRNIC Handle Support', 'NS Management', '1–5 Year Terms', 'Local Support'],
        'signature' => ['type' => 'domainsearch',
            'fa' => ['t' => 'دامنه ir دلخواهتان آزاد است؟', 'd' => 'استعلام زنده — همین الان چک کنید'],
            'en' => ['t' => 'Is your .ir available?', 'd' => 'Live lookup — check right now'],
            'tr' => ['t' => '.ir adresiniz boşta mı?', 'd' => 'Canlı sorgu — hemen kontrol edin'],
            'ru' => ['t' => 'Свободен ли ваш домен .ir?', 'd' => 'Проверка в реальном времени — узнайте сейчас'],
            'az' => ['t' => 'İstədiyiniz .ir boşdur?', 'd' => 'Canlı sorğu — elə indi yoxlayın'],
            'fr' => ['t' => 'Votre domaine .ir est-il disponible ?', 'd' => 'Recherche en direct — vérifiez maintenant'],
            'ar' => ['t' => 'هل نطاق .ir الذي تريده متاح؟', 'd' => 'استعلام مباشر — تحقّق الآن']],
        'plans' => [
            $mkTld('.ir', 165000, 3.90, [['fa' => 'ثبت یک‌ساله', 'en' => '1-year registration', 'tr' => '1 yıllık kayıt', 'ru' => 'Регистрация на 1 год', 'az' => '1 illik qeydiyyat', 'fr' => 'Enregistrement pour 1 an', 'ar' => 'تسجيل لمدة سنة'], $dns, $lock], true),
            $mkTld('.ir ×5', 490000, 11.90, [['fa' => 'ثبت پنج‌ساله — صرفه ۴۰٪', 'en' => '5-year term — save 40%', 'tr' => '5 yıllık — %40 tasarruf', 'ru' => 'Регистрация на 5 лет — экономия 40%', 'az' => '5 illik müddət — 40% qənaət', 'fr' => 'Durée de 5 ans — 40 % d’économie', 'ar' => 'مدة 5 سنوات — وفّر 40%'], $dns, $lock]),
            $mkTld('.co.ir', 120000, 2.90, [['fa' => 'مخصوص شرکت‌های ثبت‌شده', 'en' => 'For registered companies', 'tr' => 'Tescilli şirketler için', 'ru' => 'Для зарегистрированных компаний', 'az' => 'Qeydiyyatdan keçmiş şirkətlər üçün', 'fr' => 'Pour les sociétés enregistrées', 'ar' => 'للشركات المسجّلة'], $dns, $lock]),
        ],
        'features' => $domainFeatures,
        'faqs' => [
            ['fa' => ['q' => 'شناسه ایرنیک ندارم؛ مشکلی است؟', 'a' => 'خیر — هنگام سفارش، ساخت شناسه ایرنیک را مرحله‌به‌مرحله راهنمایی می‌کنیم و در صورت تمایل تیم ما کل فرایند را برایتان انجام می‌دهد.'],
             'en' => ['q' => 'I don\'t have an IRNIC handle — is that a problem?', 'a' => 'No — during checkout we guide you through creating one step by step, or our team can handle the whole process for you.'],
             'tr' => ['q' => 'IRNIC kimliğim yok — sorun olur mu?', 'a' => 'Hayır — sipariş sırasında adım adım yönlendiririz veya ekibimiz tüm süreci sizin için halleder.'],
             'ru' => ['q' => 'У меня нет профиля IRNIC — это проблема?', 'a' => 'Нет. При оформлении мы пошагово поможем его создать, а при желании наша команда выполнит весь процесс за вас.'],
             'az' => ['q' => 'IRNIC profilim yoxdur — bu problemdir?', 'a' => 'Xeyr. Sifariş zamanı onu yaratmaq üçün sizi addım-addım yönləndiririk, istəsəniz komandamız bütün prosesi sizin üçün yerinə yetirir.'],
             'fr' => ['q' => 'Je n’ai pas d’identifiant IRNIC : est-ce un problème ?', 'a' => 'Non. Lors de la commande, nous vous guidons pas à pas pour le créer, ou notre équipe peut prendre en charge toute la procédure.'],
             'ar' => ['q' => 'ليس لدي معرّف IRNIC، هل هذه مشكلة؟', 'a' => 'لا. نرشدك خطوة بخطوة لإنشائه أثناء الطلب، ويمكن لفريقنا إتمام العملية كاملةً نيابةً عنك إذا رغبت.']],
            $renewFaq, $transferFaq,
        ],
    ],

    'persian' => [
        'icon' => 'globe', 'group' => 'register', 'billing' => 'yearly',
        'fa' => ['t' => 'دامنه فارسی',
            'seo_t' => 'ثبت دامنه فارسی (IDN) | آدرس سایت به خط فارسی',
            'seo_d' => 'ثبت دامنه فارسی (IDN) به خط فارسی مانند «فروشگاه‌من.ایران» برای برندهایی که مشتری فارسی‌زبان دارند؛ جستجوی آنلاین، پرداخت ریالی و مدیریت از پنل.',
            'tag' => 'IDN · دامنه به خط فارسی',
            'hero_t' => 'آدرس سایت شما،', 'hero_g' => 'به زبان مادری.',
            'hero_d' => 'دامنه‌هایی که به خط فارسی نوشته می‌شوند — مثل «فروشگاه‌من.ایران». برای برندهایی که می‌خواهند مشتری فارسی‌زبان آدرس را همان‌طور که می‌خواند، تایپ کند.'],
        'en' => ['t' => 'Persian IDN Domains',
            'seo_t' => 'Register Persian IDN Domain | addresses in Persian script',
            'seo_d' => 'Register Persian-script (IDN) domains such as «فروشگاه‌من.ایران» for brands whose customers read and type Persian; online search and full panel management.',
            'tag' => 'IDN · Domains in Persian script',
            'hero_t' => 'Your web address,', 'hero_g' => 'in your mother tongue.',
            'hero_d' => 'Domains written in Persian script — like «فروشگاه‌من.ایران». For brands whose customers should type the address exactly as they read it.'],
        'tr' => ['t' => 'Farsça (IDN) Alan Adları', 'tag' => 'IDN · Fars alfabesiyle',
            'hero_t' => 'Web adresiniz,', 'hero_g' => 'ana dilinizde.',
            'hero_d' => 'Fars alfabesiyle yazılan alan adları — müşterinin okuduğu gibi yazacağı adresler.'],
        'ru' => ['t' => 'Домены на персидском (IDN)',
            'seo_t' => 'Регистрация персидского IDN-домена | адрес на персидском',
            'seo_d' => 'Зарегистрируйте домен на персидском письме (IDN), например «فروشگاه‌من.ایران», для бренда, клиенты которого читают и вводят адрес на персидском; онлайн-поиск и полное управление из панели.',
            'tag' => 'IDN · Домены на персидском письме',
            'hero_t' => 'Ваш веб-адрес', 'hero_g' => 'на родном языке.',
            'hero_d' => 'Домены на персидском письме, например «فروشگاه‌من.ایران», — чтобы клиенты вводили адрес точно так же, как читают его.'],
        'az' => ['t' => 'Farsca IDN domenləri',
            'seo_t' => 'Farsca IDN domeninin qeydiyyatı | fars əlifbası ilə ünvan',
            'seo_d' => 'Müştəriləri farsca oxuyan və yazan brendlər üçün «فروشگاه‌من.ایران» kimi fars əlifbalı IDN domenini onlayn axtarış və paneldən tam idarəetmə ilə qeydiyyatdan keçirin.',
            'tag' => 'IDN · Fars əlifbası ilə domenlər',
            'hero_t' => 'Veb ünvanınız', 'hero_g' => 'ana dilinizdə.',
            'hero_d' => '«فروشگاه‌من.ایران» kimi fars əlifbası ilə yazılan domenlər — müştərilər ünvanı oxuduqları kimi daxil etsinlər.'],
        'fr' => ['t' => 'Domaines persans (IDN)',
            'seo_t' => 'Enregistrer un domaine IDN persan | adresse en écriture persane',
            'seo_d' => 'Enregistrez un domaine IDN en écriture persane comme «فروشگاه‌من.ایران» pour les marques dont les clients lisent et saisissent le persan, avec recherche en ligne et gestion complète depuis le panel.',
            'tag' => 'IDN · Domaines en écriture persane',
            'hero_t' => 'Votre adresse web', 'hero_g' => 'dans votre langue maternelle.',
            'hero_d' => 'Des domaines écrits en persan, comme «فروشگاه‌من.ایران», pour que vos clients saisissent l’adresse exactement comme ils la lisent.'],
        'ar' => ['t' => 'نطاقات فارسية (IDN)',
            'seo_t' => 'تسجيل نطاق IDN فارسي | عنوان بالكتابة الفارسية',
            'seo_d' => 'سجّل نطاق IDN بالكتابة الفارسية مثل «فروشگاه‌من.ایران» للعلامات التي يقرأ عملاؤها الفارسية ويكتبونها، مع بحث عبر الإنترنت وإدارة كاملة من اللوحة.',
            'tag' => 'IDN · نطاقات بالكتابة الفارسية',
            'hero_t' => 'عنوان موقعك', 'hero_g' => 'بلغتك الأم.',
            'hero_d' => 'نطاقات مكتوبة بالفارسية مثل «فروشگاه‌من.ایران»، ليكتب عملاؤك العنوان كما يقرؤونه تماماً.'],
        'chips' => ['Persian Script', '.ایران TLD', 'Punycode Auto', 'NS Management'],
        'signature' => ['type' => 'domainsearch',
            'fa' => ['t' => 'نام فارسی دلخواهتان آزاد است؟', 'd' => 'فارسی تایپ کنید — استعلام زنده'],
            'en' => ['t' => 'Is your Persian name available?', 'd' => 'Type in Persian — live lookup'],
            'tr' => ['t' => 'Farsça adınız boşta mı?', 'd' => 'Farsça yazın — canlı sorgu'],
            'ru' => ['t' => 'Свободно ли выбранное имя на персидском?', 'd' => 'Введите его по-персидски — проверка в реальном времени'],
            'az' => ['t' => 'Seçdiyiniz farsca ad boşdur?', 'd' => 'Farsca yazın — canlı sorğu'],
            'fr' => ['t' => 'Le nom persan souhaité est-il disponible ?', 'd' => 'Saisissez-le en persan — recherche en direct'],
            'ar' => ['t' => 'هل الاسم الفارسي الذي تريده متاح؟', 'd' => 'اكتبه بالفارسية — استعلام مباشر']],
        'plans' => [
            $mkTld('.ایران', 190000, 4.50, [['fa' => 'پسوند ملی به خط فارسی', 'en' => 'National TLD in Persian script', 'tr' => 'Fars alfabesiyle ulusal uzantı', 'ru' => 'Национальная зона на персидском письме', 'az' => 'Fars əlifbası ilə milli domen zonası', 'fr' => 'Extension nationale en écriture persane', 'ar' => 'امتداد وطني بالكتابة الفارسية'], $dns, $lock], true),
            /* ⚠️ `tld` صریح لازم است: نامِ بازاریابی «IDN .com» است و استخراجِ
               خودکار از آن «idn» می‌ساخت — پسوندی که وجود ندارد و رجیسترار
               برایش `code 199` می‌داد. هر پلنی که نامش با پسوندش نمی‌خوانَد،
               باید همین کلید را داشته باشد. */
            array_merge($mkTld('IDN .com', 1290000, 12.90, [['fa' => 'دامنه فارسی با پسوند com.', 'en' => 'Persian name on .com', 'tr' => '.com üzerinde Farsça ad', 'ru' => 'Персидское имя в зоне .com', 'az' => '.com zonasında farsca ad', 'fr' => 'Nom persan en .com', 'ar' => 'اسم فارسي على .com'], $dns, $lock]), ['tld' => 'com']),
        ],
        'features' => $domainFeatures,
        'faqs' => [
            ['fa' => ['q' => 'دامنه فارسی در مرورگرها درست کار می‌کند؟', 'a' => 'بله — همه مرورگرهای مدرن IDN را پشتیبانی می‌کنند و آدرس فارسی را نمایش می‌دهند. در پس‌زمینه دامنه به Punycode تبدیل می‌شود و ما این تبدیل را خودکار انجام می‌دهیم.'],
             'en' => ['q' => 'Do Persian domains work properly in browsers?', 'a' => 'Yes — all modern browsers support IDN and display the Persian address. Behind the scenes it converts to Punycode, which we handle automatically.'],
             'tr' => ['q' => 'Farsça alan adları tarayıcılarda düzgün çalışır mı?', 'a' => 'Evet — tüm modern tarayıcılar IDN destekler. Arka planda Punycode\'a dönüşür; bunu otomatik hallederiz.'],
             'ru' => ['q' => 'Корректно ли персидские домены работают в браузерах?', 'a' => 'Да. Все современные браузеры поддерживают IDN и показывают адрес на персидском. Внутри он преобразуется в Punycode, и это преобразование выполняется автоматически.'],
             'az' => ['q' => 'Farsca domenlər brauzerlərdə düzgün işləyir?', 'a' => 'Bəli. Bütün müasir brauzerlər IDN-i dəstəkləyir və farsca ünvanı göstərir. Arxa planda domen Punycode-a çevrilir və bu çevrilməni avtomatik edirik.'],
             'fr' => ['q' => 'Les domaines persans fonctionnent-ils correctement dans les navigateurs ?', 'a' => 'Oui. Tous les navigateurs modernes prennent en charge les IDN et affichent l’adresse persane. En arrière-plan, le domaine est converti en Punycode, opération que nous effectuons automatiquement.'],
             'ar' => ['q' => 'هل تعمل النطاقات الفارسية بشكل صحيح في المتصفحات؟', 'a' => 'نعم. تدعم جميع المتصفحات الحديثة IDN وتعرض العنوان الفارسي. يُحوّل النطاق في الخلفية إلى Punycode، ونتولى هذا التحويل تلقائياً.']],
            $renewFaq, 'activation',
        ],
    ],

    'premium' => [
        'icon' => 'sparkles', 'group' => 'register', 'billing' => 'yearly',
        'fa' => ['t' => 'دامنه‌های خاص', 'tag' => 'ai. · io. · dev. · پرمیوم',
            'hero_t' => 'پسوندهایی که', 'hero_g' => 'برند شما را متمایز می‌کنند.',
            'hero_d' => 'از ai. برای استارتاپ هوش مصنوعی تا dev. برای تیم توسعه — پسوندهای مدرن و دامنه‌های پرمیوم که کوتاه‌ترند، ماندگارترند و اعتبار می‌آورند.'],
        'en' => ['t' => 'Premium TLDs', 'tag' => '.ai · .io · .dev · premium',
            'hero_t' => 'Extensions that make', 'hero_g' => 'your brand unmistakable.',
            'hero_d' => 'From .ai for your AI startup to .dev for your team — modern TLDs and premium names that are shorter, more memorable and instantly credible.'],
        'tr' => ['t' => 'Premium Uzantılar', 'tag' => '.ai · .io · .dev · premium',
            'hero_t' => 'Markanızı benzersiz kılan', 'hero_g' => 'uzantılar.',
            'hero_d' => 'AI girişiminiz için .ai\'den ekibiniz için .dev\'e — daha kısa, daha akılda kalıcı modern uzantılar.'],
        'ru' => ['t' => 'Премиальные доменные зоны', 'tag' => '.ai · .io · .dev · премиум',
            'hero_t' => 'Доменные зоны, которые делают', 'hero_g' => 'ваш бренд узнаваемым.',
            'hero_d' => 'От .ai для AI-стартапа до .dev для команды разработки — современные зоны и премиальные имена, которые короче, легче запоминаются и сразу вызывают доверие.'],
        'az' => ['t' => 'Premium domen zonaları', 'tag' => '.ai · .io · .dev · premium',
            'hero_t' => 'Brendinizi fərqləndirən', 'hero_g' => 'domen zonaları.',
            'hero_d' => 'AI startapınız üçün .ai-dan komandanız üçün .dev-ə qədər — daha qısa, yaddaqalan və etibarlı görünən müasir zonalar və premium adlar.'],
        'fr' => ['t' => 'Extensions premium', 'tag' => '.ai · .io · .dev · premium',
            'hero_t' => 'Des extensions qui rendent', 'hero_g' => 'votre marque unique.',
            'hero_d' => 'Du .ai pour votre start-up d’IA au .dev pour votre équipe — des extensions modernes et des noms premium, plus courts, plus mémorables et immédiatement crédibles.'],
        'ar' => ['t' => 'امتدادات مميزة', 'tag' => '.ai · .io · .dev · مميز',
            'hero_t' => 'امتدادات تجعل', 'hero_g' => 'علامتك لا تُنسى.',
            'hero_d' => 'من .ai لشركتك الناشئة في الذكاء الاصطناعي إلى .dev لفريقك — امتدادات حديثة وأسماء مميزة أقصر وأسهل تذكراً وأكثر مصداقية.'],
        'chips' => ['.ai / .io / .dev', 'Premium Names', 'Live Pricing', 'NS Management'],
        'signature' => ['type' => 'domainsearch',
            'fa' => ['t' => 'برند خاصتان را چک کنید', 'd' => 'استعلام زنده پسوندهای خاص و پرمیوم'],
            'en' => ['t' => 'Check your special brand', 'd' => 'Live lookup for premium TLDs'],
            'tr' => ['t' => 'Özel markanızı kontrol edin', 'd' => 'Premium uzantılar için canlı sorgu'],
            'ru' => ['t' => 'Проверьте свой особенный бренд', 'd' => 'Поиск премиальных доменных зон в реальном времени'],
            'az' => ['t' => 'Xüsusi brendinizi yoxlayın', 'd' => 'Premium domen zonaları üçün canlı sorğu'],
            'fr' => ['t' => 'Vérifiez votre marque distinctive', 'd' => 'Recherche en direct des extensions premium'],
            'ar' => ['t' => 'تحقّق من علامتك المميزة', 'd' => 'استعلام مباشر عن الامتدادات المميزة']],
        'plans' => [
            $mkTld('.ai', 9800000, 95.00, [['fa' => 'هویت استارتاپ‌های AI', 'en' => 'The identity of AI startups', 'tr' => 'AI girişimlerinin kimliği', 'ru' => 'Идентичность AI-стартапов', 'az' => 'AI startaplarının kimliyi', 'fr' => 'L’identité des start-up d’IA', 'ar' => 'هوية الشركات الناشئة في AI'], $dns, $lock], true),
            $mkTld('.io', 4900000, 49.00, [['fa' => 'محبوب دنیای تک و SaaS', 'en' => 'Loved by tech & SaaS', 'tr' => 'Teknoloji ve SaaS dünyasının gözdesi', 'ru' => 'Любима в мире технологий и SaaS', 'az' => 'Texnologiya və SaaS dünyasının sevimlisi', 'fr' => 'Appréciée dans la tech et le SaaS', 'ar' => 'محبوب في عالم التقنية وSaaS'], $dns, $lock]),
            $mkTld('.dev', 1690000, 16.90, [['fa' => 'برای تیم‌ها و ابزارهای توسعه', 'en' => 'For dev teams & tools', 'tr' => 'Geliştirici ekipleri için', 'ru' => 'Для команд и инструментов разработки', 'az' => 'İnkişaf komandaları və alətləri üçün', 'fr' => 'Pour les équipes et outils de développement', 'ar' => 'لفرق وأدوات التطوير'], $dns, $lock]),
            $mkTld('.cloud', 990000, 9.90, [['fa' => 'سرویس‌های ابری و آنلاین', 'en' => 'Cloud & online services', 'tr' => 'Bulut ve online hizmetler', 'ru' => 'Облачные и онлайн-сервисы', 'az' => 'Bulud və onlayn xidmətlər', 'fr' => 'Services cloud et en ligne', 'ar' => 'الخدمات السحابية والمتصلة'], $dns, $lock]),
        ],
        'features' => $domainFeatures,
        'faqs' => [$renewFaq, $transferFaq,
            ['fa' => ['q' => 'دامنه پرمیوم چیست و چرا گران‌تر است؟', 'a' => 'بعضی نام‌های کوتاه یا پرتقاضا توسط رجیستری «پرمیوم» قیمت‌گذاری شده‌اند. قیمت دقیق را هنگام استعلام زنده می‌بینید — بدون هزینه پنهان.'],
             'en' => ['q' => 'What is a premium domain and why does it cost more?', 'a' => 'Registries price certain short or high-demand names as “premium”. You see the exact price during live lookup — no hidden fees.'],
             'tr' => ['q' => 'Premium alan adı nedir, neden daha pahalı?', 'a' => 'Bazı kısa veya talep gören adlar kayıt kuruluşunca "premium" fiyatlanır. Kesin fiyatı canlı sorguda görürsünüz.'],
             'ru' => ['q' => 'Что такое премиальный домен и почему он дороже?', 'a' => 'Реестры относят некоторые короткие или востребованные имена к премиальным. Точная цена отображается при проверке в реальном времени — без скрытых платежей.'],
             'az' => ['q' => 'Premium domen nədir və niyə daha bahadır?', 'a' => 'Registrlər bəzi qısa və ya çox tələb olunan adları premium kimi qiymətləndirir. Dəqiq qiyməti canlı sorğu zamanı görürsünüz — gizli ödəniş yoxdur.'],
             'fr' => ['q' => 'Qu’est-ce qu’un domaine premium et pourquoi coûte-t-il plus cher ?', 'a' => 'Les registres classent certains noms courts ou très demandés comme « premium ». Le prix exact apparaît lors de la recherche en direct, sans frais cachés.'],
             'ar' => ['q' => 'ما النطاق المميز ولماذا سعره أعلى؟', 'a' => 'تسعّر السجلات بعض الأسماء القصيرة أو عالية الطلب باعتبارها مميزة. يظهر السعر الدقيق في الاستعلام المباشر من دون رسوم مخفية.']],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | نمایندگی دامنه — صفحهٔ فروشِ برنامه‌ای که واقعاً ساخته شده
    |--------------------------------------------------------------------------
    |
    | 🔴 این ورودی شهریور ۱۴۰۵ **بازنویسی شد** چون نسخهٔ قبلی‌اش چیزهایی وعده
    | می‌داد که وجود ندارند، و هر کدام یک شکایتِ قابلِ پیش‌بینی می‌ساخت:
    |
    |   • «مدیریت DNS با REST API»    → API رکوردِ DNS ندارد و عمداً هم ندارد
    |   • «ماژول WordPress»           → فقط ماژولِ WHMCS ساخته شده
    |   • «WHOIS با برند شما»         → مالکِ ثبت‌شده حسابِ نمایندگی است، نه
    |                                    برندِ او روی WHOISِ مشتریِ نهایی
    |   • «قیمت رجیستری»              → قیمتِ خرده‌فروشی منهای تخفیفِ سطح است
    |   • «تخفیف تا ۱۲٪»              → پله‌های واقعی ۵ / ۱۰ / ۱۵ درصدند
    |   • دکمه‌های خرید → `cart.php`  → WHMCSِ بیرونی؛ این محصول آن‌جا نیست
    |
    | صفحهٔ فروشی که چیزی را وعده دهد که محصول ندارد، سخت‌ترین نوع بدهی است:
    | هزینه‌اش را پشتیبانی و بازگشتِ وجه می‌دهد، ماه‌ها بعد، و کسی ردش را به
    | این فایل نمی‌زند.
    |
    | ⚠️ نردبانِ سطح‌ها این‌جا **تکرار نشده**. `partials/sig-tiers` مستقیماً از
    | `config/domain_reseller.levels` می‌خوانَد، پس صفحهٔ بازاریابی هرگز نمی‌تواند
    | با چیزی که کد واقعاً حساب می‌کند واگرا شود.
    */
    'reseller' => [
        'icon' => 'user', 'group' => 'services', 'billing' => 'yearly',
        'unit' => ['fa' => '/ شارژ اعتبار', 'en' => '/ credit top-up', 'tr' => '/ kredi yükleme'],
        'fa' => ['t' => 'نمایندگی دامنه', 'tag' => 'API + افزونهٔ WHMCS · تخفیف پلکانی',
            'seo_t' => 'نمایندگی دامنه — فروش دامنه با API و افزونهٔ WHMCS',
            'hero_t' => 'دامنه بفروشید،', 'hero_g' => 'از پنل خودتان.',
            'hero_d' => 'پنل نمایندگی دامنه با API کامل ثبت و تمدید، افزونهٔ آمادهٔ WHMCS و تخفیف پلکانی بر اساس فروش. دامنه را از سامانهٔ خودتان و با برند خودتان بفروشید — تحویل خودکار، بدون تماس با پشتیبانی.'],
        'en' => ['t' => 'Domain Reseller', 'tag' => 'API + WHMCS module · Volume tiers',
            'seo_t' => 'Domain Reseller Programme — API & WHMCS Module',
            'hero_t' => 'Sell domains', 'hero_g' => 'from your own panel.',
            'hero_d' => 'A domain reseller programme with a full register/renew API, a ready WHMCS registrar module and volume-based discount tiers. Sell under your own brand with automatic delivery.'],
        'tr' => ['t' => 'Alan Adı Bayiliği', 'tag' => 'API + WHMCS modülü · Hacim indirimi',
            'seo_t' => 'Alan Adı Bayilik Programı — API ve WHMCS Modülü',
            'hero_t' => 'Alan adlarını', 'hero_g' => 'kendi panelinizden satın.',
            'hero_d' => 'Tam kayıt/yenileme API\'si, hazır WHMCS modülü ve satış hacmine dayalı kademeli indirim.'],
        'chips' => ['REST API', 'WHMCS Module', 'WordPress + WooCommerce', 'تخفیف پلکانی', 'تحویل خودکار'],

        /*
        | «پلن» این‌جا یعنی **شارژِ اعتبار**، نه اشتراکِ ماهانه — و همان چیزی
        | است که واقعاً پرداخت می‌شود. عضویت در برنامه رایگان است؛ چیزی که
        | می‌خرید اعتبار است و چیزی که می‌سازید سطح.
        |
        | ⚠️ `route` (نه `url`): مقصد پنلِ خودمان است. `url` از `whmcs_url()`
        | رد می‌شود و به WHMCSِ بیرونی می‌رود — یعنی بن‌بست.
        */
        'plans' => [
            array_merge($mkTld('شروع', 5000000, 49.00, [
                ['fa' => 'شارژ اولیهٔ ۵ میلیون تومان', 'en' => '€49 starting credit', 'tr' => '€49 başlangıç kredisi'],
                ['fa' => 'API + افزونهٔ WHMCS', 'en' => 'API + WHMCS module', 'tr' => 'API + WHMCS modülü'],
                ['fa' => 'تحویل خودکار دامنه', 'en' => 'Automatic delivery', 'tr' => 'Otomatik teslim'],
            ]), ['route' => ['account.reseller'], 'url' => null]),
            array_merge($mkTld('حرفه‌ای', 20000000, 199.00, [
                ['fa' => 'شارژ اولیهٔ ۲۰ میلیون تومان', 'en' => '€199 starting credit', 'tr' => '€199 başlangıç kredisi'],
                ['fa' => 'رسیدن سریع‌تر به سطح برنز', 'en' => 'Reach Bronze sooner', 'tr' => 'Bronz seviyeye daha hızlı'],
                ['fa' => 'پشتیبانی اولویت‌دار نماینده', 'en' => 'Priority reseller support', 'tr' => 'Öncelikli bayi desteği'],
            ], true), ['route' => ['account.reseller'], 'url' => null]),
            array_merge($mkTld('سازمانی', 0, 0, [
                ['fa' => 'تخفیف توافقی روی سطح', 'en' => 'Negotiated discount on top of tier', 'tr' => 'Seviye üstü anlaşmalı indirim'],
                ['fa' => 'قرارداد و مدیر اکانت', 'en' => 'Contract + account manager', 'tr' => 'Sözleşme + hesap yöneticisi'],
                ['fa' => 'سقف اعتبار اختصاصی', 'en' => 'Custom credit limits', 'tr' => 'Özel kredi limitleri'],
            ]), ['contact' => true]),
        ],

        /*
        | چهار قدم تا اولین فروش.
        |
        | ⚠️ قدم‌ها با **واقعیتِ کد** یکی‌اند و ترتیبشان هم دلخواه نیست: توکن
        | پیش از افزونه می‌آید چون افزونه بی‌توکن اصلاً تست اتصالش رد نمی‌شود،
        | و شارژ پیش از فروش می‌آید چون ثبت از اعتبار کسر می‌شود و حسابِ خالی
        | یعنی اولین سفارشِ مشتریِ نماینده شکست می‌خورد.
        */
        'howto' => [
            'fa' => ['badge' => 'شروع کنید', 't' => 'چهار قدم تا اولین فروش',
                'd' => 'همه‌چیز خودسرویس است؛ برای شروع لازم نیست منتظر کسی بمانید.'],
            'en' => ['badge' => 'Get started', 't' => 'Four steps to your first sale',
                'd' => 'Everything is self-service — you do not have to wait for anyone.'],
            'tr' => ['badge' => 'Başlayın', 't' => 'İlk satışınıza dört adım',
                'd' => 'Her şey self servis.'],
            'steps' => [
                [
                    'fa' => ['t' => 'حساب نمایندگی را فعال کنید', 'd' => 'اگر هنوز حساب کاربری ندارید بسازید، و از پشتیبانی بخواهید حسابتان را به‌عنوان نمایندهٔ دامنه فعال کند. نمایندگی یک قرارداد است، پس این قدم دستی و آگاهانه انجام می‌شود.'],
                    'en' => ['t' => 'Activate your reseller account', 'd' => 'Create an account if you do not have one, then ask support to enable domain reselling. This is a contract, so the step is deliberate and manual.'],
                    'tr' => ['t' => 'Bayi hesabınızı etkinleştirin', 'd' => 'Hesap oluşturun ve destekten bayiliği etkinleştirmesini isteyin.'],
                    'route' => ['account.reseller'],
                    'cta' => ['fa' => 'پنل نمایندگی', 'en' => 'Reseller panel', 'tr' => 'Bayi paneli'],
                ],
                [
                    'fa' => ['t' => 'توکن API بسازید', 'd' => 'در بخش امنیت پنل، توکنی با دسترسی ثبت و مدیریت دامنه بسازید و حتماً IP سرور خودتان را در فهرست مجاز آن بگذارید. توکن فقط یک بار نمایش داده می‌شود.'],
                    'en' => ['t' => 'Create an API token', 'd' => 'In your panel security page, create a token with register and manage scopes and lock it to your own server IP. The token is shown only once.'],
                    'tr' => ['t' => 'API token oluşturun', 'd' => 'Panel güvenlik sayfasından kayıt ve yönetim izinli bir token oluşturun ve IP kısıtlayın.'],
                    'route' => ['account.security'],
                    'cta' => ['fa' => 'صفحهٔ امنیت', 'en' => 'Security page', 'tr' => 'Güvenlik sayfası'],
                ],
                [
                    'fa' => ['t' => 'افزونه را نصب کنید', 'd' => 'WHMCS دارید؟ افزونهٔ رجیسترار را نصب کنید. وردپرس یا ووکامرس دارید؟ افزونهٔ وردپرس، جعبهٔ جستجو و سبد خرید را روی سایت خودتان می‌آورد. هیچ‌کدام؟ مستقیم از API استفاده کنید.'],
                    'en' => ['t' => 'Install a plugin', 'd' => 'On WHMCS, install the registrar module. On WordPress or WooCommerce, the WordPress plugin adds search and cart to your own site. Neither? Call the API directly.'],
                    'tr' => ['t' => 'WHMCS modülünü kurun', 'd' => 'Bayi panelinden indirin, WHMCS registrar klasörüne koyun ve token girin.'],
                    'route' => ['developers'],
                    'cta' => ['fa' => 'مستندات API', 'en' => 'API documentation', 'tr' => 'API belgeleri'],
                ],
                [
                    'fa' => ['t' => 'حساب را شارژ و شروع به فروش کنید', 'd' => 'ثبت و تمدید از اعتبار حساب کسر می‌شود، پس پیش از اولین سفارش شارژ کنید. از همان لحظه، هر فروش روی سطح تخفیف سال آیندهٔ شما حساب می‌شود.'],
                    'en' => ['t' => 'Top up and start selling', 'd' => 'Registrations and renewals are deducted from your credit, so top up before your first order. From then on every sale counts toward your tier.'],
                    'tr' => ['t' => 'Kredi yükleyin ve satmaya başlayın', 'd' => 'Kayıt ve yenilemeler kredinizden düşülür.'],
                    'route' => ['account.topup'],
                    'cta' => ['fa' => 'شارژ حساب', 'en' => 'Top up', 'tr' => 'Kredi yükle'],
                ],
            ],
        ],

        // نردبانِ سطح‌ها — از `config/domain_reseller.php` خوانده می‌شود
        'signature' => ['type' => 'tiers',
            'fa' => ['t' => 'هرچه بیشتر بفروشید، ارزان‌تر می‌خرید',
                'd' => 'سطح شما از مجموع خرید ۱۲ ماه گذشته و تعداد دامنهٔ فعالتان ساخته می‌شود. ارتقا همان لحظه اعمال می‌شود.'],
            'en' => ['t' => 'The more you sell, the less you pay',
                'd' => 'Your tier comes from your last 12 months of purchases and your active domain count. Upgrades apply instantly.'],
            'tr' => ['t' => 'Ne kadar çok satarsanız o kadar ucuza alırsınız',
                'd' => 'Seviyeniz son 12 aylık alımınızdan ve aktif alan adı sayınızdan gelir.'],
        ],

        'features' => ['support', 'instant',
            ['icon' => 'code',
                'fa' => ['t' => 'API مستند + افزونهٔ WHMCS و وردپرس', 'd' => 'ثبت، تمدید، استعلام قیمت، تغییر نام‌سرور و همگام‌سازی وضعیت با REST API — به‌همراه دو افزونهٔ آماده: WHMCS، و وردپرس/ووکامرس برای فروش دامنه از سایت خودتان با درگاه خودتان.'],
                'en' => ['t' => 'Documented API + WHMCS and WordPress plugins', 'd' => 'Register, renew, price lookup, nameservers and status sync over REST — plus two ready plugins: WHMCS, and WordPress/WooCommerce so you can sell from your own site through your own gateway.'],
                'tr' => ['t' => 'Belgeli API + WHMCS modülü', 'd' => 'REST ile kayıt, yenileme, fiyat sorgu ve durum senkronizasyonu.']],
            ['icon' => 'coins',
                'fa' => ['t' => 'تخفیف پلکانی بر اساس فروش', 'd' => 'با بالا رفتن حجم خریدتان خودکار به سطح بالاتر می‌روید. ارتقا فوری است و افت حجم تا ۳۰ روز مهلت دارد — یک ماه کم‌فروش سطحتان را نمی‌سوزاند.'],
                'en' => ['t' => 'Volume-based discount tiers', 'd' => 'Higher purchase volume moves you up automatically. Upgrades are instant; a drop has a 30-day grace period.'],
                'tr' => ['t' => 'Hacme dayalı kademeli indirim', 'd' => 'Yükselme anında, düşüş için 30 gün süre tanınır.']],
            ['icon' => 'shield',
                'fa' => ['t' => 'توکن با محدودیت IP و سقف خرج', 'd' => 'توکن API را به IP سرور خودتان محدود کنید و سقف خرج روزانه بگذارید. اگر روزی سرورتان نفوذ شود، خسارت به همان سقف محدود می‌مانَد.'],
                'en' => ['t' => 'IP-locked tokens with spend caps', 'd' => 'Restrict the API token to your own server IP and set a daily spend ceiling, so a breach stays bounded.'],
                'tr' => ['t' => 'IP kısıtlı token ve harcama limiti', 'd' => 'Token\'ı kendi sunucu IP\'nize kilitleyin ve günlük harcama limiti koyun.']],
            ['icon' => 'coins',
                'fa' => ['t' => 'پیش‌پرداخت، بدون فاکتور معوق', 'd' => 'از اعتبار حسابتان کسر می‌شود؛ اعتبار تاریخ انقضا ندارد. هیچ صورت‌حساب ماهانه و هیچ بدهی انباشته‌ای در کار نیست.'],
                'en' => ['t' => 'Prepaid, no outstanding invoices', 'd' => 'Everything is deducted from your credit balance, which never expires. No monthly bill, no accumulating debt.'],
                'tr' => ['t' => 'Ön ödemeli, açık fatura yok', 'd' => 'Her şey süresi dolmayan kredi bakiyenizden düşülür.']],
        ],

        /*
        | FAQ عمداً بلند است — هم برای سئو (FAQPage JSON-LD) و هم چون هر
        | سؤالِ بی‌جوابِ این‌جا یک تیکتِ پشتیبانی می‌شود.
        |
        | ⚠️ سؤالِ `.ir` و سؤالِ WHOIS **باید** بمانند. هر دو محدودیتِ واقعی‌اند
        | و نگفتنشان فقط زمانِ کشفشان را به بعد از فروش موکول می‌کند.
        */
        'faqs' => [
            ['fa' => ['q' => 'برای شروع چقدر باید بپردازم؟', 'a' => 'عضویت در برنامهٔ نمایندگی رایگان است؛ فقط حسابتان را شارژ می‌کنید و همان اعتبار خرج ثبت و تمدید دامنه می‌شود. اعتبار هیچ تاریخ انقضایی ندارد و هر زمان می‌توانید بیشتر شارژ کنید.'],
             'en' => ['q' => 'What does it cost to start?', 'a' => 'Joining is free — you simply top up your account and that credit pays for registrations and renewals. Credit never expires.'],
             'tr' => ['q' => 'Başlamak ne kadar tutar?', 'a' => 'Katılım ücretsizdir; sadece hesabınıza kredi yüklersiniz ve süresi dolmaz.']],

            ['fa' => ['q' => 'سطح تخفیف چطور بالا می‌رود؟', 'a' => 'سطح از مجموع خرید ۱۲ ماه گذشته و تعداد دامنهٔ فعال شما ساخته می‌شود و روزانه بازبینی می‌شود. ارتقا همان لحظه‌ای که از آستانه رد شوید اعمال می‌شود؛ اگر حجمتان افت کند ۳۰ روز مهلت دارید و بعد حداکثر یک پله پایین می‌آیید. پیشرفت دقیقتان تا سطح بعد در پنل نمایندگی دیده می‌شود.'],
             'en' => ['q' => 'How do I move up a tier?', 'a' => 'Your tier comes from your last 12 months of purchases plus your active domain count, reviewed daily. Upgrades apply the moment you cross a threshold; a drop gets a 30-day grace period and then at most one step down.'],
             'tr' => ['q' => 'Seviye nasıl yükselir?', 'a' => 'Son 12 aylık alım hacminiz ve aktif alan adı sayınıza göre günlük olarak değerlendirilir.']],

            ['fa' => ['q' => 'آیا تخفیف سطح روی همهٔ پسوندها یکسان اعمال می‌شود؟', 'a' => 'نه همیشه — و این را صریح می‌گوییم. سود ما روی هر پسوند متفاوت است و روی پسوندهای کم‌حاشیه (که معمولاً پرفروش‌ترین‌ها هم هستند) تخفیف فقط تا جایی اعمال می‌شود که قیمت زیر بهای تمام‌شدهٔ ما نرود. هر جا این اتفاق بیفتد، هم در پاسخ API و هم در پنل با نشانهٔ روشن اعلام می‌شود؛ پنهانش نمی‌کنیم.'],
             'en' => ['q' => 'Does the tier discount apply equally to every TLD?', 'a' => 'Not always, and we say so plainly. Our margin differs per TLD; on thin-margin extensions the discount only applies down to a floor above our own cost. Whenever that floor is hit, both the API response and your panel flag it explicitly.'],
             'tr' => ['q' => 'İndirim her uzantıda aynı mı uygulanır?', 'a' => 'Her zaman değil — düşük marjlı uzantılarda indirim bir taban fiyata kadar uygulanır ve bu durum panelde açıkça belirtilir.']],

            ['fa' => ['q' => 'دامنه‌های .ir را هم می‌توانم بفروشم؟', 'a' => 'فعلاً نه. پسوندهای ایرانی از رجیسترار بین‌المللی ما چند ده برابر قیمت واقعی ایرنیک درمی‌آیند و فروختنشان با آن قیمت به نفع هیچ‌کس نیست. تا زمانی که اتصال مستقیم ایرنیک را بسازیم، این پنل برای پسوندهای بین‌المللی است. ترجیح دادیم این را همین‌جا بگوییم تا بعد از ثبت‌نام کشفش کنید.'],
             'en' => ['q' => 'Can I sell .ir domains?', 'a' => 'Not yet. Iranian extensions come from our international registrar at many times the real IRNIC price. Until we build a direct IRNIC path, this panel covers international TLDs. We would rather you know now than discover it after signing up.'],
             'tr' => ['q' => '.ir alan adı satabilir miyim?', 'a' => 'Henüz hayır — doğrudan IRNIC bağlantısı kurulana kadar bu panel uluslararası uzantılar içindir.']],

            ['fa' => ['q' => 'مالک ثبت‌شدهٔ دامنه (WHOIS) کیست؟', 'a' => 'در این نسخه، مالک ثبت‌شده حساب نمایندگی شماست، نه مشتری نهایی شما. یعنی مشتری شما در فرایند خرید با سرورنت روبه‌رو نمی‌شود و همه‌چیز از پنل خودتان انجام می‌شود، ولی مشخصات WHOIS برند شما را به‌عنوان مالک نشان می‌دهد نه برند مشتری را. اگر برای کارتان لازم است مالک، مشتری نهایی باشد، پیش از شروع با ما تماس بگیرید.'],
             'en' => ['q' => 'Who is the registered owner (WHOIS)?', 'a' => 'In this version the registrant is your reseller account, not your end customer. Your customers never deal with ServerNet, but WHOIS shows you as the owner rather than them. If your business needs the end customer as registrant, talk to us before you start.'],
             'tr' => ['q' => 'WHOIS sahibi kimdir?', 'a' => 'Bu sürümde kayıt sahibi sizin bayi hesabınızdır, son müşteriniz değil.']],

            ['fa' => ['q' => 'اگر WHMCS نداشته باشم چه؟', 'a' => 'اگر وردپرس یا ووکامرس دارید، افزونهٔ وردپرس ما جعبهٔ جستجو، سبد خرید و ثبت خودکار پس از پرداخت را روی سایت خودتان می‌آورد؛ مشتری از درگاه خودتان پرداخت می‌کند. اگر هیچ‌کدام را ندارید، API عمومی و مستند است و از هر سامانه‌ای می‌شود صدایش زد.'],
             'en' => ['q' => 'What if I do not use WHMCS?', 'a' => 'The API is public and documented, callable from any system — just create a token in your panel. Full docs with request samples and error codes live in the developers section.'],
             'tr' => ['q' => 'WHMCS kullanmıyorsam?', 'a' => 'API herkese açık ve belgelidir; panelinizden bir token oluşturmanız yeterlidir.']],

            ['fa' => ['q' => 'اگر ارتباط قطع شود، پولم دو بار کسر می‌شود؟', 'a' => 'خیر. هر سفارش یک کلید یکتا دارد و درخواست تکراری همان پاسخ قبلی را می‌گیرد، نه یک خرید تازه. افزونهٔ WHMCS این کلید را خودش می‌سازد و اگر ثبتی ناتمام بماند، صف خودکار ما دنبالش را می‌گیرد و در صورت شکست، مبلغ به اعتبارتان برمی‌گردد.'],
             'en' => ['q' => 'If the connection drops, am I charged twice?', 'a' => 'No. Every order carries a unique key, so a repeated request returns the original response rather than buying again. Our queue finishes any incomplete registration, and refunds credit if it truly fails.'],
             'tr' => ['q' => 'Bağlantı koparsa iki kez mi ücretlendirilirim?', 'a' => 'Hayır — her sipariş benzersiz bir anahtar taşır ve tekrarlanan istek yeni bir satın alma yapmaz.']],

            'activation',
        ],
    ],

    'backorder' => [
        'icon' => 'clock', 'group' => 'services', 'billing' => 'yearly',
        'fa' => ['t' => 'رزرو دامنه', 'tag' => 'Backorder · شکار دامنه‌های رو به انقضا',
            'hero_t' => 'دامنه‌ای که می‌خواهید گرفته شده؟', 'hero_g' => 'ما برایتان شکارش می‌کنیم.',
            'hero_d' => 'دامنه‌های منقضی‌شده را در همان ثانیه‌ی آزاد شدن ثبت می‌کنیم — با مانیتورینگ دائمی، اطلاع‌رسانی لحظه‌ای و بالاترین نرخ موفقیت.'],
        'en' => ['t' => 'Domain Backorder', 'tag' => 'Backorder · Catch expiring domains',
            'hero_t' => 'Your dream domain is taken?', 'hero_g' => 'We\'ll hunt it for you.',
            'hero_d' => 'We register expiring domains the very second they drop — constant monitoring, instant alerts and the highest catch rate.'],
        'tr' => ['t' => 'Alan Adı Rezervasyonu', 'tag' => 'Backorder · Süresi dolanları yakalayın',
            'hero_t' => 'İstediğiniz alan adı alınmış mı?', 'hero_g' => 'Sizin için avlarız.',
            'hero_d' => 'Süresi dolan alan adlarını düştüğü saniyede kaydederiz — sürekli izleme ve anlık bildirim.'],
        'chips' => ['Drop-Catching', '24/7 Monitoring', 'Instant Alerts', 'No Catch, No Fee', 'WHOIS History'],
        'plans' => [
            $mkTld('Single', 490000, 4.90, [['fa' => 'رزرو ۱ دامنه', 'en' => 'Backorder 1 domain', 'tr' => '1 alan adı rezervi'], ['fa' => 'مانیتورینگ تا آزاد شدن', 'en' => 'Monitored until it drops', 'tr' => 'Düşene kadar izleme'], ['fa' => 'عدم موفقیت = بازگشت وجه', 'en' => 'No catch = full refund', 'tr' => 'Yakalanamazsa iade']], true),
            $mkTld('Pack ×5', 1990000, 19.90, [['fa' => 'رزرو ۵ دامنه', 'en' => 'Backorder 5 domains', 'tr' => '5 alan adı rezervi'], ['fa' => 'اولویت بالاتر در صف شکار', 'en' => 'Higher catch priority', 'tr' => 'Daha yüksek yakalama önceliği'], ['fa' => 'گزارش WHOIS History', 'en' => 'WHOIS history reports', 'tr' => 'WHOIS geçmişi raporları']]),
            $mkTld('Monitor', 990000, 9.90, [['fa' => 'مانیتورینگ ۵۰ دامنه', 'en' => 'Monitor 50 domains', 'tr' => '50 alan adı izleme'], ['fa' => 'هشدار تغییر وضعیت لحظه‌ای', 'en' => 'Instant status-change alerts', 'tr' => 'Anlık durum bildirimi'], ['fa' => 'بدون تعهد رزرو', 'en' => 'No backorder commitment', 'tr' => 'Rezerv zorunluluğu yok']]),
        ],
        'features' => ['support', 'instant',
            ['icon' => 'search',
                'fa' => ['t' => 'مانیتورینگ شبانه‌روزی', 'd' => 'وضعیت دامنه هدف هر دقیقه بررسی می‌شود — از Pending Delete تا لحظه Drop، همه‌چیز را لحظه‌ای می‌بینید.'],
                'en' => ['t' => 'Round-the-Clock Monitoring', 'd' => 'The target domain is checked every minute — from Pending Delete to the drop moment, you see everything live.'],
                'tr' => ['t' => 'Kesintisiz İzleme', 'd' => 'Hedef alan adı her dakika kontrol edilir.']],
            ['icon' => 'coins',
                'fa' => ['t' => 'نگرفتیم؟ پولتان برمی‌گردد', 'd' => 'اگر در لحظه آزاد شدن موفق به ثبت نشویم، کل مبلغ رزرو بدون قید و شرط برگشت داده می‌شود.'],
                'en' => ['t' => 'No Catch, Full Refund', 'd' => 'If we fail to register at drop time, your entire backorder fee is refunded unconditionally.'],
                'tr' => ['t' => 'Yakalayamazsak Tam İade', 'd' => 'Düşme anında kaydedemezsek ücretin tamamı koşulsuz iade edilir.']],
        ],
        'faqs' => [
            ['fa' => ['q' => 'احتمال موفقیت چقدر است؟', 'a' => 'بستگی به رقابت دارد — برای دامنه‌های معمولی بالای ۸۰٪ و برای دامنه‌های پرتقاضا که چند سرویس شکار رقیب دارند، شانس را صادقانه قبل از رزرو اعلام می‌کنیم.'],
             'en' => ['q' => 'What are the odds of success?', 'a' => 'It depends on competition — above 80% for ordinary domains; for hot names contested by rival services, we state your realistic odds honestly before you commit.'],
             'tr' => ['q' => 'Başarı olasılığı nedir?', 'a' => 'Rekabete bağlı — sıradan adlarda %80 üzeri; rekabetli adlarda gerçekçi şansı önceden dürüstçe söyleriz.']],
            ['fa' => ['q' => 'اگر دامنه هرگز آزاد نشود چه؟', 'a' => 'اگر مالک تمدید کند، رزرو شما فعال می‌ماند و می‌توانید آن را به دامنه دیگری منتقل کنید یا وجه را پس بگیرید.'],
             'en' => ['q' => 'What if the domain never drops?', 'a' => 'If the owner renews, your backorder stays active — move it to another domain or take a refund.'],
             'tr' => ['q' => 'Alan adı hiç düşmezse?', 'a' => 'Sahibi yenilerse rezerviniz aktif kalır — başka alana taşıyın veya iade alın.']],
            'activation',
        ],
    ],
];
