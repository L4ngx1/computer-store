<?php

use App\Http\Controllers\Api\Auth\AuthController;
use App\Http\Controllers\Api\Client\CartController;
use App\Http\Controllers\Api\Client\ClientController;
use App\Http\Controllers\Api\Admin\BrandController;
use App\Http\Controllers\Api\Admin\CategoryController;
use App\Http\Controllers\Api\Admin\DashboardController;
use App\Http\Controllers\Api\Admin\OrderController;
use App\Http\Controllers\Api\Admin\ProductController;
use App\Http\Controllers\Api\Admin\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware('throttle:api')->group(function () {
    Route::post('login', [AuthController::class, 'login'])->name('api.login');
    Route::post('register', [AuthController::class, 'register'])->name('api.register');

    Route::get('home', [ClientController::class, 'home'])->name('api.home');
    Route::get('categories', [ClientController::class, 'categories'])->name('categories.index');
    Route::get('brands', [ClientController::class, 'brands'])->name('brands.index');
    Route::get('products', [ClientController::class, 'products'])->name('products.index');
    Route::get('products/featured', [ClientController::class, 'featured'])->name('products.featured');
    Route::get('products/{product:slug}', [ClientController::class, 'show'])->name('products.show');
});

Route::middleware(['api_token', 'throttle:api'])->group(function () {
    Route::post('logout', [AuthController::class, 'logout'])->name('api.logout');
    Route::get('me', [AuthController::class, 'me'])->name('me');
    Route::patch('me', [AuthController::class, 'updateProfile'])->name('me.update');
    Route::patch('me/password', [AuthController::class, 'changePassword'])->name('me.password');

    Route::post('cart/summary', [ClientController::class, 'cartSummary'])->name('cart.summary');
    Route::post('checkout', [ClientController::class, 'checkout'])->middleware('api_verified')->name('checkout.store');
    Route::get('orders', [ClientController::class, 'orders'])->name('api.orders.index');
    Route::get('orders/{order}', [ClientController::class, 'order'])->name('api.orders.show');

    Route::prefix('cart')->name('cart.')->controller(CartController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/sync', 'sync')->name('sync');
        Route::post('/items', 'add')->name('items.add');
        Route::patch('/items/{productId}', 'update')->name('items.update');
        Route::delete('/items/{productId}', 'remove')->name('items.remove');
        Route::delete('/clear', 'clear')->name('clear');
    });

    Route::prefix('admin')->name('api.admin.')->middleware('is_admin')->group(function () {
        Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::prefix('users')->name('users.')->controller(UserController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'store')->name('store');
            Route::get('{user}', 'show')->name('show');
            Route::put('{user}', 'update')->name('update');
            Route::patch('{user}', 'update')->name('update.patch');
            Route::delete('{user}', 'destroy')->name('destroy');
        });
        Route::prefix('categories')->name('categories.')->controller(CategoryController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'store')->name('store');
            Route::get('{category}', 'show')->name('show');
            Route::put('{category}', 'update')->name('update');
            Route::patch('{category}', 'update')->name('update.patch');
            Route::delete('{category}', 'destroy')->name('destroy');
        });
        Route::prefix('brands')->name('brands.')->controller(BrandController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'store')->name('store');
            Route::get('{brand}', 'show')->name('show');
            Route::put('{brand}', 'update')->name('update');
            Route::patch('{brand}', 'update')->name('update.patch');
            Route::delete('{brand}', 'destroy')->name('destroy');
        });
        Route::prefix('products')->name('products.')->controller(ProductController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'store')->name('store');
            Route::get('{product}', 'show')->name('show');
            Route::put('{product}', 'update')->name('update');
            Route::patch('{product}', 'update')->name('update.patch');
            Route::delete('{product}', 'destroy')->name('destroy');
        });
        Route::prefix('orders')->name('orders.')->controller(OrderController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'store')->name('store');
            Route::get('{order}', 'show')->name('show');
            Route::put('{order}', 'update')->name('update');
            Route::patch('{order}', 'update')->name('update.patch');
            Route::delete('{order}', 'destroy')->name('destroy');
            Route::patch('{order}/status', 'updateStatus')->name('updateStatus');
        });
    });
});
