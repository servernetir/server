<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * یک قطعهٔ سرور در فروشگاه.
 *
 * ⚠️ `attrs` ماشین‌خوان است و `specs` آدم‌خوان. فیلتر و مقایسه از اولی
 * می‌خوانند، جدولِ صفحهٔ محصول از دومی. یکی‌کردنشان یعنی یا فیلتر از دست
 * می‌رود یا خوانایی.
 */
class ServerPart extends Model
{
    protected $fillable = [
        'slug', 'category', 'brand', 'compat_gens', 'condition',
        'price_contact', 'price_irt', 'price_eur',
        'in_stock', 'popular', 'active', 'sort',
        'name', 'tagline', 'summary', 'body', 'specs', 'attrs', 'gallery',
    ];

    protected $casts = [
        'compat_gens'   => 'array',
        'price_contact' => 'boolean',
        'in_stock'      => 'boolean',
        'popular'       => 'boolean',
        'active'        => 'boolean',
        'sort'          => 'integer',
        'price_irt'     => 'integer',
        'price_eur'     => 'integer',
        'name'          => 'array',
        'tagline'       => 'array',
        'summary'       => 'array',
        'body'          => 'array',
        'specs'         => 'array',
        'attrs'         => 'array',
        'gallery'       => 'array',
    ];

    /**
     * دسته‌های فروشگاه — **تنها منبع**.
     *
     * ⚠️ ترتیب عمدی است و همان ترتیبِ سایدبار می‌شود: از چیزی که خریدار
     * بیشتر دنبالش است به کمتر. شاسی اول است چون نقطهٔ شروعِ ساختِ سرور است.
     */
    public const EQUIPMENT_CATEGORIES = [
        'storage' => ['icon' => 'db', 'fa' => 'استوریج SAN و NAS', 'en' => 'SAN & NAS storage', 'tr' => 'SAN ve NAS depolama', 'ru' => 'Системы хранения SAN и NAS', 'az' => 'SAN və NAS saxlama sistemləri', 'fr' => 'Stockage SAN et NAS', 'ar' => 'أنظمة التخزين SAN وNAS'],
        'rack' => ['icon' => 'server', 'fa' => 'رک شبکه و دیتاسنتر', 'en' => 'Network & server racks', 'tr' => 'Ağ ve sunucu rack kabinleri', 'ru' => 'Сетевые и серверные стойки', 'az' => 'Şəbəkə və server rəfləri', 'fr' => 'Racks réseau et serveurs', 'ar' => 'رفوف الشبكات والخوادم'],
        'ups' => ['icon' => 'zap', 'fa' => 'UPS و برق پشتیبان', 'en' => 'UPS & backup power', 'tr' => 'UPS ve yedek güç', 'ru' => 'ИБП (UPS) и резервное питание', 'az' => 'UPS və ehtiyat enerji təchizatı', 'fr' => 'Onduleurs (UPS) et alimentation de secours', 'ar' => 'مزودات الطاقة غير المنقطعة (UPS) والطاقة الاحتياطية'],
        'switch' => ['icon' => 'globe', 'fa' => 'سوئیچ شبکه', 'en' => 'Network switches', 'tr' => 'Ağ anahtarları', 'ru' => 'Сетевые коммутаторы', 'az' => 'Şəbəkə kommutatorları', 'fr' => 'Commutateurs réseau', 'ar' => 'مبدّلات الشبكة'],
        'pdu' => ['icon' => 'zap', 'fa' => 'PDU و توزیع برق رک', 'en' => 'Rack power distribution', 'tr' => 'Rack güç dağıtımı', 'ru' => 'Распределение питания в стойке', 'az' => 'Rəfdə enerji paylanması', 'fr' => 'Distribution électrique en rack', 'ar' => 'توزيع الطاقة في الرفوف'],
    ];

