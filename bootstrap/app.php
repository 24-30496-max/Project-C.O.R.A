<?php

use App\Http\Middleware\AuthenticateDevice;
use App\Http\Middleware\ForceHttps;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\TrackPageView;
use App\Services\ErrorRecorder;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');

        $middleware->alias([
            'device.key' => AuthenticateDevice::class,
            'auth.device' => AuthenticateDevice::class,
        ]);

        // Order matters: HTTPS redirect first, then security headers, then page-view tracking.
        $middleware->web(append: [
            ForceHttps::class,
            SecurityHeaders::class,
            TrackPageView::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Store unexpected (server-side) errors for the admin "Error log" page.
        $exceptions->report(function (Throwable $e) {
            ErrorRecorder::record($e);
        });
    })->create();
