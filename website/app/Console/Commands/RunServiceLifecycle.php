<?php

namespace App\Console\Commands;

use App\Mail\TemplateMail;
use App\Models\ActivityLog;
use App\Models\Invoice;
use App\Models\Service;
use App\Services\Billing\BillingLifecycleActions;
use App\Services\Billing\BillingRunMonitor;
use App\Services\Billing\ComplimentaryServices;
use App\Services\Billing\RenewalTerms;
use App\Services\Notify\AdminNotifier;
use App\Services\Notify\CustomerNotifier;
use App\Services\Notify\Notifier;
use App\Services\Provisioning\ProvisioningService;
use App\Support\ErrorTracker;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;

/**
 * چرخهٔ کاملِ تمدیدِ سرویس — یادآوری، تعلیقِ خودکار، مهلتِ ۳۰ روزه.
 *
 * هر پنج دقیقه اجرا می‌شود و برای **هر** سرویسِ دوره‌ای (هاست، دامنه، سرورِ
 * اختصاصی، هر چیزی که فاکتورِ دوره‌ای دارد) این مسیر را می‌رود:
 *
 *   ۷ روز مانده  → یادآوری + مطمئن‌شدن از وجودِ فاکتورِ تمدید
 *   ۳ روز مانده  → یادآوری
 *   ۱ روز مانده  → یادآوریِ آخر
 *   سررسید گذشت و پرداخت نشد → **تعلیقِ خودکار** + اعلان به مشتری و مدیر
 *   ۳۰ روز پس از تعلیق → به مدیر می‌گوییم «تصمیم بگیر» (terminate دستیِ خودش)
 *   پرداخت شد          → رفعِ تعلیق روی سرور + صفرکردنِ شمارندهٔ یادآوری
 *
 * ═══ قواعدِ طراحی ═══
 *
 * • **idempotent**: ستونِ reminder_stage جلوی پیامِ تکراری را می‌گیرد. اگر کرون
 *   روزی چند بار اجرا شود، مشتری چند بار «۳ روز مانده» نمی‌گیرد.
 * • terminate برای قراردادهای قبلی هرگز خودکار نیست. فقط قرارداد جدید
 *   GPU فیزیکی با پذیرش ثبت‌شده و اخطارهای قطعی، سیاست مستقل دارد.
 * • خطای یک سرویس نباید بقیه را زمین بزند: هر سرویس در try/catch خودش است.
 * • تماسِ شبکه‌ای (تعلیق روی WHM) بیرونِ هر تراکنش است.
 */
class RunServiceLifecycle extends Command
{
    protected $signature = 'services:lifecycle
        {--dry : فقط گزارش بده، هیچ‌چیز را عوض نکن}
        {--grace=30 : چند روز پس از تعلیق به مدیر بگوییم تصمیم بگیرد}';

    protected $description = 'یادآوریِ تمدید، تعلیقِ خودکارِ سرویسِ پرداخت‌نشده و اعلانِ مهلتِ پایان‌یافته';

    /** مراحلِ یادآوری — از دور به نزدیک */
    private const STAGES = [7, 3, 1];

