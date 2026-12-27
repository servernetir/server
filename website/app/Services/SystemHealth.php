<?php

namespace App\Services;

use App\Models\CloudPlan;
use App\Models\Domain;
use App\Models\Post;
use App\Models\Service;
use App\Models\Setting;
use App\Services\Billing\BillingRunMonitor;
use App\Services\Cloud\CloudDeliveryWatch;
use App\Services\Cloud\CloudManager;
use App\Services\Domain\OpenProviderClient;
use App\Services\Mail\MailboxSync;
use App\Support\ErrorTracker;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

/**
 * سلامتِ سامانه — یک جا که می‌گوید «همه‌چیز درست است» یا **دقیقاً** چه چیزی نیست.
 *
 * ═══ چرا این لازم شد ═══
 *
 * ردیابِ خطا نشان داد امروز ۱۳ بار `Connection refused` روی MariaDB خورده‌ایم.
 * هرکدام یک دقیقهٔ کرونِ مرده است — و کرون همان چیزی است که سرور تحویل می‌دهد،
 * دامنه ثبت می‌کند و فاکتورِ تمدید می‌فرستد. هیچ‌کس خبردار نشد.
 *
 * الگوی تکرارشوندهٔ این پروژه همین است: کاری که باید خودکار انجام شود، بی‌صدا
 * انجام **نمی‌شود** و ماه‌ها بعد از روی شکایتِ مشتری کشف می‌شود. این کلاس آن
 * سکوت را می‌شکند.
 *
 * ⚠️ هیچ چکی این‌جا استثنا پرتاب نمی‌کند: صفحهٔ سلامت باید دقیقاً وقتی کار کند
 * که چیزی خراب است.
 */
class SystemHealth
{
    /** اگر کرون بیش از این دقیقه ساکت باشد، یعنی نمی‌دود */
    public const CRON_SILENT_MINUTES = 10;

    /** فایلِ ضربان — عمداً **فایل** است نه کش */
    public const HEARTBEAT = 'cron-heartbeat';

    /**
     * بیش از این دقیقه در صف = گیر کرده.
     *
     * ⚠️ از قفلِ کهنهٔ ۱۵ دقیقه‌ای بزرگ‌تر است تا تلاشِ دوبارهٔ عادی هشدار نسازد:
     * پایشگری که برای کارِ سالم زنگ بزند، از دومین هفته نادیده گرفته می‌شود.
     */
    public const STUCK_MINUTES = 30;

    /**
     * چند ردیف در متنِ هشدار نام برده شود.
     *
     * ⚠️ سقف لازم است: این متن به بله و ایمیل هم می‌رود و فهرستِ سی‌تایی
     * خوانده نمی‌شود. مازاد با «و N مورد دیگر» می‌آید تا چیزی بی‌صدا پنهان نشود.
     */
    public const NAME_LIMIT = 5;

    /**
     * @return array<int,array{key:string,ok:bool,level:string,title:string,detail:string}>
     */
    public function checks(): array
    {
        $probes = [
            ['cron', 'زمان‌بند', 'cron'],
            ['db', 'دیتابیس', 'database'],
            ['disk_pressure', 'فضای دیسک', 'diskPressure'],
            ['file_cache_prune', 'پاک‌سازی کش فایل', 'fileCacheMaintenance'],
            ['site_gate', 'دروازهٔ انتشار شبانه', 'siteGateMaintenance'],
            ['fx_refresh', 'تازگی نرخ ارز', 'fxFreshness'],
            ['domain_catalogue', 'تازگی قیمت دامنه', 'domainCatalogueFreshness'],
            ['domains', 'صفِ دامنه', 'stuckDomains'],
            ['domains_expiry', 'انقضای دامنه', 'expiringDomains'],
            ['domain_margin', 'حاشیهٔ سودِ دامنه', 'domainMargin'],
            ['domain_balance', 'موجودیِ رجیسترار', 'registrarBalance'],
            ['services', 'صفِ تحویل', 'stuckServices'],
            ['manual_lifecycle', 'کارِ دستیِ چرخهٔ عمر', 'manualLifecycle'],
            ['unbilled', 'سررسیدِ سرویس‌ها', 'unbilledServices'],
            ['billing_jobs', 'اجرای تمدید و تعلیق', 'billingJobs'],
            ['cloud_delivery', 'تحویلِ سرورِ ابری', 'undeliveredCloud'],
            ['aeza_control', 'کنترل Aeza', 'aezaControlContract'],
            ['arvan_private_monitor', 'پایش خصوصی آروان', 'arvanPrivateMonitor'],
            ['cloud_suspension_watch', 'تطبیق روشن‌بودن و تمدید زیرساخت', 'cloudSuspensionWatch'],
            ['vpstc_pending_stop', 'تطبیق توقف VPS.TC', 'vpsTcPendingStop'],
            ['provider_invoice_window', 'فاصلهٔ انقضای زیرساخت و مهلت پرداخت', 'providerInvoiceWindow'],
            ['provider_lifecycle', 'تطبیق وضعیت و سررسید زیرساخت', 'providerLifecycle'],
            ['cloud_release', 'آزادسازیِ سرور', 'cloudRelease'],
            ['cloud_release_untracked', 'حذف‌های خارج از صف', 'untrackedCloudRelease'],
            ['infrastructure_audit', 'پایش منابع زیرساخت', 'infrastructureAudit'],
            ['catalogue_price', 'قیمتِ کاتالوگ', 'unsellableCatalogue'],
            ['catalogue_quarantine', 'پلن‌های قرنطینه‌شده', 'catalogueQuarantine'],
            ['gpu_sales', 'فروش GPU', 'gpuSales'],
            ['catalogue_refresh', 'همگام‌سازی درخواستی کاتالوگ', 'catalogueRefresh'],
            ['mailboxes', 'صندوق‌های ایمیل', 'mailboxes'],
            ['content', 'صف محتوا', 'contentQueue'],
            ['errors', 'خطاها', 'recentErrors'],
        ];

        $checks = [];
        foreach ($probes as [$key, $title, $method]) {
            try {
                $checks[] = $this->{$method}();
            } catch (\Throwable $e) {
                // خرابیِ یک وابستگی نباید خودِ ردیاب یا بقیهٔ بررسی‌ها را متوقف کند.
                // ناتوانی در بررسی هم سالم نیست؛ با همان کلید، صریحاً قرمز می‌ماند.
                $checks[] = $this->row($key, false, 'fail', $title,
                    'بررسی انجام نشد: '.mb_substr($e->getMessage(), 0, 120));
            }
        }

        return $checks;
    }

    private function diskPressure(): array
    {
        $pressure = app(DiskPressure::class)->inspect();
        if ($pressure['level'] === 'unknown') {
            return $this->row('disk_pressure', false, 'fail', 'فضای دیسک', 'فضای واقعی فایل‌سیستم کش قابل اندازه‌گیری نیست.');
        }

        $detail = number_format($pressure['used_pct'], 1).'% استفاده؛ '.number_format($pressure['free_bytes'] / 1073741824, 1).' GiB فضای آزاد.';
        $level = match ($pressure['level']) {
            'critical' => 'fail',
            'warn' => 'warn',
            default => 'ok',
        };

        return $this->row('disk_pressure', $level === 'ok', $level, 'فضای دیسک', $detail);
    }

    private function fileCacheMaintenance(): array
    {
        return $this->maintenanceJob('file_cache_prune', 'پاک‌سازی کش فایل');
    }

    private function siteGateMaintenance(): array
    {
        return $this->maintenanceJob('site_gate', 'دروازهٔ انتشار شبانه');
    }

    private function fxFreshness(): array
    {
        $title = 'تازگی نرخ ارز';
        if (! config('services.exchange.enabled', true)) return $this->row('fx_refresh', true, 'ok', $title, 'به‌روزرسانی خودکار نرخ ارز غیرفعال است.');

        $receipt = $this->maintenanceJob('fx_refresh', $title);
        $now = now()->timestamp;
        $warn = (int) config('operations_health.jobs.fx_refresh.warn_age', 480) * 60;
        $fail = (int) config('operations_health.jobs.fx_refresh.fail_age', 720) * 60;
        $missing = [];
        $stale = [];
        $critical = [];
        foreach (array_keys(ExchangeRate::SOURCE_ITEMS) as $currency) {
            // The reader validates provenance and reads only cached/durable rates.
            $row = app(ExchangeRate::class)->current($currency);
            try {
                $at = isset($row['at']) ? Carbon::parse($row['at'])->timestamp : null;
            } catch (\Throwable) {
                $at = null;
            }
            if ($at === null || $at > $now + 300) {
                $missing[] = $currency;
                if ($currency !== 'TRY') $critical[] = $currency;
            } elseif ($now - $at > $fail) {
                $critical[] = $currency;
                $stale[] = $currency;
            } elseif ($now - $at > $warn) {
                $stale[] = $currency;
            }
        }
        if ($missing !== [] || $stale !== []) {
            $detail = $receipt['detail'];
            if ($missing !== []) $detail .= ' نرخ معتبر موجود نیست: '.implode('، ', $missing).'.';
            if ($stale !== []) $detail .= ' نرخ کهنه: '.implode('، ', $stale).'.';
            $level = $receipt['level'] === 'fail' || $critical !== [] ? 'fail' : 'warn';

            return $this->row('fx_refresh', false, $level, $title, $detail);
        }

        return $receipt;
    }

    private function domainCatalogueFreshness(): array
    {
        $title = 'تازگی قیمت دامنه';
        if (! config('services.exchange.enabled', true)) return $this->row('domain_catalogue', true, 'ok', $title, 'همگام‌سازی زمان‌بندی‌شده نرخ و دامنه غیرفعال است.');

        $receipt = $this->maintenanceJob('domain_catalogue', $title);
        $state = app(MaintenanceReceipt::class)->read('domain_catalogue');
        if ($state !== null && $state['status'] === 'success') {
            $multi = app(\App\Services\Domain\DomainProcurement::class)->enabled();
            $path = $multi ? \App\Services\Domain\DomainSupplierCatalogue::PATH : \App\Services\Domain\TldPriceBook::SNAPSHOT_PATH;
            // Avoid decoding/repricing a large catalogue in the watchdog.
            if (! \Illuminate\Support\Facades\Storage::disk('local')->exists($path)) {
                return $this->row('domain_catalogue', false, 'fail', $title, 'رسید قبلی موجود است اما فایل قیمت منتشرشده پیدا نشد.');
            }
            $excluded = (int) ($state['metrics']['excluded_accounts'] ?? 0);
            $count = (int) ($state['metrics']['count'] ?? 0);
            if ($excluded > 0 || $count === 0) {
                return $this->row('domain_catalogue', false, $count === 0 || $receipt['level'] === 'fail' ? 'fail' : 'warn', $title,
                    $receipt['detail'].' شمار پسوندهای قابل فروش: '.fa_num($count).'؛ حساب‌های تأمین‌کننده حذف‌شده از همگام‌سازی: '.fa_num($excluded).'.');
            }
        }

        return $receipt;
    }

