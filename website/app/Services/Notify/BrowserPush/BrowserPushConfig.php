<?php

namespace App\Services\Notify\BrowserPush;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Minishlink\WebPush\WebPush;

final class BrowserPushConfig
{
    public const LOCALES = ['fa', 'en', 'tr', 'ru', 'az', 'fr', 'ar'];

    public static function locale(?string $locale): string
    {
        return in_array($locale, self::LOCALES, true) ? $locale : 'en';
    }

    public static function configured(): bool
    {
        return (bool) config('browser-push.enabled', false)
            && WebPushEndpoint::validKey(config('browser-push.public_key'), 65, true)
            && WebPushEndpoint::validKey(config('browser-push.private_key'), 32)
            && is_string(config('browser-push.subject'))
            && config('browser-push.subject') !== ''
            && class_exists(WebPush::class);
    }

    public static function allowsCustomer(int|string|null $customerId): bool
    {
        if ($customerId === null) {
            return false;
        }
        if ((bool) config('browser-push.public_enabled', false)) {
            return true;
        }
        $ids = array_map('trim', explode(',', (string) config('browser-push.pilot_customer_ids', '')));

        return in_array((string) $customerId, $ids, true);
    }

    public static function installed(): bool
    {
        return Schema::hasTable('browser_push_subscriptions')
            && Schema::hasTable('browser_push_deliveries');
    }

    public static function ready(): bool
    {
        // A staged deployment with feature flag off costs zero DB queries.
        return self::configured() && self::installed();
    }

    public static function permitted(Request $request): bool
    {
        $host = strtolower($request->getHost());
        $console = $host === 'console.servernet.cloud' && $request->isSecure();
        $local = app()->environment('local', 'testing')
            && in_array($host, ['localhost', '127.0.0.1', '::1'], true);

        return ($console || $local)
            && $request->hasSession()
            && ! $request->session()->has(\App\Http\Controllers\Admin\ImpersonateController::SESSION_KEY);
    }

    public static function show(Request $request): bool
    {
        $key = '_servernet_browser_push_available';
        if ($request->attributes->has($key)) {
            return (bool) $request->attributes->get($key);
        }
        try {
            $available = self::permitted($request)
                && self::allowsCustomer(Auth::guard('customer')->id())
                && self::ready();
        } catch (\Throwable) {
            // A partially installed or unavailable push store cannot break the panel.
            $available = false;
        }
        $request->attributes->set($key, $available);

        return $available;
    }
}
