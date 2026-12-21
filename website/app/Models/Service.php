<?php

namespace App\Models;

use App\Services\Finance\Wallet;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;

/**
 * یک سرویس فروخته‌شده به مشتری (اشتراک یا خرید یک‌بار).
 */
class Service extends Model
{
    /** Existing account management; historical billing has not been reconciled. */
    public const BILLING_EXTERNAL = 'external';

    public function hasUnverifiedBillingTerms(): bool
    {
        return $this->billing_mode === self::BILLING_EXTERNAL || $this->cycle === self::BILLING_EXTERNAL
            || data_get($this->provision_meta, 'existing_hosting_adoption.billing_terms') === 'unverified';
    }

    /** Owner-recorded management validity is separate from billing or renewal. */
    public function managementValidUntil(): ?Carbon
    {
        if (! $this->hasUnverifiedBillingTerms()
            || data_get($this->provision_meta, 'existing_hosting_adoption.version') !== 1) { return null; }
        $date = data_get($this->provision_meta, 'existing_hosting_adoption.valid_until');
        if (! is_string($date) || ! preg_match('/\A(\d{4})-(\d{2})-(\d{2})\z/D', $date, $parts)
            || ! checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])) { return null; }
        return Carbon::createMidnightDate((int) $parts[1], (int) $parts[2], (int) $parts[3], 'UTC');
    }

    public function scopeLocallyBilled($query)
    {
        return $query->where(fn ($q) => $q->whereNull('billing_mode')->orWhere('billing_mode', '!=', self::BILLING_EXTERNAL))
            ->where('cycle', '!=', self::BILLING_EXTERNAL)
            ->where(fn ($q) => $q->whereNull('provision_meta->existing_hosting_adoption->billing_terms')
                ->orWhere('provision_meta->existing_hosting_adoption->billing_terms', '!=', 'unverified'));
    }

    public function isInternalInfrastructure(): bool
    {
        if (in_array((int) $this->getKey(), array_map('intval', (array) config('billing.internal_service_ids', [])), true)) { return true; }
        return data_get($this->provision_meta, 'internal_infrastructure') === true
            && (int) data_get($this->provision_meta, 'internal_infrastructure_customer', 0) === (int) $this->customer_id
            && app(\App\Services\Billing\ComplimentaryServices::class)->customerExempt($this->customer);
    }

    /** Customer-facing services, excluding explicitly registered internal infrastructure. */
    public function scopeCustomerFacing($query)
    {
        return $query->whereNotIn('id', array_map('intval', (array) config('billing.internal_service_ids', [])))
            ->where(fn ($q) => $q->whereNull('provision_meta->internal_infrastructure')
                ->orWhere('provision_meta->internal_infrastructure', '!=', true)
                ->orWhereNull('provision_meta->internal_infrastructure_customer')
                ->orWhere('provision_meta->internal_infrastructure_customer', '!=', (int) config('billing.complimentary_services.customer_id', 0))
                ->orWhere('customer_id', '!=', (int) config('billing.complimentary_services.customer_id', 0))
                ->orWhereHas('customer', fn ($c) => $c->where('code', '!=', (string) config('billing.complimentary_services.customer_code', ''))));
    }

    public function scopeCustomerRecurring($query, bool $includeInternal = false)
    {
        return $query->locallyBilled()->when(! $includeInternal, fn ($q) => $q->whereNotIn('id', (array) config('billing.internal_service_ids', []))
            ->where(fn ($q) => $q->whereNull('provision_meta->internal_infrastructure')->orWhere('provision_meta->internal_infrastructure', '!=', true)
                ->orWhereNull('provision_meta->internal_infrastructure_customer')
                ->orWhere('provision_meta->internal_infrastructure_customer', '!=', (int) config('billing.complimentary_services.customer_id', 0))
                ->orWhere('customer_id', '!=', (int) config('billing.complimentary_services.customer_id', 0))
                ->orWhereHas('customer', fn ($c) => $c->where('code', '!=', (string) config('billing.complimentary_services.customer_code', '')))))
            ->whereIn('cycle', array_keys((array) config('billing.cycles', [])))
            ->where(fn ($q) => $q->whereNull('billing_mode')->orWhere('billing_mode', '!=', 'hourly'));
    }

    protected $fillable = [
        'customer_id', 'name', 'description', 'currency_code', 'price',
        'tax_percent', 'cycle', 'status', 'next_due_at', 'activated_at',
        'cancelled_at', 'created_by',
        // «چرا حذف کردی؟» — کدِ پایدار + متنِ آزاد، هر دو اختیاری
        'terminate_reason', 'terminate_reason_note',
        // تحویل/فراهم‌سازی
        'server_id', 'plan', 'is_reseller', 'username', 'domain', 'server_ip', 'password', 'panel_url',
        'provision_status', 'provision_error', 'provisioned_at', 'provision_meta',
        // سرورِ ابری — به پلن اشاره می‌کند نه به سرور (پیش از خرید وجود ندارد)
        'cloud_plan_id', 'cloud_image_key', 'cloud_ssh_key_id', 'cloud_addons',
        // چرخهٔ تمدید (یادآوری/تعلیق/مهلت)
        'reminder_stage', 'suspended_at', 'grace_alert_at',
        // فروشِ ساعتیِ سرورِ ابری (پیش‌پرداخت از کیفِ پول)
        'billing_mode', 'hourly_rate_irt', 'hourly_rate_eur', 'last_metered_at', 'on_credit_out',
        // نگهداریِ ۲۴ساعتهٔ از پیش ذخیره‌شده (`HourlyHold`)
        'hold_rate_irt', 'hold_reserve_irt',
    ];

    /**
     * ستون‌هایی که در مهاجرتِ تازه اضافه شده‌اند و ممکن است روی سروری که هنوز
     * مهاجرت نخورده وجود نداشته باشند.
     *
     * 🔴 چرا این نگهبان لازم است: دیپلویِ این پروژه فایل‌به‌فایل است و مهاجرتِ
     * پروداکشن **دستی** با کلیکِ مدیر اجرا می‌شود. یعنی همیشه یک پنجره هست که
     * کدِ تازه بالاست و ستون هنوز نیست. بی‌این نگهبان، در آن پنجره هر
     * `Service::create` یک INSERT با ستونِ ناموجود می‌زند و **کلِ ثبتِ سفارش
     * برای همهٔ مشتریان** ۵۰۰ می‌دهد — نه فقط خریدارِ لایسنس.
     *
     * با این نگهبان، بدترین حالت این است که قابلیتِ تازه تا اجرای مهاجرت
     * خاموش بماند. سفارش ثبت می‌شود، فروش نمی‌خوابد.
     *
     * ⚠️ بعد از اجرای مهاجرت روی سرور، این فهرست را می‌شود خالی کرد — ولی
     * لازم نیست: هزینه‌اش یک `Schema::hasColumn` کش‌شده در هر پروسه است.
     */
    private const FRESH_COLUMNS = ['is_reseller', 'server_ip'];

    protected static function booted(): void
    {
        static::saving(function (self $s) {
            foreach (self::FRESH_COLUMNS as $col) {
                if (array_key_exists($col, $s->getAttributes()) && ! self::columnExists($col)) {
                    unset($s->attributes[$col]);
                }
            }
        });
    }

    /** @var array<string,bool> کشِ درون‌پروسه‌ای — یک پرسش از Schema به‌ازای هر ستون */
    private static array $columnCache = [];

    /** آیا ستون واقعاً روی این دیتابیس هست؟ */
    public static function columnExists(string $column): bool
    {
        return self::$columnCache[$column]
            ??= Schema::hasColumn('services', $column);
    }

    /**
     * پاک‌کردنِ کش — برای تستی که شمای دیتابیس را وسطِ اجرا عوض می‌کند.
     *
     * ⚠️ بی‌این، تستی که سرورِ مهاجرت‌نخورده را شبیه‌سازی می‌کند نمی‌تواند
     * کارش را بکند و **بی‌صدا سبز می‌شود** — چون مدل هنوز جوابِ کش‌شدهٔ
     * «ستون هست» را می‌دهد. یعنی نگهبانی که این تست باید بسنجد، اصلاً
     * سنجیده نمی‌شود.
     */
    public static function flushColumnCache(): void
    {
        self::$columnCache = [];
    }

    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'tax_percent' => 'integer',
            'is_reseller' => 'boolean',
            'next_due_at' => 'date',
            'activated_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'password' => 'encrypted',   // رمزِ کنترل‌پنل — هرگز خام
            'provisioned_at' => 'datetime',
            'provision_meta' => 'array',
            'cloud_addons' => 'array',
            'reminder_stage' => 'integer',
            'suspended_at' => 'datetime',
            'grace_alert_at' => 'datetime',
            'hourly_rate_irt' => 'integer',
            'hourly_rate_eur' => 'integer',
            'last_metered_at' => 'datetime',
        ];
    }

    // ─────────────── دلیلِ حذفِ سرور (دادهٔ بازاریابی) ───────────────

    /**
     * **کدِ پایدار ⇒ برچسبِ فارسی.** تنها منبعِ حقیقتِ این فهرست.
     *
     * ═══ چرا کد، نه متن ═══
     *
     * چیزی که در دیتابیس می‌نشیند کدِ سمتِ چپ است، و آن هرگز عوض نمی‌شود. متنِ
     * سمتِ راست فقط نمایش است و می‌شود فردا نرم‌ترش کرد بی‌آنکه آمارِ سالِ
     * گذشته بی‌معنی شود. اگر خودِ جملهٔ فارسی ذخیره می‌شد، یک ویرایشِ ساده
     * تاریخچه را به دو دستهٔ جدا می‌شکست.
     *
     * ⚠️ **ترتیب مهم است** — همان ترتیبی که کارفرما داد، و فرم از همین‌جا
     * ساخته می‌شود. `other` عمداً آخر است.
     *
     * ⚠️ پنلِ مشتری سه‌زبانه است، پس **در فرم** برچسب از `ui.svc_del_reason_*`
     * می‌آید نه از این‌جا؛ پنلِ مدیریت فارسیِ تک‌زبانه است و از این‌جا می‌خوانَد.
     * `ServiceDeleteReasonTest` قفل می‌کند که مقدارهای فارسیِ آن کلیدها **دقیقاً**
     * برابرِ این نقشه بمانند — وگرنه دو فهرستِ واگرا می‌شد و گزارشِ مدیر با
     * چیزی که مشتری دیده بود نمی‌خواند.
     *
     * @var array<string,string>
     */
    public const TERMINATE_REASONS = [
        'no_longer_needed' => 'دیگر به سرور نیاز ندارم',
        'too_expensive' => 'هزینه سرویس مناسب نبود',
        'technical_issue' => 'مشکل فنی یا عملکردی داشتم',
        'support' => 'از پشتیبانی رضایت نداشتم',
        'switched_provider' => 'به سرویس دیگری منتقل شدم',
        'project_stopped' => 'پروژه متوقف شده',
        'was_a_test' => 'این سرور تستی بود',
        'security_privacy' => 'نگرانی امنیتی/حریم خصوصی داشتم',
        'other' => 'سایر',
    ];

    /** @return list<string> کدهای مجاز، به ترتیبِ نمایش */
    public static function terminateReasonCodes(): array
    {
        return array_keys(self::TERMINATE_REASONS);
    }

    /**
     * برچسبِ فارسیِ یک کد — برای پنلِ مدیریت و لاگِ فعالیت.
     *
     * ⚠️ کدِ ناشناخته **خودش** برگردانده می‌شود، نه رشتهٔ خالی: اگر روزی کدی از
     * فهرست حذف شود، ردیف‌های تاریخیِ آن باید در گزارش دیده شوند نه اینکه بی‌صدا
     * غیب شوند.
     */
    public static function terminateReasonLabel(?string $code): ?string
    {
        if ($code === null || trim($code) === '') {
            return null;
        }

        return self::TERMINATE_REASONS[$code] ?? $code;
    }

    // ───────────────────────── فروشِ ساعتی ─────────────────────────

    /** آیا این سرویس ساعتی است (متر-محور، نه فاکتور-محور)؟ */
    public function isHourly(): bool
    {
        return $this->billing_mode === 'hourly';
    }

    /**
     * توقفِ عملیاتیِ صورتحساب ساعتی برای **همین سرویس**.
     *
     * این پرچم با تعلیق ماشین فرق دارد: ماشین/شبکه را دست نمی‌زند و فقط متر را
     * fail-closed می‌کند. داده داخل provision_meta است تا برای یک رخداد فوری
     * migration سراسری و اثر روی زیرساخت‌های دیگر لازم نباشد.
     */
    public function hourlyBillingHeld(): bool
    {
        $state = (array) (($this->provision_meta ?? [])['hourly_billing_hold'] ?? []);

        return ($state['active'] ?? false) === true;
    }

    /** @return array<string,mixed>|null */
    public function hourlyBillingHoldState(): ?array
    {
        $state = ($this->provision_meta ?? [])['hourly_billing_hold'] ?? null;

        return is_array($state) ? $state : null;
    }

    /**
     * ساعتِ باقی‌مانده بر اساس اعتبارِ فعلیِ مشتری (کفِ عدد).
     * برای نمایشِ «~۴۸ ساعت مانده» در پنل.
     */
    public function hoursLeft(): int
    {
        $rate = (int) $this->hourly_rate_irt;

        if (! $this->isHourly() || $rate <= 0 || $this->customer === null) {
            return 0;
        }

        // «در دسترس» — ذخیرهٔ نگهداری و رزروِ AI قابلِ خرجِ ساعتی نیستند
        return intdiv(max(0, app(Wallet::class)->availableOf($this->customer->id)), $rate);
    }

    /**
     * دوره‌های مجاز — از config/billing.php می‌آید تا افزودنِ یک دوره (مثلِ
     * «شش‌ماهه») در یک جا انجام شود، نه پخش در مدل و کنترلر و کرون و Blade.
     * «once» دورهٔ صورت‌حساب نیست (سررسیدِ بعدی ندارد) و همیشه آخر می‌آید.
     *
     * @return list<string>
     */
    public static function cyc