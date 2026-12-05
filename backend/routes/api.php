<?php

use App\Http\Controllers\Api\AccountController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CatalogController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\ReviewController;
use App\Http\Controllers\Api\ShippingController;
use Illuminate\Support\Facades\Route;

/*
| API untuk front-end webstore (React). Semua di bawah /api/v1.
| Endpoint bertanda auth memakai header: Authorization: Bearer <token>
*/
Route::prefix('v1')->middleware('throttle:api')->group(function () {
    // Katalog publik
    Route::get('categories', [CatalogController::class, 'categories']);
    Route::get('brands', [CatalogController::class, 'brands']);
    Route::get('brands/{slug}', [CatalogController::class, 'brand']);
    Route::get('products', [CatalogController::class, 'products']);
    Route::get('products/{slug}', [CatalogController::class, 'product']);
    Route::get('settings', [CatalogController::class, 'settings']);
    Route::get('banners', [CatalogController::class, 'banners']);
    Route::get('announcements', [CatalogController::class, 'announcements']);
    Route::get('recipes', [CatalogController::class, 'recipes']);
    Route::get('popup', [CatalogController::class, 'popup']);
    Route::get('flash-sale', [CatalogController::class, 'flashSale']);
    Route::post('cart/quote', [OrderController::class, 'quote']);

    // Auth customer
    Route::middleware('throttle:auth')->group(function () {
        Route::post('auth/register', [AuthController::class, 'register']);
        Route::post('auth/login', [AuthController::class, 'login']);
    });

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('auth/me', [AuthController::class, 'me']);
        Route::post('auth/logout', [AuthController::class, 'logout']);

        Route::get('account/dashboard', [AccountController::class, 'dashboard']);
        Route::put('account/profile', [AccountController::class, 'updateProfile']);
        Route::put('account/password', [AccountController::class, 'updatePassword']);

        // Cek ongkir kurir (RajaOngkir)
        Route::get('shipping/destinations', [ShippingController::class, 'destinations']);
        Route::post('shipping/rates', [ShippingController::class, 'rates']);

        Route::get('account/addresses', [AccountController::class, 'addresses']);
        Route::post('account/addresses', [AccountController::class, 'storeAddress']);
        Route::put('account/addresses/{address}', [AccountController::class, 'updateAddress']);
        Route::delete('account/addresses/{address}', [AccountController::class, 'destroyAddress']);

        Route::get('orders', [OrderController::class, 'index']);
        Route::post('orders', [OrderController::class, 'store']);
        Route::get('orders/{number}', [OrderController::class, 'show']);
        Route::post('orders/{number}/cancel', [OrderController::class, 'cancel']);

        Route::post('products/{slug}/reviews', [ReviewController::class, 'store']);
    });
});
