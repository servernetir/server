<?php

use App\Http\Controllers\Account\BrowserPushController;
use Illuminate\Support\Facades\Route;

// Included only inside the existing authenticated, localized account group.
Route::get('/notifications', [BrowserPushController::class, 'settings'])->name('notifications');
Route::prefix('browser-push')->name('browser-push.')->group(function () {
    Route::get('/status', [BrowserPushController::class, 'status'])->name('status')->middleware('throttle:30,1');
    Route::post('/subscribe', [BrowserPushController::class, 'subscribe'])->name('subscribe')->middleware('throttle:6,1');
    Route::delete('/device', [BrowserPushController::class, 'disable'])->name('disable')->middleware('throttle:10,1');
    Route::delete('/all', [BrowserPushController::class, 'disableAll'])->name('disable-all')->middleware('throttle:6,1');
});
