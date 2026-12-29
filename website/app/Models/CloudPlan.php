<?php

namespace App\Models;

use App\Services\Cloud\RobotGpuCatalog;
use App\Services\Customer\CloudPublicLabel;
use App\Services\Customer\PersianCloudSales;
use App\Services\Cloud\RobotGpuSales;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * پلنِ سرورِ ابری — هر ردیف «یک پلن نزدِ یک ارائه‌دهنده در یک مکان».
 *
 * ⚠️ ستونِ `provider` **هرگز** نباید به ویوی عمومی برسد. برای همین
 * `$hidden` تنظیم شده تا اگر روزی مدلی به‌صورتِ JSON در پاسخِ API نشست،
 * نامِ ارائه‌دهنده به‌طورِ تصادفی لو نرود.
 *
 * مشتری «عرضه» (offer) می‌بیند نه ردیف: `offers()` ردیف‌های هم‌مشخصات را در یک
 * اسلاگ گروه می‌کند و **ارزان‌ترینِ موجود** را نمایندهٔ گروه می‌گذارد. یعنی اگر
 * هتزنر و آیزا هر دو ۲هسته/۴گیگ در فرانکفورت داشته باشند، یک کارت روی سایت است
 * و ما هر بار از ارزان‌ترین تحویل می‌دهیم.
 */
class CloudPlan extends Model
{
    protected $fillable = [
        'provider', 'provider_ref', 'provider_location', 'location_code',
        'public_name', 'slug', 'vcpu', 'ram_mb', 'disk_gb', 'boot_disk_gb', 'data_disk_gb', 'disk_type',
        'traffic_gb', 'network_terms', 'cpu_kind', 'arch', 'cost_eur_cents', 'cost_hour_eur_micro', 'setup_eur_cents', 'price_eur_cents',
        'price_irt', 'is_active', 'in_stock', 'sort', 'synced_at',
        'previous_cost_eur_cents', 'cost_changed_at',
        'admin_disabled', 'admin_note',
        // ⚠️ بی‌این‌ها `updateOrCreate` همگام‌ساز آنها را **بی‌صدا** دور
        //    می‌ریزد و صفحهٔ /gpu برای همیشه خالی می‌مانَد — همان تلهٔ
        //    `created_at`ِ ActivityLog، این‌بار روی یک محصولِ کامل.
        'gpu_model', 'gpu_count', 'gpu_vram_mb', 'is_interruptible',
    ];

    /** حفاظِ سفیدبرچسبی: این ستون‌ها در هیچ JSONای بیرون نمی‌روند */
    protected $hidden = [
        'provider', 'provider_ref', 'provider_location',
        // بهایِ تمام‌شده و تاریخِ تغییرش دادهٔ داخلیِ ما است؛ مشتری نباید
        // بتواند حاشیهٔ سودمان را حساب کند.
        'cost_eur_cents', 'cost_hour_eur_micro', 'previous_cost_eur_cents', 'cost_changed_at',
        // بهایِ راه‌اندازی هم بهاست — از هر JSON بیرون می‌مانَد
        'setup_eur_cents',
    ];

    protected $casts = [
        'network_terms'   => 'array',
        'is_active'       => 'bool',
        'in_stock'        => 'bool',
        'synced_at'       => 'datetime',
        'cost_changed_at' => 'datetime',
        'admin_disabled'  => 'bool',
    ];

    /** Filter before choosing the cheapest row, including unavailable shelf cards. */
    public function scopeForStorefront(Builder $query): Builder
    {
        if (! PersianCloudSales::allows()) {
            return $query->where('provider', '!=', 'arvan');
        }

        return $query->where(fn ($q) => $q->where('provider', '!=', 'arvan')
            ->orWhere(fn ($sku) => $sku->where('slug', 'not like', '%arvan%')
                ->where('slug', 'not like', '%آروان%')));
    }

    public function storefrontName(): string
    {
        return $this->provider === 'arvan'
            ? CloudPublicLabel::safe((string) $this->public_name)
            : (string) $this->public_name;
    }

    public function isRobotGpu(): bool
    {
        return $this->provider === 'hetzner-robot' && RobotGpuCatalog::supported((string) $this->provider_ref);
    }

    public function toArray(): array
    {
        $data = parent::toArray();
        if ($this->isRobotGpu()) {
            unset($data['network_terms']['pricing_proof'], $data['network_terms']['os_refs'], $data['network_terms']['description_fingerprint']);
        }

        return $data;
    }

    public function location()
    {
        return $this->belongsTo(CloudLocation::class, 'location_code', 'code');
    }

    // ─────────────────── آیا این ردیف ساعتی خریدنی است؟ ───────────────────

    /**
     * زیرساخت‌هایی که سفارشِ ما «ترمِ صورت‌حساب» را همراه می‌برد — و می‌توانند
     * آن ترم را برای یک محصولِ خاص **رد** کنند.
     *
     * ⚠️ بقیه این‌طور نیستند: هتزنر و پراکسموکس و آروان ذاتاً ساعتی
     * می‌سنجند و سفارششان اصلاً فیلدِ ترم ندارد، پس چیزی برای ردکردن نیست.
     */
    private const TERM_BASED_PROVIDERS = ['aeza'];

