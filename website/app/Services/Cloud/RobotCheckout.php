<?php

namespace App\Services\Cloud;

use App\Http\Controllers\Account\CloudStoreController;
use App\Models\{CloudPlan, CreditEntry, Customer, Invoice, InvoiceItem, Payment, Service};
use App\Services\Finance\Wallet;
use App\Services\Payment\PaymentService;
use App\Support\RobotFundingCopy;
use Illuminate\Support\Facades\{Cache, DB};
use Illuminate\Support\Str;

/** Single paid order writer for instant wallet purchases and confirmed shortfall payments. */
final class RobotCheckout
{
    public const MAX_FUNDING = 500_000_000;
    private const KIND = 'dedicated-funding-v1';

    public function __construct(private RobotAuction $catalog, private RobotCpuOrders $orders, private Wallet $wallet) {}

    public function images(array $quote): array
    {
        $images = $quote['dist'];
        if (str_starts_with($quote['provider_ref'], 'market-') && in_array('Rescue system', $images, true)) {
            $images = array_unique(array_merge(['Debian 13 base', 'Debian 12 base', 'Ubuntu 24.04 LTS base'], $images));
        }
        return array_values($images);
    }

    public function amount(array $q): array
    {
        $base = $q['monthly_irt'] + $q['setup_irt'];
        $pct = CloudStoreController::taxPercent();
        $tax = (int) round($base * $pct / 100);
        return [$pct, $tax, $base + $tax];
    }

    public function denial(Customer $customer): ?string
    {
        return $this->orders->denial($customer)
            ?? (app(CloudFraudGuard::class)->check($customer)['hold'] ? 'blocked' : null);
    }

    public function shortfall(int $balance, int $total): int
    {
        $due = max(0, $total - max(0, $balance));
        // No rounding up or charging more than the displayed order total.
        return $due > 0 && $due < 1000 ? $total : $due;
    }

    public static function funding(?Invoice $invoice): bool
    {
        return $invoice?->kind === 'topup' && data_get($invoice->supplier_quote, 'type') === self::KIND;
    }

    private static function signature(array $terms): string
    {
        ksort($terms);
        return hash_hmac('sha256', self::KIND.':'.json_encode($terms, JSON_THROW_ON_ERROR), (string) config('app.key'));
    }

    private static function intent(Invoice $invoice): ?array
    {
        $meta = $invoice->supplier_quote;
        $terms = $meta['terms'] ?? null;
        if (!self::funding($invoice) || !is_array($terms) || ($meta['state'] ?? null) !== 'waiting'
            || !is_string($meta['signature'] ?? null) || !hash_equals(self::signature($terms), $meta['signature'])
            || $terms['invoice'] !== (int)$invoice->id || $terms['customer'] !== (int)$invoice->customer_id
            || $invoice->currency_code !== 'IRT' || $invoice->service_id || $invoice->domain_id || $invoice->supplier_account_id
            || $terms['due'] !== (int)$invoice->total || $invoice->total !== $invoice->subtotal
            || $invoice->tax || $invoice->discount || $terms['expires'] <= now()->timestamp) {
            return null;
        }
        return $terms;
    }

    public static function closed(Invoice $invoice): bool
    {
        return self::funding($invoice) && (!self::intent($invoice) || !$invoice->isPayable() || (int)$invoice->paid !== 0);
    }

    public function submit(array $q, array $input, array $consent): array
    {
        return DB::transaction(function () use ($q,$input,$consent) {
            [$cid,$offer,$fingerprint,$pct,$total,, $due] = $consent;
            $customer = Customer::lockForUpdate()->findOrFail($cid);
            if ($this->denial($customer) || Cache::get('robot-consent:'.$input['token']) !== $consent
                || $due !== $this->shortfall($this->wallet->availableOf($cid,'IRT',true), $total)
                || $due > self::MAX_FUNDING || !$this->catalog->plan($q)) {
                throw new \DomainException('Offer changed');
            }
            if (str_starts_with($q['provider_ref'],'market-') && \App\Models\CloudProviderOperation::where(
                'operation_key',hash('sha256','robot-cpu:claim:'.$q['provider_ref']))->lockForUpdate()->first()) {
                throw new \DomainException('Inventory already claimed');
            }
            $intent = ['customer'=>(int)$cid, 'offer'=>$offer, 'fingerprint'=>$fingerprint, 'tax'=>$pct,
                'ref'=>$q['provider_ref'], 'location'=>$q['provider_location'], 'image'=>$input['image'],
                'account'=>app(HetznerRobotClient::class)->accountFingerprint(), 'total'=>$total, 'due'=>$due,
                'request'=>hash('sha256',$input['token']), 'accepted_at'=>now()->toIso8601String(),
                'expires'=>now()->addMinutes(15)->timestamp, 'locale'=>app()->getLocale()];
            // Never silently bind a normal wallet refill to a server. An unpaid invoice reserves no hardware.
            $previous = Invoice::whereCustomerId($cid)->where('kind','topup')->where('status','unpaid')
                ->whereNotNull('supplier_quote')->where('issued_at','>=',now()->subMinutes(16))
                ->where('supplier_quote->terms->offer',$offer)->lockForUpdate()->get();
            foreach ($previous as $bill) {
                if (!($old = self::intent($bill))) { continue; }
                if ($due && $old['due'] === $due && $old['fingerprint'] === $fingerprint && $old['image'] === $input['image']
                    && $old['total'] === $total && $old['account'] === $intent['account']) {
                    return [null, $bill->id];
                }
                // A stale funding link can only credit the wallet, even if its gateway returns later.
                $this->finish($bill, null);
            }
            if (!$due) { return $this->purchase($customer,$q,$intent); }
            $locale = $intent['locale'];
            $bill = Invoice::create(['customer_id'=>$cid,'kind'=>'topup','currency_code'=>'IRT','subtotal'=>$due,
                'tax'=>0,'total'=>$due,'status'=>'unpaid','issued_at'=>now(),'due_at'=>now()->addMinutes(15),
                'note'=>RobotFundingCopy::note($locale)]);
            $intent['invoice'] = (int)$bill->id;
            $bill->update(['supplier_quote'=>['type'=>self::KIND,'state'=>'waiting','terms'=>$intent,'signature'=>self::signature($intent)]]);
            InvoiceItem::create(['invoice_id'=>$bill->id,'title'=>RobotFundingCopy::title($locale),
                'description'=>mb_substr($q['cpu'].' · '.$q['dc'].' · '.$intent['image'],0,180),
                'quantity'=>1,'unit_price'=>$due,'line_total'=>$due]);
            return [null, $bill->id];
        });
    }

