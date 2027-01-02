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

    "badge" => ["fa" => "انتقال دامنه", "en" => "Domain transfer", "tr" => "Alan adi transferi"],

    "title" => [
        "fa" => "دامنه‌تان را به سرورنت منتقل کنید",
        "en" => "Move your domain to ServerNet",
        "tr" => "Alan adinizi ServerNet e tasiyin",
    ],

    "lead" => [
        "fa" => "با حفظ DNS و هاست فعال، می‌توانید دامنه را با کمترین اختلال منتقل کنید. برای بیشتر پسوندهای عمومی، انتقال یک سال به اعتبار دامنه می‌افزاید.",
        "en" => "Keep DNS and hosting active to minimize disruption during a registrar transfer. Most generic extensions include an additional year of registration.",
        "tr" => "DNS ve barındırma hizmetlerinizi etkin tutarak kesinti riskini azaltın. Çoğu genel alan adı uzantısında transfer, kayıt süresine bir yıl ekler.",
    ],

    "meta_desc" => [
        "fa" => "انتقال دامنه به سرورنت بدون قطعی سایت و ایمیل، با یک سال تمدید رایگان، پنل فارسی و پشتیبانی شبانه‌روزی. راهنمای گام‌به‌گام و پیش‌نیازها.",
        "en" => "Transfer your domain to ServerNet with no downtime for your site or email, one extra year included, and 24/7 support. Step-by-step guide and requirements.",
        "tr" => "Alan adinizi kesintisiz olarak ServerNet e tasiyin: bir yil ek sure ve 7/24 destek dahil.",
    ],

    "cta" => ["fa" => "شروع انتقال", "en" => "Start the transfer", "tr" => "Transferi baslat"],
    "cta_note" => [
        "fa" => "برای شروع باید وارد حساب کاربری شوید.",
        "en" => "You need to sign in to start.",
        "tr" => "Baslamak icin giris yapmalisiniz.",
    ],

    // ═══════════ چرا ═══════════

    "why" => ["fa" => "چرا منتقل کنید", "en" => "Why move", "tr" => "Neden tasimali"],

    "why_items" => [
        "fa" => [
            ["تمدید در بیشتر پسوندها", "برای بیشتر پسوندهای عمومی، انتقال موفق شامل یک سال تمدید است؛ شرایط همان پسوند را پیش از پرداخت بررسی کنید."],
            ["تداوم سایت و ایمیل", "نام‌سرورها معمولاً تغییر نمی‌کنند؛ اگر DNS رجیسترار قبلی پس از انتقال غیرفعال شود، قطعی ممکن است."],
            ["مدیریت از یک پنل", "دامنه، هاست و سرورتان در یک حساب و یک صورت‌حساب جمع می‌شوند و سررسیدها را یک‌جا می‌بینید."],
            ["یادآوریِ تمدید", "پیش از سررسید فاکتور صادر و به شما اطلاع داده می‌شود؛ دامنه‌ای که فراموش شود از دست می‌رود."],
        ],
        "en" => [
            ["Renewal for most extensions", "For most generic extensions, a completed transfer includes a year of renewal; check the terms for your extension before payment."],
            ["Website and email continuity", "Nameservers usually remain unchanged, but losing access to the previous registrar’s DNS hosting can still cause an outage."],
            ["One panel, one invoice", "Domains, hosting and servers sit in one account with a single billing history and one place to see every due date."],
            ["Renewal reminders", "We issue the invoice and notify you before expiry. A forgotten domain is a lost domain."],
        ],
        "tr" => [
            ["Çoğu uzantıda yenileme", "Çoğu genel uzantıda başarılı transfer bir yıllık yenileme içerir; ödeme öncesinde uzantının koşullarını kontrol edin."],
            ["Site ve e-posta sürekliliği", "Ad sunucuları genellikle değişmez; ancak eski kayıt kuruluşunun DNS hizmeti kapanırsa kesinti yaşanabilir."],
            ["Tek panel, tek fatura", "Alan adi, hosting ve sunucular tek hesapta ve tek fatura gecmisinde toplanir."],
            ["Yenileme hatirlatmasi", "Bitis tarihinden once fatura kesilir ve size bildirilir."],
        ],
    ],

    // ═══════════ پیش‌نیاز ═══════════

    "need" => ["fa" => "پیش از شروع", "en" => "Before you start", "tr" => "Baslamadan once"],

    "need_p" => [
        "fa" => "این چهار مورد را نزدِ رجیسترارِ فعلی‌تان آماده کنید. اگر یکی‌شان نباشد، رجیستری درخواست را رد می‌کند و فقط وقت تلف می‌شود.",
        "en" => "Prepare these four things at your current registrar. If any is missing the registry rejects the request and the only cost is lost time.",
        "tr" => "Mevcut kayit sirketinizde bu dort seyi hazirlayin. Biri eksikse registry istegi reddeder.",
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
            ["Transfer kilidi kapali", "Mevcut panelinizde Transfer Lock secenegini kapatin."],
            ["Yetki kodu (EPP)", "Ayni panelden alin. Bu kod sahiplik anahtaridir — herkese acik kanallardan gondermeyin."],
            ["Kayit sahibi e-postasina erisim", "Registry onay istegini WHOIS kaydindaki adrese gonderir."],
            ["Alan adi 60 gunden eski", "ICANN kurali: yeni kaydedilmis alan adi 60 gun tasinamaz."],
        ],
    ],

    // ═══════════ مراحل ═══════════

    "how" => ["fa" => "مراحل انتقال", "en" => "How it works", "tr" => "Nasil calisir"],

    "how_steps" => [
        "fa" => [
            ["نام دامنه را وارد کنید", "بررسی می‌کنیم که پسوندش را می‌فروشیم و دامنه واقعاً ثبت‌شده است. تا این‌جا هیچ مبلغی درگیر نمی‌شود."],
            ["فاکتور را پرداخت کنید", "شرایط تمدید به پسوند بستگی دارد. رجیسترار در لحظهٔ ثبتِ درخواست هزینه را برمی‌دارد، پس پرداخت باید جلوتر باشد."],
            ["کدِ انتقال را وارد کنید", "در صفحهٔ همان دامنه در پنل. کد را نگه نمی‌داریم؛ در همان لحظه به رجیسترار می‌رود و از حافظه بیرون می‌رود."],
            ["تأیید و تحویل", "رجیسترارِ فعلی معمولاً تا ۵ روزِ کاری تأیید می‌کند. نتیجه — چه موفق چه ناموفق — به شما اطلاع داده می‌شود."],
        ],
        "en" => [
            ["Enter the domain", "We verify that we sell the extension and that the domain really is registered. No money is involved at this point."],
            ["Pay the invoice", "Renewal terms depend on the extension. The registrar charges us when the request is filed, so payment comes first."],
            ["Enter the authorization code", "On that domain page in your panel. We do not retain the code; it goes to the registrar in the same request and leaves memory."],
            ["Approval and handover", "The losing registrar usually approves within five business days. You are notified of the outcome either way."],
        ],
        "tr" => [
            ["Alan adini girin", "Uzantiyi sattigimizi ve alan adinin gercekten kayitli oldugunu dogrularız. Bu asamada odeme yoktur."],
            ["Faturayi odeyin", "Yenileme koşulları uzantıya bağlıdır. Kayıt kuruluşu istek gönderildiğinde ücreti alır."],
            ["Yetki kodunu girin", "Panelde ilgili alan adi sayfasindan. Kodu saklamayiz."],
            ["Onay ve teslim", "Mevcut kayit sirketi genellikle bes is gunu icinde onaylar."],
        ],
    ],

    // ═══════════ صداقت ═══════════

    "honest" => ["fa" => "چیزهایی که باید بدانید", "en" => "What we will not hide", "tr" => "Gizlemedigimiz seyler"],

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
            "Transfer aninda degildir. Registry onay penceresi bes is gunune kadardir ve bizim kontrolumuzde degildir.",
            "Reddedilirse transfer gerceklesmez ve **tutarin tamami hesap kredinize iade edilir**.",
            "Iran ulusal uzantilari bu kanaldan tasinmaz.",
            "Bazi uzantilar transferde bir yil eklemez; bu registry politikasidir.",
        ],
    ],

    // ═══════════ پرسش‌ها ═══════════

    "faq" => ["fa" => "پرسش‌های پرتکرار", "en" => "Frequently asked", "tr" => "Sik sorulanlar"],

    "faqs" => [
        "fa" => [
            ["در مدتِ انتقال سایتم قطع می‌شود؟", "انتقال ثبت دامنه به‌تنهایی معمولاً نام‌سرورها را تغییر نمی‌دهد. اگر سرویس DNS و هاست فعال بمانند، سایت و ایمیل می‌توانند بدون اختلال ادامه دهند؛ برای DNS وابسته به رجیسترار قبلی، پیش از انتقال برنامه داشته باشید."],
            ["اعتبارِ باقی‌ماندهٔ دامنه‌ام از بین می‌رود؟", "معمولاً زمان باقی‌مانده حفظ می‌شود و برای بیشتر پسوندهای عمومی یک سال اضافه می‌شود؛ استثناهای رجیستری و شرایط انقضا را بررسی کنید."],
            ["کدِ انتقال را نگه می‌دارید؟", "خیر، و این تصمیمِ آگاهانه است. آن کد کلیدِ مالکیتِ دامنه است؛ در همان درخواست به رجیسترار می‌رود و هیچ‌جا ذخیره نمی‌شود. اگر انتقال رد شد، دوباره از شما می‌پرسیم."],
            ["اگر انتقال انجام نشود چه می‌شود؟", "مبلغِ پرداختی به‌طور کامل به اعتبارِ حسابِ شما بازمی‌گردد و می‌توانید از همان اعتبار برای هر سرویسِ دیگری استفاده کنید یا درخواست را دوباره بفرستید."],
            ["چند دامنه را هم‌زمان می‌توانم منتقل کنم؟", "محدودیتی ندارد؛ هر دامنه فاکتور و کدِ انتقالِ خودش را دارد."],
        ],
        "en" => [
            ["Will my site go down during the transfer?", "A registrar transfer normally leaves nameservers unchanged. Your site and email can stay online if DNS and hosting remain active; plan ahead if DNS is supplied by the losing registrar."],
            ["Do I lose the time left on my domain?", "The remaining term is normally preserved and most generic extensions add a year; check registry exceptions and expiry conditions."],
            ["Do you store the authorization code?", "No, and that is deliberate. The code is the ownership key; it goes to the registrar in the same request and is never persisted. If the transfer is refused we ask you for it again."],
            ["What if the transfer fails?", "The full amount returns to your account credit. You can spend it on any other service or file the request again."],
            ["How many domains can I transfer at once?", "There is no limit; each domain has its own invoice and its own authorization code."],
        ],
        "tr" => [
            ["Transfer sirasinda sitem kapanir mi?", "Transfer normalde ad sunucularını değiştirmez. DNS ve barındırma etkin kalırsa site ve e-posta çalışmaya devam edebilir; eski kayıt kuruluşuna bağlı DNS için önceden hazırlık yapın."],
            ["Kalan surem kaybolur mu?", "Kalan süre genellikle korunur ve çoğu genel uzantıda bir yıl eklenir; kayıt otoritesinin istisnalarını ve sona erme koşullarını kontrol edin."],
            ["Yetki kodunu sakliyor musunuz?", "Hayir, bu bilincli bir karardir. Kod sahiplik anahtaridir ve hicbir yerde saklanmaz."],
            ["Transfer basarisiz olursa?", "Tutarin tamami hesap kredinize doner."],
            ["Ayni anda kac alan adi tasiyabilirim?", "Sinir yoktur; her alan adinin kendi faturasi ve kodu vardir."],
        ],
    ],

    "search_cta" => ["fa" => "ثبت دامنهٔ جدید", "en" => "Register a new domain", "tr" => "Yeni alan adi kaydet"],

    "form_label" => ["fa" => "نام دامنه", "en" => "Domain name", "tr" => "Alan adi"],

    // Practical DNS continuity guidance, shared by all seven locales.
    "continuity" => [
        "fa" => ["چک‌لیست تداوم DNS پیش و پس از انتقال", "اگر DNS دامنه نزد رجیسترار قبلی میزبانی می‌شود، ابتدا از ادامه کار آن پس از انتقال مطمئن شوید. قبل از شروع، نام‌سرورها و رکوردهای وب و ایمیل را از پنل DNS ثبت یا خروجی بگیرید؛ ابزار عمومی DNS فقط رکوردهای قابل مشاهده را نشان می‌دهد.", "مثال: در example.com، رکوردهای A/AAAA سایت، CNAME، رکوردهای MX و TXT مربوط به SPF، DKIM و DMARC و در صورت فعال بودن DNSSEC، وضعیت DS را بررسی کنید. بعد از انتقال، پاسخ DNS، باز شدن HTTPS و ارسال و دریافت ایمیل را دوباره کنترل کنید. اگر فقط هاست را عوض می‌کنید، معمولاً نیازی به انتقال ثبت دامنه نیست.", "بررسی رکوردهای DNS", "قواعد انتقال ICANN"],
        "en" => ["DNS continuity checklist before and after transfer", "If the losing registrar hosts your DNS, first confirm that the DNS service will remain available after the move. Record or export nameservers and website/mail records from your DNS panel before submitting the transfer; public lookups only reveal visible records.", "For example, on example.com check the website A/AAAA and CNAME records, MX and TXT records for SPF, DKIM and DMARC, and the DS status if DNSSEC is enabled. After the transfer, verify DNS resolution, HTTPS and sending/receiving mail. A hosting-only move usually does not require changing registrar.", "Check DNS records", "ICANN transfer policy"],
        "tr" => ["Transfer öncesi ve sonrası DNS sürekliliği kontrol listesi", "DNS hizmetinizi mevcut kayıt kuruluşu sağlıyorsa, transfer sonrasında da erişilebilir kalacağını önceden doğrulayın. Transferi başlatmadan ad sunucularını, web ve e-posta kayıtlarını DNS panelinden kaydedin veya dışa aktarın; herkese açık sorgular yalnızca görülebilen kayıtları gösterir.", "Örneğin example.com için web sitesinin A/AAAA ve CNAME kayıtlarını, MX ile SPF, DKIM ve DMARC için TXT kayıtlarını, DNSSEC etkinse DS durumunu kontrol edin. Transferden sonra DNS çözümlemesini, HTTPS erişimini ve e-posta alıp göndermeyi tekrar sınayın. Yalnızca hosting değişikliği için genellikle kayıt kuruluşunu değiştirmeniz gerekmez.", "DNS kayıtlarını kontrol edin", "ICANN transfer kuralları"],
        "ru" => ["Проверка работы DNS до и после переноса", "Если DNS обслуживает прежний регистратор, заранее уточните, останется ли эта услуга доступной после переноса. Сохраните или экспортируйте из панели DNS серверы имён и записи сайта и почты; публичная проверка показывает только доступные записи.", "Например, для example.com проверьте A/AAAA и CNAME сайта, MX и TXT для SPF, DKIM и DMARC, а при включённом DNSSEC — состояние DS. После переноса повторно проверьте разрешение DNS, HTTPS, отправку и получение почты. При смене только хостинга обычно не нужно менять регистратора.", "Проверить записи DNS", "Правила переноса ICANN"],
        "az" => ["Köçürmədən əvvəl və sonra DNS yoxlama siyahısı", "DNS xidmətini əvvəlki qeydiyyatçı təmin edirsə, köçürmədən sonra da işləyəcəyini qabaqcadan dəqiqləşdirin. Sorğu göndərməzdən əvvəl ad serverlərini, sayt və poçt qeydlərini DNS panelindən saxlayın və ya ixrac edin; açıq DNS sorğusu yalnız görünən qeydləri göstərir.", "Məsələn, example.com üçün saytın A/AAAA və CNAME qeydlərini, MX və SPF, DKIM, DMARC üçün TXT qeydlərini, DNSSEC aktivdirsə DS vəziyyətini yoxlayın. Köçürmədən sonra DNS cavabını, HTTPS girişini, poçtun göndərilib qəbul edilməsini yenidən sınaqdan keçirin. Yalnız hostinq dəyişirsə, adətən qeydiyyatçını dəyişmək lazım deyil.", "DNS qeydlərini yoxlayın", "ICANN köçürmə qaydaları"],
        "fr" => ["Vérifier la continuité DNS avant et après le transfert", "Si votre bureau d’enregistrement actuel héberge vos DNS, vérifiez au préalable que ce service restera actif après le transfert. Conservez ou exportez depuis votre espace DNS les serveurs de noms et les enregistrements du site et de la messagerie : une recherche publique ne révèle que les enregistrements visibles.", "Par exemple, pour example.com, contrôlez les enregistrements A/AAAA et CNAME du site, MX et TXT pour SPF, DKIM et DMARC, ainsi que l’état DS si DNSSEC est activé. Après le transfert, vérifiez de nouveau la résolution DNS, HTTPS, l’envoi et la réception des e-mails. Un simple changement d’hébergeur ne nécessite généralement pas de changer de bureau d’enregistrement.", "Vérifier les enregistrements DNS", "Règles de transfert ICANN"],
        "ar" => ["قائمة التحقق من استمرارية DNS قبل النقل وبعده", "إذا كان المسجّل الحالي يستضيف خدمة DNS، فتحقّق مسبقًا من استمرارها بعد نقل النطاق. احفظ خوادم الأسماء وسجلات الموقع والبريد أو صدّرها من لوحة DNS قبل تقديم الطلب؛ لا يعرض الاستعلام العام إلا السجلات الظاهرة.", "على سبيل المثال، تحقّق لنطاق example.com من سجلات A/AAAA وCNAME للموقع، وسجلات MX وTXT الخاصة بـ SPF وDKIM وDMARC، وحالة DS إذا كان DNSSEC مفعّلًا. بعد النقل، أعد اختبار استجابة DNS والوصول عبر HTTPS وإرسال البريد واستقباله. لا يتطلب تغيير الاستضافة وحدها عادةً تغيير المسجّل.", "فحص سجلات DNS", "سياسة النقل لدى ICANN"],
    ],
];
