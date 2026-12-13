<?php

namespace App\Services\Domain;

use App\Models\Currency;
use App\Models\DomainQuote;
use App\Models\Setting;
use App\Services\Cloud\CloudPricing;
use App\Services\ExchangeRate;
use App\Support\ErrorTracker;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

/**
 * جستجوی دامنه: استعلام زنده از رسیلری، تبدیل قیمت به تومان، اعمال سود.
 *
 * قاعدهٔ بنیادی: **هیچ قیمتی نمایش داده نمی‌شود مگر از یک استعلام زندهٔ
 * ذخیره‌شده آمده باشد.** اگر نتوانیم قیمت قابل‌احترام بدهیم، به‌جای عدد،
 * `orderable=false` با دلیل برمی‌گردانیم.
 *
 * این همان چیزی است که مشکل «۲۰ دلار → ۲ دلار → رسیلری نمی‌فروشد» را
 * از ریشه می‌بندد.
 */
class DomainSearch
{
    /** مدت اعتبار قیمت اعلام‌شده */
    private const QUOTE_TTL_MINUTES = 15;

    /**
     * بیشینهٔ پسوند در یک استعلام — رسیلری درخواستِ بی‌اندازه را رد می‌کند.
     *
     * ⚠️ عمداً بزرگ‌تر از فهرستِ پیشنهادی است تا آن فهرست هرگز بی‌صدا بریده
     * نشود. این سقف فقط جلوی فراخوانی را می‌گیرد که فهرستِ دلخواهِ غول‌آسا
     * بدهد.
     */
    private const MAX_TLDS = 70;

    /**
     * وضعیت‌هایی که **قطعاً** یعنی «این دامنه گرفته شده».
     *
     * ⚠️ فهرستِ سفید است، نه سیاه. هر چیزِ دیگری «نمی‌دانم» است. اگر روزی
     * رجیسترار وضعیتِ تازه‌ای اضافه کرد که واقعاً یعنی گرفته‌شده، بدترین
     * نتیجه این است که آن دامنه «استعلام نشد» دیده شود — نه اینکه یک دامنهٔ
     * آزاد را از فروش خارج کنیم یا یک خرابی را جای واقعیت بفروشیم. اضافه
     * کردنِ یک وضعیت به این فهرست باید با **دیدنِ پاسخِ واقعی** باشد.
     */
    private const TAKEN_STATUSES = [
        'active', 'inuse', 'in use', 'in_use',
        'registered', 'taken', 'parked',
        'in transfer', 'in_transfer',
    ];

    /** کدِ داخلیِ «رسیلری اصلاً پیکربندی نشده» — با کدهای خودِ رجیسترار تصادم ندارد. */
    private const DISABLED_CODE = -2;

    /*
    |--------------------------------------------------------------------------
    | 🔴 واژگانِ یگانهٔ وضعیت — تنها تعریفِ «این ردیف چه حالی دارد»
    |--------------------------------------------------------------------------
    |
    | تا امروز هر صفحه خودش از روی `status`/`available`/`orderable` نتیجه‌گیری
    | می‌کرد و سه تعریفِ متفاوت ساخته بود:
    |
    |   • پنل: پرمیوم را «آزاد» می‌خواند و به قیمتِ پرمیوم دکمهٔ خرید می‌داد.
    |   • صفحهٔ عمومی: «نتوانستیم استعلام کنیم» را «فعلاً قابل سفارش نیست»
    |     می‌خواند — عبارتی که پنل برای حالتِ **دیگری** به کار می‌برد.
    |   • جعبهٔ صفحهٔ اول: هر چیزی جز `available` را «قبلاً ثبت شده» می‌خواند —
    |     یعنی همان دروغی که یک لایه پایین‌تر رفع شده بود، یک لایه بالاتر زنده
    |     مانده بود.
    |
    | حالا وضعیت **سمتِ سرور** یک بار حساب می‌شود و در فیلدِ `state` می‌نشیند.
    | هر رابطی که وضعیت را دوباره از روی فیلدهای خام حدس بزند، دوباره همان
    | واگرایی را می‌سازد.
    |
    | ⚠️ جهتِ خطا: هر چیزی که مطمئن نیستیم به `unchecked` می‌افتد، هرگز به
    | `free` و هرگز به `taken`.
    */
    public const STATE_FREE = 'free';

    public const STATE_PREMIUM = 'premium';

    public const STATE_TAKEN = 'taken';

    public const STATE_UNCHECKED = 'unchecked';

    public const STATE_UNSUPPORTED = 'unsupported';

    public const STATE_NO_PRICE = 'no_price';

    /** همهٔ وضعیت‌های ممکن — تست‌ها و رابط‌ها از همین می‌خوانند. */
    public const STATES = [
        self::STATE_FREE,
        self::STATE_PREMIUM,
        self::STATE_TAKEN,
        self::STATE_UNCHECKED,
        self::STATE_UNSUPPORTED,
        self::STATE_NO_PRICE,
    ];

    /**
     * پسوندهایی که **نمی‌فروشیم**.
     *
     * رسیلرِ اروپایی یا اصلاً نمی‌شناسدشان یا ده‌ها برابرِ قیمتِ واقعی می‌دهد
     * (نگاه کن به `TldPriceBook::NEVER_QUOTE` که از همین می‌خوانَد). تا وقتی
     * مسیرِ مستقیمِ ایرنیک ساخته نشده، پاسخِ صادقانه «این پسوند را نمی‌فروشیم»
     * است — نه «استعلام نشد» که مشتری را به تلاشِ دوباره دعوت می‌کند، و نه
     * «ارتباط برقرار نشد» که علتِ صریحاً غلطی اعلام می‌کند.
     *
     * @var array<int,string>
     */
    public const UNSOLD_TLDS = ['ir', 'co.ir', 'ac.ir', 'org.ir', 'net.ir', 'gov.ir', 'id.ir', 'sch.ir', 'ایران'];

