<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * مکانِ سرورِ ابری — با کدِ **خودمان** (de-frankfurt)، نه شناسهٔ ارائه‌دهنده.
 *
 * چون کد از «کشور + شهر» ساخته می‌شود، اگر هر دو ارائه‌دهنده فرانکفورت داشته
 * باشند به یک ردیف می‌رسند و مشتری یک گزینه می‌بیند.
 */
class CloudLocation extends Model
{
    /** Public city aliases only; supplier region and existing service identities stay unchanged. */
    public static function canonicalCode(string $code): string
    {
        return $code === 'tr-istanbul-ii' ? 'tr-istanbul' : $code;
    }

    public static function cityCodes(string $code): array
    {
        return self::canonicalCode($code) === 'tr-istanbul'
            ? ['tr-istanbul', 'tr-istanbul-ii'] : [$code];
    }

    protected $fillable = [
        'code', 'country', 'city', 'label_fa', 'label_en', 'label_tr',
        'flag', 'latitude', 'longitude', 'is_active', 'sort',
    ];

    protected $casts = [
        'is_active' => 'bool',
        'latitude'  => 'float',
        'longitude' => 'float',
    ];

    /**
     * آیا این کد «گروهِ محصول به‌جای شهر» است؟ — ممیزی ۷، یافتهٔ ۱.
     *
     * دو نسل از یک باگِ واحدِ سینک: نسلِ اول `de-dedicated`/`ru-intel`
     * (غیرفعال‌شده با مهاجرتِ ۲۴ اوت)، نسلِ دوم `de-de-dedicated` — کدِ کشور
     * به اسلاگی چسبید که خودش کد را داشت (۲۲ صفحهٔ تکراری در sitemap، هر
     * کدام self-canonical، هم‌پوشانی متنی ۰.۸۳ با نسخهٔ درست).
     *
     * سه الگو، همان‌های مهاجرتِ deactivate_legacy_cloud_locations + کدِ دوبل:
     *   · `^([a-z]{2})-\1(-|$)`   کدِ کشورِ دوبل (de-de-…، ru-ru-rx32-hi-cpu)
     *   · پسوندِ گروهِ محصول      -shared، -dedicated، -intel، -amd، -promo، -hi-cpu
     *   · `ws-`                    کشورِ خیالی
     *
     * شهرِ واقعی هیچ‌کدام را ندارد (de-falkenstein، us-ashburn-va، sg-singapore).
     * مصرف‌کننده‌ها: ۳۰۱ در CloudCatalogController، فیلترِ sitemap، فیلترِ
     * پارشالِ لینکِ مکان‌ها، و گاردِ CloudCatalogSync که نمی‌گذارد ردیفِ تازه‌ای
     * با این الگوها ساخته شود. ردیف‌های موجودِ دارای پلنِ فروختنی عمداً فعال
     * می‌مانند تا پلن‌ها از فهرست/صفحهٔ کشور نیفتند؛ فقط صفحه و sitemap ندارند.
     */
    public static function isLegacyCode(?string $code): bool
    {
        $code = strtolower(trim((string) $code));

        if ($code === '') {
            return true;
        }

        return preg_match('/^([a-z]{2})-\1(-|$)/', $code) === 1
            || str_starts_with($code, 'ws-')
            || preg_match('/-(shared|dedicated|intel|amd|promo|hi-cpu)$/', $code) === 1;
    }

    /**
     * مکانِ خطِ محصولِ GPU — صفحهٔ خودش /gpu است، نه /cloud/{code}.
     *
     * همان الگوی isLegacyCode: از فهرستِ عمومیِ مکان‌ها و sitemap بیرون
     * می‌مانَد و /cloud/{code}اش ۳۰۱ به /gpu است. بی‌این، فوترِ سراسری
     * «سرورِ مجازیِ شبکهٔ توزیع‌شده» را تبلیغ می‌کرد — قولِ VPS برای محصولی
     * که VPS نیست، و دو خطِ محصول دوباره قاطی می‌شدند.
     *
     * قرارداد (گسترش‌یافته — شهریور ۱۴۰۵): هر کدی که «gpu» در خود دارد مالِ
     * خطِ GPU است — global-gpu، و اسلاگ‌های کاتالوگِ حذف‌شدهٔ gpuaas و
     * gpu-platform که محصولِ قلابی می‌فروختند (A100/H100 بدونِ زیرساخت) و
     * پرسش‌های تیکتِ یک مشتریِ واقعی از همان‌ها آمده بود. هیچ شهرِ واقعی‌ای
     * «gpu» در نامش ندارد، پس این گسترش چیزی را به‌غلط نمی‌گیرد.
     */
    public static function isGpuCode(?string $code): bool
    {
        return str_contains(strtolower(trim((string) $code)), 'gpu');
    }