    private function maintenanceJob(string $job, string $title): array
    {
        $state = app(MaintenanceReceipt::class)->read($job);
        // A new deployment has no historical evidence. Warn explicitly until
        // a real run records its result; never forge a first success.
        if ($state === null) return $this->row($job, false, 'warn', $title, 'هنوز نتیجهٔ معتبر این کار پس از فعال‌سازی پایش ثبت نشده است.');

        $now = now()->timestamp;
        $started = $state['started_at'];
        $success = $state['last_success_at'];
        if ($started > $now + 300 || ($success !== null && $success > $now + 300)
            || ($state['finished_at'] !== null && $state['finished_at'] > $now + 300)) {
            return $this->row($job, false, 'fail', $title, 'زمان رسید اجرای کار معتبر نیست؛ ساعت سامانه را بررسی کنید.');
        }
        $age = $success === null ? null : max(0, (int) floor(($now - $success) / 60));
        $detail = $age === null ? 'هیچ اجرای موفقی ثبت نشده.' : 'آخرین موفقیت '.fa_num($age).' دقیقه پیش.';
        $warnAge = (int) config('operations_health.jobs.'.$job.'.warn_age', 480);
        $failAge = (int) config('operations_health.jobs.'.$job.'.fail_age', 720);
        $runLimit = (int) config('operations_health.jobs.'.$job.'.run_limit', 60);
        $level = $age === null || $age > $warnAge ? 'warn' : 'ok';
        if ($age !== null && $age > $failAge) $level = 'fail';
        if ($state['status'] === 'running') {
            $running = max(0, (int) floor(($now - $started) / 60));
            $detail .= ' آخرین اجرا پس از '.fa_num($running).' دقیقه هنوز پایان نیافته.';
            if ($running > $runLimit || ($age === null && $running > $warnAge)) $level = 'fail';
        } elseif ($state['status'] === 'failed') {
            $detail .= ' آخرین اجرا ناموفق بود.';
            if ($level !== 'fail') $level = $job === 'site_gate' || $age === null ? 'fail' : 'warn';
        }
        $peak = (int) ($state['metrics']['peak_memory_bytes'] ?? 0);
        $limit = (int) ($state['metrics']['memory_limit_bytes'] ?? 0);
        if ($limit > 0 && $peak >= 0.85 * $limit) {
            $detail .= ' اوج حافظه: '.number_format(100 * $peak / $limit, 1).'% سقف پردازش.';
            if ($level === 'ok') $level = 'warn';
        }

        return $this->row($job, $level === 'ok', $level, $title, $detail);
    }

    private function catalogueQuarantine(): array
    {
        $title = 'پلن‌های قرنطینه‌شده';
        $result = app(\App\Services\Cloud\CatalogueQuarantineHealth::class)->snapshot();
        if ($result === []) return $this->row('catalogue_quarantine', true, 'ok', $title, 'قرنطینهٔ جزئی در کاتالوگ فعال ثبت نشده است.');

        $groups = [];
        foreach ($result as $provider => $counts) {
            $groups[] = $provider.': '.fa_num($counts['quarantined']).' قرنطینه، '.fa_num($counts['sellable']).' قابل فروش';
        }

        return $this->row('catalogue_quarantine', false, 'warn', $title, implode('؛ ', $groups).'.')
            + ['impact_signature' => hash('sha256', json_encode($result, JSON_THROW_ON_ERROR))];
    }

    private function gpuSales(): array
    {
        $check = app(\App\Services\Cloud\GpuSalesHealth::class)->snapshot();
        return $this->row('gpu_sales', $check['ok'], $check['ok'] ? 'ok' : 'fail', 'فروش GPU',
            ! $check['enabled'] ? 'روی این نصب فعال نیست.' : ($check['ok']
                ? 'عرضهٔ GPU با قیمت معتبر و برنامهٔ قابل سفارش موجود است.'
                : 'هیچ GPU قابل سفارش نیست؛ snapshot قیمت، تنظیم فروش، موجودی و برنامه‌ها را بررسی کنید.'),
            [['label' => 'کاتالوگ', 'url' => '/admin/cloud']]);
    }

    private function catalogueRefresh(): array
    {
        $state = app(\App\Services\Cloud\CatalogRefreshRequests::class)->snapshot();
        $title = 'همگام‌سازی درخواستی کاتالوگ';
        if ($state === null) {
            return $this->row('catalogue_refresh', true, 'ok', $title, 'درخواست همگام‌سازی ثبت نشده است.');
        }
        $status = $state['state'];
        // Preserve the failed request receipt. Confirm a later catalog read independently.
        if ($status === 'partial' && ($state['result']['failed_providers'] ?? []) === ['vpstc']
            && is_string($state['finished_at'] ?? null)
            && !in_array('vpstc', Cloud\CloudPricingSnapshot::pendingReads(), true)
            && app(Cloud\CloudPricingSnapshot::class)->current('vpstc')) {
            $plans = CloudPlan::where('provider', 'vpstc')->where('is_active', true);
            $count = (clone $plans)->count();
            if ($count > 0 && (clone $plans)->sellable()->where('synced_at', '>', Carbon::parse($state['finished_at']))
                ->where('synced_at', '>=', now()->subDay())->where('synced_at', '<=', now())->count() === $count) {
                return $this->row('catalogue_refresh', true, 'ok', $title,
                    'پس از درخواست ناقص قبلی، قیمت و موجودی همهٔ پلن‌های فعال زیرساخت دوباره تأیید شده است.');
            }
        }
        $stalled = ($status === 'queued' && Carbon::parse($state['requested_at'])->addMinutes(15)->isPast())
            || ($status === 'running' && Carbon::parse($state['started_at'] ?? $state['requested_at'])->addHour()->isPast());
        $attention = $stalled || in_array($status, ['failed', 'partial', 'unavailable'], true);
        $detail = $stalled ? 'درخواست در موعد اجرا یا تکمیل نشده است؛ زمان‌بند و رسید اجرا را بررسی کنید.'
            : match ($status) {
                'completed' => 'آخرین درخواست تکمیل شده است.',
                'queued' => 'درخواست در صف اجراست؛ هنوز همگام‌سازی انجام نشده است.',
                'running' => 'درخواست در حال اجراست؛ نتیجه هنوز تأیید نشده است.',
                default => 'آخرین درخواست ناموفق، ناقص یا ناخوانا است؛ رسید اجرا نیازمند بررسی است.',
            };

        return $this->row('catalogue_refresh', ! $attention, $attention ? 'warn' : 'ok', $title, $detail,
            [['url' => '/admin/cloud', 'label' => 'وضعیت همگام‌سازی']]);
    }

    /** از بازنویسیِ درایور کنترل Aeza با مسیر قدیمی پس از انتشار خبر می‌دهد. */
    private function aezaControlContract(): array
    {
        $expected = ['on' => 'resume', 'off' => 'suspend', 'shutdown' => 'suspend', 'reboot' => 'restart'];
        $title = 'کنترل Aeza';
        $client = \App\Services\Cloud\AezaClient::class;

        if (! defined($client.'::CONTROL_API_VERSION') || constant($client.'::CONTROL_API_VERSION') !== 2) {
            return $this->row('aeza_control', false, 'fail', $title,
                'مسیر کنترل Aeza باید از API نسخهٔ ۲ استفاده کند.');
        }

        if (! defined($client.'::CONTROL_ACTIONS')) {
            return $this->row('aeza_control', false, 'fail', $title,
                'نسخهٔ قدیمی درایور Aeza منتشر شده؛ نگاشت فرمان‌ها قابل تأیید نیست.');
        }

        $actual = constant($client.'::CONTROL_ACTIONS');
        foreach ($expected as $action => $providerAction) {
            if (($actual[$action] ?? null) !== $providerAction) {
                return $this->row('aeza_control', false, 'fail', $title,
                    "فرمان {$action} با قرارداد Aeza سازگار نیست؛ انتشار درایور را بررسی کنید.");
            }
        }

        return $this->row('aeza_control', true, 'ok', $title,
            'مسیر و فرمان‌های روشن، خاموش و راه‌اندازی مجدد با API نسخهٔ ۲ Aeza سازگارند.');
    }

    /**
     * بدترین وضعیت در یک مجموعه چک: fail > warn > ok.
     *
     * چک‌ها را **ورودی** می‌گیرد و خودش دوباره صداشان نمی‌زند — وگرنه هر
     * فراخوان یک دورِ کاملِ پرس‌وجو و خواندنِ فایل بود، و بدتر: دو دورِ جدا
     * می‌توانستند نتیجهٔ متفاوت بدهند و متن با شدت نخوانَد.
     *
     * @param  array<int,array<string,mixed>>  $checks
     */
    public static function worst(array $checks): string
    {
        $levels = array_column($checks, 'level');

        return in_array('fail', $levels, true) ? 'fail'
            : (in_array('warn', $levels, true) ? 'warn' : 'ok');
    }

    // ───────────────────────── چک‌ها ─────────────────────────

    /**
     * 🔴 مهم‌ترین چک.
     *
     * ⚠️ ضربان از **فایل** خوانده می‌شود نه کش، و این عمدی است: کش روی همان
     * دیتابیسی است که گاهی جواب نمی‌دهد. ضربانی که با مرگِ دیتابیس می‌میرد،
     * نمی‌تواند خبر دهد که دیتابیس مرده — دقیقاً همان لحظه‌ای که به آن نیاز
     * داریم، ساکت می‌شود.
     */
    private function cron(): array
    {
        $at = $this->heartbeatAt();

        if ($at === null) {
            return $this->row('cron', false, 'fail', 'زمان‌بند',
                'هیچ اجرایی ثبت نشده. یا کرونِ سرور تنظیم نیست یا از اولین اجرا خطا داده.');
        }

        $mins = (int) $at->diffInMinutes(now());

        if ($mins > self::CRON_SILENT_MINUTES) {
            return $this->row('cron', false, 'fail', 'زمان‌بند',
                'آخرین اجرا '.fa_num($mins).' دقیقه پیش بود. تحویلِ سرور، ثبتِ دامنه و '
                .'فاکتورِ تمدید همگی روی همین کرون‌اند و الان متوقف‌اند.');
        }

        return $this->row('cron', true, 'ok', 'زمان‌بند',
            'آخرین اجرا '.fa_num($mins).' دقیقه پیش.');
    }

    private function database(): array
    {
        try {
            DB::connection()->getPdo();
            DB::select('select 1');
        } catch (\Throwable $e) {
            return $this->row('db', false, 'fail', 'دیتابیس',
                'پاسخ نمی‌دهد: '.mb_substr($e->getMessage(), 0, 120));
        }

        // ⚠️ «وصل است» کافی نیست: قطعیِ گذرا هم کرون را می‌کشد و در ردیاب
        // می‌ماند. پس تاریخچه هم دیده می‌شود.
        $recent = $this->countErrors(fn ($e) => str_contains((string) ($e['class'] ?? ''), 'QueryException'), 24);

        if ($recent > 0) {
            return $this->row('db', false, 'warn', 'دیتابیس',
                'الان وصل است، ولی در ۲۴ ساعت گذشته '.fa_num($recent).' خطای پایگاه داده ثبت شده. '
                .'جزئیات در ردیاب آمده؛ خطای پرس‌وجو لزوماً به معنی قطعی اتصال نیست.');
        }

        return $this->row('db', true, 'ok', 'دیتابیس', 'وصل و پاسخ‌گو.');
    }

