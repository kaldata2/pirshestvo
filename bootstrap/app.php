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
            Route::post('/stripe/webhook', \App\Http\Controllers\StripeWebhookController::class)->middleware('throttle:240,1,stripe-webhook')->name('stripe.webhook');
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');
        $middleware->validateCsrfTokens(except: ['newsletter/unsubscribe/*', '*/newsletter/unsubscribe/*']);
        $middleware->prepend(\App\Http\Middleware\CanonicalHost::class);
        $middleware->append(\App\Http\Middleware\SecurityHeaders::class);
        $middleware->web(prepend: [\App\Http\Middleware\GuestPagesWithoutCookies::class]);
        $middleware->web(append: [\App\Http\Middleware\CachePages::class]);
        // Нелогнат клиент отива на входа на своя език; логнат - в профила си.
        $middleware->redirectGuestsTo(fn () => lr('login', [], \App\Support\Lang::fromRequest()));
        $middleware->redirectUsersTo(fn () => lr('account', [], \App\Support\Lang::fromRequest()));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Всяка истинска грешка (без 404, невалидни форми и т.н.) влиза в дневника в админ панела.
        $exceptions->report(function (\Throwable $e) {
            \App\Models\ErrorLog::record($e);
        });
        // Изтекъл CSRF код (страницата е от кеша или стояла дълго): връщаме формата с попълненото и молба да се изпрати пак.
        $retry = function (Request $request) {
            if ($request->expectsJson()) {
                return null;
            }

            return redirect()->to(url()->previous() ?: '/')->withInput($request->except(['password', 'password_confirmation', 'current_password', '_token']))->with('status', __('extra.retry_form'));
        };
        $exceptions->render(fn (\Illuminate\Session\TokenMismatchException $e, Request $request) => $retry($request));
        $exceptions->render(fn (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $e, Request $request) => $e->getStatusCode() === 419 ? $retry($request) : null);
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api', 'api/*') || $request->expectsJson(),
        );
    })->create();