    public const CATEGORIES = [
        'chassis' => ['icon' => 'server', 'fa' => 'شاسی و بربون', 'en' => 'Chassis & barebones', 'tr' => 'Kasa ve barebone', 'ru' => 'Шасси и серверные комплекты barebone', 'az' => 'Şassi və barebone dəstləri', 'fr' => 'Châssis et systèmes barebone', 'ar' => 'هياكل الخوادم وأنظمة Barebone'],
        'cpu'     => ['icon' => 'cpu',    'fa' => 'پردازنده',          'en' => 'Processors',                 'tr' => 'İşlemciler', 'ru' => 'Процессоры', 'az' => 'Prosessorlar', 'fr' => 'Processeurs', 'ar' => 'المعالجات'],
        'ram'     => ['icon' => 'zap',    'fa' => 'حافظه (RAM)',       'en' => 'Memory (RAM)',               'tr' => 'Bellek (RAM)', 'ru' => 'Оперативная память (RAM)', 'az' => 'Operativ yaddaş (RAM)', 'fr' => 'Mémoire vive (RAM)', 'ar' => 'ذاكرة الوصول العشوائي (RAM)'],
        'disk'    => ['icon' => 'db',     'fa' => 'دیسک و ذخیره‌سازی',  'en' => 'Drives & storage',           'tr' => 'Disk ve depolama', 'ru' => 'Накопители и системы хранения', 'az' => 'Disklər və saxlama sistemləri', 'fr' => 'Disques et stockage', 'ar' => 'الأقراص والتخزين'],
        'raid'    => ['icon' => 'box',    'fa' => 'کنترلر RAID',       'en' => 'RAID controllers',           'tr' => 'RAID denetleyiciler', 'ru' => 'Контроллеры RAID', 'az' => 'RAID kontrollerləri', 'fr' => 'Contrôleurs RAID', 'ar' => 'وحدات تحكم RAID'],
        'nic'     => ['icon' => 'globe',  'fa' => 'کارت شبکه',         'en' => 'Network cards',              'tr' => 'Ağ kartları', 'ru' => 'Сетевые карты', 'az' => 'Şəbəkə kartları', 'fr' => 'Cartes réseau', 'ar' => 'بطاقات الشبكة'],
        'psu'     => ['icon' => 'zap',    'fa' => 'منبع تغذیه',        'en' => 'Power supplies',             'tr' => 'Güç kaynakları', 'ru' => 'Блоки питания', 'az' => 'Enerji təchizatı blokları', 'fr' => 'Blocs d’alimentation', 'ar' => 'مزودات الطاقة'],
        'gpu'     => ['icon' => 'cpu',    'fa' => 'کارت گرافیک',       'en' => 'GPUs',                       'tr' => 'Ekran kartları', 'ru' => 'Графические процессоры (GPU)', 'az' => 'Qrafik prosessorlar (GPU)', 'fr' => 'Processeurs graphiques (GPU)', 'ar' => 'وحدات معالجة الرسومات (GPU)'],
        'other'   => ['icon' => 'box',    'fa' => 'سایر قطعات',        'en' => 'Other parts',                'tr' => 'Diğer parçalar', 'ru' => 'Другие комплектующие', 'az' => 'Digər ehtiyat hissələri', 'fr' => 'Autres composants', 'ar' => 'مكونات أخرى'],
        ...self::EQUIPMENT_CATEGORIES,
    ];

