<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\InventoryItemController;
use App\Http\Controllers\Api\V1\InventoryReportController;
use App\Http\Controllers\Api\V1\StockMovementController;
use App\Http\Controllers\Api\V1\WarehouseController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// ======================
//      API V1 ROUTES
// ======================
Route::prefix('v1')->group(function () {

    // ---- PUBLIC AUTH ROUTES (no CSRF validation needed)
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);

    // ---- PROTECTED ROUTES ----
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/user', function (Request $request) {
            return $request->user();
        });

        Route::apiResource('warehouses', WarehouseController::class);
        Route::apiResource('inventory-items', InventoryItemController::class);
        Route::get('/inventory-reports', [InventoryReportController::class, 'index']);
        Route::get('/stock-movements', [StockMovementController::class, 'index']);
        Route::post('/inventory-items/{inventoryItem}/stock-in', [StockMovementController::class, 'storeIn']);
        Route::post('/inventory-items/{inventoryItem}/stock-out', [StockMovementController::class, 'storeOut']);
    });

});
