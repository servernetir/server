<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public function handle(Request $request, Closure $next, string $locale = 'fa'): Response
    {
        // Keep auth controllers, OTP and OAuth on their original route locale.
        // Transfer the guest preference once, after session regeneration.
        if ($request->hasSession() && $request->isMethod('GET')) {
            $entry = $request->is('login', 'login/*', 'register', 'register/*',
                'tr/login', 'tr/login/*', 'tr/register', 'tr/register/*',
                'en/login', 'en/login/*', 'en/register', 'en/register/*');
            $account = $request->routeIs('en.account.*');
            if ($entry && $locale !== 'en') {
                $request->session()->forget('auth.language');
            } elseif ($locale === 'en' && ($entry || $account)) {
                $customer = auth('customer')->id();
                $key = $customer ? 'account.language.'.$customer : 'auth.language';
                $selected = $request->query('panel_lang');
                $languages = \App\Support\InternationalMarket::PILOT_LOCALES;
                if ($customer) {
                    $pending = $request->session()->pull('auth.language');
                    $selected ??= $pending;
                }
                if ($selected === 'en') {
                    $request->session()->forget($key);
                } elseif (in_array($selected, $languages, true)) {
                    $request->session()->put($key, $selected);
                }
                $saved = $request->session()->get($key);
                if (in_array($saved, $languages, true)) {
                    if ($entry) {
                        $request->attributes->set('auth_display_language', $saved);
                    } elseif ($customer) {
                        $locale = $saved;
                        $request->attributes->set('account_display_language', $saved);
                    }
                }
            }
        }

        app()->setLocale($locale);

        return $next($request);
    }
}
