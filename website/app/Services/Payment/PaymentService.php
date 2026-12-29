<?php

namespace App\Services\Payment;

use App\Models\ActivityLog;
use App\Models\CreditEntry;
use App\Models\Domain;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Service;
use App\Services\Bale\Admin\AdminBaleRouter;
use App\Services\Cloud\VpsTcRenewal;
use App\Services\Finance\BusinessLedger;
use App\Services\Notify\AdminNotifier;
use App\Services\Notify\CustomerNotifier;
use App\Services\Notify\Notifier;
use App\Services\Provisioning\ManualLifecycleNotice;
use App\Services\Ticket\LicenseOrderTicket;
use App\Support\ErrorTracker;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * شروع و تسویهٔ پرداخت.
 *
 * تمام منطقی که «پول را جابه‌جا می‌کند» اینجاست و نه در کنترلر — چون این
 * منطق باید دقیقاً یک بار اجرا شود و کنترلر جای تضمین آن نیست.
 *
 * ═══ سه حمله/حادثه‌ای که این کلاس باید تاب بیاورد ═══
 *
 * ۱) رفرش صفحهٔ بازگشت. کاربر بعد از پرداخت F5 می‌زند. زرین‌پال کد ۱۰۱
 *    («قبلاً تأیید شده») می‌دهد. باید موفق نشان دهیم ولی **دوباره** به
 *    فاکتور اعتبار ندهیم.
 *
 * ۲) دو callback هم‌زمان. مرورگر و یک تب دیگر با هم برمی‌گردند. قفل سطر
 *    پرداخت + بررسی دوبارهٔ وضعیت **داخل** تراکنش، نه بیرونش.
 *
 * ۳) بیش‌پرداخت. تا کاربر در درگاه بود، فاکتور از راه دیگری تسویه شد.
 *    پول را پس نمی‌فرستیم و نادیده هم نمی‌گیریم — به اعتبار حسابش می‌رود.
 */
class PaymentService
{
    /** پنجرهٔ اعتبار یک تلاش پرداخت */
    private const WINDOW_MINUTES = 30;

    public function __construct(private GatewayRegistry $gateways) {}

    /**
     * شروع یک تلاش پرداخت.
     *
     * تلاش‌های نیمه‌کارهٔ قبلی همان فاکتور باطل می‌شوند تا فهرست پرداخت‌ها
     * پر از ردیف‌های سرگردان نشود و مشتری نتواند دو Authority فعال داشته باشد.
     */
    public function begin(Invoice $invoice, string $gatewayKey, Request $request): StartOutcome
    {
        $gateway = $this->gateways->get($gatewayKey);

        if ($gateway === null || ! $gateway->enabled() || ! app(PaymentVisibility::class)->allows($gatewayKey)) {
            return new StartOutcome(false, error: __('ui.iv_gw_unavailable'));
        }

        if (! $invoice->isPayable()) {
            return new StartOutcome(false, error: 'این فاکتور قابل پرداخت نیست.');
        }

        if ($invoice->currency_code !== $gateway->currency()) {
            return new StartOutcome(false, error: 'ارز این فاکتور با این درگاه نمی‌خواند.');
        }

        try {
            app(\App\Services\Domain\LiveDomainPricing::class)->assertInvoice($invoice);
            app(\App\Services\Provisioning\StorageOrderReadiness::class)->assertInvoice($invoice);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return new StartOutcome(false, error: collect($e->errors())->flatten()->first());
        }
        $check = \App\Services\Cloud\AezaRenewalReadiness::inspect($invoice);
        if ($check === false) { return new StartOutcome(false, error: __('panel.invoice_not_payable')); }
        $prepared = DB::transaction(function () use ($invoice, $gateway, $request, $check) {
            $invoice = Invoice::whereKey($invoice->id)->lockForUpdate()->firstOrFail();
            if (! \App\Services\Cloud\AezaRenewalReadiness::stillMatches($invoice, $check)) {
                return new StartOutcome(false, error: __('panel.invoice_not_payable'));
            }
            if (\App\Services\Billing\RobotGpuExpiry::paymentWindowClosed($invoice)
                || \App\Services\Cloud\RobotCheckout::closed($invoice)) {
                return new StartOutcome(false, error: __('panel.invoice_not_payable'));
            }
            app(\App\Services\Marketing\DiscountEngine::class)->assertPayable($invoice);
            $amount = $invoice->due();

            if ($amount < $gateway->minimum()) {
                return new StartOutcome(false, error: 'کمترین مبلغ قابل پرداخت '.number_format($gateway->minimum()).' تومان است.');
            }

            // تلاش‌های باز قبلی را ببند
            Payment::where('invoice_id', $invoice->id)
                ->whereIn('status', ['pending', 'redirected'])
                ->update(['status' => 'canceled', 'updated_at' => now()]);

            return Payment::create([
                'invoice_id' => $invoice->id,
                'customer_id' => $invoice->customer_id,
                'gateway' => $gateway->key(),
                'currency_code' => $invoice->currency_code,
                'amount' => $amount,
                'status' => 'pending',
                'expires_at' => now()->addMinutes(self::WINDOW_MINUTES),
                'ip' => $request->ip(),
                'user_agent' => substr((string) $request->userAgent(), 0, 255),
            ]);

        }, 5);
        if ($prepared instanceof StartOutcome) {
            return $prepared;
        }
        $payment = $prepared;

        $result = $gateway->start($payment, route('payment.callback', ['gateway' => $gateway->key()]));

        // The gateway call runs outside the transaction. A callback or a new
        // attempt can finish first; never save the stale model over that state.
        $changed = Payment::whereKey($payment->id)->where('status', 'pending')->update(
            $result->ok ? [
                'status' => 'redirected',
                'external_ref' => $result->externalRef,
            ] : [
                'status' => 'failed',
                'error_code' => self::clip($result->errorCode, 24),
                'error_message' => self::clip($result->error, 255),
            ]);
        $payment->refresh();

        if ($payment->isPaid()) {
            return new StartOutcome(true, payment: $payment,
                instructions: ['message' => __('panel.payment_success')]);
        }

        if (! $result->ok) {
            return new StartOutcome(false, error: $result->error);
        }

        if ($changed !== 1 || $payment->status !== 'redirected') {
            return new StartOutcome(false, payment: $payment,
                error: __('payment-security.attempt_closed'));
        }

        return new StartOutcome(true, payment: $payment, redirectUrl: $result->redirectUrl,
            instructions: $result->instructions);
    }

