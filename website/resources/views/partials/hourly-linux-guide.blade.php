@php
  // Describe the order flow without turning catalog families or driver capabilities
  // into promises for every plan. Keep the actual SSH endpoint in the service panel.
  $hvLinux = lc([
      'fa' => [
          'title' => 'سرور لینوکس ساعتی؛ از انتخاب پلن تا اتصال SSH',
          'intro' => 'برای تمرین لینوکس، آزمودن نسخهٔ تازهٔ برنامه یا اجرای یک اسکریپت کوتاه، مدت رزرو و نیاز نرم‌افزار را از ابتدا مشخص کنید. این چهار گام کمک می‌کنند پلن مناسب را انتخاب کنید، به سرور متصل شوید و پس از پایان کار هزینهٔ ادامه‌دار نداشته باشید.',
          'use_title' => 'منابع را با کاری که می‌خواهید انجام دهید تطبیق دهید',
          'use_text' => 'برای تست یک API، نصب بسته‌ها یا اجرای کانتینر، حداقل CPU و RAM موردنیاز همان نرم‌افزار را بررسی کنید؛ برای دیتابیس، لاگ و خروجی پردازش نیز فضای دیسک در نظر بگیرید. هزینه را برای تمام ساعت‌های رزرو برآورد کنید، حتی ساعت‌هایی که ترمینال بسته است. برای سرویس دائمی، نرخ ماهانهٔ همان منابع را هم مقایسه کنید.',
          'hosting_text' => 'اگر فقط یک سایت Django یا Flask با WSGI دارید، پیش از پذیرفتن مدیریت سیستم‌عامل، شرایط',
          'hosting_link' => 'هاست پایتون',
          'hosting_after' => 'را بررسی کنید؛ پردازش دائمی، worker و تنظیمات سیستمی نیاز جداگانه‌اند.',
          'os_title' => 'توزیع و نسخهٔ لینوکس را در همان پلن بررسی کنید',
          'os_text' => 'ابتدا مکان و منابع را در فروشگاه انتخاب کنید، سپس سیستم‌عامل‌های قابل انتخاب آن پلن را ببینید. اگر Ubuntu یا Debian ارائه می‌شود، نسخه‌ای را انتخاب کنید که نرم‌افزارتان پشتیبانی می‌کند و معماری آن با برنامه سازگار است. وجود نام یک توزیع در راهنما به معنی موجودبودن همهٔ نسخه‌ها در همهٔ مکان‌ها نیست.',
          'os_note' => 'کنترل‌پنل، دسکتاپ گرافیکی و مجوز نرم‌افزار را جزو پیش‌فرض سرور لینوکس فرض نکنید؛ جزئیات گزینهٔ انتخابی را پیش از سفارش بخوانید.',
          'os_link' => 'راهنمای انتخاب سرور مجازی لینوکس',
          'ssh_title' => 'فرمان اتصال را از صفحهٔ سرویس بردارید',
          'ssh_text' => 'پس از تحویل سرور لینوکس، فرمان SSH، نشانی و اطلاعات ورود همان سرویس را در پنل ببینید. از پورت و نام کاربری همان فرمان استفاده کنید؛ اطلاعات اتصال SSH ممکن است با نشانی وب‌سایت متفاوت باشد. قالب زیر فقط شکل فرمان است و PORT، USER و HOST باید با اطلاعات سرویس جایگزین شوند.',
          'ssh_auth' => 'ورود با رمز یا کلید به امکانات پلن و روش انتخاب‌شده در سفارش بستگی دارد. اگر نصب کلید عمومی پشتیبانی می‌شود و آن را انتخاب کرده‌اید، کلید خصوصی متناظر را روی دستگاه خود نگه دارید. کلید خصوصی را در فرم سفارش یا تیکت نفرستید.',
          'ssh_link' => 'آموزش اتصال SSH در ویندوز، macOS و لینوکس',
          'end_title' => 'خروجی و بکاپ را بردارید، سپس سرویس را حذف کنید',
          'end_text' => 'فایل‌ها، خروجی دیتابیس و تنظیمات لازم برای اجرای دوباره را خارج از سرور ذخیره کنید. پیش از حذف، بازشدن فایل‌ها و امکان بازیابی بکاپ را بررسی کنید؛ نسخه‌ای که فقط روی دیسک همان VPS مانده، پس از حذف قابل اتکا نیست. سپس فرایند تأیید حذف سرویس را در پنل کامل کنید.',
          'end_note' => 'بستن SSH یا خاموش‌کردن عادی VPS صورتحساب را پایان نمی‌دهد. حذف سرویس برای پایان هزینه است و دادهٔ سرور را از بین می‌برد؛ آن را فقط پس از گرفتن نسخهٔ لازم انجام دهید.',
          'order' => 'بررسی پلن‌ها و سیستم‌عامل‌های قابل سفارش ساعتی',
      ],
      'en' => [
          'title' => 'Hourly Linux VPS: choosing a plan and connecting over SSH',
          'intro' => 'For Linux practice, a release test or a short script, define the software requirements and reservation time first. These four steps help you choose a suitable plan, connect to it and end further charges after saving your work.',
          'use_title' => 'Match the resources to the job',
          'use_text' => 'For an API test, package installation or a container, check the software’s CPU and RAM requirements. Allow disk space for databases, logs and output files. Estimate all reserved hours, including time when your terminal is closed. For a service that runs continuously, compare the monthly price for the same resources.',
          'hosting_text' => 'For a Django or Flask website using WSGI, review',
          'hosting_link' => 'Python hosting',
          'hosting_after' => 'before taking on operating system administration. Persistent processes, workers and system configuration have separate requirements.',
          'os_title' => 'Check the Linux distribution and version for your plan',
          'os_text' => 'Choose the location and resources in the store, then review the operating systems available for that plan. If Ubuntu or Debian is offered, choose a version supported by your software and a compatible architecture. A distribution mentioned in a guide does not mean every version is available in every location.',
          'os_note' => 'Do not assume a control panel, graphical desktop or software licence is included with Linux. Review the details of your selected option before ordering.',
          'os_link' => 'Linux VPS selection guide',
          'ssh_title' => 'Use the connection command from your service page',
          'ssh_text' => 'Once your Linux server is delivered, find its SSH command, address and login details in the panel. Use the username and port in that command; the SSH connection details may differ from the website address. This example shows the format only: replace PORT, USER and HOST with your service details.',
          'ssh_auth' => 'Password or key login depends on the plan’s capabilities and the method selected when ordering. If public-key installation is supported and you selected it, keep the matching private key on your device. Never send the private key in an order form or support ticket.',
          'ssh_link' => 'Connect over SSH from Windows, macOS or Linux',
          'end_title' => 'Export your results and backup, then delete the service',
          'end_text' => 'Save files, a database export and the configuration needed to run the app again outside the server. Before deletion, check that the files open and the backup can be restored. A copy kept only on the same VPS disk cannot protect your data after deletion. Then complete the service deletion confirmation in the panel.',
          'end_note' => 'Closing SSH or powering off a regular VPS does not end billing. Deleting the service ends charges and removes the server’s data, so do this only after saving what you need.',
          'order' => 'Review hourly plans and available operating systems',
      ],
      'tr' => [
          'title' => 'Saatlik Linux VPS: plan seçiminden SSH bağlantısına',
          'intro' => 'Linux öğrenmek, yeni bir sürümü test etmek veya kısa bir betik çalıştırmak için önce yazılım gereksinimlerini ve ayıracağınız süreyi belirleyin. Bu dört adım uygun planı seçmenize, sunucuya bağlanmanıza ve iş bitince ücretlendirmeyi sonlandırmanıza yardımcı olur.',
          'use_title' => 'Kaynakları yapacağınız işe göre seçin',
          'use_text' => 'API testi, paket kurulumu veya konteyner çalıştırma için yazılımın CPU ve RAM gereksinimlerini kontrol edin. Veritabanı, günlükler ve çıktı dosyaları için disk alanı ayırın. Terminaliniz kapalıyken geçen süre dahil, kaynakların ayrıldığı tüm saatleri hesaba katın. Sürekli çalışan bir hizmet için aynı kaynakların aylık fiyatını da karşılaştırın.',
          'hosting_text' => 'WSGI kullanan bir Django veya Flask sitesi için işletim sistemi yönetimini üstlenmeden önce',
          'hosting_link' => 'Python hosting',
          'hosting_after' => 'koşullarını inceleyin. Sürekli işlemler, worker süreçleri ve sistem yapılandırması ayrı gereksinimlerdir.',
          'os_title' => 'Linux dağıtımını ve sürümünü seçtiğiniz planda kontrol edin',
          'os_text' => 'Mağazada konumu ve kaynakları seçtikten sonra o planda kullanılabilen işletim sistemlerini inceleyin. Ubuntu veya Debian sunuluyorsa yazılımınızın desteklediği bir sürümü ve uyumlu mimariyi seçin. Rehberde bir dağıtımın adının geçmesi, her sürümün her konumda mevcut olduğu anlamına gelmez.',
          'os_note' => 'Kontrol paneli, grafik masaüstü veya yazılım lisansının Linux sunucuya dahil olduğunu varsaymayın. Sipariş vermeden önce seçtiğiniz seçeneğin ayrıntılarını okuyun.',
          'os_link' => 'Linux VPS seçim rehberi',
          'ssh_title' => 'Hizmet sayfasındaki bağlantı komutunu kullanın',
          'ssh_text' => 'Linux sunucunuz teslim edildikten sonra SSH komutunu, adresi ve giriş bilgilerini panelde bulun. Komuttaki kullanıcı adını ve portu kullanın; SSH bağlantı bilgileri web sitesi adresinden farklı olabilir. Aşağıdaki örnek yalnızca komut biçimidir: PORT, USER ve HOST yerine hizmet bilgilerinizi yazın.',
          'ssh_auth' => 'Parola veya anahtar ile giriş, planın özelliklerine ve siparişte seçilen yönteme bağlıdır. Açık anahtar kurulumu destekleniyorsa ve bunu seçtiyseniz, eşleşen özel anahtarı kendi cihazınızda tutun. Özel anahtarı sipariş formu veya destek talebiyle göndermeyin.',
          'ssh_link' => 'Windows, macOS ve Linux üzerinden SSH bağlantısı',
          'end_title' => 'Çıktıları ve yedeği dışarı aktarın, ardından hizmeti silin',
          'end_text' => 'Dosyaları, veritabanı dışa aktarımını ve uygulamayı yeniden çalıştırmak için gereken yapılandırmayı sunucu dışında saklayın. Silmeden önce dosyaların açıldığını ve yedeğin geri yüklenebildiğini kontrol edin. Yalnızca aynı VPS diskinde kalan kopya, silme sonrasında veriyi koruyamaz. Ardından paneldeki hizmet silme onayını tamamlayın.',
          'end_note' => 'SSH oturumunu kapatmak veya normal VPS sunucuyu kapatmak ücretlendirmeyi durdurmaz. Hizmeti silmek ücretlendirmeyi sonlandırır ve sunucudaki verileri kaldırır; önce gerekli kopyaları alın.',
          'order' => 'Saatlik planları ve mevcut işletim sistemlerini inceleyin',
      ],
      'ru' => [
          'title' => 'Почасовой Linux VPS: от выбора тарифа до подключения по SSH',
          'intro' => 'Для практики в Linux, тестирования релиза или короткого скрипта сначала определите требования ПО и время резервирования. Эти четыре шага помогут выбрать подходящий тариф, подключиться к серверу и прекратить начисления после сохранения результатов.',
          'use_title' => 'Подберите ресурсы под задачу',
          'use_text' => 'Для теста API, установки пакетов или запуска контейнера проверьте требования ПО к CPU и RAM. Заложите место на диске для баз данных, логов и выходных файлов. Учитывайте все часы резервирования, включая время, когда терминал закрыт. Для постоянно работающего сервиса сравните месячную цену за те же ресурсы.',
          'hosting_text' => 'Для сайта на Django или Flask с WSGI сначала изучите',
          'hosting_link' => 'Python-хостинг',
          'hosting_after' => ', прежде чем брать на себя администрирование ОС. У постоянных процессов, воркеров и системной настройки свои требования.',
          'os_title' => 'Проверьте дистрибутив и версию Linux для выбранного тарифа',
          'os_text' => 'Выберите локацию и ресурсы в магазине, затем посмотрите, какие операционные системы доступны для этого тарифа. Если доступны Ubuntu или Debian, выберите версию, которую поддерживает ваше ПО, и совместимую архитектуру. Упоминание дистрибутива в руководстве не означает, что каждая версия есть в каждой локации.',
          'os_note' => 'Не рассчитывайте, что панель управления, графический рабочий стол или лицензия на ПО входят в Linux-сервер. Перед заказом изучите детали выбранного варианта.',
          'os_link' => 'Руководство по выбору Linux VPS',
          'ssh_title' => 'Используйте команду подключения со страницы услуги',
          'ssh_text' => 'После выдачи Linux-сервера найдите в панели команду SSH, адрес и данные для входа. Используйте имя пользователя и порт из этой команды: данные SSH-подключения могут отличаться от адреса сайта. Пример ниже показывает только формат: замените PORT, USER и HOST данными вашей услуги.',
          'ssh_auth' => 'Вход по паролю или по ключу зависит от возможностей тарифа и способа, выбранного при заказе. Если установка открытого ключа поддерживается и вы её выбрали, храните соответствующий закрытый ключ на своём устройстве. Никогда не отправляйте закрытый ключ в форме заказа или в тикете поддержки.',
          'ssh_link' => 'Подключение по SSH из Windows, macOS или Linux',
          'end_title' => 'Выгрузите результаты и резервную копию, затем удалите услугу',
          'end_text' => 'Сохраните файлы, дамп базы данных и конфигурацию, нужную для повторного запуска приложения, вне сервера. Перед удалением проверьте, что файлы открываются, а резервную копию можно восстановить. Копия, оставленная только на диске того же VPS, не защитит данные после удаления. Затем подтвердите удаление услуги в панели.',
          'end_note' => 'Закрытие SSH-сессии или выключение обычного VPS не останавливает начисления. Удаление услуги прекращает оплату и стирает данные сервера, поэтому делайте это только после сохранения нужного.',
          'order' => 'Посмотреть почасовые тарифы и доступные ОС',
      ],
      'az' => [
          'title' => 'Saatlıq Linux VPS: plan seçimindən SSH bağlantısına qədər',
          'intro' => 'Linux təcrübəsi, buraxılış testi və ya qısa skript üçün əvvəlcə proqram tələblərini və rezerv müddətini müəyyənləşdirin. Bu dörd addım uyğun planı seçməyə, serverə qoşulmağa və işi saxladıqdan sonra ödənişi dayandırmağa kömək edir.',
          'use_title' => 'Resursları işə uyğun seçin',
          'use_text' => 'API testi, paket quraşdırılması və ya konteyner üçün proqramın CPU və RAM tələblərini yoxlayın. Verilənlər bazası, loqlar və nəticə faylları üçün disk sahəsi ayırın. Terminal bağlı olduğu vaxt da daxil olmaqla bütün rezerv saatlarını hesablayın. Daim işləyən xidmət üçün eyni resursların aylıq qiymətini müqayisə edin.',
          'hosting_text' => 'WSGI istifadə edən Django və ya Flask saytı üçün əməliyyat sistemi idarəçiliyini üzərinizə götürməzdən əvvəl',
          'hosting_link' => 'Python hostinqinə',
          'hosting_after' => 'baxın. Daimi proseslər, worker-lər və sistem konfiqurasiyasının ayrıca tələbləri var.',
          'os_title' => 'Planınız üçün Linux distributivini və versiyasını yoxlayın',
          'os_text' => 'Mağazada məkanı və resursları seçin, sonra həmin plan üçün mövcud əməliyyat sistemlərinə baxın. Ubuntu və ya Debian təklif olunursa, proqramınızın dəstəklədiyi versiyanı və uyğun arxitekturanı seçin. Bələdçidə distributivin adının çəkilməsi hər versiyanın hər məkanda olması demək deyil.',
          'os_note' => 'İdarəetmə panelinin, qrafik masaüstünün və ya proqram lisenziyasının Linux serverə daxil olduğunu güman etməyin. Sifarişdən əvvəl seçdiyiniz variantın təfərrüatlarını oxuyun.',
          'os_link' => 'Linux VPS seçim bələdçisi',
          'ssh_title' => 'Xidmət səhifəsindəki qoşulma əmrindən istifadə edin',
          'ssh_text' => 'Linux serveriniz təhvil verildikdən sonra paneldə SSH əmrini, ünvanı və giriş məlumatlarını tapın. Həmin əmrdəki istifadəçi adı və portdan istifadə edin; SSH qoşulma məlumatları sayt ünvanından fərqli ola bilər. Aşağıdakı nümunə yalnız formatı göstərir: PORT, USER və HOST əvəzinə xidmət məlumatlarınızı yazın.',
          'ssh_auth' => 'Parol və ya açarla giriş planın imkanlarından və sifarişdə seçilən üsuldan asılıdır. Açıq açarın quraşdırılması dəstəklənirsə və onu seçmisinizsə, uyğun gizli açarı öz cihazınızda saxlayın. Gizli açarı heç vaxt sifariş formasında və ya dəstək müraciətində göndərməyin.',
          'ssh_link' => 'Windows, macOS və ya Linux-dan SSH ilə qoşulma',
          'end_title' => 'Nəticələri və ehtiyat nüsxəni ixrac edin, sonra xidməti silin',
          'end_text' => 'Faylları, verilənlər bazasının ixracını və tətbiqi yenidən işə salmaq üçün lazım olan konfiqurasiyanı serverdən kənarda saxlayın. Silməzdən əvvəl faylların açıldığını və ehtiyat nüsxənin bərpa oluna bildiyini yoxlayın. Yalnız eyni VPS diskində qalan nüsxə silindikdən sonra məlumatı qorumur. Sonra paneldə xidmətin silinməsini təsdiqləyin.',
          'end_note' => 'SSH sessiyasını bağlamaq və ya adi VPS-i söndürmək ödənişi dayandırmır. Xidməti silmək ödənişi bitirir və serverdəki məlumatları silir, ona görə bunu yalnız lazım olanı saxladıqdan sonra edin.',
          'order' => 'Saatlıq planlara və mövcud əməliyyat sistemlərinə baxın',
      ],
      'fr' => [
          'title' => 'VPS Linux à l’heure : du choix de l’offre à la connexion SSH',
          'intro' => 'Pour vous exercer sous Linux, tester une version ou lancer un script court, définissez d’abord les besoins du logiciel et la durée de réservation. Ces quatre étapes vous aident à choisir une offre adaptée, à vous y connecter et à arrêter la facturation une fois votre travail sauvegardé.',
          'use_title' => 'Adaptez les ressources à la tâche',
          'use_text' => 'Pour un test d’API, l’installation de paquets ou un conteneur, vérifiez les besoins du logiciel en CPU et en RAM. Prévoyez de l’espace disque pour les bases de données, les journaux et les fichiers produits. Comptez toutes les heures réservées, y compris lorsque votre terminal est fermé. Pour un service qui tourne en continu, comparez le prix mensuel des mêmes ressources.',
          'hosting_text' => 'Pour un site Django ou Flask utilisant WSGI, consultez',
          'hosting_link' => 'l’hébergement Python',
          'hosting_after' => 'avant de prendre en charge l’administration du système. Les processus permanents, les workers et la configuration système ont des exigences distinctes.',
          'os_title' => 'Vérifiez la distribution et la version Linux de votre offre',
          'os_text' => 'Choisissez l’emplacement et les ressources dans la boutique, puis consultez les systèmes d’exploitation disponibles pour cette offre. Si Ubuntu ou Debian est proposé, choisissez une version prise en charge par votre logiciel et une architecture compatible. Une distribution citée dans un guide n’est pas forcément disponible dans toutes ses versions et à tous les emplacements.',
          'os_note' => 'Ne supposez pas qu’un panneau de contrôle, un bureau graphique ou une licence logicielle est inclus avec Linux. Lisez le détail de l’option choisie avant de commander.',
          'os_link' => 'Guide de choix d’un VPS Linux',
          'ssh_title' => 'Utilisez la commande de connexion de votre page de service',
          'ssh_text' => 'Une fois votre serveur Linux livré, retrouvez sa commande SSH, son adresse et ses identifiants dans le panneau. Utilisez le nom d’utilisateur et le port indiqués dans cette commande ; les informations de connexion SSH peuvent différer de l’adresse du site. Cet exemple montre seulement le format : remplacez PORT, USER et HOST par les informations de votre service.',
          'ssh_auth' => 'La connexion par mot de passe ou par clé dépend des capacités de l’offre et de la méthode choisie à la commande. Si l’installation d’une clé publique est prise en charge et que vous l’avez choisie, conservez la clé privée correspondante sur votre appareil. N’envoyez jamais la clé privée dans un formulaire de commande ou un ticket d’assistance.',
          'ssh_link' => 'Se connecter en SSH depuis Windows, macOS ou Linux',
          'end_title' => 'Exportez vos résultats et votre sauvegarde, puis supprimez le service',
          'end_text' => 'Conservez hors du serveur les fichiers, un export de la base de données et la configuration nécessaire pour relancer l’application. Avant la suppression, vérifiez que les fichiers s’ouvrent et que la sauvegarde peut être restaurée. Une copie restée uniquement sur le disque du même VPS ne protège pas vos données après la suppression. Confirmez ensuite la suppression du service dans le panneau.',
          'end_note' => 'Fermer la session SSH ou éteindre un VPS classique n’arrête pas la facturation. Supprimer le service arrête les frais et efface les données du serveur : ne le faites qu’après avoir sauvegardé ce dont vous avez besoin.',
          'order' => 'Voir les offres à l’heure et les systèmes disponibles',
      ],
      'ar' => [
          'title' => 'خادم Linux افتراضي بالساعة: من اختيار الخطة إلى الاتصال عبر SSH',
          'intro' => 'للتدرّب على Linux أو اختبار إصدار جديد أو تشغيل سكربت قصير، حدّد أولًا متطلبات البرنامج ومدة الحجز. تساعدك هذه الخطوات الأربع على اختيار خطة مناسبة والاتصال بها وإيقاف الرسوم بعد حفظ عملك.',
          'use_title' => 'اختر الموارد بحسب المهمة',
          'use_text' => 'لاختبار API أو تثبيت الحزم أو تشغيل حاوية، تحقّق من متطلبات البرنامج من المعالج والذاكرة. خصّص مساحة قرص لقواعد البيانات والسجلات وملفات المخرجات. احسب كل ساعات الحجز، بما فيها الوقت الذي تكون فيه الطرفية مغلقة. وللخدمة التي تعمل باستمرار، قارن السعر الشهري للموارد نفسها.',
          'hosting_text' => 'لموقع Django أو Flask يعمل عبر WSGI، راجع',
          'hosting_link' => 'استضافة Python',
          'hosting_after' => 'قبل أن تتولى إدارة نظام التشغيل بنفسك. للعمليات الدائمة والعمّال وإعدادات النظام متطلبات مختلفة.',
          'os_title' => 'تحقّق من توزيعة Linux وإصدارها في خطتك',
          'os_text' => 'اختر الموقع والموارد في المتجر، ثم راجع أنظمة التشغيل المتاحة لهذه الخطة. إذا توفّر Ubuntu أو Debian، فاختر إصدارًا يدعمه برنامجك وبنية متوافقة. ذكر توزيعة في دليل لا يعني توفّر كل إصداراتها في كل المواقع.',
          'os_note' => 'لا تفترض أن لوحة التحكم أو سطح المكتب الرسومي أو ترخيص البرامج مشمول مع Linux. راجع تفاصيل الخيار الذي تختاره قبل الطلب.',
          'os_link' => 'دليل اختيار خادم Linux افتراضي',
          'ssh_title' => 'استخدم أمر الاتصال الموجود في صفحة الخدمة',
          'ssh_text' => 'بعد تسليم خادم Linux، ستجد أمر SSH والعنوان وبيانات الدخول في لوحة التحكم. استخدم اسم المستخدم والمنفذ الواردين في ذلك الأمر؛ فقد تختلف بيانات اتصال SSH عن عنوان الموقع. يوضّح المثال التالي الصيغة فقط: استبدل PORT وUSER وHOST ببيانات خدمتك.',
          'ssh_auth' => 'يعتمد الدخول بكلمة مرور أو بمفتاح على إمكانات الخطة والطريقة المختارة عند الطلب. إذا كان تثبيت المفتاح العام مدعومًا واخترته، فاحتفظ بالمفتاح الخاص المطابق على جهازك. لا ترسل المفتاح الخاص أبدًا في نموذج طلب أو تذكرة دعم.',
          'ssh_link' => 'الاتصال عبر SSH من Windows أو macOS أو Linux',
          'end_title' => 'صدّر النتائج والنسخة الاحتياطية، ثم احذف الخدمة',
          'end_text' => 'احفظ الملفات وتصدير قاعدة البيانات والإعدادات اللازمة لتشغيل التطبيق مجددًا خارج الخادم. قبل الحذف، تأكد من أن الملفات تُفتح وأن النسخة الاحتياطية قابلة للاستعادة. النسخة المحفوظة على قرص الخادم نفسه فقط لا تحمي بياناتك بعد الحذف. ثم أكمل تأكيد حذف الخدمة في لوحة التحكم.',
          'end_note' => 'إغلاق جلسة SSH أو إيقاف تشغيل خادم افتراضي عادي لا يوقف الفوترة. حذف الخدمة يُنهي الرسوم ويمسح بيانات الخادم، فلا تفعل ذلك إلا بعد حفظ ما تحتاجه.',
          'order' => 'استعرض خطط الساعة وأنظمة التشغيل المتاحة',
      ],
  ]);
