<?php

namespace App\Models;

use App\Services\Provisioning\HetznerStorageCosts;
use App\Services\ProductPricing;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * یک پکیجِ فروش که مشتری آنلاین می‌خرد.
 */
class Product extends Model
{
    protected $fillable = [
        'name', 'name_en', 'name_tr', 'slug', 'category', 'group', 'server_id', 'locations', 'plan', 'currency_code',
        'price', 'price_eur', 'setup_fee', 'base_price_eur', 'base_setup_eur', 'cycle', 'tax_percent', 'specs', 'description',
        'requires_domain', 'is_active', 'sort',
    ];

    protected function casts(): array
    {
        return [
            'price'           => 'integer',
            'price_eur'       => 'integer',   // سنت — یورو exponent=2
            'setup_fee'       => 'integer',
            'base_price_eur'  => 'decimal:12',
            'base_setup_eur'  => 'decimal:12',
            'tax_percent'     => 'integer',
            'specs'           => 'array',
            'locations'       => 'array',
            'requires_domain' => 'boolean',
            'is_active'       => 'boolean',
            'sort'            => 'integer',
        ];
    }

    public const CATEGORIES = [
        'shared'      => 'هاست اشتراکی',
        'reseller'    => 'نمایندگی',
        'vps'         => 'سرور مجازی (VPS)',
        'dedicated'   => 'سرور اختصاصی',
        'plesk'       => 'Plesk',
        'directadmin' => 'DirectAdmin',
        // لایسنس نرم‌افزار: نه سرور می‌خواهد نه دامنه — شناسه‌اش IP مشتری است
        // و تحویلش از صفِ دستیِ ادمین می‌گذرد (فعال‌سازی نزدِ تأمین‌کننده).
        'license'     => 'لایسنس نرم‌افزار',
        'other'       => 'سایر',
    ];

    /** آیا این پکیج لایسنس نرم‌افزار است؟ (مسیرِ سفارش و تحویلش جداست) */
    public function isLicense(): bool
    {
        return $this->category === 'license';
    }

    /**
     * آیا خریدِ این پکیج باید یک **حسابِ نمایندگی** بسازد (نه هاستِ معمولی)؟
     *
     * 🔴 تنها تعریفِ «نمایندگی» در کلِ پروژه. بی‌این، `WhmProvisioner` همان
     * `createacct`ِ حسابِ عادی را می‌فرستد — بی‌`reseller=1`، بی‌ACL، بی‌سقف —
     * و مشتری پولِ «پنل نمایندگی» می‌دهد و یک cPanelِ ساده می‌گیرد. تحویل
     * «موفق» ثبت می‌شود و هیچ خطایی هیچ‌جا نیست.
     *
     * هم‌خانوادهٔ `isLicense()` بالا: هر دو دسته‌ای‌اند که مسیرِ تحویلشان با
     * هاستِ معمولی فرق دارد.
     */
    /**
     * نامِ محصول به زبانِ صفحه — تنها جایی که این تصمیم گرفته می‌شود.
     *
     * 🔴 ممیزی نهم: هر ۱۳۴ صفحهٔ سفارشِ en/tr نامِ **فارسی** نشان می‌دادند،
     * چون همه‌جا مستقیم `$product->name` خوانده می‌شد و آن ستون فقط فارسی
     * دارد. رشتهٔ RTL داخلِ عنوانِ LTR علاوه بر بدخوانی، بازچینشِ bidi
     * می‌سازد و `— €2.31/mo` جابه‌جا رندر می‌شود.
     *
     * مشتری EN/TR بدون ترجمه، عنوان محلی دسته و شناسهٔ محصول را می‌بیند؛
     * نام اصلی برای مدیریت و سوابق حفظ می‌شود.
     *
     * ⚠️ **این متد باید تنها درِ ورودی باشد.** هر جا `$product->name` مستقیم
     * روی صفحهٔ عمومی چاپ شود، همان یک‌جا دوباره نشت می‌کند و هیچ تستی جز
     * پیمایشِ کاملِ سایت نمی‌بیندش.
     */
    public function displayName(?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        if (in_array($locale, \App\Support\InternationalMarket::PILOT_LOCALES, true)) {
            $labels = (array) trans('product-labels', [], $locale);
            $title = (string) ($this->name_en ?: $this->name);
            if (isset($labels[$this->name]) || isset($labels[$title])) {
                return $labels[$this->name] ?? $labels[$title];
            }
            $category = array_key_exists($this->category, self::CATEGORIES) ? $this->category : 'other';
            $label = trans('panel.category_'.$category, [], $locale);
            return $label.' · '.(preg_match('/[\x{0600}-\x{06FF}]/u', $title) || blank($title) ? '#'.$this->id : $title);
        }

        $col = match ($locale) {
            'en' => 'name_en',
            'tr' => 'name_tr',
            default => null,
        };

        if ($col === null) { return (string) $this->name; }
        $name = filled($this->{$col}) ? (string) $this->{$col} : (string) $this->name;
        return preg_match('/[\x{0600}-\x{06FF}]/u', $name)
            ? trans('panel.category_'.(array_key_exists($this->category, self::CATEGORIES) ? $this->category : 'other'), [], $locale).' #'.$this->id
            : $name;
    }