    /**
     * وضعیتِ نمایشیِ یک ردیف.
     *
     * ⚠️ فقط از فیلدهایی می‌خوانَد که خودِ همین کلاس ساخته — پس اگر شکلِ ردیف
     * عوض شود، این‌جا هم عوض می‌شود و سه رابط با هم عوض می‌شوند.
     *
     * @param  array<string,mixed>  $row
     */
    public static function stateOf(array $row): string
    {
        $status = (string) ($row['status'] ?? 'unknown');

        if ($status === 'unavailable') {
            return self::STATE_TAKEN;
        }

        if ($status !== 'available' && $status !== 'premium') {
            // «نمی‌دانیم». اگر پسوندی است که اصلاً نمی‌فروشیم، علتِ واقعی همان
            // است و گفتنش از «دوباره تلاش کنید» صادقانه‌تر است.
            return self::sells((string) ($row['tld'] ?? ''))
                ? self::STATE_UNCHECKED
                : self::STATE_UNSUPPORTED;
        }

        // آزاد است ولی قیمتِ قابلِ اتکا نداریم (`no_price` یا `fx_unavailable`)
        if (! ($row['orderable'] ?? false)) {
            return self::STATE_NO_PRICE;
        }

        return ($row['is_premium'] ?? false) ? self::STATE_PREMIUM : self::STATE_FREE;
    }

    /** آیا این پسوند را می‌فروشیم؟ */
    public static function sells(string $tld): bool
    {
        return ! in_array(strtolower(trim($tld, " \t.")), self::UNSOLD_TLDS, true);
    }

    /**
     * آیا آخرین `search()` واقعاً از رجیسترار پاسخ گرفت؟
     *
     * 🔴 این را از روی ردیف‌ها **حدس نزن**. «همهٔ ردیف‌ها unknown شدند» با
     * «خودِ استعلام شکست خورد» یکی نیست: یک جستجوی تک‌پسوندیِ `.ir` هم همهٔ
     * ردیف‌هایش unknown است بی‌آنکه چیزی خراب باشد.
     */
    private bool $lookupOk = true;

    private ?string $lookupReason = null;

    public function lookupOk(): bool
    {
        return $this->lookupOk;
    }

    /** `lookup_failed` یا `registrar_disabled` — برای مدیر، نه برای مشتری. */
    public function lookupReason(): ?string
    {
        return $this->lookupReason;
    }

    /**
     * پسوندهایی که به کاربر پیشنهاد می‌شوند.
     *
     * ترتیب مهم است: آنچه بالاتر است زودتر دیده می‌شود. اول کلاسیک‌های
     * پرتقاضا، بعد پسوندهای فناوری و کسب‌وکار که در بازار ایران رشد کرده‌اند،
     * بعد منطقه‌ای و صنعتی.
     *
     * ⚠️ `.ir` عمداً **این‌جا نیست**. از رسیلرِ اروپایی گران درمی‌آید (ده‌ها
     * برابرِ قیمتِ مستقیمِ ایرنیک) و نشان‌دادنش با آن قیمت، به کلِ صفحه
     * می‌گوید «قیمت‌های این‌جا بی‌ربط است». تا وقتی مسیرِ ایرنیک ساخته نشده،
     * پیشنهاد نمی‌شود — ولی اگر کاربر خودش تایپش کند استعلام می‌شود.
     */
    private const SUGGEST_TLDS = [
        // کلاسیک
        'com', 'net', 'org', 'info', 'biz', 'co',
        // فناوری و توسعه
        'dev', 'app', 'io', 'ai', 'tech', 'cloud', 'digital', 'software',
        'systems', 'network', 'host', 'site', 'website', 'online', 'space',
        // کسب‌وکار و فروشگاه
        'shop', 'store', 'company', 'agency', 'group', 'team', 'services',
        'solutions', 'consulting', 'management', 'business', 'market',
        // محتوا و رسانه
        'blog', 'news', 'media', 'studio', 'design', 'art', 'photo', 'video',
        // حرفه‌ای و شخصی
        'me', 'pro', 'name', 'expert', 'academy', 'institute', 'education',
        // منطقه‌ای و پرکاربرد
        'eu', 'de', 'nl', 'uk', 'fr', 'es', 'it', 'tr', 'asia',
        // صنعتی
        'energy', 'finance', 'clinic', 'travel', 'events', 'games', 'live',
    ];

    public function __construct(
        private OpenProviderClient $op,
        private ExchangeRate $fx,
    ) {}

    /**
     * جستجوی یک دامنه در چند پسوند.
     *
     * @param  string  $query  ورودی کاربر: «example» یا «example.com»
     * @param  string[]  $tlds  پسوندهای پیشنهادی وقتی کاربر پسوند نداده
     * @return array<int,array>
     */
    /**
     * اندازهٔ هر دستهٔ استعلامِ تدریجی.
     *
     * 🔴 عمداً کمتر از سقفِ اعتبارسنجیِ روت (`tlds` حداکثر ۱۲) است. اگر
     * بزرگ‌ترش کنی، هر درخواست با خطای اعتبارسنجی برمی‌گردد و کاربر هیچ
     * نتیجه‌ای نمی‌بیند — خرابی‌ای که فقط در مرورگر پیداست، نه در تستِ سرور.
     */
    public const BATCH = 10;

    /**
     * دستهٔ اول: چیزی که کاربر بلافاصله باید ببیند.
     *
     * @return array<int,string>
     */
    public static function firstBatch(): array
    {
        return array_slice(self::SUGGEST_TLDS, 0, self::BATCH);
    }

    /**
     * بقیهٔ پسوندها، دسته‌دسته — برای بارگذاریِ تدریجی در پس‌زمینه.
     *
     * @return array<int,array<int,string>>
     */
    public static function restBatches(): array
    {
        return array_values(array_chunk(
            array_slice(self::SUGGEST_TLDS, self::BATCH),
            self::BATCH
        ));
    }

