@extends('layouts.site')
@section('noindex', '1')
@section('private_report', '1')
@push('head')
<meta name="referrer" content="no-referrer">
@endpush
@php
    $locale = app()->getLocale();
    $labels = \App\Support\RobotAuctionCopy::forLocale($locale);
    $auction = \App\Http\Middleware\ConsoleHost::siteUrl(($locale === 'fa' ? '' : '/'.$locale).'/dedicated/auction');
    $word = [
        'fa' => [
            'title'=>'تأیید سفارش سرور اختصاصی', 'fee'=>'راه‌اندازی یک‌باره', 'tax'=>'مالیات', 'balance'=>'اعتبار قابل استفاده',
            'total'=>'جمع ماه اول', 'charge'=>'برداشت از کیف پول', 'os'=>'سیستم‌عامل', 'choose'=>'انتخاب کنید',
            'check'=>'هنگام ثبت، موجودی و قیمت همین سرور دوباره بررسی می‌شود. بدون تأیید شما سرور دیگری جایگزین نمی‌شود.',
            'install'=>'نصب سیستم‌عامل پس از تخصیص انجام می‌شود و ممکن است به پیگیری دستی نیاز داشته باشد. انتخاب Rescue فقط محیط نجات را تحویل می‌دهد.',
            'agree'=>'با ثبت سفارش و برداشت مبلغ زیر از کیف پولم موافقم. می‌دانم هزینه تا زمان لغو سرویس ادامه دارد و خاموش کردن سرور آن را متوقف نمی‌کند.',
            'submit'=>'ثبت سفارش و پرداخت', 'verify'=>'برای خرید به حساب فعال، پروفایل تأییدشده و مجوز سفارش نیاز دارید.',
            'low'=>'اعتبار کافی نیست. پس از افزایش موجودی، قیمت را دوباره بررسی کنید.', 'retry'=>'سفارش قابل تأیید نیست. برای بررسی مجدد قیمت و موجودی به فهرست برگردید.',
        ],
        'en' => [
            'title'=>'Review your dedicated server order', 'fee'=>'One-time setup', 'tax'=>'Tax', 'balance'=>'Available balance',
            'total'=>'First month total', 'charge'=>'Wallet charge', 'os'=>'Operating system', 'choose'=>'Select an option',
            'check'=>'We recheck the price and availability of this exact server at submission. We will not substitute another server without your approval.',
            'install'=>'OS installation follows allocation and may need manual follow-up. Selecting Rescue provides the recovery environment only.',
            'agree'=>'I authorize this order and the wallet charge shown below. I understand that charges continue until cancellation, even when the server is powered off.',
            'submit'=>'Order and pay', 'verify'=>'Ordering requires an active account, a verified profile and purchase eligibility.',
            'low'=>'Insufficient funds. Top up your wallet, then check the price again.', 'retry'=>'This order cannot be confirmed. Return to the list to check price and availability again.',
        ],
        'tr' => [
            'title'=>'Fiziksel sunucu siparişini inceleyin', 'fee'=>'Tek seferlik kurulum', 'tax'=>'Vergi', 'balance'=>'Kullanılabilir bakiye',
            'total'=>'İlk ay toplamı', 'charge'=>'Cüzdandan çekilecek tutar', 'os'=>'İşletim sistemi', 'choose'=>'Bir seçenek seçin',
            'check'=>'Sipariş sırasında bu sunucunun fiyatı ve stok durumu yeniden kontrol edilir. Onayınız olmadan başka sunucu verilmez.',
            'install'=>'İşletim sistemi tahsisten sonra kurulur ve manuel işlem gerekebilir. Rescue seçimi yalnızca kurtarma ortamı sağlar.',
            'agree'=>'Siparişi ve aşağıdaki tutarın cüzdanımdan çekilmesini onaylıyorum. Sunucuyu kapatsam bile ücreti iptal edene kadar ödeyeceğimi biliyorum.',
            'submit'=>'Sipariş ver ve öde', 'verify'=>'Sipariş için aktif hesap, doğrulanmış profil ve satın alma yetkisi gerekir.',
            'low'=>'Bakiye yetersiz. Cüzdanınıza para yükledikten sonra fiyatı tekrar kontrol edin.', 'retry'=>'Sipariş doğrulanamıyor. Fiyatı ve stoku kontrol etmek için listeye dönün.',
        ],
        'ru' => [
            'title'=>'Подтверждение заказа выделенного сервера', 'fee'=>'Разовая настройка', 'tax'=>'Налог', 'balance'=>'Доступный баланс',
            'total'=>'Итого за первый месяц', 'charge'=>'Списание с кошелька', 'os'=>'Операционная система', 'choose'=>'Выберите вариант',
            'check'=>'При оформлении проверим цену и наличие именно этого сервера. Без вашего согласия замену не произведём.',
            'install'=>'ОС устанавливается после выделения сервера. Может потребоваться участие специалиста. Rescue даёт только среду восстановления.',
            'agree'=>'Я подтверждаю заказ и списание указанной ниже суммы с кошелька. Я понимаю, что оплата начисляется до отмены, даже если сервер выключен.',
            'submit'=>'Заказать и оплатить', 'verify'=>'Для заказа нужны активный аккаунт, подтверждённый профиль и разрешение на покупку.',
            'low'=>'Недостаточно средств. Пополните кошелёк и проверьте цену ещё раз.', 'retry'=>'Подтвердить заказ не удалось. Вернитесь к списку и проверьте цену и наличие.',
        ],
        'az' => [
            'title'=>'Fiziki server sifarişini nəzərdən keçirin', 'fee'=>'Birdəfəlik quraşdırma', 'tax'=>'Vergi', 'balance'=>'Mövcud balans',
            'total'=>'İlk ayın cəmi', 'charge'=>'Pul kisəsindən çıxılacaq məbləğ', 'os'=>'Əməliyyat sistemi', 'choose'=>'Seçim edin',
            'check'=>'Sifariş zamanı bu serverin qiyməti və mövcudluğu yenidən yoxlanılır. Razılığınız olmadan başqa server verilmir.',
            'install'=>'Əməliyyat sistemi server ayrıldıqdan sonra quraşdırılır və əl ilə müdaxilə tələb oluna bilər. Rescue yalnız bərpa mühiti təqdim edir.',
            'agree'=>'Sifarişi və aşağıdakı məbləğin pul kisəmdən çıxılmasını təsdiqləyirəm. Server söndürülsə belə ləğv edilənədək ödəniş hesablanacağını bilirəm.',
            'submit'=>'Sifariş et və ödə', 'verify'=>'Sifariş üçün aktiv hesab, təsdiqlənmiş profil və alış icazəsi lazımdır.',
            'low'=>'Balans kifayət etmir. Pul kisəsini artırıb qiyməti yenidən yoxlayın.', 'retry'=>'Sifariş təsdiqlənmir. Qiyməti və mövcudluğu yoxlamaq üçün siyahıya qayıdın.',
        ],
        'fr' => [
            'title'=>'Vérifiez votre commande de serveur dédié', 'fee'=>'Installation unique', 'tax'=>'Taxe', 'balance'=>'Solde disponible',
            'total'=>'Total du premier mois', 'charge'=>'Débit du portefeuille', 'os'=>'Système d’exploitation', 'choose'=>'Choisir une option',
            'check'=>'Le prix et la disponibilité de ce serveur seront vérifiés à la commande. Aucun autre serveur ne sera fourni sans votre accord.',
            'install'=>'Le système est installé après attribution et peut nécessiter une intervention manuelle. Rescue donne uniquement accès à l’environnement de secours.',
            'agree'=>'Je confirme la commande et le débit du montant ci-dessous sur mon portefeuille. Je comprends que la facturation continue jusqu’à la résiliation, même si le serveur est éteint.',
            'submit'=>'Commander et payer', 'verify'=>'Il faut un compte actif, un profil vérifié et une autorisation d’achat pour commander.',
            'low'=>'Solde insuffisant. Rechargez votre portefeuille puis vérifiez à nouveau le prix.', 'retry'=>'Impossible de confirmer la commande. Revenez à la liste pour vérifier le prix et la disponibilité.',
        ],
        'ar' => [
            'title'=>'مراجعة طلب الخادم المخصص', 'fee'=>'إعداد لمرة واحدة', 'tax'=>'الضريبة', 'balance'=>'الرصيد المتاح',
            'total'=>'إجمالي الشهر الأول', 'charge'=>'الخصم من المحفظة', 'os'=>'نظام التشغيل', 'choose'=>'اختر نظامًا',
            'check'=>'سنتحقق مجددًا من سعر هذا الخادم وتوفره عند إرسال الطلب. لن نستبدله بخادم آخر من دون موافقتك.',
            'install'=>'يُثبّت نظام التشغيل بعد تخصيص الخادم وقد يتطلب متابعة يدوية. يتيح خيار Rescue بيئة الإنقاذ فقط.',
            'agree'=>'أوافق على الطلب وخصم المبلغ أدناه من محفظتي. أفهم أن الرسوم تستمر حتى إلغاء الخدمة حتى لو أوقفت تشغيل الخادم.',
            'submit'=>'تأكيد الطلب والدفع', 'verify'=>'يتطلب الطلب حسابًا نشطًا وملفًا موثقًا وأهلية للشراء.',
            'low'=>'الرصيد غير كافٍ. اشحن محفظتك ثم تحقق من السعر مجددًا.', 'retry'=>'تعذّر تأكيد الطلب. ارجع إلى القائمة للتحقق من السعر والتوفر.',
        ],
    ][$locale];
    $chargeLabel = static fn ($value) => $locale === 'fa' ? cloud_price($value) : number_format($value).' IRT';
    $ready = $eligible && $balance >= $total && $total > 0 && !empty($images) && !empty($token) && !empty($action);