    /**
     * 🔴 آیا این ردیف را می‌شود **ساعتی خرید** — نه اینکه ساعتی‌اش را چند
     * بفروشیم.
     *
     * ═══ چرا این متد لازم شد (۱۱ شهریور ۱۴۰۵) ═══
     *
     * `hourlyIrt()` وقتی زیرساخت نرخِ ساعتی اعلام نکرده، بی‌صدا به
     * «ماهانه ÷ ۷۲۰» برمی‌گردد. آن fallback برای **قیمت‌گذاری** درست است
     * (کفِ نداشتنِ نرخ)، ولی به‌عنوانِ **مجوزِ فروش** خوانده می‌شد: پلنی که
     * زیرساخت اصلاً ساعتی نمی‌فروشدش، با قیمتی حدسی ساعتی عرضه می‌شد.
     *
     * سرویس‌های #۹۶ و #۹۸ (۱۰ شهریور، سوئد—استکهلم، ۸۰۰ ت/ساعت = ۵۳۰٬۰۰۰÷۷۲۰)
     * پولشان از کیفِ پول کم شد و تحویل با
     * `400 Product 269 does not support term 'hour'` شکست. یک مشتری شش سفارشِ
     * لغوشده پشتِ‌سرِهم گرفت.
     *
     * ⚠️ کامنتِ `CloudProvisioner` می‌گفت «زیرساختی که term را نپذیرد خودش
     * month می‌گیرد، پس فرستادنش بی‌خطر است». برای این زیرساخت غلط بود:
     * **رد می‌کند**، به ماهانه برنمی‌گرداند. فرضِ نانوشته را همیشه بسنج.
     *
     * برای زیرساختِ ترم‌دار، تنها گواهِ معتبر خودِ نرخِ ساعتیِ اعلام‌شدهٔ
     * زیرساخت است (`individualPrices.hour` → `cost_hour_eur_micro`).
     */
    public function supportsHourly(): bool
    {
        // VPS.TC's account catalog is prepaid monthly; even a stale/forged hourly cost grants no sale.
        if ($this->provider === 'vpstc' || $this->isRobotGpu()) {
            return false;
        }
        if ($this->provider === 'arvan') {
            return Setting::get('arvan_hourly_sales_enabled') === '1'
                && (int) ($this->cost_hour_eur_micro ?? 0) > 0;
        }

        if (! $this->isTermBased()) {
            return true;
        }

        return (int) ($this->cost_hour_eur_micro ?? 0) > 0;
    }

    /**
     * آیا سفارشِ این زیرساخت ترمِ صورت‌حساب همراه دارد؟
     *
     * 🔴 عمومی است چون یک تصمیمِ **دیگر** هم به آن وابسته است: پاک‌کردنِ
     * `cost_hour_eur_micro` پس از ردِ زیرساخت. روی زیرساختِ بی‌ترم آن ستون
     * «مجوزِ فروش» نیست، **کفِ بها**ست؛ پاک‌کردنش کف را برمی‌دارد و می‌تواند
     * فروشِ زیرِ بها بسازد — خطِ قرمزِ کارفرما. پس آن مسیر باید بتواند
     * صریح بپرسد، نه اینکه از `supportsHourly()` نتیجه بگیرد.
     */
    public function isTermBased(): bool
    {
        return in_array((string) $this->provider, self::TERM_BASED_PROVIDERS, true);
    }

    /**
     * همان شرط، در SQL — برای مسیرهایی که ردیف‌ها را کوئری می‌کنند.
     *
     * ⚠️ عمداً هم‌زادِ `supportsHourly()` است و تستِ
     * `hourly_capable_scope_matches_the_method` هر دو را روی یک مجموعه ردیف
     * با هم می‌سنجد — وگرنه یکی عوض می‌شود و دیگری جا می‌مانَد.
     */
    public function scopeHourlyCapable(Builder $q): Builder
    {
        $arvanEnabled = Setting::get('arvan_hourly_sales_enabled') === '1';

        return $q->where('provider', '!=', 'vpstc')
            ->where(fn (Builder $qq) => $qq->where('provider', '!=', 'hetzner-robot')
                ->orWhereNotIn('provider_ref', RobotGpuCatalog::ids()))
            ->where(function (Builder $qq) use ($arvanEnabled) {
            $qq->whereNotIn('provider', [...self::TERM_BASED_PROVIDERS, 'arvan'])
                ->when($arvanEnabled, fn (Builder $q2) => $q2->orWhere(
                    fn (Builder $q3) => $q3->where('provider', 'arvan')
                        ->whereNotNull('cost_hour_eur_micro')
                        ->where('cost_hour_eur_micro', '>', 0)
                ))
                ->orWhere(fn (Builder $q3) => $q3->whereIn('provider', self::TERM_BASED_PROVIDERS)
                    ->whereNotNull('cost_hour_eur_micro')
                    ->where('cost_hour_eur_micro', '>', 0));
        });
    }

    // ───────────────────────── انتخابِ عرضه ─────────────────────────

    /**
     * پلن‌های قابلِ فروش.
     *
     * چهار شرط، و هر کدام از یک تصمیم‌گیرندهٔ متفاوت می‌آید — به همین دلیل هم
     * جدا نگه داشته شده‌اند:
     *
     *  `is_active`      واقعیتِ ارائه‌دهنده (سینک می‌نویسد)
     *  `in_stock`       ظرفیتِ ارائه‌دهنده (سینک می‌نویسد)
     *  `price_irt > 0`  قیمت‌گذاری موفق بوده (نرخِ ارز در دسترس بود)
     *  `admin_disabled` تصمیمِ **مدیر** — سینک هرگز لمسش نمی‌کند
     *
     * ⚠️ اگر مدیر روی `is_active` می‌نوشت، کرونِ دو روزه کارش را بی‌صدا
     * برمی‌گرداند: پکیجی که عمداً بسته بود، خودش باز می‌شد و فروخته می‌شد.
     *
     * زیرساختِ خاموش‌شده هم این‌جا فیلتر می‌شود، پس هیچ لایهٔ بالاتری لازم
     * نیست یادش بماند — همان درسِ «فراموش‌شدن در یکی از سه جا».
     */
    /** Exact physical products are quoted separately. Never let a shared slug change the machine. */
    public function scopeGenericShelf(Builder $q): Builder
    {
        return $q->where(fn ($qq) => $qq->where('provider', '!=', 'hetzner-robot')
            ->orWhereIn('provider_ref', RobotGpuCatalog::ids())
            ->orWhere(fn ($v) => $v->where('provider_ref', 'not like', 'market-%')
                ->where('provider_ref', 'not like', 'AX%')->where('provider_ref', 'not like', 'EX%')
                ->where('provider_ref', 'not like', 'SX%')));
    }

