<?php

use App\Http\Middleware\BindTrustedDeviceToSession;
use App\Http\Middleware\EnsureCardIsNotBlocked;
use App\Http\Middleware\EnsureOnboardingStepIsReachable;
use App\Http\Middleware\EnsureUserHasRole;
use App\Http\Middleware\EnsureUserIsNotBlocked;
use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\SetLocale;
use App\Support\Locales;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->encryptCookies(except: ['appearance', 'sidebar_state', 'locale']);

        // A web server on the same machine that handles HTTPS and passes
        // requests on (locally, Laragon's Apache in front of `artisan serve`).
        // Trusting it keeps links and OAuth callbacks on https. Only the
        // loopback address, so no outside request can claim to be a proxy.
        $middleware->trustProxies(at: ['127.0.0.1', '::1']);

        $middleware->web(append: [
            // Before Inertia shares its props, which include the language.
            SetLocale::class,
            HandleAppearance::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
            // Every signed-in request, so blocking someone takes effect on
            // their next click rather than at the end of their session.
            EnsureUserIsNotBlocked::class,
            // Ties a trusted browser to its sign-in, for signing out one device.
            BindTrustedDeviceToSession::class,
            EnsureCardIsNotBlocked::class,
        ]);

        $middleware->alias(['role' => EnsureUserHasRole::class]);

        // Authentication sits in the framework's priority list, which would
        // otherwise hoist it above the onboarding guard and send a guest
        // part-way through the wizard to the login screen instead of back to
        // their own step. The list holds the contract, not the concrete class.
        $middleware->prependToPriorityList(
            before: AuthenticatesRequests::class,
            prepend: EnsureOnboardingStepIsReachable::class,
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // An address that matches no route never reaches SetLocale, so the
        // error page would otherwise always be in English. Returning nothing
        // leaves the rendering itself to Laravel.
        $exceptions->render(function (Throwable $e, Request $request) {
            app()->setLocale(Locales::forRequest($request));

            return null;
        });

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
