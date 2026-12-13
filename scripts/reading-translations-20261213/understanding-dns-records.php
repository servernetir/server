<?php

return [
    'slug' => 'understanding-dns-records',
    'english_content_sha256' => 'e33d5cd2c7660a159b357ce49b11573ee6ded072e4de6e92af11ddabe3f0f15a',
    'translations' => [
        'fr' => [
            'title' => 'Les enregistrements DNS et leur rôle',
            'excerpt' => 'Comprendre A, AAAA, CNAME, MX, TXT et NS, puis choisir le bon TTL.',
            'content' => <<<'HTML'
<p>Le DNS relie les noms de domaine aux adresses des serveurs. Voici les enregistrements utiles pour gérer un site et sa messagerie.</p>
<h2>Enregistrement A</h2>
<p>Il associe un nom à une adresse IPv4. Un sous-domaine peut posséder son propre enregistrement A.</p>
<pre><code>example.com.    A    192.0.2.10</code></pre>
<pre><code>blog.example.com.    A    192.0.2.10</code></pre>
<h2>Enregistrement AAAA</h2>
<p>Il associe un nom à une adresse IPv6. Créez cet enregistrement lorsque votre serveur est joignable en IPv6.</p>
<h2>Enregistrement CNAME</h2>
<p>Il associe un nom à un autre nom. Si l’adresse IP change, mettez à jour l’enregistrement de la cible. Un CNAME ne peut pas coexister avec d’autres enregistrements au même nom, notamment à la racine du domaine.</p>
<pre><code>www.example.com.    CNAME    example.com.</code></pre>
<h2>Enregistrement MX</h2>
<p>Il désigne les serveurs qui reçoivent les e-mails du domaine. Le serveur doté du nombre le plus bas est essayé en premier. Si le premier est inaccessible, le suivant peut prendre le relais.</p>
<pre><code>example.com.    MX    10 mail.example.com.
example.com.    MX    20 backup.example.com.</code></pre>
<h2>Enregistrement TXT</h2>
<p>Il contient du texte, par exemple pour valider la propriété du domaine ou authentifier le courrier. SPF précise les expéditeurs autorisés. DKIM publie une clé de vérification des signatures. DMARC indique comment traiter les messages qui échouent aux contrôles d’authentification.</p>
<h2>Enregistrement NS</h2>
<p>Il identifie les serveurs de noms faisant autorité. Pour modifier la délégation d’un domaine, indiquez les nouveaux serveurs de noms auprès du bureau d’enregistrement.</p>
<h2>À quoi sert le TTL ?</h2>
<p>Le TTL indique la durée de mise en cache d’une réponse DNS, en secondes. Avec 86 400 secondes, le cache peut durer une journée. Avec 300 secondes, il peut durer cinq minutes. Pour une migration, réduisez le TTL assez tôt pour que l’ancien cache expire avant le changement, puis remontez-le une fois la migration stabilisée.</p>
<h2>Pourquoi les mises à jour prennent du temps</h2>
<p>Certains résolveurs conservent l’ancienne réponse jusqu’à expiration de son TTL. Le délai dépend donc des réglages précédents. Consultez les enregistrements actuels avec l’outil de diagnostic DNS de ServerNet.</p>
HTML,
        ],
        'ru' => [
            'title' => 'Записи DNS и их назначение',
            'excerpt' => 'Как работают A, AAAA, CNAME, MX, TXT и NS и что означает TTL.',
            'content' => <<<'HTML'
<p>DNS связывает доменные имена с адресами серверов. Разберём записи, которые нужны для сайта и почты.</p>
<h2>Запись A</h2>
<p>Связывает имя с IPv4-адресом. Для поддомена можно создать отдельную запись A.</p>
<pre><code>example.com.    A    192.0.2.10</code></pre>
<pre><code>blog.example.com.    A    192.0.2.10</code></pre>
<h2>Запись AAAA</h2>
<p>Связывает имя с IPv6-адресом. Добавьте запись, если сервер доступен по IPv6.</p>
<h2>Запись CNAME</h2>
<p>Связывает одно имя с другим. Если IP-адрес изменится, обновите запись целевого имени. CNAME не может сосуществовать с другими записями для того же имени, в том числе в корне домена.</p>
<pre><code>www.example.com.    CNAME    example.com.</code></pre>
<h2>Запись MX</h2>
<p>Указывает серверы, которые принимают почту для домена. Сервер с меньшим числом проверяется первым. Если он недоступен, почту может принять следующий.</p>
<pre><code>example.com.    MX    10 mail.example.com.
example.com.    MX    20 backup.example.com.</code></pre>
<h2>Запись TXT</h2>
<p>Хранит текст, например для подтверждения владения доменом и проверки почты. SPF перечисляет разрешённых отправителей. DKIM публикует ключ проверки подписи. DMARC задаёт политику обработки писем, не прошедших проверку.</p>
<h2>Запись NS</h2>
<p>Указывает авторитетные серверы имён. Если меняете делегирование домена, укажите новые серверы имён у регистратора.</p>
<h2>Что такое TTL</h2>
<p>TTL определяет, сколько секунд DNS-резолвер может хранить ответ в кеше. 86 400 секунд — одни сутки, 300 секунд — пять минут. Перед миграцией уменьшите TTL заранее, чтобы старый кеш успел истечь. Когда миграция завершится, верните прежнее значение.</p>
<h2>Почему изменения видны с задержкой</h2>
<p>Резолверы могут хранить прежний ответ до истечения его TTL. Поэтому время обновления зависит от предыдущих настроек. Посмотреть текущие записи можно через инструмент проверки DNS ServerNet.</p>
HTML,
        ],
        'az' => [
            'title' => 'DNS qeydləri və onların təyinatı',
            'excerpt' => 'A, AAAA, CNAME, MX, TXT və NS qeydlərinin işini və TTL-in mənasını öyrənin.',
            'content' => <<<'HTML'
<p>DNS domen adlarını server ünvanları ilə əlaqələndirir. Saytı və e-poçtu idarə etmək üçün əsas qeydlər bunlardır.</p>
<h2>A qeydi</h2>
<p>Adı IPv4 ünvanı ilə əlaqələndirir. Alt domen üçün ayrıca A qeydi yaratmaq mümkündür.</p>
<pre><code>example.com.    A    192.0.2.10</code></pre>
<pre><code>blog.example.com.    A    192.0.2.10</code></pre>
<h2>AAAA qeydi</h2>
<p>Adı IPv6 ünvanı ilə əlaqələndirir. Serverə IPv6 ilə qoşulmaq mümkündürsə, bu qeydi əlavə edin.</p>
<h2>CNAME qeydi</h2>
<p>Bir adı başqa ada bağlayır. IP ünvanı dəyişəndə hədəf adının qeydini yeniləyin. Eyni adda, o cümlədən domenin kökündə, CNAME və başqa DNS qeydləri birlikdə istifadə edilmir.</p>
<pre><code>www.example.com.    CNAME    example.com.</code></pre>
<h2>MX qeydi</h2>
<p>Domenə gələn e-poçtu qəbul edən serverləri göstərir. Ən kiçik rəqəmli server əvvəl yoxlanılır. O əlçatan deyilsə, növbəti server məktubu qəbul edə bilər.</p>
<pre><code>example.com.    MX    10 mail.example.com.
example.com.    MX    20 backup.example.com.</code></pre>
<h2>TXT qeydi</h2>
<p>Domen sahibliyini və ya göndərəni yoxlamaq üçün mətn saxlayır. SPF hansı serverlərin məktub göndərə biləcəyini müəyyən edir. DKIM imzanı yoxlamaq üçün açıq açarı yayımlayır. DMARC yoxlamadan keçməyən məktubların necə emal olunacağını bildirir.</p>
<h2>NS qeydi</h2>
<p>Domenin səlahiyyətli ad serverlərini göstərir. Domenin həvalə edildiyi ad serverlərini dəyişirsinizsə, qeydiyyatçıda yeni serverləri göstərin.</p>
<h2>TTL nədir?</h2>
<p>TTL DNS cavabının keşdə neçə saniyə saxlanacağını göstərir. 86 400 saniyə bir gün, 300 saniyə beş dəqiqədir. Köçürmədən əvvəl TTL-i aşağı salın və əvvəlki keş müddətinin bitməsini gözləyin. Köçürmə tamamlandıqdan sonra TTL-i əvvəlki dəyərə qaytarın.</p>
<h2>Dəyişikliklər niyə gec görünür?</h2>
<p>DNS sorğularını həll edən serverlər köhnə cavabı TTL bitənə qədər saxlaya bilər. Gözləmə müddəti əvvəlki parametrlərdən asılıdır. Cari qeydlərə ServerNet-in DNS yoxlama alətində baxa bilərsiniz.</p>
HTML,
        ],
        'ar' => [
            'title' => 'سجلات DNS ووظيفة كل سجل',
            'excerpt' => 'تعرّف على سجلات A وAAAA وCNAME وMX وTXT وNS وكيف يؤثر TTL في تحديثها.',
            'content' => <<<'HTML'
<p>يربط نظام DNS أسماء النطاقات بعناوين الخوادم. إليك أهم السجلات لإدارة المواقع والبريد الإلكتروني.</p>
<h2>سجل A</h2>
<p>يربط الاسم بعنوان IPv4. يمكن إنشاء سجل A مستقل لنطاق فرعي.</p>
<pre><code>example.com.    A    192.0.2.10</code></pre>
<pre><code>blog.example.com.    A    192.0.2.10</code></pre>
<h2>سجل AAAA</h2>
<p>يربط الاسم بعنوان IPv6. أضفه إذا كان الخادم متاحاً عبر IPv6.</p>
<h2>سجل CNAME</h2>
<p>يربط اسماً باسم آخر. عند تغيير عنوان IP، حدّث سجل الاسم الهدف. لا يمكن أن يجتمع CNAME مع سجلات أخرى للاسم نفسه، بما في ذلك جذر النطاق.</p>
<pre><code>www.example.com.    CNAME    example.com.</code></pre>
<h2>سجل MX</h2>
<p>يحدد الخوادم التي تستقبل البريد الوارد للنطاق. تتم محاولة الاتصال بالخادم ذي الرقم الأصغر أولاً. إذا تعذّر الوصول إليه، يمكن أن يستقبل الخادم التالي الرسالة.</p>
<pre><code>example.com.    MX    10 mail.example.com.
example.com.    MX    20 backup.example.com.</code></pre>
<h2>سجل TXT</h2>
<p>يخزن نصاً مثل بيانات إثبات ملكية النطاق والتحقق من البريد. يحدد SPF المرسلين المسموح لهم. ينشر DKIM المفتاح العام للتحقق من التوقيع. يحدد DMARC سياسة التعامل مع الرسائل التي تفشل في التحقق.</p>
<h2>سجل NS</h2>
<p>يحدد خوادم الأسماء المرجعية للنطاق. عند تغيير تفويض النطاق، حدّث خوادم الأسماء لدى مسجّل النطاق.</p>
<h2>ما مدة TTL؟</h2>
<p>تحدد TTL عدد الثواني التي يمكن خلالها حفظ استجابة DNS مؤقتاً. ٨٦٬٤٠٠ ثانية تعادل يوماً و٣٠٠ ثانية تعادل خمس دقائق. قبل نقل الخدمة، خفّض القيمة مبكراً حتى ينتهي التخزين المؤقت السابق. أعد القيمة القديمة بعد استقرار النقل.</p>
<h2>لماذا يتأخر ظهور التغييرات؟</h2>
<p>قد تحتفظ خوادم تحليل DNS بالإجابة السابقة إلى أن تنتهي مدة TTL المحددة لها. لذلك تتوقف مدة الانتظار على الإعدادات السابقة. يمكنك عرض السجلات الحالية باستخدام أداة فحص DNS من ServerNet.</p>
HTML,
        ],
    ],
];
