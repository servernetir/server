<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\Service;
use App\Services\Cloud\ServerRecovery;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ServerRecoveryController extends Controller
{
    private function own(Service $service): void
    {
        $customer = Auth::guard('customer')->user();
        abort_unless($customer && (int) $service->customer_id === (int) $customer->id, 404);
    }

    public function show(Service $service, ServerRecovery $recovery)
    {
        $this->own($service);
        return response()->view('account.server-recovery', AccountController::shell('servers') +
            ['service' => $service, 'recovery' => $recovery->observe($service)])
            ->header('Cache-Control', 'no-store, private');
    }

    public function restore(Request $request, Service $service, ServerRecovery $recovery)
    {
        $this->own($service);
        $data = $request->validate(['point' => ['required', 'regex:/\A[a-f0-9]{64}\z/D'],
            'request_id' => ['required', 'uuid'], 'confirm' => ['required', 'in:RESTORE'],
            'acknowledge' => ['accepted']]);
        $ok = $recovery->restore($service, $data['point'], $data['request_id']);
        return redirect(lroute('account.cloud.recovery', $service))->with(
            $ok ? 'success' : 'error', __('recovery.'.($ok ? 'submitted' : 'not_submitted')));
    }
}