    /**
     * دامنه‌ای که پول گرفته‌ایم و ثبت نشده.
     *
     * ⚠️ از **همان اسکوپی** می‌پرسد که کرون برمی‌دارد (`awaitingRegistration`).
     * اگر شرط را این‌جا دست‌نویس تکرار می‌کردیم، روزی که تعریفِ صف عوض شود این
     * چک بی‌صدا کهنه می‌شد و می‌گفت «چیزی گیر نکرده» در حالی که صف پر بود —
     * یعنی یک پایشگرِ دروغ‌گو، که از نبودِ پایش بدتر است.
     *
     * ⚠️ `provision_status='none'` هم عمداً بیرون است: ردیفِ دامنهٔ
     * **پرداخت‌نشده** همان است و در صفِ تحویل نیست.
     */
    private function stuckDomains(): array
    {
        if (! Schema::hasTable('domains')) {
            return $this->row('domains', true, 'ok', 'صفِ دامنه', 'جدولِ دامنه هنوز ساخته نشده.');
        }

        $manual = Domain::where('provision_status', 'manual')->count();
        $old = Domain::query()->awaitingRegistration()
            ->where('updated_at', '<', now()->subMinutes(self::STUCK_MINUTES))
            ->count();

        if ($manual > 0 || $old > 0) {
            $level = $old > 0 ? 'fail' : 'warn';

            /*
            | همان قاعدهٔ `stuckServices()`: شمارنده بدونِ **نام** یعنی مدیر باید
            | خودش دنبالِ ردیف بگردد. این‌جا نامِ خودِ دامنه از هر شناسه‌ای
            | گویاتر است، پس همان چاپ می‌شود.
            */
            $names = Domain::query()
                ->where(fn ($q) => $q
                    ->where('provision_status', 'manual')
                    ->orWhere(fn ($e) => $e->awaitingRegistration()
                        ->where('updated_at', '<', now()->subMinutes(self::STUCK_MINUTES))))
                ->orderBy('id')->limit(self::NAME_LIMIT + 1)
                ->pluck('domain');

            $extra = max(0, $names->count() - self::NAME_LIMIT);
            $list = $names->isEmpty() ? '' : ' — '.$names->take(self::NAME_LIMIT)->implode('، ')
                .($extra > 0 ? ' و '.fa_num($extra).' مورد دیگر' : '').'.';

            return $this->row('domains', false, $level, 'صفِ دامنه',
                ($old > 0 ? fa_num($old).' دامنهٔ پرداخت‌شده بیش از نیم‌ساعت ثبت نشده — یعنی صف پیش نمی‌رود. ' : '')
                .($manual > 0 ? fa_num($manual).' دامنه منتظرِ بررسیِ دستیِ شماست.' : '')
                .$list,
                $names->isEmpty() ? [] : [['label' => 'صفِ دامنه‌ها', 'url' => route('admin.domains')]]);
        }

        return $this->row('domains', true, 'ok', 'صفِ دامنه', 'چیزی گیر نکرده.');
    }

    /**
     * انقضای نزدیک — **جدا** از صفِ گیرکرده، و عمداً هرگز `fail` نمی‌شود.
     *
     * ═══ چرا جدا شد (ممیزیِ شهریور ۱۴۰۵) ═══
     *
     * 🔴 وقتی هر دو در چکِ `domains` بودند، «انقضای عادی» — که در هر
     * پورتفوی زنده‌ای تقریباً همیشه هست — آن چک را برای همیشه `fail` نگه
     * می‌داشت. امضای هشدار «سطح + نامِ چک‌های خراب» است؛ پس وقتی خرابیِ
     * **واقعی** (صفِ گیرکرده) اضافه می‌شد، امضا همان `fail|domains` می‌مانْد
     * و **هیچ اعلانی نمی‌رفت**. سروصدای روزمره، آژیرِ واقعی را خفه کرده بود
     * — همان «توهمِ پایش»، این بار از راهِ امضا.
     *
     * حالا کلیدِ جدا یعنی گیرکردنِ صف امضا را عوض می‌کند و اعلان می‌رود،
     * حتی وقتی همیشه دامنه‌ای در پنجرهٔ ۷روزه هست. `warn` و نه `fail`:
     * فاکتور و یادآوری‌اش را کرونِ چرخهٔ عمر خودکار می‌فرستد؛ این ردیف فقط
     * دیدِ مدیر است.
     */
    private function expiringDomains(): array
    {
        if (! Schema::hasTable('domains')) {
            return $this->row('domains_expiry', true, 'ok', 'انقضای دامنه', 'جدولِ دامنه هنوز ساخته نشده.');
        }

        $soon = Domain::query()->expiringWithin(7)->count();

        if ($soon > 0) {
            return $this->row('domains_expiry', false, 'warn', 'انقضای دامنه',
                fa_num($soon).' دامنه تا ۷ روز دیگر منقضی می‌شود؛ فاکتور و یادآوری خودکار رفته است.',
                [['label' => 'صفِ دامنه‌ها', 'url' => route('admin.domains')]]);
        }

        return $this->row('domains_expiry', true, 'ok', 'انقضای دامنه', 'هیچ دامنه‌ای نزدیکِ انقضا نیست.');
    }

    /**
     * حاشیهٔ سودِ صفر — فروش به قیمتِ تمام‌شده.
     *
     * 🔴 ممیزی: پیش‌فرضِ `DOMAIN_MARGIN_PCT` صفر است (عمدی — عدد باید از
     * /admin/settings بیاید) ولی هیچ‌چیز به مدیر نمی‌گفت که آن عدد را
     * **نگذاشته**. نتیجه: هر دامنه به بهای عمده + گردکردن فروخته می‌شد و
     * کلِ نردبانِ تخفیفِ نمایندگی هم بی‌اثر بود — بی‌صداترین ضررِ ممکن.
     */
    private function domainMargin(): array
    {
        $setting = trim((string) (Setting::get('domain_margin_pct') ?? ''));
        $pct = $setting !== ''
            ? (float) $setting
            : (float) config('services.openprovider.margin.default', 0);

        if ($pct <= 0) {
            return $this->row('domain_margin', false, 'warn', 'حاشیهٔ سودِ دامنه',
                'حاشیهٔ سودِ دامنه صفر است — هر فروش به قیمتِ تمام‌شده انجام می‌شود و تخفیفِ نمایندگی هم بی‌اثر است. '
                .'در تنظیمات (domain_margin_pct) درصد بگذارید.',
                [['label' => 'تنظیمات', 'url' => url('/admin/settings')]]);
        }

        return $this->row('domain_margin', true, 'ok', 'حاشیهٔ سودِ دامنه',
            'حاشیهٔ سودِ دامنه '.fa_num($pct).'٪ است.');
    }

    /**
     * موجودیِ حسابِ ما نزدِ رجیسترارِ دامنه.
     *
     * ═══ چرا (ممیزی شهریور ۱۴۰۵) ═══
     *
     * 🔴 اگر اعتبارِ حساب ته بکشد، هر ثبت و تمدیدی شکست می‌خورد و تنها
     * علامتش انباشتِ بی‌صدای صفِ دستی است. این چک **پیش از** آن خبر می‌دهد.
     *
     * ⚠️ کشِ ۶ساعته: پایش هر ۱۵ دقیقه می‌دود و بی‌کش یعنی ~۱۰۰ تماس در روز
     * به حسابی که به‌خاطرِ تماسِ زیاد پرچم خورده. چهار تماس در روز کافی است.
     *
     * ⚠️ «نتوانستم بخوانم» هرگز fail نمی‌شود: جای فیلدِ موجودی در پاسخِ
     * واقعی را ندیده‌ایم و یک ردیفِ دائم-خراب همان «آژیرِ خفه»ای می‌شود که
     * تازه درمانش کردیم. ناخوانا = ok با توضیح + ثبت در ردیاب، تا دیده شود
     * بی‌آنکه امضای هشدار را اشغال کند.
     */
    private function registrarBalance(): array
    {
        $op = app(OpenProviderClient::class);

        if (! $op->enabled()) {
            return $this->row('domain_balance', true, 'ok', 'موجودیِ رجیسترار', 'اتصالِ رجیسترار پیکربندی نشده است.');
        }

        $snap = Cache::remember(
            'openprovider.balance.snapshot',
            now()->addHours(6),
            fn () => $op->balance(),
        );

        if (! ($snap['known'] ?? false)) {
            ErrorTracker::noteOnce('domain',
                'موجودیِ حسابِ OpenProvider از API خوانده نشد — پایشِ موجودی فعلاً کور است.', 21600);

            return $this->row('domain_balance', true, 'ok', 'موجودیِ رجیسترار',
                'موجودی از API خوانده نشد (در ردیاب ثبت شد).');
        }

        $amount = (float) $snap['amount'];
        $cur = (string) ($snap['currency'] ?: '');
        $min = (float) config('services.openprovider.min_balance', 10);

        if ($amount < $min) {
            return $this->row('domain_balance', false, 'fail', 'موجودیِ رجیسترار',
                'اعتبارِ حساب OpenProvider رو به اتمام است: '.$amount.' '.$cur
                .' (آستانه: '.$min.'). ثبت و تمدیدِ بعدی ممکن است شکست بخورد — حساب را شارژ کنید.');
        }

        return $this->row('domain_balance', true, 'ok', 'موجودیِ رجیسترار',
            'موجودی: '.$amount.' '.$cur.'.');
    }

    /** سرویسی که پول گرفته‌ایم و تحویل نشده — همان پرس‌وجوی `provision:run` */
    /**
     * 🔴 سرویسِ زنده‌ای که **سررسید ندارد** یعنی سرویسِ رایگانِ ابدی.
     *
     * `services:renew-due` شرطِ `whereNotNull('next_due_at')` دارد، پس ردیفِ
     * بی‌سررسید نه فاکتور می‌گیرد، نه یادآوری، نه تعلیق می‌شود. هیچ خطایی هم
     * تولید نمی‌کند — از نظرِ سامانه اصلاً وجود ندارد.
     *
     * یک نمونه‌اش را کارفرما دستی پیدا کرد (سرویسی از پیش از ساخته‌شدنِ سیستمِ
     * سررسید). مسئله اما یک ردیف نیست: هر مسیرِ فروشِ تازه‌ای که این ستون را
     * پر نکند، بی‌صدا همین را می‌سازد. پس به‌جای اصلاحِ آن یک ردیف، این چک
     * اضافه شد تا **موردِ بعدی** دیده شود.
     *
     * رفعش: `php artisan services:backfill-due --dry` و بعد بدونِ `--dry`.
     *
     * ⚠️ `warn` است نه `fail`: پول از دست می‌رود ولی هیچ سرویسی قطع نیست و
     * هیچ مشتری‌ای معطل نمانده. `fail`ِ بی‌فوریت، `fail`های واقعی را بی‌ارزش
     * می‌کند.
     */
    private function unbilledServices(): array
    {
        if (! Schema::hasTable('services') || ! Schema::hasColumn('services', 'next_due_at')) {
            return $this->row('unbilled', true, 'ok', 'سررسیدِ سرویس‌ها', 'ستونِ سررسید هنوز ساخته نشده.');
        }

        /*
        | ⚠️ `customer_id` و رابطهٔ `customer` هر دو لازم‌اند.
        |
        | نسخهٔ اول فقط `['id','name']` را select می‌کرد؛ `serviceLinks()` روی
        | `$s->customer !== null` فیلتر می‌کند و بی‌`customer_id` آن رابطه هرگز
        | حل نمی‌شود — پس چک روی پروداکشن «۴ سرویس» می‌گفت و **هیچ لینکی**
        | نمی‌داد. هشداری که نگوید کدام ردیف، مدیر را به گشتنِ دستی می‌فرستد و
        | همان‌جا نادیده گرفته می‌شود.
        |
        | با نگاه‌کردن به خودِ صفحهٔ زنده پیدا شد، نه با تست: تستِ اولیه فقط
        | `level` را می‌سنجید.
        */
        $rows = Service::query()
            ->whereNull('next_due_at')
            // فقط سرویسِ دوره‌ایِ فعال، همان مجموعهٔ services:renew-due.
            // سفارشِ پرداخت‌نشده و خریدِ یک‌باره سررسید تمدید نمی‌خواهند.

            /*
            | ساعتی **عمداً** سررسید ندارد — صورت‌حسابش مترِ اعتباری است.
            | بی‌این شرط، هر سرویسِ GPU/ساعتی این‌جا قرمز می‌شد و مدیر را به
            | «تنظیمِ سررسید» دعوت می‌کرد = فاکتورِ تمدیدِ دوبله روی مترِ ساعتی.
            */
            ->customerRecurring()
            ->whereIn('status', ['active', 'suspended'])
            ->with('customer')
            ->limit(20)
            ->get(['id', 'name', 'customer_id']);

        if ($rows->isEmpty()) {
            return $this->row('unbilled', true, 'ok', 'سررسیدِ سرویس‌ها', 'همهٔ سرویس‌های زنده سررسید دارند.');
        }

        return $this->row('unbilled', false, 'warn', 'سررسیدِ سرویس‌ها',
            /*
            | ⚠️ راهِ رفع باید کاری باشد که **از همین‌جا** شدنی است.
            |
            | این متن تا امروز `services:backfill-due` را نام می‌برد. ولی
            | پروداکشن cPanel است و SSH نداریم — یعنی هشدار به مدیری که روی
            | موبایل نگاهش می‌کند، فرمانی را پیشنهاد می‌داد که هیچ‌وقت نمی‌شد
            | اجرایش کرد. نتیجه‌اش یک بن‌بست بود: هشدار درست، غیرقابلِ‌اقدام،
            | و برای همین ماه‌ها روی صفحه ماند.
            |
            | دکمهٔ «تنظیم» در ستونِ سررسیدِ پروندهٔ مشتری از قبل وجود داشت
            | (`admin/customer.blade.php`) و همان کار را برای یک ردیف می‌کند.
            | لینک‌های زیرِ همین کارت هم مستقیم به همان پرونده‌ها می‌روند.
            |
            | فرمان حذف نشد و برای اصلاحِ دسته‌ای سرِ جایش است.
            */
            fa_num($rows->count()).' سرویسِ زنده سررسید ندارد و هرگز فاکتورِ تمدید نمی‌گیرد. '
            .'برای رفع: پروندهٔ مشتری → ستونِ سررسید → دکمهٔ «تنظیم»',
            $this->serviceLinks($rows));
    }

