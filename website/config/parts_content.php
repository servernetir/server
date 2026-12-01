<?php

/*
|--------------------------------------------------------------------------
| محتوای اختصاصیِ هر دستهٔ فروشگاهِ قطعات
|--------------------------------------------------------------------------
|
| 🔴 چرا این فایل وجود دارد:
|
| نسخهٔ اولِ صفحاتِ دسته، همگی یک پاراگرافِ معرفیِ یکسان داشتند — ۹ دسته × ۳
| زبان = **۲۷ صفحه با متنِ کاملاً یکسان**. گوگل این را محتوای تکراری می‌بیند و
| در بهترین حالت یکی را نگه می‌دارد و بقیه را کنار می‌گذارد. یعنی هشت دسته از
| نُه دسته عملاً از نتایج حذف می‌شدند، بی‌آنکه چیزی خطا بدهد.
|
| ⚠️ هر دسته باید متنِ **خودش** را داشته باشد؛ نه صرفاً برای سئو، بلکه چون
| چیزی که خریدارِ پردازنده باید بداند با چیزی که خریدارِ منبعِ تغذیه باید بداند
| اصلاً یکی نیست. متنِ عمومی به هیچ‌کدام کمک نمی‌کند.
|
| ═══ ساختار ═══
|
| meta   → توضیحِ متای یکتا (۱۲۰ تا ۱۶۰ کاراکتر)
| intro  → دو-سه جملهٔ بالای صفحه
| guide  → بخش‌های راهنمای خرید: [h => عنوان، p => متن]
| faq    → پرسش‌های واقعیِ خریدار: [q, a] — با schema.org FAQPage منتشر می‌شود
|
| ⚠️ FAQ فقط پرسشی را بیاورد که پاسخش در همین صفحه **واقعاً** هست. پرسشِ
| تزئینی برای schema، هم کاربر را گمراه می‌کند هم ریسکِ جریمهٔ structured data
| دارد.
*/

