<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        // Halaman webstore + meta share link. Tanpa grup "web": tidak membuat sesi/cookie untuk tiap kunjungan & bot.
        then: function () {
            \Illuminate\Support\Facades\Route::get('/_storefront/{path?}', \App\Http\Controllers\StorefrontController::class)
                ->where('path', '.*')->name('storefront');
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'backend' => \App\Http\Middleware\EnsureBackendAccess::class,
        ]);
        $middleware->redirectGuestsTo(fn () => route('admin.login'));
        $middleware->redirectUsersTo(fn () => route('admin.dashboard'));
        // Di VPS, permintaan masuk lewat traefik (127.0.0.1): ambil IP & https asli dari header X-Forwarded-*
        $middleware->trustProxies(at: ['127.0.0.1', '::1']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
