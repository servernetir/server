@php
  $workloadLabels = lc([
    'fa' => ["انتخاب بر اساس نوع برنامه", "همهٔ گزینه‌ها", "وب‌اپ معمولی", "پردازش دائمی", "مدل هوش مصنوعی"],
    'en' => ["Choose by workload", "All options", "Web app", "Persistent worker", "AI models"],
    'tr' => ["Uygulamaya göre seçin", "Tüm seçenekler", "Web uygulaması", "Sürekli çalışan süreç", "Yapay zekâ modelleri"],
    'ru' => ["Выбор по типу задачи", "Все варианты", "Веб-приложение", "Фоновый процесс", "Модели ИИ"],
    'az' => ["Tətbiqə görə seçim", "Bütün seçimlər", "Veb tətbiqi", "Daimi proses", "Süni intellekt modelləri"],
    'ar' => ["اختر حسب نوع التطبيق", "كل الخيارات", "تطبيق ويب", "عملية مستمرة", "نماذج الذكاء الاصطناعي"],
    'fr' => ["Choisir selon l’usage", "Toutes les options", "Application web", "Processus permanent", "Modèles d’IA"],
]);
  $pythonFit = lc([
    'fa' => [
      'title' => 'هاست پایتون یا سرور مجازی؟ بر اساس نیاز اجرا انتخاب کنید',
      'intro' => 'پیش از انتخاب پلن، نوع برنامه و فرایندهای موردنیازش را بررسی کنید. تفاوت اصلی فقط مقدار RAM نیست؛ روش اجرای برنامه و میزان کنترل شما هم مهم است.',
      'hosting' => 'برای وب‌اپ معمولی پایتون',
      'hosting_d' => 'Django و Flask مبتنی بر WSGI روی هاست پایتون اجرا می‌شوند. FastAPI و دیگر برنامه‌های ASGI به پل نیاز دارند. برای نصب بسته‌ها از SSH، pip و محیط مجازی استفاده کنید؛ دیتابیس ارائه‌شده MySQL/MariaDB است.',
      'hosting_link' => 'پلن‌های هاست پایتون را ببینید',
      'vps' => 'برای کنترل بیشتر روی اجرای برنامه',
      'vps_d' => 'اگر WebSocket، پاسخ SSE، کارگر دائمی مانند Celery یا دیتابیس دیگری لازم دارید، به‌جای هاست اشتراکی سرور مجازی انتخاب کنید و پشتهٔ نرم‌افزاری را خودتان تنظیم کنید.',
      'vps_link' => 'سرور مجازی ساعتی را مقایسه کنید',
      'gpu' => 'برای پردازش مدل‌های هوش مصنوعی',
      'gpu_d' => 'اگر بار اصلی پروژه آموزش یا اجرای مدل روی کارت گرافیک است، حافظهٔ GPU و برنامه‌های آمادهٔ سرویس گرافیکی را جدا از هاست وب بررسی کنید.',
      'gpu_link' => 'گزینه‌های اجارهٔ سرور GPU را ببینید',
      'domain' => 'برای انتشار برنامه روی دامنهٔ خودتان، بررسی کنید نام دلخواهتان با کدام پسوندها آزاد است.',
      'domain_link' => 'بررسی آزاد بودن دامنه',
    ],
    'en' => [
      'title' => 'Python hosting or a VPS? Choose by runtime needs',
      'intro' => 'Check your application and its background processes before choosing a plan. Memory is only part of the decision; the runtime and level of control matter too.',
      'hosting' => 'For a conventional Python web app',
      'hosting_d' => 'Django and Flask WSGI apps run on Python hosting. FastAPI and other ASGI apps need a bridge. Use SSH, pip and virtual environments for packages; the offered database is MySQL/MariaDB.',
      'hosting_link' => 'Compare Python hosting plans',
      'vps' => 'For more control over the runtime',
      'vps_d' => 'If you need WebSockets, SSE responses, persistent workers such as Celery or a different database, choose a VPS instead of shared hosting and configure your own software stack.',
      'vps_link' => 'Compare hourly VPS options',
      'gpu' => 'For AI model workloads',
      'gpu_d' => 'If training or running a model on a graphics card is the main job, assess GPU memory and ready-to-use apps separately from web hosting.',
      'gpu_link' => 'Explore GPU server rental',
      'domain' => 'To publish your app on a custom domain, check which extensions are available for the name you want.',
      'domain_link' => 'Check domain availability',
    ],
    'tr' => [
      'title' => 'Python hosting mi VPS mi? Çalışma biçimine göre seçin',
      'intro' => 'Paket seçmeden önce uygulamanızın ve arka plan işlemlerinin ihtiyaçlarını kontrol edin. Karar yalnızca RAM miktarına değil, çalışma ortamına ve istediğiniz kontrole de bağlıdır.',
      'hosting' => 'Standart Python web uygulamaları için',
      'hosting_d' => 'Django ve Flask gibi WSGI uygulamaları Python hostingde çalışır. FastAPI ve diğer ASGI uygulamaları köprü gerektirir. Paketler için SSH, pip ve sanal ortam kullanın; sunulan veritabanı MySQL/MariaDB’dir.',
      'hosting_link' => 'Python hosting paketlerini karşılaştırın',
      'vps' => 'Çalışma ortamı üzerinde daha fazla kontrol için',
      'vps_d' => 'WebSocket, SSE yanıtları, Celery gibi sürekli çalışan worker’lar veya farklı bir veritabanı gerekiyorsa paylaşımlı hosting yerine VPS seçip yazılım ortamınızı kendiniz yapılandırın.',
      'vps_link' => 'Saatlik VPS seçeneklerini karşılaştırın',
      'gpu' => 'Yapay zekâ modelleri için',
      'gpu_d' => 'Asıl işiniz modeli ekran kartında eğitmek veya çalıştırmaksa GPU belleğini ve hazır uygulamaları web hostingden ayrı değerlendirin.',
      'gpu_link' => 'GPU sunucu kiralama seçenekleri',
      'domain' => 'Uygulamanızı kendi alan adınızda yayımlamak için seçtiğiniz adın hangi uzantılarla alınabildiğini kontrol edin.',
      'domain_link' => 'Alan adı uygunluğunu kontrol et',
    ],
    'ru' => [
        'title' => 'Хостинг Python или VPS? Выбирайте по способу запуска',
        'intro' => 'Перед выбором тарифа проверьте, что нужно приложению и его фоновым процессам. Важна не только память, но и среда запуска и степень контроля.',
        'hosting' => 'Для обычного веб-приложения на Python',
        'hosting_d' => 'WSGI-приложения Django и Flask работают на хостинге Python. Для FastAPI и других ASGI-приложений нужен адаптер. Используйте SSH, pip и виртуальные окружения для пакетов. Доступная база данных — MySQL/MariaDB.',
        'hosting_link' => 'Сравнить тарифы хостинга Python',
        'vps' => 'Для большего контроля над средой запуска',
        'vps_d' => 'Если вам нужны WebSocket, ответы SSE, постоянно работающие процессы вроде Celery или другая база данных, выберите VPS вместо общего хостинга и настройте собственный стек.',
        'vps_link' => 'Сравнить почасовые варианты VPS',
        'gpu' => 'Для работы с моделями ИИ',
        'gpu_d' => 'Если основная задача — обучение или запуск модели на видеокарте, оцените объём памяти GPU и наличие готовых приложений отдельно от веб-хостинга.',
        'gpu_link' => 'Посмотреть варианты аренды GPU-сервера',
        'domain' => 'Чтобы разместить приложение на своём домене, проверьте, в каких доменных зонах свободно выбранное имя.',
        'domain_link' => 'Проверить доступность домена',
    ],
    'az' => [
        'title' => 'Python hostinqi, yoxsa VPS? İş mühitinə görə seçin',
        'intro' => 'Planı seçməzdən əvvəl tətbiqin və onun fon proseslərinin tələblərini yoxlayın. Qərar yalnız yaddaşdan asılı deyil; iş mühiti və istədiyiniz nəzarət səviyyəsi də vacibdir.',
        'hosting' => 'Adi Python veb tətbiqi üçün',
        'hosting_d' => 'WSGI əsaslı Django və Flask tətbiqləri Python hostinqində işləyir. FastAPI və digər ASGI tətbiqləri üçün körpü lazımdır. Paketlər üçün SSH, pip və virtual mühitlərdən istifadə edin. Təqdim olunan verilənlər bazası MySQL/MariaDB-dir.',
        'hosting_link' => 'Python hostinq planlarını müqayisə edin',
        'vps' => 'İş mühiti üzərində daha çox nəzarət üçün',
        'vps_d' => 'WebSocket, SSE cavabları, Celery kimi daimi işləyən proseslər və ya başqa verilənlər bazası lazımdırsa, paylaşılan hostinq əvəzinə VPS seçin və proqram mühitini özünüz qurun.',
        'vps_link' => 'Saatlıq VPS seçimlərini müqayisə edin',
        'gpu' => 'Süni intellekt modellərinin iş yükləri üçün',
        'gpu_d' => 'Əsas iş modeli qrafik kartında öyrətmək və ya işə salmaqdırsa, GPU yaddaşını və hazır tətbiqləri veb hostinqdən ayrıca qiymətləndirin.',
        'gpu_link' => 'GPU server icarəsi seçimlərinə baxın',
        'domain' => 'Tətbiqinizi öz domeninizdə yayımlamaq üçün seçdiyiniz adın hansı domen uzantıları ilə boş olduğunu yoxlayın.',
        'domain_link' => 'Domenin boş olub-olmadığını yoxla',
    ],
    'fr' => [
        'title' => 'Hébergement Python ou VPS ? Choisissez selon vos besoins d’exécution',
        'intro' => 'Avant de choisir une offre, vérifiez les besoins de votre application et de ses processus d’arrière-plan. La mémoire n’est qu’un critère parmi d’autres : l’environnement d’exécution et le niveau de contrôle comptent aussi.',
        'hosting' => 'Pour une application web Python classique',
        'hosting_d' => 'Les applications WSGI Django et Flask fonctionnent sur l’hébergement Python. FastAPI et les autres applications ASGI nécessitent une passerelle. Utilisez SSH, pip et des environnements virtuels pour les paquets ; la base proposée est MySQL/MariaDB.',
        'hosting_link' => 'Comparer les offres d’hébergement Python',
        'vps' => 'Pour mieux maîtriser l’environnement d’exécution',
        'vps_d' => 'Si vous avez besoin de WebSockets, de réponses SSE, de processus persistants comme Celery ou d’une autre base de données, préférez un VPS à l’hébergement mutualisé et configurez votre propre environnement logiciel.',
        'vps_link' => 'Comparer les VPS à l’heure',
        'gpu' => 'Pour les modèles d’IA',
        'gpu_d' => 'Si l’essentiel consiste à entraîner ou à exécuter un modèle sur carte graphique, évaluez la mémoire GPU et les applications prêtes à l’emploi indépendamment de l’hébergement web.',
        'gpu_link' => 'Voir les options de location de serveurs GPU',
        'domain' => 'Pour publier votre application sur votre propre domaine, vérifiez les extensions disponibles pour le nom choisi.',
        'domain_link' => 'Vérifier la disponibilité du domaine',
    ],
    'ar' => [
        'title' => 'استضافة Python أم VPS؟ اختر بحسب احتياجات التشغيل',
        'intro' => 'راجع احتياجات تطبيقك وعملياته في الخلفية قبل اختيار الخطة. فالذاكرة ليست العامل الوحيد؛ تهمّ أيضًا بيئة التشغيل ودرجة التحكّم فيها.',
        'hosting' => 'لتطبيق ويب تقليدي بلغة Python',
        'hosting_d' => 'تعمل تطبيقات Django وFlask المبنية على WSGI على استضافة Python. يحتاج FastAPI وتطبيقات ASGI الأخرى إلى وسيط. استخدم SSH وpip والبيئات الافتراضية لإدارة الحزم؛ وقاعدة البيانات المتاحة هي MySQL/MariaDB.',
        'hosting_link' => 'قارن خطط استضافة Python',
        'vps' => 'لتحكّم أكبر في بيئة التشغيل',
        'vps_d' => 'إذا احتجت إلى WebSocket أو استجابات SSE أو عمليات مستمرة مثل Celery أو قاعدة بيانات مختلفة، فاختر VPS بدل الاستضافة المشتركة واضبط البرمجيات التي تناسبك.',
        'vps_link' => 'قارن خيارات VPS بالساعة',
        'gpu' => 'لأعباء تشغيل نماذج الذكاء الاصطناعي',
        'gpu_d' => 'إذا كانت مهمّتك الأساسية تدريب نموذج أو تشغيله على بطاقة رسومية، فقيّم ذاكرة GPU والتطبيقات الجاهزة بمعزل عن استضافة الويب.',
        'gpu_link' => 'استعرض خيارات استئجار خادم GPU',
        'domain' => 'لنشر تطبيقك على نطاقك الخاص، تحقّق من الامتدادات المتاحة للاسم الذي اخترته.',
        'domain_link' => 'تحقّق من توفّر النطاق',
    ],
  ]);
  $pythonFitLocale = app()->getLocale();
  $pythonFitEnglish = [
    'ru' => 'на английском',
    'az' => 'ingilis dilində',
    'fr' => 'en anglais',
    'ar' => 'بالإنجليزية',
  ][$pythonFitLocale] ?? null;
  $pythonFitLink = static function (string $routeName, ?string $sharedPage = null) use ($pythonFitLocale, $pythonFitEnglish): array {
    if ($pythonFitEnglish === null) {
      return ['url' => lroute($routeName), 'handoff' => null];
    }

    if ($sharedPage !== null && \App\Support\InternationalMarket::isSharedPageLocale($pythonFitLocale, $sharedPage)) {
      return ['url' => \App\Support\InternationalMarket::url($pythonFitLocale, $sharedPage), 'handoff' => null];
    }

    return ['url' => route('en.'.$routeName), 'handoff' => $pythonFitEnglish];
  };
  $pythonFitVps = $pythonFitLink('vps.hourly', 'hourly');
  $pythonFitGpu = $pythonFitLink('gpu', 'gpu');
  $pythonFitDomain = $pythonFitLink('domain.search', 'domains');
