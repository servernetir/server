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

    /** نامِ کشور به سه زبان — برای مکان‌هایی که برچسبِ دستی نخورده‌اند */
    public const COUNTRIES = [
        // شبکهٔ توزیع‌شدهٔ GPU — مکانِ جغرافیایی ندارد؛ XX کدِ رزروِ ISO است
        'XX' => ['fa' => 'شبکهٔ توزیع‌شده', 'en' => 'Distributed network', 'tr' => 'Dağıtık ağ', 'flag' => '🌐'],
        'DE' => ['fa' => 'آلمان',      'en' => 'Germany',        'tr' => 'Almanya',      'flag' => '🇩🇪'],
        'FI' => ['fa' => 'فینلاند',    'en' => 'Finland',        'tr' => 'Finlandiya',   'flag' => '🇫🇮'],
        'NL' => ['fa' => 'هلند',       'en' => 'Netherlands',    'tr' => 'Hollanda',     'flag' => '🇳🇱'],
        'US' => ['fa' => 'آمریکا',     'en' => 'United States',  'tr' => 'ABD',          'flag' => '🇺🇸'],
        'GB' => ['fa' => 'انگلیس',     'en' => 'United Kingdom', 'tr' => 'Birleşik Krallık', 'flag' => '🇬🇧'],
        'FR' => ['fa' => 'فرانسه',     'en' => 'France',         'tr' => 'Fransa',       'flag' => '🇫🇷'],
        'SE' => ['fa' => 'سوئد',       'en' => 'Sweden',         'tr' => 'İsveç',        'flag' => '🇸🇪'],
        'PL' => ['fa' => 'پلند',       'en' => 'Poland',         'tr' => 'Polonya',      'flag' => '🇵🇱'],
        'TR' => ['fa' => 'ترکیه',      'en' => 'Türkiye',        'tr' => 'Türkiye',      'flag' => '🇹🇷'],
        'RU' => ['fa' => 'روسیه',      'en' => 'Russia',         'tr' => 'Rusya',        'flag' => '🇷🇺'],
        'KZ' => ['fa' => 'قزاقستان',   'en' => 'Kazakhstan',     'tr' => 'Kazakistan',   'flag' => '🇰🇿'],
        'AM' => ['fa' => 'ارمنستان',   'en' => 'Armenia',        'tr' => 'Ermenistan',   'flag' => '🇦🇲'],
        'GE' => ['fa' => 'گرجستان',    'en' => 'Georgia',        'tr' => 'Gürcistan',    'flag' => '🇬🇪'],
        'AE' => ['fa' => 'امارات',     'en' => 'UAE',            'tr' => 'BAE',          'flag' => '🇦🇪'],
        'SG' => ['fa' => 'سنگاپور',    'en' => 'Singapore',      'tr' => 'Singapur',     'flag' => '🇸🇬'],
        'JP' => ['fa' => 'ژاپن',       'en' => 'Japan',          'tr' => 'Japonya',      'flag' => '🇯🇵'],
        'CH' => ['fa' => 'سوئیس',      'en' => 'Switzerland',    'tr' => 'İsviçre',      'flag' => '🇨🇭'],
        'AT' => ['fa' => 'اتریش',      'en' => 'Austria',        'tr' => 'Avusturya',    'flag' => '🇦🇹'],
        'IR' => ['fa' => 'ایران',      'en' => 'Iran',           'tr' => 'İran',         'flag' => '🇮🇷'],
        'TH' => ['fa' => 'تایلند', 'en' => 'Thailand', 'tr' => 'Tayland', 'flag' => '🇹🇭'],
        'VN' => ['fa' => 'ویتنام', 'en' => 'Vietnam', 'tr' => 'Vietnam', 'flag' => '🇻🇳'],
        'KH' => ['fa' => 'کامبوج', 'en' => 'Cambodia', 'tr' => 'Kamboçya', 'flag' => '🇰🇭'],
        'HK' => ['fa' => 'هنگ‌کنگ', 'en' => 'Hong Kong', 'tr' => 'Hong Kong', 'flag' => '🇭🇰'],
        'TW' => ['fa' => 'تایوان', 'en' => 'Taiwan', 'tr' => 'Tayvan', 'flag' => '🇹🇼'],
        'KR' => ['fa' => 'کرهٔ جنوبی', 'en' => 'South Korea', 'tr' => 'Güney Kore', 'flag' => '🇰🇷'],
        'PH' => ['fa' => 'فیلیپین', 'en' => 'Philippines', 'tr' => 'Filipinler', 'flag' => '🇵🇭'],
        'BD' => ['fa' => 'بنگلادش', 'en' => 'Bangladesh', 'tr' => 'Bangladeş', 'flag' => '🇧🇩'],
        'SA' => ['fa' => 'عربستان', 'en' => 'Saudi Arabia', 'tr' => 'Suudi Arabistan', 'flag' => '🇸🇦'],
        'BH' => ['fa' => 'بحرین', 'en' => 'Bahrain', 'tr' => 'Bahreyn', 'flag' => '🇧🇭'],
        'MY' => ['fa' => 'مالزی', 'en' => 'Malaysia', 'tr' => 'Malezya', 'flag' => '🇲🇾'],
        'OM' => ['fa' => 'عمان', 'en' => 'Oman', 'tr' => 'Umman', 'flag' => '🇴🇲'],
        'KW' => ['fa' => 'کویت', 'en' => 'Kuwait', 'tr' => 'Kuveyt', 'flag' => '🇰🇼'],
        'PK' => ['fa' => 'پاکستان', 'en' => 'Pakistan', 'tr' => 'Pakistan', 'flag' => '🇵🇰'],
        'NP' => ['fa' => 'نپال', 'en' => 'Nepal', 'tr' => 'Nepal', 'flag' => '🇳🇵'],
        'ID' => ['fa' => 'اندونزی', 'en' => 'Indonesia', 'tr' => 'Endonezya', 'flag' => '🇮🇩'],
        'MM' => ['fa' => 'میانمار', 'en' => 'Myanmar', 'tr' => 'Myanmar', 'flag' => '🇲🇲'],
        'IQ' => ['fa' => 'عراق', 'en' => 'Iraq', 'tr' => 'Irak', 'flag' => '🇮🇶'],
        'QA' => ['fa' => 'قطر', 'en' => 'Qatar', 'tr' => 'Katar', 'flag' => '🇶🇦'],
        'BG' => ['fa' => 'بلغارستان', 'en' => 'Bulgaria', 'tr' => 'Bulgaristan', 'flag' => '🇧🇬'],
        'GR' => ['fa' => 'یونان', 'en' => 'Greece', 'tr' => 'Yunanistan', 'flag' => '🇬🇷'],
        'RO' => ['fa' => 'رومانی', 'en' => 'Romania', 'tr' => 'Romanya', 'flag' => '🇷🇴'],
        'MX' => ['fa' => 'مکزیک', 'en' => 'Mexico', 'tr' => 'Meksika', 'flag' => '🇲🇽'],
        'ZA' => ['fa' => 'آفریقای جنوبی', 'en' => 'South Africa', 'tr' => 'Güney Afrika', 'flag' => '🇿🇦'],
        'EG' => ['fa' => 'مصر', 'en' => 'Egypt', 'tr' => 'Mısır', 'flag' => '🇪🇬'],
        'BR' => ['fa' => 'برزیل', 'en' => 'Brazil', 'tr' => 'Brezilya', 'flag' => '🇧🇷'],
        'AR' => ['fa' => 'آرژانتین', 'en' => 'Argentina', 'tr' => 'Arjantin', 'flag' => '🇦🇷'],
        'CL' => ['fa' => 'شیلی', 'en' => 'Chile', 'tr' => 'Şili', 'flag' => '🇨🇱'],
        'CO' => ['fa' => 'کلمبیا', 'en' => 'Colombia', 'tr' => 'Kolombiya', 'flag' => '🇨🇴'],
        'PE' => ['fa' => 'پرو', 'en' => 'Peru', 'tr' => 'Peru', 'flag' => '🇵🇪'],
        'EC' => ['fa' => 'اکوادور', 'en' => 'Ecuador', 'tr' => 'Ekvador', 'flag' => '🇪🇨'],
        'CA' => ['fa' => 'کانادا', 'en' => 'Canada', 'tr' => 'Kanada', 'flag' => '🇨🇦'],
    ];

    /** نامِ شهر به فارسی — بقیهٔ زبان‌ها همان لاتین را می‌بینند */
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
        'DE' => ['fa' => 'برلین',    'en' => 'Berlin',     'tr' => 'Berlin'],
        'FI' => ['fa' => 'هلسینکی',  'en' => 'Helsinki',   'tr' => 'Helsinki'],
        'NL' => ['fa' => 'آمستردام', 'en' => 'Amsterdam',  'tr' => 'Amsterdam'],
        'US' => ['fa' => 'واشینگتن', 'en' => 'Washington', 'tr' => 'Washington'],
        'GB' => ['fa' => 'لندن',     'en' => 'London',     'tr' => 'Londra'],
        'FR' => ['fa' => 'پاریس',    'en' => 'Paris',      'tr' => 'Paris'],
        'SE' => ['fa' => 'استکهلم',  'en' => 'Stockholm',  'tr' => 'Stockholm'],
        'PL' => ['fa' => 'ورشو',     'en' => 'Warsaw',     'tr' => 'Varşova'],
        'TR' => ['fa' => 'آنکارا',   'en' => 'Ankara',     'tr' => 'Ankara'],
        'RU' => ['fa' => 'مسکو',     'en' => 'Moscow',     'tr' => 'Moskova'],
        'KZ' => ['fa' => 'آستانه',   'en' => 'Astana',     'tr' => 'Astana'],
        'AM' => ['fa' => 'ایروان',   'en' => 'Yerevan',    'tr' => 'Erivan'],
        'GE' => ['fa' => 'تفلیس',    'en' => 'Tbilisi',    'tr' => 'Tiflis'],
        'AE' => ['fa' => 'ابوظبی',   'en' => 'Abu Dhabi',  'tr' => 'Abu Dabi'],
        'SG' => ['fa' => 'سنگاپور',  'en' => 'Singapore',  'tr' => 'Singapur'],
        'JP' => ['fa' => 'توکیو',    'en' => 'Tokyo',      'tr' => 'Tokyo'],
        'CH' => ['fa' => 'زوریخ',    'en' => 'Zurich',     'tr' => 'Zürih'],
        'AT' => ['fa' => 'وین',      'en' => 'Vienna',     'tr' => 'Viyana'],
        'IR' => ['fa' => 'تهران',    'en' => 'Tehran',     'tr' => 'Tahran'],
        'CA' => ['fa' => 'تورنتو',   'en' => 'Toronto',    'tr' => 'Toronto'],
        'ES' => ['fa' => 'مادرید',   'en' => 'Madrid',     'tr' => 'Madrid'],
        'IT' => ['fa' => 'میلان',    'en' => 'Milan',      'tr' => 'Milano'],
        'CZ' => ['fa' => 'پراگ',     'en' => 'Prague',     'tr' => 'Prag'],
        'UA' => ['fa' => 'کی‌یف',    'en' => 'Kyiv',       'tr' => 'Kiev'],
        'IN' => ['fa' => 'مومبای',   'en' => 'Mumbai',     'tr' => 'Mumbai'],
        'AU' => ['fa' => 'سیدنی',    'en' => 'Sydney',     'tr' => 'Sidney'],
        'BR' => ['fa' => 'سائوپائولو', 'en' => 'São Paulo', 'tr' => 'São Paulo'],
        'HK' => ['fa' => 'هنگ‌کنگ',  'en' => 'Hong Kong',  'tr' => 'Hong Kong'],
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

        return $raw;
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

        if (in_array($locale, ['ru', 'az'], true) && isset(self::COUNTRIES[$iso])) {
            if (preg_match('/^[A-Z]{2}$/D', $iso) && class_exists(\Locale::class)) {
                $display = \Locale::getDisplayRegion('en_'.$iso, $locale);
                if (is_string($display) && $display !== '' && $display !== $iso) {
                    return $display;
                }
            }

            return self::COUNTRIES[$iso]['en'] ?? $iso;
        }

        return self::COUNTRIES[$iso][$locale] ?? $iso;
    }

    public function plans()
    {
        return $this->hasMany(CloudPlan::class, 'location_code', 'code');
    }
}
