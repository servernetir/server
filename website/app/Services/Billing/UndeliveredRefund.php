<?php

namespace App\Services\Billing;

use App\Models\CreditEntry;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Service;
use Illuminate\Support\Facades\DB;

/**
 * بازگشتِ خودکارِ وجه برای سرویسِ «پول‌گرفته و هرگز تحویل‌نشده» در لحظهٔ لغو.
 *
 * ═══ چرا (گزارشِ کارفرما — ۵ شهریور ۱۴۰۵) ═══
 *
 * هاستِ پایتونِ مشتری به‌خاطرِ سرورِ در دسترس‌نبودن تحویل نشد؛ مشتری لغو کرد و
 * مدیر مجبور شد **دستی** سرویس را لغو و **دستی** اعتبار بدهد. «چرا اتوماتیک
 * ریفاند نداریم؟»
 *
 * ═══ چرا در لحظهٔ «لغو» و نه لحظهٔ «شکستِ تحویل» ═══
 *
 * درسِ ثبت‌شدهٔ zhina.shop: خیلی از شکست‌های تحویل «نشنیدیم» هستند نه «نه» —
 * حساب آن‌طرف واقعاً ساخته شده و `provision:verify-failed` بعداً حلش می‌کند.
 * ریفاند در لحظهٔ شکست یعنی جبرانِ دوباره برای سرویسی که چند دقیقه بعد تحویل
 * می‌شود. لغو (تصمیمِ صریحِ مشتری یا مدیر) نقطهٔ برگشت‌ناپذیرِ درست است.
 *
 * ═══ قواعدِ پول ═══
 *
 * - فقط سرویسی که **هرگز** تحویل نشده: provision_status در
 *   {null, '', none, pending, failed, manual}. done/running/releasing یعنی
 *   چیزی آن‌طرف هست یا در جریان است — تصمیمِ مدیر، نه ریفاندِ خودکار.
 * - سرویسِ ساعتی (کیفِ پولی) جداست: پولش از اول در کیفِ پول است و متر فقط
 *   ساعتِ تحویل‌شده را کم می‌کند؛ مسیرِ خودش (cloud_hourly_refund) را دارد.
 * - مبلغ = `paid`ِ فاکتورهای همان سرویس، به همان ارز. هیچ عددِ حدسی.
 * - idempotent با ردیفِ CreditEntry به ازای هر فاکتور (reason=undelivered_refund،
 *   source=Invoice) — دو بار لغو/دو اجرای هم‌زمان، دو بار برنمی‌گردانَد.
 * - فاکتور «refunded» می‌خورَد و در دفترِ مالی recordInvoiceRefund می‌نشیند —
 *   وگرنه گزارشِ مالی درآمدی را نشان می‌دهد که برگشته.
 */
class UndeliveredRefund
{
    public const REASON = 'undelivered_refund';

    private const UNDELIVERED = [null, '', 'none', 'pending', 'failed', 'manual'];

    /** آیا این سرویس مشمولِ بازگشتِ خودکار است؟ (بدونِ هیچ نوشتنی) */
    public function eligible(Service $service): bool
    {
        if (\App\Services\Cloud\RobotCpuOrders::orderMayExist($service)) { return false; }
        if (\App\Services\Cloud\RobotGpuSales::orderMayExist($service)) {
            return false; // Do not refund a paid order while its supplier outcome is unresolved.
        }
        if ($service->billing_mode === 'hourly' || $service->hasCloudDeliveryEvidence()) {
            return false;
        }

        return in_array($service->provision_status, self::UNDELIVERED, true);
    }

