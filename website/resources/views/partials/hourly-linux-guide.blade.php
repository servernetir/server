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
          'intro' => 'Для практики работы с Linux, проверки новой версии приложения или запуска короткого скрипта сначала определите требования к ПО и срок резервирования ресурсов. Эти четыре шага помогут выбрать подходящий тариф, подключиться к серверу и прекратить начисления после сохранения результатов.',
          'use_title' => 'Подберите ресурсы под задачу',
          'use_text' => 'Для проверки API, установки пакетов или запуска контейнера уточните требования ПО к процессору и оперативной памяти. Учтите место на диске для баз данных, журналов и выходных файлов. Оцените стоимость всех часов резервирования, даже когда терминал закрыт. Для постоянно работающего сервиса сравните также месячную стоимость тех же ресурсов.',
          'hosting_text' => 'Если у вас сайт на Django или Flask с WSGI, сначала изучите условия услуги',
          'hosting_link' => 'хостинг для Python',
          'hosting_after' => 'и только потом решайте, нужно ли администрировать ОС самостоятельно. Для постоянно работающих процессов, фоновых обработчиков и системных настроек действуют отдельные требования.',
          'os_title' => 'Проверьте дистрибутив и версию Linux в выбранном тарифе',
          'os_text' => 'В магазине выберите локацию и ресурсы, затем проверьте, какие операционные системы доступны для этого тарифа. Если предлагаются Ubuntu или Debian, выберите версию, которую поддерживает ваше ПО, и совместимую архитектуру. Упоминание дистрибутива в руководстве не означает, что все его версии доступны в каждой локации.',
          'os_note' => 'Не считайте панель управления, графическую среду или лицензию на ПО частью Linux VPS по умолчанию. Перед заказом проверьте условия выбранного варианта.',
          'os_link' => 'Руководство по выбору Linux VPS',
          'ssh_title' => 'Возьмите команду подключения со страницы услуги',
          'ssh_text' => 'После предоставления Linux-сервера откройте в личном кабинете страницу услуги: там указаны команда SSH, адрес и данные для входа. Используйте имя пользователя и порт из команды. Данные подключения по SSH могут отличаться от адреса сайта. Это только пример формата: замените PORT, USER и HOST данными своей услуги.',
          'ssh_auth' => 'Вход с паролем или ключом зависит от возможностей тарифа и способа, выбранного при заказе. Если тариф поддерживает установку открытого ключа и вы выбрали эту опцию, храните соответствующий закрытый ключ на своём устройстве. Никогда не отправляйте закрытый ключ в форме заказа или в обращении в поддержку.',
          'ssh_link' => 'Как подключиться по SSH из Windows, macOS или Linux',
          'end_title' => 'Сохраните результаты и резервную копию, затем удалите услугу',
          'end_text' => 'Сохраните файлы, экспорт базы данных и настройки для повторного запуска приложения за пределами сервера. Перед удалением убедитесь, что файлы открываются, а резервную копию можно восстановить. Копия, хранящаяся только на диске того же VPS, не поможет восстановить данные после удаления. Затем подтвердите удаление услуги в личном кабинете.',
          'end_note' => 'Закрытие SSH-сеанса или обычное выключение VPS не останавливает начисления. При удалении услуги начисления прекращаются, но данные сервера удаляются. Сначала сохраните всё необходимое.',
          'order' => 'Посмотреть почасовые тарифы и доступные операционные системы',
      ],
      'az' => [
          'title' => 'Saatlıq Linux VPS: plan seçimindən SSH bağlantısına qədər',
          'intro' => 'Linux-da məşq etmək, tətbiqin yeni versiyasını sınaqdan keçirmək və ya qısa skript işlətmək üçün əvvəlcə proqram tələblərini və rezervasiya müddətini müəyyənləşdirin. Bu dörd addım uyğun planı seçməyə, serverə qoşulmağa və nəticələri saxladıqdan sonra ödənişin hesablanmasını dayandırmağa kömək edir.',
          'use_title' => 'Resursları işinizə uyğun seçin',
          'use_text' => 'API-ni sınamaq, paket quraşdırmaq və ya konteyner işlətmək üçün proqramın CPU və RAM tələblərini yoxlayın. Məlumat bazası, jurnallar və nəticə faylları üçün diskdə yer ayırın. Terminalın bağlı olduğu vaxt da daxil olmaqla bütün rezervasiya saatlarının xərcini hesablayın. Xidmət fasiləsiz işləyəcəksə, eyni resursların aylıq qiymətini də müqayisə edin.',
          'hosting_text' => 'Django və ya Flask saytınız WSGI-dən istifadə edirsə, əməliyyat sisteminin idarəçiliyini üzərinizə götürməzdən əvvəl',
          'hosting_link' => 'Python hostinqinin',
          'hosting_after' => 'şərtlərinə baxın. Daimi proseslər, fon prosesləri və sistem konfiqurasiyası üçün ayrıca tələblər var.',
          'os_title' => 'Seçdiyiniz planda Linux distributivini və versiyasını yoxlayın',
          'os_text' => 'Mağazada məkanı və resursları seçin, sonra həmin plan üçün mövcud olan əməliyyat sistemlərinə baxın. Ubuntu və ya Debian təklif edilirsə, proqramınızın dəstəklədiyi versiyanı və uyğun arxitekturanı seçin. Distributivin təlimatda göstərilməsi onun bütün versiyalarının hər məkanda mövcud olduğu demək deyil.',
          'os_note' => 'İdarəetmə panelinin, qrafik iş masasının və ya proqram lisenziyasının Linux serverinə standart olaraq daxil olduğunu düşünməyin. Sifarişdən əvvəl seçdiyiniz variantın təfərrüatlarını yoxlayın.',
          'os_link' => 'Linux VPS seçimi üzrə təlimat',
          'ssh_title' => 'Qoşulma əmrini xidmət səhifəsindən götürün',
          'ssh_text' => 'Linux serveri təhvil verildikdən sonra paneldə həmin xidmətin SSH əmrini, ünvanını və giriş məlumatlarını tapın. Əmrdə göstərilən istifadəçi adı və portdan istifadə edin. SSH bağlantı məlumatları saytın ünvanından fərqlənə bilər. Bu nümunə yalnız əmrin formatını göstərir: PORT, USER və HOST əvəzinə xidmətinizin məlumatlarını yazın.',
          'ssh_auth' => 'Parolla və ya açarla giriş planın imkanlarından və sifarişdə seçdiyiniz üsuldan asılıdır. Açıq açarın quraşdırılması dəstəklənirsə və bu seçimi etmisinizsə, uyğun məxfi açarı öz cihazınızda saxlayın. Məxfi açarı sifariş forması və ya dəstək müraciəti vasitəsilə heç vaxt göndərməyin.',
          'ssh_link' => 'Windows, macOS və ya Linux-dan SSH ilə qoşulma',
          'end_title' => 'Nəticələri və ehtiyat nüsxəni saxlayın, sonra xidməti silin',
          'end_text' => 'Faylları, məlumat bazasının ixracını və tətbiqi yenidən işə salmaq üçün lazım olan konfiqurasiyanı serverdən kənarda saxlayın. Silməzdən əvvəl faylların açıldığını və ehtiyat nüsxənin bərpa olunduğunu yoxlayın. Yalnız həmin VPS-in diskində qalan nüsxə silinmədən sonra məlumatınızı qoruya bilməz. Sonra paneldə xidmətin silinməsini təsdiqləyin.',
          'end_note' => 'SSH sessiyasını bağlamaq və ya VPS-i adi qaydada söndürmək ödənişin hesablanmasını dayandırmır. Xidmətin silinməsi ödənişin hesablanmasını dayandırır və server məlumatlarını silir. Əvvəlcə lazım olan məlumatları saxlayın.',
          'order' => 'Saatlıq planlara və mövcud əməliyyat sistemlərinə baxın',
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
