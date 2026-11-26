<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\AdminAuthController;
use App\Http\Controllers\Auth\ClientAuthController;
use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\BrandController as AdminBrandController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\ReviewController as AdminReviewController;
use App\Http\Controllers\Admin\CouponController as AdminCouponController;
use App\Http\Controllers\Admin\ContactMessageController as AdminContactController;
use App\Http\Controllers\Client\CartController;
use App\Http\Controllers\Client\CatalogController;
use App\Http\Controllers\Client\CheckoutController;
use App\Http\Controllers\Client\CompareController;
use App\Http\Controllers\Client\ContactController;
use App\Http\Controllers\Client\HomeController;
use App\Http\Controllers\Client\ProfileController;
use App\Http\Controllers\Client\ReviewController;
use App\Http\Controllers\Client\SearchController;
use App\Http\Controllers\Client\WishlistController;

Route::get('/', [HomeController::class, 'index'])->name('home');

Route::get('/login', [ClientAuthController::class, 'create'])->name('login.form');
Route::post('/login', [ClientAuthController::class, 'store'])->name('login.store');
Route::get('/register', [RegisterController::class, 'create'])->name('register.form');
Route::post('/register', [RegisterController::class, 'store'])->middleware('throttle:10,1')->name('register.store');

Route::get('/forgot-password', [ForgotPasswordController::class, 'showLinkRequestForm'])->name('password.request');
Route::post('/forgot-password', [ForgotPasswordController::class, 'sendResetCodeEmail'])->middleware('throttle:10,1')->name('password.email');
Route::get('/reset-password', [ForgotPasswordController::class, 'showResetForm'])->name('password.reset');
Route::post('/reset-password', [ForgotPasswordController::class, 'reset'])->middleware('throttle:10,1')->name('password.update');

Route::post('/logout', [ClientAuthController::class, 'destroy'])->middleware('auth')->name('logout');

Route::get('/verify-email/{id}/{hash}', [EmailVerificationController::class, 'verify'])
    ->middleware(['signed', 'throttle:6,1'])
    ->name('verification.verify');
Route::post('/verify-email/resend', [EmailVerificationController::class, 'resend'])
    ->middleware('throttle:6,1')
    ->name('verification.resend');

Route::middleware('auth')->group(function () {
    Route::get('/verify-email', [EmailVerificationController::class, 'notice'])->name('verification.notice');
});

