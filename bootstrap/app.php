<?php

use App\Http\Middleware\LanguageMiddleware;
use App\Http\Middleware\LogOutBlockedOrganizations;
use App\Http\Middleware\LogOutEndedAdmins;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function (): void {
            Route::group([], base_path('routes/oidc.php'));
            // cached by browsers and proxies: no session, so no cookies in there
            Route::middleware([SubstituteBindings::class, LanguageMiddleware::class])->group(base_path('routes/cached.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // only the host of APP_URL is answered: links in emails, like the one
        // to reset a password, are built from the host of the request
        $middleware->trustHosts(
            at: fn (): array => ['^'.preg_quote((string) parse_url((string) config('app.url'), PHP_URL_HOST)).'$'],
            subdomains: false,
        );

        // a new password ends the sessions logged in with the old one
        $middleware->authenticateSessions();

        $middleware->web(append: [
            LanguageMiddleware::class,
            LogOutBlockedOrganizations::class,
            LogOutEndedAdmins::class,
        ]);
        // the language is known before a missing model or a missing login
        // ends the request, so that error pages come in it too
        $middleware->prependToPriorityList(AuthenticatesRequests::class, LanguageMiddleware::class);
        // and a blocked organisation is logged out before the login is checked
        $middleware->prependToPriorityList(AuthenticatesRequests::class, LogOutBlockedOrganizations::class);

        // the same for an administrator logged out at the provider
        $middleware->prependToPriorityList(AuthenticatesRequests::class, LogOutEndedAdmins::class);

        // with every response, error pages and files included
        $middleware->append(SecurityHeaders::class);

        // unsubscribing with one click from the mail program (RFC 8058): the
        // token in the URL is the key, the mail program has no CSRF token
        $middleware->validateCsrfTokens(except: ['newsletter/*/unsubscribe']);

        // administrators log in through OpenID Connect, organisations locally
        $middleware->redirectGuestsTo(fn (Request $request): string => $request->is('admin', 'admin/*')
            ? route('admin.login')
            : route('login'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
