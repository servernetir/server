@extends('layouts.site')
@php
    // Keep the campaign text scoped to this landing page. The shared Studio and model pages use their own dictionaries.
    $showcaseLocale = $marketLocale ?? app()->getLocale();
    $showcase = [
        'fa' => [
            'title' => 'استودیوی هوش مصنوعی سرورنت | مدل‌ها، قیمت توکن و API',
            'headline' => 'استودیوی هوش مصنوعی',
            'brand' => 'سرورنت',
            'intro' => 'در مرورگر با هوش مصنوعی گفتگو کنید، متن بنویسید، تصویر و ویدئو بسازید یا با یک پیام طراحی سایتتان را شروع کنید.',
            'wallet' => 'با حساب سرورنت یا گوگل وارد شوید. هزینه از کیف پول سرورنت و بر اساس مصرف مدل محاسبه می‌شود.',
            'jump' => 'مدل‌ها، قیمت و API',
            'preview' => 'نمونهٔ استودیو',
            'alt' => 'فنجان اسپرسو روی سنگ با نور آبی و فیروزه‌ای',
            'image' => 'تصویر',
            'text' => 'متن',
            'site' => 'وب‌سایت',
            'imagePrompt' => 'برای منوی کافه، از یک فنجان اسپرسو روی سنگ با نور آبی و فیروزه‌ای عکس تبلیغاتی بساز.',
            'textPrompt' => 'برای عکس اسپرسوی کافه، یک کپشن کوتاه و صمیمی بنویس که مشتری را به استراحت دعوت کند.',
            'sitePrompt' => 'برای کافه یک صفحهٔ تیره با عکس اسپرسو، تیتر کوتاه و دکمهٔ نمایش منو طراحی کن.',
            'caption' => 'چند دقیقه برای خودت',
            'body' => 'گوشی رو برگردون، به عطر قهوه فرصت بده. اسپرسوت روی میزه.',
            'menu' => 'دیدن منو',
            'copy' => 'کپی درخواست',
            'hint' => 'درخواست را کپی کنید و در استودیو بچسبانید. نمایش نمونه‌ها رایگان است.',
            'more' => 'آشنایی با استودیو',
            'guide' => 'نصب نسخهٔ وب',
            'catalog' => 'مدل‌ها و هزینهٔ مصرف',
            'calc' => 'محاسبهٔ هزینهٔ توکن',
            'rates' => 'مدل‌های متنی برای توکن‌های ورودی و خروجی نرخ جداگانه دارند. برای تصویر، ویدئو و صدا، واحد محاسبه و نرخ را در صفحهٔ مدل ببینید.',
            'docs' => 'مستندات API',
            'models' => 'همهٔ مدل‌ها',
            'examples' => 'نمونه‌کدهای اتصال',
            'key' => 'مدیریت کلید API',
            'pause' => 'توقف حرکت پس‌زمینه',
        ],
        'en' => [
            'title' => 'ServerNet AI Studio | Models, token pricing and API',
            'headline' => 'ServerNet',
            'brand' => 'AI Studio',
            'intro' => 'Chat with AI, write copy, create images and videos, or start building a website with a message. All in your browser.',
            'wallet' => 'Sign in with ServerNet or Google. Model usage is charged to your ServerNet wallet.',
            'jump' => 'Models, pricing & API',
            'preview' => 'Studio examples',
            'alt' => 'Espresso on stone under blue and turquoise light',
            'image' => 'Image',
            'text' => 'Writing',
            'site' => 'Website',
            'imagePrompt' => 'Create a café menu photo of an espresso on a stone slab with blue and turquoise lighting.',
            'textPrompt' => 'Write a short, friendly caption for this espresso photo inviting customers to take a break.',
            'sitePrompt' => 'Design a dark café homepage with an espresso photo, a short headline and a menu button.',
            'caption' => 'A moment to yourself',
            'body' => 'Turn your phone face down. Take in the aroma. Your espresso is on the table.',
            'menu' => 'View menu',
            'copy' => 'Copy prompt',
            'hint' => 'Copy a prompt and paste it into Studio. Browsing these examples is free.',
            'more' => 'Explore Studio',
            'guide' => 'Install the web app',
            'catalog' => 'Models and usage costs',
            'calc' => 'Estimate token costs',
            'rates' => 'Text models price input and output tokens separately. For images, video and audio, check each model’s page for its billing unit and rate.',
            'docs' => 'API documentation',
            'models' => 'All models',
            'examples' => 'Code examples',
            'key' => 'Manage API keys',
            'pause' => 'Pause background animation',
        ],
        'tr' => [
            'title' => 'ServerNet Yapay Zekâ Stüdyosu | Modeller, token fiyatları ve API',
            'headline' => 'ServerNet',
            'brand' => 'Yapay Zekâ Stüdyosu',
            'intro' => 'Tarayıcınızda yapay zekâyla sohbet edin, metin yazın, görsel ve video oluşturun ya da tek mesajla sitenizi tasarlamaya başlayın.',
            'wallet' => 'ServerNet veya Google ile giriş yapın. Kullanım ücreti seçtiğiniz modele göre ServerNet cüzdanınızdan düşülür.',
            'jump' => 'Modeller, fiyatlar ve API',
            'preview' => 'Stüdyo örnekleri',
            'alt' => 'Taş üzerinde mavi ve turkuaz ışıkla aydınlatılmış espresso',
            'image' => 'Görsel',
            'text' => 'Metin',
            'site' => 'Web sitesi',
            'imagePrompt' => 'Kafe menüsü için taş üzerinde, mavi ve turkuaz ışıklı bir espresso fotoğrafı oluştur.',
            'textPrompt' => 'Espresso fotoğrafı için müşterileri molaya davet eden kısa ve samimi bir açıklama yaz.',
            'sitePrompt' => 'Kafe için espresso fotoğraflı, kısa başlıklı ve menü düğmeli koyu temalı bir ana sayfa tasarla.',
            'caption' => 'Kendine bir an ayır',
            'body' => 'Telefonu ters çevir. Kahvenin kokusunu içine çek. Espresson masada.',
            'menu' => 'Menüyü gör',
            'copy' => 'İstemi kopyala',
            'hint' => 'İstemi kopyalayıp Stüdyo’ya yapıştırın. Örnekleri incelemek ücretsizdir.',
            'more' => 'Stüdyoyu keşfet',
            'guide' => 'Web uygulamasını yükle',
            'catalog' => 'Modeller ve kullanım ücretleri',
            'calc' => 'Token maliyetini hesapla',
            'rates' => 'Metin modellerinde giriş ve çıkış tokenları ayrı fiyatlandırılır. Görsel, video ve ses için birimi ve ücreti model sayfasında görebilirsiniz.',
            'docs' => 'API belgeleri',
            'models' => 'Tüm modeller',
            'examples' => 'Kod örnekleri',
            'key' => 'API anahtarlarını yönet',
            'pause' => 'Arka plan hareketini duraklat',
        ],
        'az' => [
            'title' => 'ServerNet süni intellekt studiyası | Modellər, token qiymətləri və API',
            'headline' => 'ServerNet',
            'brand' => 'Süni intellekt studiyası',
            'intro' => 'Brauzerdə süni intellektlə söhbət edin, mətn yazın, şəkil və video yaradın və ya bir mesajla saytınızın dizaynına başlayın.',
            'wallet' => 'ServerNet və ya Google hesabı ilə daxil olun. Modelin istifadə haqqı ServerNet pul kisənizdən çıxılır.',
            'jump' => 'Modellər, qiymətlər və API',
            'preview' => 'Studiya nümunələri',
            'alt' => 'Göy və firuzəyi işıq altında daş üzərində espresso',
            'image' => 'Şəkil',
            'text' => 'Mətn',
            'site' => 'Sayt',
            'imagePrompt' => 'Kafenin menyusu üçün daş üzərində göy və firuzəyi işıqla işıqlandırılmış espresso fotosu yarat.',
            'textPrompt' => 'Espresso fotosu üçün müştəriləri fasiləyə dəvət edən qısa və səmimi mətn yaz.',
            'sitePrompt' => 'Kafe üçün espresso fotosu, qısa başlıq və menyu düyməsi olan tünd rəngli ana səhifə hazırla.',
            'caption' => 'Özünə bir an ayır',
            'body' => 'Telefonu üzüaşağı qoy. Qəhvənin ətrini duy. Espresson masadadır.',
            'menu' => 'Menyuya bax',
            'copy' => 'Sorğunu köçür',
            'hint' => 'Sorğunu köçürüb Studiyaya yapışdırın. Nümunələrə baxmaq pulsuzdur.',
            'more' => 'Studiya ilə tanış olun',
            'guide' => 'Veb tətbiqini quraşdırın',
            'catalog' => 'Modellər və istifadə haqqı',
            'calc' => 'Token xərcini hesabla',
            'rates' => 'Mətn modellərində giriş və çıxış tokenləri ayrı qiymətləndirilir. Şəkil, video və səs üçün hesablama vahidi və tarif modelin səhifəsində göstərilir.',
            'docs' => 'API sənədləri',
            'models' => 'Bütün modellər',
            'examples' => 'Kod nümunələri',
            'key' => 'API açarlarını idarə et',
            'pause' => 'Fon animasiyasını dayandır',
        ],
        'ar' => [
            'title' => 'استوديو الذكاء الاصطناعي من سيرفرنت | النماذج وأسعار الرموز وواجهة API',
            'headline' => 'استوديو الذكاء الاصطناعي',
            'brand' => 'من سيرفرنت',
            'intro' => 'تحدّث مع الذكاء الاصطناعي واكتب النصوص وأنشئ الصور ومقاطع الفيديو، أو ابدأ تصميم موقعك برسالة واحدة من متصفحك.',
            'wallet' => 'سجّل الدخول بحساب سيرفرنت أو Google. تُخصم التكلفة من محفظة سيرفرنت حسب استخدامك للنموذج.',
            'jump' => 'النماذج والأسعار وواجهة API',
            'preview' => 'أمثلة من الاستوديو',
            'alt' => 'فنجان إسبريسو على لوح حجري بإضاءة زرقاء وفيروزية',
            'image' => 'صورة',
            'text' => 'نص',
            'site' => 'موقع',
            'imagePrompt' => 'أنشئ صورة لقائمة المقهى يظهر فيها فنجان إسبريسو على لوح حجري بإضاءة زرقاء وفيروزية.',
            'textPrompt' => 'اكتب تعليقًا قصيرًا وودودًا لصورة الإسبريسو يدعو الزبائن إلى أخذ استراحة.',
            'sitePrompt' => 'صمّم صفحة رئيسية داكنة للمقهى مع صورة إسبريسو وعنوان قصير وزر لعرض القائمة.',
            'caption' => 'لحظة لك وحدك',
            'body' => 'ضع هاتفك جانبًا واستمتع برائحة القهوة. فنجان الإسبريسو بانتظارك على الطاولة.',
            'menu' => 'عرض القائمة',
            'copy' => 'نسخ الطلب',
            'hint' => 'انسخ الطلب والصقه في الاستوديو. تصفّح الأمثلة مجاني.',
            'more' => 'تعرّف على الاستوديو',
            'guide' => 'تثبيت تطبيق الويب',
            'catalog' => 'النماذج وتكلفة الاستخدام',
            'calc' => 'احسب تكلفة الرموز',
            'rates' => 'لنماذج النصوص أسعار منفصلة لرموز الإدخال والإخراج. راجع صفحة كل نموذج لمعرفة وحدة التسعير وتكلفة الصور والفيديو والصوت.',
            'docs' => 'وثائق واجهة API',
            'models' => 'كل النماذج',
            'examples' => 'أمثلة برمجية',
            'key' => 'إدارة مفاتيح API',
            'pause' => 'إيقاف حركة الخلفية مؤقتًا',
        ],
        'ru' => [
            'title' => 'Студия ИИ ServerNet | Модели, цены на токены и API',
            'headline' => 'Студия ИИ',
            'brand' => 'ServerNet',
            'intro' => 'Общайтесь с ИИ, пишите тексты, создавайте изображения и видео или начните работу над сайтом с одного сообщения в браузере.',
            'wallet' => 'Войдите через ServerNet или Google. Стоимость работы с моделью списывается с кошелька ServerNet по мере использования.',
            'jump' => 'Модели, цены и API',
            'preview' => 'Примеры в Студии',
            'alt' => 'Чашка эспрессо на камне в синем и бирюзовом свете',
            'image' => 'Фото',
            'text' => 'Текст',
            'site' => 'Сайт',
            'imagePrompt' => 'Создай для меню кафе фото чашки эспрессо на камне с синей и бирюзовой подсветкой.',
            'textPrompt' => 'Напиши короткую дружелюбную подпись к фото эспрессо. Предложи гостям сделать перерыв.',
            'sitePrompt' => 'Разработай главную страницу кафе в тёмных тонах с фото эспрессо, коротким заголовком и кнопкой меню.',
            'caption' => 'Минута для себя',
            'body' => 'Положи телефон экраном вниз. Вдохни аромат кофе. Твой эспрессо уже на столе.',
            'menu' => 'Открыть меню',
            'copy' => 'Копировать запрос',
            'hint' => 'Скопируйте запрос и вставьте в Студию. Просмотр примеров бесплатный.',
            'more' => 'О Студии',
            'guide' => 'Установить веб-приложение',
            'catalog' => 'Модели и стоимость использования',
            'calc' => 'Рассчитать стоимость токенов',
            'rates' => 'В текстовых моделях входные и выходные токены оплачиваются отдельно. Для изображений, видео и звука единицы расчёта и тарифы указаны на странице модели.',
            'docs' => 'Документация API',
            'models' => 'Все модели',
            'examples' => 'Примеры кода',
            'key' => 'Управление ключами API',
            'pause' => 'Приостановить анимацию фона',
        ],
        'fr' => [
            'title' => 'Studio IA ServerNet | Modèles, prix des tokens et API',
            'headline' => 'Studio IA',
            'brand' => 'ServerNet',
            'intro' => 'Discutez avec l’IA, rédigez du contenu, créez des images et des vidéos ou lancez la conception de votre site en un message, dans votre navigateur.',
            'wallet' => 'Connectez-vous avec ServerNet ou Google. Le coût est débité de votre portefeuille ServerNet selon l’utilisation du modèle.',
            'jump' => 'Modèles, tarifs et API',
            'preview' => 'Exemples dans Studio',
            'alt' => 'Tasse d’expresso sur une pierre éclairée de bleu et de turquoise',
            'image' => 'Image',
            'text' => 'Texte',
            'site' => 'Site web',
            'imagePrompt' => 'Crée une photo pour le menu du café avec un expresso sur une pierre sous une lumière bleue et turquoise.',
            'textPrompt' => 'Écris une légende courte et chaleureuse pour cette photo d’expresso et invite les clients à faire une pause.',
            'sitePrompt' => 'Conçois une page d’accueil sombre pour un café avec une photo d’expresso, un titre court et un bouton pour le menu.',
            'caption' => 'Un instant pour vous',
            'body' => 'Posez votre téléphone. Respirez le parfum du café. Votre expresso est servi.',
            'menu' => 'Voir le menu',
            'copy' => 'Copier la consigne',
            'hint' => 'Copiez la consigne et collez-la dans Studio. La consultation des exemples est gratuite.',
            'more' => 'Découvrir Studio',
            'guide' => 'Installer l’application web',
            'catalog' => 'Modèles et coût d’utilisation',
            'calc' => 'Estimer le coût des tokens',
            'rates' => 'Les tokens d’entrée et de sortie des modèles de texte sont facturés séparément. Pour les images, la vidéo et l’audio, consultez l’unité et le tarif sur la fiche du modèle.',
            'docs' => 'Documentation API',
            'models' => 'Tous les modèles',
            'examples' => 'Exemples de code',
            'key' => 'Gérer les clés API',
            'pause' => 'Mettre en pause l’animation de fond',
        ],
    ][$showcaseLocale];
    $studioAvailable = app(\App\Services\Studio\StudioAuthorization::class)->configured();
    $modes = [
        'image' => 'M4 4h16v16H4z M4 16l5-5 4 4 3-3 4 4 M15 8a1 1 0 1 0 2 0 1 1 0 1 0-2 0',
        'text' => 'M4 5h16M4 10h11M4 15h8M4 20h6M14 20l1-4 5-5 3 3-5 5z',
        'site' => 'M3 4h18v16H3z M3 9h18M7 6.5h.2M10 6.5h.2M9 9v11',
    ];