@endphp
@section('title', $word['title'].' | ServerNet')
@section('content')
<style>
#sn-review{width:min(1080px,93%);margin:auto;padding-block:clamp(35px,5vw,70px);font-size:15px;line-height:1.9;overflow-wrap:anywhere}
#sn-review h1{font-size:clamp(22px,3vw,34px);line-height:1.55;margin:10px 0 24px}
#sn-review h2{font-size:20px;line-height:1.55;margin:0 0 16px}
#sn-review .sr-wrap{display:grid;grid-template-columns:1fr 1.15fr;gap:18px;align-items:start}
#sn-review .sr-box{padding:clamp(14px,3vw,26px);border:1px solid var(--line);border-radius:18px;background:var(--surface);min-width:0}
#sn-review dl,#sn-review dd{margin:0}
#sn-review dl>div{display:flex;justify-content:space-between;align-items:baseline;gap:6px 15px;flex-wrap:wrap;padding:9px 0;border-bottom:1px solid var(--line)}
#sn-review dt,#sn-review p{color:var(--muted);font-size:14px}
#sn-review .sr-amount,#sn-review a{color:var(--cyan);font-weight:700}
#sn-review select{width:100%;font:inherit;background:var(--surface);color:inherit;border:1px solid var(--line-2);border-radius:10px;padding:12px;margin:6px 0;color-scheme:dark}
html[data-theme="light"] #sn-review select{color-scheme:light}
#sn-review .sr-check{display:flex;align-items:baseline;gap:12px;margin:18px 0;font-size:14px;cursor:pointer}
#sn-review input[type=checkbox]{width:17px;height:17px;accent-color:var(--cyan);flex-shrink:0;align-self:start;margin-top:5px}
#sn-review button{font:inherit;display:flex;gap:8px;align-items:center;justify-content:center;flex-wrap:wrap;border:0;border-radius:12px;width:100%;font-weight:700;padding:12px;background:#67e1f1;color:#041d25;cursor:pointer}
#sn-review button:disabled{opacity:.6;cursor:progress}
#sn-review [role=alert]{padding:14px 18px;background:#eab30814;border-inline-start:3px solid #eab308;border-radius:8px;margin-block:16px}
@media(max-width:780px){#sn-review .sr-wrap{grid-template-columns:1fr}}
</style>
<section class="section" id="sn-review">
    <a href="{{ $auction }}">{{ $labels['allOffers'] }}</a>
    <h1>{{ $word['title'] }}</h1>
    @if(isset($errors) && $errors->any())
        <div role="alert">{{ $word['retry'] }}</div>
    @endif
    <div class="sr-wrap">
        <aside class="sr-box">
            <h2><bdi>{{ $quote['cpu'] }}</bdi></h2>
            <dl>
                <div><dt>{{ $labels['dc'] }}</dt><dd>{{ $labels[$quote['country']] }} · <bdi>{{ $quote['dc'] }}</bdi></dd></div>
                <div><dt>{{ $labels['cores'] }}</dt><dd>{{ $quote['cores'] }}</dd></div>
                <div><dt>{{ $labels['ram'] }}</dt><dd dir="ltr">{{ $quote['ram'] }} GB {{ $quote['ecc'] ? 'ECC' : '' }}</dd></div>
                <div><dt>{{ $labels['disk'] }}</dt><dd dir="ltr">{{ $quote['disk'] }}</dd></div>
            </dl>
            <p>{{ $word['check'] }}</p>
            <p>{{ $word['install'] }}</p>
        </aside>
        <div class="sr-box">
            <dl>
                <div><dt>{{ $labels['monthly'] }}</dt><dd><bdi>{{ cloud_price($quote['monthly_irt']) }}</bdi></dd></div>
                <div><dt>{{ $word['fee'] }}</dt><dd><bdi>{{ cloud_price($quote['setup_irt']) }}</bdi></dd></div>
                <div><dt>{{ $word['tax'] }}</dt><dd><bdi>{{ cloud_price($tax) }}</bdi></dd></div>
                <div><dt>{{ $word['total'] }}</dt><dd><strong><bdi>{{ cloud_price($total) }}</bdi></strong></dd></div>
                <div><dt>{{ $word['balance'] }}</dt><dd><bdi>{{ $chargeLabel($balance) }}</bdi></dd></div>
                <div><dt>{{ $word['charge'] }}</dt><dd class="sr-amount"><bdi>{{ $chargeLabel($total) }}</bdi></dd></div>
            </dl>
            @if($ready)
            <form method="post" action="{{ $action }}" id="sr-order">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">
                <label for="sr-image">{{ $word['os'] }}</label>
                <select id="sr-image" name="image" data-native-select required>
                    <option value="" selected disabled>{{ $word['choose'] }}</option>
                    @foreach($images as $image)
                    <option value="{{ $image }}">{{ $image }}</option>
                    @endforeach
                </select>
                <label class="sr-check"><input type="checkbox" name="accepted" required value="1" autocomplete="off"><span>{{ $word['agree'] }}</span></label>
                <button type="submit">{{ $word['submit'] }} · <bdi>{{ $chargeLabel($total) }}</bdi></button>
            </form>
            <script>
            (() => {
                const form = document.getElementById('sr-order');
                const button = form.querySelector('button');
                form.addEventListener('submit',event=>{
                    if (button.disabled) event.preventDefault();
                    else button.disabled = true;
                });
                window.addEventListener('pageshow', event=>{
                    if(event.persisted){ button.disabled=false; form.reset(); }
                });
            })();
            </script>
            @else
            <div role="alert">{{ !$eligible ? $word['verify'] : ($balance < $total ? $word['low'] : $word['retry']) }}</div>
            @endif
        </div>
    </div>
</section>
@endsection