    /**
     * تسویه بعد از بازگشت از درگاه.
     *
     * @param  array<string,mixed>  $callback  پارامترهای بازگشت — داده، نه حکم
     */
    public function settle(Payment $payment, array $callback): SettleOutcome
    {
        // قبلاً تسویه شده؟ هیچ تماس دوباره‌ای با درگاه لازم نیست
        if ($payment->isPaid()) {
            return new SettleOutcome(true, $payment, alreadySettled: true);
        }

        if (! $payment->isVerifiable()) {
            return new SettleOutcome(false, $payment, error: 'مهلت این پرداخت تمام شده است. اگر مبلغ از حساب شما کم شده، با پشتیبانی تماس بگیرید.');
        }

        $gateway = $this->gateways->get($payment->gateway);

        if ($gateway === null) {
            return new SettleOutcome(false, $payment, error: 'درگاه این پرداخت شناخته نشد.');
        }

        $result = $gateway->verify($payment, $callback);

        if (! $result->paid) {
            Payment::whereKey($payment->id)
                ->whereIn('status', ['pending', 'redirected'])
                ->update([
                    'status' => $result->canceled ? 'canceled' : 'failed',
                    'error_code' => self::clip($result->errorCode, 24),
                    'error_message' => self::clip($result->error, 255),
                ]);
            $payment->refresh();

            if ($payment->isPaid()) {
                return new SettleOutcome(true, $payment, alreadySettled: true);
            }

            return new SettleOutcome(false, $payment, error: $payment->error_message ?? $result->error,
                canceled: $payment->status === 'canceled');
        }

        return $this->applyPaid($payment, $result);
    }

    /**
     * تسویهٔ پرداختی که ارائه‌دهنده خودش تأیید کرده — بدون verify.
     *
     * برای درگاه‌های وب‌هوکی مثل بله: وقتی SuccessfulPayment می‌رسد، بله
     * قبلاً پول را از کیف پول کاربر برداشته. پس verify معنی ندارد؛ همان
     * رویداد، خودِ تأیید است. همان applyPaid و همان ثبت درآمد استفاده می‌شود
     * تا هیچ منطق تسویهٔ موازی‌ای نباشد.
     */
    public function settleConfirmed(Payment $payment, ?string $refId, ?string $cardMask = null): SettleOutcome
    {
        if ($payment->isPaid()) {
            return new SettleOutcome(true, $payment, alreadySettled: true);
        }

        $outcome = $this->applyPaid($payment, VerifyResult::paid($refId, $cardMask));

        if ($outcome->ok && $outcome->payment !== null) {
            try {
                app(BusinessLedger::class)->recordPayment($outcome->payment);
            } catch (\Throwable $e) {
                Log::warning('ثبت درآمد بله در دفتر مالی انجام نشد', [
                    'payment' => $outcome->payment->id, 'error' => $e->getMessage(),
                ]);
            }
        }

        return $outcome;
    }