    public function scopeSellable(Builder $q, bool $exactPhysical = false): Builder
    {
        $snapshot = app(\App\Services\Cloud\CloudPricingSnapshot::class);
        if (! $snapshot->current()) {
            return $q->whereRaw('1 = 0');
        }
        $off = array_unique([...self::disabledProviders(), ...$snapshot->excludedProviders()]);
        if (! app(\App\Services\Cloud\VpsTcSales::class)->enabled()) {
            $off[] = 'vpstc';
        }

        \App\Services\Cloud\AezaSalesBudget::restrict($q);
        $unverifiedPrices = \App\Services\Cloud\CloudPricingSnapshot::excludedPlanIds();
        $gpuSales = app(RobotGpuSales::class);
        $gpuProof = $gpuSales->enabled() ? $gpuSales->pricingProof() : '';
        if (!$exactPhysical) { $q->genericShelf(); }
        return $q->when($unverifiedPrices !== [], fn ($qq) => $qq->whereNotIn('cloud_plans.id', $unverifiedPrices))
            ->where(fn ($qq) => $qq->where('provider', '!=', 'proxmox')
                ->orWhere('provider_ref', 'not like', \App\Services\Cloud\ManagedN8nIranCatalog::PREFIX.'%'))
            ->where(function (Builder $qq) use ($gpuProof) {
                $qq->where('provider', '!=', 'hetzner-robot')->orWhereNotIn('provider_ref', RobotGpuCatalog::ids());
                if ($gpuProof !== '') {
                    $qq->orWhere(fn (Builder $gpu) => $gpu->where('provider', 'hetzner-robot')
                        ->whereIn('provider_ref', RobotGpuCatalog::ids())
                        ->where('network_terms->contract', RobotGpuCatalog::CONTRACT)
                        ->where('network_terms->pricing_proof', $gpuProof)
                        ->where('network_terms->delivery_ready', true)
                        ->where('synced_at', '>=', now()->subMinutes(RobotGpuSales::MAX_QUOTE_AGE_MINUTES)));
                }
            })
            ->where('is_active', true)
            ->where('cost_eur_cents', '>', 0)
            ->where('in_stock', true)
            ->where('price_irt', '>', 0)
            ->where('admin_disabled', false)
            ->when($off !== [], fn ($qq) => $qq->whereNotIn('provider', $off));
    }

    /**
     * زیرساخت‌هایی که مدیر خاموش کرده.
     *
     * @return array<int, string>
     */
    public static function disabledProviders(): array
    {
        $raw = (string) (Setting::get('cloud_disabled_providers') ?? '');

        $off = array_filter(array_map('trim', explode(',', $raw)));
        $lightnodePriceSource = config('lightnode.public_pricing_enabled') === true
            || (app()->environment('testing') && config('lightnode.allow_fixture_rates') === true);
        if (config('lightnode.sales_enabled') !== true || ! $lightnodePriceSource) {
            $off[] = 'lightnode';
        }
        return array_values(array_unique($off));
    }

    public static function providerIsDisabled(string $provider): bool
    {
        return in_array($provider, self::disabledProviders(), true);
    }

    /** خاموش/روشن کردنِ یک زیرساخت */
    public static function setProviderDisabled(string $provider, bool $disabled): void
    {
        $list = self::disabledProviders();

        $list = $disabled
            ? array_values(array_unique([...$list, $provider]))
            : array_values(array_diff($list, [$provider]));

        Setting::put('cloud_disabled_providers', implode(',', $list));
    }

    /**
     * عرضه‌های عمومی: یک ردیف به ازای هر (مشخصات × مکان)، ارزان‌ترینِ موجود.
     *
     * 🔴 `$hourly` فقط یک فیلترِ اضافه نیست — **ارزان‌ترین را هم عوض می‌کند**.
     * اگر ارزان‌ترین ردیفِ یک اسلاگ ساعتی‌فروش نباشد، عرضهٔ ساعتی باید
     * ارزان‌ترینِ *ساعتی‌فروش‌ها* باشد، وگرنه قیمتی که نشان داده‌ایم مالِ
     * ردیفی است که تحویل روی آن انجام نمی‌شود (درسِ «اسلاگ باید هر تفاوتِ
     * صورت‌حسابی را با خودش ببرد»).
     *
     * چرا در PHP و نه SQL: `GROUP BY` با «ردیفِ کاملِ کم‌ترین قیمت» در MySQL و
     * SQLite رفتارِ یکسان ندارد (ONLY_FULL_GROUP_BY) و تعدادِ پلن‌ها چندصد است،
     * نه چندصدهزار. سادگی و درست‌بودن مهم‌تر از یک پرس‌وجوی زیرکانه است.
     *
     * @return \Illuminate\Support\Collection<string, CloudPlan>
     */
    public static function offers(?string $locationCode = null, bool $hourly = false, bool $storefront = false)
    {
        $selection = new \App\Services\Cloud\CloudOfferSelection;
        return static::query()
            ->sellable()
            ->when($storefront, fn ($q) => $q->forStorefront())
            ->when($hourly, fn ($q) => $q->hourlyCapable())
            ->when($locationCode, fn ($q) => $q->whereIn('location_code', CloudLocation::cityCodes($locationCode)))
            ->orderBy('cost_eur_cents')
            ->get()
            ->groupBy('slug')
            ->map(fn ($rows) => $selection->representative($rows, $hourly))
            ->sortBy([['vcpu', 'asc'], ['ram_mb', 'asc'], ['disk_gb', 'asc']])
            ->values()
            ->keyBy('slug');
    }

