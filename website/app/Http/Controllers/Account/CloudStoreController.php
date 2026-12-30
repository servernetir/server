<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\CloudImage;
use App\Models\CloudLocation;
use App\Models\CloudPlan;
use App\Models\CreditEntry;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Product;
use App\Models\Service;
use App\Models\TaxRate;
use App\Services\Cloud\CloudAddons;
use App\Services\Cloud\HourlyStartCredit;
use App\Services\Cloud\HourlyHold;
use App\Services\Cloud\ManagedCommunityCatalog;
use App\Services\Customer\PersianCloudSales;
use App\Services\Finance\Wallet;
use App\Services\Finance\WalletException;
use App\Services\Notify\AdminNotifier;
use App\Support\Funnel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * سرورساز — مشتری در پنلِ خودش سرورِ مجازی می‌سازد.
 *
 * گام‌ها: کشور/مکان → پلن → سیستم‌عامل یا نرم‌افزارِ آماده → دورهٔ پرداخت →
 * نامِ دلخواه → پیش‌فاکتور → پرداخت → تحویلِ خودکار (CloudProvisioner).
 *
 * ═══ چهار قاعده‌ای که این کنترلر روی آن‌ها بنا شده ═══
 *
 * ۱) **سفیدبرچسبی.** هیچ‌جا نامِ زیرساخت، شناسهٔ پلنِ زیرساخت یا کدِ مکانِ
 *    آن‌ها بیرون نمی‌رود. مشتری فقط «CV-2-4» و «آلمان — فرانکفورت» می‌بیند.
 *    برای همین هرگز روی `provider` پرس‌وجوی نمایشی نمی‌زنیم و به ویو هم
 *    آرایه‌های صریحِ ساخته‌شده می‌دهیم، نه مدلِ سریالایزشده.
 *
 * ۲) **قیمت از دیتابیس، نه از ورودی.** فرم فقط «کدام پلن، کدام دوره» را
 *    می‌گوید؛ مبلغ سمتِ سرور از `cloud_plans.price_irt` خوانده و در لحظهٔ
 *    سفارش روی `services.price` قفل می‌شود. هیچ فیلدِ مبلغی از request
 *    خوانده نمی‌شود.
 *
 * ۳) **دوره‌ها فقط از `config/billing.php`.** یک‌بار در این پروژه دوره‌ها در
 *    ۷ جا تکرار شده بودند و «شش‌ماهه» جا افتاد و کرونِ تمدید هرگز فاکتورش
 *    نکرد. این‌جا از `Service::cycles()/monthsIn()/labelFor()` می‌آید و
 *    هیچ دوره‌ای سخت‌کد نیست.
 *
 * ۴) **فقط گزینه‌های واقعاً قابلِ تحویل.** تحویل روی `bestForSlug()` انجام
 *    می‌شود و `CloudProvisioner` اگر ایمیج روی آن زیرساخت نبود، سراغِ ردیفِ
 *    دیگرِ همان اسلاگ می‌رود. پس «قابلِ تحویل» یعنی: ایمیج روی دستِ‌کم یکی
 *    از زیرساخت‌هایی که همین اسلاگ را می‌فروشند موجود باشد، معماری‌اش با پلن
 *    بخواند و `min_disk_gb` از دیسکِ پلن بیشتر نباشد. گزینه‌ای که تحویل
 *    نمی‌شود، باید با دلیل غیرفعال نمایش داده شود و قابل سفارش نباشد — وگرنه پول می‌گیریم و
 *    ساختش شکست می‌خورد.
 */
class CloudStoreController extends Controller
{
    /** بیشینهٔ طولِ نامِ دلخواهِ سرور (نامِ میزبان، نه نامِ نمایشی) */
    public const LABEL_MAX = 32;

    // ═════════════════════════ کاتالوگ ═════════════════════════

    /**
     * دوره‌های خرید — فقط دوره‌های واقعیِ صورت‌حساب.
     *
     * `Service::cycles()` انتهایش «once» را می‌گذارد که برای اشتراکِ سرور
     * معنا ندارد (سررسیدِ بعدی ندارد و سرور بعد از یک ماه باید تمدید شود).
     * فیلتر بر پایهٔ `monthsIn` است، نه فهرستِ سخت‌کد — پس دورهٔ تازه‌ای که
     * فردا در config اضافه شود، خودش این‌جا هم می‌آید.
     *
     * @return list<string>
     */
    public static function cycles(): array
    {
        $cycles = array_values(array_filter(
            Service::cycles(),
            fn ($c) => Service::monthsIn((string) $c) > 0
        ));

        // آخرین سنگر: اگر config نرسیده باشد، فرم بی‌گزینه نماند
        return $cycles !== [] ? $cycles : ['monthly'];
    }

    /** دورهٔ پیش‌فرضِ فرم — از config، با پشتیبانِ اولین دورهٔ موجود */
    public static function defaultCycle(): string
    {
        $cycles = self::cycles();
        $def = (string) config('billing.default_cycle', 'monthly');

        return in_array($def, $cycles, true) ? $def : $cycles[0];
    }

    /**
     * مبلغِ یک دورهٔ کامل به تومان — همان چیزی که روی `services.price` قفل می‌شود.
     *
     * ⚠️ ترتیب عمدی است: ضربِ ماه‌ها و تخفیف روی قیمتِ **خامِ ماهانه** و بعد
     * یک‌بار گردکردن. اگر ماهانه را جدا گرد می‌کردیم و بعد در ۱۲ ضرب،
     * خطای گردکردن هم ×۱۲ می‌شد.
     *
     * گردکردن همیشه **رو به بالا** است (قاعدهٔ پولِ پروژه): گردکردنِ پایین روی
     * حاشیهٔ نازکِ سرورِ ابری یعنی تخفیفِ ناخواسته.
     */
    public static function priceForCycle(CloudPlan $plan, string $cycle, array $addons = [], bool $n8n = false): int
    {
        if ($n8n) {
            return app(\App\Services\Cloud\ManagedN8nCatalog::class)->quote($plan, $cycle);
        }
        if (($plan->provider === 'vpstc' || $plan->isRobotGpu()) && $cycle !== 'monthly') {
            return 0;
        }
        if ($plan->isRobotGpu() && (int) ($addons['extra_ipv4'] ?? 0) !== 0) {
            return 0;
        }
        $months = Service::monthsIn($cycle);

        if ($months <= 0) {
            return 0;
        }

        $discount = $plan->isRobotGpu() || in_array($plan->provider, ['salad', 'lightnode', 'vpstc'], true) ? 0
            : (int) (config('billing.cycles.'.$cycle.'.discount_pct') ?? 0);
        $discount = max(0, min(90, $discount));

        $raw = (int) $plan->price_irt * $months * (100 - $discount) / 100;

        if ($plan->provider === 'salad' && ($floor = $plan->hourlyCostFloorEurMicro()) > 0) {
            $minimumHour = (int) (ceil($floor / 1_000_000
                * app(\App\Services\Cloud\CloudPricing::class)->eurToToman() / 100) * 100);
            $raw = max($raw, $minimumHour * \App\Services\Cloud\SaladClient::HOURS_PER_MONTH * $months);
        }
        if ($plan->provider === 'lightnode' && ($floor = $plan->hourlyCostFloorEurMicro()) > 0) {
            // A customer billing cycle can span supplier calendar months, so
            // the 672-hour calendar cap is not a safe rolling-period cost.
            $raw = max($raw, $floor / 1_000_000
                * app(\App\Services\Cloud\CloudPricing::class)->eurToToman()
                * \App\Services\Cloud\LightNodePublicPricing::CALENDAR_MONTH_RESERVE_HOURS * $months);
        }

        // افزودنی‌های پولی (IP اضافه) از یک منبعِ واحد قیمت می‌خورند و همان
        // تخفیفِ دوره را می‌گیرند — تا مشتری در صورت‌حساب دو نرخِ متفاوت نبیند.
        $extra = $addons === [] ? 0 : app(CloudAddons::class)->forCycle($addons, $cycle);

        return Product::roundUpToman($raw) + $extra;
    }

    /** معادلِ ماهانهٔ یک دوره — برای برچسبِ «ماهی X تومان» */
    public static function monthlyEquivalent(CloudPlan $plan, string $cycle): int
    {
        $months = max(1, Service::monthsIn($cycle));

        return (int) ceil(self::priceForCycle($plan, $cycle) / $months);
    }

    /**
     * کلیدِ SSH انتخابی یا تازه — یا خطای اعتبارسنجی.
     *
     * ⚠️ کلیدِ عمومی راز نیست، ولی کلیدِ **خصوصی** هست. اگر مشتری اشتباهی کلیدِ
     * خصوصی‌اش را بچسباند و ما ذخیره کنیم، رازش در دیتابیسِ ما می‌نشیند. پس
     * `CloudSshKey::inspect()` صریح ردش می‌کند و می‌گوید چه چیزی باید بچسباند.
     *
     * @return \App\Models\CloudSshKey|\Illuminate\Http\RedirectResponse|null
     */
    private function resolveSshKey(Customer $customer, array $data)
    {
        // کلیدِ ذخیره‌شدهٔ خودش
        if (filled($data['ssh_key_id'] ?? null)) {
            $key = \App\Models\CloudSshKey::where('customer_id', $customer->id)
                ->whereKey((int) $data['ssh_key_id'])->first();

            if ($key === null) {
                return back()->withInput()->withErrors(['ssh_key_id' => __('ui.cvb_e_ssh_missing')]);
            }

            return $key;
        }

        if (blank($data['ssh_key_new'] ?? null)) {
            return null;                          // کلیدی نخواسته — با رمز جلو می‌رود
        }

        $check = \App\Models\CloudSshKey::inspect((string) $data['ssh_key_new']);

        if (! $check['ok']) {
            return back()->withInput()->withErrors(['ssh_key_new' => $check['message']]);
        }

        // کلیدِ تکراریِ همان مشتری دوباره ساخته نمی‌شود
        $existing = \App\Models\CloudSshKey::where('customer_id', $customer->id)
            ->where('fingerprint', $check['fingerprint'])->first();

        if ($existing !== null) {
            return $existing;
        }

        // نامِ تکراری (یکتا در سطحِ مشتری) را با شماره یکتا کن، وگرنه ذخیره با
        // خطای یکتایی می‌شکند و کلِ سفارش ۵۰۰ می‌شود.
        $base = mb_substr(trim((string) ($data['ssh_key_name'] ?? '')) ?: __('ui.cvb_ssh_my_key'), 0, 55);
        $name = $base;

        for ($i = 2; $i < 50 && \App\Models\CloudSshKey::where('customer_id', $customer->id)
            ->where('name', $name)->exists(); $i++) {
            $name = $base.' '.$i;
        }

        return \App\Models\CloudSshKey::create([
            'customer_id' => $customer->id,
            'name'        => $name,
            'public_key'  => $check['normalized'],
            'fingerprint' => $check['fingerprint'],
            'key_type'    => $check['type'],
        ]);
    }

    /** Re-check the locked account before either an invoice or a wallet debit. */
    private function confirmPersianBuyer(Customer $lockedCustomer): void
    {
        if (! PersianCloudSales::canBuy($lockedCustomer)) {
            throw \Illuminate\Validation\ValidationException::withMessages(['location' => __('ui.cvb_e_loc')]);
        }
    }

    /**
     * درصدِ مالیات.
     *
     * از جدولِ داده‌محورِ `tax_rates` می‌آید (ایران ۱۰٪ · خارج ۰٪) و اگر
     * قاعده‌ای ثبت نشده باشد به ۱۰٪ برمی‌گردد. فاکتورِ سرورِ مجازی تومانی و
     * برای مشتریِ ایرانی است، پس کشورِ قاعده «IR» است.
     */
    public static function taxPercent(): int
    {
        try {
            $rate = TaxRate::resolve('IR', null, 'cloud') ?? TaxRate::resolve('IR');

            if ($rate !== null) {
                return (int) round(((int) $rate->rate_bp) / 100);
            }
        } catch (\Throwable) {
            // نبودِ جدول نباید فروشگاه را بخوابانَد
        }

        return (int) config('billing.tax_percent', 10);
    }

    /**
     * مکان‌هایی که همین حالا پلنِ قابلِ فروش دارند، گروه‌بندی‌شده بر اساس کشور.
     *
     * اگر برای کدِ مکانی ردیفِ `cloud_locations` وجود نداشته باشد (سینکِ
     * نیم‌بند)، ردیفِ **ذخیره‌نشده** از خودِ کد ساخته می‌شود تا موجودی بی‌صدا
     * پنهان نشود. ولی مکانی که مدیر عمداً `is_active=false` کرده، پنهان
     * می‌ماند — آن یک تصمیم است، نه نقص.
     *
     * @return array<int, array{country:string,label:string,flag:string,locations:array<int,CloudLocation>}>
     */
    public function locationGroups(): array
    {
        return $this->groupsFor(CloudPlan::query()->sellable()->forStorefront()
            ->distinct()->orderBy('location_code')->pluck('location_code')
            ->filter()->unique()->values());
    }