    public function isReseller(): bool
    {
        return $this->category === 'reseller';
    }

    protected static function booted(): void
    {
        static::saving(function (self $p) {
            if (blank($p->slug)) {
                $p->slug = Str::slug($p->name) ?: 'pkg-'.Str::random(6);
            }
        });
    }

    public function server(): BelongsTo
    {
        return $this->belongsTo(Server::class);
    }

    /** قیمت مؤثر دوره از مبلغ بومی یورو و نرخ ذخیره‌شده نوسان. */
    public function effectivePrice(): int
    {
        if ($this->isStorageCatalogProduct()) {
            return (int) ($this->storageQuote()['irt'] ?? 0);
        }

        return app(ProductPricing::class)->toman((string) ($this->base_price_eur ?? '0'));
    }

    /** هزینهٔ راه‌اندازیِ مؤثر */
    public function effectiveSetup(): int
    {
        if ($this->isStorageCatalogProduct()) {
            return (int) ($this->storageQuote()['setup_irt'] ?? 0);
        }

        return app(ProductPricing::class)->toman((string) ($this->base_setup_eur ?? '0'));
    }

    public function isStorageCatalogProduct(): bool
    {
        return in_array($this->group, ['storage-box', 'object-storage', 'block-storage'], true);
    }

    public function storageQuote(): ?array
    {
        return match ($this->group) {
            'storage-box' => app(HetznerStorageCosts::class)->quoteForPlan((string) $this->plan),
            'object-storage' => app(\App\Services\ObjectStorage\HetznerObjectCosts::class)->quoteForPlan((string) $this->plan),
            'block-storage' => app(\App\Services\Provisioning\HetznerVolumeCosts::class)->quoteForPlan((string) $this->plan),
            default => null,
        };
    }

    public function storageConfigurationError(): ?string
    {
        return match ($this->group) {
            'storage-box' => app(HetznerStorageCosts::class)->configurationError($this),
            'object-storage' => app(\App\Services\ObjectStorage\HetznerObjectCosts::class)->configurationError($this),
            'block-storage' => app(\App\Services\Provisioning\HetznerVolumeCosts::class)->configurationError($this),
            default => null,
        };
    }

    public function orderCycles(): array
    {
        return $this->isStorageCatalogProduct() ? ['monthly'] : array_keys((array) config('billing.cycles', []));
    }