    /**
     * چرا این ردیف **الان** فروختنی نیست — یا `null` اگر هست.
     *
     * سه حالت، و تفاوتشان تصمیمِ محصولی است نه فنی:
     *
     *  `off`    مدیر (یا خاموشیِ زیرساخت) عمداً بسته — «کِی برمی‌گردد؟» جواب ندارد
     *  `stock`  ظرفیتِ زیرساخت تمام شده — گذراست، جواب دارد
     *  `price`  نرخِ ارز نرسیده و `price_irt = 0` — گذراست، جواب دارد
     *
     * فروشگاه فقط دو حالتِ گذرا را **صادقانه نشان می‌دهد**؛ حالتِ `off` پنهان
     * می‌مانَد چون نمایشش فقط سروصداست. (قاعدهٔ CLAUDE.md §۱۰.۵: قیمتِ صفر عمدی
     * است و هرگز نباید به‌صورتِ پول نمایش داده شود.)
     */
    public function blockedReason(): ?string
    {
        if (\App\Services\Cloud\AezaSalesBudget::blocked($this)) {
            return 'off';
        }
        if ($this->isRobotGpu()) {
            $sales = app(RobotGpuSales::class);
            if (! $sales->enabled()) {
                return 'off';
            }
            if (! $sales->freshQuote($this)) {
                return 'price';
            }
            if (! $sales->freshPlan($this)) {
                return 'off';
            }
        }
        if ($this->provider === 'vpstc' && ! app(\App\Services\Cloud\VpsTcSales::class)->enabled()) {
            return 'off';
        }
        if (! $this->is_active || $this->admin_disabled || self::providerIsDisabled((string) $this->provider)) {
            return 'off';
        }

        if (! $this->in_stock) {
            return 'stock';
        }

        if (in_array((int) $this->id, \App\Services\Cloud\CloudPricingSnapshot::excludedPlanIds(), true)
            || (int) $this->price_irt <= 0 || (int) $this->cost_eur_cents <= 0
            || ! app(\App\Services\Cloud\CloudPricingSnapshot::class)->current((string) $this->provider)) {
            return 'price';
        }

        return null;
    }

    /**
     * «قفسه» — همان گروه‌بندیِ `offers()` ولی شاملِ ردیف‌هایی که فقط **گذرا**
     * فروختنی نیستند (ناموجود یا بی‌قیمت).
     *
     * ⚠️ `scopeSellable` عمداً دست‌نخورده می‌مانَد. چهار تصمیم‌گیرندهٔ دیگر روی آن
     * می‌نویسند و مسیرِ **سفارش** هم از همان می‌خوانَد؛ گشاد کردنش یعنی فروختنِ
     * سروری که نمی‌توانیم تحویل دهیم. این‌جا یک پرس‌وجوی جداست، فقط برای نمایش.
     *
     * برای هر اسلاگ: اگر ردیفِ فروختنی داشت، ارزان‌ترینش؛ وگرنه ارزان‌ترین ردیفِ
     * مانده تا مشتری ببیند این اندازه وجود دارد ولی الان در دسترس نیست.
     *
     * @return \Illuminate\Support\Collection<string, CloudPlan>
     */
    public static function shelf(?string $locationCode = null, bool $storefront = false)
    {
        $selection = new \App\Services\Cloud\CloudOfferSelection;
        $off = self::disabledProviders();
        if (! app(\App\Services\Cloud\VpsTcSales::class)->enabled()) {
            $off[] = 'vpstc';
        }

        $rows = static::query()->genericShelf()
            ->when($storefront, fn ($q) => $q->forStorefront())
            ->where('is_active', true)
            ->where('admin_disabled', false)
            ->when($off !== [], fn ($qq) => $qq->whereNotIn('provider', $off))
            ->when($locationCode, fn ($q) => $q->whereIn('location_code', CloudLocation::cityCodes($locationCode)))
            ->orderBy('cost_eur_cents')
            ->get()
            ->groupBy('slug')
            ->map(function ($rows) use ($selection) {
                $sellable = $rows->filter(fn ($r) => $r->blockedReason() === null);
                return $selection->representative($sellable->isNotEmpty() ? $sellable : $rows);
            });

        // Keep every persisted alias here. The store's existing display
        // pruning preserves an explicitly requested ?plan= alias before
        // hiding equivalent dearer cards on the default page.
        return $rows
            ->sortBy([['vcpu', 'asc'], ['ram_mb', 'asc'], ['disk_gb', 'asc']])
            ->values()
            ->keyBy('slug');
    }