    /**
     * مکان‌هایی که پلن دارند — **حتی اگر همه‌شان الان ناموجود باشند**.
     *
     * فروشگاه از این می‌خوانَد تا کشورِ تمام‌شده خاکستری بماند نه اینکه غیب شود؛
     * `order()` عمداً از `locationGroups()` (فقط فروختنی) می‌خوانَد، چون آن‌جا
     * حرف از «چه چیزی را می‌شود خرید» است نه «چه چیزی را باید دید».
     *
     * @return array<int, array{country:string,label:string,flag:string,locations:array<int,CloudLocation>}>
     */
    public function shelfLocationGroups(): array
    {
        $off = CloudPlan::disabledProviders();

        return $this->groupsFor(CloudPlan::query()->forStorefront()
            ->where('is_active', true)->where('admin_disabled', false)
            ->when($off !== [], fn ($q) => $q->whereNotIn('provider', $off))
            ->distinct()->orderBy('location_code')->pluck('location_code')
            ->filter()->unique()->values());
    }

    /**
     * @param  Collection<int,string>  $codes
     * @return array<int, array{country:string,label:string,flag:string,locations:array<int,CloudLocation>}>
     */
    private function groupsFor(Collection $codes): array
    {
        $codes = $codes->map(fn ($code) => CloudLocation::canonicalCode($code))->unique()->values();
        if ($codes->isEmpty()) {
            return [];
        }

        $rows = CloudLocation::query()->whereIn('code', $codes)->get()->keyBy('code');

        /** @var Collection<int, CloudLocation> $usable */
        $usable = collect();

        foreach ($codes as $code) {
            $row = $rows->get($code);

            if ($row !== null) {
                if ((bool) $row->is_active) {
                    $usable->push($row);
                }

                continue;
            }

            // «de-frankfurt» → کشور DE، شهر frankfurt
            $parts = explode('-', (string) $code, 2);
            $usable->push(new CloudLocation([
                'code' => (string) $code,
                'country' => strtoupper($parts[0] ?? ''),
                'city' => str_replace('-', ' ', $parts[1] ?? ''),
                'is_active' => true,
            ]));
        }

        // مشتریِ احرازنشده مکان‌های ایران را نمی‌بیند (گیتِ سختِ سفارش جداست)
        if (\App\Services\Customer\IranSalesVisibility::restricted()
            || \App\Services\Customer\IranSalesGate::blocksIranFor(Auth::guard('customer')->user())) {
            $usable = $usable->reject(
                fn (CloudLocation $l) => strtoupper((string) $l->country) === 'IR'
            )->values();
        }

        // ترتیبِ کشورها از فهرستِ سه‌زبانهٔ خودمان می‌آید (منظم و پایدار)؛
        // کشورِ ناشناخته آخر می‌نشیند تا ترتیب هرگز تصادفی نشود.
        $order = array_keys(CloudLocation::COUNTRIES);

        $groups = $usable
            ->groupBy(fn (CloudLocation $l) => strtoupper((string) $l->country))
            ->sortBy(function ($items, $country) use ($order) {
                $i = array_search($country, $order, true);

                return $i === false ? 999 : $i;
            })
            ->map(fn ($items, $country) => [
                'country' => (string) $country,
                'label' => $items->first()->countryLabel(),
                'flag' => $items->first()->flagEmoji(),
                // پرچمِ تصویری برای ردیفِ کشور؛ اموجی می‌ماند چون خلاصه‌های
                // متنیِ همین صفحه (تیرک و برگه) هنوز از آن می‌خوانند.
                'flag_svg' => $items->first()->flagSvg(),
                // کلیدِ مرکب: اول ترتیبِ دستیِ مدیر، بعد نامِ شهر — تا ترتیب
                // هرگز به ترتیبِ تصادفیِ ردیف‌های دیتابیس نیفتد
                'locations' => $items
                    ->sortBy(fn (CloudLocation $l) => sprintf('%05d-%s', (int) $l->sort, $l->cityLabel()),
                        SORT_NATURAL | SORT_FLAG_CASE)
                    ->values()
                    ->all(),
            ]);

        return $groups->values()->all();
    }

    /**
     * شهرهای یک کشور، **یکتاشده در سطحِ نمایش**.
     *
     * 🔴 علتِ ریشه‌ایِ «نام شهر تکراری است» — و چرا این‌جا حل می‌شود نه در دیتابیس:
     * ردیف‌ها تکراری نیستند. `cloud_locations.code` یکتا است و `groupsFor()` هم
     * فهرستِ `unique()` می‌گیرد، پس به‌ازای هر کد دقیقاً یک ردیف هست. تکرار را
     * `CloudLocation::cityLabel()` سرِ رندر می‌سازد: هر کدی که `city` نداشته
     * باشد یا واژهٔ ردهٔ محصول («AMD»/«Shared»/«NVMe») در ستونِ شهرش نشسته باشد،
     * نامِ **پایتخت** را چاپ می‌کند. پنج کدِ متفاوت، یک چیپ با یک متن.
     * منبعِ دوم: `slug()` بایت‌محور است، پس `Zürich` و `Zurich` دو کد می‌شوند
     * در حالی که یک شهرند.
     *
     * ⚠️ این یکتاسازی **فقط نمایشی** است:
     *   · هیچ `code` بازنویسی، ادغام یا حذف نمی‌شود؛ خروجی یک «گروه» است با یک
     *     نمایندهٔ مشخص و فهرستِ کاملِ اعضا.
     *   · کدِ بی‌شهر هرگز در کارتِ پایتخت حل نمی‌شود (کلیدِ `#code`).
     *   · نماینده اولین عضوِ **باز** است، نه صرفاً اولین عضو — وگرنه یک عضوِ
     *     تمام‌شده می‌توانست عضوِ فروختنی را پشتِ خودش پنهان کند.
     *   · شهر وقتی «باز» است که **دستِ‌کم یک** عضوش فروختنی باشد؛ تمام‌شده
     *     خاکستری می‌شود، غیب نمی‌شود.
     *
     * @param  array<int,CloudLocation>  $locations
     * @param  array<int,string>  $openCodes
     * @return array<int, array{key:string,label:string,primary:CloudLocation,members:array<int,CloudLocation>,open:bool,n:int}>
     */
    public static function cityBuckets(array $locations, array $openCodes, array $anchors = []): array
    {
        $buckets = [];

        foreach ($locations as $l) {
            $key = strtoupper(trim((string) $l->country)).'|'.$l->cityIdentity();

            if (! isset($buckets[$key])) {
                $buckets[$key] = ['key' => $key, 'members' => [], 'open' => false];
            }

            $buckets[$key]['members'][] = $l;

            if (in_array((string) $l->code, $openCodes, true)) {
                $buckets[$key]['open'] = true;
            }
        }

        $out = [];

        foreach ($buckets as $b) {
            $primary = null;

            foreach ($b['members'] as $m) {
                if (in_array((string) $m->code, $openCodes, true)) {
                    $primary = $m;
                    break;
                }
            }

            $primary ??= $b['members'][0];

            // شهرِ **قابلِ اعتماد** یا هیچ. پایتخت این‌جا هرگز چاپ نمی‌شود.
            $city = self::trustedCityName($primary);

            // لنگرِ قیمت/سقفِ مشخصات از اعضای همین سطل — همان min()ای که
            // لنگرِ کشور و مجموعِ برگه از آن می‌آید، نه یک عددِ موازی.
            $irt = 0;
            $cores = 0;

            foreach ($b['members'] as $m) {
                $a = $anchors[(string) $m->code] ?? null;

                if ($a === null) {
                    continue;
                }

                $irt = $irt === 0 ? (int) $a['irt'] : min($irt, (int) $a['irt']);
                $cores = max($cores, (int) $a['cores']);
            }

            $out[] = [
                'key' => (string) $b['key'],
                'label' => $city ?? '',        // پایین پر می‌شود
                'city' => $city,
                'generic' => $city === null,
                'irt' => $irt,
                'cores' => $cores,
                'primary' => $primary,
                'members' => $b['members'],
                'open' => (bool) $b['open'],
                'n' => count($b['members']),
            ];
        }

        return self::disambiguate($out);
    }

    /**
     * نامِ شهر فقط وقتی چاپ می‌شود که **واقعاً بدانیمش** — وگرنه `null`.
     *
     * 🔴 این جای‌گزینِ فروشگاهیِ `CloudLocation::cityLabel()` است و عمداً آن را
     * دست نمی‌زند: `CloudCountry::served()`، صفحاتِ بازاریابیِ کشور و
     * `CloudCityLabelTest` همان متد را صدا می‌زنند و «برلین»ی که مشتری روی
     * فاکتورش دیده نباید بی‌خبر عوض شود.
     *
     * قاعده یکی است و برای هر سه زبان یکی است: اگر تاشدهٔ نامِ شهر در جدولِ
     * **خودمان** (`CloudLocation::CITIES_FA`) نباشد، ما آن شهر را نمی‌شناسیم و
     * چیزی نمی‌گوییم. این سه دروغِ اندازه‌گیری‌شده را با هم می‌بندد:
     *   · پایتخت به‌جای شهر («برلین» برای ردیفی که ستونِ شهرش «AMD» است)،
     *   · توکنِ خامِ کد به‌جای شهر («ist» وسطِ یک صفحهٔ راست‌به‌چپ)،
     *   · و لاتینِ ترجمه‌نشده در فارسی («Zurich» کنارِ «فرانکفورت»).
     */
    private static function trustedCityName(CloudLocation $l): ?string
    {
        $raw = trim((string) $l->city);

        if ($raw === '') {
            return null;
        }

        $fold = \App\Services\Cloud\CloudNaming::cityFold($raw);

        if (! isset(CloudLocation::CITIES_FA[$fold])) {
            return null;
        }

        return app()->getLocale() === 'fa' ? CloudLocation::CITIES_FA[$fold] : $raw;
    }

    /**
     * هیچ دو کنترلِ شهری در یک کشور نباید متنِ یکسان داشته باشد.
     *
     * 🔴 چرا این‌جا و نه در کلیدِ سطل: کلید از قبل درست بود — تکرار روی محورِ
     * **برچسب** ساخته می‌شد. رندرِ واقعیِ صفحه (نه بازگشتیِ یک تابع) نشان داد
     * آلمان سه «برلین»، هلند سه «آمستردام»، فرانسه دو «پاریس» و ایران دو
     * «تهران» چاپ می‌کند؛ همه با کلیدهای یکتا.
     *
     * ⚠️ هیچ سطلی ادغام نمی‌شود. هر سطل لینکِ خودش را نگه می‌دارد، پس
     * «دسترس‌پذیری» ساختاری است نه وابسته به درستیِ یک هش. نردبانِ تفکیک:
     *   ۱) شهرِ شناخته‌شده → نامِ خودش.
     *   ۲) شهرِ ناشناخته → نامِ جا نمی‌گیرد؛ فقط تفاوت‌های واقعی: «از X تومان ·
     *      تا N هسته». عنوانِ صادقانه‌شان یک بار بالای گروه می‌آید.
     *   ۳) اگر باز هم متن‌ها یکی شد، شمارهٔ ترتیبیِ پایدار.
     *
     * @param  array<int,array<string,mixed>>  $rows
     * @return array<int,array<string,mixed>>
     */
    private static function disambiguate(array $rows): array
    {
        // شهرهای شناخته‌شده اول، «سایر مکان‌ها» آخر — تا عنوانِ گروه یک بار و
        // در یک جا بنشیند و فهرست تکراری به نظر نرسد.
        usort($rows, fn ($a, $b) => ((int) $a['generic']) <=> ((int) $b['generic']));

        foreach ($rows as $i => $r) {
            if ($r['city'] !== null) {
                $rows[$i]['label'] = (string) $r['city'];

                continue;
            }

            $bits = [];

            if ((int) $r['irt'] > 0) {
                $bits[] = __('ui.cvb_from', ['amount' => cloud_price((int) $r['irt'])]);
            }

            if ((int) $r['cores'] > 0) {
                $bits[] = __('ui.cvb_upto_cores', ['n' => fa_num((int) $r['cores'])]);
            }

            $rows[$i]['label'] = $bits === []
                ? __('ui.cvb_city_other_n', ['n' => fa_num($i + 1)])
                : implode(' · ', $bits);
        }

        // پلهٔ آخر: هر متنی که هنوز تکراری است، شمارهٔ ترتیبیِ پایدار می‌گیرد.
        $seen = [];

        foreach ($rows as $r) {
            $seen[$r['label']] = ($seen[$r['label']] ?? 0) + 1;
        }

        $nth = [];

        foreach ($rows as $i => $r) {
            if (($seen[$r['label']] ?? 0) < 2) {
                continue;
            }

            $nth[$r['label']] = ($nth[$r['label']] ?? 0) + 1;
            $rows[$i]['label'] = $r['label'].' ('.fa_num($nth[$r['label']]).')';
        }

        return array_values($rows);
    }

    /**
     * لنگرِ «از چند تومان» و «تا چند هسته» برای هر کدِ مکان — **یک** پرس‌وجوی
     * گروهی، نه یکی به‌ازای هر کشور یا هر شهر.
     *
     * @return array<string, array{irt:int,cores:int}>
     */
    private static function priceAnchors(): array
    {
        $out = [];

        $rows = CloudPlan::query()->sellable()->forStorefront()
            ->selectRaw('location_code, MIN(price_irt) as min_irt, MAX(vcpu) as max_vcpu')
            ->groupBy('location_code')->get();

        foreach ($rows as $r) {
            $code = CloudLocation::canonicalCode((string) $r->location_code);
            $out[$code] = [
                'irt' => min($out[$code]['irt'] ?? PHP_INT_MAX, (int) $r->min_irt),
                'cores' => max($out[$code]['cores'] ?? 0, (int) $r->max_vcpu),
            ];
        }

        return $out;
    }