    /**
     * مبلغِ یک دورهٔ کامل (پیش از مالیات) با تخفیفِ پیش‌پرداختِ آن دوره و
     * ضریبِ مکان — همان چیزی که روی services.price قفل می‌شود.
     *
     * ⚠️ ترتیبِ عملیات عمدی است: اول ضرب‌ها روی پایهٔ **خام**، بعد یک‌بار
     * price_toman. اگر اول ماهانه را گرد می‌کردیم و بعد در ۱۲ ضرب می‌کردیم،
     * خطای گردکردن هم ×۱۲ می‌شد (تا ۶۰٬۰۰۰ تومان اختلاف در سال). یک ضربِ ارز و
     * یک گردکردن به ۱۰٬۰۰۰ در پایان.
     */
    /**
     * پایهٔ **ماهانه** از قیمتِ ذخیره‌شده.
     *
     * ⚠️ products.price مبلغِ «دورهٔ خودِ پکیج» است، نه همیشه ماهانه. اگر مدیری
     * پکیجی با cycle=yearly و قیمتِ سالانه بسازد و ما آن را ماهانه فرض کنیم،
     * دورهٔ سالانه ۱۲ برابر قیمت می‌خورد. پس اول به ماه تقسیم می‌کنیم.
     */
    private function monthlyBase(): BigDecimal
    {
        $own = Service::monthsIn((string) $this->cycle);

        return BigDecimal::of((string) ($this->base_price_eur ?? '0'))
            ->dividedBy(max(1, $own), 16, RoundingMode::HalfUp);
    }

    public function priceForCycle(string $cycle, ?string $country = null): int
    {
        if ($this->isStorageCatalogProduct()) {
            return $cycle === 'monthly' ? $this->effectivePrice() : 0;
        }

        $pricing = app(ProductPricing::class);
        if (! $pricing->available() || (float) $this->base_price_eur <= 0) {
            return 0;
        }

        $months = Service::monthsIn($cycle);

        // «یک‌بار» دوره ندارد؛ مبلغش همان قیمتِ ثابت است
        if ($months <= 0) {
            return $this->effectivePrice();
        }

        $discount = (int) (config('billing.cycles.'.$cycle.'.discount_pct') ?? 0);
        $mult = $country
            ? (float) (config('billing.locations.'.strtoupper($country).'.multiplier') ?? 1.0)
            : 1.0;

        $raw = $this->monthlyBase()->multipliedBy($months)->multipliedBy(100 - $discount)
            ->dividedBy(100, 16, RoundingMode::HalfUp)->multipliedBy((string) $mult);
        $price = $pricing->toman((string) $raw);
        if ($price <= 0) {
            return 0;
        }

        /*
        | 🔴 کفِ حاشیه — «هرگز زیرِ قیمتِ خرید نفروش».
        |
        | این‌جا و نه جای دیگر، چون ضرر دقیقاً از همین خط می‌آمد: تخفیفِ دوره
        | (سالانه ۲۰٪) از کلِ حاشیهٔ یک محصولِ بازفروشی بزرگ‌تر بود. ماهانه سود
        | می‌داد و سالانه ۱۳٪ ضرر — و چون تحویل موفق می‌شد، هیچ خطایی هیچ‌جا
        | ثبت نمی‌شد.
        |
        | اصلاحِ عددها کافی نبود: نرخِ ارز حرکت می‌کند، درصدِ تخفیف ویرایش‌پذیر
        | است، و پلنِ تازه هم اضافه می‌شود. پس کف **محاسبه** می‌شود.
        |
        | ⚠️ صفر یعنی «کفی نداریم» (پلنِ غیرِ هتزنر، یا کشِ بهای خالی) نه
        | «رایگان» — و در آن حالت این خط بی‌اثر است، نه بستنِ فروش. الگوی
        | `ResellerPricing::floored`.
        */
        return max($price, app(\App\Services\Provisioning\HetznerStorageCosts::class)
            ->floorToman((string) $this->plan, $months));
    }

    /**
     * گردکردنِ قیمتِ تومانی **رو به بالا** تا نزدیک‌ترین پله.
     *
     * خواستهٔ کارفرما: بعد از تغییرِ گروهی، عددها باید تمیز بمانند (۲۴۰٬۰۰۰ نه
     * ۲۳۷٬۴۵۰). رو به بالا هم عمدی است: گردکردنِ پایین یعنی تخفیفِ ناخواسته روی
     * کلِ کاتالوگ.
     */
    public static function roundUpToman(int|float $value, int $step = 10000): int
    {
        $step = max(1, $step);

        return (int) (ceil($value / $step) * $step);
    }