    /**
     * ثبت پرداخت موفق — تنها جایی که وضعیت فاکتور و اعتبار عوض می‌شود.
     *
     * همه‌چیز داخل یک تراکنش با قفل سطر است. بررسی «قبلاً paid شده؟» عمداً
     * **داخل** قفل تکرار می‌شود: بین بررسی بیرونی و رسیدن به اینجا، یک
     * درخواست موازی می‌تواند همین کار را کرده باشد.
     */
    private function applyPaid(Payment $payment, VerifyResult $result): SettleOutcome
    {
        $outcome = DB::transaction(function () use ($payment, $result) {
            /** @var Payment $fresh */
            $fresh = Payment::whereKey($payment->id)->lockForUpdate()->first();

            if ($fresh->isPaid()) {
                return new SettleOutcome(true, $fresh, alreadySettled: true);
            }

            $fresh->forceFill([
                'status' => 'paid',
                'ref_id' => $result->refId,
                'card_mask' => $result->cardMask,
                'fee' => $result->fee,
                'fee_type' => $result->feeType,
                'paid_at' => now(),
            ])->save();

            /** @var Invoice $invoice */
            $invoice = Invoice::whereKey($fresh->invoice_id)->lockForUpdate()->first();

            if (Schema::hasTable('marketing_redemptions') &&
                app(\App\Services\Marketing\DiscountEngine::class)->lateSettlement($invoice)) {
                if ($fresh->amount > 0) {
                    $this->credit($invoice->customer_id, $invoice->currency_code, $fresh->amount,
                        'adjustment', $fresh, 'پرداخت دیرهنگام پیشنهاد — مبلغ واقعی به اعتبار رفت؛ سفارش نیازمند تطبیق است');
                }
                DB::table('marketing_payment_reconciliations')->insertOrIgnore([
                    'payment_id' => $fresh->id, 'invoice_id' => $invoice->id,
                    'credited_amount' => $fresh->amount, 'currency_code' => $fresh->currency_code,
                    'created_at' => now(),
                ]);
                ErrorTracker::noteOnce('billing', 'Campaign payment requires reconciliation; actual funds credited.', 3600,
                    ['invoice' => $invoice->id, 'payment' => $fresh->id]);

                return new SettleOutcome(true, $fresh);
            }

            /*
            | 🔴 پول روی فاکتورِ **لغوشده** نباید بی‌صدا بخارد.
            |
            | مشتری می‌تواند ساعتِ ۷۱:۵۹ روی «پرداخت» بزند و درگاه چند دقیقه بعد
            | برگردد — یعنی بعد از اینکه کرونِ انقضا فاکتور را لغو کرده. تا امروز
            | این‌جا وضعیتِ فاکتور اصلاً پرسیده نمی‌شد: مبلغ روی `paid` می‌نشست و
            | `canceled` را به `paid` برمی‌گرداند، ولی سرویس چون `cancelled` است
            | از `! isDead()` رد نمی‌شود ⇒ پول گرفته شده، هیچ سرویسی تحویل نشده،
            | و هیچ خطایی هم تولید نمی‌شود.
            |
            | حالا کلِ مبلغ به **اعتبارِ** مشتری می‌رود: پول گم نمی‌شود، مشتری
            | می‌تواند با قیمتِ روز دوباره سفارش دهد و از همان اعتبار بپردازد،
            | و فاکتورِ لغوشده لغو می‌مانَد.
            */
            if (in_array($invoice->status, ['canceled', 'refunded'], true) && $fresh->amount > 0) {
                $this->credit(
                    $invoice->customer_id, $invoice->currency_code, $fresh->amount,
                    'adjustment', $invoice,
                    'پرداختِ فاکتورِ بسته‌شدهٔ '.$invoice->number.' — به اعتبارِ شما افزوده شد',
                );

                ErrorTracker::noteOnce('billing',
                    'پرداخت روی فاکتورِ لغوشده یا برگشت‌خورده نشست و به اعتبار رفت.', 900,
                    ['invoice' => $invoice->number]);

                return new SettleOutcome(true, $fresh);
            }

            $due = $invoice->due();
            $toInvoice = min($fresh->amount, $due);
            $surplus = $fresh->amount - $toInvoice;

            if ($toInvoice > 0) {
                $invoice->paid += $toInvoice;

                if ($invoice->due() === 0) {
                    $invoice->status = 'paid';
                    $invoice->paid_at = now();
                }

                $invoice->save();
            }

            // فاکتور «افزایش اعتبار» خودش پول را به دفتر می‌برد
            if ($invoice->kind === 'topup' && $toInvoice > 0) {
                $this->credit($invoice->customer_id, $invoice->currency_code, $toInvoice,
                    'topup', $invoice, 'افزایش اعتبار با پرداخت آنلاین');
            }

            // فاکتورِ یک سرویس تسویه شد → سرویس فعال/تمدید می‌شود. داخل همین
            // تراکنش، چون مشتری پول داده و سرویس باید حتماً فعال شود — نه
            // best-effort. تمدید سررسید را یک دوره جلو می‌برد.
            if ($invoice->status === 'paid' && $invoice->service_id !== null) {
                $service = Service::whereKey($invoice->service_id)->lockForUpdate()->first();

                // ⚠️ کلِ فعال‌سازی در try است: مشتری پول داده و پرداخت **باید** ثبت
                // شود. اگر این بخش خطا بدهد (مثلاً پس از یک دپلوی، بایت‌کدِ کهنهٔ
                // opcache باعثِ «متدِ ناموجود» شود)، قبلاً کلِ تراکنش برمی‌گشت:
                // ۵۰۰ به مشتری، فاکتور پرداخت‌نشده، سرویس ساخته‌نشده — بدترین حالت.
                // حالا خطا بلعیده و لاگ می‌شود و سرویس دستِ‌کم در صفِ تحویل می‌نشیند.
                try {
                    if (\App\Services\Billing\RcOrders::managed($service)) {
                        \App\Services\Billing\RcOrders::paid($service, $invoice);
                    } elseif ($service !== null && ! $service->isDead()) {
                        // سرویسی که روی سروری تحویل می‌شود و هنوز ساخته نشده →
                        // «در انتظار تحویل»؛ کرونِ provision:run آن را می‌سازد و بعد
                        // فعال می‌کند. تمدیدِ سرویسِ ازقبل‌تحویل‌شده یا سرویسِ صرفاً
                        // مالی (بدونِ سرور) مثلِ قبل مستقیم فعال می‌شود.
                        // نیازِ تحویل: سرور دارد (تحویلِ خودکار)، **پلنِ ابری دارد**
                        // (تحویلِ خودکار با API)، یا دامنه دارد (هاست که هنوز سرور
                        // نخورده → تحویلِ دستیِ ادمین). سرویسِ صرفاً مالی (بدونِ
                        // هیچ‌کدام، مثلِ پشتیبانی) مستقیم فعال می‌شود.
                        //
                        // 🔴 این‌جا سه بار به یک تله خوردیم و هر بار **بی‌صدا**:
                        // کد فرض می‌کرد «مقصدِ تحویل = server_id». سرورِ ابری پیش از
                        // خرید وجود ندارد، پس نه server_id دارد نه دامنه — و همین
                        // شرط، سرویس را مستقیم `active` می‌کرد با provision_status
                        // نال. کرونِ تحویل هم فقط `pending` را برمی‌دارد. نتیجه:
                        // مشتری پول می‌داد، هیچ خطایی در هیچ لاگی نبود، و سرور
                        // **هرگز** ساخته نمی‌شد.
                        //
                        // هر مسیرِ تحویلِ تازه‌ای که اضافه شد، باید **هر سه جا** به‌روز
                        // شود: همین شرط، UPDATEِ خامِ داخلِ catch پایین، و پرس‌وجوی
                        // کرون در RunProvisioning.
                        $autoDelivered = $service->server_id !== null || $service->isCloud();

                        /*
                        | 🔴 چهارمین بار به همان تله: **لایسنس**.
                        |
                        | سرویسِ لایسنس نه `server_id` دارد، نه پلنِ ابری، نه دامنه —
                        | چون روی IP فعال می‌شود. با شرطِ قبلی مستقیم `active`
                        | می‌شد: نه صفی، نه کاری برای اپراتور، نه هیچ ردی. مشتری
                        | پول می‌داد، پنلِ خودش می‌گفت «فعال»، و **هیچ‌کس نمی‌فهمید
                        | که باید لایسنسی ث��ت شود**. دقیقاً همان خرابیِ سرورِ ابری،
                        | از درِ چهارم.
                        |
                        | `server_ip` نشانهٔ درست است: فقط پکیجی آن را دارد که
                        | `requires_server_ip` داشته و مشتری در فرمِ سفارش پرش کرده.
                        */
                        $needsDelivery = $service->provision_status !== 'done'
                            && ($autoDelivered || filled($service->domain) || filled($service->server_ip));
                        if ($service->status === 'suspended') {
                            // Settlement extends the period; only verified restoration activates it.
                        } elseif ($needsDelivery) {
                            $service->status = 'awaiting_provision';
                            $service->provision_status = $autoDelivered ? 'pending' : 'manual';
                        } else {
                            $service->status = 'active';
                        }
                        // پیش از ثبتِ activated_at می‌سنجیم: اگر از قبل فعال بوده،
                        // این پرداخت «تمدید» است؛ وگرنه «فعال‌سازیِ اولِ» خرید.
                        $wasActivated = $service->activated_at !== null;
                        $supplierRenewal = $wasActivated && app(VpsTcRenewal::class)->applies($service);
                        $dedicatedAwaitingDelivery = (\App\Services\Cloud\RobotGpuSales::handles($service)
                            || \App\Services\Cloud\RobotCpuOrders::handles($service)) && ! $wasActivated && $needsDelivery;
                        if (! $dedicatedAwaitingDelivery) { $service->activated_at ??= now(); }
                        if ($service->isRecurring() && ! $supplierRenewal && ! $dedicatedAwaitingDelivery) {
                            // سررسیدِ بعدی از «پایانِ دورهٔ خریداری‌شده» جلو می‌رود، نه از
                            // لحظهٔ پرداخت. فاکتورِ تمدید چند روز پیش از سررسید صادر
                            // می‌شود؛ اگر از now() حساب می‌کردیم هر دوره چند روز کوتاه‌تر
                            // می‌شد و مشتری در سال بیش از ۱۲ ماه پول می‌داد (روی دورهٔ
                            // شش‌ماهه/سالانه این خطا ۶ و ۱۲ برابر می‌شد).
                            $anchor = $service->next_due_at ?? $service->activated_at ?? now();
                            $next = $service->nextDueFrom($anchor);

                            // اگر سرویس مدتی معلق/عقب‌افتاده بوده، تا آینده جلو می‌آید
                            // (حلقه کران‌دار است چون هر گام حداقل یک ماه جلو می‌رود)
                            $guard = 0;
                            $confirmedSuspension = $service->suspended_at !== null
                                && ! empty($service->provision_meta['billing_suspend']['confirmed_at'])
                                && $next !== null && $service->suspended_at->lte($next);
                            while ($confirmedSuspension && $next !== null && $next->isPast() && $guard++ < 120) {
                                $next = $service->nextDueFrom($next);
                            }

                            $service->next_due_at = $next;

                            // شمارندهٔ یادآوری برای دورهٔ تازه صفر می‌شود، وگرنه
                            // «۱ روز مانده»ِ دورهٔ قبل جلوی یادآوریِ دورهٔ بعد را
                            // می‌گرفت. تعلیقِ خودکار هم با پرداخت برداشته می‌شود
                            // (رفع تعلیق پس از ثبت قطعی پرداخت تلاش می‌شود؛ کرون مسیر تلاش مجدد است).
                            if (Schema::hasColumn('services', 'reminder_stage')) {
                                $service->reminder_stage = null;
                            }
                        }
                        $service->save();
                        if ($supplierRenewal) {
                            // Reserve locally in this transaction; the financial API runs after commit.
                            app(VpsTcRenewal::class)->queue($service, $invoice);
                        } elseif ($wasActivated && $service->isRecurring() && ! $service->isHourly()
                            && $service->cloudPlan?->provider === 'aeza') {
                            try {
                                \App\Console\Commands\AezaPaidRenewals::reserve($service, $invoice, $anchor);
                            } catch (\Throwable) {
                                \App\Support\ErrorTracker::noteOnce('billing', "Aeza renewal reservation failed #{$invoice->id}", 900, [], false);
                            }
                        }

                        // لاگِ سرویس‌محور: خرید (فعال‌سازیِ اول) یا تمدید. actor از
                        // زمینه: اگر مشتری در نشست باشد 'customer'، وگرنه (تمدیدِ
                        // خودکار از اعتبار/کرون) 'system'.
                        try {
                            ActivityLog::forService($service,
                                $supplierRenewal ? 'provision' : ($wasActivated ? 'renew' : 'purchase'),
                                $supplierRenewal
                                    ? 'پرداخت تمدید ثبت شد؛ تأیید دورهٔ زیرساخت در انتظار انجام است.'
                                    : ($wasActivated
                                    ? 'سرویس با پرداختِ فاکتور تمدید شد'.($service->next_due_at ? ' (سررسیدِ بعدی: '.$service->next_due_at->format('Y-m-d').')' : '')
                                    : 'سرویس با پرداختِ فاکتور فعال شد'),
                                auth('customer')->check() ? 'customer' : 'system');
                        } catch (\Throwable) {
                            // لاگ نباید تسویه را بشکند
                        }

                        /*
                        | 🔴 تمدیدِ سرویسی که تحویلش **دستی** است، خودش یک کارِ
                        | انسانیِ تازه می‌سازد.
                        |
                        | تا امروز این‌جا فقط سررسید جلو می‌رفت و تنها ردش اعلانِ
                        | عمومیِ «پرداختِ موفق» بود که از تمدیدِ هاست فرقی ندارد.
                        | یعنی لایسنسِ بالادست تمدید نمی‌شد و پنلِ مشتریِ
                        | **پول‌داده** در دورهٔ تازه قفل می‌شد.
                        |
                        | ⚠️ فقط روی تمدید (`$wasActivated`)، نه خریدِ اول: آن یکی
                        | از قبل `provision_status='manual'` می‌گیرد و در صفِ
                        | تحویل دیده می‌شود. دو نشانه برای یک کار، صف را شلوغ
                        | می‌کند و ردیفِ واقعی را گم.
                        */
                        if ($wasActivated) {
                            app(ManualLifecycleNotice::class)
                                ->flag($service, 'renew');
                        }
                    }
                } catch (\Throwable $e) {
                    // پرداخت سرِجایش می‌ماند؛ فقط فعال‌سازی مشکل داشت.
                    Log::error('فعال‌سازیِ سرویس پس از پرداخت خطا داد', [
                        'invoice' => $invoice->id,
                        'service' => $invoice->service_id,
                        'error' => $e::class.': '.mb_substr($e->getMessage(), 0, 300),
                    ]);

                    // ⚠️ `laravel.log` روی cPanel عملاً خواندنی نیست (نه SSH
                    // داریم نه نمایشگری در پنل). این خط همان رویداد را به
                    // ردیابِ خطا هم می‌دهد تا در /admin/errors دیده شود —
                    // وگرنه «پول گرفته شد، سرویس فعال نشد» جایی ثبت می‌شد که
                    // هیچ‌کس نمی‌بیند.
                    ErrorTracker::note('payment', $e, [
                        'invoice' => $invoice->id,
                        'service' => $invoice->service_id,
                    ]);

                    // حداقلِ لازم تا کرونِ provision:run سرویس را بسازد و مشتری
                    // معطل نماند — با UPDATEِ خام تا هیچ متد/کستی نتواند باز خطا بدهد.
                    try {
                        if ($invoice->service_id !== null) {
                            // NULL != 'done' در SQL نتیجه‌اش NULL است، نه true —
                            // بدونِ whereNull ردیفِ تازه (با provision_status نال)
                            // هرگز به‌روزرسانی نمی‌شد.
                            $base = fn () => DB::table('services')
                                ->where('id', $invoice->service_id)
                                ->whereNotIn('status', Service::DEAD_STATUSES)
                                ->where(fn ($q) => $q->whereNull('provision_status')
                                    ->orWhere('provision_status', '!=', 'done'));

                            // تحویلِ خودکار (سرورِ خودمان **یا** سرورِ ابری) → صفِ
                            // کرون؛ بقیه → صفِ دستیِ ادمین.
                            //
                            // ⚠️ اگر ستونِ ابری روی این نصب نباشد (مهاجرتِ نزده)،
                            // پرس‌وجوی خام خطا می‌دهد و **هیچ** ردیفی به‌روز
                            // نمی‌شود — یعنی همان خرابیِ بی‌صدا از راهِ دیگر. پس
                            // اول وجودِ ستون را می‌سنجیم.
                            $hasCloud = Schema::hasColumn('services', 'cloud_plan_id');

                            $base()->where(function ($q) use ($hasCloud) {
                                $q->whereNotNull('server_id');

                                if ($hasCloud) {
                                    $q->orWhereNotNull('cloud_plan_id');
                                }
                            })->update([
                                'status' => 'awaiting_provision', 'provision_status' => 'pending', 'updated_at' => now(),
                            ]);

                            $manual = $base()->whereNull('server_id');

                            if ($hasCloud) {
                                $manual->whereNull('cloud_plan_id');
                            }

                            $manual->update([
                                'status' => 'awaiting_provision', 'provision_status' => 'manual', 'updated_at' => now(),
                            ]);
                        }
                    } catch (\Throwable) {
                    }
                }
            }

            /*
            | فاکتورِ **دامنه** تسویه شد → دامنه به صفِ ثبت می‌رود.
            |
            | 🔴 این‌جا هیچ تماسِ شبکه‌ای انجام نمی‌شود و این عمدی است. اگر ثبت را
            | داخلِ همین تراکنش می‌گذاشتیم، یک کندیِ رجیسترار باعثِ timeoutِ
            | وب‌هوکِ درگاه می‌شد، درگاه پرداخت را ناموفق فرض می‌کرد و پول
            | برمی‌گشت — در حالی که دامنه ثبت شده است. همان درسی که
            | `provision:run` برای سرور داد.
            |
            | فقط پرچمِ وضعیت زده می‌شود؛ کرونِ `domains:provision` کارِ واقعی را
            | می‌کند و خودش هم قفلِ اتمی و استعلامِ «قبلاً ثبت شده؟» دارد.
            |
            | ⚠️ ستون `domain_id` روی نصبِ مهاجرت‌نخورده وجود ندارد. بدونِ این
            | سنجش، هر پرداختِ **سرویس** هم با «ستون ناموجود» می‌ترکید — یعنی
            | یک قابلیتِ تازه، مسیرِ پولِ موجود را می‌خواباند.
            */
            try {
                $hasDomainCol = Schema::hasColumn('invoices', 'domain_id');

                if ($hasDomainCol && $invoice->status === 'paid' && $invoice->domain_id !== null) {
                    /*
                    | 🔴 فاکتورِ **تمدید** — مسیری که کاملاً وجود نداشت.
                    |
                    | دامنهٔ فعال `provision_status='done'` دارد، پس شرطِ زیر
                    | (`none` → `pending`) هرگز به آن نمی‌خورد و پرداختِ تمدید
                    | بی‌صدا هیچ کاری نمی‌کرد: پول گرفته می‌شد، فاکتور «پرداخت‌شده»
                    | می‌شد، و دامنه همچنان منقضی می‌شد.
                    |
                    | ⚠️ صفِ تمدید و صفِ ثبت با `status` از هم جدا می‌شوند
                    | (`active` در برابرِ `pending`)، پس `domains:provision` این
                    | ردیف را برنمی‌دارد و دامنه دوباره **خریده** نمی‌شود.
                    |
                    | ⚠️ `done` → `pending` و نه هر وضعیتی: اگر تمدیدی در جریان
                    | باشد (`running`) یا در صفِ دستی (`manual`)، یک پرداختِ دوم
                    | روی همان فاکتور نباید قفل را باز کند.
                    */
                    DB::table('domains')
                        ->where('id', $invoice->domain_id)
                        ->where('status', 'active')
                        ->where('provision_status', 'done')
                        ->update([
                            'provision_status' => 'pending',
                            'provision_tries' => 0,
                            'updated_at' => now(),
                        ]);

                    /*
                    | 🔴 فاکتورِ **بازیابی** — دامنهٔ منقضی (شهریور ۱۴۰۵).
                    |
                    | پرداختِ فاکتورِ دامنهٔ `expired` یعنی مشتری نجاتش را
                    | خریده. صفِ بازیابی (`awaitingRestore`) روی همین
                    | `expired + pending` سوار است — مجموعهٔ بی‌اشتراک با ثبت
                    | (`pending`) و تمدید (`active`). همان قیدِ `done`: پرداختِ
                    | دوم وسطِ بازیابیِ در جریان قفل را باز نمی‌کند.
                    */
                    DB::table('domains')
                        ->where('id', $invoice->domain_id)
                        ->where('status', 'expired')
                        ->where('provision_status', 'done')
                        ->update([
                            'provision_status' => 'pending',
                            'provision_tries' => 0,
                            'updated_at' => now(),
                        ]);

                    DB::table('domains')
                        ->where('id', $invoice->domain_id)
                        ->whereNotIn('status', Domain::DEAD_STATUSES)
                        /*
                        | 🔴 فقط از `none` به `pending`. عمداً `!= 'done'` نیست.
                        |
                        | یک پرداختِ دوم روی همان فاکتور (بیش‌پرداخت، تلاشِ دوبارهٔ
                        | درگاه، یا وب‌هوکِ تکراری) با شرطِ قبلی وضعیتِ `running` را
                        | به `pending` برمی‌گرداند — یعنی درست وسطِ ثبت، قفلِ اتمی
                        | باز می‌شود و اجرای بعدیِ کرون **همان دامنه را دوباره
                        | می‌خرد**. و `manual` را هم از صفِ آدم بیرون می‌کشید و به
                        | کرون برمی‌گرداند، که همان دامنهٔ مشکل‌دار را بی‌پایان
                        | تلاش می‌کرد.
                        */
                        ->where('provision_status', 'none')
                        ->update([
                            'provision_status' => 'pending',
                            'updated_at' => now(),
                        ]);
                }
            } catch (\Throwable $e) {
                // پرداخت سرِجایش می‌ماند؛ فقط صف‌گذاری مشکل داشت.
                ErrorTracker::note('payment', $e, [
                    'invoice' => $invoice->id,
                    'domain' => $invoice->domain_id ?? null,
                ]);
            }

            // بیش‌پرداخت: تا کاربر در درگاه بود فاکتور از راه دیگری بسته شد.
            // پول نه برمی‌گردد نه گم می‌شود — به اعتبارش می‌نشیند.
            if ($surplus > 0) {
                $this->credit($fresh->customer_id, $fresh->currency_code, $surplus,
                    'adjustment', $fresh, 'مازاد پرداخت فاکتور '.$invoice->number);

                Log::info('بیش‌پرداخت به اعتبار منتقل شد', [
                    'payment' => $fresh->id, 'surplus' => $surplus,
                ]);
            }

            return new SettleOutcome(true, $fresh, alreadySettled: $result->alreadyVerified);
        });

        // ثبت درآمد در دفتر مالی کسب‌وکار — بیرون از تراکنش پرداخت، چون
        // نباید بتواند تسویه‌ای که موفق شده را برگرداند. idempotent است، پس
        // اگر این settle قبلاً هم اجرا شده باشد، درآمد دوباره ثبت نمی‌شود.
        // نگهبان ready() یعنی اگر جدول هنوز ساخته نشده، پرداخت نمی‌شکند.
        if ($outcome->ok && $outcome->payment !== null) {
            // Settlement is already committed. A supplier timeout leaves its period pending.
            if (($renewalInvoice = $outcome->payment->invoice) !== null) {
                // Credit/gift/bank-review callers may still own an outer transaction.
                // afterCommit defers the supplier purchase until that transaction succeeds.
                if (DB::transactionLevel() > 0) {
                    DB::afterCommit(fn () => app(VpsTcRenewal::class)->process($renewalInvoice->fresh()));
                } else {
                    app(VpsTcRenewal::class)->process($renewalInvoice);
                }
                \App\Services\Billing\BillingLifecycleActions::afterPayment($renewalInvoice);
                $outcome->payment->unsetRelation('invoice');
            }
            try {
                app(BusinessLedger::class)->recordPayment($outcome->payment);
            } catch (\Throwable $e) {
                Log::warning('ثبت درآمد در دفتر مالی انجام نشد', [
                    'payment' => $outcome->payment->id, 'error' => $e->getMessage(),
                ]);
            }

            /*
            | تیکتِ سفارشِ لایسنس — بیرونِ تراکنش، مثلِ دفترِ مالی.
            |
            | صفحهٔ محصول وعده می‌دهد «نتیجه در تیکتِ اختصاصیِ همان سفارش اعلام
            | می‌شود»؛ این تنها جایی است که آن وعده را واقعی می‌کند. سرویسِ
            | لایسنس هیچ صفِ تحویلی ندارد، پس بی‌این تیکت مشتری در سکوت
            | می‌مانْد و اپراتور هم هیچ کارِ قابلِ‌دیدنی نمی‌گرفت.
            |
            | ⚠️ خودش idempotent است و هرگز throw نمی‌کند — یک خطای تیکت نباید
            | تسویه‌ای که انجام شده را خراب کند.
            */
            if (($svcForTicket = $outcome->payment->invoice?->service) !== null) {
                if (!\App\Services\Billing\RcOrders::managed($svcForTicket)) LicenseOrderTicket::openFor($svcForTicket);
            }

            /*
            | «تبدیلِ سرورِ ساعتی به دوره‌ای» که منتظرِ همین افزایشِ اعتبار بود.
            |
            | بیرونِ تراکنش، مثلِ دفترِ مالی: پول تا این‌جا در کیفِ مشتری نشسته و
            | هر شکستِ تبدیل فقط یعنی پول در کیف می‌مانَد — نه برگشتِ تسویه.
            | خودش هرگز throw نمی‌کند و idempotent است (سرویسِ تبدیل‌شده دیگر
            | ساعتی نیست). چرا فاکتورِ افزایشِ اعتبار و نه فاکتورِ سرویس:
            | docblockِ `HourlyCycleConverter`.
            */
            if (\App\Services\Cloud\RobotCheckout::funding($outcome->payment->invoice)) {
                $fundingId = (int) $outcome->payment->invoice_id;
                if (DB::transactionLevel() > 0) {
                    DB::afterCommit(fn () => \App\Services\Cloud\RobotCheckout::settled($fundingId));
                } else {
                    \App\Services\Cloud\RobotCheckout::settled($fundingId);
                }
                $outcome->payment->unsetRelation('invoice');
            } elseif ($outcome->payment->invoice?->kind === 'topup') {
                app(\App\Services\Cloud\HourlyCycleConverter::class)
                    ->runPending((int) $outcome->payment->customer_id);
            }

            // اعلان تأیید پرداخت — پیامک و بله. فقط تسویهٔ واقعی، نه تکرار
            // (رفرش صفحه یا رویداد دوبارهٔ بله) — alreadySettled این را می‌گیرد.
            if (! $outcome->alreadySettled && ($customer = $outcome->payment->customer) !== null) {
                try {
                    app(CustomerNotifier::class)->event(
                        $customer,
                        'paid',
                        ['amount' => number_format($outcome->payment->amount)],
                        'پرداخت شما به مبلغ '.number_format($outcome->payment->amount).' تومان با موفقیت ثبت شد.',
                    );

                    /*
                    | «تمدید شد» — رویدادی که تا امروز وجود نداشت.
                    |
                    | ⚠️ فقط وقتی سرویس **از قبل فعال** بوده. پرداختِ سفارشِ
                    |    تازه «تمدید» نیست و پیامِ «تا فلان تاریخ تمدید شد»
                    |    برای کسی که تازه خریده گیج‌کننده است.
                    */
                    $svc = $outcome->payment->invoice?->service;

                    if ($svc !== null && !\App\Services\Billing\RcOrders::managed($svc) && $svc->status === 'active' && $svc->next_due_at !== null
                        && ! app(VpsTcRenewal::class)->pending($svc)
                        && (! app(VpsTcRenewal::class)->applies($svc)
                            || (int) data_get($svc->provision_meta, 'vpstc_last_renewal.invoice_id') === (int) $outcome->payment->invoice_id)) {
                        app(Notifier::class)->fire(
                            'renewed',
                            $customer,
                            ['service' => $svc->name, 'until' => sdate($svc->next_due_at)],
                            '✅ سرویسِ «'.$svc->name.'» تمدید شد و تا '.sdate($svc->next_due_at).' فعال است.',
                            [], url('/admin/customers/'.$customer->id), '✅',
                        );
                    }
                } catch (\Throwable) {
                    // اعلان هرگز تسویه را نمی‌شکند
                }

                // لاگ به زبان و ارزِ خودِ مشتری — کال‌بکِ درگاه لوکالِ او را ندارد
                $prevLoc = app()->getLocale();

                try {
                    app()->setLocale($customer->locale ?: 'fa');
                    ActivityLog::record($customer->id, 'payment',
                        __('ui.act_payment', [
                            'amount' => invoice_money($outcome->payment->amount, $outcome->payment->currency_code ?? 'IRT'),
                            'gw' => $outcome->payment->gateway ?? '',
                        ]), null, 'customer');
                } finally {
                    app()->setLocale($prevLoc);
                }

                // اعلان به **مدیر**: پول رسید. بیرونِ تراکنش و در try، تا خطای
                // بله/SMTP نتواند تسویه‌ای که موفق شده را برگرداند.
                try {
                    $inv = $outcome->payment->invoice;

                    app(AdminNotifier::class)->event('پرداختِ موفق', [
                        'مشتری' => $customer->displayName().' ('.$customer->code.')',
                        'مبلغ' => fa_num(number_format((int) $outcome->payment->amount)).' تومان',
                        'درگاه' => $outcome->payment->gateway,
                        'فاکتور' => $inv?->number,
                        'بابت' => $inv?->service?->name ?? ($inv?->kind === 'topup' ? 'افزایش اعتبار' : null),
                        'پیگیری' => $outcome->payment->ref_id,
                    ], null, '💰', [[
                        ['text' => '👤 پروفایلِ مشتری', 'data' => AdminBaleRouter::CB_PREFIX.'c:'.$customer->id],
                    ]]);
                } catch (\Throwable) {
                }
            }
        }

        return $outcome;
    }

