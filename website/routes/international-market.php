<?php

use App\Http\Controllers\InternationalMarketController;
use App\Support\InternationalMarket;
use App\Support\PublicInformationParity;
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
            foreach (InternationalMarket::PAGES as $marketPage => $definition) {
                Route::get($definition['path'], [InternationalMarketController::class, 'show'])
                    ->defaults('marketLocale', $marketLocale)
                    ->defaults('marketPage', $marketPage)
                    ->name($marketPage);
            }
            foreach (PublicInformationParity::PAGES as $marketPage => $definition) {
                Route::get($definition['path'], [InternationalMarketController::class, 'showInformation'])
                    ->defaults('marketLocale', $marketLocale)
                    ->defaults('marketPage', $marketPage)
                    ->name($marketPage);
            }
        });
}
