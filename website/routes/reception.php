<?php

use App\Http\Controllers\Admin\ReceptionDeskController;
use App\Http\Middleware\EnsureReceptionDesk;
use App\Http\Middleware\EnsureReceptionRuntime;
use Illuminate\Support\Facades\Route;

Route::middleware(EnsureReceptionRuntime::class)->prefix('admin/reception')->name('reception.')->group(function () {
    Route::get('/login', [ReceptionDeskController::class, 'login'])->name('login');
    Route::post('/gate', [ReceptionDeskController::class, 'gate'])->middleware('throttle:5,1')->name('gate');
    Route::post('/logout', [ReceptionDeskController::class, 'logout'])->name('logout');
    Route::middleware(EnsureReceptionDesk::class)->group(function () {
        Route::get('/', [ReceptionDeskController::class, 'index'])->name('index');
        Route::post('/araz', [ReceptionDeskController::class, 'askAraz'])->middleware('throttle:20,1')->name('araz');
        Route::get('/poll', [ReceptionDeskController::class, 'poll'])->middleware('throttle:40,1')->name('poll');
        Route::post('/summaries', [ReceptionDeskController::class, 'summaries'])->middleware('throttle:30,1')->name('summaries');
        Route::get('/call/{id}/tickets', [ReceptionDeskController::class, 'tickets'])->whereNumber('id')->middleware('throttle:40,1')->name('tickets');
        Route::get('/history', [ReceptionDeskController::class, 'history'])->middleware('throttle:30,1')->name('history');
        Route::post('/security/pin', [ReceptionDeskController::class, 'changePin'])->middleware('throttle:5,1')->name('pin.change');
        Route::get('/call/{id}', [ReceptionDeskController::class, 'detail'])->whereNumber('id')->middleware('throttle:40,1')->name('detail');
        Route::get('/call/{id}/recording', [ReceptionDeskController::class, 'recording'])
            ->whereNumber('id')->middleware('throttle:60,1')->name('recording');
        Route::get('/call/{id}/hosting/{service}/dns', [ReceptionDeskController::class, 'hostingDns'])
            ->whereNumber('id')->whereNumber('service')->middleware('throttle:90,1')->name('hosting.dns');
        Route::post('/call/{id}/note', [ReceptionDeskController::class, 'note'])->whereNumber('id')->middleware('throttle:20,1')->name('note');
    });
});

// Separate admin session. Never grant desk PIN holders access to staff history.
Route::middleware(['auth:web', 'admin', 'throttle:60,1'])->prefix('admin/calls')->group(function () {
    Route::get('{call}/desk', [\App\Http\Controllers\Admin\CallHistoryController::class, 'detail'])
        ->whereNumber('call')->name('admin.calls.desk');
    Route::get('{call}/audio', [\App\Http\Controllers\Admin\CallHistoryController::class, 'audio'])
        ->whereNumber('call')->name('admin.calls.audio');
});

Route::middleware(['auth:web','admin','throttle:50,1'])->prefix('admin')->group(function () {
    Route::post('calls/{call}/transcript', [\App\Http\Controllers\Admin\CallHistoryController::class, 'transcribe'])
        ->whereNumber('call')->name('admin.calls.transcript');
    Route::get('customers/{customer}/history', [\App\Http\Controllers\Admin\RelationshipController::class,'show'])
        ->whereNumber('customer')->name('admin.customers.history');
    Route::post('customers/{customer}/history/tasks', [\App\Http\Controllers\Admin\RelationshipController::class,'task'])
        ->whereNumber('customer')->name('admin.customers.history.task');
});
