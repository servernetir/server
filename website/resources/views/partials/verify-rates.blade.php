@php
$vrCopy=[
'en'=>['Pay per successful verification','Destination','One price is held for up to 3 minutes. Only a successful verification is charged. Failed or expired codes cost you nothing.','Estimates in toman (IRT) with EUR equivalents. Country and channel approval required. Sending is currently unavailable.','Germany','France','United Kingdom','Italy','Available balance','Top up wallet','Recent verifications','Price on request'],
'tr'=>['Başarılı doğrulama başına ödeme','Hedef ülke','Ücret en fazla 3 dakika bloke edilir. Yalnızca başarılı doğrulamada kesilir. Başarısız veya süresi dolan kodlar ücretsizdir.','Tahmini tutarlar tümen (IRT) ve avro karşılığıdır. Ülke ve kanal onayı gerekir. Gönderim şu anda kapalıdır.','Almanya','Fransa','Birleşik Krallık','İtalya','Kullanılabilir bakiye','Bakiye yükle','Son doğrulamalar','Fiyat isteyin'],
'az'=>['Uğurlu təsdiq üçün ödəniş','Ölkə','Məbləğ 3 dəqiqəyədək saxlanılır. Yalnız uğurlu təsdiqə görə tutulur. Uğursuz və vaxtı bitmiş kodlar pulsuzdur.','Təxmini qiymətlər tümən (IRT) və avro ekvivalenti ilə göstərilir. Ölkə və kanal təsdiqi tələb olunur. Göndəriş hazırda bağlıdır.','Almaniya','Fransa','Böyük Britaniya','İtaliya','Mövcud balans','Balansı artır','Son təsdiqlər','Qiymət sorğusu'],
'fr'=>['Paiement par vérification réussie','Destination','Le montant est réservé pendant 3 minutes au maximum. Seules les vérifications réussies sont facturées. Aucun frais en cas d’échec ou d’expiration.','Estimations en tomans (IRT) et équivalent en euros. Pays et canal soumis à validation. Envoi actuellement indisponible.','Allemagne','France','Royaume-Uni','Italie','Solde disponible','Recharger le compte','Dernières vérifications','Sur devis'],
'ru'=>['Оплата за успешную проверку','Страна','Сумма резервируется на срок до 3 минут. Списание только при успешной проверке. Ошибочные и просроченные коды бесплатны.','Оценка в туманах (IRT) с эквивалентом в евро. Страна и канал требуют одобрения. Отправка пока недоступна.','Германия','Франция','Великобритания','Италия','Доступный баланс','Пополнить баланс','Последние проверки','Цена по запросу'],
'ar'=>['الدفع لكل تحقق ناجح','الوجهة','يُحجز المبلغ لمدة تصل إلى ٣ دقائق. يُخصم فقط عند نجاح التحقق. لا تُفرض رسوم عند الفشل أو انتهاء الصلاحية.','تقديرات بالتومان (IRT) وما يعادله باليورو. يلزم اعتماد البلد والقناة. الإرسال غير متاح حاليًا.','ألمانيا','فرنسا','المملكة المتحدة','إيطاليا','الرصيد المتاح','شحن المحفظة','آخر عمليات التحقق','اطلب عرض سعر'],
];
$vt=$vrCopy[$vl];
$prices=app(\App\Services\Messaging\VerifyRates::class)->display();
$buyer=request()->routeIs('en.account.identity','tr.account.identity') ? auth('customer')->user() : null;
@endphp
<section class="snv-price" id="verify-pricing" style="display:block">
<h2>{{ $vt[0] }}</h2>
<p>{{ $vt[2] }}</p>
@if($buyer)
<div style="display:flex;align-items:center;justify-content:space-between;gap:14px;flex-wrap:wrap;margin-block:16px">
<strong>{{ $vt[8] }} · <bdi>{{ number_format(app(\App\Services\Finance\Wallet::class)->availableOf($buyer->id)) }} IRT</bdi></strong>
<a href="{{ lroute('account.topup') }}">{{ $vt[9] }} ↗</a>
</div>
@endif
@if($prices)
<div style="overflow:auto;margin-block:20px">
<table style="width:100%;text-align:start;font-variant-numeric:tabular-nums;border-collapse:collapse;line-height:1.75">
<thead><tr>@foreach([$vt[1],'SMS','WhatsApp'] as $label)<th style="padding:10px;text-align:start">{{ $label }}</th>@endforeach</tr></thead>
<tbody>
@foreach($prices as $iso=>$row)
<tr style="border-top:1px solid var(--line)">
<th scope="row" style="padding:10px;text-align:start">{{ $vt[4+$loop->index] }} <small>{{ $iso }}</small></th>
@foreach($row as $offer)
<td style="padding:10px"><bdi>{{ number_format($offer['amount']) }} IRT</bdi><br><small dir="ltr">≈ €{{ $offer['eur'] }}</small></td>
@endforeach
</tr>
@endforeach
</tbody>
</table>
</div>
@else
<p>{{ $vt[11] }}</p>
@endif
<p>{{ $vt[3] }}</p>
@if($buyer)
@php($recent=\App\Models\VerifyChallenge::where('customer_id',$buyer->id)->latest('id')->limit(10)->get())
@if($recent->isNotEmpty())
<h2>{{ $vt[10] }}</h2>
@foreach($recent as $item)
@php($summary=app(\App\Services\Messaging\VerifyBilling::class)->receipt($item))
<p dir="ltr">{{ $item->created_at }} UTC · {{ $item->channel }} · {{ $summary['status'] }} · {{ number_format($summary['charged']) }} IRT</p>
@endforeach
@endif
@endif
</section>
