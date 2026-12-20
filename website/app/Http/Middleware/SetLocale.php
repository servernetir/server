<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public function handle(Request $request, Closure $next, string $locale = 'fa'): Response
    {
        // A display preference for authenticated account pages only. Keep the
        // existing English routes, guards and mutation handlers intact.
        if ($locale === 'en' && $request->isMethod('GET') && $request->routeIs('en.account.*')
            && $request->hasSession() && auth('customer')->check()) {
            $key = 'account.language.'.auth('customer')->id();
            $selected = $request->query('panel_lang');
            $languages = \App\Support\InternationalMarket::PILOT_LOCALES;
            if ($selected === 'en') {
                $request->session()->forget($key);
            } elseif (in_array($selected, $languages, true)) {
                $request->session()->put($key, $selected);
            }
            $saved = $request->session()->get($key);
            if (in_array($saved, $languages, true)) {
                $locale = $saved;
                $request->attributes->set('account_display_language', $saved);
            }
        }

        app()->setLocale($locale);

        return $next($request);
    }
}