    /** یک سطر دفتر اعتبار با موجودیِ پس از آن */
    private function credit(int $customerId, string $currency, int $amount, string $reason, $source, string $note): void
    {
        $balance = (int) CreditEntry::where('customer_id', $customerId)
            ->where('currency_code', $currency)
            ->sum('amount');

        CreditEntry::create([
            'customer_id' => $customerId,
            'currency_code' => $currency,
            'amount' => $amount,
            'balance_after' => $balance + $amount,
            'reason' => $reason,
            'source_type' => $source::class,
            'source_id' => $source->id,
            'note' => $note,
        ]);
    }

    /**
     * متنِ خطای درگاه را به اندازهٔ ستون ببُر.
     *
     * 🔴 `error_code` ۲۴ و `error_message` ۲۵۵ نویسه است و MariaDB در حالتِ
     * strict به‌جای بریدن، خطای «Data too long» می‌دهد. یعنی پیامِ ردِ کمی
     * بلندِ یک درگاه (اسنپ‌پی متنِ فارسی برمی‌گرداند) به‌جای «پرداخت انجام
     * نشد» صفحهٔ ۵۰۰ می‌شد. SQLite طول را چک نمی‌کند، پس تست‌ها این را نمی‌دیدند.
     */
    private static function clip(?string $text, int $max): ?string
    {
        return $text === null ? null : mb_substr($text, 0, $max);
    }
}

final readonly class StartOutcome
{
    public function __construct(
        public bool $ok,
        public ?Payment $payment = null,
        public ?string $redirectUrl = null,
        public ?array $instructions = null,
        public ?string $error = null,
    ) {}
}

final readonly class SettleOutcome
{
    public function __construct(
        public bool $ok,
        public ?Payment $payment = null,
        public ?string $error = null,
        /** پرداخت از قبل تسویه بود — موفق است ولی چیزی دوباره اعمال نشد */
        public bool $alreadySettled = false,
        public bool $canceled = false,
    ) {}
}