Route::prefix('page')->name('client.')->group(function () {
    Route::get('about', fn () => view('client.about'))->name('about');
    Route::get('contact', fn () => view('client.contact'))->name('contact');
    Route::post('contact', [ContactController::class, 'store'])->middleware('throttle:5,1')->name('contact.store');
    Route::get('faq', fn () => view('client.faq'))->name('faq');

    Route::middleware('auth')->group(function () {
        Route::get('account', [ProfileController::class, 'show'])->name('account');
        Route::put('account', [ProfileController::class, 'update'])->name('account.update');
        Route::get('orders/{order}', [ProfileController::class, 'showOrder'])->name('orders.show');
        Route::get('orders/{order}/invoice', [ProfileController::class, 'invoice'])->name('orders.invoice');
        Route::post('orders/{order}/cancel', [ProfileController::class, 'cancelOrder'])->name('orders.cancel');
        Route::post('orders/{order}/reorder', [ProfileController::class, 'reorder'])->name('orders.reorder');
    });

    Route::get('catalog', [CatalogController::class, 'index'])->name('catalog');
    Route::get('product/{slug}', [CatalogController::class, 'show'])->name('product');
    Route::get('search', [SearchController::class, 'index'])->name('search');
    Route::get('search/suggest', [SearchController::class, 'suggest'])->name('search.suggest');

    Route::get('compare', [CompareController::class, 'index'])->name('compare');
    Route::post('compare/toggle/{product}', [CompareController::class, 'toggle'])->name('compare.toggle');
    Route::delete('compare/clear', [CompareController::class, 'clear'])->name('compare.clear');

    Route::post('cart/add/{id}', [CartController::class, 'add'])->name('cart.add');
    Route::get('cart', [CartController::class, 'index'])->name('cart');
    Route::post('cart/update', [CartController::class, 'update'])->name('cart.update');
    Route::delete('cart/remove/{id}', [CartController::class, 'remove'])->name('cart.remove');
    Route::delete('cart/clear', [CartController::class, 'clear'])->name('cart.clear');

    Route::middleware(['auth', 'verified'])->group(function () {
        Route::post('reviews/{product}', [ReviewController::class, 'store'])->name('reviews.store');
        Route::put('reviews/{id}', [ReviewController::class, 'update'])->name('reviews.update');
        Route::delete('reviews/{id}', [ReviewController::class, 'destroy'])->name('reviews.destroy');
    });
    Route::get('my-reviews', [ReviewController::class, 'index'])->middleware('auth')->name('reviews.mine');

    Route::middleware('auth')->group(function () {
        Route::post('wishlist/{product}', [WishlistController::class, 'toggle'])->name('wishlist.toggle');
        Route::get('wishlist', [WishlistController::class, 'index'])->name('wishlist.index');
    });

    Route::middleware(['auth', 'verified'])->group(function () {
        Route::get('checkout', [CheckoutController::class, 'index'])->name('checkout');
        Route::post('checkout', [CheckoutController::class, 'store'])->name('checkout.store');
        Route::post('checkout/coupon', [CheckoutController::class, 'applyCoupon'])->name('checkout.coupon.apply');
        Route::delete('checkout/coupon', [CheckoutController::class, 'removeCoupon'])->name('checkout.coupon.remove');
    });
});

Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/login', [AdminAuthController::class, 'create'])->name('login');
    Route::post('/login', [AdminAuthController::class, 'store'])->name('login.store');
    Route::post('/logout', [AdminAuthController::class, 'destroy'])->middleware('auth')->name('logout');

    Route::middleware('is_admin')->group(function () {
        Route::get('/', fn () => redirect()->route('admin.dashboard'));
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');
        Route::post('/audit-logs/{auditLog}/undo', [AuditLogController::class, 'undo'])->name('audit-logs.undo');

        Route::prefix('users')->name('users.')->controller(UserController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('/{user}', 'show')->name('show');
            Route::get('/{user}/edit', 'edit')->name('edit');
            Route::put('/{user}', 'update')->name('update');
            Route::patch('/{user}/lock', 'toggleLock')->name('lock');
            Route::delete('/{user}', 'destroy')->name('destroy');
        });

        Route::prefix('products')->name('products.')->controller(ProductController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('/{product}', 'show')->name('show');
            Route::get('/{product}/edit', 'edit')->name('edit');
            Route::put('/{product}', 'update')->name('update');
            Route::delete('/{product}', 'destroy')->name('destroy');
        });

        Route::prefix('categories')->name('categories.')->controller(AdminCategoryController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('/{category}', 'show')->name('show');
            Route::get('/{category}/edit', 'edit')->name('edit');
            Route::put('/{category}', 'update')->name('update');
            Route::delete('/{category}', 'destroy')->name('destroy');
        });

        Route::prefix('brands')->name('brands.')->controller(AdminBrandController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('/{brand}', 'show')->name('show');
            Route::get('/{brand}/edit', 'edit')->name('edit');
            Route::put('/{brand}', 'update')->name('update');
            Route::delete('/{brand}', 'destroy')->name('destroy');
        });

        Route::prefix('orders')->name('orders.')->controller(AdminOrderController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/export', 'export')->name('export');
            Route::get('/{order}', 'show')->name('show');
            Route::get('/{order}/invoice', 'invoice')->name('invoice');
            Route::patch('/{order}/status', 'updateStatus')->name('updateStatus');
            Route::delete('/{order}', 'destroy')->name('destroy');
        });

        Route::prefix('coupons')->name('coupons.')->controller(AdminCouponController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('/{coupon}/edit', 'edit')->name('edit');
            Route::put('/{coupon}', 'update')->name('update');
            Route::delete('/{coupon}', 'destroy')->name('destroy');
        });

        Route::prefix('contacts')->name('contacts.')->controller(AdminContactController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::patch('/{contact}/status', 'updateStatus')->name('updateStatus');
            Route::delete('/{contact}', 'destroy')->name('destroy');
        });

        Route::prefix('reviews')->name('reviews.')->controller(AdminReviewController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::patch('/{review}/approve', 'approve')->name('approve');
            Route::patch('/{review}/reject', 'reject')->name('reject');
            Route::delete('/{review}', 'destroy')->name('destroy');
        });

        Route::group([
            'prefix' => 'products-api',
            'as' => 'products.api.',
            'controller' => \App\Http\Controllers\Api\Admin\ProductController::class,
        ], function () {
            Route::post('/', 'store')->name('store');
            Route::patch('/{product}', 'update')->name('update');
            Route::delete('/{product}', 'destroy')->name('destroy');
        });
    });
});
