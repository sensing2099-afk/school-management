<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

$app = Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => \App\Http\Middleware\RoleMiddleware::class,
            'active' => \App\Http\Middleware\EnsureActiveUser::class,
        ]);
        $middleware->redirectGuestsTo(fn () => route('login'));
        // Vercel sits behind a proxy: trust it so https URLs are generated correctly
        $middleware->trustProxies(at: '*');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();

// On Vercel (serverless) only /tmp is writable
if (getenv('VERCEL')) {
    foreach (['framework/views', 'framework/cache/data', 'framework/sessions', 'logs', 'app/public'] as $dir) {
        @mkdir('/tmp/storage/'.$dir, 0777, true);
    }
    $app->useStoragePath('/tmp/storage');
}

return $app;
