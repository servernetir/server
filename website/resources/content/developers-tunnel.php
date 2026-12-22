<?php

/**
 * محتوای مرجعِ APIِ تونلِ سرورِ اکسیت — سه‌زبانه.
 *
 * ═══ چرا صفحهٔ جداست و نه بخشی از /developers ═══
 *
 * `/developers` عنوانش «مرجع API نمایندگی دامنه» است و کلِ روایتش دربارهٔ
 * ثبت و تمدیدِ دامنه. چهار ردیفِ تونل مدتی داخلِ همان جدولِ endpointها بود و
 * از نظرِ فنی «مستند» بود — ولی مشتری‌ای که برای ساختِ کاربرِ WireGuard به
 * آن صفحه می‌رفت، چهار خط میانِ چهارده خطِ دامنه می‌دید و هیچ توضیحی نه از
 * جریان، نه از فیلدها، نه از ایجنتِ روتر.
 *
 * **فهرست‌شدن مستندسازی نیست.** اگر خواننده بعد از خواندنش نداند از کجا
 * شروع کند، آن صفحه کارش را نکرده.
 *
 * ⚠️ **هیچ عددی این‌جا نیست** — سقفِ اکانت، فاصلهٔ پیمایشِ ایجنت و سقف‌های
 * نرخ در Blade از ثابت‌های کد خوانده می‌شوند. عددِ دستی، اولین باری که
 * تنظیمات عوض شود دروغ می‌گوید.
 *
 * ⚠️ رشته‌ها دو-نقل‌قولی‌اند چون متنِ انگلیسی و ترکی آپاستروف دارد. پس داخلِ
 * متن‌ها از نویسه‌های  "  و  $  استفاده نکنید.
 */

