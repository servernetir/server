<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

final class EnsureReceptionDesk
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::guard('web')->user();
        abort_unless($user && in_array($user->role, ['admin', 'receptionist'], true), 403);
        if ($user->role === 'receptionist' && !session('reception.gate_passed_at')) return redirect()->route('reception.login');

        $response = $next($request);
        $response->headers->set('Cache-Control', 'private, no-store, max-age=0');
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        $response->headers->set('Referrer-Policy', 'no-referrer');

        return $response;
    }
}
