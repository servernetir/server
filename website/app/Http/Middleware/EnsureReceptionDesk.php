<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

final class EnsureReceptionDesk
{
    public static function passed(Request $request): bool
    {
        $version = $request->session()->get('reception.gate_version');
        if (! is_string($version)) {
            return false;
        }
        $hash = DB::table('reception_access_settings')->where('id', 1)->value('password_hash');

        return is_string($hash) && hash_equals(hash('sha256', $hash), $version);
    }

    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::guard('web')->user();
        if ($user && ! in_array($user->role, ['admin', 'receptionist'], true)) {
            abort(403);
        }
        if (! self::passed($request)) {
            return $request->expectsJson()
                ? response()->json(['message' => 'رمز میز پذیرش را دوباره وارد کنید.'], 401)
                : redirect()->route('reception.login');
        }

        $response = $next($request);
        $response->headers->set('Cache-Control', 'private, no-store, max-age=0');
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        $response->headers->set('Referrer-Policy', 'no-referrer');

        return $response;
    }
}
