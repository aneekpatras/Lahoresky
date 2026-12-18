<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

$app = Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // order: security headers outermost (so redirects get them too), then old WordPress URLs (one 301 even
        // without the slash), then the trailing-slash 301
        $middleware->prepend([\App\Http\Middleware\SecurityHeaders::class, \App\Http\Middleware\LegacyRedirects::class, \App\Http\Middleware\AddTrailingSlash::class]);
        // The comment form is plain HTML from WordPress (no token field; adding one would change every page's HTML).
        // CommentController checks the Origin/Referer host instead. The lead forms send the XSRF-TOKEN cookie as a header.
        $middleware->validateCsrfTokens(except: ['wp-comments-post.php']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
        // the lead form scripts read wp_send_json_error()'s shape: {"success":false,"data":{"error":"..."}}
        $exceptions->render(function (\Throwable $e, Request $request) {
            if (! $request->is('leads/*')) {
                return null;
            }
            [$status, $message] = match (true) {
                $e instanceof \Illuminate\Http\Exceptions\ThrottleRequestsException => [429, 'Too many submissions. Please try again later.'],
                $e instanceof \Illuminate\Session\TokenMismatchException,
                $e instanceof \Symfony\Component\HttpKernel\Exception\HttpExceptionInterface && $e->getStatusCode() === 419
                    => [419, 'Your session expired. Please reload the page and try again.'],
                default => [null, null],
            };

            return $status ? response()->json(['success' => false, 'data' => ['error' => $message]], $status) : null;
        });
    })->create();

// `php artisan launch:check` reports an unparseable .env as a FAIL line instead of stopping (App\Support\Env)
$app->bind(\Illuminate\Foundation\Bootstrap\LoadEnvironmentVariables::class, \App\Support\Env\LoadEnvironmentVariables::class);

return $app;
