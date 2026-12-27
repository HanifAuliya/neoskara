<?php

use App\Http\Middleware\ApplySiteSettings;
use App\Http\Middleware\TrackPageView;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // TrackPageView mencatat kunjungan toko setelah respons terkirim (lihat PLAN.md bagian 15).
        $middleware->web(append: [ApplySiteSettings::class, TrackPageView::class]);

        // Admin dan pembeli punya halaman masuk sendiri.
        $middleware->redirectGuestsTo(fn (Request $request): string => $request->is('admin', 'admin/*')
            ? route('admin.login')
            : route('login'));
        $middleware->redirectUsersTo(fn (Request $request): string => $request->is('admin', 'admin/*')
            ? route('admin.dashboard')
            : route('account'));

        // One-click unsubscribe (RFC 8058) dikirim klien email tanpa token CSRF; URL-nya sudah bertanda tangan.
        $middleware->preventRequestForgery(except: ['berhenti-langganan/*']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
