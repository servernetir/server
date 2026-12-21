<?php

use App\Http\Controllers\Admin\RadarController;
use Illuminate\Support\Facades\Route;

// Loaded through the application provider outside the web group. Only the owner GET uses sessions.
Route::middleware(['web','auth:web','admin'])
    ->get('/admin/radar',[RadarController::class,'index'])->name('admin.radar');

Route::post('/api/ops/radar/observation',[RadarController::class,'observation'])
    ->middleware('throttle:10,1,servernet-radar:')->name('radar.ingress');

Route::middleware(['web','auth:web','admin','throttle:5,1,radar-actions:'])
    ->post('/admin/radar/actions',[\App\Http\Controllers\Admin\RadarActions::class,'handle'])->name('admin.radar.actions');
