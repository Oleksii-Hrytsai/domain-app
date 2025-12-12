<?php

use App\Http\Controllers\NginxController;
use App\Http\Controllers\VirtualHostController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

// Nginx management routes
Route::prefix('nginx')->group(function () {
    Route::post('/start', [NginxController::class, 'start']);
    Route::post('/stop', [NginxController::class, 'stop']);
    Route::post('/restart', [NginxController::class, 'restart']);
    Route::post('/reload', [NginxController::class, 'reload']);
    Route::get('/status', [NginxController::class, 'status']);
});

// Virtual host management routes
Route::prefix('virtual-hosts')->group(function () {
    Route::post('/', [VirtualHostController::class, 'create']);
    Route::get('/', [VirtualHostController::class, 'list']);
    Route::get('/{domain}', [VirtualHostController::class, 'show']);
    Route::delete('/{domain}', [VirtualHostController::class, 'delete']);
});


