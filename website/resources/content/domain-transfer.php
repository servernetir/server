<?php

/**
 * صفحهٔ عمومیِ انتقالِ دامنه — سه‌زبانه.
 *
 * ⚠️ رشته‌ها دو-نقل‌قولی‌اند چون متنِ انگلیسی و ترکی آپاستروف دارد. پس داخلِ
 * متن‌ها از نویسه‌های  "  و  $  استفاده نکنید.
 *
 * ⚠️ هیچ قیمتی این‌جا نیست. قیمتِ انتقال per-TLD است و از `TldPriceBook`
 * می‌آید؛ عددِ تایپ‌شده در یک صفحهٔ بازاریابی، اولین باری که نرخِ ارز بپرد
 * دروغ می‌گوید — و روی دامنه که حاشیه‌اش کم است، همان دروغ ضرر است.
 */

return [

    "badge" => ["fa" => "انتقال دامنه", "en" => "Domain transfer", "tr" => "Alan adı transferi"],

    "title" => [
        "fa" => "دامنه‌تان را به سرورنت منتقل کنید",
        "en" => "Move your domain to ServerNet",
        "tr" => "Alan adınızı ServerNet’e taşıyın",
    ],

    "lead" => [
        "fa" => "با انتقال دامنه به سرورنت، نام‌سرورهای فعلی حفظ می‌شوند. برای بیشتر پسوندها، یک سال هم به اعتبار دامنه اضافه می‌شود.",
        "en" => "Your nameservers stay the same when you transfer your domain to ServerNet. For most extensions, the transfer also adds one year to your registration.",
        "tr" => "Alan adınızı ServerNet’e taşıdığınızda ad sunucularınız değişmez. Çoğu uzantıda kayıt süreniz bir yıl uzar.",
    ],

    "meta_desc" => [
        "fa" => "راهنمای انتقال دامنه به سرورنت با پشتیبانی شبانه‌روزی. پیش‌نیازها، زمان انتقال و شرایط تمدید پسوندتان را پیش از پرداخت بررسی کنید.",
        "en" => "Transfer your domain to ServerNet with 24/7 support. Check the requirements, transfer time and renewal terms for your extension before you pay.",
        "tr" => "Alan adınızı 7/24 destekle ServerNet’e taşıyın. Ödeme yapmadan önce gerekli adımları, transfer süresini ve uzantınıza göre yenileme koşullarını inceleyin.",
    ],

    "cta" => ["fa" => "شروع انتقال", "en" => "Start the transfer", "tr" => "Transferi başlat"],
    "cta_note" => [
        "fa" => "برای شروع باید وارد حساب کاربری شوید.",
        "en" => "You need to sign in to start.",
        "tr" => "Başlamak için hesabınıza giriş yapmanız gerekir.",
    ],

    // ═══════════ چرا ═══════════

    "why" => ["fa" => "چرا منتقل کنید", "en" => "Why move", "tr" => "Neden transfer etmelisiniz?"],

    "why_items" => [
        "fa" => [
            ["تمدید همراه با انتقال", "برای بیشتر پسوندها، هزینهٔ انتقال شامل یک سال تمدید است. شرایط پسوندتان را پیش از پرداخت ببینید."],
            ["تداوم کار سایت و ایمیل", "نام‌سرورها تغییر نمی‌کنند. در طول انتقال، سرویس DNS و میزبانی سایت و ایمیل را فعال نگه دارید."],
            ["مدیریت از یک پنل", "دامنه، هاست و سرورتان در یک حساب و یک صورت‌حساب جمع می‌شوند و سررسیدها را یک‌جا می‌بینید."],
            ["یادآوریِ تمدید", "پیش از سررسید فاکتور صادر و به شما اطلاع داده می‌شود؛ دامنه‌ای که فراموش شود از دست می‌رود."],
        ],
        "en" => [
            ["Renewal on transfer", "For most extensions, the transfer fee includes one year of renewal. Check the terms for your extension before paying."],
            ["Keep your site and email running", "Your nameservers stay the same. Keep your DNS, web hosting and email services active throughout the transfer."],
            ["One panel, one invoice", "Domains, hosting and servers sit in one account with a single billing history and one place to see every due date."],
            ["Renewal reminders", "We issue the invoice and notify you before expiry. A forgotten domain is a lost domain."],
        ],
        "tr" => [
            ["Transferle birlikte yenileme", "Çoğu uzantıda transfer ücretine bir yıllık yenileme dâhildir. Ödeme yapmadan önce uzantınızın koşullarını kontrol edin."],
            ["Siteniz ve e-postanız çalışmaya devam etsin", "Ad sunucularınız değişmez. Transfer boyunca DNS, web barındırma ve e-posta hizmetlerinizi etkin tutun."],
            ["Tek panel, tek fatura", "Alan adlarınız, hosting hizmetleriniz ve sunucularınız tek hesapta, tek fatura geçmişinde ve tüm son ödeme tarihlerini görebileceğiniz tek bir yerde toplanır."],
            ["Yenileme hatırlatmaları", "Süre dolmadan faturayı düzenler ve sizi bilgilendiririz. Unutulan bir alan adı kaybedilebilir."],
        ],
    ],

    // ═══════════ پیش‌نیاز ═══════════

    "need" => ["fa" => "پیش از شروع", "en" => "Before you start", "tr" => "Başlamadan önce"],

    "need_p" => [
        "fa" => "این چهار مورد را نزدِ رجیسترارِ فعلی‌تان آماده کنید. اگر یکی‌شان نباشد، رجیستری درخواست را رد می‌کند و فقط وقت تلف می‌شود.",
        "en" => "Prepare these four things at your current registrar. If any is missing the registry rejects the request and the only cost is lost time.",
        "tr" => "Mevcut alan adı kayıt kuruluşunuzda bu dört hazırlığı yapın. Bunlardan biri eksikse alan adı sicili isteği reddeder ve yalnızca zaman kaybetmiş olursunuz.",
    ],

    "need_items" => [
        "fa" => [
            ["قفلِ انتقال باز باشد", "در پنلِ رجیسترارِ فعلی گزینهٔ Transfer Lock یا clientTransferProhibited را خاموش کنید."],
            ["کدِ انتقال (EPP/Auth Code)", "همان‌جا کد را بگیرید. این کد کلیدِ مالکیتِ دامنه است — آن را در گفتگوی عمومی یا ایمیلِ بی‌رمز نفرستید."],
            ["ایمیلِ مالک در دسترس باشد", "مطمئن شوید به ایمیل مالک دامنه که در اطلاعات ثبت دامنه (WHOIS) درج شده دسترسی دارید تا درخواست تأیید را دریافت کنید."],
            ["محدودیت ۶۰ روزه را بررسی کنید", "طبق مقررات ICANN ممکن است تا ۶۰ روز پس از ثبت دامنه یا آخرین انتقال، امکان انتقال دوباره وجود نداشته باشد."],
        ],
        "en" => [
            ["Transfer lock off", "In your current registrar panel, disable Transfer Lock (clientTransferProhibited)."],
            ["Authorization code (EPP)", "Obtain it from the same panel. This code is the ownership key — never send it over public chat or unencrypted email."],
            ["Access to the registrant email", "Make sure you can receive approval requests at the registrant email address in the domain registration record (WHOIS)."],
            ["Check the 60-day transfer lock", "Under ICANN rules, a transfer lock may apply for 60 days after registration or the last transfer."],
        ],
        "tr" => [
            ["Transfer kilidini kaldırın", "Mevcut kayıt kuruluşunuzun panelinde transfer kilidini (clientTransferProhibited) devre dışı bırakın."],
            ["Yetkilendirme kodu (EPP)", "Kodu aynı panelden alın. Bu kod alan adının sahiplik anahtarıdır; açık sohbetlerde veya şifrelenmemiş e-postalarda asla paylaşmayın."],
            ["Kayıt sahibinin e-postasına erişim", "Onay isteğini alabilmek için WHOIS kaydında alan adı sahibine ait e-posta adresine erişebildiğinizden emin olun."],
            ["60 günlük transfer kilidini kontrol edin", "ICANN kuralları uyarınca ilk kayıttan veya son transferden sonra 60 gün boyunca transfer kilidi uygulanabilir."],
        ],
    ],

    // ═══════════ مراحل ═══════════

    "how" => ["fa" => "مراحل انتقال", "en" => "How it works", "tr" => "Transfer nasıl yapılır?"],

    "how_steps" => [
        "fa" => [
            ["نام دامنه را وارد کنید", "بررسی می‌کنیم که پسوندش را می‌فروشیم و دامنه واقعاً ثبت‌شده است. تا این‌جا هیچ مبلغی درگیر نمی‌شود."],
            ["فاکتور را پرداخت کنید", "پیش از ارسال درخواست، فاکتور را پرداخت کنید. برای بیشتر پسوندها، هزینهٔ انتقال شامل یک سال تمدید است."],
            ["کدِ انتقال را وارد کنید", "کد EPP را در صفحهٔ دامنه در پنل خود وارد کنید. کد را همراه درخواست به شرکت ثبت‌کننده می‌فرستیم و آن را ذخیره نمی‌کنیم."],
            ["تأیید و تحویل", "رجیسترارِ فعلی معمولاً تا ۵ روزِ کاری تأیید می‌کند. نتیجه — چه موفق چه ناموفق — به شما اطلاع داده می‌شود."],
        ],
        "en" => [
            ["Enter the domain", "We verify that we sell the extension and that the domain really is registered. No money is involved at this point."],
            ["Pay the invoice", "Pay the invoice before we submit the request. For most extensions, the transfer fee includes one year of renewal."],
            ["Enter the authorization code", "Enter the EPP code on the domain page in your account. We send it to the registrar with the request and do not store it."],
            ["Approval and handover", "The losing registrar usually approves within five business days. You are notified of the outcome either way."],
        ],
        "tr" => [
            ["Alan adını girin", "Uzantıyı sattığımızı ve alan adının gerçekten kayıtlı olduğunu doğrularız. Bu aşamada herhangi bir ödeme yapılmaz."],
            ["Faturayı ödeyin", "Talebinizi iletmeden önce faturayı ödeyin. Çoğu uzantıda transfer ücretine bir yıllık yenileme dâhildir."],
            ["Yetkilendirme kodunu girin", "Hesabınızdaki alan adı sayfasına EPP kodunu girin. Kodu taleple birlikte kayıt kuruluşuna göndeririz ve saklamayız."],
            ["Onay ve teslim", "Mevcut kayıt kuruluşu genellikle beş iş günü içinde onay verir. Sonuç ister olumlu ister olumsuz olsun, size bildirilir."],
        ],
    ],

    // ═══════════ صداقت ═══════════

    "honest" => ["fa" => "چیزهایی که باید بدانید", "en" => "What we will not hide", "tr" => "Bilmeniz gerekenler"],

    "honest_items" => [
        "fa" => [
            "انتقال آنی نیست. پنجرهٔ تأییدِ رجیستری تا ۵ روزِ کاری است و در اختیارِ ما نیست.",
            "اگر رجیسترارِ فعلی یا مالک، درخواست را رد کند، انتقال انجام نمی‌شود و **کلِ مبلغ به اعتبارِ حسابِ شما بازمی‌گردد**.",
            "دامنه‌های ‎.ir و زیردامنه‌های آن از این مسیر منتقل نمی‌شوند. آن‌ها را مستقیماً در ایرنیک (IRNIC) مدیریت کنید.",
            "برخی پسوندها یک سال به اعتبار اضافه نمی‌کنند (قاعدهٔ خودِ رجیستری است، نه سیاستِ ما). پیش از پرداخت، همین صفحه قیمت و شرایطِ همان پسوند را نشان می‌دهد.",
        ],
        "en" => [
            "A transfer is not instant. The registry approval window is up to five business days and is not under our control.",
            "If the losing registrar or the registrant refuses, the transfer does not happen and **the full amount returns to your account credit**.",
            "Iranian national extensions (.ir and its subdomains) are not transferred through this channel; they are managed directly at IRNIC.",
            "A few extensions do not add a year on transfer — that is the registry policy, not ours. The price and terms for your specific extension are shown before you pay.",
        ],
        "tr" => [
            "Transfer anında gerçekleşmez. Alan adı sicilinin onay süresi beş iş gününe kadar uzayabilir ve bu süre bizim kontrolümüzde değildir.",
            "Mevcut kayıt kuruluşu veya kayıt sahibi isteği reddederse transfer gerçekleşmez ve **tutarın tamamı hesap bakiyenize iade edilir**.",
            "İran’ın ulusal uzantıları (.ir ve alt alan adları) bu kanal üzerinden transfer edilmez; doğrudan IRNIC üzerinden yönetilir.",
            "Bazı uzantılarda transfer kayıt süresine bir yıl eklemez. Bu, bizim değil alan adı sicilinin kuralıdır. Ödeme yapmadan önce ilgili uzantının fiyatı ve koşulları gösterilir.",
        ],
    ],

    // ═══════════ پرسش‌ها ═══════════

    "faq" => ["fa" => "پرسش‌های پرتکرار", "en" => "Frequently asked", "tr" => "Sık sorulan sorular"],

    "faqs" => [
        "fa" => [
            ["در مدتِ انتقال سایتم قطع می‌شود؟", "انتقال دامنه شرکت ثبت‌کننده را تغییر می‌دهد و رکوردهای DNS را دست‌نخورده نگه می‌دارد. اگر خدمات DNS، میزبانی و ایمیل فعال بمانند، سایت و ایمیل شما به کار ادامه می‌دهند."],
            ["اعتبارِ باقی‌ماندهٔ دامنه‌ام از بین می‌رود؟", "خیر. اعتبار باقی‌مانده حفظ می‌شود و برای بیشتر پسوندها یک سال به آن اضافه می‌شود."],
            ["کدِ انتقال را نگه می‌دارید؟", "خیر، و این تصمیمِ آگاهانه است. آن کد کلیدِ مالکیتِ دامنه است؛ در همان درخواست به رجیسترار می‌رود و هیچ‌جا ذخیره نمی‌شود. اگر انتقال رد شد، دوباره از شما می‌پرسیم."],
            ["اگر انتقال انجام نشود چه می‌شود؟", "مبلغِ پرداختی به‌طور کامل به اعتبارِ حسابِ شما بازمی‌گردد و می‌توانید از همان اعتبار برای هر سرویسِ دیگری استفاده کنید یا درخواست را دوباره بفرستید."],
            ["چند دامنه را هم‌زمان می‌توانم منتقل کنم؟", "محدودیتی ندارد؛ هر دامنه فاکتور و کدِ انتقالِ خودش را دارد."],
        ],
        "en" => [
            ["Will my site go down during the transfer?", "A transfer changes your registrar and leaves your DNS records intact. Your site and email keep running as long as your DNS, hosting and email services stay active."],
            ["Do I lose the time left on my domain?", "No. You keep the remaining time. For most extensions, an extra year is added to it."],
            ["Do you store the authorization code?", "No, and that is deliberate. The code is the ownership key; it goes to the registrar in the same request and is never persisted. If the transfer is refused we ask you for it again."],
            ["What if the transfer fails?", "The full amount returns to your account credit. You can spend it on any other service or file the request again."],
            ["How many domains can I transfer at once?", "There is no limit; each domain has its own invoice and its own authorization code."],
        ],
        "tr" => [
            ["Transfer sırasında sitem kesintiye uğrar mı?", "Transferle birlikte kayıt kuruluşunuz değişir, DNS kayıtlarınız aynı kalır. DNS, barındırma ve e-posta hizmetleriniz etkin kaldığı sürece siteniz ve e-postanız çalışmaya devam eder."],
            ["Alan adımın kalan süresi kaybolur mu?", "Hayır. Kalan süre korunur ve çoğu uzantıda bu süreye bir yıl eklenir."],
            ["Yetkilendirme kodunu saklıyor musunuz?", "Hayır, bu bilinçli bir karardır. Kod sahiplik anahtarıdır; aynı istekle kayıt kuruluşuna gönderilir ve kalıcı olarak saklanmaz. Transfer reddedilirse kodu tekrar isteriz."],
            ["Transfer başarısız olursa ne olur?", "Tutarın tamamı hesap bakiyenize iade edilir. Bakiyeyi başka bir hizmette kullanabilir veya transfer başvurusunu yeniden gönderebilirsiniz."],
            ["Aynı anda kaç alan adını transfer edebilirim?", "Sınır yoktur; her alan adının ayrı faturası ve yetkilendirme kodu vardır."],
        ],
    ],

    "search_cta" => ["fa" => "ثبت دامنهٔ جدید", "en" => "Register a new domain", "tr" => "Yeni alan adı kaydet"],

    "form_label" => ["fa" => "نام دامنه", "en" => "Domain name", "tr" => "Alan adı"],
];
