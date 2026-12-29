<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\IranDiskOrder;
use App\Models\Service;
use App\Services\Cloud\IranDiskSales;
use App\Services\Finance\WalletException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class IranDiskController extends Controller
{
    public function __construct(private IranDiskSales $sales) {}

    private function customer(Service $service): Customer
    {
        $owner = Auth::guard('customer')->user();
        abort_unless($owner instanceof Customer && (int) $service->customer_id === (int) $owner->id
            && IranDiskSales::customerCanPay($owner) && IranDiskSales::installed(), 404);
        return $owner;
    }

    private function page(Service $service): RedirectResponse
    {
        return redirect()->to(lroute('account.cloud.show', $service).'#iran-disk');
    }

    public function quote(Service $service, Request $request): RedirectResponse
    {
        $owner = $this->customer($service);
        $key = 'disk_quote_'.$service->id;
        $request->session()->forget($key);
        $input = $request->validate([
            'kind' => 'required|string|in:ssd,snapshot', 'size' => 'nullable|integer|in:25,50,100',
        ]);
        try {
            $quote = $this->sales->quote($owner, $service, $input['kind'], (int) ($input['size'] ?? 0));
        } catch (\Throwable $e) {
            Log::notice('Storage quote unavailable', ['service' => $service->id, 'type' => $e::class]);
            return $this->page($service)->withErrors('امکان تأیید وضعیت سرور یا ظرفیت افزونه وجود ندارد. مبلغی برداشت نشد.');
        }
        $order = new IranDiskOrder($quote);
        $token = bin2hex(random_bytes(16));
        $request->session()->put($key, ['quote' => $quote, 'token' => $token, 'expires' => time() + 300]);
        return $this->page($service)->with('disk_offer_'.$service->id, [
            'title' => $order->title(), 'token' => $token, 'renew' => (bool) $quote['renew'],
            'net' => $order->unit_irt * $order->size_gb, 'total' => $order->total(),
        ]);
    }

    public function order(Service $service, Request $request): RedirectResponse
    {
        return $this->pay($service, $request, false);
    }

    public function renew(Service $service, Request $request): RedirectResponse
    {
        return $this->pay($service, $request, true);
    }

    private function pay(Service $service, Request $request, bool $renew): RedirectResponse
    {
        $owner = $this->customer($service);
        abort_unless($renew || IranDiskSales::newOrdersAllowed($owner), 403);
        $input = $request->validate(['token' => 'required|string|size:32', 'confirm' => 'accepted']);
        $key = 'disk_quote_'.$service->id;
        $pending = $request->session()->get($key);
        if (! $pending || $pending['expires'] <= time() || ! hash_equals($pending['token'], $input['token'])
            || (bool) $pending['quote']['renew'] !== $renew) {
            return $this->page($service)->withErrors('برای ادامه دوباره قیمت را بررسی کنید.');
        }
        $request->session()->forget($key);
        try {
            $this->sales->checkout($owner, $service, $pending['quote'], $input['token']);
        } catch (WalletException) {
            return $this->page($service)->withErrors('اعتبار قابل استفاده برای این خرید کافی نیست.');
        } catch (\Throwable $e) {
            Log::warning('Storage order not confirmed', ['service' => $service->id, 'type' => $e::class]);
            return $this->page($service)->withErrors('وضعیت سفارش یا قیمت تغییر کرده است. فهرست افزونه‌ها را بررسی کنید.');
        }
        return $this->page($service)->with('ok', $renew ? 'افزونه برای ۳۰ روز تمدید شد.'
            : 'پیش‌پرداخت ثبت شد. پس از تأیید تحویل، فاکتور در پنل قرار می‌گیرد.');
    }
}
