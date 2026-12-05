<?php

use App\Http\Controllers\Admin;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/admin');

Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('login', [Admin\AuthController::class, 'showLogin'])->name('login');
        Route::post('login', [Admin\AuthController::class, 'login'])->middleware('throttle:10,1')->name('login.attempt');
    });

    Route::middleware(['auth', 'backend'])->group(function () {
        Route::post('logout', [Admin\AuthController::class, 'logout'])->name('logout');

        Route::get('/', [Admin\DashboardController::class, 'index'])->name('dashboard');

        Route::resource('categories', Admin\CategoryController::class)->except('show');
        Route::resource('brands', Admin\BrandController::class)->except('show');
        Route::resource('products', Admin\ProductController::class);
        Route::delete('products/images/{image}', [Admin\ProductController::class, 'destroyImage'])->name('products.images.destroy');

        Route::get('orders', [Admin\OrderController::class, 'index'])->name('orders.index');
        Route::get('orders/{order}', [Admin\OrderController::class, 'show'])->name('orders.show');
        Route::put('orders/{order}', [Admin\OrderController::class, 'update'])->name('orders.update');
        Route::get('orders/{order}/invoice', [Admin\OrderController::class, 'invoice'])->name('orders.invoice');

        Route::get('reviews', [Admin\ReviewController::class, 'index'])->name('reviews.index');
        Route::patch('reviews/{review}/toggle', [Admin\ReviewController::class, 'toggle'])->name('reviews.toggle');
        Route::delete('reviews/{review}', [Admin\ReviewController::class, 'destroy'])->name('reviews.destroy');

        // Banner slider beranda: {type} = main (Main Slider) | promo (Special Promotion)
        Route::get('banners/{type}', [Admin\BannerController::class, 'index'])->whereIn('type', ['main', 'promo'])->name('banners.index');
        Route::get('banners/{type}/create', [Admin\BannerController::class, 'create'])->whereIn('type', ['main', 'promo'])->name('banners.create');
        Route::post('banners/{type}', [Admin\BannerController::class, 'store'])->whereIn('type', ['main', 'promo'])->name('banners.store');
        Route::get('banners/{banner}/edit', [Admin\BannerController::class, 'edit'])->whereNumber('banner')->name('banners.edit');
        Route::put('banners/{banner}', [Admin\BannerController::class, 'update'])->whereNumber('banner')->name('banners.update');
        Route::patch('banners/{banner}/toggle', [Admin\BannerController::class, 'toggle'])->whereNumber('banner')->name('banners.toggle');
        Route::delete('banners/{banner}', [Admin\BannerController::class, 'destroy'])->whereNumber('banner')->name('banners.destroy');

        // Pesan promosi header webstore (pojok kiri atas)
        Route::resource('announcements', Admin\AnnouncementController::class)->except('show');
        Route::patch('announcements/{announcement}/toggle', [Admin\AnnouncementController::class, 'toggle'])->name('announcements.toggle');

        // Popup promosi webstore (gambar / video + musik latar)
        Route::resource('popups', Admin\PromoPopupController::class)->except('show');
        Route::patch('popups/{popup}/toggle', [Admin\PromoPopupController::class, 'toggle'])->name('popups.toggle');

        // Receipt: video resep yang tampil di posisi Special Promotion beranda
        Route::resource('recipes', Admin\RecipeController::class)->except('show');
        Route::patch('recipes/{recipe}/toggle', [Admin\RecipeController::class, 'toggle'])->name('recipes.toggle');

        // Flash sale: harga khusus produk dalam periode tertentu
        Route::resource('flash-sales', Admin\FlashSaleController::class)->except('show')->parameters(['flash-sales' => 'flashSale']);
        Route::patch('flash-sales/{flashSale}/toggle', [Admin\FlashSaleController::class, 'toggle'])->name('flash-sales.toggle');

        Route::get('profile', [Admin\ProfileController::class, 'edit'])->name('profile.edit');
        Route::put('profile', [Admin\ProfileController::class, 'update'])->name('profile.update');

        // Khusus admin
        Route::middleware('backend:admin')->group(function () {
            Route::resource('users', Admin\UserController::class)->except('show');
            Route::resource('coupons', Admin\CouponController::class)->except('show');
            Route::resource('taxes', Admin\TaxController::class)->except('show');
            Route::get('settings', [Admin\SettingController::class, 'edit'])->name('settings.edit');
            Route::put('settings', [Admin\SettingController::class, 'update'])->name('settings.update');
            Route::get('settings/shipping-destinations', [Admin\SettingController::class, 'shippingDestinations'])->name('settings.shipping-destinations');
            Route::get('settings/whatsapp-groups', [Admin\SettingController::class, 'whatsappGroups'])->name('settings.whatsapp-groups');
            Route::post('settings/test-whatsapp', [Admin\SettingController::class, 'testWhatsapp'])->name('settings.test-whatsapp');
            Route::post('settings/test-email', [Admin\SettingController::class, 'testEmail'])->name('settings.test-email');
            Route::post('settings/test-accurate', [Admin\SettingController::class, 'testAccurate'])->name('settings.test-accurate');
            Route::post('settings/sync-accurate', [Admin\SettingController::class, 'syncAccurate'])->name('settings.sync-accurate');
        });
    });
});