@endphp
<section class="section python-fit" id="python-fit" aria-labelledby="python-fit-title" style="padding-top:30px">
  <div class="container">
    <div class="section-head"><h2 id="python-fit-title">{{ $pythonFit['title'] }}</h2><p>{{ $pythonFit['intro'] }}</p></div>
    <div class="py-choices" hidden role="group" aria-label="{{ $workloadLabels[0] }}">
      @foreach(['','WSGI','Celery / WebSocket','CUDA'] as $choice => $example)
        <button type="button" data-py-option="{{ $choice }}" aria-pressed="{{ $choice===0?'true':'false' }}">{{ $workloadLabels[$choice+1] }} @if($example)<bdi dir="ltr">{{ $example }}</bdi>@endif</button>
      @endforeach
    </div>
    <div class="why-grid" aria-live="polite">
      <article class="witem"><div class="wicon"><svg class="icon"><use href="#i-code"/></svg></div><div><h3>{{ $pythonFit['hosting'] }}</h3><p>{{ $pythonFit['hosting_d'] }}</p><a href="#pricing">{{ $pythonFit['hosting_link'] }}</a></div></article>
      <article class="witem"><div class="wicon"><svg class="icon"><use href="#i-cloud"/></svg></div><div><h3>{{ $pythonFit['vps'] }}</h3><p>{{ $pythonFit['vps_d'] }}</p><a href="{{ $pythonFitVps['url'] }}" @if($pythonFitVps['handoff']) data-handoff-lang="en" @endif>{{ $pythonFit['vps_link'] }}@if($pythonFitVps['handoff']) <span>({{ $pythonFitVps['handoff'] }})</span>@endif</a></div></article>
      <article class="witem"><div class="wicon"><svg class="icon"><use href="#i-cpu"/></svg></div><div><h3>{{ $pythonFit['gpu'] }}</h3><p>{{ $pythonFit['gpu_d'] }}</p><a href="{{ $pythonFitGpu['url'] }}" @if($pythonFitGpu['handoff']) data-handoff-lang="en" @endif>{{ $pythonFit['gpu_link'] }}@if($pythonFitGpu['handoff']) <span>({{ $pythonFitGpu['handoff'] }})</span>@endif</a></div></article>
    </div>
    <p style="margin-top:20px">{{ $pythonFit['domain'] }} <a href="{{ $pythonFitDomain['url'] }}" class="python-domain-link" @if($pythonFitDomain['handoff']) data-handoff-lang="en" @endif>{{ $pythonFit['domain_link'] }}@if($pythonFitDomain['handoff']) <span>({{ $pythonFitDomain['handoff'] }})</span>@endif</a></p>
  </div>
