<?php

namespace App\Providers;

use App\Models\Order;
use App\Models\Setting;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Paginator::useBootstrapFive();

        // Rate limit API webstore: umum per user/IP, auth lebih ketat per IP.
        RateLimiter::for("api", fn (Request $r) => Limit::perMinute(300)->by($r->user()?->id ?: $r->ip()));
        RateLimiter::for("auth", fn (Request $r) => Limit::perMinute(10)->by($r->ip()));

        View::composer('admin.*', function ($view) {
            static $shared = null;
            $shared ??= [
                'storeName' => Schema::hasTable('settings') ? Setting::get('store_name', config('app.name')) : config('app.name'),
                'pendingOrders' => auth()->check() ? Order::where('status', 'pending')->count() : 0,
            ];
            $view->with($shared);
        });
    }
}
