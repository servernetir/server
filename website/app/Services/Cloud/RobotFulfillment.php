<?php

namespace App\Services\Cloud;

use App\Models\CloudInstance;
use App\Models\CloudProviderOperation;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Service;
use App\Services\Billing\UndeliveredRefund;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

final class RobotFulfillment
{
    private const POLL = 'robot-cpu:receipts:v1';

    public function __construct(private RobotCpuOrders $orders) {}

    /** Only the paid provisioning worker may allow a new purchase. */
    public function advance(Service $service, bool $create = false): bool
    {
        if (! RobotCpuOrders::handles($service) || DB::transactionLevel() !== 0) {
            return false;
        }
        try {
            $result = $this->orders->advance($service, $create);
            if ($result['state'] === 'cancelled') {
                $this->refundCancelled($service);
            }
            return $result['state'] === 'ready';
        } catch (\Throwable) {
            // A failed settlement stays in the manual queue. Never promote a
            // transport error, ambiguous POST or a failed refund to success.
            Log::warning('robot.cpu.reconciliation_required', ['service_id' => (int) $service->id]);
            return false;
        }
    }

    private function refundCancelled(Service $expected): void
    {
        if (! RobotCpuOrders::signed($expected)) {
            return;
        }
        $contract = $expected->provision_meta['robot_cpu'];
        DB::transaction(function () use ($contract) {
            $customer = Customer::whereKey($contract['customer_id'])->lockForUpdate()->first();
            $s = Service::whereKey($contract['service_id'])->lockForUpdate()->first();
            if (! $customer || ! $s || $s->status !== 'awaiting_provision' || $s->provision_status !== 'manual'
                || ! RobotCpuOrders::signed($s) || $s->provision_meta['robot_cpu']['signature'] !== $contract['signature']
                || $s->activated_at || $s->provisioned_at || $s->cancelled_at || $s->hasCloudDeliveryEvidence()
                || CloudInstance::where('service_id', $s->id)->lockForUpdate()->first()) {
                return;
            }

            // Before the supplier POST, no journal exists. Afterwards only the
            // exact transaction cancelled with no machine can justify a credit.
            $op = $this->orders->operation($s);
            if ($op && ! RobotCpuOrders::cancelledReceipt($s, CloudProviderOperation::whereKey($op->id)->lockForUpdate()->firstOrFail())) {
                return;
            }
            $bills = Invoice::where('service_id', $s->id)->where('paid', '>', 0)->lockForUpdate()->get();
            $invoice = $bills->first();
            if ($bills->count() !== 1 || (int) $invoice->id !== $contract['invoice_id']
                || (int) $invoice->customer_id !== $contract['customer_id'] || $invoice->kind !== 'service'
                || $invoice->currency_code !== 'IRT' || $invoice->status !== 'paid' || ! $invoice->paid_at
                || (int) $invoice->paid !== (int) $invoice->total || (int) $invoice->paid < 1
                || (int) $invoice->total !== $contract['monthly_irt'] + $contract['setup_irt'] + (int) $invoice->tax) {
                return;
            }

            // The common refund writer owns wallet, invoice, ledger and notice.
            // If settlement did not commit, leave the order in review.
            app(UndeliveredRefund::class)->maybeRefund($s);
            if ($invoice->refresh()->status !== 'refunded') {
                throw new \RuntimeException('Physical server refund not settled.');
            }
            $s->forceFill(['status' => 'cancelled', 'cancelled_at' => now(), 'next_due_at' => null])->save();
        }, 3);
    }

    /** At most two fresh receipt reads per minute. Rotate fairly over pending orders. */
    public function poll(): int
    {
        if (! Cache::add(self::POLL.':tick', 1, 55)) {
            return 0;
        }
        RobotCheckout::recover();
        $cursor = (int) Cache::get(self::POLL.':cursor', 0);
        $pending = Service::query()->where('status', 'awaiting_provision')->where('provision_status', 'running')
            ->whereNotNull('cloud_plan_id')->whereNotNull('provision_meta->robot_cpu->signature')
            ->whereNull('activated_at')->whereNull('provisioned_at')->whereNull('cancelled_at');
        $rows = $pending->orderByRaw('CASE WHEN id > ? THEN 0 ELSE 1 END', [$cursor])->orderBy('id')->limit(2)->get();
        $count = 0;
        foreach ($rows as $s) {
            Cache::put(self::POLL.':cursor', (int) $s->id, 86400);
            if (! RobotCpuOrders::signed($s) || ! $this->orders->operation($s)) {
                continue;
            }
            $this->advance($s, false);
            $count++;
        }
        return $count;
    }
}
