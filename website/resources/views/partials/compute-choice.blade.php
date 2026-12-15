@php
    $choiceGpu = $growthPage === 'gpu';
    $choiceCopy = lc([
        'fa' => ['هزینه اجرای پروژه با GPU چقدر می‌شود؟','مدت استفاده را انتخاب کنید تا هزینه چند کارت را با نرخ همین صفحه مقایسه کنید. موجودی لازم برای شروع و ظرفیت را در بخش انتخاب کارت ببینید.','ساعت','انتخاب کارت و برنامه','کدام موقعیت برای VPS بهتر است؟','برای سایت، تأخیر تا کاربران مهم است. برای پردازش داده، فاصله تا پایگاه داده را هم در نظر بگیرید. اگر مقصد آزمایشی دارید، زمان پاسخ آن را از چند منطقه بسنجید و سپس هزینه پلن را مقایسه کنید.','تست پینگ جهانی','محاسبه هزینه VPS','مقایسه بر اساس مدت استفاده'],
        'en' => ['How much will a GPU session cost?','Pick a duration to compare sample cards at current hourly rates. Check capacity and the minimum starting balance in the configurator.','hours','Choose a GPU and app','Which VPS location should I choose?','For a website, compare latency to visitors. For data processing, also consider the database location. If you have a test endpoint, measure its response from several regions before comparing plan costs.','Test global ping','Estimate VPS cost','Compare by duration'],
        'tr' => ['GPU oturumu ne kadar tutar?','Güncel saatlik ücretlerle örnek kartları karşılaştırmak için süreyi seçin. Kapasite ve başlangıç bakiyesini kart seçiminde kontrol edin.','saat','GPU ve uygulama seçin','VPS için hangi konumu seçmeliyim?','Web siteleri için ziyaretçilere olan gecikmeyi karşılaştırın. Veri işlerken veritabanının konumunu da dikkate alın. Bir test adresiniz varsa plan maliyetlerini karşılaştırmadan önce farklı bölgelerden yanıt süresini ölçün.','Küresel ping testi','VPS maliyetini hesaplayın','Süreye göre karşılaştırın'],
        'ru' => ['Сколько стоит сеанс работы с GPU?','Выберите длительность и сравните несколько карт по текущим тарифам. Проверьте доступность и минимальный баланс в конфигураторе.','ч','Выбрать GPU и приложение','Где лучше разместить VPS?','Для сайта важна задержка до посетителей. Для обработки данных учитывайте и расположение базы данных. Если есть тестовый адрес, измерьте время отклика из разных регионов, затем сравните стоимость тарифов.','Проверить пинг из разных стран','Рассчитать стоимость VPS','Сравнение по длительности'],
        'az' => ['GPU sessiyası neçəyə başa gəlir?','Nümunə kartları cari saatlıq qiymətlərlə müqayisə etmək üçün müddəti seçin. Mövcudluğu və minimum başlanğıc balansını kart seçimi bölməsində yoxlayın.','saat','GPU və tətbiq seçin','VPS üçün hansı məkanı seçməliyəm?','Sayt üçün ziyarətçilərə qədər gecikməni müqayisə edin. Məlumatları emal edərkən verilənlər bazasının yerini də nəzərə alın. Test ünvanınız varsa, tarifləri müqayisə etməzdən əvvəl bir neçə regiondan cavab müddətini ölçün.','Qlobal ping testi','VPS xərcini hesablayın','Müddətə görə müqayisə'],
        'fr' => ['Combien coûte une session GPU ?','Choisissez une durée pour comparer quelques cartes aux tarifs horaires actuels. Vérifiez la disponibilité et le solde de départ dans le configurateur.','h','Choisir un GPU et une application','Où héberger mon VPS ?','Pour un site, comparez la latence côté visiteurs. Pour le traitement des données, tenez aussi compte de la région de votre base de données. Si vous avez une adresse de test, mesurez son temps de réponse depuis plusieurs régions avant de comparer les tarifs.','Tester le ping mondial','Calculer le coût du VPS','Comparer par durée'],
        'ar' => ['كم تكلّف جلسة GPU؟','اختر المدة لمقارنة نماذج من البطاقات بأسعار الساعة الحالية. تحقّق من التوفر والحد الأدنى للرصيد عند اختيار البطاقة.','ساعات','اختر البطاقة والتطبيق','أين أستضيف خادم VPS؟','للمواقع، قارن زمن الاستجابة لدى الزوار. ولمعالجة البيانات، ضع موقع قاعدة البيانات في الحسبان أيضًا. إذا كان لديك عنوان للاختبار، فقِس زمن استجابته من مناطق مختلفة قبل مقارنة تكلفة الخطط.','اختبار Ping عالمي','حساب تكلفة VPS','المقارنة حسب المدة'],
    ]);
    $choiceSamples = [];
    if ($choiceGpu && ($isFa || ($gpuCfg['rate'] ?? 0) > 0)) {
        foreach ($cards ?? [] as $candidate) {
            if ($candidate['gpu_count'] !== 1 || $candidate['hourly_raw'] <= 0 || empty($candidate['apps'])) continue;
            if (str_contains($candidate['gpu'], ',') || !preg_match('/\((8|12|16|24) GB\)$/', $candidate['gpu'], $capacity)) continue;
            $choiceSamples[(int) $capacity[1]] ??= [$candidate['gpu'], $candidate['hourly_raw']];
            if (count($choiceSamples) === 4) break;
        }
        ksort($choiceSamples);
    }
    $choiceDuration = fn ($h) => app()->isLocale('ar') && $h === 2 ? 'ساعتان' : ($isFa ? fa_num($h) : $h).' '.$choiceCopy[2];
