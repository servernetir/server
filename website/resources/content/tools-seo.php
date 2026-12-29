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
            "steps" => [
                "نام دامنهٔ اصلی مثل example.ir را وارد کنید. برای نشانی کامل، مسیر بعد از نام دامنه کنار گذاشته می‌شود.",
                "تاریخ انقضا را با پنل ثبت‌کننده تطبیق دهید. برای دامنهٔ خودتان، مهلت تمدید پنل را ملاک بگیرید.",
                "در بخش DNS، آدرس سایت را در A و AAAA و مقصد ایمیل را در MX بررسی کنید. گزارش را برای مقایسهٔ بعدی ذخیره کنید."
            ],
            "faq" => [
                [
                    "q" => "چرا نام و شمارهٔ مالک را نمی‌بینم؟",
                    "a" => "بسیاری از مراکز ثبت این داده‌ها را عمومی نمی‌کنند. این ابزار کارت تماس اشخاص را نمایش نمی‌دهد. برای تماس از راه ارتباطی ثبت‌کننده استفاده کنید."
                ],
                [
                    "q" => "دامنه بعد از انقضا بلافاصله آزاد می‌شود؟",
                    "a" => "معمولاً خیر. مهلت تمدید یا بازیابی به پسوند و ثبت‌کننده بستگی دارد. تاریخ انقضا زمان آزاد شدن دامنه را مشخص نمی‌کند."
                ],
                [
                    "q" => "چرا برای زیردامنه نتیجهٔ ثبت ندارم؟",
                    "a" => "مثلاً blog.example.com می‌تواند رکورد DNS داشته باشد، اما ثبت آن زیر example.com مدیریت شود. نام ثبت‌شده را جداگانه بررسی کنید."
                ],
                [
                    "q" => "چطور تغییر نیم‌سرور را بررسی کنم؟",
                    "a" => "نام‌های بخش ثبت را با NS مقایسه کنید. پاسخ قبلی ممکن است تا پایان TTL در حافظهٔ موقت بماند. TTL در گزارش بر حسب ثانیه است."
                ],
                [
                    "q" => "برای دامنهٔ ir هم کار می‌کند؟",
                    "a" => "بله. اطلاعات عمومی از WHOIS ایرنیک درخواست می‌شود. اگر پاسخی نرسد، رکوردهای DNS در صورت دسترسی جداگانه نمایش داده می‌شوند."
                ]
            ],
            "insight" => [
                "try" => "نمونه",
                "guide" => "راهنمای نتیجه",
                "motion" => "حرکت پس‌زمینه",
                "wait" => "در حال دریافت اطلاعات…",
                "export" => "دریافت گزارش JSON",
                "retry" => "تعداد درخواست‌ها زیاد است. کمی بعد دوباره امتحان کنید.",
                "h" => "استعلام",
                "accent" => "دامنه",
                "source" => "منبع استعلام",
                "checked" => "زمان استعلام",
                "unknown" => "وضعیت ثبت نامشخص است",
                "missing" => "رکورد ثبت پیدا نشد",
                "check" => "بررسی امکان ثبت",
                "note" => "نبودن رکورد به معنی آزاد بودن دامنه نیست. امکان ثبت را در مرحلهٔ سفارش بررسی کنید.",
                "age" => "عمر دامنه به روز",
                "left" => "روز تا انقضا",
                "transfer" => "آخرین انتقال",
                "registry" => "مشخصات ثبت",
                "dns" => "رکوردهای عمومی DNS",
                "nodns" => "رکوردی دریافت نشد. بعداً دوباره بررسی کنید.",
                "seoLink" => "بررسی سئوی همین دامنه"
            ],
            "meta_title" => "استعلام دامنه WHOIS و RDAP، تاریخ انقضا و رکوردهای DNS",
            "meta_description" => "دامنه را وارد کنید تا تاریخ ثبت و انقضا، شرکت ثبت‌کننده، نیم‌سرورها و رکوردهای عمومی DNS را در یک گزارش رایگان ببینید.",
            "intro" => "گزارش دو منبع را کنار هم می‌گذارد. اطلاعات ثبت از RDAP یا WHOIS می‌آید و بخش DNS رکوردهای عمومی را نشان می‌دهد. ممکن است دامنه ثبت شده باشد و هنوز هیچ سایتی روی آن باز نشود."
        ],
        "en" => [
            "steps" => [
                "Enter the registered name, such as example.org. If you paste a URL, its path is ignored.",
                "Compare the expiry date with your registrar’s renewal deadline. Use the deadline in your account for renewal.",
                "Check A and AAAA for web addresses and MX for mail routing. Save the report to compare after a change."
            ],
            "faq" => [
                [
                    "q" => "Why can’t I see the owner’s contact details?",
                    "a" => "Registries often withhold personal details. This tool excludes personal contact cards. Use the registrar’s contact service to reach the holder."
                ],
                [
                    "q" => "Can I register a domain immediately after expiry?",
                    "a" => "Usually no. Renewal and recovery periods vary by extension and registrar. The expiry date alone cannot predict release."
                ],
                [
                    "q" => "Why is there no record for a subdomain?",
                    "a" => "For example, blog.example.com can have DNS records while the registration is held under example.com. Look up the registered name separately."
                ],
                [
                    "q" => "How do I check a nameserver change?",
                    "a" => "Compare the registry nameservers with the NS records. A resolver can keep a previous answer until its TTL expires. TTL is shown in seconds."
                ],
                [
                    "q" => "Does this work for .ir domains?",
                    "a" => "Yes. The tool requests public data from IRNIC WHOIS. If it does not respond, available DNS records are still shown separately."
                ]
            ],
            "insight" => [
                "try" => "Try",
                "guide" => "Read the report",
                "motion" => "Background motion",
                "wait" => "Fetching data…",
                "export" => "Download JSON",
                "retry" => "Too many requests. Please try again shortly.",
                "h" => "Domain",
                "accent" => "lookup",
                "source" => "Registry source",
                "checked" => "Checked at",
                "unknown" => "Registration unknown",
                "missing" => "No registration record found",
                "check" => "Check availability",
                "note" => "A missing record does not guarantee availability. Confirm it when ordering.",
                "age" => "Age in days",
                "left" => "Days to expiry",
                "transfer" => "Last transfer",
                "registry" => "Registration details",
                "dns" => "Public DNS records",
                "nodns" => "No records returned. Try again later.",
                "seoLink" => "Check this domain’s SEO"
            ],
            "meta_title" => "WHOIS & RDAP domain lookup, expiry dates and DNS records",
            "meta_description" => "Check registration and expiry dates, the registrar, nameservers and public DNS records in one free domain report.",
            "intro" => "Read the registry and DNS sections together. RDAP or WHOIS describes registration. DNS shows published records. A domain can be registered before a website is connected."
        ],
        "tr" => [
            "steps" => [
                "example.org gibi kayıtlı adı yazın. URL yapıştırırsanız sayfa yolu yok sayılır.",
                "Bitiş tarihini kayıt kuruluşunun paneliyle karşılaştırın. Yenilemede paneldeki son tarihi esas alın.",
                "Web adresleri için A ve AAAA, posta yönlendirmesi için MX kayıtlarına bakın. Sonraki karşılaştırma için raporu kaydedin."
            ],
            "faq" => [
                [
                    "q" => "Sahibin iletişim bilgileri neden görünmüyor?",
                    "a" => "Kayıt operatörleri kişisel verileri gizleyebilir. Bu araç kişi kartlarını göstermez. İletişim için kayıt kuruluşuna başvurun."
                ],
                [
                    "q" => "Süresi dolan alan adını hemen alabilir miyim?",
                    "a" => "Genellikle hayır. Yenileme ve kurtarma süreleri uzantıya ve kayıt kuruluşuna göre değişir. Bitiş tarihi boşa düşme tarihini göstermez."
                ],
                [
                    "q" => "Alt alan adı neden bulunamıyor?",
                    "a" => "blog.example.com için DNS kayıtları olabilir ancak kayıt example.com altında tutulur. Ana alan adını ayrıca sorgulayın."
                ],
                [
                    "q" => "Ad sunucusu değişikliği nasıl kontrol edilir?",
                    "a" => "Kayıt bölümündeki ad sunucularını NS ile karşılaştırın. Eski yanıt TTL süresince önbellekte kalabilir. TTL saniye cinsindendir."
                ],
                [
                    "q" => ".ir alan adlarını da destekliyor mu?",
                    "a" => "Evet. Açık veriler IRNIC WHOIS üzerinden istenir. Yanıt gelmezse elde edilen DNS kayıtları ayrıca gösterilir."
                ]
            ],
            "insight" => [
                "try" => "Örnek",
                "guide" => "Rapor rehberi",
                "motion" => "Arka plan hareketi",
                "wait" => "Veriler alınıyor…",
                "export" => "JSON indir",
                "retry" => "Çok fazla istek var. Biraz sonra tekrar deneyin.",
                "h" => "Alan adı",
                "accent" => "sorgulama",
                "source" => "Kayıt kaynağı",
                "checked" => "Sorgu zamanı",
                "unknown" => "Kayıt durumu belirsiz",
                "missing" => "Kayıt bulunamadı",
                "check" => "Uygunluğu kontrol et",
                "note" => "Kaydın bulunmaması alan adının boş olduğunu göstermez. Sipariş sırasında doğrulayın.",
                "age" => "Yaş (gün)",
                "left" => "Kalan gün",
                "transfer" => "Son transfer",
                "registry" => "Kayıt bilgileri",
                "dns" => "Açık DNS kayıtları",
                "nodns" => "Kayıt alınamadı. Daha sonra tekrar deneyin.",
                "seoLink" => "Bu alan adının SEO’sunu incele"
            ],
            "meta_title" => "WHOIS ve RDAP alan adı sorgulama, bitiş tarihi ve DNS",
            "meta_description" => "Kayıt ve bitiş tarihlerini, kayıt kuruluşunu, ad sunucularını ve herkese açık DNS kayıtlarını tek bir ücretsiz raporda görün.",
            "intro" => "RDAP veya WHOIS kayıt bilgilerini, DNS ise yayımlanan kayıtları gösterir. Bir alan adı kayıtlı olsa bile henüz bir web sitesi bağlı olmayabilir."
        ],
        "ru" => [
            "steps" => [
                "Введите домен, например example.org. При вставке ссылки путь к странице игнорируется.",
                "Сверьте дату окончания регистрации со сроком продления в личном кабинете регистратора. Для оплаты ориентируйтесь на срок в кабинете.",
                "Сверьте адреса сайта в A и AAAA и маршруты почты в MX. Сохраните отчёт для сравнения после изменений."
            ],
            "faq" => [
                [
                    "q" => "Почему нет контактов владельца?",
                    "a" => "Реестры часто скрывают личные данные. Здесь карточки контактов не выводятся. Для связи используйте форму регистратора."
                ],
                [
                    "q" => "Домен освобождается сразу после окончания срока?",
                    "a" => "Обычно нет. Сроки продления и восстановления зависят от зоны и регистратора. По дате окончания нельзя предсказать освобождение."
                ],
                [
                    "q" => "Почему для поддомена нет записи?",
                    "a" => "У blog.example.com могут быть записи DNS, хотя зарегистрирован example.com. Проверьте основное имя отдельно."
                ],
                [
                    "q" => "Как проверить смену DNS-серверов?",
                    "a" => "Сравните серверы реестра с записями NS. Старый ответ может оставаться в кеше до истечения TTL. В отчёте TTL указан в секундах."
                ],
                [
                    "q" => "Поддерживаются ли домены .ir?",
                    "a" => "Да. Данные запрашиваются через WHOIS IRNIC. Если ответа нет, доступные DNS-записи показываются отдельно."
                ]
            ],
            "insight" => [
                "try" => "Примеры",
                "guide" => "Как читать отчёт",
                "motion" => "Анимация фона",
                "wait" => "Получаем данные…",
                "export" => "Скачать JSON",
                "retry" => "Слишком много запросов. Попробуйте чуть позже.",
                "h" => "Проверка",
                "accent" => "домена",
                "source" => "Источник данных",
                "checked" => "Время проверки",
                "unknown" => "Статус неизвестен",
                "missing" => "Запись не найдена",
                "check" => "Проверить доступность",
                "note" => "Отсутствие записи не гарантирует доступность. Проверьте её при заказе.",
                "age" => "Возраст в днях",
                "left" => "Дней до истечения",
                "transfer" => "Последний перенос",
                "registry" => "Данные регистрации",
                "dns" => "Публичные DNS-записи",
                "nodns" => "Записи не получены. Повторите попытку позже.",
                "seoLink" => "Проверить SEO этого домена"
            ],
            "meta_title" => "Проверка домена по WHOIS и RDAP, срок регистрации и DNS",
            "meta_description" => "Узнайте даты регистрации и окончания срока, регистратора, серверы имён и публичные DNS-записи в одном бесплатном отчёте.",
            "intro" => "RDAP или WHOIS сообщают о регистрации, а DNS показывает опубликованные записи. Домен может быть зарегистрирован ещё до подключения сайта."
        ],
        "az" => [
            "steps" => [
                "example.org kimi domen adı yazın. Keçidi daxil etdikdə səhifə yolu nəzərə alınmır.",
                "Bitmə tarixini qeydiyyatçı paneli ilə müqayisə edin. Yeniləmə üçün paneldəki son tarixi əsas götürün.",
                "Sayt ünvanı üçün A və AAAA, poçt üçün MX qeydlərini yoxlayın. Dəyişiklikləri müqayisə etmək üçün hesabatı saxlayın."
            ],
            "faq" => [
                [
                    "q" => "Sahibin əlaqə məlumatları niyə görünmür?",
                    "a" => "Reyestrlər şəxsi məlumatları gizlədə bilər. Burada əlaqə kartları göstərilmir. Əlaqə üçün qeydiyyatçıya müraciət edin."
                ],
                [
                    "q" => "Müddət bitən kimi domeni almaq olar?",
                    "a" => "Adətən xeyr. Yeniləmə və bərpa müddəti uzantıdan və qeydiyyatçıdan asılıdır. Bitmə tarixi boşalma vaxtını göstərmir."
                ],
                [
                    "q" => "Subdomen üçün niyə qeyd yoxdur?",
                    "a" => "blog.example.com üçün DNS qeydləri olsa da, qeydiyyat example.com adına ola bilər. Əsas domeni ayrıca yoxlayın."
                ],
                [
                    "q" => "Ad serveri dəyişikliyini necə yoxlayım?",
                    "a" => "Qeydiyyatdakı ad serverlərini NS ilə müqayisə edin. Əvvəlki cavab TTL bitənədək keşdə qala bilər. TTL saniyə ilə göstərilir."
                ],
                [
                    "q" => ".ir domenləri dəstəklənirmi?",
                    "a" => "Bəli. Açıq məlumat IRNIC WHOIS-dən sorğulanır. Cavab gəlməsə, mövcud DNS qeydləri ayrıca göstərilir."
                ]
            ],
            "insight" => [
                "try" => "Nümunə",
                "guide" => "Hesabat bələdçisi",
                "motion" => "Fon animasiyası",
                "wait" => "Məlumat alınır…",
                "export" => "JSON endir",
                "retry" => "Çox sorğu var. Bir az sonra yenidən yoxlayın.",
                "h" => "Domen",
                "accent" => "sorğusu",
                "source" => "Məlumat mənbəyi",
                "checked" => "Sorğu vaxtı",
                "unknown" => "Status məlum deyil",
                "missing" => "Qeyd tapılmadı",
                "check" => "Mövcudluğu yoxla",
                "note" => "Qeydin olmaması domenin boş olduğunu göstərmir. Sifariş zamanı yoxlayın.",
                "age" => "Yaş (gün)",
                "left" => "Qalan gün",
                "transfer" => "Son köçürmə",
                "registry" => "Qeydiyyat məlumatları",
                "dns" => "Açıq DNS qeydləri",
                "nodns" => "Qeyd alınmadı. Daha sonra yoxlayın.",
                "seoLink" => "Bu domenin SEO-sunu yoxla"
            ],
            "meta_title" => "WHOIS və RDAP domen sorğusu, bitmə tarixi və DNS",
            "meta_description" => "Qeydiyyat və bitmə tarixlərinə, qeydiyyatçıya, ad serverlərinə və açıq DNS qeydlərinə bir pulsuz hesabatda baxın.",
            "intro" => "RDAP və ya WHOIS qeydiyyat məlumatlarını, DNS isə dərc olunmuş qeydləri göstərir. Domen qeydiyyatdan keçsə də, sayt hələ qoşulmaya bilər."
        ],
        "fr" => [
            "steps" => [
                "Saisissez le domaine enregistré, par exemple example.org. Le chemin d’une URL est ignoré.",
                "Comparez l’expiration à la date limite de renouvellement indiquée par le bureau d’enregistrement. Respectez la date donnée dans votre compte.",
                "Consultez A et AAAA pour les adresses web et MX pour la messagerie. Enregistrez le rapport pour le comparer après une modification."
            ],
            "faq" => [
                [
                    "q" => "Pourquoi les coordonnées du titulaire sont-elles absentes ?",
                    "a" => "Les registres masquent souvent ces informations. Cet outil exclut les fiches personnelles. Utilisez le service de contact du bureau d’enregistrement."
                ],
                [
                    "q" => "Un domaine est-il libre dès son expiration ?",
                    "a" => "En général, non. Les délais de renouvellement et de restauration dépendent de l’extension et du prestataire. La date d’expiration ne prédit pas la remise en vente."
                ],
                [
                    "q" => "Pourquoi le sous-domaine n’a-t-il pas de fiche ?",
                    "a" => "blog.example.com peut avoir des enregistrements DNS alors que seul example.com est enregistré. Recherchez le nom principal séparément."
                ],
                [
                    "q" => "Comment vérifier un changement de serveurs de noms ?",
                    "a" => "Comparez les serveurs déclarés aux entrées NS. Une ancienne réponse peut rester en cache jusqu’à la fin de son TTL, exprimé en secondes."
                ],
                [
                    "q" => "Les domaines en .ir sont-ils pris en charge ?",
                    "a" => "Oui. La requête est envoyée au WHOIS d’IRNIC. Si le service ne répond pas, les données DNS disponibles restent visibles."
                ]
            ],
            "insight" => [
                "try" => "Exemples",
                "guide" => "Lire le rapport",
                "motion" => "Animation du fond",
                "wait" => "Collecte en cours…",
                "export" => "Télécharger le JSON",
                "retry" => "Trop de requêtes. Réessayez dans un instant.",
                "h" => "Consulter",
                "accent" => "un domaine",
                "source" => "Source du registre",
                "checked" => "Heure de vérification",
                "unknown" => "Statut inconnu",
                "missing" => "Aucun enregistrement trouvé",
                "check" => "Vérifier la disponibilité",
                "note" => "L’absence de fiche ne garantit pas la disponibilité. Vérifiez-la à la commande.",
                "age" => "Âge en jours",
                "left" => "Jours avant expiration",
                "transfer" => "Dernier transfert",
                "registry" => "Données d’enregistrement",
                "dns" => "Enregistrements DNS publics",
                "nodns" => "Aucun résultat reçu. Réessayez plus tard.",
                "seoLink" => "Analyser le SEO de ce domaine"
            ],
            "meta_title" => "Recherche WHOIS et RDAP, expiration du domaine et DNS",
            "meta_description" => "Retrouvez les dates d’enregistrement et d’expiration, le bureau d’enregistrement, les serveurs de noms et les enregistrements DNS publics dans un rapport gratuit.",
            "intro" => "RDAP ou WHOIS renseigne sur l’enregistrement. Le DNS affiche les données publiées. Un domaine peut être enregistré avant même la mise en ligne du site."
        ],
        "ar" => [
            "steps" => [
                "أدخل اسم النطاق الأساسي مثل example.org. عند لصق رابط يُتجاهل مسار الصفحة.",
                "قارن تاريخ الانتهاء بمهلة التجديد في لوحة المسجّل، واعتمد المهلة الموضحة في حسابك للتجديد.",
                "راجع A وAAAA لعناوين الموقع وMX لتوجيه البريد. احفظ التقرير للمقارنة بعد التعديل."
            ],
            "faq" => [
                [
                    "q" => "لماذا لا تظهر بيانات الاتصال بالمالك؟",
                    "a" => "تحجب السجلات غالبًا البيانات الشخصية. لا تعرض الأداة بطاقات الاتصال. استخدم خدمة التواصل لدى المسجّل."
                ],
                [
                    "q" => "هل يتوفر النطاق فور انتهاء صلاحيته؟",
                    "a" => "غالبًا لا. تختلف مهلة التجديد والاستعادة حسب الامتداد والمسجّل. تاريخ الانتهاء وحده لا يحدد موعد إتاحة النطاق."
                ],
                [
                    "q" => "لماذا لا يوجد سجل للنطاق الفرعي؟",
                    "a" => "قد توجد سجلات DNS لـ blog.example.com بينما يكون التسجيل باسم example.com. ابحث عن الاسم الأساسي بشكل منفصل."
                ],
                [
                    "q" => "كيف أتحقق من تغيير خوادم الأسماء؟",
                    "a" => "قارن خوادم السجل بسجلات NS. قد تبقى الإجابة السابقة مخزنة حتى انقضاء TTL المعروض بالثواني."
                ],
                [
                    "q" => "هل يعمل مع نطاقات ‎.ir؟",
                    "a" => "نعم. تُطلب البيانات العامة من WHOIS لدى IRNIC. إذا لم يصل رد تظهر سجلات DNS المتاحة بشكل منفصل."
                ]
            ],
            "insight" => [
                "try" => "مثال",
                "guide" => "دليل النتائج",
                "motion" => "حركة الخلفية",
                "wait" => "جارٍ جلب البيانات…",
                "export" => "تنزيل JSON",
                "retry" => "طلبات كثيرة. حاول مجددًا بعد قليل.",
                "h" => "استعلام عن",
                "accent" => "نطاق",
                "source" => "مصدر البيانات",
                "checked" => "وقت الاستعلام",
                "unknown" => "حالة التسجيل غير معروفة",
                "missing" => "لم يُعثر على سجل تسجيل",
                "check" => "التحقق من التوفر",
                "note" => "غياب السجل لا يضمن توفر النطاق. تحقّق عند الطلب.",
                "age" => "العمر بالأيام",
                "left" => "أيام حتى الانتهاء",
                "transfer" => "آخر نقل",
                "registry" => "تفاصيل التسجيل",
                "dns" => "سجلات DNS العامة",
                "nodns" => "لم تصل سجلات. أعد المحاولة لاحقًا.",
                "seoLink" => "فحص SEO لهذا النطاق"
            ],
            "meta_title" => "استعلام النطاق عبر WHOIS وRDAP وتاريخ الانتهاء وسجلات DNS",
            "meta_description" => "اطّلع مجانًا على تاريخ التسجيل والانتهاء واسم المسجّل وخوادم الأسماء وسجلات DNS العامة في تقرير واحد.",
            "intro" => "يعرض RDAP أو WHOIS معلومات التسجيل، ويعرض DNS السجلات المنشورة. قد يكون النطاق مسجّلًا قبل ربطه بأي موقع."
        ],
    ],

    "seo" => [
        "fa" => [
            "steps" => [
                "نشانی عمومی و بدون رمز یا توکن را وارد کنید. از لینک‌های اختصاصی پنل استفاده نکنید.",
                "از برنامهٔ اقدام شروع کنید. فیلتر خطاها را بزنید و راهنمای اصلاح هر مورد را باز کنید.",
                "گزارش را ذخیره کنید. پس از انتشار اصلاحات، همان آدرس را دوباره بررسی و تفاوت‌ها را مقایسه کنید."
            ],
            "faq" => [
                [
                    "q" => "آیا امتیاز بالا رتبهٔ گوگل را تضمین می‌کند؟",
                    "a" => "خیر. این امتیاز فنیِ سرورنت است. برای بررسی نتیجه، کلیک و نمایش همان صفحه را برای جست‌وجوهای مرتبط در سرچ کنسول مقایسه کنید."
                ],
                [
                    "q" => "کدام مشکل را اول برطرف کنم؟",
                    "a" => "برای صفحه‌ای که باید در جست‌وجو باشد، ابتدا پاسخ موفق سرور و نبودن noindex ناخواسته را بررسی کنید. بعد عنوان و محتوای صفحه را با نیاز کاربر هماهنگ کنید."
                ],
                [
                    "q" => "چرا زمان پاسخ با سرعت گوشی من فرق دارد؟",
                    "a" => "عدد گزارش زمان دریافت سند از سرور آزمایش است. گوشی بعد از آن تصاویر و اسکریپت‌ها را هم پردازش می‌کند. برای تجربهٔ واقعی، دادهٔ کاربران موبایل را جدا بررسی کنید."
                ],
                [
                    "q" => "برای جست‌وجوی هوش مصنوعی چه کاری مفید است؟",
                    "a" => "پاسخ اصلی را به‌صورت متن قابل خواندن بنویسید، شواهد قابل بررسی ارائه دهید و دادهٔ ساختاریافته را با محتوای قابل مشاهده یکسان نگه دارید. این کار تضمین معرفی نیست."
                ]
            ],
            "insight" => [
                "try" => "نمونه",
                "guide" => "راهنمای نتیجه",
                "motion" => "حرکت پس‌زمینه",
                "wait" => "در حال دریافت اطلاعات…",
                "export" => "دریافت گزارش JSON",
                "retry" => "تعداد درخواست‌ها زیاد است. کمی بعد دوباره امتحان کنید.",
                "h" => "بررسی",
                "accent" => "سئوی سایت",
                "preview" => "پیش‌نمایش نتیجهٔ جست‌وجو",
                "title" => "عنوان صفحه",
                "desc" => "توضیحات متا",
                "draft" => "متن را اینجا امتحان کنید. تغییرات فقط در این پیش‌نمایش دیده می‌شوند. موتور جست‌وجو ممکن است متن دیگری انتخاب کند.",
                "lookup" => "استعلام دامنه"
            ],
            "meta_title" => "بررسی رایگان سئوی سایت، سرعت و تجربهٔ موبایل",
            "meta_description" => "آدرس یک صفحه را وارد کنید تا سئو، سرعت، امنیت و تجربهٔ موبایل را بسنجید و ببینید از کدام اصلاح شروع کنید.",
            "intro" => "گزارش برای همان صفحه‌ای است که وارد می‌کنید. مثلاً اگر صفحهٔ محصول در جست‌وجو دیده نمی‌شود، آدرس خود محصول را بررسی کنید. ممکن است عنوان، امکان خزش یا نسخهٔ موبایل آن با صفحهٔ اصلی تفاوت داشته باشد."
        ],
        "en" => [
            "steps" => [
                "Enter a public URL without passwords, tokens or private account links.",
                "Start with the action plan. Filter for errors and open each recommended fix.",
                "Save the report. After publishing fixes, audit the same URL again and compare the findings."
            ],
            "faq" => [
                [
                    "q" => "Does a high score guarantee rankings?",
                    "a" => "No. This is ServerNet’s technical score. Compare clicks and impressions for relevant queries on the same page in Search Console."
                ],
                [
                    "q" => "What should I fix first?",
                    "a" => "For a page intended for search, check for a successful HTTP response and unintended noindex directives first. Then align the title and content with the visitor’s question."
                ],
                [
                    "q" => "Why is the timing different on my phone?",
                    "a" => "The reported time measures document retrieval from the test server. A phone also processes images and scripts. Check mobile field data separately."
                ],
                [
                    "q" => "How can I help AI search understand my page?",
                    "a" => "Write the answer in readable text, support it with verifiable evidence and keep structured data consistent with visible content. Inclusion is not guaranteed."
                ]
            ],
            "insight" => [
                "try" => "Try",
                "guide" => "Read the report",
                "motion" => "Background motion",
                "wait" => "Fetching data…",
                "export" => "Download JSON",
                "retry" => "Too many requests. Please try again shortly.",
                "h" => "Website",
                "accent" => "SEO audit",
                "preview" => "Search result preview",
                "title" => "Page title",
                "desc" => "Meta description",
                "draft" => "Try different wording here. Edits only affect this preview. Search engines may choose other text.",
                "lookup" => "Look up domain"
            ],
            "meta_title" => "Free SEO checker for speed, search visibility and mobile UX",
            "meta_description" => "Enter a page URL to review SEO, speed, security and mobile usability. Get a prioritized list of fixes and a search preview.",
            "intro" => "Each audit covers one URL. If a product is missing from search, check the actual product page. Its title, crawl settings and mobile layout can differ from the homepage."
        ],
        "tr" => [
            "steps" => [
                "Parola veya erişim anahtarı içermeyen herkese açık bir URL girin.",
                "Eylem planından başlayın. Hataları filtreleyip çözüm önerilerini açın.",
                "Raporu kaydedin. Değişiklikleri yayımladıktan sonra aynı adresi tekrar inceleyip karşılaştırın."
            ],
            "faq" => [
                [
                    "q" => "Yüksek puan sıralamayı garanti eder mi?",
                    "a" => "Hayır. Bu ServerNet’in teknik puanıdır. Search Console’da aynı sayfanın ilgili sorgulardaki tıklama ve gösterimlerini karşılaştırın."
                ],
                [
                    "q" => "İlk olarak neyi düzeltmeliyim?",
                    "a" => "Aramada görünmesi gereken sayfada önce HTTP yanıtını ve yanlışlıkla eklenmiş noindex talimatını kontrol edin. Sonra başlığı ve içeriği kullanıcı ihtiyacına göre düzenleyin."
                ],
                [
                    "q" => "Süre neden telefonumdan farklı?",
                    "a" => "Bu süre test sunucusunun belgeyi indirme süresidir. Telefon ayrıca görselleri ve betikleri işler. Mobil saha verilerini ayrı inceleyin."
                ],
                [
                    "q" => "Yapay zekâ destekli arama için ne yapabilirim?",
                    "a" => "Yanıtı okunabilir metinle yazın, doğrulanabilir kanıt sunun ve yapılandırılmış veriyi görünür içerikle eşleştirin. Gösterim garantisi yoktur."
                ]
            ],
            "insight" => [
                "try" => "Örnek",
                "guide" => "Rapor rehberi",
                "motion" => "Arka plan hareketi",
                "wait" => "Veriler alınıyor…",
                "export" => "JSON indir",
                "retry" => "Çok fazla istek var. Biraz sonra tekrar deneyin.",
                "h" => "Web sitesi",
                "accent" => "SEO analizi",
                "preview" => "Arama sonucu önizlemesi",
                "title" => "Sayfa başlığı",
                "desc" => "Meta açıklama",
                "draft" => "Metni burada deneyin. Değişiklikler yalnızca önizlemede görünür. Arama motoru farklı bir metin seçebilir.",
                "lookup" => "Alan adını sorgula"
            ],
            "meta_title" => "Ücretsiz SEO, hız ve mobil uyumluluk testi",
            "meta_description" => "Bir sayfanın SEO, hız, güvenlik ve mobil deneyimini inceleyin. Öncelikli düzeltmeleri ve arama önizlemesini görün.",
            "intro" => "Her rapor tek URL içindir. Bir ürün aramada çıkmıyorsa ürün sayfasını inceleyin. Başlık, tarama ayarları ve mobil düzen ana sayfadan farklı olabilir."
        ],
        "ru" => [
            "steps" => [
                "Введите публичную ссылку без паролей и токенов доступа.",
                "Начните с плана действий. Отфильтруйте ошибки и откройте рекомендации.",
                "Сохраните отчёт. После публикации изменений повторите проверку того же адреса и сравните результаты."
            ],
            "faq" => [
                [
                    "q" => "Высокая оценка гарантирует позиции?",
                    "a" => "Нет. Это техническая оценка ServerNet. Сравните клики и показы страницы по нужным запросам в Search Console."
                ],
                [
                    "q" => "Что исправить в первую очередь?",
                    "a" => "Для публичной страницы проверьте успешный HTTP-ответ и отсутствие случайного noindex. Затем уточните заголовок и текст под запрос пользователя."
                ],
                [
                    "q" => "Почему время отличается от замера на телефоне?",
                    "a" => "Здесь измеряется получение документа с тестового сервера. Телефон ещё обрабатывает изображения и скрипты. Проверьте реальные мобильные данные отдельно."
                ],
                [
                    "q" => "Как помочь ИИ-поиску понять страницу?",
                    "a" => "Дайте ответ текстом, приведите проверяемые факты и согласуйте разметку с видимым содержимым. Показ не гарантирован."
                ]
            ],
            "insight" => [
                "try" => "Примеры",
                "guide" => "Как читать отчёт",
                "motion" => "Анимация фона",
                "wait" => "Получаем данные…",
                "export" => "Скачать JSON",
                "retry" => "Слишком много запросов. Попробуйте чуть позже.",
                "h" => "SEO-аудит",
                "accent" => "сайта",
                "preview" => "Предпросмотр в поиске",
                "title" => "Заголовок страницы",
                "desc" => "Метаописание",
                "draft" => "Изменения видны только здесь. Поисковик может выбрать другой текст для выдачи.",
                "lookup" => "Проверить домен"
            ],
            "meta_title" => "Бесплатный SEO-аудит, скорость и мобильная версия",
            "meta_description" => "Укажите адрес страницы, чтобы проверить SEO, скорость, безопасность и мобильную версию. Узнайте, что исправить в первую очередь.",
            "intro" => "Отчёт относится к одному URL. Если товара нет в поиске, проверьте его страницу. Заголовок, настройки обхода и мобильная вёрстка могут отличаться от главной."
        ],
        "az" => [
            "steps" => [
                "Şifrə və giriş açarı olmayan açıq səhifə ünvanını daxil edin.",
                "Fəaliyyət planından başlayın. Xətaları süzün və düzəliş təkliflərini açın.",
                "Hesabatı saxlayın. Düzəlişlərdən sonra eyni ünvanı yenidən yoxlayıb müqayisə edin."
            ],
            "faq" => [
                [
                    "q" => "Yüksək bal sıralamaya zəmanət verirmi?",
                    "a" => "Xeyr. Bu, ServerNet-in texniki balıdır. Search Console-da həmin səhifənin uyğun sorğular üzrə klik və göstərimlərini müqayisə edin."
                ],
                [
                    "q" => "Əvvəl nəyi düzəltməliyəm?",
                    "a" => "Axtarış üçün nəzərdə tutulan səhifənin HTTP cavabını və təsadüfi noindex göstərişini yoxlayın. Sonra başlığı və mətni istifadəçinin sualına uyğunlaşdırın."
                ],
                [
                    "q" => "Vaxt niyə telefonumdakı ilə fərqlidir?",
                    "a" => "Göstərici test serverinin sənədi alması üçün keçən vaxtdır. Telefon şəkilləri və skriptləri də emal edir. Real mobil məlumatları ayrıca yoxlayın."
                ],
                [
                    "q" => "Süni intellekt axtarışı üçün nə edə bilərəm?",
                    "a" => "Cavabı oxunaqlı mətnlə verin, yoxlanılan sübutlar əlavə edin və strukturlaşdırılmış məlumatları görünən məzmuna uyğunlaşdırın. Nəticəyə düşmək zəmanətli deyil."
                ]
            ],
            "insight" => [
                "try" => "Nümunə",
                "guide" => "Hesabat bələdçisi",
                "motion" => "Fon animasiyası",
                "wait" => "Məlumat alınır…",
                "export" => "JSON endir",
                "retry" => "Çox sorğu var. Bir az sonra yenidən yoxlayın.",
                "h" => "Saytın",
                "accent" => "SEO təhlili",
                "preview" => "Axtarış nəticəsinin önizləməsi",
                "title" => "Səhifə başlığı",
                "desc" => "Meta təsvir",
                "draft" => "Mətni burada sınayın. Dəyişiklik yalnız önizləmədə görünür. Axtarış sistemi başqa mətn seçə bilər.",
                "lookup" => "Domeni yoxla"
            ],
            "meta_title" => "Pulsuz SEO təhlili, sürət və mobil uyğunluq testi",
            "meta_description" => "Səhifənin SEO, sürət, təhlükəsizlik və mobil rahatlığını ölçün. İlk növbədə nələri düzəltməli olduğunuzu görün.",
            "intro" => "Hesabat bir URL üçündür. Məhsul axtarışda görünmürsə, onun öz səhifəsini yoxlayın. Başlıq, tarama ayarları və mobil görünüş ana səhifədən fərqlənə bilər."
        ],
        "fr" => [
            "steps" => [
                "Utilisez une URL publique sans mot de passe ni jeton d’accès.",
                "Commencez par le plan d’action. Filtrez les erreurs et ouvrez les conseils de correction.",
                "Enregistrez le rapport. Après publication des correctifs, analysez la même URL et comparez les résultats."
            ],
            "faq" => [
                [
                    "q" => "Une bonne note garantit-elle le classement ?",
                    "a" => "Non. Il s’agit de la note technique de ServerNet. Comparez les clics et impressions de cette page par requête dans Search Console."
                ],
                [
                    "q" => "Que corriger en premier ?",
                    "a" => "Pour une page destinée au référencement, vérifiez la réponse HTTP et tout noindex involontaire. Adaptez ensuite le titre et le contenu à la question du visiteur."
                ],
                [
                    "q" => "Pourquoi le temps diffère-t-il sur mon téléphone ?",
                    "a" => "Le temps indiqué mesure la récupération du document par le serveur de test. Un téléphone traite aussi images et scripts. Consultez séparément les données réelles sur mobile."
                ],
                [
                    "q" => "Comment faciliter la lecture par les moteurs IA ?",
                    "a" => "Rédigez une réponse lisible, apportez des preuves vérifiables et faites correspondre les données structurées au contenu visible. Aucune citation n’est garantie."
                ]
            ],
            "insight" => [
                "try" => "Exemples",
                "guide" => "Lire le rapport",
                "motion" => "Animation du fond",
                "wait" => "Collecte en cours…",
                "export" => "Télécharger le JSON",
                "retry" => "Trop de requêtes. Réessayez dans un instant.",
                "h" => "Audit SEO",
                "accent" => "du site",
                "preview" => "Aperçu du résultat de recherche",
                "title" => "Titre de la page",
                "desc" => "Méta-description",
                "draft" => "Testez votre texte ici. Seul cet aperçu change. Le moteur de recherche peut afficher un autre extrait.",
                "lookup" => "Consulter le domaine"
            ],
            "meta_title" => "Audit SEO gratuit, vitesse et expérience mobile",
            "meta_description" => "Saisissez l’URL d’une page pour évaluer son référencement, sa vitesse, sa sécurité et son ergonomie mobile. Identifiez les corrections prioritaires.",
            "intro" => "Chaque audit porte sur une URL. Si un produit est absent des résultats, analysez sa fiche. Le titre, les règles d’exploration et la mise en page mobile peuvent différer de l’accueil."
        ],
        "ar" => [
            "steps" => [
                "أدخل رابطًا عامًا خاليًا من كلمات المرور ورموز الدخول.",
                "ابدأ بخطة العمل، ثم صفِّ الأخطاء وافتح إرشادات الإصلاح.",
                "احفظ التقرير وبعد نشر الإصلاحات أعد فحص الرابط نفسه وقارن النتائج."
            ],
            "faq" => [
                [
                    "q" => "هل تضمن الدرجة العالية ترتيبًا أفضل؟",
                    "a" => "لا. هذه درجة تقنية من ServerNet. قارن النقرات ومرات الظهور للصفحة نفسها حسب عبارات البحث في Search Console."
                ],
                [
                    "q" => "ما الذي أصلحه أولًا؟",
                    "a" => "للصفحة المراد ظهورها في البحث، تأكد من نجاح استجابة HTTP وعدم وجود noindex غير مقصود. ثم اجعل العنوان والمحتوى يجيبان عن سؤال الزائر."
                ],
                [
                    "q" => "لماذا يختلف الوقت على هاتفي؟",
                    "a" => "يقيس الوقت جلب المستند من خادم الفحص. يعالج الهاتف أيضًا الصور والبرامج النصية. راجع بيانات مستخدمي الجوال الفعلية بشكل منفصل."
                ],
                [
                    "q" => "كيف أساعد محركات البحث بالذكاء الاصطناعي على فهم الصفحة؟",
                    "a" => "اكتب الإجابة بنص واضح وأرفق أدلة يمكن التحقق منها وطابق البيانات المنظمة مع المحتوى الظاهر. لا يضمن ذلك اختيار الصفحة."
                ]
            ],
            "insight" => [
                "try" => "مثال",
                "guide" => "دليل النتائج",
                "motion" => "حركة الخلفية",
                "wait" => "جارٍ جلب البيانات…",
                "export" => "تنزيل JSON",
                "retry" => "طلبات كثيرة. حاول مجددًا بعد قليل.",
                "h" => "فحص",
                "accent" => "سيو الموقع",
                "preview" => "معاينة نتيجة البحث",
                "title" => "عنوان الصفحة",
                "desc" => "الوصف التعريفي",
                "draft" => "جرّب صياغة مختلفة هنا. تتغير المعاينة فقط وقد يختار محرك البحث نصًا مختلفًا.",
                "lookup" => "استعلام عن النطاق"
            ],
            "meta_title" => "فحص سيو الموقع والسرعة وتجربة الجوال مجانًا",
            "meta_description" => "أدخل رابط صفحة لتقييم ظهورها في البحث وسرعتها وأمانها وتجربتها على الجوال، واعرف ما ينبغي إصلاحه أولًا.",
            "intro" => "يشمل التقرير رابطًا واحدًا. إذا غاب منتج عن البحث فافحص صفحته تحديدًا، فقد تختلف عن الرئيسية في العنوان وإعدادات الزحف وعرض الجوال."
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