    /**
     * 🔴 کارِ انسانیِ معلق روی سرویسِ دستی — تمدید، تعلیق یا ابطال.
     *
     * `stuckServices()` فقط **تحویلِ اول** را می‌بیند (`provision_status`).
     * سه رخدادِ دیگرِ چرخهٔ عمر هیچ ردی در آن ستون نمی‌گذارند، پس تا امروز
     * بی‌صدا رد می‌شدند: مشتری تمدید می‌کرد و لایسنسِ بالادست تمدید نمی‌شد،
     * یا سرویس بسته می‌شد و ما ماهانه بابتش پول می‌دادیم.
     *
     * ⚠️ این چک عمداً از `stuckServices` جداست و کلیدِ خودش را دارد: امضای
     * اعلان شاملِ **کلیدِ** چکِ خراب است، پس اگر هر دو یک کلید داشتند،
     * «صفِ تحویل درست شد ولی یک ابطال معلق ماند» هیچ خبری نمی‌ساخت.
     *
     * ⚠️ و بی‌سن است: برخلافِ صفِ تحویل، این‌جا «تازه» بودن دلیلِ نادیده
     * گرفتن نیست — ابطالِ نکرده از همان دقیقهٔ اول پول می‌سوزاند.
     */
    private function manualLifecycle(): array
    {
        if (! Schema::hasTable('services') || ! Schema::hasColumn('services', 'provision_meta')) {
            return $this->row('manual_lifecycle', true, 'ok', 'کارِ دستیِ چرخهٔ عمر', 'ستونش هنوز ساخته نشده.');
        }

        $rows = Service::awaitingManualAction()->orderBy('id')->limit(40)->get();

        if ($rows->isEmpty()) {
            return $this->row('manual_lifecycle', true, 'ok', 'کارِ دستیِ چرخهٔ عمر',
                'هیچ تمدید، تعلیق یا ابطالِ دستی معلق نیست.');
        }

        $by = ['renew' => 0, 'suspend' => 0, 'unsuspend' => 0, 'terminate' => 0];
        $names = [];

        foreach ($rows as $r) {
            $k = (string) ($r->pendingManualAction()['kind'] ?? '');
            if (isset($by[$k])) {
                $by[$k]++;
            }
            if (count($names) < 6) {
                $names[] = '#'.$r->id.' '.$k;
            }
        }

        $parts = [];
        foreach (['renew' => 'تمدید', 'suspend' => 'تعلیق', 'unsuspend' => 'فعال‌سازی', 'terminate' => 'ابطال'] as $k => $label) {
            if ($by[$k] > 0) {
                $parts[] = $label.': '.fa_num((string) $by[$k]);
            }
        }

        /*
        | ⚠️ ابطالِ نکرده `fail` است و تمدیدِ نکرده `warn`.
        | هر دو کارِ آدم می‌خواهند، ولی جهتِ ضررشان فرق دارد: ابطال یعنی ما
        | همین حالا داریم پول می‌دهیم؛ تمدید یعنی مشتری در آیندهٔ نزدیک قطع
        | می‌شود. یک‌سطح‌کردنشان یعنی فوری‌ترین کار در انبوهِ بقیه گم شود.
        */
        $worst = $by['terminate'] > 0 ? 'fail' : 'warn';

        return $this->row('manual_lifecycle', false, $worst, 'کارِ دستیِ چرخهٔ عمر',
            fa_num((string) $rows->count()).' سرویسِ دستی منتظرِ کارِ شما نزدِ تأمین‌کننده است ('
            .implode('، ', $parts).'). '.implode('، ', $names),
            [['label' => 'مشتریان', 'url' => url('/admin/customers')]]) + $this->serviceImpact($rows);
    }

    private function stuckServices(): array
    {
        if (! Schema::hasTable('services') || ! Schema::hasColumn('services', 'provision_status')) {
            return $this->row('services', true, 'ok', 'صفِ تحویل', 'ستونِ تحویل هنوز ساخته نشده.');
        }

        /*
        | 🔴 سرویسِ مرده کنار می‌رود — **همان شرطی که `$old` و `$failed` دو خط
        | پایین‌تر دارند و این‌جا جا افتاده بود.**
        |
        | اثرش دقیقاً همان چیزی بود که کامنت‌های زیر هشدار می‌دهند: دو سرویسِ
        | **لغوشده** در `manual` مانده بودند و این کارت می‌گفت «۲ سرویس منتظرِ
        | تحویلِ دستیِ شماست» — در حالی که هیچ مشتری‌ای منتظرِ چیزی نبود.
        |
        | و نشانه‌اش روی صفحه دیده می‌شد: `stuckServiceRows()` فیلترِ مرده را
        | **دارد**، پس صفر ردیف برمی‌گرداند ⇒ کارت عدد داشت و هیچ **نامی**
        | نداشت، در حالی که کارتِ کناری‌اش لینکِ مشتری‌ها را نشان می‌داد.
        |
        | 🔴 و بهایش از یک هشدارِ اضافی بیشتر است: امضای نگهبان شاملِ کلیدِ چکِ
        | خراب است، پس یک هشدارِ **دائمی** یعنی خرابیِ واقعیِ بعدیِ همین چک
        | هیچ اعلانی تولید نمی‌کند — سفارشِ پرداخت‌شده‌ای که تحویل نمی‌شود، در
        | سکوت می‌مانَد.
        */
        $manual = Service::whereNotIn('status', Service::DEAD_STATUSES)
            ->where('provision_status', 'manual')->count();

        /*
        | 🔴 سن از `created_at` سنجیده می‌شود، نه `updated_at`.
        |
        | قفلِ اتمیِ تحویل یک `Builder::update()` است و لاراول خودش
        | `updated_at` را می‌نویسد. یعنی **هر دقیقه** که کرون سرویسِ گیرکرده را
        | برمی‌داشت، ساعتش صفر می‌شد و هرگز به آستانهٔ نیم‌ساعت نمی‌رسید.
        |
        | نتیجه روی یک اتفاقِ کاملاً روزمره (ناموجودیِ موقتِ یک پلن): مشتری پول
        | داده، سروری ندارد، صف بسته، و این صفحه **سبز** — دقیقاً همان کوری‌ای
        | که این لایه برای شکستنش ساخته شد، از درِ دیگر.
        |
        | ⚠️ سرویسِ مرده کنار می‌رود: سفارشِ لغوشده نباید تا ابد قرمز نگه دارد.
        |    امضای نگهبان شاملِ کلیدِ چکِ خراب است، پس یک قرمزِ دائمی یعنی
        |    خرابیِ **واقعیِ بعدی** هیچ اعلانی تولید نمی‌کند.
        */
        $old = Service::whereNotIn('status', Service::DEAD_STATUSES)
            ->whereIn('provision_status', ['pending', 'running'])
            ->where('created_at', '<', now()->subMinutes(self::STUCK_MINUTES))
            ->count();

        /*
        | 🔴 `failed` هم شمرده می‌شود، و نبودنش بدترین کوریِ این چک بود.
        |
        | `provision:run` فقط `pending` و `running`ِ کهنه را برمی‌دارد، پس یک
        | سرویسِ `failed` **هرگز** خودبه‌خود دوباره تلاش نمی‌شود. تا حالا این
        | صفحه با خیالِ راحت می‌گفت «چیزی گیر نکرده» در حالی که مشتری پول داده
        | بود و سرورش هرگز ساخته نمی‌شد.
        |
        | ⚠️ عمداً «تلاشِ خودکارِ دوباره» اضافه **نشد**: نقطهٔ شکست ممکن است
        | بعد از خریدِ واقعیِ سرور باشد و تلاشِ کور یعنی دو بار خریدن. راهِ درست
        | این است که آدم ببیندش و تصمیم بگیرد — پس فقط بلندش می‌کنیم.
        */
        // ⚠️ سرویسِ مرده کنار می‌رود، به همان دلیلِ بالا: لغوِ وجه‌برگشته یک
        //    ردیفِ `failed` باقی می‌گذارد و بی‌این شرط، این چک برای همیشه قرمز
        //    می‌مانْد و امضای نگهبان دیگر هرگز عوض نمی‌شد.
        $failed = Service::whereNotIn('status', Service::DEAD_STATUSES)
            ->where('provision_status', 'failed')->count();

        if ($manual > 0 || $old > 0 || $failed > 0) {
            $level = ($old > 0 || $failed > 0) ? 'fail' : 'warn';
            $rows = $this->stuckServiceRows();

            return $this->row('services', false, $level, 'صفِ تحویل',
                ($old > 0 ? fa_num($old).' سرویس بیش از نیم‌ساعت در صف مانده — مشتری پول داده و سرور ندارد. ' : '')
                .($failed > 0 ? fa_num($failed).' سرویس در تحویل شکست خورده و هیچ کرونی دوباره تلاش نمی‌کند — خودتان «تلاش دوباره» بزنید. ' : '')
                .($manual > 0 ? fa_num($manual).' سرویس منتظرِ تحویلِ دستیِ شماست.' : '')
                .$this->who($rows),
                $this->serviceLinks($rows));
        }

        return $this->row('services', true, 'ok', 'صفِ تحویل', 'چیزی گیر نکرده.');
    }

    /**
     * 🔴 **کدام** سرویس‌ها، نه فقط چندتا.
     *
     * ═══ چرا لازم شد ═══
     *
     * کارفرما: «نشون می‌ده صفِ تحویل ۲ سرویس منتظرِ تحویلِ دستی هستند ولی من
     * نمی‌دونم مربوط به کدوم مشتریاست.»
     *
     * و حق داشت: یک شمارنده می‌گوید مشکلی هست، ولی مدیر برای اقدام باید بداند
     * **سراغِ چه کسی** برود. تا امروز باید در `/admin/services` دنبالِ ردیفِ
     * گیرکرده می‌گشت — یعنی هشداری که کارِ پیداکردن را به خودِ آدم واگذار
     * می‌کرد و برای همین دیر یا زود نادیده گرفته می‌شد.
     *
     * ⚠️ همان قاعده‌ای که در این فایل برای امضای وضعیت و در `CloudProvisioner`
     * برای گلوگاهِ هشدار نوشته شده: **پیام باید شناسهٔ ردیف‌ها را داشته باشد**،
     * وگرنه دو خرابیِ متفاوت یک متنِ یکسان تولید می‌کنند و اعلانِ دومی هرگز
     * فرستاده نمی‌شود.
     *
     * ⚠️ سقفِ ۵ عمدی است: فهرستِ بلند در یک پیامِ بله/ایمیل خوانده نمی‌شود.
     * بقیه با «و N مورد دیگر» می‌آیند تا معلوم باشد چیزی پنهان نشده.
     */
    private function stuckServiceRows(): Collection
    {
        return Service::query()
            ->whereNotIn('status', Service::DEAD_STATUSES)
            ->where(fn ($q) => $q
                ->where('provision_status', 'manual')
                ->orWhere('provision_status', 'failed')
                ->orWhere(fn ($e) => $e
                    ->whereIn('provision_status', ['pending', 'running'])
                    ->where('created_at', '<', now()->subMinutes(self::STUCK_MINUTES))))
            /*
            | ⚠️ فقط سه ستون، و نامِ واقعی از `displayName()` می‌آید که خودش
            | `identityVerification` را می‌خوانَد. ستون‌های نام روی `customers`
            | **نیستند**؛ انتخابشان این‌جا کوئری را می‌شکست.
            |
            | N+1 این‌جا بی‌ضرر است: سقفِ ردیف‌ها شش تاست.
            */
            ->with('customer:id,code,email')
            ->orderBy('id')
            ->limit(self::NAME_LIMIT + 1)
            ->get(['id', 'customer_id', 'provision_status']);
    }

