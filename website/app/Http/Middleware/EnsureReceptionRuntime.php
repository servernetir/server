<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class EnsureReceptionRuntime
{
    public function handle(Request $request, Closure $next): Response
    {
        if (app()->isProduction()) {
            abort_unless(defined('SERVERNET_RECEPTION_RUNTIME') && SERVERNET_RECEPTION_RUNTIME === true
                && version_compare(Application::VERSION, '13.46.0', '>='), 503);
        }

        return $next($request);
    }
}