    /** Country display names; existing ISO keys and supplier flags are unchanged. */
    public const COUNTRIES = [
        // شبکهٔ توزیع‌شدهٔ GPU — مکانِ جغرافیایی ندارد؛ XX کدِ رزروِ ISO است
        'XX' => ['fa' => 'شبکهٔ توزیع‌شده', 'en' => 'Distributed network', 'tr' => 'Dağıtık ağ', 'ru' => 'Распределённая сеть', 'az' => 'Paylanmış şəbəkə', 'fr' => 'Réseau distribué', 'ar' => 'شبكة موزّعة', 'flag' => '🌐'],
        'DE' => ['fa' => 'آلمان',      'en' => 'Germany',        'tr' => 'Almanya', 'ru' => 'Германия', 'az' => 'Almaniya', 'fr' => 'Allemagne', 'ar' => 'ألمانيا', 'flag' => '🇩🇪'],
        'FI' => ['fa' => 'فینلاند',    'en' => 'Finland',        'tr' => 'Finlandiya', 'ru' => 'Финляндия', 'az' => 'Finlandiya', 'fr' => 'Finlande', 'ar' => 'فنلندا', 'flag' => '🇫🇮'],
        'NL' => ['fa' => 'هلند',       'en' => 'Netherlands',    'tr' => 'Hollanda', 'ru' => 'Нидерланды', 'az' => 'Niderland', 'fr' => 'Pays-Bas', 'ar' => 'هولندا', 'flag' => '🇳🇱'],
        'US' => ['fa' => 'آمریکا',     'en' => 'United States',  'tr' => 'ABD', 'ru' => 'Соединённые Штаты', 'az' => 'Amerika Birləşmiş Ştatları', 'fr' => 'États-Unis', 'ar' => 'الولايات المتحدة', 'flag' => '🇺🇸'],
        'GB' => ['fa' => 'انگلیس',     'en' => 'United Kingdom', 'tr' => 'Birleşik Krallık', 'ru' => 'Великобритания', 'az' => 'Birləşmiş Krallıq', 'fr' => 'Royaume-Uni', 'ar' => 'المملكة المتحدة', 'flag' => '🇬🇧'],
        'FR' => ['fa' => 'فرانسه',     'en' => 'France',         'tr' => 'Fransa', 'ru' => 'Франция', 'az' => 'Fransa', 'fr' => 'France', 'ar' => 'فرنسا', 'flag' => '🇫🇷'],
        'SE' => ['fa' => 'سوئد',       'en' => 'Sweden',         'tr' => 'İsveç', 'ru' => 'Швеция', 'az' => 'İsveç', 'fr' => 'Suède', 'ar' => 'السويد', 'flag' => '🇸🇪'],
        'PL' => ['fa' => 'پلند',       'en' => 'Poland',         'tr' => 'Polonya', 'ru' => 'Польша', 'az' => 'Polşa', 'fr' => 'Pologne', 'ar' => 'بولندا', 'flag' => '🇵🇱'],
        'TR' => ['fa' => 'ترکیه',      'en' => 'Türkiye',        'tr' => 'Türkiye', 'ru' => 'Турция', 'az' => 'Türkiyə', 'fr' => 'Turquie', 'ar' => 'تركيا', 'flag' => '🇹🇷'],
        'RU' => ['fa' => 'روسیه',      'en' => 'Russia',         'tr' => 'Rusya', 'ru' => 'Россия', 'az' => 'Rusiya', 'fr' => 'Russie', 'ar' => 'روسيا', 'flag' => '🇷🇺'],
        'KZ' => ['fa' => 'قزاقستان',   'en' => 'Kazakhstan',     'tr' => 'Kazakistan', 'ru' => 'Казахстан', 'az' => 'Qazaxıstan', 'fr' => 'Kazakhstan', 'ar' => 'كازاخستان', 'flag' => '🇰🇿'],
        'AM' => ['fa' => 'ارمنستان',   'en' => 'Armenia',        'tr' => 'Ermenistan', 'ru' => 'Армения', 'az' => 'Ermənistan', 'fr' => 'Arménie', 'ar' => 'أرمينيا', 'flag' => '🇦🇲'],
        'GE' => ['fa' => 'گرجستان',    'en' => 'Georgia',        'tr' => 'Gürcistan', 'ru' => 'Грузия', 'az' => 'Gürcüstan', 'fr' => 'Géorgie', 'ar' => 'جورجيا', 'flag' => '🇬🇪'],
        'AE' => ['fa' => 'امارات',     'en' => 'UAE',            'tr' => 'BAE', 'ru' => 'ОАЭ', 'az' => 'Birləşmiş Ərəb Əmirlikləri', 'fr' => 'Émirats arabes unis', 'ar' => 'الإمارات العربية المتحدة', 'flag' => '🇦🇪'],
        'SG' => ['fa' => 'سنگاپور',    'en' => 'Singapore',      'tr' => 'Singapur', 'ru' => 'Сингапур', 'az' => 'Sinqapur', 'fr' => 'Singapour', 'ar' => 'سنغافورة', 'flag' => '🇸🇬'],
        'JP' => ['fa' => 'ژاپن',       'en' => 'Japan',          'tr' => 'Japonya', 'ru' => 'Япония', 'az' => 'Yaponiya', 'fr' => 'Japon', 'ar' => 'اليابان', 'flag' => '🇯🇵'],
        'CH' => ['fa' => 'سوئیس',      'en' => 'Switzerland',    'tr' => 'İsviçre', 'ru' => 'Швейцария', 'az' => 'İsveçrə', 'fr' => 'Suisse', 'ar' => 'سويسرا', 'flag' => '🇨🇭'],
        'AT' => ['fa' => 'اتریش',      'en' => 'Austria',        'tr' => 'Avusturya', 'ru' => 'Австрия', 'az' => 'Avstriya', 'fr' => 'Autriche', 'ar' => 'النمسا', 'flag' => '🇦🇹'],
        'IR' => ['fa' => 'ایران',      'en' => 'Iran',           'tr' => 'İran', 'ru' => 'Иран', 'az' => 'İran', 'fr' => 'Iran', 'ar' => 'إيران', 'flag' => '🇮🇷'],
        'TH' => ['fa' => 'تایلند', 'en' => 'Thailand', 'tr' => 'Tayland', 'ru' => 'Таиланд', 'az' => 'Tailand', 'fr' => 'Thaïlande', 'ar' => 'تايلاند', 'flag' => '🇹🇭'],
        'VN' => ['fa' => 'ویتنام', 'en' => 'Vietnam', 'tr' => 'Vietnam', 'ru' => 'Вьетнам', 'az' => 'Vyetnam', 'fr' => 'Viêt Nam', 'ar' => 'فيتنام', 'flag' => '🇻🇳'],
        'KH' => ['fa' => 'کامبوج', 'en' => 'Cambodia', 'tr' => 'Kamboçya', 'ru' => 'Камбоджа', 'az' => 'Kamboca', 'fr' => 'Cambodge', 'ar' => 'كمبوديا', 'flag' => '🇰🇭'],
        'HK' => ['fa' => 'هنگ‌کنگ', 'en' => 'Hong Kong', 'tr' => 'Hong Kong', 'ru' => 'Гонконг', 'az' => 'Honq Konq', 'fr' => 'Hong Kong', 'ar' => 'هونغ كونغ', 'flag' => '🇭🇰'],
        'TW' => ['fa' => 'تایوان', 'en' => 'Taiwan', 'tr' => 'Tayvan', 'ru' => 'Тайвань', 'az' => 'Tayvan', 'fr' => 'Taïwan', 'ar' => 'تايوان', 'flag' => '🇹🇼'],
        'KR' => ['fa' => 'کرهٔ جنوبی', 'en' => 'South Korea', 'tr' => 'Güney Kore', 'ru' => 'Южная Корея', 'az' => 'Cənubi Koreya', 'fr' => 'Corée du Sud', 'ar' => 'كوريا الجنوبية', 'flag' => '🇰🇷'],
        'PH' => ['fa' => 'فیلیپین', 'en' => 'Philippines', 'tr' => 'Filipinler', 'ru' => 'Филиппины', 'az' => 'Filippin', 'fr' => 'Philippines', 'ar' => 'الفلبين', 'flag' => '🇵🇭'],
        'BD' => ['fa' => 'بنگلادش', 'en' => 'Bangladesh', 'tr' => 'Bangladeş', 'ru' => 'Бангладеш', 'az' => 'Banqladeş', 'fr' => 'Bangladesh', 'ar' => 'بنغلاديش', 'flag' => '🇧🇩'],
        'SA' => ['fa' => 'عربستان', 'en' => 'Saudi Arabia', 'tr' => 'Suudi Arabistan', 'ru' => 'Саудовская Аравия', 'az' => 'Səudiyyə Ərəbistanı', 'fr' => 'Arabie saoudite', 'ar' => 'السعودية', 'flag' => '🇸🇦'],
        'BH' => ['fa' => 'بحرین', 'en' => 'Bahrain', 'tr' => 'Bahreyn', 'ru' => 'Бахрейн', 'az' => 'Bəhreyn', 'fr' => 'Bahreïn', 'ar' => 'البحرين', 'flag' => '🇧🇭'],
        'MY' => ['fa' => 'مالزی', 'en' => 'Malaysia', 'tr' => 'Malezya', 'ru' => 'Малайзия', 'az' => 'Malayziya', 'fr' => 'Malaisie', 'ar' => 'ماليزيا', 'flag' => '🇲🇾'],
        'OM' => ['fa' => 'عمان', 'en' => 'Oman', 'tr' => 'Umman', 'ru' => 'Оман', 'az' => 'Oman', 'fr' => 'Oman', 'ar' => 'عُمان', 'flag' => '🇴🇲'],
        'KW' => ['fa' => 'کویت', 'en' => 'Kuwait', 'tr' => 'Kuveyt', 'ru' => 'Кувейт', 'az' => 'Küveyt', 'fr' => 'Koweït', 'ar' => 'الكويت', 'flag' => '🇰🇼'],
        'PK' => ['fa' => 'پاکستان', 'en' => 'Pakistan', 'tr' => 'Pakistan', 'ru' => 'Пакистан', 'az' => 'Pakistan', 'fr' => 'Pakistan', 'ar' => 'باكستان', 'flag' => '🇵🇰'],
        'NP' => ['fa' => 'نپال', 'en' => 'Nepal', 'tr' => 'Nepal', 'ru' => 'Непал', 'az' => 'Nepal', 'fr' => 'Népal', 'ar' => 'نيبال', 'flag' => '🇳🇵'],
        'ID' => ['fa' => 'اندونزی', 'en' => 'Indonesia', 'tr' => 'Endonezya', 'ru' => 'Индонезия', 'az' => 'İndoneziya', 'fr' => 'Indonésie', 'ar' => 'إندونيسيا', 'flag' => '🇮🇩'],
        'MM' => ['fa' => 'میانمار', 'en' => 'Myanmar', 'tr' => 'Myanmar', 'ru' => 'Мьянма', 'az' => 'Myanma', 'fr' => 'Myanmar', 'ar' => 'ميانمار', 'flag' => '🇲🇲'],
        'IQ' => ['fa' => 'عراق', 'en' => 'Iraq', 'tr' => 'Irak', 'ru' => 'Ирак', 'az' => 'İraq', 'fr' => 'Irak', 'ar' => 'العراق', 'flag' => '🇮🇶'],
        'QA' => ['fa' => 'قطر', 'en' => 'Qatar', 'tr' => 'Katar', 'ru' => 'Катар', 'az' => 'Qətər', 'fr' => 'Qatar', 'ar' => 'قطر', 'flag' => '🇶🇦'],
        'BG' => ['fa' => 'بلغارستان', 'en' => 'Bulgaria', 'tr' => 'Bulgaristan', 'ru' => 'Болгария', 'az' => 'Bolqarıstan', 'fr' => 'Bulgarie', 'ar' => 'بلغاريا', 'flag' => '🇧🇬'],
        'GR' => ['fa' => 'یونان', 'en' => 'Greece', 'tr' => 'Yunanistan', 'ru' => 'Греция', 'az' => 'Yunanıstan', 'fr' => 'Grèce', 'ar' => 'اليونان', 'flag' => '🇬🇷'],
        'RO' => ['fa' => 'رومانی', 'en' => 'Romania', 'tr' => 'Romanya', 'ru' => 'Румыния', 'az' => 'Rumıniya', 'fr' => 'Roumanie', 'ar' => 'رومانيا', 'flag' => '🇷🇴'],
        'MX' => ['fa' => 'مکزیک', 'en' => 'Mexico', 'tr' => 'Meksika', 'ru' => 'Мексика', 'az' => 'Meksika', 'fr' => 'Mexique', 'ar' => 'المكسيك', 'flag' => '🇲🇽'],
        'ZA' => ['fa' => 'آفریقای جنوبی', 'en' => 'South Africa', 'tr' => 'Güney Afrika', 'ru' => 'Южная Африка', 'az' => 'Cənub Afrika', 'fr' => 'Afrique du Sud', 'ar' => 'جنوب أفريقيا', 'flag' => '🇿🇦'],
        'EG' => ['fa' => 'مصر', 'en' => 'Egypt', 'tr' => 'Mısır', 'ru' => 'Египет', 'az' => 'Misir', 'fr' => 'Égypte', 'ar' => 'مصر', 'flag' => '🇪🇬'],
        'BR' => ['fa' => 'برزیل', 'en' => 'Brazil', 'tr' => 'Brezilya', 'ru' => 'Бразилия', 'az' => 'Braziliya', 'fr' => 'Brésil', 'ar' => 'البرازيل', 'flag' => '🇧🇷'],
        'AR' => ['fa' => 'آرژانتین', 'en' => 'Argentina', 'tr' => 'Arjantin', 'ru' => 'Аргентина', 'az' => 'Argentina', 'fr' => 'Argentine', 'ar' => 'الأرجنتين', 'flag' => '🇦🇷'],
        'CL' => ['fa' => 'شیلی', 'en' => 'Chile', 'tr' => 'Şili', 'ru' => 'Чили', 'az' => 'Çili', 'fr' => 'Chili', 'ar' => 'تشيلي', 'flag' => '🇨🇱'],
        'CO' => ['fa' => 'کلمبیا', 'en' => 'Colombia', 'tr' => 'Kolombiya', 'ru' => 'Колумбия', 'az' => 'Kolumbiya', 'fr' => 'Colombie', 'ar' => 'كولومبيا', 'flag' => '🇨🇴'],
        'PE' => ['fa' => 'پرو', 'en' => 'Peru', 'tr' => 'Peru', 'ru' => 'Перу', 'az' => 'Peru', 'fr' => 'Pérou', 'ar' => 'بيرو', 'flag' => '🇵🇪'],
        'EC' => ['fa' => 'اکوادور', 'en' => 'Ecuador', 'tr' => 'Ekvador', 'ru' => 'Эквадор', 'az' => 'Ekvador', 'fr' => 'Équateur', 'ar' => 'الإكوادور', 'flag' => '🇪🇨'],
        'CA' => ['fa' => 'کانادا', 'en' => 'Canada', 'tr' => 'Kanada', 'ru' => 'Канада', 'az' => 'Kanada', 'fr' => 'Canada', 'ar' => 'كندا', 'flag' => '🇨🇦'],
    ];

