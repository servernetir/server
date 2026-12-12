<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Service;
use App\Support\StorageBoxConnection;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class StorageBoxAccessController extends Controller
{
    public function __invoke(Request $request, Service $service): JsonResponse
    {
        $owner = (int) $request->user('customer')?->getAuthIdentifier();
        $connection = StorageBoxConnection::automatic($service, $owner);
        abort_unless($connection && $request->expectsJson() && ! $request->session()->has('impersonator_id'), 404);

        $headers = ['Cache-Control' => 'private, no-store', 'Pragma' => 'no-cache', 'Referrer-Policy' => 'no-referrer'];
        $unavailable = response()->json(['ok' => false], 409, $headers);
        try {
            $protocols = StorageBoxConnection::protocols($service, $owner);
            if (! $protocols) {
                return $unavailable;
            }

            // Do not hand out a stale credential if the service changed during the network read.
            $current = $service->fresh(['server']);
            if (! $current || StorageBoxConnection::automatic($current, $owner) !== $connection
                || $current->getRawOriginal('password') !== $service->getRawOriginal('password')) {
                return $unavailable;
            }
            $password = $current->password;
        } catch (DecryptException) {
            return $unavailable;
        }
        if (! is_string($password) || blank($password)) {
            return $unavailable;
        }

        ActivityLog::forService($current, 'password_reveal', 'درخواست نمایش رمز فضای بکاپ ثبت شد.', 'customer', $request);

        return response()->json($protocols + ['password' => $password], 200, $headers);
    }
}
