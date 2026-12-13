<?php

use App\Http\Controllers\Admin\HostingMarketController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web','auth:web','admin'])->prefix('admin/products/market')->group(function () {
    Route::get('/',[HostingMarketController::class,'index'])->name('admin.hosting-market');
    Route::get('/export',[HostingMarketController::class,'export'])->name('admin.hosting-market.export');
    Route::post('/collect',[HostingMarketController::class,'collect'])->middleware('throttle:5,1')->name('admin.hosting-market.collect');
});