    // Display-only names for existing geographic codes not in the original
    // catalog country table. Do not iterate these to create offers or routes.
    private const EXTRA_COUNTRY_LABELS = [
        'BE' => ['fa' => 'بلژیک', 'en' => 'Belgium', 'tr' => 'Belçika', 'ru' => 'Бельгия', 'az' => 'Belçika', 'fr' => 'Belgique', 'ar' => 'بلجيكا'],
        'CZ' => ['fa' => 'چک', 'en' => 'Czechia', 'tr' => 'Çekya', 'ru' => 'Чехия', 'az' => 'Çexiya', 'fr' => 'Tchéquie', 'ar' => 'التشيك'],
        'ES' => ['fa' => 'اسپانیا', 'en' => 'Spain', 'tr' => 'İspanya', 'ru' => 'Испания', 'az' => 'İspaniya', 'fr' => 'Espagne', 'ar' => 'إسبانيا'],
        'IT' => ['fa' => 'ایتالیا', 'en' => 'Italy', 'tr' => 'İtalya', 'ru' => 'Италия', 'az' => 'İtaliya', 'fr' => 'Italie', 'ar' => 'إيطاليا'],
        'AU' => ['fa' => 'استرالیا', 'en' => 'Australia', 'tr' => 'Avustralya', 'ru' => 'Австралия', 'az' => 'Avstraliya', 'fr' => 'Australie', 'ar' => 'أستراليا'],
        'IN' => ['fa' => 'هند', 'en' => 'India', 'tr' => 'Hindistan', 'ru' => 'Индия', 'az' => 'Hindistan', 'fr' => 'Inde', 'ar' => 'الهند'],
        'UA' => ['fa' => 'اوکراین', 'en' => 'Ukraine', 'tr' => 'Ukrayna', 'ru' => 'Украина', 'az' => 'Ukrayna', 'fr' => 'Ukraine', 'ar' => 'أوكرانيا'],
    ];

