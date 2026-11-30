<?php

/*
|--------------------------------------------------------------------------
| ServerNet — ابزارهای جامع (هاب)
|--------------------------------------------------------------------------
| دو ابزار یکپارچه که همه‌ی زیرابزارهای DNS و شبکه را در یک صفحه جمع می‌کنند.
| صفحات تکی /lookup/{type} برای سئو باقی می‌مانند؛ این هاب‌ها تجربه‌ی
| یکپارچه و منوی تمیز می‌سازند.
|
| mode: dns (گزارش همه‌ی رکوردها) | network (تب‌های بررسی شبکه/امنیت)
*/

return [

    /* ------------------------------------------------------- گزارش کامل DNS */
    'dns' => [
        'icon' => 'db', 'mode' => 'dns',
        'fa' => [
            't' => 'بررسی کامل DNS', 'placeholder' => 'example.com', 'btn' => 'بررسی همه رکوردها',
            'meta_t' => 'بررسی کامل رکوردهای DNS دامنه — گزارش یکجا',
            'meta_d' => 'همه‌ی رکوردهای DNS یک دامنه را در یک گزارش ببینید؛ A، AAAA، MX، NS، TXT، CNAME، SOA و CAA یکجا، آنلاین و رایگان از resolver جهانی گوگل.',
            'h1a' => 'همه‌ی رکوردهای DNS دامنه،', 'h1b' => 'در یک نگاه.',
            'lead' => 'دامنه را وارد کنید تا همه‌ی رکوردهای مهم DNS — از IP و ایمیل تا نیم‌سرور و امنیت — در یک گزارش کامل و مرتب نمایش داده شوند.',
            'intro' => 'به‌جای بررسی تک‌تک رکوردها، این ابزار همه‌ی رکوردهای پرکاربرد DNS دامنه‌ی شما را در یک درخواست از resolver جهانی گوگل می‌خواند و کنار هم نشان می‌دهد: A و AAAA برای آدرس سرور، MX برای ایمیل، NS برای نیم‌سرور، TXT برای SPF و تأیید دامنه، CNAME، SOA و CAA. یک گزارش کامل برای عیب‌یابی سریع و بررسی سلامت DNS.',
            'faq' => [
                ['q' => 'این ابزار چه رکوردهایی را بررسی می‌کند؟', 'a' => 'همه‌ی رکوردهای پرکاربرد: A، AAAA، MX، NS، TXT، CNAME، SOA و CAA را یکجا در یک گزارش.'],
                ['q' => 'داده‌ها از کجا خوانده می‌شوند؟', 'a' => 'مستقیم از resolver جهانی گوگل (DNS-over-HTTPS)، پس نتیجه دقیق و مستقل از کش محلی شماست.'],
                ['q' => 'برای بررسی یک رکورد خاص چه کنم؟', 'a' => 'می‌توانید از صفحات تخصصی هر رکورد استفاده کنید؛ در انتهای همین صفحه به آن‌ها لینک داده‌ایم.'],
            ],
        ],
        'en' => [
            't' => 'Full DNS Lookup', 'placeholder' => 'example.com', 'btn' => 'Check all records',
            'meta_t' => 'Full DNS Records Lookup — All Records at Once',
            'meta_d' => 'See every DNS record of a domain in one report — A, AAAA, MX, NS, TXT, CNAME, SOA and CAA together, online and free from Google\'s global resolver.',
            'h1a' => 'Every DNS record of a domain,', 'h1b' => 'at a glance.',
            'lead' => 'Enter a domain to see all its important DNS records — from IP and email to nameservers and security — in one clean, complete report.',
            'intro' => 'Instead of checking records one by one, this tool reads all your domain\'s common DNS records in a single query from Google\'s global resolver and shows them side by side: A and AAAA for the server address, MX for email, NS for nameservers, TXT for SPF and domain verification, plus CNAME, SOA and CAA. A complete report for fast troubleshooting and DNS health checks.',
            'faq' => [
                ['q' => 'Which records does this tool check?', 'a' => 'All the common ones: A, AAAA, MX, NS, TXT, CNAME, SOA and CAA, together in one report.'],
                ['q' => 'Where is the data read from?', 'a' => 'Straight from Google\'s global resolver (DNS-over-HTTPS), so results are accurate and independent of your local cache.'],
                ['q' => 'How do I check a single record type?', 'a' => 'You can use the dedicated page for each record; we link to them at the bottom of this page.'],
            ],
        ],
        'tr' => [
            't' => 'Tam DNS Sorgu', 'placeholder' => 'example.com', 'btn' => 'Tüm kayıtları kontrol et',
            'meta_t' => 'Tam DNS Kayıt Sorgulama — Tüm Kayıtlar Bir Arada',
            'meta_d' => 'Bir alan adının tüm DNS kayıtlarını tek raporda görün — A, AAAA, MX, NS, TXT, CNAME, SOA ve CAA bir arada, ücretsiz.',
            'h1a' => 'Bir alan adının tüm DNS kayıtları,', 'h1b' => 'tek bakışta.',
            'lead' => 'Tüm önemli DNS kayıtlarını — IP ve e-postadan ad sunucularına ve güvenliğe — tek bir temiz raporda görmek için bir alan adı girin.',
            'intro' => 'Kayıtları tek tek kontrol etmek yerine, bu araç alan adınızın tüm yaygın DNS kayıtlarını Google\'ın küresel çözümleyicisinden tek sorguda okur ve yan yana gösterir: sunucu adresi için A ve AAAA, e-posta için MX, ad sunucuları için NS, SPF ve doğrulama için TXT, ayrıca CNAME, SOA ve CAA.',
            'faq' => [
                ['q' => 'Bu araç hangi kayıtları kontrol eder?', 'a' => 'Tüm yaygın kayıtlar: A, AAAA, MX, NS, TXT, CNAME, SOA ve CAA, tek raporda.'],
                ['q' => 'Veriler nereden okunuyor?', 'a' => 'Doğrudan Google\'ın küresel çözümleyicisinden (DNS-over-HTTPS), böylece sonuçlar yerel önbelleğinizden bağımsızdır.'],
                ['q' => 'Tek bir kayıt türünü nasıl kontrol ederim?', 'a' => 'Her kayıt için özel sayfayı kullanabilirsiniz; bu sayfanın altında bağlantı verdik.'],
            ],
        ],
        'ru' => [
            't' => 'Полная проверка DNS',
            'placeholder' => 'example.com',
            'btn' => 'Проверить все записи',
            'meta_t' => 'Полная проверка записей DNS — все записи в одном отчёте',
            'meta_d' => 'Посмотрите записи DNS домена в одном отчёте: A, AAAA, MX, NS, TXT, CNAME, SOA и CAA. Онлайн и бесплатно, через глобальный резолвер Google.',
            'h1a' => 'Все записи DNS домена',
            'h1b' => 'в одном отчёте.',
            'lead' => 'Введите домен, чтобы увидеть все его важные записи DNS — от IP-адресов и почты до серверов имён и параметров безопасности — в одном понятном отчёте.',
            'intro' => 'Вместо проверок по одной записи инструмент запрашивает распространённые записи DNS домена за один запрос к глобальному резолверу Google: A и AAAA для адресов сервера, MX для почты, NS для серверов имён, TXT для SPF и подтверждения домена, а также CNAME, SOA и CAA. Результаты собраны в одном отчёте для поиска неполадок и проверки DNS.',
            'faq' => [
                ['q' => 'Какие записи проверяет инструмент?', 'a' => 'Все распространённые записи: A, AAAA, MX, NS, TXT, CNAME, SOA и CAA в одном отчёте.'],
                ['q' => 'Откуда берутся данные?', 'a' => 'Напрямую из глобального резолвера Google (DNS-over-HTTPS), поэтому результаты точны и не зависят от вашего локального кэша.'],
                ['q' => 'Как проверить запись одного типа?', 'a' => 'Откройте отдельную страницу нужного типа записи. Ссылки находятся внизу этой страницы.'],
            ],
        ],
        'az' => [
            't' => 'Tam DNS yoxlaması',
            'placeholder' => 'example.com',
            'btn' => 'Bütün qeydləri yoxla',
            'meta_t' => 'Tam DNS yoxlaması — bütün qeydlər bir hesabatda',
            'meta_d' => 'Domenin DNS qeydlərinə bir hesabatda baxın: A, AAAA, MX, NS, TXT, CNAME, SOA və CAA. Google-un qlobal rezolveri vasitəsilə onlayn və ödənişsiz.',
            'h1a' => 'Domenin bütün DNS qeydləri',
            'h1b' => 'bir baxışda.',
            'lead' => 'Domeni daxil edin: IP ünvanlarından və e-poçtdan ad serverlərinə və təhlükəsizlik parametrlərinə qədər mühüm DNS qeydləri bir hesabatda göstərilir.',
            'intro' => 'Bu alət qeydləri ayrı-ayrılıqda yoxlamaq əvəzinə Google-un qlobal DNS sorğu xidməti vasitəsilə domenin geniş yayılmış qeydlərini bir sorğuda toplayır: server ünvanı üçün A və AAAA, e-poçt üçün MX, ad serverləri üçün NS, SPF və domenin təsdiqi üçün TXT, həmçinin CNAME, SOA və CAA. Nəticələr DNS problemlərini tez tapmaq üçün bir hesabatda göstərilir.',
            'faq' => [
                ['q' => 'Bu alət hansı qeydləri yoxlayır?', 'a' => 'Ən çox istifadə olunan A, AAAA, MX, NS, TXT, CNAME, SOA və CAA qeydlərini bir hesabatda göstərir.'],
                ['q' => 'Məlumat haradan alınır?', 'a' => 'Birbaşa Google-un qlobal rezolverindən (DNS-over-HTTPS); buna görə nəticələr dəqiqdir və yerli keşdən asılı deyil.'],
                ['q' => 'Yalnız bir qeyd növünü necə yoxlayım?', 'a' => 'Həmin qeyd növünün ayrıca səhifəsindən istifadə edin. Keçidlər bu səhifənin aşağısındadır.'],
            ],
        ],
        'fr' => [
            't' => 'Vérification DNS complète',
            'placeholder' => 'example.com',
            'btn' => 'Vérifier tous les enregistrements',
            'meta_t' => 'Vérification DNS complète — tous les enregistrements en une fois',
            'meta_d' => 'Consultez les enregistrements DNS d’un domaine dans un seul rapport : A, AAAA, MX, NS, TXT, CNAME, SOA et CAA. En ligne et gratuitement via le résolveur mondial de Google.',
            'h1a' => 'Tous les enregistrements DNS d’un domaine,',
            'h1b' => 'en un coup d’œil.',
            'lead' => 'Saisissez un domaine pour retrouver ses principaux enregistrements DNS dans un rapport clair, des adresses IP et du courrier aux serveurs de noms et à la sécurité.',
            'intro' => 'Au lieu de vérifier les enregistrements séparément, l’outil demande en une seule requête les types DNS courants au résolveur mondial de Google : A et AAAA pour les adresses du serveur, MX pour le courrier, NS pour les serveurs de noms, TXT pour SPF et la validation du domaine, ainsi que CNAME, SOA et CAA. Le rapport facilite le diagnostic rapide et le contrôle du DNS.',
            'faq' => [
                ['q' => 'Quels enregistrements cet outil vérifie-t-il ?', 'a' => 'Les types courants A, AAAA, MX, NS, TXT, CNAME, SOA et CAA figurent dans un même rapport.'],
                ['q' => 'D’où viennent les données ?', 'a' => 'Elles proviennent directement du résolveur mondial de Google (DNS-over-HTTPS) : les résultats sont précis et indépendants de votre cache local.'],
                ['q' => 'Comment vérifier un seul type d’enregistrement ?', 'a' => 'Utilisez la page dédiée à ce type d’enregistrement. Les liens se trouvent en bas de cette page.'],
            ],
        ],
        'ar' => [
            't' => 'فحص DNS الشامل',
            'placeholder' => 'example.com',
            'btn' => 'افحص جميع السجلات',
            'meta_t' => 'فحص سجلات DNS الشامل — جميع السجلات دفعة واحدة',
            'meta_d' => 'اطّلع على سجلات DNS لنطاقك في تقرير واحد: A وAAAA وMX وNS وTXT وCNAME وSOA وCAA، عبر الإنترنت ومجانًا باستخدام محلّل Google العالمي.',
            'h1a' => 'جميع سجلات DNS لنطاقك',
            'h1b' => 'في لمحة واحدة.',
            'lead' => 'أدخل اسم النطاق للاطّلاع على سجلات DNS المهمة في تقرير واضح، من عناوين IP والبريد الإلكتروني إلى خوادم الأسماء وإعدادات الأمان.',
            'intro' => 'بدلًا من فحص كل سجل على حدة، تجمع الأداة سجلات DNS الشائعة للنطاق في استعلام واحد عبر محلّل Google العالمي: A وAAAA لعناوين الخادم، وMX للبريد، وNS لخوادم الأسماء، وTXT لـ SPF والتحقق من النطاق، بالإضافة إلى CNAME وSOA وCAA. يسهّل التقرير تشخيص المشكلات سريعًا والتحقق من حالة DNS.',
            'faq' => [
                ['q' => 'ما السجلات التي تفحصها الأداة؟', 'a' => 'تجمع السجلات الشائعة A وAAAA وMX وNS وTXT وCNAME وSOA وCAA في تقرير واحد.'],
                ['q' => 'من أين تأتي البيانات؟', 'a' => 'مباشرةً من محلّل Google العالمي (DNS-over-HTTPS)، لذا فالنتائج دقيقة ولا تعتمد على ذاكرة التخزين المؤقت المحلية لديك.'],
                ['q' => 'كيف أفحص نوعًا واحدًا من السجلات؟', 'a' => 'استخدم الصفحة المخصصة لنوع السجل. ستجد الروابط أسفل هذه الصفحة.'],
            ],
        ],
    ],

    /* ------------------------------------------------------- شبکه و امنیت */
    'network' => [
        'icon' => 'shield', 'mode' => 'network',
        'checks' => ['ssl', 'dnssec', 'propagation', 'ping', 'ports', 'reverse'],
        'fa' => [
            't' => 'بررسی شبکه و امنیت', 'placeholder' => 'example.com', 'btn' => 'بررسی',
            'meta_t' => 'بررسی شبکه و امنیت دامنه — SSL، پورت، پینگ و DNSSEC',
            'meta_d' => 'ابزار جامع بررسی شبکه و امنیت: گواهی SSL، DNSSEC، انتشار DNS، پینگ، اسکن پورت و Reverse DNS، همه در یک صفحه، آنلاین و رایگان.',
            'h1a' => 'شبکه و امنیت دامنه را', 'h1b' => 'کامل بررسی کنید.',
            'lead' => 'یک دامنه یا IP وارد کنید و با یک کلیک بین بررسی‌های SSL، DNSSEC، انتشار DNS، پینگ، اسکن پورت و Reverse DNS جابه‌جا شوید.',
            'intro' => 'این ابزار همه‌ی بررسی‌های شبکه و امنیت را در یک صفحه جمع کرده است: اعتبار و انقضای گواهی SSL، وضعیت امضای DNSSEC، انتشار جهانی DNS، تأخیر و دسترس‌پذیری با پینگ، پورت‌های باز سرور و رکورد معکوس (PTR). کافی است دامنه را وارد و بررسی موردنظر را انتخاب کنید.',
            'faq' => [
                ['q' => 'چه بررسی‌هایی در این ابزار هست؟', 'a' => 'گواهی SSL، DNSSEC، انتشار DNS، پینگ و تأخیر، اسکن پورت و Reverse DNS — همه در یک صفحه.'],
                ['q' => 'اسکن پورت چه پورت‌هایی را بررسی می‌کند؟', 'a' => 'پورت‌های پرکاربرد سرور مثل SSH، HTTP، HTTPS، FTP، ایمیل و دیتابیس.'],
                ['q' => 'برای Reverse DNS چه چیزی وارد کنم؟', 'a' => 'برای بررسی معکوس یک آدرس IP وارد کنید تا نام دامنه‌ی متناظر (رکورد PTR) آن نمایش داده شود.'],
            ],
        ],
        'en' => [
            't' => 'Network & Security Check', 'placeholder' => 'example.com', 'btn' => 'Check',
            'meta_t' => 'Network & Security Check — SSL, Ports, Ping & DNSSEC',
            'meta_d' => 'An all-in-one network & security tool: SSL certificate, DNSSEC, DNS propagation, ping, port scan and reverse DNS — all on one page, online and free.',
            'h1a' => 'Check a domain\'s', 'h1b' => 'network & security in full.',
            'lead' => 'Enter a domain or IP and switch with one click between SSL, DNSSEC, DNS propagation, ping, port scan and reverse DNS checks.',
            'intro' => 'This tool brings every network and security check onto one page: SSL certificate validity and expiry, DNSSEC signing status, global DNS propagation, latency and reachability via ping, open server ports, and the reverse (PTR) record. Just enter a domain and pick the check you want.',
            'faq' => [
                ['q' => 'What checks are in this tool?', 'a' => 'SSL certificate, DNSSEC, DNS propagation, ping & latency, port scan and reverse DNS — all on one page.'],
                ['q' => 'Which ports does the scan check?', 'a' => 'Common server ports like SSH, HTTP, HTTPS, FTP, email and database ports.'],
                ['q' => 'What do I enter for reverse DNS?', 'a' => 'For a reverse lookup enter an IP address to see the hostname (PTR record) it maps to.'],
            ],
        ],
        'tr' => [
            't' => 'Ağ & Güvenlik Kontrolü', 'placeholder' => 'example.com', 'btn' => 'Kontrol et',
            'meta_t' => 'Ağ & Güvenlik Kontrolü — SSL, Port, Ping ve DNSSEC',
            'meta_d' => 'Hepsi bir arada ağ & güvenlik aracı: SSL sertifikası, DNSSEC, DNS yayılımı, ping, port tarama ve ters DNS — tek sayfada, ücretsiz.',
            'h1a' => 'Bir alan adının', 'h1b' => 'ağ ve güvenliğini tam kontrol edin.',
            'lead' => 'Bir alan adı veya IP girin ve SSL, DNSSEC, DNS yayılımı, ping, port tarama ve ters DNS kontrolleri arasında tek tıkla geçiş yapın.',
            'intro' => 'Bu araç tüm ağ ve güvenlik kontrollerini tek sayfada toplar: SSL sertifika geçerliliği ve bitişi, DNSSEC imzalama durumu, küresel DNS yayılımı, ping ile gecikme ve erişilebilirlik, açık sunucu portları ve ters (PTR) kayıt. Bir alan adı girin ve istediğiniz kontrolü seçin.',
            'faq' => [
                ['q' => 'Bu araçta hangi kontroller var?', 'a' => 'SSL sertifikası, DNSSEC, DNS yayılımı, ping ve gecikme, port tarama ve ters DNS — hepsi tek sayfada.'],
                ['q' => 'Tarama hangi portları kontrol eder?', 'a' => 'SSH, HTTP, HTTPS, FTP, e-posta ve veritabanı gibi yaygın sunucu portları.'],
                ['q' => 'Ters DNS için ne girmeliyim?', 'a' => 'Ters arama için, eşlendiği ana bilgisayar adını (PTR kaydı) görmek üzere bir IP adresi girin.'],
            ],
        ],
        'ru' => [
            't' => 'Проверка сети и безопасности',
            'placeholder' => 'example.com',
            'btn' => 'Проверить',
            'meta_t' => 'Проверка сети и безопасности — SSL, порты, пинг и DNSSEC',
            'meta_d' => 'Проверяйте сертификат SSL, DNSSEC, распространение DNS, пинг, порты и обратный DNS на одной странице, онлайн и бесплатно.',
            'h1a' => 'Полная проверка',
            'h1b' => 'сети и безопасности домена.',
            'lead' => 'Введите домен или IP-адрес. Между проверками SSL, DNSSEC, распространения DNS, пинга, портов и обратного DNS можно переключаться одним нажатием.',
            'intro' => 'На одной странице можно проверить действительность и срок действия сертификата SSL, наличие подписи DNSSEC, глобальное распространение DNS, задержку и доступность по пингу, открытые порты сервера и обратную запись (PTR). Введите домен и выберите нужную проверку.',
            'faq' => [
                ['q' => 'Какие проверки доступны?', 'a' => 'Сертификат SSL, DNSSEC, распространение DNS, пинг и задержка, проверка портов и обратный DNS — всё на одной странице.'],
                ['q' => 'Какие порты проверяются?', 'a' => 'Распространённые порты сервера для SSH, HTTP, HTTPS, FTP, электронной почты и баз данных.'],
                ['q' => 'Что вводить для обратного DNS?', 'a' => 'Введите IP-адрес, чтобы увидеть связанное с ним имя хоста (запись PTR).'],
            ],
        ],
        'az' => [
            't' => 'Şəbəkə və təhlükəsizlik yoxlaması',
            'placeholder' => 'example.com',
            'btn' => 'Yoxla',
            'meta_t' => 'Şəbəkə və təhlükəsizlik yoxlaması — SSL, portlar, ping və DNSSEC',
            'meta_d' => 'SSL sertifikatı, DNSSEC, DNS yayılması, ping, port yoxlaması və tərs DNS bir səhifədə, onlayn və ödənişsiz.',
            'h1a' => 'Domenin şəbəkəsini və təhlükəsizliyini',
            'h1b' => 'hərtərəfli yoxlayın.',
            'lead' => 'Domen və ya IP ünvanı daxil edin. Bir kliklə SSL, DNSSEC, DNS yayılması, ping, portlar və tərs DNS yoxlamaları arasında keçin.',
            'intro' => 'Bu alət bütün yoxlamaları bir səhifədə birləşdirir: SSL sertifikatının etibarlılığı və bitmə vaxtı, DNSSEC imzasının vəziyyəti, DNS qeydlərinin dünyada yayılması, ping ilə gecikmə və əlçatanlıq, serverin açıq portları və tərs qeyd (PTR). Domeni daxil edib lazımi yoxlamanı seçin.',
            'faq' => [
                ['q' => 'Alətdə hansı yoxlamalar var?', 'a' => 'SSL sertifikatı, DNSSEC, DNS yayılması, ping və gecikmə, port yoxlaması və tərs DNS — hamısı bir səhifədə.'],
                ['q' => 'Hansı portlar yoxlanır?', 'a' => 'SSH, HTTP, HTTPS, FTP, e-poçt və verilənlər bazası kimi xidmətlərin geniş istifadə olunan server portları.'],
                ['q' => 'Tərs DNS üçün nə daxil edim?', 'a' => 'IP ünvanını daxil edin ki, ona uyğun host adı (PTR qeydi) göstərilsin.'],
            ],
        ],
        'fr' => [
            't' => 'Contrôle réseau et sécurité',
            'placeholder' => 'example.com',
            'btn' => 'Vérifier',
            'meta_t' => 'Contrôle réseau et sécurité — SSL, ports, ping et DNSSEC',
            'meta_d' => 'Vérifiez le certificat SSL, DNSSEC, la propagation DNS, le ping, les ports et le DNS inverse, gratuitement et en ligne sur une seule page.',
            'h1a' => 'Vérifiez en détail',
            'h1b' => 'le réseau et la sécurité d’un domaine.',
            'lead' => 'Saisissez un domaine ou une adresse IP pour passer en un clic du certificat SSL à DNSSEC, à la propagation DNS, au ping, aux ports ou au DNS inverse.',
            'intro' => 'Cette page réunit la validité et l’expiration du certificat SSL, l’état de la signature DNSSEC, la propagation mondiale du DNS, la latence et l’accessibilité via ping, les ports ouverts du serveur et l’enregistrement inverse (PTR). Saisissez un domaine et choisissez le contrôle voulu.',
            'faq' => [
                ['q' => 'Quels contrôles sont disponibles ?', 'a' => 'Certificat SSL, DNSSEC, propagation DNS, ping et latence, contrôle des ports et DNS inverse : tout est sur la même page.'],
                ['q' => 'Quels ports sont contrôlés ?', 'a' => 'Les ports courants des serveurs, notamment ceux de SSH, HTTP, HTTPS, FTP, de la messagerie et des bases de données.'],
                ['q' => 'Que saisir pour le DNS inverse ?', 'a' => 'Saisissez une adresse IP pour voir le nom d’hôte correspondant (enregistrement PTR).'],
            ],
        ],
        'ar' => [
            't' => 'فحص الشبكة والأمان',
            'placeholder' => 'example.com',
            'btn' => 'افحص',
            'meta_t' => 'فحص الشبكة والأمان — SSL والمنافذ وقياس الاستجابة وDNSSEC',
            'meta_d' => 'افحص شهادة SSL وDNSSEC وانتشار DNS وقياس الاستجابة والمنافذ وDNS العكسي، عبر الإنترنت ومجانًا في صفحة واحدة.',
            'h1a' => 'افحص شبكة النطاق وأمانه',
            'h1b' => 'بصورة شاملة.',
            'lead' => 'أدخل نطاقًا أو عنوان IP للتنقل بنقرة واحدة بين فحص SSL وDNSSEC وانتشار DNS وقياس الاستجابة والمنافذ وDNS العكسي.',
            'intro' => 'تجمع الأداة في صفحة واحدة صلاحية شهادة SSL وتاريخ انتهائها، وحالة توقيع DNSSEC، وانتشار DNS عالميًا، وزمن الاستجابة وإمكانية الوصول عبر ping، والمنافذ المفتوحة على الخادم، والسجل العكسي (PTR). أدخل النطاق واختر الفحص المطلوب.',
            'faq' => [
                ['q' => 'ما الفحوص التي تتيحها الأداة؟', 'a' => 'فحص شهادة SSL وDNSSEC وانتشار DNS وإمكانية الوصول وزمن الاستجابة والمنافذ وDNS العكسي، في صفحة واحدة.'],
                ['q' => 'ما المنافذ التي يشملها الفحص؟', 'a' => 'منافذ الخوادم الشائعة مثل منافذ SSH وHTTP وHTTPS وFTP والبريد الإلكتروني وقواعد البيانات.'],
                ['q' => 'ماذا أدخل لفحص DNS العكسي؟', 'a' => 'أدخل عنوان IP لعرض اسم المضيف المرتبط به (سجل PTR).'],
            ],
        ],
    ],

];
