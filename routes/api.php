<?php

use App\Http\Controllers\Integration;
use Illuminate\Support\Facades\Route;

/*
| Integration API (B5/B7): /api/integration/v1/...
| /health ay walang key; lahat ng iba ay may integration.key (X-API-KEY).
*/
Route::prefix('integration/v1')->group(function () {
    Route::get('/health', Integration\HealthController::class);

    Route::middleware('integration.key')->group(function () {
        // Hakbang 8: /products, /warehouses, /stock, /stock-movements
    });
});