    /**
     * برچسب و واحدِ ویژگی‌های ماشین‌خوان — پایهٔ جدولِ مقایسه.
     *
     * 🔴 بی‌این نگاشت، جدولِ مقایسه کلیدِ خام (`cores`) نشان می‌داد. و بدتر:
     * واحد نداشت، یعنی «۲٫۲» می‌دید و نمی‌فهمید گیگاهرتز است یا ترابایت.
     *
     * ⚠️ `higher_better` برای رنگ‌کردنِ بهترین مقدار در مقایسه است. برای
     * توانِ مصرفی **کمتر** بهتر است — نادیده‌گرفتنش یعنی جدول پرمصرف‌ترین
     * قطعه را برنده نشان می‌داد.
     */
    public const ATTR_LABELS = [
        'reference_clock' => ['fa' => 'فرکانس در مرجع سازنده', 'en' => 'Manufacturer-listed clock', 'tr' => 'Üreticinin listelediği frekans', 'unit' => '', 'higher_better' => false, 'ru' => 'Частота по данным производителя', 'az' => 'İstehsalçının göstərdiyi tezlik', 'fr' => 'Fréquence indiquée par le fabricant', 'ar' => 'التردد المدرج لدى المصنّع'],
        'socket' => ['fa' => 'سوکت', 'en' => 'Socket', 'tr' => 'Soket', 'unit' => '', 'higher_better' => false, 'ru' => 'Разъём процессора', 'az' => 'Prosessor yuvası', 'fr' => 'Socket processeur', 'ar' => 'مقبس المعالج'],
        'memory_type' => ['fa' => 'نوع حافظه', 'en' => 'Memory type', 'tr' => 'Bellek türü', 'unit' => '', 'higher_better' => false, 'ru' => 'Тип памяти', 'az' => 'Yaddaş növü', 'fr' => 'Type de mémoire', 'ar' => 'نوع الذاكرة'],
        'interface' => ['fa' => 'رابط اتصال', 'en' => 'Interface', 'tr' => 'Arayüz', 'unit' => '', 'higher_better' => false, 'ru' => 'Интерфейс', 'az' => 'İnterfeys', 'fr' => 'Interface de connexion', 'ar' => 'واجهة الاتصال'],
        'cores'     => ['fa' => 'هسته',         'en' => 'Cores',          'tr' => 'Çekirdek',     'unit' => '',     'higher_better' => true, 'ru' => 'Ядра', 'az' => 'Nüvələr', 'fr' => 'Cœurs', 'ar' => 'الأنوية'],
        'threads'   => ['fa' => 'رشته',         'en' => 'Threads',        'tr' => 'İş parçacığı', 'unit' => '',     'higher_better' => true, 'ru' => 'Потоки', 'az' => 'İcra axınları', 'fr' => 'Fils d’exécution', 'ar' => 'خيوط التنفيذ'],
        'ghz'       => ['fa' => 'فرکانس پایه',  'en' => 'Base clock',     'tr' => 'Temel hız',    'unit' => 'GHz',  'higher_better' => true, 'ru' => 'Базовая частота', 'az' => 'Baza tezliyi', 'fr' => 'Fréquence de base', 'ar' => 'التردد الأساسي'],
        'ghz_turbo' => ['fa' => 'فرکانس توربو', 'en' => 'Turbo clock',    'tr' => 'Turbo hız',    'unit' => 'GHz',  'higher_better' => true, 'ru' => 'Частота Turbo', 'az' => 'Turbo tezliyi', 'fr' => 'Fréquence turbo', 'ar' => 'تردد التوربو'],
        'cache_mb'  => ['fa' => 'کش',           'en' => 'Cache',          'tr' => 'Önbellek',     'unit' => 'MB',   'higher_better' => true, 'ru' => 'Кэш-память', 'az' => 'Keş yaddaşı', 'fr' => 'Mémoire cache', 'ar' => 'ذاكرة التخزين المؤقت'],
        'tdp'       => ['fa' => 'توان مصرفی',   'en' => 'TDP',            'tr' => 'TDP',          'unit' => 'W',    'higher_better' => false, 'ru' => 'Расчётная тепловая мощность (TDP)', 'az' => 'İstilik üzrə hesablanmış güc (TDP)', 'fr' => 'Enveloppe thermique (TDP)', 'ar' => 'قدرة التصميم الحراري (TDP)'],
        'gb'        => ['fa' => 'ظرفیت',        'en' => 'Capacity',       'tr' => 'Kapasite',     'unit' => 'GB',   'higher_better' => true, 'ru' => 'Ёмкость', 'az' => 'Tutum', 'fr' => 'Capacité', 'ar' => 'السعة'],
        'speed_mts' => ['fa' => 'سرعت',         'en' => 'Speed',          'tr' => 'Hız',          'unit' => 'MT/s', 'higher_better' => true, 'ru' => 'Скорость', 'az' => 'Sürət', 'fr' => 'Vitesse', 'ar' => 'السرعة'],
        'iops'      => ['fa' => 'IOPS تخمینی',  'en' => 'Estimated IOPS', 'tr' => 'Tahmini IOPS', 'unit' => '',     'higher_better' => true, 'ru' => 'Оценочное число IOPS', 'az' => 'Təxmini IOPS', 'fr' => 'IOPS estimées', 'ar' => 'عمليات الإدخال والإخراج المقدرة (IOPS)'],
        'ports'     => ['fa' => 'تعداد پورت',   'en' => 'Ports',          'tr' => 'Port sayısı',  'unit' => '',     'higher_better' => true, 'ru' => 'Количество портов', 'az' => 'Portların sayı', 'fr' => 'Nombre de ports', 'ar' => 'عدد المنافذ'],
        'gbps'      => ['fa' => 'سرعت پورت',    'en' => 'Port speed',     'tr' => 'Port hızı',    'unit' => 'Gb/s', 'higher_better' => true, 'ru' => 'Скорость порта', 'az' => 'Port sürəti', 'fr' => 'Débit du port', 'ar' => 'سرعة المنفذ'],
        'watt'      => ['fa' => 'توان',         'en' => 'Output',         'tr' => 'Güç',          'unit' => 'W',    'higher_better' => true, 'ru' => 'Выходная мощность', 'az' => 'Çıxış gücü', 'fr' => 'Puissance de sortie', 'ar' => 'قدرة الخرج'],
        'bays'      => ['fa' => 'جایگاه دیسک',  'en' => 'Drive bays',     'tr' => 'Disk yuvası',  'unit' => '',     'higher_better' => true, 'ru' => 'Отсеки накопителей', 'az' => 'Disk yuvaları', 'fr' => 'Baies de disques', 'ar' => 'حجرات الأقراص'],
        'u'         => ['fa' => 'ارتفاع رک',    'en' => 'Rack height',    'tr' => 'Raf yüksekliği', 'unit' => 'U',  'higher_better' => false, 'ru' => 'Высота стойки', 'az' => 'Rəf hündürlüyü', 'fr' => 'Hauteur en rack', 'ar' => 'ارتفاع الرف'],
        'va' => ['fa' => 'توان ظاهری', 'en' => 'Apparent power', 'tr' => 'Görünür güç', 'unit' => 'VA', 'higher_better' => false, 'ru' => 'Полная мощность', 'az' => 'Tam güc', 'fr' => 'Puissance apparente', 'ar' => 'القدرة الظاهرية'],
        'amps' => ['fa' => 'جریان نامی', 'en' => 'Rated current', 'tr' => 'Anma akımı', 'unit' => 'A', 'higher_better' => false, 'ru' => 'Номинальный ток', 'az' => 'Nominal cərəyan', 'fr' => 'Courant nominal', 'ar' => 'التيار الاسمي'],
        'outlets' => ['fa' => 'تعداد خروجی', 'en' => 'Outlets', 'tr' => 'Priz sayısı', 'unit' => '', 'higher_better' => false, 'ru' => 'Розетки', 'az' => 'Çıxışların sayı', 'fr' => 'Prises de sortie', 'ar' => 'المخارج'],
        'width_mm' => ['fa' => 'عرض', 'en' => 'Width', 'tr' => 'Genişlik', 'unit' => 'mm', 'higher_better' => false, 'ru' => 'Ширина', 'az' => 'En', 'fr' => 'Largeur', 'ar' => 'العرض'],
        'depth_mm' => ['fa' => 'عمق', 'en' => 'Depth', 'tr' => 'Derinlik', 'unit' => 'mm', 'higher_better' => false, 'ru' => 'Глубина', 'az' => 'Dərinlik', 'fr' => 'Profondeur', 'ar' => 'العمق'],
    ];