    /**
     * بهترین ردیف برای تحویلِ یک عرضه — همان که تحویل روی آن انجام می‌شود.
     *
     * اگر ارائه‌دهندهٔ ارزان‌تر موجودی نداشت، خودکار سراغِ بعدی می‌رود؛ مشتری
     * هیچ تفاوتی نمی‌بیند. این همان جایی است که «سفیدبرچسبی» ارزشِ عملی می‌دهد.
     *
     * ⚠️ `$hourly` باید از **سرویس** بیاید نه از حدس: انتخابِ دیرهنگام حق دارد
     * زیرساخت را عوض کند، و اگر این قید همراهش نرود می‌تواند سرویسِ ساعتی را
     * روی ردیفی بنشاند که ساعتی نمی‌فروشد — همان شکستی که قرار بود بسته شود.
     */
    public static function bestForSlug(string $slug, bool $hourly = false, bool $includeArvan = true): ?self
    {
        $rows = static::query()->sellable()
            ->when(! $includeArvan, fn ($q) => $q->where('provider', '!=', 'arvan'))
            ->when($hourly, fn ($q) => $q->hourlyCapable())
            ->where('slug', $slug)->orderBy('cost_eur_cents')->get();
        return (new \App\Services\Cloud\CloudOfferSelection)->representative($rows, $hourly);
    }

    // ───────────────────────── نمایش ─────────────────────────

    public function ramLabel(): string
    {
        return $this->ram_mb >= 1024
            ? rtrim(rtrim(number_format($this->ram_mb / 1024, 1, '.', ''), '0'), '.').' GB'
            : $this->ram_mb.' MB';
    }

    public function diskLabel(): string
    {
        if ($this->isRobotGpu() && filled(data_get($this->network_terms, 'disk_label'))) {
            return data_get($this->network_terms, 'disk_label').' NVMe';
        }
        if ($this->provider === 'lightnode' && (int) $this->data_disk_gb > 0) {
            $boot = (int) $this->boot_disk_gb; $data = (int) $this->data_disk_gb;
            return match (app()->getLocale()) {
                'en' => "$boot GB system + $data GB data SSD",
                'tr' => "$boot GB sistem + $data GB veri SSD",
                'ru' => "$boot GB для системы + $data GB SSD для данных",
                'az' => "$boot GB sistem + $data GB məlumat SSD",
                'fr' => "$boot GB système + $data GB SSD données",
                'ar' => "$boot GB للنظام + $data GB SSD للبيانات",
                default => "$boot GB سیستم + $data GB داده SSD",
            };
        }
        return $this->disk_gb.' GB '.strtoupper((string) $this->disk_type);
    }

    /** ترافیک: ۰ یعنی «منصفانه/نامحدود» */
    /** No transfer-volume quota on this plan's public network contract. */
    public function hasUnmeteredTraffic(): bool
    {
        if ($this->provider === 'lightnode') {
            return (($this->network_terms ?? [])['charge_mode'] ?? '') === 'PayByBandwidth';
        }
        if (in_array($this->provider, ['arvan', 'vpstc'], true)) {
            return false;
        }

        // Mirrors trafficLabel(): only the business-wide unlimited label counts.
        return Setting::get('cloud_traffic_unlimited') === '1';
    }

