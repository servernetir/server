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
        "fa" => "انتقال، دامنه را خاموش نمی‌کند: سایت و ایمیل شما در تمامِ مدت بالا می‌مانند و یک سال به اعتبارِ دامنه اضافه می‌شود.",
        "en" => "A transfer does not take your domain offline: your site and email keep running throughout, and one year is added to the registration.",
        "tr" => "Transfer alan adınızı devre dışı bırakmaz: siteniz ve e-postanız işlem boyunca çalışmaya devam eder ve kayıt süresine bir yıl eklenir.",
    ],

    "meta_desc" => [
        "fa" => "انتقال دامنه به سرورنت بدون قطعی سایت و ایمیل، با یک سال تمدید رایگان، پنل فارسی و پشتیبانی شبانه‌روزی. راهنمای گام‌به‌گام و پیش‌نیازها.",
        "en" => "Transfer your domain to ServerNet with no downtime for your site or email, one extra year included, and 24/7 support. Step-by-step guide and requirements.",
        "tr" => "Alan adınızı sitenizde ve e-postanızda kesinti olmadan ServerNet’e taşıyın. Bir ek yıl ve 7/24 destek dâhil. Adım adım rehber ve ön koşullar.",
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
            ["یک سال اضافه می‌شود", "انتقالِ موفق یک سال به اعتبارِ دامنه اضافه می‌کند؛ پس هزینه‌ای که می‌دهید عملاً هزینهٔ تمدید است، نه هزینهٔ جابه‌جایی."],
            ["سایت و ایمیل قطع نمی‌شود", "نام‌سرورهای فعلیِ شما دست‌نخورده منتقل می‌شوند. تا وقتی خودتان تغییرشان ندهید، هیچ‌چیز جابه‌جا نمی‌شود."],
            ["مدیریت از یک پنل", "دامنه، هاست و سرورتان در یک حساب و یک صورت‌حساب جمع می‌شوند و سررسیدها را یک‌جا می‌بینید."],
            ["یادآوریِ تمدید", "پیش از سررسید فاکتور صادر و به شما اطلاع داده می‌شود؛ دامنه‌ای که فراموش شود از دست می‌رود."],
        ],
        "en" => [
            ["One year is added", "A completed transfer adds a year to the registration, so what you pay is effectively a renewal rather than a moving fee."],
            ["No downtime", "Your current nameservers move across untouched. Nothing changes until you decide to change it."],
            ["One panel, one invoice", "Domains, hosting and servers sit in one account with a single billing history and one place to see every due date."],
            ["Renewal reminders", "We issue the invoice and notify you before expiry. A forgotten domain is a lost domain."],
        ],
        "tr" => [
            ["Bir yıl eklenir", "Tamamlanan transfer, kayıt süresine bir yıl ekler. Ödediğiniz tutar böylece taşıma ücreti yerine fiilen yenileme ücreti olur."],
            ["Kesinti olmaz", "Mevcut ad sunucularınız değiştirilmeden aktarılır. Siz değiştirmeye karar verene kadar hiçbir şey değişmez."],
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
            ["ایمیلِ مالک در دسترس باشد", "رجیستری برای تأیید به نشانیِ ثبت‌شده در WHOIS پیام می‌فرستد."],
            ["دامنه بیش از ۶۰ روز عمر داشته باشد", "قانونِ ICANN: دامنهٔ تازه‌ثبت‌شده یا تازه‌منتقل‌شده تا ۶۰ روز قابلِ انتقال نیست."],
        ],
        "en" => [
            ["Transfer lock off", "In your current registrar panel, disable Transfer Lock (clientTransferProhibited)."],
            ["Authorization code (EPP)", "Obtain it from the same panel. This code is the ownership key — never send it over public chat or unencrypted email."],
            ["Access to the registrant email", "The registry sends the approval request to the address on the WHOIS record."],
            ["Domain older than 60 days", "ICANN rule: a newly registered or recently transferred domain cannot move for 60 days."],
        ],
        "tr" => [
            ["Transfer kilidini kaldırın", "Mevcut kayıt kuruluşunuzun panelinde transfer kilidini (clientTransferProhibited) devre dışı bırakın."],
            ["Yetkilendirme kodu (EPP)", "Kodu aynı panelden alın. Bu kod alan adının sahiplik anahtarıdır; açık sohbetlerde veya şifrelenmemiş e-postalarda asla paylaşmayın."],
            ["Kayıt sahibinin e-postasına erişim", "Alan adı sicili onay isteğini WHOIS kaydındaki adrese gönderir."],
            ["Alan adı 60 günden eski olmalı", "ICANN kuralı: yeni kaydedilen veya yakın zamanda transfer edilen alan adı 60 gün boyunca transfer edilemez."],
        ],
    ],

    // ═══════════ مراحل ═══════════

    "how" => ["fa" => "مراحل انتقال", "en" => "How it works", "tr" => "Transfer nasıl yapılır?"],

    "how_steps" => [
        "fa" => [
            ["نام دامنه را وارد کنید", "بررسی می‌کنیم که پسوندش را می‌فروشیم و دامنه واقعاً ثبت‌شده است. تا این‌جا هیچ مبلغی درگیر نمی‌شود."],
            ["فاکتور را پرداخت کنید", "هزینهٔ انتقال شاملِ یک سال تمدید است. رجیسترار در لحظهٔ ثبتِ درخواست هزینه را برمی‌دارد، پس پرداخت باید جلوتر باشد."],
            ["کدِ انتقال را وارد کنید", "در صفحهٔ همان دامنه در پنل. کد را نگه نمی‌داریم؛ در همان لحظه به رجیسترار می‌رود و از حافظه بیرون می‌رود."],
            ["تأیید و تحویل", "رجیسترارِ فعلی معمولاً تا ۵ روزِ کاری تأیید می‌کند. نتیجه — چه موفق چه ناموفق — به شما اطلاع داده می‌شود."],
        ],
        "en" => [
            ["Enter the domain", "We verify that we sell the extension and that the domain really is registered. No money is involved at this point."],
            ["Pay the invoice", "The transfer fee includes one year of renewal. The registrar charges us the moment the request is filed, so payment comes first."],
            ["Enter the authorization code", "On that domain page in your panel. We do not retain the code; it goes to the registrar in the same request and leaves memory."],
            ["Approval and handover", "The losing registrar usually approves within five business days. You are notified of the outcome either way."],
        ],
        "tr" => [
            ["Alan adını girin", "Uzantıyı sattığımızı ve alan adının gerçekten kayıtlı olduğunu doğrularız. Bu aşamada herhangi bir ödeme yapılmaz."],
            ["Faturayı ödeyin", "Transfer ücreti bir yıllık yenilemeyi içerir. Kayıt kuruluşu, başvuru iletildiği anda ücreti tahsil ettiğinden ödeme önce yapılır."],
            ["Yetkilendirme kodunu girin", "Panelinizde ilgili alan adının sayfasından kodu girin. Kodu saklamayız; aynı istekle kayıt kuruluşuna aktarılır ve bellekten çıkar."],
            ["Onay ve teslim", "Mevcut kayıt kuruluşu genellikle beş iş günü içinde onay verir. Sonuç ister olumlu ister olumsuz olsun, size bildirilir."],
        ],
    ],

    // ═══════════ صداقت ═══════════

    "honest" => ["fa" => "چیزهایی که باید بدانید", "en" => "What we will not hide", "tr" => "Bilmeniz gerekenler"],

    "honest_items" => [
        "fa" => [
            "انتقال آنی نیست. پنجرهٔ تأییدِ رجیستری تا ۵ روزِ کاری است و در اختیارِ ما نیست.",
            "اگر رجیسترارِ فعلی یا مالک، درخواست را رد کند، انتقال انجام نمی‌شود و **کلِ مبلغ به اعتبارِ حسابِ شما بازمی‌گردد**.",
            "پسوندهای ملیِ ایران (.ir و مشتقاتش) از این مسیر منتقل نمی‌شوند؛ آن‌ها مستقیماً نزدِ ایرنیک مدیریت می‌شوند.",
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
            ["در مدتِ انتقال سایتم قطع می‌شود؟", "خیر. نام‌سرورها و رکوردهای DNS شما تغییری نمی‌کنند و انتقال فقط مالکیتِ ثبت را جابه‌جا می‌کند. سایت و ایمیل در تمامِ مدت بالا می‌مانند."],
            ["اعتبارِ باقی‌ماندهٔ دامنه‌ام از بین می‌رود؟", "خیر. تاریخِ انقضای فعلی حفظ می‌شود و یک سال به آن اضافه می‌شود."],
            ["کدِ انتقال را نگه می‌دارید؟", "خیر، و این تصمیمِ آگاهانه است. آن کد کلیدِ مالکیتِ دامنه است؛ در همان درخواست به رجیسترار می‌رود و هیچ‌جا ذخیره نمی‌شود. اگر انتقال رد شد، دوباره از شما می‌پرسیم."],
            ["اگر انتقال انجام نشود چه می‌شود؟", "مبلغِ پرداختی به‌طور کامل به اعتبارِ حسابِ شما بازمی‌گردد و می‌توانید از همان اعتبار برای هر سرویسِ دیگری استفاده کنید یا درخواست را دوباره بفرستید."],
            ["چند دامنه را هم‌زمان می‌توانم منتقل کنم؟", "محدودیتی ندارد؛ هر دامنه فاکتور و کدِ انتقالِ خودش را دارد."],
        ],
        "en" => [
            ["Will my site go down during the transfer?", "No. Your nameservers and DNS records are unchanged; a transfer only moves the registration. Site and email keep running throughout."],
            ["Do I lose the time left on my domain?", "No. The current expiry date is preserved and one year is added on top."],
            ["Do you store the authorization code?", "No, and that is deliberate. The code is the ownership key; it goes to the registrar in the same request and is never persisted. If the transfer is refused we ask you for it again."],
            ["What if the transfer fails?", "The full amount returns to your account credit. You can spend it on any other service or file the request again."],
            ["How many domains can I transfer at once?", "There is no limit; each domain has its own invoice and its own authorization code."],
        ],
        "tr" => [
            ["Transfer sırasında sitem kesintiye uğrar mı?", "Hayır. Ad sunucularınız ve DNS kayıtlarınız değişmez; transfer yalnızca alan adının kayıt kuruluşunu değiştirir. Siteniz ve e-postanız işlem boyunca çalışmaya devam eder."],
            ["Alan adımın kalan süresi kaybolur mu?", "Hayır. Mevcut bitiş tarihi korunur ve üzerine bir yıl eklenir."],
            ["Yetkilendirme kodunu saklıyor musunuz?", "Hayır, bu bilinçli bir karardır. Kod sahiplik anahtarıdır; aynı istekle kayıt kuruluşuna gönderilir ve kalıcı olarak saklanmaz. Transfer reddedilirse kodu tekrar isteriz."],
            ["Transfer başarısız olursa ne olur?", "Tutarın tamamı hesap bakiyenize iade edilir. Bakiyeyi başka bir hizmette kullanabilir veya transfer başvurusunu yeniden gönderebilirsiniz."],
            ["Aynı anda kaç alan adını transfer edebilirim?", "Sınır yoktur; her alan adının ayrı faturası ve yetkilendirme kodu vardır."],
        ],
    ],

    "search_cta" => ["fa" => "ثبت دامنهٔ جدید", "en" => "Register a new domain", "tr" => "Yeni alan adı kaydet"],

    "form_label" => ["fa" => "نام دامنه", "en" => "Domain name", "tr" => "Alan adı"],
];
