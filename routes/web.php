<?php

use App\Http\Controllers\AssetController;
use App\Http\Controllers\AssetWorkflowController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\InventoryItemController;
use App\Http\Controllers\MaintenanceRequestController;
use App\Http\Controllers\MaintenanceWorkOrderController;
use App\Http\Controllers\PurchaseOrderController;
use App\Http\Controllers\PurchaseRequestController;
use App\Http\Controllers\ReportsController;
use App\Http\Controllers\SalesController;
use App\Http\Controllers\StaffController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\WarehouseController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:5,1')->name('login.store');
    Route::get('/forgot-password', [PasswordResetController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendResetLink'])
        ->middleware('throttle:5,1')
        ->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'edit'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'update'])
        ->middleware('throttle:5,1')
        ->name('password.update');
});

Route::post('/logout', [LoginController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

Route::view('/', 'welcome')->name('home');

Route::get('/dashboard', DashboardController::class)
    ->middleware('auth')
    ->name('dashboard');

Route::resource('assets', AssetController::class)
    ->only(['create', 'store', 'edit', 'update'])
    ->middleware(['auth', 'can:manage-assets']);

Route::resource('assets', AssetController::class)
    ->only(['index', 'show'])
    ->middleware('auth');

Route::delete('/assets/{asset}', [AssetController::class, 'destroy'])
    ->middleware(['auth', 'can:delete-assets'])
    ->name('assets.destroy');

Route::middleware(['auth', 'can:manage-assets'])->group(function () {
    Route::post('/assets/{asset}/assign', [AssetWorkflowController::class, 'assign'])->name('assets.assign');
    Route::post('/assets/{asset}/return', [AssetWorkflowController::class, 'returnAsset'])->name('assets.return');
    Route::patch('/assets/{asset}/condition', [AssetWorkflowController::class, 'updateConditionAndStatus'])->name('assets.condition.update');
});

Route::middleware('auth')->group(function () {
    Route::get('/purchase-requests', [PurchaseRequestController::class, 'index'])->name('purchase-requests.index');
    Route::get('/purchase-requests/create', [PurchaseRequestController::class, 'create'])->name('purchase-requests.create');
    Route::post('/purchase-requests', [PurchaseRequestController::class, 'store'])->name('purchase-requests.store');
    Route::get('/purchase-requests/{purchaseRequest}', [PurchaseRequestController::class, 'show'])->name('purchase-requests.show');
    Route::get('/suppliers', [SupplierController::class, 'index'])->name('suppliers.index');
    Route::get('/purchase-orders', [PurchaseOrderController::class, 'index'])->name('purchase-orders.index');
    Route::get('/purchase-orders/{purchaseOrder}', [PurchaseOrderController::class, 'show'])->name('purchase-orders.show');
    Route::post('/purchase-requests/{purchaseRequest}/review', [PurchaseRequestController::class, 'review'])
        ->middleware('can:approve-purchase-requests')
        ->name('purchase-requests.review');

    Route::middleware('can:manage-procurement')->group(function () {
        Route::post('/purchase-requests/{purchaseRequest}/purchase-order', [PurchaseRequestController::class, 'createPurchaseOrder'])->name('purchase-requests.purchase-order');
        Route::post('/purchase-orders/{purchaseOrder}/receive', [PurchaseOrderController::class, 'receive'])->name('purchase-orders.receive');
        Route::post('/suppliers', [SupplierController::class, 'store'])->name('suppliers.store');
        Route::put('/suppliers/{supplier}', [SupplierController::class, 'update'])->name('suppliers.update');
    });

    Route::resource('staff', StaffController::class)
        ->except(['show'])
        ->middleware(['auth', 'can:manage-staff']);

    Route::get('/maintenance-requests', [MaintenanceRequestController::class, 'index'])->name('maintenance-requests.index');
    Route::get('/maintenance-requests/create', [MaintenanceRequestController::class, 'create'])->name('maintenance-requests.create');
    Route::post('/maintenance-requests', [MaintenanceRequestController::class, 'store'])->name('maintenance-requests.store');
    Route::get('/maintenance-requests/{maintenanceRequest}', [MaintenanceRequestController::class, 'show'])->name('maintenance-requests.show');
    Route::get('/maintenance-work-orders/{maintenanceWorkOrder}', [MaintenanceWorkOrderController::class, 'show'])->name('maintenance-work-orders.show');
    Route::get('/reports', [ReportsController::class, 'index'])->name('reports.index');
    Route::get('/reports/{type}', [ReportsController::class, 'show'])->name('reports.show');

    Route::middleware('can:manage-assets')->group(function () {
        Route::post('/maintenance-requests/{maintenanceRequest}/review', [MaintenanceRequestController::class, 'review'])->name('maintenance-requests.review');
        Route::post('/maintenance-requests/{maintenanceRequest}/work-order', [MaintenanceRequestController::class, 'createWorkOrder'])->name('maintenance-requests.work-order.store');
        Route::patch('/maintenance-work-orders/{maintenanceWorkOrder}', [MaintenanceWorkOrderController::class, 'update'])->name('maintenance-work-orders.update');
    });

    Route::get('/reports/{type}/export/{format?}', [ReportsController::class, 'export'])
        ->middleware('can:export-reports')
        ->where('format', 'csv|xlsx|pdf')
        ->name('reports.export');

    Route::get('/inventory', [InventoryController::class, 'index'])->name('inventory.index');
    Route::get('/inventory/warehouses', [WarehouseController::class, 'index'])->name('inventory.warehouses.index');
    Route::get('/sales', [SalesController::class, 'index'])->name('sales.index');

    Route::middleware('can:manage-inventory')->group(function () {
        Route::get('/sales/create', [SalesController::class, 'create'])->name('sales.create');
        Route::post('/sales', [SalesController::class, 'store'])->name('sales.store');
        Route::get('/inventory/items/create', [InventoryItemController::class, 'create'])->name('inventory.items.create');
        Route::get('/inventory/items/{inventoryItem}/edit', [InventoryItemController::class, 'edit'])->name('inventory.items.edit');
        Route::get('/inventory/warehouses/{warehouse}/edit', [WarehouseController::class, 'edit'])->name('inventory.warehouses.edit');
        Route::post('/inventory/items', [InventoryItemController::class, 'store'])->name('inventory.items.store');
        Route::put('/inventory/items/{inventoryItem}', [InventoryItemController::class, 'update'])->name('inventory.items.update');
        Route::post('/inventory/warehouses', [WarehouseController::class, 'store'])->name('inventory.warehouses.store');
        Route::put('/inventory/warehouses/{warehouse}', [WarehouseController::class, 'update'])->name('inventory.warehouses.update');
    });
});