    public function search(string $query, array $tlds = [], ?int $customerId = null): array
    {
        $this->lookupOk = true;
        $this->lookupReason = null;

        [$name, $ext] = $this->split($query);

        if ($name === '') {
            return [];
        }

        /*
        | پسوندها: خواستهٔ کاربر اول، بعد پیشنهادها.
        |
        | ⚠️ حتی وقتی کاربر پسوند داده، پیشنهادها هم می‌آیند — کسی که
        | `example.com` را جستجو می‌کند و می‌بیند گرفته شده، باید همان‌جا
        | جایگزین ببیند، نه اینکه دستِ خالی برگردد.
        */
        $suggest = $tlds !== [] ? $tlds : self::SUGGEST_TLDS;

        $extensions = $ext !== ''
            ? array_values(array_unique(array_merge([$ext], $suggest)))
            : $suggest;

        // سقفِ ایمنی: هر پسوند یک ردیفِ استعلام است و رسیلری درخواستِ
        // بی‌اندازه را رد می‌کند.
        $extensions = array_slice($extensions, 0, self::MAX_TLDS);

        $procurement = app(DomainProcurement::class);
        if ($procurement->enabled()) {
            // The panel may request the full default list. Keep each response
            // within the existing progressive batch size and preserve its first,
            // explicitly requested suffix. Each quote still uses the exact name.
            // Explicit progressive batches are already bounded by their caller.
            // Reserve one extra slot if the primary suffix was prepended, so
            // the last requested suggestion cannot disappear silently.
            $limit = self::BATCH + ($tlds !== [] && $ext !== '' && ! in_array($ext, $tlds, true) ? 1 : 0);
            $extensions = array_slice($extensions, 0, $limit);
            return $procurement->withSearchReads(function () use ($extensions, $name, $customerId, $procurement) {
                $rows = [];
                foreach ($extensions as $extension) {
                    $fqdn = $name.'.'.$extension;
                    if (! self::sells($extension)) {
                        $rows[] = $this->withState($this->unknownRow($fqdn, $extension, 'tld_not_sold'));
                        continue;
                    }
                    try {
                        $months = $procurement->initialRegistrationMonths($extension);
                        $quote = $procurement->quote($fqdn, 'create', $months, [], null, $customerId);
                        $rows[] = $this->withState([
                            'domain' => $fqdn, 'tld' => $extension,
                            'status' => $quote->is_premium ? 'premium' : 'available',
                            'available' => true, 'is_premium' => (bool) $quote->is_premium,
                            'orderable' => true, 'price_toman' => (int) $quote->sell_toman,
                            // Never project an ordinary suffix rate onto a premium name.
                            'renew_toman' => $quote->renew_toman, 'transfer_toman' => null,
                            'reason' => null, 'quote_id' => $quote->id,
                            'period_months' => (int) $quote->period_months,
                            'period_years' => intdiv((int) $quote->period_months, 12),
                        ] + $this->publicPromotion((array) data_get($quote->raw, 'supplier_quote', []), (int) $quote->sell_toman));
                    } catch (\App\Services\Domain\Pricing\DomainProcurementException $e) {
                        $row = $this->unknownRow($fqdn, $extension, 'lookup_failed');
                        if ($e->reason === 'domain_unavailable') {
                            $row['status'] = 'unavailable';
                            $row['reason'] = 'registered';
                        } elseif ($e->reason === 'registration_paused' && $e->availableIsPremium !== null) {
                            // Verified availability without a sale offer. Preserve the
                            // no_price contract and let progressive discovery continue.
                            $row['status'] = $e->availableIsPremium ? 'premium' : 'available';
                            $row['available'] = true;
                            $row['is_premium'] = $e->availableIsPremium;
                            $row['reason'] = 'registration_paused';
                        } else {
                            $this->lookupOk = false;
                            $this->lookupReason = 'lookup_failed';
                        }
                        $rows[] = $this->withState($row);
                    }
                }
                return $rows;
            });
        }

        /*
        |----------------------------------------------------------------------
        | 🔴 دسته‌بندی — علتش از پروداکشن اثبات شد، نه از حدس
        |----------------------------------------------------------------------
        |
        | رجیسترار برگرداند:
        |     code 701 · «The domains limit exceeded. Please send less domains
        |     in one request.» · domains=64
        |
        | و ۶۴ دقیقاً تعدادِ `SUGGEST_TLDS` است. یعنی هر جستجوی پنلِ مشتری
        | (`Account\DomainController::index()` بی‌آرگومانِ دوم صدا می‌زند) کلِ
        | فهرست را در **یک** درخواست می‌فرستاد و همیشه رد می‌شد. صفحهٔ عمومیِ
        | `/domains` سالم بود چون خودش در جاوااسکریپت دسته‌دسته می‌فرستاد.
        |
        | پس دسته‌بندی به **همین‌جا** آمد نه به فراخوان‌ها: از چهار فراخوانِ
        | `search()` تنها سه‌تایشان دسته می‌کردند، و همان یکی که نمی‌کرد خرابی
        | را می‌ساخت.
        |
        | ⚠️ اندازه = `self::BATCH` (۱۰) و نه بزرگ‌تر. ۱۰ تنها اندازه‌ای است که
        | شاهدِ زندهٔ **موفقیت** دارد (صفحهٔ عمومی و `TldPriceBook` سال‌هاست
        | همین را می‌فرستند)، و سقفِ اعتبارسنجیِ روتِ عمومی هم ۱۲ است. تعدادِ
        | درخواست هم بیشتر از چیزی که صفحهٔ عمومی از قبل می‌فرستاد نمی‌شود:
        | ۶۴ پسوند ⇒ ۷ درخواست، دقیقاً همان‌قدر.
        |
        | ⚠️ و هیچ **تلاشِ دوباره**ای در کار نیست: `OpenProviderClient::raw()`
        | عمداً فقط خرابیِ انتقال را دوباره می‌زند، چون تکرارِ یک «نه»ی آگاهانهٔ
        | رجیسترار فقط اعتبارِ حساب را می‌سوزاند — و این حساب از قبل علامت خورده.
        */
        if (! $this->op->enabled()) {
            $this->lookupOk = false;
            $this->lookupReason = 'registrar_disabled';

            ErrorTracker::noteOnce('domain', 'domain lookup failed (code '.self::DISABLED_CODE.')', 900, [
                'reason' => 'registrar_disabled',
                'code' => self::DISABLED_CODE,
                'desc' => 'registrar disabled',
                'domains' => count($extensions),
            ]);

            return array_map(
                fn (string $e) => $this->withState($this->unknownRow($name.'.'.$e, $e, 'registrar_disabled')),
                $extensions
            );
        }

        // نگاشت پاسخ رسیلری بر اساس دامنه، تا ترتیب درخواست حفظ شود
        $byDomain = [];

        /*
        | پسوندهایی که دستهٔ خودشان شکست خورد.
        |
        | 🔴 مهم‌ترین قیدِ این تغییر: شکستِ یک دسته فقط ردیف‌های **همان دسته** را
        | «استعلام نشد» می‌کند. شکلِ قبلی یک شکست را به کلِ نتیجه تعمیم می‌داد؛
        | با دسته‌بندی، همان رفتار یعنی یک قطعیِ لحظه‌ای روی دستهٔ چهارم، ۶۴
        | ردیفِ سالم را هم دور می‌ریخت.
        */
        $failed = [];

        foreach (array_chunk($extensions, self::BATCH) as $chunk) {
            $payload = array_map(
                fn (string $e) => ['name' => $name, 'extension' => $e],
                $chunk
            );

            $lookup = $this->op->check($payload);

            /*
            | 🔴 «نتوانستیم استعلام کنیم» هرگز نباید «ثبت‌شده» خوانده شود.
            |
            | این دقیقاً همان چیزی است که کارفرما دید: یک استعلامِ شکست‌خورده،
            | ۶۴ ردیفِ «ثبت‌شده» روی صفحه. سکوت هم نبود — دروغِ **مطمئن** بود، که
            | بدتر است: مشتری نتیجه می‌گیرد اسمِ دلخواهش گرفته شده و می‌رود، و ما
            | هیچ شکایتی هم نمی‌شنویم تا بفهمیم چیزی خراب است.
            |
            | ⚠️ جهتِ خطا هم مهم است: به همان اندازه ممنوع است که «نمی‌دانم» را
            | «آزاد» بخوانیم — آن‌وقت دامنهٔ گرفته‌شده را می‌فروشیم، پول می‌گیریم و
            | ثبت شکست می‌خورد.
            */
            if (! ($lookup['ok'] ?? false)) {
                $code = (int) ($lookup['code'] ?? -1);

                Log::warning('domain check failed', [
                    'code' => $code,
                    'desc' => (string) ($lookup['message'] ?? ''),
                    'domains' => count($payload),
                ]);

                $reason = 'lookup_failed';

                /*
                | 🔴 `Log::warning` به `storage/logs/laravel.log` می‌رود و **هرگز**
                | به `/admin/errors` نمی‌رسد — آن صفحه فقط `tracker.jsonl` را
                | می‌خواند که تنها با `ErrorTracker::*` پر می‌شود.
                |
                | نتیجهٔ عملی‌اش این بود: کارفرما خرابی را با چشم دید، ردیابِ خطا
                | صفر نشان داد، و ما «پس لابد استعلام موفق بوده» نتیجه گرفتیم.
                | یعنی تنها سطحی که کسی نگاهش می‌کند، ساختاراً کور بود.
                |
                | ⚠️ `noteOnce` و نه `note`: این متد در هر جستجو صدا زده می‌شود و
                | پنجرهٔ ردیاب ۴۰۰ خط است — یک قطعیِ یک‌ساعته با `note` کلِ پنجره را
                | می‌شست و بقیهٔ خطاها را بیرون می‌انداخت (همان خرابیِ سیلِ ۴۰۴).
                */
                ErrorTracker::noteOnce('domain', 'domain lookup failed (code '.$code.')', 900, [
                    'reason' => $reason,
                    'code' => $code,
                    'desc' => mb_substr((string) ($lookup['message'] ?? ''), 0, 200),
                    'domains' => count($payload),
                ]);

                $this->lookupOk = false;
                $this->lookupReason ??= $reason;

                // فقط ردیف‌های همین دسته «استعلام نشد» می‌شوند؛ دسته‌های دیگر
                // حقیقتِ خودشان را نگه می‌دارند.
                foreach ($chunk as $e) {
                    $failed[$e] = $reason;
                }

                continue;
            }

            $answered = 0;

            foreach ((array) ($lookup['results'] ?? []) as $r) {
                if (! is_array($r)) {
                    continue;
                }

                $key = $this->rowKey($r);

                if ($key !== '' && ! isset($byDomain[$key])) {
                    $byDomain[$key] = $r;
                    $answered++;
                }
            }

            /*
            | پاسخِ **ناقص** هم یک خرابی است، نه یک جواب.
            |
            | پیش از این هیچ‌جا تعدادِ ردیفِ پاسخ با تعدادِ درخواست مقایسه نمی‌شد،
            | پس رجیستراری که ۶۴ تا پرسیده‌ایم و ۶ تا جواب داده، ۵۸ ردیفِ
            | «ثبت‌شده»ی ساختگی می‌ساخت و هیچ ردی از خودش نمی‌گذاشت.
            |
            | ⚠️ مقایسه **در همین دسته** انجام می‌شود. اگر مثلِ قبل با کلِ فهرست
            | سنجیده می‌شد، با دسته‌بندی روی هر جستجو درست بود و ردیاب را پر
            | می‌کرد — همان سیلی که این پروژه یک بار خورد.
            */
            if ($answered < count($chunk)) {
                Log::warning('domain check answered fewer domains than asked', [
                    'asked' => count($chunk),
                    'answered' => $answered,
                ]);

                // پاسخِ ناقص هم خرابی است و باید در `/admin/errors` دیده شود؛ ولی
                // چون هر جستجوی حاویِ پسوندی که رسیلری نمی‌شناسد این را می‌سازد،
                // گلوگاهش بلندتر است تا صفحه را پر نکند.
                ErrorTracker::noteOnce('domain', 'domain lookup answered fewer domains than asked', 3600, [
                    'asked' => count($chunk),
                    'answered' => $answered,
                ]);
            }
        }

        $out = [];
        foreach ($extensions as $e) {
            $fqdn = $name.'.'.$e;
            $out[] = isset($failed[$e])
                ? $this->withState($this->unknownRow($fqdn, $e, $failed[$e]))
                : $this->withState($this->shape($fqdn, $name, $e, $byDomain[strtolower($fqdn)] ?? null, $customerId));
        }

        return $out;
    }

