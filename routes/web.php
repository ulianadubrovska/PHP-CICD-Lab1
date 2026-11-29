<?php

use App\Http\Controllers\CartController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DeliveryController;
use App\Http\Controllers\HealthCheckController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\ShopCartController;
use App\Http\Controllers\ShopCategoryController;
use App\Http\Controllers\ShopDeliveryController;
use App\Http\Controllers\ShopOrderController;
use App\Http\Controllers\ShopPaymentController;
use App\Http\Controllers\ShopProductController;
use App\Http\Controllers\ShopReviewController;
use App\Http\Controllers\ShopUserController;
use App\Http\Controllers\WebAuthController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)
    ->name('home');

Route::get('/health', HealthCheckController::class)
    ->name('health');

// РњР°СЂС€СЂСѓС‚Рё С‚РѕРІР°СЂС–РІ
Route::prefix('catalog')->name('catalog.')->group(function () {
    Route::get('/', [ProductController::class, 'index'])
        ->name('index');

    Route::post('/', [ProductController::class, 'store'])
        ->middleware('catalog.client')
        ->name('store');

    Route::get('/{id}', [ProductController::class, 'show'])
        ->whereNumber('id')
        ->name('show');

    Route::put('/{id}', [ProductController::class, 'update'])
        ->whereNumber('id')
        ->middleware('catalog.client')
        ->name('update');
});

// РњР°СЂС€СЂСѓС‚ РєРѕС€РёРєР°
Route::get('/cart/summary', [CartController::class, 'summary'])
    ->name('cart.summary');

// РњР°СЂС€СЂСѓС‚Рё РєР°С‚РµРіРѕСЂС–Р№
Route::prefix('categories')->name('categories.')->group(function () {
    Route::get('/', [CategoryController::class, 'index'])
        ->name('index');

    Route::get('/{id}', [CategoryController::class, 'show'])
        ->whereNumber('id')
        ->name('show');

    Route::post('/', [CategoryController::class, 'store'])
        ->middleware('catalog.client')
        ->name('store');
});

// РњР°СЂС€СЂСѓС‚Рё Р·Р°РјРѕРІР»РµРЅСЊ
Route::prefix('orders')->name('orders.')->group(function () {
    Route::get('/', [OrderController::class, 'index'])
        ->name('index');

    Route::get('/{id}', [OrderController::class, 'show'])
        ->whereNumber('id')
        ->name('show');

    Route::post('/', [OrderController::class, 'store'])
        ->middleware('catalog.client')
        ->name('store');
});

Route::prefix('payments')->name('payments.')->group(function () {
    Route::get('/', [PaymentController::class, 'index'])
        ->name('index');

    Route::get('/{id}', [PaymentController::class, 'show'])
        ->whereNumber('id')
        ->name('show');
});

Route::prefix('deliveries')->name('deliveries.')->group(function () {
    Route::get('/', [DeliveryController::class, 'index'])
        ->name('index');

    Route::get('/{id}', [DeliveryController::class, 'show'])
        ->whereNumber('id')
        ->name('show');
});

Route::prefix('reviews')->name('reviews.')->group(function () {
    Route::get('/', [ReviewController::class, 'index'])
        ->name('index');

    Route::get('/{id}', [ReviewController::class, 'show'])
        ->whereNumber('id')
        ->name('show');

    Route::post('/', [ReviewController::class, 'store'])
        ->middleware('catalog.client')
        ->name('store');
});

Route::prefix('shop')
    ->name('shop.')
    ->group(function () {
        Route::resource('catalog', ShopProductController::class)
            ->only(['create', 'store', 'edit', 'update', 'destroy'])
            ->parameters(['catalog' => 'id'])
            ->middleware('auth');

        Route::resource('catalog', ShopProductController::class)
            ->only(['index', 'show'])
            ->parameters(['catalog' => 'id']);
    });

Route::prefix('shop')
    ->name('shop.')
    ->middleware('auth')
    ->group(function () {
        Route::resource('orders', ShopOrderController::class)
            ->except(['show'])
            ->parameters(['orders' => 'id']);

        Route::resource('categories', ShopCategoryController::class)
            ->except(['show'])
            ->parameters(['categories' => 'id']);
    });

Route::prefix('shop/carts')
    ->name('shop.carts.')
    ->middleware('auth')
    ->group(function () {
        Route::get('/', [ShopCartController::class, 'index'])
            ->name('index');

        Route::get('/{id}', [ShopCartController::class, 'show'])
            ->whereNumber('id')
            ->name('show');

        Route::post('/{id}/items', [ShopCartController::class, 'storeItem'])
            ->whereNumber('id')
            ->name('items.store');

        Route::put('/{id}/items/{itemId}', [ShopCartController::class, 'updateItem'])
            ->whereNumber(['id', 'itemId'])
            ->name('items.update');

        Route::delete('/{id}/items/{itemId}', [ShopCartController::class, 'destroyItem'])
            ->whereNumber(['id', 'itemId'])
            ->name('items.destroy');
    });

Route::prefix('shop')
    ->name('shop.')
    ->middleware('auth')
    ->group(function () {
        Route::resource('reviews', ShopReviewController::class)
            ->except(['show'])
            ->parameters(['reviews' => 'id']);
    });

Route::prefix('shop')
    ->name('shop.')
    ->middleware('auth')
    ->group(function () {
        Route::resource('users', ShopUserController::class)
            ->except(['show'])
            ->parameters(['users' => 'id']);
    });

Route::prefix('shop')
    ->name('shop.')
    ->middleware('auth')
    ->group(function () {
        Route::resource('payments', ShopPaymentController::class)
            ->except(['show'])
            ->parameters(['payments' => 'id']);
    });

Route::prefix('shop')
    ->name('shop.')
    ->middleware('auth')
    ->group(function () {
        Route::resource('deliveries', ShopDeliveryController::class)
            ->except(['show'])
            ->parameters(['deliveries' => 'id']);
    });

Route::middleware('guest')->group(function () {
    Route::get('/login', [WebAuthController::class, 'showLogin'])
        ->name('login');

    Route::post('/login', [WebAuthController::class, 'login']);

    Route::get('/register', [WebAuthController::class, 'showRegister'])
        ->name('register');

    Route::post('/register', [WebAuthController::class, 'register']);
});

Route::post('/logout', [WebAuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');
