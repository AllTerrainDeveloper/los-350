<?php

use Illuminate\Foundation\Application;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(static function (Illuminate\Foundation\Configuration\Middleware $middleware) {
        $middleware->group('web', [App\Http\LimitarConsultas::class]);
    })
    ->withExceptions()
    ->create();
