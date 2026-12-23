<?php

/**
 * محتوای مرجعِ APIِ نمایندگیِ دامنه — سه‌زبانه.
 *
 * ساختار:  key => [ locale => string|array ]
 *
 * ═══ چرا محتوا این‌جاست و نه در Blade ═══
 *
 * نسخهٔ اول این صفحه یک Blade فارسی‌تنها بود، با این استدلال که «مخاطبش
 * نمایندهٔ ایرانی است». آن استدلال غلط بود: `/en/developers` و
 * `/tr/developers` از قبل ساخته می‌شدند (روت داخلِ closureِ `$site` است) و
 * بازدیدکنندهٔ انگلیسی‌زبان یک صفحهٔ کاملاً فارسی می‌دید — که از نبودِ صفحه
 * بدتر است، چون به‌نظر می‌رسد سایت خراب است نه اینکه ترجمه ندارد.
 *
 * ═══ لحن ═══
 *
 * این یک مرجعِ یکپارچه‌سازی است، نه صفحهٔ بازاریابی. زبان **هنجاری** است:
 * «باید» یک الزامِ قراردادی است و نقضش رفتار را تعریف‌نشده می‌کند؛ «توصیه
 * می‌شود» یک قوّتِ پیشنهادی است. هر ادعا باید در کد قابلِ راستی‌آزمایی باشد.
 *
 * ⚠️ **هیچ عددی این‌جا نیست.** سقف‌ها، درصدها، دسترسی‌ها و فهرستِ عملیاتِ
 * ممنوع همه در Blade از `config()` خوانده می‌شوند. مستنداتی که عددش دستی
 * نوشته شود، اولین باری که تنظیمات عوض شود دروغ می‌گوید — و یکپارچه‌سازی‌ای
 * که بر اساسش نوشته شده، خرابی‌اش را ماه‌ها بعد نشان می‌دهد.
 *
 * ⚠️ رشته‌ها دو-نقل‌قولی‌اند چون متنِ انگلیسی و ترکی آپاستروف دارد. پس داخلِ
 * متن‌ها از نویسه‌های  "  و  $  استفاده نکنید.
 */