return [

    // ═══════════════════════════════ CPU ═══════════════════════════════
    'cpu' => [
        'meta' => [
            'fa' => 'خرید پردازندهٔ سرور HPE ProLiant نسل ۸ تا ۱۲ — Xeon E5-2600 v2/v3/v4، Xeon Scalable و Xeon 6 با مشخصات کامل، سازگاری اعلام‌شده و مقایسهٔ آنلاین.',
            'en' => 'Buy HPE ProLiant Gen8–Gen12 server processors: Xeon E5-2600 v2/v3/v4, Xeon Scalable and Xeon 6, with full specifications, stated compatibility and side-by-side comparison.',
            'tr' => 'HPE ProLiant Gen8–Gen12 sunucu işlemcileri: Xeon E5-2600 v2/v3/v4, Xeon Scalable ve Xeon 6 — tam özellikler, uyumluluk bilgisi ve karşılaştırma.',
            'ru' => 'Купить серверные процессоры HPE ProLiant Gen8–Gen12: Xeon E5-2600 v2/v3/v4, Xeon Scalable и Xeon 6 с полными характеристиками, указанием совместимости и сравнением.',
            'az' => 'HPE ProLiant Gen8–Gen12 server prosessorları alın: Xeon E5-2600 v2/v3/v4, Xeon Scalable və Xeon 6 — tam texniki göstəricilər, uyğunluq məlumatları və yanaşı müqayisə ilə.',
            'fr' => 'Achetez des processeurs serveur HPE ProLiant Gen8–Gen12 : Xeon E5-2600 v2/v3/v4, Xeon Scalable et Xeon 6, avec caractéristiques complètes, compatibilité indiquée et comparaison côte à côte.',
            'ar' => 'اشترِ معالجات خوادم HPE ProLiant Gen8–Gen12: معالجات Xeon E5-2600 v2/v3/v4 وXeon Scalable وXeon 6، مع المواصفات الكاملة والتوافق المحدد والمقارنة جنباً إلى جنب.',
        ],
        'intro' => [
            'fa' => 'پردازندهٔ سرور با پردازندهٔ دسکتاپ فرق دارد: کانال‌های حافظهٔ بیشتر، پشتیبانی از ECC و امکان کارکردن دو پردازنده روی یک مادربرد. این‌جا همهٔ Xeonهایی که روی نسل‌های ۸ تا ۱۲ ProLiant می‌نشینند فهرست شده‌اند، هرکدام با سوکت، هسته، فرکانس پایه و توربو، کش و توان مصرفی.',
            'en' => 'A server processor is not a desktop one: more memory channels, ECC support, and the ability to run two sockets on one board. Listed here is every Xeon that fits ProLiant Gen8 through Gen12, each with its socket, core count, base and turbo clocks, cache and power draw.',
            'tr' => 'Sunucu işlemcisi masaüstü işlemcisinden farklıdır: daha fazla bellek kanalı, ECC desteği ve tek anakartta iki soket çalıştırabilme. Burada ProLiant Gen8–Gen12 ile uyumlu her Xeon listelenir; soketi, çekirdek sayısı, temel ve turbo hızı, önbelleği ve güç tüketimiyle.',
            'ru' => 'Серверный процессор отличается от настольного: больше каналов памяти, поддержка ECC и возможность работы двух процессорных разъёмов на одной плате. Здесь перечислены все Xeon, подходящие для ProLiant от Gen8 до Gen12, с указанием разъёма, числа ядер, базовой и турбочастоты, кэша и энергопотребления.',
            'az' => 'Server prosessoru masaüstü prosessordan fərqlənir: daha çox yaddaş kanalı, ECC dəstəyi və bir platada iki prosessor yuvasının işləməsi imkanı. Burada ProLiant Gen8-dən Gen12-yə qədər uyğun gələn bütün Xeon prosessorları yuva növü, nüvə sayı, baza və turbo tezliyi, keş və enerji sərfiyyatı ilə göstərilib.',
            'fr' => 'Un processeur serveur diffère de celui d’un PC : davantage de canaux mémoire, prise en charge de l’ECC et possibilité d’utiliser deux sockets sur une même carte mère. Vous trouverez ici tous les Xeon compatibles avec les ProLiant de Gen8 à Gen12, avec leur socket, nombre de cœurs, fréquences de base et turbo, cache et consommation électrique.',
            'ar' => 'يختلف معالج الخادم عن معالج الحاسوب المكتبي: قنوات ذاكرة أكثر، ودعم ECC، وإمكانية تشغيل مقبسين على لوحة واحدة. تجد هنا كل معالجات Xeon المتوافقة مع ProLiant من Gen8 إلى Gen12، مع تحديد المقبس وعدد الأنوية والتردد الأساسي والمعزز والذاكرة المؤقتة واستهلاك الطاقة.',
        ],
        'guide' => [
            [
                'h' => ['fa' => 'اول سوکت، بعد هسته', 'en' => 'Socket first, cores second', 'tr' => 'Önce soket, sonra çekirdek', 'ru' => 'Сначала разъём, затем ядра', 'az' => 'Əvvəl yuva, sonra nüvələr', 'fr' => 'Le socket d’abord, les cœurs ensuite', 'ar' => 'المقبس أولاً، ثم الأنوية'],
                'p' => [
                    'fa' => 'پرتکرارترین اشتباه خرید این است که خریدار پردازنده‌ای با هستهٔ بیشتر انتخاب می‌کند بدون آنکه سوکت را چک کند. Gen8 سوکت LGA2011 دارد، Gen9 سوکت LGA2011-3، Gen10 سوکت LGA3647 و Gen11 سوکت LGA4677. این چهار سوکت هیچ سازگاری‌ای با هم ندارند — نه اینکه کند کار کنند؛ اصلاً روی هم نمی‌نشینند. فهرست سازگاری روی هر محصول همین را می‌گوید.',
                    'en' => 'The most common buying mistake is picking a processor with more cores without checking the socket. Gen8 uses LGA2011, Gen9 LGA2011-3, Gen10 LGA3647 and Gen11 LGA4677. These four are not cross-compatible in any degree — it is not that they run slowly; they do not physically fit. The compatibility list on each product states exactly this.',
                    'tr' => 'En sık yapılan satın alma hatası, soketi kontrol etmeden daha çok çekirdekli bir işlemci seçmektir. Gen8 LGA2011, Gen9 LGA2011-3, Gen10 LGA3647 ve Gen11 LGA4677 kullanır. Bu dördü hiçbir şekilde uyumlu değildir — yavaş çalışmazlar; fiziksel olarak oturmazlar. Her üründeki uyumluluk listesi tam olarak bunu söyler.',
                    'ru' => 'Самая частая ошибка при покупке — выбрать процессор с большим количеством ядер, не проверив разъём. Gen8 использует LGA2011, Gen9 — LGA2011-3, Gen10 — LGA3647, а Gen11 — LGA4677. Эти четыре разъёма совершенно несовместимы: дело не в низкой производительности, а в том, что процессоры физически не подходят. Именно это указано в списке совместимости каждого товара.',
                    'az' => 'Alış zamanı ən çox rast gəlinən səhv yuvasını yoxlamadan daha çox nüvəli prosessor seçməkdir. Gen8 LGA2011, Gen9 LGA2011-3, Gen10 LGA3647, Gen11 isə LGA4677 istifadə edir. Bu dörd yuva heç bir şəkildə qarşılıqlı uyğun deyil — məsələ yavaş işləməsində deyil, fiziki olaraq yerinə oturmamasındadır. Hər məhsulun uyğunluq siyahısı məhz bunu göstərir.',
                    'fr' => 'L’erreur d’achat la plus fréquente consiste à choisir un processeur avec davantage de cœurs sans vérifier le socket. Gen8 utilise LGA2011, Gen9 LGA2011-3, Gen10 LGA3647 et Gen11 LGA4677. Ces quatre sockets sont totalement incompatibles entre eux : les processeurs ne tournent pas simplement plus lentement, ils ne rentrent pas physiquement. C’est exactement ce qu’indique la liste de compatibilité de chaque produit.',
                    'ar' => 'أكثر أخطاء الشراء شيوعاً اختيار معالج بعدد أنوية أكبر دون التحقق من المقبس. يستخدم Gen8 مقبس LGA2011، وGen9 مقبس LGA2011-3، وGen10 مقبس LGA3647، وGen11 مقبس LGA4677. لا تتوافق هذه المقابس الأربعة فيما بينها إطلاقاً؛ ليست المشكلة في بطء التشغيل، بل في تعذر تركيب المعالج فعلياً. وتوضح قائمة التوافق لكل منتج ذلك بدقة.',
                ],
            ],
            [
                'h' => ['fa' => 'هستهٔ زیاد یا فرکانس بالا؟', 'en' => 'Many cores or high clock?', 'tr' => 'Çok çekirdek mi, yüksek hız mı?', 'ru' => 'Много ядер или высокая частота?', 'az' => 'Çox nüvə, yoxsa yüksək tezlik?', 'fr' => 'Beaucoup de cœurs ou une fréquence élevée ?', 'ar' => 'أنوية كثيرة أم تردد مرتفع؟'],
                'p' => [
                    'fa' => 'این تصمیم را بار کاری می‌گیرد، نه قیمت. مجازی‌سازی، کانتینر و میزبانی اشتراکی از هستهٔ بیشتر سود می‌برند چون کارها موازی‌اند. در مقابل، پایگاه دادهٔ تراکنشی، سرور بازی و نرم‌افزارهایی که لایسنسشان per-core حساب می‌شود، فرکانس بالا می‌خواهند؛ آن‌جا E5-2667 v4 با ۸ هستهٔ ۳٫۲ گیگاهرتزی از E5-2699 v4 با ۲۲ هستهٔ ۲٫۲ گیگاهرتزی بهتر جواب می‌دهد و ارزان‌تر هم هست.',
                    'en' => 'Workload decides this, not price. Virtualisation, containers and shared hosting benefit from more cores because the work is parallel. Transactional databases, game servers and anything licensed per core want clock speed instead: there an 8-core E5-2667 v4 at 3.2 GHz beats a 22-core E5-2699 v4 at 2.2 GHz, and costs less too.',
                    'tr' => 'Bu kararı fiyat değil iş yükü verir. Sanallaştırma, konteynerler ve paylaşımlı barındırma paralel çalıştığı için çok çekirdekten fayda görür. İşlem yoğun veritabanları, oyun sunucuları ve çekirdek başına lisanslanan yazılımlar ise hız ister: orada 3,2 GHz’lik 8 çekirdekli E5-2667 v4, 2,2 GHz’lik 22 çekirdekli E5-2699 v4’ü geçer ve daha ucuzdur.',
                    'ru' => 'Решает рабочая нагрузка, а не цена. Виртуализация, контейнеры и общий хостинг выигрывают от большего числа ядер благодаря параллельной работе. Транзакционным базам данных, игровым серверам и ПО с лицензированием по ядрам важнее частота: в таких случаях 8-ядерный E5-2667 v4 на 3,2 GHz превосходит 22-ядерный E5-2699 v4 на 2,2 GHz и при этом стоит дешевле.',
                    'az' => 'Bunu qiymət deyil, iş yükü müəyyən edir. Virtuallaşdırma, konteynerlər və paylaşılan hostinq paralel işlədikləri üçün daha çox nüvədən faydalanır. Tranzaksiya verilənlər bazaları, oyun serverləri və nüvə üzrə lisenziyalaşdırılan proqramlar üçün isə tezlik vacibdir: burada 3,2 GHz tezlikli 8 nüvəli E5-2667 v4, 2,2 GHz tezlikli 22 nüvəli E5-2699 v4-dən üstündür və daha ucuzdur.',
                    'fr' => 'C’est la charge de travail qui tranche, pas le prix. La virtualisation, les conteneurs et l’hébergement mutualisé bénéficient de davantage de cœurs grâce au traitement parallèle. Les bases de données transactionnelles, serveurs de jeux et logiciels facturés par cœur privilégient plutôt la fréquence : dans ces cas, un E5-2667 v4 à 8 cœurs et 3,2 GHz surpasse un E5-2699 v4 à 22 cœurs et 2,2 GHz, tout en coûtant moins cher.',
                    'ar' => 'عبء العمل هو ما يحدد الاختيار لا السعر. تستفيد المحاكاة الافتراضية والحاويات والاستضافة المشتركة من عدد أنوية أكبر لأن العمل يجري بالتوازي. أما قواعد البيانات المعاملاتية وخوادم الألعاب والبرمجيات المرخصة لكل نواة فتحتاج إلى تردد أعلى: في هذه الحالات يتفوق E5-2667 v4 ذو 8 أنوية بتردد 3.2 GHz على E5-2699 v4 ذي 22 نواة بتردد 2.2 GHz ويكلف أقل أيضاً.',
                ],
            ],
            [
                'h' => ['fa' => 'توان مصرفی را نادیده نگیرید', 'en' => 'Do not ignore TDP', 'tr' => 'TDP’yi göz ardı etmeyin', 'ru' => 'Не забывайте о TDP', 'az' => 'TDP-ni nəzərə alın', 'fr' => 'Ne négligez pas le TDP', 'ar' => 'لا تتجاهل قيمة TDP'],
                'p' => [
                    'fa' => 'هر پردازندهٔ بالای ۱۳۵ وات به هیت‌سینک پرکارایی و کیت فن نیاز دارد. اگر با هیت‌سینک استاندارد نصبش کنید، سرور بالا می‌آید و کار می‌کند و هیچ خطایی نمی‌دهد — فقط زیر بار سنگین فرکانسش را پایین می‌آورد. یعنی برای کارایی‌ای پول داده‌اید که هرگز نمی‌گیرید. در پیکربندی دو پردازنده‌ای هم توان مصرفی دو برابر می‌شود و ممکن است منبع تغذیهٔ بزرگ‌تری لازم شود.',
                    'en' => 'Any processor above 135 W needs the high-performance heatsink and fan kit. Fit it with the standard heatsink and the server boots, runs and reports no error — it simply drops its clock under sustained load. You paid for performance you never receive. In a dual-socket build the draw doubles, and a larger power supply may become necessary.',
                    'tr' => '135 W üzerindeki her işlemci yüksek performanslı soğutucu ve fan kiti ister. Standart soğutucuyla takarsanız sunucu açılır, çalışır ve hata vermez — yalnızca sürekli yük altında hızını düşürür. Hiç almadığınız bir performans için ödeme yaptınız demektir. Çift soketli yapılandırmada tüketim ikiye katlanır ve daha büyük bir güç kaynağı gerekebilir.',
                    'ru' => 'Любому процессору мощностью свыше 135 W необходимы высокопроизводительный радиатор и комплект вентиляторов. Со стандартным радиатором сервер запустится, будет работать без ошибок, но при длительной нагрузке просто снизит частоту. Вы заплатили за производительность, которой не получите. В двухпроцессорной конфигурации потребление удваивается, поэтому может понадобиться более мощный блок питания.',
                    'az' => '135 W-dan yuxarı hər bir prosessor yüksək performanslı radiator və ventilyator dəsti tələb edir. Standart radiatorla server açılacaq, işləyəcək və xəta göstərməyəcək — sadəcə uzunmüddətli yük altında tezliyi aşağı salacaq. Ödəniş etdiyiniz performansı əldə etməyəcəksiniz. İki prosessorlu konfiqurasiyada enerji sərfiyyatı ikiqat artır və daha güclü enerji təchizatı bloku lazım ola bilər.',
                    'fr' => 'Tout processeur dépassant 135 W nécessite un dissipateur haute performance et un kit de ventilateurs. Avec le dissipateur standard, le serveur démarre, fonctionne et ne signale aucune erreur ; il réduit simplement sa fréquence sous une charge prolongée. Vous avez payé pour des performances que vous ne recevrez jamais. Dans une configuration à deux sockets, la consommation double et une alimentation plus puissante peut devenir nécessaire.',
                    'ar' => 'يتطلب أي معالج تزيد قدرته على 135 W مشتتاً حرارياً عالي الأداء ومجموعة مراوح. مع المشتت القياسي سيقلع الخادم ويعمل دون الإبلاغ عن خطأ، لكنه يخفض تردده تحت الحمل المستمر. وهكذا تدفع مقابل أداء لا تحصل عليه. وفي إعداد ثنائي المقبس يتضاعف استهلاك الطاقة وقد يصبح من الضروري استخدام مزود طاقة أقوى.',
                ],
            ],
            [
                'h' => ['fa' => 'دو پردازنده یعنی دو مدل یکسان', 'en' => 'Two sockets means two identical parts', 'tr' => 'İki soket, iki özdeş parça demektir', 'ru' => 'Два разъёма — два одинаковых процессора', 'az' => 'İki yuva — iki eyni prosessor', 'fr' => 'Deux sockets impliquent deux processeurs identiques', 'ar' => 'مقبسان يعنيان معالجين متطابقين'],
                'p' => [
                    'fa' => 'در پیکربندی دو سوکتی، هر دو پردازنده باید دقیقاً یک مدل باشند. سروری که یک E5-2650 v4 و یک E5-2680 v4 داشته باشد اصلاً بوت نمی‌شود. همچنین با پردازندهٔ دوم، نیمی از اسلات‌های حافظه فعال می‌شوند؛ اگر فقط یک پردازنده نصب باشد، ماژول‌های نشسته در بانک دوم اصلاً دیده نمی‌شوند.',
                    'en' => 'In a dual-socket build both processors must be exactly the same model. A server holding one E5-2650 v4 and one E5-2680 v4 will not post at all. The second processor also activates half the memory slots: with only one fitted, DIMMs seated in the second bank are simply not seen.',
                    'tr' => 'Çift soketli yapılandırmada her iki işlemci de tam olarak aynı model olmalıdır. Bir E5-2650 v4 ile bir E5-2680 v4 taşıyan sunucu hiç açılmaz. İkinci işlemci ayrıca bellek yuvalarının yarısını etkinleştirir: yalnızca biri takılıysa ikinci banktaki modüller hiç görülmez.',
                    'ru' => 'В двухпроцессорной конфигурации оба процессора должны быть строго одной модели. Сервер с одним E5-2650 v4 и одним E5-2680 v4 вообще не пройдёт самотестирование при запуске. Второй процессор также активирует половину слотов памяти: если установлен только один, модули DIMM во втором банке просто не распознаются.',
                    'az' => 'İki prosessorlu konfiqurasiyada hər iki prosessor tam eyni model olmalıdır. Bir E5-2650 v4 və bir E5-2680 v4 quraşdırılmış server açılışda ilkin yoxlamadan keçməyəcək. İkinci prosessor həm də yaddaş yuvalarının yarısını aktivləşdirir: yalnız biri quraşdırılıbsa, ikinci bankdakı DIMM modulları görünməyəcək.',
                    'fr' => 'Dans une configuration à deux sockets, les deux processeurs doivent être exactement du même modèle. Un serveur équipé d’un E5-2650 v4 et d’un E5-2680 v4 n’effectuera même pas son autotest de démarrage. Le deuxième processeur active aussi la moitié des emplacements mémoire : si un seul est installé, les modules DIMM placés dans la seconde banque ne sont tout simplement pas détectés.',
                    'ar' => 'في إعداد ثنائي المقبس يجب أن يكون المعالجان من الطراز نفسه تماماً. لن يجتاز خادم يحتوي على E5-2650 v4 وآخر E5-2680 v4 اختبار بدء التشغيل مطلقاً. كما ينشط المعالج الثاني نصف فتحات الذاكرة؛ وعند تركيب معالج واحد فقط لن يتعرف النظام على وحدات DIMM الموجودة في البنك الثاني.',
                ],
            ],
        ],
        'faq' => [
            [
                'q' => ['fa' => 'آیا پردازندهٔ Gen9 روی سرور Gen10 کار می‌کند؟', 'en' => 'Will a Gen9 processor work in a Gen10 server?', 'tr' => 'Gen9 işlemci Gen10 sunucuda çalışır mı?', 'ru' => 'Будет ли процессор Gen9 работать в сервере Gen10?', 'az' => 'Gen9 prosessoru Gen10 serverində işləyərmi?', 'fr' => 'Un processeur Gen9 fonctionne-t-il dans un serveur Gen10 ?', 'ar' => 'هل يعمل معالج Gen9 في خادم Gen10؟'],
                'a' => [
                    'fa' => 'نه. Gen9 از خانوادهٔ Xeon E5-2600 v3/v4 با سوکت LGA2011-3 استفاده می‌کند و Gen10 از Xeon Scalable با سوکت LGA3647. این دو نه از نظر فیزیکی روی هم می‌نشینند نه از نظر برقی سازگارند. برای ارتقا از Gen9 به Gen10 باید مادربرد، پردازنده و حافظه هر سه عوض شوند — که در عمل یعنی خرید سرور دیگر.',
                    'en' => 'No. Gen9 uses the Xeon E5-2600 v3/v4 family on socket LGA2011-3; Gen10 uses Xeon Scalable on LGA3647. They are neither physically nor electrically compatible. Moving from Gen9 to Gen10 means replacing the board, the processor and the memory — in practice, buying a different server.',
                    'tr' => 'Hayır. Gen9, LGA2011-3 soketinde Xeon E5-2600 v3/v4 ailesini; Gen10 ise LGA3647’de Xeon Scalable kullanır. Ne fiziksel ne de elektriksel olarak uyumludurlar. Gen9’dan Gen10’a geçmek anakart, işlemci ve belleğin üçünü birden değiştirmek demektir — pratikte başka bir sunucu almak.',
                    'ru' => 'Нет. Gen9 использует семейство Xeon E5-2600 v3/v4 с разъёмом LGA2011-3, а Gen10 — Xeon Scalable с LGA3647. Они несовместимы ни физически, ни электрически. Переход с Gen9 на Gen10 требует замены платы, процессора и памяти — фактически покупки другого сервера.',
                    'az' => 'Xeyr. Gen9 LGA2011-3 yuvasında Xeon E5-2600 v3/v4 ailəsindən, Gen10 isə LGA3647 yuvasında Xeon Scalable prosessorlarından istifadə edir. Bunlar nə fiziki, nə də elektrik baxımından uyğundur. Gen9-dan Gen10-a keçmək plata, prosessor və yaddaşın dəyişdirilməsini, praktikada isə başqa server alınmasını tələb edir.',
                    'fr' => 'Non. Gen9 utilise la famille Xeon E5-2600 v3/v4 sur socket LGA2011-3 ; Gen10 utilise Xeon Scalable sur LGA3647. Ils ne sont compatibles ni physiquement ni électriquement. Passer de Gen9 à Gen10 nécessite de remplacer la carte mère, le processeur et la mémoire, ce qui revient en pratique à acheter un autre serveur.',
                    'ar' => 'لا. يستخدم Gen9 عائلة Xeon E5-2600 v3/v4 بمقبس LGA2011-3؛ ويستخدم Gen10 معالجات Xeon Scalable بمقبس LGA3647. وهي غير متوافقة لا مادياً ولا كهربائياً. يتطلب الانتقال من Gen9 إلى Gen10 استبدال اللوحة والمعالج والذاكرة، أي شراء خادم آخر عملياً.',
                ],
            ],
            [
                'q' => ['fa' => 'پردازندهٔ کارکرده چقدر عمر می‌کند؟', 'en' => 'How long does a used server processor last?', 'tr' => 'Kullanılmış sunucu işlemcisi ne kadar dayanır?', 'ru' => 'Как долго служит бывший в употреблении серверный процессор?', 'az' => 'İkinci əl server prosessoru nə qədər işləyər?', 'fr' => 'Combien de temps dure un processeur serveur d’occasion ?', 'ar' => 'كم يدوم معالج خادم مستعمل؟'],
                'a' => [
                    'fa' => 'پردازنده جزو کم‌خرابی‌ترین قطعات سرور است؛ برخلاف دیسک و منبع تغذیه، قطعهٔ متحرک یا خازن فرسوده‌شونده ندارد. آمار خرابی میدانی پردازنده‌های سرور در سال حدود دو دهم درصد است. آن‌چه واقعاً پیر می‌شود، معماری است نه سیلیکون: پردازندهٔ ده‌ساله سالم کار می‌کند ولی برق بیشتری برای همان کار مصرف می‌کند.',
                    'en' => 'Processors are among the least failure-prone parts in a server; unlike drives and power supplies they have no moving parts and no ageing capacitors. Field failure rates for server CPUs sit at roughly 0.2% per year. What ages is the architecture, not the silicon: a ten-year-old part still works, it just burns more power for the same work.',
                    'tr' => 'İşlemciler bir sunucudaki en az arızalanan parçalar arasındadır; disk ve güç kaynağının aksine hareketli parçaları ve yaşlanan kondansatörleri yoktur. Sunucu işlemcileri için saha arıza oranı yılda yaklaşık %0,2’dir. Yaşlanan silikon değil mimaridir: on yıllık bir parça hâlâ çalışır, yalnızca aynı iş için daha çok elektrik harcar.',
                    'ru' => 'Процессоры относятся к самым надёжным компонентам сервера: в отличие от дисков и блоков питания, у них нет движущихся частей и стареющих конденсаторов. Частота отказов серверных процессоров на практике составляет около 0,2% в год. Устаревает архитектура, а не кремний: десятилетний процессор всё ещё работает, но расходует больше энергии на ту же задачу.',
                    'az' => 'Prosessorlar serverin ən az sıradan çıxan hissələrindəndir; disklərdən və enerji təchizatı bloklarından fərqli olaraq hərəkət edən hissələri və köhnələn kondensatorları yoxdur. Server prosessorlarının faktiki nasazlıq göstəricisi ildə təxminən 0,2%-dir. Köhnələn silisium deyil, arxitekturadır: on illik prosessor hələ işləyir, sadəcə eyni iş üçün daha çox enerji sərf edir.',
                    'fr' => 'Les processeurs comptent parmi les composants les moins sujets aux pannes dans un serveur : contrairement aux disques et aux alimentations, ils n’ont ni pièces mobiles ni condensateurs vieillissants. Le taux de panne des processeurs serveur constaté sur le terrain est d’environ 0,2% par an. C’est l’architecture qui vieillit, pas le silicium : un processeur de dix ans fonctionne toujours, mais consomme plus d’énergie pour le même travail.',
                    'ar' => 'تُعد المعالجات من أقل مكونات الخادم عرضة للأعطال، إذ لا تحتوي مثل الأقراص ومزودات الطاقة على أجزاء متحركة أو مكثفات تتقادم. يبلغ معدل الأعطال الميدانية لمعالجات الخوادم نحو 0.2% سنوياً. الذي يتقادم هو البنية المعمارية لا السيليكون؛ فالمعالج الذي يبلغ عمره عشر سنوات يظل يعمل، لكنه يستهلك طاقة أكثر لأداء العمل نفسه.',
                ],
            ],
            [
                'q' => ['fa' => 'برای مجازی‌سازی چند هسته لازم دارم؟', 'en' => 'How many cores do I need for virtualisation?', 'tr' => 'Sanallaştırma için kaç çekirdek gerekir?', 'ru' => 'Сколько ядер нужно для виртуализации?', 'az' => 'Virtuallaşdırma üçün neçə nüvə lazımdır?', 'fr' => 'De combien de cœurs ai-je besoin pour la virtualisation ?', 'ar' => 'كم نواة أحتاج للمحاكاة الافتراضية؟'],
                'a' => [
                    'fa' => 'قاعدهٔ عملی: برای ماشین‌های مجازی معمولی می‌توانید تا نسبت ۴ به ۱ (چهار vCPU روی هر هستهٔ فیزیکی) پیش بروید بی‌آنکه کاربر افت را حس کند. برای بار سنگین‌تر مثل پایگاه داده، نسبت را ۲ به ۱ نگه دارید. یعنی یک سرور دو پردازنده‌ای با مجموع ۲۸ هستهٔ فیزیکی، حدود ۱۱۰ vCPU سبک یا ۵۶ vCPU سنگین را جواب می‌دهد.',
                    'en' => 'A practical rule: for ordinary virtual machines you can go to about 4:1 (four vCPUs per physical core) before users notice. For heavier work such as databases, keep it at 2:1. So a dual-socket server with 28 physical cores in total serves roughly 110 light vCPUs, or 56 demanding ones.',
                    'tr' => 'Pratik kural: sıradan sanal makineler için kullanıcılar fark etmeden yaklaşık 4:1’e (fiziksel çekirdek başına dört vCPU) kadar çıkabilirsiniz. Veritabanı gibi ağır işler için 2:1’de kalın. Yani toplam 28 fiziksel çekirdekli çift soketli bir sunucu, kabaca 110 hafif veya 56 ağır vCPU’ya hizmet eder.',
                    'ru' => 'Практическое правило: для обычных виртуальных машин допустимо примерно 4:1 (четыре vCPU на физическое ядро), прежде чем пользователи заметят разницу. Для более тяжёлых задач, например баз данных, придерживайтесь 2:1. Таким образом, двухпроцессорный сервер с 28 физическими ядрами в сумме обслуживает около 110 лёгких vCPU или 56 ресурсоёмких.',
                    'az' => 'Praktik qayda: adi virtual maşınlarda istifadəçilər fərqi hiss edənədək təxminən 4:1 (hər fiziki nüvəyə dörd vCPU) nisbətinə çatmaq olar. Verilənlər bazaları kimi daha ağır işlər üçün 2:1 nisbətini qoruyun. Beləliklə, cəmi 28 fiziki nüvəsi olan iki prosessorlu server təxminən 110 yüngül və ya 56 ağır yüklü vCPU-ya xidmət edə bilər.',
                    'fr' => 'Règle pratique : pour des machines virtuelles ordinaires, on peut atteindre environ 4:1 (quatre vCPU par cœur physique) avant que les utilisateurs ne constatent une différence. Pour les charges plus lourdes comme les bases de données, restez à 2:1. Ainsi, un serveur à deux sockets totalisant 28 cœurs physiques peut servir environ 110 vCPU légers ou 56 plus exigeants.',
                    'ar' => 'قاعدة عملية: للآلات الافتراضية العادية، يمكن الوصول إلى نسبة تقارب 4:1 (أربعة vCPU لكل نواة فعلية) قبل أن يلاحظ المستخدمون فرقاً. وللأعمال الأثقل مثل قواعد البيانات، حافظ على نسبة 2:1. وهكذا يستطيع خادم ثنائي المقبس يضم إجمالاً 28 نواة فعلية خدمة نحو 110 وحدة vCPU بأحمال خفيفة أو 56 وحدة بأحمال ثقيلة.',
                ],
            ],
        ],
    ],

    // ═══════════════════════════════ RAM ═══════════════════════════════
    'ram' => [
        'meta' => [
            'fa' => 'خرید رم سرور ECC — ماژول DDR3، DDR4 و DDR5 نوع RDIMM و LRDIMM برای HPE ProLiant نسل ۸ تا ۱۲، با کد رسمی قطعه و راهنمای چیدمان کانال.',
            'en' => 'Buy ECC server memory: DDR3, DDR4 and DDR5 RDIMM and LRDIMM modules for HPE ProLiant Gen8–Gen12, with official part codes and a channel-population guide.',
            'tr' => 'ECC sunucu belleği: HPE ProLiant Gen8–Gen12 için DDR3, DDR4 ve DDR5 RDIMM ve LRDIMM modülleri — resmi parça kodları ve kanal doldurma kılavuzuyla.',
            'ru' => 'Купить серверную память ECC: модули DDR3, DDR4 и DDR5 RDIMM и LRDIMM для HPE ProLiant Gen8–Gen12, с официальными кодами деталей и руководством по заполнению каналов.',
            'az' => 'ECC server yaddaşı alın: HPE ProLiant Gen8–Gen12 üçün DDR3, DDR4 və DDR5 RDIMM və LRDIMM modulları, rəsmi hissə kodları və kanalların doldurulması üzrə təlimatla.',
            'fr' => 'Achetez de la mémoire serveur ECC : modules DDR3, DDR4 et DDR5 RDIMM et LRDIMM pour HPE ProLiant Gen8–Gen12, avec références officielles et guide de peuplement des canaux.',
            'ar' => 'اشترِ ذاكرة خوادم ECC: وحدات DDR3 وDDR4 وDDR5 من نوع RDIMM وLRDIMM لخوادم HPE ProLiant Gen8–Gen12، مع رموز القطع الرسمية ودليل توزيع الوحدات على القنوات.',
        ],
        'intro' => [
            'fa' => 'حافظهٔ سرور همیشه ECC است: خطای تک‌بیتی را پیش از رسیدن به برنامه اصلاح می‌کند. روی یک ایستگاه کاری این یک ویژگی اضافه است؛ روی سروری که ماه‌ها بدون ری‌استارت کار می‌کند، تفاوت بین «یک بیت پرید» و «پایگاه داده خراب شد» است.',
            'en' => 'Server memory is always ECC: it corrects a single-bit error before it ever reaches your application. On a workstation that is a nice extra; on a server running for months without a reboot it is the difference between “a bit flipped” and “the database is corrupt”.',
            'tr' => 'Sunucu belleği daima ECC’dir: tek bitlik bir hatayı uygulamanıza ulaşmadan düzeltir. Bir iş istasyonunda bu hoş bir ekstradır; aylarca yeniden başlatılmadan çalışan bir sunucuda ise “bir bit değişti” ile “veritabanı bozuldu” arasındaki farktır.',
            'ru' => 'Серверная память всегда использует ECC: она исправляет однобитную ошибку до того, как та достигнет вашего приложения. На рабочей станции это полезное дополнение; на сервере, работающем месяцами без перезагрузки, это разница между «изменился один бит» и «база данных повреждена».',
            'az' => 'Server yaddaşı həmişə ECC ilə təchiz olunur: tək bitlik xətanı tətbiqinizə çatmazdan əvvəl düzəldir. İş stansiyasında bu, faydalı əlavədir; aylarla yenidən başladılmadan işləyən serverdə isə «bir bit dəyişdi» ilə «verilənlər bazası zədələndi» arasındakı fərqdir.',
            'fr' => 'La mémoire serveur est toujours dotée de l’ECC : elle corrige une erreur sur un bit avant qu’elle n’atteigne votre application. Sur une station de travail, c’est un avantage supplémentaire ; sur un serveur qui tourne des mois sans redémarrage, c’est la différence entre « un bit a changé » et « la base de données est corrompue ».',
            'ar' => 'تأتي ذاكرة الخوادم دائماً بتقنية ECC، فتصحح خطأ البت الواحد قبل وصوله إلى تطبيقك. وهي ميزة إضافية في محطة العمل، لكنها في خادم يعمل أشهراً دون إعادة تشغيل تحدد الفرق بين «تغيّر بت واحد» و«تلفت قاعدة البيانات».',
        ],
        'guide' => [
            [
                'h' => ['fa' => 'RDIMM یا LRDIMM؟', 'en' => 'RDIMM or LRDIMM?', 'tr' => 'RDIMM mi LRDIMM mi?', 'ru' => 'RDIMM или LRDIMM?', 'az' => 'RDIMM, yoxsa LRDIMM?', 'fr' => 'RDIMM ou LRDIMM ?', 'ar' => 'RDIMM أم LRDIMM؟'],
                'p' => [
                    'fa' => 'RDIMM انتخاب پیش‌فرض است: تأخیر کمتر و قیمت پایین‌تر. LRDIMM وقتی معنا پیدا می‌کند که بخواهید همهٔ ۲۴ اسلات را با ماژول‌های پرظرفیت پر کنید؛ بافر اضافه‌اش اجازه می‌دهد ظرفیت کل بالاتر برود، به قیمت کمی تأخیر بیشتر. برای اکثر سرورها که نصف اسلات‌ها را پر می‌کنند، RDIMM هم ارزان‌تر است هم سریع‌تر.',
                    'en' => 'RDIMM is the default: lower latency, lower price. LRDIMM starts to matter when you want to fill all 24 slots with high-capacity modules; its extra buffer lets total capacity go higher at the cost of slightly more latency. For most servers, which populate half the slots, RDIMM is both cheaper and faster.',
                    'tr' => 'RDIMM varsayılan tercihtir: daha düşük gecikme, daha düşük fiyat. LRDIMM, 24 yuvanın tamamını yüksek kapasiteli modüllerle doldurmak istediğinizde anlam kazanır; ek tamponu toplam kapasitenin yükselmesine izin verir, karşılığında biraz daha gecikme. Yuvaların yarısını dolduran çoğu sunucu için RDIMM hem daha ucuz hem daha hızlıdır.',
                    'ru' => 'RDIMM — вариант по умолчанию: меньше задержка и ниже цена. LRDIMM становится актуальной, когда нужно заполнить все 24 слота модулями большой ёмкости; дополнительный буфер позволяет увеличить общую ёмкость ценой немного большей задержки. Для большинства серверов, где занята половина слотов, RDIMM и дешевле, и быстрее.',
                    'az' => 'RDIMM standart seçimdir: daha az gecikmə və daha aşağı qiymət. Bütün 24 yuvanı yüksək tutumlu modullarla doldurmaq istəyəndə LRDIMM əhəmiyyət qazanır; əlavə bufer bir qədər artıq gecikmə hesabına ümumi tutumu artırmağa imkan verir. Yuvaların yarısını dolduran əksər serverlər üçün RDIMM həm ucuz, həm də sürətlidir.',
                    'fr' => 'La RDIMM est le choix par défaut : latence et prix inférieurs. La LRDIMM devient intéressante si vous souhaitez remplir les 24 emplacements avec des modules de grande capacité ; son tampon supplémentaire augmente la capacité totale au prix d’une latence légèrement supérieure. Pour la plupart des serveurs, dont la moitié des emplacements est occupée, la RDIMM est moins chère et plus rapide.',
                    'ar' => 'وحدات RDIMM هي الخيار الافتراضي: زمن تأخير أقل وسعر أدنى. وتصبح LRDIMM مهمة عند الرغبة في ملء جميع الفتحات الـ24 بوحدات عالية السعة؛ إذ تسمح الذاكرة الوسيطة الإضافية بزيادة السعة الإجمالية مقابل تأخير أعلى قليلاً. ولأغلب الخوادم التي تستخدم نصف الفتحات، تعد RDIMM أرخص وأسرع.',
                ],
            ],
            [
                'h' => ['fa' => 'کانال‌به‌کانال پر کنید، نه پشت سر هم', 'en' => 'Populate by channel, not by slot order', 'tr' => 'Yuva sırasıyla değil, kanal kanal doldurun', 'ru' => 'Заполняйте по каналам, а не по порядку слотов', 'az' => 'Yuvaların sırasına görə deyil, kanallar üzrə doldurun', 'fr' => 'Peuplez les canaux plutôt que de suivre l’ordre des emplacements', 'ar' => 'وزّع الوحدات حسب القنوات لا حسب ترتيب الفتحات'],
                'p' => [
                    'fa' => 'این نکته‌ای است که بیش از همه از قلم می‌افتد و بیشترین کارایی را هدر می‌دهد. پردازندهٔ Xeon چهار تا شش کانال حافظه دارد و هر کانال پهنای باند مستقل خودش را می‌آورد. شش ماژول پخش‌شده روی شش کانال، تا نزدیک دو برابرِ همان شش ماژول روی یک کانال پهنای باند می‌دهد. ترتیب درست در راهنمای چیدمان همان مدل سرور آمده و روی خود مادربرد هم چاپ شده است.',
                    'en' => 'This is the detail most often missed, and the one that wastes the most performance. A Xeon has four to six memory channels, each contributing its own independent bandwidth. Six modules spread across six channels deliver close to twice the bandwidth of the same six modules on one channel. The correct order is in that server model’s memory-population guide and is also printed on the board itself.',
                    'tr' => 'Bu, en sık atlanan ve en çok performans israf eden ayrıntıdır. Bir Xeon’un dört ila altı bellek kanalı vardır ve her kanal kendi bağımsız bant genişliğini katar. Altı kanala dağılmış altı modül, aynı altı modülün tek kanaldaki hâlinin neredeyse iki katı bant genişliği verir. Doğru sıra, o sunucu modelinin bellek doldurma kılavuzunda ve anakartın üzerinde yazılıdır.',
                    'ru' => 'Эту деталь чаще всего упускают, и именно она приводит к наибольшим потерям производительности. У Xeon от четырёх до шести каналов памяти, каждый со своей независимой пропускной способностью. Шесть модулей, распределённых по шести каналам, дают почти вдвое большую пропускную способность, чем те же шесть модулей в одном канале. Правильный порядок указан в руководстве по установке памяти для модели сервера и напечатан на самой плате.',
                    'az' => 'Bu, ən çox gözdən qaçan və ən böyük performans itkisinə səbəb olan məqamdır. Xeon prosessorunda dörddən altıya qədər yaddaş kanalı var və hər biri öz müstəqil ötürmə qabiliyyətini təmin edir. Altı kanala paylanmış altı modul eyni altı modulun bir kanalda təmin etdiyi ötürmə qabiliyyətindən təxminən iki dəfə çoxunu verir. Düzgün sıra həmin server modelinin yaddaş yerləşdirmə təlimatında və birbaşa ana platada göstərilir.',
                    'fr' => 'C’est le détail le plus souvent négligé et celui qui entraîne la plus grande perte de performances. Un Xeon dispose de quatre à six canaux mémoire, chacun apportant sa propre bande passante indépendante. Six modules répartis sur six canaux offrent presque deux fois la bande passante des mêmes six modules sur un seul canal. L’ordre correct figure dans le guide de peuplement mémoire du modèle de serveur et est aussi imprimé sur la carte mère.',
                    'ar' => 'هذه أكثر التفاصيل إغفالاً وأكثرها هدراً للأداء. يحتوي معالج Xeon على أربع إلى ست قنوات ذاكرة، لكل منها عرض نطاق مستقل. وتوفر ست وحدات موزعة على ست قنوات ما يقارب ضعف عرض النطاق الذي توفره الوحدات الست نفسها على قناة واحدة. تجد الترتيب الصحيح في دليل توزيع الذاكرة الخاص بطراز الخادم، وهو مطبوع أيضاً على اللوحة الأم.',
                ],
            ],
            [
                'h' => ['fa' => 'سرعت با کندترین ماژول تنظیم می‌شود', 'en' => 'The slowest module sets the speed', 'tr' => 'Hızı en yavaş modül belirler', 'ru' => 'Самый медленный модуль определяет скорость', 'az' => 'Sürəti ən yavaş modul müəyyən edir', 'fr' => 'Le module le plus lent détermine la vitesse', 'ar' => 'تحدد الوحدة الأبطأ السرعة'],
                'p' => [
                    'fa' => 'اگر ماژول ۲۴۰۰ و ۲۶۶۶ را با هم نصب کنید، همه روی ۲۴۰۰ کار می‌کنند. هیچ خطایی هم نمی‌بینید؛ فقط سرعتی که برایش پول داده‌اید از دست می‌رود. ضمناً سرعت واقعی به پردازنده هم بستگی دارد: Gen9 حداکثر تا ۲۴۰۰ می‌رود، حتی اگر ماژول ۲۶۶۶ باشد.',
                    'en' => 'Mix a 2400 and a 2666 module and everything runs at 2400. No error is shown; you simply lose the speed you paid for. Actual speed also depends on the processor: Gen9 tops out at 2400 even when the module is rated 2666.',
                    'tr' => 'Bir 2400 ile bir 2666 modülü karıştırırsanız hepsi 2400’de çalışır. Hiçbir hata görünmez; yalnızca ödediğiniz hızı kaybedersiniz. Gerçek hız işlemciye de bağlıdır: modül 2666 olsa bile Gen9 en fazla 2400’e çıkar.',
                    'ru' => 'Если установить вместе модуль 2400 и модуль 2666, все модули будут работать на 2400. Ошибки не будет — вы просто потеряете скорость, за которую заплатили. Реальная скорость зависит и от процессора: максимум Gen9 — 2400, даже если модуль рассчитан на 2666.',
                    'az' => '2400 və 2666 modullarını birgə quraşdırsanız, hamısı 2400 sürətində işləyəcək. Xəta göstərilməyəcək; sadəcə pul ödədiyiniz sürəti itirəcəksiniz. Faktiki sürət prosessordan da asılıdır: modul 2666 üçün nəzərdə tutulsa belə, Gen9 maksimum 2400 sürətinə çatır.',
                    'fr' => 'Mélangez un module 2400 et un module 2666, et tous fonctionneront à 2400. Aucune erreur ne s’affiche ; vous perdez simplement la vitesse que vous avez payée. La vitesse réelle dépend également du processeur : le Gen9 plafonne à 2400, même si le module est prévu pour 2666.',
                    'ar' => 'إذا جمعت وحدة 2400 مع وحدة 2666 فستعمل جميعها بسرعة 2400. لن يظهر أي خطأ، لكنك ستفقد السرعة التي دفعت مقابلها. وتعتمد السرعة الفعلية أيضاً على المعالج: الحد الأقصى لـGen9 هو 2400 حتى لو كانت الوحدة مصنفة بسرعة 2666.',
                ],
            ],
        ],
        'faq' => [
            [
                'q' => ['fa' => 'آیا رم معمولی کامپیوتر روی سرور کار می‌کند؟', 'en' => 'Can I use ordinary desktop memory in a server?', 'tr' => 'Sunucuda sıradan masaüstü belleği kullanabilir miyim?', 'ru' => 'Можно ли использовать обычную память настольного ПК в сервере?', 'az' => 'Serverdə adi masaüstü kompüter yaddaşından istifadə edə bilərəmmi?', 'fr' => 'Puis-je utiliser de la mémoire de PC ordinaire dans un serveur ?', 'ar' => 'هل يمكن استخدام ذاكرة الحاسوب المكتبي العادية في الخادم؟'],
                'a' => [
                    'fa' => 'نه. سرورهای ProLiant فقط ماژول ثبات‌دار (Registered/RDIMM یا LRDIMM) با ECC را می‌پذیرند. رم UDIMM دسکتاپ حتی اگر از نظر فیزیکی در اسلات جا برود، سرور با آن بوت نمی‌شود و iLO خطای حافظهٔ ناسازگار می‌دهد.',
                    'en' => 'No. ProLiant servers accept only registered modules (RDIMM or LRDIMM) with ECC. Desktop UDIMM will not boot the server even if it physically fits the slot; iLO reports unsupported memory.',
                    'tr' => 'Hayır. ProLiant sunucular yalnızca ECC’li kayıtlı modülleri (RDIMM veya LRDIMM) kabul eder. Masaüstü UDIMM, yuvaya fiziksel olarak girse bile sunucuyu açmaz; iLO desteklenmeyen bellek hatası verir.',
                    'ru' => 'Нет. Серверы ProLiant поддерживают только регистровые модули (RDIMM или LRDIMM) с ECC. С обычной настольной UDIMM сервер не загрузится, даже если она физически подходит к слоту; iLO сообщит о неподдерживаемой памяти.',
                    'az' => 'Xeyr. ProLiant serverləri yalnız ECC dəstəkli registrli modulları (RDIMM və ya LRDIMM) qəbul edir. Masaüstü UDIMM fiziki olaraq yuvaya uyğun gəlsə belə, server açılmayacaq; iLO dəstəklənməyən yaddaş barədə məlumat verəcək.',
                    'fr' => 'Non. Les serveurs ProLiant n’acceptent que des modules à registre (RDIMM ou LRDIMM) avec ECC. Une UDIMM de PC ne permettra pas de démarrer le serveur, même si elle rentre physiquement dans l’emplacement ; iLO signalera une mémoire non prise en charge.',
                    'ar' => 'لا. لا تقبل خوادم ProLiant إلا الوحدات المسجلة (RDIMM أو LRDIMM) المزودة بتقنية ECC. لن يقلع الخادم باستخدام وحدة UDIMM المكتبية حتى لو أمكن تركيبها في الفتحة؛ وسيبلغ iLO عن ذاكرة غير مدعومة.',
                ],
            ],
            [
                'q' => ['fa' => 'چقدر رم برای سرور مجازی‌سازی لازم است؟', 'en' => 'How much memory does a virtualisation host need?', 'tr' => 'Sanallaştırma sunucusuna ne kadar bellek gerekir?', 'ru' => 'Сколько памяти нужно хосту виртуализации?', 'az' => 'Virtuallaşdırma serverinə nə qədər yaddaş lazımdır?', 'fr' => 'De quelle quantité de mémoire un hôte de virtualisation a-t-il besoin ?', 'ar' => 'ما مقدار الذاكرة الذي يحتاج إليه خادم المحاكاة الافتراضية؟'],
                'a' => [
                    'fa' => 'در عمل حافظه زودتر از پردازنده تمام می‌شود، نه برعکس. برای هر ماشین مجازی معمولی ۴ تا ۸ گیگابایت در نظر بگیرید و حدود ۱۶ گیگابایت هم برای خود هایپروایزر کنار بگذارید. یک سرور با ۲۵۶ گیگابایت راحت ۳۰ تا ۴۰ ماشین مجازی متوسط را نگه می‌دارد — و همان سرور با ۶۴ گیگابایت، هرچقدر هم هسته داشته باشد، نمی‌تواند.',
                    'en' => 'In practice memory runs out before CPU does, not the other way round. Budget 4 to 8 GB per ordinary virtual machine and reserve about 16 GB for the hypervisor itself. A server with 256 GB comfortably holds 30 to 40 mid-sized VMs — and the same server with 64 GB cannot, however many cores it has.',
                    'tr' => 'Pratikte bellek işlemciden önce tükenir, tersi değil. Sıradan bir sanal makine başına 4–8 GB ayırın ve hipervizörün kendisi için yaklaşık 16 GB bırakın. 256 GB’lık bir sunucu rahatlıkla 30–40 orta boy sanal makine taşır — aynı sunucu 64 GB ile, kaç çekirdeği olursa olsun, taşıyamaz.',
                    'ru' => 'На практике память заканчивается раньше ресурсов CPU, а не наоборот. Выделяйте 4–8 GB на обычную виртуальную машину и резервируйте около 16 GB для самого гипервизора. Сервер с 256 GB без проблем размещает 30–40 средних виртуальных машин, а тот же сервер с 64 GB не сможет этого сделать независимо от числа ядер.',
                    'az' => 'Praktikada yaddaş CPU resursundan daha tez tükənir, əksinə deyil. Adi virtual maşın üçün 4–8 GB ayırın və hipervizorun özü üçün təxminən 16 GB ehtiyat saxlayın. 256 GB yaddaşlı server 30–40 orta ölçülü virtual maşını rahatlıqla yerləşdirir, 64 GB yaddaşlı eyni server isə nüvələrinin sayı nə qədər olsa da bunu bacarmır.',
                    'fr' => 'En pratique, la mémoire s’épuise avant les ressources CPU, et non l’inverse. Prévoyez 4 à 8 GB par machine virtuelle ordinaire et réservez environ 16 GB à l’hyperviseur lui-même. Un serveur doté de 256 GB héberge aisément 30 à 40 machines virtuelles de taille moyenne ; le même serveur avec 64 GB n’en est pas capable, quel que soit son nombre de cœurs.',
                    'ar' => 'عملياً، تنفد الذاكرة قبل موارد CPU لا العكس. خصص 4 إلى 8 GB لكل آلة افتراضية عادية واحتفظ بنحو 16 GB لبرنامج المحاكاة الافتراضية نفسه. يستوعب خادم بذاكرة 256 GB بسهولة 30 إلى 40 آلة افتراضية متوسطة الحجم، بينما لا يستطيع الخادم نفسه بذاكرة 64 GB ذلك مهما كان عدد أنويته.',
                ],
            ],
            [
                'q' => ['fa' => 'ماژول‌های برندهای مختلف را می‌شود با هم استفاده کرد؟', 'en' => 'Can I mix modules from different brands?', 'tr' => 'Farklı markaların modüllerini karıştırabilir miyim?', 'ru' => 'Можно ли смешивать модули разных производителей?', 'az' => 'Müxtəlif markaların modullarını birgə istifadə etmək olarmı?', 'fr' => 'Puis-je mélanger des modules de marques différentes ?', 'ar' => 'هل يمكن الجمع بين وحدات من علامات تجارية مختلفة؟'],
                'a' => [
                    'fa' => 'از نظر فنی بله، به شرط آنکه نوع (RDIMM/LRDIMM)، رنک و سرعت یکسان باشند؛ خودِ برند تراشه مهم نیست. ولی توصیه می‌شود دست‌کم ماژول‌های داخل یک کانال هم‌جنس باشند، چون عیب‌یابی حافظهٔ مخلوط وقتی خطای ECC ظاهر شود به‌مراتب سخت‌تر است.',
                    'en' => 'Technically yes, provided type (RDIMM/LRDIMM), rank and speed match; the chip brand itself does not matter. It is still worth keeping modules within a single channel identical, because diagnosing mixed memory once ECC errors appear is considerably harder.',
                    'tr' => 'Teknik olarak evet — tip (RDIMM/LRDIMM), rank ve hız aynı olduğu sürece; yonga markası önemli değildir. Yine de tek bir kanaldaki modülleri özdeş tutmakta fayda var, çünkü ECC hataları çıktığında karışık belleği teşhis etmek belirgin şekilde zordur.',
                    'ru' => 'Технически да, если совпадают тип (RDIMM/LRDIMM), ранговость и скорость; марка микросхем не имеет значения. Тем не менее стоит использовать одинаковые модули в пределах одного канала: диагностика смешанной памяти при появлении ошибок ECC значительно сложнее.',
                    'az' => 'Texniki baxımdan bəli, bir şərtlə ki, tip (RDIMM/LRDIMM), rank və sürət eyni olsun; çipin markası əhəmiyyət daşımır. Bununla belə, bir kanal daxilində eyni modulları saxlamaq məqsədəuyğundur, çünki ECC xətaları yarananda qarışıq yaddaşın diaqnostikası xeyli çətinləşir.',
                    'fr' => 'Techniquement, oui, à condition que le type (RDIMM/LRDIMM), le rang et la vitesse correspondent ; la marque des puces importe peu. Il reste préférable de conserver des modules identiques au sein d’un même canal, car diagnostiquer une mémoire mixte lorsque des erreurs ECC apparaissent est sensiblement plus difficile.',
                    'ar' => 'نعم من الناحية الفنية، بشرط تطابق النوع (RDIMM/LRDIMM) والرتبة والسرعة؛ ولا تهم العلامة التجارية للشرائح بحد ذاتها. ومع ذلك، يفضل استخدام وحدات متطابقة ضمن القناة الواحدة، لأن تشخيص أعطال الذاكرة المختلطة يصبح أصعب بكثير عند ظهور أخطاء ECC.',
                ],
            ],
        ],
    ],

    // ═══════════════════════════════ DISK ══════════════════════════════
    'disk' => [
        'meta' => [
            'fa' => 'خرید هارد و SSD سرور — دیسک SAS و SATA، اس‌اس‌دی SAS و NVMe برای HPE ProLiant، با IOPS تخمینی، کدی متناسب هر نسل و راهنمای انتخاب RAID.',
            'en' => 'Buy server drives and SSDs: SAS and SATA disks, SAS and NVMe solid-state drives for HPE ProLiant, with estimated IOPS, the correct caddy per generation and RAID guidance.',
            'tr' => 'Sunucu diskleri ve SSD’leri: HPE ProLiant için SAS ve SATA diskler, SAS ve NVMe SSD’ler — tahmini IOPS, her nesle uygun kızak ve RAID rehberliğiyle.',
            'ru' => 'Купить серверные диски и SSD: диски SAS и SATA, твердотельные накопители SAS и NVMe для HPE ProLiant, с оценкой IOPS, подходящими салазками для каждого поколения и рекомендациями по RAID.',
            'az' => 'Server diskləri və SSD alın: HPE ProLiant üçün SAS və SATA diskləri, SAS və NVMe bərk cisimli yaddaş qurğuları — təxmini IOPS, hər nəslə uyğun disk çərçivəsi və RAID üzrə tövsiyələrlə.',
            'fr' => 'Achetez des disques et SSD serveur : disques SAS et SATA, lecteurs à semi-conducteurs SAS et NVMe pour HPE ProLiant, avec estimation des IOPS, berceaux adaptés à chaque génération et conseils RAID.',
            'ar' => 'اشترِ أقراص الخوادم ووحدات SSD: أقراص SAS وSATA ووحدات تخزين ذات حالة صلبة SAS وNVMe لخوادم HPE ProLiant، مع تقديرات IOPS والحامل المناسب لكل جيل وإرشادات RAID.',
        ],
        'intro' => [
            'fa' => 'دیسک تنها قطعه‌ای در سرور است که خرابی‌اش قابل پیش‌بینی و برنامه‌ریزی است — به شرط آنکه از اول درست انتخاب شده باشد. این‌جا دیسک مکانیکی SAS و SATA، اس‌اس‌دی SATA و SAS و درایو NVMe را با IOPS تخمینی و نسل سازگار می‌بینید.',
            'en' => 'The drive is the one component in a server whose failure is predictable and can be planned for — provided it was chosen correctly to begin with. Listed here are SAS and SATA mechanical disks, SATA and SAS solid-state drives and NVMe drives, each with estimated IOPS and its compatible generation.',
            'tr' => 'Disk, bir sunucuda arızası öngörülebilen ve planlanabilen tek bileşendir — baştan doğru seçilmiş olması şartıyla. Burada SAS ve SATA mekanik diskler, SATA ve SAS SSD’ler ve NVMe sürücüler; tahmini IOPS ve uyumlu nesilleriyle listelenir.',
            'ru' => 'Накопитель — единственный компонент сервера, отказ которого предсказуем и к которому можно подготовиться, если изначально выбрать его правильно. Здесь представлены механические диски SAS и SATA, твердотельные накопители SATA и SAS и накопители NVMe — с оценкой IOPS и указанием совместимого поколения.',
            'az' => 'Disk serverdə nasazlığı qabaqcadan proqnozlaşdırıla və planlaşdırıla bilən yeganə hissədir — bir şərtlə ki, əvvəldən düzgün seçilsin. Burada SAS və SATA mexaniki diskləri, SATA və SAS bərk cisimli yaddaş qurğuları və NVMe diskləri təxmini IOPS və uyğun nəsil məlumatı ilə təqdim olunur.',
            'fr' => 'Le disque est le seul composant d’un serveur dont la défaillance est prévisible et peut être anticipée, à condition de l’avoir bien choisi dès le départ. Vous trouverez ici des disques mécaniques SAS et SATA, des lecteurs à semi-conducteurs SATA et SAS et des disques NVMe, avec estimation des IOPS et génération compatible.',
            'ar' => 'القرص هو المكوّن الوحيد في الخادم الذي يمكن توقع تعطله والتخطيط له، بشرط اختياره بشكل صحيح منذ البداية. ستجد هنا أقراص SAS وSATA الميكانيكية، ووحدات التخزين ذات الحالة الصلبة SATA وSAS وأقراص NVMe، مع تقدير IOPS والجيل المتوافق لكل منها.',
        ],
        'guide' => [
            [
                'h' => ['fa' => 'IOPS مهم‌تر از ظرفیت است', 'en' => 'IOPS matters more than capacity', 'tr' => 'IOPS kapasiteden önemlidir', 'ru' => 'IOPS важнее ёмкости', 'az' => 'IOPS tutumdan daha vacibdir', 'fr' => 'Les IOPS comptent davantage que la capacité', 'ar' => 'أداء IOPS أهم من السعة'],
                'p' => [
                    'fa' => 'دیسک مکانیکی ۱۰ هزار دور حدود ۱۸۰ عملیات در ثانیه می‌دهد؛ یک SSD معمولی سرور بالای ۷۵ هزار. این اختلاف دو تا سه رقم است، نه چند درصد. برای دیسک سیستم‌عامل، پایگاه داده و ماشین مجازی، همین عدد تعیین‌کننده است نه گیگابایت. دیسک مکانیکی جای خودش را دارد: بایگانی، پشتیبان و فایل‌های بزرگ، جایی که ارزان‌ترین گیگابایت برنده است.',
                    'en' => 'A 10,000 rpm mechanical drive delivers roughly 180 operations per second; an ordinary server SSD exceeds 75,000. That gap is two to three orders of magnitude, not a few percent. For the OS volume, databases and virtual machines this number decides everything, not the gigabytes. Mechanical drives still have their place: archives, backups and large files, where the cheapest gigabyte wins.',
                    'tr' => '10.000 devirli mekanik bir disk saniyede yaklaşık 180 işlem verir; sıradan bir sunucu SSD’si 75.000’i aşar. Bu fark yüzde birkaç değil, iki-üç kat büyüklük mertebesindedir. İşletim sistemi birimi, veritabanları ve sanal makineler için her şeyi bu sayı belirler, gigabaytlar değil. Mekanik diskin de yeri vardır: arşiv, yedek ve büyük dosyalar — en ucuz gigabaytın kazandığı yer.',
                    'ru' => 'Механический диск со скоростью 10 000 об/мин выполняет около 180 операций в секунду, а обычный серверный SSD — свыше 75 000. Это разница в два-три порядка, а не в несколько процентов. Для системного тома, баз данных и виртуальных машин именно этот показатель определяет всё, а не гигабайты. Механические диски всё ещё востребованы для архивов, резервных копий и больших файлов, где важнее всего минимальная цена гигабайта.',
                    'az' => '10 000 dövr/dəq sürətli mexaniki disk saniyədə təxminən 180 əməliyyat yerinə yetirir; adi server SSD-si isə 75 000-i ötür. Bu fərq bir neçə faiz deyil, iki-üç tərtibdir. Əməliyyat sistemi bölməsi, verilənlər bazaları və virtual maşınlar üçün hər şeyi giqabaytlar deyil, bu göstərici müəyyən edir. Mexaniki disklər arxiv, ehtiyat nüsxə və iri fayllar üçün hələ də uyğundur — burada giqabaytın ən aşağı qiyməti əsasdır.',
                    'fr' => 'Un disque mécanique à 10 000 tr/min effectue environ 180 opérations par seconde ; un SSD serveur ordinaire dépasse 75 000. L’écart est de deux à trois ordres de grandeur, pas de quelques pour cent. Pour le volume système, les bases de données et les machines virtuelles, c’est ce chiffre qui compte, et non les gigaoctets. Les disques mécaniques restent utiles pour les archives, les sauvegardes et les gros fichiers, où le coût minimal par gigaoctet prime.',
                    'ar' => 'ينفذ القرص الميكانيكي بسرعة 10,000 دورة في الدقيقة نحو 180 عملية في الثانية، بينما تتجاوز وحدة SSD العادية للخوادم 75,000 عملية. الفارق يعادل رتبتين إلى ثلاث رتب عشرية، وليس بضع نقاط مئوية. وبالنسبة إلى وحدة تخزين النظام وقواعد البيانات والآلات الافتراضية، فإن هذا الرقم هو الحاسم، لا عدد الجيجابايت. ولا تزال الأقراص الميكانيكية مفيدة للأرشيف والنسخ الاحتياطية والملفات الكبيرة، حيث تكون الأولوية لأقل تكلفة لكل جيجابايت.',
                ],
            ],
            [
                'h' => ['fa' => 'کدی بخشی از دیسک است', 'en' => 'The caddy is part of the drive', 'tr' => 'Kızak diskin bir parçasıdır', 'ru' => 'Салазки — часть накопителя', 'az' => 'Disk çərçivəsi diskin bir hissəsidir', 'fr' => 'Le berceau fait partie du disque', 'ar' => 'الحامل جزء من القرص'],
                'p' => [
                    'fa' => 'دیسک بدون کدی در جایگاه هات‌پلاگ نمی‌نشیند. کدی Smart Carrier نسل‌های ۸ تا ۱۰ با کدی Basic Carrier نسل ۱۰ به بعد جای هم نمی‌نشیند و ظاهرشان شبیه است. این پرتکرارترین اشتباه سفارش قطعهٔ سرور است: بسته می‌رسد و هیچ‌کدام از دیسک‌ها جا نمی‌روند. پیش از سفارش نسل سرور را چک کنید، نه مدل دیسک را.',
                    'en' => 'A bare drive will not seat in a hot-plug bay. The Gen8–Gen10 Smart Carrier and the Gen10-and-later Basic Carrier are not interchangeable, and they look similar. This is the single most common server-parts ordering mistake: the box arrives and none of the drives go in. Check the server generation before ordering, not the drive model.',
                    'tr' => 'Kızaksız disk hot-plug yuvasına oturmaz. Gen8–Gen10 Smart Carrier ile Gen10 ve sonrası Basic Carrier birbirinin yerine geçmez ve görünüşleri benzerdir. Bu, sunucu parçası siparişinde en sık yapılan hatadır: kutu gelir ve disklerin hiçbiri girmez. Sipariş öncesi disk modelini değil, sunucu neslini kontrol edin.',
                    'ru' => 'Диск без салазок не установится в отсек горячей замены. Smart Carrier для Gen8–Gen10 и Basic Carrier для Gen10 и последующих поколений не взаимозаменяемы, хотя выглядят похоже. Это самая частая ошибка при заказе серверных комплектующих: коробка приходит, а ни один диск не устанавливается. Перед заказом проверяйте поколение сервера, а не модель диска.',
                    'az' => 'Çərçivəsiz disk isti dəyişdirmə yuvasına oturmayacaq. Gen8–Gen10 üçün Smart Carrier və Gen10 və sonrakı nəsillər üçün Basic Carrier oxşar görünsələr də, qarşılıqlı əvəz edilmir. Server hissələri sifarişində ən çox rast gəlinən səhv budur: qutu gəlir, amma disklərin heç biri yerinə oturmur. Sifarişdən əvvəl disk modelini deyil, server nəslini yoxlayın.',
                    'fr' => 'Un disque nu ne s’insère pas dans une baie hot-plug. Le Smart Carrier des Gen8–Gen10 et le Basic Carrier des Gen10 et générations suivantes se ressemblent, mais ne sont pas interchangeables. C’est l’erreur de commande de pièces serveur la plus fréquente : le colis arrive et aucun disque ne rentre. Avant de commander, vérifiez la génération du serveur plutôt que le modèle du disque.',
                    'ar' => 'لن يثبت قرص دون حامل في فتحة التبديل الساخن. يبدو Smart Carrier الخاص بأجيال Gen8–Gen10 مشابهاً لـBasic Carrier الخاص بجيل Gen10 والأجيال اللاحقة، لكنهما غير قابلين للتبادل. وهذا هو الخطأ الأكثر شيوعاً عند طلب قطع الخوادم: تصل الطرود ولا يمكن تركيب أي قرص. تحقق من جيل الخادم لا طراز القرص قبل الطلب.',
                ],
            ],
            [
                'h' => ['fa' => 'در یک آرایه، همه هم‌اندازه', 'en' => 'In an array, everything matches', 'tr' => 'Bir dizide her şey eşleşmeli', 'ru' => 'В массиве всё должно совпадать', 'az' => 'Massivdə bütün disklər uyğun olmalıdır', 'fr' => 'Dans une grappe, tous les disques doivent correspondre', 'ar' => 'يجب أن تتطابق الأقراص داخل المصفوفة'],
                'p' => [
                    'fa' => 'اعضای یک آرایهٔ RAID باید ظرفیت و سرعت یکسان داشته باشند. اگر یکی کوچک‌تر باشد، کنترلر همهٔ دیسک‌ها را به اندازهٔ کوچک‌ترین می‌بیند و باقی ظرفیت هدر می‌رود. برای بازسازی سریع‌تر پس از خرابی هم بهتر است یک دیسک یدک (hot spare) در آرایه باشد؛ بازسازی آرایهٔ بزرگ می‌تواند ساعت‌ها طول بکشد و در آن مدت افزونگی ندارید.',
                    'en' => 'Members of a RAID array should share capacity and speed. If one is smaller, the controller treats every disk as that size and the rest of the capacity is wasted. It is also worth keeping a hot spare in the array: rebuilding a large array can take hours, and for that whole period you have no redundancy.',
                    'tr' => 'Bir RAID dizisinin üyeleri aynı kapasite ve hızda olmalıdır. Biri küçükse denetleyici tüm diskleri o boyutta görür ve kalan kapasite boşa gider. Dizide bir yedek disk (hot spare) bulundurmakta da fayda var: büyük bir diziyi yeniden oluşturmak saatler sürebilir ve bu süre boyunca yedekliliğiniz olmaz.',
                    'ru' => 'Диски в массиве RAID должны иметь одинаковую ёмкость и скорость. Если один диск меньше, контроллер считает все диски такими же по размеру, а остальная ёмкость пропадает. Также стоит держать в массиве горячий резерв: перестроение большого массива может занять часы, и всё это время избыточности нет.',
                    'az' => 'RAID massivinin disklərinin tutumu və sürəti eyni olmalıdır. Biri daha kiçikdirsə, kontroller bütün diskləri həmin ölçüdə hesablayır və qalan tutum boşa gedir. Massivdə isti ehtiyat disk saxlamaq da məqsədəuyğundur: böyük massivin yenidən qurulması saatlarla çəkə bilər və bütün bu müddət ərzində redundantlıq olmur.',
                    'fr' => 'Les disques d’une grappe RAID doivent avoir la même capacité et la même vitesse. Si l’un est plus petit, le contrôleur considère tous les disques comme ayant cette taille et la capacité restante est perdue. Il est également utile de conserver un disque de secours à chaud : la reconstruction d’une grande grappe peut durer des heures, sans redondance pendant toute cette période.',
                    'ar' => 'ينبغي أن تتساوى أقراص مصفوفة RAID في السعة والسرعة. إذا كان أحدها أصغر، يعامل المتحكم كل قرص على أساس تلك السعة فتضيع السعة المتبقية. ومن المفيد أيضاً الاحتفاظ بقرص احتياطي جاهز؛ فقد تستغرق إعادة بناء مصفوفة كبيرة ساعات، ولا يتوفر تكرار يحمي البيانات طوال تلك الفترة.',
                ],
            ],
        ],
        'faq' => [
            [
                'q' => ['fa' => 'دیسک SATA معمولی روی سرور کار می‌کند؟', 'en' => 'Will an ordinary SATA desktop drive work in a server?', 'tr' => 'Sıradan bir SATA masaüstü diski sunucuda çalışır mı?', 'ru' => 'Будет ли обычный настольный диск SATA работать в сервере?', 'az' => 'Adi masaüstü SATA diski serverdə işləyərmi?', 'fr' => 'Un disque SATA de PC ordinaire fonctionne-t-il dans un serveur ?', 'ar' => 'هل يعمل قرص SATA مكتبي عادي في الخادم؟'],
                'a' => [
                    'fa' => 'از نظر برقی بله، ولی توصیه نمی‌شود. دیسک دسکتاپ برای کار ۸ ساعته طراحی شده نه ۲۴ ساعته، و مدیریت خطایش با کنترلر RAID سازگار نیست: وقتی به سکتور خراب می‌رسد ده‌ها ثانیه تلاش می‌کند، و کنترلر در این مدت آن را «مرده» اعلام و از آرایه خارج می‌کند. دیسک سرور همین رفتار را با محدودیت زمانی (TLER) کنترل می‌کند.',
                    'en' => 'Electrically yes, but it is not advisable. A desktop drive is designed for eight-hour duty, not continuous operation, and its error handling conflicts with a RAID controller: on a bad sector it retries for tens of seconds, and the controller declares it dead and drops it from the array meanwhile. Server drives bound that behaviour with a time limit (TLER).',
                    'tr' => 'Elektriksel olarak evet, ama tavsiye edilmez. Masaüstü diski sürekli çalışma için değil sekiz saatlik kullanım için tasarlanmıştır ve hata yönetimi RAID denetleyicisiyle çakışır: bozuk bir sektörde onlarca saniye yeniden dener, bu sırada denetleyici onu ölü ilan edip diziden çıkarır. Sunucu diskleri bu davranışı bir zaman sınırıyla (TLER) sınırlar.',
                    'ru' => 'Электрически — да, но это не рекомендуется. Настольный диск рассчитан на восьмичасовую работу, а не круглосуточную эксплуатацию, и обработка ошибок конфликтует с контроллером RAID: при сбойном секторе он повторяет попытки десятки секунд, пока контроллер считает диск вышедшим из строя и исключает из массива. Серверные диски ограничивают такое поведение по времени (TLER).',
                    'az' => 'Elektrik baxımından bəli, lakin məsləhət görülmür. Masaüstü disk fasiləsiz iş üçün deyil, səkkiz saatlıq iş rejimi üçün nəzərdə tutulub və onun xəta emalı RAID kontrolleri ilə ziddiyyət təşkil edir: zədələnmiş sektorda onlarla saniyə təkrar cəhd edir, kontroller isə bu vaxt diski sıradan çıxmış sayıb massivdən çıxarır. Server diskləri bu davranışı vaxt limiti ilə məhdudlaşdırır (TLER).',
                    'fr' => 'Électriquement oui, mais c’est déconseillé. Un disque de PC est conçu pour huit heures de service, pas pour un fonctionnement continu, et sa gestion des erreurs entre en conflit avec le contrôleur RAID : face à un secteur défectueux, il réessaie pendant des dizaines de secondes et le contrôleur le déclare entre-temps hors service et l’exclut de la grappe. Les disques serveur limitent ce comportement dans le temps (TLER).',
                    'ar' => 'نعم من الناحية الكهربائية، لكن ذلك غير مستحسن. صُمم القرص المكتبي للعمل ثماني ساعات لا للتشغيل المتواصل، وتتعارض طريقة معالجة أخطائه مع متحكم RAID: عند وجود قطاع تالف يستمر في إعادة المحاولة لعشرات الثواني، بينما يعتبره المتحكم معطلاً ويستبعده من المصفوفة. تحد الأقراص المخصصة للخوادم من هذا السلوك بمهلة زمنية (TLER).',
                ],
            ],
            [
                'q' => ['fa' => 'ساعت کارکرد دیسک استوک چقدر اهمیت دارد؟', 'en' => 'How much do power-on hours matter on a used drive?', 'tr' => 'Kullanılmış bir diskte çalışma saati ne kadar önemli?', 'ru' => 'Насколько важна наработка бывшего в употреблении диска?', 'az' => 'İkinci əl diskin işləmə saatları nə dərəcədə vacibdir?', 'fr' => 'Quelle est l’importance des heures de fonctionnement d’un disque d’occasion ?', 'ar' => 'ما أهمية ساعات التشغيل لقرص مستعمل؟'],
                'a' => [
                    'fa' => 'مهم است ولی تنها عدد تعیین‌کننده نیست. دیسک سرور برای صدها هزار ساعت طراحی شده، پس ۲۰ هزار ساعت هنوز جوان است. مهم‌تر از ساعت، شمارندهٔ سکتورهای جابه‌جاشده و خطاهای خواندن در SMART است. ما ساعت کارکرد هر دیسک را اعلام می‌کنیم و پیش از ارسال، تست سطح کامل می‌گیریم.',
                    'en' => 'It matters, but it is not the deciding number. A server drive is rated for hundreds of thousands of hours, so 20,000 hours is still young. More telling than hours are the reallocated-sector count and read-error rate in SMART. We disclose power-on hours for every drive and run a full surface test before shipping.',
                    'tr' => 'Önemlidir ama belirleyici tek sayı değildir. Sunucu diski yüz binlerce saat için tasarlanır, dolayısıyla 20.000 saat hâlâ gençtir. Saatten daha anlamlı olan, SMART’taki yeniden atanmış sektör sayısı ve okuma hatası oranıdır. Her disk için çalışma saatini bildirir ve sevkiyat öncesi tam yüzey testi yaparız.',
                    'ru' => 'Это важно, но не решающий показатель. Серверный диск рассчитан на сотни тысяч часов, так что 20 000 часов — ещё небольшой срок. Более показательны количество переназначенных секторов и частота ошибок чтения в SMART. Мы указываем наработку каждого диска и проводим полную проверку поверхности перед отправкой.',
                    'az' => 'Bu vacibdir, amma həlledici göstərici deyil. Server diski yüz minlərlə saat üçün nəzərdə tutulur, buna görə 20 000 saat hələ azdır. SMART-da yenidən ayrılmış sektorların sayı və oxuma xətalarının tezliyi saatlardan daha əhəmiyyətlidir. Hər diskin işləmə saatlarını açıqlayırıq və göndərişdən əvvəl səthin tam sınağını aparırıq.',
                    'fr' => 'Ce chiffre compte, mais n’est pas décisif. Un disque serveur est prévu pour des centaines de milliers d’heures ; 20 000 heures restent donc peu élevées. Le nombre de secteurs réalloués et le taux d’erreurs de lecture dans SMART sont plus révélateurs. Nous indiquons les heures de fonctionnement de chaque disque et effectuons un test complet de la surface avant l’expédition.',
                    'ar' => 'هذا مهم، لكنه ليس الرقم الحاسم. فالقرص المخصص للخادم مصمم لمئات الآلاف من ساعات التشغيل، لذا فإن 20,000 ساعة لا تزال قليلة. ومن المؤشرات الأوضح عدد القطاعات المعاد تخصيصها ومعدل أخطاء القراءة في SMART. نفصح عن ساعات تشغيل كل قرص ونجري اختباراً كاملاً لسطحه قبل الشحن.',
                ],
            ],
            [
                'q' => ['fa' => 'NVMe روی سرور Gen9 نصب می‌شود؟', 'en' => 'Can I fit NVMe in a Gen9 server?', 'tr' => 'Gen9 sunucuya NVMe takabilir miyim?', 'ru' => 'Можно ли установить NVMe в сервер Gen9?', 'az' => 'Gen9 serverinə NVMe quraşdıra bilərəmmi?', 'fr' => 'Puis-je installer un NVMe dans un serveur Gen9 ?', 'ar' => 'هل يمكن تركيب NVMe في خادم Gen9؟'],
                'a' => [
                    'fa' => 'Gen9 بک‌پلین NVMe ندارد. تنها راه، کارت افزودنی PCIe است که یک یا دو درایو NVMe را از طریق اسلات توسعه می‌گیرد — کار می‌کند ولی هات‌پلاگ نیست و از اسلات PCIe شما استفاده می‌کند. اگر NVMe واقعاً لازم دارید، Gen10 اولین نسلی است که بک‌پلین آن را دارد.',
                    'en' => 'Gen9 has no NVMe backplane. The only route is a PCIe add-in card carrying one or two NVMe drives through an expansion slot — it works, but it is not hot-plug and it consumes a PCIe slot. If NVMe genuinely matters to you, Gen10 is the first generation with a backplane for it.',
                    'tr' => 'Gen9’un NVMe backplane’i yoktur. Tek yol, bir genişletme yuvası üzerinden bir veya iki NVMe sürücü taşıyan PCIe ek kartıdır — çalışır, ancak hot-plug değildir ve bir PCIe yuvası tüketir. NVMe gerçekten gerekiyorsa, backplane’e sahip ilk nesil Gen10’dur.',
                    'ru' => 'У Gen9 нет объединительной платы NVMe. Единственный способ — плата расширения PCIe для одного или двух накопителей NVMe, устанавливаемая в слот расширения: это работает, но без горячей замены и занимает слот PCIe. Если NVMe действительно важен для вас, Gen10 — первое поколение с соответствующей объединительной платой.',
                    'az' => 'Gen9-da NVMe arxa bağlantı lövhəsi yoxdur. Yeganə yol genişləndirmə yuvasında bir və ya iki NVMe disk daşıyan PCIe əlavə kartıdır — işləyir, lakin isti dəyişdirməni dəstəkləmir və bir PCIe yuvasını tutur. NVMe sizin üçün həqiqətən vacibdirsə, Gen10 uyğun arxa bağlantı lövhəsi olan ilk nəsildir.',
                    'fr' => 'Le Gen9 ne dispose pas de fond de panier NVMe. La seule solution consiste à utiliser une carte d’extension PCIe accueillant un ou deux disques NVMe dans un emplacement d’extension. Cela fonctionne, mais sans hot-plug et en occupant un emplacement PCIe. Si le NVMe est réellement important pour vous, le Gen10 est la première génération à disposer du fond de panier adapté.',
                    'ar' => 'لا يحتوي Gen9 على لوحة توصيل خلفية لـNVMe. الحل الوحيد هو بطاقة توسعة PCIe تحمل قرصاً أو قرصين من NVMe في فتحة توسعة؛ تعمل هذه الطريقة لكنها لا تدعم التبديل الساخن وتشغل فتحة PCIe. إذا كانت تقنية NVMe مهمة فعلاً لك، فإن Gen10 هو أول جيل مزود بلوحة توصيل خلفية لها.',
                ],
            ],
        ],
    ],

    // ═══════════════════════════════ RAID ══════════════════════════════
    'raid' => [
        'meta' => [
            'fa' => 'خرید کنترلر RAID و HBA سرور — Smart Array P420i، P440ar، P408i و MR416i برای HPE ProLiant، با تفاوت RAID سخت‌افزاری و HBA و راهنمای انتخاب سطح آرایه.',
            'en' => 'Buy server RAID controllers and HBAs: Smart Array P420i, P440ar, P408i and MR416i for HPE ProLiant, with the hardware-RAID versus HBA distinction and array-level guidance.',
            'tr' => 'Sunucu RAID denetleyicileri ve HBA’lar: HPE ProLiant için Smart Array P420i, P440ar, P408i ve MR416i — donanımsal RAID ile HBA farkı ve dizi seviyesi rehberliğiyle.',
            'ru' => 'Купить серверные RAID-контроллеры и HBA: Smart Array P420i, P440ar, P408i и MR416i для HPE ProLiant, с пояснением различий между аппаратным RAID и HBA и рекомендациями по уровням массива.',
            'az' => 'Server RAID kontrollerləri və HBA alın: HPE ProLiant üçün Smart Array P420i, P440ar, P408i və MR416i — aparat RAID və HBA fərqləri, həmçinin massiv səviyyələri üzrə tövsiyələrlə.',
            'fr' => 'Achetez des contrôleurs RAID serveur et des HBA : Smart Array P420i, P440ar, P408i et MR416i pour HPE ProLiant, avec distinction entre RAID matériel et HBA et conseils sur les niveaux de grappe.',
            'ar' => 'اشترِ متحكمات RAID ومحولات HBA للخوادم: Smart Array P420i وP440ar وP408i وMR416i لخوادم HPE ProLiant، مع توضيح الفرق بين RAID العتادي وHBA وإرشادات اختيار مستوى المصفوفة.',
        ],
        'intro' => [
            'fa' => 'کنترلر همان قطعه‌ای است که تصمیم می‌گیرد دیسک‌های شما یک آرایهٔ افزونه باشند یا چند دیسک مستقل. انتخاب اشتباهش را معمولاً وقتی می‌فهمید که دیسکی خراب شده و راه برگشتی نیست.',
            'en' => 'The controller is the part that decides whether your disks form a redundant array or stay independent volumes. You usually discover the wrong choice at the moment a disk fails and there is no way back.',
            'tr' => 'Denetleyici, disklerinizin yedekli bir dizi mi yoksa bağımsız birimler mi olacağına karar veren parçadır. Yanlış seçimi genellikle bir disk arızalandığında ve geri dönüş kalmadığında fark edersiniz.',
            'ru' => 'Контроллер — компонент, который определяет, будут ли диски образовывать массив с избыточностью или оставаться независимыми томами. Обычно ошибочность выбора обнаруживается в момент отказа диска, когда пути назад уже нет.',
            'az' => 'Kontroller disklərin redundant massiv təşkil etməsini və ya müstəqil bölmələr kimi qalmasını müəyyənləşdirən hissədir. Yanlış seçim adətən disk sıradan çıxdığı və artıq geri dönüş olmadığı anda üzə çıxır.',
            'fr' => 'Le contrôleur détermine si les disques forment une grappe redondante ou restent des volumes indépendants. On découvre généralement une erreur de choix lorsqu’un disque tombe en panne et qu’il est trop tard pour revenir en arrière.',
            'ar' => 'المتحكم هو المكوّن الذي يحدد ما إذا كانت أقراصك ستشكل مصفوفة مزودة بالتكرار أم ستظل وحدات تخزين مستقلة. وعادةً لا تكتشف خطأ الاختيار إلا لحظة تعطل قرص، حين لا يكون هناك سبيل للرجوع.',
        ],
        'guide' => [
            [
                'h' => ['fa' => 'RAID سخت‌افزاری یا HBA؟', 'en' => 'Hardware RAID or HBA?', 'tr' => 'Donanımsal RAID mi HBA mı?', 'ru' => 'Аппаратный RAID или HBA?', 'az' => 'Aparat RAID, yoxsa HBA?', 'fr' => 'RAID matériel ou HBA ?', 'ar' => 'RAID عتادي أم HBA؟'],
                'p' => [
                    'fa' => 'اگر سیستم‌عامل معمولی نصب می‌کنید (ویندوز سرور، لینوکس با ext4 یا XFS)، کنترلر RAID سخت‌افزاری با حافظهٔ کش و باتری پشتیبان انتخاب درست است: نوشتن‌های در راه هنگام قطع برق از دست نمی‌روند. اگر ZFS یا Ceph یا Storage Spaces استفاده می‌کنید، دقیقاً برعکس است: آن‌ها می‌خواهند دیسک را خام ببینند و لایهٔ RAID سخت‌افزاری فقط جلوی کارشان را می‌گیرد. آن‌جا HBA لازم دارید.',
                    'en' => 'If you run a conventional operating system (Windows Server, Linux on ext4 or XFS), a hardware RAID controller with cache and battery backup is the right answer: in-flight writes survive a power cut. If you run ZFS, Ceph or Storage Spaces, the opposite holds — they want to see raw disks, and a hardware RAID layer only obstructs them. There you need an HBA.',
                    'tr' => 'Geleneksel bir işletim sistemi çalıştırıyorsanız (Windows Server, ext4 veya XFS üzerinde Linux), önbellekli ve pil destekli donanımsal RAID denetleyicisi doğru cevaptır: yolda olan yazmalar elektrik kesintisinden sağ çıkar. ZFS, Ceph veya Storage Spaces kullanıyorsanız tam tersi geçerlidir — bunlar diski ham görmek ister ve donanımsal RAID katmanı yalnızca engel olur. Orada HBA gerekir.',
                    'ru' => 'Если вы используете обычную операционную систему (Windows Server, Linux с ext4 или XFS), правильный выбор — аппаратный RAID-контроллер с кэшем и резервным питанием от батареи: незавершённые записи сохраняются при отключении питания. Если вы используете ZFS, Ceph или Storage Spaces, всё наоборот: им нужны диски напрямую, а аппаратный слой RAID только мешает. Здесь необходим HBA.',
                    'az' => 'Ənənəvi əməliyyat sistemi (Windows Server, ext4 və ya XFS üzərində Linux) işlədirsinizsə, keş və ehtiyat batareyası olan aparat RAID kontrolleri düzgün seçimdir: elektrik kəsildikdə tamamlanmamış yazmalar qorunur. ZFS, Ceph və ya Storage Spaces istifadə edirsinizsə, əksinə — onlar diskləri birbaşa görməlidir və aparat RAID qatı yalnız mane olur. Burada HBA lazımdır.',
                    'fr' => 'Si vous utilisez un système d’exploitation classique (Windows Server, Linux sur ext4 ou XFS), le bon choix est un contrôleur RAID matériel doté d’un cache et d’une batterie de secours : les écritures en cours survivent à une coupure de courant. Avec ZFS, Ceph ou Storage Spaces, c’est l’inverse : ces systèmes doivent voir les disques bruts et une couche RAID matérielle ne fait que les gêner. Il vous faut alors un HBA.',
                    'ar' => 'إذا كنت تستخدم نظام تشغيل تقليدياً (Windows Server أو Linux مع ext4 أو XFS)، فإن متحكم RAID العتادي المزود بذاكرة تخزين مؤقت وبطارية احتياطية هو الخيار الصحيح، إذ تُحفظ عمليات الكتابة الجارية عند انقطاع الكهرباء. أما مع ZFS أو Ceph أو Storage Spaces فالعكس صحيح؛ تحتاج هذه الأنظمة إلى الوصول المباشر إلى الأقراص الخام، وطبقة RAID العتادية تعيقها فحسب. وهنا تحتاج إلى HBA.',
                ],
            ],
            [
                'h' => ['fa' => 'AROC و PCIe جای هم نمی‌نشینند', 'en' => 'AROC and PCIe do not interchange', 'tr' => 'AROC ve PCIe yer değiştiremez', 'ru' => 'AROC и PCIe не взаимозаменяемы', 'az' => 'AROC və PCIe qarşılıqlı əvəz edilmir', 'fr' => 'AROC et PCIe ne sont pas interchangeables', 'ar' => 'لا يمكن استبدال AROC بـPCIe أو العكس'],
                'p' => [
                    'fa' => 'کارت AROC روی اسلات اختصاصی مادربرد می‌نشیند و اسلات‌های PCIe را آزاد نگه می‌دارد؛ کارت PCIe در اسلات توسعهٔ معمولی. این دو جای هم نمی‌روند و هر نسل اسلات AROC مخصوص خودش را دارد: P440ar فقط روی Gen9 و P408i-a فقط روی Gen10. پیش از سفارش، نسل سرور را با فهرست سازگاری روی همان محصول تطبیق دهید.',
                    'en' => 'An AROC card mounts in the board’s dedicated slot and leaves your PCIe slots free; a PCIe card goes in an ordinary expansion slot. The two are not interchangeable, and each generation has its own AROC slot: the P440ar is Gen9 only, the P408i-a Gen10 only. Match your server generation against the compatibility list on the product before ordering.',
                    'tr' => 'AROC kart anakartın özel yuvasına takılır ve PCIe yuvalarınızı boş bırakır; PCIe kart sıradan bir genişletme yuvasına girer. İkisi birbirinin yerine geçmez ve her neslin kendi AROC yuvası vardır: P440ar yalnızca Gen9, P408i-a yalnızca Gen10. Sipariş öncesi sunucu neslinizi üründeki uyumluluk listesiyle karşılaştırın.',
                    'ru' => 'Карта AROC устанавливается в специальный слот на плате, оставляя слоты PCIe свободными; карта PCIe ставится в обычный слот расширения. Они не взаимозаменяемы, и у каждого поколения свой слот AROC: P440ar подходит только для Gen9, P408i-a — только для Gen10. Перед заказом сверьте поколение сервера со списком совместимости на странице продукта.',
                    'az' => 'AROC kartı ana platadakı xüsusi yuvaya quraşdırılır və PCIe yuvalarını boş saxlayır; PCIe kartı isə adi genişləndirmə yuvasına yerləşdirilir. Bunlar qarşılıqlı əvəz edilmir və hər nəslin öz AROC yuvası var: P440ar yalnız Gen9, P408i-a isə yalnız Gen10 üçündür. Sifarişdən əvvəl server nəslini məhsulun uyğunluq siyahısı ilə tutuşdurun.',
                    'fr' => 'Une carte AROC se monte dans l’emplacement dédié de la carte mère, laissant les emplacements PCIe libres ; une carte PCIe s’installe dans un emplacement d’extension standard. Elles ne sont pas interchangeables et chaque génération possède son propre emplacement AROC : le P440ar est réservé au Gen9, le P408i-a au Gen10. Avant de commander, comparez la génération du serveur à la liste de compatibilité du produit.',
                    'ar' => 'تُركب بطاقة AROC في الفتحة المخصصة لها على اللوحة الأم وتترك فتحات PCIe شاغرة؛ أما بطاقة PCIe فتُركب في فتحة توسعة عادية. وهما غير قابلتين للتبادل، ولكل جيل فتحة AROC خاصة به: بطاقة P440ar مخصصة لـGen9 فقط، وP408i-a لـGen10 فقط. طابق جيل الخادم مع قائمة توافق المنتج قبل الطلب.',
                ],
            ],
            [
                'h' => ['fa' => 'باتری کش را فراموش نکنید', 'en' => 'Do not forget the cache battery', 'tr' => 'Önbellek pilini unutmayın', 'ru' => 'Не забывайте о батарее кэша', 'az' => 'Keş batareyasını unutmayın', 'fr' => 'N’oubliez pas la batterie du cache', 'ar' => 'لا تنس بطارية ذاكرة التخزين المؤقت'],
                'p' => [
                    'fa' => 'کنترلر RAID بدون باتری یا خازن پشتیبان، حالت نوشتن با کش را خودش غیرفعال می‌کند و به نوشتن مستقیم برمی‌گردد. نتیجه، افت چشمگیر سرعت نوشتن است بی‌آنکه هیچ خطایی ببینید. باتری‌های قدیمی هم بعد از چند سال ظرفیتشان می‌افتد و همین اتفاق تکرار می‌شود؛ وضعیتش در iLO زیر نام Cache Module قابل دیدن است.',
                    'en' => 'Without a battery or capacitor backup, a RAID controller disables write-back caching itself and falls back to write-through. The result is a marked drop in write speed with no error shown anywhere. Old batteries also lose capacity after a few years and cause the same thing; iLO reports the state under Cache Module.',
                    'tr' => 'Pil veya kondansatör desteği olmadan RAID denetleyicisi write-back önbelleklemeyi kendisi devre dışı bırakır ve write-through’a döner. Sonuç, hiçbir yerde hata görünmeden yazma hızında belirgin bir düşüştür. Eski piller de birkaç yıl sonra kapasite kaybeder ve aynı şey tekrarlanır; iLO durumu Cache Module altında bildirir.',
                    'ru' => 'Без резервного питания от батареи или конденсатора RAID-контроллер самостоятельно отключает кэширование write-back и переключается на write-through. В результате скорость записи заметно падает, хотя ошибок нигде не видно. Старые батареи через несколько лет также теряют ёмкость, вызывая тот же эффект; iLO показывает состояние в разделе Cache Module.',
                    'az' => 'Ehtiyat batareya və ya kondensator olmadan RAID kontrolleri write-back keşləməsini özü söndürür və write-through rejiminə keçir. Nəticədə heç bir yerdə xəta göstərilməsə də, yazma sürəti xeyli azalır. Köhnə batareyalar da bir neçə ildən sonra tutumunu itirərək eyni nəticəyə səbəb olur; iLO vəziyyəti Cache Module bölməsində göstərir.',
                    'fr' => 'Sans batterie ni condensateur de secours, le contrôleur RAID désactive de lui-même la mise en cache write-back et revient au mode write-through. La vitesse d’écriture baisse nettement, sans qu’aucune erreur ne s’affiche. Les anciennes batteries perdent aussi leur capacité après quelques années et provoquent le même effet ; iLO indique leur état dans Cache Module.',
                    'ar' => 'من دون بطارية أو مكثف احتياطي يعطل متحكم RAID التخزين المؤقت بنمط write-back تلقائياً ويعود إلى نمط write-through. والنتيجة انخفاض ملحوظ في سرعة الكتابة من دون ظهور أي خطأ. كما تفقد البطاريات القديمة سعتها بعد بضع سنوات، ما يؤدي إلى النتيجة ذاتها؛ يعرض iLO الحالة ضمن Cache Module.',
                ],
            ],
        ],
        'faq' => [
            [
                'q' => ['fa' => 'آیا RAID جای پشتیبان‌گیری را می‌گیرد؟', 'en' => 'Does RAID replace backups?', 'tr' => 'RAID yedeklemenin yerini tutar mı?', 'ru' => 'Заменяет ли RAID резервные копии?', 'az' => 'RAID ehtiyat nüsxələri əvəz edirmi?', 'fr' => 'Le RAID remplace-t-il les sauvegardes ?', 'ar' => 'هل يحل RAID محل النسخ الاحتياطية؟'],
                'a' => [
                    'fa' => 'نه، و این خطرناک‌ترین سوءتفاهم در نگهداری سرور است. RAID فقط در برابر خرابی سخت‌افزاری دیسک محافظت می‌کند. حذف اشتباهی فایل، باج‌افزار، خرابی پایگاه داده، آتش‌سوزی و سرقت — هیچ‌کدام را پوشش نمی‌دهد، چون هرکدام همان لحظه روی همهٔ دیسک‌ها تکرار می‌شود. RAID دسترس‌پذیری می‌دهد، نه بازیابی.',
                    'en' => 'No, and this is the most dangerous misconception in server operations. RAID protects only against a disk failing as hardware. Accidental deletion, ransomware, database corruption, fire and theft are none of them covered, because each replicates across every disk the instant it happens. RAID buys availability, not recovery.',
                    'tr' => 'Hayır ve bu, sunucu işletiminde en tehlikeli yanlış anlamadır. RAID yalnızca diskin donanım olarak arızalanmasına karşı korur. Yanlışlıkla silme, fidye yazılımı, veritabanı bozulması, yangın ve hırsızlık — hiçbiri kapsanmaz, çünkü her biri olduğu anda tüm disklere yansır. RAID erişilebilirlik sağlar, kurtarma değil.',
                    'ru' => 'Нет, и это самое опасное заблуждение в эксплуатации серверов. RAID защищает только от аппаратного отказа диска. Случайное удаление, программы-вымогатели, повреждение базы данных, пожар и кража — ничто из этого не покрывается, поскольку последствия затрагивают все диски. RAID обеспечивает доступность, а не восстановление.',
                    'az' => 'Xeyr, bu, server istismarında ən təhlükəli yanlış təsəvvürdür. RAID yalnız diskin aparat nasazlığından qoruyur. Təsadüfi silinmə, fidyə proqramları, verilənlər bazasının korlanması, yanğın və oğurluqdan qorumur, çünki bunların nəticələri baş verdiyi anda bütün disklərə yayılır. RAID əlçatanlıq təmin edir, bərpa deyil.',
                    'fr' => 'Non, et c’est la plus dangereuse idée reçue dans l’exploitation de serveurs. Le RAID protège uniquement contre la défaillance matérielle d’un disque. Il ne couvre ni la suppression accidentelle, ni les rançongiciels, ni la corruption d’une base de données, ni l’incendie, ni le vol : leurs conséquences affectent tous les disques dès qu’ils surviennent. Le RAID apporte de la disponibilité, pas de la récupération.',
                    'ar' => 'لا، وهذا أخطر مفهوم خاطئ في تشغيل الخوادم. يحمي RAID فقط من تعطل عتاد القرص. ولا يحمي من الحذف غير المقصود أو برمجيات الفدية أو تلف قاعدة البيانات أو الحريق أو السرقة، لأن آثار كل منها تشمل جميع الأقراص فور وقوعها. يتيح RAID استمرارية التوفر، لا استعادة البيانات.',
                ],
            ],
            [
                'q' => ['fa' => 'کدام سطح RAID را انتخاب کنم؟', 'en' => 'Which RAID level should I pick?', 'tr' => 'Hangi RAID seviyesini seçmeliyim?', 'ru' => 'Какой уровень RAID выбрать?', 'az' => 'Hansı RAID səviyyəsini seçim?', 'fr' => 'Quel niveau de RAID choisir ?', 'ar' => 'أي مستوى RAID ينبغي أن أختار؟'],
                'a' => [
                    'fa' => 'برای دیسک سیستم‌عامل، RAID 1 (دو دیسک آینه‌ای) ساده و مطمئن است. برای ذخیره‌سازی عمومی، RAID 10 بهترین تعادل سرعت و امنیت را می‌دهد ولی نصف ظرفیت را می‌گیرد. RAID 5 ظرفیت بیشتری می‌دهد اما با دیسک‌های بزرگ امروزی بازسازی‌اش ساعت‌ها طول می‌کشد و یک خرابی دیگر در همان بازه یعنی از دست رفتن کل آرایه؛ برای دیسک بالای ۴ ترابایت، RAID 6 انتخاب امن‌تری است.',
                    'en' => 'For the OS volume, RAID 1 (two mirrored disks) is simple and dependable. For general storage, RAID 10 gives the best balance of speed and safety but costs half the capacity. RAID 5 yields more usable space, but with today’s large disks a rebuild takes hours, and a second failure in that window loses the whole array; above 4 TB per disk, RAID 6 is the safer choice.',
                    'tr' => 'İşletim sistemi birimi için RAID 1 (iki aynalı disk) basit ve güvenilirdir. Genel depolama için RAID 10 hız ve güvenlik dengesini en iyi kurar ama kapasitenin yarısına mal olur. RAID 5 daha çok kullanılabilir alan verir; ancak bugünün büyük diskleriyle yeniden oluşturma saatler sürer ve bu pencerede ikinci bir arıza tüm diziyi kaybettirir; disk başına 4 TB üzerinde RAID 6 daha güvenlidir.',
                    'ru' => 'Для системного тома RAID 1 (два зеркальных диска) прост и надёжен. Для обычного хранилища RAID 10 обеспечивает наилучший баланс скорости и защиты, но требует половины ёмкости. RAID 5 даёт больше полезного пространства, но с современными большими дисками перестроение занимает часы, и второй отказ за это время приводит к потере всего массива; при ёмкости свыше 4 TB на диск более безопасен RAID 6.',
                    'az' => 'Əməliyyat sistemi bölməsi üçün RAID 1 (iki güzgülənmiş disk) sadə və etibarlıdır. Ümumi yaddaş üçün RAID 10 sürət və təhlükəsizlik arasında ən yaxşı tarazlığı yaradır, lakin tutumun yarısını tələb edir. RAID 5 daha çox istifadə edilə bilən yer verir, amma müasir iri disklərlə yenidən qurulma saatlar çəkir və bu müddətdə ikinci nasazlıq bütün massivin itirilməsinə səbəb olur; disk başına 4 TB-dan yuxarı tutumda RAID 6 daha təhlükəsiz seçimdir.',
                    'fr' => 'Pour le volume système, le RAID 1 (deux disques en miroir) est simple et fiable. Pour le stockage général, le RAID 10 offre le meilleur compromis entre vitesse et sécurité, mais coûte la moitié de la capacité. Le RAID 5 fournit davantage d’espace utilisable, mais avec les gros disques actuels, la reconstruction dure des heures et une deuxième panne pendant cette période fait perdre toute la grappe ; au-delà de 4 TB par disque, le RAID 6 est plus sûr.',
                    'ar' => 'بالنسبة إلى وحدة تخزين النظام، يُعد RAID 1 (قرصان متطابقان بالنسخ المرآتي) بسيطاً وموثوقاً. وللتخزين العام، يحقق RAID 10 أفضل توازن بين السرعة والحماية، لكنه يستهلك نصف السعة. يوفر RAID 5 مساحة أكبر قابلة للاستخدام، إلا أن إعادة البناء تستغرق ساعات مع الأقراص الكبيرة الحالية، ويؤدي تعطل قرص ثانٍ خلال ذلك الوقت إلى فقدان المصفوفة بأكملها؛ ولأكثر من 4 TB لكل قرص، يُعد RAID 6 الخيار الأكثر أماناً.',
                ],
            ],
        ],
    ],

    // ═══════════════════════════════ NIC ═══════════════════════════════
    'nic' => [
        'meta' => [
            'fa' => 'خرید کارت شبکهٔ سرور — کارت ۱، ۱۰، ۲۵ و ۴۰ گیگابیت FlexibleLOM و PCIe برای HPE ProLiant، با تفاوت RJ45 و SFP+ و راهنمای انتخاب ماژول.',
            'en' => 'Buy server network adapters: 1, 10, 25 and 40 Gb FlexibleLOM and PCIe cards for HPE ProLiant, with the RJ45 versus SFP+ distinction and module guidance.',
            'tr' => 'Sunucu ağ kartları: HPE ProLiant için 1, 10, 25 ve 40 Gb FlexibleLOM ve PCIe kartlar — RJ45 ile SFP+ farkı ve modül rehberliğiyle.',
            'ru' => 'Купить серверные сетевые адаптеры: карты FlexibleLOM и PCIe на 1, 10, 25 и 40 Gb для HPE ProLiant, с объяснением различий RJ45 и SFP+ и рекомендациями по модулям.',
            'az' => 'Server şəbəkə adapterləri alın: HPE ProLiant üçün 1, 10, 25 və 40 Gb FlexibleLOM və PCIe kartları — RJ45 ilə SFP+ arasındakı fərq və modul seçimi üzrə tövsiyələrlə.',
            'fr' => 'Achetez des adaptateurs réseau serveur : cartes FlexibleLOM et PCIe de 1, 10, 25 et 40 Gb pour HPE ProLiant, avec distinction entre RJ45 et SFP+ et conseils sur les modules.',
            'ar' => 'اشترِ محولات الشبكة للخوادم: بطاقات FlexibleLOM وPCIe بسرعات 1 و10 و25 و40 Gb لخوادم HPE ProLiant، مع توضيح الفرق بين RJ45 وSFP+ وإرشادات اختيار الوحدات.',
        ],
        'intro' => [
            'fa' => 'اگر سرور شما ماشین مجازی میزبانی می‌کند یا به شبکهٔ ذخیره‌سازی وصل است، پورت یک‌گیگابیتی روی‌برد معمولاً اولین گلوگاهی است که به آن می‌خورید — و ارزان‌ترین ارتقایی که می‌توانید انجام دهید.',
            'en' => 'If your server hosts virtual machines or attaches to a storage network, the onboard gigabit port is usually the first bottleneck you hit — and the cheapest upgrade available to you.',
            'tr' => 'Sunucunuz sanal makine barındırıyorsa veya bir depolama ağına bağlıysa, yerleşik gigabit port genellikle çarptığınız ilk darboğazdır — ve yapabileceğiniz en ucuz yükseltmedir.',
            'ru' => 'Если ваш сервер размещает виртуальные машины или подключён к сети хранения данных, встроенный гигабитный порт обычно первым становится узким местом; при этом его модернизация обходится дешевле всего.',
            'az' => 'Serveriniz virtual maşınları yerləşdirirsə və ya yaddaş şəbəkəsinə qoşulubsa, daxili giqabit portu adətən ilk darboğaz olur — həm də ən ucuz təkmilləşdirmə imkanıdır.',
            'fr' => 'Si votre serveur héberge des machines virtuelles ou se connecte à un réseau de stockage, le port gigabit intégré est généralement le premier goulot d’étranglement et l’amélioration la moins coûteuse à votre portée.',
            'ar' => 'إذا كان خادمك يستضيف آلات افتراضية أو يتصل بشبكة تخزين، فعادة ما يكون منفذ الجيجابت المدمج أول نقطة اختناق تواجهك، كما أن ترقيته هي الأقل تكلفة.',
        ],
        'guide' => [
            [
                'h' => ['fa' => 'RJ45 یا SFP+؟', 'en' => 'RJ45 or SFP+?', 'tr' => 'RJ45 mi SFP+ mı?', 'ru' => 'RJ45 или SFP+?', 'az' => 'RJ45, yoxsa SFP+?', 'fr' => 'RJ45 ou SFP+ ?', 'ar' => 'RJ45 أم SFP+؟'],
                'p' => [
                    'fa' => 'RJ45 با کابل مسی استاندارد کار می‌کند و ماژول جدا نمی‌خواهد؛ ساده‌ترین راه رسیدن به ده گیگابیت اگر فاصله کوتاه باشد. SFP+ ماژول جداگانه لازم دارد ولی برق کمتری مصرف می‌کند، گرمای کمتری تولید می‌کند و برای فاصله‌های بلند و فیبر تنها گزینه است. یک نکتهٔ مهم: بعضی سوییچ‌ها فقط ماژول برند خودشان را می‌پذیرند، پس پیش از خرید ماژول این را چک کنید.',
                    'en' => 'RJ45 runs on ordinary copper with no separate module — the simplest route to ten gigabit over short distances. SFP+ needs a module, but draws less power, runs cooler, and is the only option for long runs and fibre. One important caveat: some switches accept only their own branded modules, so check before buying one.',
                    'tr' => 'RJ45 sıradan bakır kabloyla, ayrı modül olmadan çalışır — kısa mesafede on gigabite en basit yol. SFP+ modül ister ama daha az güç çeker, daha az ısınır ve uzun mesafeler ile fiber için tek seçenektir. Önemli bir uyarı: bazı anahtarlar yalnızca kendi markalı modüllerini kabul eder, almadan önce kontrol edin.',
                    'ru' => 'RJ45 работает по обычному медному кабелю без отдельного модуля — это самый простой путь к десяти гигабитам на коротких расстояниях. SFP+ требует модуля, но потребляет меньше энергии, меньше нагревается и является единственным вариантом для длинных линий и оптоволокна. Важный нюанс: некоторые коммутаторы принимают только фирменные модули, поэтому проверьте это перед покупкой.',
                    'az' => 'RJ45 ayrıca modul olmadan adi mis kabel üzərindən işləyir — qısa məsafələrdə on giqabitə çatmağın ən sadə yoludur. SFP+ modul tələb edir, lakin daha az enerji sərf edir, daha az qızır və uzun xətlər və optik lif üçün yeganə seçimdir. Vacib məqam: bəzi kommutatorlar yalnız öz markalı modullarını qəbul edir, buna görə almamışdan əvvəl yoxlayın.',
                    'fr' => 'RJ45 fonctionne sur cuivre ordinaire sans module séparé : c’est le moyen le plus simple d’atteindre dix gigabits sur de courtes distances. SFP+ nécessite un module, mais consomme moins d’énergie, chauffe moins et constitue la seule option pour les longues distances et la fibre. Attention : certains commutateurs n’acceptent que les modules de leur propre marque ; vérifiez avant d’acheter.',
                    'ar' => 'يعمل RJ45 عبر كابل نحاسي عادي دون وحدة منفصلة، وهو أبسط طريقة للوصول إلى عشرة جيجابت على المسافات القصيرة. ويتطلب SFP+ وحدة، لكنه يستهلك طاقة أقل ويعمل بدرجة حرارة أخفض، وهو الخيار الوحيد للمسافات الطويلة والألياف الضوئية. تنبيه مهم: لا تقبل بعض المبدلات إلا وحدات علامتها التجارية، فتحقق قبل الشراء.',
                ],
            ],
            [
                'h' => ['fa' => 'FlexibleLOM اسلات PCIe را آزاد نگه می‌دارد', 'en' => 'FlexibleLOM keeps your PCIe slots free', 'tr' => 'FlexibleLOM PCIe yuvalarınızı boş bırakır', 'ru' => 'FlexibleLOM оставляет слоты PCIe свободными', 'az' => 'FlexibleLOM PCIe yuvalarını boş saxlayır', 'fr' => 'FlexibleLOM libère vos emplacements PCIe', 'ar' => 'يُبقي FlexibleLOM فتحات PCIe شاغرة'],
                'p' => [
                    'fa' => 'کارت FlexibleLOM روی اسلات اختصاصی مادربرد می‌نشیند، یعنی اسلات‌های PCIe برای کارت گرافیک یا کنترلر ذخیره‌سازی باقی می‌مانند. کارت PCIe در اسلات FlexibleLOM جا نمی‌رود و برعکس. در سرور ۱U که فقط دو یا سه اسلات PCIe دارد، همین تفاوت پیکربندی نهایی را تعیین می‌کند.',
                    'en' => 'A FlexibleLOM card sits in the board’s dedicated slot, which leaves your PCIe slots available for a GPU or a storage controller. A PCIe card does not fit a FlexibleLOM slot, or the other way round. In a 1U server with only two or three PCIe slots, that distinction decides the build.',
                    'tr' => 'FlexibleLOM kart anakartın özel yuvasına oturur; böylece PCIe yuvaları GPU veya depolama denetleyicisi için kalır. PCIe kart FlexibleLOM yuvasına, FlexibleLOM da PCIe yuvasına girmez. Yalnızca iki-üç PCIe yuvası olan 1U sunucuda bu ayrım yapılandırmayı belirler.',
                    'ru' => 'Карта FlexibleLOM устанавливается в выделенный слот на плате, оставляя слоты PCIe доступными для GPU или контроллера хранения. Карта PCIe не подходит к слоту FlexibleLOM, и наоборот. В сервере 1U всего с двумя или тремя слотами PCIe это различие определяет конфигурацию.',
                    'az' => 'FlexibleLOM kartı platadakı xüsusi yuvaya yerləşir və PCIe yuvalarını GPU və ya yaddaş kontrolleri üçün boş saxlayır. PCIe kartı FlexibleLOM yuvasına uyğun gəlmir və əksinə. Yalnız iki və ya üç PCIe yuvası olan 1U serverdə bu fərq konfiqurasiyanı müəyyənləşdirir.',
                    'fr' => 'Une carte FlexibleLOM se loge dans l’emplacement dédié de la carte mère, laissant les emplacements PCIe disponibles pour un GPU ou un contrôleur de stockage. Une carte PCIe ne rentre pas dans un emplacement FlexibleLOM, et inversement. Dans un serveur 1U doté de seulement deux ou trois emplacements PCIe, cette distinction est déterminante.',
                    'ar' => 'تُركب بطاقة FlexibleLOM في الفتحة المخصصة على اللوحة الأم، ما يترك فتحات PCIe متاحة لوحدة GPU أو متحكم تخزين. ولا تلائم بطاقة PCIe فتحة FlexibleLOM والعكس صحيح. وفي خادم 1U لا يضم سوى فتحتين أو ثلاث فتحات PCIe يكون هذا الاختلاف حاسماً في تحديد التكوين.',
                ],
            ],
            [
                'h' => ['fa' => 'دو پورت یعنی افزونگی، نه لزوماً دو برابر سرعت', 'en' => 'Two ports means redundancy, not automatically double speed', 'tr' => 'İki port yedeklilik demektir, otomatik olarak iki kat hız değil', 'ru' => 'Два порта означают резервирование, а не обязательно удвоение скорости', 'az' => 'İki port redundantlıq deməkdir, sürətin avtomatik ikiqat artması deyil', 'fr' => 'Deux ports apportent de la redondance, pas automatiquement le double de débit', 'ar' => 'منفذان يعنيان التكرار الاحتياطي لا مضاعفة السرعة تلقائياً'],
                'p' => [
                    'fa' => 'کارت دو پورته را هم می‌شود برای افزونگی بست (یکی خراب شد، دیگری کار می‌کند) و هم برای پهنای باند بیشتر با LACP. ولی حالت دوم به پیکربندی سمت سوییچ هم نیاز دارد و بدون آن، ترافیک فقط روی یک پورت می‌رود. ضمناً حتی با LACP، یک اتصال TCP منفرد همچنان محدود به یک پورت است؛ سود واقعی وقتی است که چند اتصال هم‌زمان دارید.',
                    'en' => 'A dual-port card can be configured for redundancy (one fails, the other carries on) or for more bandwidth with LACP. The second mode also requires configuration on the switch side; without it, traffic uses a single port only. And even with LACP a single TCP connection is still bound to one port — the real gain appears when you have many concurrent connections.',
                    'tr' => 'Çift portlu kart yedeklilik için (biri arızalanır, diğeri devam eder) veya LACP ile daha fazla bant genişliği için yapılandırılabilir. İkinci mod anahtar tarafında da yapılandırma ister; onsuz trafik yalnızca tek portu kullanır. LACP ile bile tek bir TCP bağlantısı hâlâ tek porta bağlıdır — gerçek kazanç çok sayıda eşzamanlı bağlantıda ortaya çıkar.',
                    'ru' => 'Двухпортовую карту можно настроить для резервирования (один порт отказывает, другой продолжает работать) или увеличения пропускной способности с LACP. Второй режим требует настройки и на стороне коммутатора, иначе трафик идёт только через один порт. Даже при LACP одиночное TCP-соединение привязано к одному порту: реальная выгода появляется при множестве одновременных соединений.',
                    'az' => 'İki portlu kart redundantlıq (biri sıradan çıxanda digəri işləməyə davam edir) və ya LACP ilə daha geniş ötürmə qabiliyyəti üçün konfiqurasiya edilə bilər. İkinci rejim kommutator tərəfində də konfiqurasiya tələb edir; əks halda trafik yalnız bir portdan keçir. Hətta LACP ilə də tək TCP bağlantısı bir porta bağlı qalır — real qazanc çoxlu eyni vaxtlı bağlantı olduqda görünür.',
                    'fr' => 'Une carte à deux ports peut être configurée pour la redondance (si l’un tombe en panne, l’autre prend le relais) ou pour augmenter la bande passante avec LACP. Le second mode nécessite aussi une configuration côté commutateur, sans quoi le trafic n’utilise qu’un seul port. Même avec LACP, une connexion TCP unique reste liée à un port : le gain réel apparaît avec de nombreuses connexions simultanées.',
                    'ar' => 'يمكن إعداد بطاقة ثنائية المنافذ للتكرار الاحتياطي (يتعطل أحدهما ويواصل الآخر العمل) أو لزيادة عرض النطاق باستخدام LACP. ويتطلب الوضع الثاني إعداداً على المبدل أيضاً؛ وإلا فستستخدم حركة البيانات منفذاً واحداً فقط. وحتى مع LACP يظل اتصال TCP واحد مرتبطاً بمنفذ واحد؛ ويظهر المكسب الحقيقي عند وجود اتصالات متزامنة كثيرة.',
                ],
            ],
        ],
        'faq' => [
            [
                'q' => ['fa' => 'برای ۱۰ گیگابیت چه چیزهایی لازم دارم؟', 'en' => 'What do I need for 10 gigabit?', 'tr' => '10 gigabit için neye ihtiyacım var?', 'ru' => 'Что нужно для 10 гигабит?', 'az' => '10 giqabit üçün nə lazımdır?', 'fr' => 'De quoi ai-je besoin pour 10 gigabits ?', 'ar' => 'ماذا أحتاج للوصول إلى 10 جيجابت؟'],
                'a' => [
                    'fa' => 'سه چیز: کارت شبکهٔ ۱۰ گیگابیتی روی سرور، سوییچ با پورت ۱۰ گیگابیتی، و رسانهٔ مناسب — کابل Cat6a برای RJ45 یا ماژول و فیبر (یا کابل DAC) برای SFP+. اگر هرکدام نباشد، اتصال روی سرعت پایین‌تر مذاکره می‌شود بی‌آنکه خطایی ببینید.',
                    'en' => 'Three things: a 10 Gb adapter in the server, a switch with 10 Gb ports, and the right medium — Cat6a cable for RJ45, or a module plus fibre (or a DAC cable) for SFP+. If any one is missing the link simply negotiates down to a lower speed, with no error shown.',
                    'tr' => 'Üç şey: sunucuda 10 Gb kart, 10 Gb portlu bir anahtar ve doğru ortam — RJ45 için Cat6a kablo veya SFP+ için modül ve fiber (ya da DAC kablo). Biri eksikse bağlantı hata göstermeden daha düşük hızda anlaşır.',
                    'ru' => 'Три вещи: адаптер 10 Gb в сервере, коммутатор с портами 10 Gb и подходящая среда передачи — кабель Cat6a для RJ45 либо модуль с оптоволокном (или кабель DAC) для SFP+. Если чего-то не хватает, соединение просто согласует более низкую скорость без сообщения об ошибке.',
                    'az' => 'Üç şey: serverdə 10 Gb adapter, 10 Gb portları olan kommutator və uyğun ötürmə mühiti — RJ45 üçün Cat6a kabeli, yaxud SFP+ üçün modul və optik lif (və ya DAC kabeli). Bunlardan biri çatışmırsa, bağlantı xəta göstərmədən daha aşağı sürətlə razılaşır.',
                    'fr' => 'Trois éléments : un adaptateur 10 Gb dans le serveur, un commutateur doté de ports 10 Gb et le bon support de transmission — câble Cat6a pour RJ45, ou module et fibre (ou câble DAC) pour SFP+. Si l’un manque, la liaison négocie simplement une vitesse inférieure, sans afficher d’erreur.',
                    'ar' => 'ثلاثة أشياء: محول 10 Gb في الخادم، ومبدل بمنافذ 10 Gb، ووسيط نقل مناسب: كابل Cat6a لـRJ45، أو وحدة مع ألياف ضوئية (أو كابل DAC) لـSFP+. إذا غاب أي منها، يتفاوض الرابط تلقائياً على سرعة أقل دون ظهور خطأ.',
                ],
            ],
            [
                'q' => ['fa' => 'کارت ۲۵ گیگابیتی روی سوییچ ۱۰ گیگابیتی کار می‌کند؟', 'en' => 'Will a 25 Gb card work with a 10 Gb switch?', 'tr' => '25 Gb kart 10 Gb anahtarla çalışır mı?', 'ru' => 'Будет ли карта 25 Gb работать с коммутатором 10 Gb?', 'az' => '25 Gb kartı 10 Gb kommutatorla işləyərmi?', 'fr' => 'Une carte 25 Gb fonctionne-t-elle avec un commutateur 10 Gb ?', 'ar' => 'هل تعمل بطاقة 25 Gb مع مبدل 10 Gb؟'],
                'a' => [
                    'fa' => 'بله. کارت SFP28 با ماژول SFP+ ده گیگابیتی روی سوییچ ده گیگابیتی کار می‌کند و روی همان سرعت مذاکره می‌شود. یعنی می‌توانید امروز کارت ۲۵ گیگابیتی بخرید و بعداً که سوییچ را ارتقا دادید بدون تعویض کارت به ۲۵ برسید — و قیمت کارت ۲۵ گیگابیتی استوک اغلب از ۱۰ گیگابیتی بالاتر نیست.',
                    'en' => 'Yes. An SFP28 card with a 10 Gb SFP+ module works against a 10 Gb switch and negotiates at that speed. Which means you can buy a 25 Gb card today and reach 25 later by upgrading only the switch — and used 25 Gb cards often cost no more than 10 Gb ones.',
                    'tr' => 'Evet. SFP28 kart, 10 Gb SFP+ modülle 10 Gb anahtara karşı çalışır ve o hızda anlaşır. Yani bugün 25 Gb kart alıp yalnızca anahtarı yükselterek sonradan 25’e çıkabilirsiniz — ve ikinci el 25 Gb kartlar çoğu zaman 10 Gb olanlardan pahalı değildir.',
                    'ru' => 'Да. Карта SFP28 с модулем 10 Gb SFP+ работает с коммутатором 10 Gb и согласует эту скорость. Это значит, что можно купить карту 25 Gb сейчас и достичь 25 позднее, обновив только коммутатор; к тому же бывшие в употреблении карты 25 Gb часто стоят не дороже карт 10 Gb.',
                    'az' => 'Bəli. 10 Gb SFP+ modulu olan SFP28 kartı 10 Gb kommutatorla işləyir və həmin sürətlə razılaşır. Bu o deməkdir ki, bu gün 25 Gb kartı alıb sonradan yalnız kommutatoru yeniləməklə 25 sürətinə çata bilərsiniz — ikinci əl 25 Gb kartları isə çox vaxt 10 Gb kartlarından baha olmur.',
                    'fr' => 'Oui. Une carte SFP28 avec un module 10 Gb SFP+ fonctionne avec un commutateur 10 Gb et négocie à cette vitesse. On peut donc acheter une carte 25 Gb aujourd’hui et atteindre 25 plus tard en remplaçant uniquement le commutateur ; les cartes 25 Gb d’occasion ne coûtent souvent pas plus cher que celles de 10 Gb.',
                    'ar' => 'نعم. تعمل بطاقة SFP28 المزودة بوحدة 10 Gb SFP+ مع مبدل 10 Gb وتتفاوض على تلك السرعة. وهذا يعني أنه يمكنك شراء بطاقة 25 Gb اليوم والوصول إلى 25 لاحقاً بترقية المبدل فقط، وغالباً لا تكلف بطاقات 25 Gb المستعملة أكثر من بطاقات 10 Gb.',
                ],
            ],
        ],
    ],

    // ═══════════════════════════════ PSU ═══════════════════════════════
    'psu' => [
        'meta' => [
            'fa' => 'خرید منبع تغذیهٔ سرور HPE — پاور هات‌پلاگ ۴۶۰ تا ۱۶۰۰ وات با گواهی Platinum برای ProLiant نسل ۸ تا ۱۱، با تفاوت Common Slot و Flex Slot.',
            'en' => 'Buy HPE server power supplies: 460 W to 1600 W hot-plug Platinum units for ProLiant Gen8–Gen11, with the Common Slot versus Flex Slot distinction explained.',
            'tr' => 'HPE sunucu güç kaynakları: ProLiant Gen8–Gen11 için 460 W–1600 W hot-plug Platinum üniteler — Common Slot ile Flex Slot farkı açıklanmış.',
            'ru' => 'Купить блоки питания серверов HPE: модули Platinum с горячей заменой мощностью от 460 W до 1600 W для ProLiant Gen8–Gen11, с объяснением различий Common Slot и Flex Slot.',
            'az' => 'HPE server enerji təchizatı blokları alın: ProLiant Gen8–Gen11 üçün 460 W-dan 1600 W-a qədər isti dəyişdirilə bilən Platinum bloklar, Common Slot və Flex Slot fərqlərinin izahı ilə.',
            'fr' => 'Achetez des alimentations serveur HPE : blocs Platinum remplaçables à chaud de 460 W à 1600 W pour ProLiant Gen8–Gen11, avec explication des différences entre Common Slot et Flex Slot.',
            'ar' => 'اشترِ مزودات طاقة خوادم HPE: وحدات Platinum قابلة للتبديل أثناء التشغيل بقدرات من 460 W إلى 1600 W لخوادم ProLiant Gen8–Gen11، مع شرح الفرق بين Common Slot وFlex Slot.',
        ],
        'intro' => [
            'fa' => 'منبع تغذیه پرتکرارترین قطعه‌ای است که در سرور می‌سوزد. با دو منبع، سوختن یکی یعنی یک چراغ قرمز؛ با یکی، یعنی قطعی. همیشه سرور را با دو منبع ببندید، حتی اگر یکی برای بارتان کافی باشد.',
            'en' => 'The power supply is the component that fails most often in a server. With two fitted, a failure is a red light; with one, it is an outage. Always build with two, even when a single unit covers your load.',
            'tr' => 'Güç kaynağı bir sunucuda en sık arızalanan bileşendir. İki tane takılıysa arıza kırmızı bir ışıktır; tek taneyle kesintidir. Yükünüz için tek ünite yetse bile daima iki tane ile kurun.',
            'ru' => 'Блок питания — самый часто выходящий из строя компонент сервера. Если установлены два блока, отказ означает красный индикатор; если один — простой. Всегда устанавливайте два, даже если одного достаточно для вашей нагрузки.',
            'az' => 'Enerji təchizatı bloku serverdə ən çox sıradan çıxan hissədir. İki blok quraşdırıldıqda nasazlıq qırmızı işıq, bir blok olduqda isə xidmətin dayanması deməkdir. Bir blok yükünüzü qarşılasa belə, həmişə iki blok quraşdırın.',
            'fr' => 'L’alimentation est le composant qui tombe le plus souvent en panne dans un serveur. Avec deux blocs installés, une panne se traduit par un voyant rouge ; avec un seul, c’est une interruption de service. Installez toujours deux blocs, même si un seul suffit à votre charge.',
            'ar' => 'مزود الطاقة هو المكوّن الأكثر عرضة للأعطال في الخادم. عند تركيب مزودين يُشار إلى العطل بضوء أحمر، أما مع مزود واحد فيتوقف الخادم. احرص دائماً على تركيب مزودين حتى إن كان مزود واحد يكفي لتلبية الحمل.',
        ],
        'guide' => [
            [
                'h' => ['fa' => 'Common Slot و Flex Slot جای هم نمی‌نشینند', 'en' => 'Common Slot and Flex Slot do not interchange', 'tr' => 'Common Slot ve Flex Slot yer değiştiremez', 'ru' => 'Common Slot и Flex Slot не взаимозаменяемы', 'az' => 'Common Slot və Flex Slot qarşılıqlı əvəz edilmir', 'fr' => 'Common Slot et Flex Slot ne sont pas interchangeables', 'ar' => 'لا يمكن استبدال Common Slot بـFlex Slot أو العكس'],
                'p' => [
                    'fa' => 'سرورهای نسل ۶ تا ۸ از منبع Common Slot استفاده می‌کنند و نسل ۹ به بعد از Flex Slot. ابعاد و کانکتورشان متفاوت است و اشتباه‌گرفتنشان یعنی قطعه‌ای که در جایگاه نمی‌رود. روی برچسب هر منبع، نسل‌های سازگار نوشته شده و ما هم روی هر محصول همان را اعلام می‌کنیم.',
                    'en' => 'Gen6 to Gen8 servers use Common Slot supplies; Gen9 onwards use Flex Slot. Their dimensions and connectors differ, and confusing them means a part that will not go in the bay. Compatible generations are printed on every supply’s label, and we state the same on each product.',
                    'tr' => 'Gen6–Gen8 sunucular Common Slot, Gen9 ve sonrası Flex Slot güç kaynağı kullanır. Boyutları ve konnektörleri farklıdır; karıştırmak yuvaya girmeyen bir parça demektir. Uyumlu nesiller her ünitenin etiketinde yazılıdır ve biz de her üründe aynısını belirtiriz.',
                    'ru' => 'Серверы с Gen6 по Gen8 используют блоки питания Common Slot, а начиная с Gen9 — Flex Slot. Их размеры и разъёмы различаются; если их перепутать, блок не войдёт в отсек. Совместимые поколения указаны на этикетке каждого блока питания, и мы указываем те же сведения для каждого товара.',
                    'az' => 'Gen6-dan Gen8-ə qədər serverlər Common Slot bloklarından, Gen9-dan başlayaraq isə Flex Slot bloklarından istifadə edir. Ölçüləri və konnektorları fərqlidir; onları qarışdırdıqda hissə yuvasına oturmur. Uyğun nəsillər hər blokun etiketində yazılıb və biz eyni məlumatı hər məhsulda göstəririk.',
                    'fr' => 'Les serveurs Gen6 à Gen8 utilisent des alimentations Common Slot ; à partir de Gen9, ils utilisent Flex Slot. Les dimensions et les connecteurs diffèrent : une confusion entraîne l’achat d’un bloc qui ne rentre pas dans la baie. Les générations compatibles figurent sur l’étiquette de chaque alimentation, et nous les indiquons aussi sur chaque fiche produit.',
                    'ar' => 'تستخدم خوادم Gen6 إلى Gen8 مزودات Common Slot، وتستخدم خوادم Gen9 وما بعدها Flex Slot. تختلف الأبعاد والموصلات، وإذا خلطت بينهما فلن تلائم القطعة فتحتها. الأجيال المتوافقة مطبوعة على ملصق كل مزود، ونذكر المعلومات نفسها في صفحة كل منتج.',
                ],
            ],
            [
                'h' => ['fa' => 'چند وات کافی است؟', 'en' => 'How many watts is enough?', 'tr' => 'Kaç watt yeterli?', 'ru' => 'Сколько ватт достаточно?', 'az' => 'Neçə vatt kifayətdir?', 'fr' => 'Quelle puissance en watts suffit ?', 'ar' => 'كم واطاً يكفي؟'],
                'p' => [
                    'fa' => 'یک سرور دو پردازنده‌ای معمولی با ۸ تا ۱۲ دیسک زیر بار کامل حدود ۴۰۰ تا ۶۰۰ وات مصرف می‌کند؛ ۸۰۰ وات برای اکثر پیکربندی‌ها با حاشیهٔ امن کافی است. اگر پردازندهٔ بالای ۲۰۰ وات یا کارت گرافیک دارید، به ۱۴۰۰ وات یا بالاتر بروید. منبع بزرگ‌تر از نیاز، برق اضافه مصرف نمی‌کند — فقط در نقطهٔ بهینهٔ بازده خود کار نمی‌کند.',
                    'en' => 'A typical dual-socket server with 8 to 12 drives draws roughly 400 to 600 W at full load; 800 W covers most configurations with safe headroom. With a processor above 200 W or a GPU, move to 1400 W or higher. An oversized supply does not consume extra power — it simply runs away from its efficiency sweet spot.',
                    'tr' => '8–12 diskli tipik bir çift soketli sunucu tam yükte kabaca 400–600 W çeker; 800 W çoğu yapılandırmayı güvenli bir payla karşılar. 200 W üzeri işlemci veya GPU varsa 1400 W ve üzerine çıkın. Gereğinden büyük bir ünite fazladan güç tüketmez — yalnızca verimlilik optimumunun dışında çalışır.',
                    'ru' => 'Типичный двухпроцессорный сервер с 8–12 накопителями потребляет примерно 400–600 W при полной нагрузке; 800 W достаточно для большинства конфигураций с безопасным запасом. При процессоре мощностью свыше 200 W или наличии GPU переходите на 1400 W или выше. Блок питания с избыточной мощностью не потребляет лишнюю энергию — он просто работает вне оптимального диапазона КПД.',
                    'az' => '8–12 diski olan tipik iki prosessorlu server tam yükdə təxminən 400–600 W sərf edir; 800 W əksər konfiqurasiyalar üçün təhlükəsiz ehtiyatla kifayət edir. 200 W-dan yuxarı prosessor və ya GPU olduqda 1400 W və ya daha yüksək gücə keçin. Tələb olunandan güclü blok əlavə enerji sərf etmir — sadəcə optimal səmərəlilik diapazonundan kənarda işləyir.',
                    'fr' => 'Un serveur classique à deux sockets équipé de 8 à 12 disques consomme environ 400 à 600 W à pleine charge ; 800 W suffisent pour la plupart des configurations avec une marge sûre. Avec un processeur dépassant 200 W ou un GPU, optez pour 1400 W ou plus. Une alimentation surdimensionnée ne consomme pas de puissance supplémentaire : elle fonctionne simplement hors de sa plage de rendement optimale.',
                    'ar' => 'يستهلك خادم نموذجي ثنائي المقبس يحتوي على 8 إلى 12 قرصاً نحو 400 إلى 600 W عند الحمل الكامل؛ وتكفي قدرة 800 W لمعظم التكوينات بهامش آمن. إذا كان المعالج يتجاوز 200 W أو وُجدت وحدة GPU، فانتقل إلى 1400 W أو أكثر. لا يستهلك مزود الطاقة ذو القدرة الزائدة طاقة إضافية؛ بل يعمل خارج نطاق كفاءته المثلى.',
                ],
            ],
            [
                'h' => ['fa' => 'دو منبع باید هم‌توان باشند', 'en' => 'Both supplies should be the same wattage', 'tr' => 'İki ünite aynı güçte olmalı', 'ru' => 'Оба блока питания должны иметь одинаковую мощность', 'az' => 'Hər iki enerji təchizatı blokunun gücü eyni olmalıdır', 'fr' => 'Les deux alimentations doivent avoir la même puissance', 'ar' => 'يجب أن يكون المزودان بالقدرة نفسها'],
                'p' => [
                    'fa' => 'اگر دو منبع با توان متفاوت در یک سرور بگذارید، سرور در iLO هشدار می‌دهد و افزونگی را تضمین‌شده نمی‌داند — چون اگر منبع بزرگ‌تر بسوزد، کوچک‌تر ممکن است نتواند کل بار را بردارد. برای همین اگر یک منبع سوخت، جایگزینش باید هم‌توان باشد نه صرفاً «یک پاور دیگر».',
                    'en' => 'Fit two supplies of different wattage and the server warns in iLO and does not treat the redundancy as guaranteed — because if the larger one fails, the smaller may not carry the full load. So when one dies, its replacement must match the wattage, not merely be “another PSU”.',
                    'tr' => 'Farklı güçte iki ünite takarsanız sunucu iLO’da uyarır ve yedekliliği garantili saymaz — çünkü büyük olan arızalanırsa küçük olan tüm yükü taşıyamayabilir. Bu yüzden biri bozulduğunda yerine geleni yalnızca “başka bir güç kaynağı” değil, aynı güçte olmalıdır.',
                    'ru' => 'Если установить два блока разной мощности, сервер выдаст предупреждение в iLO и не будет считать резервирование гарантированным: при отказе более мощного блока менее мощный может не справиться с полной нагрузкой. Поэтому при выходе одного из строя замена должна соответствовать его мощности, а не быть просто «другим PSU».',
                    'az' => 'Fərqli gücdə iki blok quraşdırdıqda server iLO-da xəbərdarlıq edir və redundanlığı təmin edilmiş hesab etmir — çünki daha güclü blok sıradan çıxsa, zəif olan tam yükü daşıya bilməyə bilər. Buna görə biri sıradan çıxdıqda əvəzləyici eyni gücdə olmalıdır, sadəcə «başqa PSU» olmamalıdır.',
                    'fr' => 'Avec deux alimentations de puissances différentes, le serveur émet un avertissement dans iLO et ne considère pas la redondance comme garantie : si le bloc le plus puissant tombe en panne, le plus faible pourrait ne pas supporter la charge entière. Lors d’un remplacement, il faut donc respecter la puissance du bloc défaillant, et non choisir simplement « un autre PSU ».',
                    'ar' => 'عند تركيب مزودين بقدرتين مختلفتين، يصدر الخادم تحذيراً في iLO ولا يعتبر التكرار الاحتياطي مضموناً؛ إذ قد يعجز المزود الأصغر عن تحمل الحمل الكامل إذا تعطل الأكبر. لذلك يجب أن يطابق المزود البديل قدرة المزود المعطل، لا أن يكون مجرد «مزود PSU آخر».',
                ],
            ],
        ],
        'faq' => [
            [
                'q' => ['fa' => 'منبع تغذیه را می‌شود با سرور روشن عوض کرد؟', 'en' => 'Can a power supply be swapped with the server running?', 'tr' => 'Güç kaynağı sunucu çalışırken değiştirilebilir mi?', 'ru' => 'Можно ли заменить блок питания при работающем сервере?', 'az' => 'Server işləyərkən enerji təchizatı blokunu dəyişmək olarmı?', 'fr' => 'Peut-on remplacer une alimentation pendant que le serveur fonctionne ?', 'ar' => 'هل يمكن تبديل مزود الطاقة أثناء تشغيل الخادم؟'],
                'a' => [
                    'fa' => 'بله، به شرط آنکه دو منبع نصب باشد و منبع سالم بتواند بار را تنهایی بردارد. منابع ProLiant هات‌پلاگ‌اند: اهرم را فشار می‌دهید، منبع را بیرون می‌کشید و جدید را جا می‌زنید. اگر فقط یک منبع دارید، بیرون کشیدنش یعنی خاموش شدن سرور.',
                    'en' => 'Yes, provided two are fitted and the healthy one can carry the load alone. ProLiant supplies are hot-plug: press the latch, slide the unit out and seat the new one. With only one supply, pulling it means the server shuts down.',
                    'tr' => 'Evet — iki ünite takılıysa ve sağlam olan yükü tek başına taşıyabiliyorsa. ProLiant üniteleri hot-plug’dır: mandala basın, üniteyi çekin ve yenisini yerleştirin. Tek üniteniz varsa onu çekmek sunucunun kapanması demektir.',
                    'ru' => 'Да, если установлены два блока и исправный способен выдержать нагрузку в одиночку. Блоки питания ProLiant поддерживают горячую замену: нажмите на защёлку, выдвиньте блок и установите новый. Если блок питания всего один, его извлечение выключит сервер.',
                    'az' => 'Bəli, bir şərtlə ki, iki blok quraşdırılmış olsun və sağlam blok yükü təkbaşına daşıya bilsin. ProLiant blokları işlək vəziyyətdə dəyişdirilə bilir: kilidi basın, bloku çıxarın və yenisini yerinə yerləşdirin. Yalnız bir blok olduqda onu çıxarmaq serverin sönməsi deməkdir.',
                    'fr' => 'Oui, à condition que deux blocs soient installés et que celui en bon état puisse supporter la charge à lui seul. Les alimentations ProLiant sont remplaçables à chaud : appuyez sur le loquet, faites coulisser le bloc et insérez le nouveau. Avec une seule alimentation, la retirer provoque l’arrêt du serveur.',
                    'ar' => 'نعم، بشرط تركيب مزودين وأن يتمكن المزود السليم من تحمل الحمل بمفرده. يمكن تبديل مزودات ProLiant أثناء التشغيل: اضغط المزلاج، واسحب الوحدة، وثبّت الوحدة الجديدة. إذا كان هناك مزود واحد فقط فإن سحبه يؤدي إلى إيقاف الخادم.',
                ],
            ],
            [
                'q' => ['fa' => 'گواهی Platinum چه فرقی می‌کند؟', 'en' => 'What difference does a Platinum rating make?', 'tr' => 'Platinum sertifikası ne fark eder?', 'ru' => 'Что даёт сертификация Platinum?', 'az' => 'Platinum sertifikatı nə fərq yaradır?', 'fr' => 'Quelle différence apporte la certification Platinum ?', 'ar' => 'ما الفرق الذي يحدثه تصنيف Platinum؟'],
                'a' => [
                    'fa' => 'بازده Platinum یعنی حدود ۹۴ درصد برق ورودی به سرور می‌رسد و بقیه به گرما تبدیل می‌شود. در برابر یک منبع ۸۵ درصدی، روی سرور ۵۰۰ واتی سالانه حدود ۴۵۰ کیلووات‌ساعت صرفه‌جویی است — و مهم‌تر از هزینهٔ برق، گرمای کمتری که سیستم سرمایش رک باید بیرون ببرد.',
                    'en' => 'A Platinum rating means roughly 94% of the input power reaches the server and the rest becomes heat. Against an 85% unit, on a 500 W server that is about 450 kWh saved per year — and more important than the electricity bill is the heat your rack cooling no longer has to remove.',
                    'tr' => 'Platinum sertifikası, giriş gücünün kabaca %94’ünün sunucuya ulaştığı, kalanın ısıya dönüştüğü anlamına gelir. %85’lik bir üniteye karşı, 500 W’lık bir sunucuda yılda yaklaşık 450 kWh tasarruf demektir — ve elektrik faturasından önemlisi, raf soğutmanızın artık atmak zorunda olmadığı ısıdır.',
                    'ru' => 'Сертификация Platinum означает, что около 94% входной мощности поступает на сервер, а остальное превращается в тепло. По сравнению с блоком с КПД 85% на сервере мощностью 500 W это примерно 450 kWh экономии за год. И важнее счёта за электричество то тепло, которое системе охлаждения стойки больше не приходится отводить.',
                    'az' => 'Platinum sertifikatı giriş enerjisinin təxminən 94%-nin serverə çatması, qalanının isə istiliyə çevrilməsi deməkdir. 85% səmərəliliyi olan blokla müqayisədə 500 W serverdə bu, ildə təxminən 450 kWh qənaət deməkdir. Elektrik hesabından daha vacib məqam isə rack soyutmasının artıq uzaqlaşdırmalı olmadığı istilikdir.',
                    'fr' => 'Une certification Platinum signifie qu’environ 94% de la puissance d’entrée atteint le serveur et que le reste se transforme en chaleur. Par rapport à un bloc à 85%, un serveur de 500 W économise environ 450 kWh par an. Plus importante encore que la facture d’électricité est la chaleur que le refroidissement de la baie n’a plus à évacuer.',
                    'ar' => 'يعني تصنيف Platinum أن نحو 94% من قدرة الدخل تصل إلى الخادم، ويتحول الباقي إلى حرارة. بالمقارنة مع مزود بكفاءة 85%، يوفر ذلك نحو 450 kWh سنوياً لخادم بقدرة 500 W. والأهم من فاتورة الكهرباء هو انخفاض كمية الحرارة التي لم يعد نظام تبريد حامل الخوادم مضطراً إلى إزالتها.',
                ],
            ],
        ],
    ],

    // ═════════════════════════════ CHASSIS ═════════════════════════════
    'chassis' => [
        'meta' => [
            'fa' => 'خرید شاسی بربون سرور HPE ProLiant — DL380 و DL360 نسل ۸ تا ۱۰ بدون پردازنده و حافظه، برای ساخت سرور با پیکربندی دقیقاً دلخواه خودتان.',
            'en' => 'Buy HPE ProLiant barebone chassis: DL380 and DL360 Gen8–Gen10 without processor or memory, to build a server to exactly your own configuration.',
            'tr' => 'HPE ProLiant barebone kasalar: işlemci ve bellek olmadan DL380 ve DL360 Gen8–Gen10 — tam olarak kendi yapılandırmanızla sunucu kurmak için.',
            'ru' => 'Купить корпуса HPE ProLiant barebone: DL380 и DL360 Gen8–Gen10 без процессора и памяти, чтобы собрать сервер точно под свою конфигурацию.',
            'az' => 'HPE ProLiant barebone şassiləri alın: prosessorsuz və yaddaşsız DL380 və DL360 Gen8–Gen10 — serveri məhz öz konfiqurasiyanıza uyğun yığmaq üçün.',
            'fr' => 'Achetez des châssis barebone HPE ProLiant : DL380 et DL360 Gen8–Gen10 sans processeur ni mémoire, pour assembler un serveur exactement selon votre configuration.',
            'ar' => 'اشترِ هياكل HPE ProLiant من نوع barebone: طرازات DL380 وDL360 من Gen8–Gen10 دون معالج أو ذاكرة، لتجميع خادم وفق التكوين الذي تريده تماماً.',
        ],
        'intro' => [
            'fa' => 'بربون یعنی مادربرد، بک‌پلین، فن‌ها و شاسی — بدون پردازنده، حافظه، دیسک و کنترلر. وقتی منطقی است که قطعات را خودتان دارید یا می‌خواهید دقیقاً پیکربندی دلخواهتان را بچینید. اگر سرور آمادهٔ کارکرده می‌خواهید، فهرست سرورهای کامل ما گزینهٔ ساده‌تری است.',
            'en' => 'A barebone is motherboard, backplane, fans and enclosure — no processor, memory, drives or controller. It makes sense when you already hold the parts, or want to build exactly the configuration you have in mind. If you want a ready-to-run used server instead, our complete-server listing is the simpler option.',
            'tr' => 'Barebone; anakart, backplane, fanlar ve muhafaza demektir — işlemci, bellek, disk ve denetleyici hariç. Parçalara zaten sahipseniz veya tam olarak aklınızdaki yapılandırmayı kurmak istiyorsanız mantıklıdır. Çalışmaya hazır ikinci el bir sunucu istiyorsanız komple sunucu listemiz daha basit bir seçenektir.',
            'ru' => 'Barebone — это системная плата, объединительная плата, вентиляторы и корпус, без процессора, памяти, накопителей и контроллера. Это разумный вариант, когда детали у вас уже есть или вы хотите собрать именно задуманную конфигурацию. Если же нужен готовый к работе бывший в употреблении сервер, проще выбрать его в нашем разделе комплектных серверов.',
            'az' => 'Barebone ana plata, arxa bağlantı lövhəsi, ventilyatorlar və korpusdan ibarətdir — prosessor, yaddaş, disklər və kontroller yoxdur. Hissələr artıq sizdədirsə və ya düşündüyünüz konfiqurasiyanı dəqiq yığmaq istəyirsinizsə, bu seçim məntiqlidir. İşə hazır ikinci əl server istəyirsinizsə, tam serverlər siyahımız daha sadə seçimdir.',
            'fr' => 'Un barebone réunit la carte mère, le fond de panier, les ventilateurs et le boîtier, sans processeur, mémoire, disques ni contrôleur. Il est pertinent si vous avez déjà les composants ou souhaitez assembler exactement la configuration prévue. Si vous préférez un serveur d’occasion prêt à fonctionner, notre liste de serveurs complets est l’option la plus simple.',
            'ar' => 'يتألف هيكل barebone من اللوحة الأم واللوحة الخلفية والمراوح والغلاف، دون معالج أو ذاكرة أو أقراص أو متحكم. يناسبك إذا كانت القطع لديك بالفعل أو كنت تريد تجميع التكوين الذي تفكر فيه بدقة. أما إذا أردت خادماً مستعملاً جاهزاً للتشغيل، فقائمتنا للخوادم الكاملة هي الخيار الأبسط.',
        ],
        'guide' => [
            [
                'h' => ['fa' => 'SFF یا LFF — این تصمیم برگشت‌پذیر نیست', 'en' => 'SFF or LFF — this choice does not reverse', 'tr' => 'SFF mi LFF mi — bu seçim geri alınmaz', 'ru' => 'SFF или LFF — этот выбор необратим', 'az' => 'SFF, yoxsa LFF — bu seçim geri qaytarılmır', 'fr' => 'SFF ou LFF : ce choix est irréversible', 'ar' => 'SFF أم LFF — لا يمكن التراجع عن هذا الاختيار'],
                'p' => [
                    'fa' => 'شاسی SFF جایگاه دیسک ۲٫۵ اینچی دارد (معمولاً ۸ تا ۲۴ عدد) و برای IOPS بالا و اس‌اس‌دی ساخته شده. شاسی LFF جایگاه ۳٫۵ اینچی دارد (۱۲ تا ۱۴ عدد) و برای ذخیره‌سازی حجیم. بک‌پلین این دو متفاوت است و تبدیل یکی به دیگری عملاً یعنی خرید شاسی دیگر. پیش از سفارش تصمیم بگیرید سرور را برای سرعت می‌خواهید یا برای حجم.',
                    'en' => 'An SFF chassis takes 2.5-inch bays (typically 8 to 24) and is built for high IOPS and SSDs. An LFF chassis takes 3.5-inch bays (12 to 14) and is built for bulk capacity. Their backplanes differ, and converting one to the other means buying a different chassis in practice. Decide before ordering whether you want the server for speed or for volume.',
                    'tr' => 'SFF kasa 2,5 inç yuvalar alır (tipik olarak 8–24) ve yüksek IOPS ile SSD’ler için tasarlanmıştır. LFF kasa 3,5 inç yuvalar alır (12–14) ve toplu kapasite içindir. Backplane’leri farklıdır ve birini diğerine çevirmek pratikte başka bir kasa almak demektir. Sipariş öncesi sunucuyu hız için mi hacim için mi istediğinize karar verin.',
                    'ru' => 'Корпус SFF рассчитан на отсеки 2,5 дюйма (обычно от 8 до 24) и предназначен для высокого IOPS и SSD. Корпус LFF рассчитан на отсеки 3,5 дюйма (от 12 до 14) и предназначен для большой ёмкости. Их объединительные платы отличаются, и переход с одного формата на другой на практике означает покупку другого корпуса. До заказа решите, нужен вам сервер для скорости или для объёма.',
                    'az' => 'SFF şassisi 2,5 düymlük yuvalara (adətən 8–24) malikdir və yüksək IOPS və SSD üçün nəzərdə tutulur. LFF şassisi 3,5 düymlük yuvalara (12–14) malikdir və böyük tutum üçün hazırlanıb. Arxa bağlantı lövhələri fərqlidir və birini digərinə çevirmək praktikada başqa şassi almaq deməkdir. Sifarişdən əvvəl serverin sürət, yoxsa tutum üçün lazım olduğunu müəyyən edin.',
                    'fr' => 'Un châssis SFF accueille des baies de 2,5 pouces (généralement 8 à 24) et est prévu pour des IOPS élevés et des SSD. Un châssis LFF accueille des baies de 3,5 pouces (12 à 14) et vise la grande capacité. Leurs fonds de panier diffèrent : passer de l’un à l’autre revient en pratique à acheter un autre châssis. Avant de commander, décidez si vous privilégiez la vitesse ou le volume de stockage.',
                    'ar' => 'يستوعب هيكل SFF فتحات بقياس 2.5 بوصة (عادةً من 8 إلى 24)، وهو مصمم لأداء IOPS مرتفع وأقراص SSD. ويستوعب هيكل LFF فتحات بقياس 3.5 بوصة (من 12 إلى 14)، وهو مصمم للسعات الكبيرة. تختلف لوحاتهما الخلفية، وتحويل أحدهما إلى الآخر يعني عملياً شراء هيكل آخر. قرر قبل الطلب ما إذا كنت تحتاج إلى الخادم للسرعة أم للسعة.',
                ],
            ],
            [
                'h' => ['fa' => 'برای راه‌اندازی چه چیزهایی لازم است', 'en' => 'What you need to bring it up', 'tr' => 'Çalıştırmak için gerekenler', 'ru' => 'Что нужно для запуска', 'az' => 'İşə salmaq üçün nə lazımdır', 'fr' => 'Ce qu’il faut pour le mettre en service', 'ar' => 'ما تحتاج إليه لتشغيله'],
                'p' => [
                    'fa' => 'دست‌کم: یک پردازندهٔ سازگار با همان نسل، حافظهٔ ECC مناسب، کنترلر ذخیره‌سازی، دیسک همراه کدی نسل درست، و دو منبع تغذیه. اگر پردازندهٔ بالای ۱۳۵ وات انتخاب کرده‌اید، هیت‌سینک پرکارایی و کیت فن هم اضافه کنید. صفحهٔ هر نسل در همین فروشگاه، قطعات سازگار با آن نسل را یک‌جا فهرست می‌کند.',
                    'en' => 'At minimum: a processor compatible with that generation, suitable ECC memory, a storage controller, drives in correct-generation caddies, and two power supplies. If you picked a processor above 135 W, add the high-performance heatsink and fan kit. Each generation page in this shop lists everything compatible with that generation in one place.',
                    'tr' => 'En az: o nesille uyumlu bir işlemci, uygun ECC bellek, bir depolama denetleyicisi, doğru nesil kızaklarıyla diskler ve iki güç kaynağı. 135 W üzeri bir işlemci seçtiyseniz yüksek performanslı soğutucu ve fan kitini de ekleyin. Bu mağazadaki her nesil sayfası, o nesille uyumlu her şeyi tek yerde listeler.',
                    'ru' => 'Минимум: процессор, совместимый с данным поколением, подходящая память ECC, контроллер хранения данных, накопители в салазках соответствующего поколения и два блока питания. Если выбран процессор мощностью свыше 135 W, добавьте высокопроизводительный радиатор и комплект вентиляторов. На странице каждого поколения в нашем магазине в одном месте перечислены все совместимые компоненты.',
                    'az' => 'Minimum tələblər: həmin nəsillə uyğun prosessor, uyğun ECC yaddaş, yaddaş kontrolleri, düzgün nəslə aid disk çərçivələrində disklər və iki enerji təchizatı bloku. 135 W-dan yuxarı prosessor seçmisinizsə, yüksək performanslı radiator və ventilyator dəstini əlavə edin. Mağazamızın hər nəsil səhifəsi həmin nəsillə uyğun bütün hissələri bir yerdə göstərir.',
                    'fr' => 'Au minimum : un processeur compatible avec la génération, de la mémoire ECC adaptée, un contrôleur de stockage, des disques dans des berceaux de la bonne génération et deux alimentations. Si vous avez choisi un processeur dépassant 135 W, ajoutez le dissipateur haute performance et le kit de ventilateurs. La page de chaque génération dans notre boutique recense tous les éléments compatibles au même endroit.',
                    'ar' => 'الحد الأدنى المطلوب: معالج متوافق مع الجيل، وذاكرة ECC مناسبة، ومتحكم تخزين، وأقراص في حوامل الجيل الصحيح، ومزودا طاقة. إذا اخترت معالجاً تتجاوز قدرته 135 W، فأضف مشتتاً حرارياً عالي الأداء ومجموعة مراوح. تسرد صفحة كل جيل في متجرنا جميع القطع المتوافقة معه في مكان واحد.',
                ],
            ],
            [
                'h' => ['fa' => '۱U یا ۲U؟', 'en' => '1U or 2U?', 'tr' => '1U mu 2U mu?', 'ru' => '1U или 2U?', 'az' => '1U, yoxsa 2U?', 'fr' => '1U ou 2U ?', 'ar' => '1U أم 2U؟'],
                'p' => [
                    'fa' => 'شاسی ۱U مثل DL360 جای کمتری در رک می‌گیرد ولی محدودیت‌های واقعی دارد: اسلات PCIe کمتر، جایگاه دیسک کمتر، فن‌های کوچک‌تر و پرصداتر، و سقف توان حرارتی پایین‌تر. شاسی ۲U مثل DL380 دو برابر جا می‌گیرد ولی تقریباً همه‌چیز در آن راحت‌تر است. اگر هزینهٔ رک برایتان تعیین‌کننده نیست، ۲U انتخاب عملی‌تری است.',
                    'en' => 'A 1U chassis such as a DL360 takes less rack space but carries real limits: fewer PCIe slots, fewer drive bays, smaller and louder fans, and a lower thermal ceiling. A 2U chassis such as a DL380 takes twice the space but makes nearly everything easier. Unless rack cost dominates your decision, 2U is the more practical choice.',
                    'tr' => 'DL360 gibi bir 1U kasa rafta daha az yer kaplar ama gerçek sınırları vardır: daha az PCIe yuvası, daha az disk yuvası, daha küçük ve gürültülü fanlar ve daha düşük termal tavan. DL380 gibi bir 2U kasa iki katı yer kaplar ama neredeyse her şeyi kolaylaştırır. Raf maliyeti kararınızı belirlemiyorsa 2U daha pratik seçimdir.',
                    'ru' => 'Корпус 1U, например DL360, занимает меньше места в стойке, но имеет реальные ограничения: меньше слотов PCIe и отсеков для накопителей, более мелкие и шумные вентиляторы и более низкий предел теплоотвода. Корпус 2U, например DL380, занимает вдвое больше места, но упрощает почти всё. Если стоимость места в стойке не определяет ваш выбор, 2U практичнее.',
                    'az' => 'DL360 kimi 1U şassi rack-də daha az yer tutur, lakin real məhdudiyyətlərə malikdir: daha az PCIe yuvası və disk yuvası, daha kiçik və səsli ventilyatorlar, daha aşağı istilik həddi. DL380 kimi 2U şassi ikiqat yer tutur, amma demək olar ki, hər şeyi asanlaşdırır. Rack sahəsinin qiyməti qərarınızda əsas amil deyilsə, 2U daha praktik seçimdir.',
                    'fr' => 'Un châssis 1U comme le DL360 prend moins de place dans la baie, mais impose de réelles limites : moins d’emplacements PCIe et de baies de disques, des ventilateurs plus petits et bruyants, et un plafond thermique plus bas. Un châssis 2U comme le DL380 occupe deux fois plus de place mais simplifie presque tout. Sauf si le coût de l’espace en baie prime, 2U est le choix le plus pratique.',
                    'ar' => 'يشغل هيكل 1U مثل DL360 مساحة أقل في حامل الخوادم، لكن له قيود حقيقية: فتحات PCIe وفتحات أقراص أقل، ومراوح أصغر وأكثر ضجيجاً، وحد حراري أدنى. يشغل هيكل 2U مثل DL380 ضعف المساحة لكنه يسهّل معظم الأمور. ما لم تكن تكلفة مساحة الحامل هي العامل الحاسم في قرارك، فإن 2U هو الخيار الأكثر عملية.',
                ],
            ],
        ],
        'faq' => [
            [
                'q' => ['fa' => 'بربون بخرم یا سرور کامل؟', 'en' => 'Should I buy a barebone or a complete server?', 'tr' => 'Barebone mu komple sunucu mu almalıyım?', 'ru' => 'Купить barebone или комплектный сервер?', 'az' => 'Barebone, yoxsa tam server almalıyam?', 'fr' => 'Faut-il acheter un barebone ou un serveur complet ?', 'ar' => 'هل أشتري هيكل barebone أم خادماً كاملاً؟'],
                'a' => [
                    'fa' => 'اگر قطعات را از قبل دارید یا پیکربندی خاصی می‌خواهید که آماده پیدا نمی‌شود، بربون ارزان‌تر تمام می‌شود. اگر می‌خواهید سرور همان روز راه بیفتد و تست‌شده تحویل بگیرید، سرور کامل کم‌دردسرتر است — چون سازگاری همهٔ قطعات از پیش تأیید شده و کل دستگاه یک‌جا گارانتی می‌شود.',
                    'en' => 'If you already hold the parts, or want a specific configuration that is not available ready-built, a barebone works out cheaper. If you want the server running the same day and delivered tested, a complete machine is less trouble — compatibility across every part is already proven and the whole unit carries one warranty.',
                    'tr' => 'Parçalara zaten sahipseniz veya hazır bulunmayan özel bir yapılandırma istiyorsanız barebone daha ucuza gelir. Sunucunun aynı gün çalışmasını ve test edilmiş teslim edilmesini istiyorsanız komple makine daha az zahmetlidir — tüm parçaların uyumu önceden kanıtlanmıştır ve ünitenin tamamı tek garanti taşır.',
                    'ru' => 'Если компоненты у вас уже есть или требуется особая конфигурация, недоступная в готовом виде, barebone обойдётся дешевле. Если вы хотите получить протестированный сервер, работающий в тот же день, комплектная машина доставит меньше хлопот: совместимость всех компонентов уже подтверждена, и на весь сервер действует единая гарантия.',
                    'az' => 'Hissələr artıq sizdədirsə və ya hazır şəkildə mövcud olmayan xüsusi konfiqurasiya istəyirsinizsə, barebone daha ucuz başa gəlir. Serverin sınaqdan keçirilmiş şəkildə çatdırılmasını və həmin gün işləməsini istəyirsinizsə, tam server daha az çətinlik yaradır — bütün hissələrin uyğunluğu artıq təsdiqlənib və bütöv qurğuya vahid zəmanət verilir.',
                    'fr' => 'Si vous avez déjà les pièces ou recherchez une configuration précise qui n’existe pas toute montée, un barebone revient moins cher. Si vous souhaitez un serveur testé à la livraison et opérationnel le jour même, une machine complète est plus simple : la compatibilité de chaque composant est déjà vérifiée et l’ensemble bénéficie d’une garantie unique.',
                    'ar' => 'إذا كانت القطع لديك بالفعل أو كنت تريد تكويناً محدداً غير متوفر جاهزاً، فإن هيكل barebone أقل تكلفة. وإذا أردت خادماً مختبراً عند التسليم ويعمل في اليوم نفسه، فإن الجهاز الكامل أقل إزعاجاً؛ فقد ثبت توافق جميع القطع بالفعل ويشمل الجهاز بأكمله ضمان واحد.',
                ],
            ],
        ],
    ],

    // ═══════════════════════════════ GPU ═══════════════════════════════
    'gpu' => [
        'meta' => [
            'fa' => 'خرید کارت گرافیک سرور — NVIDIA Tesla P4، T4 و A2 با خنک‌کاری غیرفعال برای HPE ProLiant، مناسب استنتاج هوش مصنوعی، ترنسکد ویدئو و دسکتاپ مجازی.',
            'en' => 'Buy server GPUs: passively cooled NVIDIA Tesla P4, T4 and A2 for HPE ProLiant — suited to AI inference, video transcoding and virtual desktops.',
            'tr' => 'Sunucu GPU’ları: HPE ProLiant için pasif soğutmalı NVIDIA Tesla P4, T4 ve A2 — yapay zekâ çıkarımı, video kod dönüştürme ve sanal masaüstü için.',
            'ru' => 'Купить серверные GPU: NVIDIA Tesla P4, T4 и A2 с пассивным охлаждением для HPE ProLiant — для инференса ИИ, транскодирования видео и виртуальных рабочих столов.',
            'az' => 'Server GPU-ları alın: HPE ProLiant üçün passiv soyudulan NVIDIA Tesla P4, T4 və A2 — süni intellekt inferensi, video transkodlaşdırma və virtual iş masaları üçün uyğundur.',
            'fr' => 'Achetez des GPU serveur : NVIDIA Tesla P4, T4 et A2 à refroidissement passif pour HPE ProLiant, adaptés à l’inférence IA, au transcodage vidéo et aux bureaux virtuels.',
            'ar' => 'اشترِ وحدات GPU للخوادم: بطاقات NVIDIA Tesla P4 وT4 وA2 ذات التبريد السلبي لخوادم HPE ProLiant، مناسبة لاستدلال الذكاء الاصطناعي وتحويل ترميز الفيديو وأسطح المكتب الافتراضية.',
        ],
        'intro' => [
            'fa' => 'کارت گرافیک سرور فن ندارد: خنک‌کاری را جریان هوای خود شاسی انجام می‌دهد. همین یعنی نمی‌توانید کارت گرافیک دسکتاپ را جایگزینش کنید و انتظار داشته باشید دوام بیاورد.',
            'en' => 'A server GPU has no fan of its own: chassis airflow cools it. That is also why you cannot drop in a desktop graphics card and expect it to survive.',
            'tr' => 'Sunucu GPU’sunun kendi fanı yoktur: onu kasa hava akışı soğutur. Bir masaüstü ekran kartını takıp dayanmasını bekleyememenizin nedeni de budur.',
            'ru' => 'У серверного GPU нет собственного вентилятора: его охлаждает воздушный поток корпуса. Поэтому нельзя просто установить настольную видеокарту и рассчитывать, что она выдержит работу.',
            'az' => 'Server GPU-sunun öz ventilyatoru yoxdur; onu şassidəki hava axını soyudur. Məhz buna görə adi masaüstü videokartı quraşdırıb onun uzun müddət işləyəcəyini gözləmək olmaz.',
            'fr' => 'Un GPU serveur ne possède pas de ventilateur propre : le flux d’air du châssis le refroidit. C’est aussi pourquoi on ne peut pas simplement installer une carte graphique de PC en espérant qu’elle résiste.',
            'ar' => 'لا تملك وحدة GPU المخصصة للخادم مروحة خاصة بها؛ بل يبردها تدفق الهواء داخل الهيكل. ولهذا لا يمكنك تركيب بطاقة رسومات مكتبية وتوقع تحملها ظروف التشغيل.',
        ],
        'guide' => [
            [
                'h' => ['fa' => 'استنتاج یا آموزش؟', 'en' => 'Inference or training?', 'tr' => 'Çıkarım mı eğitim mi?', 'ru' => 'Инференс или обучение?', 'az' => 'İnferens, yoxsa təlim?', 'fr' => 'Inférence ou entraînement ?', 'ar' => 'الاستدلال أم التدريب؟'],
                'p' => [
                    'fa' => 'کارت‌های این دسته برای استنتاج ساخته شده‌اند: اجرای مدل آموزش‌دیده روی درخواست‌های ورودی. برای آموزش مدل‌های بزرگ، حافظهٔ ۸ تا ۱۶ گیگابایتی این کارت‌ها کافی نیست و به رده‌های بالاتر نیاز دارید. اگر کاربردتان ترنسکد ویدئو یا دسکتاپ مجازی است، همین کارت‌ها دقیقاً همان چیزی‌اند که لازم دارید.',
                    'en' => 'The cards in this category are built for inference: running a trained model against incoming requests. For training large models their 8 to 16 GB of memory is not enough and you need a higher tier. If your use case is video transcoding or virtual desktops, these cards are exactly what you want.',
                    'tr' => 'Bu kategorideki kartlar çıkarım için tasarlanmıştır: eğitilmiş bir modeli gelen isteklere karşı çalıştırmak. Büyük modelleri eğitmek için 8–16 GB bellekleri yetmez, daha üst sınıf gerekir. Kullanım amacınız video kod dönüştürme veya sanal masaüstü ise bu kartlar tam olarak aradığınız şeydir.',
                    'ru' => 'Карты этой категории предназначены для инференса: выполнения запросов с помощью обученной модели. Для обучения больших моделей их памяти объёмом 8–16 GB недостаточно, и нужен более высокий класс. Для транскодирования видео или виртуальных рабочих столов эти карты подходят именно для вашей задачи.',
                    'az' => 'Bu kateqoriyadakı kartlar inferens üçün, yəni öyrədilmiş modeldə daxil olan sorğuların icrası üçün hazırlanıb. Böyük modelləri öyrətmək üçün onların 8–16 GB yaddaşı kifayət etmir və daha yüksək sinif lazımdır. Video transkodlaşdırma və ya virtual iş masaları üçün isə bu kartlar məhz ehtiyacınıza uyğundur.',
                    'fr' => 'Les cartes de cette catégorie sont conçues pour l’inférence : exécuter un modèle entraîné sur les requêtes entrantes. Pour entraîner de grands modèles, leurs 8 à 16 GB de mémoire ne suffisent pas ; il vous faut une gamme supérieure. Pour le transcodage vidéo ou les bureaux virtuels, ces cartes répondent précisément à vos besoins.',
                    'ar' => 'صممت بطاقات هذه الفئة للاستدلال، أي تشغيل نموذج مدرّب لمعالجة الطلبات الواردة. ولا تكفي ذاكرتها البالغة 8 إلى 16 GB لتدريب النماذج الكبيرة، لذا تحتاج إلى فئة أعلى. أما لتحويل ترميز الفيديو أو أسطح المكتب الافتراضية، فهي البطاقات المناسبة تماماً.',
                ],
            ],
            [
                'h' => ['fa' => 'شاسی باید آماده باشد', 'en' => 'The chassis has to be ready for it', 'tr' => 'Kasa buna hazır olmalı', 'ru' => 'Корпус должен быть подготовлен', 'az' => 'Şassi buna hazır olmalıdır', 'fr' => 'Le châssis doit être adapté', 'ar' => 'يجب أن يكون الهيكل مهيأً للبطاقة'],
                'p' => [
                    'fa' => 'پیش از سفارش تأیید کنید که شاسی شما کیت جریان هوای GPU دارد و منبع تغذیه‌اش توان کافی. بعضی پیکربندی‌ها به منبع بزرگ‌تر و کیت فن پرکارایی نیاز پیدا می‌کنند، و بدون آن‌ها یا کارت شناسایی نمی‌شود یا زیر بار داغ می‌کند و خودش را عقب می‌کشد.',
                    'en' => 'Before ordering, confirm your chassis has the GPU airflow kit and that the power supply has headroom. Some configurations need a larger supply and the high-performance fan kit; without them the card is either not detected or overheats under load and throttles itself.',
                    'tr' => 'Sipariş öncesi kasanızda GPU hava akış kiti olduğunu ve güç kaynağında pay bulunduğunu doğrulayın. Bazı yapılandırmalar daha büyük ünite ve yüksek performanslı fan kiti ister; bunlar olmadan kart ya algılanmaz ya da yük altında ısınıp kendini kısar.',
                    'ru' => 'Перед заказом убедитесь, что в корпусе есть комплект воздуховодов для GPU, а у блока питания — запас мощности. Некоторым конфигурациям требуется более мощный блок питания и комплект высокопроизводительных вентиляторов; без них карта либо не определяется, либо перегревается под нагрузкой и снижает частоту.',
                    'az' => 'Sifarişdən əvvəl şassidə GPU üçün hava axını dəstinin olduğunu və enerji mənbəyinin kifayət qədər güc ehtiyatına malik olduğunu təsdiqləyin. Bəzi konfiqurasiyalarda daha güclü enerji mənbəyi və yüksək performanslı ventilyator dəsti lazımdır; bunlar olmasa, kart ya aşkarlanmır, ya da yük altında qızır və sürətini azaldır.',
                    'fr' => 'Avant de commander, vérifiez que le châssis dispose du kit de circulation d’air pour GPU et que l’alimentation possède une réserve de puissance. Certaines configurations nécessitent une alimentation plus puissante et le kit de ventilateurs haute performance ; sinon, la carte n’est pas détectée ou surchauffe sous charge et réduit sa fréquence.',
                    'ar' => 'قبل الطلب، تأكد من توفر مجموعة توجيه تدفق الهواء الخاصة بوحدات GPU في الهيكل ومن وجود هامش قدرة في مزود الطاقة. تحتاج بعض التكوينات إلى مزود أقوى ومجموعة مراوح عالية الأداء؛ وبدونهما إما ألا يتعرف الخادم على البطاقة، أو ترتفع حرارتها تحت الحمل فتخفض ترددها تلقائياً.',
                ],
            ],
        ],
        'faq' => [
            [
                'q' => ['fa' => 'کارت گرافیک بازی روی سرور نصب می‌شود؟', 'en' => 'Can I fit a gaming graphics card in a server?', 'tr' => 'Sunucuya oyun ekran kartı takabilir miyim?', 'ru' => 'Можно ли установить игровую видеокарту в сервер?', 'az' => 'Serverə oyun videokartı quraşdıra bilərəmmi?', 'fr' => 'Puis-je installer une carte graphique de jeu dans un serveur ?', 'ar' => 'هل يمكن تركيب بطاقة رسومات للألعاب في خادم؟'],
                'a' => [
                    'fa' => 'از نظر فیزیکی گاهی بله، ولی دو مشکل جدی دارد. اول اینکه کارت دسکتاپ فن خودش را دارد که با جریان هوای جلو-به-عقب شاسی سرور می‌جنگد و نتیجه گرم شدن هر دو است. دوم اینکه درایور سرور و پشتیبانی مجازی‌سازی (vGPU) روی کارت‌های بازی وجود ندارد. برای بار تولیدی، کارت سرور بخرید.',
                    'en' => 'Physically sometimes yes, but with two serious problems. First, a desktop card has its own fan, which fights the front-to-back airflow of a server chassis and leaves both hotter. Second, server drivers and virtualisation support (vGPU) do not exist for gaming cards. For production work, buy a server card.',
                    'tr' => 'Fiziksel olarak bazen evet, ancak iki ciddi sorunla. Birincisi, masaüstü kartının kendi fanı vardır ve sunucu kasasının önden arkaya hava akışıyla çatışır; ikisi de daha sıcak kalır. İkincisi, oyun kartları için sunucu sürücüleri ve sanallaştırma desteği (vGPU) yoktur. Üretim işi için sunucu kartı alın.',
                    'ru' => 'Физически иногда да, но есть две серьёзные проблемы. Во-первых, настольная карта имеет собственный вентилятор, который противодействует потоку воздуха от передней к задней части серверного корпуса, из-за чего нагреваются оба устройства. Во-вторых, для игровых карт нет серверных драйверов и поддержки виртуализации (vGPU). Для рабочих нагрузок в продакшене приобретайте серверную карту.',
                    'az' => 'Fiziki olaraq bəzən mümkündür, lakin iki ciddi problem var. Birincisi, masaüstü kartın öz ventilyatoru server şassisinin öndən arxaya hava axınına qarşı işləyir və hər ikisinin daha çox qızmasına səbəb olur. İkincisi, oyun kartları üçün server drayverləri və virtuallaşdırma dəstəyi (vGPU) yoxdur. İstehsal mühitində istifadə üçün server kartı alın.',
                    'fr' => 'Physiquement, parfois oui, mais avec deux problèmes sérieux. D’abord, le ventilateur propre à une carte de PC contrarie le flux d’air de l’avant vers l’arrière du châssis serveur et augmente la température des deux. Ensuite, les cartes de jeu ne disposent pas de pilotes serveur ni de prise en charge de la virtualisation (vGPU). Pour une utilisation en production, achetez une carte serveur.',
                    'ar' => 'قد يكون تركيبها ممكناً من الناحية المادية أحياناً، لكن هناك مشكلتين جديتين. أولاً، للبطاقة المكتبية مروحة خاصة تعاكس تدفق الهواء من مقدمة هيكل الخادم إلى مؤخرته، مما يرفع حرارة كليهما. ثانياً، لا تتوفر لبطاقات الألعاب برامج تشغيل الخوادم ولا دعم المحاكاة الافتراضية (vGPU). لأعمال بيئة الإنتاج، اشترِ بطاقة مخصصة للخوادم.',
                ],
            ],
        ],
    ],

    // ══════════════════════════════ OTHER ══════════════════════════════
    'other' => [
        'meta' => [
            'fa' => 'خرید متعلقات سرور HPE — کدی دیسک، ریل رک، هیت‌سینک، کیت فن و لایسنس iLO Advanced، همان قطعات کوچکی که نبودشان کل نصب را متوقف می‌کند.',
            'en' => 'Buy HPE server accessories: drive caddies, rack rails, heatsinks, fan kits and the iLO Advanced licence — the small parts whose absence stops an installation dead.',
            'tr' => 'HPE sunucu aksesuarları: disk kızakları, raf rayları, soğutucular, fan kitleri ve iLO Advanced lisansı — yokluğu bir kurulumu durduran küçük parçalar.',
            'ru' => 'Купить аксессуары для серверов HPE: салазки дисков, направляющие для стоек, радиаторы, комплекты вентиляторов и лицензия iLO Advanced — мелкие детали, без которых монтаж останавливается.',
            'az' => 'HPE server aksesuarları alın: disk çərçivələri, rack relsləri, radiatorlar, ventilyator dəstləri və iLO Advanced lisenziyası — çatışmadıqda quraşdırmanı tam dayandıran kiçik hissələr.',
            'fr' => 'Achetez des accessoires serveur HPE : berceaux de disques, rails de rack, dissipateurs thermiques, kits de ventilateurs et licence iLO Advanced — les petites pièces dont l’absence bloque complètement une installation.',
            'ar' => 'اشترِ ملحقات خوادم HPE: حوامل الأقراص، وقضبان الرفوف، والمشتتات الحرارية، ومجموعات المراوح، وترخيص iLO Advanced؛ تلك القطع الصغيرة التي يوقف غيابها عملية التركيب تماماً.',
        ],
        'intro' => [
            'fa' => 'این‌ها قطعاتی هستند که کسی از اول به فکرشان نیست و بعد کل نصب را متوقف می‌کنند: دیسکی که بدون کدی جا نمی‌رود، سروری که بدون ریل نمی‌شود سرویسش کرد، پردازنده‌ای که بدون هیت‌سینک درست خودش را عقب می‌کشد.',
            'en' => 'These are the parts nobody plans for and which then stop an installation dead: a drive that will not seat without a caddy, a server that cannot be serviced without rails, a processor that throttles itself without the right heatsink.',
            'tr' => 'Bunlar kimsenin baştan düşünmediği ve sonra bir kurulumu durduran parçalardır: kızak olmadan oturmayan disk, ray olmadan servis edilemeyen sunucu, doğru soğutucu olmadan kendini kısan işlemci.',
            'ru' => 'Это детали, о которых никто не думает заранее и которые затем останавливают монтаж: диск без салазок не встаёт на место, сервер без направляющих нельзя обслуживать, а процессор без подходящего радиатора снижает частоту.',
            'az' => 'Bunlar əvvəlcədən planlaşdırılmayan, sonra isə quraşdırmanı tam dayandıran hissələrdir: çərçivəsiz yerinə oturmayan disk, relslərsiz texniki xidmət göstərilə bilməyən server və uyğun radiator olmadıqda sürətini azaldan prosessor.',
            'fr' => 'Ce sont les pièces que personne ne prévoit et qui finissent par bloquer l’installation : un disque impossible à insérer sans son berceau, un serveur impossible à entretenir sans rails, un processeur qui réduit sa fréquence sans le bon dissipateur.',
            'ar' => 'هذه هي القطع التي لا يخطط أحد لها مسبقاً، ثم توقف التركيب تماماً: قرص لا يثبت دون حامل، وخادم لا يمكن صيانته دون قضبان، ومعالج يخفض تردده دون المشتت الحراري المناسب.',
        ],
        'guide' => [
            [
                'h' => ['fa' => 'کدی را با نسل سرور سفارش دهید، نه با مدل دیسک', 'en' => 'Order caddies by server generation, not drive model', 'tr' => 'Kızakları disk modeline değil sunucu nesline göre sipariş edin', 'ru' => 'Заказывайте салазки по поколению сервера, а не по модели диска', 'az' => 'Disk çərçivələrini disk modelinə deyil, server nəslinə görə sifariş edin', 'fr' => 'Commandez les berceaux selon la génération du serveur, pas le modèle du disque', 'ar' => 'اطلب حوامل الأقراص حسب جيل الخادم لا طراز القرص'],
                'p' => [
                    'fa' => 'کدی Smart Carrier نسل ۸ تا ۱۰ و کدی Basic Carrier نسل ۱۰ به بعد ظاهر مشابهی دارند و جای هم نمی‌نشینند. تنها معیار درست، نسل خود سرور است. اگر مطمئن نیستید، شمارهٔ سریال سرور را برای ما بفرستید تا مدل دقیق را اعلام کنیم.',
                    'en' => 'The Gen8–Gen10 Smart Carrier and the Gen10-and-later Basic Carrier look alike and do not interchange. The only correct criterion is the server generation itself. If you are unsure, send us the server serial and we will confirm the exact model.',
                    'tr' => 'Gen8–Gen10 Smart Carrier ile Gen10 ve sonrası Basic Carrier birbirine benzer ve yer değiştiremez. Tek doğru ölçüt sunucunun neslidir. Emin değilseniz sunucu seri numarasını gönderin, tam modeli teyit edelim.',
                    'ru' => 'Smart Carrier для Gen8–Gen10 и Basic Carrier для Gen10 и более поздних поколений выглядят похоже, но невзаимозаменяемы. Единственный правильный критерий — поколение самого сервера. Если сомневаетесь, сообщите нам серийный номер сервера, и мы подтвердим точную модель.',
                    'az' => 'Gen8–Gen10 Smart Carrier və Gen10 və sonrakı nəsillərin Basic Carrier çərçivələri bir-birinə bənzəyir, lakin qarşılıqlı əvəz edilmir. Yeganə düzgün meyar serverin öz nəslidir. Əmin deyilsinizsə, serverin seriya nömrəsini bizə göndərin, biz də dəqiq modeli təsdiqləyək.',
                    'fr' => 'Le Smart Carrier des Gen8–Gen10 et le Basic Carrier des Gen10 et générations suivantes se ressemblent, mais ne sont pas interchangeables. Le seul critère correct est la génération du serveur. En cas de doute, communiquez-nous son numéro de série et nous confirmerons le modèle exact.',
                    'ar' => 'يتشابه Smart Carrier الخاص بأجيال Gen8–Gen10 مع Basic Carrier الخاص بجيل Gen10 والأجيال اللاحقة، لكن لا يمكن استبدال أحدهما بالآخر. المعيار الصحيح الوحيد هو جيل الخادم نفسه. إن لم تكن متأكداً، أرسل إلينا الرقم التسلسلي للخادم لنؤكد الطراز الدقيق.',
                ],
            ],
            [
                'h' => ['fa' => 'لایسنس iLO به سریال سرور بسته می‌شود', 'en' => 'The iLO licence binds to the server serial', 'tr' => 'iLO lisansı sunucu seri numarasına bağlanır', 'ru' => 'Лицензия iLO привязана к серийному номеру сервера', 'az' => 'iLO lisenziyası serverin seriya nömrəsinə bağlıdır', 'fr' => 'La licence iLO est liée au numéro de série du serveur', 'ar' => 'يرتبط ترخيص iLO بالرقم التسلسلي للخادم'],
                'p' => [
                    'fa' => 'لایسنس iLO Advanced قابل انتقال به سرور دیگر نیست؛ برای هر دستگاه یکی لازم است. در عوض چیزی که باز می‌کند واقعاً کار اپراتور را عوض می‌کند: کنسول گرافیکی از راه دور، مانت مجازی رسانه و ضبط لحظهٔ کرش — یعنی نصب سیستم‌عامل و رفع خطای بوت بی‌آنکه کسی جلوی رک باشد.',
                    'en' => 'An iLO Advanced licence cannot be moved to another server; you need one per machine. What it unlocks genuinely changes an operator’s day, though: remote graphical console, virtual media mount and crash capture — installing an OS and fixing a boot failure with nobody at the rack.',
                    'tr' => 'iLO Advanced lisansı başka bir sunucuya taşınamaz; makine başına bir tane gerekir. Buna karşılık açtığı şeyler bir operatörün gününü gerçekten değiştirir: uzak grafik konsol, sanal medya bağlama ve çökme kaydı — rafın başında kimse olmadan işletim sistemi kurmak ve açılış hatasını gidermek.',
                    'ru' => 'Лицензию iLO Advanced нельзя перенести на другой сервер; на каждую машину нужна отдельная лицензия. Зато открываемые ею возможности действительно меняют работу оператора: удалённая графическая консоль, подключение виртуальных носителей и запись данных при сбое — можно установить ОС и устранить проблему загрузки без присутствия у стойки.',
                    'az' => 'iLO Advanced lisenziyasını başqa serverə köçürmək olmaz; hər maşın üçün bir lisenziya lazımdır. Bununla belə, açdığı imkanlar operatorun gündəlik işini həqiqətən dəyişir: uzaq qrafik konsol, virtual daşıyıcıların qoşulması və qəza anının qeydə alınması — rack yanında heç kim olmadan əməliyyat sistemini quraşdırmaq və açılış xətasını aradan qaldırmaq.',
                    'fr' => 'Une licence iLO Advanced ne peut pas être transférée vers un autre serveur ; il en faut une par machine. Les fonctions qu’elle débloque changent réellement le quotidien de l’opérateur : console graphique à distance, montage de médias virtuels et capture des incidents — de quoi installer un système et corriger un échec de démarrage sans personne devant le rack.',
                    'ar' => 'لا يمكن نقل ترخيص iLO Advanced إلى خادم آخر؛ تحتاج إلى ترخيص لكل جهاز. لكن الوظائف التي يتيحها تغير فعلياً عمل المشغل اليومي: وحدة تحكم رسومية عن بُعد، وتركيب الوسائط الافتراضية، وتسجيل الأعطال؛ أي تثبيت نظام تشغيل ومعالجة فشل الإقلاع دون وجود أحد عند الرف.',
                ],
            ],
        ],
        'faq' => [
            [
                'q' => ['fa' => 'ریل رک واقعاً لازم است؟', 'en' => 'Are rack rails really necessary?', 'tr' => 'Raf rayları gerçekten gerekli mi?', 'ru' => 'Действительно ли нужны направляющие для стойки?', 'az' => 'Rack relsləri həqiqətən lazımdırmı?', 'fr' => 'Les rails de rack sont-ils vraiment nécessaires ?', 'ar' => 'هل قضبان الرف ضرورية حقاً؟'],
                'a' => [
                    'fa' => 'اگر قرار است هیچ‌وقت به سرور دست نزنید، نه. ولی با ریل کشویی می‌توانید سرور روشن را نیمه بیرون بکشید و دیسک یا فن یا رم را در حال کار عوض کنید. بدون ریل، هر سرویسی یعنی خاموش‌کردن، بازکردن همهٔ کابل‌ها و بیرون‌آوردن کامل دستگاه — و همان‌جاست که به سرور دیگری در رک هم دست می‌زنید.',
                    'en' => 'If you never intend to touch the server, no. But sliding rails let you pull a running server halfway out and swap a drive, a fan or a DIMM while it works. Without them, every service job means powering down, unplugging everything and lifting the whole machine out — which is exactly when you disturb another server in the rack.',
                    'tr' => 'Sunucuya hiç dokunmayacaksanız hayır. Ama kayar raylar, çalışan bir sunucuyu yarıya kadar çekip çalışırken disk, fan veya bellek değiştirmenizi sağlar. Onlar olmadan her servis işi kapatmak, her şeyi sökmek ve makineyi tamamen çıkarmak demektir — raftaki başka bir sunucuyu tam da o sırada rahatsız edersiniz.',
                    'ru' => 'Если вы вообще не собираетесь обслуживать сервер, то нет. Но выдвижные направляющие позволяют наполовину выдвинуть работающий сервер и заменить диск, вентилятор или DIMM во время работы. Без них при каждом обслуживании придётся выключать питание, отсоединять все кабели и поднимать весь сервер целиком — именно в такие моменты легко задеть другой сервер в стойке.',
                    'az' => 'Serverə heç vaxt toxunmaq niyyətiniz yoxdursa, xeyr. Lakin sürüşən relslər işləyən serveri yarıyadək irəli çəkməyə və iş zamanı diski, ventilyatoru və ya DIMM modulunu dəyişməyə imkan verir. Onlarsız hər texniki xidmət üçün serveri söndürmək, hər şeyi ayırmaq və bütöv maşını qaldırıb çıxarmaq lazım gəlir — məhz bu zaman rack-dəki başqa serverə mane olursunuz.',
                    'fr' => 'Si vous ne comptez jamais intervenir sur le serveur, non. Mais des rails coulissants permettent de sortir à moitié un serveur en marche et de remplacer un disque, un ventilateur ou une DIMM pendant son fonctionnement. Sans eux, chaque maintenance exige d’éteindre le serveur, de tout débrancher et de soulever toute la machine, précisément au risque de perturber un autre serveur du rack.',
                    'ar' => 'إن لم تكن تنوي لمس الخادم مطلقاً، فلا. لكن القضبان المنزلقة تتيح سحب الخادم العامل إلى منتصفه واستبدال قرص أو مروحة أو وحدة DIMM أثناء تشغيله. وبدونها تتطلب كل عملية صيانة إيقاف التشغيل وفصل كل التوصيلات ورفع الجهاز بأكمله وإخراجه، وهو الوقت الذي قد تتسبب فيه بإزعاج خادم آخر في الرف.',
                ],
            ],
        ],
    ],

] + (require __DIR__.'/datacenter_content.php');