    /** Persian city aliases (existing labels remain unchanged). */
    public const CITIES_FA = [
        // شهرهای ایران (دیتاسنترهای آروان)
        'tehran' => 'تهران', 'isfahan' => 'اصفهان', 'urmia' => 'ارومیه',
        'shiraz' => 'شیراز', 'ahvaz' => 'اهواز', 'tabriz' => 'تبریز', 'mashhad' => 'مشهد',
        'frankfurt' => 'فرانکفورت', 'falkenstein' => 'فالکن‌اشتاین',
        'nuremberg' => 'نورنبرگ', 'helsinki' => 'هلسینکی',
        'amsterdam' => 'آمستردام', 'stockholm' => 'استکهلم',
        'london' => 'لندن', 'paris' => 'پاریس', 'warsaw' => 'ورشو',
        'istanbul' => 'استانبول', 'moscow' => 'مسکو',
        'saint-petersburg' => 'سن‌پترزبورگ', 'kazan' => 'کازان',
        'yekaterinburg' => 'یکاترینبورگ', 'novosibirsk' => 'نووسیبیرسک',
        'almaty' => 'آلماتی', 'yerevan' => 'ایروان', 'tbilisi' => 'تفلیس',
        'dubai' => 'دبی', 'singapore' => 'سنگاپور', 'tokyo' => 'توکیو',
        'ashburn' => 'اشبرن', 'los-angeles' => 'لس‌آنجلس',
        'new-york' => 'نیویورک', 'miami' => 'میامی', 'dallas' => 'دالاس',
        'hillsboro' => 'هیلزبورو',
        'riyadh' => 'ریاض', 'jeddah' => 'جده', 'bangkok' => 'بانکوک', 'hanoi' => 'هانوی',
        'phnom-penh' => 'پنوم‌پن', 'ho-chi-minh' => 'هوشی‌مین', 'hong-kong' => 'هنگ‌کنگ',
        'taipei' => 'تایپه', 'seoul' => 'سئول', 'manila' => 'مانیل', 'dhaka' => 'داکا',
        'bahrain' => 'بحرین', 'kuala-lumpur' => 'کوالالامپور', 'muscat' => 'مسقط',
        'kuwait-city' => 'کویت', 'karachi' => 'کراچی', 'kathmandu' => 'کاتماندو',
        'jakarta' => 'جاکارتا', 'yangon' => 'یانگون', 'baghdad' => 'بغداد', 'doha' => 'دوحه',
        'sofia' => 'صوفیه', 'athens' => 'آتن', 'bucharest' => 'بخارست',
        'silicon-valley' => 'سیلیکون‌ولی', 'washington' => 'واشینگتن', 'mexico-city' => 'مکزیکوسیتی',
        'johannesburg' => 'ژوهانسبورگ', 'cairo' => 'قاهره', 'sao-paulo' => 'سائوپائولو',
        'buenos-aires' => 'بوئنوس‌آیرس', 'santiago' => 'سانتیاگو', 'bogota' => 'بوگوتا',
        'lima' => 'لیما', 'quito' => 'کیتو',
        'marseille' => 'مارسی', 'toronto' => 'تورنتو',
        'taipei-ii' => 'تایپه ۲', 'silicon-valley-ii' => 'سیلیکون‌ولی ۲',
        'seoul-ii' => 'سئول ۲', 'istanbul-ii' => 'استانبول ۲', 'riyadh-ii' => 'ریاض ۲',
        /*
        | Local Zoneهای زیرساختِ ۴ — بی‌این‌ها فروشگاه «آمریکا — Atlanta» را
        | کنارِ «آلمان — فالکن‌اشتاین» می‌گذاشت و فهرستِ مکان‌ها نیمه‌فارسی
        | می‌شد. نامِ نبود خطا نمی‌دهد، فقط بد دیده می‌شود — و همان بدی است که
        | مشتری آن را «سایتِ نیم‌کاره» می‌خوانَد.
        */
        'atlanta' => 'آتلانتا', 'denver' => 'دنور',
        'palo-alto' => 'پالو آلتو', 'seattle' => 'سیاتل',
        'vint-hill' => 'وینت هیل',
        // 🔴 «tehran» یک بار دیگر هم پایین‌تر تعریف شده بود و PHP بی‌صدا دومی را
        // برنده می‌کرد. مقدارش یکی بود، پس امروز چیزی خراب نمی‌کرد — ولی جدولی
        // که کلِ نام‌گذاریِ فارسیِ شهرها به آن بند است نباید کلیدِ تکراری داشته باشد.
        'zurich' => 'زوریخ', 'dusseldorf' => 'دوسلدورف', 'vienna' => 'وین',
        'prague' => 'پراگ', 'madrid' => 'مادرید', 'milan' => 'میلان',
    ];

