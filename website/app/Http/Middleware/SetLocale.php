<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    private function validationMessages(string $language): void
    {
        $messages = trans('customer-flow', [], $language);
        $lines = [];
        foreach ([
            'required' => 'required required_if required_unless required_with required_without present filled',
            'invalid' => 'string array boolean date date_format in not_in regex not_regex exists distinct ip ipv4 ipv6 url uuid alpha alpha_num alpha_dash json prohibited current_password decimal',
            'file' => 'file mimes mimetypes extensions image uploaded',
            'confirmed' => 'confirmed same', 'accepted' => 'accepted',
            'unique' => 'unique', 'integer' => 'integer', 'numeric' => 'numeric',
            'email' => 'email', 'digits' => 'digits', 'between' => 'digits_between',
        ] as $key => $rules) {
            foreach (explode(' ', $rules) as $rule) {
                $lines['validation.'.$rule] = $messages[$key];
            }
        }
        foreach (['numeric', 'string', 'file', 'array'] as $type) {
            foreach (['min', 'max', 'between'] as $rule) {
                $key = match (true) {
                    $type === 'string' && $rule !== 'between' => $rule.'_chars',
                    $type === 'file' && $rule === 'max' => 'max_file',
                    default => $rule,
                };
                $lines["validation.$rule.$type"] = $messages[$key];
            }
        }
        trans()->load('*', 'validation', $language);
        trans()->addLines($lines, $language);
    }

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

        // A localized storefront submits to the existing English checkout.
        // Only a GET may select a language. POST must preserve policy and currency.
        $display = $locale;
        if ($request->hasSession() && ($request->routeIs('console-store.*', 'en.account.*', 'en.login*', 'en.register*')
            || $request->is('account/*', 'tr/account/*', 'login*', 'register*', 'tr/login*', 'tr/register*'))) {
            $id = auth('customer')->id();
            $key = $id ? 'account.language.'.$id : 'auth.language';
            if ($request->isMethod('GET') && ($store = \App\Support\InternationalMarket::currentConsoleStoreLocale())) {
                $request->session()->put($key, $store);
            }
            $saved = $request->session()->get($key);
            if ($locale === 'en' && in_array($saved, \App\Support\InternationalMarket::PILOT_LOCALES, true)) {
                $display = $saved;
                if ($request->isMethod('GET') && $request->routeIs('en.account.cloud.store')) {
                    $locale = $display;
                    $request->attributes->set('account_display_language', $display);
                }
            }
            if ($id && $request->routeIs('account.*', 'en.account.*', 'tr.account.*')) {
                $request->session()->put('payment.language.'.$id, $display);
            }
        }

        app()->setLocale($locale);
        if ($display !== $locale) {
            trans()->setLocale($display);
        }
        if ($request->hasSession() && ! $request->isMethod('GET')
            && $request->is('account/*', 'en/account/*', 'tr/account/*', 'login*', 'register*',
                'en/login*', 'en/register*', 'tr/login*', 'tr/register*')) {
            $this->validationMessages($display);
        }

        return $next($request);
    }
}
