<?php

use App\Http\Controllers\InternationalMarketController;
use App\Support\InternationalMarket;
use Illuminate\Support\Facades\Route;

// This is intentionally not the shared transactional $site closure. Until a
// language passes full UI, console and authorization tests, expose only the
// explicit informational pages. Use the existing site-locale middleware; the
// controller checks publication at request time even with cached routes.
foreach (InternationalMarket::PILOT_LOCALES as $marketLocale) {
    Route::prefix($marketLocale)
        ->name('international.'.$marketLocale.'.')
        ->middleware('locale:'.$marketLocale)
        ->group(function () use ($marketLocale): void {
            foreach (InternationalMarket::pageDefinitions() as $marketPage => $definition) {
                Route::get($definition['path'], [InternationalMarketController::class, 'show'])
                    ->defaults('marketLocale', $marketLocale)
                    ->defaults('marketPage', $marketPage)
                    ->name($marketPage);
            }
            Route::get('/studio/download', \App\Http\Controllers\Ai\StudioDownloadsController::class)
                ->name('studio.download');
            Route::get('/developers/platform/openapi.json', [\App\Http\Controllers\CustomerApiDocsController::class, 'localizedOpenapi'])
                ->defaults('marketLocale', $marketLocale)
                ->name('platformdocs.openapi');
            \App\Support\LocalizedPublicDetails::register($marketLocale);
        });
}

// Optional server address is handled by the web CSRF middleware and a limited POST.
Route::post('/services/licenses/quote', [\App\Http\Controllers\LicenseGuideController::class, 'draft'])
    ->middleware('throttle:10,1')->name('licenses.draft');

// Read-only software directory. Inquiry links use the existing authenticated sales form.
foreach (['fa', 'en', 'tr', ...InternationalMarket::PILOT_LOCALES] as $language) {
    Route::get(($language === 'fa' ? '' : '/'.$language).'/services/licenses/{sku}',
        [\App\Http\Controllers\LicenseGuideController::class, 'show'])
        ->where('sku', '[a-z0-9-]+')->middleware('locale:'.$language)
        ->name(($language === 'fa' ? '' : $language.'.').'license.guide');
}

// The console cloud store in a pilot language: browse only (GET). Ordering
// posts to the English console routes; the controller checks publication.
foreach (InternationalMarket::PILOT_LOCALES as $marketLocale) {
    Route::prefix($marketLocale)
        ->middleware(['locale:'.$marketLocale, \App\Http\Middleware\EnsureCustomerActive::class,
            \App\Http\Middleware\EnforceCustomerIp::class, \App\Http\Middleware\CloudStoreBrowse::class, 'throttle:60,1'])
        ->group(function () use ($marketLocale): void {
            Route::get('/account/cloud-store', [InternationalMarketController::class, 'consoleStore'])
                ->defaults('marketLocale', $marketLocale)
                ->name(InternationalMarket::CONSOLE_STORE_ROUTE_PREFIX.$marketLocale);
        });
}

Route::post('/services/licenses/checkout', [\App\Http\Controllers\LicenseCheckoutController::class, 'start'])
    ->middleware('throttle:12,1')->name('licenses.start');

foreach (['fa','en','tr'] as $lc) {
    Route::prefix(($lc === 'fa' ? '' : $lc.'/').'account/licenses')
        ->name(($lc === 'fa' ? '' : $lc.'.').'account.licenses.')
        ->middleware(['locale:'.$lc, 'auth:customer', \App\Http\Middleware\EnsureCustomerActive::class,
            \App\Http\Middleware\EnforceCustomerIp::class, 'throttle:30,1'])
        ->controller(\App\Http\Controllers\LicenseCheckoutController::class)->group(function () {
            Route::get('/', 'show')->name('show');
            Route::post('/order', 'order')->name('order')->middleware('throttle:6,1');
            Route::post('/{service}/renew', 'renew')->whereNumber('service')->name('renew');
        });
}

Route::middleware(['auth:web','admin','throttle:10,1'])->group(function () {
    Route::get('/admin/settings/licenses', [\App\Http\Controllers\Admin\RcLicenseController::class, 'show'])->name('admin.licenses');
    Route::post('/admin/settings/licenses', [\App\Http\Controllers\Admin\RcLicenseController::class, 'update']);
});