    /**
     * ناحیهٔ جغرافیاییِ یک کشور — فقط برای گروه‌بندیِ فهرستِ کشورها.
     *
     * ⚠️ سفیدبرچسبی: گروه‌بندی **مطلقاً جغرافیایی** است. هیچ ناحیه‌ای نباید با
     * ردِ پای یک زیرساخت یک‌به‌یک بخوانَد، وگرنه نقشه لباسِ نشتِ نام می‌شود.
     * (امروز هر سه ناحیه چند زیرساخت دارند.)
     *
     * ⚠️ و هیچ عددِ تأخیری این‌جا نیست: فقط `HetznerClient` مختصات می‌دهد و دو
     * درایورِ دیگر `null` برمی‌گردانند، پس هر «ms» ساختگی می‌بود.
     */
    public const REGIONS = [
        // ترتیبِ داخلِ هر ناحیه = ترتیبِ نمایش. ایران اولِ ناحیهٔ خودش است چون
        // مخاطبِ اولِ این صفحه فارسی‌زبان است و نزدیک‌ترین گزینه باید اول بیاید.
        'me' => ['IR', 'TR', 'AE', 'AM', 'GE', 'KZ'],
        'eu' => ['DE', 'NL', 'FI', 'FR', 'GB', 'CH', 'AT', 'SE', 'PL', 'CZ', 'ES', 'IT', 'UA', 'RU'],
    ];

    public static function regionOf(string $iso): string
    {
        $iso = strtoupper($iso);

        foreach (self::REGIONS as $key => $list) {
            if (in_array($iso, $list, true)) {
                return $key;
            }
        }

        return 'other';
    }

    /** رتبهٔ کشور داخلِ ناحیه‌اش؛ ناشناخته آخر می‌نشیند، پس ترتیب هرگز تصادفی نیست. */
    public static function countryRank(string $iso): int
    {
        $list = self::REGIONS[self::regionOf($iso)] ?? [];
        $i = array_search(strtoupper($iso), $list, true);

        return $i === false ? 900 : (int) $i;
    }

    /**
     * آیا این ایمیج برای این عرضه واقعاً قابلِ تحویل است؟
     *
     * @param  array<int,string>  $slugProviders  زیرساخت‌هایی که این اسلاگ را می‌فروشند
     * @param  Collection<int,CloudImage>  $rows  همهٔ ردیف‌های همین کلید (هر زیرساخت یک ردیف)
     */
    private static function deliverable(CloudPlan $offer, array $slugProviders, Collection $rows,
        ?\App\Services\Cloud\CloudImageRegionLookup $regions = null): bool
    {
        foreach ($rows as $row) {
            if ($offer->isRobotGpu() && ($row->provider !== $offer->provider || $row->kind !== 'os'
                || ! in_array((string) $row->provider_ref, (array) data_get($offer->network_terms, 'os_refs', []), true))) {
                continue;
            }
            if ((string) $row->provider === 'salad'
                && \App\Services\Cloud\SaladClient::salesPaused((string) $row->key)) {
                continue;
            }

            if (! in_array((string) $row->provider, $slugProviders, true)) {
                continue;                                 // این زیرساخت این اسلاگ را نمی‌فروشد
            }

            if ($offer->provider === 'vpstc'
                && ! str_starts_with((string) $row->provider_ref, $offer->provider_ref.'|')) {
                continue;
            }

            // Do not sell an image that would require substituting an unchecked supplier.
            if ($row->provider === 'arvan' && $offer->provider !== 'arvan') {
                continue;
            }
            if ($row->provider === 'arvan' && $row->kind === 'app') {
                $region = explode(':', (string) $row->provider_ref)[1] ?? '';
                if (\App\Services\Cloud\ArvanApplicationImages::imageId($region, (string) $row->provider_ref) === null
                    || (int) $offer->vcpu < \App\Services\Cloud\ArvanApplicationImages::minCpu((string) $row->family)
                    || ! ($regions ?? new \App\Services\Cloud\CloudImageRegionLookup)->exists($offer, 'arvan', $region)) {
                    continue;
                }
            }

            if ($row->provider === 'lightnode') {
                if ($row->family === 'windows' && ((int) $offer->vcpu < 2 || (int) $offer->ram_mb < 4096)) {
                    continue;
                }
                $region = explode('|', (string) $row->provider_ref)[0];
                if (! ($regions ?? new \App\Services\Cloud\CloudImageRegionLookup)->exists($offer, 'lightnode', $region)) {
                    continue;
                }
            }

            if ((int) $row->min_disk_gb > (int) ($offer->boot_disk_gb ?? $offer->disk_gb)) {
                continue;                                 // روی این دیسک جا نمی‌شود
            }

            if ((int) $row->min_ram_mb > (int) $offer->ram_mb) {
                continue;                                 // RAM این سیستم‌عامل بیشتر است
            }

            // معماری: ایمیجِ x86 روی پلنِ arm بالا نمی‌آید و برعکس
            if (filled($row->arch) && filled($offer->arch) && (string) $row->arch !== (string) $offer->arch) {
                continue;
            }

            if ((string) $row->provider === 'salad'
                && ! \App\Services\Cloud\SaladClient::imageSupportsGpu((string) $row->provider_ref, (string) $offer->gpu_model)) {
                continue;
            }

            return true;
        }

        return false;
    }

    /**
     * ایمیج‌های قابلِ تحویل برای یک عرضه — کلیدِ یکسان‌شده، بی‌تکرار.
     *
     * @return array<int,string> کلیدها
     */
    public static function imageKeysFor(CloudPlan $offer, string $kind = 'os', bool $storefront = false): array
    {
        $providers = CloudPlan::query()->sellable()->when($storefront, fn ($q) => $q->forStorefront())
            ->where('slug', (string) $offer->slug)
            ->pluck('provider')->unique()->values()->all();

        $byKey = CloudImage::query()->usable()->when($storefront, fn ($q) => $q->forStorefront())
            ->where('kind', $kind)->get()->groupBy('key');

        $out = [];

        foreach (CloudImage::catalog($kind, storefront: $storefront) as $img) {
            $rows = $byKey->get((string) $img->key, collect());

            if (self::deliverable($offer, $providers, $rows)) {
                $out[] = (string) $img->key;
            }
        }

        return $out;
    }

    /**
     * The same deliverability check for a public, slug-unique offer list.
     * Image rows are shared only within this call. Provider eligibility is
     * still queried per offer, with the original SQL slug comparison and gates.
     *
     * @param  Collection<int|string, CloudPlan>  $offers
     * @return array<string, array<int, string>>
     */
    public static function imageKeysForOffers(Collection $offers, string $kind = 'os'): array
    {
        if ($offers->isEmpty()) {
            return [];
        }

        $byKey = CloudImage::query()->usable()->forStorefront()->where('kind', $kind)->get()->groupBy('key');
        $catalog = CloudImage::catalog($kind, storefront: true);
        $out = [];

        foreach ($offers as $offer) {
            $providers = CloudPlan::query()->sellable()->forStorefront()
                ->where('slug', (string) $offer->slug)
                ->pluck('provider')->unique()->values()->all();
            $keys = [];
            foreach ($catalog as $image) {
                if (self::deliverable($offer, $providers, $byKey->get((string) $image->key, collect()))) {
                    $keys[] = (string) $image->key;
                }
            }
            $out[(string) $offer->slug] = $keys;
        }

        return $out;
    }

    // ═════════════════════════ نمایش ═════════════════════════

    /** Cache only public catalogue labels. No plan, session, eligibility or price is cached. */
    public static function localizedImageLabels(Collection $images): array
    {
        $labels = $images->mapWithKeys(fn ($image) => [$image->key => (string) $image->label])->all();
        if (app()->getLocale() === 'fa' || !$labels) { return $labels; }
        $key = 'cloud-store:labels:v1:'.hash('sha256', serialize([app()->getLocale(), $labels]));
        try {
            $saved = \Illuminate\Support\Facades\Cache::get($key);
            if (is_array($saved) && array_keys($saved) === array_keys($labels)) { return $saved; }
        } catch (\Throwable) {
            // A catalogue read must still work when the optional cache is unavailable.
        }
        $out = array_map(fn ($label) => \App\Support\PanelText::text($label), $labels);
        try {
            \Illuminate\Support\Facades\Cache::put($key, $out, 600);
        } catch (\Throwable) {
            // The caller already has an authoritative translation.
        }
        return $out;
    }

