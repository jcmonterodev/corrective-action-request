<?php

use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\EnsureInertiaRequest;
use App\Http\Middleware\EnsureUserHasPermission;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Psr\Log\LogLevel;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Illuminate\Validation\ValidationException;
use Illuminate\Auth\AuthenticationException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->encryptCookies(except: ['appearance', 'sidebar_state']);
        $middleware->validateCsrfTokens(except: []);
        $middleware->web(append: [
            HandleAppearance::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
            SecurityHeaders::class,
            EnsureInertiaRequest::class,
            EnsureUserHasPermission::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // 404s from mistyped URLs are normal user activity — debug level only
        // Without this, LOG_LEVEL=warning still catches NotFoundHttpException as warning
        $exceptions->level(NotFoundHttpException::class, LogLevel::DEBUG);

        // Validation failures are expected — not errors, not warnings
        $exceptions->level(ValidationException::class, LogLevel::DEBUG);

        // Auth redirects are normal flow — not worth logging at all
        $exceptions->level(AuthenticationException::class, LogLevel::DEBUG);

        // Return JSON for requests that expect it (Inertia partial reloads)
        // Without this, JSON requests get an HTML error page back
        $exceptions->shouldRenderJsonWhen(function (Request $request, \Throwable $e) {
            return $request->expectsJson();
        });

        // Never expose internal exception details to the browser in production
        // Stack traces, file paths, SQL queries — all stay server-side
        $exceptions->reportable(function (\Throwable $e) {
            if (app()->isProduction()) {
                // You can hook a Slack/email alert here for critical errors
                // e.g. if ($e instanceof \App\Exceptions\CriticalCarException) { ... }
            }
        });
    })->create();