    /**
     * وضعیتِ نمایشی را روی خودِ ردیف مهر می‌زند.
     *
     * ⚠️ عمداً یک فیلدِ **اضافه** است و فیلدهای خام حذف نشده‌اند: مصرف‌کننده‌های
     * موجود (فاکتور، دفترچهٔ قیمت، تست‌ها) هنوز `available`/`orderable` را
     * می‌خوانند. چیزی که عوض شد این است که **رابطِ کاربری** دیگر حق ندارد
     * خودش نتیجه‌گیری کند.
     *
     * @param  array<string,mixed>  $row
     * @return array<string,mixed>
     */
    private function withState(array $row): array
    {
        $row['state'] = self::stateOf($row);

        return $row;
    }

    /**
     * کلیدِ نگاشتِ یک ردیفِ پاسخ.
     *
     * `/domains/check` نامِ دامنه را رشته‌ای می‌دهد، ولی `/domains` همان مفهوم
     * را شیءِ `{name, extension}` می‌دهد (نگاه کن به `findDomain()`). اگر روزی
     * این نقطهٔ پایانی هم شیء بدهد، شکلِ قبلی — `(string) $r['domain']` — یک
     * «Array to string conversion» پرتاب می‌کرد که کنترلر می‌بلعید و صفحه
     * «نتیجه‌ای پیدا نشد» می‌شد. هر دو شکل را می‌فهمیم؛ ارزانش همین است.
     */
    private function rowKey(array $row): string
    {
        $d = $row['domain'] ?? null;

        if (is_array($d)) {
            $n = trim((string) ($d['name'] ?? ''));
            $x = trim((string) ($d['extension'] ?? ''), " \t.");

            return ($n === '' || $x === '') ? '' : strtolower($n.'.'.$x);
        }

        return is_scalar($d) ? strtolower(trim((string) $d)) : '';
    }