$localized = [

    // ═══════════════════════ سرصفحه ═══════════════════════

    "badge" => ["fa" => "API نسخهٔ ۱ — پایدار", "en" => "API v1 — stable", "tr" => "API v1 — kararli"],

    "title" => [
        "fa" => "مرجع API تونل سرور اکسیت",
        "en" => "Exit Server Tunnel API Reference",
        "tr" => "Cikis Sunucusu Tunel API Referansi",
    ],

    "lead" => [
        "fa" => "ساخت و حذفِ کاربرانِ WireGuard-روی-TCP روی سرورِ اکسیتِ خودتان، از سامانهٔ خودتان. با فعال‌کردنِ اجرای خودکار، peer هم روی روترِ MikroTik شما ساخته می‌شود — بدونِ اینکه کسی دستوری را دستی اجرا کند.",
        "en" => "Create and remove WireGuard-over-TCP users on your own exit server, from your own system. With auto-apply enabled, the peer is also created on your MikroTik router, with nobody running a command by hand.",
        "tr" => "Kendi cikis sunucunuzdaki WireGuard-uzeri-TCP kullanicilarini kendi sisteminizden olusturun ve silin. Otomatik uygulama acikken peer, MikroTik yonlendiricinizde de olusturulur.",
    ],

    "meta_desc" => [
        "fa" => "مرجع API سرورنت برای مدیریت کاربران تونل WireGuard روی TCP: احراز با توکن، ساخت و حذف اکانت، کانفیگ آماده sing-box، و ایجنت روتر MikroTik برای اعمال خودکار peer.",
        "en" => "ServerNet API reference for managing WireGuard-over-TCP tunnel users: token auth, account create and delete, ready sing-box config, and the MikroTik router agent that applies peers automatically.",
        "tr" => "WireGuard-uzeri-TCP tunel kullanicilarini yonetmek icin ServerNet API referansi: token dogrulama, hesap olusturma ve silme, hazir sing-box yapilandirmasi ve MikroTik yonlendirici ajani.",
    ],

    "toc_title" => ["fa" => "در این صفحه", "en" => "On this page", "tr" => "Bu sayfada"],
    "print"     => ["fa" => "نسخهٔ PDF", "en" => "PDF version", "tr" => "PDF surumu"],
    "print_hint" => [
        "fa" => "نسخهٔ چاپی این صفحه در تبِ تازه باز می‌شود؛ از مرورگر «ذخیره به PDF» بگیرید.",
        "en" => "Opens a print-optimised copy in a new tab; use the browser Save as PDF.",
        "tr" => "Yazdirmaya uygun kopyayi yeni sekmede acar; tarayicidan PDF olarak kaydedin.",
    ],

    "back" => [
        "fa" => "مرجع API نمایندگی دامنه",
        "en" => "Domain Reseller API Reference",
        "tr" => "Alan Adi Bayilik API Referansi",
    ],

    // ═══════════════════════ ۱ — پیش‌نیاز ═══════════════════════

    "s1" => ["fa" => "پیش‌نیاز و احراز هویت", "en" => "Prerequisites and authentication", "tr" => "On kosullar ve kimlik dogrulama"],

    "s1_p" => [
        "fa" => "این رابط فقط برای سرورهای اکسیتی کار می‌کند که تونلِ TCP رویشان راه‌اندازی شده است. سروری که چنین پروفایلی ندارد اصلاً در فهرست ظاهر نمی‌شود — پس لازم نیست بدانید کدام سرور قابل است؛ خودِ فهرست جواب است.",
        "en" => "This interface only works for exit servers that have a TCP tunnel configured. A server without such a profile does not appear in the listing at all, so you never have to know which server is eligible: the listing itself is the answer.",
        "tr" => "Bu arayuz yalnizca TCP tuneli yapilandirilmis cikis sunuculari icin calisir. Boyle bir profili olmayan sunucu listede hic gorunmez.",
    ],

    "s1_steps" => [
        "fa" => [
            "در پنل کاربری خود به صفحهٔ امنیت بروید و یک توکن API بسازید.",
            "دو دسترسی tunnel:read و tunnel:write را تیک بزنید.",
            "در صورت نیاز، IP مجاز را روی همان توکن تعیین کنید تا فقط از سرور خودتان کار کند.",
            "توکن فقط یک بار نمایش داده می‌شود؛ همان‌جا ذخیره‌اش کنید.",
        ],
        "en" => [
            "Open the Security page in your client panel and issue an API token.",
            "Tick the two scopes tunnel:read and tunnel:write.",
            "If needed, set an IP allowlist on that token so it only works from your own server.",
            "The token is shown once; store it right there.",
        ],
        "tr" => [
            "Musteri panelinizde Guvenlik sayfasini acin ve bir API tokeni olusturun.",
            "tunnel:read ve tunnel:write kapsamlarini isaretleyin.",
            "Gerekirse tokene IP kisitlamasi ekleyin.",
            "Token yalnizca bir kez gosterilir; hemen kaydedin.",
        ],
    ],

    "s1_warn" => [
        "fa" => "محدودیت IP روی خودِ توکن می‌نشیند، نه روی حساب. اگر قواعد IP حساب را فعال کنید، خودتان را از مرورگر خودتان هم بیرون می‌اندازید.",
        "en" => "The IP allowlist lives on the token, not on the account. Enabling the account level IP rules would also lock you out of your own browser.",
        "tr" => "IP kisitlamasi hesapta degil tokenin uzerindedir. Hesap duzeyi IP kurallari kendi tarayicinizi da disarida birakir.",
    ],

    // ═══════════════════════ ۲ — شناسهٔ سرویس ═══════════════════════

    "s2" => ["fa" => "شناسهٔ سرویس خود را بگیرید", "en" => "Find your service id", "tr" => "Servis kimliginizi bulun"],

    "s2_p" => [
        "fa" => "همهٔ مسیرهای بعدی به یک شناسهٔ عددی نیاز دارند. آن را از این فراخوان بگیرید و در کد خود نگه دارید.",
        "en" => "Every later path needs a numeric id. Read it from this call and keep it in your code.",
        "tr" => "Sonraki tum yollar sayisal bir kimlik ister. Bu cagridan alin ve kodunuzda saklayin.",
    ],

    "s2_warn" => [
        "fa" => "این عدد با کد مشتری شما (مثل SN-571100) یکی نیست. کد مشتری شناسهٔ حساب است، نه شناسهٔ سرویس.",
        "en" => "This number is not your customer code (such as SN-571100). The customer code identifies the account, not the service.",
        "tr" => "Bu numara musteri kodunuz degildir. Musteri kodu hesabi tanimlar, servisi degil.",
    ],

    "s2_fields" => [
        "fa" => [
            "service_id" => "شناسه‌ای که در همهٔ مسیرهای بعدی جای {service} می‌نشیند",
            "host"       => "نام یا آدرسی که کاربر نهایی به آن وصل می‌شود",
            "subnet"     => "رنج داخلی سرور؛ آدرس هر کاربر از همین رنج داده می‌شود",
            "next_ip"    => "اولین آدرس آزاد — اگر ip ندهید همین انتخاب می‌شود",
            "writable"   => "اگر false باشد سرویس فعال نیست و اکانت تازه صادر نمی‌شود",
            "agent"      => "وضعیت اجرای خودکار روی روتر — بخش بعد",
        ],
        "en" => [
            "service_id" => "the id that replaces {service} in every later path",
            "host"       => "the name or address the end user connects to",
            "subnet"     => "the internal range of the server; every user address comes from it",
            "next_ip"    => "first free address, used when you omit ip",
            "writable"   => "false means the service is not active and no account is issued",
            "agent"      => "auto-apply status on the router, see the next section",
        ],
        "tr" => [
            "service_id" => "sonraki yollarda {service} yerine gecen kimlik",
            "host"       => "son kullanicinin baglandigi ad veya adres",
            "subnet"     => "sunucunun dahili araligi; her kullanici adresi buradan verilir",
            "next_ip"    => "ilk bos adres, ip vermezseniz bu secilir",
            "writable"   => "false ise servis etkin degildir ve yeni hesap verilmez",
            "agent"      => "yonlendiricide otomatik uygulama durumu",
        ],
    ],

    // ═══════════════════════ ۳ — ایجنت روتر ═══════════════════════

    "s3" => ["fa" => "اجرای خودکار روی روتر", "en" => "Auto-apply on the router", "tr" => "Yonlendiricide otomatik uygulama"],

    "s3_p" => [
        "fa" => "روتر شما از سمت ما قابل دسترسی نیست، پس ما به آن وصل نمی‌شویم — خودش می‌پرسد. با اجرای دو خط زیر روی روتر، یک اسکریپت و یک زمان‌بند نصب می‌شود که مرتب صف شما را می‌خواند و peerهای تازه را اعمال می‌کند. بدون این کار همه‌چیز کار می‌کند، فقط دستور روتر را باید خودتان اجرا کنید.",
        "en" => "Your router is not reachable from our side, so we never connect to it: it asks us. Running the two lines below installs a script and a scheduler that read your queue regularly and apply new peers. Without this, everything still works, you just run the router command yourself.",
        "tr" => "Yonlendiriciniz bizim tarafimizdan erisilebilir degil, bu yuzden biz baglanmayiz: o bize sorar. Asagidaki iki satir bir betik ve zamanlayici kurar; kuyrugunuzu duzenli okur ve yeni peerlari uygular.",
    ],

    "s3_steps" => [
        "fa" => [
            "با فراخوان زیر توکن ایجنت را بگیرید. پاسخ، همان دو خط آمادهٔ اجرا را هم می‌دهد.",
            "دو خط را در ترمینال روتر MikroTik خود اجرا کنید.",
            "بار اول چند ثانیه طول می‌کشد چون گواهی ریشه هم نصب می‌شود.",
            "پس از آن، وضعیت باید alive شود.",
        ],
        "en" => [
            "Fetch the agent token with the call below; the response also returns the two ready to run lines.",
            "Run those two lines in your MikroTik router terminal.",
            "The first run takes a few seconds because the root certificate is installed too.",
            "After that the status should turn alive.",
        ],
        "tr" => [
            "Asagidaki cagri ile ajan tokenini alin; yanit calistirmaya hazir iki satiri da doner.",
            "Bu iki satiri MikroTik terminalinizde calistirin.",
            "Ilk calisma birkac saniye surer cunku kok sertifika da kurulur.",
            "Sonrasinda durum alive olmalidir.",
        ],
    ],

    "s3_warn" => [
        "fa" => "هر بار که این فراخوان را بزنید، توکن قبلی همان لحظه باطل می‌شود و تا اجرای دو خط تازه روی روتر، اجرای خودکار قطع است. پس اول ترمینال روتر را باز کنید، بعد این را بزنید.",
        "en" => "Each call to this endpoint revokes the previous token immediately, and auto-apply stays down until the two new lines run on the router. Open the router terminal first, then make the call.",
        "tr" => "Bu uc noktaya her cagri onceki tokeni aninda iptal eder. Once yonlendirici terminalini acin, sonra cagriyi yapin.",
    ],

    "s3_alive" => [
        "fa" => "installed یعنی توکن صادر شده؛ alive یعنی روتر واقعاً در دقایق اخیر تماس گرفته. این دو عمداً جدا هستند: ایجنتی که نصب است ولی خاموش، از نظر شما کار نمی‌کند و یک برچسب واحد آن را پنهان می‌کرد.",
        "en" => "installed means a token was issued; alive means the router actually checked in recently. The two are deliberately separate: an agent that is installed but silent does not work from your point of view, and a single label would hide that.",
        "tr" => "installed token verildigi anlamina gelir; alive yonlendiricinin gercekten yakin zamanda baglandigi anlamina gelir. Ikisi bilerek ayridir.",
    ],

    "s3_safe" => [
        "fa" => "سرور هرگز «دستور» به روتر نمی‌فرستد. پاسخ فقط سه مقدار دارد — نام، آدرس و کلید عمومی — و اسکریپت هرکدام را جداگانه اعتبارسنجی می‌کند و خودش دستور را می‌سازد. آدرس هم فقط از داخل رنج خود شما پذیرفته می‌شود.",
        "en" => "The server never sends the router a command. The reply carries only three values, name, address and public key; the script validates each one separately and builds the command itself. The address is only accepted from inside your own range.",
        "tr" => "Sunucu yonlendiriciye asla komut gondermez. Yanit yalnizca ad, adres ve genel anahtar tasir; betik her birini dogrular ve komutu kendisi olusturur.",
    ],

    // ═══════════════════════ ۴ — ساخت اکانت ═══════════════════════

    "s4" => ["fa" => "ساخت کاربر", "en" => "Create a user", "tr" => "Kullanici olusturma"],

    "s4_in" => ["fa" => "ورودی‌ها", "en" => "Input fields", "tr" => "Giris alanlari"],

    "s4_fields" => [
        "fa" => [
            "name"   => "اجباری — ۲ تا ۲۴ نویسهٔ لاتین کوچک، رقم، خط‌تیره یا زیرخط",
            "ip"     => "اختیاری — ندهید تا آدرس آزاد بعدی خودکار انتخاب شود",
            "format" => "اختیاری — singbox پیش‌فرض است؛ legacy برای اپ‌های قدیمی‌تر",
        ],
        "en" => [
            "name"   => "required, 2 to 24 lowercase latin letters, digits, hyphen or underscore",
            "ip"     => "optional, omit it and the next free address is chosen",
            "format" => "optional, singbox is the default; legacy is for older apps",
        ],
        "tr" => [
            "name"   => "zorunlu, 2 ile 24 kucuk latin harfi, rakam, tire veya alt cizgi",
            "ip"     => "istege bagli, vermezseniz siradaki bos adres secilir",
            "format" => "istege bagli, varsayilan singbox; eski uygulamalar icin legacy",
        ],
    ],

    "s4_key" => [
        "fa" => "کلید خصوصی فقط در همین یک پاسخ برمی‌گردد و هرگز ذخیره نمی‌شود. اگر نگهش ندارید، راهی برای بازیابی نیست و باید کاربر را حذف و دوباره بسازید.",
        "en" => "The private key is returned in this one response and is never stored. If you do not keep it there is no way to recover it; you delete the user and create it again.",
        "tr" => "Ozel anahtar yalnizca bu yanitta doner ve asla saklanmaz. Saklamazsaniz geri getirilemez.",
    ],

    "s4_cfg" => [
        "fa" => "میدان config یک کانفیگ کامل sing-box است؛ آن را مستقیم به کاربر نهایی بدهید تا با پسوند json ذخیره و در برنامه‌اش import کند. لازم نیست خودتان چیزی بسازید.",
        "en" => "The config field is a complete sing-box configuration; hand it to the end user to save with a json extension and import into their app. You do not have to build anything.",
        "tr" => "config alani eksiksiz bir sing-box yapilandirmasidir; son kullaniciya verin, json olarak kaydedip uygulamasina aktarsin.",
    ],

    "s4_delivery" => [
        "fa" => "میدان delivery می‌گوید کار کجاست: mode برابر agent یعنی در صف روتر نشست و ظرف چند ثانیه ساخته می‌شود؛ mode برابر manual یعنی ایجنت نصب نیست و باید router_command را خودتان روی روتر اجرا کنید. router_command در هر دو حالت برمی‌گردد، چون ایجنت ممکن است خاموش باشد و آن خط تنها راه نجات در همان لحظه است.",
        "en" => "The delivery field says where the work is: mode agent means it is queued for the router and will be created within seconds; mode manual means no agent is installed and you run router_command yourself. router_command is returned in both cases, because the agent may be down and that line is then the only way out.",
        "tr" => "delivery alani isin nerede oldugunu soyler: agent kuyruga alindi demektir; manual ajan kurulu degil demektir. router_command her iki durumda da doner.",
    ],

    "s4_201" => [
        "fa" => "کد ۲۰۱ به‌تنهایی یعنی «ثبت شد»، نه «کاربر وصل می‌شود». تا وقتی وضعیت اکانت به active نرسیده، آن کانفیگ کار نمی‌کند.",
        "en" => "A 201 alone means recorded, not connected. Until the account state reaches active, that configuration does not work.",
        "tr" => "Tek basina 201 kaydedildi demektir, baglanti kuruldu degil. Hesap durumu active olana kadar yapilandirma calismaz.",
    ],

    // ═══════════════════════ ۵ — وضعیت ═══════════════════════

    "s5" => ["fa" => "فهرست و وضعیت کاربران", "en" => "List users and their state", "tr" => "Kullanicilari ve durumlarini listeleme"],

    "s5_p" => [
        "fa" => "هر کاربر یک میدان state دارد که همان چیزی را می‌گوید که کاربر نهایی تجربه می‌کند، نه یک برچسب داخلی.",
        "en" => "Every user carries a state field that reports what the end user experiences, not an internal label.",
        "tr" => "Her kullanicinin, dahili bir etiketi degil son kullanicinin deneyimini bildiren bir state alani vardir.",
    ],

    "s5_states" => [
        "fa" => [
            "active"  => "روی روتر نشسته و کاربر وصل می‌شود",
            "pending" => "هنوز در صف روتر است — چند ثانیه صبر کنید",
            "failed"  => "روتر نپذیرفت یا ایجنت اجرا نشد؛ لاگ روتر را ببینید",
        ],
        "en" => [
            "active"  => "applied on the router, the user connects",
            "pending" => "still queued for the router, wait a few seconds",
            "failed"  => "the router refused it or the agent never ran; check the router log",
        ],
        "tr" => [
            "active"  => "yonlendiricide uygulandi, kullanici baglanir",
            "pending" => "hala kuyrukta, birkac saniye bekleyin",
            "failed"  => "yonlendirici reddetti veya ajan calismadi; kaydi kontrol edin",
        ],
    ],

    "s5_legacy" => [
        "fa" => "کاربرانی که پیش از راه‌اندازی این صف ساخته شده‌اند هیچ ردیف کاری ندارند و عمداً active گزارش می‌شوند، نه نامعلوم — همه‌شان سالم روی روتر نشسته‌اند.",
        "en" => "Users created before this queue existed have no job row and are deliberately reported as active rather than unknown: they are all sitting correctly on the router.",
        "tr" => "Bu kuyruktan once olusturulan kullanicilarin is kaydi yoktur ve bilerek active olarak bildirilir.",
    ],

    // ═══════════════════════ ۶ — حذف ═══════════════════════

    "s6" => ["fa" => "حذف کاربر", "en" => "Delete a user", "tr" => "Kullanici silme"],

    "s6_p" => [
        "fa" => "با ایجنت فعال، peer خودش از روتر برداشته می‌شود. بدون ایجنت، تا وقتی router_command حذف را اجرا نکنید آن کاربر همچنان وصل می‌شود — حذف از فهرست به‌تنهایی دسترسی را قطع نمی‌کند.",
        "en" => "With the agent enabled the peer is removed from the router for you. Without it, that user keeps connecting until you run the removal router_command: deleting from the listing alone does not cut access.",
        "tr" => "Ajan etkinken peer yonlendiriciden sizin icin kaldirilir. Ajan yoksa, silme komutunu calistirana kadar kullanici baglanmaya devam eder.",
    ],

    // ═══════════════════════ ۷ — خطاها ═══════════════════════

    "s7" => ["fa" => "خطاها و سقف‌ها", "en" => "Errors and limits", "tr" => "Hatalar ve sinirlar"],

    "s7_p" => [
        "fa" => "پاسخ ناموفق همیشه یک کد ماشین‌خوان در میدان error دارد. به متن message تکیه نکنید؛ ممکن است عوض شود.",
        "en" => "A failed response always carries a machine readable code in the error field. Do not depend on the message text, it may change.",
        "tr" => "Basarisiz yanit her zaman error alaninda makine tarafindan okunabilir bir kod tasir.",
    ],

    "s7_errors" => [
        "fa" => [
            "insufficient_scope" => "توکن دسترسی لازم را ندارد",
            "not_found"          => "چنین سرور یا اکانتی در حساب شما نیست",
            "service_not_active" => "سرویس تعلیق، منقضی یا لغو شده است",
            "bad_name"           => "نام با قالب مجاز نمی‌خواند",
            "name_taken"         => "اکانتی با این نام از قبل هست",
            "bad_ip"             => "آدرس از رنج داخلی همین سرور نیست",
            "ip_taken"           => "این آدرس قبلاً داده شده است",
            "limit_reached"      => "به سقف تعداد اکانت رسیده‌اید",
        ],
        "en" => [
            "insufficient_scope" => "the token lacks the required scope",
            "not_found"          => "no such server or account in your account",
            "service_not_active" => "the service is suspended, expired or cancelled",
            "bad_name"           => "the name does not match the allowed pattern",
            "name_taken"         => "an account with this name already exists",
            "bad_ip"             => "the address is not from this server internal range",
            "ip_taken"           => "that address is already in use",
            "limit_reached"      => "you reached the account limit",
        ],
        "tr" => [
            "insufficient_scope" => "token gerekli kapsama sahip degil",
            "not_found"          => "hesabinizda boyle bir sunucu veya hesap yok",
            "service_not_active" => "servis askida, suresi dolmus veya iptal",
            "bad_name"           => "ad izin verilen bicime uymuyor",
            "name_taken"         => "bu adla bir hesap zaten var",
            "bad_ip"             => "adres bu sunucunun dahili araliginda degil",
            "ip_taken"           => "bu adres zaten kullanimda",
            "limit_reached"      => "hesap sinirina ulastiniz",
        ],
    ],

    "s7_limits" => ["fa" => "سقف نرخ", "en" => "Rate limits", "tr" => "Hiz sinirlari"],

    "s7_rows" => [
        "fa" => ["read" => "خواندن", "write" => "ساخت و حذف", "agent" => "صدور توکن ایجنت", "peers" => "حداکثر کاربر روی هر سرور", "min" => "دقیقه"],
        "en" => ["read" => "read", "write" => "create and delete", "agent" => "agent token issue", "peers" => "maximum users per server", "min" => "min"],
        "tr" => ["read" => "okuma", "write" => "olusturma ve silme", "agent" => "ajan tokeni", "peers" => "sunucu basina kullanici", "min" => "dk"],
    ],
];

