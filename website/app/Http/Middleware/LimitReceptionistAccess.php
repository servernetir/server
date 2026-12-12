<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Deny by default, including legacy content routes protected only by auth:web. */
final class LimitReceptionistAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::guard('web')->user();

        if ($user === null || $user->role !== 'receptionist') {
            return $next($request);
        }

        if ($request->routeIs('reception.entry', 'reception.login', 'reception.gate', 'reception.logout', 'reception.index', 'reception.poll',
            'reception.araz', 'reception.recording', 'reception.detail', 'reception.hosting.dns', 'reception.note', 'reception.history',
            'reception.summaries', 'reception.tickets', 'reception.pin.change')
            || ($request->isMethod('POST') && $request->is('admin/logout'))) {
            return $next($request);
        }

        if ($request->isMethod('GET') && $request->is('admin', 'admin/login')) {
            return redirect()->route('reception.index');
        }

        abort(403, 'حساب منشی فقط به میز پذیرش تلفنی دسترسی دارد.');
    }
}
