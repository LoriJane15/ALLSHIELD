<?php

use App\Http\Middleware\EnsureActiveAccount;
use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Auth\Middleware\RedirectIfAuthenticated;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\PostTooLargeException;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [EnsureActiveAccount::class]);
        $middleware->append(SecurityHeaders::class);
        $middleware->validateCsrfTokens(except: [
            'onlyoffice/*',
        ]);

        $middleware->alias([
            'role' => EnsureRole::class,
        ]);

        /*
         * An already-signed-in user hitting /login must land on their own area.
         * Laravel's default looks for a route named "dashboard" or "home"; this
         * app has admin.dashboard, lgu.dashboard and so on but none named
         * plainly "dashboard", so the fallback sent them to "/" — the public
         * landing page — which looked like the Log in button doing nothing.
         */
        RedirectIfAuthenticated::redirectUsing(
            fn ($request) => $request->user()
                ? route($request->user()->homeRoute())
                : '/'
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (PostTooLargeException $exception, Request $request) {
            $message = 'The upload exceeds the server request size limit. Go back and choose a smaller file.';

            return $request->expectsJson()
                ? response()->json(['message' => $message], 413)
                : response($message, 413, ['Content-Type' => 'text/plain; charset=UTF-8']);
        });
    })->create();