    /** «#۱۲ آقای فلانی (SN-104829) — دستی» × چند تا، برای متنِ هشدار. */
    private function who(Collection $rows): string
    {
        if ($rows->isEmpty()) {
            return '';
        }

        $extra = max(0, $rows->count() - self::NAME_LIMIT);

        $parts = $rows->take(self::NAME_LIMIT)->map(function ($s) {
            $c = $s->customer;
            // ⚠️ نامِ خالی نباید یک پرانتزِ تهی بسازد؛ کدِ مشتری همیشه هست
            $label = $c?->displayName() ?: null;
            $code = $c?->code ?: ('#'.$s->customer_id);

            // ⚠️ رقمِ فارسی، مثلِ `cloudRelease()` و `undeliveredCloud()` — وگرنه
            //    متن و چیپِ کنارش دو جور شماره نشان می‌دهند.
            return '#'.fa_num($s->id).' '.($label ? $label.' ' : '').'('.$code.')';
        })->implode('، ');

        return ' — '.$parts.($extra > 0 ? ' و '.fa_num($extra).' مورد دیگر' : '').'.';
    }

    /**
     * 🔴 همان ردیف‌ها، این‌بار **قابلِ کلیک**.
     *
     * نام‌بردن نیمی از کار است؛ کارفرما گفت «بتونم مدیریتش کنم». مقصد عمداً
     * پروندهٔ **مشتری** است نه صفحهٔ سرویس: `/admin/services` اصلاً وجود ندارد و
     * دکمه‌های «تحویل» و «تلاشِ دوباره» و «تحویلِ دستی» همگی در همان صفحه‌اند.
     *
     * ⚠️ مشتریِ حذف‌شده لینک نمی‌گیرد (ردیفِ یتیم) — لینکِ ۴۰۴ از نبودِ لینک
     * بدتر است. اسمش در متن هست، پس چیزی پنهان نمی‌شود.
     *
     * @param  Collection<int,Service>  $rows
     * @return array<int,array{label:string,url:string}>
     */
    private function serviceLinks(Collection $rows): array
    {
        return $rows->take(self::NAME_LIMIT)
            ->filter(fn ($s) => $s->customer !== null)
            ->map(fn ($s) => [
                'label' => '#'.fa_num($s->id).' '.($s->customer->displayName() ?: $s->customer->code),
                'url' => route('admin.customer', $s->customer_id),
            ])->values()->all();
    }

    /**
     * 🔴 سرورِ ابریِ پول‌داده که واقعاً به دستِ مشتری نرسیده.
     *
     * ═══ چرا این چک لازم شد ═══
     *
     * `stuckServices()` بالا از `provision_status` می‌پرسد. ولی
     * `CloudProvisioner::finalize()` همان لحظه‌ای که زیرساخت **سفارش** را
     * می‌پذیرد `done` می‌نویسد — پیش از اینکه شناسهٔ سرور، IP یا ایمیلی وجود
     * داشته باشد. پس یک تحویلِ کاملاً ناتمام، از دیدِ آن چک `done` است و صف
     * **سبز** می‌مانَد.
     *
     * دقیقاً همین رخ داد: مشتری سرورِ ساعتی خرید، پول رفت، ماشین در پنلِ
     * زیرساخت ساخته شد و اجاره‌اش از حسابِ ما کم می‌شود — و در پنلِ ما نه سروری
     * تحویل شد نه ایمیلی رفت نه **یک خط خطا** ثبت شد. کارفرما فقط چون خودش
     * پنلِ زیرساخت را باز کرد فهمید.
     *
     * ⚠️ این چک عمداً از `provision_status` نمی‌پرسد. از همان چیزی می‌پرسد که
     * مشتری می‌بیند: شناسهٔ واقعیِ سرور، IP، و ایمیلِ رفته. برچسبِ داخلی هرچه
     * باشد بی‌ربط است — همان درسِ `whereNotNull('server_id')` در CLAUDE.md:
     * پرس‌وجوی ناظر باید خودِ خرابی را ببیند، نه همسایه‌اش.
     */
    private function undeliveredCloud(): array
    {
        try {
            $stalled = CloudDeliveryWatch::stalled();
            // The delivery watchdog deliberately excludes failed provisioning
            // and deleted instances. Its result also drives metering and retries.
            // Reconcile paid exceptions here, without feeding those workflows.
            $paidExceptions = collect();
            if (Schema::hasTable('services') && Schema::hasTable('cloud_instances') && Schema::hasTable('invoices')) {
                $paidExceptions = Service::query()
                    ->whereIn('status', ['active', 'awaiting_provision', 'suspended'])
                    ->where(fn ($q) => $q->whereNotNull('cloud_plan_id')->orWhereHas('cloudInstance'))
                    ->where(fn ($q) => $q->where('provision_status', 'failed')
                        ->orWhere(fn ($deleted) => $deleted->whereDate('next_due_at', '>=', today())
                            ->whereHas('cloudInstance', fn ($i) => $i->where('status', 'deleted')
                                ->where('meta->provider_lifecycle_review->reason', 'deleted'))))
                    ->whereHas('invoices', fn ($i) => $i->whereColumn('invoices.customer_id', 'services.customer_id')
                        ->whereColumn('invoices.currency_code', 'services.currency_code')
                        ->where('kind', 'service')->where('status', 'paid')->whereNotNull('paid_at')
                        ->where('total', '>', 0)->whereColumn('paid', '>=', 'total'))
                    ->orderBy('id')->get(['id', 'customer_id', 'provision_status', 'provision_meta'])
                    ->reject(fn (Service $service) => $service->isInternalInfrastructure());
            }
            $paidIds = $paidExceptions->keyBy('id');
            $stalled = $paidExceptions->concat($stalled)->unique('id')->values();
        } catch (\Throwable $e) {
            // ⚠️ «نتوانستم بپرسم» با «چیزی نیست» یکی نیست. سبز برگرداندن این‌جا
            //    یعنی همان سکوتی که این چک برای شکستنش ساخته شد.
            return $this->row('cloud_delivery', false, 'warn', 'تحویلِ سرورِ ابری',
                'وضعیتِ تحویل خوانده نشد: '.mb_substr($e->getMessage(), 0, 120));
        }

        if ($stalled->isEmpty()) {
            return $this->row('cloud_delivery', true, 'ok', 'تحویلِ سرورِ ابری',
                'در بررسی تحویل، مورد معوق یا پرداخت نیازمند تطبیق پیدا نشد.');
        }

        $reasons = [];
        foreach ($stalled as $s) {
            $why = $paidIds->has($s->id)
                ? ($s->provision_status === 'failed' ? 'پرداخت ثبت شده و تحویل شکست خورده' : 'حذف منبع پیش از پایان دورهٔ پرداخت‌شده')
                : (CloudDeliveryWatch::reasonFor($s) ?? '—');
            $reasons[$why] = ($reasons[$why] ?? 0) + 1;
        }

        $detail = [];
        foreach ($reasons as $why => $n) {
            $detail[] = fa_num($n).'× '.$why;
        }

        return $this->row('cloud_delivery', false, 'fail', 'تحویلِ سرورِ ابری',
            fa_num($stalled->count()).' سرویسِ ابری تحویل نشده یا نیازمند تطبیق پرداخت است (سرویسِ '
            .implode('، ', $stalled->pluck('id')->take(5)->map(fn ($i) => '#'.fa_num($i))->all())
            .'). '.implode(' · ', $detail)
            .' — پیش از هر اقدام، وضعیت منبع و پرداخت را تطبیق دهید.',
            $this->serviceLinks($stalled->take(self::NAME_LIMIT)->load('customer:id,code,email'))) + $this->serviceImpact($stalled);
    }