    /** ردیفِ «استعلام نشد» — نه آزاد، نه گرفته‌شده. */
    private function unknownRow(string $fqdn, string $ext, string $reason): array
    {
        return [
            'domain' => $fqdn,
            'tld' => $ext,
            'status' => 'unknown',
            'available' => false,
            'is_premium' => false,
            'orderable' => false,
            'price_toman' => null,
            'renew_toman' => null,
            'transfer_toman' => null,
            'reason' => $reason,
            'quote_id' => null,
        ];
    }

    /**
     * تبدیل پاسخ خام رسیلری به شکلی که رابط کاربری می‌فهمد.
     *
     * سه وضعیت مجزا که کارفرما خواست:
     *   available            — آزاد و قابل ثبت
     *   premium              — آزاد ولی قیمت ویژه
     *   unavailable          — گرفته‌شده یا غیرقابل فروش
     */
    private function shape(string $fqdn, string $name, string $ext, ?array $raw, ?int $customerId = null): array
    {
        $base = [
            'domain' => $fqdn,
            'tld' => $ext,
            'status' => 'unknown',
            'available' => false,
            'is_premium' => false,
            'orderable' => false,
            'price_toman' => null,
            'renew_toman' => null,
            'transfer_toman' => null,
            'reason' => null,
            'quote_id' => null,
        ];

        /*
        |----------------------------------------------------------------------
        | 🔴 پسوندی که نمی‌فروشیم، هرگز قیمت نمی‌گیرد — حتی اگر رجیسترار
        |    بگوید آزاد است
        |----------------------------------------------------------------------
        |
        | `UNSOLD_TLDS` تا امروز فقط در دو جا اثر داشت: فهرستِ پیشنهادها
        | (`SUGGEST_TLDS`) و دفترچهٔ قیمت (`TldPriceBook::NEVER_QUOTE`). ولی
        | `stateOf()` فقط در شاخهٔ «وضعیتِ ناشناخته» از `sells()` می‌پرسید — پس
        | اگر کاربر خودش `.ir` را تایپ می‌کرد و رجیسترار `free` می‌داد، ردیف
        | `state = free` و `orderable = true` می‌گرفت و یک `DomainQuote` واقعی
        | ساخته می‌شد.
        |
        | نتیجه روی سایتِ زنده (سنجیده شد، مرداد ۱۴۰۵):
        |
        |     sanjesh-…-1405.ir → «آزاد» · ۱۳٬۳۸۰٬۰۰۰ تومان · quote_id واقعی
        |
        | در حالی که همان دامنه از ایرنیک حدودِ ۱۷۰٬۰۰۰ تومان است — تقریباً
        | **۸۰ برابر**. و چون `Account\DomainController::order()` فقط
        | `TldGate` را می‌سنجید و نه `sells()`, مشتری واقعاً می‌توانست سفارش
        | بدهد و فاکتورِ سیزده‌میلیونی بگیرد برای چیزی که ثبتش هم نمی‌شد.
        |
        | ⚠️ گیت این‌جاست و نه در `stateOf()`، چون این‌جا جلوی **ساختِ استعلام**
        | را هم می‌گیرد. `stateOf()` تنها وضعیت را برچسب می‌زند؛ اگر فقط آن را
        | درست می‌کردیم، ردیفِ `DomainQuote` با قیمتِ ۱۳ میلیون همچنان در
        | دیتابیس می‌نشست و هر مسیری که مستقیم از `quote_id` بخواند دوباره
        | همان فاجعه را می‌ساخت.
        |
        | خروجی به `STATE_UNSUPPORTED` می‌رسد («این پسوند را نمی‌فروشیم») —
        | صادقانه‌تر از «استعلام نشد» که کاربر را به تلاشِ دوباره دعوت می‌کند.
        */
        if (! self::sells($ext)) {
            return array_merge($base, ['reason' => 'tld_not_sold']);
        }

        // ⚠️ حتماً array_merge، نه عملگر +: عملگر + کلیدهای موجود در سمت چپ را
        // بازنویسی نمی‌کند، پس status همیشه 'unknown' می‌ماند.
        if ($raw === null) {
            return array_merge($base, ['reason' => 'no_response']);
        }

        // OpenProvider: free = آزاد · active/inuse = گرفته‌شده
        $status = strtolower(trim((string) ($raw['status'] ?? '')));
        $available = $status === 'free';
        $isPremium = (bool) ($raw['is_premium'] ?? false);

        if (! $available) {
            /*
            | 🔴 فقط وضعیتی که **می‌شناسیم** به «ثبت‌شده» ترجمه می‌شود.
            |
            | قبلاً هر چیزی جز `free` یعنی گرفته‌شده. ولی `/domains/check` برای
            | ردیفی که نتوانسته بررسی کند `status: "error"` می‌دهد (پسوندی که
            | رسیلری نمی‌فروشد، نامِ نامعتبر، سکسکهٔ رجیستری) — و ما همان را
            | با اطمینان «این دامنه قبلاً ثبت شده» نشان می‌دادیم. یعنی نامی که
            | همین حالا آزاد است و می‌شد فروخت، به مشتری «گرفته‌شده» اعلام
            | می‌شد. وضعیتِ ناشناخته = «استعلام نشد»، نه «گرفته‌شده».
            |
            | ⚠️ عمداً به سمتِ «نمی‌دانم» خطا می‌کنیم و نه «آزاد»: دامنهٔ
            | آزادِ ازدست‌رفته یک فروشِ نرفته است، ولی دامنهٔ گرفته‌شده‌ای که
            | «آزاد» بفروشیم یعنی پولِ گرفته‌شده و ثبتِ شکست‌خورده.
            */
            if (! in_array($status, self::TAKEN_STATUSES, true)) {
                Log::warning('domain check returned an unrecognised status', [
                    'domain' => $fqdn,
                    'status' => $status,
                    'reason' => (string) data_get($raw, 'reason', ''),
                ]);

                // ⚠️ فقط برای پسوندی که **می‌فروشیم** داد می‌زنیم: `.ir` در هر
                // جستجویی که کاربر تایپش کند همین شاخه را می‌گیرد و ردیاب را
                // با یک واقعیتِ شناخته‌شده پر می‌کند.
                if (self::sells($ext)) {
                    ErrorTracker::noteOnce('domain', 'domain check returned an unrecognised status: '.($status ?: '(empty)'), 3600, [
                        'domain' => $fqdn,
                        'status' => $status,
                    ]);
                }

                return array_merge($base, [
                    'reason' => $status !== '' ? 'check_'.$status : 'no_status',
                ]);
            }

            return array_merge($base, [
                'status' => 'unavailable',
                'reason' => $status,
            ]);
        }

        // قیمت پرمیوم فقط از همین پاسخ می‌آید، نه از فهرست قیمت TLD.
        // و مهم‌تر: طبق مشخصات رسمی OpenProvider، قیمت پرمیوم در شاخهٔ جداگانهٔ
        // `premium` می‌نشیند نه در `price.reseller`. اگر آن را نخوانیم، برای
        // دامنهٔ پرمیوم قیمت پایه نشان می‌دهیم — همان فاجعه‌ای که این طراحی
        // برای جلوگیری از آن ساخته شد.
        $cost = $this->premiumPrice($raw)
              ?? $this->extractPrice($raw, 'reseller')
              ?? $this->extractPrice($raw, 'product');
        $renew = $this->extractPrice($raw, 'reseller', 'renewal');

        // قیمتِ غایب ناشناخته است؛ قیمت ثبت جای تمدید یا انتقال نمی‌نشیند.
        $transfer = $this->extractPrice($raw, 'reseller', 'transfer');

        if ($cost === null) {
            // آزاد است ولی قیمت نداریم → قیمت نمی‌سازیم
            return array_merge($base, [
                'status' => $isPremium ? 'premium' : 'available',
                'available' => true,
                'is_premium' => $isPremium,
                'reason' => 'no_price',
            ]);
        }

        $sell = $this->toSellingToman($cost['amount'], $cost['currency'], $ext);
        $sellR = $renew ? $this->toSellingToman($renew['amount'], $renew['currency'], $ext) : null;
        $sellT = $transfer ? $this->toSellingToman($transfer['amount'], $transfer['currency'], $ext) : null;

        if ($sell === null) {
            // نرخ ارز در دسترس نیست → قیمتی که نمی‌توانیم پایش بایستیم نشان نمی‌دهیم
            return array_merge($base, [
                'status' => $isPremium ? 'premium' : 'available',
                'available' => true,
                'is_premium' => $isPremium,
                'reason' => 'fx_unavailable',
            ]);
        }

        /*
        | 🔴 بهای **تمدید** هم ذخیره می‌شود — تا امروز «خوانده و دور ریخته»
        | می‌شد و هر دو کفِ ارزی مجبور بودند از بهای تبلیغاتیِ سالِ اول حساب
        | کنند (کفِ ~€2 برای پسوندی با تمدیدِ €14.90 — محافظِ بی‌اثر).
        |
        | ⚠️ فقط وقتی هم‌ارز با بهای ثبت است: دو واحدِ فرعیِ ارزِ متفاوت در
        | یک ردیف یعنی جمعِ سیب و پرتقال در گزارش‌ها.
        | ⚠️ گاردِ hasColumn (کش‌شده): این کد پیش از اجرای مهاجرت روی سرور هم
        | نباید جستجو را بشکند — مهاجرت‌های پروداکشن دستی اجرا می‌شوند.
        */
        static $hasRenewCost = null;
        $hasRenewCost ??= Schema::hasColumn('domain_quotes', 'cost_renew_amount');

        $promotion = app(TldPriceBook::class)->promotionForQuote($ext, $cost['amount'], $cost['currency'], 1, $sell, $isPremium);
        $honour = now()->addMinutes(self::QUOTE_TTL_MINUTES);
        if ($promotion['is_promotion']) $honour = $honour->min(\Illuminate\Support\Carbon::parse($promotion['promotion_ends_at']));
        $quote = DomainQuote::create([
            'customer_id' => $customerId,
            'domain' => $fqdn,
            'tld' => $ext,
            'registrar' => 'openprovider',
            'is_premium' => $isPremium,
            'cost_amount' => (int) round($cost['amount'] * 100), // واحد فرعی ارز مبدأ
            'cost_currency' => $cost['currency'],
            'sell_toman' => $sell,
            'renew_toman' => $sellR,
            'honour_until' => $honour,
            'raw' => $raw,
        ] + ($hasRenewCost && $renew !== null && $renew['currency'] === $cost['currency']
            ? ['cost_renew_amount' => (int) round($renew['amount'] * 100)]
            : []));

        return [
            'domain' => $fqdn,
            'tld' => $ext,
            'status' => $isPremium ? 'premium' : 'available',
            'available' => true,
            'is_premium' => $isPremium,
            'orderable' => true,
            'price_toman' => $sell,
            'renew_toman' => $sellR,
            'transfer_toman' => $sellT,
            'reason' => null,
            'quote_id' => $quote->id,
            'period_months' => 12, 'period_years' => 1,
        ] + $this->publicPromotion($promotion, $sell);
    }

