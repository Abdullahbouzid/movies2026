<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [\App\Http\Middleware\SetLocale::class]);
        $middleware->redirectGuestsTo(fn () => route('admin.login'));

        // The club/cafe pages are plain static files served from public/site, so
        // they cannot embed a CSRF token; their booking endpoints are public.
        $middleware->validateCsrfTokens(except: ['club/book', 'cafe/book']);

        // The runtime proxy terminates TLS and forwards X-Forwarded-Proto, so
        // trust it to keep generated asset/route URLs on https.
        $middleware->trustProxies(at: '*');

        $middleware->alias([
            'admin' => \App\Http\Middleware\EnsureAdmin::class,
            'treasury' => \App\Http\Middleware\EnsureTreasuryAccess::class,
            'content' => \App\Http\Middleware\EnsureContentManager::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