    /** گردکردنِ یورو رو به بالا تا نزدیک‌ترین ۱۰ سنت (۴٫۹۰ نه ۴٫۸۷) */
    public static function roundUpEur(int|float $cents, int $step = 10): int
    {
        $step = max(1, $step);

        return (int) (ceil($cents / $step) * $step);
    }

    /** برچسبِ فارسیِ گروه — از کاتالوگِ سایت اصلی می‌آید تا یکی بماند */
    public function groupLabel(): string
    {
        if (blank($this->group)) {
            return '—';
        }

        $cat = config('hosting.products.'.$this->group);

        return $cat ? (lc($cat)['t'] ?? $this->group) : $this->group;
    }

    /**
     * نامِ package در WHM — منبعِ یگانه.
     *
     * ⚠️ این باید با چیزی که createacct می‌فرستد یکی باشد. قبلاً seeder نامِ
     * پلنِ کاتالوگ («WP-5») را می‌نوشت ولی هیچ packageای در WHM با آن نام وجود
     * نداشت، پس هر خریدِ خودکار در مرحلهٔ تحویل شکست می‌خورد.
     */
    public function packageName(): string
    {
        return 'sn_'.substr(preg_replace('/[^a-z0-9]+/i', '_', (string) $this->slug), 0, 40);
    }

    /** معادلِ ماهانهٔ یک دوره — برای نمایشِ «ماهی X تومان» در صفحهٔ خرید */
    public function monthlyEquivalent(string $cycle, ?string $country = null): int
    {
        $months = max(1, Service::monthsIn($cycle));

        return (int) round($this->priceForCycle($cycle, $country) / $months);
    }

    /** درصدِ تخفیفِ آن دوره (برای برچسبِ «۱۵٪ ارزان‌تر») */
    public function savingPct(string $cycle): int
    {
        return (int) (config('billing.cycles.'.$cycle.'.discount_pct') ?? 0);
    }

    /**
     * Panel required by the sold product. Catalog Windows rows historically have
     * category=shared/reseller, so their stable group must take precedence.
     * Storage and non-hosting products keep their separate selection contracts.
     */
    public function hostingServerType(): ?string
    {
        if ($this->isStorageCatalogProduct()) {
            return null;
        }

        // These catalogues also have legacy shared/reseller rows. Their drivers
        // must win over the generic Linux panel, including on a stale form POST.
        if ($this->group === 'backup' && \App\Support\HostingCheckout::managed($this)) {
            return 'hetzner_storage';
        }
        if ($this->group === 'reseller-directadmin') {
            return 'directadmin';
        }

        if (in_array($this->group, ['windows', 'reseller-windows'], true)) {
            return 'plesk';
        }

        return match ($this->category) {
            'plesk' => 'plesk',
            'directadmin' => 'directadmin',
            'shared', 'reseller' => 'whm',
            default => null,
        };
    }

    /**
     * مکان‌هایی که این پکیج واقعاً قابلِ خرید است: اشتراکِ محدودیتِ خودِ پکیج
     * (اگر ست شده) با مکان‌هایی که سرورِ آمادهٔ فعال دارند.
     *
     * @return list<string>
     */
    public function availableCountries(): array
    {
        if ($this->isStorageCatalogProduct()) {
            if ($this->storageConfigurationError() !== null || ! $this->server?->canAcceptNew()) {
                return [];
            }

            $meta = match ($this->group) {
                'storage-box' => app(HetznerStorageCosts::class)->metadataForPlan((string) $this->plan),
                'object-storage' => app(\App\Services\ObjectStorage\HetznerObjectCosts::class)->metadataForPlan((string) $this->plan),
                'block-storage' => app(\App\Services\Provisioning\HetznerVolumeCosts::class)->metadataForPlan((string) $this->plan),
            };
            $country = strtoupper((string) ($meta['country'] ?? ''));
            $allowed = array_map('strtoupper', (array) $this->locations);

            return preg_match('/^[A-Z]{2}$/D', $country) && in_array($country, $allowed, true) ? [$country] : [];
        }

        $panelType = $this->hostingServerType();
        $automated = \App\Support\HostingCheckout::managed($this);
        if ($automated && $panelType === 'hetzner_storage') {
            $target = $this->server;
            $country = strtoupper((string) $target?->country);
            $allowed = array_map('strtoupper', (array) $this->locations);
            if ($target?->type !== $panelType || ! $target->canAcceptNew() || ! $target->isAutoProvisioned()
                || $country !== 'DE' || ($allowed && ! in_array($country, $allowed, true))
                || ! app(HetznerStorageCosts::class)->offerForBilling((string) $this->plan)) {
                return [];
            }

            return [$country];
        }
        $available = $panelType === null ? Server::availableCountries() : Server::query()
            ->where('type', $panelType)
            ->where('status', 'active')
            ->whereNotNull('country')
            ->get()
            ->filter(fn (Server $server) => $server->canAcceptNew() && (! $automated || $server->isAutoProvisioned()))
            ->map(fn (Server $server) => strtoupper((string) $server->country))
            ->unique()
            ->values()
            ->all();
        $allowed = array_filter((array) ($this->locations ?? []));

        if ($allowed === []) {
            return $available;                       // null/خالی = هرجا که سرور داریم
        }

        $allowed = array_map('strtoupper', $allowed);

        return array_values(array_intersect($available, $allowed));
    }

