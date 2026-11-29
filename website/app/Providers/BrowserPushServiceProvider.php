<?php

namespace App\Providers;

use App\Models\Customer;
use App\Services\Notify\BrowserPush\BrowserPushSubscriptions;
use App\Services\Notify\BrowserPush\BrowserPushTransport;
use App\Services\Notify\BrowserPush\StandardWebPushTransport;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class BrowserPushServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(BrowserPushTransport::class, StandardWebPushTransport::class);
    }

    public function boot(): void
    {
        Event::listen(Login::class, function (Login $event): void {
            if ($event->guard === 'customer' && $event->user instanceof Customer && app()->bound('request')) {
                app(BrowserPushSubscriptions::class)->authChanged(request(), $event->user, false);
            }
        });
        Event::listen(Logout::class, function (Logout $event): void {
            if ($event->guard === 'customer' && app()->bound('request')) {
                app(BrowserPushSubscriptions::class)->authChanged(request(), $event->user instanceof Customer ? $event->user : null, true);
            }
        });
    }
}
