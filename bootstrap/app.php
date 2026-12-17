<?php

use App\Http\Middleware\AdminBasicAuth;
use App\Http\Middleware\ApiCacheHeaders;
use App\Http\Middleware\CheckoutConcurrencyLimit;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\TrackVisit;
use App\Services\PaymentTimeoutService;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;

$app = Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Behind CloudFront / Cloudflare / a load balancer: trust X-Forwarded-* so isSecure() works.
        $middleware->validateCsrfTokens(except: [
            'api/*',
            'payments/*',
        ]);
        $middleware->trustProxies(at: '*');

        // Safe security headers on every response; /api/* gets a general rate limit (see AppServiceProvider).
        $middleware->append(SecurityHeaders::class);
        $middleware->throttleApi('api');

        // This site has no route named "login": logged-out visitors go to the user sign-in page.
        $middleware->redirectGuestsTo(fn (Request $request) => route('user.auth'));
        $middleware->alias([
            'admin' => AdminBasicAuth::class,
            'track' => TrackVisit::class,
            'checkout.limit' => CheckoutConcurrencyLimit::class,
            'api.cache' => ApiCacheHeaders::class,
        ]);

        // Check admin credentials BEFORE route-model binding, so guests never learn which IDs exist.
        $middleware->prependToPriorityList(before: SubstituteBindings::class, prepend: AdminBasicAuth::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();

// Automatically populate `expires_at` when any pending payment/checkout is created.
$app->booted(function (): void {
    PaymentTimeoutService::registerModelHooks();
});

return $app;