    /**
     * ستون‌هایی که **کارتِ فهرست** لازم دارد — و نه بیشتر.
     *
     * 🔴 چرا: `body` متنِ سئوی سه‌زبانه است و به‌تنهایی حدودِ ۱۲ کیلوبایت در
     * هر ردیف. صفحهٔ نسل تا ۵۰ قطعه می‌آورد و از هرکدام فقط نام و قیمت را
     * نشان می‌دهد — یعنی نیم مگابایت JSON از دیتابیس خوانده و decode می‌شد
     * که هیچ‌جا چاپ نمی‌شد. هیچ خطایی نداشت؛ فقط صفحه کند بود.
     *
     * ⚠️ `id` لازم است (کلیدِ حلقه و مقایسهٔ «به‌جز خودش») و `popular` برای
     * مرتب‌سازی. حذفِ هرکدام یعنی Eloquent موقعِ دسترسی خطای ستونِ غایب بدهد.
     */
    public const CARD_COLUMNS = [
        'id', 'slug', 'category', 'brand', 'compat_gens', 'condition',
        'price_contact', 'price_eur', 'price_irt', 'in_stock', 'popular',
        'sort', 'name', 'tagline', 'attrs', 'gallery',
    ];

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('active', true);
    }

    /**
     * قطعه‌های سازگار با یک نسل.
     *
     * ⚠️ قطعهٔ بدونِ فهرستِ سازگاری «عمومی» است (مثلِ کارتِ شبکهٔ استاندارد) و
     * باید در همهٔ نسل‌ها دیده شود. بی‌شاخهٔ `orWhereNull`، بی‌صدا از فروشگاه
     * غیب می‌شد — نه خطایی، نه ردیفی، فقط نبودن.
     */
    public function scopeForGeneration(Builder $q, string $gen): Builder
    {
        return $q->whereNotIn('category', array_keys(self::EQUIPMENT_CATEGORIES))->where(function (Builder $w) use ($gen) {
            $w->whereJsonContains('compat_gens', $gen)
                ->orWhereNull('compat_gens');
        });
    }

    public function label(?string $locale = null): string
    {
        $loc = $locale ?? app()->getLocale();

        if (in_array($loc, ['fr', 'az', 'ar', 'ru'], true)) {
            return (string) ($this->name[$loc] ?? $this->name['en'] ?? $this->name['fa'] ?? $this->slug);
        }

        return (string) ($this->name[$loc] ?? $this->name['fa'] ?? $this->slug);
    }

    public function cardTagline(): ?string
    {
        $locale = app()->getLocale();
        $line = $this->tagline[$locale] ?? null;
        if ($line !== null || ! in_array($locale, ['fr', 'az', 'ar', 'ru'], true)) {
            return $line ?? $this->tagline['fa'] ?? null;
        }

        $technical = $this->tagline['en'] ?? null;
        if (! $technical) {
            return null;
        }

        $words = [
            'fr' => ['cœurs', 'threads', 'jusqu’à', 'processeur serveur', 'mémoire serveur', 'matériel de stockage'],
            'az' => ['nüvə', 'axın', 'maksimum', 'server prosessoru', 'server yaddaşı', 'yaddaş avadanlığı'],
            'ar' => ['نواة', 'مسار معالجة', 'حتى', 'معالج خادم', 'ذاكرة خادم', 'معدات تخزين'],
            'ru' => ['ядер', 'потоков', 'до', 'серверный процессор', 'серверная память', 'оборудование для хранения данных'],
        ];

        return strtr($technical, array_combine(
            ['cores', 'threads', 'up to', 'server processor', 'server memory', 'storage hardware'],
            $words[$locale]
        ));
    }

    /** برچسبِ دسته در زبانِ جاری. */
    public function categoryLabel(?string $locale = null): string
    {
        $loc = $locale ?? app()->getLocale();

        return (string) (self::CATEGORIES[$this->category][$loc] ?? $this->category);
    }

    /**
     * قیمتِ نمایشی، یا `null` اگر استعلامی است.
     *
     * 🔴 مبنا **یورو** است نه تومان.
     *
     * قطعهٔ سرور از بازارِ جهانی می‌آید و قیمتش یورویی است. اگر عددِ تومانی
     * ذخیره می‌شد، با هر جهشِ ارز کلِ کاتالوگ باید دستی به‌روز می‌شد — که
     * نمی‌شود — و فروشگاه بی‌سروصدا زیرِ قیمتِ خرید می‌فروخت.
     *
     * ⚠️ `price_irt` **override فقط برای فارسی** است، نه قیمتِ دوم: بعضی
     * قطعه‌ها را از بازارِ داخلی می‌خریم و قیمتِ تومانی‌شان ربطی به نرخِ ارز
     * ندارد. صفحهٔ en/tr همچنان `price_eur` را می‌بیند؛ اگر آن خالی باشد،
     * آن‌جا «استعلام کنید» می‌شود — که راست است، چون قیمتِ یوروییِ آن قطعه
     * را واقعاً نداریم.
     *
     * `null` عمداً از صفر جدا است: صفر یعنی «رایگان» و روی قطعهٔ سرور فاجعه
     * است. همان قاعدهٔ `site_price()` که در این پروژه یک بار گران تمام شده.
     */
    public function displayPrice(): ?string
    {
        if ($this->price_contact) {
            return null;
        }

        return part_price($this->price_eur === null ? null : (int) $this->price_eur);
    }

    /** قیمتِ خام به یورو — برای مرتب‌سازی و schema.org، بی‌قالبِ نمایشی. */
    public function eurAmount(): ?float
    {
        if ($this->price_contact || (int) $this->price_eur <= 0) {
            return null;
        }

        return round((int) $this->price_eur / 100, 2);
    }
}
