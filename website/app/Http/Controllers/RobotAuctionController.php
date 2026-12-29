<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Account\CloudStoreController;
use App\Http\Middleware\ConsoleHost;
use App\Services\Cloud\{RobotAuction, RobotCheckout, RobotCpuOrders, RobotFulfillment};
use App\Services\Finance\Wallet;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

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

    private function expired()
    {
        $locale = app()->getLocale();
        return redirect()->to(ConsoleHost::siteUrl(($locale === 'fa' ? '' : '/'.$locale).'/dedicated/auction'))
            ->withErrors(['offer'=>__('ui.cvb_live_price_changed')]);
    }

    public function confirm(Request $request, string $offer, RobotAuction $catalog, RobotCheckout $checkout, Wallet $wallet)
    {
        $customer = $request->user('customer');
        $quote = $catalog->lookup($offer);
        if (!$quote || !$catalog->plan($quote)) { return $this->expired(); }
        $reason = $checkout->denial($customer);
        $balance = $wallet->availableOf($customer->id);
        [$pct, $tax, $total] = $checkout->amount($quote);
        $images = $checkout->images($quote);
        $action = ConsoleHost::panelUrl($request->path());
        $token = bin2hex(random_bytes(24));
        $due = $checkout->shortfall($balance, $total);
        if (!$reason && $due > RobotCheckout::MAX_FUNDING) { $reason = 'unavailable'; }
        $eligible = $reason === null;
        $online = $eligible && $due > 0;
        if ($eligible) {
            Cache::put('robot-consent:'.$token, [$customer->id, $offer, $quote['fingerprint'], $pct, $total, $images, $due], 180);
        }
        return response()->view('robot-confirm', compact('quote','images','action','token','balance','eligible','tax','total','reason','online','due'))
            ->header('Cache-Control','private, no-store')->header('X-Robots-Tag','noindex');
    }

    public function place(Request $request, string $offer, RobotAuction $catalog, RobotCpuOrders $orders, Wallet $wallet)
    {
        $input = $request->validate(['token'=>'required|string|regex:/^[0-9a-f]{48}$/D',
            'accepted'=>'required|accepted','image'=>'required|string|max:80']);
        $customer = $request->user('customer');
        $checkout = new RobotCheckout($catalog, $orders, $wallet);
        $key = 'robot-consent:'.$input['token'];
        $lock = Cache::lock($key.':submit', 180);
        if (!$lock->get()) { return $this->expired(); }
        try {
            $consent = Cache::get($key);
            if (($consent[0] ?? null) !== $customer->id || ($consent[1] ?? null) !== $offer ||
                !isset($consent[6]) || $checkout->denial($customer)) { return $this->expired(); }
            $row = $catalog->lookup($offer);
            if (!$row) { return $this->expired(); }
            $q = $catalog->review($row['provider_ref'], $row['provider_location']);
            if (!$q || $q['id'] !== $offer) { return $this->expired(); }
            [$pct, , $total] = $checkout->amount($q);
            if ([$customer->id, $offer, $q['fingerprint'], $pct, $total, $checkout->images($q), $consent[6]] !== $consent ||
                !in_array($input['image'], $consent[5], true)) { return $this->expired(); }
            [$service, $invoice] = $checkout->submit($q, $input, $consent);
            Cache::forget($key);
        } catch (\Throwable $e) {
            logger()->warning('Dedicated checkout stopped', ['type'=>$e::class]);
            return $this->expired();
        } finally {
            $lock->release();
        }
        if ($service) { app(RobotFulfillment::class)->advance($service, true); }
        return redirect()->to(lroute('account.invoice', $invoice));
    }
}