$localized = [

    // ═══════════════════════ سرصفحه ═══════════════════════

    "badge" => ["fa" => "API نسخهٔ ۱ — پایدار", "en" => "API v1 — stable", "tr" => "API v1 — kararli"],

    "title" => [
        "fa" => "مرجع API نمایندگی دامنه",
        "en" => "Domain Reseller API Reference",
        "tr" => "Alan Adi Bayilik API Referansi",
    ],

    "lead" => [
        "fa" => "یک رابطِ HTTP برای ثبت، تمدید و مدیریت دامنه با قیمتِ سطحِ نمایندگی شما — طراحی‌شده برای فراخوانیِ خودکار از سامانهٔ صورت‌حسابِ خودتان. ماژول‌های آمادهٔ WHMCS و ووکامرس روی همین رابط ساخته شده‌اند.",
        "en" => "An HTTP interface for registering, renewing and managing domains at your reseller tier price, designed to be driven automatically from your own billing system. The WHMCS and WooCommerce modules are built on this same interface.",
        "tr" => "Alan adlarini bayi seviyenizin fiyatiyla kaydetmek, yenilemek ve yonetmek icin bir HTTP arayuzu — kendi faturalama sisteminizden otomatik cagrilmak uzere tasarlandi.",
    ],

    "meta_desc" => [
        "fa" => "مرجع کامل API سرورنت برای نمایندگان دامنه: احراز هویت با توکن، استعلام قیمت، ثبت، تمدید، مدیریت نام‌سرور، کلید یکتاسازی و کدهای خطا — به‌همراه ماژول WHMCS و ووکامرس.",
        "en" => "Complete ServerNet domain reseller API reference: token authentication, price lookup, registration, renewal, nameserver management, idempotency and error codes, with WHMCS and WooCommerce modules.",
        "tr" => "ServerNet alan adi bayilik API referansi: token kimlik dogrulama, fiyat sorgulama, kayit, yenileme, ad sunucu yonetimi, idempotency ve hata kodlari.",
    ],

    // ═══════════════════════ فهرست کناری ═══════════════════════

    "project_guide_title" => [
        "fa" => "راهنمای توسعهٔ پروژهٔ سرورنت",
        "en" => "Contributing to ServerNet",
        "tr" => "ServerNet projesine katkı",
    ],

    "project_guide_summary" => [
        "fa" => "برای توسعهٔ سایت، از شاخهٔ develop در GitHub یک شاخهٔ کاری بسازید، تغییر را در مسیر مربوط در پروژه پیاده‌سازی و آزمایش کنید و Pull Request بفرستید. راهنمای مخزن، مسیر فایل‌ها، انتشار و روش بازگشت را توضیح می‌دهد.",
        "en" => "To work on the website, branch from develop on GitHub, implement and test the change in its project directory, then open a pull request. The repository guide covers file locations, deployment, and rollback.",
        "tr" => "Site üzerinde çalışmak için GitHub'da develop dalından bir çalışma dalı açın. Değişikliği ilgili proje dizininde uygulayıp test edin ve bir pull request oluşturun. Depo rehberinde dosya konumları, yayınlama ve geri alma adımları yer alır.",
    ],

    "project_guide_link" => [
        "fa" => "راهنمای مخزن در GitHub",
        "en" => "Repository guide on GitHub",
        "tr" => "GitHub depo rehberi",
    ],

    "tunnel_link" => [
        "fa" => "دنبال مدیریت کاربران تونل سرور اکسیت هستید؟ آن رابط مرجع خودش را دارد:",
        "en" => "Looking for exit server tunnel user management? That interface has its own reference:",
        "tr" => "Cikis sunucusu tunel kullanici yonetimi mi ariyorsunuz? O arayuzun kendi referansi var:",
    ],

    "tunnel_link_cta" => [
        "fa" => "مرجع API تونل سرور اکسیت",
        "en" => "Exit Server Tunnel API Reference",
        "tr" => "Cikis Sunucusu Tunel API Referansi",
    ],

    "toc_title" => ["fa" => "در این صفحه", "en" => "On this page", "tr" => "Bu sayfada"],

    "print" => ["fa" => "نسخهٔ PDF", "en" => "PDF version", "tr" => "PDF surumu"],
    "print_hint" => [
        "fa" => "نمای چاپی در برگهٔ تازه باز می‌شود؛ در پنجرهٔ چاپ مقصد را روی «ذخیره به‌صورت PDF» بگذارید.",
        "en" => "Opens the print view in a new tab; set the destination to Save as PDF in the print dialog.",
        "tr" => "Yazdirma gorunumu yeni sekmede acilir; yazdirma penceresinde hedefi PDF olarak kaydet yapin.",
    ],

    // ═══════════════════════ ۱ — آغاز به کار ═══════════════════════

    "s1" => ["fa" => "آغاز به کار", "en" => "Getting started", "tr" => "Baslangic"],

    "s1_steps" => [
        "fa" => [
            "حسابِ شما باید به‌عنوان نمایندهٔ دامنه فعال شده باشد. تا پیش از آن، نقاطِ پایانیِ دامنه پاسخِ مجازنبودن می‌دهند.",
            "در پنل کاربری، بخش امنیت، یک توکن API صادر کنید و دامنهٔ دسترسیِ آن را به کمترین چیزی که یکپارچه‌سازی‌تان لازم دارد محدود کنید.",
            "نشانی IP خروجیِ سرورِ خودتان را در فهرستِ مجازِ همان توکن ثبت کنید. توکنِ بدونِ محدودیتِ IP از هر نقطه‌ای قابلِ استفاده است.",
            "حساب را شارژ کنید. ثبت و تمدید در لحظهٔ فراخوانی از اعتبار تسویه می‌شوند و صورت‌حسابِ پس از مصرف وجود ندارد.",
            "فراخوانیِ آزمایشی به نقطهٔ پایانیِ سلامت بزنید و سطح و اعتبارِ برگشتی را با پنل مقایسه کنید.",
        ],
        "en" => [
            "Your account must be enabled as a domain reseller. Until then the domain endpoints return an authorization error.",
            "In your client panel, under Security, issue an API token and narrow its scope to the minimum your integration needs.",
            "Add the egress IP of your own server to that token allowlist. A token without an IP restriction is usable from anywhere.",
            "Fund the account. Registrations and renewals settle against your credit at call time; there is no post-paid billing.",
            "Make a test call to the health endpoint and reconcile the returned tier and balance against the panel.",
        ],
        "tr" => [
            "Hesabinizin alan adi bayisi olarak etkinlestirilmesi gerekir; aksi halde uc noktalar yetki hatasi doner.",
            "Musteri panelinde Guvenlik bolumunden bir API token uretin ve kapsamini entegrasyonunuzun asgari ihtiyacina daraltin.",
            "Kendi sunucunuzun cikis IP sini o tokenin izin listesine ekleyin. IP kisiti olmayan bir token her yerden kullanilabilir.",
            "Hesabi fonlayin. Kayit ve yenileme cagri aninda kredinizden tahsil edilir; sonradan odemeli faturalama yoktur.",
            "Saglik uc noktasina bir test cagrisi yapin ve donen kademe ile bakiyeyi panelle karsilastirin.",
        ],
    ],

    "s1_warn" => [
        "fa" => "متنِ خامِ توکن تنها یک بار، در لحظهٔ صدور، نمایش داده می‌شود. ما فقط چکیدهٔ رمزنگاریِ آن را نگه می‌داریم و بازیابی‌اش از نظرِ محاسباتی ممکن نیست. توکنِ گم‌شده را باید باطل و توکنِ تازه صادر کرد؛ ابطال آنی است و بر توکن‌های دیگرِ همان حساب اثری ندارد.",
        "en" => "The raw token is displayed once, at issue time. We retain only its cryptographic digest, and recovery is computationally infeasible. A lost token must be revoked and replaced; revocation is immediate and does not affect the other tokens on the account.",
        "tr" => "Ham token yalnizca uretim aninda bir kez gosterilir. Yalnizca kriptografik ozetini sakliyoruz ve geri getirilmesi hesaplama acisindan mumkun degildir.",
    ],

    // ═══════════════════════ ۲ — احراز هویت ═══════════════════════

    "s2" => ["fa" => "احراز هویت و دامنهٔ دسترسی", "en" => "Authentication and scope", "tr" => "Kimlik dogrulama ve kapsam"],

    "s2_p" => [
        "fa" => "احراز هویت با توکنِ حامل در هدرِ Authorization انجام می‌شود. نشست، کوکی و CSRF در کار نیست؛ هر درخواست مستقل و بی‌حالت است. توکن نباید در نشانیِ URL، پارامترِ پرس‌وجو یا کدِ سمتِ مرورگر قرار بگیرد، چون در لاگِ سرور، لاگِ شبکهٔ توزیعِ محتوا و تاریخچهٔ مرورگر ثبت می‌شود.",
        "en" => "Authentication uses a bearer token in the Authorization header. There is no session, cookie or CSRF layer; every request is independent and stateless. The token must never appear in a URL path, a query parameter or browser-side code, where it would be recorded in server logs, CDN logs and browser history.",
        "tr" => "Kimlik dogrulama Authorization basligindaki bearer token ile yapilir. Oturum, cerez veya CSRF katmani yoktur; her istek bagimsiz ve durumsuzdur. Token asla URL de veya tarayici kodunda yer almamalidir.",
    ],

    "s2_scopes" => ["fa" => "دامنه‌های دسترسی", "en" => "Scopes", "tr" => "Kapsamlar"],

    /*
     * ⚠️ ترجمهٔ دسترسی‌ها، **نه** فهرستشان.
     *
     * فهرست از `CustomerApiToken::ABILITIES` می‌آید و Blade روی همان حلقه
     * می‌زند، پس دسترسیِ تازه خودبه‌خود در مستندات ظاهر می‌شود. این آرایه فقط
     * متنِ هر کلید را سه‌زبانه می‌کند و اگر کلیدی این‌جا نباشد، توضیحِ فارسیِ
     * خودِ مدل چاپ می‌شود — یعنی «ترجمه ندارد»، نه «نامرئی است».
     */
    "s2_scope_desc" => [
        "fa" => [], // خودِ ABILITIES فارسی است
        "en" => [
            "read" => "read the account profile, services, invoices and credit balance",
            "domains:read" => "read the domain portfolio, availability and tier pricing",
            "domains:write" => "register and renew domains — settles against account credit",
            "domains:manage" => "modify nameservers and the auto-renew flag on existing domains",
            "tunnel:read" => "read the WireGuard-over-TCP accounts of your exit server",
            "tunnel:write" => "create and remove tunnel accounts — the private key is returned once and never stored",
        ],
        "tr" => [
            "read" => "hesap profili, hizmetler, faturalar ve kredi bakiyesini okuma",
            "domains:read" => "alan adi portfoyu, uygunluk ve kademe fiyatlarini okuma",
            "domains:write" => "alan adi kaydi ve yenileme — hesap kredisinden tahsil edilir",
            "domains:manage" => "mevcut alan adlarinda ad sunucu ve otomatik yenileme degisikligi",
            "tunnel:read" => "cikis sunucunuzun WireGuard-over-TCP hesaplarini okuma",
            "tunnel:write" => "tunel hesabi olusturma ve silme — ozel anahtar yalnizca bir kez doner",
        ],
    ],

    "s2_note" => [
        "fa" => "دسترسیِ نوشتن به‌طور ضمنی شاملِ خواندن است؛ عکسِ آن هرگز برقرار نیست. توصیهٔ ما صدورِ توکنِ جداگانه به‌ازای هر محیط است — یکی فقط‌خواندنی برای گزارش‌گیری، یکی نوشتنی و مقیدشده به IP برای سرورِ صورت‌حساب. توکنِ لورفتهٔ فقط‌خواندنی هیچ هزینه‌ای تولید نمی‌کند.",
        "en" => "Write scope implies read scope; the converse never holds. We recommend issuing a separate token per environment — one read-only for reporting, one write and IP-bound for the billing host. A leaked read-only token cannot incur cost.",
        "tr" => "Yazma kapsami okuma kapsamini icerir; tersi asla gecerli degildir. Her ortam icin ayri token uretmenizi oneririz.",
    ],

    // ═══════════════════════ ۳ — قرارداد پاسخ ═══════════════════════

    "s3" => ["fa" => "قرارداد پاسخ", "en" => "Response contract", "tr" => "Yanit sozlesmesi"],

    "s3_p" => [
        "fa" => "هر پاسخ یک پوششِ JSON با شکلِ ثابت دارد. منطقِ شرطیِ سرویس‌گیرنده باید روی شناسهٔ ماشین‌خوانِ error بنشیند، نه روی متنِ message. متن قابلِ بومی‌سازی و ویرایش است و بخشی از قراردادِ پایدار نیست؛ شناسه‌ها بخشی از قرارداد نسخهٔ ۱ هستند و تا انتشارِ نسخهٔ بعدی حذف یا تغییرِ معنا نمی‌دهند.",
        "en" => "Every response is a JSON envelope with a fixed shape. Client branching must key on the machine-readable error identifier, never on the message text. Message text is localizable and editable and is not part of the stable contract; identifiers are part of the v1 contract and will not be removed or redefined before a new major version.",
        "tr" => "Her yanit sabit bicimli bir JSON zarfidir. Istemci mantigi mesaj metnine degil, makine tarafindan okunabilen error tanimlayicisina gore dallanmalidir.",
    ],

    "s3_warn" => [
        "fa" => "به کدِ وضعیتِ HTTP به‌تنهایی اتکا نکنید؛ همیشه فیلدِ ok را ارزیابی کنید. این یک محافظه‌کاریِ نظری نیست: چند سرویسِ بالادستیِ همین زنجیره — از جمله رجیسترار و درگاهِ پرداخت — روی خطا هم کدِ ۲۰۰ برمی‌گردانند و نتیجهٔ واقعی را فقط در بدنه می‌گذارند. سرویس‌گیرنده‌ای که فقط کدِ وضعیت را می‌سنجد، شکست را موفقیت می‌خواند.",
        "en" => "Do not rely on the HTTP status code alone; always evaluate the ok field. This is not theoretical caution: several upstream services in this same chain, the registrar and the payment gateway among them, return 200 on failure and place the real outcome only in the body. A client that inspects only the status code will read a failure as a success.",
        "tr" => "Yalnizca HTTP durum koduna guvenmeyin; her zaman ok alanini degerlendirin. Bu zincirdeki bazi ust servisler hatada bile 200 dondurur.",
    ],

    // ═══════════════════════ ۴ — نقاط پایانی ═══════════════════════

    "s4" => ["fa" => "نقاط پایانی", "en" => "Endpoints", "tr" => "Uc noktalar"],

    "s4_check" => ["fa" => "استعلام موجودی و قیمت", "en" => "Availability and pricing", "tr" => "Uygunluk ve fiyatlandirma"],

    "s4_state_warn" => [
        "fa" => "منطقِ سرویس‌گیرنده باید روی state تصمیم بگیرد، نه روی بولینِ available. مقدارِ unchecked به‌معنای «استعلام قطعی نشد» است و باید مثلِ یک خطای گذرا با تلاشِ دوباره برخورد شود، نه مثلِ «ثبت‌شده». تقلیلِ این شش حالت به یک بولین یک بار در همین سامانه به کاربران گفت نامِ انتخابی‌شان گرفته شده در حالی که آزاد بود.",
        "en" => "Client logic must branch on state, not on the available boolean. The value unchecked means the lookup did not resolve and must be treated as a transient condition eligible for retry, not as taken. Collapsing these six states into one boolean once told users in this very system that their preferred name was gone while it was in fact available.",
        "tr" => "Istemci mantigi available booleanina degil state alanina gore dallanmalidir. unchecked degeri sorgunun sonuclanmadigi anlamina gelir ve gecici bir durum olarak ele alinmalidir.",
    ],

    "s4_states" => [
        "fa" => [
            "free" => "قابلِ ثبت",
            "premium" => "قابلِ ثبت، با قیمت‌گذاریِ پرمیومِ رجیستری",
            "taken" => "ثبت‌شده",
            "unchecked" => "استعلام قطعی نشد — قابلِ تلاشِ دوباره",
            "unsupported" => "این پسوند در کاتالوگِ فروشِ ما نیست",
            "no_price" => "قابلِ ثبت، ولی قیمتِ قابلِ اتکا در دسترس نیست",
        ],
        "en" => [
            "free" => "registrable",
            "premium" => "registrable, at registry premium pricing",
            "taken" => "already registered",
            "unchecked" => "lookup did not resolve — retryable",
            "unsupported" => "the extension is not in our sales catalogue",
            "no_price" => "registrable, but no reliable price is available",
        ],
        "tr" => [
            "free" => "kaydedilebilir",
            "premium" => "kaydedilebilir, registry premium fiyatiyla",
            "taken" => "zaten kayitli",
            "unchecked" => "sorgu sonuclanmadi — tekrar denenebilir",
            "unsupported" => "uzanti satis katalogumuzda degil",
            "no_price" => "kaydedilebilir, ancak guvenilir fiyat yok",
        ],
    ],

    "s4_floor_note" => [
        "fa" => "پرچمِ price_floored با مقدارِ درست یعنی تخفیفِ سطحِ شما روی آن پسوند به‌طور کامل اعمال نشده، چون قیمتِ حاصل به کفِ حاشیهٔ ما رسیده است. این وضعیت پنهان نمی‌شود و در بخشِ قیمت‌گذاری کامل توضیح داده شده.",
        "en" => "A true price_floored flag means your tier discount was not fully applied on that extension because the resulting price reached our margin floor. The condition is never hidden; it is described in full in the pricing section.",
        "tr" => "price_floored degeri true ise, kademe indiriminiz o uzantida tam uygulanmamistir cunku fiyat marj tabanimiza ulasmistir.",
    ],

    "s4_register" => ["fa" => "ثبت دامنه", "en" => "Registration", "tr" => "Kayit"],

    "s4_order_states" => [
        "fa" => [
            "registered" => ["حالتِ نهایی — دامنه نزدِ رجیستری ثبت شده", "اقدامِ دیگری لازم نیست"],
            "pending" => ["حالتِ غیرنهایی — سفارش پذیرفته و در صفِ اجراست", "با فاصلهٔ فزاینده وضعیتِ دامنه را استعلام کنید؛ سفارشِ تازه ندهید"],
            "manual" => ["حالتِ غیرنهایی — نیازمند بررسیِ انسانی نزدِ ما", "مبلغ نگهداری می‌شود و نتیجه اعلام خواهد شد"],
            "failed" => ["حالتِ نهایی — ثبت انجام نشد", "مبلغ به‌طور کامل به اعتبارِ شما بازگردانده می‌شود"],
        ],
        "en" => [
            "registered" => ["terminal — the domain is registered at the registry", "no further action"],
            "pending" => ["non-terminal — the order is accepted and queued", "poll the domain endpoint with increasing backoff; do not re-order"],
            "manual" => ["non-terminal — held for human review on our side", "the amount is held and the outcome will be reported"],
            "failed" => ["terminal — registration did not complete", "the amount is returned to your credit in full"],
        ],
        "tr" => [
            "registered" => ["nihai — alan adi registry de kayitli", "baska islem gerekmez"],
            "pending" => ["nihai degil — siparis kabul edildi ve kuyrukta", "artan araliklarla sorgulayin; yeniden siparis vermeyin"],
            "manual" => ["nihai degil — tarafimizda insan incelemesinde", "tutar tutulur ve sonuc bildirilir"],
            "failed" => ["nihai — kayit tamamlanmadi", "tutar tamamen kredinize iade edilir"],
        ],
    ],

    "s4_pending_warn" => [
        "fa" => "حالتِ pending یک شکست نیست و نباید مثلِ شکست پردازش شود. تفسیرِ آن به‌عنوان خطا و ارسالِ سفارشِ دوباره می‌تواند دامنه‌ای را که همان لحظه در حالِ ثبت است دوباره خریداری کند. کلیدِ یکتاسازی دقیقاً برای مهارِ همین حالت طراحی شده و ارسالِ آن روی هر عملیاتِ پولی شرطِ درستیِ یکپارچه‌سازی است.",
        "en" => "The pending state is not a failure and must not be handled as one. Interpreting it as an error and re-submitting can purchase a domain that is being registered at that very moment. The idempotency key exists precisely to contain this case, and sending one on every billable operation is a correctness requirement.",
        "tr" => "pending bir hata degildir ve oyle islenmemelidir. Hata sanip yeniden gondermek, o anda kaydedilmekte olan alan adini ikinci kez satin alabilir.",
    ],

    // ═══════════════════════ ۵ — یکتاسازی ═══════════════════════

    "s5" => ["fa" => "یکتاسازی و تلاش دوباره", "en" => "Idempotency and retries", "tr" => "Idempotency ve yeniden deneme"],

    "s5_p" => [
        "fa" => "سرور درخواستِ بدونِ هدرِ Idempotency-Key را هم می‌پذیرد، ولی در آن حالت **هیچ محافظتی در برابرِ تکرار وجود ندارد**؛ بنابراین ارسالِ آن روی هر عملیاتِ پولی شرطِ درستیِ هر یکپارچه‌سازی است. کلید حداکثر ۸۰ نویسه است و پیش از انجامِ کار روی یک ایندکسِ یکتای پایگاه‌داده تصاحب می‌شود، پس دو درخواستِ هم‌زمان با یک کلید هرگز به دو تراکنشِ مالی منجر نمی‌شوند. پاسخِ بازپخش‌شده از نظرِ محتوا با پاسخِ اصلی یکسان است و پرچمِ replayed دارد. اگر تلاشِ اول با خطا تمام شود کلید آزاد می‌شود — یکتاسازی یعنی «یک کار دو بار انجام نشود»، نه «یک خطا تا ابد تکرار شود».",
        "en" => "The server accepts requests without an Idempotency-Key header, but in that case **no duplicate protection applies whatsoever**; sending one on every billable operation is therefore a correctness requirement of any integration. The key is at most 80 characters and is claimed on a unique database index before any work is performed, so two concurrent requests carrying the same key can never produce two financial transactions. A replayed response is identical in substance to the original and carries a replayed flag. If the first attempt ends in an error the key is released — idempotency means one operation is not performed twice, not that one error is repeated forever.",
        "tr" => "Sunucu Idempotency-Key basligi olmayan istekleri de kabul eder, ancak bu durumda hicbir tekrar korumasi uygulanmaz; bu nedenle her ucretli islemde gonderilmesi her entegrasyonun dogruluk sartidir. Anahtar en fazla 80 karakterdir ve is yapilmadan once benzersiz bir veritabani indeksinde talep edilir.",
    ],

    "s5_warn_title" => [
        "fa" => "کلیدِ تمدید باید تاریخِ انقضای جاری را در خود داشته باشد",
        "en" => "A renewal key must incorporate the current expiry date",
        "tr" => "Yenileme anahtari mevcut bitis tarihini icermelidir",
    ],

    "s5_warn" => [
        "fa" => "اگر کلید تنها از نامِ دامنه مشتق شود، تمدیدِ دورهٔ بعدیِ همان دامنه کلیدِ یکسانی تولید می‌کند. سرور آن را تکراری تشخیص می‌دهد و پاسخِ دورهٔ قبل را بازپخش می‌کند: سامانهٔ شما موفقیت ثبت می‌کند، مشتری پرداخت می‌کند، و هیچ تمدیدی نزدِ رجیستری انجام نمی‌شود. این خرابی تا روزِ انقضا هیچ نشانه‌ای تولید نمی‌کند. کلید باید دستِ‌کم شاملِ نامِ دامنه، تاریخِ انقضای جاری و تعدادِ سال باشد.",
        "en" => "If the key is derived from the domain name alone, the next period renewal of the same domain produces an identical key. The server treats it as a repeat and replays the previous response: your system records success, the customer is charged, and no renewal takes place at the registry. This failure emits no signal until the expiry date. The key must incorporate at least the domain name, the current expiry date and the term in years.",
        "tr" => "Anahtar yalnizca alan adindan turetilirse, bir sonraki donem yenilemesi ayni anahtari uretir ve onceki yanit tekrar oynatilir: sisteminiz basari kaydeder, musteri odeme yapar ve registry de hicbir yenileme gerceklesmez.",
    ],

    "s5_note" => [
        "fa" => "برای تلاشِ دوباره از عقب‌نشینیِ نمایی با پراکندگیِ تصادفی استفاده کنید و همان کلید را نگه دارید؛ کلیدِ تازه در تلاشِ دوباره کلِ محافظت را خنثی می‌کند. ماژول‌های رسمیِ ما این کلید را خودشان می‌سازند و نگه می‌دارند.",
        "en" => "Retry with exponential backoff and jitter, reusing the same key; minting a fresh key on retry defeats the entire guarantee. Our official modules construct and persist this key for you.",
        "tr" => "Ayni anahtari koruyarak ussel geri cekilme ve jitter ile yeniden deneyin; yeniden denemede yeni anahtar uretmek tum garantiyi bozar.",
    ],

    // ═══════════════════════ ۶ — خطاها ═══════════════════════

    "s6" => ["fa" => "شناسه‌های خطا", "en" => "Error identifiers", "tr" => "Hata tanimlayicilari"],

    "s6_rows" => [
        "fa" => [
            "missing_token" => "هدرِ Authorization ارسال نشده",
            "invalid_token" => "توکن شناسایی نشد",
            "token_expired" => "توکن منقضی شده — توکنِ تازه صادر کنید",
            "token_revoked" => "توکن باطل شده است",
            "ip_not_allowed" => "IP مبدأ در فهرستِ مجازِ این توکن نیست",
            "insufficient_scope" => "توکن دامنهٔ دسترسیِ لازم را ندارد",
            "panel_only" => "این عملیات از رابطِ برنامه‌نویسی در دسترس نیست",
            "insufficient_credit" => "اعتبار کافی نیست — مبلغِ لازم و موجودی در فیلدِ data آمده",
            "daily_cap_reached" => "سقفِ خرجِ روزانهٔ حساب پر شده است",
            "already_registered" => "دامنه در پرتفویِ فعالِ ما موجود است",
            "renewal_in_progress" => "تمدیدی برای همین دامنه در جریان است",
            "request_in_progress" => "درخواستی با همین کلیدِ یکتاسازی هنوز در حالِ پردازش است",
            "tld_blocked" => "ثبت در این پسوند موقتاً معلق است؛ هیچ مبلغی کسر نشد",
            "tld_not_sold" => "این پسوند در کاتالوگِ فروش نیست",
            "registrant_incomplete" => "مشخصاتِ مالکِ ثبت‌شده در حسابِ شما ناقص است",
            "no_price" => "قیمتِ قابلِ اتکا در دسترس نیست",
            "lookup_failed" => "استعلام از رجیسترار قطعی نشد — قابلِ تلاشِ دوباره",
            "registrar_rejected" => "رجیسترار تغییرِ درخواستی را نپذیرفت",
            "validation_failed" => "بارِ درخواست معتبر نیست — جزئیاتِ هر فیلد در data",
            "bad_idempotency_key" => "کلیدِ یکتاسازی از ۸۰ نویسه بلندتر است",
            "conflict" => "همین کلیدِ یکتاسازی قبلاً برای درخواستِ دیگری مصرف شده",
            "invalid_domain" => "نامِ دامنه از نظرِ نحوی معتبر نیست",
            "not_found" => "این دامنه در حسابِ شما نیست",
            "not_registered" => "دامنه هنوز نزدِ رجیسترار ثبت نشده — عملیاتِ مدیریتی روی آن ممکن نیست",
            "not_active" => "فقط دامنهٔ فعال تمدید می‌شود",
            "already_yours" => "دامنه از قبل در حسابِ خودِ شماست",
            "account_inactive" => "حسابِ نمایندگی در دسترس نیست",
            "order_failed" => "سفارش کامل نشد — هیچ مبلغی کسر نشده است",
        ],
        "en" => [
            "missing_token" => "no Authorization header was sent",
            "invalid_token" => "the token was not recognised",
            "token_expired" => "the token has expired — issue a new one",
            "token_revoked" => "the token has been revoked",
            "ip_not_allowed" => "the source IP is not on this token allowlist",
            "insufficient_scope" => "the token lacks the required scope",
            "panel_only" => "this operation is not exposed over the API",
            "insufficient_credit" => "insufficient credit — required and available amounts are in data",
            "daily_cap_reached" => "the account daily spend cap is exhausted",
            "already_registered" => "the domain is present in our active portfolio",
            "renewal_in_progress" => "a renewal for this domain is already running",
            "request_in_progress" => "a request with this idempotency key is still processing",
            "tld_blocked" => "registration in this extension is temporarily suspended; nothing was charged",
            "tld_not_sold" => "the extension is not in the sales catalogue",
            "registrant_incomplete" => "the registrant details on your account are incomplete",
            "no_price" => "no reliable price is available",
            "lookup_failed" => "the registrar lookup did not resolve — retryable",
            "registrar_rejected" => "the registrar refused the requested change",
            "validation_failed" => "the request payload is invalid — per-field detail is in data",
            "bad_idempotency_key" => "the idempotency key exceeds 80 characters",
            "conflict" => "this idempotency key was already consumed by a different request",
            "invalid_domain" => "the domain name is not syntactically valid",
            "not_found" => "the domain is not in your account",
            "not_registered" => "the domain is not yet registered at the registrar — management operations are unavailable",
            "not_active" => "only an active domain can be renewed",
            "already_yours" => "the domain is already in your own account",
            "account_inactive" => "the reseller account is unavailable",
            "order_failed" => "the order did not complete — nothing was charged",
        ],
        "tr" => [
            "missing_token" => "Authorization basligi gonderilmedi",
            "invalid_token" => "token taninmadi",
            "token_expired" => "token suresi doldu — yenisini uretin",
            "token_revoked" => "token iptal edilmis",
            "ip_not_allowed" => "kaynak IP bu tokenin izin listesinde degil",
            "insufficient_scope" => "token gerekli kapsama sahip degil",
            "panel_only" => "bu islem API uzerinden sunulmuyor",
            "insufficient_credit" => "kredi yetersiz — gereken ve mevcut tutarlar data alaninda",
            "daily_cap_reached" => "hesabin gunluk harcama limiti tukendi",
            "already_registered" => "alan adi aktif portfoyumuzde mevcut",
            "renewal_in_progress" => "bu alan adi icin yenileme zaten calisiyor",
            "request_in_progress" => "bu idempotency anahtarli istek hala isleniyor",
            "tld_blocked" => "bu uzantida kayit gecici olarak askida; ucret alinmadi",
            "tld_not_sold" => "uzanti satis katalogunda degil",
            "registrant_incomplete" => "hesabinizdaki kayit sahibi bilgileri eksik",
            "no_price" => "guvenilir fiyat yok",
            "lookup_failed" => "kayit sirketi sorgusu sonuclanmadi — tekrar denenebilir",
            "registrar_rejected" => "kayit sirketi istenen degisikligi reddetti",
            "validation_failed" => "istek govdesi gecersiz — alan bazli ayrinti data icinde",
            "bad_idempotency_key" => "idempotency anahtari 80 karakteri asiyor",
            "conflict" => "bu idempotency anahtari baska bir istek tarafindan kullanilmis",
            "invalid_domain" => "alan adi sozdizimsel olarak gecersiz",
            "not_found" => "alan adi hesabinizda degil",
            "not_registered" => "alan adi kayit sirketinde henuz kayitli degil — yonetim islemleri kullanilamaz",
            "not_active" => "yalnizca aktif bir alan adi yenilenebilir",
            "already_yours" => "alan adi zaten kendi hesabinizda",
            "account_inactive" => "bayi hesabi kullanilamiyor",
            "order_failed" => "siparis tamamlanmadi — ucret alinmadi",
        ],
    ],

    // ═══════════════════════ ۷ — قیمت‌گذاری ═══════════════════════

    "s7" => ["fa" => "قیمت‌گذاری و سطح‌بندی", "en" => "Pricing and tiers", "tr" => "Fiyatlandirma ve kademeler"],

    "s7_p" => [
        "fa" => "قیمتی که API برمی‌گرداند بهایِ خریدِ شماست: قیمتِ خرده‌فروشی پس از کسرِ تخفیفِ سطح. سطح از دو سنجه به‌طور هم‌زمان مشتق می‌شود — حجمِ خریدِ دوازده ماهِ گذشته و تعدادِ دامنهٔ فعالِ پرتفویتان — و روزانه بازبینی می‌گردد. قیمتِ برگشتی از استعلام تضمینِ اجرا نیست؛ مرجعِ تسویه همان استعلامِ تازه‌ای است که در لحظهٔ سفارش انجام می‌شود.",
        "en" => "The price returned by the API is your buying price: retail less the tier discount. The tier is derived from two metrics simultaneously — your trailing twelve month purchase volume and your active portfolio size — and is reviewed daily. A quoted price is not an execution guarantee; settlement is authoritative against the fresh quote taken at order time.",
        "tr" => "API nin dondurdugu fiyat alis fiyatinizdir: perakende eksi kademe indirimi. Kademe, son on iki aylik hacim ve aktif portfoy buyuklugunden ayni anda turetilir.",
    ],

    "s7_bullets" => [
        "fa" => [
            "ارتقا آنی است و در همان لحظه‌ای اعمال می‌شود که حجمِ خرید از آستانه عبور کند.",
            "تنزل تدریجی است: افتِ حجم ابتدا مهلت می‌گیرد و سپس حداکثر یک پله اعمال می‌شود. این عدمِ تقارن عمدی است.",
            "سطحِ جاری، فاصله تا آستانهٔ بعدی و تاریخِ آخرین بازبینی در پنلِ نمایندگی و در پاسخِ نقطهٔ پایانیِ سلامت در دسترس است.",
        ],
        "en" => [
            "Upgrades are immediate and apply the moment purchase volume crosses a threshold.",
            "Downgrades are gradual: a drop in volume first enters a grace period, then moves at most one step. The asymmetry is deliberate.",
            "Your current tier, the distance to the next threshold and the last review date are available in the reseller panel and in the health endpoint response.",
        ],
        "tr" => [
            "Yukseltmeler aninda uygulanir.",
            "Dususler kademelidir: once ek sure, sonra en fazla bir basamak. Bu asimetri kasitlidir.",
            "Mevcut kademeniz ve bir sonraki esige uzakliginiz bayi panelinde ve saglik uc noktasi yanitinda mevcuttur.",
        ],
    ],

    "s7_floor_title" => [
        "fa" => "کفِ حاشیه",
        "en" => "The margin floor",
        "tr" => "Marj tabani",
    ],

    "s7_floor" => [
        "fa" => "حاشیهٔ سودِ ما به‌ازای هر پسوند متفاوت است و از ساختارِ هزینهٔ همان رجیستری می‌آید. روی پسوندهای کم‌حاشیه — که در عمل پرتقاضاترین‌ها هم هستند — تخفیفِ سطحِ شما تنها تا کفی اعمال می‌شود که بالای بهایِ تمام‌شدهٔ ما بماند. هر جا این کف فعال شود، پاسخِ API پرچمِ price_floored را درست می‌گذارد و درصدِ مؤثرِ اعمال‌شده را جداگانه برمی‌گرداند.",
        "en" => "Our margin varies per extension and follows the cost structure of the registry concerned. On thin-margin extensions — in practice also the highest demand ones — your tier discount applies only down to a floor that remains above our landed cost. Wherever that floor engages, the API sets price_floored true and returns the effective applied percentage separately.",
        "tr" => "Marjimiz uzantiya gore degisir ve ilgili registry nin maliyet yapisini izler. Dusuk marjli uzantilarda indirim yalnizca maliyetimizin ustunde kalan bir tabana kadar uygulanir.",
    ],

    "s7_floor_why" => [
        "fa" => "افشای این محدودیت یک تصمیمِ آگاهانه است. کفِ اعلام‌نشده اختلافی می‌سازد که سرویس‌گیرنده نمی‌تواند حسابش را ببندد و تنها راهِ کشفش مغایرت‌گیریِ دستیِ فاکتورهاست — یعنی همان چیزی که یک برنامهٔ وفاداری قرار بود از بین ببرد.",
        "en" => "Disclosing this constraint is a deliberate choice. An undeclared floor produces a discrepancy the client cannot reconcile, discoverable only by manually auditing invoices — precisely the work a loyalty programme is meant to eliminate.",
        "tr" => "Bu kisitin acikca belirtilmesi bilincli bir tercihtir. Beyan edilmemis bir taban, istemcinin mutabakat yapamayacagi bir fark uretir.",
    ],

    // ═══════════════════════ ۸ — محدودیت‌ها ═══════════════════════

    "s8" => ["fa" => "سهمیه‌ها و محدودیت‌ها", "en" => "Quotas and limits", "tr" => "Kotalar ve limitler"],

    "s8_rows" => [
        "fa" => ["read" => "درخواست‌های خواندنی", "check" => "استعلام قیمت و موجودی", "write" => "عملیات نوشتنی",
                 "years" => "بیشینهٔ دورهٔ هر سفارش (سال)", "tokens" => "بیشینهٔ توکنِ فعالِ هم‌زمان", "min" => "دقیقه"],
        "en" => ["read" => "read requests", "check" => "availability and price lookups", "write" => "write operations",
                 "years" => "maximum term per order (years)", "tokens" => "maximum concurrent active tokens", "min" => "minute"],
        "tr" => ["read" => "okuma istekleri", "check" => "uygunluk ve fiyat sorgulari", "write" => "yazma islemleri",
                 "years" => "siparis basina azami sure (yil)", "tokens" => "azami es zamanli aktif token", "min" => "dakika"],
    ],

    "s8_note" => [
        "fa" => "عبور از سقفِ نرخ پاسخِ ۴۲۹ می‌گیرد و باید با عقب‌نشینی مدیریت شود، نه با فراخوانیِ موازیِ بیشتر. افزون بر این، هر حساب یک سقفِ خرجِ روزانه دارد که در پنلِ نمایندگی قابلِ تنظیمِ رو به پایین است. این سقف یک محافظِ محدودکنندهٔ خسارت است: در سناریوی افشای توکن، بیشینهٔ زیانِ ممکن پیش از آنکه کسی متوجه شود به همان عدد محدود می‌مانَد. توصیه می‌شود آن را روی چند برابرِ گردشِ روزانهٔ واقعی‌تان تنظیم کنید، نه بیشتر.",
        "en" => "Exceeding a rate limit returns 429 and must be handled with backoff, not with additional concurrency. Each account additionally carries a daily spend cap, adjustable downward in the reseller panel. This cap is a blast-radius control: in a token compromise scenario it bounds the maximum loss achievable before anyone notices. We recommend setting it to a small multiple of your genuine daily turnover, not higher.",
        "tr" => "Hiz limitinin asilmasi 429 doner ve daha fazla es zamanlilikla degil geri cekilmeyle yonetilmelidir. Ayrica her hesabin gunluk harcama limiti vardir.",
    ],

    // ═══════════════════════ ۹ — عمداً نیست ═══════════════════════

    "s9" => ["fa" => "عملیاتِ عمداً خارج از رابط", "en" => "Deliberately out of scope", "tr" => "Bilerek kapsam disi"],

    "s9_p" => [
        "fa" => "موارد زیر پیاده‌سازی‌نشده نیستند؛ آگاهانه از سطحِ دسترسیِ توکن کنار گذاشته شده‌اند. معیار روشن است: عملیاتی که با یک توکنِ افشاشده کنترلِ دامنهٔ مشتریِ نهایی را منتقل می‌کند، تنها با احرازِ انسانی در پنل انجام می‌شود. قفلِ انتقال از رابط فقط قابلِ روشن‌شدن است — عملیاتی که محافظت اضافه می‌کند بی‌خطر است، عملیاتی که محافظت را برمی‌دارد نیست.",
        "en" => "The following are not unimplemented; they are deliberately excluded from the token surface. The criterion is explicit: any operation that, with a compromised token, transfers control of an end customer domain is performed only under human authentication in the panel. The transfer lock can be enabled over the API but never disabled — an operation that adds protection is safe, one that removes it is not.",
        "tr" => "Asagidakiler eksik degil, token yuzeyinden bilerek cikarilmistir. Olcut acik: ele gecirilmis bir tokenla son musteri alan adinin kontrolunu devreden her islem yalnizca panelde insan dogrulamasiyla yapilir.",
    ],

    /* همان قاعده برای `panel_only_operations` در config — فهرست از config، متن از این‌جا. */
    "s9_desc" => [
        "fa" => [],
        "en" => [
            "auth_code" => "the transfer authorization (EPP) code is the bearer credential for domain ownership; returned over an API it persists in your application logs, CDN logs and error trackers.",
            "transfer_unlock" => "disabling the transfer lock is the necessary first step of moving a domain to another registrar.",
            "registrant_change" => "changing the registrant is a transfer of legal ownership, not an update of contact details.",
        ],
        "tr" => [
            "auth_code" => "transfer yetki (EPP) kodu alan adi sahipliginin hamiline kimlik bilgisidir; API den donerse kayitlarda kalici olur.",
            "transfer_unlock" => "transfer kilidini kaldirmak alan adini baska bir kayit sirketine tasimanin ilk adimidir.",
            "registrant_change" => "kayit sahibini degistirmek yasal sahiplik devridir, iletisim bilgisi guncellemesi degil.",
        ],
    ],

    "s9_extra" => [
        "fa" => ["dns" => "مدیریت رکوردهای DNS در دامنهٔ این رابط نیست؛ نام‌سرورِ خودتان یا ارائه‌دهندهٔ DNS دلخواهتان را ست کنید."],
        "en" => ["dns" => "DNS record management is outside the scope of this interface; delegate to your own nameservers or DNS provider."],
        "tr" => ["dns" => "DNS kayit yonetimi bu arayuzun kapsami disindadir; kendi ad sunucularinizi delege edin."],
    ],

    "s9_registrant" => [
        "fa" => "در نسخهٔ جاری، مالکِ ثبت‌شده نزدِ رجیستری حسابِ نمایندگیِ شماست، نه مشتریِ نهایی. اگر ماژول یا کدِ شما مشخصاتِ تماسِ مشتری را ارسال کند، این فیلدها نادیده گرفته و ذخیره نمی‌شوند. انتقالِ دادهٔ هویتیِ مشتریِ نهایی به یک مسیرِ دادهٔ مستقل نیاز دارد — رضایتِ صریح، توافق‌نامهٔ پردازش، سیاستِ نگهداری و مسیرِ حذف — و تا آماده‌شدنِ آن، پذیرشِ خاموشِ چنین داده‌ای بدتر از نپذیرفتنش است.",
        "en" => "In the current version the registry-side registrant is your reseller account, not your end customer. If your module or code sends customer contact fields, they are ignored and not persisted. Carrying end-customer identity data requires an independent data path — explicit consent, a processing agreement, a retention policy and an erasure route — and until that exists, silently accepting such data would be worse than refusing it.",
        "tr" => "Mevcut surumde registry tarafindaki kayit sahibi bayi hesabinizdir, son musteriniz degil. Gonderilen musteri iletisim alanlari yok sayilir ve saklanmaz.",
    ],

    "s9_ir" => [
        "fa" => "پسوندهای ملیِ ایران از این مسیر عرضه نمی‌شوند. بهایِ آنها از راهِ رجیسترارِ بین‌المللی چند ده برابرِ تعرفهٔ مستقیمِ ایرنیک است، پس استعلامشان حالتِ unsupported برمی‌گرداند و اساساً هیچ قیمتی تولید نمی‌شود. این محدودیتِ عرضه است، نه محدودیتِ فنی، و در نقشهٔ راه پیگیری می‌شود.",
        "en" => "Iranian national extensions are not offered through this channel. Their cost through an international registrar is many times the direct IRNIC tariff, so a lookup returns unsupported and no price is generated at all. This is a supply constraint rather than a technical one, and it is tracked on the roadmap.",
        "tr" => "Iran ulusal uzantilari bu kanaldan sunulmaz; sorgu unsupported doner ve hic fiyat uretilmez. Bu teknik degil tedarik kaynakli bir kisittir.",
    ],

    // ═══════════════════════ ۱۰ — ماژول‌ها ═══════════════════════

    "s10" => ["fa" => "ماژول‌های رسمی", "en" => "Official modules", "tr" => "Resmi moduller"],

    "s10_p" => [
        "fa" => "دو پیاده‌سازیِ مرجع نگهداری می‌شوند که همین رابط را مصرف می‌کنند و هر دو از پنلِ نمایندگی قابلِ دریافت‌اند. اگر پشتهٔ شما یکی از این دو است، ماژول را به یکپارچه‌سازیِ دست‌نویس ترجیح دهید: محافظ‌های مالی از پیش در آنها پیاده شده‌اند.",
        "en" => "Two reference implementations are maintained against this interface, both downloadable from the reseller panel. If your stack is one of these two, prefer the module over a hand-written integration: the financial safeguards are already implemented in it.",
        "tr" => "Bu arayuze karsi iki referans uygulama surdurulmektedir; ikisi de bayi panelinden indirilebilir. Yiginiz bunlardan biriyse el yazimi entegrasyon yerine modulu tercih edin.",
    ],

    "s10_whmcs" => [
        "fa" => "یک ماژولِ رجیسترارِ استاندارد. در پوشهٔ رجیسترارهای WHMCS قرار می‌گیرد و تنها به توکن نیاز دارد. استعلام، ثبت، تمدید، مدیریت نام‌سرور، قفلِ انتقال، همگام‌سازیِ وضعیت و درون‌ریزیِ جدولِ قیمت را پوشش می‌دهد و کلیدِ یکتاسازی را — با احتسابِ تاریخِ انقضا — خودش می‌سازد.",
        "en" => "A standard registrar module. It installs into the WHMCS registrars directory and requires only the token. It covers lookup, registration, renewal, nameserver management, transfer lock, status synchronisation and price-table import, and constructs the idempotency key itself, expiry date included.",
        "tr" => "Standart bir registrar modulu. WHMCS registrar dizinine kurulur ve yalnizca token gerektirir. Sorgu, kayit, yenileme, ad sunucu, transfer kilidi ve fiyat aktarimini kapsar.",
    ],

    "s10_wp" => [
        "fa" => "یک افزونهٔ وردپرس با یکپارچگیِ اختیاریِ ووکامرس. کدِ کوتاه رابطِ جستجو را رندر می‌کند؛ با ووکامرسِ فعال، دامنه به سبد افزوده می‌شود، مشتری از درگاهِ خودِ شما پرداخت می‌کند و ثبت پس از تأییدِ پرداخت به‌طور خودکار اجرا می‌شود. افزونه روی نصبِ بدونِ ووکامرس هم بی‌خطا بالا می‌آید.",
        "en" => "A WordPress plugin with optional WooCommerce integration. A shortcode renders the search interface; with WooCommerce active the domain enters the cart, the customer pays through your own gateway, and registration executes automatically once payment is confirmed. The plugin also loads cleanly on installations without WooCommerce.",
        "tr" => "Istege bagli WooCommerce entegrasyonlu bir WordPress eklentisi. Kisa kod arama arayuzunu olusturur; odeme onaylandiginda kayit otomatik calisir.",
    ],

    "s10_guards_title" => [
        "fa" => "سه محافظِ مالی که ماژول‌ها پیاده کرده‌اند — و یکپارچه‌سازیِ دست‌نویس هم باید بکند",
        "en" => "Three financial safeguards the modules implement — and a hand-written integration must implement too",
        "tr" => "Modullerin uyguladigi uc finansal koruma — el yazimi entegrasyonun da uygulamasi gerekir",
    ],

    "s10_guards" => [
        "fa" => [
            "قیمت هرگز از سمتِ مرورگر پذیرفته نمی‌شود. در لحظهٔ افزودن به سبد، قیمت مجدداً از این رابط استعلام و جایگزین می‌شود. بی‌این محافظ، یک درخواستِ دست‌ساز می‌تواند دامنه‌ای گران را به مبلغِ دلخواه واردِ سبد کند؛ تسویه با بهایِ واقعی از اعتبارِ شما انجام می‌شود و مابه‌التفاوت زیانِ شماست.",
            "پیش از اجرای ثبت، بهایِ خرید با مبلغِ لحظهٔ سفارش مقایسه می‌شود. اگر افزایش از آستانهٔ تعریف‌شده بگذرد، ثبتِ خودکار انجام نمی‌شود و سفارش برای تصمیمِ انسانی معلق می‌مانَد. فاصلهٔ میانِ افزودن به سبد و پرداخت می‌تواند روزها باشد و در آن فاصله نرخِ ارز جابه‌جا می‌شود.",
            "کلیدِ یکتاسازی از شناسهٔ سطرِ سفارش مشتق می‌شود، نه از شناسهٔ سفارش. یک سفارش می‌تواند چند دامنه داشته باشد و ووکامرس یک سفارش را از چند مسیرِ مستقل — وب‌هوکِ درگاه، بازگشتِ کاربر و تغییرِ دستیِ مدیر — پرداخت‌شده علامت می‌زند.",
        ],
        "en" => [
            "A price is never accepted from the browser. At add-to-cart time the price is re-quoted from this interface and substituted. Without this safeguard a hand-crafted request can place an expensive domain into the cart at an arbitrary amount; settlement still draws the true cost from your credit and the difference is your loss.",
            "Before registration executes, the buying price is compared against the amount quoted at order time. If the increase exceeds a configured tolerance, automatic registration is skipped and the order is held for a human decision. Days can elapse between add-to-cart and payment, and exchange rates move in that window.",
            "The idempotency key is derived from the order line identifier, not the order identifier. One order may contain several domains, and WooCommerce marks a single order paid through several independent paths: the gateway webhook, the customer return, and a manual status change by an administrator.",
        ],
        "tr" => [
            "Fiyat asla tarayicidan kabul edilmez; sepete ekleme aninda bu arayuzden yeniden sorgulanir ve degistirilir.",
            "Kayit yurutulmeden once alis fiyati siparis anindaki tutarla karsilastirilir; artis tanimli tolerani asarsa otomatik kayit atlanir ve siparis insan karari icin bekletilir.",
            "Idempotency anahtari siparis kimliginden degil siparis satiri kimliginden turetilir; bir siparis birden fazla alan adi icerebilir ve WooCommerce bir siparisi birden fazla bagimsiz yoldan odenmis isaretler.",
        ],
    ],

    // ═══════════════════════ ۱۱ — نقشهٔ راه ═══════════════════════

    "s11" => ["fa" => "نقشهٔ راه", "en" => "Roadmap", "tr" => "Yol haritasi"],

    "s11_p" => [
        "fa" => "موارد زیر برنامه‌ریزی شده‌اند ولی هنوز در رابطِ نسخهٔ ۱ منتشر نشده‌اند. تا لحظهٔ انتشار، فراخوانیِ نقطهٔ پایانیِ متناظر پاسخِ ۴۰۴ می‌گیرد. افزودنِ نقطهٔ پایانیِ تازه یک تغییرِ سازگار است و نسخهٔ رابط را بالا نمی‌برد؛ سرویس‌گیرندهٔ شما نباید با دیدنِ فیلدِ ناشناخته در پاسخ خطا بدهد.",
        "en" => "The following are planned but not yet published in the v1 interface. Until release, calling the corresponding endpoint returns 404. Adding an endpoint is a backward-compatible change and does not increment the interface version; your client must not error on encountering an unknown field in a response.",
        "tr" => "Asagidakiler planlanmistir ancak v1 arayuzunde henuz yayinlanmamistir. Yayina kadar ilgili uc nokta 404 doner. Uc nokta eklemek geriye donuk uyumlu bir degisikliktir.",
    ],

    "s11_rows" => [
        "fa" => [
            "transfer" => "انتقالِ دامنه از رجیسترارِ دیگر — ارسالِ کدِ انتقال، پیگیریِ وضعیتِ درخواست و تسویهٔ سالِ اضافه‌شده. در دستِ توسعه است. توجه: نقطهٔ پایانیِ فهرستِ پسوندها از هم‌اکنون قیمتِ انتقال را برمی‌گرداند تا بتوانید جدولِ قیمتِ خود را کامل بسازید؛ ولی عملیاتِ انتقال هنوز قابلِ فراخوانی نیست.",
            "ir" => "عرضهٔ پسوندهای ملیِ ایران از راهِ اتصالِ مستقیم، به‌جای رجیسترارِ بین‌المللی.",
            "webhook" => "اعلانِ رویداد به نشانیِ شما، تا برای تغییرِ حالتِ سفارش‌های غیرنهایی به استعلامِ دوره‌ای نیاز نباشد.",
            "contact" => "مسیرِ دادهٔ مالکِ ثبت‌شده به تفکیکِ مشتریِ نهایی، همراه با سازوکارِ رضایت و حذف.",
        ],
        "en" => [
            "transfer" => "inbound domain transfer — submitting the authorization code, tracking request state and settling the added year. In development. Note that the TLD listing endpoint already returns a transfer price so you can build a complete price table; the transfer operation itself is not yet callable.",
            "ir" => "supply of Iranian national extensions through a direct connection rather than an international registrar.",
            "webhook" => "event delivery to an endpoint of yours, removing the need to poll for state changes on non-terminal orders.",
            "contact" => "a per-end-customer registrant data path, with the accompanying consent and erasure mechanics.",
        ],
        "tr" => [
            "transfer" => "gelen alan adi transferi — yetki kodunun gonderilmesi, istek durumunun izlenmesi ve eklenen yilin tahsili. Gelistirme asamasinda. TLD listeleme uc noktasi transfer fiyatini simdiden dondurur; ancak transfer islemi henuz cagrilabilir degildir.",
            "ir" => "Iran ulusal uzantilarinin uluslararasi kayit sirketi yerine dogrudan baglantiyla saglanmasi.",
            "webhook" => "kendi uc noktaniza olay iletimi; nihai olmayan siparisler icin surekli sorgulama gereksinimini kaldirir.",
            "contact" => "son musteri bazinda kayit sahibi veri yolu, ilgili riza ve silme mekanizmalariyla.",
        ],
    ],
];

