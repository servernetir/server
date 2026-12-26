<?php

use App\Http\Controllers\Ai\StudioController;
use App\Http\Controllers\Ai\StudioInferenceController;
use App\Http\Controllers\Ai\StudioFreeController;
use App\Http\Controllers\Ai\StudioMcpController;
use Illuminate\Support\Facades\Route;

Route::withoutMiddleware([
    \Illuminate\Session\Middleware\StartSession::class,
    \Illuminate\View\Middleware\ShareErrorsFromSession::class,
    \Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse::class,
    \Illuminate\Foundation\Http\Middleware\PreventRequestForgery::class,
    \App\Http\Middleware\PageCache::class,
])->middleware(\App\Http\Middleware\StudioRateLimit::class)->group(function () {
    Route::post('/api/studio/bale/exchange', [\App\Http\Controllers\Ai\BaleStudioController::class, 'exchange']);
    Route::post('/api/studio/bale/check', [\App\Http\Controllers\Ai\BaleStudioController::class, 'check']);
    Route::post('/api/studio/token', [StudioController::class, 'token']);
    Route::get('/v1/studio/account', [StudioController::class, 'account']);
    Route::post('/v1/studio/media/quote', [StudioInferenceController::class, 'quote']);
    Route::get('/v1/studio/media/{job}', [StudioInferenceController::class, 'result'])->where('job', '[a-f0-9]{32}');
    Route::post('/v1/studio/free/chat', [StudioFreeController::class, 'chat']);
    Route::match(['GET','POST','DELETE'], '/v1/studio/mcp', StudioMcpController::class);
    Route::post('/v1/studio/resources', \App\Http\Controllers\Ai\StudioResourcesController::class);
    Route::post('/v1/studio/revoke', [StudioController::class, 'revoke']);
});

if (!class_exists(\App\Http\Controllers\HermesMiniAppController::class)) {
    Route::get('/bale/hermes', [\App\Http\Controllers\Ai\BaleStudioController::class, 'home']);
}
Route::post('/api/studio/bale/entry', [\App\Http\Controllers\Ai\BaleStudioController::class, 'entry'])
    ->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\PreventRequestForgery::class, \App\Http\Middleware\PageCache::class])
    ->middleware('throttle:30,1');

Route::post('/api/studio/bale/inline', [\App\Http\Controllers\Ai\BaleStudioController::class, 'inline'])
    ->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\PreventRequestForgery::class,
        \Illuminate\Session\Middleware\StartSession::class, \Illuminate\View\Middleware\ShareErrorsFromSession::class,
        \Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse::class, \App\Http\Middleware\PageCache::class])
    ->middleware('throttle:100,1');

// The registered .ir host redirects generic /api requests. Stay inside the
// existing Mini App path so the signed POST never crosses a 301.
Route::post('/bale/hermes/inline', [\App\Http\Controllers\Ai\BaleStudioController::class, 'inline'])
    ->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\PreventRequestForgery::class,
        \Illuminate\Session\Middleware\StartSession::class, \Illuminate\View\Middleware\ShareErrorsFromSession::class,
        \Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse::class, \App\Http\Middleware\PageCache::class])
    ->middleware('throttle:100,1');
