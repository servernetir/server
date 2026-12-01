<?php

/**
 * محتوای سئوی صفحات «ابزارهای رایگان» (/tools/{slug}).
 *
 * ساختار:  slug => [ locale => ['intro' => string, 'steps' => [], 'faq' => [ ['q','a'] ]] ]
 *
 * ⚠️ خواهرِ `webtools-seo.php` است و **عمداً** فایلِ جداست: آن یکی مالِ ۴۸ ابزارِ
 * سمت‌مرورگرِ /webtools است و این مالِ ابزارهای سمت‌سرورِ /tools. یکی‌کردنشان یعنی
 * تصادمِ اسلاگ (هر دو ممکن است روزی `ip` داشته باشند).
 *
 * اسلاگی که این‌جا نیاید، آن بخش از صفحه‌اش اصلاً رندر نمی‌شود — پس افزودنِ
 * تدریجی امن است.
 *
 * نکته: همه‌ی رشته‌ها دو-نقل‌قولی هستند چون متن ترکی و انگلیسی آپاستروف دارد
 * (doesn not / adresinizi) و در رشته‌ی تک‌نقل‌قولی PHP را می‌شکند.
 * پس داخل متن‌ها از نویسه‌های  "  و  $  استفاده نکنید.
 */

return [

    "whois" => [
        "fa" => [
            "intro" => "Whois دفترِ ثبتِ عمومیِ دامنه‌هاست: می‌گوید یک دامنه ثبت شده یا آزاد است، چه تاریخی ثبت شده، کِی منقضی می‌شود، از کدام شرکتِ ثبت‌کننده گرفته شده و روی چه نام‌سرورهایی نشسته. این ابزار همان اطلاعات را مستقیم از سرورِ Whois همان پسوند می‌گیرد و خام و دست‌نخورده هم نشانتان می‌دهد. نکته‌ای که خیلی‌ها را غافلگیر می‌کند: از سالِ ۲۰۱۸ و با اجرای GDPR، بیشترِ رجیسترارها نام و ایمیل و تلفنِ مالک را پنهان می‌کنند؛ پس خالی‌بودنِ آن فیلدها به‌معنای اشکال در دامنه نیست.",
            "steps" => [
                "نامِ دامنه را با پسوندش بنویسید — مثلاً example.com یا example.ir.",
                "دکمهٔ استعلام را بزنید؛ پاسخ مستقیم از سرورِ Whois همان پسوند خوانده می‌شود.",
                "وضعیت را ببینید: اگر آزاد بود می‌توانید همان‌جا ثبتش کنید، و اگر گرفته شده بود نام‌های مشابهِ آزاد را جستجو کنید.",
                "برای جزئیاتِ بیشتر، «نمایش پاسخ کامل» را باز کنید — همان متنی که رجیسترار برمی‌گرداند.",
            ],
            "faq" => [
                ["q" => "چرا نام و اطلاعاتِ مالک نمایش داده نمی‌شود؟", "a" => "به‌خاطر قانونِ حریمِ خصوصیِ اروپا (GDPR) بیشترِ رجیسترارها از سال ۲۰۱۸ اطلاعاتِ شخصیِ مالک را از پاسخِ عمومیِ Whois حذف می‌کنند. این پنهان‌سازی عمدی است و ربطی به سلامتِ دامنه ندارد."],
                ["q" => "تاریخِ انقضا گذشته ولی دامنه هنوز کار می‌کند — چرا؟", "a" => "بعد از انقضا یک دورهٔ مهلت (معمولاً ۳۰ روز) و بعد دورهٔ بازیابی (حدود ۳۰ روز دیگر) هست. در این مدت دامنه هنوز مالِ صاحبِ قبلی است و آزاد نمی‌شود؛ برای همین «منقضی» با «قابلِ ثبت» یکی نیست."],
                ["q" => "نوشته آزاد است ولی موقعِ ثبت می‌گوید گرفته شده. چرا؟", "a" => "سه دلیلِ رایج: دامنه همین چند دقیقه پیش ثبت شده و Whois هنوز به‌روز نشده، دامنه رزروِ رجیستری است (کلمات ممنوعه یا نام‌های کوتاه)، یا پسوندِ خاصی است که شرایطِ ویژه دارد. استعلامِ لحظهٔ خرید همیشه معتبرتر از Whois است."],
                ["q" => "Whois با DNS چه فرقی دارد؟", "a" => "Whois دربارهٔ **مالکیت** حرف می‌زند (چه کسی، از کِی، تا کِی)، ولی DNS دربارهٔ **مسیر** است (این دامنه به کدام سرور اشاره می‌کند). برای بررسی رکوردهای DNS از ابزار جداگانهٔ ما استفاده کنید."],
                ["q" => "دامنهٔ .ir هم پشتیبانی می‌شود؟", "a" => "بله. پاسخِ دامنه‌های .ir از سرورِ Whois ایرنیک خوانده می‌شود و ساختارش با پسوندهای بین‌المللی کمی فرق دارد، ولی همان اطلاعاتِ اصلی را دارد."],
                ["q" => "چطور بفهمم دامنه‌ای که می‌خواهم بخرم سابقهٔ بد ندارد؟", "a" => "تاریخِ ثبتِ خیلی قدیمی با نام‌سرورهای متعدد و تغییرات مکرر می‌تواند نشانهٔ دامنهٔ دستِ‌دوم باشد. پیش از خرید، نامِ دامنه را در گوگل و در آرشیوِ اینترنت هم جستجو کنید تا از کاربردِ قبلی‌اش مطمئن شوید."],
            ],
        ],
        "en" => [
            "intro" => "Whois is the public registry of domain names: it tells you whether a name is taken or free, when it was registered, when it expires, which registrar holds it and which nameservers it points to. This tool reads that answer straight from the Whois server of the relevant extension and shows you the raw response too. One thing that surprises people: since GDPR took effect in 2018, most registrars redact the owner name, email and phone from public Whois — so empty owner fields are not a fault in the domain.",
            "steps" => [
                "Type the domain with its extension — for example example.com or example.ir.",
                "Press the lookup button; the answer comes straight from that extension Whois server.",
                "Read the status: if it is free you can register it right here, and if it is taken you can search for similar available names.",
                "Open the full response for the complete text the registrar returned.",
            ],
            "faq" => [
                ["q" => "Why is the owner information hidden?", "a" => "Because of the EU privacy regulation (GDPR), most registrars have redacted personal owner details from public Whois since 2018. The redaction is deliberate and says nothing about the health of the domain."],
                ["q" => "The expiry date has passed but the domain still works. Why?", "a" => "After expiry there is a grace period (usually 30 days) and then a redemption period (roughly another 30). During that window the domain still belongs to its previous owner and does not become available, which is why expired and registrable are not the same thing."],
                ["q" => "It says free, but registration fails as taken. Why?", "a" => "Three common causes: it was registered minutes ago and Whois has not caught up, it is reserved by the registry (blocked words or very short names), or the extension has special eligibility rules. The check at purchase time is always more authoritative than Whois."],
                ["q" => "How is Whois different from DNS?", "a" => "Whois is about ownership — who, since when, until when. DNS is about routing — where this name points. Use our separate DNS tools to inspect records."],
                ["q" => "Are .ir domains supported?", "a" => "Yes. Answers for .ir come from the IRNIC Whois server; the layout differs slightly from international extensions but carries the same core facts."],
                ["q" => "How do I check a domain I want to buy has no bad history?", "a" => "A very old registration date with many nameserver changes can indicate a second-hand domain. Before buying, search the name on Google and in the Internet Archive to see what it was used for."],
            ],
        ],
        "tr" => [
            "intro" => "Whois, alan adlarinin kamuya acik kaydidir: bir adin alinmis mi bos mu oldugunu, ne zaman kaydedildigini, ne zaman sona erecegini, hangi kayit sirketinde oldugunu ve hangi ad sunucularina isaret ettigini soyler. Bu arac cevabi dogrudan ilgili uzantinin Whois sunucusundan okur ve ham yaniti da gosterir. Cogu kisiyi sasirtan bir nokta: 2018 de GDPR yururluge girdiginden beri cogu kayit sirketi sahip adini, e-postasini ve telefonunu gizler; bu alanlarin bos olmasi alan adinda bir sorun oldugu anlamina gelmez.",
            "steps" => [
                "Alan adini uzantisiyla birlikte yazin — ornegin example.com veya example.ir.",
                "Sorgula dugmesine basin; yanit dogrudan o uzantinin Whois sunucusundan gelir.",
                "Durumu okuyun: bos ise burada kaydedebilir, alinmis ise benzer musait adlari arayabilirsiniz.",
                "Kayit sirketinin dondurdugu tam metin icin tam yaniti acin.",
            ],
            "faq" => [
                ["q" => "Sahip bilgileri neden gizli?", "a" => "AB gizlilik duzenlemesi (GDPR) nedeniyle cogu kayit sirketi 2018 den beri kisisel sahip bilgilerini kamuya acik Whois ten kaldiriyor. Bu kasitlidir ve alan adinin durumu hakkinda bir sey soylemez."],
                ["q" => "Bitis tarihi gecti ama alan adi hala calisiyor. Neden?", "a" => "Bitisten sonra bir odeme suresi (genelde 30 gun) ve ardindan kurtarma suresi (yaklasik 30 gun daha) vardir. Bu surede alan adi hala onceki sahibine aittir ve bosa dusmez."],
                ["q" => "Bos gorunuyor ama kayit sirasinda alinmis diyor. Neden?", "a" => "Uc yaygin neden: dakikalar once kaydedilmis ve Whois henuz guncellenmemis, kayit kurulusunca rezerve edilmis, ya da uzantinin ozel kosullari var. Satin alma anindaki kontrol her zaman daha guvenilirdir."],
                ["q" => "Whois ile DNS arasindaki fark nedir?", "a" => "Whois sahiplik hakkindadir; DNS ise yonlendirme hakkinda. Kayitlari incelemek icin ayri DNS araclarimizi kullanin."],
                ["q" => ".ir alan adlari destekleniyor mu?", "a" => "Evet. .ir yanitlari IRNIC Whois sunucusundan gelir; duzeni biraz farklidir ama ayni temel bilgileri tasir."],
                ["q" => "Alacagim alan adinin kotu bir gecmisi olmadigini nasil anlarim?", "a" => "Cok eski bir kayit tarihi ve sik ad sunucusu degisiklikleri ikinci el bir alan adina isaret edebilir. Satin almadan once adi Google da ve Internet Archive de aratin."],
            ],
        ],
        "ru" => [
            "intro" => "Whois — публичный реестр доменных имён. Он показывает, занято ли имя или свободно, когда его зарегистрировали и когда истекает срок регистрации, у какого регистратора оно находится и какие серверы имён использует. Инструмент получает эти сведения непосредственно с сервера Whois соответствующей доменной зоны и также показывает исходный ответ. Важный нюанс: после вступления GDPR в силу в 2018 году большинство регистраторов скрывают имя, электронную почту и телефон владельца в публичном Whois. Поэтому пустые поля владельца не означают, что с доменом что-то не так.",
            "steps" => [
                "Введите доменное имя с его зоной — например, example.com или example.ir.",
                "Нажмите кнопку проверки: ответ поступит непосредственно с сервера Whois этой доменной зоны.",
                "Посмотрите статус: свободное имя можно зарегистрировать здесь же, а для занятого — найти похожие свободные варианты.",
                "Откройте полный ответ, чтобы увидеть весь текст, возвращённый регистратором.",
            ],
            "faq" => [
                ["q" => "Почему скрыты сведения о владельце?", "a" => "В соответствии с регламентом ЕС о защите данных (GDPR) большинство регистраторов с 2018 года исключают персональные сведения о владельце из публичного Whois. Данные скрываются намеренно, и это ничего не говорит о состоянии домена."],
                ["q" => "Срок регистрации истёк, но домен ещё работает. Почему?", "a" => "После истечения срока предусмотрен льготный период продления (обычно 30 дней), а затем период восстановления (ещё около 30 дней). В это время домен по-прежнему принадлежит предыдущему владельцу и не освобождается, поэтому истечение срока не означает доступность регистрации."],
                ["q" => "Проверка показывает свободное имя, но при регистрации оно оказывается занятым. Почему?", "a" => "Есть три распространённые причины: имя зарегистрировали несколько минут назад, а Whois ещё не обновился; оно зарезервировано реестром (запрещённые слова или очень короткие имена); либо в доменной зоне действуют особые условия регистрации. Проверка в момент покупки всегда надёжнее сведений Whois."],
                ["q" => "Чем Whois отличается от DNS?", "a" => "Whois сообщает о владении доменом: кто владеет им, с какого и до какого момента. DNS отвечает за маршрутизацию — куда указывает данное имя. Для проверки записей воспользуйтесь нашими отдельными инструментами DNS."],
                ["q" => "Поддерживаются ли домены .ir?", "a" => "Да. Ответы для .ir поступают с сервера Whois IRNIC. Формат немного отличается от международных доменных зон, но основные сведения те же."],
                ["q" => "Как проверить, что у домена, который я хочу купить, нет негативной истории?", "a" => "Очень давняя дата регистрации и многочисленные смены серверов имён могут указывать на ранее использовавшийся домен. Перед покупкой найдите имя в Google и Internet Archive, чтобы выяснить, для чего его использовали."],
            ],
        ],
        "az" => [
            "intro" => "Whois domen adlarının açıq reyestridir: adın tutulduğunu və ya boş olduğunu, qeydiyyat və bitmə tarixlərini, hansı qeydiyyatçıda saxlandığını və hansı ad serverlərinə yönəldiyini göstərir. Bu alət məlumatı birbaşa müvafiq domen zonasının Whois serverindən oxuyur və ilkin cavabı da göstərir. Vacib bir məqam: GDPR 2018-ci ildə qüvvəyə mindikdən sonra əksər qeydiyyatçılar sahibin adını, e-poçtunu və telefon nömrəsini açıq Whois cavabından gizlədirlər. Buna görə sahibə aid sahələrin boş olması domendə nasazlıq demək deyil.",
            "steps" => [
                "Domen adını uzantısı ilə birlikdə yazın — məsələn, example.com və ya example.ir.",
                "Sorğu düyməsini basın; cavab birbaşa həmin domen zonasının Whois serverindən gəlir.",
                "Vəziyyətə baxın: ad boşdursa, elə buradaca qeydiyyatdan keçirə, tutulubsa, oxşar boş adları axtara bilərsiniz.",
                "Qeydiyyatçının qaytardığı bütün mətni görmək üçün tam cavabı açın.",
            ],
            "faq" => [
                ["q" => "Domen sahibinin məlumatları niyə gizlədilir?", "a" => "Aİ-nin məxfilik qaydası (GDPR) səbəbindən əksər qeydiyyatçılar 2018-ci ildən bəri sahibin şəxsi məlumatlarını açıq Whois cavabından çıxarırlar. Bu, bilərəkdən edilir və domenin vəziyyəti haqqında mənfi məlumat vermir."],
                ["q" => "Qeydiyyat müddəti bitib, amma domen hələ işləyir. Niyə?", "a" => "Müddət bitdikdən sonra uzatma üçün güzəşt müddəti (adətən 30 gün), ardından bərpa müddəti (təxminən daha 30 gün) olur. Həmin müddətdə domen əvvəlki sahibinə məxsus qalır və boşalmır; buna görə müddətin bitməsi qeydiyyata açıq olması ilə eyni deyil."],
                ["q" => "Domen boş görünür, amma qeydiyyatda tutulmuş kimi göstərilir. Niyə?", "a" => "Üç yayılmış səbəb var: domen bir neçə dəqiqə əvvəl qeydiyyatdan keçib və Whois hələ yenilənməyib, ad reyestr tərəfindən rezerv edilib (qadağan edilmiş sözlər və ya çox qısa adlar), yaxud uzantının xüsusi qeydiyyat şərtləri var. Alış anındakı yoxlama həmişə Whois məlumatından daha etibarlıdır."],
                ["q" => "Whois ilə DNS arasında nə fərq var?", "a" => "Whois sahiblik haqqındadır — kimə məxsusdur, nə vaxtdan və nə vaxta qədər. DNS yönləndirmə haqqındadır — adın hara işarə etməsini göstərir. Qeydlərə baxmaq üçün ayrıca DNS alətlərimizdən istifadə edin."],
                ["q" => ".ir domenləri dəstəklənirmi?", "a" => "Bəli. .ir domenləri üçün cavablar IRNIC Whois serverindən gəlir; format beynəlxalq uzantılardan bir qədər fərqlənsə də, əsas məlumatlar eynidir."],
                ["q" => "Almaq istədiyim domenin mənfi tarixçəsi olmadığını necə yoxlayım?", "a" => "Çox köhnə qeydiyyat tarixi və ad serverlərinin dəfələrlə dəyişməsi əvvəllər istifadə olunmuş domenə işarə edə bilər. Almazdan əvvəl adını Google-da və Internet Archive-də axtarın ki, nə üçün istifadə edildiyini biləsiniz."],
            ],
        ],
        "fr" => [
            "intro" => "Whois est le registre public des noms de domaine : il indique si un nom est pris ou disponible, sa date d’enregistrement, son expiration, le bureau d’enregistrement qui le gère et les serveurs de noms vers lesquels il pointe. Cet outil lit directement la réponse du serveur Whois de l’extension concernée et affiche aussi la réponse brute. Un point surprend souvent : depuis l’entrée en vigueur du RGPD (GDPR) en 2018, la plupart des bureaux d’enregistrement masquent le nom, l’adresse e-mail et le téléphone du titulaire dans le Whois public. Des champs vides ne signalent donc pas un problème avec le domaine.",
            "steps" => [
                "Saisissez le domaine avec son extension, par exemple example.com ou example.ir.",
                "Appuyez sur le bouton de recherche ; la réponse provient directement du serveur Whois de cette extension.",
                "Consultez le statut : si le nom est disponible, vous pouvez l’enregistrer ici ; s’il est pris, recherchez des noms similaires disponibles.",
                "Ouvrez la réponse complète pour consulter tout le texte retourné par le bureau d’enregistrement.",
            ],
            "faq" => [
                ["q" => "Pourquoi les informations sur le titulaire sont-elles masquées ?", "a" => "En application du règlement européen sur la protection des données (RGPD, ou GDPR), la plupart des bureaux d’enregistrement masquent les données personnelles du titulaire dans le Whois public depuis 2018. Ce masquage est volontaire et ne dit rien sur l’état du domaine."],
                ["q" => "La date d’expiration est passée, mais le domaine fonctionne toujours. Pourquoi ?", "a" => "Après l’expiration, il existe un délai de grâce (généralement 30 jours), suivi d’une période de restauration (environ 30 jours supplémentaires). Pendant ce délai, le domaine appartient toujours à son ancien titulaire et ne redevient pas disponible. Un domaine expiré n’est donc pas nécessairement enregistrable."],
                ["q" => "Le nom est annoncé disponible, mais son enregistrement échoue car il est pris. Pourquoi ?", "a" => "Trois causes fréquentes : le nom a été enregistré il y a quelques minutes et le Whois n’est pas encore à jour, il est réservé par le registre (mots bloqués ou noms très courts), ou l’extension impose des conditions particulières. La vérification au moment de l’achat prime toujours sur le Whois."],
                ["q" => "Quelle est la différence entre Whois et DNS ?", "a" => "Whois concerne la titularité : à qui appartient le domaine, depuis quand et jusqu’à quand. DNS concerne le routage, c’est-à-dire la destination du nom. Utilisez nos outils DNS dédiés pour examiner les enregistrements."],
                ["q" => "Les domaines .ir sont-ils pris en charge ?", "a" => "Oui. Les réponses pour .ir proviennent du serveur Whois d’IRNIC ; leur présentation diffère légèrement de celle des extensions internationales, mais les informations essentielles sont les mêmes."],
                ["q" => "Comment vérifier que le domaine que je souhaite acheter n’a pas de mauvais antécédents ?", "a" => "Une date d’enregistrement très ancienne et de nombreux changements de serveurs de noms peuvent signaler un domaine déjà utilisé. Avant l’achat, recherchez le nom sur Google et dans Internet Archive pour connaître son usage antérieur."],
            ],
        ],
        "ar" => [
            "intro" => "Whois هو السجل العام لأسماء النطاقات؛ يوضح ما إذا كان الاسم محجوزًا أم متاحًا، وتاريخ تسجيله وانتهائه، وجهة التسجيل التي تديره، وخوادم الأسماء التي يشير إليها. تستمد هذه الأداة الإجابة مباشرة من خادم Whois للامتداد المعني وتعرض الرد الأصلي أيضًا. ثمة نقطة مهمة: منذ دخول اللائحة العامة لحماية البيانات (GDPR) حيز التنفيذ عام 2018، تحجب معظم جهات التسجيل اسم المالك وبريده الإلكتروني ورقم هاتفه من Whois العام، لذا لا تعني حقول المالك الفارغة وجود مشكلة في النطاق.",
            "steps" => [
                "أدخل اسم النطاق مع امتداده، مثل example.com أو example.ir.",
                "اضغط زر الاستعلام؛ يأتي الرد مباشرة من خادم Whois الخاص بذلك الامتداد.",
                "اطّلع على الحالة: إذا كان الاسم متاحًا يمكنك تسجيله هنا، وإذا كان محجوزًا فابحث عن أسماء مشابهة متاحة.",
                "افتح الرد الكامل للاطلاع على النص الذي أرجعته جهة التسجيل بأكمله.",
            ],
            "faq" => [
                ["q" => "لماذا تُحجب معلومات مالك النطاق؟", "a" => "نظرًا إلى لائحة الاتحاد الأوروبي لحماية البيانات (GDPR)، تحجب معظم جهات التسجيل تفاصيل المالك الشخصية من Whois العام منذ عام 2018. وهذا الحجب متعمد ولا يدل على حالة النطاق."],
                ["q" => "انقضى تاريخ انتهاء النطاق لكنه ما زال يعمل. لماذا؟", "a" => "بعد الانتهاء توجد فترة سماح للتجديد (عادةً 30 يومًا)، ثم فترة استرداد (نحو 30 يومًا إضافيًا). يبقى النطاق خلال هذه المدة ملكًا لصاحبه السابق ولا يصبح متاحًا؛ لذا فإن انتهاء التسجيل لا يعني إمكانية تسجيل الاسم من جديد."],
                ["q" => "يظهر أن الاسم متاح، لكن التسجيل يفشل لأنه محجوز. لماذا؟", "a" => "هناك ثلاثة أسباب شائعة: تسجيل الاسم قبل دقائق ولم يُحدّث Whois بعد، أو حجز الاسم من قِبل السجل (كلمات محظورة أو أسماء قصيرة جدًا)، أو وجود شروط أهلية خاصة بالامتداد. التحقق عند الشراء أكثر موثوقية دائمًا من Whois."],
                ["q" => "ما الفرق بين Whois وDNS؟", "a" => "يتعلق Whois بملكية النطاق: لمن يعود، ومنذ متى وإلى متى. أما DNS فيتعلق بالتوجيه، أي الوجهة التي يشير إليها هذا الاسم. استخدم أدوات DNS المخصصة لدينا لفحص السجلات."],
                ["q" => "هل تُدعم نطاقات .ir؟", "a" => "نعم. تأتي إجابات .ir من خادم Whois التابع لـ IRNIC؛ يختلف تنسيقها قليلًا عن الامتدادات الدولية، لكنها تحمل الحقائق الأساسية نفسها."],
                ["q" => "كيف أتحقق من خلو النطاق الذي أريد شراءه من سوابق سيئة؟", "a" => "قد يشير تاريخ تسجيل قديم جدًا وكثرة تغييرات خوادم الأسماء إلى نطاق سبق استخدامه. قبل الشراء، ابحث عن الاسم في Google وInternet Archive لتعرف الغرض الذي استُخدم من أجله سابقًا."],
            ],
        ],
    ],

    "ip" => [
        "fa" => [
            "intro" => "هر دستگاهی که به اینترنت وصل می‌شود یک آدرس IP دارد؛ همان چیزی که سایت‌ها، سرورها و سرویس‌های امنیتی با آن شما را می‌شناسند. این ابزار آدرس IP یا نام دامنه را می‌گیرد و کشور، استان، شهر، منطقه‌ی زمانی، ارائه‌دهنده‌ی اینترنت (ISP)، شماره‌ی شبکه (ASN) و نوع اتصال را نشان می‌دهد. مهم‌ترین نکته‌ای که باید بدانید این است که موقعیت جغرافیایی IP از روی محل ثبت آن بلوک IP توسط ارائه‌دهنده به دست می‌آید، نه از GPS دستگاه شما؛ بنابراین کشور تقریباً همیشه درست است ولی شهر می‌تواند شهر مرکز مخابراتی یا دیتاسنتر ارائه‌دهنده باشد، نه شهر خودتان.",
            "steps" => [
                "برای دیدن IP خودتان کافی است وارد صفحه شوید — بررسی به‌صورت خودکار انجام می‌شود.",
                "برای بررسی آدرس دیگری، IP نسخه‌ی ۴ یا ۶ را در کادر بنویسید؛ می‌توانید به‌جای IP نام دامنه هم بدهید تا اول به IP تبدیل شود.",
                "دکمه‌ی بررسی را بزنید و کارت نتیجه را ببینید: پرچم و کشور، نقشه، ساعت محلی و جدول کامل مشخصات.",
                "با دکمه‌ی کپی، آدرس IP یا شماره‌ی ASN را برای تیکت پشتیبانی یا تنظیم فایروال بردارید.",
            ],
            "faq" => [
                ["q" => "موقعیت جغرافیایی نمایش‌داده‌شده چقدر دقیق است؟", "a" => "کشور در عمل نزدیک به همیشه درست است. شهر دقت کمتری دارد چون از پایگاه‌داده‌ی ثبت بلوک‌های IP خوانده می‌شود، نه از موقعیت واقعی دستگاه. اگر اینترنت شما از یک ارائه‌دهنده‌ی سراسری می‌آید، ممکن است شهر مرکز آن ارائه‌دهنده نمایش داده شود."],
                ["q" => "چرا شهر من اشتباه نشان داده می‌شود؟", "a" => "سه دلیل رایج دارد: اینترنت موبایل که ترافیک را از یک نقطه‌ی مرکزی خارج می‌کند، استفاده از VPN یا پروکسی، و بلوک IP تازه‌ای که هنوز در پایگاه‌داده‌های ژئو به‌روزرسانی نشده است. هیچ‌کدام نشانه‌ی مشکل در اتصال شما نیست."],
                ["q" => "برچسب دیتاسنتر یا پروکسی یعنی چه؟", "a" => "یعنی این IP متعلق به یک شرکت میزبانی یا سرویس VPN است، نه یک خط اینترنت خانگی. سایت‌های فروشگاهی و درگاه‌های پرداخت گاهی به این IP ها حساسیت بیشتری نشان می‌دهند و ممکن است تأیید بیشتری بخواهند."],
                ["q" => "ASN چیست و به چه دردی می‌خورد؟", "a" => "ASN شماره‌ی یکتای یک شبکه در اینترنت جهانی است؛ مثلاً کل بلوک‌های IP یک ارائه‌دهنده زیر یک ASN قرار می‌گیرند. برای تشخیص اینکه یک IP واقعاً متعلق به کدام شرکت است، ASN از نام ISP قابل‌اعتمادتر است."],
                ["q" => "با VPN، IP واقعی من دیده می‌شود؟", "a" => "این ابزار همان IP ای را می‌بیند که ترافیک شما با آن به اینترنت می‌رسد. اگر VPN فعال باشد، IP سرور VPN نمایش داده می‌شود. البته نشتی DNS یا WebRTC می‌تواند در جای دیگری آدرس واقعی را فاش کند؛ آن موضوع جداست."],
                ["q" => "تفاوت IPv4 و IPv6 در این بررسی چیست؟", "a" => "هر دو پشتیبانی می‌شوند. اگر دستگاه شما هم‌زمان IPv4 و IPv6 داشته باشد، نتیجه به این بستگی دارد که مرورگر با کدام‌یک به سایت وصل شده است؛ برای همین ممکن است در دو مرورگر دو آدرس متفاوت ببینید."],
                ["q" => "سرورنت آدرس IP مرا ذخیره می‌کند؟", "a" => "بررسی برای نمایش نتیجه انجام می‌شود و ما پروفایلی از IP بازدیدکنندگان این صفحه نمی‌سازیم. استفاده از ابزار رایگان است و نیازی به ثبت‌نام ندارد."],
                ["q" => "برای سرور خودم چطور IP ثابت بگیرم؟", "a" => "هر سرور مجازی یا اختصاصی سرورنت با IP اختصاصی و ثابت تحویل داده می‌شود و می‌توانید بین مکان‌های ایران و اروپا انتخاب کنید. برای دیدن پلن‌ها و مکان‌های موجود به بخش سرور ابری مراجعه کنید."],
            ],
        ],
        "en" => [
            "intro" => "Every device on the internet has an IP address — the identifier websites, servers and security systems use to recognise you. This tool takes an IP address or a domain name and shows the country, region, city, timezone, internet provider (ISP), network number (ASN) and connection type. One thing worth knowing up front: IP geolocation comes from where the provider registered that block of addresses, not from your device GPS. The country is almost always right, but the city may be the location of your provider exchange or datacenter rather than your own.",
            "steps" => [
                "To see your own IP, just open the page — the lookup runs automatically.",
                "To check a different address, type an IPv4 or IPv6 address into the box; you can also enter a domain name and it will be resolved to an IP first.",
                "Press the check button and read the result card: flag and country, map, local time and the full detail table.",
                "Use the copy buttons to grab the IP or ASN for a support ticket or a firewall rule.",
            ],
            "faq" => [
                ["q" => "How accurate is the location shown?", "a" => "The country is right in practice almost every time. The city is less reliable because it is read from IP registration databases rather than the actual position of the device. If your connection comes from a nationwide provider, you may see the city where that provider is headquartered."],
                ["q" => "Why is my city wrong?", "a" => "Three common reasons: mobile internet routes traffic out through a central point, a VPN or proxy is in the path, or the IP block is new and geolocation databases have not caught up. None of them means anything is wrong with your connection."],
                ["q" => "What does the datacenter or proxy tag mean?", "a" => "It means the address belongs to a hosting company or VPN service rather than a home line. Shops and payment gateways sometimes treat those addresses more cautiously and may ask for extra verification."],
                ["q" => "What is an ASN and why does it matter?", "a" => "An ASN is the unique number of a network on the global internet; all the IP blocks of one provider sit under it. To work out which company an address really belongs to, the ASN is more dependable than the ISP name."],
                ["q" => "Will my real IP show through a VPN?", "a" => "This tool sees the address your traffic actually arrives with. With a VPN active, that is the VPN server address. DNS or WebRTC leaks can expose the real one elsewhere, but that is a separate matter."],
                ["q" => "Does IPv4 or IPv6 change the result?", "a" => "Both are supported. If your device has IPv4 and IPv6 at the same time, the result depends on which one the browser used to reach us — which is why two browsers can show two different addresses."],
                ["q" => "Does ServerNet store my IP address?", "a" => "The lookup happens so the result can be shown, and we do not build a profile of the addresses that visit this page. The tool is free and needs no account."],
                ["q" => "How do I get a static IP for my own server?", "a" => "Every ServerNet virtual or dedicated server ships with its own static IP, and you can pick between locations in Iran and Europe. See the cloud server section for available plans and regions."],
            ],
        ],
        "tr" => [
            "intro" => "Internete baglanan her cihazin bir IP adresi vardir; web siteleri, sunucular ve guvenlik sistemleri sizi bu adresle taniyor. Bu arac bir IP adresini ya da alan adini alir ve ulke, bolge, sehir, saat dilimi, internet saglayici (ISP), ag numarasi (ASN) ve baglanti turunu gosterir. Bastan bilinmesi gereken sey su: IP konumu, o adres blogunun saglayici tarafindan kaydedildigi yerden gelir, cihazinizin GPS bilgisinden degil. Ulke neredeyse her zaman dogrudur ama sehir, sizin sehriniz yerine saglayicinin santral veya veri merkezi sehri olabilir.",
            "steps" => [
                "Kendi IP adresinizi gormek icin sayfayi acmaniz yeterli — sorgu otomatik calisir.",
                "Baska bir adresi kontrol etmek icin kutuya IPv4 veya IPv6 adresi yazin; IP yerine alan adi da girebilirsiniz, once IP adresine cozumlenir.",
                "Sorgula dugmesine basin ve sonuc kartini okuyun: bayrak ve ulke, harita, yerel saat ve tam detay tablosu.",
                "Kopyala dugmeleriyle IP adresini veya ASN numarasini destek talebi ya da guvenlik duvari kurali icin alin.",
            ],
            "faq" => [
                ["q" => "Gosterilen konum ne kadar dogru?", "a" => "Ulke pratikte neredeyse her zaman dogrudur. Sehir daha az guvenilirdir cunku cihazin gercek konumundan degil, IP kayit veritabanlarindan okunur. Baglantiniz ulke capinda bir saglayicidan geliyorsa o saglayicinin merkez sehrini gorebilirsiniz."],
                ["q" => "Sehrim neden yanlis gorunuyor?", "a" => "Uc yaygin nedeni var: mobil internetin trafigi merkezi bir noktadan cikarmasi, yolda bir VPN veya proxy bulunmasi ve IP blogunun yeni olup konum veritabanlarina henuz islenmemis olmasi. Hicbiri baglantinizda sorun oldugu anlamina gelmez."],
                ["q" => "Veri merkezi veya proxy etiketi ne demek?", "a" => "Bu adresin ev aboneligine degil, bir barindirma sirketine veya VPN hizmetine ait oldugu anlamina gelir. Magazalar ve odeme saglayicilari bu adreslere bazen daha temkinli yaklasir ve ek dogrulama isteyebilir."],
                ["q" => "ASN nedir, neden onemli?", "a" => "ASN, kuresel internette bir agin benzersiz numarasidir; bir saglayicinin tum IP bloklari onun altinda toplanir. Bir adresin gercekte hangi sirkete ait oldugunu anlamak icin ASN, ISP adindan daha guvenilirdir."],
                ["q" => "VPN kullanirken gercek IP adresim gorunur mu?", "a" => "Bu arac trafiginizin geldigi adresi gorur. VPN acikken bu, VPN sunucusunun adresidir. DNS veya WebRTC sizintilari gercek adresi baska bir yerde aciga cikarabilir, ama o ayri bir konudur."],
                ["q" => "IPv4 ile IPv6 sonucu degistirir mi?", "a" => "Ikisi de desteklenir. Cihazinizda ayni anda IPv4 ve IPv6 varsa sonuc, tarayicinin bize hangisiyle ulastigina baglidir — bu yuzden iki tarayicida iki farkli adres gorebilirsiniz."],
                ["q" => "ServerNet IP adresimi saklar mi?", "a" => "Sorgu yalnizca sonucu gosterebilmek icin yapilir ve bu sayfayi ziyaret eden adreslerden profil olusturmayiz. Arac ucretsizdir ve hesap gerektirmez."],
                ["q" => "Kendi sunucum icin sabit IP nasil alirim?", "a" => "Her ServerNet sanal veya adanmis sunucusu kendi sabit IP adresiyle teslim edilir ve Iran ile Avrupa lokasyonlari arasinda secim yapabilirsiniz. Mevcut planlar ve bolgeler icin bulut sunucu bolumune bakin."],
            ],
        ],
        "ru" => [
            "intro" => "У каждого устройства в интернете есть IP-адрес — идентификатор, по которому вас распознают сайты, серверы и системы безопасности. Этот инструмент принимает IP-адрес или доменное имя и показывает страну, регион, город, часовой пояс, интернет-провайдера (ISP), номер сети (ASN) и тип подключения. Важно понимать: геолокация IP основана на месте регистрации блока адресов провайдером, а не на данных GPS вашего устройства. Страна почти всегда определяется верно, но вместо вашего города может отображаться город, где расположен узел связи или дата-центр провайдера.",
            "steps" => [
                "Чтобы узнать свой IP-адрес, просто откройте страницу — проверка выполняется автоматически.",
                "Чтобы проверить другой адрес, введите в поле адрес IPv4 или IPv6. Можно также указать доменное имя, которое сначала будет преобразовано в IP-адрес.",
                "Нажмите кнопку проверки и изучите карточку результата: флаг и страна, карта, местное время и таблица всех сведений.",
                "С помощью кнопок копирования скопируйте IP или ASN для обращения в поддержку или правила межсетевого экрана.",
            ],
            "faq" => [
                ["q" => "Насколько точно определяется местоположение?", "a" => "На практике страна определяется правильно почти всегда. Город определяется менее точно, поскольку данные берутся из реестров IP-адресов, а не фактического местоположения устройства. Если вы пользуетесь общенациональным провайдером, может отображаться город его головного офиса."],
                ["q" => "Почему отображается неправильный город?", "a" => "Три распространённые причины: мобильная сеть направляет трафик через центральный узел, на маршруте используется VPN или прокси либо блок IP-адресов новый и базы геолокации ещё не обновились. Ни одна из этих причин не означает неисправность подключения."],
                ["q" => "Что означает метка дата-центра или прокси?", "a" => "Она означает, что адрес относится к хостинговой компании или VPN-сервису, а не к домашнему подключению. Интернет-магазины и платёжные шлюзы иногда относятся к таким адресам с большей осторожностью и могут запросить дополнительную проверку."],
                ["q" => "Что такое ASN и почему он важен?", "a" => "ASN — уникальный номер сети в глобальном интернете, под которым объединены блоки IP-адресов одного провайдера. Чтобы определить, какой компании действительно принадлежит адрес, ASN надёжнее названия ISP."],
                ["q" => "Будет ли виден мой реальный IP-адрес при использовании VPN?", "a" => "Этот инструмент видит адрес, с которого фактически поступает ваш трафик. При активном VPN это адрес VPN-сервера. Утечки DNS или WebRTC могут раскрывать реальный адрес в другом месте, но это отдельный вопрос."],
                ["q" => "Влияет ли IPv4 или IPv6 на результат?", "a" => "Обе версии поддерживаются. Если на устройстве одновременно есть IPv4 и IPv6, результат зависит от того, какой адрес браузер использовал для подключения к нам. Поэтому два браузера могут показывать два разных адреса."],
                ["q" => "Хранит ли ServerNet мой IP-адрес?", "a" => "Проверка выполняется для показа результата; мы не составляем профили по адресам посетителей этой страницы. Инструмент бесплатный и не требует учётной записи."],
                ["q" => "Как получить статический IP-адрес для своего сервера?", "a" => "Каждый виртуальный или выделенный сервер ServerNet предоставляется с собственным статическим IP-адресом, а расположение можно выбрать в Иране или Европе. Доступные тарифы и регионы представлены в разделе облачных серверов."],
            ],
        ],
        "az" => [
            "intro" => "İnternetə qoşulan hər cihazın IP ünvanı var — veb-saytlar, serverlər və təhlükəsizlik sistemləri sizi bu identifikatorla tanıyırlar. Bu alət IP ünvanını və ya domen adını qəbul edir və ölkəni, regionu, şəhəri, saat qurşağını, internet provayderini (ISP), şəbəkə nömrəsini (ASN) və bağlantı növünü göstərir. Əvvəlcədən bilmək vacibdir: IP geolokasiyası cihazınızın GPS məlumatından deyil, provayderin ünvan blokunu harada qeydiyyata almasından müəyyənləşir. Ölkə demək olar ki, həmişə düzgün göstərilir, amma şəhər sizin şəhəriniz deyil, provayderin rabitə qovşağının və ya data mərkəzinin yerləşdiyi şəhər ola bilər.",
            "steps" => [
                "Öz IP ünvanınızı görmək üçün səhifəni açın — sorğu avtomatik icra olunur.",
                "Başqa ünvanı yoxlamaq üçün xanaya IPv4 və ya IPv6 ünvanı yazın; domen adı da daxil edə bilərsiniz, əvvəlcə IP ünvanına çevriləcək.",
                "Yoxlama düyməsini basın və nəticə kartına baxın: bayraq və ölkə, xəritə, yerli vaxt və tam məlumat cədvəli.",
                "Dəstək sorğusunda və ya şəbəkə ekranı qaydasında istifadə etmək üçün kopyalama düymələri ilə IP-ni və ya ASN-i götürün.",
            ],
            "faq" => [
                ["q" => "Göstərilən məkan nə qədər dəqiqdir?", "a" => "Təcrübədə ölkə demək olar ki, həmişə düzgün göstərilir. Şəhər daha az dəqiqdir, çünki məlumat cihazın həqiqi yerindən deyil, IP qeydiyyatı bazalarından oxunur. Ölkə üzrə xidmət göstərən provayderdən istifadə edirsinizsə, onun baş ofisinin yerləşdiyi şəhəri görə bilərsiniz."],
                ["q" => "Şəhərim niyə səhv göstərilir?", "a" => "Üç yayılmış səbəb var: mobil internet trafiki mərkəzi qovşaqdan çıxarır, marşrutda VPN və ya proksi var, yaxud IP bloku yenidir və geolokasiya bazaları hələ yenilənməyib. Bunların heç biri bağlantınızda nasazlıq demək deyil."],
                ["q" => "Data mərkəzi və ya proksi etiketi nə deməkdir?", "a" => "Bu, ünvanın ev bağlantısına deyil, hostinq şirkətinə və ya VPN xidmətinə məxsus olduğunu bildirir. Mağazalar və ödəniş şlüzləri bəzən belə ünvanlara daha ehtiyatla yanaşır və əlavə yoxlama tələb edə bilərlər."],
                ["q" => "ASN nədir və nə üçün vacibdir?", "a" => "ASN qlobal internetdə şəbəkənin unikal nömrəsidir; bir provayderin bütün IP blokları onun altında toplanır. Ünvanın həqiqətən hansı şirkətə məxsus olduğunu müəyyənləşdirmək üçün ASN, ISP adından daha etibarlıdır."],
                ["q" => "VPN istifadə edərkən həqiqi IP ünvanım görünəcəkmi?", "a" => "Bu alət trafikinizin faktiki gəldiyi ünvanı görür. VPN aktivdirsə, bu, VPN serverinin ünvanıdır. DNS və ya WebRTC sızmaları həqiqi ünvanı başqa yerdə üzə çıxara bilər, amma bu ayrıca məsələdir."],
                ["q" => "IPv4 və ya IPv6 nəticəni dəyişirmi?", "a" => "Hər ikisi dəstəklənir. Cihazınızda həm IPv4, həm də IPv6 varsa, nəticə brauzerin bizə hansı ünvanla qoşulmasından asılıdır. Buna görə iki brauzerdə iki fərqli ünvan görünə bilər."],
                ["q" => "ServerNet mənim IP ünvanımı saxlayırmı?", "a" => "Sorğu nəticəni göstərmək üçün icra edilir; bu səhifəyə daxil olan ünvanlardan profil yaratmırıq. Alət pulsuzdur və hesab tələb etmir."],
                ["q" => "Öz serverim üçün statik IP ünvanını necə əldə edim?", "a" => "Hər ServerNet virtual və ya ayrılmış serveri öz statik IP ünvanı ilə təqdim edilir; İran və Avropadakı məkanlar arasında seçim edə bilərsiniz. Mövcud planlar və regionlar üçün bulud serverləri bölməsinə baxın."],
            ],
        ],
        "fr" => [
            "intro" => "Chaque appareil connecté à Internet possède une adresse IP : c’est l’identifiant que les sites, les serveurs et les systèmes de sécurité utilisent pour vous reconnaître. Cet outil accepte une adresse IP ou un nom de domaine et affiche le pays, la région, la ville, le fuseau horaire, le fournisseur d’accès Internet (ISP), le numéro de réseau (ASN) et le type de connexion. Il faut savoir que la géolocalisation IP repose sur le lieu d’enregistrement du bloc d’adresses par le fournisseur, et non sur le GPS de l’appareil. Le pays est presque toujours correct, mais la ville affichée peut être celle du nœud de réseau ou du centre de données du fournisseur plutôt que la vôtre.",
            "steps" => [
                "Pour connaître votre propre adresse IP, ouvrez simplement la page : la recherche se lance automatiquement.",
                "Pour vérifier une autre adresse, saisissez une adresse IPv4 ou IPv6 dans le champ ; vous pouvez aussi saisir un nom de domaine, qui sera d’abord résolu en adresse IP.",
                "Appuyez sur le bouton de vérification et consultez la fiche de résultat : drapeau et pays, carte, heure locale et tableau des informations détaillées.",
                "Utilisez les boutons de copie pour récupérer l’adresse IP ou l’ASN, par exemple pour une demande d’assistance ou une règle de pare-feu.",
            ],
            "faq" => [
                ["q" => "Quelle est la précision de la localisation affichée ?", "a" => "En pratique, le pays est presque toujours exact. La ville est moins fiable, car elle provient de bases d’enregistrement des adresses IP et non de la position réelle de l’appareil. Si votre connexion passe par un fournisseur national, la ville affichée peut être celle de son siège."],
                ["q" => "Pourquoi la ville indiquée n’est-elle pas la mienne ?", "a" => "Trois raisons fréquentes : le réseau mobile fait transiter le trafic par un point central, un VPN ou un proxy intervient, ou le bloc IP est récent et les bases de géolocalisation n’ont pas encore été mises à jour. Aucune ne signifie que votre connexion présente un problème."],
                ["q" => "Que signifie la mention centre de données ou proxy ?", "a" => "Elle indique que l’adresse appartient à un hébergeur ou à un service VPN, plutôt qu’à une connexion résidentielle. Les boutiques et services de paiement traitent parfois ces adresses avec davantage de prudence et peuvent demander une vérification supplémentaire."],
                ["q" => "Qu’est-ce qu’un ASN et pourquoi est-il important ?", "a" => "Un ASN est le numéro unique d’un réseau sur Internet ; il regroupe tous les blocs IP d’un fournisseur. Pour savoir à quelle entreprise appartient réellement une adresse, l’ASN est plus fiable que le nom du fournisseur d’accès (ISP)."],
                ["q" => "Mon adresse IP réelle est-elle visible lorsque j’utilise un VPN ?", "a" => "Cet outil voit l’adresse avec laquelle votre trafic arrive effectivement. Si un VPN est actif, il s’agit de l’adresse du serveur VPN. Des fuites DNS ou WebRTC peuvent révéler l’adresse réelle ailleurs, mais c’est une question distincte."],
                ["q" => "IPv4 ou IPv6 : est-ce que cela change le résultat ?", "a" => "Les deux sont pris en charge. Si votre appareil utilise à la fois IPv4 et IPv6, le résultat dépend de l’adresse utilisée par le navigateur pour nous joindre. C’est pourquoi deux navigateurs peuvent afficher deux adresses différentes."],
                ["q" => "ServerNet conserve-t-il mon adresse IP ?", "a" => "La recherche est effectuée pour afficher le résultat ; nous ne constituons pas de profil à partir des adresses des visiteurs de cette page. L’outil est gratuit et ne nécessite aucun compte."],
                ["q" => "Comment obtenir une adresse IP fixe pour mon serveur ?", "a" => "Chaque serveur virtuel ou dédié ServerNet est livré avec sa propre adresse IP fixe et vous pouvez choisir entre des emplacements en Iran et en Europe. Consultez la rubrique des serveurs cloud pour connaître les offres et régions disponibles."],
            ],
        ],
        "ar" => [
            "intro" => "لكل جهاز متصل بالإنترنت عنوان IP؛ وهو المعرّف الذي تستخدمه المواقع والخوادم وأنظمة الأمان للتعرف عليك. تستقبل هذه الأداة عنوان IP أو اسم نطاق وتعرض البلد والمنطقة والمدينة والمنطقة الزمنية ومزود الإنترنت (ISP) ورقم الشبكة (ASN) ونوع الاتصال. من المهم معرفة أن تحديد الموقع الجغرافي لعنوان IP يعتمد على مكان تسجيل كتلة العناوين لدى المزود، لا على بيانات GPS لجهازك. يكون البلد صحيحًا في معظم الحالات، لكن المدينة قد تكون موقع نقطة الاتصال أو مركز بيانات المزود بدلًا من مدينتك.",
            "steps" => [
                "لمعرفة عنوان IP الخاص بك، افتح الصفحة فقط؛ يُجرى الاستعلام تلقائيًا.",
                "للتحقق من عنوان آخر، أدخل عنوان IPv4 أو IPv6 في الحقل. يمكنك أيضًا إدخال اسم نطاق، وسيُحل أولًا إلى عنوان IP.",
                "اضغط زر التحقق واقرأ بطاقة النتيجة: العلم والبلد والخريطة والوقت المحلي وجدول التفاصيل الكامل.",
                "استخدم أزرار النسخ للحصول على عنوان IP أو رقم ASN لاستخدامه في طلب دعم أو قاعدة جدار حماية.",
            ],
            "faq" => [
                ["q" => "ما مدى دقة الموقع المعروض؟", "a" => "يكون البلد صحيحًا عمليًا في معظم الحالات. أما المدينة فهي أقل موثوقية لأن المعلومات مستمدة من قواعد بيانات تسجيل عناوين IP وليست من الموقع الفعلي للجهاز. إذا كان اتصالك عبر مزود يعمل على المستوى الوطني، فقد تظهر مدينة مقر ذلك المزود."],
                ["q" => "لماذا تظهر مدينتي بصورة غير صحيحة؟", "a" => "هناك ثلاثة أسباب شائعة: مرور حركة الإنترنت عبر نقطة مركزية في شبكة الهاتف المحمول، أو وجود VPN أو وكيل على المسار، أو حداثة كتلة عناوين IP وعدم تحديث قواعد تحديد الموقع بعد. لا يعني أي من ذلك وجود مشكلة في اتصالك."],
                ["q" => "ماذا تعني علامة مركز البيانات أو الوكيل؟", "a" => "تعني أن العنوان تابع لشركة استضافة أو خدمة VPN وليس لاتصال منزلي. تتعامل المتاجر وبوابات الدفع أحيانًا مع هذه العناوين بحذر أكبر وقد تطلب تحققًا إضافيًا."],
                ["q" => "ما رقم ASN ولماذا هو مهم؟", "a" => "رقم ASN هو معرّف فريد لشبكة على الإنترنت العالمي، تندرج تحته جميع كتل عناوين IP التابعة لمزود واحد. لمعرفة الشركة التي ينتمي إليها العنوان فعليًا، يكون ASN أكثر موثوقية من اسم مزود الإنترنت (ISP)."],
                ["q" => "هل سيظهر عنوان IP الحقيقي عند استخدام VPN؟", "a" => "ترى هذه الأداة العنوان الذي تصل منه حركة بياناتك فعليًا. عند تشغيل VPN يكون هذا عنوان خادم VPN. قد تكشف تسريبات DNS أو WebRTC العنوان الحقيقي في موضع آخر، لكن ذلك موضوع منفصل."],
                ["q" => "هل يؤثر IPv4 أو IPv6 في النتيجة؟", "a" => "كلاهما مدعوم. إذا كان جهازك يستخدم IPv4 وIPv6 في الوقت نفسه، فإن النتيجة تعتمد على العنوان الذي استخدمه المتصفح للوصول إلينا، ولهذا قد يعرض متصفحان عنوانين مختلفين."],
                ["q" => "هل تحتفظ ServerNet بعنوان IP الخاص بي؟", "a" => "يُجرى الاستعلام لعرض النتيجة، ولا ننشئ ملفات تعريف لعناوين زوار هذه الصفحة. الأداة مجانية ولا تتطلب حسابًا."],
                ["q" => "كيف أحصل على عنوان IP ثابت لخادمي؟", "a" => "يأتي كل خادم افتراضي أو مخصص من ServerNet بعنوان IP ثابت خاص به، ويمكنك الاختيار بين المواقع في إيران وأوروبا. راجع قسم الخوادم السحابية للاطلاع على الباقات والمناطق المتاحة."],
            ],
        ],
    ],

    "speedtest" => [
        "fa" => [
            "intro" => "این تست سرعت، اتصال شما را تا دیتاسنتر سرورنت در اروپا می‌سنجد — یعنی همان مسیر بین‌المللی که بیشتر سایت‌ها و سرویس‌های خارجی از آن می‌آیند. سه عدد می‌گیرید: پینگ (تاخیر رفت‌وبرگشت)، جیتر (نوسان همان تاخیر — برای تماس تصویری و بازی مهم‌تر از خود پینگ) و سرعت واقعی دانلود و آپلود. برخلاف بعضی تست‌ها که به نزدیک‌ترین سرور شهر خودتان وصل می‌شوند و عدد خوش‌بینانه می‌دهند، این عدد همان چیزی است که هنگام کار با سایت‌های خارجی واقعا تجربه می‌کنید.",
            "steps" => [
                "روی دکمه‌ی شروع تست بزنید — نیازی به هیچ ورودی‌ای نیست.",
                "چند ثانیه صبر کنید: اول پینگ و جیتر، بعد دانلود و در آخر آپلود سنجیده می‌شود.",
                "برای نتیجه‌ی دقیق‌تر، دانلودهای دیگر را متوقف کنید و اگر روی وای‌فای هستید یک بار هم با کابل امتحان کنید.",
                "اعداد را با بسته‌ی اینترنتی که خریده‌اید مقایسه کنید؛ اختلاف زیاد یعنی وقت پیگیری از اپراتور است.",
            ],
            "faq" => [
                ["q" => "چرا عدد این تست با speedtest فرق دارد؟", "a" => "تست‌های معروف معمولا به نزدیک‌ترین سرور در شهر خودتان وصل می‌شوند و عدد داخلی را نشان می‌دهند. این تست مسیر بین‌الملل را می‌سنجد که تقریبا همیشه کندتر است — و همان است که هنگام باز کردن سایت‌های خارجی حس می‌کنید."],
                ["q" => "جیتر چیست و چرا مهم است؟", "a" => "نوسان پینگ بین بسته‌های متوالی. برای تماس تصویری، VoIP و بازی آنلاین، جیتر بالا از پینگ بالا آزاردهنده‌تر است چون صدا و تصویر را می‌بُرد."],
                ["q" => "چه عددی برای مسیر بین‌الملل خوب است؟", "a" => "از ایران، پینگ ۸۰ تا ۱۵۰ میلی‌ثانیه تا اروپا طبیعی است. دانلود بالای ۲۰ مگابیت برای کار روزمره راحت است؛ آپلود معمولا خیلی کمتر از دانلود است و همین طبیعی است."],
                ["q" => "چرا هر بار عدد کمی فرق می‌کند؟", "a" => "سرعت لحظه‌ای به شلوغی شبکه‌ی اپراتور و مسیر بستگی دارد. دو سه بار در ساعت‌های مختلف تست بگیرید و به میانگین نگاه کنید، نه یک اجرا."],
            ],
        ],
        "en" => [
            "intro" => "This speed test measures your connection to the ServerNet datacenter in Europe — the same international route most foreign sites and services travel. You get three numbers: ping (round-trip delay), jitter (the variation of that delay — more important than ping itself for video calls and gaming) and your real download and upload speeds. Unlike tests that connect to the nearest server in your own city and produce optimistic numbers, this one shows what you actually experience with foreign sites.",
            "steps" => [
                "Press the start button — no input needed.",
                "Wait a few seconds: ping and jitter first, then download, then upload.",
                "For accuracy, pause other downloads and try once over a cable if you are on Wi-Fi.",
                "Compare the numbers with the plan you pay for; a big gap is worth raising with your ISP.",
            ],
            "faq" => [
                ["q" => "Why does this differ from speedtest?", "a" => "Popular tests usually connect to the nearest server in your city, showing the domestic number. This test measures the international route, which is almost always slower — and is what you feel on foreign sites."],
                ["q" => "What is jitter and why does it matter?", "a" => "The variation of ping between consecutive packets. For video calls, VoIP and online gaming, high jitter is more disruptive than high ping."],
                ["q" => "What is a good number for an international route?", "a" => "From Iran, 80-150ms ping to Europe is normal. Download above 20 Mbps is comfortable for daily work; upload is usually much lower than download by design."],
                ["q" => "Why does the number change between runs?", "a" => "Momentary speed depends on your ISP's load and the route. Run it a few times at different hours and look at the average, not one run."],
            ],
        ],
        "tr" => [
            "intro" => "Bu hiz testi baglantinizi ServerNet in Avrupa daki veri merkezine kadar olcer — cogu yabanci sitenin geldigi uluslararasi rota. Uc sayi alirsiniz: ping, jitter ve gercek indirme/yukleme hizi. Sehrinizdeki en yakin sunucuya baglanan testlerin aksine, bu sayi yabanci sitelerde gercekten yasadiginizdir.",
            "steps" => [
                "Baslat dugmesine basin — girdi gerekmez.",
                "Birkac saniye bekleyin: once ping ve jitter, sonra indirme, en son yukleme.",
                "Dogruluk icin diger indirmeleri durdurun; Wi-Fi kullaniyorsaniz bir kez de kabloyla deneyin.",
                "Sayilari satin aldiginiz paketle karsilastirin; buyuk fark operatorle konusmaya deger.",
            ],
            "faq" => [
                ["q" => "Neden speedtest ile farkli cikiyor?", "a" => "Populer testler genellikle sehrinizdeki en yakin sunucuya baglanir. Bu test neredeyse her zaman daha yavas olan uluslararasi rotayi olcer."],
                ["q" => "Jitter nedir?", "a" => "Ardisik paketler arasindaki ping dalgalanmasi. Gorusme ve oyun icin yuksek jitter, yuksek pingden daha rahatsiz edicidir."],
                ["q" => "Uluslararasi rota icin iyi sayi nedir?", "a" => "Iran dan Avrupa ya 80-150ms ping normaldir. 20 Mbps ustu indirme gunluk is icin rahattir."],
                ["q" => "Sayi neden her calistirmada degisiyor?", "a" => "Anlik hiz, operator yogunluguna baglidir. Farkli saatlerde birkac kez test edip ortalamaya bakin."],
            ],
        ],
        "ru" => [
            "intro" => "Этот тест скорости измеряет ваше соединение с дата-центром ServerNet в Европе — международный маршрут, по которому доступны многие зарубежные сайты и сервисы. Вы получите три показателя: пинг (время прохождения сигнала туда и обратно), джиттер (колебания этой задержки, более важные для видеозвонков и игр, чем сам пинг) и фактическую скорость скачивания и отправки данных. В отличие от тестов, подключающихся к ближайшему серверу в вашем городе и показывающих оптимистичные цифры, этот тест отражает реальные условия работы с зарубежными сайтами.",
            "steps" => [
                "Нажмите кнопку запуска — ничего вводить не нужно.",
                "Подождите несколько секунд: сначала измеряются пинг и джиттер, затем скорость скачивания и отправки данных.",
                "Для более точного результата приостановите другие загрузки и, если вы пользуетесь Wi-Fi, попробуйте также подключение по кабелю.",
                "Сравните полученные значения с оплаченным тарифом; существенную разницу стоит обсудить с интернет-провайдером.",
            ],
            "faq" => [
                ["q" => "Почему результат отличается от speedtest?", "a" => "Популярные тесты обычно подключаются к ближайшему серверу в вашем городе и показывают скорость внутри страны. Этот тест измеряет международный маршрут, который почти всегда медленнее; именно эту разницу вы ощущаете при работе с зарубежными сайтами."],
                ["q" => "Что такое джиттер и почему он важен?", "a" => "Это колебания пинга между последовательными пакетами. Для видеозвонков, VoIP и онлайн-игр большой джиттер мешает сильнее, чем высокий пинг."],
                ["q" => "Какие показатели хороши для международного маршрута?", "a" => "Из Ирана до Европы пинг 80-150 мс считается нормальным. Скорость скачивания выше 20 Мбит/с комфортна для повседневной работы; скорость отправки обычно значительно ниже скорости скачивания в силу особенностей подключения."],
                ["q" => "Почему показатели меняются от запуска к запуску?", "a" => "Скорость в конкретный момент зависит от нагрузки на сеть провайдера и маршрута. Проведите тест несколько раз в разное время и ориентируйтесь на среднее значение, а не на единичный результат."],
            ],
        ],
        "az" => [
            "intro" => "Bu sürət testi ServerNet-in Avropadakı data mərkəzinə bağlantınızı ölçür — əksər xarici sayt və xidmətlərə gedən həmin beynəlxalq marşrutu. Üç göstərici əldə edirsiniz: ping (gediş-gəliş gecikməsi), jitter (həmin gecikmənin dəyişməsi — videozəng və oyun üçün pingin özündən daha vacibdir) və faktiki endirmə və yükləmə sürətləriniz. Şəhərinizdəki ən yaxın serverə qoşularaq nikbin göstəricilər verən testlərdən fərqli olaraq, bu test xarici saytlarda həqiqətən yaşadığınız vəziyyəti göstərir.",
            "steps" => [
                "Başlat düyməsini basın — heç nə daxil etməyə ehtiyac yoxdur.",
                "Bir neçə saniyə gözləyin: əvvəl ping və jitter, sonra endirmə və sonda yükləmə ölçülür.",
                "Daha dəqiq nəticə üçün digər endirmələri dayandırın; Wi-Fi istifadə edirsinizsə, bir dəfə də kabel ilə yoxlayın.",
                "Göstəriciləri ödəniş etdiyiniz internet paketi ilə müqayisə edin; böyük fərq varsa, provayderinizə müraciət etməyə dəyər.",
            ],
            "faq" => [
                ["q" => "Nəticə niyə speedtest-dən fərqlənir?", "a" => "Məşhur testlər adətən şəhərinizdəki ən yaxın serverə qoşulur və ölkədaxili sürəti göstərir. Bu test isə demək olar ki, həmişə daha yavaş olan beynəlxalq marşrutu ölçür — xarici saytlarda məhz bunu hiss edirsiniz."],
                ["q" => "Jitter nədir və niyə vacibdir?", "a" => "Ardıcıl paketlər arasında pingin dəyişməsidir. Videozənglər, VoIP və onlayn oyunlarda yüksək jitter, yüksək pingdən daha çox mane olur."],
                ["q" => "Beynəlxalq marşrut üçün hansı göstəricilər yaxşıdır?", "a" => "İrandan Avropaya 80-150 ms ping normaldır. 20 Mbps-dən yüksək endirmə sürəti gündəlik iş üçün rahatdır; bağlantının quruluşuna görə yükləmə sürəti adətən endirmə sürətindən xeyli aşağı olur."],
                ["q" => "Nəticə niyə hər testdə dəyişir?", "a" => "Ani sürət provayderinizin şəbəkə yükündən və marşrutdan asılıdır. Müxtəlif saatlarda bir neçə dəfə test aparın və tək nəticəyə deyil, orta göstəriciyə baxın."],
            ],
        ],
        "fr" => [
            "intro" => "Ce test de débit mesure votre connexion au centre de données européen de ServerNet, sur la route internationale qu’empruntent la plupart des sites et services étrangers. Vous obtenez trois indicateurs : le ping (temps aller-retour), la gigue ou jitter (variation de ce délai, plus importante que le ping lui-même pour les appels vidéo et les jeux) et vos débits réels de téléchargement et d’envoi. Contrairement aux tests qui se connectent au serveur le plus proche dans votre ville et donnent des résultats optimistes, celui-ci reflète votre expérience réelle des sites étrangers.",
            "steps" => [
                "Appuyez sur le bouton de démarrage : aucune saisie n’est nécessaire.",
                "Attendez quelques secondes : le ping et la gigue sont mesurés d’abord, puis le débit descendant et enfin le débit montant.",
                "Pour un résultat plus précis, suspendez les autres téléchargements et, si vous utilisez le Wi-Fi, faites aussi un essai par câble.",
                "Comparez les résultats à votre forfait Internet ; un écart important mérite d’être signalé à votre fournisseur d’accès.",
            ],
            "faq" => [
                ["q" => "Pourquoi le résultat diffère-t-il de celui de speedtest ?", "a" => "Les tests les plus connus se connectent généralement au serveur le plus proche dans votre ville et affichent un débit national. Celui-ci mesure la route internationale, presque toujours plus lente : c’est cette différence que vous ressentez sur les sites étrangers."],
                ["q" => "Qu’est-ce que la gigue et pourquoi est-elle importante ?", "a" => "C’est la variation du ping entre des paquets consécutifs. Pour les appels vidéo, la VoIP et les jeux en ligne, une gigue élevée est plus gênante qu’un ping élevé."],
                ["q" => "Quelles valeurs sont satisfaisantes sur une route internationale ?", "a" => "Depuis l’Iran vers l’Europe, un ping de 80-150 ms est normal. Un débit descendant supérieur à 20 Mbit/s est confortable au quotidien ; le débit montant est généralement bien inférieur au débit descendant par conception."],
                ["q" => "Pourquoi les chiffres changent-ils d’un test à l’autre ?", "a" => "Le débit instantané dépend de la charge du réseau de votre fournisseur et de la route empruntée. Faites plusieurs tests à des heures différentes et examinez la moyenne plutôt qu’un seul résultat."],
            ],
        ],
        "ar" => [
            "intro" => "يقيس اختبار السرعة هذا اتصالك بمركز بيانات ServerNet في أوروبا، أي المسار الدولي الذي تمر عبره معظم المواقع والخدمات الخارجية. تحصل على ثلاثة مؤشرات: زمن الاستجابة ping (مدة الذهاب والعودة)، والتذبذب jitter (تفاوت زمن الاستجابة، وهو أهم من زمن الاستجابة نفسه لمكالمات الفيديو والألعاب)، وسرعة التنزيل والرفع الفعلية. بخلاف الاختبارات التي تتصل بأقرب خادم في مدينتك وتعرض أرقامًا متفائلة، يعكس هذا الاختبار تجربتك الفعلية مع المواقع الخارجية.",
            "steps" => [
                "اضغط زر البدء؛ لا حاجة إلى إدخال أي بيانات.",
                "انتظر بضع ثوانٍ: يُقاس زمن الاستجابة والتذبذب أولًا، ثم التنزيل، وأخيرًا الرفع.",
                "لنتيجة أدق، أوقف عمليات التنزيل الأخرى مؤقتًا، وإذا كنت تستخدم Wi-Fi فجرب الاتصال بكابل أيضًا.",
                "قارن الأرقام بباقة الإنترنت التي تدفع ثمنها؛ إذا كان الفرق كبيرًا، فمن المفيد مراجعة مزود الإنترنت.",
            ],
            "faq" => [
                ["q" => "لماذا تختلف النتيجة عن speedtest؟", "a" => "تتصل الاختبارات الشائعة عادةً بأقرب خادم في مدينتك وتعرض السرعة داخل البلد. أما هذا الاختبار فيقيس المسار الدولي الذي يكون أبطأ في معظم الأحيان، وهو ما تلاحظه عند استخدام المواقع الخارجية."],
                ["q" => "ما التذبذب jitter ولماذا هو مهم؟", "a" => "هو تفاوت زمن الاستجابة بين حزم البيانات المتتالية. في مكالمات الفيديو والاتصالات الصوتية عبر VoIP والألعاب عبر الإنترنت، يسبب التذبذب المرتفع اضطرابًا أكبر من ارتفاع زمن الاستجابة."],
                ["q" => "ما القيم الجيدة لمسار اتصال دولي؟", "a" => "زمن استجابة قدره 80-150 مللي ثانية من إيران إلى أوروبا طبيعي. سرعة تنزيل تتجاوز 20 ميغابت/ثانية مريحة للاستخدام اليومي؛ وتكون سرعة الرفع عادةً أقل بكثير من سرعة التنزيل بحكم تصميم الاتصال."],
                ["q" => "لماذا تتغير الأرقام من اختبار إلى آخر؟", "a" => "تعتمد السرعة اللحظية على حمل شبكة مزود الإنترنت ومسار الاتصال. أجرِ الاختبار عدة مرات في ساعات مختلفة وانظر إلى المتوسط بدلًا من نتيجة واحدة."],
            ],
        ],
    ],

    "domain-ideas" => [
        "fa" => [
            "meta_title" => "پیشنهاد نام دامنه رایگان با هوش مصنوعی",
            "meta_description" => "برای سایت، فروشگاه یا برند خود با هوش مصنوعی نام دامنه پیشنهاد بگیرید. اسم‌های کوتاه را انتخاب کنید و آزاد بودن، پسوند و قیمت ثبت و تمدید را جداگانه استعلام بگیرید.",
            "intro" => "پیشنهادگر نام دامنه سرورنت برای ساخت فهرست اولیهٔ اسم سایت، فروشگاه آنلاین یا شرکت است. حوزه، مخاطب، زبان و لحن برندتان را توضیح دهید؛ ابزار با هوش مصنوعی یا در صورت عدم دسترسی، مولد محلی، نام‌های کوتاه پیشنهاد می‌کند. پیشنهاد اسم به معنی آزاد بودن آن یا مجوز استفاده از یک علامت تجاری نیست. نام‌های منتخب را در استعلام زندهٔ دامنه از نظر وضعیت ثبت، پسوند و قیمت روز جداگانه بررسی کنید.",
            "steps" => [
                "کسب‌وکار یا ایده‌تان را در یک جمله توصیف کنید — فارسی یا انگلیسی، فرقی ندارد.",
                "دکمهٔ پیشنهاد را بزنید تا فهرستی از نام‌های کوتاه و برنددار ساخته شود.",
                "نام‌هایی که «ثبت شده» خورده‌اند را کنار بگذارید — این وضعیت قطعی است.",
                "روی نامِ موردعلاقه «بررسی و ثبت» را بزنید تا استعلام زنده با قیمت روز و پسوندهای مختلف را ببینید و همان‌جا ثبتش کنید.",
                "قبل از انتخاب نهایی، نام را بلند بخوانید و از یک نفر بخواهید بدون دیدن املای آن را بنویسد. نام مشابه کسب‌وکار دیگر و حقوق علامت تجاری را بررسی کنید؛ قیمت تمدید با قیمت ثبت اولیه ممکن است فرق داشته باشد.",
            ],
            "faq" => [
                ["q" => "چرا بعضی نام‌ها علامت ثبت‌شده ندارند ولی بعداً معلوم می‌شود گرفته‌اند؟", "a" => "علامت «ثبت شده» از وجود نیم‌سرور می‌آید که مدرک قطعی است؛ اما دامنهٔ ثبت‌شده‌ای که هنوز نیم‌سرور ندارد هم وجود دارد. برای همین وضعیت نهایی همیشه با استعلام زندهٔ لحظهٔ خرید مشخص می‌شود — دکمهٔ بررسی همین کار را می‌کند."],
                ["q" => "نام خوب چه ویژگی‌هایی دارد؟", "a" => "کوتاه (زیر ۱۲ حرف)، بدون خط تیره و عدد، راحت در تلفظ و املا، و بدون وابستگی به یک کلمهٔ عمومی — نامی که بشود رویش برند ساخت. اگر مخاطبتان ایرانی است، تلفظِ فارسی‌اش را هم بلند بگویید تا مطمئن شوید غریب نیست."],
                ["q" => "توضیح را فارسی بنویسم یا انگلیسی؟", "a" => "هر دو کار می‌کند. اگر فارسی بنویسید، مدل مفهوم را می‌فهمد و نام لاتین می‌سازد. هرچه توصیف دقیق‌تر باشد — حوزه، مخاطب، حس برند — پیشنهادها هدفمندتر می‌شوند."],
                ["q" => "چرا فقط پسوند com. نشان داده می‌شود؟", "a" => "com. پسوندی عمومی و شناخته‌شده برای پیشنهاد اولیه است. در صفحهٔ استعلام، پسوندهای موجود دیگر مانند ir.، io. و shop. را با شرایط ثبت و تمدیدشان مقایسه کنید."],
                ["q" => "پیشنهادها تکراری یا نامرتبط بود؛ چه کنم؟", "a" => "توصیف را دقیق‌تر کنید: به‌جای «فروشگاه»، بنویسید «فروشگاه آنلاین قهوهٔ تخصصی برای دفترهای کار». سپس دوباره امتحان کنید؛ تکراری بودن بعضی پیشنهادها طبیعی است."],
                ["q" => "برای پیشنهاد اسم سایت چه توضیحی بنویسم؟", "a" => "برای نمونه «فروشگاه پوشاک مینیمال، مخاطب جوان، نام کوتاه فارسی‌پسند»، «نرم‌افزار مدیریت پروژه برای شرکت‌های کوچک، نام انگلیسی کوتاه» یا «مطب دندان‌پزشکی با نام خوانا و رسمی». این‌ها ورودی نمونه‌اند، نه دامنهٔ تأییدشده."],
                ["q" => "آیا ساخت نام دامنه رایگان است؟", "a" => "پیشنهاد نام در این ابزار رایگان است؛ ثبت، تمدید و انتقال دامنه خدمت جداگانه با قیمت اعلام‌شده در استعلام و سفارش است."],
            ],
        ],
        "en" => [
            "meta_title" => "Free AI Domain Name Generator & Website Ideas",
            "meta_description" => "Generate brandable domain name ideas for a business, website or store with AI or a local fallback. Shortlist names, then check availability and renewal prices.",
            "intro" => "The ServerNet domain name generator helps you brainstorm business, website, blog and online store names. Describe your topic, audience, language and brand tone: the tool suggests brandable candidates with AI when available, or a local generator as a fallback. A domain suggestion is neither a registration confirmation nor trademark clearance. Shortlist names, then check live availability, extensions and current registration prices before you decide.",
            "steps" => [
                "Describe your business or idea in one sentence — Persian or English both work.",
                "Press the suggest button to get a list of short, brandable candidates.",
                "Skip the ones flagged as taken — that flag is definitive.",
                "Click Check and register on a favorite to compare live availability, current prices and other extensions before registering.",
                "Say each shortlisted name aloud, check if a colleague can spell it unaided, look for confusingly similar brands and review renewal as well as first-year costs before placing an order.",
            ],
            "faq" => [
                ["q" => "Why do some unflagged names later turn out to be taken?", "a" => "The taken flag comes from the existence of nameservers, which is definitive evidence; but registered domains without nameservers exist too. The final answer always comes from the live check at purchase time — that is what the check button does."],
                ["q" => "What makes a good domain name?", "a" => "Short (under 12 letters), no hyphens or digits, easy to pronounce and spell, and not chained to one generic keyword — a name you can build a brand on."],
                ["q" => "Should I write the description in Persian or English?", "a" => "Both work. Write in Persian and the model understands the concept and invents latin names. The more specific the description — field, audience, brand feel — the sharper the suggestions."],
                ["q" => "Why is only the .com extension shown?", "a" => ".com is a familiar general-purpose starting point. On the search page, compare available extensions, their registration eligibility, renewal terms and prices."],
                ["q" => "The suggestions felt generic — what now?", "a" => "Sharpen the description: instead of a store, write an online store for specialty coffee aimed at offices. Try again with a more specific audience or brand tone; some suggestions may repeat."],
                ["q" => "What should I type into a business domain name generator?", "a" => "Try: a modern accounting app for freelancers, a minimal clothing shop with a young audience, or a local bakery with an easy-to-pronounce name. Specify audience and tone. These are sample descriptions, not verified available domains."],
                ["q" => "Is the domain name generator free?", "a" => "Generating suggestions is free. Registering, renewing or transferring a domain is a separate paid service; check its current quote and terms before buying."],
            ],
        ],
        "tr" => [
            "meta_title" => "Ücretsiz Yapay Zekâ Alan Adı Bulucu",
            "meta_description" => "Markanız, web siteniz veya mağazanız için yapay zekâyla alan adı fikirleri üretin. Beğendiğiniz isimlerin uygunluğunu, uzantılarını ve yenileme fiyatlarını sorgulayın.",
            "intro" => "ServerNet alan adı öneri aracı, şirket, blog, e-ticaret sitesi veya yeni bir marka için isim listesi oluşturmanıza yardım eder. Sektörü, hedef kitleyi, dili ve marka tonunu belirtin. Yapay zekâ kullanılabiliyorsa onunla, aksi durumda yerel üreticiyle adaylar oluşturulur. Bir öneri, alan adının boş olduğunu veya marka hakkına sahip olduğunuzu göstermez. Kısa listenizi canlı uygunluk sorgusu, uzantılar ve güncel kayıt fiyatlarıyla değerlendirin.",
            "steps" => [
                "İşinizi veya fikrinizi tek cümleyle tanımlayın.",
                "Öneri düğmesine basarak kısa, markalaşmaya uygun aday listesini alın.",
                "Alınmış olarak işaretlenen isimleri eleyin; işaret yoksa bunu uygunluk garantisi saymayın.",
                "Beğendiğiniz isim için kontrol et ve kaydet düğmesiyle güncel uygunluğu, fiyatı ve diğer uzantıları karşılaştırın.",
                "İsimleri sesli okuyun, yazımının kolaylığını ve benzer markaları kontrol edin. İlk kayıt fiyatıyla yenileme fiyatını ayrı değerlendirin.",
            ],
            "faq" => [
                ["q" => "İşaretlenmemiş bazı isimler neden sonradan alınmış çıkıyor?", "a" => "Araç ad sunucusu kaydı gözlemlediğinde bir ismi alınmış olarak işaretler. Ad sunucusu bulunmayan kayıtlı alan adları da vardır; kesin uygunluğu kayıt öncesinde canlı sorgudan kontrol edin."],
                ["q" => "İyi bir alan adı nasıl olur?", "a" => "Kısa, kolay yazılıp telaffuz edilen ve gereksiz tire veya rakam içermeyen, üzerine marka kurabileceğiniz bir isim seçin."],
                ["q" => "Açıklamayı hangi dilde yazmalıyım?", "a" => "Açıklamada sektörünüzü, kitlenizi ve marka tonunu belirtin. Yapay zekâyla oluşturma ve yerel üretici farklı sonuçlar verebilir. Kısa listeyi daha sonra sorgulayın."],
                ["q" => "Neden yalnızca .com gösteriliyor?", "a" => ".com, genel amaçlı ve tanınan bir başlangıç uzantısıdır. Arama sayfasında diğer uygun uzantıları, kayıt ve yenileme koşullarını karşılaştırın."],
                ["q" => "Öneriler genel kaldı — ne yapmalıyım?", "a" => "Tanımı netleştirin: mağaza yerine ofislere özel kahve satan çevrimiçi mağaza yazın. Kitleyi ve marka tonunu değiştirip tekrar deneyin; bazı öneriler tekrarlanabilir."],
                ["q" => "Alan adı önerisi almak için ne yazmalıyım?", "a" => "Örneğin: gençlere yönelik sade giyim mağazası, serbest çalışanlar için modern muhasebe uygulaması veya kolay telaffuz edilen yerel fırın markası. Bunlar örnek açıklamalardır, uygunluğu doğrulanmış alan adları değildir."],
                ["q" => "Alan adı öneri aracı ücretsiz mi?", "a" => "Öneri oluşturmak ücretsizdir. Alan adı kaydı, yenileme ve transfer ayrı ücretli hizmetlerdir; satın almadan önce güncel fiyatı ve koşulları inceleyin."],
            ],
        ],
        "ru" => [
            "meta_title" => "Бесплатный ИИ-генератор доменных имён",
            "meta_description" => "Подберите идеи доменных имён для сайта, магазина или бренда с помощью ИИ. Проверьте доступность, доменную зону и стоимость регистрации и продления отдельно.",
            "intro" => "Генератор ServerNet помогает составить первоначальный список названий для компании, блога, интернет-магазина или нового бренда. Опишите сферу, аудиторию, язык и стиль названия. Если ИИ доступен, он предложит варианты; иначе используется локальный генератор. Предложенное имя не означает, что домен свободен или что на него нет прав третьих лиц. Проверьте доступность, доменную зону, цену регистрации и продления перед заказом.",
            "steps" => [
                "Опишите бизнес или идею в одном предложении, указав аудиторию и желаемый стиль.",
                "Нажмите кнопку генерации, чтобы получить короткие варианты названий.",
                "Исключите имена, отмеченные как занятые; отсутствие отметки не гарантирует доступность.",
                "Откройте проверку и регистрацию выбранного имени, сравните доступность, цены и доменные зоны.",
                "Произнесите название вслух, проверьте написание и сходство с другими брендами, затем уточните стоимость продления.",
            ],
            "faq" => [
                ["q" => "Почему имя без отметки иногда оказывается занятым?", "a" => "Инструмент учитывает обнаруженные записи серверов имён, но зарегистрированный домен может не иметь таких записей. Окончательный статус проверяется перед регистрацией."],
                ["q" => "Как выбрать хорошее доменное имя?", "a" => "Выбирайте короткое имя (менее 12 букв), без дефисов и цифр, простое в произношении и написании, не привязанное к одному общему ключевому слову. Такое имя поможет построить собственный бренд."],
                ["q" => "Что написать в описании?", "a" => "Укажите продукт, аудиторию, язык и характер бренда. Конкретное описание обычно даёт более полезные варианты."],
                ["q" => "Почему сначала показывается .com?", "a" => ".com — знакомая отправная точка. В поиске доменов сравните другие доступные зоны, требования к регистрации и условия продления."],
                ["q" => "Что делать, если варианты слишком общие?", "a" => "Уточните нишу, аудиторию и предпочтительный стиль. При повторном запуске некоторые идеи могут совпасть."],
                ["q" => "Какие описания помогут придумать название сайта?", "a" => "Например: сервис учёта для фрилансеров, магазин дизайнерской одежды для молодых покупателей или семейная пекарня. Это примеры описаний, а не проверенные свободные домены."],
                ["q" => "Генератор бесплатный?", "a" => "Создание идей бесплатно. Регистрация, продление и перенос домена — отдельные платные услуги с актуальной ценой при проверке."],
            ],
        ],
        "az" => [
            "meta_title" => "Pulsuz süni intellektlə domen adı generatoru",
            "meta_description" => "Sayt, mağaza və brend üçün süni intellektlə domen adı ideyaları yaradın. Seçdiyiniz adların mövcudluğunu, uzantısını, qeydiyyat və yenilənmə qiymətini yoxlayın.",
            "intro" => "ServerNet domen adı generatoru şirkət, bloq, onlayn mağaza və yeni brend üçün ilkin ad siyahısı yaratmağa kömək edir. Sahəni, auditoriyanı, dili və brend üslubunu təsvir edin. Süni intellekt əlçatan olduqda adlar təklif edir, əks halda yerli generator istifadə olunur. Təklif domenin boş olmasına və ya əmtəə nişanından istifadə hüququna zəmanət vermir. Qeydiyyatdan əvvəl domenin mövcudluğunu, uzantısını və qiymətlərini ayrıca yoxlayın.",
            "steps" => [
                "Biznesinizi və ya ideyanızı auditoriya və üslubla birlikdə bir cümlədə təsvir edin.",
                "Qısa, brendləşdirilə bilən adlar almaq üçün təklif düyməsini basın.",
                "Tutulmuş kimi işarələnən adları kənarlaşdırın; işarənin olmaması adın boş olduğunu sübut etmir.",
                "Bəyəndiyiniz ad üçün yoxlama və qeydiyyat səhifəsində mövcudluğu, qiymətləri və uzantıları müqayisə edin.",
                "Adı ucadan oxuyun, yazılışını və oxşar brendləri, həmçinin yenilənmə qiymətini yoxlayın.",
            ],
            "faq" => [
                ["q" => "Niyə işarələnməmiş ad sonradan tutulmuş görünə bilər?", "a" => "Alət ad serveri qeydlərini nəzərə alır, amma ad serveri olmayan qeydiyyatlı domenlər də mövcuddur. Yekun vəziyyəti qeydiyyatdan əvvəl canlı sorğuda yoxlayın."],
                ["q" => "Yaxşı domen adı necə seçilir?", "a" => "Qısa (12 hərfdən az), tire və rəqəmsiz, tələffüzü və yazılışı asan, tək bir ümumi açar sözlə məhdudlaşmayan ad seçin — onun üzərində öz brendinizi qura biləsiniz."],
                ["q" => "Təsvirə nə yazmalıyam?", "a" => "Məhsulu, auditoriyanı, dili və istədiyiniz brend üslubunu yazın. Daha dəqiq məlumat daha məqsədyönlü təkliflər yarada bilər."],
                ["q" => "Niyə əvvəlcə yalnız .com göstərilir?", "a" => ".com tanınmış başlanğıc uzantısıdır. Domen axtarışında digər mümkün uzantıları və qeydiyyat ilə yenilənmə şərtlərini müqayisə edin."],
                ["q" => "Təkliflər çox ümumidirsə, nə edim?", "a" => "Nişi, auditoriyanı və üslubu daha dəqiq təsvir edin. Yenidən cəhd zamanı bəzi adlar təkrarlana bilər."],
                ["q" => "Sayt adı tapmaq üçün hansı nümunə təsvirlərdən istifadə edə bilərəm?", "a" => "Məsələn, frilanserlər üçün mühasibat proqramı, gənclər üçün geyim mağazası və ya yerli çörəkxana. Bunlar nümunə təsvirlərdir, boş olduğu təsdiqlənmiş domenlər deyil."],
                ["q" => "Domen adı generatoru pulsuzdur?", "a" => "Ad ideyaları yaratmaq pulsuzdur. Domen qeydiyyatı, yenilənməsi və köçürülməsi ayrıca ödənişli xidmətlərdir; aktual qiymətləri yoxlayın."],
            ],
        ],
        "fr" => [
            "meta_title" => "Générateur gratuit de noms de domaine par IA",
            "meta_description" => "Trouvez des idées de noms de domaine pour votre site, marque ou boutique. Vérifiez ensuite la disponibilité, les extensions et les coûts d’enregistrement et de renouvellement.",
            "intro" => "Le générateur de noms de domaine ServerNet vous aide à établir une première liste de noms pour une entreprise, un blog, une boutique ou une nouvelle marque. Décrivez votre activité, votre public, la langue et le ton souhaité. L’outil utilise l’IA lorsqu’elle est disponible, sinon un générateur local. Une proposition ne garantit ni la disponibilité du domaine ni le droit d’utiliser une marque. Vérifiez l’extension, la disponibilité et les coûts d’enregistrement et de renouvellement avant de commander.",
            "steps" => [
                "Décrivez votre projet en une phrase, en précisant votre public et le style recherché.",
                "Générez une liste de noms courts susceptibles de convenir à votre marque.",
                "Écartez les noms signalés comme pris ; l’absence de signalement ne prouve pas la disponibilité.",
                "Vérifiez un nom retenu pour comparer sa disponibilité, son prix et les autres extensions avant l’enregistrement.",
                "Prononcez le nom, vérifiez son orthographe, les marques similaires et le tarif de renouvellement.",
            ],
            "faq" => [
                ["q" => "Pourquoi un nom non signalé peut-il déjà être pris ?", "a" => "L’outil tient compte des serveurs de noms observés. Un domaine enregistré peut ne pas avoir de serveur de noms ; vérifiez donc son statut en temps réel avant l’achat."],
                ["q" => "Qu’est-ce qu’un bon nom de domaine ?", "a" => "Un nom court (moins de 12 lettres), sans tirets ni chiffres, facile à prononcer et à écrire, qui ne se limite pas à un seul mot-clé générique : un nom sur lequel bâtir votre marque."],
                ["q" => "Que doit contenir ma description ?", "a" => "Indiquez l’activité, le public, la langue et le ton de la marque. Une description précise peut améliorer la pertinence des suggestions."],
                ["q" => "Pourquoi l’extension .com est-elle proposée en premier ?", "a" => ".com constitue un point de départ courant. Comparez les autres extensions disponibles, les conditions d’enregistrement et les tarifs de renouvellement."],
                ["q" => "Que faire si les suggestions sont trop génériques ?", "a" => "Précisez votre niche, votre public et le style souhaité. Certaines propositions peuvent se répéter lors d’une nouvelle génération."],
                ["q" => "Quels exemples de descriptions puis-je utiliser ?", "a" => "Un logiciel de comptabilité pour indépendants, une boutique de vêtements minimalistes ou une boulangerie de quartier. Ce sont des descriptions d’exemple, pas des domaines dont la disponibilité est confirmée."],
                ["q" => "Le générateur de noms de domaine est-il gratuit ?", "a" => "La génération d’idées est gratuite. L’enregistrement, le renouvellement et le transfert sont des services payants distincts ; consultez le devis à jour."],
            ],
        ],
        "ar" => [
            "meta_title" => "مولّد أسماء النطاقات بالذكاء الاصطناعي مجانًا",
            "meta_description" => "احصل على أفكار لأسماء نطاقات موقعك أو متجرك أو علامتك التجارية. تحقق بعد ذلك من التوافر والامتدادات وأسعار التسجيل والتجديد.",
            "intro" => "يساعدك مولّد أسماء النطاقات في ServerNet على إعداد قائمة أولية بأسماء مناسبة لشركة أو مدونة أو متجر إلكتروني أو علامة تجارية جديدة. صف مجالك وجمهورك واللغة والأسلوب المطلوب. يقترح الذكاء الاصطناعي أسماء عند توفره، وإلا يُستخدم مولّد محلي. لا يعني اقتراح الاسم أن النطاق متاح للتسجيل أو أنك تملك حق استخدام علامة تجارية. تحقّق من التوافر والامتداد وتكاليف التسجيل والتجديد قبل الطلب.",
            "steps" => [
                "صف مشروعك في جملة واحدة مع تحديد الجمهور والأسلوب المطلوب.",
                "اضغط زر الاقتراح للحصول على قائمة أسماء قصيرة قابلة للاستخدام للعلامة التجارية.",
                "استبعد الأسماء المعلّمة على أنها محجوزة؛ غياب العلامة لا يضمن التوافر.",
                "افتح صفحة التحقق والتسجيل للاسم المختار وقارن التوافر والأسعار والامتدادات قبل التسجيل.",
                "انطق الاسم وتأكد من سهولة كتابته وعدم التباسه مع علامات أخرى، وراجع تكلفة التجديد.",
            ],
            "faq" => [
                ["q" => "لماذا قد يتضح أن اسمًا غير معلّم محجوز بالفعل؟", "a" => "تأخذ الأداة في الاعتبار سجلات خوادم الأسماء المرصودة، وقد توجد نطاقات مسجّلة بلا خوادم أسماء. تحقّق من الحالة النهائية مباشرة قبل الشراء."],
                ["q" => "ما صفات اسم النطاق الجيد؟", "a" => "اختر اسمًا قصيرًا (أقل من 12 حرفًا)، بلا شرطات أو أرقام، سهل النطق والكتابة، ولا يقتصر على كلمة مفتاحية عامة واحدة؛ اسمًا يمكنك بناء علامتك التجارية عليه."],
                ["q" => "ماذا أكتب في وصف المشروع؟", "a" => "اذكر النشاط والجمهور واللغة وطابع العلامة التجارية. يساعد الوصف المحدد على الحصول على اقتراحات أنسب."],
                ["q" => "لماذا يظهر امتداد .com أولًا؟", "a" => "امتداد .com نقطة انطلاق شائعة. قارن الامتدادات الأخرى المتاحة وشروط التسجيل والتجديد في صفحة البحث عن النطاقات."],
                ["q" => "ماذا أفعل إذا كانت الاقتراحات عامة جدًا؟", "a" => "حدّد المجال والجمهور والأسلوب بمزيد من الدقة. قد تتكرر بعض الأسماء عند إعادة المحاولة."],
                ["q" => "ما أمثلة الأوصاف المفيدة لتوليد اسم موقع؟", "a" => "برنامج محاسبة للمستقلين، أو متجر ملابس للشباب، أو مخبز محلي باسم سهل النطق. هذه أمثلة للأوصاف وليست نطاقات تأكد توفرها."],
                ["q" => "هل مولّد أسماء النطاقات مجاني؟", "a" => "إنشاء أفكار الأسماء مجاني. تسجيل النطاق وتجديده ونقله خدمات مدفوعة منفصلة؛ راجع السعر والشروط الحالية قبل الطلب."],
            ],
        ],
    ],

];
