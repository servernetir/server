<?php

use App\Http\Controllers\Admin\ArazOrganizationController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web','auth:web','admin'])->group(function () {
    Route::get('/admin/araz-organization',[ArazOrganizationController::class,'index'])->name('admin.araz-org');
    Route::post('/admin/araz-organization',[ArazOrganizationController::class,'action'])
        ->middleware('throttle:30,1,araz-org:')->name('admin.araz-org.action');
});
Route::post('/api/araz-org/bridge',[ArazOrganizationController::class,'bridge'])
    ->middleware('throttle:30,1,araz-org-bridge:')->name('araz-org.bridge');