</section>
<script>
(()=>{
 const section=document.getElementById('python-fit');
 const bar=section.querySelector('.py-choices');
 const buttons=[...bar.querySelectorAll('button')];
 const cards=[...section.querySelectorAll('.why-grid > article')];
 if(cards.length!==3||buttons.length!==4)return;
 for(const btn of buttons)btn.onclick=()=>{
  const selected=Number(btn.dataset.pyOption);
  for(const b of buttons)b.setAttribute('aria-pressed',String(btn===b));
  cards.forEach((card,i)=>card.hidden=selected!==0&&selected!==i+1);
  section.classList.toggle('py-chosen',selected!==0);
 };
 bar.hidden=false;
})();
</script>
<style>
#python-fit{scroll-margin-top:112px}
#python-fit .py-choices:not([hidden]){display:flex;flex-wrap:wrap;justify-content:center;gap:8px;margin-bottom:20px}
#python-fit .py-choices button{font:inherit;font-size:14px;min-height:46px;border-radius:14px;padding:8px 16px;border:1px solid var(--line);cursor:pointer;color:inherit;background:var(--surface);max-width:100%;overflow-wrap:anywhere}
#python-fit .py-choices bdi{display:block;font-size:12px}
#python-fit .py-choices [aria-pressed=true]{color:#fff;background:#1457b5;border-color:#1457b5}
#python-fit .py-choices button:focus-visible{outline:3px solid currentColor;outline-offset:4px}
#python-fit .why-grid article[hidden]{display:none}
#python-fit.py-chosen .why-grid{grid-template-columns:minmax(0,1fr);max-width:760px;margin-inline:auto}
#python-fit.py-chosen .witem{border-inline-start:4px solid #21b7a3}
@media(max-width:560px){#python-fit .py-choices:not([hidden]){display:grid;grid-template-columns:repeat(2,minmax(0,1fr))}#python-fit .py-choices button{padding:8px}}

.python-fit .witem h3{font-size:15.5px;font-weight:600;margin:0 0 7px}
.python-fit .witem a{display:inline-block;margin-top:12px;color:var(--green,#34d399);font-weight:600;text-decoration:underline;text-underline-offset:3px}
.python-fit .python-domain-link{display:block;box-sizing:border-box;width:fit-content;max-width:100%;min-height:44px;margin-block-start:6px;padding-block:10px;line-height:1.6;overflow-wrap:anywhere;color:inherit;font-weight:600;text-decoration:underline;text-underline-offset:3px}
.python-fit .witem a:focus-visible,.python-fit .python-domain-link:focus-visible{outline:2px solid currentColor;outline-offset:3px}
</style>
@include('partials.search-growth-guide', ['searchTopic' => 'python'])