    public function index(Request $request): View
    {
        if ($request->query('application') === 'n8n') {
            return app(\App\Http\Controllers\ManagedN8nController::class)->store($request);
        }
        // نمایش از «قفسه» می‌خوانَد (شاملِ مکانِ تمام‌شده)، ولی «کدام‌ها واقعاً باز
        // است» جدا نگه داشته می‌شود تا کشورِ خاکستری با کشورِ فروختنی قاطی نشود.
        abort_unless(PersianCloudSales::allowsSelection($request->query()), 404);
        $groups = $this->shelfLocationGroups();

        $openCodes = [];
        foreach ($this->locationGroups() as $g) {
            foreach ($g['locations'] as $l) {
                $openCodes[] = (string) $l->code;
            }
        }

        // مکانِ انتخابی از query می‌آید (لینکِ ساده، بی‌جاوااسکریپت هم کار کند)
        $allCodes = [];
        foreach ($groups as $g) {
            foreach ($g['locations'] as $l) {
                $allCodes[] = (string) $l->code;
            }
        }

        /*
        | کارتِ کشور + شهرهای یکتاشده. یکتاسازی **نمایشی** است: `$allCodes` بالا
        | از همان `$g['locations']`ِ دست‌نخورده ساخته می‌شود، پس هیچ کدی از
        | فهرستِ مجاز بیرون نمی‌افتد و هر عضوِ هر گروه هنوز لینکِ خودش را دارد.
        |
        | ⚠️ شمارِ روی کارتِ کشور = تعدادِ **شهرِ باز**، نه count($g['locations']).
        | آن یکی همان تکرارها را دوباره می‌شمرد («۵ مکان» برای یک برلین) و
        | `CloudCountry::served()` هم شهرهای خام را حساس‌به‌حروف می‌شمارد.
        */
        $anchors = self::priceAnchors();
        $hourlyCodes = CloudPlan::sellable()->forStorefront()->hourlyCapable()->where('slug', 'not like', 'cbm-%')->pluck('location_code')
            ->map(fn ($c) => CloudLocation::canonicalCode($c))->unique()->all();

        foreach ($groups as $i => $g) {
            $cities = self::cityBuckets($g['locations'], $openCodes, $anchors);

            $groups[$i]['cities'] = $cities;
            $groups[$i]['hourlyAvailable'] = collect($g['locations'])->contains(fn ($l) => in_array($l->code, $hourlyCodes, true));
            $groups[$i]['openCities'] = count(array_filter($cities, fn ($c) => $c['open']));
            $groups[$i]['region'] = self::regionOf((string) $g['country']);

            // لنگرِ «از … تومان» روی ردیفِ کشور: کمینهٔ همان قیمت‌هایی که شهرها
            // نشان می‌دهند. یک منبع، پس دو عددِ متناقض ساختاراً ممکن نیست.
            $low = 0;

            foreach ($g['locations'] as $l) {
                $a = $anchors[(string) $l->code] ?? null;

                if ($a === null || (int) $a['irt'] <= 0) {
                    continue;
                }

                $low = $low === 0 ? (int) $a['irt'] : min($low, (int) $a['irt']);
            }

            $groups[$i]['fromIrt'] = $low;

            // نخستین شهرِ **باز** — مقصدِ ردیفِ کشور در مرحلهٔ ۱.
            $entry = null;

            foreach ($cities as $c) {
                if ($c['open'] && $entry === null) {
                    $entry = (string) $c['primary']->code;
                }
            }

            $groups[$i]['entry'] = $entry ?? (string) ($g['locations'][0]->code ?? '');
        }

        // ترتیبِ نمایش: ناحیه، بعد رتبهٔ کشور در همان ناحیه.
        usort($groups, fn ($a, $b) => [array_search($a['region'], ['me', 'eu', 'other'], true),
            self::countryRank((string) $a['country'])]
            <=> [array_search($b['region'], ['me', 'eu', 'other'], true),
                self::countryRank((string) $b['country'])]);

        /*
        | پیش‌فرضِ مکان: نخستین شهری که **نامش را می‌دانیم**، نه صرفاً نخستین کدِ
        | فروختنی. بی‌این، صفحه روی یک ردیفِ «سایر مکان‌ها» باز می‌شد و برگه
        | «آلمان — از ۳۱۸,۰۰۰ تومان» می‌گفت: درست، ولی سردترین ممکن برای کسی که
        | تازه رسیده. پس‌افت دقیقاً رفتارِ دیروز است.
        */
        $namedFirst = null;

        foreach ($groups as $g) {
            foreach ($g['cities'] as $c) {
                if ($c['open'] && ! $c['generic'] && $namedFirst === null) {
                    $namedFirst = (string) $c['primary']->code;
                }
            }
        }

        // `location` نامِ رسمی است — صفحات عمومیِ سایت با همین به این‌جا لینک
        // می‌دهند (`?location=de-frankfurt&plan=…`). `loc` هم پذیرفته می‌شود تا
        // لینکِ قدیمی/کوتاه نشکند.
        //
        // ⚠️ `is_string`: با `?location[]=x` مقدار آرایه می‌شود و cast به string
        // اخطار می‌دهد؛ لاراول اخطار را به استثنا تبدیل می‌کند و صفحه ۵۰۰ می‌شود.
        // یک خزندهٔ بدرفتار نباید صفحهٔ فروش را بخواباند.
        $wanted = $request->query('location') ?? $request->query('loc') ?? '';
        $wanted = is_string($wanted) ? CloudLocation::canonicalCode($wanted) : '';

        /*
        | 🔴 «هنوز کشوری انتخاب نشده» یک وضعیتِ **واقعی** است، نه یک شاخهٔ مرده.
        |
        | کارفرما خواست مرحلهٔ شهر پیش از انتخابِ کشور بگوید چه لازم دارد. تا
        | دیروز چنین وضعی وجود نداشت چون این خط همیشه یک مکان را از پیش انتخاب
        | می‌کرد — و کامنتِ خودِ Blade هم نوشته بود که جملهٔ راهنما به همین دلیل
        | حذف شد. حالا `?location=` (خالی و صریح) دقیقاً همان وضع را می‌سازد:
        | مرحلهٔ ۱ باز، مرحلهٔ ۲ با حالتِ خالیِ صادق و راهِ بازگشت، و برگه «—».
        | لینکِ «تغییر کشور» روی همین صفحه همین آدرس را می‌سازد، پس شاخه هم
        | رسیدنی است هم تست‌شده — نه یک `if` که هرگز اجرا نمی‌شود.
        |
        | بدونِ پارامتر، همچنان یک مکان از پیش انتخاب می‌شود (وگرنه مرحلهٔ ۳ تا ۵
        | و برگه روی نخستین بازدید خالی می‌مانند) — فقط حالا `$namedFirst`ِ
        | بالا ترجیح دارد، یعنی شهری که نامش را می‌دانیم.
        */
        // ⚠️ `query('location')` این‌جا برای `?location=` مقدارِ **null** می‌دهد،
        // نه رشتهٔ خالی: میان‌افزارِ `ConvertEmptyStringsToNull` پیش از ما رد شده.
        // پس «آمده ولی خالی» را باید از **وجودِ کلید** پرسید، نه از مقدارش —
        // وگرنه این شاخه دقیقاً همان `if`ِ همیشه-غلط می‌شد که قرار بود نباشد.
        $blank = $wanted === ''
            && ($request->query->has('location') || $request->query->has('loc'));

        $code = in_array($wanted, $allCodes, true)
            ? $wanted
            : ($blank ? null : ($namedFirst ?? $openCodes[0] ?? $allCodes[0] ?? null));

        /*
        | 🔴 دو خطِ محصول در یک ویترین قاطی نشوند (گزارشِ کارفرما، شهریور ۱۴۰۵):
        | مشتریِ /gpu بدونِ این جداسازی وسطِ شهرهای VPS می‌افتاد و اسلاگِ GPUاش
        | بی‌صدا به اولین پلنِ VPS می‌غلتید («planMoved»). کشورِ ساختگیِ XX
        | (شبکهٔ توزیع‌شدهٔ GPU) نشانهٔ خطِ محصولِ جداست:
        |   - در حالتِ GPU (مکانِ انتخابی XX است) فقط همان گروه می‌مانَد؛
        |   - در حالتِ عادی گروهِ XX از پیکربند حذف می‌شود — ورودی‌اش صفحهٔ /gpu
        |     است، نه ویترینِ سرورِ مجازی.
        | ⚠️ عمداً بعد از ساختِ $allCodes: کدِ global-gpu همیشه آدرس‌پذیر می‌مانَد.
        */
        $gpuMode = false;
        foreach ($groups as $g) {
            foreach ($g['locations'] as $l) {
                if ((string) $l->code === $code && strtoupper((string) $l->country) === 'XX') {
                    $gpuMode = true;
                }
            }
        }
        $groups = array_values(array_filter($groups,
            fn ($g) => (strtoupper((string) $g['country']) === 'XX') === $gpuMode));

        $location = null;
        foreach ($groups as $g) {
            foreach ($g['locations'] as $l) {
                if ((string) $l->code === $code) {
                    $location = $l;
                }
            }
        }

        // ── پلنِ خواسته‌شده در لینک (صفحات بازاریابی: ?location=…&plan=…) ──
        // زود خوانده می‌شود چون فیلترِ نمایشیِ پایین **نباید** چیزی را حذف کند که
        // یک لینکِ ورودی به آن اشاره دارد.
        $wantedPlan = $request->query('plan', '');
        $wantedPlan = is_string($wantedPlan) ? $wantedPlan : '';

        /** @var Collection<string, CloudPlan> $shelf */
        $shelf = $code ? CloudPlan::shelf($code, storefront: true) : collect();

        // فروختنی‌ها از «فقط گذرا ناموجود»ها جدا می‌شوند: اولی خریدنی است، دومی
        // فقط دیدنی. هیچ‌کدام بی‌صدا غیب نمی‌شود (باگِ صفحات کشور، §۱۰.۵).
        $offers = $shelf->filter(fn (CloudPlan $p) => $p->blockedReason() === null);
        $blocked = $shelf->reject(fn (CloudPlan $p) => $p->blockedReason() === null);

        /*
        | حذفِ پلنِ مغلوب — همان فیلترِ پارتو که صفحهٔ بازاریابی از قبل دارد
        | (`CatalogController`). بی‌آن، صفحهٔ **خرید** آشغالِ بیشتری از بروشور
        | نشان می‌داد: «نصفِ پردازنده، دو برابرِ قیمت» کنارِ گزینهٔ درست.
        |
        | ⚠️ اسلاگی که در لینکِ ورودی آمده هرگز حذف نمی‌شود. یک فیلترِ نمایشی
        | نباید چیزی را که یک لینک به آن اشاره دارد ناپدید کند.
        */
        if ($offers->count() > 1) {
            $keep = $offers->get($wantedPlan);
            $offers = \App\Services\Cloud\CloudDominance::prune($offers->values())->keyBy('slug');

            if ($keep !== null && ! $offers->has($wantedPlan)) {
                $offers = $offers->put($wantedPlan, $keep);
            }

            $offers = $offers->sortBy([['vcpu', 'asc'], ['ram_mb', 'asc'], ['disk_gb', 'asc']]);
        }

        // ── ایمیج‌ها: فهرستِ نمایشیِ یکسان‌شده + نقشهٔ «کدام پلن کدام‌ها را دارد»
        $osCatalog = CloudImage::catalog('os', storefront: true);
        $appCatalog = CloudImage::catalog('app', storefront: true);

        $rowsByKey = CloudImage::query()->usable()->forStorefront()->get()->groupBy('key');

        /*
        | یک پرس‌وجو به‌جای دو تا **و** به‌جای N تا.
        |
        | قبلاً `hourlyMap` برای هر کارت یک `bestForSlug()` می‌زد (یک کوئریِ کاملِ
        | sellable برای هر پلن) در حالی که همان ردیف‌ها همین‌جا در دست بودند.
        | ردیف‌های هم‌اسلاگ یک بار خوانده می‌شوند و سه چیز از آن‌ها درمی‌آید:
        | زیرساخت‌ها (برای تحویل‌شدنیِ ایمیج)، نرخِ ساعتی، و توانِ IP اضافه.
        */
        $sellableRows = CloudPlan::query()->sellable()->forStorefront()
            ->whereIn('slug', $offers->keys()->all())
            ->orderBy('cost_eur_cents')
            ->get()
            ->groupBy('slug');

        $addonSvc = app(CloudAddons::class);
        $manager = app(\App\Services\Cloud\CloudManager::class);
        $offerSelection = new \App\Services\Cloud\CloudOfferSelection;

        $imageReasons = [];
        $availability = app(\App\Services\Cloud\CloudChoiceAvailability::class);
        $imageMap = [];     // slug => ['os' => [key,…], 'app' => [key,…]]
        $priceMap = [];     // slug => cycle => ['cycle','per','first','save']
        $planCards = [];    // دادهٔ نمایشیِ امن (بی‌هیچ ستونِ زیرساخت)
        $hourlyMap = [];    // slug => ['rate','min','existing']
        $addonMap = [];     // slug => bool  (آیا IP اضافه روی این اسلاگ شدنی است)
        $dedicatedGpuQuotes = [];

        $cycles = self::cycles();
        $taxPct = self::taxPercent();
        $customerId = (int) Auth::guard('customer')->id();
        $existingHourlyMinimum = $customerId > 0
            ? app(HourlyStartCredit::class)->existingMinimum($customerId) : 0;

        // A region has many OS images; keep its identical SQL eligibility check
        // within this render, without caching prices or a later order's gates.
        // Index providers once. Disjoint sets can never pass deliverable() and
        // have only the standard, already translated fallback in HTML and JS.
        $providersByImage = [];
        foreach ($rowsByKey as $key => $images) {
            foreach ($images as $image) {
                $providersByImage[$key][(string) $image->provider] = true;
            }
        }
        $genericReason = __('ui.choice_image_unavailable');
        $imageRegions = new \App\Services\Cloud\CloudImageRegionLookup;
        foreach ($offers as $slug => $offer) {
            $rows = $sellableRows->get((string) $slug, collect());
            $slugProviders = $rows->pluck('provider')->unique()->values()->all();

            foreach (['os' => $osCatalog, 'app' => $appCatalog] as $kind => $catalog) {
                $keys = [];

                $providers = array_fill_keys($slugProviders, true);
                foreach ($catalog as $img) {
                    $key = (string) $img->key;
                    if (!array_intersect_key($providers, $providersByImage[$key] ?? [])) { continue; }
                    $candidates = $rowsByKey->get($key);
                    if (self::deliverable($offer, $slugProviders, $candidates, $imageRegions)) {
                        $keys[] = $key;
                    } else {
                        $reason = $availability->imageReason($offer, $candidates, $rows);
                        if ($reason !== $genericReason) { $imageReasons[$slug][$key] = $reason; }
                    }
                }

                $imageMap[$slug][$kind] = $keys;
            }

            // هزینهٔ راه‌اندازیِ یک‌باره (سرورِ اختصاصی) — فقط در «پرداختِ اول».
            // 🔴 عددِ روی دکمه باید با فاکتور یکی باشد، پس setup همین‌جا در
            // first می‌نشیند نه فقط در لحظهٔ صدورِ فاکتور.
            $setupIrt = $offer->setupIrt();

            foreach ($cycles as $cy) {
                $price = self::priceForCycle($offer, $cy);
                if ($price <= 0) {
                    continue;
                }
                $priceMap[$slug][$cy] = [
                    'cycle' => $price,
                    'per' => self::monthlyEquivalent($offer, $cy),
                    'setup' => $setupIrt,
                    'first' => $price + $setupIrt + (int) round(($price + $setupIrt) * $taxPct / 100),
                    'save' => $offer->isRobotGpu() || in_array($offer->provider, ['salad', 'lightnode', 'vpstc'], true) ? 0 : (int) (config('billing.cycles.'.$cy.'.discount_pct') ?? 0),
                ];
            }

            $planCards[] = [
                'slug' => (string) $slug,
                'name' => $offer->storefrontName(),
                // مدلِ کارتِ گرافیک — بی‌این، دو پلنِ GPU با هسته/رم/دیسکِ یکسان
                // دو کارتِ بایت‌به‌بایت یکسان می‌شوند و مشتری «تکراری» می‌بیند
                'gpu' => trim((string) $offer->gpu_model),
                'dedicatedGpu' => $offer->isRobotGpu(),
                'gpuCount' => max(1, (int) $offer->gpu_count),
                'gpuVram' => (int) ((int) $offer->gpu_vram_mb / 1024),
                'vcpu' => (int) $offer->vcpu,
                'ram' => $offer->ramLabel(),
                'disk' => $offer->diskLabel(),
                'traffic' => $offer->trafficLabel(),
                'cpu' => $offer->cpuKindLabel(),
                'cpuKind' => (string) $offer->cpu_kind === 'dedicated' ? 'dedicated' : 'shared',
                // برمتال: فروشِ ساعتی ندارد (ترمِ خرید = ترمِ فروش) و UI باید بداند
                'metal' => $offer->isMetal(),
                /*
                | کلیدهای مرتب‌سازیِ «برگهٔ مقایسه» — عددِ خام و اسکیِ، چون برچسبِ
                | دیداری هرگز قابلِ مرتب‌سازی نیست: `fa_num()` رقم‌ها را فارسی
                | می‌کند و واحدها قاطی‌اند («۵۱۲ MB» کنارِ «۴ GB»).
                |
                | ⚠️ هیچ‌کدام از این‌ها **قیمت** نیست. مرتب‌سازی بر پایهٔ مبلغ در
                | جاوااسکریپت از `D.prices` خوانده می‌شود، پس هیچ عددِ پولی‌ای
                | دو بار در DOM نمی‌نشیند و ادعای «قیمتِ پلنِ ناموجود هیچ‌جا
                | نیست» ساختاری می‌مانَد، نه تصادفی.
                |
                | ⚠️ `trafficGb` فقط وقتی رندر می‌شود که برچسبِ ترافیک در این
                | مکان **یکسان نباشد**. با کلیدِ `cloud_traffic_unlimited` همهٔ
                | برچسب‌ها «نامحدود» می‌شوند و آن‌وقت چاپِ سقفِ واقعی، دو اینچ
                | پایین‌ترِ یک وعدهٔ «نامحدود»، خودش یک دروغ است.
                */
                'ramMb' => (int) $offer->ram_mb,
                'diskGb' => (int) $offer->disk_gb,
                'trafficGb' => (int) $offer->traffic_gb,
            ];

            /*
            | 🔴 نرخِ ساعتی از ردیفی می‌آید که زیرساخت واقعاً **ساعتی
            | می‌فروشدش** — نه از کارتِ ارزان‌ترین.
            |
            | قبلاً `$offer->hourlyIrt()` بود؛ `$offer` ارزان‌ترین ردیفِ اسلاگ
            | است و ممکن است اصلاً ساعتی نداشته باشد. آن‌وقت صفحه نرخی نشان
            | می‌داد («ماهانه÷۷۲۰») که هیچ ردیفی پشتش نبود و سفارش سرِ تحویل
            | رد می‌شد. `rate = 0` یعنی «این اندازه در این مکان ساعتی ندارد» و
            | UI کلیدِ ساعتی را همان‌جا پنهان می‌کند.
            |
            | ⚠️ محدود به همین مکان: `$rows` روی چند مکان پخش است و ردیفِ
            | ساعتیِ شهرِ دیگر مجوزِ فروشِ این شهر نیست — دقیقاً همان ناهم‌خوانی‌ای
            | که `store()` بعداً ردش می‌کرد.
            */
            $hourlyRow = $offerSelection->representative($rows->filter(fn (CloudPlan $p) =>
                CloudLocation::canonicalCode((string) $p->location_code) === (string) $code && $p->supportsHourly()), true);

            if ($hourlyRow && ! app(HourlyHold::class)->fundablePlan($hourlyRow, $hourlyRow->hourlyIrt())) {
                $hourlyRow = null;
            }

            $hourlyMap[(string) $slug] = [
                'rate' => $hourlyRow?->hourlyIrt() ?? 0,
                'min' => $hourlyRow ? $hourlyRow->hourlyStartMinIrt() + $existingHourlyMinimum : 0,
                'existing' => $existingHourlyMinimum,
                'retention' => $hourlyRow && HourlyHold::enabled()
                    ? HourlyHold::fullReserve(app(HourlyHold::class)->rateForPlan($hourlyRow, $hourlyRow->hourlyIrt()), 'suspend') : 0,
            ];

            // ⚠️ به‌ازای **هر اسلاگ**، نه فقط اسلاگِ انتخابی. قبلاً یک بولینِ واحد
            // بود و عوض‌کردنِ پلن، انتخابگرِ IP را روی پلنی جا می‌گذاشت که سرِ
            // ثبتِ سفارش ردش می‌کرد.
            $addonMap[(string) $slug] = ! $offer->isRobotGpu() && $rows->contains(
                fn (CloudPlan $p) => ($p->provider !== 'arvan' || $offer->provider === 'arvan')
                    && $addonSvc->planSupports($p, ['extra_ipv4' => 1], $manager)
            );
            if ($offer->isRobotGpu()) {
                $dedicatedGpuQuotes[(string) $slug] = app(\App\Services\Cloud\RobotGpuSales::class)->offerToken($offer);
            }
        }

        // کارت‌های «هست ولی الان نمی‌شود خرید» — با دلیلِ صادق، بی‌قیمت.
        // ⚠️ `data-uslug` نه `data-slug`: تستِ گروه‌بندی دقیقاً تعدادِ `data-slug`
        // را می‌شمارد و یک ردیفِ ناموجود نباید آن شمارش را به‌هم بزند.
        $blockedCards = $blocked->map(fn (CloudPlan $p) => [
            'slug' => (string) $p->slug,
            'name' => $p->storefrontName(),
            'gpu' => trim((string) $p->gpu_model),
            'vcpu' => (int) $p->vcpu,
            'ram' => $p->ramLabel(),
            'disk' => $p->diskLabel(),
            'traffic' => $p->trafficLabel(),
            'cpu' => $p->cpuKindLabel(),
            'cpuKind' => (string) $p->cpu_kind === 'dedicated' ? 'dedicated' : 'shared',
            'reason' => (string) $p->blockedReason(),
        ])->values()->all();

        // پلنِ پیش‌انتخاب‌شده (لینکِ «خرید» صفحات عمومی: ?location=…&plan=…)
        $selectedSlug = $wantedPlan;
        $planMoved = false;

        if (! isset($imageMap[$selectedSlug])) {
            // ⚠️ جابه‌جاییِ بی‌صدا ممنوع: اگر لینک/انتخابِ قبلی به اسلاگی اشاره دارد
            // که این‌جا نیست، صفحه باید بگوید — نه اینکه چیزِ دیگری را انتخاب کند و
            // مشتری فکر کند خودش اشتباه کرده.
            $planMoved = $selectedSlug !== '' && $planCards !== [];
            $selectedSlug = (string) ($planCards[0]['slug'] ?? '');
        }

        // ⚠️ ایمیجی که برای **هیچ** پلنِ این مکان قابلِ تحویل نیست، حتی پنهان هم
        // به HTML نمی‌رود. اگر فقط با CSS پنهانش می‌کردیم، در سورس دیده می‌شد و
        // بدتر: با یک دستکاریِ ساده قابلِ ارسال بود.
        $union = collect($imageMap);
        // Keep known OS choices visible; eligibility remains in imageMap/order().
        $appCatalog = $appCatalog
            ->whereIn('key', $union->pluck('app')->flatten()->unique()->all())->values();

        return view('account.cloud-store', AccountController::shell('store') + [
            'groups' => $groups,
            // لنگرِ قیمت به‌ازای هر کد — ردیفِ کشور، ردیفِ شهر و عضوِ دیتاسنتر
            // همه از همین می‌خوانند، پس دو «از … تومان»ِ متناقض ممکن نیست.
            'anchors' => $anchors,
            'openCodes' => $openCodes,
            'location' => $location,
            'locCode' => $code,
            'planCards' => $planCards,
            'blockedCards' => $blockedCards,
            'planMoved' => $planMoved,
            // خطِ GPU: فرم ساده‌تر — کلیدِ SSH و IPِ اضافه برای کانتینر بی‌معناست
            'gpuMode' => $gpuMode,
            'selectedSlug' => $selectedSlug,
            'osCatalog' => $osCatalog,
            'appCatalog' => $appCatalog,
            'imageMap' => $imageMap,
            'imageReasons' => $imageReasons,
            'priceMap' => $priceMap,
            'dedicatedGpuQuotes' => $dedicatedGpuQuotes,
            'cycles' => $cycles,
            'cycleLabels' => collect($cycles)->mapWithKeys(fn ($c) => [$c => Service::labelFor($c)])->all(),
            // ماه‌های هر دوره — جاوااسکریپت با همین، بهایِ IP اضافه را به مبلغِ
            // دوره اضافه می‌کند؛ وگرنه دکمه یک عدد نشان می‌دهد و فاکتور عددِ دیگر.
            'cycleMonths' => collect($cycles)->mapWithKeys(fn ($c) => [$c => Service::monthsIn($c)])->all(),
            /*
            | دوره و سیستم‌عاملِ آمده در آدرس هم مثلِ `plan` احترام می‌شوند.
            | چیپِ شهر این سه را روی لینکِ خودش سوار می‌کند، پس عوض‌کردنِ شهر
            | دیگر بی‌صدا انتخاب‌های قبلی را دور نمی‌ریزد (GET است و `old()`
            | خالی است، پس بدونِ این، هر تعویضِ مکان یعنی شروع از صفر).
            */
            'defCycle' => (function () use ($request, $cycles) {
                $q = $request->query('cycle');

                return is_string($q) && in_array($q, $cycles, true) ? $q : self::defaultCycle();
            })(),
            'wantImage' => is_string($request->query('image')) ? (string) $request->query('image') : '',
            'taxPct' => $taxPct,
            'autoLabel' => self::serverLabel(null),

            // ── فروشِ ساعتی ──
            // نرخِ ساعتیِ هر پلن + حداقلِ اعتبارِ شروع (۲۴ ساعت) و موجودیِ فعلیِ
            // مشتری، تا صفحه بتواند پیش از ثبتِ سفارش بگوید اعتبار کافی است یا نه.
            'hourlyMap' => $hourlyMap,
            'creditIrt' => $customerId > 0 ? app(Wallet::class)->availableOf($customerId) : 0,

            // ── افزودنی‌ها ──
            // به‌ازای هر اسلاگ، نه یک بولینِ سراسری: گزینه‌ای که سرِ ثبتِ سفارش رد
            // می‌شود، بدترین نوعِ رابطِ کاربری است.
            'addonMap' => $addonMap,
            'addonOk' => (bool) ($addonMap[$selectedSlug] ?? false),
            'extraIpPrice' => $addonSvc->extraIpMonthlyToman(),
            'maxExtraIp' => CloudAddons::MAX_EXTRA_IP,
            'sshKeys' => $customerId > 0 ? \App\Models\CloudSshKey::where('customer_id', $customerId)
                ->orderByDesc('last_used_at')->orderBy('name')->get() : collect(),
        ]);
    }

