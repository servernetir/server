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
            'submit'=>'ثبت سفارش و پرداخت', 'retry'=>'سفارش قابل تأیید نیست. برای بررسی مجدد قیمت و موجودی به فهرست برگردید.',
            'inactive'=>'حساب سرورنت شما فعال نیست. برای فعال‌سازی با پشتیبانی تماس بگیرید.',
            'email'=>'برای دریافت اطلاعات سرور، ایمیل معتبر در حساب سرورنت خود ثبت کنید.',
            'blocked'=>'ثبت سفارش جدید برای این حساب محدود شده است. برای بررسی با پشتیبانی سرورنت تماس بگیرید.',
            'unavailable'=>'در حال حاضر امکان ثبت سفارش این سرور وجود ندارد. چند دقیقهٔ دیگر دوباره بررسی کنید.',
            'online'=>'مبلغ پرداخت آنلاین',
            'onlineSubmit'=>'ادامه و پرداخت آنلاین',
            'onlineAgree'=>'موافقم مبلغ پرداخت آنلاین به کیف پولم اضافه و پس از بررسی قیمت و موجودی، کل مبلغ سفارش از آن کسر شود. می‌دانم حتی با خاموش بودن سرور، هزینه تا زمان لغو سرویس ادامه دارد.',
            'after'=>'وضعیت سفارش را در پنل سرورنت پیگیری کنید. اطلاعات سرور پس از آماده‌سازی در همان‌جا نمایش داده می‌شود.',
            'from'=>'سهم کیف پول فعلی',
        ],
        'en' => [
            'title'=>'Review your dedicated server order', 'fee'=>'One-time setup', 'tax'=>'Tax', 'balance'=>'Available balance',
            'total'=>'First month total', 'charge'=>'Wallet charge', 'os'=>'Operating system', 'choose'=>'Select an option',
            'check'=>'We recheck the price and availability of this exact server at submission. We will not substitute another server without your approval.',
            'install'=>'OS installation follows allocation and may need manual follow-up. Selecting Rescue provides the recovery environment only.',
            'agree'=>'I authorize this order and the wallet charge shown below. I understand that charges continue until cancellation, even when the server is powered off.',
            'submit'=>'Order and pay', 'retry'=>'This order cannot be confirmed. Return to the list to check price and availability again.',
            'inactive'=>'Your ServerNet account is inactive. Contact support to activate it.',
            'email'=>'Add a valid email address to your ServerNet account to receive server details.',
            'blocked'=>'This account is currently restricted from placing new orders. Contact ServerNet support for a review.',
            'unavailable'=>'You can’t order this server right now. Check again in a few minutes.',
            'online'=>'Amount due online',
            'onlineSubmit'=>'Pay online to top up',
            'onlineAgree'=>'I authorize the online top-up and, after rechecking, the full order charge to my wallet. I understand that charges continue until I cancel, even when the server is off.',
            'after'=>'Track your order in your ServerNet dashboard. Server details appear there when it is ready.',
            'from'=>'From your existing balance',
        ],
        'tr' => [
            'title'=>'Fiziksel sunucu siparişini inceleyin', 'fee'=>'Tek seferlik kurulum', 'tax'=>'Vergi', 'balance'=>'Kullanılabilir bakiye',
            'total'=>'İlk ay toplamı', 'charge'=>'Cüzdandan çekilecek tutar', 'os'=>'İşletim sistemi', 'choose'=>'Bir seçenek seçin',
            'check'=>'Sipariş sırasında bu sunucunun fiyatı ve stok durumu yeniden kontrol edilir. Onayınız olmadan başka sunucu verilmez.',
            'install'=>'İşletim sistemi tahsisten sonra kurulur ve manuel işlem gerekebilir. Rescue seçimi yalnızca kurtarma ortamı sağlar.',
            'agree'=>'Siparişi ve aşağıdaki tutarın cüzdanımdan çekilmesini onaylıyorum. Sunucuyu kapatsam bile ücreti iptal edene kadar ödeyeceğimi biliyorum.',
            'submit'=>'Sipariş ver ve öde', 'retry'=>'Sipariş doğrulanamıyor. Fiyatı ve stoku kontrol etmek için listeye dönün.',
            'inactive'=>'ServerNet hesabınız etkin değil. Etkinleştirmek için destek ekibiyle iletişime geçin.',
            'email'=>'Sunucu bilgilerini alabilmek için ServerNet hesabınıza geçerli bir e-posta adresi ekleyin.',
            'blocked'=>'Bu hesapla şu anda yeni sipariş verilemiyor. İnceleme için ServerNet destek ekibiyle iletişime geçin.',
            'unavailable'=>'Bu sunucu şu anda sipariş edilemiyor. Birkaç dakika sonra tekrar kontrol edin.',
            'online'=>'Çevrimiçi ödenecek tutar',
            'onlineSubmit'=>'Çevrimiçi öde ve bakiye yükle',
            'onlineAgree'=>'Çevrimiçi ödemeyle cüzdanıma bakiye yüklenmesini ve kontrolden sonra siparişin tamamının cüzdanımdan çekilmesini onaylıyorum. Sunucu kapalı olsa bile hizmeti iptal edene kadar ücret alınacağını biliyorum.',
            'after'=>'Siparişinizi ServerNet panelinde takip edebilirsiniz. Sunucu hazır olduğunda bilgileri burada görünür.',
            'from'=>'Mevcut bakiyeden',
        ],
        'ru' => [
            'title'=>'Подтверждение заказа выделенного сервера', 'fee'=>'Разовая настройка', 'tax'=>'Налог', 'balance'=>'Доступный баланс',
            'total'=>'Итого за первый месяц', 'charge'=>'Списание с кошелька', 'os'=>'Операционная система', 'choose'=>'Выберите вариант',
            'check'=>'При оформлении проверим цену и наличие именно этого сервера. Без вашего согласия замену не произведём.',
            'install'=>'ОС устанавливается после выделения сервера. Может потребоваться участие специалиста. Rescue даёт только среду восстановления.',
            'agree'=>'Я подтверждаю заказ и списание указанной ниже суммы с кошелька. Я понимаю, что оплата начисляется до отмены, даже если сервер выключен.',
            'submit'=>'Заказать и оплатить', 'retry'=>'Подтвердить заказ не удалось. Вернитесь к списку и проверьте цену и наличие.',
            'inactive'=>'Ваша учётная запись ServerNet неактивна. Для активации обратитесь в поддержку.',
            'email'=>'Укажите действующий адрес электронной почты в профиле ServerNet, чтобы получить данные сервера.',
            'blocked'=>'Для этой учётной записи ограничено оформление новых заказов. Обратитесь в поддержку ServerNet для проверки.',
            'unavailable'=>'Сейчас этот сервер нельзя заказать. Попробуйте ещё раз через несколько минут.',
            'online'=>'К оплате онлайн',
            'onlineSubmit'=>'Пополнить онлайн',
            'onlineAgree'=>'Подтверждаю пополнение кошелька онлайн и списание полной суммы заказа после проверки. Плата начисляется до отмены услуги, даже если сервер выключен.',
            'after'=>'Отслеживайте заказ в панели ServerNet. Данные сервера появятся там, когда он будет готов.',
            'from'=>'Из текущего баланса',
        ],
        'az' => [
            'title'=>'Fiziki server sifarişini nəzərdən keçirin', 'fee'=>'Birdəfəlik quraşdırma', 'tax'=>'Vergi', 'balance'=>'Mövcud balans',
            'total'=>'İlk ayın cəmi', 'charge'=>'Pul kisəsindən çıxılacaq məbləğ', 'os'=>'Əməliyyat sistemi', 'choose'=>'Seçim edin',
            'check'=>'Sifariş zamanı bu serverin qiyməti və mövcudluğu yenidən yoxlanılır. Razılığınız olmadan başqa server verilmir.',
            'install'=>'Əməliyyat sistemi server ayrıldıqdan sonra quraşdırılır və əl ilə müdaxilə tələb oluna bilər. Rescue yalnız bərpa mühiti təqdim edir.',
            'agree'=>'Sifarişi və aşağıdakı məbləğin pul kisəmdən çıxılmasını təsdiqləyirəm. Server söndürülsə belə ləğv edilənədək ödəniş hesablanacağını bilirəm.',
            'submit'=>'Sifariş et və ödə', 'retry'=>'Sifariş təsdiqlənmir. Qiyməti və mövcudluğu yoxlamaq üçün siyahıya qayıdın.',
            'inactive'=>'ServerNet hesabınız aktiv deyil. Hesabı aktivləşdirmək üçün dəstək xidməti ilə əlaqə saxlayın.',
            'email'=>'Server məlumatlarını almaq üçün ServerNet hesabınıza etibarlı e-poçt ünvanı əlavə edin.',
            'blocked'=>'Bu hesabda yeni sifarişlərə məhdudiyyət qoyulub. Yoxlama üçün ServerNet dəstək xidməti ilə əlaqə saxlayın.',
            'unavailable'=>'Hazırda bu serveri sifariş etmək mümkün deyil. Bir neçə dəqiqədən sonra yenidən yoxlayın.',
            'online'=>'Onlayn ödəniləcək məbləğ',
            'onlineSubmit'=>'Onlayn ödə və balansı artır',
            'onlineAgree'=>'Onlayn ödənişlə balansımın artırılmasına və yoxlamadan sonra sifarişin tam məbləğinin balansımdan çıxılmasına razıyam. Server söndürülsə belə, xidməti ləğv edənədək ödəniş hesablanacaq.',
            'after'=>'Sifarişi ServerNet panelində izləyin. Server hazır olduqda məlumatları orada görünəcək.',
            'from'=>'Hazırkı balansdan',
        ],
        'fr' => [
            'title'=>'Vérifiez votre commande de serveur dédié', 'fee'=>'Installation unique', 'tax'=>'Taxe', 'balance'=>'Solde disponible',
            'total'=>'Total du premier mois', 'charge'=>'Débit du portefeuille', 'os'=>'Système d’exploitation', 'choose'=>'Choisir une option',
            'check'=>'Le prix et la disponibilité de ce serveur seront vérifiés à la commande. Aucun autre serveur ne sera fourni sans votre accord.',
            'install'=>'Le système est installé après attribution et peut nécessiter une intervention manuelle. Rescue donne uniquement accès à l’environnement de secours.',
            'agree'=>'Je confirme la commande et le débit du montant ci-dessous sur mon portefeuille. Je comprends que la facturation continue jusqu’à la résiliation, même si le serveur est éteint.',
            'submit'=>'Commander et payer', 'retry'=>'Impossible de confirmer la commande. Revenez à la liste pour vérifier le prix et la disponibilité.',
            'inactive'=>'Votre compte ServerNet est inactif. Contactez l’assistance pour l’activer.',
            'email'=>'Ajoutez une adresse e-mail valide à votre compte ServerNet pour recevoir les informations du serveur.',
            'blocked'=>'Les nouvelles commandes sont restreintes sur ce compte. Contactez l’assistance ServerNet pour un examen de votre situation.',
            'unavailable'=>'Ce serveur ne peut pas être commandé pour le moment. Réessayez dans quelques minutes.',
            'online'=>'Montant à payer en ligne',
            'onlineSubmit'=>'Recharger en ligne',
            'onlineAgree'=>'J’autorise la recharge en ligne puis, après vérification, le débit du montant total de ma commande sur mon portefeuille. La facturation continue jusqu’à la résiliation, même si le serveur est éteint.',
            'after'=>'Suivez la commande dans votre espace ServerNet. Les informations du serveur y apparaîtront dès qu’il sera prêt.',
            'from'=>'Sur votre solde actuel',
        ],
        'ar' => [
            'title'=>'مراجعة طلب الخادم المخصص', 'fee'=>'إعداد لمرة واحدة', 'tax'=>'الضريبة', 'balance'=>'الرصيد المتاح',
            'total'=>'إجمالي الشهر الأول', 'charge'=>'الخصم من المحفظة', 'os'=>'نظام التشغيل', 'choose'=>'اختر نظامًا',
            'check'=>'سنتحقق مجددًا من سعر هذا الخادم وتوفره عند إرسال الطلب. لن نستبدله بخادم آخر من دون موافقتك.',
            'install'=>'يُثبّت نظام التشغيل بعد تخصيص الخادم وقد يتطلب متابعة يدوية. يتيح خيار Rescue بيئة الإنقاذ فقط.',
            'agree'=>'أوافق على الطلب وخصم المبلغ أدناه من محفظتي. أفهم أن الرسوم تستمر حتى إلغاء الخدمة حتى لو أوقفت تشغيل الخادم.',
            'submit'=>'تأكيد الطلب والدفع', 'retry'=>'تعذّر تأكيد الطلب. ارجع إلى القائمة للتحقق من السعر والتوفر.',
            'inactive'=>'حسابك في ServerNet غير نشط. تواصل مع الدعم لتفعيله.',
            'email'=>'أضف عنوان بريد إلكتروني صالحًا إلى حسابك في ServerNet لتلقّي بيانات الخادم.',
            'blocked'=>'تخضع الطلبات الجديدة على هذا الحساب لقيود. تواصل مع دعم ServerNet للمراجعة.',
            'unavailable'=>'لا يمكن طلب هذا الخادم حاليًا. يُرجى المحاولة بعد بضع دقائق.',
            'online'=>'المبلغ المطلوب دفعه عبر الإنترنت',
            'onlineSubmit'=>'الدفع وشحن المحفظة عبر الإنترنت',
            'onlineAgree'=>'أوافق على شحن محفظتي عبر الإنترنت وخصم كامل مبلغ الطلب منها بعد التحقق. أدرك أن الرسوم تستمر حتى إلغاء الخدمة، حتى لو كان الخادم متوقفًا.',
            'after'=>'تابع طلبك في لوحة ServerNet. ستظهر بيانات الخادم هناك عندما يصبح جاهزًا.',
            'from'=>'من رصيدك الحالي',
        ],
    ][$locale];
    $chargeLabel = static fn ($value) => $locale === 'fa' ? cloud_price($value) : number_format($value).' IRT';
    $funding = ($online ?? false) && $balance < $total && isset($due) && $due > 0
        && $due <= $total && $total - $due <= max(0, $balance);
    $walletOnly = !($online ?? false) && $balance >= $total;
    $ready = $eligible && ($walletOnly || $funding) && $total > 0 && !empty($images) && !empty($token) && !empty($action);
    $notice = in_array($reason ?? null, ['inactive', 'blocked', 'email', 'unavailable'], true) ? $reason : 'unavailable';
