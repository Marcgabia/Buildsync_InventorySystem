<?php

use App\Http\Controllers\Api;
use App\Http\Controllers\Integration;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Integration API (B5/B7): /api/integration/v1/...
| /health needs no key; every other route uses integration.key (X-API-KEY).
|--------------------------------------------------------------------------
*/
Route::prefix('integration/v1')->group(function () {
    Route::get('/health', Integration\HealthController::class);

    Route::middleware('integration.key')->group(function () {
        Route::get('/products', [Integration\ProductController::class, 'index']);
        Route::get('/warehouses', [Integration\WarehouseController::class, 'index']);
        Route::get('/stock', [Integration\StockController::class, 'index']);
        Route::post('/stock-movements', [Integration\StockMovementController::class, 'store']);
    });
});

/*
|--------------------------------------------------------------------------
| Internal API for the INV frontend (React). Authenticated with Sanctum tokens.
|--------------------------------------------------------------------------
*/
Route::post('/login', [Api\AuthController::class, 'login'])->middleware('throttle:10,1');

Route::middleware(['auth:sanctum', \App\Http\Middleware\EnsureCanLogin::class])->group(function () {
    Route::get('/me', [Api\AuthController::class, 'me']);
    Route::post('/logout', [Api\AuthController::class, 'logout']);

    Route::get('/lookups', Api\LookupController::class);

    Route::get('/products', [Api\ProductController::class, 'index']);
    Route::get('/warehouses', [Api\WarehouseController::class, 'index']);
    Route::get('/stock', [Api\StockController::class, 'index']);
    Route::get('/movements', [Api\MovementController::class, 'index']);
    Route::get('/alerts', [Api\AlertController::class, 'index']);

    // All roles: adjustments and transfers (both go through StockMovementService)
    Route::post('/adjustments', [Api\MovementController::class, 'adjust']);
    Route::post('/transfers', [Api\MovementController::class, 'transfer']);

    // Admin and Manager: create/edit products and warehouses
    Route::middleware('role:Admin,Manager')->group(function () {
        Route::post('/products', [Api\ProductController::class, 'store']);
        Route::put('/products/{sku}', [Api\ProductController::class, 'update']);
        Route::post('/warehouses', [Api\WarehouseController::class, 'store']);
        Route::put('/warehouses/{code}', [Api\WarehouseController::class, 'update']);
    });

    // Admin only: Integrations page (Settings)
    Route::middleware('role:Admin')->prefix('integrations')->group(function () {
        Route::get('/health', [Api\IntegrationAdminController::class, 'health']);
        Route::get('/outbox', [Api\IntegrationAdminController::class, 'outbox']);
        Route::post('/outbox/{id}/retry', [Api\IntegrationAdminController::class, 'retry'])->whereNumber('id');
        Route::get('/logs', [Api\IntegrationAdminController::class, 'logs']);
    });
});