    public function pickOrderServer(string $country): ?Server
    {
        if (! in_array(strtoupper($country), $this->availableCountries(), true)) {
            return null;
        }

        if ($this->isStorageCatalogProduct()) {
            return $this->server;
        }

        $panelType = $this->hostingServerType();
        if ($panelType === 'hetzner_storage') {
            return $this->server;
        }
        $automated = \App\Support\HostingCheckout::managed($this);

        return $panelType === null ? Server::pickForCountry($country) : Server::query()
            ->where('type', $panelType)
            ->where('status', 'active')
            ->whereRaw('UPPER(country) = ?', [strtoupper($country)])
            ->orderBy('active_accounts')
            ->get()
            ->first(fn (Server $server) => $server->canAcceptNew() && (! $automated || $server->isAutoProvisioned()));
    }

    /**
     * نرخِ مالیاتِ **قابلِ اعمال** روی این فروش — نه صرفاً ستونِ محصول.
     *
     * ═══ 🔴 تصمیمِ کارفرما (شهریور ۱۴۰۵) ═══
     *
     * «قیمت‌های تومان بله ارزش افزوده دارد، ولی یورو نه.»
     *
     * ارزش افزوده یک مالیاتِ **ایرانی** است و به فروشِ داخلی تعلق می‌گیرد.
     * تا امروز `tax_percent` بی‌قیدِ زبان اعمال می‌شد، یعنی مشتریِ یورویی هم
     * ۱۰٪ مالیاتِ ایران می‌پرداخت — عددی که نه ما موظف به وصولش بودیم و نه
     * او به پرداختش. **بی‌هیچ خطایی، روی هر تراکنش.**
     *
     * ⚠️ نشانه عمداً **ارز** است نه زبان: اگر روزی مشتریِ ایرانی صفحهٔ
     * انگلیسی را ببیند ولی تومان بپردازد، مالیات باید بیاید. آنچه مالیات را
     * تعیین می‌کند پولِ معامله است، نه زبانِ صفحه.
     */
    public function effectiveTaxPercent(): int
    {
        return app()->getLocale() === 'fa' ? (int) $this->tax_percent : 0;
    }

    /** مالیاتِ هر دوره (روی قیمتِ مؤثر) */
    public function taxAmount(): int
    {
        return (int) round($this->effectivePrice() * $this->effectiveTaxPercent() / 100);
    }

    /** مبلغِ کلِ اولین صورت‌حساب (دوره + راه‌اندازی + مالیاتِ هردو) */
    public function firstTotal(): int
    {
        $base = $this->effectivePrice() + $this->effectiveSetup();

        return $base + (int) round($base * $this->effectiveTaxPercent() / 100);
    }

    /** مبلغِ دوره‌ایِ بعدی (بدونِ راه‌اندازی) */
    public function recurringTotal(): int
    {
        return $this->effectivePrice() + $this->taxAmount();
    }

    public function cycleLabel(): string
    {
        return Service::labelFor((string) $this->cycle);
    }