    // ═════════════════════════ ثبتِ سفارش ═════════════════════════

    /**
     * سفارش: سرویسِ pending + پیش‌فاکتور، بعد همان مسیرِ پرداختِ موجود.
     *
     * هیچ جریانِ پرداختِ تازه‌ای ساخته نمی‌شود — دقیقاً مثلِ `StoreController`
     * به `account.invoice` می‌رویم تا مشتری با درگاه/اعتبار/واریز پرداخت کند.
     */
    public function order(Request $request): RedirectResponse
    {
        $customer = Auth::guard('customer')->user();

        if ($customer === null) {
            abort(403);
        }

        $community = $request->input('application') === ManagedCommunityCatalog::APPLICATION;
        if ($community) {
            abort_unless(app()->getLocale() === 'fa', 404);
        }
        // The managed template is never an operating system in the general VPS store.
        if ($community !== ($request->input('image') === ManagedCommunityCatalog::IMAGE)) {
            return back()->withErrors(['image' => __('ui.cvb_e_image')]);
        }

        $gpuKey = $community ? '' : (string) $request->input('gpu_request_key', '');
        if (preg_match('/^[A-Za-z0-9]{40}$/D', $gpuKey)
            && ($existing = app(\App\Services\Cloud\GpuCapacityOrders::class)->replay((int) $customer->id, $gpuKey))) {
            return redirect(lroute('account.cloud.show', $existing));
        }

        // محدودیتِ نرخ روی **مشتری** (نه IP): سفارشِ سرور یک عملِ سنگین است و
        // هر ردیفِ pending یک پیش‌فاکتورِ واقعی می‌سازد. IP به‌تنهایی هم کاربرِ
        // موبایل/وای‌فای را بی‌دلیل می‌بندد و هم جلوی سیل را نمی‌گیرد.
        $key = 'cloud-order:'.$customer->id;

        if (RateLimiter::tooManyAttempts($key, 6)) {
            return back()->withInput()->withErrors(
                __('ui.cvb_e_rate', ['sec' => fa_num(RateLimiter::availableIn($key))])
            );
        }

        RateLimiter::hit($key, 60);

        $data = $request->validate([
            'application' => ['nullable', 'string', Rule::in(['n8n', ManagedCommunityCatalog::APPLICATION])],
            'community_request_key' => [Rule::requiredIf($community), 'nullable', 'string', 'regex:/^[A-Za-z0-9]{40}$/D'],
            'quoted_terms' => ['sometimes', 'array:monthly,quarterly,semiannual,yearly'],
            'quoted_terms.*' => ['integer', 'min:1'],
            'quoted_monthly_irt' => ['nullable', 'integer', 'min:0'],
            'location' => ['required', 'string', 'max:32'],
            'plan' => ['required', 'string', 'max:96'],
            'image' => ['required', 'string', 'max:64'],
            'cycle' => ['required', 'string', Rule::in(self::cycles())],
            // نامِ دلخواه: پاک‌سازی می‌شود، پس اعتبارسنجی‌اش سخت‌گیر نیست
            'label' => ['nullable', 'string', 'max:64'],
            // افزودنی‌ها — تعدادِ IP اضافه و کلیدِ SSH
            'extra_ipv4' => ['nullable', 'integer', 'min:0', 'max:'.CloudAddons::MAX_EXTRA_IP],
            'ssh_key_id' => ['nullable', 'integer'],
            'ssh_key_new' => ['nullable', 'string', 'max:6000'],
            'ssh_key_name' => ['nullable', 'string', 'max:60'],
            // فروشِ ساعتی (پیش‌پرداخت از کیفِ پول)
            'billing_mode' => ['nullable', 'string', Rule::in(['cycle', 'hourly'])],
            'on_credit_out' => ['nullable', 'string', Rule::in(['suspend', 'convert', 'terminate'])],
            'quoted_hourly_irt' => ['nullable', 'integer', 'min:0'],
            'gpu_request_key' => ['nullable', 'string', 'regex:/^[A-Za-z0-9]{40}$/D'],
            'robot_gpu_token' => ['nullable', 'string', 'regex:/^[a-f0-9]{64}$/D'],
            'robot_gpu_request_key' => ['nullable', 'string', 'regex:/^[a-f0-9]{40}$/D'],
            'robot_gpu_form' => ['nullable', 'string', 'regex:/^[a-f0-9]{64}$/D'],
            'robot_gpu_country' => ['nullable', 'string', 'regex:/^[A-Z]{2}$/D'],
            'robot_gpu_direct' => ['nullable', 'boolean'],
            'robot_gpu_accept' => ['nullable', 'boolean'],
        ], [], [
            'location' => __('ui.cvb_a_location'), 'plan' => __('ui.cvb_a_plan'),
            'image' => __('ui.cvb_a_image'), 'cycle' => __('ui.cvb_a_cycle'),
            'label' => __('ui.cvb_a_label'), 'extra_ipv4' => __('ui.cvb_a_ip'),
        ]);

        // 🔴 دروازهٔ فروشِ ایران — مکانِ ir-* فقط برای مشتریِ احرازشده
        if (\App\Services\Customer\IranSalesGate::blocks($customer, (string) $data['location'])) {
            return back()->withInput()->withErrors(['location' => \App\Services\Customer\IranSalesGate::message()]);
        }

        $n8n = ($data['application'] ?? null) === 'n8n';
        if (! $community && ! $n8n && ! PersianCloudSales::allowsSelection($data)) {
            return back()->withErrors(['plan' => __('ui.cvb_e_plan')]);
        }
        $n8nCatalog = app(\App\Services\Cloud\ManagedN8nCatalog::class);
        // ── مکان باید همین حالا موجودی داشته باشد ──
        $communityCatalog = app(ManagedCommunityCatalog::class);
        if (! $community) {
            $codes = $n8n ? $n8nCatalog->plans()->pluck('location_code')->unique()->all() : [];
            foreach ($this->locationGroups() as $g) {
                foreach ($g['locations'] as $l) {
                    $codes[] = (string) $l->code;
                }
            }

            if (! in_array($data['location'], $codes, true)) {
                return back()->withInput()->withErrors(['location' => __('ui.cvb_e_loc')]);
            }
        }

        // ── پلن باید در همین مکان قابلِ فروش باشد ──
        // `offers()` خودش sellable و ارزان‌ترین را می‌دهد؛ پس پلنِ غیرفعال،
        // ناموجود، قیمت‌صفر یا مربوط به مکانِ دیگر این‌جا پیدا نمی‌شود.
        $wantsHourly = ($data['billing_mode'] ?? 'cycle') === 'hourly';

        /*
        | 🔴 عرضهٔ ساعتی از **مجموعهٔ ساعتی‌فروش‌ها** انتخاب می‌شود، نه از کلِ
        | فروختنی‌ها.
        |
        | بی‌این، `offers()` ارزان‌ترین ردیفِ اسلاگ را می‌داد — که ممکن است
        | زیرساخت اصلاً ساعتی نفروشدش. آن‌وقت نرخِ نمایش‌داده‌شده مالِ ردیفی
        | بود که سفارش رویش رد می‌شد، و پولِ کیفِ پول قبلِ کشفِ آن کم شده بود.
        */
        if ($community) {
            $offer = $communityCatalog->find($data['plan'], $data['location']);
            if (! $offer || $wantsHourly || ! in_array($data['cycle'], ManagedCommunityCatalog::CYCLES, true)
                || filled($data['ssh_key_id'] ?? null) || filled($data['ssh_key_new'] ?? null)
                || (int) ($data['extra_ipv4'] ?? 0) !== 0 || ! filter_var($customer->email, FILTER_VALIDATE_EMAIL)) {
                return back()->withErrors(['application' => __('customer-flow.chat')]);
            }
        } else {
            $offer = $n8n
                ? $n8nCatalog->find($data['plan'], $data['location'], $wantsHourly)
                : CloudPlan::offers($data['location'], $wantsHourly, storefront: true)->get($data['plan']);
        }
        if ($n8n && (! filter_var($customer->email, FILTER_VALIDATE_EMAIL)
            || filled($data['ssh_key_id'] ?? null) || filled($data['ssh_key_new'] ?? null)
            || (int) ($data['extra_ipv4'] ?? 0) > 0
            || ($offer && $data['image'] !== $n8nCatalog->image($offer)))) {
            return back()->withInput()->withErrors(['application' => __('n8n.order_invalid')]);
        }

        if ($offer === null) {
            // تفکیکِ صادقانه: «این پلن نیست» با «این پلن ساعتی نیست» یکی نیست —
            // دومی راهِ حل دارد (همین پلن، ماهانه) و باید همان را بگوید.
            if ($wantsHourly && CloudPlan::offers($data['location'], storefront: true)->get($data['plan']) !== null) {
                return back()->withInput()->withErrors(['billing_mode' => __('ui.cvb_e_hourly_unsupported')]);
            }

            return back()->withInput()->withErrors(['plan' => __('ui.cvb_e_plan')]);
        }

        // Authorize the selected supplier, even for an alias outside ir-*.
        if ($offer->provider === 'arvan' && ! PersianCloudSales::canBuy($customer)) {
            return back()->withErrors(['location' => __('ui.cvb_e_loc')]);
        }

        // ── ایمیج باید روی همین پلن قابلِ تحویل باشد ──
        // ورودیِ دلخواهِ کاربر هرگز مستقیم به API نمی‌رود؛ فقط کلیدی که خودمان
        // ساخته‌ایم و دستِ‌کم یک زیرساختِ فروشندهٔ همین اسلاگ داردش.
        $allowed = match (true) {
            $community => [ManagedCommunityCatalog::IMAGE],
            $n8n => [$n8nCatalog->image($offer)],
            default => array_merge(self::imageKeysFor($offer, 'os', storefront: true), self::imageKeysFor($offer, 'app', storefront: true)),
        };

        if (! in_array($data['image'], $allowed, true)) {
            return back()->withInput()->withErrors(['image' => __('ui.cvb_e_image')]);
        }

        $dedicatedGpuMeta = null;
        if ($offer->isRobotGpu()) {
            $sales = app(\App\Services\Cloud\RobotGpuSales::class);
            if (! $sales->eligible($customer)) {
                return back()->withInput()->withErrors(['plan' => __('dedicated_gpu.gate_error')]);
            }
            if ($wantsHourly || $data['cycle'] !== 'monthly' || (int) ($data['extra_ipv4'] ?? 0) !== 0 || $n8n) {
                return back()->withInput()->withErrors(['cycle' => __('dedicated_gpu.term_error')]);
            }
            if (! $request->boolean('robot_gpu_accept') || empty($data['robot_gpu_request_key'])
                || ($sales->needsDeclaration($customer) && ! $request->boolean('robot_gpu_direct'))) {
                return back()->withInput()->withErrors(['plan' => __('dedicated_gpu.terms_error')]);
            }
            $buyerTerms = $sales->buyerTerms($customer, $data);
            if (! $buyerTerms) {
                return back()->withInput()->withErrors(['plan' => __('dedicated_gpu.country_error')]);
            }
            if (! hash_equals($sales->offerToken($offer), (string) ($data['robot_gpu_token'] ?? ''))
                || ($liveQuote = $sales->review($offer, (string) $data['image'])) === null) {
                return back()->withInput()->withErrors(['plan' => __('dedicated_gpu.price_changed')]);
            }
            $dedicatedGpuMeta = [
                'contract' => \App\Services\Cloud\RobotGpuCatalog::CONTRACT,
                'terms' => $sales->termsRevision(), 'accepted_at' => now()->toIso8601String(),
                'expiry_mode' => 'terminate', 'request_key' => $data['robot_gpu_request_key'],
                ...$buyerTerms,
                'product_signature' => $sales->productSignature($offer, $liveQuote['image_ref']),
                'monthly_irt' => (int) $offer->price_irt, 'setup_irt' => $offer->setupIrt(),
            ];
        }

        if ($offer->provider === 'lightnode') {
            $review = app(\App\Services\Cloud\LightNodeOrderReview::class)->review($offer, (string) $data['image']);
            if (! $review['ok'] || $review['changed']) {
                return back()->withInput()->withErrors(['plan' => __($review['ok']
                    ? 'ui.cvb_live_price_changed' : 'ui.cvb_live_review_unavailable')]);
            }
            if (filled($data['ssh_key_id'] ?? null) || filled($data['ssh_key_new'] ?? null)) {
                return back()->withInput()->withErrors(['ssh_key_id' => __('ui.cvb_ssh_not_supported')]);
            }
            if ($wantsHourly && isset($data['quoted_hourly_irt'])
                && (int) $data['quoted_hourly_irt'] !== $offer->hourlyIrt()) {
                return back()->withInput()->withErrors(['plan' => __('ui.cvb_live_price_changed')]);
            }
        }

        $image = CloudImage::query()->usable()->forStorefront()->where('key', $data['image'])->first();
        $cycle = (string) $data['cycle'];

        // ── افزودنی‌ها ──
        // ⚠️ تعداد از ورودی می‌آید ولی **قیمت هرگز**؛ قیمت را CloudAddons از
        // تنظیمات و نرخِ روز می‌سازد. عددِ منفی/اعشاری/رشته هم در sanitize
        // کران‌دار می‌شود، وگرنه یک `extra_ipv4 = -3` مبلغِ کل را کم می‌کرد.
        $addonSvc = app(CloudAddons::class);
        $addons = $addonSvc->sanitize(['extra_ipv4' => $data['extra_ipv4'] ?? 0]);

        // اگر افزودنیِ پولی خواسته، باید زیرساختی باشد که بتواند تحویلش دهد —
        // وگرنه پول گرفته‌ایم و وعده‌ای داده‌ایم که انجام نمی‌شود.
        if (! $addonSvc->isEmpty($addons)
            && $addonSvc->bestPlanFor((string) $offer->slug, $addons, app(\App\Services\Cloud\CloudManager::class), $wantsHourly, includeArvan: $offer->provider === 'arvan') === null) {
            return back()->withInput()->withErrors([
                'extra_ipv4' => __('ui.cvb_e_ip'),
            ]);
        }

        // ── کلیدِ SSH ──
        $sshKey = $this->resolveSshKey($customer, $data);

        if ($sshKey instanceof \Illuminate\Http\RedirectResponse) {
            return $sshKey;                        // خطای اعتبارسنجیِ کلید
        }

        // ── مبلغ از دیتابیس، نه از ورودی ──
        $price = self::priceForCycle($offer, $cycle, $addons, $n8n);

        if ($price <= 0) {
            return back()->withInput()->withErrors(['plan' => __('ui.cvb_e_price')]);
        }

        $gpuCapacity = null;
        if ($offer->provider === 'salad') {
            if (empty($data['gpu_request_key'])) {
                return back()->withInput()->withErrors(['plan' => __('ui.gpu_request_refresh')]);
            }
            $gpuCapacity = app(\App\Services\Cloud\SaladClient::class)->capacityFor($offer, true);
            $quote = app(\App\Services\Cloud\SaladClient::class)->purchaseQuote((string) $offer->provider_ref);
            if (! ($quote['ok'] ?? false) && ($gpuCapacity['available'] ?? false) === true) {
                $key = ($quote['reason'] ?? '') === 'capacity' ? 'cvb_gpu_capacity_changed' : 'cvb_gpu_price_unverified';
                return back()->withInput()->withErrors(['plan' => __('ui.'.$key)]);
            }
            $effectiveRate = $wantsHourly ? $offer->hourlyIrt()
                : $price / max(1, Service::monthsIn($cycle)) / \App\Services\Cloud\SaladClient::HOURS_PER_MONTH;
            if (($quote['ok'] ?? false) && ($effectiveRate < $quote['minimum_hourly_irt']
                || ($wantsHourly && isset($data['quoted_hourly_irt'])
                    && (int) $data['quoted_hourly_irt'] !== $offer->hourlyIrt()))) {
                return back()->withInput()->withErrors(['plan' => __('ui.cvb_gpu_price_changed')]);
            }
        }

        $taxPct = self::taxPercent();
        $label = self::serverLabel($data['label'] ?? null);

        $location = CloudLocation::where('code', (string) $offer->location_code)->first();
        $locText = $location
            ? trim($location->flagEmoji().' '.$location->label())
            : (string) $offer->location_code;

        /*
        | متنِ description روی ردیفِ سرویس **ذخیره** می‌شود و بعداً در پنلِ
        | مشتری همان‌طور نمایش داده می‌شود — پس باید همین‌جا به زبانِ خودِ
        | مشتری نوشته شود. (سطرهای فارسیِ سخت‌کدِ قبلی برای مشتریِ en/tr هم
        | فارسی می‌ماندند؛ ردیف‌های قدیمی را مهاجرتِ
        | localize_foreign_customer_service_rows ترجمه می‌کند.)
        */
        $description = implode("\n", array_filter([
            __('ui.svd_specs', [
                'core'    => fa_num((int) $offer->vcpu),
                'ram'     => $offer->ramLabel(),
                'disk'    => $offer->diskLabel(),
                'traffic' => $offer->trafficLabel(),
            ]),
            __('ui.svd_loc', ['loc' => $locText]),
            __('ui.svd_os', ['os' => $community ? 'گفت‌وگوی سرورنت' : ($image?->label ?: $data['image'])]),
            __('ui.svd_srvname', ['name' => $label]),
            ($addons['extra_ipv4'] ?? 0) > 0
                ? __('ui.svd_extra_ip', ['n' => fa_num((int) $addons['extra_ipv4'])])
                : null,
            $sshKey !== null ? __('ui.svd_ssh', ['key' => $sshKey->label()]) : null,
        ]));

        if ($gpuCapacity !== null) {
            // Intent only. The scheduler rechecks capacity, approved price and credit;
            // hourly first payment is deferred until the provider proves readiness.
            $service = app(\App\Services\Cloud\GpuCapacityOrders::class)
                ->register($customer, $offer, $data, $label, $description, $gpuCapacity);
            return redirect(lroute('account.cloud.show', $service))->with('ok', __('ui.gpu_request_registered'));
        }

        // ── مسیرِ ساعتی: پیش‌پرداخت از کیفِ پول، بی‌فاکتور ──
        // 🔴 برمتال ساعتی فروخته نمی‌شود: سرورِ فیزیکی را **ماهانه** می‌خریم و
        // «ترمِ خرید = ترمِ فروش» خطِ قرمزِ ضرر است (درسِ sn-svc-76).
        if ($wantsHourly && $offer->isMetal()) {
            return back()->withInput()->withErrors(['billing_mode' => __('ui.cvb_e_metal_hourly')]);
        }

        if ($wantsHourly) {
            return $this->orderHourly($request, $customer, $offer, $data, $addons, $sshKey, $label, $locText, $description);
        }

        /*
        | 🔴 `$service` باید از تراکنش **برگردد**.
        |
        | قبلاً فقط `$invoice` برمی‌گشت و پایین‌تر `$service` استفاده می‌شد —
        | متغیری که فقط داخلِ closure وجود داشت. نتیجه: «Undefined variable»،
        | بعد `TypeError`، و بعد `catch (\Throwable)` که آن را می‌بلعید. پس
        | **هیچ ردیفِ خریدی در تاریخچهٔ سرویس ثبت نمی‌شد** و صفحهٔ تاریخچه برای
        | هر سرورِ ابری خالی می‌مانْد — با پاسخِ ۲۰۰ و بی‌هیچ خطایی.
        */
        [$service, $invoice, $replayed] = DB::transaction(function () use ($customer, $offer, $data, $cycle, $price, $taxPct, $label, $description, $addons, $sshKey, $dedicatedGpuMeta, $community, $communityCatalog) {
            if ($offer->provider === 'arvan') {
                $this->confirmPersianBuyer(Customer::whereKey($customer->id)->lockForUpdate()->firstOrFail());
            }
            if ($community) {
                Customer::whereKey($customer->id)->lockForUpdate()->firstOrFail();
                if ($previous = $communityCatalog->previousOrder($customer->id, $data, $offer)) {
                    return [$previous, $previous->invoices()->where('kind', 'service')->oldest('id')->firstOrFail(), true];
                }
                $communityCatalog->assertQuote($offer, $data, $price);
            }
            if ($dedicatedGpuMeta !== null) {
                $lockedCustomer = Customer::whereKey($customer->id)->lockForUpdate()->firstOrFail();
                $previous = Service::where('customer_id', $customer->id)
                    ->where('provision_meta->dedicated_gpu->request_key', $dedicatedGpuMeta['request_key'])->first();
                if ($previous !== null) {
                    $invoice = $previous->invoices()->whereKey(data_get($previous->provision_meta, 'dedicated_gpu.invoice_id'))->first();
                    if ($invoice && (int) $previous->cloud_plan_id === (int) $offer->id
                        && $previous->cloud_image_key === $data['image']
                        && data_get($previous->provision_meta, 'dedicated_gpu.eligibility_fingerprint') === $dedicatedGpuMeta['eligibility_fingerprint']
                        && data_get($previous->provision_meta, 'dedicated_gpu.product_signature') === $dedicatedGpuMeta['product_signature']) {
                        return [$previous, $invoice, true];
                    }
                    throw \Illuminate\Validation\ValidationException::withMessages(['plan' => __('dedicated_gpu.price_changed')]);
                }
                $fresh = CloudPlan::whereKey($offer->id)->lockForUpdate()->first();
                $sales = app(\App\Services\Cloud\RobotGpuSales::class);
                $checked = $sales->buyerTerms($lockedCustomer, $data);
                if (! $fresh || $fresh->blockedReason() !== null || ! $checked
                    || array_intersect_key($dedicatedGpuMeta, $checked) !== $checked
                    || ($dedicatedGpuMeta['direct_review'] ?? null) !== ($checked['direct_review'] ?? null)
                    || ! hash_equals($sales->offerToken($fresh), (string) $data['robot_gpu_token'])) {
                    throw \Illuminate\Validation\ValidationException::withMessages(['plan' => __('dedicated_gpu.price_changed')]);
                }
            }
            $service = Service::create([
                'customer_id' => $customer->id,
                'name' => mb_substr($dedicatedGpuMeta !== null ? __('dedicated_gpu.service_name', ['label' => $label])
                    : ($community ? 'گفت‌وگوی سرورنت · '.$label
                    : ((($data['application'] ?? null) === 'n8n' ? 'n8n · ' : '').__('ui.svc_name_vps', ['label' => $label]))), 0, 150),
                'description' => $description,
                'currency_code' => 'IRT',
                'price' => $price,
                'tax_percent' => $taxPct,
                'cycle' => $cycle,
                'status' => 'pending',
                // ⚠️ نه `server_id` می‌دهیم نه `provision_status` — سرورِ ابری پیش
                // از خرید وجود ندارد و صفِ تحویل (`provision:run`) هر ردیفِ
                // `provision_status=pending` را می‌سازد **بی‌آنکه** پرداخت را
                // بسنجد. پس گذاشتنِ «pending» در لحظهٔ سفارش یعنی خریدنِ سرورِ
                // واقعی برای سفارشِ پرداخت‌نشده. صف بعد از پرداخت پر می‌شود.
                'provision_meta' => $dedicatedGpuMeta !== null ? ['dedicated_gpu' => $dedicatedGpuMeta]
                    : $this->applicationMeta($data, $offer),
                'cloud_plan_id' => $offer->id,
                'cloud_image_key' => (string) $data['image'],
                'cloud_ssh_key_id' => $sshKey?->id,
                // فقط **تعداد** ذخیره می‌شود، نه قیمت — تا دو منبعِ حقیقت نداشته
                // باشیم. قیمت همیشه از CloudAddons خوانده می‌شود.
                'cloud_addons' => $addons,
                // نامِ عمومیِ پلن (سفیدبرچسب) — به‌کارِ نمایش و پشتیبانی می‌آید
                'plan' => $offer->storefrontName(),
            ]);

            $invoice = $this->issueOrderInvoice($service, $offer, $label);
            if ($dedicatedGpuMeta !== null) {
                $dedicatedGpuMeta['invoice_id'] = $invoice->id;
                if (($dedicatedGpuMeta['direct_review'] ?? null) === $sales::ACCOUNT_REVISION) {
                    $dedicatedGpuMeta['direct_proof'] = $sales->acceptedAccountProof($lockedCustomer, $service, $dedicatedGpuMeta);
                }
                $service->forceFill(['provision_meta' => ['dedicated_gpu' => $dedicatedGpuMeta]])->save();
            }
            return [$service, $invoice, false];
        });

        if ($replayed) {
            return redirect(lroute('account.invoice', $invoice));
        }

        try {
            ActivityLog::forService($service, 'purchase',
                __('activity.vps_order', [
                    'label' => $label, 'plan' => $offer->storefrontName(),
                    'loc' => $locText, 'cycle' => Service::labelFor($cycle),
                ]), 'customer', $request);
        } catch (\Throwable $e) {
            // ⚠️ لاگ نباید سفارش را بشکند — ولی **بی‌صدا هم نباید بمیرد**.
            //    همین catchِ خالی بود که باگِ بالا را پنهان نگه داشت.
            \App\Support\ErrorTracker::note('cloud', $e, ['area' => 'order-activity-log']);
        }

        // رویدادِ قیف (ممیزی ۶/شورا — رشد): مسیرِ ابری هم «سفارش ثبت شد» را می‌شمارد، وگرنه
        // قیفِ ابری در checkout_click قطع می‌شد. sid/ref از تحویلِ امضاشده اگر بوده.
        $ho = (array) session('order_handoff', []);
        Funnel::log('order_placed', ['sku' => 'cloud-'.$offer->id, 'cycle' => $cycle, 'sid' => $ho['sid'] ?? '', 'ref' => $ho['ref'] ?? '', 'handoff_cycle' => $ho['cycle'] ?? '', 'line' => 'cloud']);

        /*
        | 🔴 مشتری هم باید خبردار شود.
        |
        | قبلاً فقط `AdminNotifier` صدا زده می‌شد: مشتری یک سرورِ مجازی سفارش
        | می‌داد و **هیچ رسیدی** نمی‌گرفت — نه پیامک، نه بله، نه ایمیل. تنها
        | نشانهٔ سفارش، پیامِ فلشِ صفحه بود که با یک رفرش می‌رفت.
        |
        | ⚠️ و کاتالوگ ادعا می‌کرد `service_ordered` و `invoice` «وصل»اند، چون
        | تستِ پوشش فراخوانِ **مسیرِ هاستِ اشتراکی** را پیدا می‌کرد. یعنی یک
        | رویدادِ وصل می‌تواند روی یکی از دو مسیرِ خرید مرده باشد و هیچ تستی
        | نفهمد — «وصل بودن» به‌ازای هر مسیر معنا دارد، نه یک بار برای همیشه.
        |
        | `Notifier::fire()` هر دو طرف را می‌گیرد، پس دیگر لازم نیست هر مسیر
        | جداگانه یادش باشد مدیر را هم خبر کند.
        */
        $amountText = fa_num(number_format((int) $invoice->total)).' تومان';

        try {
            $notifier = app(\App\Services\Notify\Notifier::class);

            // ⚠️ حتی برای مدیر هم نامِ زیرساخت نمی‌رود — فقط نامِ عمومیِ پلن
            $notifier->fire('service_ordered', $customer, [
                'service' => $offer->storefrontName(),
                'amount'  => $amountText,
            ], 'سفارشِ «'.$offer->storefrontName().'» ثبت شد. با پرداختِ پیش‌فاکتور، سرور خودکار تحویل می‌شود.',
                [
                    'مکان' => $locText,
                    'سیستم‌عامل' => (string) $data['image'],
                    'دوره' => Service::labelFor($cycle),
                ], url('/admin/customers/'.$customer->id), '🖥️');

            $notifier->fire('invoice', $customer, [
                'number' => (string) $invoice->number,
                'amount' => $amountText,
                'link'   => lroute('account.invoice', $invoice),
            ], 'پیش‌فاکتور '.$invoice->number.' به مبلغ '.$amountText.' صادر شد.');
        } catch (\Throwable $e) {
            // اعلان نباید سفارش را بشکند — ولی سکوت هم نباید بکند
            \App\Support\ErrorTracker::note('notify', $e, ['area' => 'cloud-order']);
        }

        return redirect(lroute('account.invoice', $invoice))
            ->with('ok', __('ui.cvb_ok_ordered'));
    }