$localized['badge']['fr'] ??= 'API v1 — stable';
$localized['title']['fr'] ??= 'Référence de l\'API Exit Server Tunnel';
$localized['lead']['fr'] ??= 'Créez et supprimez des utilisateurs WireGuard-over-TCP sur votre propre serveur de sortie, depuis votre propre système. Avec l\'application automatique activée, le pair est également créé sur votre routeur MikroTik, sans que personne n\'exécute de commande à la main.';
$localized['meta_desc']['fr'] ??= 'Référence de l\'API ServerNet pour gérer les utilisateurs de tunnel WireGuard-over-TCP : authentification par jeton, création et suppression de compte, configuration sing-box prête à l\'emploi et agent de routeur MikroTik qui applique les pairs automatiquement.';
$localized['toc_title']['fr'] ??= 'Sur cette page';
$localized['print']['fr'] ??= 'Version PDF';
$localized['print_hint']['fr'] ??= 'Ouvre une copie optimisée pour l\'impression dans un nouvel onglet ; utilisez l\'option Enregistrer au format PDF du navigateur.';
$localized['back']['fr'] ??= 'Référence de l\'API Domain Reseller';
$localized['s1']['fr'] ??= 'Prérequis et authentification';
$localized['s1_p']['fr'] ??= 'Cette interface ne fonctionne que pour les serveurs de sortie qui ont un tunnel TCP configuré. Un serveur sans un tel profil n\'apparaît pas du tout dans la liste, vous n\'avez donc jamais besoin de savoir quel serveur est éligible : la liste elle-même est la réponse.';
$localized['s1_steps']['fr'][0] ??= 'Ouvrez la page Sécurité dans votre panneau client et émettez un jeton d\'API.';
$localized['s1_steps']['fr'][1] ??= 'Cochez les deux portées tunnel:read et tunnel:write.';
$localized['s1_steps']['fr'][2] ??= 'Si nécessaire, définissez une liste d\'adresses IP autorisées sur ce jeton pour qu\'il ne fonctionne que depuis votre propre serveur.';
$localized['s1_steps']['fr'][3] ??= 'Le jeton n\'est affiché qu\'une fois ; conservez-le immédiatement.';
$localized['s1_warn']['fr'] ??= 'La liste d\'adresses IP autorisées est liée au jeton, pas au compte. Activer les règles IP au niveau du compte vous bloquerait également l\'accès depuis votre propre navigateur.';
$localized['s2']['fr'] ??= 'Trouvez votre identifiant de service';
$localized['s2_p']['fr'] ??= 'Chaque chemin ultérieur nécessite un identifiant numérique. Lisez-le à partir de cet appel et conservez-le dans votre code.';
$localized['s2_warn']['fr'] ??= 'Ce nombre n\'est pas votre code client (comme SN-571100). Le code client identifie le compte, pas le service.';
$localized['s2_fields']['fr']['service_id'] ??= 'l\'identifiant qui remplace {service} dans chaque chemin ultérieur';
$localized['s2_fields']['fr']['host'] ??= 'le nom ou l\'adresse à laquelle l\'utilisateur final se connecte';
$localized['s2_fields']['fr']['subnet'] ??= 'la plage interne du serveur ; chaque adresse utilisateur en provient';
$localized['s2_fields']['fr']['next_ip'] ??= 'première adresse libre, utilisée lorsque vous omettez ip';
$localized['s2_fields']['fr']['writable'] ??= 'false signifie que le service n\'est pas actif et qu\'aucun compte n\'est émis';
$localized['s2_fields']['fr']['agent'] ??= 'état de l\'application automatique sur le routeur, voir la section suivante';
$localized['s3']['fr'] ??= 'Application automatique sur le routeur';
$localized['s3_p']['fr'] ??= 'Votre routeur n\'est pas joignable depuis notre côté, nous ne nous y connectons donc jamais : c\'est lui qui nous interroge. L\'exécution des deux lignes ci-dessous installe un script et un planificateur qui lisent régulièrement votre file d\'attente et appliquent les nouveaux pairs. Sans cela, tout fonctionne toujours, vous exécutez simplement la commande du routeur vous-même.';
$localized['s3_steps']['fr'][0] ??= 'Récupérez le jeton de l\'agent avec l\'appel ci-dessous ; la réponse renvoie également les deux lignes prêtes à exécuter.';
$localized['s3_steps']['fr'][1] ??= 'Exécutez ces deux lignes dans le terminal de votre routeur MikroTik.';
$localized['s3_steps']['fr'][2] ??= 'La première exécution prend quelques secondes car le certificat racine est également installé.';
$localized['s3_steps']['fr'][3] ??= 'Ensuite, l\'état devrait passer à alive.';
$localized['s3_warn']['fr'] ??= 'Chaque appel à ce point de terminaison révoque immédiatement le jeton précédent, et l\'application automatique reste inactive jusqu\'à ce que les deux nouvelles lignes soient exécutées sur le routeur. Ouvrez d\'abord le terminal du routeur, puis effectuez l\'appel.';
$localized['s3_alive']['fr'] ??= 'installed signifie qu\'un jeton a été émis ; alive signifie que le routeur s\'est effectivement signalé récemment. Les deux sont volontairement distincts : un agent installé mais silencieux ne fonctionne pas de votre point de vue, et une seule étiquette masquerait cela.';
$localized['s3_safe']['fr'] ??= 'Le serveur n\'envoie jamais de commande au routeur. La réponse ne contient que trois valeurs, name, address et public key ; le script valide chacune séparément et construit la commande lui-même. L\'adresse n\'est acceptée que si elle se trouve dans votre propre plage.';
$localized['s4']['fr'] ??= 'Créer un utilisateur';
$localized['s4_in']['fr'] ??= 'Champs de saisie';
$localized['s4_fields']['fr']['name'] ??= 'obligatoire, 2 à 24 lettres latines minuscules, chiffres, tiret ou trait de soulignement';
$localized['s4_fields']['fr']['ip'] ??= 'facultatif, omettez-le et la prochaine adresse libre est choisie';
$localized['s4_fields']['fr']['format'] ??= 'facultatif, singbox est la valeur par défaut ; legacy est destiné aux applications plus anciennes';
$localized['s4_key']['fr'] ??= 'La clé privée est renvoyée dans cette seule réponse et n\'est jamais stockée. Si vous ne la conservez pas, il n\'existe aucun moyen de la récupérer ; vous supprimez l\'utilisateur et le recréez.';
$localized['s4_cfg']['fr'] ??= 'Le champ config est une configuration sing-box complète ; transmettez-la à l\'utilisateur final pour qu\'il l\'enregistre avec une extension json et l\'importe dans son application. Vous n\'avez rien à construire.';
$localized['s4_delivery']['fr'] ??= 'Le champ delivery indique où en est le travail : mode agent signifie qu\'il est en file d\'attente pour le routeur et sera créé en quelques secondes ; mode manual signifie qu\'aucun agent n\'est installé et que vous exécutez router_command vous-même. router_command est renvoyé dans les deux cas, car l\'agent peut être hors service et cette ligne est alors la seule issue.';
$localized['s4_201']['fr'] ??= 'Un 201 seul signifie enregistré, pas connecté. Tant que l\'état du compte n\'atteint pas active, cette configuration ne fonctionne pas.';
$localized['s5']['fr'] ??= 'Lister les utilisateurs et leur état';
$localized['s5_p']['fr'] ??= 'Chaque utilisateur porte un champ state qui indique ce que vit l\'utilisateur final, et non une étiquette interne.';
$localized['s5_states']['fr']['active'] ??= 'appliqué sur le routeur, l\'utilisateur se connecte';
$localized['s5_states']['fr']['pending'] ??= 'toujours en file d\'attente pour le routeur, patientez quelques secondes';
$localized['s5_states']['fr']['failed'] ??= 'le routeur l\'a refusé ou l\'agent ne s\'est jamais exécuté ; consultez le journal du routeur';
$localized['s5_legacy']['fr'] ??= 'Les utilisateurs créés avant l\'existence de cette file d\'attente n\'ont pas de ligne de tâche et sont volontairement signalés comme active plutôt que unknown : ils sont tous correctement présents sur le routeur.';
$localized['s6']['fr'] ??= 'Supprimer un utilisateur';
$localized['s6_p']['fr'] ??= 'Avec l\'agent activé, le pair est retiré du routeur pour vous. Sans lui, cet utilisateur continue de se connecter jusqu\'à ce que vous exécutiez le router_command de suppression : supprimer uniquement de la liste ne coupe pas l\'accès.';
$localized['s7']['fr'] ??= 'Erreurs et limites';
$localized['s7_p']['fr'] ??= 'Une réponse en échec porte toujours un code lisible par machine dans le champ error. Ne vous fiez pas au texte du message, il peut changer.';
$localized['s7_errors']['fr']['insufficient_scope'] ??= 'le jeton ne dispose pas de la portée requise';
$localized['s7_errors']['fr']['not_found'] ??= 'aucun serveur ou compte de ce type dans votre compte';
$localized['s7_errors']['fr']['service_not_active'] ??= 'le service est suspendu, expiré ou annulé';
$localized['s7_errors']['fr']['bad_name'] ??= 'le nom ne correspond pas au motif autorisé';
$localized['s7_errors']['fr']['name_taken'] ??= 'un compte portant ce nom existe déjà';
$localized['s7_errors']['fr']['bad_ip'] ??= 'l\'adresse n\'appartient pas à la plage interne de ce serveur';
$localized['s7_errors']['fr']['ip_taken'] ??= 'cette adresse est déjà utilisée';
$localized['s7_errors']['fr']['limit_reached'] ??= 'vous avez atteint la limite de comptes';
$localized['s7_limits']['fr'] ??= 'Limites de débit';
$localized['s7_rows']['fr']['read'] ??= 'lecture';
$localized['s7_rows']['fr']['write'] ??= 'création et suppression';
$localized['s7_rows']['fr']['agent'] ??= 'émission de jeton d\'agent';
$localized['s7_rows']['fr']['peers'] ??= 'nombre maximal d\'utilisateurs par serveur';
$localized['s7_rows']['fr']['min'] ??= 'min';
$localized['badge']['ar'] ??= 'API v1 — مستقر';
$localized['title']['ar'] ??= 'مرجع واجهة برمجة تطبيقات نفق الخروج ServerNet';
$localized['lead']['ar'] ??= 'أنشئ مستخدمي WireGuard-over-TCP واحذفهم على خادم الخروج الخاص بك، من نظامك الخاص. عند تفعيل التطبيق التلقائي، يتم إنشاء النظير أيضًا على جهاز MikroTik الخاص بك، دون أن يشغّل أحد أي أمر يدويًا.';
$localized['meta_desc']['ar'] ??= 'مرجع واجهة برمجة تطبيقات ServerNet لإدارة مستخدمي نفق WireGuard-over-TCP: مصادقة الرمز المميز، وإنشاء الحساب وحذفه، وتهيئة sing-box الجاهزة، ووكيل جهاز MikroTik الذي يطبّق النظائر تلقائيًا.';
$localized['toc_title']['ar'] ??= 'في هذه الصفحة';
$localized['print']['ar'] ??= 'نسخة PDF';
$localized['print_hint']['ar'] ??= 'يفتح نسخة محسّنة للطباعة في علامة تبويب جديدة؛ استخدم خيار الحفظ بصيغة PDF في المتصفح.';
$localized['back']['ar'] ??= 'مرجع واجهة برمجة تطبيقات موزّع النطاقات';
$localized['s1']['ar'] ??= 'المتطلبات والمصادقة';
$localized['s1_p']['ar'] ??= 'تعمل هذه الواجهة فقط لخوادم الخروج التي لديها نفق TCP مُهيّأ. الخادم الذي لا يملك هذا الملف الشخصي لا يظهر في القائمة إطلاقًا، لذا لا تحتاج أبدًا إلى معرفة أي خادم مؤهل: القائمة نفسها هي الجواب.';
$localized['s1_steps']['ar'][0] ??= 'افتح صفحة الأمان في لوحة العميل الخاصة بك وأصدر رمزًا مميزًا لواجهة برمجة التطبيقات.';
$localized['s1_steps']['ar'][1] ??= 'حدّد النطاقين tunnel:read و tunnel:write.';
$localized['s1_steps']['ar'][2] ??= 'إذا لزم الأمر، عيّن قائمة عناوين IP مسموحة على ذلك الرمز المميز ليعمل فقط من خادمك الخاص.';
$localized['s1_steps']['ar'][3] ??= 'يُعرض الرمز المميز مرة واحدة؛ خزّنه في مكانه فورًا.';
$localized['s1_warn']['ar'] ??= 'توجد قائمة عناوين IP المسموحة على الرمز المميز، وليس على الحساب. تفعيل قواعد IP على مستوى الحساب قد يقفلك أيضًا خارج متصفحك الخاص.';
$localized['s2']['ar'] ??= 'اعثر على معرّف الخدمة الخاص بك';
$localized['s2_p']['ar'] ??= 'كل مسار لاحق يحتاج إلى معرّف رقمي. اقرأه من هذا الاستدعاء واحتفظ به في الكود الخاص بك.';
$localized['s2_warn']['ar'] ??= 'هذا الرقم ليس رمز العميل الخاص بك (مثل SN-571100). رمز العميل يحدد الحساب، وليس الخدمة.';
$localized['s2_fields']['ar']['service_id'] ??= 'المعرّف الذي يحل محل {service} في كل مسار لاحق';
$localized['s2_fields']['ar']['host'] ??= 'الاسم أو العنوان الذي يتصل به المستخدم النهائي';
$localized['s2_fields']['ar']['subnet'] ??= 'النطاق الداخلي للخادم؛ كل عنوان مستخدم يأتي منه';
$localized['s2_fields']['ar']['next_ip'] ??= 'أول عنوان متاح، يُستخدم عند حذف ip';
$localized['s2_fields']['ar']['writable'] ??= 'false تعني أن الخدمة غير نشطة ولا يُصدر أي حساب';
$localized['s2_fields']['ar']['agent'] ??= 'حالة التطبيق التلقائي على الجهاز، انظر القسم التالي';
$localized['s3']['ar'] ??= 'التطبيق التلقائي على الجهاز';
$localized['s3_p']['ar'] ??= 'جهازك غير قابل للوصول من جانبنا، لذا لا نتصل به أبدًا: هو من يسألنا. تشغيل السطرين أدناه يثبّت برنامجًا نصيًا ومجدولًا يقرآن قائمتك بانتظام ويطبّقان النظائر الجديدة. بدون ذلك، يظل كل شيء يعمل، لكنك تشغّل أمر الجهاز بنفسك.';
$localized['s3_steps']['ar'][0] ??= 'اجلب رمز الوكيل المميز بالاستدعاء أدناه؛ تستعيد الاستجابة أيضًا السطرين الجاهزين للتشغيل.';
$localized['s3_steps']['ar'][1] ??= 'شغّل هذين السطرين في طرفية جهاز MikroTik الخاص بك.';
$localized['s3_steps']['ar'][2] ??= 'يستغرق التشغيل الأول بضع ثوانٍ لأن شهادة الجذر تُثبّت أيضًا.';
$localized['s3_steps']['ar'][3] ??= 'بعد ذلك يجب أن تتحول الحالة إلى alive.';
$localized['s3_warn']['ar'] ??= 'كل استدعاء لهذه النقطة يلغي الرمز المميز السابق فورًا، ويبقى التطبيق التلقائي متوقفًا حتى يُشغّل السطران الجديدان على الجهاز. افتح طرفية الجهاز أولًا، ثم نفّذ الاستدعاء.';
$localized['s3_alive']['ar'] ??= 'تعني installed أنه أُصدر رمز مميز؛ وتعني alive أن الجهاز تحقق فعلًا مؤخرًا. الاثنان منفصلان عمدًا: الوكيل المثبّت لكن الصامت لا يعمل من وجهة نظرك، وتسمية واحدة ستخفي ذلك.';
$localized['s3_safe']['ar'] ??= 'لا يرسل الخادم أبدًا أمرًا إلى الجهاز. تحمل الاستجابة ثلاث قيم فقط: name و address و public key؛ يتحقق البرنامج النصي من كل واحدة على حدة ويبني الأمر بنفسه. لا يُقبل العنوان إلا من داخل نطاقك الخاص.';
$localized['s4']['ar'] ??= 'إنشاء مستخدم';
$localized['s4_in']['ar'] ??= 'حقول الإدخال';
$localized['s4_fields']['ar']['name'] ??= 'مطلوب، من 2 إلى 24 حرفًا لاتينيًا صغيرًا أو رقمًا أو شرطة أو شرطة سفلية';
$localized['s4_fields']['ar']['ip'] ??= 'اختياري، احذفه ليُختار العنوان المتاح التالي';
$localized['s4_fields']['ar']['format'] ??= 'اختياري، singbox هو الافتراضي؛ legacy للتطبيقات الأقدم';
$localized['s4_key']['ar'] ??= 'يُعاد المفتاح الخاص في هذا الرد فقط ولا يُخزَّن أبدًا. إذا لم تحتفظ به فلا توجد طريقة لاستعادته؛ تحذف المستخدم وتنشئه من جديد.';
$localized['s4_cfg']['ar'] ??= 'حقل config هو إعداد sing-box كامل؛ سلّمه للمستخدم النهائي ليحفظه بامتداد json ويستورده في تطبيقه. لا يلزمك بناء أي شيء.';
$localized['s4_delivery']['ar'] ??= 'يبيّن حقل delivery أين وصل العمل: mode agent يعني أنه في قائمة انتظار الموجّه وسيُنشأ خلال ثوانٍ؛ mode manual يعني أنه لا يوجد وكيل مثبّت وأنك تشغّل router_command بنفسك. يُعاد router_command في الحالتين، لأن الوكيل قد يكون متوقفًا وحينها يكون ذلك السطر هو المخرج الوحيد.';
$localized['s4_201']['ar'] ??= 'رمز 201 وحده يعني أنه سُجّل، وليس أنه متصل. إلى أن تصل حالة الحساب إلى active، فإن ذلك الإعداد لا يعمل.';
$localized['s5']['ar'] ??= 'اعرض المستخدمين وحالتهم';
$localized['s5_p']['ar'] ??= 'يحمل كل مستخدم حقل state يبيّن ما يختبره المستخدم النهائي، وليس تسمية داخلية.';
$localized['s5_states']['ar']['active'] ??= 'مطبَّق على الموجّه، والمستخدم يتصل';
$localized['s5_states']['ar']['pending'] ??= 'لا يزال في قائمة انتظار الموجّه، انتظر بضع ثوانٍ';
$localized['s5_states']['ar']['failed'] ??= 'رفضه الموجّه أو لم يعمل الوكيل أبدًا؛ تحقق من سجل الموجّه';
$localized['s5_legacy']['ar'] ??= 'المستخدمون الذين أُنشئوا قبل وجود قائمة الانتظار هذه ليس لديهم صف مهمة ويُبلَّغ عنهم عمدًا كـ active بدلًا من unknown: فهم جميعًا موجودون بشكل صحيح على الموجّه.';
$localized['s6']['ar'] ??= 'احذف مستخدمًا';
$localized['s6_p']['ar'] ??= 'مع تفعيل الوكيل يُزال النظير من الموجّه نيابةً عنك. وبدونه، يظل ذلك المستخدم يتصل إلى أن تشغّل router_command الخاص بالإزالة: الحذف من القائمة وحده لا يقطع الوصول.';
$localized['s7']['ar'] ??= 'الأخطاء والحدود';
$localized['s7_p']['ar'] ??= 'يحمل الرد الفاشل دائمًا رمزًا مقروءًا آليًا في حقل error. لا تعتمد على نص الرسالة، فقد يتغير.';
$localized['s7_errors']['ar']['insufficient_scope'] ??= 'الرمز المميز يفتقر إلى النطاق المطلوب';
$localized['s7_errors']['ar']['not_found'] ??= 'لا يوجد خادم أو حساب بهذا الاسم في حسابك';
$localized['s7_errors']['ar']['service_not_active'] ??= 'الخدمة موقوفة أو منتهية الصلاحية أو ملغاة';
$localized['s7_errors']['ar']['bad_name'] ??= 'الاسم لا يطابق النمط المسموح به';
$localized['s7_errors']['ar']['name_taken'] ??= 'يوجد حساب بهذا الاسم بالفعل';
$localized['s7_errors']['ar']['bad_ip'] ??= 'العنوان ليس من النطاق الداخلي لهذا الخادم';
$localized['s7_errors']['ar']['ip_taken'] ??= 'ذلك العنوان مستخدم بالفعل';
$localized['s7_errors']['ar']['limit_reached'] ??= 'لقد بلغت حد الحسابات';
$localized['s7_limits']['ar'] ??= 'حدود المعدل';
$localized['s7_rows']['ar']['read'] ??= 'قراءة';
$localized['s7_rows']['ar']['write'] ??= 'إنشاء وحذف';
$localized['s7_rows']['ar']['agent'] ??= 'إصدار رمز الوكيل';
$localized['s7_rows']['ar']['peers'] ??= 'الحد الأقصى للمستخدمين لكل خادم';
$localized['s7_rows']['ar']['min'] ??= 'دقيقة';
$localized['badge']['az'] ??= 'API v1 — sabit';
$localized['title']['az'] ??= 'Exit Server Tunnel API İstinadı';
$localized['lead']['az'] ??= 'Öz exit serverinizdə, öz sisteminizdən WireGuard-over-TCP istifadəçiləri yaradın və silin. Avtomatik tətbiq aktiv olduqda, peer həm də MikroTik routerinizdə yaradılır və heç kim əl ilə əmr işlətməli olmur.';
$localized['meta_desc']['az'] ??= 'WireGuard-over-TCP tunnel istifadəçilərini idarə etmək üçün ServerNet API istinadı: token autentifikasiyası, hesab yaratma və silmə, hazır sing-box konfiqurasiyası və peer-ləri avtomatik tətbiq edən MikroTik router agenti.';
$localized['toc_title']['az'] ??= 'Bu səhifədə';
$localized['print']['az'] ??= 'PDF versiyası';
$localized['print_hint']['az'] ??= 'Çap üçün optimallaşdırılmış nüsxəni yeni tabda açır; brauzerin Save as PDF funksiyasından istifadə edin.';
$localized['back']['az'] ??= 'Domain Reseller API İstinadı';
$localized['s1']['az'] ??= 'İlkin şərtlər və autentifikasiya';
$localized['s1_p']['az'] ??= 'Bu interfeys yalnız TCP tunnel konfiqurasiya edilmiş exit serverlər üçün işləyir. Belə profilə malik olmayan server siyahıda ümumiyyətlə görünmür, ona görə hansı serverin uyğun olduğunu bilməli deyilsiniz: siyahının özü cavabdır.';
$localized['s1_steps']['az'][0] ??= 'Müştəri panelinizdə Security səhifəsini açın və API tokeni yaradın.';
$localized['s1_steps']['az'][1] ??= 'tunnel:read və tunnel:write scope-larını işarələyin.';
$localized['s1_steps']['az'][2] ??= 'Lazım gələrsə, həmin token üçün IP allowlist təyin edin ki, o yalnız öz serverinizdən işləsin.';
$localized['s1_steps']['az'][3] ??= 'Token yalnız bir dəfə göstərilir; dərhal orada saxlayın.';
$localized['s1_warn']['az'] ??= 'IP allowlist hesabda deyil, tokenin üzərindədir. Hesab səviyyəsində IP qaydalarını aktivləşdirmək sizi öz brauzerinizdən də bloklayardı.';
$localized['s2']['az'] ??= 'Xidmət id-nizi tapın';
$localized['s2_p']['az'] ??= 'Sonrakı bütün yollar rəqəmsal id tələb edir. Onu bu çağırışdan oxuyun və kodunuzda saxlayın.';
$localized['s2_warn']['az'] ??= 'Bu rəqəm müştəri kodunuz deyil (məsələn SN-571100). Müştəri kodu hesabı müəyyən edir, xidməti yox.';
$localized['s2_fields']['az']['service_id'] ??= 'sonrakı bütün yollarda {service} yerinə qoyulan id';
$localized['s2_fields']['az']['host'] ??= 'son istifadəçinin qoşulduğu ad və ya ünvan';
$localized['s2_fields']['az']['subnet'] ??= 'serverin daxili aralığı; hər istifadəçi ünvanı ondan götürülür';
$localized['s2_fields']['az']['next_ip'] ??= 'ip buraxıldıqda istifadə olunan ilk boş ünvan';
$localized['s2_fields']['az']['writable'] ??= 'false xidmətin aktiv olmadığını və hesab verilmədiyini bildirir';
$localized['s2_fields']['az']['agent'] ??= 'routerdə avtomatik tətbiq statusu, növbəti bölməyə baxın';
$localized['s3']['az'] ??= 'Routerdə avtomatik tətbiq';
$localized['s3_p']['az'] ??= 'Routeriniz bizim tərəfdən əlçatan deyil, ona görə biz heç vaxt ona qoşulmuruq: o, bizə müraciət edir. Aşağıdakı iki sətri işlətmək növbənizi müntəzəm oxuyan və yeni peer-ləri tətbiq edən skript və planlaşdırıcı quraşdırır. Bu olmadan da hər şey işləyir, sadəcə router əmrini özünüz işlədirsiniz.';
$localized['s3_steps']['az'][0] ??= 'Agent tokenini aşağıdakı çağırışla əldə edin; cavab həm də işlətməyə hazır iki sətri qaytarır.';
$localized['s3_steps']['az'][1] ??= 'Həmin iki sətri MikroTik router terminalınızda işlədin.';
$localized['s3_steps']['az'][2] ??= 'İlk işlətmə bir neçə saniyə çəkir, çünki kök sertifikat da quraşdırılır.';
$localized['s3_steps']['az'][3] ??= 'Bundan sonra status alive olmalıdır.';
$localized['s3_warn']['az'] ??= 'Bu endpointə hər çağırış əvvəlki tokeni dərhal ləğv edir və iki yeni sətir routerdə işlədilənə qədər avtomatik tətbiq dayanır. Əvvəlcə router terminalını açın, sonra çağırış edin.';
$localized['s3_alive']['az'] ??= 'installed tokenin verildiyini bildirir; alive routerin həqiqətən yaxınlarda yoxlama etdiyini bildirir. Bu ikisi qəsdən ayrıdır: quraşdırılmış, lakin səssiz agent sizin baxımınızdan işləmir və tək etiket bunu gizlədərdi.';
$localized['s3_safe']['az'] ??= 'Server routerə heç vaxt əmr göndərmir. Cavab yalnız üç dəyər daşıyır: name, address və public key; skript hər birini ayrıca yoxlayır və əmri özü qurur. address yalnız öz aralığınızın daxilindən qəbul edilir.';
$localized['s4']['az'] ??= 'İstifadəçi yarat';
$localized['s4_in']['az'] ??= 'Giriş sahələri';
$localized['s4_fields']['az']['name'] ??= 'məcburidir, 2-dən 24-ə qədər kiçik latın hərfləri, rəqəmlər, defis və ya alt xətt';
$localized['s4_fields']['az']['ip'] ??= 'istəyə bağlıdır, buraxıldıqda növbəti boş ünvan seçilir';
$localized['s4_fields']['az']['format'] ??= 'istəyə bağlı, singbox standartdır; legacy köhnə tətbiqlər üçündür';
$localized['s4_key']['az'] ??= 'Şəxsi açar yalnız bu bir cavabda qaytarılır və heç vaxt saxlanılmır. Onu saxlamasanız, bərpa etməyin yolu yoxdur; istifadəçini silib yenidən yaratmalısınız.';
$localized['s4_cfg']['az'] ??= 'config sahəsi tam sing-box konfiqurasiyasıdır; onu son istifadəçiyə verin ki, json uzantısı ilə saxlayıb tətbiqinə idxal etsin. Sizin heç nə qurmağınıza ehtiyac yoxdur.';
$localized['s4_delivery']['az'] ??= 'delivery sahəsi işin harada olduğunu bildirir: mode agent o deməkdir ki, o, marşrutlaşdırıcı üçün növbəyə qoyulub və bir neçə saniyə ərzində yaradılacaq; mode manual o deməkdir ki, agent quraşdırılmayıb və router_command əmrini özünüz işlədirsiniz. router_command hər iki halda qaytarılır, çünki agent işləməyə bilər və o zaman yeganə çıxış yolu həmin sətirdir.';
$localized['s4_201']['az'] ??= 'Tək 201 yalnız qeydə alındığını bildirir, qoşulduğunu yox. Hesabın vəziyyəti active-ə çatana qədər həmin konfiqurasiya işləmir.';
$localized['s5']['az'] ??= 'İstifadəçiləri və onların vəziyyətini siyahıya al';
$localized['s5_p']['az'] ??= 'Hər istifadəçinin state sahəsi var və o, daxili etiketi deyil, son istifadəçinin nə yaşadığını bildirir.';
$localized['s5_states']['az']['active'] ??= 'marşrutlaşdırıcıda tətbiq olunub, istifadəçi qoşulur';
$localized['s5_states']['az']['pending'] ??= 'hələ də marşrutlaşdırıcı üçün növbədədir, bir neçə saniyə gözləyin';
$localized['s5_states']['az']['failed'] ??= 'marşrutlaşdırıcı onu rədd edib və ya agent heç vaxt işləməyib; marşrutlaşdırıcı jurnalını yoxlayın';
$localized['s5_legacy']['az'] ??= 'Bu növbə mövcud olmadan əvvəl yaradılmış istifadəçilərin job sətri yoxdur və onlar bilərəkdən unknown əvəzinə active kimi göstərilir: hamısı marşrutlaşdırıcıda düzgün yerləşib.';
$localized['s6']['az'] ??= 'İstifadəçini sil';
$localized['s6_p']['az'] ??= 'Agent aktiv olduqda peer sizin üçün marşrutlaşdırıcıdan silinir. O olmadıqda, siz silmə router_command əmrini işlədənə qədər həmin istifadəçi qoşulmağa davam edir: yalnız siyahıdan silmək girişi kəsmir.';
$localized['s7']['az'] ??= 'Xətalar və limitlər';
$localized['s7_p']['az'] ??= 'Uğursuz cavab həmişə error sahəsində maşın tərəfindən oxuna bilən kod daşıyır. Mesaj mətnindən asılı olmayın, o dəyişə bilər.';
$localized['s7_errors']['az']['insufficient_scope'] ??= 'token-də tələb olunan scope yoxdur';
$localized['s7_errors']['az']['not_found'] ??= 'hesabınızda belə server və ya hesab yoxdur';
$localized['s7_errors']['az']['service_not_active'] ??= 'xidmət dayandırılıb, müddəti bitib və ya ləğv edilib';
$localized['s7_errors']['az']['bad_name'] ??= 'ad icazə verilən nümunəyə uyğun deyil';
$localized['s7_errors']['az']['name_taken'] ??= 'bu adla hesab artıq mövcuddur';
$localized['s7_errors']['az']['bad_ip'] ??= 'ünvan bu serverin daxili aralığından deyil';
$localized['s7_errors']['az']['ip_taken'] ??= 'bu ünvan artıq istifadədədir';
$localized['s7_errors']['az']['limit_reached'] ??= 'hesab limitinə çatdınız';
$localized['s7_limits']['az'] ??= 'Sürət limitləri';
$localized['s7_rows']['az']['read'] ??= 'oxuma';
$localized['s7_rows']['az']['write'] ??= 'yaratma və silmə';
$localized['s7_rows']['az']['agent'] ??= 'agent token buraxılışı';
$localized['s7_rows']['az']['peers'] ??= 'server başına maksimum istifadəçi';
$localized['s7_rows']['az']['min'] ??= 'dəq';
$localized['badge']['ru'] ??= 'API v1 — стабильная версия';
$localized['title']['ru'] ??= 'Справочник API Server Tunnel для выхода';
$localized['lead']['ru'] ??= 'Создавайте и удаляйте пользователей WireGuard-over-TCP на собственном exit-сервере из своей системы. При включённом авто-применении peer также создаётся на вашем роутере MikroTik, без ручного запуска команд.';
$localized['meta_desc']['ru'] ??= 'Справочник API ServerNet для управления пользователями туннеля WireGuard-over-TCP: аутентификация по токену, создание и удаление аккаунта, готовый конфиг sing-box и агент роутера MikroTik, автоматически применяющий peer.';
$localized['toc_title']['ru'] ??= 'На этой странице';
$localized['print']['ru'] ??= 'Версия PDF';
$localized['print_hint']['ru'] ??= 'Открывает оптимизированную для печати копию в новой вкладке; используйте «Сохранить как PDF» в браузере.';
$localized['back']['ru'] ??= 'Справочник API реселлера доменов';
$localized['s1']['ru'] ??= 'Предварительные требования и аутентификация';
$localized['s1_p']['ru'] ??= 'Этот интерфейс работает только для exit-серверов с настроенным TCP-туннелем. Сервер без такого профиля вообще не появляется в списке, поэтому вам не нужно знать, какой сервер подходит: сам список даёт ответ.';
$localized['s1_steps']['ru'][0] ??= 'Откройте страницу «Безопасность» в панели клиента и выпустите API-токен.';
$localized['s1_steps']['ru'][1] ??= 'Отметьте два скоупа tunnel:read и tunnel:write.';
$localized['s1_steps']['ru'][2] ??= 'При необходимости задайте для этого токена IP-allowlist, чтобы он работал только с вашего сервера.';
$localized['s1_steps']['ru'][3] ??= 'Токен показывается один раз; сохраните его сразу.';
$localized['s1_warn']['ru'] ??= 'IP-allowlist привязан к токену, а не к аккаунту. Включение IP-правил на уровне аккаунта также заблокировало бы вам доступ из собственного браузера.';
$localized['s2']['ru'] ??= 'Найдите свой service id';
$localized['s2_p']['ru'] ??= 'Для всех последующих путей нужен числовой id. Получите его этим вызовом и сохраните в коде.';
$localized['s2_warn']['ru'] ??= 'Это число — не ваш код клиента (например, SN-571100). Код клиента идентифицирует аккаунт, а не услугу.';
$localized['s2_fields']['ru']['service_id'] ??= 'id, который подставляется вместо {service} во всех последующих путях';
$localized['s2_fields']['ru']['host'] ??= 'имя или адрес, к которому подключается конечный пользователь';
$localized['s2_fields']['ru']['subnet'] ??= 'внутренний диапазон сервера; все адреса пользователей берутся из него';
$localized['s2_fields']['ru']['next_ip'] ??= 'первый свободный адрес, используется, если вы не указали ip';
$localized['s2_fields']['ru']['writable'] ??= 'false означает, что услуга не активна и аккаунт не выдаётся';
$localized['s2_fields']['ru']['agent'] ??= 'статус авто-применения на роутере, см. следующий раздел';
$localized['s3']['ru'] ??= 'Авто-применение на роутере';
$localized['s3_p']['ru'] ??= 'Ваш роутер недоступен с нашей стороны, поэтому мы никогда не подключаемся к нему: он сам обращается к нам. Запуск двух строк ниже устанавливает скрипт и планировщик, которые регулярно читают вашу очередь и применяют новые peer. Без этого всё тоже работает, просто команду на роутере вы запускаете сами.';
$localized['s3_steps']['ru'][0] ??= 'Получите токен агента вызовом ниже; в ответе также возвращаются две готовые к запуску строки.';
$localized['s3_steps']['ru'][1] ??= 'Запустите эти две строки в терминале вашего роутера MikroTik.';
$localized['s3_steps']['ru'][2] ??= 'Первый запуск занимает несколько секунд, так как также устанавливается корневой сертификат.';
$localized['s3_steps']['ru'][3] ??= 'После этого статус должен стать alive.';
$localized['s3_warn']['ru'] ??= 'Каждый вызов этого эндпоинта немедленно отзывает предыдущий токен, и авто-применение остаётся неактивным, пока две новые строки не будут запущены на роутере. Сначала откройте терминал роутера, затем делайте вызов.';
$localized['s3_alive']['ru'] ??= 'installed означает, что токен был выдан; alive означает, что роутер действительно недавно выходил на связь. Эти два состояния намеренно разделены: установленный, но молчащий агент с вашей точки зрения не работает, и одна метка скрыла бы это.';
$localized['s3_safe']['ru'] ??= 'Сервер никогда не отправляет роутеру команду. Ответ содержит только три значения: name, address и public key; скрипт проверяет каждое отдельно и сам формирует команду. Адрес принимается только из вашего собственного диапазона.';
$localized['s4']['ru'] ??= 'Создать пользователя';
$localized['s4_in']['ru'] ??= 'Поля ввода';
$localized['s4_fields']['ru']['name'] ??= 'обязательно, от 2 до 24 строчных латинских букв, цифр, дефиса или подчёркивания';
$localized['s4_fields']['ru']['ip'] ??= 'необязательно; если не указать, будет выбран следующий свободный адрес';
$localized['s4_fields']['ru']['format'] ??= 'необязательно, по умолчанию используется singbox; legacy — для старых приложений';
$localized['s4_key']['ru'] ??= 'Приватный ключ возвращается только в этом одном ответе и никогда не сохраняется. Если вы его не сохраните, восстановить его будет невозможно; вам придётся удалить пользователя и создать его заново.';
$localized['s4_cfg']['ru'] ??= 'Поле config — это полная конфигурация sing-box; передайте её конечному пользователю, чтобы он сохранил её с расширением json и импортировал в своё приложение. Вам не нужно ничего собирать.';
$localized['s4_delivery']['ru'] ??= 'Поле delivery указывает, где находится работа: режим agent означает, что она поставлена в очередь для роутера и будет выполнена в течение нескольких секунд; режим manual означает, что агент не установлен и вы запускаете router_command самостоятельно. router_command возвращается в обоих случаях, потому что агент может быть недоступен, и тогда эта строка — единственный выход.';
$localized['s4_201']['ru'] ??= 'Код 201 сам по себе означает только запись, а не подключение. Пока состояние аккаунта не достигнет active, эта конфигурация не работает.';
$localized['s5']['ru'] ??= 'Список пользователей и их состояний';
$localized['s5_p']['ru'] ??= 'У каждого пользователя есть поле state, которое отражает то, что видит конечный пользователь, а не внутреннюю метку.';
$localized['s5_states']['ru']['active'] ??= 'применено на роутере, пользователь подключается';
$localized['s5_states']['ru']['pending'] ??= 'всё ещё в очереди для роутера, подождите несколько секунд';
$localized['s5_states']['ru']['failed'] ??= 'роутер отклонил запрос или агент так и не запустился; проверьте лог роутера';
$localized['s5_legacy']['ru'] ??= 'У пользователей, созданных до появления этой очереди, нет строки задания, и они намеренно отображаются как active, а не unknown: все они корректно работают на роутере.';
$localized['s6']['ru'] ??= 'Удалить пользователя';
$localized['s6_p']['ru'] ??= 'При включённом агенте peer удаляется с роутера автоматически. Без него этот пользователь продолжит подключаться, пока вы не выполните router_command для удаления: удаление только из списка не отключает доступ.';
$localized['s7']['ru'] ??= 'Ошибки и ограничения';
$localized['s7_p']['ru'] ??= 'Ответ с ошибкой всегда содержит машиночитаемый код в поле error. Не полагайтесь на текст сообщения, он может измениться.';
$localized['s7_errors']['ru']['insufficient_scope'] ??= 'у токена нет требуемой области действия';
$localized['s7_errors']['ru']['not_found'] ??= 'такого сервера или аккаунта в вашем аккаунте нет';
$localized['s7_errors']['ru']['service_not_active'] ??= 'сервис приостановлен, истёк или отменён';
$localized['s7_errors']['ru']['bad_name'] ??= 'имя не соответствует разрешённому шаблону';
$localized['s7_errors']['ru']['name_taken'] ??= 'аккаунт с таким именем уже существует';
$localized['s7_errors']['ru']['bad_ip'] ??= 'адрес не входит во внутренний диапазон этого сервера';
$localized['s7_errors']['ru']['ip_taken'] ??= 'этот адрес уже используется';
$localized['s7_errors']['ru']['limit_reached'] ??= 'вы достигли лимита аккаунтов';
$localized['s7_limits']['ru'] ??= 'Ограничения частоты запросов';
$localized['s7_rows']['ru']['read'] ??= 'чтение';
$localized['s7_rows']['ru']['write'] ??= 'создание и удаление';
$localized['s7_rows']['ru']['agent'] ??= 'выдача токена агента';
$localized['s7_rows']['ru']['peers'] ??= 'максимум пользователей на сервер';
$localized['s7_rows']['ru']['min'] ??= 'мин';
return $localized;