    private function finish(Invoice $bill, ?int $orderId): void
    {
        $meta = $bill->supplier_quote;
        $meta['state'] = $orderId ? 'ordered' : 'credit_only';
        $meta['service_invoice'] = $orderId;
        $bill->update(['supplier_quote'=>$meta]);
    }

    /** Called only after committed gateway settlement. Replays cannot reuse the same funding invoice. */
    public static function settled(int $id): void
    {
        if (DB::transactionLevel() !== 0) { return; }
        try {
            $lock = Cache::lock('dedicated-funding:'.$id,180);
            $lock->get(fn () => app(self::class)->resume($id));
        } catch (\Throwable $e) {
            logger()->warning('Dedicated funding review required',['invoice'=>$id,'type'=>$e::class]);
        }
    }

    private function resume(int $id): void
    {
        $bill = Invoice::find($id);
        if (!self::funding($bill) || $bill->status !== 'paid' || data_get($bill->supplier_quote,'state') !== 'waiting') { return; }
        $terms = self::intent($bill);
        $q = null;
        if ($terms && $terms['account'] === app(HetznerRobotClient::class)->accountFingerprint()) {
            // Supplier read outside all financial transactions, independent of the public feed TTL.
            $q = $this->catalog->review($terms['ref'], $terms['location']);
        }
        $result = DB::transaction(function () use ($bill,$terms,$q) {
            $cid = $bill->customer_id;
            $c = Customer::lockForUpdate()->findOrFail($cid);
            $live = Invoice::lockForUpdate()->findOrFail($bill->id);
            if ($live->status !== 'paid' || !self::funding($live) || (int)$live->customer_id !== (int)$cid
                || data_get($live->supplier_quote,'state') !== 'waiting') { return null; }
            $current = self::intent($live);
            if (!$current || !$terms || $current !== $terms || !$q || !$live->paid_at || $live->paid !== $live->total
                || $live->paid_at->timestamp >= $terms['expires'] || $q['id'] !== $terms['offer']
                || $q['fingerprint'] !== $terms['fingerprint'] || !in_array($terms['image'],$this->images($q),true)
                || $this->amount($q)[0] !== $terms['tax'] || $this->amount($q)[2] !== $terms['total']
                || $this->denial($c) || $this->wallet->availableOf($cid,'IRT',true) < $terms['total']
                || !Payment::where('invoice_id',$live->id)->where('customer_id',$cid)->where('currency_code','IRT')
                    ->where('status','paid')->where('gateway','!=','credit')->where('amount',$live->total)->exists()
                || !CreditEntry::where('customer_id',$cid)->where('source_type',Invoice::class)->where('source_id',$live->id)
                    ->where('currency_code','IRT')->where('reason','topup')->where('amount',$live->total)->exists()) {
                $this->finish($live,null);
                return null;
            }
            try {
                // A lost auction or pricing mismatch rolls back every order write, not the gateway credit.
                $order = DB::transaction(fn () => $this->purchase($c,$q,$terms));
            } catch (\DomainException $e) {
                $this->finish($live,null);
                return null;
            }
            $this->finish($live,$order[1]);
            return $order[0];
        });
        if ($result) { app(RobotFulfillment::class)->advance($result,true); }
    }

