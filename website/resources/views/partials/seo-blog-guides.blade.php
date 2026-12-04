@php
    // index() contains published, translated metadata and is already cached.
    // Never link a missing post or a Persian fallback on EN/TR.
    $guidePosts = collect(app(\App\Services\BlogRepository::class)->index())->keyBy('slug');
    $guideGroups = [
        [
            'title' => ['fa' => 'سرعت و اندازه‌گیری', 'en' => 'Performance and measurement', 'tr' => 'Performans ve ölçüm'],
            'slugs' => ['diagnosing-slow-website', 'browser-caching-headers', 'image-optimization-webp-avif', 'measuring-real-user-performance'],
        ],
        [
            'title' => ['fa' => 'راه‌اندازی و نگهداری سرور', 'en' => 'Server setup and operations', 'tr' => 'Sunucu kurulumu ve işletimi'],
            'slugs' => ['configuring-dns-for-new-site', 'connection-timed-out-diagnosis', 'docker-basics-for-web-developers', 'firewall-rules-basics', 'autoscaling-concepts', 'two-factor-authentication-guide'],
        ],
    ];
@endphp
@if($guidePosts->isNotEmpty())
<section class="seo-blog-guides" aria-labelledby="seo-guides-title">
  <h2 id="seo-guides-title">{{ lc([
      'fa' => 'راهنماهای کاربردی برای سایت و سرور شما',
      'en' => 'Practical guides for your website and server',
      'tr' => 'Web siteniz ve sunucunuz için pratik rehberler',
      'ru' => 'Практические руководства для вашего сайта и сервера',
      'az' => 'Saytınız və serveriniz üçün praktik təlimatlar',
      'fr' => 'Guides pratiques pour votre site et votre serveur',
      'ar' => 'أدلّة عملية لموقعك وخادمك',
  ]) }}</h2>
  <p>{{ lc([
      'fa' => 'اگر برای راه‌اندازی سرور، رفع خطا یا افزایش سرعت سایت به بلاگ آمده‌اید، از راهنمای مرتبط شروع کنید. این مسیرها به مطالب موجود وصل‌اند و جای فهرست تازه‌ترین نوشته‌ها را نمی‌گیرند.',
      'en' => 'Start with the guide that matches your task: configure a server, troubleshoot an error, or improve website performance. These reading paths complement the latest articles above.',
      'tr' => 'Görevinize uygun rehberle başlayın: sunucu kurmak, bir hatayı gidermek veya web sitesi performansını artırmak. Bu okuma yolları, yukarıdaki en yeni yazıları tamamlar.',
      'ru' => 'Начните с нужного руководства: настройте сервер, устраните ошибку или ускорьте сайт. Эти подборки дополняют последние публикации выше.',
      'az' => 'Məqsədinizə uyğun təlimatdan başlayın: server qurun, xətanı aradan qaldırın və ya saytın sürətini artırın. Bu oxu bələdçiləri yuxarıdakı yeni məqalələri tamamlayır.',
      'fr' => 'Choisissez le guide adapté à votre tâche : configurer un serveur, résoudre une erreur ou améliorer les performances de votre site. Ces parcours complètent les derniers articles ci-dessus.',
      'ar' => 'ابدأ بالدليل المناسب لمهمّتك: إعداد خادم، أو حلّ مشكلة، أو تحسين أداء الموقع. وتكمّل مسارات القراءة هذه أحدث المقالات أعلاه.',
  ]) }}</p>
  <div class="seo-guide-groups">
  @foreach($guideGroups as $group)
    @php $availableGuides = collect($group['slugs'])->filter(fn($slug) => isset($guidePosts[$slug]) && empty($guidePosts[$slug]['untranslated'])); @endphp
    @if($availableGuides->isNotEmpty())
    <div>
      <h3>{{ lc($group['title']) }}</h3>
      <ul>
      @foreach($availableGuides as $slug)
        <li><a href="{{ lroute('blog', $slug) }}">{{ $guidePosts[$slug]['title'] }}</a></li>
      @endforeach
      </ul>
    </div>
    @endif
  @endforeach
  </div>
</section>
@endif
