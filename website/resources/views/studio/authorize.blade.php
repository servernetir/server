@extends('auth.shell')
@section('title', __('studio.title').' — ServerNet')
@section('heading', __('studio.title'))
@section('sub', __('studio.consent'))
@section('form')
<form method="POST" action="{{ lroute('account.studio.approve') }}" class="auth-f">
    @csrf
    @foreach($data as $key => $value)
        <input type="hidden" name="{{ $key }}" value="{{ $value }}">
    @endforeach
    <p>{{ __('studio.billing') }}</p>
    <p>{{ match (app()->getLocale()) {
        'fa' => 'سرویس‌ها، دامنه‌ها و DNS همین حساب در استودیو در دسترس‌اند. اطلاعات مرتبط با درخواست شما به مدل انتخابی فرستاده می‌شود. انتشار سایت لاراول، تغییر فایل سایت و کنترل برق سرور هر بار تأیید جداگانه می‌خواهد.',
        'tr' => 'Bu hesabın hizmetleri, alan adları ve DNS bilgileri Studio’da görünür. İsteğinizle ilgili bilgiler seçtiğiniz modele gönderilir. Laravel yayını, site dosyası değişiklikleri ve sunucu güç işlemleri için ayrıca onayınız gerekir.',
        'az' => 'Bu hesabın xidmətləri, domenləri və DNS məlumatları Studioda görünür. Sorğuya aid məlumatlar seçdiyiniz modelə göndərilir. Laravel nəşri, sayt fayllarının dəyişdirilməsi və serverin enerji əməliyyatları ayrıca təsdiq tələb edir.',
        'fr' => 'Studio accède aux services, domaines et DNS de ce compte. Les données liées à votre demande sont envoyées au modèle choisi. La publication Laravel, chaque modification de fichier et chaque commande de démarrage, d’arrêt ou de redémarrage exige votre confirmation.',
        'ar' => 'يعرض الاستوديو خدمات هذا الحساب ونطاقاته وبيانات DNS. تُرسل البيانات المرتبطة بطلبك إلى النموذج الذي تختاره. يتطلب نشر موقع Laravel وكل تعديل لملفات الموقع أو تشغيل للخادم أو إيقافه أو إعادة تشغيله تأكيدًا منفصلًا.',
        'ru' => 'В Студии доступны услуги, домены и DNS этой учётной записи. Данные по вашему запросу передаются выбранной модели. Публикация Laravel, изменения файлов сайта, запуск, остановка и перезапуск сервера требуют отдельного подтверждения.',
        default => 'Studio can access services, domains and DNS on this account. Information relevant to your request is sent to your selected model. Laravel publishing, site file changes and server power actions each require your separate confirmation.',
    } }}</p>
    <button type="submit" class="auth-btn">{{ __('studio.continue') }}</button>
    <a href="{{ lroute('account.home') }}" class="auth-ghost">{{ __('studio.cancel') }}</a>
</form>
@endsection
