<?php

return [
    'slug' => 'uploading-your-website',
    'english_content_sha256' => '2ea6f345a0483b5cd4c77bba655720060e880b0fb0ec50bd1960a98698f8283c',
    'translations' => [
        'fr' => [
            'title' => 'Transférer les fichiers de votre site',
            'excerpt' => 'Trois méthodes pour publier vos fichiers, avec les vérifications à faire après le transfert.',
            'content' => <<<'HTML'
<p>Une fois l’hébergement activé, transférez les fichiers de votre site. Le choix de la méthode dépend de la taille des fichiers et de la fréquence des mises à jour.</p>
<h2>Où placer les fichiers ?</h2>
<p>Placez les fichiers dans <code>public_html</code>, la racine publique du site. Le fichier <code>public_html/index.php</code> est accessible à l’adresse <code>example.com/index.php</code>.</p>
<p>Copiez le contenu du dossier du projet directement dans <code>public_html</code>. Si vous copiez le dossier entier, le site s’ouvrira à l’adresse <code>example.com/myproject/</code>.</p>
<h2>1. Utiliser le gestionnaire de fichiers</h2>
<p>Cette méthode convient aux petits sites.</p>
<ol><li>Connectez-vous au panneau d’hébergement et ouvrez le gestionnaire de fichiers.</li><li>Accédez à <code>public_html</code>.</li><li>Compressez les fichiers du site en une archive ZIP et transférez-la.</li><li>Faites un clic droit sur l’archive et choisissez Extraire.</li><li>Supprimez l’archive une fois l’extraction terminée.</li></ol>
<p>Un seul transfert d’archive suivi d’une extraction sur le serveur est plus rapide que le transfert de centaines de fichiers séparés.</p>
<h2>2. Utiliser FTP</h2>
<p>Un client comme FileZilla facilite les transferts volumineux et réguliers.</p>
<ul><li><strong>Hôte</strong> — votre domaine ou l’adresse IP du serveur.</li><li><strong>Identifiants</strong> — ceux du panneau, si le service le permet, ou ceux d’un compte FTP dédié.</li><li><strong>Port</strong> — 21 pour FTP.</li></ul>
<h2>3. Privilégier SFTP</h2>
<p>Si votre hébergement comprend SSH, sélectionnez SFTP dans le client et utilisez le port 22, sauf indication différente dans votre panneau. SFTP chiffre la connexion. Avec FTP simple, les identifiants circulent en clair, ce qui est particulièrement risqué sur un réseau public.</p>
<h2>Vérifier après le transfert</h2>
<ul><li>Les droits habituels sont 755 pour les dossiers et 644 pour les fichiers. Évitez les droits 777.</li><li>Affichez les fichiers cachés dans votre client et vérifiez que <code>.htaccess</code> a bien été transféré.</li><li>Si le site utilise une base de données, actualisez les paramètres de connexion pour le nouvel hébergement.</li></ul>
<h2>Le site ne s’affiche pas</h2>
<p>Vérifiez que <code>index.php</code> ou <code>index.html</code> est directement dans <code>public_html</code>. Consultez ensuite le journal des erreurs depuis le panneau d’hébergement.</p>
HTML,
        ],
        'ru' => [
            'title' => 'Загрузка файлов сайта на хостинг',
            'excerpt' => 'Как перенести сайт через файловый менеджер, FTP или SFTP и проверить результат.',
            'content' => <<<'HTML'
<p>После активации хостинга загрузите файлы сайта. Выберите способ с учётом объёма файлов и частоты обновлений.</p>
<h2>В какую папку загружать файлы</h2>
<p>Размещайте файлы в <code>public_html</code>. Это корневая папка сайта. Файл <code>public_html/index.php</code> будет доступен по адресу <code>example.com/index.php</code>.</p>
<p>Скопируйте прямо в <code>public_html</code> содержимое папки проекта. Если скопировать папку целиком, сайт откроется по адресу <code>example.com/myproject/</code>.</p>
<h2>1. Файловый менеджер панели</h2>
<p>Этот способ удобен для небольших сайтов.</p>
<ol><li>Войдите в панель хостинга и откройте файловый менеджер.</li><li>Перейдите в <code>public_html</code>.</li><li>Упакуйте файлы сайта в один ZIP-архив и загрузите его.</li><li>Щёлкните архив правой кнопкой мыши и выберите распаковку.</li><li>После распаковки удалите архив.</li></ol>
<p>Загрузить один архив и распаковать его на сервере быстрее, чем загружать сотни файлов по одному.</p>
<h2>2. Подключение по FTP</h2>
<p>Для частых или больших загрузок подойдёт клиент вроде FileZilla.</p>
<ul><li><strong>Хост</strong> — домен или IP-адрес сервера.</li><li><strong>Логин и пароль</strong> — данные панели, если хостинг это поддерживает, или отдельной учётной записи FTP.</li><li><strong>Порт</strong> — 21 для FTP.</li></ul>
<h2>3. Подключение по SFTP</h2>
<p>Если в тариф включён SSH, выберите в клиенте протокол SFTP и порт 22, если в панели не указан другой. SFTP шифрует соединение. Обычный FTP передаёт логин и пароль открытым текстом, что опасно в публичных сетях.</p>
<h2>Что проверить после загрузки</h2>
<ul><li>Обычные права — 755 для папок и 644 для файлов. Избегайте прав 777.</li><li>Включите показ скрытых файлов и убедитесь, что <code>.htaccess</code> перенесён.</li><li>Если сайту нужна база данных, обновите параметры подключения для нового хостинга.</li></ul>
<h2>Если сайт не открывается</h2>
<p>Проверьте, что <code>index.php</code> или <code>index.html</code> находится непосредственно в <code>public_html</code>. Затем откройте журнал ошибок в панели хостинга.</p>
HTML,
        ],
        'az' => [
            'title' => 'Sayt fayllarının hostinqə yüklənməsi',
            'excerpt' => 'Fayl meneceri, FTP və SFTP ilə faylları köçürün və yükləmənin nəticəsini yoxlayın.',
            'content' => <<<'HTML'
<p>Hostinq aktivləşdirildikdən sonra sayt fayllarını köçürün. Üsulu faylların həcminə və yeniləmələrin tezliyinə görə seçin.</p>
<h2>Fayllar hansı qovluğa yüklənir?</h2>
<p>Faylları saytın açıq kök qovluğu olan <code>public_html</code> qovluğuna yükləyin. Məsələn, <code>public_html/index.php</code> faylı <code>example.com/index.php</code> ünvanında açılır.</p>
<p>Layihə qovluğunun içindəki faylları birbaşa <code>public_html</code> qovluğuna köçürün. Layihə qovluğunu bütöv yükləsəniz, sayt <code>example.com/myproject/</code> ünvanında açılacaq.</p>
<h2>1. Fayl menecerindən istifadə</h2>
<p>Bu üsul kiçik saytlar üçün əlverişlidir.</p>
<ol><li>Hostinq panelinə daxil olun və fayl menecerini açın.</li><li><code>public_html</code> qovluğuna keçin.</li><li>Sayt fayllarını bir ZIP arxivinə yığın və yükləyin.</li><li>Arxivə sağ düymə ilə basıb faylları çıxarmaq əmrini seçin.</li><li>Çıxarma bitdikdən sonra ZIP arxivini silin.</li></ol>
<p>Bir arxivi yükləyib serverdə açmaq yüzlərlə faylı ayrı-ayrılıqda ötürməkdən daha sürətlidir.</p>
<h2>2. FTP ilə qoşulma</h2>
<p>Tez-tez və ya böyük həcmdə fayl yükləmək üçün FileZilla kimi müştəri proqramından istifadə edə bilərsiniz.</p>
<ul><li><strong>Host</strong> — domeniniz və ya serverin IP ünvanı.</li><li><strong>İstifadəçi adı və şifrə</strong> — xidmət dəstəkləyirsə, panelin giriş məlumatları və ya ayrıca FTP hesabı.</li><li><strong>Port</strong> — FTP üçün 21.</li></ul>
<h2>3. SFTP ilə qoşulma</h2>
<p>Xidmətə SSH daxildirsə, proqramda SFTP protokolunu və paneldə başqa port göstərilməyibsə, 22-ci portu seçin. SFTP bağlantını şifrələyir. Adi FTP giriş məlumatlarını açıq şəkildə ötürür və ictimai şəbəkələrdə bu, təhlükə yaradır.</p>
<h2>Yükləmədən sonra yoxlama</h2>
<ul><li>Adətən qovluqlar üçün 755, fayllar üçün isə 644 icazəsi istifadə olunur. 777 icazəsini seçməyin.</li><li>Gizli faylların görünməsini aktivləşdirin və <code>.htaccess</code> faylının köçürüldüyünü yoxlayın.</li><li>Sayt verilənlər bazasından istifadə edirsə, qoşulma parametrlərini yeni hostinqə uyğunlaşdırın.</li></ul>
<h2>Sayt açılmırsa</h2>
<p><code>index.php</code> və ya <code>index.html</code> faylının birbaşa <code>public_html</code> qovluğunda olduğunu yoxlayın. Sonra hostinq panelində xəta jurnalına baxın.</p>
HTML,
        ],
        'ar' => [
            'title' => 'رفع ملفات موقعك إلى الاستضافة',
            'excerpt' => 'تعرّف على رفع الملفات بمدير الملفات أو FTP أو SFTP، وكيفية التحقق منها بعد النقل.',
            'content' => <<<'HTML'
<p>بعد تفعيل الاستضافة، انقل ملفات موقعك إليها. اختر طريقة النقل حسب حجم الملفات ومدى تكرار تحديثها.</p>
<h2>أين ترفع الملفات؟</h2>
<p>ضع الملفات في <code dir="ltr">public_html</code>، وهو المجلد العام للموقع. يمكن فتح الملف <code dir="ltr">public_html/index.php</code> من العنوان <code dir="ltr">example.com/index.php</code>.</p>
<p>انقل محتويات مجلد المشروع مباشرة إلى <code dir="ltr">public_html</code>. إذا رفعت مجلد المشروع بأكمله، فسيظهر الموقع في <code dir="ltr">example.com/myproject/</code>.</p>
<h2>١. مدير الملفات في لوحة الاستضافة</h2>
<p>تناسب هذه الطريقة المواقع الصغيرة.</p>
<ol><li>سجّل الدخول إلى لوحة الاستضافة وافتح مدير الملفات.</li><li>افتح مجلد <code dir="ltr">public_html</code>.</li><li>اضغط ملفات الموقع في أرشيف ZIP واحد وارفعه.</li><li>انقر بزر الفأرة الأيمن على الأرشيف واختر استخراج الملفات.</li><li>احذف الأرشيف بعد اكتمال الاستخراج.</li></ol>
<p>رفع أرشيف واحد وفكّه على الخادم أسرع من رفع مئات الملفات كلٌّ على حدة.</p>
<h2>٢. الاتصال عبر FTP</h2>
<p>استخدم برنامجاً مثل FileZilla عند نقل عدد كبير من الملفات أو تحديثها باستمرار.</p>
<ul><li><strong>المضيف</strong> — اسم النطاق أو عنوان IP للخادم.</li><li><strong>بيانات الدخول</strong> — بيانات لوحة الاستضافة إذا كانت الخدمة تدعمها، أو بيانات حساب FTP مخصص.</li><li><strong>المنفذ</strong> — 21 لبروتوكول FTP.</li></ul>
<h2>٣. الاتصال عبر SFTP</h2>
<p>إذا كانت الخدمة تتضمن SSH، اختر SFTP والمنفذ 22 ما لم تحدد اللوحة منفذاً آخر. يشفّر SFTP الاتصال. يرسل FTP العادي بيانات الدخول من دون تشفير، وهو خطر على الشبكات العامة.</p>
<h2>التحقق بعد الرفع</h2>
<ul><li>الأذونات المعتادة هي 755 للمجلدات و644 للملفات. تجنّب اختيار 777.</li><li>فعّل عرض الملفات المخفية وتحقق من نقل ملف <code dir="ltr">.htaccess</code>.</li><li>إذا كان الموقع يستخدم قاعدة بيانات، حدّث إعدادات الاتصال لتتوافق مع الاستضافة الجديدة.</li></ul>
<h2>ماذا تفعل إذا تعذّر فتح الموقع؟</h2>
<p>تحقق من وجود <code dir="ltr">index.php</code> أو <code dir="ltr">index.html</code> مباشرةً في <code dir="ltr">public_html</code>، ثم راجع سجل الأخطاء في لوحة الاستضافة.</p>
HTML,
        ],
    ],
];
