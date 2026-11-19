<?php

use App\Http\Controllers\SessionController;
use App\Http\Controllers\ResellerCatalogController;
use App\Http\Controllers\WatchController;
use App\Http\Controllers\WatchReportController;
use Illuminate\Support\Facades\Route;

Route::get('/', [WatchController::class, 'index'])->name('inventory');
Route::get('/watches/{watch}/photo', [WatchController::class, 'photo'])->name('watches.photo');

Route::middleware('guest')->group(function () {
    Route::get('/login', [SessionController::class, 'create'])->name('login');
    Route::post('/login', [SessionController::class, 'store'])->middleware('throttle:10,1');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [SessionController::class, 'destroy']);

    Route::middleware('can:manage-inventory')->group(function () {
        Route::get('/watches/export', [WatchController::class, 'export']);
        Route::get('/watches/report', WatchReportController::class);
        Route::post('/watches/catalog', ResellerCatalogController::class);
        Route::post('/watches', [WatchController::class, 'store']);
        Route::patch('/watches/{watch}', [WatchController::class, 'update']);
        Route::patch('/watches/{watch}/status', [WatchController::class, 'status']);
    });
});
