<?php

use App\Http\Middleware\EnsureUserHasRole;
use App\Http\Middleware\LogAuthenticatedActivity;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Exceptions\InvalidSignatureException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $trustedProxies = env('TRUSTED_PROXIES');
        if (is_string($trustedProxies) && trim($trustedProxies) !== '') {
            $proxies = trim($trustedProxies) === '*'
                ? '*'
                : array_values(array_filter(array_map('trim', explode(',', $trustedProxies))));
            $middleware->trustProxies(at: $proxies);
        }

        $middleware->web(append: [LogAuthenticatedActivity::class]);

        $middleware->alias([
            'role' => EnsureUserHasRole::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->render(function (InvalidSignatureException $e, Request $request) {
            if ($request->routeIs('verification.verify')) {
                return redirect()->route('login')->with('error', 'Tautan aktivasi email tidak valid atau sudah kedaluwarsa. Silakan masuk untuk meminta tautan aktivasi baru.');
            }

            if ($request->routeIs('two-factor.recovery.*')) {
                return redirect()->route('login')->with('error', 'Tautan reset Google Authenticator tidak valid atau sudah kedaluwarsa. Silakan masuk kembali untuk meminta tautan baru.');
            }
        });
    })->create();