    /** Native display labels for known international city slugs; identifiers remain intact. */
    public const CITIES_INTERNATIONAL = [
        'tehran' => ['ru' => 'Тегеран', 'az' => 'Tehran', 'fr' => 'Téhéran', 'ar' => 'طهران'],
        'isfahan' => ['ru' => 'Исфахан', 'az' => 'İsfahan', 'fr' => 'Ispahan', 'ar' => 'أصفهان'],
        'urmia' => ['ru' => 'Урмия', 'az' => 'Urmiya', 'fr' => 'Ourmia', 'ar' => 'أرومية'],
        'shiraz' => ['ru' => 'Шираз', 'az' => 'Şiraz', 'fr' => 'Chiraz', 'ar' => 'شيراز'],
        'ahvaz' => ['ru' => 'Ахваз', 'az' => 'Əhvaz', 'fr' => 'Ahvaz', 'ar' => 'الأهواز'],
        'tabriz' => ['ru' => 'Тебриз', 'az' => 'Təbriz', 'fr' => 'Tabriz', 'ar' => 'تبريز'],
        'mashhad' => ['ru' => 'Мешхед', 'az' => 'Məşhəd', 'fr' => 'Machhad', 'ar' => 'مشهد'],
        'frankfurt' => ['ru' => 'Франкфурт', 'az' => 'Frankfurt', 'fr' => 'Francfort', 'ar' => 'فرانكفورت'],
        'falkenstein' => ['ru' => 'Фалькенштайн', 'az' => 'Falkenştayn', 'fr' => 'Falkenstein', 'ar' => 'فالكنشتاين'],
        'nuremberg' => ['ru' => 'Нюрнберг', 'az' => 'Nürnberq', 'fr' => 'Nuremberg', 'ar' => 'نورمبرغ'],
        'helsinki' => ['ru' => 'Хельсинки', 'az' => 'Helsinki', 'fr' => 'Helsinki', 'ar' => 'هلسنكي'],
        'amsterdam' => ['ru' => 'Амстердам', 'az' => 'Amsterdam', 'fr' => 'Amsterdam', 'ar' => 'أمستردام'],
        'stockholm' => ['ru' => 'Стокгольм', 'az' => 'Stokholm', 'fr' => 'Stockholm', 'ar' => 'ستوكهولم'],
        'london' => ['ru' => 'Лондон', 'az' => 'London', 'fr' => 'Londres', 'ar' => 'لندن'],
        'paris' => ['ru' => 'Париж', 'az' => 'Paris', 'fr' => 'Paris', 'ar' => 'باريس'],
        'warsaw' => ['ru' => 'Варшава', 'az' => 'Varşava', 'fr' => 'Varsovie', 'ar' => 'وارسو'],
        'istanbul' => ['ru' => 'Стамбул', 'az' => 'İstanbul', 'fr' => 'Istanbul', 'ar' => 'إسطنبول'],
        'moscow' => ['ru' => 'Москва', 'az' => 'Moskva', 'fr' => 'Moscou', 'ar' => 'موسكو'],
        'saint-petersburg' => ['ru' => 'Санкт-Петербург', 'az' => 'Sankt-Peterburq', 'fr' => 'Saint-Pétersbourg', 'ar' => 'سانت بطرسبرغ'],
        'kazan' => ['ru' => 'Казань', 'az' => 'Kazan', 'fr' => 'Kazan', 'ar' => 'قازان'],
        'yekaterinburg' => ['ru' => 'Екатеринбург', 'az' => 'Yekaterinburq', 'fr' => 'Iekaterinbourg', 'ar' => 'يكاترينبورغ'],
        'novosibirsk' => ['ru' => 'Новосибирск', 'az' => 'Novosibirsk', 'fr' => 'Novossibirsk', 'ar' => 'نوفوسيبيرسك'],
        'almaty' => ['ru' => 'Алматы', 'az' => 'Almatı', 'fr' => 'Almaty', 'ar' => 'ألماتي'],
        'yerevan' => ['ru' => 'Ереван', 'az' => 'İrəvan', 'fr' => 'Erevan', 'ar' => 'يريفان'],
        'tbilisi' => ['ru' => 'Тбилиси', 'az' => 'Tbilisi', 'fr' => 'Tbilissi', 'ar' => 'تبليسي'],
        'dubai' => ['ru' => 'Дубай', 'az' => 'Dubay', 'fr' => 'Dubaï', 'ar' => 'دبي'],
        'singapore' => ['ru' => 'Сингапур', 'az' => 'Sinqapur', 'fr' => 'Singapour', 'ar' => 'سنغافورة'],
        'tokyo' => ['ru' => 'Токио', 'az' => 'Tokio', 'fr' => 'Tokyo', 'ar' => 'طوكيو'],
        'ashburn' => ['ru' => 'Ашберн', 'az' => 'Aşbern', 'fr' => 'Ashburn', 'ar' => 'أشبورن'],
        'los-angeles' => ['ru' => 'Лос-Анджелес', 'az' => 'Los-Anceles', 'fr' => 'Los Angeles', 'ar' => 'لوس أنجلوس'],
        'new-york' => ['ru' => 'Нью-Йорк', 'az' => 'Nyu-York', 'fr' => 'New York', 'ar' => 'نيويورك'],
        'miami' => ['ru' => 'Майами', 'az' => 'Mayami', 'fr' => 'Miami', 'ar' => 'ميامي'],
        'dallas' => ['ru' => 'Даллас', 'az' => 'Dallas', 'fr' => 'Dallas', 'ar' => 'دالاس'],
        'hillsboro' => ['ru' => 'Хиллсборо', 'az' => 'Hillsboro', 'fr' => 'Hillsboro', 'ar' => 'هيلزبورو'],
        'riyadh' => ['ru' => 'Эр-Рияд', 'az' => 'Ər-Riyad', 'fr' => 'Riyad', 'ar' => 'الرياض'],
        'jeddah' => ['ru' => 'Джидда', 'az' => 'Ciddə', 'fr' => 'Djeddah', 'ar' => 'جدة'],
        'bangkok' => ['ru' => 'Бангкок', 'az' => 'Banqkok', 'fr' => 'Bangkok', 'ar' => 'بانكوك'],
        'hanoi' => ['ru' => 'Ханой', 'az' => 'Hanoy', 'fr' => 'Hanoï', 'ar' => 'هانوي'],
        'phnom-penh' => ['ru' => 'Пномпень', 'az' => 'Pnompen', 'fr' => 'Phnom Penh', 'ar' => 'بنوم بنه'],
        'ho-chi-minh' => ['ru' => 'Хошимин', 'az' => 'Hoşimin', 'fr' => 'Hô Chi Minh-Ville', 'ar' => 'هو تشي منه'],
        'hong-kong' => ['ru' => 'Гонконг', 'az' => 'Honq Konq', 'fr' => 'Hong Kong', 'ar' => 'هونغ كونغ'],
        'taipei' => ['ru' => 'Тайбэй', 'az' => 'Taybey', 'fr' => 'Taipei', 'ar' => 'تايبيه'],
        'seoul' => ['ru' => 'Сеул', 'az' => 'Seul', 'fr' => 'Séoul', 'ar' => 'سيؤول'],
        'manila' => ['ru' => 'Манила', 'az' => 'Manila', 'fr' => 'Manille', 'ar' => 'مانيلا'],
        'dhaka' => ['ru' => 'Дакка', 'az' => 'Dəkkə', 'fr' => 'Dacca', 'ar' => 'دكا'],
        'bahrain' => ['ru' => 'Бахрейн', 'az' => 'Bəhreyn', 'fr' => 'Bahreïn', 'ar' => 'البحرين'],
        'kuala-lumpur' => ['ru' => 'Куала-Лумпур', 'az' => 'Kuala Lumpur', 'fr' => 'Kuala Lumpur', 'ar' => 'كوالالمبور'],
        'muscat' => ['ru' => 'Маскат', 'az' => 'Məskət', 'fr' => 'Mascate', 'ar' => 'مسقط'],
        'kuwait-city' => ['ru' => 'Эль-Кувейт', 'az' => 'Küveyt şəhəri', 'fr' => 'Koweït (ville)', 'ar' => 'مدينة الكويت'],
        'karachi' => ['ru' => 'Карачи', 'az' => 'Kəraçi', 'fr' => 'Karachi', 'ar' => 'كراتشي'],
        'kathmandu' => ['ru' => 'Катманду', 'az' => 'Katmandu', 'fr' => 'Katmandou', 'ar' => 'كاتماندو'],
        'jakarta' => ['ru' => 'Джакарта', 'az' => 'Cakarta', 'fr' => 'Jakarta', 'ar' => 'جاكرتا'],
        'yangon' => ['ru' => 'Янгон', 'az' => 'Yanqon', 'fr' => 'Rangoun', 'ar' => 'يانغون'],
        'baghdad' => ['ru' => 'Багдад', 'az' => 'Bağdad', 'fr' => 'Bagdad', 'ar' => 'بغداد'],
        'doha' => ['ru' => 'Доха', 'az' => 'Doha', 'fr' => 'Doha', 'ar' => 'الدوحة'],
        'sofia' => ['ru' => 'София', 'az' => 'Sofiya', 'fr' => 'Sofia', 'ar' => 'صوفيا'],
        'athens' => ['ru' => 'Афины', 'az' => 'Afina', 'fr' => 'Athènes', 'ar' => 'أثينا'],
        'bucharest' => ['ru' => 'Бухарест', 'az' => 'Buxarest', 'fr' => 'Bucarest', 'ar' => 'بوخارست'],
        'silicon-valley' => ['ru' => 'Кремниевая долина', 'az' => 'Silikon vadisi', 'fr' => 'Silicon Valley', 'ar' => 'وادي السيليكون'],
        'washington' => ['ru' => 'Вашингтон', 'az' => 'Vaşinqton', 'fr' => 'Washington', 'ar' => 'واشنطن'],
        'mexico-city' => ['ru' => 'Мехико', 'az' => 'Mexiko', 'fr' => 'Mexico', 'ar' => 'مكسيكو سيتي'],
        'johannesburg' => ['ru' => 'Йоханнесбург', 'az' => 'Yohannesburq', 'fr' => 'Johannesburg', 'ar' => 'جوهانسبرغ'],
        'cairo' => ['ru' => 'Каир', 'az' => 'Qahirə', 'fr' => 'Le Caire', 'ar' => 'القاهرة'],
        'sao-paulo' => ['ru' => 'Сан-Паулу', 'az' => 'San-Paulu', 'fr' => 'São Paulo', 'ar' => 'ساو باولو'],
        'buenos-aires' => ['ru' => 'Буэнос-Айрес', 'az' => 'Buenos-Ayres', 'fr' => 'Buenos Aires', 'ar' => 'بوينس آيرس'],
        'santiago' => ['ru' => 'Сантьяго', 'az' => 'Santyaqo', 'fr' => 'Santiago', 'ar' => 'سانتياغو'],
        'bogota' => ['ru' => 'Богота', 'az' => 'Boqota', 'fr' => 'Bogotá', 'ar' => 'بوغوتا'],
        'lima' => ['ru' => 'Лима', 'az' => 'Lima', 'fr' => 'Lima', 'ar' => 'ليما'],
        'quito' => ['ru' => 'Кито', 'az' => 'Kito', 'fr' => 'Quito', 'ar' => 'كيتو'],
        'marseille' => ['ru' => 'Марсель', 'az' => 'Marsel', 'fr' => 'Marseille', 'ar' => 'مرسيليا'],
        'toronto' => ['ru' => 'Торонто', 'az' => 'Toronto', 'fr' => 'Toronto', 'ar' => 'تورونتو'],
        'taipei-ii' => ['ru' => 'Тайбэй 2', 'az' => 'Taybey 2', 'fr' => 'Taipei 2', 'ar' => 'تايبيه 2'],
        'silicon-valley-ii' => ['ru' => 'Кремниевая долина 2', 'az' => 'Silikon vadisi 2', 'fr' => 'Silicon Valley 2', 'ar' => 'وادي السيليكون 2'],
        'seoul-ii' => ['ru' => 'Сеул 2', 'az' => 'Seul 2', 'fr' => 'Séoul 2', 'ar' => 'سيؤول 2'],
        'istanbul-ii' => ['ru' => 'Стамбул 2', 'az' => 'İstanbul 2', 'fr' => 'Istanbul 2', 'ar' => 'إسطنبول 2'],
        'riyadh-ii' => ['ru' => 'Эр-Рияд 2', 'az' => 'Ər-Riyad 2', 'fr' => 'Riyad 2', 'ar' => 'الرياض 2'],
        'atlanta' => ['ru' => 'Атланта', 'az' => 'Atlanta', 'fr' => 'Atlanta', 'ar' => 'أتلانتا'],
        'denver' => ['ru' => 'Денвер', 'az' => 'Denver', 'fr' => 'Denver', 'ar' => 'دنفر'],
        'palo-alto' => ['ru' => 'Пало-Альто', 'az' => 'Palo-Alto', 'fr' => 'Palo Alto', 'ar' => 'بالو ألتو'],
        'seattle' => ['ru' => 'Сиэтл', 'az' => 'Sietl', 'fr' => 'Seattle', 'ar' => 'سياتل'],
        'vint-hill' => ['ru' => 'Винт-Хилл', 'az' => 'Vint-Hill', 'fr' => 'Vint Hill', 'ar' => 'فينت هيل'],
        'zurich' => ['ru' => 'Цюрих', 'az' => 'Sürix', 'fr' => 'Zurich', 'ar' => 'زيورخ'],
        'dusseldorf' => ['ru' => 'Дюссельдорф', 'az' => 'Düsseldorf', 'fr' => 'Düsseldorf', 'ar' => 'دوسلدورف'],
        'vienna' => ['ru' => 'Вена', 'az' => 'Vyana', 'fr' => 'Vienne', 'ar' => 'فيينا'],
        'prague' => ['ru' => 'Прага', 'az' => 'Praqa', 'fr' => 'Prague', 'ar' => 'براغ'],
        'madrid' => ['ru' => 'Мадрид', 'az' => 'Madrid', 'fr' => 'Madrid', 'ar' => 'مدريد'],
        'milan' => ['ru' => 'Милан', 'az' => 'Milan', 'fr' => 'Milan', 'ar' => 'ميلانو'],
        'berlin' => ['ru' => 'Берлин', 'az' => 'Berlin', 'fr' => 'Berlin', 'ar' => 'برلين'],
        'ankara' => ['ru' => 'Анкара', 'az' => 'Ankara', 'fr' => 'Ankara', 'ar' => 'أنقرة'],
        'astana' => ['ru' => 'Астана', 'az' => 'Astana', 'fr' => 'Astana', 'ar' => 'أستانا'],
        'abu-dhabi' => ['ru' => 'Абу-Даби', 'az' => 'Əbu-Dabi', 'fr' => 'Abou Dabi', 'ar' => 'أبو ظبي'],
        'kyiv' => ['ru' => 'Киев', 'az' => 'Kiyev', 'fr' => 'Kyiv', 'ar' => 'كييف'],
        'mumbai' => ['ru' => 'Мумбаи', 'az' => 'Mumbay', 'fr' => 'Mumbai', 'ar' => 'مومباي'],
        'sydney' => ['ru' => 'Сидней', 'az' => 'Sidney', 'fr' => 'Sydney', 'ar' => 'سيدني'],
        'ashburn-va' => ['ru' => 'Ашберн, Виргиния', 'az' => 'Aşbern, Virciniya', 'fr' => 'Ashburn (Virginie)', 'ar' => 'أشبورن، فرجينيا'],
        'hillsboro-or' => ['ru' => 'Хиллсборо, Орегон', 'az' => 'Hillsboro, Oreqon', 'fr' => 'Hillsboro (Oregon)', 'ar' => 'هيلزبورو، أوريغون'],
        'roubaix' => ['ru' => 'Рубе', 'az' => 'Rube', 'fr' => 'Roubaix', 'ar' => 'روبيه'],
        'gravelines' => ['ru' => 'Гравлин', 'az' => 'Qravlin', 'fr' => 'Gravelines', 'ar' => 'غرافلين'],
        'strasbourg' => ['ru' => 'Страсбург', 'az' => 'Strasburq', 'fr' => 'Strasbourg', 'ar' => 'ستراسبورغ'],
        'brussels' => ['ru' => 'Брюссель', 'az' => 'Brüssel', 'fr' => 'Bruxelles', 'ar' => 'بروكسل'],
        'beauharnois' => ['ru' => 'Боарнуа', 'az' => 'Boarnua', 'fr' => 'Beauharnois', 'ar' => 'بوهارنوا'],
    ];

