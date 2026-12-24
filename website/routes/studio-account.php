<?php

use App\Http\Controllers\Ai\ChatGptAdsController;
use App\Http\Controllers\Ai\StudioController;
use Illuminate\Support\Facades\Route;

Route::get('/studio/authorize', [StudioController::class, 'authorizePage'])->middleware('throttle:20,1')->name('studio.authorize');
Route::post('/studio/authorize', [StudioController::class, 'authorizeSubmit'])->middleware('throttle:20,1')->name('studio.approve');

Route::get('/studio', function () {
    $service = app(\App\Services\Studio\StudioAuthorization::class);
    abort_unless($service->configured(), 404);
    $callback = (string) config('studio.redirect_uri');
    $origin = parse_url($callback, PHP_URL_SCHEME).'://'.parse_url($callback, PHP_URL_HOST);
    $port = parse_url($callback, PHP_URL_PORT);
    if ($port) $origin .= ':'.$port;
    return redirect()->away($origin.'/auth/start?'.http_build_query(['lang' => app()->getLocale()]));
})->name('studio.launch');

Route::get('/studio/chatgpt-ads', [ChatGptAdsController::class, 'index'])
    ->middleware('throttle:30,1,cg-ads-panel')->name('studio.chatgpt-ads');
Route::post('/studio/chatgpt-ads', [ChatGptAdsController::class, 'submit'])
    ->middleware('throttle:4,1,cg-ads-submit')->name('studio.chatgpt-ads.submit');
Route::get('/studio/chatgpt-ads/{key}', [ChatGptAdsController::class, 'index'])
    ->where('key', '[a-f0-9]{64}')->middleware('throttle:12,1,cg-ads-report')->name('studio.chatgpt-ads.report');