    public function categoryLabel(): string
    {
        return self::CATEGORIES[$this->category] ?? $this->category;
    }

    /**
     * آیا این پکیج می‌تواند ضمانت تجاری ۱۴ روزه هاست ایران را نمایش دهد؟
     * فقط هاست/نمایندگی با سرور تحویل احرازشده در ایران؛ سرورها و محل تحویل
     * نامعلوم یا مختلط مشمول نیستند. این متد مجوز اجرای بازپرداخت مالی نیست.
     */
    public function isRefundable(): bool
    {
        if (! in_array($this->category, ['shared', 'reseller', 'plesk', 'directadmin'], true)) {
            return false;
        }

        $server = $this->server;
        if (! $server || strtoupper((string) $server->country) !== 'IR'
            || ! in_array($server->type, ['whm', 'plesk', 'directadmin'], true)) {
            return false;
        }

        // Do not promise the guarantee when the order can select a foreign location.
        foreach ((array) $this->locations as $country) {
            if (strtoupper((string) $country) !== 'IR') {
                return false;
            }
        }

        return true;
    }

    /**
     * پکیج‌های «پرچم‌دار» برای sitemap و llms — ممیزی ۶ (سئو): «ایندکس کن،
     * اما فقط ۱۰–۱۵ SKU پرچم‌دار در sitemap؛ بقیه noindex,follow» تا ۶۴ صفحهٔ
     * هم‌قالب، ریسکِ «محتوای مقیاس‌شده» نسازد.
     *
     * تعریفِ پرچم‌دار، همان `popular => true`ِ config است که صفحهٔ محصول نشان
     * می‌دهد (اسلاگِ DB = `{group}-{شمارهٔ پلن}`). یک منبعِ حقیقت، نه فهرستِ دستی.
     *
     * @return list<string>
     */
    public static function flagshipSlugs(int $cap = 15): array
    {
        $out = [];

        foreach ((array) config('hosting.products', []) as $group => $p) {
            foreach ((array) ($p['plans'] ?? []) as $i => $plan) {
                if (! empty($plan['popular'])) {
                    $out[] = $group.'-'.($i + 1);
                }
            }
        }

        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('products')) {
                $active = static::where('is_active', true)->whereIn('slug', $out)->pluck('slug')->all();
                $out = array_values(array_intersect($out, $active));
            }
        } catch (\Throwable) {
            // بی‌DB هم فهرستِ configی کافی است؛ sitemap نباید ۵۰۰ شود
        }

        return array_slice($out, 0, $cap);
    }

    /**
     * همهٔ SKUهای فعالِ دارای صفحهٔ /order — برای sitemap (ممیزی ۷، قلم ۲:
     * «۶۴ از ۶۴ در sitemap»). همان منبعِ حقیقتِ flagshipSlugs، بدونِ شرطِ
     * popular و بدونِ سقف؛ ترتیب همان ترتیبِ config تا خروجی قطعی باشد.
     *
     * ⚠️ فقط اسلاگ‌هایی که هم در config هستند هم (اگر DB در دسترس است) ردیفِ
     * فعالِ products دارند — صفحهٔ سفارشِ محصولِ غیرفعال ۴۰۴ است و نباید
     * به sitemap برود.
     *
     * @return list<string>
     */
    public static function orderableSlugs(): array
    {
        $out = [];

        foreach ((array) config('hosting.products', []) as $group => $p) {
            foreach (array_keys((array) ($p['plans'] ?? [])) as $i) {
                $out[] = $group.'-'.($i + 1);
            }
        }

        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('products')) {
                // صفحهٔ /order فقط برای ردیفِ فعالِ DB رندر می‌شود، پس با DB
                // در دسترس، خودِ DB منبعِ حقیقت است (شاملِ محصولی که مدیر
                // مستقیم ساخته و در config نیست). ترتیبِ اسلاگ قطعی است.
                return static::where('is_active', true)->orderBy('slug')->pluck('slug')->all();
            }
        } catch (\Throwable) {
            // بی‌DB، فهرستِ configی؛ sitemap نباید ۵۰۰ شود
        }

        return $out;
    }
}
