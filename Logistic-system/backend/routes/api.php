<?php

use App\Http\Controllers\DeliveryController;
use App\Http\Controllers\DriverController;
use App\Http\Controllers\TrackController;
use Illuminate\Support\Facades\Route;

Route::get('/deliveries', [DeliveryController::class, 'index']);
Route::post('/deliveries', [DeliveryController::class, 'store']);

Route::prefix('/deliveries/{delivery}')->whereNumber('delivery')->group(function () {
    Route::get('/', [DeliveryController::class, 'show']);
    Route::patch('/', [DeliveryController::class, 'update']);
    Route::post('/assign', [DeliveryController::class, 'assign']);
    Route::post('/status', [DeliveryController::class, 'status']);
    Route::post('/confirm', [DeliveryController::class, 'confirm']);
});

Route::get('/drivers', [DriverController::class, 'index']);
Route::post('/drivers', [DriverController::class, 'store']);

Route::get('/track', TrackController::class);
