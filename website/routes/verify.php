<?php
use Illuminate\Support\Facades\Route;

Route::post('api/v1/verify/{operation}', \App\Http\Controllers\Api\VerifyController::class)
    ->where('operation','rates|send|check|status')
    ->withoutMiddleware([
        \Illuminate\Session\Middleware\StartSession::class,
        \Illuminate\View\Middleware\ShareErrorsFromSession::class,
        \Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse::class,
        \Illuminate\Foundation\Http\Middleware\PreventRequestForgery::class,
    ])->middleware([\App\Http\Middleware\IdentityPrivacy::class,'throttle:30,1',\App\Http\Middleware\CustomerApiToken::class.':verify:execute'])
    ->name('verify.usage');