    private function applicationMeta(array $data, CloudPlan $plan): ?array
    {
        return match ($data['application'] ?? null) {
            ManagedCommunityCatalog::APPLICATION => [
                'application' => ManagedCommunityCatalog::APPLICATION,
                'community_request_key' => $data['community_request_key'],
            ],
            'n8n' => ['application' => 'n8n', 'n8n_price_basis' => 'catalog_plus_20',
                'n8n_source_plan_id' => app(\App\Services\Cloud\ManagedN8nCatalog::class)->source($plan)?->id],
            default => null,
        };
    }

    /**
     * سفارشِ **ساعتی** — پیش‌پرداخت از کیفِ پول، بی‌فاکتور.
     *
     * قاعده (تأییدِ کارفرما): حداقلِ **`CloudPlan::HOURLY_START_MIN_HOURS` ساعت**
     * اعتبار برای شروع (امروز ۲۴)، ولی **بدونِ حداقلِ مصرف** — ساعتِ اول همین‌جا
     * کسر می‌شود؛ بقیه را کرونِ `cloud:meter` هر ساعت کم می‌کند و مشتری هر وقت
     * خواست لغو می‌کند (اعتبارِ مانده می‌مانَد).
     *
     * ⚠️ عددِ کف را این‌جا **دوباره حساب نکن**. تا مرداد ۱۴۰۵ همین‌جا یک
     * `$hourly * 24`ِ سخت‌کد بود که تنها چیزی بود که واقعاً خرید را می‌بست، در
     * حالی که صفحهٔ فروشگاه عددِ `CloudPlan::hourlyStartMinIrt()` را نشان می‌داد.
     * دو منبع یعنی دیر یا زود صفحه یک عدد بگوید و تسویه عددِ دیگری بخواهد.
     */
    private function orderHourly(Request $request, Customer $customer, CloudPlan $offer, array $data, array $addons, $sshKey, string $label, string $locText, string $description): RedirectResponse
    {
        $community = ($data['application'] ?? null) === ManagedCommunityCatalog::APPLICATION;
        $n8n = ($data['application'] ?? null) === 'n8n';
        $n8nCatalog = app(\App\Services\Cloud\ManagedN8nCatalog::class);
        $hourly = $n8n ? $n8nCatalog->hourly($offer) : $offer->hourlyIrt();
        $hourlyEur = $n8n ? $n8nCatalog->hourlyEur($offer) : $offer->hourlyEurCents();

        if ($hourly <= 0 || ! app(HourlyHold::class)->fundablePlan($offer, $hourly)) {
            return back()->withInput()->withErrors(['plan' => __('ui.cvb_e_hourly_price')]);
        }

        // افزودنیِ پولی روی ساعتی فعلاً پشتیبانی نمی‌شود (قیمتش ماهانه است)
        if (! app(CloudAddons::class)->isEmpty($addons)) {
            return back()->withInput()->withErrors(['extra_ipv4' => __('ui.cvb_e_hourly_ip')]);
        }

        $onCreditOut = in_array($data['on_credit_out'] ?? 'suspend', ['suspend', 'convert', 'terminate'], true)
            ? (string) ($data['on_credit_out'] ?? 'suspend') : 'suspend';

        // قیمتِ ماهانه را به‌عنوان مرجعِ «تبدیل به ماهانه» ذخیره می‌کنیم
        $monthly = self::priceForCycle($offer, 'monthly', [], $n8n);

        $credit = app(HourlyStartCredit::class);
        $wallet = app(Wallet::class);
        $minStart = 0;
        $balance = 0;

        try {
            $service = DB::transaction(function () use ($customer, $offer, $data, $sshKey, $label, $description, $hourly, $hourlyEur, $monthly, $onCreditOut, $credit, $wallet, $community, &$minStart, &$balance) {
                /*
                | 🔴 قفلِ مشتری **اول** — ترتیبِ سراسریِ قفل (مشتری ← سرویس ←
                | دفتر). حداقلِ ۲۴ ساعت و اعتبارِ در دسترس را زیر همان قفل دوباره
                | می‌خوانیم تا دو سفارشِ هم‌زمان از یک موجودی عبور نکنند.
                */
                $lockedCustomer = Customer::whereKey($customer->id)->lockForUpdate()->firstOrFail();
                if ($offer->provider === 'arvan') {
                    $this->confirmPersianBuyer($lockedCustomer);
                }
                if ($community) {
                    $catalog = app(ManagedCommunityCatalog::class);
                    if ($previous = $catalog->previousOrder($customer->id, $data, $offer)) {
                        return $previous;
                    }
                    $catalog->assertQuote($offer, $data, $hourly);
                }
                $minStart = $credit->minimum($customer->id, $hourly, null, $offer->hourlyStartHours()) + (HourlyHold::enabled()
                    ? HourlyHold::fullReserve(app(HourlyHold::class)->rateForPlan($offer, $hourly), $onCreditOut) : 0);
                $balance = $wallet->availableOf($customer->id);
                if ($balance < $minStart) {
                    return null;
                }

                $service = Service::create([
                    'customer_id'      => $customer->id,
                    'name'             => mb_substr($community ? 'گفت‌وگوی سرورنت ساعتی · '.$label
                        : ((($data['application'] ?? null) === 'n8n' ? 'n8n · ' : '').__('ui.svc_name_vps_hourly', ['label' => $label])), 0, 150),
                    'description'      => $description,
                    'currency_code'    => 'IRT',
                    'price'            => $monthly,        // مرجعِ تبدیل به ماهانه
                    'tax_percent'      => 0,
                    'cycle'            => 'monthly',
                    'billing_mode'     => 'hourly',
                    'hourly_rate_irt'  => $hourly,
                    'hourly_rate_eur'  => $hourlyEur,
                    'on_credit_out'    => $onCreditOut,
                    'last_metered_at'  => now(),           // ساعتِ اول همین حالا پرداخت شد
                    // پرداخت‌شده از اعتبار → مستقیم به صفِ تحویل (مثلِ سرویسِ پرداخت‌شده)
                    'status'           => 'awaiting_provision',
                    'provision_status' => 'pending',
                    'activated_at'     => now(),
                    'provision_meta' => $this->applicationMeta($data, $offer),
                    'cloud_plan_id'    => $offer->id,
                    'cloud_image_key'  => (string) $data['image'],
                    'cloud_ssh_key_id' => $sshKey?->id,
                    'cloud_addons'     => [],
                    'plan'             => $offer->storefrontName(),
                ]);

                // Protect paid standby before the first debit, not at a later meter tick.
                app(HourlyHold::class)->syncRunning($service);

                /*
                | کسرِ ساعتِ اول از کیفِ پول (پرداختِ لحظهٔ خرید).
                |
                | 🔴 **کلیدِ منبع باید `Service` باشد، نه `Customer`.** مسیرِ لغوِ
                | سفارشِ تحویل‌نشده (`Account\ServiceController::cancel()`) مبلغِ
                | بازگشتی را با
                | `CreditEntry::where('source_type', Service::class)->where('source_id', $id)`
                | جمع می‌زند؛ تا مرداد ۱۴۰۵ همین ردیف با کلیدِ `Customer` نوشته
                | می‌شد، پس **تنها چیزی بود که مشتری روی سرورِ هرگز-تحویل‌نشده
                | پس نمی‌گرفت**. سرویس عمداً اول ساخته می‌شود تا شناسه‌اش موجود باشد؛
                | هر دو در یک تراکنش‌اند، پس نیمه‌کاره نمی‌مانَد.
                |
                | 🔴 M3-correct: کسر از Wallet (گاردِ رزروآگاهِ «در دسترس»)؛
                | اگر رزروِ هم‌زمانِ AI وجهِ ساعتی را قفل کرده باشد، استثنای
                | Wallet کلِ تراکنش و ساخت سرویس را برمی‌گرداند.
                */
                $firstHour = app(\App\Services\Birthday\BirthdayHourly::class)->rates($service, now(), 1, $hourly)[0];
                $birthdayNote = $firstHour < $hourly ? ' — '.__('birthday.usage_discount', ['amount' => invoice_money($hourly - $firstHour, 'IRT')]) : '';
                $wallet->debit(
                    $customer->id, 'IRT', $firstHour,
                    'cloud_hourly', $service,
                    'ساعتِ اولِ سرورِ ساعتی — '.$offer->storefrontName().$birthdayNote
                );

                return $service;
            });
        } catch (WalletException) {
            $service = null;
            $minStart = $credit->minimum($customer->id, $hourly, null, $offer->hourlyStartHours()) + (HourlyHold::enabled()
                    ? HourlyHold::fullReserve(app(HourlyHold::class)->rateForPlan($offer, $hourly), $onCreditOut) : 0);
            $balance = $wallet->availableOf($customer->id);
        }

        if ($service === null) {
            $message = $credit->existingRate($customer->id) > 0
                ? 'ui.cvb_e_hourly_credit_combined' : 'ui.cvb_e_hourly_credit';
            return back()->withInput()->withErrors(['billing_mode' => __($message, [
                'hours' => fa_num($offer->hourlyStartHours()),
                'min'   => cloud_price($minStart),
                'bal'   => cloud_price($balance),
            ])]);
        }

        if ($community && ! $service->wasRecentlyCreated) {
            return redirect(lroute('account.cloud.show', $service));
        }

        try {
            ActivityLog::forService($service, 'purchase',
                __('ui.act_hourly_order', [
                    'label' => $label,
                    'loc'   => $locText,
                    'rate'  => invoice_money($hourly),
                ]), 'customer', $request);
        } catch (\Throwable) {
        }

        $ho = (array) session('order_handoff', []);
        Funnel::log('order_placed', ['sku' => 'cloud-'.$offer->id, 'cycle' => 'hourly', 'sid' => $ho['sid'] ?? '', 'ref' => $ho['ref'] ?? '', 'handoff_cycle' => $ho['cycle'] ?? '', 'line' => 'cloud']);

        try {
            app(AdminNotifier::class)->event('سفارشِ سرورِ مجازیِ ساعتی (پرداخت‌شده از اعتبار)', [
                'مشتری' => $customer->displayName().' ('.$customer->code.')',
                'پلن'   => $offer->storefrontName(),
                'مکان'  => $locText,
                'نرخ'   => fa_num(number_format($hourly)).' تومان/ساعت',
            ], null, '⏱️', [[
                ['text' => '👤 پروفایلِ مشتری', 'data' => \App\Services\Bale\Admin\AdminBaleRouter::CB_PREFIX.'c:'.$customer->id],
            ]]);
        } catch (\Throwable) {
        }

        return redirect(lroute('account.services'))->with('ok', __('ui.cvb_ok_hourly'));
    }