    /**
     * قیمت پرمیوم، طبق مشخصات رسمی OpenProvider:
     *   premium: { currency: "USD", price: { create: 2500.0 } }
     *
     * این شاخه از price.reseller جداست و برای دامنهٔ پرمیوم حرف آخر را می‌زند.
     */
    private function premiumPrice(array $raw): ?array
    {
        $amount = data_get($raw, 'premium.price.create');

        if (! is_numeric($amount) || (float) $amount <= 0) {
            return null;
        }

        return [
            'amount' => (float) $amount,
            'currency' => strtoupper((string) (data_get($raw, 'premium.currency') ?: 'USD')),
        ];
    }

    /**
     * قیمت را از ساختار تودرتوی OpenProvider بیرون می‌کشد.
     * شکل رسمی: price.reseller.price / price.reseller.currency
     */
    private function extractPrice(array $raw, string $who, string $kind = 'create'): ?array
    {
        /*
         * 🔴 مسیرهای **نوع‌محور اول**، مسیرِ عمومی آخر.
         *
         * قبلاً `price.$who.price` اولین الگو بود و چون در پاسخ همیشه وجود دارد،
         * برای هر `$kind`ی همان را برمی‌گرداند — یعنی پارامترِ `$kind` عملاً
         * مرده بود و قیمتِ **تمدید** و **انتقال** همیشه برابرِ قیمتِ ثبت
         * می‌شد، حتی وقتی رسیلری عددِ متفاوتی می‌داد.
         *
         * ⚠️ چرا این خطرناک است: قیمتِ تمدید معمولاً از قیمتِ سالِ اولِ تبلیغاتی
         * **بالاتر** است. اگر تمدید را به قیمتِ ثبت بفروشیم، روی هر تمدید ضرر
         * می‌کنیم — و چون تمدید سالانه تکرار می‌شود، ضرر انباشته می‌شود.
         *
         * ⚠️ پاسخِ `/domains/check` معمولاً فقط قیمتِ ثبت دارد؛ پس برگشت به
         * مسیرِ عمومی رفتارِ درست و مورد انتظار است، نه پوششِ خطا.
         */
        $paths = [];

        if ($kind !== 'create') {
            $paths[] = ["price.$who.$kind.price", "price.$who.$kind.currency"];
            $paths[] = ["price.$kind.$who.price", "price.$kind.$who.currency"];
            $paths[] = ["{$kind}_price.$who.price", "{$kind}_price.$who.currency"];
        }

        if ($kind === 'create') {
            $paths[] = ["price.$who.price", "price.$who.currency"];
        }

        foreach ($paths as [$pKey, $cKey]) {
            $amount = data_get($raw, $pKey);
            if (is_numeric($amount)) {
                return [
                    'amount' => (float) $amount,
                    'currency' => strtoupper((string) (data_get($raw, $cKey) ?: 'EUR')),
                ];
            }
        }

        return null;
    }

