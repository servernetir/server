@php
$mode=array_search($slug,array_keys(config('calendar.tools')),true);
$lang=app()->getLocale();
$labels=config('calendar.labels.'.$lang);
$ui=config("calendar.ui.".$lang) ?? (require resource_path("content/calendar-tools.php"))["ui"][$lang];
$default=match($lang){'fa'=>0,'ar'=>2,default=>1};
$birthday = $mode < 2 ? lc([
    'fa' => [
        'title' => 'کارت تولد و مقایسهٔ دو نفر',
        'animal' => 'حیوان سال تولد',
        'sign' => 'برج ماه شمسی',
        'phase' => 'ماه در روز تولد (تقریبی)',
        'weekday' => 'روز تولد',
        'note' => 'چرخهٔ حیوانات با نوروز تغییر می‌کند. برج از ماه شمسی به دست می‌آید. فاز ماه تخمینی است. این نمادها سازگاری عاطفی را پیش‌بینی نمی‌کنند.',
        'save' => 'ذخیرهٔ کارت',
        'share' => 'اشتراک‌گذاری',
        'copy' => 'کپی متن',
        'privacy' => 'کارت بدون سن و تاریخ دقیق ساخته می‌شود.',
        'second' => 'تاریخ تولد نفر دوم',
        'compare' => 'مقایسهٔ دو تولد',
        'gap' => 'اختلاف سن به روز',
        'match' => 'شباهت‌ها',
        'none' => 'نماد مشترکی پیدا نشد.',
        'party' => 'پیشنهاد جشن مشترک',
        'midpoint' => 'میانهٔ دو سالگرد نزدیک به هم در تقویم انتخابی، از امروز به بعد',
        'saveParty' => 'ذخیرهٔ جشن در تقویم',
        'invalid' => 'تاریخ تولد معتبر تا امروز وارد کنید.',
        'studio' => 'متن تبریک شخصی با AI Studio',
        'reminder' => 'یادآوری خودکار تولد با n8n',
        'celebration' => 'جشن مشترک',
        'animals' => ['موش', 'گاو', 'ببر', 'خرگوش', 'نهنگ', 'مار', 'اسب', 'گوسفند', 'میمون', 'خروس', 'سگ', 'خوک'],
        'signs' => ['حمل', 'ثور', 'جوزا', 'سرطان', 'اسد', 'سنبله', 'میزان', 'عقرب', 'قوس', 'جدی', 'دلو', 'حوت'],
        'phases' => ['ماه نو', 'هلال افزاینده', 'تربیع اول', 'کوژ افزاینده', 'ماه کامل', 'کوژ کاهنده', 'تربیع آخر', 'هلال کاهنده'],
    ],
    'en' => [
        'title' => 'Birthday card & two-date comparison',
        'animal' => 'Iranian year animal',
        'sign' => 'Persian month sign',
        'phase' => 'Moon phase (estimate)',
        'weekday' => 'Born on',
        'note' => 'The animal changes at Nowruz. The traditional sign follows the Persian month. Lunar phases are approximate. These symbols cannot predict relationship compatibility.',
        'save' => 'Save card',
        'share' => 'Share',
        'copy' => 'Copy text',
        'privacy' => 'The card omits age and exact date.',
        'second' => 'Second birthday',
        'compare' => 'Compare birthdays',
        'gap' => 'Age gap in days',
        'match' => 'In common',
        'none' => 'No shared symbols.',
        'party' => 'Suggested celebration',
        'midpoint' => 'Midpoint of the closest upcoming birthdays in the selected calendar',
        'saveParty' => 'Save celebration',
        'invalid' => 'Enter a valid birthday no later than today.',
        'studio' => 'Write a birthday greeting with AI Studio',
        'reminder' => 'Automate birthday reminders with n8n',
        'celebration' => 'Shared celebration',
        'animals' => ['Rat', 'Ox', 'Tiger', 'Rabbit', 'Whale', 'Snake', 'Horse', 'Sheep', 'Monkey', 'Rooster', 'Dog', 'Pig'],
        'signs' => ['Aries', 'Taurus', 'Gemini', 'Cancer', 'Leo', 'Virgo', 'Libra', 'Scorpio', 'Sagittarius', 'Capricorn', 'Aquarius', 'Pisces'],
        'phases' => ['New moon', 'Waxing crescent', 'First quarter', 'Waxing gibbous', 'Full moon', 'Waning gibbous', 'Last quarter', 'Waning crescent'],
    ],
    'tr' => [
        'title' => 'Doğum günü kartı ve iki tarihi karşılaştırma',
        'animal' => 'İran takviminde yılın hayvanı',
        'sign' => 'İran takvimine göre burç',
        'phase' => 'Ay evresi (tahmini)',
        'weekday' => 'Doğduğun gün',
        'note' => 'Yılın hayvanı Nevruz’da değişir. Burç, İran takvimindeki aya göre belirlenir. Ay evresi yaklaşık olarak hesaplanır. Bu simgeler ilişki uyumunu göstermez.',
        'save' => 'Kartı kaydet',
        'share' => 'Paylaş',
        'copy' => 'Metni kopyala',
        'privacy' => 'Kartta yaş ve tam tarih yer almaz.',
        'second' => 'İkinci doğum tarihi',
        'compare' => 'Doğum günlerini karşılaştır',
        'gap' => 'Gün olarak yaş farkı',
        'match' => 'Ortak noktalar',
        'none' => 'Ortak simge yok.',
        'party' => 'Birlikte kutlama önerisi',
        'midpoint' => 'Seçilen takvimde birbirine en yakın iki gelecek doğum gününün ortası',
        'saveParty' => 'Kutlamayı kaydet',
        'invalid' => 'Bugünü geçmeyen geçerli bir doğum tarihi girin.',
        'studio' => 'AI Studio ile doğum günü mesajı yaz',
        'reminder' => 'n8n ile doğum günü hatırlatmalarını otomatikleştir',
        'celebration' => 'Ortak kutlama',
        'animals' => ['Fare', 'Öküz', 'Kaplan', 'Tavşan', 'Balina', 'Yılan', 'At', 'Koyun', 'Maymun', 'Horoz', 'Köpek', 'Domuz'],
        'signs' => ['Koç', 'Boğa', 'İkizler', 'Yengeç', 'Aslan', 'Başak', 'Terazi', 'Akrep', 'Yay', 'Oğlak', 'Kova', 'Balık'],
        'phases' => ['Yeni ay', 'Büyüyen hilal', 'İlk dördün', 'Büyüyen şişkin ay', 'Dolunay', 'Küçülen şişkin ay', 'Son dördün', 'Küçülen hilal'],
    ],
    'ar' => [
        'title' => 'بطاقة الميلاد ومقارنة تاريخين',
        'animal' => 'حيوان السنة الإيرانية',
        'sign' => 'برج الشهر الشمسي الإيراني',
        'phase' => 'طور القمر التقريبي',
        'weekday' => 'يوم الميلاد',
        'note' => 'يتغير الحيوان في النوروز ويعتمد البرج على الشهر الإيراني. طور القمر تقريبي ولا تتنبأ الرموز بالتوافق العاطفي.',
        'save' => 'حفظ البطاقة',
        'share' => 'مشاركة',
        'copy' => 'نسخ النص',
        'privacy' => 'لا تتضمن البطاقة العمر أو تاريخ الميلاد الكامل.',
        'second' => 'تاريخ ميلاد الشخص الثاني',
        'compare' => 'مقارنة التاريخين',
        'gap' => 'فارق العمر بالأيام',
        'match' => 'أوجه الشبه',
        'none' => 'لا توجد رموز مشتركة.',
        'party' => 'موعد مقترح للاحتفال معًا',
        'midpoint' => 'منتصف المسافة بين أقرب عيدي ميلاد قادمين في التقويم المختار',
        'saveParty' => 'حفظ الاحتفال',
        'invalid' => 'أدخل تاريخ ميلاد صحيحًا لا يتجاوز اليوم.',
        'studio' => 'اكتب تهنئة مع AI Studio',
        'reminder' => 'أتمتة تذكيرات الميلاد مع n8n',
        'celebration' => 'احتفال مشترك',
        'animals' => ['الفأر', 'الثور', 'النمر', 'الأرنب', 'الحوت', 'الأفعى', 'الحصان', 'الخروف', 'القرد', 'الديك', 'الكلب', 'الخنزير'],
        'signs' => ['الحمل', 'الثور', 'الجوزاء', 'السرطان', 'الأسد', 'السنبلة', 'الميزان', 'العقرب', 'القوس', 'الجدي', 'الدلو', 'الحوت'],
        'phases' => ['المحاق', 'الهلال المتزايد', 'التربيع الأول', 'الأحدب المتزايد', 'البدر', 'الأحدب المتناقص', 'التربيع الأخير', 'الهلال المتناقص'],
    ],
    'fr' => [
        'title' => 'Carte d’anniversaire et comparaison de deux dates',
        'animal' => 'Animal de l’année iranienne',
        'sign' => 'Signe du mois persan',
        'phase' => 'Phase lunaire estimée',
        'weekday' => 'Jour de naissance',
        'note' => 'L’animal change à Norouz. Le signe suit le mois persan. La phase lunaire est approximative. Ces symboles ne prédisent pas la compatibilité amoureuse.',
        'save' => 'Enregistrer la carte',
        'share' => 'Partager',
        'copy' => 'Copier le texte',
        'privacy' => 'La carte ne contient ni âge ni date exacte.',
        'second' => 'Deuxième date de naissance',
        'compare' => 'Comparer les anniversaires',
        'gap' => 'Écart en jours',
        'match' => 'Points communs',
        'none' => 'Aucun symbole commun.',
        'party' => 'Fête à deux',
        'midpoint' => 'À mi-chemin entre les deux prochains anniversaires les plus proches dans le calendrier choisi',
        'saveParty' => 'Ajouter au calendrier',
        'invalid' => 'Indiquez une date de naissance valide, au plus tard aujourd’hui.',
        'studio' => 'Rédiger un message avec AI Studio',
        'reminder' => 'Automatiser les rappels d’anniversaire avec n8n',
        'celebration' => 'Fête à deux',
        'animals' => ['Rat', 'Bœuf', 'Tigre', 'Lapin', 'Baleine', 'Serpent', 'Cheval', 'Mouton', 'Singe', 'Coq', 'Chien', 'Cochon'],
        'signs' => ['Bélier', 'Taureau', 'Gémeaux', 'Cancer', 'Lion', 'Vierge', 'Balance', 'Scorpion', 'Sagittaire', 'Capricorne', 'Verseau', 'Poissons'],
        'phases' => ['Nouvelle lune', 'Premier croissant', 'Premier quartier', 'Gibbeuse croissante', 'Pleine lune', 'Gibbeuse décroissante', 'Dernier quartier', 'Dernier croissant'],
    ],
    'ru' => [
        'title' => 'Открытка и сравнение двух дат рождения',
        'animal' => 'Животное иранского года',
        'sign' => 'Знак персидского месяца',
        'phase' => 'Примерная фаза Луны',
        'weekday' => 'День недели',
        'note' => 'Животное года меняется в Навруз. Знак зависит от месяца иранского календаря. Фаза Луны приблизительная. Символы не предсказывают совместимость в отношениях.',
        'save' => 'Сохранить открытку',
        'share' => 'Поделиться',
        'copy' => 'Копировать текст',
        'privacy' => 'Возраст и точная дата на открытке не указаны.',
        'second' => 'Вторая дата рождения',
        'compare' => 'Сравнить даты',
        'gap' => 'Разница в днях',
        'match' => 'Что совпадает',
        'none' => 'Нет общих символов.',
        'party' => 'День для общего праздника',
        'midpoint' => 'Середина между двумя ближайшими друг к другу предстоящими днями рождения в выбранном календаре',
        'saveParty' => 'Добавить в календарь',
        'invalid' => 'Введите корректную дату рождения не позднее сегодняшнего дня.',
        'studio' => 'Написать поздравление в AI Studio',
        'reminder' => 'Настроить напоминания с n8n',
        'celebration' => 'Общий праздник',
        'animals' => ['Крыса', 'Бык', 'Тигр', 'Кролик', 'Кит', 'Змея', 'Лошадь', 'Овца', 'Обезьяна', 'Петух', 'Собака', 'Свинья'],
        'signs' => ['Овен', 'Телец', 'Близнецы', 'Рак', 'Лев', 'Дева', 'Весы', 'Скорпион', 'Стрелец', 'Козерог', 'Водолей', 'Рыбы'],
        'phases' => ['Новолуние', 'Растущий серп', 'Первая четверть', 'Растущая Луна', 'Полнолуние', 'Убывающая Луна', 'Последняя четверть', 'Убывающий серп'],
    ],
    'az' => [
        'title' => 'Ad günü kartı və iki tarixin müqayisəsi',
        'animal' => 'İran təqvimində ilin heyvanı',
        'sign' => 'İran təqvimi üzrə bürc',
        'phase' => 'Ayın təxmini fazası',
        'weekday' => 'Doğulduğun gün',
        'note' => 'İlin heyvanı Novruzda dəyişir. Bürc İran təqvimindəki aya əsaslanır. Ayın fazası təxminidir. Bu simvollar münasibətlərin uyğunluğunu göstərmir.',
        'save' => 'Kartı saxla',
        'share' => 'Paylaş',
        'copy' => 'Mətni köçür',
        'privacy' => 'Kartda yaş və dəqiq tarix göstərilmir.',
        'second' => 'İkinci doğum tarixi',
        'compare' => 'Ad günlərini müqayisə et',
        'gap' => 'Günlə yaş fərqi',
        'match' => 'Oxşarlıqlar',
        'none' => 'Ortaq simvol yoxdur.',
        'party' => 'Birgə bayram üçün tarix',
        'midpoint' => 'Seçilmiş təqvimdə bir-birinə ən yaxın iki qarşıdakı ad gününün ortası',
        'saveParty' => 'Təqvimə əlavə et',
        'invalid' => 'Bu gündən gec olmayan düzgün doğum tarixi daxil edin.',
        'studio' => 'AI Studio ilə təbrik yaz',
        'reminder' => 'n8n ilə ad günü xatırlatmalarını avtomatlaşdır',
        'celebration' => 'Birgə bayram',
        'animals' => ['Siçan', 'Öküz', 'Pələng', 'Dovşan', 'Balina', 'İlan', 'At', 'Qoyun', 'Meymun', 'Xoruz', 'İt', 'Donuz'],
        'signs' => ['Qoç', 'Buğa', 'Əkizlər', 'Xərçəng', 'Şir', 'Qız', 'Tərəzi', 'Əqrəb', 'Oxatan', 'Oğlaq', 'Dolça', 'Balıqlar'],
        'phases' => ['Yeni ay', 'Böyüyən hilal', 'İlk rüb', 'Böyüyən qabarıq ay', 'Bədirlənmiş ay', 'Kiçilən qabarıq ay', 'Son rüb', 'Kiçilən hilal'],
    ],
]) : [];
$dateExtras = lc([
    'fa' => ["تبدیل تاریخ شمسی به میلادی و برعکس | تاریخ تولد", "تاریخ تولد یا تاریخ امروز را به شمسی، میلادی و قمری مدنی ببینید. روز هفته را پیدا کنید و تاریخ میلادی را به قالب دلخواه فرم کپی کنید.", "محاسبه سن دقیق به شمسی و میلادی | تا تولد بعدی", "سن را به سال، ماه و روز، برای امروز یا یک تاریخ مشخص حساب کنید. تاریخ تولد میلادی را کپی کنید و سه تولد بعدی را در تقویم ذخیره کنید.", "کپی تاریخ میلادی برای فرم‌ها", "قالب را با نمونهٔ داخل فرم تطبیق دهید.", "روز تا این تاریخ", "روز از این تاریخ گذشته", "دوشنبه تا جمعه، با احتساب ابتدا و انتها و بدون کسر تعطیلات"],
    'en' => ["Persian to Gregorian Date Converter | Copy a Date", "Convert Jalali, Gregorian and civil Hijri dates, check the weekday and copy the Gregorian date in ISO, day-first or month-first format.", "Exact Age Calculator | Age on Any Date & Next Birthday", "Calculate age in years, months and days on a date you choose. Copy your Gregorian birth date or save the next three birthdays to your calendar.", "Copy the Gregorian date for a form", "Match the format shown on your form.", "Days until this date", "Days since this date", "Monday to Friday, both endpoints included, holidays not deducted"],
    'tr' => ["İran takviminden Miladi tarihe çevirme | Tarih kopyala", "Şemsi, Miladi ve Hicri tarihleri dönüştürün. Haftanın gününü görün, Miladi tarihi formun istediği biçimde kopyalayın.", "Yaş hesaplama | Yıl, ay, gün ve doğum günü sayacı", "Bugün veya seçtiğiniz bir tarihte kaç yaşında olduğunuzu hesaplayın. Miladi doğum tarihinizi kopyalayın ve sonraki üç doğum gününü takvime ekleyin.", "Form için Miladi tarihi kopyala", "Formdaki örnekle aynı biçimi seçin.", "Bu tarihe kalan gün", "Bu tarihten beri geçen gün", "İlk ve son gün dahil pazartesi–cuma günleri, tatiller düşülmeden"],
    'ru' => ["Перевод дат из персидского календаря в григорианский", "Переведите дату между персидским, григорианским и исламским гражданским календарями. Узнайте день недели и скопируйте дату для анкеты.", "Калькулятор возраста на дату | До дня рождения", "Узнайте возраст в годах, месяцах и днях на выбранную дату. Скопируйте дату рождения и сохраните три ближайших дня рождения в календарь.", "Григорианская дата для анкеты", "Выберите формат по образцу в анкете.", "Дней до даты", "Дней с этой даты", "Дни с понедельника по пятницу включительно, с обеими границами и без вычета праздников"],
    'az' => ["Şəmsi tarixi miladi tarixə çevirin | Tarix çeviricisi", "Şəmsi, miladi və hicri tarixləri çevirin. Həftənin gününü öyrənin və miladi tarixi formaya uyğun formatda köçürün.", "Yaş hesabla | İl, ay, gün və növbəti ad günü", "Seçdiyiniz tarixdə yaşınızı il, ay və günlə hesablayın. Miladi doğum tarixini köçürün və növbəti üç ad gününü təqvimə əlavə edin.", "Forma üçün miladi tarixi köçürün", "Formadakı nümunəyə uyğun formatı seçin.", "Bu tarixə qalan günlər", "Bu tarixdən keçən günlər", "İlk və son gün daxil, bayramlar çıxılmadan bazar ertəsindən cüməyədək günlər"],
    'ar' => ["تحويل التاريخ الهجري والميلادي والشمسي ونسخ النتيجة", "حوّل التاريخ بين الهجري المدني والميلادي والشمسي. اعرف يوم الأسبوع وانسخ التاريخ الميلادي بالصيغة المطلوبة في النموذج.", "حساب العمر بالهجري والميلادي | كم بقي لعيد ميلادك؟", "احسب عمرك بالسنوات والأشهر والأيام في تاريخ محدد. انسخ تاريخ ميلادك بالميلادي وأضف أعياد ميلادك الثلاثة المقبلة إلى التقويم.", "نسخ التاريخ الميلادي للنماذج", "اختر الصيغة المطابقة للمثال في النموذج.", "الأيام المتبقية لهذا التاريخ", "الأيام المنقضية منذ هذا التاريخ", "أيام الاثنين إلى الجمعة مع احتساب الطرفين دون خصم العطل"],
    'fr' => ["Convertir une date persane en date grégorienne", "Convertissez les dates des calendriers persan, grégorien et hégirien civil. Vérifiez le jour de la semaine et copiez la date au format du formulaire.", "Calcul d’âge à une date précise et prochain anniversaire", "Calculez votre âge en années, mois et jours à la date de votre choix. Copiez votre date de naissance et ajoutez les trois prochains anniversaires au calendrier.", "Copier la date grégorienne pour un formulaire", "Choisissez le format indiqué sur le formulaire.", "Jours avant cette date", "Jours depuis cette date", "Du lundi au vendredi, dates incluses, sans déduire les jours fériés"],
]);
@endphp
@if($mode === 0 || $mode === 1)
@section('title'){{ $dateExtras[$mode*2] }} — {{ __('ui.brand') }}@overwrite
@section('description'){{ $dateExtras[$mode*2+1] }}@overwrite
@endif
@push('head')
<style>
.wt-date{--soft:#aabbd2;--edge:#354660;--field:#121f32;--paper:#0e1727;--tag:#75e8fa}
[data-theme=light] .wt-date{--soft:#435674;--edge:#c4d2e3;--field:#f5f9ff;--paper:white;--tag:#075e91}
.wt-date .container{max-width:1120px}
.wt-date .wt-layout{display:block}
.wt-date .wt-head{display:grid;grid-template-columns:auto minmax(0,1fr) auto;gap:14px;margin:0 0 20px}
.wt-date .wt-head p{max-width:none;color:var(--soft);line-height:1.75}
.wt-date .wt-app{background:none;border:0;padding:0}
.wt-date .wt-note{margin:12px 4px;color:var(--soft)}
.wt-date .wt-content{max-width:none;margin:34px 0}
.wt-date .wt-sec{margin-bottom:26px}
.wt-date .wt-sec p,.wt-date .blog-crumbs{color:var(--soft)}
.wt-date .wt-sec h2{line-height:1.65}
#sn-date{display:grid;grid-template-columns:1fr 1.03fr;gap:12px;line-height:1.65;font-size:15px;isolation:isolate}
#sn-date *{box-sizing:border-box;min-width:0}
#sn-date [hidden]{display:none!important}
#sn-date :is(button,input,select),.dt-nav a{font:inherit;line-height:1.45;border:1px solid var(--edge);background:var(--field);color:var(--text);border-radius:12px;min-height:44px;padding:8px 13px;margin:0;width:auto}
#sn-date :is(button,select),.dt-nav a{cursor:pointer;transition:background .16s,border-color .16s;overflow-wrap:anywhere}
#sn-date :is(button,select,input):hover,.dt-nav a:hover{border-color:var(--cyan)}
#sn-date :focus-visible,.dt-nav a:focus-visible{outline:3px solid #30b8e4;outline-offset:3px}
#sn-date .dt-entry,.dt-panel{padding:clamp(16px,2vw,26px);border:1px solid var(--edge);border-radius:24px;display:flex;flex-direction:column;gap:16px;background:var(--paper);box-shadow:0 14px 40px #02061712}
#sn-date .dt-tabs{display:grid;grid-template-columns:repeat(3,1fr);background:var(--field);border-radius:16px;padding:4px;gap:3px}
#sn-date .dt-tabs button{border:1px solid transparent;background:none;color:var(--soft);font-size:14px;font-weight:600;padding:6px}
#sn-date .dt-tabs button[aria-pressed=true]{color:var(--tag);border-color:#2ab1d28c;background:#0fa6de1c}
#sn-date fieldset{margin:0;padding:0;border:0}
#sn-date legend{padding:0;margin:0 0 6px;font-weight:700;font-size:15px}
.dt-fields{display:grid;grid-template-columns:1fr 1.55fr .82fr;gap:10px}
#sn-date label{display:grid;gap:5px;font-size:13px;color:var(--soft)}
#sn-date input,#sn-date select{font-size:17px;text-align:center;width:100%;padding:8px 4px;min-height:49px;appearance:auto}
#sn-date select{font-size:16px;background-image:none}
#sn-date input::placeholder{color:var(--soft);opacity:.74}
#sn-date [aria-invalid=true]{border-color:var(--danger)}
#dt-error{color:var(--danger);font-size:14px}
.dt-quick,.dt-actions,.dt-top,.dt-line,.dt-nav{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
#sn-date .dt-quick button{font-size:13px;color:var(--tag);border-radius:24px;padding:7px 12px}
.dt-actions{margin-top:auto}
#sn-date .dt-actions button{min-height:48px;font-weight:600}
#sn-date [data-run]{flex:1;background:linear-gradient(112deg,#0862ce,#4947cf);border-color:transparent;color:#fff;box-shadow:0 6px 20px #2563eb26}
#sn-date [data-run]:hover{filter:brightness(1.12)}
#sn-date .dt-panel{--edge:#91c9ef55;--field:#ffffff0b;--text:#fff;--soft:#c7dcf3;--tag:#77f5d9;color:#fff;background:radial-gradient(ellipse at 98% -18%,#156179 0,transparent 58%),radial-gradient(ellipse at 0% 115%,#36377a,transparent 52%),#101f3e;scroll-margin-top:155px}
.dt-top,.dt-line{justify-content:space-between}
.dt-top{min-height:44px;color:#99f2ff}
#sn-date .dt-panel button{font-size:13px;color:#fff}
.dt-answer:not(:empty),.dt-welcome{flex:1;display:flex;flex-direction:column;justify-content:center;gap:12px}
.dt-welcome{align-items:center;text-align:center;padding:8px 0}
.dt-welcome strong{font-size:19px}
.dt-welcome span,.dt-line span,.dt-block small,.dt-stat span,.dt-panel summary{font-size:13px;color:var(--soft)}
.dt-line{gap:4px 14px;font-size:14px}
.dt-line b{color:#fff;font-size:15px}
.dt-block{display:grid;grid-template-columns:1fr auto;align-items:center;gap:4px 8px;padding:10px 0}
.dt-block+.dt-block,.dt-extra{border-top:1px solid #aecbf333;padding-top:14px}
.dt-block strong{font-size:16px;line-height:1.7;color:#fff;display:block}
#sn-date .dt-block button{min-height:44px;color:var(--tag);font-variant-numeric:tabular-nums;padding-inline:9px}
.dt-metrics{display:grid;grid-template-columns:repeat(3,1fr);gap:8px}
.dt-stat{display:grid;text-align:center;align-content:center;gap:2px;background:#a5d6ff0e;border:1px solid #beeaff29;padding:12px 2px;border-radius:16px}
.dt-stat b{font-size:clamp(23px,2.4vw,36px);line-height:1.35;color:var(--tag)}
.dt-progress{height:8px;background:#071733;border-radius:99px;overflow:hidden}
.dt-progress i{height:100%;display:block;background:linear-gradient(90deg,#67c9ff,#60efcc);border-radius:inherit}
.dt-panel summary{cursor:pointer;color:var(--tag);padding:10px 0}
.dt-panel details .dt-line{margin-block:6px}
#sn-date .dt-answer:not(:empty)+.dt-welcome{display:none}
.wt-date .dt-nav{padding:0;background:none;margin:18px 0;position:static}
.wt-date .dt-nav a{flex:1;text-align:center;font-size:14px;display:grid;place-items:center}
.wt-date .dt-nav a[aria-current]{background:#13abc216;color:var(--tag);border-color:#13abc27d}
@media(max-width:850px){
#sn-date{grid-template-columns:1fr}
.wt-date .wt-head{grid-template-columns:1fr;margin:0 0 12px}
.wt-date .wt-head-ic,.wt-date .wt-free{display:none}
.wt-date .wt-head h1{font-size:22px;line-height:1.6}
.wt-date .wt-head p{font-size:13px}
.wt-date .dt-nav{display:grid;grid-template-columns:1fr 1fr}
#sn-date .dt-entry,#sn-date .dt-panel{gap:12px;border-radius:19px}
.dt-welcome svg{height:66px}
}
@media(max-width:640px){
.wt-wrap.wt-date{padding-top:155px}
.wt-date .blog-crumbs{margin-bottom:10px;font-size:12px}
.wt-date .container{width:calc(100% - 24px);padding-inline:0}
#sn-date .dt-entry,#sn-date .dt-panel{padding:14px}
#sn-date .dt-quick button{padding-inline:9px}
.dt-fields{gap:6px;grid-template-columns:.94fr 1.55fr .7fr}
#sn-date .dt-tabs button{font-size:13px;padding:4px}
.dt-block strong{font-size:14px}
.dt-stat b{font-size:22px}
}
@media(max-width:385px){.dt-block{grid-template-columns:1fr}.wt-wrap.wt-date{padding-top:164px}}
@media(prefers-reduced-motion:no-preference){.dt-answer:not(:empty)>*{animation:dt-arrive .25s ease-out}@keyframes dt-arrive{from{opacity:.55;transform:translateY(4px)}}}

.wt-date .wt-main .dt-panel .dt-save{width:100%;margin-top:8px;color:#99f2ff}
.wt-date .wt-main .dt-panel details[open] summary{font-weight:600}
.wt-date .dt-answer .dt-line b{overflow-wrap:anywhere}
.wt-date .dt-answer .dt-block small{color:#c3d6ee}
.wt-date .dt-panel .dt-answer small{font-size:13px;color:#c7dcf3}
@media(min-width:851px){.wt-date>.container .wt-main{max-width:1120px;margin-inline:auto}.wt-date>.container .blog-crumbs{max-width:1120px;margin-inline:auto}}
@media(max-width:480px){.dt-panel .dt-answer .dt-block{grid-template-columns:1fr auto}.dt-block strong{font-size:13px}#sn-date .dt-block button{font-size:12px;padding-inline:6px}.dt-line b{font-size:14px}}

#sn-date .dt-formats{display:grid;gap:8px;margin-top:6px}
#sn-date .dt-formats button{display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;padding:8px 12px;gap:4px 10px;font-variant-numeric:tabular-nums}
#sn-date .dt-formats b{color:#99f2ff;font-size:15px}
#sn-date .dt-formats code{font:12px monospace;color:#d1e2fa}
#sn-date .dt-formats button:hover{background:#157e9538}
#sn-date .dt-extra summary{cursor:pointer;min-height:44px;display:list-item;line-height:1.8}
#sn-date .dt-line span{flex:1 1 9rem;overflow-wrap:anywhere}
@if($mode < 2)
#sn-date .dt-birthday{border-radius:18px;padding:3px 14px;background:linear-gradient(128deg,#4946a751,#116b783d);border:1px solid #8fcdfb59;min-width:0;overflow-wrap:anywhere}
#sn-date .dt-birthday[hidden]{display:none}
#sn-date .dt-birthday summary{font-size:15px;font-weight:700;color:#98ffea;padding:12px 0}
#sn-date .dt-birth-body,#sn-date .dt-pair:not(:empty),#sn-date .dt-studio{display:grid;gap:12px;padding-block:8px 16px}
#sn-date .dt-stars{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,145px),1fr));gap:8px}
#sn-date .dt-stars>div{background:#081c39a6;border-radius:15px;padding:12px;display:grid;align-content:start;gap:4px}
#sn-date .dt-stars strong{font-size:17px;color:#ffecb9}
#sn-date .dt-birthday small{color:#d8e6ff;line-height:1.8;font-size:13px}
#sn-date .dt-birthday button{min-height:44px;white-space:normal;line-height:1.6}
#sn-date .dt-birthday .dt-quick button:first-child{color:#102143;background:#86f5d9;font-weight:700}
#sn-date .dt-duo,#sn-date .dt-studio{border-top:1px solid #b4dbfe40}
#sn-date .dt-duo fieldset{margin-block:8px 14px;min-inline-size:0}
#sn-date .dt-duo select,#sn-date .dt-duo input{background:#0d203d;color:white;width:100%;min-width:0}
#sn-date .dt-duo label{min-width:0}
#sn-date .dt-pair{font-size:14px}
#sn-date .dt-pair b{color:#ffeabc}
#sn-date .dt-studio a{color:#98eeff;text-decoration:underline;text-underline-offset:4px;font-size:14px;line-height:1.85}
#sn-date .dt-birthday :focus-visible{outline:2px solid #ffe39e;outline-offset:3px}
@endif
</style>
@endpush
<div id="sn-date" lang="{{ $lang }}" data-mode="{{ $mode }}" data-formats="{{ json_encode(array_slice($dateExtras,4)) }}" data-slug="{{ $slug }}" data-labels="{{ json_encode($labels) }}" data-ui="{{ json_encode($ui) }}">
  <div class="dt-entry">
    <div class="dt-tabs" role="group" aria-label="{{ $labels[16] }}">
    @foreach([0,1,2] as $i)
      <button type="button" aria-pressed="{{ $default===$i?'true':'false' }}" data-cal="{{ $i }}">{{ $labels[$i] }}</button>
    @endforeach
    </div>
    @foreach(match($mode){1=>[3,5],2=>[4,5],default=>[4]} as $key)
    <fieldset>
      <legend>{{ $mode===0?$ui[4]:($mode===1&&$key===5?$ui[5]:$labels[$key]) }}</legend>
      <div class="dt-fields">
        <label>{{ $labels[8] }}<input inputmode="numeric" dir="ltr" autocomplete="off" maxlength="4" placeholder="{{ [1370,1990,1410][$default] }}"></label>
        <label>{{ $labels[9] }}<select data-native-select><option value="">—</option></select></label>
        <label>{{ $labels[10] }}<input inputmode="numeric" dir="ltr" autocomplete="off" maxlength="2" placeholder="01"></label>
      </div>
    </fieldset>
    @endforeach
    @if($mode===3)
    <label>{{ $labels[18] }}<input data-offset dir="ltr" autocomplete="off" value="30" maxlength="7"></label>
    @endif
    <div class="dt-quick">
      @if($mode===0)
      <button type="button" data-step="-1">{{ $ui[6] }}</button>
      @elseif($mode===1)
      <button type="button" data-example>{{ $ui[8] }}</button>
      @elseif($mode===2)
      <button type="button" data-swap>⇄ {{ $ui[9] }}</button>
      @else
      @foreach([-30,7,30,90] as $amount)
      <button type="button" data-preset="{{ $amount }}"><bdi dir="ltr">{{ $amount>0?'+':'' }}{{ $amount }}</bdi></button>
      @endforeach
      @endif
      <button type="button" data-now>{{ $mode===1||$mode===2?$ui[10]:$labels[6] }}</button>
      @if($mode===0)<button type="button" data-step="1">{{ $ui[7] }}</button>@endif
    </div>
    <div role="alert" id="dt-error" hidden></div>
    <div class="dt-actions">
      <button type="button" data-run>{{ $mode===0?$ui[0]:($mode===1?$ui[1]:$labels[7]) }}</button>
      <button type="button" data-reset>{{ $ui[11] }}</button>
    </div>
  </div>
  <div class="dt-panel" tabindex="-1">
    <div class="dt-top"><strong>{{ $ui[12] }}</strong><button type="button" data-copy hidden>{{ $labels[15] }}</button></div>
    <div class="dt-answer" aria-live="polite" aria-atomic="true"></div>
    <div class="dt-welcome">
      <svg viewBox="0 0 164 112" width="154" height="105" aria-hidden="true" fill="none" stroke-linecap="round" stroke-linejoin="round">
        <circle cx="82" cy="56" r="51" fill="#36dbff" fill-opacity=".08"/>
        <g transform="rotate(-8 80 55)" stroke="#77e9ff" stroke-width="3">
          <rect x="41" y="21" width="78" height="72" rx="13" fill="#153661"/>
          <path d="M42 43h76M61 14v15m38-15v15"/>
          <path d="M58 57h3m12 0h3m12 0h3m12 0h2M58 74h3m12 0h3" stroke-width="6"/>
        </g>
        <circle cx="111" cy="80" r="21" fill="#58efd1"/>
        <path d="M111 67v13l8 5" stroke="#113755" stroke-width="4"/>
        <path d="M22 48h12m-6-6v12m104-28h14m-7-7v14M28 86h6" stroke="#c3b4ff" stroke-width="3"/>
      </svg>
      <strong>{{ $ui[13] }}</strong><span>{{ $ui[14] }}</span>
    </div>
    @if($mode < 2)
    <details class="dt-birthday" hidden>
      <summary>✦ {{ $birthday['title'] }}</summary>
      <div class="dt-birth-body"></div>
      <div class="dt-studio">
        <a data-family="ai-studio" href="{{ lroute('ai.studio') }}">{{ $birthday['studio'] }}</a>
        @if($mode === 1)
        <a data-family="n8n" href="{{ lroute('cloud.location','n8n') }}">{{ $birthday['reminder'] }}</a>
        @endif
      </div>
    </details>
    @endif
  </div>
  <noscript>{{ $ui[23] }}</noscript>
</div>
<div class="wt-note"><svg class="icon"><use href="#i-lock"/></svg>{{ $ui[15] }}</div>
<nav class="dt-nav" aria-label="{{ __('ui.wt_related') }}">
@foreach(config('calendar.tools') as $id=>$item)
  <a href="{{ lroute('webtools',$id) }}" @if($id===$slug) aria-current="page" @endif>{{ $ui[$loop->index] }}</a>
@endforeach
</nav>
<script>
(()=>{
'use strict';
const root=document.querySelector('#sn-date'), q=s=>root.querySelector(s), all=s=>Array.from(root.querySelectorAll(s));
const mode=+root.dataset.mode, lang=root.lang, L=JSON.parse(root.dataset.labels), U=JSON.parse(root.dataset.ui);
const fields=all('fieldset').map(f=>Array.from(f.querySelectorAll('input,select')));
const out=q('.dt-answer'),copy=q('[data-copy]'),error=q('#dt-error'),panel=q('.dt-panel'),offset=q('[data-offset]');
const initial=+q('[aria-pressed=true]').dataset.cal, unit=86400000;
let c=initial, timer, copyText='', last='', typed=false;
function today(){
 const t=new Date();
 return Date.UTC(t.getFullYear(),t.getMonth(),t.getDate())/unit;
}
const fmt=n=>n.toLocaleString(lang), digits=s=>s.replace(/[۰-۹٠-٩]/g,x=>x.charCodeAt(0)%16).replace(/−/g,'-').trim();
const codes=['persian','gregory','islamic-civil'];
const formatter=(k,options,locale=lang)=>new Intl.DateTimeFormat(locale,{timeZone:'UTC',calendar:codes[k],...options});
const formats=codes.map((_,k)=>formatter(k,{year:'numeric',month:'numeric',day:'numeric'},'en'));
const full=codes.map((_,k)=>formatter(k,{dateStyle:'full'}));
function long(n,k=c){
 if(lang!=='fa'||k!==0)return full[k].format(n*unit);
 const f=Object.fromEntries(full[k].formatToParts(n*unit).map(p=>[p.type,p.value]));
 return [f.weekday+'،',f.day,f.month,f.year].join(' ');
}
function parts(n,k=c){
 const f=formats[k];
 if(f.resolvedOptions().calendar!==codes[k])throw Error();
 const a=Object.fromEntries(f.formatToParts(n*unit).map(p=>[p.type,+p.value]));
 return [a.year,a.month,a.day];
}
const numeric=(n,k=c)=>parts(n,k).map((v,i)=>String(v).padStart(i?2:4,'0')).join('/');
const serial=([y,m,d])=>y*400+m*32+d;
const min=-492000,max=400000;
function day(y,m,d,clamp=false){
 if(![y,m,d].every(Number.isInteger)||y<1||y>3500||m<1||m>12||d<1||d>31)throw Error();
 let l=min,r=max+1500,t=serial([y,m,d]);
 while(l<r){
  const mid=Math.floor((l+r)/2);
  if(serial(parts(mid))<t)l=mid+1;else r=mid;
 }
 if(serial(parts(l))===t)return l;
 if(clamp&&l>min&&parts(l-1)[0]===y&&parts(l-1)[1]===m)return l-1;
 throw Error();
}
function span(a,b){
 const [y,m,d]=parts(a),[Y,M]=parts(b);
 const add=i=>day(y+Math.floor((m-1+i)/12),(m-1+i)%12+1,d,true);
 let i=(Y-y)*12+M-m;
 if(add(i)>b)i--;
 const years=Math.floor(i/12);
 return {years,months:i%12,days:b-add(i),prev:add(years*12),next:add((years+1)*12),anniversary:j=>add((years+j)*12)};
}
function read(f){
 const v=f.map(i=>digits(i.value));
 if(!v.every(s=>/^\d+$/.test(s)))throw Error();
 const n=day(...v.map(Number));
 if(n>max)throw Error();
 return n;
}
function set(f,n){const p=parts(n);f.forEach((v,i)=>v.value=String(p[i]));}
function months(){
 const names=formatter(c,{month:'long'}), y=[1403,2024,1445][c];
 const list=Array.from({length:12},(_,i)=>names.format(day(y,i+1,1)*unit));
 for(const [yr,sel] of fields){
  yr.placeholder=String([1370,1990,1410][c]);
  sel.replaceChildren(new Option('—',''),...list.map((name,i)=>new Option(fmt(i+1)+' · '+name,i+1)));
 }
 all('[data-cal]').forEach(b=>b.setAttribute('aria-pressed',String(+b.dataset.cal===c)));
}
function track(action){
 window.ServerNetAnalytics?.useTool?.(root.dataset.slug,action);
}
function el(tag,cls='',text=''){
 const e=document.createElement(tag);e.className=cls;e.textContent=text;return e;
}
function line(label,value,parent=out){
 const r=el('div','dt-line');r.append(el('span','',label),el('b','',value));parent.append(r);
 copyText+=label+' — '+value+'\n';
}
function stats(values,labels){
 const row=el('div','dt-metrics');
 values.forEach((v,i)=>{
  const box=el('div','dt-stat');box.append(el('b','',fmt(v)),el('span','',labels[i]));row.append(box);
  copyText+=labels[i]+' '+fmt(v)+'\n';
 });
 out.append(row);
}
async function clipboard(button,value,event='copy'){
 try{
  await navigator.clipboard.writeText(value);
  button.dataset.original??=button.textContent;
  button.textContent='✓ '+U[16];track(event);
  setTimeout(()=>{button.textContent=button.dataset.original},1450);
 }catch{window.prompt(L[15],value)}
}
// Export explicit all-day events. Recurring Gregorian events would drift for other calendars.
const agendaNames={
 fa:['ذخیرهٔ سه تولد بعدی در تقویم','تولد','تولدهای بعدی و نقطهٔ عطف روزهای عمر'],
 en:['Save 3 birthdays to calendar','Birthday'],
 tr:['Üç doğum gününü takvime kaydet','Doğum günü'],
 fr:['Ajouter trois anniversaires au calendrier','Anniversaire'],
 ar:['حفظ أعياد الميلاد الثلاثة في التقويم','عيد الميلاد'],
 az:['Üç ad gününü təqvimə əlavə et','Ad günü'],
 ru:['Сохранить три дня рождения в календаре','День рождения']
};
function agenda(days,stamp,party=false){
 const date=n=>numeric(n,1).replaceAll('/','');
 const lines=['BEGIN:VCALENDAR','VERSION:2.0','PRODID:-//ServerNet//Date Tools//EN','CALSCALE:GREGORIAN'];
 for(const n of days)lines.push('BEGIN:VEVENT','UID:sn-'+(party?'party':'birthday')+'-'+date(n)+'@servernet.cloud','DTSTAMP:'+stamp,
  'DTSTART;VALUE=DATE:'+date(n),'DTEND;VALUE=DATE:'+date(n+1),'SUMMARY:'+(party?B.celebration:agendaNames[lang][1]),'TRANSP:TRANSPARENT','END:VEVENT');
 return lines.concat('END:VCALENDAR','').join('\r\n');
}
function downloadAgenda(days,party=false){
 const stamp=new Date().toISOString().replace(/[-:]/g,'').slice(0,15)+'Z';
 const file=new Blob([agenda(days,stamp,party)],{type:'text/calendar;charset=utf-8'});
 const a=el('a');a.href=URL.createObjectURL(file);a.download='ServerNet-birthdays.ics';
 document.body.append(a);a.click();a.remove();
 setTimeout(()=>URL.revokeObjectURL(a.href),30000);track(party?'birthday_ics':'calendar_export');
}
const extra=JSON.parse(root.dataset.formats);
function formDates(n){
 const [y,m,d]=numeric(n,1).split('/');
 const box=el('details','dt-extra'), list=el('div','dt-formats');
 box.append(el('summary','',extra[0]),list);
 list.append(el('small','',extra[1]));
 for(const [pattern,value] of [['YYYY-MM-DD',y+'-'+m+'-'+d],['DD/MM/YYYY',d+'/'+m+'/'+y],['MM/DD/YYYY',m+'/'+d+'/'+y]]){
  const btn=el('button'), valueEl=el('b','',value);
  btn.type='button';btn.dir='ltr';
  btn.append(el('code','',pattern),valueEl);
  btn.setAttribute('aria-label',L[15]+' '+pattern+' '+value);
  btn.onclick=()=>clipboard(valueEl,value);
  list.append(btn);
 }
 box.ontoggle=()=>{if(box.open)track('date_formats')};
 out.append(box);
}
function weekdays(a,b){
 const count=b-a+1;
 let total=5*Math.floor(count/7);
 for(let i=0;i<count%7;i++){
  const weekday=new Date((a+i)*unit).getUTCDay();
  if(weekday>0&&weekday<6)total++;
 }
 return total;
}
function converted(n){
 for(const k of [...[0,1,2].filter(i=>i!==c),c]){
  const box=el('div','dt-block'),label=el('div'),date=numeric(n,k),button=el('button','',date);
  label.append(el('small','',L[k]),el('strong','',long(n,k)));
  button.type='button';button.dir='ltr';button.title=L[15];button.setAttribute('aria-label',L[15]+' '+L[k]+' '+date);
  button.onclick=()=>clipboard(button,date);
  box.append(label,button);out.append(box);
  copyText+=L[k]+' — '+long(n,k)+' · '+date+'\n';
 }
 out.append(el('small','',U[17]));
 const delta=n-today();
 if(delta)line(extra[delta>0?2:3],fmt(Math.abs(delta)));
 if(mode===0&&delta<0){
  const ageBox=el('details','dt-extra');
  ageBox.append(el('summary','',U[1]));
  ageBox.ontoggle=()=>{
   if(!ageBox.open||ageBox.childElementCount>1)return;
   const age=span(n,today());
   ageBox.append(el('strong','',[age.years,age.months,age.days].map((x,i)=>fmt(x)+' '+L[i+8]).join(' · ')));
   track('age_preview');
  };
  out.append(ageBox);
 }
 formDates(n);
}
@if($mode < 2)
const B=@json($birthday);
const birthday=q('.dt-birthday'), body=q('.dt-birth-body');
function symbols(n){
 const [year,month]=parts(n,0), animal=((year-1399)%12+12)%12;
 // Mean synodic cycle from the 2000-01-06 new moon. Sample at noon UTC.
 const cycle=(n+.5-Date.UTC(2000,0,6,18,14)/unit)/29.53059;
 const moon=Math.round((cycle-Math.floor(cycle))*8)%8;
 return [
  [B.animal,Array.from('🐭🐂🐅🐇🐋🐍🐎🐑🐒🐓🐕🐖')[animal],B.animals[animal]],
  [B.sign,String.fromCodePoint(0x2648+month-1)+'\uFE0E',B.signs[month-1]],
  [B.phase,Array.from('🌑🌒🌓🌔🌕🌖🌗🌘')[moon],B.phases[moon]],
  [B.weekday,'✦',formatter(1,{weekday:'long'}).format(n*unit)]
 ];
}
function celebration(a,b,t){
 const next=n=>{
  const age=span(n,t), i=age.prev===t?0:1;
  return [age.anniversary(i),age.anniversary(i+1)];
 };
 const [x,u]=next(a),[y,v]=next(b);
 const [[l,r]]=[[x,y],[x,v],[u,y]].map(([i,j])=>[Math.min(i,j),Math.max(i,j)])
  .sort(([i,j],[k,h])=>(j-i)-(h-k)||i-k);
 return {l,r,event:Math.floor((l+r)/2)};
}
function action(label,handler){
 const btn=el('button','',label);btn.type='button';btn.onclick=handler;return btn;
}
function story(items){
 const canvas=el('canvas');canvas.width=1080;canvas.height=1920;
 const ctx=canvas.getContext('2d');if(!ctx)return null;
 const bg=ctx.createLinearGradient(0,0,1080,1920);
 bg.addColorStop(0,'#312970');bg.addColorStop(.62,'#0b1b40');bg.addColorStop(1,'#095a65');
 ctx.fillStyle=bg;ctx.fillRect(0,0,1080,1920);
 const ring=(x,y,r,color,fill=false)=>{
  ctx.beginPath();ctx.arc(x,y,r,0,Math.PI*2);ctx.fillStyle=ctx.strokeStyle=color;
  if(fill)ctx.fill();else ctx.stroke();
 };
 ctx.lineWidth=2;
 for(let j=0;j<125;j++)ring((j*317)%1080,(j*j*97)%1920,1+j%3,'#effbff66',true);
 for(const r of [152,178,215])ring(540,390,r,'#a8dfff66');
 ring(540,390,150,'#1b2354',true);
 ring(692,299,11,'#ffdb8e',true);ring(338,464,15,'#73efd3',true);
 ctx.textAlign='center';ctx.textBaseline='middle';ctx.direction=['fa','ar'].includes(lang)?'rtl':'ltr';
 function ink(text,y,size,color,weight=600){
  ctx.font=weight+' '+size+'px Tahoma, Arial, sans-serif';ctx.fillStyle=color;ctx.fillText(text,540,y,910);
 }
 ink(items[0][1],390,172,'white');ink(items[0][0],665,41,'#87eedc');
 ink(items[0][2],772,102,'white');
 items.slice(1).forEach(([k,icon,value],i)=>{
  ink(k,947+207*i,40,'#87eedc',400);ink(icon+'  '+value,1037+207*i,63,'#fff4d1');
 });
 ink('ServerNet.cloud',1660,43,'#ffffff');return canvas;
}
function comparison(a,first){
 const box=el('details','dt-duo'),result=el('div','dt-pair');
 box.append(el('summary','',B.compare));
 const f=fields[0][0].closest('fieldset').cloneNode(true);
 f.querySelector('legend').textContent=B.second+' · '+L[c];
 const inputs=Array.from(f.querySelectorAll('input,select'));
 result.setAttribute('aria-live','polite');
 function compare(){
  result.replaceChildren();
  let b;
  try{b=read(inputs);if(b>today())throw Error()}catch{
   result.append(el('strong','',B.invalid));return;
  }
  const second=symbols(b), common=first.filter((row,i)=>row[2]===second[i][2]);
  result.append(el('b','',B.gap+' · '+fmt(Math.abs(a-b))),
     el('span','',second.map(([,icon,value])=>icon+' '+value).join(' · ')),
     el('span','',common.length?B.match+' · '+common.map(([title])=>title).join(' · '):B.none));
  const {l,r,event}=celebration(a,b,today());
  result.append(el('small','',B.midpoint),el('span','',l===r?long(l):long(l)+' ↔ '+long(r)),
    el('b','',B.party+' · '+long(event)),action(B.saveParty,()=>downloadAgenda([event],true)));
  track('birthday_compare');
 }
 inputs.forEach(i=>{
  i.value='';i.autocomplete='off';i.oninput=()=>result.replaceChildren();
  i.onkeydown=e=>{if(e.key==='Enter'){e.preventDefault();e.stopPropagation();compare()}};
 });
 box.append(f,action(B.compare,compare),result);return box;
}
function offerBirthday(n){
 if(n>today())return;
 birthday.hidden=false;
 birthday.ontoggle=()=>{
  if(!birthday.open||body.childElementCount)return;
  const items=symbols(n),grid=el('div','dt-stars'),bar=el('div','dt-quick');
  for(const [label,icon,value] of items){
   const cell=el('div');cell.append(el('small','',label),el('strong','',icon+' '+value));grid.append(cell);
  }
  const text=items.map(([k,i,v])=>k+' · '+i+' '+v).join('\n')+'\nServerNet.cloud';
  const copyCard=action(B.copy,()=>clipboard(copyCard,text,'birthday_copy'));
  const save=action(B.save,()=>{
   try{
    const canvas=story(items);if(!canvas)throw Error();
    canvas.toBlob(blob=>{
     if(!blob){copyCard.click();return}
     const link=el('a');link.href=URL.createObjectURL(blob);link.download='ServerNet-card.png';
     document.body.append(link);link.click();link.remove();setTimeout(()=>URL.revokeObjectURL(link.href),30000);
     track('birthday_png');
    },'image/png');
   }catch{copyCard.click()}
  });
  bar.append(save,copyCard);
  if(navigator.share)bar.append(action(B.share,async()=>{
   try{await navigator.share({text});track('birthday_share')}
   catch(e){if(e.name!=='AbortError')copyCard.click()}
  }));
  body.append(grid,el('small','',B.privacy),bar,comparison(n,items),el('small','',B.note));
  track('birthday_open');
 };
}
birthday.querySelectorAll('a').forEach(link=>link.addEventListener('click',()=>{
 window.ServerNetAnalytics?.track?.('tool_product_click',{tool_slug:root.dataset.slug,product_family:link.dataset.family});
}));
@endif
function clear(){
 @if($mode < 2)
 birthday.ontoggle=null;birthday.hidden=true;birthday.open=false;body.replaceChildren();
 @endif
 clearTimeout(timer);out.replaceChildren();copy.hidden=true;copyText='';error.hidden=true;
 all('[aria-invalid]').forEach(i=>i.removeAttribute('aria-invalid'));
 q('.dt-welcome').hidden=mode!==1;
}
function fail(message,field){
 clear();error.textContent=message;error.hidden=false;
 if(field)field.setAttribute('aria-invalid','true');
}
function render(action=''){
 clear();
 let fault=fields[0],message=U[18];
 try{
  const a=read(fault);
  if(mode===0)converted(a);
  else if(mode===3){
   fault=[offset];message=U[20];
   const s=digits(offset.value),n=Number(s);
   if(!/^[+-]?\d+$/.test(s)||Math.abs(n)>365000||a+n<min||a+n>max)throw Error();
   converted(a+n);
  }else{
   fault=fields[1];
   const b=read(fault),n=b-a;
   if(n<0){fail(U[19],fields[1][0]);return}
   const {years,months,days,next,prev,anniversary}=span(a,b);
   if(mode===1){
    stats([years,months,days],L.slice(8,11));
    line(U[21],fmt(n));
    line(L[3],long(a));
    if(prev===b&&b!==a)out.append(el('strong','',U[22]));
    line(L[12],fmt(next-b)+' '+L[10]);
    const bar=el('div','dt-progress'),fill=el('i');
    fill.style.width=(100*(b-prev)/(next-prev))+'%';bar.append(fill);out.append(bar);
    line(U[24],long(next));
    formDates(a);
    const details=el('details','dt-extra');
    details.append(el('summary','',agendaNames[lang][2]||U[25]));
    for(let i=1;i<=3;i++)line(L[8]+' '+fmt(years+i),long(anniversary(i)),details);
    const milestone=(Math.floor(n/1000)+1)*1000;
    line(lang==='fa'?'پس از '+fmt(milestone)+' روز':L[10]+' '+fmt(milestone),long(a+milestone),details);
    const save=el('button','dt-save',agendaNames[lang][0]+' (.ics)');
    const future=[1,2,3].map(anniversary);
    save.type='button';save.onclick=()=>downloadAgenda(future);details.append(save);
    details.ontoggle=()=>{if(details.open)track('milestones')};out.append(details);
   }else{
    stats([n,Math.floor(n/7),n%7],[L[10],L[11],U[26]]);
    line(L[13],fmt(n+1));
    line(extra[4],fmt(weekdays(a,b)));
    line(L[16],[years,months,days].map((x,i)=>fmt(x)+' '+L[i+8]).join(' · '));
    line(L[4],long(a));line(L[5],long(b));
   }
  }
  @if($mode < 2)
  offerBirthday(a);
  @endif
  copy.hidden=false;
  if(action){
   const key=c+'|'+copyText;
   if(key!==last||!['auto','calculate'].includes(action))track(action);
   last=key;
  }
 }catch{
  const target=fault.find(i=>!i.value)||fault.at(-1);
  fail(message,target);
 }
}
function reset(){
 c=initial;months();
 fields.forEach((f,i)=>{
  if(!i&&mode===1)f.forEach(v=>v.value='');
  else set(f,today()-(mode===2&&!i?7:0));
 });
 if(offset)offset.value='30';
 typed=false;last='';clear();if(mode!==1)render();
}
function auto(){
 clear();typed=true;
 if(fields.flat().every(i=>i.value)&&(!offset||offset.value))timer=setTimeout(()=>render('auto'),300);
}
for(const f of fields){
 f.forEach(i=>i.oninput=auto);
 for(const i of [f[0],f[2]]){
  i.onfocus=()=>i.select();
  i.onpaste=e=>{
   const match=digits(e.clipboardData.getData('text')).match(/^(\d{3,4})[./-](\d{1,2})[./-](\d{1,2})$/);
   if(match){e.preventDefault();f.forEach((x,j)=>x.value=String(+match[j+1]));auto()}
  };
 }
}
if(offset)offset.oninput=auto;
all('[data-cal]').forEach(btn=>btn.onclick=()=>{
 if(c===+btn.dataset.cal)return;
 const values=fields.map(f=>{try{return read(f)}catch{return null}});
 const bad=fields.find((f,i)=>values[i]===null&&f.some(v=>v.value));
 if(bad){fail(U[18],bad.find(v=>!v.value)||bad[2]);return}
 c=+btn.dataset.cal;months();
 values.forEach((n,i)=>{if(n!==null)set(fields[i],n);else fields[i].forEach(v=>v.value='')});
 if(values.every(n=>n!==null))render('calendar');else clear();
});
q('[data-now]').onclick=()=>{set(fields.at(-1),today());if(mode!==1||typed||fields[0][0].value)render('today');else fields[0][0].focus()};
q('[data-reset]').onclick=()=>{reset();fields[0][0].focus()};
if(mode===1)q('[data-example]').onclick=()=>{set(fields[0],day([1370,1990,1410][c],1,1));set(fields[1],today());render('example')};
if(mode===2)q('[data-swap]').onclick=()=>{
 fields[0].forEach((a,i)=>{const b=fields[1][i];[a.value,b.value]=[b.value,a.value]});render('swap');
};
all('[data-step]').forEach(btn=>btn.onclick=()=>{
 try{const n=read(fields[0])+(+btn.dataset.step);if(n<min||n>max)throw Error();set(fields[0],n);render('step')}
 catch{fail(U[18],fields[0][2])}
});
all('[data-preset]').forEach(btn=>btn.onclick=()=>{offset.value=btn.dataset.preset;render('preset')});
q('[data-run]').onclick=()=>{
 render('calculate');
 if(!error.hidden){q('[aria-invalid]')?.focus();return}
 if(matchMedia('(max-width:850px)').matches)panel.focus({preventScroll:true});
 if(panel.getBoundingClientRect().bottom>innerHeight)panel.scrollIntoView({block:'start',behavior:matchMedia('(prefers-reduced-motion: reduce)').matches?'instant':'smooth'});
};
root.onkeydown=e=>{if(e.key==='Enter'&&e.target.tagName==='INPUT'){e.preventDefault();q('[data-run]').click()}};
copy.onclick=()=>clipboard(copy,copyText.trim());
try{reset()}catch{fail(L[14])}
})();

</script>