@endphp
@section('title', $showcase['title'])
@section('description', $showcase['intro'].' '.$showcase['jump'])
@include('pages.ai.style')
@push('head')
<style id="sn-studio-showcase">
.sn-ai{--sa-aqua:#6debe0;--sa-sub:#b2bfd2;--sa-faint:#9eafc5;--sa-surface:#101b2b;--sa-border:#91aed33d;--sa-glow:#138bc91c;--sa-copy:#85cbff;--ai-muted:var(--sa-sub);padding-block-start:0}
html[data-theme=light] .sn-ai{--sa-aqua:#006c76;--sa-sub:#354b65;--sa-faint:#475b73;--sa-surface:#f9fcff;--sa-border:#466f9c40;--sa-glow:#189ac71c;--sa-copy:#075ca2}
.sn-ai :is(section,details)[id]{scroll-margin-top:118px}
.sn-ai :is(.sa-intro,.sa-platform) svg:not(.sa-signature svg,.sa-waves){width:20px;height:20px;fill:none;stroke:currentColor;stroke-width:1.75;stroke-linecap:round;stroke-linejoin:round;flex:none}
[dir=rtl] .sa-forward{transform:scaleX(-1)}
.sa-intro,.sa-platform{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1.06fr);gap:clamp(34px,5vw,82px);align-items:center}
.sa-intro{isolation:isolate;position:relative;padding-block:clamp(48px,5.1vw,80px) clamp(42px,4.4vw,70px)}
.sa-intro>*{min-width:0}
.sa-intro:before,.sa-gallery:before{content:"";position:absolute;pointer-events:none;z-index:-1}
.sa-intro:before{inset:0;background:radial-gradient(closest-side,var(--sa-glow),transparent);inset-inline-start:25%}
.sa-signature,.sa-tag{display:flex;width:fit-content;align-items:center;gap:10px;font:650 15px/1.5 system-ui,sans-serif;letter-spacing:.015em;color:var(--sa-aqua)}
.sa-signature svg{filter:drop-shadow(0 0 11px #19e4dd55)}
.sn-ai .sa-message h1{font-size:clamp(46px,4.35vw,68px);font-weight:800;letter-spacing:-.043em;line-height:1.15;margin:20px 0;text-wrap:balance}
.sn-ai:lang(fa) .sa-message h1,.sn-ai:lang(ar) .sa-message h1{font-size:clamp(36px,3.6vw,47px);line-height:1.43;letter-spacing:-.025em}
.sn-ai:lang(tr) .sa-message h1,.sn-ai:lang(az) .sa-message h1{font-size:clamp(36px,3.45vw,49px)}
.sa-message h1 span{display:block;color:var(--sa-aqua);width:fit-content;max-width:100%}
@supports (background-clip:text){
 html:not([data-theme=light]) .sa-message h1 span{background:linear-gradient(108deg,#63b3ff,#6ff3dd 85%);background-clip:text;color:transparent}
}
.sa-intro-text{font-size:clamp(16px,1.3vw,19px);color:var(--sa-sub);line-height:1.9;max-width:49ch;text-wrap:pretty}
.sa-actions,.sa-links,.sa-categories{display:flex;flex-wrap:wrap;align-items:center;gap:10px 12px}
.sa-actions{margin-top:27px}
.sa-actions a,.sa-options label,.sa-request button,.sa-platform nav a,.sa-categories a{transition:background .2s,color .2s,border-color .2s,box-shadow .2s}
.sa-actions a,.sa-links a,.sa-categories a,.sa-platform nav a{display:inline-flex;align-items:center;justify-content:center;text-decoration:none;min-height:44px;gap:10px;color:inherit}
.sa-actions a{border:1px solid var(--sa-border);padding:11px 18px;font-size:14px;font-weight:700;line-height:1.75;border-radius:13px;min-height:52px}
.sa-actions .sa-launch{padding-inline:26px;font-size:16px;background:linear-gradient(110deg,#83caff,#62eadb);border-color:transparent;box-shadow:0 10px 36px #2498e32b;color:#042235}
.sa-actions a:hover,.sa-categories a:hover{border-color:var(--sa-copy);background-color:var(--sa-glow)}
.sa-launch:hover{box-shadow:0 8px 36px #2bbee855;filter:brightness(1.07)}
.sa-wallet{display:flex;align-items:flex-start;gap:9px;margin-top:22px;color:var(--sa-faint);font-size:13px;line-height:1.94;max-width:56ch}
.sa-wallet svg{margin-top:2px;color:var(--sa-aqua)}
.sa-links{gap:0 20px;margin-top:7px}
.sa-links a{font-size:13px;color:var(--sa-copy);text-underline-offset:5px}
.sa-links a:hover{text-decoration:underline}
.sa-gallery{position:relative}
.sa-gallery:before{inset:-9% -4%;background:radial-gradient(ellipse at 70% 20%,#2b8ada38,transparent 58%),radial-gradient(ellipse at 20% 75%,#12c8bb22,transparent 63%),radial-gradient(#739eba54 .8px,transparent 1px) 0 0/19px 19px;mask-image:radial-gradient(ellipse,#000 38%,transparent 77%)}
.sa-frame{min-inline-size:0;width:100%;margin:0;padding:13px;border:1px solid transparent;border-radius:26px;background:linear-gradient(var(--sa-surface),var(--sa-surface)) padding-box,linear-gradient(132deg,#60e8df8f,#76a8eb33 45%,#509fff77) border-box;box-shadow:0 26px 70px -24px #02071363,0 0 0 6px var(--sa-glow)}
.sa-options{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:5px;margin-bottom:12px}
.sa-options label{display:flex;align-items:center;justify-content:center;gap:7px;font-size:14px;min-height:44px;border-radius:13px;cursor:pointer;color:var(--sa-sub);border:1px solid transparent;font-weight:600;line-height:1.65;text-align:center;overflow-wrap:anywhere}
.sa-options label:hover{background:var(--sa-glow)}
.sa-radio{width:1px;height:1px;position:absolute;clip-path:inset(50%);white-space:nowrap;overflow:hidden}
.sa-radio:focus-visible~.sa-options{outline:2px solid var(--sa-copy);outline-offset:3px;border-radius:14px}
#sa-image:checked~.sa-options [for=sa-image],#sa-text:checked~.sa-options [for=sa-text],#sa-site:checked~.sa-options [for=sa-site]{color:var(--sa-aqua);background:#10bfc116;border-color:#1ac6c74a}
.sa-visual{display:grid;width:100%;min-width:0;max-width:100%;position:relative;overflow:hidden;isolation:isolate;color:#f4f9ff;border-radius:16px;background:#011123;aspect-ratio:1.92;min-height:214px}
.sa-visual img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;object-position:50% 54%;z-index:-1;transition:opacity .3s ease}
.sa-piece{display:none}
#sa-image:checked~.sa-image,#sa-text:checked~.sa-text,#sa-site:checked~.sa-site,#sa-text:checked~.sa-visual .sa-text,#sa-site:checked~.sa-visual .sa-site{display:flex}
#sa-text:checked~.sa-visual img{opacity:.13}
.sa-visual .sa-piece{flex-direction:column;justify-content:center;align-items:flex-start;padding:clamp(22px,3vw,44px);line-height:1.9}
.sa-visual .sa-text:before{content:"“";height:42px;font:72px/1 Georgia,serif;color:#64e8dc}
.sa-visual strong{display:block;font-size:clamp(20px,2vw,28px);line-height:1.5;text-wrap:balance}
.sa-visual p{margin-top:8px;font-size:16px}
.sa-visual .sa-site{background:linear-gradient(90deg,#021223 4%,#061424ac 50%,transparent);padding-top:48px}
[dir=rtl] .sa-visual .sa-site{background:linear-gradient(270deg,#021223 4%,#061424ac 50%,transparent)}
.sa-site strong{max-width:60%}
.sa-site span{margin-top:14px;background:#ffd8a9;color:#12243b;border-radius:6px;padding:5px 14px;font-size:12px;font-weight:700}
.sa-webbar{display:flex;align-items:center;gap:6px;position:absolute;inset:0 0 auto;height:34px;background:#08121fe6;padding-inline:16px;font:600 10px/1 system-ui;letter-spacing:2px;color:#ffd8a9}
.sa-webbar i{width:6px;height:6px;background:#94aaca;border-radius:50%}
.sa-webbar b{margin-inline-start:auto}
.sa-request{padding:14px 9px 0;flex-direction:column;gap:8px}
.sa-request p{font-size:14px;text-wrap:pretty;line-height:1.85;min-height:3.7em;color:var(--ai-ink);user-select:all}
.sa-request>div{display:flex;align-items:center;justify-content:space-between;gap:4px 12px;flex-wrap:wrap}
.sa-request small,.sa-hint{font-size:12px;line-height:1.8;color:var(--sa-faint)}
.sn-ai .sa-request button{border:1px solid var(--sa-border);min-height:44px;padding:6px 13px;color:var(--sa-copy);background:var(--sa-glow);font-size:13px;line-height:1.65;border-radius:10px;cursor:pointer}
.sa-request button:hover{border-color:var(--sa-copy)}
.sa-hint{text-align:center;margin:15px 0 0}
.sa-platform{grid-template-columns:minmax(0,1.4fr) minmax(0,1fr);border-top:1px solid var(--sa-border);padding:48px 0 35px}
.sa-tag{font-size:12px;letter-spacing:.1em;text-transform:uppercase}
.sa-platform h2{font-size:clamp(26px,2.4vw,36px);line-height:1.5;margin:10px 0}
.sa-platform p{font-size:15px;line-height:1.95;color:var(--sa-sub)}
.sa-platform .sa-actions{margin-top:18px}
.sa-platform .sa-actions a{min-height:44px;padding:8px 16px}
.sa-all bdi{color:var(--sa-aqua);font-variant-numeric:tabular-nums}
.sa-platform nav{display:grid;gap:2px}
.sa-platform nav a{width:100%;justify-content:flex-start;padding:16px 6px;gap:14px;font-weight:600;line-height:1.7}
.sa-platform nav a+a{border-block-start:1px solid var(--sa-border)}
.sa-platform nav a svg{color:var(--sa-copy)}
.sa-platform nav .sa-forward{margin-inline-start:auto}
.sa-platform nav a:hover{color:var(--sa-aqua)}
.sa-categories{padding-bottom:18px;gap:8px}
.sa-categories a{border:1px solid var(--sa-border);border-radius:11px;padding:8px 15px;font-size:13px;line-height:1.8;color:var(--sa-sub)}
.sn-ai .ai-section{margin-block:42px}
.sn-ai .ai-section h2{font-size:clamp(22px,2.15vw,30px)}
.sn-ai .ai-section-title{gap:18px}
.sn-ai .ai-code{max-width:100%}
.sn-ai .sa-expand{border-block:1px solid var(--sa-border);padding:16px 0}
.sa-expand summary{cursor:pointer;font-size:17px;font-weight:700;line-height:2;color:var(--sa-copy)}
.sa-expand[open] summary{margin-bottom:20px}
.sn-ai .ai-comparison-tray{background:var(--sa-surface)}
.sn-ai .ai-btn.primary{background:#75dfef;border-color:#75dfef;color:#052239}
@media(max-width:960px){
 .sa-intro{grid-template-columns:minmax(0,1fr);padding-block:36px 40px;gap:25px}
 .sa-message,.sa-gallery{width:100%;max-width:640px;margin:auto}
 .sn-ai .sa-message h1{font-size:clamp(38px,7vw,54px);line-height:1.26}
 .sa-platform{grid-template-columns:minmax(0,1fr);gap:14px;padding-block:34px 20px}
 .sa-gallery:before{inset-inline:0}
 .sa-platform nav a{padding:13px 2px}
}
@media(max-width:600px){
 .sn-ai.ai-wrap{padding:0 18px 48px}
 .sa-signature{font-size:13px}
 .sa-signature svg{width:26px;height:26px}
 .sa-intro{padding-top:28px;gap:15px}
 .sn-ai .sa-message h1,.sn-ai:lang(fa) .sa-message h1,.sn-ai:lang(ar) .sa-message h1{font-size:clamp(25px,7.65vw,41px);margin:13px 0}
 .sa-intro-text{font-size:16px;line-height:1.85}
 .sa-actions{margin-top:20px;gap:8px}
 .sa-message .sa-actions a{width:100%;min-height:48px;padding:10px}
 .sa-wallet{font-size:12px;margin-top:14px}
 .sa-links{gap:0 14px;margin-top:2px}
 .sa-links a{font-size:12px}
 .sa-frame{border-radius:21px;padding:9px}
 .sa-options{gap:3px;margin-bottom:8px}
 .sa-options label{font-size:12px;gap:5px}
 .sn-ai .sa-options label svg{width:16px;height:16px}
 .sa-request{padding:10px 4px 2px}
 .sa-request p{font-size:13px}
 .sa-visual{min-height:190px;aspect-ratio:1.62}
 .sa-visual .sa-piece{padding:18px}
 .sa-visual .sa-site{padding-top:48px}
 .sa-visual p{font-size:14px}
 .sa-visual .sa-text:before{display:none}
 .sa-visual strong{font-size:19px}
 .sa-visual .sa-site strong{max-width:82%}
 .sa-categories a{padding:7px 10px;font-size:12px}
 .sn-ai .ai-section-title{display:block}
 .sn-ai .ai-card{padding:16px}
 .sn-ai .ai-price,.sn-ai .ai-code-head{flex-wrap:wrap;gap:10px}
}
@media(forced-colors:active){
 .sn-ai .sa-message h1 span{color:CanvasText!important}
 .sa-radio:checked~.sa-options label{border-style:solid}
 #sa-image:checked~.sa-options [for=sa-image],#sa-text:checked~.sa-options [for=sa-text],#sa-site:checked~.sa-options [for=sa-site]{outline:2px solid Highlight}
}
.sa-install summary{color:var(--sa-copy);cursor:pointer;font-size:13px;line-height:24px;padding:10px 0}
.sa-install[open]{flex-basis:100%}
.sa-install p{font-size:13px;line-height:1.9;color:var(--sa-sub)}
@media(max-width:370px){
 .sn-ai:lang(tr) .sa-message h1,.sn-ai:lang(az) .sa-message h1{font-size:31px}
 .sa-options label{flex-direction:column;gap:3px;padding-block:4px}
 .sa-request>div{justify-content:center}
 .sa-request small{display:none}
 .sa-request button{width:100%}
}
/* The fixed site header already reserves its own height in #main. */
.ai-wrap.sn-ai{--sa-edge:clamp(24px,5.4vw,112px);max-width:none;padding-inline:var(--sa-edge)}
.sn-ai .sa-intro{
  margin-inline:calc(-1 * var(--sa-edge));padding-inline:var(--sa-edge);
  min-height:calc(100vh - var(--header-h,112px));min-height:calc(100svh - var(--header-h,112px));
  padding-block:clamp(44px,6vh,95px) clamp(72px,10vh,152px);
  background:linear-gradient(150deg,#07152599,transparent 58%),linear-gradient(5deg,#0d1b32b3,transparent 49%);
  border-block-end:1px solid var(--sa-border)
}
.sn-ai .sa-platform{border-top:0}
html[data-theme=light] .sn-ai .sa-intro{background:linear-gradient(143deg,#e4f4ff,#f8fbff 60%,#e0f3ff)}
.sa-sky{position:absolute;inset:0;overflow:hidden;pointer-events:none;z-index:-1}
.sa-sky:before,.sa-sky:after{content:"";position:absolute;inset:0}
.sa-sky:before{background:radial-gradient(ellipse at 18% 44%,#00c4eb24,transparent 47%),radial-gradient(ellipse at 80% 95%,#2f6dff24,transparent 40%)}
.sa-sky:after{background-image:linear-gradient(90deg,#78b6e111 1px,transparent 1px),linear-gradient(#78b6e111 1px,transparent 1px);background-size:62px 62px;mask-image:linear-gradient(to bottom,#000,transparent 48%,#000)}
.sn-ai .sa-sky svg.sa-waves{position:absolute;inset:0;display:block;width:100%;height:100%;stroke:none;stroke-width:1;opacity:.76;mask-image:linear-gradient(0deg,#000 0%,#000 8%,#0003 29%,transparent 55%)}
html[data-theme=light] .sa-sky svg.sa-waves{opacity:.64}
.sa-stop,.sa-motion{display:none}
@media(min-width:1200px){
 .sn-ai:lang(fa) .sa-message h1,.sn-ai:lang(ar) .sa-message h1{font-size:clamp(42px,3.8vw,76px)}
 .sn-ai:lang(az) .sa-message h1,.sn-ai:lang(tr) .sa-message h1{font-size:clamp(42px,3.5vw,68px)}
 .sa-intro-text{font-size:clamp(18px,1.3vw,24px)}
 .sa-request p{font-size:clamp(14px,1vw,18px)}
 .sa-wallet,.sa-links a,.sa-install summary,.sn-ai .sa-request button{font-size:clamp(13px,.95vw,16px)}
 .sa-visual{max-height:54svh}
 .sa-gallery{width:100%;max-width:1000px;justify-self:center}
}
@media(min-width:961px) and (max-height:740px){
 .sn-ai .sa-intro{padding-block:28px 56px}
 .sa-visual{max-height:33vh}
 .sa-message .sa-actions{margin-top:19px}
 .sa-wallet{margin-top:16px}
}
@media(max-width:960px){
 .ai-wrap.sn-ai{--sa-edge:clamp(18px,4vw,36px)}
 .sn-ai .sa-intro{padding-block:36px 64px;align-content:center}
 .sa-message,.sa-gallery{max-width:760px}
 .sn-ai .sa-sky svg.sa-waves{inset:auto 0 0;height:55%;opacity:.55}
}
@media(max-width:600px){
 .ai-wrap.sn-ai{--sa-edge:18px}
 .sn-ai .sa-intro{padding-block:28px 60px}
}
@media(prefers-reduced-motion:no-preference){
 .sa-stop{display:block;position:absolute;inset-inline-start:50%;bottom:16px;width:1px;height:1px;clip-path:inset(50%);overflow:hidden}
 .sa-motion{display:grid;place-items:center;position:absolute;inset-inline-start:calc(50% - 22px);bottom:12px;width:44px;height:44px;border:1px solid var(--sa-border);border-radius:50%;background:var(--sa-surface);cursor:pointer;color:var(--sa-sub)}
 .sa-motion:hover,.sa-stop:focus-visible+.sa-motion{outline:2px solid var(--sa-aqua);outline-offset:3px}
 .sa-stop:not(:checked)+.sa-motion svg:last-child,.sa-stop:checked+.sa-motion svg:first-child{display:none}
 .sa-sky:before{animation:sa-aurora 11s ease-in-out infinite alternate}
 .sa-waves{animation:sa-swell 9s ease-in-out infinite alternate;transform-origin:50% 70%}
 .sa-pulse{animation:sa-flow 8s linear infinite}
 .sa-pulse-b{animation-duration:12s;animation-delay:-6s}
 .sa-signature svg{animation:sa-spark 4.5s ease-in-out infinite}
 .sa-message,.sa-gallery,.sa-piece{animation:sa-appear .52s cubic-bezier(.15,.65,.3,1) both}
 .sa-gallery{animation-delay:.09s}
 .sa-visual .sa-piece{animation-duration:.42s}
 .sa-launch{transition:transform .25s,box-shadow .25s}
 .sa-launch:hover{transform:translateY(-3px)}
 .sa-stop:checked~.sa-sky:before,.sa-stop:checked~.sa-sky *,.sa-stop:checked~.sa-message .sa-signature svg{animation-play-state:paused}
 .sa-stop:checked~.sa-gallery .sa-piece,.sa-stop:checked~.sa-gallery,.sa-stop:checked~.sa-message{animation:none}
}
@keyframes sa-aurora{from{opacity:.65;transform:scale(1)}to{opacity:1;transform:scale(1.24) translateX(4%)}}
@keyframes sa-swell{from{transform:translateY(1.5%) scale(1.06)}to{transform:translateY(-2%) scale(1.14)}}
@keyframes sa-flow{from{stroke-dashoffset:1000}to{stroke-dashoffset:0}}
@keyframes sa-spark{0%,100%{transform:scale(1)}50%{transform:rotate(12deg) scale(1.1)}}
@keyframes sa-appear{from{opacity:.25;transform:translateY(12px)}to{opacity:1;transform:translateY(0)}}
</style>
@endpush
@section('content')
<div class="ai-wrap sn-ai" data-ai-workspace data-ai-showcase>
  <section class="sa-intro" aria-labelledby="sa-heading">
    <input type="checkbox" class="sa-stop" id="sa-stop" aria-label="{{ $showcase['pause'] }}">
    <label for="sa-stop" class="sa-motion" title="{{ $showcase['pause'] }}">
      <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M9 5v14M15 5v14"/></svg>
      <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M7 5l11 7-11 7z"/></svg>
    </label>
    <div class="sa-sky" aria-hidden="true">
      <svg class="sa-waves" viewBox="0 0 1600 800" preserveAspectRatio="none" fill="none">
        <defs>
          <linearGradient id="sa-tide">
            <stop stop-color="#35e7eb"/><stop offset=".34" stop-color="#2aa9ff"/>
            <stop offset=".67" stop-color="#688dff"/><stop offset="1" stop-color="#27ebd1"/>
          </linearGradient>
          <path id="sa-lightline" d="M-50 502 C 348 1010 510 424 894 641 S 1530 798 1690 386" pathLength="1000"/>
        </defs>
        <g stroke="url(#sa-tide)" stroke-width="1" opacity=".34">
          @for($ray = 0; $ray < 14; $ray++)
            <path d="M-50 {{ 440 + 10*$ray }} C 348 {{ 1110 - 16*$ray }} 510 {{ 314 + 18*$ray }} 894 {{ 620 + 3*$ray }} S 1530 {{ 885 - 14*$ray }} 1690 {{ 334 + 8*$ray }}"/>
          @endfor
        </g>
        <g stroke-linecap="round">
          <use href="#sa-lightline" stroke="url(#sa-tide)" opacity=".55"/>
          <use href="#sa-lightline" class="sa-pulse" stroke="#77fcff" stroke-width="2.4" stroke-dasharray="16 984"/>
          <use href="#sa-lightline" class="sa-pulse sa-pulse-b" stroke="#89aaff" stroke-width="3" stroke-dasharray="4 996"/>
        </g>
      </svg>
    </div>
    <div class="sa-message">
      <div class="sa-signature" dir="ltr">
        <svg viewBox="0 0 32 32" width="32" height="32" aria-hidden="true" fill="currentColor">
          <path d="M14 3C15.5 13 18 15.5 28 17 18 18.5 15.5 21 14 31 12.5 21 10 18.5 0 17 10 15.5 12.5 13 14 3Z"/>
          <path d="M26 0Q26.8 5.2 32 6 26.8 6.8 26 12 25.2 6.8 20 6 25.2 5.2 26 0Z"/>
        </svg>
        ServerNet Studio
      </div>
      <h1 id="sa-heading">{{ $showcase['headline'] }} <span>{{ $showcase['brand'] }}</span></h1>
      <p class="sa-intro-text">{{ $showcase['intro'] }}</p>
      <div class="sa-actions">
        @if($studioAvailable)
          <a class="sa-launch" href="https://studio.servernet.cloud/">
            {{ __('ai_studio.open') }}
            <svg class="sa-forward" aria-hidden="true" viewBox="0 0 24 24"><path d="M4 12h16m-7-7 7 7-7 7"/></svg>
          </a>
        @else
          <span>{{ __('studio_download.soon') }}</span>
        @endif
        <a href="#ai-platform">{{ $showcase['jump'] }}<svg aria-hidden="true" viewBox="0 0 24 24"><path d="M12 4v16m-6-6 6 6 6-6"/></svg></a>
      </div>
      <div class="sa-wallet">
        <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M20 8H5a2 2 0 0 1-.2-4L17 2v6 M3 6v13a2 2 0 0 0 2 2h15V8 M21 12h-5a2 2 0 0 0 0 4h5Z"/></svg>
        <p>{{ $showcase['wallet'] }}</p>
      </div>
      @if($studioAvailable)
        <div class="sa-links">
          <a href="{{ lroute('ai.studio') }}">{{ $showcase['more'] }}</a>
          <details class="sa-install">
            <summary>{{ $showcase['guide'] }}</summary>
            <p>{{ __('studio_download.web_landing') }}</p>
            <a href="{{ lroute('studio.download') }}#studio-web-install">{{ __('studio_download.install_web') }}</a>
          </details>
          @php
            $studioPackages = app(\App\Services\Studio\StudioDownloads::class);
            $studioReleaseAvailable = (bool) $studioPackages->release();
          @endphp
          @if($studioReleaseAvailable || $studioPackages->previews())
            <a href="{{ lroute('studio.download') }}">{{ __($studioReleaseAvailable ? 'ai_studio.download' : 'studio_download.preview_page') }}</a>
          @endif
        </div>
      @endif
    </div>
    <div class="sa-gallery">
      <fieldset class="sa-frame">
        <legend class="ai-sr">{{ $showcase['preview'] }}</legend>
        @foreach($modes as $mode => $icon)
          <input class="sa-radio" type="radio" name="studio-example" id="sa-{{ $mode }}" value="{{ $mode }}" @checked($loop->first)>
        @endforeach
        <div class="sa-options">
          @foreach($modes as $mode => $icon)
            <label for="sa-{{ $mode }}"><svg aria-hidden="true" viewBox="0 0 24 24"><path d="{{ $icon }}"/></svg>{{ $showcase[$mode] }}</label>
          @endforeach
        </div>
        <div class="sa-visual">
          <img width="1536" height="1024" fetchpriority="high" src="{{ asset_ver('assets/img/studio-coffee-campaign.webp') }}" alt="{{ $showcase['alt'] }}">
          <div class="sa-piece sa-text">
            <strong>{{ $showcase['caption'] }}</strong><p>{{ $showcase['body'] }}</p>
          </div>
          <div class="sa-piece sa-site">
            <div class="sa-webbar" dir="ltr"><i></i><i></i><i></i><b>CAFÉ &nbsp;·&nbsp; 08</b></div>
            <strong>{{ $showcase['caption'] }}</strong><span>{{ $showcase['menu'] }}</span>
          </div>
        </div>
        @foreach($modes as $mode => $icon)
          <div class="sa-piece sa-request sa-{{ $mode }}">
            <p id="sa-prompt-{{ $mode }}">{{ $showcase[$mode.'Prompt'] }}</p>
            <div><small>{{ $showcase['preview'] }}</small><button type="button" data-ai-copy="sa-prompt-{{ $mode }}" aria-describedby="sa-prompt-{{ $mode }}" aria-live="polite">{{ $showcase['copy'] }}</button></div>
          </div>
        @endforeach
      </fieldset>
      <p class="sa-hint">{{ $showcase['hint'] }}</p>
    </div>
  </section>
  <section class="sa-platform" id="ai-platform" aria-labelledby="sa-platform-title">
    <div>
      <span class="sa-tag" dir="ltr">AI Gateway</span>
      <h2 id="sa-platform-title">{{ $showcase['catalog'] }}</h2>
      <p>{{ $showcase['rates'] }}</p>
      <div class="sa-actions">
        <a class="sa-all" href="{{ lroute('ai.models') }}">{{ $showcase['models'] }} <bdi>{{ number_format($count) }}</bdi></a>
        <a href="{{ lroute('ai.compare') }}">{{ __('ai_experience.compare') }}</a>
      </div>
    </div>
    <nav aria-label="{{ $showcase['jump'] }}">
      @foreach([
        [lroute('webtools', ['slug' => 'ai-token-cost']), 'calc', 'M5 2h14v20H5z M8 6h8v3H8z M9 13h.2 M12 13h.2 M15 13h.2 M9 17h.2 M12 17h.2 M15 17h.2'],
        [lroute('ai.docs'), 'docs', 'M8 6l-6 6 6 6M16 6l6 6-6 6M14 3l-4 18'],
        [lroute('account.ai'), 'key', 'M13 14a6 6 0 1 0-3-3l-8 8v3h4v-3h3v-3h2zM16 7h.2']
      ] as [$destination, $linkLabel, $glyph])
        <a href="{{ $destination }}"><svg aria-hidden="true" viewBox="0 0 24 24"><path d="{{ $glyph }}"/></svg>{{ $showcase[$linkLabel] }}<svg class="sa-forward" aria-hidden="true" viewBox="0 0 24 24"><path d="M4 12h16m-7-7 7 7-7 7"/></svg></a>
      @endforeach
    </nav>
  </section>
  <section id="choose-task" class="sa-categories" aria-label="{{ __('ai_experience.selection_title') }}">
    @foreach($categories as $type)
      <a href="{{ lroute('ai.models', ['type' => $type]) }}">{{ __('ai_experience.selection.'.$type.'.name') }}</a>
    @endforeach
  </section>
<div class="ai-note">{{ __('ai.status_note') }}</div>
<section class="ai-section">
 <div class="ai-section-title"><div><h2>{{ __('ai_experience.featured') }}</h2></div><p>{{ __('ai_experience.featured_note') }}</p></div>
 <div class="ai-grid">@foreach($models as $card)@include('pages.ai.card')@endforeach</div>
 <div class="ai-actions"><a class="ai-btn" href="{{ lroute('ai.models') }}">{{ $showcase['models'] }} · {{ number_format($count) }}</a></div>
</section>
<section class="ai-section" id="workflow">
 <div class="ai-section-title"><div><span class="ai-label">{{ __('ai_experience.how_label') }}</span><h2>{{ __('ai_experience.how_title') }}</h2></div><p>{{ __('ai_experience.how_lead') }}</p></div>
 <div class="ai-walkthrough" data-ai-walkthrough>
   <div class="ai-walkthrough-list">@foreach(__('ai_experience.steps') as $step)<button type="button" class="ai-step" data-ai-step="{{ $loop->index }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}" aria-controls="ai-step-panel"><span aria-hidden="true">0{{ $loop->iteration }}</span><b>{{ $step['title'] }}</b><span class="ai-sr" data-ai-step-detail>{{ $step['text'] }}</span></button>@endforeach</div>
   <div class="ai-walkthrough-panel" id="ai-step-panel" aria-live="polite"><div aria-hidden="true"><i class="ai-terminal-dot"></i><i class="ai-terminal-dot"></i><i class="ai-terminal-dot"></i></div><span class="ai-label">ServerNet API</span><strong data-ai-step-title>{{ __('ai_experience.steps.0.title') }}</strong><p data-ai-step-text>{{ __('ai_experience.steps.0.text') }}</p><a href="{{ lroute('ai.docs') }}">{{ __('ai.docs') }} ↗</a></div>
 </div>
 <noscript><ol class="ai-steps">@foreach(__('ai_experience.steps') as $step)<li><b>{{ $step['title'] }}</b> — {{ $step['text'] }}</li>@endforeach</ol></noscript>
</section>
<details class="sa-expand" id="ai-examples">
 <summary>{{ $showcase['examples'] }} · <bdi>Python / cURL</bdi></summary>
<section class="ai-section">
 <div class="ai-section-title"><div><h2>{{ __('ai_experience.quickstart') }}</h2></div><p>{{ __('ai_experience.quickstart_note') }}</p></div>
 @php
 $firstReady = $models->first(fn ($card) => $card['state']['ready']);
 $exampleSlug = ($firstReady['model'] ?? null)?->slug ?? 'SELECT_A_READY_CHAT_MODEL';
 $examplePython = "import os\nfrom openai import OpenAI\nfrom uuid import uuid4\n\nclient = OpenAI(\n    api_key=os.environ[\"SERVERNET_API_KEY\"],\n    base_url=\"https://servernet.cloud/v1\",\n    max_retries=0,\n)\n\nresponse = client.chat.completions.create(\n    model=".json_encode($exampleSlug).",\n    messages=[{\"role\": \"user\", \"content\": \"Hello\"}],\n    max_tokens=128,\n    extra_headers={\"Idempotency-Key\": str(uuid4())},\n)\nprint(response.choices[0].message.content)";
 $curlBody = json_encode(['model' => $exampleSlug, 'messages' => [['role' => 'user', 'content' => 'Hello']], 'max_tokens' => 128], JSON_UNESCAPED_SLASHES | JSON_HEX_APOS | JSON_HEX_TAG | JSON_HEX_AMP);
 $exampleCurl = "SERVERNET_REQUEST_ID=\"\$(python3 -c 'import uuid; print(uuid.uuid4())')\"\n\ncurl --fail-with-body https://servernet.cloud/v1/chat/completions \\\n  -H \"Authorization: Bearer \$SERVERNET_API_KEY\" \\\n  -H \"Content-Type: application/json\" \\\n  -H \"Idempotency-Key: \$SERVERNET_REQUEST_ID\" \\\n  -d '".$curlBody."'";
 @endphp
 <div class="ai-code-head"><span class="ai-label">PYTHON / OPENAI SDK</span><button type="button" class="ai-btn" data-ai-copy="ai-home-example">{{ __('ai_experience.copy') }}</button></div>
 <pre class="ai-code" id="ai-home-example"><code>{{ $examplePython }}</code></pre><p class="ai-muted">{{ __('ai.retries') }} {{ __('ai.key_safety') }}</p>
 <div class="ai-code-head"><span class="ai-label">{{ __('ai.curl') }}</span><button type="button" class="ai-btn" data-ai-copy="ai-home-curl">{{ __('ai_experience.copy') }}</button></div>
 <pre class="ai-code" id="ai-home-curl"><code>{{ $exampleCurl }}</code></pre><p class="ai-muted">{{ __('search-growth.curl_note') }}</p>
</section>
</details>
@include('partials.order-checks', ['orderKind' => 'ai'])
@include('partials.search-growth-guide', ['searchTopic' => 'ai'])
<section class="ai-section ai-faq"><h2>{{ __('ai.faq') }}</h2>@foreach([1,2,3] as $i)<details><summary>{{ __('ai.q'.$i) }}</summary><p class="ai-muted">{{ __('ai.a'.$i) }}</p></details>@endforeach</section>
<section class="ai-endcap"><div><h2>{{ __('ai_studio.api_name') }}</h2><p>{{ __('ai_studio.api_description') }}</p></div><div class="ai-actions"><a class="ai-btn primary" href="{{ lroute('account.ai') }}">{{ $showcase['key'] }}</a><a class="ai-btn" href="{{ lroute('ai.docs') }}">{{ $showcase['docs'] }}</a></div></section>
@include('pages.ai.compare-tray')
</div>
@includeIf('partials.crypto-hosting-link')
@include('partials.growth-cta')
@endsection
@push('head')
@php $faq = ['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => collect([1,2,3])->map(fn ($i) => ['@type' => 'Question', 'name' => __('ai.q'.$i), 'acceptedAnswer' => ['@type' => 'Answer', 'text' => __('ai.a'.$i)]])->all()]; @endphp
<script type="application/ld+json">{!! json_encode($faq, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
@endpush