    /**
     * قیمت خرید (ارز رسیلری) → قیمت فروش (تومان).
     * نرخ زندهٔ ارز × مبلغ + درصد سود، سپس گرد کردن به پلهٔ ارز.
     */
    private function toSellingToman(float $amount, string $currency, string $tld): ?int
    {
        try {
            return app(LiveDomainPricing::class)->fromAmount($amount, $currency, $tld)['sell_toman'];
        } catch (ValidationException) {
            return null;
        }
    }

    /**
     * نرخِ یک واحدِ ارزِ رسیلری به تومان.
     *
     * هر عملیات با ارز خودش و فقط با نرخ ذخیره‌شدهٔ نوسان تبدیل می‌شود.
     * خواندن قیمت دامنه هیچ دریافت شبکه‌ای یا نرخ دستی در مسیر درخواست ندارد.
     */
    /**
     * ⚠️ عمومی شد تا `Reseller\ResellerPricing` بتواند **کفِ قیمت** را از روی
     * بهای تمام‌شده حساب کند. اگر آن‌جا نرخِ دیگری استفاده می‌شد، کفِ محافظ با
     * قیمتی که این کلاس ساخته هم‌مبنا نبود و در جهشِ ارز، کف یا بی‌اثر می‌شد
     * یا کلِ تخفیف را می‌خورد — هر دو بی‌هیچ خطایی.
     */
    public function rateFor(string $currency): ?int
    {
        $currency = strtoupper($currency);

        if ($currency === 'EUR') {
            $rate = app(CloudPricing::class)->eurToToman();

            // صفر یعنی «نمی‌دانیم» — نه اینکه دامنه رایگان است
            return $rate > 0 ? $rate : null;
        }

        return $this->fx->toToman($currency);
    }

    /**
     * درصد سود دامنه.
     *
     * 🔴 اولویت با تنظیماتِ مدیر است (`domain_margin_pct` در `/admin/settings`)،
     * بعد config، و در نهایت **صفر**.
     *
     * ⚠️ پیش‌فرضِ قبلی ۲۵٪ بود و از `.env` می‌آمد — یعنی مدیر نه می‌دید نه
     * می‌توانست عوضش کند، و روی یک دامنهٔ ۲ میلیونی نیم میلیون تومان اضافه
     * می‌کرد بی‌آنکه کسی تصمیمش را گرفته باشد. صفر یعنی «تا وقتی آگاهانه
     * تصمیم نگرفته‌ای، به بهای تمام‌شده بفروش» — که برای دامنه، که محصولِ
     * جذبِ مشتری است، انتخابِ بهتری از حدسِ ۲۵٪ است.
     */
    public function marginFor(string $tld): float
    {
        $override = Setting::get('domain_margin_pct');

        if ($override !== null && $override !== '') {
            return max(0, (float) $override);
        }

        $cfg = (array) config('services.openprovider.margin', []);

        return max(0, (float) ($cfg[$tld] ?? $cfg['default'] ?? 0));
    }

