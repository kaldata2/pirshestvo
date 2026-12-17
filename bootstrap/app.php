<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        // Известията от Stripe идват без сесия и без CSRF; пази ги подписът им.
        then: function (): void {
            Route::post('/stripe/webhook', \App\Http\Controllers\StripeWebhookController::class)->middleware('throttle:240,1')->name('stripe.webhook');
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');
        $middleware->append(\App\Http\Middleware\SecurityHeaders::class);
        // Нелогнат клиент отива на входа на своя език; логнат - в профила си.
        $middleware->redirectGuestsTo(fn () => lr('login'));
        $middleware->redirectUsersTo(fn () => lr('account'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api', 'api/*') || $request->expectsJson(),
        );
    })->create();
