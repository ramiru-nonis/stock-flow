<?php

use App\Enums\ApiAbility;
use App\Http\Controllers\Api\AuthTokenController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\StockMovementController;
use App\Http\Controllers\Api\UserController;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Support\Facades\Route;

// Exchange credentials for a token. Strictly rate limited.
Route::post('/tokens', [AuthTokenController::class, 'store'])
    ->middleware('throttle:api-login')
    ->name('api.tokens.store');

// A request must pass all of: a valid token, an active account, the token
// ability (what this token may do) and the policy (what this user may do).
Route::middleware(['auth:sanctum', 'active'])->name('api.')->group(function () {
    Route::get('/user', UserController::class)->name('user');

    // Token revocation.
    Route::delete('/tokens/current', [AuthTokenController::class, 'destroyCurrent'])->name('tokens.destroy-current');
    Route::delete('/tokens', [AuthTokenController::class, 'destroyAll'])->name('tokens.destroy-all');

    Route::middleware('abilities:'.ApiAbility::Read->value)->group(function () {
        Route::get('/products', [ProductController::class, 'index'])
            ->name('products.index')->can('viewAny', Product::class);

        Route::get('/products/{product}', [ProductController::class, 'show'])
            ->name('products.show')->can('view', 'product');

        Route::get('/low-stock', [ProductController::class, 'lowStock'])
            ->name('low-stock')->can('viewAny', Product::class);

        // Full history: owner only.
        Route::get('/stock-movements', [StockMovementController::class, 'index'])
            ->name('stock-movements.index')->can('viewAny', StockMovement::class);
    });

    // Owner and staff. Authorized by StoreStockMovementRequest.
    Route::post('/stock-movements', [StockMovementController::class, 'store'])
        ->middleware('abilities:'.ApiAbility::WriteStock->value)
        ->name('stock-movements.store');
});