    /**
     * کفِ درصد سود دامنه — درصدی که قیمت هرگز زیر آن نمی‌رود.
     *
     * 🔴 چرا این هم باید از پنل خوانده شود: کارفرما `domain_margin_pct` را ۱
     * گذاشت و روی `.com` حدود ۸٪ دید. دلیلش درست بود — کف از سود بزرگ‌تر بود —
     * ولی هیچ‌جا نوشته نبود و عدد کف فقط در `config/domain_reseller.php`
     * می‌نشست، جایی که تغییرش یک انتشار می‌خواهد. یک درصدِ بی‌اثر در فرم،
     * بدتر از نبودنِ آن فیلد است.
     *
     * خالی یعنی همان ثابتِ کد. صفر یعنی «کف ندارم» و آگاهانه پذیرفته می‌شود؛
     * فرم کنارش هشدار می‌دهد، چون کفِ صفر یعنی نوسانِ ارز بینِ استعلام و
     * پرداخت می‌تواند فروش را زیرِ بها ببرد.
     *
     * این تنها خوانندهٔ کف است؛ هر دو مسیرِ قیمت‌گذاری (`LiveDomainPricing`
     * برای دفترچهٔ قدیمی و `DomainProcurement` برای چندتأمین‌کننده) از همین
     * می‌خوانند تا دو مسیر بی‌صدا از هم جدا نیفتند.
     */
    public static function floorMarginPct(): float
    {
        $override = Setting::get('domain_min_margin_pct');

        if ($override !== null && $override !== '') {
            return max(0, (float) $override);
        }

        return self::floorMarginDefaultPct();
    }

    /** کفِ ثابتِ کد — فقط برای نمایشِ placeholder در فرمِ تنظیمات. */
    public static function floorMarginDefaultPct(): float
    {
        return max(0, (float) config('domain_reseller.min_margin_pct', 8));
    }

    /**
     * دامنهٔ **اصلیِ** یک جستجو — همان که کاربر واقعاً تایپ کرده.
     *
     * 🔴 چرا لازم شد: صفحهٔ /domains نتیجه‌ها را با «بهترین» مرتب می‌کند و
     * گرفته‌شده‌ها آخر می‌روند — یعنی دقیقاً وقتی دامنهٔ خودِ کاربر آزاد
     * نیست، پاسخِ سؤالش تهِ فهرست دفن می‌شد و او فقط دیواری از پیشنهاد
     * می‌دید. رابط باید بتواند این یک ردیف را بشناسد و سنجاق کند.
     *
     * ⚠️ فقط وقتی پسوندِ صریح دارد جواب می‌دهد؛ «example»ِ بی‌پسوند در چند
     * دسته استعلام می‌شود و «اصلی»‌اش را رابط از اولین دسته می‌فهمد، نه ما —
     * اگر این‌جا حدس می‌زدیم، در هر دستهٔ بعدی یک ردیفِ اشتباه پرچم می‌خورد.
     */
    public function primaryFqdn(string $query): ?string
    {
        [$name, $ext] = $this->split($query);

        return ($name !== '' && $ext !== '') ? $name.'.'.$ext : null;
    }

    /** Unchecked naming ideas, generated locally; never an availability promise or API fan-out. */
    public function similarNames(string $query): array
    {
        [$name, $ext] = $this->split($query);
        if (mb_strlen($name) < 2 || str_starts_with($name, 'xn--')) return [];
        if (! preg_match('/^[a-z0-9-]+(?:\.[a-z0-9-]+)*$/D', $ext) || ! self::sells($ext)) $ext = 'com';
        $ideas = [];
        foreach (['get'.$name, 'my'.$name, $name.'hub', $name.'online', 'try'.$name, $name.'site'] as $label) {
            $ascii = idn_to_ascii($label, IDNA_DEFAULT, INTL_IDNA_VARIANT_UTS46);
            if (! is_string($ascii) || strlen($ascii) > 63 || strlen($ascii.'.'.$ext) > 253
                || ! preg_match('/^[a-z0-9](?:[a-z0-9-]*[a-z0-9])?$/D', $ascii)) continue;
            $ideas[] = ['name' => $ascii.'.'.$ext];
        }
        return array_slice(array_values(array_unique($ideas, SORT_REGULAR)), 0, 6);
    }

    /** Only verified retail promotion fields may cross the public search boundary. */
    private function publicPromotion(array $source, int $current): array
    {
        $regular = $source['regular_price_toman'] ?? null;
        $ends = $source['promotion_ends_at'] ?? null;
        $until = is_string($ends) ? strtotime($ends) : false;
        $active = ($source['is_promotion'] ?? false) === true && is_int($regular) && $regular > $current && $current > 0
            && $until !== false && $until > now()->timestamp;
        return ['is_promotion' => $active, 'regular_price_toman' => $active ? $regular : null,
            'discount_percent' => $active ? intdiv(($regular - $current) * 100, $regular) : null,
            'promotion_ends_at' => $active ? $ends : null];
    }

    /** «example.com» یا «Example.COM» یا «example» → [name, ext] */
    private function split(string $query): array
    {
        $q = trim(mb_strtolower($query));
        $q = preg_replace('#^https?://#', '', $q);
        $q = preg_replace('#[/?].*$#', '', $q);
        $q = ltrim($q, '.');
        $q = preg_replace('/\s+/u', '', $q) ?? '';

        if ($q === '') {
            return ['', ''];
        }

        if (! str_contains($q, '.')) {
            return [$this->sanitizeLabel($q), ''];
        }

        $parts = explode('.', $q, 2);

        return [$this->sanitizeLabel($parts[0]), trim($parts[1], '.')];
    }

    private function sanitizeLabel(string $s): string
    {
        // فقط حروف/رقم/خط تیره — دامنهٔ یونیکد بعداً با punycode اضافه می‌شود
        return trim(preg_replace('/[^\p{L}\p{N}-]/u', '', $s) ?? '', '-');
    }
}