    /**
     * پایتختِ هر کشور — پشتیبانِ نامِ شهر وقتی زیرساخت شهر را نمی‌دهد.
     *
     * 🔴 چرا لازم شد: بعضی زیرساخت‌ها فقط کشور را اعلام می‌کنند. تا دیروز آن
     * ردیف‌ها یا ستونِ مکانِ خالی داشتند یا — بدتر — نامِ ردهٔ محصول («AMD»،
     * «Shared») در ستونِ شهر می‌نشست. هیچ‌کدام به مشتری نمی‌گفت سرورش کجا بالا
     * می‌آید، و ستونِ مکان مهم‌ترین ستونِ این جدول است چون تأخیرِ شبکه را
     * تعیین می‌کند.
     *
     * ⚠️ این یک **تقریب** است، نه ادعای دقیق: می‌گوید «جایی در این کشور» و
     * پایتخت را به‌عنوان شناخته‌شده‌ترین نقطه می‌نویسد. اگر روزی زیرساخت شهرِ
     * واقعی را داد، همان برنده می‌شود.
     */
    public const CAPITALS = [
        'DE' => ['fa' => 'برلین',    'en' => 'Berlin',     'tr' => 'Berlin', 'ru' => 'Берлин', 'az' => 'Berlin', 'fr' => 'Berlin', 'ar' => 'برلين'],
        'FI' => ['fa' => 'هلسینکی',  'en' => 'Helsinki',   'tr' => 'Helsinki', 'ru' => 'Хельсинки', 'az' => 'Helsinki', 'fr' => 'Helsinki', 'ar' => 'هلسنكي'],
        'NL' => ['fa' => 'آمستردام', 'en' => 'Amsterdam',  'tr' => 'Amsterdam', 'ru' => 'Амстердам', 'az' => 'Amsterdam', 'fr' => 'Amsterdam', 'ar' => 'أمستردام'],
        'US' => ['fa' => 'واشینگتن', 'en' => 'Washington', 'tr' => 'Washington', 'ru' => 'Вашингтон', 'az' => 'Vaşinqton', 'fr' => 'Washington', 'ar' => 'واشنطن'],
        'GB' => ['fa' => 'لندن',     'en' => 'London',     'tr' => 'Londra', 'ru' => 'Лондон', 'az' => 'London', 'fr' => 'Londres', 'ar' => 'لندن'],
        'FR' => ['fa' => 'پاریس',    'en' => 'Paris',      'tr' => 'Paris', 'ru' => 'Париж', 'az' => 'Paris', 'fr' => 'Paris', 'ar' => 'باريس'],
        'SE' => ['fa' => 'استکهلم',  'en' => 'Stockholm',  'tr' => 'Stockholm', 'ru' => 'Стокгольм', 'az' => 'Stokholm', 'fr' => 'Stockholm', 'ar' => 'ستوكهولم'],
        'PL' => ['fa' => 'ورشو',     'en' => 'Warsaw',     'tr' => 'Varşova', 'ru' => 'Варшава', 'az' => 'Varşava', 'fr' => 'Varsovie', 'ar' => 'وارسو'],
        'TR' => ['fa' => 'آنکارا',   'en' => 'Ankara',     'tr' => 'Ankara', 'ru' => 'Анкара', 'az' => 'Ankara', 'fr' => 'Ankara', 'ar' => 'أنقرة'],
        'RU' => ['fa' => 'مسکو',     'en' => 'Moscow',     'tr' => 'Moskova', 'ru' => 'Москва', 'az' => 'Moskva', 'fr' => 'Moscou', 'ar' => 'موسكو'],
        'KZ' => ['fa' => 'آستانه',   'en' => 'Astana',     'tr' => 'Astana', 'ru' => 'Астана', 'az' => 'Astana', 'fr' => 'Astana', 'ar' => 'أستانا'],
        'AM' => ['fa' => 'ایروان',   'en' => 'Yerevan',    'tr' => 'Erivan', 'ru' => 'Ереван', 'az' => 'İrəvan', 'fr' => 'Erevan', 'ar' => 'يريفان'],
        'GE' => ['fa' => 'تفلیس',    'en' => 'Tbilisi',    'tr' => 'Tiflis', 'ru' => 'Тбилиси', 'az' => 'Tbilisi', 'fr' => 'Tbilissi', 'ar' => 'تبليسي'],
        'AE' => ['fa' => 'ابوظبی',   'en' => 'Abu Dhabi',  'tr' => 'Abu Dabi', 'ru' => 'Абу-Даби', 'az' => 'Əbu-Dabi', 'fr' => 'Abou Dabi', 'ar' => 'أبو ظبي'],
        'SG' => ['fa' => 'سنگاپور',  'en' => 'Singapore',  'tr' => 'Singapur', 'ru' => 'Сингапур', 'az' => 'Sinqapur', 'fr' => 'Singapour', 'ar' => 'سنغافورة'],
        'JP' => ['fa' => 'توکیو',    'en' => 'Tokyo',      'tr' => 'Tokyo', 'ru' => 'Токио', 'az' => 'Tokio', 'fr' => 'Tokyo', 'ar' => 'طوكيو'],
        'CH' => ['fa' => 'زوریخ',    'en' => 'Zurich',     'tr' => 'Zürih', 'ru' => 'Цюрих', 'az' => 'Sürix', 'fr' => 'Zurich', 'ar' => 'زيورخ'],
        'AT' => ['fa' => 'وین',      'en' => 'Vienna',     'tr' => 'Viyana', 'ru' => 'Вена', 'az' => 'Vyana', 'fr' => 'Vienne', 'ar' => 'فيينا'],
        'IR' => ['fa' => 'تهران',    'en' => 'Tehran',     'tr' => 'Tahran', 'ru' => 'Тегеран', 'az' => 'Tehran', 'fr' => 'Téhéran', 'ar' => 'طهران'],
        'CA' => ['fa' => 'تورنتو',   'en' => 'Toronto',    'tr' => 'Toronto', 'ru' => 'Торонто', 'az' => 'Toronto', 'fr' => 'Toronto', 'ar' => 'تورونتو'],
        'ES' => ['fa' => 'مادرید',   'en' => 'Madrid',     'tr' => 'Madrid', 'ru' => 'Мадрид', 'az' => 'Madrid', 'fr' => 'Madrid', 'ar' => 'مدريد'],
        'IT' => ['fa' => 'میلان',    'en' => 'Milan',      'tr' => 'Milano', 'ru' => 'Милан', 'az' => 'Milan', 'fr' => 'Milan', 'ar' => 'ميلانو'],
        'CZ' => ['fa' => 'پراگ',     'en' => 'Prague',     'tr' => 'Prag', 'ru' => 'Прага', 'az' => 'Praqa', 'fr' => 'Prague', 'ar' => 'براغ'],
        'UA' => ['fa' => 'کی‌یف',    'en' => 'Kyiv',       'tr' => 'Kiev', 'ru' => 'Киев', 'az' => 'Kiyev', 'fr' => 'Kyiv', 'ar' => 'كييف'],
        'IN' => ['fa' => 'مومبای',   'en' => 'Mumbai',     'tr' => 'Mumbai', 'ru' => 'Мумбаи', 'az' => 'Mumbay', 'fr' => 'Mumbai', 'ar' => 'مومباي'],
        'AU' => ['fa' => 'سیدنی',    'en' => 'Sydney',     'tr' => 'Sidney', 'ru' => 'Сидней', 'az' => 'Sidney', 'fr' => 'Sydney', 'ar' => 'سيدني'],
        'BR' => ['fa' => 'سائوپائولو', 'en' => 'São Paulo', 'tr' => 'São Paulo', 'ru' => 'Сан-Паулу', 'az' => 'San-Paulu', 'fr' => 'São Paulo', 'ar' => 'ساو باولو'],
        'HK' => ['fa' => 'هنگ‌کنگ',  'en' => 'Hong Kong',  'tr' => 'Hong Kong', 'ru' => 'Гонконг', 'az' => 'Honq Konq', 'fr' => 'Hong Kong', 'ar' => 'هونغ كونغ'],
    ];

