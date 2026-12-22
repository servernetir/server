<?php

/**
 * محتوای سئوی صفحات ابزار — مقدمه، راهنمای گام‌به‌گام و پرسش‌های متداول.
 *
 * ساختار:  slug => [ locale => ['intro' => string, 'steps' => [], 'faq' => [ ['q','a'] ]] ]
 *
 * نکته: همه‌ی رشته‌ها دو-نقل‌قولی هستند چون متن ترکی و انگلیسی آپاستروف دارد
 * (entity'lere / doesn't) و در رشته‌ی تک‌نقل‌قولی PHP را می‌شکند.
 * پس داخل متن‌ها از نویسه‌های  "  و  $  استفاده نکنید.
 */

return [

'comfyui-gpu-cost' => [
'fa' => [
'intro' => 'نرخ‌ها نمونه‌اند. از یک واحد پول استفاده کنید. هزینه‌های جانبی و گرد کردن زمان لحاظ نشده‌اند.',
'steps' => [
0 => 'هزینه کل = نرخ ساعتی GPU × (آماده‌سازی (دقیقه) + اجرای پردازش (دقیقه)) ÷ 60',
1 => 'هزینه هر تصویر = هزینه کل ÷ تصاویر قابل استفاده',
],
'faq' => [
0 => [
'q' => 'هزینهٔ هر تصویر قابل استفاده چقدر است؟',
'a' => 'اگر ۲ ساعت اجارهٔ GPU با احتساب زمان آماده‌سازی، ۴۰ تصویر قابل استفاده بدهد، سهم اجاره برای هر تصویر یک‌بیستم نرخ ساعتی است. برای مقایسهٔ دو کارت، مدل، وضوح و تعداد مراحل را ثابت نگه دارید.',
],
],
],
'en' => [
'intro' => 'Sample rates. Use one currency. Extras and billing increments are excluded.',
'steps' => [
0 => 'Total cost = Hourly GPU rate × (Setup (min) + Processing (min)) ÷ 60',
1 => 'Cost per image = Total cost ÷ Usable images',
],
'faq' => [
0 => [
'q' => 'What does one usable image cost?',
'a' => 'If two billed GPU hours including setup yield 40 usable images, rental per image is one twentieth of the hourly rate. Compare cards with the same model, resolution and step count.',
],
],
],
'tr' => [
'intro' => 'Fiyatlar örnektir. Tek para birimi kullanın. Ek ücretler ve süre yuvarlaması hariçtir.',
'steps' => [
0 => 'Toplam maliyet = Saatlik GPU ücreti × (Kurulum (dk) + İşlem (dk)) ÷ 60',
1 => 'Görsel başına maliyet = Toplam maliyet ÷ Kullanılabilir görsel',
],
'faq' => [
0 => [
'q' => 'Kullanılabilir bir görselin maliyeti nedir?',
'a' => 'Kurulum dahil 2 saatlik GPU kiralamasından 40 kullanılabilir görsel çıkarsa görsel başına kira, saatlik ücretin yirmide biridir. Kartları aynı model, çözünürlük ve adım sayısıyla karşılaştırın.',
],
],
],
'fr' => [
'intro' => 'Tarifs fictifs. Utilisez une seule devise. Hors frais annexes et arrondis de durée.',
'steps' => [
0 => 'Coût total = Tarif horaire GPU × (Préparation (min) + Traitement (min)) ÷ 60',
1 => 'Coût par image = Coût total ÷ Images exploitables',
],
'faq' => [
0 => [
'q' => 'Combien coûte une image exploitable ?',
'a' => 'Si deux heures de location GPU, préparation comprise, donnent 40 images exploitables, la location par image revient à un vingtième du tarif horaire. Comparez les cartes à modèle, résolution et nombre d’étapes identiques.',
],
],
],
'az' => [
'intro' => 'Qiymətlər nümunədir. Bir valyutadan istifadə edin. Əlavə xərclər və vaxtın yuvarlaqlaşdırılması nəzərə alınmır.',
'steps' => [
0 => 'Ümumi xərc = GPU saatlıq tarifi × (Hazırlıq (dəq) + Emal (dəq)) ÷ 60',
1 => 'Bir şəklin xərci = Ümumi xərc ÷ Yararlı şəkillər',
],
'faq' => [
0 => [
'q' => 'Bir yararlı şəklin xərci nə qədərdir?',
'a' => 'Hazırlıq daxil olmaqla 2 saatlıq GPU icarəsi ilə 40 yararlı şəkil alınırsa, hər şəklin icarə xərci saatlıq tarifin iyirmidə biridir. Kartları eyni model, təsvir ölçüsü və addım sayı ilə müqayisə edin.',
],
],
],
'ru' => [
'intro' => 'Цены для примера. Используйте одну валюту. Доплаты и округление времени не учитываются.',
'steps' => [
0 => 'Общая стоимость = Цена часа GPU × (Настройка (мин) + Обработка (мин)) ÷ 60',
1 => 'Цена изображения = Общая стоимость ÷ Пригодные изображения',
],
'faq' => [
0 => [
'q' => 'Сколько стоит одно пригодное изображение?',
'a' => 'Если за два оплаченных часа аренды GPU с учётом настройки получилось 40 пригодных изображений, аренда на одно изображение стоит одну двадцатую часового тарифа. Сравнивайте карты при одинаковых модели, разрешении и числе шагов.',
],
],
],
'ar' => [
'intro' => 'الأسعار أمثلة. استخدم عملة واحدة. لا يشمل الحساب الرسوم الإضافية أو تقريب الوقت.',
'steps' => [
0 => 'التكلفة الإجمالية = سعر ساعة GPU × (الإعداد بالدقائق + المعالجة بالدقائق) ÷ 60',
1 => 'تكلفة الصورة = التكلفة الإجمالية ÷ الصور الصالحة',
],
'faq' => [
0 => [
'q' => 'كم تبلغ تكلفة الصورة الصالحة للاستخدام؟',
'a' => 'إذا حصلت على ٤٠ صورة صالحة للاستخدام خلال ساعتين مدفوعتين من استئجار GPU بما فيهما وقت الإعداد، فإن حصة الصورة من الإيجار تساوي سعر الساعة مقسومًا على ٢٠. ثبّت النموذج والدقة وعدد الخطوات عند مقارنة البطاقات.',
],
],
],
],
'ai-token-cost' => [
'fa' => [
'intro' => 'نرخ‌ها نمونه‌اند. از یک واحد پول استفاده کنید. هزینه‌های جانبی و گرد کردن زمان لحاظ نشده‌اند.',
'steps' => [
0 => 'هزینه هر درخواست = (میانگین توکن ورودی × نرخ یک میلیون توکن ورودی + میانگین توکن خروجی × نرخ یک میلیون توکن خروجی) ÷ 1 000 000',
1 => 'هزینه کل = تعداد درخواست × هزینه هر درخواست',
],
'faq' => [
0 => [
'q' => 'برای ۱۰۰۰ درخواست API چند توکن لازم است؟',
'a' => 'با میانگین ۸۰۰ توکن ورودی و ۲۰۰ توکن خروجی، ۱۰۰۰ درخواست به ۰٫۸ میلیون توکن ورودی و ۰٫۲ میلیون توکن خروجی می‌رسد. هر مقدار را در نرخ جداگانهٔ هر میلیون توکن ضرب کنید و دو هزینه را جمع بزنید.',
],
],
],
'en' => [
'intro' => 'Sample rates. Use one currency. Extras and billing increments are excluded.',
'steps' => [
0 => 'Cost per request = (Average input tokens × Price per million input tokens + Average output tokens × Price per million output tokens) ÷ 1 000 000',
1 => 'Total cost = Requests × Cost per request',
],
'faq' => [
0 => [
'q' => 'How many tokens do 1,000 API requests use?',
'a' => 'At an average of 800 input and 200 output tokens per request, the batch uses 0.8 million input and 0.2 million output tokens. Multiply each by its own price per million and add the two costs.',
],
],
],
'tr' => [
'intro' => 'Fiyatlar örnektir. Tek para birimi kullanın. Ek ücretler ve süre yuvarlaması hariçtir.',
'steps' => [
0 => 'İstek başına maliyet = (Ortalama giriş tokenı × Milyon giriş tokenı fiyatı + Ortalama çıkış tokenı × Milyon çıkış tokenı fiyatı) ÷ 1 000 000',
1 => 'Toplam maliyet = İstek sayısı × İstek başına maliyet',
],
'faq' => [
0 => [
'q' => '1.000 API isteği kaç token tüketir?',
'a' => 'İstek başına ortalama 800 giriş ve 200 çıkış tokenı kullanılırsa toplam tüketim 0,8 milyon giriş ve 0,2 milyon çıkış tokenıdır. Her miktarı ilgili milyon token fiyatıyla çarpıp sonuçları toplayın.',
],
],
],
'fr' => [
'intro' => 'Tarifs fictifs. Utilisez une seule devise. Hors frais annexes et arrondis de durée.',
'steps' => [
0 => 'Coût par requête = (Jetons en entrée en moyenne × Prix du million en entrée + Jetons en sortie en moyenne × Prix du million en sortie) ÷ 1 000 000',
1 => 'Coût total = Requêtes × Coût par requête',
],
'faq' => [
0 => [
'q' => 'Combien de jetons pour 1 000 requêtes API ?',
'a' => 'Avec en moyenne 800 jetons en entrée et 200 en sortie par requête, le lot consomme 0,8 million en entrée et 0,2 million en sortie. Multipliez chaque quantité par son tarif au million et additionnez les deux montants.',
],
],
],
'az' => [
'intro' => 'Qiymətlər nümunədir. Bir valyutadan istifadə edin. Əlavə xərclər və vaxtın yuvarlaqlaşdırılması nəzərə alınmır.',
'steps' => [
0 => 'Bir sorğunun xərci = (Orta giriş tokeni × Milyon giriş tokeninin qiyməti + Orta çıxış tokeni × Milyon çıxış tokeninin qiyməti) ÷ 1 000 000',
1 => 'Ümumi xərc = Sorğu sayı × Bir sorğunun xərci',
],
'faq' => [
0 => [
'q' => '1 000 API sorğusu neçə token sərf edir?',
'a' => 'Hər sorğu orta hesabla 800 giriş və 200 çıxış tokeni sərf edirsə, cəmi 0,8 milyon giriş və 0,2 milyon çıxış tokeni işlənir. Hər miqdarı bir milyon token üçün müvafiq tarifə vurun və nəticələri toplayın.',
],
],
],
'ru' => [
'intro' => 'Цены для примера. Используйте одну валюту. Доплаты и округление времени не учитываются.',
'steps' => [
0 => 'Цена запроса = (Входных токенов в среднем × Цена за миллион входных + Выходных токенов в среднем × Цена за миллион выходных) ÷ 1 000 000',
1 => 'Общая стоимость = Число запросов × Цена запроса',
],
'faq' => [
0 => [
'q' => 'Сколько токенов нужно для 1 000 запросов к API?',
'a' => 'При среднем расходе 800 входных и 200 выходных токенов на запрос потребуется 0,8 млн входных и 0,2 млн выходных токенов. Умножьте каждое число на соответствующий тариф за миллион и сложите суммы.',
],
],
],
'ar' => [
'intro' => 'الأسعار أمثلة. استخدم عملة واحدة. لا يشمل الحساب الرسوم الإضافية أو تقريب الوقت.',
'steps' => [
0 => 'تكلفة الطلب = (متوسط رموز الإدخال × سعر مليون رمز إدخال + متوسط رموز الإخراج × سعر مليون رمز إخراج) ÷ 1 000 000',
1 => 'التكلفة الإجمالية = عدد الطلبات × تكلفة الطلب',
],
'faq' => [
0 => [
'q' => 'كم رمزًا تستهلك ألف مطالبة عبر API؟',
'a' => 'إذا استهلك كل طلب في المتوسط ٨٠٠ رمز إدخال و٢٠٠ رمز إخراج، فالمجموع ٠٫٨ مليون رمز إدخال و٠٫٢ مليون رمز إخراج. اضرب كل كمية في سعر المليون الخاص بها ثم اجمع التكلفتين.',
],
],
],
],
'vps-hourly-vs-monthly' => [
'fa' => [
'intro' => 'نرخ‌ها نمونه‌اند. از یک واحد پول استفاده کنید. هزینه‌های جانبی و گرد کردن زمان لحاظ نشده‌اند.',
'steps' => [
0 => 'ساعت سربه‌سر = هزینه ماهانه ÷ نرخ ساعتی',
1 => 'هزینه کل (نرخ ساعتی) = نرخ ساعتی × ساعت مصرف ماه',
],
'faq' => [
0 => [
'q' => 'برای ۵ محیط آزمایشی چند ساعت سرور لازم است؟',
'a' => 'اگر هر ۵ سرور هم‌اندازه هم‌زمان ۳ ساعت قابل‌صورتحساب فعال باشند، هزینهٔ پردازش برابر ۱۵ برابر نرخ ساعتی یک سرور است. هزینه‌های جداگانهٔ احتمالی دیسک، IP و ترافیک را هم بررسی کنید.',
],
],
],
'en' => [
'intro' => 'Sample rates. Use one currency. Extras and billing increments are excluded.',
'steps' => [
0 => 'Break-even hours = Monthly price ÷ Hourly rate',
1 => 'Total cost (Hourly rate) = Hourly rate × Hours this month',
],
'faq' => [
0 => [
'q' => 'How many VPS hours do five test environments use?',
'a' => 'Five identical servers running in parallel for three billable hours each cost 15 times one server’s hourly compute rate. Check whether storage, IP addresses and traffic are billed separately.',
],
],
],
'tr' => [
'intro' => 'Fiyatlar örnektir. Tek para birimi kullanın. Ek ücretler ve süre yuvarlaması hariçtir.',
'steps' => [
0 => 'Başabaş noktası (saat) = Aylık ücret ÷ Saatlik ücret',
1 => 'Toplam maliyet (Saatlik ücret) = Saatlik ücret × Aylık kullanım saati',
],
'faq' => [
0 => [
'q' => 'Beş test ortamı kaç VPS saati tüketir?',
'a' => 'Aynı özellikte beş sunucu paralel olarak üçer saat ücretlendirilirse işlem maliyeti tek sunucunun saatlik ücretinin 15 katıdır. Disk, IP ve trafiğin ayrıca ücretlendirilip ücretlendirilmediğini kontrol edin.',
],
],
],
'fr' => [
'intro' => 'Tarifs fictifs. Utilisez une seule devise. Hors frais annexes et arrondis de durée.',
'steps' => [
0 => 'Seuil en heures = Tarif mensuel ÷ Tarif horaire',
1 => 'Coût total (Tarif horaire) = Tarif horaire × Heures ce mois-ci',
],
'faq' => [
0 => [
'q' => 'Combien d’heures de VPS pour cinq environnements de test ?',
'a' => 'Cinq serveurs identiques utilisés en parallèle pendant trois heures facturées chacun coûtent 15 fois le tarif horaire de calcul d’un serveur. Vérifiez les éventuels frais de stockage, d’adresse IP et de trafic.',
],
],
],
'az' => [
'intro' => 'Qiymətlər nümunədir. Bir valyutadan istifadə edin. Əlavə xərclər və vaxtın yuvarlaqlaşdırılması nəzərə alınmır.',
'steps' => [
0 => 'Bərabərlik həddi (saat) = Aylıq qiymət ÷ Saatlıq tarif',
1 => 'Ümumi xərc (Saatlıq tarif) = Saatlıq tarif × Ay ərzində saatlar',
],
'faq' => [
0 => [
'q' => 'Beş sınaq mühiti üçün neçə VPS saatı lazımdır?',
'a' => 'Eyni xüsusiyyətli beş server paralel işləyib hər biri üçün üç saat hesablanarsa, hesablama xərci bir serverin saatlıq tarifinin 15 mislidir. Disk, IP və trafik üçün əlavə ödənişləri yoxlayın.',
],
],
],
'ru' => [
'intro' => 'Цены для примера. Используйте одну валюту. Доплаты и округление времени не учитываются.',
'steps' => [
0 => 'Порог в часах = Цена месяца ÷ Цена часа',
1 => 'Общая стоимость (Цена часа) = Цена часа × Часов за месяц',
],
'faq' => [
0 => [
'q' => 'Сколько часов VPS нужно для пяти тестовых сред?',
'a' => 'Если пять одинаковых серверов работают параллельно по три оплачиваемых часа, стоимость вычислений равна 15 часовым ставкам одного сервера. Проверьте, оплачиваются ли отдельно диски, IP-адреса и трафик.',
],
],
],
'ar' => [
'intro' => 'الأسعار أمثلة. استخدم عملة واحدة. لا يشمل الحساب الرسوم الإضافية أو تقريب الوقت.',
'steps' => [
0 => 'ساعات التعادل = السعر الشهري ÷ سعر الساعة',
1 => 'التكلفة الإجمالية (سعر الساعة) = سعر الساعة × ساعات الاستخدام في الشهر',
],
'faq' => [
0 => [
'q' => 'كم ساعة VPS تحتاج لخمس بيئات اختبار؟',
'a' => 'إذا شغّلت خمسة خوادم متماثلة بالتوازي لثلاث ساعات مدفوعة لكل منها، فتكلفة الحوسبة تساوي ١٥ ضعف سعر الساعة لخادم واحد. تحقّق من أي رسوم منفصلة للتخزين وعناوين IP وحركة البيانات.',
],
],
],
],

    // ═══════════════════════ متن و کد ═══════════════════════

    "json-formatter" => [
        'ru' => [
            'intro' => 'Минифицированный JSON из API почти невозможно читать. Инструмент расставляет отступы и указывает точное место ошибки в структуре. Частая причина ошибки — запятая после последнего элемента массива или свойства объекта: в JavaScript она допустима, в JSON — нет.',
            'steps' => [
                0 => 'Вставьте ответ API или содержимое файла JSON в поле ввода.',
                1 => 'Форматирование выполняется сразу. Если структура неверна, появится сообщение с местом ошибки.',
                2 => 'Нажмите кнопку минификации, чтобы снова сделать текст компактным для передачи.',
                3 => 'Скопируйте результат или вставьте его прямо в редактор.',
            ],
            'faq' => [
                0 => [
                    'q' => 'Почему мой JSON помечен как неверный, хотя работает в браузере?',
                    'a' => 'Вероятно, это объект JavaScript, а не JSON. Ключи в JSON заключают в двойные кавычки; завершающие запятые и одинарные кавычки недопустимы.',
                ],
                1 => [
                    'q' => 'Мои данные где-нибудь сохраняются?',
                    'a' => 'Нет. Обработка идёт в вашем браузере, на наши серверы ничего не отправляется. Инструмент продолжит работать даже без интернета.',
                ],
                2 => [
                    'q' => 'Поддерживаются ли большие файлы?',
                    'a' => 'Да, инструмент сохраняет быстродействие при объёме до нескольких мегабайт. Дальше скорость зависит от памяти и процессора вашего устройства.',
                ],
            ],
        ],
        'az' => [
            'intro' => 'API-dən gələn sıxılmış JSON-u oxumaq çətindir. Alət girintilər əlavə edir və struktur pozulubsa, xətanın dəqiq yerini göstərir. Ən çox rast gəlinən səbəb massivin və ya obyektin son elementindən sonra vergüldür — JavaScript-də mümkündür, JSON-da isə yox.',
            'steps' => [
                0 => 'API cavabını və ya JSON faylının məzmununu giriş sahəsinə yapışdırın.',
                1 => 'Formatlama dərhal aparılır; struktur etibarsızdırsa, xətanın yeri göstərilir.',
                2 => 'Ötürmək üçün mətni yenidən yığcamlaşdırmaq istəsəniz, minifikasiya düyməsinə basın.',
                3 => 'Nəticəni kopyalayın və ya birbaşa redaktorunuza yapışdırın.',
            ],
            'faq' => [
                0 => [
                    'q' => 'Brauzerdə işləyən JSON niyə etibarsız göstərilir?',
                    'a' => 'Bu, yəqin ki, JSON deyil, JavaScript obyektidir. JSON-da açarlar qoşa dırnaqda olmalıdır; son vergülə və tək dırnağa icazə verilmir.',
                ],
                1 => [
                    'q' => 'Məlumatım haradasa saxlanılır?',
                    'a' => 'Xeyr. Hər şey brauzerinizdə aparılır, serverlərimizə sorğu getmir. İnterneti ayırsanız belə, alət işləyəcək.',
                ],
                2 => [
                    'q' => 'İri faylları dəstəkləyirmi?',
                    'a' => 'Bəli, bir neçə meqabayta qədər sürətli işləyir. Daha böyük fayllarda sürət cihazınızın yaddaşından və prosessorundan asılıdır.',
                ],
            ],
        ],
        'fr' => [
            'intro' => 'Le JSON minifié renvoyé par une API est difficile à lire. Cet outil le réindente et repère précisément les erreurs de structure. La cause la plus courante est une virgule après le dernier élément du tableau ou la dernière propriété de l’objet : JavaScript l’accepte, contrairement à JSON.',
            'steps' => [
                0 => 'Collez la réponse de l’API ou le contenu de votre fichier JSON dans le champ de saisie.',
                1 => 'La mise en forme est immédiate. Si la structure est invalide, le message indique où se trouve l’erreur.',
                2 => 'Utilisez le bouton de minification pour rendre le texte à nouveau compact avant de le transmettre.',
                3 => 'Copiez le résultat ou collez-le directement dans votre éditeur.',
            ],
            'faq' => [
                0 => [
                    'q' => 'Pourquoi mon JSON est-il signalé comme invalide alors qu’il fonctionne dans le navigateur ?',
                    'a' => 'Il s’agit probablement d’un objet JavaScript et non de JSON. En JSON, les clés doivent être entre guillemets doubles ; les virgules finales et les guillemets simples ne sont pas admis.',
                ],
                1 => [
                    'q' => 'Mes données sont-elles enregistrées quelque part ?',
                    'a' => 'Non. Tout se passe dans votre navigateur : aucune requête n’atteint nos serveurs. Même si vous coupez Internet, l’outil continue de fonctionner.',
                ],
                2 => [
                    'q' => 'L’outil prend-il en charge les fichiers volumineux ?',
                    'a' => 'Oui, l’outil reste réactif jusqu’à plusieurs mégaoctets. Au-delà, sa vitesse dépend de la mémoire et du processeur de votre appareil.',
                ],
            ],
        ],
        'ar' => [
            'intro' => 'يصعب قراءة JSON المصغّر القادم من API. تضبط هذه الأداة المسافات البادئة وتحدّد موضع الخطأ بدقة إذا كانت البنية غير صالحة. والسبب الأكثر شيوعًا هو فاصلة بعد آخر عنصر في مصفوفة أو كائن؛ فهي مقبولة في JavaScript لكن لا يُسمح بها في JSON.',
            'steps' => [
                0 => 'ألصق استجابة API أو محتوى ملف JSON في حقل الإدخال.',
                1 => 'يظهر التنسيق فورًا. إذا كانت البنية غير صالحة، ستظهر رسالة تحدّد موضع الخطأ.',
                2 => 'استخدم زر التصغير لإعادة النص إلى صيغة مضغوطة مناسبة للنقل.',
                3 => 'انسخ النتيجة أو ألصقها مباشرةً في محرّرك.',
            ],
            'faq' => [
                0 => [
                    'q' => 'لماذا يُعدّ JSON الخاص بي غير صالح مع أنه يعمل في المتصفح؟',
                    'a' => 'ربما كان كائن JavaScript لا JSON. يشترط JSON وضع المفاتيح بين علامات اقتباس مزدوجة، ولا يسمح بالفواصل الأخيرة أو علامات الاقتباس المفردة.',
                ],
                1 => [
                    'q' => 'هل تُحفظ بياناتي في أي مكان؟',
                    'a' => 'لا. تجري المعالجة في متصفحك ولا يصل أي طلب إلى خوادمنا. سيظلّ بإمكانك استخدام الأداة حتى بعد قطع اتصال الإنترنت.',
                ],
                2 => [
                    'q' => 'هل تتعامل الأداة مع الملفات الكبيرة؟',
                    'a' => 'نعم، تبقى الأداة سريعة الاستجابة حتى بضعة ميغابايت. وبعد ذلك تعتمد السرعة على ذاكرة جهازك ومعالجه.',
                ],
            ],
        ],
        "fa" => [
            "intro" => "JSON فشرده‌ای که از یک API برمی‌گردد عملاً غیرقابل‌خواندن است؛ این ابزار آن را تورفتگی‌دار می‌کند و اگر ساختارش خراب باشد، محل دقیق خطا را نشان می‌دهد. شایع‌ترین دلیل نامعتبر بودن JSON یک کاماست که بعد از آخرین عضو آرایه یا شیء جا مانده — چیزی که در جاوااسکریپت مجاز است ولی در JSON نه.",
            "steps" => [
                "خروجی API یا محتوای فایل JSON را در کادر ورودی بچسبانید.",
                "قالب‌بندی بلافاصله انجام می‌شود؛ اگر ساختار معتبر نباشد پیام خطا با شماره‌ی موقعیت نمایش داده می‌شود.",
                "برای بازگرداندن به حالت فشرده (کم‌حجم برای انتقال) دکمه‌ی فشرده‌سازی را بزنید.",
                "نتیجه را کپی کنید یا مستقیم در ویرایشگر خود بچسبانید.",
            ],
            "faq" => [
                ["q" => "چرا JSON من نامعتبر اعلام می‌شود در حالی که در مرورگر کار می‌کند؟", "a" => "احتمالاً یک شیء جاوااسکریپت است نه JSON. در JSON کلیدها باید داخل گیومه‌ی دوتایی باشند، کامای انتهایی مجاز نیست و نقل‌قول تکی پذیرفته نمی‌شود."],
                ["q" => "داده‌ی من جایی ذخیره می‌شود؟", "a" => "خیر. کل پردازش داخل مرورگر شما انجام می‌شود و هیچ درخواستی به سرور ما ارسال نمی‌شود؛ می‌توانید اتصال اینترنت را قطع کنید و ابزار همچنان کار می‌کند."],
                ["q" => "با فایل‌های بزرگ هم کار می‌کند؟", "a" => "بله، تا چند مگابایت روان است. برای فایل‌های خیلی بزرگ‌تر سرعت به حافظه و پردازنده‌ی دستگاه خودتان بستگی دارد."],
            ],
        ],
        "en" => [
            "intro" => "Minified JSON coming back from an API is effectively unreadable; this tool indents it and, when the structure is broken, points to exactly where. The most common cause of invalid JSON is a trailing comma after the last array or object member — legal in JavaScript, but not in JSON.",
            "steps" => [
                "Paste your API response or JSON file contents into the input box.",
                "Formatting happens instantly; if the structure is invalid you get an error message with the position.",
                "Use the minify button to collapse it back down for transport.",
                "Copy the result or paste it straight into your editor.",
            ],
            "faq" => [
                ["q" => "Why is my JSON reported as invalid when it works in the browser?", "a" => "It is probably a JavaScript object rather than JSON. JSON requires double-quoted keys, forbids trailing commas and does not accept single quotes."],
                ["q" => "Is my data stored anywhere?", "a" => "No. Everything runs inside your browser and no request reaches our servers — you can disconnect from the internet and the tool still works."],
                ["q" => "Does it handle large files?", "a" => "Yes, it stays responsive up to several megabytes. Beyond that, speed depends on your own device memory and CPU."],
            ],
        ],
        "tr" => [
            "intro" => "Bir API'den dönen sıkıştırılmış JSON pratikte okunamaz; bu araç onu girintiler ve yapı bozuksa hatanın tam yerini gösterir. Geçersiz JSON'un en yaygın nedeni son dizi veya nesne üyesinden sonra kalan virgüldür — JavaScript'te serbesttir, JSON'da değil.",
            "steps" => [
                "API yanıtınızı veya JSON dosya içeriğinizi giriş kutusuna yapıştırın.",
                "Biçimlendirme anında yapılır; yapı geçersizse konum bilgisiyle hata mesajı görürsünüz.",
                "Aktarım için tekrar küçültmek isterseniz sıkıştırma düğmesini kullanın.",
                "Sonucu kopyalayın veya doğrudan editörünüze yapıştırın.",
            ],
            "faq" => [
                ["q" => "Tarayıcıda çalışan JSON neden geçersiz gösteriliyor?", "a" => "Muhtemelen JSON değil bir JavaScript nesnesidir. JSON çift tırnaklı anahtar ister, sondaki virgülü yasaklar ve tek tırnağı kabul etmez."],
                ["q" => "Verim bir yerde saklanıyor mu?", "a" => "Hayır. Her şey tarayıcınızda çalışır, sunucularımıza hiçbir istek gitmez — internet bağlantısını kesseniz bile araç çalışmaya devam eder."],
                ["q" => "Büyük dosyalarla çalışır mı?", "a" => "Evet, birkaç megabayta kadar akıcıdır. Ötesinde hız kendi cihazınızın belleğine ve işlemcisine bağlıdır."],
            ],
        ],
    ],

    "base64" => [
        'ru' => [
            'intro' => 'Base64 превращает двоичные данные в текст, который можно передать по текстовому каналу: через почту, JSON или URL. Это не шифрование: любой может выполнить обратное преобразование на этой же странице. Не используйте Base64 для сокрытия пароля или ключа API.',
            'steps' => [
                0 => 'Введите текст или данные в поле выше.',
                1 => 'Нажмите «Кодировать» для преобразования в Base64 или «Декодировать» для обратного преобразования.',
                2 => 'Если результат выглядит нечитаемым, на входе, вероятно, некорректный Base64 или двоичные данные.',
                3 => 'Скопируйте результат.',
            ],
            'faq' => [
                0 => [
                    'q' => 'Обеспечивает ли Base64 какую-либо защиту?',
                    'a' => 'Нет. Это обратимое преобразование формата. Для конфиденциальности нужно настоящее шифрование, например AES.',
                ],
                1 => [
                    'q' => 'Почему объём данных увеличился?',
                    'a' => 'Base64 превращает каждые 3 байта в 4 символа: объём увеличивается примерно на 33 процента. Поэтому встраивать большое изображение прямо в CSS обычно невыгодно.',
                ],
                2 => [
                    'q' => 'Где это обычно используется?',
                    'a' => 'В почтовых вложениях, URL data:image в HTML и CSS, заголовке Authorization при аутентификации Basic и для передачи двоичных данных в JSON.',
                ],
            ],
        ],
        'az' => [
            'intro' => 'Base64 ikilik məlumatı e-poçt, JSON və ya URL kimi mətn kanallarında ötürülə bilən mətnə çevirir. Bu şifrələmə deyil — hər kəs elə bu səhifədə onu geri aça bilər. Parolu və ya API açarını gizlətmək üçün Base64-dən istifadə etməyin.',
            'steps' => [
                0 => 'Mətni və ya məlumatı yuxarıdakı sahəyə daxil edin.',
                1 => 'Base64-ə çevirmək üçün «Kodlaşdır», geri çevirmək üçün «Kodu aç» düyməsinə basın.',
                2 => 'Nəticə oxunmursa, giriş ya etibarlı Base64 deyil, ya da ikilik məlumatdır.',
                3 => 'Nəticəni kopyalayın.',
            ],
            'faq' => [
                0 => [
                    'q' => 'Base64 məlumatı qoruyurmu?',
                    'a' => 'Xeyr. Bu, geri çevrilə bilən format dəyişikliyidir. Məxfilik üçün AES kimi şifrələmə lazımdır.',
                ],
                1 => [
                    'q' => 'Məlumatın həcmi niyə artdı?',
                    'a' => 'Base64 hər 3 baytı 4 simvola çevirir; həcm təxminən 33 faiz artır. Buna görə böyük şəkli birbaşa CSS-ə daxil etmək adətən sərfəli deyil.',
                ],
                2 => [
                    'q' => 'Adətən harada işlədilir?',
                    'a' => 'E-poçt qoşmalarında, HTML və CSS-də data:image URL-lərində, Basic doğrulamasında Authorization başlığında və JSON daxilində ikilik məlumat daşımaq üçün.',
                ],
            ],
        ],
        'fr' => [
            'intro' => 'Base64 transforme les données binaires en texte transmissible par e-mail, dans du JSON ou dans une URL. Ce n’est pas du chiffrement : n’importe qui peut inverser la conversion sur cette page. N’utilisez jamais Base64 pour masquer un mot de passe ou une clé d’API.',
            'steps' => [
                0 => 'Saisissez votre texte ou vos données dans le champ ci-dessus.',
                1 => 'Choisissez « Encoder » pour convertir en Base64 ou « Décoder » pour revenir au texte d’origine.',
                2 => 'Si le résultat décodé est illisible, les données d’entrée ne sont probablement pas en Base64 valide, ou elles représentent des données binaires.',
                3 => 'Copiez le résultat obtenu.',
            ],
            'faq' => [
                0 => [
                    'q' => 'Base64 apporte-t-il une quelconque sécurité ?',
                    'a' => 'Aucune. Il s’agit simplement d’un changement de format réversible. Pour préserver la confidentialité, utilisez un vrai chiffrement, tel qu’AES.',
                ],
                1 => [
                    'q' => 'Pourquoi les données prennent-elles plus de place ?',
                    'a' => 'Base64 transforme chaque groupe de 3 octets en 4 caractères, soit environ 33 pour cent de plus. Intégrer une image volumineuse directement dans le CSS est donc rarement avantageux.',
                ],
                2 => [
                    'q' => 'Dans quels cas l’utilise-t-on souvent ?',
                    'a' => 'Dans les pièces jointes, les URL data:image en HTML ou en CSS, l’en-tête Authorization de l’authentification Basic et le transport de données binaires dans du JSON.',
                ],
            ],
        ],
        'ar' => [
            'intro' => 'يحوّل Base64 البيانات الثنائية إلى نص قابل للنقل عبر قنوات نصية مثل البريد الإلكتروني أو JSON أو عنوان URL. هذا ليس تشفيرًا؛ يمكن لأي شخص عكس التحويل من هذه الصفحة. لا تستخدم Base64 لإخفاء كلمة مرور أو مفتاح API.',
            'steps' => [
                0 => 'أدخل النص أو البيانات في الحقل أعلاه.',
                1 => 'اضغط «ترميز» للتحويل إلى Base64 أو «فك الترميز» لعكس التحويل.',
                2 => 'إذا بدا الناتج غير مفهوم، فربما كان الإدخال ليس بصيغة Base64 صالحة أو كان يمثّل بيانات ثنائية.',
                3 => 'انسخ النتيجة.',
            ],
            'faq' => [
                0 => [
                    'q' => 'هل يوفّر Base64 أي حماية؟',
                    'a' => 'لا. إنه مجرد تغيير صيغة قابل للعكس. ولحماية السرّية تحتاج إلى تشفير فعلي مثل AES.',
                ],
                1 => [
                    'q' => 'لماذا ازداد حجم بياناتي؟',
                    'a' => 'يحوّل Base64 كل 3 بايتات إلى 4 محارف، أي زيادة بنحو 33 بالمئة. لذلك لا يكون تضمين صورة كبيرة مباشرةً في CSS خيارًا مناسبًا عادةً.',
                ],
                2 => [
                    'q' => 'أين يُستخدم عادةً؟',
                    'a' => 'في مرفقات البريد، وعناوين data:image ضمن HTML وCSS، وترويسة Authorization في المصادقة Basic، ونقل البيانات الثنائية داخل JSON.',
                ],
            ],
        ],
        "fa" => [
            "intro" => "Base64 داده‌ی دودویی را به متنی تبدیل می‌کند که از کانال‌های متنی مثل ایمیل، JSON یا آدرس اینترنتی سالم عبور کند. مهم است بدانید این رمزنگاری نیست — هرکسی می‌تواند آن را در همین صفحه بازگرداند؛ پس هرگز رمز عبور یا کلید API را با Base64 مخفی نکنید.",
            "steps" => [
                "متن یا داده‌ی خود را در کادر بالا وارد کنید.",
                "دکمه‌ی کدگذاری را برای تبدیل به Base64 یا کدگشایی را برای بازگرداندن بزنید.",
                "اگر خروجی کدگشایی نامفهوم بود، ورودی احتمالاً Base64 معتبر نیست یا داده‌ی دودویی است.",
                "نتیجه را کپی کنید.",
            ],
            "faq" => [
                ["q" => "آیا Base64 امنیت ایجاد می‌کند؟", "a" => "خیر، هیچ امنیتی ندارد. صرفاً یک تغییر قالب برگشت‌پذیر است. برای محرمانگی باید از رمزنگاری واقعی مثل AES استفاده کنید."],
                ["q" => "چرا حجم داده بعد از تبدیل بیشتر شد؟", "a" => "Base64 هر ۳ بایت را به ۴ نویسه تبدیل می‌کند، یعنی حدود ۳۳ درصد افزایش حجم. برای همین جاسازی تصویر بزرگ داخل CSS معمولاً ایده‌ی خوبی نیست."],
                ["q" => "کاربرد رایجش کجاست؟", "a" => "پیوست ایمیل، آدرس‌های data:image داخل HTML و CSS، هدر Authorization در احراز هویت Basic، و انتقال داده‌ی دودویی داخل JSON."],
            ],
        ],
        "en" => [
            "intro" => "Base64 turns binary data into text that survives text-only channels like email, JSON or a URL. It is important to understand this is not encryption — anyone can reverse it on this very page, so never use Base64 to hide a password or API key.",
            "steps" => [
                "Enter your text or data in the box above.",
                "Press encode to convert to Base64, or decode to reverse it.",
                "If decoded output looks like garbage, the input is probably not valid Base64 or is binary data.",
                "Copy the result.",
            ],
            "faq" => [
                ["q" => "Does Base64 provide any security?", "a" => "None at all. It is a reversible format change. For confidentiality you need real encryption such as AES."],
                ["q" => "Why did my data get bigger?", "a" => "Base64 maps every 3 bytes to 4 characters, roughly a 33 percent increase. That is why embedding a large image inside CSS is usually a poor trade."],
                ["q" => "Where is it commonly used?", "a" => "Email attachments, data:image URLs in HTML and CSS, the Authorization header in Basic auth, and carrying binary data inside JSON."],
            ],
        ],
        "tr" => [
            "intro" => "Base64, ikili veriyi e-posta, JSON veya URL gibi yalnızca metin taşıyan kanallardan sağ geçebilen metne çevirir. Bunun şifreleme olmadığını bilmek önemli — herkes tam bu sayfada geri çevirebilir, bu yüzden parola veya API anahtarını Base64 ile asla gizlemeyin.",
            "steps" => [
                "Metninizi veya verinizi yukarıdaki kutuya girin.",
                "Base64'e çevirmek için kodla, geri almak için çöz düğmesine basın.",
                "Çözülen çıktı anlamsız görünüyorsa giriş geçerli Base64 değildir veya ikili veridir.",
                "Sonucu kopyalayın.",
            ],
            "faq" => [
                ["q" => "Base64 güvenlik sağlar mı?", "a" => "Hiç sağlamaz. Geri döndürülebilir bir biçim değişikliğidir. Gizlilik için AES gibi gerçek şifreleme gerekir."],
                ["q" => "Verim neden büyüdü?", "a" => "Base64 her 3 baytı 4 karaktere çevirir, yaklaşık yüzde 33 artış. Büyük bir görseli CSS içine gömmek bu yüzden genelde iyi bir takas değildir."],
                ["q" => "Yaygın kullanım alanı nedir?", "a" => "E-posta ekleri, HTML ve CSS içindeki data:image adresleri, Basic kimlik doğrulamadaki Authorization başlığı ve JSON içinde ikili veri taşıma."],
            ],
        ],
    ],

    "url-encoder" => [
        'ru' => [
            'intro' => 'В URL допустим ограниченный набор символов. Пробелы, нелатинские буквы и знаки вроде амперсанда или знака равенства нужно процентно кодировать, иначе ссылка перестанет работать. Инструмент выполняет то же преобразование, что и encodeURIComponent в JavaScript.',
            'steps' => [
                0 => 'Введите URL или параметр, который нужно закодировать.',
                1 => 'Нажмите «Кодировать», чтобы преобразовать специальные символы в процентный формат.',
                2 => 'Выберите «Декодировать», чтобы прочитать уже закодированный URL.',
                3 => 'Вставьте результат в код или адресную строку.',
            ],
            'faq' => [
                0 => [
                    'q' => 'Чем кодирование всего URL отличается от кодирования параметра?',
                    'a' => 'Кодирование всего URL преобразует и структурные двоеточия с косыми чертами, из-за чего ссылка перестаёт работать. Обычно кодируют только значения параметров.',
                ],
                1 => [
                    'q' => 'Пробел нужно заменять на %20 или на плюс?',
                    'a' => 'В пути всегда используйте %20. Плюс обозначает пробел только в строке запроса при старом формате кодирования форм.',
                ],
                2 => [
                    'q' => 'Работают ли URL с нелатинскими буквами?',
                    'a' => 'Да. Браузеры отправляют их в процентно кодированном виде, но показывают читаемыми. Если передаёте ссылку другим способом, надёжнее вставлять закодированную версию.',
                ],
            ],
        ],
        'az' => [
            'intro' => 'URL-lər məhdud simvol dəstini qəbul edir. Boşluqları, latın əlifbasından kənar hərfləri, ampersand və bərabərlik kimi işarələri faizlə kodlaşdırmaq lazımdır, yoxsa keçid işləməz. Alət JavaScript-dəki encodeURIComponent ilə eyni işi görür.',
            'steps' => [
                0 => 'Kodlaşdırmaq istədiyiniz URL-i və ya parametri daxil edin.',
                1 => 'Xüsusi simvolları faiz formatına çevirmək üçün «Kodlaşdır» düyməsinə basın.',
                2 => 'Əvvəlcədən kodlaşdırılmış URL-i oxumaq üçün «Kodu aç» seçin.',
                3 => 'Nəticəni kodunuzda və ya ünvan sətrində istifadə edin.',
            ],
            'faq' => [
                0 => [
                    'q' => 'Bütöv URL-i kodlaşdırmaqla parametri kodlaşdırmağın fərqi nədir?',
                    'a' => 'Bütöv URL kodlaşdırılanda onun quruluşundakı iki nöqtələr və kəsr xətləri də çevrilir, keçid pozulur. Adətən yalnız parametr dəyərləri kodlaşdırılır.',
                ],
                1 => [
                    'q' => 'Boşluq %20 ilə, yoxsa toplama işarəsi ilə əvəz olunmalıdır?',
                    'a' => 'Yolda həmişə %20 istifadə edin. Toplama işarəsi yalnız köhnə forma kodlaşdırmasında sorğu sətrində boşluq deməkdir.',
                ],
                2 => [
                    'q' => 'Latın əlifbasından kənar hərfləri olan URL-lər işləyirmi?',
                    'a' => 'Bəli. Brauzerlər onları faizlə kodlaşdırılmış formada göndərir, amma oxunaqlı göstərirlər. Başqa yerdə paylaşanda kodlaşdırılmış versiyanı yapışdırmaq daha etibarlıdır.',
                ],
            ],
        ],
        'fr' => [
            'intro' => 'Les URL admettent un ensemble limité de caractères. Les espaces, les lettres non latines et des signes comme l’esperluette ou le signe égal doivent être encodés en pourcentage pour que le lien fonctionne. Cet outil reproduit le comportement de encodeURIComponent en JavaScript.',
            'steps' => [
                0 => 'Saisissez l’URL ou le paramètre à encoder.',
                1 => 'Cliquez sur « Encoder » pour convertir les caractères spéciaux au format avec pourcentage.',
                2 => 'Choisissez « Décoder » pour lire une URL déjà encodée.',
                3 => 'Utilisez le résultat dans votre code ou dans la barre d’adresse.',
            ],
            'faq' => [
                0 => [
                    'q' => 'Quelle différence entre encoder l’URL entière et encoder un paramètre ?',
                    'a' => 'Encoder toute l’URL transforme aussi les deux-points et les barres obliques qui en forment la structure, ce qui casse le lien. En général, n’encodez que les valeurs des paramètres.',
                ],
                1 => [
                    'q' => 'Faut-il remplacer une espace par %20 ou par un signe plus ?',
                    'a' => 'Dans le chemin, utilisez toujours %20. Le signe plus ne représente une espace que dans la chaîne de requête avec l’ancien encodage des formulaires.',
                ],
                2 => [
                    'q' => 'Les URL comportant des caractères non latins fonctionnent-elles ?',
                    'a' => 'Oui. Les navigateurs les transmettent encodées en pourcentage, mais les affichent sous une forme lisible. Pour les partager ailleurs, il est plus sûr de coller la version encodée.',
                ],
            ],
        ],
        'ar' => [
            'intro' => 'تقبل عناوين URL مجموعة محدودة من المحارف. يجب ترميز المسافات والأحرف غير اللاتينية ورموز مثل علامة العطف أو المساواة بالترميز المئوي كي يعمل الرابط. تنفّذ الأداة ما تنفّذه دالة encodeURIComponent في JavaScript تمامًا.',
            'steps' => [
                0 => 'أدخل عنوان URL أو المُعامل الذي تريد ترميزه.',
                1 => 'اضغط «ترميز» لتحويل المحارف الخاصة إلى صيغة الترميز المئوي.',
                2 => 'اختر «فك الترميز» لقراءة عنوان URL مرمّز مسبقًا.',
                3 => 'استخدم الناتج في الكود أو في شريط العناوين.',
            ],
            'faq' => [
                0 => [
                    'q' => 'ما الفرق بين ترميز عنوان URL كامل وترميز مُعامل؟',
                    'a' => 'يؤدّي ترميز العنوان كاملًا إلى تحويل النقطتين والشرطات المائلة التي تكوّن بنيته، فيتعطّل الرابط. في العادة، رمّز قيم المُعاملات فقط.',
                ],
                1 => [
                    'q' => 'هل تُستبدل المسافة بـ %20 أم بعلامة زائد؟',
                    'a' => 'استخدم %20 دائمًا في المسار. ولا تعني علامة الزائد مسافةً إلا في سلسلة الاستعلام عند استخدام ترميز النماذج القديم.',
                ],
                2 => [
                    'q' => 'هل تعمل عناوين URL التي تتضمّن أحرفًا غير لاتينية؟',
                    'a' => 'نعم. ترسلها المتصفحات بالترميز المئوي لكنها تعرضها بصيغة مقروءة. وعند مشاركتها في مكان آخر، يكون لصق النسخة المرمّزة أفضل.',
                ],
            ],
        ],
        "fa" => [
            "intro" => "آدرس‌های اینترنتی فقط مجموعه‌ی محدودی از نویسه‌ها را می‌پذیرند؛ فاصله، حروف فارسی و نشانه‌هایی مثل و یا مساوی باید به شکل درصدی کدگذاری شوند تا لینک نشکند. این ابزار همان کاری را می‌کند که تابع encodeURIComponent در جاوااسکریپت انجام می‌دهد.",
            "steps" => [
                "آدرس یا پارامتری که می‌خواهید کدگذاری شود را وارد کنید.",
                "کدگذاری را بزنید تا نویسه‌های ویژه به شکل درصدی درآیند.",
                "برای خواندن یک آدرس کدگذاری‌شده، کدگشایی را انتخاب کنید.",
                "خروجی را در کد یا نوار آدرس خود استفاده کنید.",
            ],
            "faq" => [
                ["q" => "تفاوت کدگذاری کل آدرس با یک پارامتر چیست؟", "a" => "اگر کل آدرس را کدگذاری کنید، دونقطه و اسلش‌های ساختاری هم تبدیل می‌شوند و لینک از کار می‌افتد. معمولاً باید فقط مقدار پارامترها را کدگذاری کنید."],
                ["q" => "فاصله باید %20 شود یا علامت جمع؟", "a" => "در مسیر آدرس همیشه %20. علامت جمع فقط در بخش پرسمان و در قالب فرم‌های قدیمی معنای فاصله دارد."],
                ["q" => "آدرس فارسی درست کار می‌کند؟", "a" => "بله. مرورگرها حروف فارسی را به شکل کدگذاری‌شده به سرور می‌فرستند ولی در نوار آدرس خوانا نشان می‌دهند؛ برای اشتراک‌گذاری در جاهای دیگر بهتر است نسخه‌ی کدگذاری‌شده را بگذارید."],
            ],
        ],
        "en" => [
            "intro" => "URLs accept only a limited character set; spaces, non-Latin letters and symbols like ampersand or equals must be percent-encoded or the link breaks. This tool does exactly what encodeURIComponent does in JavaScript.",
            "steps" => [
                "Enter the URL or parameter you want encoded.",
                "Press encode to convert special characters to percent form.",
                "Choose decode to read an already-encoded URL.",
                "Use the output in your code or address bar.",
            ],
            "faq" => [
                ["q" => "What is the difference between encoding a full URL and a parameter?", "a" => "Encoding a full URL also converts the structural colons and slashes, which breaks the link. Normally you should encode only parameter values."],
                ["q" => "Should a space become %20 or a plus sign?", "a" => "Always %20 in the path. The plus sign only means space inside the query string under legacy form encoding."],
                ["q" => "Do non-Latin URLs work?", "a" => "Yes. Browsers send them percent-encoded but display them readably. When sharing elsewhere, the encoded version is the safer form to paste."],
            ],
        ],
        "tr" => [
            "intro" => "Adresler yalnızca sınırlı bir karakter kümesi kabul eder; boşluk, Latin dışı harfler ve ve işareti gibi semboller yüzde biçiminde kodlanmazsa bağlantı bozulur. Bu araç JavaScript'teki encodeURIComponent ile aynı işi yapar.",
            "steps" => [
                "Kodlanmasını istediğiniz adresi veya parametreyi girin.",
                "Özel karakterleri yüzde biçimine çevirmek için kodla düğmesine basın.",
                "Kodlanmış bir adresi okumak için çöz seçeneğini kullanın.",
                "Çıktıyı kodunuzda veya adres çubuğunuzda kullanın.",
            ],
            "faq" => [
                ["q" => "Tam adresi kodlamakla parametreyi kodlamak arasındaki fark nedir?", "a" => "Tam adresi kodlarsanız yapısal iki nokta ve eğik çizgiler de dönüşür ve bağlantı çalışmaz. Normalde yalnızca parametre değerlerini kodlamalısınız."],
                ["q" => "Boşluk %20 mi artı işareti mi olmalı?", "a" => "Yolda her zaman %20. Artı işareti yalnızca sorgu dizesinde eski form kodlamasında boşluk anlamına gelir."],
                ["q" => "Latin dışı adresler çalışır mı?", "a" => "Evet. Tarayıcılar bunları kodlanmış gönderir ama okunur gösterir. Başka yerde paylaşırken kodlanmış sürüm daha güvenlidir."],
            ],
        ],
    ],

    "jwt-decoder" => [
        'ru' => [
            'intro' => 'Подписанный JWT в компактном формате обычно состоит из трёх частей, разделённых точками: заголовка, полезной нагрузки и подписи. Заголовок и нагрузка закодированы в Base64url, а не зашифрованы. Инструмент их декодирует и показывает такие поля, как срок действия, в виде читаемой даты.',
            'steps' => [
                0 => 'Вставьте токен целиком в поле.',
                1 => 'Заголовок и полезная нагрузка сразу декодируются и форматируются.',
                2 => 'Время выпуска и истечения срока отображается как читаемая дата. Индикатор срока не подтверждает действительность или подлинность токена.',
                3 => 'Найдите утверждения вашего приложения в том же выводе полезной нагрузки.',
            ],
            'faq' => [
                0 => [
                    'q' => 'Проверяет ли инструмент подпись?',
                    'a' => 'Нет, инструмент только декодирует. Для проверки подписи нужны ожидаемый алгоритм и доверенный ключ проверки. Никогда не раскрывайте общий секрет в браузере.',
                ],
                1 => [
                    'q' => 'Тогда чем защищён JWT, если его может прочитать любой?',
                    'a' => 'Проверенная подпись помогает сохранить целостность, но не обеспечивает конфиденциальность полезной нагрузки. Получающее приложение должно проверить подпись и применимые утверждения. Не помещайте чувствительные данные в незашифрованную нагрузку.',
                ],
                2 => [
                    'q' => 'Рискованно ли вставлять настоящий токен?',
                    'a' => 'Страница работает целиком в браузере и никуда не отправляет токен. Тем не менее не вставляйте токены из рабочей среды в онлайн-инструменты.',
                ],
            ],
        ],
        'az' => [
            'intro' => 'Kompakt imzalı JWT adətən nöqtələrlə ayrılan üç hissədən ibarətdir: başlıq, faydalı yük və imza. Başlıq və yük Base64url ilə kodlaşdırılır, şifrələnmir. Alət bunları dekodlaşdırır və bitmə vaxtı kimi sahələri oxunaqlı tarixə çevirir.',
            'steps' => [
                0 => 'Tokeni bütöv şəkildə xanaya yapışdırın.',
                1 => 'Başlıq və faydalı yük dərhal dekodlaşdırılıb formatlanır.',
                2 => 'Buraxılış və bitmə vaxtları oxunaqlı tarix kimi göstərilir. Bitmə göstəricisi tokenin etibarlı və ya həqiqi olduğunu sübut etmir.',
                3 => 'Tətbiqinizə aid məlumat sahələrini eyni faydalı yük çıxışında yoxlayın.',
            ],
            'faq' => [
                0 => [
                    'q' => 'Alət imzanı təsdiqləyirmi?',
                    'a' => 'Xeyr, alət yalnız dekodlaşdırır. İmzanı yoxlamaq üçün gözlənilən alqoritm və etibarlı yoxlama açarı lazımdır. Ortaq məxfi açarı heç vaxt brauzerdə açıqlamayın.',
                ],
                1 => [
                    'q' => 'Hamı JWT-ni oxuya bilirsə, təhlükəsizlik necə təmin olunur?',
                    'a' => 'Yoxlanılmış imza məlumatın bütövlüyünü qoruyur, amma yükü məxfi etmir. Qəbul edən tətbiq imzanı və aidiyyəti məlumat sahələrini yoxlamalıdır. Şifrələnməmiş yükdə həssas məlumat saxlamayın.',
                ],
                2 => [
                    'q' => 'Buraya həqiqi token yapışdırmaq risklidirmi?',
                    'a' => 'Səhifə tamamilə brauzerdə işləyir və token heç yerə göndərilmir. Buna baxmayaraq, istehsal mühitinin tokenlərini onlayn alətlərə yapışdırmamaq yaxşı təcrübədir.',
                ],
            ],
        ],
        'fr' => [
            'intro' => 'Un JWT signé au format compact comporte généralement trois parties séparées par des points : l’en-tête, la charge utile et la signature. L’en-tête et la charge utile sont encodés en Base64url, pas chiffrés. L’outil les décode et affiche notamment l’expiration sous forme de date lisible.',
            'steps' => [
                0 => 'Collez le jeton complet dans le champ.',
                1 => 'L’en-tête et la charge utile sont immédiatement décodés et mis en forme.',
                2 => 'Les dates d’émission et d’expiration s’affichent dans un format lisible. L’indicateur d’expiration ne prouve ni la validité ni l’authenticité du jeton.',
                3 => 'Consultez les claims propres à votre application dans la même charge utile.',
            ],
            'faq' => [
                0 => [
                    'q' => 'L’outil vérifie-t-il la signature ?',
                    'a' => 'Non, il ne fait que décoder. La vérification de la signature exige l’algorithme attendu et une clé de vérification de confiance. N’exposez jamais un secret partagé dans le navigateur.',
                ],
                1 => [
                    'q' => 'Si tout le monde peut le lire, comment un JWT reste-t-il sûr ?',
                    'a' => 'Une signature vérifiée aide à protéger l’intégrité ; elle ne rend pas la charge utile confidentielle. L’application destinataire doit contrôler la signature et les claims applicables. Ne placez pas de données sensibles dans une charge utile non chiffrée.',
                ],
                2 => [
                    'q' => 'Est-il risqué de coller un vrai jeton ici ?',
                    'a' => 'La page fonctionne entièrement dans votre navigateur et le jeton n’est envoyé nulle part. Il reste préférable de ne jamais coller de jetons de production dans un outil en ligne.',
                ],
            ],
        ],
        'ar' => [
            'intro' => 'يتألف JWT الموقّع بصيغته المدمجة عادةً من ثلاثة أجزاء تفصلها نقاط: الترويسة والحمولة والتوقيع. الترويسة والحمولة مرمّزتان بصيغة Base64url وليستا مشفّرتين. تفكّ الأداة ترميزهما وتعرض حقولًا مثل وقت الانتهاء كتاريخ مقروء.',
            'steps' => [
                0 => 'ألصق الرمز كاملًا في الحقل.',
                1 => 'تُفكّ ترويسة الرمز وحمولته وتُنسّقان فورًا.',
                2 => 'يُعرض وقتا الإصدار والانتهاء بتواريخ مقروءة. ولا يثبت مؤشر الانتهاء صلاحية الرمز أو أصالته.',
                3 => 'افحص حقول تطبيقك المخصّصة في مخرجات الحمولة نفسها.',
            ],
            'faq' => [
                0 => [
                    'q' => 'هل تتحقّق الأداة من التوقيع؟',
                    'a' => 'لا؛ تقتصر الأداة على فك الترميز. يتطلّب التحقّق من التوقيع الخوارزمية المتوقعة ومفتاح تحقّق موثوقًا. لا تكشف سرًا مشتركًا في المتصفح.',
                ],
                1 => [
                    'q' => 'كيف يكون JWT آمنًا إذا استطاع أي شخص قراءته؟',
                    'a' => 'يساعد التوقيع المتحقَّق منه على صون سلامة البيانات، لكنه لا يجعل الحمولة سرّية. على التطبيق المستقبِل التحقّق من التوقيع والحقول ذات الصلة. لا تضع بيانات حساسة في حمولة غير مشفّرة.',
                ],
                2 => [
                    'q' => 'هل ينطوي لصق رمز حقيقي هنا على مخاطرة؟',
                    'a' => 'تعمل الصفحة داخل متصفحك بالكامل ولا ترسل الرمز إلى أي جهة. ومع ذلك، الأفضل ألّا تلصق رموز بيئة الإنتاج في أي أداة على الإنترنت.',
                ],
            ],
        ],
        "fa" => [
            "intro" => 'JWT امضاشده در قالب فشرده معمولاً سه بخش با جداکنندهٔ نقطه دارد: سرآیند، محتوای توکن و امضا. سرآیند و محتوا با Base64url کدگذاری شده‌اند، نه رمزنگاری. این ابزار آن‌ها را رمزگشایی می‌کند و فیلدهایی مثل زمان انقضا را به تاریخ خوانا تبدیل می‌کند.',
            "steps" => [
                "توکن کامل را در کادر بچسبانید.",
                "هدر و محتوا بلافاصله رمزگشایی و قالب‌بندی می‌شوند.",
                'زمان صدور و انقضا به تاریخ خوانا نمایش داده می‌شوند. نشانگر انقضا معتبر یا اصیل بودن توکن را ثابت نمی‌کند.',
                "ادعاهای دلخواه برنامه‌ی خودتان را در همان خروجی محتوا ببینید.",
            ],
            "faq" => [
                ["q" => "این ابزار امضای توکن را بررسی می‌کند؟", "a" => 'خیر. این ابزار فقط کدگشایی می‌کند. اعتبارسنجی امضا به الگوریتم مورد انتظار و کلید معتبرِ بررسی امضا نیاز دارد. هرگز کلید محرمانهٔ مشترک را در مرورگر قرار ندهید.'],
                ["q" => "پس JWT چطور امن است اگر همه بتوانند بخوانندش؟", "a" => 'امضای اعتبارسنجی‌شده به حفظ یکپارچگی کمک می‌کند، نه محرمانگی. برنامهٔ دریافت‌کننده باید امضا و ادعاهای مرتبط را بررسی کند. اطلاعات حساس را در محتوای رمزنگاری‌نشده قرار ندهید.'],
                ["q" => "چسباندن توکن واقعی اینجا خطرناک است؟", "a" => "این صفحه کاملاً داخل مرورگر شما اجرا می‌شود و توکن به هیچ سروری ارسال نمی‌شود. با این حال عادت خوبی است که توکن‌های محیط عملیاتی را در هیچ ابزار آنلاینی نچسبانید."],
            ],
        ],
        "en" => [
            "intro" => 'A signed JWT in compact form typically has three dot-separated parts: header, payload and signature. The header and payload are Base64url-encoded, not encrypted. This tool decodes them and displays fields like expiry as readable dates.',
            "steps" => [
                "Paste the full token into the box.",
                "Header and payload are decoded and formatted instantly.",
                'Issued-at and expiry timestamps appear as readable dates. The expiry indicator does not prove that a token is valid or authentic.',
                "Inspect your application-specific claims in the same payload output.",
            ],
            "faq" => [
                ["q" => "Does this verify the signature?", "a" => 'No. This tool only decodes. Signature verification requires the expected algorithm and a trusted verification key. Never expose a shared secret in the browser.'],
                ["q" => "Then how is a JWT secure if everyone can read it?", "a" => 'A verified signature helps protect integrity; it does not make the payload confidential. A receiving application must verify the signature and applicable claims. Do not put sensitive data in the unencrypted payload.'],
                ["q" => "Is pasting a real token here risky?", "a" => "This page runs entirely in your browser and the token is never sent anywhere. Even so, it is good practice never to paste production tokens into any online tool."],
            ],
        ],
        "tr" => [
            "intro" => 'Kompakt biçimde imzalı bir JWT genellikle noktayla ayrılan üç bölümden oluşur: başlık, yük ve imza. Başlık ve yük Base64url ile kodlanır, şifrelenmez. Bu araç onları çözer ve son kullanma zamanı gibi alanları okunabilir tarihlerle gösterir.',
            "steps" => [
                "Tam belirteci kutuya yapıştırın.",
                "Başlık ve yük anında çözülüp biçimlendirilir.",
                'Düzenlenme ve sona erme zamanları okunabilir tarih olarak görünür. Sona erme göstergesi, belirtecin geçerli veya özgün olduğunu kanıtlamaz.',
                "Uygulamanıza özel talepleri aynı yük çıktısında inceleyin.",
            ],
            "faq" => [
                ["q" => "Bu araç imzayı doğrular mı?", "a" => 'Hayır. Bu araç yalnızca kodu çözer. İmza doğrulaması, beklenen algoritmayı ve güvenilir bir doğrulama anahtarını gerektirir. Paylaşılan gizli anahtarı tarayıcıya asla vermeyin.'],
                ["q" => "Herkes okuyabiliyorsa JWT nasıl güvenli olur?", "a" => 'Doğrulanmış imza bütünlüğü korumaya yardımcı olur ancak yükü gizli tutmaz. Alan uygulama imzayı ve gerekli iddiaları doğrulamalıdır. Şifrelenmemiş yüke hassas veri koymayın.'],
                ["q" => "Gerçek bir belirteci buraya yapıştırmak riskli mi?", "a" => "Bu sayfa tamamen tarayıcınızda çalışır ve belirteç hiçbir yere gönderilmez. Yine de üretim belirteçlerini hiçbir çevrimiçi araca yapıştırmamak iyi bir alışkanlıktır."],
            ],
        ],
    ],

    "case-converter" => [
        'ru' => [
            'intro' => 'В разных языках и форматах приняты разные соглашения: camelCase в JavaScript, snake_case в Python и kebab-case для URL и классов CSS. Инструмент распознаёт формат ввода и выдаёт все варианты сразу.',
            'steps' => [
                0 => 'Введите текст или имя переменной. Исходный текст уже может быть в camelCase или snake_case.',
                1 => 'Все варианты регистра рассчитываются и показываются одновременно.',
                2 => 'Скопируйте нужный вариант.',
            ],
            'faq' => [
                0 => [
                    'q' => 'Правильно ли разделяется текст в camelCase?',
                    'a' => 'Да. Граница слова определяется по переходу со строчной буквы на прописную, поэтому userFirstName преобразуется в user_first_name.',
                ],
                1 => [
                    'q' => 'Какой формат подходит для имён файлов и URL?',
                    'a' => 'Для читаемых имён файлов и URL используйте kebab-case с дефисами. Google рекомендует разделять слова в URL дефисом, а не подчёркиванием.',
                ],
                2 => [
                    'q' => 'Поддерживается ли текст не на латинице?',
                    'a' => 'В таких письменностях, как персидская и арабская, нет строчных и прописных букв, но разделение слов дефисами или подчёркиваниями по-прежнему работает.',
                ],
            ],
        ],
        'az' => [
            'intro' => 'Müxtəlif dillərin adlandırma qaydaları var: JavaScript-də camelCase, Python-da snake_case, URL və CSS siniflərində kebab-case. Alət giriş formatını tanıyır və bütün variantları bir dəfəyə göstərir.',
            'steps' => [
                0 => 'Mətni və ya dəyişənin adını daxil edin; giriş artıq camelCase və ya snake_case ola bilər.',
                1 => 'Bütün adlandırma variantları hesablanır və eyni anda göstərilir.',
                2 => 'Lazım olan formanı kopyalayın.',
            ],
            'faq' => [
                0 => [
                    'q' => 'Alət camelCase girişini düzgün ayırırmı?',
                    'a' => 'Bəli. Söz sərhədini kiçik hərfdən böyük hərfə keçiddə tapır. Beləcə userFirstName düzgün şəkildə user_first_name olur.',
                ],
                1 => [
                    'q' => 'Fayl adları və URL-lər üçün hansı yazılış daha yaxşıdır?',
                    'a' => 'Oxunaqlı fayl adları və URL-lər üçün defisli kebab-case istifadə edin. Google URL-də sözləri ayırmaq üçün alt xətdən çox defisi tövsiyə edir.',
                ],
                2 => [
                    'q' => 'Latın əlifbasından kənar mətn dəstəklənirmi?',
                    'a' => 'Fars və ərəb yazısında böyük və kiçik hərf fərqi yoxdur, amma sözləri defis və ya alt xətlə ayırmaq yenə mümkündür.',
                ],
            ],
        ],
        'fr' => [
            'intro' => 'Les conventions de nommage varient : camelCase en JavaScript, snake_case en Python, kebab-case pour les URL et les classes CSS. L’outil détecte le format de saisie et produit toutes les variantes en même temps.',
            'steps' => [
                0 => 'Saisissez du texte ou un nom de variable ; l’entrée peut déjà être en camelCase ou en snake_case.',
                1 => 'Toutes les variantes sont calculées et affichées simultanément.',
                2 => 'Copiez la forme dont vous avez besoin.',
            ],
            'faq' => [
                0 => [
                    'q' => 'Le texte en camelCase est-il correctement découpé ?',
                    'a' => 'Oui. Le passage d’une minuscule à une majuscule indique une limite de mot. userFirstName devient donc user_first_name.',
                ],
                1 => [
                    'q' => 'Quelle forme choisir pour les noms de fichiers et les URL ?',
                    'a' => 'Pour des noms de fichiers et des URL lisibles, préférez le kebab-case avec des tirets. Google recommande les tirets plutôt que les traits de soulignement pour les mots dans une URL.',
                ],
                2 => [
                    'q' => 'Les textes non latins sont-ils pris en charge ?',
                    'a' => 'Les écritures comme le persan ou l’arabe n’ont pas de majuscules ni de minuscules. La séparation des mots par des tirets ou des traits de soulignement fonctionne toutefois.',
                ],
            ],
        ],
        'ar' => [
            'intro' => 'للتسمية اصطلاحات مختلفة: camelCase في JavaScript وsnake_case في Python وkebab-case لعناوين URL وفئات CSS. تتعرّف الأداة على الصيغة المدخلة وتنتج جميع الصيغ مرة واحدة.',
            'steps' => [
                0 => 'أدخل النص أو اسم المتغيّر؛ يمكن أن يكون الإدخال بصيغة camelCase أو snake_case أصلًا.',
                1 => 'تُحسب جميع صيغ التسمية وتُعرض في الوقت نفسه.',
                2 => 'انسخ الصيغة التي تحتاج إليها.',
            ],
            'faq' => [
                0 => [
                    'q' => 'هل يُجزّأ الإدخال بصيغة camelCase بشكل صحيح؟',
                    'a' => 'نعم. ترصد الأداة حدود الكلمات عند الانتقال من حرف صغير إلى حرف كبير؛ لذلك يتحوّل userFirstName إلى user_first_name.',
                ],
                1 => [
                    'q' => 'ما الصيغة الأنسب لأسماء الملفات وعناوين URL؟',
                    'a' => 'استخدم kebab-case مع الشرطات لأسماء ملفات وعناوين URL يسهل قراءتها. وتوصي Google بالشرطات بدل الشرطات السفلية للفصل بين الكلمات في العنوان.',
                ],
                2 => [
                    'q' => 'هل تدعم الأداة النصوص غير اللاتينية؟',
                    'a' => 'لا تميّز كتابات مثل الفارسية والعربية بين الأحرف الكبيرة والصغيرة، لكن فصل الكلمات بالشرطات أو الشرطات السفلية يظل ممكنًا.',
                ],
            ],
        ],
        "fa" => [
            "intro" => "هر زبان برنامه‌نویسی قرارداد نام‌گذاری خودش را دارد: جاوااسکریپت camelCase، پایتون snake_case، و آدرس‌ها و کلاس‌های CSS معمولاً kebab-case. این ابزار ورودی را در هر قالبی که باشد تشخیص می‌دهد و همه‌ی حالت‌ها را هم‌زمان تولید می‌کند.",
            "steps" => [
                "متن یا نام متغیر خود را وارد کنید؛ ورودی می‌تواند از قبل camelCase یا snake_case باشد.",
                "همه‌ی حالت‌های تبدیل هم‌زمان محاسبه و نمایش داده می‌شوند.",
                "حالتی که نیاز دارید را کپی کنید.",
            ],
            "faq" => [
                ["q" => "ورودی camelCase را درست می‌شکند؟", "a" => "بله، مرز کلمات را از تغییر حروف کوچک به بزرگ تشخیص می‌دهد؛ پس userFirstName به درستی به user_first_name تبدیل می‌شود."],
                ["q" => "برای نام فایل و آدرس کدام حالت بهتر است؟", "a" => 'برای نام فایل و URL خوانا از kebab-case با خط تیره استفاده کنید. گوگل برای جدا کردن کلمات در URL خط تیره را به زیرخط ترجیح می‌دهد.'],
                ["q" => "متن فارسی را هم پشتیبانی می‌کند؟", "a" => "حالت‌های حروف بزرگ و کوچک روی فارسی معنا ندارند، ولی جداسازی کلمات با خط تیره یا زیرخط روی فارسی هم کار می‌کند."],
            ],
        ],
        "en" => [
            "intro" => "Every language has its own naming convention: camelCase in JavaScript, snake_case in Python, kebab-case for URLs and CSS classes. This tool detects whatever format the input is already in and produces every variant at once.",
            "steps" => [
                "Enter your text or variable name; the input can already be camelCase or snake_case.",
                "All case variants are computed and shown simultaneously.",
                "Copy whichever form you need.",
            ],
            "faq" => [
                ["q" => "Does it split camelCase input correctly?", "a" => "Yes, it detects word boundaries at lower-to-upper transitions, so userFirstName becomes user_first_name properly."],
                ["q" => "Which case is best for filenames and URLs?", "a" => 'Use kebab-case with hyphens for readable filenames and URLs. For URL words, Google recommends hyphens rather than underscores.'],
                ["q" => "Does it support non-Latin text?", "a" => "Upper and lower case have no meaning in scripts like Persian or Arabic, but word separation with hyphens or underscores still works."],
            ],
        ],
        "tr" => [
            "intro" => "Her dilin kendi adlandırma kuralı vardır: JavaScript'te camelCase, Python'da snake_case, adresler ve CSS sınıfları için kebab-case. Bu araç girişin hangi biçimde olduğunu algılar ve tüm varyantları aynı anda üretir.",
            "steps" => [
                "Metninizi veya değişken adınızı girin; giriş zaten camelCase veya snake_case olabilir.",
                "Tüm biçim varyantları aynı anda hesaplanıp gösterilir.",
                "İhtiyacınız olan biçimi kopyalayın.",
            ],
            "faq" => [
                ["q" => "camelCase girişi doğru böler mi?", "a" => "Evet, küçükten büyüğe geçişlerde kelime sınırını algılar, böylece userFirstName düzgün şekilde user_first_name olur."],
                ["q" => "Dosya adı ve adresler için hangi biçim daha iyi?", "a" => 'Okunabilir dosya adları ve URL\'ler için kısa çizgili kebab-case kullanın. Google, URL\'deki sözcükleri ayırmak için alt çizgi yerine kısa çizgi önerir.'],
                ["q" => "Latin dışı metni destekler mi?", "a" => "Farsça veya Arapça gibi yazılarda büyük-küçük harf anlamsızdır, ancak tire veya alt çizgi ile kelime ayırma yine çalışır."],
            ],
        ],
    ],

    "text-counter" => [
        'ru' => [
            'intro' => 'Многие англоязычные инструменты распознают лишь латиницу и не находят слов в персидском или арабском тексте. Этот счётчик учитывает Unicode и отдельно показывает количество слов, символов, строк и абзацев.',
            'steps' => [
                0 => 'Вставьте или введите текст в поле.',
                1 => 'Статистика обновляется по мере ввода без нажатия кнопки.',
                2 => 'Сравните число символов с пробелами и без них для соблюдения ограничений соцсетей.',
                3 => 'Оцените длину статьи по примерному времени чтения.',
            ],
            'faq' => [
                0 => [
                    'q' => 'На какую длину заголовка и метаописания ориентироваться?',
                    'a' => 'При подготовке текста ориентируйтесь примерно на 50–60 символов для заголовка и 120–158 для описания. Это не ограничения Google: видимый текст зависит от результата и ширины экрана.',
                ],
                1 => [
                    'q' => 'Как рассчитывается время чтения?',
                    'a' => 'Расчёт основан на средней скорости примерно 200–250 слов в минуту, распространённом ориентире для веб-текстов.',
                ],
                2 => [
                    'q' => 'Хранится ли мой текст?',
                    'a' => 'Нет. Подсчёт идёт целиком в браузере, текст не покидает устройство.',
                ],
            ],
        ],
        'az' => [
            'intro' => 'İngiliscə hazırlanmış bir çox alət yalnız latın hərflərini tanıyır və farsca, yaxud ərəbcə mətndə sözlərin sayını sıfır göstərir. Bu sayğac Unicode dəstəyi ilə sözləri, simvolları, sətirləri və abzasları ayrıca hesablayır.',
            'steps' => [
                0 => 'Mətni xanaya yapışdırın və ya yazın.',
                1 => 'Göstəricilər canlı yenilənir; düyməyə basmaq lazım deyil.',
                2 => 'Sosial şəbəkələrin hədlərinə uyğunluq üçün boşluqlu və boşluqsuz simvol sayını müqayisə edin.',
                3 => 'Məqalənin uzunluğunu ölçmək üçün təxmini oxuma vaxtına baxın.',
            ],
            'faq' => [
                0 => [
                    'q' => 'Başlıq və meta təsvir üçün neçə simvol hədəfləyim?',
                    'a' => 'Qaralama üçün başlıqda təxminən 50–60, təsvirdə isə 120–158 simvol hədəfləyin. Bunlar Google məhdudiyyətləri deyil; görünən mətn nəticəyə və cihazın ekran eninə görə dəyişir.',
                ],
                1 => [
                    'q' => 'Oxuma vaxtı necə hesablanır?',
                    'a' => 'Veb məzmunu üçün geniş işlənən meyar əsas götürülür: dəqiqədə təxminən 200–250 söz.',
                ],
                2 => [
                    'q' => 'Mətnim saxlanılırmı?',
                    'a' => 'Xeyr. Sayım bütövlükdə brauzerdə aparılır və mətn cihazdan kənara çıxmır.',
                ],
            ],
        ],
        'fr' => [
            'intro' => 'De nombreux outils conçus pour l’anglais ne reconnaissent que les lettres latines et affichent zéro mot pour du persan ou de l’arabe. Ce compteur gère Unicode et compte séparément les mots, les caractères, les lignes et les paragraphes.',
            'steps' => [
                0 => 'Collez ou saisissez votre texte dans le champ.',
                1 => 'Les statistiques se mettent à jour en direct, sans bouton à cliquer.',
                2 => 'Comparez le nombre de caractères avec et sans espaces pour respecter les limites des réseaux sociaux.',
                3 => 'Consultez le temps de lecture estimé pour évaluer la longueur d’un article.',
            ],
            'faq' => [
                0 => [
                    'q' => 'Combien de caractères viser pour un titre et une méta-description ?',
                    'a' => 'Comme repère de rédaction, visez environ 50 à 60 caractères pour le titre et 120 à 158 pour la description. Ce ne sont pas des limites de Google : la longueur affichée varie selon le résultat et la largeur de l’écran.',
                ],
                1 => [
                    'q' => 'Comment le temps de lecture est-il calculé ?',
                    'a' => 'Le calcul repose sur environ 200 à 250 mots par minute, un repère courant pour les contenus web.',
                ],
                2 => [
                    'q' => 'Mon texte est-il conservé ?',
                    'a' => 'Non. Le comptage est entièrement local au navigateur et le texte ne quitte pas votre appareil.',
                ],
            ],
        ],
        'ar' => [
            'intro' => 'تعجز أدوات إنجليزية كثيرة عن عدّ الكلمات غير اللاتينية، فتُظهر صفرًا للنص الفارسي أو العربي. يدعم هذا العدّاد Unicode ويحصي الكلمات والمحارف والأسطر والفقرات كلًّا على حدة.',
            'steps' => [
                0 => 'ألصق نصّك في الحقل أو اكتبه.',
                1 => 'تتحدّث الإحصاءات لحظيًا، بلا حاجة إلى ضغط زر.',
                2 => 'قارن عدد المحارف مع المسافات ومن دونها لمراعاة حدود شبكات التواصل.',
                3 => 'اطّلع على وقت القراءة التقديري لتقدير طول المقال.',
            ],
            'faq' => [
                0 => [
                    'q' => 'كم محرفًا أستهدف للعنوان والوصف التعريفي؟',
                    'a' => 'كمرجع تقريبي أثناء الكتابة، جرّب نحو 50 إلى 60 محرفًا للعنوان و120 إلى 158 للوصف. ليست هذه حدودًا تفرضها Google؛ يتغيّر النص الظاهر حسب النتيجة وعرض الجهاز.',
                ],
                1 => [
                    'q' => 'كيف يُحسب وقت القراءة؟',
                    'a' => 'يُحسب على أساس سرعة متوسطة تقارب 200 إلى 250 كلمة في الدقيقة، وهي قيمة مرجعية شائعة لمحتوى الويب.',
                ],
                2 => [
                    'q' => 'هل يُحفَظ نصّي؟',
                    'a' => 'لا. يجري العدّ بالكامل في المتصفح ولا يغادر النص جهازك.',
                ],
            ],
        ],
        "fa" => [
            "intro" => "شمارش کلمات فارسی با ابزارهای انگلیسی معمولاً اشتباه است، چون بسیاری از آن‌ها فقط حروف لاتین را کلمه می‌شناسند و برای متن فارسی صفر برمی‌گردانند. این شمارنده با پشتیبانی کامل یونیکد نوشته شده و کلمه، نویسه، خط و پاراگراف را جدا گزارش می‌کند.",
            "steps" => [
                "متن خود را در کادر بچسبانید یا مستقیم تایپ کنید.",
                "آمار در همان لحظه به‌روز می‌شود؛ نیازی به زدن دکمه نیست.",
                "شمارش نویسه با و بدون فاصله را برای محدودیت‌های شبکه‌های اجتماعی مقایسه کنید.",
                "زمان تقریبی مطالعه را برای سنجش طول مقاله ببینید.",
            ],
            "faq" => [
                ["q" => "برای عنوان و توضیحات متا چند نویسه مناسب است؟", "a" => 'برای پیش‌نویس، حدود ۵۰ تا ۶۰ نویسه برای عنوان و ۱۲۰ تا ۱۵۸ نویسه برای توضیح را در نظر بگیرید. این‌ها محدودیت گوگل نیستند؛ متن قابل مشاهده بسته به نتیجه و عرض دستگاه فرق می‌کند.'],
                ["q" => "زمان مطالعه بر چه اساسی محاسبه می‌شود؟", "a" => "بر پایه‌ی سرعت متوسط مطالعه‌ی حدود ۲۰۰ تا ۲۵۰ کلمه در دقیقه که معیار رایج در محتوای وب است."],
                ["q" => "متن من ذخیره می‌شود؟", "a" => "خیر. شمارش کاملاً داخل مرورگر انجام می‌شود و متن هیچ‌وقت از دستگاه شما خارج نمی‌شود."],
            ],
        ],
        "en" => [
            "intro" => "Counting words in non-Latin scripts trips up most English tools, which recognise only Latin letters and return zero for Persian or Arabic text. This counter is Unicode-aware and reports words, characters, lines and paragraphs separately.",
            "steps" => [
                "Paste or type your text into the box.",
                "Statistics update live — there is no button to press.",
                "Compare character counts with and without spaces for social media limits.",
                "Check the estimated reading time to gauge article length.",
            ],
            "faq" => [
                ["q" => "What character counts should I target for title and meta description?", "a" => 'As drafting targets, try roughly 50 to 60 characters for a title and 120 to 158 for a description. These are not Google limits; visible text varies with the result and device width.'],
                ["q" => "How is reading time calculated?", "a" => "From an average reading speed of roughly 200 to 250 words per minute, the common benchmark for web content."],
                ["q" => "Is my text stored?", "a" => "No. Counting happens entirely in the browser and the text never leaves your device."],
            ],
        ],
        "tr" => [
            "intro" => "Latin dışı yazılarda kelime saymak çoğu İngilizce aracı yanıltır; bunlar yalnızca Latin harflerini tanır ve Farsça veya Arapça metin için sıfır döndürür. Bu sayaç tam Unicode desteklidir ve kelime, karakter, satır ile paragrafı ayrı ayrı raporlar.",
            "steps" => [
                "Metninizi kutuya yapıştırın veya doğrudan yazın.",
                "İstatistikler anlık güncellenir — düğmeye basmaya gerek yok.",
                "Sosyal medya sınırları için boşluklu ve boşluksuz karakter sayılarını karşılaştırın.",
                "Makale uzunluğunu ölçmek için tahmini okuma süresine bakın.",
            ],
            "faq" => [
                ["q" => "Başlık ve meta açıklama için kaç karakter hedeflemeliyim?", "a" => 'Taslak hedefi olarak başlıkta yaklaşık 50 ila 60, açıklamada 120 ila 158 karakteri deneyin. Bunlar Google sınırı değildir; görünür metin sonuca ve aygıt genişliğine göre değişir.'],
                ["q" => "Okuma süresi nasıl hesaplanıyor?", "a" => "Web içeriğinde yaygın ölçüt olan dakikada yaklaşık 200-250 kelimelik ortalama okuma hızına göre."],
                ["q" => "Metnim saklanıyor mu?", "a" => "Hayır. Sayım tamamen tarayıcıda yapılır ve metin cihazınızdan hiç çıkmaz."],
            ],
        ],
    ],

    "slug-generator" => [
        'ru' => [
            'intro' => 'Слаг — читаемая часть адреса страницы после домена. Дефисы между словами помогают посетителю разобрать URL и яснее показывают Google тему страницы.',
            'steps' => [
                0 => 'Введите заголовок статьи.',
                1 => 'Слаг создаётся автоматически: буквы приводятся к нижнему регистру, пробелы заменяются дефисами, специальные символы удаляются.',
                2 => 'Транслитерация по умолчанию заменяет нелатинские буквы латинскими. Отключите её, чтобы сохранить в URL исходную письменность.',
                3 => 'Выберите подчёркивание как разделитель, если этого требует платформа.',
                4 => 'Вставьте готовый слаг в CMS.',
            ],
            'faq' => [
                0 => [
                    'q' => 'Что происходит с заголовком не на латинице?',
                    'a' => 'При включённой транслитерации буквы переводятся в латиницу, чтобы слаг везде был читаемым. Без неё сохраняется исходное письмо: Google поддерживает нелатинские URL, хотя латинским адресом проще поделиться.',
                ],
                1 => [
                    'q' => 'Дефис или подчёркивание?',
                    'a' => 'По возможности используйте дефисы. Google рекомендует их вместо подчёркиваний, чтобы границы слов в URL были заметны.',
                ],
                2 => [
                    'q' => 'Какой длины должен быть слаг?',
                    'a' => 'Делайте его коротким и понятным: обычно хватает трёх–пяти значимых слов. Опустите артикли и слова, которые не добавляют смысла.',
                ],
            ],
        ],
        'az' => [
            'intro' => 'Slug səhifə ünvanının domendən sonra gələn oxunaqlı hissəsidir. Açar sözləri defislə ayırmaq URL-i istifadəçi üçün anlaşıqlı edir və Google-a səhifənin mövzusunu daha aydın göstərir.',
            'steps' => [
                0 => 'Məqalənizin başlığını daxil edin.',
                1 => 'Slug avtomatik yaranır: hərflər kiçildilir, boşluqlar defislə əvəzlənir, xüsusi simvollar silinir.',
                2 => 'Transliterasiya standart olaraq qeyri-latın hərflərini latın ekvivalentlərinə çevirir. URL-də orijinal yazını saxlamaq istəyirsinizsə, onu söndürün.',
                3 => 'Platformanız tələb edirsə, ayırıcı kimi alt xətti seçin.',
                4 => 'Hazır slug-u CMS-ə yapışdırın.',
            ],
            'faq' => [
                0 => [
                    'q' => 'Latın əlifbasından kənar başlıqlara nə olur?',
                    'a' => 'Transliterasiya açıqdırsa, slug hər yerdə oxunaqlı qalsın deyə hərflər latına çevrilir. Onu söndürəndə orijinal yazı qalır. Google qeyri-latın URL-ləri dəstəkləyir, amma latın variantını paylaşmaq daha rahatdır.',
                ],
                1 => [
                    'q' => 'Defis, yoxsa alt xətt?',
                    'a' => 'Mümkün olduqda defis istifadə edin. Google URL-də söz sərhədini aydın göstərmək üçün alt xətt əvəzinə defis tövsiyə edir.',
                ],
                2 => [
                    'q' => 'Slug nə qədər uzun olmalıdır?',
                    'a' => 'Qısa və təsviri saxlayın: adətən üç-beş mənalı söz kifayətdir. Artiklləri və məna daşımayan sözləri çıxarın.',
                ],
            ],
        ],
        'fr' => [
            'intro' => 'Le slug est la partie lisible de l’adresse qui suit le domaine. Des mots séparés par des tirets rendent l’URL plus lisible et donnent à Google un signal plus clair sur le sujet de la page.',
            'steps' => [
                0 => 'Saisissez le titre de votre article.',
                1 => 'Le slug est généré automatiquement : minuscules, espaces remplacées par des tirets et caractères spéciaux supprimés.',
                2 => 'Par défaut, la translittération convertit les lettres non latines. Désactivez-la si vous souhaitez conserver l’écriture d’origine dans l’URL.',
                3 => 'Choisissez le trait de soulignement comme séparateur si votre plateforme l’exige.',
                4 => 'Collez le slug obtenu dans votre CMS.',
            ],
            'faq' => [
                0 => [
                    'q' => 'Que se passe-t-il avec les titres non latins ?',
                    'a' => 'Avec la translittération, les lettres sont converties en alphabet latin pour garder un slug lisible. Désactivez-la pour conserver l’écriture d’origine. Google prend en charge les URL non latines, même si une version latine est plus facile à partager.',
                ],
                1 => [
                    'q' => 'Tiret ou trait de soulignement ?',
                    'a' => 'Utilisez des tirets lorsque c’est possible. Google les recommande plutôt que les traits de soulignement, pour mieux délimiter les mots dans les URL.',
                ],
                2 => [
                    'q' => 'Quelle longueur donner à un slug ?',
                    'a' => 'Il doit être court et descriptif : trois à cinq mots significatifs suffisent en général. Éliminez les articles et les mots de remplissage.',
                ],
            ],
        ],
        'ar' => [
            'intro' => 'المقطع النصّي هو الجزء المقروء من عنوان الصفحة بعد النطاق. يسهّل فصل الكلمات بشرطات قراءة عنوان URL، ويوضّح لـ Google موضوع الصفحة.',
            'steps' => [
                0 => 'أدخل عنوان مقالك.',
                1 => 'يُنشأ المقطع تلقائيًا: تتحوّل الأحرف إلى صغيرة والمسافات إلى شرطات، وتُزال المحارف الخاصة.',
                2 => 'تنقل الكتابة الصوتية، المفعّلة افتراضيًا، الأحرف غير اللاتينية إلى نظائر لاتينية. أوقفها إذا أردت الاحتفاظ بالكتابة الأصلية في URL.',
                3 => 'اختر الشرطة السفلية فاصلًا إذا كانت منصّتك تشترط ذلك.',
                4 => 'ألصق المقطع الجاهز في نظام إدارة المحتوى CMS.',
            ],
            'faq' => [
                0 => [
                    'q' => 'ماذا يحدث للعناوين غير اللاتينية؟',
                    'a' => 'مع تشغيل النقل إلى اللاتينية تُحوَّل الأحرف ليبقى المقطع مقروءًا في كل مكان. وعند إيقافه تُحفظ الكتابة الأصلية. تدعم Google عناوين URL غير اللاتينية، وإن كانت النسخة اللاتينية أسهل للمشاركة.',
                ],
                1 => [
                    'q' => 'شرطة أم شرطة سفلية؟',
                    'a' => 'استخدم الشرطات متى أمكن. توصي Google بها بدل الشرطات السفلية لتوضيح الحدود بين الكلمات في عناوين URL.',
                ],
                2 => [
                    'q' => 'ما الطول المناسب للمقطع النصّي؟',
                    'a' => 'اجعله قصيرًا وواضح الدلالة؛ تكفي عادةً ثلاث إلى خمس كلمات ذات معنى. احذف أدوات التعريف والكلمات الزائدة.',
                ],
            ],
        ],
        "fa" => [
            "intro" => "نامک یا slug همان بخش خوانای آدرس صفحه است که بعد از نام دامنه می‌آید. آدرسی که کلمات کلیدی را با خط تیره جدا کرده باشد هم برای کاربر قابل‌فهم‌تر است هم گوگل بهتر موضوع صفحه را از آن می‌فهمد.",
            "steps" => [
                "عنوان مطلب خود را وارد کنید.",
                "نامک به صورت خودکار ساخته می‌شود: حروف کوچک، فاصله‌ها به خط تیره، نویسه‌های ویژه حذف.",
                "گزینه‌ی حرف‌نویسی به طور پیش‌فرض روشن است و حروف فارسی را به معادل لاتین برمی‌گرداند؛ اگر آدرس فارسی می‌خواهید آن را خاموش کنید.",
                "جداکننده را در صورت نیاز به زیرخط تغییر دهید.",
                "نامک آماده را در سیستم مدیریت محتوای خود قرار دهید.",
            ],
            "faq" => [
                ["q" => "با عنوان فارسی چه می‌کند؟", "a" => "با حرف‌نویسی روشن، حروف فارسی به معادل لاتین تبدیل می‌شوند تا نامک در همه‌جا خوانا بماند. اگر آن را خاموش کنید حروف فارسی دست‌نخورده می‌مانند — آدرس فارسی در گوگل کاملاً پشتیبانی می‌شود، هرچند نسخه‌ی لاتین برای اشتراک‌گذاری راحت‌تر است."],
                ["q" => "خط تیره بهتر است یا زیرخط؟", "a" => 'تا جای ممکن از خط تیره استفاده کنید. گوگل برای مشخص شدن مرز کلمات در URL خط تیره را به زیرخط ترجیح می‌دهد.'],
                ["q" => "نامک چقدر باید بلند باشد؟", "a" => "کوتاه و توصیفی؛ معمولاً سه تا پنج کلمه‌ی کلیدی کافی است. حروف اضافه و کلمات پرکننده را حذف کنید."],
            ],
        ],
        "en" => [
            "intro" => "A slug is the readable part of a page address that follows the domain. A URL that separates keywords with hyphens is easier for a person to read and gives Google a clearer signal about what the page covers.",
            "steps" => [
                "Enter your article title.",
                "The slug is generated automatically: lowercase, spaces to hyphens, special characters stripped.",
                "Transliteration is on by default and maps non-Latin letters to their Latin equivalents; switch it off if you want a native-script URL.",
                "Switch the separator to an underscore if your platform requires it.",
                "Paste the finished slug into your CMS.",
            ],
            "faq" => [
                ["q" => "What happens with non-Latin titles?", "a" => "With transliteration on, the letters are mapped to Latin so the slug stays readable everywhere. Switch it off and the original script is preserved — non-Latin URLs are fully supported by Google, though a Latin version is easier to share."],
                ["q" => "Hyphen or underscore?", "a" => 'Use hyphens where possible. Google recommends them over underscores to make word boundaries clear in URLs.'],
                ["q" => "How long should a slug be?", "a" => "Short and descriptive; three to five meaningful words is usually enough. Drop articles and filler words."],
            ],
        ],
        "tr" => [
            "intro" => "Slug, alan adından sonra gelen adresin okunabilir bölümüdür. Anahtar kelimeleri tire ile ayıran bir adres hem insan için daha anlaşılırdır hem de Google'a sayfanın konusu hakkında daha net sinyal verir.",
            "steps" => [
                "Makale başlığınızı girin.",
                "Slug otomatik oluşur: küçük harf, boşluklar tireye, özel karakterler temizlenir.",
                "Harf çevirisi varsayılan olarak açıktır ve Latin dışı harfleri Latin karşılıklarına dönüştürür; kendi yazısında adres isterseniz kapatın.",
                "Platformunuz gerektiriyorsa ayırıcıyı alt çizgiye değiştirin.",
                "Hazır slug değerini içerik yönetim sisteminize yapıştırın.",
            ],
            "faq" => [
                ["q" => "Latin dışı başlıklarda ne olur?", "a" => "Harf çevirisi açıkken harfler Latin karşılığına eşlenir ve slug her yerde okunur kalır. Kapatırsanız özgün yazı korunur — Latin dışı adresler Google tarafından tam desteklenir, yine de Latin sürüm paylaşmak için kolaydır."],
                ["q" => "Tire mi alt çizgi mi?", "a" => 'Mümkünse kısa çizgi kullanın. Google, URL\'lerde sözcük sınırlarını belirginleştirmek için alt çizgi yerine kısa çizgiyi önerir.'],
                ["q" => "Slug ne kadar uzun olmalı?", "a" => "Kısa ve açıklayıcı; üç ila beş anlamlı kelime genelde yeterlidir. Edat ve dolgu kelimelerini atın."],
            ],
        ],
    ],

    "lorem-ipsum" => [
        'ru' => [
            'intro' => 'Если вы проектируете макет, а готового текста ещё нет, текст-заполнитель помогает оценить отступы и ритм. Для сайта с письмом справа налево важно использовать заполнитель на этом языке: длина слов и направление письма заметно меняют макет.',
            'steps' => [
                0 => 'Выберите единицу вывода: абзацы, предложения или слова. Укажите нужное количество.',
                1 => 'Выберите язык текста-заполнителя.',
                2 => 'Скопируйте сгенерированный текст в макет.',
            ],
            'faq' => [
                0 => [
                    'q' => 'Почему для персидского сайта не стоит брать латинский lorem ipsum?',
                    'a' => 'Длина слов, высота строк и направление письма не совпадают. Макет с латинским наполнителем может выглядеть отлично, но рассыпаться при вставке настоящего персидского текста.',
                ],
                1 => [
                    'q' => 'Вредит ли текст-заполнитель SEO?',
                    'a' => 'Да, если оставить его на опубликованной странице: Google увидит в нём мало полезного содержания. Используйте заполнитель на этапе дизайна и замените до запуска.',
                ],
                2 => [
                    'q' => 'Можно ли выбрать длину?',
                    'a' => 'Да. Задайте количество абзацев, и при каждой генерации получится новая комбинация.',
                ],
            ],
        ],
        'az' => [
            'intro' => 'Maket hazırlananda əsl mətn hələ hazır deyilsə, doldurucu mətn boşluqların və vizual ritmin necə olacağını göstərir. Sağdan sola yazılan sayt üçün həmin yazıdakı doldurucu mətn vacibdir: söz uzunluğu və mətnin istiqaməti nəticəni xeyli dəyişir.',
            'steps' => [
                0 => 'Çıxış vahidini — abzas, cümlə və ya söz — və lazım olan miqdarı seçin.',
                1 => 'Doldurucu mətnin dilini seçin.',
                2 => 'Yaradılmış mətni dizayna kopyalayın.',
            ],
            'faq' => [
                0 => [
                    'q' => 'Farsca sayt üçün niyə latın lorem ipsum-u istifadə etməyim?',
                    'a' => 'Söz uzunluğu, sətir hündürlüyü və yazı istiqaməti fərqlənir. Latın doldurucusu ilə qüsursuz görünən maket həqiqi farsca mətnlə pozula bilər.',
                ],
                1 => [
                    'q' => 'Doldurucu mətn SEO-ya zərər vururmu?',
                    'a' => 'Yayımlanan səhifədə qalsa, bəli: Google onu məzmunsuz və ya zəif məzmun kimi görə bilər. Doldurucu mətn yalnız dizayn mərhələsi üçündür; yayımdan əvvəl dəyişdirin.',
                ],
                2 => [
                    'q' => 'Uzunluğu tənzimləyə bilərəmmi?',
                    'a' => 'Bəli. Abzas sayını təyin edirsiniz; hər generasiyada yeni bir kombinasiya alınır.',
                ],
            ],
        ],
        'fr' => [
            'intro' => 'Quand le vrai texte n’est pas prêt, un texte de remplissage permet d’évaluer le rythme et les espacements de la maquette. Pour un site de droite à gauche, utilisez la même écriture : la longueur des mots et le sens de lecture modifient nettement le rendu.',
            'steps' => [
                0 => 'Choisissez l’unité de sortie — paragraphes, phrases ou mots — et indiquez la quantité voulue.',
                1 => 'Sélectionnez la langue du texte de remplissage.',
                2 => 'Copiez le texte généré dans votre maquette.',
            ],
            'faq' => [
                0 => [
                    'q' => 'Pourquoi ne pas utiliser du lorem ipsum latin sur un site persan ?',
                    'a' => 'La longueur des mots, la hauteur des lignes et le sens de lecture diffèrent. Une maquette qui paraît parfaite avec du latin peut se dégrader dès qu’on y insère du vrai texte persan.',
                ],
                1 => [
                    'q' => 'Le texte de remplissage nuit-il au référencement ?',
                    'a' => 'Oui, s’il reste sur une page publiée : Google y voit peu de contenu utile. Réservez le texte de remplissage à la conception et remplacez-le avant la mise en ligne.',
                ],
                2 => [
                    'q' => 'Puis-je régler la longueur ?',
                    'a' => 'Oui. Indiquez le nombre de paragraphes ; chaque génération donne une combinaison différente.',
                ],
            ],
        ],
        'ar' => [
            'intro' => 'إذا لم يكن النص الحقيقي جاهزًا أثناء التصميم، يساعدك النص المؤقت على تقييم المسافات وإيقاع التنسيق بواقعية. وفي الموقع الذي يُقرأ من اليمين إلى اليسار، اختر نصًا بالكتابة نفسها لأن طول الكلمات واتجاهها يؤثّران في النتيجة.',
            'steps' => [
                0 => 'اختر وحدة الناتج: فقرات أو جمل أو كلمات، وحدّد العدد المطلوب.',
                1 => 'اختر لغة النص المؤقت.',
                2 => 'انسخ النص الناتج إلى تصميمك.',
            ],
            'faq' => [
                0 => [
                    'q' => 'لماذا لا أستخدم Lorem Ipsum لاتينيًا لموقع فارسي؟',
                    'a' => 'يختلف طول الكلمات وارتفاع الأسطر واتجاه الكتابة. وقد يبدو التصميم مثاليًا مع النص اللاتيني ثم يختل عند إدراج نص فارسي حقيقي.',
                ],
                1 => [
                    'q' => 'هل يؤثّر النص المؤقت سلبًا في تحسين البحث؟',
                    'a' => 'نعم، إذا بقي في صفحة منشورة فقد تعدّه Google محتوى ضعيف القيمة. استخدمه أثناء التصميم واستبدله قبل الإطلاق.',
                ],
                2 => [
                    'q' => 'هل يمكنني تحديد الطول؟',
                    'a' => 'نعم، حدّد عدد الفقرات، وستحصل على تركيبة مختلفة في كل مرة.',
                ],
            ],
        ],
        "fa" => [
            "intro" => "وقتی قالب سایتی را طراحی می‌کنید و محتوای نهایی هنوز آماده نیست، متن ساختگی جای آن را می‌گیرد تا چیدمان و فاصله‌ها را واقع‌بینانه ببینید. برای طراحی سایت فارسی، متن ساختگی فارسی خیلی بهتر از لاتین است چون طول کلمات و جهت راست‌به‌چپ نتیجه‌ی متفاوتی می‌سازد.",
            "steps" => [
                "واحد خروجی را پاراگراف، جمله یا کلمه انتخاب کنید و تعدادش را تعیین کنید.",
                "زبان متن ساختگی را فارسی یا لاتین بگذارید.",
                "متن تولیدشده را کپی و در طرح خود جای‌گذاری کنید.",
            ],
            "faq" => [
                ["q" => "چرا برای سایت فارسی از لورم ایپسوم لاتین استفاده نکنم؟", "a" => "چون طول کلمه، ارتفاع خط و جهت نوشتار فرق دارد. قالبی که با متن لاتین عالی به نظر می‌رسد ممکن است با متن فارسی واقعی به هم بریزد."],
                ["q" => "متن ساختگی روی سئو اثر بد دارد؟", "a" => "اگر روی سایت منتشرشده بماند بله، گوگل آن را محتوای بی‌ارزش می‌بیند. متن ساختگی فقط برای مرحله‌ی طراحی است و باید قبل از انتشار جایگزین شود."],
                ["q" => "می‌توانم طول متن را کنترل کنم؟", "a" => "بله، تعداد پاراگراف را تعیین می‌کنید و هر بار تولید، ترکیب متفاوتی می‌سازد."],
            ],
        ],
        "en" => [
            "intro" => "When you are designing a layout and the real copy is not ready, placeholder text lets you judge spacing and rhythm realistically. For a right-to-left site, placeholder text in that script matters — word lengths and text direction change the result significantly.",
            "steps" => [
                "Choose the output unit — paragraphs, sentences or words — and how many you need.",
                "Pick the placeholder language.",
                "Copy the generated text into your design.",
            ],
            "faq" => [
                ["q" => "Why not use Latin lorem ipsum for a Persian site?", "a" => "Word length, line height and text direction all differ. A layout that looks perfect with Latin filler can fall apart with real Persian copy."],
                ["q" => "Does placeholder text hurt SEO?", "a" => "It does if it stays on a published page — Google reads it as thin content. Placeholder text belongs to the design phase and must be replaced before launch."],
                ["q" => "Can I control the length?", "a" => "Yes, you set the paragraph count and each generation produces a different combination."],
            ],
        ],
        "tr" => [
            "intro" => "Bir düzen tasarlarken gerçek metin henüz hazır değilse, yer tutucu metin boşlukları ve ritmi gerçekçi değerlendirmenizi sağlar. Sağdan sola yazılan bir site için o yazıda yer tutucu kullanmak önemlidir — kelime uzunlukları ve yazı yönü sonucu belirgin şekilde değiştirir.",
            "steps" => [
                "Çıktı birimini paragraf, cümle veya kelime olarak seçin ve sayısını belirleyin.",
                "Yer tutucu dilini belirleyin.",
                "Üretilen metni tasarımınıza kopyalayın.",
            ],
            "faq" => [
                ["q" => "Farsça bir site için neden Latin lorem ipsum kullanmayayım?", "a" => "Kelime uzunluğu, satır yüksekliği ve yazı yönü farklıdır. Latin dolgu ile kusursuz görünen bir düzen gerçek Farsça metinle bozulabilir."],
                ["q" => "Yer tutucu metin SEO'ya zarar verir mi?", "a" => "Yayınlanmış sayfada kalırsa evet — Google bunu zayıf içerik sayar. Yer tutucu metin tasarım aşamasına aittir ve yayından önce değiştirilmelidir."],
                ["q" => "Uzunluğu kontrol edebilir miyim?", "a" => "Evet, paragraf sayısını siz belirlersiniz ve her üretim farklı bir birleşim verir."],
            ],
        ],
    ],

    // ═══════════════════════ وب و سئو ═══════════════════════

    "meta-tag-generator" => [
        'ru' => [
            'intro' => 'Метатеги помогают определить, как страница выглядит в поиске Google и при пересылке в LinkedIn, Telegram или X. Без тегов Open Graph соцсеть выбирает изображение сама, и результат часто неудачен.',
            'steps' => [
                0 => 'Впишите заголовок и описание страницы. Счётчик символов подскажет, укладываетесь ли вы в рекомендуемый диапазон.',
                1 => 'Укажите канонический URL страницы и URL изображения для публикации.',
                2 => 'Инструмент создаст стандартные метатеги, Open Graph и Twitter Card.',
                3 => 'Вставьте сгенерированный код в раздел head страницы.',
            ],
            'faq' => [
                0 => [
                    'q' => 'Какого размера должно быть изображение Open Graph?',
                    'a' => '1200 на 630 пикселей, соотношение 1.91:1. Некоторые сети могут вовсе не показать изображение шириной меньше 600 пикселей.',
                ],
                1 => [
                    'q' => 'Почему Google не показывает моё метаописание?',
                    'a' => 'Google рассматривает описание как подсказку. Если другой фрагмент точнее отвечает запросу, он покажет его вместо описания. Хорошее описание повышает шанс, но ничего не гарантирует.',
                ],
                2 => [
                    'q' => 'Нужен ли ещё метатег keywords?',
                    'a' => 'Нет. Google уже много лет не учитывает этот тег. Лучше поработать над заголовком, описанием и самим содержанием страницы.',
                ],
            ],
        ],
        'az' => [
            'intro' => 'Meta teqlər səhifənizin Google nəticələrində və LinkedIn, Telegram və ya X-də paylaşılarkən necə göründüyünü müəyyənləşdirməyə kömək edir. Open Graph teqləri olmayanda sosial şəbəkə şəkli özü seçir və nəticə çox vaxt yaxşı olmur.',
            'steps' => [
                0 => 'Səhifənin başlığını və təsvirini yazın. Simvol sayğacı tövsiyə olunan aralıqda olub-olmadığınızı göstərir.',
                1 => 'Səhifənin kanonik URL-ini və paylaşım şəklinin URL-ini əlavə edin.',
                2 => 'Yaradılan kod standart meta teqləri, Open Graph və Twitter Card-ı əhatə edir.',
                3 => 'Bütün kodu səhifənizin head bölməsinə yapışdırın.',
            ],
            'faq' => [
                0 => [
                    'q' => 'Open Graph şəklinin ölçüsü nə olmalıdır?',
                    'a' => '1200 × 630 piksel, nisbət 1.91:1. Eni 600 pikseldən az olan şəkil bəzi şəbəkələrdə ümumiyyətlə görünməyə bilər.',
                ],
                1 => [
                    'q' => 'Google meta təsvirimi niyə göstərmir?',
                    'a' => 'Google təsviri ipucu kimi qəbul edir. Başqa bir hissə sorğuya daha çox uyğundursa, onun əvəzinə həmin hissəni göstərir. Yaxşı təsvir şansı artırır, amma zəmanət vermir.',
                ],
                2 => [
                    'q' => 'keywords teqi hələ lazımdırmı?',
                    'a' => 'Xeyr. Google uzun illərdir onu nəzərə almır. Vaxtınızı başlığa, təsvirə və səhifənin əsl məzmununa sərf etmək daha faydalıdır.',
                ],
            ],
        ],
        'fr' => [
            'intro' => 'Les balises méta aident à déterminer l’apparence de votre page dans Google et lorsqu’elle est partagée sur LinkedIn, Telegram ou X. Sans Open Graph, les réseaux choisissent eux-mêmes l’image, souvent sans résultat satisfaisant.',
            'steps' => [
                0 => 'Saisissez le titre et la description de la page. Le compteur indique si leur longueur se situe dans la plage recommandée.',
                1 => 'Ajoutez l’URL canonique de la page et l’URL de l’image de partage.',
                2 => 'Le code généré contient les balises méta standard, Open Graph et Twitter Card.',
                3 => 'Collez le tout dans la section head de votre page.',
            ],
            'faq' => [
                0 => [
                    'q' => 'Quelle taille choisir pour l’image Open Graph ?',
                    'a' => '1200 sur 630 pixels, soit un rapport de 1.91:1. Sur certains réseaux, une image de moins de 600 pixels de large peut ne pas s’afficher.',
                ],
                1 => [
                    'q' => 'Pourquoi ma méta-description n’apparaît-elle pas dans Google ?',
                    'a' => 'Google considère la description comme une indication. S’il juge un autre passage plus pertinent pour la requête, il l’affiche à la place. Une bonne description augmente vos chances sans rien garantir.',
                ],
                2 => [
                    'q' => 'La balise keywords est-elle encore nécessaire ?',
                    'a' => 'Non. Google l’ignore depuis des années. Travaillez plutôt le titre, la description et le contenu de la page.',
                ],
            ],
        ],
        'ar' => [
            'intro' => 'تساعد الوسوم الوصفية في تحديد مظهر صفحتك في نتائج Google وعند مشاركتها على LinkedIn أو Telegram أو X. من دون وسوم Open Graph تختار الشبكات الصورة بنفسها، وغالبًا لا تكون النتيجة مناسبة.',
            'steps' => [
                0 => 'أدخل عنوان الصفحة ووصفها؛ يبيّن العدّاد ما إذا كان عدد المحارف ضمن النطاق الموصى به.',
                1 => 'أضف عنوان URL الأساسي للصفحة وعنوان URL لصورة المشاركة.',
                2 => 'يتضمّن الكود الناتج الوسوم الوصفية القياسية وOpen Graph وTwitter Card.',
                3 => 'ألصق الكود كاملًا في قسم head من صفحتك.',
            ],
            'faq' => [
                0 => [
                    'q' => 'ما الأبعاد المناسبة لصورة Open Graph؟',
                    'a' => '1200 في 630 بكسل بنسبة 1.91:1. قد لا تظهر الصور التي يقلّ عرضها عن 600 بكسل على بعض الشبكات.',
                ],
                1 => [
                    'q' => 'لماذا لا يظهر وصفي التعريفي في Google؟',
                    'a' => 'تتعامل Google مع الوصف كإشارة. إذا رأت أن مقطعًا آخر أنسب للاستعلام، فستعرضه بدل الوصف. يُحسّن الوصف الجيد فرص ظهوره لكنه لا يضمن ذلك.',
                ],
                2 => [
                    'q' => 'هل ما زال وسم keywords ضروريًا؟',
                    'a' => 'لا. تتجاهل Google هذا الوسم منذ سنوات. الأفضل أن تركّز جهدك على العنوان والوصف ومحتوى الصفحة نفسه.',
                ],
            ],
        ],
        "fa" => [
            "intro" => "متاتگ‌ها تعیین می‌کنند صفحه‌ی شما در نتایج گوگل و هنگام اشتراک‌گذاری در تلگرام، لینکدین یا توییتر چطور دیده شود. بدون تگ‌های Open Graph، شبکه‌های اجتماعی خودشان حدس می‌زنند چه تصویری نشان دهند و نتیجه معمولاً بد است.",
            "steps" => [
                "عنوان و توضیحات صفحه را وارد کنید؛ شمارنده‌ی نویسه به شما می‌گوید در بازه‌ی مناسب هستید یا نه.",
                "آدرس کامل صفحه و آدرس تصویر اشتراک‌گذاری را اضافه کنید.",
                "کد تولیدشده شامل متای استاندارد، Open Graph و Twitter Card است.",
                "همه را در بخش head صفحه‌ی خود قرار دهید.",
            ],
            "faq" => [
                ["q" => "اندازه‌ی مناسب تصویر Open Graph چقدر است؟", "a" => "۱۲۰۰ در ۶۳۰ پیکسل، نسبت ۱٫۹۱ به ۱. تصویر کوچک‌تر از ۶۰۰ پیکسل عرض در بعضی شبکه‌ها اصلاً نمایش داده نمی‌شود."],
                ["q" => "چرا توضیحات متای من در گوگل نشان داده نمی‌شود؟", "a" => "گوگل توضیحات را الزام‌آور نمی‌داند و اگر تشخیص دهد بخش دیگری از متن صفحه به جستجوی کاربر مرتبط‌تر است، همان را نشان می‌دهد. توضیحات خوب شانس نمایش را بالا می‌برد ولی تضمین نیست."],
                ["q" => "تگ keywords هنوز لازم است؟", "a" => "خیر. گوگل سال‌هاست آن را نادیده می‌گیرد. تمرکز روی عنوان، توضیحات و محتوای واقعی صفحه بازده دارد."],
            ],
        ],
        "en" => [
            "intro" => "Meta tags decide how your page appears in Google results and when someone shares it on LinkedIn, Telegram or X. Without Open Graph tags, social networks guess which image to show and the result is usually poor.",
            "steps" => [
                "Enter your page title and description; the character counter tells you whether you are inside the recommended range.",
                "Add the canonical page URL and a share image URL.",
                "The generated code covers standard meta, Open Graph and Twitter Card.",
                "Paste it all into the head section of your page.",
            ],
            "faq" => [
                ["q" => "What size should the Open Graph image be?", "a" => "1200 by 630 pixels, a 1.91:1 ratio. Images narrower than 600 pixels may not render at all on some networks."],
                ["q" => "Why is my meta description not showing in Google?", "a" => "Google treats the description as a hint. If it decides another passage matches the query better, it shows that instead. A good description improves your odds but guarantees nothing."],
                ["q" => "Is the keywords tag still needed?", "a" => "No. Google has ignored it for many years. Your effort is better spent on the title, description and the actual page content."],
            ],
        ],
        "tr" => [
            "intro" => "Meta etiketleri sayfanızın Google sonuçlarında ve LinkedIn, Telegram veya X'te paylaşıldığında nasıl göründüğünü belirler. Open Graph etiketleri olmadan sosyal ağlar hangi görseli göstereceğini tahmin eder ve sonuç genelde kötüdür.",
            "steps" => [
                "Sayfa başlığı ve açıklamanızı girin; karakter sayacı önerilen aralıkta olup olmadığınızı söyler.",
                "Sayfanın kanonik adresini ve paylaşım görseli adresini ekleyin.",
                "Üretilen kod standart meta, Open Graph ve Twitter Card etiketlerini kapsar.",
                "Tümünü sayfanızın head bölümüne yapıştırın.",
            ],
            "faq" => [
                ["q" => "Open Graph görseli hangi boyutta olmalı?", "a" => "1200 x 630 piksel, 1.91:1 oranı. 600 pikselden dar görseller bazı ağlarda hiç görüntülenmeyebilir."],
                ["q" => "Meta açıklamam neden Google'da görünmüyor?", "a" => "Google açıklamayı bir ipucu sayar. Başka bir bölümün sorguya daha uygun olduğuna karar verirse onu gösterir. İyi bir açıklama şansı artırır ama garanti vermez."],
                ["q" => "keywords etiketi hâlâ gerekli mi?", "a" => "Hayır. Google yıllardır dikkate almıyor. Emeğinizi başlığa, açıklamaya ve gerçek sayfa içeriğine ayırmak daha verimlidir."],
            ],
        ],
    ],

    "robots-generator" => [
        'ru' => [
            'intro' => 'Файл robots.txt сообщает поисковым роботам, какие части сайта не нужно сканировать. Многие сайты также управляют роботами ИИ, такими как GPTBot и ClaudeBot. В инструменте уже есть соответствующие переключатели правил.',
            'steps' => [
                0 => 'Перечислите пути, которые не нужно сканировать, например панель администратора или страницы внутреннего поиска.',
                1 => 'При необходимости запретите сканирование роботам ИИ.',
                2 => 'Добавьте URL карты сайта, чтобы роботы быстрее находили страницы.',
                3 => 'Загрузите файл в корень домена, а не во вложенную папку.',
            ],
            'faq' => [
                0 => [
                    'q' => 'Запрещает ли robots.txt доступ к странице?',
                    'a' => 'Нет, и эта ошибка опасна. Файл — лишь просьба к роботам. Прочитать файл и увидеть запрещённые пути может любой. Для настоящей защиты нужна аутентификация.',
                ],
                1 => [
                    'q' => 'Почему заблокированная страница всё ещё видна в Google?',
                    'a' => 'Запрет сканирования не удаляет страницу из индекса. Если на неё ссылаются другие страницы, Google может показывать URL без содержимого. Для исключения из индекса используйте noindex и не блокируйте сканирование этой страницы в robots.txt.',
                ],
                2 => [
                    'q' => 'Стоит ли блокировать роботов ИИ?',
                    'a' => 'Решайте для каждого робота отдельно. Некоторые поставщики разделяют обучение и поиск с ИИ, поэтому можно отключить одно, не отключая другое. robots.txt направляет роботов, которые его соблюдают; это не средство ограничения доступа и не гарантия, что контент никогда не попадёт в обучающие данные.',
                ],
            ],
        ],
        'az' => [
            'intro' => 'robots.txt faylı axtarış robotlarına saytınızın hansı hissələrini taramamağı bildirir. Bir çox sayt GPTBot, ClaudeBot və bənzər süni intellekt robotlarını da idarə edir. Alətdə bu qaydaları açıb-söndürmək mümkündür.',
            'steps' => [
                0 => 'İdarə paneli və ya daxili axtarış səhifələri kimi taranmasını istəmədiyiniz yolları sadalayın.',
                1 => 'İstəsəniz, süni intellekt robotlarının taramasını bloklayın.',
                2 => 'Robotların səhifələri daha tez tapması üçün sayt xəritəsinin URL-ini əlavə edin.',
                3 => 'Faylı alt qovluğa deyil, domenin kök qovluğuna yükləyin.',
            ],
            'faq' => [
                0 => [
                    'q' => 'robots.txt səhifəyə girişi bloklayırmı?',
                    'a' => 'Xeyr; bunu qarışdırmaq təhlükəlidir. Fayl tarama robotlarına verilən göstərişdir. Hər kəs onu oxuyub qadağan edilmiş yolları görə bilər. Həqiqi mühafizə üçün autentifikasiya istifadə edin.',
                ],
                1 => [
                    'q' => 'Blokladığım səhifə niyə Google-da hələ görünür?',
                    'a' => 'Taramanı bloklamaq səhifəni indeksdən silmir. Başqa səhifələr ona keçid verirsə, Google məzmunu oxumadan URL-i indeksə sala bilər. İndeksdən çıxarmaq üçün noindex tətbiq edin və həmin səhifəni robots.txt ilə bloklamayın.',
                ],
                2 => [
                    'q' => 'Süni intellekt robotlarını bloklamalıyam?',
                    'a' => 'Hər robot üzrə ayrıca qərar verin. Bəzi təminatçılar təlimi süni intellekt axtarışından ayrı idarə edir; birindən imtina edib digərini açıq saxlamaq mümkündür. robots.txt qaydaya əməl edən robotlara göstəriş verir; girişə nəzarət etmir və məzmunun heç vaxt təlim məlumatlarına düşməyəcəyinə zəmanət vermir.',
                ],
            ],
        ],
        'fr' => [
            'intro' => 'Un fichier robots.txt indique aux robots d’indexation les zones de votre site à ne pas explorer. De nombreux sites contrôlent aussi les robots d’IA, comme GPTBot et ClaudeBot. L’outil propose des règles prêtes à activer ou désactiver.',
            'steps' => [
                0 => 'Listez les chemins à exclure de l’exploration, par exemple le tableau d’administration ou les pages de recherche interne.',
                1 => 'Si vous le souhaitez, bloquez les robots d’IA.',
                2 => 'Ajoutez l’URL de votre sitemap pour accélérer la découverte des pages.',
                3 => 'Téléversez le fichier à la racine du domaine, pas dans un sous-dossier.',
            ],
            'faq' => [
                0 => [
                    'q' => 'robots.txt empêche-t-il d’accéder à une page ?',
                    'a' => 'Non, et cette confusion est dangereuse. Le fichier ne fait que donner des consignes aux robots ; n’importe qui peut le lire et voir les chemins interdits. Pour protéger l’accès, utilisez l’authentification.',
                ],
                1 => [
                    'q' => 'Pourquoi une page bloquée apparaît-elle encore dans Google ?',
                    'a' => 'Bloquer l’exploration ne désindexe pas une page. Si d’autres pages pointent vers elle, Google peut indexer son URL sans son contenu. Pour la retirer de l’index, utilisez noindex et laissez le robot accéder à la page dans robots.txt.',
                ],
                2 => [
                    'q' => 'Faut-il bloquer les robots d’IA ?',
                    'a' => 'Décidez robot par robot. Certains fournisseurs séparent l’entraînement de la recherche par IA ; il est parfois possible de refuser l’un sans renoncer à l’autre. robots.txt guide les robots qui le respectent, sans contrôler l’accès ni garantir l’absence du contenu dans les données d’entraînement.',
                ],
            ],
        ],
        'ar' => [
            'intro' => 'يخبر ملف robots.txt زواحف البحث بالأجزاء التي ينبغي تخطّيها. وتدير مواقع كثيرة أيضًا زواحف الذكاء الاصطناعي مثل GPTBot وClaudeBot؛ تتيح لك الأداة تفعيل قواعدها أو تعطيلها.',
            'steps' => [
                0 => 'أدرج المسارات التي لا تريد زحفها، مثل لوحة الإدارة أو صفحات البحث الداخلي.',
                1 => 'يمكنك اختياريًا منع زواحف الذكاء الاصطناعي.',
                2 => 'أضف عنوان URL لخريطة الموقع ليسهل على الزواحف اكتشاف الصفحات.',
                3 => 'ارفع الملف إلى جذر النطاق، لا إلى مجلّد فرعي.',
            ],
            'faq' => [
                0 => [
                    'q' => 'هل يمنع robots.txt الوصول إلى الصفحة؟',
                    'a' => 'لا؛ والخلط بينهما خطِر. الملف مجرد توجيه للزواحف، ويمكن لأي شخص قراءته ورؤية المسارات المحظورة. استخدم المصادقة للتحكّم الفعلي في الوصول.',
                ],
                1 => [
                    'q' => 'لماذا ما زالت صفحتي المحظورة تظهر في Google؟',
                    'a' => 'حظر الزحف لا يعني الإزالة من الفهرس. إذا أشارت صفحات أخرى إلى عنوان URL فقد تفهرسه Google من دون المحتوى. للإزالة استخدم noindex ولا تحظر زحف الصفحة عبر robots.txt.',
                ],
                2 => [
                    'q' => 'هل عليّ حظر زواحف الذكاء الاصطناعي؟',
                    'a' => 'قرّر لكل زاحف على حدة. يفصل بعض المزوّدين بين التدريب والبحث بالذكاء الاصطناعي؛ وقد يمكنك رفض أحدهما دون الآخر. يوجّه robots.txt الزواحف التي تحترمه، لكنه لا يتحكّم في الوصول ولا يضمن عدم وصول المحتوى يومًا إلى بيانات التدريب.',
                ],
            ],
        ],
        "fa" => [
            "intro" => "فایل robots.txt به خزنده‌های موتور جستجو می‌گوید کدام بخش‌های سایت را نخزند. با رشد خزنده‌های هوش مصنوعی، بسیاری از سایت‌ها حالا GPTBot و ClaudeBot و مشابه‌ها را هم مدیریت می‌کنند — این ابزار آن گزینه‌ها را آماده دارد.",
            "steps" => [
                "مسیرهایی که نمی‌خواهید خزیده شوند را وارد کنید، مثل پیشخوان مدیریت یا صفحات جستجوی داخلی.",
                "در صورت تمایل، دسترسی خزنده‌های هوش مصنوعی را ببندید.",
                "آدرس نقشه‌ی سایت خود را اضافه کنید تا خزنده‌ها سریع‌تر صفحات را پیدا کنند.",
                "فایل را در ریشه‌ی دامنه قرار دهید؛ حتماً باید در مسیر ریشه باشد نه زیرپوشه.",
            ],
            "faq" => [
                ["q" => "robots.txt جلوی دسترسی به صفحه را می‌گیرد؟", "a" => "خیر، و این یک سوءتفاهم خطرناک است. فایل فقط یک درخواست مؤدبانه به خزنده‌هاست؛ هرکسی می‌تواند آن را بخواند و مسیرهای ممنوعه را ببیند. برای محافظت واقعی از احراز هویت استفاده کنید."],
                ["q" => "چرا صفحه‌ای که در robots بستم هنوز در گوگل هست؟", "a" => "چون مسدود کردن خزش با حذف از فهرست فرق دارد. اگر لینکی به آن صفحه وجود داشته باشد گوگل ممکن است آدرس را بدون محتوا فهرست کند. برای حذف قطعی از تگ noindex استفاده کنید — که آن هم مستلزم این است که صفحه در robots مسدود نباشد."],
                ["q" => "بستن خزنده‌های هوش مصنوعی کار درستی است؟", "a" => 'برای هر خزنده جدا تصمیم بگیرید. بعضی ارائه‌دهندگان خزیدن برای آموزش را از جست‌وجوی هوش مصنوعی جدا می‌کنند، پس ممکن است بتوانید فقط یکی را مسدود کنید. robots.txt راهنمای خزنده‌های پیرو آن است؛ نه کنترل دسترسی و نه تضمین عدم استفاده از محتوا در مجموعه‌دادهٔ آموزشی.'],
            ],
        ],
        "en" => [
            "intro" => "A robots.txt file tells search engine crawlers which parts of your site to skip. With AI crawlers now a factor, many sites also manage GPTBot, ClaudeBot and similar agents — this tool has those rules ready to toggle.",
            "steps" => [
                "List the paths you do not want crawled, such as an admin dashboard or internal search pages.",
                "Optionally block AI crawler access.",
                "Add your sitemap URL so crawlers discover pages faster.",
                "Upload the file to your domain root — it must be at the root, not in a subfolder.",
            ],
            "faq" => [
                ["q" => "Does robots.txt prevent access to a page?", "a" => "No, and this misunderstanding is dangerous. The file is a polite request to crawlers; anyone can read it and see your disallowed paths. Use authentication for real protection."],
                ["q" => "Why is a page I blocked still in Google?", "a" => "Blocking crawling is not the same as removing from the index. If other pages link to it, Google may index the URL without content. For true removal use a noindex tag — which requires the page not be blocked in robots."],
                ["q" => "Should I block AI crawlers?", "a" => 'Decide crawler by crawler. Some providers separate training from AI search, so you may be able to opt out of one without the other. robots.txt directs compliant crawlers; it is not access control or a guarantee that content never reaches a training dataset.'],
            ],
        ],
        "tr" => [
            "intro" => "robots.txt dosyası arama motoru tarayıcılarına sitenizin hangi bölümlerini atlayacağını söyler. Yapay zekâ tarayıcıları da devreye girince birçok site artık GPTBot, ClaudeBot ve benzerlerini yönetiyor — bu araçta o kurallar hazır duruyor.",
            "steps" => [
                "Taranmasını istemediğiniz yolları listeleyin, örneğin yönetim paneli veya iç arama sayfaları.",
                "İsterseniz yapay zekâ tarayıcı erişimini kapatın.",
                "Tarayıcıların sayfaları daha hızlı bulması için site haritası adresinizi ekleyin.",
                "Dosyayı alan adı kök dizinine yükleyin — alt klasörde değil, kökte olmalıdır.",
            ],
            "faq" => [
                ["q" => "robots.txt sayfaya erişimi engeller mi?", "a" => "Hayır ve bu yanlış anlama tehlikelidir. Dosya tarayıcılara yapılan kibar bir ricadır; herkes okuyup yasakladığınız yolları görebilir. Gerçek koruma için kimlik doğrulama kullanın."],
                ["q" => "Engellediğim sayfa neden hâlâ Google'da?", "a" => "Taramayı engellemek dizinden çıkarmakla aynı şey değildir. Başka sayfalar bağlantı veriyorsa Google adresi içeriksiz dizine alabilir. Gerçekten kaldırmak için noindex etiketi gerekir — o da sayfanın robots ile engellenmemiş olmasını gerektirir."],
                ["q" => "Yapay zekâ tarayıcılarını engellemeli miyim?", "a" => 'Her tarayıcı için ayrı karar verin. Bazı sağlayıcılar eğitim ile yapay zekâ aramasını ayırır; birinden çıkıp diğerini açık bırakabilirsiniz. robots.txt kurala uyan tarayıcılara talimat verir; erişim denetimi veya içeriğin hiçbir eğitim veri kümesine girmeyeceği garantisi değildir.'],
            ],
        ],
    ],

    "htaccess-redirect" => [
        'ru' => [
            'intro' => 'Если один и тот же контент доступен по HTTP и HTTPS, а также с www и без него, посетители и поисковики могут видеть несколько URL одной страницы. Инструмент создаёт правила .htaccess, перенаправляющие альтернативные адреса к одному предпочтительному.',
            'steps' => [
                0 => 'Определите канонический адрес: с www или без него. Включите только выбранную версию.',
                1 => 'Оставьте перенаправление на HTTPS включённым, если у вас есть SSL-сертификат.',
                2 => 'Добавьте нужные перенаправления для отдельных страниц: в каждой строке сначала старый путь, затем новый.',
                3 => 'Поместите правила в файл .htaccess в корне сайта, над остальными правилами.',
            ],
            'faq' => [
                0 => [
                    'q' => 'Чем 301 отличается от 302?',
                    'a' => '301 означает постоянный перенос и служит сигналом считать новый URL каноническим. 302 — временное перенаправление; Google может оставить исходный URL каноническим. Для постоянного переноса выбирайте постоянное перенаправление.',
                ],
                1 => [
                    'q' => 'Что лучше: www или адрес без www?',
                    'a' => 'Для SEO разницы нет. Выберите одну форму и используйте её везде. Если у вас много поддоменов, вариант с www может упростить ограничение области действия cookie.',
                ],
                2 => [
                    'q' => 'Работает ли это на любом сервере?',
                    'a' => 'Файл .htaccess поддерживают Apache и LiteSpeed. Nginx его не читает: эквивалентные правила нужно разместить в конфигурации самого сервера.',
                ],
            ],
        ],
        'az' => [
            'intro' => 'Eyni məzmun HTTP və HTTPS ilə, yaxud www ilə və onsuz əlçatandırsa, istifadəçilər və axtarış sistemləri bir səhifə üçün bir neçə URL görə bilər. Alət alternativ ünvanları bir üstün varianta yönəldən .htaccess qaydalarını yaradır.',
            'steps' => [
                0 => 'Kanonik ünvanın www ilə, yoxsa www-siz olacağına qərar verin və yalnız həmin variantı aktiv edin.',
                1 => 'SSL sertifikatınız varsa, HTTPS-ə yönləndirməni açıq saxlayın.',
                2 => 'Səhifələr üzrə yönləndirmə lazımdırsa, hər sətirdə əvvəl köhnə yolu, sonra yenisini yazın.',
                3 => 'Qaydaları saytın kökündəki .htaccess faylında digər qaydaların üstündə yerləşdirin.',
            ],
            'faq' => [
                0 => [
                    'q' => '301 ilə 302-nin fərqi nədir?',
                    'a' => '301 daimi köçürmədir və hədəf URL-in kanonik olması üçün siqnaldır. 302 müvəqqəti yönləndirmədir; Google orijinal URL-i kanonik saxlaya bilər. Məzmun daimi köçürülübsə, daimi yönləndirmə seçin.',
                ],
                1 => [
                    'q' => 'www daha yaxşıdır, yoxsa www-siz ünvan?',
                    'a' => 'SEO baxımından fərq yoxdur; əsas bir variantı seçib davamlı istifadə etməkdir. Çox subdomen olduqda www kukilərin tətbiq sahəsini idarə etməyi sadələşdirə bilər.',
                ],
                2 => [
                    'q' => 'Bu, bütün serverlərdə işləyirmi?',
                    'a' => '.htaccess Apache və LiteSpeed funksiyasıdır. Nginx onu oxumur; ekvivalent qaydalar serverin öz konfiqurasiyasına yazılır.',
                ],
            ],
        ],
        'fr' => [
            'intro' => 'Si le même contenu est accessible en HTTP et HTTPS, ou avec et sans www, visiteurs et moteurs peuvent voir plusieurs URL pour une page. L’outil génère les règles .htaccess qui redirigent les variantes vers une version préférée.',
            'steps' => [
                0 => 'Choisissez la forme canonique, avec ou sans www, et n’activez que celle-ci.',
                1 => 'Laissez la redirection HTTPS activée, sauf si vous n’avez pas de certificat SSL.',
                2 => 'Pour chaque redirection de page, écrivez l’ancien chemin puis le nouveau sur la même ligne.',
                3 => 'Placez les règles en haut du fichier .htaccess à la racine du site, avant les autres règles.',
            ],
            'faq' => [
                0 => [
                    'q' => 'Quelle est la différence entre 301 et 302 ?',
                    'a' => '301 indique un déplacement permanent et signale l’URL cible comme canonique. 302 est temporaire : Google peut conserver l’URL d’origine comme canonique. Utilisez une redirection permanente pour un déménagement durable.',
                ],
                1 => [
                    'q' => 'Vaut-il mieux utiliser www ou non ?',
                    'a' => 'Il n’y a pas de différence pour le référencement. Choisissez une seule forme et gardez-la partout. Avec de nombreux sous-domaines, www peut faciliter la gestion de la portée des cookies.',
                ],
                2 => [
                    'q' => 'Cela fonctionne-t-il sur tous les serveurs ?',
                    'a' => '.htaccess est pris en charge par Apache et LiteSpeed. Il n’a aucun effet sur Nginx : placez les règles équivalentes dans la configuration du serveur.',
                ],
            ],
        ],
        'ar' => [
            'intro' => 'عندما يكون المحتوى نفسه متاحًا عبر HTTP وHTTPS أو مع www ومن دونها، قد يرى الزائر ومحرك البحث عدة عناوين URL لصفحة واحدة. تُنشئ الأداة قواعد .htaccess لإعادة توجيه البدائل إلى نسخة مفضّلة واحدة.',
            'steps' => [
                0 => 'حدّد النسخة الأساسية، مع www أو من دونها، وفعّل خيارًا واحدًا فقط.',
                1 => 'أبقِ إعادة التوجيه إلى HTTPS مفعّلة ما لم يكن موقعك بلا شهادة SSL.',
                2 => 'أضف التحويلات الخاصة بالصفحات؛ اكتب في كل سطر المسار القديم ثم الجديد.',
                3 => 'ضع القواعد في ملف .htaccess في جذر موقعك قبل القواعد الأخرى.',
            ],
            'faq' => [
                0 => [
                    'q' => 'ما الفرق بين 301 و302؟',
                    'a' => 'يدلّ 301 على انتقال دائم، ويرسل إشارة بأن عنوان URL الهدف هو النسخة الأساسية. أما 302 فتحويل مؤقت، وقد تُبقي Google العنوان الأصلي أساسيًا. اختر تحويلًا دائمًا عند الانتقال النهائي.',
                ],
                1 => [
                    'q' => 'أيهما أفضل: مع www أم من دونها؟',
                    'a' => 'لا فرق من حيث تحسين البحث. اختر نسخة واحدة والتزم بها. إذا كنت تدير نطاقات فرعية كثيرة، قد يسهّل www ضبط نطاق ملفات تعريف الارتباط.',
                ],
                2 => [
                    'q' => 'هل يعمل هذا على كل خادم؟',
                    'a' => 'يدعم Apache وLiteSpeed ملف .htaccess. ولا يعمل على Nginx؛ ضع القواعد المكافئة في إعداد الخادم نفسه.',
                ],
            ],
        ],
        "fa" => [
            "intro" => 'اگر یک محتوا از طریق HTTP و HTTPS یا با و بدون www در دسترس باشد، کاربران و موتورهای جست‌وجو ممکن است چند URL برای یک صفحه ببینند. این ابزار قواعد .htaccess را برای هدایت نسخه‌های جایگزین به آدرس ترجیحی می‌سازد.',
            "steps" => [
                "انتخاب کنید سایت روی نسخه‌ی www بنشیند یا بدون www؛ فقط یکی را فعال کنید.",
                "انتقال به HTTPS را فعال بگذارید مگر اینکه گواهی SSL نداشته باشید.",
                "در صورت نیاز، انتقال‌های تک‌صفحه‌ای را با فرمت مسیر قدیم و سپس مسیر جدید وارد کنید.",
                "کد را در فایل htaccess ریشه‌ی سایت، بالای بقیه‌ی قوانین قرار دهید.",
            ],
            "faq" => [
                ["q" => "تفاوت انتقال ۳۰۱ و ۳۰۲ چیست؟", "a" => '۳۰۱ یعنی جابه‌جایی دائمی و به گوگل نشان می‌دهد که آدرس مقصد باید نسخهٔ مرجع باشد. ۳۰۲ موقت است و گوگل ممکن است آدرس اولیه را مرجع نگه دارد. اگر جابه‌جایی ماندگار است، ریدایرکت دائمی انتخاب کنید.'],
                ["q" => "www بهتر است یا بدون www؟", "a" => "از نظر سئو تفاوتی ندارد؛ مهم این است که یکی را انتخاب کنید و ثابت بمانید. فقط اگر از زیردامنه‌های زیاد استفاده می‌کنید، www مدیریت کوکی را ساده‌تر می‌کند."],
                ["q" => "این فایل روی همه‌ی سرورها کار می‌کند؟", "a" => "htaccess مخصوص آپاچی و لایت‌اسپید است. روی Nginx کار نمی‌کند و باید قوانین معادل در پیکربندی سرور نوشته شود."],
            ],
        ],
        "en" => [
            "intro" => 'If the same content is reachable through HTTP and HTTPS or with and without www, people and search engines may see multiple URLs for one page. This tool generates .htaccess rules to redirect the alternatives to a single preferred version.',
            "steps" => [
                "Decide whether the canonical form is www or non-www, and enable only one.",
                "Leave the HTTPS redirect on unless you have no SSL certificate.",
                "Add any per-page redirects using old path then new path on each line.",
                "Place the rules in the htaccess file at your site root, above other rules.",
            ],
            "faq" => [
                ["q" => "What is the difference between a 301 and a 302?", "a" => '301 means a permanent move and signals that the target should be the canonical URL. 302 means the redirect is temporary; Google may still keep the original URL as canonical. Use a permanent redirect for a lasting move.'],
                ["q" => "Is www or non-www better?", "a" => "SEO-wise there is no difference; what matters is picking one and staying consistent. Only if you run many subdomains does www simplify cookie scoping."],
                ["q" => "Does this work on every server?", "a" => "htaccess is an Apache and LiteSpeed feature. It does nothing on Nginx, where equivalent rules go in the server configuration instead."],
            ],
        ],
        "tr" => [
            "intro" => 'Aynı içerik HTTP ve HTTPS ile ya da www\'li ve www\'siz biçimde erişilebiliyorsa kullanıcılar ve arama motorları tek sayfa için birden çok URL görebilir. Bu araç alternatifleri tek tercih edilen adrese yönlendiren .htaccess kurallarını oluşturur.',
            "steps" => [
                "Kanonik biçimin www mi www'siz mi olacağına karar verin ve yalnızca birini etkinleştirin.",
                "SSL sertifikanız yoksa hariç, HTTPS yönlendirmesini açık bırakın.",
                "Sayfa bazlı yönlendirmeleri her satıra eski yol sonra yeni yol biçiminde ekleyin.",
                "Kuralları site kökündeki htaccess dosyasına, diğer kuralların üstüne yerleştirin.",
            ],
            "faq" => [
                ["q" => "301 ile 302 arasındaki fark nedir?", "a" => '301 kalıcı taşıma anlamına gelir ve hedefin kanonik URL olması gerektiğini belirtir. 302 geçici bir yönlendirmedir; Google özgün URL\'yi kanonik olarak tutabilir. Uzun süreli taşımalarda kalıcı yönlendirme kullanın.'],
                ["q" => "www mi www'siz mi daha iyi?", "a" => "SEO açısından fark yok; önemli olan birini seçip tutarlı kalmak. Yalnızca çok sayıda alt alan adı kullanıyorsanız www çerez kapsamını kolaylaştırır."],
                ["q" => "Bu her sunucuda çalışır mı?", "a" => "htaccess Apache ve LiteSpeed özelliğidir. Nginx'te hiçbir etkisi yoktur; orada eşdeğer kurallar sunucu yapılandırmasına yazılır."],
            ],
        ],
    ],

    "utm-builder" => [
        'ru' => [
            'intro' => 'Параметры UTM показывают Google Analytics, из какой кампании пришёл посетитель. Без таких меток трафик из писем и рекламы может попасть в общие категории вроде прямых или реферальных переходов, и оценить эффективность затрат труднее.',
            'steps' => [
                0 => 'Введите URL назначения.',
                1 => 'В source впишите конкретный источник, например newsletter или instagram, а в medium — тип канала, например email или cpc.',
                2 => 'Придумайте название кампании: именно оно появится в отчёте Analytics.',
                3 => 'Скопируйте готовую ссылку и используйте её в кампании.',
            ],
            'faq' => [
                0 => [
                    'q' => 'Зачем все значения писать строчными буквами?',
                    'a' => 'В значениях UTM учитывается регистр. Например, Email и email могут отображаться как разные значения одного параметра в отчёте. Пишите строчными буквами по единому правилу, чтобы избежать лишних строк.',
                ],
                1 => [
                    'q' => 'Чем source отличается от medium?',
                    'a' => 'source — конкретный источник, например instagram. medium — тип канала, например social или cpc. Первое показывает, откуда пришёл человек, второе — по какому каналу.',
                ],
                2 => [
                    'q' => 'Нужны ли метки UTM на внутренних ссылках?',
                    'a' => 'Нет. В GA4 новые параметры кампании не перезапускают текущий сеанс и не заменяют его источник привлечения, но могут влиять на атрибуцию последующих событий. Оставьте метки UTM для ссылок, по которым посетители приходят на сайт.',
                ],
            ],
        ],
        'az' => [
            'intro' => 'UTM parametrləri ziyarətçinin hansı kampaniyadan gəldiyini Google Analytics-ə bildirir. Onlar olmayanda e-poçt və reklam trafiki birbaşa və ya yönləndirmə kimi ümumi kateqoriyalara düşə bilər və hansı xərcin nəticə verdiyini anlamaq çətinləşir.',
            'steps' => [
                0 => 'Hədəf URL-i daxil edin.',
                1 => 'source üçün newsletter və ya instagram kimi konkret mənbəni, medium üçün isə email və ya cpc kimi kanal növünü yazın.',
                2 => 'Kampaniya adı seçin — Analytics hesabatında bu ad görünəcək.',
                3 => 'Yaranan keçidi kopyalayın və həmin kampaniyada istifadə edin.',
            ],
            'faq' => [
                0 => [
                    'q' => 'Bütün dəyərləri niyə kiçik hərflə yazmalıyam?',
                    'a' => 'UTM dəyərləri hərf registrinə həssasdır. Məsələn, Email və email eyni hesabat ölçüsündə ayrı dəyərlər kimi görünə bilər. Sətirlərin bölünməməsi üçün ardıcıl olaraq kiçik hərflərdən istifadə edin.',
                ],
                1 => [
                    'q' => 'source ilə medium arasında fərq nədir?',
                    'a' => 'source instagram kimi konkret mənbədir. medium social və ya cpc kimi kanal növüdür. Biri haradan gəldiyini, digəri kanalın növünü bildirir.',
                ],
                2 => [
                    'q' => 'Daxili keçidlərə UTM əlavə etməliyəmmi?',
                    'a' => 'Xeyr. GA4-də sessiya zamanı yeni kampaniya parametrləri sessiyanı yenidən başlatmır və giriş mənbəyini dəyişmir, amma sonrakı hadisələrin atribusiyasına təsir edə bilər. UTM teqlərini sayta ziyarətçi gətirən keçidlər üçün saxlayın.',
                ],
            ],
        ],
        'fr' => [
            'intro' => 'Les paramètres UTM indiquent à Google Analytics de quelle campagne vient un visiteur. Sans eux, le trafic des e-mails ou des annonces peut se retrouver dans des catégories générales comme le trafic direct ou référent, ce qui complique l’évaluation des dépenses.',
            'steps' => [
                0 => 'Saisissez l’URL de destination.',
                1 => 'Renseignez dans source l’émetteur précis, comme newsletter ou instagram, puis dans medium le type de canal, comme email ou cpc.',
                2 => 'Choisissez le nom de la campagne : c’est le libellé affiché dans votre rapport Analytics.',
                3 => 'Copiez le lien généré et utilisez-le dans la campagne.',
            ],
            'faq' => [
                0 => [
                    'q' => 'Pourquoi tout écrire en minuscules ?',
                    'a' => 'Les valeurs UTM sont sensibles à la casse. Email et email peuvent donc apparaître séparément dans une même dimension du rapport. Employez systématiquement les minuscules pour éviter des lignes séparées.',
                ],
                1 => [
                    'q' => 'Quelle est la différence entre source et medium ?',
                    'a' => 'source désigne l’émetteur précis, par exemple instagram. medium décrit le type de canal, comme social ou cpc. L’un indique l’origine, l’autre la nature du canal.',
                ],
                2 => [
                    'q' => 'Faut-il ajouter des UTM aux liens internes ?',
                    'a' => 'Non. Dans GA4, de nouveaux paramètres de campagne ne relancent pas la session et n’en remplacent pas la source d’acquisition, mais ils peuvent influer sur l’attribution des événements suivants. Réservez les UTM aux liens qui amènent les visiteurs sur votre site.',
                ],
            ],
        ],
        'ar' => [
            'intro' => 'تخبر معاملات UTM أداة Google Analytics بالحملة التي جاء منها الزائر. ومن دونها قد تُجمع زيارات البريد والإعلانات في فئات عامة مثل الزيارات المباشرة أو الإحالات، فيصعب معرفة الإنفاق الذي حقّق نتيجةً.',
            'steps' => [
                0 => 'أدخل عنوان URL الوجهة.',
                1 => 'ضع المُرسل المحدّد في source مثل newsletter أو instagram، ونوع القناة في medium مثل email أو cpc.',
                2 => 'اختر اسم الحملة؛ هذا هو الاسم الذي سيظهر في تقرير Analytics.',
                3 => 'انسخ الرابط الناتج واستخدمه في تلك الحملة.',
            ],
            'faq' => [
                0 => [
                    'q' => 'لماذا أكتب كل القيم بأحرف صغيرة؟',
                    'a' => 'تميّز قيم UTM بين الأحرف الكبيرة والصغيرة؛ قد تظهر Email وemail كقيمتين منفصلتين للبُعد نفسه في التقرير. استخدم الأحرف الصغيرة باستمرار لتفادي تشتّت الصفوف.',
                ],
                1 => [
                    'q' => 'ما الفرق بين source وmedium؟',
                    'a' => 'يحدّد source المُرسل، مثل instagram. ويصف medium نوع القناة، مثل social أو cpc. الأول يجيب عن سؤال «من أين؟»، والثاني عن سؤال «عبر أي نوع من القنوات؟».',
                ],
                2 => [
                    'q' => 'هل أضيف UTM إلى الروابط الداخلية؟',
                    'a' => 'لا. لا تعيد معاملات الحملة الجديدة بدء الجلسة في GA4 ولا تستبدل مصدر اكتسابها، لكنها قد تؤثّر في إسناد الأحداث اللاحقة. احتفظ بوسوم UTM للروابط التي تجلب الزوّار إلى موقعك.',
                ],
            ],
        ],
        "fa" => [
            "intro" => 'پارامترهای UTM به گوگل آنالیتیکس می‌گویند بازدیدکننده از کدام کمپین وارد سایت شده است. بدون این برچسب‌ها، بازدیدهای ایمیل و تبلیغ ممکن است در دسته‌های کلی مثل مستقیم یا ارجاعی گزارش شوند و تشخیص اثربخشی هزینه‌ها سخت‌تر شود.',
            "steps" => [
                "آدرس مقصد را وارد کنید.",
                "منبع را نام سرویس بگذارید مثل newsletter یا instagram، و رسانه را نوع کانال مثل email یا cpc.",
                "نام کمپین را انتخاب کنید؛ همین نام در گزارش آنالیتیکس دیده می‌شود.",
                "لینک ساخته‌شده را کپی و در همان کمپین استفاده کنید.",
            ],
            "faq" => [
                ["q" => "چرا باید همه‌ی مقادیر را با حروف کوچک بنویسم؟", "a" => 'مقادیر UTM به بزرگی و کوچکی حروف حساس‌اند. مثلاً Email و email ممکن است در یک بُعد گزارش به‌صورت دو مقدار مجزا ظاهر شوند. برای جلوگیری از پراکندگی ردیف‌ها، یکدست با حروف کوچک بنویسید.'],
                ["q" => "تفاوت source و medium چیست؟", "a" => "source نام دقیق فرستنده است مثل instagram و medium نوع کانال است مثل social یا cpc. اولی می‌گوید از کجا و دومی می‌گوید از چه نوع کانالی."],
                ["q" => "برای لینک‌های داخلی سایت هم UTM بگذارم؟", "a" => 'خیر. در GA4 دریافت پارامترهای تازهٔ کمپین در طول یک نشست، نشست را از نو آغاز نمی‌کند و منبع جذب آن را عوض نمی‌کند، اما می‌تواند انتساب رویدادهای بعدی را تغییر دهد. UTM را برای لینک‌هایی نگه دارید که بازدیدکننده از خارج سایت روی آن‌ها وارد می‌شود.'],
            ],
        ],
        "en" => [
            "intro" => 'UTM parameters tell Google Analytics which campaign brought a visitor to your site. Without these tags, email and ad traffic can end up in broad categories such as direct or referral, making it harder to tell which spending worked.',
            "steps" => [
                "Enter the destination URL.",
                "Set source to the specific sender such as newsletter or instagram, and medium to the channel type such as email or cpc.",
                "Choose a campaign name — this is the label you will see in your Analytics report.",
                "Copy the generated link and use it in that campaign.",
            ],
            "faq" => [
                ["q" => "Why should every value be lowercase?", "a" => 'UTM values are case sensitive. For example, Email and email may appear as separate values for the same report dimension. Use a consistent lowercase convention to avoid split rows.'],
                ["q" => "What is the difference between source and medium?", "a" => "Source is the specific sender, like instagram. Medium is the channel type, like social or cpc. One answers where from, the other answers what kind of channel."],
                ["q" => "Should I add UTMs to internal links?", "a" => 'No. In GA4, new campaign parameters during a session do not restart it or replace its acquisition source, but they can affect attribution for subsequent events. Keep UTM tags on links that bring visitors into your site.'],
            ],
        ],
        "tr" => [
            "intro" => 'UTM parametreleri, bir ziyaretçiyi sitenize hangi kampanyanın getirdiğini Google Analytics\'e bildirir. Bu etiketler olmadan e-posta ve reklam trafiği doğrudan veya yönlendirme gibi geniş kategorilere düşebilir; hangi harcamanın işe yaradığını anlamak zorlaşır.',
            "steps" => [
                "Hedef adresi girin.",
                "Kaynağı newsletter veya instagram gibi belirli gönderici, ortamı email veya cpc gibi kanal türü olarak ayarlayın.",
                "Bir kampanya adı seçin — Analytics raporunuzda göreceğiniz etiket budur.",
                "Üretilen bağlantıyı kopyalayıp o kampanyada kullanın.",
            ],
            "faq" => [
                ["q" => "Neden tüm değerler küçük harf olmalı?", "a" => 'UTM değerleri büyük/küçük harfe duyarlıdır. Örneğin Email ve email aynı rapor boyutunda ayrı değerler olarak görünebilir. Satırların bölünmemesi için tutarlı biçimde küçük harf kullanın.'],
                ["q" => "source ile medium arasındaki fark nedir?", "a" => "source instagram gibi belirli göndericidir. medium ise social veya cpc gibi kanal türüdür. Biri nereden, diğeri ne tür kanaldan sorusunu yanıtlar."],
                ["q" => "İç bağlantılara UTM eklemeli miyim?", "a" => 'Hayır. GA4\'te bir oturum sırasında yeni kampanya parametreleri oturumu yeniden başlatmaz ve edinme kaynağını değiştirmez, ancak sonraki etkinliklerin ilişkilendirmesini etkileyebilir. UTM etiketlerini siteye ziyaretçi getiren bağlantılarda kullanın.'],
            ],
        ],
    ],

    "html-entities" => [
        'ru' => [
            'intro' => 'HTML воспринимает символы вроде знаков меньше, больше и амперсанда как синтаксис разметки. HTML-сущности позволяют показать их текстом. В приложениях кодируйте вывод с учётом контекста, чтобы недоверенный текст не стал исполняемой разметкой.',
            'steps' => [
                0 => 'Введите текст или фрагмент HTML.',
                1 => 'Нажмите «Кодировать», чтобы преобразовать специальные символы в HTML-сущности.',
                2 => 'Нажмите «Декодировать», чтобы вернуть сущностям вид обычных символов.',
                3 => 'Вставьте результат в шаблон или документ.',
            ],
            'faq' => [
                0 => [
                    'q' => 'Какие символы нужно обязательно преобразовывать?',
                    'a' => 'В тексте HTML экранируйте амперсанды и угловые скобки. Для текстовых атрибутов в кавычках используйте экранирование атрибутов в вашем фреймворке, включая используемый тип кавычек. Для JavaScript, CSS и URL нужны отдельные меры защиты.',
                ],
                1 => [
                    'q' => 'Заменяет ли это очистку на сервере?',
                    'a' => 'Нет. Инструмент нужен для ручного преобразования и проверки. В приложении экранируйте недоверенный текст при выводе с учётом контекста. Обычный экранированный вывод Blade помогает с текстом HTML, но не подходит для произвольного JavaScript, CSS или URL.',
                ],
                2 => [
                    'q' => 'Нужно ли кодировать нелатинские символы?',
                    'a' => 'Нет. При кодировке UTF-8 они отображаются напрямую, а преобразование в HTML-сущности лишь увеличивает размер файла.',
                ],
            ],
        ],
        'az' => [
            'intro' => 'HTML kiçikdir, böyükdür və ampersand kimi simvolları işarələmə sintaksisi sayır. HTML etiket varlıqları onları mətn kimi göstərməyə imkan verir. Tətbiqdə etibarsız mətnin icra olunan işarələməyə çevrilməməsi üçün çıxışı kontekstə uyğun kodlaşdırın.',
            'steps' => [
                0 => 'Mətni və ya HTML fraqmentini daxil edin.',
                1 => 'Xüsusi simvolları HTML varlıqlarına çevirmək üçün «Kodlaşdır» düyməsinə basın.',
                2 => 'Varlıqları adi simvollara çevirmək üçün «Kodu aç» seçin.',
                3 => 'Nəticəni şablon və ya sənədinizə yerləşdirin.',
            ],
            'faq' => [
                0 => [
                    'q' => 'Hansı simvollar mütləq çevrilməlidir?',
                    'a' => 'HTML mətnində ampersandları və bucaqlı mötərizələri kodlaşdırın. Dırnaq içindəki mətn atributları üçün çərçivənizin atribut kodlandırmasını, o cümlədən ayırıcı dırnaq növünü tətbiq edin. JavaScript, CSS və URL ayrıca qoruma tələb edir.',
                ],
                1 => [
                    'q' => 'Bu üsul serverdə təmizləməni əvəz edirmi?',
                    'a' => 'Xeyr. Alət əl ilə çevirmə və yoxlama üçündür. Tətbiqdə etibarsız mətni çıxış anında kontekstə uyğun kodlaşdırın. Blade-in standart kodlaşdırılmış çıxışı HTML mətninə kömək edir, ixtiyari JavaScript, CSS və ya URL üçün kifayət deyil.',
                ],
                2 => [
                    'q' => 'Qeyri-latın simvolları kodlaşdırılmalıdırmı?',
                    'a' => 'Xeyr. UTF-8 kodlaşdırmasında birbaşa görünürlər; onları çevirmək faylı sadəcə böyüdür.',
                ],
            ],
        ],
        'fr' => [
            'intro' => 'HTML interprète des caractères comme les chevrons et l’esperluette comme de la syntaxe. Les entités permettent de les afficher en texte. Dans une application, encodez la sortie selon son contexte pour empêcher qu’un texte non fiable soit interprété comme du balisage exécutable.',
            'steps' => [
                0 => 'Saisissez votre texte ou un extrait HTML.',
                1 => 'Cliquez sur « Encoder » pour convertir les caractères spéciaux en entités.',
                2 => 'Choisissez « Décoder » pour reconvertir les entités en caractères ordinaires.',
                3 => 'Insérez le résultat dans votre modèle ou votre document.',
            ],
            'faq' => [
                0 => [
                    'q' => 'Quels caractères faut-il convertir ?',
                    'a' => 'Échappez les esperluettes et les chevrons dans le texte HTML. Pour les attributs textuels entre guillemets, utilisez l’échappement d’attribut de votre framework, y compris pour les guillemets employés. JavaScript, CSS et les URL exigent leurs propres protections.',
                ],
                1 => [
                    'q' => 'Cela remplace-t-il l’assainissement côté serveur ?',
                    'a' => 'Non. L’outil sert à convertir et examiner manuellement. Dans une application, échappez le texte non fiable à l’affichage selon son contexte. L’affichage échappé standard de Blade aide pour le texte HTML, pas pour du JavaScript, du CSS ou des URL arbitraires.',
                ],
                2 => [
                    'q' => 'Faut-il encoder les caractères non latins ?',
                    'a' => 'Non. En UTF-8, ils s’affichent directement ; les convertir ne fait qu’alourdir le fichier.',
                ],
            ],
        ],
        'ar' => [
            'intro' => 'يتعامل HTML مع محارف مثل علامتي أصغر من وأكبر من وعلامة العطف كجزء من صياغة الترميز. تُتيح كيانات HTML عرضها كنص. وفي التطبيقات، رمّز المخرجات بما يناسب سياقها حتى لا يُفسَّر النص غير الموثوق كترميز قابل للتنفيذ.',
            'steps' => [
                0 => 'أدخل نصّك أو مقطع HTML.',
                1 => 'اضغط «ترميز» لتحويل المحارف الخاصة إلى كيانات.',
                2 => 'اختر «فك الترميز» لتحويل الكيانات إلى محارف عادية مجددًا.',
                3 => 'أدرج الناتج في القالب أو المستند.',
            ],
            'faq' => [
                0 => [
                    'q' => 'أيّ محارف يجب تحويلها دائمًا؟',
                    'a' => 'رمّز علامات العطف والأقواس الزاويّة في نص HTML. وللسمات النصية المحاطة باقتباس، استخدم ترميز السمات الذي يوفّره إطار العمل، بما يشمل نوع الاقتباس المحيط بالقيمة. وتتطلّب JavaScript وCSS وعناوين URL وسائل حماية خاصة بها.',
                ],
                1 => [
                    'q' => 'هل تغني هذه الأداة عن تنقية المحتوى على الخادم؟',
                    'a' => 'لا. تصلح الأداة للتحويل والفحص اليدويين. وفي التطبيقات، رمّز النصوص غير الموثوقة عند الإخراج بحسب السياق. يفيد الإخراج المرمّز القياسي في Blade مع نص HTML، لا مع JavaScript أو CSS أو عناوين URL عشوائية.',
                ],
                2 => [
                    'q' => 'هل يجب ترميز المحارف غير اللاتينية؟',
                    'a' => 'لا. تُعرض المحارف مباشرةً مع ترميز UTF-8، ولن يؤدّي تحويلها إلا إلى زيادة حجم الملف.',
                ],
            ],
        ],
        "fa" => [
            "intro" => 'HTML نویسه‌هایی مثل کوچک‌تر، بزرگ‌تر و آمپرسند را بخشی از نحو نشانه‌گذاری می‌داند. با موجودیت‌های HTML می‌توانید آن‌ها را به‌صورت متن نمایش دهید. در برنامه، خروجی را متناسب با محل درج کدگذاری کنید تا متن نامطمئن به‌عنوان نشانه‌گذاری قابل اجرا تفسیر نشود.',
            "steps" => [
                "متن یا قطعه‌کد HTML خود را وارد کنید.",
                "کدگذاری را بزنید تا نویسه‌های ویژه به موجودیت تبدیل شوند.",
                "برای برگرداندن موجودیت‌ها به نویسه‌ی اصلی، کدگشایی را انتخاب کنید.",
                "خروجی را در قالب یا مستند خود بگذارید.",
            ],
            "faq" => [
                ["q" => "کدام نویسه‌ها حتماً باید تبدیل شوند؟", "a" => 'در متن HTML آمپرسند و براکت‌های زاویه‌دار را کدگذاری کنید. برای ویژگی متنی داخل نقل‌قول، از کدگذاری ویژگی در چارچوب برنامه استفاده کنید تا نوع نقل‌قولِ جداکننده هم ایمن شود. JavaScript، CSS و URL به محافظت متناسب با خودشان نیاز دارند.'],
                ["q" => "این کار جای پاک‌سازی سمت سرور را می‌گیرد؟", "a" => 'خیر. این ابزار برای تبدیل و بررسی دستی است. در برنامه، متن نامطمئن را هنگام خروجی متناسب با محل درج کدگذاری کنید. خروجیِ escape‌شدهٔ معمول Blade برای متن HTML کمک می‌کند، نه برای JavaScript، CSS یا URL دلخواه.'],
                ["q" => "نویسه‌های فارسی هم باید تبدیل شوند؟", "a" => "نیازی نیست. با کدگذاری UTF-8 حروف فارسی مستقیم نمایش داده می‌شوند و تبدیلشان فقط حجم فایل را زیاد می‌کند."],
            ],
        ],
        "en" => [
            "intro" => 'HTML treats characters like less-than, greater-than and ampersand as markup syntax. Entities let you display them as text. In applications, use context-appropriate output encoding so untrusted text is not interpreted as executable markup.',
            "steps" => [
                "Enter your text or HTML snippet.",
                "Press encode to convert special characters into entities.",
                "Choose decode to turn entities back into plain characters.",
                "Drop the output into your template or document.",
            ],
            "faq" => [
                ["q" => "Which characters must always be converted?", "a" => 'Escape ampersands and angle brackets in HTML text. For quoted text attributes use your framework\'s attribute escaping, including the surrounding quote type. JavaScript, CSS and URLs require their own protections.'],
                ["q" => "Does this replace server-side sanitisation?", "a" => 'No. Use this tool for manual conversion and inspection. In an application, escape untrusted text at output according to its context. Blade\'s standard escaped output helps with HTML text, not arbitrary JavaScript, CSS or URLs.'],
                ["q" => "Should non-Latin characters be encoded?", "a" => "There is no need. With UTF-8 encoding they display directly, and converting them only inflates file size."],
            ],
        ],
        "tr" => [
            "intro" => 'HTML küçüktür, büyüktür ve ve işareti gibi karakterleri işaretleme sözdizimi sayar. Varlıklar bunları metin olarak göstermenizi sağlar. Uygulamalarda güvenilmeyen metnin çalıştırılabilir işaretleme sayılmaması için bağlama uygun çıktı kodlaması kullanın.',
            "steps" => [
                "Metninizi veya HTML parçanızı girin.",
                "Özel karakterleri varlıklara çevirmek için kodla düğmesine basın.",
                "Varlıkları düz karaktere döndürmek için çöz seçeneğini kullanın.",
                "Çıktıyı şablonunuza veya belgenize yerleştirin.",
            ],
            "faq" => [
                ["q" => "Hangi karakterler mutlaka dönüştürülmeli?", "a" => 'HTML metnindeki ve işaretlerini ve açılı ayraçları kaçışlayın. Tırnaklı metin öznitelikleri için çerçevenizin öznitelik kaçışlamasını kullanın; kullanılan tırnak türü de korunmalıdır. JavaScript, CSS ve URL için ayrı korumalar gerekir.'],
                ["q" => "Bu sunucu tarafı temizlemenin yerini tutar mı?", "a" => 'Hayır. Bu araç elle dönüşüm ve inceleme içindir. Uygulamada güvenilmeyen metni çıkış anında kullanıldığı bağlama göre kaçışlayın. Blade\'in standart kaçışlı çıktısı HTML metnine yardımcı olur; rastgele JavaScript, CSS veya URL için yeterli değildir.'],
                ["q" => "Latin dışı karakterler kodlanmalı mı?", "a" => "Gerek yok. UTF-8 kodlamayla doğrudan görüntülenirler ve dönüştürmek yalnızca dosya boyutunu şişirir."],
            ],
        ],
    ],

    // ═══════════════════════ طراحی و CSS ═══════════════════════

    "color-converter" => [
        'ru' => [
            'intro' => 'Один и тот же цвет можно записать в HEX, RGB или HSL. Когда нужен более светлый или тёмный оттенок, удобнее всего HSL: достаточно изменить светлоту, а не подбирать новое значение HEX.',
            'steps' => [
                0 => 'Введите цвет в поддерживаемом формате HEX, RGB или HSL либо воспользуйтесь палитрой.',
                1 => 'Значения в остальных форматах появятся сразу.',
                2 => 'Проверьте для доступности контраст с белым и чёрным фоном.',
                3 => 'Скопируйте нужный формат.',
            ],
            'faq' => [
                0 => [
                    'q' => 'К какому контрасту стоит стремиться?',
                    'a' => 'Для уровня AA стандарта WCAG ориентируйтесь на 4.5:1 для обычного и 3:1 для крупного текста. Максимальный контраст чёрного и белого — 21:1.',
                ],
                1 => [
                    'q' => 'Когда лучше использовать HSL?',
                    'a' => 'При построении ряда оттенков или светлой и тёмной темы. В HSL достаточно изменить светлоту, не подбирая новое шестнадцатеричное значение на глаз.',
                ],
                2 => [
                    'q' => 'Что означает восьмизначный HEX-код?',
                    'a' => 'В CSS последние две цифры задают альфа-канал. Окончание 80 соответствует примерно половинной непрозрачности. Инструмент преобразует непрозрачные цвета и не учитывает альфа-канал при подсчёте контраста.',
                ],
            ],
        ],
        'az' => [
            'intro' => 'Eyni rəngi HEX, RGB və ya HSL ilə göstərmək olar. Açıq və ya tünd çalar lazım olduqda HSL daha rahatdır: HEX kodunu təxmin etmək əvəzinə bircə açıqlıq dəyərini dəyişirsiniz.',
            'steps' => [
                0 => 'Dəstəklənən HEX, RGB və ya HSL formatında rəng daxil edin, yaxud rəng seçicisindən istifadə edin.',
                1 => 'Digər formatlardakı dəyərlər dərhal hesablanır.',
                2 => 'Əlçatanlıq üçün ağ və qara fonla kontrast nisbətini yoxlayın.',
                3 => 'Lazım olan formatı kopyalayın.',
            ],
            'faq' => [
                0 => [
                    'q' => 'Hansı kontrast nisbətini hədəf seçmək lazımdır?',
                    'a' => 'WCAG standartının AA səviyyəsi üçün adi mətndə ən azı 4.5:1, iri mətndə isə 3:1 nisbətini hədəfləyin. Qara və ağ ən yüksək kontrastı verir: 21:1.',
                ],
                1 => [
                    'q' => 'HSL hansı hallarda daha uyğundur?',
                    'a' => 'Rəng şkalası, açıq və tünd mövzular hazırlayanda. Açıq-tündlük dəyərini HSL-də dəyişmək HEX kodunu təxminən dəyişməkdən daha aydındır.',
                ],
                2 => [
                    'q' => 'Səkkiz rəqəmli HEX kodu nədir?',
                    'a' => 'CSS-də son iki rəqəm alfa kanalını göstərir. 80 sonluğu təxminən yarım qeyri-şəffaflıq deməkdir. Alət qeyri-şəffaf rəngləri çevirir və kontrast hesablamasında alfa kanalını nəzərə almır.',
                ],
            ],
        ],
        'fr' => [
            'intro' => 'Une même couleur peut s’écrire en HEX, RGB ou HSL. Pour créer une variante plus claire ou plus sombre, HSL est pratique : il suffit de modifier la luminosité au lieu de tâtonner avec le code hexadécimal.',
            'steps' => [
                0 => 'Saisissez une couleur dans un format pris en charge — HEX, RGB ou HSL — ou utilisez le sélecteur de couleur.',
                1 => 'Les valeurs dans les autres formats sont calculées instantanément.',
                2 => 'Pour vérifier l’accessibilité, examinez le rapport de contraste sur fond blanc et sur fond noir.',
                3 => 'Copiez la valeur dans le format voulu.',
            ],
            'faq' => [
                0 => [
                    'q' => 'Quel rapport de contraste viser ?',
                    'a' => 'Pour le niveau AA des WCAG, visez au moins 4.5:1 pour le texte courant et 3:1 pour le texte de grande taille. Le noir et le blanc offrent le contraste maximal, 21:1.',
                ],
                1 => [
                    'q' => 'Dans quels cas utiliser HSL ?',
                    'a' => 'Pour créer une gamme de nuances ou décliner un thème clair et sombre. Modifier la luminosité en HSL est plus prévisible qu’ajuster un code hexadécimal à tâtons.',
                ],
                2 => [
                    'q' => 'Que signifie un code HEX à huit chiffres ?',
                    'a' => 'En CSS, les deux derniers chiffres codent le canal alpha. Le suffixe 80 correspond à une opacité d’environ la moitié. L’outil convertit les couleurs opaques et ne tient pas compte du canal alpha dans le calcul du contraste.',
                ],
            ],
        ],
        'ar' => [
            'intro' => 'يمكن تمثيل اللون نفسه بصيغ HEX أو RGB أو HSL. وتفيد صيغة HSL عند الحاجة إلى درجة أفتح أو أغمق: يكفي تعديل قيمة السطوع بدلًا من تخمين رمز HEX جديد.',
            'steps' => [
                0 => 'أدخل لونًا بإحدى الصيغ المدعومة HEX أو RGB أو HSL، أو استخدم منتقي الألوان.',
                1 => 'تُحسب قيم اللون بالصيغ الأخرى فورًا.',
                2 => 'تحقّق من نسبة التباين أمام الخلفيتين البيضاء والسوداء لمراعاة إمكانية الوصول.',
                3 => 'انسخ القيمة بالصيغة التي تحتاجها.',
            ],
            'faq' => [
                0 => [
                    'q' => 'ما نسبة التباين التي ينبغي استهدافها؟',
                    'a' => 'لتحقيق المستوى AA من WCAG، استهدف نسبة لا تقل عن 4.5:1 للنص العادي و3:1 للنص الكبير. وتبلغ أعلى نسبة تباين، بين الأسود والأبيض، 21:1.',
                ],
                1 => [
                    'q' => 'متى يُفضّل استخدام صيغة HSL؟',
                    'a' => 'عند بناء سلّم لوني أو تصميم نسختين فاتحة وداكنة. فتعديل الإضاءة في HSL يسهل توقّع نتيجته مقارنة بتغيير أرقام رمز HEX بالتخمين.',
                ],
                2 => [
                    'q' => 'ماذا يعني رمز HEX المكوّن من ثماني خانات؟',
                    'a' => 'في CSS تحدّد الخانتان الأخيرتان قناة ألفا. اللاحقة 80 تعني عتامة تقارب النصف. تحوّل الأداة الألوان المعتمة ولا تستخدم قناة ألفا في حساب التباين.',
                ],
            ],
        ],
        "fa" => [
            "intro" => "یک رنگ را می‌توان به شکل هگز، RGB یا HSL نوشت و هر سه دقیقاً همان رنگ‌اند. مزیت HSL این است که برای ساختن حالت روشن‌تر یا تیره‌تر یک رنگ فقط کافی است عدد سوم را تغییر دهید — کاری که با هگز عملاً حدس زدن است.",
            "steps" => [
                'یک رنگ با قالب پشتیبانی‌شدهٔ HEX، ‏RGB یا HSL وارد کنید یا از انتخابگر رنگ استفاده کنید.',
                "سه قالب دیگر بلافاصله محاسبه می‌شوند.",
                "نسبت کنتراست با سفید و مشکی را برای بررسی دسترس‌پذیری ببینید.",
                "قالب مورد نیاز خود را کپی کنید.",
            ],
            "faq" => [
                ["q" => "نسبت کنتراست چقدر باید باشد؟", "a" => 'برای سطح AA استاندارد WCAG، نسبت دست‌کم 4.5:1 برای متن معمولی و 3:1 برای متن درشت را در نظر بگیرید. سیاه و سفید بیشترین نسبت کنتراست، یعنی 21:1، را دارند.'],
                ["q" => "چه وقت از HSL استفاده کنم؟", "a" => "وقتی می‌خواهید طیفی از یک رنگ بسازید یا تم روشن و تیره طراحی کنید. تغییر روشنایی در HSL قابل‌پیش‌بینی است، بر خلاف دستکاری هگز."],
                ["q" => "هگز هشت‌رقمی چیست؟", "a" => 'در CSS دو رقم پایانی کانال آلفا را مشخص می‌کنند. پسوند 80 یعنی حدود نصف کدری. این ابزار رنگ‌های مات را تبدیل می‌کند و آلفا را در محاسبهٔ کنتراست لحاظ نمی‌کند.'],
            ],
        ],
        "en" => [
            "intro" => "The same colour can be written as hex, RGB or HSL and all three are identical. HSL earns its keep when you need a lighter or darker variant: you change one number, whereas with hex you are essentially guessing.",
            "steps" => [
                'Enter a supported HEX, RGB or HSL colour, or use the colour picker.',
                "The other formats are computed instantly.",
                "Check the contrast ratio against white and black for accessibility.",
                "Copy whichever format you need.",
            ],
            "faq" => [
                ["q" => "What contrast ratio should I aim for?", "a" => 'For WCAG Level AA, aim for at least 4.5:1 for normal text and 3:1 for large text. Black and white give the highest contrast, 21:1.'],
                ["q" => "When should I use HSL?", "a" => "When building a colour scale or light and dark themes. Adjusting lightness in HSL is predictable, unlike nudging hex values."],
                ["q" => "What is an eight-digit hex code?", "a" => 'In CSS, the last two digits encode alpha. A suffix of 80 is about half opacity. This tool converts opaque colours and does not apply alpha to the contrast calculation.'],
            ],
        ],
        "tr" => [
            "intro" => "Aynı renk hex, RGB veya HSL olarak yazılabilir ve üçü de aynıdır. HSL bir rengin açık ya da koyu varyantını üretirken değerini kanıtlar: tek bir sayıyı değiştirirsiniz, oysa hex ile aslında tahmin yürütüyorsunuzdur.",
            "steps" => [
                'Desteklenen HEX, RGB veya HSL biçiminde bir renk girin ya da renk seçiciyi kullanın.',
                "Diğer biçimler anında hesaplanır.",
                "Erişilebilirlik için beyaz ve siyaha karşı kontrast oranını kontrol edin.",
                "İhtiyacınız olan biçimi kopyalayın.",
            ],
            "faq" => [
                ["q" => "Hangi kontrast oranını hedeflemeliyim?", "a" => 'WCAG AA düzeyinde normal metin için en az 4.5:1, büyük metin için 3:1 oranını hedefleyin. Siyah ile beyaz, 21:1 ile en yüksek kontrastı verir.'],
                ["q" => "HSL'yi ne zaman kullanmalıyım?", "a" => "Bir renk skalası veya açık ve koyu tema kurarken. HSL'de açıklık ayarlamak öngörülebilirdir, hex değerlerini kurcalamak değil."],
                ["q" => "Sekiz haneli hex kodu nedir?", "a" => 'CSS\'te son iki basamak alfa kanalını belirtir. 80 son eki yaklaşık yarı opaklık demektir. Bu araç opak renkleri dönüştürür ve kontrastı hesaplarken alfa kanalını kullanmaz.'],
            ],
        ],
    ],

    "gradient-generator" => [
        'ru' => [
            'intro' => 'CSS-градиент рисуется без отдельного файла: он не требует дополнительного сетевого запроса и не размывается при увеличении. Инструмент показывает результат на лету и выдаёт код для таблицы стилей.',
            'steps' => [
                0 => 'Выберите начальный и конечный цвета. При необходимости включите третий цвет.',
                1 => 'Выберите линейный или радиальный градиент. Для линейного задайте угол.',
                2 => 'Следите за предварительным просмотром или попробуйте случайные сочетания с помощью кнопки.',
                3 => 'Скопируйте полученный CSS.',
            ],
            'faq' => [
                0 => [
                    'q' => 'Линейный или радиальный?',
                    'a' => 'Линейные градиенты обычно используют для фона секций и кнопок. Радиальные подходят, когда свет словно расходится из центра, например для свечения за главным элементом страницы.',
                ],
                1 => [
                    'q' => 'Почему середина градиента кажется серой и тусклой?',
                    'a' => 'При переходе между далеко расположенными оттенками промежуточный цвет иногда оказывается серым. Выберите более близкие оттенки или добавьте промежуточный цвет.',
                ],
                2 => [
                    'q' => 'Какие браузеры это поддерживают?',
                    'a' => 'Современные браузеры обычно поддерживают линейные и радиальные CSS-градиенты без префиксов. Если целевой среде нужен запасной вариант, сначала задайте однотонный фон.',
                ],
            ],
        ],
        'az' => [
            'intro' => 'CSS qradiyenti şəkil faylı olmadan çəkilir: əlavə şəbəkə sorğusu göndərilmir və böyüdüləndə bulanıqlaşmır. Alət canlı önizləmə və üslub faylına köçürə biləcəyiniz kod verir.',
            'steps' => [
                0 => 'Başlanğıc və son rəngləri seçin. Lazımdırsa, üçüncü rəng dayanacağını aktiv edin.',
                1 => 'Xətti və ya radial qradiyent seçin. Xətti qradiyent üçün bucağı tənzimləyin.',
                2 => 'Canlı önizləməyə baxın və ya təsadüfi düyməsi ilə yeni rəng birləşmələri sınayın.',
                3 => 'Yaradılmış CSS kodunu kopyalayın.',
            ],
            'faq' => [
                0 => [
                    'q' => 'Xətti, yoxsa radial?',
                    'a' => 'Xətti qradiyent bölmə fonları və düymələr üçün çox işlənir. İşıq bir nöqtədən yayılmalıdırsa, məsələn səhifənin əsas elementi arxasında parıltı yaratmaq üçün, radial qradiyent daha uyğundur.',
                ],
                1 => [
                    'q' => 'Qradiyentin ortası niyə boz və solğun görünür?',
                    'a' => 'Rəng dairəsində bir-birindən uzaq çalarlar arasındakı keçid bozdan keçə bilər. Daha yaxın çalarlar seçin və ya aralıq rəng əlavə edin.',
                ],
                2 => [
                    'q' => 'Brauzerlər bunu nə dərəcədə dəstəkləyir?',
                    'a' => 'Müasir brauzerlər prefikssiz xətti və radial CSS qradiyentlərini geniş dəstəkləyir. Hədəf mühitdə ehtiyat görünüş lazımdırsa, əvvəlcə düz fon rəngi təyin edin.',
                ],
            ],
        ],
        'fr' => [
            'intro' => 'Un dégradé CSS s’affiche sans fichier image : il ne déclenche pas de requête réseau supplémentaire et reste net lors d’un agrandissement. Cet outil fournit un aperçu en direct et du code à coller dans votre feuille de style.',
            'steps' => [
                0 => 'Choisissez les couleurs de départ et d’arrivée, puis activez le troisième point de couleur si nécessaire.',
                1 => 'Choisissez un dégradé linéaire ou radial. Pour le premier, réglez aussi l’angle.',
                2 => 'Observez l’aperçu en direct ou utilisez le bouton aléatoire pour essayer d’autres associations.',
                3 => 'Copiez le CSS généré.',
            ],
            'faq' => [
                0 => [
                    'q' => 'Linéaire ou radial ?',
                    'a' => 'Le linéaire convient aux fonds de section et aux boutons. Le radial rend bien une lumière qui part d’un point, comme un halo derrière l’élément principal d’une page.',
                ],
                1 => [
                    'q' => 'Pourquoi le milieu de mon dégradé devient-il gris et terne ?',
                    'a' => 'La transition entre des teintes très éloignées sur le cercle chromatique peut passer par le gris. Rapprochez les teintes ou ajoutez une couleur intermédiaire.',
                ],
                2 => [
                    'q' => 'Les navigateurs prennent-ils ces dégradés en charge ?',
                    'a' => 'Les navigateurs modernes prennent largement en charge les dégradés CSS linéaires et radiaux sans préfixe. Si l’environnement visé exige une solution de repli, définissez d’abord une couleur de fond unie.',
                ],
            ],
        ],
        'ar' => [
            'intro' => 'يُعرض تدرّج CSS دون ملف صورة، فلا يتطلّب طلبًا إضافيًا إلى الشبكة ولا يفقد وضوحه عند تكبيره. توفّر الأداة معاينة مباشرة وشيفرة جاهزة للصقها في ورقة الأنماط.',
            'steps' => [
                0 => 'اختر لوني البداية والنهاية، وفعّل نقطة اللون الثالثة عند الحاجة.',
                1 => 'حدّد نوع التدرّج، خطيًا أو شعاعيًا، واضبط الزاوية إذا اخترت التدرّج الخطي.',
                2 => 'تابع المعاينة المباشرة، أو اضغط زر الاختيار العشوائي لتجربة توليفات جديدة.',
                3 => 'انسخ شيفرة CSS الناتجة.',
            ],
            'faq' => [
                0 => [
                    'q' => 'أيهما أختار، الخطي أم الشعاعي؟',
                    'a' => 'يشيع استخدام الخطي في خلفيات الأقسام والأزرار. أما الشعاعي فيناسب الإضاءة المنبعثة من نقطة، مثل هالة خلف العنصر الرئيسي في الصفحة.',
                ],
                1 => [
                    'q' => 'لماذا يبدو وسط التدرّج رماديًا وباهتًا؟',
                    'a' => 'قد تمرّ الألوان المتباعدة على عجلة الألوان بالرمادي أثناء الانتقال بينها. جرّب درجات أقرب أو أضف لونًا في المنتصف.',
                ],
                2 => [
                    'q' => 'ما مدى دعم المتصفّحات للتدرّجات؟',
                    'a' => 'تدعم المتصفّحات الحديثة تدرّجات CSS الخطية والشعاعية على نطاق واسع دون بادئات. عيّن لون خلفية موحّدًا أولًا إذا كانت البيئة المستهدفة تحتاج إلى بديل.',
                ],
            ],
        ],
        "fa" => [
            "intro" => "گرادیان CSS بدون هیچ تصویری اجرا می‌شود، یعنی نه درخواست شبکه‌ای اضافه می‌کند نه با بزرگ‌نمایی کیفیتش افت می‌کند. این ابزار پیش‌نمایش زنده می‌دهد و کد آماده‌ی چسباندن در شیوه‌نامه‌ی شما تولید می‌کند.",
            "steps" => [
                "رنگ‌های شروع و پایان را انتخاب کنید؛ در صورت نیاز رنگ سوم را هم فعال کنید.",
                "نوع گرادیان را خطی یا شعاعی بگذارید و برای حالت خطی زاویه را تنظیم کنید.",
                "پیش‌نمایش زنده را ببینید، یا با دکمه‌ی تصادفی ترکیب‌های تازه را مرور کنید.",
                "کد CSS تولیدشده را کپی کنید.",
            ],
            "faq" => [
                ["q" => "گرادیان خطی بهتر است یا شعاعی؟", "a" => "خطی برای پس‌زمینه‌ی بخش‌ها و دکمه‌ها متداول‌تر است. شعاعی وقتی خوب است که بخواهید نور از یک نقطه بتابد، مثل هاله‌ی پشت یک عنصر شاخص."],
                ["q" => "چرا گرادیان من وسطش خاکستری و کدر می‌شود؟", "a" => "این اتفاق وقتی می‌افتد که دو رنگ روی چرخه‌ی رنگی از هم دور باشند و مسیر میانی از خاکستری بگذرد. رنگ‌های نزدیک‌تر یا افزودن یک رنگ میانی مشکل را حل می‌کند."],
                ["q" => "پشتیبانی مرورگرها چطور است؟", "a" => 'گرادیان‌های خطی و شعاعی CSS بدون پیشوند در مرورگرهای مدرن به‌خوبی پشتیبانی می‌شوند. اگر محیط هدف به حالت جایگزین نیاز دارد، ابتدا یک رنگ پس‌زمینهٔ یکدست تعیین کنید.'],
            ],
        ],
        "en" => [
            "intro" => "A CSS gradient renders without any image file, so it adds no network request and never softens when scaled up. This tool gives you a live preview and produces code ready to paste into your stylesheet.",
            "steps" => [
                "Pick your start and end colours, and enable the third stop if you need one.",
                "Set the gradient type to linear or radial, and adjust the angle for linear.",
                "Watch the live preview, or hit the random button to browse fresh combinations.",
                "Copy the generated CSS.",
            ],
            "faq" => [
                ["q" => "Linear or radial?", "a" => "Linear is the common choice for section backgrounds and buttons. Radial suits cases where light should emanate from a point, such as a glow behind a hero element."],
                ["q" => "Why does my gradient go grey and muddy in the middle?", "a" => "That happens when the two colours sit far apart on the colour wheel and the path between them passes through grey. Closer hues, or adding a midpoint colour, fixes it."],
                ["q" => "What is browser support like?", "a" => 'Unprefixed linear and radial CSS gradients are widely supported in modern browsers. Set a solid background colour first if your target environment requires a fallback.'],
            ],
        ],
        "tr" => [
            "intro" => "CSS gradyanı hiçbir görsel dosyası olmadan çizilir, yani ek ağ isteği getirmez ve büyütüldüğünde bulanıklaşmaz. Bu araç canlı önizleme verir ve stil sayfanıza yapıştırmaya hazır kod üretir.",
            "steps" => [
                "Başlangıç ve bitiş renklerinizi seçin, gerekiyorsa üçüncü durağı da etkinleştirin.",
                "Gradyan türünü doğrusal veya dairesel yapın, doğrusal için açıyı ayarlayın.",
                "Canlı önizlemeyi izleyin veya rastgele düğmesiyle yeni birleşimlere göz atın.",
                "Üretilen CSS kodunu kopyalayın.",
            ],
            "faq" => [
                ["q" => "Doğrusal mı dairesel mi?", "a" => "Bölüm arka planları ve düğmeler için yaygın seçim doğrusaldır. Dairesel, ışığın bir noktadan yayılması gereken durumlara uyar, örneğin öne çıkan bir öğenin arkasındaki parlama."],
                ["q" => "Gradyanım ortada neden grileşip donuklaşıyor?", "a" => "İki renk renk çemberinde birbirinden uzaksa ve aradaki yol griden geçiyorsa olur. Daha yakın tonlar veya bir ara renk eklemek sorunu çözer."],
                ["q" => "Tarayıcı desteği nasıl?", "a" => 'Öneksiz doğrusal ve radyal CSS gradyanları modern tarayıcılarda yaygın olarak desteklenir. Hedef ortamda yedek görünüm gerekiyorsa önce düz bir arka plan rengi tanımlayın.'],
            ],
        ],
    ],

    "box-shadow" => [
        'ru' => [
            'intro' => 'Мягкая тень придаёт элементу объём. Здесь можно предварительно просмотреть одну тень, а если нужно несколько слоёв, перечислите полученные значения через запятую в таблице стилей.',
            'steps' => [
                0 => 'Укажите горизонтальное и вертикальное смещение. Если свет падает сверху, обычно хватает смещения по вертикали.',
                1 => 'Настройте размытие и размер тени, пока она не станет достаточно мягкой.',
                2 => 'Выберите цвет и непрозрачность. Более прозрачная тень обычно выглядит естественнее.',
                3 => 'Скопируйте CSS.',
            ],
            'faq' => [
                0 => [
                    'q' => 'Как сделать тень естественной?',
                    'a' => 'Уменьшите непрозрачность примерно до десяти–двадцати процентов и задайте заметное размытие. Совсем непрозрачная чёрная тень обычно смотрится искусственно.',
                ],
                1 => [
                    'q' => 'Для чего нужна внутренняя тень?',
                    'a' => 'Она имитирует углубление, например для поля ввода или нажатой кнопки. Элемент кажется утопленным, а не приподнятым над страницей.',
                ],
                2 => [
                    'q' => 'Влияют ли тени на производительность?',
                    'a' => 'Несколько теней обычно не проблема. Но очень большое размытие у множества анимированных элементов может снизить частоту кадров на слабых устройствах.',
                ],
            ],
        ],
        'az' => [
            'intro' => 'Yumşaq kölgə dərinlik hissi yarada bilər. Alət bir kölgənin önizləməsini göstərir; bir neçə kölgəni üst-üstə vermək üçün yaradılan dəyərləri üslub faylında vergüllə ayırın.',
            'steps' => [
                0 => 'Üfüqi və şaquli sürüşməni təyin edin. İşıq yuxarıdan düşürsə, adətən yalnız şaquli dəyər kifayətdir.',
                1 => 'Kölgə istədiyiniz qədər yumşaq görünənədək bulanıqlığı və yayılmanı tənzimləyin.',
                2 => 'Kölgənin rəngini və qeyri-şəffaflığını seçin. Daha şəffaf kölgə çox vaxt daha təbii görünür.',
                3 => 'CSS kodunu kopyalayın.',
            ],
            'faq' => [
                0 => [
                    'q' => 'Kölgəni necə təbii göstərmək olar?',
                    'a' => 'Qeyri-şəffaflığı təxminən on–iyirmi faiz səviyyəsində saxlayın və kifayət qədər bulanıqlıq verin. Tam qeyri-şəffaf qara kölgə çox vaxt süni görünür.',
                ],
                1 => [
                    'q' => 'Daxili kölgə nə üçündür?',
                    'a' => 'Daxilə çökmə hissi yaradır, məsələn giriş sahəsində və ya basılmış düymədə. Element yuxarı qalxmış deyil, səhifənin içinə yerləşmiş kimi görünür.',
                ],
                2 => [
                    'q' => 'Kölgələr performansa təsir edirmi?',
                    'a' => 'Bir neçə kölgə problem yaratmır. Lakin çoxsaylı animasiyalı elementlərdə böyük bulanıqlıq radiusu zəif cihazlarda kadr tezliyini azalda bilər.',
                ],
            ],
        ],
        'fr' => [
            'intro' => 'Une ombre douce donne une impression de profondeur. L’outil affiche l’aperçu d’une seule ombre. Pour en superposer plusieurs, séparez les valeurs générées par des virgules dans votre feuille de style.',
            'steps' => [
                0 => 'Réglez les décalages horizontal et vertical. Pour une lumière venant du dessus, un décalage vertical suffit généralement.',
                1 => 'Modifiez le flou et l’étalement jusqu’à obtenir une ombre assez douce.',
                2 => 'Choisissez la couleur et l’opacité. Une ombre plus transparente paraît souvent plus naturelle.',
                3 => 'Copiez le CSS.',
            ],
            'faq' => [
                0 => [
                    'q' => 'Comment donner à une ombre un aspect naturel ?',
                    'a' => 'Gardez une faible opacité, d’environ dix à vingt pour cent, et un flou assez prononcé. Une ombre noire totalement opaque paraît presque toujours artificielle.',
                ],
                1 => [
                    'q' => 'À quoi sert une ombre interne ?',
                    'a' => 'Elle donne un effet de creux, par exemple à un champ de saisie ou à un bouton enfoncé. L’élément paraît rentrer dans la page au lieu de se détacher en relief.',
                ],
                2 => [
                    'q' => 'Les ombres ont-elles un impact sur les performances ?',
                    'a' => 'Quelques ombres ne posent généralement pas de problème. Des rayons de flou très grands sur des dizaines d’éléments animés peuvent toutefois faire chuter la fréquence d’images sur les appareils modestes.',
                ],
            ],
        ],
        'ar' => [
            'intro' => 'يمنح الظل الناعم العنصر إحساسًا بالعمق. تعرض الأداة معاينة ظل واحد؛ ولتراكب عدة ظلال، افصل القيم الناتجة بفواصل في ورقة الأنماط.',
            'steps' => [
                0 => 'اضبط الإزاحتين الأفقية والرأسية. غالبًا تكفي الإزاحة الرأسية لأن الإضاءة تأتي من الأعلى.',
                1 => 'اضبط التمويه والانتشار إلى أن تحصل على النعومة المطلوبة.',
                2 => 'اختر لون الظل ودرجة عتامته؛ فالعتامة الأقل تبدو عادةً أكثر طبيعية.',
                3 => 'انسخ شيفرة CSS.',
            ],
            'faq' => [
                0 => [
                    'q' => 'كيف أجعل الظل يبدو طبيعيًا؟',
                    'a' => 'اجعل العتامة منخفضة، نحو عشرة إلى عشرين في المئة، وزد التمويه. فالظل الأسود المعتم تمامًا يبدو مصطنعًا في الغالب.',
                ],
                1 => [
                    'q' => 'فيمَ يفيد الظل الداخلي؟',
                    'a' => 'تعطي إحساسًا بانخفاض العنصر، كما في حقل إدخال أو زر مضغوط. فيبدو العنصر غائرًا داخل الصفحة بدلًا من أن يكون بارزًا فوقها.',
                ],
                2 => [
                    'q' => 'هل تؤثّر الظلال في الأداء؟',
                    'a' => 'لا تشكّل بضعة ظلال مشكلة عادةً. لكن نطاقات التمويه الكبيرة جدًا على عشرات العناصر المتحرّكة قد تخفّض معدّل الإطارات على الأجهزة الأضعف.',
                ],
            ],
        ],
        "fa" => [
            "intro" => 'سایهٔ ملایم به عنصر عمق می‌دهد. این ابزار پیش‌نمایش یک سایه را نشان می‌دهد؛ برای لایه‌بندی چند سایه، مقدارهای تولیدشده را با ویرگول در شیوه‌نامه کنار هم قرار دهید.',
            "steps" => [
                "جابه‌جایی افقی و عمودی را تنظیم کنید؛ معمولاً فقط عمودی مقدار می‌گیرد چون نور از بالا می‌تابد.",
                "میزان محو‌شدگی و گسترش را تغییر دهید تا نرمی دلخواه به دست آید.",
                "رنگ و شفافیت سایه را انتخاب کنید؛ شفافیت پایین طبیعی‌تر است.",
                "کد CSS را کپی کنید.",
            ],
            "faq" => [
                ["q" => "چطور سایه‌ی طبیعی‌تری بسازم؟", "a" => "شفافیت را پایین نگه دارید، حدود ده تا بیست درصد، و محو‌شدگی را زیاد. سایه‌ی سیاه صددرصد تقریباً همیشه مصنوعی به نظر می‌رسد."],
                ["q" => "سایه‌ی داخلی به چه درد می‌خورد؟", "a" => "برای فرورفتگی؛ مثلاً کادر ورودی یا دکمه‌ی فشرده‌شده. حس می‌دهد که عنصر داخل صفحه فرو رفته نه بیرون آمده."],
                ["q" => "سایه روی کارایی اثر می‌گذارد؟", "a" => "تعداد کم مشکلی ندارد. اما سایه‌های بسیار محو روی ده‌ها عنصر متحرک می‌تواند در دستگاه‌های ضعیف باعث افت نرمی انیمیشن شود."],
            ],
        ],
        "en" => [
            "intro" => 'A soft shadow can suggest depth. This tool previews one shadow; if you want to layer several, combine the generated values with commas in your stylesheet.',
            "steps" => [
                "Set the horizontal and vertical offset; usually only vertical gets a value, since light comes from above.",
                "Adjust blur and spread until the softness looks right.",
                "Choose the shadow colour and opacity — lower opacity reads as more natural.",
                "Copy the CSS.",
            ],
            "faq" => [
                ["q" => "How do I make a shadow look natural?", "a" => "Keep opacity low, around ten to twenty percent, and blur generous. A fully opaque black shadow almost always looks artificial."],
                ["q" => "What is an inset shadow for?", "a" => "Depressions — an input field or a pressed button. It makes the element read as recessed into the page rather than raised above it."],
                ["q" => "Do shadows affect performance?", "a" => "A handful is fine. Very large blur radii across dozens of animated elements can cost frame rate on weaker devices."],
            ],
        ],
        "tr" => [
            "intro" => 'Yumuşak bir gölge derinlik hissi verir. Bu araç tek gölgenin önizlemesini gösterir; birkaç gölgeyi katmanlamak için üretilen değerleri stil dosyanızda virgülle ayırın.',
            "steps" => [
                "Yatay ve dikey kaymayı ayarlayın; ışık yukarıdan geldiği için genelde yalnızca dikey değer alır.",
                "Yumuşaklık doğru görünene kadar bulanıklık ve yayılmayı ayarlayın.",
                "Gölge rengini ve opaklığını seçin — düşük opaklık daha doğal okunur.",
                "CSS kodunu kopyalayın.",
            ],
            "faq" => [
                ["q" => "Gölgeyi nasıl doğal gösteririm?", "a" => "Opaklığı düşük tutun, yaklaşık yüzde on ile yirmi arası, bulanıklığı cömert bırakın. Tam opak siyah gölge neredeyse her zaman yapay görünür."],
                ["q" => "İç gölge ne işe yarar?", "a" => "Çöküntüler için — bir giriş alanı veya basılı düğme. Öğenin sayfadan yükselmiş değil içine gömülmüş okunmasını sağlar."],
                ["q" => "Gölgeler performansı etkiler mi?", "a" => "Birkaç tanesi sorun değil. Onlarca hareketli öğede çok büyük bulanıklık yarıçapları zayıf cihazlarda kare hızına mal olabilir."],
            ],
        ],
    ],

    // ═══════════════════════ تبدیل و محاسبه ═══════════════════════

    "jalali-converter" => [
        'ru' => [
            'intro' => 'Преобразуйте дату рождения или другую гражданскую дату между иранским солнечным календарём (Джалали) и григорианским. Укажите год, месяц и день: инструмент покажет эквивалентную дату и день недели. Расчёт выполняется в браузере по таблице високосных лет; лунный календарь хиджры не поддерживается.',
            'steps' => [
                'Введите год, месяц и день в поля одного из двух календарей.',
                'После ввода допустимой даты эквивалент появится в другом календаре.',
                'Проверьте обе даты и день недели в результате.',
                'Нажмите «Сегодня», чтобы вернуться к текущей местной дате.',
            ],
            'faq' => [
                ['q' => 'Как преобразовать дату рождения из иранского календаря?', 'a' => 'Введите год, месяц и день рождения по солнечной хиджре. Например, 1 фарвардина 1403 года соответствует 20 марта 2024 года (среда). Для официального документа сверьте дату с записью в нём.'],
                ['q' => 'Как учитываются високосные годы и недопустимые даты?', 'a' => 'Алгоритм использует таблицу високосных лет Джалали. Ошибочные даты, например 29 февраля невисокосного года, отклоняются, а не переносятся на следующий месяц.'],
                ['q' => 'Какой диапазон дат поддерживается?', 'a' => 'Годы с 1 по 1700 по Джалали и соответствующие даты григорианских лет 622–2322. Для исторических и будущих официальных дат учитывайте ограничения календарной модели.'],
                ['q' => 'Влияет ли часовой пояс на расчёт?', 'a' => 'Введённая гражданская дата не меняется в зависимости от часового пояса. Только кнопка «Сегодня» использует местную дату браузера.'],
            ],
        ],
        'az' => [
            'intro' => 'Doğum tarixini və ya digər mülki tarixi İranın günəş (hicri-şəmsi, Cəlali) təqvimi ilə Qriqorian təqvimi arasında çevirin. İl, ay və günü daxil edin: alət qarşılığı və həftənin gününü göstərəcək. Hesablama uzun illər cədvəli əsasında brauzerdə aparılır; hicri-qəməri təqvimi dəstəklənmir.',
            'steps' => [
                'İki təqvimdən birində il, ay və günü daxil edin.',
                'Düzgün tarix daxil etdikdə digər təqvimdə qarşılığı görünür.',
                'Nəticədə hər iki tarixi və həftənin gününü yoxlayın.',
                'Yerli cari tarixə qayıtmaq üçün «Bu gün» düyməsini basın.',
            ],
            'faq' => [
                ['q' => 'İran təqvimindəki doğum tarixini necə çevirim?', 'a' => 'Doğum ilini, ayını və gününü hicri-şəmsi təqvimi ilə daxil edin. Məsələn, 1 Fərvərdin 1403 tarixi 20 mart 2024-cü ilə (çərşənbə) uyğundur. Rəsmi sənədlər üçün tarixi sənəddəki qeydlə tutuşdurun.'],
                ['q' => 'Uzun illər və səhv tarixlər necə yoxlanılır?', 'a' => 'Alqoritm Cəlali təqviminin uzun illər cədvəlindən istifadə edir. Uzun olmayan ildə 29 fevral kimi etibarsız tarixlər növbəti aya keçirilmədən rədd edilir.'],
                ['q' => 'Hansı tarix aralığı dəstəklənir?', 'a' => 'Cəlali təqvimində 1–1700-cü illər və Qriqorian təqvimində 622–2322-ci illərin uyğun tarixləri. Tarixi və gələcək rəsmi tarixlər üçün təqvim modelinin məhdudiyyətlərini nəzərə alın.'],
                ['q' => 'Saat qurşağı nəticəyə təsir edirmi?', 'a' => 'Daxil edilən mülki tarix saat qurşağından asılı deyil. Yalnız «Bu gün» düyməsi brauzerin yerli tarixindən istifadə edir.'],
            ],
        ],
        'fr' => [
            'intro' => 'Convertissez une date de naissance ou une autre date civile entre le calendrier solaire iranien (Jalali) et le calendrier grégorien. Renseignez l’année, le mois et le jour pour voir la date équivalente et le jour de la semaine. Le calcul utilise une table d’années bissextiles dans le navigateur ; le calendrier hégirien lunaire n’est pas pris en charge.',
            'steps' => [
                'Saisissez l’année, le mois et le jour dans l’un des deux calendriers.',
                'Une fois la date valide, son équivalent apparaît dans l’autre calendrier.',
                'Vérifiez les deux dates et le jour de la semaine affichés.',
                'Cliquez sur « Aujourd’hui » pour retrouver la date locale actuelle.',
            ],
            'faq' => [
                ['q' => 'Comment convertir une date de naissance iranienne ?', 'a' => 'Saisissez l’année, le mois et le jour de naissance dans le calendrier solaire iranien. Par exemple, le 1er farvardin 1403 correspond au mercredi 20 mars 2024. Pour un document officiel, vérifiez la date auprès de la référence administrative.'],
                ['q' => 'Comment sont traitées les années bissextiles et les dates invalides ?', 'a' => 'L’algorithme utilise la table des années bissextiles jalali. Une date invalide, comme le 29 février d’une année non bissextile, est refusée au lieu d’être reportée au mois suivant.'],
                ['q' => 'Quelle plage de dates est prise en charge ?', 'a' => 'Les années jalali 1 à 1700 et les dates grégoriennes correspondantes des années 622 à 2322. Tenez compte des limites du modèle calendaire pour les dates officielles historiques ou futures.'],
                ['q' => 'Le fuseau horaire influence-t-il la conversion ?', 'a' => 'Une date civile saisie ne dépend pas du fuseau horaire. Seul le bouton « Aujourd’hui » utilise la date locale du navigateur.'],
            ],
        ],
        'ar' => [
            'intro' => 'حوّل تاريخ الميلاد أو أي تاريخ مدني بين التقويم الإيراني الهجري الشمسي (الجلالي) والتقويم الميلادي. أدخل السنة والشهر واليوم لعرض التاريخ المقابل ويوم الأسبوع. تُجرى الحسابات داخل المتصفح باستخدام جدول السنوات الكبيسة، ولا تدعم الأداة التقويم الهجري القمري.',
            'steps' => [
                'أدخل السنة والشهر واليوم في أحد التقويمين.',
                'عند إدخال تاريخ صحيح يظهر التاريخ المقابل تلقائيًا.',
                'تحقّق من التاريخين ويوم الأسبوع الظاهر في النتيجة.',
                'اضغط «اليوم» للعودة إلى التاريخ المحلي الحالي.',
            ],
            'faq' => [
                ['q' => 'كيف أحوّل تاريخ الميلاد الهجري الشمسي إلى الميلادي؟', 'a' => 'أدخل سنة الميلاد وشهره ويومه حسب التقويم الإيراني الشمسي. على سبيل المثال، يوافق 1 فروردين 1403 يوم الأربعاء 20 مارس 2024. وللوثائق الرسمية تحقّق من التاريخ لدى الجهة المختصة.'],
                ['q' => 'كيف تتحقق الأداة من السنوات الكبيسة والتواريخ غير الصحيحة؟', 'a' => 'تعتمد الخوارزمية على جدول سنوات التقويم الجلالي الكبيسة. وترفض التواريخ غير الصحيحة مثل 29 فبراير في سنة غير كبيسة بدلاً من ترحيلها إلى الشهر التالي.'],
                ['q' => 'ما نطاق التواريخ المدعوم؟', 'a' => 'السنوات الجلالية من 1 إلى 1700 وما يقابلها من تواريخ ميلادية ضمن الأعوام 622 إلى 2322. راعِ حدود النموذج التقويمي عند استخدام تواريخ رسمية تاريخية أو مستقبلية.'],
                ['q' => 'هل تؤثر المنطقة الزمنية في التحويل؟', 'a' => 'لا يعتمد التاريخ المدني الذي تدخله على المنطقة الزمنية. زر «اليوم» فقط يستخدم التاريخ المحلي في المتصفح.'],
            ],
        ],
        "fa" => [
            "intro" => 'برای تبدیل تاریخ تولد به میلادی، تاریخ مدارک یا هر تاریخ دیگر، کافی است سال، ماه و روز را در یکی از دو تقویم وارد کنید. معادل تاریخ در تقویم هجری شمسی (جلالی) یا میلادی به‌همراه روز هفته نمایش داده می‌شود. محاسبه در مرورگر و با جدول سال‌های کبیسه انجام می‌شود؛ این ابزار تبدیل تاریخ هجری قمری را انجام نمی‌دهد.',
            "steps" => [
                "سال، ماه و روز را در کادر تاریخ شمسی یا میلادی وارد کنید.",
                "با کامل شدن یک تاریخ معتبر، معادل آن در تقویم مقابل نمایش داده می‌شود.",
                "هر دو تاریخ و روز هفته را در نتیجه بررسی کنید.",
                "برای بازگشت به تاریخ محلی امروز، دکمهٔ امروز را بزنید.",
            ],
            "faq" => [
                ['q' => 'چگونه تاریخ تولد شمسی را به میلادی تبدیل کنم؟', 'a' => 'سال، ماه و روز تولد شمسی را وارد کنید؛ مثلاً ۱ فروردین ۱۴۰۳ برابر با چهارشنبه ۲۰ مارس ۲۰۲۴ است. برای فرم‌های رسمی نتیجه را با مستندات و ضوابط مرجع مربوط تطبیق دهید.'],
                ['q' => 'سال کبیسه و تاریخ نامعتبر چگونه بررسی می‌شوند؟', 'a' => 'الگوریتم از جدول سال‌های کبیسهٔ جلالی استفاده می‌کند. تاریخ نامعتبر مانند ۳۰ اسفند سال غیرکبیسه یا ۲۹ فوریه در سال غیرکبیسه به ماه بعد منتقل نمی‌شود و خطا نمایش داده می‌شود.'],
                ['q' => 'چه بازه‌ای از تاریخ‌ها پشتیبانی می‌شود؟', 'a' => 'سال‌های شمسی ۱ تا ۱۷۰۰ و تاریخ‌های معادل میلادی در سال‌های ۶۲۲ تا ۲۳۲۲. برای تاریخ‌های رسمی تاریخی یا آینده، محدودیت‌های مدل تقویمی و مرجع معتبر را در نظر بگیرید.'],
                ['q' => 'منطقهٔ زمانی روی نتیجه اثر دارد؟', 'a' => 'تاریخ تقویمی واردشده به منطقهٔ زمانی وابسته نیست. تنها دکمهٔ امروز از تاریخ محلی مرورگر استفاده می‌کند.'],
            ],
        ],
        "en" => [
            "intro" => 'Convert a Persian birth date or any civil date between the Solar Hijri (Jalali) and Gregorian calendars. Enter the year, month and day to see the equivalent date and weekday. The calculation uses a tabulated leap-year model in your browser; the lunar Hijri calendar is not supported.',
            "steps" => [
                "Enter the year, month and day in either calendar.",
                "Once the date is valid, its equivalent appears in the other calendar.",
                "Check both dates and the weekday in the result.",
                "Use the Today button to return to the current local date.",
            ],
            "faq" => [
                ['q' => 'How do I convert an Iranian birth date to Gregorian?', 'a' => 'Enter the Solar Hijri year, month and day of birth. For example, 1 Farvardin 1403 corresponds to Wednesday, 20 March 2024. For official forms, verify the date against the relevant documents or authority.'],
                ['q' => 'How are leap years and invalid dates handled?', 'a' => 'The algorithm uses a Jalali leap-year table. Invalid dates such as February 29 in a non-leap year are rejected instead of being silently moved into the next month.'],
                ['q' => 'What date range is supported?', 'a' => 'Jalali years 1–1700 and the corresponding Gregorian dates within years 622–2322. For official historical or future dates, consider the limits of the calendar model and consult an authoritative source.'],
                ['q' => 'Does my time zone affect the conversion?', 'a' => 'An entered civil date is independent of time zone. Only the Today button uses the browser’s local date.'],
            ],
        ],
        "tr" => [
            "intro" => 'Doğum tarihinizi veya başka bir takvim tarihini İran’ın Hicrî Şemsî (Celali) ve Miladi takvimleri arasında çevirin. Yıl, ay ve gün girerek karşılık gelen tarihi ve haftanın gününü görün. Hesaplama tarayıcınızda artık yıl tablosuyla yapılır; Hicrî Kamerî takvim desteklenmez.',
            "steps" => [
                "İki takvimden birine yıl, ay ve günü girin.",
                "Geçerli tarih tamamlanınca diğer takvimdeki karşılığı görünür.",
                "Sonuçtaki iki tarihi ve haftanın gününü kontrol edin.",
                "Bugün düğmesiyle yerel güncel tarihe dönün.",
            ],
            "faq" => [
                ['q' => 'İran takvimindeki doğum tarihini Miladi tarihe nasıl çeviririm?', 'a' => 'Hicrî Şemsî doğum yılını, ayını ve gününü girin. Örneğin 1 Ferverdin 1403, 20 Mart 2024 Çarşamba gününe karşılık gelir. Resmî belgeler için ilgili kayıt ve yetkili kaynağı kontrol edin.'],
                ['q' => 'Artık yıllar ve geçersiz tarihler nasıl ele alınır?', 'a' => 'Algoritma Celali artık yıl tablosunu kullanır. Artık olmayan bir yıldaki 29 Şubat gibi hatalı tarihler sonraki aya kaydırılmadan reddedilir.'],
                ['q' => 'Hangi tarih aralığı destekleniyor?', 'a' => 'Celali 1–1700 yılları ve Miladi 622–2322 yıllarındaki karşılık gelen tarihler. Tarihî veya gelecekteki resmî tarihler için takvim modelinin sınırlarını göz önünde bulundurun.'],
                ['q' => 'Saat dilimi dönüşümü etkiler mi?', 'a' => 'Girilen takvim tarihi saat diliminden bağımsızdır. Yalnızca Bugün düğmesi tarayıcının yerel tarihini kullanır.'],
            ],
        ],
    ],

    "timestamp-converter" => [
        'ru' => [
            'intro' => 'Меткой времени Unix называют время в секундах от 1 января 1970 года, UTC. Инструмент преобразует метку в понятную дату и обратно, показывая время в UTC и в местном часовом поясе.',
            'steps' => [
                0 => 'Введите метку времени. Инструмент определит единицу по длине числа, но при желании можно явно указать миллисекунды.',
                1 => 'Просмотрите результат в UTC, в местном времени, в формате ISO 8601 и относительно текущего момента.',
                2 => 'Для обратного преобразования укажите дату и время в своём часовом поясе.',
                3 => 'Нажмите «Сейчас», чтобы получить метку текущего момента.',
            ],
            'faq' => [
                0 => [
                    'q' => 'Как понять, число в секундах или миллисекундах?',
                    'a' => 'Современные метки содержат десять цифр в секундах и тринадцать в миллисекундах. JavaScript выдаёт миллисекунды, а PHP и большинство баз данных — секунды. Если их перепутать, значение изменится в тысячу раз.',
                ],
                1 => [
                    'q' => 'В чём проблема 2038 года?',
                    'a' => 'Там, где метку хранят в знаковом 32-битном целом числе, в январе 2038 года произойдёт переполнение. Системы, которые используют для неё 64 бита, этой проблемы не имеют.',
                ],
                2 => [
                    'q' => 'Зачем хранить время в UTC?',
                    'a' => 'Местный час зависит от часового пояса и перевода часов, в UTC этих сдвигов нет. Храните момент в UTC и преобразуйте его в местное время пользователя при показе.',
                ],
            ],
        ],
        'az' => [
            'intro' => 'Unix vaxt möhürü UTC ilə 1 yanvar 1970 tarixindən keçən vaxtı saniyə ilə göstərir. Alət möhürü oxunaqlı tarixə və əksinə çevirir, nəticəni UTC və yerli vaxtla göstərir.',
            'steps' => [
                0 => 'Vaxt möhürünü daxil edin. Alət rəqəmlərin sayına görə vahidi təxmin edir; istəsəniz, millisaniyəni birbaşa seçin.',
                1 => 'Nəticəyə UTC, yerli vaxt, ISO 8601 və indiki vaxta nəzərən baxın.',
                2 => 'Əks çevirmə üçün yerli saat qurşağınızla tarix və saat daxil edin.',
                3 => 'Cari anı görmək üçün «İndi» düyməsini basın.',
            ],
            'faq' => [
                0 => [
                    'q' => 'Ədədim saniyə ilədir, yoxsa millisaniyə ilə?',
                    'a' => 'Cari möhür saniyə ilə on, millisaniyə ilə on üç rəqəmlidir. JavaScript millisaniyə, PHP və əksər verilənlər bazaları isə saniyə verir. Vahidləri qarışdırsanız, qiymət min dəfə fərqlənər.',
                ],
                1 => [
                    'q' => '2038-ci il problemi nədir?',
                    'a' => 'İşarəli 32 bitlik tam ədəddə saxlanan möhürlər 2038-ci ilin yanvarında tutumu aşır. Möhürü 64 bitlik formatda saxlayan sistemlərdə bu problem yoxdur.',
                ],
                2 => [
                    'q' => 'Vaxtı niyə UTC ilə saxlamaq lazımdır?',
                    'a' => 'Saat qurşaqları və yay vaxtı qaydaları dəyişə bilər; UTC bu dəyişikliklərə bağlı deyil. Anı UTC ilə saxlayın, yalnız göstərərkən istifadəçinin yerli vaxtına çevirin.',
                ],
            ],
        ],
        'fr' => [
            'intro' => 'Un horodatage Unix exprime le temps écoulé, en secondes, depuis le 1 janvier 1970 à minuit UTC. Cet outil convertit l’horodatage en date lisible et inversement, avec un affichage en UTC et en heure locale.',
            'steps' => [
                0 => 'Saisissez un horodatage. L’outil déduit l’unité d’après sa longueur, mais vous pouvez indiquer explicitement qu’il est en millisecondes.',
                1 => 'Consultez le résultat en UTC, en heure locale, au format ISO 8601 et en temps relatif.',
                2 => 'Pour la conversion inverse, saisissez une date et une heure dans votre fuseau local.',
                3 => 'Cliquez sur « Maintenant » pour afficher l’instant présent.',
            ],
            'faq' => [
                0 => [
                    'q' => 'Mon nombre est-il en secondes ou en millisecondes ?',
                    'a' => 'Un horodatage actuel compte dix chiffres en secondes et treize en millisecondes. JavaScript renvoie des millisecondes, alors que PHP et la plupart des bases de données utilisent des secondes ; une confusion multiplie ou divise la valeur par mille.',
                ],
                1 => [
                    'q' => 'Quel est le problème de l’an 2038 ?',
                    'a' => 'Un horodatage stocké sous forme d’entier signé sur 32 bits déborde en janvier 2038. Le stockage sur 64 bits évite ce problème.',
                ],
                2 => [
                    'q' => 'Pourquoi stocker les dates en UTC ?',
                    'a' => 'Les fuseaux et les règles d’heure d’été changent, contrairement à la référence UTC. Stockez l’instant en UTC et convertissez-le à l’heure locale de l’utilisateur à l’affichage.',
                ],
            ],
        ],
        'ar' => [
            'intro' => 'يمثّل الطابع الزمني لنظام Unix الزمن بالثواني منذ 1 يناير 1970 بتوقيت UTC. تحوّل الأداة الطابع إلى تاريخ مقروء وبالعكس، وتعرض النتيجة بالتوقيت المحلي وUTC.',
            'steps' => [
                0 => 'أدخل طابعًا زمنيًا. تستنتج الأداة الوحدة من عدد الخانات، ويمكنك اختيار الملّي ثانية صراحةً.',
                1 => 'اطّلع على النتيجة بتوقيت UTC وبتوقيتك المحلي وبصيغة ISO 8601 وكوقت نسبي.',
                2 => 'للتحويل العكسي، أدخل التاريخ والوقت في منطقتك الزمنية المحلية.',
                3 => 'اضغط «الآن» لعرض الوقت الحالي.',
            ],
            'faq' => [
                0 => [
                    'q' => 'هل الرقم بالثواني أم بالملّي ثانية؟',
                    'a' => 'يكون الطابع الزمني في الوقت الحاضر من عشر خانات بالثواني وثلاث عشرة بالملّي ثانية. تُرجع JavaScript الملّي ثانية، بينما تُرجع PHP ومعظم قواعد البيانات الثواني. والخلط بينهما يغيّر القيمة بمعامل ألف.',
                ],
                1 => [
                    'q' => 'ما مشكلة عام 2038؟',
                    'a' => 'تفيض قيمة الطابع المخزّن في عدد صحيح بإشارة من 32 بت في يناير 2038. لا تنطبق المشكلة على الأنظمة التي تخزّنه في 64 بت.',
                ],
                2 => [
                    'q' => 'لماذا نخزّن الوقت بتوقيت UTC؟',
                    'a' => 'تتغيّر المناطق الزمنية وقواعد التوقيت الصيفي، أمّا مرجع UTC فلا يتغيّر معها. خزّن اللحظة بتوقيت UTC وحوّلها إلى وقت المستخدم المحلي عند العرض.',
                ],
            ],
        ],
        "fa" => [
            "intro" => 'زمان‌مهر یونیکس زمان را بر حسب ثانیه از 1 ژانویهٔ 1970 به وقت UTC بیان می‌کند. ابزار زمان‌مهر را به تاریخ خوانا و برعکس تبدیل می‌کند و نتیجه را به وقت UTC و محلی نشان می‌دهد.',
            "steps" => [
                'زمان‌مهر را وارد کنید. ابزار واحد را از طول عدد حدس می‌زند؛ می‌توانید میلی‌ثانیه را هم مستقیماً انتخاب کنید.',
                'نتیجه را به وقت UTC، به وقت محلی، با قالب ISO 8601 و به‌صورت زمان نسبی ببینید.',
                'برای تبدیل معکوس، تاریخ و ساعت را با منطقهٔ زمانی محلی‌تان وارد کنید.',
                "برای دیدن لحظه‌ی جاری دکمه‌ی اکنون را بزنید.",
            ],
            "faq" => [
                ["q" => "عدد من ثانیه است یا میلی‌ثانیه؟", "a" => "مهر زمانی امروزی به ثانیه ده رقم دارد و به میلی‌ثانیه سیزده رقم. جاوااسکریپت میلی‌ثانیه می‌دهد ولی PHP و اکثر پایگاه‌های داده ثانیه؛ اشتباه گرفتنشان تاریخ را هزار برابر جابه‌جا می‌کند."],
                ["q" => "مشکل سال ۲۰۳۸ چیست؟", "a" => "سامانه‌هایی که مهر زمانی را در عدد صحیح علامت‌دار ۳۲ بیتی نگه می‌دارند در ژانویه ۲۰۳۸ سرریز می‌کنند. سامانه‌های ۶۴ بیتی امروزی این محدودیت را ندارند."],
                ["q" => "چرا زمان را در UTC ذخیره کنم؟", "a" => "چون منطقه‌ی زمانی و ساعت تابستانی تغییر می‌کنند ولی UTC ثابت است. زمان را در UTC ذخیره کنید و فقط هنگام نمایش به وقت محلی کاربر تبدیلش کنید."],
            ],
        ],
        "en" => [
            "intro" => 'A Unix timestamp expresses time as seconds since 1 January 1970 UTC. This tool converts the timestamp to a readable date and back, with both UTC and local-time displays.',
            "steps" => [
                'Enter a timestamp. The tool infers the unit from its length, or you can select milliseconds explicitly.',
                'Read the result in UTC, in your local time, in ISO 8601 and as a relative time.',
                'For the reverse conversion, enter a date and time in your local time zone.',
                "Press the now button to see the current moment.",
            ],
            "faq" => [
                ["q" => "Is my number in seconds or milliseconds?", "a" => "A current timestamp is ten digits in seconds and thirteen in milliseconds. JavaScript gives milliseconds while PHP and most databases give seconds; mixing them up shifts your date by a factor of a thousand."],
                ["q" => "What is the year 2038 problem?", "a" => "Systems storing timestamps in a signed 32-bit integer overflow in January 2038. Modern 64-bit systems are not affected."],
                ["q" => "Why store times in UTC?", "a" => "Time zones and daylight saving shift, UTC does not. Store in UTC and convert to the user local time only at display time."],
            ],
        ],
        "tr" => [
            "intro" => 'Unix zaman damgası, 1 Ocak 1970 UTC\'den itibaren geçen süreyi saniye cinsinden ifade eder. Araç damgayı okunur tarihe ve tersine dönüştürür, UTC ile yerel saati gösterir.',
            "steps" => [
                'Bir zaman damgası girin. Araç basamak sayısından birimi tahmin eder; isterseniz milisaniyeyi açıkça seçin.',
                'Sonucu UTC, yerel saat, ISO 8601 ve göreli zaman olarak görüntüleyin.',
                'Tersine dönüştürmek için yerel saat diliminizde bir tarih ve saat girin.',
                "Şu anki anı görmek için şimdi düğmesine basın.",
            ],
            "faq" => [
                ["q" => "Sayım saniye mi milisaniye mi?", "a" => "Güncel bir zaman damgası saniyede on, milisaniyede on üç hanelidir. JavaScript milisaniye, PHP ve çoğu veritabanı saniye verir; karıştırmak tarihinizi bin kat kaydırır."],
                ["q" => "2038 yılı sorunu nedir?", "a" => "Zaman damgasını işaretli 32 bit tam sayıda saklayan sistemler Ocak 2038'de taşar. Modern 64 bit sistemler etkilenmez."],
                ["q" => "Zamanı neden UTC olarak saklamalıyım?", "a" => "Saat dilimleri ve yaz saati kayar, UTC kaymaz. UTC olarak saklayın ve yalnızca gösterim anında kullanıcının yerel saatine çevirin."],
            ],
        ],
    ],

    "password-generator" => [
        'ru' => [
            'intro' => 'Для каждой учётной записи используйте длинный уникальный пароль. Инструмент берёт случайные символы из криптографического генератора браузера. Длину и наборы символов можно настроить.',
            'steps' => [
                0 => 'Выберите длину. Разумный минимум — шестнадцать символов.',
                1 => 'Выберите наборы символов, которые принимает нужный сервис.',
                2 => 'Пароль и оценка его стойкости появятся сразу.',
                3 => 'Скопируйте пароль прямо в менеджер паролей.',
            ],
            'faq' => [
                0 => [
                    'q' => 'Действительно ли пароль случайный?',
                    'a' => 'Да. Инструмент использует crypto.getRandomValues — интерфейс браузера для криптографических задач, а не предсказуемую функцию Math.random.',
                ],
                1 => [
                    'q' => 'Сохраняется ли сгенерированный пароль где-нибудь?',
                    'a' => 'Нет. Пароль создаётся только в браузере. Инструмент не сохраняет его и не отправляет на сервер; при закрытии страницы он исчезнет.',
                ],
                2 => [
                    'q' => 'Как часто нужно менять пароли?',
                    'a' => 'Менять пароли по расписанию не рекомендуется. Используйте длинный уникальный пароль и по возможности включайте многофакторную аутентификацию. Если подозреваете, что пароль раскрыт, сразу его смените.',
                ],
            ],
        ],
        'az' => [
            'intro' => 'Hər hesab üçün uzun və unikal parol istifadə edin. Alət simvolları brauzerin kriptoqrafik təsadüfi ədəd generatoru ilə seçir. Uzunluğu və simvol dəstlərini özünüz müəyyən edə bilərsiniz.',
            'steps' => [
                0 => 'Uzunluğu seçin. Ən azı on altı simvol yaxşı başlanğıcdır.',
                1 => 'Hədəf xidmətin tələblərinə uyğun simvol dəstlərini seçin.',
                2 => 'Parol və güc göstəricisi dərhal görünür.',
                3 => 'Parolu birbaşa parol menecerinə köçürün.',
            ],
            'faq' => [
                0 => [
                    'q' => 'Parol həqiqətən təsadüfidirmi?',
                    'a' => 'Bəli. Alət proqnozlaşdırıla bilən Math.random funksiyası əvəzinə kriptoqrafik istifadə üçün hazırlanmış crypto.getRandomValues brauzer interfeysindən istifadə edir.',
                ],
                1 => [
                    'q' => 'Yaradılan parol haradasa qeydə alınırmı?',
                    'a' => 'Xeyr. Parol tamamilə brauzerinizdə yaradılır. Alət onu saxlamır və serverə göndərmir. Səhifə bağlananda parol oradan silinir.',
                ],
                2 => [
                    'q' => 'Parolları nə qədər tez-tez dəyişdirmək lazımdır?',
                    'a' => 'Parolları cədvəl üzrə dəyişmək tövsiyə edilmir. Uzun və unikal parol istifadə edin, mümkündürsə, çoxamilli autentifikasiyanı aktiv edin. Parolun ifşa olunduğundan şübhələnirsinizsə, dərhal dəyişin.',
                ],
            ],
        ],
        'fr' => [
            'intro' => 'Utilisez un mot de passe long et unique pour chaque compte. L’outil tire des caractères au hasard à l’aide du générateur cryptographique du navigateur. Vous pouvez choisir la longueur et les jeux de caractères.',
            'steps' => [
                0 => 'Choisissez la longueur. Seize caractères constituent un bon point de départ.',
                1 => 'Activez les jeux de caractères compatibles avec les règles du service visé.',
                2 => 'Le mot de passe et l’indicateur de robustesse s’affichent aussitôt.',
                3 => 'Copiez le mot de passe directement dans votre gestionnaire de mots de passe.',
            ],
            'faq' => [
                0 => [
                    'q' => 'Le mot de passe est-il vraiment aléatoire ?',
                    'a' => 'Oui. L’outil utilise crypto.getRandomValues, une API du navigateur prévue pour la cryptographie, et non la fonction prévisible Math.random.',
                ],
                1 => [
                    'q' => 'Le mot de passe généré est-il enregistré quelque part ?',
                    'a' => 'Non. La génération se fait entièrement dans votre navigateur. L’outil ne conserve pas le mot de passe et ne l’envoie pas à un serveur. Il disparaît de la page à sa fermeture.',
                ],
                2 => [
                    'q' => 'À quelle fréquence faut-il changer de mot de passe ?',
                    'a' => 'Il n’est pas conseillé de changer de mot de passe à intervalles fixes. Choisissez un mot de passe long et unique, et activez l’authentification multifacteur si possible. Changez-le rapidement si vous pensez qu’il a été exposé.',
                ],
            ],
        ],
        'ar' => [
            'intro' => 'استخدم كلمة مرور طويلة وفريدة لكل حساب. تُنتج الأداة محارف عشوائية باستخدام مولّد الأرقام العشوائية التشفيري في المتصفّح، ويمكنك اختيار الطول ومجموعات المحارف.',
            'steps' => [
                0 => 'اختر الطول؛ ستة عشر محرفًا حدّ أدنى مناسب.',
                1 => 'فعّل مجموعات المحارف التي تسمح بها الخدمة المطلوبة.',
                2 => 'تظهر كلمة المرور فورًا مع مؤشّر لقوّتها.',
                3 => 'انسخ كلمة المرور مباشرةً إلى مدير كلمات المرور.',
            ],
            'faq' => [
                0 => [
                    'q' => 'هل كلمة المرور عشوائية بالفعل؟',
                    'a' => 'نعم. تستخدم الأداة واجهة crypto.getRandomValues المصمّمة للأغراض التشفيرية، لا دالّة Math.random التي يمكن توقّع مخرجاتها.',
                ],
                1 => [
                    'q' => 'هل تُسجَّل كلمة المرور الناتجة في أي مكان؟',
                    'a' => 'لا. تجري عملية التوليد بالكامل في متصفّحك. لا تحفظ الأداة كلمة المرور ولا ترسلها إلى خادم، وتختفي من الصفحة عند إغلاقها.',
                ],
                2 => [
                    'q' => 'كم مرة ينبغي تغيير كلمات المرور؟',
                    'a' => 'لا يُنصح بالتغيير الدوري. استخدم كلمة مرور طويلة وفريدة، وفعّل المصادقة متعددة العوامل متى توفّرت. غيّر كلمة المرور فورًا إذا اشتبهت في انكشافها.',
                ],
            ],
        ],
        "fa" => [
            "intro" => 'برای هر حساب گذرواژه‌ای طولانی و یکتا انتخاب کنید. این ابزار نویسه‌ها را با مولد تصادفی رمزنگارانهٔ مرورگر تولید می‌کند و طول و مجموعهٔ نویسه‌ها را می‌توانید تعیین کنید.',
            "steps" => [
                "طول گذرواژه را انتخاب کنید؛ حداقل شانزده نویسه توصیه می‌شود.",
                "مجموعه‌های نویسه را بر اساس محدودیت‌های سرویس مقصد فعال یا غیرفعال کنید.",
                "گذرواژه بلافاصله تولید می‌شود و نشانگر قدرت را ببینید.",
                "آن را کپی و مستقیم در مدیر گذرواژه‌ی خود ذخیره کنید.",
            ],
            "faq" => [
                ["q" => "گذرواژه واقعاً تصادفی است؟", "a" => "بله. از رابط crypto.getRandomValues مرورگر استفاده می‌شود که برای کاربردهای رمزنگاری طراحی شده، نه تابع Math.random که قابل‌پیش‌بینی است."],
                ["q" => "گذرواژه‌ی تولیدشده جایی ثبت می‌شود؟", "a" => "خیر. تولید کاملاً در مرورگر شما انجام می‌شود، به سرور ارسال نمی‌شود و در جایی ذخیره نمی‌ماند. با بستن صفحه از بین می‌رود."],
                ["q" => "هر چند وقت گذرواژه را عوض کنم؟", "a" => 'تعویض دوره‌ای گذرواژه توصیه نمی‌شود. گذرواژه‌ای طولانی و یکتا انتخاب کنید و در صورت امکان احراز هویت چندمرحله‌ای را فعال کنید. اگر به افشای گذرواژه مشکوک شدید، سریع آن را عوض کنید.'],
            ],
        ],
        "en" => [
            "intro" => 'Use a long and unique password for each account. This tool generates random characters using the browser’s cryptographic random number generator, with length and character sets that you can choose.',
            "steps" => [
                "Choose the length; sixteen characters is a sensible minimum.",
                "Toggle character sets to match the target service restrictions.",
                "The password generates instantly with a strength indicator.",
                "Copy it straight into your password manager.",
            ],
            "faq" => [
                ["q" => "Is the password genuinely random?", "a" => "Yes. It uses the browser crypto.getRandomValues interface, designed for cryptographic use, rather than the predictable Math.random function."],
                ["q" => "Is the generated password recorded anywhere?", "a" => "No. Generation happens entirely in your browser, nothing is sent to a server and nothing is stored. Closing the page discards it."],
                ["q" => "How often should I change passwords?", "a" => 'Routine rotation is not recommended. Use a long, unique password and enable multi-factor authentication where available. Change the password promptly if you suspect it was exposed.'],
            ],
        ],
        "tr" => [
            "intro" => 'Her hesap için uzun ve benzersiz bir parola kullanın. Bu araç, seçtiğiniz uzunlukta ve karakter kümelerinde tarayıcının kriptografik rastgele sayı üreteciyle parola oluşturur.',
            "steps" => [
                "Uzunluğu seçin; on altı karakter makul bir alt sınırdır.",
                "Karakter kümelerini hedef servisin kısıtlarına göre açıp kapatın.",
                "Parola güç göstergesiyle birlikte anında üretilir.",
                "Doğrudan parola yöneticinize kopyalayın.",
            ],
            "faq" => [
                ["q" => "Parola gerçekten rastgele mi?", "a" => "Evet. Öngörülebilir Math.random yerine kriptografik kullanım için tasarlanmış crypto.getRandomValues arayüzünü kullanır."],
                ["q" => "Üretilen parola bir yere kaydediliyor mu?", "a" => "Hayır. Üretim tamamen tarayıcınızda olur, sunucuya hiçbir şey gitmez ve hiçbir şey saklanmaz. Sayfayı kapatmak onu yok eder."],
                ["q" => "Parolaları ne sıklıkla değiştirmeliyim?", "a" => 'Parolayı düzenli aralıklarla değiştirmek önerilmez. Uzun ve benzersiz parola kullanın, sunuluyorsa çok faktörlü doğrulamayı etkinleştirin. Parolanın açığa çıktığından şüpheleniyorsanız hemen değiştirin.'],
            ],
        ],
    ],

    "hash-generator" => [
        'ru' => [
            'intro' => 'Криптографический хеш создаёт цифровой отпечаток данных фиксированной длины. Восстановить данные напрямую по хешу нельзя, но предсказуемый исходный текст можно угадать и проверить. Здесь вычисляется хеш введённого текста.',
            'steps' => [
                0 => 'Введите текст, для которого нужно вычислить хеш.',
                1 => 'Одновременно вычисляются SHA-1, SHA-256, SHA-384 и SHA-512.',
                2 => 'При проверке хеша известного текста сохраните те же пробелы и переводы строк. Инструмент не вычисляет хеш загруженных файлов.',
                3 => 'Скопируйте нужный хеш.',
            ],
            'faq' => [
                0 => [
                    'q' => 'Можно ли восстановить исходный текст по хешу?',
                    'a' => 'Прямого обратного преобразования нет: функция односторонняя. Сайты поиска по хешу сверяют отпечаток с базой заранее вычисленных значений, а не обращают функцию.',
                ],
                1 => [
                    'q' => 'Какой из этих алгоритмов подходит для хранения паролей?',
                    'a' => 'Ни один из простых хешей не подходит для хранения паролей. Выберите специализированный алгоритм, например Argon2id, с уникальной солью для каждого пароля и подходящей стоимостью вычислений.',
                ],
                2 => [
                    'q' => 'Почему здесь нет MD5?',
                    'a' => 'Интерфейс Web Crypto для вычисления хешей в браузере не поддерживает MD5. Это устаревшая контрольная сумма, на которую нельзя полагаться при проверке подлинности данных.',
                ],
                3 => [
                    'q' => 'Можно ли ещё использовать SHA-1?',
                    'a' => 'Оставьте SHA-1 только для совместимости с устаревшими системами. Для новых проверок целостности используйте SHA-256 или более стойкий алгоритм и сравнивайте результат с хешем из надёжного источника.',
                ],
            ],
        ],
        'az' => [
            'intro' => 'Kriptoqrafik heş verilənlərdən sabit uzunluqlu rəqəmsal iz, yəni daycest yaradır. Onu birbaşa tərsinə çevirmək olmur, amma proqnozlaşdırıla bilən girişlər təxmin edilə və yoxlanıla bilər. Alət daxil etdiyiniz mətni heşləyir.',
            'steps' => [
                0 => 'Heşləmək istədiyiniz mətni daxil edin.',
                1 => 'SHA-1, SHA-256, SHA-384 və SHA-512 eyni vaxtda hesablanır.',
                2 => 'Məlum mətnin heşini yoxlayarkən eyni boşluqları və sətirsonlarını saxlayın. Bu alət yüklənmiş faylları heşləmir.',
                3 => 'Lazım olan heşi kopyalayın.',
            ],
            'faq' => [
                0 => [
                    'q' => 'Heşdən ilkin mətni bərpa etmək mümkündürmü?',
                    'a' => 'Birbaşa geri çevirmək olmur, çünki funksiya birtərəflidir. Əks axtarış saytları funksiyanı tərsinə çevirmir, əvvəlcədən hesablanmış heşlər bazasında uyğunluq axtarır.',
                ],
                1 => [
                    'q' => 'Parolları saxlamaq üçün bunlardan hansını istifadə edim?',
                    'a' => 'Bu sadə heşlərin heç biri parol saxlamaq üçün uyğun deyil. Hər parol üçün unikal duz və uyğun hesablama yükü ilə Argon2id kimi xüsusi parol heşləmə alqoritmini seçin.',
                ],
                2 => [
                    'q' => 'Niyə MD5 burada yoxdur?',
                    'a' => 'Brauzerin Web Crypto heş interfeysi MD5 təqdim etmir. Bu, köhnə yoxlama cəmidir; verilənlərin həqiqiliyini təsdiqləmək üçün ona güvənmək olmaz.',
                ],
                3 => [
                    'q' => 'SHA-1 hələ istifadə oluna bilərmi?',
                    'a' => 'SHA-1-i yalnız köhnə sistemlərlə uyğunluq üçün saxlayın. Yeni bütövlük yoxlamalarında SHA-256 və ya daha güclü alqoritmdən istifadə edin və nəticəni etibarlı mənbənin heşi ilə müqayisə edin.',
                ],
            ],
        ],
        'fr' => [
            'intro' => 'Un hachage cryptographique produit une empreinte de longueur fixe, appelée condensat. On ne peut pas l’inverser directement, mais une entrée prévisible peut être devinée puis testée. Cet outil calcule l’empreinte du texte saisi.',
            'steps' => [
                0 => 'Saisissez le texte à hacher.',
                1 => 'Les empreintes SHA-1, SHA-256, SHA-384 et SHA-512 sont calculées en même temps.',
                2 => 'Pour vérifier l’empreinte d’un texte connu, reproduisez exactement les espaces et les sauts de ligne. L’outil ne calcule pas l’empreinte de fichiers importés.',
                3 => 'Copiez l’empreinte dont vous avez besoin.',
            ],
            'faq' => [
                0 => [
                    'q' => 'Peut-on retrouver le texte original à partir d’une empreinte ?',
                    'a' => 'L’inversion directe n’est pas possible : la fonction est à sens unique. Les sites de recherche inversée consultent une base d’empreintes précalculées ; ils n’inversent pas la fonction.',
                ],
                1 => [
                    'q' => 'Lequel utiliser pour stocker des mots de passe ?',
                    'a' => 'Aucun de ces condensats simples ne convient au stockage des mots de passe. Préférez un algorithme dédié comme Argon2id, avec un sel unique par mot de passe et un facteur de coût adapté.',
                ],
                2 => [
                    'q' => 'Pourquoi MD5 n’est-il pas proposé ?',
                    'a' => 'L’API de calcul d’empreintes Web Crypto des navigateurs ne fournit pas MD5. C’est une ancienne somme de contrôle sur laquelle il ne faut pas compter pour authentifier des données.',
                ],
                3 => [
                    'q' => 'Peut-on encore utiliser SHA-1 ?',
                    'a' => 'Réservez SHA-1 à la compatibilité avec des systèmes anciens. Pour les nouveaux contrôles d’intégrité, utilisez SHA-256 ou un algorithme plus robuste, puis comparez avec une empreinte obtenue d’une source fiable.',
                ],
            ],
        ],
        'ar' => [
            'intro' => 'تنتج دالّة التجزئة التشفيرية بصمة رقمية ثابتة الطول للبيانات تُعرف بالقيمة الموجزة. لا يمكن عكسها مباشرةً، لكن يمكن تخمين المدخلات المتوقّعة والتحقّق منها. تحسب الأداة قيمة التجزئة للنص الذي تُدخله.',
            'steps' => [
                0 => 'أدخل النص الذي تريد حساب قيمة تجزئته.',
                1 => 'تُحسب قيم SHA-1 وSHA-256 وSHA-384 وSHA-512 في الوقت نفسه.',
                2 => 'عند التحقّق من قيمة تجزئة نص معروف، استخدم المسافات وفواصل الأسطر نفسها. لا تحسب هذه الأداة قيمة تجزئة الملفات المرفوعة.',
                3 => 'انسخ قيمة التجزئة التي تحتاجها.',
            ],
            'faq' => [
                0 => [
                    'q' => 'هل يمكن استعادة النص الأصلي من قيمة التجزئة؟',
                    'a' => 'لا توجد طريقة مباشرة لعكسها، فالدالّة أحادية الاتجاه. مواقع البحث العكسي تطابق القيمة مع قاعدة لقيم محسوبة مسبقًا، ولا تعكس الدالّة نفسها.',
                ],
                1 => [
                    'q' => 'أيٌّ من هذه الخوارزميات مناسب لتخزين كلمات المرور؟',
                    'a' => 'لا تناسب أيٌّ من قيم التجزئة العادية هذه تخزين كلمات المرور. استخدم خوارزمية مخصّصة مثل Argon2id مع قيمة ملح فريدة لكل كلمة مرور ومعامل كلفة ملائم.',
                ],
                2 => [
                    'q' => 'لماذا لا تتوفّر MD5 هنا؟',
                    'a' => 'لا توفّر واجهة Web Crypto في المتصفّح خوارزمية MD5 لحساب التجزئة. إنها وسيلة تحقق قديمة ولا ينبغي الاعتماد عليها لإثبات أصالة البيانات.',
                ],
                3 => [
                    'q' => 'هل ما زال SHA-1 صالحًا للاستخدام؟',
                    'a' => 'اقتصر في استخدام SHA-1 على التوافق مع الأنظمة القديمة. لاختبارات السلامة الجديدة، استخدم SHA-256 أو خوارزمية أقوى وقارن النتيجة بقيمة تجزئة من مصدر موثوق.',
                ],
            ],
        ],
        "fa" => [
            "intro" => 'هش رمزنگارانه از داده یک اثر انگشت با طول ثابت می‌سازد که به آن چکیده می‌گویند. راه مستقیمی برای وارون‌کردن آن وجود ندارد، اما ورودی قابل‌پیش‌بینی را می‌شود حدس زد و آزمود. این ابزار متن ورودی را هش می‌کند.',
            "steps" => [
                "متن مورد نظر را وارد کنید.",
                "درهم‌سازهای SHA-1، SHA-256، SHA-384 و SHA-512 هم‌زمان محاسبه می‌شوند.",
                'برای مقایسه با هش یک متن مشخص، همان فاصله‌ها و شکست‌های خط را وارد کنید. این ابزار فایل آپلودشده را هش نمی‌کند.',
                "مقدار مورد نیاز را کپی کنید.",
            ],
            "faq" => [
                ["q" => "می‌توانم درهم‌ساز را به متن اصلی برگردانم؟", "a" => "خیر، این تابع ریاضی یک‌طرفه است. آنچه سایت‌های بازگرداننده انجام می‌دهند جستجو در پایگاه داده‌ی درهم‌سازهای از پیش محاسبه‌شده است، نه معکوس کردن واقعی."],
                ["q" => "برای ذخیره‌ی گذرواژه از کدام استفاده کنم؟", "a" => 'هیچ‌یک از این چکیده‌های ساده برای ذخیرهٔ گذرواژه مناسب نیست. از الگوریتم اختصاصی هش گذرواژه مانند Argon2id، نمک یکتا برای هر گذرواژه و هزینهٔ پردازشی متناسب استفاده کنید.'],
                ["q" => "چرا MD5 در این ابزار نیست؟", "a" => 'رابط محاسبهٔ چکیدهٔ Web Crypto در مرورگر، MD5 ارائه نمی‌دهد. MD5 یک چک‌سام قدیمی است و نباید برای اثبات اصالت داده به آن اعتماد کرد.'],
                ["q" => "SHA-1 هنوز قابل‌استفاده است؟", "a" => 'SHA-1 را فقط برای سازگاری با سامانه‌های قدیمی به کار ببرید. برای بررسی یکپارچگی جدید، SHA-256 یا گزینه‌ای قوی‌تر به کار ببرید و نتیجه را با چکیدهٔ دریافت‌شده از منبع معتبر مقایسه کنید.'],
            ],
        ],
        "en" => [
            "intro" => 'A cryptographic hash gives data a fixed-length fingerprint, known as a digest. There is no direct way to invert it, but predictable inputs can still be guessed and checked. This tool hashes the text you enter.',
            "steps" => [
                "Enter the text you want hashed.",
                "SHA-1, SHA-256, SHA-384 and SHA-512 are computed simultaneously.",
                'When checking the hash of a known piece of text, include the same whitespace and line breaks. This tool does not hash uploaded files.',
                "Copy whichever digest you need.",
            ],
            "faq" => [
                ["q" => "Can a hash be reversed to the original text?", "a" => "No, it is a one-way mathematical function. What reverse-lookup sites do is search a database of precomputed hashes, not actually invert anything."],
                ["q" => "Which one should I use to store passwords?", "a" => 'None of these plain digests are for password storage. Prefer a dedicated password-hashing algorithm such as Argon2id with a unique salt per password and a tuned work factor.'],
                ["q" => "Why is MD5 not offered here?", "a" => 'The browser Web Crypto digest API does not provide MD5. It is a legacy checksum and must not be trusted to authenticate data.'],
                ["q" => "Is SHA-1 still usable?", "a" => 'Keep SHA-1 for legacy compatibility only. For new integrity checks use SHA-256 or stronger and compare with a digest obtained from a trusted source.'],
            ],
        ],
        "tr" => [
            "intro" => 'Kriptografik karma işlevi, veriden özet adı verilen sabit uzunluklu bir parmak izi üretir. İşlem doğrudan tersine çevrilemez ancak tahmin edilebilir girdiler denenip doğrulanabilir. Araç girdiğiniz metnin özetini hesaplar.',
            "steps" => [
                "Özetlenmesini istediğiniz metni girin.",
                "SHA-1, SHA-256, SHA-384 ve SHA-512 aynı anda hesaplanır.",
                'Bilinen bir metnin özetini karşılaştırırken aynı boşlukları ve satır sonlarını kullanın. Bu araç yüklenen dosyaların özetini hesaplamaz.',
                "İhtiyacınız olan özeti kopyalayın.",
            ],
            "faq" => [
                ["q" => "Özet özgün metne geri çevrilebilir mi?", "a" => "Hayır, tek yönlü bir matematiksel fonksiyondur. Ters arama siteleri önceden hesaplanmış özet veritabanında arama yapar, gerçekte hiçbir şeyi tersine çevirmez."],
                ["q" => "Parola saklamak için hangisini kullanmalıyım?", "a" => 'Bu yalın özetlerin hiçbiri parola saklamaya uygun değildir. Her parola için benzersiz bir salt ve uygun bir iş yüküyle Argon2id gibi bir parola karma algoritması kullanın.'],
                ["q" => "MD5 neden burada sunulmuyor?", "a" => 'Tarayıcının Web Crypto özet API\'si MD5 sunmaz. MD5 eski bir sağlama toplamıdır ve verinin özgünlüğünü doğrulamak için güvenilir değildir.'],
                ["q" => "SHA-1 hâlâ kullanılabilir mi?", "a" => 'SHA-1\'i yalnızca eski sistemlerle uyumluluk için kullanın. Yeni bütünlük kontrollerinde SHA-256 veya daha güçlü bir algoritma seçin ve özeti güvenilir kaynaktan gelen değerle karşılaştırın.'],

            ],
        ],
    ],

    "uuid-generator" => [
        'ru' => [
            'intro' => 'UUID — это 128-битный идентификатор. Случайные UUID можно выдавать без центрального координатора. Совпадения возможны, но крайне маловероятны, поэтому распределённые системы могут присваивать такие идентификаторы независимо.',
            'steps' => [
                0 => 'Укажите, сколько идентификаторов нужно.',
                1 => 'Инструмент тут же создаст их с помощью криптографического генератора.',
                2 => 'Скопируйте весь список или нужные идентификаторы по одному.',
            ],
            'faq' => [
                0 => [
                    'q' => 'Какова вероятность совпадения?',
                    'a' => 'В версии 4 есть 122 случайных бита. Чтобы вероятность коллизии стала заметной, пришлось бы годами генерировать миллиарды идентификаторов в секунду. На практике риск пренебрежимо мал.',
                ],
                1 => [
                    'q' => 'Что лучше для первичного ключа: UUID или автоинкремент?',
                    'a' => 'UUID можно создать до вставки, и он не раскрывает количество записей. Он занимает больше места, а случайные UUID могут замедлить операции с индексом. Для распределённых систем такой компромисс часто оправдан.',
                ],
                2 => [
                    'q' => 'Чем отличаются версия 1 и версия 4?',
                    'a' => 'Версия 1 содержит метку времени и может раскрыть сведения об устройстве. Версия 4 использует случайные биты и не включает метку времени или адрес оборудования. UUID — идентификатор, а не пропуск для доступа.',
                ],
            ],
        ],
        'az' => [
            'intro' => 'UUID 128 bitlik identifikatordur. Təsadüfi UUID-lər mərkəzi qurum olmadan yaradıla bilər; toqquşma mümkündür, lakin ehtimalı olduqca aşağıdır. Paylanmış sistemlər beləcə bir-birindən asılı olmadan identifikator ayıra bilir.',
            'steps' => [
                0 => 'Neçə identifikatora ehtiyacınız olduğunu seçin.',
                1 => 'İdentifikatorlar kriptoqrafik təsadüfiliklə dərhal yaradılır.',
                2 => 'Hamısını bir dəfəyə və ya lazım olanları tək-tək kopyalayın.',
            ],
            'faq' => [
                0 => [
                    'q' => 'Toqquşma ehtimalı nə qədərdir?',
                    'a' => '4-cü versiyada 122 təsadüfi bit var. Ehtimalın nəzərəçarpacaq səviyyəyə çatması üçün illərlə saniyədə milyardlarla identifikator yaratmaq lazım gələrdi; praktikada risk çox kiçikdir.',
                ],
                1 => [
                    'q' => 'Verilənlər bazasının əsas açarı üçün UUID, yoxsa artan sayğac?',
                    'a' => 'UUID-ni yazını əlavə etməzdən əvvəl yaratmaq olur və yazı sayını göstərmir. Bununla belə, daha çox yer tutur və təsadüfi UUID indeks əməliyyatlarını ləngidə bilər. Paylanmış sistemlərdə bu kompromis çox vaxt sərfəlidir.',
                ],
                2 => [
                    'q' => '1-ci və 4-cü versiya arasında fərq nədir?',
                    'a' => '1-ci versiyada vaxt möhürü var və identifikatoru yaradan cihaz barədə məlumat üzə çıxa bilər. 4-cü versiya təsadüfi bitlərdən istifadə edir, vaxt möhürü və avadanlıq ünvanı saxlamır. UUID identifikatordur, giriş etimadnaməsi deyil.',
                ],
            ],
        ],
        'fr' => [
            'intro' => 'Un UUID est un identifiant sur 128 bits. Un UUID aléatoire ne nécessite pas d’autorité centrale. Les collisions restent possibles, mais elles sont extrêmement improbables : les systèmes distribués peuvent donc émettre ces identifiants indépendamment.',
            'steps' => [
                0 => 'Choisissez le nombre d’identifiants souhaités.',
                1 => 'Ils sont générés instantanément à l’aide d’un générateur aléatoire cryptographique.',
                2 => 'Copiez la liste entière ou les identifiants un par un.',
            ],
            'faq' => [
                0 => [
                    'q' => 'Quel est le risque de collision ?',
                    'a' => 'La version 4 contient 122 bits aléatoires. Pour que le risque devienne notable, il faudrait produire des milliards d’identifiants par seconde pendant des années ; il est négligeable en pratique.',
                ],
                1 => [
                    'q' => 'Pour la clé primaire, UUID ou compteur auto-incrémenté ?',
                    'a' => 'Un UUID peut être généré avant l’insertion et ne révèle pas le nombre d’enregistrements. Il prend davantage de place et, s’il est aléatoire, peut ralentir les opérations sur l’index. Le compromis est souvent intéressant pour un système distribué.',
                ],
                2 => [
                    'q' => 'Quelle est la différence entre les versions 1 et 4 ?',
                    'a' => 'La version 1 contient un horodatage et peut révéler des informations sur l’hôte qui la génère. La version 4 utilise des bits aléatoires, sans horodatage ni adresse matérielle. Un UUID est un identifiant, pas un secret d’accès.',
                ],
            ],
        ],
        'ar' => [
            'intro' => 'UUID معرّف من 128 بت. يمكن توليد معرّفات UUID عشوائية دون جهة مركزية. يظل التصادم ممكنًا لكنه نادر جدًا، مما يتيح للأنظمة الموزّعة توليد المعرّفات باستقلالية.',
            'steps' => [
                0 => 'حدّد عدد المعرّفات التي تحتاجها.',
                1 => 'تُولَّد فورًا باستخدام مولّد عشوائي تشفيري.',
                2 => 'انسخ القائمة كاملةً أو انسخ المعرّفات واحدًا تلو الآخر.',
            ],
            'faq' => [
                0 => [
                    'q' => 'ما احتمال التصادم؟',
                    'a' => 'يحتوي الإصدار 4 على 122 بت عشوائيًا. يلزم توليد مليارات المعرّفات في الثانية على مدى سنوات ليصبح احتمال التصادم ملحوظًا، ولذلك يمكن إهماله عمليًا.',
                ],
                1 => [
                    'q' => 'أستخدم UUID أم رقمًا متزايدًا تلقائيًا كمفتاح أساسي؟',
                    'a' => 'يمكن توليد UUID قبل إدراج السجل، وهو لا يكشف عدد السجلات. وفي المقابل يشغل مساحة أكبر وقد يبطئ الفهرسة إذا كان عشوائيًا. غالبًا ما يناسب هذا التوازن الأنظمة الموزّعة.',
                ],
                2 => [
                    'q' => 'ما الفرق بين الإصدار 1 والإصدار 4؟',
                    'a' => 'يتضمّن الإصدار 1 طابعًا زمنيًا وقد يكشف معلومات عن الجهاز الذي أنشأه. يستخدم الإصدار 4 بتّات عشوائية بلا طابع زمني أو عنوان عتادي. معرّف UUID ليس بيانات اعتماد للدخول.',
                ],
            ],
        ],
        "fa" => [
            "intro" => 'UUID شناسه‌ای 128 بیتی است. UUID تصادفی بدون مرجع مرکزی ساخته می‌شود؛ برخورد ممکن است اما احتمال آن بسیار کم است، بنابراین سامانه‌های توزیع‌شده می‌توانند مستقل شناسه تخصیص دهند.',
            "steps" => [
                "تعداد شناسه‌های مورد نیاز را انتخاب کنید.",
                "شناسه‌ها بلافاصله با تصادف رمزنگارانه تولید می‌شوند.",
                "همه را یکجا کپی کنید یا هرکدام را جداگانه بردارید.",
            ],
            "faq" => [
                ["q" => "احتمال تکراری شدن چقدر است؟", "a" => "نسخه‌ی چهارم ۱۲۲ بیت تصادفی دارد. برای رسیدن به احتمال معنادار برخورد باید میلیاردها شناسه در ثانیه و برای سال‌ها تولید کنید؛ در عمل قابل چشم‌پوشی است."],
                ["q" => "UUID را کلید اصلی پایگاه داده کنم یا عدد افزایشی؟", "a" => "UUID اجازه می‌دهد شناسه پیش از درج ساخته شود و تعداد رکوردها را لو نمی‌دهد. در عوض فضای بیشتری می‌گیرد و اگر تصادفی باشد نمایه‌ی پایگاه داده را کند می‌کند. برای سامانه‌های توزیع‌شده معمولاً ارزشش را دارد."],
                ["q" => "تفاوت نسخه‌ی ۱ و ۴ چیست؟", "a" => 'نسخهٔ 1 زمان‌مهر دارد و ممکن است اطلاعاتی از میزبان تولیدکننده آشکار کند. نسخهٔ 4 از بیت‌های تصادفی استفاده می‌کند و زمان‌مهر یا نشانی سخت‌افزار در آن نیست. UUID شناسه است و نباید جایگزین اعتبار دسترسی شود.'],
            ],
        ],
        "en" => [
            "intro" => 'A UUID is a 128-bit identifier. Random UUIDs can be generated without a central authority; collisions are possible but extremely unlikely, which helps distributed systems assign IDs independently.',
            "steps" => [
                "Choose how many identifiers you need.",
                "They generate instantly using cryptographic randomness.",
                "Copy them all at once or take them individually.",
            ],
            "faq" => [
                ["q" => "What are the odds of a collision?", "a" => "Version 4 carries 122 random bits. Reaching a meaningful collision probability would take billions of IDs per second for years — negligible in practice."],
                ["q" => "UUID or auto-increment for a database primary key?", "a" => "A UUID lets you create the ID before insert and does not leak your record count. In exchange it takes more space and, if random, slows index performance. For distributed systems the trade is usually worth it."],
                ["q" => "What is the difference between version 1 and version 4?", "a" => 'Version 1 includes a timestamp and can reveal information about the generating host. Version 4 uses random bits and does not embed a timestamp or hardware address. A UUID is an identifier, not an access credential.'],
            ],
        ],
        "tr" => [
            "intro" => 'UUID, 128 bitlik bir tanımlayıcıdır. Rastgele UUID\'ler merkezi bir otorite olmadan üretilebilir; çakışma olasılığı çok düşük ama sıfır değildir. Bu sayede dağıtık sistemler bağımsız olarak kimlik atayabilir.',
            "steps" => [
                "Kaç tanımlayıcı istediğinizi seçin.",
                "Kriptografik rastgelelikle anında üretilirler.",
                "Hepsini birden kopyalayın veya tek tek alın.",
            ],
            "faq" => [
                ["q" => "Çakışma olasılığı nedir?", "a" => "Sürüm 4, 122 rastgele bit taşır. Anlamlı bir çakışma olasılığına ulaşmak yıllarca saniyede milyarlarca kimlik üretmeyi gerektirir — pratikte ihmal edilebilir."],
                ["q" => "Veritabanı birincil anahtarı için UUID mi otomatik artan sayı mı?", "a" => "UUID kimliği eklemeden önce oluşturmanızı sağlar ve kayıt sayınızı sızdırmaz. Karşılığında daha fazla yer kaplar ve rastgeleyse dizin başarımını yavaşlatır. Dağıtık sistemlerde takas genelde buna değer."],
                ["q" => "Sürüm 1 ile sürüm 4 arasındaki fark nedir?", "a" => 'Sürüm 1 zaman damgası içerir ve üreten makineye ilişkin bilgi açığa çıkarabilir. Sürüm 4 rastgele bitleri kullanır, zaman damgası veya donanım adresi içermez. UUID bir tanımlayıcıdır; erişim kimlik bilgisi değildir.'],
            ],
        ],
    ],

    "byte-converter" => [
        'ru' => [
            'intro' => 'Размер файла можно выражать в десятичных единицах с основанием 1000 или двоичных с основанием 1024. Некоторые программы подписывают двоичные величины как десятичные. Инструмент позволяет сравнить обе системы.',
            'steps' => [
                0 => 'Введите число и выберите исходную единицу.',
                1 => 'Результаты во всех единицах вычисляются сразу.',
                2 => 'Включите режим SI, чтобы перейти с основания 1024 на 1000 и увидеть разницу.',
            ],
            'faq' => [
                0 => [
                    'q' => 'Почему на диске объёмом 1 ТБ отображается 931 ГБ?',
                    'a' => 'Десятичный терабайт содержит 1000 в четвёртой степени байт. Если разделить то же число байт на 1024 в третьей степени, получится примерно 931 GiB. Некоторые программы обозначают эту двоичную величину как GB.',
                ],
                1 => [
                    'q' => 'Чем отличаются KB и KiB?',
                    'a' => 'KiB — это ровно 1024 байта. Десятичный килобайт (kB, часто KB) — 1000 байт. KiB, MiB и GiB однозначно обозначают двоичные единицы.',
                ],
                2 => [
                    'q' => 'Какая система используется для скорости сети?',
                    'a' => 'Сетевую скорость обычно указывают в битах в секунду с основанием 1000. В байте восемь бит, поэтому подключение на 100 Мбит/с даёт максимум около 12.5 МБ/с без учёта накладных расходов.',
                ],
            ],
        ],
        'az' => [
            'intro' => 'Fayl ölçüsü 1000 əsaslı onluq və ya 1024 əsaslı ikilik vahidlərlə göstərilə bilər. Bəzi proqramlar ikilik qiyməti onluq vahid adı ilə göstərir. Alət hər iki əsası müqayisə etməyə imkan verir.',
            'steps' => [
                0 => 'Dəyəri və ilkin ölçü vahidini daxil edin.',
                1 => 'Bütün vahidlər üzrə ekvivalentlər dərhal hesablanır.',
                2 => 'Əsası 1024-dən 1000-ə keçirmək və fərqi görmək üçün SI seçimini aktiv edin.',
            ],
            'faq' => [
                0 => [
                    'q' => '1 TB disk niyə 931 GB kimi görünür?',
                    'a' => 'Onluq terabayt 1000 üstü dörd baytdır. Eyni bayt sayını 1024 üstü üçə böldükdə təxminən 931 GiB alınır. Bəzi proqramlar bu ikilik dəyəri GB kimi işarələyir.',
                ],
                1 => [
                    'q' => 'KB və KiB arasında fərq nədir?',
                    'a' => 'KiB dəqiq 1024 baytdır. Onluq kilobayt (kB; tez-tez KB yazılır) 1000 baytdır. KiB, MiB və GiB ikilik vahidləri birmənalı göstərir.',
                ],
                2 => [
                    'q' => 'Şəbəkə sürəti hansı əsasla hesablanır?',
                    'a' => 'Şəbəkə sürəti adətən saniyədə bitlə və 1000 əsasında göstərilir. Bir bayt səkkiz bit olduğuna görə 100 Mbit/s bağlantının nəzəri həddi təxminən 12.5 MB/s-dir.',
                ],
            ],
        ],
        'fr' => [
            'intro' => 'La taille d’un fichier s’exprime en unités décimales de base 1000 ou en unités binaires de base 1024. Certains logiciels utilisent des symboles décimaux pour les valeurs binaires. L’outil permet de comparer les deux bases.',
            'steps' => [
                0 => 'Saisissez une valeur et son unité de départ.',
                1 => 'Les équivalents dans toutes les unités sont calculés instantanément.',
                2 => 'Activez l’option SI pour passer de la base 1024 à la base 1000 et observer la différence.',
            ],
            'faq' => [
                0 => [
                    'q' => 'Pourquoi mon disque de 1 To affiche-t-il 931 Go ?',
                    'a' => 'Un téraoctet décimal vaut 1000 à la puissance quatre octets. En divisant le même nombre d’octets par 1024 à la puissance trois, on obtient environ 931 Gio (GiB). Certains logiciels affichent cette valeur binaire avec un symbole décimal, Go ou GB.',
                ],
                1 => [
                    'q' => 'Quelle différence entre KB et KiB ?',
                    'a' => 'Un kibioctet (Kio ou KiB) vaut exactement 1024 octets. Un kilooctet décimal (ko ou kB, souvent affiché KB) vaut 1000 octets. KiB, MiB et GiB désignent explicitement des unités binaires.',
                ],
                2 => [
                    'q' => 'Quelle base utilise-t-on pour le débit réseau ?',
                    'a' => 'Le débit réseau est généralement indiqué en bits par seconde, en base 1000. Un octet vaut huit bits : une connexion à 100 Mbit/s plafonne donc autour de 12.5 Mo/s en théorie.',
                ],
            ],
        ],
        'ar' => [
            'intro' => 'يمكن التعبير عن حجم الملف بوحدات عشرية أساسها 1000، أو بوحدات ثنائية أساسها 1024. تعرض بعض البرامج القيم الثنائية بتسميات عشرية؛ وتتيح لك الأداة مقارنة الأساسين.',
            'steps' => [
                0 => 'أدخل القيمة ووحدة القياس الأصلية.',
                1 => 'تُحسب القيم المكافئة في جميع الوحدات فورًا.',
                2 => 'فعّل خيار SI لتغيير الأساس من 1024 إلى 1000 وملاحظة تغيّر القيم.',
            ],
            'faq' => [
                0 => [
                    'q' => 'لماذا يظهر قرص سعة 1 TB على أنه 931 GB؟',
                    'a' => 'يساوي التيرابايت العشري 1000 مرفوعًا للقوة الرابعة بالبايت. قسمة العدد نفسه من البايتات على 1024 مرفوعًا للقوة الثالثة تعطي قرابة 931 GiB. وتعرض بعض البرامج هذه الكمية الثنائية باسم GB.',
                ],
                1 => [
                    'q' => 'ما الفرق بين KB وKiB؟',
                    'a' => 'يساوي KiB بالضبط 1024 بايت. الكيلوبايت العشري، ورمزه kB ويُعرض كثيرًا بالصيغة KB، يساوي 1000 بايت. تشير الرموز KiB وMiB وGiB صراحةً إلى وحدات ثنائية.',
                ],
                2 => [
                    'q' => 'أيّ أساس يُستخدم لقياس سرعة الاتصال؟',
                    'a' => 'تُقاس سرعة الشبكة عادةً بالبت في الثانية على أساس 1000. البايت ثمانية بتّات، لذا فإن الحد النظري لاتصال بسرعة 100 ميغابت/ث نحو 12.5 ميغابايت/ث.',
                ],
            ],
        ],
        "fa" => [
            "intro" => 'برای اندازهٔ فایل می‌توان از واحدهای ده‌دهی با پایهٔ 1000 یا واحدهای دودویی با پایهٔ 1024 استفاده کرد. بعضی نرم‌افزارها مقدار دودویی را با برچسب ده‌دهی نشان می‌دهند؛ این ابزار دو پایه را مقایسه می‌کند.',
            "steps" => [
                "عدد و واحد مبدأ را وارد کنید.",
                "معادل در همه‌ی واحدها بلافاصله محاسبه می‌شود.",
                "گزینه‌ی SI را بزنید تا مبنا از ۱۰۲۴ به ۱۰۰۰ برود و تفاوت نتیجه را ببینید.",
            ],
            "faq" => [
                ["q" => "چرا هارد یک ترابایتی من ۹۳۱ گیگابایت نشان می‌دهد؟", "a" => 'ترابایت ده‌دهی برابر 1000 به توان چهار بایت است. تقسیم همان تعداد بایت بر 1024 به توان سه، حدود 931 GiB می‌دهد. بعضی نرم‌افزارها این مقدار دودویی را با برچسب GB نشان می‌دهند.'],
                ["q" => "تفاوت KB و KiB چیست؟", "a" => 'KiB دقیقاً 1024 بایت است. کیلوبایت ده‌دهی (kB که اغلب KB نوشته می‌شود) 1000 بایت است. KiB، ‏MiB و GiB صراحتاً واحدهای دودویی را مشخص می‌کنند.'],
                ["q" => "پهنای باند را با کدام مبنا حساب کنم؟", "a" => "سرعت شبکه معمولاً با بیت بر ثانیه و مبنای ۱۰۰۰ بیان می‌شود. توجه کنید که هشت بیت یک بایت است، پس اتصال ۱۰۰ مگابیتی در بهترین حالت حدود ۱۲٫۵ مگابایت در ثانیه می‌دهد."],
            ],
        ],
        "en" => [
            "intro" => 'File sizes can use decimal units based on 1000 or binary units based on 1024. Different software may label binary values as if they were decimal; this tool lets you compare the two bases.',
            "steps" => [
                "Enter a value and its source unit.",
                "Equivalents in every unit are computed instantly.",
                "Toggle the SI option to move the base from 1024 to 1000 and watch the figures change.",
            ],
            "faq" => [
                ["q" => "Why does my 1 TB drive show as 931 GB?", "a" => 'A decimal terabyte is 1000 to the fourth power bytes. Dividing the same byte count by 1024 to the third power gives about 931 GiB. Some software labels that binary quantity as GB.'],
                ["q" => "What is the difference between KB and KiB?", "a" => 'KiB is exactly 1024 bytes. A decimal kilobyte (kB, often shown as KB) is 1000 bytes. KiB, MiB and GiB explicitly indicate binary units.'],
                ["q" => "Which base applies to bandwidth?", "a" => "Network speed is normally quoted in bits per second, base 1000. Remember eight bits make a byte, so a 100 Mbit connection tops out around 12.5 MB per second."],
            ],
        ],
        "tr" => [
            "intro" => 'Dosya boyutları, tabanı 1000 olan ondalık veya tabanı 1024 olan ikili birimlerle gösterilebilir. Bazı yazılımlar ikili değerleri ondalık etiketle gösterir; araç iki tabanı karşılaştırmanızı sağlar.',
            "steps" => [
                "Bir değer ve kaynak birimini girin.",
                "Tüm birimlerdeki karşılıklar anında hesaplanır.",
                "SI seçeneğini işaretleyerek tabanı 1024'ten 1000'e alın ve değerlerin nasıl değiştiğini görün.",
            ],
            "faq" => [
                ["q" => "1 TB diskim neden 931 GB görünüyor?", "a" => 'Ondalık terabayt, 1000 üzeri dört bayttır. Aynı bayt sayısı 1024 üzeri üçe bölününce yaklaşık 931 GiB olur. Bazı yazılımlar bu ikili değeri GB etiketiyle gösterir.'],
                ["q" => "KB ile KiB arasındaki fark nedir?", "a" => 'KiB tam olarak 1024 bayttır. Ondalık kilobayt (kB, çoğu yerde KB olarak gösterilir) 1000 bayttır. KiB, MiB ve GiB gösterimleri ikili birimleri açıkça belirtir.'],
                ["q" => "Bant genişliği için hangi taban geçerli?", "a" => "Ağ hızı normalde saniyede bit ve 1000 tabanıyla belirtilir. Sekiz bitin bir bayt ettiğini unutmayın, yani 100 Mbit bağlantı en fazla saniyede yaklaşık 12,5 MB verir."],
            ],
        ],
    ],


    'barcode-generator' => [
        'ru' => [
            'intro' => 'В режиме Code 128 набор C упаковывает пару цифр в один символ данных. Инструмент сам выбирает наборы, добавляет контрольную сумму и оставляет пустые поля. Сохраняйте эти поля при печати.',
            'steps' => [
                0 => 'Введите текст или число, которое хотите закодировать.',
                1 => 'Выберите стандарт Code 128 или EAN-13.',
                2 => 'Настройте ширину модуля и высоту штрихов ползунками.',
                3 => 'Чтобы напечатать данные под штрихами, включите читаемую подпись.',
                4 => 'Нажмите «Скачать PNG», чтобы сохранить штрихкод.',
            ],
            'faq' => [
                0 => [
                    'q' => 'Почему не принимаются буквы с диакритикой или нелатинский текст?',
                    'a' => 'Кодировщик Code 128 этого инструмента принимает коды ASCII 0–127. Буквы с диакритикой и нелатинские символы не поддерживаются; для текста Unicode попробуйте QR-код.',
                ],
                1 => [
                    'q' => 'Чем отличаются наборы A, B и C?',
                    'a' => 'В наборе A есть заглавные буквы и управляющие символы; в B — буквы обоих регистров; C кодирует пары цифр. Инструмент сам выбирает и показывает использованные наборы.',
                ],
                2 => [
                    'q' => 'Нужно ли вводить контрольную цифру EAN-13 самостоятельно?',
                    'a' => 'Нет. Введите 12 цифр, и последняя будет рассчитана по чередующимся весам 1 и 3. Если введены все 13 цифр, инструмент проверит контрольную цифру и покажет правильную при несовпадении.',
                ],
                3 => [
                    'q' => 'Почему распечатанный штрихкод не считывается?',
                    'a' => 'Проверьте, не обрезаны ли пустые поля и не стал ли PNG растянутым или размытым при изменении размера. При необходимости увеличьте ширину модуля до экспорта, а затем проверьте отпечаток нужного размера реальным сканером.',
                ],
            ],
        ],
        'az' => [
            'intro' => 'Code 128 rejimində C dəsti iki rəqəmi bir məlumat simvolunda kodlayır. Alət kod dəstlərini avtomatik seçir, yoxlama cəmi və boş kənar zolaqları əlavə edir. Çap edərkən bu zolaqları saxlayın.',
            'steps' => [
                0 => 'Kodlaşdırmaq istədiyiniz mətni və ya rəqəmi yazın.',
                1 => 'Ştrix-kod növü kimi Code 128 və ya EAN-13 seçin.',
                2 => 'Modulun enini və çubuqların hündürlüyünü sürgülərlə seçin.',
                3 => 'Məlumatı zolaqların altında göstərmək üçün oxunaqlı mətn seçimini aktiv edin.',
                4 => 'Ştrix-kodu saxlamaq üçün «PNG endir» düyməsinə basın.',
            ],
            'faq' => [
                0 => [
                    'q' => 'Vurğu işarəli hərflər və ya Latın əlifbası xaricindəki mətn niyə qəbul olunmur?',
                    'a' => 'Alətin Code 128 kodlayıcısı ASCII 0–127 aralığını qəbul edir. Diakritik işarəli hərflər və Latın əlifbası xaricindəki yazı qəbul edilmir; Unicode mətn üçün QR kodu sınayın.',
                ],
                1 => [
                    'q' => 'A, B və C kod dəstləri arasında hansı fərq var?',
                    'a' => 'A dəstində böyük hərflər və idarəetmə simvolları, B dəstində böyük və kiçik hərflər var; C dəsti rəqəm cütlərini kodlayır. Alət kod dəstlərini özü seçir və göstərir.',
                ],
                2 => [
                    'q' => 'EAN-13 yoxlama rəqəmini özüm daxil etməliyəm?',
                    'a' => 'Xeyr. 12 rəqəm daxil edin; sonuncu rəqəm 1 və 3 çəkiləri növbələşdirilərək hesablanır. Bütün 13 rəqəmi daxil etsəniz, alət yoxlama rəqəmini yoxlayır və uyğunsuzluqda düzgün dəyəri göstərir.',
                ],
                3 => [
                    'q' => 'Çap edilmiş ştrix-kodum niyə oxunmur?',
                    'a' => 'Boş kənarların kəsilmədiyini, PNG ölçüsü dəyişəndə təsvirin pozulmadığını və bulanıqlaşmadığını yoxlayın. Lazımdırsa, ixracdan əvvəl modulun enini artırın, sonra hədəf ölçüdə çapı istifadə edəcəyiniz skanerlə sınayın.',
                ],
            ],
        ],
        'fr' => [
            'intro' => 'En Code 128, le jeu C code une paire de chiffres dans un seul symbole de données. L’outil sélectionne les jeux automatiquement, calcule le contrôle et ajoute des marges blanches. Conservez ces marges à l’impression.',
            'steps' => [
                0 => 'Saisissez le texte ou le nombre à encoder.',
                1 => 'Choisissez la symbologie Code 128 ou EAN-13.',
                2 => 'Réglez la largeur du module et la hauteur des barres avec les curseurs.',
                3 => 'Cochez l’option de texte lisible pour afficher les données sous les barres.',
                4 => 'Cliquez sur « Télécharger le PNG » pour enregistrer le code-barres.',
            ],
            'faq' => [
                0 => [
                    'q' => 'Pourquoi les lettres accentuées ou les caractères non latins sont-ils refusés ?',
                    'a' => 'L’encodeur Code 128 de cet outil accepte les codes ASCII 0–127. Les caractères accentués et non latins sont refusés ; essayez un code QR pour le texte Unicode.',
                ],
                1 => [
                    'q' => 'Quelle différence entre les jeux de codes A, B et C ?',
                    'a' => 'Le jeu A inclut les majuscules et les caractères de contrôle, le jeu B les deux casses, et le jeu C code des paires de chiffres. L’outil choisit et affiche automatiquement les jeux utilisés.',
                ],
                2 => [
                    'q' => 'Dois-je saisir moi-même le chiffre de contrôle EAN-13 ?',
                    'a' => 'Non. Saisissez 12 chiffres : le dernier est calculé avec les coefficients 1 et 3 en alternance. Si vous saisissez les 13 chiffres, l’outil vérifie le dernier et indique la valeur correcte en cas d’erreur.',
                ],
                3 => [
                    'q' => 'Pourquoi mon code-barres imprimé ne se lit-il pas ?',
                    'a' => 'Vérifiez que les marges blanches n’ont pas été coupées et que le PNG n’a pas été déformé ou flouté lors du redimensionnement. Augmentez au besoin la largeur du module avant l’export, puis essayez l’impression à la taille voulue avec le lecteur réel.',
                ],
            ],
        ],
        'ar' => [
            'intro' => 'يستخدم خيار Code 128 المجموعة C لترميز زوج من الأرقام في رمز بيانات واحد. تختار الأداة مجموعات الترميز تلقائيًا وتضيف قيمة تحقق وهوامش فارغة. احتفظ بتلك الهوامش عند الطباعة.',
            'steps' => [
                0 => 'اكتب النص أو العدد الذي تريد ترميزه.',
                1 => 'اختر نظام الترميز Code 128 أو EAN-13.',
                2 => 'اضبط عرض الوحدة وارتفاع الأشرطة باستخدام أشرطة التمرير.',
                3 => 'فعّل خيار النص المقروء لطباعة البيانات تحت الأشرطة.',
                4 => 'اضغط «تنزيل PNG» لحفظ الرمز الشريطي.',
            ],
            'faq' => [
                0 => [
                    'q' => 'لماذا لا تُقبل الحروف ذات العلامات أو النصوص المكتوبة بغير اللاتينية؟',
                    'a' => 'يقبل مرمّز Code 128 في هذه الأداة رموز ASCII من 0 إلى 127. تُرفض الأحرف ذات العلامات والكتابات غير اللاتينية؛ جرّب رمز QR لنصوص Unicode.',
                ],
                1 => [
                    'q' => 'ما الفرق بين مجموعات الترميز A وB وC؟',
                    'a' => 'تضم المجموعة A الحروف الكبيرة ومحارف التحكم، وتضم B الحروف الكبيرة والصغيرة، وترمّز C أزواج الأرقام. تختار الأداة المجموعات وتعرضها تلقائيًا.',
                ],
                2 => [
                    'q' => 'هل يجب إدخال رقم التحقّق في EAN-13 بنفسي؟',
                    'a' => 'لا. أدخل 12 رقمًا لتحسب الأداة الأخير بأوزان 1 و3 بالتناوب. إذا أدخلت الأرقام الـ13 كلّها، تتحقّق الأداة من الرقم الأخير وتعرض القيمة الصحيحة إذا اختلفت.',
                ],
                3 => [
                    'q' => 'لماذا لا يُقرأ الرمز الشريطي بعد طباعته؟',
                    'a' => 'تأكّد من عدم قص الهوامش الفارغة أو تشويه صورة PNG أو طمسها عند تغيير الحجم. زد عرض الوحدة قبل التصدير عند الحاجة، ثم جرّب قراءة نسخة مطبوعة بالمقاس النهائي باستخدام الماسح الفعلي.',
                ],
            ],
        ],
        'fa' => [
            'intro' => 'گزینهٔ Code 128 با مجموعهٔ C یک جفت رقم را در یک نماد داده کدگذاری می‌کند. ابزار مجموعه‌ها را خودکار انتخاب می‌کند، رقم کنترل و حاشیهٔ خالی اضافه می‌کند. حاشیه‌ها را هنگام چاپ برش نزنید.',
            'steps' => [
                'متن یا عدد را در کادر ورودی بنویسید.',
                'استاندارد را روی Code 128 یا EAN-13 بگذارید.',
                'عرض ماژول و ارتفاع میله را با اسلایدرها تنظیم کنید.',
                'تیک متن خوانا را بزنید تا داده زیر میله‌ها چاپ شود.',
                'با دکمه دانلود، خروجی را به صورت PNG ذخیره کنید.',
            ],
            'faq' => [
                ['q' => 'چرا با متن فارسی بارکد ساخته نمی‌شود؟', 'a' => 'پیاده‌سازی Code 128 در این ابزار فقط کدهای ASCII از 0 تا 127 را می‌پذیرد. حروف اعراب‌دار و خط‌های غیرلاتین پذیرفته نمی‌شوند؛ برای متن یونی‌کد از QR استفاده کنید.'],
                ['q' => 'فرق کدست A، B و C چیست و کدام را انتخاب کنم؟', 'a' => 'مجموعهٔ A حروف بزرگ و نویسه‌های کنترلی، مجموعهٔ B حروف بزرگ و کوچک و مجموعهٔ C جفت‌رقم‌ها را کدگذاری می‌کند. ابزار مجموعه‌ها را خودکار انتخاب و نمایش می‌دهد.'],
                ['q' => 'برای EAN-13 باید رقم کنترل را هم وارد کنم؟', 'a' => 'نه. اگر ۱۲ رقم بدهید، رقم سیزدهم با فرمول وزنی ۱ و ۳ محاسبه و اضافه می‌شود. اگر هر ۱۳ رقم را وارد کنید، ابزار رقم کنترل شما را بررسی می‌کند و اگر غلط باشد مقدار درست را نشان می‌دهد.'],
                ['q' => 'چرا بارکدی که چاپ کردم اسکن نمی‌شود؟', 'a' => 'مطمئن شوید حاشیه‌های خالی بریده نشده و PNG هنگام تغییر اندازه کشیده یا تار نشده است. در صورت نیاز، پیش از خروجی پهنای ماژول را بیشتر کنید و نسخهٔ چاپی در اندازهٔ نهایی را با اسکنر واقعی امتحان کنید.'],
            ],
        ],
        'en' => [
            'intro' => 'The Code 128 option uses code set C to encode a pair of digits in one data symbol. The tool selects code sets automatically, adds a checksum and includes blank margins. Keep those margins when you print.',
            'steps' => [
                'Type the text or number you want to encode.',
                'Choose Code 128 or EAN-13 as the symbology.',
                'Set the module width and bar height with the sliders.',
                'Tick the readable-text option to print the data under the bars.',
                'Hit Download PNG to save the barcode.',
            ],
            'faq' => [
                ['q' => 'Why does my accented or non-Latin text fail?', 'a' => 'This tool’s Code 128 encoder accepts ASCII codes 0–127. Accented letters and non-Latin scripts are rejected; try a QR code for Unicode text.'],
                ['q' => 'What is the difference between code sets A, B and C?', 'a' => 'Set A includes letters in uppercase and control characters; set B includes both cases; set C encodes digit pairs. This tool chooses automatically and shows the code sets it selected.'],
                ['q' => 'Do I have to supply the EAN-13 check digit myself?', 'a' => 'No. Enter 12 digits and the thirteenth is derived with the alternating 1 and 3 weighting. Enter all 13 and the tool validates your check digit instead, reporting the correct value when it disagrees.'],
                ['q' => 'My printed barcode will not scan. What went wrong?', 'a' => 'Check that the blank margins were not trimmed and that the PNG was not distorted or blurred when resized. Choose a larger module width before exporting if needed, then test a print at the intended size with the actual scanner.'],
            ],
        ],
        'tr' => [
            'intro' => 'Code 128 seçeneği, C kümesiyle iki rakamı tek veri sembolüne kodlar. Araç kod kümelerini otomatik seçer, kontrol toplamı ile boş kenar payları ekler. Yazdırırken bu payları koruyun.',
            'steps' => [
                'Kodlamak istediğiniz metni veya sayıyı yazın.',
                'Standart olarak Code 128 veya EAN-13 seçin.',
                'Modül genişliğini ve çubuk yüksekliğini kaydırıcılarla ayarlayın.',
                'Verinin çubukların altına yazılması için okunabilir metin kutusunu işaretleyin.',
                'PNG indir düğmesiyle barkodu kaydedin.',
            ],
            'faq' => [
                ['q' => 'Türkçe karakterli metin neden çalışmıyor?', 'a' => 'Bu aracın Code 128 kodlayıcısı 0–127 arasındaki ASCII kodlarını kabul eder. Aksanlı harfler ve Latin dışı alfabeler kabul edilmez; Unicode metin için QR kodu deneyin.'],
                ['q' => 'A, B ve C kod setleri arasındaki fark nedir?', 'a' => 'A kümesi büyük harfleri ve denetim karakterlerini; B kümesi büyük ve küçük harfleri; C kümesi rakam çiftlerini kodlar. Araç kümeleri otomatik seçer ve seçimlerini gösterir.'],
                ['q' => 'EAN-13 kontrol hanesini kendim girmeli miyim?', 'a' => 'Hayır. 12 hane girerseniz on üçüncü hane, dönüşümlü 1 ve 3 ağırlıklandırmasıyla hesaplanıp eklenir. 13 hanenin tamamını girerseniz araç sizin kontrol hanenizi doğrular ve uyuşmadığında doğru değeri bildirir.'],
                ['q' => 'Yazdırdığım barkod neden okunmuyor?', 'a' => 'Boş kenar paylarının kesilmediğini, PNG\'nin boyutlandırma sırasında bozulmadığını ya da bulanıklaşmadığını kontrol edin. Gerekirse dışa aktarmadan önce modül genişliğini artırın, ardından hedef boyuttaki baskıyı asıl tarayıcıyla deneyin.'],
            ],
        ],
    ],

    'border-radius-generator' => [
        'ru' => [
            'intro' => 'Процентный border-radius рассчитывается отдельно по ширине и высоте, поэтому 50% превращает прямоугольник в эллипс, а не в круг. Косая черта (/) разделяет горизонтальные и вертикальные радиусы каждого угла. Инструмент даёт настроить все углы, в том числе 8 значений в эллиптическом режиме, и показывает результат вместе с CSS.',
            'steps' => [
                0 => 'Выберите простой или эллиптический режим и единицы px либо %.',
                1 => 'Двигайте ползунки углов и следите за изменением формы.',
                2 => 'Для начала выберите готовую форму: капсулу, сквиркл или произвольное пятно.',
                3 => 'Свяжите углы, чтобы менять их все одновременно.',
                4 => 'Скопируйте правило border-radius прямо в таблицу стилей.',
            ],
            'faq' => [
                0 => [
                    'q' => 'Почему border-radius: 50% не превращает прямоугольную кнопку в круг?',
                    'a' => 'Проценты применяются отдельно к ширине и высоте, поэтому прямоугольник становится эллипсом. Для формы капсулы задайте радиус в px больше половины короткой стороны или выберите готовую «Капсулу».',
                ],
                1 => [
                    'q' => 'Что делает косая черта (/) в значении border-radius?',
                    'a' => 'До черты идут горизонтальные радиусы углов, после неё — вертикальные. Независимая настройка даёт плавные углы, из которых удобно собирать органические формы.',
                ],
                2 => [
                    'q' => 'Это настоящие сквирклы, как у Apple?',
                    'a' => 'Нет. Настоящий сквиркл — это суперэллипс, который нельзя точно повторить через border-radius. Инструмент даёт близкий по виду результат силами браузера, без SVG и clip-path.',
                ],
                3 => [
                    'q' => 'В каком порядке идут четыре значения?',
                    'a' => 'Верхний левый, верхний правый, нижний правый, нижний левый — по часовой стрелке. Совпадающие значения инструмент автоматически сокращает.',
                ],
            ],
        ],
        'az' => [
            'intro' => 'CSS-də faizlə verilən border-radius hər ox üzrə ayrıca hesablanır. Buna görə 50% düzbucaqlıda dairə deyil, ellips yaradır. Kəsr xətti (/) hər küncün üfüqi və şaquli radiuslarını ayırır. Alət bütün küncləri, o cümlədən elliptik rejimdə 8 dəyəri tənzimləməyə, nəticəni görməyə və CSS kodunu kopyalamağa imkan verir.',
            'steps' => [
                0 => 'Sadə və ya elliptik rejimi, sonra px və ya % vahidini seçin.',
                1 => 'Künclərin sürgülərini sürüşdürün və önizləmədə formanın dəyişməsinə baxın.',
                2 => 'Başlanğıc üçün kapsul, yumru kvadrat və ya sərbəst forma şablonunu seçin.',
                3 => 'Bütün küncləri eyni vaxtda dəyişmək üçün «Küncləri əlaqələndir» seçimini aktiv edin.',
                4 => 'Yaradılan border-radius qaydasını birbaşa üslub faylına köçürün.',
            ],
            'faq' => [
                0 => [
                    'q' => 'border-radius: 50% niyə düzbucaqlı düyməni dairəyə çevirmir?',
                    'a' => 'Faizlər enə və hündürlüyə ayrı-ayrılıqda tətbiq olunur, buna görə kvadrat olmayan forma ellipsə çevrilir. Kapsul almaq üçün qısa tərəfin yarısından böyük px dəyəri seçin və ya kapsul şablonuna basın.',
                ],
                1 => [
                    'q' => 'border-radius dəyərində kəsr xəttinin (/) rolu nədir?',
                    'a' => 'Xətdən əvvəl üfüqi, sonra isə şaquli künc radiusları yazılır. Bu ayrılıq yumşaq və sərbəst formalı künclər yaratmağa imkan verir.',
                ],
                2 => [
                    'q' => 'Bunlar Apple üslubundakı həqiqi squircle formalarıdır?',
                    'a' => 'Xeyr. Əsl squircle superellipsdir və onu border-radius ilə eynilə yaratmaq mümkün deyil. Bu alət SVG və ya clip-path tələb etməyən, brauzerin çəkdiyi yaxın bir görünüş verir.',
                ],
                3 => [
                    'q' => 'Dörd dəyər hansı ardıcıllıqla yazılır?',
                    'a' => 'Yuxarı sol, yuxarı sağ, aşağı sağ, aşağı sol — yuxarı soldan saat əqrəbi istiqamətində. Dəyərlər təkrarlanırsa, alət yazılışı avtomatik qısaldır.',
                ],
            ],
        ],
        'fr' => [
            'intro' => 'En CSS, les pourcentages de border-radius sont calculés séparément sur chaque axe. Sur un rectangle, 50% forme donc une ellipse. La barre oblique (/) sépare les rayons horizontaux et verticaux de chaque coin. Ajustez les quatre coins, y compris en mode elliptique à 8 valeurs, et copiez le CSS de l’aperçu.',
            'steps' => [
                0 => 'Choisissez le mode Simple ou Elliptique ainsi que l’unité px ou %.',
                1 => 'Déplacez les curseurs des coins et observez la forme changer en direct.',
                2 => 'Partez d’une forme prédéfinie : pilule, carré arrondi ou forme organique.',
                3 => 'Activez la liaison des coins pour les déplacer tous ensemble.',
                4 => 'Copiez la règle border-radius générée dans votre feuille de style.',
            ],
            'faq' => [
                0 => [
                    'q' => 'Pourquoi border-radius: 50% ne rend-il pas mon bouton rectangulaire circulaire ?',
                    'a' => 'Les pourcentages s’appliquent séparément à la largeur et à la hauteur : un rectangle devient une ellipse. Pour une forme de pilule, utilisez une valeur en px supérieure à la moitié du petit côté, ou choisissez le préréglage Pilule.',
                ],
                1 => [
                    'q' => 'À quoi sert la barre oblique (/) dans une valeur de border-radius ?',
                    'a' => 'Les valeurs avant la barre donnent les rayons horizontaux de chaque coin, celles après la barre les rayons verticaux. Cette séparation permet de créer des contours organiques.',
                ],
                2 => [
                    'q' => 'S’agit-il de vrais squircles comme ceux d’Apple ?',
                    'a' => 'Non. Un vrai squircle est une superellipse que border-radius ne reproduit pas exactement. L’outil donne un effet proche, pris en charge par le navigateur sans SVG ni clip-path.',
                ],
                3 => [
                    'q' => 'Dans quel ordre placer les quatre valeurs ?',
                    'a' => 'En haut à gauche, en haut à droite, en bas à droite, en bas à gauche : dans le sens horaire depuis le coin supérieur gauche. L’outil abrège la règle lorsque les valeurs le permettent.',
                ],
            ],
        ],
        'ar' => [
            'intro' => 'تُحسب نسب border-radius في CSS لكل محور على حدة؛ لذلك ينتج عن 50% على مستطيل شكل إهليلجي لا دائرة. تفصل الشرطة المائلة (/) أنصاف الأقطار الأفقية والرأسية لكل زاوية. تحكّم في الزوايا الأربع، أو استخدم الوضع الإهليلجي ذي 8 قيم، وعاين النتيجة وانسخ CSS.',
            'steps' => [
                0 => 'اختر الوضع البسيط أو الإهليلجي، وحدّد الوحدة px أو %.',
                1 => 'حرّك أشرطة التحكم في الزوايا وراقب تغيّر الشكل في المعاينة المباشرة.',
                2 => 'اختر شكلًا جاهزًا للبدء، مثل الكبسولة أو المربّع المستدير أو الشكل العضوي.',
                3 => 'فعّل ربط الزوايا لتحريكها الأربع معًا.',
                4 => 'انسخ قاعدة border-radius الناتجة مباشرةً إلى ورقة الأنماط.',
            ],
            'faq' => [
                0 => [
                    'q' => 'لماذا لا يحوّل border-radius: 50% الزر المستطيل إلى دائرة؟',
                    'a' => 'تُطبَّق النسب على العرض والارتفاع كلًّا على حدة، فيصبح العنصر غير المربّع إهليلجيًا. للحصول على شكل كبسولة، استخدم قيمة px أكبر من نصف الضلع الأقصر أو اختر إعداد الكبسولة.',
                ],
                1 => [
                    'q' => 'ماذا تفعل الشرطة المائلة (/) في قيمة border-radius؟',
                    'a' => 'تحدّد القيم قبل الشرطة أنصاف الأقطار الأفقية لكل زاوية، وتحدّد القيم بعدها أنصاف الأقطار الرأسية. يتيح هذا الفصل تشكيل حواف عضوية.',
                ],
                2 => [
                    'q' => 'هل هذه أشكال squircle مطابقة لأشكال Apple؟',
                    'a' => 'لا. شكل squircle الحقيقي منحنى فائق الإهليلج لا يمكن مطابقته بخاصية border-radius. تعطي الأداة شكلًا قريبًا يدعمه المتصفّح دون SVG أو clip-path.',
                ],
                3 => [
                    'q' => 'ما ترتيب القيم الأربع؟',
                    'a' => 'أعلى اليسار، ثم أعلى اليمين، ثم أسفل اليمين، ثم أسفل اليسار، مع عقارب الساعة. تختصر الأداة القاعدة تلقائيًا عند تكرار بعض القيم.',
                ],
            ],
        ],
        'fa' => [
            'intro' => 'در CSS مقدارهای درصدی border-radius نسبت به هر محور جداگانه محاسبه می‌شوند؛ یعنی ۵۰٪ روی یک مستطیل به‌جای دایره یک بیضی می‌سازد. با نویسهٔ اسلش (/) هم می‌توانید شعاع افقی و عمودی هر گوشه را جدا تعیین کنید و همین راز ساختن شکل‌های ارگانیک و حبابی است. این ابزار هر چهار گوشه و حالت هشت‌مقداری بیضوی را با پیش‌نمایش زنده در اختیارتان می‌گذارد و کد آمادهٔ کپی را همان لحظه می‌سازد.',
            'steps' => [
                'حالت ساده یا بیضوی را انتخاب کنید و واحد px یا درصد را تعیین کنید.',
                'اسلایدرِ هر گوشه را بکشید و تغییر شکل جعبه را زنده ببینید.',
                'برای شروع سریع یکی از شکل‌های آماده مثل قرصی، مربع‌گِرد یا حبابی را بزنید.',
                'با گزینهٔ قفل گوشه‌ها هر چهار گوشه را هم‌زمان و یکسان تنظیم کنید.',
                'کد border-radius تولیدشده را با دکمهٔ کپی بردارید و در پروژه بگذارید.',
            ],
            'faq' => [
                ['q' => 'چرا border-radius: 50% روی دکمهٔ مستطیلی دایره نمی‌سازد؟', 'a' => 'چون درصدها نسبت به عرض و ارتفاع به‌طور جداگانه اعمال می‌شوند و روی عنصر غیرمربع نتیجه بیضی است. برای گوشهٔ کاملاً گرد (شکل قرصی) از مقدار px بزرگ‌تر از نصف کوچک‌ترین ضلع استفاده کنید یا شکل آمادهٔ «قرصی» را بزنید.'],
                ['q' => 'اسلش (/) در مقدار border-radius چه‌کار می‌کند؟', 'a' => 'مقدارهای پیش از اسلش شعاع افقیِ گوشه‌ها و مقدارهای پس از آن شعاع عمودی آن‌ها هستند. همین جداسازی است که ساخت گوشه‌های حبابی و ارگانیک را ممکن می‌کند.'],
                ['q' => 'آیا این شکل‌های حبابی همان squircle واقعی اپل هستند؟', 'a' => 'خیر. squircle واقعی یک اَبَربیضی (superellipse) است و با border-radius دقیق ساخته نمی‌شود؛ خروجی این ابزار تقریبی نزدیک و کاملاً سازگار با مرورگرهاست، بدون نیاز به SVG یا clip-path.'],
                ['q' => 'ترتیب چهار مقدار border-radius چگونه است؟', 'a' => 'به‌ترتیب بالا-چپ، بالا-راست، پایین-راست، پایین-چپ و ساعت‌گرد از گوشهٔ بالا-چپ. هرگاه بعضی مقدارها برابر باشند، ابزار به‌صورت خودکار کد را کوتاه می‌کند.'],
            ],
        ],
        'en' => [
            'intro' => 'In CSS, percentage border-radius values are resolved against each axis independently, so 50% on a rectangle produces an ellipse rather than a circle. The slash syntax (/) lets you set the horizontal and vertical radius of every corner separately, which is exactly how organic blob shapes are built. This generator exposes all four corners plus the 8-value elliptical mode with a live preview and copy-ready CSS.',
            'steps' => [
                'Pick Simple or Elliptical mode and choose px or % as the unit.',
                'Drag each corner slider and watch the preview box reshape live.',
                'Hit a preset shape — pill, squircle or blob — for an instant starting point.',
                'Turn on Link corners to move all four corners together in lockstep.',
                'Copy the generated border-radius rule straight into your stylesheet.',
            ],
            'faq' => [
                ['q' => "Why doesn't border-radius: 50% make my rectangular button a circle?", 'a' => 'Percentages apply to width and height separately, so on a non-square element you get an ellipse. For a true stadium/pill shape use a px value larger than half the shorter side, or click the Pill preset.'],
                ['q' => 'What does the slash (/) do in a border-radius value?', 'a' => 'Values before the slash are the horizontal radii and values after it are the vertical radii of each corner. That split is what makes organic, blob-like corners possible.'],
                ['q' => 'Are these blobs real Apple squircles?', 'a' => 'No. A true squircle is a superellipse and cannot be reproduced exactly with border-radius; this tool gives a close, fully browser-native approximation with no SVG or clip-path needed.'],
                ['q' => 'What order are the four values in?', 'a' => 'Top-left, top-right, bottom-right, bottom-left — clockwise from the top-left corner. When some values match, the tool automatically shortens the output.'],
            ],
        ],
        'tr' => [
            'intro' => 'CSS icinde yuzde cinsinden border-radius degerleri her ekseni ayri hesaplar; yani bir dikdortgende yuzde 50 daire degil elips uretir. Egik cizgi (/) soz dizimiyle her kosenin yatay ve dikey yaricapini ayri ayri verebilir, organik damla sekilleri tam olarak boyle olusturulur. Bu arac dort koseyi ve sekiz degerli eliptik modu canli onizleme ve kopyalanabilir CSS ile sunar.',
            'steps' => [
                'Basit veya Eliptik modu secin ve birim olarak px ya da yuzde belirleyin.',
                'Her kose kaydiricisini surukleyin ve onizleme kutusunun canli degistigini gorun.',
                'Hap, kare-daire veya damla gibi hazir bir sekle tiklayarak hizli baslayin.',
                'Koseleri bagla secenegini acarak dort koseyi ayni anda ve esit ayarlayin.',
                'Uretilen border-radius kuralini kopyalayip stil dosyaniza yapistirin.',
            ],
            'faq' => [
                ['q' => 'border-radius: 50% neden dikdortgen dugmemi daire yapmiyor?', 'a' => 'Yuzdeler genislik ve yukseklige ayri uygulanir, bu yuzden kare olmayan bir ogede elips elde edersiniz. Gercek hap sekli icin kisa kenarin yarisindan buyuk bir px degeri kullanin ya da Hap hazir seklini secin.'],
                ['q' => 'border-radius degerindeki egik cizgi (/) ne ise yarar?', 'a' => 'Egik cizgiden onceki degerler yatay yaricap, sonraki degerler dikey yaricaptir. Bu ayrim organik damla koselerini mumkun kilar.'],
                ['q' => 'Bu damlalar gercek Apple kare-daireleri mi?', 'a' => 'Hayir. Gercek bir squircle bir superelipstir ve border-radius ile birebir uretilemez; bu arac SVG veya clip-path olmadan tarayiciya tam uyumlu yakin bir yaklasim verir.'],
                ['q' => 'Dort deger hangi sirada yazilir?', 'a' => 'Ust sol, ust sag, alt sag, alt sol — ust sol koseden saat yonunde. Bazi degerler esit oldugunda arac ciktiyi otomatik kisaltir.'],
            ],
        ],
    ],

    'clip-path-generator' => [
        'ru' => [
            'intro' => 'Свойство clip-path меняет видимую область, не меняя размер и положение элемента в раскладке. За пределами отсечения события указателя обычно не срабатывают. Перетаскивайте вершины и копируйте точный CSS для polygon, circle, ellipse или inset. Значения в процентах привязаны к самому элементу и масштабируются вместе с ним.',
            'steps' => [
                0 => 'Выберите многоугольник, круг, эллипс или отступ либо загрузите готовую форму, например звезду или речевое облако.',
                1 => 'Перетаскивайте маркеры на предпросмотре, пока не получите нужную форму.',
                2 => 'В режиме многоугольника добавьте вершину двойным щелчком. Чтобы удалить её, щёлкните по маркеру правой кнопкой.',
                3 => 'При желании выберите своё изображение и посмотрите, как оно обрезается.',
                4 => 'Скопируйте код clip-path и вставьте его в CSS элемента.',
            ],
            'faq' => [
                0 => [
                    'q' => 'Чем clip-path отличается от overflow: hidden?',
                    'a' => 'overflow: hidden обрезает выступающее содержимое по границе блока, в том числе скруглённой. clip-path задаёт видимую геометрическую область, например круг или многоугольник. Раскладка и правила прокрутки элемента при этом не меняются.',
                ],
                1 => [
                    'q' => 'Почему у обрезанного элемента пропала тень box-shadow?',
                    'a' => 'Отсечение может срезать и тень. Поместите элемент во внешний контейнер без отсечения и задайте контейнеру filter: drop-shadow(), чтобы тень повторяла видимый контур.',
                ],
                2 => [
                    'q' => 'Можно ли анимировать clip-path?',
                    'a' => 'Совместимые базовые формы можно интерполировать. Например, два многоугольника плавно переходят друг в друга, если у них одинаковое число вершин и одно правило заливки. Между кругом и многоугольником такого плавного перехода нет.',
                ],
                3 => [
                    'q' => 'Относительно чего считаются проценты?',
                    'a' => 'Проценты считаются от рамки (border-box) самого элемента, а не от страницы или окна. Процентный радиус circle() зависит от обеих сторон элемента; квадратный предпросмотр помогает точно увидеть круг.',
                ],
            ],
        ],
        'az' => [
            'intro' => 'clip-path xüsusiyyəti elementin yerləşdiyi qutunu dəyişmədən görünən sahəni dəyişir. Kəsilmiş sahə adətən göstərici hadisələrini qəbul etmir. Çoxbucaqlının təpələrini önizləmədə sürükləyin və polygon, circle, ellipse və ya inset üçün clip-path kodunu kopyalayın. Faizlər elementin öz ölçüsünə bağlı olduğu üçün forma onunla birlikdə ölçülənir.',
            'steps' => [
                0 => 'Çoxbucaqlı, dairə, ellips və ya kənarlardan içəri kəsim rejimini seçin, yaxud ulduz və söz buludu kimi şablon açın.',
                1 => 'İstədiyiniz formanı alanadək önizləmədəki tutacaqları sürükləyin.',
                2 => 'Çoxbucaqlı rejimində təpə əlavə etmək üçün iki dəfə, onu silmək üçün tutacağın üzərinə sağ düymə ilə klikləyin.',
                3 => 'İstəsəniz, öz şəklinizi seçib kəsimin həqiqi məzmunda necə göründüyünə baxın.',
                4 => 'clip-path kodunu kopyalayıb elementin CSS qaydalarına əlavə edin.',
            ],
            'faq' => [
                0 => [
                    'q' => 'clip-path ilə overflow: hidden arasındakı fərq nədir?',
                    'a' => 'overflow: hidden daşan məzmunu, yuvarlaq da ola bilən qutu sərhədində kəsir. clip-path dairə və ya çoxbucaqlı kimi görünən həndəsi sahə təyin edir; elementin yerləşməsini və sürüşdürmə qaydalarını dəyişmir.',
                ],
                1 => [
                    'q' => 'Kəsilmiş elementdə box-shadow kölgəsi niyə yoxa çıxır?',
                    'a' => 'Kəsim kölgəni də götürə bilər. Kəsilmiş elementi kəsilməmiş bir konteynerə yerləşdirin və filter: drop-shadow() xüsusiyyətini həmin konteynerə tətbiq edin; kölgə görünən konturu izləyəcək.',
                ],
                2 => [
                    'q' => 'clip-path üçün animasiya tətbiq etmək olar?',
                    'a' => 'Uyğun əsas formalar arasında keçid hesablanır. Məsələn, təpə sayı və doldurma qaydası eyni olan iki çoxbucaqlı arasında hamar keçid mümkündür. Dairə ilə çoxbucaqlı arasında belə hamar çevrilmə yoxdur.',
                ],
                3 => [
                    'q' => 'Faiz dəyərləri nəyə nisbətən hesablanır?',
                    'a' => 'Faizlər səhifə və ya brauzer pəncərəsinə deyil, elementin öz border-box ölçüsünə nisbətdir. circle() radiusunun faizi elementin tərəflərindən alınan istinad ölçüsünə bağlıdır; önizləmə buna görə kvadratdır.',
                ],
            ],
        ],
        'fr' => [
            'intro' => 'La propriété clip-path modifie la zone visible sans changer la boîte de mise en page. Les régions découpées ne reçoivent pas les événements de pointeur par défaut. Déplacez les sommets sur l’aperçu et copiez le code pour polygon, circle, ellipse ou inset. Les pourcentages se rapportent à l’élément, ce qui permet à la forme de s’adapter à sa taille.',
            'steps' => [
                0 => 'Choisissez un mode — polygone, cercle, ellipse ou retrait — ou chargez une forme prédéfinie, par exemple une étoile ou une bulle.',
                1 => 'Déplacez les poignées sur l’aperçu jusqu’à obtenir la forme voulue.',
                2 => 'En mode polygone, double-cliquez pour ajouter un sommet ; faites un clic droit sur une poignée pour la supprimer.',
                3 => 'Vous pouvez utiliser votre propre image pour juger du découpage sur un contenu réel.',
                4 => 'Copiez le code clip-path dans les règles CSS de votre élément.',
            ],
            'faq' => [
                0 => [
                    'q' => 'En quoi clip-path diffère-t-il de overflow: hidden ?',
                    'a' => 'overflow: hidden coupe le contenu qui déborde aux bords de la boîte, éventuellement arrondis. clip-path définit une zone visible géométrique, comme un cercle ou un polygone, sans changer la disposition ni les règles de défilement de l’élément.',
                ],
                1 => [
                    'q' => 'Pourquoi mon box-shadow disparaît-il sur un élément découpé ?',
                    'a' => 'Le découpage peut également couper l’ombre. Placez l’élément dans un conteneur qui n’est pas découpé et appliquez filter: drop-shadow() à ce conteneur pour que l’ombre suive la forme visible.',
                ],
                2 => [
                    'q' => 'Peut-on animer clip-path ?',
                    'a' => 'Les formes simples compatibles peuvent être interpolées. Deux polygones peuvent évoluer progressivement s’ils ont le même nombre de sommets et la même règle de remplissage. Un cercle et un polygone ne se transforment pas progressivement l’un en l’autre.',
                ],
                3 => [
                    'q' => 'À quoi se rapportent les pourcentages ?',
                    'a' => 'Ils se rapportent à la boîte de bordure (border-box) de l’élément, et non à la page ni à la fenêtre. Le rayon en pourcentage de circle() dépend d’une dimension de référence calculée à partir de la taille de l’élément ; l’aperçu est carré pour que le cercle s’y affiche correctement.',
                ],
            ],
        ],
        'ar' => [
            'intro' => 'تغيّر خاصية clip-path المنطقة المرئية دون تغيير صندوق العنصر في التخطيط. ولا تستقبل المناطق المقتطعة أحداث المؤشّر افتراضيًا. اسحب رؤوس المضلع فوق المعاينة وانسخ شيفرة clip-path لأشكال polygon وcircle وellipse وinset. ترتبط النسب المئوية بأبعاد العنصر نفسه، فيتكيّف الشكل مع حجمه.',
            'steps' => [
                0 => 'اختر وضع المضلع أو الدائرة أو الإهليلج أو الاقتطاع بالهوامش الداخلية، أو حمّل شكلًا جاهزًا مثل نجمة أو فقاعة كلام.',
                1 => 'اسحب مقابض التحكم على المعاينة إلى أن تصل إلى الشكل المطلوب.',
                2 => 'في وضع المضلع، انقر نقرتين لإضافة رأس، وانقر بزر الفأرة الأيمن على المقبض لإزالته.',
                3 => 'يمكنك اختيار صورتك لمعاينة الاقتطاع على محتوى فعلي.',
                4 => 'انسخ شيفرة clip-path والصقها في CSS الخاص بالعنصر.',
            ],
            'faq' => [
                0 => [
                    'q' => 'ما الفرق بين clip-path وoverflow: hidden؟',
                    'a' => 'تقصّ overflow: hidden المحتوى الزائد عند حدود الصندوق، وقد تكون مستديرة. أمّا clip-path فتحدّد منطقة مرئية هندسية، مثل دائرة أو مضلع، دون تغيير تخطيط العنصر أو قواعد التمرير فيه.',
                ],
                1 => [
                    'q' => 'لماذا يختفي ظل box-shadow عند اقتطاع العنصر؟',
                    'a' => 'قد يقصّ الاقتطاع الظل أيضًا. ضع العنصر المقتطع داخل حاوية غير مقتطعة، وطبّق filter: drop-shadow() على الحاوية ليتبع الظل الشكل المرئي.',
                ],
                2 => [
                    'q' => 'هل يمكن تحريك clip-path؟',
                    'a' => 'يمكن الاستيفاء بين الأشكال الأساسية المتوافقة. فمثلًا يمكن الانتقال بسلاسة بين مضلّعين لهما عدد الرؤوس نفسه وقاعدة التعبئة نفسها. أمّا الدائرة فلا تتحوّل بسلاسة إلى مضلّع بهذا الأسلوب.',
                ],
                3 => [
                    'q' => 'إلى ماذا تُنسب القيم المئوية؟',
                    'a' => 'تُحسب نسبةً إلى صندوق حدود العنصر نفسه (border-box)، لا إلى الصفحة أو نافذة العرض. يرتبط نصف قطر circle() المئوي بقياس مرجعي مشتق من أبعاد العنصر، ولذلك تكون المعاينة مربّعة لتمثيل الدائرة بدقّة.',
                ],
            ],
        ],
        'fa' => [
            'intro' => 'خصوصیت clip-path ناحیه قابل نمایش یک عنصر را می‌بُرد، اما فضای آن را در چیدمان تغییر نمی‌دهد. بخش‌های خارج از ناحیه برش به‌طور پیش‌فرض رویداد اشاره‌گر دریافت نمی‌کنند. با این ابزار رأس‌های چندضلعی را مستقیم روی پیش‌نمایش می‌کشید و کد دقیق clip-path را برای پالیگون، دایره، بیضی و inset می‌گیرید. مقادیر بر حسب درصدِ خودِ عنصر خروجی می‌شوند تا شکل واکنش‌گرا بماند.',
            'steps' => [
                'حالت را انتخاب کنید: چندضلعی، دایره، بیضی یا inset؛ یا شکل آماده‌ای مثل ستاره و حباب گفتار را بارگذاری کنید.',
                'دستگیره‌ها را روی پیش‌نمایش بکشید تا شکل دلخواه ساخته شود.',
                'در حالت چندضلعی با دابل‌کلیک نقطه اضافه و با راست‌کلیک روی دستگیره آن را حذف کنید.',
                'در صورت نیاز تصویر خودتان را بارگذاری کنید تا برش روی محتوای واقعی دیده شود.',
                'کد clip-path را کپی و در استایل عنصر خود قرار دهید.',
            ],
            'faq' => [
                ['q' => 'تفاوت clip-path با overflow: hidden چیست؟', 'a' => 'overflow: hidden محتوای بیرون‌زده را در مرز جعبه، حتی اگر گوشهٔ گرد داشته باشد، می‌برد. clip-path ناحیهٔ قابل‌دیدن هندسی مانند چندضلعی یا دایره تعیین می‌کند؛ چیدمان یا قواعد اسکرول عنصر را عوض نمی‌کند.'],
                ['q' => 'چرا سایهٔ box-shadow روی عنصر بریده‌شده ناپدید می‌شود؟', 'a' => 'برش می‌تواند خود سایه را هم حذف کند. عنصر بریده‌شده را در محفظه‌ای بدون برش قرار دهید و filter: drop-shadow() را به محفظه بدهید تا سایه از شکل قابل‌دیدن پیروی کند.'],
                ['q' => 'آیا می‌توان clip-path را انیمیشن داد؟', 'a' => 'شکل‌های پایهٔ سازگار قابل میان‌یابی‌اند. برای نمونه، دو چندضلعی با تعداد رأس و قاعدهٔ پرکردن یکسان می‌توانند به‌نرمی به هم تبدیل شوند؛ دایره و چندضلعی چنین میان‌یابی‌ای ندارند.'],
                ['q' => 'مقادیر درصدی نسبت به چه چیزی حساب می‌شوند؟', 'a' => 'نسبت به border-box خودِ عنصر، نه صفحه یا ویوپورت. در circle شعاعِ درصدی به یک قطر مرجع بر پایهٔ ابعاد عنصر گره می‌خورد؛ به همین دلیل پیش‌نمایش این ابزار مربع است تا دایره دقیق نمایش داده شود.'],
            ],
        ],
        'en' => [
            'intro' => 'The clip-path property changes the visible region without changing the element’s layout box. Clipped-out regions do not receive pointer events by default. This generator lets you drag polygon vertices straight over the preview and copy exact clip-path code for polygon, circle, ellipse and inset. All values are emitted as percentages of the element itself, so the shape stays responsive.',
            'steps' => [
                'Pick a mode — polygon, circle, ellipse or inset — or load a preset such as star or speech bubble.',
                'Drag the handles over the preview until the shape looks right.',
                'In polygon mode, double-click to add a vertex and right-click a handle to remove it.',
                'Optionally upload your own image so you can see the clip against real content.',
                "Copy the clip-path code and paste it into your element's CSS.",
            ],
            'faq' => [
                ['q' => 'What is the difference between clip-path and overflow: hidden?', 'a' => 'overflow: hidden clips overflowing content at the box boundary, which may be rounded. clip-path defines a geometric visible region such as a polygon or circle; it does not change the element’s layout or scrolling rules.'],
                ['q' => 'Why does my box-shadow disappear on a clipped element?', 'a' => 'The clipping can cut off the shadow too. Wrap the clipped element in an unclipped container and apply filter: drop-shadow() to that wrapper so the shadow can follow the visible shape.'],
                ['q' => 'Can clip-path be animated?', 'a' => 'Compatible basic shapes can be interpolated. For example, two polygons can transition smoothly when they use the same number of vertices and the same fill rule. A circle and a polygon are not interpolated as a smooth morph.'],
                ['q' => 'What are the percentage values relative to?', 'a' => "They resolve against the element's own border-box, not the page or viewport. For circle() the percentage radius is tied to a reference diameter derived from the element's size, which is why this preview is square so the circle renders accurately."],
            ],
        ],
        'tr' => [
            'intro' => 'clip-path bir öğenin görünen alanını kırpar, ancak yerleşimde kapladığı kutuyu değiştirmez. Kırpılan alanlar varsayılan olarak işaretçi olaylarını almaz. Bu arac ile cokgen noktalarini dogrudan onizleme uzerinde surukler ve cokgen, daire, elips ve inset icin tam clip-path kodunu alirsiniz. Tum degerler ogenin kendi boyutuna gore yuzde olarak uretilir, boylece sekil duyarli kalir.',
            'steps' => [
                'Bir mod secin: cokgen, daire, elips veya inset; ya da yildiz veya konusma balonu gibi hazir bir sekil yukleyin.',
                'Sekli istediginiz gibi ayarlamak icin tutamaklari onizleme uzerinde surukleyin.',
                'Cokgen modunda nokta eklemek icin cift tiklayin, silmek icin tutamaga sag tiklayin.',
                'Isterseniz kendi resminizi yukleyin, boylece kirpmayi gercek icerik uzerinde gorursunuz.',
                'clip-path kodunu kopyalayip ogenizin CSS koduna yapistirin.',
            ],
            'faq' => [
                ['q' => 'clip-path ile overflow: hidden arasindaki fark nedir?', 'a' => 'overflow: hidden taşan içeriği, yuvarlatılmış olabilen kutu sınırında keser. clip-path ise çokgen veya daire gibi bir görünür bölge tanımlar; öğenin yerleşimini veya kaydırma kurallarını değiştirmez.'],
                ['q' => 'Kirpilan ogede box-shadow neden kayboluyor?', 'a' => 'Kırpma gölgeyi de kesebilir. Kırpılan öğeyi kırpılmamış bir kapsayıcıya alın ve filter: drop-shadow() özelliğini o kapsayıcıya uygulayın; böylece gölge görünür şekli izler.'],
                ['q' => 'clip-path animasyonlu olabilir mi?', 'a' => 'Uyumlu temel şekiller arasında ara değer hesaplanabilir. Örneğin köşe sayısı ve dolgu kuralı aynı iki çokgen yumuşak geçiş yapabilir. Daire ile çokgen arasında böyle bir geçiş olmaz.'],
                ['q' => 'Yuzde degerleri neye gore hesaplanir?', 'a' => 'Sayfaya veya goruntu alanina degil, ogenin kendi border-box degerine gore cozulur. circle() icin yuzde yaricap, ogenin boyutundan turetilen bir referans capa baglidir; bu nedenle bu onizleme kareyi kullanir ki daire dogru gorunsun.'],
            ],
        ],
    ],

    'color-shades' => [
        'ru' => [
            'intro' => 'Инструмент строит шкалу 50–900, меняя светлоту HSL в сторону белого и чёрного. Для каждой ступени указан контраст с обоими фонами. Одинаковые численные шаги не обязательно выглядят одинаково яркими, поэтому при выборе цвета текста ориентируйтесь на контраст.',
            'steps' => [
                0 => 'Выберите базовый цвет в палитре или введите HEX, RGB либо HSL.',
                1 => 'Задайте имя переменной для обоих вариантов вывода. Недопустимые символы заменяются дефисами.',
                2 => 'Если оттенки слишком яркие, включите смягчение: насыщенность по краям шкалы уменьшится.',
                3 => 'В каждой строке есть HEX и контраст с белым и чёрным. Нажмите HEX, чтобы скопировать выбранный оттенок.',
                4 => 'Скопируйте блок CSS-переменных или фрагмент конфигурации Tailwind из панелей ниже.',
            ],
            'faq' => [
                0 => [
                    'q' => 'Почему оттенки визуально распределены неравномерно?',
                    'a' => 'HSL не учитывает восприятие. Одинаковое изменение светлоты по шкале не гарантирует одинакового визуального шага: при одном L жёлтый или голубой выглядят светлее синего. Для равномерных шагов нужно перцептивное пространство, например OKLCH; здесь практический ориентир — столбец контраста.',
                ],
                1 => [
                    'q' => 'Какой оттенок выбрать для обычного текста?',
                    'a' => 'Для обычного текста ориентируйтесь на контраст не ниже 4.5:1 с реальным фоном. Ступень 500 — базовый цвет, а не гарантия контраста. Проверьте колонку для белого или чёрного фона в зависимости от задачи.',
                ],
                2 => [
                    'q' => 'Почему ступени 50–300 почти не отличаются при светлом исходном цвете?',
                    'a' => 'Это ограничение метода. Базовый цвет всегда на ступени 500. Если его светлота около 90%, до белого остаётся только 10%, и светлые оттенки сближаются. Для более сбалансированной шкалы начните со светлоты 45–60%; значение HSL показано под полем.',
                ],
                3 => [
                    'q' => 'Совпадут ли цвета с палитрами Tailwind?',
                    'a' => 'Нет. Шкала рассчитывается по вашему цвету, а не берётся из палитр Tailwind. Фрагмент JavaScript использует theme.extend.colors; адаптируйте его к синтаксису конфигурации вашей версии Tailwind.',
                ],
            ],
        ],
        'az' => [
            'intro' => 'Alət HSL açıqlığını ağ və ya qara istiqamətində dəyişərək 50–900 rəng şkalası yaradır və hər pillənin hər iki fonla kontrastını göstərir. HSL-də bərabər fərqlər gözə eyni görünməyə bilər; mətn rəngi seçərkən kontrastı əsas götürün.',
            'steps' => [
                0 => 'Rəng seçicisindən əsas rəngi götürün və ya sahəyə HEX, RGB və yaxud HSL yazın.',
                1 => 'Dəyişənin adını təyin edin. Hər iki çıxışda həmin ad işlədilir, icazəsiz simvollar isə defislə əvəzlənir.',
                2 => 'Açıq və tünd çalarlar çox doymuş görünürsə, şkalanın kənarlarında doymanı azaltmaq üçün yumşaltmanı aktiv edin.',
                3 => 'Hər sətirdə HEX-i və ağla qara fondakı kontrastı oxuyun. Tək çaları kopyalamaq üçün HEX üzərinə klikləyin.',
                4 => 'Aşağıdakı bölmələrdən bütün CSS xüsusi xassələr blokunu və ya Tailwind konfiqurasiya fraqmentini kopyalayın.',
            ],
            'faq' => [
                0 => [
                    'q' => 'Pillələr niyə gözə bərabər aralı görünmür?',
                    'a' => 'HSL qavrayışa əsaslanan rəng məkanı deyil. Açıqlıqda bərabər rəqəm fərqi gözdə eyni fərq yaratmır: eyni L dəyərində sarı və açıq mavi göy rəngdən daha parlaq görünür. Həqiqətən bərabər addımlar üçün OKLCH kimi qavrayış məkanı lazımdır; burada obyektiv meyar kontrast nisbəti sütunudur.',
                ],
                1 => [
                    'q' => 'Əsas mətn üçün hansı pilləni seçmək lazımdır?',
                    'a' => 'Normal mətn üçün həqiqətən istifadə ediləcək fonla ən azı 4.5:1 kontrastı hədəfləyin. 500 pilləsi əsas rəngdir, kontrasta zəmanət vermir. Ağ və ya qara fon üçün uyğun sütunu yoxlayın.',
                ],
                2 => [
                    'q' => 'Açıq rənglə başlayanda 50–300 pillələri niyə bir-birinə bənzəyir?',
                    'a' => 'Bu metodun məhdudiyyətidir. Əsas rəng həmişə 500 pilləsidir. Açıqlığı təxminən 90% olduqda ağa qədər cəmi 10% qalır və üst pillələr sıxlaşır. Taraz şkala üçün 45–60% açıqlıqda orta çalar seçin; sahənin altında HSL dəyərinə baxa bilərsiniz.',
                ],
                3 => [
                    'q' => 'Nəticə Tailwind-in öz palitraları ilə eyni olacaq?',
                    'a' => 'Xeyr. Şkala Tailwind palitralarından götürülmür, sizin rənginizdən hesablanır. JavaScript hissəsi theme.extend.colors istifadə edir; onu Tailwind versiyanızın konfiqurasiya sintaksisinə uyğunlaşdırın.',
                ],
            ],
        ],
        'fr' => [
            'intro' => 'L’outil crée une gamme 50–900 en rapprochant la luminosité HSL du blanc ou du noir. Il indique le contraste sur ces deux fonds pour chaque nuance. Des écarts égaux de luminosité HSL ne se perçoivent pas forcément de la même façon : aidez-vous donc du contraste pour choisir la couleur du texte.',
            'steps' => [
                0 => 'Sélectionnez la couleur de base ou saisissez-la en HEX, RGB ou HSL.',
                1 => 'Nommez la variable, utilisée dans les deux sorties. Les caractères non autorisés sont remplacés par des tirets.',
                2 => 'Si les nuances paraissent trop saturées, activez l’adoucissement pour réduire la saturation aux extrémités de la gamme.',
                3 => 'Chaque ligne indique le code HEX et le contraste sur fond blanc et noir. Cliquez sur un code HEX pour copier cette seule nuance.',
                4 => 'Copiez le bloc complet de propriétés personnalisées CSS ou l’extrait de configuration Tailwind affiché sous le tableau.',
            ],
            'faq' => [
                0 => [
                    'q' => 'Pourquoi les nuances ne semblent-elles pas espacées régulièrement ?',
                    'a' => 'HSL n’est pas un espace perceptuel. Un même écart numérique n’est pas perçu partout de la même manière : à L identique, les jaunes et les cyans paraissent plus lumineux que les bleus. Pour des écarts réellement réguliers, un espace comme OKLCH est plus adapté ; ici, la colonne de contraste donne un repère mesurable.',
                ],
                1 => [
                    'q' => 'Quelle nuance choisir pour le texte courant ?',
                    'a' => 'Pour le texte courant, visez un rapport d’au moins 4.5:1 sur le fond qui sera réellement utilisé. La nuance 500 est la couleur de base, pas une garantie de contraste. Consultez la colonne du fond blanc ou noir selon le cas.',
                ],
                2 => [
                    'q' => 'Pourquoi les nuances 50–300 se ressemblent-elles quand je pars d’une couleur claire ?',
                    'a' => 'C’est une limite de la méthode. La couleur de base est toujours en 500. Si sa luminosité approche 90%, il ne reste que 10% de marge vers le blanc : les premières nuances se resserrent. Pour une gamme équilibrée, partez d’un ton autour de 45–60% de luminosité ; la valeur HSL est indiquée sous le champ.',
                ],
                3 => [
                    'q' => 'Le résultat correspondra-t-il aux palettes de Tailwind ?',
                    'a' => 'Non. La gamme est calculée à partir de votre couleur et non copiée des palettes Tailwind. L’extrait JavaScript utilise theme.extend.colors ; adaptez-le à la syntaxe de configuration de votre version de Tailwind.',
                ],
            ],
        ],
        'ar' => [
            'intro' => 'تبني الأداة سلّمًا لونيًا من 50 إلى 900 بتعديل إضاءة HSL نحو الأبيض أو الأسود. وتعرض تباين كل درجة أمام الخلفيتين. لا تبدو التغيّرات المتساوية في إضاءة HSL متساوية للعين دائمًا، فاستعن بنسب التباين عند اختيار لون النص.',
            'steps' => [
                0 => 'اختر اللون الأساسي بالمنتقي، أو أدخله بصيغة HEX أو RGB أو HSL.',
                1 => 'حدّد اسم المتغيّر، الذي يُستخدم في المخرجين. تُستبدل المحارف غير المسموح بها بشرطات تلقائيًا.',
                2 => 'إذا بدت الدرجات شديدة التشبّع، فعّل التخفيف لتقليل التشبّع عند طرفَي السلّم.',
                3 => 'اطّلع في كل صف على رمز HEX والتباين أمام الأبيض والأسود، وانقر على الرمز لنسخ تلك الدرجة وحدها.',
                4 => 'انسخ كتلة خصائص CSS المخصّصة كاملة، أو مقتطف إعداد Tailwind من اللوحتين أدناه.',
            ],
            'faq' => [
                0 => [
                    'q' => 'لماذا لا تبدو الدرجات متباعدة بالتساوي؟',
                    'a' => 'لأن HSL ليس فضاءً لونيًا إدراكيًا. لا تقابل الفجوة الرقمية الثابتة فجوة بصرية ثابتة، وهو ما يتّضح مع الأصفر والسماوي اللذين يبدوان أشد إضاءةً من الأزرق عند قيمة L نفسها. تحتاج الدرجات المتساوية فعليًا إلى فضاء إدراكي مثل OKLCH؛ وهنا يعطيك عمود التباين معيارًا قابلًا للقياس.',
                ],
                1 => [
                    'q' => 'أي درجة أستخدمها للنص العادي؟',
                    'a' => 'استهدف للنص العادي تباينًا لا يقل عن 4.5:1 أمام خلفية الاستخدام الفعلية. الدرجة 500 هي اللون الأساسي وليست ضمانًا للتباين؛ راجع عمود الخلفية البيضاء أو السوداء بحسب الحاجة.',
                ],
                2 => [
                    'q' => 'لماذا تكاد الدرجات 50–300 تتطابق عند البدء بلون فاتح؟',
                    'a' => 'هذا من حدود الطريقة. يقع اللون الأساسي دائمًا عند 500؛ فإذا كانت إضاءته نحو 90% لم يبقَ إلا 10% حتى الأبيض، فتتقارب الدرجات الفاتحة. ابدأ بدرجة وسطية تتراوح إضاءتها بين 45 و60% للحصول على سلّم متوازن، واقرأ قيمة HSL تحت الحقل.',
                ],
                3 => [
                    'q' => 'هل يطابق الناتج لوحات ألوان Tailwind نفسها؟',
                    'a' => 'لا. تُحسب الدرجات من لونك ولا تُنسخ من لوحات Tailwind. يستخدم مقتطف JavaScript المسار theme.extend.colors؛ كيّفه مع صيغة الإعداد في إصدار Tailwind لديك.',
                ],
            ],
        ],
        'fa' => [
            'intro' => 'این ابزار با حرکت روشنایی HSL به‌سوی سفید یا سیاه، طیف رنگی 50–900 را می‌سازد. کنتراست هر پله در برابر هر دو پس‌زمینه گزارش می‌شود. تغییر مساوی در روشنایی HSL لزوماً یکسان دیده نمی‌شود؛ برای رنگ متن، نسبت کنتراست را معیار قرار دهید.',
            'steps' => [
                'رنگ پایه را با انتخابگر بردارید یا کد آن را به شکل HEX، RGB یا HSL در کادر بنویسید.',
                'نام متغیر را بگذارید؛ همین نام در خروجی CSS و Tailwind به کار می‌رود و کاراکترهای غیرمجاز خودکار به خط تیره تبدیل می‌شود.',
                'اگر تینت‌ها و شیدها بیش از حد سیر به نظر می‌رسند، گزینه‌ی ملایم‌کردن دو سر طیف را بزنید تا اشباع در پله‌های انتهایی کم شود.',
                'در هر ردیف کد HEX و نسبت کنتراست روی سفید و سیاه را ببینید و با کلیک روی کد، آن را کپی کنید.',
                'در پایان، بلوک متغیرهای CSS یا قطعه‌ی تنظیمات Tailwind را یکجا کپی کنید.',
            ],
            'faq' => [
                ['q' => 'چرا فاصله‌ی بصری پله‌ها یکنواخت نیست؟', 'a' => 'چون HSL فضای ادراکی نیست. اختلاف روشنایی عددی با اختلافی که چشم می‌بیند یکی نیست، مخصوصاً در زرد و فیروزه‌ای که در روشنایی یکسان بسیار درخشان‌تر به نظر می‌رسند. اگر فاصله‌ی کاملاً یکنواخت می‌خواهید باید سراغ فضاهایی مثل OKLCH بروید؛ در این ابزار ملاک عملی شما همان ستون نسبت کنتراست است که عدد واقعی و قابل استناد می‌دهد.'],
                ['q' => 'برای متن اصلی سایت کدام پله را بردارم؟', 'a' => 'برای متن معمولی، نسبت دست‌کم 4.5:1 در برابر پس‌زمینهٔ واقعی را در نظر بگیرید. پلهٔ 500 رنگ پایه است، نه تضمین کنتراست؛ ستون پس‌زمینهٔ سفید یا سیاه را به تناسب بررسی کنید.'],
                ['q' => 'چرا وقتی رنگ پایه‌ام روشن است، پله‌های ۵۰ تا ۳۰۰ تقریباً یکسان درمی‌آیند؟', 'a' => 'این محدودیت واقعی روش کار است: رنگ پایه همیشه روی پله‌ی ۵۰۰ می‌نشیند، پس اگر روشنایی آن مثلاً ۹۰٪ باشد، تا سفید فقط ۱۰٪ فضا باقی می‌ماند و چهار پله‌ی بالایی ناچار در هم می‌روند. برای گرفتن رمپ متعادل، رنگی با روشنایی حدود ۴۵ تا ۶۰ درصد را به‌عنوان پایه بدهید؛ عدد HSL زیر کادر ورودی همین را به شما نشان می‌دهد.'],
                ['q' => 'خروجی با پالت‌های خود Tailwind یکی می‌شود؟', 'a' => 'خیر. طیف از رنگ خودتان محاسبه می‌شود و از پالت‌های Tailwind کپی نشده است. قطعهٔ JavaScript از theme.extend.colors استفاده می‌کند؛ آن را با روش پیکربندی نسخهٔ Tailwind خود تطبیق دهید.'],
            ],
        ],
        'en' => [
            'intro' => 'This tool builds a 50–900 colour ramp by adjusting HSL lightness toward white or black. It reports contrast against both backgrounds for every step. Equal changes in HSL lightness do not necessarily look equally bright, so use the contrast readings when choosing text colours.',
            'steps' => [
                'Pick the base colour with the picker, or type it as HEX, RGB or HSL in the text field.',
                'Set the variable name; it is reused in both outputs and any illegal characters are folded to hyphens automatically.',
                'If the tints and shades look too saturated, enable softening to pull saturation down at the ends of the ramp.',
                'Read each row for its HEX and its contrast against white and black, and click a HEX to copy that single step.',
                'Copy the whole CSS custom-property block or the Tailwind config snippet from the panes below.',
            ],
            'faq' => [
                ['q' => 'Why are the steps not evenly spaced to my eye?', 'a' => 'Because HSL is not a perceptual colour space. A fixed numeric lightness gap does not correspond to a fixed perceived gap, which is most obvious with yellows and cyans that look far more luminous than blues at identical L. For truly even spacing you would need a perceptual space such as OKLCH; here the contrast-ratio column is your practical, objective check.'],
                ['q' => 'Which step should I use for body text?', 'a' => 'For normal text, look for at least 4.5:1 against the background you will actually use. Step 500 is the base colour, not a contrast guarantee; check the column for a white or black background as appropriate.'],
                ['q' => 'Why do 50-300 look almost identical when I start from a light colour?', 'a' => 'That is a genuine limitation of the method. The base always lands on step 500, so if its lightness is already around 90% there is only 10% of headroom left toward white and the top four steps necessarily bunch up. Feed it a mid-tone with roughly 45-60% lightness for a balanced ramp; the HSL readout under the input shows you where you are.'],
                ['q' => "Will the output match Tailwind's own palettes?", 'a' => 'No. This scale is calculated from your colour rather than copied from Tailwind’s palettes. The JavaScript snippet uses theme.extend.colors; adapt it to the configuration syntax of your Tailwind version.'],
            ],
        ],
        'tr' => [
            'intro' => 'Araç HSL açıklığını beyaza veya siyaha kaydırarak 50–900 renk ölçeğini üretir. Her basamağın iki fon üzerindeki kontrastını gösterir. HSL açıklığındaki eşit değişimler göze aynı görünmeyebilir; metin rengini seçerken kontrastı esas alın.',
            'steps' => [
                'Ana rengi seciciyle alin veya metin kutusuna HEX, RGB ya da HSL olarak yazin.',
                'Degisken adini belirleyin; ayni ad iki ciktida da kullanilir ve gecersiz karakterler otomatik olarak tireye cevrilir.',
                'Acik ve koyu tonlar fazla doygun gorunuyorsa yumusatma secenegini acin, boylece uc adimlarda doygunluk duser.',
                'Her satirda HEX kodunu ve beyaza ile siyaha karsi kontrasti okuyun; tek bir adimi kopyalamak icin koda tiklayin.',
                'Alttaki panellerden CSS degisken blogunu veya Tailwind yapilandirma parcasini toptan kopyalayin.',
            ],
            'faq' => [
                ['q' => 'Adimlar neden gozume esit araliklarda gorunmuyor?', 'a' => 'Cunku HSL algisal bir renk uzayi degildir. Sabit bir sayisal aciklik farki sabit bir algilanan farka karsilik gelmez; bu ozellikle ayni L degerinde mavilerden cok daha parlak gorunen sari ve turkuazlarda belirgindir. Gercekten esit aralik icin OKLCH gibi algisal bir uzay gerekir; burada pratik ve nesnel olcutunuz kontrast orani sutunudur.'],
                ['q' => 'Govde metni icin hangi adimi kullanmaliyim?', 'a' => 'Normal metin için kullanacağınız arka planla en az 4.5:1 kontrastı hedefleyin. 500 basamağı ana renktir, kontrast garantisi değildir; arka plana göre beyaz veya siyah sütununu kontrol edin.'],
                ['q' => 'Acik bir renkle basladigimda 50-300 neden neredeyse ayni gorunuyor?', 'a' => 'Bu yontemin gercek bir sinirlamasidir. Ana renk her zaman 500 adimina oturur; acikligi zaten %90 civarindaysa beyaza dogru yalnizca %10 pay kalir ve ustteki dort adim zorunlu olarak birbirine yaklasir. Dengeli bir rampa icin acikligi kabaca %45-60 arasinda olan bir orta ton verin; giris kutusunun altindaki HSL degeri nerede oldugunuzu gosterir.'],
                ['q' => 'Cikti Tailwind paletleriyle ayni olur mu?', 'a' => 'Hayır. Ölçek Tailwind paletlerinden kopyalanmaz, renginizden hesaplanır. JavaScript örneği theme.extend.colors kullanır; kodu kullandığınız Tailwind sürümünün yapılandırma biçimine uyarlayın.'],
            ],
        ],
    ],

    'css-formatter' => [
        'ru' => [
            'intro' => 'В URI данных вроде url(data:image/svg+xml;base64,...) точка с запятой — часть адреса, а не разделитель объявлений. Форматировщик, который просто делит текст по {, } и ;, разорвёт таблицу стилей в этом месте; это происходит и с content: "a { b". Наш инструмент разбирает CSS на токены, сохраняя строки, комментарии и содержимое url() без изменений.',
            'steps' => [
                0 => 'Вставьте минифицированный CSS в поле ввода. Результат обновляется по мере ввода.',
                1 => 'Выберите отступ: 2 пробела, 4 пробела или табуляция.',
                2 => 'Выберите, где поставить открывающую фигурную скобку: на текущей строке или на следующей.',
                3 => 'При необходимости включите параметры: один селектор на строку, пустая строка между правилами, сохранение комментариев.',
                4 => 'Посмотрите число правил и объявлений, затем нажмите «Копировать».',
            ],
            'faq' => [
                0 => [
                    'q' => 'Мой CSS куда-нибудь загружается?',
                    'a' => 'Нет. Разбор и вывод выполняет JavaScript в вашей вкладке браузера. Инструмент не отправляет сетевых запросов. Оставьте вкладку «Сеть» инструментов разработчика открытой при форматировании — новых запросов не будет.',
                ],
                1 => [
                    'q' => 'Может ли форматирование изменить внешний вид страницы?',
                    'a' => 'Пробелы в CSS не всегда незначимы. В селекторе .a .b ищет потомка, а .a.b требует оба класса на одном элементе. В calc() пробелы вокруг + и - обязательны, иначе значение недействительно. Инструмент сохраняет значимые пробелы и нормализует только пробелы вокруг запятых, двоеточий и комбинаторов >, + и ~.',
                ],
                2 => [
                    'q' => 'Что произойдёт, если отключить сохранение комментариев?',
                    'a' => 'Только эта настройка меняет побайтовое содержимое. Удалённый комментарий заменяется одним пробелом, чтобы токены по бокам не склеились. Поэтому .a/*x*/.b станет .a .b, что отличается по смыслу от .a.b. Если комментарии стоят внутри селектора или значения, оставьте параметр включённым.',
                ],
                3 => [
                    'q' => 'Поддерживаются ли вложенный CSS и современные директивы?',
                    'a' => 'Да. Анализатор обрабатывает любой блок, открытый символом {. Поэтому он корректно выставляет отступы при нативной вложенности CSS с &, а также для @media, @supports, @container, @layer, @keyframes, @font-face и @page. Если скобка, строка или комментарий не закрыты, инструмент исправляет результат и показывает предупреждение.',
                ],
            ],
        ],
        'az' => [
            'intro' => 'url(data:image/svg+xml;base64,...) kimi məlumat URI-sində nöqtəli vergül elanı ayırmır; o, ünvanın bir hissəsidir. Sadəcə {, } və ; üzrə bölən formatlayıcı həmin yerdə üslub vərəqini pozur; content: "a { b"-də də belə olur. Bu alət mətni kəsmək əvəzinə CSS-i tokenlərə ayırır, mətn sətirlərini, şərhləri və url() məzmununu dəyişdirmir.',
            'steps' => [
                0 => 'Minifikasiya olunmuş CSS-i giriş sahəsinə yapışdırın; yazdıqca nəticə yenilənir.',
                1 => 'Girintini seçin: 2 boşluq, 4 boşluq və ya tabulyasiya.',
                2 => 'Açılan fiqurlu mötərizənin eyni sətirdə, yoxsa növbəti sətirdə duracağını seçin.',
                3 => 'Hər sətirdə bir seçici, qaydalar arasında boş sətir və şərhləri saxlama seçimlərini dəyişin.',
                4 => 'Qayda və elan sayğaclarına baxıb «Kopyala» düyməsinə basın.',
            ],
            'faq' => [
                0 => [
                    'q' => 'CSS kodum harasa göndərilir?',
                    'a' => 'Xeyr. Təhlil və yenidən yazma brauzerinizin vərəqində JavaScript ilə aparılır, şəbəkəyə sorğu getmir. Formatlama zamanı tərtibatçı alətlərinin Network bölməsini açıq saxlasanız, yeni sorğu görməyəcəksiniz.',
                ],
                1 => [
                    'q' => 'Formatlama səhifəmin görünüşünü dəyişə bilərmi?',
                    'a' => 'CSS-də boşluqların həmişə əhəmiyyətsiz olduğu doğru deyil. Seçicilərdə .a .b törəmə elementi seçir, .a.b isə iki sinfi eyni elementdə tələb edir. calc() daxilində + və - ətrafındakı boşluqlar məcburidir, yoxsa dəyər etibarsızdır. Alət bu boşluqları saxlayır və yalnız vergüllər, iki nöqtələr və >, +, ~ kombinatorları ətrafındakı boşluqları düzəldir.',
                ],
                2 => [
                    'q' => '«Şərhləri saxla» seçimini söndürsəm nə olar?',
                    'a' => 'Nəticənin mənbə ilə bayt-bayt eyni olmadığı yeganə ayar budur. Silinmiş şərh bir boşluqla əvəz olunur ki, iki tərəfdəki tokenlər birləşməsin. Beləcə .a/*x*/.b ifadəsi .a .b olur və .a.b ilə eyni məna daşımır. Seçici və ya dəyərin daxilində şərh varsa, seçimi açıq saxlayın.',
                ],
                3 => [
                    'q' => 'İç-içə CSS və müasir @ qaydaları dəstəklənirmi?',
                    'a' => 'Bəli. Təhliledici ümumidir və { ilə açılan bütün blokları izləyir. CSS-də & ilə təbii iç-içə yerləşməni, eləcə də @media, @supports, @container, @layer, @keyframes, @font-face və @page qaydalarını düzgün girintiləyir. Mötərizə, mətn sətri və ya şərh bağlanmayıbsa, alət nəticəni düzəldib xəbərdarlıq göstərir.',
                ],
            ],
        ],
        'fr' => [
            'intro' => 'Dans un URI de données comme url(data:image/svg+xml;base64,...), le point-virgule fait partie de l’adresse et ne sépare pas les déclarations. Un outil qui découpe simplement sur {, } et ; brise la feuille de style à cet endroit, et produit le même effet avec content: "a { b". Cet outil découpe le CSS en unités syntaxiques et conserve les chaînes, les commentaires et le contenu de url() intacts.',
            'steps' => [
                0 => 'Collez le CSS minifié dans le champ : la sortie se reconstruit à mesure que vous saisissez du texte.',
                1 => 'Réglez le retrait sur 2 espaces, 4 espaces ou une tabulation.',
                2 => 'Choisissez si l’accolade ouvrante reste sur la même ligne ou passe à la suivante.',
                3 => 'Activez ou désactivez les options : un sélecteur par ligne, ligne vide entre les règles et conservation des commentaires.',
                4 => 'Vérifiez les compteurs de règles et de déclarations, puis cliquez sur « Copier ».',
            ],
            'faq' => [
                0 => [
                    'q' => 'Mon CSS est-il envoyé quelque part ?',
                    'a' => 'Non. L’analyse et la réécriture sont faites en JavaScript dans votre onglet, sans aucune requête réseau de l’outil. Laissez ouvert le panneau Réseau des outils de développement pendant la mise en forme : aucune requête ne s’y ajoutera.',
                ],
                1 => [
                    'q' => 'La mise en forme peut-elle modifier le rendu de ma page ?',
                    'a' => 'Les espaces ne sont pas toujours insignifiantes en CSS. Le sélecteur .a .b cible un descendant, alors que .a.b exige les deux classes sur un même élément. Dans calc(), les espaces autour de + et - sont obligatoires. Cet outil conserve les espaces significatives et normalise uniquement celles autour des virgules, des deux-points et des combinateurs >, + et ~.',
                ],
                2 => [
                    'q' => 'Que se passe-t-il si je désactive la conservation des commentaires ?',
                    'a' => 'Avec cette option désactivée, le contenu n’est plus identique octet pour octet. Un commentaire supprimé est remplacé par une espace pour empêcher la fusion des unités voisines. Ainsi, .a/*x*/.b devient .a .b, qui n’a pas le même sens que .a.b. Laissez l’option active si un commentaire se trouve dans un sélecteur ou dans une valeur.',
                ],
                3 => [
                    'q' => 'L’outil gère-t-il le CSS imbriqué et les règles @ modernes ?',
                    'a' => 'Oui. L’analyseur générique suit tout bloc ouvert par {. Il indente donc correctement l’imbrication native avec &, ainsi que @media, @supports, @container, @layer, @keyframes, @font-face et @page. En cas d’accolade, de chaîne ou de commentaire non fermé, il corrige la sortie et affiche un avertissement.',
                ],
            ],
        ],
        'ar' => [
            'intro' => 'في معرّف URI للبيانات مثل url(data:image/svg+xml;base64,...) تكون الفاصلة المنقوطة جزءًا من العنوان، لا فاصلًا بين التصريحات. وتفسد أدوات التنسيق التي تقسّم النص عند { و} و; ورقة الأنماط هناك، ويحدث الأمر نفسه مع content: "a { b". تحلّل هذه الأداة كود CSS إلى وحدات بدلًا من تقطيع النص؛ فتُبقي السلاسل والتعليقات ومحتوى url() دون تغيير.',
            'steps' => [
                0 => 'ألصق CSS المصغّر في حقل الإدخال؛ يتجدّد الناتج أثناء الكتابة.',
                1 => 'اضبط المسافة البادئة باختيار 2 أو 4 مسافات أو علامة جدولة.',
                2 => 'اختر وضع القوس المعقوف الافتتاحي في السطر نفسه أو السطر التالي.',
                3 => 'اضبط خيارات محدّد واحد لكل سطر، وترك سطر فارغ بين القواعد، والاحتفاظ بالتعليقات.',
                4 => 'راجع عدد القواعد والتصريحات ثم اضغط «نسخ».',
            ],
            'faq' => [
                0 => [
                    'q' => 'هل يُرفع كود CSS الخاص بي إلى أي مكان؟',
                    'a' => 'لا. يجري التحليل وإعادة إخراج الكود في JavaScript داخل علامة تبويب متصفحك دون أن ترسل الأداة أي طلب عبر الشبكة. أبقِ لوحة الشبكة في أدوات المطوّرين مفتوحة أثناء التنسيق، ولن ترى أي طلب جديد.',
                ],
                1 => [
                    'q' => 'هل يمكن للتنسيق أن يغيّر طريقة عرض صفحتي؟',
                    'a' => 'ليست المسافات في CSS عديمة الأثر دائمًا. فالمحدّد .a .b يطابق عنصرًا تابعًا، بينما يتطلّب .a.b الصنفين في عنصر واحد. وداخل calc() تلزم المسافات حول + و- وإلا كانت القيمة غير صالحة. يحفظ المنسّق المسافات المؤثّرة، ولا يعدّل سوى المسافات حول الفواصل والنقطتين ومُركّبات المحدّدات > و+ و~.',
                ],
                2 => [
                    'q' => 'ماذا يحدث إذا أوقفت خيار الاحتفاظ بالتعليقات؟',
                    'a' => 'هذا هو الخيار الذي يجعل الناتج غير مطابق للمصدر بايتًا ببايت. يُستبدل التعليق المحذوف بمسافة واحدة كي لا تلتحم الوحدات على جانبيه. لذا يتحوّل .a/*x*/.b إلى .a .b، وهو مختلف في المعنى عن .a.b. إذا تضمّن المحدّد أو القيمة تعليقًا، فاترك الخيار مفعّلًا.',
                ],
                3 => [
                    'q' => 'هل تدعم الأداة CSS المتداخل وقواعد @ الحديثة؟',
                    'a' => 'نعم. يتتبّع المحلّل أي كتلة تبدأ بـ {، لذا يضبط المسافات البادئة للتداخل الأصلي في CSS باستخدام &، وكذلك لقواعد @media و@supports و@container و@layer و@keyframes و@font-face و@page. وإذا تُرك قوس أو سلسلة أو تعليق مفتوحًا، تُصلح الأداة الناتج وتعرض تحذيرًا.',
                ],
            ],
        ],
        'fa' => [
            'intro' => 'در یک data URI مثل url(data:image/svg+xml;base64,...) سمی‌کالن بخشی از خود آدرس است، نه جداکنندهٔ اعلان. فرمترهایی که فقط روی { و } و ; برش می‌زنند دقیقاً همین‌جا استایل‌شیت را دو نیم می‌کنند و همین اتفاق برای content: "a { b" هم می‌افتد. این ابزار به‌جای برش متنی، CSS را توکن‌به‌توکن می‌خواند، بنابراین رشته‌ها، کامنت‌ها و محتوای url() دست‌نخورده باقی می‌مانند.',
            'steps' => [
                'CSS فشرده را در کادر ورودی بچسبانید؛ خروجی بی‌درنگ ساخته می‌شود.',
                'تورفتگی را روی ۲ فاصله، ۴ فاصله یا Tab بگذارید.',
                'جای آکولاد باز را روی «همان خط» یا «خط بعد» تنظیم کنید.',
                'تیک‌های «هر انتخابگر در یک خط»، «خط خالی بین قاعده‌ها» و «نگه‌داشتن کامنت‌ها» را مطابق سلیقه‌تان بزنید.',
                'شمارندهٔ قاعده و اعلان را چک کنید و با دکمهٔ کپی خروجی را بردارید.',
            ],
            'faq' => [
                ['q' => 'آیا کد من جایی آپلود می‌شود؟', 'a' => 'نه. کل تجزیه و بازسازی با JavaScript داخل همان تبِ مرورگر انجام می‌شود و ابزار هیچ درخواست شبکه‌ای نمی‌زند. می‌توانید تب Network در ابزار توسعه‌دهنده را باز بگذارید و ببینید که هنگام مرتب‌سازی هیچ درخواستی ثبت نمی‌شود.'],
                ['q' => 'آیا مرتب‌سازی می‌تواند ظاهر سایت را عوض کند؟', 'a' => 'این تصور که «فاصله در CSS بی‌معناست» غلط است. فاصله در انتخابگر معنا دارد؛ ‎.a .b‎ یعنی نواده و ‎.a.b‎ یعنی هر دو کلاس روی یک عنصر. داخل calc() هم فاصلهٔ اطراف + و - اجباری است، وگرنه مقدار نامعتبر می‌شود. این ابزار همین فاصله‌های معنادار را از منبع حفظ می‌کند و فقط فاصلهٔ اطراف کاما، دونقطه و ترکیب‌گرهای > و + و ~ را یکدست می‌کند.'],
                ['q' => 'وقتی «نگه‌داشتن کامنت‌ها» را خاموش کنم چه اتفاقی می‌افتد؟', 'a' => 'این تنها جایی است که خروجی صد در صد هم‌ارز منبع نیست. کامنت حذف‌شده با یک فاصله جایگزین می‌شود تا توکن‌های دو طرفش به هم نچسبند؛ در نتیجه ‎.a/*x*/.b‎ به ‎.a .b‎ تبدیل می‌شود که معنایش با ‎.a.b‎ فرق دارد. اگر در استایل‌شیت‌تان کامنت وسط انتخابگر دارید، این گزینه را روشن نگه دارید.'],
                ['q' => 'از CSS تودرتو و at-rule های جدید پشتیبانی می‌کند؟', 'a' => 'بله. پارسر عمومی است و هر بلوکی را که با { باز شود دنبال می‌کند، پس تودرتویی بومی CSS با ‎&‎ و همچنین media@، supports@، container@، layer@، keyframes@، font-face@ و page@ به‌درستی تورفتگی می‌گیرند. اگر آکولاد یا رشته‌ای بسته نشده باشد، ابزار خروجی را ترمیم می‌کند و پیام هشدار نشان می‌دهد.'],
            ],
        ],
        'en' => [
            'intro' => 'In a data URI like url(data:image/svg+xml;base64,...) the semicolon is part of the address, not a declaration separator. Formatters that simply split on {, } and ; cut the stylesheet in half right there, and the same happens to content: "a { b". This tool tokenises the CSS instead of slicing the text, so strings, comments and url() contents survive untouched.',
            'steps' => [
                'Paste your minified CSS into the input box; the output is rebuilt as you type.',
                'Set the indent to 2 spaces, 4 spaces or a tab.',
                'Choose whether the opening brace sits on the same line or the next line.',
                'Toggle one selector per line, blank line between rules, and keep comments.',
                'Check the rule and declaration counters, then hit Copy.',
            ],
            'faq' => [
                ['q' => 'Is my CSS uploaded anywhere?', 'a' => 'No. All parsing and re-emitting happens in JavaScript inside your own browser tab, and the tool makes no network requests at all. Leave the Network panel of your devtools open while you format and you will see zero requests logged.'],
                ['q' => 'Can beautifying change how my page renders?', 'a' => 'The common belief that whitespace in CSS is always meaningless is wrong. Whitespace is significant in selectors: .a .b is a descendant match while .a.b requires both classes on one element, and inside calc() the spaces around + and - are mandatory or the value is invalid. This formatter preserves those meaningful gaps from the source and only normalises spacing around commas, colons and the >, + and ~ combinators.'],
                ['q' => 'What happens when I turn off Keep comments?', 'a' => 'That is the one setting where output is not byte-equivalent to the source. A removed comment is replaced with a single space so the tokens on either side cannot fuse, which means .a/*x*/.b becomes .a .b — semantically different from .a.b. If your sheet has comments inside a selector or a value, leave the option on.'],
                ['q' => 'Does it handle nested CSS and modern at-rules?', 'a' => 'Yes. The parser is generic and follows any block opened with {, so native CSS nesting with & is indented correctly, along with @media, @supports, @container, @layer, @keyframes, @font-face and @page. If a brace, string or comment is left unclosed, the tool repairs the output and shows a warning instead of silently producing garbage.'],
            ],
        ],
        'tr' => [
            'intro' => 'url(data:image/svg+xml;base64,...) gibi bir data URI içinde noktalı virgül adresin parçasıdır, bildirim ayırıcısı değildir. Yalnızca {, } ve ; karakterlerinden bölen biçimlendiriciler stil dosyasını tam burada ikiye ayırır; aynı sorun content: "a { b" için de geçerlidir. Bu araç metni kesmek yerine CSS kodunu token token okur, böylece metinler, yorumlar ve url() içerikleri hiç bozulmadan kalır.',
            'steps' => [
                'Küçültülmüş CSS kodunu giriş kutusuna yapıştırın; çıktı siz yazarken yeniden oluşturulur.',
                'Girintiyi 2 boşluk, 4 boşluk veya sekme olarak seçin.',
                'Açılış parantezinin aynı satırda mı yoksa sonraki satırda mı duracağını belirleyin.',
                'Satır başına tek seçici, kurallar arasında boş satır ve yorumları koru seçeneklerini ihtiyacınıza göre açıp kapatın.',
                'Kural ve bildirim sayaçlarını kontrol edip Kopyala düğmesine basın.',
            ],
            'faq' => [
                ['q' => 'CSS kodum bir yere yükleniyor mu?', 'a' => 'Hayır. Tüm ayrıştırma ve yeniden yazma işlemi kendi tarayıcı sekmenizde JavaScript ile yapılır ve araç hiçbir ağ isteği göndermez. Biçimlendirme sırasında geliştirici araçlarının Network sekmesini açık bırakırsanız hiçbir istek kaydedilmediğini görürsünüz.'],
                ['q' => 'Biçimlendirme sayfamın görünümünü değiştirebilir mi?', 'a' => 'CSS içinde boşlukların her zaman anlamsız olduğu yaygın inancı yanlıştır. Seçicilerde boşluk anlamlıdır: .a .b torun eşleşmesi demektir, .a.b ise iki sınıfın da aynı öğede olmasını ister. calc() içinde de + ve - çevresindeki boşluklar zorunludur, yoksa değer geçersiz olur. Bu araç kaynaktaki bu anlamlı boşlukları korur ve yalnızca virgül, iki nokta ile >, + ve ~ birleştiricilerinin çevresindeki aralığı standartlaştırır.'],
                ['q' => 'Yorumları koru seçeneğini kapatırsam ne olur?', 'a' => 'Çıktının kaynakla bayt bazında eşdeğer olmadığı tek ayar budur. Silinen yorumun yerine tek bir boşluk konur ki iki yanındaki tokenlar birbirine yapışmasın; bu da .a/*x*/.b ifadesini .a .b haline getirir ve bu .a.b ile aynı anlama gelmez. Stil dosyanızda seçici ya da değer ortasında yorum varsa bu seçeneği açık bırakın.'],
                ['q' => 'İç içe CSS ve yeni at-rule yapıları destekleniyor mu?', 'a' => 'Evet. Ayrıştırıcı geneldir ve { ile açılan her bloğu izler; bu yüzden & ile yazılan yerleşik CSS iç içe kullanımı doğru girintilenir, ayrıca @media, @supports, @container, @layer, @keyframes, @font-face ve @page da desteklenir. Kapatılmamış bir parantez, metin veya yorum varsa araç sessizce bozuk çıktı üretmek yerine sonucu onarır ve uyarı gösterir.'],
            ],
        ],
    ],

    'css-loader' => [
        'ru' => [
            'intro' => 'Выберите один из 12 индикаторов загрузки на CSS и настройте размер, толщину линий, длительность и цвета. Скопируйте готовые HTML и CSS. Анимация transform и opacity может быть дешевле изменения раскладки, но лучше проверить это на целевых устройствах.',
            'steps' => [
                0 => 'Выберите один из 12 индикаторов в галерее. Активная карточка подсвечивается голубой рамкой.',
                1 => 'Задайте размер, толщину линии и длительность цикла. Все 12 предпросмотров обновятся одновременно.',
                2 => 'Выберите основной и дополнительный цвета. Переключайте светлый и тёмный фон, чтобы проверить контраст в обеих темах.',
                3 => 'При необходимости измените текст aria-label и включите опцию prefers-reduced-motion.',
                4 => 'Скопируйте HTML и CSS по отдельности или вместе и вставьте в проект.',
            ],
            'faq' => [
                0 => [
                    'q' => 'Нужны ли индикаторам JavaScript или файл изображения?',
                    'a' => 'Нет. На выходе обычный div, несколько правил CSS и блок keyframes — без SVG, GIF, шрифтов с иконками и скриптов. CSS-анимация может запуститься до выполнения JavaScript страницы, когда индикатор особенно полезен.',
                ],
                1 => [
                    'q' => 'Почему prefers-reduced-motion не отключает анимацию полностью?',
                    'a' => 'Сгенерированное правило увеличивает длительность цикла и замедляет, а не останавливает анимацию. Если движение не нужно, для пользователей, предпочитающих его ограничить, оставьте статичный индикатор или надпись «Загрузка».',
                ],
                2 => [
                    'q' => 'Какой индикатор лучше подойдёт для слабого телефона?',
                    'a' => 'Кольцо, лучи, полосы и затухающие точки используют transform или opacity, что нередко проще для отрисовки. «Волна» меняет ширину и высоту: начните с более лёгкого варианта и проверьте его на нужном устройстве.',
                ],
                3 => [
                    'q' => 'Можно ли подключить собственные переменные CSS для цветов?',
                    'a' => 'Да. Палитра браузера выдаёт шестнадцатеричное значение вроде #22d3ee; после копирования замените его на var(--brand). Цвет подложки rgba(...) можно заменить на color-mix(in srgb, var(--brand) 22%, transparent).',
                ],
            ],
        ],
        'az' => [
            'intro' => '12 CSS yükləmə göstəricisindən birini seçin, ölçünü, xətt qalınlığını, müddəti və rəngləri təyin edin. Alət kopyalamaq üçün HTML və CSS verir. transform və opacity animasiyaları yerləşmə xassələrindən daha az resurs tələb edə bilər, amma bunu hədəf cihazlarda ölçün.',
            'steps' => [
                0 => 'Qalereyadakı 12 göstəricidən birini seçin. Seçilmiş kart mavi-yaşıl çərçivə ilə işarələnir.',
                1 => 'Ölçünü, xətt qalınlığını və dövr müddətini sürgülərlə tənzimləyin. 12 önizləmənin hamısı eyni vaxtda yenilənir.',
                2 => 'Əsas və ikinci rəngi seçin. Hər iki mövzuda kontrastı yoxlamaq üçün önizləmə fonunu açıq və tünd rənglər arasında dəyişin.',
                3 => 'Lazımdırsa, aria-label mətnini dəyişin və prefers-reduced-motion seçimini aktiv edin.',
                4 => 'HTML və CSS-i ayrı-ayrılıqda və ya bir yerdə kopyalayıb layihənizə əlavə edin.',
            ],
            'faq' => [
                0 => [
                    'q' => 'Bu göstəricilər üçün JavaScript və ya şəkil faylı lazımdır?',
                    'a' => 'Xeyr. Nəticə sadə div, bir neçə CSS qaydası və keyframes blokundan ibarətdir; SVG, GIF, ikona şrifti və skript istifadə olunmur. CSS animasiyası səhifənin JavaScript-i işə düşməzdən əvvəl başlaya bilər; göstərici məhz o anda faydalıdır.',
                ],
                1 => [
                    'q' => 'prefers-reduced-motion seçimi animasiyanı niyə tam söndürmür?',
                    'a' => 'Yaradılan qayda animasiyanın müddətini artırıb onu yavaşıdır, lakin dayandırmır. Hərəkət vacib deyilsə, azaldılmış hərəkət istəyənlərə sabit göstərici və ya «Yüklənir» mətni göstərmək daha uyğundur.',
                ],
                2 => [
                    'q' => 'Zəif telefonda hansı yükləmə göstəricisi daha uyğundur?',
                    'a' => 'Halqa, şüalar, zolaqlar və solan nöqtələr hərəkət üçün adətən daha yüngül transform və ya opacity istifadə edir. Dalğa eni və hündürlüyü dəyişir; yüngül variantdan başlayıb lazım olan cihazda performansı yoxlayın.',
                ],
                3 => [
                    'q' => 'Rəngləri öz CSS dəyişənlərimə bağlaya bilərəm?',
                    'a' => 'Bəli. Brauzerin rəng seçicisi onaltılıq kod, məsələn #22d3ee verir. Kopyalayandan sonra onu var(--brand) ilə dəyişin. Fonun rgba(...) rəngini color-mix(in srgb, var(--brand) 22%, transparent) ilə əvəz edə bilərsiniz.',
                ],
            ],
        ],
        'fr' => [
            'intro' => 'Choisissez parmi 12 indicateurs de chargement CSS, puis réglez la taille, l’épaisseur, la durée et les couleurs. L’outil fournit le HTML et le CSS à copier. Animer transform et opacity peut être moins coûteux que modifier la mise en page ; mesurez sur les appareils visés.',
            'steps' => [
                0 => 'Choisissez l’un des 12 indicateurs de la galerie. Une bordure cyan marque la carte sélectionnée.',
                1 => 'Réglez la taille, l’épaisseur du trait et la durée du cycle : les 12 aperçus se mettent à jour ensemble.',
                2 => 'Choisissez les deux couleurs, puis alternez fond clair et sombre pour vérifier le contraste dans les deux thèmes.',
                3 => 'Si nécessaire, modifiez le texte aria-label et cochez l’option prefers-reduced-motion.',
                4 => 'Copiez le HTML et le CSS, séparément ou ensemble, puis collez-les dans votre projet.',
            ],
            'faq' => [
                0 => [
                    'q' => 'Ces indicateurs ont-ils besoin de JavaScript ou d’un fichier image ?',
                    'a' => 'Non. Le résultat est un simple div, quelques règles CSS et un bloc keyframes, sans SVG, GIF, police d’icônes ni script. L’animation CSS peut démarrer avant le JavaScript de la page, au moment où l’indicateur est généralement le plus utile.',
                ],
                1 => [
                    'q' => 'Pourquoi l’option prefers-reduced-motion n’arrête-t-elle pas l’animation ?',
                    'a' => 'La règle générée augmente la durée pour ralentir l’animation sans la supprimer. Si le mouvement n’est pas indispensable, affichez un indicateur statique ou un texte de chargement aux personnes qui le préfèrent.',
                ],
                2 => [
                    'q' => 'Quel indicateur privilégier sur un téléphone peu puissant ?',
                    'a' => 'Les variantes anneau, rayons, barres et points estompés utilisent transform ou opacity, souvent moins coûteux à afficher. L’onde modifie la largeur et la hauteur : commencez par une variante plus légère et vérifiez le résultat sur l’appareil cible.',
                ],
                3 => [
                    'q' => 'Puis-je utiliser mes propres variables CSS pour les couleurs ?',
                    'a' => 'Oui. Le sélecteur du navigateur produit une valeur hexadécimale comme #22d3ee ; après copie, remplacez-la par var(--brand). La couleur rgba(...) de la piste peut devenir color-mix(in srgb, var(--brand) 22%, transparent).',
                ],
            ],
        ],
        'ar' => [
            'intro' => 'اختر من بين 12 مؤشّر تحميل بلغة CSS، واضبط الحجم وسمك الخط والمدة والألوان. توفّر الأداة شيفرتَي HTML وCSS جاهزتين للنسخ. قد يكون تحريك transform وopacity أقل كلفةً من تحريك خصائص التخطيط، لكن تحقّق على الأجهزة المستهدفة.',
            'steps' => [
                0 => 'اختر أحد المؤشّرات الـ12 في المعرض. يظهر إطار سماوي حول البطاقة المحدّدة.',
                1 => 'اضبط الحجم وسمك الخط ومدّة الدورة بأشرطة التمرير؛ تُحدَّث المعاينات الـ12 معًا.',
                2 => 'اختر اللونين الأساسي والثانوي، وبدّل خلفية المعاينة بين الفاتحة والداكنة لفحص التباين في المظهرين.',
                3 => 'عدّل نص aria-label وفعّل خيار prefers-reduced-motion عند الحاجة.',
                4 => 'انسخ HTML وCSS منفصلين أو معًا والصقهما في مشروعك.',
            ],
            'faq' => [
                0 => [
                    'q' => 'هل تتطلّب مؤشّرات التحميل JavaScript أو ملف صورة؟',
                    'a' => 'لا. الناتج عنصر div عادي وبعض قواعد CSS وكتلة keyframes، دون SVG أو GIF أو خط أيقونات أو سكربت. يمكن أن تبدأ الحركة بـCSS قبل تنفيذ JavaScript الصفحة، وهو الوقت الذي يُحتاج فيه عادةً إلى المؤشّر.',
                ],
                1 => [
                    'q' => 'لماذا لا يوقف خيار prefers-reduced-motion الحركة تمامًا؟',
                    'a' => 'تزيد القاعدة الناتجة مدة الحركة لإبطائها، لكنها لا توقفها. وإذا لم تكن الحركة ضرورية، فاعرض مؤشّرًا ثابتًا أو نص تحميل لمن يفضّلون تقليل الحركة.',
                ],
                2 => [
                    'q' => 'أي مؤشّر أنسب للهواتف محدودة الأداء؟',
                    'a' => 'تستخدم الحلقة والأشعّة والأشرطة والنقاط المتلاشية transform أو opacity، وغالبًا يكون عرضها أخفّ. أمّا التموج فيغيّر العرض والارتفاع؛ ابدأ بخيار أخفّ واختبر الأداء على الجهاز المستهدف.',
                ],
                3 => [
                    'q' => 'هل يمكنني ربط الألوان بمتغيّرات CSS الخاصة بي؟',
                    'a' => 'نعم. ينتج منتقي ألوان المتصفّح قيمة سداسية عشرية مثل #22d3ee؛ استبدلها بعد النسخ بـ var(--brand). ويمكن استبدال لون المسار rgba(...) بـ color-mix(in srgb, var(--brand) 22%, transparent).',
                ],
            ],
        ],
        'fa' => [
            'intro' => 'از میان 12 نشانگر بارگذاری CSS انتخاب کنید و اندازه، ضخامت، مدت و رنگ‌ها را تعیین کنید. ابزار HTML و CSS آمادهٔ کپی می‌دهد. متحرک‌سازی transform و opacity می‌تواند از ویژگی‌های چیدمان سبک‌تر باشد؛ در دستگاه‌های هدف اندازه‌گیری کنید.',
            'steps' => [
                'از گالری یکی از ۱۲ لودر را انتخاب کنید؛ کارت انتخاب‌شده با حاشیه‌ی فیروزه‌ای مشخص می‌شود.',
                'اندازه، ضخامت خط و مدت هر دور را با کشویی‌ها تنظیم کنید؛ هر ۱۲ نمونه هم‌زمان با همان مقادیر به‌روز می‌شوند.',
                'رنگ اصلی و رنگ دوم را انتخاب کنید و پس‌زمینه‌ی پیش‌نمایش را روی تیره و روشن بگذارید تا کنتراست را در هر دو تم ببینید.',
                'اگر لازم است متن aria-label را عوض کنید و گزینه‌ی prefers-reduced-motion را بزنید.',
                'کد HTML و CSS را جداگانه یا با هم کپی کنید و مستقیم در پروژه بگذارید.',
            ],
            'faq' => [
                ['q' => 'این لودرها به جاوااسکریپت یا فایل تصویری نیاز دارند؟', 'a' => 'نه. خروجی یک div ساده به‌همراه چند قاعده‌ی CSS و بلوک keyframes است؛ هیچ SVG، GIF، فونت آیکونی یا اسکریپتی لازم نیست. چون انیمیشن سمت CSS اجرا می‌شود، حتی وقتی جاوااسکریپت صفحه هنوز اجرا نشده هم لودر می‌چرخد — که معمولاً دقیقاً همان لحظه‌ای است که به لودر نیاز دارید.'],
                ['q' => 'چرا گزینه‌ی prefers-reduced-motion انیمیشن را کاملاً خاموش نمی‌کند؟', 'a' => 'قاعدهٔ کاهش حرکت، مدت انیمیشن را بیشتر و آن را کندتر می‌کند، اما حرکت را متوقف نمی‌کند. وقتی انیمیشن ضروری نیست، برای کاربرانی که کاهش حرکت را انتخاب کرده‌اند نشانگر ثابت یا متن بارگذاری ارائه دهید.'],
                ['q' => 'کدام لودر برای موبایل‌های ضعیف مناسب‌تر است؟', 'a' => 'حلقه، پره‌ها، میله‌ها و نقطه‌های محوشونده برای حرکت از transform یا opacity استفاده می‌کنند که معمولاً رندر سبک‌تری دارد. موج عرض و ارتفاع را تغییر می‌دهد؛ با گزینهٔ سبک‌تر شروع و روی دستگاه هدف بررسی کنید.'],
                ['q' => 'می‌توانم رنگ را به متغیر CSS برندم وصل کنم؟', 'a' => 'بله. انتخابگر رنگ مرورگر فقط با کد هگز کار می‌کند، بنابراین خروجی مقدار ثابتی مثل #22d3ee دارد؛ بعد از کپی کافی است آن را با var(--brand) جایگزین کنید. به‌جای rgba(...) هم می‌توانید color-mix(in srgb, var(--brand) 22%, transparent) بنویسید.'],
            ],
        ],
        'en' => [
            'intro' => 'Choose from 12 CSS loading indicators, then set their size, line thickness, duration and colours. The generator gives you HTML and CSS to copy. Transform and opacity can be cheaper to animate than layout properties, but measure on your target devices.',
            'steps' => [
                'Pick one of the 12 loaders in the gallery — the selected card gets a cyan border.',
                'Set the size, line thickness and cycle duration with the sliders; all 12 previews update together.',
                'Choose the main and second colour, then flip the preview background between dark and light to check contrast in both themes.',
                'Change the aria-label text and tick the prefers-reduced-motion option if you need them.',
                'Copy the HTML and the CSS separately or together and paste them straight into your project.',
            ],
            'faq' => [
                ['q' => 'Do these loaders need JavaScript or an image file?', 'a' => "No. The output is a plain div plus a few CSS rules and a keyframes block — no SVG, GIF, icon font or script. Because the animation runs in CSS, the loader spins even before the page's JavaScript has executed, which is usually the exact moment you need a loader."],
                ['q' => 'Why does the prefers-reduced-motion option not switch the animation off completely?', 'a' => 'The generated reduced-motion rule slows the animation by increasing its duration, but does not stop motion. When the animation is not essential, use a static indicator or loading text for users who request reduced motion.'],
                ['q' => 'Which loader is safest on low-end phones?', 'a' => 'Ring, Spokes, Bars and Fading dots use transform or opacity for motion, which is often cheaper to render. Ripple changes width and height; start with a lighter option and check performance on the device you need to support.'],
                ['q' => 'Can I wire the colours to my own CSS variables?', 'a' => 'Yes. The browser colour picker only speaks hex, so the output contains a literal value such as #22d3ee; after copying, swap it for var(--brand). The rgba(...) track can become color-mix(in srgb, var(--brand) 22%, transparent).'],
            ],
        ],
        'tr' => [
            'intro' => '12 CSS yükleme göstergesinden birini seçin; boyut, çizgi kalınlığı, süre ve renkleri ayarlayın. Araç kopyalanabilir HTML ve CSS verir. transform ve opacity animasyonları yerleşim özelliklerinden daha hafif olabilir; hedef cihazlarda ölçün.',
            'steps' => [
                'Galerideki 12 yükleyiciden birine tıklayın; seçili kart turkuaz çerçeveyle işaretlenir.',
                'Boyut, çizgi kalınlığı ve tur süresini kaydırıcılarla ayarlayın; 12 örnek de aynı anda güncellenir.',
                'Ana rengi ve ikinci rengi seçin, önizleme arka planını koyu ve açık yaparak kontrastı iki temada da görün.',
                'Gerekirse aria-label metnini değiştirin ve prefers-reduced-motion kuralını ekleyin.',
                'HTML ve CSS kodunu ayrı ayrı veya birlikte kopyalayıp doğrudan projenize yapıştırın.',
            ],
            'faq' => [
                ['q' => 'Bu yükleyiciler JavaScript veya görsel dosyası gerektirir mi?', 'a' => 'Hayır. Çıktı sade bir div ile birkaç CSS kuralı ve bir keyframes bloğundan ibarettir; SVG, GIF, ikon fontu ya da betik gerekmez. Animasyon CSS tarafında çalıştığı için sayfanın JavaScript kodu henüz yürütülmemişken bile döner, ki yükleyiciye genellikle tam o anda ihtiyaç duyarsınız.'],
                ['q' => 'prefers-reduced-motion seçeneği animasyonu neden tümüyle kapatmıyor?', 'a' => 'Üretilen azaltılmış hareket kuralı süreyi artırarak animasyonu yavaşlatır ancak durdurmaz. Animasyon gerekli değilse hareketi azaltmayı tercih eden kullanıcılar için sabit bir gösterge ya da yükleniyor metni kullanın.'],
                ['q' => 'Düşük donanımlı telefonlar için hangisi daha uygun?', 'a' => 'Halka, Çubuklar, Kollar ve Solan Noktalar hareket için çoğu zaman daha düşük maliyetli transform veya opacity kullanır. Dalga, genişlik ve yüksekliği değiştirir. Daha hafif bir seçenekle başlayıp hedef cihazdaki performansı ölçün.'],
                ['q' => 'Renkleri kendi CSS değişkenlerime bağlayabilir miyim?', 'a' => 'Evet. Tarayıcının renk seçicisi yalnızca hex ile çalıştığından çıktıda #22d3ee gibi sabit bir değer bulunur; kopyaladıktan sonra bunu var(--brand) ile değiştirin. rgba(...) ile yazılan iz rengi yerine de color-mix(in srgb, var(--brand) 22%, transparent) kullanabilirsiniz.'],
            ],
        ],
    ],

    'css-minifier' => [
        'ru' => [
            'intro' => 'Если убрать пробелы вокруг минуса в calc(100% - 20px), выражение станет недопустимым. Минификатор работает в браузере, разбивает таблицу стилей на токены и учитывает типичные случаи: строки, значения URL и пробелы в вычислениях. Проверьте результат, прежде чем заменять CSS на сайте.',
            'steps' => [
                0 => 'Вставьте CSS в поле или нажмите «Пример», чтобы загрузить тестовую таблицу стилей.',
                1 => 'Настройте четыре опции: сокращение цветов, удаление лишних нулей и пустых правил, сохранение лицензионных комментариев.',
                2 => 'Результат появится сразу. Карточки покажут размер до и после, экономию в байтах и процент сокращения.',
                3 => 'Нажмите «Копировать» и вставьте полученный код в style.min.css.',
            ],
            'faq' => [
                0 => [
                    'q' => 'Почему 0px не превратилось в 0?',
                    'a' => 'Ноль без единицы не всегда эквивалентен нулю с единицей, особенно в вычислениях с типами. Инструмент сокращает 0.50em до .5em и 1.0 до 1, но сохраняет единицы 0px и 0s.',
                ],
                1 => [
                    'q' => 'Почему остался пробел между li и first-child?',
                    'a' => 'Пробел здесь — комбинатор. li :first-child выбирает потомка li, который является первым дочерним элементом, а li:first-child выбирает сам li, если первый — он. Если убрать пробел, изменится область выбора.',
                ],
                2 => [
                    'q' => 'Все ли шестизначные коды цветов сокращаются?',
                    'a' => 'Только когда внутри каждой из трёх пар цифры совпадают: #aabbcc сокращается до #abc, а #aabbcd не меняется. Восьмизначные цвета с альфа-каналом сокращаются по тому же правилу до четырёх знаков; заглавные буквы переводятся в нижний регистр.',
                ],
                3 => [
                    'q' => 'Чего этот инструмент не делает?',
                    'a' => 'Инструмент не объединяет дублирующиеся правила, не создаёт сокращённые свойства и не снимает префиксы браузеров. Лимит ввода — 2 миллиона символов. Минификация не проверяет корректность: проверьте результат на страницах, использующих эти стили.',
                ],
            ],
        ],
        'az' => [
            'intro' => 'calc(100% - 20px) ifadəsində mənfi işarəsinin ətrafındakı boşluqlar silinsə, ifadə etibarsız olar. Brauzerdə işləyən alət üslub faylını tokenlərə ayırır, mətn sətirləri, URL dəyərləri və hesablamalardakı boşluqlar kimi halları qoruyur. Canlı CSS-i əvəz etməzdən əvvəl nəticəni yoxlayın.',
            'steps' => [
                0 => 'CSS kodunu sahəyə yapışdırın və ya sınaq üslubunu açmaq üçün «Nümunə» düyməsinə basın.',
                1 => 'Dörd seçimi tənzimləyin: rəng kodlarını qısaltmaq, artıq sıfırları və boş qaydaları silmək, lisenziya şərhlərini saxlamaq.',
                2 => 'Nəticə dərhal görünür. Kartlarda ilkin və yığcam ölçü, qənaət olunan baytlar və azalma faizi göstərilir.',
                3 => '«Kopyala» düyməsinə basın və nəticəni style.min.css faylına yerləşdirin.',
            ],
            'faq' => [
                0 => [
                    'q' => 'Niyə 0px dəyəri 0 olmadı?',
                    'a' => 'Vahidsiz sıfır, xüsusilə tipli hesablamalarda, həmişə vahidli sıfırla eyni davranmır. Alət 0.50em dəyərini .5em, 1.0 dəyərini 1 edir, amma 0px və 0s vahidlərini silmir.',
                ],
                1 => [
                    'q' => 'li ilə first-child arasındakı boşluq niyə qalır?',
                    'a' => 'Boşluq burada seçici birləşdiricisidir. li :first-child bir li daxilində ilk uşaq olan alt elementi, li:first-child isə özü ilk uşaq olan li elementini seçir. Boşluğu silmək seçilən elementi dəyişdirər.',
                ],
                2 => [
                    'q' => 'Bütün altı rəqəmli rəng kodları qısalırmı?',
                    'a' => 'Xeyr, yalnız üç cütün hər birində işarələr eyni olduqda: #aabbcc kodu #abc olur, #aabbcd isə olduğu kimi qalır. Alfa kanallı səkkiz rəqəmli rənglər də eyni qayda ilə dörd işarəyə düşür; böyük hərflər kiçik yazılır.',
                ],
                3 => [
                    'q' => 'Bu alət nə etmir?',
                    'a' => 'Alət təkrarlanan qaydaları birləşdirmir, qısa xassələr qurmur və brauzer prefikslərini silmir. Girdi həddi 2 milyon simvoldur. Yığcamlaşdırma yoxlama deyil; nəticəni həmin üslub faylını istifadə edən səhifələrdə sınayın.',
                ],
            ],
        ],
        'fr' => [
            'intro' => 'Retirer les espaces autour du signe moins dans calc(100% - 20px) invalide l’expression. Ce minificateur local découpe la feuille de style en unités syntaxiques et protège les cas courants : chaînes, URL et espaces dans les calculs. Vérifiez le résultat avant de remplacer le CSS en production.',
            'steps' => [
                0 => 'Collez le CSS dans le champ ou cliquez sur « Exemple » pour charger une feuille de test.',
                1 => 'Réglez les quatre options : abréger les couleurs, supprimer les zéros superflus et les règles vides, conserver les commentaires de licence.',
                2 => 'Le résultat s’affiche aussitôt, avec la taille d’origine, la taille minifiée, les octets économisés et le pourcentage de réduction.',
                3 => 'Cliquez sur « Copier », puis collez le résultat dans style.min.css.',
            ],
            'faq' => [
                0 => [
                    'q' => 'Pourquoi 0px n’est-il pas devenu 0 ?',
                    'a' => 'Un zéro sans unité n’équivaut pas toujours à un zéro avec unité, surtout dans les calculs typés. L’outil réduit 0.50em à .5em et 1.0 à 1, sans retirer les unités de 0px et de 0s.',
                ],
                1 => [
                    'q' => 'Pourquoi l’espace entre li et first-child est-il conservé ?',
                    'a' => 'Cet espace est un combinateur. li :first-child cible un descendant de li qui est le premier enfant de son parent ; li:first-child cible le li lui-même si c’est le premier enfant. Supprimer l’espace changerait la sélection.',
                ],
                2 => [
                    'q' => 'Tous les codes couleur à six chiffres sont-ils raccourcis ?',
                    'a' => 'Seulement si les deux caractères de chacune des trois paires sont identiques : #aabbcc devient #abc, mais #aabbcd ne change pas. La même règle réduit les codes à huit chiffres avec alpha en quatre chiffres, et les lettres hexadécimales sont mises en minuscules.',
                ],
                3 => [
                    'q' => 'Que ne fait pas cet outil ?',
                    'a' => 'L’outil ne fusionne pas les règles en double, ne construit pas de propriétés raccourcies et ne supprime pas les préfixes de navigateur. La limite est de 2 millions de caractères. Minifier n’est pas valider : contrôlez le résultat sur les pages qui utilisent la feuille.',
                ],
            ],
        ],
        'ar' => [
            'intro' => 'تؤدّي إزالة الفراغات حول إشارة الطرح في calc(100% - 20px) إلى إبطال التعبير. تقسّم أداة التصغير ورقة الأنماط إلى وحدات نحوية داخل المتصفّح، وتحافظ على الحالات الشائعة مثل السلاسل وقيم URL والفراغات داخل الحسابات. راجع الناتج قبل استبدال CSS في الموقع الفعلي.',
            'steps' => [
                0 => 'الصق CSS في حقل الإدخال أو اضغط «مثال» لتحميل ورقة أنماط تجريبية.',
                1 => 'اضبط الخيارات الأربعة: اختصار ألوان CSS، وحذف الأصفار الزائدة والقواعد الفارغة، والاحتفاظ بتعليقات الترخيص.',
                2 => 'يظهر الناتج فورًا؛ وتعرض البطاقات الحجم الأصلي والحجم المصغّر والبايتات الموفَّرة ونسبة التخفيض.',
                3 => 'اضغط «نسخ» والصق الناتج في style.min.css.',
            ],
            'faq' => [
                0 => [
                    'q' => 'لماذا لم تتحوّل 0px إلى 0؟',
                    'a' => 'لا يتصرّف الصفر بلا وحدة دائمًا مثل الصفر المصحوب بوحدة، خصوصًا في الحسابات المقيّدة بأنواع القيم. تختصر الأداة 0.50em إلى .5em و1.0 إلى 1، من دون حذف وحدة 0px أو 0s.',
                ],
                1 => [
                    'q' => 'لماذا بقي الفراغ بين li وfirst-child؟',
                    'a' => 'هذا الفراغ عامل ربط في المحدِّد. يطابق li :first-child عنصرًا متفرعًا من li يكون الابن الأول لعنصره الأب، بينما يطابق li:first-child عنصر li نفسه إذا كان الابن الأول. إزالة الفراغ تغيّر العناصر المطابَقة.',
                ],
                2 => [
                    'q' => 'هل تُختصر جميع رموز الألوان ذات الخانات الست؟',
                    'a' => 'لا، يحدث ذلك فقط إذا تكرّر المحرف داخل كل زوج من الأزواج الثلاثة: يصبح #aabbcc هو #abc، بينما يبقى #aabbcd كما هو. وتنطبق القاعدة على الألوان ذات ثماني خانات وقناة ألفا لتختصرها إلى أربع، مع تحويل أحرف الرموز إلى صغيرة.',
                ],
                3 => [
                    'q' => 'ما الذي لا تفعله هذه الأداة؟',
                    'a' => 'لا تدمج الأداة القواعد المكرّرة، ولا تنشئ الخصائص المختصرة، ولا تحذف بادئات المتصفّحات. حدّ الإدخال 2 مليون محرف. التصغير ليس تحققًا من الصحة؛ افحص الناتج في الصفحات التي تستخدم ورقة الأنماط.',
                ],
            ],
        ],
        'fa' => [
            'intro' => 'حذف فاصله‌های اطراف منها در calc(100% - 20px) عبارت را نامعتبر می‌کند. این ابزار در مرورگر شیوه‌نامه را به توکن‌ها می‌شکند و از موارد رایج مانند رشته‌ها، مقادیر URL و فاصله‌های محاسبات محافظت می‌کند. پیش از جایگزینی CSS تولید، خروجی را بررسی کنید.',
            'steps' => [
                'کد CSS را در کادر ورودی بچسبانید، یا دکمه‌ی نمونه را بزنید تا یک شیت آزمایشی بارگذاری شود.',
                'چهار گزینه‌ی پایین را تنظیم کنید: کوتاه‌سازی رنگ، حذف صفرهای بی‌اثر، حذف قواعد خالی و نگه‌داشتن کامنت مجوز.',
                'خروجی همان لحظه ساخته می‌شود؛ کارت‌های بالا حجم اولیه، حجم نهایی، بایت صرفه‌جویی‌شده و درصد کاهش را نشان می‌دهند.',
                'دکمه‌ی کپی را بزنید و نتیجه را در فایل style.min.css خودتان بریزید.',
            ],
            'faq' => [
                ['q' => 'چرا 0px به 0 تبدیل نشد؟', 'a' => 'صفرِ بدون واحد همیشه مانند صفرِ واحددار رفتار نمی‌کند، به‌ویژه در محاسبات دارای نوع. ابزار 0.50em را به .5em و 1.0 را به 1 کوتاه می‌کند، بدون آنکه واحد 0px یا 0s را حذف کند.'],
                ['q' => 'چرا فاصله‌ی بین li و first-child حذف نشد؟', 'a' => 'این فاصله یک ترکیب‌کنندهٔ انتخابگر است. li :first-child نواده‌ای از li را انتخاب می‌کند که فرزند اول باشد؛ li:first-child خود li را در صورت فرزند اول بودن می‌گیرد. حذف فاصله نتیجهٔ انتخاب را عوض می‌کند.'],
                ['q' => 'همه‌ی رنگ‌های شش‌رقمی کوتاه می‌شوند؟', 'a' => 'نه. فقط وقتی هر سه جفت رقم یکسان باشند: aabbcc# می‌شود abc# اما aabbcd# دست‌نخورده می‌ماند. رنگ هشت‌رقمی دارای آلفا هم با همین قاعده به چهار رقم می‌رسد و حروف بزرگ هگز به کوچک تبدیل می‌شود.'],
                ['q' => 'این ابزار چه کارهایی نمی‌کند؟', 'a' => 'ابزار قواعد تکراری را ادغام نمی‌کند، خواص کوتاه‌نویسی نمی‌سازد و پیشوندهای مرورگر را حذف نمی‌کند. سقف ورودی 2 میلیون نویسه است. فشرده‌سازی اعتبارسنجی نیست؛ نتیجه را در صفحه‌های استفاده‌کننده بررسی کنید.'],
            ],
        ],
        'en' => [
            'intro' => 'Removing the spaces around the minus in calc(100% - 20px) makes that expression invalid. This browser-only minifier scans the stylesheet in tokens and protects common cases such as strings, URL values and spacing in calculations. Review the output before replacing production CSS.',
            'steps' => [
                'Paste your CSS into the input box, or press Sample to load a test sheet.',
                'Set the four options: shorten colours, trim redundant zeros, drop empty rules, keep licence comments.',
                'The output appears instantly; the cards show original size, minified size, bytes saved and the percentage cut.',
                'Hit Copy and drop the result into your style.min.css.',
            ],
            'faq' => [
                ['q' => 'Why was 0px not turned into 0?', 'a' => 'A bare zero does not always behave like a zero with a unit, especially in typed calculations. This tool shortens values such as 0.50em to .5em and 1.0 to 1 without stripping units from 0px or 0s.'],
                ['q' => 'Why is the space between li and first-child still there?', 'a' => 'That space is a selector combinator. li :first-child matches a first-child descendant of an li, while li:first-child matches the li itself if it is the first child. Removing the space would change what is selected.'],
                ['q' => 'Do all six-digit colours get shortened?', 'a' => 'No. Only when all three pairs repeat: #aabbcc becomes #abc, but #aabbcd is left alone. Eight-digit colours with alpha follow the same rule down to four digits, and uppercase hex is lowercased.'],
                ['q' => 'What does this tool not do?', 'a' => 'The tool does not merge duplicate rules, build shorthands or strip vendor prefixes. The input limit is 2 million characters. Minification is not validation, so check the result on the pages that use the stylesheet.'],
            ],
        ],
        'tr' => [
            'intro' => 'calc(100% - 20px) içindeki eksi işaretinin çevresindeki boşlukları kaldırmak ifadeyi geçersiz kılar. Tarayıcıda çalışan bu küçültücü stil dosyasını belirteçlere ayırır; metin dizileri, URL değerleri ve hesaplama boşlukları gibi yaygın durumları korur. Canlı CSS\'i değiştirmeden önce çıktıyı inceleyin.',
            'steps' => [
                'CSS kodunuzu giris kutusuna yapistirin veya Ornek dugmesine basip deneme sayfasini yukleyin.',
                'Alttaki dort secenegi ayarlayin: renk kisaltma, gereksiz sifirlari kirpma, bos kurallari atma ve lisans yorumlarini koruma.',
                'Cikti aninda olusur; ustteki kartlar orijinal boyutu, kucultulmus boyutu, kazanilan bayti ve yuzde azalmayi gosterir.',
                'Kopyala dugmesine basip sonucu style.min.css dosyaniza yapistirin.',
            ],
            'faq' => [
                ['q' => '0px neden 0 olmadi?', 'a' => 'Birimsiz sıfır, özellikle türü belirli hesaplamalarda, birimli sıfırla her zaman aynı davranmaz. Araç 0.50em değerini .5em, 1.0 değerini 1 yapar; 0px ve 0s birimlerini kaldırmaz.'],
                ['q' => 'li ile first-child arasindaki bosluk neden duruyor?', 'a' => 'Bu boşluk bir seçici birleştiricisidir. li :first-child bir li öğesinin ilk çocuk olan alt öğesini, li:first-child ise kendisi ilk çocuk olan li öğesini eşleştirir. Boşluğu kaldırmak eşleşmeyi değiştirir.'],
                ['q' => 'Alti haneli her renk kisalir mi?', 'a' => 'Hayir. Yalnizca uc cift de kendi icinde ayni oldugunda: #aabbcc rengi #abc olur ama #aabbcd aynen kalir. Alfa iceren sekiz haneli renkler ayni kurala gore dort haneye iner ve buyuk harfli hex kucuk harfe cevrilir.'],
                ['q' => 'Bu arac neleri yapmaz?', 'a' => 'Araç yinelenen kuralları birleştirmez, kısaltılmış özellik üretmez ve tarayıcı öneklerini silmez. Girdi sınırı 2 milyon karakterdir. Küçültme doğrulama değildir; sonucu bu stil dosyasını kullanan sayfalarda kontrol edin.'],
            ],
        ],
    ],

    'css-triangle' => [
        'ru' => [
            'intro' => 'CSS-треугольник — это видимая часть границы блока без размеров. При ширине и высоте 0 стороны сходятся в точке и становятся клиньями. Чтобы оставить один треугольник, сделайте остальные прозрачными. Для треугольника вверх шириной 80px нужны боковые границы по 40px, а не по 80px.',
            'steps' => [
                0 => 'Выберите направление в сетке 3×3: четыре прямых и четыре угловых варианта.',
                1 => 'Задайте ширину и высоту ползунками или числами. Зафиксируйте пропорции для равностороннего треугольника или углового варианта с углом в 45 градусов.',
                2 => 'Выберите заливку в палитре или введите HEX-код. При желании переименуйте селектор.',
                3 => 'Включите логические свойства, если вариант с границами должен зеркально отражаться в RTL.',
                4 => 'Скопируйте CSS для границ или соседний вариант clip-path.',
            ],
            'faq' => [
                0 => [
                    'q' => 'Почему мой CSS-треугольник не отображается?',
                    'a' => 'Проверьте, что ширина и высота элемента нулевые, а правила границ применяются. Окрашенная граница формирует заливку, а прозрачные — остальные стороны фигуры.',
                ],
                1 => [
                    'q' => 'Можно ли добавить градиент или контур к треугольнику на границах?',
                    'a' => 'Вариант с границами заливается сплошным цветом. Для градиента или изображения используйте clip-path. Чтобы имитировать контур, разместите за треугольником второй, немного большего размера.',
                ],
                2 => [
                    'q' => 'Отразится ли треугольник на странице с RTL?',
                    'a' => 'Физические свойства border-left и border-right не переставляются. Логический вариант через border-inline-start и border-inline-end отражается в горизонтальной раскладке RTL. Координаты clip-path остаются физическими.',
                ],
                3 => [
                    'q' => 'Какие ограничения у генератора?',
                    'a' => 'Он создаёт плоские одноцветные треугольники до 300px в восьми фиксированных направлениях. Для произвольного угла, скруглённой вершины или поворота используйте SVG или CSS-трансформацию.',
                ],
            ],
        ],
        'az' => [
            'intro' => 'CSS üçbucağı ölçüsüz qutunun görünən bir kənarlığıdır. En və hündürlük 0 olduqda kənarlıq hissələri bir nöqtədə şüa kimi birləşir. Qalanları şəffaf edin ki, bir üçbucaq qalsın. Yuxarı baxan 80px enli üçbucaq üçün yan kənarlıqların hər biri 40px olmalıdır, 80px yox.',
            'steps' => [
                0 => '3×3 xanadan istiqamət seçin: dörd düz və dörd künc üçbucağı.',
                1 => 'Eni və hündürlüyü sürgülər və ya rəqəm sahələri ilə təyin edin. Bərabərtərəfli üçbucaq, yaxud 45 dərəcəlik künc variantı üçün nisbəti kilidləyin.',
                2 => 'Doldurma rəngini seçicidən götürün və ya HEX kodu yazın. İstəsəniz, çıxış seçicisinin adını dəyişin.',
                3 => 'Kenarlıqla yaradılan variant RTL səhifələrdə əks olunmalıdırsa, məntiqi xassələri aktiv edin.',
                4 => 'Sərhəd CSS-ini və ya yanındakı clip-path variantını kopyalayın.',
            ],
            'faq' => [
                0 => [
                    'q' => 'CSS üçbucağım niyə görünmür?',
                    'a' => 'Elementin eni və hündürlüyünün sıfır olduğunu, kənarlıq qaydalarının tətbiq edildiyini yoxlayın. Rəngli kənarlıq doldurmanı, şəffaf kənarlıqlar isə formanın qalan tərəflərini müəyyən edir.',
                ],
                1 => [
                    'q' => 'Kənarlıqla qurulan üçbucağa qradiyent və ya kontur vermək olar?',
                    'a' => 'Kənarlıq variantı düz rənglə doldurulur. Qradiyent və ya şəkil üçün clip-path variantından istifadə edin. Konturu göstərmək üçün kiçik üçbucağın arxasına bir qədər böyüyünü yerləşdirin.',
                ],
                2 => [
                    'q' => 'Üçbucaq RTL səhifələrdə çevrilirmi?',
                    'a' => 'Fiziki border-left və border-right yerlərini dəyişmir. Məntiqi variant border-inline-start və border-inline-end ilə üfüqi RTL düzənində əks olunur. clip-path koordinatları fiziki olaraq qalır.',
                ],
                3 => [
                    'q' => 'Bu generatorun məhdudiyyətləri nələrdir?',
                    'a' => 'Alət səkkiz sabit istiqamətdə 300px-dək yastı, təkrəng üçbucaqlar yaradır. Sərbəst bucaqlar, yumru uclar və ya döndərmə üçün SVG və yaxud CSS çevirməsindən istifadə edin.',
                ],
            ],
        ],
        'fr' => [
            'intro' => 'Un triangle CSS est un bord visible d’une boîte sans dimensions. Avec une largeur et une hauteur à 0, les bordures forment des secteurs triangulaires ; rendez les autres transparents. Un triangle pointant vers le haut et large de 80px utilise des bordures latérales de 40px chacune, pas 80px.',
            'steps' => [
                0 => 'Choisissez une direction dans la grille 3×3 : quatre directions droites et quatre triangles d’angle.',
                1 => 'Réglez la largeur et la hauteur avec les curseurs ou les champs. Verrouillez les proportions pour un triangle équilatéral ou à 45 degrés dans les coins.',
                2 => 'Choisissez une couleur de remplissage ou entrez un code hexadécimal. Vous pouvez renommer le sélecteur de sortie.',
                3 => 'Activez les propriétés logiques si la version à bordures doit s’inverser en RTL.',
                4 => 'Copiez le CSS à bordures ou la version clip-path affichée à côté.',
            ],
            'faq' => [
                0 => [
                    'q' => 'Pourquoi mon triangle CSS ne s’affiche-t-il pas ?',
                    'a' => 'Vérifiez que la largeur et la hauteur de l’élément sont nulles et que les bordures sont appliquées. La bordure colorée définit le remplissage, les bordures transparentes définissent les autres côtés.',
                ],
                1 => [
                    'q' => 'Peut-on ajouter un dégradé ou un contour à un triangle formé de bordures ?',
                    'a' => 'La version à bordures est remplie d’une couleur unie. Pour un dégradé ou une image, utilisez clip-path. Pour simuler un contour, placez un triangle légèrement plus grand derrière le petit.',
                ],
                2 => [
                    'q' => 'Le triangle s’inverse-t-il sur une page RTL ?',
                    'a' => 'Les côtés physiques border-left et border-right ne s’inversent pas. L’option logique utilise border-inline-start et border-inline-end pour une inversion en mode horizontal RTL. Les coordonnées clip-path restent physiques.',
                ],
                3 => [
                    'q' => 'Quelles sont les limites du générateur ?',
                    'a' => 'Il génère des triangles plats d’une seule couleur, jusqu’à 300px, dans huit directions fixes. Pour des angles libres, des pointes arrondies ou des rotations, utilisez SVG ou une transformation CSS.',
                ],
            ],
        ],
        'ar' => [
            'intro' => 'مثلث CSS هو الجزء المرئي من حدّ صندوق بلا أبعاد. اجعل العرض والارتفاع 0 لتلتقي الحدود في نقطة وتظهر بشكل أوتاد. اجعل الحدود الأخرى شفّافة ليبقى مثلث واحد. ولمثلث متجه إلى الأعلى بعرض 80px، يكون عرض كل حدّ جانبي 40px لا 80px.',
            'steps' => [
                0 => 'اختر اتجاهًا في شبكة 3×3: أربعة أسهم مستقيمة وأربعة مثلثات ركنية.',
                1 => 'اضبط العرض والارتفاع بأشرطة التمرير أو حقول الأرقام، أو اقفل النسب للحصول على مثلث متساوي الأضلاع، أو زاوية 45 درجة في الأشكال الركنية.',
                2 => 'اختر لون التعبئة من المنتقي أو اكتب رمز HEX، وغيّر اسم المحدِّد الناتج إن أردت.',
                3 => 'فعّل الخصائص المنطقية إذا أردت عكس اتجاه نسخة الحدود في صفحات RTL.',
                4 => 'انسخ CSS للحدود أو نسخة clip-path المجاورة.',
            ],
            'faq' => [
                0 => [
                    'q' => 'لماذا لا يظهر مثلث CSS؟',
                    'a' => 'تحقّق من أن عرض العنصر وارتفاعه يساويان صفرًا وأن قواعد الحدود مطبّقة. يشكّل الحدّ الملوّن التعبئة، وتشكّل الحدود الشفّافة بقية أضلاع الشكل.',
                ],
                1 => [
                    'q' => 'هل يمكن إضافة تدرّج أو إطار إلى مثلث الحدود؟',
                    'a' => 'تُملأ نسخة الحدود بلون موحّد. استخدم نسخة clip-path للتدرّج أو الصورة، ولإظهار إطار ضع مثلثًا أكبر قليلًا خلف مثلث أصغر.',
                ],
                2 => [
                    'q' => 'هل ينعكس المثلث في صفحات RTL؟',
                    'a' => 'لا يتبادَل border-left وborder-right موضعيهما لأنهما مرتبطان بجانبين فعليين. يستخدم الخيار المنطقي border-inline-start وborder-inline-end لينعكس الشكل في التخطيط الأفقي RTL. وتظل إحداثيات clip-path فعلية.',
                ],
                3 => [
                    'q' => 'ما حدود هذا المولّد؟',
                    'a' => 'ينتج المولّد مثلثات مسطّحة أحادية اللون حتى 300px في ثمانية اتجاهات ثابتة. استخدم SVG أو تحويلات CSS للزوايا الحرة أو الرؤوس المستديرة أو التدوير.',
                ],
            ],
        ],
        'fa' => [
            'intro' => 'مثلث CSS در واقع شکل نیست؛ یکی از چهار حاشیهٔ یک عنصر صفر در صفر است. وقتی width و height صفر باشند، چهار حاشیه در یک نقطه به هم می‌رسند و مرورگر هرکدام را به صورت یک گوهٔ مثلثی رسم می‌کند؛ سه‌تا را transparent کنید، یکی باقی می‌ماند. به همین دلیل برای مثلث رو به بالا با عرض ۸۰ پیکسل باید حاشیهٔ چپ و راست را ۴۰ پیکسل بدهید، نه ۸۰.',
            'steps' => [
                'جهت را از شبکهٔ سه در سه انتخاب کنید؛ چهار جهت اصلی و چهار مثلث گوشه‌ای در دسترس است.',
                'عرض و ارتفاع را با اسلایدر یا کادر عددی تنظیم کنید، یا قفل تناسب را بزنید تا مثلث متساوی‌الاضلاع (و در حالت گوشه‌ای، ۴۵ درجه) شود.',
                'رنگ را از انتخابگر بردارید یا کد هگز را مستقیم تایپ کنید و در صورت نیاز نام کلاس خروجی را عوض کنید.',
                'اگر نسخهٔ مبتنی بر حاشیه باید در صفحه‌های RTL قرینه شود، خواص منطقی را فعال کنید.',
                'کد روش border یا نسخهٔ clip-path کنارش را کپی کنید.',
            ],
            'faq' => [
                ['q' => 'چرا مثلث CSS من نمایش داده نمی‌شود؟', 'a' => 'بررسی کنید عرض و ارتفاع عنصر صفر باشد و قواعد حاشیه اعمال شوند. حاشیهٔ رنگی داخل مثلث را می‌سازد و حاشیه‌های شفاف بقیهٔ اضلاع را شکل می‌دهند.'],
                ['q' => 'می‌شود به مثلث border گرادیان یا کادر داد؟', 'a' => 'نسخهٔ مبتنی بر حاشیه با یک رنگ یکدست پر می‌شود. برای گرادیان یا تصویر از نسخهٔ clip-path استفاده کنید؛ برای شبیه‌سازی دورخط، مثلثی کمی بزرگ‌تر پشت مثلث کوچک قرار دهید.'],
                ['q' => 'مثلث در صفحهٔ فارسی برعکس می‌شود؟', 'a' => 'خواص فیزیکی border-left و border-right جابه‌جا نمی‌شوند. گزینهٔ منطقی از border-inline-start و border-inline-end استفاده می‌کند و در چیدمان افقی RTL قرینه می‌شود. مختصات clip-path فیزیکی باقی می‌مانند.'],
                ['q' => 'محدودیت این ابزار چیست؟', 'a' => 'فقط مثلث‌های تک‌رنگ تا ۳۰۰ پیکسل و در همان هشت جهت ثابت تولید می‌کند. زاویهٔ دلخواه، نوک گِرد و مثلث چرخیده خارج از دامنهٔ کار آن است؛ برای این‌ها باید سراغ SVG یا transform بروید.'],
            ],
        ],
        'en' => [
            'intro' => 'A CSS triangle is not a shape at all — it is one border of a zero-sized box. Set width and height to 0 and the four borders collapse to a single point, so the browser paints each one as a wedge; make three transparent and a single triangle is left. That is why an 80px-wide upward triangle needs left and right borders of 40px each, not 80px.',
            'steps' => [
                'Pick a direction in the 3×3 grid — four straight arrows plus four corner triangles.',
                'Set width and height with the sliders or number boxes, or tick lock proportion for an equilateral triangle (45 degrees for the corner shapes).',
                'Choose a fill color with the picker or type a hex code, and rename the output selector if you want.',
                'Enable logical properties if the border version needs to mirror on RTL pages.',
                'Copy the border CSS, or the clip-path version next to it.',
            ],
            'faq' => [
                ['q' => 'Why is my CSS triangle not showing up?', 'a' => 'Check that the element has zero width and height and that the border declarations are applied. The coloured border sets the fill, and the transparent borders set the other sides of the shape.'],
                ['q' => 'Can I put a gradient or an outline on a CSS border triangle?', 'a' => 'The generated border version is filled with a solid colour. Use the clip-path version for a gradient or image; to simulate an outline, layer a slightly larger triangle behind a smaller one.'],
                ['q' => 'Does the triangle flip on RTL pages?', 'a' => 'Physical border-left and border-right do not swap. The logical border option uses border-inline-start and border-inline-end, so it mirrors in a horizontal RTL layout. The clip-path coordinates stay physical.'],
                ['q' => 'What are the limits of this generator?', 'a' => 'It produces flat single-color triangles up to 300px in eight fixed directions. Arbitrary angles, rounded tips and rotated triangles are out of scope — use SVG or a CSS transform for those.'],
            ],
        ],
        'tr' => [
            'intro' => 'CSS üçgeni aslında bir şekil değil, sıfır boyutlu bir kutunun tek bir kenarlığıdır. width ve height sıfır olunca dört kenarlık tek bir noktada buluşur ve tarayıcı her birini bir kama olarak boyar; üçünü transparent yaparsanız geriye tek üçgen kalır. Bu yüzden 80 piksel genişliğinde yukarı bakan bir üçgende sol ve sağ kenarlıklar 80 değil, 40 piksel olmalıdır.',
            'steps' => [
                '3×3 ızgaradan bir yön seçin: dört düz ok ve dört köşe üçgeni.',
                'Genişlik ve yüksekliği kaydırıcı veya sayı kutusuyla ayarlayın ya da eşkenar üçgen (köşelerde 45 derece) için oran kilidini işaretleyin.',
                'Rengi seçiciden alın veya hex kodunu yazın, isterseniz çıktıdaki seçici adını değiştirin.',
                'Kenarlık tabanlı sürüm RTL sayfalarda aynalanacaksa mantıksal özellikleri etkinleştirin.',
                'border kodunu veya yanındaki clip-path sürümünü kopyalayın.',
            ],
            'faq' => [
                ['q' => 'CSS üçgenim neden görünmüyor?', 'a' => 'Öğenin genişlik ve yüksekliğinin sıfır olduğunu ve kenarlık tanımlarının uygulandığını kontrol edin. Renkli kenarlık dolguyu, şeffaf kenarlıklar şeklin diğer kenarlarını belirler.'],
                ['q' => 'CSS üçgenine degrade veya çerçeve eklenebilir mi?', 'a' => 'Üretilen kenarlık sürümü düz renkle doldurulur. Gradyan veya görsel için clip-path sürümünü kullanın. Anahat görünümü için küçük üçgenin arkasına biraz daha büyük bir üçgen yerleştirin.'],
                ['q' => 'Üçgen RTL sayfalarda ters döner mi?', 'a' => 'Fiziksel border-left ile border-right yer değiştirmez. Mantıksal seçenekte border-inline-start ve border-inline-end kullanılır; sonuç yatay RTL düzeninde aynalanır. clip-path koordinatları fiziksel kalır.'],
                ['q' => 'Bu aracın sınırları neler?', 'a' => 'Sekiz sabit yönde, 300 piksele kadar düz tek renkli üçgenler üretir. Serbest açılar, yuvarlatılmış uçlar ve döndürülmüş üçgenler kapsam dışıdır; bunlar için SVG veya CSS transform gerekir.'],
            ],
        ],
    ],

    'cubic-bezier' => [
        'ru' => [
            'intro' => 'Стандартная кривая CSS ease — это cubic-bezier(0.25, 0.1, 0.25, 1): к середине времени она проходит уже 80.2% пути. Начало и конец закреплены в (0,0) и (1,1), перемещать можно только две управляющие точки. x должен оставаться в пределах 0–1, иначе CSS отклонит выражение; y может выйти за границы и дать перебег.',
            'steps' => [
                0 => 'Перетащите голубую и фиолетовую точки или выберите одну через Tab и сдвигайте стрелками.',
                1 => 'Либо откройте список готовых вариантов: linear, ease, easeOutBack, material-standard и другие.',
                2 => 'Вставьте готовое выражение cubic-bezier() в поле импорта и нажмите «Применить». «Развернуть» отражает кривую в обратном направлении.',
                3 => 'Следите за движением, полосой прогресса и изменением прозрачности. Задайте длительность, как в вашей анимации.',
                4 => 'Передвиньте ползунок, чтобы узнать f(x) в нужной точке, затем скопируйте значение cubic-bezier() или весь фрагмент CSS.',
            ],
            'faq' => [
                0 => [
                    'q' => 'Почему x ограничен от 0 до 1, а y — нет?',
                    'a' => 'Функция CSS переводит входной прогресс по x в выходной по y. Значения x1 и x2 должны лежать в диапазоне 0–1; иначе браузер отклоняет объявление. Контрольные значения y не ограничены: прогресс может выйти выше 1 или опуститься ниже 0.',
                ],
                1 => [
                    'q' => 'Отличаются ли слова вроде ease-in-out от записи cubic-bezier?',
                    'a' => 'Нет, это сокращения. ease-in-out — ровно cubic-bezier(0.42, 0, 0.58, 1); ease — (0.25, 0.1, 0.25, 1), ease-in — (0.42, 0, 1, 1), ease-out — (0, 0, 0.58, 1), linear — (0, 0, 1, 1). За названиями нет дополнительного поведения.',
                ],
                2 => [
                    'q' => 'Можно ли сделать отскок или пружину?',
                    'a' => 'Одна кубическая кривая Безье может выйти за целевое значение, но не повторит серию колебаний. Для эффекта отскока или пружины используйте несколько ключевых кадров либо linear() с несколькими опорными точками.',
                ],
                3 => [
                    'q' => 'Зачем на предпросмотре полое фиолетовое кольцо?',
                    'a' => 'Заполненную точку перемещает расчёт кривой инструмента. Полым кольцом управляет браузер через полученный CSS, поэтому траектории можно сравнить на глаз. На предпросмотр влияют время запуска и замедление фоновых вкладок.',
                ],
            ],
        ],
        'az' => [
            'intro' => 'CSS ease əyrisi cubic-bezier(0.25, 0.1, 0.25, 1) deməkdir və vaxtın ortasında yolun 80.2%-ni artıq keçmiş olur. Son nöqtələr (0,0) və (1,1) koordinatlarına daimi bağlıdır; yalnız iki idarə nöqtəsi dəyişir. x 0–1 aralığında qalmalıdır, yoxsa brauzer qaydanı rədd edər; y aralıqdan çıxıb hədəfi aşa bilər.',
            'steps' => [
                0 => 'Mavi-yaşıl və bənövşəyi idarə nöqtələrini sürükləyin və ya Tab ilə birini seçib ox düymələri ilə hərəkət etdirin.',
                1 => 'Yaxud açılan siyahıdan hazır variant seçin: linear, ease, easeOutBack, material-standard və digərləri.',
                2 => 'Mövcud cubic-bezier() ifadəsini idxal sahəsinə yapışdırıb «Tətbiq et» düyməsini basın. Tərsinə çevirmə seçimi əyrini güzgüləyir.',
                3 => 'Hərəkətə, irəliləyiş zolağına və şəffaflıq dəyişməsinə baxın. Sürgü ilə öz animasiyanızın müddətini təyin edin.',
                4 => 'İstənilən irəliləyiş nöqtəsində f(x) dəyərini oxumaq üçün sürgünü çəkin; sonra cubic-bezier() dəyərini və ya bütün CSS hissəsini kopyalayın.',
            ],
            'faq' => [
                0 => [
                    'q' => 'x niyə 0 ilə 1 arasında, y isə məhdudiyyətsizdir?',
                    'a' => 'CSS işlevi x üzərindəki giriş irəliləyişini y üzrə çıxışa çevirir. x1 və x2 idarə dəyərlərinin hər biri 0–1 aralığında olmalıdır; əks halda brauzer qaydanı rədd edir. y idarə dəyərləri aralıqdan çıxa bilər və nəticə 1-dən yuxarı və ya 0-dan aşağı ola bilər.',
                ],
                1 => [
                    'q' => 'ease-in-out kimi açar sözlər açıq cubic-bezier yazılışından fərqli işləyirmi?',
                    'a' => 'Xeyr, bunlar qısa yazılışlardır. ease-in-out tam olaraq cubic-bezier(0.42, 0, 0.58, 1), ease (0.25, 0.1, 0.25, 1), ease-in (0.42, 0, 1, 1), ease-out (0, 0, 0.58, 1), linear isə (0, 0, 1, 1) deməkdir. Adlar əlavə davranış yaratmır.',
                ],
                2 => [
                    'q' => 'Bununla sıçrama və ya yay effekti yarada bilərəmmi?',
                    'a' => 'Tək kubik Bézier əyrisi hədəfi aşa bilər, amma təkrarlanan salınımları yarada bilməz. Sıçrama və ya yay effekti üçün ardıcıl açar kadrlardan və ya çoxnöqtəli linear() funksiyasından istifadə edin.',
                ],
                3 => [
                    'q' => 'Önizləmədəki içi boş bənövşəyi halqa nə üçündür?',
                    'a' => 'Dolu nöqtə alətin əyri hesabı ilə hərəkət edir. Boş halqanı isə brauzer yaradılmış CSS ilə aparır; hər iki yolu vizual müqayisə etmək olar. Vaxtlama və fon vərəqinin yavaşladılması önizləməyə təsir edə bilər.',
                ],
            ],
        ],
        'fr' => [
            'intro' => 'La courbe CSS ease vaut cubic-bezier(0.25, 0.1, 0.25, 1) : à mi-temps, elle a déjà parcouru 80.2% de la distance. Les extrémités restent en (0,0) et (1,1) ; seuls les deux points de contrôle se déplacent. x doit rester dans 0–1 pour que la déclaration soit valide, tandis que y peut sortir de cet intervalle et produire un dépassement.',
            'steps' => [
                0 => 'Faites glisser les points cyan et violet ou sélectionnez-en un avec Tab, puis déplacez-le avec les flèches.',
                1 => 'Ou choisissez un préréglage dans la liste : linear, ease, easeOutBack, material-standard, etc.',
                2 => 'Collez une valeur cubic-bezier() dans le champ d’importation et cliquez sur « Appliquer ». L’option d’inversion reflète la courbe.',
                3 => 'Observez le mouvement, la barre de progression et le fondu. Réglez le curseur sur la durée de votre animation réelle.',
                4 => 'Déplacez le curseur pour lire f(x) à la progression voulue, puis copiez la valeur cubic-bezier() ou l’extrait CSS complet.',
            ],
            'faq' => [
                0 => [
                    'q' => 'Pourquoi x est-il limité entre 0 et 1 alors que y ne l’est pas ?',
                    'a' => 'La fonction CSS associe la progression d’entrée sur x à la progression de sortie sur y. Les valeurs x1 et x2 doivent rester dans 0–1, sinon le navigateur rejette la déclaration. Les valeurs de contrôle y peuvent sortir de cet intervalle et la progression dépasser 1 ou descendre sous 0.',
                ],
                1 => [
                    'q' => 'Les mots-clés comme ease-in-out diffèrent-ils d’une valeur cubic-bezier ?',
                    'a' => 'Non, ce sont des raccourcis. ease-in-out vaut exactement cubic-bezier(0.42, 0, 0.58, 1), ease vaut (0.25, 0.1, 0.25, 1), ease-in vaut (0.42, 0, 1, 1), ease-out vaut (0, 0, 0.58, 1) et linear vaut (0, 0, 1, 1). Ces noms n’ajoutent aucun autre comportement.',
                ],
                2 => [
                    'q' => 'Peut-on créer un rebond ou un effet ressort ?',
                    'a' => 'Une seule courbe de Bézier cubique peut dépasser la cible, mais ne reproduit pas des oscillations répétées. Pour un rebond ou un ressort, utilisez plusieurs images clés ou une interpolation linear() à plusieurs points.',
                ],
                3 => [
                    'q' => 'À quoi sert l’anneau violet creux dans l’aperçu ?',
                    'a' => 'Le point plein suit le calcul de l’outil. Le navigateur déplace l’anneau creux avec le CSS généré : les trajectoires peuvent ainsi être comparées visuellement. La synchronisation et le ralentissement des onglets en arrière-plan peuvent modifier l’aperçu.',
                ],
            ],
        ],
        'ar' => [
            'intro' => 'منحنى ease في CSS يساوي cubic-bezier(0.25, 0.1, 0.25, 1)، ويقطع 80.2% من المسافة عند منتصف الزمن. الطرفان ثابتان عند (0,0) و(1,1)، ويمكنك تحريك نقطتَي التحكّم فقط. يجب أن يبقى x ضمن 0–1 وإلا رفض المتصفّح القاعدة، بينما يمكن أن يتجاوز y هذا النطاق فيتخطّى الناتج الهدف.',
            'steps' => [
                0 => 'اسحب نقطتَي التحكّم السماوية والبنفسجية، أو حدّد إحداهما بمفتاح Tab وحرّكها بمفاتيح الأسهم.',
                1 => 'أو اختر إعدادًا جاهزًا من القائمة، مثل linear أو ease أو easeOutBack أو material-standard.',
                2 => 'الصق قيمة cubic-bezier() موجودة في حقل الاستيراد ثم اضغط «تطبيق». ويعكس خيار القلب المنحنى إلى اتجاهه المقابل.',
                3 => 'راقب الحركة وشريط التقدّم ومسار التلاشي، واضبط منزلق المدّة على مدّة الحركة الفعلية لديك.',
                4 => 'حرّك منزلق العيّنة لقراءة f(x) عند أي نقطة تقدّم، ثم انسخ قيمة cubic-bezier() أو مقتطف CSS الكامل.',
            ],
            'faq' => [
                0 => [
                    'q' => 'لماذا ينحصر x بين 0 و1 بينما لا ينحصر y؟',
                    'a' => 'تربط دالّة التوقيت في CSS تقدّم الإدخال على x بتقدّم الناتج على y. يجب أن تظلّ كل من x1 وx2 ضمن 0–1، وإلا رفض المتصفّح التصريح. ويمكن لقيم التحكّم على y أن تخرج من النطاق؛ فيتجاوز التقدّم 1 أو ينخفض دون 0.',
                ],
                1 => [
                    'q' => 'هل تختلف كلمات مثل ease-in-out عن قيمة cubic-bezier الصريحة؟',
                    'a' => 'لا، هي صيغ مختصرة فقط. تساوي ease-in-out تمامًا cubic-bezier(0.42, 0, 0.58, 1)، وتساوي ease ‏(0.25, 0.1, 0.25, 1)، وease-in ‏(0.42, 0, 1, 1)، وease-out ‏(0, 0, 0.58, 1)، وlinear ‏(0, 0, 1, 1). لا تضيف الأسماء أي سلوك خفي.',
                ],
                2 => [
                    'q' => 'هل يمكن إنشاء ارتداد أو أثر نابض؟',
                    'a' => 'يمكن لمنحنى بيزيه تكعيبي واحد تجاوز الهدف، لكنه لا يُحاكي التذبذبات المتكرّرة. لأثر الارتداد أو النابض، استخدم سلسلة من الإطارات المفتاحية أو دالّة linear() بعدّة نقاط.',
                ],
                3 => [
                    'q' => 'فيمَ تفيد الحلقة البنفسجية المجوّفة في المعاينة؟',
                    'a' => 'تتبع النقطة الممتلئة حساب المنحنى في الأداة. ويحرك المتصفّح الحلقة المجوّفة باستخدام CSS الناتج، فيمكن مقارنة المسارين بصريًا. وقد يؤثر التوقيت وإبطاء علامات التبويب في الخلفية على المعاينة.',
                ],
            ],
        ],
        'fa' => [
            'intro' => 'مقدار ease در CSS همان cubic-bezier(0.25, 0.1, 0.25, 1) است و برخلاف تصور رایج، در نیمهٔ زمان انیمیشن حدود ۸۰ درصد مسیر را طی کرده است. دو سر منحنی روی نقاط (0,0) و (1,1) قفل‌اند و فقط دو نقطهٔ کنترل در اختیار شماست. مقدار x باید بین ۰ و ۱ بماند وگرنه مرورگر کل قاعده را نامعتبر می‌شمارد و کنار می‌گذارد، اما y می‌تواند از این بازه بیرون بزند و حرکت را پرشی کند.',
            'steps' => [
                'نقطه‌های کنترل فیروزه‌ای و بنفش را روی شبکه بکشید، یا با Tab روی یکی بایستید و با کلیدهای جهت‌دار جابه‌جایش کنید.',
                'یا از فهرست کشویی یک پیش‌تنظیم آماده انتخاب کنید: linear، ease، easeOutBack، material-standard و موارد دیگر.',
                'برای بارگذاری منحنی موجود، مقدار cubic-bezier() را در کادر ورودی بچسبانید و دکمهٔ اعمال را بزنید؛ دکمهٔ معکوس، منحنی را وارونه می‌کند.',
                'سه نوار پیش‌نمایش یعنی جابه‌جایی، نوار پیشرفت و محو شدن را ببینید و لغزندهٔ مدت را روی زمان واقعی انیمیشن خود تنظیم کنید.',
                'با لغزندهٔ نمونه‌بردار مقدار f(x) را در هر نقطه بخوانید، سپس مقدار cubic-bezier() یا قطعهٔ کامل CSS را کپی کنید.',
            ],
            'faq' => [
                ['q' => 'چرا x فقط می‌تواند بین ۰ و ۱ باشد ولی y آزاد است؟', 'a' => 'تابع زمان‌بندی CSS پیشرفت ورودی روی x را به پیشرفت خروجی روی y نگاشت می‌کند. x1 و x2 هر کدام باید بین 0 و 1 باشند؛ مرورگر مقدار خارج از این بازه را رد می‌کند. کنترل‌های y محدود به آن نیستند و خروجی می‌تواند بیش از 1 یا کمتر از 0 باشد.'],
                ['q' => 'آیا کلیدواژه‌هایی مثل ease-in-out رفتار ویژه‌ای دارند؟', 'a' => 'خیر، این کلیدواژه‌ها صرفاً نام مستعار هستند. در استاندارد، ease-in-out دقیقاً برابر cubic-bezier(0.42, 0, 0.58, 1) تعریف شده است، همان‌طور که ease برابر (0.25, 0.1, 0.25, 1)، ease-in برابر (0.42, 0, 1, 1)، ease-out برابر (0, 0, 0.58, 1) و linear برابر (0, 0, 1, 1) است. هیچ منطق پنهانی پشت آن‌ها نیست.'],
                ['q' => 'می‌توانم با این ابزار حرکت فنری یا جهشی بسازم؟', 'a' => 'یک بزیر مکعبی می‌تواند از مقدار هدف عبور کند، اما نوسان‌های پی‌درپی را بازسازی نمی‌کند. برای جهش یا اثر فنر از چند keyframe یا تابع linear() با چند نقطه استفاده کنید.'],
                ['q' => 'حلقهٔ توخالی بنفش در پیش‌نمایش چه فرقی با نقطهٔ پر دارد؟', 'a' => 'نقطهٔ توپر از محاسبهٔ منحنی ابزار استفاده می‌کند. مرورگر حلقهٔ توخالی را با CSS تولیدشده حرکت می‌دهد تا بتوان مسیرها را بصری مقایسه کرد. زمان‌بندی و محدودسازی زبانهٔ پس‌زمینه می‌تواند روی پیش‌نمایش اثر بگذارد.'],
            ],
        ],
        'en' => [
            'intro' => 'CSS ease is not a gentle curve — it is cubic-bezier(0.25, 0.1, 0.25, 1), and at the halfway point in time it has already covered 80.2% of the distance. The two endpoints are locked at (0,0) and (1,1), so only the two control points are yours to move. x must stay within 0–1 or the browser throws the whole declaration away as invalid, while y is free to leave that range and produce overshoot.',
            'steps' => [
                'Drag the cyan and violet control points on the grid, or focus one with Tab and nudge it with the arrow keys.',
                'Or pick a named preset from the dropdown — linear, ease, easeOutBack, material-standard and more.',
                'Paste an existing cubic-bezier() into the import box and press Apply to load it; Reverse mirrors the curve into its opposite.',
                'Watch the movement, progress bar and fade lanes, and set the duration slider to the length your real animation uses.',
                'Drag the sampler slider to read f(x) at any progress point, then copy the cubic-bezier() value or the full CSS snippet.',
            ],
            'faq' => [
                ['q' => 'Why can x only be between 0 and 1 when y is unrestricted?', 'a' => 'The CSS timing function maps input progress on x to output progress on y. The control values x1 and x2 must each be within 0–1; the browser rejects a declaration outside that range. The y controls can go beyond it, and the curve can output progress above 1 or below 0.'],
                ['q' => 'Do keywords like ease-in-out behave differently from a raw cubic-bezier?', 'a' => 'No, they are pure shorthand. The spec defines ease-in-out as exactly cubic-bezier(0.42, 0, 0.58, 1), just as ease is (0.25, 0.1, 0.25, 1), ease-in is (0.42, 0, 1, 1), ease-out is (0, 0, 0.58, 1) and linear is (0, 0, 1, 1). There is no hidden behaviour behind the names.'],
                ['q' => 'Can I build a bounce or spring with this?', 'a' => 'A single cubic Bézier can overshoot, but it cannot reproduce repeated oscillations. Use a sequence of keyframes or a multi-stop linear() easing for a bounce or spring effect.'],
                ['q' => 'What is the hollow violet ring in the preview for?', 'a' => 'The filled dot uses the tool’s curve calculation. The browser moves the hollow ring using the generated CSS, so their tracks offer a visual comparison. Timing and background-tab throttling can affect the preview.'],
            ],
        ],
        'tr' => [
            'intro' => 'CSS ease değeri aslında cubic-bezier(0.25, 0.1, 0.25, 1) demektir ve sürenin tam yarısında mesafenin yüzde 80 kadarını çoktan almış olur. Eğrinin iki ucu (0,0) ve (1,1) noktalarına sabitlenmiştir, yalnızca iki kontrol noktası sizin elinizdedir. x değeri 0 ile 1 arasında kalmak zorundadır, yoksa tarayıcı kuralın tamamını geçersiz sayıp atar; y ise bu aralığın dışına çıkıp taşma etkisi üretebilir.',
            'steps' => [
                'Izgara üzerindeki turkuaz ve mor kontrol noktalarını sürükleyin ya da Tab ile birini seçip yön tuşlarıyla kaydırın.',
                'Veya açılır listeden hazır bir eğri seçin: linear, ease, easeOutBack, material-standard ve diğerleri.',
                'Mevcut bir eğriyi yüklemek için cubic-bezier() değerini içe aktarma kutusuna yapıştırıp Uygula düğmesine basın; Ters çevir düğmesi eğrinin tersini üretir.',
                'Hareket, ilerleme çubuğu ve solma şeritlerini izleyin ve süre kaydırıcısını gerçek animasyonunuzun süresine ayarlayın.',
                'Örnekleyici kaydırıcısıyla herhangi bir noktadaki f(x) değerini okuyun, ardından cubic-bezier() değerini veya tam CSS parçasını kopyalayın.',
            ],
            'faq' => [
                ['q' => 'y serbestken x neden yalnızca 0 ile 1 arasında olabiliyor?', 'a' => 'CSS zamanlama işlevi x üzerindeki giriş ilerlemesini y üzerindeki çıkışa eşler. x1 ve x2 denetim değerlerinin her biri 0–1 aralığında olmalıdır; tarayıcı bunun dışındaki bildirimi reddeder. y denetimleri bu aralığın dışına çıkabilir; sonuç 1\'in üzerinde veya 0\'ın altında olabilir.'],
                ['q' => 'ease-in-out gibi anahtar kelimeler farklı mı davranır?', 'a' => 'Hayır, bunlar tamamen kısayoldur. Standart ease-in-out değerini tam olarak cubic-bezier(0.42, 0, 0.58, 1) diye tanımlar; aynı şekilde ease (0.25, 0.1, 0.25, 1), ease-in (0.42, 0, 1, 1), ease-out (0, 0, 0.58, 1) ve linear (0, 0, 1, 1) demektir. İsimlerin arkasında gizli bir davranış yoktur.'],
                ['q' => 'Bununla zıplama veya yay efekti yapabilir miyim?', 'a' => 'Tek bir kübik Bézier hedefi aşabilir, ancak art arda gelen salınımları üretemez. Sekme veya yay etkisi için bir anahtar kare dizisi ya da çok duraklı linear() kullanın.'],
                ['q' => 'Önizlemedeki içi boş mor halka ne işe yarar?', 'a' => 'Dolu nokta aracın eğri hesabıyla ilerler. Boş halkayı tarayıcı, üretilen CSS ile hareket ettirir; böylece yolları görsel olarak karşılaştırabilirsiniz. Zamanlama ve arka plan sekmesinin yavaşlatılması önizlemeyi etkileyebilir.'],
            ],
        ],
    ],

    'html-formatter' => [
        'ru' => [
            'intro' => 'Пробелы в pre и textarea могут быть значимы. В HTML иногда разрешено опускать закрывающие теги, например li, но только при определённых условиях. Форматировщик разбивает исходный текст на токены и строит дерево для отступов; это не полный браузерный парсер HTML.',
            'steps' => [
                0 => 'Вставьте HTML в поле: форматирование выполняется по мере ввода.',
                1 => 'Выберите отступ: 2, 3, 4 или 8 пробелов либо табуляция.',
                2 => 'Включите перенос длинных открывающих тегов, чтобы каждый атрибут помещался на отдельной строке.',
                3 => 'Посмотрите счётчики строк, элементов и максимальной глубины вложенности. Проверьте предупреждения и номера указанных в них строк.',
                4 => 'Скопируйте результат кнопкой «Копировать».',
            ],
            'faq' => [
                0 => [
                    'q' => 'Почему содержимое pre не получило новых отступов?',
                    'a' => 'Это сделано намеренно. Пробелы в pre и textarea важны: изменение отступов меняет отображение страницы. Содержимое этих элементов сохраняется без правок. script и style переоформляются при включении опции, кроме случаев с обратной кавычкой, когда содержимое оставляют как есть.',
                ],
                1 => [
                    'q' => 'Почему инструмент не дописывает закрывающий тег для br или img?',
                    'a' => 'Элементы вроде br и img в HTML пустые: закрывающего тега у них нет. Форматировщик также распознаёт устаревший param и сохраняет необязательную косую черту в конце пустого тега, если она была.',
                ],
                2 => [
                    'q' => 'Означает ли предупреждение о тегах, что мой HTML сломан?',
                    'a' => 'Не обязательно. Форматировщик учитывает типичные необязательные теги и указывает на возможные проблемы: закрывающий тег без пары или пересекающиеся элементы. Для проверки соответствия стандарту используйте валидатор HTML.',
                ],
                3 => [
                    'q' => 'Какие ограничения у инструмента?',
                    'a' => 'Ввод ограничен 800,000 символами, вложенность — 512 уровнями. Это форматировщик, а не полный валидатор W3C: он не проверяет имена атрибутов и семантику и не переносит длинный текст внутри абзаца.',
                ],
            ],
        ],
        'az' => [
            'intro' => 'pre və textarea daxilindəki boşluqlar önəmli ola bilər. HTML müəyyən şərtlərdə li kimi bağlanış teqlərini yazmamağa icazə verir. Alət girintini qurmaq üçün girdini tokenlərə ayırır və ağac yaradır; tam brauzer HTML ayrışdırıcısı deyil.',
            'steps' => [
                0 => 'HTML-i giriş sahəsinə yapışdırın; mətn yazıldıqca formatlanır.',
                1 => 'Girintini seçin: 2, 3, 4 və ya 8 boşluq, yaxud tab.',
                2 => 'Uzun açılış teqləri seçimini aktiv edin ki, hər atribut ayrı sətirdə görünsün.',
                3 => 'Aşağıda çıxış sətirlərinin, elementlərin sayını və maksimum iç-içə dərinliyi oxuyun. Struktur xəbərdarlıqlarını sətir nömrələri ilə yoxlayın.',
                4 => '«Kopyala» düyməsi ilə nəticəni kopyalayın.',
            ],
            'faq' => [
                0 => [
                    'q' => 'pre blokunun məzmununa niyə girinti verilmədi?',
                    'a' => 'Bu məqsədlidir. pre və textarea daxilində boşluqlar önəmlidir; girintini dəyişmək səhifənin görünüşünü dəyişə bilər. Mətn olduğu kimi saxlanılır. script və style həmin seçim aktiv olduqda yenidən girintilənir, ancaq tərs dırnaq olduqda məzmun dəyişdirilmir.',
                ],
                1 => [
                    'q' => 'Alət niyə br və ya img üçün bağlanış teqi əlavə etmir?',
                    'a' => 'br və img kimi elementlər HTML-də boşdur və bağlanış teqi yoxdur. Alət köhnə param elementini də tanıyır və boş teqdə varsa, sondakı ixtiyari kəsr işarəsini saxlayır.',
                ],
                2 => [
                    'q' => 'Uyğunsuz teq xəbərdarlığı HTML-in pozulduğunu göstərirmi?',
                    'a' => 'Həmişə yox. Alət bağlanış teqlərinin buraxıldığı adi halları nəzərə alır və uyğun açılışı olmayan bağlanış teqi və ya iç-içə yerləşməyən elementlər kimi problemləri göstərir. Standarta uyğunluğu HTML validatoru ilə yoxlayın.',
                ],
                3 => [
                    'q' => 'Məhdudiyyətlər hansılardır?',
                    'a' => 'Girdi 800,000 simvolla, iç-içə dərinlik isə 512 səviyyə ilə məhdudlaşır. Bu biçimləndirici tam W3C validatoru deyil; atribut adları və semantika yoxlanılmır, abzasdakı uzun mətn yeni sətirlərə bölünmür.',
                ],
            ],
        ],
        'fr' => [
            'intro' => 'Les espaces dans pre et textarea peuvent être significatifs. HTML permet d’omettre certaines balises de fermeture, comme li, sous certaines conditions. Le formateur découpe le texte en unités syntaxiques et construit un arbre pour l’indentation ; ce n’est pas un analyseur HTML complet de navigateur.',
            'steps' => [
                0 => 'Collez le HTML dans la zone de saisie : il se met en forme au fil de la saisie.',
                1 => 'Choisissez le retrait : 2, 3, 4 ou 8 espaces, ou une tabulation.',
                2 => 'Activez l’option pour les longues balises ouvrantes afin de placer chaque attribut sur une ligne.',
                3 => 'Consultez les compteurs de lignes, d’éléments et de profondeur maximale, puis vérifiez les éventuels avertissements et leurs numéros de ligne.',
                4 => 'Copiez le résultat avec le bouton prévu à cet effet.',
            ],
            'faq' => [
                0 => [
                    'q' => 'Pourquoi le contenu de mon bloc pre n’a-t-il pas été réindenté ?',
                    'a' => 'C’est volontaire. Les espaces dans pre et textarea ont un effet sur l’affichage, les modifier changerait la page. Le contenu est conservé tel quel. Dans script et style, le retrait n’est recalculé que si l’option est activée et en l’absence d’accent grave dans le bloc.',
                ],
                1 => [
                    'q' => 'Pourquoi l’outil n’ajoute-t-il jamais de balise de fermeture pour br ou img ?',
                    'a' => 'Les éléments comme br et img sont vides en HTML et n’ont pas de balise de fermeture. Le formateur reconnaît également l’ancien élément param et conserve une barre oblique finale lorsqu’elle est présente dans une balise vide.',
                ],
                2 => [
                    'q' => 'Un avertissement sur les balises signifie-t-il toujours que mon HTML est invalide ?',
                    'a' => 'Pas forcément. Le formateur connaît les omissions courantes et signale des problèmes possibles, comme une fermeture sans ouverture ou des éléments qui se chevauchent. Utilisez un validateur HTML pour vérifier la conformité.',
                ],
                3 => [
                    'q' => 'Quelles sont les limites ?',
                    'a' => 'La saisie est limitée à 800,000 caractères et l’imbrication à 512 niveaux. Ce formateur n’est pas un validateur W3C complet : il ne contrôle ni le nom des attributs ni les règles sémantiques et ne coupe pas les longues portions de texte d’un paragraphe.',
                ],
            ],
        ],
        'ar' => [
            'intro' => 'قد تكون المسافات في pre وtextarea مؤثّرة. ويسمح HTML بحذف بعض وسوم الإغلاق مثل li في ظروف محدّدة. تقسم أداة التنسيق الإدخال إلى وحدات نحوية وتبني شجرة لترتيب المسافات البادئة؛ وليست محلّل HTML كاملًا مثل الذي يستخدمه المتصفّح.',
            'steps' => [
                0 => 'الصق HTML في حقل الإدخال، وسيُنسَّق أثناء الكتابة.',
                1 => 'اختر المسافة البادئة: 2 أو 3 أو 4 أو 8 مسافات، أو علامة جدولة.',
                2 => 'فعّل خيار وسوم الفتح الطويلة ليظهر كلّ سمة في سطر مستقلّ.',
                3 => 'اطّلع على عدّادات سطور الناتج والعناصر وأقصى عمق للتداخل، وراجع تحذيرات البنية مع أرقام أسطرها.',
                4 => 'انسخ الناتج باستخدام زر النسخ.',
            ],
            'faq' => [
                0 => [
                    'q' => 'لماذا لم تتغيّر المسافات البادئة داخل كتلة pre؟',
                    'a' => 'هذا مقصود. للفراغات في pre وtextarea أثر على العرض، وتغيير المسافات البادئة يغيّر مظهر الصفحة. يُترك المحتوى كما هو. يمكن إعادة تنسيق script وstyle عند تفعيل الخيار، لكنهما يُتركان دون تغيير إذا احتويا على علامة الاقتباس المائلة.',
                ],
                1 => [
                    'q' => 'لماذا لا تضيف الأداة وسم إغلاق لـbr أو img؟',
                    'a' => 'العناصر مثل br وimg فارغة في HTML ولا وسم إغلاق لها. تتعرّف الأداة أيضًا على العنصر القديم param وتحافظ على الشرطة المائلة الاختيارية في نهاية الوسم الفارغ إن وُجدت.',
                ],
                2 => [
                    'q' => 'هل يعني تحذير عدم توازن الوسوم دائمًا أن HTML غير صالح؟',
                    'a' => 'ليس بالضرورة. تراعي الأداة الحالات الشائعة لحذف وسوم الإغلاق، وتنبه إلى مشكلات محتملة مثل وسم إغلاق بلا مقابل أو عناصر متداخلة بشكل خاطئ. استخدم مدقّق HTML للتحقّق من المطابقة للمعيار.',
                ],
                3 => [
                    'q' => 'ما حدود الأداة؟',
                    'a' => 'الحدّ 800,000 محرف في الإدخال و512 مستوى من التداخل. الأداة منسّق لا مدقّق W3C كامل؛ فلا تتحقّق من أسماء السمات أو القواعد الدلالية، ولا تقسّم النصّ الطويل داخل الفقرة إلى أسطر.',
                ],
            ],
        ],
        'fa' => [
            'intro' => 'فاصله‌ها در pre و textarea می‌توانند معنی‌دار باشند و HTML در شرایط مشخص اجازه می‌دهد برخی تگ‌های پایانی مانند li حذف شوند. ابزار برای تورفتگی ورودی را به توکن می‌شکند و درختی می‌سازد؛ تجزیه‌گر کامل HTML مرورگر نیست.',
            'steps' => [
                'کد HTML را در کادر ورودی بچسبانید؛ قالب‌بندی همان لحظه انجام می‌شود.',
                'تورفتگی را انتخاب کنید: ۲، ۳، ۴ یا ۸ فاصله، یا تب.',
                'اگر تگ‌های باز طولانی دارید گزینه‌ی شکستن تگ باز را روشن کنید تا هر ویژگی روی خط خودش بیفتد.',
                'شمارنده‌های پایین را ببینید: خط خروجی، تعداد عنصر و بیشترین عمق تودرتویی؛ هشدارهای ساختاری هم با شماره‌ی خط نمایش داده می‌شوند.',
                'خروجی را با دکمه‌ی کپی بردارید.',
            ],
            'faq' => [
                ['q' => 'چرا محتوای داخل pre من تورفته نشد؟', 'a' => 'عمدی است. فاصله‌های داخل pre و textarea معنادار هستند و مرورگر عیناً نشانشان می‌دهد، پس تورفتگی دادن به آن‌ها ظاهر صفحه را تغییر می‌داد. محتوای این دو تگ بایت‌به‌بایت کپی می‌شود. محتوای script و style فرق دارد: با روشن بودن گزینه‌اش دوباره تورفتگی می‌گیرد، مگر آنکه داخلش رشته‌ی قالبی با بک‌تیک باشد که در آن صورت دست‌نخورده می‌ماند.'],
                ['q' => 'چرا برای br یا img تگ بسته اضافه نمی‌شود؟', 'a' => 'عناصری مانند br و img در HTML تهی‌اند و تگ پایانی ندارند. ابزار عنصر قدیمی param را هم می‌شناسد و اسلش اختیاری پایان تگ تهی را در صورت وجود حفظ می‌کند.'],
                ['q' => 'هشدار تگ بسته‌نشده حتماً یعنی کد من خراب است؟', 'a' => 'نه لزوماً. ابزار موارد رایجِ حذف تگ پایانی را در نظر می‌گیرد و احتمال خطاهایی مانند تگ پایانِ بدون جفت یا عناصر هم‌پوشان را اعلام می‌کند. برای انطباق با استاندارد از اعتبارسنج HTML استفاده کنید.'],
                ['q' => 'محدودیت‌های این ابزار چیست؟', 'a' => 'ورودی تا ۸۰۰ هزار نویسه و تودرتویی تا ۵۱۲ سطح پذیرفته می‌شود. ضمناً این یک قالب‌بند است نه اعتبارسنج کامل W3C: نام ویژگی‌ها یا رعایت قواعد معنایی را بررسی نمی‌کند و متن طولانی داخل یک پاراگراف را هم به چند خط نمی‌شکند.'],
            ],
        ],
        'en' => [
            'intro' => 'Whitespace in pre and textarea can be significant, and HTML allows omission of some end tags such as li under specific conditions. This formatter tokenizes the input and builds a tree to organize indentation; it is not a full browser HTML parser.',
            'steps' => [
                'Paste your HTML into the input box; formatting runs as you type.',
                'Pick the indent: 2, 3, 4 or 8 spaces, or a tab.',
                'Turn on the long-opening-tag option to give each attribute its own line.',
                'Read the counters below for output lines, element count and maximum nesting depth, and check any structure warnings with their line numbers.',
                'Copy the result with the copy button.',
            ],
            'faq' => [
                ['q' => 'Why was the content of my pre block left un-indented?', 'a' => 'On purpose. Whitespace inside pre and textarea is significant and rendered literally, so re-indenting it would visibly change the page. Those two elements are copied through byte for byte. Script and style bodies are different: they get re-indented when that option is on, unless they contain a backtick template literal, in which case the tool leaves them alone.'],
                ['q' => 'Why does the tool never add a closing tag for br or img?', 'a' => 'Elements such as br and img are void in HTML and have no closing tag. The formatter also recognizes the legacy param element and preserves an optional trailing slash where it appears on a void tag.'],
                ['q' => 'Does an unbalanced-tag warning always mean my HTML is broken?', 'a' => 'Not necessarily. The formatter accounts for common omitted end tags and flags potential problems such as an unmatched closing tag or overlapping elements. Use an HTML validator to check conformance.'],
                ['q' => 'What are the limits?', 'a' => 'Input is capped at 800,000 characters and nesting at 512 levels. It is a formatter, not a full W3C validator: it does not check attribute names or semantic rules, and it does not re-wrap a long run of text inside a paragraph.'],
            ],
        ],
        'tr' => [
            'intro' => 'pre ve textarea içindeki boşluklar önemli olabilir. HTML, belirli koşullarda li gibi bazı kapanış etiketlerinin atlanmasına izin verir. Biçimlendirici girinti için girdiyi belirteçlere ayırıp bir ağaç oluşturur; tam bir tarayıcı HTML ayrıştırıcısı değildir.',
            'steps' => [
                'HTML kodunu giriş kutusuna yapıştırın; biçimlendirme siz yazarken çalışır.',
                'Girintiyi seçin: 2, 3, 4 veya 8 boşluk ya da sekme.',
                'Uzun açılış etiketleri seçeneğini açarak her özniteliği kendi satırına indirin.',
                'Alttaki sayaçlardan çıktı satırını, öğe sayısını ve en fazla iç içe derinliği görün; yapı uyarılarını satır numarasıyla okuyun.',
                'Sonucu kopyala düğmesiyle alın.',
            ],
            'faq' => [
                ['q' => 'pre bloğumun içi neden girintilenmedi?', 'a' => 'Bilerek. pre ve textarea içindeki boşluklar anlamlıdır ve tarayıcı bunları olduğu gibi gösterir; girintilemek sayfanın görünümünü değiştirirdi. Bu iki öğenin içeriği bayt bayt kopyalanır. script ve style ise seçenek açıkken yeniden girintilenir; ancak içinde ters tırnaklı şablon dizesi varsa araç onlara dokunmaz.'],
                ['q' => 'br veya img için neden kapanış etiketi eklenmiyor?', 'a' => 'br ve img gibi öğeler HTML\'de boştur ve kapanış etiketi yoktur. Biçimlendirici eski param öğesini de tanır ve boş bir etiketteki isteğe bağlı son eğik çizgiyi korur.'],
                ['q' => 'Kapanmayan etiket uyarısı her zaman kodumun bozuk olduğu anlamına mı gelir?', 'a' => 'Hayır, her zaman değil. Biçimlendirici yaygın kapanış etiketi atlamalarını hesaba katar; eşleşmeyen kapanış etiketi veya iç içe geçmeyen öğeler gibi olası sorunları işaretler. Standarda uygunluk için bir HTML doğrulayıcı kullanın.'],
                ['q' => 'Sınırlar neler?', 'a' => 'Girdi 800.000 karakter, iç içe geçme 512 seviye ile sınırlıdır. Bu bir biçimlendiricidir, tam bir W3C doğrulayıcısı değildir: öznitelik adlarını veya anlamsal kuralları denetlemez ve bir paragraf içindeki uzun metni satırlara bölmez.'],
            ],
        ],
    ],

    'image-compressor' => [
        'ru' => [
            'intro' => 'Перекодируйте изображение в JPEG или, если браузер поддерживает экспорт, в WebP. Настройте качество, при необходимости уменьшите размеры и сравните результат перед скачиванием. Изображение обрабатывается в вашем браузере.',
            'steps' => [
                0 => 'Перетащите изображение в область загрузки или нажмите на неё, чтобы выбрать файл.',
                1 => 'Выберите JPEG или WebP и настройте ползунок качества.',
                2 => 'При необходимости ограничьте длину большей стороны, чтобы уменьшить изображение.',
                3 => 'Посмотрите процент экономии и сравните исходник с результатом рядом.',
                4 => 'Скачайте сжатый файл.',
            ],
            'faq' => [
                0 => [
                    'q' => 'Какое качество выбрать для сайта?',
                    'a' => 'Для веб-фото начните со значений от 70 до 80. Сравните детализацию и размер своего файла: подходящее значение зависит от снимка, формата и кодировщика.',
                ],
                1 => [
                    'q' => 'Вернёт ли повторное сжатие JPEG качество?',
                    'a' => 'Нет. Перекодирование JPEG не возвращает потерянные детали и может добавить новые потери. Берите лучший доступный оригинал, а не пережимайте предыдущий результат снова и снова.',
                ],
                2 => [
                    'q' => 'Что выбрать: WebP или JPEG?',
                    'a' => 'WebP поддерживает прозрачность, если браузер умеет его экспортировать. JPEG прозрачность не хранит: при экспорте в JPEG инструмент заливает прозрачные области белым. Сравните фактические файлы по размеру и виду.',
                ],
                3 => [
                    'q' => 'Почему результат иногда крупнее оригинала?',
                    'a' => 'Если изображение уже хорошо сжато и оптимизировано, перекодирование может увеличить файл. Инструмент сообщит об этом; снизьте качество или оставьте оригинал.',
                ],
            ],
        ],
        'az' => [
            'intro' => 'Şəkli JPEG və ya brauzeriniz ixracı dəstəkləyirsə WebP formatında yenidən kodlayın. Keyfiyyəti seçin, lazımdırsa ölçüləri kiçildin və endirməzdən əvvəl nəticəni müqayisə edin. Şəkil brauzerinizdə emal olunur.',
            'steps' => [
                0 => 'Şəkli sahəyə sürükləyin və ya fayl seçmək üçün sahəyə klikləyin.',
                1 => 'JPEG və ya WebP çıxışını seçin və keyfiyyət sürgüsünü tənzimləyin.',
                2 => 'Ölçüləri də azaltmaq istəyirsinizsə, ən uzun tərəfin həddini aktiv edin.',
                3 => 'Qənaət faizinə baxın və ilkin şəkli sıxılmış şəkillə yan-yana müqayisə edin.',
                4 => 'Sıxılmış faylı endirin.',
            ],
            'faq' => [
                0 => [
                    'q' => 'Veb üçün hansı keyfiyyəti seçmək lazımdır?',
                    'a' => 'Veb fotosu üçün ilkin olaraq 70 ilə 80 arasında keyfiyyət seçin. Öz şəklinizin detalları və fayl ölçüsünü müqayisə edin; uyğun dəyər şəkildən, formatdan və kodlayıcıdan asılıdır.',
                ],
                1 => [
                    'q' => 'JPEG-i yenidən sıxmaq keyfiyyəti geri qaytarırmı?',
                    'a' => 'Xeyr. JPEG-i yenidən kodlamaq itirilən detalları bərpa etmir və əlavə itki yarada bilər. Son ixracı dəfələrlə sıxmaq əvəzinə əlinizdəki ən yaxşı mənbədən istifadə edin.',
                ],
                2 => [
                    'q' => 'WebP, yoxsa JPEG?',
                    'a' => 'Brauzer WebP ixrac edə bilirsə, bu format şəffaflığı dəstəkləyir. JPEG dəstəkləmir; JPEG ixracında alət şəffaf yerləri ağ rənglə doldurur. Alınan faylları ölçü və görünüşünə görə müqayisə edin.',
                ],
                3 => [
                    'q' => 'Çıxış niyə bəzən ilkin fayldan böyük olur?',
                    'a' => 'Şəkil artıq yaxşı sıxılıb optimallaşdırılıbsa, yenidən kodlaşdırma faylı böyüdə bilər. Alət bunu bildirir; keyfiyyəti azaldın və ya ilkin faylı saxlayın.',
                ],
            ],
        ],
        'fr' => [
            'intro' => 'Réencodez une image en JPEG ou, si votre navigateur permet son export, en WebP. Réglez la qualité, réduisez au besoin les dimensions et comparez avant de télécharger. L’image sélectionnée est traitée dans votre navigateur.',
            'steps' => [
                0 => 'Déposez une image dans la zone ou cliquez dessus pour choisir un fichier.',
                1 => 'Choisissez JPEG ou WebP et ajustez le curseur de qualité.',
                2 => 'Activez au besoin la limite du côté le plus long pour réduire aussi les dimensions.',
                3 => 'Lisez le pourcentage économisé et comparez l’original et la version compressée côte à côte.',
                4 => 'Téléchargez le fichier compressé.',
            ],
            'faq' => [
                0 => [
                    'q' => 'Quelle qualité choisir pour le Web ?',
                    'a' => 'Pour une photo Web, essayez une qualité de 70 à 80 comme point de départ. Comparez les détails et la taille de votre propre photo ; le bon réglage dépend de l’image, du format et de l’encodeur.',
                ],
                1 => [
                    'q' => 'Recompresser un JPEG restaure-t-il sa qualité ?',
                    'a' => 'Non. Réencoder un JPEG ne restaure pas les détails perdus et peut en faire perdre d’autres. Repartez de la meilleure source disponible au lieu de recompresser plusieurs fois le dernier export.',
                ],
                2 => [
                    'q' => 'WebP ou JPEG : que choisir ?',
                    'a' => 'WebP conserve la transparence si le navigateur sait l’exporter. JPEG ne la prend pas en charge : l’outil remplit en blanc les zones transparentes à l’export JPEG. Comparez la taille et l’apparence des fichiers obtenus.',
                ],
                3 => [
                    'q' => 'Pourquoi le résultat est-il parfois plus volumineux que l’original ?',
                    'a' => 'Si l’image est déjà bien compressée et optimisée, un réencodage peut l’alourdir. L’outil vous prévient ; baissez la qualité ou conservez l’original.',
                ],
            ],
        ],
        'ar' => [
            'intro' => 'أعِد ترميز الصورة بصيغة JPEG، أو بصيغة WebP إذا كان متصفّحك يدعم تصديرها. اضبط الجودة وقلّل الأبعاد عند الحاجة وقارن الناتج قبل التنزيل. تعالج الأداة الصورة المحدّدة داخل متصفّحك.',
            'steps' => [
                0 => 'أسقط صورة في المربّع أو انقر عليه لاختيار ملف.',
                1 => 'اختر إخراج JPEG أو WebP واضبط منزلق الجودة.',
                2 => 'فعّل اختياريًا حدّ الضلع الأطول لتقليل أبعاد الصورة أيضًا.',
                3 => 'اطّلع على نسبة التوفير وقارن الأصل والنسخة المضغوطة جنبًا إلى جنب.',
                4 => 'نزّل الملف المضغوط.',
            ],
            'faq' => [
                0 => [
                    'q' => 'ما الجودة المناسبة للويب؟',
                    'a' => 'جرّب جودةً بين 70 و80 كنقطة بداية لصورة ويب. قارن التفاصيل وحجم صورتك نفسها؛ فالقيمة المناسبة تعتمد على الصورة والصيغة والمرمّز.',
                ],
                1 => [
                    'q' => 'هل يعيد ضغط JPEG جودته؟',
                    'a' => 'لا. لا يعيد ترميز JPEG التفاصيل المفقودة وقد يسبّب فقدانًا إضافيًا. استخدم أفضل مصدر متاح بدل إعادة ضغط آخر ملف مُصدَّر مرارًا.',
                ],
                2 => [
                    'q' => 'أيهما أختار، WebP أم JPEG؟',
                    'a' => 'يدعم WebP الشفافية عندما يتمكّن المتصفّح من تصديره. لا يدعمها JPEG؛ لذا تملأ الأداة المناطق الشفّافة بالأبيض عند تصدير JPEG. قارن حجم الملفات الناتجة ومظهرها.',
                ],
                3 => [
                    'q' => 'لماذا يكون الناتج أحيانًا أكبر من الملف الأصلي؟',
                    'a' => 'إذا كانت الصورة مضغوطة ومحسّنة مسبقًا، فقد يزيد حجمها عند إعادة الترميز. تنبّهك الأداة عند حدوث ذلك؛ قلّل الجودة أو احتفظ بالأصل.',
                ],
            ],
        ],
        'fa' => [
            'intro' => 'تصویر را به JPEG یا در صورت پشتیبانی خروجی مرورگر به WebP تبدیل کنید. کیفیت را تنظیم کنید، در صورت نیاز ابعاد را کوچک کنید و پیش از دانلود مقایسه کنید. ابزار تصویر انتخابی را در مرورگر پردازش می‌کند.',
            'steps' => [
                'تصویر را روی کادر بکشید و رها کنید، یا برای انتخاب فایل روی آن کلیک کنید.',
                'فرمت خروجی را JPEG یا WebP انتخاب و کیفیت را با لغزنده تنظیم کنید.',
                'در صورت نیاز گزینه‌ی محدودکردن بزرگ‌ترین ضلع را فعال کنید تا ابعاد هم کوچک شود.',
                'درصد کاهش حجم و مقایسه‌ی کنارِ‌هم تصویر اصلی و فشرده را ببینید.',
                'فایل فشرده‌شده را دانلود کنید.',
            ],
            'faq' => [
                ['q' => 'کیفیت مناسب برای وب چقدر است؟', 'a' => 'برای عکس وب، کیفیت 70 تا 80 را به‌عنوان نقطهٔ شروع امتحان کنید. جزئیات و حجم عکس خودتان را مقایسه کنید؛ مقدار مناسب به تصویر، قالب و رمزگذار بستگی دارد.'],
                ['q' => 'آیا فشرده‌سازی دوباره‌ی یک JPEG کیفیت را برمی‌گرداند؟', 'a' => 'نه. رمزگذاری دوبارهٔ JPEG جزئیات ازدست‌رفته را برنمی‌گرداند و ممکن است افت بیشتری اضافه کند. از بهترین فایل مبدأ استفاده کنید و خروجی قبلی را پی‌درپی فشرده نکنید.'],
                ['q' => 'WebP بهتر است یا JPEG؟', 'a' => 'اگر مرورگر خروجی WebP بدهد، این قالب شفافیت را پشتیبانی می‌کند. JPEG شفافیت ندارد؛ ابزار هنگام خروجی JPEG بخش‌های شفاف را سفید می‌کند. اندازه و ظاهر فایل‌های واقعی را مقایسه کنید.'],
                ['q' => 'چرا خروجی من گاهی بزرگ‌تر از فایل اصلی شد؟', 'a' => 'اگر تصویر از قبل فشرده و بهینه باشد، کدگذاری دوباره می‌تواند حجم را بیشتر کند. در این حالت ابزار هشدار می‌دهد؛ کیفیت را پایین بیاورید یا همان فایل اصلی را نگه دارید.'],
            ],
        ],
        'en' => [
            'intro' => 'Re-encode an image as JPEG or, if your browser supports export, WebP. Adjust quality, optionally shrink the dimensions and compare the result before downloading. The tool processes the selected image in your browser.',
            'steps' => [
                'Drop an image onto the box, or click it to choose a file.',
                'Pick JPEG or WebP output and set the quality slider.',
                'Optionally turn on the largest-side limit to shrink the dimensions too.',
                'Read the percent saved and compare the original and compressed side by side.',
                'Download the compressed file.',
            ],
            'faq' => [
                ['q' => 'What quality should I use for the web?', 'a' => 'For a web photo, try quality 70 to 80 as a starting point. Compare detail and file size on your own photo; the useful setting depends on the image, format and encoder.'],
                ['q' => 'Does re-compressing a JPEG restore quality?', 'a' => 'No. Re-encoding a JPEG cannot restore lost detail and can introduce more loss. Use the best available source instead of repeatedly compressing the last export.'],
                ['q' => 'WebP or JPEG?', 'a' => 'WebP supports transparency when the browser can export it. JPEG does not; this tool fills transparent areas with white when exporting JPEG. Compare the actual files for size and appearance.'],
                ['q' => 'Why was my output sometimes larger than the original?', 'a' => 'If the image is already compressed and optimised, re-encoding can increase its size. The tool warns you when this happens; lower the quality or keep the original.'],
            ],
        ],
        'tr' => [
            'intro' => 'Görseli JPEG ya da tarayıcınız dışa aktarmayı destekliyorsa WebP olarak yeniden kodlayın. Kaliteyi ayarlayın, isterseniz boyutları küçültün ve indirmeden önce sonucu karşılaştırın. Araç seçilen görseli tarayıcınızda işler.',
            'steps' => [
                'Bir görseli kutuya bırakın veya dosya seçmek için üzerine tıklayın.',
                'JPEG veya WebP çıktısını seçin ve kalite kaydırıcısını ayarlayın.',
                'Boyutları da küçültmek için en uzun kenar sınırını isteğe bağlı açın.',
                'Kazanılan yüzdeyi okuyun ve orijinal ile sıkıştırılmışı yan yana karşılaştırın.',
                'Sıkıştırılmış dosyayı indirin.',
            ],
            'faq' => [
                ['q' => 'Web için hangi kaliteyi kullanmalıyım?', 'a' => 'Web fotoğrafı için başlangıçta 70 ile 80 arası kaliteyi deneyin. Fotoğrafınızın ayrıntısını ve dosya boyutunu karşılaştırın; uygun ayar görsele, biçime ve kodlayıcıya bağlıdır.'],
                ['q' => 'Bir JPEG yeniden sıkıştırmak kaliteyi geri getirir mi?', 'a' => 'Hayır. JPEG\'i yeniden kodlamak kayıp ayrıntıları geri getirmez ve yeni kayıplar ekleyebilir. Son çıktıyı tekrar tekrar sıkıştırmak yerine erişebildiğiniz en iyi kaynağı kullanın.'],
                ['q' => 'WebP mi JPEG mi?', 'a' => 'Tarayıcı WebP dışa aktarabiliyorsa bu biçim saydamlığı destekler. JPEG desteklemez; araç JPEG çıktısında saydam alanları beyazla doldurur. Boyutu ve görünümü çıkan dosyalar üzerinden karşılaştırın.'],
                ['q' => 'Çıktım neden bazen orijinalden büyük oldu?', 'a' => 'Görsel zaten sıkıştırılmış ve optimize edilmişse yeniden kodlama boyutu artırabilir. Araç bu durumda sizi uyarır; kaliteyi düşürün veya orijinali saklayın.'],
            ],
        ],
    ],

    'image-filters' => [
        'ru' => [
            'intro' => 'Примените восемь фильтров в фиксированном порядке, оцените сочетание и скопируйте полученное значение CSS filter. Изменение порядка функций может повлиять на вид. Тестовая таблица помогает быстро сравнить настройки.',
            'steps' => [
                0 => 'Перетащите изображение или нажмите, чтобы выбрать файл. Можно начать с цветовой таблицы 600×400, которая открывается по умолчанию.',
                1 => 'Возьмите за основу готовый эффект: Noir, Vintage, Vivid, Faded, Dreamy, Negative или Neon.',
                2 => 'Настройте восемь ползунков: яркость, контраст, насыщенность, оттенки серого, сепию, смену тона, инверсию и размытие.',
                3 => 'Нажмите «Сравнить», чтобы переключать обработанное изображение и исходник.',
                4 => 'Скопируйте фильтр в таблицу стилей или экспортируйте рабочий холст в PNG, если браузер поддерживает фильтры Canvas.',
            ],
            'faq' => [
                0 => [
                    'q' => 'Чёрно-белый фильтр — это среднее трёх каналов?',
                    'a' => 'Нет. grayscale использует коэффициенты яркости: 0.2126 красного + 0.7152 зелёного + 0.0722 синего. Чистый красный становится rgb(54,54,54), чистый зелёный — rgb(182,182,182), а простое среднее дало бы обоим 85. Загрузите пример и поднимите ползунок оттенков серого до 100.',
                ],
                1 => [
                    'q' => 'Воссоздаёт ли CSS в точности то, что на предпросмотре?',
                    'a' => 'Скопированный CSS использует те же функции и порядок. Масштаб и особенности отрисовки могут повлиять на результат, особенно на размытие, выраженное в CSS-пикселях. Если фильтры Canvas недоступны, предпросмотр использует CSS, а PNG-экспорт отключён.',
                ],
                2 => [
                    'q' => 'Уходит ли изображение на сервер и есть ли лимит размера?',
                    'a' => 'Инструмент не отправляет файл. Рабочий холст ограничен 2400 пикселями по длинной стороне; экспорт PNG использует те же размеры.',
                ],
                3 => [
                    'q' => 'Почему при размытии становятся прозрачными края?',
                    'a' => 'Размытие усредняет соседние пиксели, а за краем изображения начинается прозрачная область. Это обычное поведение фильтра. Чтобы избежать эффекта, обрежьте несколько пикселей по краям после скачивания или уменьшите радиус размытия.',
                ],
            ],
        ],
        'az' => [
            'intro' => 'Səkkiz şəkil filtrini sabit ardıcıllıqla tətbiq edin, birgə təsiri görün və CSS filter dəyərini kopyalayın. Funksiyaların sırası görünüşü dəyişə bilər. İlkin rəng cədvəli ayarları tez müqayisə etməyə kömək edir.',
            'steps' => [
                0 => 'Şəkli sahəyə sürükləyin və ya fayl seçin; istəsəniz, ilkin yüklənən 600×400 rəng cədvəli ilə başlayın.',
                1 => 'Başlanğıc üçün Noir, Vintage, Vivid, Faded, Dreamy, Negative və ya Neon şablonlarından birini seçin.',
                2 => 'Səkkiz sürgünü tənzimləyin: parlaqlıq, kontrast, doyma, boz ton, sepiya, çalar döndərmə, inversiya və bulanıqlıq.',
                3 => 'Filtrli nəticə ilə toxunulmamış ilkin şəkil arasında keçmək üçün «Müqayisə et» düyməsinə basın.',
                4 => 'Filtri üslub faylına kopyalayın və ya brauzer Canvas filtrlərini dəstəkləyirsə işçi tuvali PNG kimi endirin.',
            ],
            'faq' => [
                0 => [
                    'q' => 'Boz ton üç kanalın sadə ortalamasıdırmı?',
                    'a' => 'Xeyr. grayscale hesablama üçün 0.2126 qırmızı + 0.7152 yaşıl + 0.0722 mavi işlədir. Saf qırmızı rgb(54,54,54), saf yaşıl rgb(182,182,182) olur; sadə orta hər ikisinə 85 verərdi. Görmək üçün nümunə cədvəlini açın və boz ton sürgüsünü 100-ə qaldırın.',
                ],
                1 => [
                    'q' => 'CSS sətri önizləmədəki görünüşü dəqiq təkrarlayırmı?',
                    'a' => 'Kopyalanan CSS eyni filtrləri eyni ardıcıllıqla istifadə edir. Miqyas və brauzer çəkilişi, xüsusən CSS pikselləri ilə ölçülən bulanıqlıq radiusuna təsir edə bilər. Canvas filtrləri olmadıqda önizləmə CSS ilə göstərilir və PNG ixracı bağlıdır.',
                ],
                2 => [
                    'q' => 'Şəkil hər hansı serverə yüklənirmi və ölçü həddi varmı?',
                    'a' => 'Alət şəkli yükləmir. İşçi tuvalın ən uzun tərəfi ən çox 2400 pikselə endirilir və PNG eyni iş ölçüləri ilə ixrac olunur.',
                ],
                3 => [
                    'q' => 'Bulanıqlıq artıranda kənarlar niyə şəffaf olur?',
                    'a' => 'Bulanıqlıq hər pikseli qonşuları ilə ortalayır; şəklin xaricində isə şəffaflıq var. Bu, filtrin adi davranışıdır. Təmiz kənar üçün endirdikdən sonra hər tərəfdən bir neçə piksel kəsin və ya bulanıqlıq radiusunu azaldın.',
                ],
            ],
        ],
        'fr' => [
            'intro' => 'Appliquez huit filtres dans un ordre fixe, examinez leur effet combiné et copiez la valeur CSS filter générée. Changer l’ordre des fonctions peut modifier le rendu. La mire par défaut permet de comparer rapidement les réglages.',
            'steps' => [
                0 => 'Déposez une image ou cliquez pour la choisir, ou commencez avec la mire 600×400 chargée par défaut.',
                1 => 'Partez d’un préréglage : Noir, Vintage, Vivid, Faded, Dreamy, Negative ou Neon.',
                2 => 'Réglez les huit curseurs : luminosité, contraste, saturation, niveaux de gris, sépia, rotation de teinte, inversion et flou.',
                3 => 'Cliquez sur « Comparer » pour alterner le résultat filtré et l’original.',
                4 => 'Copiez le filtre dans votre feuille de style ou exportez le canevas en PNG si le navigateur prend en charge les filtres Canvas.',
            ],
            'faq' => [
                0 => [
                    'q' => 'Le gris est-il la simple moyenne des trois canaux ?',
                    'a' => 'Non. grayscale calcule 0.2126 de rouge + 0.7152 de vert + 0.0722 de bleu. Le rouge pur devient rgb(54,54,54) et le vert pur rgb(182,182,182), alors qu’une moyenne simple donnerait 85 dans les deux cas. Réglez le gris à 100 sur la mire d’exemple pour comparer.',
                ],
                1 => [
                    'q' => 'Le CSS reproduit-il exactement l’aperçu ?',
                    'a' => 'Le CSS copié utilise les mêmes fonctions dans le même ordre. La mise à l’échelle et le rendu peuvent modifier le résultat, surtout pour le flou mesuré en pixels CSS. Si les filtres Canvas manquent, l’aperçu se fait en CSS et l’export PNG est désactivé.',
                ],
                2 => [
                    'q' => 'Mon image est-elle envoyée, et existe-t-il une limite de taille ?',
                    'a' => 'L’outil ne téléverse pas l’image. Le côté le plus long du canevas de travail est limité à 2400 pixels ; le PNG reprend ces dimensions.',
                ],
                3 => [
                    'q' => 'Pourquoi les bords deviennent-ils transparents avec le flou ?',
                    'a' => 'Le flou mélange chaque pixel avec ses voisins ; au-delà du bord, ces voisins sont transparents. C’est normal. Pour garder des bords nets, recadrez de quelques pixels après le téléchargement ou réduisez le rayon du flou.',
                ],
            ],
        ],
        'ar' => [
            'intro' => 'طبّق ثمانية مرشّحات بترتيب ثابت، وعاين أثرها المشترك وانسخ قيمة CSS filter الناتجة. وقد يغيّر ترتيب الدوالّ المظهر. يسهّل مخطّط الألوان الافتراضي مقارنة الإعدادات بسرعة.',
            'steps' => [
                0 => 'أسقط صورة أو انقر لاختيارها، أو ابدأ بمخطّط الألوان 600×400 الذي يُحمَّل افتراضيًا.',
                1 => 'ابدأ بإعداد جاهز مثل Noir أو Vintage أو Vivid أو Faded أو Dreamy أو Negative أو Neon.',
                2 => 'اضبط المنازلِق الثمانية: السطوع والتباين والتشبّع وتدرّج الرمادي والسيبيا وتدوير الصبغة والعكس والتمويه.',
                3 => 'اضغط «مقارنة» للتبديل بين النتيجة المرشَّحة والصورة الأصلية.',
                4 => 'انسخ المرشّح إلى ورقة الأنماط، أو صدّر لوحة العمل بصيغة PNG إذا كان متصفّحك يدعم مرشّحات Canvas.',
            ],
            'faq' => [
                0 => [
                    'q' => 'هل تدرّج الرمادي مجرّد متوسط القنوات الثلاث؟',
                    'a' => 'لا. يستخدم grayscale معاملات الإضاءة: 0.2126 من الأحمر + 0.7152 من الأخضر + 0.0722 من الأزرق. يصبح الأحمر الخالص rgb(54,54,54) والأخضر الخالص rgb(182,182,182)، بينما يعطي المتوسط البسيط 85 لكليهما. حمّل المثال وارفع منزلق الرمادي إلى 100 لتلاحظ الفرق.',
                ],
                1 => [
                    'q' => 'هل تعيد شيفرة CSS إنتاج المعاينة تمامًا؟',
                    'a' => 'يستخدم CSS المنسوخ الدوالّ نفسها وبالترتيب نفسه. وقد يؤثّر تغيير المقياس أو اختلاف العرض على النتيجة، خصوصًا عند قياس شعاع التمويه بوحدات بكسل CSS. إذا لم تتوفّر مرشّحات Canvas، تُعرض المعاينة بـCSS ويُعطّل تصدير PNG.',
                ],
                2 => [
                    'q' => 'هل تُرفع صورتي إلى أي جهة، وهل يوجد حدّ للأبعاد؟',
                    'a' => 'لا ترفع الأداة الصورة. يُضبط الضلع الأطول للوحة العمل على 2400 بكسل كحدّ أقصى؛ ويستخدم PNG تلك الأبعاد عند التصدير.',
                ],
                3 => [
                    'q' => 'لماذا تصبح الحواف شفّافة عند إضافة التمويه؟',
                    'a' => 'يمزج التمويه كلّ بكسل بجيرانه، وخارج حافّة الصورة لا يوجد إلّا الشفافية. هذا سلوك طبيعي للمرشّح. لحواف واضحة، اقتطع بضع وحدات بكسل بعد التنزيل أو قلّل شعاع التمويه.',
                ],
            ],
        ],
        'fa' => [
            'intro' => 'هشت فیلتر تصویر را با ترتیب مشخص اعمال کنید، اثر ترکیبی را ببینید و مقدار CSS filter را کپی کنید. تغییر ترتیب تابع‌ها می‌تواند ظاهر را عوض کند. نمودار پیش‌فرض برای مقایسهٔ سریع تنظیم‌هاست.',
            'steps' => [
                'تصویر را روی کادر بالا بکشید یا کلیک کنید تا انتخاب شود؛ اگر عجله دارید همان چارت رنگ ۶۰۰×۴۰۰ که پیش‌فرض بارگذاری شده کافی است.',
                'یکی از پیش‌تنظیم‌ها — نوآر، قدیمی، رنگ زنده، محو، رؤیایی، نگاتیو یا نئون — را بزنید تا نقطه‌ی شروع بگیرید.',
                'هشت اسلایدر روشنایی، کنتراست، اشباع رنگ، سیاه‌وسفید، سپیا، چرخش رنگ، معکوس و تاری را تا رسیدن به نتیجه‌ی دلخواه تنظیم کنید.',
                'دکمه‌ی «مقایسه با اصل» را بزنید تا بوم بین تصویر فیلترشده و تصویر دست‌نخورده جابه‌جا شود.',
                'فیلتر را در شیوه‌نامه کپی کنید یا، اگر مرورگر فیلترهای Canvas را پشتیبانی می‌کند، از بوم فعلی خروجی PNG بگیرید.',
            ],
            'faq' => [
                ['q' => 'سیاه‌وسفید کردن یعنی میانگین گرفتن از سه کانال رنگ؟', 'a' => 'نه، و همین اشتباه رایج است. grayscale از ماتریس روشنایی استفاده می‌کند: 0.2126 قرمز + 0.7152 سبز + 0.0722 آبی. به همین دلیل قرمز خالص به rgb(54,54,54) و سبز خالص به rgb(182,182,182) تبدیل می‌شود، در حالی که میانگین ساده هر دو را ۸۵ می‌کرد. برای دیدنش کافی است چارت رنگ نمونه را بارگذاری کنید و اسلایدر سیاه‌وسفید را روی ۱۰۰ بگذارید.'],
                ['q' => 'رشته‌ی CSS دقیقاً همان چیزی را می‌سازد که در پیش‌نمایش می‌بینم؟', 'a' => 'کد CSS از همان تابع‌ها و ترتیب استفاده می‌کند. تغییر مقیاس نمایش یا تفاوت رندر مرورگر می‌تواند نتیجه را عوض کند، به‌ویژه برای شعاع تاری بر حسب پیکسل CSS. اگر فیلتر Canvas پشتیبانی نشود، پیش‌نمایش با CSS انجام می‌شود و خروجی PNG خاموش است.'],
                ['q' => 'تصویر من جایی آپلود می‌شود؟ محدودیت اندازه چقدر است؟', 'a' => 'ابزار تصویر را آپلود نمی‌کند. بوم کار حداکثر 2400 پیکسل در ضلع بلندتر دارد و PNG با همان ابعاد بوم صادر می‌شود.'],
                ['q' => 'چرا بعد از اعمال تاری، لبه‌های تصویر کم‌رنگ و شفاف می‌شوند؟', 'a' => 'چون blur برای هر پیکسل از پیکسل‌های اطرافش میانگین می‌گیرد و بیرون از مرز بوم چیزی جز شفافیت وجود ندارد. این رفتار استاندارد فیلتر است، نه ایراد ابزار. اگر لبه‌ی تمیز می‌خواهید، بعد از دانلود چند پیکسل از هر طرف را برش بزنید یا مقدار تاری کمتری بگذارید.'],
            ],
        ],
        'en' => [
            'intro' => 'Apply eight image filters in a fixed order, preview their combined effect and copy the generated CSS filter value. Changing the order of functions can change the appearance. The default chart gives you a quick way to compare settings.',
            'steps' => [
                'Drop an image on the box or click to pick one — or just start on the 600×400 colour chart that loads by default.',
                'Hit a preset — Noir, Vintage, Vivid, Faded, Dreamy, Negative or Neon — to get a starting point.',
                'Tune the eight sliders: brightness, contrast, saturation, grayscale, sepia, hue-rotate, invert and blur.',
                'Press Compare to flip the canvas between the filtered result and the untouched original.',
                'Copy the filter into your stylesheet, or export the working canvas as PNG when your browser supports Canvas filters.',
            ],
            'faq' => [
                ['q' => 'Is grayscale just the average of the three channels?', 'a' => 'No, and that is the usual misconception. grayscale uses the luminance matrix 0.2126 red + 0.7152 green + 0.0722 blue, so pure red becomes rgb(54,54,54) and pure green becomes rgb(182,182,182), where a plain average would make both 85. Load the sample colour chart and push the grayscale slider to 100 to see it for yourself.'],
                ['q' => 'Does the CSS string reproduce exactly what the preview shows?', 'a' => 'The copied CSS uses the same filter functions and order. A scaled display or browser rendering differences can affect the result, especially with a blur radius measured in CSS pixels. If Canvas filters are unavailable, the preview uses CSS and PNG export is disabled.'],
                ['q' => 'Is my image uploaded anywhere, and is there a size limit?', 'a' => 'This tool does not upload the image. It scales the working canvas to at most 2400 pixels on the longest side; exported PNG uses those working dimensions.'],
                ['q' => 'Why do the edges go transparent when I add blur?', 'a' => 'Because blur averages each pixel with its neighbours, and beyond the edge of the bitmap there is nothing but transparency. That is standard filter behaviour, not a bug in the tool. If you need clean edges, crop a few pixels off each side after downloading, or use a smaller blur radius.'],
            ],
        ],
        'tr' => [
            'intro' => 'Sekiz görsel filtresini sabit sırayla uygulayın, birleşik etkiyi önizleyin ve üretilen CSS filter değerini kopyalayın. İşlev sırası görünümü değiştirebilir. Varsayılan renk tablosuyla ayarları hızla karşılaştırabilirsiniz.',
            'steps' => [
                'Görseli kutuya sürükleyin veya tıklayıp seçin; acele ediyorsanız varsayılan olarak yüklenen 600×400 renk kartı da yeterlidir.',
                'Noir, Eski, Canlı, Soluk, Rüya, Negatif veya Neon hazır ayarlarından birine basarak bir başlangıç noktası alın.',
                'Sekiz kaydırıcıyı ayarlayın: parlaklık, kontrast, doygunluk, gri ton, sepya, renk döndürme, ters çevirme ve bulanıklık.',
                'Karşılaştır düğmesiyle tuvali filtreli sonuç ile dokunulmamış orijinal arasında değiştirin.',
                'Filtreyi stil dosyanıza kopyalayın veya tarayıcınız Canvas filtrelerini destekliyorsa çalışma tuvalini PNG olarak dışa aktarın.',
            ],
            'faq' => [
                ['q' => 'Gri tonlama üç kanalın ortalaması mıdır?', 'a' => 'Hayır, ve en sık yapılan yanlış budur. grayscale parlaklık matrisini kullanır: 0.2126 kırmızı + 0.7152 yeşil + 0.0722 mavi. Bu yüzden saf kırmızı rgb(54,54,54), saf yeşil ise rgb(182,182,182) olur; basit ortalama ikisini de 85 yapardı. Örnek renk kartını yükleyip gri ton kaydırıcısını 100 yaparak kendiniz görebilirsiniz.'],
                ['q' => 'CSS dizesi önizlemede gördüğüm sonucun aynısını verir mi?', 'a' => 'Kopyalanan CSS aynı filtre işlevlerini aynı sırayla kullanır. Ölçeklenmiş görünüm ve tarayıcı çizim farkları, özellikle CSS pikseliyle ölçülen bulanıklığı etkileyebilir. Canvas filtreleri yoksa önizlemede CSS kullanılır ve PNG dışa aktarma devre dışıdır.'],
                ['q' => 'Görselim bir yere yükleniyor mu, boyut sınırı var mı?', 'a' => 'Araç görseli karşıya yüklemez. Çalışma tuvalini en uzun kenar en çok 2400 piksel olacak şekilde ölçekler; PNG aynı çalışma boyutlarında çıkar.'],
                ['q' => 'Bulanıklık verince kenarlar neden saydamlaşıyor?', 'a' => 'Çünkü blur her pikseli komşularıyla ortalar ve tuvalin kenarının ötesinde saydamlıktan başka bir şey yoktur. Bu, filtrenin standart davranışıdır, aracın hatası değildir. Temiz kenar isterseniz indirdikten sonra her kenardan birkaç piksel kırpın veya daha düşük bir bulanıklık yarıçapı kullanın.'],
            ],
        ],
    ],

    'image-palette' => [
        'ru' => [
            'intro' => 'Общий средний цвет смешивает разные части изображения. Этот инструмент берёт выборку пикселей в браузере и применяет медианное разбиение, чтобы получить до выбранного числа групп, от 6 до 10. Для каждой видны HEX и доля выборки. Исходный файл не отправляется на сервер.',
            'steps' => [
                0 => 'Перетащите изображение в поле или нажмите, чтобы выбрать файл.',
                1 => 'Ползунком выберите число цветов от 6 до 10.',
                2 => 'Нажмите на любой образец, чтобы скопировать HEX.',
                3 => 'Скопируйте блок переменных CSS или общий средний цвет для своего дизайна.',
            ],
            'faq' => [
                0 => [
                    'q' => 'Отправляется ли моё изображение на сервер?',
                    'a' => 'Нет. Инструмент читает файл через FileReader и берёт выборку на холсте браузера. Он не отправляет изображение на сервер.',
                ],
                1 => [
                    'q' => 'Чем доминирующий цвет отличается от среднего?',
                    'a' => 'Доминирующий образец — средний цвет одного крупного кластера. Общий средний смешивает все принятые пиксели выборки и может не напоминать ни одну большую область снимка. Для палитры используйте отдельные образцы групп.',
                ],
                2 => [
                    'q' => 'Почему иногда получается меньше 10 цветов?',
                    'a' => 'Медианное разбиение останавливается, когда нет групп с достаточным разбросом цветов для дальнейшего деления. Ползунок задаёт цель, а не гарантию. Образцы — средние цвета групп, а не обязательно точные цвета исходных пикселей.',
                ],
                3 => [
                    'q' => 'Что означают проценты?',
                    'a' => 'Процент — доля группы среди принятых пикселей выборки. Для отбора большую сторону уменьшают максимум до 160 пикселей. Пиксели с альфа-каналом ниже 125 из 255 не учитываются.',
                ],
            ],
        ],
        'az' => [
            'intro' => 'Orta rəng şəklin fərqli sahələrini qarışdırır. Alət bunun əvəzinə brauzerdə pikselləri nümunələyib median cut ilə seçdiyiniz sayadək, 6 ilə 10 arasında rəng qrupu yaradır. Hər qrup üçün HEX və pay göstərilir. Şəkil serverə yüklənmir.',
            'steps' => [
                0 => 'Şəkli sahəyə sürükləyin və ya fayl seçmək üçün sahəyə klikləyin.',
                1 => 'Çıxarılacaq rəng sayını sürgü ilə 6 və 10 arasında seçin.',
                2 => 'HEX kodunu kopyalamaq üçün rəng nümunəsinə klikləyin.',
                3 => 'Dizaynınız üçün CSS dəyişənləri blokunu və ya orta rəngi kopyalayın.',
            ],
            'faq' => [
                0 => [
                    'q' => 'Şəklim serverə yüklənirmi?',
                    'a' => 'Xeyr. Alət faylı FileReader ilə oxuyur və brauzerinizdəki tuvaldə nümunə götürür; şəkli serverə göndərmir.',
                ],
                1 => [
                    'q' => 'Baskın rənglə orta rəng arasında fərq nədir?',
                    'a' => 'Baskın nümunə böyük bir qrupun orta rəngidir. Ümumi orta bütün qəbul edilmiş nümunə piksellərini birləşdirir və şəkildəki böyük sahələrin heç birinə bənzəməyə bilər. Palet üçün qrup rənglərindən istifadə edin.',
                ],
                2 => [
                    'q' => 'Niyə bəzən 10-dan az rəng alınır?',
                    'a' => 'Bölünə biləcək qədər rəng fərqi olan qrup qalmadıqda median cut dayanır. Sürgü yuxarı hədəfdir, zəmanət deyil. Nümunə rənglər qrupun ortalamasıdır və orijinal pikselə tam uyğun olmaya bilər.',
                ],
                3 => [
                    'q' => 'Faizlər dəqiq nəyi göstərir?',
                    'a' => 'Hər faiz qrupun qəbul edilən nümunə piksellərindəki payıdır. Nümunə üçün ən uzun kənar maksimum 160 pikselə endirilir; alfa dəyəri 255 üzərindən 125-dən aşağı olan piksellər nəzərə alınmır.',
                ],
            ],
        ],
        'fr' => [
            'intro' => 'Une moyenne mélange les couleurs de l’image. L’outil prélève plutôt des pixels dans le navigateur et les sépare par coupure médiane, jusqu’au nombre de groupes choisi, de 6 à 10. Chaque groupe a un code HEX et une part. L’image n’est pas téléversée.',
            'steps' => [
                0 => 'Déposez une image dans la zone ou cliquez pour choisir un fichier.',
                1 => 'Réglez le curseur pour extraire de 6 à 10 couleurs.',
                2 => 'Cliquez sur une nuance pour copier son code HEX.',
                3 => 'Copiez le bloc de variables CSS ou la couleur moyenne pour votre maquette.',
            ],
            'faq' => [
                0 => [
                    'q' => 'Mon image est-elle envoyée à un serveur ?',
                    'a' => 'Non. L’outil lit le fichier avec FileReader et échantillonne l’image dans un canevas de votre navigateur ; il ne l’envoie à aucun serveur.',
                ],
                1 => [
                    'q' => 'Quelle différence entre couleur dominante et couleur moyenne ?',
                    'a' => 'Une nuance dominante est la couleur moyenne d’un grand groupe. La moyenne générale combine tous les pixels retenus et peut ne ressembler à aucune grande zone de l’image. Pour une palette, choisissez les nuances des groupes.',
                ],
                2 => [
                    'q' => 'Pourquoi ai-je parfois moins de 10 couleurs ?',
                    'a' => 'La coupure médiane s’arrête quand aucun groupe n’a assez de diversité pour être encore divisé. Le curseur fixe un maximum visé, pas une garantie. Les nuances sont des moyennes de groupe et pas nécessairement des couleurs exactes du fichier.',
                ],
                3 => [
                    'q' => 'Que représentent les pourcentages ?',
                    'a' => 'Le pourcentage indique la part du groupe parmi les pixels retenus. Pour l’échantillon, le côté le plus long est ramené à 160 pixels au maximum. Les pixels dont l’alpha est inférieur à 125 sur 255 sont exclus.',
                ],
            ],
        ],
        'ar' => [
            'intro' => 'يمزج المتوسط ألوان مناطق الصورة المختلفة. بدلًا من ذلك، تأخذ الأداة عيّنة بكسلات داخل متصفّحك وتستخدم التقسيم الوسيط لبناء ما يصل إلى عدد المجموعات المختار، من 6 إلى 10. ولكل مجموعة رمز HEX ونسبة. لا تُرفع الصورة إلى خادم.',
            'steps' => [
                0 => 'أسقط صورة في المربّع أو انقر عليه لاختيار ملف.',
                1 => 'حدّد بمنزلق التحكّم عدد الألوان المستخرجة، من 6 إلى 10.',
                2 => 'انقر على أي عيّنة لون لنسخ رمز HEX الخاص بها.',
                3 => 'انسخ كتلة متغيّرات CSS أو اللون المتوسط لاستخدامه في تصميمك.',
            ],
            'faq' => [
                0 => [
                    'q' => 'هل تُرفع صورتي إلى خادم؟',
                    'a' => 'لا. تقرأ الأداة الملفّ باستخدام FileReader وتعاين بكسلاته على لوحة داخل متصفّحك؛ ولا ترسل الصورة إلى خادم.',
                ],
                1 => [
                    'q' => 'ما الفرق بين اللون الغالب واللون المتوسط؟',
                    'a' => 'عيّنة اللون الغالب هي متوسط لون مجموعة كبيرة بعينها. أمّا المتوسط العام فيجمع كلّ بكسلات العيّنة المقبولة، وقد لا يشبه أي منطقة كبيرة في الصورة. استخدم ألوان المجموعات عند بناء لوحة ألوان.',
                ],
                2 => [
                    'q' => 'لماذا أحصل أحيانًا على أقلّ من 10 ألوان؟',
                    'a' => 'يتوقّف التقسيم الوسيط إذا لم تبقَ مجموعة ذات تباين لوني يكفي لتقسيمها. لذا يحدد المنزلق حدًّا مستهدفًا لا نتيجة مضمونة. والعيّنات متوسطات للمجموعات، وليست بالضرورة ألوان بكسلات أصلية بعينها.',
                ],
                3 => [
                    'q' => 'ماذا تعني النِّسب المئوية بالضبط؟',
                    'a' => 'تبيّن كلّ نسبة حصّة المجموعة من بكسلات العيّنة المقبولة. يُقلَّص الضلع الأطول إلى 160 بكسل كحدّ أقصى لأخذ العيّنة، وتُستبعد البكسلات التي تقلّ قيمة ألفا فيها عن 125 من 255.',
                ],
            ],
        ],
        'fa' => [
            'intro' => 'میانگین رنگ‌های بخش‌های تصویر را با هم مخلوط می‌کند. ابزار به‌جای آن در مرورگر نمونه‌برداری می‌کند و با median cut تا تعداد انتخابی خوشهٔ رنگ (از 6 تا 10) می‌سازد. هر خوشه کد HEX و سهم دارد. تصویر آپلود نمی‌شود.',
            'steps' => [
                'تصویر را داخل کادر رها کنید یا برای انتخاب فایل روی آن کلیک کنید.',
                'با لغزنده، تعداد رنگ‌های خروجی را بین ۶ تا ۱۰ تنظیم کنید.',
                'روی هر نمونه بزنید تا کد HEX آن کپی شود.',
                'بلوک متغیرهای CSS یا میانگین رنگ را برای استفاده در طرح خود کپی کنید.',
            ],
            'faq' => [
                ['q' => 'آیا تصویر من روی سرور آپلود می‌شود؟', 'a' => 'نه. ابزار فایل را با FileReader می‌خواند و روی بوم مرورگر نمونه‌برداری می‌کند؛ تصویر به سرور فرستاده نمی‌شود.'],
                ['q' => 'تفاوت «رنگ غالب» با «میانگین رنگ» چیست؟', 'a' => 'نمونهٔ غالب میانگین رنگ یک خوشهٔ بزرگ است. میانگین کلی همهٔ پیکسل‌های پذیرفته‌شده را ترکیب می‌کند و ممکن است شبیه هیچ بخش بزرگی از تصویر نباشد. برای پالت از نمونه‌های خوشه استفاده کنید.'],
                ['q' => 'چرا گاهی به‌جای ۱۰ رنگ، تعداد کمتری نمایش داده می‌شود؟', 'a' => 'اگر هیچ گروهی برای تقسیم بیشتر تنوع کافی نداشته باشد، median cut متوقف می‌شود؛ عددِ لغزنده سقف هدف است نه تضمین. نمونه‌رنگ‌ها میانگین گروه‌اند، نه لزوماً رنگ یک پیکسل اصلی.'],
                ['q' => 'درصدها دقیقاً چه چیزی را نشان می‌دهند؟', 'a' => 'هر درصد سهم خوشه از پیکسل‌های پذیرفته‌شدهٔ نمونه است. ضلع بلند برای نمونه‌برداری حداکثر 160 پیکسل می‌شود و پیکسل‌های دارای آلفای کمتر از 125 از 255 حذف می‌شوند.'],
            ],
        ],
        'en' => [
            'intro' => 'An average mixes colours across the image. This tool instead samples pixels in your browser and uses median cut to build up to the selected number of colour clusters, from 6 to 10, with a HEX value and share for each. The selected image is not uploaded.',
            'steps' => [
                'Drop an image into the box, or click it to choose a file.',
                'Use the slider to set how many colors to extract, from 6 to 10.',
                'Click any swatch to copy its HEX code.',
                'Copy the CSS variables block or the average color for your design.',
            ],
            'faq' => [
                ['q' => 'Is my image uploaded to a server?', 'a' => 'No. The tool reads the file with FileReader and samples it on a canvas in your browser; it does not send the image to a server.'],
                ['q' => 'What is the difference between the dominant color and the average color?', 'a' => 'A dominant swatch is the average colour of one large cluster. The overall average combines all accepted sample pixels and may not look like any large area in the image. Choose group swatches when you need a palette.'],
                ['q' => 'Why do I sometimes get fewer than 10 colors?', 'a' => 'Median cut stops when there are no groups with enough colour variation to split further, so the slider sets an upper target rather than a guarantee. Swatches represent group averages, not exact original pixels.'],
                ['q' => 'What exactly do the percentages mean?', 'a' => 'Each percentage represents a cluster’s share of the accepted sample pixels. The longest side is reduced to at most 160 pixels for sampling, and pixels with alpha below 125 out of 255 are excluded.'],
            ],
        ],
        'tr' => [
            'intro' => 'Ortalama, görüntünün farklı alanlarındaki renkleri karıştırır. Araç bunun yerine tarayıcıda piksel örnekler ve median cut ile seçilen sayıya kadar, 6 ile 10 arasında renk kümesi üretir. Her kümenin HEX değeri ve payı gösterilir. Görsel yüklenmez.',
            'steps' => [
                'Bir görseli kutuya bırakın veya dosya seçmek için üzerine tıklayın.',
                'Kaydırıcıyla çıkarılacak renk sayısını 6 ile 10 arasında ayarlayın.',
                'HEX kodunu kopyalamak için herhangi bir örneğe tıklayın.',
                'CSS değişkenleri bloğunu veya ortalama rengi tasarımınız için kopyalayın.',
            ],
            'faq' => [
                ['q' => 'Görselim bir sunucuya yüklenir mi?', 'a' => 'Hayır. Araç dosyayı FileReader ile okur, tarayıcınızdaki tuvalde örnekler ve görseli sunucuya göndermez.'],
                ['q' => 'Baskın renk ile ortalama renk arasındaki fark nedir?', 'a' => 'Baskın örnek, büyük bir kümenin ortalama rengidir. Genel ortalama kabul edilen bütün örnek pikselleri birleştirir ve görüntüdeki büyük bir bölgeye benzemeyebilir. Palet için küme renklerini kullanın.'],
                ['q' => 'Neden bazen 10 yerine daha az renk görüyorum?', 'a' => 'Daha fazla bölünecek renk çeşitliliği olan grup kalmadığında median cut durur. Sürgü bir üst hedef belirler, garanti vermez. Örnekler grup ortalamasıdır; özgün pikseli bire bir temsil etmeleri gerekmez.'],
                ['q' => 'Yüzdeler tam olarak neyi ifade eder?', 'a' => 'Her yüzde, kümenin kabul edilen örnek pikseller içindeki payıdır. Örnekleme için en uzun kenar en çok 160 piksele indirilir; alfa değeri 255 üzerinden 125\'in altındaki pikseller dahil edilmez.'],
            ],
        ],
    ],

    'image-to-base64' => [
        'ru' => [
            'intro' => 'Base64 увеличивает объём данных примерно на 33% ещё до заголовка URL. Встроенное изображение загружается вместе с HTML или CSS, а не отдельным файлом. Инструмент работает в браузере и выдаёт фрагменты для <img>, CSS background-image и Markdown.',
            'steps' => [
                0 => 'Перетащите изображение в поле или нажмите, чтобы выбрать файл.',
                1 => 'Посмотрите исходный размер, длину data URI и процент увеличения.',
                2 => 'Следите за предупреждением: если строка слишком длинная, подключите отдельный файл.',
                3 => 'Скопируйте нужный фрагмент одним нажатием: <img>, background-image или Markdown.',
            ],
            'faq' => [
                0 => [
                    'q' => 'Какой длины может быть data URI?',
                    'a' => 'Лимит зависит от браузера и от места, где используется URL. Инструмент принимает изображения до 15 MiB и предупреждает, если созданный URL превышает 100 KiB. Для больших изображений по возможности используйте отдельный файл.',
                ],
                1 => [
                    'q' => 'Уходит ли моё изображение куда-нибудь?',
                    'a' => 'Преобразование выполняет FileReader в вашем браузере. Инструмент не отправляет выбранный файл.',
                ],
                2 => [
                    'q' => 'Почему data URI больше исходного файла?',
                    'a' => 'Base64 превращает каждые 3 байта в 4 символа, добавляя около 33% объёма. Перед данными также стоит короткий заголовок data:...;base64,.',
                ],
                3 => [
                    'q' => 'Нужно ли кодировать SVG в Base64?',
                    'a' => 'Не всегда. Правильно закодированный для URL SVG может быть короче и легче читаться. Здесь Base64 применяется ко всем поддерживаемым форматам изображений.',
                ],
            ],
        ],
        'az' => [
            'intro' => 'Base64 URL başlığı əlavə edilməzdən əvvəl məlumatın ölçüsünü təxminən 33% artırır. Daxilə yerləşdirilmiş şəkil ayrıca fayl kimi yox, HTML və ya CSS ilə yüklənir. Alət brauzerdə işləyir və <img>, CSS background-image və Markdown üçün nümunələr verir.',
            'steps' => [
                0 => 'Şəkli sahəyə sürükləyin və ya fayl seçmək üçün klikləyin.',
                1 => 'Cədvəldə ilkin ölçünü, data URI uzunluğunu və artım faizini yoxlayın.',
                2 => 'Xəbərdarlığa baxın; sətir çox böyükdürsə, daxilə yerləşdirmək əvəzinə fayla keçid verin.',
                3 => 'Lazım olan fraqmenti bir kliklə kopyalayın: <img>, background-image və ya Markdown.',
            ],
            'faq' => [
                0 => [
                    'q' => 'Data URI nə qədər uzun ola bilər?',
                    'a' => 'Hədd brauzerə və URL-nin istifadə yerinə görə dəyişir. Alət 15 MiB-a qədər şəkil qəbul edir və yaradılan URL 100 KiB-ı keçəndə xəbərdarlıq göstərir. Böyük şəkillər üçün mümkünsə ayrıca fayl işlədin.',
                ],
                1 => [
                    'q' => 'Şəklim hər hansı yerə yüklənirmi?',
                    'a' => 'Çevirmə brauzerinizdə FileReader ilə aparılır. Alət seçilən faylı serverə yükləmir.',
                ],
                2 => [
                    'q' => 'Data URI niyə ilkin fayldan böyükdür?',
                    'a' => 'Base64 hər 3 baytı 4 simvola çevirib həcmi təxminən 33% artırır. Məlumatdan əvvəl qısa data:...;base64, başlığı da əlavə olunur.',
                ],
                3 => [
                    'q' => 'SVG-ni Base64 ilə kodlaşdırmaq lazımdır?',
                    'a' => 'Həmişə yox. URL üçün düzgün kodlanmış SVG daha yığcam və oxunaqlı ola bilər. Bu alət qəbul etdiyi bütün şəkil formatlarında Base64 işlədir.',
                ],
            ],
        ],
        'fr' => [
            'intro' => 'Base64 ajoute environ 33% à la taille des données, avant l’en-tête de l’URL. Une image intégrée se charge avec le HTML ou le CSS plutôt que comme fichier indépendant. Cet outil local fournit des extraits pour <img>, CSS background-image et Markdown.',
            'steps' => [
                0 => 'Déposez une image dans la zone ou cliquez pour choisir un fichier.',
                1 => 'Consultez la taille initiale, la longueur de l’URI de données et le pourcentage d’augmentation.',
                2 => 'Surveillez l’avertissement : si la chaîne est trop longue, liez le fichier au lieu de l’intégrer.',
                3 => 'Copiez en un clic l’extrait voulu : <img>, background-image ou Markdown.',
            ],
            'faq' => [
                0 => [
                    'q' => 'Quelle longueur peut atteindre un URI de données ?',
                    'a' => 'La limite dépend du navigateur et du contexte d’utilisation de l’URL. L’outil accepte des images jusqu’à 15 MiB et avertit si l’URL produite dépasse 100 KiB. Pour les grandes images, préférez un fichier indépendant si possible.',
                ],
                1 => [
                    'q' => 'Mon image est-elle envoyée quelque part ?',
                    'a' => 'La conversion se fait avec FileReader dans votre navigateur. L’outil ne téléverse pas le fichier sélectionné.',
                ],
                2 => [
                    'q' => 'Pourquoi l’URI de données est-il plus volumineux que le fichier ?',
                    'a' => 'Base64 transforme chaque groupe de 3 octets en 4 caractères, soit environ 33% de plus, auxquels s’ajoute le court en-tête data:...;base64, placé avant les données.',
                ],
                3 => [
                    'q' => 'Faut-il encoder les SVG en Base64 ?',
                    'a' => 'Pas toujours. Un SVG correctement encodé pour une URL peut être plus court et plus facile à lire. Ici, Base64 est utilisé pour tous les formats d’image acceptés.',
                ],
            ],
        ],
        'ar' => [
            'intro' => 'يزيد Base64 حجم البيانات بنحو 33% قبل إضافة ترويسة URL. تُحمَّل الصورة المضمَّنة مع HTML أو CSS لا كملفّ مستقلّ. تعطيك هذه الأداة في المتصفّح مقتطفات لـ<img> وCSS background-image وMarkdown.',
            'steps' => [
                0 => 'أسقط صورة في المربّع أو انقر عليه لاختيار ملف.',
                1 => 'راجع الجدول لمعرفة الحجم الأصلي وطول معرّف البيانات ونسبة الزيادة.',
                2 => 'انتبه للتحذير؛ إذا كانت السلسلة كبيرة جدًا، فاربط الملفّ بدل تضمينه.',
                3 => 'انسخ المقتطف المطلوب بنقرة واحدة: <img> أو background-image أو Markdown.',
            ],
            'faq' => [
                0 => [
                    'q' => 'ما الحدّ الأقصى لطول معرّف البيانات؟',
                    'a' => 'يختلف الحدّ بحسب المتصفّح وموضع استخدام URL. تقبل الأداة صورًا حتى 15 MiB وتُظهر تحذيرًا إذا تجاوز URL الناتج 100 KiB. استخدم ملفًّا مستقلًّا للصور الكبيرة متى أمكن.',
                ],
                1 => [
                    'q' => 'هل تُرفع صورتي إلى أي مكان؟',
                    'a' => 'يتمّ التحويل باستخدام FileReader داخل متصفّحك. ولا ترفع الأداة الملفّ المحدَّد.',
                ],
                2 => [
                    'q' => 'لماذا يكون معرّف البيانات أكبر من الملفّ الأصلي؟',
                    'a' => 'يحوّل Base64 كلّ 3 بايتات إلى 4 محارف، أي زيادة بنحو 33%، وتُضاف قبل البيانات الترويسة القصيرة data:...;base64,.',
                ],
                3 => [
                    'q' => 'هل ينبغي ترميز SVG باستخدام Base64؟',
                    'a' => 'ليس دائمًا. قد يكون SVG المرمّز على الوجه الصحيح لـURL أصغر وأسهل في القراءة. تستخدم الأداة Base64 لكلّ صيغ الصور المقبولة.',
                ],
            ],
        ],
        'fa' => [
            'intro' => 'Base64 پیش از سربرگ URL حدود 33% به اندازهٔ دادهٔ کدگذاری‌شده اضافه می‌کند. تصویر درون‌خطی همراه HTML یا CSS می‌آید، نه به‌صورت فایل جدا. این ابزار مرورگری قطعه‌کد <img>، ‏CSS background-image و Markdown را می‌دهد.',
            'steps' => [
                'تصویر را داخل کادر بکشید و رها کنید یا روی آن کلیک کنید تا فایل را انتخاب کنید.',
                'حجم اصلی، طول رشته‌ی data URI و درصد افزایش حجم را در جدول مشخصات ببینید.',
                'به هشدار توجه کنید؛ اگر رشته بیش از حد بزرگ شد، به‌جای درج مستقیم فایل را لینک کنید.',
                'قطعه‌کد موردنظر را — <img>، background-image یا Markdown — با یک کلیک کپی کنید.',
            ],
            'faq' => [
                ['q' => 'data URI تا چه حجمی مناسب است؟', 'a' => 'محدودیت مرورگر و محل استفادهٔ URL یکسان نیست. این ابزار فایل تصویر تا 15 MiB می‌پذیرد و اگر URL حاصل از 100 KiB بیشتر شود هشدار می‌دهد. در صورت امکان برای تصویر بزرگ فایل جدا استفاده کنید.'],
                ['q' => 'آیا تصویر من روی سرور آپلود می‌شود؟', 'a' => 'تبدیل با FileReader در مرورگر انجام می‌شود. ابزار فایل انتخابی را آپلود نمی‌کند.'],
                ['q' => 'چرا حجم data URI از فایل اصلی بیشتر است؟', 'a' => 'Base64 هر ۳ بایت را به ۴ کاراکتر تبدیل می‌کند، یعنی حدود ۳۳٪ سربار، به‌علاوه‌ی چند کاراکتر سرآیند مثل data:image/png;base64,.'],
                ['q' => 'آیا SVG را هم باید Base64 کرد؟', 'a' => 'همیشه نه. SVG که به‌درستی برای URL کدگذاری شده باشد ممکن است کوچک‌تر و خواناتر باشد. این ابزار برای همهٔ قالب‌های تصویر پذیرفته‌شده از Base64 استفاده می‌کند.'],
            ],
        ],
        'en' => [
            'intro' => 'Base64 adds about 33% to the encoded data size before the URL header. An inlined image loads with its HTML or CSS rather than as a separate file. This browser-only tool gives you snippets for <img>, CSS background-image and Markdown.',
            'steps' => [
                'Drop an image into the box, or click it to pick a file.',
                'Check the stats table for the original size, data URI length, and percentage size increase.',
                'Watch the warning — if the string is too large, link the file instead of inlining it.',
                'Copy the snippet you need — <img>, background-image, or Markdown — with one click.',
            ],
            'faq' => [
                ['q' => 'How large can a data URI be?', 'a' => 'Limits vary by browser and by where the URL is used. This tool accepts image files up to 15 MiB and warns when the generated URL exceeds 100 KiB. Use a separate file for large images when possible.'],
                ['q' => 'Is my image uploaded anywhere?', 'a' => 'The conversion uses FileReader in your browser. The tool does not upload the selected file.'],
                ['q' => 'Why is the data URI bigger than the original file?', 'a' => 'Base64 turns every 3 bytes into 4 characters, a ~33% overhead, plus a short data:...;base64, header prepended to the payload.'],
                ['q' => 'Should I base64-encode SVGs?', 'a' => 'Not always. A correctly URL-encoded SVG may be smaller and easier to inspect. This tool uses Base64 for all accepted image formats.'],
            ],
        ],
        'tr' => [
            'intro' => 'Base64, URL başlığı eklenmeden önce kodlanmış veriye yaklaşık 33% boyut ekler. Satır içine alınan görsel ayrı dosya değil, HTML veya CSS ile yüklenir. Tarayıcı aracı <img>, CSS background-image ve Markdown kodlarını verir.',
            'steps' => [
                'Bir gorseli kutunun icine surukleyip birakin veya dosya secmek icin uzerine tiklayin.',
                'Ozgun boyutu, data URI uzunlugunu ve yuzde boyut artisini ozellikler tablosunda gorun.',
                'Uyariya dikkat edin; dizge cok buyukse gomme yerine dosyayi baglanti olarak verin.',
                'Ihtiyaciniz olan kod parcasini — <img>, background-image veya Markdown — tek tiklamayla kopyalayin.',
            ],
            'faq' => [
                ['q' => 'Bir data URI ne kadar buyuk olabilir?', 'a' => 'Sınırlar tarayıcıya ve URL\'nin kullanıldığı yere göre değişir. Araç en çok 15 MiB görsel dosyası kabul eder, üretilen URL 100 KiB\'ı aşınca uyarır. Büyük görüntülerde mümkünse ayrı dosya kullanın.'],
                ['q' => 'Gorselim bir yere yuklenir mi?', 'a' => 'Dönüşüm tarayıcınızda FileReader ile yapılır. Araç seçilen dosyayı karşıya yüklemez.'],
                ['q' => 'data URI neden ozgun dosyadan daha buyuk?', 'a' => 'Base64 her 3 bayti 4 karaktere cevirir, bu da yaklasik yuzde 33 ek yuk demektir; ayrica veriye kisa bir data...;base64 basligi eklenir.'],
                ['q' => 'SVG dosyalarini base64 yapmali miyim?', 'a' => 'Her zaman değil. Doğru URL kodlamalı SVG daha küçük ve okunaklı olabilir. Bu araç kabul ettiği tüm görsel biçimlerinde Base64 kullanır.'],
            ],
        ],
    ],

    'palette-generator' => [
        'ru' => [
            'intro' => 'Создайте палитру, меняя тон на цветовом круге HSL. Дополнительная схема использует сдвиг на 180 градусов, триада — шаг 120, а квадратный вариант тетрады — шаг 90 градусов. Одинаковая светлота HSL воспринимается по-разному, поэтому у каждого образца показан контраст подписи. Вычисления идут в браузере.',
            'steps' => [
                0 => 'Выберите основной цвет или вставьте HEX-код. Ползунки тона, насыщенности и светлоты обновятся сразу.',
                1 => 'Выберите одну из шести схем: дополнительную, аналоговую, триаду, расщеплённую дополнительную, тетраду или монохромную.',
                2 => 'Для аналоговой, расщеплённой дополнительной схемы и тетрады меняйте угловой разброс ползунком.',
                3 => 'Заблокируйте нужные образцы и нажмите случайный выбор: изменятся только незаблокированные цвета.',
                4 => 'Задайте префикс переменных, выберите CSS, SCSS, JSON или простые HEX-коды и скопируйте экспорт.',
            ],
            'faq' => [
                0 => [
                    'q' => 'Всегда ли дополнительный цвет — лучший акцент?',
                    'a' => 'Не всегда. Сильно насыщенные дополнительные цвета с разницей 180 градусов рядом могут казаться резкими. Возьмите расщеплённый дополнительный акцент на 150 или 210 градусах либо снизьте насыщенность и сравните в своей композиции.',
                ],
                1 => [
                    'q' => 'Почему в большинстве схем не меняются насыщенность и светлота?',
                    'a' => 'Большинство схем вращают тон, сохраняя насыщенность и светлоту незаблокированных цветов. Монохромная фиксирует тон и строит пять ступеней светлоты с шагом 15 пунктов. На краях диапазон шириной 60 пунктов сдвигается, чтобы ступени не совпали.',
                ],
                2 => [
                    'q' => 'Гармоничная палитра всегда доступна для чтения?',
                    'a' => 'Нет. Гармония описывает расстояние между тонами и не гарантирует читаемость. Число относится к образцу и автоматически выбранной чёрной или белой подписи на нём, а не к фону сайта. Проверьте контраст текста на реальном фоне отдельно.',
                ],
                3 => [
                    'q' => 'Почему блокировки сбрасываются при смене схемы?',
                    'a' => 'В схемах разное число позиций: две у дополнительной, три у аналоговой и триады, четыре у тетрады, пять у монохромной. При смене схемы блокировки сбрасываются, а основной цвет остаётся прежним.',
                ],
            ],
        ],
        'az' => [
            'intro' => 'HSL rəng dairəsində tonu dəyişərək palet hazırlayın. Tamamlayıcı sxemdə fərq 180 dərəcə, üçlü sxemdə addım 120, dördlü sxemin kvadrat variantında isə 90 dərəcədir. HSL-də eyni açıqlıq gözə eyni görünmür; alət hər nümunənin yazı kontrastını göstərir. Hesablamalar brauzerdə aparılır.',
            'steps' => [
                0 => 'Rəng seçicisindən əsas rəngi seçin və ya HEX kodunu yapışdırın. Ton, doyma və açıqlıq sürgüləri dərhal uyğunlaşır.',
                1 => 'Altı sxemdən birini seçin: tamamlayıcı, qonşu, üçlü, bölünmüş tamamlayıcı, dördlü və ya təkrəngli.',
                2 => 'Qonşu, bölünmüş tamamlayıcı və dördlü sxemlərdə tonları yaxınlaşdırıb uzaqlaşdırmaq üçün bucaq sürgüsünü çəkin.',
                3 => 'Saxlamaq istədiyiniz nümunələri kilidləyin və təsadüfi seçimə basın; yalnız kilidsiz yerlər yenilənəcək.',
                4 => 'Dəyişən prefiksini yazın, CSS, SCSS, JSON və ya sadə HEX seçin və çıxış blokunu kopyalayın.',
            ],
            'faq' => [
                0 => [
                    'q' => 'Tamamlayıcı rəng həmişə ən yaxşı vurğudurmu?',
                    'a' => 'Həmişə yox. Bir-birindən 180 dərəcə uzaqda olan çox doymuş tamamlayıcı rənglər yanaşı sərt görünə bilər. 150 və ya 210 dərəcədə bölünmüş tamamlayıcı vurğu sınayın, yaxud doymanı azaldıb öz dizaynınızda müqayisə edin.',
                ],
                1 => [
                    'q' => 'Niyə əksər sxemlərdə doyma və açıqlıq sabit qalır?',
                    'a' => 'Əksər sxemlər kilidsiz rənglərin doymasını və açıqlığını dəyişmədən tonu döndərir. Təkrəngli sxemdə ton sabit qalır və 15 vahid aralı beş açıqlıq pilləsi yaranır. Sərhədlərə yaxın 60 vahidlik aralıq yerini dəyişir ki, pillələr seçilsin.',
                ],
                2 => [
                    'q' => 'Ahəngli palet əlçatan palet deməkdirmi?',
                    'a' => 'Xeyr. Ahəng tonların aralığına aiddir və oxunaqlığa zəmanət vermir. Rəqəm sayt fonu üçün deyil, nümunə ilə onun avtomatik seçilmiş ağ və ya qara yazısı üçündür. Həqiqi fonunuzdakı mətn kontrastını ayrıca ölçün.',
                ],
                3 => [
                    'q' => 'Sxem dəyişəndə kilidlər niyə itir?',
                    'a' => 'Xanaların sayı fərqlidir: tamamlayıcıda iki, qonşu və üçlüdə üç, dördlüdə dörd, təkrənglidə beş. Sxem dəyişəndə kilidlər sıfırlanır, əsas rəng isə qalır.',
                ],
            ],
        ],
        'fr' => [
            'intro' => 'Créez une palette en déplaçant la teinte sur le cercle HSL. La complémentaire décale de 180 degrés, la triade avance par pas de 120 degrés et la tétrade carrée par pas de 90 degrés. À luminosité HSL égale, la clarté perçue varie ; le contraste du libellé est donc indiqué pour chaque nuance. Les calculs restent dans le navigateur.',
            'steps' => [
                0 => 'Choisissez une couleur de base ou collez un code HEX : les curseurs de teinte, de saturation et de luminosité se synchronisent aussitôt.',
                1 => 'Choisissez l’un des six accords : complémentaire, analogue, triadique, complémentaire divisé, tétradique ou monochromatique.',
                2 => 'Pour les accords analogue, complémentaire divisé et tétradique, ajustez l’écart des teintes avec le curseur d’angle.',
                3 => 'Verrouillez les nuances à garder, puis utilisez le bouton aléatoire : seules les positions déverrouillées changent.',
                4 => 'Fixez un préfixe de variables, choisissez CSS, SCSS, JSON ou HEX brut, puis copiez le bloc d’export.',
            ],
            'faq' => [
                0 => [
                    'q' => 'La couleur complémentaire est-elle toujours le meilleur accent ?',
                    'a' => 'Pas toujours. Des complémentaires très saturées séparées de 180 degrés peuvent sembler agressives côte à côte. Essayez un accent complémentaire divisé à 150 ou 210 degrés, ou baissez la saturation puis comparez dans la vraie composition.',
                ],
                1 => [
                    'q' => 'Pourquoi saturation et luminosité restent-elles fixes dans la plupart des accords ?',
                    'a' => 'La plupart des accords déplacent la teinte tout en conservant saturation et luminosité des couleurs déverrouillées. Le monochromatique fixe la teinte et crée cinq niveaux de luminosité espacés de 15 points. Près des extrêmes, sa plage de 60 points se décale pour garder des niveaux distincts.',
                ],
                2 => [
                    'q' => 'Une palette harmonieuse est-elle forcément accessible ?',
                    'a' => 'Non. L’harmonie concerne l’écart des teintes, pas la lisibilité. Le rapport affiché compare la nuance au libellé noir ou blanc choisi pour elle, pas au fond de votre site. Mesurez le contraste de votre texte sur son fond réel.',
                ],
                3 => [
                    'q' => 'Pourquoi mes verrous disparaissent-ils quand je change d’accord ?',
                    'a' => 'Le nombre de positions varie : deux en complémentaire, trois en analogue et triadique, quatre en tétradique et cinq en monochromatique. Le changement d’accord réinitialise les verrous, pas la couleur de base.',
                ],
            ],
        ],
        'ar' => [
            'intro' => 'أنشئ لوحة ألوان بتغيير درجة اللون على عجلة HSL. يستخدم التناغم التكميلي إزاحة 180 درجة، والثلاثي خطوات من 120 درجة، والرباعي المربّع خطوات من 90 درجة. لا تعني قيمة الإضاءة نفسها في HSL سطوعًا مُدرَكًا متساويًا، لذا تعرض الأداة تباين تسمية كلّ عيّنة. وتجري الحسابات داخل متصفّحك.',
            'steps' => [
                0 => 'اختر لونًا أساسيًا أو الصق رمز HEX؛ تتزامن منزلقات درجة اللون والتشبّع والإضاءة فورًا.',
                1 => 'اختر واحدًا من ستة تناغمات: التكميلي أو المتجاور أو الثلاثي أو التكميلي المنقسم أو الرباعي أو الأحادي اللون.',
                2 => 'في التناغم المتجاور والتكميلي المنقسم والرباعي، حرّك منزلق الزاوية لتوسيع المسافة بين الدرجات أو تقليلها.',
                3 => 'اقفل العيّنات التي تريد الاحتفاظ بها ثم اضغط الاختيار العشوائي؛ لن تُنشأ من جديد إلّا الخانات غير المقفلة.',
                4 => 'حدّد بادئة المتغيّرات، واختر CSS أو SCSS أو JSON أو HEX مجرّدًا، ثمّ انسخ الكتلة المصدَّرة.',
            ],
            'faq' => [
                0 => [
                    'q' => 'هل اللون التكميلي دائمًا أفضل لون للتأكيد؟',
                    'a' => 'ليس دائمًا. قد يبدو لونان تكميليان شديدا التشبّع متباعدان بـ180 درجة حادّين عند تجاورِهما. جرّب لون تأكيد من التكميلي المنقسم عند 150 أو 210 درجات، أو خفّض التشبّع وقارن في تصميمك الفعلي.',
                ],
                1 => [
                    'q' => 'لماذا يبقى التشبّع والإضاءة ثابتين في معظم التناغمات؟',
                    'a' => 'تغيّر معظم التناغمات درجة اللون مع الحفاظ على تشبّع الألوان غير المقفلة وإضاءتها. أمّا الأحادي فيثبّت الدرجة وينشئ خمس درجات إضاءة بفاصل 15 نقطة. قرب الطرفين، يتحرّك نطاق الـ60 نقطة لتبقى الدرجات متمايزة.',
                ],
                2 => [
                    'q' => 'هل تعني لوحة متناغمة أنها ميسّرة للقراءة؟',
                    'a' => 'لا. يصف التناغم تباعد الدرجات ولا يضمن سهولة القراءة. تقارن النسبة المعروضة لون العيّنة بتسميتها السوداء أو البيضاء المختارة تلقائيًا، لا بخلفية موقعك. قِس تباين النصّ على خلفيّته الفعلية على حدة.',
                ],
                3 => [
                    'q' => 'لماذا تزول الأقفال عند تبديل التناغم؟',
                    'a' => 'يختلف عدد الخانات: اثنتان للتكميلي وثلاث للمتجاور والثلاثي وأربع للرباعي وخمس للأحادي. يعيد تبديل التناغم ضبط الأقفال دون تغيير اللون الأساسي.',
                ],
            ],
        ],
        'fa' => [
            'intro' => 'پالت را با تغییر فام روی چرخهٔ HSL بسازید. مکمل از زاویهٔ 180 درجه، سه‌تایی از گام 120 درجه و شکل مربعِ چهارتایی از گام 90 درجه استفاده می‌کند. روشنایی برابر HSL لزوماً یکسان دیده نمی‌شود، پس ابزار کنتراست برچسب هر نمونه را هم نشان می‌دهد. محاسبه در مرورگر می‌ماند.',
            'steps' => [
                'رنگ پایه را با انتخابگر رنگ بردارید یا کد هگز آن را در کادر بچسبانید؛ لغزنده‌های فام، اشباع و روشنایی همان لحظه هماهنگ می‌شوند.',
                'یکی از شش الگو را انتخاب کنید: مکمل، مشابه، سه‌گانه، مکمل شکسته، چهارگانه یا تک‌فام.',
                'برای الگوهای مشابه، مکمل شکسته و چهارگانه، لغزنده‌ی زاویه را جابه‌جا کنید تا بازشدگی فام‌ها کم یا زیاد شود.',
                'قفل هر سواچی را که پسندیده‌اید ببندید و دکمه‌ی رنگ تصادفی را بزنید تا فقط بقیه دوباره ساخته شوند.',
                'پیشوند متغیر را بنویسید، قالب CSS، SCSS، JSON یا HEX را انتخاب کنید و بلوک خروجی را کپی کنید.',
            ],
            'faq' => [
                ['q' => 'آیا رنگ مکمل همیشه بهترین گزینه برای رنگ تأکیدی است؟', 'a' => 'نه همیشه. رنگ‌های مکملِ پرتَشبّع با فاصلهٔ 180 درجه ممکن است در کنار هم تند به نظر برسند. مکمل شکافته در 150 یا 210 درجه را امتحان کنید یا اشباع را کم کنید و در طرح واقعی مقایسه کنید.'],
                ['q' => 'چرا در بیشتر الگوها اشباع و روشنایی ثابت می‌ماند؟', 'a' => 'بیشتر طرح‌ها فام را می‌چرخانند و اشباع و روشنایی رنگ‌های قفل‌نشده را ثابت می‌گذارند. تک‌رنگ فام را ثابت نگه می‌دارد و پنج پلهٔ روشنایی با فاصلهٔ 15 واحد می‌سازد. نزدیک دو انتها، بازهٔ 60 واحدی جابه‌جا می‌شود تا پله‌ها متمایز بمانند.'],
                ['q' => 'پالت هارمونیک یعنی پالت دسترس‌پذیر؟', 'a' => 'خیر، و این رایج‌ترین سوءبرداشت است. هارمونی فقط درباره‌ی فاصله‌ی فام‌هاست و هیچ تضمینی برای خوانایی نمی‌دهد. عددی که کنار هر سواچ می‌بینید نسبت کنتراست همان رنگ با مشکی یا سفیدِ انتخاب‌شده روی خودش است، نه با پس‌زمینه‌ی سایت شما؛ برای متن روی پس‌زمینه‌ی واقعی باید جداگانه اندازه بگیرید.'],
                ['q' => 'چرا با عوض کردن الگو، قفل‌ها پاک می‌شوند؟', 'a' => 'چون تعداد خانه‌های هر الگو فرق دارد: مکمل دو، مشابه و سه‌گانه سه، چهارگانه چهار و تک‌فام پنج خانه. نگه‌داشتن قفل خانه‌ی چهارم در الگویی که فقط دو خانه دارد بی‌معنی است، پس با هر تغییر الگو قفل‌ها صفر می‌شوند. رنگ پایه اما دست‌نخورده باقی می‌ماند.'],
            ],
        ],
        'en' => [
            'intro' => 'Build a palette by changing hue on the HSL colour wheel. Complementary uses a 180-degree offset, triadic uses 120-degree steps, and the square version of tetradic uses 90-degree steps. Equal HSL lightness is not equal perceived brightness, so the tool also shows label contrast for each swatch. The calculations stay in your browser.',
            'steps' => [
                'Pick a base colour with the colour input, or paste a HEX code — the hue, saturation and lightness sliders sync instantly.',
                'Choose one of six schemes: complementary, analogous, triadic, split-complementary, tetradic or monochromatic.',
                'For analogous, split-complementary and tetradic, drag the angle slider to widen or tighten the hue spread.',
                'Lock any swatch you want to keep, then hit Randomise so only the unlocked slots are rebuilt.',
                'Set a variable prefix, choose CSS, SCSS, JSON or plain HEX, and copy the exported block.',
            ],
            'faq' => [
                ['q' => 'Is the complementary colour always the best accent?', 'a' => 'Not always. Highly saturated complementary colours 180 degrees apart can feel harsh when placed next to each other. Try a split-complementary accent at 150 or 210 degrees, or lower the saturation and compare in your actual design.'],
                ['q' => 'Why do saturation and lightness stay fixed across most schemes?', 'a' => 'Most schemes rotate hue and keep saturation and lightness fixed for unlocked colours. Monochromatic instead keeps the hue fixed and makes five lightness stops 15 points apart. Near the extremes, its 60-point range shifts to keep the stops distinct.'],
                ['q' => 'Does a harmonious palette mean an accessible palette?', 'a' => 'No, and this is the most common misconception. Harmony is only about hue spacing and guarantees nothing about legibility. The number beside each swatch is that colour against the black or white label auto-picked for the chip itself, not against your site background — measure text on your real background separately.'],
                ['q' => 'Why do my locks disappear when I switch scheme?', 'a' => 'Because the slot count differs per scheme: complementary has two, analogous and triadic three, tetradic four, monochromatic five. Keeping a lock on slot four inside a two-slot scheme is meaningless, so locks reset on every scheme change. The base colour itself is untouched.'],
            ],
        ],
        'tr' => [
            'intro' => 'HSL renk çarkında tonu değiştirerek bir palet oluşturun. Tamamlayıcı düzen 180 derece, üçlü düzen 120 derece adımlar kullanır; dörtlü düzenin kare biçiminde adım 90 derecedir. Eşit HSL açıklığı eşit algılanan parlaklık demek değildir; araç her örneğin etiket kontrastını da gösterir. Hesaplamalar tarayıcınızda yapılır.',
            'steps' => [
                'Renk seçiciyle ana rengi belirleyin veya HEX kodunu kutuya yapıştırın; ton, doygunluk ve açıklık kaydırıcıları anında eşitlenir.',
                'Altı şemadan birini seçin: tamamlayıcı, benzer, üçlü, bölünmüş tamamlayıcı, dörtlü veya tek renkli.',
                'Benzer, bölünmüş tamamlayıcı ve dörtlü şemalarda açı kaydırıcısını sürükleyerek ton aralığını genişletin veya daraltın.',
                'Beğendiğiniz örneği kilitleyin, ardından Rastgele düğmesine basın; yalnızca kilitsiz kutular yeniden üretilir.',
                'Değişken önekini yazın, CSS, SCSS, JSON veya düz HEX biçimini seçin ve çıktı bloğunu kopyalayın.',
            ],
            'faq' => [
                ['q' => 'Vurgu rengi için her zaman tamamlayıcı renk mi seçilmeli?', 'a' => 'Her zaman değil. Aralarında 180 derece olan çok doygun tamamlayıcı renkler yan yana sert görünebilir. 150 veya 210 derecede ayrık tamamlayıcı vurgu deneyin ya da doygunluğu azaltıp kendi tasarımınızda karşılaştırın.'],
                ['q' => 'Şemaların çoğunda doygunluk ve açıklık neden sabit kalıyor?', 'a' => 'Çoğu düzen tonu döndürür, kilitsiz renklerin doygunluk ve açıklığını sabit tutar. Tek renkli düzen bunun yerine tonu sabit bırakır ve 15 puan arayla beş açıklık durağı oluşturur. Uçlara yakınken 60 puanlık aralık kaydırılır, böylece duraklar ayrı kalır.'],
                ['q' => 'Uyumlu palet erişilebilir palet demek midir?', 'a' => 'Hayır, en yaygın yanlış anlama budur. Uyum sadece tonlar arasındaki açıyla ilgilidir ve okunabilirlik konusunda hiçbir güvence vermez. Her örneğin yanındaki sayı, o rengin kendi üzerine otomatik seçilen siyah veya beyaz etikete göre kontrastıdır; sitenizin arka planına göre değil. Gerçek arka plan üzerindeki metni ayrıca ölçmelisiniz.'],
                ['q' => 'Şemayı değiştirince kilitlerim neden siliniyor?', 'a' => 'Çünkü her şemanın kutu sayısı farklıdır: tamamlayıcı iki, benzer ve üçlü üç, dörtlü dört, tek renkli beş kutu içerir. İki kutulu bir şemada dördüncü kutunun kilidini korumak anlamsız olacağından her şema değişiminde kilitler sıfırlanır. Ana renk ise olduğu gibi kalır.'],
            ],
        ],
    ],

    'qr-generator' => [
        'ru' => [
            'intro' => 'Коррекция ошибок QR добавляет избыточность: совместимые сканеры могут прочитать часть повреждённых кодов. В экспортируемом PNG есть чистое поле шириной четыре модуля с каждой стороны. Сохраните отступ и проверьте код в размере будущего экрана или отпечатка. Кодирование выполняется в браузере.',
            'steps' => [
                0 => 'Введите текст или URL. Код обновляется при каждом изменении.',
                1 => 'Выберите уровень коррекции. Более высокий восстанавливает больше, но для тех же данных может потребоваться более крупный символ.',
                2 => 'Настройте размер модуля под нужные габариты для печати или сайта.',
                3 => 'Оставьте маску в режиме «Авто»: инструмент выберет вариант с наименьшим штрафом из восьми. Фиксируйте маску от 0 до 7 только для проверки или сравнения.',
                4 => 'Нажмите «Скачать PNG». Отступ шириной 4 модуля уже включён.',
            ],
            'faq' => [
                0 => [
                    'q' => 'Всегда ли более высокая коррекция делает QR-код надёжнее?',
                    'a' => 'Нет. Дополнительная коррекция уменьшает ёмкость. При фиксированном размере печати более крупная версия может уменьшить отдельные модули. Подберите уровень под место и содержимое, затем проверьте на ожидаемых сканерах.',
                ],
                1 => [
                    'q' => 'Сколько данных можно закодировать?',
                    'a' => 'Поддерживаются версии с 1 по 10. Максимум — 271 байт для L, 213 для M, 151 для Q и 119 для H. Этого хватает на URL и короткий текст, но длинная vCard может не поместиться. Реализован только байтовый режим, без более компактных числового и буквенно-цифрового режимов.',
                ],
                2 => [
                    'q' => 'Как обрабатывается нелатинский текст?',
                    'a' => 'Инструмент кодирует текст байтами UTF-8 без метки ECI. Некоторые сканеры могут неверно показать нелатинский текст — проверьте на том считывателе, который будет использоваться. Лимит измеряется в байтах, а символ Unicode может занять больше одного.',
                ],
                3 => [
                    'q' => 'Загружается ли содержимое куда-нибудь?',
                    'a' => 'Текст кодируется и QR-изображение рисуется в вашем браузере. Инструмент не отправляет введённое содержимое на сервер.',
                ],
            ],
        ],
        'az' => [
            'intro' => 'QR-də xəta düzəlişi əlavə məlumat qatır ki, uyğun oxuyucular bəzi zədələnmiş kodları oxuya bilsin. PNG ixracı hər tərəfdə dörd modullu boş haşiyə saxlayır. Haşiyəni kəsməyin və kodu hədəf ekran və ya çap ölçüsündə yoxlayın. Kodlama brauzerdə aparılır.',
            'steps' => [
                0 => 'Mətni və ya URL-ni giriş sahəsinə yazın və yaxud yapışdırın. Kod yazdıqca yenilənir.',
                1 => 'Xəta düzəlişi səviyyəsini seçin. Yüksək səviyyə daha çox bərpa imkanı verir, amma eyni məzmun üçün daha böyük simvol lazım ola bilər.',
                2 => 'Modul ölçüsünü çap və ya veb üçün lazım olan çıxış ölçüsünə uyğunlaşdırın.',
                3 => 'Maskanı «Avtomatik» saxlayın ki, səkkiz variantdan cərimə xalı ən az olan seçilsin. 0-7 arasında sabit maskanı yalnız yoxlama və ya müqayisə üçün seçin.',
                4 => '«PNG endir» düyməsini basın; 4 modullu boş haşiyə şəkilə daxildir.',
            ],
            'faq' => [
                0 => [
                    'q' => 'Yüksək xəta düzəlişi səviyyəsi kodu həmişə daha etibarlı edirmi?',
                    'a' => 'Xeyr. Əlavə xəta düzəlişi tutumu azaldır. Sabit çap ölçüsündə daha böyük versiya hər modulu kiçildə bilər. Sahəyə və məzmuna uyğun səviyyə seçib istifadə olunacaq oxuyucularla yoxlayın.',
                ],
                1 => [
                    'q' => 'Bu alət nə qədər məlumat kodlaya bilir?',
                    'a' => '1 ilə 10 arasındakı versiyalar işləyir: L səviyyəsində ən çox 271, M-də 213, Q-da 151, H-də 119 bayt. URL və qısa mətn sığır, uzun vCard isə həddi aşa bilər. Yalnız bayt rejimi var; daha sıx rəqəm və hərf-rəqəm rejimləri yoxdur.',
                ],
                2 => [
                    'q' => 'Latın əlifbasından kənar yazı necə emal olunur?',
                    'a' => 'Alət mətni ECI nişanı olmadan UTF-8 baytlarına kodlayır. Bəzi oxuyucular Latın xaricindəki yazını yanlış göstərə bilər; nəzərdə tutulan cihazda yoxlayın. Limit baytla ölçülür və bir Unicode simvolu bir neçə bayt tuta bilər.',
                ],
                3 => [
                    'q' => 'Məzmun başqa yerə göndərilirmi?',
                    'a' => 'Alət daxil edilən mətni və QR şəklini brauzerinizdə emal edir. Girdiyiniz məzmunu serverə yükləmir.',
                ],
            ],
        ],
        'fr' => [
            'intro' => 'La correction d’erreurs QR ajoute de la redondance : des lecteurs compatibles peuvent ainsi lire certains codes abîmés. Le PNG comporte une marge blanche de quatre modules sur chaque côté. Gardez cette marge et testez à la taille prévue d’affichage ou d’impression. L’encodage se fait dans votre navigateur.',
            'steps' => [
                0 => 'Saisissez ou collez votre texte ou URL. Le code se met à jour au fil de la saisie.',
                1 => 'Choisissez un niveau de correction. Un niveau supérieur récupère davantage, mais peut exiger un symbole plus grand pour le même contenu.',
                2 => 'Réglez la taille d’un module selon les dimensions souhaitées pour le Web ou l’impression.',
                3 => 'Laissez le masque sur Auto pour retenir le moins pénalisé des huit. Ne fixez une valeur de 0 à 7 que pour le débogage ou la comparaison.',
                4 => 'Cliquez sur « Télécharger le PNG » : la marge de 4 modules est déjà intégrée.',
            ],
            'faq' => [
                0 => [
                    'q' => 'Un niveau supérieur rend-il toujours le code plus fiable ?',
                    'a' => 'Non. Plus de correction réduit la capacité. À taille d’impression fixe, une version plus grande peut rendre les modules plus petits. Choisissez selon la place et le contenu, puis testez avec les lecteurs prévus.',
                ],
                1 => [
                    'q' => 'Quelle quantité de données peut-on encoder ?',
                    'a' => 'L’outil couvre les versions 1 à 10 : au plus 271 octets en L, 213 en M, 151 en Q et 119 en H. Cela convient à une URL ou un texte court, mais un long vCard peut dépasser le plafond. Seul le mode octet est disponible, pas les modes numérique et alphanumérique plus compacts.',
                ],
                2 => [
                    'q' => 'Comment les caractères non latins sont-ils traités ?',
                    'a' => 'Le texte est encodé en octets UTF-8 sans marqueur ECI. Certains lecteurs peuvent afficher incorrectement les écritures non latines : testez sur le lecteur prévu. Les limites sont en octets et un caractère Unicode peut en prendre plusieurs.',
                ],
                3 => [
                    'q' => 'Le contenu est-il envoyé quelque part ?',
                    'a' => 'L’outil encode le texte et dessine l’image QR dans votre navigateur. Il ne téléverse pas le contenu saisi.',
                ],
            ],
        ],
        'ar' => [
            'intro' => 'يضيف تصحيح أخطاء QR بيانات زائدة ليتمكّن الماسح المتوافق من قراءة بعض الرموز التالفة. يتضمّن PNG الناتج هامشًا فارغًا بعرض أربع وحدات من كلّ جانب. حافظ على الهامش واختبر الرمز بمقاس العرض أو الطباعة المقصود. يجري الترميز داخل متصفّحك.',
            'steps' => [
                0 => 'اكتب النصّ أو URL أو الصقه في الحقل؛ يُعاد رسم الرمز مع كلّ تغيير.',
                1 => 'اختر مستوى تصحيح الأخطاء. يتيح المستوى الأعلى استعادة أكثر، لكنّه قد يتطلّب رمزًا أكبر للمحتوى نفسه.',
                2 => 'اضبط منزلق حجم الوحدة بما يناسب أبعاد الإخراج للطباعة أو الويب.',
                3 => 'اترك القناع على «تلقائي» لاختيار الأقلّ عقوبة من بين الأنماط الثمانية. ثبّت قيمة من 0 إلى 7 فقط للتصحيح أو المقارنة.',
                4 => 'اضغط «تنزيل PNG»؛ هامش الوحدات الـ4 مُدمج في الصورة.',
            ],
            'faq' => [
                0 => [
                    'q' => 'هل يجعل تصحيح الأخطاء الأعلى الرمز أكثر موثوقية دائمًا؟',
                    'a' => 'لا. يقلّل التصحيح الإضافي سعة البيانات. عند ثبات مقاس الطباعة قد يجعل إصدار أكبر حجم كلّ وحدة أصغر. اختر المستوى وفق المساحة والمحتوى، ثمّ اختبر بالماسحات المتوقَّع استخدامها.',
                ],
                1 => [
                    'q' => 'كم بيانات يمكن لهذه الأداة ترميزها؟',
                    'a' => 'تدعم الأداة الإصدارات 1 إلى 10: الحدّ الأقصى 271 بايتًا في L و213 في M و151 في Q و119 في H. يناسب ذلك URL أو نصًا قصيرًا، وقد تتجاوز بطاقة vCard طويلة السعة. تعمل الأداة بوضع البايت فقط، لا بالوضع الرقمي أو الأبجدي الرقمي الأكثر اختصارًا.',
                ],
                2 => [
                    'q' => 'كيف تُعالَج الكتابات غير اللاتينية؟',
                    'a' => 'ترمّز الأداة النصّ إلى بايتات UTF-8 دون علامة ECI. قد يعرض بعض الماسحات الكتابات غير اللاتينية على نحو غير صحيح؛ اختبر على القارئ المقصود. يُقاس الحدّ بالبايت وقد يستغرق محرف Unicode أكثر من بايت واحد.',
                ],
                3 => [
                    'q' => 'هل يُرفع المحتوى إلى أي جهة؟',
                    'a' => 'تُرمّز الأداة النصّ وترسم صورة QR داخل متصفّحك، ولا ترفع المحتوى المدخل.',
                ],
            ],
        ],
        'fa' => [
            'intro' => 'تصحیح خطای QR دادهٔ افزونه می‌افزاید تا اسکنر سازگار بعضی کدهای آسیب‌دیده را بخواند. PNG خروجی در هر طرف حاشیهٔ خالی چهارماژولی دارد. حاشیه را دست‌نخورده نگه دارید و کد را در اندازهٔ نمایش یا چاپ نهایی امتحان کنید. کدگذاری در مرورگر انجام می‌شود.',
            'steps' => [
                'متن یا نشانی موردنظر را در کادر محتوا بنویسید؛ کد با هر بار تایپ بی‌درنگ بازسازی می‌شود.',
                'سطح تصحیح خطا را انتخاب کنید. سطح بالاتر امکان بازیابی بیشتری دارد، ولی ممکن است برای همان محتوا به نماد بزرگ‌تر نیاز داشته باشد.',
                'اندازه‌ی هر ماژول را با لغزنده تنظیم کنید تا ابعاد نهایی تصویر به کار چاپ یا وب بخورد.',
                'ماسک را روی «خودکار» بگذارید تا کم‌جریمه‌ترین الگو از میان هشت الگو انتخاب شود؛ عدد ثابت فقط برای بررسی و اشکال‌زدایی است.',
                'دکمه‌ی دانلود PNG را بزنید؛ حاشیه‌ی چهار ماژولی داخل خود تصویر قرار دارد.',
            ],
            'faq' => [
                ['q' => 'آیا سطح تصحیح خطای بالاتر همیشه کد را مطمئن‌تر می‌کند؟', 'a' => 'نه. تصحیح خطای بیشتر ظرفیت محتوا را کم می‌کند. در اندازهٔ چاپ ثابت، نسخهٔ بزرگ‌تر می‌تواند هر ماژول را ریزتر کند. سطح را با توجه به فضا و محتوا انتخاب کنید و با اسکنرهای مورد انتظار آزمایش کنید.'],
                ['q' => 'این ابزار تا چه اندازه داده را پشتیبانی می‌کند؟', 'a' => 'نسخه‌های ۱ تا ۱۰ پیاده‌سازی شده‌اند، یعنی حداکثر ۲۷۱ بایت در سطح L، ۲۱۳ بایت در M، ۱۵۱ بایت در Q و ۱۱۹ بایت در H. این برای نشانی اینترنتی، اطلاعات وای‌فای و متن کوتاه کافی است، اما یک vCard طولانی پیام خطای ظرفیت می‌گیرد. حالت کدگذاری هم فقط Byte است؛ حالت‌های عددی و الفبایی-عددی که رقم‌های خالص را فشرده‌تر ذخیره می‌کنند پیاده نشده‌اند.'],
                ['q' => 'متن فارسی چطور کدگذاری می‌شود؟', 'a' => 'ابزار متن را به بایت‌های UTF-8 بدون نشانگر ECI تبدیل می‌کند. بعضی اسکنرها ممکن است متن غیرلاتین را درست نشان ندهند؛ با خوانشگر مقصد امتحان کنید. سقف برحسب بایت است و نویسهٔ یونیکد می‌تواند بیش از یک بایت بگیرد.'],
                ['q' => 'آیا محتوای کد به جایی ارسال می‌شود؟', 'a' => 'ابزار متن ورودی را کدگذاری و تصویر QR را در مرورگر شما رندر می‌کند. محتوای واردشده را آپلود نمی‌کند.'],
            ],
        ],
        'en' => [
            'intro' => 'QR error correction adds redundancy so compatible scanners can read some damaged codes. The exported PNG includes a four-module quiet zone on each side. Keep this margin intact and test the code at the intended display or print size. Encoding happens in your browser.',
            'steps' => [
                'Type or paste your text or URL into the content box; the code redraws on every keystroke.',
                'Pick an error correction level. Higher levels allow more recovery but may require a larger symbol for the same content.',
                'Set the module size slider to match the output dimensions you need for print or web.',
                'Leave the mask on Auto so the lowest-penalty pattern of the eight wins; pin a fixed 0-7 only when debugging or comparing output.',
                'Click Download PNG — the 4-module quiet zone is baked into the image.',
            ],
            'faq' => [
                ['q' => 'Does a higher error correction level always make the code more reliable?', 'a' => 'No. Extra error correction reduces capacity. At a fixed print size, a larger version can make each module smaller. Choose a level that fits your space and content, then test with the scanners you expect people to use.'],
                ['q' => 'How much data can this tool encode?', 'a' => 'Versions 1 through 10 are implemented: at most 271 bytes at level L, 213 at M, 151 at Q and 119 at H. That covers URLs, WiFi credentials and short text, but a long vCard will trigger the capacity error. Only byte mode is implemented — numeric and alphanumeric modes, which pack pure digits far more tightly, are not.'],
                ['q' => 'How is non-Latin text handled?', 'a' => 'The tool encodes text as UTF-8 bytes without an ECI marker. Some scanners may show non-Latin text incorrectly, so test it on the intended reader. Limits are measured in bytes, and a Unicode character can take more than one byte.'],
                ['q' => 'Is the content uploaded anywhere?', 'a' => 'The tool encodes the entered text and renders the QR image in your browser. It does not upload the content you enter.'],
            ],
        ],
        'tr' => [
            'intro' => 'QR hata düzeltmesi, uyumlu okuyucuların bazı hasarlı kodları okuyabilmesi için ek veri katar. PNG çıktısında her kenarda dört modüllük boş alan bulunur. Bu payı koruyun, kodu hedef ekran veya baskı boyutunda test edin. Kodlama tarayıcıda yapılır.',
            'steps' => [
                'Metninizi veya bağlantınızı içerik kutusuna yazın; kod her tuş vuruşunda yeniden çizilir.',
                'Bir hata düzeltme düzeyi seçin. Yüksek düzeyler daha fazla kurtarma sağlasa da aynı içerik için daha büyük bir simge gerektirebilir.',
                'Modül boyutu kaydırıcısını baskı veya web için ihtiyacınız olan çıktı boyutuna göre ayarlayın.',
                'Maskeyi Otomatik bırakın ki sekiz desen arasından en düşük cezalı olan seçilsin; sabit 0-7 değerini yalnızca hata ayıklarken veya çıktı karşılaştırırken sabitleyin.',
                'PNG indir düğmesine basın; 4 modüllük sessiz alan görüntünün içindedir.',
            ],
            'faq' => [
                ['q' => 'Daha yüksek hata düzeltme seviyesi kodu her zaman daha güvenilir yapar mı?', 'a' => 'Hayır. Ek hata düzeltme veri kapasitesini azaltır. Baskı boyutu sabitse daha büyük bir sürüm modülleri küçültebilir. İçeriğe ve alana uygun bir düzey seçin, beklenen okuyucularla test edin.'],
                ['q' => 'Bu araç ne kadar veri kodlayabilir?', 'a' => 'Sürüm 1 ile 10 arası uygulanmıştır: L seviyesinde en fazla 271 bayt, M seviyesinde 213, Q seviyesinde 151 ve H seviyesinde 119 bayt. Bu bağlantılar, WiFi bilgileri ve kısa metinler için yeterlidir, ancak uzun bir vCard kapasite hatası verir. Yalnızca byte modu uygulanmıştır; saf rakamları çok daha sıkı paketleyen sayısal ve alfanumerik modlar bulunmaz.'],
                ['q' => 'Latin dışı karakterler nasıl işlenir?', 'a' => 'Araç metni ECI işareti olmadan UTF-8 baytlarıyla kodlar. Bazı okuyucular Latin dışı yazıyı hatalı gösterebilir; kullanacağınız okuyucuda test edin. Sınırlar baytla ölçülür ve bir Unicode karakteri birden fazla bayt tutabilir.'],
                ['q' => 'İçerik bir yere gönderiliyor mu?', 'a' => 'Araç girdiğiniz metni tarayıcınızda kodlar ve QR görselini çizer. Girdiğiniz içerik karşıya yüklenmez.'],
            ],
        ],
    ],

    'svg-to-png' => [
        'ru' => [
            'intro' => 'Конвертер рисует SVG на пиксельном холсте. Он читает поддерживаемые размеры или viewBox; без пригодного размера берёт 300×150. Для PNG выберите множитель или свою ширину. Конвертация выполняется в браузере.',
            'steps' => [
                0 => 'Вставьте код SVG или выберите файл .svg.',
                1 => 'Выберите множитель 1x/2x/4x или задайте ширину в пикселях.',
                2 => 'Включите белый фон, если нужно убрать прозрачность.',
                3 => 'Проверьте размеры в предпросмотре и скачайте PNG.',
            ],
            'faq' => [
                0 => [
                    'q' => 'Почему PNG выглядит размытым или пиксельным?',
                    'a' => 'PNG — растровый формат. В режиме 1x берутся определённые инструментом исходные размеры. Для большей чёткости задайте 2x, 4x или более крупную ширину. Длина большей стороны ограничена 6000 пикселями.',
                ],
                1 => [
                    'q' => 'Почему некоторые SVG отклоняются из-за внешней ссылки?',
                    'a' => 'Инструмент отклоняет SVG с внешними ресурсами: из-за них рисунок может получиться неполным или экспорт невозможным. Используйте самодостаточный SVG из доверенного источника.',
                ],
                2 => [
                    'q' => 'У PNG прозрачный или белый фон?',
                    'a' => 'По умолчанию прозрачный: PNG поддерживает альфа-канал. Опция «Белый фон» добавляет сплошную белую заливку.',
                ],
                3 => [
                    'q' => 'Загружаются ли мои файлы на сервер?',
                    'a' => 'SVG рисуется и превращается в PNG в вашем браузере. Инструмент не отправляет файл на сервер.',
                ],
            ],
        ],
        'az' => [
            'intro' => 'Dönüştürücü SVG-ni piksel tuvalində çəkir. Dəstəklənən en və hündürlüyü, yaxud viewBox dəyərini oxuyur. Uyğun ölçü tapılmasa, 300×150 götürür. PNG üçün vurğu əmsalı və ya xüsusi en seçin. Çevirmə brauzerdə aparılır.',
            'steps' => [
                0 => 'SVG mətnini yapışdırın və ya .svg faylını seçin.',
                1 => '1x/2x/4x əmsalını seçin və ya eni piksel ilə özünüz yazın.',
                2 => 'Şəffaflığı ağla əvəz etmək istəyirsinizsə, ağ fonu aktiv edin.',
                3 => 'Önizləmədə çıxış ölçülərini yoxlayın və «PNG endir» düyməsinə basın.',
            ],
            'faq' => [
                0 => [
                    'q' => 'PNG faylım niyə bulanıq və ya pikselli görünür?',
                    'a' => 'PNG piksel formatıdır. 1x seçiləndə alətin müəyyənləşdirdiyi mənbə ölçüləri işlənir. Daha çox piksel üçün 2x, 4x və ya daha böyük xüsusi en seçin. Çıxışın ən uzun kənarı 6000 piksellə məhduddur.',
                ],
                1 => [
                    'q' => 'Niyə bəzi SVG-lər xarici istinad xətası ilə rədd edilir?',
                    'a' => 'Alət xarici mənbələrə istinad edən SVG-ləri rədd edir; belə istinad təsviri yarımçıq qoya və ya ixracı əngəlləyə bilər. Etibar etdiyiniz, müstəqil SVG faylından istifadə edin.',
                ],
                2 => [
                    'q' => 'PNG fonu şəffafdır, yoxsa ağ?',
                    'a' => 'PNG alfa kanalını dəstəklədiyi üçün fon ilkin olaraq şəffafdır. «Ağ fon» seçimi şəffaflığı bütöv ağ rənglə əvəz edir.',
                ],
                3 => [
                    'q' => 'Fayllarım serverə yüklənirmi?',
                    'a' => 'Alət seçilən SVG-ni brauzerinizdə piksellərə çevirib PNG yaradır; faylı serverə yükləmir.',
                ],
            ],
        ],
        'fr' => [
            'intro' => 'Le convertisseur dessine le SVG sur un canevas matriciel. Il lit les dimensions prises en charge ou le viewBox ; à défaut, il utilise 300×150. Choisissez un multiplicateur ou une largeur pour le PNG. La conversion s’effectue dans votre navigateur.',
            'steps' => [
                0 => 'Collez le code SVG ou choisissez un fichier .svg.',
                1 => 'Choisissez un multiplicateur 1x/2x/4x ou indiquez une largeur personnalisée en pixels.',
                2 => 'Activez le fond blanc si vous souhaitez aplatir la transparence.',
                3 => 'Vérifiez la taille de sortie dans l’aperçu, puis téléchargez le PNG.',
            ],
            'faq' => [
                0 => [
                    'q' => 'Pourquoi mon PNG paraît-il flou ou pixelisé ?',
                    'a' => 'PNG est un format matriciel. À 1x, l’outil reprend les dimensions source qu’il a déterminées. Pour plus de pixels, essayez 2x, 4x ou une largeur plus grande. La plus grande dimension est plafonnée à 6000 pixels.',
                ],
                1 => [
                    'q' => 'Pourquoi certains SVG sont-ils refusés pour référence externe ?',
                    'a' => 'L’outil refuse les SVG qui pointent vers des ressources externes : elles peuvent rendre le dessin incomplet ou empêcher l’export. Utilisez un SVG autonome provenant d’une source fiable.',
                ],
                2 => [
                    'q' => 'Le fond du PNG est-il transparent ou blanc ?',
                    'a' => 'Il est transparent par défaut grâce au canal alpha du PNG. Activez « Fond blanc » pour obtenir un aplat blanc.',
                ],
                3 => [
                    'q' => 'Mes fichiers sont-ils envoyés quelque part ?',
                    'a' => 'L’outil convertit le SVG en pixels et produit le PNG dans votre navigateur ; il ne téléverse pas le fichier.',
                ],
            ],
        ],
        'ar' => [
            'intro' => 'يرسم المحوّل SVG على لوحة بكسليّة. يقرأ العرض والارتفاع المدعومين أو viewBox؛ وإذا لم يجد أبعادًا صالحة، يستخدم 300×150. اختر معامل تكبير أو عرضًا مخصّصًا لـPNG. يتمّ التحويل داخل متصفّحك.',
            'steps' => [
                0 => 'الصق شيفرة SVG أو اختر ملفًا بامتداد .svg.',
                1 => 'اختر معامل 1x/2x/4x أو حدّد عرضًا مخصّصًا بالبكسل.',
                2 => 'فعّل الخلفية البيضاء إذا أردت تسطيح الشفافية.',
                3 => 'راجع أبعاد الإخراج في المعاينة ثم اضغط «تنزيل PNG».',
            ],
            'faq' => [
                0 => [
                    'q' => 'لماذا تبدو صورة PNG ضبابيّة أو مبكسلة؟',
                    'a' => 'PNG صيغة نقطيّة. عند 1x تستخدم الأداة الأبعاد التي حدّدتها للمصدر. جرّب 2x أو 4x أو عرضًا أكبر إن أردت بكسلات أكثر. والحدّ الأقصى للضلع الأطول في الناتج 6000 بكسل.',
                ],
                1 => [
                    'q' => 'لماذا تُرفض بعض ملفات SVG بسبب «مرجع خارجي»؟',
                    'a' => 'ترفض الأداة ملفات SVG التي تعتمد على موارد خارجية؛ فقد تجعل الرسم ناقصًا أو تمنع تصديره. استخدم ملف SVG مكتفيًا بذاته من مصدر تثق به.',
                ],
                2 => [
                    'q' => 'هل خلفية PNG شفّافة أم بيضاء؟',
                    'a' => 'الخلفية شفّافة افتراضيًا لأن PNG يدعم قناة ألفا. فعّل «خلفية بيضاء» لتسطيحها على لون أبيض موحّد.',
                ],
                3 => [
                    'q' => 'هل تُرفع ملفّاتي إلى أي جهة؟',
                    'a' => 'تحوّل الأداة SVG المحدّد إلى بكسلات وتولّد PNG داخل متصفّحك، ولا ترفع الملفّ.',
                ],
            ],
        ],
        'fa' => [
            'intro' => 'مبدل SVG را روی بوم پیکسلی می‌کشد. عرض و ارتفاعِ پشتیبانی‌شده یا viewBox را می‌خواند؛ اگر هیچ اندازهٔ قابل‌استفاده‌ای نباشد، پیش‌فرض 300×150 است. ضریب یا عرض سفارشی را برای ابعاد PNG انتخاب کنید. تبدیل در مرورگر انجام می‌شود.',
            'steps' => [
                'کد SVG را بچسبانید یا فایل ‎.svg‎ را بارگذاری کنید.',
                'مقیاس ۱x/۲x/۴x یا «عرض دلخواه» را بر حسب پیکسل انتخاب کنید.',
                'در صورت نیاز «پس‌زمینهٔ سفید» را فعال کنید تا شفافیت با سفید پر شود.',
                'اندازهٔ خروجی را در پیش‌نمایش ببینید و روی «دانلود PNG» بزنید.',
            ],
            'faq' => [
                ['q' => 'چرا PNG من تار یا پیکسلی است؟', 'a' => 'PNG پیکسلی است. در 1x ابزار ابعاد تشخیص‌داده‌شدهٔ مبدأ را به کار می‌برد. اگر پیکسل بیشتری نیاز دارید، 2x، ‏4x یا عرض سفارشی بزرگ‌تر را امتحان کنید. سقف ضلع بلند خروجی 6000 پیکسل است.'],
                ['q' => 'چرا بعضی SVGها با خطای «ارجاع بیرونی» رد می‌شوند؟', 'a' => 'ابزار SVG وابسته به منبع خارجی را نمی‌پذیرد، چون رسم می‌تواند ناقص شود یا خروجی ممکن نباشد. از SVG مستقلِ یک منبع قابل‌اعتماد استفاده کنید.'],
                ['q' => 'پس‌زمینهٔ PNG شفاف است یا سفید؟', 'a' => 'به‌طور پیش‌فرض شفاف است، چون PNG کانال آلفا دارد. برای پس‌زمینهٔ سفید، گزینهٔ «پس‌زمینهٔ سفید» را فعال کنید.'],
                ['q' => 'آیا فایل من جایی آپلود می‌شود؟', 'a' => 'ابزار SVG انتخابی را در مرورگر به پیکسل تبدیل می‌کند و PNG می‌سازد؛ فایل را بارگذاری نمی‌کند.'],
            ],
        ],
        'en' => [
            'intro' => 'The converter draws an SVG into a raster canvas. It reads supported width and height values or the viewBox; when neither supplies a usable size, the default is 300×150. Choose a multiplier or custom width to set the PNG dimensions. Conversion happens in your browser.',
            'steps' => [
                'Paste your SVG markup or upload a .svg file.',
                'Pick a 1x/2x/4x multiplier, or choose Custom width in pixels.',
                'Optionally turn on White background to flatten transparency.',
                'Check the output size in the preview, then click Download PNG.',
            ],
            'faq' => [
                ['q' => 'Why does my PNG look blurry or pixelated?', 'a' => 'PNG is a raster format. At 1x, the tool uses the source dimensions it determines. Try 2x, 4x or a larger custom width if you need more pixels. The longest output edge is capped at 6000 pixels.'],
                ['q' => 'Why are some SVGs rejected with an "external reference" error?', 'a' => 'The tool rejects SVGs that refer to external resources, which can make the drawing incomplete or prevent export. Use a self-contained SVG from a source you trust.'],
                ['q' => 'Is the PNG background transparent or white?', 'a' => 'Transparent by default, because PNG has an alpha channel. Enable White background to flatten it to a solid white fill.'],
                ['q' => 'Are my files uploaded anywhere?', 'a' => 'The tool rasterizes the selected SVG and makes the PNG in your browser; it does not upload the file.'],
            ],
        ],
        'tr' => [
            'intro' => 'Dönüştürücü SVG\'yi bir piksel tuvaline çizer. Desteklenen genişlik ve yüksekliği ya da viewBox\'ı okur; kullanılabilir bir boyut yoksa varsayılan 300×150 olur. PNG boyutu için çarpan veya özel genişlik seçin. Dönüşüm tarayıcıda yapılır.',
            'steps' => [
                'SVG kodunu yapistirin veya bir .svg dosyasi yukleyin.',
                '1x/2x/4x carpanini secin ya da piksel cinsinden Ozel genislik girin.',
                'Saydamligi beyazla doldurmak icin istege bagli Beyaz arka plan secenegini acin.',
                'Onizlemede cikti boyutunu gorun ve PNG indir dugmesine basin.',
            ],
            'faq' => [
                ['q' => 'PNG neden bulanik veya pikselli gorunuyor?', 'a' => 'PNG piksel tabanlıdır. 1x seçildiğinde araç belirlediği kaynak boyutlarını kullanır. Daha fazla piksel için 2x, 4x veya daha büyük özel genişlik deneyin. En uzun çıktı kenarı en fazla 6000 pikseldir.'],
                ['q' => 'Bazi SVGler neden dis referans hatasiyla reddediliyor?', 'a' => 'Araç, çizimi eksik bırakabilecek veya dışa aktarmayı önleyebilecek dış kaynak başvuruları içeren SVG\'leri reddeder. Güvendiğiniz kaynaktan, bağımsız bir SVG kullanın.'],
                ['q' => 'PNG arka plani saydam mi beyaz mi?', 'a' => 'Varsayilan olarak saydamdir cunku PNG bir alfa kanali icerir. Duz beyaz dolguya cevirmek icin Beyaz arka plan secenegini acin.'],
                ['q' => 'Dosyalarim bir yere yukleniyor mu?', 'a' => 'Araç seçili SVG\'yi tarayıcınızda piksellere dönüştürüp PNG oluşturur, dosyayı karşıya yüklemez.'],
            ],
        ],
    ],

    'bg-pattern' => [
        'ru' => [
            'intro' => 'Создавайте повторяющийся фон из слоёв CSS-градиентов. Отдельное изображение не нужно, а размер плиток можно подогнать под дизайн. Инструмент генерирует CSS для каждого узора и показывает доступные для него настройки.',
            'steps' => [
                0 => 'Выберите сверху один из семи узоров: полосы, шашки, точки, зигзаг, диагональную штриховку, сетку или карбон.',
                1 => 'Выберите цвет фона и узора. Кнопка обмена меняет их местами.',
                2 => 'Настройте размер плитки, толщину и угол. Ползунки, не влияющие на выбранный узор, отключаются автоматически.',
                3 => 'Включите обёртку в CSS-класс, чтобы поместить код в селектор .pattern.',
                4 => 'Скопируйте готовый CSS и примените его к своему элементу.',
            ],
            'faq' => [
                0 => [
                    'q' => 'Почему недоступен угол для шашек, точек, зигзага, сетки и карбона?',
                    'a' => 'У этих узоров фиксированная геометрия слоёв. У полос и диагональной штриховки угол меняется от 0 до 360 градусов. Поворот всего элемента в CSS поворачивает и его содержимое.',
                ],
                1 => [
                    'q' => 'Узор CSS действительно легче фонового изображения?',
                    'a' => 'Градиенты не требуют отдельной загрузки картинки, но CSS всё равно нужно скачать и отрисовать. Слои и анимация могут увеличить нагрузку. Замерьте крупные узоры на устройствах, которые поддерживаете.',
                ],
                2 => [
                    'q' => 'Почему квадраты в шашках вдвое меньше выбранного размера?',
                    'a' => 'Ползунок задаёт размер всей повторяющейся плитки, а не квадрата. В плитке четыре квадрата: при 40px каждый получится 20x20px.',
                ],
                3 => [
                    'q' => 'Как это работает в старых браузерах?',
                    'a' => 'Шашки используют conic-gradient. Если целевой браузер не поддерживает нужный градиент, оставьте сплошной цвет фона в качестве замены и проверьте страницу в этом браузере.',
                ],
            ],
        ],
        'az' => [
            'intro' => 'Təkrarlanan fonları qatlı CSS qradiyentləri ilə hazırlayın. Ayrı fon şəklinə ehtiyac yoxdur və plitələrin ölçüsünü dizayna uyğunlaşdıra bilərsiniz. Alət hər naxışın CSS-ini həmin naxışa aid idarəetmələrlə yaradır.',
            'steps' => [
                0 => 'Yuxarıdan yeddi naxışdan birini seçin: zolaqlar, dama, nöqtələr, ziqzaq, çarpaz diaqonal xətlər, tor və ya karbon.',
                1 => 'Fon və naxış rəngini seçin; dəyişmə düyməsi onların yerini dəyişir.',
                2 => 'Plitə ölçüsünü, qalınlığı və bucağı sürgülərlə tənzimləyin. Seçilmiş naxışda təsiri olmayan sürgülər avtomatik deaktiv edilir.',
                3 => 'Çıxışı .pattern seçicisi daxilində istəyirsinizsə, CSS sinfinə sarıma seçimini aktiv edin.',
                4 => 'Yaradılmış CSS-i kopyalayıb elementinizə tətbiq edin.',
            ],
            'faq' => [
                0 => [
                    'q' => 'Dama, nöqtə, ziqzaq, tor və karbon üçün bucaq sürgüsü niyə bağlıdır?',
                    'a' => 'Bu naxışların qat həndəsəsi alətdə sabitdir. Zolaqlar və diaqonal ştrixləmə 0–360 dərəcə bucaq seçiminə imkan verir. CSS ilə elementi bütövlükdə döndərsəniz, məzmunu da dönər.',
                ],
                1 => [
                    'q' => 'CSS naxışı arxa plan şəklindən həqiqətən yüngüldürmü?',
                    'a' => 'Qradiyent üçün ayrıca şəkil yükləməsi lazım deyil, amma CSS yüklənib çəkilməlidir. Qatlı və ya animasiyalı naxışın çəkilişi daha bahalı ola bilər. Böyük naxışları hədəf cihazlarda ölçün.',
                ],
                2 => [
                    'q' => 'Dama kvadratları niyə seçilən ölçünün yarısıdır?',
                    'a' => 'Sürgü tək kvadratı deyil, təkrarlanan plitəni ölçür. Hər plitədə dörd kvadrat olur; 40px plitədə kvadratlar 20x20px alınır.',
                ],
                3 => [
                    'q' => 'Köhnə brauzerlərdə nə baş verir?',
                    'a' => 'Dama naxışı conic-gradient istifadə edir. Hədəf brauzer lazımi qradiyenti dəstəkləmirsə, ehtiyat variant kimi düz fon rəngini saxlayın və həmin brauzerdə yoxlayın.',
                ],
            ],
        ],
        'fr' => [
            'intro' => 'Créez un fond répétitif avec des dégradés CSS superposés. Aucune image de fond séparée n’est nécessaire, et les tuiles peuvent s’adapter à votre design. L’outil génère le CSS de chaque motif avec les réglages qu’il prend en charge.',
            'steps' => [
                0 => 'Choisissez l’un des sept motifs en haut : rayures, damier, pois, zigzag, hachures diagonales, grille ou carbone.',
                1 => 'Réglez les couleurs du fond et du motif. Le bouton de permutation les échange.',
                2 => 'Ajustez la taille de la tuile, l’épaisseur et l’angle. Les curseurs sans effet pour le motif sélectionné se désactivent automatiquement.',
                3 => 'Activez l’encapsulation dans une classe CSS pour placer le résultat dans le sélecteur .pattern.',
                4 => 'Copiez le CSS généré et appliquez-le à votre élément.',
            ],
            'faq' => [
                0 => [
                    'q' => 'Pourquoi l’angle est-il désactivé pour le damier, les pois, le zigzag, la grille et le carbone ?',
                    'a' => 'Les calques de ces motifs ont une géométrie fixe. Les rayures et les hachures diagonales proposent un réglage de 0 à 360 degrés. Faire pivoter tout l’élément en CSS ferait aussi pivoter son contenu.',
                ],
                1 => [
                    'q' => 'Un motif CSS est-il vraiment plus léger qu’une image de fond ?',
                    'a' => 'Les dégradés ne demandent pas de fichier image séparé, mais le CSS doit tout de même être chargé et dessiné. Les couches ou l’animation peuvent alourdir le rendu. Mesurez les grands motifs sur les appareils pris en charge.',
                ],
                2 => [
                    'q' => 'Pourquoi les cases font-elles la moitié de la taille choisie ?',
                    'a' => 'Le curseur règle la tuile répétée, pas une case. Chaque tuile contient quatre cases : une tuile de 40px donne des cases de 20x20px.',
                ],
                3 => [
                    'q' => 'Que se passe-t-il dans les navigateurs anciens ?',
                    'a' => 'Le damier utilise conic-gradient. Si le navigateur visé ne gère pas le dégradé requis, gardez une couleur de fond unie en repli et vérifiez dans ce navigateur.',
                ],
            ],
        ],
        'ar' => [
            'intro' => 'أنشئ خلفيات متكرّرة بتدرّجات CSS متراكبة. لا تحتاج إلى صورة خلفيّة مستقلّة، ويمكن تكييف مربّعات التكرار مع تصميمك. تولّد الأداة CSS لكل نمط مع أدوات التحكّم التي يدعمها ذلك النمط.',
            'steps' => [
                0 => 'اختر أحد الأنماط السبعة من الصفّ العلوي: خطوط أو مربّعات شطرنج أو نقاط أو تعرّج أو تهشير قطري أو شبكة أو كربون.',
                1 => 'حدّد لون الخلفيّة ولون النمط؛ ويبدّل زرّ التبادل اللونين.',
                2 => 'اضبط حجم مربّع التكرار والسّماكة والزاوية بالمنازلِق. وتُعطَّل المنازلِق غير المؤثّرة في النمط المحدّد تلقائيًا.',
                3 => 'فعّل تغليف الناتج في فئة CSS إذا أردت وضعه داخل المحدِّد .pattern.',
                4 => 'انسخ CSS الناتج وطبّقه مباشرةً على العنصر.',
            ],
            'faq' => [
                0 => [
                    'q' => 'لماذا يُعطّل منزلق الزاوية للشطرنج والنقاط والتعرّج والشبكة والكربون؟',
                    'a' => 'طبقات هذه الأنماط ثابتة هندسيًا في المولّد. يمكن ضبط الخطوط والتهشير القطري ضمن 0–360 درجة. وإذا أدرت العنصر كاملًا بـCSS فسيَدور محتواه أيضًا.',
                ],
                1 => [
                    'q' => 'هل نمط CSS أخفّ فعلًا من صورة الخلفيّة؟',
                    'a' => 'لا تتطلّب التدرّجات تنزيل صورة منفصلة، لكنّ CSS لا يزال بحاجة إلى التحميل والرسم. قد تزيد تكلفة رسم الأنماط المتراكبة أو المتحرّكة. قِس أداء الأنماط الكبيرة على الأجهزة التي تريد دعمها.',
                ],
                2 => [
                    'q' => 'لماذا يكون ضلع مربّع الشطرنج نصف المقاس الذي اخترته؟',
                    'a' => 'يحدّد المنزلق مقاس المربّع المتكرّر، لا المربّع الصغير وحده. يتألّف كلّ مربّع تكرار من أربعة مربّعات؛ فينتج عن مقاس 40px مربّعات قدرها 20x20px.',
                ],
                3 => [
                    'q' => 'ماذا يحدث في المتصفّحات القديمة؟',
                    'a' => 'تستخدم رقعة الشطرنج conic-gradient. إذا لم يدعم المتصفّح المستهدف التدرّج المطلوب، فأبقِ لون خلفيّة موحّدًا بديلًا واختبر فيه النتيجة.',
                ],
            ],
        ],
        'fa' => [
            'intro' => 'پس‌زمینهٔ تکرارشونده با گرادیان‌های لایه‌ای CSS بسازید. فایل تصویر جدا لازم نیست و اندازهٔ کاشی‌ها را می‌توانید با طرح هماهنگ کنید. ابزار CSS الگو را با کنترل‌هایی که همان الگو پشتیبانی می‌کند تولید می‌کند.',
            'steps' => [
                'یکی از هفت الگو را از نوار بالا انتخاب کنید: راه‌راه، شطرنجی، نقطه‌ای، زیگزاگ، هاشور مورب، شبکه یا کربن.',
                'رنگ پس‌زمینه و رنگ نقش را با دو انتخابگر رنگ تعیین کنید؛ دکمهٔ «جابه‌جایی رنگ» جای این دو را عوض می‌کند.',
                'اندازهٔ کاشی، ضخامت و زاویه را با لغزنده‌ها تنظیم کنید؛ لغزنده‌هایی که روی الگوی انتخابی اثری ندارند خودکار غیرفعال می‌شوند.',
                'اگر می‌خواهید خروجی داخل یک انتخابگر بیاید، تیک «بسته‌بندی در کلاس CSS» را بزنید.',
                'کد CSS تولیدشده را کپی کنید و مستقیم روی عنصر دلخواهتان بگذارید.',
            ],
            'faq' => [
                ['q' => 'چرا لغزندهٔ زاویه برای شطرنجی، نقطه‌ای، زیگزاگ، شبکه و کربن غیرفعال است؟', 'a' => 'هندسهٔ لایه‌های این الگوها در ابزار ثابت است. خط‌ها و هاشور مورب زاویهٔ قابل‌تنظیم در بازهٔ 0–360 درجه دارند. چرخاندن کل عنصر با CSS محتوای آن را هم می‌چرخاند.'],
                ['q' => 'آیا الگوی CSS واقعاً از تصویر پس‌زمینه سبک‌تر است؟', 'a' => 'گرادیان‌ها دانلود تصویر جدا لازم ندارند، اما CSS همچنان باید بارگیری و رسم شود. الگوی چندلایه یا متحرک می‌تواند رندر سنگین‌تری داشته باشد. الگوی بزرگ را روی دستگاه‌های هدف اندازه‌گیری کنید.'],
                ['q' => 'چرا خانه‌های شطرنجی نصفِ اندازه‌ای است که تنظیم کرده‌ام؟', 'a' => 'لغزنده اندازهٔ کاشی تکرارشونده را تنظیم می‌کند، نه هر مربع را. هر کاشی چهار مربع دارد؛ کاشی 40px مربع‌های 20x20px می‌دهد.'],
                ['q' => 'در مرورگرهای قدیمی چه اتفاقی می‌افتد؟', 'a' => 'صفحهٔ شطرنجی از conic-gradient استفاده می‌کند. اگر مرورگر هدف گرادیان لازم را ندارد، یک رنگ یکدست به‌عنوان جایگزین نگه دارید و در همان مرورگر بررسی کنید.'],
            ],
        ],
        'en' => [
            'intro' => 'Build repeating backgrounds with layered CSS gradients. No separate background image is required, and tiles can scale with your design. The tool generates the CSS for each pattern, with adjustable controls where that pattern supports them.',
            'steps' => [
                'Pick one of seven patterns from the row at the top: stripes, checks, dots, zigzag, diagonal crosshatch, grid or carbon.',
                'Set the background colour and the pattern colour; the swap button exchanges the two.',
                'Adjust tile size, thickness and angle with the sliders — sliders that do nothing for the selected pattern are disabled automatically.',
                'Tick "wrap in a CSS class" if you want the output inside a .pattern selector.',
                'Copy the generated CSS and paste it straight onto your element.',
            ],
            'faq' => [
                ['q' => 'Why is the angle slider disabled for checks, dots, zigzag, grid and carbon?', 'a' => 'These patterns use fixed layer geometry in this generator. Stripes and diagonal crosshatch expose a 0–360 degree angle control. Rotating an entire element with CSS would rotate its content as well.'],
                ['q' => 'Is a CSS pattern really lighter than a background image?', 'a' => 'The gradients do not require a separate image download, but the CSS still needs to load and be drawn. Layered or animated patterns can cost more to paint. Measure larger patterns on the devices you support.'],
                ['q' => 'Why are the checkerboard squares half the size I set?', 'a' => 'The slider sets the repeating tile size, not an individual square. Each tile contains four squares, so a 40px tile gives 20x20px squares.'],
                ['q' => 'What happens in older browsers?', 'a' => 'The checkerboard uses conic-gradient. If your target browser does not support the required gradient, keep a solid background colour as a fallback and test on that browser.'],
            ],
        ],
        'tr' => [
            'intro' => 'Katmanlı CSS gradyanlarıyla yinelenen arka planlar oluşturun. Ayrı bir arka plan resmi gerekmez ve karo boyutu tasarıma uyarlanabilir. Araç her desenin CSS\'ini, o desenin desteklediği ayarlarla üretir.',
            'steps' => [
                'Üstteki şeritten yedi desenden birini seçin: çizgili, dama, nokta, zikzak, çapraz tarama, ızgara veya karbon.',
                'Arka plan rengini ve desen rengini iki renk seçiciyle belirleyin; renk takas düğmesi ikisinin yerini değiştirir.',
                'Karo boyutunu, kalınlığı ve açıyı kaydırıcılarla ayarlayın; seçili desende etkisi olmayan kaydırıcılar otomatik olarak kapanır.',
                'Çıktının bir .pattern seçicisi içinde gelmesini istiyorsanız CSS sınıfı içine sar kutusunu işaretleyin.',
                'Üretilen CSS kodunu kopyalayıp doğrudan öğenize yapıştırın.',
            ],
            'faq' => [
                ['q' => 'Açı kaydırıcısı neden dama, nokta, zikzak, ızgara ve karbon desenlerinde kapalı?', 'a' => 'Bu desenler araçta sabit katman geometrisi kullanır. Çizgiler ve çapraz tarama 0–360 derece açı ayarı sunar. Tüm öğeyi CSS ile döndürmek içeriğini de döndürür.'],
                ['q' => 'CSS deseni gerçekten arka plan resminden daha mı hafif?', 'a' => 'Gradyanlar ayrı görsel indirmeyi gerektirmez, ancak CSS yine yüklenip çizilir. Katmanlı veya hareketli desenleri çizmek daha masraflı olabilir. Büyük desenleri hedef cihazlarda ölçün.'],
                ['q' => 'Dama desenindeki kareler neden ayarladığım boyutun yarısı?', 'a' => 'Sürgü, tek karenin değil, yinelenen karonun boyutunu ayarlar. Her karoda dört kare vardır; 40px karoda kareler 20x20px olur.'],
                ['q' => 'Eski tarayıcılarda ne olur?', 'a' => 'Dama deseni conic-gradient kullanır. Hedef tarayıcı gereken gradyanı desteklemiyorsa yedek olarak düz arka plan rengini koruyun ve o tarayıcıda test edin.'],
            ],
        ],
    ],

    'color-mixer' => [
        'ru' => [
            'intro' => 'Смешайте одни и те же два непрозрачных цвета в sRGB, OKLab и OKLCH и сравните результаты. Смешивание кодированных каналов sRGB отличается от интерполяции координат OKLab. В OKLCH тон меняется по более короткой дуге.',
            'steps' => [
                0 => 'Выберите два цвета в палитрах или впишите их HEX-коды в соседние поля.',
                1 => 'Выставьте долю ползунком: 0 — только первый цвет, 100 — только второй.',
                2 => 'Сравните карточки sRGB, OKLab и OKLCH и скопируйте нужное HEX-значение.',
                3 => 'Меняйте число ступеней и нажимайте любой образец в шкале, чтобы скопировать его HEX.',
                4 => 'Возьмите блок CSS: в нём переменные, эквивалентный вызов color-mix() и градиент OKLab.',
            ],
            'faq' => [
                0 => [
                    'q' => 'Почему результаты sRGB и OKLab так различаются?',
                    'a' => 'HEX-код хранит закодированные каналы sRGB. Их середина не обязательно кажется ровно вдвое светлее или темнее. OKLab интерполирует светлоту и цветовые координаты, подобранные ближе к восприятию, поэтому шкалы могут выглядеть по-разному.',
                ],
                1 => [
                    'q' => 'Совпадёт ли результат с color-mix(in oklab, …) в браузере?',
                    'a' => 'Для непрозрачных цветов используется интерполяция OKLab, как в color-mix(in oklab, …). Но показанный HEX может отличаться от браузера из-за округления и приведения к цветовому охвату. Инструмент обрезает каналы либо снижает цветность, когда включено приведение к охвату.',
                ],
                2 => [
                    'q' => 'Стоит ли всегда выбирать OKLCH?',
                    'a' => 'Нет. OKLCH идёт по дуге изменения тона и может выйти за охват sRGB, особенно у некоторых насыщенных пар. Сравните с OKLab и проверьте индикатор охвата перед выбором.',
                ],
                3 => [
                    'q' => 'Поддерживаются ли альфа-канал и полупрозрачные цвета?',
                    'a' => 'Нет, принимаются только непрозрачные HEX-коды длиной 3 или 6 знаков. Чтобы получить вид полупрозрачного слоя, сначала наложите его на нужный фон и введите полученный непрозрачный цвет.',
                ],
            ],
        ],
        'az' => [
            'intro' => 'Eyni iki qeyri-şəffaf rəngi sRGB, OKLab və OKLCH-də qarışdırıb müqayisə edin. Kodlanmış sRGB kanallarını qarışdırmaq OKLab koordinatlarında ara dəyər hesablamaqdan fərqlidir. OKLCH rejimi qısa ton yolunu götürür.',
            'steps' => [
                0 => 'Seçicilərdən iki rəng götürün və ya yanındakı sahələrə HEX kodlarını yazın.',
                1 => 'Pay sürgüsünü seçdiyiniz faizə gətirin: 0 yalnız birinci rəng, 100 yalnız ikinci rəngdir.',
                2 => 'sRGB, OKLab və OKLCH kartlarına yan-yana baxın və lazım olan HEX dəyərini kopyalayın.',
                3 => 'Pillə sayını dəyişin və onun HEX kodunu kopyalamaq üçün rəng nümunəsinə klikləyin.',
                4 => 'CSS blokunu götürün; orada dəyişənlər, ekvivalent color-mix() çağırışı və OKLab qradiyenti var.',
            ],
            'faq' => [
                0 => [
                    'q' => 'sRGB və OKLab nəticələri niyə bu qədər fərqlidir?',
                    'a' => 'HEX kodu kodlanmış sRGB kanallarını saxlayır; onların arası qavranılan açıqlığın tam ortası olmaya bilər. OKLab vizual qavrayışa daha yaxın açıqlıq və rəng koordinatlarında ara qiymət hesablayır, ona görə şkalalar fərqli görünə bilər.',
                ],
                1 => [
                    'q' => 'Nəticə brauzerdəki color-mix(in oklab, …) ilə eyni olacaq?',
                    'a' => 'Alət qeyri-şəffaf rəngləri color-mix(in oklab, …) kimi OKLab-da ara qiymətləndirir. Yuvarlaqlaşdırma və rəng gamutuna uyğunlaşdırma üzündən göstərilən HEX brauzer nəticəsindən fərqlənə bilər. Alət kanal dəyərlərini kəsir və ya gamuta uyğunlaşdırma seçilibsə, rənglilik dərəcəsini azalda bilir.',
                ],
                2 => [
                    'q' => 'Həmişə OKLCH istifadə etmək lazımdır?',
                    'a' => 'Xeyr. OKLCH ton yolu ilə gedir və xüsusən bəzi doymuş cütlərdə sRGB gamutundan kənara çıxa bilər. Seçməzdən əvvəl OKLab ilə müqayisə edin və gamut göstəricisinə baxın.',
                ],
                3 => [
                    'q' => 'Alfa kanalı və yarı şəffaf rənglər dəstəklənir?',
                    'a' => 'Xeyr. Giriş yalnız 3 və ya 6 işarəli qeyri-şəffaf HEX rənglərini qəbul edir. Yarı şəffaf layın görünüşü üçün onu əvvəlcə hədəf fonla birləşdirin və alınan qeyri-şəffaf rəngi daxil edin.',
                ],
            ],
        ],
        'fr' => [
            'intro' => 'Mélangez les mêmes deux couleurs opaques en sRGB, OKLab et OKLCH pour comparer. Mélanger les canaux sRGB encodés diffère de l’interpolation des coordonnées OKLab. En OKLCH, la teinte suit l’arc le plus court.',
            'steps' => [
                0 => 'Choisissez deux couleurs dans les sélecteurs ou saisissez leurs codes HEX à côté.',
                1 => 'Réglez la proportion : 0 correspond à la première couleur seule, 100 à la seconde seule.',
                2 => 'Comparez les cartes sRGB, OKLab et OKLCH côte à côte et copiez le code HEX voulu.',
                3 => 'Modifiez le nombre d’étapes et cliquez sur une nuance pour copier son code HEX.',
                4 => 'Récupérez le bloc CSS : il contient les variables, l’appel équivalent à color-mix() et un dégradé OKLab.',
            ],
            'faq' => [
                0 => [
                    'q' => 'Pourquoi les résultats sRGB et OKLab diffèrent-ils autant ?',
                    'a' => 'Le code HEX stocke des canaux sRGB encodés. Leur milieu n’est pas forcément à mi-chemin en luminosité perçue. OKLab interpole une luminosité et des coordonnées conçues pour mieux suivre la perception : les deux rampes peuvent donc différer.',
                ],
                1 => [
                    'q' => 'Cela correspond-il au color-mix(in oklab, …) du navigateur ?',
                    'a' => 'L’outil interpole les couleurs opaques en OKLab, comme color-mix(in oklab, …). Le code HEX peut néanmoins différer à cause de l’arrondi et de l’adaptation au gamut. L’outil peut écrêter les canaux ou réduire la chroma si cette adaptation est activée.',
                ],
                2 => [
                    'q' => 'Faut-il toujours choisir OKLCH ?',
                    'a' => 'Non. OKLCH suit un trajet de teinte et peut sortir du gamut sRGB, notamment pour certaines paires saturées. Comparez avec OKLab et regardez l’indicateur de gamut avant de choisir.',
                ],
                3 => [
                    'q' => 'L’alpha et les couleurs semi-transparentes sont-ils pris en charge ?',
                    'a' => 'Non, seules les couleurs HEX opaques à 3 ou 6 chiffres sont acceptées. Pour imiter un calque translucide, composez-le d’abord sur son fond prévu puis saisissez la couleur opaque obtenue.',
                ],
            ],
        ],
        'ar' => [
            'intro' => 'امزج اللونين المعتمين نفسيهما في sRGB وOKLab وOKLCH وقارن النتائج. يختلف مزج قنوات sRGB المرمّزة عن استيفاء إحداثيّات OKLab. ويسلك وضع OKLCH المسار الأقصر بين درجات اللون.',
            'steps' => [
                0 => 'اختر لونين من المنتقيين أو اكتب رمز HEX لكلٍّ منهما في الحقل المجاور.',
                1 => 'حرّك منزلق النسبة: عند 0 يظهر اللون الأوّل وحده، وعند 100 يظهر الثاني وحده.',
                2 => 'قارن بطاقات sRGB وOKLab وOKLCH جنبًا إلى جنب، وانسخ رمز HEX الذي تحتاجه.',
                3 => 'غيّر عدد الخطوات وانقر على أيّ عيّنة في التدرّجات لنسخ رمز HEX الخاصّ بها.',
                4 => 'انسخ صندوق CSS؛ فهو يحتوي على المتغيّرات واستدعاء color-mix() المكافئ وتدرّج OKLab.',
            ],
            'faq' => [
                0 => [
                    'q' => 'لماذا تختلف نتائج sRGB وOKLab بهذا القدر؟',
                    'a' => 'يخزّن رمز HEX قنوات sRGB المرمّزة، ولا تكون نقطة المنتصف بينها بالضرورة في منتصف الإضاءة المُدرَكة. يستوفي OKLab الإضاءة والإحداثيات اللونية المصمّمة لتقارب الإدراك البصري، لذلك قد يختلف مظهر التدرّجين.',
                ],
                1 => [
                    'q' => 'هل يطابق هذا ناتج color-mix(in oklab, …) في المتصفّح؟',
                    'a' => 'تستخدم الأداة استيفاء OKLab للألوان المعتمة، كما في color-mix(in oklab, …). وقد يختلف رمز HEX المعروض بسبب التقريب أو مواءمة النطاق اللوني. تستطيع الأداة قصّ القنوات أو خفض شدّة اللون عند تفعيل المواءمة.',
                ],
                2 => [
                    'q' => 'هل ينبغي دائمًا اختيار OKLCH؟',
                    'a' => 'لا. يتّبع OKLCH مسارًا لدرجة اللون وقد ينتج لونًا خارج نطاق sRGB، خصوصًا مع بعض الأزواج المشبّعة. قارنه مع OKLab وافحص مؤشر النطاق قبل الاختيار.',
                ],
                3 => [
                    'q' => 'هل تُدعم قناة ألفا والألوان شبه الشفّافة؟',
                    'a' => 'لا، يقبل الإدخال ألوان HEX المعتمة من 3 أو 6 خانات فقط. ولمحاكاة طبقة شبه شفّافة، ادمجها أولًا مع الخلفية المقصودة ثم أدخل اللون المعتم الناتج.',
                ],
            ],
        ],
        'fa' => [
            'intro' => 'همان دو رنگ مات را در sRGB، ‏OKLab و OKLCH ترکیب و نتیجه‌ها را مقایسه کنید. ترکیب کانال‌های کدگذاری‌شدهٔ sRGB با میان‌یابی مختصات OKLab فرق دارد. OKLCH مسیر کوتاه‌تر بین فام‌ها را می‌گیرد.',
            'steps' => [
                'دو رنگ را با انتخابگر رنگ بردارید یا کد هگز آن‌ها را در کادر کناری بنویسید.',
                'لغزندهٔ سهم رنگ دوم را روی درصد دلخواه ببرید؛ صفر یعنی فقط رنگ اول و صد یعنی فقط رنگ دوم.',
                'سه کارت sRGB، OKLab و OKLCH را کنار هم مقایسه کنید و کد هگز هرکدام را با دکمهٔ کپی بردارید.',
                'تعداد پله‌ها را تغییر دهید و روی هر پله از نوارهای طیف بزنید تا کد هگزش کپی شود.',
                'کادر خروجی CSS را بردارید؛ متغیرها، معادل color-mix و گرادیان OKLab آماده‌اند.',
            ],
            'faq' => [
                ['q' => 'چرا نتیجهٔ sRGB و OKLab این‌قدر با هم فرق دارد؟', 'a' => 'کد HEX کانال‌های کدگذاری‌شدهٔ sRGB را ذخیره می‌کند؛ نقطهٔ میانی آن‌ها لزوماً از نظر ادراک به همان اندازه روشن نیست. OKLab روشنایی و مختصات رنگی نزدیک‌تر به ادراک را میان‌یابی می‌کند، پس دو طیف می‌توانند متفاوت دیده شوند.'],
                ['q' => 'خروجی این ابزار با color-mix(in oklab, …) مرورگر یکی است؟', 'a' => 'ابزار برای رنگ‌های مات مانند color-mix(in oklab, …) میان‌یابی OKLab انجام می‌دهد. HEX نمایشی به‌علت گردکردن یا نگاشت گستره می‌تواند با نتیجهٔ مرورگر فرق کند. ابزار می‌تواند کانال‌ها را برش دهد یا هنگام فعال‌بودن نگاشت گستره، رنگینی را کم کند.'],
                ['q' => 'پس همیشه باید OKLCH را انتخاب کرد؟', 'a' => 'نه. OKLCH مسیری میان فام‌ها طی می‌کند و به‌ویژه در بعضی جفت‌رنگ‌های پر‌اشباع ممکن است خارج از گسترهٔ sRGB نتیجه دهد. آن را با OKLab مقایسه کنید و نشانگر گستره را ببینید.'],
                ['q' => 'آلفا و رنگ‌های نیمه‌شفاف پشتیبانی می‌شوند؟', 'a' => 'نه. ورودی فقط رنگ HEX مات با 3 یا 6 رقم می‌پذیرد. برای ظاهر لایهٔ نیمه‌شفاف، ابتدا آن را روی پس‌زمینهٔ مورد نظر ترکیب کنید و رنگ ماتِ حاصل را وارد کنید.'],
            ],
        ],
        'en' => [
            'intro' => 'Mix the same two opaque colours in sRGB, OKLab and OKLCH and compare the results. Mixing encoded sRGB channels differs from interpolating OKLab coordinates. The OKLCH mode takes the shorter hue path.',
            'steps' => [
                'Pick two colours with the swatch pickers, or type their hex codes in the field next to each one.',
                'Drag the share slider to the percentage you want — 0 is pure first colour, 100 is pure second colour.',
                'Compare the sRGB, OKLab and OKLCH cards side by side and copy whichever hex you need.',
                "Change the step count and click any swatch in the ramps to copy that step's hex code.",
                'Take the CSS box: it holds the variables, the equivalent color-mix() call and an OKLab gradient.',
            ],
            'faq' => [
                ['q' => 'Why do the sRGB and OKLab results differ so much?', 'a' => 'A hex code stores encoded sRGB channels; their midpoint is not necessarily halfway in perceived lightness. OKLab interpolates lightness and colour coordinates designed to better follow visual perception, so the two ramps can look different.'],
                ['q' => "Does this match the browser's color-mix(in oklab, …)?", 'a' => 'The tool uses OKLab interpolation for opaque colours, as in color-mix(in oklab, …). The displayed hex may still differ from a browser result due to rounding and gamut mapping. This tool can clip channels or reduce chroma when gamut mapping is selected.'],
                ['q' => 'So should I always use OKLCH?', 'a' => 'No. OKLCH follows a hue path and can produce a colour outside the sRGB gamut, particularly for some saturated pairs. Compare it with OKLab and check the gamut indicator before choosing a result.'],
                ['q' => 'Are alpha and semi-transparent colours supported?', 'a' => 'No. The input accepts opaque 3- or 6-digit hex colours only. If you need the appearance of a translucent layer, first composite it over its intended background and enter the resulting opaque colour.'],
            ],
        ],
        'tr' => [
            'intro' => 'Aynı iki opak rengi sRGB, OKLab ve OKLCH\'de karıştırıp sonuçları karşılaştırın. Kodlanmış sRGB kanallarını karıştırmak OKLab koordinatlarını ara değerlemekten farklıdır. OKLCH modu kısa ton yolunu izler.',
            'steps' => [
                'İki rengi renk seçicilerden alın ya da yanlarındaki kutuya hex kodlarını yazın.',
                'İkinci rengin payı kaydırıcısını istediğiniz yüzdeye getirin; 0 sadece birinci rengi, 100 sadece ikinci rengi verir.',
                'sRGB, OKLab ve OKLCH kartlarını yan yana karşılaştırın ve istediğiniz hex kodunu kopyalayın.',
                'Basamak sayısını değiştirin ve rampalardaki herhangi bir kareye tıklayarak o basamağın hex kodunu kopyalayın.',
                'CSS kutusunu alın: değişkenler, eşdeğer color-mix() çağrısı ve bir OKLab gradyanı hazır.',
            ],
            'faq' => [
                ['q' => 'sRGB ile OKLab sonuçları neden bu kadar farklı?', 'a' => 'Onaltılı kod, kodlanmış sRGB kanallarını saklar; bunların ortası algılanan açıklığın ortası olmak zorunda değildir. OKLab görsel algıyı daha iyi izlemek için tasarlanmış açıklık ve renk koordinatlarını ara değerlendirir; bu yüzden geçişler farklı görünebilir.'],
                ['q' => 'Sonuç tarayıcının color-mix(in oklab, …) çıktısıyla aynı mı?', 'a' => 'Araç opak renklerde color-mix(in oklab, …) gibi OKLab ara değerleme kullanır. Yuvarlama ve renk gamı eşlemesi nedeniyle gösterilen onaltılı kod tarayıcıdan farklı olabilir. Araç kanalları kırpabilir veya gam eşleme seçilince kromayı azaltabilir.'],
                ['q' => 'Yani her zaman OKLCH mi seçmeliyim?', 'a' => 'Hayır. OKLCH ton yolunu izler ve özellikle bazı doygun çiftlerde sRGB gamının dışında renk üretebilir. Sonucu seçmeden önce OKLab ile karşılaştırın ve gam göstergesine bakın.'],
                ['q' => 'Alfa kanalı ve yarı saydam renkler destekleniyor mu?', 'a' => 'Hayır. Girdi yalnız 3 veya 6 basamaklı opak onaltılı renkleri kabul eder. Yarı saydam bir katmanın görünümü için önce onu hedef arka plan üzerinde birleştirin, çıkan opak rengi girin.'],
            ],
        ],
    ],

    'glassmorphism' => [
        'ru' => [
            'intro' => 'backdrop-filter применяется к тому, что находится за карточкой. Сделайте заливку прозрачной или полупрозрачной, чтобы эффект стал виден. Генератор сочетает размытие, насыщенность и яркость с оттенком, границей, тенями и необязательным запасным стилем.',
            'steps' => [
                0 => 'Чтобы увидеть эффект, выберите одну из пяти цветных подложек. На полосатой легче всего оценить размытие.',
                1 => 'Задайте размытие, непрозрачность слоя, оттенок, насыщенность и яркость. Карточка обновляется сразу.',
                2 => 'Настройте толщину и цвет границы, скругление, тень и внутренний блик либо начните с одного из пяти готовых вариантов.',
                3 => 'Для старых браузеров включите запасной стиль: проверка поддержки подставит более непрозрачный фон.',
                4 => 'Введите имя класса в поле селектора и скопируйте готовый CSS.',
            ],
            'faq' => [
                0 => [
                    'q' => 'Почему эффект стекла не виден?',
                    'a' => 'Проверьте, не перекрывает ли эффект непрозрачная заливка и не слишком ли однороден фон: на нём размытие почти незаметно. Родительский элемент, задающий границу фона, также может ограничить область для фильтра.',
                ],
                1 => [
                    'q' => 'Нужен ли ещё префикс -webkit-?',
                    'a' => 'Префикс помогает старым версиям Safari. Если они вам нужны, оставьте префиксную запись перед стандартной backdrop-filter и проверьте запасной стиль в целевых браузерах.',
                ],
                2 => [
                    'q' => 'Снижает ли backdrop-filter производительность?',
                    'a' => 'Может снизить. Фильтрация больших или часто меняющихся областей повышает стоимость отрисовки. Начните с небольшой зоны и замерьте прокрутку и анимацию на целевых устройствах.',
                ],
                3 => [
                    'q' => 'Гарантирует ли полученный CSS читаемый текст?',
                    'a' => 'Нет. Контраст текста не измеряется. Проверьте самые светлые и тёмные участки за карточкой. Для читаемого контраста измените непрозрачность или добавьте сплошную подложку под текст.',
                ],
            ],
        ],
        'az' => [
            'intro' => 'backdrop-filter kartın arxasındakı məzmuna təsir edir. Nəticəni görmək üçün şəffaf və ya yarı şəffaf doldurma seçin. Alət bulanıqlığı, doymanı və parlaqlığı rəng tonu, kənarlıq, kölgələr və istəyə bağlı ehtiyat görünüşlə birləşdirir.',
            'steps' => [
                0 => 'Effekti görmək üçün yuxarıdakı beş rəngli fondan birini seçin. Zolaqlı fon bulanıqlıq radiusunu qiymətləndirməyi asanlaşdırır.',
                1 => 'Sürgülərlə bulanıqlığı, qatın qeyri-şəffaflığını, rəng tonunu, doymanı və parlaqlığı ayarlayın; kart dərhal yenilənir.',
                2 => 'Kənarlıq eni və rəngini, künc radiusunu, düşən kölgəni və daxili parıltını tənzimləyin, ya da beş hazır seçimdən biri ilə başlayın.',
                3 => 'Köhnə brauzerlər üçün ehtiyat görünüşü işə salın. CSS dəstək yoxlaması daha az şəffaf fon blocku əlavə edəcək.',
                4 => 'Seçici sahəsində öz sinif adınızı yazın və hazır CSS-i kopyalayın.',
            ],
            'faq' => [
                0 => [
                    'q' => 'Şüşə effekti niyə görünmür?',
                    'a' => 'Kartın doldurması qeyri-şəffafdırsa və ya arxa fon düzdürsə, bulanıqlıq bilinməyə bilər. Arxa fon kökü yaradan ana element də kartın nümunə götürə bildiyi sahəni məhdudlaşdıra bilər.',
                ],
                1 => [
                    'q' => '-webkit- prefiksi hələ lazımdırmı?',
                    'a' => 'Prefiksli yazılış köhnə Safari versiyalarına kömək edir. Köhnə dəstək lazımdırsa, onu standart backdrop-filter-dən əvvəl saxlayın və ehtiyat görünüşü hədəf brauzerlərdə yoxlayın.',
                ],
                2 => [
                    'q' => 'backdrop-filter performansa mənfi təsir edirmi?',
                    'a' => 'Təsir edə bilər. Böyük və ya tez-tez dəyişən sahəni filtrləmək daha çox render yükü yarada bilər. Kiçik sahədən başlayıb hədəf cihazlarda sürüşdürmə və animasiyanı ölçün.',
                ],
                3 => [
                    'q' => 'Yaradılan CSS istifadə olunan mətnin oxunaqlığına zəmanət verirmi?',
                    'a' => 'Xeyr. Alət mətn kontrastını ölçmür. Kartın görünəcəyi ən açıq və ən tünd fonlarda sınayın. Oxunaqlıq üçün lazım gələrsə qeyri-şəffaflığı dəyişin və ya mətnə düz rəngli fon verin.',
                ],
            ],
        ],
        'fr' => [
            'intro' => 'backdrop-filter agit sur ce qui se trouve derrière la carte. Utilisez un fond transparent ou translucide pour voir l’effet. Le générateur combine le flou, la saturation et la luminosité avec une teinte, une bordure, des ombres et un style de repli facultatif.',
            'steps' => [
                0 => 'Choisissez l’un des cinq fonds colorés pour voir l’effet ; les rayures aident à juger le rayon du flou.',
                1 => 'Réglez le flou, l’opacité de la couche, la teinte, la saturation et la luminosité. La carte se met à jour aussitôt.',
                2 => 'Ajustez l’épaisseur et la couleur de la bordure, l’arrondi, l’ombre portée et le reflet interne, ou partez de l’un des cinq préréglages.',
                3 => 'Pour prévoir les anciens navigateurs, activez le repli : un test de prise en charge appliquera un fond plus opaque.',
                4 => 'Saisissez votre nom de classe dans le champ du sélecteur et copiez le CSS final.',
            ],
            'faq' => [
                0 => [
                    'q' => 'Pourquoi mon effet de verre ne se voit-il pas ?',
                    'a' => 'Vérifiez que le fond de la carte n’est pas opaque et que ce qui se trouve derrière n’est pas un aplat : le flou y est peu visible. Un ancêtre délimitant l’arrière-plan peut aussi restreindre la zone échantillonnée.',
                ],
                1 => [
                    'q' => 'Le préfixe -webkit- est-il encore nécessaire ?',
                    'a' => 'La déclaration préfixée aide les anciennes versions de Safari. Si vous les ciblez, gardez-la avant backdrop-filter et testez le style de repli dans vos navigateurs cibles.',
                ],
                2 => [
                    'q' => 'backdrop-filter nuit-il aux performances ?',
                    'a' => 'Cela peut arriver. Filtrer une zone grande ou changeant souvent augmente parfois le coût du rendu. Commencez sur une petite surface et mesurez le défilement et les animations sur les appareils visés.',
                ],
                3 => [
                    'q' => 'Le CSS généré garantit-il un texte lisible ?',
                    'a' => 'Non. L’outil ne mesure pas le contraste du texte. Testez les fonds les plus clairs et les plus sombres derrière la carte. Ajustez l’opacité ou utilisez un fond uni pour le texte si nécessaire.',
                ],
            ],
        ],
        'ar' => [
            'intro' => 'يؤثّر backdrop-filter على ما وراء البطاقة. اختر تعبئة شفّافة أو شبه شفّافة لإظهار التأثير. تجمع الأداة التمويه والتشبّع والسطوع مع الصبغة والحدود والظلال وبديل اختياري.',
            'steps' => [
                0 => 'اختر واحدة من الخلفيّات الملوّنة الخمس حتى يظهر التأثير. وتساعد الخطوط في تقدير شعاع التمويه.',
                1 => 'اضبط التمويه وعتامة الطبقة والصبغة والتشبّع والسطوع بالمنازلِق؛ تتحدّث البطاقة التجريبيّة فورًا.',
                2 => 'اضبط سُمك الحدود ولونها وتدوير الزوايا والظلّ الخارجي واللمعة الداخلية، أو ابدأ بأحد الإعدادات الخمسة الجاهزة.',
                3 => 'للمتصفّحات القديمة، فعّل خيار البديل لإضافة فحص دعم يستخدم خلفيّة أعلى عتامةً.',
                4 => 'اكتب اسم الفئة في حقل المحدِّد، ثمّ انسخ CSS النهائي.',
            ],
            'faq' => [
                0 => [
                    'q' => 'لماذا لا يظهر تأثير الزجاج؟',
                    'a' => 'تحقّق من أنّ تعبئة البطاقة ليست معتمة وأن ما وراءها ليس لونًا موحّدًا لا يُظهر التمويه. وقد يحدّ عنصرٌ أب ينشئ جذرًا للخلفيّة مما تستطيع البطاقة أخذ عيّنته.',
                ],
                1 => [
                    'q' => 'هل ما زالت البادئة -webkit- ضروريّة؟',
                    'a' => 'يساعد التصريح ذو البادئة إصدارات Safari القديمة. إن احتجت إلى دعمها، فأبقِه قبل تصريح backdrop-filter القياسي واختبر البديل في المتصفّحات المستهدفة.',
                ],
                2 => [
                    'q' => 'هل يؤثّر backdrop-filter سلبًا على الأداء؟',
                    'a' => 'قد يؤثّر. يمكن أن ترفع تصفية مناطق كبيرة أو متغيّرة كثيرًا تكلفة الرسم. ابدأ بمساحة صغيرة وقِس التمرير والحركة على الأجهزة التي تريد دعمها.',
                ],
                3 => [
                    'q' => 'هل يضمن CSS الناتج سهولة قراءة النصّ؟',
                    'a' => 'لا. لا تقيس الأداة تباين النصّ. اختبر أشد الخلفيات سطوعًا وأشدّها قتامةً خلف البطاقة. اضبط العتامة أو استخدم خلفيّة موحّدة للنصّ عند الحاجة إلى تباين مقروء.',
                ],
            ],
        ],
        'fa' => [
            'intro' => 'backdrop-filter اثر را روی محتوای پشت کارت اعمال می‌کند. برای دیدن اثر، پرشدگی شفاف یا نیمه‌شفاف انتخاب کنید. ابزار تاری، اشباع و روشنایی را با رنگ لایه، حاشیه، سایه‌ها و حالت جایگزین اختیاری ترکیب می‌کند.',
            'steps' => [
                'یکی از پنج پس‌زمینه‌ی رنگی بالای صفحه را انتخاب کنید تا افکت واقعاً دیده شود؛ گزینه‌ی راه‌راه برای سنجیدن دقیق میزان تاری بهترین است.',
                'تاری، شفافیت لایه، رنگ لایه، اشباع و روشنایی را با اسلایدرها تنظیم کنید؛ کارت نمونه بلافاصله تغییر می‌کند.',
                'ضخامت و رنگ خط دور، گردی گوشه، سایه‌ی بیرونی و خط نور داخلی را تنظیم کنید یا از یکی از پنج پیش‌تنظیم آماده شروع کنید.',
                'اگر پشتیبانی از مرورگرهای قدیمی برایتان مهم است، تیک بلوک جایگزین را بزنید تا شرط پشتیبانی با پس‌زمینه‌ی کدرتر به خروجی اضافه شود.',
                'نام کلاس دلخواه را در فیلد سلکتور بنویسید و CSS نهایی را کپی کنید.',
            ],
            'faq' => [
                ['q' => 'چرا افکت شیشه‌ای من در پروژه هیچ اثری ندارد؟', 'a' => 'بررسی کنید پرشدگی کارت مات نباشد یا پشت آن فقط رنگ یکدست نباشد که تاری در آن معلوم نشود. عنصری بالاتر که ریشهٔ پس‌زمینه می‌سازد نیز می‌تواند محدودهٔ دریافت کارت را محدود کند.'],
                ['q' => 'پیشوند -webkit- هنوز لازم است؟', 'a' => 'اعلان پیشونددار به نسخه‌های قدیمی Safari کمک می‌کند. اگر پشتیبانی قدیمی لازم است، آن را پیش از backdrop-filter استاندارد بگذارید و حالت جایگزین را در مرورگرهای هدف امتحان کنید.'],
                ['q' => 'این افکت روی کارایی سایت اثر می‌گذارد؟', 'a' => 'ممکن است. فیلترِ ناحیهٔ بزرگ یا پرتغییر می‌تواند هزینهٔ رندر را بالا ببرد. با ناحیهٔ کوچک شروع کنید و اسکرول و انیمیشن را روی دستگاه‌های هدف بسنجید.'],
                ['q' => 'خروجی این ابزار خوانایی متن را تضمین می‌کند؟', 'a' => 'نه. ابزار کنتراست متن را نمی‌سنجد. روشن‌ترین و تیره‌ترین زمینهٔ پشت کارت را بررسی کنید. در صورت نیاز کدری را تغییر دهید یا پس‌زمینهٔ یکدست برای متن بگذارید تا کنتراست مناسب شود.'],
            ],
        ],
        'en' => [
            'intro' => 'backdrop-filter applies effects to what is behind the card. Use a transparent or translucent fill to let the result show through. The generator combines blur, saturation and brightness, with tint, border, shadows and an optional fallback.',
            'steps' => [
                'Pick one of the five colourful backdrops at the top so the effect is actually visible; the stripes backdrop makes the exact blur radius easy to judge.',
                'Set blur, layer opacity, tint colour, saturation and brightness with the sliders; the sample card updates instantly.',
                'Tune the border width and colour, corner radius, drop shadow and inner highlight, or start from one of the five presets.',
                'If you need older browsers to degrade gracefully, tick the fallback option to append a feature-query block with a more opaque background.',
                'Type your own class name in the selector field and copy the finished CSS.',
            ],
            'faq' => [
                ['q' => 'Why does my glass effect do nothing?', 'a' => 'Check whether the card has an opaque fill or a flat backdrop that gives blur little to show. An ancestor that creates a backdrop root can also limit what the card is able to sample.'],
                ['q' => 'Is the -webkit- prefix still needed?', 'a' => 'The prefixed declaration helps older Safari versions. Keep it before the standard backdrop-filter declaration if you need older support, and test the fallback in browsers you target.'],
                ['q' => 'Does backdrop-filter hurt performance?', 'a' => 'It can. Filtering large or frequently changing regions may increase rendering cost. Start with a small area and measure scrolling and animation on the devices you need to support.'],
                ['q' => 'Does the generated CSS guarantee readable text?', 'a' => 'No. This tool does not measure text contrast. Test the lightest and darkest backdrops where the card will appear. Adjust the opacity or use a solid text background if needed for readable contrast.'],
            ],
        ],
        'tr' => [
            'intro' => 'backdrop-filter kartın arkasındaki içeriğe efekt uygular. Sonucun görünmesi için saydam veya yarı saydam dolgu kullanın. Araç bulanıklık, doygunluk ve parlaklığı renk tonu, kenarlık, gölgeler ve isteğe bağlı yedek görünümle birleştirir.',
            'steps' => [
                'Efektin gerçekten görünmesi için üstteki beş renkli arka plandan birini seçin; çizgili arka plan bulanıklık yarıçapını ölçmek için en uygunudur.',
                'Bulanıklık, katman opaklığı, renk tonu, doygunluk ve parlaklığı kaydırıcılarla ayarlayın; örnek kart anında güncellenir.',
                'Kenarlık kalınlığı ve rengini, köşe yarıçapını, dış gölgeyi ve iç parlamayı ayarlayın veya beş hazır ayardan biriyle başlayın.',
                'Eski tarayıcıların düzgün davranması gerekiyorsa yedek seçeneğini işaretleyin; çıktıya daha opak bir arka planla bir özellik sorgusu bloku eklenir.',
                'Seçici alanına kendi sınıf adınızı yazın ve hazır CSS kodunu kopyalayın.',
            ],
            'faq' => [
                ['q' => 'Cam efektim neden hiçbir şey yapmıyor?', 'a' => 'Kartın opak dolgusunu veya bulanıklığın belli olmadığı düz arka planı kontrol edin. Arka plan kökü oluşturan bir üst öğe kartın örnekleyebileceği alanı da sınırlayabilir.'],
                ['q' => '-webkit- öneki hâlâ gerekli mi?', 'a' => 'Önekli tanım eski Safari sürümlerine yardımcı olur. Eski desteğe ihtiyacınız varsa standart backdrop-filter tanımından önce bırakın ve yedeği hedef tarayıcılarda test edin.'],
                ['q' => 'backdrop-filter performansı düşürür mü?', 'a' => 'Etkileyebilir. Büyük veya sık değişen bölgeleri filtrelemek çizim yükünü artırabilir. Küçük bir alanla başlayın, kaydırma ve animasyonu hedef cihazlarda ölçün.'],
                ['q' => 'Üretilen CSS metnin okunabilirliğini garanti eder mi?', 'a' => 'Hayır. Araç metin kontrastını ölçmez. Kartın görüneceği en açık ve en koyu arka planları test edin. Okunabilir kontrast için gerekirse opaklığı ayarlayın veya düz metin arka planı kullanın.'],
            ],
        ],
    ],

    'html-minifier' => [
        'ru' => [
            'intro' => 'Пробелы между строчными элементами могут разделять слова. Этот минификатор работает в браузере: он сохраняет типичные разделители, сокращает пробелы по правилам, основанным на HTML, и не трогает содержимое pre, textarea, script и style. Он не анализирует ваш CSS.',
            'steps' => [
                0 => 'Вставьте HTML или нажмите «Пример», чтобы загрузить тестовый фрагмент.',
                1 => 'Настройте удаление комментариев, сокращение пробелов и удаление избыточных атрибутов под задачу.',
                2 => 'Для более короткого результата включите снятие кавычек у подходящих значений атрибутов.',
                3 => 'Посмотрите исходный размер, размер минифицированного кода и процент сокращения в карточках.',
                4 => 'Скопируйте результат и включите его в сборку.',
            ],
            'faq' => [
                0 => [
                    'q' => 'Может ли минификация нарушить вёрстку?',
                    'a' => 'Да, если CSS делает пробелы значимыми или меняет тип отображения элемента. Инструмент применяет осторожные правила HTML и оставляет разделитель между обычными строчными элементами. Проверьте страницы с особыми пробелами или нестандартной раскладкой.',
                ],
                1 => [
                    'q' => 'Сокращает ли он JavaScript и CSS внутри тегов script и style?',
                    'a' => 'Нет. Содержимое pre, textarea, script и style переносится без изменений. Для JavaScript и CSS нужны свои парсеры, и смешивать их с HTML-минификатором рискованно. Строка состояния показывает число сохранённых блоков.',
                ],
                2 => [
                    'q' => 'Почему файл уменьшился всего на несколько процентов?',
                    'a' => 'Экономия зависит от исходника, особенно от отступов и необязательных комментариев. gzip и Brotli уже хорошо сжимают повторяющиеся пробелы, поэтому размер передаваемых данных может сократиться меньше, чем показано здесь для несжатых байтов.',
                ],
                3 => [
                    'q' => 'Какие известные ограничения есть у инструмента?',
                    'a' => 'При удалении лишних атрибутов у input может исчезнуть type=text: для HTML это значение по умолчанию. Отключите опцию, если CSS или JavaScript зависят от input[type=text]. Лимит ввода — 2 миллиона символов; содержимое pre остаётся как есть.',
                ],
            ],
        ],
        'az' => [
            'intro' => 'Sətirdaxili elementlərin arasındakı boşluq sözləri ayıra bilər. Brauzerdə çalışan bu alət yayğın sətirdaxili araları qoruyur, boşluqları təxmini HTML qaydalarına görə azaldır, pre, textarea, script və style bloklarının məzmununa toxunmur. CSS kodunuz yoxlanılmır.',
            'steps' => [
                0 => 'HTML kodunu yapışdırın və ya sınaq nümunəsi üçün «Nümunə» düyməsini basın.',
                1 => 'Şərhləri silmək, boşluqları daraltmaq və artıq atributları çıxarmaq seçimlərini layihəyə uyğun tənzimləyin.',
                2 => 'Daha qısa nəticə üçün uyğun atribut dəyərlərində dırnaqları silmə seçimini aktiv edin.',
                3 => 'Kartlarda ilkin ölçüyə, yığcamlaşdırılmış ölçüyə və azalma faizinə baxın.',
                4 => 'Nəticəni kopyalayıb layihənizin yığımına əlavə edin.',
            ],
            'faq' => [
                0 => [
                    'q' => 'Bu alət səhifə düzənini poza bilərmi?',
                    'a' => 'Bəli, CSS boşluğu mənalı edir və ya elementin görünüş növünü dəyişirsə, düzənə təsir edə bilər. Alət ehtiyatlı HTML qaydaları tətbiq edir və tipik sətirdaxili elementlər arasındakı ayırıcını saxlayır. Xüsusi boşluqdan və fərqli düzəndən asılı səhifələri yoxlayın.',
                ],
                1 => [
                    'q' => 'script və style teqlərindəki JavaScript və CSS də yığcamlaşdırılırmı?',
                    'a' => 'Xeyr. pre, textarea, script və style məzmunu olduğu kimi saxlanılır. JavaScript və CSS üçün ayrıca ayrışdırıcı lazımdır; HTML alətinə qatmaq yığımda xəta yarada bilər. Vəziyyət sətri qorunan blokların sayını göstərir.',
                ],
                2 => [
                    'q' => 'Faylım niyə cəmi bir neçə faiz kiçildi?',
                    'a' => 'Qənaət girişdən, xüsusən girintilərdən və istəyə bağlı şərhlərdən asılıdır. gzip və Brotli təkrarlanan boşluqları onsuz da yaxşı sıxır; ötürülən ölçüdəki fərq burada görünən xam bayt qənaətindən az ola bilər.',
                ],
                3 => [
                    'q' => 'Alətin məlum məhdudiyyətləri nələrdir?',
                    'a' => 'Artıq atributlar yığışdırılarkən type=text input elementindən silinə bilər, çünki HTML-də bu standart dəyərdir. CSS və ya JavaScript input[type=text] seçicisinə bağlıdırsa, seçimi söndürün. Girdi həddi 2 milyon simvoldur; pre məzmunu saxlanır.',
                ],
            ],
        ],
        'fr' => [
            'intro' => 'Un espace entre éléments en ligne peut séparer des mots. Ce minificateur local conserve les séparations courantes, réduit les espaces d’après des règles approximatives du HTML et préserve le contenu de pre, textarea, script et style. Il n’analyse pas votre CSS.',
            'steps' => [
                0 => 'Collez le HTML ou cliquez sur « Exemple » pour charger un extrait de test.',
                1 => 'Réglez la suppression des commentaires, la réduction des espaces et le retrait des attributs redondants selon le projet.',
                2 => 'Pour raccourcir la sortie, activez le retrait des guillemets des valeurs qui n’en ont pas besoin.',
                3 => 'Consultez la taille d’origine, la taille minifiée et le pourcentage de réduction dans les indicateurs.',
                4 => 'Copiez le résultat et intégrez-le à votre compilation.',
            ],
            'faq' => [
                0 => [
                    'q' => 'La minification peut-elle casser la mise en page ?',
                    'a' => 'Oui, si votre CSS donne un sens aux espaces ou change le mode d’affichage d’un élément. L’outil applique des règles HTML prudentes et laisse un séparateur entre les éléments en ligne courants. Testez les pages dont les espaces ou la mise en page sont particuliers.',
                ],
                1 => [
                    'q' => 'Le JavaScript et le CSS des balises script et style sont-ils aussi minifiés ?',
                    'a' => 'Non. Le contenu de pre, textarea, script et style est conservé à l’identique. JavaScript et CSS demandent leurs propres analyseurs ; les mélanger à un minificateur HTML fragilise la compilation. La ligne d’état indique le nombre de blocs protégés.',
                ],
                2 => [
                    'q' => 'Pourquoi mon fichier n’a-t-il diminué que de quelques pour cent ?',
                    'a' => 'Le gain dépend de l’entrée, notamment des retraits et des commentaires facultatifs. gzip et Brotli compressent déjà bien les espaces répétés ; la baisse de taille transférée peut donc être inférieure au gain en octets bruts affiché ici.',
                ],
                3 => [
                    'q' => 'Quelles sont les limites connues ?',
                    'a' => 'Lorsque les attributs redondants sont retirés, type=text peut disparaître d’un input : c’est la valeur HTML par défaut. Désactivez l’option si votre CSS ou votre JavaScript dépend de input[type=text]. La limite est de 2 millions de caractères ; le contenu de pre est conservé.',
                ],
            ],
        ],
        'ar' => [
            'intro' => 'قد يفصل الفراغ بين العناصر المضمَّنة كلماتٍ عن بعضها. تعمل أداة التصغير داخل المتصفّح، فتحافظ على الفواصل المضمَّنة الشائعة وتختصر الفراغات بقواعد HTML تقريبية وتحفظ محتوى pre وtextarea وscript وstyle. ولا تفحص CSS الخاص بك.',
            'steps' => [
                0 => 'الصق HTML في حقل الإدخال أو اضغط «مثال» لتحميل مقتطف تجريبي.',
                1 => 'اضبط خيارات حذف التعليقات وتقليص الفراغات وحذف السمات الزائدة حسب مشروعك.',
                2 => 'فعّل إزالة علامات الاقتباس من قيم السمات التي لا تحتاج إليها إذا أردت ناتجًا أقصر.',
                3 => 'اطّلع في بطاقات الإحصاءات على الحجم الأصلي والحجم المصغّر ونسبة التخفيض.',
                4 => 'انسخ الناتج وأدرجه في عملية بناء مشروعك.',
            ],
            'faq' => [
                0 => [
                    'q' => 'هل يمكن أن يؤثر التصغير في تخطيط الصفحة؟',
                    'a' => 'نعم، إذا أعطى CSS للفراغات أثرًا على العرض أو غيّر طريقة عرض عنصر. تطبّق الأداة قواعد HTML متحفّظة وتترك فاصلًا بين العناصر المضمَّنة الشائعة. اختبر الصفحات التي تعتمد على فراغات خاصة أو تخطيطات مخصّصة.',
                ],
                1 => [
                    'q' => 'هل تُصغّر الأداة JavaScript وCSS داخل وسوم script وstyle؟',
                    'a' => 'لا، هذا مقصود. يُحفظ محتوى pre وtextarea وscript وstyle دون تعديل. يتطلّب تصغير JavaScript وCSS محلّلًا خاصًّا، وقد يؤدّي دمجه في أداة HTML إلى أخطاء في البناء. يبيّن سطر الحالة عدد الكتل التي بقيت محفوظة.',
                ],
                2 => [
                    'q' => 'لماذا تقلّص ملفّي بضع نقاط مئوية فقط؟',
                    'a' => 'يعتمد الوفر على الإدخال، ولا سيّما المسافات البادئة والتعليقات الاختيارية. يضغط gzip وBrotli الفراغات المتكرّرة بكفاءة أصلًا؛ لذا قد يكون انخفاض حجم النقل أقل من وفر البايتات الخام المعروض هنا.',
                ],
                3 => [
                    'q' => 'ما القيود المعروفة؟',
                    'a' => 'قد يُزال type=text من عناصر input عند حذف السمات الزائدة، فهو القيمة الافتراضية في HTML. عطّل الخيار إذا كان CSS أو JavaScript يعتمد على input[type=text]. الحدّ 2 مليون محرف في الإدخال، ويُحفظ محتوى pre.',
                ],
            ],
        ],
        'fa' => [
            'intro' => 'فاصلهٔ میان عناصر درون‌خطی می‌تواند کلمه‌ها را از هم جدا کند. ابزار فشرده‌سازی در خود مرورگر، فاصله‌های معمول درون‌خطی را حفظ می‌کند، فاصله‌های دیگر را با قواعد تقریبی HTML کاهش می‌دهد و محتوای pre، textarea، script و style را دست‌نخورده می‌گذارد. CSS شما را تحلیل نمی‌کند.',
            'steps' => [
                'کد HTML را در کادر ورودی بچسبانید یا دکمهٔ نمونه را بزنید.',
                'تیک حذف کامنت‌ها، فشرده‌سازی فاصله‌ها و حذف ویژگی‌های زائد را مطابق نیاز پروژه تنظیم کنید.',
                'برای خروجی کوتاه‌تر، گزینهٔ حذف کوتیشن‌های غیرضروری را هم فعال کنید.',
                'حجم اولیه، حجم فشرده و درصد کاهش را در کارت‌های آمار بررسی کنید.',
                'خروجی را با دکمهٔ کپی بردارید و در پروژه جایگزین کنید.',
            ],
            'faq' => [
                ['q' => 'آیا این ابزار ممکن است ظاهر صفحه را خراب کند؟', 'a' => 'بله. اگر CSS فاصله را معنی‌دار کرده باشد یا نمایش عنصر را عوض کند، نتیجه ممکن است بر چیدمان اثر بگذارد. ابزار قواعد محتاطانهٔ HTML به کار می‌برد و جداکنندهٔ عناصر رایج درون‌خطی را نگه می‌دارد. صفحه‌های وابسته به فاصله یا چیدمان سفارشی را آزمایش کنید.'],
                ['q' => 'آیا کد داخل script و style هم فشرده می‌شود؟', 'a' => 'نه، و این عمدی است. محتوای pre، textarea، script و style بایت‌به‌بایت کپی می‌شود. فشرده‌سازی جاوااسکریپت و CSS به پارسر جداگانهٔ خودش نیاز دارد و مخلوط‌کردن آن با مینیفای HTML یکی از رایج‌ترین منابع باگ است. تعداد بلوک‌های محافظت‌شده کنار نوار وضعیت نمایش داده می‌شود.'],
                ['q' => 'چرا درصد کاهش من پایین است؟', 'a' => 'صرفه‌جویی به ورودی، به‌ویژه تورفتگی و توضیحات اختیاری، بستگی دارد. gzip یا Brotli فاصله‌های تکراری را خوب فشرده می‌کنند؛ بنابراین کاهش حجم انتقال ممکن است کمتر از صرفه‌جویی بایت خامِ گزارش‌شده باشد.'],
                ['q' => 'محدودیت شناخته‌شدهٔ این ابزار چیست؟', 'a' => 'با حذف ویژگی‌های تکراری، ممکن است type=text از input برداشته شود چون پیش‌فرض HTML است. اگر CSS یا JavaScript به input[type=text] وابسته است، این گزینه را خاموش کنید. سقف ورودی 2 میلیون نویسه است و محتوای pre حفظ می‌شود.'],
            ],
        ],
        'en' => [
            'intro' => 'Whitespace between inline elements can separate words. This browser-only minifier keeps common inline boundaries, removes or collapses spacing using HTML heuristics, and preserves the contents of pre, textarea, script and style blocks. It does not inspect your CSS.',
            'steps' => [
                'Paste your HTML into the input box, or press Sample to load a test snippet.',
                'Toggle remove comments, collapse whitespace and strip redundant attributes to suit the project.',
                'Enable unquote safe attribute values when you want a shorter output.',
                'Read the original size, minified size and reduction percentage in the stat cards.',
                'Copy the result and drop it into your build.',
            ],
            'faq' => [
                ['q' => 'Can this break my page layout?', 'a' => 'Yes, changes can affect a layout if your CSS makes whitespace significant or changes how an element displays. The tool applies conservative HTML rules and keeps a separator between common inline elements. Test pages that rely on special whitespace or custom layouts.'],
                ['q' => 'Does it minify the JavaScript and CSS inside script and style tags?', 'a' => 'No, deliberately. The contents of pre, textarea, script and style are copied byte-for-byte. Minifying JS or CSS needs its own parser, and folding that into an HTML minifier is a classic source of broken builds. The status line reports how many protected blocks were kept.'],
                ['q' => 'Why did my file only shrink a few percent?', 'a' => 'Savings depend on the input, especially its indentation and optional comments. gzip or Brotli already compress repeated whitespace well, so the difference in transfer size may be smaller than the raw-byte saving shown here.'],
                ['q' => 'What are the known limitations?', 'a' => 'With redundant attributes removed, type=text can be dropped from input elements because it is the HTML default. Turn that option off if your CSS or JavaScript depends on input[type=text]. The limit is 2 million input characters, and content inside pre is retained.'],
            ],
        ],
        'tr' => [
            'intro' => 'Satır içi öğeler arasındaki boşluk kelimeleri ayırabilir. Tarayıcıda çalışan küçültücü yaygın satır içi ayrımları korur, boşlukları HTML sezgilerine göre siler veya daraltır, pre, textarea, script ve style içeriklerine dokunmaz. CSS\'inizi incelemez.',
            'steps' => [
                'HTML kodunuzu giris kutusuna yapistirin veya Ornek dugmesine basin.',
                'Yorumlari kaldir, bosluklari daralt ve gereksiz ozellikleri sil seceneklerini projenize gore ayarlayin.',
                'Daha kisa bir cikti icin guvenli tirnaklari kaldir secenegini de isaretleyin.',
                'Ozgun boyut, kucultulmus boyut ve azalma yuzdesini istatistik kartlarindan okuyun.',
                'Sonucu kopyala dugmesiyle alip projenize yerlestirin.',
            ],
            'faq' => [
                ['q' => 'Bu arac sayfamin gorunumunu bozabilir mi?', 'a' => 'Evet. CSS boşlukları anlamlı hâle getiriyor veya bir öğenin görüntülenme biçimini değiştiriyorsa düzen etkilenebilir. Araç muhafazakâr HTML kuralları uygular ve yaygın satır içi öğeler arasındaki ayırıcıyı korur. Özel boşluğa veya düzene bağlı sayfaları test edin.'],
                ['q' => 'script ve style icindeki JavaScript ve CSS de kucultuluyor mu?', 'a' => 'Hayir, bilerek. pre, textarea, script ve style icerikleri bayt bayt kopyalanir. JavaScript veya CSS kucultmek ayri bir cozumleyici ister ve bunu HTML kucultmeyle karistirmak klasik bir hata kaynagidir. Durum satiri kac korumali blok birakildigini bildirir.'],
                ['q' => 'Dosyam neden sadece birkac yuzde kuculdu?', 'a' => 'Kazanç, girdiye; özellikle de girinti ve isteğe bağlı yorumlara bağlıdır. gzip veya Brotli yinelenen boşlukları zaten iyi sıkıştırır; aktarımdaki fark burada görülen ham bayt kazancından küçük olabilir.'],
                ['q' => 'Bilinen sinirlari neler?', 'a' => 'Gereksiz nitelikler kaldırıldığında type=text, HTML varsayılanı olduğu için input öğelerinden silinebilir. CSS veya JavaScript input[type=text] seçicisine bağlıysa bu seçeneği kapatın. Sınır 2 milyon girdi karakteridir ve pre içeriği korunur.'],
            ],
        ],
    ],

    'image-color-picker' => [
        'ru' => [
            'intro' => 'Браузер рисует изображение на Canvas и считывает каждый пиксель непосредственно из его памяти, поэтому файл не покидает устройство. Сжатие JPEG немного меняет соседние цвета: образец из снимка экрана JPEG может на несколько единиц отличаться от исходного макета. Для точных кодов используйте PNG или другой экспорт без потерь.',
            'steps' => [
                'Перетащите изображение в область загрузки или нажмите «Выбрать изображение»; кнопка образца рисует четыре цветные полосы для проверки.',
                'Оставьте лупу включённой: при наведении показывается область 16x16 пикселей с восьмикратным увеличением, а под ней — код HEX.',
                'Нажмите на нужную точку. Строка состояния покажет код HEX и точные координаты пикселя.',
                'Скопируйте HEX, RGB или HSL из таблицы, нажав кнопку копирования соответствующей строки.',
                'Каждый выбранный цвет сохраняется в полосе истории; нажмите на образец, чтобы скопировать код, или очистите весь список.',
            ],
            'faq' => [
                ['q' => 'Выбранный цвет — это среднее значение по области вокруг курсора?', 'a' => 'Нет. Это цвет одного пикселя под курсором. На сглаженных краях, тексте и градиентах соседние пиксели содержат смешанные цвета. Выбирайте точку в середине однородной области и проверяйте её под перекрестием лупы.'],
                ['q' => 'Почему прозрачные области дают #000000?', 'a' => 'Инструмент сообщает только красный, зелёный и синий каналы, игнорируя альфа-канал. У полностью прозрачного пикселя PNG обычно все три канала равны нулю, поэтому он читается как чёрный. Для получения итогового цвета сначала объедините изображение с нужным фоном и затем загрузите его.'],
                ['q' => 'Что происходит с очень большими изображениями?', 'a' => 'Изображения со стороной больше 4096 пикселей уменьшаются перед отрисовкой. Цвета однородных областей не меняются, но координаты в строке состояния относятся к уменьшенной копии, а не к оригиналу.'],
                ['q' => 'Сколько хранится история цветов?', 'a' => 'Только пока страница открыта. Последние 32 цвета хранятся в памяти; повторный цвет перемещается в начало. Обновление страницы или очистка удаляют историю. На сервере и в вашем аккаунте ничего не сохраняется.'],
            ],
        ],
        'az' => [
            'intro' => 'Brauzer şəklinizi Canvas üzərində çəkir və hər pikseli birbaşa onun yaddaşından oxuyur; buna görə fayl cihazınızdan çıxmır. JPEG sıxılması qonşu rəngləri bir qədər dəyişir və JPEG ekran şəklindən seçilən rəng orijinal dizayndakı dəyərdən bir neçə vahid fərqlənə bilər. Dəqiq kodlar üçün PNG və ya başqa itkisiz ixrac formatından istifadə edin.',
            'steps' => [
                'Şəkli sahəyə sürükləyin və ya Şəkil seç düyməsini basın; sadəcə sınaq üçün Nümunə şəkil düyməsi dörd rəng zolağı çəkir.',
                'Böyüdücünü aktiv saxlayın; kursoru gətirəndə 16x16 piksel sahə səkkizqat böyüdülür və altında HEX kodu göstərilir.',
                'İstədiyiniz nöqtəni seçin. Vəziyyət sətrində HEX kodu və pikselin dəqiq koordinatları göstərilir.',
                'Cədvəldə hər sətrin kopyalama düyməsi ilə HEX, RGB və ya HSL dəyərini kopyalayın.',
                'Hər seçim tarixçə zolağında saxlanılır; kodu kopyalamaq üçün rəng nümunəsini basın, siyahını boşaltmaq üçün Təmizlə düyməsini seçin.',
            ],
            'faq' => [
                ['q' => 'Seçilən rəng ətraf sahənin ortalama rəngidirmi?', 'a' => 'Xeyr. Kursorun altındakı tək pikselin dəyəridir. Hamarlanmış kənarlarda, mətnlərdə və qradiyentlərdə qonşu piksellər qarışıq rənglər daşıyır; eynicinsli sahənin ortasından seçin və nişangahın altındakı rəngi böyüdücü ilə yoxlayın.'],
                ['q' => 'Niyə şəffaf sahələrdə #000000 göstərilir?', 'a' => 'Alət yalnız qırmızı, yaşıl və mavi kanalları göstərir, alfa kanalını nəzərə almır. Tam şəffaf PNG pikselinin hər üç kanalı adətən sıfır olur, buna görə qara kimi oxunur. Birləşdirilmiş rəng lazımdırsa, əvvəl şəkli nəzərdə tutduğunuz fonla birləşdirib sonra yükləyin.'],
                ['q' => 'Çox böyük şəkillərlə nə baş verir?', 'a' => 'Tərəfi 4096 pikseldən böyük olan şəkillər çəkilməzdən əvvəl kiçildilir. Eynicinsli sahələrin rəngləri dəyişmir, lakin vəziyyət sətrində göstərilən koordinatlar orijinala deyil, həmin kiçildilmiş nüsxəyə aiddir.'],
                ['q' => 'Rəng tarixçəsi nə qədər saxlanılır?', 'a' => 'Yalnız səhifə açıq olduğu müddətdə. Son 32 rəng yaddaşda saxlanılır, təkrarlanan rəng əvvələ keçir; səhifəni yeniləyəndə və ya Təmizlə düyməsini basanda siyahı silinir. Serverdə və ya hesabınızda heç nə saxlanılmır.'],
            ],
        ],
        'fr' => [
            'intro' => 'Le navigateur dessine votre image sur un Canvas et lit chaque pixel directement depuis sa mémoire : le fichier reste donc sur votre appareil. La compression JPEG modifie légèrement les couleurs voisines ; une couleur prélevée dans une capture JPEG peut différer de quelques unités de la valeur du fichier de conception. Pour des codes précis, choisissez toujours un PNG ou un autre export sans perte.',
            'steps' => [
                'Glissez une image dans la zone de dépôt ou cliquez sur Choisir une image ; le bouton Image d’exemple dessine quatre bandes de couleur pour faire un essai.',
                'Laissez la loupe activée : le survol affiche une zone de 16x16 pixels agrandie huit fois, avec son code HEX en dessous.',
                'Cliquez à l’endroit souhaité. La ligne d’état indique le code HEX et les coordonnées exactes du pixel.',
                'Copiez la valeur HEX, RGB ou HSL du tableau avec le bouton de copie sur la ligne correspondante.',
                'Chaque prélèvement reste dans la bande d’historique : cliquez sur un échantillon pour copier son code, ou sur Effacer pour vider la liste.',
            ],
            'faq' => [
                ['q' => 'La couleur prélevée est-elle une moyenne de la zone environnante ?', 'a' => 'Non. Il s’agit de la valeur du seul pixel sous le curseur. Sur les contours lissés, le texte et les dégradés, des pixels voisins contiennent des couleurs mélangées ; choisissez le centre d’une zone uniforme et vérifiez le pixel sous le réticule avec la loupe.'],
                ['q' => 'Pourquoi les zones transparentes donnent-elles #000000 ?', 'a' => 'L’outil n’indique que les canaux rouge, vert et bleu et ignore l’alpha. Un pixel PNG entièrement transparent contient généralement zéro dans les trois canaux, d’où le noir. Si vous voulez la couleur composite, aplatissez d’abord l’image sur le fond souhaité, puis chargez-la.'],
                ['q' => 'Que se passe-t-il avec les très grandes images ?', 'a' => 'Les images dont un côté dépasse 4096 pixels sont réduites avant le dessin. Les couleurs des zones uniformes restent inchangées, mais les coordonnées de la ligne d’état se rapportent à la copie réduite et non à l’original.'],
                ['q' => 'Combien de temps l’historique des couleurs est-il conservé ?', 'a' => 'Uniquement tant que la page est ouverte. Les 32 dernières couleurs sont conservées en mémoire, une couleur répétée revient en tête et l’actualisation ou le bouton Effacer vide la liste. Rien n’est enregistré sur un serveur ou dans votre compte.'],
            ],
        ],
        'ar' => [
            'intro' => 'يرسم المتصفح صورتك على Canvas ويقرأ كل بكسل مباشرة من ذاكرته، لذلك لا يغادر الملف جهازك. يغيّر ضغط JPEG الألوان المتجاورة قليلًا، وقد تختلف عينة لون من لقطة شاشة بصيغة JPEG عن قيمة التصميم الأصلي بعدة وحدات. للحصول على رموز دقيقة، استخدم PNG أو صيغة تصدير أخرى دون فقدان.',
            'steps' => [
                'اسحب صورة إلى منطقة الإفلات أو انقر على اختيار صورة؛ يرسم زر الصورة التجريبية أربعة أشرطة ملونة لتجربة الأداة.',
                'أبقِ المكبّر مفعّلًا؛ عند تمرير المؤشر تظهر منطقة 16x16 بكسل مكبّرة ثماني مرات مع رمز HEX أسفلها.',
                'انقر في الموضع المطلوب. يعرض سطر الحالة رمز HEX مع الإحداثيات الدقيقة للبكسل.',
                'انسخ قيمة HEX أو RGB أو HSL من جدول النتائج باستخدام زر النسخ في كل صف.',
                'يُحفظ كل لون تختاره في شريط السجل؛ انقر على عينة لنسخ رمزها أو على مسح لإفراغ القائمة.',
            ],
            'faq' => [
                ['q' => 'هل اللون المختار متوسط ألوان المنطقة المحيطة؟', 'a' => 'لا. إنه قيمة البكسل الواحد أسفل المؤشر. تتضمن البكسلات المتجاورة على الحواف المصقولة والنصوص والتدرجات ألوانًا ممزوجة، فاختر من وسط منطقة ذات لون متجانس وتحقق بالمكبّر مما يقع تحت علامة التصويب.'],
                ['q' => 'لماذا تعطيني المناطق الشفافة القيمة #000000؟', 'a' => 'تعرض الأداة القنوات الحمراء والخضراء والزرقاء فقط وتتجاهل قناة ألفا. يخزّن بكسل PNG الشفاف تمامًا عادةً صفرًا في القنوات الثلاث، فيُقرأ كلون أسود. للحصول على اللون المركّب، ادمج الصورة أولًا مع الخلفية المطلوبة ثم حمّلها في الأداة.'],
                ['q' => 'ماذا يحدث للصور الكبيرة جدًا؟', 'a' => 'تُصغّر الصور التي يتجاوز أحد أضلاعها 4096 بكسل قبل الرسم. لا تتأثر ألوان المناطق المتجانسة، لكن الإحداثيات في سطر الحالة تخص النسخة المصغّرة لا الملف الأصلي.'],
                ['q' => 'كم تدوم مدة حفظ سجل الألوان؟', 'a' => 'ما دامت الصفحة مفتوحة فقط. تُحفظ آخر 32 لونًا في الذاكرة، ويعود اللون المكرر إلى مقدمة القائمة؛ ويؤدي تحديث الصفحة أو الضغط على مسح إلى إفراغها. لا يُحفظ شيء على خادم أو في حسابك.'],
            ],
        ],
        'fa' => [
            'intro' => 'مرورگر تصویر شما را داخل یک canvas می‌کشد و مقدار هر پیکسل مستقیماً از حافظهٔ همان canvas خوانده می‌شود؛ بنابراین فایل هرگز به سرور فرستاده نمی‌شود. نکته‌ای که اغلب نادیده گرفته می‌شود این است که فشرده‌سازی JPEG رنگ‌های همسایه را کمی جابه‌جا می‌کند، پس رنگی که از یک اسکرین‌شات JPEG برمی‌دارید می‌تواند چند واحد با رنگ اصلی فایل طراحی فرق داشته باشد. برای کد رنگ دقیق، همیشه از نسخهٔ PNG یا خروجی بدون افت کیفیت استفاده کنید.',
            'steps' => [
                'تصویر را روی کادر بکشید و رها کنید یا دکمهٔ «انتخاب تصویر» را بزنید؛ برای آزمایش سریع، دکمهٔ «تصویر نمونه» چهار نوار رنگی می‌سازد.',
                'تیک «نمایش ذره‌بین» را نگه دارید تا با حرکت نشانگر، ناحیه‌ای ۱۶ در ۱۶ پیکسل با بزرگ‌نمایی هشت برابر و کد HEX زیر آن نشان داده شود.',
                'روی نقطهٔ موردنظر کلیک کنید؛ نوار وضعیت، کد HEX و مختصات همان پیکسل را گزارش می‌دهد.',
                'در جدول زیر تصویر، مقدار HEX، RGB و HSL را با دکمهٔ کپی روبه‌روی هر ردیف بردارید.',
                'رنگ‌های انتخاب‌شده در تاریخچه می‌مانند؛ کلیک روی هر مربع کد آن را کپی می‌کند و دکمهٔ «پاک‌کردن» فهرست را خالی می‌کند.',
            ],
            'faq' => [
                ['q' => 'آیا رنگ برداشته‌شده میانگین یک ناحیه است؟', 'a' => 'خیر. دقیقاً مقدار همان یک پیکسلی است که زیر نشانگر قرار داشته. روی لبه‌های نرم‌شده (anti-alias)، متن‌ها و گرادیان‌ها، پیکسل‌های کنار هم رنگ‌های متفاوتی دارند؛ برای رسیدن به رنگ واقعی، از وسط یک ناحیهٔ یکدست انتخاب کنید و از ذره‌بین کمک بگیرید.'],
                ['q' => 'چرا روی بخش شفاف تصویر ‎#000000‎ می‌گیرم؟', 'a' => 'این ابزار فقط سه کانال قرمز، سبز و آبی را گزارش می‌کند و کانال آلفا را کنار می‌گذارد. پیکسل کاملاً شفاف در PNG معمولاً هر سه کانال را صفر دارد، پس سیاه دیده می‌شود. اگر رنگ نهایی روی پس‌زمینه را می‌خواهید، تصویر را روی پس‌زمینهٔ دلخواه فلت کنید و بعد بارگذاری کنید.'],
                ['q' => 'با تصاویر خیلی بزرگ چه می‌کند؟', 'a' => 'تصاویری که هر ضلعشان از ۴۰۹۶ پیکسل بیشتر باشد پیش از رسم کوچک می‌شوند. رنگ نواحی یکدست تغییر نمی‌کند، اما مختصاتی که در نوار وضعیت می‌بینید مربوط به همان نسخهٔ کوچک‌شده است، نه فایل اصلی.'],
                ['q' => 'تاریخچهٔ رنگ‌ها تا کی نگه داشته می‌شود؟', 'a' => 'فقط تا زمانی که صفحه باز است. حداکثر ۳۲ رنگ آخر ذخیره می‌شود، رنگ تکراری به ابتدای فهرست منتقل می‌شود و با تازه‌سازی صفحه یا زدن «پاک‌کردن» همه‌چیز از بین می‌رود؛ چیزی روی سرور یا در حساب شما ذخیره نمی‌شود.'],
            ],
        ],
        'en' => [
            'intro' => 'The browser draws your image into a canvas and reads each pixel straight out of that canvas memory, so the file never leaves your machine. What most people forget is that JPEG compression shifts neighbouring colours slightly, so a swatch picked from a JPEG screenshot can be a few units off the value in the original design file. For exact codes, always pick from a PNG or another lossless export.',
            'steps' => [
                'Drag an image onto the drop area or press Choose image; the Sample image button paints four colour bands if you just want to try it.',
                'Leave Show magnifier ticked so hovering reveals a 16x16 pixel region at eight times zoom with its HEX code underneath.',
                'Click the spot you want. The status line reports the HEX code together with the exact pixel coordinates.',
                'Copy the HEX, RGB or HSL value from the readout table using the copy button on each row.',
                'Every pick is kept in the history strip; click a swatch to copy its code, or press Clear to empty the list.',
            ],
            'faq' => [
                ['q' => 'Is the picked colour an average of the surrounding area?', 'a' => 'No. It is the value of the single pixel under the cursor. On anti-aliased edges, text and gradients, adjacent pixels carry blended colours, so pick from the middle of a flat region and use the magnifier to confirm what is under the crosshair.'],
                ['q' => 'Why do transparent areas give me #000000?', 'a' => 'The tool reports only the red, green and blue channels and ignores alpha. A fully transparent PNG pixel usually stores zero in all three channels, so it reads as black. If you need the composited colour, flatten the image onto your intended background first, then load it.'],
                ['q' => 'What happens with very large images?', 'a' => 'Anything larger than 4096 pixels on a side is scaled down before drawing. Colours in flat areas are unaffected, but the coordinates shown in the status line refer to that resized copy, not to the original file.'],
                ['q' => 'How long is the colour history kept?', 'a' => 'Only while the page is open. The last 32 colours are held in memory, a repeated colour moves back to the front, and refreshing the page or pressing Clear wipes it. Nothing is stored on a server or in your account.'],
            ],
        ],
        'tr' => [
            'intro' => 'Tarayıcı görselinizi bir canvas üzerine çizer ve her pikselin değerini doğrudan o canvas belleğinden okur; dosya hiçbir zaman bilgisayarınızdan çıkmaz. Çoğu kişinin atladığı nokta şudur: JPEG sıkıştırması komşu renkleri hafifçe kaydırır, bu yüzden bir JPEG ekran görüntüsünden alınan renk, orijinal tasarım dosyasındaki değerden birkaç birim sapabilir. Kesin kod için her zaman PNG veya kayıpsız bir dışa aktarım kullanın.',
            'steps' => [
                'Görseli bırakma alanına sürükleyin ya da Görsel seç düğmesine basın; sadece denemek isterseniz Örnek görsel düğmesi dört renk bandı çizer.',
                'Büyüteci göster kutusunu işaretli bırakın; imleç gezdikçe 16x16 piksellik bir bölge sekiz kat büyütmeyle ve altında HEX koduyla görünür.',
                'İstediğiniz noktaya tıklayın. Durum satırı HEX kodunu ve tam piksel koordinatlarını bildirir.',
                'Alt taraftaki tabloda HEX, RGB ve HSL değerlerini her satırın yanındaki kopyala düğmesiyle alın.',
                'Her seçim geçmiş şeridinde tutulur; kodunu kopyalamak için bir kareye tıklayın, listeyi boşaltmak için Temizle düğmesine basın.',
            ],
            'faq' => [
                ['q' => 'Alınan renk çevredeki bölgenin ortalaması mıdır?', 'a' => 'Hayır. İmlecin altındaki tek pikselin değeridir. Yumuşatılmış (anti-alias) kenarlarda, metinlerde ve gradyanlarda komşu pikseller karışık renkler taşır; gerçek rengi almak için düz bir alanın ortasından seçin ve büyüteçle kontrol edin.'],
                ['q' => 'Saydam alanlarda neden #000000 çıkıyor?', 'a' => 'Bu araç yalnızca kırmızı, yeşil ve mavi kanalları bildirir, alfa kanalını yok sayar. Tamamen saydam bir PNG pikseli genellikle üç kanalda da sıfır tutar, bu yüzden siyah okunur. Birleşmiş rengi istiyorsanız görseli önce istediğiniz arka planla düzleştirin, sonra yükleyin.'],
                ['q' => 'Çok büyük görsellerde ne olur?', 'a' => 'Bir kenarı 4096 pikseli aşan görseller çizilmeden önce küçültülür. Düz alanlardaki renkler değişmez, ancak durum satırında gördüğünüz koordinatlar orijinal dosyaya değil, küçültülmüş kopyaya aittir.'],
                ['q' => 'Renk geçmişi ne kadar süre saklanır?', 'a' => 'Yalnızca sayfa açık kaldığı sürece. Son 32 renk bellekte tutulur, tekrarlanan bir renk listenin başına taşınır, sayfayı yenilemek veya Temizle düğmesine basmak her şeyi siler. Sunucuda ya da hesabınızda hiçbir şey saklanmaz.'],
            ],
        ],
    ],

    'photo-censor' => [
        'ru' => [
            'intro' => 'Инструмент записывает закрытые области прямо в пиксели выгрузки, а не в редактируемый слой. Размытие и пикселизация могут оставить детали узнаваемыми. Для конфиденциальных областей используйте полностью непрозрачное закрытие и проверьте скачанный файл до отправки. Обработка идёт в браузере.',
            'steps' => [
                0 => 'Перетащите изображение на панель или выберите его кнопкой. Файл читается в браузере.',
                1 => 'Выберите пикселизацию, размытие или сплошную чёрную заливку. Настройте блоки от 4 до 80 или радиус размытия от 2 до 40. У заливки нет ползунка.',
                2 => 'Обведите область протягиванием по изображению. Для неё сохраняются действующие режим и сила эффекта. Можно добавить до 40 областей.',
                3 => 'Удалите область значком × либо отмените действие кнопкой, Ctrl+Z или Command+Z на Mac. «Очистить всё» возвращает исходный предпросмотр.',
                4 => 'Выберите PNG или JPEG и скачайте файл: закрытие уже будет записано в его пикселях.',
            ],
            'faq' => [
                0 => [
                    'q' => 'Уходит ли моя фотография на ваш сервер?',
                    'a' => 'Нет. Инструмент читает файл через FileReader, рисует его на холсте и создаёт скачиваемый файл локально. Выбранная фотография не отправляется.',
                ],
                1 => [
                    'q' => 'Можно ли отменить пикселизацию в скачанном файле?',
                    'a' => 'В выгрузке есть только отрисованные пиксели, а не слой исходника. Но после пикселизации или размытия формы и контекст могут оставаться узнаваемыми. Закройте всю чувствительную область сплошным чёрным и проверьте экспорт перед отправкой.',
                ],
                2 => [
                    'q' => 'Почему нельзя переместить или изменить размер области?',
                    'a' => 'Готовые области нельзя редактировать: можно удалить или отменить и нарисовать заново. Максимум — 40 областей. Изображения больше примерно 24 мегапикселей уменьшаются перед обработкой для экономии памяти; под изображением показываются новые размеры.',
                ],
                3 => [
                    'q' => 'Что выбрать для выгрузки: PNG или JPEG?',
                    'a' => 'PNG сохраняет прозрачность и не вносит потерь. JPEG заполняет прозрачные области белым и запрашивает у браузера качество 92%. Инструмент строит файл из пикселей холста, не копируя исходные метаданные. Проверьте скачанную копию перед отправкой чувствительного материала.',
                ],
            ],
        ],
        'az' => [
            'intro' => 'Alət örtülən bölgələri redaktə olunan layda deyil, çıxış piksellərində saxlayır. Bulanıqlıq və pikselləşdirmə həssas detalları tanınan saxlaya bilər. Məxfi hissələrə tam qeyri-şəffaf örtük tətbiq edin və paylaşmazdan əvvəl endirdiyiniz şəkli yoxlayın. Emal brauzerdə aparılır.',
            'steps' => [
                0 => 'Şəkli panelə sürükləyin və ya seçim düyməsi ilə açın; fayl brauzer yaddaşında oxunur.',
                1 => 'Pikselləşdirmə, bulanıqlıq və ya düz qara örtük seçin. Blok ölçüsünü 4 ilə 80, bulanıqlıq radiusunu 2 ilə 40 arasında tənzimləyin. Qara örtüyün sürgüsü yoxdur.',
                2 => 'Şəklin üzərində basıb sürükləməklə bölgə çəkin. Hər bölgə həmin an seçilmiş rejim və gücü saxlayır. 40-a qədər bölgə əlavə etmək olar.',
                3 => 'Bölgəni × ilə silin və ya Geri al düyməsi, Ctrl+Z, yaxud Mac-də Command+Z ilə əməliyyatı geri alın. Hamısını təmizləmək toxunulmamış önizləməni qaytarır.',
                4 => 'PNG və ya JPEG seçib faylı endirin. Örtük ixrac edilən piksellərə artıq işlənib.',
            ],
            'faq' => [
                0 => [
                    'q' => 'Şəklim serverinizə göndərilirmi?',
                    'a' => 'Xeyr. Alət faylı FileReader ilə oxuyur, tuvaldə çəkir və endiriləcək faylı yerli olaraq yaradır. Seçilmiş şəkil serverə yüklənmir.',
                ],
                1 => [
                    'q' => 'Pikselləşdirməni çıxış faylında geri almaq olar?',
                    'a' => 'Çıxışda ilkin şəkil layı yox, çəkilmiş piksellər qalır. Bununla belə, pikselləşdirmə və bulanıqlıq formaları və konteksti tanınan saxlaya bilər. Həssas sahəni tam qara ilə örtün və paylaşmazdan əvvəl çıxış faylını yoxlayın.',
                ],
                2 => [
                    'q' => 'Çəkiləndən sonra bölgəni niyə köçürmək və ya ölçüsünü dəyişmək olmur?',
                    'a' => 'Bölgəni redaktə etmək olmur; silmək və ya geri alıb yenidən çəkmək mümkündür. Hədd 40 bölgədir. Təxminən 24 meqapikseldən böyük şəkil yaddaşa qənaət üçün əvvəlcədən kiçildilir; yeni ölçülər şəklin altında görünür.',
                ],
                3 => [
                    'q' => 'Çıxışı PNG, yoxsa JPEG kimi saxlayım?',
                    'a' => 'İtkisiz və şəffaf nəticə üçün PNG seçin. JPEG şəffaf sahələri ağla doldurur və brauzerdən 92% keyfiyyət istəyir. Alət şəkli tuval piksellərindən qurur, ilkin metaverilənləri kopyalamır. Həssas məzmunu paylaşmazdan əvvəl endirilən faylı yoxlayın.',
                ],
            ],
        ],
        'fr' => [
            'intro' => 'L’outil inscrit les zones masquées dans les pixels exportés plutôt que dans un calque modifiable. Le flou et la pixellisation peuvent laisser des détails reconnaissables. Pour une zone confidentielle, utilisez un masque totalement opaque et inspectez l’image téléchargée avant de la partager. Le traitement se fait dans votre navigateur.',
            'steps' => [
                0 => 'Déposez une image ou choisissez-la avec le bouton ; le fichier est lu dans la mémoire du navigateur.',
                1 => 'Choisissez la pixellisation, le flou ou le noir uni. Réglez la taille des blocs de 4 à 80 ou le rayon de flou de 2 à 40 ; le noir uni n’a pas de curseur.',
                2 => 'Cliquez puis faites glisser pour tracer une zone. Elle conserve le mode et l’intensité actifs. Vous pouvez ajouter jusqu’à 40 zones.',
                3 => 'Supprimez une zone avec × ou annulez avec le bouton, Ctrl+Z ou Command+Z sur Mac. Tout effacer rétablit l’aperçu intact.',
                4 => 'Choisissez PNG ou JPEG puis téléchargez le fichier : les masques sont déjà incorporés dans les pixels.',
            ],
            'faq' => [
                0 => [
                    'q' => 'Ma photo est-elle envoyée à votre serveur ?',
                    'a' => 'Non. L’outil lit le fichier via FileReader, le dessine dans un canevas et crée le téléchargement localement. La photo n’est pas téléversée.',
                ],
                1 => [
                    'q' => 'Peut-on annuler la pixellisation du fichier exporté ?',
                    'a' => 'Le fichier contient les pixels rendus, pas un calque de l’original. La pixellisation et le flou peuvent tout de même laisser reconnaître une forme ou un contexte. Couvrez intégralement la zone sensible en noir uni et vérifiez la copie exportée avant de la partager.',
                ],
                2 => [
                    'q' => 'Pourquoi ne puis-je plus déplacer ou redimensionner une zone tracée ?',
                    'a' => 'Les zones ne sont pas modifiables : supprimez-les ou annulez, puis redessinez. Le maximum est de 40 zones. Les images dépassant environ 24 mégapixels sont réduites avant traitement pour ménager la mémoire ; les nouvelles dimensions s’affichent sous l’image.',
                ],
                3 => [
                    'q' => 'Dois-je exporter en PNG ou JPEG ?',
                    'a' => 'Utilisez PNG pour un export sans perte avec transparence. JPEG remplit les zones transparentes en blanc et demande une qualité de 92% au navigateur. L’outil recrée le fichier à partir des pixels du canevas sans copier les métadonnées d’origine. Vérifiez la copie téléchargée avant de partager un contenu sensible.',
                ],
            ],
        ],
        'ar' => [
            'intro' => 'تدمج الأداة كلّ منطقة مخفيّة في بكسلات الملفّ المصدَّر، لا في طبقة قابلة للتحرير. قد يترك التمويه والبكسلة تفاصيل حسّاسة قابلة للتمييز؛ استخدم غطاءً معتمًا بالكامل للمناطق السرّيّة وافحص الصورة المنزَّلة قبل مشاركتها. تجري المعالجة داخل متصفّحك.',
            'steps' => [
                0 => 'أسقط صورة على اللوحة أو افتحها بزر الاختيار؛ يُقرأ الملفّ في ذاكرة المتصفّح.',
                1 => 'اختر البكسلة أو التمويه أو الأسود الموحد. اضبط حجم الكتلة من 4 إلى 80، أو شعاع التمويه من 2 إلى 40. ولا يوجد منزلق للوضع الأسود.',
                2 => 'انقر واسحب فوق الصورة لرسم منطقة. تحتفظ كلّ منطقة بالوضع والقوّة المحدّدين وقت رسمها. يمكنك إضافة ما يصل إلى 40 منطقة.',
                3 => 'أزل منطقة بالعلامة × أو تراجع بزرّ التراجع أو Ctrl+Z أو Command+Z على Mac. يمحو خيار «مسح الكلّ» التعديلات ويستعيد المعاينة الأصلية.',
                4 => 'اختر PNG أو JPEG واضغط التنزيل لحفظ الملفّ بعد دمج الإخفاء في البكسلات.',
            ],
            'faq' => [
                0 => [
                    'q' => 'هل تُرفع صورتي إلى خادمكم؟',
                    'a' => 'لا. تقرأ الأداة الملفّ المحدّد باستخدام FileReader وترسمه على لوحة وتُنشئ التنزيل محليًّا. لا تُرفع الصورة المحدّدة.',
                ],
                1 => [
                    'q' => 'هل يمكن التراجع عن البكسلة في الملفّ الناتج؟',
                    'a' => 'يحتوي الملفّ المصدَّر على البكسلات المرسومة لا طبقة الصورة الأصلية. لكنّ البكسلة والتمويه قد يتركان أشكالًا أو سياقًا قابلًا للتمييز. غطِّ المنطقة الحسّاسة بالكامل بالأسود الموحّد وافحص النسخة المصدَّرة قبل مشاركتها.',
                ],
                2 => [
                    'q' => 'لماذا لا أستطيع نقل المنطقة أو تغيير حجمها بعد رسمها؟',
                    'a' => 'لا يمكن تعديل المناطق؛ احذفها أو تراجع ثم أعد الرسم. الحدّ 40 منطقة. تُصغّر الصور التي تتجاوز نحو 24 ميغابكسل قبل المعالجة لتوفير الذاكرة، وتظهر الأبعاد الجديدة أسفل الصورة.',
                ],
                3 => [
                    'q' => 'أيّهما أختار للتصدير، PNG أم JPEG؟',
                    'a' => 'استخدم PNG لإخراج بلا فقد مع الشفافية. يملأ JPEG المناطق الشفّافة بالأبيض ويطلب جودة 92% من المتصفّح. تعيد الأداة بناء الصورة من البكسلات دون نسخ البيانات الوصفية الأصلية؛ تحقّق من النسخة المنزَّلة قبل مشاركة محتوى حسّاس.',
                ],
            ],
        ],
        'fa' => [
            'intro' => 'ابزار هر ناحیهٔ پوشانده را در پیکسل‌های خروجی ثبت می‌کند، نه در لایهٔ قابل‌ویرایش. تاری و پیکسلی‌کردن ممکن است اطلاعات حساس را همچنان قابل‌تشخیص بگذارند؛ برای بخش محرمانه پوشش کاملاً مات به کار ببرید و فایل دانلودشده را قبل از اشتراک بررسی کنید. پردازش در مرورگر است.',
            'steps' => [
                'تصویر را روی کادر رها کنید یا با دکمه «انتخاب تصویر» بازش کنید؛ فایل فقط در حافظه‌ی مرورگر خوانده می‌شود.',
                'حالت پوشاندن را از میان پیکسلی، محو یا سیاه انتخاب کنید و اگر لازم بود لغزنده‌ی اندازه بلوک (۴ تا ۸۰) یا شعاع محو (۲ تا ۴۰) را تنظیم کنید؛ حالت سیاه لغزنده ندارد.',
                'روی تصویر کلیک کنید و بکشید تا کادر ساخته شود. هر کادر با همان تنظیمات لحظه‌ی کشیدن ثبت می‌شود؛ می‌توانید تا ۴۰ ناحیه بسازید.',
                'ناحیه را با × حذف کنید یا با دکمهٔ بازگردانی، Ctrl+Z یا Command+Z در مک برگردید. پاک‌کردن همه، پیش‌نمایش دست‌نخورده را برمی‌گرداند.',
                'قالب خروجی را PNG یا JPEG کنید و «دانلود تصویر» را بزنید تا فایل با پیکسل‌های سانسورشده ذخیره شود.',
            ],
            'faq' => [
                ['q' => 'عکس من روی سرور شما آپلود می‌شود؟', 'a' => 'نه. ابزار فایل انتخابی را با FileReader می‌خواند، روی بوم می‌کشد و فایل دانلود را محلی می‌سازد. عکس انتخابی آپلود نمی‌شود.'],
                ['q' => 'می‌شود پیکسلی‌شدن را برگرداند؟', 'a' => 'فایل خروجی پیکسل‌های رندرشده را دارد، نه لایهٔ تصویر اصلی. پیکسلی‌کردن و تاری ممکن است شکل یا زمینهٔ قابل‌تشخیص باقی بگذارند. برای اطلاعات حساس کل ناحیه را با مشکی یکدست بپوشانید و فایل خروجی را پیش از اشتراک بررسی کنید.'],
                ['q' => 'چرا نمی‌توانم ناحیه‌ای را جابه‌جا یا تغییر اندازه بدهم؟', 'a' => 'ناحیه‌ها ویرایش‌پذیر نیستند؛ فقط می‌شود حذفشان کرد یا با واگرد به عقب برگشت و دوباره کشید. سقف تعداد ناحیه ۴۰ است و تصاویر بزرگ‌تر از حدود ۲۴ مگاپیکسل پیش از پردازش کوچک می‌شوند تا حافظه‌ی مرورگر پر نشود؛ در این حالت ابعاد جدید زیر تصویر نشان داده می‌شود.'],
                ['q' => 'PNG بهتر است یا JPEG؟', 'a' => 'برای خروجی بدون افت با شفافیت PNG را انتخاب کنید. JPEG بخش شفاف را سفید می‌کند و از مرورگر کیفیت 92% می‌خواهد. ابزار تصویر را از پیکسل‌های بوم بدون کپی فرادادهٔ فایل اصلی بازمی‌سازد؛ فایل دانلودشده را پیش از اشتراک محتوای حساس بررسی کنید.'],
            ],
        ],
        'en' => [
            'intro' => 'This tool writes each covered region into the exported pixels, not an editable layer. Blur and pixelation can leave sensitive details recognizable; use a fully opaque cover for confidential areas and inspect the downloaded image before sharing. Processing takes place in your browser.',
            'steps' => [
                'Drop an image onto the panel or open it with the choose button; the file is read only into browser memory.',
                'Pick a censor mode - pixelate, blur or solid black - and adjust the block size slider (4 to 80) or blur radius slider (2 to 40). Solid mode has no slider.',
                'Click and drag on the image to draw a region. Each region locks in the mode and strength active at that moment, and you can add up to 40 of them.',
                'Remove a region with ×, or undo with the Undo button, Ctrl+Z or Command+Z on a Mac. Clear all restores the untouched preview.',
                'Choose PNG or JPEG as the output format and press download to save the file with the censoring already baked into the pixels.',
            ],
            'faq' => [
                ['q' => 'Is my photo uploaded to your server?', 'a' => 'No. The tool reads the selected file with FileReader, draws it on a canvas and creates the download locally. The selected photo is not uploaded.'],
                ['q' => 'Can the pixelation be undone?', 'a' => 'The exported file contains the rendered pixels, not the original image layer. Pixelation and blur may still leave shapes or context recognizable. For sensitive information, apply solid black across the entire area and verify the exported copy before sharing.'],
                ['q' => 'Why can I not move or resize a region after drawing it?', 'a' => 'Regions are not editable - you can only delete them or undo and redraw. There is also a hard limit of 40 regions, and images larger than about 24 megapixels are scaled down before processing so the browser does not run out of memory; the new dimensions are shown below the image when that happens.'],
                ['q' => 'Should I export PNG or JPEG?', 'a' => 'Use PNG for lossless output with transparency. JPEG fills transparent areas with white and requests 92% quality from the browser. The tool rebuilds the image from canvas pixels without copying original file metadata; verify the downloaded copy before sharing sensitive material.'],
            ],
        ],
        'tr' => [
            'intro' => 'Araç kapatılan her bölgeyi düzenlenebilir katmana değil, dışa aktarılan piksellere işler. Bulanıklaştırma ve pikselleştirme hassas ayrıntıları tanınabilir bırakabilir. Gizli alanlarda tamamen opak kapatma kullanın ve indirdiğiniz resmi paylaşmadan önce inceleyin. İşlem tarayıcıda yapılır.',
            'steps' => [
                'Görüntüyü panele bırakın veya seçme düğmesiyle açın; dosya yalnızca tarayıcı belleğine okunur.',
                'Sansür modunu seçin - pikselle, bulanıklaştır veya düz siyah - ve gerekirse blok boyutu kaydırıcısını (4 ile 80) ya da bulanıklık yarıçapı kaydırıcısını (2 ile 40) ayarlayın. Siyah modda kaydırıcı bulunmaz.',
                'Bölge çizmek için görüntü üzerinde tıklayıp sürükleyin. Her bölge o andaki mod ve şiddet değerini sabitler; en fazla 40 bölge ekleyebilirsiniz.',
                'Bölgeyi × ile kaldırın veya Geri Al düğmesi, Ctrl+Z ya da Mac\'te Command+Z ile geri alın. Tümünü temizle, dokunulmamış önizlemeyi geri getirir.',
                'Çıktı biçimi olarak PNG veya JPEG seçin ve indir düğmesine basarak sansürü piksellere işlenmiş dosyayı kaydedin.',
            ],
            'faq' => [
                ['q' => 'Fotoğrafım sunucunuza yükleniyor mu?', 'a' => 'Hayır. Araç seçilen dosyayı FileReader ile okur, tuvalde çizer ve indirmeyi yerel olarak oluşturur. Seçilen fotoğraf karşıya yüklenmez.'],
                ['q' => 'Piksellenmiş alan geri alınabilir mi?', 'a' => 'Dışa aktarılan dosyada özgün görüntü katmanı değil, çizilmiş pikseller bulunur. Pikselleştirme ve bulanıklaştırma şekil ya da bağlamı tanınabilir bırakabilir. Hassas bilgiler için alanın tamamını düz siyahla kapatın ve paylaşmadan önce çıkan dosyayı kontrol edin.'],
                ['q' => 'Çizdikten sonra bir bölgeyi neden taşıyamıyor veya yeniden boyutlandıramıyorum?', 'a' => 'Bölgeler düzenlenebilir değildir; yalnızca silinebilir ya da geri alınıp yeniden çizilebilir. Ayrıca 40 bölgelik kesin bir sınır vardır ve yaklaşık 24 megapiksel üzerindeki görüntüler bellek dolmasın diye işlemden önce küçültülür; bu durumda yeni boyutlar görüntünün altında gösterilir.'],
                ['q' => 'PNG mi yoksa JPEG mi seçmeliyim?', 'a' => 'Kayıpsız ve saydam çıktı için PNG kullanın. JPEG saydam alanları beyazla doldurup tarayıcıdan 92% kalite ister. Araç özgün dosya meta verisini kopyalamadan görseli tuval piksellerinden yeniden oluşturur; hassas içeriği paylaşmadan önce indirilen kopyayı kontrol edin.'],
            ],
        ],
    ],

    'whitespace-remover' => [
        'ru' => [
            'intro' => 'Невидимый персидский разделитель U+200C отличает «می‌شود» от «میشود» и «کتاب‌ها» от «کتابها». Инструмент оставляет U+200C и U+200D нетронутыми, если вы явно не выберете удаление управляющих соединением символов. Всё обрабатывается в браузере.',
            'steps' => [
                0 => 'Вставьте текст. Очищенный результат обновляется при вводе, нажимать кнопку не нужно.',
                1 => 'Выберите операции: сократить повторные пробелы, обрезать края строк или всего текста, заменить табуляцию на 1, 2, 4 или 8 пробелов, нормализовать NBSP и пробелы Unicode.',
                2 => 'По желанию удалите пустые строки, объедините текст в одну строку или уберите невидимые символы, например ZWSP, BOM и метки направления.',
                3 => 'Включите отображение невидимых знаков. Цветные метки покажут пробелы, табуляции, переводы строк, NBSP, ZWNJ и другие невидимые символы.',
                4 => 'Проверьте статистику символов до и после, количество удалённых, строки и оставшиеся ZWNJ. Затем скопируйте результат.',
            ],
            'faq' => [
                0 => [
                    'q' => 'Удаляет ли инструмент персидский ZWNJ?',
                    'a' => 'По умолчанию нет. U+200C и U+200D исключены из классов пробелов и остаются в тексте. Они удаляются только отдельной рискованной опцией удаления ZWNJ и ZWJ; при её включении появляется жёлтое предупреждение.',
                ],
                1 => [
                    'q' => 'Чем удаление невидимых символов отличается от опции ZWNJ?',
                    'a' => 'Опция невидимых символов убирает U+200B, U+2060, U+FEFF, U+00AD и метки направления U+200E, U+200F и U+061C. Она не удаляет U+200C и U+200D. Перед копированием проверьте смешанный текст справа налево и слева направо: без меток направления он может выглядеть иначе.',
                ],
                2 => [
                    'q' => 'Почему удаление пустых строк оставляет строку с одним ZWNJ?',
                    'a' => 'Так задумано. Пустая строка содержит только пробелы, табуляции или пробелы Unicode; ZWNJ считается содержимым. Чтобы убрать такую строку, сначала включите отдельное удаление ZWNJ.',
                ],
                3 => [
                    'q' => 'Какие есть ограничения?',
                    'a' => 'Обрабатывается не более 500,000 символов; длинный ввод обрезается с предупреждением. Предпросмотр невидимых знаков показывает не больше 20,000 символов. Окончания строк нормализуются до LF; если нужен Windows CRLF, восстановите его в редакторе после копирования.',
                ],
            ],
        ],
        'az' => [
            'intro' => 'Fars dilində sıfır enli ayırıcı U+200C silinəndə «می‌شود» «میشود», «کتاب‌ها» isə «کتابها» olur. Qoşulma işarələrini silməyi açıq şəkildə seçməsəniz, alət U+200C və U+200D-ni saxlayır. Mətn brauzerinizdə emal olunur.',
            'steps' => [
                0 => 'Mətni giriş sahəsinə yapışdırın. Təmizlənmiş nəticə yazdıqca yenilənir, düymə basmağa ehtiyac yoxdur.',
                1 => 'Təmizləmə seçimlərini təyin edin: təkrarlanan boşluqları yığmaq, sətirlərin və ya bütün mətnin kənarlarını kəsmək, tabları 1, 2, 4 və ya 8 boşluqla əvəz etmək, NBSP və Unicode boşluqlarını normallaşdırmaq.',
                2 => 'İstəyə görə boş sətirləri silin, hər şeyi bir sətirə birləşdirin və ya ZWSP, BOM və istiqamət işarələri kimi görünməz simvolları çıxarın.',
                3 => '«Görünməz simvolları göstər» seçimini aktiv edin. Nəticədə boşluqlar, tablar, sətir keçidləri, NBSP, ZWNJ və digər görünməz işarələr rəngli simvollarla görünəcək.',
                4 => 'Əvvəlki və sonrakı simvol sayına, silinənlərin və sətirlərin sayına, həmçinin qalan ZWNJ sayına baxın, sonra nəticəni kopyalayın.',
            ],
            'faq' => [
                0 => [
                    'q' => 'Alət fars mətnindəki ZWNJ-ni silirmi?',
                    'a' => 'Standart halda yox. U+200C və U+200D boşluq siniflərinə daxil edilmir, ona görə mətn olduğu kimi qalır. Onlar yalnız ayrıca riskli ZWNJ və ZWJ silmə seçimi ilə çıxarılır; aktivləşəndə sarı xəbərdarlıq görünür.',
                ],
                1 => [
                    'q' => 'Görünməz simvolları silmək ZWNJ seçimindən nə ilə fərqlənir?',
                    'a' => 'Görünməz simvol seçimi U+200B, U+2060, U+FEFF, U+00AD və istiqamət nişanları U+200E, U+200F və U+061C-ni silir. U+200C və U+200D-ni silmir. Həm sağdan sola, həm soldan sağa yazı olan mətni kopyalamadan öncə yoxlayın; istiqamət nişanlarının silinməsi görünüşü dəyişə bilər.',
                ],
                2 => [
                    'q' => 'Boş sətirləri siləndə yalnız ZWNJ olan sətir niyə qalır?',
                    'a' => 'Bu gözlənilən davranışdır. Sətirdə yalnız boşluq, tab və ya Unicode boşluqları olarsa boş sayılır. ZWNJ məzmundur və sətir saxlanılır. Həmin sətri silmək üçün əvvəlcə riskli ZWNJ silmə seçimini aktiv edin.',
                ],
                3 => [
                    'q' => 'Hansı məhdudiyyətlər var?',
                    'a' => 'Emal həddi 500,000 simvoldur; daha uzun giriş kəsilir və xəbərdarlıq göstərilir. Görünməz simvol önizləməsi ən çox 20,000 simvol göstərir. Sətir sonları həmişə LF formatına çevrilir; Windows CRLF lazımdırsa, kopyaladıqdan sonra redaktorda qaytarın.',
                ],
            ],
        ],
        'fr' => [
            'intro' => 'Supprimer le non-liant sans chasse persan U+200C transforme «می‌شود» en «میشود» et «کتاب‌ها» en «کتابها». L’outil conserve U+200C et U+200D sauf si vous choisissez de retirer les contrôles de liaison. Le texte est traité dans votre navigateur.',
            'steps' => [
                0 => 'Collez le texte dans le champ. Le résultat nettoyé s’actualise au fil de la saisie, sans bouton à cliquer.',
                1 => 'Choisissez les opérations : réduire les espaces répétés, rogner chaque ligne ou tout le texte, remplacer les tabulations par 1, 2, 4 ou 8 espaces, normaliser NBSP et les espaces Unicode.',
                2 => 'Vous pouvez supprimer les lignes vides, réunir le texte sur une ligne, ou retirer des caractères invisibles tels que ZWSP, BOM et les marques directionnelles.',
                3 => 'Activez l’affichage des caractères invisibles : espaces, tabulations, sauts de ligne, NBSP, ZWNJ et autres caractères invisibles sont signalés par des symboles colorés.',
                4 => 'Vérifiez le nombre de caractères avant et après, le nombre supprimé, les lignes et les ZWNJ conservés, puis copiez le résultat.',
            ],
            'faq' => [
                0 => [
                    'q' => 'L’outil supprime-t-il le ZWNJ persan ?',
                    'a' => 'Pas par défaut. U+200C et U+200D sont exclus des classes d’espaces et restent dans le texte. Seule l’option distincte de suppression de ZWNJ et ZWJ les retire et déclenche un avertissement jaune.',
                ],
                1 => [
                    'q' => 'Quelle différence entre supprimer les invisibles et l’option ZWNJ ?',
                    'a' => 'L’option retire U+200B, U+2060, U+FEFF, U+00AD et les marques de direction U+200E, U+200F et U+061C. Elle ne touche pas U+200C ni U+200D. Vérifiez le texte mêlant les deux sens d’écriture avant de le copier : supprimer les marques peut changer son affichage.',
                ],
                2 => [
                    'q' => 'Pourquoi une ligne contenant seulement un ZWNJ survit-elle à la suppression des lignes vides ?',
                    'a' => 'C’est volontaire. Une ligne vide ne contient que des espaces, des tabulations ou des espaces Unicode ; le ZWNJ est considéré comme du contenu. Pour supprimer cette ligne, activez d’abord l’option de retrait du ZWNJ.',
                ],
                3 => [
                    'q' => 'Quelles sont les limites ?',
                    'a' => 'Le traitement est limité à 500,000 caractères ; au-delà, le texte est tronqué avec un avertissement. L’aperçu des invisibles affiche au plus 20,000 caractères. Les fins de ligne passent en LF ; si vous devez garder le CRLF Windows, rétablissez-le dans votre éditeur après copie.',
                ],
            ],
        ],
        'ar' => [
            'intro' => 'تؤدّي إزالة الفاصل الفارسي عديم العرض U+200C إلى تحويل «می‌شود» إلى «میشود» و«کتاب‌ها» إلى «کتابها». تحتفظ الأداة بـU+200C وU+200D ما لم تختر صراحةً إزالة محارف التحكّم في الوصل. وتبقى معالجة النصّ داخل متصفّحك.',
            'steps' => [
                0 => 'الصق النصّ في حقل الإدخال. تتجدّد النتيجة المنظّفة أثناء الكتابة دون الحاجة إلى ضغط زر.',
                1 => 'اختر عمليات التنظيف: تقليص الفراغات المتكرّرة، أو قصّ أطراف كل سطر أو النصّ كاملًا، أو تحويل الجدولة إلى 1 أو 2 أو 4 أو 8 مسافات، أو توحيد NBSP ومسافات Unicode.',
                2 => 'يمكنك اختياريًا إزالة الأسطر الفارغة أو جمع النصّ في سطر واحد أو حذف محارف غير مرئية مثل ZWSP وBOM وعلامات الاتجاه.',
                3 => 'فعّل «إظهار المحارف غير المرئية» لترى المسافات والجدولة وفواصل الأسطر وNBSP وZWNJ والمحارف الخفيّة مميّزة برموز ملوّنة.',
                4 => 'راجع عدد المحارف قبل التنظيف وبعده، وعدد المحارف المحذوفة والأسطر وعلامات ZWNJ المتبقّية، ثم انسخ الناتج.',
            ],
            'faq' => [
                0 => [
                    'q' => 'هل تحذف الأداة ZWNJ الفارسية؟',
                    'a' => 'ليس افتراضيًا. يُستثنى U+200C وU+200D من فئات الفراغات، فيبقيان في النصّ. لا يُحذفان إلّا بالخيار المستقلّ لإزالة ZWNJ وZWJ، وعند تفعيله يظهر تحذير أصفر.',
                ],
                1 => [
                    'q' => 'ما الفرق بين حذف المحارف غير المرئية وخيار ZWNJ؟',
                    'a' => 'يحذف خيار المحارف غير المرئية U+200B وU+2060 وU+FEFF وU+00AD وعلامات الاتجاه U+200E وU+200F وU+061C. ولا يحذف U+200C أو U+200D. عاين النصّ المختلط من اليمين إلى اليسار ومن اليسار إلى اليمين قبل نسخه؛ فقد تغيّر إزالة علامات الاتجاه طريقة عرضه.',
                ],
                2 => [
                    'q' => 'لماذا يحتفظ حذف الأسطر الفارغة بسطر لا يحتوي إلا على ZWNJ؟',
                    'a' => 'هذا مقصود. لا يُعدّ السطر فارغًا إلا إذا اقتصر على الفراغات أو الجدولة أو مسافات Unicode. ويُعامل ZWNJ كمحتوى، فيبقى السطر. لحذفه، فعّل أولًا خيار إزالة ZWNJ المستقلّ.',
                ],
                3 => [
                    'q' => 'ما القيود؟',
                    'a' => 'تُعالج الأداة حتى 500,000 محرف؛ ويُقتطع ما زاد مع إظهار تحذير. تعرض معاينة المحارف الخفيّة حتى 20,000 محرف. تُوحَّد نهايات الأسطر إلى LF دائمًا؛ وإذا لزم الاحتفاظ بتنسيق CRLF الخاص بـWindows، فأعِده في محرّرك بعد النسخ.',
                ],
            ],
        ],
        'fa' => [
            'intro' => 'حذف نیم‌فاصلهٔ فارسی U+200C، «می‌شود» را به «میشود» و «کتاب‌ها» را به «کتابها» بدل می‌کند. ابزار U+200C و U+200D را حفظ می‌کند مگر اینکه صریحاً حذف کنترل‌های اتصال را انتخاب کنید. پردازش متن در مرورگر انجام می‌شود.',
            'steps' => [
                'متن را در کادر ورودی بچسبانید؛ خروجی هم‌زمان با تایپ ساخته می‌شود و نیازی به زدن دکمه نیست.',
                'گزینه‌های پاک‌سازی را انتخاب کنید: ادغام فاصله‌های پشت‌سرهم، پیرایش ابتدا و انتهای هر خط، پیرایش کل متن، تبدیل تب به فاصله با عرض ۱، ۲، ۴ یا ۸، و یکسان‌سازی NBSP و فاصله‌های یونیکدی.',
                'در صورت نیاز حذف خطوط خالی، تبدیل کل متن به یک خط، یا حذف نویسه‌های نامرئی مثل ZWSP و BOM و نشانگرهای جهت را فعال کنید.',
                'تیک «نمایش نویسه‌های نامرئی» را بزنید تا فاصله، تب، شکست خط، NBSP، نیم‌فاصله و نویسه‌های نامرئی با نماد رنگی روی خروجی دیده شوند.',
                'آمار پایین صفحه شامل حجم پیش و پس، نویسه‌های حذف‌شده، شمار خط‌ها و تعداد نیم‌فاصله‌های باقی‌مانده را بررسی کنید و بعد خروجی را کپی کنید.',
            ],
            'faq' => [
                ['q' => 'آیا این ابزار نیم‌فاصله‌ی فارسی را حذف می‌کند؟', 'a' => 'نه، به‌صورت پیش‌فرض نه. نیم‌فاصله (U+200C) و U+200D در هیچ‌کدام از قاعده‌های فاصله‌ی این ابزار به‌عنوان «فاصله» شناخته نمی‌شوند و دست‌نخورده باقی می‌مانند. فقط اگر تیک جداگانه‌ی «حذف نیم‌فاصله (پرخطر)» را خودتان بزنید حذف می‌شوند و در همان لحظه هم یک هشدار زرد بالای دکمه‌ها ظاهر می‌شود.'],
                ['q' => 'تفاوت «حذف نویسه‌های نامرئی» با گزینه‌ی نیم‌فاصله چیست؟', 'a' => 'گزینهٔ نویسه‌های نامرئی U+200B، U+2060، U+FEFF، U+00AD و علامت‌های جهت U+200E، U+200F و U+061C را حذف می‌کند. U+200C یا U+200D را حذف نمی‌کند. متن ترکیبی راست‌به‌چپ و چپ‌به‌راست را پیش از کپی بازبینی کنید؛ حذف علامت‌های جهت می‌تواند نمایش را عوض کند.'],
                ['q' => 'چرا خطی که فقط نیم‌فاصله دارد با «حذف خطوط خالی» پاک نمی‌شود؟', 'a' => 'این رفتار عمدی است. خط خالی یعنی خطی که فقط فاصله، تب یا فاصله‌های یونیکدی دارد؛ نیم‌فاصله محتوای متنی حساب می‌شود و آن خط دست‌نخورده می‌ماند. اگر واقعاً می‌خواهید چنین خطی حذف شود، اول باید گزینه‌ی پرخطر حذف نیم‌فاصله را فعال کنید.'],
                ['q' => 'محدودیت‌های ابزار چیست؟', 'a' => 'پردازش تا ۵۰۰٬۰۰۰ نویسه انجام می‌شود و متن بلندتر برش می‌خورد و پیام اخطار نشان داده می‌شود. پیش‌نمایش نویسه‌های نامرئی هم تا ۲۰٬۰۰۰ نویسه رندر می‌شود. ضمناً پایان‌خط‌ها همیشه به LF یکدست می‌شوند، پس اگر فایل شما حتماً باید CRLF ویندوزی داشته باشد، بعد از کپی آن را در ویرایشگر خودتان تنظیم کنید.'],
            ],
        ],
        'en' => [
            'intro' => 'Removing the Persian zero-width non-joiner U+200C changes «می‌شود» to «میشود» and «کتاب‌ها» to «کتابها». The cleaner preserves U+200C and U+200D unless you explicitly choose to remove join controls. Text processing stays in your browser.',
            'steps' => [
                'Paste your text into the input box. The cleaned result is rebuilt as you type, with no button to press.',
                'Pick the cleanup options: collapse repeated spaces, trim each line, trim the whole text, convert tabs to spaces at width 1, 2, 4 or 8, and normalize NBSP and Unicode spaces.',
                'Optionally turn on removing blank lines, joining everything into one line, or stripping invisible characters such as ZWSP, BOM and direction marks.',
                'Tick "Reveal invisible characters" to see spaces, tabs, line breaks, NBSP, ZWNJ and invisibles marked with colored symbols on the output.',
                'Check the stats row (characters before and after, characters removed, line counts and how many ZWNJ survived), then copy the output.',
            ],
            'faq' => [
                ['q' => 'Does this tool delete the Persian ZWNJ?', 'a' => 'Not by default. U+200C and U+200D are deliberately excluded from every whitespace class the cleaner uses, so they pass through untouched. They are only removed if you tick the separate "Remove ZWNJ and ZWJ (risky)" box, and a yellow warning appears the moment you do.'],
                ['q' => 'How is "remove invisible characters" different from the ZWNJ option?', 'a' => 'The invisible-character option removes U+200B, U+2060, U+FEFF, U+00AD and the direction marks U+200E, U+200F and U+061C. It does not remove U+200C or U+200D. Preview mixed right-to-left and left-to-right text before copying, since removing direction marks can change its display.'],
                ['q' => 'Why does "remove blank lines" keep a line that contains only a ZWNJ?', 'a' => 'That is intentional. A line counts as blank only when it contains nothing but spaces, tabs or Unicode spaces; a ZWNJ is treated as real content, so the line survives. To drop such a line you would first have to enable the risky ZWNJ removal option.'],
                ['q' => 'What are the limits?', 'a' => 'Processing is capped at 500,000 characters; longer input is truncated and a warning is shown. The invisible-character preview renders at most 20,000 characters. Line endings are always normalized to LF, so if a file must keep Windows CRLF endings, restore them in your editor after copying.'],
            ],
        ],
        'tr' => [
            'intro' => 'Farsçadaki sıfır genişlikli birleştirmeyen U+200C silinirse «می‌شود» sözcüğü «میشود», «کتاب‌ها» ise «کتابها» olur. Araç U+200C ile U+200D işaretlerini, birleştirme denetimlerini açıkça silmeyi seçmediğiniz sürece korur. Metin tarayıcınızda işlenir.',
            'steps' => [
                'Metni girdi kutusuna yapıştırın. Sonuç siz yazarken yeniden hesaplanır, ayrıca bir düğmeye basmanız gerekmez.',
                'Temizlik seçeneklerini seçin: art arda boşlukları birleştirme, her satırı kırpma, metnin tamamını kırpma, sekmeleri 1, 2, 4 veya 8 genişlikte boşluğa çevirme ve NBSP ile Unicode boşlukları normalleştirme.',
                'İsterseniz boş satırları kaldırma, her şeyi tek satırda birleştirme veya ZWSP, BOM ve yön işaretleri gibi görünmez karakterleri silme seçeneklerini açın.',
                '"Görünmez karakterleri göster" kutusunu işaretleyerek boşluk, sekme, satır sonu, NBSP, ZWNJ ve görünmez karakterleri çıktı üzerinde renkli simgelerle görün.',
                'Alttaki istatistikleri (önceki ve sonraki karakter sayısı, silinen karakterler, satır sayıları ve korunan ZWNJ adedi) kontrol edin, sonra çıktıyı kopyalayın.',
            ],
            'faq' => [
                ['q' => 'Bu araç Farsça ZWNJ karakterini siler mi?', 'a' => 'Varsayılan olarak hayır. U+200C ve U+200D, aracın kullandığı boşluk sınıflarının hiçbirine bilerek dahil edilmemiştir ve dokunulmadan geçer. Yalnızca ayrı duran "ZWNJ ve ZWJ karakterlerini kaldır (riskli)" kutusunu işaretlerseniz silinirler ve o anda sarı bir uyarı görünür.'],
                ['q' => '"Görünmez karakterleri kaldır" seçeneğinin ZWNJ seçeneğinden farkı nedir?', 'a' => 'Görünmez karakter seçeneği U+200B, U+2060, U+FEFF, U+00AD ile yön işaretleri U+200E, U+200F ve U+061C\'yi siler. U+200C veya U+200D\'yi silmez. Yön işaretlerini silmek görünümü değiştirebilir; sağdan sola ve soldan sağa yazının birlikte olduğu metni kopyalamadan önce önizleyin.'],
                ['q' => 'Neden yalnızca ZWNJ içeren bir satır "boş satırları kaldır" ile silinmiyor?', 'a' => 'Bu bilinçli bir davranıştır. Bir satır ancak sadece boşluk, sekme veya Unicode boşluk içeriyorsa boş sayılır; ZWNJ gerçek içerik kabul edilir ve satır korunur. Böyle bir satırı silmek için önce riskli ZWNJ kaldırma seçeneğini açmanız gerekir.'],
                ['q' => 'Aracın sınırları neler?', 'a' => 'İşlem 500.000 karakterle sınırlıdır; daha uzun girdi kısaltılır ve bir uyarı gösterilir. Görünmez karakter önizlemesi en fazla 20.000 karakter çizer. Ayrıca satır sonları her zaman LF olarak normalleştirilir, bu nedenle dosyanız Windows CRLF satır sonlarını korumak zorundaysa kopyaladıktan sonra kendi düzenleyicinizde geri ayarlayın.'],
            ],
        ],
    ],

    'json-tree' => [
        'ru' => [
            'intro' => 'Преобразование JSON в объекты JavaScript может скрыть повторяющиеся поля и снизить точность больших целых. Просмотрщик разбирает исходный текст в браузере, сохраняет порядок из ввода, отмечает повторяющиеся имена и показывает исходные цифры.',
            'steps' => [
                0 => 'Вставьте JSON или нажмите «Пример». Дерево строится через короткую паузу после ввода, без отдельной кнопки.',
                1 => 'Сверху показаны число узлов, глубина, ключи, объекты, массивы и время разбора. При повторяющихся ключах появится оранжевый счётчик.',
                2 => 'Разверните или сверните ветвь кнопкой рядом с ней либо двойным щелчком по строке. Есть команды «Развернуть всё» и «Свернуть всё». Когда дерево в фокусе, работают клавиши со стрелками.',
                3 => 'Поиск подсветит совпадающие ключи и значения. Ветви с результатами раскроются автоматически; переходите между совпадениями по Enter или кнопками со стрелками.',
                4 => 'Выберите узел, чтобы увидеть JSONPath, тип, длину или число дочерних узлов, а затем скопируйте путь или значение.',
            ],
            'faq' => [
                0 => [
                    'q' => 'Загружается ли мой JSON куда-нибудь?',
                    'a' => 'Разбор, отображение, поиск и копирование происходят в браузере; инструмент не отправляет введённый текст. Не вставляйте конфиденциальные данные, если ваша организация не разрешает для них браузерные инструменты или буфер обмена.',
                ],
                1 => [
                    'q' => 'Почему большое число отмечено как небезопасное целое?',
                    'a' => 'Число выходит за безопасный диапазон целых JavaScript, верхняя граница которого — 2^53 минус 1. Инструмент сохраняет исходные цифры для копирования, но JSON.parse может округлить такое значение. Попросите API возвращать идентификаторы строками.',
                ],
                2 => [
                    'q' => 'Можно ли искать с помощью выражения JSONPath?',
                    'a' => 'Нет. Поиск находит текст в именах ключей и значениях без учёта регистра. Показанный JSONPath описывает выбранный узел; уточните синтаксис в программе, куда вставляете путь.',
                ],
                3 => [
                    'q' => 'Какие ограничения у очень больших файлов?',
                    'a' => 'Лимиты: 2 миллиона входных символов, 150,000 узлов, 200 уровней вложенности и 6,000 видимых строк одновременно. Сверните ветви, чтобы увидеть другие строки. Строковые значения длиннее 160 символов сокращены в предпросмотре, но копируются целиком.',
                ],
            ],
        ],
        'az' => [
            'intro' => 'JSON-u JavaScript obyektlərinə çevirmək təkrarlanan üzvləri gizlədə və böyük tam ədədlərin dəqiqliyini azalda bilər. Alət mənbə mətni brauzerdə ayrışdırır, girişdəki ardıcıllığı qoruyur, təkrarlanan açarları işarələyir və ilkin rəqəmləri göstərir.',
            'steps' => [
                0 => 'JSON-u yapışdırın və ya «Nümunə» düyməsinə basın. Yazını dayandırandan az sonra ağac özü qurulur, xüsusi düymə lazım deyil.',
                1 => 'Ağacın üstündə düyün sayı, dərinlik, açarlar, obyektlər, massivlər və ayrışdırma vaxtı göstərilir. Təkrarlanan açarlar varsa, narıncı sayğac görünür.',
                2 => 'Dalı yanındakı açma nişanı və ya sətirə iki dəfə klikləməklə genişləndirin və ya daraldın. Bütün ağac üçün ayrıca açıb-bağlama düymələri var; ağac fokusda olduqda ox düymələri işləyir.',
                3 => 'Axtarış uyğun açarları və dəyərləri vurğulayır. Uyğun budaqlar avtomatik açılır; nəticələr arasında Enter və ya ox düymələri ilə keçin.',
                4 => 'JSONPath, növ, uzunluq və ya alt düyün sayını görmək üçün düyünə klikləyin; sonra yolu və ya dəyəri kopyalayın.',
            ],
            'faq' => [
                0 => [
                    'q' => 'JSON məlumatım harasa yüklənirmi?',
                    'a' => 'Alət ayrışdırma, göstərmə, axtarış və kopyalamanı brauzerdə edir, girdini yükləmir. Təşkilatınız məxfi məlumat üçün brauzer aləti və ya mübadilə buferindən istifadəni qadağan edirsə, həmin məlumatı yapışdırmayın.',
                ],
                1 => [
                    'q' => 'Böyük ədədim niyə təhlükəsiz olmayan tam ədəd kimi göstərilir?',
                    'a' => 'Ədəd yuxarı həddi 2^53 çıx 1 olan JavaScript təhlükəsiz tam ədəd aralığından kənardadır. Alət kopyalama üçün ilkin rəqəmləri saxlayır, amma JSON.parse belə dəyəri yuvarlaqlaşdıra bilər. API-nin identifikatorları mətn kimi göndərməsini istəyin.',
                ],
                2 => [
                    'q' => 'Axtarış sahəsində JSONPath ifadəsi işlətmək olar?',
                    'a' => 'Xeyr. Axtarış açar adları və dəyərlərdə hərf böyüklüyünü nəzərə almadan mətn uyğunluğu tapır. Göstərilən JSONPath seçilmiş düyünü təsvir edir; onu yapışdıracağınız proqramın sintaksisini yoxlayın.',
                ],
                3 => [
                    'q' => 'Çox böyük fayllar üçün hansı məhdudiyyətlər var?',
                    'a' => 'Hədlər 2 milyon girdi simvolu, 150,000 düyün, 200 iç-içə səviyyə və eyni anda 6,000 görünən sətirdir. Başqa sətirlərə yer ayırmaq üçün dalları daraldın. 160 simvoldan uzun mətnlər önizləmədə qısalır, amma tam dəyər kopyalanır.',
                ],
            ],
        ],
        'fr' => [
            'intro' => 'Convertir du JSON en objets JavaScript peut masquer les champs dupliqués et faire perdre de la précision aux grands entiers. Cet outil analyse le texte source dans le navigateur, en conserve l’ordre, signale les doublons et affiche les chiffres d’origine.',
            'steps' => [
                0 => 'Collez le JSON ou cliquez sur « Exemple ». L’arbre se construit peu après la saisie, sans bouton d’exécution.',
                1 => 'Au-dessus de l’arbre figurent les nœuds, la profondeur, les clés, les objets, les tableaux et le temps d’analyse. Un compteur orange s’ajoute en cas de clés en double.',
                2 => 'Ouvrez ou repliez une branche avec son chevron ou en double-cliquant sur sa ligne. Les commandes globales agissent sur tout l’arbre ; les flèches du clavier fonctionnent lorsque l’arbre a le focus.',
                3 => 'Recherchez pour mettre en évidence les clés et valeurs correspondantes. Les branches concernées s’ouvrent automatiquement ; passez d’un résultat à l’autre avec Entrée ou les boutons fléchés.',
                4 => 'Sélectionnez un nœud pour afficher son JSONPath, son type, sa longueur ou son nombre d’enfants, puis copiez le chemin ou la valeur.',
            ],
            'faq' => [
                0 => [
                    'q' => 'Mon JSON est-il envoyé quelque part ?',
                    'a' => 'L’analyse, l’affichage, la recherche et la copie se font dans le navigateur ; l’outil ne téléverse pas la saisie. Évitez de coller des données confidentielles si votre organisation n’autorise pas les outils de navigateur ou le presse-papiers pour ces données.',
                ],
                1 => [
                    'q' => 'Pourquoi mon grand nombre est-il signalé comme un entier non sûr ?',
                    'a' => 'Le nombre sort de la plage des entiers sûrs de JavaScript, dont la borne supérieure vaut 2^53 moins 1. L’outil préserve les chiffres d’origine à la copie ; JSON.parse peut arrondir une telle valeur. Demandez à l’API d’envoyer les identifiants sous forme de chaînes.',
                ],
                2 => [
                    'q' => 'Le champ de recherche accepte-t-il une expression JSONPath ?',
                    'a' => 'Non. La recherche trouve du texte dans les noms de clés et les valeurs sans tenir compte de la casse. Le JSONPath affiché décrit le nœud choisi ; vérifiez la syntaxe requise par le programme où vous le collez.',
                ],
                3 => [
                    'q' => 'Quelles limites s’appliquent aux fichiers très volumineux ?',
                    'a' => 'Les limites sont de 2 millions de caractères en entrée, 150,000 nœuds, 200 niveaux d’imbrication et 6,000 lignes visibles à la fois. Repliez des branches pour afficher d’autres lignes. Les chaînes de plus de 160 caractères sont abrégées à l’écran, mais copiées en entier.',
                ],
            ],
        ],
        'ar' => [
            'intro' => 'قد يخفي تحويل JSON إلى كائنات JavaScript الحقول المكرّرة ويفقد الأعداد الصحيحة الكبيرة بعض دقّتها. يحلّل العارض النصّ الأصلي داخل المتصفّح، ويحافظ على ترتيب الإدخال، ويميّز الأسماء المكرّرة، ويعرض الأرقام الأصلية.',
            'steps' => [
                0 => 'الصق JSON أو اضغط «مثال». تُبنى الشجرة بعد لحظات من توقّفك عن الكتابة، دون زرّ تشغيل.',
                1 => 'اطّلع أعلى الشجرة على عدد العُقد والعمق والمفاتيح والكائنات والمصفوفات وزمن التحليل. يظهر عدّاد برتقالي عند وجود مفاتيح مكرّرة.',
                2 => 'وسّع الفرع أو اطوه بالنقر على سهمه أو بالنقر المزدوج على صفّه. يتيح لك الخياران العامّان توسيع الشجرة أو طيّها بالكامل، وتعمل مفاتيح الأسهم عندما يكون التركيز على الشجرة.',
                3 => 'ابحث لتمييز المفاتيح والقيم المطابِقة. تُفتح الفروع المعنية تلقائيًا؛ واضغط Enter أو أزرار الأسهم للتنقّل بين النتائج.',
                4 => 'انقر على عقدة لعرض JSONPath والنوع والطول أو عدد العُقد الفرعية، ثمّ انسخ المسار أو القيمة.',
            ],
            'faq' => [
                0 => [
                    'q' => 'هل تُرفع بيانات JSON التي أدخلها إلى أي جهة؟',
                    'a' => 'تتمّ عمليات التحليل والعرض والبحث والنسخ في المتصفّح، ولا ترفع الأداة الإدخال. تجنّب لصق البيانات السرّية إذا كانت مؤسستك لا تسمح باستخدام أدوات المتصفّح أو الحافظة مع هذه البيانات.',
                ],
                1 => [
                    'q' => 'لماذا يُشار إلى عددي الكبير على أنه عدد صحيح غير آمن؟',
                    'a' => 'يقع العدد خارج نطاق الأعداد الصحيحة الآمنة في JavaScript، وحدّه الأعلى 2^53 ناقص 1. تحتفظ الأداة بالأرقام الأصلية للنسخ، لكن JSON.parse قد يقرّب قيمة بهذا الحجم. اطلب من API إرسال المعرّفات كسلاسل نصيّة.',
                ],
                2 => [
                    'q' => 'هل يقبل حقل البحث تعبير JSONPath؟',
                    'a' => 'لا. يبحث الحقل عن النصّ داخل أسماء المفاتيح والقيم دون التمييز بين حالة الأحرف. يصف JSONPath المعروض العقدة المحدّدة؛ تحقّق من الصيغة التي يتوقّعها البرنامج الذي ستلصق المسار فيه.',
                ],
                3 => [
                    'q' => 'ما القيود على الملفات الكبيرة جدًا؟',
                    'a' => 'الحدود هي 2 مليون محرف إدخال، و150,000 عقدة، و200 مستوى تداخل، و6,000 صفّ ظاهر دفعة واحدة. اطوِ بعض الفروع لإفساح المجال لصفوف أخرى. تُختصر معاينة السلاسل التي تزيد عن 160 محرفًا، لكن النسخ يعيد القيمة كاملة.',
                ],
            ],
        ],
        'fa' => [
            'intro' => 'تبدیل JSON به شیء JavaScript می‌تواند عضوهای همنام را پنهان کند و دقت عدد صحیح بزرگ را کاهش دهد. ابزار متن مبدأ را در مرورگر تجزیه می‌کند، ترتیب ورودی را نگه می‌دارد، نام‌های تکراری را نشان می‌دهد و رقم‌های اصلی را نمایش می‌دهد.',
            'steps' => [
                'JSON را در کادر ورودی بچسبانید یا دکمهٔ «نمونه» را بزنید؛ درخت بدون دکمهٔ اجرا و با کمی تأخیر پس از تایپ ساخته می‌شود.',
                'نوار آمار بالای درخت تعداد گره، عمق، کلید، شیء، آرایه و زمان تجزیه را نشان می‌دهد و اگر کلید تکراری باشد، پیل نارنجی شمار آن را اضافه می‌کند.',
                'برای باز و بسته کردن هر شاخه روی مثلث کنارش کلیک کنید یا روی سطر دوبار بزنید؛ دکمه‌های «باز کردن همه» و «بستن همه» کل درخت را کنترل می‌کنند و کلیدهای جهت‌دار هم داخل درخت کار می‌کنند.',
                'با جست‌وجو، کلیدها و مقادیر مطابق برجسته می‌شوند. شاخه‌های نتیجه خودکار باز می‌شوند؛ با Enter یا دکمه‌های پیکان میان نتیجه‌ها جابه‌جا شوید.',
                'روی گرهٔ موردنظر کلیک کنید تا مسیر JSONPath و نوع، طول یا تعداد فرزندش پایین صفحه بیاید، سپس «کپی مسیر» یا «کپی مقدار» را بزنید.',
            ],
            'faq' => [
                ['q' => 'آیا JSON من جایی آپلود می‌شود؟', 'a' => 'ابزار تجزیه، نمایش، جست‌وجو و کپی را در مرورگر انجام می‌دهد و ورودی را بارگذاری نمی‌کند. اگر سازمان شما استفاده از ابزار مرورگری یا کلیپ‌بورد را برای دادهٔ محرمانه مجاز نمی‌داند، آن داده را وارد نکنید.'],
                ['q' => 'چرا کنار عدد بزرگم برچسب «صحیح ناامن» خورده؟', 'a' => 'عدد بیرون از محدودهٔ صحیح امن JavaScript است که حد بالای آن 2^53 منهای 1 است. ابزار رقم‌های اصلی را برای کپی حفظ می‌کند، اما JSON.parse ممکن است عددی با این اندازه را گرد کند. برای شناسه‌ها از API بخواهید رشته بفرستد.'],
                ['q' => 'کادر جست‌وجو عبارت JSONPath قبول می‌کند؟', 'a' => 'خیر. جست‌وجو متن را در نام کلیدها و مقدارها بدون توجه به بزرگی و کوچکی حروف پیدا می‌کند. JSONPath نمایشی مسیر گره انتخابی است؛ نحو مورد انتظار برنامهٔ مقصد را بررسی کنید.'],
                ['q' => 'برای فایل‌های خیلی بزرگ چه محدودیتی دارد؟', 'a' => 'سقف‌ها عبارت‌اند از 2 میلیون نویسهٔ ورودی، 150,000 گره، 200 سطح تودرتویی و 6,000 ردیف قابل‌دیدن به‌طور هم‌زمان. شاخه‌ها را ببندید تا جا برای ردیف‌های دیگر باز شود. رشته‌های بلندتر از 160 نویسه در پیش‌نمایش کوتاه‌اند، اما مقدار کامل کپی می‌شود.'],
            ],
        ],
        'en' => [
            'intro' => 'Converting JSON to JavaScript objects can hide duplicate members and lose precision for large integers. This viewer parses the source text in your browser, keeps the order written in the input, marks duplicate names and displays the original digits.',
            'steps' => [
                'Paste your JSON into the input box or hit Sample; the tree builds itself shortly after you stop typing, with no run button to press.',
                'Read the stat pills above the tree: node count, depth, keys, objects, arrays and parse time — plus an orange pill counting duplicate keys when the payload has any.',
                'Expand or collapse a branch by clicking its twisty or double-clicking the row; Expand all and Collapse all handle the whole tree, and the arrow keys work once the tree has focus.',
                'Search to highlight matching keys and values. Matching branches open automatically; use Enter or the arrow buttons to cycle through the results.',
                'Click a node to reveal its JSONPath plus its type, length or child count, then use Copy path or Copy value.',
            ],
            'faq' => [
                ['q' => 'Is my JSON uploaded anywhere?', 'a' => 'The tool parses, renders, searches and copies in your browser; it does not upload the input. Avoid pasting confidential data if your organization does not allow browser tools or clipboard use for that data.'],
                ['q' => 'Why is my large number tagged as an unsafe int?', 'a' => 'The number is outside JavaScript’s safe integer range, whose upper bound is 2^53 minus 1. Here the original digits are preserved for copying, but JSON.parse can round a value of that size. For identifiers, ask the API to send a string.'],
                ['q' => 'Can the search box take a JSONPath expression?', 'a' => 'No. Search matches text within key names and values without distinguishing case. The displayed JSONPath describes the selected node; check the syntax expected by the program where you paste it.'],
                ['q' => 'What are the limits on very large files?', 'a' => 'The limits are 2 million input characters, 150,000 nodes, 200 nesting levels and 6,000 visible rows at once. Collapse branches to make room for other rows. Strings longer than 160 characters are shortened in the preview, but copying returns the full value.'],
            ],
        ],
        'tr' => [
            'intro' => 'JSON\'u JavaScript nesnelerine dönüştürmek yinelenen üyeleri gizleyebilir ve büyük tam sayılarda duyarlığı kaybettirebilir. Görüntüleyici kaynak metni tarayıcınızda ayrıştırır, girişteki sırayı korur, yinelenen adları işaretler ve özgün rakamları gösterir.',
            'steps' => [
                'JSON verinizi girdi kutusuna yapıştırın ya da Örnek düğmesine basın; yazmayı bıraktıktan kısa süre sonra ağaç kendiliğinden oluşur, ayrıca bir çalıştır düğmesi yoktur.',
                'Ağacın üstündeki istatistik rozetlerini okuyun: düğüm sayısı, derinlik, anahtar, nesne, dizi ve ayrıştırma süresi; yinelenen anahtar varsa turuncu bir rozet bunların sayısını gösterir.',
                'Bir dalı açmak veya kapatmak için yanındaki oka tıklayın ya da satıra çift tıklayın; Tümünü aç ve Tümünü kapat düğmeleri ağacın tamamını yönetir, ağaç odaktayken ok tuşları da çalışır.',
                'Eşleşen anahtar ve değerleri vurgulamak için arayın. Eşleşen dallar otomatik açılır; sonuçlar arasında Enter veya ok düğmeleriyle gezinin.',
                'Bir düğüme tıklayarak JSONPath yolunu ve türünü, uzunluğunu veya alt öğe sayısını görün, sonra Yolu kopyala ya da Değeri kopyala düğmesini kullanın.',
            ],
            'faq' => [
                ['q' => 'JSON verim bir yere yükleniyor mu?', 'a' => 'Araç ayrıştırma, görüntüleme, arama ve kopyalamayı tarayıcıda yapar; girdiyi yüklemez. Kuruluşunuz gizli veri için tarayıcı aracı veya pano kullanımına izin vermiyorsa bu verileri yapıştırmayın.'],
                ['q' => 'Büyük sayım neden güvensiz tam sayı olarak etiketlendi?', 'a' => 'Sayı, üst sınırı 2^53 eksi 1 olan JavaScript güvenli tam sayı aralığının dışındadır. Burada özgün rakamlar kopyalamak için korunur, fakat JSON.parse bu boyuttaki bir değeri yuvarlayabilir. Tanımlayıcıları API\'den dize olarak isteyin.'],
                ['q' => 'Arama kutusuna JSONPath ifadesi yazılabilir mi?', 'a' => 'Hayır. Arama, anahtar adları ve değerlerin içinde büyük-küçük harf ayrımı yapmadan eşleşme bulur. Gösterilen JSONPath seçilen düğümü tanımlar; yapıştıracağınız aracın söz dizimini kontrol edin.'],
                ['q' => 'Çok büyük dosyalarda sınırlar neler?', 'a' => 'Sınırlar 2 milyon girdi karakteri, 150,000 düğüm, 200 iç içe düzey ve aynı anda 6,000 görünür satırdır. Başka satırlara yer açmak için dalları daraltın. 160 karakterden uzun dizeler önizlemede kısalır ancak kopyalanırken tam değer alınır.'],
            ],
        ],
    ],

    'image-cropper' => [
        'ru' => [
            'intro' => 'Предварительный просмотр на экране уменьшается до 1400 px для плавного перетаскивания, но само кадрирование всегда выполняется из исходного файла в полном разрешении. Уменьшенный просмотр не приводит к потере пикселей при кадрировании. Вся обработка выполняется на Canvas в браузере, файл не покидает устройство.',
            'steps' => [
                'Перетащите изображение в область с пунктирной рамкой или нажмите «Выбрать изображение».',
                'Выберите соотношение сторон: свободное, 1:1, 4:3 или 16:9.',
                'Перетащите белую рамку для перемещения и используйте восемь маркеров для изменения размера; позиция и размер результата обновляются под изображением в реальном времени.',
                'Выберите PNG или JPEG и нажмите кнопку скачивания — файл сохранится с именем наподобие cropped-800x600.png.',
            ],
            'faq' => [
                ['q' => 'Ухудшается ли качество изображения при кадрировании?', 'a' => 'Нет. Предварительный просмотр уменьшен только для отображения; кадр берётся из оригинала с сохранением плотности пикселей. Лишь JPEG добавляет сжатие с качеством около 92%.'],
                ['q' => 'Сохраняется ли прозрачность?', 'a' => 'Да, в формате PNG. У JPEG нет альфа-канала, поэтому прозрачные участки перед сохранением заполняются белым цветом.'],
                ['q' => 'Можно ли повернуть, отразить, приблизить или изменить размер результата?', 'a' => 'Нет. Инструмент только кадрирует: поворот, отражение, масштабирование просмотра и изменение размера результата не предусмотрены; минимальная рамка составляет около 4% короткой стороны изображения.'],
                ['q' => 'Загружается ли мой файл куда-либо?', 'a' => 'Нет. Изображение считывается через FileReader и обрабатывается локально на Canvas; на наш сервер ничего не отправляется.'],
            ],
        ],
        'az' => [
            'intro' => 'Ekrandakı önizləmə sürükləmənin rahat olması üçün ən çox 1400 px ölçüsünə kiçildilir, lakin kəsmə həmişə orijinal fayldan tam ayırdetmə ilə aparılır. Kiçildilmiş önizləmədə kəsmək piksel itkisinə səbəb olmur. Bütün əməliyyat brauzerdə Canvas üzərində aparılır və fayl cihazınızdan çıxmır.',
            'steps' => [
                'Şəkli kəsik xətli sahəyə sürükləyin və ya Şəkil seç düyməsini basın.',
                'Tərəf nisbətini seçin: sərbəst, 1:1, 4:3 və ya 16:9.',
                'Ağ çərçivəni sürükləyərək yerini dəyişin, səkkiz tutacaqla ölçüsünü tənzimləyin; kəsmə mövqeyi və nəticənin ölçüsü şəklin altında dərhal yenilənir.',
                'PNG və ya JPEG seçib endirmə düyməsini basın — fayl cropped-800x600.png kimi adla saxlanılır.',
            ],
            'faq' => [
                ['q' => 'Kəsmək şəklin keyfiyyətini azaldırmı?', 'a' => 'Xeyr. Önizləmə yalnız göstərilmək üçün kiçildilir; kəsilən hissə orijinal şəkildən götürülür və piksel sıxlığı qorunur. Yalnız JPEG təxminən 92% keyfiyyətlə sıxılır.'],
                ['q' => 'Şəffaflıq saxlanılırmı?', 'a' => 'PNG nəticəsində bəli. JPEG formatında alfa kanalı yoxdur, ona görə şəffaf sahələr fayl yazılmazdan əvvəl ağ rənglə doldurulur.'],
                ['q' => 'Nəticəni döndərə, əks etdirə, yaxınlaşdıra və ya ölçüsünü dəyişə bilərəmmi?', 'a' => 'Xeyr. Alət yalnız kəsir — döndərmə, güzgü əksi, yaxınlaşdırma və nəticənin ölçüsünü dəyişmək yoxdur; ən kiçik çərçivə şəklin qısa tərəfinin təxminən 4%-idir.'],
                ['q' => 'Faylım harasa yüklənirmi?', 'a' => 'Xeyr. Şəkil FileReader ilə oxunur və yerli olaraq Canvas üzərində emal edilir; serverimizə heç nə göndərilmir.'],
            ],
        ],
        'fr' => [
            'intro' => 'L’aperçu à l’écran est réduit à 1400 px au maximum pour garder un déplacement fluide, mais le recadrage est toujours effectué à la résolution originale. Recadrer un aperçu réduit ne supprime pas de pixels supplémentaires. Tout se fait sur un Canvas dans votre navigateur : le fichier reste sur votre appareil.',
            'steps' => [
                'Déposez une image dans la zone en pointillés ou cliquez sur Choisir une image.',
                'Choisissez le rapport d’aspect : libre, 1:1, 4:3 ou 16:9.',
                'Faites glisser le cadre blanc pour le déplacer et utilisez les huit poignées pour le redimensionner ; la position du recadrage et les dimensions finales s’actualisent sous l’image.',
                'Choisissez PNG ou JPEG, puis téléchargez : le fichier porte un nom comme cropped-800x600.png.',
            ],
            'faq' => [
                ['q' => 'Le recadrage réduit-il la qualité de l’image ?', 'a' => 'Non. L’aperçu est réduit uniquement pour l’affichage ; le recadrage est extrait de l’image originale et conserve sa densité de pixels. Seul le JPEG applique une compression, à environ 92% de qualité.'],
                ['q' => 'La transparence est-elle conservée ?', 'a' => 'Oui avec une sortie PNG. Le JPEG ne possède pas de canal alpha : les zones transparentes sont remplies de blanc avant l’enregistrement du fichier.'],
                ['q' => 'Puis-je faire pivoter, retourner, zoomer ou redimensionner le résultat ?', 'a' => 'Non. Cet outil ne fait que recadrer : il ne permet ni rotation, ni symétrie, ni zoom, ni redimensionnement du résultat ; le plus petit cadre représente environ 4% du côté le plus court de l’image.'],
                ['q' => 'Mon fichier est-il téléversé quelque part ?', 'a' => 'Non. L’image est lue par FileReader et traitée localement sur un Canvas ; rien n’est envoyé à notre serveur.'],
            ],
        ],
        'ar' => [
            'intro' => 'تُصغّر معاينة الشاشة إلى 1400 px كحد أقصى ليبقى السحب سلسًا، لكن القص الفعلي يتم دائمًا من الملف الأصلي بدقته الكاملة. لا يؤدي القص من المعاينة المصغّرة إلى فقدان وحدات بكسل إضافية. تتم المعالجة بالكامل على Canvas داخل متصفحك، فلا يغادر الملف جهازك.',
            'steps' => [
                'أسقط صورة في المنطقة ذات الإطار المتقطع أو انقر على اختيار صورة.',
                'اختر نسبة الأبعاد: حرة، 1:1 أو 4:3 أو 16:9.',
                'اسحب الإطار الأبيض لتغيير موضعه واستخدم المقابض الثمانية لتغيير حجمه؛ يُحدّث موضع القص وأبعاد الناتج فورًا أسفل الصورة.',
                'اختر PNG أو JPEG ثم انقر على التنزيل؛ يُحفظ الملف باسم مثل cropped-800x600.png.',
            ],
            'faq' => [
                ['q' => 'هل يقلّل القص جودة الصورة؟', 'a' => 'لا. تُصغّر المعاينة للعرض فقط، ويُقتطع الجزء من الصورة الأصلية مع الحفاظ على كثافة البكسل. يضيف JPEG وحده ضغطًا بجودة تقارب 92%.'],
                ['q' => 'هل تبقى الشفافية محفوظة؟', 'a' => 'نعم عند اختيار PNG. لا يتضمن JPEG قناة ألفا، لذا تُملأ المناطق الشفافة بالأبيض قبل حفظ الملف.'],
                ['q' => 'هل يمكنني تدوير الناتج أو عكسه أو تكبيره أو تغيير حجمه؟', 'a' => 'لا. تقتصر الأداة على القص، ولا تدعم التدوير أو الانعكاس أو التكبير أو تغيير حجم الناتج؛ ويبلغ أصغر إطار نحو 4% من طول الضلع الأقصر للصورة.'],
                ['q' => 'هل يُرفع ملفي إلى أي مكان؟', 'a' => 'لا. تُقرأ الصورة باستخدام FileReader وتُعالج محليًا على Canvas؛ ولا يُرسل شيء إلى خادمنا.'],
            ],
        ],
        'fa' => [
            'intro' => 'پیش‌نمایش این ابزار برای روان ماندن کار تا حداکثر ۱۴۰۰ پیکسل کوچک می‌شود، اما برش نهایی همیشه از فایل اصلی و با رزولوشن کامل گرفته می‌شود. تصور رایج این است که چون کادر را روی یک پیش‌نمایش کوچک کشیده‌اید، خروجی هم کم‌کیفیت می‌شود؛ این‌طور نیست. کل کار داخل مرورگر و روی Canvas انجام می‌شود و فایل شما به هیچ سروری فرستاده نمی‌شود.',
            'steps' => [
                'تصویر را روی کادر نقطه‌چین رها کنید یا روی «انتخاب تصویر» بزنید.',
                'نسبت ابعاد را از میان آزاد، ۱:۱، ۴:۳ یا ۱۶:۹ انتخاب کنید.',
                'کادر سفید را بکشید تا جابه‌جا شود و با هشت دستگیره اندازه‌اش را تنظیم کنید؛ موقعیت و ابعاد خروجی لحظه‌ای زیر تصویر نمایش داده می‌شود.',
                'قالب PNG یا JPEG را انتخاب کنید و روی دانلود بزنید؛ فایل با نامی مثل cropped-800x600.png ذخیره می‌شود.',
            ],
            'faq' => [
                ['q' => 'آیا برش باعث افت کیفیت تصویر می‌شود؟', 'a' => 'نه. پیش‌نمایش فقط برای نمایش کوچک شده و برش از فایل اصلی برداشته می‌شود، پس تراکم پیکسل خروجی همان تصویر ورودی است. تنها در حالت JPEG فشرده‌سازی با کیفیت حدود ۹۲ درصد اعمال می‌شود.'],
                ['q' => 'شفافیت تصویر حفظ می‌شود؟', 'a' => 'در خروجی PNG بله. اگر JPEG بگیرید، چون این قالب کانال آلفا ندارد، ناحیه‌های شفاف با رنگ سفید پر می‌شوند.'],
                ['q' => 'می‌توانم تصویر را بچرخانم، آینه کنم یا ابعاد خروجی را تغییر بدهم؟', 'a' => 'خیر. این ابزار فقط برش می‌دهد؛ چرخش، آینه‌کردن، زوم و تغییر اندازه ندارد و کوچک‌ترین کادر ممکن حدود ۴ درصد ضلع کوتاه‌تر تصویر است.'],
                ['q' => 'فایل من جایی آپلود می‌شود؟', 'a' => 'خیر. تصویر با FileReader در مرورگر خوانده و روی Canvas پردازش می‌شود؛ هیچ داده‌ای به سرور ما ارسال نمی‌شود.'],
            ],
        ],
        'en' => [
            'intro' => 'The on-screen preview is downscaled to at most 1400 px so dragging stays smooth, but the actual crop is always taken from the original file at full resolution. People often assume that cropping a scaled preview throws away pixels — it does not. Everything runs on a Canvas inside your browser, so the file never leaves your machine.',
            'steps' => [
                'Drop an image onto the dashed area, or click Choose image.',
                'Pick an aspect ratio: Free, 1:1, 4:3 or 16:9.',
                'Drag the white frame to reposition it and use the eight handles to resize; the crop position and output size update live below the image.',
                'Choose PNG or JPEG, then click download — the file is saved as something like cropped-800x600.png.',
            ],
            'faq' => [
                ['q' => 'Does cropping reduce image quality?', 'a' => 'No. The preview is only scaled for display; the crop is copied from the original image, so the output keeps the same pixel density. Only JPEG adds compression, at roughly 92% quality.'],
                ['q' => 'Is transparency preserved?', 'a' => 'With PNG output, yes. JPEG has no alpha channel, so transparent areas are filled with white before the file is written.'],
                ['q' => 'Can I rotate, flip, zoom or resize the result?', 'a' => "No. This tool only crops — there is no rotation, mirroring, zoom or output resizing, and the smallest possible frame is about 4% of the image's shorter side."],
                ['q' => 'Is my file uploaded anywhere?', 'a' => 'No. The image is read with FileReader and processed on a Canvas locally; nothing is sent to our server.'],
            ],
        ],
        'tr' => [
            'intro' => 'Ekrandaki önizleme, sürükleme akıcı kalsın diye en fazla 1400 piksele küçültülür; ancak kırpma her zaman orijinal dosyadan tam çözünürlükte alınır. Küçültülmüş bir önizleme üzerinde kırpınca piksel kaybedildiği sanılır, oysa durum böyle değildir. Tüm işlem tarayıcı içinde Canvas üzerinde yapılır ve dosya cihazınızdan çıkmaz.',
            'steps' => [
                'Görseli kesik çizgili alana bırakın veya Görsel seç düğmesine tıklayın.',
                'En boy oranını seçin: Serbest, 1:1, 4:3 veya 16:9.',
                'Beyaz çerçeveyi sürükleyerek konumlandırın ve sekiz tutamaçla boyutlandırın; kırpma konumu ile çıktı boyutu görselin altında anlık güncellenir.',
                'PNG veya JPEG seçip indirin; dosya cropped-800x600.png benzeri bir adla kaydedilir.',
            ],
            'faq' => [
                ['q' => 'Kırpmak görsel kalitesini düşürür mü?', 'a' => 'Hayır. Önizleme yalnızca gösterim için küçültülür, kırpma orijinal görselden alınır ve piksel yoğunluğu korunur. Sadece JPEG seçilirse yaklaşık yüzde 92 kalitede sıkıştırma uygulanır.'],
                ['q' => 'Saydamlık korunur mu?', 'a' => 'PNG çıktısında evet. JPEG biçiminde alfa kanalı bulunmadığı için saydam alanlar beyazla doldurulur.'],
                ['q' => 'Görseli döndürebilir, aynalayabilir veya boyutunu değiştirebilir miyim?', 'a' => 'Hayır. Bu araç yalnızca kırpar; döndürme, aynalama, yakınlaştırma veya çıktı boyutlandırma yoktur ve en küçük çerçeve, kısa kenarın yaklaşık yüzde 4 kadarıdır.'],
                ['q' => 'Dosyam bir yere yükleniyor mu?', 'a' => 'Hayır. Görsel FileReader ile okunur ve Canvas üzerinde yerel olarak işlenir; sunucumuza hiçbir veri gönderilmez.'],
            ],
        ],
    ],
];