    public function handle(
        CustomerNotifier $customers,
        AdminNotifier $admin,
        ProvisioningService $provisioner,
    ): int {
        if (! Schema::hasTable('services') || ! Schema::hasColumn('services', 'reminder_stage')) {
            $this->warn('ستون‌های چرخهٔ تمدید ساخته نشده‌اند؛ اول مهاجرت را اجرا کنید.');

            return self::SUCCESS;
        }

        $dry = (bool) $this->option('dry');
        $graceDays = max(1, (int) $this->option('grace'));

        $today = now(RenewalTerms::timezone())->startOfDay();

        $services = Service::query()
            ->customerRecurring(true)
            ->whereIn('status', ['active', 'suspended'])
            ->with('customer')
            ->get();

        $stats = ['reminded' => 0, 'suspended' => 0, 'restored' => 0, 'grace' => 0, 'errors' => 0, 'pending' => 0, 'terminated' => 0];

        foreach ($services as $service) {
            try {
                $this->handleOne($service, $today, $graceDays, $dry, $stats, $customers, $admin, $provisioner);
            } catch (\Throwable $e) {
                $stats['errors']++;
                // یک سرویسِ خراب نباید کلِ کرون را بخواباند
                Log::error('چرخهٔ تمدیدِ سرویس خطا داد', [
                    'service' => $service->id,
                    'error' => $e::class.': '.mb_substr($e->getMessage(), 0, 200),
                ]);
            }
        }

        $this->info(sprintf(
            'یادآوری: %d · تعلیق: %d · رفعِ تعلیق: %d · اعلانِ مهلت: %d · خاتمه GPU اختصاصی: %d%s',
            $stats['reminded'], $stats['suspended'], $stats['restored'], $stats['grace'],
            $stats['terminated'],
            $dry ? '  (آزمایشی — چیزی عوض نشد)' : ''
        ));

        if (! $dry) {
            BillingRunMonitor::record('services:lifecycle', $stats['errors'], $stats);
        }

        return $stats['errors'] > 0 ? self::FAILURE : self::SUCCESS;
    }

