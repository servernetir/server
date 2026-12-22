@php
$rowsByLocale = [
'fa' => ["هزینهٔ هر تصویر قابل استفاده چقدر است؟","اگر ۲ ساعت اجارهٔ GPU با احتساب زمان آماده‌سازی، ۴۰ تصویر قابل استفاده بدهد، سهم اجاره برای هر تصویر یک‌بیستم نرخ ساعتی است. برای مقایسهٔ دو کارت، مدل، وضوح و تعداد مراحل را ثابت نگه دارید.","برای ۱۰۰۰ درخواست API چند توکن لازم است؟","با میانگین ۸۰۰ توکن ورودی و ۲۰۰ توکن خروجی، ۱۰۰۰ درخواست به ۰٫۸ میلیون توکن ورودی و ۰٫۲ میلیون توکن خروجی می‌رسد. هر مقدار را در نرخ جداگانهٔ هر میلیون توکن ضرب کنید و دو هزینه را جمع بزنید.","برای ۵ محیط آزمایشی چند ساعت سرور لازم است؟","اگر هر ۵ سرور هم‌اندازه هم‌زمان ۳ ساعت قابل‌صورتحساب فعال باشند، هزینهٔ پردازش برابر ۱۵ برابر نرخ ساعتی یک سرور است. هزینه‌های جداگانهٔ احتمالی دیسک، IP و ترافیک را هم بررسی کنید.","اجاره GPU","تعرفه API","سرور ساعتی"],
'en' => ["What does one usable image cost?","If two billed GPU hours including setup yield 40 usable images, rental per image is one twentieth of the hourly rate. Compare cards with the same model, resolution and step count.","How many tokens do 1,000 API requests use?","At an average of 800 input and 200 output tokens per request, the batch uses 0.8 million input and 0.2 million output tokens. Multiply each by its own price per million and add the two costs.","How many VPS hours do five test environments use?","Five identical servers running in parallel for three billable hours each cost 15 times one server’s hourly compute rate. Check whether storage, IP addresses and traffic are billed separately.","GPU rental","API pricing","Hourly VPS"],
'tr' => ["Kullanılabilir bir görselin maliyeti nedir?","Kurulum dahil 2 saatlik GPU kiralamasından 40 kullanılabilir görsel çıkarsa görsel başına kira, saatlik ücretin yirmide biridir. Kartları aynı model, çözünürlük ve adım sayısıyla karşılaştırın.","1.000 API isteği kaç token tüketir?","İstek başına ortalama 800 giriş ve 200 çıkış tokenı kullanılırsa toplam tüketim 0,8 milyon giriş ve 0,2 milyon çıkış tokenıdır. Her miktarı ilgili milyon token fiyatıyla çarpıp sonuçları toplayın.","Beş test ortamı kaç VPS saati tüketir?","Aynı özellikte beş sunucu paralel olarak üçer saat ücretlendirilirse işlem maliyeti tek sunucunun saatlik ücretinin 15 katıdır. Disk, IP ve trafiğin ayrıca ücretlendirilip ücretlendirilmediğini kontrol edin.","GPU kiralama","API fiyatları","Saatlik VPS"],
'fr' => ["Combien coûte une image exploitable ?","Si deux heures de location GPU, préparation comprise, donnent 40 images exploitables, la location par image revient à un vingtième du tarif horaire. Comparez les cartes à modèle, résolution et nombre d’étapes identiques.","Combien de jetons pour 1 000 requêtes API ?","Avec en moyenne 800 jetons en entrée et 200 en sortie par requête, le lot consomme 0,8 million en entrée et 0,2 million en sortie. Multipliez chaque quantité par son tarif au million et additionnez les deux montants.","Combien d’heures de VPS pour cinq environnements de test ?","Cinq serveurs identiques utilisés en parallèle pendant trois heures facturées chacun coûtent 15 fois le tarif horaire de calcul d’un serveur. Vérifiez les éventuels frais de stockage, d’adresse IP et de trafic.","Location GPU","Tarifs API","VPS à l’heure"],
'az' => ["Bir yararlı şəklin xərci nə qədərdir?","Hazırlıq daxil olmaqla 2 saatlıq GPU icarəsi ilə 40 yararlı şəkil alınırsa, hər şəklin icarə xərci saatlıq tarifin iyirmidə biridir. Kartları eyni model, təsvir ölçüsü və addım sayı ilə müqayisə edin.","1 000 API sorğusu neçə token sərf edir?","Hər sorğu orta hesabla 800 giriş və 200 çıxış tokeni sərf edirsə, cəmi 0,8 milyon giriş və 0,2 milyon çıxış tokeni işlənir. Hər miqdarı bir milyon token üçün müvafiq tarifə vurun və nəticələri toplayın.","Beş sınaq mühiti üçün neçə VPS saatı lazımdır?","Eyni xüsusiyyətli beş server paralel işləyib hər biri üçün üç saat hesablanarsa, hesablama xərci bir serverin saatlıq tarifinin 15 mislidir. Disk, IP və trafik üçün əlavə ödənişləri yoxlayın.","GPU icarəsi","API qiymətləri","Saatlıq VPS"],
'ru' => ["Сколько стоит одно пригодное изображение?","Если за два оплаченных часа аренды GPU с учётом настройки получилось 40 пригодных изображений, аренда на одно изображение стоит одну двадцатую часового тарифа. Сравнивайте карты при одинаковых модели, разрешении и числе шагов.","Сколько токенов нужно для 1 000 запросов к API?","При среднем расходе 800 входных и 200 выходных токенов на запрос потребуется 0,8 млн входных и 0,2 млн выходных токенов. Умножьте каждое число на соответствующий тариф за миллион и сложите суммы.","Сколько часов VPS нужно для пяти тестовых сред?","Если пять одинаковых серверов работают параллельно по три оплачиваемых часа, стоимость вычислений равна 15 часовым ставкам одного сервера. Проверьте, оплачиваются ли отдельно диски, IP-адреса и трафик.","Аренда GPU","Тарифы API","Почасовой VPS"],
'ar' => ["كم تبلغ تكلفة الصورة الصالحة للاستخدام؟","إذا حصلت على ٤٠ صورة صالحة للاستخدام خلال ساعتين مدفوعتين من استئجار GPU بما فيهما وقت الإعداد، فإن حصة الصورة من الإيجار تساوي سعر الساعة مقسومًا على ٢٠. ثبّت النموذج والدقة وعدد الخطوات عند مقارنة البطاقات.","كم رمزًا تستهلك ألف مطالبة عبر API؟","إذا استهلك كل طلب في المتوسط ٨٠٠ رمز إدخال و٢٠٠ رمز إخراج، فالمجموع ٠٫٨ مليون رمز إدخال و٠٫٢ مليون رمز إخراج. اضرب كل كمية في سعر المليون الخاص بها ثم اجمع التكلفتين.","كم ساعة VPS تحتاج لخمس بيئات اختبار؟","إذا شغّلت خمسة خوادم متماثلة بالتوازي لثلاث ساعات مدفوعة لكل منها، فتكلفة الحوسبة تساوي ١٥ ضعف سعر الساعة لخادم واحد. تحقّق من أي رسوم منفصلة للتخزين وعناوين IP وحركة البيانات.","استئجار GPU","أسعار API","خادم VPS بالساعة"],
];
$paths = ['gpu','ai','vps/hourly'];
$path = trim(request()->getPathInfo(), '/');
$lang = explode('/', $path)[0];
$prefix = isset($rowsByLocale[$lang]) ? $lang.'/' : '';
$row = $rowsByLocale[$prefix ? $lang : 'fa'];
$i = array_search(substr($path, strlen($prefix)), $paths, true);
@endphp
@if($i !== false)
<section id="sn-benchmark" aria-labelledby="sn-example-heading" style="max-width:68rem;margin:2rem auto;padding:clamp(1rem,3vw,2rem);line-height:1.85;border-block-start:1px solid #8797ab55">
<h2 id="sn-example-heading" style="font-size:clamp(1.15rem,2vw,1.55rem)">{{ $row[2*$i] }}</h2>
<p style="max-width:78ch;margin-block:1em">{{ $row[2*$i+1] }}</p>
<div style="display:flex;flex-wrap:wrap;gap:1.5rem">
@php
$calcSlug = ['comfyui-gpu-cost','ai-token-cost','vps-hourly-vs-monthly'][$i];
$calcName = config('webtools.categories.convert.tools.'.$calcSlug.'.'.($prefix ? $lang : 'fa').'.t');
@endphp
@if($calcName)
<a class="btn btn-primary" href="/{{ $prefix.'webtools/'.$calcSlug }}">{{ $calcName }}</a>
@endif
@foreach($paths as $n => $slug)
@if($n !== $i)
<a style="text-decoration:underline;text-underline-offset:.25em" href="/{{ $prefix.$slug }}">{{ $row[6+$n] }}</a>
@endif
@endforeach
</div>
</section>
@endif