    /**
     * واژه‌هایی که زیرساخت‌ها به‌جای نامِ شهر می‌فرستند.
     *
     * ⚠️ سینک از این‌جا به بعد تمیز است، ولی ردیف‌های غلط از قبل در دیتابیس
     * نشسته‌اند و تا اجرای `cloud:sync` پاک نمی‌شوند. این نگهبان کاری می‌کند
     * که آن ردیف‌ها **همین حالا** هم به مشتری نشان داده نشوند.
     */
    private const NOT_A_CITY = [
        'shared', 'dedicated', 'amd', 'intel', 'premium', 'standard', 'basic',
        'nvme', 'ssd', 'hdd', 'cloud', 'vps', 'vds', 'general', 'epyc', 'ryzen',
        'xeon', 'arm', 'x86', 'gpu', 'storage', 'business', 'pro', 'starter',
    ];

    /** برچسبِ نمایشی در زبانِ جاری: «آلمان — فرانکفورت» */
    public function label(?string $locale = null): string
    {
        $locale = $locale ?: app()->getLocale();
        $manual = $this->{'label_'.$locale} ?? null;

        if (filled($manual)) {
            return $manual;
        }

        $country = $this->countryLabel($locale);

        $city = $this->cityLabel($locale);

        return $city === '' ? $country : $country.' — '.$city;
    }

