<?php

use App\Enums\MovementType;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\StaffController;
use App\Http\Controllers\StockController;
use App\Models\Category;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

// Every page requires authentication. The "web" group also runs
// EnsureUserIsActive (see bootstrap/app.php). Each route then names the policy
// ability it requires, so authorization is visible in one place.
Route::middleware([
    'auth:sanctum',
    config('jetstream.auth_session'),
])->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    // Products. "create" is declared before "{product}" so it is not
    // captured by route model binding.
    Route::controller(ProductController::class)->prefix('products')->name('products.')->group(function () {
        Route::get('/', 'index')->name('index')->can('viewAny', Product::class);
        Route::get('/create', 'create')->name('create')->can('create', Product::class);
        Route::post('/', 'store')->name('store')->can('create', Product::class);
        Route::get('/{product}', 'show')->name('show')->can('view', 'product');
        Route::get('/{product}/edit', 'edit')->name('edit')->can('update', 'product');
        Route::put('/{product}', 'update')->name('update')->can('update', 'product');
        Route::delete('/{product}', 'destroy')->name('destroy')->can('delete', 'product');
    });

    Route::controller(CategoryController::class)->prefix('categories')->name('categories.')->group(function () {
        Route::get('/', 'index')->name('index')->can('viewAny', Category::class);
        Route::get('/create', 'create')->name('create')->can('create', Category::class);
        Route::post('/', 'store')->name('store')->can('create', Category::class);
        Route::get('/{category}/edit', 'edit')->name('edit')->can('update', 'category');
        Route::put('/{category}', 'update')->name('update')->can('update', 'category');
        Route::delete('/{category}', 'destroy')->name('destroy')->can('delete', 'category');
    });

    // Stock In / Stock Out (owner and staff).
    Route::controller(StockController::class)->prefix('stock')->name('stock.')->group(function () {
        Route::get('/in', 'create')->defaults('type', MovementType::In->value)->name('in');
        Route::get('/out', 'create')->defaults('type', MovementType::Out->value)->name('out');
    });

    Route::view('/low-stock', 'low-stock.index')->name('low-stock.index')->can('viewAny', Product::class);

    // Owner only.
    Route::view('/stock-history', 'stock-history.index')->name('stock-history.index')
        ->can('viewAny', StockMovement::class);

    Route::controller(StaffController::class)->prefix('staff')->name('staff.')->group(function () {
        Route::get('/', 'index')->name('index')->can('viewAny', User::class);
        Route::get('/create', 'create')->name('create')->can('create', User::class);
        Route::post('/', 'store')->name('store')->can('create', User::class);
        Route::patch('/{user}/deactivate', 'deactivate')->name('deactivate')->can('deactivate', 'user');
        Route::patch('/{user}/activate', 'activate')->name('activate')->can('activate', 'user');
    });
});