$localized['badge']['fr'] ??= 'API v1 — stable';
$localized['title']['fr'] ??= 'Référence de l\'API revendeur de domaines';
$localized['lead']['fr'] ??= 'Une interface HTTP pour enregistrer, renouveler et gérer des domaines au tarif de votre palier revendeur, conçue pour être pilotée automatiquement depuis votre propre système de facturation. Les modules WHMCS et WooCommerce reposent sur cette même interface.';
$localized['meta_desc']['fr'] ??= 'Référence complète de l\'API revendeur de domaines ServerNet : authentification par jeton, consultation des prix, enregistrement, renouvellement, gestion des serveurs de noms, idempotence et codes d\'erreur, avec les modules WHMCS et WooCommerce.';
$localized['project_guide_title']['fr'] ??= 'Contribuer à ServerNet';
$localized['project_guide_summary']['fr'] ??= 'Pour travailler sur le site web, créez une branche depuis develop sur GitHub, implémentez et testez la modification dans son répertoire de projet, puis ouvrez une pull request. Le guide du dépôt couvre l\'emplacement des fichiers, le déploiement et le retour arrière.';
$localized['project_guide_link']['fr'] ??= 'Guide du dépôt sur GitHub';
$localized['tunnel_link']['fr'] ??= 'Vous cherchez la gestion des utilisateurs du tunnel de serveur de sortie ? Cette interface dispose de sa propre référence :';
$localized['tunnel_link_cta']['fr'] ??= 'Référence de l\'API du tunnel de serveur de sortie';
$localized['toc_title']['fr'] ??= 'Sur cette page';
$localized['print']['fr'] ??= 'Version PDF';
$localized['print_hint']['fr'] ??= 'Ouvre la vue d\'impression dans un nouvel onglet ; choisissez Enregistrer au format PDF comme destination dans la boîte de dialogue d\'impression.';
$localized['s1']['fr'] ??= 'Premiers pas';
$localized['s1_steps']['fr'][0] ??= 'Votre compte doit être activé en tant que revendeur de domaines. Jusque-là, les points de terminaison de domaine renvoient une erreur d\'autorisation.';
$localized['s1_steps']['fr'][1] ??= 'Dans votre panneau client, sous Sécurité, émettez un jeton d\'API et restreignez sa portée au minimum nécessaire à votre intégration.';
$localized['s1_steps']['fr'][2] ??= 'Ajoutez l\'IP de sortie de votre propre serveur à la liste d\'autorisation de ce jeton. Un jeton sans restriction d\'IP est utilisable depuis n\'importe où.';
$localized['s1_steps']['fr'][3] ??= 'Approvisionnez le compte. Les enregistrements et renouvellements sont réglés sur votre crédit au moment de l\'appel ; il n\'y a pas de facturation postpayée.';
$localized['s1_steps']['fr'][4] ??= 'Effectuez un appel de test au point de terminaison de santé et rapprochez le palier et le solde renvoyés avec ceux du panneau.';
$localized['s1_warn']['fr'] ??= 'Le jeton brut n\'est affiché qu\'une seule fois, au moment de son émission. Nous ne conservons que son empreinte cryptographique, et sa récupération est informatiquement irréalisable. Un jeton perdu doit être révoqué et remplacé ; la révocation est immédiate et n\'affecte pas les autres jetons du compte.';
$localized['s2']['fr'] ??= 'Authentification et portée';
$localized['s2_p']['fr'] ??= 'L\'authentification utilise un jeton bearer dans l\'en-tête Authorization. Il n\'y a ni session, ni cookie, ni couche CSRF ; chaque requête est indépendante et sans état. Le jeton ne doit jamais apparaître dans un chemin d\'URL, un paramètre de requête ou du code côté navigateur, où il serait enregistré dans les journaux du serveur, les journaux du CDN et l\'historique du navigateur.';
$localized['s2_scopes']['fr'] ??= 'Portées';
$localized['s2_scope_desc']['fr']['read'] ??= 'lire le profil du compte, les services, les factures et le solde de crédit';
$localized['s2_scope_desc']['fr']['domains:read'] ??= 'lire le portefeuille de domaines, la disponibilité et les tarifs du palier';
$localized['s2_scope_desc']['fr']['domains:write'] ??= 'enregistrer et renouveler des domaines — réglé sur le crédit du compte';
$localized['s2_scope_desc']['fr']['domains:manage'] ??= 'modifier les serveurs de noms et l\'indicateur de renouvellement automatique sur les domaines existants';
$localized['s2_scope_desc']['fr']['tunnel:read'] ??= 'lire les comptes WireGuard-over-TCP de votre serveur de sortie';
$localized['s2_scope_desc']['fr']['tunnel:write'] ??= 'créer et supprimer des comptes de tunnel — la clé privée est renvoyée une seule fois et jamais stockée';
$localized['s2_note']['fr'] ??= 'La portée d\'écriture implique la portée de lecture ; l\'inverse n\'est jamais vrai. Nous recommandons d\'émettre un jeton distinct par environnement — un en lecture seule pour le reporting, un en écriture lié à une IP pour l\'hôte de facturation. Un jeton en lecture seule divulgué ne peut pas engendrer de coût.';
$localized['s3']['fr'] ??= 'Contrat de réponse';
$localized['s3_p']['fr'] ??= 'Chaque réponse est une enveloppe JSON de forme fixe. Le branchement côté client doit se baser sur l\'identifiant d\'erreur lisible par machine, jamais sur le texte du message. Le texte du message est localisable et modifiable et ne fait pas partie du contrat stable ; les identifiants font partie du contrat v1 et ne seront ni supprimés ni redéfinis avant une nouvelle version majeure.';
$localized['s3_warn']['fr'] ??= 'Ne vous fiez pas au seul code de statut HTTP ; évaluez toujours le champ ok. Ce n\'est pas une prudence théorique : plusieurs services en amont dans cette même chaîne, dont le registraire et la passerelle de paiement, renvoient 200 en cas d\'échec et ne placent le résultat réel que dans le corps de la réponse. Un client qui n\'inspecte que le code de statut lira un échec comme un succès.';
$localized['s4']['fr'] ??= 'Points de terminaison';
$localized['s4_check']['fr'] ??= 'Disponibilité et tarification';
$localized['s4_state_warn']['fr'] ??= 'La logique client doit se baser sur l\'état, et non sur le booléen available. La valeur unchecked signifie que la recherche n\'a pas abouti et doit être traitée comme une condition transitoire pouvant être réessayée, et non comme prise. Réduire ces six états à un seul booléen a déjà indiqué à des utilisateurs de ce même système que leur nom préféré était pris alors qu\'il était en fait disponible.';
$localized['s4_states']['fr']['free'] ??= 'enregistrable';
$localized['s4_states']['fr']['premium'] ??= 'enregistrable, au tarif premium du registre';
$localized['s4_states']['fr']['taken'] ??= 'déjà enregistré';
$localized['s4_states']['fr']['unchecked'] ??= 'la recherche n\'a pas abouti — réessayable';
$localized['s4_states']['fr']['unsupported'] ??= 'l\'extension ne figure pas dans notre catalogue de vente';
$localized['s4_states']['fr']['no_price'] ??= 'enregistrable, mais aucun prix fiable n\'est disponible';
$localized['s4_floor_note']['fr'] ??= 'Un indicateur price_floored à true signifie que votre remise de palier n\'a pas été entièrement appliquée sur cette extension, car le prix résultant a atteint notre plancher de marge. Cette condition n\'est jamais masquée ; elle est décrite en détail dans la section tarification.';
$localized['s4_register']['fr'] ??= 'Enregistrement';
$localized['s4_order_states']['fr']['registered'][0] ??= 'terminal — le domaine est enregistré auprès du registre';
$localized['s4_order_states']['fr']['registered'][1] ??= 'aucune action supplémentaire';
$localized['s4_order_states']['fr']['pending'][0] ??= 'non terminal — la commande est acceptée et mise en file d\'attente';
$localized['s4_order_states']['fr']['pending'][1] ??= 'interroger le point de terminaison du domaine avec un backoff croissant ; ne pas repasser commande';
$localized['s4_order_states']['fr']['manual'][0] ??= 'non terminal — retenu pour examen humain de notre côté';
$localized['s4_order_states']['fr']['manual'][1] ??= 'le montant est retenu et le résultat sera communiqué';
$localized['s4_order_states']['fr']['failed'][0] ??= 'terminal — l\'enregistrement n\'a pas abouti';
$localized['s4_order_states']['fr']['failed'][1] ??= 'le montant est intégralement recrédité sur votre crédit';
$localized['s4_pending_warn']['fr'] ??= 'L\'état pending n\'est pas un échec et ne doit pas être traité comme tel. L\'interpréter comme une erreur et soumettre à nouveau peut acheter un domaine en cours d\'enregistrement à cet instant précis. La clé d\'idempotence existe précisément pour contenir ce cas, et en envoyer une à chaque opération facturable est une exigence de correction.';
$localized['s5']['fr'] ??= 'Idempotence et nouvelles tentatives';
$localized['s5_p']['fr'] ??= 'Le serveur accepte les requêtes sans en-tête Idempotency-Key, mais dans ce cas **aucune protection contre les doublons ne s\'applique** ; envoyer une clé à chaque opération facturable est donc une exigence de correction pour toute intégration. La clé comporte au maximum 80 caractères et est réservée sur un index de base de données unique avant toute exécution, de sorte que deux requêtes concurrentes portant la même clé ne peuvent jamais produire deux transactions financières. Une réponse rejouée est identique sur le fond à l\'originale et porte un indicateur replayed. Si la première tentative se termine par une erreur, la clé est libérée — l\'idempotence signifie qu\'une opération n\'est pas exécutée deux fois, et non qu\'une erreur est répétée indéfiniment.';
$localized['s5_warn_title']['fr'] ??= 'Une clé de renouvellement doit intégrer la date d\'expiration actuelle';
$localized['s5_warn']['fr'] ??= 'Si la clé est dérivée du seul nom de domaine, le renouvellement de la période suivante du même domaine produit une clé identique. Le serveur le traite comme une répétition et rejoue la réponse précédente : votre système enregistre un succès, le client est facturé, et aucun renouvellement n\'a lieu auprès du registre. Cette défaillance n\'émet aucun signal avant la date d\'expiration. La clé doit intégrer au minimum le nom de domaine, la date d\'expiration actuelle et la durée en années.';
$localized['s5_note']['fr'] ??= 'Réessayer avec un backoff exponentiel et un jitter, en réutilisant la même clé ; générer une nouvelle clé lors d\'une nouvelle tentative annule toute la garantie. Nos modules officiels construisent et conservent cette clé pour vous.';
$localized['s6']['fr'] ??= 'Identifiants d\'erreur';
$localized['s6_rows']['fr']['missing_token'] ??= 'aucun en-tête Authorization n\'a été envoyé';
$localized['s6_rows']['fr']['invalid_token'] ??= 'le jeton n\'a pas été reconnu';
$localized['s6_rows']['fr']['token_expired'] ??= 'le jeton a expiré — en émettre un nouveau';
$localized['s6_rows']['fr']['token_revoked'] ??= 'le jeton a été révoqué';
$localized['s6_rows']['fr']['ip_not_allowed'] ??= 'l\'IP source ne figure pas dans la liste d\'autorisation de ce jeton';
$localized['s6_rows']['fr']['insufficient_scope'] ??= 'le jeton ne dispose pas de la portée requise';
$localized['s6_rows']['fr']['panel_only'] ??= 'cette opération n\'est pas exposée via l\'API';
$localized['s6_rows']['fr']['insufficient_credit'] ??= 'crédit insuffisant — les montants requis et disponibles figurent dans data';
$localized['s6_rows']['fr']['daily_cap_reached'] ??= 'le plafond de dépenses quotidien du compte est épuisé';
$localized['s6_rows']['fr']['already_registered'] ??= 'le domaine figure dans notre portefeuille actif';
$localized['s6_rows']['fr']['renewal_in_progress'] ??= 'un renouvellement pour ce domaine est déjà en cours';
$localized['s6_rows']['fr']['request_in_progress'] ??= 'une requête avec cette clé d\'idempotence est encore en cours de traitement';
$localized['s6_rows']['fr']['tld_blocked'] ??= 'l\'enregistrement dans cette extension est temporairement suspendu ; rien n\'a été facturé';
$localized['s6_rows']['fr']['tld_not_sold'] ??= 'l\'extension ne figure pas dans le catalogue de vente';
$localized['s6_rows']['fr']['registrant_incomplete'] ??= 'les coordonnées du titulaire sur votre compte sont incomplètes';
$localized['s6_rows']['fr']['no_price'] ??= 'aucun prix fiable n\'est disponible';
$localized['s6_rows']['fr']['lookup_failed'] ??= 'la recherche auprès du registrar n\'a pas abouti — réessayable';
$localized['s6_rows']['fr']['registrar_rejected'] ??= 'le registrar a refusé la modification demandée';
$localized['s6_rows']['fr']['validation_failed'] ??= 'le payload de la requête est invalide — le détail par champ figure dans data';
$localized['s6_rows']['fr']['bad_idempotency_key'] ??= 'la clé d\'idempotence dépasse 80 caractères';
$localized['s6_rows']['fr']['conflict'] ??= 'cette clé d\'idempotence a déjà été consommée par une autre requête';
$localized['s6_rows']['fr']['invalid_domain'] ??= 'le nom de domaine n\'est pas syntaxiquement valide';
$localized['s6_rows']['fr']['not_found'] ??= 'le domaine n\'est pas dans votre compte';
$localized['s6_rows']['fr']['not_registered'] ??= 'le domaine n\'est pas encore enregistré chez le registrar — les opérations de gestion sont indisponibles';
$localized['s6_rows']['fr']['not_active'] ??= 'seul un domaine actif peut être renouvelé';
$localized['s6_rows']['fr']['already_yours'] ??= 'le domaine est déjà dans votre propre compte';
$localized['s6_rows']['fr']['account_inactive'] ??= 'le compte revendeur est indisponible';
$localized['s6_rows']['fr']['order_failed'] ??= 'la commande n\'a pas abouti — rien n\'a été facturé';
$localized['s7']['fr'] ??= 'Tarification et paliers';
$localized['s7_p']['fr'] ??= 'Le prix renvoyé par l\'API est votre prix d\'achat : le prix de détail moins la remise du palier. Le palier est dérivé simultanément de deux métriques — votre volume d\'achats sur les douze derniers mois et la taille de votre portefeuille actif — et est révisé quotidiennement. Un prix indiqué n\'est pas une garantie d\'exécution ; le règlement fait foi par rapport au devis actualisé pris au moment de la commande.';
$localized['s7_bullets']['fr'][0] ??= 'Les passages à un palier supérieur sont immédiats et s\'appliquent dès que le volume d\'achats franchit un seuil.';
$localized['s7_bullets']['fr'][1] ??= 'Les passages à un palier inférieur sont progressifs : une baisse de volume entre d\'abord dans une période de grâce, puis ne descend que d\'un palier au maximum. L\'asymétrie est volontaire.';
$localized['s7_bullets']['fr'][2] ??= 'Votre palier actuel, la distance jusqu\'au prochain seuil et la date de la dernière révision sont disponibles dans le panneau revendeur et dans la réponse du point de terminaison de santé.';
$localized['s7_floor_title']['fr'] ??= 'Le plancher de marge';
$localized['s7_floor']['fr'] ??= 'Notre marge varie selon l\'extension et suit la structure de coûts du registre concerné. Sur les extensions à faible marge — en pratique aussi celles à la plus forte demande — votre remise de palier ne s\'applique que jusqu\'à un plancher qui reste au-dessus de notre coût de revient. Chaque fois que ce plancher s\'applique, l\'API définit price_floored sur true et renvoie séparément le pourcentage effectif appliqué.';
$localized['s7_floor_why']['fr'] ??= 'Divulguer cette contrainte est un choix délibéré. Un plancher non déclaré produit un écart que le client ne peut pas réconcilier, détectable uniquement en auditant manuellement les factures — précisément le travail qu\'un programme de fidélité est censé éliminer.';
$localized['s8']['fr'] ??= 'Quotas et limites';
$localized['s8_rows']['fr']['read'] ??= 'requêtes de lecture';
$localized['s8_rows']['fr']['check'] ??= 'recherches de disponibilité et de prix';
$localized['s8_rows']['fr']['write'] ??= 'opérations d\'écriture';
$localized['s8_rows']['fr']['years'] ??= 'durée maximale par commande (années)';
$localized['s8_rows']['fr']['tokens'] ??= 'nombre maximal de jetons actifs simultanés';
$localized['s8_rows']['fr']['min'] ??= 'minute';
$localized['s8_note']['fr'] ??= 'Le dépassement d\'une limite de débit renvoie 429 et doit être géré avec un backoff, et non avec une concurrence supplémentaire. Chaque compte dispose en outre d\'un plafond de dépenses quotidien, réglable à la baisse dans le panneau revendeur. Ce plafond est un contrôle de rayon d\'impact : en cas de compromission d\'un jeton, il borne la perte maximale réalisable avant que quiconque ne s\'en aperçoive. Nous recommandons de le fixer à un petit multiple de votre chiffre d\'affaires quotidien réel, pas plus.';
$localized['s9']['fr'] ??= 'Hors périmètre par choix délibéré';
$localized['s9_p']['fr'] ??= 'Les éléments suivants ne sont pas non implémentés ; ils sont délibérément exclus de la surface des jetons. Le critère est explicite : toute opération qui, avec un jeton compromis, transfère le contrôle d\'un domaine client final n\'est effectuée qu\'après authentification humaine dans le panneau. Le verrou de transfert peut être activé via l\'API mais jamais désactivé — une opération qui ajoute une protection est sûre, une opération qui la retire ne l\'est pas.';
$localized['s9_desc']['fr']['auth_code'] ??= 'le code d\'autorisation de transfert (EPP) est le justificatif d\'accès à la propriété du domaine ; renvoyé via une API, il persiste dans les journaux de votre application, les journaux CDN et les outils de suivi des erreurs.';
$localized['s9_desc']['fr']['transfer_unlock'] ??= 'désactiver le verrou de transfert est la première étape nécessaire pour déplacer un domaine vers un autre registrar.';
$localized['s9_desc']['fr']['registrant_change'] ??= 'changer le titulaire constitue un transfert de propriété légale, et non une mise à jour des coordonnées.';
$localized['s9_extra']['fr']['dns'] ??= 'La gestion des enregistrements DNS n\'entre pas dans le périmètre de cette interface ; déléguez-la à vos propres serveurs de noms ou à votre fournisseur DNS.';
$localized['s9_registrant']['fr'] ??= 'Dans la version actuelle, le titulaire côté registre est votre compte revendeur, et non votre client final. Si votre module ou votre code envoie les champs de contact du client, ils sont ignorés et ne sont pas conservés. Le traitement des données d\'identité du client final exige un chemin de données indépendant — consentement explicite, accord de traitement, politique de conservation et procédure d\'effacement — et tant qu\'il n\'existe pas, accepter silencieusement de telles données serait pire que de les refuser.';
$localized['s9_ir']['fr'] ??= 'Les extensions nationales iraniennes ne sont pas proposées via ce canal. Leur coût auprès d\'un registrar international est plusieurs fois supérieur au tarif direct de l\'IRNIC ; une recherche renvoie donc non pris en charge et aucun prix n\'est généré. Il s\'agit d\'une contrainte d\'approvisionnement et non d\'une contrainte technique, et elle est suivie sur la feuille de route.';
$localized['s10']['fr'] ??= 'Modules officiels';
$localized['s10_p']['fr'] ??= 'Deux implémentations de référence sont maintenues pour cette interface, toutes deux téléchargeables depuis le panneau revendeur. Si votre pile technique est l\'une de ces deux, privilégiez le module plutôt qu\'une intégration écrite à la main : les garanties financières y sont déjà implémentées.';
$localized['s10_whmcs']['fr'] ??= 'Un module registrar standard. Il s\'installe dans le répertoire registrars de WHMCS et ne nécessite que le jeton. Il couvre la recherche, l\'enregistrement, le renouvellement, la gestion des serveurs de noms, le verrou de transfert, la synchronisation des statuts et l\'import de la grille tarifaire, et construit lui-même la clé d\'idempotence, date d\'expiration incluse.';
$localized['s10_wp']['fr'] ??= 'Un plugin WordPress avec intégration WooCommerce facultative. Un shortcode affiche l\'interface de recherche ; lorsque WooCommerce est actif, le domaine entre dans le panier, le client paie via votre propre passerelle, et l\'enregistrement s\'exécute automatiquement une fois le paiement confirmé. Le plugin se charge également sans problème sur les installations sans WooCommerce.';
$localized['s10_guards_title']['fr'] ??= 'Trois garanties financières que les modules implémentent — et qu\'une intégration écrite à la main doit aussi implémenter';
$localized['s10_guards']['fr'][0] ??= 'Un prix n\'est jamais accepté depuis le navigateur. Au moment de l\'ajout au panier, le prix est de nouveau demandé à cette interface et substitué. Sans cette garantie, une requête forgée peut placer un domaine coûteux dans le panier à un montant arbitraire ; le règlement prélève tout de même le coût réel sur votre crédit et la différence est à votre perte.';
$localized['s10_guards']['fr'][1] ??= 'Avant l\'exécution de l\'enregistrement, le prix d\'achat est comparé au montant cité au moment de la commande. Si l\'augmentation dépasse une tolérance configurée, l\'enregistrement automatique est ignoré et la commande est mise en attente d\'une décision humaine. Des jours peuvent s\'écouler entre l\'ajout au panier et le paiement, et les taux de change évoluent pendant cette période.';
$localized['s10_guards']['fr'][2] ??= 'La clé d\'idempotence est dérivée de l\'identifiant de ligne de commande, et non de l\'identifiant de commande. Une commande peut contenir plusieurs domaines, et WooCommerce marque une même commande comme payée par plusieurs chemins indépendants : le webhook de la passerelle, le retour du client et un changement de statut manuel par un administrateur.';
$localized['s11']['fr'] ??= 'Feuille de route';
$localized['s11_p']['fr'] ??= 'Les éléments suivants sont prévus mais pas encore publiés dans l\'interface v1. Jusqu\'à leur publication, l\'appel du point de terminaison correspondant renvoie 404. L\'ajout d\'un point de terminaison est une modification rétrocompatible et n\'incrémente pas la version de l\'interface ; votre client ne doit pas renvoyer d\'erreur lorsqu\'il rencontre un champ inconnu dans une réponse.';
$localized['s11_rows']['fr']['transfer'] ??= 'transfert entrant de domaine — soumission du code d\'autorisation, suivi de l\'état de la demande et règlement de l\'année ajoutée. En développement. Notez que le point de terminaison de liste des TLD renvoie déjà un prix de transfert afin que vous puissiez construire une table de prix complète ; l\'opération de transfert elle-même n\'est pas encore appelable.';
$localized['s11_rows']['fr']['ir'] ??= 'fourniture d\'extensions nationales iraniennes via une connexion directe plutôt qu\'un bureau d\'enregistrement international.';
$localized['s11_rows']['fr']['webhook'] ??= 'livraison d\'événements vers un point de terminaison vous appartenant, supprimant le besoin d\'interroger périodiquement les changements d\'état des commandes non terminales.';
$localized['s11_rows']['fr']['contact'] ??= 'un chemin de données de titulaire par client final, avec les mécanismes de consentement et d\'effacement associés.';
$localized['badge']['ar'] ??= 'API v1 — مستقر';
$localized['title']['ar'] ??= 'مرجع واجهة برمجة تطبيقات موزع النطاقات';
$localized['lead']['ar'] ??= 'واجهة HTTP لتسجيل النطاقات وتجديدها وإدارتها بسعر مستوى الموزع الخاص بك، مصممة للتشغيل الآلي من نظام الفوترة الخاص بك. وحدتا WHMCS وWooCommerce مبنيتان على هذه الواجهة نفسها.';
$localized['meta_desc']['ar'] ??= 'مرجع كامل لواجهة برمجة تطبيقات موزع النطاقات من ServerNet: مصادقة الرمز المميز، والاستعلام عن الأسعار، والتسجيل، والتجديد، وإدارة خوادم الأسماء، وضمان التنفيذ مرة واحدة، ورموز الأخطاء، مع وحدتي WHMCS وWooCommerce.';
$localized['project_guide_title']['ar'] ??= 'المساهمة في ServerNet';
$localized['project_guide_summary']['ar'] ??= 'للعمل على الموقع، أنشئ فرعًا من develop على GitHub، ونفّذ التغيير واختبره في دليل مشروعه، ثم افتح طلب سحب. يغطي دليل المستودع مواقع الملفات والنشر والتراجع.';
$localized['project_guide_link']['ar'] ??= 'دليل المستودع على GitHub';
$localized['tunnel_link']['ar'] ??= 'هل تبحث عن إدارة مستخدمي نفق خادم الخروج؟ لتلك الواجهة مرجعها الخاص:';
$localized['tunnel_link_cta']['ar'] ??= 'مرجع واجهة برمجة تطبيقات نفق خادم الخروج';
$localized['toc_title']['ar'] ??= 'في هذه الصفحة';
$localized['print']['ar'] ??= 'نسخة PDF';
$localized['print_hint']['ar'] ??= 'يفتح عرض الطباعة في علامة تبويب جديدة؛ اضبط الوجهة على حفظ بتنسيق PDF في مربع حوار الطباعة.';
$localized['s1']['ar'] ??= 'البدء';
$localized['s1_steps']['ar'][0] ??= 'يجب تفعيل حسابك كموزع نطاقات. حتى ذلك الحين، تُرجع نقاط نهاية النطاقات خطأ في التصريح.';
$localized['s1_steps']['ar'][1] ??= 'في لوحة العميل، ضمن الأمان، أصدر رمزًا مميزًا لواجهة برمجة التطبيقات وقلّص نطاقه إلى الحد الأدنى الذي يحتاجه تكاملك.';
$localized['s1_steps']['ar'][2] ??= 'أضف عنوان IP الصادر لخادمك الخاص إلى قائمة السماح لذلك الرمز المميز. الرمز المميز الذي لا يخضع لتقييد IP يمكن استخدامه من أي مكان.';
$localized['s1_steps']['ar'][3] ??= 'موّل الحساب. تُسوّى عمليات التسجيل والتجديد مقابل رصيدك وقت الاستدعاء؛ لا توجد فوترة لاحقة الدفع.';
$localized['s1_steps']['ar'][4] ??= 'أجرِ استدعاءً تجريبيًا لنقطة نهاية السلامة وطابق المستوى والرصيد المُعادين مع اللوحة.';
$localized['s1_warn']['ar'] ??= 'يُعرض الرمز المميز الخام مرة واحدة فقط، وقت إصداره. نحتفظ فقط ببصمته التشفيرية، واستعادته غير ممكنة حسابيًا. يجب إلغاء أي رمز مميز مفقود واستبداله؛ الإلغاء فوري ولا يؤثر على الرموز المميزة الأخرى في الحساب.';
$localized['s2']['ar'] ??= 'المصادقة والنطاق';
$localized['s2_p']['ar'] ??= 'تستخدم المصادقة رمزًا مميزًا من نوع bearer في ترويسة Authorization. لا توجد جلسة أو ملف تعريف ارتباط أو طبقة CSRF؛ كل طلب مستقل وعديم الحالة. يجب ألا يظهر الرمز المميز أبدًا في مسار URL أو معامل استعلام أو شيفرة على جانب المتصفح، حيث سيُسجَّل في سجلات الخادم وسجلات CDN وسجل المتصفح.';
$localized['s2_scopes']['ar'] ??= 'النطاقات';
$localized['s2_scope_desc']['ar']['read'] ??= 'قراءة ملف الحساب والخدمات والفواتير ورصيد الائتمان';
$localized['s2_scope_desc']['ar']['domains:read'] ??= 'قراءة محفظة النطاقات والتوافر وأسعار المستوى';
$localized['s2_scope_desc']['ar']['domains:write'] ??= 'تسجيل النطاقات وتجديدها — يُسوّى مقابل رصيد الحساب';
$localized['s2_scope_desc']['ar']['domains:manage'] ??= 'تعديل خوادم الأسماء وعلامة التجديد التلقائي للنطاقات الحالية';
$localized['s2_scope_desc']['ar']['tunnel:read'] ??= 'قراءة حسابات WireGuard-over-TCP لخادم الخروج الخاص بك';
$localized['s2_scope_desc']['ar']['tunnel:write'] ??= 'إنشاء حسابات النفق وإزالتها — يُعاد المفتاح الخاص مرة واحدة ولا يُخزَّن أبدًا';
$localized['s2_note']['ar'] ??= 'نطاق الكتابة يتضمن نطاق القراءة؛ والعكس غير صحيح أبدًا. نوصي بإصدار رمز مميز منفصل لكل بيئة — واحد للقراءة فقط لأغراض التقارير، وآخر للكتابة ومقيّد بـ IP لمضيف الفوترة. الرمز المميز المسرَّب للقراءة فقط لا يمكن أن يتسبب في تكلفة.';
$localized['s3']['ar'] ??= 'عقد الاستجابة';
$localized['s3_p']['ar'] ??= 'كل استجابة هي مغلف JSON بشكل ثابت. يجب أن يعتمد تفريع العميل على معرّف الخطأ القابل للقراءة آليًا، وليس على نص الرسالة أبدًا. نص الرسالة قابل للترجمة والتعديل وليس جزءًا من العقد المستقر؛ أما المعرّفات فهي جزء من عقد v1 ولن تُحذف أو تُعاد تعريفها قبل إصدار رئيسي جديد.';
$localized['s3_warn']['ar'] ??= 'لا تعتمد على رمز حالة HTTP وحده؛ قيّم دائمًا الحقل ok. هذا ليس حذرًا نظريًا: عدة خدمات منبعية في هذه السلسلة نفسها، ومنها المسجّل وبوابة الدفع، تُرجع 200 عند الفشل وتضع النتيجة الحقيقية في الجسم فقط. العميل الذي يفحص رمز الحالة فقط سيقرأ الفشل على أنه نجاح.';
$localized['s4']['ar'] ??= 'نقاط النهاية';
$localized['s4_check']['ar'] ??= 'التوافر والتسعير';
$localized['s4_state_warn']['ar'] ??= 'يجب أن يتفرع منطق العميل بناءً على الحالة، وليس على القيمة المنطقية المتاحة. القيمة unchecked تعني أن الاستعلام لم يُحل ويجب التعامل معها كحالة عابرة قابلة لإعادة المحاولة، وليس كاسم محجوز. إن دمج هذه الحالات الست في قيمة منطقية واحدة أخبر المستخدمين في هذا النظام نفسه سابقًا أن اسمهم المفضل قد ذهب بينما كان متاحًا في الواقع.';
$localized['s4_states']['ar']['free'] ??= 'قابل للتسجيل';
$localized['s4_states']['ar']['premium'] ??= 'قابل للتسجيل، بتسعير مميز من السجل';
$localized['s4_states']['ar']['taken'] ??= 'مسجل بالفعل';
$localized['s4_states']['ar']['unchecked'] ??= 'لم يُحل الاستعلام — قابل لإعادة المحاولة';
$localized['s4_states']['ar']['unsupported'] ??= 'الامتداد غير موجود في كتالوج المبيعات لدينا';
$localized['s4_states']['ar']['no_price'] ??= 'قابل للتسجيل، لكن لا يتوفر سعر موثوق';
$localized['s4_floor_note']['ar'] ??= 'تعني القيمة المنطقية price_floored = true أن خصم فئتك لم يُطبّق بالكامل على ذلك الامتداد لأن السعر الناتج وصل إلى الحد الأدنى لهامشنا. لا تُخفى هذه الحالة أبدًا؛ بل تُوصف بالكامل في قسم التسعير.';
$localized['s4_register']['ar'] ??= 'التسجيل';
$localized['s4_order_states']['ar']['registered'][0] ??= 'نهائي — النطاق مسجل لدى السجل';
$localized['s4_order_states']['ar']['registered'][1] ??= 'لا إجراء إضافي';
$localized['s4_order_states']['ar']['pending'][0] ??= 'غير نهائي — الطلب مقبول وفي قائمة الانتظار';
$localized['s4_order_states']['ar']['pending'][1] ??= 'استعلم عن نقطة نهاية النطاق بفترات انتظار متزايدة؛ لا تُعد الطلب';
$localized['s4_order_states']['ar']['manual'][0] ??= 'غير نهائي — محتجز للمراجعة البشرية من جانبنا';
$localized['s4_order_states']['ar']['manual'][1] ??= 'المبلغ محتجز وسيتم الإبلاغ عن النتيجة';
$localized['s4_order_states']['ar']['failed'][0] ??= 'نهائي — لم يكتمل التسجيل';
$localized['s4_order_states']['ar']['failed'][1] ??= 'يُعاد المبلغ إلى رصيدك بالكامل';
$localized['s4_pending_warn']['ar'] ??= 'حالة الانتظار ليست فشلًا ولا يجب التعامل معها على هذا النحو. تفسيرها كخطأ وإعادة الإرسال قد يؤدي إلى شراء نطاق يجري تسجيله في تلك اللحظة بالذات. مفتاح عدم التكرار موجود تحديدًا لاحتواء هذه الحالة، وإرساله في كل عملية قابلة للفوترة هو متطلب صحة.';
$localized['s5']['ar'] ??= 'عدم التكرار وإعادة المحاولات';
$localized['s5_p']['ar'] ??= 'يقبل الخادم الطلبات دون ترويسة Idempotency-Key، لكن في هذه الحالة **لا تنطبق أي حماية من التكرار على الإطلاق**؛ لذا فإن إرسال مفتاح في كل عملية قابلة للفوترة هو متطلب صحة لأي تكامل. يبلغ طول المفتاح 80 حرفًا كحد أقصى ويُحجز على فهرس قاعدة بيانات فريد قبل تنفيذ أي عمل، لذا لا يمكن لطلبين متزامنين يحملان المفتاح نفسه أن ينتجا معاملتين ماليتين. الاستجابة المعاد تشغيلها مطابقة في جوهرها للأصلية وتحمل علامة replayed. إذا انتهت المحاولة الأولى بخطأ يُحرَّر المفتاح — فعدم التكرار يعني ألا تُنفَّذ العملية مرتين، لا أن يتكرر الخطأ إلى الأبد.';
$localized['s5_warn_title']['ar'] ??= 'يجب أن يتضمن مفتاح التجديد تاريخ الانتهاء الحالي';
$localized['s5_warn']['ar'] ??= 'إذا اشتُق المفتاح من اسم النطاق وحده، فإن تجديد الفترة التالية للنطاق نفسه ينتج مفتاحًا مطابقًا. يعامله الخادم كتكرار ويعيد تشغيل الاستجابة السابقة: يسجل نظامك النجاح، ويُخصم من العميل، ولا يحدث أي تجديد لدى السجل. لا يصدر هذا الفشل أي إشارة حتى تاريخ الانتهاء. يجب أن يتضمن المفتاح اسم النطاق وتاريخ الانتهاء الحالي ومدة التجديد بالسنوات على الأقل.';
$localized['s5_note']['ar'] ??= 'أعد المحاولة بفترات انتظار متزايدة وعشوائية، مع إعادة استخدام المفتاح نفسه؛ إنشاء مفتاح جديد عند إعادة المحاولة يبطل الضمان بأكمله. تُنشئ وحداتنا الرسمية هذا المفتاح وتحتفظ به نيابةً عنك.';
$localized['s6']['ar'] ??= 'معرّفات الأخطاء';
$localized['s6_rows']['ar']['missing_token'] ??= 'لم تُرسل ترويسة Authorization';
$localized['s6_rows']['ar']['invalid_token'] ??= 'لم يُتعرَّف على الرمز المميز';
$localized['s6_rows']['ar']['token_expired'] ??= 'انتهت صلاحية الرمز المميز — أصدر رمزًا جديدًا';
$localized['s6_rows']['ar']['token_revoked'] ??= 'تم إلغاء الرمز المميز';
$localized['s6_rows']['ar']['ip_not_allowed'] ??= 'عنوان IP المصدر ليس ضمن قائمة السماح لهذا الرمز المميز';
$localized['s6_rows']['ar']['insufficient_scope'] ??= 'يفتقر الرمز المميز إلى النطاق المطلوب';
$localized['s6_rows']['ar']['panel_only'] ??= 'هذه العملية غير متاحة عبر واجهة API';
$localized['s6_rows']['ar']['insufficient_credit'] ??= 'رصيد غير كافٍ — المبالغ المطلوبة والمتاحة موجودة في البيانات';
$localized['s6_rows']['ar']['daily_cap_reached'] ??= 'تم استنفاد الحد اليومي للإنفاق على الحساب';
$localized['s6_rows']['ar']['already_registered'] ??= 'النطاق موجود في محفظتنا النشطة';
$localized['s6_rows']['ar']['renewal_in_progress'] ??= 'تجديد هذا النطاق قيد التنفيذ بالفعل';
$localized['s6_rows']['ar']['request_in_progress'] ??= 'طلب بهذا المفتاح الخاص بالتكرار لا يزال قيد المعالجة';
$localized['s6_rows']['ar']['tld_blocked'] ??= 'التسجيل في هذا الامتداد معلّق مؤقتًا؛ لم يتم خصم أي مبلغ';
$localized['s6_rows']['ar']['tld_not_sold'] ??= 'الامتداد غير موجود في كتالوج المبيعات';
$localized['s6_rows']['ar']['registrant_incomplete'] ??= 'بيانات المسجّل في حسابك غير مكتملة';
$localized['s6_rows']['ar']['no_price'] ??= 'لا يتوفر سعر موثوق';
$localized['s6_rows']['ar']['lookup_failed'] ??= 'لم ينجح استعلام السجل — يمكن إعادة المحاولة';
$localized['s6_rows']['ar']['registrar_rejected'] ??= 'رفض السجل التغيير المطلوب';
$localized['s6_rows']['ar']['validation_failed'] ??= 'حمولة الطلب غير صالحة — تفاصيل كل حقل موجودة في البيانات';
$localized['s6_rows']['ar']['bad_idempotency_key'] ??= 'مفتاح التكرار يتجاوز 80 حرفًا';
$localized['s6_rows']['ar']['conflict'] ??= 'تم استخدام مفتاح التكرار هذا بالفعل بواسطة طلب مختلف';
$localized['s6_rows']['ar']['invalid_domain'] ??= 'اسم النطاق غير صالح نحويًا';
$localized['s6_rows']['ar']['not_found'] ??= 'النطاق غير موجود في حسابك';
$localized['s6_rows']['ar']['not_registered'] ??= 'النطاق غير مسجّل بعد لدى السجل — عمليات الإدارة غير متاحة';
$localized['s6_rows']['ar']['not_active'] ??= 'يمكن تجديد النطاق النشط فقط';
$localized['s6_rows']['ar']['already_yours'] ??= 'النطاق موجود بالفعل في حسابك الخاص';
$localized['s6_rows']['ar']['account_inactive'] ??= 'حساب الموزّع غير متاح';
$localized['s6_rows']['ar']['order_failed'] ??= 'لم يكتمل الطلب — لم يتم خصم أي مبلغ';
$localized['s7']['ar'] ??= 'التسعير والمستويات';
$localized['s7_p']['ar'] ??= 'السعر الذي تعيده واجهة البرمجة هو سعر الشراء الخاص بك: سعر التجزئة ناقص خصم المستوى. يُشتق المستوى من مقياسين في آن واحد — حجم مشترياتك خلال الاثني عشر شهرًا الماضية وحجم محفظتك النشطة — ويُراجع يوميًا. السعر المُسعّر ليس ضمانًا للتنفيذ؛ التسوية نهائية وفق العرض الجديد المأخوذ وقت الطلب.';
$localized['s7_bullets']['ar'][0] ??= 'الترقيات فورية وتُطبّق لحظة تجاوز حجم المشتريات حدًا معينًا.';
$localized['s7_bullets']['ar'][1] ??= 'التخفيضات تدريجية: يؤدي انخفاض الحجم أولًا إلى فترة سماح، ثم يتحرك خطوة واحدة كحد أقصى. هذا التفاوت مقصود.';
$localized['s7_bullets']['ar'][2] ??= 'مستواك الحالي والمسافة إلى الحد التالي وتاريخ آخر مراجعة متاحة في لوحة الموزّع وفي استجابة نقطة فحص الحالة.';
$localized['s7_floor_title']['ar'] ??= 'الحد الأدنى للهامش';
$localized['s7_floor']['ar'] ??= 'تختلف هامشنا حسب الامتداد وتتبع هيكل التكلفة للسجل المعني. في الامتدادات ذات الهامش الضئيل — وهي عمليًا أيضًا الأكثر طلبًا — يُطبّق خصم مستواك فقط حتى حد أدنى يبقى أعلى من تكلفتنا الفعلية. وحيثما يُفعّل هذا الحد الأدنى، تضبط واجهة البرمجة price_floored على true وتعيد النسبة المئوية المطبّقة الفعلية بشكل منفصل.';
$localized['s7_floor_why']['ar'] ??= 'الإفصاح عن هذا القيد اختيار مقصود. فوجود حد أدنى غير معلن يُنتج تباينًا لا يستطيع العميل تسويته، ولا يمكن اكتشافه إلا بتدقيق الفواتير يدويًا — وهو بالضبط العمل الذي يهدف برنامج الولاء إلى إلغائه.';
$localized['s8']['ar'] ??= 'الحصص والحدود';
$localized['s8_rows']['ar']['read'] ??= 'طلبات القراءة';
$localized['s8_rows']['ar']['check'] ??= 'عمليات البحث عن التوفر والسعر';
$localized['s8_rows']['ar']['write'] ??= 'عمليات الكتابة';
$localized['s8_rows']['ar']['years'] ??= 'الحد الأقصى للمدة لكل طلب (بالسنوات)';
$localized['s8_rows']['ar']['tokens'] ??= 'الحد الأقصى لعدد الرموز النشطة المتزامنة';
$localized['s8_rows']['ar']['min'] ??= 'دقيقة';
$localized['s8_note']['ar'] ??= 'تجاوز حد المعدل يعيد 429 ويجب التعامل معه بالتراجع التدريجي، لا بزيادة التزامن. يحمل كل حساب أيضًا حدًا يوميًا للإنفاق، قابلًا للتخفيض في لوحة الموزّع. هذا الحد ضابط لنطاق الضرر: في سيناريو اختراق رمز، يحدّ من أقصى خسارة ممكنة قبل أن يلاحظها أحد. نوصي بضبطه على مضاعف صغير من حجم أعمالك اليومي الفعلي، لا أعلى من ذلك.';
$localized['s9']['ar'] ??= 'مستبعد عمدًا من النطاق';
$localized['s9_p']['ar'] ??= 'ما يلي ليس غير مُنفّذ؛ بل مستبعد عمدًا من سطح الرموز. المعيار صريح: أي عملية تنقل، برمز مخترق، السيطرة على نطاق عميل نهائي تُنفّذ فقط تحت مصادقة بشرية في اللوحة. يمكن تفعيل قفل النقل عبر واجهة البرمجة لكن لا يمكن تعطيله أبدًا — فالعملية التي تضيف حماية آمنة، والتي تزيلها ليست كذلك.';
$localized['s9_desc']['ar']['auth_code'] ??= 'رمز تفويض النقل (EPP) هو بيانات الاعتماد الحاملة لملكية النطاق؛ وعند إرجاعه عبر واجهة برمجة تطبيقات فإنه يبقى في سجلات تطبيقك وسجلات CDN وأدوات تتبع الأخطاء.';
$localized['s9_desc']['ar']['transfer_unlock'] ??= 'إلغاء قفل النقل هو الخطوة الأولى الضرورية لنقل نطاق إلى مسجل آخر.';
$localized['s9_desc']['ar']['registrant_change'] ??= 'تغيير المسجل هو نقل للملكية القانونية، وليس تحديثًا لبيانات الاتصال.';
$localized['s9_extra']['ar']['dns'] ??= 'إدارة سجلات DNS خارج نطاق هذه الواجهة؛ فوّضها إلى خوادم الأسماء أو مزود DNS الخاص بك.';
$localized['s9_registrant']['ar'] ??= 'في الإصدار الحالي، المسجل لدى السجل هو حساب الموزع الخاص بك، وليس عميلك النهائي. إذا أرسلت وحدتك أو شفرتك حقول اتصال العميل، فسيتم تجاهلها وعدم حفظها. يتطلب حمل بيانات هوية العميل النهائي مسار بيانات مستقلًا — موافقة صريحة، واتفاقية معالجة، وسياسة احتفاظ، ومسار محو — وإلى أن يوجد ذلك، فإن قبول هذه البيانات بصمت سيكون أسوأ من رفضها.';
$localized['s9_ir']['ar'] ??= 'لا تُقدَّم الامتدادات الوطنية الإيرانية عبر هذه القناة. تكلفتها عبر مسجل دولي تبلغ أضعاف التعريفة المباشرة لـ IRNIC، لذا يُرجع البحث حالة غير مدعومة ولا يُولَّد أي سعر على الإطلاق. هذا قيد في التوريد وليس قيدًا تقنيًا، وهو مُتتبَّع في خارطة الطريق.';
$localized['s10']['ar'] ??= 'الوحدات الرسمية';
$localized['s10_p']['ar'] ??= 'يتم صيانة تنفيذين مرجعيين لهذه الواجهة، وكلاهما قابل للتنزيل من لوحة الموزع. إذا كانت حزمتك التقنية إحدى هاتين الحزمتين، ففضّل الوحدة على التكامل المكتوب يدويًا: فالضمانات المالية مُنفَّذة فيها بالفعل.';
$localized['s10_whmcs']['ar'] ??= 'وحدة مسجل قياسية. تُثبَّت في دليل المسجلين الخاص بـ WHMCS ولا تتطلب سوى الرمز المميز. وهي تغطي البحث والتسجيل والتجديد وإدارة خوادم الأسماء وقفل النقل ومزامنة الحالة واستيراد جدول الأسعار، وتُنشئ مفتاح عدم التكرار بنفسها، متضمنًا تاريخ الانتهاء.';
$localized['s10_wp']['ar'] ??= 'إضافة WordPress مع تكامل اختياري مع WooCommerce. يعرض اختصار قصير واجهة البحث؛ وعند تفعيل WooCommerce يدخل النطاق إلى سلة التسوق، ويدفع العميل عبر بوابتك الخاصة، ويُنفَّذ التسجيل تلقائيًا بمجرد تأكيد الدفع. كما تُحمَّل الإضافة بسلاسة على التركيبات التي لا تحتوي على WooCommerce.';
$localized['s10_guards_title']['ar'] ??= 'ثلاثة ضمانات مالية تنفذها الوحدات — ويجب أن ينفذها التكامل المكتوب يدويًا أيضًا';
$localized['s10_guards']['ar'][0] ??= 'لا يُقبل السعر أبدًا من المتصفح. عند وقت الإضافة إلى السلة يُعاد تسعير السعر من هذه الواجهة ويُستبدل. بدون هذا الضمان يمكن لطلب مُصاغ يدويًا أن يضع نطاقًا باهظ الثمن في السلة بمبلغ عشوائي؛ ولا يزال التسوية تسحب التكلفة الحقيقية من رصيدك والفرق خسارتك.';
$localized['s10_guards']['ar'][1] ??= 'قبل تنفيذ التسجيل، تُقارن تكلفة الشراء بالمبلغ المُسعَّر وقت الطلب. إذا تجاوزت الزيادة حدًا مسموحًا به مُهيأً، يُتخطى التسجيل التلقائي ويُحتجز الطلب لقرار بشري. قد تمر أيام بين الإضافة إلى السلة والدفع، وتتحرك أسعار الصرف في تلك الفترة.';
$localized['s10_guards']['ar'][2] ??= 'يُشتق مفتاح عدم التكرار من معرّف سطر الطلب، وليس من معرّف الطلب. قد يحتوي الطلب الواحد على عدة نطاقات، وتضع WooCommerce علامة على طلب واحد مدفوع عبر عدة مسارات مستقلة: خطاف الويب للبوابة، وعودة العميل، وتغيير الحالة يدويًا من قبل المسؤول.';
$localized['s11']['ar'] ??= 'خارطة الطريق';
$localized['s11_p']['ar'] ??= 'فيما يلي الميزات المخطط لها ولكن لم تُنشر بعد في واجهة v1. حتى الإصدار، يؤدي استدعاء نقطة النهاية المقابلة إلى إرجاع 404. إضافة نقطة نهاية تغيير متوافق مع الإصدارات السابقة ولا يزيد رقم إصدار الواجهة؛ يجب ألا يُظهر العميل خطأً عند مصادفة حقل غير معروف في الاستجابة.';
$localized['s11_rows']['ar']['transfer'] ??= 'نقل النطاق الوارد — إرسال رمز التفويض، وتتبع حالة الطلب، وتسوية السنة المضافة. قيد التطوير. لاحظ أن نقطة نهاية قائمة TLD تُرجع بالفعل سعر النقل حتى تتمكن من بناء جدول أسعار كامل؛ لكن عملية النقل نفسها غير قابلة للاستدعاء بعد.';
$localized['s11_rows']['ar']['ir'] ??= 'توريد الامتدادات الوطنية الإيرانية عبر اتصال مباشر بدلاً من مسجل دولي.';
$localized['s11_rows']['ar']['webhook'] ??= 'تسليم الأحداث إلى نقطة نهاية خاصة بك، مما يزيل الحاجة إلى الاستقصاء الدوري لتغيرات الحالة في الطلبات غير النهائية.';
$localized['s11_rows']['ar']['contact'] ??= 'مسار بيانات مسجل لكل عميل نهائي، مع آليات الموافقة والمحو المصاحبة.';
$localized['badge']['az'] ??= 'API v1 — sabit';
$localized['title']['az'] ??= 'Domen Reseller API İstinadı';
$localized['lead']['az'] ??= 'Domenləri reseller tarif qiymətinizlə qeydiyyatdan keçirmək, yeniləmək və idarə etmək üçün HTTP interfeysi; öz hesablaşma sisteminizdən avtomatik idarə olunmaq üçün nəzərdə tutulub. WHMCS və WooCommerce modulları bu eyni interfeys üzərində qurulub.';
$localized['meta_desc']['az'] ??= 'Tam ServerNet domen reseller API istinadı: token autentifikasiyası, qiymət axtarışı, qeydiyyat, yeniləmə, nameserver idarəetməsi, idempotentlik və xəta kodları, WHMCS və WooCommerce modulları ilə.';
$localized['project_guide_title']['az'] ??= 'ServerNet-ə töhfə vermək';
$localized['project_guide_summary']['az'] ??= 'Vebsayt üzərində işləmək üçün GitHub-da develop budağından budaqlanın, dəyişikliyi öz layihə qovluğunda tətbiq edib test edin, sonra pull request açın. Repozitoriya təlimatı fayl yerlərini, yerləşdirməni və geri qaytarmanı əhatə edir.';
$localized['project_guide_link']['az'] ??= 'GitHub-da repozitoriya təlimatı';
$localized['tunnel_link']['az'] ??= 'Exit server tunnel istifadəçi idarəetməsini axtarırsınız? Həmin interfeysin öz istinadı var:';
$localized['tunnel_link_cta']['az'] ??= 'Exit Server Tunnel API İstinadı';
$localized['toc_title']['az'] ??= 'Bu səhifədə';
$localized['print']['az'] ??= 'PDF versiyası';
$localized['print_hint']['az'] ??= 'Çap görünüşünü yeni tabda açır; çap dialoqunda hədəfi Save as PDF olaraq təyin edin.';
$localized['s1']['az'] ??= 'Başlanğıc';
$localized['s1_steps']['az'][0] ??= 'Hesabınız domen reseller kimi aktivləşdirilməlidir. O vaxta qədər domen endpoint-ləri avtorizasiya xətası qaytarır.';
$localized['s1_steps']['az'][1] ??= 'Müştəri panelinizdə, Security bölməsi altında API tokeni yaradın və onun əhatəsini inteqrasiyanızın ehtiyac duyduğu minimuma daraldın.';
$localized['s1_steps']['az'][2] ??= 'Öz serverinizin egress IP-sini həmin tokenin allowlist-inə əlavə edin. IP məhdudiyyəti olmayan token istənilən yerdən istifadə edilə bilər.';
$localized['s1_steps']['az'][3] ??= 'Hesabı maliyyələşdirin. Qeydiyyatlar və yeniləmələr çağırış anında kreditinizdən hesablaşdırılır; post-paid hesablaşma yoxdur.';
$localized['s1_steps']['az'][4] ??= 'Health endpoint-ə test çağırışı edin və qaytarılan tarif və balansı panellə uzlaşdırın.';
$localized['s1_warn']['az'] ??= 'Xam token yalnız bir dəfə, verilmə anında göstərilir. Biz yalnız onun kriptoqrafik digest-ini saxlayırıq və bərpa hesablama baxımından mümkünsüzdür. İtirilmiş token ləğv edilib əvəzlənməlidir; ləğvetmə dərhal qüvvəyə minir və hesabdakı digər tokenlərə təsir etmir.';
$localized['s2']['az'] ??= 'Autentifikasiya və əhatə';
$localized['s2_p']['az'] ??= 'Autentifikasiya Authorization başlığında bearer token ilə həyata keçirilir. Sessiya, cookie və ya CSRF qatı yoxdur; hər sorğu müstəqil və stateless-dir. Token heç vaxt URL yolunda, query parametrində və ya brauzer tərəfindəki kodda görünməməlidir, çünki orada server loglarında, CDN loglarında və brauzer tarixçəsində qeyd olunar.';
$localized['s2_scopes']['az'] ??= 'Əhatələr';
$localized['s2_scope_desc']['az']['read'] ??= 'hesab profili, xidmətlər, fakturalar və kredit balansını oxumaq';
$localized['s2_scope_desc']['az']['domains:read'] ??= 'domen portfelini, mövcudluğu və tarif qiymətlərini oxumaq';
$localized['s2_scope_desc']['az']['domains:write'] ??= 'domenləri qeydiyyatdan keçirmək və yeniləmək — hesab kreditindən hesablaşdırılır';
$localized['s2_scope_desc']['az']['domains:manage'] ??= 'mövcud domenlərdə nameserverləri və auto-renew bayrağını dəyişdirmək';
$localized['s2_scope_desc']['az']['tunnel:read'] ??= 'exit serverinizin WireGuard-over-TCP hesablarını oxumaq';
$localized['s2_scope_desc']['az']['tunnel:write'] ??= 'tunnel hesabları yaratmaq və silmək — private key bir dəfə qaytarılır və heç vaxt saxlanılmır';
$localized['s2_note']['az'] ??= 'Write əhatəsi read əhatəsini nəzərdə tutur; əksi heç vaxt doğru deyil. Hər mühit üçün ayrıca token verməyi tövsiyə edirik — biri hesabat üçün read-only, biri hesablaşma hostu üçün write və IP-yə bağlı. Sızmış read-only token xərc yarada bilməz.';
$localized['s3']['az'] ??= 'Cavab müqaviləsi';
$localized['s3_p']['az'] ??= 'Hər cavab sabit formaya malik JSON zərfidir. Müştəri tərəfində budaqlanma heç vaxt mesaj mətninə görə deyil, maşın-oxunaqlı xəta identifikatoruna görə olmalıdır. Mesaj mətni lokallaşdırıla bilən və redaktə edilə biləndir və sabit müqavilənin hissəsi deyil; identifikatorlar v1 müqaviləsinin hissəsidir və yeni əsas versiyadan əvvəl silinməyəcək və yenidən təyin olunmayacaq.';
$localized['s3_warn']['az'] ??= 'Yalnız HTTP status koduna güvənməyin; həmişə ok sahəsini qiymətləndirin. Bu nəzəri ehtiyat deyil: bu eyni zəncirdəki bir neçə upstream xidmət, o cümlədən registrar və ödəniş şlüzü, uğursuzluqda 200 qaytarır və real nəticəni yalnız body-də yerləşdirir. Yalnız status kodunu yoxlayan müştəri uğursuzluğu uğur kimi oxuyacaq.';
$localized['s4']['az'] ??= 'Son nöqtələr';
$localized['s4_check']['az'] ??= 'Əlçatanlıq və qiymət';
$localized['s4_state_warn']['az'] ??= 'Müştəri məntiqi mövcud boolean-a görə deyil, vəziyyətə görə budaqlanmalıdır. unchecked dəyəri axtarışın həll olunmadığını bildirir və tutulmuş kimi deyil, təkrar cəhd üçün uyğun keçici vəziyyət kimi qəbul edilməlidir. Bu altı vəziyyəti bir boolean-a sıxışdırmaq bir vaxtlar bu sistemin özündə istifadəçilərə onların üstünlük verdiyi adın artıq mövcud olmadığını bildirmişdi, halbuki o, əslində mövcud idi.';
$localized['s4_states']['az']['free'] ??= 'qeydiyyata alına bilər';
$localized['s4_states']['az']['premium'] ??= 'qeydiyyata alına bilər, registr premium qiyməti ilə';
$localized['s4_states']['az']['taken'] ??= 'artıq qeydiyyatdadır';
$localized['s4_states']['az']['unchecked'] ??= 'axtarış həll olunmadı — təkrar cəhd mümkündür';
$localized['s4_states']['az']['unsupported'] ??= 'uzantı satış kataloqumuzda yoxdur';
$localized['s4_states']['az']['no_price'] ??= 'qeydiyyata alına bilər, lakin etibarlı qiymət mövcud deyil';
$localized['s4_floor_note']['az'] ??= 'true olan price_floored bayrağı o deməkdir ki, sizin tarif endiriminiz həmin uzantıya tam tətbiq olunmayıb, çünki nəticədə yaranan qiymət marja həddimizə çatıb. Bu vəziyyət heç vaxt gizlədilmir; qiymət bölməsində tam təsvir olunur.';
$localized['s4_register']['az'] ??= 'Qeydiyyat';
$localized['s4_order_states']['az']['registered'][0] ??= 'son — domen registrdə qeydiyyatdadır';
$localized['s4_order_states']['az']['registered'][1] ??= 'əlavə tədbir tələb olunmur';
$localized['s4_order_states']['az']['pending'][0] ??= 'son deyil — sifariş qəbul edilib və növbəyə salınıb';
$localized['s4_order_states']['az']['pending'][1] ??= 'artan fasilələrlə domen son nöqtəsini yoxlayın; yenidən sifariş verməyin';
$localized['s4_order_states']['az']['manual'][0] ??= 'son deyil — bizim tərəfdə insan yoxlaması üçün saxlanılıb';
$localized['s4_order_states']['az']['manual'][1] ??= 'məbləğ saxlanılıb və nəticə barədə məlumat veriləcək';
$localized['s4_order_states']['az']['failed'][0] ??= 'son — qeydiyyat tamamlanmadı';
$localized['s4_order_states']['az']['failed'][1] ??= 'məbləğ tam şəkildə kreditinizə qaytarılır';
$localized['s4_pending_warn']['az'] ??= 'pending vəziyyəti uğursuzluq deyil və uğursuzluq kimi idarə edilməməlidir. Onu xəta kimi şərh edib yenidən göndərmək, elə həmin anda qeydiyyata alınan domeni satın ala bilər. Idempotency açarı məhz bu halı məhdudlaşdırmaq üçün mövcuddur və hər ödənişli əməliyyatda onu göndərmək düzgünlük tələbidir.';
$localized['s5']['az'] ??= 'İdempotentlik və təkrar cəhdlər';
$localized['s5_p']['az'] ??= 'Server Idempotency-Key başlığı olmadan sorğuları qəbul edir, lakin bu halda **heç bir dublikat qoruması tətbiq olunmur**; buna görə də hər ödənişli əməliyyatda onu göndərmək istənilən inteqrasiyanın düzgünlük tələbidir. Açar ən çoxu 80 simvoldan ibarətdir və hər hansı iş görülməzdən əvvəl unikal verilənlər bazası indeksində tutulur, ona görə də eyni açarı daşıyan iki paralel sorğu heç vaxt iki maliyyə əməliyyatı yarada bilməz. Təkrar oynadılan cavab mahiyyətcə orijinalla eynidir və replayed bayrağı daşıyır. İlk cəhd xəta ilə bitərsə, açar buraxılır — idempotentlik bir əməliyyatın iki dəfə yerinə yetirilməməsi deməkdir, bir xətanın sonsuza qədər təkrarlanması deyil.';
$localized['s5_warn_title']['az'] ??= 'Yeniləmə açarı cari bitmə tarixini ehtiva etməlidir';
$localized['s5_warn']['az'] ??= 'Əgər açar yalnız domen adından çıxarılarsa, həmin domenin növbəti dövr yenilənməsi eyni açarı yaradır. Server bunu təkrar kimi qəbul edir və əvvəlki cavabı yenidən oynadır: sisteminiz uğuru qeyd edir, müştəridən pul tutulur və registrdə heç bir yenilənmə baş vermir. Bu nasazlıq bitmə tarixinə qədər heç bir siqnal vermir. Açar ən azı domen adını, cari bitmə tarixini və illərlə müddəti ehtiva etməlidir.';
$localized['s5_note']['az'] ??= 'Eyni açarı təkrar istifadə edərək eksponensial fasilə və jitter ilə təkrar cəhd edin; təkrar cəhd zamanı yeni açar yaratmaq bütün zəmanəti puç edir. Rəsmi modullarımız bu açarı sizin üçün yaradır və saxlayır.';
$localized['s6']['az'] ??= 'Xəta identifikatorları';
$localized['s6_rows']['az']['missing_token'] ??= 'Authorization başlığı göndərilməyib';
$localized['s6_rows']['az']['invalid_token'] ??= 'token tanınmadı';
$localized['s6_rows']['az']['token_expired'] ??= 'tokenin müddəti bitib — yenisini verin';
$localized['s6_rows']['az']['token_revoked'] ??= 'token ləğv edilib';
$localized['s6_rows']['az']['ip_not_allowed'] ??= 'mənbə IP bu tokenin icazə siyahısında deyil';
$localized['s6_rows']['az']['insufficient_scope'] ??= 'tokenin tələb olunan icazə sahəsi yoxdur';
$localized['s6_rows']['az']['panel_only'] ??= 'bu əməliyyat API vasitəsilə təqdim olunmur';
$localized['s6_rows']['az']['insufficient_credit'] ??= 'kredit kifayət deyil — tələb olunan və mövcud məbləğlər data daxilindədir';
$localized['s6_rows']['az']['daily_cap_reached'] ??= 'hesabın gündəlik xərc limiti tükənib';
$localized['s6_rows']['az']['already_registered'] ??= 'domen bizim aktiv portfelimizdə mövcuddur';
$localized['s6_rows']['az']['renewal_in_progress'] ??= 'bu domen üçün yenilənmə artıq işləyir';
$localized['s6_rows']['az']['request_in_progress'] ??= 'bu idempotency açarı ilə sorğu hələ emal olunur';
$localized['s6_rows']['az']['tld_blocked'] ??= 'bu uzantıda qeydiyyat müvəqqəti dayandırılıb; heç bir məbləğ tutulmayıb';
$localized['s6_rows']['az']['tld_not_sold'] ??= 'uzantı satış kataloqunda yoxdur';
$localized['s6_rows']['az']['registrant_incomplete'] ??= 'hesabınızdakı registrant məlumatları natamamdır';
$localized['s6_rows']['az']['no_price'] ??= 'etibarlı qiymət mövcud deyil';
$localized['s6_rows']['az']['lookup_failed'] ??= 'registrar axtarışı həll olunmadı — təkrar cəhd mümkündür';
$localized['s6_rows']['az']['registrar_rejected'] ??= 'registrar tələb olunan dəyişikliyi rədd etdi';
$localized['s6_rows']['az']['validation_failed'] ??= 'sorğu yükü yanlışdır — sahə üzrə təfərrüat data daxilindədir';
$localized['s6_rows']['az']['bad_idempotency_key'] ??= 'idempotency açarı 80 simvolu keçir';
$localized['s6_rows']['az']['conflict'] ??= 'bu idempotency açarı artıq fərqli sorğu tərəfindən istifadə olunub';
$localized['s6_rows']['az']['invalid_domain'] ??= 'domen adı sintaktik cəhətdən düzgün deyil';
$localized['s6_rows']['az']['not_found'] ??= 'domen hesabınızda deyil';
$localized['s6_rows']['az']['not_registered'] ??= 'domen hələ registrardа qeydiyyatdan keçməyib — idarəetmə əməliyyatları əlçatan deyil';
$localized['s6_rows']['az']['not_active'] ??= 'yalnız aktiv domen yenilənə bilər';
$localized['s6_rows']['az']['already_yours'] ??= 'domen artıq öz hesabınızdadır';
$localized['s6_rows']['az']['account_inactive'] ??= 'reseller hesabı əlçatan deyil';
$localized['s6_rows']['az']['order_failed'] ??= 'sifariş tamamlanmadı — heç bir məbləğ tutulmayıb';
$localized['s7']['az'] ??= 'Qiymətlər və səviyyələr';
$localized['s7_p']['az'] ??= 'API-nin qaytardığı qiymət sizin alış qiymətinizdir: pərakəndə qiymət minus səviyyə endirimi. Səviyyə eyni vaxtda iki göstəricidən çıxarılır — son on iki aylıq alış həcminiz və aktiv portfel ölçünüz — və gündəlik nəzərdən keçirilir. Təklif olunan qiymət icra zəmanəti deyil; hesablaşma sifariş anında götürülən təzə təklifə əsasən qətidir.';
$localized['s7_bullets']['az'][0] ??= 'Yüksəltmələr dərhal qüvvəyə minir və alış həcmi həddi keçən anda tətbiq olunur.';
$localized['s7_bullets']['az'][1] ??= 'Aşağı salmalar tədricidir: həcmdə azalma əvvəlcə güzəşt müddətinə daxil olur, sonra ən çox bir addım irəliləyir. Bu asimmetriya qəsdəndir.';
$localized['s7_bullets']['az'][2] ??= 'Cari səviyyəniz, növbəti həddə qədər məsafə və son nəzərdən keçirmə tarixi reseller panelində və health endpoint cavabında mövcuddur.';
$localized['s7_floor_title']['az'] ??= 'Marja döşəməsi';
$localized['s7_floor']['az'] ??= 'Marjamız uzantıya görə dəyişir və aidiyyəti reyestrin xərc strukturuna uyğun gəlir. Nazik marjalı uzantılarda — praktikada həm də ən yüksək tələbatlı olanlarda — səviyyə endiriminiz yalnız bizim faktiki xərcimizdən yuxarı qalan döşəməyə qədər tətbiq olunur. Bu döşəmənin işə düşdüyü yerlərdə API price_floored dəyərini true edir və effektiv tətbiq olunan faizi ayrıca qaytarır.';
$localized['s7_floor_why']['az'] ??= 'Bu məhdudiyyətin açıqlanması qəsdən edilmiş seçimdir. Bəyan edilməmiş döşəmə müştərinin uzlaşdıra bilmədiyi, yalnız fakturaları əl ilə yoxlamaqla aşkar edilə bilən uyğunsuzluq yaradır — loyallıq proqramının aradan qaldırmaq üçün nəzərdə tutulduğu iş məhz budur.';
$localized['s8']['az'] ??= 'Kvotalar və limitlər';
$localized['s8_rows']['az']['read'] ??= 'oxuma sorğuları';
$localized['s8_rows']['az']['check'] ??= 'əlçatanlıq və qiymət axtarışları';
$localized['s8_rows']['az']['write'] ??= 'yazma əməliyyatları';
$localized['s8_rows']['az']['years'] ??= 'sifariş üzrə maksimum müddət (il)';
$localized['s8_rows']['az']['tokens'] ??= 'maksimum eyni vaxtda aktiv tokenlər';
$localized['s8_rows']['az']['min'] ??= 'dəqiqə';
$localized['s8_note']['az'] ??= 'Sürət limitini aşmaq 429 qaytarır və əlavə paralellik yox, backoff ilə idarə olunmalıdır. Hər hesabın əlavə olaraq gündəlik xərc limiti var və bu limit reseller panelində aşağı salına bilər. Bu limit partlayış radiusu nəzarətidir: token kompromisi ssenarisində heç kim fərqinə varmazdan əvvəl əldə edilə bilən maksimum itkini məhdudlaşdırır. Onu real gündəlik dövriyyənizin kiçik mislinə qoymağı tövsiyə edirik, daha yüksəyə yox.';
$localized['s9']['az'] ??= 'Qəsdən əhatə xaricində';
$localized['s9_p']['az'] ??= 'Aşağıdakılar tətbiq olunmayıb deyil; onlar qəsdən token səthindən xaric edilib. Meyar aydındır: kompromisə uğramış tokenlə son müştəri domeninin nəzarətini ötürən hər hansı əməliyyat yalnız paneldə insan autentifikasiyası altında həyata keçirilir. Transfer kilidi API vasitəsilə aktivləşdirilə bilər, lakin heç vaxt deaktiv edilə bilməz — qoruma əlavə edən əməliyyat təhlükəsizdir, onu aradan qaldıran deyil.';
$localized['s9_desc']['az']['auth_code'] ??= 'transfer avtorizasiyası (EPP) kodu domen sahibliyi üçün daşıyıcı etimadnamədir; API vasitəsilə qaytarıldıqda tətbiq jurnallarınızda, CDN jurnallarında və xəta izləyicilərində qalır.';
$localized['s9_desc']['az']['transfer_unlock'] ??= 'transfer kilidini söndürmək domeni başqa registratora köçürməyin zəruri ilk addımıdır.';
$localized['s9_desc']['az']['registrant_change'] ??= 'registrantı dəyişmək əlaqə məlumatlarının yenilənməsi deyil, hüquqi sahibliyin transferidir.';
$localized['s9_extra']['az']['dns'] ??= 'DNS qeydlərinin idarə edilməsi bu interfeysin əhatə dairəsindən kənardır; öz ad serverlərinizə və ya DNS provayderinizə həvalə edin.';
$localized['s9_registrant']['az'] ??= 'Cari versiyada reyestr tərəfindəki registrant sizin reseller hesabınızdır, son müştəriniz deyil. Modulunuz və ya kodunuz müştəri əlaqə sahələrini göndərirsə, onlar nəzərə alınmır və saxlanılmır. Son müştəri şəxsiyyət məlumatlarının daşınması müstəqil məlumat yolu tələb edir — açıq razılıq, emal müqaviləsi, saxlama siyasəti və silmə marşrutu — və bu mövcud olana qədər belə məlumatların səssizcə qəbul edilməsi ondan imtina etməkdən pis olardı.';
$localized['s9_ir']['az'] ??= 'İran milli uzantıları bu kanal vasitəsilə təklif olunmur. Beynəlxalq registrator vasitəsilə onların dəyəri birbaşa IRNIC tarifindən qat-qat çoxdur, buna görə axtarış dəstəklənmir qaytarır və heç bir qiymət yaradılmır. Bu texniki deyil, təchizat məhdudiyyətidir və yol xəritəsində izlənir.';
$localized['s10']['az'] ??= 'Rəsmi modullar';
$localized['s10_p']['az'] ??= 'Bu interfeys üçün iki istinad tətbiqi saxlanılır, hər ikisi reseller panelindən yüklənə bilər. Əgər sizin stekiniz bu ikisindən biridirsə, əl ilə yazılmış inteqrasiya əvəzinə modula üstünlük verin: maliyyə qoruyucuları artıq onun içində tətbiq olunub.';
$localized['s10_whmcs']['az'] ??= 'Standart registrator modulu. WHMCS registrars qovluğuna quraşdırılır və yalnız token tələb edir. Axtarış, qeydiyyat, yenilənmə, ad serverlərinin idarə edilməsi, transfer kilidi, status sinxronizasiyası və qiymət cədvəlinin idxalını əhatə edir və idempotentlik açarını özü qurur, bitmə tarixi daxil olmaqla.';
$localized['s10_wp']['az'] ??= 'İstəyə bağlı WooCommerce inteqrasiyası olan WordPress plaqini. Qısa kod axtarış interfeysini göstərir; WooCommerce aktiv olduqda domen səbətə düşür, müştəri öz şlüzünüz vasitəsilə ödəyir və ödəniş təsdiqləndikdən sonra qeydiyyat avtomatik icra olunur. Plugin WooCommerce olmayan quraşdırmalarda da təmiz yüklənir.';
$localized['s10_guards_title']['az'] ??= 'Modulların tətbiq etdiyi üç maliyyə qoruyucusu — və əl ilə yazılmış inteqrasiya da bunları tətbiq etməlidir';
$localized['s10_guards']['az'][0] ??= 'Qiymət heç vaxt brauzerdən qəbul edilmir. Səbətə əlavə etmə anında qiymət bu interfeysdən yenidən sorğulanır və əvəz olunur. Bu qoruyucu olmadan əl ilə hazırlanmış sorğu bahalı domeni ixtiyari məbləğlə səbətə qoya bilər; hesablaşma yenə də həqiqi dəyəri kreditinizdən çıxır və fərq sizin itkinizdir.';
$localized['s10_guards']['az'][1] ??= 'Qeydiyyat icra olunmazdan əvvəl alış qiyməti sifariş anında verilən məbləğlə müqayisə edilir. Artım konfiqurasiya edilmiş tolerantlığı aşırsa, avtomatik qeydiyyat buraxılır və sifariş insan qərarı üçün saxlanılır. Səbətə əlavə etmə ilə ödəniş arasında günlər keçə bilər və valyuta məzənnələri bu pəncərədə dəyişir.';
$localized['s10_guards']['az'][2] ??= 'İdempotentlik açarı sifariş identifikatorundan deyil, sifariş sətri identifikatorundan çıxarılır. Bir sifariş bir neçə domen ehtiva edə bilər və WooCommerce tək sifarişi bir neçə müstəqil yolla ödənilmiş kimi işarələyir: şlüz vebhuku, müştərinin qayıdışı və administratorun əl ilə status dəyişməsi.';
$localized['s11']['az'] ??= 'Yol xəritəsi';
$localized['s11_p']['az'] ??= 'Aşağıdakılar planlaşdırılıb, lakin hələ v1 interfeysində dərc olunmayıb. Buraxılışa qədər müvafiq endpoint-in çağırılması 404 qaytarır. Endpoint əlavə etmək geriyə uyğun dəyişiklikdir və interfeys versiyasını artırmır; müştəriniz cavabda naməlum sahə ilə qarşılaşdıqda xəta verməməlidir.';
$localized['s11_rows']['az']['transfer'] ??= 'daxil olan domen transferi — avtorizasiya kodunun təqdim edilməsi, sorğu vəziyyətinin izlənməsi və əlavə edilən ilin hesablaşdırılması. Hazırlanır. Qeyd edək ki, TLD siyahısı endpoint-i artıq transfer qiymətini qaytarır, beləliklə tam qiymət cədvəli qura bilərsiniz; transfer əməliyyatının özü hələ çağırıla bilməz.';
$localized['s11_rows']['az']['ir'] ??= 'İran milli uzantılarının beynəlxalq registrator vasitəsilə deyil, birbaşa bağlantı ilə təchizatı.';
$localized['s11_rows']['az']['webhook'] ??= 'vəziyyət dəyişiklikləri üçün terminal olmayan sifarişlərdə sorğu göndərmə ehtiyacını aradan qaldıraraq, hadisələrin sizin endpoint-inizə çatdırılması.';
$localized['s11_rows']['az']['contact'] ??= 'müvafiq razılıq və silmə mexanizmləri ilə birlikdə hər son müştəri üçün registrant məlumatları yolu.';
$localized['badge']['ru'] ??= 'API v1 — стабильная версия';
$localized['title']['ru'] ??= 'Справочник API для реселлеров доменов';
$localized['lead']['ru'] ??= 'HTTP-интерфейс для регистрации, продления и управления доменами по цене вашего реселлерского тарифа, предназначенный для автоматического управления из вашей собственной биллинговой системы. Модули WHMCS и WooCommerce построены на этом же интерфейсе.';
$localized['meta_desc']['ru'] ??= 'Полный справочник API для реселлеров доменов ServerNet: аутентификация по токену, проверка цен, регистрация, продление, управление серверами имён, идемпотентность и коды ошибок, а также модули WHMCS и WooCommerce.';
$localized['project_guide_title']['ru'] ??= 'Участие в разработке ServerNet';
$localized['project_guide_summary']['ru'] ??= 'Чтобы работать над сайтом, создайте ветку от develop на GitHub, реализуйте и протестируйте изменение в каталоге его проекта, затем откройте pull request. Руководство по репозиторию описывает расположение файлов, развёртывание и откат.';
$localized['project_guide_link']['ru'] ??= 'Руководство по репозиторию на GitHub';
$localized['tunnel_link']['ru'] ??= 'Ищете управление пользователями туннеля выходного сервера? У этого интерфейса есть собственный справочник:';
$localized['tunnel_link_cta']['ru'] ??= 'Справочник API туннеля выходного сервера';
$localized['toc_title']['ru'] ??= 'На этой странице';
$localized['print']['ru'] ??= 'PDF-версия';
$localized['print_hint']['ru'] ??= 'Открывает версию для печати в новой вкладке; в диалоге печати выберите «Сохранить как PDF» в качестве назначения.';
$localized['s1']['ru'] ??= 'Начало работы';
$localized['s1_steps']['ru'][0] ??= 'Ваш аккаунт должен быть включён как реселлер доменов. До этого конечные точки доменов возвращают ошибку авторизации.';
$localized['s1_steps']['ru'][1] ??= 'В клиентской панели в разделе «Безопасность» выпустите API-токен и сузьте его область действия до минимума, необходимого вашей интеграции.';
$localized['s1_steps']['ru'][2] ??= 'Добавьте исходящий IP вашего собственного сервера в список разрешённых IP для этого токена. Токен без ограничения по IP можно использовать откуда угодно.';
$localized['s1_steps']['ru'][3] ??= 'Пополните баланс аккаунта. Регистрации и продления списываются с вашего кредита в момент вызова; постоплатного биллинга нет.';
$localized['s1_steps']['ru'][4] ??= 'Выполните тестовый вызов конечной точки проверки состояния и сверьте возвращённый тариф и баланс с панелью.';
$localized['s1_warn']['ru'] ??= 'Необработанный токен отображается один раз, в момент выпуска. Мы храним только его криптографический дайджест, и восстановление вычислительно неосуществимо. Утраченный токен необходимо отозвать и заменить; отзыв происходит немедленно и не затрагивает другие токены аккаунта.';
$localized['s2']['ru'] ??= 'Аутентификация и область действия';
$localized['s2_p']['ru'] ??= 'Аутентификация использует bearer-токен в заголовке Authorization. Сессии, cookie и CSRF-слоя нет; каждый запрос независим и не имеет состояния. Токен никогда не должен появляться в пути URL, параметре запроса или коде на стороне браузера, где он попадёт в журналы сервера, журналы CDN и историю браузера.';
$localized['s2_scopes']['ru'] ??= 'Области действия';
$localized['s2_scope_desc']['ru']['read'] ??= 'чтение профиля аккаунта, услуг, счетов и баланса кредита';
$localized['s2_scope_desc']['ru']['domains:read'] ??= 'чтение портфеля доменов, доступности и тарифных цен';
$localized['s2_scope_desc']['ru']['domains:write'] ??= 'регистрация и продление доменов — списание с кредита аккаунта';
$localized['s2_scope_desc']['ru']['domains:manage'] ??= 'изменение серверов имён и флага автопродления у существующих доменов';
$localized['s2_scope_desc']['ru']['tunnel:read'] ??= 'чтение аккаунтов WireGuard-over-TCP вашего выходного сервера';
$localized['s2_scope_desc']['ru']['tunnel:write'] ??= 'создание и удаление аккаунтов туннеля — приватный ключ возвращается один раз и не хранится';
$localized['s2_note']['ru'] ??= 'Область записи подразумевает область чтения; обратное никогда не верно. Мы рекомендуем выпускать отдельный токен для каждой среды — один только для чтения для отчётности, один для записи с привязкой к IP для биллингового хоста. Утёкший токен только для чтения не может привести к расходам.';
$localized['s3']['ru'] ??= 'Контракт ответа';
$localized['s3_p']['ru'] ??= 'Каждый ответ — это JSON-конверт фиксированной формы. Ветвление на стороне клиента должно опираться на машиночитаемый идентификатор ошибки, а не на текст сообщения. Текст сообщения локализуем и может изменяться и не является частью стабильного контракта; идентификаторы входят в контракт v1 и не будут удалены или переопределены до новой мажорной версии.';
$localized['s3_warn']['ru'] ??= 'Не полагайтесь только на HTTP-код состояния; всегда проверяйте поле ok. Это не теоретическая предосторожность: несколько вышестоящих сервисов в этой же цепочке, включая регистратора и платёжный шлюз, возвращают 200 при ошибке и помещают реальный результат только в тело ответа. Клиент, проверяющий только код состояния, воспримет ошибку как успех.';
$localized['s4']['ru'] ??= 'Конечные точки';
$localized['s4_check']['ru'] ??= 'Доступность и цены';
$localized['s4_state_warn']['ru'] ??= 'Клиентская логика должна ветвиться по состоянию, а не по булеву значению available. Значение unchecked означает, что проверка не дала результата, и его следует рассматривать как временное условие, допускающее повторную попытку, а не как занятое имя. Сведение этих шести состояний в одно булево значение однажды сообщило пользователям в этой самой системе, что их предпочтительное имя занято, хотя на самом деле оно было доступно.';
$localized['s4_states']['ru']['free'] ??= 'доступно для регистрации';
$localized['s4_states']['ru']['premium'] ??= 'доступно для регистрации по премиальной цене реестра';
$localized['s4_states']['ru']['taken'] ??= 'уже зарегистрировано';
$localized['s4_states']['ru']['unchecked'] ??= 'проверка не дала результата — можно повторить';
$localized['s4_states']['ru']['unsupported'] ??= 'расширения нет в нашем каталоге продаж';
$localized['s4_states']['ru']['no_price'] ??= 'доступно для регистрации, но надёжная цена недоступна';
$localized['s4_floor_note']['ru'] ??= 'Значение true у флага price_floored означает, что ваша скидка по тарифу не была применена к этому расширению в полном объёме, поскольку итоговая цена достигла нашей минимальной маржи. Это условие никогда не скрывается; оно полностью описано в разделе о ценах.';
$localized['s4_register']['ru'] ??= 'Регистрация';
$localized['s4_order_states']['ru']['registered'][0] ??= 'терминальное — домен зарегистрирован в реестре';
$localized['s4_order_states']['ru']['registered'][1] ??= 'дальнейших действий не требуется';
$localized['s4_order_states']['ru']['pending'][0] ??= 'нетерминальное — заказ принят и поставлен в очередь';
$localized['s4_order_states']['ru']['pending'][1] ??= 'опрашивайте конечную точку домена с увеличивающейся задержкой; не оформляйте заказ повторно';
$localized['s4_order_states']['ru']['manual'][0] ??= 'нетерминальное — задержано для ручной проверки с нашей стороны';
$localized['s4_order_states']['ru']['manual'][1] ??= 'сумма удерживается, результат будет сообщён';
$localized['s4_order_states']['ru']['failed'][0] ??= 'терминальное — регистрация не завершена';
$localized['s4_order_states']['ru']['failed'][1] ??= 'сумма полностью возвращается на ваш баланс';
$localized['s4_pending_warn']['ru'] ??= 'Состояние pending не является ошибкой, и его нельзя обрабатывать как ошибку. Если интерпретировать его как ошибку и отправить запрос повторно, можно купить домен, который в этот самый момент регистрируется. Ключ идемпотентности существует именно для того, чтобы охватить этот случай, и его отправка при каждой оплачиваемой операции является требованием корректности.';
$localized['s5']['ru'] ??= 'Идемпотентность и повторные попытки';
$localized['s5_p']['ru'] ??= 'Сервер принимает запросы без заголовка Idempotency-Key, но в этом случае **защита от дублирования не действует вообще**; поэтому отправка такого заголовка при каждой оплачиваемой операции является требованием корректности для любой интеграции. Ключ имеет длину не более 80 символов и фиксируется в уникальном индексе базы данных до выполнения каких-либо действий, поэтому два одновременных запроса с одним и тем же ключом никогда не могут породить две финансовые транзакции. Повторно возвращённый ответ по существу идентичен исходному и содержит флаг replayed. Если первая попытка завершается ошибкой, ключ освобождается — идемпотентность означает, что одна операция не выполняется дважды, а не то, что одна ошибка повторяется вечно.';
$localized['s5_warn_title']['ru'] ??= 'Ключ продления должен включать текущую дату истечения срока';
$localized['s5_warn']['ru'] ??= 'Если ключ строится только из имени домена, то при продлении того же домена на следующий период будет получен идентичный ключ. Сервер воспримет его как повтор и вернёт предыдущий ответ: ваша система зафиксирует успех, с клиента будет списана плата, а продление в реестре не произойдёт. Эта ошибка не подаёт никаких сигналов до наступления даты истечения срока. Ключ должен включать как минимум имя домена, текущую дату истечения срока и срок в годах.';
$localized['s5_note']['ru'] ??= 'Повторяйте с экспоненциальной задержкой и джиттером, используя тот же ключ; создание нового ключа при повторной попытке сводит на нет всю гарантию. Наши официальные модули создают и сохраняют этот ключ за вас.';
$localized['s6']['ru'] ??= 'Идентификаторы ошибок';
$localized['s6_rows']['ru']['missing_token'] ??= 'заголовок Authorization не был отправлен';
$localized['s6_rows']['ru']['invalid_token'] ??= 'токен не распознан';
$localized['s6_rows']['ru']['token_expired'] ??= 'срок действия токена истёк — выпустите новый';
$localized['s6_rows']['ru']['token_revoked'] ??= 'токен был отозван';
$localized['s6_rows']['ru']['ip_not_allowed'] ??= 'IP-адрес источника отсутствует в списке разрешённых для этого токена';
$localized['s6_rows']['ru']['insufficient_scope'] ??= 'у токена отсутствует требуемая область действия';
$localized['s6_rows']['ru']['panel_only'] ??= 'эта операция не предоставляется через API';
$localized['s6_rows']['ru']['insufficient_credit'] ??= 'недостаточно средств — требуемая и доступная суммы указаны в data';
$localized['s6_rows']['ru']['daily_cap_reached'] ??= 'исчерпан дневной лимит расходов по аккаунту';
$localized['s6_rows']['ru']['already_registered'] ??= 'домен присутствует в нашем активном портфеле';
$localized['s6_rows']['ru']['renewal_in_progress'] ??= 'продление этого домена уже выполняется';
$localized['s6_rows']['ru']['request_in_progress'] ??= 'запрос с этим ключом идемпотентности всё ещё обрабатывается';
$localized['s6_rows']['ru']['tld_blocked'] ??= 'регистрация в этом расширении временно приостановлена; средства не списаны';
$localized['s6_rows']['ru']['tld_not_sold'] ??= 'расширения нет в каталоге продаж';
$localized['s6_rows']['ru']['registrant_incomplete'] ??= 'данные регистранта в вашем аккаунте неполные';
$localized['s6_rows']['ru']['no_price'] ??= 'надёжная цена недоступна';
$localized['s6_rows']['ru']['lookup_failed'] ??= 'запрос к регистратору не разрешился — можно повторить';
$localized['s6_rows']['ru']['registrar_rejected'] ??= 'регистратор отклонил запрошенное изменение';
$localized['s6_rows']['ru']['validation_failed'] ??= 'некорректная полезная нагрузка запроса — подробности по полям в data';
$localized['s6_rows']['ru']['bad_idempotency_key'] ??= 'ключ идемпотентности превышает 80 символов';
$localized['s6_rows']['ru']['conflict'] ??= 'этот ключ идемпотентности уже использован другим запросом';
$localized['s6_rows']['ru']['invalid_domain'] ??= 'имя домена синтаксически некорректно';
$localized['s6_rows']['ru']['not_found'] ??= 'домена нет в вашем аккаунте';
$localized['s6_rows']['ru']['not_registered'] ??= 'домен ещё не зарегистрирован у регистратора — операции управления недоступны';
$localized['s6_rows']['ru']['not_active'] ??= 'продлить можно только активный домен';
$localized['s6_rows']['ru']['already_yours'] ??= 'домен уже находится в вашем собственном аккаунте';
$localized['s6_rows']['ru']['account_inactive'] ??= 'аккаунт реселлера недоступен';
$localized['s6_rows']['ru']['order_failed'] ??= 'заказ не завершён — средства не списаны';
$localized['s7']['ru'] ??= 'Цены и уровни';
$localized['s7_p']['ru'] ??= 'Цена, возвращаемая API, — это ваша цена покупки: розничная цена за вычетом скидки уровня. Уровень определяется одновременно по двум метрикам — вашему объёму покупок за последние двенадцать месяцев и размеру вашего активного портфеля — и пересматривается ежедневно. Указанная цена не является гарантией исполнения; окончательным является расчёт по свежей котировке, взятой в момент заказа.';
$localized['s7_bullets']['ru'][0] ??= 'Повышения применяются немедленно и вступают в силу в момент, когда объём покупок пересекает порог.';
$localized['s7_bullets']['ru'][1] ??= 'Понижения происходят постепенно: при падении объёма сначала наступает льготный период, затем уровень снижается не более чем на одну ступень. Эта асимметрия намеренна.';
$localized['s7_bullets']['ru'][2] ??= 'Ваш текущий уровень, расстояние до следующего порога и дата последнего пересмотра доступны в панели реселлера и в ответе health-эндпоинта.';
$localized['s7_floor_title']['ru'] ??= 'Минимальная маржа';
$localized['s7_floor']['ru'] ??= 'Наша маржа различается по расширениям и следует структуре затрат соответствующего реестра. На расширениях с тонкой маржой — на практике также и с наибольшим спросом — скидка вашего уровня применяется только до порога, который остаётся выше нашей итоговой себестоимости. Там, где этот порог срабатывает, API устанавливает price_floored в true и отдельно возвращает фактически применённый процент.';
$localized['s7_floor_why']['ru'] ??= 'Раскрытие этого ограничения — осознанный выбор. Необъявленный порог создаёт расхождение, которое клиент не может согласовать и которое можно обнаружить только ручной сверкой счетов — именно ту работу, которую программа лояльности призвана устранить.';
$localized['s8']['ru'] ??= 'Квоты и лимиты';
$localized['s8_rows']['ru']['read'] ??= 'запросы на чтение';
$localized['s8_rows']['ru']['check'] ??= 'проверки доступности и цены';
$localized['s8_rows']['ru']['write'] ??= 'операции записи';
$localized['s8_rows']['ru']['years'] ??= 'максимальный срок на заказ (лет)';
$localized['s8_rows']['ru']['tokens'] ??= 'максимальное число одновременно активных токенов';
$localized['s8_rows']['ru']['min'] ??= 'минута';
$localized['s8_note']['ru'] ??= 'Превышение лимита частоты возвращает 429, и это нужно обрабатывать с задержкой и повтором, а не дополнительной параллельностью. Кроме того, у каждого аккаунта есть дневной лимит расходов, который можно уменьшить в панели реселлера. Этот лимит — средство ограничения ущерба: при компрометации токена он ограничивает максимальный возможный убыток до того, как кто-либо это заметит. Мы рекомендуем устанавливать его равным небольшому кратному вашего реального дневного оборота, не выше.';
$localized['s9']['ru'] ??= 'Намеренно вне области действия';
$localized['s9_p']['ru'] ??= 'Следующее не является нереализованным; это намеренно исключено из поверхности токенов. Критерий явный: любая операция, которая при скомпрометированном токене передаёт контроль над доменом конечного клиента, выполняется только при аутентификации человека в панели. Блокировку переноса можно включить через API, но никогда нельзя отключить — операция, добавляющая защиту, безопасна, а снимающая её — нет.';
$localized['s9_desc']['ru']['auth_code'] ??= 'код авторизации передачи (EPP) является предъявительским учётным данным для владения доменом; при возврате через API он сохраняется в журналах вашего приложения, журналах CDN и системах отслеживания ошибок.';
$localized['s9_desc']['ru']['transfer_unlock'] ??= 'отключение блокировки передачи — необходимый первый шаг для переноса домена к другому регистратору.';
$localized['s9_desc']['ru']['registrant_change'] ??= 'изменение регистранта — это передача законного права собственности, а не обновление контактных данных.';
$localized['s9_extra']['ru']['dns'] ??= 'Управление DNS-записями выходит за рамки этого интерфейса; делегируйте его своим собственным серверам имён или DNS-провайдеру.';
$localized['s9_registrant']['ru'] ??= 'В текущей версии регистрант на стороне реестра — это ваш аккаунт реселлера, а не ваш конечный клиент. Если ваш модуль или код отправляет контактные поля клиента, они игнорируются и не сохраняются. Передача идентификационных данных конечного клиента требует независимого канала данных — явного согласия, договора об обработке, политики хранения и механизма удаления — и пока его нет, молчаливое принятие таких данных было бы хуже, чем отказ от них.';
$localized['s9_ir']['ru'] ??= 'Иранские национальные домены не предлагаются через этот канал. Их стоимость через международного регистратора во много раз превышает прямой тариф IRNIC, поэтому запрос возвращает unsupported, и цена вообще не формируется. Это ограничение предложения, а не техническое, и оно отслеживается в дорожной карте.';
$localized['s10']['ru'] ??= 'Официальные модули';
$localized['s10_p']['ru'] ??= 'Для этого интерфейса поддерживаются две эталонные реализации, обе доступны для скачивания в панели реселлера. Если ваш стек — один из этих двух, предпочтите модуль интеграции, написанной вручную: финансовые гарантии уже реализованы в нём.';
$localized['s10_whmcs']['ru'] ??= 'Стандартный модуль регистратора. Он устанавливается в каталог registrars WHMCS и требует только токен. Он охватывает поиск, регистрацию, продление, управление серверами имён, блокировку передачи, синхронизацию статусов и импорт прайс-листа, а также сам формирует ключ идемпотентности, включая дату истечения.';
$localized['s10_wp']['ru'] ??= 'Плагин WordPress с опциональной интеграцией WooCommerce. Шорткод отображает интерфейс поиска; при активном WooCommerce домен попадает в корзину, клиент оплачивает через ваш собственный платёжный шлюз, а регистрация выполняется автоматически после подтверждения оплаты. Плагин также корректно загружается на установках без WooCommerce.';
$localized['s10_guards_title']['ru'] ??= 'Три финансовые гарантии, которые реализуют модули — и которые должна реализовать интеграция, написанная вручную';
$localized['s10_guards']['ru'][0] ??= 'Цена никогда не принимается из браузера. В момент добавления в корзину цена запрашивается заново через этот интерфейс и подставляется. Без этой гарантии вручную сформированный запрос может поместить дорогой домен в корзину по произвольной сумме; при расчёте всё равно списывается реальная стоимость с вашего баланса, а разница — ваша потеря.';
$localized['s10_guards']['ru'][1] ??= 'Перед выполнением регистрации закупочная цена сравнивается с суммой, указанной в момент оформления заказа. Если рост превышает настроенный допуск, автоматическая регистрация пропускается, а заказ удерживается для решения человеком. Между добавлением в корзину и оплатой могут пройти дни, и за это время курсы валют меняются.';
$localized['s10_guards']['ru'][2] ??= 'Ключ идемпотентности формируется из идентификатора строки заказа, а не из идентификатора заказа. Один заказ может содержать несколько доменов, а WooCommerce отмечает один заказ оплаченным через несколько независимых путей: вебхук платёжного шлюза, возврат клиента и ручное изменение статуса администратором.';
$localized['s11']['ru'] ??= 'Дорожная карта';
$localized['s11_p']['ru'] ??= 'Ниже перечислены функции, которые запланированы, но ещё не опубликованы в интерфейсе v1. До их выпуска вызов соответствующей конечной точки возвращает 404. Добавление конечной точки является обратно совместимым изменением и не увеличивает версию интерфейса; ваш клиент не должен выдавать ошибку при обнаружении неизвестного поля в ответе.';
$localized['s11_rows']['ru']['transfer'] ??= 'входящий перенос домена — отправка кода авторизации, отслеживание состояния запроса и оплата добавленного года. В разработке. Обратите внимание, что конечная точка со списком TLD уже возвращает цену переноса, поэтому вы можете составить полную таблицу цен; сама операция переноса пока недоступна для вызова.';
$localized['s11_rows']['ru']['ir'] ??= 'предоставление иранских национальных расширений через прямое подключение, а не через международного регистратора.';
$localized['s11_rows']['ru']['webhook'] ??= 'доставка событий на вашу конечную точку, что устраняет необходимость опрашивать состояние изменений по незавершённым заказам.';
$localized['s11_rows']['ru']['contact'] ??= 'путь данных регистранта для каждого конечного клиента с сопутствующими механизмами согласия и удаления данных.';
return $localized;