    /**
     * 🔴 «مشتری بسته، ماشین شاید هنوز زنده است.»
     *
     * این تنها چکی است که هزینهٔ **ما** را می‌بیند، نه تجربهٔ مشتری را: سرویسی که
     * صورت‌حسابش بسته شده (وضعیتِ مرده) ولی زیرساخت حذفش را تأیید نکرده. تا
     * مرداد ۱۴۰۵ تنها ردِ چنین ردیفی یک ستونِ `last_error` بود؛ `CloudInventory`
     * هم آن را «متصل» می‌شمرد نه «یتیم»، پس هیچ صفحه‌ای چیزی غیرعادی نشان
     * نمی‌داد و اولین خبر، صورت‌حسابِ ماهانهٔ زیرساخت بود که فقط جمعِ کل را
     * می‌گوید.
     *
     * ⚠️ شناسهٔ سرویس‌ها در متن می‌آید تا **امضای وضعیت عوض شود**: چکِ همیشه‌قرمز
     * با متنِ ثابت یعنی وقتی ردیفِ تازه‌ای اضافه شود هیچ اعلانی نمی‌رود (اعلان
     * فقط روی تغییرِ وضعیت است) — همان توهمِ پایش که بدتر از نبودِ هشدار است.
     */
    /**
     * 🔴 پلنی که **قیمت ندارد** از فروشگاه غیب می‌شود — بی‌هیچ خطایی.
     *
     * `scopeSellable` عمداً `price_irt > 0` می‌خواهد، و این تصمیمِ درستی است
     * (بهتر از فروشِ کارتِ گران به قیمتِ هیچ). ولی عارضه‌اش سکوت است: اگر
     * نرخِ ارز نباشد، بهایِ **همهٔ** پلن‌های یک زیرساخت صفر می‌شود و کلِ آن
     * خطِ محصول از سایت ناپدید می‌شود، در حالی که کاتالوگ پر است و کرون هم
     * موفق گزارش می‌دهد.
     *
     * این دقیقاً همان الگوی «گران‌ترین خرابی‌های این پروژه هیچ استثنایی
     * نساختند» است — و روی زیرساختِ GPU حادتر، چون **دلاری** است و نرخِ دلار
     * راهِ فرارِ دستی‌اش تازه ساخته شده.
     *
     * ⚠️ ادعا روی «کاتالوگ دارد ولی هیچ‌کدام فروختنی نیست» است، نه بر خودِ
     * صفر بودنِ قیمت: زیرساختی که مدیر عمداً همه‌اش را بسته باشد نباید هشدار
     * بسازد، و پلنِ ناموجود هم علتِ خودش را دارد.
     */
    private function unsellableCatalogue(): array
    {
        try {
            if (! Schema::hasTable('cloud_plans')) {
                return $this->row('catalogue_price', true, 'ok', 'قیمتِ کاتالوگ', 'روی این نصب فعال نیست.');
            }

            $bad = [];

            foreach (CloudPlan::query()
                ->where('is_active', true)
                ->where('admin_disabled', false)
                ->selectRaw('provider, count(*) as n, sum(case when price_irt > 0 then 1 else 0 end) as priced')
                ->groupBy('provider')
                ->get() as $g) {
                if ((int) $g->n > 0 && (int) $g->priced === 0) {
                    $bad[] = (string) $g->provider;
                }
            }
        } catch (\Throwable $e) {
            return $this->row('catalogue_price', false, 'warn', 'قیمتِ کاتالوگ',
                'کاتالوگ خوانده نشد: '.mb_substr($e->getMessage(), 0, 120));
        }

        if ($bad === []) {
            return $this->row('catalogue_price', true, 'ok', 'قیمتِ کاتالوگ',
                'هر زیرساختِ فعالی دستِ‌کم یک پلنِ قیمت‌دار دارد.');
        }

        $manager = app(CloudManager::class);

        // ⚠️ نامِ زیرساخت در **متن** است، وگرنه امضای وضعیت ثابت می‌مانَد و
        //    خرابیِ زیرساختِ دوم هیچ اعلانی نمی‌سازد. همان قاعدهٔ این فایل.
        $names = implode('، ', array_map(fn ($p) => $manager->label($p), $bad));

        return $this->row('catalogue_price', false, 'fail', 'قیمتِ کاتالوگ',
            'همهٔ پلن‌های '.$names.' قیمتِ صفر دارند، پس از فروشگاه **کاملاً غیب**
             شده‌اند — بی‌هیچ خطایی. معمولاً یعنی نرخِ نوسان یا هزینهٔ تامین‌کننده
             خوانده نشده؛ `fx:dollar` و اتصال تامین‌کننده را بررسی کنید.');
    }

    /** Separate the private scrape from a historical supplier meter checkpoint. Neither can replace the other. */
    private function arvanPrivateMonitor(): array
    {
        $key = 'arvan_private_monitor';
        $title = 'پایش خصوصی آروان';
        if (! Schema::hasTable('cloud_instances') || ! Schema::hasTable('services')) {
            return $this->row($key, true, 'ok', $title, 'روی این نصب فعال نیست.');
        }
        try {
            $r = app(Cloud\ArvanMonitoringHealth::class)->inspect();
            if ($r['issues'] === []) {
                return $this->row($key, true, 'ok', $title, $r['checked'] > 0
                    ? fa_num($r['checked']).' سرور با دو نمونهٔ تازه و هویت معتبر.' : 'سرور روشنی برای پایش ثبت نشده است.');
            }
            $services = Service::whereKey(array_keys($r['issues']))->with(['cloudInstance', 'customer:id,code,email'])->get();
            $history = [];
            try {
                $points = app(Finance\ArvanTrafficMeter::class)->state()['checkpoints'] ?? [];
                foreach ($services->take(self::NAME_LIMIT) as $s) {
                    $vm = $s->cloudInstance;
                    if (! $vm || $vm->provider !== 'arvan' || blank($vm->provider_ref)) { continue; }
                    foreach ($points as $p) {
                        if (($p['service_id'] ?? null) === (int) $s->id
                            && ($p['customer_id'] ?? null) === (int) $s->customer_id
                            && ($p['resource'] ?? null) === $vm->provider_ref) {
                            $history[] = '#'.fa_num($s->id);
                            break;
                        }
                    }
                }
            } catch (\Throwable) {
                $history = [];
            }
            $next = ($r['central_status'] ?? null) !== 'current'
                ? 'ابتدا اتصال خصوصی و زمان‌بند مرکزی بررسی شود.'
                : (in_array('missing_enrollment', $r['issues'], true)
                    ? 'برای موارد ثبت‌نشده، هویت میزبان، مسیر خصوصی و دو نمونهٔ تازه تأیید شود.'
                    : 'هویت و تازگی نمونه‌های هر ماشین بررسی شود.');
            $detail = fa_num(count($r['issues'])).' مورد از '.fa_num($r['checked']).' سرور. '.$r['summary'].'. '.$next;
            if ($history) {
                $detail .= ' سابقهٔ مصرف منطبق برای '.implode('، ', $history).' وجود دارد. این سابقه سلامت لحظه‌ای را تأیید نمی‌کند.';
            }
            return $this->row($key, false, 'fail', $title, $detail, $this->serviceLinks($services));
        } catch (\Throwable) {
            return $this->row($key, false, 'fail', $title, 'وضعیت پایش خصوصی قابل تأیید نیست.');
        }
    }

    private function cloudSuspensionWatch(): array
    {
        $key = 'cloud_suspension_watch';
        $title = 'تطبیق روشن‌بودن و تمدید زیرساخت';
        if (! Schema::hasTable('services') || ! Schema::hasTable('cloud_instances')) {
            return $this->row($key, true, 'ok', $title, 'روی این نصب فعال نیست.');
        }
        $issues = app(Cloud\CloudSuspensionAudit::class)->issues();
        if (! $issues) {
            return $this->row($key, true, 'ok', $title, 'مغایرتی در بررسی تعلیق و دورهٔ VPS.TC ثبت نشده است.');
        }
        $labels = [
            'resumed' => 'آروان روشن است و پنل خاموش نشان می‌دهد',
            'running' => 'معلق ولی روشن', 'advanced' => 'پایان دورهٔ تأمین‌کننده جلوتر از آخرین تمدید تأییدشده',
            'short' => 'دورهٔ کوتاه‌تر از رسید', 'unverified' => 'دوره نامعلوم', 'inactive' => 'اشتراک غیرفعال',
            'unknown' => 'وضعیت واقعی تأیید نشد', 'stale' => 'بدون بررسی تازه',
            'urgent' => 'بررسی فوری تمدید خودکار پیش از برداشت',
            'review' => 'نیازمند تأیید خاموشی تمدید خودکار در پنل VPS.TC',
        ];
        $critical = array_filter($issues, fn ($codes) => (bool) array_diff($codes, ['review']));
        $ordered = $critical + $issues;
        $parts = [];
        foreach (array_slice($ordered, 0, self::NAME_LIMIT, true) as $id => $codes) {
            $parts[] = '#'.fa_num($id).' '.implode('، ', array_map(fn ($c) => $labels[$c], $codes));
        }
        $services = Service::whereKey(array_keys($ordered))->with('customer:id,code,email')->get()->keyBy('id');
        return $this->row($key, false, $critical ? 'fail' : 'warn', $title,
            fa_num(count($issues)).' مورد. '.implode(' / ', $parts).' پیش از هر اقدام رسید پرداخت را بررسی کنید.',
            $this->serviceLinks(collect(array_keys($ordered))->map(fn ($id) => $services->get($id))->filter()));
    }

    /** Power acknowledgement is not proof of suspension or cancellation of the parent subscription. */
    private function vpsTcPendingStop(): array
    {
        $key = 'vpstc_pending_stop';
        $title = 'تطبیق توقف VPS.TC';
        if (! Schema::hasTable('cloud_provider_operations') || ! Schema::hasTable('cloud_instances')) {
            return $this->row($key, true, 'ok', $title, 'روی این نصب فعال نیست.');
        }
        $pending = \App\Models\CloudProviderOperation::where('provider', 'vpstc')->where('action', 'power')
            ->whereIn('state', ['pending', 'submitting', 'outcome_unknown', 'rejected'])
            ->where('updated_at', '<=', now()->subMinutes(15))->get(['resource_ref', 'payload']);
        $refs = $pending->filter(function ($op) {
            try {
                return ! in_array($op->payload['action'] ?? null, ['start', 'reboot', 'reset'], true);
            } catch (\Throwable) {
                return true;
            }
        })->pluck('resource_ref')->filter()->unique();
        $affected = $refs->isEmpty() ? collect() : Service::where('status', 'suspended')
            ->whereHas('cloudInstance', fn ($q) => $q->where('provider', 'vpstc')->whereIn('provider_ref', $refs)
                ->whereNotIn('status', ['deleted', 'terminated']))
            ->with('customer:id,code,email')->get();
        if ($affected->isEmpty()) {
            return $this->row($key, true, 'ok', $title, 'توقف بلاتکلیف بیش از ۱۵ دقیقه برای سرویس معلق ثبت نشده است.');
        }
        $ids = $affected->take(self::NAME_LIMIT)->map(fn ($s) => '#'.fa_num($s->id))->implode('، ');
        return $this->row($key, false, 'fail', $title, 'نتیجهٔ توقف برای '.$ids.' تعیین تکلیف نشده است. وضعیت واقعی ماشین و فاکتور اشتراک اصلی را جداگانه بررسی کنید. درخواست توقف یا تمدید را تکرار نکنید.',
            $this->serviceLinks($affected));
    }

    /** Compare instants as well as local dates. No supplier call or renewal here. */
    private function providerInvoiceWindow(): array
    {
        $key = 'provider_invoice_window';
        $title = 'فاصلهٔ انقضای زیرساخت و مهلت پرداخت';
        if (! Schema::hasTable('services') || ! Schema::hasTable('cloud_instances') || ! Schema::hasTable('invoices')) {
            return $this->row($key, true, 'ok', $title, 'روی این نصب فعال نیست.');
        }

        $open = fn ($q) => $q->outstanding()->where('kind', 'service')->where('total', '>', 0)->whereNotNull('due_at');
        $services = Service::whereIn('status', ['active', 'suspended'])
            ->whereNotNull('activated_at')->whereNotNull('next_due_at')
            ->whereHas('cloudInstance', fn ($q) => $q->where('provider', 'aeza')->where('status', '!=', 'deleted'))
            ->whereHas('invoices', $open)
            ->with(['cloudInstance', 'customer:id,code,email', 'invoices' => $open])->get();
        $risks = collect();
        $zone = \App\Services\Billing\RenewalTerms::timezone();
        foreach ($services as $service) {
            if ($service->isInternalInfrastructure() || $service->isHourly() || ! $service->isRecurring()) { continue; }
            $meta = (array) $service->cloudInstance?->meta;
            $evidence = data_get($meta, 'provider_billing_observation');
            $date = $evidence['expires_at'] ?? null;
            if (($evidence['auto_prolong'] ?? null) !== false || ! is_string($date) || trim($date) === '') { continue; }
            try {
                $expiry = Carbon::parse($date)->timezone($zone);
            } catch (\Throwable) {
                return $this->row($key, false, 'warn', $title, 'زمان انقضای ثبت‌شده معتبر نیست. استعلام تازه لازم است.');
            }
            $day = $service->next_due_at->toDateString();
            if ($expiry->toDateString() !== $day) { continue; }

            foreach ($service->invoices as $invoice) {
                if ((int) $invoice->customer_id !== (int) $service->customer_id
                    || $invoice->currency_code !== $service->currency_code
                    || $invoice->due_at->copy()->timezone($zone)->toDateString() !== $day
                    || ! $expiry->lt($invoice->due_at)) { continue; }
                $risks->push(['service' => $service, 'ends' => $expiry, 'due' => $invoice->due_at->copy()->timezone($zone)]);
                break;
            }
        }

        if ($risks->isEmpty()) {
            return $this->row($key, true, 'ok', $title, 'در فاکتورهای باز با تمدید خودکار خاموش، اختلاف درون‌روزی ثبت نشده است.');
        }
        $risks = $risks->sortBy(fn ($r) => $r['ends']->getTimestamp());
        $affected = $risks->pluck('service');
        $windows = $risks->take(self::NAME_LIMIT)->map(fn ($r) =>
            '#'.fa_num($r['service']->id).' '.fa_num($r['ends']->format('Y-m-d H:i')).' تا '.fa_num($r['due']->format('H:i'))
        )->implode('، ');

        return $this->row($key, false, 'warn', $title,
            fa_num($risks->count()).' سرویس طبق آخرین مشاهده پیش از مهلت فاکتور منقضی می‌شود. از انقضا تا مهلت پرداخت به وقت '.$zone.'، '
            .$windows.'. پیش از پذیرش تمدید، وضعیت واقعی منبع را بررسی کنید.',
            $this->serviceLinks($affected)) + $this->serviceImpact($affected);
    }

    /** Cached supplier evidence is separate from the customer's paid-through date. */
    private function providerLifecycle(): array
    {
        $title = 'تطبیق وضعیت و سررسید زیرساخت';
        if (! Schema::hasTable('services') || ! Schema::hasTable('cloud_instances')) {
            return $this->row('provider_lifecycle', true, 'ok', $title, 'روی این نصب فعال نیست.');
        }
        $services = Service::whereIn('status', ['active', 'suspended'])
            ->whereHas('cloudInstance', fn ($q) => $q->where('provider', 'aeza'))
            ->with(['cloudInstance', 'customer:id,code,email'])->get();
        $issues = collect();
        $groups = [];
        foreach ($services as $service) {
            if ($service->isInternalInfrastructure()) { continue; }
            $meta = (array) $service->cloudInstance->meta;
            $reason = data_get($meta, 'provider_lifecycle_review.reason');
            if (in_array($reason, ['deleted', 'expired'], true)) {
                $issues->push($service);
                $groups['حذف یا انقضا'][] = '#'.$service->id;
                continue;
            }
            if ($service->isHourly() || $service->hasUnverifiedBillingTerms() || ! $service->next_due_at) { continue; }
            $clock = (array) data_get($meta, 'provider_billing_observation');
            $when = $clock['expires_at'] ?? null;
            $observed = $clock['observed_at'] ?? null;
            $mode = $clock['auto_prolong'] ?? null;
            $group = 'نیازمند مشاهدهٔ تازه';
            try {
                if (is_string($when) && is_string($observed)
                    && ($clock['resource_ref'] ?? null) === (string) $service->cloudInstance->provider_ref
                    && preg_match('/^\d{4}-\d\d-\d\dT\d\d:\d\d:\d\d(?:\.\d+)?(?:Z|[+-]\d\d:\d\d)$/D', $when)
                    && Carbon::parse($observed)->betweenIncluded(now()->subDay(), now())) {
                    $expires = Carbon::parse($when)->utc();
                    $end = \App\Services\Billing\RenewalTerms::serviceDeadline($service);
                    $gap = \App\Services\Billing\RenewalTerms::coverageSeconds($end->timestamp, $expires->timestamp);
                    if ($gap === 0) { continue; }
                    if ($expires->isPast()) { $group = 'انقضای ثبت‌شده'; }
                    elseif ($mode === true) { $group = 'کنترل برداشت خودکار'; }
                    elseif ($mode === false) {
                        if ($expires->copy()->timezone(\App\Services\Billing\RenewalTerms::timezone())->toDateString()
                            === $service->next_due_at->toDateString()) { continue; }
                        $group = $gap <= 7 * 86400 ? 'کسری تقویمی' : 'تطبیق رسید';
                    }
                }
            } catch (\Throwable) { /* Keep invalid clocks visible. */ }
            $issues->push($service);
            $groups[$group][] = '#'.$service->id;
        }
        if ($issues->isEmpty()) {
            return $this->row('provider_lifecycle', true, 'ok', $title,
                'در مشاهدات ثبت‌شده، حذف/انقضا یا اختلاف سررسید نیازمند بررسی پیدا نشد.');
        }
        $summary = [];
        foreach ($groups as $label => $ids) {
            $summary[] = $label.' '.implode('، ', array_slice($ids, 0, self::NAME_LIMIT));
        }
        return $this->row('provider_lifecycle', false, 'fail', $title,
            'Aeza، '.fa_num($issues->count()).' سرویس؛ '.implode('؛ ', $summary)
            .'. پیش از هر هزینه رسید را بررسی کنید. تعهد مشتری حفظ می‌شود.',
            $this->serviceLinks($issues->take(self::NAME_LIMIT))) + $this->serviceImpact($issues);
    }

    /** Read-only reconciliation: protected or legacy rows must not disappear from monitoring. */
    private function untrackedCloudRelease(): array
    {
        if (! Schema::hasTable('services') || ! Schema::hasTable('cloud_instances')
            || ! Schema::hasColumn('services', 'provision_status')) {
            return $this->row('cloud_release_untracked', true, 'ok', 'حذف‌های خارج از صف',
                'روی این نصب فعال نیست.');
        }

        $query = Service::query()->whereIn('status', Service::DEAD_STATUSES)
            ->where(fn ($q) => $q->whereNull('provision_status')
                ->orWhere('provision_status', '!=', Service::PROVISION_RELEASING))
            ->whereHas('cloudInstance', fn ($q) => $q->whereNotNull('provider_ref')
                ->where('provider_ref', '!=', '')
                ->where(fn ($q) => $q->whereNull('status')->orWhere('status', '!=', 'deleted')));
        $all = $query->with(['cloudInstance', 'customer:id,code,email'])->orderBy('id')->get();
        $stopped = $all->filter(fn ($service) => \App\Services\Cloud\ClosedInfrastructureAudit::confirmedStopped($service->cloudInstance));
        $unresolved = $all->reject(fn ($service) => \App\Services\Cloud\ClosedInfrastructureAudit::confirmedStopped($service->cloudInstance));
        $count = $unresolved->count();

        if ($count === 0) {
            if ($stopped->isNotEmpty()) {
                return $this->row('cloud_release_untracked', true, 'warn', 'حذف‌های خارج از صف',
                    fa_num($stopped->count()).' گروه GPU با استعلام تازه متوقف و بدون نمونه است؛ مصرف پردازشی جاری ندارد. '
                    .'پیکربندی باقی مانده و حذف‌شده محسوب نمی‌شود؛ تصمیم پاک‌سازی جداست.',
                    $this->serviceLinks($stopped->take(self::NAME_LIMIT)));
            }
            return $this->row('cloud_release_untracked', true, 'ok', 'حذف‌های خارج از صف',
                'سرویس بسته‌شده‌ای با ماشین تعیین‌تکلیف‌نشده خارج از صف پیدا نشد.');
        }

        $rows = $unresolved->take(self::NAME_LIMIT);

        return $this->row('cloud_release_untracked', false, 'fail', 'حذف‌های خارج از صف',
            fa_num($count).' سرویس بسته شده ولی ماشین آن حذف‌شده ثبت نشده و در صف آزادسازی هم نیست: '
            .$rows->pluck('id')->map(fn ($id) => '#'.fa_num($id))->implode('، ')
            .'. وضعیت واقعی زیرساخت و محافظت داخلی را بررسی کنید؛ این هشدار هیچ ماشینی را خودکار حذف نمی‌کند.',
            $this->serviceLinks($rows)) + $this->serviceImpact($unresolved);
    }

    private function infrastructureAudit(): array
    {
        $title = 'پایش منابع زیرساخت';
        $closed = Cache::get(\App\Services\Cloud\ClosedInfrastructureAudit::LAST_SCAN_KEY);
        $fleet = \App\Services\Cloud\FleetScanner::lastScan();
        $fresh = function ($value, int $minutes): bool {
            if (! is_array($value) || ! is_string($value['at'] ?? null)) { return false; }
            try {
                $at = Carbon::parse($value['at']);
                return $at->lte(now()) && $at->gte(now()->subMinutes($minutes));
            } catch (\Throwable) { return false; }
        };
        // Credential removal cannot erase known resources from required coverage.
        // Stopped/internal/acknowledged resources may still cost; only an explicit
        // deleted status removes a tracked resource's coverage requirement.
        $knownInstanceProviders = Schema::hasTable('cloud_instances')
            ? \App\Models\CloudInstance::query()->whereNotNull('provider_ref')->where('provider_ref', '!=', '')
                ->where(fn ($q) => $q->whereNull('status')->orWhere('status', '!=', 'deleted'))
                ->distinct()->pluck('provider')->all() : [];
        $knownAssetProviders = Schema::hasTable('infra_assets')
            ? \App\Models\InfraAsset::query()->where('provider_status', '!=', 'deleted')
                ->distinct()->pluck('provider')->all() : [];
        $expectedProviders = array_values(array_unique(array_merge(
            array_keys(app(CloudManager::class)->configured()), $knownInstanceProviders, $knownAssetProviders
        )));
        $completeInventory = is_array($fleet) && ($fleet['ok'] ?? false) === true
            && is_array($fleet['checked'] ?? null) && is_array($fleet['errors'] ?? null)
            && $fleet['errors'] === [] && array_diff($expectedProviders, $fleet['checked']) === [];
        if (! $fresh($closed, 30) || ! $fresh($fleet, 120) || ! $completeInventory || (int) ($closed['unknown'] ?? 0) > 0) {
            return $this->row('infrastructure_audit', false, 'warn', $title,
                'اسکن منابع بسته‌شده یا موجودی کامل تازه/معتبر نیست. هزینهٔ نامعلوم صفر محسوب نمی‌شود؛ اتصال و اجرای پایش را بررسی کنید.');
        }
        $needsDecision = \App\Models\InfraAsset::query()->whereIn('link_state', \App\Models\InfraAsset::LEAKING_STATES)
            ->whereNull('acknowledged_at')->whereNotIn('role', \App\Models\InfraAsset::OWNED_ROLES)->count();
        if ($needsDecision > 0) {
            return $this->row('infrastructure_audit', false, 'warn', $title,
                fa_num($needsDecision).' منبع بی‌سرویس زنده در دفتر ناوگان نیازمند تصمیم است؛ '
                .'مبالغ کاتالوگ برآورد ریسک هستند و رسید هزینهٔ واقعی نیستند. خاموشی برای همهٔ زیرساخت‌ها رایگان نیست.');
        }
        return $this->row('infrastructure_audit', true, 'ok', $title,
            'استعلام منابع بسته‌شده و موجودی کامل تازه است؛ منبع بی‌سرویسِ نیازمند تصمیم ثبت نشده است.');
    }

    private function cloudRelease(): array
    {
        try {
            if (! Schema::hasTable('services') || ! Schema::hasColumn('services', 'provision_status')) {
                return $this->row('cloud_release', true, 'ok', 'آزادسازیِ سرور', 'روی این نصب فعال نیست.');
            }

            $allRows = Service::query()->awaitingRelease()
                ->with('cloudInstance:id,service_id,provider,provider_ref,meta')
                ->orderBy('id')->get(['id', 'name', 'customer_id']);
            // The full queue decides severity.  Limit only what is rendered as
            // operator links so a failure after 50 fresh pending rows cannot be
            // hidden by the display cap.
            $rows = $allRows->take(50);
        } catch (\Throwable $e) {
            // «نتوانستم بپرسم» با «چیزی نیست» یکی نیست.
            return $this->row('cloud_release', false, 'warn', 'آزادسازیِ سرور',
                'صفِ آزادسازی خوانده نشد: '.mb_substr($e->getMessage(), 0, 120));
        }

        if ($allRows->isEmpty()) {
            return $this->row('cloud_release', true, 'ok', 'آزادسازیِ سرور',
                'صفِ تلاشِ دوبارهٔ آزادسازی خالی است؛ موارد خارج از صف جداگانه بررسی می‌شوند.');
        }

        $freshPending = $allRows->filter(function (Service $service) {
            $instance = $service->cloudInstance;
            return $instance !== null
                && \App\Services\Cloud\CloudProvisioner::releasePendingUntil($instance)?->isFuture() === true;
        });

        if ($freshPending->count() === $allRows->count()) {
            return $this->row('cloud_release', false, 'warn', 'آزادسازیِ سرور',
                fa_num($allRows->count()).' حذف نزدِ زیرساخت پذیرفته شده و تأیید نهایی آن در جریان است (سرویسِ '
                .$rows->pluck('id')->take(10)->map(fn ($i) => '#'.fa_num($i))->implode('، ')
                .'). پایان مهلت تأیید هر زیرساخت، این وضعیت را به خطای واقعی ارتقا می‌دهد.',
                $this->serviceLinks($rows->take(self::NAME_LIMIT)->load('customer:id,code,email'))) + $this->serviceImpact($allRows);
        }

        return $this->row('cloud_release', false, 'fail', 'آزادسازیِ سرور',
            fa_num($allRows->count()).' سرویسِ بسته‌شده هنوز نزدِ زیرساخت آزاد نشده (سرویسِ '
            .$rows->pluck('id')->take(10)->map(fn ($i) => '#'.fa_num($i))->implode('، ')
            .'). هزینه‌اش پای ماست: ماشین ممکن است زنده باشد و مشتری دیگر پولی نمی‌دهد. '
            .'کرونِ cloud:release-retry هر ساعت دوباره تلاش می‌کند؛ اگر ماند، در پنلِ زیرساخت دستی پاکش کنید.',
            $this->serviceLinks($rows->take(self::NAME_LIMIT)->load('customer:id,code,email'))) + $this->serviceImpact($allRows);
    }

    /** Stable, private incident identity: never hash changing ages or names. */
    private function serviceImpact(Collection $rows): array
    {
        $ids = $rows->pluck('id')->map(fn ($id) => (int) $id)->sort()->values()->all();

        return ['impact_signature' => hash('sha256', json_encode($ids, JSON_THROW_ON_ERROR))];
    }

    /**
     * 🔴 صندوق‌های مدیریتی: شکستِ خواندن **شبیهِ سکوت** است.
     *
     * ═══ چرا این چک لازم شد ═══
     *
     * `mailbox:sync` ساعتی می‌دود و وقتی IMAP رد می‌کند (رمزِ عوض‌شده، رمزِ
     * برنامهٔ باطل، بسته‌بودنِ پورت) فقط یک خط در `laravel.log` می‌نویسد و با
     * کدِ ۱ تمام می‌شود. آن لاگ روی پروداکشن ۱۰ مگابایت است و از پنل بیرون
     * نمی‌آید. پس تنها چیزی که مدیر می‌دید این بود: `/admin/mail` نامهٔ تازه‌ای
     * ندارد — که از «امروز کسی ایمیل نزده» قابلِ تشخیص نیست.
     *
     * یعنی دقیقاً همان الگویی که در CLAUDE.md ثبت است: خرابی‌ای که هیچ استثنایی
     * نمی‌سازد و فقط با **پرسیدن** پیدا می‌شود. پس این‌جا می‌پرسیم، و **متنِ
     * واقعیِ خطا** را می‌آوریم تا رفعش به SSH گره نخورد.
     *
     * ⚠️ اگر هیچ صندوقی پیکربندی نشده باشد این چک سبز و ساکت است — کرونش هم
     * (`when(filled(...))`) اصلاً بیدار نمی‌شود، پس هشدارش بی‌معنی بود.
     */
    private function mailboxes(): array
    {
        $accounts = (array) config('mailboxes.accounts', []);

        if ($accounts === []) {
            return $this->row('mailboxes', true, 'ok', 'صندوق‌های ایمیل', 'روی این نصب فعال نیست.');
        }

        $state = MailboxSync::state();
        $labels = collect($accounts)->pluck('label', 'key')->all();

        $bad = [];
        foreach ($state as $key => $s) {
            if (($s['ok'] ?? true) === false) {
                $bad[] = ($labels[$key] ?? $key).': '.mb_substr((string) ($s['error'] ?? '—'), 0, 90);
            }
        }

        if ($bad !== []) {
            return $this->row('mailboxes', false, 'fail', 'صندوق‌های ایمیل',
                fa_num(count($bad)).' صندوق خوانده نمی‌شود، پس نامهٔ تازه‌ای هم وارد پنل نمی‌شود — '
                .implode(' · ', $bad)
                .' — اگر رمز عوض شده، رمزِ برنامهٔ صندوق را در .env سرور به‌روز کنید.',
                [['label' => 'صندوق‌ها', 'url' => route('admin.mail')]]);
        }

        /*
        | ⚠️ «هرگز اجرا نشده» سبز نیست.
        |
        | وضعیتِ خالی یعنی این کرون از زمانِ نصبِ همین قابلیت یک بار هم نرسیده —
        | که خودش یک خرابیِ کامل است و دقیقاً شبیهِ «همه‌چیز آرام» به‌نظر می‌رسد.
        | همان تلهٔ `CloudInventory`: نبودِ خبر را «خبرِ خوب» نخوان.
        */
        if ($state === []) {
            return $this->row('mailboxes', false, 'warn', 'صندوق‌های ایمیل',
                'هنوز هیچ همگام‌سازیِ صندوقی ثبت نشده — یعنی کرونِ mailbox:sync یک بار هم کامل نشده.',
                [['label' => 'صندوق‌ها', 'url' => route('admin.mail')]]);
        }

        return $this->row('mailboxes', true, 'ok', 'صندوق‌های ایمیل', 'همهٔ صندوق‌ها خوانده می‌شوند.');
    }

    private function recentErrors(): array
    {
        $n = $this->countErrors(fn ($e) => ($e['type'] ?? '') === 'error', 24);

        if ($n > 50) {
            return $this->row('errors', false, 'fail', 'خطاها',
                fa_num($n).' خطا در ۲۴ ساعت گذشته.');
        }

        if ($n > 0) {
            return $this->row('errors', false, 'warn', 'خطاها',
                fa_num($n).' خطا در ۲۴ ساعت گذشته.');
        }

        return $this->row('errors', true, 'ok', 'خطاها', 'چیزی ثبت نشده.');
    }

    // ───────────────────────── کمکی ─────────────────────────

    public function heartbeatAt(): ?Carbon
    {
        try {
            $path = storage_path('app/'.self::HEARTBEAT);

            if (! File::exists($path)) {
                return null;
            }

            return Carbon::parse(trim(File::get($path)));
        } catch (\Throwable) {
            return null;
        }
    }

    /** @param callable(array):bool $match */
    private function countErrors(callable $match, int $hours): int
    {
        try {
            $since = now()->subHours($hours);
            $n = 0;

            foreach (ErrorTracker::recent(1200, 'error') as $e) {
                if (! $match($e)) {
                    continue;
                }
                if (! empty($e['at']) && Carbon::parse($e['at'])->lt($since)) {
                    continue;
                }
                $n++;
            }

            return $n;
        } catch (\Throwable) {
            return 0;
        }
    }

    /**
     * @param  array<int,array{label:string,url:string}>  $links
     *                                                            ردیف‌های قابلِ اقدام — فقط برای پنل. متنِ `detail` خودش
     *                                                            کامل است، چون همان متن به بله و ایمیل هم می‌رود که لینکِ
     *                                                            پنل در آن‌ها به کار نمی‌آید.
     */
    private function billingJobs(): array
    {
        $problems = [];
        foreach (['services:renew-due' => 45, 'services:lifecycle' => 20, 'cloud:meter' => 20] as $job => $minutes) {
            $run = BillingRunMonitor::read($job);
            if (empty($run['finished_at']) || Carbon::parse($run['finished_at'])->lt(now()->subMinutes($minutes))
                || ($run['errors'] ?? 0) > 0 || ($run['counts']['pending'] ?? 0) > 0) {
                $problems[] = $job;
            }
        }

        return $this->row('billing_jobs', $problems === [], $problems === [] ? 'ok' : 'warn',
            'اجرای تمدید و تعلیق', $problems === [] ? 'اجرای اخیر کارهای مالی بدون خطا ثبت شده است.'
                : 'اجرای موفق یا تأیید عملیات باقی مانده است: '.implode('، ', $problems),
            [['label' => 'پیگیری فاکتورها', 'url' => '/admin/calendar']]);
    }

    private function row(string $key, bool $ok, string $level, string $title, string $detail, array $links = []): array
    {
        return compact('key', 'ok', 'level', 'title', 'detail', 'links');
    }

    /**
     * 🔴 صفِ انتشارِ محتوا — چکی که نبودش یک ماه سکوت ساخت.
     *
     * ═══ خرابیِ واقعی ═══
     *
     * `plan.php` هر ۱۰۲ موضوعش مصرف شد و از ۲۵ مرداد ۱۴۰۵ بلاگ هیچ مطلبِ
     * تازه‌ای نگرفت. کرون هر روز سرِ ساعت اجرا می‌شد، «همه ساخته شده‌اند ✓»
     * می‌گفت و با کدِ **موفق** برمی‌گشت. پس:
     *
     *   ضربانِ کرون  → سبز (کرون که واقعاً می‌دوید)
     *   ردیابِ خطا   → خالی (هیچ استثنایی پرتاب نشد)
     *   چکِ صف‌ها     → وجود نداشت
     *
     * دوازده روز طول کشید تا کسی ببیند، و آن هم اتفاقی بود. **صفِ خالی شبیهِ
     * کارِ تمام‌شده است، نه شبیهِ خرابی** — و این تنها جایی است که فرقشان
     * گذاشته می‌شود.
     *
     * ⚠️ عمداً پیش‌نویسِ **آینده** را می‌شمارد، نه مطالبِ منتشرشده را. تعداد
     * منتشرشده هرگز کم نمی‌شود، پس چکی که آن را ببیند تا ابد سبز می‌مانَد —
     * همان تلهٔ «ستونِ همسایه به‌جای خودِ خرابی».
     */
    private function contentQueue(): array
    {
        try {
            $scheduled = Post::query()
                ->where('status', 'draft')
                ->where('published_at', '>', now())
                ->count();

            $published = Post::where('status', 'published')->count();
        } catch (\Throwable $e) {
            // جدول هنوز مهاجرت نشده — این چک نباید کلِ صفحهٔ سلامت را بخواباند
            return $this->row('content', true, 'ok', 'صف محتوا', 'جدول محتوا هنوز ساخته نشده.');
        }

        /*
         * ⚠️ «صف ته کشید» فقط وقتی معنا دارد که صفی بوده باشد.
         *
         * روی نصبِ تازه (و در تست) هیچ مطلبی وجود ندارد و این حالتِ **عادی**
         * است، نه خرابی. اگر این‌جا هشدار بدهیم، صفحهٔ سلامت روی هر نصبِ نو
         * قرمز می‌شود — و پایشگری که بی‌دلیل قرمز است، یاد می‌دهد قرمز را
         * نادیده بگیرند. آن‌وقت روزی که قرمزِ **واقعی** بیاید هم کسی نگاهش
         * نمی‌کند. (همان قاعدهٔ «اعلان فقط روی تغییرِ وضعیت» در §۳.)
         */
        if ($published === 0 && $scheduled === 0) {
            return $this->row('content', true, 'ok', 'صف محتوا', 'موتور محتوا روی این نصب استفاده نمی‌شود.');
        }

        $links = [['label' => 'تقویم انتشار', 'url' => '/admin/calendar']];

        if ($scheduled === 0) {
            return $this->row('content', false, 'fail', 'صف محتوا',
                'هیچ مطلبی برای انتشار زمان‌بندی نشده. برنامه‌های محتوا تمام شده‌اند یا تولید کار نمی‌کند — '
                .'بلاگ و پایگاه دانش از امروز ساکت می‌شوند.', $links);
        }

        // کمتر از یک هفته ذخیره یعنی وقتِ افزودن موضوعِ تازه است، نه وقتِ بحران
        if ($scheduled < 14) {
            return $this->row('content', false, 'warn', 'صف محتوا',
                "فقط {$scheduled} مطلب در صفِ انتشار مانده — کمتر از یک هفته. "
                .'به `resources/content/` موضوع اضافه کن.', $links);
        }

        $next = Post::where('status', 'draft')
            ->where('published_at', '>', now())->min('published_at');

        return $this->row('content', true, 'ok', 'صف محتوا',
            "{$scheduled} مطلب زمان‌بندی‌شده · بعدی: ".Carbon::parse($next)->format('Y-m-d H:i'));
    }
}
