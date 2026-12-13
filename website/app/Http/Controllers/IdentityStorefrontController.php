<?php

namespace App\Http\Controllers;

use App\Services\IdentityApi\Catalog;
use App\Services\IdentityApi\Engine;

class IdentityStorefrontController extends Controller
{
    public function home(Catalog $catalog, array $market = [])
    {
        $lang = app()->getLocale();
        if (\App\Support\ManagedVerify::supported($lang)) {
            return response()->view('pages.verify', \App\Support\ManagedVerify::data($lang) + [
                'verifyAlternates'=>\App\Support\ManagedVerify::alternatives(),
            ] + $market);
        }
        return response()->view('pages.identity.home', ['services' => $catalog->publicList()] + $market)
            ->header('X-Identity-Usage-Policy', defined(Engine::class.'::USAGE_POLICY') ? Engine::USAGE_POLICY : 'pending')
            ->header('X-Identity-Funding-Policy', defined(Engine::class.'::FUNDING_POLICY') ? Engine::FUNDING_POLICY : 'pending');
    }

    public function docs()
    {
        if (app()->getLocale() !== 'fa') {
            return redirect()->to(\App\Http\Middleware\ConsoleHost::siteUrl('/identity-api/docs'), 302);
        }
        return view('pages.identity.docs');
    }

    public function terms()
    {
        if (app()->getLocale() !== 'fa') {
            return redirect()->to(\App\Http\Middleware\ConsoleHost::siteUrl('/identity-api/terms'), 302);
        }
        return view('pages.identity.terms');
    }

    public function openapi()
    {
        if (app()->getLocale() !== 'fa') {
            return redirect()->to(\App\Http\Middleware\ConsoleHost::siteUrl('/identity-api/openapi.json'), 302);
        }
        return response()->file(resource_path('identity/openapi.json'), ['Content-Type' => 'application/json']);
    }
}