    public function trafficLabel(?string $locale = null): string
    {
        $locale = $locale ?: app()->getLocale();
        // Metered Iranian traffic must never inherit the global unlimited label.
        if ($this->provider === 'arvan') {
            return match ($locale) {
                'en' => 'Metered; traffic billed separately',
                'tr' => 'Kullanıma göre; trafik ayrıca ücretlendirilir',
                'ru' => 'По использованию; трафик оплачивается отдельно',
                'az' => 'İstifadəyə görə; trafik ayrıca hesablanır',
                'fr' => 'Au volume consommé ; trafic facturé séparément',
                'ar' => 'حسب الاستهلاك؛ تُحتسب تكلفة حركة البيانات بشكل منفصل',
                default => 'مصرفی؛ ترافیک جداگانه محاسبه می‌شود',
            };
        }
        if ($this->provider === 'vpstc') {
            $terms = (array) $this->network_terms;
            if (($terms['charge_mode'] ?? '') === 'throttled' && ($terms['extra_charges'] ?? null) === false
                && ($terms['counting'] ?? '') === 'combined' && ($terms['period'] ?? '') === 'monthly'
                && $this->traffic_gb > 0 && is_int($terms['overuse_mbps'] ?? null)
                && $terms['overuse_mbps'] > 0 && $terms['overuse_mbps'] <= 100000) {
                $speed = $terms['overuse_mbps'];
                return match ($locale) {
                    'en' => $this->traffic_gb.' GB/month total in + out; then approx. '.$speed.' Mbit/s; no metered overage fee',
                    'tr' => $this->traffic_gb.' GB/ay toplam gelen + giden; sonra yaklaşık '.$speed.' Mbit/sn; aşım ücreti yok',
                    'ru' => $this->traffic_gb.' GB/мес., входящий и исходящий суммарно; затем около '.$speed.' Мбит/с; без платы за превышение объёма',
                    'az' => $this->traffic_gb.' GB/ay, daxil olan və çıxan trafik cəmi; sonra təxminən '.$speed.' Mbit/s; həcm aşımına görə ödəniş yoxdur',
                    'fr' => $this->traffic_gb.' GB/mois au total entrant et sortant ; puis env. '.$speed.' Mbit/s ; pas de frais de dépassement au volume',
                    'ar' => $this->traffic_gb.' GB شهريًا لإجمالي الوارد والصادر؛ ثم نحو '.$speed.' Mbit/s؛ دون رسوم تجاوز حسب الحجم',
                    default => fa_num($this->traffic_gb).' گیگابایت ماهانه مجموع رفت‌وبرگشت؛ سپس حدود '.fa_num($speed).' مگابیت؛ بدون هزینهٔ مصرف مازاد',
                };
            }
            if (! in_array($terms['charge_mode'] ?? '', ['hard_cap', 'unmetered'], true)
                || ($terms['extra_charges'] ?? null) !== false) {
                if ($this->traffic_gb <= 0) {
                    return match ($locale) {
                        'en' => 'Traffic terms require confirmation',
                        'tr' => 'Trafik koşulları için bilgi alın',
                        'ru' => 'Условия трафика нужно уточнить',
                        'az' => 'Trafik şərtləri dəqiqləşdirilməlidir',
                        'fr' => 'Conditions de trafic à confirmer',
                        'ar' => 'تستلزم شروط حركة البيانات التأكيد',
                        default => 'شرایط ترافیک با هماهنگی پشتیبانی',
                    };
                }
                return match ($locale) {
                    'en' => $this->traffic_gb.' GB included; extra traffic by arrangement',
                    'tr' => $this->traffic_gb.' GB dahil; ek trafik için iletişime geçin',
                    'ru' => $this->traffic_gb.' GB включено; дополнительный трафик по согласованию',
                    'az' => $this->traffic_gb.' GB daxildir; əlavə trafik razılaşma ilə',
                    'fr' => $this->traffic_gb.' GB inclus ; trafic supplémentaire sur accord',
                    'ar' => $this->traffic_gb.' GB مشمولة؛ حركة البيانات الإضافية بالاتفاق',
                    default => fa_num($this->traffic_gb).' گیگابایت ترافیک پایه؛ مصرف بیشتر با هماهنگی',
                };
            }
            if (($this->network_terms['charge_mode'] ?? '') === 'unmetered'
                && ($this->network_terms['extra_charges'] ?? null) === false) {
                return match ($locale) {
                    'en' => 'Unmetered, fair use', 'tr' => 'Ölçümsüz, adil kullanım',
                    'ru' => 'Без учёта объёма, добросовестное использование',
                    'az' => 'Həcm ölçülmür, ədalətli istifadə',
                    'fr' => 'Volume non comptabilisé, utilisation raisonnable',
                    'ar' => 'دون قياس الحجم، مع الاستخدام العادل',
                    default => 'بدون اندازه‌گیری حجم، مصرف منصفانه',
                };
            }
            return match ($locale) {
                'en' => $this->traffic_gb.' GB/month, hard limit',
                'tr' => $this->traffic_gb.' GB/ay, kesin sınır',
                'ru' => $this->traffic_gb.' GB/мес., жёсткий лимит',
                'az' => $this->traffic_gb.' GB/ay, qəti limit',
                'fr' => $this->traffic_gb.' GB/mois, plafond strict',
                'ar' => $this->traffic_gb.' GB شهريًا، حد صارم',
                default => fa_num($this->traffic_gb).' گیگابایت ماهانه با سقف قطعی',
            };
        }

        // A monthly headline allowance is prorated for hourly instances.
        // Never turn this finite network contract into an unlimited promise.
        if ($this->provider === 'lightnode') {
            $speed = (int) (($this->network_terms ?? [])['bandwidth_mbps'] ?? 0);
            $quota = (int) $this->traffic_gb;
            // PayByBandwidth is billed only by port speed and hours (LightNode
            // billing guide), never by transferred volume: there is no data
            // quota to exhaust. Say so plainly, together with the fixed speed.
            if (($this->network_terms['charge_mode'] ?? '') === 'PayByBandwidth') {
                return match ($locale) {
                    'en' => "Unmetered data · $speed Mbps port",
                    'tr' => "Sınırsız veri · $speed Mbps port",
                    'ru' => "Безлимитный объём · порт $speed Mbps",
                    'az' => "Limitsiz həcm · $speed Mbps port",
                    'fr' => "Volume illimité · port $speed Mbps",
                    'ar' => "حجم غير محدود · منفذ $speed Mbps",
                    default => 'حجم نامحدود · سرعت '.fa_num($speed).' مگابیت',
                };
            }
            $speedText = $speed > 0 ? " · $speed Mbps" : '';
            return match ($locale) {
                'en' => "$quota GB/month, hourly allowance$speedText",
                'tr' => "$quota GB/ay, saatlik kota$speedText",
                'ru' => "$quota GB/мес., почасовая квота$speedText",
                'az' => "$quota GB/ay, saatlıq kvota$speedText",
                'fr' => "$quota GB/mois, quota horaire$speedText",
                'ar' => "$quota GB شهريًا، حصة لكل ساعة$speedText",
                default => "$quota GB ماهانه، سهم ساعتی$speedText",
            };
        }

        /*
        | نمایشِ «نامحدود» برای ترافیک — تصمیمِ **تجاری**، نه فنی.
        |
        | ⚠️ این یک وعده است، نه یک توصیف: سقفِ واقعیِ زیرساخت سرِ جایش می‌مانَد
        | و اگر مشتری از آن رد شود، هزینه‌اش را ما می‌دهیم. برای همین یک کلید
        | در تنظیمات است و نه سخت‌کد — تا هر وقت لازم شد بدونِ دیپلوی خاموش
        | شود، و تا در کد پیدا باشد که این عدد از کجا آمده.
        |
        | ⚠️ `traffic_gb` دست‌نخورده می‌مانَد؛ فقط **برچسبِ نمایشی** عوض می‌شود.
        | محاسبات، مقایسه‌ها و قاعدهٔ حذفِ پلنِ مغلوب همچنان عددِ واقعی را
        | می‌بینند — وگرنه دو پلن با ترافیکِ متفاوت یکی شمرده می‌شدند.
        */
        if (Setting::get('cloud_traffic_unlimited') === '1') {
            return match ($locale) {
                'en' => 'Unlimited',
                'tr' => 'Sınırsız',
                'ru' => 'Безлимитный',
                'az' => 'Limitsiz',
                'fr' => 'Illimité',
                'ar' => 'غير محدود',
                default => 'نامحدود',
            };
        }

        if ((int) $this->traffic_gb <= 0) {
            return match ($locale) {
                'en' => 'Fair use',
                'tr' => 'Adil kullanım',
                'ru' => 'Добросовестное использование',
                'az' => 'Ədalətli istifadə',
                'fr' => 'Utilisation raisonnable',
                'ar' => 'الاستخدام العادل',
                default => 'مصرفِ منصفانه',
            };
        }

        return $this->traffic_gb >= 1024
            ? rtrim(rtrim(number_format($this->traffic_gb / 1024, 1, '.', ''), '0'), '.').' TB'
            : $this->traffic_gb.' GB';
    }