    private function handleOne(
        Service $service,
        Carbon $today,
        int $graceDays,
        bool $dry,
        array &$stats,
        CustomerNotifier $customers,
        AdminNotifier $admin,
        ProvisioningService $provisioner,
    ): void {
        if ($service->hasUnverifiedBillingTerms() || \App\Services\Licenses\RcOrders::pending($service)) { return; }
        $complimentary = app(ComplimentaryServices::class);
        if ($complimentary->applies($service)) {
            if (! $dry) {
                $complimentary->renew($service);
            }

            return;
        }

        if ($service->isInternalInfrastructure()) {
            return;
        }
        $supplierRenewal = app(\App\Services\Cloud\VpsTcRenewal::class);
        if ($supplierRenewal->pending($service)) {
            // Paid periods awaiting upstream confirmation are not unpaid renewals.
            if ($dry) {
                $stats['pending']++;
                return;
            }
            $invoice = Invoice::find(data_get($service->provision_meta, 'vpstc_renewal.invoice_id'));
            if (! $invoice || ! $supplierRenewal->process($invoice)) {
                $stats['errors']++;
                return;
            }
            $service->refresh();
        }
        if ($service->next_due_at === null) {
            $stats['errors']++;
            if (! $dry) {
                ErrorTracker::noteOnce('billing', 'سرویس دوره‌ای #'.$service->id.' سررسید ندارد؛ بررسی سابقه و ترمیم لازم است.', 86400, ['service' => $service->id]);
            }

            return;
        }
        $due = Carbon::parse($service->next_due_at->toDateString(), RenewalTerms::timezone());
        $daysLeft = (int) $today->diffInDays($due, false);
        $unpaid = $this->openInvoice($service);
        $supplierDue = $daysLeft >= 0 && RenewalTerms::supplierDue($service, $unpaid);
        // Use the verified supplier calendar for advance notices only. Never enter
        // the overdue branch based on a stale projection or a date without a time.
        if ($daysLeft > 0 && $daysLeft <= 10 && $service->cloudPlan?->provider === 'aeza') {
            $planned = RenewalTerms::plannedCutoff($service, $service->cloudInstance);
            if ($planned && (!$unpaid || $unpaid->due_at?->eq($planned))) {
                $noticeDay = $planned->copy()->timezone(RenewalTerms::timezone())->startOfDay();
                $daysLeft = max(0, (int) $today->diffInDays($noticeDay, false));
            }
        }
        $dedicatedGpu = \App\Services\Cloud\RobotGpuSales::handles($service);
        if ($dedicatedGpu && $daysLeft < 0) {
            $outcome = app(\App\Services\Billing\RobotGpuExpiry::class)->expire($service, $dry);
            if ($outcome !== 'unchanged') {
                $stats[$outcome === 'review' ? 'errors' : ($outcome === 'terminated' ? 'terminated' : 'pending')]++;
            }
            return;
        }

        // ── ۱) پرداخت شد و سرویس معلق بود → برگردانش ────────────────────────
        if ($service->status === 'suspended' && ! empty($service->provision_meta['staff_suspend'])) {
            return; // An operator must explicitly lift an abuse/security suspension.
        }

        if ($unpaid === null && $daysLeft >= 0
            && ($service->suspended_at !== null || \App\Services\Billing\ManagedVmBilling::pending($service))) {
            if (! $dry) {
                $outcome = BillingLifecycleActions::restorePaid($service, $provisioner);
                if ($outcome !== 'confirmed') {
                    $stats[$outcome === 'failed' ? 'errors' : 'pending']++;

                    return;
                }
            }
            $stats['restored']++;

            return;
        }

        // ── ۲) سررسید نگذشته → یادآوریِ ۷/۳/۱ روز ───────────────────────────
        if ($daysLeft >= 0 && ! $supplierDue) {
            if ($daysLeft <= 7 && $unpaid === null && ! $dry) {
                $unpaid = RenewalTerms::ensureInvoice($service);
            }
            $stage = $this->stageFor($daysLeft);

            if ($stage === null) {
                return;
            }

            // فقط اگر این مرحله (یا نزدیک‌ترش) قبلاً نرفته باشد
            $sent = $service->reminder_stage;
            if ($sent !== null && (int) $sent <= $stage) {
                return;
            }

            if (! $dry) {
                // ۷ روز مانده: مطمئن شو فاکتورِ تمدید هست (اگر نبود، بساز)
                if ($stage === 7 && $unpaid === null) {
                    RenewalTerms::ensureInvoice($service);
                    $unpaid = $this->openInvoice($service);
                }

                if ($dedicatedGpu) {
                    if (! app(\App\Services\Billing\RobotGpuExpiry::class)->remind($service, $unpaid, $stage)) {
                        $stats['errors']++;
                        ErrorTracker::noteOnce('billing', 'Dedicated GPU renewal notice could not be verified for #'.$service->id, 3600);
                        return;
                    }
                } else {
                    $this->remindCustomer($service, $unpaid, $stage, $customers);
                    $service->forceFill(['reminder_stage' => $stage])->save();
                }
            }

            $stats['reminded']++;

            return;
        }

        // ── ۳) سررسید گذشته ────────────────────────────────────────────────
        $daysOverdue = $supplierDue ? 0 : abs($daysLeft);

        // A missed invoice job must not leave an overdue service running indefinitely.
        if ($unpaid === null) {
            if ($dry) {
                return;
            }
            $unpaid = RenewalTerms::ensureInvoice($service);
            if ($unpaid === null) {
                return;
            }
        }

        /*
        | «موعدِ پرداخت رسید» — رویدادی که تا امروز وجود نداشت.
        |
        | یادآوری‌های ۷/۳/۱ روز **پیش** از سررسید می‌روند. ولی لحظه‌ای که سررسید
        | واقعاً گذشت و پرداخت نشد، هیچ پیامی نمی‌رفت تا روزِ تعلیق. یعنی مشتری
        | بینِ «۱ روز مانده» و «سرویس‌تان قطع شد» هیچ خبری نداشت.
        |
        | ⚠️ فقط **یک بار**، در همان روزِ اول. `reminder_stage = 0` نشانهٔ
        |    «اعلانِ سررسید رفته» است — بی‌این، هر اجرای روزانه یک پیام
        |    می‌فرستاد و مشتری روزی یکی می‌گرفت تا روزِ تعلیق.
        */
        if ($daysOverdue === 1 && ($service->reminder_stage === null || (int) $service->reminder_stage !== 0)) {
            if (! $dry) {
                app(Notifier::class)->fire(
                    'payment_due',
                    $service->customer,
                    [
                        'number' => (string) $unpaid->number,
                        'amount' => fa_num(number_format((int) $unpaid->total)).' تومان',
                        'days' => fa_num($daysOverdue),
                        'link' => console_lroute('account.invoices'),
                    ],
                    '⏳ سررسیدِ سرویسِ «'.$service->name.'» گذشت و فاکتورش هنوز پرداخت نشده. '
                    .'برای جلوگیری از قطعِ سرویس، همین حالا پرداخت کنید: '.console_lroute('account.invoices'),
                    ['سرویس' => $service->name],
                    $service->customer ? url('/admin/customers/'.$service->customer->id) : null,
                    '⏳',
                );

                $service->forceFill(['reminder_stage' => 0])->save();
            }
            $stats['reminded']++;
        }

        // ۳-الف) هنوز معلق نشده → تعلیقِ خودکار
        if ($service->status !== 'suspended' || $service->suspended_at === null
            || empty($service->provision_meta['billing_suspend']['confirmed_at'])) {
            if (! $dry) {
                $previouslyConfirmed = ! empty($service->provision_meta['billing_suspend']['confirmed_at']);
                $outcome = BillingLifecycleActions::run($service, 'suspend', $provisioner);
                if ($outcome !== 'confirmed') {
                    $stats[$outcome === 'failed' ? 'errors' : 'pending']++;

                    return;
                }

                $service->forceFill([
                    'status' => 'suspended',
                    'suspended_at' => $previouslyConfirmed ? ($service->suspended_at ?? now()) : now(),
                ])->save();

                $customers->templated($service->customer, 'suspended',
                    ['service' => $service->name],
                    '⚠️ سرویسِ «'.$service->name.'» به‌دلیلِ پرداخت‌نشدنِ فاکتورِ تمدید موقتاً غیرفعال شد. '
                    .'اطلاعات و فایل‌هایتان محفوظ است؛ با پرداختِ فاکتور بلافاصله برمی‌گردد.');

                $this->alertAdmin($admin, $service, 'سرویس به‌خاطرِ عدمِ تمدید غیرفعال شد', '⛔');

                ActivityLog::forService($service, 'suspend',
                    __('ui.act_auto_suspend', ['days' => $daysOverdue], $service->customer?->locale ?: 'fa'), 'system');
            }
            $stats['suspended']++;

            return;
        }

        // ۳-ب) مهلتِ ۳۰ روزه تمام شد → یک‌بار به مدیر بگو تصمیم بگیرد
        $suspendedDays = $service->suspended_at->copy()->startOfDay()->diffInDays($today);

        if ($suspendedDays >= $graceDays && $service->grace_alert_at === null) {
            if (! $dry) {
                /*
                | 🔴 حساس‌ترین اعلانِ کلِ سامانه: پس از حذف، دادهٔ مشتری
                |    **برنمی‌گردد**.
                |
                | تا امروز فقط مدیر خبردار می‌شد و مشتری هیچ هشداری نمی‌گرفت —
                | یعنی کسی که فاکتورش را فراموش کرده بود، بی‌آنکه بداند، در
                | آستانهٔ ازدست‌دادنِ همیشگیِ سایتش بود. آخرین فرصتِ او همین
                | پیام است.
                */
                app(Notifier::class)->fire(
                    'data_deletion_due',
                    $service->customer,
                    ['service' => $service->name, 'days' => fa_num($graceDays)],
                    '🗑 سرویسِ «'.$service->name.'» '.fa_num($graceDays).' روز است معلق مانده. '
                    .'اگر تا اطلاعِ ثانوی تمدید نشود، **داده‌هایش برای همیشه حذف می‌شود** و '
                    .'قابلِ بازگردانی نخواهد بود. برای جلوگیری، همین حالا فاکتور را پرداخت کنید: '
                    .console_lroute('account.invoices'),
                    ['وضعیت' => 'مهلتِ '.fa_num($graceDays).' روزه تمام شد — تصمیمِ حذف با شماست'],
                    $service->customer ? url('/admin/customers/'.$service->customer->id) : null,
                    '🗑',
                );

                $service->forceFill(['grace_alert_at' => now()])->save();
            }
            $stats['grace']++;
        }
    }

