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
        'fa' => 'سرویس‌ها، دامنه‌ها و DNS همین حساب در استودیو در دسترس‌اند. اطلاعات مرتبط با درخواست شما به مدل انتخابی فرستاده می‌شود. اجرای کد لاراول روی هاست، تغییر فایل، مدیریت وردپرس و DNS و عملیات سرور از جمله مدیریت نسخه‌های پشتیبان هر بار تأیید جداگانه می‌خواهد.',
        'tr' => 'Bu hesabın hizmetleri, alan adları ve DNS bilgileri Studio’da görünür. İsteğinizle ilgili bilgiler seçtiğiniz modele gönderilir. Laravel kodu, WordPress ve DNS işlemleri, site dosyası değişiklikleri ve sunucu ve yedek işlemleri için ayrıca onayınız gerekir.',
        'az' => 'Bu hesabın xidmətləri, domenləri və DNS məlumatları Studioda görünür. Sorğuya aid məlumatlar seçdiyiniz modelə göndərilir. Laravel kodu, WordPress və DNS əməliyyatları, sayt fayllarının dəyişdirilməsi və server və ehtiyat nüsxə əməliyyatları ayrıca təsdiq tələb edir.',
        'fr' => 'Studio accède aux services, domaines et DNS de ce compte. Les données liées à votre demande sont envoyées au modèle choisi. L’exécution de code Laravel, les opérations WordPress et DNS, chaque modification de fichier et chaque opération serveur ou de sauvegarde exige votre confirmation.',
        'ar' => 'يعرض الاستوديو خدمات هذا الحساب ونطاقاته وبيانات DNS. تُرسل البيانات المرتبطة بطلبك إلى النموذج الذي تختاره. يتطلب تشغيل كود Laravel وإدارة WordPress وDNS وكل تعديل لملفات الموقع أو إدارة الخادم ونسخه الاحتياطية تأكيدًا منفصلًا.',
        'ru' => 'В Студии доступны услуги, домены и DNS этой учётной записи. Данные по вашему запросу передаются выбранной модели. Запуск кода Laravel, управление WordPress и DNS, изменения файлов сайта, операции сервера и резервных копий требуют отдельного подтверждения.',
        default => 'Studio can access services, domains and DNS on this account. Information relevant to your request is sent to your selected model. Running Laravel code on your host, managing WordPress and DNS, site file changes and server actions including snapshots each require your separate confirmation.',
    } }}</p>
    <button type="submit" class="auth-btn">{{ __('studio.continue') }}</button>
    <a href="{{ lroute('account.home') }}" class="auth-ghost">{{ __('studio.cancel') }}</a>
</form>
@endsection
