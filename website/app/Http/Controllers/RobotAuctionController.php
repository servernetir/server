<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Account\CloudStoreController;
use App\Http\Middleware\ConsoleHost;
use App\Models\{CloudPlan, Customer, Payment, Service};
use App\Services\Cloud\{CloudFraudGuard, RobotAuction, RobotCpuOrders, RobotFulfillment};
use App\Services\Finance\Wallet;
use App\Services\Payment\PaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Cache, DB};
use Illuminate\Support\Str;

final class RobotAuctionController extends Controller
{
    public function index(Request $request, RobotAuction $catalog)
    {
        $feed = $request->boolean('feed');
        if ($feed && Cache::add('robot-auction:feed-tick', 1, 25)) {
            try { $catalog->refresh(); } catch (\Throwable) { /* Stale snapshots expire independently. */ }
        }
        $market = $catalog->snapshot();
        $response = $feed ? response()->json($market)->header('X-Robots-Tag', 'noindex')
            : response()->view('dedicated-auction', compact('market'));
        return $response->header('Cache-Control', 'private, no-store');
    }

    private function images(array $quote): array
    {
        $images = $quote['dist'];
        if (str_starts_with($quote['provider_ref'], 'market-') && in_array('Rescue system', $images, true)) {
            $images = array_unique(array_merge(['Debian 13 base', 'Debian 12 base', 'Ubuntu 24.04 LTS base'], $images));
        }
        return array_values($images);
    }

    private function amount(array $q): array
    {
        $base = $q['monthly_irt'] + $q['setup_irt'];
        $pct = CloudStoreController::taxPercent();
        $tax = (int) round($base * $pct / 100);
        return [$pct, $tax, $base + $tax];
    }

    private function expired()
    {
        $locale = app()->getLocale();
        return redirect()->to(ConsoleHost::siteUrl(($locale === 'fa' ? '' : '/'.$locale).'/dedicated/auction'))
            ->withErrors(['offer'=>__('ui.cvb_live_price_changed')]);
    }

    private function allowed(Customer $customer, RobotCpuOrders $orders): bool
    {
        return $orders->eligible($customer) && !app(CloudFraudGuard::class)->check($customer)['hold'];
    }

    public function confirm(Request $request, string $offer, RobotAuction $catalog, RobotCpuOrders $orders, Wallet $wallet)
    {
        $customer = $request->user('customer');
        $quote = $catalog->lookup($offer);
        if (!$quote || !$catalog->plan($quote)) { return $this->expired(); }
        $eligible = $this->allowed($customer, $orders);
        $balance = $wallet->availableOf($customer->id);
        [$pct, $tax, $total] = $this->amount($quote);
        $images = $this->images($quote);
        $action = ConsoleHost::panelUrl($request->path());
        $token = bin2hex(random_bytes(24));
        if ($eligible && $balance >= $total) {
            Cache::put('robot-consent:'.$token, [$customer->id, $offer, $quote['fingerprint'], $pct, $total, $images], 180);
        }
        return response()->view('robot-confirm', compact('quote','images','action','token','balance','eligible','tax','total'))
            ->header('Cache-Control','private, no-store')->header('X-Robots-Tag','noindex');
    }

    public function place(Request $request, string $offer, RobotAuction $catalog, RobotCpuOrders $orders, Wallet $wallet)
    {
        $input = $request->validate(['token'=>'required|string|regex:/^[0-9a-f]{48}$/D',
            'accepted'=>'required|accepted','image'=>'required|string|max:80']);
        $cid = $request->user('customer')->id;
        $nonce = $input['token'];
        $key = 'robot-consent:'.$nonce;
        $lock = Cache::lock($key.':submit', 180);
        if (!$lock->get()) { return $this->expired(); }
        try {
            $consent = Cache::get($key);
            $row = $catalog->lookup($offer);
            if (!$row || ($consent[0] ?? null) !== $cid || $consent[1] !== $offer ||
                !$this->allowed($request->user('customer'), $orders)) { return $this->expired(); }
            $q = $catalog->review($row['provider_ref'], $row['provider_location']);
            if (!$q || $q['id'] !== $offer) { return $this->expired(); }
            [$pct, $tax, $total] = $this->amount($q);
            if ([$cid, $offer, $q['fingerprint'], $pct, $total, $this->images($q)] !== $consent ||
                !in_array($input['image'], $consent[5], true)) { return $this->expired(); }
            $plan = $catalog->plan($q);
            if (!$plan) { return $this->expired(); }
            $order = DB::transaction(function () use ($cid,$plan,$q,$orders,$wallet,$pct,$total,$input,$nonce,$consent,$key) {
                $c = Customer::lockForUpdate()->findOrFail($cid);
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
                    !$this->allowed($c, $orders) || Cache::get($key) !== $consent ||
                    $wallet->availableOf($cid,'IRT',true) < $total ||
                    Service::whereCustomerId($cid)->where('provision_meta->robot_request',hash('sha256',$nonce))->exists() ||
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
                    'cloud_image_key'=>Str::slug($input['image']),'cloud_addons'=>[]]);
                $i = app(CloudStoreController::class)->issueOrderInvoice($s,$p,$label);
                if ((int)$i->total !== $total) { throw new \DomainException('Invoice changed'); }
                $i->update(['note'=>$s->name]);
                $i->items()->oldest('id')->firstOrFail()->update(['title'=>$s->name]);
                $contract = $orders->sign($s,$i,$q+['image_ref'=>$input['image'],'accepted_at'=>now()->toIso8601String()]);
                $s->forceFill(['provision_meta'=>['robot_cpu'=>$contract,'robot_request'=>hash('sha256',$nonce)]])->save();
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
            });
        } catch (\Throwable $e) {
            logger()->warning('Dedicated checkout stopped', ['type'=>$e::class]);
            return $this->expired();
        } finally {
            Cache::forget($key);
            $lock->release();
        }
        // Never order infrastructure inside a financial transaction.
        app(RobotFulfillment::class)->advance($order[0], true);
        return redirect()->to(lroute('account.invoice', $order[1]));
    }
}