    /**
     * بازگشتِ وجهِ فاکتورهای پرداخت‌شدهٔ سرویسِ تحویل‌نشده به کیفِ پول.
     *
     * @return int جمعِ مبلغِ برگشتی (واحدِ فرعیِ همان ارزها؛ برای گزارشِ متنی)
     */
    public function maybeRefund(Service $service, string $actor = 'system'): int
    {
        $total = DB::transaction(function () use ($service): int {
            $customer = Customer::whereKey($service->customer_id)->lockForUpdate()->first();
            $locked = Service::whereKey($service->getKey())->lockForUpdate()->first();
            if (! $customer || ! $locked || $locked->customer_id != $customer->id || ! $this->eligible($locked)) {
                return 0;
            }

            return $this->settleInvoices($locked, $customer);
        }, 3);

        if ($total > 0) {
            DB::afterCommit(function () use ($service, $actor, $total): void {
                $this->notifyCustomer($service, $actor, $total);
            });
        }

        return $total;
    }

    private function settleInvoices(Service $service, Customer $customer): int
    {
        $invoices = Invoice::where('service_id', $service->id)->where('customer_id', $customer->id)
            ->where('paid', '>', 0)->orderByRaw('COALESCE(paid_at, updated_at)')->orderBy('id')
            ->lockForUpdate()->get();
        if ($invoices->isEmpty()) {
            return 0;
        }

        // Older customer and staff cancellations issued a wallet receipt against
        // the service. Consume each amount once across its already-paid invoices.
        $serviceCredits = CreditEntry::where('customer_id', $customer->id)
            ->where('source_type', Service::class)->where('source_id', $service->id)
            ->where('reason', 'refund')->where('amount', '>', 0)->orderBy('id')->lockForUpdate()->get();
        $invoiceCredits = CreditEntry::where('customer_id', $customer->id)
            ->where('source_type', Invoice::class)->whereIn('source_id', $invoices->modelKeys())
            ->where('reason', self::REASON)->where('amount', '>', 0)->lockForUpdate()->get()->groupBy('source_id');
        $total = 0;
        foreach ($invoices as $invoice) {
            $currency = $invoice->currency_code ?: 'IRT';
            $receipts = $invoiceCredits->get($invoice->id, collect())->where('currency_code', $currency);
            $due = max(0, (int) $invoice->paid - (int) $receipts->sum('amount'));
            $paidAt = $invoice->paid_at ?? $invoice->updated_at;
            foreach ($serviceCredits as $receipt) {
                if ($due === 0 || $receipt->currency_code !== $currency || $paidAt->gt($receipt->created_at)) {
                    continue;
                }
                $matched = min($due, (int) $receipt->amount);
                $due -= $matched;
                $receipt->amount -= $matched; // Working allocation only. Original receipt stays immutable.
            }
            if ($invoice->status === 'refunded') {
                continue;
            }

            if ($due > 0) {
                CreditEntry::create([
                    'customer_id' => $customer->id, 'currency_code' => $currency,
                    'amount' => $due, 'balance_after' => $customer->creditBalance($currency) + $due,
                    'reason' => self::REASON, 'source_type' => Invoice::class, 'source_id' => $invoice->id,
                    'note' => 'بازگشت خودکار بابت لغو سرویس تحویل‌نشده شماره '.$service->id,
                ]);
                $total += $due;
            }
            $invoice->forceFill(['status' => 'refunded'])->save();
            app(\App\Services\Finance\BusinessLedger::class)->recordInvoiceRefund(
                $invoice, (int) $invoice->paid, 'بازپرداخت سفارش تحویل‌نشده شماره '.$service->id
            );
        }

        return $total;
    }

    private function notifyCustomer(Service $service, string $actor, int $total): void
    {
        try {
            \App\Models\ActivityLog::forService($service, 'terminate',
                __('ui.act_auto_refund', ['amount' => number_format($total)], $service->customer?->locale ?: 'fa'), $actor);
        } catch (\Throwable) {
        }

        try {
            $c = $service->customer;
            app()->setLocale($c->locale ?: 'fa');
            app(\App\Services\Notify\CustomerNotifier::class)->templated(
                $c, 'undelivered_refund', ['service' => $service->name],
                'سرویسِ «'.$service->name.'» تحویل نشد و لغو شد؛ مبلغِ پرداختی به‌صورت خودکار به کیفِ پولِ شما برگشت.'
            );
        } catch (\Throwable) {
        } finally {
            app()->setLocale(config('app.locale'));
        }
    }
}