@endphp
@if(!$choiceGpu || count($choiceSamples) >= 2)
<section class="sn-choice" aria-labelledby="sn-choice-title">
  <h2 id="sn-choice-title">{{ $choiceCopy[$choiceGpu ? 0 : 4] }}</h2>
  <p>{{ $choiceCopy[$choiceGpu ? 1 : 5] }}</p>
  @if($choiceGpu)
    <div class="sn-choice-times" role="group" aria-label="{{ $choiceCopy[8] }}" hidden>
      @foreach([2,4,8] as $duration)
        <button type="button" aria-pressed="{{ $duration === 2 ? 'true' : 'false' }}" data-sn-hours="{{ $duration }}">{{ $choiceDuration($duration) }}</button>
      @endforeach
    </div>
    <div class="sn-choice-grid" aria-live="polite" aria-atomic="true">
      @foreach($choiceSamples as [$model, $rate])
        <div><bdi dir="ltr">{{ $model }}</bdi>
        @foreach([2,4,8] as $duration)
          <div data-sn-period="{{ $duration }}"><small>{{ $choiceDuration($duration) }}</small> <strong><bdi>{{ cloud_price($rate * $duration) }}</bdi></strong></div>
        @endforeach
        </div>
      @endforeach
    </div>
    <a href="#gpu-configure">{{ $choiceCopy[3] }}</a>
  @else
    <a href="{{ lroute('lookup', ['type' => 'global-ping']) }}">{{ $choiceCopy[6] }}</a>
    <a href="#hourly-calculator">{{ $choiceCopy[7] }}</a>
  @endif
</section>
<style>
.sn-choice{max-width:1080px;margin:28px auto;padding:clamp(16px,3vw,28px);border:1px solid var(--line);border-radius:18px;background:var(--surface);overflow-wrap:anywhere}
.sn-choice h2{font-size:clamp(19px,2vw,24px);line-height:1.55;margin:0}
.sn-choice p{margin:8px 0 16px;max-width:78ch;line-height:1.9}
.sn-choice a{display:inline-flex;align-items:center;min-height:44px;margin-inline-end:20px;color:var(--cyan);text-decoration:underline;text-underline-offset:4px}
.sn-choice button{min-height:44px;padding:6px 16px;font:inherit;color:inherit;cursor:pointer;background:transparent;border:1px solid var(--line);border-radius:24px}
.sn-choice button[aria-pressed=true]{color:var(--cyan);border-color:currentColor;box-shadow:inset 0 0 0 1px currentColor}
.sn-choice :focus-visible{outline:2px solid currentColor;outline-offset:3px}
.sn-choice-times:not([hidden]){display:flex;flex-wrap:wrap;gap:8px}
.sn-choice-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,210px),1fr));gap:10px;margin:16px 0 4px}
.sn-choice-grid>div{border:1px solid var(--line);border-radius:12px;padding:14px;font-size:14px}
.sn-choice-grid strong{font-variant-numeric:tabular-nums;margin-inline-start:6px}
.sn-choice-grid [data-sn-period]{margin-top:8px}
.sn-choice [hidden]{display:none!important}
@media(prefers-reduced-motion:no-preference){.sn-choice button{transition:border-color .15s,box-shadow .15s}.sn-choice button:hover{border-color:currentColor}}
</style>
@if($choiceGpu)
<script>
(function(){
  const controls = document.querySelector('.sn-choice-times');
  if (!controls) return;
  const items = controls.parentElement.querySelectorAll('[data-sn-period]');
  function select(hours) {
    controls.querySelectorAll('button').forEach(button => button.setAttribute('aria-pressed',String(button.dataset.snHours === hours)));
    items.forEach(item => {item.hidden = item.dataset.snPeriod !== hours;});
  }
  controls.addEventListener('click',event => {
    const button = event.target.closest('[data-sn-hours]');
    if (button) select(button.dataset.snHours);
  });
  select('2');
  controls.hidden = false;
})();
</script>
@endif
@endif
