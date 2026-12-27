<?php

namespace App\Http\Controllers;

use App\Models\Service;
use App\Services\Billing\RenewalTerms;
use App\Services\Billing\{RcCatalog, RcOrders};
use App\Support\LicenseDirectory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Cache, Crypt};
use Throwable;

final class LicenseCheckoutController extends Controller
{
    private function prefix(string $lang): string
    {
        return match ($lang) {'fa'=>'', 'tr'=>'tr.', default=>'en.'};
    }

    private function url(string $lang, array $params = []): string
    {
        return 'https://console.servernet.cloud'.route($this->prefix($lang).'account.licenses.show',
            ['panel_lang'=>$lang] + $params, false);
    }

    public function start(Request $request)
    {
        $lang = $request->input('language');
        $sku = $request->input('license');
        $term = $request->input('term');
        $ip = $request->input('server_ipv4');
        abort_unless(is_string($lang) && isset(LicenseDirectory::urls()[$lang])
            && LicenseDirectory::inquiry($sku, $term) && LicenseDirectory::isPublicV4($ip), 422);
        abort_unless(RcCatalog::available() >= RcCatalog::OFFERS[$sku][1] * (int) $term, 409);
        $token = bin2hex(random_bytes(32));
        abort_unless(Cache::put('rc-draft:'.$token, Crypt::encrypt(compact('lang','sku','term','ip')), 600), 503);
        return redirect()->away($this->url($lang, ['draft'=>$token]), 303)
            ->withHeaders(['Cache-Control'=>'private, no-store','Referrer-Policy'=>'no-referrer']);
    }

    private function language(Request $request): string
    {
        $lang = $request->input('panel_lang', app()->getLocale());
        abort_unless(is_string($lang) && isset(LicenseDirectory::urls()[$lang]), 422);
        return $lang;
    }

    public function show(Request $request)
    {
        $lang = $this->language($request);
        $owner = (int) auth('customer')->id();
        $token = $request->input('draft');
        $prefix = $this->prefix($lang);
        $copy = trans('rc-license', [], $lang);
        $quote = null;
        $nonce = null;
        if (is_string($token) && preg_match('/^[a-f0-9]{64}$/D', $token)) {
            try {
                $encrypted = Cache::pull('rc-draft:'.$token);
                RcCatalog::check(is_string($encrypted));
                $draft = Crypt::decrypt($encrypted);
                RcCatalog::check($draft['lang'] === $lang);
                $offer = RcCatalog::quote($draft['sku'], (int) $draft['term'], $lang);
                RcCatalog::check(RcCatalog::available() >= $offer['cost']);
                $nonce = bin2hex(random_bytes(24));
                $ip = $draft['ip'];
                $request->session()->put('license_checkout', compact('nonce','owner','offer','ip') + ['until'=>now()->timestamp+600]);
                $quote = $offer + ['ip'=>$ip];
            } catch (Throwable) {
                $quote = null;
            }
        }
        $licenses = RcOrders::services()->where('customer_id',$owner)->latest('id')->paginate(30)->appends(['panel_lang'=>$lang]);
        return response()->view('account.rc-licenses', \App\Http\Controllers\Account\AccountController::shell('services') + compact('lang','quote','nonce','prefix','licenses','copy','token'))
            ->withHeaders(['Cache-Control'=>'private, no-store','Referrer-Policy'=>'no-referrer','X-Robots-Tag'=>'noindex']);
    }

    public function order(Request $request)
    {
        $lang = $this->language($request);
        $customer = auth('customer')->user();
        $draft = $request->session()->pull('license_checkout');
        abort_unless($draft && $request->boolean('confirm') && $draft['until'] >= now()->timestamp
            && $draft['owner'] === (int) $customer->id && $draft['offer']['language'] === $lang
            && is_string($request->input('nonce')) && hash_equals($draft['nonce'], $request->input('nonce')), 409);
        try {
            $invoice = RcOrders::create($customer, $draft['offer'], $draft['ip']);
        } catch (Throwable) {
            return redirect()->away($this->url($lang), 303)->with('license_unavailable',true);
        }
        return redirect()->route($this->prefix($lang).'account.invoice', ['invoice'=>$invoice,'panel_lang'=>$lang], 303);
    }

    public function renew(Request $request, Service $service)
    {
        $lang = $this->language($request);
        abort_unless(RcOrders::managed($service) && (int) $service->customer_id === (int) auth('customer')->id(), 404);
        $invoice = RenewalTerms::ensureInvoice($service);
        if (!$invoice) return redirect()->away($this->url($lang), 303)->with('license_unavailable',true);
        return redirect()->route($this->prefix($lang).'account.invoice', ['invoice'=>$invoice,'panel_lang'=>$lang], 303);
    }
}