@endphp
@section('title', $word['title'].' | ServerNet')
@section('content')
<style>
#sn-review{width:min(1080px,93%);margin:auto;padding-block:clamp(35px,5vw,70px);font-size:15px;line-height:1.9;overflow-wrap:anywhere}
#sn-review h1{font-size:clamp(22px,3vw,34px);line-height:1.55;margin:10px 0 24px}
#sn-review h2{font-size:20px;line-height:1.55;margin:0 0 16px}
#sn-review .sr-wrap{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1.15fr);gap:18px;align-items:start}
#sn-review .sr-box{padding:clamp(14px,3vw,26px);border:1px solid var(--line);border-radius:18px;background:var(--surface);min-width:0}
#sn-review dl,#sn-review dd{margin:0}
#sn-review dl>div{display:flex;justify-content:space-between;align-items:baseline;gap:6px 15px;flex-wrap:wrap;padding:9px 0;border-bottom:1px solid var(--line)}
#sn-review dt,#sn-review p{color:var(--muted);font-size:14px}
#sn-review .sr-amount,#sn-review a{color:var(--cyan);font-weight:700}
#sn-review .sr-note{font-size:14px;line-height:1.75;color:var(--text);border-inline-start:3px solid #42c8dc;background:rgba(66,200,220,.08);padding:11px 14px;border-radius:10px;margin-block:16px}
#sn-review .sr-amount{font-size:1.1em}
#sn-review :is(button,input,select,a):focus-visible{outline:3px solid #e4a734;outline-offset:4px}
#sn-review form{margin-block-start:18px}
#sn-review select{display:block;box-sizing:border-box;min-width:0;max-width:100%;width:100%;font:inherit;background:var(--surface);color:inherit;border:1px solid var(--line-2);border-radius:10px;padding:12px;margin:6px 0;color-scheme:dark}
html[data-theme="light"] #sn-review select{color-scheme:light}
#sn-review .sr-check{display:flex;align-items:baseline;gap:12px;margin:18px 0;font-size:14px;cursor:pointer}
#sn-review input[type=checkbox]{width:18px;height:18px;accent-color:var(--cyan);flex:none;align-self:start;margin-top:5px}
#sn-review button{min-height:48px;box-sizing:border-box;white-space:normal;font:inherit;display:flex;gap:8px;align-items:center;justify-content:center;flex-wrap:wrap;border:0;border-radius:12px;width:100%;font-weight:700;padding:12px;background:#67e1f1;color:#041d25;cursor:pointer}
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
            <p>{{ $word['after'] }}</p>
        </aside>
        <div class="sr-box">
            <dl>
                <div><dt>{{ $labels['monthly'] }}</dt><dd><bdi>{{ cloud_price($quote['monthly_irt']) }}</bdi></dd></div>
                <div><dt>{{ $word['fee'] }}</dt><dd><bdi>{{ cloud_price($quote['setup_irt']) }}</bdi></dd></div>
                <div><dt>{{ $word['tax'] }}</dt><dd><bdi>{{ cloud_price($tax) }}</bdi></dd></div>
                <div><dt>{{ $word['total'] }}</dt><dd><strong><bdi>{{ cloud_price($total) }}</bdi></strong></dd></div>
                <div><dt>{{ $word['balance'] }}</dt><dd><bdi>{{ $chargeLabel($balance) }}</bdi></dd></div>
                @if($ready && $funding)
                    <div><dt>{{ $word['from'] }}</dt><dd><bdi>{{ $chargeLabel($total - $due) }}</bdi></dd></div>
                    <div><dt>{{ $word['online'] }}</dt><dd class="sr-amount"><bdi>{{ $chargeLabel($due) }}</bdi></dd></div>
                @elseif($ready)
                    <div><dt>{{ $word['charge'] }}</dt><dd class="sr-amount"><bdi>{{ $chargeLabel($total) }}</bdi></dd></div>
                @endif
            </dl>
            @if($ready)
            <form method="post" action="{{ $action }}" id="sr-order">
                @csrf
                @if($funding)
                    <p class="sr-note" id="sr-funding">{{ \App\Support\RobotFundingCopy::note($locale) }}</p>
                @endif
                <input type="hidden" name="token" value="{{ $token }}">
                <label for="sr-image">{{ $word['os'] }}</label>
                <select id="sr-image" name="image" data-native-select required>
                    <option value="" selected disabled>{{ $word['choose'] }}</option>
                    @foreach($images as $image)
                    <option value="{{ $image }}">{{ $image }}</option>
                    @endforeach
                </select>
                <label class="sr-check">
                    <input type="checkbox" name="accepted" required value="1" autocomplete="off" @if($funding) aria-describedby="sr-funding" @endif>
                    <span>{{ $funding ? $word['onlineAgree'] : $word['agree'] }}</span>
                </label>
                <button type="submit">{{ $funding ? $word['onlineSubmit'] : $word['submit'] }} · <bdi>{{ $chargeLabel($funding ? $due : $total) }}</bdi></button>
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
            <div role="alert">{{ $word[$notice] }}</div>
            @endif
        </div>
    </div>
</section>
@endsection
