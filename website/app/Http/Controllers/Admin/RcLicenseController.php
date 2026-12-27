<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\Billing\{RcCatalog, RcGateway, RcOrders};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Cache, DB};
use Throwable;

final class RcLicenseController extends Controller
{
    public function show()
    {
        return response()->view('admin.rc-license', [
            'connected'=>filled(Setting::getSecret('rclicense_token')),
            'enabled'=>RcCatalog::enabled(),
            'status'=>session('rc_check'),
            'review'=>RcOrders::services()->whereIn('provision_meta->rc->state', ['dispatching','review','paid'])->oldest('updated_at')->paginate(30),
        ])->withHeaders(['Cache-Control'=>'private, no-store','Referrer-Policy'=>'no-referrer']);
    }

    public function update(Request $request, RcGateway $gateway)
    {
        $action = $request->input('action');
        abort_unless(in_array($action, ['connect','check','enable','pause'], true), 422);
        $key = $request->request->get('password');
        $request->request->remove('password');
        $back = redirect()->route('admin.licenses');
        if ($action === 'pause') {
            Setting::put('rclicense_sales','0');
            Cache::forget('rclicense.available');
            return $back;
        }
        if ($action === 'enable') abort_unless($request->boolean('verified'), 422);
        try {
            $result = Cache::lock('rclicense.worker', 600)->get(function () use ($key,$action,$gateway) {
                $connect = $action === 'connect';
                if ($connect) RcCatalog::check(is_string($key) && filled($key) && !RcCatalog::enabled()
                    && !filled(Setting::getSecret('rclicense_token')) && !RcOrders::services()->exists());
                $balance = $gateway->inspect($connect ? $key : null);
                if ($connect) {
                    DB::transaction(function () use ($key) {
                        Setting::put('rclicense_sales','0');
                        Setting::putSecret('rclicense_token', $key);
                    });
                }
                if ($action === 'enable') {
                    RcCatalog::check($balance > 0);
                    RcCatalog::quote('cpanel', 1, 'fa');
                    Setting::put('rclicense_sales','1');
                }
                Cache::put('rclicense.available', $balance, 900);
                return ['balance'=>number_format($balance/100, 2)];
            });
            return $back->with('rc_check', $result ?: ['error'=>true]);
        } catch (Throwable) {
            Cache::forget('rclicense.available');
            return $back->with('rc_check', ['error'=>true]);
        }
    }
}
