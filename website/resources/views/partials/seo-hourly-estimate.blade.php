{{-- Estimate from the same currently available starting plan as the headline. --}}
@if(($fromHourlyRaw ?? 0) > 0 && $fromHourly && ($isFa || cloud_eur_rate() > 0))
@php
  $seoEstimate = lc([
    'fa' => ['t' => 'هزینهٔ سرور ساعتی برای یک کار کوتاه چقدر است؟', 'd' => 'نمونه‌های زیر با نرخ فعلیِ ارزان‌ترین پلن قابل سفارش محاسبه می‌شوند. مشخصات و مکان آن پلن را در فروشگاه بررسی کنید؛ نرخ پلن انتخابی شما ممکن است بیشتر باشد.', 'duration' => 'مدت استفاده', 'cost' => 'برآورد هزینه از', 'hour' => 'ساعت', 'note' => 'این جدول برآورد است و شامل افزونه‌ها نیست؛ اعتبار لازم برای شروع با هزینهٔ نهایی یکسان نیست. خاموش‌کردن VPS، رزرو منابع را پایان نمی‌دهد؛ برای پایان صورتحساب، سرور را حذف کنید. نرخ نهایی و شرایط جاری هنگام سفارش نمایش داده می‌شوند.', 'rates' => 'مقایسهٔ نرخ‌ها و مکان‌های موجود', 'gpu' => 'برای کارهای گرافیکی، سرور GPU ساعتی را بررسی کنید'],
    'en' => ['t' => 'How much does an hourly VPS cost for a short job?', 'd' => 'These examples use the current rate of the cheapest orderable plan. Check its specifications and location in the store; your chosen plan may cost more.', 'duration' => 'Usage duration', 'cost' => 'Estimated cost from', 'hour' => 'hours', 'note' => 'This estimate excludes add-ons. Starting credit is different from the final cost. Turning a VPS off does not release its reserved resources; delete the server to end billing. The final rate and current conditions are shown when ordering.', 'rates' => 'Compare current rates and available locations', 'gpu' => 'For graphics workloads, explore hourly GPU servers'],
    'tr' => ['t' => 'Kısa bir iş için saatlik VPS ne kadar tutar?', 'd' => 'Bu örnekler sipariş edilebilir en ucuz planın güncel ücretiyle hesaplanır. Planın özelliklerini ve konumunu mağazada kontrol edin; seçtiğiniz plan daha pahalı olabilir.', 'duration' => 'Kullanım süresi', 'cost' => 'Tahmini başlangıç maliyeti', 'hour' => 'saat', 'note' => 'Bu tahmin ek hizmetleri içermez. Başlangıç bakiyesi ile nihai maliyet farklıdır. VPS’yi kapatmak ayrılan kaynakları serbest bırakmaz; faturalandırmayı bitirmek için sunucuyu silin. Nihai ücret ve güncel koşullar sipariş sırasında gösterilir.', 'rates' => 'Güncel ücretleri ve mevcut konumları karşılaştırın', 'gpu' => 'Grafik işleri için saatlik GPU sunucularını inceleyin'],
    'ru' => ['t' => 'Сколько стоит почасовой VPS для короткой задачи?', 'd' => 'Примеры рассчитаны по текущей цене самого дешёвого доступного для заказа тарифа. Проверьте его характеристики и локацию в магазине; выбранный вами тариф может стоить дороже.', 'duration' => 'Длительность использования', 'cost' => 'Ориентировочная стоимость от', 'hour' => 'ч', 'note' => 'Оценка не включает дополнительные услуги. Стартовый баланс не равен итоговой стоимости. Выключение VPS не освобождает зарезервированные ресурсы; чтобы остановить начисления, удалите сервер. Итоговая цена и текущие условия показываются при заказе.', 'rates' => 'Сравнить текущие цены и доступные локации', 'gpu' => 'Для графических задач посмотрите почасовые GPU-серверы'],
    'az' => ['t' => 'Qısa iş üçün saatlıq VPS nə qədərə başa gəlir?', 'd' => 'Bu nümunələr sifariş edilə bilən ən ucuz planın cari qiyməti ilə hesablanıb. Onun xüsusiyyətlərini və məkanını mağazada yoxlayın; seçdiyiniz plan daha baha ola bilər.', 'duration' => 'İstifadə müddəti', 'cost' => 'Təxmini xərc, başlayaraq', 'hour' => 'saat', 'note' => 'Bu təxmin əlavə xidmətləri əhatə etmir. Başlanğıc balans yekun xərclə eyni deyil. VPS-i söndürmək rezerv edilmiş resursları azad etmir; ödənişi bitirmək üçün serveri silin. Yekun qiymət və cari şərtlər sifariş zamanı göstərilir.', 'rates' => 'Cari qiymətləri və mövcud məkanları müqayisə edin', 'gpu' => 'Qrafik işlər üçün saatlıq GPU serverlərinə baxın'],
    'fr' => ['t' => 'Combien coûte un VPS à l’heure pour une tâche courte ?', 'd' => 'Ces exemples utilisent le tarif actuel de l’offre la moins chère disponible à la commande. Vérifiez ses caractéristiques et son emplacement dans la boutique ; l’offre que vous choisirez peut coûter plus cher.', 'duration' => 'Durée d’utilisation', 'cost' => 'Coût estimé à partir de', 'hour' => 'heures', 'note' => 'Cette estimation n’inclut pas les options. Le crédit de départ est différent du coût final. Éteindre un VPS ne libère pas les ressources réservées ; supprimez le serveur pour arrêter la facturation. Le tarif final et les conditions en vigueur sont affichés lors de la commande.', 'rates' => 'Comparer les tarifs actuels et les emplacements disponibles', 'gpu' => 'Pour les traitements graphiques, découvrez les serveurs GPU à l’heure'],
    'ar' => ['t' => 'كم تكلّف خادم VPS بالساعة لمهمة قصيرة؟', 'd' => 'تعتمد هذه الأمثلة على السعر الحالي لأرخص خطة متاحة للطلب. راجع مواصفاتها وموقعها في المتجر؛ فقد تكون الخطة التي تختارها أعلى سعرًا.', 'duration' => 'مدة الاستخدام', 'cost' => 'التكلفة التقديرية ابتداءً من', 'hour' => 'ساعة', 'note' => 'لا يشمل هذا التقدير الإضافات. الرصيد اللازم للبدء يختلف عن التكلفة النهائية. إيقاف تشغيل الخادم لا يحرّر الموارد المحجوزة؛ احذف الخادم لإنهاء الفوترة. يظهر السعر النهائي والشروط الحالية عند الطلب.', 'rates' => 'قارن الأسعار الحالية والمواقع المتاحة', 'gpu' => 'لأعمال الرسوميات، استعرض خوادم GPU بالساعة'],
  ]);
@endphp
<section class="section hv-sec" id="cost-examples">
  <div class="container">
    <div class="hv-sec-h"><h2>{{ $seoEstimate['t'] }}</h2><p>{{ $seoEstimate['d'] }}</p></div>
    <div class="hv-table-wrap">
      <table class="hv-table">
        <thead><tr><th scope="col">{{ $seoEstimate['duration'] }}</th><th scope="col">{{ $seoEstimate['cost'] }}</th></tr></thead>
        <tbody>
        @foreach(($costExamples ?? []) as $seoHours => $seoAmount)
          <tr><th scope="row">{{ $isFa ? fa_num($seoHours) : $seoHours }} {{ $seoEstimate['hour'] }}</th><td>{{ $seoAmount }}</td></tr>
        @endforeach
        </tbody>
      </table>
    </div>
    <p class="seo-cost-note">{{ $seoEstimate['note'] }}</p>
    <div class="hv-cross"><a href="#rates">{{ $seoEstimate['rates'] }}</a><a href="{{ lroute('gpu') }}">{{ $seoEstimate['gpu'] }}</a></div>
  </div>
</section>
@endif