    /** فاکتورِ بازِ همین سرویس (پرداخت‌نشده) */
    private function openInvoice(Service $service): ?Invoice
    {
        return RenewalTerms::openInvoice($service);
    }

    /** کدام مرحلهٔ یادآوری به این تعدادِ روزِ باقی‌مانده می‌خورد؟ */
    private function stageFor(int $daysLeft): ?int
    {
        foreach (self::STAGES as $s) {
            if ($daysLeft === $s) {
                return $s;
            }
        }

        return null;
    }

    /** یادآوری به مشتری از هر سه کانال (پیامک/بله + ایمیل) */
    private function remindCustomer(Service $service, ?Invoice $invoice, int $stage, CustomerNotifier $customers): void
    {
        $when = $stage === 1 ? 'فردا' : $stage.' روز دیگر';
        $amount = $invoice ? fa_num(number_format((int) $invoice->total)).' تومان' : null;

        $text = '⏰ سرویسِ «'.$service->name.'» '.$when.' سررسید می‌شود'
            .($amount ? ' (مبلغِ تمدید: '.$amount.')' : '').'. '
            .'برای جلوگیری از قطعِ سرویس، از پنل کاربری پرداخت کنید: '
            .console_lroute('account.invoices');

        // متنِ الگو (اگر مدیر نوشته باشد) + ایمیلِ برنددار. پیش از این، این
        // مهم‌ترین ایمیلِ چرخهٔ مالی — «پرداخت کن وگرنه سرورت می‌خوابد» — با
        // `Mail::raw` می‌رفت: بی‌لوگو، بی‌RTL، شبیهِ اسپم.
        $mailed = $customers->templated($service->customer, 'expiring', [
            'service' => $service->name,
            'days' => fa_num($stage),
            'amount' => $amount ?? '—',
            'link' => console_lroute('account.invoices'),
        ], $text);

        // اگر الگویی برای ایمیل نبود (یا ارسالش نشد)، همان یادآوریِ سادهٔ قبلی
        // می‌رود. یادآوریِ مالی نباید به وجودِ یک ردیف در دیتابیس بند باشد —
        // نرسیدنش یعنی مشتری بی‌خبر می‌مانَد و سرویسش قطع می‌شود.
        // ⚠️ برای مشتریِ en/tr همین پشتیبان هم به زبانِ خودش می‌رود — پشتیبانِ
        // فارسی برای او همان «ایمیلِ نامفهوم»ی است که این چرخه برای رفعش ساخته شد.
        try {
            if (! $mailed && filled($service->customer?->email)) {
                $locale = in_array($service->customer->locale, ['en', 'tr'], true)
                    ? $service->customer->locale : 'fa';

                $subject = $locale === 'fa'
                    ? 'یادآوریِ تمدید — '.$service->name
                    : trans('ui.ntf_expiring_s', ['service' => $service->name, 'days' => (string) $stage], $locale);
                $body = $locale === 'fa' ? $text : trans('ui.ntf_expiring_b', [
                    'service' => $service->name,
                    'days' => (string) $stage,
                    'amount' => $invoice ? number_format((int) $invoice->total).' IRT' : '—',
                    'link' => console_lroute('account.invoices'),
                ], $locale);

                Mail::mailer('smtp')->to($service->customer->email)
                    ->send(new TemplateMail($subject, nl2br(e($body)), $locale));
            }
        } catch (\Throwable) {
        }
    }

    /** اعلانِ مدیر با جزئیاتی که برای تصمیم لازم دارد */
    private function alertAdmin(AdminNotifier $admin, Service $service, string $title, string $emoji): void
    {
        $c = $service->customer;

        $admin->event($title, [
            'مشتری' => trim(($c?->displayName() ?? '—').' ('.($c?->code ?? '—').')'),
            'سرویس' => $service->name,
            'دامنه' => $service->domain,
            'دوره' => $service->cycleLabel(),
            'مبلغ' => fa_num(number_format((int) $service->total())).' تومان',
            'سررسید' => sdate($service->next_due_at),
            'تلفن' => $c?->phone,
        ], $c ? url('/admin/customers/'.$c->id) : null, $emoji);
    }
}
