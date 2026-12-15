@php
  $catalogLocale = request()->segment(1);
  $catalogId = (string) config('services.gtm.id');
  $preferences = [
    'fr' => ['Mesure d’audience', 'Autoriser Google Analytics à mesurer les visites et les clics sur les offres dans cet onglet ? Vous pouvez modifier votre choix ici.', 'Autoriser', 'Refuser', 'Confidentialité'],
    'ru' => ['Настройки аналитики', 'Разрешить Google Analytics учитывать просмотры и клики по тарифам в этой вкладке? Вы можете изменить выбор здесь.', 'Разрешить', 'Отклонить', 'Конфиденциальность'],
    'az' => ['Analitika ayarları', 'Google Analytics bu vərəqdə səhifə baxışlarını və tariflərə klikləri qeydə alsın? Seçiminizi burada dəyişə bilərsiniz.', 'İcazə ver', 'İmtina et', 'Məxfilik'],
    'ar' => ['إعدادات التحليلات', 'هل تسمح لخدمة Google Analytics بقياس الزيارات والنقرات على العروض في علامة التبويب هذه؟ يمكنك تعديل اختيارك هنا.', 'أسمح', 'أرفض', 'الخصوصية'],
  ];
@endphp
@if(isset($preferences[$catalogLocale]) && config('services.gtm.enabled') && preg_match('/^GTM-[A-Z0-9]+$/', $catalogId) && ! \Illuminate\Support\Facades\View::hasSection('private_report'))
  @php($pref = $preferences[$catalogLocale])
  <details data-catalog-consent="{{ $catalogId }}" hidden open class="container" style="padding-block:14px;font-size:14px">
    <summary style="cursor:pointer">{{ $pref[0] }}</summary>
    <p>{{ $pref[1] }} <a href="{{ lroute('privacy') }}">{{ $pref[4] }}</a></p>
    <button class="btn btn-glass" type="button" data-choice="yes">{{ $pref[2] }}</button>
    <button class="btn btn-glass" type="button" data-choice="no">{{ $pref[3] }}</button>
  </details>
  <script src="{{ asset_ver('assets/js/growth-context.js') }}" defer></script>
@endif
<script src="{{ asset_ver('assets/js/growth-cta.js') }}" defer></script>