    /**
     * نامِ سرور: حروف/رقم/خط تیره. اگر کاربر چیزی نداد، خودکار.
     *
     * نامِ میزبان باید با حرف شروع شود، پس هر نامی که با رقم/خط تیره شروع شود
     * پیشوندِ `vps-` می‌گیرد. (نامِ واقعیِ سرور نزدِ زیرساخت `sn-svc-{id}` است و
     * قطعی می‌مانَد — بنیانِ idempotency تحویل — پس این نام برچسبِ خودِ ماست.)
     */
    public static function serverLabel(?string $raw): string
    {
        $s = strtolower(trim((string) $raw));
        $s = (string) preg_replace('/[^a-z0-9-]+/', '-', $s);
        $s = trim((string) preg_replace('/-{2,}/', '-', $s), '-');
        $s = trim(substr($s, 0, self::LABEL_MAX), '-');

        if ($s === '') {
            return 'vps-'.strtolower(Str::random(6));
        }

        if (preg_match('/^[a-z]/', $s) !== 1) {
            $s = trim(substr('vps-'.$s, 0, self::LABEL_MAX), '-');
        }

        return $s;
    }

    /**
     * پیش‌فاکتورِ اولین دوره.
     *
     * سرورِ مجازی هزینهٔ راه‌اندازی ندارد (ساختش خودکار است)، پس یک سطر بس است.
     * الگو دقیقاً همان `StoreController::issueOrderInvoice` است تا صفحهٔ فاکتور،
     * پرینت A4، پرداخت و `PaymentService` هیچ حالتِ تازه‌ای نبینند.
     */
    public function issueOrderInvoice(Service $service, CloudPlan $offer, string $label): Invoice
    {
        $unitPrice = (int) $service->price;

        /*
        | هزینهٔ راه‌اندازیِ یک‌باره — فقط در همین فاکتورِ اول.
        |
        | 🔴 عمداً روی `services.price` نمی‌نشیند: آن عدد همان است که
        | `services:renew-due` تا ابد هر دوره صورت‌حساب می‌کند؛ اگر setup
        | تویش برود، مشتری هر تمدید دوباره هزینهٔ نصب می‌دهد.
        */
        $setup = $offer->setupIrt();
        $subtotal = $unitPrice + $setup;
        $tax = (int) round($subtotal * $service->tax_percent / 100);

        $invoice = Invoice::create([
            'customer_id' => $service->customer_id,
            'service_id' => $service->id,
            'kind' => 'service',
            'currency_code' => $service->currency_code,
            'subtotal' => $subtotal,
            'tax' => $tax,
            'total' => $subtotal + $tax,
            'paid' => 0,
            'status' => 'unpaid',
            'issued_at' => now(),
            'note' => (ManagedCommunityCatalog::handles($service) || \App\Services\Cloud\ManagedN8nCatalog::handles($service) || \App\Services\Cloud\RobotGpuSales::handles($service)) ? $service->name
                : __('ui.svc_name_vps', ['label' => $offer->storefrontName()]),
        ]);

        $unitTax = (int) round($unitPrice * $service->tax_percent / 100);

        InvoiceItem::create(app(\App\Services\Marketing\InvoiceContext::class)->attributes($service, 'purchase', cloud: $offer) + [
            'invoice_id' => $invoice->id,
            'title' => ((ManagedCommunityCatalog::handles($service) || \App\Services\Cloud\ManagedN8nCatalog::handles($service) || \App\Services\Cloud\RobotGpuSales::handles($service)) ? $service->name
                : __('ui.svc_name_vps', ['label' => $offer->storefrontName()])).' ('.$service->cycleLabel().')',
            'description' => $label,
            'quantity' => 1,
            'unit_price' => $unitPrice,
            'line_total' => $unitPrice,
            'tax_rate_bp' => (int) $service->tax_percent * 100,
            'tax_amount' => $unitTax,
        ]);

        if ($setup > 0) {
            InvoiceItem::create([
                'invoice_id' => $invoice->id,
                'title' => __('ui.cvb_setup_line'),
                'description' => $offer->storefrontName(),
                'quantity' => 1,
                'unit_price' => $setup,
                'line_total' => $setup,
                'tax_rate_bp' => (int) $service->tax_percent * 100,
                'tax_amount' => $tax - $unitTax,
            ]);
        }

        return $invoice;
    }
}