    /**
     * برمتال = سرورِ فیزیکی (زیرساختِ ۷). نشانه‌اش پیشوندِ `cbm-` است که
     * `CloudNaming::planSlug(..., metal: true)` می‌سازد — همان جایی که برمتال
     * از VPSِ هسته‌اختصاصی جدا شد تا `bestForSlug` عوضی تحویل ندهد.
     */
    public function isMetal(): bool
    {
        return str_starts_with((string) $this->slug, 'cbm-');
    }

    /**
     * قیمتِ فروشِ «هزینهٔ راه‌اندازی» به تومان — یک‌بار، فقط در فاکتورِ اول.
     *
     * از همان زنجیرهٔ قیمتِ ماهانه می‌گذرد (بها با کارمزد × (۱+حاشیه) × نرخِ
     * روز) تا حاشیهٔ مدیر روی این تکه هم اعمال شود؛ ذخیره نمی‌شود چون با نرخِ
     * روز عوض می‌شود — فاکتور در لحظهٔ سفارش عدد را قفل می‌کند.
     */
    public function setupIrt(): int
    {
        $cents = (int) ($this->setup_eur_cents ?? 0);

        if ($cents <= 0) {
            return 0;
        }

        return (int) (app(\App\Services\Cloud\CloudPricing::class)
            ->priceFor($cents, $this->provider === 'hetzner-robot' && \App\Services\Cloud\RobotCpuOrders::supported((string)$this->provider_ref)
                ? 'hetzner' : ($this->provider === 'vpstc' || $this->isRobotGpu() ? $this->provider : null))['irt'] ?? 0);
    }

    public function cpuKindLabel(?string $locale = null): string
    {
        $locale = $locale ?: app()->getLocale();

        /*
        | 🔴 برمتال برچسبِ خودش را می‌گیرد. بدونِ این، BM و CVD هر دو
        | «پردازندهٔ اختصاصی» چاپ می‌شدند و مشتری در جدولِ صفحهٔ کشور
        | نمی‌توانست سرورِ فیزیکی را از ماشینِ مجازیِ هسته‌اختصاصی تشخیص
        | دهد — گزارشِ خودِ کارفرما، همان روزِ اولِ زنده‌شدنِ خط.
        */
        if ($this->isMetal()) {
            return match ($locale) {
                'en' => 'Bare-metal',
                'tr' => 'Bare-metal (fiziksel)',
                'fr' => 'Serveur physique (bare metal)',
                'ru' => 'Физический сервер (bare metal)',
                'az' => 'Fiziki server (bare metal)',
                'ar' => 'خادم فعلي (Bare Metal)',
                default => 'سرور فیزیکی (برمتال)',
            };
        }

        $dedicated = $this->cpu_kind === 'dedicated';

        return match ($locale) {
            'en' => $dedicated ? 'Dedicated vCPU' : 'Shared vCPU',
            'tr' => $dedicated ? 'Ayrılmış vCPU' : 'Paylaşımlı vCPU',
            'fr' => $dedicated ? 'vCPU dédié' : 'vCPU partagé',
            'ru' => $dedicated ? 'Выделенный vCPU' : 'Общий vCPU',
            'az' => $dedicated ? 'Ayrılmış vCPU' : 'Paylaşılan vCPU',
            'ar' => $dedicated ? 'معالج افتراضي مخصص' : 'معالج افتراضي مشترك',
            default => $dedicated ? 'پردازندهٔ اختصاصی' : 'پردازندهٔ اشتراکی',
        };
    }

    /**
     * آیا بهایِ تمام‌شده از آخرین همگام‌سازی **گران‌تر** شده؟
     *
     * سرویس‌های فعالی که روی این پلن نشسته‌اند با قیمتِ قفل‌شدهٔ قدیم تمدید
     * می‌شوند، پس هر «true» این‌جا یعنی ضررِ در جریان.
     */
    // ───────────────────────── نرخِ ساعتی ─────────────────────────
    // فروشِ ساعتی برای هر سه زیرساخت: قیمتِ ماهانه ÷ ۷۲۰ ساعت (۳۰×۲۴)، گردِ
    // رو به **بالا** — چون ساعتی همیشه گران‌تر از تعهدِ ماهانه است و نباید زیرِ
    // قیمت برویم. ۷۲۰ همان ضریبی است که در تبدیلِ ساعتی→ماهانهٔ آروان به کار رفت.

