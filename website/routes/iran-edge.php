<?php

use App\Http\Controllers\Account\IranEdgeController as Edge;
use App\Http\Middleware\EnforceCustomerIp;
use App\Http\Middleware\EnsureCustomerActive;
use Illuminate\Support\Facades\Route;

// These are not part of any translated route factory.
Route::middleware('locale:fa')->group(function () {
    Route::get('/iran/cloud-storage', [Edge::class, 'storage'])->name('iran-edge.objects');
    Route::get('/iran/cdn', [Edge::class, 'cdn'])->name('iran-edge.cdn');

    Route::middleware(['auth:customer', EnsureCustomerActive::class, EnforceCustomerIp::class])
        ->prefix('account/iran-cloud')->name('account.iran-edge.')->group(function () {
            Route::get('/', [Edge::class, 'index'])->name('index');
            Route::get('/{order}', [Edge::class, 'show'])->whereNumber('order')->name('show')->middleware('throttle:50,1,ir-read:');
            Route::post('/proof', [Edge::class, 'proof'])->name('proof')->middleware('throttle:10,1,ir-proof:');
            Route::post('/quote', [Edge::class, 'quote'])->name('quote')->middleware('throttle:10,1,ir-quote:');
            Route::post('/pay', [Edge::class, 'pay'])->name('pay')->middleware('throttle:8,1,ir-pay:');
            Route::match(['POST','PUT'],'/{order}/files', [Edge::class, 'upload'])
                ->whereNumber('order')->name('upload')->middleware('throttle:20,1,ir-upload:');
            Route::post('/{order}/files/{key}/download', [Edge::class, 'download'])
                ->whereNumber('order')->where('key','[0-9a-f]{32}')->name('download')->middleware('throttle:30,1,ir-get:');
            Route::delete('/{order}/files/{key}', [Edge::class, 'remove'])
                ->whereNumber('order')->where('key','[0-9a-f]{32}')->name('remove')->middleware('throttle:20,1,ir-remove:');
        });
});