    public function cityLabel(?string $locale = null): string
    {
        $locale = $locale ?: app()->getLocale();
        $raw = trim((string) $this->city);

        // نامِ ردهٔ محصول شهر نیست — پایتخت را بنویس، نه «AMD»
        if ($raw === '' || in_array(strtolower($raw), self::NOT_A_CITY, true)) {
            return $this->capitalLabel($locale);
        }

        $slug = \App\Services\Cloud\CloudNaming::slug($raw);

        if ($locale === 'fa' && isset(self::CITIES_FA[$slug])) {
            return self::CITIES_FA[$slug];
        }

        return self::CITIES_INTERNATIONAL[$slug][$locale] ?? $raw;
    }

    /**
     * کلیدِ **نمایشیِ** «این ردیف کدام شهر است؟» — فقط برای گروه‌بندیِ کارت‌ها.
     *
     * 🔴 ریشهٔ شهرهای تکراری (و چرا کلید از **شناسه** می‌آید نه از برچسب):
     * ردیف‌ها تکراری نیستند — `cloud_locations.code` یکتا است و پرس‌وجو
     * `unique()` می‌خورد. تکرار سرِ **رندر** ساخته می‌شود: `cityLabel()` هر جا
     * `city` خالی باشد یا در NOT_A_CITY بیفتد، `capitalLabel()` را برمی‌گرداند،
     * پس `de-ref` و `de-amd` و `de-shared` هر سه «برلین» چاپ می‌شوند.
     *
     * ⚠️ و دقیقاً برای همین، گروه‌بندی روی **برچسب** فاجعه است: در ایران
     * `ir-ref` (شهر خالی) هم «تهران» چاپ می‌شود، ولی تهران نیست. ادغامش با
     * `ir-tehran` یعنی فروختنِ دیتاسنتری در جای دیگر و پاک‌کردنِ شواهدِ خرابیِ
     * پارس. پس ردیفِ بی‌شهر کلیدِ **مخصوصِ خودش** (`#code`) می‌گیرد و هرگز در
     * کارتِ پایتخت حل نمی‌شود.
     *
     * هیچ شناسه‌ای این‌جا بازنویسی نمی‌شود: خروجی فقط یک کلیدِ گروه است.
     */
    public function cityIdentity(): string
    {
        $raw = trim((string) $this->city);

        if ($raw !== '' && ! in_array(mb_strtolower($raw, 'UTF-8'), self::NOT_A_CITY, true)) {
            return 'c:'.\App\Services\Cloud\CloudNaming::cityFold($raw);
        }

        return '#'.(string) $this->code;
    }

    /** پایتختِ کشورِ این مکان؛ اگر کشور هم ناشناس بود، رشتهٔ خالی */
    public function capitalLabel(?string $locale = null): string
    {
        $locale = $locale ?: app()->getLocale();
        $country = strtoupper((string) $this->country);

        return self::CAPITALS[$country][$locale] ?? self::CAPITALS[$country]['en'] ?? '';
    }

    public function flagEmoji(): string
    {
        return $this->flag
            ?: (self::COUNTRIES[strtoupper((string) $this->country)]['flag'] ?? '🏳️');
    }

    /** پوشهٔ پرچم‌های خودمیزبان — نسبت به ریشهٔ public */
    public const FLAG_DIR = 'assets/flags';

    /**
     * مسیرِ **ریشه‌نسبیِ** پرچمِ SVG این مکان، یا `null` اگر فایلش نباشد.
     *
     * 🔴 چرا اصلاً SVG و نه اموجی: پرچمِ اموجی روی ویندوز — یعنی روی ماشینِ
     * بیش‌ترِ مشتری‌های ما — پرچم نمی‌شود؛ دو مربعِ حرف («D E») می‌شود. کلِ
     * نکتهٔ این صفحه‌ها این است که انتخابِ دیتاسنتر **دیده** شود.
     *
     * ⚠️ سه تصمیم که هر کدام یک باگِ واقعیِ همین پروژه را می‌بندند:
     *
     * ۱) خروجی **ریشه‌نسبی** است (`/assets/flags/de.svg`)، نه `asset()`. صفحاتِ
     *    سایت زیرِ پیشوندِ زبان زندگی می‌کنند (`/en/cloud/…`)؛ یک مسیرِ نسبی
     *    آن‌جا به `/en/assets/…` می‌رفت و ۴۰۴ می‌گرفت. `APP_URL` هم نباید در
     *    مسیر بنشیند چون سایت پشتِ Cloudflare و روی چند دامنه سرو می‌شود.
     *
     * ۲) اگر فایل نبود **null** برمی‌گردد، نه یک مسیرِ خوش‌بینانه. فراخوان
     *    آن‌وقت به اموجی برمی‌گردد؛ هیچ‌جا آیکنِ «تصویرِ شکسته» رندر نمی‌شود.
     *    یک سینکِ تازهٔ زیرساخت که کشورِ جدید بیاورد، همین‌طور بی‌صدا سالم
     *    می‌ماند (و تستِ FlagAssetsTest همان روز قرمز می‌شود).
     *
     * ۳) وجودِ فایل از `public_asset_path()` پرسیده می‌شود نه `public_path()`.
     *    روی پروداکشن `public_path()` به پوشه‌ای اشاره می‌کند که وجود ندارد،
     *    پس یک `is_file(public_path(...))`ِ به‌ظاهر بی‌ضرر یعنی **همهٔ** پرچم‌ها
     *    روی سایتِ زنده null می‌شدند و کسی محلی نمی‌فهمید.
     */
    public static function flagSvgFor(?string $country): ?string
    {
        static $memo = [];

        $cc = strtolower(trim((string) $country));

        if (strlen($cc) !== 2 || ! ctype_alpha($cc)) {
            return null;                    // کشورِ خالی یا نامعتبر — بی‌تصویر
        }

        if (! array_key_exists($cc, $memo)) {
            $rel = self::FLAG_DIR.'/'.$cc.'.svg';
            $memo[$cc] = public_asset_path($rel) !== null ? '/'.$rel : null;
        }

        return $memo[$cc];
    }

    public function flagSvg(): ?string
    {
        return self::flagSvgFor($this->country);
    }

    public function countryLabel(?string $locale = null): string
    {
        $locale = $locale ?: app()->getLocale();

        $iso = strtoupper((string) $this->country);

        return self::COUNTRIES[$iso][$locale] ?? self::EXTRA_COUNTRY_LABELS[$iso][$locale] ?? $iso;
    }

    public function plans()
    {
        return $this->hasMany(CloudPlan::class, 'location_code', 'code');
    }
}