    /**
     * 🔴 کفِ فروشِ ساعتی از بهایِ **ساعتیِ** واقعیِ زیرساخت (میکرو‌یورو).
     *
     * درسِ sn-svc-76 (۶ شهریور ۱۴۰۵): «ماهانه ÷ ۷۲۰» برای زیرساختی که
     * صورت‌حسابِ ساعتی‌اش نرخِ جدا دارد (aeza: ~۳×) یعنی فروشِ زیرِ بها روی
     * هر ساعت — و تحویلِ ساعتی عمداً با term=hour از همان نرخِ گران می‌خرد.
     * صفر یعنی زیرساخت نرخِ ساعتی اعلام نکرده و کف همان مسیرِ ماهانه است.
     */
    public function hourlyCostFloorEurMicro(): int
    {
        $cost = (int) ($this->cost_hour_eur_micro ?? 0);

        if ($cost <= 0) {
            return 0;
        }

        $margin = app(\App\Services\Cloud\CloudPricing::class)->marginPct($this->provider);

        return (int) ceil($cost * (1 + $margin / 100));
    }

    /** Actual supplier cost per hour; monthly-only tariffs use the 720-hour fallback. */
    public function hourlyCostEurMicro(): int
    {
        $hourly = (int) ($this->cost_hour_eur_micro ?? 0);

        return $hourly > 0 ? $hourly : (int) ceil(max(0, (int) $this->cost_eur_cents) * 10_000 / 720);
    }

    /** نرخِ ساعتی به تومان (گردِ رو به بالا به نزدیک‌ترین ۱۰۰ تومان برای ظاهرِ تمیز). */
    public function hourlyIrt(): int
    {
        if (! app(\App\Services\Cloud\CloudPricingSnapshot::class)->current((string) $this->provider)) {
            return 0;
        }
        $monthly = (int) $this->price_irt;

        // LightNode's period cost reserves a 31-day month. Its actual hourly
        // quote must not inherit an extra markup from dividing that by 720.
        $base = $this->provider !== 'lightnode' && $monthly > 0 ? (int) (ceil(ceil($monthly / 720) / 100) * 100) : 0;

        // کفِ بهایِ ساعتیِ واقعی — بدونِ نرخِ یورو، کف قابلِ‌تبدیل نیست و base می‌مانَد
        $floorMicro = $this->hourlyCostFloorEurMicro();

        if ($floorMicro > 0) {
            $rate = app(\App\Services\Cloud\CloudPricing::class)->eurToToman();

            if ($rate > 0) {
                $floorIrt = (int) (ceil(($floorMicro / 1_000_000) * $rate / 100) * 100);

                return max($base, $floorIrt);
            }
        }

        return $base;
    }

    /** نرخِ ساعتی به سنتِ یورو (برای نمایشِ en/tr). */
    public function hourlyEurCents(): int
    {
        $monthly = (int) $this->price_eur_cents;

        $base = $this->provider !== 'lightnode' && $monthly > 0 ? (int) ceil($monthly / 720) : 0;

        // ceil عمدی: خطِ قرمزِ کارفرما «هرگز زیرِ بها» است؛ گردِ پایین می‌تواند
        // روی بهایِ یک‌سنتی حاشیه را صفر کند.
        $floorMicro = $this->hourlyCostFloorEurMicro();

        return $floorMicro > 0 ? max($base, (int) ceil($floorMicro / 10_000)) : $base;
    }

    /**
     * Credit required before starting a new hourly server, before its first-hour
     * debit. This is neither a minimum purchase nor a continuing balance floor.
     * Paid standby is funded separately; free standby needs no retention deposit.
     */
    public const HOURLY_START_MIN_HOURS = 24;

    /**
     * Hourly VPS (and VPS-based apps) start with one paid hour of credit.
     * Owner decision, 9 Dec 2026: «مشتری بتونه همون پول یک ساعتشو بده و یک
     * ساعت هم استفاده کنه». The 24-hour start rule stays for GPU only.
     * Paid standby after credit-out is still funded by `HourlyHold`'s reserve,
     * so this floor no longer has to match the retention window.
     */
    public const HOURLY_VPS_START_MIN_HOURS = 1;

    /** GPU line: Salad/interruptible cards, any plan with a GPU model, dedicated GPU. */
    public function isGpuPlan(): bool
    {
        return (bool) $this->is_interruptible || filled($this->gpu_model)
            || (int) $this->gpu_count > 0 || $this->isRobotGpu()
            || CloudLocation::isGpuCode((string) $this->location_code);
    }

    /** Hours of credit needed to start this plan hourly: 24 for GPU, 1 for VPS. */
    public function hourlyStartHours(): int
    {
        return $this->isGpuPlan() ? self::HOURLY_START_MIN_HOURS : self::HOURLY_VPS_START_MIN_HOURS;
    }

    /** حداقلِ اعتبارِ لازم برای شروعِ ساعتی (تومان): GPU ۲۴ ساعت، سرور مجازی ۱ ساعت. */
    public function hourlyStartMinIrt(): int
    {
        return $this->hourlyIrt() * $this->hourlyStartHours();
    }

    public function costRose(): bool
    {
        return $this->previous_cost_eur_cents !== null
            && (int) $this->cost_eur_cents > (int) $this->previous_cost_eur_cents;
    }

    /** درصدِ تغییرِ بها — برای پیامِ هشدار */
    public function costChangePct(): int
    {
        $old = (int) $this->previous_cost_eur_cents;

        if ($old <= 0) {
            return 0;
        }

        return (int) round((((int) $this->cost_eur_cents - $old) / $old) * 100);
    }

    /** قیمت در ارزِ زبانِ جاری */
    public function priceLabel(?string $locale = null): string
    {
        $locale = $locale ?: app()->getLocale();

        if ($locale === 'fa') {
            return fa_num(number_format($this->price_irt)).' تومان';
        }

        return '€'.number_format($this->price_eur_cents / 100, 2);
    }
}