@endphp

<section class="section hv-sec" id="linux-hourly-guide" aria-labelledby="hourly-linux-title">
  <div class="container">
    <div class="hv-sec-h">
      <h2 id="hourly-linux-title">{{ $hvLinux['title'] }}</h2>
      <p>{{ $hvLinux['intro'] }}</p>
    </div>
    <div class="hv-guide-grid">
      <article>
        <span class="hv-guide-n">{{ $isFa ? fa_num(1) : 1 }}</span>
        <h3>{{ $hvLinux['use_title'] }}</h3>
        <p>{{ $hvLinux['use_text'] }}</p>
        <p>{{ $hvLinux['hosting_text'] }} <a class="hv-link" href="{{ lroute('hosting', 'python') }}">{{ $hvLinux['hosting_link'] }}</a> {{ $hvLinux['hosting_after'] }}</p>
      </article>
      <article>
        <span class="hv-guide-n">{{ $isFa ? fa_num(2) : 2 }}</span>
        <h3>{{ $hvLinux['os_title'] }}</h3>
        <p>{{ $hvLinux['os_text'] }}</p>
        <p>{{ $hvLinux['os_note'] }}</p>
        <p><a class="hv-link" href="{{ lroute('catalog', ['category' => 'vps', 'slug' => 'linux']) }}">{{ $hvLinux['os_link'] }}</a></p>
      </article>
      <article>
        <span class="hv-guide-n">{{ $isFa ? fa_num(3) : 3 }}</span>
        <h3>{{ $hvLinux['ssh_title'] }}</h3>
        <p>{{ $hvLinux['ssh_text'] }}</p>
        <p dir="ltr"><code>ssh -p PORT USER@HOST</code></p>
        <p>{{ $hvLinux['ssh_auth'] }}</p>
        <p><a class="hv-link" href="{{ lroute('docs', 'connecting-to-linux-server-ssh') }}">{{ $hvLinux['ssh_link'] }}</a></p>
      </article>
      <article>
        <span class="hv-guide-n">{{ $isFa ? fa_num(4) : 4 }}</span>
        <h3>{{ $hvLinux['end_title'] }}</h3>
        <p>{{ $hvLinux['end_text'] }}</p>
        <p><strong>{{ $hvLinux['end_note'] }}</strong></p>
      </article>
    </div>
    <div class="hero-ctas">
      <a class="btn btn-glass" href="{{ $storeUrl }}" rel="nofollow">{{ $hvLinux['order'] }}</a>
    </div>
  </div>
</section>