    /** Recover committed receipts if the callback process was interrupted. */
    public static function recover(): void
    {
        try {
            $ids = Invoice::where('kind','topup')->where('status','paid')->whereNotNull('supplier_quote')
                ->where('paid_at','>=',now()->subDay())->where('supplier_quote->type',self::KIND)
                ->where('supplier_quote->state','waiting')->orderBy('paid_at')->limit(4)->pluck('id');
            foreach ($ids as $id) { self::settled((int)$id); }
        } catch (\Throwable $e) {
            logger()->warning('Dedicated funding queue unavailable',['type'=>$e::class]);
        }
    }

    private function purchase(Customer $c, array $q, array $intent): array
    {
        $cid = (int)$c->id;
        $orders = $this->orders;
        $wallet = $this->wallet;
        $total = $intent['total'];
        $pct = $intent['tax'];
        $plan = $this->catalog->plan($q);
        if (!$plan || !$this->images($q) || !DB::transactionLevel()) { throw new \DomainException('Offer unavailable'); }
        if (str_starts_with($q['provider_ref'],'market-') && \App\Models\CloudProviderOperation::where(
            'operation_key',hash('sha256','robot-cpu:claim:'.$q['provider_ref']))->lockForUpdate()->first()) {
            // A previously claimed machine may briefly reappear in the supplier feed.
            throw new \DomainException('Inventory already claimed');
        }
        if (!$plan->exists) {
            if (!str_starts_with($q['provider_ref'],'market-') || CloudPlan::whereProvider('hetzner-robot')
                ->whereProviderRef($q['provider_ref'])->lockForUpdate()->first()) {
                throw new \DomainException('Inventory changed');
            }
            // Only persist a new SKU in the same transaction as a paid, exact order.
            $plan->saveOrFail();
        }
        $p = CloudPlan::query()->sellable(true)->whereKey($plan->id)
            ->where('provider','hetzner-robot')->where('provider_ref',$q['provider_ref'])
            ->where('provider_location',$q['provider_location'])->lockForUpdate()->firstOrFail();
        if ($p->admin_disabled || !$p->isMetal() || $p->gpu_model || $p->gpu_count ||
            $this->denial($c) ||
            $wallet->availableOf($cid,'IRT',true) < $total ||
            Service::whereCustomerId($cid)->where('provision_meta->robot_request',$intent['request'])->exists() ||
            (str_starts_with($q['provider_ref'],'market-') && Service::where('cloud_plan_id',$plan->id)
                ->whereNotIn('status',Service::DEAD_STATUSES)->lockForUpdate()->first())) {
            throw new \DomainException('Unavailable offer');
        }
        $p->forceFill(array_intersect_key($q, array_flip(['cost_eur_cents','setup_eur_cents'])));
        $p->price_irt = $q['monthly_irt'];
        if ($p->setupIrt() !== $q['setup_irt']) { throw new \DomainException('Pricing changed'); }
        $label = 'Dedicated · '.$q['cpu'].' · '.$q['dc'];
        $s = Service::create(['customer_id'=>$cid,'name'=>mb_substr($label,0,145),
            'description'=>$q['ram'].' GB · '.$q['disk'],'currency_code'=>'IRT','price'=>$q['monthly_irt'],
            'tax_percent'=>$pct,'cycle'=>'monthly','status'=>'pending','cloud_plan_id'=>$p->id,
            'cloud_image_key'=>Str::slug($intent['image']),'cloud_addons'=>[]]);
        $i = app(CloudStoreController::class)->issueOrderInvoice($s,$p,$label);
        if ((int)$i->total !== $total) { throw new \DomainException('Invoice changed'); }
        $i->update(['note'=>$s->name]);
        $i->items()->oldest('id')->firstOrFail()->update(['title'=>$s->name]);
        $contract = $orders->sign($s,$i,$q+['image_ref'=>$intent['image'],'accepted_at'=>$intent['accepted_at']]);
        $s->forceFill(['provision_meta'=>['robot_cpu'=>$contract,'robot_request'=>$intent['request']]])->save();
        if (app(CloudFraudGuard::class)->check($c)['hold']) { throw new \DomainException('Review required'); }
        $wallet->debit($cid,'IRT',$total,'invoice_payment',$i,'پرداخت فاکتور '.$i->number.' از اعتبار');
        $ref = 'credit-inv-'.$i->id;
        $payment = Payment::create(['external_ref'=>$ref,'invoice_id'=>$i->id,'customer_id'=>$cid,
            'gateway'=>'credit','currency_code'=>'IRT','amount'=>$total,'status'=>'redirected']);
        if (!app(PaymentService::class)->settleConfirmed($payment,$ref)->ok || $i->refresh()->status!=='paid'
            || $s->refresh()->status!=='awaiting_provision' || $s->provision_status!=='pending'
            || !RobotCpuOrders::signed($s) || data_get($s->provision_meta,'robot_cpu.signature') !== $contract['signature']) {
            throw new \DomainException('Payment not completed');
        }
        // Rental starts only when the exact machine is ready.
        $s->forceFill(['activated_at'=>null,'next_due_at'=>null])->save();
        return [$s, $i->id];
    }
}
